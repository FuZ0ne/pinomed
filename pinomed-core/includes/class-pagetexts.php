<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Edit the long pages (About, Contact, How to Use, Privacy) from wp-admin: Settings > PinoMed page texts.
 * Defaults live in assets/pages-data.json (same content as the page scripts). Only changes are stored (option
 * pm_page_overrides = page => lang => data) and printed to the page, where PM.pd() in pinomed.js prefers them.
 * Every saved value is checked against the structure of the default so a bad edit can never break a page.
 */
class PinoMed_PageTexts {
	const OPT = 'pm_page_overrides';

	public static function pages() {
		return array( 'about' => 'About us', 'contact' => 'Contact us (texts)', 'howto' => 'How to use', 'privacy' => 'Privacy policy' );
	}

	public static function init() {
		add_action( 'admin_menu', function () {
			add_options_page( 'PinoMed page texts', 'PinoMed page texts', 'manage_options', 'pinomed-pages', array( __CLASS__, 'render' ) );
		} );
		add_action( 'admin_init', function () {
			register_setting( 'pinomed_pages', self::OPT, array( 'type' => 'array', 'default' => array(), 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
		} );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function defaults() {
		static $d = null;
		if ( null !== $d ) { return $d; }
		$d = array();
		$file = PINOMED_DIR . 'assets/pages-data.json';
		if ( file_exists( $file ) ) {
			$j = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $j ) ) { $d = $j; }
		}
		return $d;
	}

	/** page => lang => data (only what the administrator changed) */
	public static function overrides() {
		$o = get_option( self::OPT, array() );
		$out = array();
		if ( ! is_array( $o ) ) { return $out; }
		foreach ( self::pages() as $p => $label ) {
			foreach ( array( 'fa', 'en' ) as $l ) {
				if ( ! empty( $o[ $p ][ $l ] ) && is_array( $o[ $p ][ $l ] ) ) { $out[ $p ][ $l ] = $o[ $p ][ $l ]; }
			}
		}
		return $out;
	}

	/* ---------- structure check ---------- */
	private static function is_list( $a ) { return is_array( $a ) && array_keys( $a ) === range( 0, count( $a ) - 1 ) || array() === $a; }

	/** Describes the default value: array( 's' ) string, array( 'l', shape ) list, array( 'tuple' ) two strings, array( 'o', keys ) object. */
	private static function shape( $v, $key = '' ) {
		if ( is_string( $v ) ) { return array( 's' ); }
		if ( ! is_array( $v ) ) { return array( 's' ); }
		if ( 'note' === $key && self::is_list( $v ) && 2 === count( $v ) ) { return array( 'tuple' ); }
		if ( self::is_list( $v ) ) {
			if ( ! $v || is_string( $v[0] ) ) { return array( 'l', array( 's' ) ); }
			$keys = array();
			foreach ( $v as $el ) {
				foreach ( (array) $el as $k => $x ) {
					$sh = self::shape( $x, (string) $k );
					if ( ! isset( $keys[ $k ] ) ) { $keys[ $k ] = array( 'shape' => $sh, 'n' => 0 ); } else { $keys[ $k ]['shape'] = self::merge( $keys[ $k ]['shape'], $sh ); }
					$keys[ $k ]['n']++;
				}
			}
			foreach ( $keys as $k => $info ) { $keys[ $k ]['req'] = count( $v ) === $info['n']; }
			return array( 'l', array( 'o', $keys ) );
		}
		$keys = array();
		foreach ( $v as $k => $x ) { $keys[ $k ] = array( 'shape' => self::shape( $x, (string) $k ), 'req' => true ); }
		return array( 'o', $keys );
	}

	/** Combines two shapes of the same field seen in different list elements (so every block type or key is known). */
	private static function merge( $a, $b ) {
		if ( array( 's' ) === $a && 'o' === $b[0] ) { return $b; }
		if ( 'l' === $a[0] && 'l' === $b[0] ) { return array( 'l', self::merge( $a[1], $b[1] ) ); }
		if ( 'o' === $a[0] && 'o' === $b[0] ) {
			$keys = $a[1];
			foreach ( $b[1] as $k => $i ) {
				if ( isset( $keys[ $k ] ) ) { $keys[ $k ] = array( 'shape' => self::merge( $keys[ $k ]['shape'], $i['shape'] ), 'req' => $keys[ $k ]['req'] && $i['req'] ); }
				else { $keys[ $k ] = array( 'shape' => $i['shape'], 'req' => false ); }
			}
			foreach ( $keys as $k => $i ) { if ( ! isset( $b[1][ $k ] ) ) { $keys[ $k ]['req'] = false; } }
			return array( 'o', $keys );
		}
		return $a;
	}

	/** Returns the cleaned value, or null if it does not fit the shape. */
	private static function conform( $v, $sh ) {
		switch ( $sh[0] ) {
			case 's':
				return is_string( $v ) ? mb_substr( trim( sanitize_textarea_field( $v ) ), 0, 5000 ) : null;
			case 'tuple':
				if ( ! is_array( $v ) || 2 !== count( $v ) || ! isset( $v[0], $v[1] ) || ! is_string( $v[0] ) || ! is_string( $v[1] ) ) { return null; }
				return array( 'w' === $v[0] ? 'w' : 'i', mb_substr( trim( sanitize_textarea_field( $v[1] ) ), 0, 5000 ) );
			case 'l':
				if ( ! is_array( $v ) || count( $v ) > 300 ) { return null; }
				$out = array();
				foreach ( $v as $el ) {
					$c = self::conform( $el, $sh[1] );
					if ( null === $c ) { return null; }
					if ( 's' === $sh[1][0] && '' === $c ) { continue; } // blank lines are dropped
					$out[] = $c;
				}
				return $out;
			case 'o':
				if ( ! is_array( $v ) || self::is_list( $v ) && $v ) { return null; }
				$out = array();
				foreach ( $sh[1] as $k => $info ) {
					if ( ! array_key_exists( $k, $v ) ) {
						if ( ! empty( $info['req'] ) ) { return null; }
						continue;
					}
					$c = self::conform( $v[ $k ], $info['shape'] );
					if ( null === $c ) { return null; }
					$out[ $k ] = $c;
				}
				return $out;
		}
		return null;
	}

	public static function sanitize( $in ) {
		$def = self::defaults();
		$res = self::overrides();
		if ( ! is_array( $in ) ) { return $res; }
		foreach ( self::pages() as $p => $label ) {
			if ( empty( $in[ $p ] ) || ! is_array( $in[ $p ] ) || ! isset( $def[ $p ] ) ) { continue; }
			foreach ( array( 'fa', 'en' ) as $l ) {
				if ( ! isset( $in[ $p ][ $l ] ) || ! isset( $def[ $p ][ $l ] ) ) { continue; }
				$raw = $in[ $p ][ $l ];
				if ( is_string( $raw ) ) { $raw = '' === trim( $raw ) ? '' : json_decode( $raw, true ); }
				if ( '' === $raw ) { unset( $res[ $p ][ $l ] ); continue; } // reset to default
				$clean = is_array( $raw ) ? self::conform( $raw, self::shape( $def[ $p ][ $l ] ) ) : null;
				if ( null === $clean ) {
					add_settings_error( self::OPT, 'pm_pd_bad_' . $p . $l, 'The ' . $label . ' (' . $l . ') text was not saved because its structure was not valid. The previous version was kept.' );
					continue;
				}
				if ( $clean == $def[ $p ][ $l ] ) { unset( $res[ $p ][ $l ] ); } else { $res[ $p ][ $l ] = $clean; }
			}
		}
		return array_filter( $res );
	}

	/* ---------- admin screen ---------- */
	private static function current_page() {
		$p = isset( $_GET['pg'] ) ? sanitize_key( wp_unslash( $_GET['pg'] ) ) : 'about'; // phpcs:ignore WordPress.Security.NonceVerification
		return isset( self::pages()[ $p ] ) ? $p : 'about';
	}

	public static function assets( $hook ) {
		if ( 'settings_page_pinomed-pages' !== $hook ) { return; }
		$p = self::current_page();
		$def = self::defaults();
		if ( empty( $def[ $p ] ) ) { return; }
		$ov = self::overrides();
		wp_enqueue_script( 'pm-pagetexts', PINOMED_URL . 'assets/admin-pagetexts.js', array(), PINOMED_VERSION, true );
		$data = array(
			'page' => $p,
			'def'  => $def[ $p ],
			'cur'  => array( 'fa' => isset( $ov[ $p ]['fa'] ) ? $ov[ $p ]['fa'] : null, 'en' => isset( $ov[ $p ]['en'] ) ? $ov[ $p ]['en'] : null ),
		);
		wp_add_inline_script( 'pm-pagetexts', 'window.PMP=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$p = self::current_page();
		echo '<div class="wrap"><h1>PinoMed page texts</h1>';
		settings_errors( self::OPT );
		echo '<h2 class="nav-tab-wrapper">';
		foreach ( self::pages() as $k => $label ) {
			printf( '<a class="nav-tab %s" href="%s">%s</a>', $k === $p ? 'nav-tab-active' : '', esc_url( add_query_arg( array( 'page' => 'pinomed-pages', 'pg' => $k ), admin_url( 'options-general.php' ) ) ), esc_html( $label ) );
		}
		echo '</h2>';
		echo '<p>Edit the wording of this page section by section, in Persian and English. Only your changes are stored; press <em>Reset this language</em> to return to the default text. Text in [square brackets] is highlighted on the privacy page: use it for placeholders such as [organization name]. The look of the page (icons, colours, layout) is not editable here. For short texts such as buttons use <a href="' . esc_url( admin_url( 'options-general.php?page=pinomed-texts' ) ) . '">PinoMed texts</a>.</p>';
		echo '<style>#pmp-root .pmp-item{border:1px solid #c3c4c7;border-radius:6px;background:#fff;margin:0 0 8px;padding:6px 10px}#pmp-root .pmp-item>summary{cursor:pointer;font-weight:600;padding:4px 0}#pmp-root .pmp-f{margin:8px 0}#pmp-root .pmp-f>label{display:block;font-size:12px;color:#50575e;margin-bottom:2px}#pmp-root textarea{width:100%}#pmp-root .pmp-bar{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0}#pmp-root .pmp-lock{color:#787c82;font-size:12px}</style>';
		echo '<form method="post" action="options.php" id="pmp-form">';
		settings_fields( 'pinomed_pages' );
		printf( '<input type="hidden" name="%1$s[%2$s][fa]" id="pmp-out-fa" value=""><input type="hidden" name="%1$s[%2$s][en]" id="pmp-out-en" value="">', esc_attr( self::OPT ), esc_attr( $p ) );
		echo '<p><button type="button" class="button" id="pmp-tab-fa">Persian (فارسی)</button> <button type="button" class="button" id="pmp-tab-en">English</button> <button type="button" class="button-link button-link-delete" id="pmp-reset">Reset this language to default</button></p>';
		echo '<div id="pmp-root"></div>';
		submit_button( 'Save this page' );
		echo '</form><p class="description">If a caching plugin is active, clear its cache after saving.</p></div>';
	}
}
