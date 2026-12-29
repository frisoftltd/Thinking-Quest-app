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

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
