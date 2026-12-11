<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The signed-in user's recent activity and exam progress (own data only). */
class PinoMed_Activity {
	public static function init() { add_action( 'rest_api_init', array( __CLASS__, 'routes' ) ); }

	public static function routes() {
		$perm = array( 'PinoMed_Permissions', 'member' );
		register_rest_route( 'pinomed/v1', '/activity', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'activity' ), 'permission_callback' => $perm ) );
		register_rest_route( 'pinomed/v1', '/progress', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'progress' ), 'permission_callback' => $perm ) );
	}

	private static function iso( $s ) { return gmdate( 'c', strtotime( $s . ' UTC' ) ); }
	private static function title( $id, $lang ) { $en = ( 'en' === $lang ) ? get_post_meta( $id, '_pm_title_en', true ) : ''; return $en ? $en : get_the_title( $id ); }

	public static function activity( $req ) {
		global $wpdb;
		$lang = 'en' === $req->get_param( 'lang' ) ? 'en' : 'fa';
		$uid = get_current_user_id();
		$items = array();
		$tc = PinoMed_Database::t( 'checklists' );
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT trolley_id, status, outcome, COALESCE(submitted_at, created_at) d FROM $tc WHERE user_id = %d ORDER BY id DESC LIMIT 5", $uid ) ) as $r ) {
			$items[] = array( 'type' => 'checklist', 'title' => self::title( $r->trolley_id, $lang ), 'date' => self::iso( $r->d ), 'status' => $r->status, 'outcome' => $r->outcome );
		}
		$ta = PinoMed_Database::t( 'exam_attempts' );
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT exam_id, percent, passed, created_at FROM $ta WHERE user_id = %d ORDER BY id DESC LIMIT 5", $uid ) ) as $r ) {
			$items[] = array( 'type' => 'exam', 'title' => self::title( $r->exam_id, $lang ), 'date' => self::iso( $r->created_at ), 'percent' => (int) $r->percent, 'passed' => (bool) $r->passed );
		}
		$tc = PinoMed_Database::t( 'chats' );
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, title, updated_at FROM $tc WHERE user_id = %d ORDER BY updated_at DESC LIMIT 5", $uid ) ) as $r ) {
			$items[] = array( 'type' => 'chat', 'id' => (int) $r->id, 'title' => $r->title, 'date' => self::iso( $r->updated_at ) );
		}
		usort( $items, function ( $a, $b ) { return strcmp( $b['date'], $a['date'] ); } );
		return rest_ensure_response( array_slice( $items, 0, 10 ) );
	}

	public static function progress() {
		global $wpdb;
		$uid = get_current_user_id();
		$exams = (int) wp_count_posts( 'pm_exam' )->publish;
		$ta = PinoMed_Database::t( 'exam_attempts' );
		$passed = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT exam_id) FROM $ta WHERE user_id = %d AND passed = 1", $uid ) );
		return rest_ensure_response( array( 'exams' => array( 'passed' => min( $passed, $exams ), 'total' => $exams ) ) );
	}
}
