<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class PinoMed_Database {
	const DB_VERSION = '8';

	public static function t( $n ) { global $wpdb; return $wpdb->prefix . 'pm_' . $n; }

	public static function maybe_upgrade() {
		if ( get_option( 'pm_db_version' ) !== self::DB_VERSION ) { self::install(); PinoMed_Permissions::grant_caps(); }
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE " . self::t( 'checklists' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  trolley_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  outcome varchar(20) NOT NULL DEFAULT '',
  notes text NULL,
  created_at datetime NOT NULL,
  submitted_at datetime NULL,
  PRIMARY KEY  (id),
  KEY trolley_id (trolley_id),
  KEY user_id (user_id),
  KEY status (status)
) $c;" );
		dbDelta( "CREATE TABLE " . self::t( 'checklist_items' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  checklist_id bigint(20) unsigned NOT NULL,
  item_key varchar(100) NOT NULL,
  item_name varchar(255) NOT NULL,
  item_name_en varchar(255) NOT NULL DEFAULT '',
  expected_qty int(11) NOT NULL DEFAULT 0,
  observed_qty int(11) NULL,
  status varchar(20) NOT NULL DEFAULT '',
  note text NULL,
  PRIMARY KEY  (id),
  KEY checklist_id (checklist_id)
) $c;" );
		dbDelta( "CREATE TABLE " . self::t( 'audit' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  action varchar(60) NOT NULL,
  object_type varchar(40) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  meta text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY action (action),
  KEY user_id (user_id)
) $c;" );
		dbDelta( "CREATE TABLE " . self::t( 'attempts' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  exam_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  score int(11) NOT NULL DEFAULT 0,
  total int(11) NOT NULL DEFAULT 0,
  percent int(11) NOT NULL DEFAULT 0,
  passed tinyint(1) NOT NULL DEFAULT 0,
  results longtext NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY exam_id (exam_id),
  KEY user_id (user_id)
) $c;" );
		dbDelta( "CREATE TABLE " . self::t( 'exam_attempts' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  exam_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  score int(11) NOT NULL DEFAULT 0,
  total int(11) NOT NULL DEFAULT 0,
  percent int(11) NOT NULL DEFAULT 0,
  passed tinyint(1) NOT NULL DEFAULT 0,
  answers text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY exam_user (exam_id,user_id),
  KEY user_id (user_id)
) $c;" );
		dbDelta( "CREATE TABLE " . self::t( 'chats' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  conv_id varchar(64) NOT NULL,
  title varchar(255) NOT NULL DEFAULT '',
  msg_count int(11) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_conv (user_id,conv_id),
  KEY user_updated (user_id,updated_at)
) $c;" );
		dbDelta( "CREATE TABLE " . self::t( 'chat_messages' ) . " (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  chat_id bigint(20) unsigned NOT NULL,
  sender varchar(1) NOT NULL DEFAULT 'u',
  content longtext NOT NULL,
  sources text NULL,
  rating tinyint(4) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY chat_id (chat_id)
) $c;" );
		update_option( 'pm_db_version', self::DB_VERSION );
	}

	/** Audit trail for important actions. Never put clinical or free-text content in $meta. */
	public static function audit( $action, $type = '', $id = 0, $meta = array() ) {
		global $wpdb;
		$wpdb->insert( self::t( 'audit' ), array(
			'user_id' => get_current_user_id(), 'action' => sanitize_key( $action ), 'object_type' => sanitize_key( $type ),
			'object_id' => absint( $id ), 'meta' => wp_json_encode( $meta ), 'created_at' => gmdate( 'Y-m-d H:i:s' ),
		) );
	}
}
