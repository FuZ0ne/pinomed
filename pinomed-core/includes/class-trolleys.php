<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class PinoMed_Trolleys {
	const NONCE = 'pm_trolley_save';
	const MAX_IMAGE_BYTES = 5242880; // 5 MB
	const IMAGE_TYPES = array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' );
	/** Optional detail sections of an item, in display order. Each is stored as s_<key> (Persian) and s_<key>_en (English). */
	const SECTIONS = array( 'intro', 'usage', 'types', 'effects', 'nursing' );

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_pm_trolley', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_head', array( __CLASS__, 'rest_nonce' ), 1 );
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'allow_public_routes' ), 999 );
	}

	private static function current_route() {
		global $wp;
		if ( ! empty( $wp->query_vars['rest_route'] ) ) { return '/' . ltrim( $wp->query_vars['rest_route'], '/' ); }
		if ( isset( $_GET['rest_route'] ) ) { return '/' . ltrim( sanitize_text_field( wp_unslash( $_GET['rest_route'] ) ), '/' ); }
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		$prefix = '/' . rest_get_url_prefix() . '/';
		$pos = strpos( $uri, $prefix );
		return false !== $pos ? '/' . ltrim( substr( $uri, $pos + strlen( $prefix ) ), '/' ) : '';
	}

	/**
	 * Some security plugins reject every REST request from visitors who are not logged in. Trolley browsing (and the
	 * login/registration forms) must work for everyone, so these few read-only/public routes are let through.
	 * Everything else keeps whatever protection the site has.
	 */
	public static function allow_public_routes( $result ) {
		if ( ! is_wp_error( $result ) ) { return $result; }
		$route = rtrim( self::current_route(), '/' );
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET';
		if ( 'GET' === $method && preg_match( '#^/pinomed/v1/(trolleys(/\d+)?|exams|auth/config)$#', $route ) ) { return true; }
		if ( 'POST' === $method && preg_match( '#^/pinomed/v1/auth/(login|register)$#', $route ) ) { return true; }
		if ( 'POST' === $method && preg_match( '#^/pinomed/v1/registrations/decide$#', $route ) ) { return true; } // protected by the shared-secret header
		return $result;
	}

	/** Cookie-authenticated REST calls need this nonce on the page. */
	public static function rest_nonce() {
		if ( is_user_logged_in() ) {
			echo '<script>window.wpApiSettings={root:' . wp_json_encode( esc_url_raw( rest_url() ) ) . ',nonce:' . wp_json_encode( wp_create_nonce( 'wp_rest' ) ) . '};</script>' . "\n";
		}
	}

	/* ---------- Admin UI ---------- */
	public static function add_box() {
		add_meta_box( 'pm_trolley_data', 'Trolley data', array( __CLASS__, 'render_box' ), 'pm_trolley', 'normal', 'high' );
	}

	public static function admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
		$screen = get_current_screen();
		if ( ! $screen || 'pm_trolley' !== $screen->post_type ) { return; }
		wp_enqueue_media();
		wp_enqueue_script( 'pm-trolley-admin', PINOMED_URL . 'assets/admin-trolley.js', array(), PINOMED_VERSION, true );
		$imgs = array();
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$cfg = $post_id ? get_post_meta( $post_id, '_pm_config', true ) : array();
		if ( is_array( $cfg ) && ! empty( $cfg['compartments'] ) ) {
			foreach ( $cfg['compartments'] as $c ) {
				foreach ( $c['items'] as $it ) {
					$id = isset( $it['image_id'] ) ? absint( $it['image_id'] ) : 0;
					if ( $id && wp_attachment_is_image( $id ) ) { $imgs[ $id ] = (string) wp_get_attachment_image_url( $id, 'thumbnail' ); }
				}
			}
		}
		wp_localize_script( 'pm-trolley-admin', 'PMT', array( 'imgs' => $imgs, 'maxBytes' => self::MAX_IMAGE_BYTES, 'types' => self::IMAGE_TYPES ) );
		wp_register_style( 'pm-trolley-admin', false, array(), PINOMED_VERSION );
		wp_enqueue_style( 'pm-trolley-admin' );
		wp_add_inline_style( 'pm-trolley-admin', '#pm-editor .pmc{border:1px solid #c3c4c7;border-radius:6px;margin:0 0 16px;background:#fff}#pm-editor .pmc>header{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:10px;background:#f6f7f7;border-bottom:1px solid #c3c4c7}#pm-editor .pmc>header input{flex:1;min-width:140px}#pm-editor .pmi{display:grid;grid-template-columns:1fr 1fr 110px;gap:8px;padding:12px;border-bottom:1px solid #eee}#pm-editor .pmi label{display:block;font-size:12px;color:#50575e}#pm-editor .pmi input,#pm-editor .pmi textarea{width:100%}#pm-editor .pmi .wide{grid-column:1/-1}#pm-editor .pmimg{display:flex;gap:10px;align-items:center;flex-wrap:wrap}#pm-editor .pmimg img{width:84px;height:84px;object-fit:cover;border:1px solid #c3c4c7;border-radius:4px;background:#f6f7f7}#pm-editor .pmbar{display:flex;gap:6px;padding:10px;flex-wrap:wrap}#pm-editor .pmsec{border:1px solid #dcdcde;border-radius:6px;padding:8px 10px;background:#fafafa}#pm-editor .pmsec>summary{cursor:pointer;font-weight:600}#pm-editor .pmsec .pair{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px}#pm-editor .pmsec .pair>strong{grid-column:1/-1;font-size:12px}#pm-editor .pmempty{width:84px;height:84px;border:1px dashed #c3c4c7;border-radius:4px;display:grid;place-items:center;color:#787c82;font-size:12px}' );
	}

	public static function render_box( $post ) {
		wp_nonce_field( self::NONCE, 'pm_nonce' );
		$m = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
		$cfg = $m( '_pm_config' );
		$fields = array(
			'_pm_department'    => 'Department (Persian)',
			'_pm_department_en' => 'Department (English)',
			'_pm_title_en'      => 'Title (English)',
		);
		echo '<table class="form-table">';
		foreach ( $fields as $k => $label ) {
			printf( '<tr><th><label for="%1$s">%2$s</label></th><td><input type="text" class="regular-text" id="%1$s" name="%1$s" value="%3$s"></td></tr>', esc_attr( $k ), esc_html( $label ), esc_attr( $m( $k ) ) );
		}
		foreach ( array( '_pm_instructions' => 'Inspection instructions (Persian)', '_pm_instructions_en' => 'Inspection instructions (English, reviewed)' ) as $k => $label ) {
			printf( '<tr><th><label for="%1$s">%2$s</label></th><td><textarea class="large-text" rows="4" id="%1$s" name="%1$s">%3$s</textarea></td></tr>', esc_attr( $k ), esc_html( $label ), esc_textarea( $m( $k ) ) );
		}
		printf( '<tr><th>Archived</th><td><label><input type="checkbox" name="_pm_archived" value="1" %s> Hide from visitors (keep the record)</label></td></tr>', checked( $m( '_pm_archived' ), '1', false ) );
		echo '</table>';
		echo '<h3>Drawers / levels and equipment</h3><p class="description">Each compartment is a shelf of the trolley. Add items with their approved quantity, description and an optional photo. Quantities and details must come from hospital-approved configuration.</p>';
		echo '<div id="pm-editor"></div>';
		echo '<details style="margin-top:12px"><summary>Advanced: raw JSON (kept in sync with the editor above)</summary><textarea class="large-text code" rows="12" id="pm_config" name="pm_config">' . esc_textarea( $cfg ? wp_json_encode( $cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) : '' ) . '</textarea></details>';
	}

	public static function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( ! isset( $_POST['pm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pm_nonce'] ) ), self::NONCE ) ) { return; }
		if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
		foreach ( array( '_pm_department', '_pm_department_en', '_pm_title_en' ) as $k ) {
			update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '' );
		}
		foreach ( array( '_pm_instructions', '_pm_instructions_en' ) as $k ) {
			update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) : '' );
		}
		update_post_meta( $post_id, '_pm_archived', empty( $_POST['_pm_archived'] ) ? '' : '1' );
		$raw = isset( $_POST['pm_config'] ) ? trim( wp_unslash( $_POST['pm_config'] ) ) : '';
		if ( '' === $raw ) { update_post_meta( $post_id, '_pm_config', array() ); return; }
		$clean = self::clean_config( json_decode( $raw, true ) );
		if ( is_wp_error( $clean ) ) {
			set_transient( 'pm_cfg_err_' . get_current_user_id(), $clean->get_error_message(), 60 );
			return; // keep the previously saved configuration
		}
		update_post_meta( $post_id, '_pm_config', $clean );
	}

	public static function notice() {
		$k = 'pm_cfg_err_' . get_current_user_id();
		$e = get_transient( $k );
		if ( $e ) {
			delete_transient( $k );
			echo '<div class="notice notice-error"><p>Equipment configuration not saved: ' . esc_html( $e ) . ' The previous configuration was kept.</p></div>';
		}
	}

	/** Validates an attachment used as an item image: must be an image of an allowed type and size. Returns the ID or a WP_Error. */
	private static function valid_image( $id ) {
		$id = absint( $id );
		if ( ! $id ) { return 0; }
		if ( 'attachment' !== get_post_type( $id ) || ! wp_attachment_is_image( $id ) ) { return new WP_Error( 'pm_cfg', 'Image #' . $id . ' is not a valid image attachment.' ); }
		if ( ! in_array( get_post_mime_type( $id ), self::IMAGE_TYPES, true ) ) { return new WP_Error( 'pm_cfg', 'Image #' . $id . ' must be JPG, PNG, WebP or GIF.' ); }
		$file = get_attached_file( $id );
		if ( $file && file_exists( $file ) && filesize( $file ) > self::MAX_IMAGE_BYTES ) { return new WP_Error( 'pm_cfg', 'Image #' . $id . ' is larger than 5 MB.' ); }
		return $id;
	}

	public static function clean_config( $d ) {
		if ( ! is_array( $d ) || ! isset( $d['compartments'] ) || ! is_array( $d['compartments'] ) ) {
			return new WP_Error( 'pm_cfg', 'Invalid JSON: expected an object with a "compartments" list.' );
		}
		$out = array( 'compartments' => array() );
		$keys = array();
		foreach ( $d['compartments'] as $c ) {
			if ( ! is_array( $c ) || empty( $c['name'] ) ) { return new WP_Error( 'pm_cfg', 'Every compartment needs a name.' ); }
			$cc = array( 'name' => sanitize_text_field( $c['name'] ), 'name_en' => isset( $c['name_en'] ) ? sanitize_text_field( $c['name_en'] ) : '', 'items' => array() );
			$items = ( isset( $c['items'] ) && is_array( $c['items'] ) ) ? $c['items'] : array();
			foreach ( $items as $it ) {
				$key = isset( $it['key'] ) ? sanitize_key( $it['key'] ) : '';
				if ( '' === $key || empty( $it['name'] ) ) { return new WP_Error( 'pm_cfg', 'Every item needs a name (and an internal key).' ); }
				if ( isset( $keys[ $key ] ) ) { return new WP_Error( 'pm_cfg', 'Duplicate item key: ' . $key ); }
				$keys[ $key ] = 1;
				$img = self::valid_image( isset( $it['image_id'] ) ? $it['image_id'] : 0 );
				if ( is_wp_error( $img ) ) { return $img; }
				$cc['items'][] = array(
					'key' => $key, 'name' => sanitize_text_field( $it['name'] ), 'name_en' => isset( $it['name_en'] ) ? sanitize_text_field( $it['name_en'] ) : '',
					'qty' => isset( $it['qty'] ) ? absint( $it['qty'] ) : 0,
					'details' => isset( $it['details'] ) ? sanitize_textarea_field( $it['details'] ) : '', 'details_en' => isset( $it['details_en'] ) ? sanitize_textarea_field( $it['details_en'] ) : '',
					'image_id' => $img,
				);
				$last = count( $cc['items'] ) - 1;
				foreach ( self::SECTIONS as $sec ) {
					$cc['items'][ $last ][ 's_' . $sec ]         = isset( $it[ 's_' . $sec ] ) ? sanitize_textarea_field( $it[ 's_' . $sec ] ) : '';
					$cc['items'][ $last ][ 's_' . $sec . '_en' ] = isset( $it[ 's_' . $sec . '_en' ] ) ? sanitize_textarea_field( $it[ 's_' . $sec . '_en' ] ) : '';
				}
			}
			$out['compartments'][] = $cc;
		}
		return $out;
	}

	/* ---------- REST (public, read-only) ---------- */
	public static function routes() {
		register_rest_route( 'pinomed/v1', '/trolleys', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_list' ), 'permission_callback' => '__return_true' ) );
		register_rest_route( 'pinomed/v1', '/trolleys/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_one' ), 'permission_callback' => '__return_true' ) );
	}

	private static function pick( $arr, $k, $lang ) {
		if ( 'en' === $lang && ! empty( $arr[ $k . '_en' ] ) ) { return $arr[ $k . '_en' ]; }
		return isset( $arr[ $k ] ) ? $arr[ $k ] : '';
	}

	private static function meta_pick( $id, $k, $lang ) {
		if ( 'en' === $lang ) { $en = get_post_meta( $id, $k . '_en', true ); if ( $en ) { return $en; } }
		return (string) get_post_meta( $id, $k, true );
	}

	public static function visible( $post ) {
		return $post && 'pm_trolley' === $post->post_type && 'publish' === $post->post_status && '1' !== get_post_meta( $post->ID, '_pm_archived', true );
	}

	private static function lang( $req ) { return 'en' === $req->get_param( 'lang' ) ? 'en' : 'fa'; }

	/** Image data for the public API (WordPress-generated sizes, responsive srcset). */
	private static function image( $id ) {
		$id = absint( $id );
		if ( ! $id || ! wp_attachment_is_image( $id ) ) { return null; }
		$m = wp_get_attachment_image_src( $id, 'medium_large' );
		$l = wp_get_attachment_image_src( $id, 'large' );
		if ( ! $m ) { return null; }
		return array(
			'url' => $m[0], 'w' => (int) $m[1], 'h' => (int) $m[2],
			'srcset' => (string) wp_get_attachment_image_srcset( $id, 'medium_large' ),
			'thumb' => (string) wp_get_attachment_image_url( $id, 'thumbnail' ),
			'full' => $l ? $l[0] : $m[0],
		);
	}

	public static function rest_list( $req ) {
		$lang = self::lang( $req );
		$q = new WP_Query( array( 'post_type' => 'pm_trolley', 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true,
			'meta_query' => array( 'relation' => 'OR', array( 'key' => '_pm_archived', 'compare' => 'NOT EXISTS' ), array( 'key' => '_pm_archived', 'value' => '1', 'compare' => '!=' ) ) ) );
		$out = array();
		foreach ( $q->posts as $p ) {
			// Shelf and item names (current language) so the trolleys page can search inside each trolley.
			$cfg = get_post_meta( $p->ID, '_pm_config', true );
			$shelves = array();
			$items   = array();
			if ( is_array( $cfg ) && ! empty( $cfg['compartments'] ) ) {
				foreach ( $cfg['compartments'] as $c ) {
					$cn = self::pick( $c, 'name', $lang );
					$shelves[] = $cn;
					if ( empty( $c['items'] ) || ! is_array( $c['items'] ) ) { continue; }
					foreach ( $c['items'] as $it ) {
						$in = self::pick( $it, 'name', $lang );
						if ( '' !== $in ) { $items[] = array( 'n' => $in, 'c' => $cn ); }
					}
				}
			}
			$out[] = array(
				'shelves' => $shelves,
				'items' => $items,
				'id' => $p->ID,
				'title' => ( 'en' === $lang && get_post_meta( $p->ID, '_pm_title_en', true ) ) ? get_post_meta( $p->ID, '_pm_title_en', true ) : get_the_title( $p ),
				'department' => self::meta_pick( $p->ID, '_pm_department', $lang ),
				'excerpt' => wp_strip_all_tags( $p->post_excerpt ),
				'image' => (string) get_the_post_thumbnail_url( $p, 'medium' ),
			);
		}
		return rest_ensure_response( $out );
	}

	public static function rest_one( $req ) {
		$p = get_post( (int) $req['id'] );
		if ( ! self::visible( $p ) ) { return new WP_Error( 'pm_not_found', 'Trolley not found', array( 'status' => 404 ) ); }
		$lang = self::lang( $req );
		$cfg = get_post_meta( $p->ID, '_pm_config', true );
		$comps = array();
		if ( is_array( $cfg ) && ! empty( $cfg['compartments'] ) ) {
			foreach ( $cfg['compartments'] as $c ) {
				$items = array();
				foreach ( $c['items'] as $it ) {
					$secs = array();
					foreach ( self::SECTIONS as $sec ) {
						$txt = trim( self::pick( $it, 's_' . $sec, $lang ) );
						if ( '' !== $txt ) { $secs[] = array( 'k' => $sec, 'text' => $txt ); } // only sections that have text
					}
					$items[] = array( 'key' => $it['key'], 'name' => self::pick( $it, 'name', $lang ), 'qty' => $it['qty'], 'details' => self::pick( $it, 'details', $lang ), 'sections' => $secs, 'image' => self::image( isset( $it['image_id'] ) ? $it['image_id'] : 0 ) );
				}
				$comps[] = array( 'name' => self::pick( $c, 'name', $lang ), 'items' => $items );
			}
		}
		return rest_ensure_response( array(
			'id' => $p->ID,
			'title' => ( 'en' === $lang && get_post_meta( $p->ID, '_pm_title_en', true ) ) ? get_post_meta( $p->ID, '_pm_title_en', true ) : get_the_title( $p ),
			'department' => self::meta_pick( $p->ID, '_pm_department', $lang ),
			'description' => wp_strip_all_tags( $p->post_content ),
			'instructions' => self::meta_pick( $p->ID, '_pm_instructions', $lang ),
			'image' => (string) get_the_post_thumbnail_url( $p, 'large' ),
			'compartments' => $comps,
		) );
	}
}
