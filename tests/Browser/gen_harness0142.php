<?php
// 0.14.2 (fonts.css linked when the shell is on and styles are not inline; TQ_THEMEFONT=1: a fake theme that sets Inter on body, headings and form controls). 0.14.1 (TQ_OV141=1: Class overview ring and Badges awarded with mockov0141.js). 0.14.0 (TQ_REPORTS=1: schema 19, progress reports with mockreports.js; needs TQ_BADGES and TQ_EXAM). 0.13.0 (TQ_EXAM=1: schema 18, the examination with mockexam.js; scenario from ?s=). 0.12.0 (TQ_BADGES=1: schema 17, thinking badges and My learners; TQ_UNSEEN=1: one unseen award). Based on 0.11.0 (TQ_COMMS=1: schema 16, messages and discussions). Renders the real chapter home with WordPress stubbed, into a scratch test page (not WordPress).
define( 'ABSPATH', __DIR__ . '/' ); define( 'TQ_PLUGIN_DIR', $argv[1] . '/' ); define( 'TQ_PLUGIN_URL', getenv( 'TQ_PURL' ) ?: 'x/' ); define( 'TQ_VERSION', 't' );
$GLOBALS['world'] = getenv( 'TQ_WORLD' ) ?: 'v2'; // 0.6.0: v2 = schema 10 (0.5.1 behaviour), v3 = schema 11.
if ( getenv( 'TQ_VIEW' ) ) { $_GET['tq_view'] = getenv( 'TQ_VIEW' ); } if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $v ) { return $v; } }
$mode = $argv[2] ?? 'learner'; $GLOBALS['mode'] = $mode; $page = $argv[3] ?? 'plain'; $GLOBALS['page'] = $page;
function esc_url( $u ) { return esc_html( $u ); }
function __( $s ) { return $s; } function esc_html__( $s ) { return esc_html( $s ); } function esc_html_e( $s ) { echo esc_html( $s ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); } function esc_attr( $s ) { return esc_html( $s ); } function esc_url_raw( $u ) { return $u; }
function shortcode_atts( $d, $a ) { return array_merge( $d, array_intersect_key( $a, $d ) ); } function sanitize_key( $k ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $k ) ); }
function wp_get_current_user() { return (object) array( 'ID' => 10, 'display_name' => 'alex.k' ); } function get_user_meta( $id, $k, $single ) { return 'first_name' === $k ? ( getenv( 'TQ_NAME' ) ?: 'Alex' ) : ''; } function get_current_user_id() { return 10; }
function get_the_ID() { return 'lesson' === $GLOBALS['page'] ? 77 : 78; } function get_queried_object_id() { return get_the_ID(); } function get_option( $k, $d = false ) { if ( getenv( 'TQ_REPORTS' ) && 'tq_db_version' === $k ) { return 19; } if ( getenv( 'TQ_EXAM' ) && 'tq_db_version' === $k ) { return 18; } if ( getenv( 'TQ_BADGES' ) && 'tq_db_version' === $k ) { return 17; } if ( getenv( 'TQ_COMMS' ) && 'tq_db_version' === $k ) { return 16; } if ( getenv( 'TQ_LIVE' ) && 'tq_db_version' === $k ) { return 15; } if ( in_array( $GLOBALS['world'], array( 'v8', 'v9' ), true ) ) { if ( 'tq_db_version' === $k ) { return 'v9' === $GLOBALS['world'] ? 14 : 13; } if ( 'tq_settings' === $k ) { return array( 'home_dashboard' => ! getenv( 'TQ_OFF' ) ); } } return 'tq_db_version' === $k ? ( 'notready' === ( $GLOBALS['mode'] ?? '' ) ? 5 : ( 'v7' === $GLOBALS['world'] ? 12 : ( in_array( $GLOBALS['world'], array( 'v3', 'v7', 'v8', 'v9' ), true ) ? 11 : 10 ) ) ) : $d; } function _n( $a, $b, $n ) { return 1 === (int) $n ? $a : $b; } function wp_style_is() { return ! getenv( 'TQ_INLINE' ); } function wp_script_is() { return true; } function wp_enqueue_script( $h = "" ) { $GLOBALS["enq_js"][] = $h; }
if ( ! function_exists( 'is_user_logged_in' ) ) { function is_user_logged_in() { return true; } }
function esc_attr_e( $s ) { echo esc_attr( $s ); } function esc_attr__( $s ) { return esc_attr( $s ); } function add_shortcode() {} function add_action() {} function add_filter() {} function disabled( $d ) { if ( $d ) { echo ' disabled="disabled"'; } } function selected( $a, $b = true ) { if ( (string) $a === (string) $b ) { echo ' selected="selected"'; } }
function rest_url( $p ) { return 'https://example.test/wp-json/' . $p; } function wp_create_nonce() { return 'abc123def0'; } function admin_url( $p ) { return 'https://example.test/wp-admin/' . $p; }
function add_query_arg( $k, $v, $u ) { return $u . '?' . $k . '=' . $v; } function wp_json_encode( $v ) { return json_encode( $v ); }
if ( ! function_exists( 'sanitize_html_class' ) ) { function sanitize_html_class( $c ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c ); } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://example.test' . $p; } }
if ( ! function_exists( 'get_userdata' ) ) { function get_userdata( $u ) { return (object) array( 'ID' => 10, 'display_name' => 'alex.k' ); } }
if ( ! function_exists( 'number_format_i18n' ) ) { function number_format_i18n( $n, $d = 0 ) { return number_format( (float) $n, $d ); } }
function wp_list_pluck( $l, $f ) { return array_map( function ( $x ) use ( $f ) { return $x[ $f ]; }, $l ); }

