<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class PinoMed_Settings {
	public static function init() {
		add_action( 'admin_menu', function () {
			add_options_page( 'PinoMed', 'PinoMed', 'manage_options', 'pinomed', array( __CLASS__, 'render' ) );
		} );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function registration_mode() {
		return 'off' === get_option( 'pm_registration', 'pending' ) ? 'off' : 'pending'; // registration always needs approval
	}

	public static function register() {
		foreach ( array( 'pm_escalation_fa', 'pm_escalation_en' ) as $o ) {
			register_setting( 'pinomed', $o, array( 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ) );
		}
		register_setting( 'pinomed', 'pm_registration', array( 'type' => 'string', 'default' => 'pending', 'sanitize_callback' => function ( $v ) { return 'off' === $v ? 'off' : 'pending'; } ) );
		register_setting( 'pinomed', 'pm_contact_email', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_email' ) );
		register_setting( 'pinomed', 'pm_api_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw' ) );
		register_setting( 'pinomed', 'pm_api_key', array( 'type' => 'string', 'sanitize_callback' => function ( $v ) { $v = trim( sanitize_text_field( $v ) ); return '' === $v ? get_option( 'pm_api_key', '' ) : $v; } ) );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		echo '<div class="wrap"><h1>PinoMed <small style="font-weight:400">v' . esc_html( PINOMED_VERSION ) . '</small></h1><form method="post" action="options.php">';
		settings_fields( 'pinomed' );
		echo '<h2>Checklists</h2><table class="form-table">';
		foreach ( array( 'pm_escalation_fa' => 'Escalation instructions (Persian)', 'pm_escalation_en' => 'Escalation instructions (English)' ) as $k => $l ) {
			printf( '<tr><th><label for="%1$s">%2$s</label></th><td><textarea class="large-text" rows="4" id="%1$s" name="%1$s">%3$s</textarea></td></tr>', esc_attr( $k ), esc_html( $l ), esc_textarea( get_option( $k, '' ) ) );
		}
		echo '</table><p class="description">Shown when a submitted checklist has missing, damaged, expired or mismatched items. Enter your hospital policy text; nothing is pre-filled.</p>';
		$reg = self::registration_mode();
		echo '<h2>Accounts</h2><table class="form-table"><tr><th><label for="pm_registration">Registration</label></th><td><select id="pm_registration" name="pm_registration">';
		foreach ( array( 'pending' => 'Open: new accounts must be approved by an administrator', 'off' => 'Closed: administrators create accounts' ) as $v => $l ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( $reg, $v, false ), esc_html( $l ) );
		}
		echo '</select><p class="description">New requests appear under Users &rarr; PinoMed Requests. Pending and rejected accounts cannot log in.</p></td></tr></table>';
		echo '<h2>Contact details (shown on the Contact Us page)</h2><table class="form-table">';
		printf( '<tr><th><label for="pm_contact_email">Official email</label></th><td><input type="email" class="regular-text" id="pm_contact_email" name="pm_contact_email" value="%s"></td></tr>', esc_attr( get_option( 'pm_contact_email', '' ) ) );
		echo '</table><p class="description">Leave a field empty to show a placeholder. Nothing is invented for you.</p>';
		$const_key = defined( 'PINOMED_API_KEY' ) && PINOMED_API_KEY;
		echo '<h2>AI assistant (Python API)</h2><table class="form-table">';
		printf( '<tr><th><label for="pm_api_url">API base URL</label></th><td><input type="url" class="regular-text" id="pm_api_url" name="pm_api_url" value="%s" placeholder="https://rag.example.org"><p class="description">Or define PINOMED_API_URL in wp-config.php.</p></td></tr>', esc_attr( get_option( 'pm_api_url', '' ) ) );
		printf( '<tr><th><label for="pm_api_key">API key</label></th><td><input type="password" class="regular-text" id="pm_api_key" name="pm_api_key" value="" autocomplete="new-password" placeholder="%s"><p class="description">Best practice: define PINOMED_API_KEY in wp-config.php instead of storing it in the database. Leave empty to keep the saved value.</p></td></tr>', esc_attr( ( $const_key || get_option( 'pm_api_key' ) ) ? '(set)' : '' ) );
		echo '</table>';
		PinoMed_N8N::render_fields();
		submit_button();
		echo '</form>';
		PinoMed_N8N::render_tool();
		PinoMed_Pages::render_tool();
		PinoMed_URLs::render_tool();
		echo '</div>';
	}
}
