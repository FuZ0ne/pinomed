<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class PinoMed_Checklists {
	const STATUSES = array( 'ok', 'missing', 'damaged', 'expired' );
	const PER_PAGE = 20;

	public static function init() { add_action( 'rest_api_init', array( __CLASS__, 'routes' ) ); }

	public static function routes() {
		$ns = 'pinomed/v1';
		$any = function () { return PinoMed_Permissions::member(); };
		$do = function () { return current_user_can( 'pm_complete_checklists' ); };
		$rev = function () { return current_user_can( 'pm_review_checklists' ); };
		register_rest_route( $ns, '/checklists', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_list' ), 'permission_callback' => $any ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rest_save' ), 'permission_callback' => $do ),
		) );
		register_rest_route( $ns, '/checklists/draft', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_draft' ), 'permission_callback' => $do ) );
		register_rest_route( $ns, '/checklists/export', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_export' ), 'permission_callback' => $rev ) );
		register_rest_route( $ns, '/checklists/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_one' ), 'permission_callback' => $any ) );
	}

	/* ---------- helpers ---------- */
	private static function lang( $req ) { return 'en' === $req->get_param( 'lang' ) ? 'en' : 'fa'; }
	private static function iso( $s ) { return $s ? gmdate( 'c', strtotime( $s . ' UTC' ) ) : ''; }
	private static function err( $code, $msg, $status = 400, $extra = array() ) { return new WP_Error( $code, $msg, array_merge( array( 'status' => $status ), $extra ) ); }

	private static function trolley_title( $id, $lang ) {
		if ( 'en' === $lang ) { $en = get_post_meta( $id, '_pm_title_en', true ); if ( $en ) { return $en; } }
		return get_the_title( $id );
	}

	private static function escalation( $lang ) { return (string) get_option( 'en' === $lang ? 'pm_escalation_en' : 'pm_escalation_fa', '' ); }

	private static function can_review() { return current_user_can( 'pm_review_checklists' ); }

	private static function get_row( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PinoMed_Database::t( 'checklists' ) . ' WHERE id = %d', $id ) );
	}

	private static function item_rows( $id, $lang ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . PinoMed_Database::t( 'checklist_items' ) . ' WHERE checklist_id = %d ORDER BY id ASC', $id ) );
		$out = array();
		foreach ( $rows as $r ) {
			$out[] = array(
				'key' => $r->item_key, 'name' => ( 'en' === $lang && $r->item_name_en ) ? $r->item_name_en : $r->item_name,
				'expected' => (int) $r->expected_qty, 'observed' => null === $r->observed_qty ? null : (int) $r->observed_qty,
				'status' => $r->status, 'note' => (string) $r->note,
			);
		}
		return $out;
	}

	/* ---------- save (draft or submit) ---------- */
	public static function rest_save( $req ) {
		global $wpdb;
		$p = $req->get_json_params();
		if ( ! is_array( $p ) ) { return self::err( 'pm_invalid', 'Invalid request body.' ); }
		$lang = ( isset( $p['lang'] ) && 'en' === $p['lang'] ) ? 'en' : 'fa';
		$tid = isset( $p['trolley_id'] ) ? absint( $p['trolley_id'] ) : 0;
		$post = get_post( $tid );
		if ( ! PinoMed_Trolleys::visible( $post ) ) { return self::err( 'pm_trolley', 'Trolley not found.', 404 ); }
		$cfg = get_post_meta( $tid, '_pm_config', true );
		$defs = array();
		if ( is_array( $cfg ) && ! empty( $cfg['compartments'] ) ) {
			foreach ( $cfg['compartments'] as $c ) { foreach ( $c['items'] as $it ) { $defs[ $it['key'] ] = $it; } }
		}
		if ( ! $defs ) { return self::err( 'pm_no_config', 'This trolley has no approved equipment configuration.', 422 ); }

		$submit = ( isset( $p['status'] ) && 'submitted' === $p['status'] );
		$rows = array();
		foreach ( ( isset( $p['items'] ) && is_array( $p['items'] ) ) ? $p['items'] : array() as $r ) {
			if ( ! is_array( $r ) ) { continue; }
			$k = isset( $r['key'] ) ? sanitize_key( $r['key'] ) : '';
			if ( ! isset( $defs[ $k ] ) ) { continue; }
			$st = isset( $r['status'] ) ? (string) $r['status'] : '';
			if ( '' !== $st && ! in_array( $st, self::STATUSES, true ) ) { return self::err( 'pm_invalid', 'Invalid status for ' . $k . '.' ); }
			$obs = null;
			if ( isset( $r['observed'] ) && '' !== $r['observed'] && null !== $r['observed'] ) {
				if ( ! is_numeric( $r['observed'] ) || $r['observed'] < 0 || $r['observed'] > 100000 ) { return self::err( 'pm_invalid', 'Invalid quantity for ' . $k . '.' ); }
				$obs = (int) $r['observed'];
			}
			$note = isset( $r['note'] ) ? mb_substr( sanitize_textarea_field( $r['note'] ), 0, 500 ) : '';
			$rows[ $k ] = array( 'status' => $st, 'observed' => $obs, 'note' => $note );
		}

		$outcome = '';
		if ( $submit ) {
			$missing = array();
			foreach ( $defs as $k => $d ) {
				if ( ! isset( $rows[ $k ] ) || '' === $rows[ $k ]['status'] || null === $rows[ $k ]['observed'] ) { $missing[] = $k; }
			}
			if ( $missing ) { return self::err( 'pm_incomplete', 'Every item needs a quantity and a status.', 422, array( 'missing' => $missing ) ); }
			$outcome = 'ok';
			foreach ( $defs as $k => $d ) {
				if ( 'ok' !== $rows[ $k ]['status'] || ( $d['qty'] > 0 && $rows[ $k ]['observed'] !== (int) $d['qty'] ) ) { $outcome = 'attention'; break; }
			}
		}

		$notes = isset( $p['notes'] ) ? mb_substr( sanitize_textarea_field( $p['notes'] ), 0, 2000 ) : '';
		$uid = get_current_user_id();
		$now = gmdate( 'Y-m-d H:i:s' );
		$tc = PinoMed_Database::t( 'checklists' );
		$ti = PinoMed_Database::t( 'checklist_items' );
		$id = isset( $p['id'] ) ? absint( $p['id'] ) : 0;

		if ( $id ) {
			$row = self::get_row( $id );
			if ( ! $row || (int) $row->user_id !== $uid ) { return self::err( 'pm_not_found', 'Checklist not found.', 404 ); }
			if ( 'draft' !== $row->status ) { return self::err( 'pm_locked', 'Submitted checklists cannot be changed.', 409 ); }
			if ( (int) $row->trolley_id !== $tid ) { return self::err( 'pm_invalid', 'Trolley mismatch.' ); }
			$wpdb->update( $tc, array( 'status' => $submit ? 'submitted' : 'draft', 'outcome' => $outcome, 'notes' => $notes, 'submitted_at' => $submit ? $now : null ), array( 'id' => $id ) );
			$wpdb->delete( $ti, array( 'checklist_id' => $id ) );
		} else {
			$wpdb->insert( $tc, array( 'trolley_id' => $tid, 'user_id' => $uid, 'status' => $submit ? 'submitted' : 'draft', 'outcome' => $outcome, 'notes' => $notes, 'created_at' => $now, 'submitted_at' => $submit ? $now : null ) );
			$id = (int) $wpdb->insert_id;
			if ( ! $id ) { return self::err( 'pm_db', 'Could not save.', 500 ); }
		}
		foreach ( $defs as $k => $d ) {
			if ( ! isset( $rows[ $k ] ) ) { continue; }
			$wpdb->insert( $ti, array(
				'checklist_id' => $id, 'item_key' => $k, 'item_name' => $d['name'], 'item_name_en' => $d['name_en'], 'expected_qty' => (int) $d['qty'],
				'observed_qty' => $rows[ $k ]['observed'], 'status' => $rows[ $k ]['status'], 'note' => $rows[ $k ]['note'],
			) );
		}
		PinoMed_Database::audit( $submit ? 'checklist_submitted' : 'checklist_draft_saved', 'checklist', $id, array( 'trolley_id' => $tid, 'outcome' => $outcome ) );
		return rest_ensure_response( array( 'id' => $id, 'status' => $submit ? 'submitted' : 'draft', 'outcome' => $outcome, 'escalation' => ( 'attention' === $outcome ) ? self::escalation( $lang ) : '' ) );
	}

	public static function rest_draft( $req ) {
		global $wpdb;
		$tid = absint( $req->get_param( 'trolley_id' ) );
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . PinoMed_Database::t( 'checklists' ) . " WHERE user_id = %d AND trolley_id = %d AND status = 'draft' ORDER BY id DESC LIMIT 1", get_current_user_id(), $tid ) );
		if ( ! $row ) { return rest_ensure_response( array( 'id' => 0, 'notes' => '', 'items' => array() ) ); }
		return rest_ensure_response( array( 'id' => (int) $row->id, 'notes' => (string) $row->notes, 'items' => self::item_rows( $row->id, 'fa' ) ) );
	}

	/* ---------- list / detail / export ---------- */
	private static function where( $req, $all ) {
		global $wpdb;
		$w = array( '1=1' ); $a = array();
		if ( ! $all ) { $w[] = 'c.user_id = %d'; $a[] = get_current_user_id(); }
		$t = absint( $req->get_param( 'trolley_id' ) );
		if ( $t ) { $w[] = 'c.trolley_id = %d'; $a[] = $t; }
		$s = $req->get_param( 'status' );
		if ( 'draft' === $s ) { $w[] = "c.status = 'draft'"; }
		elseif ( 'ok' === $s || 'attention' === $s ) { $w[] = "c.status = 'submitted' AND c.outcome = %s"; $a[] = $s; }
		$from = (string) $req->get_param( 'from' ); $to = (string) $req->get_param( 'to' );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) { $w[] = 'COALESCE(c.submitted_at, c.created_at) >= %s'; $a[] = get_gmt_from_date( $from . ' 00:00:00' ); }
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) { $w[] = 'COALESCE(c.submitted_at, c.created_at) < %s'; $a[] = get_gmt_from_date( gmdate( 'Y-m-d', strtotime( $to . ' +1 day' ) ) . ' 00:00:00' ); }
		$q = trim( (string) $req->get_param( 'q' ) );
		if ( '' !== $q ) {
			$ids = get_posts( array( 'post_type' => 'pm_trolley', 'post_status' => 'any', 's' => $q, 'fields' => 'ids', 'posts_per_page' => 50 ) );
			$clause = 'c.notes LIKE %s'; $a[] = '%' . $wpdb->esc_like( $q ) . '%';
			if ( $ids ) { $clause .= ' OR c.trolley_id IN (' . implode( ',', array_map( 'absint', $ids ) ) . ')'; }
			$w[] = '(' . $clause . ')';
		}
		return array( implode( ' AND ', $w ), $a );
	}

	private static function scope_all( $req ) { return self::can_review() && 'all' === $req->get_param( 'scope' ); }

	public static function rest_list( $req ) {
		global $wpdb;
		$lang = self::lang( $req );
		$all = self::scope_all( $req );
		list( $where, $a ) = self::where( $req, $all );
		$tc = PinoMed_Database::t( 'checklists' );
		$page = max( 1, absint( $req->get_param( 'page' ) ) );
		$count_sql = "SELECT COUNT(*) FROM $tc c WHERE $where";
		$total = (int) ( $a ? $wpdb->get_var( $wpdb->prepare( $count_sql, $a ) ) : $wpdb->get_var( $count_sql ) );
		$sql = "SELECT c.* FROM $tc c WHERE $where ORDER BY COALESCE(c.submitted_at, c.created_at) DESC, c.id DESC LIMIT %d OFFSET %d";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $a, array( self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE ) ) ) );
		$sum = array();
		if ( $rows ) {
			$ids = implode( ',', array_map( 'intval', wp_list_pluck( $rows, 'id' ) ) );
			$ti = PinoMed_Database::t( 'checklist_items' );
			foreach ( $wpdb->get_results( "SELECT checklist_id, COUNT(*) n, SUM(status <> 'ok' AND status <> '') issues FROM $ti WHERE checklist_id IN ($ids) GROUP BY checklist_id" ) as $s ) { $sum[ (int) $s->checklist_id ] = $s; }
		}
		$items = array();
		foreach ( $rows as $r ) {
			$items[] = array(
				'id' => (int) $r->id, 'trolley_id' => (int) $r->trolley_id, 'trolley' => self::trolley_title( $r->trolley_id, $lang ),
				'user' => $all ? get_the_author_meta( 'display_name', $r->user_id ) : '', 'status' => $r->status, 'outcome' => $r->outcome,
				'date' => self::iso( $r->submitted_at ? $r->submitted_at : $r->created_at ),
				'items' => isset( $sum[ (int) $r->id ] ) ? (int) $sum[ (int) $r->id ]->n : 0, 'issues' => isset( $sum[ (int) $r->id ] ) ? (int) $sum[ (int) $r->id ]->issues : 0,
			);
		}
		return rest_ensure_response( array( 'items' => $items, 'total' => $total, 'page' => $page, 'pages' => (int) ceil( $total / self::PER_PAGE ), 'can_review' => self::can_review(), 'scope' => $all ? 'all' : 'mine' ) );
	}

	public static function rest_one( $req ) {
		$row = self::get_row( absint( $req['id'] ) );
		if ( ! $row ) { return self::err( 'pm_not_found', 'Checklist not found.', 404 ); }
		$mine = (int) $row->user_id === get_current_user_id();
		if ( ! $mine && ! self::can_review() ) { return self::err( 'pm_not_found', 'Checklist not found.', 404 ); }
		$lang = self::lang( $req );
		return rest_ensure_response( array(
			'id' => (int) $row->id, 'trolley_id' => (int) $row->trolley_id, 'trolley' => self::trolley_title( $row->trolley_id, $lang ),
			'user' => get_the_author_meta( 'display_name', $row->user_id ), 'status' => $row->status, 'outcome' => $row->outcome, 'notes' => (string) $row->notes,
			'date' => self::iso( $row->submitted_at ? $row->submitted_at : $row->created_at ), 'items' => self::item_rows( $row->id, $lang ),
			'escalation' => 'attention' === $row->outcome ? self::escalation( $lang ) : '',
		) );
	}

	public static function rest_export( $req ) {
		global $wpdb;
		list( $where, $a ) = self::where( $req, true );
		$tc = PinoMed_Database::t( 'checklists' );
		$ti = PinoMed_Database::t( 'checklist_items' );
		$sql = "SELECT c.id, c.trolley_id, c.user_id, c.status, c.outcome, c.notes, COALESCE(c.submitted_at, c.created_at) d, i.item_key, i.item_name, i.expected_qty, i.observed_qty, i.status istatus, i.note inote
			FROM $tc c LEFT JOIN $ti i ON i.checklist_id = c.id WHERE $where ORDER BY d DESC, c.id DESC, i.id ASC LIMIT 20000";
		$rows = $a ? $wpdb->get_results( $wpdb->prepare( $sql, $a ), ARRAY_N ) : $wpdb->get_results( $sql, ARRAY_N );
		PinoMed_Database::audit( 'checklist_export', 'checklist', 0, array( 'rows' => count( $rows ) ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="pinomed-checklists-' . gmdate( 'Ymd' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'checklist_id', 'trolley', 'user', 'status', 'outcome', 'date_utc', 'notes', 'item_key', 'item_name', 'expected', 'observed', 'item_status', 'item_note' ) );
		$safe = function ( $v ) { $v = (string) $v; return ( '' !== $v && false !== strpos( "=+-@\t\r", $v[0] ) ) ? "'" . $v : $v; };
		foreach ( $rows as $r ) {
			fputcsv( $out, array( $r[0], $safe( get_the_title( $r[1] ) ), $safe( get_the_author_meta( 'display_name', $r[2] ) ), $r[3], $r[4], $r[6], $safe( $r[5] ), $r[7], $safe( $r[8] ), $r[9], $r[10], $r[11], $safe( $r[12] ) ) );
		}
		fclose( $out );
		exit;
	}
}
