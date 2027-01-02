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
		public static function is_instructor( $u = 0, $approved = true ) { if ( 32 === (int) $u ) { return ! $approved; } return in_array( (int) $u, array( 30, 31, 33, 34, 35 ), true ); }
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
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; } function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; } function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }
$GLOBALS['cron'] = array(); function wp_next_scheduled( $h ) { return $GLOBALS['cron'][ $h ] ?? false; } function wp_schedule_single_event( $t, $h ) { $GLOBALS['cron'][ $h ] = $t; return true; } function add_query_arg( $a, $u = '', $x = null ) { /* aqa84 */ if ( is_array( $a ) ) { return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . http_build_query( $a ); } $p = explode( '#', (string) $x, 2 ); return $p[0] . ( false === strpos( $p[0], '?' ) ? '?' : '&' ) . $a . '=' . $u . ( isset( $p[1] ) ? '#' . $p[1] : '' ); } function admin_url( $p = '' ) { return 'admin/' . $p; }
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

/* ---------------- 0.16.0: classrooms and placements (synthetic data, database tq160) ---------------- */
// Usage: php flow0160.php <plugin dir> [folder for rendered admin pages]
require __DIR__ . '/common0160.php';
use Tangnest\ThinkingQuest\Admin\ClassroomsPage;
use Tangnest\ThinkingQuest\Data\ClassroomRepository;
use Tangnest\ThinkingQuest\Domain\ClassroomService;
use Tangnest\ThinkingQuest\Domain\PlacementRules;
use Tangnest\ThinkingQuest\Install\Migrations\Migration021Classrooms;

