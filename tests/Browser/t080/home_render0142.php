<?php
// 0.14.2 Home renderer: 0.13.0 plus the fonts.css link when TutorDashboard enqueues it, TQ_THEMEFONT=1 (a fake theme: Inter on body, headings and form controls). 0.13.0 Home renderer (TQ_EXAM, TQ_BADGES). Based on the 0.6.0 scratch REST flow test (activities version 3, migration 11, locks, version pins, delete tool). Built on the 0.5.0 one: real ReviewController, WorkController, FileController permission,
// ReviewRepository, ItemRepository, ChapterRepository, ContentRepository, FileRepository,
// AuditLog, AccessService, AccessPolicy, TutorAdapter and migrations 1-10, against a throwaway
// MariaDB (127.0.0.1:33950, database tq050). WordPress and Tutor are small stand-ins.
// Synthetic learners and text only. Not part of the repository.
// Usage: php review_flow_test.php <plugin dir>
namespace Tangnest\ThinkingQuest\Rest { function is_uploaded_file( $f ) { return is_file( $f ); } }
namespace Tangnest\ThinkingQuest\Admin { function is_uploaded_file( $f ) { return is_file( $f ); } }
namespace Tangnest\ThinkingQuest\Data { function is_uploaded_file( $f ) { return is_file( $f ); } function move_uploaded_file( $a, $b ) { return rename( $a, $b ); } }
namespace TUTOR {
	class User {
		public static function is_student_view() { return $GLOBALS['student_view'] ?? true; }
		public static function is_admin( $u = 0 ) { return in_array( (int) $u, array( 40, 41 ), true ); }
		public static function is_instructor( $u = 0, $approved = true ) { return in_array( (int) $u, array( 30, 31, 33 ), true ); }
		public static function is_instructor_view() { return ! ( $GLOBALS['student_view'] ?? true ); }
		public static function has_pending_instructor_application( $u = 0 ) { return false; }
	}
}
namespace TUTOR {
	class Dashboard {
		public static function get_account_page_url( $page = '' ) { return 'https://example.test/dashboard/account/' . $page; }
		public static function get_page_meta_data( string $s = '', string $sub = '', array $pages = array() ): array {
			$d = array(); $k = trim( $s . '/' . $sub, '/' );
			if ( $sub && isset( $pages[ $sub ] ) ) { $d = $pages[ $sub ]; } if ( $s && isset( $pages[ $s ] ) ) { $d = $pages[ $s ]; } if ( $k && isset( $pages[ $k ] ) ) { $d = $pages[ $k ]; }
			return array( 'page_data' => $d, 'meta_title' => '' );
		}
	}
}
namespace Tutor\Components {
	class SvgIcon {
		private $n = ''; private $s = 20;
		public static function make() { return new self(); }
		public function name( $n ) { $this->n = $n; return $this; }
		public function size( $s ) { $this->s = $s; return $this; }
		public function render() { echo \mock_icon( $this->n, $this->s, $GLOBALS['mock_kids'] ?? false, $GLOBALS['mock_TR'] ?? '' ); }
	}
}
namespace Tutor\Models {
	class EnrollmentModel {
		public static function is_enrolled( $course_id = 0, $user_id = 0 ) {
			global $wpdb;
			return $wpdb->get_row( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_author > 0 AND post_parent > 0 AND post_type = %s AND post_parent = %d AND post_author = %d AND post_status = %s", 'tutor_enrolled', (int) $course_id, (int) $user_id, 'completed' ) );
		}
	}
}
namespace {
error_reporting( E_ALL );
define( 'ABSPATH', __DIR__ . '/fakewp/' );
define( 'TQ_PLUGIN_DIR', rtrim( $argv[1], '/\\' ) . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'OBJECT', 'OBJECT' );
define( 'TUTOR_VERSION', '4.2.5' );

$GLOBALS['uid'] = 0; $GLOBALS['schema'] = 10; $GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );
$GLOBALS['instructors'] = array( 30 => array( 5 ), 31 => array( 6 ) );

function __( $s ) { return $s; } function _n( $a, $b, $n ) { return 1 === (int) $n ? $a : $b; }
function add_action() {} function add_filter() {} function register_rest_route() {} function do_action() {}
function is_user_logged_in() { return $GLOBALS['uid'] > 0; } function get_current_user_id() { return $GLOBALS['uid']; }
$GLOBALS['opts'] = array(); function get_option( $n, $d = false ) { if ( 'tq_db_version' === $n ) { return $GLOBALS['schema']; } return array_key_exists( $n, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $n ] : $d; }
function update_option( $n = '', $v = null ) { if ( 'tq_db_version' !== $n ) { $GLOBALS['opts'][ $n ] = $v; } return true; }
function current_time( $type, $gmt = false ) { return gmdate( 'Y-m-d H:i:s', $GLOBALS['clock'] ); }
function tick( $seconds = 60 ) { $GLOBALS['clock'] += $seconds; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function absint( $v ) { return abs( (int) $v ); }
function user_can( $u, $cap ) { $id = is_object( $u ) ? (int) $u->ID : (int) $u; return in_array( $id, array( 40, 41 ), true ); }
class WP_User { public $caps = array(); public $ID = 0; public $display_name = ''; public $roles = array(); }
function get_userdata( $u ) { global $wpdb; if ( ! $wpdb->get_var( 'SELECT ID FROM wp_users WHERE ID = ' . (int) $u ) ) { return false; } $x = new WP_User(); $x->ID = (int) $u; if ( 41 === (int) $u ) { $x->caps = array( 'tq_view_private_records' => true ); } if ( 33 === (int) $u ) { $x->roles = array( 'tutor_instructor' ); } return $x; }
define( 'TQ_PRIVATE_DIR', __DIR__ . '/private-files' ); define( 'MINUTE_IN_SECONDS', 60 );
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); } function wp_normalize_path( $p ) { return str_replace( '\\', '/', $p ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0777, true ); } function wp_delete_file( $p ) { @unlink( $p ); }
function current_user_can( $cap ) { return in_array( $GLOBALS['uid'], array( 40, 41 ), true ); } function check_admin_referer( $a ) { if ( ! empty( $GLOBALS['badnonce'] ) ) { throw new TQ_Exit( 'die: link expired' ); } return true; } function wp_verify_nonce( $n, $a ) { return empty( $GLOBALS['badnonce'] ) ? 1 : false; }
class TQ_Exit extends \Exception {} function wp_die( $m = '', $c = 0 ) { throw new TQ_Exit( 'die: ' . $m ); }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transient'] = $v; return true; } function get_transient( $k ) { return $GLOBALS['transient'] ?? false; } function delete_transient( $k ) { return true; }
$GLOBALS['cron'] = array(); function wp_next_scheduled( $h ) { return $GLOBALS['cron'][ $h ] ?? false; } function wp_schedule_single_event( $t, $h ) { $GLOBALS['cron'][ $h ] = $t; return true; } function add_query_arg( $a, $u = '', $x = null ) { if ( is_array( $a ) || null === $x ) { return $u; } $p = explode( '#', (string) $x, 2 ); return $p[0] . ( false === strpos( $p[0], '?' ) ? '?' : '&' ) . $a . '=' . $u . ( isset( $p[1] ) ? '#' . $p[1] : '' ); } function admin_url( $p = '' ) { return 'admin/' . $p; }
function wp_safe_redirect( $u ) { throw new TQ_Exit( 'redirect' ); } function wp_unslash( $v ) { return $v; } function sanitize_text_field( $v ) { return trim( (string) $v ); } function sanitize_key( $v ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $v ) ); }
function wp_get_environment_type() { return $GLOBALS['env']; } $GLOBALS['env'] = 'staging';
function esc_html__( $s ) { return $s; } function esc_html_e( $s ) { echo $s; } function esc_html( $s ) { return htmlspecialchars( (string) $s ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s ); } function esc_attr_e( $s ) { echo htmlspecialchars( $s ); } function esc_url( $s ) { return $s; } function wp_nonce_field( $a ) { echo '<input type="hidden" name="_wpnonce" value="n">'; } function selected( $a, $b = true ) { if ( (string) $a === (string) $b ) { echo ' selected'; } } function disabled( $d, $c = true ) { if ( (string) $d === (string) $c ) { echo ' disabled'; } } function submit_button( $t = '', $c = '', $n = '', $w = true, $o = array() ) { echo '<button>' . $t . '</button>'; } function size_format( $b ) { return $b . ' B'; } function esc_textarea( $s ) { return htmlspecialchars( $s ); } function admin_url_x() {} function number_format_i18n( $n ) { return (string) $n; } function get_admin_page_title() { return 'Private content'; } function mysql2date( $f, $d ) { return $d; } function get_option_x() {} $GLOBALS['umeta'] = array(); $GLOBALS['meta_reads'] = 0; function get_user_meta( $u, $k = '', $s = false ) { $GLOBALS['meta_reads']++; return $GLOBALS['umeta'][ (int) $u ][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['umeta'][ (int) $u ][ $k ] = $v; $GLOBALS['meta_writes'][] = array( (int) $u, $k ); return true; } function delete_user_meta( $u, $k ) { unset( $GLOBALS['umeta'][ (int) $u ][ $k ] ); return true; } function wp_generate_uuid4() { return sprintf( '%08x-0000-4000-8000-%012x', mt_rand(), mt_rand() ); } function wp_convert_hr_to_bytes( $v ) { return 0; }
function get_users( $args ) {
	global $wpdb;
	$ids = array_map( 'intval', (array) $args['include'] );
	if ( ! $ids ) { return array(); }
	$rows = $wpdb->get_results( 'SELECT ID, display_name FROM wp_users WHERE ID IN (' . implode( ',', $ids ) . ') ORDER BY ID' );
	return $rows;
}
function tutor() { return (object) array( 'nonce' => '_tutor_nonce', 'nonce_action' => 'tutor_nonce_action', 'enrollment_post_type' => 'tutor_enrolled', 'course_post_type' => 'courses', 'lesson_post_type' => 'lesson', 'quiz_post_type' => 'tutor_quiz', 'assignment_post_type' => 'tutor_assignments', 'topics_post_type' => 'topics' ); }
class TQ_Tutor_Utils {
	public function default_menus() { return $GLOBALS["tutor_menu"] ?? array(); }
	public function get_course_first_lesson( $c = 0 ) { $l = (int) ( $GLOBALS["first_lesson"][ (int) $c ] ?? 0 ); return $l ? "https://example.test/p/" . $l . "/" : ""; }
	function get_enrolled_courses_ids_by_user( $u ) { global $wpdb; return $wpdb->get_col( $wpdb->prepare( "SELECT post_parent FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_status = 'completed' AND post_author = %d ORDER BY ID DESC", $u ) ); }
	function tutor_dashboard_url( $sub = '' ) { return 'https://example.test/dashboard/' . ( '' !== $sub ? $sub . '/' : '' ); }
	function course_archive_page_url() { return 'https://example.test/courses/'; }
	function is_dashboard_page() { return $GLOBALS['is_dash'] ?? true; }
	function get_option( $k, $d = null ) { return $GLOBALS['tutor_opts'][ $k ] ?? $d; }
	function get_course_completed_percent( $c, $u ) { return $GLOBALS['course_pct'][ (int) $c ][ (int) $u ] ?? 0; }
	function is_completed_course( $c, $u ) { return ! empty( $GLOBALS['course_done'][ (int) $c ][ (int) $u ] ); }
	function get_course_id_by( $what, $id ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT t.post_parent FROM wp_posts l JOIN wp_posts t ON t.ID = l.post_parent WHERE l.ID = %d', $id ) ); }
	function tutor_dashboard_nav_ui_items() { return $GLOBALS['nav_ui'] ?? array(); }
	function instructor_menus() { return $GLOBALS['tutor_imenu'] ?? array(); }
	function get_tutor_dashboard_page_permalink( $k = '' ) { return 'https://example.test/dashboard/' . ( 'index' === $k || '' === $k ? '' : $k . '/' ); }
	function is_kids_mode() { return 'kids' === tq_tutor_prefs( get_current_user_id() )['learning_mood']; }
 function is_instructor_of_this_course( $u, $c ) { return isset( $GLOBALS['instructors'][ (int) $u ] ) && in_array( (int) $c, $GLOBALS['instructors'][ (int) $u ], true ); } }
function tutor_utils() { return new TQ_Tutor_Utils(); }
function get_role() { return new class { function add_cap() {} function has_cap() { return true; } }; }
class WP_Error { public $code; public $message; public $data; function __construct( $c, $m, $d ) { $this->code = $c; $this->message = $m; $this->data = $d; } }
class WP_HTTP_Response { public $data; public $status; public $headers = array(); function __construct( $d = null, $s = 200 ) { $this->data = $d; $this->status = $s; } function header( $k, $v ) { $this->headers[ $k ] = $v; } }
class WP_REST_Response extends WP_HTTP_Response {}
class WP_REST_Request implements ArrayAccess {
	public $p; public $b; public $q;
	function __construct( $p, $b = null, $q = array() ) { $this->p = $p; $this->b = $b; $this->q = $q; }
	function get_param( $k ) { return $this->q[ $k ] ?? ( $this->p[ $k ] ?? null ); }
	public $files = array();
	function get_json_params() { return $this->b; } public $raw = null; function get_body() { return null !== $this->raw ? $this->raw : ( null === $this->b ? '' : json_encode( $this->b ) ); } function get_route() { return ''; } function get_file_params() { return $this->files; }
	function offsetExists( $o ): bool { return isset( $this->p[ $o ] ); }
	#[\ReturnTypeWillChange] function offsetGet( $o ) { return $this->p[ $o ]; }
	function offsetSet( $o, $v ): void {} function offsetUnset( $o ): void {}
}

/** wpdb over mysqli, with the WordPress semantics the plugin uses. */
class TQ_Wpdb {
	public $prefix = 'wp_'; public $options = 'wp_options'; public $posts = 'wp_posts'; public $users = 'wp_users'; public $comments = 'wp_comments';
	public $insert_id = 0; public $rows_affected = 0; public $last_error = ''; public $log = array(); public $errors = array();
	private $suppress = false; private $db; private $last = array();
	function __construct() { mysqli_report( MYSQLI_REPORT_OFF ); $this->db = new mysqli( '127.0.0.1', 'root', '', '', 33950 ); $this->db->set_charset( 'utf8mb4' ); }
	function prepare( $q, ...$args ) {
		if ( 1 === count( $args ) && is_array( $args[0] ) ) { $args = $args[0]; }
		$i = 0; $db = $this->db;
		return preg_replace_callback( '/%(%|d|s|f)/', function ( $m ) use ( &$i, $args, $db ) {
			if ( '%' === $m[1] ) { return '%'; }
			$v = $args[ $i++ ];
			if ( 'd' === $m[1] ) { return (string) (int) $v; }
			if ( 'f' === $m[1] ) { return (string) (float) $v; }
			return "'" . $db->real_escape_string( (string) $v ) . "'";
		}, $q );
	}
	function query( $q ) {
		$this->log[] = $q;
		$r = $this->db->query( $q );
		if ( false === $r ) {
			$this->last_error = $this->db->error;
			$this->errors[] = $this->db->error;
			if ( ! $this->suppress ) { fwrite( STDERR, 'SQL ERROR: ' . $this->db->error . ' IN ' . substr( $q, 0, 300 ) . "\n" ); }
			return false;
		}
		if ( $r instanceof mysqli_result ) { $this->last = $r->fetch_all( MYSQLI_ASSOC ); return count( $this->last ); }
		$this->rows_affected = $this->db->affected_rows; $this->insert_id = $this->db->insert_id; $this->last = array();
		return $this->rows_affected;
	}
	function get_results( $q, $out = OBJECT ) { if ( false === $this->query( $q ) ) { return null; } return ARRAY_A === $out ? $this->last : array_map( function ( $r ) { return (object) $r; }, $this->last ); }
	function get_row( $q, $out = OBJECT ) { $rows = $this->get_results( $q, $out ); return $rows ? $rows[0] : null; }
	function get_var( $q ) { $rows = $this->get_results( $q, ARRAY_A ); return $rows ? reset( $rows[0] ) : null; }
	function get_col( $q ) { $rows = $this->get_results( $q, ARRAY_A ); return array_map( function ( $r ) { return reset( $r ); }, (array) $rows ); }
	function insert( $table, $data, $formats = array() ) {
		$cols = array(); $vals = array();
		foreach ( $data as $k => $v ) { $cols[] = $k; $vals[] = null === $v ? 'NULL' : "'" . $this->db->real_escape_string( (string) $v ) . "'"; }
		return $this->query( "INSERT INTO {$table} (" . implode( ',', $cols ) . ') VALUES (' . implode( ',', $vals ) . ')' );
	}
	function update( $table, $data, $where, $f = null, $wf = null ) {
		$set = array(); foreach ( $data as $k => $v ) { $set[] = $k . ' = ' . ( null === $v ? 'NULL' : "'" . $this->db->real_escape_string( (string) $v ) . "'" ); }
		$w = array(); foreach ( $where as $k => $v ) { $w[] = $k . " = '" . $this->db->real_escape_string( (string) $v ) . "'"; }
		return $this->query( "UPDATE {$table} SET " . implode( ', ', $set ) . ' WHERE ' . implode( ' AND ', $w ) );
	}
	function delete( $table, $where, $wf = null ) {
		$w = array(); foreach ( $where as $k => $v ) { $w[] = $k . " = '" . $this->db->real_escape_string( (string) $v ) . "'"; }
		return $this->query( "DELETE FROM {$table} WHERE " . implode( ' AND ', $w ) );
	}
	function suppress_errors( $b = true ) { $old = $this->suppress; $this->suppress = (bool) $b; return $old; }
	function esc_like( $t ) { return addcslashes( $t, '_%\\' ); }
	function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'; }
	function raw( $q ) { return $this->db->query( $q ); }
}
$wpdb = new TQ_Wpdb();

spl_autoload_register( function ( $c ) { $p = 'Tangnest\\ThinkingQuest\\'; if ( 0 === strpos( $c, $p ) ) { require TQ_PLUGIN_DIR . 'src/' . str_replace( '\\', '/', substr( $c, strlen( $p ) ) ) . '.php'; } } );
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Rest\ReviewController;
use Tangnest\ThinkingQuest\Rest\WorkController;
use Tangnest\ThinkingQuest\Rest\FileController;
use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\AccessPolicy;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Data\FileRepository;
use Tangnest\ThinkingQuest\Data\FileStore;
use Tangnest\ThinkingQuest\Data\Tables;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

$wpdb->raw( 'USE tq070' ); $GLOBALS['schema'] = 13;
function person( $id, $name ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_users (ID, display_name) VALUES (%d, %s)', $id, $name ) ); }
function enrol( $uid, $course, $status = 'completed' ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (post_author, post_type, post_parent, post_status) VALUES (%d, %s, %d, %s)', $uid, 'tutor_enrolled', $course, $status ) ); }

$adapter  = new TutorAdapter();
$audit    = new AuditLog();
$access   = new AccessService( $adapter, new AccessPolicy(), $audit );
$chapters = new ChapterRepository();
$content  = new ContentRepository();
$items    = new ItemRepository();
$reviews  = new ReviewRepository();
$work     = new WorkService( $content, $items, $access );
$chapter  = $chapters->find( 1 );

$pass = 0; $fail = 0;
function check( $name, $exp, $got ) { global $pass, $fail; if ( $exp === $got ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name expected " . json_encode( $exp ) . ' got ' . json_encode( $got ) . "\n"; } }
function out( $res ) { return $res instanceof WP_Error ? array( $res->data['status'], $res->code ) : array( $res->status, 'ok' ); }
function as_user( $uid ) { $GLOBALS['uid'] = $uid; }
function rc() { global $adapter, $chapters, $content, $items, $reviews, $access, $audit; return new ReviewController( $adapter, $chapters, $content, $items, $reviews, $access, $audit ); }
function wc() { global $chapters, $content, $items, $access, $work; return new WorkController( $chapters, $content, $items, $access, $work ); }
function call( $c, $perm, $cb, $params, $body = null, $query = array() ) { $req = new WP_REST_Request( $params, $body, $query ); $p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p; }
function overview() { return call( rc(), 'chapter_permission', 'get_overview', array( 'id' => 1 ) ); }
function cards( $key, $q = array() ) { return call( rc(), 'chapter_permission', 'get_item_cards', array( 'id' => 1, 'key' => $key ), null, $q ); }
function learner_view( $uid ) { return call( rc(), 'chapter_permission', 'get_learner', array( 'id' => 1, 'user_id' => $uid ) ); }
function review( $item_id, $body ) { return call( rc(), 'item_permission', 'post_review', array( 'id' => $item_id ), $body ); }
function get_work() { return call( wc(), 'chapter_permission', 'get_work', array( 'id' => 1 ) ); }
function item_of( $uid, $key ) { global $items; $all = $items->for_learner( 5, $uid, 1 ); return $all[ $key ] ?? null; }
function learner_open( $uid ) { as_user( $uid ); return get_work(); }
function valid_answer( $tag ) { return array( 'answers' => array( "Answer one $tag", "Answer two $tag" ), 'evidence' => "Evidence $tag", 'route' => array( array( 'type' => 'drive', 'dir' => 'forward', 'value' => 200 ) ) ); }
function submit_item( $uid, $key, $resp ) { as_user( $uid ); $i = item_of( $uid, $key ); tick( 60 ); return call( wc(), 'item_permission', 'post_submit', array( 'id' => $i['id'] ), array( 'response' => $resp, 'lock_version' => $i['lock_version'], 'request_id' => 'req-' . $uid . '-' . $key . '-' . $GLOBALS['clock'] ) ); }
function card_for( $list, $uid ) { foreach ( $list->data['cards'] as $c ) { if ( $c['user_id'] === $uid ) { return $c; } } return null; }
function audit_rows() { global $wpdb; return $wpdb->get_results( 'SELECT * FROM wp_tq_audit ORDER BY id', ARRAY_A ); }
$review_count = function () { global $wpdb; return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_reviews' ); };


/* ======================= 0.6.0 ======================= */

$v2id = (int) $chapter['published_version_id'];
function row( $uid, $key ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM wp_tq_items WHERE user_id = %d AND item_key = %s', $uid, $key ), ARRAY_A ); }
function pin_of( $uid, $key ) { $r = row( $uid, $key ); return $r ? (int) $r['content_version_id'] : -1; }
function put( $uid, $key, $resp ) { as_user( $uid ); $i = item_of( $uid, $key ); tick( 5 ); return call( wc(), 'item_permission', 'put_draft', array( 'id' => $i['id'] ), array( 'response' => $resp, 'lock_version' => $i['lock_version'] ) ); }
function withdraw( $uid, $key ) { as_user( $uid ); $i = item_of( $uid, $key ); return call( wc(), 'item_permission', 'post_withdraw', array( 'id' => $i['id'] ), array( 'submission_id' => $i['current_submission_id'], 'lock_version' => $i['lock_version'] ) ); }
function witem( $uid, $key ) { as_user( $uid ); foreach ( get_work()->data['items'] as $it ) { if ( $key === $it['key'] ) { return $it; } } return null; }
function tcard( $uid, $key ) { as_user( 30 ); return card_for( cards( $key, array( 'learner' => $uid ) ), $uid ); }
function teacher( $decision, $uid, $key, $comment = '' ) { $c = tcard( $uid, $key ); return review( $c['item_id'], array( 'decision' => $decision, 'comment' => $comment, 'lock_version' => $c['lock_version'], 'submission_id' => $c['submission_id'] ) ); }
function sub_version( $uid, $key ) { global $wpdb; $r = row( $uid, $key ); return (int) $wpdb->get_var( 'SELECT content_version_id FROM wp_tq_submissions WHERE id = ' . (int) $r['current_submission_id'] ); }
function fields( $res ) { return $res instanceof WP_Error && isset( $res->data['fields'] ) ? $res->data['fields'] : array(); }
function fc6() { global $chapters, $items, $access, $audit, $work; return new FileController( $chapters, $items, $access, new FileRepository(), new FileStore(), $audit, $work ); }
function upload( $uid, $key, $name, $bytes ) {
	as_user( $uid ); $i = item_of( $uid, $key );
	$tmp = __DIR__ . '/tmp-' . mt_rand() . '.bin'; file_put_contents( $tmp, $bytes );
	$req = new WP_REST_Request( array( 'id' => $i['id'] ), null, array( 'lock_version' => $i['lock_version'] ) );
	$req->files = array( 'file' => array( 'name' => $name, 'tmp_name' => $tmp, 'size' => strlen( $bytes ), 'error' => 0 ) );
	$c = fc6(); $p = $c->item_permission( $req ); $r = true === $p ? $c->upload( $req ) : $p;
	if ( is_file( $tmp ) ) { unlink( $tmp ); }
	return $r;
}
function total( $sql ) { global $wpdb; return (int) $wpdb->get_var( $sql ); }
$png  = "\x89PNG\r\n\x1A\n" . str_repeat( "\0", 40 );
$webp = 'RIFF' . pack( 'V', 40 ) . 'WEBPVP8 ' . str_repeat( "\0", 32 );

$full1 = array( 'format' => 3, 'pred' => 'ahead200', 'reason' => 'Synthetic reason one.', 'ran' => true, 'where' => 'start', 'face' => 'n', 'match' => 'yes', 'explain' => 'Synthetic explanation one.', 'blocks' => array( array( 'op' => 'drive_reverse', 'v' => 750 ) ) );
$full2 = array( 'format' => 3, 'p' => array( 'e', 's', 'w' ), 'why' => array( 'Synthetic why 1.', 'Synthetic why 2.', 'Synthetic why 3.' ), 't' => array( 'e', 's', 'w' ), 'match' => 'all', 'explain' => 'Synthetic explanation two.', 'pick' => 'left90' );
$full3 = array( 'format' => 3, 'point' => '1,2', 'pred' => 'e', 'reason' => 'Synthetic reason three.', 'ran' => true, 'where' => 'e200n400', 'face' => 'e', 'match' => 'partly', 'explain' => 'Synthetic explanation three.', 'blocks' => array( array( 'op' => 'turn_right', 'v' => 90 ), array( 'op' => 'drive_forward', 'v' => 400 ) ) );
$v2empty = array( 'answers' => array( '', '' ), 'evidence' => '', 'route' => array() );




/* ======================= 0.8.0 ======================= */
// Runs after the 0.6.0 and 0.7.0 phases (schema 12 database). Synthetic people, courses and text only.
// The made-up second chapter (2 activities) lives only in this throwaway database, never in content/.
use Tangnest\ThinkingQuest\Install\Migrations\Migration013Places;
use Tangnest\ThinkingQuest\Data\PlaceRepository;
use Tangnest\ThinkingQuest\Frontend\Home\HomeService;
use Tangnest\ThinkingQuest\Frontend\Home\QuestHomeProvider;
use Tangnest\ThinkingQuest\Frontend\Home\CourseHomeProvider;
use Tangnest\ThinkingQuest\Integration\TutorDashboard;
use Tangnest\ThinkingQuest\Rest\HomeController;
use Tangnest\ThinkingQuest\Settings;

if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $s ) { return htmlspecialchars( (string) $s ); } }
if ( ! function_exists( 'has_action' ) ) { function has_action( $h ) { return 'wp_ajax_tutor_switch_profile' === $h; } }
if ( ! function_exists( 'wp_set_current_user' ) ) { function wp_set_current_user( $u ) { $GLOBALS['uid'] = (int) $u; } }
if ( ! function_exists( 'wp_doing_ajax' ) ) { function wp_doing_ajax() { return ! empty( $GLOBALS['ajax'] ); } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return false; } }
if ( ! function_exists( 'rest_url' ) ) { function rest_url( $p = '' ) { return 'https://example.test/wp-json/' . $p; } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return $u; } }
if ( ! function_exists( 'wp_create_nonce' ) ) { function wp_create_nonce( $a ) { return 'nonce'; } }
if ( ! function_exists( 'nocache_headers' ) ) { function nocache_headers() { $GLOBALS['nocache'] = true; } }
if ( ! function_exists( 'wp_style_is' ) ) { function wp_style_is( $h, $l ) { return in_array( 'css:' . $h, $GLOBALS['enq'] ?? array(), true ); } }
if ( ! function_exists( 'wp_enqueue_style' ) ) { function wp_enqueue_style( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'css:' . $h; } }
if ( ! function_exists( 'wp_enqueue_script' ) ) { function wp_enqueue_script( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'js:' . $h; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return trim( strip_tags( (string) $t ) ); } }
if ( ! function_exists( 'get_tutor_option' ) ) { function get_tutor_option( $k, $d = null ) { return $GLOBALS['tutor_opts'][ $k ] ?? $d; } }
if ( ! function_exists( 'wp_attachment_is_image' ) ) { function wp_attachment_is_image( $id ) { return in_array( (int) $id, array( 900 ), true ); } }
if ( ! function_exists( 'tutor_load_template' ) ) { function tutor_load_template( $n, $v = array() ) { echo '<!--tutor:' . $n . '-->'; } }
if ( ! function_exists( 'sanitize_html_class' ) ) { function sanitize_html_class( $c ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c ); } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://example.test' . $p; } }
if ( ! function_exists( 'wp_logout_url' ) ) { function wp_logout_url( $r = '' ) { return 'https://example.test/wp-login.php?action=logout&amp;redirect_to=' . rawurlencode( $r ) . '&amp;_wpnonce=abc123'; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $h, $v ) { return $v; } }
if ( ! defined( 'TQ_PLUGIN_URL' ) ) { define( 'TQ_PLUGIN_URL', 'https://example.test/wp-content/plugins/tq/' ); }
if ( ! defined( 'TQ_VERSION' ) ) { define( 'TQ_VERSION', '0.8.0-test' ); }
$GLOBALS['ptype_cache'] = array();
function get_post_type( $id ) { global $wpdb; $id = is_object( $id ) ? (int) $id->ID : (int) $id; if ( ! array_key_exists( $id, $GLOBALS['ptype_cache'] ) ) { $GLOBALS['ptype_cache'][ $id ] = $wpdb->get_var( 'SELECT post_type FROM wp_posts WHERE ID = ' . $id ); } return $GLOBALS['ptype_cache'][ $id ] ?: false; }
function get_permalink( $p ) { $id = is_object( $p ) ? (int) $p->ID : (int) $p; return 'https://example.test/p/' . $id . '/'; }
function get_the_title( $p ) { global $wpdb; return is_object( $p ) ? $p->post_title : (string) $wpdb->get_var( 'SELECT post_title FROM wp_posts WHERE ID = ' . (int) $p ); }
function get_posts( $a ) {
	global $wpdb;
	$w = array( "post_type = '" . $a['post_type'] . "'" );
	if ( ! empty( $a['post_status'] ) ) { $w[] = "post_status = '" . $a['post_status'] . "'"; }
	$order = 'ID';
	if ( isset( $a['post__in'] ) ) { $ids = implode( ',', array_map( 'intval', $a['post__in'] ) ) ?: '0'; $w[] = "ID IN ($ids)"; if ( 'post__in' === ( $a['orderby'] ?? '' ) ) { $order = "FIELD(ID, $ids)"; } }
	if ( 'title' === ( $a['orderby'] ?? '' ) ) { $order = 'post_title'; }
	$rows = $wpdb->get_results( 'SELECT ID, post_title, post_type FROM wp_posts WHERE ' . implode( ' AND ', $w ) . " ORDER BY $order LIMIT " . (int) ( $a['numberposts'] ?? 5 ) );
	foreach ( $rows as $r ) { $r->ID = (int) $r->ID; $GLOBALS['ptype_cache'][ $r->ID ] = $r->post_type; }
	return $rows;
}
/* Tutor 4.2.5 UserPreference, reduced to what 0.8.0 touches (defaults filter, stored meta, save, reset). */
function tq_tutor_prefs( $uid ) {
	$defaults = array( 'theme' => 'light', 'font_scale' => 100, 'learning_mood' => $GLOBALS['tutor_opts']['learning_mode'] ?? 'modern' );
	if ( isset( $GLOBALS['tqdash'] ) ) { $defaults = $GLOBALS['tqdash']->preference_defaults( $defaults ); }
	$stored = get_user_meta( $uid, 'tutor_user_preferences', true );
	return array_merge( $defaults, is_array( $stored ) ? $stored : array() );
}
function tq_tutor_save( $uid, $post ) {
	as_user( $uid ); $_POST = $post; $_REQUEST = array( 'action' => 'tutor_save_user_preferences' ) + $post; $GLOBALS['ajax'] = true;
	$stored = get_user_meta( $uid, 'tutor_user_preferences', true ); $stored = is_array( $stored ) ? $stored : array();
	$set = array();
	if ( isset( $post['theme'] ) ) { $set['theme'] = $post['theme']; }
	if ( isset( $post['font_scale'] ) ) { $set['font_scale'] = (int) $post['font_scale']; }
	if ( isset( $post['learning_mood'] ) ) {
		$m = in_array( $post['learning_mood'], array( 'modern', 'kids' ), true ) ? $post['learning_mood'] : 'modern';
		$def = $GLOBALS['tutor_opts']['learning_mode'] ?? 'modern';
		if ( array_key_exists( 'learning_mood', $stored ) || $m !== $def ) { $set['learning_mood'] = $m; }
	}
	if ( $set ) {
		$combined = array_merge( $stored, $set );
		$prefs = $GLOBALS['tqdash']->preference_data( $combined, $uid );
		update_user_meta( $uid, 'tutor_user_preferences', $prefs );
	}
	$_POST = array(); $_REQUEST = array(); $GLOBALS['ajax'] = false;
}
function tq_mood( $uid ) { $s = get_user_meta( $uid, 'tutor_user_preferences', true ); return is_array( $s ) && array_key_exists( 'learning_mood', $s ) ? $s['learning_mood'] : '(none)'; }

$places = new PlaceRepository();
function pc8() { global $chapters, $progress, $access, $work, $places; return new PositionController( $chapters, $progress, $access, $work, $places ); }
function pput8( $uid, $body, $chapter_id = 1 ) { as_user( $uid ); $req = new WP_REST_Request( array( 'id' => $chapter_id ), $body ); $c = pc8(); $p = $c->permission( $req ); return true === $p ? $c->put_position( $req ) : $p; }
function place_rows( $uid = null ) { global $wpdb; return $wpdb->get_results( 'SELECT course_id, user_id, chapter_id, item_key, step, prediction, trial, field FROM wp_tq_places' . ( $uid ? ' WHERE user_id = ' . (int) $uid : '' ) . ' ORDER BY user_id, chapter_id, item_key', ARRAY_A ); }
function new_home() {
	global $adapter, $chapters, $progress, $items, $content, $places, $access;
	$h = new HomeService( $adapter, $chapters );
	$h->add_provider( new QuestHomeProvider( $adapter, $chapters, $progress, $items, $content, $places, $access ) );
	$h->add_provider( new CourseHomeProvider( $adapter ) );
	if ( '' !== (string) getenv( 'TQ_LIVE' ) ) {
		$lv = new Tangnest\ThinkingQuest\Domain\LiveService( $adapter, $chapters, new Tangnest\ThinkingQuest\Data\SessionRepository(), new Tangnest\ThinkingQuest\Domain\NotificationService( new Tangnest\ThinkingQuest\Data\NotificationRepository() ), new Tangnest\ThinkingQuest\Integration\MeetMirror( $adapter ), $access );
		$lv->set_now( time() );
		$h->set_live( $lv );
	}
	return $h;
}
function dash_for( $uid ) { as_user( $uid ); $h = new_home(); $d = new TutorDashboard( $GLOBALS['adapter'], $h ); $GLOBALS['tqdash'] = $d; $GLOBALS['tqhome'] = $h; return $d; }
function home_html( $uid, $course = 0, $chapter = 0 ) { $d = dash_for( $uid ); return $d->markup( $course, $chapter ); }
function has( $html, $needle ) { return false !== strpos( $html, $needle ); }
function hc_post( $uid, $course, $chapter = 0 ) { $d = dash_for( $uid ); $c = new HomeController( $GLOBALS['adapter'], $GLOBALS['tqhome'] ); $req = new WP_REST_Request( array( 'course' => $course, 'chapter' => $chapter ) ); $p = $c->permission( $req ); return true === $p ? $c->post_panel( $req ) : $p; }
function selected_course( $html ) { return preg_match( '/<option value="(\d+)"[^>]*selected/', $html, $m ) ? (int) $m[1] : 0; }


$uid = (int) $argv[2]; $course = (int) ( $argv[3] ?? 0 ); $theme = getenv( 'TQ_THEME' ) ?: 'light'; $contrast = getenv( 'TQ_CONTRAST' ); $scale = (int) ( getenv( 'TQ_SCALE' ) ?: 100 );
$page = (string) getenv( 'TQ_PAGE' ); $plain = (bool) getenv( 'TQ_PLAIN' ); if ( getenv( 'TQ_ESCAPE' ) ) { $_GET['tq_tutor_home'] = '1'; }
if ( getenv( 'TQ_DEMO' ) ) { $_GET['tq_demo'] = '1'; } /* 0.9.3 */
if ( ! class_exists( 'WP_Query' ) ) { class WP_Query { public $args; public $found_posts = 0; public function __construct( $a = array() ) { $this->args = $a; $this->found_posts = count( $a['post__in'] ?? array() ); } } }
if ( ! function_exists( 'has_post_thumbnail' ) ) { function has_post_thumbnail( $p ) { return in_array( (int) $p, array_map( 'intval', explode( ',', (string) getenv( 'TQ_THUMBS' ) ) ), true ); } }
if ( ! function_exists( 'get_the_post_thumbnail_url' ) ) { function get_the_post_thumbnail_url( $p, $s = '' ) { return 'data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450"><rect width="800" height="450" fill="#7fb7a8"/><circle cx="600" cy="140" r="70" fill="#f4d35e"/><path d="M0 450 L260 210 L470 450Z" fill="#2f6f5e"/><path d="M300 450 L560 250 L800 450Z" fill="#3f8f78"/></svg>' ); } }
$progress = new Tangnest\ThinkingQuest\Data\ProgressRepository();
/* 0.10.0: live classes (TQ_LIVE=open|later), synthetic rows in the scratch database. */
if ( ! function_exists( 'wp_timezone_string' ) ) { function wp_timezone_string() { return 'Africa/Kigali'; } }
if ( ! function_exists( 'wp_date' ) ) { function wp_date( $f, $ts, $tz = null ) { $d = new DateTime( '@' . (int) $ts ); $d->setTimezone( $tz ? $tz : new DateTimeZone( 'Africa/Kigali' ) ); return $d->format( $f ); } }
if ( ! function_exists( 'wp_script_is' ) ) { function wp_script_is( $h, $l = 'enqueued' ) { return in_array( 'js:' . $h, (array) ( $GLOBALS['enq'] ?? array() ), true ); } }
if ( ! function_exists( 'wp_localize_script' ) ) { function wp_localize_script( $h, $n, $v ) { $GLOBALS['l10n'][ $n ] = $v; return true; } }
if ( ! function_exists( 'wp_clear_scheduled_hook' ) ) { function wp_clear_scheduled_hook( $h, $a = array() ) { return 0; } }
if ( ! function_exists( 'rest_url' ) ) { function rest_url( $p = '' ) { return 'https://example.test/wp-json/' . $p; } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return $u; } }
if ( ! function_exists( 'wp_create_nonce' ) ) { function wp_create_nonce( $a = '' ) { return 'abc123def0'; } }
$LIVE100 = (string) getenv( 'TQ_LIVE' );
if ( '' !== $LIVE100 ) {
	$GLOBALS['schema'] = 15;
	$lc100 = 0; foreach ( $chapters->all() as $c100 ) { if ( 77 === (int) $c100['tutor_lesson_id'] ) { $lc100 = (int) $c100['tutor_course_id']; } }
	$wpdb->query( "UPDATE wp_tq_sessions SET status = 'cancelled' WHERE course_id = " . $lc100 );
	$st100 = time() + ( 'later' === $LIVE100 ? 3 * 3600 : 300 );
	$rq100 = 'browser-' . mt_rand( 100000, 999999 );
	$wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_sessions (course_id, chapter_id, title, starts_at, minutes, meet_url, note, status, created_by, request_id, created_at, updated_at) VALUES (%d, NULL, %s, %s, 45, %s, '', 'planned', 30, %s, %s, %s)", $lc100, 'Live class: I Can Control a Robot', gmdate( 'Y-m-d H:i:s', $st100 ), 'https://meet.google.com/abc-defg-hij', $rq100, gmdate( 'Y-m-d H:i:s' ), gmdate( 'Y-m-d H:i:s' ) ) );
	$wpdb->query( 'DELETE FROM wp_tq_notifications WHERE user_id = ' . (int) $argv[2] );
	for ( $i100 = 0; $i100 < 3; $i100++ ) { $wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_notifications (user_id, type, title, body, url, ref_type, ref_id, read_at, created_at) VALUES (%d, 'session_planned', 'New live class', 'Live class: synthetic', '', 'session', %d, NULL, %s)", (int) $argv[2], 900 + $i100, gmdate( 'Y-m-d H:i:s' ) ) ); }
}

/* 0.12.0: thinking badges (TQ_BADGES=new|seen|none), synthetic award rows in the scratch database (schema 17, left by flow0120). */
$BADGES120 = (string) getenv( 'TQ_BADGES' );
if ( '' !== $BADGES120 ) {
	$GLOBALS['schema'] = 17;
	$ch120 = null; foreach ( $chapters->all() as $c120 ) { if ( 77 === (int) $c120['tutor_lesson_id'] ) { $ch120 = $c120; } }
	$wpdb->query( 'DELETE FROM wp_tq_awards WHERE learner_id = ' . (int) $argv[2] );
	if ( 'none' !== $BADGES120 ) {
		foreach ( array( 'planner' => 2, 'detective' => 1 ) as $b120 => $d120 ) {
			$seen120 = ( 'seen' === $BADGES120 || 'planner' === $b120 ) ? "'" . gmdate( 'Y-m-d H:i:s', time() - 3600 ) . "'" : 'NULL';
			$wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_awards (learner_id, course_id, chapter_id, badge, independence, evidence_type, evidence_id, evidence_step, explanation, awarded_by, awarded_at, request_id, seen_at) VALUES (%d, %d, %d, %s, 'independent', 'project_stage', 0, 'stage-1', %s, 30, %s, %s, $seen120)", (int) $argv[2], (int) $ch120['tutor_course_id'], (int) $ch120['id'], $b120, 'Synthetic explanation for the browser check, long enough.', gmdate( 'Y-m-d H:i:s', time() - $d120 * 86400 ), 'b-browser-' . $b120 . '-' . mt_rand( 100000, 999999 ) ) );
		}
	}
	$bs120 = new Tangnest\ThinkingQuest\Domain\BadgeService( $adapter, $chapters, $content, $items, new Tangnest\ThinkingQuest\Data\ReviewRepository(), new Tangnest\ThinkingQuest\Data\AwardRepository(), new Tangnest\ThinkingQuest\Domain\NotificationService( new Tangnest\ThinkingQuest\Data\NotificationRepository() ), $access );
	Tangnest\ThinkingQuest\Domain\BadgeState::init( $bs120 );
}

/* 0.13.0: the examination (TQ_EXAM=1): schema 18 and the real ExamService over the rows flow0130 left (learners 110 and 111). */
if ( getenv( 'TQ_EXAM' ) ) {
	$GLOBALS['schema'] = 18;
	$es130 = new Tangnest\ThinkingQuest\Domain\ExamService( $adapter, $chapters, $items, new Tangnest\ThinkingQuest\Data\ReviewRepository(), new Tangnest\ThinkingQuest\Data\ExamRepository(), new Tangnest\ThinkingQuest\Data\PrivateContentRepository(), new Tangnest\ThinkingQuest\Domain\NotificationService( new Tangnest\ThinkingQuest\Data\NotificationRepository() ), $access );
	Tangnest\ThinkingQuest\Domain\ExamState::init( $es130 );
}

Settings::set_home_dashboard( ! getenv( 'TQ_OFF' ) ); Settings::set_home_courses( array_merge( array( 7, 11, 12 ), range( 20, 29 ) ) );
$GLOBALS['tutor_opts'] = array( 'learning_mode' => 'modern', 'enable_profile_completion' => 1 );
if ( getenv( 'TQ_LOGO' ) ) { $GLOBALS['tutor_opts']['brand_logo_dark'] = 900; }
$GLOBALS['umeta'][ $uid ]['first_name'] = getenv( 'TQ_NAME' ) ?: 'Alex';
if ( getenv( 'TQ_MOOD' ) ) { $GLOBALS['umeta'][ $uid ]['tutor_user_preferences'] = array( 'learning_mood' => getenv( 'TQ_MOOD' ) ); }
if ( getenv( 'TQ_LAST' ) ) { $GLOBALS['umeta'][ $uid ]['tq_home_course'] = (int) getenv( 'TQ_LAST' ); }
foreach ( (array) json_decode( (string) getenv( 'TQ_PCT' ), true ) as $k => $v ) { list( $c, $u ) = explode( ':', $k ); $GLOBALS['course_pct'][ (int) $c ][ (int) $u ] = (int) $v; }
global $wp_query; $wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => ( 'my-courses' === $page && ! getenv( 'TQ_STAFF' ) ? 'courses' : $page ) ) );
$GLOBALS['umeta'][ $uid ]['last_name'] = getenv( 'TQ_LNAME' ) ?: '';
$d = dash_for( $uid );
if ( getenv( 'TQ_STAFF' ) ) {
	$GLOBALS['schema'] = 14;
	$GLOBALS['student_view'] = false;
	$imenu = array(
		'index' => array( 'title' => 'Home', 'icon' => 'home', 'active_icon' => 'home-fill' ),
		'my-courses' => array( 'title' => 'Courses', 'icon' => 'courses', 'active_icon' => 'courses-fill' ),
		'create-course' => array( 'title' => 'Create Course', 'show_ui' => false ),
		'create-bundle' => array( 'title' => 'Create Bundle', 'show_ui' => false ),
		'announcements' => array( 'title' => 'Announcements', 'icon' => 'announcement', 'active_icon' => 'announcement-fill' ),
		'quiz-attempts' => array( 'title' => 'Quiz Attempts', 'icon' => 'quiz-2', 'active_icon' => 'quiz-2-fill' ),
		'discussions' => array( 'title' => 'Discussions', 'icon' => 'qa', 'active_icon' => 'qa-fill' ),
	);
	if ( 'live' === getenv( 'TQ_PRO' ) ) {
		$imenu['zoom'] = array( 'title' => 'Zoom', 'icon' => 'zoom', 'active_icon' => 'zoom' );
		$imenu['assignments'] = array( 'title' => 'Assignments', 'icon' => 'assignment', 'active_icon' => 'assignment' );
		$imenu['certificate'] = array( 'title' => 'Certificate', 'icon' => 'certificate', 'active_icon' => 'certificate' );
		$imenu['analytics'] = array( 'title' => 'Analytics', 'icon' => 'analytics', 'active_icon' => 'analytics' );
		$imenu['mystery-addon'] = array( 'title' => 'Mystery add-on', 'icon' => 'x', 'active_icon' => 'x' );
		$imenu['withdraw'] = array( 'title' => 'Withdrawals', 'icon' => 'x' );
	}
	$GLOBALS['tutor_imenu'] = $imenu;
	$GLOBALS['nav_ui'] = $imenu;
	$rf = function ( $cls ) { return ( new ReflectionClass( $cls ) )->newInstanceWithoutConstructor(); };
	$set = function ( $o, $k, $v ) { $p = new ReflectionProperty( $o, $k ); $p->setAccessible( true ); $p->setValue( $o, $v ); };
	$tn = $rf( Tangnest\ThinkingQuest\Integration\TeacherNav::class );
	$instr = (bool) getenv( 'TQ_INSTR' ); // 0.9.3: an approved instructor without a mapped course.
	$found = null;
	foreach ( $GLOBALS['chapters']->all() as $ch93 ) { if ( 77 === (int) $ch93['tutor_lesson_id'] ) { $found = $ch93; } }
	$set( $tn, 'urls', array( $uid => $instr ? '' : 'https://example.test/p/77/?tq_view=teacher#tq-teacher' ) );
	$set( $tn, 'found', array( $uid => ( $instr || ! ( getenv( 'TQ_DEMO' ) || getenv( 'TQ_SV' ) ) ) ? null : $found ) ); // 0.9.1 pages: as before.
	if ( property_exists( $tn, 'lessons' ) ) { $set( $tn, 'lessons', array( $uid => $instr ? '' : 'https://example.test/p/77/' ) ); }
	foreach ( array( 'adapter' => $GLOBALS['adapter'], 'chapters' => $GLOBALS['chapters'], 'access' => $GLOBALS['access'] ) as $k93 => $v93 ) { if ( property_exists( $tn, $k93 ) ) { $set( $tn, $k93, $v93 ); } }
	if ( getenv( 'TQ_SV' ) ) { $GLOBALS['student_view'] = true; } // Tutor's learner view.
	$GLOBALS['tutor_menu'] = array(
		'index' => array( 'title' => 'Home', 'icon' => 'home', 'active_icon' => 'home-fill' ),
		'courses' => array( 'title' => 'Courses', 'icon' => 'courses', 'active_icon' => 'courses-fill' ),
		'notes' => array( 'title' => 'Notes', 'icon' => 'note', 'active_icon' => 'note' ),
		'discussions' => array( 'title' => 'Discussions', 'icon' => 'qa', 'active_icon' => 'qa-fill' ),
		'calendar' => array( 'title' => 'Calendar', 'icon' => 'calendar', 'active_icon' => 'calendar' ),
	);
	$sl = $rf( Tangnest\ThinkingQuest\Integration\StaffLanding::class );
	$set( $sl, 'adapter', $GLOBALS['adapter'] );
	$set( $sl, 'nav', $tn );
	$set( $sl, 'staff', ( getenv( 'TQ_DEMO' ) || getenv( 'TQ_SV' ) ) ? false : true );
	if ( property_exists( $sl, 'kind' ) ) { $set( $sl, 'kind', $instr ? 'instructor' : 'reviewer' ); $set( $sl, 'demo', (bool) ( getenv( 'TQ_DEMO' ) || getenv( 'TQ_SV' ) ) ); }
	$d = new TutorDashboard( $GLOBALS['adapter'], $GLOBALS['tqhome'], $sl );
	$GLOBALS['tqdash'] = $d;
}
$kids = tutor_utils()->is_kids_mode() || ( method_exists( $d, 'language_attributes' ) && false !== strpos( (string) $d->language_attributes( '' ), 'data-tutor-ui="kids"' ) );
$GLOBALS['enq'] = array();
$classes = $plain ? array() : $d->body_class( array() );
if ( ! $plain ) { $d->enqueue(); }
$css_on = in_array( 'css:tq-dashboard', $GLOBALS['enq'], true );
$home = in_array( 'tq-dash-home', $classes, true ) || ( $plain && '' === $page && $GLOBALS['tqhome']->shows_home() );
$nav_in = array(
	'index' => array( 'title' => 'Home', 'icon' => 'home', 'active_icon' => 'home-fill' ),
	'courses' => array( 'title' => 'Courses', 'icon' => 'courses', 'active_icon' => 'courses-fill' ),
	'discussions' => array( 'title' => 'Discussions', 'icon' => 'qa', 'active_icon' => 'qa-fill' ),
	'calendar' => array( 'title' => 'Calendar', 'icon' => 'calendar', 'active_icon' => 'calendar' ),
);
if ( 'live' === getenv( 'TQ_PRO' ) ) { $nav_in['zoom'] = array( 'title' => 'Zoom', 'icon' => 'zoom', 'active_icon' => 'zoom' ); $nav_in['assignments'] = array( 'title' => 'Assignments', 'icon' => 'assignment', 'active_icon' => 'assignment' ); $nav_in['reviews'] = array( 'title' => 'Reviews', 'icon' => 'ratings' ); }
if ( 'free' === getenv( 'TQ_PRO' ) ) { unset( $nav_in['calendar'] ); }
$nav = $d->nav( $nav_in );
$GLOBALS['nav_ui'] = $nav;
$panels = array();
$body_html = '';
$tp93 = '';
if ( getenv( 'TQ_STAFF' ) && '' === $page && ! $plain ) {
	$tp93 = str_replace( '\\', '/', (string) $d->template_path( $TR93 = '/tutor/' . ( getenv( 'TQ_SV' ) ? 'student' : 'dashboard' ) . '.php', getenv( 'TQ_SV' ) ? 'dashboard/student/dashboard' : 'dashboard/dashboard' ) );
}
$courses93 = ( 'courses' === $page || ( 'my-courses' === $page && ! getenv( 'TQ_STAFF' ) ) ) && ! $plain && ( $GLOBALS['tqhome']->shows_home() || getenv( 'TQ_DEMO' ) || getenv( 'TQ_SV' ) || getenv( 'TQ_COURSES' ) );
if ( false !== strpos( $tp93, 'notice.php' ) ) {
	ob_start(); $d->render_notice(); $body_html = ob_get_clean();
} elseif ( false !== strpos( $tp93, 'student/dashboard.php' ) ) {
	ob_start(); $d->render(); $body_html = ob_get_clean();
} elseif ( $courses93 ) {
	// Tutor 4.2.5 dashboard/courses.php, reduced: the tab nav, then one card per course.
	$tabs93 = array( 'courses' => 'Enrolled Courses', 'courses/active-courses' => 'Active Courses', 'courses/completed-courses' => 'Completed Courses', 'courses/wishlist' => 'Wishlist', 'courses/my-quiz-attempts' => 'Quiz Attempts' );
	$tabs93 = method_exists( $d, 'course_tabs' ) ? $d->course_tabs( $tabs93 ) : $tabs93;
	$ids93  = array_keys( $GLOBALS['tqhome']->enrolled_courses() );
	$q93    = method_exists( $d, 'courses_list' ) ? $d->courses_list( null, 'courses' ) : null;
	if ( is_object( $q93 ) && isset( $q93->args['post__in'] ) ) { $ids93 = $q93->args['post__in']; }
	$nav93 = '';
	foreach ( $tabs93 as $k93 => $l93 ) { $nav93 .= '<a href="#' . htmlspecialchars( $k93 ) . '" class="tutor-nav-link' . ( 'courses' === $k93 ? ' is-active' : '' ) . '"' . ( 'courses' === $k93 ? ' aria-current="page"' : '' ) . '>' . htmlspecialchars( $l93 ) . ' <span class="tutor-nav-count">' . ( 'courses' === $k93 ? count( $ids93 ) : 0 ) . '</span></a>'; }
	$cards93 = '';
	foreach ( $ids93 as $cid ) {
		$tpl = method_exists( $d, 'course_card_template' ) ? (string) $d->course_card_template( '/tutor/course-card.php', $cid ) : '/tutor/course-card.php';
		if ( 0 === strpos( str_replace( '\\', '/', $tpl ), str_replace( '\\', '/', TQ_PLUGIN_DIR ) ) ) {
			if ( false === strpos( (string) file_get_contents( $tpl ), "do_action( 'tangnest_quest_course_card'" ) ) { fwrite( STDERR, "card template has no action\n" ); }
			$cards93 .= $d->course_card( (int) $cid );
		} else {
			$pct = (int) ( $GLOBALS['course_pct'][ (int) $cid ][ $uid ] ?? 0 );
			$cards93 .= '<div class="tutor-progress-card" role="link" tabindex="0"><div class="tutor-progress-card-inner"><div class="tutor-progress-card-thumbnail"><div class="tutor-ratio tutor-ratio-16x9" style="width:150px;height:84px;background:#e4e8f0;border-radius:12px"></div></div><div class="tutor-progress-card-content"><div class="tutor-progress-card-header"><span class="tutor-fs-7 tutor-color-muted">Category</span><h3 class="tutor-course-name tutor-fs-6">' . htmlspecialchars( get_the_title( (int) $cid ) ) . '</h3></div><div class="tutor-progress-card-progress"><div class="tutor-progress-bar" style="height:6px;background:#e4e8f0;border-radius:4px"><div class="tutor-progress-value" style="width:' . $pct . '%;height:6px;background:#3e64de;border-radius:4px"></div></div><span class="tutor-fs-7">' . $pct . '% Complete</span></div></div></div></div>';
		}
	}
	$body_html = '<div class="tutor-dashboard-courses-wrapper"><div class="tutor-hidden tutor-sm-flex tutor-items-center tutor-justify-between tutor-mb-5"><h4 class="tutor-h4 tutor-my-none">Courses</h4></div><div class="tutor-dashboard-courses-card"><div class="tutor-dashboard-courses-tab"><nav class="tutor-nav tutor-nav-small">' . $nav93 . '</nav></div>'
		. '<div class="tutor-dashboard-courses-list tutor-flex tutor-flex-column tutor-gap-4 tutor-p-6 tutor-sm-p-none tutor-sm-mt-4">' . $cards93 . '</div></div></div>';
} elseif ( $home && $GLOBALS['tqhome']->shows_home() ) {
	ob_start(); $_GET = $course ? array( 'tq_course' => $course ) : array(); $d->render(); $body_html = ob_get_clean(); $_GET = array();
	foreach ( array_keys( $GLOBALS['tqhome']->enrolled_courses() ) as $c ) { $r = hc_post( $uid, $c ); $panels[ $c . ':0' ] = $r->data['html']; }
	if ( $plain ) { $body_html = str_replace( '<!--tutor:dashboard.components.profile-completion-->', '', $body_html ); $body_html = '<!--tutor:dashboard.components.profile-completion-->' . $body_html; }
} else {
	$titles = array( 'quiz-attempts' => 'Quiz Attempts', 'announcements' => 'Announcements', 'assignments' => 'Assignments', 'mystery-addon' => 'Mystery add-on', 'account' => 'Account', '' => 'Dashboard', 'my-courses' => 'Courses', 'courses' => 'Courses', 'discussions' => 'Discussions', 'calendar' => 'Calendar', 'settings' => 'Settings' );
	$t = $titles[ $page ] ?? 'Dashboard';
	$body_html = '<div class="tq-mock-content"><div class="tutor-flex tutor-items-center tutor-justify-between tutor-mb-6"><h2 class="tutor-h4 tutor-text-primary">' . $t . '</h2><a class="tutor-btn tutor-btn-primary tutor-btn-small" href="#">Action</a></div>'
		. '<div class="tutor-surface-l1 tutor-border tutor-rounded-2xl tutor-p-6 tutor-mb-6"><p class="tutor-p1 tutor-text-secondary">A synthetic ' . $t . ' page body with Tutor classes only.</p><ul class="tutor-list"><li>First row</li><li>Second row with a <a href="#">link</a></li></ul></div>'
		. '<table class="tutor-table"><thead><tr><th>Name</th><th>Date</th><th>Status</th></tr></thead><tbody><tr><td>Sample item one</td><td>1 Jan</td><td><span class="tutor-badge">Open</span></td></tr><tr><td>Sample item two</td><td>2 Jan</td><td><span class="tutor-badge">Done</span></td></tr></tbody></table>'
		. '<div class="tutor-tabs-nav tutor-mt-6" role="tablist"><button type="button" role="tab" aria-selected="true" class="tutor-tabs-tab tutor-tabs-tab-active">Enrolled</button><button type="button" role="tab" aria-selected="false" class="tutor-tabs-tab">Completed</button></div>'
		. '<form class="tutor-mt-6"><label class="tutor-form-label" for="f1">Field</label><input id="f1" class="tutor-form-control" value="Text"><button type="button" class="tutor-btn tutor-btn-outline-primary tutor-mt-4">Save</button></form>'
		. ( getenv( 'TQ_ESCAPE' ) ? '<div class="tutor-dashboard-statistics tutor-surface-l1 tutor-border tutor-rounded-2xl tutor-p-6 tutor-mt-6" data-mock="stats"><h3 class="tutor-h5">Statistics (synthetic stand-in for Tutor\'s instructor Home)</h3></div>' : '' )
		. ( 'live' === getenv( 'TQ_PRO' ) ? '<div id="tq-pro-mock" class="tutor-pro-widget tutor-mt-6" x-data="{}"><button type="button" id="tq-pro-btn" class="tutor-btn tutor-btn-primary">Pro action</button> <span id="tq-pro-out"></span></div>'
			. '<script>(function(){var w=document.getElementById("tq-pro-mock"),b=document.getElementById("tq-pro-btn");window.tqProMock={ran:!!(w&&b),parent:w?w.parentElement.className:""};b.addEventListener("click",function(){document.getElementById("tq-pro-out").textContent="done";});document.addEventListener("DOMContentLoaded",function(){var x=document.getElementById("tq-pro-mock");window.tqProMock.afterLoad=!!x&&x===w&&!!x.closest(".tutor-dashboard-main");});}());</script>' : '' )
		. '</div>';
}
$GLOBALS['umeta'][ $uid ]['tq_home_course'] = 0;
$P = 'file:///' . str_replace( '\\', '/', rtrim( TQ_PLUGIN_DIR, '/\\' ) ) . '/';
$TR = str_replace( '\\', '/', dirname( __DIR__ ) ) . '/tutor-4.2.5/tutor/';
$T = 'file:///' . $TR . 'assets/css/';
function mock_icon( $name, $size, $kids, $TR ) {
	$p = $TR . 'assets/icons/' . $name . '.svg';
	if ( $kids && is_file( $TR . 'assets/icons/kids/' . $name . '.svg' ) ) { $p = $TR . 'assets/icons/kids/' . $name . '.svg'; }
	if ( ! is_file( $p ) ) { return ''; }
	preg_match( '/<svg[^>]*viewBox="([^"]+)"[^>]*>(.*?)<\/svg>/is', file_get_contents( $p ), $m );
	return $m ? '<svg width="' . $size . '" height="' . $size . '" viewBox="' . $m[1] . '" fill="none" role="presentation" aria-hidden="true">' . $m[2] . '</svg>' : '';
}
$site = 'Tangnest STEM Academy';
$logo_img = 'data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="40"><rect width="160" height="40" rx="8" fill="#06d5d9"/><rect x="10" y="10" width="140" height="20" rx="4" fill="#ffffff"/></svg>' );
$brand = '<span class="tutor-brand-logo" aria-label="' . $site . '">';
foreach ( array( 'light', 'dark' ) as $th ) {
	$brand .= '<span class="tutor-brand-logo-' . $th . '">' . ( ( 'dark' === $th && getenv( 'TQ_LOGO' ) ) ? '<img src="' . $logo_img . '" alt="' . $site . '">' : '<span class="site-title">' . $site . '</span>' ) . '</span>';
}
$brand .= '</span>';
$navhtml = '';
$cur = ( '' === $page ) ? 'index' : ( 'my-courses' === $page ? 'courses' : $page );
foreach ( $nav as $k => $item ) {
	$active = $k === $cur;
	$ic = mock_icon( ( $active && ! $kids ) ? ( $item['active_icon'] ?? $item['icon'] ) : $item['icon'], $kids ? 24 : 20, $kids, $TR );
	$navhtml .= '<li class="tutor-dashboard-menu-' . htmlspecialchars( $k ) . '"><a href="' . htmlspecialchars( $item['url'] ?? ( '#' . $k ) ) . '" class=\'' . ( $active ? 'active' : '' ) . '\'>' . $ic . '<span>' . htmlspecialchars( $item['title'] ) . '</span></a></li>';
}
$sidebar = '<div class="tutor-dashboard-sidebar"><a href="#site" class="tutor-dashboard-sidebar-logo">' . $brand . '</a><div class="tutor-dashboard-sidebar-nav" role="navigation"><ul>' . $navhtml . '</ul></div>'
	. '<a href="#explore" target="_blank" class="tutor-see-all-courses">Explore Courses' . str_replace( '<svg ', '<svg class="tutor-icon-flip-rtl" ', mock_icon( 'right-arrow-up', $kids ? 24 : 20, $kids, $TR ) ) . '</a></div>';
