<?php
/**
 * Plain PHP unit test for 0.9.0: Frontend\Teacher\TeacherShell (teacher menu entries and markup).
 * No WordPress needed: translation and escaping functions are stubbed. Synthetic values only.
 *
 * Run: php tests/Unit/TeacherShellTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
foreach ( array( '__', 'esc_html__', 'esc_attr__' ) as $fn ) {
	if ( ! function_exists( $fn ) ) {
		eval( 'function ' . $fn . '( $s, $d = "" ) { return ' . ( '__' === $fn ? '$s' : 'htmlspecialchars( (string) $s, ENT_QUOTES, "UTF-8" )' ) . '; }' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- test stubs only.
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $s ) {
		return str_replace( array( '"', '<', '>' ), '', (string) $s );
	}
}
if ( ! function_exists( 'sanitize_html_class' ) ) {
	function sanitize_html_class( $s ) {
		return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $s );
	}
}

require dirname( __DIR__, 2 ) . '/src/Frontend/Home/DashboardChrome.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/LearnerMenu.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/Teacher/TeacherShell.php';

use Tangnest\ThinkingQuest\Frontend\Teacher\TeacherShell;

$checks   = 0;
$failures = 0;
function tcheck( $name, $expected, $actual ) {
	global $checks, $failures;
	$checks++;
	if ( $expected === $actual ) {
		echo 'PASS  ' . $name . "\n";
	} else {
		$failures++;
		echo 'FAIL  ' . $name . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ")\n";
	}
}

echo "--- entries\n";
$e    = TeacherShell::entries( array( 'project' => true, 'discussions' => 'https://example.test/dashboard/question-answer/' ) );
$keys = array_column( $e, 'key' );
tcheck( 'order', array( 'overview', 'learners', 'activities', 'projects', 'exams', 'badges', 'messages', 'reports', 'discussions' ), $keys );
tcheck( 'groups', array( 'classroom', 'classroom', 'assessment', 'assessment', 'assessment', 'assessment', 'communication', 'communication', 'communication' ), array_column( $e, 'group' ) );
$kinds = array_combine( $keys, array_column( $e, 'kind' ) );
tcheck( 'overview nav', 'nav', $kinds['overview'] );
tcheck( 'learners soon (0.9.1)', 'soon', $kinds['learners'] );
tcheck( 'activities nav', 'nav', $kinds['activities'] );
tcheck( 'projects nav', 'nav', $kinds['projects'] );
tcheck( 'exams soon', 'soon', $kinds['exams'] );
tcheck( 'badges soon', 'soon', $kinds['badges'] );
tcheck( 'messages soon', 'soon', $kinds['messages'] );
tcheck( 'reports soon', 'soon', $kinds['reports'] );
tcheck( 'discussions leave', 'leave', $kinds['discussions'] );
$urls = array_combine( $keys, array_column( $e, 'url' ) );
tcheck( 'overview url', '#tq-teacher', $urls['overview'] );
tcheck( 'activities url', '#tq-t-activities', $urls['activities'] );
tcheck( 'projects url', '#tq-t-projects', $urls['projects'] );
$e2    = TeacherShell::entries( array( 'project' => false, 'discussions' => '' ) );
$kinds = array_combine( array_column( $e2, 'key' ), array_column( $e2, 'kind' ) );
tcheck( 'no project: soon', 'soon', $kinds['projects'] );
tcheck( 'no Q&A: soon', 'soon', $kinds['discussions'] );

echo "--- markup\n";
ob_start();
( new TeacherShell() )->render(
	array(
		'id'       => '7',
		'entries'  => $e,
		'name'     => 'Test <Teacher>',
		'initials' => 'TT',
		'back_url' => 'https://example.test/',
	)
);
$h = (string) ob_get_clean();
tcheck( 'shell wrapper', true, false !== strpos( $h, 'class="tq-chapter tq-shell tq-shell--ls tq-shell--teacher" data-tq-shell' ) );
tcheck( 'logo sub', true, false !== strpos( $h, 'Teacher workspace' ) );
tcheck( 'three group captions', 3, substr_count( $h, 'class="tq-ts-cap"' ) );
tcheck( 'overview data-tq-nav', true, false !== strpos( $h, 'href="#tq-teacher" class="" data-tq-nav="teacher"' ) );
tcheck( 'activities data-tq-nav', true, false !== strpos( $h, 'data-tq-nav="t-activities"' ) );
tcheck( 'discussions leaves', true, 1 === preg_match( '/question-answer\/" class="" data-tq-leave/', $h ) );
$li = '';
foreach ( explode( '<li', $h ) as $part ) {
	if ( false !== strpos( $part, 'Examinations' ) ) {
		$li = $part;
		break;
	}
}
tcheck( 'soon not a link', false, false !== strpos( $li, '<a' ) );
tcheck( 'soon tag', true, false !== strpos( $h, 'Examinations</span><span class="tq-nav-soon__tag">' ) );
tcheck( 'name escaped', true, false !== strpos( $h, 'Test &lt;Teacher&gt;' ) && false === strpos( $h, '<Teacher>' ) );
tcheck( 'footer role', true, false !== strpos( $h, '<small>Teacher</small>' ) );
tcheck( 'phone bar', true, false !== strpos( $h, 'tq-ls--phone tq-ls--teacher' ) && false !== strpos( $h, 'data-tq-more' ) );
tcheck( 'no mail icon', false, false !== strpos( $h, 'mail' ) );

ob_start();
( new TeacherShell() )->topbar(
	array(
		'id'       => '7',
		'chapters' => array(),
		'current'  => 7,
		'display'  => '',
		'tshell'   => array( 'course' => 'Course "One"', 'learner' => 'https://example.test/lesson/#tq-home' ),
	)
);
$b = (string) ob_get_clean();
tcheck( 'bar kicker', true, false !== strpos( $b, 'Chapter workspace' ) );
tcheck( 'bar course escaped', true, false !== strpos( $b, 'Course &quot;One&quot;' ) );
tcheck( 'teacher current', true, false !== strpos( $b, 'data-tq-switch="teacher" aria-current="page"' ) );
tcheck( 'learner link', true, false !== strpos( $b, 'href="https://example.test/lesson/#tq-home" data-tq-switch="learner"' ) );
tcheck( 'topbar marker', true, false !== strpos( $b, 'data-tq-topbar' ) );

echo "\n" . ( $checks - $failures ) . ' of ' . $checks . " checks passed.\n";
exit( $failures > 0 ? 1 : 0 );
