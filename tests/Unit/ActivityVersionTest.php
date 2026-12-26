<?php
/**
 * Plain PHP unit test for ActivityVersion (0.6.0): which content version an activity item
 * uses, the migration backfill rule (has_work) and the activity locks.
 *
 * Run: php tests/Unit/ActivityVersionTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$root = dirname( __DIR__, 2 );
require $root . '/src/Domain/ItemRules.php';
require $root . '/src/Domain/ResponseValidator.php';
require $root . '/src/Domain/ActivityVersion.php';

use Tangnest\ThinkingQuest\Domain\ActivityVersion as V;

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

/**
 * A normalised item.
 *
 * @param string     $status Status.
 * @param mixed      $draft  Draft.
 * @param int        $pin    content_version_id.
 * @param array      $more   Other fields.
 * @return array
 */
function tq_item( $status, $draft = null, $pin = 0, $more = array() ) {
	return array_merge(
		array(
			'status'                => $status,
			'draft'                 => $draft,
			'content_version_id'    => $pin,
			'current_submission_id' => 0,
			'file_id'               => 0,
		),
		$more
	);
}

const OLD = 12; // Published version (version 2).
const NEW_V = 13; // Activity version (version 3).

$v2_draft    = array( 'prediction' => 'It ends ahead of START.', 'blocks' => array() );
$v2_empty    = array( 'prediction' => '', 'reason' => '   ', 'blocks' => array(), 'ran' => false );
$v3_draft    = array( 'format' => 3, 'pred' => 'ahead200', 'reason' => '', 'blocks' => array() );
$v3_empty    = array( 'format' => 3, 'pred' => '', 'reason' => '', 'ran' => false, 'blocks' => array() );
$v3_as_float = array( 'format' => 3.0, 'pred' => 'ahead200' );

echo '--- Draft helpers' . PHP_EOL;
tq_check( 'is_v3_draft: format 3', true, V::is_v3_draft( $v3_draft ) );
tq_check( 'is_v3_draft: format "3" (string) is not', false, V::is_v3_draft( array( 'format' => '3' ) ) );
tq_check( 'is_v3_draft: format 3.0 (float) is not', false, V::is_v3_draft( $v3_as_float ) );
tq_check( 'is_v3_draft: version 2 draft', false, V::is_v3_draft( $v2_draft ) );
tq_check( 'is_v3_draft: null', false, V::is_v3_draft( null ) );
tq_check( 'draft_has_content: null', false, V::draft_has_content( null ) );
tq_check( 'draft_has_content: empty array', false, V::draft_has_content( array() ) );
tq_check( 'draft_has_content: blanks, false and empty lists', false, V::draft_has_content( $v2_empty ) );
tq_check( 'draft_has_content: format alone does not count', false, V::draft_has_content( array( 'format' => 3 ) ) );
tq_check( 'draft_has_content: v3 empty response', false, V::draft_has_content( $v3_empty ) );
tq_check( 'draft_has_content: a text', true, V::draft_has_content( $v2_draft ) );
tq_check( 'draft_has_content: ran true', true, V::draft_has_content( array( 'ran' => true ) ) );
tq_check( 'draft_has_content: a number deep in a list', true, V::draft_has_content( array( 'blocks' => array( array( 'op' => '', 'v' => 100 ) ) ) ) );
tq_check( 'draft_has_content: an op deep in a list', true, V::draft_has_content( array( 'blocks' => array( array( 'op' => 'drive_forward', 'v' => null ) ) ) ) );
tq_check( 'draft_has_content: a string (not an array)', false, V::draft_has_content( 'text' ) );
tq_check( 'holds_old_draft: version 2 draft with text', true, V::holds_old_draft( tq_item( 'draft', $v2_draft ) ) );
tq_check( 'holds_old_draft: version 2 draft, empty', false, V::holds_old_draft( tq_item( 'draft', $v2_empty ) ) );
tq_check( 'holds_old_draft: version 3 draft', false, V::holds_old_draft( tq_item( 'draft', $v3_draft ) ) );
tq_check( 'holds_old_draft: no draft', false, V::holds_old_draft( tq_item( 'submitted', null ) ) );

