<?php
/**
 * Plain PHP unit test for DashboardRules (0.8.0 Home dashboard). No WordPress needed.
 * Synthetic values only.
 *
 * Run: php tests/Unit/DashboardRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/DashboardRules.php';

use Tangnest\ThinkingQuest\Domain\DashboardRules as D;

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

echo '--- qualifies / shows_home' . PHP_EOL;
$ok = array(
	'setting'             => true,
	'schema'              => true,
	'logged_in'           => true,
	'student_view'        => true,
	'admin_or_instructor' => false,
	'listed_enrolled'     => 1,
	'kids'                => true,
);
tq_check( 'all conditions: qualifies', true, D::qualifies( $ok ) );
tq_check( 'all conditions: Home', true, D::shows_home( $ok ) );
foreach ( array( 'setting' => false, 'schema' => false, 'logged_in' => false, 'student_view' => false, 'admin_or_instructor' => true, 'listed_enrolled' => 0 ) as $k => $v ) {
	$row       = $ok;
	$row[ $k ] = $v;
	tq_check( $k . ' = ' . var_export( $v, true ) . ': does not qualify', false, D::qualifies( $row ) );
	tq_check( $k . ' = ' . var_export( $v, true ) . ': no Home', false, D::shows_home( $row ) );
}
$row = $ok;
unset( $row['listed_enrolled'] );
tq_check( 'enrolment count missing: does not qualify', false, D::qualifies( $row ) );
$row         = $ok;
$row['kids'] = false;
tq_check( 'Modern mode: qualifies (Kids default rule)', true, D::qualifies( $row ) );
tq_check( 'Modern mode: no Home', false, D::shows_home( $row ) );
tq_check( 'empty input', false, D::qualifies( array() ) );

echo '--- listed_courses' . PHP_EOL;
tq_check( 'Quest plus ticked, sorted and unique', array( 3, 5, 9 ), D::listed_courses( array( 9, 3 ), array( 5, 3 ) ) );
tq_check( 'ticked course not published is dropped', array( 3, 5 ), D::listed_courses( array( 3 ), array( 5, 7 ), array( 3, 5 ) ) );
tq_check( 'Quest course always kept even if not in published list', array( 3 ), D::listed_courses( array( 3 ), array(), array() ) );
tq_check( 'zero and strings', array( 4 ), D::listed_courses( array( 0 ), array( '4', 0 ) ) );
tq_check( 'nothing', array(), D::listed_courses( array(), array() ) );

echo '--- choose_course' . PHP_EOL;
$enrolled = array( 20, 11, 30 );
$quest    = array( 30 => 1, 11 => 2 );
tq_check( 'requested and enrolled', 20, D::choose_course( 20, 11, $enrolled, $quest ) );
tq_check( 'forged requested id: last used', 11, D::choose_course( 999, 11, $enrolled, $quest ) );
tq_check( 'last used is a course the learner left: Quest default', 30, D::choose_course( 0, 77, $enrolled, $quest ) );
tq_check( 'no request, no last: Quest course at lowest chapter position', 30, D::choose_course( 0, 0, $enrolled, $quest ) );
tq_check( 'equal positions: first in selector order', 11, D::choose_course( 0, 0, $enrolled, array( 30 => 1, 11 => 1 ) ) );
tq_check( 'no Quest course: first enrolled', 20, D::choose_course( 0, 0, $enrolled, array() ) );
tq_check( 'Quest course the learner is not in: first enrolled', 20, D::choose_course( 0, 0, $enrolled, array( 50 => 1 ) ) );
tq_check( 'no enrolment', 0, D::choose_course( 20, 11, array(), $quest ) );
tq_check( 'negative request ignored', 11, D::choose_course( -20, 11, $enrolled, $quest ) );

echo '--- choose_chapter' . PHP_EOL;
$ch = array(
	array( 'id' => 8, 'position' => 2, 'published' => true ),
	array( 'id' => 6, 'position' => 1, 'published' => true ),
	array( 'id' => 9, 'position' => 0, 'published' => false ),
);
tq_check( 'requested published', 8, D::choose_chapter( 8, 6, $ch ) );
tq_check( 'requested unpublished: last used', 6, D::choose_chapter( 9, 6, $ch ) );
tq_check( 'requested of another course: lowest position', 6, D::choose_chapter( 77, 0, $ch ) );
tq_check( 'last used', 8, D::choose_chapter( 0, 8, $ch ) );
tq_check( 'unpublished lower position skipped', 6, D::choose_chapter( 0, 0, $ch ) );
tq_check( 'equal positions: lowest id', 4, D::choose_chapter( 0, 0, array( array( 'id' => 5, 'position' => 1, 'published' => 1 ), array( 'id' => 4, 'position' => 1, 'published' => 1 ) ) ) );
tq_check( 'no published chapter', 0, D::choose_chapter( 9, 9, array( array( 'id' => 9, 'position' => 1, 'published' => false ) ) ) );
tq_check( 'no chapter', 0, D::choose_chapter( 0, 0, array() ) );

echo '--- last_chapter' . PHP_EOL;
tq_check( 'newest resume time', 8, D::last_chapter( array( array( 'chapter_id' => 6, 'resume_at' => '2026-12-01 10:00:00' ), array( 'chapter_id' => 8, 'resume_at' => '2026-12-02 09:00:00' ), array( 'chapter_id' => 7, 'resume_at' => null ) ) ) );
tq_check( 'never resumed', 0, D::last_chapter( array( array( 'chapter_id' => 6, 'resume_at' => '' ) ) ) );
tq_check( 'no records', 0, D::last_chapter( array() ) );

echo '--- preference_data' . PHP_EOL;
$base = array( 'theme' => 'light', 'font_scale' => 100, 'learning_mood' => 'kids' );
tq_check( 'Modern sent: stored as modern', 'modern', D::preference_data( $base, 'modern', 'kids' )['learning_mood'] );
tq_check( 'Modern sent with nothing in the array: added', array( 'theme' => 'light', 'learning_mood' => 'modern' ), D::preference_data( array( 'theme' => 'light' ), 'modern', '' ) );
tq_check( 'Kids sent after Modern: no learning_mood stored', array( 'theme' => 'light', 'font_scale' => 100 ), D::preference_data( $base, 'kids', 'modern' ) );
tq_check( 'Kids sent, nothing stored before: no learning_mood stored', false, array_key_exists( 'learning_mood', D::preference_data( $base, 'kids', '' ) ) );
tq_check( 'Kids already stored: left', $base, D::preference_data( $base, 'kids', 'kids' ) );
tq_check( 'nothing sent (text size change): unchanged', $base, D::preference_data( $base, '', 'modern' ) );
tq_check( 'nothing sent, nothing stored: nothing added', array( 'font_scale' => 120 ), D::preference_data( array( 'font_scale' => 120 ), '', '' ) );
tq_check( 'unknown mood sent: unchanged', $base, D::preference_data( $base, 'other', '' ) );
tq_check( 'not an array: returned as is', null, D::preference_data( null, 'modern', '' ) );

echo '--- hero' . PHP_EOL;
$order = array( 'activity-1', 'activity-2', 'activity-3', 'stage-1', 'stage-2' );
$h     = function ( $over ) use ( $order ) {
	return D::hero( array_merge( array( 'order' => $order, 'status' => array(), 'saved' => array(), 'locked' => array( 'activity-2' => 1, 'activity-3' => 2 ), 'project' => false, 'places' => array(), 'old' => null ), $over ) );
};
tq_check( 'new learner: Start Activity 1', array( 'mode' => 'start', 'key' => 'activity-1' ), $h( array() ) );
tq_check( 'saved draft, no place: Continue Activity 1', array( 'mode' => 'continue', 'key' => 'activity-1' ), $h( array( 'saved' => array( 'activity-1' => true ) ) ) );
tq_check(
	'required changes come first',
	array( 'mode' => 'review', 'key' => 'activity-1' ),
	$h( array( 'status' => array( 'activity-1' => 'revision', 'activity-2' => 'draft' ), 'locked' => array( 'activity-3' => 2 ), 'places' => array( 'activity-2' => '2026-12-20 10:00:00' ) ) )
);
tq_check(
	'newest place in open, editable work',
	array( 'mode' => 'continue', 'key' => 'activity-2' ),
	$h( array( 'status' => array( 'activity-1' => 'submitted' ), 'locked' => array( 'activity-3' => 2 ), 'places' => array( 'activity-1' => '2026-12-21 10:00:00', 'activity-2' => '2026-12-20 10:00:00' ) ) )
);
tq_check(
	'place in a locked activity is ignored',
	array( 'mode' => 'continue', 'key' => 'activity-2' ),
	$h( array( 'status' => array( 'activity-1' => 'submitted' ), 'locked' => array( 'activity-3' => 2 ), 'places' => array( 'activity-3' => '2026-12-22 10:00:00', 'activity-2' => '2026-12-20 10:00:00' ) ) )
);
tq_check(
	'vault and home places never count',
	array( 'mode' => 'continue', 'key' => 'activity-1' ),
	$h( array( 'saved' => array( 'activity-1' => true ), 'places' => array( 'vault' => '2026-12-22 10:00:00', 'home' => '2026-12-22 11:00:00' ) ) )
);
tq_check(
	'stage place while the project is locked is ignored',
	array( 'mode' => 'continue', 'key' => 'activity-1' ),
	$h( array( 'saved' => array( 'activity-1' => true ), 'places' => array( 'stage-1' => '2026-12-22 10:00:00' ) ) )
);
tq_check(
	'old single place used when no new place',
	array( 'mode' => 'continue', 'key' => 'activity-2' ),
	$h( array( 'status' => array( 'activity-1' => 'submitted' ), 'locked' => array( 'activity-3' => 2 ), 'old' => array( 'kind' => 'activity', 'key' => 'activity-2' ) ) )
);
tq_check(
	'old place in the Tool Vault: first open draft',
	array( 'mode' => 'continue', 'key' => 'activity-2' ),
	$h( array( 'status' => array( 'activity-1' => 'submitted' ), 'locked' => array( 'activity-3' => 2 ), 'old' => array( 'kind' => 'vault', 'key' => '' ) ) )
);
$verified = array( 'activity-1' => 'verified', 'activity-2' => 'verified', 'activity-3' => 'verified' );
tq_check( 'project open: first stage', array( 'mode' => 'continue', 'key' => 'stage-1' ), $h( array( 'status' => $verified, 'locked' => array(), 'project' => true ) ) );
tq_check( 'everything submitted: done', array( 'mode' => 'done', 'key' => '' ), $h( array( 'status' => $verified + array( 'stage-1' => 'submitted', 'stage-2' => 'verified' ), 'locked' => array(), 'project' => true ) ) );
tq_check( 'submitted work is not "continue"', array( 'mode' => 'done', 'key' => '' ), $h( array( 'status' => array( 'activity-1' => 'submitted', 'activity-2' => 'submitted', 'activity-3' => 'submitted' ), 'locked' => array(), 'places' => array( 'activity-3' => '2026-12-22 10:00:00' ) ) ) );
tq_check(
	'two-activity chapter (synthetic)',
	array( 'mode' => 'start', 'key' => 'activity-1' ),
	D::hero( array( 'order' => array( 'activity-1', 'activity-2' ), 'locked' => array( 'activity-2' => 1 ) ) )
);
tq_check( 'nothing at all: done', array( 'mode' => 'done', 'key' => '' ), D::hero( array() ) );

echo '--- project_counts / unlock_missing / percent' . PHP_EOL;
tq_check( 'counts', array( 'submitted' => 2, 'verified' => 1, 'total' => 3 ), D::project_counts( array( 'stage-1' => 'submitted', 'stage-2' => 'verified', 'stage-3' => 'revision' ), array( 'stage-1', 'stage-2', 'stage-3' ) ) );
tq_check( 'no stages', array( 'submitted' => 0, 'verified' => 0, 'total' => 0 ), D::project_counts( array(), array() ) );
tq_check( 'unlock missing', array( 'activity-2', 'activity-3' ), D::unlock_missing( array( 'activity-1' => 'verified', 'activity-2' => 'submitted' ), array( 'activity-1', 'activity-2', 'activity-3' ) ) );
tq_check( 'all verified', array(), D::unlock_missing( $verified, array_keys( $verified ) ) );
tq_check( 'percent rounds down', 66, D::percent( 2, 3 ) );
tq_check( 'percent of nothing', 0, D::percent( 3, 0 ) );
tq_check( 'percent capped', 100, D::percent( 5, 3 ) );
tq_check( 'percent not negative', 0, D::percent( -1, 3 ) );

echo '--- lesson_redirect' . PHP_EOL;
foreach ( array( array( '', true, true ), array( '#', true, true ), array( '#tq-home', true, true ), array( '#tq-activity-1', true, false ), array( '#tq-vault', true, false ), array( '', false, false ), array( '#tq-home', false, false ) ) as $c ) {
	tq_check( 'redirect(' . var_export( $c[0], true ) . ', ' . var_export( $c[1], true ) . ')', $c[2], D::lesson_redirect( $c[0], $c[1] ) );
}

// 0.15.0: submitted totals and the My project card state.
$k = array( 'activity-1', 'activity-2', 'activity-3' );
tq_check( 'submitted: none', 0, D::submitted_count( array(), $k ) );
tq_check( 'submitted: verified counts once', 3, D::submitted_count( array( 'activity-1' => 'verified', 'activity-2' => 'submitted', 'activity-3' => 'submitted' ), $k ) );
tq_check( 'submitted: changes requested is not submitted', 1, D::submitted_count( array( 'activity-1' => 'verified', 'activity-2' => 'revision', 'activity-3' => 'draft' ), $k ) );
tq_check( 'project: all three submitted, none verified = waiting', array( 'state' => 'waiting', 'key' => '' ), D::project_state( array( 'activity-1' => 'submitted', 'activity-2' => 'submitted', 'activity-3' => 'submitted' ), $k, false ) );
tq_check( 'project: two verified, one submitted = waiting', array( 'state' => 'waiting', 'key' => '' ), D::project_state( array( 'activity-1' => 'verified', 'activity-2' => 'verified', 'activity-3' => 'submitted' ), $k, false ) );
tq_check( 'project: changes asked for come first', array( 'state' => 'revise', 'key' => 'activity-3' ), D::project_state( array( 'activity-1' => 'verified', 'activity-2' => 'draft', 'activity-3' => 'revision' ), $k, false ) );
tq_check( 'project: next unfinished activity', array( 'state' => 'todo', 'key' => 'activity-2' ), D::project_state( array( 'activity-1' => 'submitted', 'activity-2' => 'draft' ), $k, false ) );
tq_check( 'project: unlocked = ready', array( 'state' => 'ready', 'key' => '' ), D::project_state( array( 'activity-1' => 'verified', 'activity-2' => 'verified', 'activity-3' => 'verified' ), $k, true ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
