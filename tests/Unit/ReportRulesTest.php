<?php
/**
 * Plain PHP unit test for the 0.14.0 progress reports: ReportRules (statuses in five words, exam
 * rows, evidence levels from badges, summary 0..2000 characters, table, teacher notes, history,
 * exam cell, sort by name), the report texts (placeholders the browser can fill) and the menu
 * entry (soon without an address, ours with one). No WordPress.
 *
 * Run: php tests/Unit/ReportRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return $text;
	}
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/StepRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ExamRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/BadgeRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ReportRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/MenuRules.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/BadgeStrings.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/ReportStrings.php';

use Tangnest\ThinkingQuest\Domain\MenuRules as M;
use Tangnest\ThinkingQuest\Domain\ReportRules as R;
use Tangnest\ThinkingQuest\Domain\StepRules as S;
use Tangnest\ThinkingQuest\Frontend\ReportStrings;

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
	echo 'FAIL  ' . $name . ' expected ' . json_encode( $expected ) . ' got ' . json_encode( $actual ) . PHP_EOL;
}

echo '--- Status' . PHP_EOL;
tq_check( 'verified', 'verified', R::status( S::S_VERIFIED ) );
tq_check( 'revise', 'revise', R::status( S::S_REVISE ) );
tq_check( 'clarify (question sent)', 'clarify', R::status( S::S_CLARIFY ) );
tq_check( 'ready = waiting', 'waiting', R::status( S::S_READY ) );
tq_check( 'learner replied = waiting', 'waiting', R::status( S::S_REPLIED ) );
tq_check( 'in progress = not started', 'not_started', R::status( S::S_DRAFT ) );
tq_check( 'not started', 'not_started', R::status( S::S_NOT_STARTED ) );
tq_check( 'unknown / none = not started', 'not_started', R::status( '' ) );
tq_check( 'exam: no attempt = not started', 'not_started', R::exam_status( array() ) );
tq_check( 'exam: a draft = not started', 'not_started', R::exam_status( array( array( 'status' => 'draft' ) ) ) );
tq_check( 'exam: submitted = waiting', 'waiting', R::exam_status( array( array( 'status' => 'submitted' ) ) ) );
tq_check( 'exam: any released = verified (a retry draft keeps it)', 'verified', R::exam_status( array( array( 'status' => 'released' ), array( 'status' => 'draft' ) ) ) );

echo '--- Report summary' . PHP_EOL;
tq_check( 'empty is allowed', '', R::clean_summary( '' ) );
tq_check( 'trimmed, tags removed', 'Good work on stage 3.', R::clean_summary( "  <b>Good work</b> on stage 3.\n " ) );
tq_check( 'line ends normalised', "a\nb\nc", R::clean_summary( "a\r\nb\rc" ) );
tq_check( 'control characters removed', 'ab', R::clean_summary( "a\x07b" ) );
tq_check( '2000 characters: kept', 2000, R::length( R::clean_summary( str_repeat( 'x', 2000 ) ) ) );
tq_check( '2000 multibyte characters: kept', 2000, R::length( R::clean_summary( str_repeat( 'é', 2000 ) ) ) );
tq_check( '2001 characters: refused', null, R::clean_summary( str_repeat( 'x', 2001 ) ) );
tq_check( 'not text: refused', null, R::clean_summary( array( 'x' ) ) );
tq_check( 'null: refused', null, R::clean_summary( null ) );
tq_check( 'invalid UTF-8: refused', null, R::clean_summary( "ab\xC3" ) );

echo '--- Evidence levels' . PHP_EOL;
$aw = array(
	array( 'id' => 5, 'badge' => 'planner', 'independence' => 'guided', 'evidence_type' => 'project_stage', 'evidence_step' => 'stage-1', 'revoked_at' => null ),
	array( 'id' => 3, 'badge' => 'architect', 'independence' => 'independent', 'evidence_type' => 'project_stage', 'evidence_step' => 'stage-1', 'revoked_at' => null ),
	array( 'id' => 7, 'badge' => 'detective', 'independence' => 'independent', 'evidence_type' => 'project_stage', 'evidence_step' => 'stage-5', 'revoked_at' => '2026-12-01 10:00:00' ),
	array( 'id' => 8, 'badge' => 'solver', 'independence' => 'bogus', 'evidence_type' => 'project_stage', 'evidence_step' => 'stage-6', 'revoked_at' => null ),
);
tq_check( 'earliest active award on a stage decides; revoked and invalid ignored', array( 'stage-1' => 'independent' ), R::levels( $aw ) );

echo '--- Table' . PHP_EOL;
$states = array(
	'activity-1' => array( 'predict' => 'verified', 'test' => 'ready', 'check' => 'not_started' ),
	'stage-1'    => array( 'stage' => 'revise' ),
);
$rows   = R::sections( array( 'activity-1', 'activity-2' ), array( 'stage-1', 'stage-2' ), $states, array( 'stage-1' => 'guided' ), array( array( 'status' => 'submitted' ) ) );
tq_check( '3 steps x 2 activities + 2 stages + 2 written questions', 10, count( $rows ) );
tq_check( 'first row: Activity 1 Predict verified', array( 'kind' => 'activity', 'number' => 1, 'step' => 'predict', 'status' => 'verified', 'level' => '' ), $rows[0] );
tq_check( 'Activity 1 Test waiting', 'waiting', $rows[1]['status'] );
tq_check( 'Activity 2 (no item) not started', array( 'not_started', 2 ), array( $rows[3]['status'], $rows[3]['number'] ) );
tq_check( 'Stage 1 revise, level guided', array( 'kind' => 'stage', 'number' => 1, 'step' => '', 'status' => 'revise', 'level' => 'guided' ), $rows[6] );
tq_check( 'written questions 1 and 2 waiting', array( array( 'exam', 1, 'waiting' ), array( 'exam', 2, 'waiting' ) ), array( array( $rows[8]['kind'], $rows[8]['number'], $rows[8]['status'] ), array( $rows[9]['kind'], $rows[9]['number'], $rows[9]['status'] ) ) );
tq_check( 'no exam: no written rows (16-item chapter)', 8, count( R::sections( array( 'activity-1', 'activity-2' ), array( 'stage-1', 'stage-2' ), $states, array(), null ) ) );
tq_check( 'numbers', array( 3, 12, 0 ), array( R::number( 'activity-3' ), R::number( 'stage-12' ), R::number( 'x' ) ) );

echo '--- Teacher notes and history' . PHP_EOL;
$reviews = array(
	'activity-1' => array(
		array( 'id' => 1, 'reviewer_id' => 30, 'decision' => 'clarify', 'comment' => 'Old question', 'created_at' => '2026-11-01 09:00:00', 'step' => 'predict' ),
		array( 'id' => 4, 'reviewer_id' => 31, 'decision' => 'verified', 'comment' => 'Clear prediction.', 'created_at' => '2026-11-03 09:00:00', 'step' => 'predict' ),
		array( 'id' => 5, 'reviewer_id' => 30, 'decision' => 'verified', 'comment' => '', 'created_at' => '2026-11-03 09:05:00', 'step' => 'test' ),
		array( 'id' => 2, 'reviewer_id' => 30, 'decision' => 'revision', 'comment' => 'Whole item note', 'created_at' => '2026-10-20 09:00:00', 'step' => '' ),
	),
	'stage-2'    => array(
		array( 'id' => 9, 'reviewer_id' => 30, 'decision' => 'reopen', 'comment' => 'Look again.', 'created_at' => '2026-11-02 12:00:00', 'step' => 'stage' ),
	),
);
$c = R::comments( array( 'activity-1', 'stage-2' ), $reviews );
tq_check( 'latest non-empty comment per section, item-level first, then steps, then stages', array( array( 'activity', 1, '', 'Whole item note' ), array( 'activity', 1, 'predict', 'Clear prediction.' ), array( 'stage', 2, '', 'Look again.' ) ), array_map( function ( $x ) { return array( $x['kind'], $x['number'], $x['step'], $x['comment'] ); }, $c ) );
$names   = array( 30 => 'Ms Teacher', 31 => 'Mr Helper' );
$history = R::history(
	$reviews,
	array(
		array( 'id' => 11, 'badge' => 'planner', 'awarded_at' => '2026-11-02 10:00:00', 'awarded_by' => 30, 'revoked_at' => '2026-11-04 08:00:00', 'revoked_by' => 31 ),
		array( 'id' => 12, 'badge' => 'nope', 'awarded_at' => '2026-11-02 10:00:00', 'awarded_by' => 30, 'revoked_at' => null, 'revoked_by' => null ),
	),
	function ( $id ) use ( $names ) {
		return isset( $names[ $id ] ) ? $names[ $id ] : '';
	}
);
tq_check( 'history: oldest first, reviews and badges (unknown badge left out)', array( 'revise', 'clarify', 'awarded', 'reopened', 'verified', 'verified', 'revoked' ), array_column( $history, 'decision' ) );
tq_check( 'history: reviewer names', array( 'Ms Teacher', 'Ms Teacher', 'Ms Teacher', 'Ms Teacher', 'Mr Helper', 'Ms Teacher', 'Mr Helper' ), array_column( $history, 'by' ) );
tq_check( 'history: badge rows carry the badge, stage rows no step', array( 'badge', 'planner', 'stage', '' ), array( $history[2]['kind'], $history[2]['badge'], $history[3]['kind'], $history[3]['step'] ) );
tq_check( 'history rows carry no ids', false, isset( $history[0]['id'] ) || isset( $history[0]['reviewer_id'] ) || isset( $history[0]['order'] ) );

echo '--- Exam cell and sort' . PHP_EOL;
tq_check( 'no exam', array( 'best' => null, 'pending' => false ), R::exam_cell( null ) );
tq_check( 'no attempt', array( 'best' => null, 'pending' => false ), R::exam_cell( array() ) );
tq_check( 'waiting for marks = pending', array( 'best' => null, 'pending' => true ), R::exam_cell( array( array( 'status' => 'submitted', 'total' => null ) ) ) );
tq_check( 'best released total wins over a waiting retry', array( 'best' => 64, 'pending' => false ), R::exam_cell( array( array( 'status' => 'released', 'total' => 52 ), array( 'status' => 'released', 'total' => 64 ), array( 'status' => 'submitted', 'total' => null ) ) ) );
tq_check( 'sort by name, case-insensitive, then id', array( 3, 1, 2 ), array_column( R::sort_by_name( array( array( 'user_id' => 1, 'name' => 'bella' ), array( 'user_id' => 2, 'name' => 'Cato' ), array( 'user_id' => 3, 'name' => 'Amara' ) ) ), 'user_id' ) );

echo '--- Texts' . PHP_EOL;
$t = ReportStrings::teacher( 1 );
$bad = array();
array_walk_recursive(
	$t,
	function ( $v, $k ) use ( &$bad ) {
		if ( is_string( $v ) && preg_match( '/%(\d+\$)?[dfu]/', $v ) ) {
			$bad[] = $k;
		}
	}
);
tq_check( 'placeholders are %s / %N$s (no %d for the browser)', array(), $bad );
tq_check( 'report subtitle', 'Chapter 1 · Progress report', $t['rSub'] );
tq_check( 'print button', 'Print / Save PDF', $t['print'] );
tq_check( 'five statuses', array( 'verified', 'revise', 'clarify', 'waiting', 'not_started' ), array_keys( $t['status'] ) );
tq_check( 'evidence levels', array( 'Independent', 'After guiding questions' ), array_values( $t['levels'] ) );
tq_check( 'learner view link', 'Progress report', $t['learnerLink'] );

echo '--- Menu' . PHP_EOL;
$labels = array( 'reports' => 'Progress reports' );
$find   = function ( $groups ) {
	foreach ( $groups as $g ) {
		foreach ( $g['entries'] as $e ) {
			if ( 'reports' === $e['key'] ) {
				return array( $e['kind'], $e['url'] );
			}
		}
	}
	return null;
};
tq_check( 'no address: Soon (as 0.13.0)', array( 'soon', '' ), $find( M::teacher( array(), array( 'overview' => '#tq-teacher' ), $labels ) ) );
tq_check( 'with an address: ours', array( 'ours', '#tq-t-reports' ), $find( M::teacher( array(), array( 'overview' => '#tq-teacher', 'reports' => '#tq-t-reports' ), $labels ) ) );
tq_check( 'locked: disabled', array( 'disabled', '' ), $find( M::teacher( array(), array( 'overview' => '#tq-teacher', 'reports' => '#tq-t-reports' ), $labels, true ) ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures ? 1 : 0 );
