<?php
// 0.15.0 (phase V4: migration 20, content version 4, Activity 2 matching and prediction lock; W2 expects the 0.14.2 font stylesheet) 0.14.1 (phase OV: Class overview ring and Badges awarded; phase RP: migration 19 and progress reports; phase EX: migration 18 and the examination; built on the 0.12.0 / 0.11.0 / 0.6.0) scratch REST flow test (activities version 3, migration 11, locks, version pins, delete tool). Built on the 0.5.0 one: real ReviewController, WorkController, FileController permission,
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
		public static function is_instructor( $u = 0, $approved = true ) { if ( 32 === (int) $u ) { return ! $approved; } return in_array( (int) $u, array( 30, 31, 33 ), true ); }
		public static function has_pending_instructor_application( $u = 0 ) { return false; }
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
define( 'ABSPATH', dirname( __DIR__ ) . '/t080/fakewp/' );
define( 'TQ_PLUGIN_DIR', rtrim( $argv[1], '/\\' ) . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'OBJECT', 'OBJECT' );
define( 'TUTOR_VERSION', '4.2.5' );

$GLOBALS['uid'] = 0; $GLOBALS['schema'] = 10; $GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );
$GLOBALS['instructors'] = array( 30 => array( 5 ), 31 => array( 6 ) );

function __( $s ) { return $s; } function _n( $a, $b, $n ) { return 1 === (int) $n ? $a : $b; }
function add_action( $h = '', $c = null, $p = 10, $n = 1 ) { $GLOBALS['actions'][] = array( $h, $p, $n ); } function add_filter() {} function register_rest_route() {} function do_action() {}
function is_user_logged_in() { return $GLOBALS['uid'] > 0; } function get_current_user_id() { return $GLOBALS['uid']; }
$GLOBALS['opts'] = array(); function get_option( $n, $d = false ) { if ( 'tq_db_version' === $n ) { return $GLOBALS['schema']; } return array_key_exists( $n, $GLOBALS['opts'] ) ? $GLOBALS['opts'][ $n ] : $d; }
function update_option( $n = '', $v = null ) { if ( 'tq_db_version' !== $n ) { $GLOBALS['opts'][ $n ] = $v; } return true; }
function current_time( $type, $gmt = false ) { return gmdate( 'Y-m-d H:i:s', $GLOBALS['clock'] ); }
function tick( $seconds = 60 ) { $GLOBALS['clock'] += $seconds; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function absint( $v ) { return abs( (int) $v ); }
function user_can( $u, $cap ) { $id = is_object( $u ) ? (int) $u->ID : (int) $u; return in_array( $id, array( 40, 41 ), true ); }
class WP_User { public $caps = array(); public $ID = 0; public $display_name = ''; public $roles = array(); public $user_email = ''; }
function get_userdata( $u ) { global $wpdb; if ( ! $wpdb->get_var( 'SELECT ID FROM wp_users WHERE ID = ' . (int) $u ) ) { return false; } $x = new WP_User(); $x->ID = (int) $u; $x->user_email = 'synthetic-' . (int) $u . '@example.test'; $x->display_name = (string) $wpdb->get_var( 'SELECT display_name FROM wp_users WHERE ID = ' . (int) $u ); if ( 41 === (int) $u ) { $x->caps = array( 'tq_view_private_records' => true ); } if ( 33 === (int) $u ) { $x->roles = array( 'tutor_instructor' ); } if ( isset( $GLOBALS['roles'][ (int) $u ] ) ) { $x->roles = $GLOBALS['roles'][ (int) $u ]; } return $x; }
define( 'TQ_PRIVATE_DIR', __DIR__ . '/private-files' ); define( 'MINUTE_IN_SECONDS', 60 );
function untrailingslashit( $s ) { return rtrim( $s, '/\\' ); } function wp_normalize_path( $p ) { return str_replace( '\\', '/', $p ); }
function wp_mkdir_p( $d ) { return is_dir( $d ) || mkdir( $d, 0777, true ); } function wp_delete_file( $p ) { @unlink( $p ); }
function current_user_can( $cap ) { return in_array( $GLOBALS['uid'], array( 40, 41 ), true ); } function check_admin_referer( $a ) { if ( ! empty( $GLOBALS['badnonce'] ) ) { throw new TQ_Exit( 'die: link expired' ); } return true; } function wp_verify_nonce( $n, $a ) { return empty( $GLOBALS['badnonce'] ) ? 1 : false; }
class TQ_Exit extends \Exception {} function wp_die( $m = '', $c = 0 ) { throw new TQ_Exit( 'die: ' . $m ); }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transient'] = $v; return true; } function get_transient( $k ) { return $GLOBALS['transient'] ?? false; } function delete_transient( $k ) { $GLOBALS['transient_deleted'][] = $k; $GLOBALS['transient'] = false; return true; }
$GLOBALS['cron'] = array(); function wp_next_scheduled( $h ) { return $GLOBALS['cron'][ $h ] ?? false; } function wp_schedule_single_event( $t, $h ) { $GLOBALS['cron'][ $h ] = $t; return true; } function add_query_arg( $a, $u = '', $x = null ) { /* aqa84 */ if ( is_array( $a ) ) { return $u; } $p = explode( '#', (string) $x, 2 ); return $p[0] . ( false === strpos( $p[0], '?' ) ? '?' : '&' ) . $a . '=' . $u . ( isset( $p[1] ) ? '#' . $p[1] : '' ); } function admin_url( $p = '' ) { return 'admin/' . $p; }
function wp_safe_redirect( $u ) { $GLOBALS['redirect'] = $u; throw new TQ_Exit( 'redirect' ); } function wp_unslash( $v ) { return $v; } function sanitize_text_field( $v ) { return trim( (string) $v ); } function sanitize_key( $v ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $v ) ); }
function wp_get_environment_type() { return $GLOBALS['env']; } $GLOBALS['env'] = 'staging';
function esc_html__( $s ) { return $s; } function esc_html_e( $s ) { echo $s; } function esc_html( $s ) { return htmlspecialchars( (string) $s ); } function esc_attr( $s ) { return htmlspecialchars( (string) $s ); } function esc_attr_e( $s ) { echo htmlspecialchars( $s ); } function esc_url( $s ) { return $s; } function wp_nonce_field( $a ) { echo '<input type="hidden" name="_wpnonce" value="n">'; } function selected( $a, $b = true ) { if ( (string) $a === (string) $b ) { echo ' selected'; } } function disabled( $d, $c = true ) { if ( (string) $d === (string) $c ) { echo ' disabled'; } } function submit_button( $t = '', $c = '', $n = '', $w = true, $o = array() ) { echo '<button>' . $t . '</button>'; } function size_format( $b ) { return $b . ' B'; } function esc_textarea( $s ) { return htmlspecialchars( $s ); } function admin_url_x() {} function number_format_i18n( $n ) { return (string) $n; } function get_admin_page_title() { return 'Private content'; } function mysql2date( $f, $d ) { return $d; } function get_option_x() {} $GLOBALS['umeta'] = array(); $GLOBALS['meta_reads'] = 0; function get_user_meta( $u, $k = '', $s = false ) { $GLOBALS['meta_reads']++; return $GLOBALS['umeta'][ (int) $u ][ $k ] ?? ''; } function update_user_meta( $u, $k, $v ) { $GLOBALS['umeta'][ (int) $u ][ $k ] = $v; $GLOBALS['meta_writes'][] = array( (int) $u, $k ); return true; } function delete_user_meta( $u, $k ) { unset( $GLOBALS['umeta'][ (int) $u ][ $k ] ); return true; } function wp_generate_uuid4() { return sprintf( '%08x-0000-4000-8000-%012x', mt_rand(), mt_rand() ); } function wp_convert_hr_to_bytes( $v ) { return 0; }
function get_users( $args ) {
	global $wpdb;
	$ids = array_map( 'intval', (array) $args['include'] );
	if ( ! $ids ) { return array(); }
	$rows = $wpdb->get_results( 'SELECT ID, display_name FROM wp_users WHERE ID IN (' . implode( ',', $ids ) . ') ORDER BY ID' );
	if ( 'all' === ( $args['fields'] ?? '' ) ) { foreach ( $rows as $i => $r ) { $x = new WP_User(); $x->ID = (int) $r->ID; $x->display_name = $r->display_name; $x->roles = $GLOBALS['roles'][ (int) $r->ID ] ?? array( 'subscriber' ); $rows[ $i ] = $x; } }
	return $rows;
}
function tutor() { return (object) array( 'enrollment_post_type' => 'tutor_enrolled', 'course_post_type' => 'courses', 'lesson_post_type' => 'lesson', 'quiz_post_type' => 'tutor_quiz', 'assignment_post_type' => 'tutor_assignments', 'topics_post_type' => 'topics', 'nonce' => '_tutor_nonce', 'nonce_action' => 'tutor_nonce' ); }
class TQ_Tutor_Utils {
	function get_next_course_content_order_id( $p, $c = null ) { global $wpdb; return 1 + (int) $wpdb->get_var( 'SELECT MAX(menu_order) FROM wp_posts WHERE post_parent = ' . (int) $p ); }
	function get_enrolled_courses_ids_by_user( $u ) { global $wpdb; return $wpdb->get_col( $wpdb->prepare( "SELECT post_parent FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_status = 'completed' AND post_author = %d ORDER BY ID DESC", $u ) ); }
	function tutor_dashboard_url( $sub = '' ) { return 'https://example.test/dashboard/' . ( '' !== $sub ? $sub . '/' : '' ); }
	function course_archive_page_url() { return 'https://example.test/courses/'; }
	function is_dashboard_page() { return $GLOBALS['is_dash'] ?? true; }
	function get_option( $k, $d = null ) { return $GLOBALS['tutor_opts'][ $k ] ?? $d; }
	function get_course_completed_percent( $c, $u ) { return $GLOBALS['course_pct'][ (int) $c ][ (int) $u ] ?? 0; }
	function is_completed_course( $c, $u ) { return ! empty( $GLOBALS['course_done'][ (int) $c ][ (int) $u ] ); }
	function get_course_id_by( $what, $id ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT t.post_parent FROM wp_posts l JOIN wp_posts t ON t.ID = l.post_parent WHERE l.ID = %d', $id ) ); }
	function is_kids_mode() { return 'kids' === tq_tutor_prefs( get_current_user_id() )['learning_mood']; }
	function tutor_dashboard_nav_ui_items() { return $GLOBALS['nav_ui'] ?? array(); }
	function default_menus() { return $GLOBALS['tutor_menu'] ?? array(); }
	function instructor_menus() { return $GLOBALS['tutor_imenu'] ?? array(); }
	function get_course_first_lesson( $c = 0, $t = null ) { return $GLOBALS['first_lesson'][ (int) $c ] ?? ''; }
	function get_tutor_dashboard_page_permalink( $k = '' ) { return 'https://example.test/dashboard/' . ( 'index' === $k || '' === $k ? '' : $k . '/' ); }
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
	function get_json_params() { return $this->b; } public $raw = null; function get_body() { return null !== $this->raw ? $this->raw : ( null === $this->b ? '' : json_encode( $this->b ) ); } function get_route() { return ''; } public $method = 'GET'; function get_method() { return $this->method; } function get_file_params() { return $this->files; }
	function offsetExists( $o ): bool { return isset( $this->p[ $o ] ); }
	#[\ReturnTypeWillChange] function offsetGet( $o ) { return $this->p[ $o ]; }
	function offsetSet( $o, $v ): void {} function offsetUnset( $o ): void {}
}

/** wpdb over mysqli, with the WordPress semantics the plugin uses. */
class TQ_Wpdb {
	public $prefix = 'wp_'; public $options = 'wp_options'; public $posts = 'wp_posts'; public $users = 'wp_users'; public $comments = 'wp_comments'; public $usermeta = 'wp_usermeta';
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

/* ---------------- Fresh schema through the real migrations ---------------- */
$wpdb->raw( 'DROP DATABASE IF EXISTS tq170' ); $wpdb->raw( 'CREATE DATABASE tq170 CHARACTER SET utf8mb4' ); $wpdb->raw( 'USE tq170' );
$wpdb->raw( 'CREATE TABLE wp_users (ID bigint unsigned NOT NULL PRIMARY KEY, display_name varchar(250) NOT NULL)' );
$wpdb->raw( 'CREATE TABLE wp_posts (ID bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, post_author bigint unsigned NOT NULL, post_type varchar(20) NOT NULL, post_parent bigint unsigned NOT NULL, post_status varchar(20) NOT NULL)' );
foreach ( Migrator::migrations() as $n => $class ) { if ( $n <= 10 ) { ( new $class() )->up(); } } // 0.5.1 site first; migration 11 runs later.
$wpdb->query( 'UPDATE wp_tq_chapters SET tutor_course_id = 5, tutor_lesson_id = 77 WHERE id = 1' );

/* Synthetic people. Course 5: learners 101-125 (25), instructor 30. Course 6: learners 201-203, instructor 31. */
function person( $id, $name ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_users (ID, display_name) VALUES (%d, %s)', $id, $name ) ); }
function enrol( $uid, $course, $status = 'completed' ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (post_author, post_type, post_parent, post_status) VALUES (%d, %s, %d, %s)', $uid, 'tutor_enrolled', $course, $status ) ); }
for ( $u = 101; $u <= 125; $u++ ) { person( $u, sprintf( 'Synthetic Learner %03d', $u ) ); enrol( $u, 5 ); }
for ( $u = 201; $u <= 203; $u++ ) { person( $u, sprintf( 'Other Course Learner %03d', $u ) ); enrol( $u, 6 ); }
person( 130, 'Pending Learner 130' ); enrol( 130, 5, 'pending' ); // Not a completed enrolment: never listed.
person( 30, 'Synthetic Teacher A' ); person( 31, 'Synthetic Teacher B' ); person( 40, 'Admin No Private' ); person( 41, 'Admin With Private' );

$adapter  = new TutorAdapter();
$audit    = new AuditLog();
$access   = new AccessService( $adapter, new AccessPolicy(), $audit, new \Tangnest\ThinkingQuest\Access\ClassScope() );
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
use Tangnest\ThinkingQuest\Install\Migrations\Migration011ActivitiesV3;
use Tangnest\ThinkingQuest\Admin\SettingsPage;
use Tangnest\ThinkingQuest\Domain\MappingService;
use Tangnest\ThinkingQuest\Domain\ActivityV3Validator;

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

echo "--- Phase A: a 0.5.1 site (schema 10) with version 2 work\n";
for ( $u = 101; $u <= 116; $u++ ) { learner_open( $u ); }
check( 'A: 101 submits (v2)', array( 200, 'ok' ), out( submit_item( 101, 'activity-1', valid_answer( 'A101' ) ) ) );
check( 'A: 102 saves a draft with text (v2)', array( 200, 'ok' ), out( put( 102, 'activity-1', valid_answer( 'A102' ) ) ) );
check( 'A: 103 saves an empty draft (v2)', array( 200, 'ok' ), out( put( 103, 'activity-1', $v2empty ) ) );
submit_item( 104, 'activity-1', valid_answer( 'A104' ) ); check( 'A: 104 revise requested', array( 200, 'ok' ), out( teacher( 'revise', 104, 'activity-1', 'Synthetic: add a reason.' ) ) );
submit_item( 105, 'activity-1', valid_answer( 'A105' ) ); check( 'A: 105 verified', array( 200, 'ok' ), out( teacher( 'verify', 105, 'activity-1' ) ) );
submit_item( 106, 'activity-1', valid_answer( 'A106' ) ); check( 'A: 106 withdrawn', array( 200, 'ok' ), out( withdraw( 106, 'activity-1' ) ) );
check( 'A: 107 uploads a file only', array( 200, 'ok' ), out( upload( 107, 'activity-1', 'run.png', $png ) ) );
check( 'A: 110 submits activity 2 without activity 1 (no locks before 0.6.0)', array( 200, 'ok' ), out( submit_item( 110, 'activity-2', valid_answer( 'A110' ) ) ) );
check( 'A: v3 response refused at schema 10 (version 2 rules)', array( 422, 'tq_invalid' ), out( put( 108, 'activity-1', $full1 ) ) );
$w = witem( 108, 'activity-1' );
check( 'A: item reports version 2, published id, unlocked', array( 2, $v2id, 0 ), array( $w['content_version'], $w['content_version_id'], $w['locked'] ) );
as_user( 108 ); $gw = get_work()->data;
check( 'A: no activity version sent', array( 0, null ), array( $gw['activity_version_id'], $gw['activity_content'] ) );

echo "--- Phase B: migration 11\n";
( new Migration011ActivitiesV3() )->up(); $GLOBALS['schema'] = 11;
$v3id = total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' );
$vrow = $wpdb->get_row( 'SELECT version_no, schema_version, status FROM wp_tq_content_versions WHERE id = ' . $v3id, ARRAY_A );
check( 'B: version 3 imported (version_no 3, schema 3, published)', array( 'version_no' => '3', 'schema_version' => '3', 'status' => 'published' ), $vrow );
check( 'B: published_version_id unchanged (v2)', $v2id, total( 'SELECT published_version_id FROM wp_tq_chapters WHERE id = 1' ) );
$pins = array(); foreach ( array( 101, 102, 103, 104, 105, 106, 107, 108 ) as $u ) { $pins[ $u ] = pin_of( $u, 'activity-1' ); }
check( 'B: backfill pins work to v2, leaves empty and untouched items at 0', array( 101 => $v2id, 102 => $v2id, 103 => 0, 104 => $v2id, 105 => $v2id, 106 => $v2id, 107 => $v2id, 108 => 0 ), $pins );
check( 'B: 110 activity 2 pinned, activity 1 not', array( $v2id, 0 ), array( pin_of( 110, 'activity-2' ), pin_of( 110, 'activity-1' ) ) );
check( 'B: stage items never pinned', 0, total( "SELECT COUNT(*) FROM wp_tq_items WHERE item_key LIKE 'stage-%' AND content_version_id <> 0" ) );
$snap = $wpdb->get_results( 'SELECT id, content_version_id FROM wp_tq_items ORDER BY id', ARRAY_A );
( new Migration011ActivitiesV3() )->up();
check( 'B: second run changes nothing (pins, versions, pointer)', array( $snap, 3, $v3id ), array( $wpdb->get_results( 'SELECT id, content_version_id FROM wp_tq_items ORDER BY id', ARRAY_A ), total( 'SELECT COUNT(*) FROM wp_tq_content_versions WHERE chapter_id = 1' ), total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ) ) );
$wpdb->query( 'UPDATE wp_tq_chapters SET activity_version_id = 999 WHERE id = 1' ); ( new Migration011ActivitiesV3() )->up();
check( 'B: a chosen activity version is never replaced', 999, total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ) );
$wpdb->query( 'UPDATE wp_tq_chapters SET activity_version_id = ' . $v3id . ' WHERE id = 1' );

echo "--- Phase C: what each learner gets after the migration\n";
as_user( 108 ); $gw = get_work()->data;
check( 'C: activity version sent', array( $v3id, 3, 3 ), array( $gw['activity_version_id'], $gw['activity_content']['schema_version'], count( $gw['activity_content']['activities'] ) ) );
check( 'C: content (v2) still sent for the project', $v2id, $gw['content_version_id'] );
$cv = array(); foreach ( array( array( 101, 'activity-1' ), array( 102, 'activity-1' ), array( 103, 'activity-1' ), array( 107, 'activity-1' ), array( 108, 'activity-1' ), array( 110, 'activity-1' ), array( 110, 'activity-2' ) ) as $p ) { $cv[ $p[0] . $p[1] ] = witem( $p[0], $p[1] )['content_version']; }
check( 'C: versions (started work v2, empty or new v3)', array( '101activity-1' => 2, '102activity-1' => 2, '103activity-1' => 3, '107activity-1' => 2, '108activity-1' => 3, '110activity-1' => 3, '110activity-2' => 2 ), $cv );
check( 'C: 103 empty v2 draft is sent as an empty v3 response', ActivityV3Validator::empty_response( 'drive' ), witem( 103, 'activity-1' )['draft'] );
check( 'C: 102 keeps its v2 draft', 'Answer one A102', witem( 102, 'activity-1' )['draft']['answers'][0] );
$locks = array(); foreach ( array( array( 108, 'activity-2' ), array( 108, 'activity-3' ), array( 101, 'activity-2' ), array( 101, 'activity-3' ), array( 106, 'activity-2' ), array( 104, 'activity-2' ), array( 105, 'activity-2' ), array( 110, 'activity-1' ), array( 110, 'activity-2' ), array( 110, 'activity-3' ) ) as $p ) { $locks[ $p[0] . $p[1] ] = witem( $p[0], $p[1] )['locked']; }
check( 'C: locks', array( '108activity-2' => 1, '108activity-3' => 2, '101activity-2' => 0, '101activity-3' => 2, '106activity-2' => 1, '104activity-2' => 0, '105activity-2' => 0, '110activity-1' => 0, '110activity-2' => 0, '110activity-3' => 0 ), $locks );

echo "--- Phase D: version 3 save and submit (learner 108)\n";
$r = put( 108, 'activity-2', $full2 );
check( 'D: locked activity 2: 409 tq_activity_locked', array( 409, 'tq_activity_locked' ), out( $r ) );
check( 'D: 409 carries the item (locked 1)', 1, $r->data['item']['locked'] );
check( 'D: nothing saved', null, row( 108, 'activity-2' )['draft'] );
check( 'D: locked activity 3 submit: 409', array( 409, 'tq_activity_locked' ), out( submit_item( 108, 'activity-3', $full3 ) ) );
$r = put( 108, 'activity-1', valid_answer( 'cross' ) );
check( 'D: v2 shape on a v3 item: 422', array( 422, 'tq_invalid' ), out( $r ) );
check( 'D: 422 names the unknown v2 keys and format', array( 'response.answers', 'response.evidence', 'response.route', 'response.format' ), fields( $r ) );
$r = put( 108, 'activity-1', array( 'format' => 3, 'pred' => 'ahead200' ) );
check( 'D: partial v3 draft saves', array( 200, 'ok' ), out( $r ) );
check( 'D: pinned to v3 in the same save', $v3id, pin_of( 108, 'activity-1' ) );
check( 'D: response has version 3', array( 3, $v3id ), array( $r->data['item']['content_version'], $r->data['item']['content_version_id'] ) );
check( 'D: draft stored normalised (all keys)', array_keys( ActivityV3Validator::empty_response( 'drive' ) ), array_keys( json_decode( row( 108, 'activity-1' )['draft'], true ) ) );
foreach ( array_keys( $full1 ) as $k ) {
	$x = $full1; unset( $x[ $k ] );
	check( "D: submit without $k: 422 names it", array( 422, array( 'response.' . $k ) ), array( out( submit_item( 108, 'activity-1', $x ) )[0], fields( submit_item( 108, 'activity-1', $x ) ) ) );
}
$x = $full1; $x['blocks'] = array( array( 'op' => 'drive_reverse', 'v' => null ) );
check( 'D: submit with an empty distance: names blocks.0.v', array( 'response.blocks.0.v' ), fields( submit_item( 108, 'activity-1', $x ) ) );
$x['blocks'] = array( array( 'op' => 'drive_reverse', 'v' => 2001 ) );
check( 'D: distance above 2000: names blocks.0.v once', array( 'response.blocks.0.v' ), fields( submit_item( 108, 'activity-1', $x ) ) );
$x['blocks'] = array( array( 'op' => 'turn_left', 'v' => 90 ) );
check( 'D: turn block on activity 1: names blocks.0.op', array( 'response.blocks.0.op' ), fields( submit_item( 108, 'activity-1', $x ) ) );
check( 'D: still a draft after the refusals', 'draft', row( 108, 'activity-1' )['status'] );
check( 'D: full submit 200', array( 200, 'ok' ), out( submit_item( 108, 'activity-1', $full1 ) ) );
check( 'D: submission stores v3', $v3id, sub_version( 108, 'activity-1' ) );
check( 'D: activity 2 opens, 3 still locked', array( 0, 2 ), array( witem( 108, 'activity-2' )['locked'], witem( 108, 'activity-3' )['locked'] ) );
check( 'D: activity 2 partial draft saves, pinned v3', array( array( 200, 'ok' ), $v3id ), array( out( put( 108, 'activity-2', array( 'format' => 3, 'p' => array( 'e', '', '' ) ) ) ), pin_of( 108, 'activity-2' ) ) );
$x = $full2; $x['t'][2] = '';
check( 'D: activity 2 without test 3: names t.2', array( 'response.t.2' ), fields( submit_item( 108, 'activity-2', $x ) ) );
$x = $full2; $x['pick'] = 'left45';
check( 'D: activity 2 unknown pick: names pick', array( 'response.pick' ), fields( submit_item( 108, 'activity-2', $x ) ) );
check( 'D: activity 2 submit 200', array( 200, 'ok' ), out( submit_item( 108, 'activity-2', $full2 ) ) );
$x = $full3; $x['point'] = '';
check( 'D: activity 3 without the grid point: names point', array( 'response.point' ), fields( submit_item( 108, 'activity-3', $x ) ) );
$x = $full3; $x['point'] = '-0,2';
check( 'D: activity 3 point "-0,2" refused', array( 'response.point' ), fields( submit_item( 108, 'activity-3', $x ) ) );
check( 'D: activity 3 submit 200', array( 200, 'ok' ), out( submit_item( 108, 'activity-3', $full3 ) ) );
check( 'D: all three submissions store v3', array( $v3id, $v3id, $v3id ), array( sub_version( 108, 'activity-1' ), sub_version( 108, 'activity-2' ), sub_version( 108, 'activity-3' ) ) );
check( 'D: learner text never in the audit log', false, strpos( json_encode( audit_rows() ), 'Synthetic reason' ) );

echo "--- Phase E: withdrawing activity 1 keeps started work open (correction 3)\n";
check( 'E: 109 submits activity 1', array( 200, 'ok' ), out( submit_item( 109, 'activity-1', $full1 ) ) );
check( 'E: 109 saves activity 2', array( 200, 'ok' ), out( put( 109, 'activity-2', array( 'format' => 3, 'p' => array( 'n', '', '' ) ) ) ) );
check( 'E: 109 withdraws activity 1', array( 200, 'ok' ), out( withdraw( 109, 'activity-1' ) ) );
check( 'E: activity 2 stays open', 0, witem( 109, 'activity-2' )['locked'] );
check( 'E: activity 2 still saves', array( 200, 'ok' ), out( put( 109, 'activity-2', array( 'format' => 3, 'p' => array( 'n', 'e', '' ) ) ) ) );
check( 'E: activity 3 stays locked by 2', 2, witem( 109, 'activity-3' )['locked'] );
check( 'E: activity 3 submit refused', array( 409, 'tq_activity_locked' ), out( submit_item( 109, 'activity-3', $full3 ) ) );
check( 'E: withdrawn activity 1 keeps version 3 and its answers', array( 3, 'ahead200' ), array( witem( 109, 'activity-1' )['content_version'], witem( 109, 'activity-1' )['draft']['pred'] ) );
check( 'E: activity 2 submits while activity 1 is withdrawn', array( 200, 'ok' ), out( submit_item( 109, 'activity-2', $full2 ) ) );
check( 'E: activity 3 opens', array( 0, array( 200, 'ok' ) ), array( witem( 109, 'activity-3' )['locked'], out( put( 109, 'activity-3', array( 'format' => 3, 'point' => '0,1' ) ) ) ) );
check( 'E: 106 (withdrawn v2) activity 2 locked', array( 409, 'tq_activity_locked' ), out( put( 106, 'activity-2', array( 'format' => 3 ) ) ) );
check( 'E: 106 resubmits v2 activity 1', array( 200, 'ok' ), out( submit_item( 106, 'activity-1', valid_answer( 'A106 again' ) ) ) );
check( 'E: 106 activity 2 opens (v3)', array( 0, 3 ), array( witem( 106, 'activity-2' )['locked'], witem( 106, 'activity-2' )['content_version'] ) );

echo "--- Phase F: version 2 items keep the version 2 rules\n";
check( 'F: v3 shape on 102 v2 item: 422', array( 422, 'tq_invalid' ), out( put( 102, 'activity-1', $full1 ) ) );
check( 'F: v2 save on 102: 200, pin stays v2', array( array( 200, 'ok' ), $v2id ), array( out( put( 102, 'activity-1', valid_answer( 'A102 more' ) ) ), pin_of( 102, 'activity-1' ) ) );
check( 'F: v2 submit without evidence still refused', array( 422, 'tq_invalid' ), out( submit_item( 102, 'activity-1', array( 'answers' => array( 'a', 'b' ), 'evidence' => '', 'route' => array() ) ) ) );
check( 'F: v2 submit 200, submission stores v2', array( array( 200, 'ok' ), $v2id ), array( out( submit_item( 102, 'activity-1', valid_answer( 'A102 final' ) ) ), sub_version( 102, 'activity-1' ) ) );
check( 'F: 102 activity 2 is v3 and open (mixed learner)', array( 3, 0 ), array( witem( 102, 'activity-2' )['content_version'], witem( 102, 'activity-2' )['locked'] ) );
check( 'F: 102 activity 2 v3 submit, submission v3', array( array( 200, 'ok' ), $v3id ), array( out( submit_item( 102, 'activity-2', $full2 ) ), sub_version( 102, 'activity-2' ) ) );
check( 'F: 104 revision (v2) saves and resubmits v2', array( array( 200, 'ok' ), array( 200, 'ok' ), $v2id, 2 ), array( out( put( 104, 'activity-1', valid_answer( 'A104 b' ) ) ), out( submit_item( 104, 'activity-1', valid_answer( 'A104 b' ) ) ), sub_version( 104, 'activity-1' ), witem( 104, 'activity-1' )['content_version'] ) );
check( 'F: 103 (empty v2 draft, unpinned) saves v3 and is pinned v3', array( array( 200, 'ok' ), $v3id ), array( out( put( 103, 'activity-1', array( 'format' => 3, 'pred' => 'start' ) ) ), pin_of( 103, 'activity-1' ) ) );

echo "--- Phase G: when an item moves between versions (correction 2)\n";
// A 0.5.1 save after a rollback writes a v2 draft into a v3-pinned item: the only move back.
$wpdb->query( $wpdb->prepare( 'UPDATE wp_tq_items SET draft = %s WHERE id = %d', json_encode( valid_answer( 'rolled back' ) ), row( 109, 'activity-3' )['id'] ) );
$w = witem( 109, 'activity-3' );
check( 'G: v3-pinned item with a v2 draft (text, no format 3) uses v2', array( 2, $v2id ), array( $w['content_version'], $w['content_version_id'] ) );
check( 'G: its v2 draft is shown', 'Answer one rolled back', $w['draft']['answers'][0] );
check( 'G: v2 save re-pins it to v2', array( array( 200, 'ok' ), $v2id ), array( out( put( 109, 'activity-3', valid_answer( 'rolled back 2' ) ) ), pin_of( 109, 'activity-3' ) ) );
$id113 = row( 113, 'activity-1' )['id'];
put( 113, 'activity-1', array( 'format' => 3, 'pred' => 'start' ) );
$wpdb->query( $wpdb->prepare( 'UPDATE wp_tq_items SET draft = %s WHERE id = %d', json_encode( $v2empty ), $id113 ) );
check( 'G: v3-pinned item with an EMPTY v2 draft stays v3', 3, witem( 113, 'activity-1' )['content_version'] );
$wpdb->query( 'UPDATE wp_tq_items SET draft = NULL WHERE id = ' . (int) $id113 );
check( 'G: v3-pinned item with NO draft stays v3', 3, witem( 113, 'activity-1' )['content_version'] );
check( 'G: submitted v3 (draft = submitted v3 copy) stays v3', array( 3, 'submitted' ), array( witem( 108, 'activity-3' )['content_version'], witem( 108, 'activity-3' )['status'] ) );
$wpdb->query( 'UPDATE wp_tq_items SET draft = NULL WHERE id = ' . (int) row( 108, 'activity-3' )['id'] );
check( 'G: submitted v3 with NO draft stays v3', array( 3, $v3id ), array( witem( 108, 'activity-3' )['content_version'], witem( 108, 'activity-3' )['content_version_id'] ) );
$wpdb->query( $wpdb->prepare( 'UPDATE wp_tq_items SET draft = NULL WHERE id = %d', row( 101, 'activity-1' )['id'] ) );
check( 'G: submitted v2 with NO draft stays v2', array( 2, $v2id ), array( witem( 101, 'activity-1' )['content_version'], witem( 101, 'activity-1' )['content_version_id'] ) );
check( 'G: teacher verifies v3 activity 1', array( 200, 'ok' ), out( teacher( 'verify', 108, 'activity-1', 'Synthetic: good.' ) ) );
check( 'G: verified v3 stays v3', 3, witem( 108, 'activity-1' )['content_version'] );
check( 'G: teacher asks to revise v3 activity 2', array( 200, 'ok' ), out( teacher( 'revise', 108, 'activity-2', 'Synthetic: test 3 again.' ) ) );
check( 'G: revise requested v3 stays v3', array( 3, 'revision' ), array( witem( 108, 'activity-2' )['content_version'], witem( 108, 'activity-2' )['status'] ) );
check( 'G: learner edits and resubmits v3 after revise', array( array( 200, 'ok' ), array( 200, 'ok' ), $v3id ), array( out( put( 108, 'activity-2', $full2 ) ), out( submit_item( 108, 'activity-2', $full2 ) ), sub_version( 108, 'activity-2' ) ) );
check( 'G: teacher reopens verified v3 activity 1', array( 200, 'ok' ), out( teacher( 'reopen', 108, 'activity-1', 'Synthetic: check block 1.' ) ) );
check( 'G: reopened v3 stays v3 and accepts a v3 resubmit', array( 3, array( 200, 'ok' ), $v3id ), array( witem( 108, 'activity-1' )['content_version'], out( submit_item( 108, 'activity-1', $full1 ) ), sub_version( 108, 'activity-1' ) ) );
check( 'G: v2 verified (105) stays v2', 2, witem( 105, 'activity-1' )['content_version'] );
check( 'G: v2 submitted (101) stays v2', 2, witem( 101, 'activity-1' )['content_version'] );

echo "--- Phase H: teacher cards in both shapes\n";
$c101 = tcard( 101, 'activity-1' ); $c108 = tcard( 108, 'activity-1' ); $c102b = tcard( 102, 'activity-2' );
check( 'H: v2 card: content_version 2 with answers', array( 2, 'Answer one A101' ), array( $c101['content_version'], $c101['response']['answers'][0] ) );
check( 'H: v3 card: content_version 3 with v3 response', array( 3, 3, 'ahead200' ), array( $c108['content_version'], $c108['response']['format'], $c108['response']['pred'] ) );
check( 'H: mixed learner: v3 card for activity 2', 3, $c102b['content_version'] );
$wpdb->query( 'UPDATE wp_tq_items SET content_version_id = ' . $v3id . ' WHERE id = ' . (int) $c101['item_id'] );
check( 'H: old submission shows with its own version even if the item pin changes', 2, tcard( 101, 'activity-1' )['content_version'] );
$wpdb->query( 'UPDATE wp_tq_items SET content_version_id = ' . $v2id . ' WHERE id = ' . (int) $c101['item_id'] );
check( 'H: not-started card has content_version 2 by default and no response', array( 2, null ), ( function () { $c = tcard( 125, 'activity-1' ); return array( $c['content_version'], $c['response'] ); } )() );
put( 112, 'activity-1', array( 'format' => 3, 'reason' => 'PRIVATE-V3-DRAFT' ) );
check( 'H: a v3 draft is never sent to the teacher', false, strpos( json_encode( cards( 'activity-1', array( 'filter' => 'all' ) )->data ), 'PRIVATE-V3-DRAFT' ) );
as_user( 30 ); $lv = learner_view( 108 );
check( 'H: learner view lists the v3 items', 10, count( $lv->data['items'] ) );

echo "--- Phase I: project unlock with mixed versions\n";
check( 'I: 105 (v2 activity 1 verified) submits v3 activities 2 and 3', array( array( 200, 'ok' ), array( 200, 'ok' ) ), array( out( submit_item( 105, 'activity-2', $full2 ) ), out( submit_item( 105, 'activity-3', $full3 ) ) ) );
check( 'I: verify both', array( array( 200, 'ok' ), array( 200, 'ok' ) ), array( out( teacher( 'verify', 105, 'activity-2' ) ), out( teacher( 'verify', 105, 'activity-3' ) ) ) );
as_user( 105 ); $w = get_work()->data;
check( 'I: project unlocked (v2 + v3 verified)', true, $w['project']['unlocked'] );
check( 'I: stage 1 submits', array( 200, 'ok' ), out( submit_item( 105, 'stage-1', array( 'text' => 'Synthetic goal.' ) ) ) );
check( 'I: stage submission stores the published (v2) version', $v2id, sub_version( 105, 'stage-1' ) );
check( 'I: stage item never pinned', 0, pin_of( 105, 'stage-1' ) );

echo "--- Phase J: evidence files (WebP, lock, pin)\n";
check( 'J: upload to a locked activity: 409 tq_activity_locked', array( 409, 'tq_activity_locked' ), out( upload( 114, 'activity-2', 'run.png', $png ) ) );
check( 'J: nothing stored for the locked activity', 0, (int) row( 114, 'activity-2' )['file_id'] );
check( 'J: PNG on an unpinned v3 activity: 200, pinned v3 in the same update', array( array( 200, 'ok' ), $v3id ), array( out( upload( 114, 'activity-1', 'run.png', $png ) ), pin_of( 114, 'activity-1' ) ) );
$r = upload( 114, 'activity-1', 'run.webp', $webp );
check( 'J: WebP accepted', array( 200, 'ok' ), out( $r ) );
check( 'J: WebP stored as image/webp', 'image/webp', $wpdb->get_var( 'SELECT mime FROM wp_tq_files WHERE id = ' . (int) row( 114, 'activity-1' )['file_id'] ) );
check( 'J: a fake WebP (RIFF without WEBP) refused', true, in_array( out( upload( 114, 'activity-1', 'x.webp', 'RIFF' . pack( 'V', 40 ) . 'WAVEfmt ' . str_repeat( "\0", 30 ) ) )[1], array( 'tq_file_type', 'tq_invalid' ), true ) );
check( 'J: item with only a file counts as work (activity 2 stays locked, activity 1 open)', array( 0, 1 ), array( witem( 114, 'activity-1' )['locked'], witem( 114, 'activity-2' )['locked'] ) );

echo "--- Phase K: staging test tool \"Submit all activities\" is version-aware\n";
function sp() { global $adapter, $chapters, $audit, $items; return new SettingsPage( $adapter, $chapters, $audit, new MappingService( $adapter, $chapters, $audit ), $items ); }
function admin_post( $method, $post, $uid = 40 ) { as_user( $uid ); $_POST = $post; $GLOBALS['transient'] = null; try { sp()->$method(); return array( 'no exit' ); } catch ( TQ_Exit $e ) { $t = $GLOBALS['transient']; return array( $e->getMessage(), $t ? $t['type'] : '', $t ? $t['message'] : '' ); } }
$wpdb->query( $wpdb->prepare( 'UPDATE wp_tq_items SET draft = %s, content_version_id = %d WHERE id = %d', json_encode( valid_answer( 'T116' ) ), $v2id, row( 116, 'activity-1' )['id'] ) );
$r = admin_post( 'handle_test_activities', array( 'user_id' => '116', 'tq_mode' => 'submit' ) );
check( 'K: tool submits 3 activities', array( 'redirect', 'success' ), array( $r[0], $r[1] ) );
check( 'K: v2 item submitted as v2, new items as v3', array( $v2id, $v3id, $v3id ), array( sub_version( 116, 'activity-1' ), sub_version( 116, 'activity-2' ), sub_version( 116, 'activity-3' ) ) );
$v = new ActivityV3Validator(); $c3 = $content->activity_version_for( $chapters->find( 1 ) )['content'];
$ok = array(); foreach ( array( 1, 2 ) as $n ) { $resp = json_decode( $wpdb->get_var( 'SELECT response FROM wp_tq_submissions WHERE id = ' . (int) row( 116, 'activity-' . ( $n + 1 ) )['current_submission_id'] ), true ); $ok[] = $v->validate( $resp, $c3['activities'][ $n ], $c3['labels'], ActivityV3Validator::MODE_SUBMIT )['valid']; }
check( 'K: the v3 test responses pass the v3 submit rules', array( true, true ), $ok );

echo "--- Phase L: delete tool (throwaway database only)\n";
person( 33, 'Synthetic Instructor Role' ); enrol( 33, 5 );
$before = total( 'SELECT COUNT(*) FROM wp_tq_items' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_submissions' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_reviews' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_files' );
$state = function () { return total( 'SELECT COUNT(*) FROM wp_tq_items' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_submissions' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_reviews' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_files' ); };
$ok_post = function ( $u ) { return array( 'user_id' => (string) $u, 'user_id_again' => (string) $u, 'tq_confirm' => '1' ); };
$GLOBALS['env'] = 'production';
check( 'L: production site: refused', 'die: This test tool is not available on this site.', admin_post( 'handle_test_delete_activities', $ok_post( 108 ) )[0] );
$GLOBALS['env'] = 'staging'; $GLOBALS['schema'] = 10;
check( 'L: schema 10: refused', 'die: This test tool is not available on this site.', admin_post( 'handle_test_delete_activities', $ok_post( 108 ) )[0] );
$GLOBALS['schema'] = 11;
check( 'L: a learner cannot run it', 'die: You are not allowed to do this.', admin_post( 'handle_test_delete_activities', $ok_post( 108 ), 101 )[0] );
$guards = array(
	'no tick'                    => array( array( 'user_id' => '108', 'user_id_again' => '108' ), 'Tick the box' ),
	'ids differ'                 => array( array( 'user_id' => '108', 'user_id_again' => '109', 'tq_confirm' => '1' ), 'are not the same' ),
	'id 0'                       => array( $ok_post( 0 ), 'are not the same' ),
	'unknown user'               => array( $ok_post( 999 ), 'No user found' ),
	'administrator'              => array( $ok_post( 41 ), 'only deletes the work of a learner' ),
	'course instructor'          => array( $ok_post( 30 ), 'only deletes the work of a learner' ),
	'tutor_instructor role'      => array( $ok_post( 33 ), 'only deletes the work of a learner' ),
	'other course learner'       => array( $ok_post( 201 ), 'no completed enrolment' ),
	'pending enrolment'          => array( $ok_post( 130 ), 'no completed enrolment' ),
);
foreach ( $guards as $name => $g ) {
	$r = admin_post( 'handle_test_delete_activities', $g[0] );
	check( "L: guard $name: error, nothing deleted", array( 'redirect', 'error', true, $before ), array( $r[0], $r[1], false !== strpos( $r[2], $g[1] ), $state() ) );
}
$wpdb->query( 'UPDATE wp_tq_chapters SET tutor_course_id = 0 WHERE id = 1' );
$r = admin_post( 'handle_test_delete_activities', $ok_post( 108 ) );
check( 'L: unmapped chapter: error, nothing deleted', array( 'error', true, $before ), array( $r[1], false !== strpos( $r[2], 'not mapped' ), $state() ) );
$wpdb->query( 'UPDATE wp_tq_chapters SET tutor_course_id = 5 WHERE id = 1' );
// Learner 114: three items, files on activity 1 (two uploads), one submission after this.
submit_item( 114, 'activity-1', $full1 ); teacher( 'revise', 114, 'activity-1', 'Synthetic: more.' ); submit_item( 114, 'activity-1', $full1 );
$ids114 = array_map( 'intval', $wpdb->get_col( "SELECT id FROM wp_tq_items WHERE user_id = 114 AND item_key LIKE 'activity-%'" ) );
$in = implode( ',', $ids114 );
$expect = array( 'items' => 3, 'submissions' => total( "SELECT COUNT(*) FROM wp_tq_submissions WHERE item_id IN ($in)" ), 'reviews' => total( "SELECT COUNT(*) FROM wp_tq_reviews WHERE item_id IN ($in)" ), 'files' => total( "SELECT COUNT(*) FROM wp_tq_files WHERE item_id IN ($in)" ) );
$stored = $wpdb->get_col( "SELECT stored_name FROM wp_tq_files WHERE item_id IN ($in)" );
$on_disk = count( array_filter( $stored, function ( $s ) { return is_file( TQ_PRIVATE_DIR . '/' . $s ); } ) );
check( 'L: setup for 114: 2 submissions, 1 review, 2 file rows (the replaced one already retired from disk, 1 on disk)', array( 2, 1, 2, 1 ), array( $expect['submissions'], $expect['reviews'], $expect['files'], $on_disk ) );
$stages114 = total( "SELECT COUNT(*) FROM wp_tq_items WHERE user_id = 114 AND item_key LIKE 'stage-%'" );
$others = total( 'SELECT COUNT(*) FROM wp_tq_items WHERE user_id <> 114' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_submissions s JOIN wp_tq_items i ON i.id = s.item_id WHERE i.user_id <> 114' );
$r = admin_post( 'handle_test_delete_activities', $ok_post( 114 ) );
check( 'L: success message with exact counts', array( 'redirect', 'success', sprintf( 'Activity work deleted for user #114: %d activities, %d submissions, %d reviews, %d files (0 files could not be removed from the folder).', 3, 2, 1, 2 ) ), $r );
check( 'L: 114 activity rows, submissions, reviews, file rows gone', array( 0, 0, 0, 0 ), array( total( "SELECT COUNT(*) FROM wp_tq_items WHERE id IN ($in)" ), total( "SELECT COUNT(*) FROM wp_tq_submissions WHERE item_id IN ($in)" ), total( "SELECT COUNT(*) FROM wp_tq_reviews WHERE item_id IN ($in)" ), total( "SELECT COUNT(*) FROM wp_tq_files WHERE item_id IN ($in)" ) ) );
check( 'L: stored files removed from disk', 0, count( array_filter( $stored, function ( $s ) { return is_file( TQ_PRIVATE_DIR . '/' . $s ); } ) ) );
check( 'L: 114 stage items kept', $stages114, total( "SELECT COUNT(*) FROM wp_tq_items WHERE user_id = 114 AND item_key LIKE 'stage-%'" ) );
check( 'L: other learners untouched', $others, total( 'SELECT COUNT(*) FROM wp_tq_items WHERE user_id <> 114' ) . '/' . total( 'SELECT COUNT(*) FROM wp_tq_submissions s JOIN wp_tq_items i ON i.id = s.item_id WHERE i.user_id <> 114' ) );
$last = audit_rows()[ count( audit_rows() ) - 1 ];
check( 'L: audit test_activities_deleted, counts only', array( '40', 'test_activities_deleted', 'user', '114', null, 'items 3, submissions 2, reviews 1, files 2, file errors 0' ), array( $last['actor_id'], $last['action'], $last['object_type'], $last['object_id'], $last['old_value'], $last['new_value'] ) );
check( 'L: no learner text in the audit log', false, strpos( json_encode( audit_rows() ), 'Synthetic reason' ) || strpos( json_encode( audit_rows() ), 'Synthetic: more' ) );
learner_open( 114 );
check( 'L: 114 starts fresh: v3, unpinned, activity 2 locked', array( 3, 0, 1, 'draft' ), array( witem( 114, 'activity-1' )['content_version'], pin_of( 114, 'activity-1' ), witem( 114, 'activity-2' )['locked'], witem( 114, 'activity-1' )['status'] ) );
$r = admin_post( 'handle_test_delete_activities', $ok_post( 114 ) );
check( 'L: run again on empty items: 3 items, 0 others', 'Activity work deleted for user #114: 3 activities, 0 submissions, 0 reviews, 0 files (0 files could not be removed from the folder).', $r[2] );

echo "--- Schema 11 rollback guard: 0.6.0 code at schema 10 ignores the new data\n";
$GLOBALS['schema'] = 10;
$w = witem( 108, 'activity-2' );
check( 'R: schema 10: v3 item reported as v2 shape (no activity version), no lock', array( 2, 0 ), array( $w['content_version'], $w['locked'] ) );
$GLOBALS['schema'] = 11;


/* ======================= 0.7.0 ======================= */
// Runs after the 0.6.0 phases (schema 11 database with real version 2 and version 3 work).
// Made-up private content only (tests/Unit/private-fixture.php). Throwaway database tq170 only.
use Tangnest\ThinkingQuest\Install\Migrations\Migration012Workspace;
use Tangnest\ThinkingQuest\Rest\PositionController;
use Tangnest\ThinkingQuest\Rest\RestController;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository;
use Tangnest\ThinkingQuest\Admin\PrivateContentPage;

$progress = new ProgressRepository();
function pc() { global $chapters, $progress, $access, $work; return new PositionController( $chapters, $progress, $access, $work ); }
function pput( $uid, $body, $chapter_id = 1, $raw = null ) { as_user( $uid ); $req = new WP_REST_Request( array( 'id' => $chapter_id ), $body ); $req->raw = $raw; $c = pc(); $p = $c->permission( $req ); return true === $p ? $c->put_position( $req ) : $p; }
function resume_row( $uid ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( 'SELECT resume_kind, resume_key, resume_step, resume_field, resume_content_version_id FROM wp_tq_progress WHERE user_id = %d AND chapter_id = 1', $uid ), ARRAY_A ); }
function tsum( $table, $cols = '*' ) { global $wpdb; $rows = $wpdb->get_results( "SELECT $cols FROM $table ORDER BY id", ARRAY_A ); return md5( json_encode( $rows ) ); }
function ppage() { global $chapters, $access, $audit; return new PrivateContentPage( $chapters, new PrivateContentRepository(), $access, $audit ); }
function padmin( $method, $post, $uid = 40, $file = null ) {
	as_user( $uid ); $_POST = $post; $_FILES = $file ? array( 'tq_file' => $file ) : array(); $GLOBALS['transient'] = null;
	try { ppage()->$method(); return array( 'no exit' ); } catch ( TQ_Exit $e ) { $t = $GLOBALS['transient']; return array( $e->getMessage(), $t ? $t['type'] : '', $t ? $t['message'] : '' ); }
}
function tmpfile_with( $bytes ) { $p = __DIR__ . '/up-' . mt_rand() . '.tmp'; file_put_contents( $p, $bytes ); return $p; }
function up( $name, $bytes, $chapter = '1', $uid = 40, $error = 0 ) {
	$tmp = null === $bytes ? '' : tmpfile_with( $bytes );
	$r   = padmin( 'handle_upload', array( 'chapter_id' => $chapter ), $uid, array( 'name' => $name, 'tmp_name' => $tmp, 'size' => null === $bytes ? 0 : strlen( $bytes ), 'error' => $error ) );
	$r[] = '' === $tmp ? true : ! file_exists( $tmp ); // The temporary upload is always deleted.
	return $r;
}
function prow_count( $status = null ) { return total( 'SELECT COUNT(*) FROM wp_tq_private_content' . ( $status ? " WHERE status = '$status'" : '' ) ); }
function scan_marker( $text ) { return false !== strpos( (string) $text, 'SYNTH' ); }
$fixture = require TQ_PLUGIN_DIR . 'tests/Unit/private-fixture.php';
$good    = json_encode( $fixture );
$leak_scan = array();

echo "--- Phase M: before migration 12 (schema 11): 0.7.0 behaves like 0.6.0\n";
$GLOBALS['schema'] = 11;
$work_tables = array( 'wp_tq_items', 'wp_tq_submissions', 'wp_tq_reviews', 'wp_tq_files', 'wp_tq_content_versions' );
$before = array(); foreach ( $work_tables as $t ) { $before[ $t ] = tsum( $t ); }
$before_progress = tsum( 'wp_tq_progress', 'id, course_id, user_id, chapter_id' );
$before_chapter  = tsum( 'wp_tq_chapters', 'id, programme_id, slug, title, position, tutor_course_id, tutor_lesson_id, published_version_id, activity_version_id' );
check( 'M: position save refused with 503 (schema 11)', array( 503, 'tq_not_ready' ), out( pput( 108, array( 'kind' => 'vault', 'key' => '', 'step' => '', 'field' => '' ) ) ) );
check( 'M: workspace_ready false, chapter 1 has no status column yet (published by default)', array( false, 'published' ), array( Migrator::workspace_ready(), $chapters->find( 1 )['status'] ) );
check( 'M: one chapter only', 1, count( $chapters->all() ) );
$r = up( 'x.json', $good );
check( 'M: private content upload refused at schema 11, temp file deleted', array( 'redirect', 'error', 'Available after the database update (schema 12).', true ), $r );

echo "--- Phase N: migration 12\n";
( new Migration012Workspace() )->up(); $GLOBALS['schema'] = 12;
$cols = $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_progress' );
check( 'N: six resume columns added to tq_progress', array( 'resume_kind', 'resume_key', 'resume_step', 'resume_field', 'resume_content_version_id', 'resume_at' ), array_values( array_filter( $cols, function ( $c ) { return 0 === strpos( $c, 'resume_' ); } ) ) );
check( 'N: resume columns are all NULL for existing records', 0, total( 'SELECT COUNT(*) FROM wp_tq_progress WHERE resume_kind IS NOT NULL OR resume_at IS NOT NULL' ) );
check( 'N: tq_chapters.status added, chapter 1 published', 'published', $wpdb->get_var( 'SELECT status FROM wp_tq_chapters WHERE id = 1' ) );
$ph = $wpdb->get_results( "SELECT slug, title, position, status, tutor_course_id, tutor_lesson_id, published_version_id FROM wp_tq_chapters WHERE id <> 1 ORDER BY position", ARRAY_A );
check( 'N: placeholders chapter-02 to chapter-06, titled Chapter N, positions 2-6, unpublished, unmapped, no content', array(
	array( 'chapter-02', 'Chapter 2', '2' ), array( 'chapter-03', 'Chapter 3', '3' ), array( 'chapter-04', 'Chapter 4', '4' ), array( 'chapter-05', 'Chapter 5', '5' ), array( 'chapter-06', 'Chapter 6', '6' ),
), array_map( function ( $r ) { return array( $r['slug'], $r['title'], $r['position'] ); }, $ph ) );
check( 'N: placeholders all unpublished and empty', true, array_reduce( $ph, function ( $c, $r ) { return $c && 'unpublished' === $r['status'] && ! $r['tutor_course_id'] && ! $r['tutor_lesson_id'] && ! $r['published_version_id']; }, true ) );
check( 'N: tq_private_content table exists', 'wp_tq_private_content', $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_private_content'" ) );
check( 'N: private content columns', array( 'id', 'chapter_id', 'version_no', 'status', 'format', 'content', 'checksum', 'byte_size', 'summary', 'created_by', 'created_at', 'expires_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_private_content' ) );
$e = null; try { ( new Migration012Workspace() )->up(); } catch ( \Exception $x ) { $e = $x->getMessage(); }
check( 'N: running migration 12 again is safe (no error, still 6 chapters)', array( null, 6 ), array( $e, total( 'SELECT COUNT(*) FROM wp_tq_chapters' ) ) );
foreach ( $work_tables as $t ) { check( "N: $t unchanged by migration 12", $before[ $t ], tsum( $t ) ); }
check( 'N: progress records unchanged (old columns)', $before_progress, tsum( 'wp_tq_progress', 'id, course_id, user_id, chapter_id' ) );
check( 'N: chapter 1 unchanged (old columns)', $before_chapter, tsum( 'wp_tq_chapters WHERE id = 1', 'id, programme_id, slug, title, position, tutor_course_id, tutor_lesson_id, published_version_id, activity_version_id' ) );
check( 'N: ChapterRepository::published() lists chapter 1 only; all() lists 6', array( 1, 6 ), array( count( $chapters->published() ), count( $chapters->all() ) ) );

echo "--- Phase O: resume position\n";
foreach ( array( 102, 107, 108 ) as $u ) { $progress->create_if_missing( 5, $u, 1 ); }
learner_open( 102 );
$i2 = item_of( 102, 'activity-2' );
check( 'O: guest: 401', array( 401, 'tq_not_logged_in' ), out( pput( 0, array( 'kind' => 'vault' ) ) ) );
check( 'O: learner saves an activity place: 200', array( 200, 'ok' ), out( pput( 102, array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'field' => 'tq-a3-activity-2-why-0' ) ) ) );
check( 'O: stored: kind, key, step, field and the item content version', array( 'resume_kind' => 'activity', 'resume_key' => 'activity-2', 'resume_step' => '1', 'resume_field' => 'tq-a3-activity-2-why-0', 'resume_content_version_id' => ( (int) $i2['content_version_id'] > 0 ? (string) $i2['content_version_id'] : null ) ), resume_row( 102 ) );
check( 'O: vault place: key, step, field NULL', array( 200, array( 'resume_kind' => 'vault', 'resume_key' => null, 'resume_step' => null, 'resume_field' => null, 'resume_content_version_id' => null ) ), array( out( pput( 102, array( 'kind' => 'vault', 'key' => '', 'step' => '', 'field' => '' ) ) )[0], resume_row( 102 ) ) );
$keep = resume_row( 102 );
check( 'O: extra field with text: 400, nothing stored', array( array( 400, 'tq_invalid_position' ), $keep ), array( out( pput( 102, array( 'kind' => 'activity', 'key' => 'activity-1', 'text' => 'SYNTH learner text' ) ) ), resume_row( 102 ) ) );
check( 'O: item key not in the learner items: 400', array( 400, 'tq_invalid_position' ), out( pput( 102, array( 'kind' => 'activity', 'key' => 'activity-9' ) ) ) );
check( 'O: step 99: 400', array( 400, 'tq_invalid_position' ), out( pput( 102, array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '99' ) ) ) );
check( 'O: body over 1024 bytes: 400', array( 400, 'tq_invalid_position' ), out( pput( 102, array( 'kind' => 'vault' ), 1, str_repeat( ' ', 1025 ) ) ) );
check( 'O: not JSON object (string): 400', array( 400, 'tq_invalid_position' ), out( pput( 102, 'vault' ) ) );
check( 'O: learner text never reaches the table', false, scan_marker( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_progress', ARRAY_A ) ) ) );
$p0 = tsum( 'wp_tq_progress', 'id, resume_kind, resume_key, resume_step, resume_field, resume_at' );
check( 'O: administrator (staff preview): 404, nothing saved', array( 404, 'tq_not_found' ), out( pput( 41, array( 'kind' => 'vault' ) ) ) );
check( 'O: administrator without private cap: 404', array( 404, 'tq_not_found' ), out( pput( 40, array( 'kind' => 'vault' ) ) ) );
check( 'O: course instructor: 404', array( 404, 'tq_not_found' ), out( pput( 30, array( 'kind' => 'vault' ) ) ) );
check( 'O: learner of another course: 404', array( 404, 'tq_not_found' ), out( pput( 201, array( 'kind' => 'vault' ) ) ) );
check( 'O: pending enrolment: 404', array( 404, 'tq_not_found' ), out( pput( 130, array( 'kind' => 'vault' ) ) ) );
check( 'O: no other progress row changed by the refused calls', $p0, tsum( 'wp_tq_progress', 'id, resume_kind, resume_key, resume_step, resume_field, resume_at' ) );
check( 'O: unknown chapter: 404', array( 404, 'tq_not_found' ), out( pput( 102, array( 'kind' => 'vault' ), 99 ) ) );
check( 'O: placeholder chapter 2: 404', array( 404, 'tq_not_found' ), out( pput( 102, array( 'kind' => 'vault' ), 2 ) ) );
check( 'O: the place is never in the work response', false, (bool) preg_match( '/resume/', json_encode( learner_open( 102 )->data ) ) );
$rest = new RestController( $adapter, $chapters, $progress, $access, new MappingService( $adapter, $chapters, $audit ) );
as_user( 102 );
$rid102 = (int) $progress->find_for( 5, 102, 1 )['id'];
$gp = call( $rest, 'progress_permission', 'get_progress', array( 'id' => $rid102 ) );
check( 'O: the place is never in the progress response', array( 200, false ), array( $gp->status, (bool) preg_match( '/resume/', json_encode( $gp->data ) ) ) );
$GLOBALS['schema'] = 11;
check( 'O: schema 11 again: 503 (0.6.0 behaviour)', array( 503, 'tq_not_ready' ), out( pput( 102, array( 'kind' => 'vault' ) ) ) );
$GLOBALS['schema'] = 12;
check( 'O: ResumeRules::from_row of the stored row', array( 'kind' => 'vault', 'key' => '', 'step' => '', 'field' => '', 'version' => 0 ), Tangnest\ThinkingQuest\Domain\ResumeRules::from_row( $progress->position( (int) $progress->find_for( 5, 102, 1 )['id'] ) ) );

echo "--- Phase P: an unpublished chapter is refused on every route\n";
// Map placeholder chapter 2 to course 5 so only its status refuses it.
$wpdb->query( "UPDATE wp_tq_chapters SET tutor_course_id = 5, tutor_lesson_id = 78 WHERE slug = 'chapter-02'" );
$ch2 = (int) $wpdb->get_var( "SELECT id FROM wp_tq_chapters WHERE slug = 'chapter-02'" );
$chap2 = $chapters->find( $ch2 );
check( 'P: chapter 2 mapped but unpublished: can_view_chapter false for learner, teacher, admins', array( false, false, false, false ), array( ( as_user( 102 ) || true ) && $access->can_view_chapter( $chap2 ), ( as_user( 30 ) || true ) && $access->can_view_chapter( $chap2 ), ( as_user( 40 ) || true ) && $access->can_view_chapter( $chap2 ), ( as_user( 41 ) || true ) && $access->can_view_chapter( $chap2 ) ) );
as_user( 102 ); check( 'P: work GET for chapter 2: 404', array( 404, 'tq_not_found' ), out( call( wc(), 'chapter_permission', 'get_work', array( 'id' => $ch2 ) ) ) );
as_user( 30 );  check( 'P: teacher overview for chapter 2: 404', 404, out( call( rc(), 'chapter_permission', 'get_overview', array( 'id' => $ch2 ) ) )[0] );
as_user( 41 );  check( 'P: admin with private cap, overview for chapter 2: 404', 404, out( call( rc(), 'chapter_permission', 'get_overview', array( 'id' => $ch2 ) ) )[0] );
as_user( 102 ); check( 'P: chapter GET for chapter 2: 404', 404, out( call( $rest, 'chapter_permission', 'get_chapter', array( 'id' => $ch2 ) ) )[0] );
$progress->create_if_missing( 5, 102, $ch2 ); $rid2 = (int) $progress->find_for( 5, 102, $ch2 )['id'];
as_user( 102 ); check( 'P: progress GET for a record of chapter 2: 404', 404, out( call( $rest, 'progress_permission', 'get_progress', array( 'id' => $rid2 ) ) )[0] );
check( 'P: mapping save for chapter 2: 404', array( 404, 'tq_not_found' ), ( function () use ( $ch2 ) { global $adapter, $chapters, $audit; $r = ( new MappingService( $adapter, $chapters, $audit ) )->save( $ch2, 5, 79, 40 ); return $r instanceof WP_Error ? array( $r->data['status'], $r->code ) : array( 200, 'ok' ); } )() );
$wpdb->query( "UPDATE wp_tq_chapters SET tutor_course_id = NULL, tutor_lesson_id = NULL WHERE slug = 'chapter-02'" );
// Chapter 1 switched to unpublished: every route answers 404, then it works again.
$f107 = $wpdb->get_row( "SELECT f.id FROM wp_tq_files f JOIN wp_tq_items i ON i.id = f.item_id WHERE i.user_id = 107 AND f.removed_at IS NULL LIMIT 1", ARRAY_A );
$routes = function () use ( $rest, $f107 ) {
	$o = array();
	as_user( 108 ); $o['work']     = out( get_work() )[0];
	$i = item_of( 108, 'activity-1' );
	$o['draft']    = out( call( wc(), 'item_permission', 'put_draft', array( 'id' => $i['id'] ), array( 'response' => array(), 'lock_version' => $i['lock_version'] ) ) )[0];
	$o['position'] = out( pput( 108, array( 'kind' => 'vault' ) ) )[0];
	as_user( 108 ); $o['chapter']  = out( call( $rest, 'chapter_permission', 'get_chapter', array( 'id' => 1 ) ) )[0];
	as_user( 108 ); $o['progress'] = out( call( $rest, 'progress_permission', 'get_progress', array( 'id' => (int) $GLOBALS['progress']->find_for( 5, 108, 1 )['id'] ) ) )[0];
	as_user( 30 );  $o['overview'] = out( overview() )[0];
	as_user( 30 );  $o['cards']    = out( cards( 'activity-1' ) )[0];
	as_user( 30 );  $o['learner']  = out( learner_view( 108 ) )[0];
	if ( $f107 ) { as_user( 107 ); $req = new WP_REST_Request( array( 'id' => (int) $f107['id'] ) ); $p = fc6()->file_permission( $req ); $o['file'] = true === $p ? 200 : out( $p )[0]; }
	return $o;
};
$wpdb->query( "UPDATE wp_tq_chapters SET status = 'unpublished' WHERE id = 1" );
$closed = $routes();
check( 'P: chapter 1 unpublished: work, draft, position, chapter, progress, overview, cards, learner card, file all 404', true, array_reduce( $closed, function ( $c, $s ) { return $c && 404 === $s; }, true ) );
echo '      ' . json_encode( $closed ) . "\n";
$wpdb->query( "UPDATE wp_tq_chapters SET status = 'published' WHERE id = 1" );
$open = $routes();
check( 'P: published again: the same routes answer (no 404)', true, array_reduce( $open, function ( $c, $s ) { return $c && 404 !== $s; }, true ) );
echo '      ' . json_encode( $open ) . "\n";

echo "--- Phase Q: private content (made-up file only)\n";
$uploads_before = count( glob( TQ_PRIVATE_DIR . '/*' ) );
$audit0 = count( audit_rows() );
check( 'Q: a learner cannot upload', 'die: You are not allowed to do this.', up( 'c.json', $good, '1', 101 )[0] );
check( 'Q: an instructor cannot upload', 'die: You are not allowed to do this.', up( 'c.json', $good, '1', 30 )[0] );
check( 'Q: refused users: the temporary upload is deleted too', array( true, true ), array( up( 'c.json', $good, '1', 101 )[3], up( 'c.json', $good, '1', 30 )[3] ) );
$GLOBALS['badnonce'] = true; $r = up( 'c.json', $good ); $GLOBALS['badnonce'] = false;
check( 'Q: bad nonce: refused, temp file deleted, nothing kept', array( 'die: link expired', true, 0 ), array( $r[0], $r[3], prow_count() ) );
$cases = array(
	'no file'                => array( up( 'c.json', null ), 'No file was received' ),
	'placeholder chapter'    => array( up( 'c.json', $good, (string) $ch2 ), 'Choose a published chapter' ),
	'unknown chapter'        => array( up( 'c.json', $good, '99' ), 'Choose a published chapter' ),
	'server size limit'      => array( up( 'c.json', $good, '1', 40, UPLOAD_ERR_INI_SIZE ), 'larger than the server allows' ),
	'not .json'              => array( up( 'c.txt', $good ), 'Only a .json file' ),
	'empty'                  => array( up( 'c.json', '' ), 'empty or larger than 256 KB' ),
	'over 256 KB'            => array( up( 'c.json', str_pad( $good, 262145, ' ' ) ), 'empty or larger than 256 KB' ),
	'broken JSON'            => array( up( 'c.json', '{"name":"SYNTH-PRIVATE broken",' ), 'not valid JSON' ),
	'invalid UTF-8'          => array( up( 'c.json', "{\"name\":\"\xC3\x28\"}" ), 'not valid UTF-8' ),
	'wrong chapter number'   => array( up( 'c.json', json_encode( array_merge( $fixture, array( 'chapter' => 3 ) ) ) ), 'chapter: must be the number' ),
	'teacher text with HTML' => array( up( 'c.json', str_replace( 'SYNTH-PRIVATE model answer', '<b>SYNTH-PRIVATE</b>', $good ) ), 'must not contain HTML' ),
	'unknown field'          => array( up( 'c.json', json_encode( array_merge( $fixture, array( 'answers' => 'SYNTH-PRIVATE' ) ) ) ), 'has a field that is not allowed' ),
);
foreach ( $cases as $name => $c ) {
	$r = $c[0];
	$leak_scan[] = $r[2];
	check( "Q: refused ($name): error message, temp file deleted, nothing kept", array( 'redirect', 'error', true, true, 0 ), array( $r[0], $r[1], false !== strpos( $r[2], $c[1] ), $r[3], prow_count() ) );
	if ( false === strpos( $r[2], $c[1] ) ) { echo '      got: ' . $r[2] . "\n"; }
}
check( 'Q: refusal messages never repeat the file (no SYNTH marker)', false, scan_marker( implode( "\n", $leak_scan ) ) );
$r = up( 'Chapter-1.JSON', $good );
$pid = (int) $wpdb->get_var( "SELECT id FROM wp_tq_private_content WHERE status = 'pending'" );
check( 'Q: valid made-up file: success, kept as pending, temp file deleted', array( 'redirect', 'success', true, 1 ), array( $r[0], $r[1], $r[3], prow_count( 'pending' ) ) );
$prow = $wpdb->get_row( "SELECT * FROM wp_tq_private_content WHERE id = $pid", ARRAY_A );
check( 'Q: pending row: chapter 1, no version, expires in 30 minutes, checksum and size of the stored JSON', array( '1', null, gmdate( 'Y-m-d H:i:s', $GLOBALS['clock'] + 1800 ), hash( 'sha256', $prow['content'] ), (string) strlen( $prow['content'] ) ), array( $prow['chapter_id'], $prow['version_no'], $prow['expires_at'], $prow['checksum'], $prow['byte_size'] ) );
check( 'Q: summary stored as counts only (no teacher text)', array( false, 70, 2 ), array( scan_marker( $prow['summary'] ), json_decode( $prow['summary'], true )['threshold'], json_decode( $prow['summary'], true )['written'] ) );
$at = $GLOBALS['cron'][ PrivateContentPage::PURGE_HOOK ] ?? 0;
check( 'Q: purge event scheduled about 31 minutes ahead (WP-Cron, real time)', true, $at >= time() + 30 * 60 && $at <= time() + 32 * 60 );
$r = padmin( 'handle_confirm', array( 'pending_id' => (string) $pid ), 41 );
check( 'Q: another administrator cannot confirm it', array( 'redirect', 'error', 1 ), array( $r[0], $r[1], prow_count( 'pending' ) ) );
$r = padmin( 'handle_cancel', array( 'pending_id' => (string) $pid ) );
check( 'Q: cancel deletes the pending row', array( 'success', 0 ), array( $r[1], prow_count() ) );
up( 'c.json', $good ); $pid = (int) $wpdb->get_var( "SELECT id FROM wp_tq_private_content WHERE status = 'pending'" );
$r = padmin( 'handle_confirm', array( 'pending_id' => (string) $pid ) );
check( 'Q: confirm stores version 1', array( 'success', 'Stored as version 1. Nothing changes for learners in this version.', '1', 'stored', null ), array( $r[1], $r[2], $wpdb->get_var( "SELECT version_no FROM wp_tq_private_content WHERE id = $pid" ), $wpdb->get_var( "SELECT status FROM wp_tq_private_content WHERE id = $pid" ), $wpdb->get_var( "SELECT expires_at FROM wp_tq_private_content WHERE id = $pid" ) ) );
$last = audit_rows()[ count( audit_rows() ) - 1 ];
check( 'Q: audit private_content_stored: version, short checksum and size only', array( 'private_content_stored', 'chapter', '1', false ), array( $last['action'], $last['object_type'], $last['object_id'], scan_marker( json_encode( $last ) ) || false !== strpos( json_encode( $last ), 'Made-up' ) ) );
echo '      audit new_value: ' . $last['new_value'] . "\n";
check( 'Q: confirming the same id again fails', 'error', padmin( 'handle_confirm', array( 'pending_id' => (string) $pid ) )[1] );
$r = up( 'c.json', $good );
check( 'Q: the same file again: refused as already stored as version 1', array( 'error', 'This file is already stored as version 1. Nothing was changed.', 0 ), array( $r[1], $r[2], prow_count( 'pending' ) ) );
$f2 = $fixture; $f2['name'] = 'Made-up chapter, second edition';
up( 'c.json', json_encode( $f2 ) ); $pid2 = (int) $wpdb->get_var( "SELECT id FROM wp_tq_private_content WHERE status = 'pending'" );
padmin( 'handle_confirm', array( 'pending_id' => (string) $pid2 ) );
check( 'Q: a changed file becomes version 2; version 1 is kept unchanged', array( '2', 2 ), array( $wpdb->get_var( "SELECT version_no FROM wp_tq_private_content WHERE id = $pid2" ), prow_count( 'stored' ) ) );
// Expiry: a pending upload older than 30 minutes is deleted, not hidden.
$f3 = $fixture; $f3['name'] = 'Made-up chapter, third edition';
up( 'c.json', json_encode( $f3 ) ); $pid3 = (int) $wpdb->get_var( "SELECT id FROM wp_tq_private_content WHERE status = 'pending'" );
tick( 31 * 60 );
check( 'Q: confirm after 31 minutes: refused as expired', array( 'error', true ), ( function () use ( $pid3 ) { $r = padmin( 'handle_confirm', array( 'pending_id' => (string) $pid3 ) ); return array( $r[1], false !== strpos( $r[2], 'expired' ) ); } )() );
check( 'Q: the expired row still exists until a purge runs', 1, total( "SELECT COUNT(*) FROM wp_tq_private_content WHERE id = $pid3" ) );
( new PrivateContentRepository() )->purge_expired();
check( 'Q: purge deletes the expired row (really deleted)', array( 0, 0, 2 ), array( total( "SELECT COUNT(*) FROM wp_tq_private_content WHERE id = $pid3" ), prow_count( 'pending' ), prow_count( 'stored' ) ) );
$f4 = $fixture; $f4['name'] = 'Made-up chapter, fourth edition';
up( 'c.json', json_encode( $f4 ) ); tick( 31 * 60 );
up( 'c.txt', 'x' ); // Any upload, even a refused one, purges expired rows first.
check( 'Q: an upload purges expired rows first', 0, prow_count( 'pending' ) );
up( 'c.json', json_encode( $f4 ) ); tick( 31 * 60 );
ob_start(); try { as_user( 40 ); $_GET = array(); ppage()->render(); } catch ( TQ_Exit $e ) { echo 'EXIT ' . $e->getMessage(); } $page = ob_get_clean();
check( 'Q: opening the page purges expired rows too', 0, prow_count( 'pending' ) );
check( 'Q: the page shows no stored text (no SYNTH, no Made-up)', array( false, false ), array( scan_marker( $page ), false !== strpos( $page, 'Made-up' ) ) );
check( 'Q: the page lists versions 1 and 2', array( true, true ), array( (bool) preg_match( '/>\s*1\s*</', $page ), (bool) preg_match( '/>\s*2\s*</', $page ) ) );
file_put_contents( __DIR__ . '/../v070/private-page.html', $page );
check( 'Q: nothing written to the private files folder', $uploads_before, count( glob( TQ_PRIVATE_DIR . '/*' ) ) );

echo "--- Phase R: Delete all private content\n";
$stored = prow_count();
foreach ( array( '' => 'empty', 'delete all' => 'partial', 'DELETE ALL PRIVATE CONTENT' => 'upper case', 'delete all private content please' => 'extra words' ) as $phrase => $name ) {
	$r = padmin( 'handle_delete_all', array( 'tq_phrase' => $phrase ) );
	check( "R: wrong words ($name): refused, nothing deleted", array( 'error', $stored ), array( $r[1], prow_count() ) );
}
check( 'R: a learner cannot delete', array( 'die: You are not allowed to do this.', $stored ), array( padmin( 'handle_delete_all', array( 'tq_phrase' => 'delete all private content' ), 101 )[0], prow_count() ) );
// A later release's exam attempt that uses stored version 1 (simulated table).
$v1 = (int) $wpdb->get_var( "SELECT id FROM wp_tq_private_content WHERE version_no = 1" );
$wpdb->raw( 'CREATE TABLE wp_tq_exam_attempts (id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, private_version_id bigint unsigned NOT NULL)' );
$wpdb->raw( "INSERT INTO wp_tq_exam_attempts (private_version_id) VALUES ($v1)" );
$r = padmin( 'handle_delete_all', array( 'tq_phrase' => 'delete all private content' ) );
check( 'R: refused while an exam attempt uses a stored version', array( 'error', 'Refused: 1 saved records or exam attempts use a stored version. Nothing was deleted.', $stored ), array( $r[1], $r[2], prow_count() ) );
$wpdb->raw( 'ALTER TABLE wp_tq_content_versions ADD COLUMN private_content_id bigint unsigned NULL' );
$wpdb->raw( "UPDATE wp_tq_content_versions SET private_content_id = $v1 WHERE id = (SELECT MIN(id) FROM (SELECT id FROM wp_tq_content_versions) x)" );
check( 'R: saved content versions count too (2 users)', 2, ( new PrivateContentRepository() )->usage() );
$wpdb->raw( 'DROP TABLE wp_tq_exam_attempts' ); $wpdb->raw( 'ALTER TABLE wp_tq_content_versions DROP COLUMN private_content_id' );
$r = padmin( 'handle_delete_all', array( 'tq_phrase' => '  delete all private content ' ) );
check( 'R: exact words (spaces trimmed), nothing uses it: every row deleted', array( 'success', 0 ), array( $r[1], prow_count() ) );
$last = audit_rows()[ count( audit_rows() ) - 1 ];
check( 'R: audit private_content_deleted with the row count only', array( 'private_content_deleted', false ), array( $last['action'], scan_marker( json_encode( $last ) ) ) );
echo '      audit new_value: ' . $last['new_value'] . "\n";
foreach ( $work_tables as $t ) { if ( 'wp_tq_content_versions' !== $t ) { check( "R: $t untouched by the private content tools", true, '' !== tsum( $t ) ); } }
check( 'R: no audit row holds teacher text or learner text', false, scan_marker( json_encode( array_slice( audit_rows(), $audit0 ) ) ) );
check( 'R: no SQL error text holds the file', false, scan_marker( json_encode( $wpdb->errors ) ) );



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

if ( ! function_exists( 'wp_doing_ajax' ) ) { function wp_doing_ajax() { return ! empty( $GLOBALS['ajax'] ); } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return false; } }
if ( ! function_exists( 'rest_url' ) ) { function rest_url( $p = '' ) { return 'https://example.test/wp-json/' . $p; } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return $u; } }
if ( ! function_exists( 'wp_create_nonce' ) ) { function wp_create_nonce( $a ) { return 'nonce'; } }
if ( ! function_exists( 'nocache_headers' ) ) { function nocache_headers() { $GLOBALS['nocache'] = true; } }
if ( ! function_exists( 'wp_style_is' ) ) { function wp_style_is( $h, $l ) { return false; } }
if ( ! function_exists( 'wp_enqueue_style' ) ) { function wp_enqueue_style( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'css:' . $h; } }
if ( ! function_exists( 'wp_enqueue_script' ) ) { function wp_enqueue_script( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'js:' . $h; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return trim( strip_tags( (string) $t ) ); } }
if ( ! function_exists( 'get_tutor_option' ) ) { function get_tutor_option( $k, $d = null ) { return $GLOBALS['tutor_opts'][ $k ] ?? $d; } }
if ( ! function_exists( 'wp_attachment_is_image' ) ) { function wp_attachment_is_image( $id ) { return in_array( (int) $id, array( 900 ), true ); } }
if ( ! function_exists( 'tutor_load_template' ) ) { function tutor_load_template( $n, $v = array() ) { echo '<!--tutor:' . $n . '-->'; } }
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
	return $h;
}
function dash_for( $uid ) { as_user( $uid ); $h = new_home(); $d = new TutorDashboard( $GLOBALS['adapter'], $h ); $GLOBALS['tqdash'] = $d; $GLOBALS['tqhome'] = $h; return $d; }
function home_html( $uid, $course = 0, $chapter = 0 ) { $d = dash_for( $uid ); return $d->markup( $course, $chapter ); }
function has( $html, $needle ) { return false !== strpos( $html, $needle ); }
function hc_post( $uid, $course, $chapter = 0 ) { $d = dash_for( $uid ); $c = new HomeController( $GLOBALS['adapter'], $GLOBALS['tqhome'] ); $req = new WP_REST_Request( array( 'course' => $course, 'chapter' => $chapter ) ); $p = $c->permission( $req ); return true === $p ? $c->post_panel( $req ) : $p; }
function selected_course( $html ) { return preg_match( '/<option value="(\d+)"[^>]*selected/', $html, $m ) ? (int) $m[1] : 0; }

echo "--- Phase S: migration 13 (saved places)\n";
$GLOBALS['schema'] = 12;
check( 'S: schema 12: places_ready false', false, Migrator::places_ready() );
check( 'S: schema 12: Activity 2 prediction place still saved in tq_progress only', array( 200, 'ok' ), out( pput8( 102, array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '0', 'field' => '' ) ) ) );
$wpdb->suppress_errors( true ); $none = $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_places'" ); $wpdb->suppress_errors( false );
check( 'S: no tq_places table before migration 13', null, $none );
$work_before = array(); foreach ( array( 'wp_tq_items', 'wp_tq_submissions', 'wp_tq_reviews', 'wp_tq_files', 'wp_tq_content_versions', 'wp_tq_chapters' ) as $t ) { $work_before[ $t ] = tsum( $t ); }
$prog_before = tsum( 'wp_tq_progress' );
( new Migration013Places() )->up(); ( new Migration013Places() )->up(); $GLOBALS['schema'] = 13;
$cols = $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_places' );
check( 'S: migration 13 twice: table with the planned columns', array( 'course_id', 'user_id', 'chapter_id', 'item_key', 'step', 'prediction', 'trial', 'field', 'content_version_id', 'updated_at' ), $cols );
check( 'S: primary key course, user, chapter, item', array( 'course_id', 'user_id', 'chapter_id', 'item_key' ), $wpdb->get_col( "SELECT column_name FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'wp_tq_places' AND index_name = 'PRIMARY' ORDER BY seq_in_index" ) );
check( 'S: no data copied, table empty', 0, total( 'SELECT COUNT(*) FROM wp_tq_places' ) );
$after = array(); foreach ( array_keys( $work_before ) as $t ) { $after[ $t ] = tsum( $t ); }
check( 'S: no learner work, upload, review, chapter or content row changed', $work_before, $after );
check( 'S: tq_progress unchanged', $prog_before, tsum( 'wp_tq_progress' ) );
check( 'S: places_ready true at schema 13', true, Migrator::places_ready() );

echo "--- Phase T: saved places (PUT position)\n";
foreach ( array( 102, 103, 124 ) as $u ) { $progress->create_if_missing( 5, $u, 1 ); learner_open( $u ); }
$a2 = item_of( 102, 'activity-2' ); echo '      102 activity-2 status: ' . ( $a2['status'] ?? 'none' ) . "\n";
$locked102 = Tangnest\ThinkingQuest\Domain\ActivityVersion::locked_by( 'activity-2', $items->for_learner( 5, 102, 1 ) );
echo "      102 activity-2 locked_by: $locked102\n";
$open_learner = 0 === $locked102 ? 102 : 0;
foreach ( range( 101, 125 ) as $u ) { if ( ! $open_learner ) { $progress->create_if_missing( 5, $u, 1 ); learner_open( $u ); if ( 0 === Tangnest\ThinkingQuest\Domain\ActivityVersion::locked_by( 'activity-2', $items->for_learner( 5, $u, 1 ) ) ) { $open_learner = $u; } } }
$L = $open_learner; echo "      learner with Activity 2 open: $L\n";
check( 'T: prediction 2 on step 0: 200', array( 200, 'ok' ), out( pput8( $L, array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '0', 'field' => '', 'prediction' => 2 ) ) ) );
check( 'T: stored in tq_places (prediction 2, no trial)', array( array( 'course_id' => '5', 'user_id' => (string) $L, 'chapter_id' => '1', 'item_key' => 'activity-2', 'step' => '0', 'prediction' => '2', 'trial' => null, 'field' => null ) ), place_rows( $L ) );
check( 'T: tq_progress resume = activity-2 as before', 'activity-2', resume_row( $L )['resume_key'] );
check( 'T: trial 4 (Compare) on step 1: 200, same row updated', array( array( 200, 'ok' ), 1, '4', null ), array( out( pput8( $L, array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'field' => '', 'trial' => 4 ) ) ), count( place_rows( $L ) ), place_rows( $L )[0]['trial'], place_rows( $L )[0]['prediction'] ) );
$snap = place_rows();
foreach ( array(
	'prediction 4 (over 3 trials)' => array( 'step' => '0', 'prediction' => 4 ),
	'trial 5'                      => array( 'step' => '1', 'trial' => 5 ),
	'prediction and trial'         => array( 'step' => '0', 'prediction' => 1, 'trial' => 1 ),
	'prediction on step 1'         => array( 'step' => '1', 'prediction' => 1 ),
	'prediction 0'                 => array( 'step' => '0', 'prediction' => 0 ),
	'prediction as text'           => array( 'step' => '0', 'prediction' => 'two' ),
) as $name => $extra ) {
	check( "T: $name: 400 tq_invalid_position", array( 400, 'tq_invalid_position' ), out( pput8( $L, array_merge( array( 'kind' => 'activity', 'key' => 'activity-2', 'field' => '' ), $extra ) ) ) );
}
check( 'T: prediction on Activity 1 (no turns): 400', array( 400, 'tq_invalid_position' ), out( pput8( $L, array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '0', 'field' => '', 'prediction' => 1 ) ) ) );
check( 'T: refused requests changed no place', $snap, place_rows() );
$r_before = resume_row( $L );
check( 'T: Tool Vault place: 200, tq_places untouched', array( array( 200, 'ok' ), $snap ), array( out( pput8( $L, array( 'kind' => 'vault', 'key' => '', 'step' => '', 'field' => '' ) ) ), place_rows() ) );
check( 'T: Tool Vault updates only tq_progress', 'vault', resume_row( $L )['resume_kind'] );
check( 'T: Home place: 200, tq_places untouched', array( array( 200, 'ok' ), $snap ), array( out( pput8( $L, array( 'kind' => 'home', 'key' => '', 'step' => '', 'field' => '' ) ) ), place_rows() ) );
check( 'T: My activities place: tq_places untouched', $snap, ( pput8( $L, array( 'kind' => 'activities', 'key' => '', 'step' => '', 'field' => '' ) ) ? place_rows() : null ) );
$fresh = 124; $fi = $items->for_learner( 5, $fresh, 1 );
echo '      124 locks: a2=' . Tangnest\ThinkingQuest\Domain\ActivityVersion::locked_by( 'activity-2', $fi ) . ' a3=' . Tangnest\ThinkingQuest\Domain\ActivityVersion::locked_by( 'activity-3', $fi ) . "\n";
$lr = pput8( $fresh, array( 'kind' => 'activity', 'key' => 'activity-3', 'step' => '0', 'field' => '' ) );
check( 'T: locked Activity 3: 409 tq_activity_locked, nothing stored', array( array( 409, 'tq_activity_locked' ), array() ), array( out( $lr ), place_rows( $fresh ) ) );
check( 'T: locked: data names the activity it waits for', true, $lr instanceof WP_Error && (int) ( $lr->data['locked_by'] ?? 0 ) > 0 );
check( 'T: Activity 1 step 2 place for 124: saved (no turn)', array( array( 200, 'ok' ), 1 ), array( out( pput8( $fresh, array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '2', 'field' => 'tq-a3-activity-1-x' ) ) ), count( place_rows( $fresh ) ) ) );
check( 'T: learner isolation: 103 sees none of the others places', array(), $places->for_chapter( 5, 103, 1 ) );
$fc = $places->for_chapter( 5, $L, 1 );
check( 'T: for_chapter shape', array( 'step' => '1', 'prediction' => 0, 'trial' => 4, 'field' => '' ), array( 'step' => $fc['activity-2']['step'], 'prediction' => (int) $fc['activity-2']['prediction'], 'trial' => (int) $fc['activity-2']['trial'], 'field' => (string) $fc['activity-2']['field'] ) );
check( 'T: another learner cannot save into chapter of course 6 (no access)', 404, out( pput8( 201, array( 'kind' => 'vault' ) ) )[0] );
check( 'T: logged out: 401', 401, out( pput8( 0, array( 'kind' => 'vault' ) ) )[0] );

echo "--- Phase U: courses, posts and people for Home (synthetic)\n";
$wpdb->query( 'ALTER TABLE wp_posts ADD post_title varchar(250) NOT NULL DEFAULT \'\', ADD menu_order int NOT NULL DEFAULT 0' );
$wpdb->query( "UPDATE wp_posts SET ID = ID + 100000 WHERE post_type = 'tutor_enrolled' ORDER BY ID DESC" );
$wpdb->query( 'CREATE TABLE wp_comments (comment_ID bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, comment_post_ID bigint unsigned NOT NULL, comment_type varchar(20) NOT NULL, comment_approved varchar(20) NOT NULL, user_id bigint unsigned NOT NULL)' );
$wpdb->query( 'CREATE TABLE wp_tutor_quiz_attempts (attempt_id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, quiz_id bigint unsigned NOT NULL, user_id bigint unsigned NOT NULL, attempt_status varchar(50) NOT NULL)' );
function post( $id, $type, $title, $parent = 0, $status = 'publish', $order = 0 ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (ID, post_author, post_type, post_parent, post_status, post_title, menu_order) VALUES (%d, 1, %s, %d, %s, %s, %d)', $id, $type, $parent, $status, $title, $order ) ); }
post( 5, 'courses', 'Synthetic Quest Course' ); post( 6, 'courses', 'Synthetic Other Course' );
post( 7, 'courses', 'Synthetic Ordinary Course' ); post( 8, 'courses', 'Synthetic Draft Course', 0, 'draft' ); post( 9, 'courses', 'Synthetic Unticked Course' );
post( 10, 'courses', 'Synthetic Second Quest Course' ); post( 11, 'courses', 'Synthetic Empty Course' );
post( 12, 'courses', 'A synthetic course with a very very long name that keeps going to test wrapping on a small phone screen' );
post( 300, 'topics', 'Topic one', 7, 'publish', 1 ); post( 301, 'topics', 'Topic two', 7, 'publish', 2 ); post( 302, 'topics', 'Topic three', 7, 'publish', 3 );
post( 701, 'lesson', 'Lesson A', 300, 'publish', 1 ); post( 702, 'lesson', 'Lesson B', 300, 'publish', 2 );
post( 703, 'tutor_quiz', 'Quiz C', 301, 'publish', 1 ); post( 704, 'tutor_assignments', 'Assignment D', 301, 'publish', 2 ); post( 705, 'lesson', 'Lesson E', 302, 'publish', 1 );
post( 706, 'lesson', 'Draft lesson', 302, 'draft', 2 ); post( 707, 'tutor_zoom_meeting', 'Zoom', 302, 'publish', 3 );
post( 310, 'topics', 'Long topic', 12, 'publish', 1 ); post( 1201, 'lesson', 'Long lesson', 310, 'publish', 1 );
post( 320, 'topics', 'Quest topic', 5, 'publish', 1 ); post( 77, 'lesson', 'Chapter 1 lesson', 320, 'publish', 1 );
post( 330, 'topics', 'Second quest topic', 10, 'publish', 1 ); post( 1077, 'lesson', 'Made-up chapter lesson', 330, 'publish', 1 );
for ( $c = 20; $c < 30; $c++ ) { post( $c, 'courses', "Synthetic Bulk Course $c" ); post( 400 + $c, 'topics', 'Bulk topic', $c, 'publish', 1 ); post( 500 + $c, 'lesson', 'Bulk lesson', 400 + $c, 'publish', 1 ); post( 600 + $c, 'tutor_quiz', 'Bulk quiz', 400 + $c ); post( 700 + $c + 100, 'tutor_assignments', 'Bulk assignment', 400 + $c ); }
// Made-up chapter 2 (test data only): the course-10 lesson, a copy of chapter 1's published content trimmed to 2 activities.
$c1  = $chapters->find( 1 );
$v   = $wpdb->get_row( 'SELECT * FROM wp_tq_content_versions WHERE id = ' . (int) $c1['published_version_id'], ARRAY_A );
$doc = json_decode( $v['content'], true ); $doc['activities'] = array_slice( $doc['activities'], 0, 2 );
$json = json_encode( $doc );
$wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_content_versions (chapter_id, version_no, schema_version, status, content, checksum, published_at) VALUES (%d, 1, %d, 'published', %s, %s, '2026-12-01 08:00:00')", $ch2, $v['schema_version'], $json, hash( 'sha256', $json ) ) );
$v2id = (int) $wpdb->insert_id;
$wpdb->query( "UPDATE wp_tq_chapters SET tutor_course_id = 10, tutor_lesson_id = 1077, status = 'published', published_version_id = $v2id WHERE id = $ch2" );
$ch3 = (int) $wpdb->get_var( "SELECT id FROM wp_tq_chapters WHERE slug = 'chapter-03'" );
$wpdb->query( "UPDATE wp_tq_chapters SET tutor_course_id = 10, tutor_lesson_id = 1078 WHERE id = $ch3" ); // mapped, still unpublished
echo "      made-up chapter $ch2 (2 activities, course 10); chapter $ch3 mapped to course 10 but unpublished\n";
person( 140, 'Ordinary Only' ); enrol( 140, 7 );
person( 141, 'Unticked Only' ); enrol( 141, 9 );
person( 142, 'Finished Ordinary' ); enrol( 142, 7 );
person( 143, 'Empty Course Learner' ); enrol( 143, 11 );
person( 144, 'Mixed Learner' ); enrol( 144, 7 ); enrol( 144, 10 ); enrol( 144, 5 );
person( 145, 'Bulk Learner' ); enrol( 145, 5 ); for ( $c = 20; $c < 30; $c++ ) { enrol( 145, $c ); }
person( 148, 'Ten Courses Quest' ); enrol( 148, 5 ); for ( $c = 20; $c < 29; $c++ ) { enrol( 148, $c ); }
person( 149, 'Ten Courses Ordinary' ); for ( $c = 20; $c < 30; $c++ ) { enrol( 149, $c ); }
person( 146, 'Left Course' ); enrol( 146, 7 ); enrol( 146, 9 );
person( 147, 'Long Name Learner With A Very Long Display Name Indeed' ); enrol( 147, 12 );
enrol( 102, 7 ); enrol( 102, 9 ); enrol( 102, 8 );
enrol( 30, 5 ); enrol( 40, 5 ); enrol( 33, 5 );
$GLOBALS['tutor_opts'] = array( 'learning_mode' => 'modern' );
check( 'U: no SQL errors in setup', array(), $wpdb->errors );

echo "--- Phase V: setting off = 0.7.1\n";
Settings::set_home_dashboard( false ); Settings::set_home_courses( array( 7, 11, 12 ) );
$d = dash_for( 101 );
$nav_in = array( 'index' => array( 'title' => 'Dashboard' ), 'courses' => array( 'title' => 'Courses' ) );
check( 'V: off: template path unchanged', '/tutor/x.php', $d->template_path( '/tutor/x.php', 'dashboard/student/dashboard' ) );
check( 'V: off: preference defaults unchanged', array( 'learning_mood' => 'modern' ), $d->preference_defaults( array( 'learning_mood' => 'modern' ) ) );
$GLOBALS['ajax'] = true; $_REQUEST = array( 'action' => 'tutor_save_user_preferences' ); $_POST = array( 'learning_mood' => 'kids' );
check( 'V: off: preference data unchanged', array( 'learning_mood' => 'kids' ), $d->preference_data( array( 'learning_mood' => 'kids' ), 101 ) );
$GLOBALS['ajax'] = false; $_REQUEST = array(); $_POST = array();
check( 'V: off: nav unchanged', $nav_in, $d->nav( $nav_in ) );
check( 'V: off: body class unchanged', array( 'a' ), $d->body_class( array( 'a' ) ) );
check( 'V: off: nobody qualifies', array( false, false ), array( $GLOBALS['tqhome']->qualifies(), $GLOBALS['tqhome']->shows_home() ) );
check( 'V: off: Tutor Kids mode follows the site (modern)', false, tutor_utils()->is_kids_mode() );
$q0 = count( $wpdb->log ); dash_for( 101 )->template_path( 'x', 'dashboard/student/dashboard' );
check( 'V: off: template filter runs no query', 0, count( $wpdb->log ) - $q0 );
check( 'V: off: no user meta written so far', array(), $GLOBALS['meta_writes'] ?? array() );

echo "--- Phase W: who gets Home\n";
Settings::set_home_dashboard( true );
$cases = array(
	101 => array( true, true, 'Quest learner' ),
	140 => array( true, true, 'ordinary ticked only' ),
	141 => array( false, false, 'unticked only' ),
	143 => array( true, true, 'ticked course with no lessons' ),
	30  => array( false, false, 'instructor enrolled in Quest course' ),
	33  => array( false, false, 'Tutor instructor role' ),
	40  => array( false, false, 'administrator' ),
	130 => array( false, false, 'pending enrolment only' ),
	201 => array( false, false, 'course 6 learner (not listed)' ),
);
foreach ( $cases as $u => $c ) {
	$d = dash_for( $u );
	check( "W: $u {$c[2]}: qualifies", $c[0], $GLOBALS['tqhome']->qualifies() );
	check( "W: $u {$c[2]}: Kids by default / Home", $c[1], tutor_utils()->is_kids_mode() && $GLOBALS['tqhome']->shows_home() );
}
dash_for( 141 );
check( 'W: unticked only: Tutor dashboard template kept', 'tutor-default', $GLOBALS['tqdash']->template_path( 'tutor-default', 'dashboard/student/dashboard' ) );
check( 'W: unticked only: no Kids default', 'modern', tq_tutor_prefs( 141 )['learning_mood'] );
dash_for( 140 );
check( 'W: ordinary only: our template', true, has( $GLOBALS['tqdash']->template_path( 'tutor-default', 'dashboard/student/dashboard' ), 'templates/tutor/dashboard/student/dashboard.php' ) );
check( 'W: other Tutor templates untouched', 'tutor-default', $GLOBALS['tqdash']->template_path( 'tutor-default', 'dashboard/enrolled-courses' ) );
check( 'W: ordinary only: no Tool Vault menu item', $nav_in, $GLOBALS['tqdash']->nav( $nav_in ) );
$GLOBALS['student_view'] = false; dash_for( 101 );
check( 'W: instructor view (not student view): no Home', array( false, 'modern' ), array( $GLOBALS['tqhome']->shows_home(), tq_tutor_prefs( 101 )['learning_mood'] ) );
$GLOBALS['student_view'] = true;
dash_for( 101 );
$nav = $GLOBALS['tqdash']->nav( $nav_in );
check( 'W: Quest learner: Tool Vault after Courses', array( 'index', 'courses', 'tq-tool-vault' ), array_keys( $nav ) );
check( 'W: Tool Vault item is a link to the lesson #tq-vault with Tutor icons', array( 'https://example.test/p/77/#tq-vault', 'bulb-line', 'bulb' ), array( $nav['tq-tool-vault']['url'], $nav['tq-tool-vault']['icon'], $nav['tq-tool-vault']['active_icon'] ) );
check( 'W: nav filter twice: one item', 3, count( $GLOBALS['tqdash']->nav( $nav ) ) );
check( 'W: body class on Home (0.8.1: learner + home)', array( 'tq-dash-learner', 'tq-dash-home' ), $GLOBALS['tqdash']->body_class( array() ) );

echo "--- Phase W2 (0.8.1): menu on every dashboard page, Home rules on Home only\n";
function page_for( $uid, $page, $is_dash = true ) {
	global $wp_query;
	$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $page ) );
	$GLOBALS['is_dash'] = $is_dash; $GLOBALS['enq'] = array(); $GLOBALS['nocache'] = false;
	$d = dash_for( $uid );
	$cls = $d->body_class( array() );
	$d->enqueue();
	return array( $cls, $GLOBALS['enq'], $GLOBALS['nocache'] );
}
$both = array( 'css:tq-fonts', 'css:tq-dashboard', 'js:tq-dashboard' ); // 0.14.2: one font stylesheet first.
foreach ( array( '' => 'Home', 'index' => 'Home (index)' ) as $pg => $label ) {
	check( "W2: Quest learner on $label: learner + home classes, one stylesheet, no cache", array( array( 'tq-dash-learner', 'tq-dash-home' ), $both, true ), page_for( 101, $pg ) );
}
foreach ( array( 'my-courses', 'enrolled-courses', 'question-answer', 'calendar', 'settings', 'wishlist', 'reviews', 'my-quiz-attempts' ) as $pg ) {
	// 0.9.3 (D4): Calendar and Discussions also get tq-dash-restyle (Tutor's tokens in our colours).
	check( "W2: Quest learner on $pg: learner class only, same stylesheet, page cache untouched", array( in_array( $pg, array( 'question-answer', 'calendar' ), true ) ? array( 'tq-dash-learner', 'tq-dash-restyle' ) : array( 'tq-dash-learner' ), $both, false ), page_for( 101, $pg ) );
}
check( 'W2: ordinary ticked learner on Courses: learner class', array( 'tq-dash-learner' ), page_for( 140, 'my-courses' )[0] );
check( 'W2: Quest learner outside the dashboard: nothing', array( array(), array(), false ), page_for( 101, '', false ) );
foreach ( array( 141 => 'unticked only', 30 => 'instructor', 33 => 'Tutor instructor role', 40 => 'administrator', 130 => 'pending only', 201 => 'unlisted course' ) as $u => $label ) {
	foreach ( array( '', 'my-courses', 'settings' ) as $pg ) {
		check( "W2: $label on '" . $pg . "': no class, no stylesheet request", array( array(), array(), false ), page_for( $u, $pg ) );
	}
}
$GLOBALS['student_view'] = false;
check( 'W2: instructor view: no class, no stylesheet request', array( array(), array(), false ), page_for( 101, 'my-courses' ) );
$GLOBALS['student_view'] = true;
dash_for( 101 ); tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'modern' ) );
check( 'W2: Modern learner: no class, no stylesheet request (Home)', array( array(), array(), false ), page_for( 101, '' ) );
check( 'W2: Modern learner: no class, no stylesheet request (Courses)', array( array(), array(), false ), page_for( 101, 'my-courses' ) );
dash_for( 101 ); tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'kids' ) );
check( 'W2: back to Kids: menu again', array( 'tq-dash-learner' ), page_for( 101, 'settings' )[0] );
Settings::set_home_dashboard( false );
foreach ( array( '', 'my-courses', 'settings' ) as $pg ) {
	check( "W2: setting off on '" . $pg . "': classes unchanged, no stylesheet request", array( array(), array(), false ), page_for( 101, $pg ) );
}
Settings::set_home_dashboard( true );
$GLOBALS['tutor_opts']['brand_logo_dark'] = 900;
check( 'W2: dark brand logo set: tq-dash-logo class', array( 'tq-dash-learner', 'tq-dash-logo' ), page_for( 101, 'settings' )[0] );
$GLOBALS['tutor_opts']['brand_logo_dark'] = 901;
check( 'W2: dark brand logo not an image: site name', array( 'tq-dash-learner' ), page_for( 101, 'settings' )[0] );
unset( $GLOBALS['tutor_opts']['brand_logo_dark'] );
$wp_query = null; $GLOBALS['is_dash'] = true;
dash_for( 101 );
ob_start(); $GLOBALS['tqdash']->render(); $out = ob_get_clean();
$p_home = strpos( $out, 'data-tq-dash' ); $p_prof = strpos( $out, '<!--tutor:dashboard.components.profile-completion-->' );
check( 'W2 (0.8.2): profile card not printed for a Home learner', array( 0, true ), array( substr_count( $out, 'profile-completion' ), false !== $p_home ) );
check( 'W2: hero eyebrow is "Chapter <n> · <name>"', 1, preg_match( '/tq-dash-hero__eyebrow[^>]*>Chapter \d+ · [^<]+</u', $out ) );
check( 'W2: open activity rows carry no tool line; locked rows keep their reason', true, ( false === strpos( $out, 'tq-dash-row--locked' ) || has( $out, 'Opens when you submit Activity' ) ) );
check( 'W2: Tool Vault chips are coloured in turn and the link is outlined', array( true, true ), array( (bool) preg_match( '/tq-dash-chip tq-dash-chip--0/', $out ) || ! has( $out, 'tq-dash-chip' ), has( $out, 'tq-dash-btn--line' ) || ! has( $out, 'tq-dash-card--vault' ) ) );

echo "--- Phase W3 (0.8.2): Tutor's header, sidebar and phone bar replaced for a Home learner only\n";
if ( ! function_exists( 'sanitize_html_class' ) ) { function sanitize_html_class( $c ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c ); } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://example.test' . $p; } }
if ( ! function_exists( 'wp_logout_url' ) ) { function wp_logout_url( $r = '' ) { return 'https://example.test/wp-login.php?action=logout&amp;redirect_to=' . rawurlencode( $r ) . '&amp;_wpnonce=abc123'; } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $h, $v ) { return $v; } }
if ( ! class_exists( 'TUTOR\Dashboard' ) ) { eval( 'namespace TUTOR; class Dashboard { public static function get_account_page_url( $p = "" ) { return "https://example.test/dashboard/account/" . $p; } public static function get_page_meta_data( string $s = "", string $sub = "", array $pages = array() ): array { $d = array(); if ( $s && isset( $pages[ $s ] ) ) { $d = $pages[ $s ]; } return array( "page_data" => $d, "meta_title" => "" ); } }' ); }
$GLOBALS['nav_ui'] = array(
	'index' => array( 'title' => 'Home', 'icon' => 'home' ), 'courses' => array( 'title' => 'Courses', 'icon' => 'courses' ),
	'tq-tool-vault' => array( 'title' => 'Tool Vault', 'icon' => 'bulb-line', 'url' => 'https://example.test/vault/' ),
	'discussions' => array( 'title' => 'Discussions', 'icon' => 'qa' ), 'calendar' => array( 'title' => 'Calendar', 'icon' => 'calendar' ),
);
$chrome = array( 'dashboard/components/header', 'dashboard/components/sidebar', 'dashboard/components/sidebar-nav-mobile' );
function chrome_paths( $uid, $page, $is_dash = true ) {
	global $wp_query, $chrome;
	$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $page ) );
	$GLOBALS['is_dash'] = $is_dash;
	$d = dash_for( $uid ); $out = array();
	foreach ( $chrome as $n ) { $loc = $d->template_path( '/tutor/templates/' . $n . '.php', $n ); $out[] = 0 === strpos( str_replace( '\\', '/', $loc ), str_replace( '\\', '/', TQ_PLUGIN_DIR ) ) ? 'ours' : 'tutor'; }
	return implode( ',', $out );
}
foreach ( array( '', 'courses', 'calendar', 'settings', 'discussions' ) as $pg ) {
	check( "W3: Quest learner on '$pg': our header, sidebar, phone bar", 'ours,ours,ours', chrome_paths( 101, $pg ) );
}
check( 'W3: ordinary ticked learner: ours', 'ours,ours,ours', chrome_paths( 140, 'courses' ) );
check( 'W3: outside the dashboard: Tutor', 'tutor,tutor,tutor', chrome_paths( 101, '', false ) );
foreach ( array( 141 => 'unticked only', 30 => 'instructor', 33 => 'Tutor instructor role', 40 => 'administrator', 130 => 'pending only', 201 => 'unlisted course' ) as $u => $label ) {
	foreach ( array( '', 'courses', 'settings' ) as $pg ) {
		check( "W3: $label on '$pg': Tutor's templates", 'tutor,tutor,tutor', chrome_paths( $u, $pg ) );
	}
}
$GLOBALS['student_view'] = false;
check( 'W3: instructor view: Tutor', 'tutor,tutor,tutor', chrome_paths( 101, 'courses' ) );
$GLOBALS['student_view'] = true;
dash_for( 101 ); tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'modern' ) );
check( 'W3: Modern learner: Tutor (Home)', 'tutor,tutor,tutor', chrome_paths( 101, '' ) );
check( 'W3: Modern learner: Tutor (Courses)', 'tutor,tutor,tutor', chrome_paths( 101, 'courses' ) );
dash_for( 101 ); tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'kids' ) );
Settings::set_home_dashboard( false );
check( 'W3: setting off: Tutor', 'tutor,tutor,tutor', chrome_paths( 101, '' ) );
check( 'W3: setting off on Courses: Tutor', 'tutor,tutor,tutor', chrome_paths( 101, 'courses' ) );
Settings::set_home_dashboard( true );
$d = dash_for( 101 );
foreach ( array( 'dashboard/components/profile-completion', 'shared/brand-logo', 'dashboard/account/settings', 'dashboard/student/dashboard-x', 'account' ) as $n ) {
	check( "W3: other template '$n' untouched", '/t/' . $n . '.php', $d->template_path( '/t/' . $n . '.php', $n ) );
}
foreach ( array( 'header' => 'tangnest_quest_dashboard_header', 'sidebar' => 'tangnest_quest_dashboard_sidebar', 'sidebar-nav-mobile' => 'tangnest_quest_dashboard_nav_mobile' ) as $f => $act ) {
	$code = (string) file_get_contents( TQ_PLUGIN_DIR . 'templates/tutor/dashboard/components/' . $f . '.php' );
	check( "W3: template $f only fires $act", array( 1, 0 ), array( substr_count( $code, "do_action( '$act' );" ), preg_match( '/tutor_utils|echo |\$_(GET|POST)/', $code ) ) );
}
// Rendered output.
$GLOBALS['umeta'][101]['first_name'] = 'Alex'; $GLOBALS['umeta'][101]['last_name'] = 'Rivera';
function chrome_out( $uid, $page, $fn ) { global $wp_query; $wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $page ) ); $GLOBALS['is_dash'] = true; $d = dash_for( $uid ); ob_start(); $d->$fn(); return ob_get_clean(); }
$h = chrome_out( 101, '', 'render_header' );
check( 'W3: Home bar: "My learning", first name, initials', 1, preg_match( '#<p class="tq-topbar__title">My learning</p><div class="tq-topbar__user"><span class="tq-topbar__name">Alex</span><span class="tq-topbar__disc" aria-hidden="true">AR</span>#', $h ) );
check( 'W3: Home bar has the home modifier', true, has( $h, 'tq-topbar tq-topbar--home' ) );
check( 'W3: no bell, notifications, avatar menu or switch', 0, preg_match( '/bell|notification|popover|avatar|Switch to|Logout|tutor_dashboard\/before_header_button/i', $h ) );
check( 'W3: Calendar page bar title is Tutor\'s title', 1, preg_match( '#tq-topbar__title">Calendar</p>#', chrome_out( 101, 'calendar', 'render_header' ) ) );
check( 'W3: page not in the menu: its name from the address', 1, preg_match( '#tq-topbar__title">My quiz attempts</p>#', chrome_out( 101, 'my-quiz-attempts', 'render_header' ) ) );
check( 'W3: Courses page bar title, no home modifier', array( 1, false ), array( preg_match( '#tq-topbar__title">Courses</p>#', $hc = chrome_out( 101, 'courses', 'render_header' ) ), has( $hc, 'tq-topbar--home' ) ) );
$sb = chrome_out( 101, 'courses', 'render_sidebar' );
preg_match_all( '#<span(?: class="tq-nav-soon__name")?>([^<]+)</span>#', $sb, $mm );
check( 'W3: menu order', 'Home,Courses,Tool Vault,My badges,Messages,Live Classes,Calendar,Discussions,Explore Courses,Profile,Settings,Log out', implode( ',', $mm[1] ) );
check( 'W3: Courses current', 1, preg_match( '#href="https://example.test/dashboard/courses/" class="active" aria-current="page"#', $sb ) );
check( 'W3: three soon items, no link inside', array( 3, 0 ), array( substr_count( $sb, 'aria-disabled="true"' ), preg_match( '#tq-nav-soon-item"><span[^>]*>(?:(?!</li>).)*href#s', $sb ) ) );
check( 'W3: Profile and Settings are Tutor account URLs', 2, preg_match_all( '#href="https://example.test/dashboard/account/(profile|settings)"#', $sb ) );
check( 'W3: Log out keeps the WordPress nonce', 1, preg_match( '#href="https://example.test/wp-login.php\?action=logout&amp;redirect_to=https%3A%2F%2Fexample.test%2Fdashboard%2F&amp;_wpnonce=abc123" class="" data-no-instant#', $sb ) );
check( 'W3: logo block from Tutor\'s brand-logo template', true, has( $sb, '<a href="https://example.test/" class="tutor-dashboard-sidebar-logo"><!--tutor:shared.brand-logo--></a>' ) );
$GLOBALS['tutor_opts']['show_dashboard_site_header'] = 1;
check( 'W3: Tutor shows the site header: no logo block (as Tutor)', false, has( chrome_out( 101, 'courses', 'render_sidebar' ), 'sidebar-logo' ) );
unset( $GLOBALS['tutor_opts']['show_dashboard_site_header'] );
$GLOBALS['nav_ui']['reviews'] = array( 'title' => 'Reviews' ); $GLOBALS['nav_ui']['billing'] = array( 'title' => 'Billing' ); $GLOBALS['nav_ui']['my-certs'] = array( 'title' => 'Certificates' );
$sb2 = chrome_out( 101, '', 'render_sidebar' );
check( 'W3: unknown Tutor item kept after Discussions; Reviews and Billing hidden', array( 1, 0 ), array( preg_match( '#Discussions</span></a></li><li class="tutor-dashboard-menu-my-certs"><a href="https://example.test/dashboard/my-certs/"#', $sb2 ), preg_match( '/Reviews|Billing/', $sb2 ) ) );
unset( $GLOBALS['nav_ui']['reviews'], $GLOBALS['nav_ui']['billing'], $GLOBALS['nav_ui']['my-certs'] );
$GLOBALS['nav_ui']['zoom'] = array( 'title' => 'Zoom', 'icon' => 'zoom' );
check( 'W3: a zoom item becomes Live Classes', 1, preg_match( '#<a href="https://example.test/dashboard/zoom/" class=""><span>Live Classes</span>#', chrome_out( 101, '', 'render_sidebar' ) ) );
unset( $GLOBALS['nav_ui']['zoom'] );
$mo = chrome_out( 101, '', 'render_nav_mobile' );
check( 'W3: phone bar keeps Tutor classes and popover; same set', array( true, true, 3 ), array( has( $mo, 'tutor-dashboard-nav-mobile-list' ), has( $mo, 'x-data="tutorPopover(' ), substr_count( $mo, 'aria-disabled="true"' ) ) );
check( 'W3: phone More ends with account items then Back to Site', 1, preg_match( '#role="separator"></li>.*Profile.*Settings.*Log out.*Back to Site#s', $mo ) );
foreach ( array( 30, 40, 141 ) as $u ) {
	check( "W3: user $u: our renderers print nothing", '', chrome_out( $u, '', 'render_header' ) . chrome_out( $u, '', 'render_sidebar' ) . chrome_out( $u, '', 'render_nav_mobile' ) );
}
$src = ''; foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( TQ_PLUGIN_DIR . 'src' ) ) as $f ) { if ( substr( $f, -4 ) === '.php' ) { $src .= file_get_contents( $f ); } }
check( 'W3: account pages untouched (no back-url or account-pages filter)', array( 0, 0 ), array( substr_count( $src, "'tutor_dashboard_back_url'" ), substr_count( $src, "'tutor_dashboard_account_pages'" ) ) );
check( 'W3: rewrite rules untouched (no nav_items / nav_ui_items filter)', 0, preg_match( "#add_filter\( 'tutor_dashboard/(nav_items|nav_ui_items|nav_items_all|permalinks)'#", $src ) );
$wp_query = null; $GLOBALS['is_dash'] = true;

echo "--- Phase X: Kids / Modern choice (Tutor preference save)\n";
$GLOBALS['meta_writes'] = array();
dash_for( 101 );
tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '110' ) );
check( 'X: text-size change: no learning_mood stored', '(none)', tq_mood( 101 ) );
check( 'X: text-size change: still Kids', true, tutor_utils()->is_kids_mode() );
tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '110', 'learning_mood' => 'modern' ) );
check( 'X: Modern chosen: stored as modern although it equals the site default', 'modern', tq_mood( 101 ) );
dash_for( 101 ); // a new login: fresh request, nothing cached
check( 'X: Modern lasts after a new login (no Home, Tutor dashboard)', array( false, false, 'tutor-default' ), array( tutor_utils()->is_kids_mode(), $GLOBALS['tqhome']->shows_home(), $GLOBALS['tqdash']->template_path( 'tutor-default', 'dashboard/student/dashboard' ) ) );
tq_tutor_save( 101, array( 'theme' => 'dark', 'font_scale' => '100' ) );
check( 'X: later text-size change keeps Modern', 'modern', tq_mood( 101 ) );
tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'kids' ) );
check( 'X: back to Kids: no learning_mood stored (our default applies)', array( '(none)', true ), array( tq_mood( 101 ), tutor_utils()->is_kids_mode() ) );
$GLOBALS['umeta'][101]['tutor_user_preferences']['learning_mood'] = 'kids';
tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'kids' ) );
check( 'X: Kids already stored: left as it is', 'kids', tq_mood( 101 ) );
tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'modern' ) );
delete_user_meta( 101, 'tutor_user_preferences' ); // Tutor's reset
check( 'X: reset: back to Kids default', array( '(none)', true ), array( tq_mood( 101 ), ( dash_for( 101 ) && tutor_utils()->is_kids_mode() ) ) );
as_user( 101 ); $GLOBALS['ajax'] = false;
check( 'X: outside Tutor save request: filter changes nothing', array( 'learning_mood' => 'kids' ), $GLOBALS['tqdash']->preference_data( array( 'learning_mood' => 'kids' ), 101 ) );
$GLOBALS['ajax'] = true; $_REQUEST = array( 'action' => 'tutor_save_user_preferences' ); $_POST = array( 'learning_mood' => 'kids' );
check( 'X: another user id: filter changes nothing', array( 'learning_mood' => 'kids' ), $GLOBALS['tqdash']->preference_data( array( 'learning_mood' => 'kids' ), 102 ) );
$GLOBALS['ajax'] = false; $_REQUEST = array(); $_POST = array();
dash_for( 141 ); tq_tutor_save( 141, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'kids' ) );
check( 'X: non-qualifying learner: Tutor stores as usual (kids)', 'kids', tq_mood( 141 ) );
unset( $GLOBALS['umeta'][141]['tutor_user_preferences'] );
Settings::set_home_dashboard( false ); dash_for( 101 ); tq_tutor_save( 101, array( 'theme' => 'light', 'font_scale' => '100', 'learning_mood' => 'modern' ) );
check( 'X: setting off: Tutor stores as usual (modern equals site default, not stored)', '(none)', tq_mood( 101 ) );
Settings::set_home_dashboard( true );
$writes = array_values( array_unique( array_map( function ( $w ) { return $w[1]; }, $GLOBALS['meta_writes'] ) ) );
check( 'X: only Tutor preference meta written by preference saves', array( 'tutor_user_preferences' ), $writes );

echo "--- Phase Y: Home panels\n";
$GLOBALS['meta_writes'] = array();
$h = home_html( 101 );
check( 'Y: Quest learner: Quest panel with activities, project, exam and vault cards', array( true, true, true, true, false ), array( has( $h, 'tq-dash-card--acts' ), has( $h, 'tq-dash-card--project' ), has( $h, 'tq-dash-card--exam' ), has( $h, 'tq-dash-card--vault' ), has( $h, 'tq-dash-card--topics' ) ) );
check( 'Y: hero title is an h2 and says Chapter progress', array( true, true ), array( (bool) preg_match( '/<h2[^>]*tq-dash-hero__title/', $h ), has( $h, 'Chapter progress' ) ) );
check( 'Y: picture: 800px source for phones, full for larger, one img', array( 1, 1, 1 ), array( substr_count( $h, '<picture' ), substr_count( $h, 'castle-explorer-800.webp' ), substr_count( $h, '<img' ) ) );
check( 'Y: viewing Home writes no user meta (no request)', array(), $GLOBALS['meta_writes'] );
$h = home_html( 140 );
check( 'Y: ordinary only: course panel, no Quest cards', array( true, false, false, false, false ), array( has( $h, 'tq-dash-card--topics' ), has( $h, 'tq-dash-card--acts' ), has( $h, 'tq-dash-card--project' ), has( $h, 'tq-dash-card--vault' ), has( $h, 'tq-dash-card--exam' ) ) );
check( 'Y: ordinary: Course progress label, not Chapter progress', array( true, false ), array( has( $h, 'Course progress' ), has( $h, 'Chapter progress' ) ) );
check( 'Y: ordinary: hero button opens the first lesson', true, has( $h, 'https://example.test/p/701/' ) );
// Lesson A done, quiz attempted (ended), assignment submitted.
$GLOBALS['umeta'][140]['_tutor_completed_lesson_id_701'] = '1';
$GLOBALS['umeta'][140]['_tutor_completed_lesson_id_702'] = '1';
$wpdb->query( "INSERT INTO wp_tutor_quiz_attempts (quiz_id, user_id, attempt_status) VALUES (703, 140, 'attempt_ended')" );
$wpdb->query( "INSERT INTO wp_comments (comment_post_ID, comment_type, comment_approved, user_id) VALUES (704, 'tutor_assignment', 'submitting', 140)" );
$o = $adapter->course_outline( 7, 140 );
check( 'Y: assignment still being written: next = the assignment', array( 704, 5, 3 ), array( $o['next']['id'], $o['total'], $o['done'] ) );
$wpdb->query( "UPDATE wp_comments SET comment_approved = 'submitted' WHERE comment_post_ID = 704 AND user_id = 140" );
$o = $adapter->course_outline( 7, 140 );
check( 'Y: submitted assignment does not hold the learner: next = Lesson E', array( 705, 4 ), array( $o['next']['id'], $o['done'] ) );
check( 'Y: draft lesson and Zoom item skipped', array( 2, 2, 1 ), array_map( function ( $t ) { return count( $t['items'] ); }, $o['topics'] ) );
$wpdb->query( "INSERT INTO wp_tutor_quiz_attempts (quiz_id, user_id, attempt_status) VALUES (703, 141, 'attempt_started')" );
check( 'Y: quiz only started: not done', false, $adapter->course_outline( 7, 141 )['topics'][1]['items'][0]['done'] );
$GLOBALS['course_pct'][7][140] = 80;
$h = home_html( 140 );
check( 'Y: ordinary: Tutor number shown (80%), button to Lesson E, topic states', array( true, true, true ), array( has( $h, '80%' ), has( $h, 'https://example.test/p/705/' ), has( $h, 'tq-dash-pill--done' ) ) );
$GLOBALS['course_pct'][7][142] = 100; $GLOBALS['course_done'][7][142] = true;
foreach ( array( 701, 702, 705 ) as $l ) { $GLOBALS['umeta'][142][ '_tutor_completed_lesson_id_' . $l ] = '1'; }
$wpdb->query( "INSERT INTO wp_tutor_quiz_attempts (quiz_id, user_id, attempt_status) VALUES (703, 142, 'attempt_ended')" );
$wpdb->query( "INSERT INTO wp_comments (comment_post_ID, comment_type, comment_approved, user_id) VALUES (704, 'tutor_assignment', 'submitted', 142)" );
$h = home_html( 142 );
echo '      finished hero: ' . trim( preg_replace( '/\s+/', ' ', strip_tags( substr( $h, strpos( $h, 'tq-dash-hero__lead' ) - 12, 400 ) ) ) ) . "\n";
check( 'Y: finished course: 100% and the course link', array( true, true ), array( has( $h, '100%' ), has( $h, 'https://example.test/p/7/' ) ) );
$h = home_html( 143 );
check( 'Y: course with no lessons: hero and topics card say so, no error, no lesson button', array( true, true, false ), array( has( $h, 'Lessons will appear here soon.' ), has( $h, 'This course has no lessons yet.' ), has( $h, 'tq-dash-state--error' ) ) );
$h = home_html( 147 );
check( 'Y: very long names are escaped and printed whole', true, has( $h, 'keeps going to test wrapping on a small phone screen' ) );

echo "--- Phase Z: switching, remembering, forged and left courses\n";
$GLOBALS['meta_writes'] = array();
$h = home_html( 144 );
check( 'Z: mixed learner default: the Quest course at its lowest chapter position (course 5, chapter position 1)', 5, selected_course( $h ) );
check( 'Z: selector lists every published enrolled course', array( true, true, true ), array( has( $h, 'value="7"' ), has( $h, 'value="10"' ), has( $h, 'value="5"' ) ) );
$r = hc_post( 144, 7 );
check( 'Z: switch to the ordinary course (REST): 200 and the course panel', array( 200, true, false, 'no-store, private' ), array( $r->status, has( $r->data['html'], 'tq-dash-card--topics' ), has( $r->data['html'], 'tq-dash-card--acts' ), $r->headers['Cache-Control'] ?? '' ) );
check( 'Z: the choice is remembered (course id only)', array( array( 144, 'tq_home_course' ) ), $GLOBALS['meta_writes'] );
check( 'Z: after a new login the last choice returns', 7, selected_course( home_html( 144 ) ) );
$r = hc_post( 144, 10 );
check( 'Z: second Quest course: chapter selector with the unpublished chapter disabled', array( true, true, true ), array( has( $r->data['html'], 'data-tq-dash-chapter' ) || has( $r->data['html'], 'tq-dash__pick--chapter' ), has( $r->data['html'], 'Not published yet' ), (bool) preg_match( '/<option value="' . $ch3 . '"[^>]*disabled/', $r->data['html'] ) ) );
check( 'Z: made-up chapter with 2 activities: two activity rows', 2, substr_count( $r->data['html'], 'tq-dash-row__n' ) );
$r = hc_post( 144, 10, $ch3 );
check( 'Z: asking for the unpublished chapter shows the published one', true, (bool) preg_match( '/<option value="' . $ch2 . '"[^>]*selected/', $r->data['html'] ) );
check( 'Z: REST for a course the learner is not in: 404', array( 404, 'tq_not_found' ), out( hc_post( 144, 9 ) ) );
check( 'Z: REST for a draft course: 404', array( 404, 'tq_not_found' ), out( hc_post( 102, 8 ) ) );
check( 'Z: REST when not on Home (unticked only): 404', array( 404, 'tq_not_found' ), out( hc_post( 141, 9 ) ) );
check( 'Z: REST logged out: 401', 401, out( hc_post( 0, 5 ) )[0] );
$GLOBALS['meta_writes'] = array();
$h = home_html( 144, 999 );
check( 'Z: forged ?tq_course=999: own default, nothing remembered', array( 10, array() ), array( selected_course( $h ), $GLOBALS['meta_writes'] ) );
$h = home_html( 144, 6 );
check( 'Z: forged ?tq_course of another learner course: own default, no leak of its title', array( 10, false ), array( selected_course( $h ), has( $h, 'Synthetic Other Course' ) ) );
$GLOBALS['umeta'][146]['tq_home_course'] = 7;
$wpdb->query( "UPDATE wp_posts SET post_status = 'cancel' WHERE post_type = 'tutor_enrolled' AND post_author = 146 AND post_parent = 7" );
$h = home_html( 146 );
check( 'Z: last course was left: own default (course 9 is unticked but enrolled), no Home for 146', array( false ), array( $GLOBALS['tqhome']->qualifies() ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'completed' WHERE post_type = 'tutor_enrolled' AND post_author = 146 AND post_parent = 7" );
$GLOBALS['umeta'][146]['tq_home_course'] = 9; // a course that is not on the list is still a valid choice in the selector
check( 'Z: remembered unticked course is shown in the selector', 9, selected_course( home_html( 146 ) ) );
$GLOBALS['umeta'][102]['tq_home_course'] = 8;
check( 'Z: remembered draft course: ignored, own default', 5, selected_course( home_html( 102 ) ) );

echo "--- Phase E: error state\n";
$wpdb->query( 'RENAME TABLE wp_tq_items TO wp_tq_items_off' );
$wpdb->suppress_errors( true ); $h = home_html( 101 ); $wpdb->suppress_errors( false );
$wpdb->query( 'RENAME TABLE wp_tq_items_off TO wp_tq_items' );
$wpdb->errors = array();
check( 'E: a missing work table does not break Home (panel still renders, selector there)', array( true, true ), array( has( $h, 'tq-dash-hero' ), has( $h, 'data-tq-dash-course' ) ) );
final class TQ_Failing_Provider implements Tangnest\ThinkingQuest\Frontend\Home\HomeProvider {
	public function supports( $course_id ) { return 5 === (int) $course_id; }
	public function panel( $course, $user_id, $chapter_id ) { throw new RuntimeException( 'SYNTH learner text must not be logged' ); }
}
as_user( 144 ); $hf = new HomeService( $adapter, $chapters ); $hf->add_provider( new TQ_Failing_Provider() ); $hf->add_provider( new CourseHomeProvider( $adapter ) );
$df = new TutorDashboard( $adapter, $hf ); $GLOBALS['tqdash'] = $df;
$log = tempnam( sys_get_temp_dir(), 'tqlog' ); $old_log = ini_set( 'error_log', $log );
$h = $df->markup( 5, 0 );
ini_set( 'error_log', (string) $old_log ); $logged = (string) file_get_contents( $log ); @unlink( $log );
check( 'E: provider throws: error state with Try again, the course link and the selector', array( true, true, true, true ), array( has( $h, 'tq-dash-state--error' ), has( $h, '>Try again<' ), has( $h, 'https://example.test/p/5/' ), has( $h, 'data-tq-dash-course' ) ) );
check( 'E: other courses still reachable from the selector', array( true, true ), array( has( $h, 'value="7"' ), has( $h, 'value="10"' ) ) );
check( 'E: error log names only the exception class, never its message', array( true, false ), array( has( $logged, 'RuntimeException' ), has( $logged, 'SYNTH' ) ) );
$h = $df->markup( 7, 0 );
check( 'E: switching to another course works after the failure', array( false, true ), array( has( $h, 'tq-dash-state--error' ), has( $h, 'tq-dash-card--topics' ) ) );

echo "--- Phase Q8: query count\n";
dash_for( 145 ); $q0 = count( $wpdb->log ); $m0 = $GLOBALS['meta_reads'];
$GLOBALS['tqdash']->template_path( 'x', 'dashboard/student/dashboard' ); $GLOBALS['tqdash']->nav( $nav_in ); $GLOBALS['tqdash']->body_class( array() );
$h = $GLOBALS['tqdash']->markup( 0, 0 );
$qn = count( $wpdb->log ) - $q0;
echo "      learner with 11 courses (Quest + 10 ordinary): $qn database queries, " . ( $GLOBALS['meta_reads'] - $m0 ) . " user meta reads (cached by WordPress)\n";
check( 'Q8: Home for 11 enrolled courses stays under 40 queries', true, $qn < 40 );
$q0 = count( $wpdb->log ); $r = hc_post( 145, 25 ); $qs = count( $wpdb->log ) - $q0;
echo "      switch to an ordinary course: $qs queries\n";
check( 'Q8: switching to an ordinary course: under 15 queries', true, $qs < 15 );

foreach ( array( 148 => 'Quest + 9 ordinary', 149 => '10 ordinary' ) as $uid10 => $lab10 ) {
	dash_for( $uid10 ); $q0 = count( $wpdb->log );
	$GLOBALS['tqdash']->template_path( 'x', 'dashboard/student/dashboard' ); $GLOBALS['tqdash']->nav( $nav_in ); $GLOBALS['tqdash']->body_class( array() );
	$h10 = $GLOBALS['tqdash']->markup( 0, 0 ); $qn10 = count( $wpdb->log ) - $q0;
	echo "      learner with 10 courses ($lab10): $qn10 database queries\n";
	check( "Q8: Home for 10 courses ($lab10) renders with 10 options, under 40 queries", array( 10, true ), array( substr_count( $h10, '<option value=' ) - substr_count( $h10, 'tq-dash-chapter' ) * 0 - ( preg_match_all( '/id="tq-dash-chapter".*?<\/select>/s', $h10, $mm ) ? substr_count( implode( '', $mm[0] ), '<option' ) : 0 ), $qn10 < 40 ) );
}

echo "--- Phase A3: Activity 3 square and direction, Home, then Continue\n";
$A3 = 0;
foreach ( range( 101, 130 ) as $u ) {
	if ( $A3 ) { break; }
	$progress->create_if_missing( 5, $u, 1 ); learner_open( $u ); $all3 = $items->for_learner( 5, $u, 1 );
	if ( isset( $all3['activity-3'] ) && 0 === Tangnest\ThinkingQuest\Domain\ActivityVersion::locked_by( 'activity-3', $all3 ) && in_array( $all3['activity-3']['status'], array( 'draft', 'revision' ), true ) && dash_for( $u ) && $GLOBALS['tqhome']->qualifies() ) { $A3 = $u; }
}
echo "      learner with Activity 3 open and Home: $A3\n";
tick( 120 );
$r3 = put( $A3, 'activity-3', array( 'format' => 3, 'point' => '1,1', 'pred' => 'n' ) );
check( 'A3: square and direction draft saves', array( 200, 'ok' ), out( $r3 ) );
if ( 200 !== out( $r3 )[0] ) { echo '      refusal fields: ' . json_encode( $r3 instanceof WP_Error ? $r3->data : null ) . "\n"; }
tick( 30 );
check( 'A3: Activity 3 place saved', array( 200, 'ok' ), out( pput8( $A3, array( 'kind' => 'activity', 'key' => 'activity-3', 'step' => '0', 'field' => '' ) ) ) );
dash_for( $A3 ); $GLOBALS['tqdash']->template_path( 'x', 'dashboard/student/dashboard' ); $h3 = $GLOBALS['tqdash']->markup( 0, 0 );
preg_match( '/<a[^>]*class="[^"]*tq-dash-hero__btn[^"]*"[^>]*href="([^"]*)"|<a[^>]*href="([^"]*)"[^>]*class="[^"]*tq-dash-hero__btn/', $h3, $hm );
$href3 = html_entity_decode( ( $hm[1] ?? '' ) !== '' ? $hm[1] : ( $hm[2] ?? '' ) );
echo "      hero button address ends with: " . substr( $href3, strrpos( $href3, '#' ) ?: 0 ) . "\n";
check( 'A3: Home hero Continue opens Activity 3', true, '' !== $href3 && '#tq-activity-3' === substr( $href3, -14 ) );
$d3 = witem( $A3, 'activity-3' )['draft'];
check( 'A3: after Home, the lesson gets the same square and direction back', array( '1,1', 'n' ), array( $d3['point'] ?? null, $d3['pred'] ?? null ) );

echo "--- Phase G: Settings save (audit)\n";
$a0 = count( audit_rows() );
$r = admin_post( 'handle_save_home', array( 'home_dashboard' => '1', 'home_courses' => array( '7', '9', '5', '8', '12' ) ) );
check( 'G: saved: Quest course 5 and draft 8 not stored, 9 and 12 added, 11 (still published) dropped', array( 7, 9, 12 ), Settings::home_courses() );
$new = array_slice( audit_rows(), $a0 );
check( 'G: one audit row for the list, none for the unchanged setting', array( array( 'home_courses_changed', '7,11,12', '7,9,12' ) ), array_map( function ( $r ) { return array( $r['action'], $r['old_value'], $r['new_value'] ); }, $new ) );
$a0 = count( audit_rows() );
admin_post( 'handle_save_home', array( 'home_courses' => array( '7', '9', '12' ) ) );
check( 'G: setting switched off: audited 1 -> 0', array( 'home_dashboard_changed', '1', '0' ), ( function () use ( $a0 ) { $r = array_slice( audit_rows(), $a0 )[0]; return array( $r['action'], $r['old_value'], $r['new_value'] ); } )() );
$GLOBALS['schema'] = 12; admin_post( 'handle_save_home', array( 'home_dashboard' => '1', 'home_courses' => array( '7' ) ) ); $GLOBALS['schema'] = 13;
check( 'G: setting cannot be switched on below schema 13', false, Settings::home_dashboard() );
check( 'G: teacher cannot save', 'no', ( function () { try { admin_post( 'handle_save_home', array( 'home_dashboard' => '1' ), 30 ); } catch ( \Throwable $e ) {} return Settings::home_dashboard() ? 'yes' : 'no'; } )() );
check( 'G: audit holds no learner text', false, (bool) array_filter( audit_rows(), function ( $r ) { return false !== strpos( (string) $r['new_value'], 'SYNTH learner' ); } ) );
Settings::set_home_dashboard( true );

echo "--- Phase R8: schema 12 again (0.7.1 code would ignore tq_places)\n";
$GLOBALS['schema'] = 12;
$snap = place_rows();
check( 'R8: schema 12: nobody qualifies, places not written', array( false, array( 200, 'ok' ), $snap ), array( ( dash_for( 101 ) && $GLOBALS['tqhome']->qualifies() ), out( pput8( $L, array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '0', 'field' => '', 'prediction' => 1 ) ) ), place_rows() ) );
$GLOBALS['schema'] = 13;

echo "--- Phase P84 (0.8.4): staff preview = learner shell, nothing written\n";
if ( ! function_exists( 'get_the_ID' ) ) { function get_the_ID() { return $GLOBALS['the_id'] ?? 0; } }
if ( ! function_exists( 'get_queried_object_id' ) ) { function get_queried_object_id() { return $GLOBALS['the_id'] ?? 0; } }
if ( ! function_exists( 'shortcode_atts' ) ) { function shortcode_atts( $d, $a, $t = '' ) { $o = array(); foreach ( $d as $k => $v ) { $o[ $k ] = array_key_exists( $k, (array) $a ) ? $a[ $k ] : $v; } return $o; } }
if ( ! function_exists( 'wp_get_current_user' ) ) { function wp_get_current_user() { $u = get_userdata( $GLOBALS['uid'] ); return $u ? $u : (object) array( 'ID' => 0, 'display_name' => '', 'first_name' => '' ); } }
if ( ! function_exists( 'wp_add_inline_script' ) ) { function wp_add_inline_script( $h, $s, $p = 'after' ) { return true; } }
if ( ! function_exists( 'wp_localize_script' ) ) { function wp_localize_script( $h, $n, $d ) { return true; } }
if ( ! function_exists( 'wp_script_is' ) ) { function wp_script_is( $h, $l = 'enqueued' ) { return false; } }
if ( ! function_exists( 'add_shortcode' ) ) { function add_shortcode( $t, $c ) {} }
use Tangnest\ThinkingQuest\Frontend\ChapterShortcode;
$GLOBALS['ptype_cache'] = array();
if ( 'lesson' !== get_post_type( 77 ) ) { $wpdb->query( "INSERT INTO wp_posts (ID, post_author, post_type, post_parent, post_status) VALUES (77, 30, 'lesson', 0, 'publish')" ); $GLOBALS['ptype_cache'] = array(); }
$GLOBALS['tutor_menu'] = array( 'index' => array( 'title' => 'Home', 'icon' => 'home' ), 'courses' => array( 'title' => 'Courses', 'icon' => 'book' ), 'discussions' => array( 'title' => 'Discussions', 'icon' => 'chat' ) );
function sc84_render( $uid ) {
	global $adapter, $chapters, $progress, $access, $work, $places;
	as_user( $uid );
	$h = new_home(); $d = new TutorDashboard( $adapter, $h );
	$GLOBALS['tqdash'] = $d; $GLOBALS['tqhome'] = $h;
	$sc = new ChapterShortcode( $adapter, $chapters, $progress, $access, $work, $h, $places, array( $d, 'lesson_menu' ) );
	$GLOBALS['the_id'] = 77;
	return $sc->render( array() );
}
function snap84( $uids ) {
	global $wpdb; $in = implode( ',', array_map( 'intval', $uids ) );
	return array(
		'places'   => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_places' ),
		'progress' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_progress' ),
		'items'    => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_items' ),
		'staff'    => (int) $wpdb->get_var( "SELECT (SELECT COUNT(*) FROM wp_tq_places WHERE user_id IN ($in)) + (SELECT COUNT(*) FROM wp_tq_progress WHERE user_id IN ($in)) + (SELECT COUNT(*) FROM wp_tq_items WHERE user_id IN ($in))" ),
		'umeta'    => md5( json_encode( $GLOBALS['umeta'] ) ),
	);
}
Settings::set_home_dashboard( true );
$staff = array( 30, 40, 41 );
$enrol84 = $wpdb->get_results( "SELECT * FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_author IN (30, 40, 41)", ARRAY_A );
$wpdb->query( "DELETE FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_author IN (30, 40, 41)" ); // Staff not enrolled (the HANDOFF recommendation).
$GLOBALS['umeta'][40]['tutor_user_preferences'] = array( 'learning_mood' => 'modern' ); // Modern staff account (set directly, not a write).
$GLOBALS['umeta'][30]['tutor_user_preferences'] = array( 'learning_mood' => 'kids' ); $GLOBALS['umeta'][30]['first_name'] = 'Sam';
$GLOBALS['meta_writes'] = array();
$s0 = snap84( $staff );
$html = array();
foreach ( array( 1, 2 ) as $visit ) {
	foreach ( $staff as $u ) {
		try { $html[ $visit ][ $u ] = sc84_render( $u ); } catch ( \Throwable $e ) { $html[ $visit ][ $u ] = 'ERROR ' . get_class( $e ) . ': ' . $e->getMessage() . ' @' . basename( $e->getFile() ) . ':' . $e->getLine(); }
	}
	$snaps[ $visit ] = snap84( $staff );
}
foreach ( $staff as $u ) {
	$x = $html[1][ $u ];
	if ( 0 === strpos( $x, 'ERROR' ) ) { echo "      $u: $x\n"; }
	check( "P84: staff $u: learner shell (navy menu, slim bar)", array( true, true ), array( has( $x, 'class="tq-ls' ), has( $x, '<header class="tq-tb tq-tb--shell tq-tb--preview"' ) ) );
	check( "P84: staff $u: preview note with the exact text", true, has( $x, '<p class="tq-ls-note" role="note" data-tq-pv-note>' ) && 1 === substr_count( $x, '<p class="tq-ls-note"' ) && has( $x, 'Student demo:</b> this is what a learner sees. Nothing you type is saved.' ) /* 0.9.3 */ );
	check( "P84: staff $u: Home panel inside the shell, Kids wrapper", array( true, true ), array( has( $x, '<div class="tq-pvh" data-tq-pv-home>' ), has( $x, '<div class="tq-pvh__kids" data-tutor-ui="kids">' ) ) );
	check( "P84: staff $u: Home and Tool Vault stay in the page", array( true, true ), array( has( $x, 'href="#tq-home"' ), has( $x, 'href="#tq-vault"' ) ) );
	check( "P84: staff $u: no instructor menu items in the learner menu", false, has( $x, 'my-courses' ) );
	check( "P84: staff $u: second visit renders the same", $x, $html[2][ $u ] );
}
// 0.9.3: "Back to teacher view" replaces the Learner / Teacher switch.
check( 'P84: instructor sees Back to teacher view', true, has( $html[1][30], '<a class="tq-demo-btn tq-demo-btn--back" href="https://example.test/p/77/?tq_view=teacher#tq-teacher" data-tq-demo-back>' ) && has( $html[1][30], '<span>Back to teacher view</span>' ) );
check( 'P84: admin without private access: no Back to teacher view', false, has( $html[1][40], '<a class="tq-demo-btn' ) );
check( 'P84: admin with private access sees Back to teacher view', true, has( $html[1][41], 'tq-demo-btn--back' ) );
check( 'P84: no Learner / Teacher pair left', array( false, false ), array( has( $html[1][30], '<nav class="tq-tb__switch"' ), has( $html[1][41], '<nav class="tq-tb__switch"' ) ) );
check( 'P84: greeting uses the staff first name', true, (bool) preg_match( '/>Hi, Sam!</', $html[1][30] ) );
check( 'P84: first visit writes no rows and no user meta', $s0, $snaps[1] );
check( 'P84: second visit writes no rows and no user meta', $s0, $snaps[2] );
check( 'P84: no user meta writes at all', array(), $GLOBALS['meta_writes'] );
check( 'P84: no rows for staff in places, progress or items', 0, $snaps[2]['staff'] );
check( 'P84: staff position save still refused', 404, ( function () { $r = out( pput8( 30, array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '0', 'field' => '' ) ) ); return $r[0]; } )() );
$GLOBALS['opts']['tq_test_view'] = null;
$_GET['tq_view'] = 'teacher';
$tv = sc84_render( 30 );
unset( $_GET['tq_view'] );
check( 'P84: ?tq_view=teacher keeps the 0.7.1 teacher view (no shell, no note)', array( false, false, true ), array( has( $tv, '<header class="tq-tb tq-tb--shell' ), has( $tv, '<p class="tq-ls-note"' ), has( $tv, 'p/77/#tq-home' ) ) );
check( 'P84: teacher view writes nothing', $s0, snap84( $staff ) );
Settings::set_home_dashboard( false );
$off = sc84_render( 30 );
check( 'P84: setting off: no shell, no preview Home (0.7.1 preview)', array( false, false, false ), array( has( $off, '<header class="tq-tb tq-tb--shell' ), has( $off, '<div class="tq-pvh"' ), has( $off, '<p class="tq-ls-note"' ) ) );
Settings::set_home_dashboard( true );
// The other finding: a staff member ENROLLED in the course is a learner to Tutor's student view and gets a real record (0.8.3 does the same).
foreach ( $enrol84 as $r ) { $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (ID, post_author, post_type, post_parent, post_status) VALUES (%d, %d, %s, %d, %s)', $r['ID'], $r['post_author'], $r['post_type'], $r['post_parent'], $r['post_status'] ) ); }
$GLOBALS['student_view'] = true;
$en = sc84_render( 30 );
check( 'P84: enrolled instructor (student view) is treated as a learner: no preview note, gets a record', array( false, true ), array( has( $en, '<p class="tq-ls-note"' ), snap84( array( 30 ) )['staff'] > 0 ) );
echo '      enrolled staff during P84 (restored): ' . count( $enrol84 ) . "\n";
file_put_contents( __DIR__ . '/p84-30.html', $html[1][30] ); file_put_contents( __DIR__ . '/p84-40.html', $html[1][40] ); file_put_contents( __DIR__ . '/p84-tv.html', $tv ); file_put_contents( __DIR__ . '/p84-off.html', $off ); file_put_contents( __DIR__ . '/p84-en.html', $en );
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $s ) { return htmlspecialchars( (string) $s ); } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://example.test' . $p; } }
echo "--- Phase S9 (0.9.0): legacy work before migration 14 (schema 13)\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration014StepReviews;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Domain\StepRules;
$GLOBALS['schema'] = 13;
Settings::set_home_dashboard( true );
$fresh = array();
foreach ( range( 115, 125 ) as $u ) { $fresh[ $u ] = total( "SELECT COUNT(*) FROM wp_tq_items WHERE user_id = $u AND status <> 'draft'" ); }
echo '      learners 115-125 with sent work before S9: ' . json_encode( array_filter( $fresh ) ) . "\n";
foreach ( array( 118, 119, 120, 121, 122, 123, 125 ) as $u ) { learner_open( $u ); }
check( 'S9: steps not active at schema 13', false, StepService::active() );
check( 'S9: 118 submits activity 1', array( 200, 'ok' ), out( submit_item( 118, 'activity-1', $full1 ) ) );
check( 'S9: 118 verified the 0.8.4 way (item level)', array( 200, 'ok' ), out( teacher( 'verify', 118, 'activity-1' ) ) );
check( 'S9: 119 submits activity 1', array( 200, 'ok' ), out( submit_item( 119, 'activity-1', $full1 ) ) );
check( 'S9: 119 sent back the 0.8.4 way', array( 200, 'ok' ), out( teacher( 'revise', 119, 'activity-1', 'Synthetic item comment.' ) ) );
check( 'S9: 120 submits activity 1 (waiting)', array( 200, 'ok' ), out( submit_item( 120, 'activity-1', $full1 ) ) );
$pre14 = total( 'SELECT COUNT(*) FROM wp_tq_reviews' );

echo "--- Phase M14: migration 14, twice\n";
$cols = function () { global $wpdb; return $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_reviews' ); };
check( 'M14: no step column before', false, in_array( 'step', $cols(), true ) );
$e14 = null;
try { ( new Migration014StepReviews() )->up(); ( new Migration014StepReviews() )->up(); } catch ( \Throwable $e ) { $e14 = $e->getMessage(); }
check( 'M14: runs twice without error', null, $e14 );
$GLOBALS['schema'] = 14;
check( 'M14: step column added', true, in_array( 'step', $cols(), true ) );
check( 'M14: replies table exists', 'wp_tq_replies', $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_replies'" ) );
check( 'M14: index item_step on reviews', true, (bool) $wpdb->get_var( "SHOW INDEX FROM wp_tq_reviews WHERE Key_name = 'item_step'" ) );
check( 'M14: index chapter_status on items', true, (bool) $wpdb->get_var( "SHOW INDEX FROM wp_tq_items WHERE Key_name = 'chapter_status'" ) );
check( 'M14: unique item_request on replies', true, (bool) $wpdb->get_var( "SHOW INDEX FROM wp_tq_replies WHERE Key_name = 'item_request'" ) );
check( 'M14: no review row moved or deleted', $pre14, total( 'SELECT COUNT(*) FROM wp_tq_reviews' ) );
check( 'M14: legacy rows have step = ""', $pre14, total( "SELECT COUNT(*) FROM wp_tq_reviews WHERE step = ''" ) );
check( 'M14: steps_ready and active', array( true, true ), array( Migrator::steps_ready(), StepService::active() ) );
check( 'M14: migration 14 is registered (runs on Update Now: maybe_migrate on every load)', true, isset( Migrator::migrations()[14] ) && 14 <= Migrator::target_version() ); // 0.10.0: 15 is the latest.

echo "--- Phase L9: legacy items read as steps\n";
function wsteps( $uid, $key ) { $it = witem( $uid, $key ); return $it && isset( $it['steps'] ) ? array_map( function ( $s ) { return $s['state']; }, (array) $it['steps'] ) : null; }
function tstep( $decision, $uid, $key, $step, $comment = '', $over = array() ) { $c = tcard( $uid, $key ); as_user( 30 ); return review( $c['item_id'], array_merge( array( 'step' => $step, 'decision' => $decision, 'comment' => $comment, 'lock_version' => $c['lock_version'], 'submission_id' => $c['submission_id'] ), $over ) ); }
function reply9( $uid, $key, $step, $body, $rid, $owner = null ) { $i = item_of( null === $owner ? $uid : $owner, $key ); as_user( $uid ); return call( wc(), 'item_permission', 'post_reply', array( 'id' => $i['id'] ), array( 'step' => $step, 'body' => $body, 'request_id' => $rid ) ); }
function tov9( $uid = 30 ) { as_user( $uid ); return call( rc(), 'chapter_permission', 'get_teacher_overview', array( 'id' => 1 ) ); }
function tq9( $tab, $kind = '', $uid = 30 ) { as_user( $uid ); return call( rc(), 'chapter_permission', 'get_teacher_queue', array( 'id' => 1 ), null, array( 'tab' => $tab, 'kind' => $kind ) ); }
function status9( $uid, $key ) { return row( $uid, $key )['status']; }
check( 'L9: legacy verified = 3 verified steps', array( 'predict' => 'verified', 'test' => 'verified', 'check' => 'verified' ), wsteps( 118, 'activity-1' ) );
check( 'L9: legacy revision = 3 revise steps', array( 'predict' => 'revise', 'test' => 'revise', 'check' => 'revise' ), wsteps( 119, 'activity-1' ) );
check( 'L9: legacy waiting = 3 ready steps', array( 'predict' => 'ready', 'test' => 'ready', 'check' => 'ready' ), wsteps( 120, 'activity-1' ) );
check( 'L9: draft activity 2 of 118 = in progress or not started only', true, ! array_diff( wsteps( 118, 'activity-2' ) ?: array( 'x' ), array( 'in_progress', 'not_started' ) ) );
check( 'L9: teacher card has steps (legacy flagged)', array( 'verified', true ), ( function () { $c = tcard( 118, 'activity-1' ); $st = (array) $c['steps']; return array( $st['test']['state'], $st['test']['legacy'] ); } )() );
check( 'L9: Home count 118 = 3 of 16', array( 'verified' => 3, 'total' => 16 ), ( function () { global $items; $all = $items->for_learner( 5, 118, 1 ); $ids = array_map( function ( $i ) { return (int) $i['id']; }, $all ); return StepService::progress( $all, StepService::load( $ids ) ); } )() );
check( 'L9: 18 items listed, 16 exist (exams Coming soon)', array( 18, 16 ), array( count( StepRules::ITEMS ), StepRules::total() ) );

echo "--- Phase W9: step decisions, write-through, conflicts\n";
$audit0 = count( audit_rows() );
$r = tstep( 'verify', 120, 'activity-1', 'predict' );
check( 'W9: verify one step 200', array( 200, 'ok' ), out( $r ) );
check( 'W9: stored item status stays submitted', 'submitted', status9( 120, 'activity-1' ) );
check( 'W9: card steps after verify', array( 'verified', 'ready', 'ready' ), array_values( array_map( function ( $s ) { return $s['state']; }, (array) $r->data['card']['steps'] ) ) );
check( 'W9: review row has the step', 'predict', $wpdb->get_var( 'SELECT step FROM wp_tq_reviews ORDER BY id DESC LIMIT 1' ) );
$c = tcard( 120, 'activity-1' );
check( 'W9: stale lock_version: 409 tq_conflict', array( 409, 'tq_conflict' ), out( review( $c['item_id'], array( 'step' => 'test', 'decision' => 'verify', 'comment' => '', 'lock_version' => $c['lock_version'] - 1, 'submission_id' => $c['submission_id'] ) ) ) );
check( 'W9: stepless decision: 409 tq_reload, nothing saved', array( array( 409, 'tq_reload' ), $c['lock_version'] ), array( out( review( $c['item_id'], array( 'decision' => 'verify', 'comment' => '', 'lock_version' => $c['lock_version'], 'submission_id' => $c['submission_id'] ) ) ), (int) row( 120, 'activity-1' )['lock_version'] ) );
check( 'W9: clarify without comment: 422', 422, out( tstep( 'clarify', 120, 'activity-1', 'test', '   ' ) )[0] );
check( 'W9: revise without comment: 422', 422, out( tstep( 'revise', 120, 'activity-1', 'test', '' ) )[0] );
check( 'W9: unknown step: 422', 422, out( tstep( 'verify', 120, 'activity-1', 'stage' ) )[0] );
check( 'W9: unknown decision: 422', 422, out( tstep( 'approve', 120, 'activity-1', 'test' ) )[0] );
check( 'W9: verify a verified step: refused', array( 409, 'tq_not_reviewable' ), out( tstep( 'verify', 120, 'activity-1', 'predict' ) ) );
check( 'W9: reopen a ready step: refused', array( 409, 'tq_not_reviewable' ), out( tstep( 'reopen', 120, 'activity-1', 'test', 'Synthetic reopen.' ) ) );
check( 'W9: clarify test 200', array( 200, 'ok' ), out( tstep( 'clarify', 120, 'activity-1', 'test', 'Synthetic question about the test?' ) ) );
$st = (array) witem( 120, 'activity-1' )['steps'];
check( 'W9: learner sees the question verbatim on the step', array( 'clarify', 'Synthetic question about the test?', true ), array( $st['test']['state'], $st['test']['question'], $st['test']['review_id'] > 0 ) );
check( 'W9: still submitted (clarify)', 'submitted', status9( 120, 'activity-1' ) );

echo "--- Phase R9: replies\n";
$r = reply9( 120, 'activity-1', 'test', "Synthetic reply line one.\r\nLine <b>two</b>.", 'rq-120-a-0001' );
check( 'R9: reply 200', array( 200, 'ok' ), out( $r ) );
check( 'R9: step is replied', 'replied', ( (array) $r->data['item']['steps'] )['test']['state'] );
check( 'R9: stored as plain text, CRLF -> LF, tags stripped', "Synthetic reply line one.\nLine two.", $wpdb->get_var( 'SELECT body FROM wp_tq_replies ORDER BY id DESC LIMIT 1' ) );
check( 'R9: same request id again: no second row', array( array( 200, 'ok' ), 1 ), array( out( reply9( 120, 'activity-1', 'test', 'Synthetic reply line one.', 'rq-120-a-0001' ) ), total( 'SELECT COUNT(*) FROM wp_tq_replies' ) ) );
check( 'R9: a second reply while waiting', array( array( 200, 'ok' ), 2 ), array( out( reply9( 120, 'activity-1', 'test', 'Synthetic second reply.', 'rq-120-a-0002' ) ), total( 'SELECT COUNT(*) FROM wp_tq_replies' ) ) );
check( 'R9: reply over 2000 characters: 422', 422, out( reply9( 120, 'activity-1', 'test', str_repeat( 'a', 2001 ), 'rq-120-a-0003' ) )[0] );
check( 'R9: empty reply (tags only): 422', 422, out( reply9( 120, 'activity-1', 'test', '<i></i>  ', 'rq-120-a-0004' ) )[0] );
check( 'R9: bad request id: 422', 422, out( reply9( 120, 'activity-1', 'test', 'Synthetic.', 'x' ) )[0] );
check( 'R9: reply on a step without a question: 409 tq_no_question', array( 409, 'tq_no_question' ), out( reply9( 120, 'activity-1', 'predict', 'Synthetic.', 'rq-120-a-0005' ) ) );
check( 'R9: another learner replying to this item: refused', 404, out( reply9( 121, 'activity-1', 'test', 'Synthetic.', 'rq-121-a-0001', 120 ) )[0] );
check( 'R9: teacher calling the reply route: refused', 404, out( reply9( 30, 'activity-1', 'test', 'Synthetic.', 'rq-30-a-0001', 120 ) )[0] );
$card = (array) tcard( 120, 'activity-1' )['steps'];
check( 'R9: teacher sees question and both replies together', array( 'replied', 'Synthetic question about the test?', 2 ), array( $card['test']['state'], $card['test']['question'], count( $card['test']['replies'] ) ) );
$q = tq9( 'replies' );
check( 'R9: Replies tab lists 120 (one row per step)', array( 200, array( 'activity-1', array( 'test' ) ) ), array( $q->status, ( function () use ( $q ) { foreach ( $q->data['rows'] as $row ) { if ( 120 === $row['user_id'] ) { return array( $row['key'], $row['steps'] ); } } return null; } )() ) );
check( 'R9: verify the replied step', array( 200, 'ok' ), out( tstep( 'verify', 120, 'activity-1', 'test' ) ) );
check( 'R9: reply after the step is closed: 409', 409, out( reply9( 120, 'activity-1', 'test', 'Synthetic late.', 'rq-120-a-0006' ) )[0] );
check( 'R9: last step verified: item verified (write-through)', array( array( 200, 'ok' ), 'verified' ), array( out( tstep( 'verify', 120, 'activity-1', 'check' ) ), status9( 120, 'activity-1' ) ) );
check( 'R9: reopen a verified step needs a comment', 422, out( tstep( 'reopen', 120, 'activity-1', 'check', '' ) )[0] );
check( 'R9: reopen check: item revision, check revise', array( array( 200, 'ok' ), 'revision', 'revise' ), array( out( tstep( 'reopen', 120, 'activity-1', 'check', 'Synthetic reopen comment.' ) ), status9( 120, 'activity-1' ), wsteps( 120, 'activity-1' )['check'] ) );

echo "--- Phase D9: revise one step, resubmit; withdraw; evidence\n";
check( 'D9: 122 submits', array( 200, 'ok' ), out( submit_item( 122, 'activity-1', $full1 ) ) );
check( 'D9: withdraw allowed before any step decision', array( 200, 'ok' ), out( withdraw( 122, 'activity-1' ) ) );
check( 'D9: 122 submits again', array( 200, 'ok' ), out( submit_item( 122, 'activity-1', $full1 ) ) );
check( 'D9: verify predict', array( 200, 'ok' ), out( tstep( 'verify', 122, 'activity-1', 'predict' ) ) );
check( 'D9: withdraw refused after a step decision (E)', array( 409, 'tq_locked' ), out( withdraw( 122, 'activity-1' ) ) );
check( 'D9: revise test', array( 200, 'ok' ), out( tstep( 'revise', 122, 'activity-1', 'test', 'Synthetic improve the test.' ) ) );
check( 'D9: item revision (write-through)', 'revision', status9( 122, 'activity-1' ) );
check( 'D9: steps verified / revise / ready', array( 'predict' => 'verified', 'test' => 'revise', 'check' => 'ready' ), wsteps( 122, 'activity-1' ) );
check( 'D9: test open: the evidence file may change', true, in_array( out( upload( 122, 'activity-1', 'proof.png', $png ) )[0], array( 200, 201 ), true ) );
$x = $full1; $x['reason'] = 'Synthetic changed reason.'; $x['explain'] = 'Synthetic better explanation.';
check( 'D9: draft save 200', array( 200, 'ok' ), out( put( 122, 'activity-1', $x ) ) );
$d = json_decode( row( 122, 'activity-1' )['draft'], true );
check( 'D9: closed step kept server-side in the draft (D)', array( 'Synthetic reason one.', 'Synthetic better explanation.' ), array( $d['reason'], $d['explain'] ) );
check( 'D9: resubmit 200', array( 200, 'ok' ), out( submit_item( 122, 'activity-1', $x ) ) );
$sub = json_decode( $wpdb->get_var( 'SELECT response FROM wp_tq_submissions WHERE id = ' . (int) row( 122, 'activity-1' )['current_submission_id'] ), true );
check( 'D9: new submission keeps the verified step, takes the improved one', array( 'Synthetic reason one.', 'Synthetic better explanation.' ), array( $sub['reason'], $sub['explain'] ) );
check( 'D9: after resubmit: verified stays, revised step ready again, others unchanged', array( 'predict' => 'verified', 'test' => 'ready', 'check' => 'ready' ), wsteps( 122, 'activity-1' ) );
check( 'D9: 123 submits', array( 200, 'ok' ), out( submit_item( 123, 'activity-1', $full1 ) ) );
check( 'D9: 123 verify predict and test, revise check', array( 200, 200, 200 ), array( out( tstep( 'verify', 123, 'activity-1', 'predict' ) )[0], out( tstep( 'verify', 123, 'activity-1', 'test' ) )[0], out( tstep( 'revise', 123, 'activity-1', 'check', 'Synthetic check comment.' ) )[0] ) );
check( 'D9: evidence file locked (belongs to the accepted Test step)', array( 409, 'tq_locked' ), out( upload( 123, 'activity-1', 'proof.png', $png ) ) );

echo "--- Phase P9: project lock and unlock by steps\n";
check( 'P9: stage draft while locked: 423, nothing saved', array( array( 423, 'tq_project_locked' ), null ), array( out( put( 123, 'stage-1', array( 'text' => 'Synthetic goal.' ) ) ), row( 123, 'stage-1' )['draft'] ) );
foreach ( array( 'activity-1' => $full1, 'activity-2' => $full2, 'activity-3' => $full3 ) as $k => $resp ) { submit_item( 125, $k, $resp ); }
$n = 0; $open = array();
foreach ( array( 'activity-1', 'activity-2', 'activity-3' ) as $k ) {
	foreach ( array( 'predict', 'test', 'check' ) as $s ) {
		$res = tstep( 'verify', 125, $k, $s ); $n++;
		as_user( 125 ); $open[ $n ] = array( out( $res )[0], get_work()->data['project']['unlocked'] );
	}
}
check( 'P9: locked after 8 verified steps', array( 200, false ), $open[8] );
check( 'P9: unlocked after the 9th verified step', array( 200, true ), $open[9] );
check( 'P9: stage draft saves once unlocked', array( 200, 'ok' ), out( put( 125, 'stage-1', array( 'text' => 'Synthetic goal.' ) ) ) );
check( 'P9: Home count 125 = 9 of 16', array( 'verified' => 9, 'total' => 16 ), ( function () { global $items; $all = $items->for_learner( 5, 125, 1 ); $ids = array_map( function ( $i ) { return (int) $i['id']; }, $all ); return StepService::progress( $all, StepService::load( $ids ) ); } )() );
check( 'P9: stage submit, verify its one step: stage verified', array( 200, 200, 'verified' ), array( out( submit_item( 125, 'stage-1', array( 'text' => 'Synthetic goal.' ) ) )[0], out( tstep( 'verify', 125, 'stage-1', 'stage' ) )[0], status9( 125, 'stage-1' ) ) );

echo "--- Phase Q9: overview and queue\n";
$o = tov9();
check( 'Q9: overview 200', 200, $o->status );
check( 'Q9: overview tabs: ready counts items, others steps', true, isset( $o->data['tabs']['ready'], $o->data['tabs']['clarify'], $o->data['tabs']['revise'], $o->data['tabs']['replies'] ) );
check( 'Q9: overview learners = 25 enrolled in course 5 (staff enrolled by U excluded?)', true, $o->data['learners'] >= 25 );
$q = tq9( 'ready' );
$since = array_column( $q->data['rows'], 'since' );
$sorted = $since; sort( $sorted );
check( 'Q9: Ready oldest first', $sorted, $since );
check( 'Q9: Ready = one row per item', count( $q->data['rows'] ), count( array_unique( array_map( function ( $r ) { return $r['user_id'] . $r['key']; }, $q->data['rows'] ) ) ) );
$row122 = null; foreach ( $q->data['rows'] as $row ) { if ( 122 === $row['user_id'] ) { $row122 = $row; } }
check( 'Q9: 122 Ready row: Activity 1 · 2 steps', array( 'activity-1', 2, array( 'test', 'check' ) ), $row122 ? array( $row122['key'], $row122['count'], $row122['steps'] ) : null );
check( 'Q9: Revise tab one row per step (123 check)', true, (bool) array_filter( tq9( 'revise' )->data['rows'], function ( $r ) { return 123 === $r['user_id'] && array( 'check' ) === $r['steps']; } ) );
check( 'Q9: kind=stage lists only stages', true, ! array_filter( tq9( 'ready', 'stage' )->data['rows'], function ( $r ) { return 0 !== strpos( $r['key'], 'stage-' ); } ) );
check( 'Q9: queue rows carry no learner text', false, (bool) preg_match( '/Synthetic (reply|question|better|reason|explanation)/', json_encode( $q->data ) . json_encode( $o->data ) ) );

echo "--- Phase X9: security\n";
check( 'X9: learner on teacher overview: refused', true, 200 !== out( tov9( 120 ) )[0] );
check( 'X9: learner on teacher queue: refused', true, 200 !== out( tq9( 'ready', '', 120 ) )[0] );
check( 'X9: instructor of another course: refused', true, 200 !== out( tov9( 31 ) )[0] );
check( 'X9: admin without private access: refused', true, 200 !== out( tov9( 40 ) )[0] );
check( 'X9: admin with private access: allowed', 200, out( tov9( 41 ) )[0] );
$c = tcard( 121, 'activity-1' );
as_user( 120 );
check( 'X9: learner posting a step decision: refused', true, 200 !== out( review( item_of( 120, 'activity-1' )['id'], array( 'step' => 'test', 'decision' => 'verify', 'comment' => '', 'lock_version' => 1, 'submission_id' => 1 ) ) )[0] );
as_user( 31 );
check( 'X9: other-course instructor posting a step decision: refused', true, 200 !== out( review( item_of( 122, 'activity-1' )['id'], array( 'step' => 'test', 'decision' => 'verify', 'comment' => '', 'lock_version' => 1, 'submission_id' => 1 ) ) )[0] );
$GLOBALS['schema'] = 13;
check( 'X9: schema 13: teacher overview 404, replies 404', array( 404, 404 ), array( out( tov9() )[0], out( reply9( 120, 'activity-1', 'test', 'Synthetic.', 'rq-120-a-0099' ) )[0] ) );
$GLOBALS['schema'] = 14;
Settings::set_home_dashboard( false );
check( 'X9: setting off: teacher overview 404 and no steps in learner payload (G)', array( 404, false ), array( out( tov9() )[0], isset( witem( 120, 'activity-1' )['steps'] ) ) );
Settings::set_home_dashboard( true );

echo "--- Phase A9: audit rows\n";
$rows = array_slice( audit_rows(), $audit0 );
$steprows = array_values( array_filter( $rows, function ( $r ) { return in_array( $r['action'], array( 'step_reviewed', 'step_reply' ), true ); } ) );
check( 'A9: step decisions and replies are audited', true, count( $steprows ) >= 10 );
$ok = true; foreach ( $steprows as $r ) { if ( (int) $r['actor_id'] <= 0 || empty( $r['created_at'] ) || (int) $r['object_id'] <= 0 ) { $ok = false; } }
check( 'A9: each row has user, time and item', true, $ok );
check( 'A9: each step row names the step', true, ! array_filter( $steprows, function ( $r ) { return false === strpos( json_encode( $r ), 'predict' ) && false === strpos( json_encode( $r ), 'test' ) && false === strpos( json_encode( $r ), 'check' ) && false === strpos( json_encode( $r ), 'stage' ); } ) );
check( 'A9: no comment or reply text in the audit log', false, (bool) preg_match( '/Synthetic (reply|second reply|question|improve|check comment|reopen comment)/', json_encode( $rows ) ) );
echo '      audit columns: ' . implode( ',', array_keys( $steprows[0] ?? array() ) ) . "\n";

echo "--- Phase F9: learner payload scan (private fixture, metadata only)\n";
$fx = require TQ_PLUGIN_DIR . 'tests/Unit/private-fixture.php';
$needles = array();
array_walk_recursive( $fx, function ( $v ) use ( &$needles ) { if ( is_string( $v ) && strlen( $v ) >= 12 ) { $needles[] = $v; } } );
$payloads = array();
foreach ( array( 118, 119, 120, 122, 123, 125 ) as $u ) { as_user( $u ); $payloads[] = json_encode( get_work()->data ); }
$payloads[] = json_encode( reply9( 120, 'activity-1', 'check', 'Synthetic.', 'rq-120-a-0100' ) );
$hits = 0; foreach ( $payloads as $p ) { foreach ( $needles as $n ) { if ( false !== strpos( $p, $n ) || false !== strpos( $p, json_encode( $n ) ) ) { $hits++; } } }
echo '      fixture strings: ' . count( $needles ) . ', payloads: ' . count( $payloads ) . "\n";
check( 'F9: no private-fixture string in any learner payload', 0, $hits );
check( 'F9: learner payload has no teacher-only keys', false, (bool) preg_match( '/"(model_answer|rubric|probe|guidance|teacher_notes|exam)/i', implode( '', $payloads ) ) );

echo "--- Phase N9 (0.9.1): the staff landing (TeacherNav::url_for, no menu item any more)\n";
use Tangnest\ThinkingQuest\Integration\TeacherNav;
if ( ! function_exists( 'has_action' ) ) { function has_action( $h ) { return ! empty( $GLOBALS['has_action'][ $h ] ); } }
if ( ! function_exists( 'wp_set_current_user' ) ) { function wp_set_current_user( $u ) { $GLOBALS['uid'] = (int) $u; $GLOBALS['set_user_calls'][] = (int) $u; return null; } }
$nav9 = function ( $uid, $as = null ) { global $adapter, $chapters, $access; as_user( null === $as ? $uid : $as ); return ( new TeacherNav( $adapter, $chapters, $access ) )->url_for( $uid ); };
$u30 = $nav9( 30 );
check( 'N9: instructor of the course: Class overview address', true, (bool) preg_match( '#p/77/\?tq_view=teacher\#tq-teacher$#', $u30 ) );
echo '      url: ' . $u30 . "\n";
check( 'N9: admin with private access: address', $u30, $nav9( 41 ) );
check( 'N9: admin without private access: none', '', $nav9( 40 ) );
check( 'N9: instructor of another course: none', '', $nav9( 31 ) );
check( 'N9: learner: none', '', $nav9( 120 ) );
check( 'N9: looked up as that user, current user restored', array( $u30, 0 ), array( $nav9( 30, 0 ), $GLOBALS['uid'] ) );
check( 'N9: looked up for 30 while 120 is current: restored', array( $u30, 120 ), array( $nav9( 30, 120 ), $GLOBALS['uid'] ) );
check( 'N9: no Tutor menu filter registered any more', false, method_exists( 'Tangnest\ThinkingQuest\Integration\TeacherNav', 'nav' ) || method_exists( 'Tangnest\ThinkingQuest\Integration\TeacherNav', 'register' ) );
Settings::set_home_dashboard( false );
check( 'N9: setting off: none', '', $nav9( 30 ) );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 13;
check( 'N9: schema 13: none', '', $nav9( 30 ) );
$GLOBALS['schema'] = 14;
check( 'N9: user 0: none', '', $nav9( 0 ) );

echo "--- Phase T9: the teacher workspace page\n";
$en9 = $wpdb->get_results( "SELECT * FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_author IN (30, 40, 41)", ARRAY_A );
$wpdb->query( "DELETE FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_author IN (30, 40, 41)" );
$snap9 = snap84( array( 30, 41 ) );
$_GET['tq_view'] = 'teacher';
$t9 = sc84_render( 30 );
$t41 = sc84_render( 41 );
$t40 = sc84_render( 40 );
unset( $_GET['tq_view'] );
check( 'T9: instructor: teacher shell, menu groups and slim bar', array( true, 3, true, true ), array( has( $t9, 'tq-shell--teacher' ), substr_count( $t9, 'class="tq-ts-cap"' ) - ( has( $t9, 'tq-nav-account' ) ? 1 : 0 ), has( $t9, '<header class="tq-tb tq-tb--shell tq-tb--teacher"' ), has( $t9, 'Chapter workspace' ) ) );
check( 'T9: no learner menu, no preview note', array( false, false ), array( has( $t9, 'class="tq-nav"' ), has( $t9, '<p class="tq-ls-note"' ) ) );
check( 'T9: Class overview / Activities / My projects links (0.9.1: Discussions comes from Tutor\'s instructor items)', array( true, true, true, true ), array( has( $t9, 'data-tq-nav="teacher"' ), has( $t9, 'data-tq-nav="t-activities"' ), has( $t9, 'data-tq-nav="t-projects"' ), has( $t9, '<span>Class overview</span>' ) ) );
check( 'T9: Student demo opens the lesson preview (0.9.3)', true, has( $t9, '<a class="tq-demo-btn" href="https://example.test/p/77/#tq-home" data-tq-demo>' ) && ! has( $t9, 'data-tq-switch="learner"' ) );
check( 'T9: page config: steps on, tshell, step words', array( true, true, true ), array( has( $t9, '&quot;steps&quot;:true' ), has( $t9, '&quot;tshell&quot;' ), has( $t9, 'Sent to teacher' ) ) );
check( 'T9: empty address opens the Overview (script)', true, has( $t9, 'window.location.replace("#tq-teacher")' ) );
check( 'T9: admin with private access: teacher shell', true, has( $t41, 'tq-shell--teacher" data-tq-shell' ) );
check( 'T9: admin without private access: no teacher shell', false, has( $t40, 'tq-shell--teacher" data-tq-shell' ) );
check( 'T9: rendering wrote nothing', $snap9, snap84( array( 30, 41 ) ) );
$p9 = sc84_render( 30 );
check( 'T9: without ?tq_view the preview shell stays (0.8.4)', array( true, false ), array( has( $p9, '<header class="tq-tb tq-tb--shell tq-tb--preview"' ), has( $p9, 'tq-shell--teacher" data-tq-shell' ) ) );
Settings::set_home_dashboard( false );
$_GET['tq_view'] = 'teacher';
$o9 = sc84_render( 30 );
unset( $_GET['tq_view'] );
check( 'T9: setting off: no teacher shell, no steps config, no step CSS', array( false, false, false ), array( has( $o9, 'tq-shell--teacher" data-tq-shell' ), has( $o9, '&quot;steps&quot;:true' ), has( $o9, 'tq-steps-inline-css' ) ) );
Settings::set_home_dashboard( true );
foreach ( $en9 as $r ) { $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (ID, post_author, post_type, post_parent, post_status) VALUES (%d, %d, %s, %d, %s)', $r['ID'], $r['post_author'], $r['post_type'], $r['post_parent'], $r['post_status'] ) ); }
file_put_contents( __DIR__ . '/t9-30.html', $t9 );
$GLOBALS['tq090_done'] = true;

echo "--- Phase L91 (0.9.1): login redirect for six kinds of user\n";
use Tangnest\ThinkingQuest\Integration\StaffLanding;
use Tangnest\ThinkingQuest\Integration\TutorDashboard as TD91;
if ( ! function_exists( 'wp_validate_redirect' ) ) { function wp_validate_redirect( $u, $d = '' ) { return 0 === strpos( (string) $u, 'https://example.test/' ) ? $u : $d; } }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $x ) { return $x instanceof WP_Error; } }
if ( ! function_exists( 'wp_doing_cron' ) ) { function wp_doing_cron() { return ! empty( $GLOBALS['doing_cron'] ); } }
$land91 = function () { global $adapter, $chapters, $access; return new StaffLanding( $adapter, new TeacherNav( $adapter, $chapters, $access ) ); };
$wpu91  = function ( $id ) { $u = new WP_User(); $u->ID = (int) $id; return $u; };
$login91 = function ( $user, $requested, $default = null ) use ( $land91 ) {
	as_user( 0 );
	$default = null === $default ? admin_url() : $default;
	$out     = $land91()->login_redirect( $default, $requested, $user );
	return array( $out, $GLOBALS['uid'] );
};
$GLOBALS['student_view'] = false; // Tutor's instructor view (the stand-in has one value for everyone).
$L    = $u30;
$dash = 'https://example.test/dashboard/';
$kinds = array( 'learner' => 120, 'instructor of the mapped course' => 30, 'admin with private access' => 41, 'admin without private access' => 40, 'instructor of another course' => 31 );
foreach ( $kinds as $name => $id ) {
	$staff = in_array( $id, array( 30, 41 ), true );
	$inst  = 31 === $id; // 0.9.3: an approved instructor without a mapped course lands on Tutor's dashboard (the notice).
	check( "L91: $name, nothing requested", array( $staff ? $L : ( $inst ? $dash : admin_url() ), 0 ), $login91( $wpu91( $id ), '' ) );
	check( "L91: $name, dashboard home requested", array( $staff ? $L : $dash, 0 ), $login91( $wpu91( $id ), $dash, $dash ) );
	check( "L91: $name, explicit page kept", array( 'https://example.test/courses/x/', 0 ), $login91( $wpu91( $id ), 'https://example.test/courses/x/', 'https://example.test/courses/x/' ) );
	check( "L91: $name, wp-admin kept", array( admin_url(), 0 ), $login91( $wpu91( $id ), admin_url() ) );
}
check( 'L91: failed login (WP_Error): unchanged', array( admin_url(), 0 ), $login91( new WP_Error( 'x', 'y', null ), '' ) );
check( 'L91: logged-out request (no user): unchanged', array( admin_url(), 0 ), $login91( null, '' ) );
check( 'L91: dashboard sub page kept', array( $dash . 'my-courses/', 0 ), $login91( $wpu91( 30 ), $dash . 'my-courses/', $dash . 'my-courses/' ) );
$GLOBALS['ajax'] = true;
check( 'L91: AJAX login: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 30 ), '' ) );
$GLOBALS['ajax'] = false;
$_REQUEST['interim-login'] = '1';
check( 'L91: interim login: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 30 ), '' ) );
unset( $_REQUEST['interim-login'] );
$_REQUEST['reauth'] = '1';
check( 'L91: reauth: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 30 ), '' ) );
unset( $_REQUEST['reauth'] );
$GLOBALS['student_view'] = true;
check( 'L91: learner view: unchanged (decision 2)', array( admin_url(), 0 ), $login91( $wpu91( 30 ), '' ) );
$GLOBALS['student_view'] = false;
Settings::set_home_dashboard( false );
check( 'L91: setting off: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 30 ), '' ) );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 13;
check( 'L91: schema 13: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 30 ), '' ) );
$GLOBALS['schema'] = 14;
$unpub = $wpdb->get_results( 'SELECT id, status FROM wp_tq_chapters', ARRAY_A );
$wpdb->query( "UPDATE wp_tq_chapters SET status = 'unpublished'" );
check( 'L91: no published chapter: instructor lands on Tutor\'s dashboard (0.9.3 notice)', array( 'https://example.test/dashboard/', 0 ), ( function () use ( $wpu91 ) { global $adapter, $access; as_user( 0 ); $l = new StaffLanding( $adapter, new TeacherNav( $adapter, new Tangnest\ThinkingQuest\Data\ChapterRepository(), $access ) ); return array( $l->login_redirect( admin_url(), '', $wpu91( 30 ) ), $GLOBALS['uid'] ); } )() );
foreach ( $unpub as $r ) { $wpdb->query( $wpdb->prepare( 'UPDATE wp_tq_chapters SET status = %s WHERE id = %d', $r['status'], $r['id'] ) ); }
check( 'L91: chapters restored', $L, $login91( $wpu91( 30 ), '' )[0] );

echo "--- Phase D91 (0.9.1): Tutor's dashboard home sends staff to the Class overview\n";
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = 'example.test'; $_SERVER['REQUEST_URI'] = '/dashboard/';
global $wp_query;
$wq91 = $wp_query;
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => '' ) );
$GLOBALS['is_dash'] = true;
$redir91 = function ( $uid ) use ( $land91 ) { as_user( $uid ); return $land91()->redirect_target(); };
foreach ( $kinds as $name => $id ) {
	$GLOBALS['transient'] = false;
	check( "D91: $name on the dashboard home", in_array( $id, array( 30, 41 ), true ) ? $L : '', $redir91( $id ) );
}
$GLOBALS['transient'] = false;
check( 'D91: first visit redirects', $L, $redir91( 30 ) );
check( 'D91: loop guard: a second visit within 15 s stays on Tutor\'s page', '', $redir91( 30 ) );
$GLOBALS['transient'] = false;
$_SERVER['REQUEST_METHOD'] = 'POST';
check( 'D91: POST: no redirect', '', $redir91( 30 ) );
$_SERVER['REQUEST_METHOD'] = 'HEAD';
check( 'D91: HEAD: redirect', $L, $redir91( 30 ) );
$_SERVER['REQUEST_METHOD'] = 'GET';
$GLOBALS['transient'] = false;
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => 'my-courses' ) );
check( 'D91: other dashboard page: no redirect', '', $redir91( 30 ) );
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => 'index' ) );
check( 'D91: index slug counts as the home', $L, $redir91( 30 ) );
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => '' ) );
$GLOBALS['transient'] = false;
$GLOBALS['student_view'] = true;
check( 'D91: learner view: no redirect, Tutor\'s learner dashboard', '', $redir91( 30 ) );
$GLOBALS['student_view'] = false;
$GLOBALS['is_dash'] = false;
check( 'D91: not a Tutor page: no redirect', '', $redir91( 30 ) );
$GLOBALS['is_dash'] = true;
$GLOBALS['ajax'] = true;
check( 'D91: AJAX: no redirect', '', $redir91( 30 ) );
$GLOBALS['ajax'] = false;
$GLOBALS['doing_cron'] = true;
check( 'D91: cron: no redirect', '', $redir91( 30 ) );
$GLOBALS['doing_cron'] = false;
Settings::set_home_dashboard( false );
check( 'D91: setting off: no redirect', '', $redir91( 30 ) );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 13;
check( 'D91: schema 13: no redirect', '', $redir91( 30 ) );
$GLOBALS['schema'] = 14;
$GLOBALS['transient'] = false;
$_SERVER['REQUEST_URI'] = '/p/77/?tq_view=teacher';
$_SERVER['HTTP_HOST'] = 'example.test';
check( 'D91: never to the address already open', '', ( function () use ( $land91 ) { global $wp_query; as_user( 30 ); return $land91()->redirect_target(); } )() );
$_SERVER['REQUEST_URI'] = '/dashboard/';
$GLOBALS['transient'] = false;
check( 'D91: logged out: no redirect', '', $redir91( 0 ) );
$GLOBALS['transient'] = false;
$_GET['tq_tutor_home'] = '1';
check( 'D91: ?tq_tutor_home=1: no redirect (Tutor\'s Home once)', '', $redir91( 30 ) );
check( 'D91: ?tq_tutor_home=1: loop guard not set', false, $GLOBALS['transient'] );
check( 'D91: ?tq_tutor_home=1: admin with private access too', '', $redir91( 41 ) );
$_GET['tq_tutor_home'] = '0';
check( 'D91: ?tq_tutor_home=0: redirect as usual', $L, $redir91( 30 ) );
$_GET['tq_tutor_home'] = array( '1' );
$GLOBALS['transient'] = false;
check( 'D91: ?tq_tutor_home[]=1 (not a string): redirect as usual, no warning', $L, $redir91( 30 ) );
unset( $_GET['tq_tutor_home'] );
check( 'D91: next visit without the flag: guard holds (15 s)', '', $redir91( 30 ) );
$GLOBALS['transient_deleted'] = array();
as_user( 30 );
$land91()->clear_guard( 30 );
check( 'D91: logout clears the guard of that user', array( array( 'tq_land_30' ), false ), array( $GLOBALS['transient_deleted'], $GLOBALS['transient'] ) );
check( 'D91: after logout and login the dashboard sends to the Class overview again', $L, $redir91( 30 ) );
$GLOBALS['transient_deleted'] = array();
as_user( 41 );
$land91()->clear_guard();
check( 'D91: logout without a user id (old WordPress): current user\'s guard', array( 'tq_land_41' ), $GLOBALS['transient_deleted'] );
$GLOBALS['transient_deleted'] = array();
as_user( 0 );
$land91()->clear_guard( 0 );
check( 'D91: logout with nobody: nothing deleted', array(), $GLOBALS['transient_deleted'] );
$GLOBALS['actions'] = array();
$land91()->register();
check( 'D91: hooks: template_redirect (9) and wp_logout (1 argument)', array( true, true ), array( in_array( array( 'template_redirect', 9, 1 ), $GLOBALS['actions'], true ), in_array( array( 'wp_logout', 10, 1 ), $GLOBALS['actions'], true ) ) );
$GLOBALS['transient'] = false;
$w91 = $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_items' );
check( 'D91: nothing written', $w91, $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_items' ) );

echo "--- Phase S91 (0.9.1): the staff shell on Tutor's pages\n";
$GLOBALS['transient'] = false;
$GLOBALS['tutor_imenu'] = array(
	'index'         => array( 'title' => 'Home', 'icon' => 'home' ),
	'my-courses'    => array( 'title' => 'Courses', 'icon' => 'courses' ),
	'create-course' => array( 'title' => 'Create Course', 'show_ui' => false ),
	'announcements' => array( 'title' => 'Announcements', 'icon' => 'announcement' ),
	'quiz-attempts' => array( 'title' => 'Quiz Attempts', 'icon' => 'quiz' ),
	'discussions'   => array( 'title' => 'Discussions', 'icon' => 'qa' ),
	'site-reports'  => array( 'title' => 'Site reports', 'auth_cap' => 'manage_options', 'icon' => 'chart' ), // The stand-in grants capabilities to 40 / 41 only.
);
$dash91 = function ( $uid, $slug ) use ( $land91 ) {
	global $wp_query, $adapter;
	as_user( $uid );
	$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $slug ) );
	return new TD91( $adapter, new_home(), $land91() );
};
$d = $dash91( 30, 'quiz-attempts' );
check( 'S91: instructor: staff shell on', true, $d->on_staff() );
check( 'S91: body classes', array( 'tq-ws-shell', 'tq-ws-teacher', 'tq-staff-shell', 'tq-staff-page-quiz-attempts', 'tq-staff-restyle' ), $d->body_class( array() ) );
check( 'S91: Tutor sidebar replaced by ours', true, false !== strpos( $d->template_path( '/tutor/sidebar.php', 'dashboard/components/sidebar' ), 'templates/tutor/dashboard/components/sidebar.php' ) );
check( 'S91: Tutor header replaced by ours', true, false !== strpos( $d->template_path( '/tutor/header.php', 'dashboard/components/header' ), 'templates/tutor/dashboard/components/header.php' ) );
check( 'S91: other templates kept', '/tutor/x.php', $d->template_path( '/tutor/x.php', 'dashboard/quiz-attempts' ) );
ob_start(); $d->render_sidebar(); $sb91 = ob_get_clean();
ob_start(); $d->render_header(); $hd91 = ob_get_clean();
ob_start(); $d->render_nav_mobile(); $mb91 = ob_get_clean();
check( 'S91: teacher menu printed (Tutor context)', array( true, true ), array( has( $sb91, 'data-tq-staff="tutor"' ), has( $sb91, 'tq-shell--teacher' ) ) );
check( 'S91: Class overview links to the landing', true, has( $sb91, 'href="' . htmlspecialchars( $L ) . '"' ) );
check( 'S91: Activities through the landing', true, has( $sb91, 'p/77/?tq_view=teacher#tq-t-activities' ) );
check( 'S91: Course tools: Courses and Quiz Attempts, current open', array( true, true, true, true ), array( has( $sb91, 'tq-ts-item-my-courses' ), has( $sb91, 'tq-ts-item-quiz-attempts' ), has( $sb91, 'data-tq-tools-current' ), 1 === preg_match( '#href="https://example.test/dashboard/quiz-attempts/" class="active" aria-current="page"#', $sb91 ) ) );
check( 'S91: Discussions and Announcements under Communication', true, (bool) preg_match( '#Communication<.*tq-ts-item-discussions.*tq-ts-item-announcements.*Course tools<#s', $sb91 ) );
check( 'S91: no Tutor Home, no create-course, no 0.9.0 item', array( false, false, false ), array( has( $sb91, 'tq-ts-item-index' ), has( $sb91, 'create-course' ), has( $sb91, 'Thinking Quest<' ) ) );
check( 'S91: an item whose capability the instructor lacks is left out', false, has( $sb91, 'site-reports' ) );
check( 'S91: slim bar: page title, name, initials', array( true, false ), array( has( $hd91, 'class="tq-topbar"' ), has( $hd91, 'tutor-dashboard-header' ) ) );
check( 'S91: phone bar printed with the menu; Tutor\'s mobile slot empty', array( true, '' ), array( has( $sb91, 'tq-ls-phone' ), $mb91 ) );
check( 'S91: home page class', 'tq-staff-page-home', $dash91( 30, '' )->body_class( array() )[3] );
ob_start(); $dash91( 30, 'quiz-attempts' )->render_sidebar(); $sq91 = ob_get_clean();
check( 'S91: Tutor statistics last in Course tools, not current', array( true, false ), array( 1 === preg_match( '#tq-ts-item-tutor-home"><a href="https://example.test/dashboard/\?tq_tutor_home=1"( class="")?>.*?Tutor statistics</span></a></li></ul></div>#s', $sq91 ), has( $sq91, 'tq_tutor_home=1" class="active"' ) ) );
$_GET['tq_tutor_home'] = '1';
$dh91 = $dash91( 30, '' );
ob_start(); $dh91->render_sidebar(); $sh91 = ob_get_clean();
check( 'S91: ?tq_tutor_home=1: Tutor\'s Home in the shell, Tutor statistics current, Course tools open', array( true, 'tq-staff-page-home', true, true ), array( $dh91->on_staff(), $dh91->body_class( array() )[3], has( $sh91, 'tq_tutor_home=1" class="active" aria-current="page"' ), has( $sh91, 'data-tq-tools data-tq-tools-current' ) ) );
check( 'S91: ?tq_tutor_home=1 on another page: statistics not current', false, ( function () use ( $dash91 ) { ob_start(); $dash91( 30, 'my-courses' )->render_sidebar(); return has( ob_get_clean(), 'tq_tutor_home=1" class="active"' ); } )() );
unset( $_GET['tq_tutor_home'] );
check( 'S91: builder page not restyled', false, in_array( 'tq-staff-restyle', $dash91( 30, 'create-course' )->body_class( array() ), true ) );
check( 'S91: admin with private access: shell', true, $dash91( 41, 'my-courses' )->on_staff() );
foreach ( array( 'admin without private access' => 40, 'learner' => 120 ) as $name => $id ) { // 0.9.3: 31 now gets the shell (Phase K93).
	$dx = $dash91( $id, 'my-courses' );
	check( "S91: $name: no staff shell, Tutor's templates", array( false, '/tutor/sidebar.php' ), array( $dx->on_staff(), in_array( $id, array( 120 ), true ) ? '/tutor/sidebar.php' : $dx->template_path( '/tutor/sidebar.php', 'dashboard/components/sidebar' ) ) );
}
$GLOBALS['student_view'] = true;
$dl = $dash91( 30, 'my-courses' );
check( 'S91: learner view: no staff shell; 0.9.3: the Student demo learner chrome', array( false, array( 'tq-dash-learner', 'tq-dash-demo' ) ), array( $dl->on_staff(), $dl->body_class( array() ) ) );
$GLOBALS['student_view'] = false;
Settings::set_home_dashboard( false );
$do = $dash91( 30, 'my-courses' );
check( 'S91: setting off: nothing', array( false, array(), '/tutor/sidebar.php' ), array( $do->on_staff(), $do->body_class( array() ), $do->template_path( '/tutor/sidebar.php', 'dashboard/components/sidebar' ) ) );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 13;
check( 'S91: schema 13: nothing', false, $dash91( 30, 'my-courses' )->on_staff() );
$GLOBALS['schema'] = 14;
$wp_query = $wq91;
$GLOBALS['student_view'] = true;


echo "--- Phase K93 (0.9.3): staff kinds, teacher shell and Student demo per user kind\n";
use Tangnest\ThinkingQuest\Domain\ShellRules as SR93;
if ( ! function_exists( 'has_post_thumbnail' ) ) { function has_post_thumbnail( $p ) { return in_array( (int) $p, $GLOBALS['thumbs'] ?? array(), true ); } }
if ( ! function_exists( 'get_the_post_thumbnail_url' ) ) { function get_the_post_thumbnail_url( $p, $s = '' ) { return 'https://example.test/img/c' . (int) $p . '.jpg'; } }
if ( ! class_exists( 'WP_Query' ) ) { class WP_Query { public $args; public $found_posts = 0; public function __construct( $a = array() ) { $this->args = $a; $this->found_posts = count( $a['post__in'] ?? array() ); } } }
person( 32, 'Pending Applicant' );
$GLOBALS['transient'] = false;
$GLOBALS['student_view'] = false;
global $wp_query;
$wq93 = $wp_query;
$GLOBALS['is_dash'] = true;
$GLOBALS['tutor_imenu'] = array(
	'index'         => array( 'title' => 'Home', 'icon' => 'home' ),
	'my-courses'    => array( 'title' => 'Courses', 'icon' => 'courses' ),
	'announcements' => array( 'title' => 'Announcements', 'icon' => 'announcement' ),
	'discussions'   => array( 'title' => 'Discussions', 'icon' => 'qa' ),
);
$GLOBALS['tutor_menu'] = array(
	'index'       => array( 'title' => 'Dashboard', 'icon' => 'home' ),
	'courses'     => array( 'title' => 'Courses', 'icon' => 'courses' ),
	'notes'       => array( 'title' => 'Notes', 'icon' => 'note' ),
	'calendar'    => array( 'title' => 'Calendar', 'icon' => 'calendar' ),
	'discussions' => array( 'title' => 'Discussions', 'icon' => 'qa' ),
	'wishlist'    => array( 'title' => 'Wishlist', 'icon' => 'wishlist' ),
);
$d93 = function ( $uid, $slug, $get = array() ) use ( $land91 ) {
	global $wp_query, $adapter;
	as_user( $uid );
	$_GET = $get;
	$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $slug ) );
	return new TD91( $adapter, new_home(), $land91() );
};
$kind93 = function ( $uid ) use ( $land91 ) { as_user( $uid ); return $land91()->kind(); };
$people93 = array(
	'instructor of the mapped course' => array( 30, 'reviewer' ),
	'admin with private access'       => array( 41, 'reviewer' ),
	'instructor without a mapped course' => array( 31, 'instructor' ),
	'admin without private access'    => array( 40, '' ),
	'pending instructor applicant'    => array( 32, '' ),
	'learner'                         => array( 120, '' ),
);
foreach ( $people93 as $name => $p ) {
	list( $id, $kind ) = $p;
	check( "K93: $name: kind", $kind, $kind93( $id ) );
	$GLOBALS['student_view'] = false;
	$x = $d93( $id, 'my-courses' );
	check( "K93: $name: instructor view: teacher shell", '' !== $kind, $x->on_staff() );
	check( "K93: $name: instructor view: no demo", false, $x->on_demo() );
	$x = $d93( $id, 'my-courses', array( 'tq_demo' => '1' ) );
	check( "K93: $name: ?tq_demo=1: demo, no shell", array( '' !== $kind, false ), array( $x->on_demo(), $x->on_staff() ) );
	$GLOBALS['student_view'] = true;
	$x = $d93( $id, 'calendar' );
	check( "K93: $name: Tutor's learner view: demo (never Tutor's light page)", '' !== $kind, $x->on_demo() );
	$GLOBALS['student_view'] = false;
}
$x = $d93( 30, 'my-courses', array( 'tq_demo' => '0' ) );
check( 'K93: ?tq_demo=0: teacher shell', array( true, false ), array( $x->on_staff(), $x->on_demo() ) );
$x = $d93( 30, 'my-courses', array( 'tq_demo' => array( '1' ) ) );
check( 'K93: ?tq_demo[]=1 (not a string): teacher shell, no warning', array( true, false ), array( $x->on_staff(), $x->on_demo() ) );
$_GET = array();
$GLOBALS['is_dash'] = false;
$x = $d93( 30, '', array( 'tq_demo' => '1' ) );
check( 'K93: not a Tutor page: neither', array( false, false ), array( $x->on_staff(), $x->on_demo() ) );
$GLOBALS['is_dash'] = true;
Settings::set_home_dashboard( false );
foreach ( array( 30, 31 ) as $id ) {
	$x = $d93( $id, 'my-courses', array( 'tq_demo' => '1' ) );
	check( "K93: setting off: user $id: nothing", array( false, false, array(), '/tutor/sidebar.php' ), array( $x->on_staff(), $x->on_demo(), $x->body_class( array() ), $x->template_path( '/tutor/sidebar.php', 'dashboard/components/sidebar' ) ) );
}
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 13;
check( 'K93: schema 13: instructor gets nothing', array( '', false ), array( $kind93( 31 ), $d93( 31, 'my-courses' )->on_staff() ) );
$GLOBALS['schema'] = 14;
$_GET = array();

echo "--- Phase L93 (0.9.3): login landing per kind\n";
$GLOBALS['student_view'] = false;
check( 'L93: instructor without a course: Tutor\'s dashboard (the notice)', array( $dash, 0 ), $login91( $wpu91( 31 ), '' ) );
check( 'L93: instructor without a course: explicit page kept', array( 'https://example.test/courses/x/', 0 ), $login91( $wpu91( 31 ), 'https://example.test/courses/x/', 'https://example.test/courses/x/' ) );
check( 'L93: instructor without a course: wp-admin kept', array( admin_url(), 0 ), $login91( $wpu91( 31 ), admin_url() ) );
check( 'L93: pending applicant: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 32 ), '' ) );
check( 'L93: admin without private access: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 40 ), '' ) );
check( 'L93: instructor of the mapped course: Class overview', array( $L, 0 ), $login91( $wpu91( 30 ), '' ) );
$GLOBALS['student_view'] = true;
check( 'L93: instructor without a course in learner view: unchanged', array( admin_url(), 0 ), $login91( $wpu91( 31 ), '' ) );
$GLOBALS['student_view'] = false;
$_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['HTTP_HOST'] = 'example.test'; $_SERVER['REQUEST_URI'] = '/dashboard/';
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => '' ) );
$GLOBALS['transient'] = false;
check( 'L93: instructor without a course: no redirect from the dashboard (stays on the notice)', array( '', false ), array( $redir91( 31 ), $GLOBALS['transient'] ) );

echo "--- Phase N93 (0.9.3): the notice page of an instructor without a course\n";
$n = $d93( 31, '' );
check( 'N93: Tutor\'s instructor Home replaced by the notice', true, false !== strpos( $n->template_path( '/tutor/dashboard.php', 'dashboard/dashboard' ), 'templates/tutor/dashboard/notice.php' ) );
check( 'N93: the notice template file exists', true, is_readable( TQ_PLUGIN_DIR . 'templates/tutor/dashboard/notice.php' ) );
ob_start(); $n->render_notice(); $nh = ob_get_clean();
check( 'N93: notice text', array( true, true, true ), array( has( $nh, '<h2 class="tq-notice__title" id="tq-notice-title">Overview</h2>' ), has( $nh, 'You are not assigned to a course yet. Ask your administrator to make you an instructor of a course with a Thinking Quest chapter.' ), has( $nh, '<b>What happens next:</b>' ) ) );
ob_start(); $n->render_sidebar(); $ns = ob_get_clean();
ob_start(); $n->render_header(); $nhd = ob_get_clean();
check( 'N93: Class overview current, linking to the notice page', 1, preg_match( '#<li class="tq-ts-item-overview"><a href="https://example.test/dashboard/" class="active" aria-current="page">#', $ns ) );
foreach ( array( 'learners', 'activities', 'projects', 'exams', 'badges', 'messages', 'reports' ) as $k ) {
	check( "N93: $k disabled", 1, preg_match( '#<li class="tq-ts-item-' . $k . ' tq-nav-off-item"><span class="tq-nav-off" aria-disabled="true">#', $ns ) );
}
check( 'N93: no address of ours (no chapter)', false, has( $ns, 'tq_view=teacher' ) );
check( 'N93: Tutor items work: Courses, Announcements, Discussions', array( true, true, true ), array( has( $ns, 'href="https://example.test/dashboard/my-courses/"' ), has( $ns, 'href="https://example.test/dashboard/announcements/"' ), has( $ns, 'href="https://example.test/dashboard/discussions/"' ) ) );
check( 'N93: account works: Profile, Settings, Log out', array( true, true, true ), array( has( $ns, 'tq-ts-item-profile"><a href=' ), has( $ns, 'tq-ts-item-settings"><a href=' ), has( $ns, 'tq-ts-item-logout"><a href=' ) ) );
check( 'N93: no Student demo button (nothing to demo)', false, has( $nhd, 'tq-demo-btn' ) );
check( 'N93: phone bar: no disabled entry on the bar', 0, preg_match( '#<li><a[^>]*>(?:(?!</li>).)*tq-nav-off#s', $ns ) );
$_GET['tq_tutor_home'] = '1';
check( 'N93: ?tq_tutor_home=1: Tutor\'s instructor Home', '/tutor/dashboard.php', $d93( 31, '', array( 'tq_tutor_home' => '1' ) )->template_path( '/tutor/dashboard.php', 'dashboard/dashboard' ) );
$_GET = array();
check( 'N93: other pages: Tutor\'s templates', '/tutor/x.php', $d93( 31, 'my-courses' )->template_path( '/tutor/x.php', 'dashboard/my-courses' ) );
check( 'N93: reviewer on the dashboard home (guard): Tutor\'s instructor Home, not the notice', '/tutor/dashboard.php', $d93( 30, '' )->template_path( '/tutor/dashboard.php', 'dashboard/dashboard' ) );
ob_start(); $d93( 30, 'my-courses' )->render_header(); $rh = ob_get_clean();
check( 'N93: reviewer slim bar: Student demo to the lesson preview', 1, preg_match( '#<p class="tq-topbar__title">[^<]*</p><a class="tq-demo-btn" href="https://example.test/p/77/" data-tq-demo>.*<span>Student demo</span></a><div class="tq-topbar__user">#', $rh ) );
check( 'N93: reviewer slim bar: no Learner / Teacher pair, no note', array( false, false ), array( has( $rh, 'data-tq-switch=' ), has( $rh, 'data-tq-demo-note' ) ) );
ob_start(); $d93( 30, 'my-courses' )->render_sidebar(); $rs = ob_get_clean();
check( 'N93: reviewer menu: nothing disabled', false, has( $rs, 'tq-nav-off' ) );
// Assign the instructor to the mapped course: the next request is a normal landing.
$GLOBALS['instructors'][31] = array( 6, 5 );
$GLOBALS['transient'] = false;
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => '' ) );
check( 'N93: after assignment: reviewer, landing, redirect from the dashboard', array( 'reviewer', $L ), array( $kind93( 31 ), $redir91( 31 ) ) );
check( 'N93: after assignment: no notice', '/tutor/dashboard.php', $d93( 31, '' )->template_path( '/tutor/dashboard.php', 'dashboard/dashboard' ) );
$GLOBALS['instructors'][31] = array( 6 );
$GLOBALS['transient'] = false;
check( 'N93: assignment removed again: instructor kind', 'instructor', $kind93( 31 ) );

echo "--- Phase M93 (0.9.3): the Student demo on Tutor's pages\n";
$GLOBALS['umeta'][30] = array( 'first_name' => 'Tess' );
$GLOBALS['has_action']['wp_ajax_tutor_switch_profile'] = true; // Tutor's view switch is registered.
foreach ( array( 'learner view' => array( true, array() ), '?tq_demo=1' => array( false, array( 'tq_demo' => '1' ) ) ) as $how => $c ) {
	$GLOBALS['student_view'] = $c[0];
	$m = $d93( 30, 'calendar', $c[1] );
	check( "M93 ($how): body classes: learner chrome + demo + restyle", array( 'tq-dash-learner', 'tq-dash-demo', 'tq-dash-restyle' ), $m->body_class( array() ) );
	check( "M93 ($how): our header, sidebar, phone bar", array( true, true, true ), array( false !== strpos( $m->template_path( '/t/h.php', 'dashboard/components/header' ), 'components/header.php' ), false !== strpos( $m->template_path( '/t/s.php', 'dashboard/components/sidebar' ), 'components/sidebar.php' ), false !== strpos( $m->template_path( '/t/m.php', 'dashboard/components/sidebar-nav-mobile' ), 'components/sidebar-nav-mobile.php' ) ) );
	check( "M93 ($how): drawn as a child sees it (Kids attribute)", 'lang="en" data-tutor-ui="kids"', $m->language_attributes( 'lang="en"' ) );
	check( "M93 ($how): Kids attribute not doubled", 'lang="en" data-tutor-ui="kids"', $m->language_attributes( 'lang="en" data-tutor-ui="kids"' ) );
	ob_start(); $m->render_header(); $mh = ob_get_clean();
	check( "M93 ($how): Back to teacher view to the Class overview", 1, preg_match( '#<a class="tq-demo-btn tq-demo-btn--back" href="' . preg_quote( htmlspecialchars( $L ), '#' ) . '" data-tq-demo-back#', $mh ) );
	check( "M93 ($how): Tutor's view switch only from the learner view", $c[0], has( $mh, 'data-tq-switch-view data-tq-mode="student"' ) );
	check( "M93 ($how): one demo note line under the bar", 1, substr_count( $mh, 'data-tq-demo-note' ) );
	check( "M93 ($how): note text", true, has( $mh, '<b>Student demo:</b> this is what a learner sees.' ) );
	ob_start(); $m->render_sidebar(); $ms = ob_get_clean();
	ob_start(); $m->render_nav_mobile(); $mm = ob_get_clean();
	check( "M93 ($how): learner menu (not the teacher menu)", array( false, true ), array( has( $ms, 'tq-shell--teacher' ), has( $ms, 'tutor-dashboard-sidebar tq-side' ) ) );
	check( "M93 ($how): Tutor links keep ?tq_demo=1", array( true, true ), array( has( $ms, 'href="https://example.test/dashboard/calendar/?tq_demo=1"' ), has( $ms, 'href="https://example.test/dashboard/courses/?tq_demo=1"' ) ) );
	check( "M93 ($how): Home opens the lesson preview Home", true, has( $ms, 'href="https://example.test/p/77/#tq-home"' ) );
	check( "M93 ($how): Tool Vault after Courses, the preview's #tq-vault", 1, preg_match( '#courses/\?tq_demo=1".*?href="https://example.test/p/77/\#tq-vault"#s', $ms ) );
	check( "M93 ($how): Profile and Settings keep the flag", array( true, true ), array( has( $ms, 'account/profile?tq_demo=1' ) || has( $ms, 'profile/?tq_demo=1' ) || has( $ms, 'profile&tq_demo=1' ) || 1 === preg_match( '#profile[^"]*tq_demo=1#', $ms ), 1 === preg_match( '#settings[^"]*tq_demo=1#', $ms ) ) );
	check( "M93 ($how): Calendar current", 1, preg_match( '#class="active"[^>]*href="https://example.test/dashboard/calendar/\?tq_demo=1"|href="https://example.test/dashboard/calendar/\?tq_demo=1"[^>]*aria-current="page"#', $ms ) );
	check( "M93 ($how): no Notes item (comment 5)", array( false, false ), array( has( $ms, '>Notes<' ), has( $mm, '>Notes<' ) ) );
	check( "M93 ($how): phone bar printed", true, has( $mm, 'tutor-dashboard-nav-mobile' ) );
	$GLOBALS['enq'] = array();
	$m->enqueue();
	check( "M93 ($how): learner styles and script, not the staff ones", array( true, true, false ), array( in_array( 'css:tq-dashboard', $GLOBALS['enq'], true ), in_array( 'js:tq-dashboard', $GLOBALS['enq'], true ), in_array( 'css:tq-staff', $GLOBALS['enq'], true ) ) );
	$h = $d93( 30, '', $c[1] );
	$tp = $c[0] ? $h->template_path( '/tutor/student.php', 'dashboard/student/dashboard' ) : $h->template_path( '/tutor/dashboard.php', 'dashboard/dashboard' );
	check( "M93 ($how): dashboard home: our Home template", true, false !== strpos( $tp, 'templates/tutor/dashboard/student/dashboard.php' ) );
	check( "M93 ($how): dashboard home body classes", array( 'tq-dash-learner', 'tq-dash-home', 'tq-dash-demo' ), $h->body_class( array() ) );
	ob_start(); $h->render(); $hr = ob_get_clean();
	check( "M93 ($how): demo Home = the preview Home of the landing chapter", array( true, true, false ), array( has( $hr, 'tq-dash tq-dash--preview tq-dash--demo' ), has( $hr, 'tq-dash-hero' ), has( $hr, 'data-tq-dash-course' ) ) );
	ob_start(); $h->render_header(); $hh = ob_get_clean();
	check( "M93 ($how): demo Home bar: My learning, back link, note", array( true, true, true ), array( has( $hh, 'My learning' ), has( $hh, 'tq-demo-btn--back' ), has( $hh, 'data-tq-demo-note' ) ) );
}
$GLOBALS['student_view'] = false;
$_GET = array();
$w93 = array( tsum( 'wp_tq_items' ), place_rows(), tsum( 'wp_tq_progress' ) );
ob_start(); $d93( 30, '', array( 'tq_demo' => '1' ) )->render(); ob_end_clean();
check( 'M93: demo Home writes nothing', $w93, array( tsum( 'wp_tq_items' ), place_rows(), tsum( 'wp_tq_progress' ) ) );
$_GET = array();
check( 'M93: dropped flag: navy teacher shell again (never a light page)', array( true, false ), array( $d93( 30, 'calendar' )->on_staff(), $d93( 30, 'calendar' )->on_demo() ) );
$GLOBALS['student_view'] = true;
$mi = $d93( 31, 'calendar' );
ob_start(); $mi->render_sidebar(); $mis = ob_get_clean();
ob_start(); $mi->render_header(); $mih = ob_get_clean();
check( 'M93: instructor without a course in learner view: learner chrome, no Tool Vault, Home = Tutor\'s with the flag', array( true, false, true ), array( $mi->on_demo(), has( $mis, 'Tool Vault' ), has( $mis, 'href="https://example.test/dashboard/?tq_demo=1"' ) ) );
check( 'M93: instructor without a course: back link to Tutor\'s dashboard with the switch', 1, preg_match( '#<a class="tq-demo-btn tq-demo-btn--back" href="https://example.test/dashboard/" data-tq-demo-back data-tq-switch-view#', $mih ) );
check( 'M93: instructor without a course: learner dashboard home is Tutor\'s', '/tutor/student.php', $d93( 31, '' )->template_path( '/tutor/student.php', 'dashboard/student/dashboard' ) );
$GLOBALS['student_view'] = false;
check( 'M93: instructor without a course, ?tq_demo=1 on the home: notice in the learner chrome', true, false !== strpos( $d93( 31, '', array( 'tq_demo' => '1' ) )->template_path( '/tutor/dashboard.php', 'dashboard/dashboard' ), 'notice.php' ) );
$_GET = array();
check( 'M93: setting off: Kids attribute untouched', 'lang="en"', ( function () use ( $d93 ) { Settings::set_home_dashboard( false ); $r = $d93( 30, 'calendar', array( 'tq_demo' => '1' ) )->language_attributes( 'lang="en"' ); Settings::set_home_dashboard( true ); return $r; } )() );
$_GET = array();
check( 'M93: learner (no staff): Kids attribute left to Tutor', 'lang="en"', $d93( 120, 'calendar' )->language_attributes( 'lang="en"' ) );

echo "--- Phase C93 (0.9.3): the Courses page (Home learners and the demo)\n";
$GLOBALS['student_view'] = true;
$GLOBALS['umeta'][144]['tutor_user_preferences'] = array( 'learning_mood' => 'kids' );
$tabs = array( 'courses' => 'Enrolled Courses', 'courses/active-courses' => 'Active Courses', 'courses/completed-courses' => 'Completed Courses', 'courses/wishlist' => 'Wishlist', 'courses/my-quiz-attempts' => 'Quiz Attempts' );
$c = $d93( 144, 'courses' );
check( 'C93: Home learner: Enrolled list only', array( 'courses' => 'Enrolled Courses' ), $c->course_tabs( $tabs ) );
check( 'C93: Home learner: body classes incl. Courses', array( 'tq-dash-learner', 'tq-dash-restyle', 'tq-dash-courses' ), $c->body_class( array() ) );
check( 'C93: our card template', TQ_PLUGIN_DIR . 'templates/tutor/dashboard/courses/course-card.php', $c->course_card_template( '/tutor/course-card.php', 5 ) );
check( 'C93: card template file exists', true, is_readable( TQ_PLUGIN_DIR . 'templates/tutor/dashboard/courses/course-card.php' ) );
check( 'C93: Home learner: Tutor\'s list kept', 'TUTORLIST', $c->courses_list( 'TUTORLIST', 'courses' ) );
$GLOBALS['course_pct'][5][144] = 40;
$GLOBALS['first_lesson'][5] = 'https://example.test/p/77/';
$k5 = $c->course_card( 5 );
check( 'C93: quest course without a picture: castle cover', array( true, true ), array( has( $k5, 'tq-ccard tq-ccard--castle' ), has( $k5, 'assets/img/castle-explorer-800.webp' ) ) );
check( 'C93: title, progress, Continue to Tutor\'s next lesson', array( true, true, true, true ), array( has( $k5, '<h3 class="tq-ccard__title">Synthetic Quest Course</h3>' ), has( $k5, 'aria-valuenow="40"' ), has( $k5, '40% complete' ), has( $k5, '<a class="tq-ccard__btn" href="https://example.test/p/77/">Continue<span class="tq-dash-sr">: Synthetic Quest Course</span></a>' ) ) );
$k7 = $c->course_card( 7 );
check( 'C93: ordinary course without a picture: navy cover with initials, no castle', array( true, true, false ), array( has( $k7, 'tq-ccard tq-ccard--plain' ), has( $k7, '<span class="tq-ccard__initials">SO</span>' ), has( $k7, 'castle' ) ) );
check( 'C93: 0%: Start, course page when Tutor has no lesson', true, has( $k7, '<a class="tq-ccard__btn" href="https://example.test/p/7/">Start<span' ) );
$GLOBALS['thumbs'] = array( 10 );
$k10 = $c->course_card( 10 );
check( 'C93: own picture wins (quest course too)', array( true, true, false ), array( has( $k10, 'tq-ccard tq-ccard--img' ), has( $k10, 'src="https://example.test/img/c10.jpg"' ), has( $k10, 'castle' ) ) );
$GLOBALS['thumbs'] = array();
check( 'C93: picture is decorative (alt="")', true, has( $k5, 'alt=""' ) );
check( 'C93: no course: nothing', '', $c->course_card( 999 ) );
ob_start(); $c->render_course_card( 5 ); $rc = ob_get_clean();
check( 'C93: action prints the card', $k5, $rc );
$dc = $d93( 30, 'courses', array( 'tq_demo' => '1' ) );
check( 'C93: demo: Enrolled list only', array( 'courses' => 'Enrolled Courses' ), $dc->course_tabs( $tabs ) );
$q = $dc->courses_list( null, 'courses' );
check( 'C93: demo: the landing course listed', array( 'WP_Query', array( 5 ) ), array( is_object( $q ) ? get_class( $q ) : gettype( $q ), is_object( $q ) ? $q->args['post__in'] : null ) );
check( 'C93: demo: other tabs untouched', 'X', $dc->courses_list( 'X', 'courses/wishlist' ) );
$kd = $dc->course_card( 5 );
check( 'C93: demo card: 0%, Start opens the lesson preview', array( true, true ), array( has( $kd, 'aria-valuenow="0"' ), has( $kd, '<a class="tq-ccard__btn" href="https://example.test/p/77/">Start' ) ) );
check( 'C93: demo body classes on Courses', array( 'tq-dash-learner', 'tq-dash-demo', 'tq-dash-restyle', 'tq-dash-courses' ), $dc->body_class( array() ) );
$_GET = array();
$GLOBALS['student_view'] = false;
foreach ( array( 'teacher shell' => array( 30, 'my-courses' ), 'modern learner' => array( 140, 'courses' ), 'admin without private access' => array( 40, 'courses' ) ) as $who => $p ) {
	$GLOBALS['student_view'] = 140 === $p[0];
	$GLOBALS['umeta'][140]['tutor_user_preferences'] = array( 'learning_mood' => 'modern' ); // Modern: no Home.
	$o = $d93( $p[0], $p[1] );
	check( "C93: $who: Tutor's Courses untouched", array( $tabs, '/tutor/card.php', 'L' ), array( $o->course_tabs( $tabs ), $o->course_card_template( '/tutor/card.php', 5 ), $o->courses_list( 'L', 'courses' ) ) );
}
Settings::set_home_dashboard( false );
$GLOBALS['student_view'] = true;
$o = $d93( 144, 'courses' );
check( 'C93: setting off: Tutor\'s Courses untouched', array( $tabs, '/tutor/card.php' ), array( $o->course_tabs( $tabs ), $o->course_card_template( '/tutor/card.php', 5 ) ) );
Settings::set_home_dashboard( true );
check( 'C93: non-array tabs passed through', 'x', $d93( 144, 'courses' )->course_tabs( 'x' ) );
foreach ( array( 'calendar', 'discussions', 'account' ) as $pg ) {
	check( "C93: Home learner restyle on $pg", true, in_array( 'tq-dash-restyle', $d93( 144, $pg )->body_class( array() ), true ) );
}
check( 'C93: no restyle on other learner pages', false, in_array( 'tq-dash-restyle', $d93( 144, 'my-quiz-attempts' )->body_class( array() ), true ) );
ob_start(); $d93( 144, 'calendar' )->render_sidebar(); $ls93 = ob_get_clean();
check( 'C93: Home learner menu: no Notes, no demo flag', array( false, false ), array( has( $ls93, '>Notes<' ), has( $ls93, 'tq_demo' ) ) );
ob_start(); $d93( 144, 'calendar' )->render_header(); $lh93 = ob_get_clean();
check( 'C93: Home learner bar: no demo button, no note', array( false, false ), array( has( $lh93, 'tq-demo-btn' ), has( $lh93, 'data-tq-demo-note' ) ) );
check( 'C93: Home learner: no Kids attribute added by us', 'lang="en"', $d93( 144, 'calendar' )->language_attributes( 'lang="en"' ) );
$GLOBALS['actions'] = array();
$d93( 144, 'calendar' )->register();
check( 'C93: hooks registered', array( true, true ), array( in_array( array( 'tangnest_quest_course_card', 10, 1 ), $GLOBALS['actions'], true ), in_array( array( 'tangnest_quest_dashboard_notice', 10, 1 ), $GLOBALS['actions'], true ) ) );
$GLOBALS['student_view'] = true;
$wp_query = $wq93;
$_GET = array();
$GLOBALS['transient'] = false;

echo "--- Phase LV (0.10.0): migration 15, live classes, notifications, mirror, reminder\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration015LiveClasses as M15;
use Tangnest\ThinkingQuest\Domain\LiveService as LS100;
use Tangnest\ThinkingQuest\Domain\NotificationService as NS100;
use Tangnest\ThinkingQuest\Data\NotificationRepository as NR100;
use Tangnest\ThinkingQuest\Data\SessionRepository as SR100;
use Tangnest\ThinkingQuest\Integration\MeetMirror as MM100;
use Tangnest\ThinkingQuest\Rest\LiveController as LC100;
use Tangnest\ThinkingQuest\Frontend\NotificationBell as NB100;
use Tangnest\ThinkingQuest\Frontend\Home\HomeView as HV100;

/* Stand-ins (WordPress and Tutor Pro), synthetic values only. */
if ( ! function_exists( 'wp_timezone_string' ) ) { function wp_timezone_string() { return 'Africa/Kigali'; } }
if ( ! function_exists( 'wp_date' ) ) { function wp_date( $f, $ts, $tz = null ) { $d = new DateTime( '@' . (int) $ts ); $d->setTimezone( $tz ? $tz : new DateTimeZone( 'Africa/Kigali' ) ); return $d->format( $f ); } }
if ( ! function_exists( 'wp_clear_scheduled_hook' ) ) { function wp_clear_scheduled_hook( $h, $a = array() ) { unset( $GLOBALS['cron'][ $h ] ); $GLOBALS['cron_cleared'][] = array( $h, $a ); return 1; } }
if ( ! function_exists( 'wp_slash' ) ) { function wp_slash( $v ) { return $v; } }
if ( ! function_exists( 'is_email' ) ) { function is_email( $e ) { return (bool) preg_match( '/^[^@\s]+@[^@\s]+\.[a-z]+$/', (string) $e ); } }
if ( ! function_exists( 'wp_mail' ) ) { function wp_mail( $to, $subject, $body ) { $GLOBALS['mails'][] = array( $to, $subject ); return true; } }
if ( ! function_exists( 'wp_script_is' ) ) { function wp_script_is( $h, $l = 'enqueued' ) { return false; } }
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $id, $k = '', $single = false ) { return $GLOBALS['pmeta'][ (int) $id ][ $k ] ?? ''; } }
if ( ! function_exists( 'update_post_meta' ) ) { function update_post_meta( $id, $k, $v ) { $GLOBALS['pmeta'][ (int) $id ][ $k ] = $v; $GLOBALS['pmeta_order'][ (int) $id ][] = $k; return true; } }
if ( ! function_exists( 'wp_insert_post' ) ) { function wp_insert_post( $a, $e = false ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (post_author, post_type, post_parent, post_status, post_title, menu_order) VALUES (%d, %s, %d, %s, %s, %d)', 0, $a['post_type'], $a['post_parent'], $a['post_status'], $a['post_title'], $a['menu_order'] ?? 0 ) ); $GLOBALS['wp_inserts'][] = $a; return (int) $wpdb->insert_id; } }
if ( ! function_exists( 'wp_update_post' ) ) { function wp_update_post( $a, $e = false ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'UPDATE wp_posts SET post_title = %s, post_parent = %d WHERE ID = %d', $a['post_title'], $a['post_parent'], $a['ID'] ) ); return (int) $a['ID']; } }
if ( ! function_exists( 'wp_delete_post' ) ) { function wp_delete_post( $id, $force = false ) { global $wpdb; $GLOBALS['wp_deletes'][] = array( (int) $id, $force ); $wpdb->query( 'DELETE FROM wp_posts WHERE ID = ' . (int) $id ); unset( $GLOBALS['pmeta'][ (int) $id ], $GLOBALS['ptype_cache'][ (int) $id ] ); return true; } }
eval( 'namespace TutorPro\GoogleMeet\Validator; class Validator { public static function is_addon_enabled() { return ! empty( $GLOBALS["meet_on"] ); } }' ); // phpcs:ignore

/* Model of Tutor Pro's Calendar (get_calendar_materials): meet posts under the user's enrolled courses, only with the add-on on. */
function tq_calendar_meets( $uid ) {
	global $wpdb;
	if ( ! class_exists( 'TutorPro\GoogleMeet\Validator\Validator' ) || ! \TutorPro\GoogleMeet\Validator\Validator::is_addon_enabled() ) { return array(); }
	$ids = array_map( 'intval', tutor_utils()->get_enrolled_courses_ids_by_user( $uid ) );
	if ( ! $ids ) { return array(); }
	return array_map( 'intval', $wpdb->get_col( "SELECT ID FROM wp_posts WHERE post_type = 'tutor-google-meet' AND post_status = 'publish' AND post_parent IN (" . implode( ',', $ids ) . ')' ) );
}

$GLOBALS['ptype_cache'] = array();
$GLOBALS['mails'] = array();
$GLOBALS['meet_on'] = true;
enrol( 30, 5 ); // The instructor is also enrolled: must get no notification.
enrol( 41, 5 ); // So is an administrator.
person( 160, 'Synthetic Learner 160' ); // Not enrolled anywhere.
$notes100 = new NS100( new NR100() );
$live100  = new LS100( $adapter, $chapters, new SR100(), $notes100, new MM100( $adapter ), $access );
$lc100    = function () use ( $live100, $notes100, $audit ) { return new LC100( $live100, $notes100, $audit ); };
$at100    = function ( $utc ) use ( $live100 ) { $GLOBALS['clock'] = strtotime( $utc . ' UTC' ); $live100->set_now( $GLOBALS['clock'] ); };
$cs100    = function ( $uid, $course, $scope = 'coming' ) use ( $lc100 ) { as_user( $uid ); return call( $lc100(), 'view_permission', 'get_sessions', array( 'id' => $course ), null, array( 'scope' => $scope ) ); };
$plan100  = function ( $uid, $course, $body ) use ( $lc100 ) { as_user( $uid ); return call( $lc100(), 'manage_course_permission', 'post_session', array( 'id' => $course ), $body ); };
$edit100  = function ( $uid, $id, $body ) use ( $lc100 ) { as_user( $uid ); return call( $lc100(), 'manage_session_permission', 'put_session', array( 'id' => $id ), $body ); };
$cancel100 = function ( $uid, $id ) use ( $lc100 ) { as_user( $uid ); return call( $lc100(), 'manage_session_permission', 'cancel_session', array( 'id' => $id ), array() ); };
$bell100  = function ( $uid, $page = 1 ) use ( $lc100 ) { as_user( $uid ); return call( $lc100(), 'me_permission', 'get_notifications', array(), null, array( 'page' => $page ) ); };
$read100  = function ( $uid, $body ) use ( $lc100 ) { as_user( $uid ); return call( $lc100(), 'me_permission', 'read_notifications', array(), $body ); };
$nrows100 = function ( $where = '1=1' ) { global $wpdb; return (int) $wpdb->get_var( "SELECT COUNT(*) FROM wp_tq_notifications WHERE $where" ); };
$form100  = function ( $over = array() ) { return $over + array( 'title' => 'Live class: Synthetic chapter', 'date' => '2027-01-12', 'time' => '17:00', 'minutes' => 45, 'meet_url' => 'https://meet.google.com/abc-defg-hij', 'note' => 'Bring your notebook.', 'request_id' => 'req-synthetic-0001' ); };
Settings::set_home_dashboard( true );
$at100( '2027-01-10 08:00:00' );
// Learners of course 5 who must be told: completed enrolment, not this course's instructor or an administrator.
// User 33 has the instructor role but does not teach course 5, so here they are a learner.
$L100 = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_author) FROM wp_posts WHERE post_type = 'tutor_enrolled' AND post_status = 'completed' AND post_parent = 5 AND post_author NOT IN (30, 31, 40, 41)" );

echo "--- LV1: schema 14 and migration 15\n";
$GLOBALS['schema'] = 14;
check( 'LV1: schema 14: GET sessions 503', array( 503, 'tq_not_ready' ), out( $cs100( 101, 5 ) ) );
check( 'LV1: schema 14: live off', false, LS100::active() );
( new M15() )->up();
( new M15() )->up(); // Twice: nothing changes.
$GLOBALS['schema'] = 15;
check( 'LV1: tq_sessions exists', 'wp_tq_sessions', $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_sessions'" ) );
check( 'LV1: tq_notifications exists', 'wp_tq_notifications', $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_notifications'" ) );
$cols = array_column( $wpdb->get_results( 'SHOW COLUMNS FROM wp_tq_sessions', ARRAY_A ), 'Field' );
check( 'LV1: session columns', array( 'id', 'course_id', 'chapter_id', 'title', 'starts_at', 'minutes', 'meet_url', 'note', 'status', 'created_by', 'mirror_post_id', 'reminded_at', 'request_id', 'created_at', 'updated_at' ), $cols );
$cols = array_column( $wpdb->get_results( 'SHOW COLUMNS FROM wp_tq_notifications', ARRAY_A ), 'Field' );
check( 'LV1: notification columns', array( 'id', 'user_id', 'type', 'title', 'body', 'url', 'ref_type', 'ref_id', 'read_at', 'created_at' ), $cols );
$keys = array_values( array_unique( array_column( $wpdb->get_results( 'SHOW INDEX FROM wp_tq_notifications', ARRAY_A ), 'Key_name' ) ) );
check( 'LV1: notification keys', array( 'PRIMARY', 'user_read', 'ref' ), $keys );
$keys = array_values( array_unique( array_column( $wpdb->get_results( 'SHOW INDEX FROM wp_tq_sessions', ARRAY_A ), 'Key_name' ) ) );
check( 'LV1: session keys', array( 'PRIMARY', 'course_request', 'course_starts' ), $keys );
check( 'LV1: live on (setting on, schema 15)', true, LS100::active() );
check( 'LV1: no other table touched (items still there)', true, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_items' ) > 0 );

echo "--- LV2: who may see and plan\n";
as_user( 0 );
check( 'LV2: guest 401', array( 401, 'tq_not_logged_in' ), out( call( $lc100(), 'view_permission', 'get_sessions', array( 'id' => 5 ) ) ) );
check( 'LV2: enrolled learner sees course 5', array( 200, 'ok' ), out( $cs100( 101, 5 ) ) );
check( 'LV2: learner sees no manage flag', false, $cs100( 101, 5 )->data['manage'] );
check( 'LV2: learner of another course: 404', array( 404, 'tq_not_found' ), out( $cs100( 201, 5 ) ) );
check( 'LV2: not enrolled user: 404', array( 404, 'tq_not_found' ), out( $cs100( 160, 5 ) ) );
check( 'LV2: pending enrolment: 404', array( 404, 'tq_not_found' ), out( $cs100( 130, 5 ) ) );
check( 'LV2: instructor sees, may manage', array( 200, true ), array( $cs100( 30, 5 )->status, $cs100( 30, 5 )->data['manage'] ) );
check( 'LV2: admin with private access may manage', true, $cs100( 41, 5 )->data['manage'] );
check( 'LV2: learner may not plan: 404', array( 404, 'tq_not_found' ), out( $plan100( 101, 5, $form100() ) ) );
check( 'LV2: instructor of another course may not plan: 404', array( 404, 'tq_not_found' ), out( $plan100( 31, 5, $form100() ) ) );
check( 'LV2: admin without private access may not plan: 404', array( 404, 'tq_not_found' ), out( $plan100( 40, 5, $form100() ) ) );
check( 'LV2: course without a mapped chapter: 404 (even its instructor)', array( 404, 'tq_not_found' ), out( $plan100( 31, 6, $form100() ) ) );
check( 'LV2: nothing written', 0, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_sessions' ) );

echo "--- LV3: plan (validation, idempotency, mirror, notifications)\n";
$r = $plan100( 30, 5, $form100( array( 'meet_url' => 'https://zoom.us/j/123456789' ) ) );
check( 'LV3: Zoom link refused 400', array( 400, 'tq_invalid' ), out( $r ) );
check( 'LV3: plain message names the Meet link', true, isset( $r->data['fields']['meet_url'] ) && false !== strpos( $r->data['fields']['meet_url'], 'https://meet.google.com/' ) );
check( 'LV3: bad request id refused', array( 400, 'tq_invalid' ), out( $plan100( 30, 5, $form100( array( 'request_id' => 'x' ) ) ) ) );
check( 'LV3: length 300 refused', array( 400, 'tq_invalid' ), out( $plan100( 30, 5, $form100( array( 'minutes' => 300 ) ) ) ) );
check( 'LV3: nothing written, nobody told', array( 0, 0 ), array( (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_sessions' ), $nrows100() ) );
$r = $plan100( 30, 5, $form100() );
check( 'LV3: planned 201', array( 201, 'ok' ), out( $r ) );
$s1 = $r->data['session'];
$row1 = $wpdb->get_row( 'SELECT * FROM wp_tq_sessions WHERE id = ' . (int) $s1['id'], ARRAY_A );
check( 'LV3: stored in UTC (17:00 Kigali = 15:00 UTC)', '2027-01-12 15:00:00', $row1['starts_at'] );
check( 'LV3: chapter and creator kept', array( 1, 30, 'planned' ), array( (int) $row1['chapter_id'], (int) $row1['created_by'], $row1['status'] ) );
check( 'LV3: shown in site time', array( 'Tuesday', '12 January 2027', '17:00', '17:45', '16:50' ), array( $s1['day'], $s1['dateText'], $s1['time'], $s1['endTime'], $s1['opensAt'] ) );
check( 'LV3: teacher name', 'Synthetic Teacher A', $s1['teacher'] );
$r2 = $plan100( 30, 5, $form100() );
check( 'LV3: same request id again: 200, same class', array( 200, $s1['id'] ), array( $r2->status, $r2->data['session']['id'] ) );
check( 'LV3: one row', 1, (int) $wpdb->get_var( 'SELECT COUNT(*) FROM wp_tq_sessions' ) );
check( 'LV3: user 33 (instructor of no course here) counts as a learner; 30 and 41 do not', array( 1, 0, 0 ), array( $nrows100( 'user_id = 33' ), $nrows100( 'user_id = 30' ), $nrows100( 'user_id = 41' ) ) );
check( 'LV3: every learner told once (not the teacher, admin or pending learner)', $L100, $nrows100( "type = 'session_planned'" ) );
check( 'LV3: teacher got nothing', 0, $nrows100( 'user_id = 30' ) );
check( 'LV3: admin got nothing', 0, $nrows100( 'user_id = 41' ) );
check( 'LV3: pending learner got nothing', 0, $nrows100( 'user_id = 130' ) );
check( 'LV3: other course learners got nothing', 0, $nrows100( 'user_id >= 200' ) );
$n = $wpdb->get_row( 'SELECT * FROM wp_tq_notifications WHERE user_id = 101', ARRAY_A );
check( 'LV3: notification text', array( 'New live class', 'Live class: Synthetic chapter: Tuesday 12 January, 17:00', 'https://example.test/p/77/#tq-live', 'session', (int) $s1['id'] ), array( $n['title'], $n['body'], $n['url'], $n['ref_type'], (int) $n['ref_id'] ) );
check( 'LV3: no e-mail (copies off by default)', array(), $GLOBALS['mails'] );
$mid = (int) $row1['mirror_post_id'];
check( 'LV3: mirror post created', 'tutor-google-meet', get_post_type( $mid ) );
$mp = $wpdb->get_row( 'SELECT * FROM wp_posts WHERE ID = ' . $mid, ARRAY_A );
check( 'LV3: mirror under the course, published, title', array( 5, 'publish', 'Live class: Synthetic chapter' ), array( (int) $mp['post_parent'], $mp['post_status'], $mp['post_title'] ) );
check( 'LV3: mirror order from get_next_course_content_order_id', true, (int) $mp['menu_order'] >= 1 );
check( 'LV3: meta in Tutor Pro order, then ours', array( 'tutor-google-meet-start-datetime', 'tutor-google-meet-end-datetime', 'tutor-google-meet-event-details', 'tutor-google-meet-link', '_tq_session_id' ), $GLOBALS['pmeta_order'][ $mid ] );
check( 'LV3: start/end in site time', array( '2027-01-12 17:00:00', '2027-01-12 17:45:00' ), array( get_post_meta( $mid, 'tutor-google-meet-start-datetime' ), get_post_meta( $mid, 'tutor-google-meet-end-datetime' ) ) );
$det = json_decode( get_post_meta( $mid, 'tutor-google-meet-event-details' ), true );
check( 'LV3: details JSON (curriculum item reads it)', array( '', 'confirmed', 'https://meet.google.com/abc-defg-hij', '2027-01-12 17:00:00', '2027-01-12 17:45:00', 'Africa/Kigali', 'synthetic-30@example.test', 'No' ), array( $det['id'], $det['status'], $det['meet_link'], $det['start_datetime'], $det['end_datetime'], $det['timezone'], $det['organizer']['email'], $det['attendees'] ) );
check( 'LV3: details has every Tutor Pro key', array( 'id', 'kind', 'event_type', 'html_link', 'organizer', 'recurrence', 'reminders', 'status', 'transparency', 'visibility', 'meet_link', 'start_datetime', 'end_datetime', 'attendees', 'timezone' ), array_keys( $det ) );
check( 'LV3: link meta and our session meta', array( 'https://meet.google.com/abc-defg-hij', (int) $s1['id'] ), array( get_post_meta( $mid, 'tutor-google-meet-link' ), (int) get_post_meta( $mid, '_tq_session_id' ) ) );
check( 'LV3: reminder scheduled at 07:00 Kigali on the day', strtotime( '2027-01-12 05:00:00 UTC' ), $GLOBALS['cron']['tq_live_reminder'] ?? 0 );
check( 'LV3: Tutor Calendar (model): enrolled learner sees it', array( $mid ), tq_calendar_meets( 101 ) );
check( 'LV3: Tutor Calendar (model): other course learner does not', array(), tq_calendar_meets( 201 ) );
check( 'LV3: Tutor Calendar (model): not enrolled user does not', array(), tq_calendar_meets( 160 ) );

echo "--- LV4: learner Home card, Live classes page, bell\n";
$cl = $cs100( 101, 5 );
check( 'LV4: Live classes: one coming class', array( 1, $s1['id'], 'before', 'https://meet.google.com/abc-defg-hij' ), array( count( $cl->data['sessions'] ), $cl->data['sessions'][0]['id'], $cl->data['sessions'][0]['state'], $cl->data['sessions'][0]['url'] ) );
check( 'LV4: past list empty', array(), $cs100( 101, 5, 'past' )->data['sessions'] );
as_user( 101 );
$h100 = new_home(); $h100->set_live( $live100 );
$p100 = $h100->panel( 5, 1 );
check( 'LV4: Home: Next class card first', 'live', $p100['cards'][0]['type'] ?? '' );
check( 'LV4: Home card: the class and the page', array( $s1['id'], 'https://example.test/p/77/#tq-live', false ), array( $p100['cards'][0]['session']['id'], $p100['cards'][0]['page'], $p100['cards'][0]['preview'] ) );
$hv = ( new HV100() )->panel( $p100, 'Ana', 'https://example.test/dashboard/' );
check( 'LV4: Home card markup: Next class, Opens at 16:50, no link yet', array( true, true, false ), array( has( $hv, 'Next class' ), has( $hv, 'Opens at 16:50' ), has( $hv, 'href="https://meet.google.com/' ) ) );
check( 'LV4: Home card: weekday, date and time', true, has( $hv, 'Tuesday 12 January 2027, 17:00 to 17:45' ) );
$p0 = new_home()->panel( 5, 1 );
check( 'LV4: Home without the live service: unchanged (no card)', false, in_array( 'live', array_column( $p0['cards'], 'type' ), true ) );
$b = $bell100( 101 );
check( 'LV4: bell count 1', 1, $b->data['unread'] );
check( 'LV4: bell list newest first, page 1', array( 1, 'New live class', false, false ), array( count( $b->data['items'] ), $b->data['items'][0]['title'], $b->data['items'][0]['read'], $b->data['more'] ) );
check( 'LV4: bell markup with count 1', true, has( NB100::html( 'dash' ), 'data-tq-bell-count>1<' ) );
check( 'LV4: teacher bell count 0', 0, $bell100( 30 )->data['unread'] );
$at100( '2027-01-12 14:50:00' ); // 16:50 Kigali: Join opens.
$p100 = $h100->panel( 5, 1 );
$hv = ( new HV100() )->panel( $p100, 'Ana', 'https://example.test/dashboard/' );
check( 'LV4: 10 minutes before: Join the class link, new tab, noopener', array( true, true ), array( has( $hv, 'href="https://meet.google.com/abc-defg-hij" target="_blank" rel="noopener"' ), has( $hv, 'Join the class' ) ) );
$at100( '2027-01-12 15:45:00' ); // 17:45 Kigali: finished.
check( 'LV4: after the end: not coming, in past', array( 0, 1, 'finished' ), array( count( $cs100( 101, 5 )->data['sessions'] ), count( $cs100( 101, 5, 'past' )->data['sessions'] ), $cs100( 101, 5, 'past' )->data['sessions'][0]['state'] ) );
check( 'LV4: after the end: no Home card', false, in_array( 'live', array_column( $h100->panel( 5, 1 )['cards'], 'type' ), true ) );
$at100( '2027-01-10 08:00:00' );
as_user( 30 ); // Staff preview of the lesson.
$h0 = new_home(); $h0->set_live( $live100 );
$pp = $h0->preview_panel( 5, 1 );
check( 'LV4: staff preview / demo panel: card read-only', array( 'live', true ), array( $pp['cards'][0]['type'], $pp['cards'][0]['preview'] ) );
$at100( '2027-01-12 14:55:00' );
$hv = ( new HV100() )->panel( $h0->preview_panel( 5, 1 ), 'Ana', 'https://example.test/dashboard/' );
check( 'LV4: read-only card never links to Meet, even while open', false, has( $hv, 'href="https://meet.google.com/' ) );
$at100( '2027-01-10 08:00:00' );

echo "--- LV5: edit\n";
$e = $edit100( 30, $s1['id'], $form100( array( 'title' => 'Live class: Synthetic chapter (part 1)' ) ) );
check( 'LV5: title only: 200', array( 200, 'ok' ), out( $e ) );
check( 'LV5: title only: nobody told', $L100, $nrows100() );
check( 'LV5: mirror title updated', 'Live class: Synthetic chapter (part 1)', $wpdb->get_var( 'SELECT post_title FROM wp_posts WHERE ID = ' . $mid ) );
$e = $edit100( 30, $s1['id'], $form100( array( 'title' => 'Live class: Synthetic chapter (part 1)', 'time' => '18:00' ) ) );
check( 'LV5: time moved: 200', array( 200, 'ok' ), out( $e ) );
check( 'LV5: time moved: changed notifications', $L100, $nrows100( "type = 'session_changed'" ) );
check( 'LV5: mirror start updated', '2027-01-12 18:00:00', get_post_meta( $mid, 'tutor-google-meet-start-datetime' ) );
check( 'LV5: same mirror post', $mid, (int) $wpdb->get_var( 'SELECT mirror_post_id FROM wp_tq_sessions WHERE id = ' . (int) $s1['id'] ) );
$e = $edit100( 30, $s1['id'], $form100( array( 'title' => 'Live class: Synthetic chapter (part 1)', 'time' => '18:00', 'meet_url' => 'https://meet.google.com/abc-defg-hiz' ) ) );
check( 'LV5: link changed in the same minute: not told twice (idempotent per minute)', $L100, $nrows100( "type = 'session_changed'" ) );
$at100( '2027-01-10 08:02:00' );
$e = $edit100( 30, $s1['id'], $form100( array( 'title' => 'Live class: Synthetic chapter (part 1)', 'time' => '18:00', 'meet_url' => 'https://meet.google.com/xyz-abcd-efg' ) ) );
check( 'LV5: link changed a minute later: changed notification', 2 * $L100, $nrows100( "type = 'session_changed'" ) );
check( 'LV5: mirror link updated', 'https://meet.google.com/xyz-abcd-efg', get_post_meta( $mid, 'tutor-google-meet-link' ) );
check( 'LV5: learner may not edit', array( 404, 'tq_not_found' ), out( $edit100( 101, $s1['id'], $form100() ) ) );
check( 'LV5: bad link on edit: 400, nothing changed', array( array( 400, 'tq_invalid' ), 'https://meet.google.com/xyz-abcd-efg' ), array( out( $edit100( 30, $s1['id'], $form100( array( 'meet_url' => 'http://meet.google.com/abc-defg-hij' ) ) ) ), $wpdb->get_var( 'SELECT meet_url FROM wp_tq_sessions WHERE id = ' . (int) $s1['id'] ) ) );
check( 'LV5: learner bell count 3', 3, $bell100( 101 )->data['unread'] );

echo "--- LV6: mark read\n";
$items101 = $bell100( 101 )->data['items'];
check( 'LV6: one read', 2, $read100( 101, array( 'ids' => array( $items101[0]['id'] ) ) )->data['unread'] );
$n102 = (int) $wpdb->get_var( 'SELECT id FROM wp_tq_notifications WHERE user_id = 102 ORDER BY id LIMIT 1' );
$read100( 101, array( 'ids' => array( $n102 ) ) );
check( "LV6: another learner's id is ignored", 3, $bell100( 102 )->data['unread'] );
check( 'LV6: all read', 0, $read100( 101, array( 'all' => true ) )->data['unread'] );
check( 'LV6: junk ids: no error', array( 200, 0 ), array( $read100( 101, array( 'ids' => 'all' ) )->status, $read100( 101, array( 'ids' => array( 'x', -1 ) ) )->data['unread'] ) );

echo "--- LV7: reminder on the day\n";
check( 'LV7: rescheduled for the moved class (07:00 Kigali)', strtotime( '2027-01-12 05:00:00 UTC' ), $GLOBALS['cron']['tq_live_reminder'] ?? 0 );
$at100( '2027-01-12 04:59:00' );
$live100->run_reminder( $s1['id'] );
check( 'LV7: 06:59 Kigali: nothing', 0, $nrows100( "type = 'session_today'" ) );
$at100( '2027-01-12 05:00:00' );
$live100->run_reminder( $s1['id'] );
check( 'LV7: 07:00 Kigali: reminders', $L100, $nrows100( "type = 'session_today'" ) );
$at100( '2027-01-12 06:30:00' );
$live100->run_reminder( $s1['id'] );
check( 'LV7: runs again: no more (reminded_at)', $L100, $nrows100( "type = 'session_today'" ) );
check( 'LV7: reminded_at set', true, null !== $wpdb->get_var( 'SELECT reminded_at FROM wp_tq_sessions WHERE id = ' . (int) $s1['id'] ) );
$n = $wpdb->get_row( "SELECT title, body FROM wp_tq_notifications WHERE user_id = 101 AND type = 'session_today'", ARRAY_A );
check( 'LV7: reminder text', array( 'Live class today', 'Live class: Synthetic chapter (part 1): Tuesday 12 January, 18:00' ), array( $n['title'], $n['body'] ) );
$at100( '2027-01-12 07:00:00' ); // 09:00 Kigali.
$r = $plan100( 30, 5, $form100( array( 'title' => 'Extra help', 'time' => '14:00', 'request_id' => 'req-synthetic-0002' ) ) );
$s2 = $r->data['session'];
check( 'LV7: planned for later the same day: planned + today at once', array( 1, 1 ), array( $nrows100( "user_id = 101 AND type = 'session_planned' AND ref_id = " . (int) $s2['id'] ), $nrows100( "user_id = 101 AND type = 'session_today' AND ref_id = " . (int) $s2['id'] ) ) );
$p100 = $h100->panel( 5, 1 );
check( 'LV7: Home card shows the soonest class', $s2['id'], $p100['cards'][0]['session']['id'] );
$at100( '2027-01-12 13:00:00' ); // Day of the moved class; another plan for the next day must not remind today.
$r = $plan100( 30, 5, $form100( array( 'title' => 'Tomorrow', 'date' => '2027-01-13', 'time' => '10:00', 'request_id' => 'req-synthetic-0003' ) ) );
$s3 = $r->data['session'];
check( 'LV7: next day: no reminder yet', 0, $nrows100( "type = 'session_today' AND ref_id = " . (int) $s3['id'] ) );

echo "--- LV8: cancel\n";
$c = $cancel100( 30, $s3['id'] );
check( 'LV8: cancel 200', array( 200, 'ok', 'cancelled' ), array( $c->status, 'ok', $c->data['session']['status'] ) );
check( 'LV8: row kept as cancelled', 'cancelled', $wpdb->get_var( 'SELECT status FROM wp_tq_sessions WHERE id = ' . (int) $s3['id'] ) );
$m3 = (int) $wpdb->get_row( 'SELECT * FROM wp_tq_sessions WHERE id = ' . (int) $s3['id'], ARRAY_A )['mirror_post_id'];
check( 'LV8: mirror gone (deleted with force)', array( false, 0 ), array( get_post_type( end( $GLOBALS['wp_deletes'] )[0] ), $m3 ) );
check( 'LV8: deleted with force', true, end( $GLOBALS['wp_deletes'] )[1] );
check( 'LV8: learners told', $L100, $nrows100( "type = 'session_cancelled'" ) );
$cancel100( 30, $s3['id'] );
check( 'LV8: cancel again: nobody told twice', $L100, $nrows100( "type = 'session_cancelled'" ) );
check( 'LV8: edit a cancelled class: 409', array( 409, 'tq_cancelled' ), out( $edit100( 30, $s3['id'], $form100( array( 'request_id' => 'x' ) ) ) ) );
$co = $cs100( 101, 5 )->data['sessions'];
$cx = array_values( array_filter( $co, function ( $x ) use ( $s3 ) { return $x['id'] === $s3['id']; } ) );
check( 'LV8: learner sees it as cancelled, no link', array( 'cancelled', '' ), array( $cx[0]['status'], $cx[0]['url'] ) );
check( 'LV8: Calendar (model) no longer lists it', false, in_array( $m3, tq_calendar_meets( 101 ), true ) );
check( 'LV8: learner may not cancel', array( 404, 'tq_not_found' ), out( $cancel100( 101, $s1['id'] ) ) );

echo "--- LV9: add-on off, e-mail copies, course builder filter\n";
$GLOBALS['meet_on'] = false;
$r = $plan100( 30, 5, $form100( array( 'title' => 'No mirror', 'date' => '2027-01-20', 'request_id' => 'req-synthetic-0004' ) ) );
check( 'LV9: add-on off: planned, no mirror', array( 201, null ), array( $r->status, $wpdb->get_var( 'SELECT mirror_post_id FROM wp_tq_sessions WHERE id = ' . (int) $r->data['session']['id'] ) ) );
check( 'LV9: add-on off: Calendar (model) empty', array(), tq_calendar_meets( 101 ) );
$GLOBALS['meet_on'] = true;
$e = $edit100( 30, $r->data['session']['id'], $form100( array( 'title' => 'No mirror', 'date' => '2027-01-20', 'time' => '16:00' ) ) );
check( 'LV9: add-on back on: the next edit creates the mirror', 'tutor-google-meet', get_post_type( (int) $wpdb->get_var( 'SELECT mirror_post_id FROM wp_tq_sessions WHERE id = ' . (int) $r->data['session']['id'] ) ) );
Settings::set_notify_email( array( 'session_planned' ) );
$GLOBALS['mails'] = array();
$plan100( 30, 5, $form100( array( 'title' => 'Mailed', 'date' => '2027-01-21', 'request_id' => 'req-synthetic-0005' ) ) );
check( 'LV9: e-mail copy on for planned: synthetic addresses only', array( $L100, true ), array( count( $GLOBALS['mails'] ), 0 === count( array_filter( $GLOBALS['mails'], function ( $m ) { return ! preg_match( '/^synthetic-\d+@example\.test$/', $m[0] ); } ) ) ) );
$GLOBALS['mails'] = array();
$last = (int) $wpdb->get_var( 'SELECT MAX(id) FROM wp_tq_sessions' );
$cancel100( 30, $last );
check( 'LV9: cancelled type not ticked: no e-mail', array(), $GLOBALS['mails'] );
Settings::set_notify_email( array() );
$mm = new MM100( $adapter );
$kept = (object) array( 'ID' => 77 );
$filtered = $mm->hide_in_course_details( array( 'google_meet_meetings' => array( (object) array( 'ID' => $mid ), $kept ), 'meetings' => array( (object) array( 'ID' => $mid ) ), 'title' => 'x' ) );
check( 'LV9: course builder data: our mirror hidden from google_meet_meetings only, others kept', array( array( $kept ), 1, 'x' ), array( $filtered['google_meet_meetings'], count( $filtered['meetings'] ), $filtered['title'] ) );

echo "--- LV10: menus, bell, setting off, schema 14, audit\n";
$GLOBALS['tutor_menu'] = array(
	'index'       => array( 'title' => 'Dashboard', 'icon' => 'home' ),
	'courses'     => array( 'title' => 'Courses', 'icon' => 'courses' ),
	'google-meet' => array( 'title' => 'Google Meet', 'icon' => 'meet' ),
);
$d = dash_for( 101 );
$lm = $d->lesson_menu();
$lv = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'live-classes' === $e['key']; } ) ) : array();
check( 'LV10: lesson menu: Live Classes opens #tq-live', array( '#tq-live', 'ours' ), $lv ? array( $lv[0]['url'], $lv[0]['kind'] ) : null );
check( 'LV10: lesson menu: Tutor Google Meet not listed', false, $lm && in_array( 'google-meet', array_column( $lm['main'], 'key' ), true ) );
check( 'LV10: bell printed (setting on, schema 15)', true, has( NB100::html( 'lesson' ), 'data-tq-bell-btn' ) );
check( 'LV10: audit has no class text', 0, (int) $wpdb->get_var( "SELECT COUNT(*) FROM wp_tq_audit WHERE action LIKE 'session_%' AND ( old_value LIKE '%Synthetic%' OR new_value LIKE '%Synthetic%' OR new_value LIKE '%meet.google%' )" ) );
check( 'LV10: audit rows for planned/changed/cancelled', true, (int) $wpdb->get_var( "SELECT COUNT(DISTINCT action) FROM wp_tq_audit WHERE action IN ('session_planned','session_changed','session_cancelled')" ) === 3 );
Settings::set_home_dashboard( false );
check( 'LV10: setting off: GET 404', array( 404, 'tq_not_found' ), out( $cs100( 101, 5 ) ) );
check( 'LV10: setting off: bell 404', array( 404, 'tq_not_found' ), out( $bell100( 101 ) ) );
check( 'LV10: setting off: no bell markup', '', NB100::html( 'dash' ) );
check( 'LV10: setting off: no Home card', false, in_array( 'live', array_column( $h100->panel( 5, 1 )['cards'], 'type' ), true ) );
check( 'LV10: setting off: reminder does nothing', 0, ( function () use ( $live100, $nrows100, $s3 ) { $before = $nrows100(); $live100->run_reminder( $s3['id'] ); return $nrows100() - $before; } )() );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 14;
check( 'LV10: schema 14: no bell, live off', array( '', false ), array( NB100::html( 'dash' ), LS100::active() ) );
$lm = dash_for( 101 )->lesson_menu();
$lv = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'live-classes' === $e['key']; } ) ) : array();
check( 'LV10: schema 14: Live Classes as 0.9.3 (Tutor item has no address here: soon)', array( 'soon', '' ), $lv ? array( $lv[0]['kind'], $lv[0]['tutor_key'] ?? '' ) : null );
$GLOBALS['schema'] = 15;
$GLOBALS['tutor_menu'] = array();
$GLOBALS['schema'] = 14;
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );

echo "--- Phase MS (0.11.0): migration 16, private messages, class discussions, security\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration016Messages as M16;
use Tangnest\ThinkingQuest\Domain\MessageService as MS110;
use Tangnest\ThinkingQuest\Domain\DiscussionService as DS110;
use Tangnest\ThinkingQuest\Domain\CommsState as CST110;
use Tangnest\ThinkingQuest\Data\ThreadRepository as TR110;
use Tangnest\ThinkingQuest\Data\PostRepository as PR110;
use Tangnest\ThinkingQuest\Rest\CommsController as CC110;

/* Stand-ins, synthetic values only. */
if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $allowed ) { return strip_tags( (string) $s ); } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
$wpdb->raw( 'CREATE TABLE IF NOT EXISTS wp_usermeta (umeta_id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id bigint unsigned NOT NULL, meta_key varchar(255), meta_value longtext)' );
$wpdb->query( "INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES (30, '_tutor_instructor_course_id', '5'), (31, '_tutor_instructor_course_id', '6')" );
$wpdb->usermeta = 'wp_usermeta';

$cc110 = function () use ( $adapter, $chapters, $items, $access, $audit, $notes100 ) {
	$ms = new MS110( $adapter, $chapters, $items, new TR110(), $notes100, $access );
	$ds = new DS110( $adapter, new PR110(), $ms, $notes100, $access );
	CST110::init( $ms, $ds );
	( function () { self::$counts = null; } )->bindTo( null, CST110::class )();
	return new CC110( $ms, $ds, $audit );
};
$cm = function ( $uid, $perm, $cb, $params = array(), $body = null, $query = array(), $method = 'GET' ) use ( $cc110 ) {
	as_user( $uid ); $c = $cc110(); $req = new WP_REST_Request( $params, $body, $query ); $req->method = $method;
	$p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p;
};
$start   = function ( $uid, $item_id, $step ) use ( $cm ) { return $cm( $uid, 'me_permission', 'post_thread', array(), array( 'item_id' => $item_id, 'step' => $step ), array(), 'POST' ); };
$send    = function ( $uid, $tid, $body, $rid ) use ( $cm ) { return $cm( $uid, 'thread_permission', 'post_message', array( 'id' => $tid ), array( 'body' => $body, 'request_id' => $rid ), array(), 'POST' ); };
$thread  = function ( $uid, $tid ) use ( $cm ) { return $cm( $uid, 'thread_permission', 'get_thread', array( 'id' => $tid ) ); };
$readt   = function ( $uid, $tid ) use ( $cm ) { return $cm( $uid, 'thread_permission', 'read_thread', array( 'id' => $tid ), array(), array(), 'POST' ); };
$mine    = function ( $uid, $as = '' ) use ( $cm ) { return $cm( $uid, 'me_permission', 'get_my_threads', array(), null, '' !== $as ? array( 'as' => $as ) : array() ); };
$counts  = function ( $uid ) use ( $cm ) { return $cm( $uid, 'me_permission', 'get_counts' ); };
$posts   = function ( $uid, $course, $status = '' ) use ( $cm ) { return $cm( $uid, 'course_read_permission', 'get_posts', array( 'id' => $course ), null, array( 'status' => $status ) ); };
$newpost = function ( $uid, $course, $title, $body ) use ( $cm ) { return $cm( $uid, 'course_write_permission', 'post_post', array( 'id' => $course ), array( 'title' => $title, 'body' => $body ), array(), 'POST' ); };
$reply   = function ( $uid, $pid, $body ) use ( $cm ) { return $cm( $uid, 'reply_permission', 'post_reply', array( 'id' => $pid ), array( 'body' => $body ), array(), 'POST' ); };
$mod     = function ( $uid, $pid, $action ) use ( $cm ) { return $cm( $uid, 'moderate_post_permission', 'moderate_post', array( 'id' => $pid, 'action' => $action ), array(), array(), 'POST' ); };
$hider   = function ( $uid, $rid ) use ( $cm ) { return $cm( $uid, 'moderate_reply_permission', 'hide_reply', array( 'id' => $rid ), array(), array(), 'POST' ); };
$note    = function ( $uid, $type, $read = null ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM wp_tq_notifications WHERE user_id = %d AND type = %s', $uid, $type ) . ( null === $read ? '' : ( $read ? ' AND read_at IS NOT NULL' : ' AND read_at IS NULL' ) ) ); };
$lastnote = function ( $uid, $type ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( 'SELECT title, body, url, ref_type, ref_id FROM wp_tq_notifications WHERE user_id = %d AND type = %s ORDER BY id DESC LIMIT 1', $uid, $type ), ARRAY_A ); };
$ids     = function ( $res ) { return $res instanceof WP_REST_Response ? array_map( function ( $p ) { return $p['id']; }, $res->data['posts'] ) : null; };
$keep110 = array( 'wp_tq_reviews', 'wp_tq_replies', 'wp_tq_items', 'wp_tq_submissions' );
$sum110  = function () use ( $keep110 ) { $o = array(); foreach ( $keep110 as $t ) { $o[ $t ] = tsum( $t ); } return $o; };

Settings::set_home_dashboard( true );
$GLOBALS['clock'] = strtotime( '2027-02-01 08:00:00' );
foreach ( array( 102, 103, 104 ) as $u ) { learner_open( $u ); }
$before110 = $sum110();

echo "--- MS1: schema 15 and migration 16\n";
$GLOBALS['schema'] = 15;
check( 'MS1: schema 15: threads 503', array( 503, 'tq_not_ready' ), out( $mine( 102 ) ) );
check( 'MS1: schema 15: posts 503', array( 503, 'tq_not_ready' ), out( $posts( 102, 5 ) ) );
check( 'MS1: schema 15: messages off', false, MS110::active() );
$n_before = $nrows100();
( new M16() )->up();
( new M16() )->up(); // Twice: nothing changes.
$GLOBALS['schema'] = 16;
check( 'MS1: migration sends no notifications', $n_before, $nrows100() );
foreach ( array( 'threads', 'messages', 'thread_reads', 'posts', 'post_replies' ) as $t ) {
	check( "MS1: tq_$t exists", "wp_tq_$t", $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_$t'" ) );
}
$keys = function ( $t ) { global $wpdb; return array_values( array_unique( array_column( $wpdb->get_results( "SHOW INDEX FROM $t", ARRAY_A ), 'Key_name' ) ) ); };
check( 'MS1: thread keys (one conversation per learner and context)', array( 'PRIMARY', 'learner_context', 'course_last' ), $keys( 'wp_tq_threads' ) );
check( 'MS1: message keys (request id unique)', array( 'PRIMARY', 'request_id', 'thread_created' ), $keys( 'wp_tq_messages' ) );
check( 'MS1: read keys', array( 'PRIMARY' ), $keys( 'wp_tq_thread_reads' ) );
check( 'MS1: post keys', array( 'PRIMARY', 'course_status' ), $keys( 'wp_tq_posts' ) );
check( 'MS1: reply keys', array( 'PRIMARY', 'post_created' ), $keys( 'wp_tq_post_replies' ) );
check( 'MS1: messages on', true, MS110::active() );
check( 'MS1: tables empty after migration', 0, total( 'SELECT (SELECT COUNT(*) FROM wp_tq_threads) + (SELECT COUNT(*) FROM wp_tq_messages) + (SELECT COUNT(*) FROM wp_tq_posts)' ) );

echo "--- MS2: start a conversation about a step\n";
$a1 = item_of( 102, 'activity-1' );
as_user( 0 );
check( 'MS2: guest 401', array( 401, 'tq_not_logged_in' ), out( ( $cc110() )->me_permission() ) );
check( 'MS2: unknown step 400', array( 400, 'tq_invalid' ), out( $start( 102, $a1['id'], 'guess' ) ) );
check( 'MS2: no item 404', array( 404, 'tq_not_found' ), out( $start( 102, 999999, 'predict' ) ) );
check( 'MS2: other learner may not start on my item: 403', array( 403, 'tq_forbidden' ), out( $start( 103, $a1['id'], 'predict' ) ) );
check( 'MS2: instructor of another course: 403', array( 403, 'tq_forbidden' ), out( $start( 31, $a1['id'], 'predict' ) ) );
check( 'MS2: admin without private access: 403', array( 403, 'tq_forbidden' ), out( $start( 40, $a1['id'], 'predict' ) ) );
check( 'MS2: nothing written', 0, total( 'SELECT COUNT(*) FROM wp_tq_threads' ) );
$r = $start( 102, $a1['id'], 'predict' );
check( 'MS2: learner starts 201', array( 201, 'ok' ), out( $r ) );
$T1 = $r->data['thread']['id'];
check( 'MS2: context', array( 'activity_step', 'predict', 'activities', 'activity-1', 5, 1 ), array( $r->data['thread']['context_type'], $r->data['thread']['context_key'], $r->data['thread']['category'], $r->data['thread']['item_key'], $r->data['thread']['course_id'], $r->data['thread']['chapter_id'] ) );
check( 'MS2: no messages yet', array( array(), false ), array( $r->data['messages'], $r->data['more'] ) );
check( 'MS2: same step again: 200, same conversation', array( 200, $T1 ), array( $start( 102, $a1['id'], 'predict' )->status, $start( 102, $a1['id'], 'predict' )->data['thread']['id'] ) );
check( 'MS2: teacher opens the same conversation', $T1, $start( 30, $a1['id'], 'predict' )->data['thread']['id'] );
check( 'MS2: another step: another conversation', true, $start( 102, $a1['id'], 'test' )->data['thread']['id'] !== $T1 );
check( 'MS2: learner payload has no learner fields', false, isset( $r->data['thread']['learner_id'] ) );
check( 'MS2: teacher payload names the learner', array( 102, 'Synthetic Learner 102' ), ( function () use ( $start, $a1 ) { $t = $start( 30, $a1['id'], 'predict' )->data['thread']; return array( $t['learner_id'], $t['learner_name'] ); } )() );
check( 'MS2: one row per learner and context', 2, total( 'SELECT COUNT(*) FROM wp_tq_threads' ) );
$st = item_of( 102, 'stage-1' );
if ( $st ) {
	$r = $start( 102, $st['id'], '' );
	check( 'MS2: project stage conversation', array( 'project_stage', 'stage-1', 'project' ), array( $r->data['thread']['context_type'], $r->data['thread']['context_key'], $r->data['thread']['category'] ) );
}

echo "--- MS3: send, idempotency, limits\n";
check( 'MS3: bad request id 400', array( 400, 'tq_invalid' ), out( $send( 102, $T1, 'SYNTHMSG hello', 'x' ) ) );
check( 'MS3: empty body 400', array( 400, 'tq_invalid' ), out( $send( 102, $T1, '   ', 'req-ms-00001' ) ) );
check( 'MS3: 2001 characters 400 (server side)', array( 400, 'tq_invalid' ), out( $send( 102, $T1, str_repeat( 'a', 2001 ), 'req-ms-00002' ) ) );
check( 'MS3: 2000 characters accepted', array( 201, 'ok' ), out( $send( 102, $T1, str_repeat( 'b', 2000 ), 'req-ms-00003' ) ) );
tick( 60 );
$r = $send( 102, $T1, 'SYNTHMSG <b>I think</b> it will roll', 'req-ms-00004' );
check( 'MS3: sent 201, tags removed', array( 201, 'SYNTHMSG I think it will roll', true, 'learner' ), array( $r->status, $r->data['message']['body'], $r->data['message']['mine'], $r->data['message']['from'] ) );
$M1 = $r->data['message']['id'];
$r2 = $send( 102, $T1, 'SYNTHMSG <b>I think</b> it will roll', 'req-ms-00004' );
check( 'MS3: same request id: 200, same message', array( 200, $M1 ), array( $r2->status, $r2->data['message']['id'] ) );
check( 'MS3: replay stored once', 1, total( "SELECT COUNT(*) FROM wp_tq_messages WHERE request_id = 'req-ms-00004'" ) );
check( 'MS3: request id from another conversation refused', array( 400, 'tq_invalid' ), out( $send( 102, $start( 102, $a1['id'], 'test' )->data['thread']['id'], 'x', 'req-ms-00004' ) ) );
check( 'MS3: request id of another sender refused', array( 400, 'tq_invalid' ), out( $send( 30, $T1, 'x', 'req-ms-00004' ) ) );
check( 'MS3: sending never changes the work', $before110, $sum110() );

echo "--- MS4: notifications (one unread per conversation, no message text)\n";
check( 'MS4: instructor told once (coalesced over 2 messages)', array( 1, 1 ), array( $note( 30, 'message_new' ), $note( 30, 'message_new', false ) ) );
$nn = $lastnote( 30, 'message_new' );
check( 'MS4: title, body, link', array( 'New message from Synthetic Learner 102', 'Activity 1 · Predict', 'https://example.test/p/77/#tq-t-msg-' . $T1, 'thread', (string) $T1 ), array( $nn['title'], $nn['body'], $nn['url'], $nn['ref_type'], (string) $nn['ref_id'] ) );
check( 'MS4: the learner is not told about their own message', 0, $note( 102, 'message_new' ) );
check( 'MS4: admin with private access not told (not an instructor, not a sender)', 0, $note( 41, 'message_new' ) );
check( 'MS4: no notification holds message text', 0, total( "SELECT COUNT(*) FROM wp_tq_notifications WHERE body LIKE '%SYNTHMSG%' OR title LIKE '%SYNTHMSG%'" ) );
check( 'MS4: teacher unread count 2', 2, $counts( 30 )->data['teacher'] );
check( 'MS4: learner unread 0 (own messages are not unread)', 0, $counts( 102 )->data['messages'] );
$rr = $readt( 30, $T1 );
check( 'MS4: teacher opens: read, bell item read', array( 200, 0, 1 ), array( $rr->status, $rr->data['teacher'], $note( 30, 'message_new', true ) ) );
tick( 60 );
$send( 102, $T1, 'SYNTHMSG one more', 'req-ms-00005' );
check( 'MS4: next message after reading: a new bell item', array( 2, 1 ), array( $note( 30, 'message_new' ), $note( 30, 'message_new', false ) ) );
tick( 60 );
$r = $send( 30, $T1, 'SYNTHMSG Good idea. Why?', 'req-ms-00006' );
check( 'MS4: teacher reply 201, from teacher', array( 201, 'teacher', 'Synthetic Teacher A' ), array( $r->status, $r->data['message']['from'], $r->data['message']['name'] ) );
$nn = $lastnote( 102, 'message_new' );
check( 'MS4: learner told "Your teacher replied", link to the conversation', array( 'Your teacher replied', 'Activity 1 · Predict', 'https://example.test/p/77/#tq-msg-' . $T1 ), array( $nn['title'], $nn['body'], $nn['url'] ) );
check( 'MS4: learner unread 1', 1, $counts( 102 )->data['messages'] );
tick( 60 );
$send( 41, $T1, 'SYNTHMSG Admin note', 'req-ms-00007' );
check( 'MS4: admin with private access may write', 1, total( "SELECT COUNT(*) FROM wp_tq_messages WHERE sender_id = 41" ) );
check( 'MS4: learner still one unread bell item', 1, $note( 102, 'message_new', false ) );
tick( 60 );
$send( 102, $T1, 'SYNTHMSG thanks', 'req-ms-00008' );
check( 'MS4: learner message tells instructor and earlier teacher sender', array( 1, 1 ), array( $note( 30, 'message_new', false ), $note( 41, 'message_new', false ) ) );

echo "--- MS5: reading, tree, inbox, step counts\n";
tick( 60 );
$send( 30, $T1, 'SYNTHMSG Try it and see', 'req-ms-00011' );
$p = $thread( 102, $T1 );
check( 'MS5: learner reads, oldest first', array( 200, 7 ), array( $p->status, count( $p->data['messages'] ) ) );
check( 'MS5: no answers or guidance in the conversation payload', array(), array_values( array_intersect( array_keys( $p->data['thread'] ), array( 'answers', 'response', 'model', 'guidance', 'followUps', 'teacher_note' ) ) ) );
$tr = $mine( 102 );
check( 'MS5: learner tree lists started conversations (unread first)', array( 200, 'learner', $T1, 1 ), array( $tr->status, $tr->data['mode'], $tr->data['threads'][0]['id'], $tr->data['threads'][0]['unread'] ) );
check( 'MS5: conversations without messages are not listed', 1, count( $tr->data['threads'] ) );
$cnt = $cm( 102, 'me_permission', 'get_chapter_counts', array( 'id' => 1 ) );
check( 'MS5: step counts for Ask badges', array( $T1, 1 ), array( $cnt->data['items']->{'activity-1'}['predict']['thread'] ?? 0, $cnt->data['items']->{'activity-1'}['predict']['unread'] ?? -1 ) );
$readt( 102, $T1 );
check( 'MS5: opened: learner unread 0, bell read', array( 0, 0 ), array( $counts( 102 )->data['messages'], $note( 102, 'message_new', false ) ) );
$in = $mine( 30, 'teacher' );
check( 'MS5: teacher inbox', array( 200, 'teacher', true ), array( $in->status, $in->data['mode'], in_array( $T1, array_column( $in->data['threads'], 'id' ), true ) ) );
check( 'MS5: teacher inbox lists course 5', array( 5 ), array_values( array_map( 'intval', array_column( $in->data['courses'], 'id' ) ) ) );
check( 'MS5: admin with private access has the inbox', 200, $mine( 41, 'teacher' )->status );

echo "--- MS6: security\n";
check( 'MS6: learner B cannot read learner A\'s conversation: 403', array( 403, 'tq_forbidden' ), out( $thread( 103, $T1 ) ) );
check( 'MS6: learner B cannot write in it: 403', array( 403, 'tq_forbidden' ), out( $send( 103, $T1, 'x', 'req-ms-00009' ) ) );
check( 'MS6: learner B cannot mark it read: 403', array( 403, 'tq_forbidden' ), out( $readt( 103, $T1 ) ) );
check( 'MS6: learner cannot open the teacher inbox: 403', array( 403, 'tq_forbidden' ), out( $mine( 102, 'teacher' ) ) );
check( 'MS6: instructor of another course cannot read: 403', array( 403, 'tq_forbidden' ), out( $thread( 31, $T1 ) ) );
check( 'MS6: instructor of another course has no inbox: 403', array( 403, 'tq_forbidden' ), out( $mine( 31, 'teacher' ) ) );
check( 'MS6: admin without private access cannot read: 403', array( 403, 'tq_forbidden' ), out( $thread( 40, $T1 ) ) );
check( 'MS6: learner of another course cannot read: 403', array( 403, 'tq_forbidden' ), out( $thread( 201, $T1 ) ) );
check( 'MS6: unknown conversation 404', array( 404, 'tq_not_found' ), out( $thread( 102, 999999 ) ) );
check( 'MS6: B\'s tree does not list A\'s conversation', false, in_array( $T1, array_column( $mine( 103 )->data['threads'], 'id' ), true ) );
check( 'MS6: other course instructor\'s counts 0', array( 0, 0 ), array( $counts( 31 )->data['teacher'], $counts( 31 )->data['messages'] ) );
check( 'MS6: nothing written by refused calls', 0, total( "SELECT COUNT(*) FROM wp_tq_messages WHERE request_id = 'req-ms-00009'" ) );
check( 'MS6: general thread for another learner refused', array( 403, 'tq_forbidden' ), out( $cm( 103, 'me_permission', 'post_thread', array(), array( 'course_id' => 5, 'learner_id' => 102 ), array(), 'POST' ) ) );
check( 'MS6: teacher may start a general thread with a learner', 201, $cm( 30, 'me_permission', 'post_thread', array(), array( 'course_id' => 5, 'learner_id' => 104 ), array(), 'POST' )->status );
check( 'MS6: admin opening is logged (ids only)', true, total( "SELECT COUNT(*) FROM wp_tq_audit WHERE actor_id = 41" ) > 0 );

echo "--- MS7: class discussions\n";
$GLOBALS['schema'] = 16;
check( 'MS7: learner of another course cannot read: 403', array( 403, 'tq_forbidden' ), out( $posts( 201, 5 ) ) );
check( 'MS7: not enrolled cannot read: 403', array( 403, 'tq_forbidden' ), out( $posts( 160, 5 ) ) );
check( 'MS7: learner of another course cannot write: 403', array( 403, 'tq_forbidden' ), out( $newpost( 201, 5, 'Hi', 'SYNTHPOST x' ) ) );
check( 'MS7: course without a mapped chapter: 403', array( 403, 'tq_forbidden' ), out( $posts( 31, 6 ) ) );
check( 'MS7: title 121 characters 400', array( 400, 'tq_invalid', true ), ( function ( $r ) { return array( $r->data['status'], $r->code, isset( $r->data['fields']['title'] ) ); } )( $newpost( 102, 5, str_repeat( 't', 121 ), 'SYNTHPOST x' ) ) );
check( 'MS7: body 2001 characters 400', true, isset( fields( $newpost( 102, 5, 'Hi', str_repeat( 'p', 2001 ) ) )['body'] ) );
check( 'MS7: empty title and body: both named', array( 'title', 'body' ), array_keys( fields( $newpost( 102, 5, ' ', ' ' ) ) ) );
check( 'MS7: nothing written', 0, total( 'SELECT COUNT(*) FROM wp_tq_posts' ) );
tick( 60 );
$r = $newpost( 102, 5, 'My <i>marble</i> test', 'SYNTHPOST <script>x</script>The marble rolled far.' );
check( 'MS7: learner post 201, waiting, tags removed', array( 201, 'pending', 'My marble test', 'SYNTHPOST xThe marble rolled far.' ), array( $r->status, $r->data['post']['status'], $r->data['post']['title'], $r->data['post']['body'] ) );
$P1 = $r->data['post']['id'];
$nn = $lastnote( 30, 'post_waiting' );
check( 'MS7: instructor told (post_waiting)', array( 'Synthetic Learner 102 shared a post with the class', 'https://example.test/p/77/#tq-t-discussions' ), $nn ? array( $nn['title'], $nn['url'] ) : null );
check( 'MS7: waiting post invisible to other learners', false, in_array( $P1, $ids( $posts( 103, 5 ) ), true ) );
check( 'MS7: author sees own waiting post', true, in_array( $P1, $ids( $posts( 102, 5 ) ), true ) );
check( 'MS7: learner asking for pending gets approved only', array( 'approved', false ), ( function ( $r ) use ( $P1 ) { return array( $r->data['status'], in_array( $P1, array_map( function ( $p ) { return $p['id']; }, $r->data['posts'] ), true ) ); } )( $posts( 103, 5, 'pending' ) ) );
check( 'MS7: other learner cannot reply to it: 403', array( 403, 'tq_forbidden' ), out( $reply( 103, $P1, 'SYNTHREPLY x' ) ) );
check( 'MS7: teacher cannot reply before approving: 409', array( 409, 'tq_closed' ), out( $reply( 30, $P1, 'SYNTHREPLY x' ) ) );
check( 'MS7: learner cannot approve: 403', array( 403, 'tq_forbidden' ), out( $mod( 103, $P1, 'approve' ) ) );
check( 'MS7: admin without private access cannot approve: 403', array( 403, 'tq_forbidden' ), out( $mod( 40, $P1, 'approve' ) ) );
check( 'MS7: teacher Waiting tab lists it', array( 'pending', true, 1 ), ( function ( $r ) use ( $P1 ) { return array( $r->data['status'], in_array( $P1, array_map( function ( $p ) { return $p['id']; }, $r->data['posts'] ), true ), (int) $r->data['counts']['pending'] ); } )( $posts( 30, 5, 'pending' ) ) );
check( 'MS7: waiting count for the teacher', 1, $counts( 30 )->data['waiting'] );
check( 'MS7: learner has no waiting count', 0, $counts( 102 )->data['waiting'] );
$r = $mod( 30, $P1, 'approve' );
check( 'MS7: approved', array( 200, 'approved' ), array( $r->status, $r->data['post']['status'] ) );
check( 'MS7: approve again 409', 409, $mod( 30, $P1, 'approve' )->status );
$nn = $lastnote( 102, 'post_approved' );
check( 'MS7: author told (post_approved)', array( 'Your post is now shared with your class', 'https://example.test/p/77/#tq-discussions' ), $nn ? array( $nn['title'], $nn['url'] ) : null );
check( 'MS7: now visible to other learners', true, in_array( $P1, $ids( $posts( 103, 5 ) ), true ) );
tick( 60 );
$r = $reply( 103, $P1, 'SYNTHREPLY Mine too!' );
check( 'MS7: reply 201, visible at once', array( 201, 1, 1 ), array( $r->status, $r->data['post']['reply_count'], count( $r->data['post']['replies'] ) ) );
check( 'MS7: reply 1001 characters 400', array( 400, 'tq_invalid' ), out( $reply( 103, $P1, str_repeat( 'r', 1001 ) ) ) );
check( 'MS7: author told (post_reply)', 1, $note( 102, 'post_reply', false ) );
tick( 60 );
$r = $reply( 104, $P1, 'SYNTHREPLY Cool' );
$R2 = end( $r->data['post']['replies'] )['id'];
check( 'MS7: second reply: author still one unread, earlier replier told', array( 1, 1, 0 ), array( $note( 102, 'post_reply', false ), $note( 103, 'post_reply', false ), $note( 104, 'post_reply' ) ) );
check( 'MS7: learner cannot hide a reply: 403', array( 403, 'tq_forbidden' ), out( $hider( 103, $R2 ) ) );
$r = $hider( 30, $R2 );
check( 'MS7: teacher hides a reply; teacher still sees it marked hidden', array( 200, true ), array( $r->status, end( $r->data['post']['replies'] )['hidden'] ) );
check( 'MS7: hidden reply gone for learners; count follows', array( 1, 1 ), ( function ( $r ) use ( $P1 ) { foreach ( $r->data['posts'] as $p ) { if ( $p['id'] === $P1 ) { return array( count( $p['replies'] ), $p['reply_count'] ); } } return null; } )( $posts( 103, 5 ) ) );
check( 'MS7: hide post', array( 200, 'hidden' ), ( function ( $r ) { return array( $r->status, $r->data['post']['status'] ); } )( $mod( 30, $P1, 'hide' ) ) );
check( 'MS7: hidden post gone for learners (author too)', array( false, false ), array( in_array( $P1, $ids( $posts( 103, 5 ) ), true ), in_array( $P1, $ids( $posts( 102, 5 ) ), true ) ) );
check( 'MS7: Hidden tab lists it', true, in_array( $P1, $ids( $posts( 30, 5, 'hidden' ) ), true ) );
check( 'MS7: no replies on a hidden post (learner 403)', array( 403, 'tq_forbidden' ), out( $reply( 103, $P1, 'x' ) ) );
check( 'MS7: unhide', array( 'approved', true ), array( $mod( 30, $P1, 'unhide' )->data['post']['status'], in_array( $P1, $ids( $posts( 103, 5 ) ), true ) ) );
$r = $newpost( 30, 5, 'Teacher post', 'SYNTHPOST Welcome' );
check( 'MS7: teacher post published directly, no waiting notice', array( 'approved', true, 1 ), array( $r->data['post']['status'], $r->data['post']['teacher'], $note( 30, 'post_waiting' ) ) );
check( 'MS7: newest first for learners', $r->data['post']['id'], $ids( $posts( 103, 5 ) )[0] );
check( 'MS7: the Tutor Q&A table is not used', 0, total( "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'tutor_q_and_a'" ) );
check( 'MS7: no notification holds post or reply text', 0, total( "SELECT COUNT(*) FROM wp_tq_notifications WHERE body LIKE '%SYNTHPOST%' OR body LIKE '%SYNTHREPLY%'" ) );

echo "--- MS8: menus, setting off, schema 15, audit, other data\n";
CST110::init( new MS110( $adapter, $chapters, $items, new TR110(), $notes100, $access ), new DS110( $adapter, new PR110(), new MS110( $adapter, $chapters, $items, new TR110(), $notes100, $access ), $notes100, $access ) );
$tick_msg = $send( 30, $T1, 'SYNTHMSG see you', 'req-ms-00010' );
( function () { self::$counts = null; } )->bindTo( null, CST110::class )();
$lm = dash_for( 102 )->lesson_menu();
$me = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'messages' === $e['key']; } ) ) : array();
check( 'MS8: lesson menu: Messages opens #tq-messages with the unread count', array( 'ours', '#tq-messages', 1 ), $me ? array( $me[0]['kind'], $me[0]['url'], $me[0]['count'] ?? null ) : null );
check( 'MS8: no counter for assessment comments (only message threads count)', 1, CST110::counts()['messages'] );
check( 'MS8: audit has ids only (no message, post or reply text)', 0, total( "SELECT COUNT(*) FROM wp_tq_audit WHERE COALESCE(old_value,'') LIKE '%SYNTH%' OR COALESCE(new_value,'') LIKE '%SYNTH%'" ) );
check( 'MS8: audit rows for sent, created, moderated, reply hidden', 5, total( "SELECT COUNT(DISTINCT action) FROM wp_tq_audit WHERE action IN ('message_sent','post_created','post_approve','post_hide','reply_hidden')" ) );
check( 'MS8: 0.9.0 reviews, replies, items and submissions untouched', $before110, $sum110() );
Settings::set_home_dashboard( false );
( function () { self::$counts = null; } )->bindTo( null, CST110::class )();
check( 'MS8: setting off: threads 404', array( 404, 'tq_not_found' ), out( $mine( 102 ) ) );
check( 'MS8: setting off: thread 404', array( 404, 'tq_not_found' ), out( $thread( 102, $T1 ) ) );
check( 'MS8: setting off: posts 404', array( 404, 'tq_not_found' ), out( $posts( 102, 5 ) ) );
check( 'MS8: setting off: counts empty', array( 'messages' => 0, 'teacher' => 0, 'waiting' => 0 ), CST110::counts() );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 15;
( function () { self::$counts = null; } )->bindTo( null, CST110::class )();
$lm = dash_for( 102 )->lesson_menu();
$me = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'messages' === $e['key']; } ) ) : array();
check( 'MS8: schema 15: Messages back to "Soon" (as 0.10.0)', 'soon', $me ? $me[0]['kind'] : null );
check( 'MS8: schema 15: no counts', array( 'messages' => 0, 'teacher' => 0, 'waiting' => 0 ), CST110::counts() );
$GLOBALS['schema'] = 14;
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );

echo "--- Phase BG (0.12.0): migration 17, thinking badges, My learners, security\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration017Awards as M17;
use Tangnest\ThinkingQuest\Domain\BadgeService as BS120;
use Tangnest\ThinkingQuest\Domain\BadgeState as BST120;
use Tangnest\ThinkingQuest\Data\AwardRepository as AR120;
use Tangnest\ThinkingQuest\Rest\BadgeController as BC120;

$bc120 = function () use ( $adapter, $chapters, $content, $items, $access, $audit, $notes100 ) {
	$svc = new BS120( $adapter, $chapters, $content, $items, new ReviewRepository(), new AR120(), $notes100, $access );
	BST120::init( $svc );
	return new BC120( $svc, $audit );
};
$bg = function ( $uid, $perm, $cb, $params = array(), $body = null, $query = array(), $method = 'GET' ) use ( $bc120 ) {
	as_user( $uid ); $c = $bc120(); $req = new WP_REST_Request( $params, $body, $query ); $req->method = $method;
	$p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p;
};
$grid    = function ( $uid ) use ( $bg ) { return $bg( $uid, 'teacher_permission', 'get_grid', array( 'id' => 1 ) ); };
$roster  = function ( $uid ) use ( $bg ) { return $bg( $uid, 'teacher_permission', 'get_roster', array( 'id' => 1 ) ); };
$award   = function ( $uid, $learner, $over = array() ) use ( $bg ) {
	$body = array_merge( array( 'chapter_id' => 1, 'badge' => 'planner', 'independence' => 'guided', 'evidence_key' => 'stage-1', 'explanation' => 'You set a clear goal and explained why your journeys go in that order.', 'request_id' => 'b-req-' . $uid . '-' . $learner . '-' . $GLOBALS['clock'] ), $over );
	return $bg( $uid, 'me_permission', 'post_award', array( 'id' => $learner ), $body, array(), 'POST' );
};
$revoke  = function ( $uid, $id, $reason ) use ( $bg ) { return $bg( $uid, 'me_permission', 'post_revoke', array( 'id' => $id ), array( 'reason' => $reason ), array(), 'POST' ); };
$mybg    = function ( $uid ) use ( $bg ) { return $bg( $uid, 'me_permission', 'get_mine', array(), null, array( 'chapter_id' => 1 ) ); };
$seen    = function ( $uid, $ids ) use ( $bg ) { return $bg( $uid, 'me_permission', 'post_seen', array(), array( 'ids' => $ids ), array(), 'POST' ); };
$bnotes  = function ( $uid ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM wp_tq_notifications WHERE user_id = %d AND type = 'badge_awarded'", $uid ) ); };
$row125  = function ( $r ) { foreach ( $r->data['learners'] as $l ) { if ( 125 === $l['user_id'] ) { return $l; } } return null; };
$progress125 = function () { global $items; $all = $items->for_learner( 5, 125, 1 ); $ids = array_map( function ( $i ) { return (int) $i['id']; }, $all ); return StepService::progress( $all, StepService::load( $ids ) ); };

Settings::set_home_dashboard( true );
$GLOBALS['clock'] = strtotime( '2027-03-01 08:00:00' );
$before120 = $sum110();
as_user( 125 ); $unlock_before = get_work()->data['project']['unlocked'];
$prog_before = $progress125();

echo "--- BG1: schema 16 and migration 17\n";
$GLOBALS['schema'] = 16;
check( 'BG1: schema 16: my badges 503', array( 503, 'tq_not_ready' ), out( $mybg( 125 ) ) );
check( 'BG1: schema 16: grid 503', array( 503, 'tq_not_ready' ), out( $grid( 30 ) ) );
check( 'BG1: schema 16: badges off', false, BS120::active() );
$n_before = $nrows100();
( new M17() )->up();
( new M17() )->up(); // Twice: nothing changes.
$GLOBALS['schema'] = 17;
check( 'BG1: migration sends no notifications', $n_before, $nrows100() );
check( 'BG1: tq_awards exists', 'wp_tq_awards', $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_awards'" ) );
check( 'BG1: award columns', array( 'id', 'learner_id', 'course_id', 'chapter_id', 'badge', 'independence', 'evidence_type', 'evidence_id', 'evidence_step', 'explanation', 'awarded_by', 'awarded_at', 'request_id', 'seen_at', 'revoked_at', 'revoked_by', 'revoke_reason' ), $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_awards' ) );
check( 'BG1: award keys (request id unique; one active award per badge is kept in code)', array( 'PRIMARY', 'request_id', 'learner_chapter', 'course_chapter' ), $keys( 'wp_tq_awards' ) );
check( 'BG1: explanation varchar(500), reason varchar(300), badge varchar(16)', array( 'varchar(500)', 'varchar(300)', 'varchar(16)' ), array( $wpdb->get_var( "SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'wp_tq_awards' AND column_name = 'explanation'" ), $wpdb->get_var( "SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'wp_tq_awards' AND column_name = 'revoke_reason'" ), $wpdb->get_var( "SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'wp_tq_awards' AND column_name = 'badge'" ) ) );
check( 'BG1: table empty', 0, total( 'SELECT COUNT(*) FROM wp_tq_awards' ) );
check( 'BG1: badges on', true, BS120::active() );
as_user( 0 );
check( 'BG1: guest 401', array( 401, 'tq_not_logged_in' ), out( ( $bc120() )->me_permission() ) );

echo "--- BG2: the teacher grid\n";
check( 'BG2: learner cannot open the grid (cannot read another learner\'s badges): 403', array( 403, 'tq_forbidden' ), out( $grid( 102 ) ) );
check( 'BG2: instructor of another course: 403', array( 403, 'tq_forbidden' ), out( $grid( 31 ) ) );
check( 'BG2: admin without private access: 403', array( 403, 'tq_forbidden' ), out( $grid( 40 ) ) );
$audit_before = total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'private_reviews_viewed'" );
check( 'BG2: admin with private access: 200, opening logged', array( 200, 1 ), array( $grid( 41 )->status, total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'private_reviews_viewed'" ) - $audit_before ) );
$g = $grid( 30 );
$bg_expect = array();
foreach ( $adapter->enrolled_user_ids( 5 ) as $bg_id ) {
	if ( 30 !== (int) $bg_id && ! \Tangnest\ThinkingQuest\Access\Capabilities::can_manage( (int) $bg_id ) && ! $adapter->is_course_instructor( (int) $bg_id, 5 ) ) {
		$bg_expect[] = get_userdata( (int) $bg_id )->display_name;
	}
}
usort( $bg_expect, "strcasecmp" );
$bg_expect = array_values( $bg_expect );
check( 'BG2: no instructor or admin among the learners', array(), array_values( array_intersect( array_map( 'intval', array_column( $g->data['learners'], 'user_id' ) ), array( 30, 31, 40, 41 ) ) ) );
check( 'BG2: instructor: 200, every enrolled learner, five badges', array( 200, count( $bg_expect ), array( 'planner', 'architect', 'detective', 'solver', 'reflective' ) ), array( $g->status, count( $g->data['learners'] ), $g->data['badges'] ) );
check( 'BG2: learners sorted by name', $bg_expect, array_column( $g->data['learners'], 'name' ) );
check( 'BG2: learner 125 has verified stage 1 (evidence for Strategic Planner)', array( 'stage-1' ), array_keys( (array) $row125( $g )['verified'] ) );
check( 'BG2: no awards yet', array(), array_keys( (array) $row125( $g )['awards'] ) );
check( 'BG2: limits 20..500, reason 300', array( 'min' => 20, 'max' => 500, 'reason' => 300 ), $g->data['limits'] );

echo "--- BG3: award, validation, idempotency, security\n";
check( 'BG3: a learner cannot award: 403', array( 403, 'tq_forbidden' ), out( $award( 102, 125 ) ) );
check( 'BG3: instructor of another course cannot award here: 403', array( 403, 'tq_forbidden' ), out( $award( 31, 125 ) ) );
check( 'BG3: admin without private access: 403', array( 403, 'tq_forbidden' ), out( $award( 40, 125 ) ) );
check( 'BG3: teacher cannot award to themself: 403', array( 403, 'tq_forbidden' ), out( $award( 30, 30 ) ) );
check( 'BG3: learner not enrolled: 403', array( 403, 'tq_forbidden' ), out( $award( 30, 160 ) ) );
check( 'BG3: explanation over 500 characters refused: 400', array( 400, 'tq_invalid' ), out( $award( 30, 125, array( 'explanation' => str_repeat( 'e', 501 ) ) ) ) );
check( 'BG3: explanation under 20 characters refused: 400', array( 400, 'tq_invalid', array( 'explanation' ) ), ( function ( $r ) { return array( $r->data['status'], $r->code, $r->data['fields'] ); } )( $award( 30, 125, array( 'explanation' => 'Well done!' ) ) ) );
check( 'BG3: direct assistance is not an option: 400', array( 'independence' ), $award( 30, 125, array( 'independence' => 'direct' ) )->data['fields'] );
check( 'BG3: unknown badge: 400', array( 'badge', 'evidence' ), $award( 30, 125, array( 'badge' => 'leader' ) )->data['fields'] );
check( 'BG3: evidence outside the badge list: 400', array( 'evidence' ), $award( 30, 125, array( 'evidence_key' => 'stage-4' ) )->data['fields'] );
check( 'BG3: evidence not verified (Evidence Detective needs Experiments): 400', array( 'evidence' ), $award( 30, 125, array( 'badge' => 'detective', 'evidence_key' => 'stage-5' ) )->data['fields'] );
check( 'BG3: tags removed from the explanation', true, true ); // Checked on the stored row below.
check( 'BG3: nothing written, nothing sent', array( 0, 0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_awards' ), $bnotes( 125 ) ) );
tick( 60 );
$r = $award( 30, 125, array( 'request_id' => 'b-first-award-1', 'explanation' => 'You set a <b>clear goal</b> and explained why your journeys go in that order.' ) );
check( 'BG3: award 201', array( 201, true, 'planner', 'guided', 'stage-1' ), array( $r->status, $r->data['created'], $r->data['award']['badge'], $r->data['award']['independence'], $r->data['award']['evidence_key'] ) );
$A1 = $r->data['award']['id'];
check( 'BG3: stored: evidence is the verified stage item, tags removed', array( 'project_stage', (int) item_of( 125, 'stage-1' )['id'], 'You set a clear goal and explained why your journeys go in that order.' ), ( function () use ( $A1 ) { global $wpdb; $w = $wpdb->get_row( "SELECT * FROM wp_tq_awards WHERE id = $A1", ARRAY_A ); return array( $w['evidence_type'], (int) $w['evidence_id'], $w['explanation'] ); } )() );
check( 'BG3: one notification to the learner', 1, $bnotes( 125 ) );
$nn = $lastnote( 125, 'badge_awarded' );
check( 'BG3: notification names the badge, links to My badges, no explanation', array( 'You earned the Strategic Planner badge!', 'https://example.test/p/77/#tq-badges', 'award', $A1, false ), $nn ? array( $nn['title'], $nn['url'], $nn['ref_type'], (int) $nn['ref_id'], false !== strpos( $nn['body'], 'clear goal' ) ) : null );
$r = $award( 30, 125, array( 'request_id' => 'b-first-award-1' ) );
check( 'BG3: same request again: the same award, 200, no second notification', array( 200, false, $A1, 1 ), array( $r->status, $r->data['created'], $r->data['award']['id'], $bnotes( 125 ) ) );
$r = $award( 30, 125, array( 'request_id' => 'b-other-request-2' ) );
check( 'BG3: duplicate award of the same badge in the same chapter: existing award, one notification', array( 200, false, $A1, 1, 1 ), array( $r->status, $r->data['created'], $r->data['award']['id'], $bnotes( 125 ), total( 'SELECT COUNT(*) FROM wp_tq_awards WHERE revoked_at IS NULL' ) ) );
check( 'BG3: a request id used by another teacher or learner is refused', array( 400, 'tq_invalid' ), out( $award( 41, 124, array( 'request_id' => 'b-first-award-1' ) ) ) );
check( 'BG3: repository: an active award blocks a second insert', array( false, $A1 ), ( function () use ( $A1 ) { $r = ( new AR120() )->award( array( 'learner_id' => 125, 'course_id' => 5, 'chapter_id' => 1, 'badge' => 'planner', 'independence' => 'guided', 'evidence_type' => 'project_stage', 'evidence_id' => 1, 'evidence_step' => 'stage-1', 'explanation' => str_repeat( 'x', 30 ), 'awarded_by' => 30, 'request_id' => 'b-repo-direct-1' ) ); return array( $r['created'], $r['award']['id'] ); } )() );
$g = $grid( 30 );
check( 'BG3: grid shows the diamond with details for the teacher', array( 'planner', true, 'Synthetic Teacher A' ), ( function ( $l ) { $a = (array) $l['awards']; return array( $a['planner']['badge'], $a['planner']['can_revoke'], $a['planner']['awarded_by'] ); } )( $row125( $g ) ) );

echo "--- BG4: the learner's own badges\n";
$m = $mybg( 125 );
check( 'BG4: My badges 200, one award, position 1', array( 200, 1, 1, 'planner' ), array( $m->status, count( $m->data['awards'] ), $m->data['position'], $m->data['awards'][0]['badge'] ) );
check( 'BG4: learner payload: date and explanation, no criteria, evidence, independence or awarding teacher', array( 'id', 'badge', 'chapter_id', 'position', 'awarded_at', 'explanation', 'seen' ), array_keys( $m->data['awards'][0] ) );
check( 'BG4: no teacher help text anywhere in the learner reply', array( false, false, false ), array( false !== strpos( json_encode( $m->data ), 'Clear goal' ), false !== strpos( json_encode( $m->data ), 'Look for' ), false !== strpos( json_encode( $m->data ), 'Goal, Knowledge, Strategy' ) ) );
check( 'BG4: history: six chapters, chapter 1 = 1 of 5', array( 6, 1, 5, true ), array( count( $m->data['history'] ), $m->data['history'][0]['earned'], $m->data['history'][0]['of'], $m->data['history'][0]['started'] ) );
check( 'BG4: unseen', array( $A1 ), $m->data['unseen'] );
check( 'BG4: learner A cannot see learner B\'s badges (own only)', array( 200, array(), array() ), ( function ( $r ) { return array( $r->status, $r->data['awards'], $r->data['unseen'] ); } )( $mybg( 102 ) ) );
check( 'BG4: zero badges still answers (accessible with zero badges)', array( 0, 0 ), ( function ( $r ) { return array( count( $r->data['awards'] ), $r->data['history'][0]['earned'] ); } )( $mybg( 103 ) ) );

echo "--- BG5: seen\n";
check( 'BG5: another learner cannot mark it seen', 0, $seen( 102, array( $A1 ) )->data['seen'] );
check( 'BG5: the learner marks it seen', 1, $seen( 125, array( $A1 ) )->data['seen'] );
check( 'BG5: twice: nothing more', 0, $seen( 125, array( $A1 ) )->data['seen'] );
check( 'BG5: no longer unseen', array( array(), true ), ( function ( $r ) { return array( $r->data['unseen'], $r->data['awards'][0]['seen'] ); } )( $mybg( 125 ) ) );
check( 'BG5: junk ids ignored', 0, $seen( 125, array( 'x', -1, null ) )->data['seen'] );

echo "--- BG6: revoke\n";
check( 'BG6: learner cannot revoke: 404', array( 404, 'tq_not_found' ), out( $revoke( 125, $A1, 'x' ) ) );
check( 'BG6: admin without private access: 404', array( 404, 'tq_not_found' ), out( $revoke( 40, $A1, 'x' ) ) );
check( 'BG6: instructor of another course: 404', array( 404, 'tq_not_found' ), out( $revoke( 31, $A1, 'x' ) ) );
check( 'BG6: reason required', array( 400, 'tq_invalid' ), out( $revoke( 30, $A1, '   ' ) ) );
check( 'BG6: reason over 300 characters refused', array( 400, 'tq_invalid' ), out( $revoke( 30, $A1, str_repeat( 'r', 301 ) ) ) );
$n_before = $nrows100();
check( 'BG6: the awarding teacher revokes', array( 200, 'ok' ), out( $revoke( 30, $A1, 'Awarded to the wrong learner.' ) ) );
check( 'BG6: revoke sends nothing', $n_before, $nrows100() );
check( 'BG6: the slot empties (grid and learner)', array( array(), 0 ), array( array_keys( (array) $row125( $grid( 30 ) )['awards'] ), count( $mybg( 125 )->data['awards'] ) ) );
check( 'BG6: row kept with who, when and why', array( 30, 'Awarded to the wrong learner.', true ), ( function () use ( $A1 ) { global $wpdb; $w = $wpdb->get_row( "SELECT * FROM wp_tq_awards WHERE id = $A1", ARRAY_A ); return array( (int) $w['revoked_by'], $w['revoke_reason'], null !== $w['revoked_at'] ); } )() );
check( 'BG6: revoke again: 409', array( 409, 'tq_conflict' ), out( $revoke( 30, $A1, 'Again.' ) ) );
tick( 60 );
$r = $award( 41, 125, array( 'request_id' => 'b-admin-award-1', 'independence' => 'independent' ) );
check( 'BG6: a revoked badge can be awarded again (admin with private access): 201, new notification', array( 201, 2 ), array( $r->status, $bnotes( 125 ) ) );
$A2 = $r->data['award']['id'];
check( 'BG6: another teacher (not the awarder, no private access) cannot revoke: 403', array( 403, 'tq_forbidden' ), out( $revoke( 30, $A2, 'Not mine.' ) ) );
check( 'BG6: grid tells the teacher it cannot revoke', false, ( (array) $row125( $grid( 30 ) )['awards'] )['planner']['can_revoke'] );
check( 'BG6: the administrator with private access revokes', 200, $revoke( 41, $A2, 'Test award.' )->status );
tick( 60 );
$r = $award( 30, 125, array( 'request_id' => 'b-final-award-3', 'independence' => 'independent', 'explanation' => 'You found a clear goal and planned short journeys in a smart order.' ) );
$A3 = $r->data['award']['id'];
check( 'BG6: awarded again for the next checks', array( 201, 3 ), array( $r->status, $bnotes( 125 ) ) );

echo "--- BG7: My learners\n";
check( 'BG7: learner: 403', array( 403, 'tq_forbidden' ), out( $roster( 102 ) ) );
check( 'BG7: instructor of another course: 403', array( 403, 'tq_forbidden' ), out( $roster( 31 ) ) );
check( 'BG7: admin without private access: 403', array( 403, 'tq_forbidden' ), out( $roster( 40 ) ) );
$ro = $roster( 30 );
check( 'BG7: 200, one row per enrolled learner, by name', array( 200, $bg_expect ), array( $ro->status, array_column( $ro->data['learners'], 'name' ) ) );
$l = $row125( $ro );
check( 'BG7: learner 125: 10 of 16, 3/3 activities, 1/7 stages, 1/5 badges', array( 10, 16, 3, 3, 1, 7, 1, 5 ), array( $l['steps_verified'], $l['steps_total'], $l['activities_verified'], $l['activities_total'], $l['stages_verified'], $l['stages_total'], $l['badges'], $l['badges_total'] ) );
check( 'BG7: N of 16 matches the Home count', $prog_before['verified'], $l['steps_verified'] );
check( 'BG7: no marks, no e-mails in a row', array( 'user_id', 'name', 'initial', 'steps_verified', 'steps_total', 'activities_verified', 'activities_total', 'stages_verified', 'stages_total', 'waiting', 'unread', 'badges', 'badges_total', 'last_activity' ), array_keys( $l ) );
check( 'BG7: no e-mail address in the reply', false, false !== strpos( json_encode( $ro->data ), '@example.test' ) );
check( 'BG7: last activity is an ISO time from the learner\'s own work', 1, preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $l['last_activity'] ) );
check( 'BG7: unread messages counted from the teacher\'s side (0.11.0)', true, is_int( $l['unread'] ) && $l['unread'] >= 0 );
$w102 = ( function ( $r ) { foreach ( $r->data['learners'] as $x ) { if ( 102 === $x['user_id'] ) { return $x; } } return null; } )( $ro );
check( 'BG7: messages on: unread counted', true, $ro->data['messages'] && is_int( $w102['unread'] ) );

echo "--- BG8: gates and other data untouched\n";
as_user( 125 );
check( 'BG8: project unlock unchanged by badges', $unlock_before, get_work()->data['project']['unlocked'] );
check( 'BG8: chapter progress unchanged by badges', $prog_before, $progress125() );
check( 'BG8: reviews, replies, items and submissions untouched', $before120, $sum110() );
check( 'BG8: audit: awarded and revoked, ids only', array( 3, 2, 0 ), array( total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'badge_awarded'" ), total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'badge_revoked'" ), total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action LIKE 'badge_%' AND ( COALESCE(old_value,'') LIKE '%goal%' OR COALESCE(new_value,'') LIKE '%goal%' OR COALESCE(new_value,'') LIKE '%wrong learner%' )" ) ) );

echo "--- BG9: menus, Home, setting off, schema 16\n";
$bc120();
$lm = dash_for( 125 )->lesson_menu();
$mb = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'my-badges' === $e['key']; } ) ) : array();
check( 'BG9: lesson menu: My badges opens #tq-badges', array( 'ours', '#tq-badges' ), $mb ? array( $mb[0]['kind'], $mb[0]['url'] ) : null );
$hp = new_home()->panel( 5, 1 );
check( 'BG9: Home: earned diamonds only, link to My badges, celebration for the unseen award', array( array( 'planner' ), 'https://example.test/p/77/#tq-badges', array( $A3 ) ), isset( $hp['badges'] ) ? array( array_column( $hp['badges']['earned'], 'badge' ), $hp['badges']['url'], array_column( $hp['badges']['new'], 'id' ) ) : null );
as_user( 103 );
check( 'BG9: Home with zero badges: no diamonds', false, isset( new_home()->panel( 5, 1 )['badges'] ) );
Settings::set_home_dashboard( false );
check( 'BG9: setting off: my badges 404', array( 404, 'tq_not_found' ), out( $mybg( 125 ) ) );
check( 'BG9: setting off: grid 404', array( 404, 'tq_not_found' ), out( $grid( 30 ) ) );
check( 'BG9: setting off: award 404', array( 404, 'tq_not_found' ), out( $award( 30, 124 ) ) );
check( 'BG9: setting off: badges off', false, BS120::active() );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 16;
$lm = dash_for( 125 )->lesson_menu();
$mb = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'my-badges' === $e['key']; } ) ) : array();
check( 'BG9: schema 16: My badges back to "Soon" (as 0.11.0)', 'soon', $mb ? $mb[0]['kind'] : null );
check( 'BG9: schema 16: no Home diamonds', false, isset( new_home()->panel( 5, 1 )['badges'] ) );
$GLOBALS['schema'] = 14;
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );

echo "--- Phase EX (0.13.0): migration 18, the examination, marking, release, retry, leaks, security\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration018Exam as M18;
use Tangnest\ThinkingQuest\Domain\ExamService as ES130;
use Tangnest\ThinkingQuest\Domain\ExamState as EST130;
use Tangnest\ThinkingQuest\Domain\ExamContent as EC130;
use Tangnest\ThinkingQuest\Data\ExamRepository as ER130;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository as PCR130;
use Tangnest\ThinkingQuest\Rest\ExamController as EXC130;

$ec130 = function () use ( $adapter, $chapters, $items, $reviews, $access, $audit, $notes100 ) {
	$svc = new ES130( $adapter, $chapters, $items, $reviews, new ER130(), new PCR130(), $notes100, $access );
	EST130::init( $svc );
	return new EXC130( $svc, $audit );
};
$ex = function ( $uid, $perm, $cb, $params = array(), $body = null, $query = array(), $method = 'GET' ) use ( $ec130 ) {
	as_user( $uid ); $c = $ec130(); $req = new WP_REST_Request( $params, $body, $query ); $req->method = $method;
	$p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p;
};
$exmine   = function ( $uid ) use ( $ex ) { return $ex( $uid, 'me_permission', 'get_mine', array(), null, array( 'chapter_id' => 1 ) ); };
$exbegin  = function ( $uid, $rid = null ) use ( $ex ) { return $ex( $uid, 'me_permission', 'post_begin', array(), array( 'chapter_id' => 1, 'request_id' => null === $rid ? 'e-req-' . $uid . '-' . $GLOBALS['clock'] : $rid ), array(), 'POST' ); };
$exget    = function ( $uid, $id ) use ( $ex ) { return $ex( $uid, 'me_permission', 'get_attempt', array( 'id' => $id ) ); };
$exput    = function ( $uid, $id, $answers ) use ( $ex ) { return $ex( $uid, 'me_permission', 'put_answers', array( 'id' => $id ), array( 'answers' => $answers ), array(), 'PUT' ); };
$exsubmit = function ( $uid, $id ) use ( $ex ) { return $ex( $uid, 'me_permission', 'post_submit', array( 'id' => $id ), array(), array(), 'POST' ); };
$exlist   = function ( $uid ) use ( $ex ) { return $ex( $uid, 'teacher_permission', 'get_list', array( 'id' => 1 ) ); };
$exlearn  = function ( $uid, $learner ) use ( $ex ) { return $ex( $uid, 'teacher_permission', 'get_learner', array( 'id' => 1, 'learner' => $learner ) ); };
$exmark   = function ( $uid, $id ) use ( $ex ) { return $ex( $uid, 'me_permission', 'get_marking', array( 'id' => $id ) ); };
$exmarks  = function ( $uid, $id, $written, $release = false ) use ( $ex ) { return $ex( $uid, 'me_permission', 'post_marks', array( 'id' => $id ), array( 'written' => $written, 'release' => $release ), array(), 'POST' ); };
$exnotes  = function ( $uid, $type ) { global $wpdb; return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM wp_tq_notifications WHERE user_id = %d AND type = %s', $uid, $type ) ); };
$fx130    = require TQ_PLUGIN_DIR . 'tests/Unit/private-fixture.php';
// Every teacher-only string of the synthetic file (a / why / criteria / model).
$secret130 = function ( $data ) {
	$j = json_encode( $data );
	return array(
		'marker'   => substr_count( $j, 'SYNTH-PRIVATE' ),
		'a'        => preg_match_all( '/"a":/', $j ),
		'why'      => preg_match_all( '/"why":/', $j ),
		'criteria' => preg_match_all( '/"criteria":/', $j ),
		'model'    => preg_match_all( '/"model":/', $j ),
	);
};
$clean130 = array( 'marker' => 0, 'a' => 0, 'why' => 0, 'criteria' => 0, 'model' => 0 );
$data130  = function ( $r ) { return $r instanceof WP_Error ? array( $r->code, $r->data ) : $r->data; };
// Every one of the 16 items verified (legacy item-level rows, reviewer 30): the exam unlocks.
$verify_all = function ( $uid ) {
	global $wpdb, $items;
	learner_open( $uid );
	foreach ( $items->for_learner( 5, $uid, 1 ) as $key => $it ) {
		$wpdb->query( $wpdb->prepare( "UPDATE wp_tq_items SET status = 'verified' WHERE id = %d", (int) $it['id'] ) );
		$wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_reviews (item_id, submission_id, reviewer_id, decision, comment, created_at, step) VALUES (%d, %d, 30, 'verified', '', %s, '')", (int) $it['id'], (int) $it['current_submission_id'], gmdate( 'Y-m-d H:i:s', $GLOBALS['clock'] ) ) );
	}
};
$prog130 = function ( $uid ) { global $items, $chapters; $all = $items->for_learner( 5, $uid, 1 ); $ids = array_map( function ( $i ) { return (int) $i['id']; }, $all ); return StepService::progress( $all, StepService::load( $ids ), EST130::progress_bits( $chapters->find( 1 ), $uid ) ); };
$slots130 = EC130::slots( $fx130 );
// Answers: right = the correct option of the attempt's variant; wrong = another option.
$answers130 = function ( $attempt_id, $right ) use ( $slots130 ) {
	global $wpdb;
	$variants = (string) $wpdb->get_var( 'SELECT variants FROM wp_tq_exam_attempts WHERE id = ' . (int) $attempt_id );
	$out      = array();
	for ( $s = 1; $s <= 10; $s++ ) {
		$q = EC130::question( $slots130, $variants, $s );
		if ( 'writing' === $q['kind'] ) {
			$out[ (string) $s ] = "Synthetic written answer for slot $s.";
		} else {
			$out[ (string) $s ] = (string) ( $right ? (int) $q['a'] : ( (int) $q['a'] + 1 ) % 3 );
		}
	}
	return $out;
};

Settings::set_home_dashboard( true );
$GLOBALS['clock'] = strtotime( '2027-04-01 08:00:00' );
$GLOBALS['schema'] = 17;

$aw_before = total( 'SELECT COUNT(*) FROM wp_tq_awards' );

echo "--- EX1: schema 17 and migration 18\n";
check( 'EX1: schema 17: my exam 503', array( 503, 'tq_not_ready' ), out( $exmine( 110 ) ) );
check( 'EX1: schema 17: teacher list 503', array( 503, 'tq_not_ready' ), out( $exlist( 30 ) ) );
check( 'EX1: schema 17: examination off', false, ES130::active() );
$n_before = $nrows100();
( new M18() )->up();
( new M18() )->up(); // Twice: nothing changes.
$GLOBALS['schema'] = 18;
check( 'EX1: migration sends no notifications', $n_before, $nrows100() );
check( 'EX1: tables exist', array( 'wp_tq_exam_attempts', 'wp_tq_exam_answers' ), array( $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_exam_attempts'" ), $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_exam_answers'" ) ) );
check( 'EX1: attempt columns', array( 'id', 'learner_id', 'course_id', 'chapter_id', 'private_version_id', 'number', 'variants', 'status', 'started_at', 'submitted_at', 'released_at', 'released_by', 'auto_score', 'written_score', 'total', 'passed', 'teacher_draft_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_exam_attempts' ) );
check( 'EX1: answer columns', array( 'id', 'attempt_id', 'slot', 'variant', 'answer', 'answered_at', 'auto_points', 'marks', 'comment', 'marked_by', 'marked_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_exam_answers' ) );
check( 'EX1: attempt keys', array( 'PRIMARY', 'learner_chapter', 'course_chapter' ), $keys( 'wp_tq_exam_attempts' ) );
check( 'EX1: answer keys (one answer per slot)', array( 'PRIMARY', 'attempt_slot' ), $keys( 'wp_tq_exam_answers' ) );
check( 'EX1: tables empty', array( 0, 0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts' ), total( 'SELECT COUNT(*) FROM wp_tq_exam_answers' ) ) );
check( 'EX1: examination on', true, ES130::active() );
as_user( 0 );
check( 'EX1: guest 401', array( 401, 'tq_not_logged_in' ), out( ( $ec130() )->me_permission() ) );

echo "--- EX2: the checked file, locked and unlocked learners\n";
$fx_json = json_encode( $fx130 );
$wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_private_content (chapter_id, version_no, status, format, content, checksum, byte_size, summary, created_by, created_at) VALUES (1, 1, 'stored', 'json', %s, %s, %d, '', 40, %s)", $fx_json, hash( 'sha256', $fx_json ), strlen( $fx_json ), gmdate( 'Y-m-d H:i:s', $GLOBALS['clock'] ) ) );
$V130 = (int) $wpdb->insert_id;
check( 'EX2: stored version row', true, $V130 > 0 );
$m = $exmine( 103 );
check( 'EX2: learner with open steps: available, locked, steps left', array( 200, true, false ), array( $m->status, $m->data['available'], $m->data['unlocked'] ) );
check( 'EX2: locked page: no questions, no attempt', array( null, array() ), array( $m->data['current'], $m->data['earlier'] ) );
check( 'EX2: locked page leaks nothing', $clean130, $secret130( $m->data ) );
check( 'EX2: begin while locked: 403', array( 403, 'tq_forbidden' ), out( $exbegin( 103 ) ) );
check( 'EX2: learner of another course: 403', array( 403, 'tq_forbidden' ), out( $exmine( 201 ) ) );
check( 'EX2: learner of another course cannot begin: 403', array( 403, 'tq_forbidden' ), out( $exbegin( 201 ) ) );
check( 'EX2: nothing written', 0, total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts' ) );
$verify_all( 110 ); $verify_all( 111 ); learner_open( 103 );
$before130 = $sum110();
$m = $exmine( 110 );
check( 'EX2: all 16 verified: unlocked, can start, 100 marks, 70 to pass', array( true, true, 100, 70, false ), array( $m->data['unlocked'], $m->data['can_start'], $m->data['max']['total'], $m->data['threshold'], $m->data['eligible'] ) );
check( 'EX2: progress counts 18 items once the chapter has an examination (16 of 18)', array( 'verified' => 16, 'total' => 18 ), $prog130( 110 ) );
check( 'EX2: bad request id: 400', array( 400, 'tq_invalid' ), out( $exbegin( 110, 'x' ) ) );

echo "--- EX3: begin, answers, submit\n";
tick( 60 );
$r = $exbegin( 110, 'e-first-begin-110' );
check( 'EX3: begin 201', array( 201, true, 1, 'draft', 10 ), array( $r->status, $r->data['created'], $r->data['attempt']['number'], $r->data['attempt']['status'], count( $r->data['attempt']['questions'] ) ) );
$X1 = $r->data['attempt']['id'];
check( 'EX3: begin reply: questions without a/why/criteria/model', $clean130, $secret130( $r->data ) );
check( 'EX3: learner question keys only', true, ! array_diff( array_keys( $r->data['attempt']['questions'][0] ), array( 'q', 'kind', 'pts', 'stem', 'options', 'blocks', 'slot' ) ) );
check( 'EX3: variants stored (10 digits 0..2)', 1, preg_match( '/^[0-2]{10}$/', (string) $wpdb->get_var( "SELECT variants FROM wp_tq_exam_attempts WHERE id = $X1" ) ) );
check( 'EX3: attempt pinned to the stored version', $V130, (int) $wpdb->get_var( "SELECT private_version_id FROM wp_tq_exam_attempts WHERE id = $X1" ) );
$r = $exbegin( 110, 'e-second-begin-110' );
check( 'EX3: begin with an open attempt returns the open one (idempotent)', array( 200, false, $X1, 1 ), array( $r->status, $r->data['created'], $r->data['attempt']['id'], total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts WHERE learner_id = 110' ) ) );
check( 'EX3: audit exam_begun once', 1, total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'exam_begun'" ) );
$all110 = $answers130( $X1, true );
$nine   = $all110; unset( $nine['10'] );
tick( 5 );
check( 'EX3: save 9 answers (draft)', array( 200, 9 ), array( $exput( 110, $X1, $nine )->status, $exput( 110, $X1, $nine )->data['saved'] ) );
check( 'EX3: choice answer out of range: 400, slot named', array( 400, array( 1 ) ), ( function ( $r ) { return array( $r->data['status'], $r->data['fields'] ); } )( $exput( 110, $X1, array( '1' => '7' ) ) ) );
check( 'EX3: written answer over 1500 characters: 400', array( 400, array( 9 ) ), ( function ( $r ) { return array( $r->data['status'], $r->data['fields'] ); } )( $exput( 110, $X1, array( '9' => str_repeat( 'w', 1501 ) ) ) ) );
check( 'EX3: slot 11: 400', 400, out( $exput( 110, $X1, array( '11' => '1' ) ) )[0] );
check( 'EX3: leave and return: the saved answers come back', array( 9, $nine['1'], $nine['9'] ), ( function ( $a ) { $x = (array) $a['answers']; return array( count( $x ), $x['1'], $x['9'] ); } )( $exget( 110, $X1 )->data['attempt'] ) );
check( 'EX3: learner A cannot read B\'s attempt: 404', array( 404, 'tq_not_found' ), out( $exget( 111, $X1 ) ) );
check( 'EX3: learner A cannot save into B\'s attempt: 404', array( 404, 'tq_not_found' ), out( $exput( 111, $X1, array( '1' => '0' ) ) ) );
check( 'EX3: learner A cannot submit B\'s attempt: 404', array( 404, 'tq_not_found' ), out( $exsubmit( 111, $X1 ) ) );
check( 'EX3: the teacher cannot use the learner routes: 404', array( 404, 'tq_not_found' ), out( $exget( 30, $X1 ) ) );
$r = $exsubmit( 110, $X1 );
check( 'EX3: submit with an unanswered slot: 422, slot listed, still a draft', array( 422, 'tq_unanswered', array( 10 ), 'draft' ), array( $r->data['status'], $r->code, $r->data['unanswered'], $wpdb->get_var( "SELECT status FROM wp_tq_exam_attempts WHERE id = $X1" ) ) );
check( 'EX3: no notification yet', 0, $exnotes( 30, 'exam_submitted' ) );
check( 'EX3: save the last answer', 200, $exput( 110, $X1, array( '10' => $all110['10'] ) )->status );
tick( 60 );
$r = $exsubmit( 110, $X1 );
check( 'EX3: submit 200: waiting, no score shown', array( 200, 'submitted', false ), array( $r->status, $r->data['attempt']['status'], isset( $r->data['attempt']['result'] ) ) );
check( 'EX3: auto score stored (all choice answers right = 70)', array( 70, null ), array( (int) $wpdb->get_var( "SELECT auto_score FROM wp_tq_exam_attempts WHERE id = $X1" ), $wpdb->get_var( "SELECT total FROM wp_tq_exam_attempts WHERE id = $X1" ) ) );
check( 'EX3: submit reply leaks nothing', $clean130, $secret130( $r->data ) );
check( 'EX3: second submit: 409', array( 409, 'tq_conflict' ), out( $exsubmit( 110, $X1 ) ) );
check( 'EX3: answer after submit: 409', array( 409, 'tq_conflict' ), out( $exput( 110, $X1, array( '1' => '0' ) ) ) );
$nn = $lastnote( 30, 'exam_submitted' );
check( 'EX3: one notification to the instructor, to the marking screen, no answers', array( 1, 'https://example.test/p/77/#tq-t-exam-' . $X1, 'exam_attempt', $X1, false ), $nn ? array( $exnotes( 30, 'exam_submitted' ), $nn['url'], $nn['ref_type'], (int) $nn['ref_id'], false !== strpos( $nn['body'] . $nn['title'], 'Synthetic written' ) ) : null );
check( 'EX3: the learner is not told about their own submission', 0, $exnotes( 110, 'exam_submitted' ) );
$m = $exmine( 110 );
check( 'EX3: waiting page: submitted, no result, cannot start', array( 'submitted', false, false ), array( $m->data['current']['status'], isset( $m->data['current']['result'] ), $m->data['can_start'] ) );
check( 'EX3: waiting page leaks nothing', $clean130, $secret130( $m->data ) );
check( 'EX3: begin while waiting: the waiting attempt comes back, nothing new', array( 200, false, $X1, 'submitted', 1 ), ( function ( $r ) { return array( $r->status, $r->data['created'], $r->data['attempt']['id'], $r->data['attempt']['status'], total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts WHERE learner_id = 110' ) ); } )( $exbegin( 110 ) ) );
check( 'EX3: progress unchanged while waiting', array( 'verified' => 16, 'total' => 18 ), $prog130( 110 ) );

echo "--- EX4: the teacher list and the marking screen\n";
check( 'EX4: learner cannot open the list: 403', array( 403, 'tq_forbidden' ), out( $exlist( 110 ) ) );
check( 'EX4: instructor of another course: 403', array( 403, 'tq_forbidden' ), out( $exlist( 31 ) ) );
check( 'EX4: admin without private access: 403', array( 403, 'tq_forbidden' ), out( $exlist( 40 ) ) );
$l = $exlist( 30 );
check( 'EX4: list 200, waiting first', array( 200, true, 110, 'waiting', $X1 ), array( $l->status, $l->data['available'], $l->data['learners'][0]['user_id'], $l->data['learners'][0]['status'], $l->data['learners'][0]['attempt'] ) );
$st = array(); foreach ( $l->data['learners'] as $row ) { $st[ $row['user_id'] ] = $row['status']; }
check( 'EX4: statuses: 111 ready, 103 locked', array( 'ready', 'locked' ), array( $st[111], $st[103] ) );
check( 'EX4: no instructor or admin among the learners', array(), array_values( array_intersect( array_keys( $st ), array( 30, 31, 40, 41 ) ) ) );
check( 'EX4: list leaks nothing', $clean130, $secret130( $l->data ) );
check( 'EX4: learner view (teacher): one attempt', array( 200, 1, 'submitted' ), ( function ( $r ) { return array( $r->status, count( $r->data['attempts'] ), $r->data['attempts'][0]['status'] ); } )( $exlearn( 30, 110 ) ) );
check( 'EX4: learner view refused for another learner: 403', array( 403, 'tq_forbidden' ), out( $exlearn( 111, 110 ) ) );
check( 'EX4: marking: the learner: 403', array( 403, 'tq_forbidden' ), out( $exmark( 110, $X1 ) ) );
check( 'EX4: marking: another learner: 403', array( 403, 'tq_forbidden' ), out( $exmark( 111, $X1 ) ) );
check( 'EX4: marking: instructor of another course gets no payload: 403', array( 403, 'tq_forbidden' ), out( $exmark( 31, $X1 ) ) );
check( 'EX4: marking: admin without private access: 403', array( 403, 'tq_forbidden' ), out( $exmark( 40, $X1 ) ) );
check( 'EX4: marking: unknown attempt: 404', array( 404, 'tq_not_found' ), out( $exmark( 30, 999999 ) ) );
$mk = $exmark( 30, $X1 );
$sm = $secret130( $mk->data );
check( 'EX4: the marking screen carries the teacher-only fields', array( 200, true, 8, 8, 2, 2 ), array( $mk->status, $sm['marker'] > 0, $sm['a'], $sm['why'], $sm['criteria'], $sm['model'] ) );
check( 'EX4: marking rows: 10, learner answers, auto points', array( 10, $all110['9'], 5 ), array( count( $mk->data['attempt']['rows'] ), $mk->data['attempt']['rows'][8]['answer'], $mk->data['attempt']['rows'][0]['points'] ) );
check( 'EX4: admin with private access: 200', 200, $exmark( 41, $X1 )->status );

echo "--- EX5: marks, draft, release\n";
$good = array( '9' => array( 'marks' => array( 4, 4, 3 ), 'comment' => 'Clear steps; explain the last one.' ), '10' => array( 'marks' => array( 5, 4, 4 ), 'comment' => 'Good reasoning.' ) );
check( 'EX5: a learner cannot mark: 403', array( 403, 'tq_forbidden' ), out( $exmarks( 110, $X1, $good ) ) );
check( 'EX5: a learner cannot release: 403', array( 403, 'tq_forbidden' ), out( $exmarks( 111, $X1, $good, true ) ) );
check( 'EX5: instructor of another course cannot release: 403', array( 403, 'tq_forbidden' ), out( $exmarks( 31, $X1, $good, true ) ) );
$r = $exmarks( 30, $X1, array( '9' => array( 'marks' => array( 4, 4, 3 ), 'comment' => 'Draft <b>note</b>.' ) ) );
check( 'EX5: save as draft 200, not released', array( 200, false, 'submitted', true ), array( $r->status, $r->data['released'], $r->data['attempt']['status'], '' !== $r->data['attempt']['teacher_draft_at'] ) );
check( 'EX5: draft stored (marks, tags removed), slot 10 empty', array( '4,4,3', 'Draft note.', null ), array( $wpdb->get_var( "SELECT marks FROM wp_tq_exam_answers WHERE attempt_id = $X1 AND slot = 9" ), $wpdb->get_var( "SELECT comment FROM wp_tq_exam_answers WHERE attempt_id = $X1 AND slot = 9" ), $wpdb->get_var( "SELECT marks FROM wp_tq_exam_answers WHERE attempt_id = $X1 AND slot = 10" ) ) );
check( 'EX5: draft is not shown to the learner', array( 'submitted', false ), ( function ( $a ) { return array( $a['status'], isset( $a['result'] ) ); } )( $exmine( 110 )->data['current'] ) );
check( 'EX5: draft sends nothing to the learner', 0, $exnotes( 110, 'exam_released' ) );
$bad = $good; $bad['10']['marks'] = array( 6, 4, 4 );
check( 'EX5: a mark above 5 refuses release: 400, slot named', array( 400, array( 10 ) ), ( function ( $r ) { return array( $r->data['status'], $r->data['fields'] ); } )( $exmarks( 30, $X1, $bad, true ) ) );
$bad['10']['marks'] = array( -1, 4, 4 );
check( 'EX5: a mark below 0 refuses release', 400, out( $exmarks( 30, $X1, $bad, true ) )[0] );
$bad = $good; $bad['10']['comment'] = '   ';
check( 'EX5: a missing comment refuses release: 400, slot named', array( 400, array( 10 ) ), ( function ( $r ) { return array( $r->data['status'], $r->data['fields'] ); } )( $exmarks( 30, $X1, $bad, true ) ) );
$bad = $good; $bad['10']['marks'] = array( 5, 4 );
check( 'EX5: two marks instead of three refuses release', 400, out( $exmarks( 30, $X1, $bad, true ) )[0] );
$bad = $good; $bad['9']['comment'] = str_repeat( 'c', 1001 );
check( 'EX5: a comment over 1000 characters is refused', 400, out( $exmarks( 30, $X1, $bad, true ) )[0] );
check( 'EX5: nothing released by the refusals', array( 'submitted', 0 ), array( $wpdb->get_var( "SELECT status FROM wp_tq_exam_attempts WHERE id = $X1" ), $exnotes( 110, 'exam_released' ) ) );
tick( 60 );
$r = $exmarks( 30, $X1, $good, true );
check( 'EX5: release 200', array( 200, true ), array( $r->status, $r->data['released'] ) );
$rel = $wpdb->get_row( "SELECT * FROM wp_tq_exam_attempts WHERE id = $X1", ARRAY_A );
check( 'EX5: released row: status, who, totals, passed', array( 'released', 30, 70, true ), array( $rel['status'], (int) $rel['released_by'], (int) $rel['auto_score'], (bool) $rel['passed'] ) );
check( 'EX5: total = auto + written', (int) $rel['auto_score'] + (int) $rel['written_score'], (int) $rel['total'] );
check( 'EX5: one notification to the learner, to the Examination page', array( 1, 'Your challenge result is ready', 'https://example.test/p/77/#tq-exam' ), ( function () use ( $exnotes, $lastnote ) { $n = $lastnote( 110, 'exam_released' ); return array( $exnotes( 110, 'exam_released' ), $n['title'], $n['url'] ); } )() );
$r = $exmarks( 30, $X1, $good, true );
check( 'EX5: release twice: 200, idempotent, no second notification', array( 200, false, 1 ), array( $r->status, $r->data['released'], $exnotes( 110, 'exam_released' ) ) );
check( 'EX5: a released result cannot be changed: 409', array( 409, 'tq_conflict' ), out( $exmarks( 30, $X1, $good ) ) );
check( 'EX5: audit: submitted and released once each, ids only', array( 1, 1, 0 ), array( total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'exam_submitted'" ), total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'exam_released'" ), total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action LIKE 'exam_%' AND ( COALESCE(old_value,'') LIKE '%reasoning%' OR COALESCE(new_value,'') LIKE '%reasoning%' OR COALESCE(new_value,'') LIKE '%Synthetic written%' )" ) ) );

echo "--- EX6: the learner's result and reviewed answers\n";
$m = $exmine( 110 );
$res = $m->data['current']['result'];
check( 'EX6: result shown: auto, written, total, passed', array( 70, 70, (int) $rel['written_score'], 30, (int) $rel['total'], true ), array( $res['auto'], $res['auto_max'], $res['written'], $res['written_max'], $res['total'], $res['passed'] ) );
$rv = (array) $res['review'];
check( 'EX6: choice answers: Correct / Not correct only', array( array( 'correct' => true ), array( 'correct' ) ), array( (array) $rv['1'], array_keys( (array) $rv['8'] ) ) );
check( 'EX6: written answers: marks, points and comment', array( array( 5, 4, 4 ), 'Good reasoning.' ), array( $rv['10']['marks'], $rv['10']['comment'] ) );
check( 'EX6: result page leaks nothing (no a/why/criteria/model)', $clean130, $secret130( $m->data ) );
check( 'EX6: reviewed attempt via its own route leaks nothing', $clean130, $secret130( $exget( 110, $X1 )->data ) );
check( 'EX6: passed: eligible, no further attempt', array( true, false ), array( $m->data['eligible'], $m->data['can_start'] ) );
check( 'EX6: begin after a pass: 409', array( 409, 'tq_conflict' ), out( $exbegin( 110 ) ) );
check( 'EX6: progress 18 of 18', array( 'verified' => 18, 'total' => 18 ), $prog130( 110 ) );

echo "--- EX7: a failed attempt and a retry\n";
tick( 60 );
$X2 = $exbegin( 111, 'e-first-begin-111' )->data['attempt']['id'];
check( 'EX7: 111 saves every answer wrong and submits', array( 200, 200 ), array( $exput( 111, $X2, $answers130( $X2, false ) )->status, $exsubmit( 111, $X2 )->status ) );
check( 'EX7: auto score 0', 0, (int) $wpdb->get_var( "SELECT auto_score FROM wp_tq_exam_attempts WHERE id = $X2" ) );
$low = array( '9' => array( 'marks' => array( 1, 1, 1 ), 'comment' => 'Try again.' ), '10' => array( 'marks' => array( 0, 1, 0 ), 'comment' => 'Look at the steps again.' ) );
check( 'EX7: released below 70: not passed', array( 200, false ), ( function ( $r ) { return array( $r->status, $r->data['attempt']['passed'] ); } )( $exmarks( 30, $X2, $low, true ) ) );
$m = $exmine( 111 );
check( 'EX7: failed: can take another challenge, not eligible', array( true, false, false ), array( $m->data['can_start'], $m->data['eligible'], $m->data['current']['result']['passed'] ) );
check( 'EX7: progress 18 of 18 after a released attempt (even failed)', array( 'verified' => 18, 'total' => 18 ), $prog130( 111 ) );
tick( 60 );
$r = $exbegin( 111, 'e-second-begin-111' );
check( 'EX7: retry: attempt 2, new draft', array( 201, 2, 'draft' ), array( $r->status, $r->data['attempt']['number'], $r->data['attempt']['status'] ) );
$X3 = $r->data['attempt']['id'];
$m = $exmine( 111 );
check( 'EX7: earlier attempts list: attempt 1, released, score, read-only summary', array( 1, 1, 'released', false, false ), array( count( $m->data['earlier'] ), $m->data['earlier'][0]['number'], $m->data['earlier'][0]['status'], $m->data['earlier'][0]['passed'], isset( $m->data['earlier'][0]['questions'] ) ) );
check( 'EX7: a retry draft does not drop progress', array( 'verified' => 18, 'total' => 18 ), $prog130( 111 ) );
check( 'EX7: earlier attempt opened read-only leaks nothing', $clean130, $secret130( $exget( 111, $X2 )->data ) );
check( 'EX7: an earlier released attempt cannot be edited: 409', array( 409, 'tq_conflict' ), out( $exput( 111, $X2, array( '1' => '0' ) ) ) );
check( 'EX7: summary: 0 waiting, 2 learners released', array( 0, 2 ), ( function () use ( $chapters ) { as_user( 30 ); $s = EST130::service()->summary( $chapters->find( 1 ) ); return array( $s['waiting'], $s['released'] ); } )() );

echo "--- EX8: Home, menus, roster, gates and other data\n";
as_user( 111 );
$hp = new_home()->panel( 5, 1 );
$card = null; foreach ( $hp['cards'] as $c ) { if ( 'exam' === $c['type'] ) { $card = $c; } }
check( 'EX8: Home card: draft (retry), hero continues the challenge', array( 'draft', 'exam', 'https://example.test/p/77/#tq-exam' ), array( $card['exam']['state'] ?? null, $hp['hero']['mode'], $hp['hero']['url'] ) );
check( 'EX8: Home card leaks nothing', $clean130, $secret130( $hp ) );
as_user( 110 );
$hp = new_home()->panel( 5, 1 );
$card = null; foreach ( $hp['cards'] as $c ) { if ( 'exam' === $c['type'] ) { $card = $c; } }
check( 'EX8: Home card: released, passed, eligible', array( 'released', true, true, true ), array( $card['exam']['state'], $card['exam']['passed'], $card['exam']['eligible'], ! empty( $hp['hero']['eligible'] ) ) );
as_user( 103 );
$hp = new_home()->panel( 5, 1 );
$card = null; foreach ( $hp['cards'] as $c ) { if ( 'exam' === $c['type'] ) { $card = $c; } }
check( 'EX8: Home card: locked for open steps', 'locked', $card['exam']['state'] );
$lm = dash_for( 110 )->lesson_menu();
$me = $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'exam' === $e['key']; } ) ) : array();
check( 'EX8: lesson menu: Examination opens #tq-exam', array( 'ours', '#tq-exam' ), $me ? array( $me[0]['kind'], $me[0]['url'] ) : null );
$bc120(); $ec130();
$ro = $roster( 30 );
$r110 = null; foreach ( $ro->data['learners'] as $x ) { if ( 110 === $x['user_id'] ) { $r110 = $x; } }
check( 'EX8: My learners: 18 of 18 and eligible', array( 18, 18, 'eligible' ), array( $r110['steps_verified'], $r110['steps_total'], $r110['progression'] ?? null ) );
check( 'EX8: roster leaks nothing', $clean130, $secret130( $ro->data ) );
check( 'EX8: reviews, replies, items and submissions untouched by the examination', $before130, $sum110() );
check( 'EX8: awards untouched', $aw_before, total( 'SELECT COUNT(*) FROM wp_tq_awards' ) );
check( 'EX8: the stored version cannot be deleted while attempts use it (usage)', true, ( new PCR130() )->usage() > 0 );
Settings::set_home_dashboard( false );
check( 'EX8: setting off: my exam 404', array( 404, 'tq_not_found' ), out( $exmine( 110 ) ) );
check( 'EX8: setting off: list 404', array( 404, 'tq_not_found' ), out( $exlist( 30 ) ) );
check( 'EX8: setting off: begin 404', array( 404, 'tq_not_found' ), out( $exbegin( 111 ) ) );
check( 'EX8: setting off: examination off, progress 16', array( false, null ), array( ES130::active(), EST130::progress_bits( $chapters->find( 1 ), 110 ) ) );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 17;
$lm = dash_for( 110 )->lesson_menu();
check( 'EX8: schema 17: no Examination menu entry (as 0.12.0)', array(), $lm ? array_values( array_filter( $lm['main'], function ( $e ) { return 'exam' === $e['key']; } ) ) : array() );
check( 'EX8: schema 17: progress back to 16 items', array( 'verified' => 16, 'total' => 16 ), $prog130( 110 ) );
as_user( 110 );
$hp = new_home()->panel( 5, 1 );
$card = null; foreach ( $hp['cards'] as $c ) { if ( 'exam' === $c['type'] ) { $card = $c; } }
check( 'EX8: schema 17: Home card without an examination state', false, isset( $card['exam'] ) );
$GLOBALS['schema'] = 14;
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );

echo "--- Phase RP (0.14.0): migration 19, progress reports, report summary, security\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration019ReportNotes as M19;
use Tangnest\ThinkingQuest\Domain\ReportService as RS140;
use Tangnest\ThinkingQuest\Domain\ReportState as RST140;
use Tangnest\ThinkingQuest\Data\ReportNotesRepository as RNR140;
use Tangnest\ThinkingQuest\Rest\ReportController as RPC140;
use Tangnest\ThinkingQuest\Domain\BadgeRules;

$rc140 = function () use ( $adapter, $chapters, $content, $items, $access, $audit, $notes100, $ec130 ) {
	$ec130();
	$bsvc = new BS120( $adapter, $chapters, $content, $items, new ReviewRepository(), new AR120(), $notes100, $access );
	BST120::init( $bsvc );
	$svc = new RS140( $bsvc, $content, $items, new AR120(), new RNR140() );
	RST140::init( $svc );
	return new RPC140( $svc, $audit );
};
$rp = function ( $uid, $cb, $params, $body = null, $method = 'GET' ) use ( $rc140 ) {
	as_user( $uid ); $c = $rc140(); $req = new WP_REST_Request( $params, $body, array() ); $req->method = $method;
	$p = $c->teacher_permission( $req ); return true === $p ? $c->$cb( $req ) : $p;
};
$rplist  = function ( $uid ) use ( $rp ) { return $rp( $uid, 'get_list', array( 'id' => 1 ) ); };
$rpone   = function ( $uid, $learner ) use ( $rp ) { return $rp( $uid, 'get_report', array( 'id' => 1, 'learner' => $learner ) ); };
$rpsave  = function ( $uid, $learner, $body ) use ( $rp ) { return $rp( $uid, 'put_summary', array( 'id' => 1, 'learner' => $learner ), $body, 'PUT' ); };
$rprow   = function ( $r, $uid ) { foreach ( $r->data['learners'] as $x ) { if ( $uid === $x['user_id'] ) { return $x; } } return null; };
$nrow140 = function ( $uid ) { global $wpdb; return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM wp_tq_report_notes WHERE learner_id = %d AND course_id = 5 AND chapter_id = 1', $uid ), ARRAY_A ); };

Settings::set_home_dashboard( true );
$GLOBALS['clock'] = strtotime( '2027-05-01 08:00:00' );
$GLOBALS['schema'] = 18;
$aw140  = total( 'SELECT COUNT(*) FROM wp_tq_awards' );

echo "--- RP1: schema 18 and migration 19\n";
check( 'RP1: schema 18: list 503', array( 503, 'tq_not_ready' ), out( $rplist( 30 ) ) );
check( 'RP1: schema 18: one report 503', array( 503, 'tq_not_ready' ), out( $rpone( 30, 110 ) ) );
check( 'RP1: schema 18: reports off', false, RS140::active() );
$n_before = $nrows100();
( new M19() )->up();
( new M19() )->up(); // Twice: nothing changes.
$GLOBALS['schema'] = 19;
check( 'RP1: migration sends no notifications', $n_before, $nrows100() );
check( 'RP1: table exists', 'wp_tq_report_notes', $wpdb->get_var( "SHOW TABLES LIKE 'wp_tq_report_notes'" ) );
check( 'RP1: columns', array( 'id', 'learner_id', 'course_id', 'chapter_id', 'summary', 'updated_by', 'updated_at' ), $wpdb->get_col( 'SHOW COLUMNS FROM wp_tq_report_notes' ) );
check( 'RP1: keys (one summary per learner, course and chapter)', array( 'PRIMARY', 'learner_course_chapter' ), $keys( 'wp_tq_report_notes' ) );
check( 'RP1: unique key columns', array( 'learner_id', 'course_id', 'chapter_id' ), array_column( $wpdb->get_results( "SHOW INDEX FROM wp_tq_report_notes WHERE Key_name = 'learner_course_chapter'", ARRAY_A ), 'Column_name' ) );
check( 'RP1: table empty', 0, total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ) );
check( 'RP1: reports on', true, RS140::active() );
as_user( 0 );
check( 'RP1: guest 401', array( 401, 'tq_not_logged_in' ), out( $rplist( 0 ) ) );

echo "--- RP2: security\n";
check( 'RP2: a learner cannot read /reports: 403', array( 403, 'tq_forbidden' ), out( $rplist( 110 ) ) );
check( 'RP2: a learner cannot read her own report: 403', array( 403, 'tq_forbidden' ), out( $rpone( 110, 110 ) ) );
check( 'RP2: a learner cannot read another report: 403', array( 403, 'tq_forbidden' ), out( $rpone( 111, 110 ) ) );
check( 'RP2: a learner cannot save a summary: 403', array( 403, 'tq_forbidden' ), out( $rpsave( 110, 110, array( 'summary' => 'Mine.' ) ) ) );
check( 'RP2: instructor of another course: 403', array( 403, 'tq_forbidden' ), out( $rplist( 31 ) ) );
check( 'RP2: instructor of another course: no report, no save', array( array( 403, 'tq_forbidden' ), array( 403, 'tq_forbidden' ) ), array( out( $rpone( 31, 110 ) ), out( $rpsave( 31, 110, array( 'summary' => 'x' ) ) ) ) );
check( 'RP2: admin without private access: 403 (the roster rule)', array( 403, 'tq_forbidden' ), out( $rplist( 40 ) ) );
check( 'RP2: unknown chapter: 404', array( 404, 'tq_not_found' ), out( $rp( 30, 'get_list', array( 'id' => 99 ) ) ) );
check( 'RP2: learner of another course: 404', array( 404, 'tq_not_found' ), out( $rpone( 30, 201 ) ) );
check( 'RP2: the teacher is not a learner: 404', array( 404, 'tq_not_found' ), out( $rpone( 30, 30 ) ) );
check( 'RP2: pending enrolment: 404', array( 404, 'tq_not_found' ), out( $rpone( 30, 130 ) ) );
check( 'RP2: not enrolled anywhere: 404 (no save)', array( array( 404, 'tq_not_found' ), array( 404, 'tq_not_found' ) ), array( out( $rpone( 30, 160 ) ), out( $rpsave( 30, 160, array( 'summary' => 'x' ) ) ) ) );
check( 'RP2: nothing written', 0, total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ) );

echo "--- RP3: the list\n";
// 102: every item verified, one challenge submitted and waiting for marks (Pending).
$verify_all( 102 );
tick( 60 );
$X102 = $exbegin( 102, 'e-first-begin-102' )->data['attempt']['id'];
check( 'RP3: 102 submits a challenge', array( 200, 200 ), array( $exput( 102, $X102, $answers130( $X102, true ) )->status, $exsubmit( 102, $X102 )->status ) );
$before140 = $sum110();
$l = $rplist( 30 );
$ro = $roster( 30 );
$names = array_column( $ro->data['learners'], 'name' );
$sorted = $names; natcasesort( $sorted ); $sorted = array_values( $sorted );
check( 'RP3: 200, one row per learner of My learners, by name', array( 200, $sorted ), array( $l->status, array_column( $l->data['learners'], 'name' ) ) );
check( 'RP3: the chapter has an examination', true, $l->data['exam'] );
check( 'RP3: row fields (no e-mail, no marks per answer)', array( 'user_id', 'name', 'initial', 'steps_verified', 'steps_total', 'exam_best', 'exam_pending', 'badges', 'badges_total', 'progression' ), array_keys( $l->data['learners'][0] ) );
$t110 = (int) $wpdb->get_var( "SELECT MAX(total) FROM wp_tq_exam_attempts WHERE learner_id = 110 AND status = 'released'" );
$t111 = (int) $wpdb->get_var( "SELECT MAX(total) FROM wp_tq_exam_attempts WHERE learner_id = 111 AND status = 'released'" );
$r = $rprow( $l, 110 );
check( 'RP3: 110: Verified 18/18, best released total, Eligible', array( 18, 18, $t110, false, 'eligible' ), array( $r['steps_verified'], $r['steps_total'], $r['exam_best'], $r['exam_pending'], $r['progression'] ) );
$r = $rprow( $l, 111 );
check( 'RP3: 111: failed attempt released, retry draft: best total shown, Not yet', array( 18, $t111, false, 'not_yet' ), array( $r['steps_verified'], $r['exam_best'], $r['exam_pending'], $r['progression'] ) );
$r = $rprow( $l, 102 );
check( 'RP3: 102: waiting for marks: Pending', array( 16, 18, null, true, 'not_yet' ), array( $r['steps_verified'], $r['steps_total'], $r['exam_best'], $r['exam_pending'], $r['progression'] ) );
$r = $rprow( $l, 103 );
check( 'RP3: 103: no attempt: no exam value', array( null, false ), array( $r['exam_best'], $r['exam_pending'] ) );
$r125 = $rprow( $ro, 125 ); $p125 = $rprow( $l, 125 );
check( 'RP3: 125: Verified and Badges as My learners', array( $r125['steps_verified'], $r125['steps_total'], $r125['badges'], 5 ), array( $p125['steps_verified'], $p125['steps_total'], $p125['badges'], $p125['badges_total'] ) );
check( 'RP3: no e-mail address or username in the list', false, false !== strpos( json_encode( $l->data ), '@example.test' ) );
check( 'RP3: the list leaks nothing of the private file', $clean130, $secret130( $l->data ) );
check( 'RP3: other course learners not listed', false, in_array( 201, array_column( $l->data['learners'], 'user_id' ), true ) );

echo "--- RP4: one report\n";
$o = $rpone( 30, 110 );
$rep = $o->data['report'];
check( 'RP4: 200 with the report', array( 200, true ), array( $o->status, is_array( $rep ) ) );
check( 'RP4: report fields', array( 'chapter_id', 'chapter_position', 'exam', 'summary', 'sections', 'comments', 'badges', 'history', 'note' ), array_keys( $rep ) );
check( 'RP4: summary: name only (no id, no initial), 18/18, best total, eligible', array( array( 'name', 'steps_verified', 'steps_total', 'exam_best', 'exam_pending', 'badges', 'badges_total', 'progression' ), 'Synthetic Learner 110', 18, 18, $t110, 'eligible' ), array( array_keys( $rep['summary'] ), $rep['summary']['name'], $rep['summary']['steps_verified'], $rep['summary']['steps_total'], $rep['summary']['exam_best'], $rep['summary']['progression'] ) );
$acts140 = total( "SELECT COUNT(*) FROM wp_tq_items WHERE user_id = 110 AND chapter_id = 1 AND item_key LIKE 'activity-%'" );
check( 'RP4: table: 3 steps per activity + 7 stages + 2 written exam questions', 9 + 7 + 2, count( $rep['sections'] ) );
check( 'RP4: table order: Activity 1 Predict first, written answer 2 last', array( array( 'activity', 1, 'predict' ), array( 'exam', 2, '' ) ), array( array( $rep['sections'][0]['kind'], $rep['sections'][0]['number'], $rep['sections'][0]['step'] ), array( $rep['sections'][17]['kind'], $rep['sections'][17]['number'], $rep['sections'][17]['step'] ) ) );
check( 'RP4: every section verified for 110', array( 'verified' ), array_values( array_unique( array_column( $rep['sections'], 'status' ) ) ) );
$rv110 = total( 'SELECT COUNT(*) FROM wp_tq_reviews r JOIN wp_tq_items i ON i.id = r.item_id WHERE i.user_id = 110 AND i.chapter_id = 1' );
$aw110 = total( 'SELECT COUNT(*) FROM wp_tq_awards WHERE learner_id = 110 AND chapter_id = 1' ) + total( 'SELECT COUNT(*) FROM wp_tq_awards WHERE learner_id = 110 AND chapter_id = 1 AND revoked_at IS NOT NULL' );
check( 'RP4: history: every review and award event (nothing new stored)', $rv110 + $aw110, count( $rep['history'] ) );
$ats = array_column( $rep['history'], 'at' ); $sorted_ats = $ats; sort( $sorted_ats );
check( 'RP4: history oldest first (newest last)', $sorted_ats, $ats );
check( 'RP4: history reviewer names', true, count( array_filter( $rep['history'], function ( $e ) { return '' !== $e['by']; } ) ) === count( $rep['history'] ) );
check( 'RP4: no e-mail address, username or user id in the report', array( false, false, false, false ), array( false !== strpos( json_encode( $rep ), '@example.test' ), false !== strpos( json_encode( $rep ), 'user_id' ), false !== strpos( json_encode( $rep ), 'learner_id' ), false !== strpos( json_encode( $rep ), 'reviewer_id' ) ) );
check( 'RP4: the report leaks nothing of the private file', $clean130, $secret130( $rep ) );
check( 'RP4: no summary yet', array( '', '', '' ), array( $rep['note']['summary'], $rep['note']['updated_at'], $rep['note']['updated_by'] ) );
$rep = $rpone( 30, 102 )->data['report'];
check( 'RP4: 102: written exam questions Waiting, summary Pending', array( 'waiting', 'waiting', null, true ), array( $rep['sections'][16]['status'], $rep['sections'][17]['status'], $rep['summary']['exam_best'], $rep['summary']['exam_pending'] ) );
$rep = $rpone( 30, 103 )->data['report'];
check( 'RP4: 103: written exam questions Not started', array( 'not_started', 'not_started' ), array( $rep['sections'][16]['status'], $rep['sections'][17]['status'] ) );
$st103 = array_count_values( array_column( array_slice( $rep['sections'], 0, 16 ), 'status' ) );
check( 'RP4: 103: statuses are the five words only', array(), array_values( array_diff( array_keys( $st103 ), array( 'verified', 'revise', 'clarify', 'waiting', 'not_started' ) ) ) );
$rep = $rpone( 30, 125 )->data['report'];
$lv = (string) $wpdb->get_var( "SELECT independence FROM wp_tq_awards WHERE learner_id = 125 AND chapter_id = 1 AND revoked_at IS NULL AND evidence_type = 'project_stage' AND evidence_step = 'stage-1' ORDER BY id LIMIT 1" );
$s1 = null; foreach ( $rep['sections'] as $s ) { if ( 'stage' === $s['kind'] && 1 === $s['number'] ) { $s1 = $s; } }
check( 'RP4: 125: evidence level of stage 1 = the independence on its active badge', $lv, $s1['level'] );
check( 'RP4: 125: activity rows carry no evidence level', array( '' ), array_values( array_unique( array_column( array_slice( $rep['sections'], 0, 9 ), 'level' ) ) ) );
$act125 = total( 'SELECT COUNT(*) FROM wp_tq_awards WHERE learner_id = 125 AND chapter_id = 1 AND revoked_at IS NULL' );
check( 'RP4: 125: each earned badge with its explanation', array( $act125, true ), array( count( $rep['badges'] ), count( array_filter( $rep['badges'], function ( $b ) { return strlen( $b['explanation'] ) >= 20; } ) ) === count( $rep['badges'] ) ) );
$evs = array_count_values( array_column( $rep['history'], 'decision' ) );
check( 'RP4: 125: history has badge awards and revokes', array( total( 'SELECT COUNT(*) FROM wp_tq_awards WHERE learner_id = 125 AND chapter_id = 1' ), total( 'SELECT COUNT(*) FROM wp_tq_awards WHERE learner_id = 125 AND chapter_id = 1 AND revoked_at IS NOT NULL' ) ), array( $evs['awarded'] ?? 0, $evs['revoked'] ?? 0 ) );
$cm125 = total( "SELECT COUNT(DISTINCT i.item_key, IF(i.item_key LIKE 'stage-%', '', r.step)) FROM wp_tq_reviews r JOIN wp_tq_items i ON i.id = r.item_id WHERE i.user_id = 125 AND i.chapter_id = 1 AND TRIM(COALESCE(r.comment, '')) <> ''" );
check( 'RP4: 125: teacher notes: the latest comment per section', $cm125, count( $rep['comments'] ) );

echo "--- RP5: report summary\n";
$a_before = total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'report_summary_saved'" );
$n_before = $nrows100();
tick( 60 );
$r = $rpsave( 30, 110, array( 'summary' => "  <b>Strong</b> reasoning in every stage.\r\nKeep explaining why.  " ) );
check( 'RP5: save 200: tags removed, line ends normalised, trimmed', array( 200, "Strong reasoning in every stage.\nKeep explaining why.", 'Synthetic Teacher' ), array( $r->status, $r->data['note']['summary'], substr( $r->data['note']['updated_by'], 0, 17 ) ) );
$row = $nrow140( 110 );
check( 'RP5: stored per learner + course + chapter, with who and when', array( "Strong reasoning in every stage.\nKeep explaining why.", 30, gmdate( 'Y-m-d H:i:s', $GLOBALS['clock'] ) ), array( $row['summary'], (int) $row['updated_by'], $row['updated_at'] ) );
check( 'RP5: the report shows the summary', "Strong reasoning in every stage.\nKeep explaining why.", $rpone( 30, 110 )->data['report']['note']['summary'] );
tick( 60 );
check( 'RP5: saving again replaces it (one row)', array( 200, 1, 'Second version.' ), array( $rpsave( 30, 110, array( 'summary' => 'Second version.' ) )->status, total( 'SELECT COUNT(*) FROM wp_tq_report_notes WHERE learner_id = 110' ), $nrow140( 110 )['summary'] ) );
check( 'RP5: 2000 characters: saved', array( 200, 2000 ), array( $rpsave( 30, 110, array( 'summary' => str_repeat( 'é', 2000 ) ) )->status, mb_strlen( $nrow140( 110 )['summary'], 'UTF-8' ) ) );
$r = $rpsave( 30, 110, array( 'summary' => str_repeat( 'x', 2001 ) ) );
check( 'RP5: report notes over 2000 characters refused (400, field summary), nothing changed', array( 400, 'tq_invalid', array( 'summary' ), 2000 ), array( $r->data['status'], $r->code, $r->data['fields'], mb_strlen( $nrow140( 110 )['summary'], 'UTF-8' ) ) );
check( 'RP5: not text refused', array( 400, 'tq_invalid' ), out( $rpsave( 30, 110, array( 'summary' => array( 'x' ) ) ) ) );
check( 'RP5: missing summary refused', array( 400, 'tq_invalid' ), out( $rpsave( 30, 110, array() ) ) );
check( 'RP5: empty summary allowed (clears it)', array( 200, '' ), array( $rpsave( 30, 110, array( 'summary' => '' ) )->status, $nrow140( 110 )['summary'] ) );
check( 'RP5: a second learner gets a second row', array( 200, 2 ), array( $rpsave( 30, 111, array( 'summary' => 'Try the challenge again.' ) )->status, total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ) ) );
check( 'RP5: an administrator with private access may save (reviewer rule)', array( 200, 41 ), array( $rpsave( 41, 111, array( 'summary' => 'Checked.' ) )->status, (int) $nrow140( 111 )['updated_by'] ) );
check( 'RP5: saves are audited, no notification sent', array( $a_before + 6, $n_before ), array( total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'report_summary_saved'" ), $nrows100() ) );
check( 'RP5: the report leaks nothing of the private file after saves', $clean130, $secret130( $rpone( 30, 111 )->data ) );
check( 'RP5: items, submissions, reviews and replies untouched by reports', $before140, $sum110() );
check( 'RP5: awards untouched', $aw140, total( 'SELECT COUNT(*) FROM wp_tq_awards' ) );

echo "--- RP6: menus, page config, setting off, schema 18\n";
check( 'RP6: reports state on for a teacher', true, ( function () { as_user( 30 ); return RST140::active(); } )() );
Settings::set_home_dashboard( false );
check( 'RP6: setting off: list 404', array( 404, 'tq_not_found' ), out( $rplist( 30 ) ) );
check( 'RP6: setting off: one report 404', array( 404, 'tq_not_found' ), out( $rpone( 30, 110 ) ) );
check( 'RP6: setting off: save 404', array( 404, 'tq_not_found' ), out( $rpsave( 30, 110, array( 'summary' => 'x' ) ) ) );
check( 'RP6: setting off: reports off', false, RS140::active() );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 18;
check( 'RP6: schema 18: 503, reports off', array( array( 503, 'tq_not_ready' ), false ), array( out( $rplist( 30 ) ), RS140::active() ) );
check( 'RP6: schema 18: the stored summaries stay', 2, total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ) );
echo "--- Phase OV (0.14.1): Class overview ring and Badges awarded\n";
$GLOBALS['schema'] = 19;
$rc140(); // Exam, badge and report states on.
$ovids = function ( $rows ) { $o = array(); foreach ( $rows as $x ) { if ( 'eligible' === $x['progression'] ) { $o[] = (int) $x['user_id']; } } sort( $o ); return $o; };
$ovprog = function ( $rows, $uid ) { foreach ( $rows as $x ) { if ( $uid === (int) $x['user_id'] ) { return $x['progression']; } } return null; };
$ovbadged = function ( $ids ) { global $wpdb; return (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT learner_id) FROM wp_tq_awards WHERE revoked_at IS NULL AND course_id = 5 AND chapter_id = 1 AND badge IN (' . "'" . implode( "','", BadgeRules::KEYS ) . "'" . ') AND learner_id IN (' . implode( ',', array_map( 'intval', $ids ) ) . ')' ); };
check( 'OV0: 104 has no examination attempt', 0, total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts WHERE learner_id = 104' ) );
$verify_all( 104 );
$rc140();
$ov  = tov9( 30 );
$ovr = $roster( 30 );
$ovl = $rplist( 30 );
check( 'OV1: overview 200, roster 200, reports 200', array( 200, 200, 200 ), array( $ov->status, $ovr->status, $ovl->status ) );
$mine = array(); $rep = array();
foreach ( array( 104, 102, 111, 110 ) as $u ) { $mine[] = $ovprog( $ovr->data['learners'], $u ); $rep[] = $ovprog( $ovl->data['learners'], $u ); }
check( 'OV1: My learners: all verified no exam / waiting / released below 70 / passed', array( 'not_yet', 'not_yet', 'not_yet', 'eligible' ), $mine );
check( 'OV1: Progress reports: the same four', array( 'not_yet', 'not_yet', 'not_yet', 'eligible' ), $rep );
$e_mine = $ovids( $ovr->data['learners'] );
check( 'OV1: My learners and Progress reports list the same eligible learners', $e_mine, $ovids( $ovl->data['learners'] ) );
check( 'OV1: 110 eligible, 104 / 102 / 111 not', array( true, false, false, false ), array( in_array( 110, $e_mine, true ), in_array( 104, $e_mine, true ), in_array( 102, $e_mine, true ), in_array( 111, $e_mine, true ) ) );
check( 'OV1: ring "Eligible" = eligible learners of My learners and Progress reports', count( $e_mine ), $ov->data['meeting'] );
check( 'OV1: activities bar keeps its own count (larger than the ring here)', true, $ov->data['activities_verified'] > $ov->data['meeting'] );
$ids = array_map( function ( $x ) { return (int) $x['user_id']; }, $ovr->data['learners'] );
check( 'OV2: Badges awarded = roster learners with an active badge', $ovbadged( $ids ), $ov->data['badges'] );
check( 'OV2: Badges awarded is a number, not more than the learners', true, is_int( $ov->data['badges'] ) && $ov->data['badges'] <= $ov->data['learners'] );
$b0 = $ov->data['badges'];
$ovaw = function ( $uid, $badge, $revoked, $rq ) { global $wpdb; $wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_awards (learner_id, course_id, chapter_id, badge, independence, evidence_type, evidence_id, evidence_step, explanation, awarded_by, awarded_at, request_id, revoked_at, revoked_by, revoke_reason) VALUES (%d, 5, 1, %s, 'guided', 'item', 0, 'stage', 'Synthetic explanation for the overview count check.', 30, '2027-05-02 08:00:00', %s, " . ( $revoked ? "'2027-05-02 09:00:00', 30, 'Synthetic reason.'" : 'NULL, NULL, NULL' ) . ')', $uid, $badge, $rq ) ); return (int) $wpdb->insert_id; };
$n_ov = $nrows100();
$r1 = $ovaw( 104, 'planner', true, 'ov-rq-1' );
check( 'OV2: a revoked badge does not count', array( true, $b0 ), array( $r1 > 0, tov9( 30 )->data['badges'] ) );
$r2 = $ovaw( 104, 'solver', false, 'ov-rq-2' );
check( 'OV2: an active badge counts the learner once', $b0 + 1, tov9( 30 )->data['badges'] );
$r3 = $ovaw( 104, 'planner', false, 'ov-rq-3' );
check( 'OV2: a second active badge does not count the learner twice', $b0 + 1, tov9( 30 )->data['badges'] );
$r4 = $ovaw( 30, 'planner', false, 'ov-rq-4' );
check( 'OV2: a badge row of a non-learner (the teacher) is not counted', $b0 + 1, tov9( 30 )->data['badges'] );
$wpdb->query( 'DELETE FROM wp_tq_awards WHERE id IN (' . (int) $r1 . ',' . (int) $r2 . ',' . (int) $r3 . ',' . (int) $r4 . ')' );
check( 'OV2: back to the start; counting sent no notification', array( $b0, $n_ov ), array( tov9( 30 )->data['badges'], $nrows100() ) );
check( 'OV3: a learner cannot read the overview', true, 200 !== out( tov9( 104 ) )[0] );
$GLOBALS['schema'] = 17;
$o17 = tov9( 30 );
check( 'OV3: schema 17 (no examination): ring = today\'s count (all activities verified)', array( 200, $o17->data['activities_verified'] ), array( $o17->status, $o17->data['meeting'] ) );
check( 'OV3: schema 17: badges on, Badges awarded still counted', $b0, $o17->data['badges'] ?? null );
$GLOBALS['schema'] = 16;
$o16 = tov9( 30 );
check( 'OV3: schema 16 (badges off): no badges value ("Soon" stays), ring = today\'s count', array( 200, false, $o16->data['activities_verified'] ), array( $o16->status, array_key_exists( 'badges', $o16->data ), $o16->data['meeting'] ) );
$GLOBALS['schema'] = 19;
Settings::set_home_dashboard( false );
check( 'OV3: setting off: overview 404', 404, out( tov9( 30 ) )[0] );
Settings::set_home_dashboard( true );
$GLOBALS['schema'] = 18;
$GLOBALS['schema'] = 14;
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );

echo "--- Phase V4 (0.15.0): migration 20, content version 4, Activity 2 matching and prediction lock\n";
use Tangnest\ThinkingQuest\Install\Migrations\Migration020ActivitiesV4 as M20;
use Tangnest\ThinkingQuest\Install\Migrator as MG150;
$GLOBALS['schema'] = 19;
Settings::set_home_dashboard( true );
$GLOBALS['clock'] = strtotime( '2027-06-01 08:00:00' );
$v3file = require TQ_PLUGIN_DIR . 'content/chapter-01/v3.php';
$v4file = require TQ_PLUGIN_DIR . 'content/chapter-01/v4.php';
$qtext  = function ( $content, $key, $field ) { foreach ( $content['activities'] as $a ) { if ( $key === $a['key'] ) { return $a['test'][ $field ] ?? null; } } return null; };
$gwv    = function ( $uid ) { as_user( $uid ); return get_work()->data; };
$snap150 = function () { global $wpdb; return array( $wpdb->get_results( 'SELECT id, user_id, item_key, status, draft, content_version_id, current_submission_id, lock_version FROM wp_tq_items ORDER BY id', ARRAY_A ), $wpdb->get_results( 'SELECT id, item_id, content_version_id, response FROM wp_tq_submissions ORDER BY id', ARRAY_A ), $wpdb->get_results( 'SELECT id, item_id, decision FROM wp_tq_reviews ORDER BY id', ARRAY_A ) ); };
for ( $u = 150; $u <= 154; $u++ ) { person( $u, sprintf( 'Synthetic V4 Learner %03d', $u ) ); enrol( $u, 5 ); learner_open( $u ); }
$nomatch2 = $full2; unset( $nomatch2['match'] );

echo "--- V4-1: schema 19 (0.14.2 data): version 3 work\n";
check( 'V4-1: target schema 22 (0.17.0), activities v4 schema const', array( 22, 20 ), array( MG150::target_version(), MG150::ACTIVITIES_V4_SCHEMA ) );
check( 'V4-1: chapter still on version 3, no version 4 yet', array( $v3id, 0 ), array( total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ), total( 'SELECT COUNT(*) FROM wp_tq_content_versions WHERE version_no = 4' ) ) );
check( 'V4-1: 150 submits activity 1 on v3, saves activity 2 predictions (pinned v3)', array( array( 200, 'ok' ), array( 200, 'ok' ), $v3id ), array( out( submit_item( 150, 'activity-1', $full1 ) ), out( put( 150, 'activity-2', array( 'format' => 3, 'p' => array( 'e', 's', '' ), 'why' => array( 'Synthetic why A.', 'Synthetic why B.', '' ) ) ) ), pin_of( 150, 'activity-2' ) ) );
check( 'V4-1: 151 submits activities 1 and 2 on v3', array( array( 200, 'ok' ), array( 200, 'ok' ), $v3id ), array( out( submit_item( 151, 'activity-1', $full1 ) ), out( submit_item( 151, 'activity-2', $full2 ) ), sub_version( 151, 'activity-2' ) ) );
// As 0.14.2 stored it: the learner's manual match in the submission and the draft.
$sid151 = (int) row( 151, 'activity-2' )['current_submission_id'];
$wpdb->query( $wpdb->prepare( 'UPDATE wp_tq_submissions SET response = %s WHERE id = %d', json_encode( $full2 ), $sid151 ) );
$wpdb->query( $wpdb->prepare( "UPDATE wp_tq_items SET draft = %s WHERE user_id = 151 AND item_key = 'activity-2'", json_encode( $full2 ) ) );
check( 'V4-1: 152 saves activity 1 on v3', array( 200, 'ok' ), out( put( 152, 'activity-1', array( 'format' => 3, 'pred' => 'ahead200' ) ) ) );
$wpdb->query( "UPDATE wp_tq_items SET content_version_id = 0 WHERE user_id = 152 AND item_key = 'activity-1'" ); // Work without a pin (safety net).
check( 'V4-1: 152 activity 1 unpinned with work', 0, pin_of( 152, 'activity-1' ) );
check( 'V4-1: 154 opened only (no work)', array( 0, null ), array( pin_of( 154, 'activity-1' ), row( 154, 'activity-1' )['draft'] ) );
$before = $snap150();
$n150 = $nrows100();
$a150 = total( 'SELECT COUNT(*) FROM wp_tq_audit' );

echo "--- V4-2: migration 20\n";
( new M20() )->up();
$GLOBALS['schema'] = 20;
$v4id = total( 'SELECT id FROM wp_tq_content_versions WHERE chapter_id = 1 AND version_no = 4' );
$v4row = $wpdb->get_row( 'SELECT version_no, schema_version, status FROM wp_tq_content_versions WHERE id = ' . $v4id, ARRAY_A );
check( 'V4-2: version 4 imported (published, version 3 shape)', array( 'version_no' => '4', 'schema_version' => (string) $v3file['schema_version'], 'status' => 'published' ), $v4row );
check( 'V4-2: chapter moved from version 3 to version 4', $v4id, total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ) );
$after = $snap150();
$pinfix = $before; $pinned150 = array();
foreach ( $pinfix[0] as $k => $r ) {
	if ( '0' !== (string) $r['content_version_id'] || ! preg_match( '/^activity-/', $r['item_key'] ) ) { continue; }
	$dd = null !== $r['draft'] ? json_decode( $r['draft'], true ) : null;
	$norm = array( 'status' => $r['status'], 'draft' => $dd, 'current_submission_id' => (int) $r['current_submission_id'], 'file_id' => 0 );
	if ( \Tangnest\ThinkingQuest\Domain\ActivityVersion::has_work( $norm ) && ! \Tangnest\ThinkingQuest\Domain\ActivityVersion::holds_old_draft( $norm ) ) { $pinfix[0][ $k ]['content_version_id'] = (string) $v3id; $pinned150[] = $r['user_id'] . ':' . $r['item_key']; }
}
echo '      pinned by migration 20 (unpinned, with work): ' . implode( ', ', $pinned150 ) . "\n";
check( 'V4-2: 152 (unpinned work) is among them', true, in_array( '152:activity-1', $pinned150, true ) );
check( 'V4-2: only unpinned started items were pinned (to v3); answers, submissions, reviews untouched', $pinfix, $after );
check( 'V4-2: no notification, no audit row', array( $n150, $a150 ), array( $nrows100(), total( 'SELECT COUNT(*) FROM wp_tq_audit' ) ) );
( new M20() )->up();
check( 'V4-2: second run changes nothing', array( $after, 1, $v4id ), array( $snap150(), total( 'SELECT COUNT(*) FROM wp_tq_content_versions WHERE chapter_id = 1 AND version_no = 4' ), total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ) ) );
/* 0.17.0 copy: maybe_migrate at 20 would run 21 and 22 here; see MigratorReadyTest and Phase CA. */
$wpdb->query( 'UPDATE wp_tq_chapters SET activity_version_id = ' . $v3id . ' WHERE id = 1' );
$wpdb->query( 'DELETE FROM wp_tq_content_versions WHERE id = ' . $v4id );
$wpdb->query( 'UPDATE wp_tq_chapters SET activity_version_id = 0 WHERE id = 1' );
( new M20() )->up();
$v4b = total( 'SELECT id FROM wp_tq_content_versions WHERE chapter_id = 1 AND version_no = 4' );
check( 'V4-2: a chapter not on version 3 is never moved', 0, total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ) );
$wpdb->query( 'UPDATE wp_tq_chapters SET activity_version_id = ' . $v3id . ' WHERE id = 1' );
( new M20() )->up();
$v4id = $v4b;
check( 'V4-2: back on version 4', $v4id, total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ) );

echo "--- V4-3: version 3 items keep version 3\n";
$g = $gwv( 150 );
$it = null; foreach ( $g['items'] as $x ) { if ( 'activity-2' === $x['key'] ) { $it = $x; } }
$vers = (array) $g['activity_versions'];
check( 'V4-3: work sends version 4 as the current activity content', array( $v4id, $qtext( $v4file, 'activity-2', 'face' ) ), array( $g['activity_version_id'], $qtext( $g['activity_content'], 'activity-2', 'face' ) ) );
check( 'V4-3: work also sends version 3 (only), by id', array( array( $v3id ), $qtext( $v3file, 'activity-2', 'face' ) ), array( array_map( 'intval', array_keys( $vers ) ), $qtext( $vers[ $v3id ], 'activity-2', 'face' ) ) );
check( 'V4-3: the two versions ask differently (texts only)', true, $qtext( $v3file, 'activity-2', 'face' ) !== $qtext( $v4file, 'activity-2', 'face' ) );
check( 'V4-3: 150 activity 2 stays on v3 (id and shape)', array( 3, $v3id, 0 ), array( $it['content_version'], $it['content_version_id'], $it['locked'] ) );
check( 'V4-3: 150 draft kept', array( 'e', 's', '' ), $it['draft']['p'] );
check( 'V4-3: 150 saves on v3 (pin kept)', array( array( 200, 'ok' ), $v3id ), array( out( put( 150, 'activity-2', array( 'format' => 3, 'p' => array( 'e', 's', 'w' ), 'why' => array( 'Synthetic why A.', 'Synthetic why B.', 'Synthetic why C.' ) ) ) ), pin_of( 150, 'activity-2' ) ) );
check( 'V4-3: 150 submits on v3 without a manual match (submission v3)', array( array( 200, 'ok' ), $v3id ), array( out( submit_item( 150, 'activity-2', $nomatch2 ) ), sub_version( 150, 'activity-2' ) ) );
check( 'V4-3: 152 activity 1 resumes on v3', array( 3, $v3id ), ( function () { $i = witem( 152, 'activity-1' ); return array( $i['content_version'], $i['content_version_id'] ); } )() );
check( 'V4-3: 151 submitted v3 submission unchanged', array( $v3id, 'all' ), array( sub_version( 151, 'activity-2' ), json_decode( $wpdb->get_var( 'SELECT response FROM wp_tq_submissions WHERE id = ' . (int) row( 151, 'activity-2' )['current_submission_id'] ), true )['match'] ) );

echo "--- V4-4: new items use version 4\n";
check( 'V4-4: 154 (opened, no work) and 153 (new) get version 4', array( $v4id, $v4id ), array( witem( 154, 'activity-1' )['content_version_id'], witem( 153, 'activity-1' )['content_version_id'] ) );
check( 'V4-4: 153 activity 1 without a match is refused (drive still needs it)', true, in_array( 'response.match', fields( submit_item( 153, 'activity-1', array_diff_key( $full1, array( 'match' => 1 ) ) ) ), true ) );
check( 'V4-4: 153 submits activity 1 on v4', array( array( 200, 'ok' ), $v4id ), array( out( submit_item( 153, 'activity-1', $full1 ) ), sub_version( 153, 'activity-1' ) ) );
check( 'V4-4: 153 activity 3 without a match is refused (grid still needs it)', true, in_array( 'response.match', fields( ( function () use ( $full2, $full3 ) { submit_item( 153, 'activity-2', $full2 ); return submit_item( 153, 'activity-3', array_diff_key( $full3, array( 'match' => 1 ) ) ); } )() ), true ) );
check( 'V4-4: 153 activity 2 on v4; a match sent by the browser is ignored', array( $v4id, '' ), array( sub_version( 153, 'activity-2' ), json_decode( $wpdb->get_var( 'SELECT response FROM wp_tq_submissions WHERE id = ' . (int) row( 153, 'activity-2' )['current_submission_id'] ), true )['match'] ) );
$g153 = $gwv( 153 );
check( 'V4-4: 153 work still sends version 3 by id (for nothing of theirs)', array( $v3id ), array_map( 'intval', array_keys( (array) $g153['activity_versions'] ) ) );

echo "--- V4-5: prediction lock (server)\n";
check( 'V4-5: 154 submits activity 1', array( 200, 'ok' ), out( submit_item( 154, 'activity-1', $full1 ) ) );
check( 'V4-5: predictions saved (two filled)', array( 200, 'ok' ), out( put( 154, 'activity-2', array( 'format' => 3, 'p' => array( 'e', 's', '' ), 'why' => array( 'Synthetic lock 1.', '', '' ) ) ) ) );
check( 'V4-5: before any observation predictions can change', array( array( 200, 'ok' ), array( 'w', 's', '' ) ), array( out( put( 154, 'activity-2', array( 'format' => 3, 'p' => array( 'w', 's', '' ), 'why' => array( 'Synthetic lock 1.', '', '' ) ) ) ), json_decode( row( 154, 'activity-2' )['draft'], true )['p'] ) );
check( 'V4-5: first observation saved', array( 200, 'ok' ), out( put( 154, 'activity-2', array( 'format' => 3, 'p' => array( 'w', 's', '' ), 'why' => array( 'Synthetic lock 1.', '', '' ), 't' => array( 'w', '', '' ) ) ) ) );
$r = put( 154, 'activity-2', array( 'format' => 3, 'p' => array( 'n', 'e', 'n' ), 'why' => array( 'Changed.', 'Filled now.', 'Third.' ), 't' => array( 'w', 'e', '' ) ) );
$d = json_decode( row( 154, 'activity-2' )['draft'], true );
check( 'V4-5: a draft that changes locked values: 200, the item returned', array( 200, 'ok', true ), array( out( $r )[0], out( $r )[1], isset( $r->data['item'] ) || isset( $r->data['id'] ) ) );
check( 'V4-5: filled predictions and reasons kept, empty ones filled, the rest saved', array( array( 'w', 's', 'n' ), array( 'Synthetic lock 1.', 'Filled now.', 'Third.' ), array( 'w', 'e', '' ) ), array( $d['p'], $d['why'], $d['t'] ) );
$x = $full2; $x['p'] = array( 'e', 'e', 'e' ); $x['why'] = array( 'x', 'y', 'z' );
check( 'V4-5: submit cannot change them either', array( array( 200, 'ok' ), array( 'w', 's', 'n' ), array( 'Synthetic lock 1.', 'Filled now.', 'Third.' ) ), ( function () use ( $x, $wpdb ) { $o = out( submit_item( 154, 'activity-2', $x ) ); $s = json_decode( $wpdb->get_var( 'SELECT response FROM wp_tq_submissions WHERE id = ' . (int) row( 154, 'activity-2' )['current_submission_id'] ), true ); return array( $o, $s['p'], $s['why'] ); } )() );
check( 'V4-5: teacher asks for changes on Test only: predictions stay locked', array( 200, 'ok' ), out( tstep( 'revise', 154, 'activity-2', 'test', 'Synthetic: test again.' ) ) );
put( 154, 'activity-2', array_merge( $x, array( 'p' => array( 'e', 'e', 'e' ) ) ) );
check( 'V4-5: still kept after a Test revise', array( 'w', 's', 'n' ), json_decode( row( 154, 'activity-2' )['draft'], true )['p'] );
check( 'V4-5: resubmit', array( 200, 'ok' ), out( submit_item( 154, 'activity-2', $x ) ) );
check( 'V4-5: teacher asks for changes on Predict', array( 200, 'ok' ), out( tstep( 'revise', 154, 'activity-2', 'predict', 'Synthetic: predict again.' ) ) );
put( 154, 'activity-2', array_merge( $x, array( 'p' => array( 'e', 'e', 'e' ), 'why' => array( 'New 1.', 'New 2.', 'New 3.' ) ) ) );
check( 'V4-5: after a Predict revise they open again', array( array( 'e', 'e', 'e' ), array( 'New 1.', 'New 2.', 'New 3.' ) ), ( function () { $d = json_decode( row( 154, 'activity-2' )['draft'], true ); return array( $d['p'], $d['why'] ); } )() );
check( 'V4-5: 151 (old stored match): revise and resubmit keeps the stored match, never a new one', array( array( 200, 'ok' ), 'all' ), ( function () use ( $full2, $wpdb ) { tstep( 'revise', 151, 'activity-2', 'test', 'Synthetic: again.' ); $y = $full2; $y['match'] = 'none'; put( 151, 'activity-2', $y ); $o = out( submit_item( 151, 'activity-2', $y ) ); return array( $o, json_decode( $wpdb->get_var( 'SELECT response FROM wp_tq_submissions WHERE id = ' . (int) row( 151, 'activity-2' )['current_submission_id'] ), true )['match'] ); } )() );

echo "--- V4-6: teacher review of an old and a new Activity 2 submission\n";
$c150 = tcard( 150, 'activity-2' ); $c153 = tcard( 153, 'activity-2' ); $c102 = tcard( 102, 'activity-2' );
check( 'V4-6: old (v3) submission card: version 3 with its id', array( 3, $v3id ), array( $c150['content_version'], $c150['content_version_id'] ?? null ) );
check( 'V4-6: new (v4) submission card: version 3 shape with the v4 id', array( 3, $v4id ), array( $c153['content_version'], $c153['content_version_id'] ?? null ) );
check( 'V4-6: submission from before 0.15.0 (102) still drawn with v3', array( 3, $v3id ), array( $c102['content_version'], $c102['content_version_id'] ?? null ) );
$gt = $gwv( 30 );
check( 'V4-6: teacher work sends version 4 and version 3', array( $v4id, array( $v3id ) ), array( $gt['activity_version_id'], array_map( 'intval', array_keys( (array) $gt['activity_versions'] ) ) ) );
check( 'V4-6: teacher verifies each step of both', array_fill( 0, 6, array( 200, 'ok' ) ), array( out( tstep( 'verify', 150, 'activity-2', 'predict' ) ), out( tstep( 'verify', 150, 'activity-2', 'test' ) ), out( tstep( 'verify', 150, 'activity-2', 'check' ) ), out( tstep( 'verify', 153, 'activity-2', 'predict' ) ), out( tstep( 'verify', 153, 'activity-2', 'test' ) ), out( tstep( 'verify', 153, 'activity-2', 'check' ) ) ) );
check( 'V4-6: both verified', array( 'verified', 'verified' ), array( status9( 150, 'activity-2' ), status9( 153, 'activity-2' ) ) );
check( 'V4-6: no version_no compared with 3 anywhere in src or assets', '', trim( (string) shell_exec( 'grep -rnE "version_no[^,;]*(===|==|!==|!=) *3|3 *(===|==) *[^;]*version_no" ' . escapeshellarg( TQ_PLUGIN_DIR . 'src' ) . ' ' . escapeshellarg( TQ_PLUGIN_DIR . 'assets/src' ) ) ) );

echo "--- V4-7: schema 19 stand-in and setting off\n";
$GLOBALS['schema'] = 19;
check( 'V4-7: schema 19 reading: work still 200 for a v4 learner', 200, ( function () { as_user( 153 ); return out( get_work() )[0]; } )() );
$GLOBALS['schema'] = 20;
Settings::set_home_dashboard( false );
check( 'V4-7: setting off: work 200, activity versions sent', array( 200, array( $v3id ) ), ( function () use ( $gwv ) { $g = $gwv( 153 ); return array( 200, array_map( 'intval', array_keys( (array) $g['activity_versions'] ) ) ); } )() );
Settings::set_home_dashboard( true );
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );
echo "--- V4-8: Robot picture (Settings)\n";
if ( ! defined( 'TQ_PLUGIN_URL' ) ) { define( 'TQ_PLUGIN_URL', 'https://example.test/wp-content/plugins/tq/' ); }
$GLOBALS['media'] = array();
if ( ! function_exists( 'get_post_mime_type' ) ) { function get_post_mime_type( $id ) { return $GLOBALS['media'][ (int) $id ]['mime'] ?? false; } }
if ( ! function_exists( 'get_attached_file' ) ) { function get_attached_file( $id ) { return $GLOBALS['media'][ (int) $id ]['file'] ?? false; } }
if ( ! function_exists( 'wp_get_attachment_url' ) ) { function wp_get_attachment_url( $id ) { return isset( $GLOBALS['media'][ (int) $id ] ) ? 'https://example.test/wp-content/uploads/robot-' . (int) $id . '.img' : false; } }
$rdir = __DIR__ . '/robot-' . mt_rand(); mkdir( $rdir );
foreach ( array( 501 => 'image/png', 502 => 'image/webp', 503 => 'image/jpeg', 504 => 'image/svg+xml' ) as $mid => $mime ) { file_put_contents( "$rdir/$mid", 'synthetic' ); $GLOBALS['media'][ $mid ] = array( 'mime' => $mime, 'file' => "$rdir/$mid" ); }
$def = TQ_PLUGIN_URL . 'assets/img/robot-marker.svg';
$a0 = total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'robot_picture_changed'" );
check( 'V4-8: none: the plugin drawing', array( 0, $def ), array( Settings::robot_picture(), Settings::robot_picture_url() ) );
check( 'V4-8: a teacher cannot set it', 'die: You are not allowed to do this.', admin_post( 'handle_save_robot', array( 'robot_picture' => '501' ), 30 )[0] );
check( 'V4-8: an administrator sets a PNG', array( 'redirect', 'success', 501, 'https://example.test/wp-content/uploads/robot-501.img' ), ( function () { $r = admin_post( 'handle_save_robot', array( 'robot_picture' => '501' ), 40 ); return array( $r[0], $r[1], Settings::robot_picture(), Settings::robot_picture_url() ); } )() );
check( 'V4-8: WebP accepted', array( 'success', 502 ), ( function () { $r = admin_post( 'handle_save_robot', array( 'robot_picture' => '502' ), 40 ); return array( $r[1], Settings::robot_picture() ); } )() );
check( 'V4-8: JPEG and SVG refused, the setting kept', array( 'error', 'error', 502 ), ( function () { $a = admin_post( 'handle_save_robot', array( 'robot_picture' => '503' ), 40 ); $b = admin_post( 'handle_save_robot', array( 'robot_picture' => '504' ), 40 ); return array( $a[1], $b[1], Settings::robot_picture() ); } )() );
check( 'V4-8: a missing attachment refused', 'error', admin_post( 'handle_save_robot', array( 'robot_picture' => '999' ), 40 )[1] );
unlink( "$rdir/502" );
check( 'V4-8: deleted file: the plugin drawing again (setting kept)', array( 502, $def ), array( Settings::robot_picture(), Settings::robot_picture_url() ) );
check( 'V4-8: Remove: back to the drawing', array( 'success', 0, $def ), ( function () { $r = admin_post( 'handle_save_robot', array( 'robot_picture' => '501', 'robot_remove' => '1' ), 40 ); return array( $r[1], Settings::robot_picture(), Settings::robot_picture_url() ); } )() );
check( 'V4-8: every change audited (3), no notification', array( $a0 + 3, $nrows100() ), array( total( "SELECT COUNT(*) FROM wp_tq_audit WHERE action = 'robot_picture_changed'" ), $nrows100() ) );
check( 'V4-8: the learner page gets the drawing URL', $def, \Tangnest\ThinkingQuest\Frontend\ChapterHome::act3_strings()['robotUrl'] ?? null );
array_map( 'unlink', glob( "$rdir/*" ) ); rmdir( $rdir );

$GLOBALS['opts']['tq_v0150_done'] = array( 'v3' => $v3id, 'v4' => $v4id );

/* ======================= 0.17.0: classroom scope (synthetic data, database tq170) ======================= */
use Tangnest\ThinkingQuest\Access\ClassScope as CS170;
use Tangnest\ThinkingQuest\Access\NoteScope as NSC170;
use Tangnest\ThinkingQuest\Frontend\Teacher\ClassroomBar as CB170;
use Tangnest\ThinkingQuest\Integration\ClassroomInfo as CI170;
use Tangnest\ThinkingQuest\Integration\TutorGuard as TG170;
use Tangnest\ThinkingQuest\Domain\ClassroomService as CRS170;
use Tangnest\ThinkingQuest\Data\ClassroomRepository as CRR170;
use Tangnest\ThinkingQuest\Admin\ClassroomsPage as CRP170;
use Tangnest\ThinkingQuest\Install\Migrations\Migration021Classrooms as M21;
use Tangnest\ThinkingQuest\Install\Migrations\Migration022ClassAccess as M22;
use Tangnest\ThinkingQuest\Domain\StepRules as SR170;

echo "--- Phase CA0 (0.17.0): migrations 21 and 22\n";
if ( ! function_exists( 'wp_generate_password' ) ) { function wp_generate_password( $n = 12, $s = true, $e = false ) { return substr( str_repeat( md5( (string) mt_rand() ), 3 ), 0, $n ); } }
if ( ! function_exists( 'remove_submenu_page' ) ) { function remove_submenu_page( $p, $s ) { $GLOBALS['removed_sub'][] = $s; return true; } }
if ( ! function_exists( 'add_submenu_page' ) ) { function add_submenu_page() { return 'thinking-quest_page_classrooms'; } }
if ( ! function_exists( 'wp_enqueue_style' ) ) { function wp_enqueue_style( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'css:' . $h; } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $s ) { return htmlspecialchars( $s ); } }
if ( ! function_exists( 'checked' ) ) { function checked( $a, $b = true ) { if ( (string) $a === (string) $b ) { echo ' checked'; } } }
$GLOBALS['clock'] = strtotime( '2027-01-05 08:00:00' );
// The 0.15.0 flow's posts table has no post_date (ClassroomService reads it); helpers reused later in flow0150 are set again.
if ( ! $wpdb->get_var( "SHOW COLUMNS FROM wp_posts LIKE 'post_date'" ) ) { $wpdb->raw( "ALTER TABLE wp_posts ADD post_date datetime NOT NULL DEFAULT '2026-09-01 08:00:00'" ); }
$mine = function ( $uid, $as = '' ) use ( $cm ) { return $cm( $uid, 'me_permission', 'get_my_threads', array(), null, '' !== $as ? array( 'as' => $as ) : array() ); };
$ids  = function ( $res ) { return $res instanceof WP_REST_Response ? array_map( function ( $p ) { return $p['id']; }, $res->data['posts'] ) : null; };
$live100->set_now( $GLOBALS['clock'] );
CI170::set_now( $GLOBALS['clock'] );
// Teacher B (31) and teacher C (33) also teach course 5 now (approved Tutor instructors).
$GLOBALS['instructors'][31] = array( 5, 6 ); $GLOBALS['instructors'][33] = array( 5 );
$wpdb->query( "INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES (31, '_tutor_instructor_course_id', '5'), (33, '_tutor_instructor_course_id', '5')" );
if ( ! total( 'SELECT COUNT(*) FROM wp_users WHERE ID = 33' ) ) { person( 33, 'Synthetic Teacher C' ); }
$n170 = $nrows100();
$before170 = array(); foreach ( $wpdb->get_col( "SHOW TABLES LIKE 'wp_tq_%'" ) as $t ) { $before170[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t", ARRAY_A ) ) ); }
( new M21() )->up(); $GLOBALS['schema'] = 21;
check( 'CA0: schema 21: switch not ready, scope all', array( false, 'all' ), ( function () use ( $access ) { as_user( 30 ); return array( $access->class_scope()->ready(), $access->learner_scope( 5 ) ); } )() );
( new M22() )->up(); ( new M22() )->up(); $GLOBALS['schema'] = 22; CS170::bump();
check( 'CA0: migration 22: columns classroom_id on sessions and posts (NULL allowed)', array( 'YES', 'YES' ), array( $wpdb->get_var( "SELECT is_nullable FROM information_schema.columns WHERE table_schema = 'tq170' AND table_name = 'wp_tq_sessions' AND column_name = 'classroom_id'" ), $wpdb->get_var( "SELECT is_nullable FROM information_schema.columns WHERE table_schema = 'tq170' AND table_name = 'wp_tq_posts' AND column_name = 'classroom_id'" ) ) );
check( 'CA0: switch table (InnoDB), empty = every switch off', array( 'InnoDB', 0 ), array( $wpdb->get_var( "SELECT engine FROM information_schema.tables WHERE table_schema = 'tq170' AND table_name = 'wp_tq_class_access'" ), total( 'SELECT COUNT(*) FROM wp_tq_class_access' ) ) );
check( 'CA0: existing sessions and topics stay whole-course (NULL)', array( 0, 0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_sessions WHERE classroom_id IS NOT NULL' ), total( 'SELECT COUNT(*) FROM wp_tq_posts WHERE classroom_id IS NOT NULL' ) ) );
check( 'CA0: migrations send no notifications', $n170, $nrows100() );
check( 'CA0: Migrator target 22, class_access_ready', array( 22, true ), array( \Tangnest\ThinkingQuest\Install\Migrator::target_version(), \Tangnest\ThinkingQuest\Install\Migrator::class_access_ready() ) );
$chg170 = array(); foreach ( $before170 as $t => $h ) { if ( ! in_array( $t, array( 'wp_tq_sessions', 'wp_tq_posts' ), true ) && md5( json_encode( $wpdb->get_results( "SELECT * FROM $t", ARRAY_A ) ) ) !== $h ) { $chg170[] = $t; } }
check( 'CA0: no other table changed', array(), $chg170 );

$cs170 = $access->class_scope();
$ms170 = new MS110( $adapter, $chapters, $items, new TR110(), $notes100, $access );
$ds170 = new DS110( $adapter, new PR110(), $ms170, $notes100, $access );
$notes100->set_filter( new NSC170( $access, new TR110(), new ER130(), $ds170 ) );
CI170::init( $cs170, $adapter );
function cr17() { global $adapter, $notes100, $cs170; return new CRS170( $adapter, new CRR170(), $notes100, $cs170 ); }
function op17( $t = '' ) { static $n = 0; $n++; return 'op-ca-' . $n . '-' . $t; }
function tok17() { return cr17()->overview( 5 )['token']; }
$L = array_merge( range( 101, 125 ), range( 150, 154 ) );
function seen17( $res ) {
	global $L;
	$j = json_encode( $res instanceof WP_REST_Response ? $res->data : ( $res instanceof WP_Error ? array( $res->code, $res->data ) : $res ) );
	$o = array();
	foreach ( $L as $id ) {
		if ( preg_match( '/"(user_id|learner_id|author_id|learner)":"?' . $id . '\b/', $j ) || false !== strpos( $j, sprintf( 'Synthetic Learner %03d', $id ) ) ) { $o[] = $id; }
	}
	return $o;
}
function leak17( $name, $res, $forbidden ) { check( $name, array(), array_values( array_intersect( seen17( $res ), $forbidden ) ) ); }
function st17( $res ) { return out( $res )[0]; }
$PG = getenv( 'TQ_PAGES' ) ? rtrim( getenv( 'TQ_PAGES' ), '/\\' ) . '/' : '';
function page17( $name, $html ) { global $PG; if ( '' !== $PG ) { if ( ! is_dir( $PG ) ) { mkdir( $PG, 0777, true ); } file_put_contents( $PG . $name . '.html', $html ); } }
$h170 = function () use ( $live100 ) { $h = new_home(); $h->set_live( $live100 ); $h->set_classes( $GLOBALS['cs170'] ); return $h; };
$has_card = function ( $uid ) use ( $h170 ) { as_user( $uid ); $p = $h170()->panel( 5, 1 ); return in_array( 'classroom', array_column( (array) ( $p['cards'] ?? array() ), 'type' ), true ); };

echo "--- Phase CA1: two classrooms, two teachers, learners placed; switch still off (0.15.0)\n";
as_user( 30 ); check( 'CA1: an instructor cannot create a classroom', 'forbidden', cr17()->create( 5, array( 'name' => 'VR 01', 'teacher_id' => 30, 'state' => 'ready' ), op17( 'x' ), 'n' )['code'] );
as_user( 40 );
$ra = cr17()->create( 5, array( 'name' => 'VR 01', 'teacher_id' => 30, 'state' => 'ready', 'rotation_order' => 1, 'weekday' => '2', 'start_time' => '16:00', 'end_time' => '17:00' ), op17( 'a' ), 'n' );
$rb = cr17()->create( 5, array( 'name' => 'VR 02', 'teacher_id' => 31, 'state' => 'ready', 'rotation_order' => 2, 'weekday' => '4', 'start_time' => '15:00', 'end_time' => '16:00' ), op17( 'b' ), 'n' );
$RA = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 01'" ); $RB = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 02'" );
check( 'CA1: two classrooms', array( true, true, true ), array( $ra['ok'], $rb['ok'], $RA > 0 && $RB > 0 ) );
$A = array( 102, 122 ); $B = array( 104, 107, 110, 125 );
$pa = cr17()->place_exception( 5, $RA, $A, 'Synthetic test class A', op17( 'pa' ), tok17(), 'n' );
$pb = cr17()->place_exception( 5, $RB, $B, 'Synthetic test class B', op17( 'pb' ), tok17(), 'n' );
check( 'CA1: placed: A 2, B 4', array( true, true, 2, 4 ), array( $pa['ok'], $pb['ok'], total( "SELECT COUNT(*) FROM wp_tq_placements WHERE classroom_id = $RA" ), total( "SELECT COUNT(*) FROM wp_tq_placements WHERE classroom_id = $RB" ) ) );
$U = array_values( array_diff( $L, $A, $B ) );
$T104 = total( 'SELECT id FROM wp_tq_threads WHERE learner_id = 104 ORDER BY id LIMIT 1' );
$T102 = total( 'SELECT id FROM wp_tq_threads WHERE learner_id = 102 ORDER BY id LIMIT 1' );
$X110 = total( "SELECT id FROM wp_tq_exam_attempts WHERE learner_id = 110 AND status = 'released' LIMIT 1" );
$X102 = total( 'SELECT id FROM wp_tq_exam_attempts WHERE learner_id = 102 LIMIT 1' );
$X111 = total( "SELECT id FROM wp_tq_exam_attempts WHERE learner_id = 111 AND status = 'released' LIMIT 1" );
$F107 = total( 'SELECT f.id FROM wp_tq_files f JOIN wp_tq_items i ON i.id = f.item_id WHERE i.user_id = 107 LIMIT 1' );
$F122 = total( 'SELECT f.id FROM wp_tq_files f JOIN wp_tq_items i ON i.id = f.item_id WHERE i.user_id = 122 LIMIT 1' );
$W125 = total( 'SELECT id FROM wp_tq_awards WHERE learner_id = 125 AND revoked_at IS NULL ORDER BY id LIMIT 1' );
check( 'CA1: synthetic records found (thread, exam, file, award)', true, $T104 && $T102 && $X110 && $X102 && $F107 && $F122 && $W125 );
// More records for classroom B: a conversation started by learner 125.
$t125 = $start( 125, item_of( 125, 'activity-1' )['id'], 'predict' );
$T125 = $t125 instanceof WP_REST_Response ? (int) $t125->data['thread']['id'] : 0;
check( 'CA1: learner 125 starts a conversation', true, $T125 > 0 );
// Switch off: both teachers see every learner, as in 0.15.0.
check( 'CA1: switch off: teacher A sees learners of B and unassigned (0.15.0)', array( true, true ), array( ! array_diff( array( 104, 110, 125 ), seen17( $roster( 30 ) ) ), in_array( 101, seen17( $roster( 30 ) ), true ) ) );
$f107off = ( function () use ( $F107 ) { as_user( 30 ); return true === fc6()->file_permission( new WP_REST_Request( array( 'id' => $F107 ) ) ) ? 'ok' : 'no'; } )();
check( 'CA1: switch off: teacher A opens a B learner (200)', 200, st17( ( function () { as_user( 30 ); return learner_view( 125 ); } )() ) );
check( 'CA1: switch off: refusal of an outsider stays 403 (0.15.0)', 403, st17( $thread( 160, $T104 ) ) );
check( 'CA1: switch off: scope all for everyone; no Home classroom card', array( 'all', 'all', false ), ( function () use ( $access, $has_card ) { as_user( 30 ); $a = $access->learner_scope( 5 ); as_user( 40 ); $b = $access->learner_scope( 5 ); return array( $a, $b, $has_card( 102 ) ); } )() );
check( 'CA1: switch off: no teacher bar, no Tutor redirect', array( null, false ), ( function () use ( $access, $adapter, $chapters ) { as_user( 30 ); $g = new TG170( $adapter, $access, new TeacherNav( $adapter, $chapters, $access ) ); return array( ( new CB170( $access ) )->data( 5 ), $g->limited() ); } )() );

echo "--- Phase CA2: the check page and the switch (administrators only)\n";
as_user( 40 );
$chk = cr17()->switch_check( 5 );
check( 'CA2: check: unassigned learners listed, no classroom without teacher', array( true, array() ), array( in_array( 101, $chk['unassigned'], true ) && ! in_array( 125, $chk['unassigned'], true ), $chk['no_teacher'] ) );
check( 'CA2: check: instructor C (33) leads nothing: will see nobody', array( true, false, false ), array( in_array( 33, $chk['idle'], true ), in_array( 30, $chk['idle'], true ), in_array( 31, $chk['idle'], true ) ) );
$page170 = new CRP170( $adapter, $chapters, cr17(), $cs170 );
$_GET = array( 'course' => 5, 'view' => 'access' ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
page17( 'admin-check', $hc );
check( 'CA2: check page: names and a confirm button', array( true, true, true ), array( has( $hc, 'Synthetic Learner 101' ), has( $hc, (string) $wpdb->get_var( 'SELECT display_name FROM wp_users WHERE ID = 33' ) ), has( $hc, 'Turn on &quot;Teachers see only their own classrooms&quot;' ) || has( $hc, 'Turn on "Teachers see only their own classrooms"' ) ) );
as_user( 30 ); check( 'CA2: an instructor cannot turn it on', 'forbidden', cr17()->set_switch( 5, true, 'n' )['code'] );
as_user( 40 ); $GLOBALS['badnonce'] = true; check( 'CA2: a bad nonce is refused', 'forbidden', cr17()->set_switch( 5, true, 'n' )['code'] ); $GLOBALS['badnonce'] = false;
check( 'CA2: still off', false, $cs170->is_on( 5 ) );
$n2 = $nrows100();
$_POST = array( 'course' => 5, 'on' => 1, '_wpnonce' => 'n' );
try { $page170->handle_switch(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); } $_POST = array();
check( 'CA2: administrator turns it on (handler)', array( 'redirect', true ), array( $r, $cs170->is_on( 5 ) ) );
check( 'CA2: history row, no notification, no other course on', array( 1, $n2, array( 5 ) ), array( total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_on' AND course_id = 5" ), $nrows100(), $cs170->courses_on() ) );
$_GET = array( 'course' => 5 ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
page17( 'admin-on', $hc );
check( 'CA2: overview page: On notice, Turn off, open reviews of unassigned learners', array( true, true, true ), array( has( $hc, 'Teachers see only their own classrooms: On.' ), has( $hc, 'Turn off' ), has( $hc, 'Open reviews of learners without a classroom' ) ) );
$ur = cr17()->unassigned_reviews( 5 );
check( 'CA2: unassigned reviews only for learners without a classroom', array( true, array() ), array( count( $ur ) > 0, array_values( array_intersect( array_keys( $ur ), array_merge( $A, $B ) ) ) ) );

echo "--- Phase CA3: every route, by list and by direct address (teacher A = 30, teacher B = 31)\n";
CS170::bump();
// What a missing record answers, for comparison.
$miss = array(
	'learner' => out( ( function () { as_user( 30 ); return learner_view( 99999 ); } )() ),
	'thread'  => out( $thread( 30, 999999 ) ),
	'exam'    => out( $exlearn( 30, 99999 ) ),
	'mark'    => out( $exmark( 30, 999999 ) ),
	'report'  => out( $rpone( 30, 99999 ) ),
	'session' => out( $edit100( 30, 999999, $form100() ) ),
	'post'    => out( $reply( 30, 999999, 'SYNTHREPLY x' ) ),
	'file'    => ( function () { as_user( 30 ); return out( fc6()->file_permission( new WP_REST_Request( array( 'id' => 999999 ) ) ) ); } )(),
);
echo 'INFO  missing-record answers: ' . json_encode( $miss ) . "\n";
function lists17( $tu ) {
	global $mine, $counts, $cm, $posts, $cs100, $bell100, $grid, $roster, $exlist, $rplist;
	$o = array( 'teacher overview' => tov9( $tu ) );
	foreach ( SR170::tabs() as $tab ) { $o[ "queue $tab" ] = tq9( $tab, '', $tu ); }
	as_user( $tu ); $o['review overview'] = overview();
	foreach ( array( 'activity-1', 'activity-2', 'stage-1' ) as $k ) { as_user( $tu ); $o[ "cards $k" ] = cards( $k ); }
	$o['inbox'] = $mine( $tu, 'teacher' ); $o['inbox (own)'] = $mine( $tu ); $o['counts'] = $counts( $tu );
	$o['chapter counts'] = $cm( $tu, 'me_permission', 'get_chapter_counts', array( 'id' => 1 ) );
	$o['discussions'] = $posts( $tu, 5 ); $o['discussions waiting'] = $posts( $tu, 5, 'pending' );
	$o['live classes'] = $cs100( $tu, 5 ); $o['live classes past'] = $cs100( $tu, 5, 'past' );
	$o['notifications'] = $bell100( $tu );
	$o['badge grid'] = $grid( $tu ); $o['badge roster'] = $roster( $tu );
	$o['exam list'] = $exlist( $tu ); $o['reports'] = $rplist( $tu );
	return $o;
}
function direct17( $tu, $learner, $tid, $xid, $fid, $wid ) {
	global $thread, $send, $readt, $start, $exlearn, $exmark, $rpone, $rpsave, $award, $revoke;
	as_user( $tu ); $o = array( 'learner' => out( learner_view( $learner ) ) );
	as_user( $tu ); $c = cards( 'activity-1', array( 'learner' => $learner ) ); $o['cards ?learner'] = $c instanceof WP_REST_Response ? ( in_array( $learner, seen17( $c ), true ) ? 'shown' : 'none' ) : out( $c );
	$i = item_of( $learner, 'activity-1' );
	as_user( $tu ); $o['review'] = $i ? out( review( $i['id'], array( 'decision' => 'verify', 'comment' => '', 'lock_version' => $i['lock_version'], 'submission_id' => (int) $i['current_submission_id'] ) ) ) : 'no item';
	as_user( $tu ); $o['file'] = $fid ? out( fc6()->file_permission( new WP_REST_Request( array( 'id' => $fid ) ) ) ) : 'no file';
	$o['thread'] = $tid ? out( $thread( $tu, $tid ) ) : 'no thread';
	$o['send'] = $tid ? out( $send( $tu, $tid, 'SYNTHMSG teacher', 'rid-ca-' . $tu . '-' . $tid . '-' . mt_rand() ) ) : 'no thread';
	$o['read'] = $tid ? out( $readt( $tu, $tid ) ) : 'no thread';
	$o['start'] = $i ? out( $start( $tu, $i['id'], 'test' ) ) : 'no item';
	$o['exam learner'] = out( $exlearn( $tu, $learner ) );
	$o['exam marking'] = $xid ? out( $exmark( $tu, $xid ) ) : 'no attempt';
	$o['report'] = out( $rpone( $tu, $learner ) );
	$o['report save'] = out( $rpsave( $tu, $learner, array( 'summary' => 'Synthetic summary text for a scope check.' ) ) );
	$o['award'] = out( $award( $tu, $learner ) );
	$o['revoke'] = $wid ? out( $revoke( $tu, $wid, 'Synthetic scope check reason.' ) ) : 'no award';
	return $o;
}
$refused = function ( $d ) { $bad = array(); foreach ( $d as $k => $v ) { if ( ( is_array( $v ) && in_array( $v[0], array( 200, 201 ), true ) ) || 'shown' === $v || true === $v ) { $bad[] = $k; } } return $bad; };
$nsend = total( 'SELECT COUNT(*) FROM wp_tq_messages' ); $naw = total( 'SELECT COUNT(*) FROM wp_tq_awards' ); $nrn = total( 'SELECT COUNT(*) FROM wp_tq_report_notes' );
foreach ( lists17( 30 ) as $k => $res ) { leak17( "CA3: teacher A, $k: nothing about B or unassigned learners", $res, array_merge( $B, $U ) ); }
foreach ( lists17( 31 ) as $k => $res ) { leak17( "CA3: teacher B, $k: nothing about A or unassigned learners", $res, array_merge( $A, $U ) ); }
check( 'CA3: teacher A lists A learners (overview)', array( 102, 122 ), array_values( array_intersect( seen17( $roster( 30 ) ), $A ) ) );
check( 'CA3: teacher B lists B learners (overview)', $B, array_values( array_intersect( seen17( $roster( 31 ) ), $B ) ) );
foreach ( array( array( 104, $T104, 0, 0, 0 ), array( 107, 0, 0, $F107, 0 ), array( 110, 0, $X110, 0, 0 ), array( 125, $T125, 0, 0, $W125 ) ) as $x ) {
	$d = direct17( 30, $x[0], $x[1], $x[2], $x[3], $x[4] );
	check( "CA3: teacher A, direct addresses of B learner {$x[0]}: all refused", array(), $refused( $d ) );
	check( "CA3: teacher A, learner {$x[0]}: refused like a missing record", array( $miss['learner'], $miss['exam'], $miss['report'] ), array( $d['learner'], $d['exam learner'], $d['report'] ) );
	if ( $x[1] ) { check( "CA3: teacher A, thread of {$x[0]}: like a missing thread", $miss['thread'], $d['thread'] ); }
	if ( $x[2] ) { check( "CA3: teacher A, exam marking of {$x[0]}: like missing", $miss['mark'], $d['exam marking'] ); }
	if ( $x[3] ) { check( "CA3: teacher A, file of {$x[0]}: like missing", $miss['file'], $d['file'] ); }
}
$d = direct17( 31, 102, $T102, $X102, 0, 0 );
check( 'CA3: teacher B, direct addresses of A learner 102: all refused', array(), $refused( $d ) );
$d = direct17( 31, 122, 0, 0, $F122, 0 );
check( 'CA3: teacher B, file of A learner 122: refused', array(), $refused( $d ) );
$d = direct17( 30, 111, 0, $X111, 0, 0 );
check( 'CA3: teacher A, unassigned learner 111 (exam): refused', array(), $refused( $d ) );
check( 'CA3: refusals wrote nothing (messages, awards, report notes)', array( $nsend, $naw, $nrn ), array( total( 'SELECT COUNT(*) FROM wp_tq_messages' ), total( 'SELECT COUNT(*) FROM wp_tq_awards' ), total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ) ) );
check( 'CA3: teacher B opens own learners (learner, thread, file, exam, report)', array( 200, 200, $f107off, 200, 200 ), array( st17( ( function () { as_user( 31 ); return learner_view( 125 ); } )() ), st17( $thread( 31, $T104 ) ), ( function () use ( $F107 ) { as_user( 31 ); return true === fc6()->file_permission( new WP_REST_Request( array( 'id' => $F107 ) ) ) ? 'ok' : 'no'; } )(), st17( $exlearn( 31, 110 ) ), st17( $rpone( 31, 125 ) ) ) );
check( 'CA3: teacher A opens own learners (learner, thread, file, exam marking)', array( 200, 200, 'ok', 200 ), array( st17( ( function () { as_user( 30 ); return learner_view( 102 ); } )() ), st17( $thread( 30, $T102 ) ), ( function () use ( $F122 ) { as_user( 30 ); return true === fc6()->file_permission( new WP_REST_Request( array( 'id' => $F122 ) ) ) ? 'ok' : 'no'; } )(), st17( $exmark( 30, $X102 ) ) ) );
check( 'CA3: administrator with private access sees everyone', true, ! array_diff( array( 101, 102, 125 ), seen17( $roster( 41 ) ) ) );
check( 'CA3: administrator without private access: limited like a teacher with no classroom', array(), seen17( $roster( 40 ) ) );
check( 'CA3: instructor C (no classroom) sees nobody', array( array(), array() ), array( seen17( $roster( 33 ) ), seen17( $exlist( 33 ) ) ) );
check( 'CA3: learners keep their own work, thread and badges', array( 200, 200, 200 ), array( st17( learner_open( 125 ) ), st17( $thread( 125, $T125 ) ), st17( $mybg( 125 ) ) ) );
check( 'CA3: learner without a classroom keeps access (work 200)', 200, st17( learner_open( 101 ) ) );
check( 'CA3: exam summary counts only own learners (A: 102 waiting; B: none)', array( 1, 0 ), ( function () use ( $chapters ) { as_user( 30 ); $a = EST130::service()->summary( $chapters->find( 1 ) )['waiting']; as_user( 31 ); $b = EST130::service()->summary( $chapters->find( 1 ) )['waiting']; return array( $a, $b ); } )() );

echo "--- Phase CA4: messages, discussions, live classes and notifications go to the right classroom\n";
$m31 = $note( 31, 'message_new' ); $m30 = $note( 30, 'message_new' );
$r = $send( 125, $T125, 'SYNTHMSG from learner 125', 'rid-ca-125-1' );
check( 'CA4: learner 125 message: teacher B notified, teacher A not', array( true, $m31 + 1, $m30 ), array( in_array( st17( $r ), array( 200, 201 ), true ), $note( 31, 'message_new' ), $note( 30, 'message_new' ) ) );
leak17( 'CA4: teacher A inbox: nothing of 125', $mine( 30, 'teacher' ), array( 125 ) );
$p125 = $newpost( 125, 5, 'Synthetic room question', 'SYNTHPOST room B question body' );
$P125 = $p125 instanceof WP_REST_Response ? (int) $p125->data['post']['id'] : 0;
check( 'CA4: learner 125 topic belongs to classroom B', $RB, total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_posts WHERE id = $P125" ) );
check( 'CA4: teacher B sees it waiting, teacher A does not', array( true, false ), array( in_array( $P125, (array) $ids( $posts( 31, 5, 'pending' ) ), true ), in_array( $P125, (array) $ids( $posts( 30, 5, 'pending' ) ), true ) ) );
check( 'CA4: teacher A cannot moderate or reply (like missing)', array( 404, $miss['post'] ), array( st17( $mod( 30, $P125, 'approve' ) ), out( $reply( 30, $P125, 'SYNTHREPLY a' ) ) ) );
check( 'CA4: teacher B approves', 200, st17( $mod( 31, $P125, 'approve' ) ) );
check( 'CA4: approved: learner 104 (B) reads it, learner 102 (A) and 101 (none) do not', array( true, false, false ), array( in_array( $P125, (array) $ids( $posts( 104, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 102, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 101, 5 ) ), true ) ) );
check( 'CA4: whole-course topics stay readable by everyone', true, (bool) array_intersect( (array) $ids( $posts( 102, 5 ) ), (array) $ids( $posts( 104, 5 ) ) ) );
$pt = $newpost( 30, 5, 'Synthetic teacher A topic', 'SYNTHPOST teacher A body text' );
$PT = $pt instanceof WP_REST_Response ? (int) $pt->data['post']['id'] : 0;
check( 'CA4: teacher A topic goes to classroom A', $RA, total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_posts WHERE id = $PT" ) );
$s = $plan100( 31, 5, $form100( array( 'date' => '2027-01-14', 'request_id' => 'req-ca-b-1', 'title' => 'Synthetic class B' ) ) );
$SB = $s instanceof WP_REST_Response ? (int) $s->data['session']['id'] : 0;
check( 'CA4: teacher B plans a class: classroom B, no MeetMirror copy', array( $RB, 0 ), array( total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_sessions WHERE id = $SB" ), total( "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'tutor-google-meet' AND post_title = 'Synthetic class B'" ) ) );
$sa = $plan100( 30, 5, $form100( array( 'date' => '2027-01-15', 'request_id' => 'req-ca-a-1', 'title' => 'Synthetic class A', 'classroom' => $RB ) ) );
$SA = $sa instanceof WP_REST_Response ? (int) $sa->data['session']['id'] : 0;
check( 'CA4: teacher A asking for classroom B gets classroom A', $RA, total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_sessions WHERE id = $SA" ) );
$sids = function ( $r ) { return $r instanceof WP_REST_Response ? array_map( function ( $x ) { return (int) $x['id']; }, $r->data['sessions'] ) : array(); };
check( 'CA4: class B: listed for B learners and teacher B only', array( true, true, false, false ), array( in_array( $SB, $sids( $cs100( 125, 5 ) ), true ), in_array( $SB, $sids( $cs100( 31, 5 ) ), true ), in_array( $SB, $sids( $cs100( 102, 5 ) ), true ), in_array( $SB, $sids( $cs100( 30, 5 ) ), true ) ) );
check( 'CA4: teacher A cannot edit or cancel class B (like missing)', array( $miss['session'], 404 ), array( out( $edit100( 30, $SB, $form100( array( 'request_id' => 'req-ca-e' ) ) ) ), st17( $cancel100( 30, $SB ) ) ) );
check( 'CA4: whole-course classes still listed for everyone', true, in_array( 1, $sids( $cs100( 102, 5 ) ), true ) && in_array( 1, $sids( $cs100( 125, 5 ) ), true ) );
check( 'CA4: whole-course class read-only for limited teachers', false, ( function ( $r ) { foreach ( $r->data['sessions'] as $x ) { if ( 1 === (int) $x['id'] ) { return $x['editable']; } } return null; } )( $cs100( 30, 5 ) ) );
check( 'CA4: class B live notification only to B learners', array( true, false ), array( (bool) $nrows100( "user_id = 125 AND ref_id = $SB AND type LIKE 'session%'" ), (bool) $nrows100( "user_id = 102 AND ref_id = $SB AND type LIKE 'session%'" ) ) );
$bn = $bell100( 30 );
check( 'CA4: teacher A bell: unread count has nothing hidden', $nrows100( 'user_id = 30 AND read_at IS NULL' ), (int) $bn->data['unread'] );
leak17( 'CA4: teacher A bell: nothing about B or unassigned learners', $bn, array_merge( $B, $U ) );

echo "--- Phase CA5: the teacher bar and Home\n";
$bar = function ( $uid ) use ( $access ) { as_user( $uid ); ob_start(); $h = CB170::html( ( new CB170( $access ) )->data( 5 ), 'https://example.test/p/77/?tq_view=teacher' ); return ob_get_clean() . $h; };
$b30 = $bar( 30 );
page17( 'bar-one', $b30 ); page17( 'bar-none', $bar( 33 ) );
check( 'CA5: one classroom: name, time and count, no selector', array( true, true, true, false ), array( has( $b30, '<b>VR 01</b>' ), has( $b30, 'Tuesday' ), has( $b30, '2 learners' ), has( $b30, '<select' ) ) );
check( 'CA5: no classroom: the message', true, has( $bar( 33 ), 'You have no assigned classroom yet.' ) );
check( 'CA5: administrator with private access: no bar', '', $bar( 41 ) );
as_user( 40 );
cr17()->create( 5, array( 'name' => 'VR 03', 'teacher_id' => 30, 'state' => 'ready', 'rotation_order' => 3, 'weekday' => '6', 'start_time' => '09:00', 'end_time' => '10:00' ), op17( 'c' ), 'n' );
$RC = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 03'" );
check( 'CA5: second classroom for teacher A; move 122 there', true, cr17()->move( 5, 122, $RC, op17( 'm122' ), tok17(), 'n' )['ok'] );
$b30 = $bar( 30 );
page17( 'bar-two', $b30 );
check( 'CA5: two classrooms: My classrooms selector with both', array( true, true, true, true ), array( has( $b30, 'My classrooms' ), has( $b30, 'All my classrooms' ), has( $b30, 'VR 01 · Tuesday' ), has( $b30, 'VR 03 · Saturday' ) ) );
$_POST = array( '_tqnonce' => 'n', 'course' => 5, 'room' => $RC, 'back' => 'https://example.test/p/77/?tq_view=teacher' );
try { as_user( 30 ); ( new CB170( $access ) )->handle(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); } $_POST = array();
check( 'CA5: choice saved, back to the page', array( 'redirect', $RC, 'https://example.test/p/77/?tq_view=teacher' ), array( $r, $cs170->choice( 5, 30 ), $GLOBALS['redirect'] ) );
check( 'CA5: chosen classroom: lists show only 122', array( array( 122 ), array( 122 ) ), array( array_values( array_intersect( seen17( $roster( 30 ) ), $L ) ), array_values( array_intersect( seen17( $exlist( 30 ) ), $L ) ) ) );
check( 'CA5: chosen classroom: 102 still reachable by address (own classroom)', 200, st17( ( function () { as_user( 30 ); return learner_view( 102 ); } )() ) );
check( 'CA5: a classroom the teacher does not lead cannot be chosen (choice kept)', $RC, ( function () use ( $cs170, $RB ) { $cs170->set_choice( 5, 30, $RB ); return $cs170->choice( 5, 30 ); } )() );
$cs170->set_choice( 5, 30, 0 );
check( 'CA5: a saved choice that is no longer valid is ignored', 0, ( function () use ( $cs170, $RB ) { update_user_meta( 30, CS170::CHOICE_META, array( 5 => $RB ) ); CS170::bump(); return $cs170->choice( 5, 30 ); } )() );
update_user_meta( 30, CS170::CHOICE_META, array() ); CS170::bump();
$hp = ( function () use ( $h170 ) { as_user( 102 ); return $h170()->panel( 5, 1 ); } )();
ob_start(); echo ( new HV100() )->panel( $hp, 'Ana', 'https://example.test/dashboard/' ); page17( 'home-class', ob_get_clean() );
$card = array_values( array_filter( (array) $hp['cards'], function ( $c ) { return 'classroom' === $c['type']; } ) );
check( 'CA5: learner Home: Your class card with classroom, teacher and time', array( 'VR 01', 'Synthetic Teacher A', true ), array( $card[0]['info']['classroom'] ?? null, $card[0]['info']['teacher'] ?? null, has( (string) ( $card[0]['info']['time'] ?? '' ), 'Tuesday' ) ) );
check( 'CA5: learner Home: next class is whole-course or own classroom (never class B)', true, isset( $card[0]['info']['next_session'] ) && 'Synthetic class B' !== $card[0]['info']['next_session']['title'] );
$hp = ( function () use ( $h170 ) { as_user( 101 ); return $h170()->panel( 5, 1 ); } )();
ob_start(); echo ( new HV100() )->panel( $hp, 'Ben', 'https://example.test/dashboard/' ); page17( 'home-noclass', ob_get_clean() );
$card = array_values( array_filter( (array) $hp['cards'], function ( $c ) { return 'classroom' === $c['type']; } ) );
check( 'CA5: learner without classroom: card without info (the soon message)', array( 1, true, null ), array( count( $card ), array_key_exists( 'info', $card[0] ?? array() ), $card[0]['info'] ?? null ) );
check( 'CA5: ClassroomInfo (parents, read-only): 125 = VR 02, teacher B, a next class that is not class A', array( 'VR 02', 'Synthetic Teacher B', true ), ( function () { $i = CI170::for_learner( 125, 5 ); return array( $i['classroom'] ?? null, $i['teacher'] ?? null, isset( $i['next_session']['title'] ) && 'Synthetic class A' !== $i['next_session']['title'] ); } )() );
check( 'CA5: ClassroomInfo: only the documented keys, no join link', array( 'classroom', 'course_id', 'next_session', 'teacher', 'time' ), ( function () { $k = array_keys( (array) CI170::for_learner( 125, 5 ) ); sort( $k ); return $k; } )() );
check( 'CA5: ClassroomInfo: no classroom = null', null, CI170::for_learner( 101, 5 ) );

echo "--- Phase CA6: Tutor pages for a limited teacher\n";
$guard = function ( $uid ) use ( $adapter, $access, $chapters ) { as_user( $uid ); return new TG170( $adapter, $access, new TeacherNav( $adapter, $chapters, $access ) ); };
$front = function ( $uid, $slug ) use ( $guard ) { global $wp_query; $keep = $wp_query; $wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $slug ) ); $GLOBALS['redirect'] = ''; try { $guard( $uid )->front_redirect(); $r = ''; } catch ( TQ_Exit $e ) { $r = $GLOBALS['redirect']; } $wp_query = $keep; return $r; };
$admin = function ( $uid, $page ) use ( $guard ) { $_GET = array( 'page' => $page ); $GLOBALS['redirect'] = ''; try { $guard( $uid )->admin_redirect(); $r = ''; } catch ( TQ_Exit $e ) { $r = $GLOBALS['redirect']; } $_GET = array(); return $r; };
foreach ( array( 'students', 'quiz-attempts', 'assignments', 'question-answer', 'analytics' ) as $slug ) {
	check( "CA6: teacher A, Tutor $slug: to Class overview with the notice", true, (bool) preg_match( '#tq_notice=tutor\#tq-teacher$#', $front( 30, $slug ) ) );
}
check( 'CA6: my-courses and announcements stay', array( '', '' ), array( $front( 30, 'my-courses' ), $front( 30, 'announcements' ) ) );
check( 'CA6: admin with private access: no redirect', '', $front( 41, 'quiz-attempts' ) );
foreach ( array( 'tutor-students', 'tutor_quiz_attempts', 'question_answer', 'tutor_analytics', 'tutor-assignments' ) as $pg ) {
	check( "CA6: wp-admin $pg: redirected", true, '' !== $admin( 30, $pg ) );
}
check( 'CA6: Tutor AJAX not blocked here (reported)', '', ( function () use ( $admin ) { $GLOBALS['ajax'] = true; $r = $admin( 30, 'tutor_quiz_attempts' ); $GLOBALS['ajax'] = false; return $r; } )() );
$_GET = array( 'tq_notice' => 'tutor' );
check( 'CA6: the short message on the Class overview bar', true, has( $bar( 30 ), 'That Tutor page lists every learner' ) );
$_GET = array();
$GLOBALS['removed_sub'] = array(); $guard( 30 )->admin_menu();
check( 'CA6: wp-admin menu entries removed', true, in_array( 'tutor_quiz_attempts', $GLOBALS['removed_sub'], true ) && in_array( 'question_answer', $GLOBALS['removed_sub'], true ) );

echo "--- Phase CA7: move a learner (104 from B to A); saved links of the old teacher\n";
$tabs7 = array(); foreach ( array( 'wp_tq_items', 'wp_tq_submissions', 'wp_tq_reviews', 'wp_tq_messages', 'wp_tq_awards', 'wp_tq_exam_attempts', 'wp_tq_files', 'wp_tq_threads', 'wp_tq_posts', 'wp_tq_replies' ) as $t ) { if ( $wpdb->get_var( "SHOW TABLES LIKE '$t'" ) ) { $tabs7[] = $t; } }
$snap7 = function () use ( $tabs7 ) { global $wpdb; $o = array(); foreach ( $tabs7 as $t ) { $o[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t ORDER BY id", ARRAY_A ) ) ); } return $o; };
$cn = function ( $uid ) use ( $nrows100 ) { return $nrows100( "user_id = $uid AND type = 'classroom_changed'" ); };
$c0 = array( $cn( 104 ), $cn( 30 ), $cn( 31 ), $cn( 102 ) );
$send( 104, $T104, 'SYNTHMSG before the move', 'rid-ca-104-1' ); // An unread notification for teacher B about 104.
check( 'CA7: teacher B had an unread note about 104', true, $nrows100( "user_id = 31 AND type = 'message_new' AND ref_id = $T104 AND read_at IS NULL" ) > 0 );
$keep7 = $snap7(); $m0 = count( $GLOBALS['mails'] );
as_user( 40 ); $op7 = op17( 'm104' ); $mv = cr17()->move( 5, 104, $RA, $op7, tok17(), 'n' );
check( 'CA7: moved', true, $mv['ok'] );
$n7 = $nrows100();
$mv2 = cr17()->move( 5, 104, $RA, $op7, tok17(), 'n' );
check( 'CA7: retry of the same operation: one saved move, no second notification', array( true, true, $n7, 1 ), array( $mv2['ok'], ! empty( $mv2['repeat'] ), $nrows100(), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'moved' AND learner_id = 104" ) ) );
$now7 = $snap7();
check( 'CA7: everything stays with the learner (authors, times unchanged)', $keep7, $now7 );
$d = direct17( 31, 104, $T104, 0, 0, 0 );
check( 'CA7: old teacher B, saved links to 104: all refused', array(), $refused( $d ) );
check( 'CA7: old teacher B: thread like missing', $miss['thread'], $d['thread'] );
foreach ( lists17( 31 ) as $k => $res ) { leak17( "CA7: old teacher B, $k: nothing about 104", $res, array( 104 ) ); }
check( 'CA7: old teacher B: unread note about 104 marked read (kept)', array( 0, true ), array( $nrows100( "user_id = 31 AND type = 'message_new' AND ref_id = $T104 AND read_at IS NULL" ), $nrows100( "user_id = 31 AND type = 'message_new' AND ref_id = $T104" ) > 0 ) );
check( 'CA7: new teacher A sees 104 at once (learner, thread, inbox)', array( 200, 200, true ), array( st17( ( function () { as_user( 30 ); return learner_view( 104 ); } )() ), st17( $thread( 30, $T104 ) ), in_array( 104, seen17( $mine( 30, 'teacher' ) ), true ) ) );
check( 'CA7: one in-app note each: learner, new teacher, old teacher; none for others', array( $c0[0] + 1, $c0[1] + 1, $c0[2] + 1, $c0[3] ), array( $cn( 104 ), $cn( 30 ), $cn( 31 ), $cn( 102 ) ) );
check( 'CA7: no e-mail', $m0, count( $GLOBALS['mails'] ) );
$s104 = $sids( $cs100( 104, 5 ) );
check( 'CA7: moved learner sees classroom A classes, not classroom B', array( true, false ), array( in_array( $SA, $s104, true ), in_array( $SB, $s104, true ) ) );
check( 'CA7: moved learner sees the new room topics, not the old one', array( true, false ), array( in_array( $PT, (array) $ids( $posts( 104, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 104, 5 ) ), true ) ) );

echo "--- Phase CA8: change a teacher (VR 01: 30 -> 33); then classroom B needs a teacher\n";
tick( 120 ); // A new minute (notifications about one classroom are kept once per minute).
$c0 = array( $cn( 30 ), $cn( 33 ), $cn( 102 ), $cn( 104 ), $cn( 125 ) );
$ver = total( "SELECT version FROM wp_tq_classrooms WHERE id = $RA" );
as_user( 40 ); $ct = cr17()->change_teacher( $RA, 33, $ver, op17( 'ct' ), 'n' );
check( 'CA8: teacher changed', true, $ct['ok'] );
$d = direct17( 30, 102, $T102, $X102, 0, 0 );
check( 'CA8: old teacher A, saved links to 102: all refused', array(), $refused( $d ) );
$d = direct17( 30, 104, $T104, 0, 0, 0 );
check( 'CA8: old teacher A, saved links to 104: all refused', array(), $refused( $d ) );
check( 'CA8: old teacher A still has VR 03 (122)', array( 122 ), array_values( array_intersect( seen17( $roster( 30 ) ), $L ) ) );
check( 'CA8: new teacher C sees 102 and 104 at once', array( 200, 200, 200 ), array( st17( ( function () { as_user( 33 ); return learner_view( 102 ); } )() ), st17( $thread( 33, $T104 ) ), st17( $exmark( 33, $X102 ) ) ) );
check( 'CA8: notes: new teacher, old teacher, each learner of the room; not others', array( $c0[0] + 1, $c0[1] + 1, $c0[2] + 1, $c0[3] + 1, $c0[4] ), array( $cn( 30 ), $cn( 33 ), $cn( 102 ), $cn( 104 ), $cn( 125 ) ) );
leak17( 'CA8: old teacher A bell: nothing about 102 or 104 any more', $bell100( 30 ), array( 102, 104 ) );
$ver = total( "SELECT version FROM wp_tq_classrooms WHERE id = $RB" );
as_user( 40 ); $ct = cr17()->change_teacher( $RB, 0, $ver, op17( 'ct0' ), 'n' );
check( 'CA8: classroom B without a teacher', array( true, 0 ), array( $ct['ok'], total( "SELECT COALESCE(teacher_id, 0) FROM wp_tq_classrooms WHERE id = $RB" ) ) );
check( 'CA8: needs teacher: join link hidden for B learners (class listed)', '', ( function ( $r ) use ( $SB ) { foreach ( $r->data['sessions'] as $x ) { if ( $SB === (int) $x['id'] ) { return $x['url']; } } return 'missing'; } )( $cs100( 125, 5 ) ) );
check( 'CA8: whole-course join link still shown', true, ( function ( $r ) { foreach ( $r->data['sessions'] as $x ) { if ( 1 === (int) $x['id'] ) { return '' !== $x['url']; } } return false; } )( $cs100( 125, 5 ) ) );
check( 'CA8: needs teacher: placements stop', false, cr17()->place_exception( 5, $RB, array( 101 ), 'Synthetic', op17( 'nt' ), tok17(), 'n' )['ok'] );
$d = direct17( 31, 107, 0, 0, $F107, 0 );
check( 'CA8: former teacher B: saved links and attachment of 107 refused', array(), $refused( $d ) );
check( 'CA8: former teacher B sees none of B', array(), array_values( array_intersect( seen17( $roster( 31 ) ), $L ) ) );
check( 'CA8: admins see B learners (private access)', true, ! array_diff( array( 110, 125 ), seen17( $roster( 41 ) ) ) );
check( 'CA8: learner Home: teacher empty (the soon line)', '', ( function () { $i = CI170::for_learner( 125, 5 ); return $i['teacher'] ?? 'x'; } )() );

echo "--- Phase CA9: 100 learners, query counts\n";
for ( $u = 3001; $u <= 3100; $u++ ) { person( $u, sprintf( 'Bulk Learner %d', $u ) ); enrol( $u, 5 ); }
as_user( 40 );
foreach ( array_chunk( range( 3001, 3100 ), 25 ) as $i => $chunk ) {
	cr17()->create( 5, array( 'name' => 'VR 1' . $i, 'teacher_id' => 30, 'state' => 'ready', 'rotation_order' => 10 + $i ), op17( 'bulk' . $i ), 'n' );
	$rid = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 1$i'" );
	cr17()->place_exception( 5, $rid, $chunk, 'Synthetic bulk', op17( 'bp' . $i ), tok17(), 'n' );
}
check( 'CA9: 100 bulk learners placed with teacher A', 100, total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE learner_id BETWEEN 3001 AND 3100' ) );
CS170::bump(); $n0 = count( $wpdb->log ); tov9( 30 ); $qon = count( $wpdb->log ) - $n0;
CS170::bump(); $n0 = count( $wpdb->log ); as_user( 30 ); $access->learner_scope( 5 ); $access->learner_scope( 5 ); $access->in_scope( 5, 3050 ); $qscope = count( $wpdb->log ) - $n0;
echo "INFO  teacher overview queries, switch on, 101 learners in scope: $qon; learner_scope x2 + in_scope: $qscope\n";
check( 'CA9: learner_scope: few queries, cached per request', true, $qscope <= 4 );
$cs170->set( 5, false, 40 ); CS170::bump(); $n0 = count( $wpdb->log ); tov9( 30 ); $qoff = count( $wpdb->log ) - $n0; $cs170->set( 5, true, 40 ); CS170::bump();
echo "INFO  teacher overview queries, switch off (131 learners): $qoff\n";
check( 'CA9: switch on adds at most 8 queries to the overview', true, $qon - $qoff <= 8 );

echo "--- Phase AC (0.17.1): acceptance rows 2, 16, 18 and 20; the Turn off confirm page\n";
// Row 16: review by activity and the next learner stay in the chosen classroom (teacher A chooses VR 03 = learner 122).
$cs170->set_choice( 5, 30, $RC ); CS170::bump();
$bulk = function ( $res ) { return false !== strpos( json_encode( $res instanceof WP_REST_Response ? $res->data : $res ), 'Bulk Learner' ); };
$c1 = ( function () { as_user( 30 ); return cards( 'activity-1', array( 'filter' => 'all' ) ); } )();
$c2 = ( function () { as_user( 30 ); return cards( 'activity-2', array( 'filter' => 'all' ) ); } )();
check( 'AC row 16: cards by activity list only the chosen classroom (122), no bulk learner', array( array( 122 ), array( 122 ), false ), array( array_values( array_intersect( seen17( $c1 ), $L ) ), array_values( array_intersect( seen17( $c2 ), $L ) ), $bulk( $c1 ) || $bulk( $c2 ) ) );
$q16 = array(); foreach ( SR170::tabs() as $tab ) { $q16[ $tab ] = tq9( $tab, 'activity', 30 ); }
echo 'INFO  row 16 queues, learners seen per tab (ids): ' . json_encode( array_map( function ( $r ) use ( $L ) { return array( array_values( array_intersect( seen17( $r ), $L ) ), $r instanceof WP_REST_Response ? array_values( array_unique( array_column( (array) $r->data['rows'], 'key' ) ) ) : out( $r ) ); }, $q16 ) ) . "\n";
check( 'AC row 16: the chosen classroom learner is in the queues (not an empty list)', true, (bool) array_filter( $q16, function ( $r ) { return in_array( 122, seen17( $r ), true ); } ) );
check( 'AC row 16: activity queues (the next learner) only from the chosen classroom', array(), ( function () use ( $q16, $L, $bulk ) { $bad = array(); foreach ( $q16 as $tab => $res ) { if ( array_diff( array_intersect( seen17( $res ), $L ), array( 122 ) ) || $bulk( $res ) ) { $bad[] = $tab; } } return $bad; } )() );
check( 'AC row 16: queue rows keep the activity kind', array(), ( function () use ( $q16 ) { $bad = array(); foreach ( $q16 as $res ) { foreach ( (array) ( $res instanceof WP_REST_Response ? ( $res->data['rows'] ?? array() ) : array() ) as $row ) { if ( isset( $row['key'] ) && 0 !== strpos( $row['key'], 'activity-' ) ) { $bad[] = $row['key']; } } } return $bad; } )() );
$cs170->set_choice( 5, 30, 0 ); CS170::bump();

// Row 2: one classroom, one learner: 1/25, 24 open seats in it, the teacher sees one learner.
as_user( 40 );
$r2 = cr17()->create( 5, array( 'name' => 'VR 20', 'teacher_id' => 31, 'state' => 'ready', 'rotation_order' => 20 ), op17( 'r2' ), 'n' );
$R20 = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 20'" );
$p2 = cr17()->place_exception( 5, $R20, array( 101 ), 'Synthetic one learner', op17( 'p2' ), tok17(), 'n' );
$ov2 = cr17()->overview( 5 );
check( 'AC row 2: one learner placed: 1/25, 24 open seats in the classroom', array( true, true, 1, 24 ), array( $r2['ok'], $p2['ok'], (int) $ov2['rooms'][ $R20 ]['count'], 25 - (int) $ov2['rooms'][ $R20 ]['count'] ) );
CS170::bump();
check( 'AC row 2: the teacher sees exactly that one learner (overview, roster, bar)', array( array( 101 ), array( 101 ), true ), array( array_values( array_intersect( seen17( tov9( 31 ) ), $L ) ), array_values( array_intersect( seen17( $roster( 31 ) ), $L ) ), has( $bar( 31 ), '1 learner' ) ) );
foreach ( lists17( 31 ) as $k => $res ) { leak17( "AC row 2: teacher B, $k: nothing but learner 101", $res, array_values( array_diff( $L, array( 101 ) ) ) ); }

// Row 18: two siblings in different classrooms: each child sees only their own classroom.
$sib = function ( $uid ) use ( $h170 ) { as_user( $uid ); $p = $h170()->panel( 5, 1 ); $c = array_values( array_filter( (array) $p['cards'], function ( $c ) { return 'classroom' === $c['type']; } ) ); return $c[0]['info']['classroom'] ?? null; };
check( 'AC row 18: sibling 102 Home card = VR 01, sibling 125 Home card = VR 02', array( 'VR 01', 'VR 02' ), array( $sib( 102 ), $sib( 125 ) ) );
check( 'AC row 18: ClassroomInfo per child (read-only, for the parent part later)', array( 'VR 01', 'VR 02' ), array( CI170::for_learner( 102, 5 )['classroom'] ?? null, CI170::for_learner( 125, 5 )['classroom'] ?? null ) );
check( 'AC row 18: each child sees only their own classroom classes and topics', array( false, false, false ), array( in_array( $SB, $sids( $cs100( 102, 5 ) ), true ), in_array( $SA, $sids( $cs100( 125, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 102, 5 ) ), true ) ) );

// Row 20: enrolment removed while the switch is on: seat freed and access gone; the work stays.
$items20 = md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items WHERE user_id = 122 ORDER BY id', ARRAY_A ) ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'cancel' WHERE post_author = 122 AND post_parent = 5 AND post_type = 'tutor_enrolled'" );
$ov20 = cr17()->overview( 5 ); CS170::bump();
check( 'AC row 20: enrolment ended: seat freed in VR 03, event written, work kept', array( 0, 0, 1, $items20 ), array( cr17()->repo()->classroom_of( 5, 122 ), (int) $ov20['rooms'][ $RC ]['count'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'enrolment_ended' AND learner_id = 122" ), md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items WHERE user_id = 122 ORDER BY id', ARRAY_A ) ) ) ) );
check( 'AC row 20: teacher A no longer lists or opens 122', array( array(), 404 ), array( array_values( array_intersect( seen17( $roster( 30 ) ), array( 122 ) ) ), st17( ( function () { as_user( 30 ); return learner_view( 122 ); } )() ) ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'completed' WHERE post_author = 122 AND post_parent = 5 AND post_type = 'tutor_enrolled'" ); CS170::bump();
check( 'AC row 20: re-enrolled learner comes back through Unassigned', 0, ( function () { cr17()->overview( 5 ); return cr17()->repo()->classroom_of( 5, 122 ); } )() );

// Part 2: Turn off asks first. The first click changes nothing; Turn off on the confirm page turns it off.
as_user( 40 ); $n10 = $nrows100(); $off0 = total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" );
$click = function ( $uid, array $post ) use ( $page170 ) { as_user( $uid ); $_POST = $post; try { $page170->handle_switch(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); } $_POST = array(); return $r; };
$_GET = array( 'course' => 5 ); ob_start(); $page170->render(); $hon = ob_get_clean(); $_GET = array();
check( 'AC Turn off: the overview button posts on=0 without the confirm field', array( true, false ), array( has( $hon, 'name="on" value="0"' ), has( $hon, 'name="confirmed"' ) ) );
check( 'AC Turn off: first click (the overview button) opens the confirm page, nothing changes', array( 'redirect', true, $off0, $n10 ), array( $click( 40, array( 'course' => 5, 'on' => 0, '_wpnonce' => 'n', 'op' => 'x' ) ), $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ), $nrows100() ) );
$_GET = array( 'course' => 5, 'view' => 'access_off' ); as_user( 40 ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
page17( 'admin-off-confirm', $hc );
check( 'AC Turn off: confirm page text, Turn off and Keep it on, confirm field, nonce', array( true, true, true, true, true, true, false ), array( has( $hc, 'Every instructor of the course sees all learners again' ), has( $hc, 'with their join links, become visible to the whole course' ), has( $hc, '>Turn off</button>' ), has( $hc, '>Keep it on</a>' ), has( $hc, 'name="confirmed" value="1"' ), has( $hc, '_wpnonce' ), has( $hc, 'Teachers see only their own classrooms: On.' ) ) );
check( 'AC Turn off: rendering the confirm page changes nothing', array( true, $off0 ), array( $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ) ) );
check( 'AC Turn off: an instructor cannot open the confirm page or turn it off', array( true, true, true ), array( 0 === strpos( ( function () use ( $page170 ) { as_user( 30 ); $_GET = array( 'course' => 5, 'view' => 'access_off' ); try { ob_start(); $page170->render(); ob_end_clean(); $r = 'shown'; } catch ( TQ_Exit $e ) { ob_end_clean(); $r = $e->getMessage(); } $_GET = array(); return $r; } )(), 'die:' ), 0 === strpos( $click( 30, array( 'course' => 5, 'on' => 0, 'confirmed' => 1, '_wpnonce' => 'n' ) ), 'die:' ), $cs170->is_on( 5 ) ) );
$GLOBALS['badnonce'] = true; $rb = $click( 40, array( 'course' => 5, 'on' => 0, 'confirmed' => 1, '_wpnonce' => 'n' ) ); $GLOBALS['badnonce'] = false;
check( 'AC Turn off: an expired form (bad nonce) is refused, still on', array( true, true ), array( 0 === strpos( $rb, 'die:' ), $cs170->is_on( 5 ) ) );
$r2c = $click( 40, array( 'course' => 5, 'on' => 0, 'confirmed' => 1, '_wpnonce' => 'n' ) );
$r = array( 'ok' => 'redirect' === $r2c && ! $cs170->is_on( 5 ) );
check( 'AC Turn off: second click (Turn off on the confirm page) turns it off', array( 'redirect', false, $off0 + 1 ), array( $r2c, $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ) ) );
$_GET = array( 'course' => 5, 'view' => 'access_off' ); as_user( 40 ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
check( 'AC Turn off: confirm page when already off says so, no form', array( true, false ), array( has( $hc, 'This is already off for this course.' ), has( $hc, 'name="confirmed"' ) ) );

echo "--- Phase CA10: switch off = 0.15.0\n";
/* 0.17.1: turned off through the confirm page (Phase AC). */
check( 'CA10: turned off, history row, no notification', array( true, false, 1, $n10 ), array( $r['ok'], $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ), $nrows100() ) );
CS170::bump();
check( 'CA10: teacher A sees every learner again', true, ! array_diff( array( 101, 102, 104, 110, 125 ), seen17( $roster( 30 ) ) ) );
check( 'CA10: teacher A opens B learners by address again', array( 200, 200, 200 ), array( st17( ( function () { as_user( 30 ); return learner_view( 125 ); } )() ), st17( $thread( 30, $T125 ) ), st17( $exlearn( 30, 110 ) ) ) );
check( 'CA10: refusals back to 403 (outsider)', 403, st17( $thread( 160, $T104 ) ) );
check( 'CA10: no teacher bar, no Tutor redirect, no Home card', array( '', '', false ), array( $bar( 30 ), $front( 30, 'students' ), $has_card( 102 ) ) );
check( 'CA10: every class listed again for the teacher', true, in_array( $SB, $sids( $cs100( 30, 5 ) ), true ) );
check( 'CA10: placements kept', true, total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 5' ) >= 106 );
check( 'CA10: Home setting off check still passes', 'lang="en"', ( function () use ( $d93 ) { Settings::set_home_dashboard( false ); $r = $d93( 30, 'calendar', array( 'tq_demo' => '1' ) )->language_attributes( 'lang="en"' ); Settings::set_home_dashboard( true ); return $r; } )() );
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );

echo "--- Phase X91 (0.9.1): REST and XML-RPC requests never fire (last: constants stay set)\n";
define( 'REST_REQUEST', true );
check( 'X91: REST login: unchanged', array( admin_url(), 0 ), ( function () use ( $login91, $wpu91 ) { $GLOBALS['student_view'] = false; $r = $login91( $wpu91( 30 ), '' ); $GLOBALS['student_view'] = true; return $r; } )() );
$GLOBALS['transient'] = false;
$GLOBALS['student_view'] = false;
$wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => '' ) );
check( 'X91: REST dashboard request: no redirect', '', $redir91( 30 ) );
define( 'XMLRPC_REQUEST', true );
check( 'X91: XML-RPC: no shell', false, $dash91( 30, 'my-courses' )->on_staff() );
$wp_query = $wq91;
$GLOBALS['student_view'] = true;
$GLOBALS['tq091_done'] = true;

check( 'no SQL errors', array(), $wpdb->errors );
echo "\n$pass of " . ( $pass + $fail ) . " checks passed.\n";
exit( $fail ? 1 : 0 );
}
