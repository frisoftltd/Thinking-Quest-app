<?php
/**
 * Plain PHP unit test for ShellRules (0.8.4: learner shell, staff preview shell, or the page as
 * before). No WordPress needed.
 *
 * Run: php tests/Unit/ShellRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ShellRules.php';

use Tangnest\ThinkingQuest\Domain\ShellRules as R;

$failures = 0;
$checks   = 0;

/**
 * @param string $name     Check name.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
function tq_check( $name, $expected, $actual ) {
	global $failures, $checks;
	$checks++;
	if ( $expected === $actual ) {
		echo 'PASS  ' . $name . PHP_EOL;
		return;
	}
	$failures++;
	echo 'FAIL  ' . $name . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' . PHP_EOL;
}

echo '--- mode()' . PHP_EOL;
$base = array( 'setting' => true, 'fill' => true, 'menu' => true, 'preview' => false, 'record' => true, 'shows_home' => true, 'teacher' => false );
tq_check( 'Home learner on the lesson: shell', R::SHELL, R::mode( $base ) );
tq_check( 'learner without Home (Modern, not listed): page as before', '', R::mode( array( 'shows_home' => false ) + $base ) );
tq_check( 'learner without a record: page as before', '', R::mode( array( 'record' => false ) + $base ) );
tq_check( 'setting off, learner: page as before', '', R::mode( array( 'setting' => false ) + $base ) );
tq_check( 'plain page, learner: page as before', '', R::mode( array( 'fill' => false ) + $base ) );
tq_check( 'no dashboard menu: page as before', '', R::mode( array( 'menu' => false ) + $base ) );
$pv = array( 'preview' => true, 'record' => false, 'shows_home' => false ) + $base;
tq_check( 'staff preview, setting on, lesson: preview shell', R::PREVIEW, R::mode( $pv ) );
tq_check( 'staff preview ignores shows_home (Kids/Modern of the staff member)', R::PREVIEW, R::mode( array( 'shows_home' => true ) + $pv ) );
tq_check( 'staff preview, setting off: page as before (0.7.1)', '', R::mode( array( 'setting' => false ) + $pv ) );
tq_check( 'staff preview on a plain page: page as before', '', R::mode( array( 'fill' => false ) + $pv ) );
tq_check( 'staff preview without the menu: page as before', '', R::mode( array( 'menu' => false ) + $pv ) );
tq_check( 'staff preview, teacher view asked: page as before (today\'s teacher view)', '', R::mode( array( 'teacher' => true ) + $pv ) );
tq_check( 'teacher flag never changes a learner', R::SHELL, R::mode( array( 'teacher' => true ) + $base ) );
tq_check( 'missing keys: page as before', '', R::mode( array() ) );

echo '--- teacher_view() and is_teacher_hash()' . PHP_EOL;
tq_check( 'tq_view=teacher', true, R::teacher_view( 'teacher' ) );
tq_check( 'tq_view=Teacher (case)', false, R::teacher_view( 'Teacher' ) );
tq_check( 'tq_view missing', false, R::teacher_view( null ) );
tq_check( 'tq_view array', false, R::teacher_view( array( 'teacher' ) ) );
tq_check( 'tq_view other', false, R::teacher_view( 'learner' ) );
tq_check( '#tq-teacher', true, R::is_teacher_hash( '#tq-teacher' ) );
tq_check( 'tq-learner-12', true, R::is_teacher_hash( 'tq-learner-12' ) );
tq_check( '#tq-learner-x', false, R::is_teacher_hash( '#tq-learner-x' ) );
tq_check( '#tq-home', false, R::is_teacher_hash( '#tq-home' ) );
tq_check( '#tq-teacher-1', false, R::is_teacher_hash( '#tq-teacher-1' ) );

echo '--- local_links()' . PHP_EOL;
$lesson = 'https://site.test/lesson/chapter-1/';
$panel  = array(
	'course' => array( 'id' => 5, 'url' => 'https://site.test/courses/x/' ),
	'hero'   => array( 'url' => $lesson . '#tq-activity-1' ),
	'cards'  => array(
		array( 'type' => 'activities', 'rows' => array( array( 'url' => $lesson . '#tq-activity-1' ), array( 'url' => '' ) ) ),
		array( 'type' => 'vault', 'tools' => array( array( 'url' => $lesson . '#tq-vault-drive' ) ), 'url' => $lesson . '#tq-vault' ),
		array( 'type' => 'other', 'url' => 'https://site.test/lesson/chapter-2/#tq-vault' ),
	),
);
$out = R::local_links( $panel, $lesson );
tq_check( 'hero link in-page', '#tq-activity-1', $out['hero']['url'] );
tq_check( 'activity row in-page', '#tq-activity-1', $out['cards'][0]['rows'][0]['url'] );
tq_check( 'locked row stays without a link', '', $out['cards'][0]['rows'][1]['url'] );
tq_check( 'vault tool in-page', '#tq-vault-drive', $out['cards'][1]['tools'][0]['url'] );
tq_check( 'vault card in-page', '#tq-vault', $out['cards'][1]['url'] );
tq_check( 'another lesson kept', 'https://site.test/lesson/chapter-2/#tq-vault', $out['cards'][2]['url'] );
tq_check( 'course page kept', 'https://site.test/courses/x/', $out['course']['url'] );
tq_check( 'empty lesson address: unchanged', $panel, R::local_links( $panel, '' ) );
tq_check( 'lesson address without hash is not rewritten', array( 'url' => $lesson ), R::local_links( array( 'url' => $lesson ), $lesson ) );

echo '--- 0.9.1 staff()' . PHP_EOL;
$st = array( 'setting' => true, 'steps' => true, 'logged_in' => true, 'landing' => 'https://site.test/lesson/c1/?tq_view=teacher#tq-teacher', 'admin' => false, 'ajax' => false, 'rest' => false, 'xmlrpc' => false, 'cron' => false, 'tutor_page' => true, 'instructor_view' => true );
tq_check( 'staff: all conditions', true, R::staff( $st ) );
foreach ( array( 'setting', 'steps', 'logged_in' ) as $k ) {
	tq_check( 'staff: no ' . $k, false, R::staff( array( $k => false ) + $st ) );
}
tq_check( 'staff: no landing', false, R::staff( array( 'landing' => '' ) + $st ) );
tq_check( 'staff: landing missing', false, R::staff( array_diff_key( $st, array( 'landing' => 1 ) ) ) );
foreach ( array( 'admin', 'ajax', 'rest', 'xmlrpc', 'cron' ) as $k ) {
	tq_check( 'staff: not on ' . $k, false, R::staff( array( $k => true ) + $st ) );
}
tq_check( 'staff: learner view on a Tutor page', false, R::staff( array( 'instructor_view' => false ) + $st ) );
tq_check( 'staff: view mode ignored off Tutor pages', true, R::staff( array( 'tutor_page' => false, 'instructor_view' => false ) + $st ) );
tq_check( 'staff: empty flags', false, R::staff( array() ) );

echo '--- 0.9.1 login_target()' . PHP_EOL;
$land = 'https://site.test/lesson/c1/?tq_view=teacher#tq-teacher';
$lt   = array( 'default' => 'https://site.test/wp-admin/', 'requested' => '', 'staff' => true, 'landing' => $land, 'dashboard' => 'https://site.test/dashboard/', 'admin_url' => 'https://site.test/wp-admin/', 'error' => false, 'ajax' => false, 'rest' => false, 'interim' => false, 'reauth' => false );
tq_check( 'login: nothing requested -> landing', $land, R::login_target( $lt ) );
tq_check( 'login: blank requested -> landing', $land, R::login_target( array( 'requested' => '  ' ) + $lt ) );
tq_check( 'login: dashboard home -> landing', $land, R::login_target( array( 'requested' => 'https://site.test/dashboard/' ) + $lt ) );
tq_check( 'login: dashboard home without slash -> landing', $land, R::login_target( array( 'requested' => 'https://site.test/dashboard' ) + $lt ) );
tq_check( 'login: dashboard home other scheme/case -> landing', $land, R::login_target( array( 'requested' => 'http://SITE.test/dashboard/?x=1' ) + $lt ) );
tq_check( 'login: wp-admin kept', $lt['default'], R::login_target( array( 'requested' => 'https://site.test/wp-admin/' ) + $lt ) );
tq_check( 'login: wp-admin page kept', 'https://site.test/wp-admin/edit.php', R::login_target( array( 'requested' => 'https://site.test/wp-admin/edit.php', 'default' => 'https://site.test/wp-admin/edit.php' ) + $lt ) );
tq_check( 'login: dashboard sub page kept', 'https://site.test/dashboard/my-courses/', R::login_target( array( 'requested' => 'https://site.test/dashboard/my-courses/', 'default' => 'https://site.test/dashboard/my-courses/' ) + $lt ) );
tq_check( 'login: other page kept', 'https://site.test/courses/x/', R::login_target( array( 'requested' => 'https://site.test/courses/x/', 'default' => 'https://site.test/courses/x/' ) + $lt ) );
tq_check( 'login: not staff kept', $lt['default'], R::login_target( array( 'staff' => false ) + $lt ) );
tq_check( 'login: no landing kept', $lt['default'], R::login_target( array( 'landing' => '' ) + $lt ) );
foreach ( array( 'error', 'ajax', 'rest', 'interim', 'reauth' ) as $k ) {
	tq_check( 'login: ' . $k . ' kept', $lt['default'], R::login_target( array( $k => true ) + $lt ) );
}
tq_check( 'login: no dashboard address, dashboard requested kept', 'https://site.test/dashboard/', R::login_target( array( 'dashboard' => '', 'requested' => 'https://site.test/dashboard/', 'default' => 'https://site.test/dashboard/' ) + $lt ) );
tq_check( 'login: landing never the default for a failed login', true, $land !== R::login_target( array( 'error' => true ) + $lt ) );
tq_check( 'bare: strips scheme, query, hash, slash', 'site.test/a/b', R::bare( 'HTTPS://Site.Test/a/b/?q=1#h' ) );
tq_check( 'bare: host only', 'site.test', R::bare( 'https://site.test/' ) );

echo '--- 0.9.3 staff_kind(), staff() and demo(): user kind x view x demo x setting' . PHP_EOL;
$base = array( 'setting' => true, 'steps' => true, 'logged_in' => true );
$users = array(
	// name => array( flags, expected kind ).
	'instructor with a mapped course'   => array( array( 'landing' => 'https://example.test/lesson/?tq_view=teacher#tq-teacher', 'approved_instructor' => true ), 'reviewer' ),
	'instructor without a course'       => array( array( 'landing' => '', 'approved_instructor' => true ), 'instructor' ),
	'admin with private access'         => array( array( 'landing' => 'https://example.test/lesson/?tq_view=teacher#tq-teacher', 'site_admin' => true ), 'reviewer' ),
	'admin without private access'      => array( array( 'landing' => '', 'site_admin' => true ), '' ),
	'admin who is also an instructor'   => array( array( 'landing' => '', 'site_admin' => true, 'approved_instructor' => true ), '' ),
	'pending instructor applicant'      => array( array( 'landing' => '', 'approved_instructor' => false ), '' ),
	'learner'                           => array( array( 'landing' => '' ), '' ),
);
foreach ( $users as $name => $u ) {
	$f = $u[0] + $base;
	tq_check( 'kind: ' . $name, $u[1], R::staff_kind( $f ) );
	$staffish = '' !== $u[1];
	tq_check( 'staff, lesson page: ' . $name, $staffish, R::staff( $f + array( 'tutor_page' => false ) ) );
	tq_check( 'staff, Tutor page, instructor view: ' . $name, $staffish, R::staff( $f + array( 'tutor_page' => true, 'instructor_view' => true ) ) );
	tq_check( 'staff, Tutor page, learner view: ' . $name, false, R::staff( $f + array( 'tutor_page' => true, 'instructor_view' => false ) ) );
	tq_check( 'staff, Tutor page, ?tq_demo=1: ' . $name, false, R::staff( $f + array( 'tutor_page' => true, 'instructor_view' => true, 'demo' => true ) ) );
	tq_check( 'demo, instructor view: ' . $name, false, R::demo( $f + array( 'tutor_page' => true, 'instructor_view' => true ) ) );
	tq_check( 'demo, learner view: ' . $name, $staffish, R::demo( $f + array( 'tutor_page' => true, 'instructor_view' => false ) ) );
	tq_check( 'demo, ?tq_demo=1: ' . $name, $staffish, R::demo( $f + array( 'tutor_page' => true, 'instructor_view' => true, 'demo' => true ) ) );
	tq_check( 'demo never off Tutor pages: ' . $name, false, R::demo( $f + array( 'tutor_page' => false, 'demo' => true ) ) );
	tq_check( 'setting off: no kind: ' . $name, '', R::staff_kind( array( 'setting' => false ) + $f ) );
	tq_check( 'setting off: no demo: ' . $name, false, R::demo( array( 'setting' => false, 'tutor_page' => true, 'demo' => true ) + $f ) );
	foreach ( array( 'steps', 'logged_in' ) as $k ) {
		tq_check( 'no ' . $k . ': no kind: ' . $name, '', R::staff_kind( array( $k => false ) + $f ) );
	}
	foreach ( array( 'admin', 'ajax', 'rest', 'xmlrpc', 'cron' ) as $k ) {
		tq_check( $k . ' request: no kind: ' . $name, '', R::staff_kind( array( $k => true ) + $f ) );
	}
}
tq_check( 'staff() without the 0.9.3 flags = 0.9.1 (landing decides)', array( true, false ), array( R::staff( $st ), R::staff( array( 'landing' => '' ) + $st ) ) );
tq_check( 'demo_flag: "1"', true, R::demo_flag( '1' ) );
foreach ( array( '0', '', 'yes', 'true', ' 1' ) as $v ) {
	tq_check( 'demo_flag: ' . var_export( $v, true ), false, R::demo_flag( $v ) );
}
tq_check( 'demo_flag: array', false, R::demo_flag( array( '1' ) ) );
tq_check( 'demo_flag: int', false, R::demo_flag( 1 ) );
tq_check( 'demo_flag: null', false, R::demo_flag( null ) );
tq_check( 'demo arg name', 'tq_demo', R::DEMO_ARG );
// Login landing for the instructor kind: Tutor's dashboard (the notice page) as the landing.
$li = array( 'default' => 'https://example.test/wp-admin/', 'staff' => true, 'landing' => 'https://example.test/dashboard/', 'dashboard' => 'https://example.test/dashboard/', 'admin_url' => 'https://example.test/wp-admin/' );
tq_check( 'login, instructor kind, no request: dashboard', 'https://example.test/dashboard/', R::login_target( $li + array( 'requested' => '' ) ) );
tq_check( 'login, instructor kind, wp-admin kept', 'https://example.test/wp-admin/', R::login_target( $li + array( 'requested' => 'https://example.test/wp-admin/edit.php' ) ) );
tq_check( 'login, instructor kind, other page kept', 'https://example.test/wp-admin/', R::login_target( $li + array( 'requested' => 'https://example.test/courses/x/' ) ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
