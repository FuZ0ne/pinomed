<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Progressive Web App support: the site can be installed on a phone or computer and opens like an app.
 *  - /pinomed-manifest.webmanifest : app name, icons, colours, shortcuts
 *  - /pinomed-sw.js                : service worker (static files only, see assets/sw.js), served from the site root so it controls the whole site
 *  - /pinomed-offline.html         : the notice shown when the network is down
 * These are virtual files answered by WordPress; nothing is written to the server. Pages and personal data are never cached.
 */
class PinoMed_PWA {
	const SW       = 'pinomed-sw.js';
	const MANIFEST = 'pinomed-manifest.webmanifest';
	const OFFLINE  = 'pinomed-offline.html';
	const TEAL     = '#147D75';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_serve' ), 0 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 2 );
		add_action( 'admin_menu', function () {
			add_options_page( 'PinoMed app', 'PinoMed app', 'manage_options', 'pinomed-app', array( __CLASS__, 'render_admin' ) );
		} );
	}

	public static function base() {
		$p = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		return trailingslashit( $p ? $p : '/' );
	}

	public static function url( $file ) { return home_url( '/' . $file ); }

	/** https://example.com (no path), used to build absolute addresses from site-relative paths. */
	public static function origin() {
		$p = wp_parse_url( home_url( '/' ) );
		return $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}

	/** Public pages whose guest copy is saved for offline use. Pages that need an account are deliberately not in this list. */
	public static function offline_pages() {
		$names = apply_filters( 'pinomed_offline_pages', array( 'home', 'trolleys', 'howto', 'privacy', 'about', 'contact', 'settings' ) );
		$out   = array();
		foreach ( $names as $n ) { $out[ $n ] = self::origin() . PinoMed_Pages::path( $n ); }
		return $out;
	}

	/** For the browser script: where the service worker is and what it may control. */
	public static function js_config() {
		return array( 'sw' => self::url( self::SW ), 'scope' => self::base(), 'version' => PINOMED_VERSION );
	}

	/* ---------- virtual files ---------- */
	public static function maybe_serve() {
		if ( empty( $_SERVER['REQUEST_URI'] ) || is_admin() ) { return; }
		$path = wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$base = self::base();
		if ( $base . self::SW === $path ) { self::serve_sw(); }
		if ( $base . self::MANIFEST === $path ) { self::serve_manifest(); }
		if ( $base . self::OFFLINE === $path ) { self::serve_offline(); }
	}

	private static function send( $type, $body, $cache ) {
		status_header( 200 );
		header( 'Content-Type: ' . $type );
		header( 'Cache-Control: ' . $cache );
		header( 'X-Content-Type-Options: nosniff' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- generated JSON / script / static page, see callers
		exit;
	}

	public static function sw_source() {
		$cfg = array(
			'version' => PINOMED_VERSION,
			'offline' => self::url( self::OFFLINE ),
			'icon'    => PINOMED_URL . 'assets/icons/icon-192.png',
			'assets'  => wp_parse_url( PINOMED_URL . 'assets/', PHP_URL_PATH ),
			'uploads' => wp_parse_url( content_url( '/uploads/' ), PHP_URL_PATH ),
			'origin'  => self::origin(),
			'pages'   => array_values( self::offline_pages() ),
			'trolleys'     => self::origin() . wp_parse_url( rest_url( 'pinomed/v1/trolleys' ), PHP_URL_PATH ),
			'trolleysPath' => wp_parse_url( rest_url( 'pinomed/v1/trolleys' ), PHP_URL_PATH ),
			'langs'   => array( 'fa', 'en' ),
		);
		$js = (string) file_get_contents( PINOMED_DIR . 'assets/sw.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return str_replace( '/*__CONFIG__*/{}', wp_json_encode( $cfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ), $js );
	}

	private static function serve_sw() {
		header( 'Service-Worker-Allowed: ' . self::base() );
		self::send( 'application/javascript; charset=utf-8', self::sw_source(), 'no-cache, max-age=0' );
	}

	public static function manifest() {
		$base  = self::base();
		$paths = PinoMed_Pages::all_paths();
		$short = array( 'trolleys' => 'ترالی‌ها', 'checklists' => 'چک‌لیست‌ها', 'exams' => 'آزمون‌ها' );
		$cuts  = array();
		foreach ( $short as $k => $label ) {
			if ( ! empty( $paths[ $k ] ) ) { $cuts[] = array( 'name' => $label, 'url' => $paths[ $k ], 'icons' => array( array( 'src' => PINOMED_URL . 'assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png' ) ) ); }
		}
		$m = array(
			'id'               => $base,
			'name'             => 'PinoMed',
			'short_name'       => 'PinoMed',
			'description'      => 'ترالی‌های اورژانس، چک‌لیست روزانه، آزمون و دستیار هوشمند برای کارکنان بیمارستان',
			'lang'             => 'fa',
			'dir'              => 'rtl',
			'start_url'        => $base . '?source=pwa',
			'scope'            => $base,
			'display'          => 'standalone',
			'orientation'      => 'any',
			'background_color' => '#F5F6FA',
			'theme_color'      => self::TEAL,
			'icons'            => array(
				array( 'src' => PINOMED_URL . 'assets/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => PINOMED_URL . 'assets/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
				array( 'src' => PINOMED_URL . 'assets/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable' ),
			),
			'shortcuts'        => $cuts,
		);
		return apply_filters( 'pinomed_manifest', $m );
	}

	private static function serve_manifest() {
		self::send( 'application/manifest+json; charset=utf-8', wp_json_encode( self::manifest(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 'public, max-age=3600' );
	}

	/** Self-contained page (inline style and script): it must work with no network at all. */
	private static function serve_offline() {
		$icon  = esc_url( PINOMED_URL . 'assets/icons/icon-192.png' );
		$pages = self::offline_pages();
		$links = '';
		foreach ( array( 'home' => array( 'خانه', 'Home' ), 'trolleys' => array( 'ترالی‌ها', 'Trolleys' ), 'howto' => array( 'راهنمای استفاده', 'How to use' ) ) as $k => $lab ) {
			if ( isset( $pages[ $k ] ) ) { $links .= '<a href="' . esc_url( $pages[ $k ] ) . '" data-fa="' . esc_attr( $lab[0] ) . '" data-en="' . esc_attr( $lab[1] ) . '"></a>'; }
		}
		$html = '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex"><title>PinoMed</title>'
			. '<style>:root{--bg:#F5F6FA;--card:#fff;--tx:#263746;--mu:#566879;--tl:#147D75;--bd:#E1E6EE}html[data-t=dark]{--bg:#121821;--card:#222E3B;--tx:#F1F5F9;--mu:#B8C4D1;--tl:#35A99C;--bd:#344252}'
			. '*{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--tx);font:16px/1.7 Vazirmatn,system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif}'
			. 'main{max-width:420px;width:100%;text-align:center;background:var(--card);border:1px solid var(--bd);border-radius:20px;padding:32px 24px;box-shadow:0 6px 24px rgba(20,53,77,.08)}img{width:84px;height:84px;border-radius:20px}h1{font-size:1.25rem;margin:16px 0 6px}p{margin:0 0 20px;color:var(--mu)}nav{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:18px}nav a{color:var(--tl);font-weight:700;text-decoration:underline;text-underline-offset:3px;padding:8px 4px}nav:empty{display:none}h2{font-size:.95rem;margin:22px 0 0;color:var(--mu);font-weight:600}'
			. 'button{font:inherit;font-weight:700;border:0;border-radius:12px;min-height:46px;padding:0 24px;background:var(--tl);color:#fff;cursor:pointer}button:focus-visible{outline:3px solid var(--tx);outline-offset:3px}</style></head>'
			. '<body><main><img src="' . $icon . '" alt="" width="84" height="84"><h1 id="t"></h1><p id="d"></p><button id="b" type="button"></button><h2 id="s"></h2><nav id="n">' . $links . '</nav></main>'
			. '<script>(function(){var l="fa",t=null;try{l=localStorage.getItem("pm_lang")==="en"?"en":"fa";t=localStorage.getItem("pm_theme")}catch(e){}'
			. 'var dark=t?t==="dark":matchMedia("(prefers-color-scheme: dark)").matches;var h=document.documentElement;h.setAttribute("data-t",dark?"dark":"light");h.lang=l;h.dir=l==="en"?"ltr":"rtl";'
			. 'var s={fa:["اتصال به اینترنت برقرار نیست","این بخش به اینترنت نیاز دارد. به اینترنت وصل شوید و دوباره تلاش کنید. اطلاعات شخصی شما روی این دستگاه ذخیره نمی‌شود.","تلاش دوباره","بخش‌های عمومی ذخیره‌شده:"],'
			. 'en:["You are offline","This part needs the internet. Connect and try again. Your personal data is not stored on this device.","Try again","Saved public pages:"]}[l];'
			. 'document.getElementById("t").textContent=s[0];document.getElementById("d").textContent=s[1];var b=document.getElementById("b");b.textContent=s[2];b.onclick=function(){location.reload()};'
			. 'var n=document.getElementById("n");document.getElementById("s").textContent=n.children.length?s[3]:"";[].forEach.call(n.children,function(a){a.textContent=a.getAttribute("data-"+l)});'
			. 'addEventListener("online",function(){location.reload()})})();</script></body></html>';
		self::send( 'text/html; charset=utf-8', $html, 'no-cache' );
	}

	/* ---------- <head> tags ---------- */
	public static function head() {
		if ( is_admin() || is_feed() || is_robots() || is_embed() ) { return; }
		printf( "<link rel=\"manifest\" href=\"%s\">\n", esc_url( self::url( self::MANIFEST ) ) );
		echo '<meta name="theme-color" content="#F5F6FA" media="(prefers-color-scheme: light)">' . "\n";
		echo '<meta name="theme-color" content="#121821" media="(prefers-color-scheme: dark)">' . "\n";
		printf( "<link rel=\"apple-touch-icon\" href=\"%s\">\n", esc_url( PINOMED_URL . 'assets/icons/apple-touch-icon.png' ) );
		echo '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
		echo '<meta name="apple-mobile-web-app-title" content="PinoMed"><meta name="apple-mobile-web-app-status-bar-style" content="default">' . "\n";
	}

	/* ---------- admin: status screen ---------- */
	private static function check( $url, $needle = '', $type = '' ) {
		$r = wp_remote_get( $url, array( 'timeout' => 8, 'redirection' => 2, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		if ( is_wp_error( $r ) ) { return array( 'warn', 'could not be checked from the server; open the link in your browser to test' ); }
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( 200 !== $code ) { return array( 'bad', 'answers with HTTP ' . $code ); }
		if ( $type && false === stripos( (string) wp_remote_retrieve_header( $r, 'content-type' ), $type ) ) { return array( 'bad', 'is served with the wrong type (' . esc_html( (string) wp_remote_retrieve_header( $r, 'content-type' ) ) . ')' ); }
		if ( $needle && false === strpos( wp_remote_retrieve_body( $r ), $needle ) ) { return array( 'bad', 'does not return the expected content' ); }
		return array( 'ok', 'works' );
	}

	public static function render_admin() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		// do the PUBLIC pages really carry the app settings? (catches a page cache that still serves old pages)
		$home = wp_remote_get( home_url( '/' ), array( 'timeout' => 8, 'redirection' => 2, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		if ( is_wp_error( $home ) ) {
			$cfg_row = array( 'warn', 'could not be checked from the server; view the page source of the home page and search for "pwa"' );
		} elseif ( false !== strpos( wp_remote_retrieve_body( $home ), '"pwa":{' ) ) {
			$cfg_row = array( 'ok', 'the home page contains the app settings' );
		} else {
			$cfg_row = array( 'bad', 'the home page does NOT contain the app settings: a page cache is serving an old page (purge it), or some plugin files are not updated' );
		}
		$rows = array(
			array( 'Plugin version loaded', array( 'ok', PINOMED_VERSION ) ),
			array( 'App settings in pages', $cfg_row ),
			array( 'HTTPS', is_ssl() || 0 === strpos( home_url(), 'https://' ) ? array( 'ok', 'the site uses HTTPS' ) : array( 'bad', 'the site is not on HTTPS: browsers only allow installing from HTTPS' ) ),
			array( 'App manifest', self::check( self::url( self::MANIFEST ), '"standalone"', 'json' ), self::url( self::MANIFEST ) ),
			array( 'Service worker', self::check( self::url( self::SW ), 'PinoMed service worker', 'javascript' ), self::url( self::SW ) ),
			array( 'Offline page', self::check( self::url( self::OFFLINE ), 'PinoMed' ), self::url( self::OFFLINE ) ),
		);
		foreach ( array( 'icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png' ) as $f ) {
			$rows[] = array( 'Icon ' . $f, file_exists( PINOMED_DIR . 'assets/icons/' . $f ) ? array( 'ok', 'present' ) : array( 'bad', 'missing from the plugin' ) );
		}
		$icons = array( 'ok' => '&#9989;', 'warn' => '&#9888;&#65039;', 'bad' => '&#10060;' );
		echo '<div class="wrap"><h1>PinoMed app (PWA)</h1><p>This makes the site installable: staff can add it to their phone or computer and it opens full screen like an app. The public parts (trolleys, guides, privacy, about, contact, settings) are saved on the device so they open without internet. Anything that needs an account (checklists, exams, profile, chats, results) is never stored.</p>';
		echo '<table class="widefat striped" style="max-width:820px"><tbody>';
		$bad = false;
		foreach ( $rows as $r ) {
			if ( 'bad' === $r[1][0] ) { $bad = true; }
			echo '<tr><td style="width:190px"><strong>' . esc_html( $r[0] ) . '</strong></td><td>' . $icons[ $r[1][0] ] . ' ' . esc_html( $r[1][1] ) . '</td><td>' . ( isset( $r[2] ) ? '<a href="' . esc_url( $r[2] ) . '" target="_blank" rel="noopener">open</a>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
		if ( $bad ) {
			echo '<h2>If a line is red</h2><p>"App settings in pages" red: clear every cache (the page cache of your caching plugin, the CDN such as Cloudflare, and the object cache), then reload. If it stays red, a plugin file was not replaced when updating: upload the complete plugin zip again instead of single files.</p>';
			echo '<h2>If a file answers with 404</h2><p>Some web-server settings answer 404 for unknown <code>.js</code> files before WordPress sees the request. For nginx add this to the site configuration and reload nginx:</p>';
			echo '<pre style="background:#fff;border:1px solid #c3c4c7;padding:10px;max-width:820px;overflow:auto">location = /' . esc_html( self::SW ) . " { try_files \$uri /index.php?\$args; }\nlocation = /" . esc_html( self::MANIFEST ) . " { try_files \$uri /index.php?\$args; }\nlocation = /" . esc_html( self::OFFLINE ) . ' { try_files $uri /index.php?$args; }</pre>';
			echo '<p>Pretty permalinks must be enabled (Settings &rarr; Permalinks: anything except "Plain"). If a caching plugin or CDN caches these files, exclude them from the cache.</p>';
		}
		echo '<h2>How staff install it</h2><ul style="list-style:disc;margin-inline-start:22px"><li><strong>Android (Chrome):</strong> Settings page of the site &rarr; "Install app", or the browser menu &rarr; "Install app".</li><li><strong>iPhone / iPad (Safari):</strong> Share button &rarr; "Add to Home Screen".</li><li><strong>Windows / Mac (Chrome or Edge):</strong> install icon in the address bar, or menu &rarr; "Install PinoMed".</li></ul></div>';
	}
}
