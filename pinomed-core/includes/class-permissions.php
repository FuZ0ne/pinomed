<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class PinoMed_Permissions {
	private static function post_caps( $p ) {
		return array( "edit_$p", "edit_others_$p", "publish_$p", "read_private_$p", "delete_$p", "delete_others_$p", "edit_published_$p", "delete_published_$p", "edit_private_$p", "delete_private_$p" );
	}
	public static function trolley_caps() { return self::post_caps( 'pm_trolleys' ); }
	public static function exam_caps() { return self::post_caps( 'pm_exams' ); }
	public static function article_caps() { return self::post_caps( 'pm_articles' ); }

	/** Logged-in and approved. Accounts awaiting approval (role pm_pending) get no data access. */
	public static function member() {
		if ( ! is_user_logged_in() ) { return false; }
		$u = wp_get_current_user();
		return ! array_intersect( array( 'pm_pending', 'pm_rejected' ), (array) $u->roles );
	}

	/** Creates roles if missing and (re)adds capabilities. Safe to run on every upgrade. */
	public static function grant_caps() {
		add_role( 'pm_staff', 'PinoMed Staff', array( 'read' => true ) );
		add_role( 'pm_supervisor', 'PinoMed Supervisor', array( 'read' => true ) );
		add_role( 'pm_pending', 'PinoMed Pending Approval', array() );
		add_role( 'pm_rejected', 'PinoMed Registration Rejected', array() );
		$base = array( 'pm_complete_checklists', 'pm_view_own_history' );
		$sup  = array_merge( $base, array( 'upload_files' ), array( 'pm_review_checklists', 'pm_view_reports' ), self::trolley_caps(), self::exam_caps(), self::article_caps() );
		foreach ( array( 'administrator' => $sup, 'pm_supervisor' => $sup, 'pm_staff' => $base ) as $r => $caps ) {
			$role = get_role( $r );
			if ( $role ) { foreach ( $caps as $c ) { $role->add_cap( $c ); } }
		}
	}

	public static function install_roles() { self::grant_caps(); }
}
