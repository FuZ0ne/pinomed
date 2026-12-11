<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Login, registration (admin approval), logout and profile endpoints built on WordPress's own authentication. */
class PinoMed_Auth {
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'authenticate', array( __CLASS__, 'block_unapproved' ), 30, 1 );
		add_filter( 'show_admin_bar', function ( $s ) { return current_user_can( 'edit_posts' ) ? $s : false; } );
	}

	/** Runs after WordPress verified the password: accounts waiting for approval (or rejected) cannot log in. */
	public static function block_unapproved( $user ) {
		if ( $user instanceof WP_User ) {
			if ( in_array( 'pm_pending', (array) $user->roles, true ) ) { return new WP_Error( 'pm_pending', 'Your account is awaiting administrator approval.' ); }
			if ( in_array( 'pm_rejected', (array) $user->roles, true ) ) { return new WP_Error( 'pm_rejected', 'Your registration request was not approved.' ); }
		}
		return $user;
	}

	public static function routes() {
		$ns = 'pinomed/v1';
		$pub = '__return_true';
		$in = function () { return is_user_logged_in(); };
		register_rest_route( $ns, '/auth/config', array( 'methods' => 'GET', 'callback' => function () { return array( 'registration' => PinoMed_Settings::registration_mode() ); }, 'permission_callback' => $pub ) );
		register_rest_route( $ns, '/auth/login', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'login' ), 'permission_callback' => $pub ) );
		register_rest_route( $ns, '/auth/register', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'register' ), 'permission_callback' => $pub ) );
		register_rest_route( $ns, '/auth/logout', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'logout' ), 'permission_callback' => $in ) );
		register_rest_route( $ns, '/me', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'me' ), 'permission_callback' => $in ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'update_me' ), 'permission_callback' => $in ),
		) );
		register_rest_route( $ns, '/me/password', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'password' ), 'permission_callback' => $in ) );
		register_rest_route( $ns, '/me/sessions', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'other_sessions' ), 'permission_callback' => $in ) );
	}

	private static function err( $code, $msg, $status, $errors = null ) {
		return new WP_Error( $code, $msg, array( 'status' => $status ) + ( $errors ? array( 'errors' => $errors ) : array() ) );
	}
	private static function ip() { return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : ''; }
	private static function key( $b ) { return 'pm_rl_' . md5( $b . '|' . self::ip() ); }
	private static function over( $b, $max ) { return (int) get_transient( self::key( $b ) ) >= $max; }
	private static function bump( $b, $window ) { $k = self::key( $b ); set_transient( $k, (int) get_transient( $k ) + 1, $window ); }

	/* ---------- login ---------- */
	public static function login( $req ) {
		$p = $req->get_json_params();
		$login = is_array( $p ) && isset( $p['login'] ) ? sanitize_text_field( $p['login'] ) : '';
		$pass = is_array( $p ) && isset( $p['password'] ) ? (string) $p['password'] : '';
		if ( '' === $login || '' === $pass ) { return self::err( 'pm_required', 'Missing fields.', 422 ); }
		$b = 'login:' . strtolower( $login );
		if ( self::over( $b, 8 ) || self::over( 'login-ip', 40 ) ) { return self::err( 'pm_rate', 'Too many attempts.', 429 ); }
		$user = wp_signon( array( 'user_login' => $login, 'user_password' => $pass, 'remember' => ! empty( $p['remember'] ) ), is_ssl() );
		if ( is_wp_error( $user ) ) {
			$code = $user->get_error_code();
			if ( in_array( $code, array( 'pm_pending', 'pm_rejected' ), true ) ) { return self::err( $code, $user->get_error_message(), 403 ); }
			self::bump( $b, 15 * MINUTE_IN_SECONDS ); self::bump( 'login-ip', 15 * MINUTE_IN_SECONDS );
			return self::err( 'pm_login', 'Invalid credentials.', 401 );
		}
		delete_transient( self::key( $b ) );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/* ---------- register: creates a pending request, never logs the visitor in ---------- */
	public static function register( $req ) {
		if ( 'off' === PinoMed_Settings::registration_mode() ) { return self::err( 'pm_reg_closed', 'Registration is closed.', 403 ); }
		if ( is_user_logged_in() ) { return self::err( 'pm_invalid', 'Already logged in.', 400 ); }
		$p = $req->get_json_params();
		if ( ! is_array( $p ) || ! empty( $p['website'] ) ) { return self::err( 'pm_invalid', 'Invalid request.', 400 ); } // honeypot
		if ( self::over( 'register', 5 ) ) { return self::err( 'pm_rate', 'Too many attempts.', 429 ); }
		$g = function ( $k ) use ( $p ) { return isset( $p[ $k ] ) ? trim( sanitize_text_field( $p[ $k ] ) ) : ''; };
		$hospital = $g( 'hospital' ); $email = sanitize_email( isset( $p['email'] ) ? $p['email'] : '' );
		$username = sanitize_user( isset( $p['username'] ) ? $p['username'] : '', true );
		$pass = isset( $p['password'] ) ? (string) $p['password'] : '';
		$e = array();
		if ( mb_strlen( $hospital ) > 100 ) { $e['hospital'] = 'hospital_long'; }
		if ( ! preg_match( '/^[A-Za-z0-9._-]{1,30}$/', $username ) || ! validate_username( $username ) ) { $e['username'] = 'username_invalid'; }
		elseif ( username_exists( $username ) ) { $e['username'] = 'username_taken'; }
		if ( ! is_email( $email ) ) { $e['email'] = 'email_invalid'; } elseif ( email_exists( $email ) ) { $e['email'] = 'email_taken'; }
		if ( strlen( $pass ) < 4 ) { $e['password'] = 'password_short'; }
		self::bump( 'register', HOUR_IN_SECONDS );
		if ( $e ) { return self::err( 'pm_validation', 'Please correct the highlighted fields.', 422, $e ); }
		$id = wp_insert_user( array( 'user_login' => $username, 'user_email' => $email, 'user_pass' => $pass, 'display_name' => $username, 'role' => 'pm_pending' ) );
		if ( is_wp_error( $id ) ) { return self::err( 'pm_db', 'Could not create the request.', 500 ); }
		update_user_meta( $id, 'pm_hospital', $hospital );
		update_user_meta( $id, 'pm_requested_at', time() );
		wp_mail( get_option( 'admin_email' ), 'PinoMed: new registration request', "A new account is waiting for approval.\n\nUsername: $username\nEmail: $email\nHospital: $hospital\n\nReview it under Users > PinoMed Requests:\n" . admin_url( 'users.php?page=pinomed-requests' ) );
		do_action( 'pinomed_registration_requested', $id ); // Telegram / n8n notification (class-n8n.php)
		return rest_ensure_response( array( 'ok' => true, 'pending' => true ) );
	}

	public static function logout() {
		wp_logout();
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/* ---------- profile ---------- */
	private static function profile( $u ) {
		$names = wp_roles()->get_names();
		$role = ! empty( $u->roles ) ? $u->roles[0] : '';
		return array(
			'id' => $u->ID, 'username' => $u->user_login, 'full_name' => $u->display_name, 'email' => $u->user_email,
			'hospital' => self::hospital( $u->ID ), 'phone' => (string) get_user_meta( $u->ID, 'pm_phone', true ),
			'role' => $role, 'role_label' => isset( $names[ $role ] ) ? translate_user_role( $names[ $role ] ) : '',
		);
	}

	public static function hospital( $uid ) {
		$h = get_user_meta( $uid, 'pm_hospital', true );
		return (string) ( '' !== $h ? $h : get_user_meta( $uid, 'pm_job', true ) );
	}

	public static function me() { return rest_ensure_response( self::profile( wp_get_current_user() ) ); }

	public static function update_me( $req ) {
		$u = wp_get_current_user();
		$p = $req->get_json_params();
		if ( ! is_array( $p ) ) { return self::err( 'pm_invalid', 'Invalid request.', 400 ); }
		$g = function ( $k, $d ) use ( $p ) { return isset( $p[ $k ] ) ? trim( sanitize_text_field( $p[ $k ] ) ) : $d; };
		$name = $g( 'full_name', $u->display_name ); $hospital = $g( 'hospital', self::hospital( $u->ID ) ); $phone = $g( 'phone', get_user_meta( $u->ID, 'pm_phone', true ) );
		$email = isset( $p['email'] ) ? sanitize_email( $p['email'] ) : $u->user_email;
		$e = array();
		if ( mb_strlen( $name ) < 1 || mb_strlen( $name ) > 100 ) { $e['full_name'] = 'required'; }
		if ( mb_strlen( $hospital ) > 100 ) { $e['hospital'] = 'hospital_long'; }
		if ( '' !== $phone && ! preg_match( '/^[0-9+\-\s()]{7,20}$/', $phone ) ) { $e['phone'] = 'phone_invalid'; }
		$change_email = ( strtolower( $email ) !== strtolower( $u->user_email ) );
		if ( $change_email ) {
			if ( ! is_email( $email ) ) { $e['email'] = 'email_invalid'; }
			elseif ( email_exists( $email ) ) { $e['email'] = 'email_taken'; }
			$cur = isset( $p['current_password'] ) ? (string) $p['current_password'] : '';
			if ( ! wp_check_password( $cur, $u->user_pass, $u->ID ) ) { $e['current_password'] = 'password_wrong'; }
		}
		if ( $e ) { return self::err( 'pm_validation', 'Please correct the highlighted fields.', 422, $e ); }
		// Only these fields can be changed here: roles and capabilities are never accepted from the browser.
		$r = wp_update_user( array( 'ID' => $u->ID, 'first_name' => $name, 'last_name' => '', 'display_name' => $name, 'user_email' => $change_email ? $email : $u->user_email ) );
		if ( is_wp_error( $r ) ) { return self::err( 'pm_db', 'Could not save.', 500 ); }
		update_user_meta( $u->ID, 'pm_phone', $phone );
		update_user_meta( $u->ID, 'pm_hospital', $hospital );
		PinoMed_Database::audit( 'profile_updated', 'user', $u->ID, array( 'email_changed' => $change_email ) );
		return rest_ensure_response( self::profile( get_userdata( $u->ID ) ) );
	}

	public static function password( $req ) {
		$u = wp_get_current_user();
		$p = $req->get_json_params();
		$cur = is_array( $p ) && isset( $p['current_password'] ) ? (string) $p['current_password'] : '';
		$new = is_array( $p ) && isset( $p['new_password'] ) ? (string) $p['new_password'] : '';
		if ( self::over( 'pw:' . $u->ID, 5 ) ) { return self::err( 'pm_rate', 'Too many attempts.', 429 ); }
		$e = array();
		if ( ! wp_check_password( $cur, $u->user_pass, $u->ID ) ) { $e['current_password'] = 'password_wrong'; self::bump( 'pw:' . $u->ID, 15 * MINUTE_IN_SECONDS ); }
		if ( strlen( $new ) < 4 || $new === $cur ) { $e['new_password'] = 'password_short'; }
		if ( $e ) { return self::err( 'pm_validation', 'Please correct the highlighted fields.', 422, $e ); }
		wp_update_user( array( 'ID' => $u->ID, 'user_pass' => $new ) );
		PinoMed_Database::audit( 'password_changed', 'user', $u->ID );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function other_sessions() {
		wp_destroy_other_sessions();
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
