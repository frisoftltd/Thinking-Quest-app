<?php
/**
 * Plain PHP unit test for StepRules and TeacherQueue (0.9.0: step-level reviews). No WordPress.
 *
 * Run: php tests/Unit/StepRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/StepRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/TeacherQueue.php';

use Tangnest\ThinkingQuest\Domain\StepRules as S;
use Tangnest\ThinkingQuest\Domain\TeacherQueue as Q;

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

function item( $status, $sub = 10, $key = 'activity-1', $saved = false ) {
	return array( 'id' => 5, 'item_key' => $key, 'status' => $status, 'current_submission_id' => $sub, 'has_saved' => $saved );
}
function rv( $id, $step, $decision, $sub = 10 ) {
	return array( 'id' => $id, 'step' => $step, 'decision' => $decision, 'submission_id' => $sub, 'created_at' => sprintf( '2026-12-20 10:%02d:00', $id ) );
}
$all3 = function ( $s ) {
	return array( 'predict' => $s, 'test' => $s, 'check' => $s );
};

echo "--- steps and fields\n";
tq_check( 'activity steps', array( 'predict', 'test', 'check' ), S::steps_for( 'activity-2' ) );
tq_check( 'stage step', array( 'stage' ), S::steps_for( 'stage-4' ) );
tq_check( 'unknown key: no steps', array(), S::steps_for( 'exam-q9' ) );
tq_check( 'is_step: check on an activity', true, S::is_step( 'activity-1', 'check' ) );
tq_check( 'is_step: stage on an activity is refused', false, S::is_step( 'activity-1', 'stage' ) );
tq_check( 'is_step: predict on a stage is refused', false, S::is_step( 'stage-1', 'predict' ) );
tq_check( 'is_step: non-string refused', false, S::is_step( 'activity-1', array( 'predict' ) ) );
tq_check( 'drive fields: match and explain belong to Test', array( 'ran', 'where', 'face', 'match', 'explain' ), S::fields( 'drive' )['test'] );
tq_check( 'grid predict has the square', array( 'point', 'pred', 'reason' ), S::fields( 'grid' )['predict'] );
tq_check( 'turns check is the pick', array( 'pick' ), S::fields( 'turns' )['check'] );
tq_check( 'unknown flow: no fields', array(), S::fields( 'other' ) );

echo "--- status table (one row per case)\n";
tq_check( 'draft never saved: not started', $all3( 'not_started' ), S::states( item( 'draft', 0 ), array() ) );
tq_check( 'draft saved: in progress', $all3( 'in_progress' ), S::states( item( 'draft', 0, 'activity-1', true ), array() ) );
tq_check( 'submitted, no row: ready', $all3( 'ready' ), S::states( item( 'submitted' ), array() ) );
tq_check( 'legacy verified: 3 verified steps', $all3( 'verified' ), S::states( item( 'verified' ), array( rv( 1, '', 'verified' ) ) ) );
tq_check( 'legacy revision, same submission: 3 revise', $all3( 'revise' ), S::states( item( 'revision' ), array( rv( 1, '', 'revision' ) ) ) );
tq_check( 'legacy revision, newer submission: 3 ready', $all3( 'ready' ), S::states( item( 'submitted', 11 ), array( rv( 1, '', 'revision', 10 ) ) ) );
tq_check( 'legacy reopen, same submission: revise', $all3( 'revise' ), S::states( item( 'revision' ), array( rv( 1, '', 'verified' ), rv( 2, '', 'reopen' ) ) ) );
tq_check( 'revision status with no row: revise (0.8.4 item-level)', $all3( 'revise' ), S::states( item( 'revision' ), array() ) );
$st = S::states( item( 'submitted' ), array( rv( 1, 'predict', 'verified' ) ) );
tq_check( 'step verified, others ready', array( 'predict' => 'verified', 'test' => 'ready', 'check' => 'ready' ), $st );
$st = S::states( item( 'submitted' ), array( rv( 1, 'test', 'clarify' ) ) );
tq_check( 'clarify, no reply: clarify', 'clarify', $st['test'] );
$st = S::states( item( 'submitted' ), array( rv( 1, 'test', 'clarify' ) ), array( array( 'id' => 1, 'review_id' => 1, 'step' => 'test' ) ) );
tq_check( 'clarify with reply: replied', 'replied', $st['test'] );
$st = S::states( item( 'submitted' ), array( rv( 1, 'test', 'clarify' ) ), array( array( 'id' => 1, 'review_id' => 1, 'step' => 'check' ) ) );
tq_check( 'a reply on another step does not count', 'clarify', $st['test'] );
$st = S::states( item( 'submitted' ), array( rv( 1, 'test', 'clarify' ), rv( 2, 'test', 'clarify' ) ), array( array( 'id' => 1, 'review_id' => 1, 'step' => 'test' ) ) );
tq_check( 'a second question waits for a new reply', 'clarify', $st['test'] );
$st = S::states( item( 'revision' ), array( rv( 1, 'check', 'revision' ) ) );
tq_check( 'revise, same submission: revise; others ready', array( 'predict' => 'ready', 'test' => 'ready', 'check' => 'revise' ), $st );
$st = S::states( item( 'submitted', 11 ), array( rv( 1, 'predict', 'verified' ), rv( 2, 'check', 'revision', 10 ) ) );
tq_check( 'revise, newer submission: ready; verified stays', array( 'predict' => 'verified', 'test' => 'ready', 'check' => 'ready' ), $st );
$st = S::states( item( 'revision' ), array( rv( 1, 'predict', 'verified' ), rv( 2, 'predict', 'reopen' ) ) );
tq_check( 'reopen a verified step: revise', 'revise', $st['predict'] );
$st = S::states( item( 'submitted' ), array( rv( 1, '', 'verified' ), rv( 2, 'test', 'clarify' ) ) );
tq_check( 'step row after a legacy row wins for that step', array( 'predict' => 'verified', 'test' => 'clarify', 'check' => 'verified' ), $st );
$st = S::states( item( 'submitted' ), array( rv( 2, 'test', 'clarify' ), rv( 1, '', 'verified' ) ) );
tq_check( 'rows are ordered by id, not by array order', 'clarify', $st['test'] );
tq_check( 'stage verified', array( 'stage' => 'verified' ), S::states( item( 'verified', 10, 'stage-2' ), array( rv( 1, 'stage', 'verified' ) ) ) );

echo "--- item status (written through)\n";
tq_check( 'all verified: verified', 'verified', S::item_status( $all3( 'verified' ) ) );
tq_check( 'two verified, one ready: submitted', 'submitted', S::item_status( array( 'predict' => 'verified', 'test' => 'verified', 'check' => 'ready' ) ) );
tq_check( 'any revise: revision', 'revision', S::item_status( array( 'predict' => 'verified', 'test' => 'revise', 'check' => 'clarify' ) ) );
tq_check( 'clarify only: submitted (item stays submitted)', 'submitted', S::item_status( array( 'predict' => 'ready', 'test' => 'clarify', 'check' => 'replied' ) ) );
tq_check( 'stage verified: verified', 'verified', S::item_status( array( 'stage' => 'verified' ) ) );
tq_check( 'no steps: submitted', 'submitted', S::item_status( array() ) );

echo "--- decisions\n";
foreach ( array( 'ready', 'clarify', 'replied' ) as $state ) {
	foreach ( array( 'verify', 'clarify', 'revise' ) as $d ) {
		tq_check( "$d allowed from $state", true, S::allows( $state, $d ) );
	}
	tq_check( "reopen refused from $state", false, S::allows( $state, 'reopen' ) );
}
tq_check( 'reopen allowed from verified', true, S::allows( 'verified', 'reopen' ) );
foreach ( array( 'verify', 'clarify', 'revise' ) as $d ) {
	tq_check( "$d refused from verified", false, S::allows( 'verified', $d ) );
	tq_check( "$d refused from revise (learner's turn)", false, S::allows( 'revise', $d ) );
	tq_check( "$d refused from not started", false, S::allows( 'not_started', $d ) );
}
tq_check( 'unknown decision refused', false, S::allows( 'ready', 'approve' ) );
tq_check( 'stored words: 0.5.0 vocabulary plus clarify', array( 'verified', 'clarify', 'revision', 'reopen', '' ), array( S::stored( 'verify' ), S::stored( 'clarify' ), S::stored( 'revise' ), S::stored( 'reopen' ), S::stored( 'x' ) ) );
tq_check( 'comment required: clarify, revise, reopen', array( false, true, true, true ), array( S::comment_required( 'verify' ), S::comment_required( 'clarify' ), S::comment_required( 'revise' ), S::comment_required( 'reopen' ) ) );

echo "--- open steps and merge (D)\n";
tq_check( 'open steps: only the revised one', array( 'check' ), S::open_steps( array( 'predict' => 'verified', 'test' => 'clarify', 'check' => 'revise' ) ) );
tq_check( 'open steps of a draft: all', array( 'predict', 'test', 'check' ), S::open_steps( $all3( 'in_progress' ) ) );
$prev  = array( 'format' => 3, 'pred' => 'a', 'reason' => 'old reason', 'ran' => true, 'where' => 'w1', 'face' => 'n', 'match' => 'yes', 'explain' => 'old', 'blocks' => array( 1 ) );
$value = array( 'format' => 3, 'pred' => 'b', 'reason' => 'NEW', 'ran' => true, 'where' => 'w2', 'face' => 's', 'match' => 'no', 'explain' => 'NEW', 'blocks' => array( 2 ) );
$m     = S::merge( 'drive', $value, $prev, array( 'check' ) );
tq_check( 'merge keeps predict from the last submission', array( 'a', 'old reason' ), array( $m['pred'], $m['reason'] ) );
tq_check( 'merge keeps test from the last submission', array( 'w1', 'n', 'yes', 'old' ), array( $m['where'], $m['face'], $m['match'], $m['explain'] ) );
tq_check( 'merge takes the reopened step from the learner', array( 2 ), $m['blocks'] );
tq_check( 'merge with every step open: unchanged', $value, S::merge( 'drive', $value, $prev, array( 'predict', 'test', 'check' ) ) );
tq_check( 'merge without a previous response: unchanged', $value, S::merge( 'drive', $value, null, array() ) );
$t = S::merge( 'turns', array( 'format' => 3, 'p' => array( 'x' ), 'why' => array( 'y' ), 't' => array( 'z' ), 'match' => 'm2', 'explain' => 'e2', 'pick' => 'k2' ), array( 'p' => array( 'P' ), 'why' => array( 'W' ), 't' => array( 'T' ), 'match' => 'm1', 'explain' => 'e1', 'pick' => 'k1' ), array( 'test' ) );
tq_check( 'turns merge: predict and check kept, test from learner', array( array( 'P' ), array( 'W' ), array( 'z' ), 'm2', 'k1' ), array( $t['p'], $t['why'], $t['t'], $t['match'], $t['pick'] ) );

echo "--- withdraw (E) and replies\n";
tq_check( 'withdraw allowed with no decision', true, S::can_withdraw( item( 'submitted' ), array() ) );
tq_check( 'withdraw allowed with only a legacy row', true, S::can_withdraw( item( 'submitted' ), array( rv( 1, '', 'revision', 10 ) ) ) );
tq_check( 'withdraw refused after a step decision on this submission', false, S::can_withdraw( item( 'submitted' ), array( rv( 1, 'test', 'clarify', 10 ) ) ) );
tq_check( 'withdraw allowed when the step decision was on an older submission', true, S::can_withdraw( item( 'submitted', 11 ), array( rv( 1, 'test', 'revision', 10 ) ) ) );
tq_check( 'reply allowed in clarify and replied', array( true, true, false, false ), array( S::can_reply( 'clarify' ), S::can_reply( 'replied' ), S::can_reply( 'ready' ), S::can_reply( 'verified' ) ) );
tq_check( 'reply: HTML stripped', 'Hello world', S::clean_reply( '<b>Hello</b> world' ) );
tq_check( 'reply: CRLF to LF, trimmed', "a\nb", S::clean_reply( "  a\r\nb  " ) );
tq_check( 'reply: empty refused', '', S::clean_reply( '   ' ) );
tq_check( 'reply: 2000 characters accepted', 2000, mb_strlen( S::clean_reply( str_repeat( 'é', 2000 ) ) ) );
tq_check( 'reply: 2001 characters refused', '', S::clean_reply( str_repeat( 'a', 2001 ) ) );
tq_check( 'reply: non-string refused', '', S::clean_reply( array( 'x' ) ) );
tq_check( 'reply: control characters removed', 'ab', S::clean_reply( "a\x07b" ) );

echo "--- 18 items, 16 counted (F)\n";
tq_check( '18 items listed', 18, count( S::ITEMS ) );
tq_check( '16 exist today', 16, S::total() );
tq_check( 'the two missing ones are the examination', array( 'exam-q9', 'exam-q10' ), array_values( array_map( function ( $r ) { return $r['item']; }, array_filter( S::ITEMS, function ( $r ) { return ! $r['exists']; } ) ) ) );
$everything = array();
foreach ( array( 'activity-1', 'activity-2', 'activity-3' ) as $k ) {
	$everything[ $k ] = $all3( 'verified' );
}
for ( $i = 1; $i <= 7; $i++ ) {
	$everything[ 'stage-' . $i ] = array( 'stage' => 'verified' );
}
tq_check( 'a child who finished everything: 16 of 16 (100%)', 16, S::verified( $everything ) );
$everything['activity-2']['check'] = 'revise';
tq_check( 'one step back to revise: 15', 15, S::verified( $everything ) );
tq_check( 'nothing: 0', 0, S::verified( array() ) );

echo "--- queue (one Ready row per item, oldest first)\n";
$learners = array( 101 => 'Ana', 102 => 'Ben', 103 => 'Cy' );
$row      = function ( $id, $uid, $status, $at, $sub = 10 ) {
	return array( 'id' => $id, 'user_id' => $uid, 'status' => $status, 'current_submission_id' => $sub, 'has_draft' => true, 'submitted_at' => $at, 'lock_version' => 1, 'revision_no' => 1 );
};
$rows    = array(
	'activity-1' => array(
		101 => $row( 1, 101, 'submitted', '2026-12-20 09:00:00' ),
		102 => $row( 2, 102, 'submitted', '2026-12-19 09:00:00' ),
		103 => $row( 3, 103, 'revision', '2026-12-18 09:00:00' ),
	),
	'activity-2' => array( 999 => $row( 9, 999, 'submitted', '2026-12-01 09:00:00' ) ),
);
$history = array(
	1 => array( rv( 1, 'predict', 'verified' ) ),
	2 => array( rv( 2, 'test', 'clarify' ) ),
	3 => array( rv( 3, 'check', 'revision' ) ),
);
$replies = array( 2 => array( array( 'id' => 1, 'review_id' => 2, 'step' => 'test', 'created_at' => '2026-12-21 08:00:00' ) ) );
$items   = Q::items( $learners, $rows, $history, $replies );
tq_check( 'a user who is not a learner of the course is left out', 3, count( $items ) );
$q = Q::queue( $items );
tq_check( 'Ready: one row per item', 3, count( $q['ready'] ) );
tq_check( 'Ready row counts the undecided steps', array( 2, 3 ), array( $q['ready'][2]['count'], $q['ready'][2]['of'] ) );
tq_check( 'Ready oldest first', array( 103, 102, 101 ), array_map( function ( $r ) { return $r['user_id']; }, $q['ready'] ) );
tq_check( 'Replies: one row per step', array( array( 'test' ) ), array_map( function ( $r ) { return $r['steps']; }, $q['replies'] ) );
tq_check( 'Replies wait since the first reply', '2026-12-21 08:00:00', $q['replies'][0]['since'] );
tq_check( 'Revise: one row per step', 1, count( $q['revise'] ) );
tq_check( 'Clarify empty (the question was answered)', 0, count( $q['clarify'] ) );
$o = Q::overview( $learners, $items, array( 'activity-1', 'activity-2', 'activity-3' ), array( 'stage-1' ) );
tq_check( 'Overview: learners', 3, $o['learners'] );
tq_check( 'Overview: activities sent / possible', array( 3, 9 ), array( $o['activities_sent'], $o['activities_possible'] ) );
tq_check( 'Overview: Ready counts items, the others count steps', array( 'ready' => 3, 'clarify' => 0, 'revise' => 1, 'replies' => 1 ), $o['tabs'] );
tq_check( 'Overview: nobody meets the requirements yet', 0, $o['meeting'] );
tq_check( 'Overview: learners started', 3, $o['started'] );
$empty = array( 'user_id' => 104, 'name' => 'D', 'key' => 'activity-3', 'item' => array( 'id' => 50, 'status' => 'draft', 'has_saved' => false, 'submitted_at' => null ), 'reviews' => array(), 'replies' => array(), 'states' => array() );
$saved = array( 'user_id' => 105, 'name' => 'E', 'key' => 'activity-3', 'item' => array( 'id' => 51, 'status' => 'draft', 'has_saved' => true, 'submitted_at' => null ), 'reviews' => array(), 'replies' => array(), 'states' => array() );
$o2 = Q::overview( $learners + array( 104 => 'D', 105 => 'E' ), array_merge( $items, array( $empty, $saved ) ), array( 'activity-1', 'activity-2', 'activity-3' ), array( 'stage-1' ) );
tq_check( 'Overview: an opened empty item is not started, saved work is', array( 5, 4 ), array( $o2['learners'], $o2['started'] ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
