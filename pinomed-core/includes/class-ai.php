<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Server-to-server proxy: browser -> WordPress (cookie + nonce) -> Python RAG API (bearer key). The key never reaches the browser.
 * Two routes: /chat (one JSON answer) and /chat/stream (Server-Sent Events: the answer arrives piece by piece).
 */
class PinoMed_AI {
	public static function init() { add_action( 'rest_api_init', array( __CLASS__, 'routes' ) ); }

	public static function routes() {
		$perm = array( 'PinoMed_Permissions', 'member' );
		register_rest_route( 'pinomed/v1', '/chat', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'chat' ), 'permission_callback' => $perm ) );
		register_rest_route( 'pinomed/v1', '/chat/stream', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'chat_stream' ), 'permission_callback' => $perm ) );
	}

	private static function err( $c, $m, $s ) { return new WP_Error( $c, $m, array( 'status' => $s ) ); }

	/** array( base URL, key ) or null when the assistant is not configured. Also used by the admin screens. */
	public static function endpoint() {
		$url = defined( 'PINOMED_API_URL' ) && PINOMED_API_URL ? PINOMED_API_URL : get_option( 'pm_api_url', '' );
		$key = defined( 'PINOMED_API_KEY' ) && PINOMED_API_KEY ? PINOMED_API_KEY : get_option( 'pm_api_key', '' );
		return ( $url && $key ) ? array( rtrim( $url, '/' ), $key ) : null;
	}

	private static function user_hash( $uid ) { return substr( hash_hmac( 'sha256', (string) $uid, wp_salt( 'auth' ) ), 0, 32 ); }

	/** Validates the request and builds the body for the RAG API. Returns array( url, key, uid, message, body ) or WP_Error. */
	private static function setup( $req ) {
		$e = self::endpoint();
		if ( ! $e ) { return self::err( 'pm_ai_unconfigured', 'The assistant is not configured.', 503 ); }
		$p   = $req->get_json_params();
		$msg = is_array( $p ) && isset( $p['message'] ) ? trim( sanitize_textarea_field( $p['message'] ) ) : '';
		if ( '' === $msg || mb_strlen( $msg ) > 2000 ) { return self::err( 'pm_invalid', 'Invalid message.', 422 ); }
		$uid = get_current_user_id();
		$rk  = 'pm_ai_' . $uid;
		$n   = (int) get_transient( $rk );
		if ( $n >= 20 ) { return self::err( 'pm_rate', 'Too many messages. Please wait a moment.', 429 ); }
		set_transient( $rk, $n + 1, MINUTE_IN_SECONDS );

		$ctx  = ( isset( $p['context'] ) && is_array( $p['context'] ) ) ? $p['context'] : array();
		$body = array(
			'message'         => $msg,
			'language'        => ( isset( $p['language'] ) && 'en' === $p['language'] ) ? 'en' : 'fa',
			'conversation_id' => isset( $p['conversation_id'] ) ? substr( preg_replace( '/[^A-Za-z0-9_\\-]/', '', (string) $p['conversation_id'] ), 0, 64 ) : null,
			'context'         => array( 'page' => isset( $ctx['page'] ) ? substr( sanitize_text_field( $ctx['page'] ), 0, 120 ) : '', 'trolley_id' => isset( $ctx['trolley_id'] ) ? absint( $ctx['trolley_id'] ) : null ),
			'access'          => current_user_can( 'pm_review_checklists' ) ? 'supervisor' : 'staff',
		);
		return array( $e[0], $e[1], $uid, $msg, $body );
	}

	private static function clean_sources( $raw ) {
		$out = array();
		foreach ( is_array( $raw ) ? array_slice( $raw, 0, 10 ) : array() as $s ) {
			if ( ! is_array( $s ) ) { continue; }
			$row = array( 'title' => isset( $s['title'] ) ? sanitize_text_field( $s['title'] ) : '', 'reference' => isset( $s['reference'] ) ? sanitize_text_field( $s['reference'] ) : '' );
			if ( ! empty( $s['trolley_id'] ) ) { $row['trolley_id'] = absint( $s['trolley_id'] ); } // the chat turns it into a link to the trolley page
			$out[] = $row;
		}
		return $out;
	}

	private static function clean_cid( $v, $fallback ) {
		return null === $v ? $fallback : substr( preg_replace( '/[^A-Za-z0-9_\\-]/', '', (string) $v ), 0, 64 );
	}

	/* ---------- one JSON answer ---------- */
	public static function chat( $req ) {
		$s = self::setup( $req );
		if ( is_wp_error( $s ) ) { return $s; }
		list( $url, $key, $uid, $msg, $body ) = $s;
		$res = wp_remote_post( $url . '/api/chat', array(
			'timeout' => 60, 'redirection' => 0,
			'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $key, 'X-PM-User' => self::user_hash( $uid ) ),
			'body'    => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $res ) ) {
			$m = $res->get_error_message();
			if ( false !== stripos( $m, 'timed out' ) || false !== stripos( $m, 'error 28' ) ) { return self::err( 'pm_ai_timeout', 'The assistant took too long.', 504 ); }
			return self::err( 'pm_ai_unreachable', 'The assistant is unavailable.', 503 );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 504 === $code ) { return self::err( 'pm_ai_timeout', 'The assistant took too long.', 504 ); }
		if ( 429 === $code ) { return self::err( 'pm_rate', 'Too many messages. Please wait a moment.', 429 ); }
		$j = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code || ! is_array( $j ) || empty( $j['answer'] ) || ! is_string( $j['answer'] ) ) { return self::err( 'pm_ai_upstream', 'The assistant could not answer.', 502 ); }
		$sources = self::clean_sources( isset( $j['sources'] ) ? $j['sources'] : array() );
		$cid     = self::clean_cid( isset( $j['conversation_id'] ) ? $j['conversation_id'] : null, $body['conversation_id'] );
		$aid     = PinoMed_Chats::save_exchange( $uid, $cid, $msg, $j['answer'], $sources ); // saved to the member chat history (see class-chats.php)
		return rest_ensure_response( array( 'answer' => $j['answer'], 'sources' => $sources, 'conversation_id' => $cid, 'answer_id' => $aid ) );
	}

	/* ---------- streamed answer ---------- */
	/**
	 * Relays the service's event stream to the browser and saves the finished exchange.
	 * Events sent to the browser: delta {t} ... then done {sources, conversation_id, answer_id} or error {code}.
	 * If the host buffers output the answer simply arrives all at once; nothing breaks.
	 */
	public static function chat_stream( $req ) {
		$s = self::setup( $req );
		if ( is_wp_error( $s ) ) { return $s; } // normal JSON error: unconfigured, invalid, rate limited
		if ( ! function_exists( 'curl_init' ) ) { return self::err( 'pm_ai_nostream', 'Streaming is not available.', 501 ); }
		list( $url, $key, $uid, $msg, $body ) = $s;

		@ini_set( 'zlib.output_compression', '0' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		@ini_set( 'output_buffering', 'off' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		if ( function_exists( 'apache_setenv' ) ) { @apache_setenv( 'no-gzip', '1' ); } // phpcs:ignore WordPress.PHP.NoSilencedErrors
		while ( ob_get_level() > 0 ) { @ob_end_clean(); } // phpcs:ignore WordPress.PHP.NoSilencedErrors
		@set_time_limit( 150 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: text/event-stream; charset=utf-8' );
		header( 'Cache-Control: no-cache, no-transform' );
		header( 'X-Accel-Buffering: no' );

		$emit = function ( $event, $data ) {
			echo 'event: ' . $event . "\n" . 'data: ' . wp_json_encode( $data ) . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput
			@flush(); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		};

		$buf = '';
		$answer = '';
		$done = null;
		$up_error = '';
		$ch = curl_init( $url . '/api/chat/stream' );
		curl_setopt_array( $ch, array(
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => wp_json_encode( $body ),
			CURLOPT_HTTPHEADER     => array( 'Content-Type: application/json', 'Accept: text/event-stream', 'Authorization: Bearer ' . $key, 'X-PM-User: ' . self::user_hash( $uid ) ),
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT        => 140,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_WRITEFUNCTION  => function ( $c, $chunk ) use ( &$buf, &$answer, &$done, &$up_error, $emit ) {
				$buf .= $chunk;
				while ( false !== ( $pos = strpos( $buf, "\n\n" ) ) ) {
					$raw = substr( $buf, 0, $pos );
					$buf = substr( $buf, $pos + 2 );
					$event = '';
					$data  = '';
					foreach ( explode( "\n", $raw ) as $line ) {
						if ( 0 === strpos( $line, 'event:' ) ) { $event = trim( substr( $line, 6 ) ); }
						elseif ( 0 === strpos( $line, 'data:' ) ) { $data .= trim( substr( $line, 5 ) ); }
					}
					$j = json_decode( $data, true );
					if ( ! is_array( $j ) ) { continue; }
					if ( 'delta' === $event && isset( $j['t'] ) && is_string( $j['t'] ) ) {
						$answer .= $j['t'];
						$emit( 'delta', array( 't' => $j['t'] ) );
					} elseif ( 'done' === $event ) {
						$done = $j;
					} elseif ( 'error' === $event ) {
						$up_error = isset( $j['code'] ) ? (string) $j['code'] : 'upstream_error';
					}
				}
				return strlen( $chunk );
			},
		) );
		curl_exec( $ch );
		$http  = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$cerrn = curl_errno( $ch );
		curl_close( $ch );

		if ( is_array( $done ) && '' !== trim( $answer ) && '' === $up_error ) {
			$sources = self::clean_sources( isset( $done['sources'] ) ? $done['sources'] : array() );
			$cid     = self::clean_cid( isset( $done['conversation_id'] ) ? $done['conversation_id'] : null, $body['conversation_id'] );
			$aid     = PinoMed_Chats::save_exchange( $uid, $cid, $msg, $answer, $sources );
			$emit( 'done', array( 'sources' => $sources, 'conversation_id' => $cid, 'answer_id' => $aid ) );
		} else {
			if ( 28 === $cerrn || 'timeout' === $up_error || 504 === $http ) { $code = 'pm_ai_timeout'; }
			elseif ( 429 === $http ) { $code = 'pm_rate'; }
			elseif ( $cerrn || $http >= 500 || 0 === $http ) { $code = 'pm_ai_unreachable'; }
			else { $code = 'pm_ai_upstream'; }
			$emit( 'error', array( 'code' => $code, 'partial' => '' !== trim( $answer ) ) );
		}
		exit; // the response was written directly; WordPress must not append its own JSON
	}
}