$OUT = isset( $argv[2] ) ? rtrim( $argv[2], '/\\' ) . '/' : '';
$pass = 0; $fail = 0;
function check( $name, $exp, $got ) { global $pass, $fail; if ( $exp === $got ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name expected " . json_encode( $exp ) . ' got ' . json_encode( $got ) . "\n"; } }
function as_user( $uid ) { $GLOBALS['uid'] = $uid; }
function total( $sql ) { global $wpdb; return (int) $wpdb->get_var( $sql ); }

$wpdb->raw( 'DROP DATABASE IF EXISTS tq160' ); $wpdb->raw( 'CREATE DATABASE tq160 CHARACTER SET utf8mb4' ); $wpdb->raw( 'USE tq160' );
$wpdb->raw( 'CREATE TABLE wp_users (ID bigint unsigned NOT NULL PRIMARY KEY, display_name varchar(250) NOT NULL)' );
$wpdb->raw( "CREATE TABLE wp_posts (ID bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, post_author bigint unsigned NOT NULL DEFAULT 0, post_type varchar(20) NOT NULL, post_parent bigint unsigned NOT NULL DEFAULT 0, post_status varchar(20) NOT NULL, post_title varchar(200) NOT NULL DEFAULT '', post_date datetime NOT NULL DEFAULT '2026-01-01 00:00:00')" );
$wpdb->raw( 'CREATE TABLE wp_usermeta (umeta_id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id bigint unsigned NOT NULL, meta_key varchar(255), meta_value longtext)' );
$GLOBALS['clock'] = strtotime( '2027-01-10 08:00:00' );

echo "--- Phase M: migrations 1-20, then 21\n";
foreach ( Migrator::migrations() as $n => $class ) { if ( $n <= 20 ) { ( new $class() )->up(); } }
$GLOBALS['schema'] = 20;
foreach ( array( 5 => 'Synthetic Robotics Course', 6 => 'Other Synthetic Course', 7 => 'Small Synthetic Course', 8 => 'Race Synthetic Course', 9 => 'Picture Synthetic Course' ) as $id => $title ) {
	$wpdb->query( $wpdb->prepare( "INSERT INTO wp_posts (ID, post_type, post_status, post_title) VALUES (%d, 'courses', 'publish', %s)", $id, $title ) );
}
$wpdb->query( "INSERT INTO wp_posts (ID, post_type, post_parent, post_status, post_title) VALUES (77, 'lesson', 5, 'publish', 'Synthetic lesson')" );
$wpdb->query( 'UPDATE wp_tq_chapters SET tutor_course_id = 5, tutor_lesson_id = 77 WHERE id = 1' );
function person( $id, $name ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_users (ID, display_name) VALUES (%d, %s)', $id, $name ) ); }
function enrol( $uid, $course, $at, $status = 'completed' ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (post_author, post_type, post_parent, post_status, post_date) VALUES (%d, %s, %d, %s, %s)', $uid, 'tutor_enrolled', $course, $status, $at ) ); }
function at( $i ) { return gmdate( 'Y-m-d H:i:s', strtotime( '2026-09-01 08:00:00' ) + 60 * $i ); }
for ( $u = 1001; $u <= 1110; $u++ ) { person( $u, sprintf( 'Synthetic Learner %03d', $u - 1000 ) ); enrol( $u, 5, at( $u ) ); }
for ( $u = 6001; $u <= 6003; $u++ ) { person( $u, sprintf( 'Other Learner %d', $u - 6000 ) ); enrol( $u, 6, at( $u ) ); }
for ( $u = 7001; $u <= 7030; $u++ ) { person( $u, sprintf( 'Small Learner %02d', $u - 7000 ) ); enrol( $u, 7, at( $u ) ); }
for ( $u = 8001; $u <= 8040; $u++ ) { person( $u, sprintf( 'Race Learner %02d', $u - 8000 ) ); enrol( $u, 8, at( $u ) ); }
for ( $u = 9001; $u <= 9030; $u++ ) { person( $u, sprintf( 'Picture Learner %02d', $u - 9000 ) ); enrol( $u, 9, at( $u ) ); }
enrol( 1001, 8, at( 1 ) ); // Also in course 8: independent placements per course.
foreach ( array( 30 => 'Synthetic Teacher A', 31 => 'Synthetic Teacher B', 32 => 'Pending Applicant', 33 => 'Synthetic Teacher C', 34 => 'Synthetic Teacher D', 35 => 'Synthetic Teacher E', 40 => 'Synthetic Admin', 41 => 'Synthetic Admin Two', 50 => 'Synthetic Parent', 130 => 'Pending Learner' ) as $id => $n ) { person( $id, $n ); }
enrol( 30, 5, at( 0 ) ); enrol( 40, 5, at( 0 ) ); enrol( 50, 5, at( 0 ) ); enrol( 130, 5, at( 0 ), 'pending' );
$GLOBALS['roles'][50] = array( 'tangnest_parent' );
// Tutor links instructors to a course with user meta _tutor_instructor_course_id.
foreach ( $GLOBALS['instructors'] as $t => $cs ) { foreach ( $cs as $c ) { $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES (%d, %s, %s)', $t, '_tutor_instructor_course_id', (string) $c ) ); } }
function fake_item( $uid, $course, $key ) { global $wpdb; $wpdb->query( $wpdb->prepare( "INSERT INTO wp_tq_items (course_id, user_id, chapter_id, item_key, status, draft, created_at, updated_at) VALUES (%d, %d, 1, %s, 'submitted', '{}', %s, %s)", $course, $uid, $key, '2027-01-01 08:00:00', '2027-01-01 08:00:00' ) ); }
fake_item( 8001, 8, 'activity-1' ); fake_item( 8001, 8, 'activity-2' ); fake_item( 8002, 8, 'activity-1' );
$before = array(); foreach ( $wpdb->get_col( "SHOW TABLES LIKE 'wp_tq_%'" ) as $t ) { $before[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t", ARRAY_A ) ) ); }
( new Migration021Classrooms() )->up(); $GLOBALS['schema'] = 21;
check( 'M: three tables exist', 3, total( "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'tq160' AND table_name IN ('wp_tq_classrooms','wp_tq_placements','wp_tq_classroom_events')" ) );
check( 'M: all InnoDB', 3, total( "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'tq160' AND engine = 'InnoDB' AND table_name IN ('wp_tq_classrooms','wp_tq_placements','wp_tq_classroom_events')" ) );
$after = array(); foreach ( array_keys( $before ) as $t ) { $after[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t", ARRAY_A ) ) ); }
check( 'M: no existing table changed', $before, $after );
check( 'M: nobody placed, no event', array( 0, 0, 0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_classrooms' ), total( 'SELECT COUNT(*) FROM wp_tq_placements' ), total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ) ) );
( new Migration021Classrooms() )->up();
check( 'M: second run changes nothing', array( 3, 0 ), array( total( "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'tq160' AND table_name IN ('wp_tq_classrooms','wp_tq_placements','wp_tq_classroom_events')" ), total( 'SELECT COUNT(*) FROM wp_tq_placements' ) ) );
$keys = $wpdb->get_col( "SELECT index_name FROM information_schema.statistics WHERE table_schema = 'tq160' AND table_name = 'wp_tq_placements' AND non_unique = 0 GROUP BY index_name ORDER BY index_name" );
check( 'M: placements unique (course, learner)', array( 'course_learner', 'PRIMARY' ), $keys );
check( 'M: events unique (operation, type, learner)', 1, total( "SELECT COUNT(DISTINCT index_name) FROM information_schema.statistics WHERE table_schema = 'tq160' AND table_name = 'wp_tq_classroom_events' AND index_name = 'operation_type_learner' AND non_unique = 0" ) );
check( 'M: Migrator target 21, classrooms_ready', array( 21, true ), array( Migrator::target_version(), Migrator::classrooms_ready() ) );

echo "--- Phase P: only administrators, with a nonce\n";
function mk( $course, $name, $teacher, $state = 'ready', $order = 0, $extra = array(), $op = null ) {
	$r = cr_svc()->create( $course, array_merge( array( 'name' => $name, 'teacher_id' => $teacher, 'state' => $state, 'rotation_order' => $order ), $extra ), $op ?: cr_op( 'mk' ), 'n' );
	return $r;
}
as_user( 30 ); check( 'P: an instructor cannot create a classroom', array( false, 'forbidden' ), array_values( array_intersect_key( mk( 5, 'VR 01', 30 ), array( 'ok' => 1, 'code' => 1 ) ) ) );
as_user( 0 ); check( 'P: a guest cannot', 'forbidden', mk( 5, 'VR 01', 30 )['code'] );
as_user( 40 ); $GLOBALS['badnonce'] = true; check( 'P: a bad nonce is refused', 'forbidden', mk( 5, 'VR 01', 30 )['code'] ); $GLOBALS['badnonce'] = false;
check( 'P: nothing was written', 0, total( 'SELECT COUNT(*) FROM wp_tq_classrooms' ) + total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ) );
as_user( 30 ); $page = new ClassroomsPage( new \Tangnest\ThinkingQuest\Integration\TutorAdapter(), new \Tangnest\ThinkingQuest\Data\ChapterRepository(), cr_svc() );
try { ob_start(); $page->render(); ob_end_clean(); $r = 'rendered'; } catch ( TQ_Exit $e ) { ob_end_clean(); $r = $e->getMessage(); }
check( 'P: the screen refuses an instructor', 'die: You are not allowed to open this page.', $r );
$_POST = array( 'course' => 5, 'name' => 'X', '_wpnonce' => 'n', 'op' => cr_op() );
try { $page->handle_create(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); }
check( 'P: a handler refuses an instructor', 'die: You are not allowed to do this.', $r );

echo "--- Phase C: create classrooms\n";
as_user( 40 );
check( 'C: counts only learners (110: not the instructor, admin, parent or pending)', 110, count( cr_svc()->learners( 5 ) ) );
check( 'C: suggested first name VR 01', 'VR 01', PlacementRules::suggest_name( cr_svc()->repo()->names( 5 ) ) );
check( 'C: Ready without a teacher is refused', 'ready', mk( 5, 'VR 01', 0 )['code'] );
check( 'C: a pending applicant cannot lead', 'teacher', mk( 5, 'VR 01', 32 )['code'] );
check( 'C: an instructor of another course cannot lead', 'teacher', mk( 7, 'X 01', 30 )['code'] );
check( 'C: a bad time is refused', 'time', mk( 5, 'VR 01', 30, 'ready', 1, array( 'weekday' => '2', 'start_time' => '17:00', 'end_time' => '16:00' ) )['code'] );
$op = cr_op( 'a' );
$r = mk( 5, 'VR 01', 30, 'ready', 1, array( 'weekday' => '2', 'start_time' => '16:00', 'end_time' => '17:00' ), $op );
check( 'C: VR 01 (teacher A) created', array( true, 'ok' ), array( $r['ok'], $r['code'] ) );
$A = (int) $r['id'];
$r2 = mk( 5, 'VR 01', 30, 'ready', 1, array(), $op );
check( 'C: the same operation twice = one classroom', array( true, 'repeat', 1 ), array( $r2['ok'], $r2['code'], total( 'SELECT COUNT(*) FROM wp_tq_classrooms' ) ) );
check( 'C: the same name again is refused', 'name', mk( 5, 'VR 01', 31 )['code'] );
$B = mk( 5, 'VR 02', 31, 'ready', 2 )['id'];
$rc = mk( 5, 'VR 03', 33, 'ready', 3, array( 'weekday' => '2', 'start_time' => '16:30', 'end_time' => '17:30' ) );
$C = $rc['id'];
check( 'C: no overlap warning for another teacher', array(), $rc['warnings'] );
$D = mk( 5, 'VR 04', 34, 'ready', 4 )['id'];
$rw = mk( 5, 'VR 05', 30, 'draft', 9, array( 'weekday' => '2', 'start_time' => '16:30', 'end_time' => '17:30' ) );
check( 'C: overlap warning for the same teacher (both times known), still saved', array( true, 1 ), array( $rw['ok'], count( $rw['warnings'] ) ) );
$E = $rw['id'];
$rn = mk( 5, 'VR 06', 30, 'draft', 10, array( 'weekday' => '2' ) );
check( 'C: no warning when a time is missing', array(), $rn['warnings'] );
$F = $rn['id'];
check( 'C: six created, six events', array( 6, 6 ), array( total( 'SELECT COUNT(*) FROM wp_tq_classrooms' ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'created'" ) ) );
$ov = cr_svc()->overview( 5 );
check( 'C: statuses ready, ready, ready, ready, draft, draft', array( 'ready', 'ready', 'ready', 'ready', 'draft', 'draft' ), array_values( array_column( $ov['rooms'], 'status' ) ) );
check( 'C: four counts 110 / 0 / 110 / 100 seats', array( 110, 0, 110, 100 ), array( $ov['enrolled'], $ov['assigned'], count( $ov['unassigned'] ), $ov['open_seats'] ) );
check( 'C: unassigned in enrolment order', array( 1001, 1002, 1003 ), array_slice( $ov['unassigned'], 0, 3 ) );
check( 'C: events hold no names', 0, total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE reason LIKE '%Synthetic%'" ) );

echo "--- Phase R: rounds of five in the database (the handoff's table)\n";
function place_next( $course, $n, $svc = null ) { $svc = $svc ?: cr_svc(); $ids = $svc->next_unassigned( $course, $n ); $p = $svc->preview_rounds( $course, $ids ); return array( $p, $svc->confirm_rounds( $course, cr_op( 'r' ), $p['token'], $p['plan']['placements'], 'n' ) ); }
function counts4( $course, $ids ) { $rooms = cr_svc()->rooms( $course ); $out = array(); foreach ( $ids as $id ) { $out[] = $rooms[ $id ]['count']; } return $out; }
list( $p, $r ) = place_next( 5, 1 );
check( 'R: 1 learner goes to A', array( true, array( 1001 => $A ) ), array( $r['ok'], $p['plan']['placements'] ) );
$ov = cr_svc()->overview( 5 );
check( 'R: A active 1/25, 99 open seats', array( 'active', 1, 99 ), array( $ov['rooms'][ $A ]['status'], $ov['rooms'][ $A ]['count'], $ov['open_seats'] ) );
$who = array(); for ( $i = 0; $i < 5; $i++ ) { list( $p, $r ) = place_next( 5, 1 ); $who[] = array_values( $p['plan']['placements'] )[0]; }
check( 'R: six one at a time: A gets five, B starts with one', array( $A, $A, $A, $A, $B ), $who );
check( 'R: C and D stay ready', array( 'ready', 'ready' ), array( cr_svc()->overview( 5 )['rooms'][ $C ]['status'], cr_svc()->overview( 5 )['rooms'][ $D ]['status'] ) );
place_next( 5, 6 );
check( 'R: 12 placed: 5/5/2/0', array( 5, 5, 2, 0 ), counts4( 5, array( $A, $B, $C, $D ) ) );
check( 'R: next placement C', $C, PlacementRules::next_room( cr_svc()->rooms( 5 ) )['id'] );
place_next( 5, 11 ); // New service (reload): no turn reset.
check( 'R: 12 + 11 placed: 8/5/5/5', array( 8, 5, 5, 5 ), counts4( 5, array( $A, $B, $C, $D ) ) );
place_next( 5, 17 );
check( 'R: 40 placed: 10/10/10/10', array( 10, 10, 10, 10 ), counts4( 5, array( $A, $B, $C, $D ) ) );
place_next( 5, 36 );
check( 'R: 76 placed: 20/20/20/16', array( 20, 20, 20, 16 ), counts4( 5, array( $A, $B, $C, $D ) ) );
$ov = cr_svc()->overview( 5 );
check( 'R: 76 of 110: 34 unassigned, round 4 of 5, D next, 4 more to reach 20', array( 34, array( 'room_id' => $D, 'round' => 4, 'of' => 5, 'more' => 4, 'reach' => 20 ) ), array( count( $ov['unassigned'] ), $ov['round'] ) );
place_next( 5, 24 );
check( 'R: 76 + 24: 25/25/25/25', array( 25, 25, 25, 25 ), counts4( 5, array( $A, $B, $C, $D ) ) );
$ov = cr_svc()->overview( 5 );
check( 'R: 100 distinct placements, 10 unassigned, 0 open seats, all full', array( 100, 100, 10, 0, array( 'full', 'full', 'full', 'full' ) ), array( total( 'SELECT COUNT(DISTINCT learner_id) FROM wp_tq_placements WHERE course_id = 5' ), $ov['assigned'], count( $ov['unassigned'] ), $ov['open_seats'], array( $ov['rooms'][ $A ]['status'], $ov['rooms'][ $B ]['status'], $ov['rooms'][ $C ]['status'], $ov['rooms'][ $D ]['status'] ) ) );
check( 'R: assigned + unassigned = enrolled learners', $ov['enrolled'], $ov['assigned'] + count( $ov['unassigned'] ) );
list( $p, $r ) = place_next( 5, 1 );
check( 'R: child 101: no seat, stays visible in Unassigned', array( array( 1101 => 'no_seat' ), false, 'empty', 10 ), array( $p['plan']['unplaced'], $r['ok'], $r['code'], count( cr_svc()->overview( 5 )['unassigned'] ) ) );
check( 'R: no classroom above 25', 25, total( 'SELECT MAX(c) FROM (SELECT COUNT(*) c FROM wp_tq_placements GROUP BY classroom_id) x' ) );
check( 'R: one event per placement', 100, total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'placed' AND course_id = 5" ) );
// Queries for the overview with 100 placed learners (110 enrolled).
$n0 = count( $wpdb->log ); cr_svc()->overview( 5 ); $q100 = count( $wpdb->log ) - $n0;
echo "INFO  overview queries with 110 enrolled / 100 placed: $q100\n";
check( 'R: overview stays under 60 queries at 100 learners', true, $q100 < 60 );

echo "--- Phase S: one eligible classroom (course 7)\n";
$solo = mk( 7, 'Solo', 34, 'ready', 1 )['id'];
place_next( 7, 24 );
check( 'S: 24 placed', 24, counts4( 7, array( $solo ) )[0] );
list( $p, $r ) = place_next( 7, 2 );
check( 'S: add 2 more: 25/25 Full, one stays unassigned', array( array( 25 ), array( 7026 => 'no_seat' ), 'full' ), array( counts4( 7, array( $solo ) ), $p['plan']['unplaced'], cr_svc()->overview( 7 )['rooms'][ $solo ]['status'] ) );

echo "--- Phase T: two administrators at the same moment (two PHP processes)\n";
function race( array $jobs ) {
	global $argv;
	$procs = array(); $pipes = array(); $start = microtime( true ) + 1.5;
	foreach ( $jobs as $i => $job ) {
		$job['start_at'] = $start;
		$file = sys_get_temp_dir() . '/tq160-job-' . getmypid() . '-' . $i . '.json';
		file_put_contents( $file, json_encode( $job ) );
		$procs[ $i ] = proc_open( array( PHP_BINARY, __DIR__ . '/worker0160.php', $argv[1], $file ), array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes[ $i ] );
	}
	$out = array();
	foreach ( $procs as $i => $p ) { $o = stream_get_contents( $pipes[ $i ][1] ); $e = stream_get_contents( $pipes[ $i ][2] ); proc_close( $p ); $out[ $i ] = json_decode( $o, true ) ?: array( 'raw' => $o . $e ); }
	return $out;
}
// Seat 25: Solo has 25; remove one so one seat is left; two admins each place a different learner there.
$r = cr_svc()->remove( 7, 7001, cr_op( 'rm' ), 'n' );
check( 'T: Solo back to 24 (remove keeps the enrolment)', array( true, 24, 1 ), array( $r['ok'], counts4( 7, array( $solo ) )[0], total( "SELECT COUNT(*) FROM wp_posts WHERE post_author = 7001 AND post_type = 'tutor_enrolled' AND post_status = 'completed'" ) ) );
$tok = cr_svc()->overview( 7 )['token'];
$ev0 = total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' );
$res = race( array(
	array( 'uid' => 40, 'kind' => 'rounds', 'course' => 7, 'op' => 'race-seat25-one', 'token' => $tok, 'expected' => array( 7001 => $solo ) ),
	array( 'uid' => 41, 'kind' => 'rounds', 'course' => 7, 'op' => 'race-seat25-two', 'token' => $tok, 'expected' => array( 7026 => $solo ) ),
) );
$oks = array_sum( array_map( function ( $x ) { return ! empty( $x['ok'] ) ? 1 : 0; }, $res ) );
check( 'T: seat 25: exactly one succeeds, the other is refused as stale', array( 1, array( 'ok', 'stale' ) ), array( $oks, array_values( array_map( function ( $x ) { return $x['code'] ?? json_encode( $x ); }, ( ! empty( $res[0]['ok'] ) ? $res : array_reverse( $res ) ) ) ) ) );
check( 'T: seat 25: 25/25 and exactly one new event (no duplicate history)', array( 25, $ev0 + 1 ), array( counts4( 7, array( $solo ) )[0], total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ) ) );
// 4/0/0/0 (course 8).
as_user( 40 );
$P = mk( 8, 'P', 30, 'ready', 1 )['id']; $Q = mk( 8, 'Q', 31, 'ready', 2 )['id']; $R = mk( 8, 'R', 33, 'ready', 3 )['id']; $S = mk( 8, 'S', 34, 'ready', 4 )['id'];
place_next( 8, 4 );
check( 'T: course 8 at 4/0/0/0', array( 4, 0, 0, 0 ), counts4( 8, array( $P, $Q, $R, $S ) ) );
$svc = cr_svc(); $un = $svc->next_unassigned( 8, 2 );
$p1 = $svc->preview_rounds( 8, array( $un[0] ) ); $p2 = $svc->preview_rounds( 8, array( $un[1] ) );
check( 'T: both previews say P', array( array( $un[0] => $P ), array( $un[1] => $P ) ), array( $p1['plan']['placements'], $p2['plan']['placements'] ) );
$res = race( array(
	array( 'uid' => 40, 'kind' => 'rounds', 'course' => 8, 'op' => 'race-four-one', 'token' => $p1['token'], 'expected' => $p1['plan']['placements'] ),
	array( 'uid' => 41, 'kind' => 'rounds', 'course' => 8, 'op' => 'race-four-two', 'token' => $p2['token'], 'expected' => $p2['plan']['placements'] ),
) );
$loser = ! empty( $res[0]['ok'] ) ? $un[1] : $un[0];
check( 'T: 4/0/0/0: one reaches P5, the other is refused', array( 1, array( 5, 0, 0, 0 ) ), array( ( ! empty( $res[0]['ok'] ) ? 1 : 0 ) + ( ! empty( $res[1]['ok'] ) ? 1 : 0 ), counts4( 8, array( $P, $Q, $R, $S ) ) ) );
$p3 = cr_svc()->preview_rounds( 8, array( $loser ) );
check( 'T: the refreshed preview sends the next learner to Q', array( $loser => $Q ), $p3['plan']['placements'] );
check( 'T: and it saves', true, cr_svc()->confirm_rounds( 8, cr_op( 'q' ), $p3['token'], $p3['plan']['placements'], 'n' )['ok'] );

echo "--- Phase V: stale preview, same operation twice, failure in the middle\n";
$un = cr_svc()->next_unassigned( 8, 2 );
$pv = cr_svc()->preview_rounds( 8, array( $un[0] ) );
$ev0 = total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ); $pl0 = total( 'SELECT COUNT(*) FROM wp_tq_placements' );
place_next( 8, 1 ); // Someone else places first (takes $un[0]).
$r = cr_svc()->confirm_rounds( 8, cr_op( 'stale' ), $pv['token'], $pv['plan']['placements'], 'n' );
check( 'V: stale preview refused, nothing saved by it', array( false, 'stale', $pl0 + 1, $ev0 + 1 ), array( $r['ok'], $r['code'], total( 'SELECT COUNT(*) FROM wp_tq_placements' ), total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ) ) );
check( 'V: stale message is plain', true, false !== strpos( $r['message'], 'Nothing was saved' ) );
$pv = cr_svc()->preview_rounds( 8, cr_svc()->next_unassigned( 8, 2 ) ); $op = cr_op( 'twice' );
$r1 = cr_svc()->confirm_rounds( 8, $op, $pv['token'], $pv['plan']['placements'], 'n' );
$pl1 = total( 'SELECT COUNT(*) FROM wp_tq_placements' ); $ev1 = total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' );
$r2 = cr_svc()->confirm_rounds( 8, $op, $pv['token'], $pv['plan']['placements'], 'n' );
check( 'V: same operation twice = one effect', array( true, true, 'repeat', $pl1, $ev1 ), array( $r1['ok'], $r2['ok'], $r2['code'], total( 'SELECT COUNT(*) FROM wp_tq_placements' ), total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ) ) );
$three = cr_svc()->next_unassigned( 8, 3 );
$pv = cr_svc()->preview_rounds( 8, $three );
$ver0 = $wpdb->get_results( 'SELECT id, version FROM wp_tq_classrooms WHERE course_id = 8 ORDER BY id', ARRAY_A );
$pl0 = total( 'SELECT COUNT(*) FROM wp_tq_placements' ); $ev0 = total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' );
$wpdb->raw( "CREATE TRIGGER tq160_fail BEFORE INSERT ON wp_tq_placements FOR EACH ROW BEGIN IF NEW.learner_id = {$three[2]} THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'synthetic failure'; END IF; END" );
$op = cr_op( 'fail' );
$wpdb->suppress_errors( true ); $r = cr_svc()->confirm_rounds( 8, $op, $pv['token'], $pv['plan']['placements'], 'n' ); $wpdb->suppress_errors( false );
check( 'V: failure on the 3rd learner: refused, nothing saved (placements, events, versions)', array( false, 'stale', $pl0, $ev0, $ver0 ), array( $r['ok'], $r['code'], total( 'SELECT COUNT(*) FROM wp_tq_placements' ), total( 'SELECT COUNT(*) FROM wp_tq_classroom_events' ), $wpdb->get_results( 'SELECT id, version FROM wp_tq_classrooms WHERE course_id = 8 ORDER BY id', ARRAY_A ) ) );
$wpdb->raw( 'DROP TRIGGER tq160_fail' );
$r = cr_svc()->confirm_rounds( 8, $op, $pv['token'], $pv['plan']['placements'], 'n' );
check( 'V: the same operation then works once the failure is gone', array( true, $pl0 + 3 ), array( $r['ok'], total( 'SELECT COUNT(*) FROM wp_tq_placements' ) ) );
$wpdb->errors = array_values( array_filter( $wpdb->errors, function ( $e ) { return false === strpos( $e, 'synthetic failure' ); } ) );

echo "--- Phase E: exceptions, twice, another course\n";
$tok = cr_svc()->overview( 7 )['token'];
cr_svc()->remove( 7, 7002, cr_op( 'rm2' ), 'n' ); cr_svc()->remove( 7, 7003, cr_op( 'rm3' ), 'n' );
$tok = cr_svc()->overview( 7 )['token'];
$pl0 = total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 7' );
$r = cr_svc()->place_exception( 7, $solo, array( 7002, 7003, 7027 ), 'Synthetic timetable need', cr_op( 'ex3' ), $tok, 'n' );
check( 'E: three learners with two seats: none added', array( false, 'seats', $pl0 ), array( $r['ok'], $r['code'], total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 7' ) ) );
check( 'E: the message explains the two seats', 'Solo has 2 seats left. You selected 3 learners. Choose 2 or select another classroom.', $r['message'] );
check( 'E: no reason = refused', 'reason', cr_svc()->place_exception( 7, $solo, array( 7002 ), '  ', cr_op( 'ex' ), $tok, 'n' )['code'] );
$pv = cr_svc()->preview_rounds( 7, array( 7002, 7003, 7027 ) );
check( 'E: rounds preview with two seats: two placed, one listed as overflow', array( 2, array( 7027 => 'no_seat' ) ), array( count( $pv['plan']['placements'] ), $pv['plan']['unplaced'] ) );
$r = cr_svc()->place_exception( 7, $solo, array( 7002, 7003 ), 'Synthetic support need', cr_op( 'ex2' ), $tok, 'n' );
check( 'E: two learners, two seats, with a reason: placed, reason kept, 25/25', array( true, 2, 25 ), array( $r['ok'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'placed_exception' AND reason = 'Synthetic support need'" ), counts4( 7, array( $solo ) )[0] ) );
$tok = cr_svc()->overview( 8 )['token'];
$r = cr_svc()->place_exception( 8, $R, array( 8001 ), 'Synthetic', cr_op( 'dup' ), $tok, 'n' );
check( 'E: a learner already placed is refused with the Move hint', array( false, 'placed', true ), array( $r['ok'], $r['code'], false !== strpos( $r['message'], 'Use Move learner' ) ) );
$r = cr_svc()->place_exception( 8, $R, array( 6001 ), 'Synthetic', cr_op( 'other' ), $tok, 'n' );
check( 'E: a learner of another course is refused', array( false, 'enrolment' ), array( $r['ok'], $r['code'] ) );
$O6 = mk( 6, 'Other 01', 31, 'ready', 1 )['id'];
$r = cr_svc()->place_exception( 6, $O6, array( 6001 ), 'Synthetic', cr_op( 'c6' ), cr_svc()->overview( 6 )['token'], 'n' );
check( 'E: different courses keep independent placements (6001 in course 6)', true, $r['ok'] );
check( 'E: learner 1001 has a placement in course 5 and course 8', 2, total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE learner_id = 1001' ) );
$r = cr_svc()->place_exception( 8, $R, array( 1001 ), 'Synthetic', cr_op( 'dup2' ), cr_svc()->overview( 8 )['token'], 'n' );
check( 'E: 1001 is placed once per course (refused twice in course 8)', 'placed', $r['code'] );

echo "--- Phase MV: move full then open, remove, archive\n";
$solo2 = mk( 7, 'Solo 2', 34, 'ready', 2 )['id'];
$r = cr_svc()->place_exception( 7, $solo2, array( 7027 ), 'Synthetic', cr_op( 'in2' ), cr_svc()->overview( 7 )['token'], 'n' );
$tok = cr_svc()->overview( 7 )['token'];
$r = cr_svc()->move( 7, 7027, $solo, cr_op( 'mvfull' ), $tok, 'n' );
check( 'MV: move to a full classroom is refused; the learner keeps the old seat', array( false, 'full', $solo2 ), array( $r['ok'], $r['code'], cr_svc()->repo()->classroom_of( 7, 7027 ) ) );
$items0 = md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items ORDER BY id', ARRAY_A ) ) );
$op = cr_op( 'mvopen' );
$r = cr_svc()->move( 7, 7004, $solo2, $op, $tok, 'n' );
check( 'MV: move to an open classroom: done once', array( true, $solo2, 24, 2 ), array( $r['ok'], cr_svc()->repo()->classroom_of( 7, 7004 ), counts4( 7, array( $solo ) )[0], counts4( 7, array( $solo2 ) )[0] ) );
$r2 = cr_svc()->move( 7, 7004, $solo2, $op, $tok, 'n' );
check( 'MV: the same move again = one effect', array( 'repeat', 1 ), array( $r2['code'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'moved' AND learner_id = 7004" ) ) );
check( 'MV: work untouched by moves', $items0, md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items ORDER BY id', ARRAY_A ) ) ) );
check( 'MV: a stale move (old token) is refused', 'stale', cr_svc()->move( 7, 7005, $solo2, cr_op( 'mvstale' ), $tok, 'n' )['code'] );
$r = cr_svc()->archive( $solo2, cr_op( 'arch' ), 'n' );
check( 'MV: archive of an occupied classroom is refused', array( false, 'occupied', true ), array( $r['ok'], $r['code'], false !== strpos( $r['message'], 'Move or remove them first' ) ) );
cr_svc()->remove( 7, 7027, cr_op( 'r1' ), 'n' ); cr_svc()->remove( 7, 7004, cr_op( 'r2' ), 'n' );
$hist = total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE classroom_id = $solo2" );
$r = cr_svc()->archive( $solo2, cr_op( 'arch2' ), 'n' );
$ov = cr_svc()->overview( 7 );
check( 'MV: empty classroom archived; history kept; not in open seats; cannot receive', array( true, 'archived', $hist + 1, 0, 'closed' ), array( $r['ok'], $ov['rooms'][ $solo2 ]['status'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE classroom_id = $solo2" ), $ov['open_seats'] - ( 25 - $ov['rooms'][ $solo ]['count'] ), cr_svc()->place_exception( 7, $solo2, array( 7027 ), 'x', cr_op( 'arx' ), $ov['token'], 'n' )['code'] ) );
check( 'MV: an archived classroom cannot be edited', 'archived', cr_svc()->edit( $solo2, array( 'name' => 'Solo 2b', 'state' => 'ready' ), $ov['rooms'][ $solo2 ]['version'], cr_op( 'ed' ), 'n' )['code'] );

echo "--- Phase PR: pause and resume, teacher changes, enrolment ended\n";
$c0 = counts4( 8, array( $P, $Q, $R, $S ) );
echo 'INFO  course 8 before the pause: ' . implode( '/', $c0 ) . "\n";
check( 'PR: pause R', true, cr_svc()->set_paused( $R, true, cr_op( 'pause' ), 'n' )['ok'] );
check( 'PR: a paused room cannot be paused again', 'state', cr_svc()->set_paused( $R, true, cr_op( 'pause2' ), 'n' )['code'] );
place_next( 8, 7 );
$c1 = counts4( 8, array( $P, $Q, $R, $S ) );
check( 'PR: while R is paused: 7 placed, none in R', array( 7, $c0[2] ), array( array_sum( $c1 ) - array_sum( $c0 ), $c1[2] ) );
check( 'PR: R status paused', 'paused', cr_svc()->overview( 8 )['rooms'][ $R ]['status'] );
check( 'PR: resume R', true, cr_svc()->set_paused( $R, false, cr_op( 'resume' ), 'n' )['ok'] );
list( $p, $r ) = place_next( 8, 3 );
check( 'PR: after resume R closes its gap first', array( $R, $R, $R ), array_values( $p['plan']['placements'] ) );
$ov = cr_svc()->overview( 8 );
$v = $ov['rooms'][ $P ]['version'];
check( 'PR: change teacher to someone not teaching this course: refused', 'teacher', cr_svc()->change_teacher( $P, 35, $v, cr_op( 't' ), 'n' )['code'] );
check( 'PR: change teacher with an old version: refused', 'stale', cr_svc()->change_teacher( $P, 33, $v - 1, cr_op( 't' ), 'n' )['code'] );
$w = cr_svc()->workload( 33 );
check( 'PR: workload of teacher C (VR 03 and R): 2 classrooms, 25 + R learners', array( 2, 25 + counts4( 8, array( $R ) )[0] ), array( $w['classrooms'], $w['learners'] ) );
check( 'PR: open reviews of P (8001 has two submitted items, 8002 one)', 3, cr_svc()->room_open_reviews( $ov['rooms'][ $P ] ) );
$r = cr_svc()->change_teacher( $P, 0, $v, cr_op( 'none' ), 'n' );
$ov = cr_svc()->overview( 8 );
check( 'PR: no teacher: Needs teacher, warning listed, no new placements there', array( true, 'needs_teacher', array( 'P' ) ), array( $r['ok'], $ov['rooms'][ $P ]['status'], array_column( $ov['needs_teacher'], 'name' ) ) );
list( $p, $r ) = place_next( 8, 2 );
check( 'PR: placements skip P', false, in_array( $P, $p['plan']['placements'], true ) );
$r = cr_svc()->change_teacher( $P, 33, $ov['rooms'][ $P ]['version'], cr_op( 'new' ), 'n' );
check( 'PR: a replacement teacher: P staffed again; event keeps old and new teacher', array( true, 'active', 1 ), array( $r['ok'], cr_svc()->overview( 8 )['rooms'][ $P ]['status'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'teacher_changed' AND classroom_id = $P AND new_teacher_id = 33 AND old_teacher_id IS NULL" ) ) );
$GLOBALS['instructors'][31] = array( 5, 6, 9 ); // Teacher B no longer teaches course 8.
$ov = cr_svc()->overview( 8 );
check( 'PR: a teacher who stops teaching the course: Needs teacher, no placements', array( 'needs_teacher', false ), array( $ov['rooms'][ $Q ]['status'], in_array( $Q, cr_svc()->preview_rounds( 8, cr_svc()->next_unassigned( 8, 3 ) )['plan']['placements'], true ) ) );
$GLOBALS['instructors'][31] = array( 5, 6, 8, 9 );
$items0 = md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items ORDER BY id', ARRAY_A ) ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'cancel' WHERE post_author = 8001 AND post_parent = 8 AND post_type = 'tutor_enrolled'" );
$before_p = counts4( 8, array( $P ) )[0];
$ov = cr_svc()->overview( 8 );
check( 'PR: enrolment ended: seat freed, event written, work kept', array( 0, $before_p - 1, 1, $items0 ), array( cr_svc()->repo()->classroom_of( 8, 8001 ), $ov['rooms'][ $P ]['count'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'enrolment_ended' AND learner_id = 8001" ), md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items ORDER BY id', ARRAY_A ) ) ) ) );
cr_svc()->overview( 8 );
check( 'PR: checked again: still one event', 1, total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'enrolment_ended' AND learner_id = 8001" ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'completed' WHERE post_author = 8001 AND post_parent = 8 AND post_type = 'tutor_enrolled'" );
check( 'PR: a returning learner goes through Unassigned', true, in_array( 8001, cr_svc()->overview( 8 )['unassigned'], true ) );
$ed = cr_svc()->edit( $R, array( 'name' => 'R', 'state' => 'draft', 'rotation_order' => 3 ), cr_svc()->overview( 8 )['rooms'][ $R ]['version'], cr_op( 'd' ), 'n' );
check( 'PR: a classroom with learners cannot go back to Draft', 'draft', $ed['code'] );
$ed = cr_svc()->edit( $R, array( 'name' => 'R renamed', 'state' => 'ready', 'rotation_order' => 3, 'weekday' => '5', 'start_time' => '15:00', 'end_time' => '16:00' ), cr_svc()->overview( 8 )['rooms'][ $R ]['version'], cr_op( 'ren' ), 'n' );
check( 'PR: rename and weekly time saved', array( true, 'R renamed', 5, '15:00' ), array( $ed['ok'], cr_svc()->repo()->find( $R )['name'], cr_svc()->repo()->find( $R )['weekday'], cr_svc()->repo()->find( $R )['start_time'] ) );

echo "--- Phase UI: the administrator's screen and its forms\n";
$GLOBALS['clock'] += 3600;
$V1 = mk( 9, 'VR 01', 30, 'ready', 1, array( 'weekday' => '2', 'start_time' => '16:00', 'end_time' => '17:00' ) )['id'];
$V2 = mk( 9, 'VR 02', 31, 'ready', 2, array( 'weekday' => '3', 'start_time' => '16:00', 'end_time' => '17:00' ) )['id'];
$V3 = mk( 9, 'VR 03', 33, 'ready', 3 )['id'];
$V4 = mk( 9, 'VR 04', 34, 'ready', 4, array( 'weekday' => '6', 'start_time' => '09:00', 'end_time' => '10:00' ) )['id'];
place_next( 9, 17 );
function render_page( $get ) { $_GET = $get; $pg = new ClassroomsPage( new \Tangnest\ThinkingQuest\Integration\TutorAdapter(), new \Tangnest\ThinkingQuest\Data\ChapterRepository(), cr_svc() ); ob_start(); try { $pg->render(); } catch ( TQ_Exit $e ) { echo 'EXIT ' . $e->getMessage(); } return ob_get_clean(); }
function post_page( $method, $post ) { $_POST = array_merge( array( '_wpnonce' => 'n' ), $post ); $pg = new ClassroomsPage( new \Tangnest\ThinkingQuest\Integration\TutorAdapter(), new \Tangnest\ThinkingQuest\Data\ChapterRepository(), cr_svc() ); try { $pg->$method(); return array( 'no exit' ); } catch ( TQ_Exit $e ) { $t = $GLOBALS['transients'][ 'tq_admin_result_' . $GLOBALS['uid'] ] ?? null; return array( $e->getMessage(), $GLOBALS['redirect'] ?? '', $t ? $t['type'] : '', $t ? $t['message'] : '' ); } }
function save_page( $name, $html ) { global $OUT; if ( $OUT ) { file_put_contents( $OUT . $name . '.html', $html ); } }
// The chapter is mapped to course 5 only: course 9 gets its own mapped chapter row for the selector.
$wpdb->query( "INSERT INTO wp_tq_chapters (programme_id, slug, title, position, status, tutor_course_id, tutor_lesson_id) SELECT programme_id, 'synthetic-9', 'Synthetic chapter 9', 9, status, 9, 99 FROM wp_tq_chapters WHERE id = 1" );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9 ) );
save_page( 'overview', $h );
check( 'UI: overview counts 30 / 17 / 13 / 83', true, (bool) preg_match( '/>30<\/span> <span class="tq-cr__label">Enrolled learners.*>17<\/span> <span class="tq-cr__label">Assigned.*>13<\/span> <span class="tq-cr__label">Unassigned.*>83<\/span> <span class="tq-cr__label">Open seats/s', $h ) );
check( 'UI: round text names the classroom and teacher', true, false !== strpos( $h, 'Round 1 of 5 · VR 04 (Synthetic Teacher D) next · 3 more to reach 5' ) );
check( 'UI: tells that teachers still see the whole course', true, false !== strpos( $h, 'teachers still see every learner of the course' ) );
check( 'UI: row actions with text labels (roster, edit, change teacher, pause, archive hint)', array( true, true, true, true, true ), array( false !== strpos( $h, 'Open roster' ), false !== strpos( $h, '>Edit<' ), false !== strpos( $h, 'Change teacher' ), false !== strpos( $h, 'Pause new placements' ), false !== strpos( $h, 'Archive: empty it first' ) ) );
check( 'UI: status has text (Active), time in Kigali time', array( true, true ), array( false !== strpos( $h, '>Active</span>' ), false !== strpos( $h, 'Tuesday 16:00–17:00 (Kigali time)' ) ) );
check( 'UI: course selector lists the mapped courses', array( true, true ), array( false !== strpos( $h, 'Synthetic Robotics Course' ), false !== strpos( $h, 'Picture Synthetic Course' ) ) );
check( 'UI: Add teacher links to WordPress and Tutor', array( true, true ), array( false !== strpos( $h, 'user-new.php' ), false !== strpos( $h, 'page=tutor-instructors' ) ) );
$h5 = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 5, 'q' => 'Learner 050' ) );
check( 'UI: learner search shows the classroom or Unassigned', array( true, true ), array( (bool) preg_match( '/Synthetic Learner 050 — <a [^>]+>VR 0\d<\/a>/', $h5 ), false !== strpos( render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 5, 'q' => 'Learner 101' ) ), 'Synthetic Learner 101 — Unassigned' ) ) );
$h5 = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 5, 'f_status' => 'draft' ) );
check( 'UI: status filter keeps only drafts', array( true, false ), array( false !== strpos( $h5, 'data-label="Classroom">VR 05</th>' ), false !== strpos( $h5, 'data-label="Classroom">VR 01</th>' ) ) );
check( 'UI: the 101st child stays visible in Assign learners', true, false !== strpos( render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 5 ) ), 'Synthetic Learner 101</label>' ) );
$r = post_page( 'handle_assign', array( 'course' => 9, 'do' => 'next', 'n' => 5, 'op' => 'ui-assign-0001' ) );
check( 'UI: Preview next 5 goes to the preview screen (nothing saved yet)', array( 'redirect', true, 17 ), array( $r[0], false !== strpos( $GLOBALS['redirect'], 'view=preview' ), total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 9' ) ) );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'view' => 'preview' ) );
save_page( 'preview', $h );
check( 'UI: preview shows before and after, names and the next teacher', array( true, true, true, true ), array( false !== strpos( $h, '2 / 25' ), false !== strpos( $h, '5 / 25 <span class="tq-cr__plus">(+3)</span>' ), false !== strpos( $h, 'Picture Learner 18 → VR 04' ), false !== strpos( $h, 'After this: Round 2 of 5' ) ) );
$r = post_page( 'handle_confirm', array( 'course' => 9, 'op' => 'ui-assign-0001' ) );
check( 'UI: Confirm places 5', array( 'success', '5 learners placed.', 22 ), array( $r[2], $r[3], total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 9' ) ) );
$r = post_page( 'handle_confirm', array( 'course' => 9, 'op' => 'ui-assign-0001' ) );
check( 'UI: a second Confirm (double click, Back) does nothing twice', array( 'success', 22 ), array( $r[2], total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 9' ) ) );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'tq_result' => '1' ) );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'view' => 'roster', 'room' => $V1 ) );
save_page( 'roster', $h );
check( 'UI: roster lists learners with Move and Remove', array( true, true, true ), array( false !== strpos( $h, 'Roster: VR 01' ), false !== strpos( $h, 'Preview move' ), false !== strpos( $h, 'Remove from classroom' ) ) );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'view' => 'move', 'learner' => 9001, 'to' => $V3 ) );
save_page( 'move', $h );
check( 'UI: move preview shows both classrooms, teachers, times and seats', array( true, true, true, true ), array( false !== strpos( $h, 'Now</h3>' ) || false !== strpos( $h, 'Now: VR 01' ), false !== strpos( $h, 'After the move: VR 03' ), false !== strpos( $h, 'Synthetic Teacher C' ), false !== strpos( $h, 'seats left.' ) ) );
preg_match( '/name="token" value="([0-9a-f]+)"/', $h, $m );
$r = post_page( 'handle_move', array( 'course' => 9, 'learner' => 9001, 'to' => $V3, 'token' => $m[1], 'op' => 'ui-move-00001' ) );
check( 'UI: Confirm move', array( 'success', $V3 ), array( $r[2], cr_svc()->repo()->classroom_of( 9, 9001 ) ) );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'view' => 'teacher', 'room' => $V2 ) );
save_page( 'teacher', $h );
check( 'UI: change teacher shows workload and open reviews of each candidate', array( true, true, true ), array( false !== strpos( $h, 'Classrooms now' ), false !== strpos( $h, 'Open reviews now' ), false !== strpos( $h, 'Learners affected:' ) ) );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'view' => 'create' ) );
save_page( 'create', $h );
check( 'UI: create suggests VR 05, fixed Maximum 25, pending applicant not offered', array( true, true, false ), array( false !== strpos( $h, 'value="VR 05"' ), false !== strpos( $h, 'Maximum 25 learners' ), false !== strpos( $h, 'Pending Applicant' ) ) );
$r = post_page( 'handle_create', array( 'course' => 9, 'name' => 'VR 01', 'teacher_id' => 30, 'state' => 'ready', 'op' => 'ui-create-0001' ) );
check( 'UI: create with a used name: error, form kept', array( 'error', true ), array( $r[2], false !== strpos( render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9, 'view' => 'create' ) ), 'value="VR 01"' ) ) );
$r = post_page( 'handle_pause', array( 'course' => 9, 'room' => $V4, 'op' => 'ui-pause-00001' ) );
check( 'UI: Pause new placements', array( 'success', 'paused' ), array( $r[2], cr_svc()->repo()->find( $V4 )['state'] ) );
$r = post_page( 'handle_resume', array( 'course' => 9, 'room' => $V4, 'op' => 'ui-resume-0001' ) );
check( 'UI: Resume', array( 'success', 'ready' ), array( $r[2], cr_svc()->repo()->find( $V4 )['state'] ) );
$r = post_page( 'handle_archive', array( 'course' => 9, 'room' => $V4, 'op' => 'ui-arch-00001' ) );
check( 'UI: Archive of an occupied classroom says why', array( 'error', true ), array( $r[2], false !== strpos( $r[3], 'Move or remove them first' ) ) );
$GLOBALS['badnonce'] = true; $r = post_page( 'handle_pause', array( 'course' => 9, 'room' => $V4, 'op' => 'ui-pause-00002' ) ); $GLOBALS['badnonce'] = false;
check( 'UI: an expired form (bad nonce) stops before anything is saved', 'die: link expired', $r[0] );
$h = render_page( array( 'page' => ClassroomsPage::SLUG, 'course' => 9 ) );
save_page( 'overview-after', $h );
check( 'UI: history shows the changes (names on screen only)', array( true, true ), array( false !== strpos( $h, 'Latest changes' ), false !== strpos( $h, '>Moved<' ) ) );
$GLOBALS['schema'] = 20; check( 'UI: below schema 21 the screen waits for the update', true, false !== strpos( render_page( array( 'page' => ClassroomsPage::SLUG ) ), 'schema 21' ) ); $GLOBALS['schema'] = 21;

echo "--- Phase N: nothing reaches teachers or learners; ids only in the history\n";
check( 'N: no notification written', 0, total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) );
check( 'N: events carry ids, no names', 0, total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE reason LIKE '%Learner%' OR reason LIKE '%Teacher%'" ) );
check( 'N: every event has an operation id', 0, total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE operation_id = ''" ) );
check( 'no SQL errors', array(), $wpdb->errors );
echo "\n$pass of " . ( $pass + $fail ) . " checks passed.\n";
exit( $fail ? 1 : 0 );

}
