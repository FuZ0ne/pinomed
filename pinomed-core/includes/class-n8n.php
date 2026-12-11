<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * n8n / Telegram approvals.
 *  1. A new registration request is sent to an n8n webhook (queued, with retries).
 *  2. n8n shows it in Telegram with Approve / Reject buttons.
 *  3. A button press makes n8n call POST /wp-json/pinomed/v1/registrations/decide (shared secret in a header).
 * The WordPress screen Users > PinoMed Requests keeps working as before.
 */
class PinoMed_N8N {
	const HOOK   = 'pm_n8n_send';
	const DELAYS = array( 0, 60, 300, 900 ); // seconds before attempt 1..4

	public static function init() {
		add_action( 'pinomed_registration_requested', array( __CLASS__, 'queue' ) );
		add_action( self::HOOK, array( __CLASS__, 'run' ), 10, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_pm_n8n_test', array( __CLASS__, 'test' ) );
	}

	/* ---------- configuration ---------- */
	public static function url() {
		return defined( 'PINOMED_N8N_URL' ) && PINOMED_N8N_URL ? (string) PINOMED_N8N_URL : (string) get_option( 'pm_n8n_url', '' );
	}
	public static function secret() {
		return defined( 'PINOMED_N8N_SECRET' ) && PINOMED_N8N_SECRET ? (string) PINOMED_N8N_SECRET : (string) get_option( 'pm_n8n_secret', '' );
	}
	public static function enabled() {
		return '' !== self::url() && strlen( self::secret() ) >= 20;
	}

	public static function register_settings() {
		register_setting( 'pinomed', 'pm_n8n_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'pinomed', 'pm_n8n_secret', array( 'type' => 'string', 'sanitize_callback' => function ( $v ) {
			$v = preg_replace( '/[^A-Za-z0-9_\-]/', '', trim( (string) $v ) );
			return '' === $v ? wp_generate_password( 40, false, false ) : $v; // empty field = make a new random secret
		} ) );
	}

	/* ---------- sending to n8n ---------- */
	public static function queue( $user_id ) {
		if ( ! self::enabled() ) { return; }
		wp_schedule_single_event( time(), self::HOOK, array( (int) $user_id, 1 ) );
		if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
	}

	public static function run( $user_id, $attempt = 1 ) {
		if ( ! self::enabled() ) { return; }
		$u = get_userdata( (int) $user_id );
		if ( ! $u || ! in_array( 'pm_pending', (array) $u->roles, true ) ) { return; } // already decided in WordPress: nothing to ask
		$res = self::post( 'registration.requested', self::payload( $u ) );
		if ( ! $res['ok'] && (int) $attempt < count( self::DELAYS ) ) {
			wp_schedule_single_event( time() + self::DELAYS[ (int) $attempt ], self::HOOK, array( (int) $user_id, (int) $attempt + 1 ) );
		}
	}

	private static function payload( $u ) {
		$hospital = PinoMed_Auth::hospital( $u->ID );
		$req = (int) get_user_meta( $u->ID, 'pm_requested_at', true );
		$when = $req ? wp_date( 'Y-m-d H:i', $req ) : mysql2date( 'Y-m-d H:i', $u->user_registered );
		$text = "🆕 درخواست ثبت‌نام جدید در PinoMed\nNew PinoMed registration request\n\n"
			. '👤 ' . $u->user_login . "\n"
			. '✉️ ' . $u->user_email . "\n"
			. '🏥 ' . ( '' !== $hospital ? $hospital : '—' ) . "\n"
			. '🕒 ' . $when . "\n"
			. '🌐 ' . wp_parse_url( home_url(), PHP_URL_HOST );
		return array(
			'user_id' => (int) $u->ID, 'username' => $u->user_login, 'email' => $u->user_email, 'hospital' => $hospital,
			'requested_at' => $when, 'review_url' => admin_url( 'users.php?page=pinomed-requests' ),
			'text' => $text, // plain text, safe to send to Telegram without a parse mode
		);
	}

	/** @return array{ok:bool,code:int,msg:string} */
	public static function post( $event, $data ) {
		$r = wp_remote_post( self::url(), array(
			'timeout' => 10, 'redirection' => 0,
			'headers' => array( 'Content-Type' => 'application/json', 'X-PinoMed-Token' => self::secret(), 'X-PinoMed-Event' => $event ),
			'body'    => wp_json_encode( array( 'event' => $event, 'site' => array( 'name' => get_bloginfo( 'name' ), 'url' => home_url() ), 'sent_at' => gmdate( 'c' ), 'data' => $data ) ),
		) );
		if ( is_wp_error( $r ) ) { $out = array( 'ok' => false, 'code' => 0, 'msg' => $r->get_error_message() ); }
		else { $c = (int) wp_remote_retrieve_response_code( $r ); $out = array( 'ok' => $c >= 200 && $c < 300, 'code' => $c, 'msg' => $c >= 200 && $c < 300 ? 'OK' : substr( wp_strip_all_tags( wp_remote_retrieve_body( $r ) ), 0, 160 ) ); }
		update_option( 'pm_n8n_last', array( 'at' => time(), 'event' => $event ) + $out, false );
		return $out;
	}

	/* ---------- decision endpoint (called by n8n) ---------- */
	public static function routes() {
		register_rest_route( 'pinomed/v1', '/registrations/decide', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'decide' ), 'permission_callback' => array( __CLASS__, 'authorize' ) ) );
	}

	private static function rl_key() { return 'pm_n8n_rl_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ); }

	public static function authorize( $req ) {
		$k = self::rl_key();
		if ( (int) get_transient( $k ) >= 20 ) { return new WP_Error( 'pm_rate', 'Too many attempts.', array( 'status' => 429 ) ); }
		$secret = self::secret();
		if ( strlen( $secret ) < 20 ) { return new WP_Error( 'pm_n8n_off', 'Telegram approvals are not configured.', array( 'status' => 503 ) ); }
		$sent = $req->get_header( 'x_pinomed_token' );
		if ( ! is_string( $sent ) || ! hash_equals( $secret, $sent ) ) {
			set_transient( $k, (int) get_transient( $k ) + 1, 10 * MINUTE_IN_SECONDS );
			return new WP_Error( 'pm_n8n_auth', 'Invalid token.', array( 'status' => 401 ) );
		}
		return true;
	}

	/** Business outcomes (already decided, unknown user) return HTTP 200 with ok:false so n8n can show them nicely. */
	public static function decide( $req ) {
		$p = $req->get_json_params();
		if ( ! is_array( $p ) ) { $p = $req->get_params(); }
		$id = isset( $p['user_id'] ) ? absint( $p['user_id'] ) : 0;
		$decision = ( isset( $p['decision'] ) && 'approve' === $p['decision'] ) ? 'approve' : ( ( isset( $p['decision'] ) && 'reject' === $p['decision'] ) ? 'reject' : '' );
		if ( ! $id || '' === $decision ) { return new WP_Error( 'pm_invalid', 'user_id and decision (approve|reject) are required.', array( 'status' => 400 ) ); }
		$role = isset( $p['role'] ) ? sanitize_key( $p['role'] ) : 'pm_staff';
		$by = isset( $p['by'] ) ? mb_substr( sanitize_text_field( $p['by'] ), 0, 60 ) : '';
		$r = PinoMed_Registrations::apply( $id, $decision, $role, 'telegram', $by );
		if ( is_wp_error( $r ) ) {
			$d = $r->get_error_data();
			return rest_ensure_response( array( 'ok' => false, 'reason' => $r->get_error_code(), 'message' => $r->get_error_message(), 'current_role' => is_array( $d ) && isset( $d['current'] ) ? $d['current'] : '' ) );
		}
		$u = $r['user'];
		$names = PinoMed_Registrations::ROLES;
		return rest_ensure_response( array( 'ok' => true, 'decision' => $decision, 'role' => $r['role'], 'role_label' => isset( $names[ $r['role'] ] ) ? $names[ $r['role'] ] : '', 'user_id' => $u->ID, 'username' => $u->user_login, 'email' => $u->user_email, 'hospital' => PinoMed_Auth::hospital( $u->ID ) ) );
	}

	/* ---------- settings screen ---------- */
	public static function render_fields() {
		$const_url = defined( 'PINOMED_N8N_URL' ) && PINOMED_N8N_URL;
		$const_sec = defined( 'PINOMED_N8N_SECRET' ) && PINOMED_N8N_SECRET;
		echo '<h2 id="pm-n8n">Approvals from Telegram / Bale (n8n)</h2><p class="description">New sign-up requests are sent to your n8n workflow, which posts them to a Telegram or Bale bot with Approve / Reject buttons. Setup guide: docs/n8n-approvals.md in the GitHub repository.</p><table class="form-table">';
		if ( isset( $_GET['pm_n8n'] ) ) {
			$ok = 'ok' === sanitize_key( wp_unslash( $_GET['pm_n8n'] ) );
			echo '<tr><td colspan="2"><div class="notice notice-' . ( $ok ? 'success' : 'error' ) . ' inline"><p>' . ( $ok ? 'Test sent: n8n answered OK. Check your bot chat.' : 'The test failed. See "Last delivery" below.' ) . '</p></div></td></tr>';
		}
		printf( '<tr><th><label for="pm_n8n_url">n8n webhook URL</label></th><td><input type="url" class="large-text" id="pm_n8n_url" name="pm_n8n_url" value="%s" placeholder="https://n8n.example.org/webhook/pinomed-registration" %s><p class="description">Use the <strong>Production</strong> URL of the Webhook node (workflow must be active). %s</p></td></tr>', esc_attr( self::url() ), $const_url ? 'readonly' : '', $const_url ? 'Set by PINOMED_N8N_URL in wp-config.php.' : 'Or define PINOMED_N8N_URL in wp-config.php.' );
		printf( '<tr><th><label for="pm_n8n_secret">Shared secret</label></th><td><input type="text" class="large-text code" id="pm_n8n_secret" name="pm_n8n_secret" value="%s" autocomplete="off" %s><p class="description">%s Copy it into the n8n credential (header <code>X-PinoMed-Token</code>). Empty the field and save to generate a new one.</p></td></tr>', esc_attr( self::secret() ), $const_sec ? 'readonly' : '', strlen( self::secret() ) < 20 ? '<strong style="color:#b91c1c">Minimum 20 characters; Messenger approvals stay off until it is set.</strong>' : 'Both sides use the same secret.' );
		printf( '<tr><th>Decision endpoint</th><td><input type="text" class="large-text code" readonly onfocus="this.select()" value="%s"><p class="description">n8n calls this address (POST) when you press Approve or Reject.</p></td></tr>', esc_attr( rest_url( 'pinomed/v1/registrations/decide' ) ) );
		$l = get_option( 'pm_n8n_last' );
		echo '<tr><th>Last delivery</th><td>' . ( is_array( $l ) ? esc_html( wp_date( 'Y-m-d H:i', (int) $l['at'] ) . ' · ' . $l['event'] . ' · ' . ( $l['ok'] ? 'OK' : 'FAILED' ) . ( $l['code'] ? ' (HTTP ' . (int) $l['code'] . ')' : '' ) . ( ! $l['ok'] ? ' · ' . $l['msg'] : '' ) ) : 'Nothing sent yet.' ) . '</td></tr></table>';
	}

	public static function render_tool() {
		if ( ! self::enabled() ) { return; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:10px"><input type="hidden" name="action" value="pm_n8n_test">';
		wp_nonce_field( 'pm_n8n_test' );
		echo '<button class="button">Send a test message to the bot</button> <span class="description">Save your settings first.</span></form>';
	}

	public static function test() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.' ); }
		check_admin_referer( 'pm_n8n_test' );
		$r = self::enabled() ? self::post( 'test', array( 'text' => "✅ PinoMed ↔ n8n test\nThe connection works." ) ) : array( 'ok' => false );
		wp_safe_redirect( admin_url( 'options-general.php?page=pinomed&pm_n8n=' . ( $r['ok'] ? 'ok' : 'fail' ) . '#pm-n8n' ) );
		exit;
	}
}
