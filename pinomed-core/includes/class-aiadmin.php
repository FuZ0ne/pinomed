<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * wp-admin screens for the AI Assistant (administrators only):
 *  - Settings > PinoMed documents: upload / delete the documents the assistant answers from; the RAG service re-indexes in the background.
 *  - Settings > PinoMed AI feedback: totals of thumbs up/down and which DOCUMENTS were behind helpful / unhelpful answers.
 *    Deliberately no question text, answer text or user names: members' chats stay private.
 */
class PinoMed_AIAdmin {
	const MAX_BYTES = 26214400; // 25 MB, same as the service default

	public static function init() {
		add_action( 'admin_menu', function () {
			add_options_page( 'PinoMed documents', 'PinoMed documents', 'manage_options', 'pinomed-docs', array( __CLASS__, 'render_docs' ) );
			add_options_page( 'PinoMed AI feedback', 'PinoMed AI feedback', 'manage_options', 'pinomed-feedback', array( __CLASS__, 'render_feedback' ) );
		} );
		add_action( 'admin_post_pm_doc_upload', array( __CLASS__, 'handle_upload' ) );
		add_action( 'admin_post_pm_doc_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_post_pm_doc_rebuild', array( __CLASS__, 'handle_rebuild' ) );
		add_action( 'admin_post_pm_trolley_sync', array( __CLASS__, 'handle_trolley_sync' ) );
	}