$items = array_values( array_map( null, array_keys( $nav ), array_values( $nav ) ) );
$vis = array_slice( $items, 0, 2 ); $more = array_slice( $items, 2 );
array_splice( $vis, 1, 0, array( array( 'explore', array( 'title' => 'Explore', 'icon' => 'explore', 'url' => '#explore' ) ) ) );
$mob = '';
foreach ( $vis as $pair ) { list( $k, $item ) = $pair; $active = $k === $cur; $mob .= '<li><a class="' . ( $active ? 'active' : '' ) . '" href="' . htmlspecialchars( $item['url'] ?? ( '#' . $k ) ) . '"><span class="tutor-dashboard-nav-mobile-icon">' . mock_icon( $item['icon'], 20, $kids, $TR ) . '</span><span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . htmlspecialchars( $item['title'] ) . '</span></a></li>'; }
$mob .= '<li><a href="#profile"><div class="tutor-dashboard-nav-mobile-icon"><span class="tutor-avatar" style="width:20px;height:20px;border-radius:50%;background:#8899aa;display:inline-block"></span></div><span class="tutor-tiny tutor-dashboard-nav-mobile-text">Profile</span></a></li>';
$moreli = '';
foreach ( $more as $pair ) { list( $k, $item ) = $pair; $active = $k === $cur; $moreli .= '<li role="none"><a role="menuitem" class="' . ( $active ? 'active' : '' ) . '" href="' . htmlspecialchars( $item['url'] ?? ( '#' . $k ) ) . '">' . mock_icon( $item['icon'], $kids ? 20 : 16, $kids, $TR ) . '<span class="tutor-tiny">' . htmlspecialchars( $item['title'] ) . '</span></a></li>'; }
$moreli .= '<li class="tutor-dashboard-nav-mobile-more-back" role="none"><a role="menuitem" href="#back">' . mock_icon( 'back-2', $kids ? 20 : 16, $kids, $TR ) . '<span class="tutor-tiny">Back to Site</span></a></li>';
$mob .= '<li class="tq-mock-more" style="position:relative"><button type="button" aria-expanded="false" aria-haspopup="true" onclick="var p=this.nextElementSibling;var o=p.hasAttribute(\'x-cloak\');if(o){p.removeAttribute(\'x-cloak\');p.style.display=\'block\';}else{p.setAttribute(\'x-cloak\',\'\');p.style.display=\'\';}this.setAttribute(\'aria-expanded\',o?\'true\':\'false\');"><span class="tutor-dashboard-nav-mobile-icon">' . mock_icon( 'ellipses', 20, $kids, $TR ) . '</span><span class="tutor-tiny tutor-dashboard-nav-mobile-text">More</span></button>'
	. '<div x-cloak class="tutor-popover tutor-dashboard-nav-mobile-more-popover" role="menu" aria-label="More" style="position:absolute;bottom:56px;right:0;z-index:20"><ul>' . $moreli . '</ul></div></li>';
$mobile = '<div class="tutor-dashboard-nav-mobile" role="navigation"><ul class="tutor-dashboard-nav-mobile-list">' . $mob . '</ul></div>';
$GLOBALS['mock_kids'] = $kids; $GLOBALS['mock_TR'] = $TR;
$header = '<div class="tutor-dashboard-header"><div class="tutor-dashboard-header-inner"><div class="tutor-dashboard-header-left"><div class="tutor-h5 tutor-text-primary tutor-text-medium">Hello, ' . htmlspecialchars( getenv( 'TQ_NAME' ) ?: 'Alex' ) . '</div></div><div class="tutor-dashboard-header-right"><div class="tutor-dashboard-header-user">A</div></div></div></div>';
$GLOBALS['tq_chrome'] = array();
if ( ! $plain ) {
	foreach ( array( 'header' => 'render_header', 'sidebar' => 'render_sidebar', 'sidebar-nav-mobile' => 'render_nav_mobile' ) as $tn => $fn ) {
		$loc = str_replace( '\\', '/', $d->template_path( $TR . 'templates/dashboard/components/' . $tn . '.php', 'dashboard/components/' . $tn ) );
		if ( 0 !== strpos( $loc, str_replace( '\\', '/', TQ_PLUGIN_DIR ) ) ) { continue; }
		if ( false === strpos( (string) file_get_contents( $loc ), "do_action( 'tangnest_quest_dashboard_" ) ) { fwrite( STDERR, "template $tn has no action\n" ); }
		$GLOBALS['tq_chrome'][] = $tn;
		ob_start(); $d->$fn(); $html = ob_get_clean();
		$html = str_replace( '<!--tutor:shared.brand-logo-->', $brand, $html );
		if ( 'header' === $tn ) { $header = $html; } elseif ( 'sidebar' === $tn ) { $sidebar = $html; } else { $mobile = $html; }
	}
}
$prof = '<div class="tutor-profile-completion tutor-surface-l1 tutor-border tutor-rounded-2xl tutor-p-6 tutor-mt-6" data-mock="profile-card"><h3 class="tutor-h5">Complete your profile</h3><p class="tutor-p2">Synthetic stand-in for Tutor\'s profile card.</p></div>';
$body_html = str_replace( '<!--tutor:dashboard.components.profile-completion-->', $prof, $body_html );
$body_html = preg_replace( '/<!--tutor:[^>]*-->/', '', $body_html );
$body_html = str_replace( 'https://example.test/wp-content/plugins/tq/', $P, $body_html );
echo '<!DOCTYPE html><html lang="en-GB"' . ( $kids ? ' data-tutor-ui="kids"' : '' ) . ' data-tutor-theme="' . $theme . '"' . ( $contrast ? ' data-tutor-contrast="high"' : '' ) . ' data-tutor-motion="auto"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
	. '<link rel="stylesheet" href="' . $T . 'tutor-icon.min.css"><link rel="stylesheet" href="' . $T . 'tutor-core.min.css"><link rel="stylesheet" href="' . $T . 'tutor-dashboard.min.css">' . ( $kids ? '<link rel="stylesheet" href="' . $T . 'tutor-kids.min.css">' : '' )
	. ( in_array( 'css:tq-fonts', $GLOBALS['enq'], true ) ? '<link rel="stylesheet" id="tq-fonts-css" href="' . $P . 'assets/src/styles/fonts.css">' : '' )
	. ( $css_on ? '<link rel="stylesheet" id="tq-dashboard-css" href="' . $P . 'assets/src/styles/dashboard.css">' : '' )
	. ( in_array( 'css:tq-bell', $GLOBALS['enq'], true ) ? '<link rel="stylesheet" href="' . $P . 'assets/src/styles/live.css">' : '' )
	. ( in_array( 'css:tq-staff', $GLOBALS['enq'], true ) ? '<link rel="stylesheet" href="' . $P . 'assets/src/styles/lesson-shell.css"><link rel="stylesheet" href="' . $P . 'assets/src/styles/steps.css"><link rel="stylesheet" id="tq-staff-css" href="' . $P . 'assets/src/styles/staff.css">' : '' )
	. '<style>html { background-color: var(--tutor-surface-base); } :root { font-size: ' . ( 16 * $scale / 100 ) . 'px; } body{margin:0}' . ( getenv( 'TQ_THEMEFONT' ) ? ' body,h1,h2,h3,h4,h5,h6,button,input,select,textarea{font-family:Inter,Arial,sans-serif}' : '' ) . '</style>'
	. '<script>window.__TQ_ENQ=' . json_encode( $GLOBALS['enq'] ) . ';window.__PANELS=' . json_encode( $panels ) . ';window.fetch=function(u,o){var b=JSON.parse(o.body);var h=window.__PANELS[b.course+":"+(b.chapter||0)]||window.__PANELS[b.course+":0"];window.__fetches=(window.__fetches||[]).concat([b]);return new Promise(function(res){setTimeout(function(){res({status:h?200:404,json:function(){return Promise.resolve(h?{course:b.course,html:h}:{code:"tq_not_found"});}});},30);});};</script>'
	. '<script>document.addEventListener("click",function(ev){var t=ev.target.closest&&ev.target.closest("[x-ref=trigger]");document.querySelectorAll("[x-ref=content]").forEach(function(c){var tr=c.parentNode.querySelector("[x-ref=trigger]");if(t&&tr===t){var o=c.hasAttribute("x-cloak");if(o){c.removeAttribute("x-cloak");c.style.display="block";}else{c.setAttribute("x-cloak","");c.style.display="";}t.setAttribute("aria-expanded",o?"true":"false");}else if(!c.contains(ev.target)&&!c.hasAttribute("x-cloak")){c.setAttribute("x-cloak","");c.style.display="";tr&&tr.setAttribute("aria-expanded","false");}});});document.addEventListener("keydown",function(ev){if(ev.key!=="Escape")return;document.querySelectorAll("[x-ref=content]:not([x-cloak])").forEach(function(c){c.setAttribute("x-cloak","");c.style.display="";var tr=c.parentNode.querySelector("[x-ref=trigger]");if(tr){tr.setAttribute("aria-expanded","false");tr.focus();}});});</script><style>[x-ref=content]{position:absolute;bottom:56px;right:0;z-index:20}[x-cloak]{display:none}</style>'
	. '<script>window.__TQ_CHROME=' . json_encode( $GLOBALS['tq_chrome'] ) . ';</script>'
	. ( isset( $GLOBALS['l10n']['tqBell'] ) ? '<script src="mocklive.js"></script><script>window.tqBell=' . json_encode( $GLOBALS['l10n']['tqBell'] ) . ';</script>' : '' )
	. '</head><body class="' . trim( 'tutor-dashboard ' . implode( ' ', $classes ) ) . '">'
	. '<div class="tutor-dashboard-layout">' . $sidebar
	. '<div class="tutor-dashboard-main">' . $header
	. '<div class="tutor-dashboard-body" role="main"><div class="tutor-dashboard-page">' . $body_html . '</div></div></div>' . $mobile . '</div>'
	. ( in_array( 'js:tq-dashboard', $GLOBALS['enq'], true ) ? '<script src="' . $P . 'assets/src/learner/dashboard.js"></script>' : '' )
	. ( in_array( 'js:tq-staff', $GLOBALS['enq'], true ) ? '<script src="' . $P . 'assets/src/teacher/staff.js"></script>' : '' )
	. ( in_array( 'js:tq-bell', $GLOBALS['enq'], true ) ? '<script src="' . $P . 'assets/src/shared/bell.js"></script>' : '' )
	. ( getenv( 'TQ_DRIVER' ) ? '<script src="' . getenv( 'TQ_DRIVER' ) . '"></script>' : '' )
	. '</body></html>';
exit( 0 );
}
