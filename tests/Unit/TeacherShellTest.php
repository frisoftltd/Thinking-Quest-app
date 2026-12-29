<?php
/**
 * Plain PHP unit test for Frontend\Teacher\TeacherShell (0.9.0 teacher menu; 0.9.1 groups, Course
 * tools, Account, the Tutor-page context).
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

require dirname( __DIR__, 2 ) . '/src/Domain/MenuRules.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/Home/DashboardChrome.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/LearnerMenu.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/Teacher/TeacherShell.php';

use Tangnest\ThinkingQuest\Domain\MenuRules;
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

echo "--- labels and groups\n";
$lab = TeacherShell::labels();
tcheck( 'overview label', 'Class overview', $lab['overview'] );
tcheck( 'switch label', 'Switch to learner view', $lab['switch'] );
tcheck( 'group titles', array( 'classroom', 'assessment', 'communication', 'tools', 'account' ), array_keys( TeacherShell::groups() ) );

$tutor = array(
	'index'         => array( 'title' => 'Home', 'url' => 'https://example.test/dashboard/', 'icon' => 'home' ),
	'my-courses'    => array( 'title' => 'Courses', 'url' => 'https://example.test/dashboard/my-courses', 'icon' => 'courses' ),
	'quiz-attempts' => array( 'title' => 'Quiz Attempts', 'url' => 'https://example.test/dashboard/quiz-attempts', 'icon' => 'quiz' ),
	'discussions'   => array( 'title' => 'Discussions', 'url' => 'https://example.test/dashboard/discussions', 'icon' => 'qa' ),
);
$urls  = array( 'overview' => '#tq-teacher', 'activities' => '#tq-t-activities', 'projects' => '#tq-t-projects', 'profile' => 'https://example.test/dashboard/account/profile', 'settings' => 'https://example.test/dashboard/account/settings', 'switch' => 'https://example.test/dashboard/', 'logout' => 'https://example.test/logout' );
$svg   = static function ( $groups ) {
	foreach ( $groups as $g => $group ) {
		foreach ( $group['entries'] as $i => $e ) {
			if ( 'tutor' === $e['kind'] ) {
				$groups[ $g ]['entries'][ $i ]['svg'] = '<svg data-tutor-icon="' . $e['icon'] . '"></svg>';
			}
		}
	}
	return $groups;
};
$groups = $svg( MenuRules::teacher( $tutor, $urls, $lab ) );
$data   = array(
	'id'         => '7',
	'context'    => 'chapter',
	'groups'     => $groups,
	'phone'      => MenuRules::teacher_phone( $groups, 'chapter' ),
	'tools_open' => false,
	'switch'     => array( 'url' => 'https://example.test/wp-admin/admin-ajax.php', 'action' => 'tutor_switch_profile', 'field' => '_tutor_nonce', 'value' => 'n"1' ),
	'name'       => 'Test <Teacher>',
	'initials'   => 'TT',
	'back_url'   => 'https://example.test/',
);

echo "--- chapter markup\n";
$h = ( new TeacherShell() )->markup( $data );
ob_start();
( new TeacherShell() )->render( $data );
tcheck( 'render echoes markup', $h, (string) ob_get_clean() );
tcheck( 'shell wrapper', true, false !== strpos( $h, 'class="tq-chapter tq-shell tq-shell--ls tq-shell--teacher" data-tq-shell data-tq-staff="chapter"' ) );
tcheck( 'logo sub', true, false !== strpos( $h, 'Teacher workspace' ) );
tcheck( 'side marker', true, false !== strpos( $h, 'tq-ts-side" data-tq-side' ) && false !== strpos( $h, 'data-tq-side-nav' ) );
tcheck( 'four plain captions + tools', 4, substr_count( $h, 'class="tq-ts-cap"' ) );
tcheck( 'captions in order', 1, preg_match( '/Classroom<.*Assessment<.*Communication<.*Course tools<.*Account</s', $h ) );
tcheck( 'overview data-tq-nav', true, false !== strpos( $h, 'href="#tq-teacher" data-tq-nav="teacher" class=""' ) );
tcheck( 'overview label in menu', true, false !== strpos( $h, '<span>Class overview</span>' ) );
tcheck( 'activities data-tq-nav', true, false !== strpos( $h, 'data-tq-nav="t-activities"' ) );
tcheck( 'projects data-tq-nav', true, false !== strpos( $h, 'data-tq-nav="t-projects"' ) );
tcheck( 'Tutor discussions leaves (chapter)', true, 1 === preg_match( '#href="https://example.test/dashboard/discussions" data-tq-leave class=""#', $h ) );
tcheck( 'Tutor icon used for Tutor items', true, false !== strpos( $h, 'data-tutor-icon="qa"' ) );
tcheck( 'tools toggle closed on chapter', true, false !== strpos( $h, 'aria-expanded="false" aria-controls="tq-ts-7-tools-list" data-tq-tools-toggle' ) );
tcheck( 'tools list hidden', true, false !== strpos( $h, 'id="tq-ts-7-tools-list" aria-labelledby="tq-ts-7-tools" hidden>' ) );
tcheck( 'tools: my-courses inside', 1, preg_match( '#id="tq-ts-7-tools-list"[^>]*>.*my-courses.*quiz-attempts.*</ul></div>#s', $h ) );
tcheck( 'no Tutor Home item', false, false !== strpos( $h, 'tq-ts-item-index' ) );
tcheck( 'account list class', true, false !== strpos( $h, 'class="tq-nav-account"' ) );
tcheck( 'switch carries Tutor request', true, false !== strpos( $h, 'data-tq-switch-view data-tq-ajax="https://example.test/wp-admin/admin-ajax.php" data-tq-action="tutor_switch_profile" data-tq-field="_tutor_nonce" data-tq-nonce="n&quot;1"' ) );
tcheck( 'logout no-instant', true, 1 === preg_match( '#href="https://example.test/logout"[^>]*data-no-instant#', $h ) );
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
tcheck( 'phone bar', true, false !== strpos( $h, 'tq-ls--phone tq-ls--teacher' ) && false !== strpos( $h, 'data-tq-more aria-controls="tq-ls-more-t7"' ) );
tcheck( 'phone bar entries', 4, substr_count( substr( $h, strpos( $h, 'tutor-dashboard-nav-mobile-list' ), strpos( $h, 'tq-ls-more"' ) - strpos( $h, 'tutor-dashboard-nav-mobile-list' ) ), '<li><a' ) );
tcheck( 'phone back leaves (chapter)', true, false !== strpos( $h, 'href="https://example.test/" data-tq-leave>' ) );
tcheck( 'no mail icon', false, false !== strpos( $h, 'mail' ) );
tcheck( 'nothing current on chapter', false, false !== strpos( $h, 'aria-current' ) );

echo "--- Tutor page markup\n";
$tgroups = $groups;
foreach ( $tgroups as $g => $group ) {
	foreach ( $group['entries'] as $i => $e ) {
		$tgroups[ $g ]['entries'][ $i ]['current'] = MenuRules::teacher_current( $e, 'quiz-attempts' );
	}
}
$t2 = ( new TeacherShell() )->markup( array( 'id' => 'dash', 'context' => 'tutor', 'groups' => $tgroups, 'phone' => MenuRules::teacher_phone( $tgroups, 'tutor' ), 'tools_open' => true, 'switch' => array() ) + $data );
tcheck( 'tutor: wrapper context', true, false !== strpos( $t2, 'data-tq-staff="tutor"' ) );
tcheck( 'tutor: no data-tq-leave', false, false !== strpos( $t2, 'data-tq-leave' ) );
tcheck( 'tutor: current item active', true, 1 === preg_match( '#href="https://example.test/dashboard/quiz-attempts" class="active" aria-current="page"#', $t2 ) );
tcheck( 'tutor: tools open and marked current', true, false !== strpos( $t2, 'data-tq-tools data-tq-tools-current' ) && false !== strpos( $t2, 'aria-expanded="true" aria-controls="tq-ts-dash-tools-list"' ) );
tcheck( 'tutor: tools list shown', false, false !== strpos( $t2, 'aria-labelledby="tq-ts-dash-tools" hidden' ) );
tcheck( 'tutor: phone bar has Courses', true, 1 === preg_match( '#<li><a class=""[^>]*my-courses[^>]*>#', $t2 ) );
tcheck( 'tutor: More list has the current item', true, 1 === preg_match( '#role="menuitem" class="active" href="https://example.test/dashboard/quiz-attempts" aria-current="page"#', $t2 ) );
$t3 = ( new TeacherShell() )->markup( array( 'id' => 'dash', 'context' => 'tutor', 'groups' => $groups, 'phone' => MenuRules::teacher_phone( $groups, 'tutor' ), 'tools_open' => true, 'switch' => array() ) + $data );
tcheck( 'tutor: tools open by default', true, false !== strpos( $t3, 'aria-expanded="true" aria-controls="tq-ts-dash-tools-list"' ) && false === strpos( $t3, 'data-tq-tools-current' ) );
$t4 = ( new TeacherShell() )->markup( array( 'groups' => MenuRules::teacher( array(), $urls, $lab ) ) + $data );
tcheck( 'no Tutor items: no Course tools', false, false !== strpos( $t4, 'data-tq-tools' ) );
tcheck( 'empty group skipped', 0, substr_count( ( new TeacherShell() )->markup( array( 'groups' => array( array( 'key' => 'classroom', 'entries' => array() ) ) ) + $data ), 'tq-ts-cap' ) );
tcheck( 'icon chevron', true, false !== strpos( TeacherShell::icon( 'chevron', 16 ), 'width="16"' ) );
tcheck( 'icon unknown', '', TeacherShell::icon( 'nope' ) );
tcheck( 'entry_icon falls back to DashboardChrome', true, false !== strpos( TeacherShell::entry_icon( array( 'icon' => 'gear' ), 20 ), '<svg' ) );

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

echo "--- 0.9.1 Tutor statistics\n";
tcheck( 'statistics label', 'Tutor statistics', $lab['tutor_home'] );
$sg = MenuRules::teacher( $tutor, $urls + array( 'tutor_home' => 'https://example.test/dashboard/?tq_tutor_home=1' ), $lab );
foreach ( $sg as $g => $group ) {
	foreach ( $group['entries'] as $i => $e ) {
		$sg[ $g ]['entries'][ $i ]['current'] = 'tutor-home' === $e['key'];
	}
}
$s1 = ( new TeacherShell() )->markup( array( 'id' => 'dash', 'context' => 'tutor', 'groups' => $sg, 'phone' => MenuRules::teacher_phone( $sg, 'tutor' ), 'tools_open' => false, 'switch' => array() ) + $data );
tcheck( 'statistics: small item with our icon, last in Course tools', 1, preg_match( '#<li class="tq-ts-item-tutor-home"><a href="https://example.test/dashboard/\?tq_tutor_home=1" class="active" aria-current="page"><svg class="tq-nav-icon"[^>]*><path d="M4 20h16[^"]*"/></svg><span>Tutor statistics</span></a></li></ul></div>#', $s1 ) );
tcheck( 'statistics current forces Course tools open', true, false !== strpos( $s1, 'data-tq-tools data-tq-tools-current' ) && false !== strpos( $s1, 'aria-expanded="true"' ) );
$s2 = ( new TeacherShell() )->markup( array( 'groups' => MenuRules::teacher( $tutor, $urls + array( 'tutor_home' => 'https://example.test/dashboard/?tq_tutor_home=1' ), $lab ) ) + $data );
tcheck( 'statistics on the chapter view leaves the page', true, false !== strpos( $s2, 'href="https://example.test/dashboard/?tq_tutor_home=1" data-tq-leave' ) );

echo "\n" . ( $checks - $failures ) . ' of ' . $checks . " checks passed.\n";
exit( $failures > 0 ? 1 : 0 );
