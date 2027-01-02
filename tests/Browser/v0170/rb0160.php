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

/* ---------------- Rollback: 0.16.0 code on the schema-22 database left by flow0170.php ---------------- */
// Usage: php rb0160.php <0.16.0 plugin dir>. Synthetic data only (database tq170).
require dirname( __DIR__ ) . '/v0160/common0160.php';
$wpdb->raw( 'USE tq170' );
$GLOBALS['schema'] = 22; $GLOBALS['clock'] = strtotime( '2027-02-01 08:00:00' );
$GLOBALS['instructors'] = array( 30 => array( 5 ), 31 => array( 5, 6 ), 33 => array( 5 ) );
$pass = 0; $fail = 0;
function check( $name, $exp, $got ) { global $pass, $fail; if ( $exp === $got ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name expected " . json_encode( $exp ) . ' got ' . json_encode( $got ) . "\n"; } }
function total( $sql ) { global $wpdb; return (int) $wpdb->get_var( $sql ); }
function st( $r ) { return $r instanceof WP_Error ? $r->data['status'] : $r->status; }
preg_match( "/define\\( 'TQ_VERSION', '([^']+)'/", file_get_contents( TQ_PLUGIN_DIR . 'tangnest-thinking-quest.php' ), $m );
check( 'RB: code under test is 0.16.0', '0.16.0', $m[1] );
check( 'RB: 0.16.0 has no classroom scope code', false, file_exists( TQ_PLUGIN_DIR . 'src/Access/ClassScope.php' ) );
// The switch is left on in the database (as after turning it on in 0.17.0).
$wpdb->query( "INSERT INTO wp_tq_class_access (course_id, private_on, changed_by, changed_at) VALUES (5, 1, 40, '2027-01-20 08:00:00') ON DUPLICATE KEY UPDATE private_on = 1" );
$tabs = array( 'wp_tq_classrooms', 'wp_tq_placements', 'wp_tq_classroom_events', 'wp_tq_class_access', 'wp_tq_sessions', 'wp_tq_posts', 'wp_tq_items', 'wp_tq_messages', 'wp_tq_notifications' );
$snap = function () use ( $tabs ) { global $wpdb; $o = array(); foreach ( $tabs as $t ) { $o[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t ORDER BY 1", ARRAY_A ) ) ); } return $o; };
$before = $snap();
check( 'RB: 0.16.0 target is 21, stored 22: nothing to run', array( 21, true ), array( Migrator::target_version(), ( new Migrator() )->maybe_migrate() ) );
$adapter = new TutorAdapter(); $audit = new AuditLog(); $access = new AccessService( $adapter, new AccessPolicy(), $audit );
$chapters = new ChapterRepository(); $content = new ContentRepository(); $items = new ItemRepository();
$work = new WorkService( $content, $items, $access );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
function call( $c, $perm, $cb, $params ) { $req = new WP_REST_Request( $params ); $p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p; }
$GLOBALS['uid'] = 125;
check( 'RB: a placed learner opens their work (200)', 200, st( call( new WorkController( $chapters, $content, $items, $access, $work ), 'chapter_permission', 'get_work', array( 'id' => 1 ) ) ) );
$GLOBALS['uid'] = 30;
check( 'RB: the instructor opens the Teacher dashboard (200)', 200, st( call( new ReviewController( $adapter, $chapters, $content, $items, new ReviewRepository(), $access, $audit ), 'chapter_permission', 'get_overview', array( 'id' => 1 ) ) ) );
$bs = new \Tangnest\ThinkingQuest\Domain\BadgeService( $adapter, $chapters, $content, $items, new ReviewRepository(), new \Tangnest\ThinkingQuest\Data\AwardRepository(), $notes, $access );
$ids = array_map( function ( $l ) { return (int) $l['user_id']; }, (array) ( $bs->roster( $chapters->find( 1 ) )['learners'] ?? $bs->roster( $chapters->find( 1 ) ) ) );
check( 'RB: back on 0.16.0 the instructor sees the whole course again (learners of other classrooms and unassigned)', array( true, true, true ), array( in_array( 125, $ids, true ), in_array( 110, $ids, true ), in_array( 101, $ids, true ) ) );
$live = new \Tangnest\ThinkingQuest\Domain\LiveService( $adapter, $chapters, new \Tangnest\ThinkingQuest\Data\SessionRepository(), $notes, new \Tangnest\ThinkingQuest\Integration\MeetMirror( $adapter ), $access );
$GLOBALS['uid'] = 102; $GLOBALS['clock'] = strtotime( '2027-01-05 08:00:00' ); $live->set_now( $GLOBALS['clock'] );
$titles = array_map( function ( $s ) { return $s['title']; }, (array) $live->list_for( 5, 'coming', false ) );
check( 'RB: live classes list works with classroom sessions in the table (0.16.0 shows them to the whole course)', true, in_array( 'Synthetic class B', $titles, true ) );
$GLOBALS['uid'] = 40;
$ov = ( new \Tangnest\ThinkingQuest\Domain\ClassroomService( $adapter, new \Tangnest\ThinkingQuest\Data\ClassroomRepository() ) )->overview( 5 );
check( 'RB: 0.16.0 Classrooms overview reads the classrooms and placements', true, count( $ov['rooms'] ) >= 7 && ! in_array( 125, $ov['unassigned'], true ) );
check( 'RB: nothing deleted or changed (classrooms, placements, switch, sessions, posts, work, messages, notifications)', $before, $snap() );
check( 'no SQL errors', array(), $wpdb->errors );
echo "\n$pass of " . ( $pass + $fail ) . " checks passed.\n";
exit( $fail ? 1 : 0 );

}
