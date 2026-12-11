<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Loads the shared PinoMed shell (header, bottom bar, chat, styles, scripts) once for every PinoMed page, and renders page shortcodes. */
class PinoMed_Frontend {
	const LOGO_W = 333;
	const LOGO_H = 288;
	private static $forced = false;
	private static $core_done = false;

	public static function init() {
		add_shortcode( 'pinomed_page', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_footer', array( __CLASS__, 'shell' ), 5 );
	}

	private static function editor_mode() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) { return false; }
		$p = \Elementor\Plugin::$instance;
		return ( $p->editor && $p->editor->is_edit_mode() ) || ( $p->preview && $p->preview->is_preview_mode() );
	}

	public static function active() {
		if ( self::$forced ) { return true; }
		static $a = null;
		if ( null !== $a ) { return $a; }
		$a = false;
		if ( is_admin() || is_feed() || is_embed() || self::editor_mode() ) { return $a; }
		if ( is_singular( 'page' ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post ) {
				$slugs = array();
				foreach ( PinoMed_Pages::map() as $def ) { if ( '' !== $def[0] ) { $slugs[] = $def[0]; } }
				$a = in_array( $post->post_name, $slugs, true ) || has_shortcode( (string) $post->post_content, 'pinomed_page' );
			}
		}
		$a = (bool) apply_filters( 'pinomed_show_shell', $a );
		return $a;
	}

	public static function config() {
		$contact = array_filter( array(
			'email' => (string) get_option( 'pm_contact_email', '' ),
		) );
		return array(
			'version' => PINOMED_VERSION,
			'api' => untrailingslashit( (string) wp_parse_url( rest_url( 'pinomed/v1' ), PHP_URL_PATH ) ),
			'pages' => PinoMed_Pages::all_paths(),
			'contact' => (object) $contact,
			'texts' => (object) PinoMed_Texts::overrides(),
			'pwa' => PinoMed_PWA::js_config(),
		);
	}

	private static function core() {
		if ( self::$core_done ) { return; }
		self::$core_done = true;
		// Persian font. Return an empty string from the filter to disable it (for example if you self-host the font).
		$font = apply_filters( 'pinomed_font_url', 'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;700&display=swap' );
		if ( $font ) { wp_enqueue_style( 'pinomed-font', $font, array(), null ); }
		wp_enqueue_style( 'pinomed', PINOMED_URL . 'assets/pinomed.css', array(), PINOMED_VERSION );
		wp_enqueue_script( 'pinomed', PINOMED_URL . 'assets/pinomed.js', array(), PINOMED_VERSION, true );
		wp_add_inline_script( 'pinomed', 'window.PINOMED=' . wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	public static function enqueue() { if ( self::active() ) { self::core(); } }

	/** Applies the saved theme and language before the page paints, so there is no flash. */
	public static function head() {
		if ( ! self::active() ) { return; }
		echo '<script>(function(){var d=document.documentElement,t=null,l="fa";try{t=localStorage.getItem("pm_theme");l=localStorage.getItem("pm_lang")==="en"?"en":"fa"}catch(e){}var m=t?t:(matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light");d.setAttribute("data-pm-theme",m);d.lang=l;d.dir=l==="en"?"ltr":"rtl"})();</script>' . "\n";
	}

	public static function body_class( $c ) {
		if ( self::active() ) { $c[] = 'pm-on'; }
		return $c;
	}

	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'name' => '' ), $atts, 'pinomed_page' );
		$name = sanitize_key( $a['name'] );
		if ( ! array_key_exists( $name, PinoMed_Pages::map() ) ) { return ''; }
		if ( self::editor_mode() ) {
			return '<div style="padding:24px;border:2px dashed #147D75;border-radius:12px;text-align:center;font-family:sans-serif">PinoMed page: <strong>' . esc_html( $name ) . '</strong><br>It is shown on the live page (the editor does not load it).</div>';
		}
		self::$forced = true;
		self::core();
		if ( file_exists( PINOMED_DIR . 'assets/pages/' . $name . '.css' ) ) { wp_enqueue_style( 'pinomed-page-' . $name, PINOMED_URL . 'assets/pages/' . $name . '.css', array( 'pinomed' ), PINOMED_VERSION ); }
		if ( file_exists( PINOMED_DIR . 'assets/pages/' . $name . '.js' ) ) { wp_enqueue_script( 'pinomed-page-' . $name, PINOMED_URL . 'assets/pages/' . $name . '.js', array( 'pinomed' ), PINOMED_VERSION, true ); }
		$pd = PinoMed_PageTexts::overrides();
		if ( ! empty( $pd[ $name ] ) && file_exists( PINOMED_DIR . 'assets/pages/' . $name . '.js' ) ) {
			wp_add_inline_script( 'pinomed-page-' . $name, 'window.PINOMED_PD=window.PINOMED_PD||{};window.PINOMED_PD[' . wp_json_encode( $name ) . ']=' . wp_json_encode( $pd[ $name ], JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		}
		$file = PINOMED_DIR . 'templates/' . $name . '.html';
		$html = file_exists( $file ) ? (string) file_get_contents( $file ) : '';
		return '<div class="pm-view" data-pm-page="' . esc_attr( $name ) . '">' . $html . '</div>';
	}

	public static function shell() {
		if ( ! self::active() ) { return; }
		$file = PINOMED_DIR . 'templates/shell.html';
		if ( ! file_exists( $file ) ) { return; }
		echo str_replace( array( '{{LOGO_URL}}', '{{LOGO_W}}', '{{LOGO_H}}' ), array( esc_url( PINOMED_URL . 'assets/logo.webp' ), self::LOGO_W, self::LOGO_H ), (string) file_get_contents( $file ) );
	}
}