echo '--- Effective version: before migration 11' . PHP_EOL;
tq_check( 'no activity version: old', OLD, V::effective( tq_item( 'draft' ), OLD, 0 ) );
tq_check( 'no activity version, pinned to new: still old', OLD, V::effective( tq_item( 'draft', $v3_draft, NEW_V ), OLD, 0 ) );

echo '--- Effective version: new items' . PHP_EOL;
tq_check( 'unpinned, no draft: new', NEW_V, V::effective( tq_item( 'draft' ), OLD, NEW_V ) );
tq_check( 'unpinned, empty v2 draft: new', NEW_V, V::effective( tq_item( 'draft', $v2_empty ), OLD, NEW_V ) );
tq_check( 'unpinned, v3 draft: new', NEW_V, V::effective( tq_item( 'draft', $v3_draft ), OLD, NEW_V ) );
tq_check( 'unpinned, v2 draft with text: old', OLD, V::effective( tq_item( 'draft', $v2_draft ), OLD, NEW_V ) );

echo '--- Effective version: pinned items (correction 2)' . PHP_EOL;
// The only move from 3 back to 2: a draft exists, is not empty and has no "format": 3.
tq_check( 'pinned to new, v2 draft with text (0.5.1 rollback save): moves to old', OLD, V::effective( tq_item( 'draft', $v2_draft, NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to new, no draft: stays new', NEW_V, V::effective( tq_item( 'draft', null, NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to new, empty v2 draft: stays new', NEW_V, V::effective( tq_item( 'draft', $v2_empty, NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to new, empty array draft: stays new', NEW_V, V::effective( tq_item( 'draft', array(), NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to new, v3 draft: stays new', NEW_V, V::effective( tq_item( 'draft', $v3_draft, NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to new, empty v3 draft: stays new', NEW_V, V::effective( tq_item( 'draft', $v3_empty, NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to new, submitted (draft cleared): stays new', NEW_V, V::effective( tq_item( 'submitted', null, NEW_V, array( 'current_submission_id' => 5 ) ), OLD, NEW_V ) );
tq_check( 'pinned to new, revise requested: stays new', NEW_V, V::effective( tq_item( 'revision', null, NEW_V, array( 'current_submission_id' => 5 ) ), OLD, NEW_V ) );
tq_check( 'pinned to new, verified: stays new', NEW_V, V::effective( tq_item( 'verified', null, NEW_V, array( 'current_submission_id' => 5 ) ), OLD, NEW_V ) );
tq_check( 'pinned to new, revise requested with a v3 draft: stays new', NEW_V, V::effective( tq_item( 'revision', $v3_draft, NEW_V ), OLD, NEW_V ) );
tq_check( 'pinned to old, submitted: stays old', OLD, V::effective( tq_item( 'submitted', null, OLD ), OLD, NEW_V ) );
tq_check( 'pinned to old, verified: stays old', OLD, V::effective( tq_item( 'verified', null, OLD ), OLD, NEW_V ) );
tq_check( 'pinned to old, revise requested, no draft: stays old', OLD, V::effective( tq_item( 'revision', null, OLD ), OLD, NEW_V ) );
tq_check( 'pinned to old, v2 draft: stays old', OLD, V::effective( tq_item( 'draft', $v2_draft, OLD ), OLD, NEW_V ) );
tq_check( 'pinned to old, empty draft: stays old (never moves forward)', OLD, V::effective( tq_item( 'draft', $v2_empty, OLD ), OLD, NEW_V ) );
tq_check( 'pinned to an older version 2 id, v2 draft: keeps its pin', 9, V::effective( tq_item( 'draft', $v2_draft, 9 ), OLD, NEW_V ) );
tq_check( 'pinned to an older id, no draft: keeps its pin', 9, V::effective( tq_item( 'submitted', null, 9 ), OLD, NEW_V ) );
tq_check( 'string ids are read as numbers', NEW_V, V::effective( tq_item( 'draft', null, (string) NEW_V ), (string) OLD, (string) NEW_V ) );

echo '--- has_work (migration 11 backfill)' . PHP_EOL;
tq_check( 'not started', false, V::has_work( tq_item( 'draft' ) ) );
tq_check( 'empty draft', false, V::has_work( tq_item( 'draft', $v2_empty ) ) );
tq_check( 'draft with text', true, V::has_work( tq_item( 'draft', $v2_draft ) ) );
tq_check( 'submitted', true, V::has_work( tq_item( 'submitted' ) ) );
tq_check( 'revise requested', true, V::has_work( tq_item( 'revision' ) ) );
tq_check( 'verified', true, V::has_work( tq_item( 'verified' ) ) );
tq_check( 'withdrawn back to draft with a submission', true, V::has_work( tq_item( 'draft', null, 0, array( 'current_submission_id' => 3 ) ) ) );
tq_check( 'only a file', true, V::has_work( tq_item( 'draft', null, 0, array( 'file_id' => 4 ) ) ) );
tq_check( 'missing status counts as draft', false, V::has_work( array() ) );

echo '--- Locks (correction 3)' . PHP_EOL;
tq_check( 'opens_next: submitted', true, V::opens_next( 'submitted' ) );
tq_check( 'opens_next: revise requested', true, V::opens_next( 'revision' ) );
tq_check( 'opens_next: verified', true, V::opens_next( 'verified' ) );
tq_check( 'opens_next: draft', false, V::opens_next( 'draft' ) );
tq_check( 'opens_next: not started', false, V::opens_next( '' ) );
$none = array();
tq_check( 'activity 1 never locked', 0, V::locked_by( 'activity-1', $none ) );
tq_check( 'activity 2 locked by 1 when nothing exists', 1, V::locked_by( 'activity-2', $none ) );
tq_check( 'activity 3 locked by 2 when nothing exists', 2, V::locked_by( 'activity-3', $none ) );
tq_check( 'unknown key never locked', 0, V::locked_by( 'stage-1', $none ) );
foreach ( array( 'submitted', 'revision', 'verified' ) as $status ) {
	$items = array( 'activity-1' => tq_item( $status ) );
	tq_check( 'activity 1 ' . $status . ': activity 2 open', 0, V::locked_by( 'activity-2', $items ) );
	tq_check( 'activity 1 ' . $status . ': activity 3 still locked by 2', 2, V::locked_by( 'activity-3', $items ) );
}
tq_check( 'activity 1 draft with text: activity 2 locked', 1, V::locked_by( 'activity-2', array( 'activity-1' => tq_item( 'draft', $v3_draft ) ) ) );
// Withdraw case: Activity 1 back to draft, Activity 2 already has work.
$withdrawn = array(
	'activity-1' => tq_item( 'draft', $v3_draft, NEW_V, array( 'current_submission_id' => 7 ) ),
	'activity-2' => tq_item( 'draft', array( 'format' => 3, 'p' => array( 'e', '', '' ) ), NEW_V ),
	'activity-3' => tq_item( 'draft' ),
);
tq_check( 'withdrawn activity 1, activity 2 has a draft: activity 2 stays open', 0, V::locked_by( 'activity-2', $withdrawn ) );
tq_check( 'withdrawn activity 1, activity 2 draft only: activity 3 locked by 2', 2, V::locked_by( 'activity-3', $withdrawn ) );
$withdrawn['activity-2'] = tq_item( 'submitted', null, NEW_V, array( 'current_submission_id' => 8 ) );
$withdrawn['activity-3'] = tq_item( 'draft', array( 'format' => 3, 'point' => '1,2' ), NEW_V );
tq_check( 'withdrawn activity 1, activity 2 submitted: activity 2 open (has work)', 0, V::locked_by( 'activity-2', $withdrawn ) );
tq_check( 'withdrawn activity 1, activity 2 submitted: activity 3 open', 0, V::locked_by( 'activity-3', $withdrawn ) );
$withdrawn['activity-2'] = tq_item( 'draft', null, NEW_V, array( 'current_submission_id' => 8 ) );
tq_check( 'activity 2 withdrawn too, activity 3 has a draft: activity 3 stays open', 0, V::locked_by( 'activity-3', $withdrawn ) );
tq_check( 'activity 2 with only a file is open', 0, V::locked_by( 'activity-2', array( 'activity-2' => tq_item( 'draft', null, 0, array( 'file_id' => 2 ) ) ) ) );
tq_check( 'activity 2 with an empty draft is still locked', 1, V::locked_by( 'activity-2', array( 'activity-2' => tq_item( 'draft', $v3_empty, NEW_V ) ) ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
