<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shares the trolley data with the AI Assistant: every published, non-archived trolley becomes a text document
 * (trolley-<id>.md) in the RAG service, rebuilt whenever the trolley is saved. Trolley data is public read-only content,
 * so these documents are visible to all staff. Nothing is stored here: the trolley stays the single source of truth.
 */
class PinoMed_TrolleySync {
	const HOOK = 'pm_sync_trolley';

	public static function init() {
		add_action( 'save_post_pm_trolley', array( __CLASS__, 'schedule' ), 99 );
		add_action( 'before_delete_post', function ( $id ) {
			if ( 'pm_trolley' === get_post_type( $id ) ) { self::schedule( $id ); }
		} );
		add_action( self::HOOK, array( __CLASS__, 'sync_one' ) );
	}

	/** Waits 20 seconds so that the editor's meta boxes are saved and several quick saves become one update. */
	public static function schedule( $id ) {
		$id = (int) $id;
		if ( ! $id || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! PinoMed_AI::endpoint() ) { return; }
		if ( ! wp_next_scheduled( self::HOOK, array( $id ) ) ) { wp_schedule_single_event( time() + 20, self::HOOK, array( $id ) ); }
	}

	public static function doc_name( $id ) { return 'trolley-' . (int) $id . '.md'; }

	private static function is_public( $post ) {
		return $post && 'pm_trolley' === $post->post_type && 'publish' === $post->post_status && '1' !== get_post_meta( $post->ID, '_pm_archived', true );
	}

	private static function line( $label, $fa, $en = '' ) {
		$out = '';
		$fa  = trim( wp_strip_all_tags( (string) $fa ) );
		$en  = trim( wp_strip_all_tags( (string) $en ) );
		if ( '' !== $fa ) { $out .= $label[0] . ': ' . $fa . "\n"; }
		if ( '' !== $en ) { $out .= $label[1] . ': ' . $en . "\n"; }
		return $out;
	}

	private static function oneline( $s ) { return trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $s ) ) ); }

	private static function both( $fa, $en ) {
		$fa = self::oneline( $fa );
		$en = self::oneline( $en );
		return ( '' !== $en && $en !== $fa ) ? ( '' !== $fa ? $fa . ' (' . $en . ')' : $en ) : $fa;
	}

	/** The trolley as a markdown document: headings per trolley and per item, so every piece of text knows where it belongs. */
	public static function markdown( $post ) {
		$id  = (int) $post->ID;
		$m   = function ( $k ) use ( $id ) { return get_post_meta( $id, $k, true ); };
		$md  = '# ' . self::both( get_the_title( $post ), $m( '_pm_title_en' ) ) . "\n";
		$md .= self::line( array( 'بخش', 'Department' ), $m( '_pm_department' ), $m( '_pm_department_en' ) );
		$md .= self::line( array( 'دستورالعمل بازرسی', 'Inspection instructions' ), $m( '_pm_instructions' ), $m( '_pm_instructions_en' ) );
		$cfg = $m( '_pm_config' );
		$comps = ( is_array( $cfg ) && ! empty( $cfg['compartments'] ) ) ? $cfg['compartments'] : array();

		$contents = array();
		foreach ( $comps as $c ) {
			foreach ( ( isset( $c['items'] ) && is_array( $c['items'] ) ) ? $c['items'] : array() as $it ) {
				$contents[] = self::both( isset( $it['name'] ) ? $it['name'] : '', isset( $it['name_en'] ) ? $it['name_en'] : '' ) . ' × ' . (int) ( isset( $it['qty'] ) ? $it['qty'] : 0 );
			}
		}
		if ( $contents ) { $md .= 'محتویات / Contents: ' . implode( '، ', $contents ) . "\n"; }

		$labels = array(
			'intro'   => array( 'معرفی', 'Introduction' ),
			'usage'   => array( 'کاربرد', 'Usage' ),
			'types'   => array( 'انواع', 'Types' ),
			'effects' => array( 'عوارض', 'Side effects' ),
			'nursing' => array( 'مراقبت پرستاری', 'Nursing care' ),
		);
		foreach ( $comps as $c ) {
			$shelf = self::both( isset( $c['name'] ) ? $c['name'] : '', isset( $c['name_en'] ) ? $c['name_en'] : '' );
			foreach ( ( isset( $c['items'] ) && is_array( $c['items'] ) ) ? $c['items'] : array() as $it ) {
				$name = self::both( isset( $it['name'] ) ? $it['name'] : '', isset( $it['name_en'] ) ? $it['name_en'] : '' );
				if ( '' === $name ) { continue; }
				$md .= "\n## " . ( '' !== $shelf ? $shelf . ' › ' : '' ) . $name . "\n";
				$md .= 'تعداد / Quantity: ' . (int) ( isset( $it['qty'] ) ? $it['qty'] : 0 ) . "\n";
				$md .= self::line( array( 'توضیح', 'Description' ), isset( $it['details'] ) ? $it['details'] : '', isset( $it['details_en'] ) ? $it['details_en'] : '' );
				foreach ( $labels as $k => $lab ) {
					$md .= self::line( $lab, isset( $it[ 's_' . $k ] ) ? $it[ 's_' . $k ] : '', isset( $it[ 's_' . $k . '_en' ] ) ? $it[ 's_' . $k . '_en' ] : '' );
				}
			}
		}
		return $md;
	}

	/** Pushes one trolley to the service (or removes it when it is no longer public). Returns true on success. */
	public static function sync_one( $id, $force = false ) {
		$id   = (int) $id;
		$post = get_post( $id );
		$name = self::doc_name( $id );
		if ( ! self::is_public( $post ) ) {
			delete_post_meta( $id, '_pm_ai_hash' );
			$r = PinoMed_AIAdmin::call( 'DELETE', '/api/docs?name=' . rawurlencode( $name ) . '&level=staff' );
			return ! is_wp_error( $r ) || 'not_found' === $r->get_error_code();
		}
		$md   = self::markdown( $post );
		$hash = md5( $md );
		if ( ! $force && $hash === get_post_meta( $id, '_pm_ai_hash', true ) ) { return true; } // nothing changed since the last push
		$r = PinoMed_AIAdmin::call( 'POST', '/api/docs?name=' . rawurlencode( $name ) . '&level=staff', $md, 60 );
		if ( is_wp_error( $r ) ) { return false; }
		update_post_meta( $id, '_pm_ai_hash', $hash );
		return true;
	}

	/** Used by the admin button: every trolley, public ones pushed, the others removed. */
	public static function sync_all() {
		@set_time_limit( 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$ids = get_posts( array( 'post_type' => 'pm_trolley', 'post_status' => 'any', 'posts_per_page' => 300, 'fields' => 'ids', 'no_found_rows' => true ) );
		$ok = 0;
		$bad = 0;
		foreach ( $ids as $id ) { self::sync_one( $id, true ) ? $ok++ : $bad++; }
		return array( $ok, $bad );
	}
}
