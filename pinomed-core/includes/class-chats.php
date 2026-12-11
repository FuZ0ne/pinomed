<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Saved AI Assistant conversations. Every member sees and manages ONLY their own chats; there is deliberately no
 * admin screen to browse them. Chats are kept until the member deletes them (or the user account is deleted).
 */
class PinoMed_Chats {
	const MAX_MSGS = 200; // messages stored per conversation (the chat itself keeps working beyond that)

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'delete_user', array( __CLASS__, 'purge_user' ) );
	}

	public static function routes() {
		$perm = array( 'PinoMed_Permissions', 'member' );
		register_rest_route( 'pinomed/v1', '/chats', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'list_chats' ), 'permission_callback' => $perm ),
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'delete_all' ), 'permission_callback' => $perm ),
		) );
		register_rest_route( 'pinomed/v1', '/chats/messages/(?P<id>\d+)/rating', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rate' ), 'permission_callback' => $perm ) );
		register_rest_route( 'pinomed/v1', '/chats/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'get_chat' ), 'permission_callback' => $perm ),
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'delete_chat' ), 'permission_callback' => $perm ),
		) );
	}

	private static function iso( $s ) { return gmdate( 'c', strtotime( $s . ' UTC' ) ); }

	/** Called by PinoMed_AI after a successful answer. Returns the id of the saved answer (0 if nothing was saved). A failed save must not break the chat. */
	public static function save_exchange( $uid, $conv, $question, $answer, $sources ) {
		global $wpdb;
		$answer_id = 0;
		$uid  = (int) $uid;
		$conv = substr( preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $conv ), 0, 64 );
		if ( ! $uid || '' === $conv ) { return 0; }
		$tc  = PinoMed_Database::t( 'chats' );
		$tm  = PinoMed_Database::t( 'chat_messages' );
		$now = gmdate( 'Y-m-d H:i:s' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, msg_count FROM $tc WHERE user_id = %d AND conv_id = %s", $uid, $conv ) );
		if ( $row ) {
			$cid = (int) $row->id;
			$n   = (int) $row->msg_count;
		} else {
			$title = mb_substr( trim( preg_replace( '/\s+/u', ' ', (string) $question ) ), 0, 80 );
			$wpdb->insert( $tc, array( 'user_id' => $uid, 'conv_id' => $conv, 'title' => $title, 'msg_count' => 0, 'created_at' => $now, 'updated_at' => $now ) );
			$cid = (int) $wpdb->insert_id;
			$n   = 0;
		}
		if ( ! $cid || $n >= self::MAX_MSGS ) { return 0; }
		$wpdb->insert( $tm, array( 'chat_id' => $cid, 'sender' => 'u', 'content' => mb_substr( (string) $question, 0, 2000 ), 'sources' => '', 'created_at' => $now ) );
		$wpdb->insert( $tm, array( 'chat_id' => $cid, 'sender' => 'a', 'content' => mb_substr( (string) $answer, 0, 8000 ), 'sources' => wp_json_encode( $sources ), 'created_at' => $now ) );
		$answer_id = (int) $wpdb->insert_id;
		$wpdb->update( $tc, array( 'msg_count' => $n + 2, 'updated_at' => $now ), array( 'id' => $cid ) );
		return $answer_id;
	}

	public static function list_chats() {
		global $wpdb;
		$tc   = PinoMed_Database::t( 'chats' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, title, msg_count, updated_at FROM $tc WHERE user_id = %d ORDER BY updated_at DESC, id DESC LIMIT 200", get_current_user_id() ) );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array( 'id' => (int) $r->id, 'title' => $r->title, 'count' => (int) $r->msg_count, 'updated' => self::iso( $r->updated_at ) );
		}
		return rest_ensure_response( $out );
	}

	public static function get_chat( $req ) {
		global $wpdb;
		$tc   = PinoMed_Database::t( 'chats' );
		$tm   = PinoMed_Database::t( 'chat_messages' );
		$chat = $wpdb->get_row( $wpdb->prepare( "SELECT id, conv_id, title FROM $tc WHERE id = %d AND user_id = %d", (int) $req['id'], get_current_user_id() ) );
		if ( ! $chat ) { return new WP_Error( 'pm_not_found', 'Not found.', array( 'status' => 404 ) ); }
		$msgs = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, sender, content, sources, rating FROM $tm WHERE chat_id = %d ORDER BY id ASC", (int) $chat->id ) ) as $m ) {
			$src = $m->sources ? json_decode( $m->sources, true ) : array();
			$msgs[] = array( 'id' => (int) $m->id, 'r' => 'u' === $m->sender ? 'u' : 'a', 't' => $m->content, 'src' => is_array( $src ) ? $src : array(), 'rating' => (int) $m->rating );
		}
		return rest_ensure_response( array( 'id' => (int) $chat->id, 'conv_id' => $chat->conv_id, 'title' => $chat->title, 'messages' => $msgs ) );
	}

	/** Thumbs up (1) / thumbs down (-1) / cleared (0) on one of the member's own answers. */
	public static function rate( $req ) {
		global $wpdb;
		$tc = PinoMed_Database::t( 'chats' );
		$tm = PinoMed_Database::t( 'chat_messages' );
		$p  = $req->get_json_params();
		$v  = is_array( $p ) && isset( $p['value'] ) ? (int) $p['value'] : 99;
		if ( ! in_array( $v, array( -1, 0, 1 ), true ) ) { return new WP_Error( 'pm_invalid', 'Invalid rating.', array( 'status' => 422 ) ); }
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.id FROM $tm m INNER JOIN $tc c ON c.id = m.chat_id WHERE m.id = %d AND c.user_id = %d AND m.sender = 'a'", (int) $req['id'], get_current_user_id() ) );
		if ( ! $id ) { return new WP_Error( 'pm_not_found', 'Not found.', array( 'status' => 404 ) ); }
		$wpdb->update( $tm, array( 'rating' => $v ), array( 'id' => $id ), array( '%d' ), array( '%d' ) );
		return rest_ensure_response( array( 'rating' => $v ) );
	}

	public static function delete_chat( $req ) {
		global $wpdb;
		$tc   = PinoMed_Database::t( 'chats' );
		$tm   = PinoMed_Database::t( 'chat_messages' );
		$chat = $wpdb->get_row( $wpdb->prepare( "SELECT id, conv_id FROM $tc WHERE id = %d AND user_id = %d", (int) $req['id'], get_current_user_id() ) );
		if ( ! $chat ) { return new WP_Error( 'pm_not_found', 'Not found.', array( 'status' => 404 ) ); }
		$wpdb->delete( $tm, array( 'chat_id' => (int) $chat->id ) );
		$wpdb->delete( $tc, array( 'id' => (int) $chat->id ) );
		return rest_ensure_response( array( 'deleted' => true, 'conv_id' => $chat->conv_id ) );
	}

	public static function delete_all() {
		return rest_ensure_response( array( 'deleted' => self::purge_user( get_current_user_id() ) ) );
	}

	/** Removes every saved chat of a user (also used when the account is deleted). Returns how many chats were removed. */
	public static function purge_user( $uid ) {
		global $wpdb;
		$tc  = PinoMed_Database::t( 'chats' );
		$tm  = PinoMed_Database::t( 'chat_messages' );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM $tc WHERE user_id = %d", (int) $uid ) );
		foreach ( (array) $ids as $id ) { $wpdb->delete( $tm, array( 'chat_id' => (int) $id ) ); }
		$wpdb->delete( $tc, array( 'user_id' => (int) $uid ) );
		return count( (array) $ids );
	}
}
