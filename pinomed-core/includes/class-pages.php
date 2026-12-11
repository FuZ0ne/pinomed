<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Knows which WordPress pages make up PinoMed, resolves their real URLs, and can create/repair them. */
class PinoMed_Pages {
	/** name => array( slug, title ). The home page has no slug: it is the site's front page. */
	public static function map() {
		return array(
			'home' => array( '', 'Home' ), 'trolleys' => array( 'trolleys', 'Trolleys' ), 'checklists' => array( 'checklists', 'Checklists' ),
			'exams' => array( 'exams', 'Exams' ), 'account' => array( 'account', 'Login / Register' ), 'profile' => array( 'profile', 'Profile' ),
			'settings' => array( 'settings', 'Settings' ), 'howto' => array( 'how-to-use', 'How to Use' ), 'privacy' => array( 'privacy-policy', 'Privacy Policy' ),
			'contact' => array( 'contact-us', 'Contact Us' ), 'about' => array( 'about-us', 'About Us' ),
		);
	}

	public static function page_for( $name ) {
		$map = self::map();
		if ( ! isset( $map[ $name ] ) ) { return null; }
		if ( 'home' === $name ) {
			$id = (int) get_option( 'page_on_front' );
			return ( 'page' === get_option( 'show_on_front' ) && $id ) ? get_post( $id ) : null;
		}
		$p = get_page_by_path( $map[ $name ][0] );
		return ( $p && 'trash' !== $p->post_status ) ? $p : null;
	}

	public static function path( $name ) {
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' === $base ) { $base = '/'; }
		if ( 'home' === $name ) { return $base; }
		$p = self::page_for( $name );
		if ( $p && 'publish' === $p->post_status ) { return (string) wp_parse_url( get_permalink( $p ), PHP_URL_PATH ); }
		$map = self::map();
		return trailingslashit( $base ) . $map[ $name ][0] . '/';
	}

	public static function all_paths() {
		$o = array();
		foreach ( array_keys( self::map() ) as $n ) { $o[ $n ] = self::path( $n ); }
		return $o;
	}

	private static function shortcode_for( $name ) { return '[pinomed_page name="' . $name . '"]'; }
	private static function uses_shortcode( $p, $name ) { return $p && false !== strpos( (string) $p->post_content, 'pinomed_page' ); }

	/** Points an existing page at the PinoMed shortcode. The previous content and Elementor data are kept in post meta as a backup. */
	private static function switch_page( $p, $name ) {
		update_post_meta( $p->ID, '_pm_backup_content', $p->post_content );
		$data = get_post_meta( $p->ID, '_elementor_data', true );
		if ( '' !== $data && false !== $data ) { update_post_meta( $p->ID, '_pm_backup_elementor_data', $data ); }
		delete_post_meta( $p->ID, '_elementor_data' );
		delete_post_meta( $p->ID, '_elementor_edit_mode' );
		delete_post_meta( $p->ID, '_elementor_template_type' );
		wp_update_post( array( 'ID' => $p->ID, 'post_content' => self::shortcode_for( $name ), 'post_status' => 'publish' ) );
	}

	public static function init() { add_action( 'admin_post_pm_pages_setup', array( __CLASS__, 'handle' ) ); }

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.' ); }
		check_admin_referer( 'pm_pages_setup' );
		$repair = isset( $_POST['mode'] ) && 'repair' === $_POST['mode'];
		$created = 0; $switched = 0;
		foreach ( self::map() as $name => $def ) {
			$p = self::page_for( $name );
			if ( ! $p ) {
				$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $def[1], 'post_name' => $def[0], 'post_content' => self::shortcode_for( $name ), 'comment_status' => 'closed' ) );
				if ( $id && ! is_wp_error( $id ) ) {
					$created++;
					if ( 'home' === $name ) { update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $id ); }
				}
			} elseif ( $repair && ! self::uses_shortcode( $p, $name ) ) {
				self::switch_page( $p, $name ); $switched++;
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'pinomed', 'pm_pages_created' => $created, 'pm_pages_switched' => $switched ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function render_tool() {
		echo '<hr><h2>PinoMed pages</h2>';
		if ( isset( $_GET['pm_pages_created'] ) ) {
			echo '<div class="notice notice-success inline"><p>Created ' . (int) $_GET['pm_pages_created'] . ' page(s), switched ' . (int) ( isset( $_GET['pm_pages_switched'] ) ? $_GET['pm_pages_switched'] : 0 ) . '.</p></div>';
		}
		if ( '' === get_option( 'permalink_structure' ) ) {
			echo '<div class="notice notice-warning inline"><p>Permalinks are set to "Plain". PinoMed needs "Post name" (Settings &rarr; Permalinks).</p></div>';
		}
		echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>Page</th><th>Address</th><th>Status</th></tr></thead><tbody>';
		$needs = 0; $missing = 0;
		foreach ( self::map() as $name => $def ) {
			$p = self::page_for( $name );
			if ( ! $p ) { $status = '<span style="color:#b32d2e">Missing</span>'; $missing++; }
			elseif ( self::uses_shortcode( $p, $name ) ) { $status = ( 'publish' === $p->post_status ) ? '<span style="color:#1a7f37">OK</span>' : 'Draft'; }
			else { $status = '<span style="color:#996800">Has other content</span>'; $needs++; }
			echo '<tr><td>' . esc_html( $def[1] ) . '</td><td><code>' . esc_html( self::path( $name ) ) . '</code></td><td>' . $status . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="pm_pages_setup">';
		wp_nonce_field( 'pm_pages_setup' );
		echo '<p><label><input type="radio" name="mode" value="create" checked> Create the missing pages only</label><br><label><input type="radio" name="mode" value="repair"> Also switch pages that have other content (old Elementor templates) to the PinoMed shortcode. The old content is kept as a backup in the page\'s custom fields.</label></p>';
		submit_button( 'Run', 'secondary', 'submit', false );
		echo '</form><p class="description">Each page contains only a shortcode, for example <code>[pinomed_page name="trolleys"]</code>. The header, bottom bar and styles are loaded from the plugin, so updating the plugin updates every page.</p>';
	}
}
