<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Admin review screen for registration requests: Users > PinoMed Requests. */
class PinoMed_Registrations {
	const ROLES = array( 'pm_staff' => 'PinoMed Staff', 'pm_supervisor' => 'PinoMed Supervisor' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_pm_decide', array( __CLASS__, 'decide' ) );
	}

	private static function pending_count() {
		$r = count_users();
		return isset( $r['avail_roles']['pm_pending'] ) ? (int) $r['avail_roles']['pm_pending'] : 0;
	}

	public static function menu() {
		$n = self::pending_count();
		$label = 'PinoMed Requests' . ( $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '' );
		add_users_page( 'PinoMed registration requests', $label, 'promote_users', 'pinomed-requests', array( __CLASS__, 'render' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'promote_users' ) ) { wp_die( 'Not allowed.' ); }
		echo '<div class="wrap"><h1>PinoMed registration requests</h1>';
		if ( isset( $_GET['pm_done'] ) ) {
			$d = sanitize_key( wp_unslash( $_GET['pm_done'] ) );
			echo '<div class="notice notice-success is-dismissible"><p>' . ( 'approved' === $d ? 'Account approved.' : 'Request rejected.' ) . '</p></div>';
		}
		$pending = get_users( array( 'role' => 'pm_pending', 'orderby' => 'registered', 'order' => 'ASC' ) );
		echo '<h2>Pending (' . count( $pending ) . ')</h2>';
		if ( ! $pending ) { echo '<p>No requests are waiting.</p>'; }
		else {
			echo '<table class="widefat striped"><thead><tr><th>Username</th><th>Email</th><th>Hospital</th><th>Requested</th><th>Decision</th></tr></thead><tbody>';
			foreach ( $pending as $u ) {
				$req = (int) get_user_meta( $u->ID, 'pm_requested_at', true );
				echo '<tr><td>' . esc_html( $u->user_login ) . '</td><td>' . esc_html( $u->user_email ) . '</td><td>' . esc_html( PinoMed_Auth::hospital( $u->ID ) ) . '</td><td>' . esc_html( $req ? wp_date( 'Y-m-d H:i', $req ) : mysql2date( 'Y-m-d H:i', $u->user_registered ) ) . '</td><td>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><input type="hidden" name="action" value="pm_decide"><input type="hidden" name="user_id" value="' . (int) $u->ID . '">';
				wp_nonce_field( 'pm_decide_' . $u->ID );
				echo '<select name="role">';
				foreach ( self::ROLES as $slug => $label ) { echo '<option value="' . esc_attr( $slug ) . '">' . esc_html( $label ) . '</option>'; }
				echo '</select><button class="button button-primary" name="decision" value="approve">Approve</button><button class="button" name="decision" value="reject" onclick="return confirm(\'Reject this request?\')">Reject</button></form></td></tr>';
			}
			echo '</tbody></table>';
		}
		$rej = get_users( array( 'role' => 'pm_rejected', 'number' => 20 ) );
		if ( $rej ) {
			echo '<h2>Rejected</h2><table class="widefat striped"><tbody>';
			foreach ( $rej as $u ) {
				echo '<tr><td>' . esc_html( $u->display_name ) . '</td><td>' . esc_html( $u->user_email ) . '</td><td>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pm_decide"><input type="hidden" name="user_id" value="' . (int) $u->ID . '"><input type="hidden" name="role" value="pm_staff">';
				wp_nonce_field( 'pm_decide_' . $u->ID );
				echo '<button class="button" name="decision" value="approve">Approve after all</button></form></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<p style="margin-top:20px"><a class="button" href="' . esc_url( admin_url( 'users.php' ) ) . '">Manage all users and roles</a></p></div>';
	}

	/**
	 * Approves or rejects a request. Used by the admin screen and by the Telegram/n8n endpoint.
	 * Only accounts that are pending or rejected can be changed: other users are never touched.
	 * @return array|WP_Error array( 'user' => WP_User, 'decision' => string, 'role' => string )
	 */
	public static function apply( $id, $decision, $role = 'pm_staff', $via = '', $by = '' ) {
		$u = $id ? get_userdata( (int) $id ) : false;
		if ( ! $u ) { return new WP_Error( 'not_found', 'This user no longer exists.' ); }
		$roles = (array) $u->roles;
		$cur = $roles ? reset( $roles ) : '';
		if ( ! array_intersect( array( 'pm_pending', 'pm_rejected' ), $roles ) || ( 'reject' === $decision && in_array( 'pm_rejected', $roles, true ) ) ) {
			return new WP_Error( 'already_decided', 'This request has already been decided.', array( 'current' => $cur ) );
		}
		if ( 'approve' === $decision ) {
			if ( ! isset( self::ROLES[ $role ] ) ) { $role = 'pm_staff'; }
			$u->set_role( $role );
			update_user_meta( $u->ID, 'pm_approved_at', time() );
			$body = "Your PinoMed account has been approved. You can now log in:\n" . home_url( '/account/' ) . "\n\nحساب PinoMed شما تأیید شد و اکنون می‌توانید وارد شوید.";
			$subject = 'PinoMed: your account was approved / حساب شما تأیید شد';
		} else {
			$role = 'pm_rejected';
			$u->set_role( 'pm_rejected' );
			$body = "Your PinoMed registration request was not approved. Please contact your administrator if you think this is a mistake.\n\nدرخواست ثبت‌نام شما در PinoMed تأیید نشد. در صورت اشتباه بودن با مدیر سامانه تماس بگیرید.";
			$subject = 'PinoMed: registration request / درخواست ثبت‌نام';
		}
		PinoMed_Database::audit( 'approve' === $decision ? 'registration_approved' : 'registration_rejected', 'user', $u->ID, array_filter( array( 'via' => $via, 'by' => $by, 'role' => $role ) ) );
		wp_mail( $u->user_email, $subject, $body ); // sent only if the site's email delivery is configured
		return array( 'user' => $u, 'decision' => $decision, 'role' => $role );
	}

	public static function decide() {
		if ( ! current_user_can( 'promote_users' ) ) { wp_die( 'Not allowed.' ); }
		$id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'pm_decide_' . $id );
		$decision = ( isset( $_POST['decision'] ) && 'approve' === $_POST['decision'] ) ? 'approve' : 'reject';
		$role = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : 'pm_staff';
		$r = self::apply( $id, $decision, $role );
		if ( is_wp_error( $r ) ) { wp_die( 'This request can no longer be changed.' ); }
		wp_safe_redirect( admin_url( 'users.php?page=pinomed-requests&pm_done=' . ( 'approve' === $decision ? 'approved' : 'rejected' ) ) );
		exit;
	}
}
