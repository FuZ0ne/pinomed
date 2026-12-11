<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class PinoMed_Exams {
	const NONCE = 'pm_exam_save';
	const PER_PAGE = 20;
	const MAX_PER_HOUR = 10;
	const TOKEN_TTL = 21600; // 6 hours

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_box' ) );
		add_action( 'save_post_pm_exam', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'pm_exam' !== $screen->post_type ) { return; }
		wp_enqueue_script( 'pm-admin-exam', PINOMED_URL . 'assets/admin-exam.js', array(), PINOMED_VERSION, true );
	}

	/** Questions asked per attempt: 10 unless the exam says otherwise (0 = every question in the bank). */
	private static function draw_count( $id ) {
		$r = get_post_meta( $id, '_pm_draw', true );
		return '' === $r ? 10 : (int) $r;
	}

	/* ---------- Admin UI ---------- */
	public static function add_box() {
		add_meta_box( 'pm_exam_data', 'Exam settings and questions', array( __CLASS__, 'render_box' ), 'pm_exam', 'normal', 'high' );
	}

	public static function render_box( $post ) {
		wp_nonce_field( self::NONCE, 'pm_nonce' );
		$m = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
		$pass = $m( '_pm_pass' );
		$cfg = $m( '_pm_exam' );
		$draw = self::draw_count( $post->ID );
		$shuf = metadata_exists( 'post', $post->ID, '_pm_shuffle_o' ) ? ( '1' === $m( '_pm_shuffle_o' ) ) : true;
		echo '<style>#pm-exam-editor .pmq{border:1px solid #c3c4c7;border-radius:6px;background:#fff;margin:0 0 8px;padding:6px 12px}#pm-exam-editor .pmq.bad{border-color:#d63638;background:#fcf0f1}#pm-exam-editor .pmq>summary{cursor:pointer;font-weight:600;padding:4px 0}#pm-exam-editor .pmf{margin:10px 0}#pm-exam-editor .pmf>label{display:block;font-size:12px;color:#50575e;margin-bottom:2px}#pm-exam-editor textarea,#pm-exam-editor input[type=text]{width:100%}#pm-exam-editor .pmo{display:grid;grid-template-columns:24px 1fr 1fr 30px;gap:6px;align-items:center;margin:4px 0}#pm-exam-editor .pmbar{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin:8px 0}#pm-exam-editor .pmmsg{padding:6px 10px;border-left:4px solid #2271b1;background:#f0f6fc;margin:8px 0}#pm-exam-editor .pmmsg.err{border-color:#d63638;background:#fcf0f1}</style>';
		echo '<table class="form-table">';
		printf( '<tr><th><label for="_pm_title_en">Title (English)</label></th><td><input type="text" class="regular-text" id="_pm_title_en" name="_pm_title_en" value="%s"></td></tr>', esc_attr( $m( '_pm_title_en' ) ) );
		printf( '<tr><th><label for="_pm_pass">Pass mark (%%)</label></th><td><input type="number" min="1" max="100" id="_pm_pass" name="_pm_pass" value="%d"></td></tr>', $pass ? (int) $pass : 70 );
		printf( '<tr><th><label for="_pm_draw">Questions per attempt</label></th><td><input type="number" min="0" max="500" style="width:80px" id="_pm_draw" name="_pm_draw" value="%d"> <label><input type="checkbox" name="_pm_shuffle_o" value="1" %s> Shuffle the answer options</label><p class="description">Every attempt gets its own random selection from the question bank below (0 = ask every question). If the bank has fewer questions than this number, all of them are asked. After submitting, the learner sees every question with the correct answer and your explanation. The server remembers which questions were served, so answers cannot be tampered with.</p></td></tr>', $draw, checked( $shuf, true, false ) );
		echo '<tr><th>Question bank</th><td><div id="pm-exam-editor"><p class="description">Loading the editor… (needs JavaScript)</p></div>';
		echo '<details style="margin-top:14px"><summary style="cursor:pointer;font-weight:600">Advanced: JSON (import / export)</summary>';
		echo '<textarea class="large-text code" rows="14" id="pm_exam" name="pm_exam">' . esc_textarea( $cfg ? wp_json_encode( $cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) : '' ) . '</textarea>';
		echo '<p class="description">Single-answer multiple choice, 2 to 6 options per question. "correct" is the zero-based index of the right option. Answer keys stay on the server. Only publish clinical content after your review process.</p></details>';
		echo '</td></tr></table>';
	}

	public static function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
		if ( ! isset( $_POST['pm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pm_nonce'] ) ), self::NONCE ) ) { return; }
		if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
		update_post_meta( $post_id, '_pm_title_en', isset( $_POST['_pm_title_en'] ) ? sanitize_text_field( wp_unslash( $_POST['_pm_title_en'] ) ) : '' );
		update_post_meta( $post_id, '_pm_pass', isset( $_POST['_pm_pass'] ) ? min( 100, max( 1, absint( $_POST['_pm_pass'] ) ) ) : 70 );
		update_post_meta( $post_id, '_pm_shuffle_o', empty( $_POST['_pm_shuffle_o'] ) ? '' : '1' );
		update_post_meta( $post_id, '_pm_draw', isset( $_POST['_pm_draw'] ) ? min( 500, absint( $_POST['_pm_draw'] ) ) : 0 );
		$raw = isset( $_POST['pm_exam'] ) ? trim( wp_unslash( $_POST['pm_exam'] ) ) : '';
		if ( '' === $raw ) { update_post_meta( $post_id, '_pm_exam', array() ); return; }
		$clean = self::clean( json_decode( $raw, true ) );
		if ( is_wp_error( $clean ) ) {
			set_transient( 'pm_exam_err_' . get_current_user_id(), $clean->get_error_message(), 60 );
			return;
		}
		update_post_meta( $post_id, '_pm_exam', $clean );
	}

	public static function notice() {
		$k = 'pm_exam_err_' . get_current_user_id();
		$e = get_transient( $k );
		if ( $e ) {
			delete_transient( $k );
			echo '<div class="notice notice-error"><p>Exam questions not saved: ' . esc_html( $e ) . ' The previous questions were kept.</p></div>';
		}
	}

	public static function clean( $d ) {
		if ( ! is_array( $d ) || empty( $d['questions'] ) || ! is_array( $d['questions'] ) ) { return new WP_Error( 'pm_exam', 'Invalid JSON: expected an object with a non-empty "questions" list.' ); }
		$out = array( 'questions' => array() );
		$ids = array();
		foreach ( $d['questions'] as $q ) {
			$id = ( is_array( $q ) && isset( $q['id'] ) ) ? sanitize_key( $q['id'] ) : '';
			if ( '' === $id || empty( $q['text'] ) ) { return new WP_Error( 'pm_exam', 'Every question needs an "id" and "text".' ); }
			if ( isset( $ids[ $id ] ) ) { return new WP_Error( 'pm_exam', 'Duplicate question id: ' . $id ); }
			$ids[ $id ] = 1;
			if ( empty( $q['options'] ) || ! is_array( $q['options'] ) || count( $q['options'] ) < 2 || count( $q['options'] ) > 6 ) { return new WP_Error( 'pm_exam', 'Question ' . $id . ' needs 2 to 6 options.' ); }
			$opts = array();
			foreach ( $q['options'] as $o ) {
				if ( ! is_array( $o ) || empty( $o['text'] ) ) { return new WP_Error( 'pm_exam', 'Every option in ' . $id . ' needs "text".' ); }
				$opts[] = array( 'text' => sanitize_text_field( $o['text'] ), 'text_en' => isset( $o['text_en'] ) ? sanitize_text_field( $o['text_en'] ) : '' );
			}
			if ( ! isset( $q['correct'] ) || ! is_int( $q['correct'] ) || $q['correct'] < 0 || $q['correct'] >= count( $opts ) ) { return new WP_Error( 'pm_exam', 'Question ' . $id . ' needs a valid integer "correct" index.' ); }
			$out['questions'][] = array(
				'id' => $id, 'text' => sanitize_textarea_field( $q['text'] ), 'text_en' => isset( $q['text_en'] ) ? sanitize_textarea_field( $q['text_en'] ) : '',
				'options' => $opts, 'correct' => $q['correct'],
				'explanation' => isset( $q['explanation'] ) ? sanitize_textarea_field( $q['explanation'] ) : '', 'explanation_en' => isset( $q['explanation_en'] ) ? sanitize_textarea_field( $q['explanation_en'] ) : '',
			);
		}
		return $out;
	}

	/* ---------- REST ---------- */
	public static function routes() {
		$any = array( 'PinoMed_Permissions', 'member' );
		register_rest_route( 'pinomed/v1', '/exams', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_list' ), 'permission_callback' => '__return_true' ) );
		register_rest_route( 'pinomed/v1', '/exams/attempts', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_attempts' ), 'permission_callback' => $any ) );
		register_rest_route( 'pinomed/v1', '/exams/attempts/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_attempt' ), 'permission_callback' => $any ) );
		register_rest_route( 'pinomed/v1', '/exams/(?P<id>\d+)', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'rest_one' ), 'permission_callback' => $any ) );
		register_rest_route( 'pinomed/v1', '/exams/(?P<id>\d+)/attempts', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'rest_submit' ), 'permission_callback' => $any ) );
	}

	private static function lang( $req ) { return 'en' === $req->get_param( 'lang' ) ? 'en' : 'fa'; }
	private static function pick( $a, $k, $lang ) { return ( 'en' === $lang && ! empty( $a[ $k . '_en' ] ) ) ? $a[ $k . '_en' ] : ( isset( $a[ $k ] ) ? $a[ $k ] : '' ); }
	private static function err( $c, $m, $s = 400, $x = array() ) { return new WP_Error( $c, $m, array_merge( array( 'status' => $s ), $x ) ); }
	private static function title( $id, $lang ) { $en = ( 'en' === $lang ) ? get_post_meta( $id, '_pm_title_en', true ) : ''; return $en ? $en : get_the_title( $id ); }
	/** Start of today in the SITE timezone (Settings > General), as a UTC datetime: attempts are stored in UTC. */
	private static function day_start_utc() {
		$d = new DateTime( 'today', wp_timezone() );
		return $d->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	private static function next_day_iso() {
		$d = new DateTime( 'tomorrow', wp_timezone() );
		return $d->format( 'c' );
	}

	/** True if this member already submitted this exam today (one attempt per exam per day). */
	private static function done_today( $uid, $exam_id ) {
		global $wpdb;
		$t = PinoMed_Database::t( 'exam_attempts' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND exam_id = %d AND created_at >= %s", (int) $uid, (int) $exam_id, self::day_start_utc() ) ) > 0;
	}

	private static function err_done_today() {
		return self::err( 'pm_done_today', 'You already took this exam today. You can take it again tomorrow.', 409, array( 'available_at' => self::next_day_iso() ) );
	}

	private static function iso( $s ) { return gmdate( 'c', strtotime( $s . ' UTC' ) ); }
	private static function b64( $s ) { return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' ); }

	/** Signed list of the question ids served in one attempt. */
	private static function make_token( $exam_id, $qids ) {
		$p = self::b64( wp_json_encode( array( 'e' => $exam_id, 'q' => array_values( $qids ), 'u' => get_current_user_id(), 't' => time() ) ) );
		return $p . '.' . hash_hmac( 'sha256', $p, wp_salt( 'auth' ) );
	}

	private static function read_token( $tok, $exam_id ) {
		$parts = explode( '.', (string) $tok );
		if ( 2 !== count( $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'auth' ) ), $parts[1] ) ) { return false; }
		$d = json_decode( base64_decode( strtr( $parts[0], '-_', '+/' ) ), true );
		if ( ! is_array( $d ) || (int) $d['e'] !== (int) $exam_id || (int) $d['u'] !== get_current_user_id() || time() - (int) $d['t'] > self::TOKEN_TTL ) { return false; }
		return is_array( $d['q'] ) ? $d['q'] : false;
	}

	private static function exam( $id ) {
		$p = get_post( (int) $id );
		if ( ! $p || 'pm_exam' !== $p->post_type || 'publish' !== $p->post_status ) { return null; }
		$cfg = get_post_meta( $p->ID, '_pm_exam', true );
		if ( ! is_array( $cfg ) || empty( $cfg['questions'] ) ) { return null; }
		return array( 'post' => $p, 'questions' => $cfg['questions'] );
	}

	public static function rest_list( $req ) {
		global $wpdb;
		$lang = self::lang( $req );
		$posts = get_posts( array( 'post_type' => 'pm_exam', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		$stats = array();
		$t = PinoMed_Database::t( 'exam_attempts' );
		$today = array();
		if ( PinoMed_Permissions::member() ) {
			foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT exam_id, COUNT(*) n, MAX(percent) best, MAX(passed) passed FROM $t WHERE user_id = %d GROUP BY exam_id", get_current_user_id() ) ) as $r ) { $stats[ (int) $r->exam_id ] = $r; }
			foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT exam_id FROM $t WHERE user_id = %d AND created_at >= %s", get_current_user_id(), self::day_start_utc() ) ) as $eid ) { $today[ (int) $eid ] = true; }
		}
		$out = array();
		foreach ( $posts as $p ) {
			$cfg = get_post_meta( $p->ID, '_pm_exam', true );
			if ( ! is_array( $cfg ) || empty( $cfg['questions'] ) ) { continue; }
			$s = isset( $stats[ $p->ID ] ) ? $stats[ $p->ID ] : null;
			$total = count( $cfg['questions'] );
			$draw = self::draw_count( $p->ID );
			$out[] = array(
				'id' => $p->ID, 'title' => self::title( $p->ID, $lang ), 'excerpt' => wp_strip_all_tags( $p->post_excerpt ), 'questions' => ( $draw > 0 && $draw < $total ) ? $draw : $total,
				'pass_percent' => (int) ( get_post_meta( $p->ID, '_pm_pass', true ) ?: 70 ),
				'attempts' => $s ? (int) $s->n : 0, 'best' => $s ? (int) $s->best : null, 'passed' => $s ? (bool) $s->passed : false,
				'done_today' => ! empty( $today[ $p->ID ] ), // one attempt per exam per day: such an exam is hidden until tomorrow
			);
		}
		return rest_ensure_response( $out );
	}

	/** Questions WITHOUT answer keys or explanations. Options carry their original index as "v", so shuffling never changes what is correct. */
	public static function rest_one( $req ) {
		$e = self::exam( $req['id'] );
		if ( ! $e ) { return self::err( 'pm_not_found', 'Exam not found.', 404 ); }
		if ( self::done_today( get_current_user_id(), $e['post']->ID ) ) { return self::err_done_today(); }
		$lang = self::lang( $req );
		$id = $e['post']->ID;
		$qs = $e['questions'];
		$draw = self::draw_count( $id );
		shuffle( $qs ); // a fresh random order and selection for every attempt
		if ( $draw > 0 && $draw < count( $qs ) ) { $qs = array_slice( $qs, 0, $draw ); }
		$shuf_o = ( '1' === get_post_meta( $id, '_pm_shuffle_o', true ) );
		$out = array(); $ids = array();
		foreach ( $qs as $q ) {
			$o = array();
			foreach ( $q['options'] as $i => $op ) { $o[] = array( 'v' => $i, 't' => self::pick( $op, 'text', $lang ) ); }
			if ( $shuf_o ) { shuffle( $o ); }
			$out[] = array( 'id' => $q['id'], 'text' => self::pick( $q, 'text', $lang ), 'options' => $o );
			$ids[] = $q['id'];
		}
		return rest_ensure_response( array( 'id' => $id, 'title' => self::title( $id, $lang ), 'description' => wp_strip_all_tags( $e['post']->post_content ), 'pass_percent' => (int) ( get_post_meta( $id, '_pm_pass', true ) ?: 70 ), 'questions' => $out, 'token' => self::make_token( $id, $ids ) ) );
	}

	public static function rest_submit( $req ) {
		global $wpdb;
		$e = self::exam( $req['id'] );
		if ( ! $e ) { return self::err( 'pm_not_found', 'Exam not found.', 404 ); }
		$p = $req->get_json_params();
		if ( ! is_array( $p ) || ! isset( $p['answers'] ) || ! is_array( $p['answers'] ) ) { return self::err( 'pm_invalid', 'Invalid request body.' ); }
		$id = $e['post']->ID;
		$served = self::read_token( isset( $p['token'] ) ? $p['token'] : '', $id );
		if ( false === $served ) { return self::err( 'pm_token', 'This exam session expired. Please open the exam again.', 409 ); }
		$lang = ( isset( $p['lang'] ) && 'en' === $p['lang'] ) ? 'en' : 'fa';
		$uid = get_current_user_id();
		if ( self::done_today( $uid, $id ) ) { return self::err_done_today(); }
		$lock = 'pm_exl_' . $uid . '_' . $id; // two quick submissions (double tap, two tabs) must not both count
		if ( get_transient( $lock ) ) { return self::err_done_today(); }
		set_transient( $lock, 1, 30 );
		$t = PinoMed_Database::t( 'exam_attempts' );
		$recent = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE user_id = %d AND exam_id = %d AND created_at > %s", $uid, $id, gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS ) ) );
		if ( $recent >= self::MAX_PER_HOUR ) { return self::err( 'pm_rate', 'Too many attempts. Please try again later.', 429 ); }

		$by_id = array();
		foreach ( $e['questions'] as $q ) { $by_id[ $q['id'] ] = $q; }
		$score = 0; $ans = array(); $review = array(); $missing = array();
		foreach ( $served as $qid ) {
			if ( ! isset( $by_id[ $qid ] ) ) { continue; }
			$q = $by_id[ $qid ];
			$a = isset( $p['answers'][ $qid ] ) ? $p['answers'][ $qid ] : null;
			if ( null === $a || ! is_numeric( $a ) || (int) $a < 0 || (int) $a >= count( $q['options'] ) ) { $missing[] = $qid; continue; }
			$a = (int) $a;
			$ok = ( $a === (int) $q['correct'] );
			if ( $ok ) { $score++; }
			$ans[ $qid ] = $a;
			$review[] = array( 'id' => $qid, 'correct' => $ok, 'correct_index' => (int) $q['correct'], 'selected' => $a, 'explanation' => self::pick( $q, 'explanation', $lang ) );
		}
		if ( $missing ) { return self::err( 'pm_incomplete', 'Please answer every question.', 422, array( 'missing' => $missing ) ); }
		$total = count( $ans );
		if ( ! $total ) { return self::err( 'pm_token', 'This exam changed. Please open it again.', 409 ); }
		$percent = (int) round( $score * 100 / $total );
		$pass = (int) ( get_post_meta( $id, '_pm_pass', true ) ?: 70 );
		$passed = $percent >= $pass;
		$wpdb->insert( $t, array( 'exam_id' => $id, 'user_id' => $uid, 'score' => $score, 'total' => $total, 'percent' => $percent, 'passed' => $passed ? 1 : 0, 'answers' => wp_json_encode( $ans ), 'created_at' => gmdate( 'Y-m-d H:i:s' ) ) );
		$aid = (int) $wpdb->insert_id;
		PinoMed_Database::audit( 'exam_attempt', 'exam', $id, array( 'attempt' => $aid, 'percent' => $percent ) );
		return rest_ensure_response( array( 'attempt_id' => $aid, 'score' => $score, 'total' => $total, 'percent' => $percent, 'passed' => $passed, 'pass_percent' => $pass, 'review' => $review ) );
	}

	public static function rest_attempts( $req ) {
		global $wpdb;
		$lang = self::lang( $req );
		$all = current_user_can( 'pm_view_reports' ) && 'all' === $req->get_param( 'scope' );
		$t = PinoMed_Database::t( 'exam_attempts' );
		$w = array( '1=1' ); $a = array();
		if ( ! $all ) { $w[] = 'user_id = %d'; $a[] = get_current_user_id(); }
		$ex = absint( $req->get_param( 'exam_id' ) );
		if ( $ex ) { $w[] = 'exam_id = %d'; $a[] = $ex; }
		$where = implode( ' AND ', $w );
		$page = max( 1, absint( $req->get_param( 'page' ) ) );
		$total = (int) ( $a ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $where", $a ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE $where" ) );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, exam_id, user_id, score, total, percent, passed, created_at FROM $t WHERE $where ORDER BY id DESC LIMIT %d OFFSET %d", array_merge( $a, array( self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE ) ) ) );
		$items = array();
		foreach ( $rows as $r ) {
			$items[] = array( 'id' => (int) $r->id, 'exam_id' => (int) $r->exam_id, 'exam' => self::title( $r->exam_id, $lang ), 'user' => $all ? get_the_author_meta( 'display_name', $r->user_id ) : '',
				'score' => (int) $r->score, 'total' => (int) $r->total, 'percent' => (int) $r->percent, 'passed' => (bool) $r->passed, 'date' => self::iso( $r->created_at ) );
		}
		return rest_ensure_response( array( 'items' => $items, 'total' => $total, 'page' => $page, 'pages' => (int) ceil( $total / self::PER_PAGE ), 'can_review' => current_user_can( 'pm_view_reports' ), 'scope' => $all ? 'all' : 'mine' ) );
	}

	/**
	 * One of the member's OWN past attempts, for review: every question that was asked, the member's answer, the correct answer and the explanation.
	 * Rebuilt from the stored answers and the current exam text (so a question edited or deleted after the attempt is shown as it is now).
	 */
	public static function rest_attempt( $req ) {
		global $wpdb;
		$lang = self::lang( $req );
		$t    = PinoMed_Database::t( 'exam_attempts' );
		$row  = $wpdb->get_row( $wpdb->prepare( "SELECT id, exam_id, score, total, percent, passed, answers, created_at FROM $t WHERE id = %d AND user_id = %d", absint( $req['id'] ), get_current_user_id() ) );
		if ( ! $row ) { return self::err( 'pm_not_found', 'Result not found.', 404 ); }
		$cfg   = get_post_meta( (int) $row->exam_id, '_pm_exam', true );
		$by_id = array();
		if ( is_array( $cfg ) && ! empty( $cfg['questions'] ) ) {
			foreach ( $cfg['questions'] as $q ) { $by_id[ $q['id'] ] = $q; }
		}
		$ans   = json_decode( (string) $row->answers, true );
		$ans   = is_array( $ans ) ? $ans : array();
		$items = array();
		foreach ( $ans as $qid => $sel ) {
			if ( ! isset( $by_id[ $qid ] ) ) { continue; }
			$q = $by_id[ $qid ];
			$o = array();
			foreach ( $q['options'] as $i => $op ) { $o[] = array( 'v' => $i, 't' => self::pick( $op, 'text', $lang ) ); }
			$items[] = array(
				'id' => (string) $qid, 'text' => self::pick( $q, 'text', $lang ), 'options' => $o,
				'selected' => (int) $sel, 'correct_index' => (int) $q['correct'], 'correct' => ( (int) $sel === (int) $q['correct'] ),
				'explanation' => self::pick( $q, 'explanation', $lang ),
			);
		}
		return rest_ensure_response( array(
			'id' => (int) $row->id, 'exam_id' => (int) $row->exam_id, 'exam' => self::title( $row->exam_id, $lang ),
			'score' => (int) $row->score, 'total' => (int) $row->total, 'percent' => (int) $row->percent, 'passed' => (bool) $row->passed,
			'pass_percent' => (int) ( get_post_meta( (int) $row->exam_id, '_pm_pass', true ) ?: 70 ), 'date' => self::iso( $row->created_at ),
			'items' => $items, 'removed' => max( 0, count( $ans ) - count( $items ) ),
		) );
	}
}