	/* ---------- talking to the RAG service ---------- */
	public static function call( $method, $path, $body = null, $timeout = 20 ) {
		$e = PinoMed_AI::endpoint();
		if ( ! $e ) { return new WP_Error( 'unconfigured', 'The assistant service URL and key are not set (wp-config.php or Settings > PinoMed).' ); }
		$args = array( 'method' => $method, 'timeout' => $timeout, 'redirection' => 0, 'headers' => array( 'Authorization' => 'Bearer ' . $e[1] ) );
		if ( null !== $body ) {
			$args['body'] = $body;
			$args['headers']['Content-Type'] = 'application/octet-stream';
		}
		$res = wp_remote_request( $e[0] . $path, $args );
		if ( is_wp_error( $res ) ) { return new WP_Error( 'unreachable', 'The assistant service could not be reached.' ); }
		$code = (int) wp_remote_retrieve_response_code( $res );
		$j    = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 400 ) {
			$c = ( is_array( $j ) && isset( $j['error']['code'] ) ) ? $j['error']['code'] : ( is_array( $j ) && isset( $j['code'] ) ? $j['code'] : 'http_' . $code );
			return new WP_Error( sanitize_key( (string) $c ), 'The service answered with an error.' );
		}
		return is_array( $j ) ? $j : array();
	}

	private static function back( $msg ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'pinomed-docs', 'pm_msg' => rawurlencode( $msg ) ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	private static function guard( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Not allowed.', 403 ); }
		check_admin_referer( $action );
	}

	private static function level() {
		return ( isset( $_POST['pm_level'] ) && 'supervisor' === $_POST['pm_level'] ) ? 'supervisor' : 'staff'; // phpcs:ignore WordPress.Security.NonceVerification
	}

	/* ---------- handlers ---------- */
	public static function handle_upload() {
		self::guard( 'pm_doc_upload' );
		$f = isset( $_FILES['pm_doc'] ) ? $_FILES['pm_doc'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $f || UPLOAD_ERR_OK !== (int) $f['error'] || ! is_uploaded_file( $f['tmp_name'] ) ) { self::back( 'err:upload' ); }
		$name = sanitize_file_name( wp_unslash( $f['name'] ) );
		if ( ! in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), array( 'pdf', 'txt', 'md' ), true ) ) { self::back( 'err:unsupported_type' ); }
		if ( (int) $f['size'] > self::MAX_BYTES || (int) $f['size'] <= 0 ) { self::back( 'err:too_large' ); }
		$data = file_get_contents( $f['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( false === $data ) { self::back( 'err:upload' ); }
		$r = self::call( 'POST', '/api/docs?name=' . rawurlencode( $name ) . '&level=' . self::level(), $data, 120 );
		self::back( is_wp_error( $r ) ? 'err:' . $r->get_error_code() : 'ok:uploaded' );
	}

	public static function handle_delete() {
		self::guard( 'pm_doc_delete' );
		$name = isset( $_POST['pm_name'] ) ? sanitize_file_name( wp_unslash( $_POST['pm_name'] ) ) : '';
		$r    = self::call( 'DELETE', '/api/docs?name=' . rawurlencode( $name ) . '&level=' . self::level() );
		self::back( is_wp_error( $r ) ? 'err:' . $r->get_error_code() : 'ok:deleted' );
	}

	public static function handle_rebuild() {
		self::guard( 'pm_doc_rebuild' );
		$full = ! empty( $_POST['pm_full'] ) ? 'true' : 'false';
		$r    = self::call( 'POST', '/api/index/rebuild?full=' . $full );
		self::back( is_wp_error( $r ) ? 'err:' . $r->get_error_code() : 'ok:rebuild' );
	}

	public static function handle_trolley_sync() {
		self::guard( 'pm_trolley_sync' );
		list( $ok, $bad ) = PinoMed_TrolleySync::sync_all();
		self::back( $bad ? 'err:trolley_sync:' . $ok . ':' . $bad : 'ok:trolley_sync:' . $ok );
	}

	/* ---------- screen: documents ---------- */
	private static function message_text( $m ) {
		if ( 0 === strpos( $m, 'ok:trolley_sync:' ) ) { return array( 'ok', (int) substr( $m, 16 ) . ' trolley(s) shared with the assistant; the index is updating.' ); }
		if ( 0 === strpos( $m, 'err:trolley_sync:' ) ) { $p = explode( ':', $m ); return array( 'err', ( isset( $p[2] ) ? (int) $p[2] : 0 ) . ' trolley(s) shared, ' . ( isset( $p[3] ) ? (int) $p[3] : 0 ) . ' failed. Check the service and try again.' ); }
		$map = array(
			'ok:uploaded'          => array( 'ok', 'File uploaded. The assistant index is updating in the background; this usually takes under a minute.' ),
			'ok:deleted'           => array( 'ok', 'Document deleted. The index is updating.' ),
			'ok:rebuild'           => array( 'ok', 'Index update started.' ),
			'err:upload'           => array( 'err', 'The upload failed. Check the file and try again.' ),
			'err:unsupported_type' => array( 'err', 'Only PDF, TXT and MD files are supported.' ),
			'err:too_large'        => array( 'err', 'The file is too large (limit 25 MB).' ),
			'err:unconfigured'     => array( 'err', 'The assistant service URL and key are not set.' ),
			'err:unreachable'      => array( 'err', 'The assistant service could not be reached. Check the URL, the key and the server.' ),
			'err:rag_not_configured' => array( 'err', 'The service has no provider key yet (OPENAI_API_KEY in its .env file).' ),
			'err:not_found'        => array( 'err', 'Document not found.' ),
		);
		return isset( $map[ $m ] ) ? $map[ $m ] : ( 0 === strpos( $m, 'err:' ) ? array( 'err', 'The service rejected the request (' . esc_html( substr( $m, 4 ) ) . ').' ) : null );
	}

	public static function render_docs() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		echo '<div class="wrap"><h1>PinoMed documents</h1>';
		$msg = isset( $_GET['pm_msg'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['pm_msg'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $msg && ( $t = self::message_text( $msg ) ) ) { // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', 'ok' === $t[0] ? 'success' : 'error', esc_html( $t[1] ) );
		}
		echo '<p>These documents are what the AI Assistant answers from. Upload PDF, TXT or MD files; the assistant index updates by itself (only new or changed text is processed). Files marked <em>Supervisors only</em> are used only when a supervisor asks.</p>';

		$docs = self::call( 'GET', '/api/docs' );
		$idx  = is_wp_error( $docs ) ? $docs : self::call( 'GET', '/api/index' );
		if ( is_wp_error( $docs ) ) {
			$t = self::message_text( 'err:' . $docs->get_error_code() );
			echo '<div class="notice notice-error"><p>' . esc_html( $t ? $t[1] : 'The assistant service is not available.' ) . '</p></div></div>';
			return;
		}
		$state = isset( $docs['index']['state'] ) ? $docs['index']['state'] : 'idle';
		$kb    = ( ! is_wp_error( $idx ) && isset( $idx['knowledge_base'] ) ) ? $idx['knowledge_base'] : null;
		echo '<p><strong>Index:</strong> ';
		if ( 'building' === $state ) {
			echo 'updating now… <span class="spinner is-active" style="float:none"></span>';
		} elseif ( ! empty( $docs['index']['error'] ) ) {
			echo '<span style="color:#d63638">the last update failed (' . esc_html( $docs['index']['error'] ) . '). Check the service logs.</span>';
		} else {
			echo 'ready';
		}
		if ( $kb && isset( $kb['chunks'] ) ) { echo ' &middot; ' . (int) $kb['chunks'] . ' text pieces from ' . (int) $kb['documents'] . ' document(s)'; }
		echo '</p>';
		if ( 'building' === $state ) { echo '<script>setTimeout(function(){location.reload()},5000)</script>'; }

		echo '<h2>Upload a document</h2><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pm_doc_upload' );
		echo '<input type="hidden" name="action" value="pm_doc_upload"><input type="file" name="pm_doc" accept=".pdf,.txt,.md" required> ';
		echo '<select name="pm_level" aria-label="Who can use this document"><option value="staff">All staff</option><option value="supervisor">Supervisors only</option></select> ';
		echo '<button class="button button-primary">Upload</button><p class="description">PDF (with selectable text), TXT or MD, up to 25 MB. Uploading a file with the same name replaces it. TXT files should be saved as UTF-8.</p></form>';

		echo '<h2>Documents</h2>';
		$list = isset( $docs['documents'] ) && is_array( $docs['documents'] ) ? $docs['documents'] : array();
		if ( ! $list ) {
			echo '<p>No documents yet.</p>';
		} else {
			echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>File</th><th>Visible to</th><th>Size</th><th>Updated</th><th></th></tr></thead><tbody>';
			foreach ( $list as $d ) {
				$name = isset( $d['name'] ) ? (string) $d['name'] : '';
				$tid  = preg_match( '/^trolley-(\d+)\.md$/i', $name, $mm ) ? (int) $mm[1] : 0;
				if ( $tid ) {
					echo '<tr><td dir="auto">' . esc_html( get_the_title( $tid ) ?: $name ) . ' <em>(trolley data)</em></td><td>All staff</td><td>' . esc_html( size_format( isset( $d['size'] ) ? (int) $d['size'] : 0 ) ) . '</td><td>' . esc_html( isset( $d['modified'] ) ? wp_date( get_option( 'date_format' ) . ' H:i', (int) $d['modified'] ) : '' ) . '</td><td><span class="description">updated automatically</span></td></tr>';
					continue;
				}
				echo '<tr><td dir="auto">' . esc_html( $name ) . '</td><td>' . ( ( isset( $d['level'] ) && 'supervisor' === $d['level'] ) ? 'Supervisors only' : 'All staff' ) . '</td>';
				echo '<td>' . esc_html( size_format( isset( $d['size'] ) ? (int) $d['size'] : 0 ) ) . '</td><td>' . esc_html( isset( $d['modified'] ) ? wp_date( get_option( 'date_format' ) . ' H:i', (int) $d['modified'] ) : '' ) . '</td><td>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Delete this document?\')">';
				wp_nonce_field( 'pm_doc_delete' );
				printf( '<input type="hidden" name="action" value="pm_doc_delete"><input type="hidden" name="pm_name" value="%s"><input type="hidden" name="pm_level" value="%s"><button class="button button-link-delete">Delete</button></form></td></tr>', esc_attr( $name ), esc_attr( isset( $d['level'] ) ? $d['level'] : 'staff' ) );
			}
			echo '</tbody></table>';
		}

		echo '<h2>Trolley data</h2><p>Every published trolley (items, quantities, descriptions and the five detail sections) is shared with the assistant automatically a few seconds after you save it, and removed when you archive or delete it. Use the button if you want to share all trolleys now, for example the first time.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pm_trolley_sync' );
		echo '<input type="hidden" name="action" value="pm_trolley_sync"><button class="button">Share all trolleys with the assistant now</button></form>';

		echo '<h2>Index</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pm_doc_rebuild' );
		echo '<input type="hidden" name="action" value="pm_doc_rebuild"><button class="button">Update index now</button> <label><input type="checkbox" name="pm_full" value="1"> process everything again (only needed after changing the embedding model)</label></form>';
		echo '</div>';
	}

	/* ---------- screen: feedback ---------- */
	public static function render_feedback() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		global $wpdb;
		$tm = PinoMed_Database::t( 'chat_messages' );
		$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $tm WHERE sender = 'a'" ); // phpcs:ignore WordPress.DB.PreparedSQL
		$up    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $tm WHERE sender = 'a' AND rating = 1" ); // phpcs:ignore WordPress.DB.PreparedSQL
		$down  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $tm WHERE sender = 'a' AND rating = -1" ); // phpcs:ignore WordPress.DB.PreparedSQL
		echo '<div class="wrap"><h1>PinoMed AI feedback</h1>';
		echo '<p>What members said about the assistant\'s answers with the thumbs buttons. For privacy this page shows <strong>only totals and document names</strong>: never questions, answers or who asked.</p>';
		printf( '<p><strong>%d</strong> answers saved &middot; <strong>%d</strong> helpful (&#128077;) &middot; <strong>%d</strong> not helpful (&#128078;)%s</p>', $total, $up, $down, ( $up + $down ) ? sprintf( ' &middot; %d%% of rated answers were helpful', round( 100 * $up / ( $up + $down ) ) ) : '' );

		$rows = $wpdb->get_results( "SELECT sources, rating FROM $tm WHERE sender = 'a' AND rating <> 0 ORDER BY id DESC LIMIT 5000" ); // phpcs:ignore WordPress.DB.PreparedSQL
		$per  = array();
		foreach ( (array) $rows as $r ) {
			$src = json_decode( (string) $r->sources, true );
			$seen = array();
			foreach ( is_array( $src ) ? $src : array() as $s ) {
				$t = isset( $s['title'] ) ? (string) $s['title'] : '';
				if ( '' === $t || isset( $seen[ $t ] ) ) { continue; }
				$seen[ $t ] = 1;
				if ( ! isset( $per[ $t ] ) ) { $per[ $t ] = array( 0, 0 ); }
				$per[ $t ][ (int) $r->rating > 0 ? 0 : 1 ]++;
			}
		}
		if ( ! $per ) {
			echo '<p>No rated answers with sources yet.</p></div>';
			return;
		}
		uasort( $per, function ( $a, $b ) { return $b[1] <=> $a[1] ?: $b[0] <=> $a[0]; } );
		echo '<h2>Documents behind rated answers</h2><p class="description">Documents with many &#128078; are the first to check: they may be unclear, outdated or incomplete. (Latest 5000 rated answers.)</p>';
		echo '<table class="widefat striped" style="max-width:700px"><thead><tr><th>Document</th><th>&#128077; helpful</th><th>&#128078; not helpful</th><th>Helpful</th></tr></thead><tbody>';
		foreach ( $per as $title => $c ) {
			printf( '<tr><td dir="auto">%s</td><td>%d</td><td>%d</td><td>%d%%</td></tr>', esc_html( $title ), $c[0], $c[1], round( 100 * $c[0] / max( 1, $c[0] + $c[1] ) ) );
		}
		echo '</tbody></table></div>';
	}
}
