<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Clean URLs: old "pm-" page slugs -> new slugs.
 * - 301 redirects (only when the new page exists, so nothing breaks);
 * - an admin tool to rename the existing pages' slugs safely (never touches content or database relations).
 * Plugin identifiers (post types, meta keys, REST namespace, tables) are intentionally NOT renamed.
 */
class PinoMed_URLs {
	public static function map() {
		return array(
			'pm-trolleys' => 'trolleys', 'pm-trolley' => 'trolleys', 'pm-checklist' => 'checklists', 'pm-checklists' => 'checklists',
			'pm-exams' => 'exams', 'pm-account' => 'account', 'pm-profile' => 'profile',
			'pm-how-to-use' => 'how-to-use', 'pm-privacy-policy' => 'privacy-policy',
		);
	}

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
		add_action( 'admin_post_pm_rename_pages', array( __CLASS__, 'rename_pages' ) );
	}

	public static function redirect() {
		if ( is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) || ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) ) { return; }
		$path = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ), '/' );
		$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) { $path = substr( $path, strlen( $base ) + 1 ); }
		$parts = explode( '/', $path, 2 );
		$map = self::map();
		if ( ! isset( $map[ $parts[0] ] ) ) { return; }
		$new = $map[ $parts[0] ];
		$target = get_page_by_path( $new );
		if ( ! $target || 'publish' !== $target->post_status ) { return; }
		$url = home_url( '/' . $new . '/' . ( isset( $parts[1] ) ? $parts[1] : '' ) );
		if ( ! empty( $_SERVER['QUERY_STRING'] ) ) { $url .= '?' . sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ); }
		wp_safe_redirect( $url, 301 );
		exit;
	}

	public static function rename_pages() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.' ); }
		check_admin_referer( 'pm_rename_pages' );
		$done = 0;
		foreach ( self::map() as $old => $new ) {
			$p = get_page_by_path( $old );
			if ( $p && ! get_page_by_path( $new ) ) {
				wp_update_post( array( 'ID' => $p->ID, 'post_name' => $new ) ); // WordPress records the old slug and redirects it automatically
				$done++;
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'pinomed', 'pm_renamed' => $done ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	public static function render_tool() {
		echo '<hr><h2>Page URLs</h2>';
		if ( isset( $_GET['pm_renamed'] ) ) { echo '<div class="notice notice-success inline"><p>Renamed ' . (int) $_GET['pm_renamed'] . ' page(s).</p></div>'; }
		$found = array();
		foreach ( self::map() as $old => $new ) {
			$p = get_page_by_path( $old );
			if ( $p ) { $found[] = '<code>' . esc_html( $old ) . '</code> → <code>' . esc_html( $new ) . '</code>' . ( get_page_by_path( $new ) ? ' (new slug already used by another page: skipped)' : '' ); }
		}
		if ( ! $found ) { echo '<p>No pages with an old <code>pm-</code> slug were found.</p>'; return; }
		echo '<p>These pages still use the old slug:</p><ul style="list-style:disc;padding-inline-start:22px"><li>' . implode( '</li><li>', $found ) . '</li></ul>';
		echo '<p class="description">Only the page URL (slug) is changed. Content, templates and database records stay as they are, and the old addresses redirect (301) to the new ones.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pm_rename_pages">';
		wp_nonce_field( 'pm_rename_pages' );
		submit_button( 'Rename these pages now', 'secondary' );
		echo '</form>';
	}
}