if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }
function wp_timezone_string() { return 'Africa/Kigali'; }
$GLOBALS['wpdb'] = new class { public $prefix = 'wp_'; function get_var( $q ) { return false !== strpos( is_array( $q ) ? $q[0] : $q, 'tq_notifications' ) ? '3' : null; } function prepare( $q, $args ) { return array( $q, (array) $args ); } function get_results( $p ) { $ids = array_map( 'intval', $p[1] ); $long = getenv( 'TQ_LONGFB' ) ? str_repeat( 'Explain how the robot turns at each corner and why the distance matters for the castle route. ', 6 ) : ''; $rows = array(); if ( getenv( 'TQ_HOME' ) === 'progress' ) { $rows[] = array( 'id' => 1, 'item_id' => 15, 'submission_id' => 1, 'reviewer_id' => 30, 'decision' => 'verified', 'comment' => 'Synthetic note: clear steps, well done.', 'created_at' => '2026-12-21 09:00:00' ); $rows[] = array( 'id' => 2, 'item_id' => 16, 'submission_id' => 2, 'reviewer_id' => 30, 'decision' => 'revision', 'comment' => '' !== $long ? $long : 'Synthetic note: add one more test and say what changed.', 'created_at' => '2026-12-22 10:30:00' ); $rows[] = array( 'id' => 3, 'item_id' => 999, 'submission_id' => 3, 'reviewer_id' => 30, 'decision' => 'revision', 'comment' => 'OTHER LEARNER NOTE', 'created_at' => '2026-12-23 10:30:00' ); } return array_values( array_filter( $rows, function ( $r ) use ( $ids ) { return in_array( (int) $r['item_id'], $ids, true ); } ) ); } };
spl_autoload_register( function ( $c ) { $p = 'Tangnest\\ThinkingQuest\\'; if ( 0 === strpos( $c, $p ) ) { require TQ_PLUGIN_DIR . 'src/' . str_replace( '\\', '/', substr( $c, strlen( $p ) ) ) . '.php'; } } );
use Tangnest\ThinkingQuest\Frontend\ChapterShortcode; use Tangnest\ThinkingQuest\Domain\WorkService;
$content = require TQ_PLUGIN_DIR . 'content/chapter-01/v2.php';
$content3 = require TQ_PLUGIN_DIR . 'content/chapter-01/v3.php';
$prop = function ( $obj, $p, $v ) { $x = new ReflectionProperty( $obj, $p ); $x->setAccessible( true ); $x->setValue( $obj, $v ); };
$work = ( new ReflectionClass( WorkService::class ) )->newInstanceWithoutConstructor();
$prop( $work, 'content', new class( $content, $content3 ) { private $c; private $c3; function __construct( $c, $c3 ) { $this->c = $c; $this->c3 = $c3; } function published_for() { return array( 'id' => 9, 'chapter_id' => 1, 'version_no' => 2, 'schema_version' => 2, 'content' => $this->c ); } function activity_version_for() { return in_array( $GLOBALS['world'], array( 'v3', 'v7', 'v8', 'v9' ), true ) ? array( 'id' => 13, 'chapter_id' => 1, 'version_no' => 3, 'schema_version' => 3, 'content' => $this->c3 ) : null; } function version( $ch, $id ) { return 13 === (int) $id ? $this->activity_version_for() : ( 9 === (int) $id ? $this->published_for() : null ); } } );
$GLOBALS['mode'] = $mode;
$prop( $work, 'items', new class { function ensure( $course, $user, $ch, $keys ) { $out = array(); foreach ( $keys as $i => $k ) { $out[ $k ] = array( 'id' => 15 + $i, 'course_id' => 5, 'user_id' => 10, 'chapter_id' => 1, 'item_key' => $k, 'status' => ( 'unlocked' === $GLOBALS['mode'] && 0 === strpos( $k, 'activity-' ) ) ? 'verified' : ( getenv( 'TQ_HOME' ) === 'progress' ? ( array( 'activity-1' => 'verified', 'activity-2' => 'revision' )[ $k ] ?? 'draft' ) : 'draft' ), 'draft' => ( getenv( 'TQ_HOME' ) === 'progress' && in_array( $k, array( 'activity-3', 'stage-1' ), true ) ) ? array( 'text' => 'synthetic' ) : null, 'current_submission_id' => 0, 'file_id' => 0, 'content_version_id' => 0, 'lock_version' => 0, 'created_at' => '', 'updated_at' => '2026-12-23 10:00:00' ); } return $out; } } );
$prop( $work, 'access', null );
$sc = ( new ReflectionClass( ChapterShortcode::class ) )->newInstanceWithoutConstructor();
$prop( $sc, 'chapters', new class { function programme_title() { return 'Foundation Programme 2027'; } function published() { return $GLOBALS['comms_chapters'] ?? array(); } function find_by_slug() { return array( 'id' => 1, 'slug' => 'chapter-01', 'position' => 1, 'title' => 'I Can Control a Robot', 'programme_id' => 1, 'tutor_course_id' => 5, 'tutor_lesson_id' => 77, 'published_version_id' => 9, 'status' => 'published' ); } function all() { $out = array( array( 'id' => 1, 'slug' => 'chapter-01', 'position' => 1, 'title' => 'I Can Control a Robot', 'programme_id' => 1, 'status' => 'published' ) ); for ( $n = 2; $n <= 6; $n++ ) { $out[] = array( 'id' => $n, 'slug' => 'chapter-0' . $n, 'position' => $n, 'title' => 'Chapter ' . $n, 'programme_id' => 1, 'status' => 'unpublished' ); } return $out; } } );
$prop( $sc, 'access', new class { function can_view_chapter() { return true; } function subject_for_chapter() { if ( 'teacher' === $GLOBALS['mode'] ) { return new Tangnest\ThinkingQuest\Access\Subject( 30, false, false, false, true, true ); } return new Tangnest\ThinkingQuest\Access\Subject( 10, 'preview' === $GLOBALS['mode'], false, 'preview' !== $GLOBALS['mode'], false, true ); } function can_review_chapter() { return 'teacher' === $GLOBALS['mode']; } function subject_for_course( $c ) { return $this->subject_for_chapter(); } function role_label() { return 'preview' === $GLOBALS['mode'] ? 'Administrator' : ( 'teacher' === $GLOBALS['mode'] ? 'Instructor' : 'Learner' ); } } );
$GLOBALS['preview_js'] = ( in_array( $GLOBALS['world'], array( 'v3', 'v7', 'v8', 'v9' ), true ) ? '<script>window.__V3=true;window.__CONTENT3=' . json_encode( $content3, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';</script>' : '' ) . ( 'teacher' === $mode ? '<script>window.__previewMode=true;window.__teacher=true;</script>' : '' ) . ( 'feedback' === $mode ? '<script>window.__fb=true;</script>' : '' ) . ( 'preview' === $mode ? '<script>window.__previewMode=true;</script>' : '' ) . ( 'unlocked' === $mode ? '<script>window.__unlock=true;</script>' : '' );
$GLOBALS['preview_js'] .= getenv( 'TQ_STATUSES' ) ? '<script>window.__statuses=' . getenv( 'TQ_STATUSES' ) . ';</script>' : '';
$GLOBALS['preview_js'] .= ( getenv( 'TQ_HOME' ) === 'progress' ? '<script>window.__prog=true;</script>' : '' ) . ( getenv( 'TQ_LONGFB' ) ? '<script>window.__longfb=true;</script>' : '' );
$prop( $sc, 'progress', new class { function create_if_missing() { return array( 'id' => 12 ); } function position() { $p = getenv( 'TQ_POS' ); if ( ! $p ) { return null; } $x = explode( ':', $p ); return array( 'resume_kind' => $x[0], 'resume_key' => $x[1] ?? '', 'resume_step' => $x[2] ?? '', 'resume_field' => $x[3] ?? '', 'resume_content_version_id' => (int) ( $x[4] ?? 13 ), 'resume_at' => '2026-12-24 10:00:00' ); } } );
$prop( $sc, 'normalizer', new class { function recover_named( $a ) { return $a; } function clean_value( $v ) { return $v; } } );
$prop( $sc, 'work', $work );
$prop( $sc, 'home', new Tangnest\ThinkingQuest\Frontend\ChapterHome() );
$prop( $sc, 'adapter', new class { function account_url( $p ) { return 'dash-landing84.html?p=' . $p; } function logout_url() { return 'dash-landing84.html?p=logout'; } function switch_view_request() { return array( 'url' => 'admin-ajax.test', 'action' => 'tutor_switch_profile', 'field' => '_tutor_nonce', 'value' => 'n0nce' ); } function is_kids_mode() { return false; } function svg_icon( $n, $s ) { return '' === (string) $n ? '' : '<svg class="tq-mock-ticon" width="' . (int) $s . '" height="' . (int) $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/></svg>'; } function instructor_nav_items() { $d = 'dash-landing84.html?p='; $n = array( 'my-courses' => array( 'title' => 'Courses', 'url' => $d . 'my-courses', 'icon' => 'book', 'active_icon' => 'book' ), 'announcements' => array( 'title' => 'Announcements', 'url' => $d . 'announcements', 'icon' => 'bell', 'active_icon' => 'bell' ), 'quiz-attempts' => array( 'title' => 'Quiz Attempts', 'url' => $d . 'quiz-attempts', 'icon' => 'quiz', 'active_icon' => 'quiz' ), 'discussions' => array( 'title' => 'Discussions', 'url' => $d . 'discussions', 'icon' => 'chat', 'active_icon' => 'chat' ) ); if ( getenv( 'TQ_PRO' ) ) { foreach ( array( 'zoom' => 'Zoom', 'assignments' => 'Assignments', 'certificate' => 'Certificate', 'analytics' => 'Analytics', 'my-bundles' => 'Bundles', 'mystery-addon' => 'Mystery add-on' ) as $k => $t ) { $n[ $k ] = array( 'title' => $t, 'url' => $d . $k, 'icon' => 'x', 'active_icon' => 'x' ); } } return $n; } function course_title( $id ) { return 5 === (int) $id ? 'Computer Science with VEX' : ( 6 === (int) $id ? 'Synthetic Second Course' : '' ); } function discussions_url() { return 'dash-landing84.html?p=question-answer'; } function course_url( $id ) { return 5 === (int) $id ? 'https://example.test/courses/computer-science/' : ''; } function ajax_nonce() { return 'n0nce'; } function dashboard_url( $s = '' ) { return getenv( 'TQ_DASHURL' ) ?: 'dash-landing.html'; } function lesson_url( $id ) { return getenv( 'TQ_LESSONURL' ) ?: 'https://example.test/lesson/chapter-1/'; } } );
if ( in_array( $GLOBALS['world'], array( 'v8', 'v9' ), true ) ) {
	// 0.8.4: the real HomeService::preview_panel() over the real QuestHomeProvider (mock data).
	$qp = ( new ReflectionClass( Tangnest\ThinkingQuest\Frontend\Home\QuestHomeProvider::class ) )->newInstanceWithoutConstructor();
	$GLOBALS['pv_users'] = array();
	$lesson_u = getenv( 'TQ_LESSONURL' ) ?: 'https://example.test/lesson/chapter-1/';
	$prop( $qp, 'adapter', new class( $lesson_u ) { private $u; function __construct( $u ) { $this->u = $u; } function lesson_url( $id ) { return 77 === (int) $id ? $this->u : ''; } function lesson_title( $id ) { return 'Chapter 1 lesson'; } } );
	$prop( $qp, 'chapters', new class { function find_mapped_by_course( $c ) { return array( array( 'id' => 1, 'slug' => 'chapter-01', 'position' => 1, 'title' => 'I Can Control a Robot', 'programme_id' => 1, 'tutor_course_id' => 5, 'tutor_lesson_id' => 77, 'published_version_id' => 9, 'status' => 'published' ), array( 'id' => 2, 'slug' => 'chapter-02', 'position' => 2, 'title' => 'Chapter 2', 'programme_id' => 1, 'tutor_course_id' => 5, 'tutor_lesson_id' => 79, 'published_version_id' => 0, 'status' => 'unpublished' ) ); } } );
	$prop( $qp, 'progress', new class { function places_for_course( $c, $u ) { $GLOBALS['pv_users'][] = $u; return array(); } } );
	$prop( $qp, 'items', new class { function for_learner( $c, $u, $ch ) { $GLOBALS['pv_users'][] = $u; return array(); } } );
	$prop( $qp, 'content', $GLOBALS['work_content'] = new class( $content, $content3 ) { private $c; private $c3; function __construct( $c, $c3 ) { $this->c = $c; $this->c3 = $c3; } function published_for() { return array( 'id' => 9, 'chapter_id' => 1, 'version_no' => 2, 'schema_version' => 2, 'content' => $this->c ); } function activity_version_for() { return array( 'id' => 13, 'chapter_id' => 1, 'version_no' => 3, 'schema_version' => 3, 'content' => $this->c3 ); } } );
	$prop( $qp, 'places', new class { function for_chapter( $c, $u, $ch ) { $GLOBALS['pv_users'][] = $u; return array(); } } );
	$prop( $qp, 'access', new class { function can_view_chapter() { return true; } } );
	$hs = ( new ReflectionClass( Tangnest\ThinkingQuest\Frontend\Home\HomeService::class ) )->newInstanceWithoutConstructor();
	$prop( $hs, 'adapter', new class { function published_courses( $ids ) { return in_array( 5, $ids, true ) ? array( 5 => array( 'id' => 5, 'title' => 'Synthetic Quest Course', 'url' => 'https://example.test/courses/computer-science/' ) ) : array(); } function lesson_url( $id ) { return 77 === (int) $id ? ( getenv( 'TQ_LESSONURL' ) ?: 'l120-learner.html' ) : ''; } } );
	$prop( $hs, 'providers', array( $qp ) );
	$prop( $hs, 'chapters', new class { function find( $id ) { return 1 === (int) $id ? array( 'id' => 1, 'slug' => 'chapter-01', 'position' => 1, 'title' => 'I Can Control a Robot', 'programme_id' => 1, 'tutor_course_id' => 5, 'tutor_lesson_id' => 77, 'published_version_id' => 9, 'status' => 'published' ) : null; } } ); // 0.12.0: badges row.
	$GLOBALS['hs'] = $hs;
	$prop( $sc, 'dash', new class { function shows_home() { return ! getenv( 'TQ_MODERN' ) && ! in_array( $GLOBALS['mode'], array( 'preview', 'teacher' ), true ); } function preview_panel( $c, $ch ) { return $GLOBALS['hs']->preview_panel( $c, $ch ); } } ); $prop( $sc, 'places', new class { function for_chapter() { return (array) json_decode( (string) getenv( 'TQ_PLACES' ), true ); } } ); }
// 0.8.3: the real TutorDashboard::lesson_menu() over a mock Tutor (TQ_SHELL=1).
if ( getenv( 'TQ_SHELL' ) && in_array( $GLOBALS['world'], array( 'v8', 'v9' ), true ) ) {
	$td = ( new ReflectionClass( Tangnest\ThinkingQuest\Integration\TutorDashboard::class ) )->newInstanceWithoutConstructor();
	$prop( $td, 'adapter', new class {
		function dashboard_nav_items() { if ( in_array( $GLOBALS['mode'], array( 'preview', 'teacher' ), true ) ) { return array( 'index' => array( 'title' => 'Home', 'url' => 'x', 'icon' => 'home', 'active_icon' => 'home' ), 'my-courses' => array( 'title' => 'My Courses', 'url' => 'x', 'icon' => 'book', 'active_icon' => 'book' ), 'announcements' => array( 'title' => 'Announcements', 'url' => 'x', 'icon' => 'bell', 'active_icon' => 'bell' ), 'quiz-attempts' => array( 'title' => 'Quiz Attempts', 'url' => 'x', 'icon' => 'quiz', 'active_icon' => 'quiz' ) ); } $d = getenv( 'TQ_DASHURL' ) ?: 'dash-landing.html'; $n = array( 'index' => array( 'title' => 'Home', 'url' => $d, 'icon' => 'home', 'active_icon' => 'home-fill' ), 'courses' => array( 'title' => 'Courses', 'url' => $d . '?p=courses', 'icon' => 'book', 'active_icon' => 'book-fill' ), 'tq-tool-vault' => array( 'title' => 'Tool Vault', 'url' => 'https://example.test/lesson/#tq-vault', 'icon' => 'bulb-line', 'active_icon' => 'bulb' ) ); if ( getenv( 'TQ_PRO' ) ) { $n['calendar'] = array( 'title' => 'Calendar', 'url' => $d . '?p=calendar', 'icon' => 'calendar', 'active_icon' => 'calendar' ); } $n['discussions'] = array( 'title' => 'Discussions', 'url' => $d . '?p=discussions', 'icon' => 'chat', 'active_icon' => 'chat' ); $n['reviews'] = array( 'title' => 'Reviews', 'url' => 'x', 'icon' => 'star', 'active_icon' => 'star' ); return $n; }
		function learner_nav_items() { $GLOBALS['learner_nav_called'] = true; $d = getenv( 'TQ_DASHURL' ) ?: 'dash-landing.html'; $n = array( 'index' => array( 'title' => 'Home', 'url' => $d, 'icon' => 'home', 'active_icon' => 'home-fill' ), 'courses' => array( 'title' => 'Courses', 'url' => $d . '?p=courses', 'icon' => 'book', 'active_icon' => 'book-fill' ) ); if ( getenv( 'TQ_PRO' ) ) { $n['calendar'] = array( 'title' => 'Calendar', 'url' => $d . '?p=calendar', 'icon' => 'calendar', 'active_icon' => 'calendar' ); } $n['discussions'] = array( 'title' => 'Discussions', 'url' => $d . '?p=discussions', 'icon' => 'chat', 'active_icon' => 'chat' ); return $n; }
		function course_archive_url() { return 'https://example.test/courses/'; }
		function account_url( $p ) { return ( getenv( 'TQ_DASHURL' ) ?: 'dash-landing.html' ) . '?p=' . $p; }
		function logout_url() { return ( getenv( 'TQ_DASHURL' ) ?: 'dash-landing.html' ) . '?p=logout'; }
		function shows_dashboard_site_header() { return false; }
		function has_dark_brand_logo() { return false; }
		function template_html( $n ) { return '<span class="tutor-brand-logo" aria-label="Tangnest STEM Academy"><span class="tutor-brand-logo-light"><span class="site-title">Tangnest STEM Academy</span></span><span class="tutor-brand-logo-dark"><span class="site-title">Tangnest STEM Academy</span></span></span>'; }
		function svg_icon( $n, $size ) { return '' === (string) $n ? '' : '<svg class="tutor-icon" data-icon="' . esc_attr( $n ) . '" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none"><path d="M4 5h16v14H4z M8 10h8" stroke="currentColor" stroke-width="2"/></svg>'; }
		function is_kids_mode() { return ! getenv( 'TQ_STAFF_MODERN' ); }
	} );
	$prop( $td, 'home', new class { function exam_url() { return getenv( 'TQ_EXAM' ) ? ( getenv( 'TQ_LESSONURL' ) ?: 'l130-learner.html' ) . '#tq-exam' : ''; } function badges_url() { return getenv( 'TQ_BADGES' ) ? ( getenv( 'TQ_LESSONURL' ) ?: 'l120-learner.html' ) . '#tq-badges' : ''; } function comms_url( $h ) { return getenv( 'TQ_COMMS' ) ? ( getenv( 'TQ_LESSONURL' ) ?: 'l110-learner.html' ) . $h : ''; } function live_url() { return getenv( 'TQ_LIVE' ) ? ( getenv( 'TQ_LESSONURL' ) ?: 'l100-learner.html' ) . '#tq-live' : ''; } function shows_home() { return ! getenv( 'TQ_MODERN' ) && ! in_array( $GLOBALS['mode'], array( 'preview', 'teacher' ), true ); } } );
	$prop( $sc, 'lesson_menu', array( $td, 'lesson_menu' ) );
}
if ( getenv( 'TQ_LIVE' ) ) {
	$lv = ( new ReflectionClass( Tangnest\ThinkingQuest\Domain\LiveService::class ) )->newInstanceWithoutConstructor();
	$ch100 = array( 'id' => 1, 'slug' => 'chapter-01', 'position' => 1, 'title' => 'I Can Control a Robot', 'programme_id' => 1, 'tutor_course_id' => 5, 'tutor_lesson_id' => 77, 'published_version_id' => 9, 'status' => 'published' );
	$ch101 = array( 'id' => 2, 'slug' => 'chapter-02', 'position' => 2, 'title' => 'Loops', 'programme_id' => 1, 'tutor_course_id' => 6, 'tutor_lesson_id' => 88, 'published_version_id' => 10, 'status' => 'published' );
	$prop( $lv, 'chapters', new class( array( $ch100, $ch101 ) ) { private $c; function __construct( $c ) { $this->c = $c; } function find_mapped_by_course( $id ) { return array_values( array_filter( $this->c, function ( $x ) use ( $id ) { return (int) $x['tutor_course_id'] === (int) $id; } ) ); } function published() { return $this->c; } } );
	$prop( $lv, 'access', new class { function can_manage_sessions( $c ) { return 'teacher' === ( getenv( 'TQ_VIEW' ) ?: '' ) || 'preview' === $GLOBALS['mode']; } function can_view_sessions( $c ) { return true; } } );
	$prop( $lv, 'adapter', new class { function course_title( $c ) { return 5 === (int) $c ? 'Computer Science & Virtual Robotics' : 'Synthetic Second Course'; } function lesson_url( $id ) { return 'l100-learner.html'; } } );
	$sc->set_live( $lv );
}
if ( getenv( 'TQ_COMMS' ) ) {
	// 0.11.0: the real CommsState over the real MessageService / DiscussionService with mock stores.
	$GLOBALS['comms_chapters'] = array(
		array( 'id' => 1, 'slug' => 'chapter-01', 'position' => 1, 'title' => 'I Can Control a Robot', 'programme_id' => 1, 'tutor_course_id' => 5, 'tutor_lesson_id' => 77, 'published_version_id' => 9, 'status' => 'published' ),
		array( 'id' => 2, 'slug' => 'chapter-02', 'position' => 2, 'title' => 'Loops', 'programme_id' => 1, 'tutor_course_id' => 6, 'tutor_lesson_id' => 88, 'published_version_id' => 10, 'status' => 'published' ),
	);
	$tch = 'teacher' === $GLOBALS['mode'];
	$ms  = ( new ReflectionClass( Tangnest\ThinkingQuest\Domain\MessageService::class ) )->newInstanceWithoutConstructor();
	$prop( $ms, 'managed', $tch ? array( 5 => array( 'id' => 5, 'title' => 'Computer Science & Virtual Robotics' ), 6 => array( 'id' => 6, 'title' => 'Synthetic Second Course' ) ) : array() );
	$prop( $ms, 'chapters', new class { function find_mapped_by_course( $id ) { return array_values( array_filter( $GLOBALS['comms_chapters'], function ( $x ) use ( $id ) { return (int) $x['tutor_course_id'] === (int) $id; } ) ); } } );
	$prop( $ms, 'threads', new class { function summaries_for_learner( $u ) { return array(
		array( 'id' => 11, 'chapter_id' => 1, 'context_type' => 'activity_step', 'context_id' => 15, 'context_key' => 'predict', 'unread' => 2, 'total' => 3 ),
		array( 'id' => 12, 'chapter_id' => 1, 'context_type' => 'activity_step', 'context_id' => 15, 'context_key' => 'test', 'unread' => 0, 'total' => 2 ),
		array( 'id' => 14, 'chapter_id' => 1, 'context_type' => 'project_stage', 'context_id' => 18, 'context_key' => 'stage-1', 'unread' => 1, 'total' => 2 ),
	); } } );
	$prop( $ms, 'items', new class { function find( $id ) { $k = array( 15 => 'activity-1', 16 => 'activity-2', 17 => 'activity-3', 18 => 'stage-1' ); return isset( $k[ $id ] ) ? array( 'id' => $id, 'item_key' => $k[ $id ], 'chapter_id' => 1, 'course_id' => 5, 'user_id' => 10 ) : null; } } );
	$prop( $ms, 'access', new class { function can_manage_sessions( $c ) { return 'teacher' === $GLOBALS['mode']; } } );
	$ds = ( new ReflectionClass( Tangnest\ThinkingQuest\Domain\DiscussionService::class ) )->newInstanceWithoutConstructor();
	$prop( $ds, 'messages', $ms );
	$prop( $ds, 'access', new class { function can_view_sessions( $c ) { return 5 === (int) $c || 'teacher' === $GLOBALS['mode']; } function can_manage_sessions( $c ) { return 'teacher' === $GLOBALS['mode']; } } );
	Tangnest\ThinkingQuest\Domain\CommsState::init( $ms, $ds );
	$cnt = new ReflectionProperty( Tangnest\ThinkingQuest\Domain\CommsState::class, 'counts' ); $cnt->setAccessible( true );
	$cnt->setValue( null, array( 'messages' => $tch ? 0 : 3, 'teacher' => $tch ? 3 : 0, 'waiting' => $tch ? 2 : 0 ) );
}
if ( getenv( 'TQ_BADGES' ) ) {
	// 0.12.0: the real BadgeState / BadgeService (config only) with mock access and awards.
	$bsv = ( new ReflectionClass( Tangnest\ThinkingQuest\Domain\BadgeService::class ) )->newInstanceWithoutConstructor();
	$prop( $bsv, 'access', new class { function open( $c ) { return true; } function can_review_chapter( $c, $log = false ) { return 'teacher' === $GLOBALS['mode']; } function subject_for_course( $c ) { return (object) array( 'tutor_available' => true, 'is_enrolled' => 'learner' === $GLOBALS['mode'] ); } } );
	$prop( $bsv, 'awards', new class { function for_learner( $u ) { return getenv( 'TQ_UNSEEN' ) ? array(
		array( 'id' => 71, 'chapter_id' => 1, 'badge' => 'planner', 'awarded_at' => '2027-01-02 09:00:00', 'seen_at' => '2027-01-02 10:00:00', 'revoked_at' => null ),
		array( 'id' => 72, 'chapter_id' => 1, 'badge' => 'detective', 'awarded_at' => '2027-01-03 09:00:00', 'seen_at' => null, 'revoked_at' => null ),
	) : array(); } } );
	Tangnest\ThinkingQuest\Domain\BadgeState::init( $bsv );
	$GLOBALS['preview_js'] .= getenv( 'TQ_UNSEEN' ) ? '<script>window.__bgUnseen=true;</script>' : '';
}
if ( getenv( 'TQ_EXAM' ) ) {
	// 0.13.0: the real ExamState / ExamService (page facts only) over mock stores; the routes are mockexam.js.
	$exs = ( new ReflectionClass( Tangnest\ThinkingQuest\Domain\ExamService::class ) )->newInstanceWithoutConstructor();
	$prop( $exs, 'access', new class { function open( $c ) { return true; } function can_review_chapter( $c, $log = false ) { return 'teacher' === $GLOBALS['mode']; } function subject_for_course( $c ) { return (object) array( 'tutor_available' => true, 'is_enrolled' => in_array( $GLOBALS['mode'], array( 'learner', 'unlocked' ), true ) ); } } );
	$prop( $exs, 'private', new class { function newest_stored_id( $c ) { return getenv( 'TQ_EXAM_SOON' ) ? 0 : 5; } function stored_content( $id ) { return array( 'id' => 5, 'chapter_id' => 1, 'version_no' => 1, 'content' => require TQ_PLUGIN_DIR . 'tests/Unit/private-fixture.php' ); } } );
	$prop( $exs, 'exams', new class { function for_learner( $u, $c ) { return getenv( 'TQ_EXAM_REL' ) ? array( array( 'id' => 1, 'status' => 'released', 'passed' => 1, 'total' => 80 ) ) : array(); } function for_chapter( $course, $c ) { return array( array( 'learner_id' => 101, 'status' => 'submitted' ), array( 'learner_id' => 102, 'status' => 'submitted' ), array( 'learner_id' => 103, 'status' => 'released' ) ); } } );
	$prop( $exs, 'cache', array( 'l1' => array( 101 => 'Synthetic Learner 101', 102 => 'Synthetic Learner 102', 103 => 'Synthetic Learner 103', 104 => 'Synthetic Learner 104', 105 => 'Synthetic Learner 105', 106 => 'Synthetic Learner 106' ) ) );
	Tangnest\ThinkingQuest\Domain\ExamState::init( $exs );
}
if ( getenv( 'TQ_REPORTS' ) ) {
	// 0.14.0: the real ReportState / ReportService (page facts only: the review rule of the badge service); routes are mockreports.js.
	$rps = ( new ReflectionClass( Tangnest\ThinkingQuest\Domain\ReportService::class ) )->newInstanceWithoutConstructor();
	$prop( $rps, 'badges', $bsv );
	Tangnest\ThinkingQuest\Domain\ReportState::init( $rps );
}

$html = $sc->render( array( 'chapter' => 'chapter-01' ) );
$base = 'file:///' . str_replace( '\\', '/', TQ_PLUGIN_DIR );
$json = json_encode( $content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
$head = "<!DOCTYPE html><html lang=\"en-GB\"" . ( getenv( 'TQ_KIDSHTML' ) ? ' data-tutor-ui="kids"' : '' ) . "><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">";
$hostile = "button,input,textarea,select,a{color:red;background:yellow;border-radius:0;font-family:serif} h2,h3,h4{font-size:9px;text-transform:uppercase;font-family:serif;letter-spacing:.3em} ul,ol{margin:40px;padding:40px} li{margin:20px}" . ( getenv( 'TQ_THEMEFONT' ) ? ' body,h1,h2,h3,h4,h5,h6,button,input,select,textarea{font-family:Inter,Arial,sans-serif}' : '' );
$ours = "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/chapter.css\"><link rel=\"stylesheet\" href=\"{$base}assets/src/styles/work.css\"><link rel=\"stylesheet\" href=\"{$base}assets/src/styles/workspace.css\">" . ( getenv( 'TQ_LIVE' ) ? "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/live.css\">" : '' ) . ( getenv( 'TQ_COMMS' ) ? "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/comms.css\">" : '' ) . ( getenv( 'TQ_BADGES' ) ? "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/badges.css\">" : '' ) . ( getenv( 'TQ_EXAM' ) ? "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/exam.css\">" : '' ) . ( getenv( 'TQ_REPORTS' ) ? "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/reports.css\">" : '' ) . ( getenv( 'TQ_SHELL' ) && ! getenv( 'TQ_OFF' ) && ! getenv( 'TQ_MODERN' ) ? "<link rel=\"stylesheet\" href=\"{$base}assets/src/styles/lesson-shell.css\">" : '' ) . ( getenv( 'TQ_SHELL' ) && ! getenv( 'TQ_OFF' ) && ! getenv( 'TQ_INLINE' ) ? "<link rel=\"stylesheet\" id=\"tq-fonts-css\" href=\"{$base}assets/src/styles/fonts.css\">" : '' );
$scripts = ( 'teacher' === ( getenv( 'TQ_VIEW' ) ?: '' ) ? "<script src=\"{$base}assets/src/teacher/staff.js\"></script>" : '' ) . "<script src=\"{$base}assets/src/shared/route-math.js\"></script><script src=\"{$base}assets/src/shared/castle-map.js\"></script><script src=\"{$base}assets/src/learner/project.js\"></script><script src=\"{$base}assets/src/teacher/review.js\"></script><script src=\"{$base}assets/src/learner/activity3.js\"></script><script src=\"{$base}assets/src/learner/workspace.js\"></script><script src=\"{$base}assets/src/learner/work.js\"></script>";
if ( getenv( 'TQ_LIVE' ) ) {
	preg_match_all( "/'(\\w+)'\\s*=>\\s*__\\( '([^']*)'/", file_get_contents( TQ_PLUGIN_DIR . 'src/Frontend/NotificationBell.php' ), $bm );
	$bell = array( 'rest' => 'https://example.test/wp-json/tangnest-quest/v1/', 'nonce' => 'abc123def0', 'i18n' => array_combine( $bm[1], $bm[2] ) );
	$scripts = str_replace( "<script src=\"{$base}assets/src/learner/work.js\">", "<script src=\"{$base}assets/src/learner/live.js\"></script>" . ( getenv( 'TQ_COMMS' ) ? "<script src=\"{$base}assets/src/learner/comms.js\"></script>" : '' ) . ( getenv( 'TQ_BADGES' ) ? "<script src=\"{$base}assets/src/learner/badges.js\"></script>" : '' ) . ( getenv( 'TQ_EXAM' ) ? "<script src=\"{$base}assets/src/learner/exam.js\"></script>" : '' ) . ( getenv( 'TQ_REPORTS' ) ? "<script src=\"{$base}assets/src/learner/reports.js\"></script>" : '' ) . "<script src=\"{$base}assets/src/learner/work.js\">", $scripts )
		. '<script>window.tqBell=' . json_encode( $bell ) . ';</script>' . "<script src=\"{$base}assets/src/shared/bell.js\"></script>";
}
if ( 'plain' === $page ) {
	echo $head . $ours
		. "<style>body{margin:0;background:#eef6fb;font-family:sans-serif} .page{max-width:1000px;margin:0 auto;padding:16px} $hostile</style>"
		. "<script>window.__CONTENT=$json;</script>" . $GLOBALS['preview_js'] . "<script src=\"mock.js\"></script><script src=\"mockreview.js\"></script>" . ( 'v9' === $GLOBALS['world'] ? "<script src=\"mockstep.js\"></script>" : "" ) . ( getenv( 'TQ_LIVE' ) ? ( 'teacher' === ( getenv( 'TQ_VIEW' ) ?: '' ) ? '<script>window.__liveManage=true;</script>' : '' ) . "<script src=\"mocklive.js\"></script>" . ( getenv( 'TQ_COMMS' ) ? '<script src="mockcomms.js"></script>' : '' ) . ( getenv( 'TQ_BADGES' ) ? '<script src="mockbadges.js"></script>' : '' ) . ( getenv( 'TQ_EXAM' ) ? '<script src="mockexam.js"></script>' : '' ) . ( getenv( 'TQ_REPORTS' ) ? '<script src="mockreports.js"></script>' : '' ) . ( getenv( 'TQ_OV141' ) ? '<script src="mockov0141.js"></script>' : '' ) : "" ) . "</head><body><div class=\"page\">$html</div>"
		. $scripts . "<script src=\"" . ( $GLOBALS['argv'][4] ?? 'drive.js' ) . "\"></script></body></html>";
	return;
}
// Tutor 4.2.5 learning-area structure (templates/learning-area/index.php, components/header.php,
// components/sidebar.php, lesson/content.php) with Tutor's real CSS from the local copy.
$tutor = 'file:///' . str_replace( '\\', '/', __DIR__ ) . '/tutor-4.2.5/tutor/assets/css/';
$items = '';
foreach ( array( 'Welcome', 'Chapter 1: I Can Control a Robot', 'Chapter 2: Loops', 'Chapter 3: Sensors', 'Chapter 4: Decisions', 'Chapter 5: Debugging', 'Chapter 6: Final project' ) as $i => $t ) {
	$items .= '<a class="tutor-learning-nav-item' . ( 1 === $i ? ' active' : '' ) . '" href="#">' . esc_html( $t ) . '</a>';
}
$body_class = 'lesson' === $page ? 'tq-chapter-lesson admin-bar' . ( in_array( $GLOBALS['world'], array( 'v7', 'v8', 'v9' ), true ) ? ' tq-ws' : '' ) : 'admin-bar';
echo $head . "<link rel=\"stylesheet\" href=\"{$tutor}tutor-core.min.css\"><link rel=\"stylesheet\" href=\"{$tutor}tutor-learning-area.min.css\">" . $ours
	. "<style>html{margin-top:32px} #wpadminbar{position:fixed;top:0;left:0;right:0;height:32px;z-index:99999;background:#1d2327;color:#fff;font:13px sans-serif;line-height:32px;padding-left:12px}"
	. "@media screen and (max-width:782px){html{margin-top:46px} #wpadminbar{height:46px;line-height:46px}} @media screen and (max-width:600px){#wpadminbar{position:absolute}}"
	. "body{margin:0;font-family:sans-serif} .tutor-learning-sidebar{transition:none!important} $hostile" . ( 'theme' === ( $GLOBALS['argv'][4] ?? '' ) ? ' .tutor-learning-area-content{transform:translateZ(0)}' : '' ) . "</style>"
	. "<script>window.__CONTENT=$json;</script>" . $GLOBALS['preview_js'] . "<script src=\"mock.js\"></script><script src=\"mockreview.js\"></script>" . ( 'v9' === $GLOBALS['world'] ? "<script src=\"mockstep.js\"></script>" : "" ) . ( getenv( 'TQ_LIVE' ) ? ( 'teacher' === ( getenv( 'TQ_VIEW' ) ?: '' ) ? '<script>window.__liveManage=true;</script>' : '' ) . "<script src=\"mocklive.js\"></script>" . ( getenv( 'TQ_COMMS' ) ? '<script src="mockcomms.js"></script>' : '' ) . ( getenv( 'TQ_BADGES' ) ? '<script src="mockbadges.js"></script>' : '' ) . ( getenv( 'TQ_EXAM' ) ? '<script src="mockexam.js"></script>' : '' ) . ( getenv( 'TQ_REPORTS' ) ? '<script src="mockreports.js"></script>' : '' ) . ( getenv( 'TQ_OV141' ) ? '<script src="mockov0141.js"></script>' : '' ) : "" ) . "</head>"
	. "<body class=\"$body_class\"><div id=\"wpadminbar\">Admin bar (mock)</div>"
	. "<div class=\"tutor-learning-page\"><div class=\"tutor-learning-area tutor-has-admin-bar\" id=\"tutorArea\">"
	. "<div class=\"tutor-learning-header\"><div class=\"tutor-learning-header-inner\"><div class=\"tutor-learning-header-content\"><div class=\"tutor-learning-header-back\"><a class=\"tutor-btn\" href=\"https://example.test/dashboard/\" aria-label=\"Back to dashboard\">&larr;</a></div><h5 class=\"tutor-learning-header-title tutor-my-none\">Computer Science &amp; Virtual Robotics</h5></div>"
	. "<div class=\"tutor-learning-header-toggle-mobile\"><button class=\"tutor-btn\" id=\"tutorToggle\" type=\"button\" aria-label=\"Toggle course sidebar\">=</button></div></div></div>"
	. "<div class=\"tutor-learning-area-body\"><div class=\"tutor-learning-sidebar\" id=\"tutorSidebar\"><div class=\"tutor-learning-sidebar-curriculum\"><div class=\"tutor-learning-progress\"><div class=\"tutor-learning-progress-text\"><span>14%</span> complete</div></div><div class=\"tutor-learning-nav\">$items</div></div>"
	. "<button class=\"tutor-btn tutor-expand-btn\" id=\"tutorExpand\" type=\"button\" aria-label=\"Enter fullscreen\">&laquo;</button></div>"
	. "<div class=\"tutor-learning-area-content\" role=\"main\"><div class=\"tutor-learning-area-container\"><div class=\"tutor-lesson-content\"><div class=\"tutor-lesson-content-tab\"><div class=\"tutor-tabs-content\"><div class=\"tutor-tab-panel\">$html</div></div></div></div></div></div>"
	. "</div></div></div>"
	// Stands in for Tutor's Alpine handlers: @toggle-sidebar.window, @click.outside, the fullscreen button.
	. "<script>(function(){var s=document.getElementById('tutorSidebar'),a=document.getElementById('tutorArea');"
	. "window.addEventListener('toggle-sidebar',function(){s.classList.toggle('is-open');});"
	. "document.addEventListener('click',function(e){if(!s.contains(e.target)){s.classList.remove('is-open');}});"
	. "document.getElementById('tutorToggle').addEventListener('click',function(e){e.stopPropagation();window.dispatchEvent(new CustomEvent('toggle-sidebar'));});"
	. "document.getElementById('tutorExpand').addEventListener('click',function(){a.classList.toggle('is-fullscreen');});"
	. "if(/closed/.test(location.search)){a.classList.add('is-fullscreen');}}());</script>"
	. $scripts . "<script src=\"" . ( getenv( 'TQ_DRIVER' ) ?: 'lesson.js' ) . "\"></script></body></html>";
