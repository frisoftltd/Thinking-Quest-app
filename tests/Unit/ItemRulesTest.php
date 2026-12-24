<?php
/**
 * Plain PHP unit test for ItemRules (who may do what in each status). No WordPress needed.
 *
 * Run: php tests/Unit/ItemRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';

use Tangnest\ThinkingQuest\Domain\ItemRules as R;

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

// status => array( save, submit, withdraw ).
$matrix = array(
	R::STATUS_DRAFT     => array( true, true, false ),
	R::STATUS_REVISION  => array( true, true, false ),
	R::STATUS_SUBMITTED => array( false, false, true ),
	R::STATUS_VERIFIED  => array( false, false, false ),
	'unknown'           => array( false, false, false ),
	''                  => array( false, false, false ),
);

echo '--- Actions per status' . PHP_EOL;
foreach ( $matrix as $status => $expected ) {
	$label = '' === $status ? '(empty)' : $status;
	tq_check( $label . ': save', $expected[0], R::allows( $status, R::ACTION_SAVE ) );
	tq_check( $label . ': submit', $expected[1], R::allows( $status, R::ACTION_SUBMIT ) );
	tq_check( $label . ': withdraw', $expected[2], R::allows( $status, R::ACTION_WITHDRAW ) );
}
tq_check( 'unknown action refused', false, R::allows( R::STATUS_DRAFT, 'delete' ) );

echo '--- Verified is fully locked, revision is editable' . PHP_EOL;
tq_check( 'verified not editable', false, R::is_editable( R::STATUS_VERIFIED ) );
tq_check( 'revision editable', true, R::is_editable( R::STATUS_REVISION ) );
tq_check( 'submitted not editable', false, R::is_editable( R::STATUS_SUBMITTED ) );
tq_check( 'statuses for save (SQL)', array( R::STATUS_DRAFT, R::STATUS_REVISION ), R::statuses_for( R::ACTION_SAVE ) );
tq_check( 'statuses for withdraw (SQL)', array( R::STATUS_SUBMITTED ), R::statuses_for( R::ACTION_WITHDRAW ) );

echo '--- Counting and the next button' . PHP_EOL;
tq_check( 'submitted counts as submitted', true, R::counts_as_submitted( R::STATUS_SUBMITTED ) );
tq_check( 'verified also counts as submitted', true, R::counts_as_submitted( R::STATUS_VERIFIED ) );
tq_check( 'revision does not count as submitted', false, R::counts_as_submitted( R::STATUS_REVISION ) );
tq_check( 'draft does not count as submitted', false, R::counts_as_submitted( R::STATUS_DRAFT ) );
tq_check( 'next opens after submit', true, R::unlocks_next( R::STATUS_SUBMITTED ) );
tq_check( 'next opens when verified', true, R::unlocks_next( R::STATUS_VERIFIED ) );
tq_check( 'next stays closed for a draft', false, R::unlocks_next( R::STATUS_DRAFT ) );
tq_check( 'next stays closed for a revision', false, R::unlocks_next( R::STATUS_REVISION ) );

echo '--- Display state' . PHP_EOL;
tq_check( 'never-saved draft is "not_started"', R::STATE_NOT_STARTED, R::display_state( R::STATUS_DRAFT, false ) );
tq_check( 'saved draft is "draft"', R::STATUS_DRAFT, R::display_state( R::STATUS_DRAFT, true ) );
tq_check( 'submitted stays submitted', R::STATUS_SUBMITTED, R::display_state( R::STATUS_SUBMITTED, true ) );
tq_check( 'unknown status shows as not started', R::STATE_NOT_STARTED, R::display_state( 'odd', true ) );

echo '--- Item keys' . PHP_EOL;
tq_check( 'three item keys', array( 'activity-1', 'activity-2', 'activity-3' ), R::ITEM_KEYS );
tq_check( 'activity-2 is an item key', true, R::is_item_key( 'activity-2' ) );
tq_check( 'activity-4 is not an item key', false, R::is_item_key( 'activity-4' ) );

echo '--- Project stage keys (0.4.0)' . PHP_EOL;
tq_check( 'seven stage keys', array( 'stage-1', 'stage-2', 'stage-3', 'stage-4', 'stage-5', 'stage-6', 'stage-7' ), R::STAGE_KEYS );
tq_check( 'ITEM_KEYS still lists the activities only', 3, count( R::ITEM_KEYS ) );
tq_check( 'stage-1 is an item key', true, R::is_item_key( 'stage-1' ) );
tq_check( 'stage-7 is an item key', true, R::is_item_key( 'stage-7' ) );
tq_check( 'stage-1 is a stage key', true, R::is_stage_key( 'stage-1' ) );
tq_check( 'stage-1 is not an activity key', false, R::is_activity_key( 'stage-1' ) );
tq_check( 'activity-1 is an activity key', true, R::is_activity_key( 'activity-1' ) );
tq_check( 'activity-1 is not a stage key', false, R::is_stage_key( 'activity-1' ) );
foreach ( array( 'stage-0', 'stage-8', 'stage-01', 'Stage-1', 'stage-1 ', 'project', '' ) as $key ) {
	tq_check( '"' . $key . '" is not an item key', false, R::is_item_key( $key ) );
}
tq_check( 'stage number 5', 5, R::stage_number( 'stage-5' ) );
tq_check( 'stage number of an activity', 0, R::stage_number( 'activity-1' ) );
tq_check( 'stage number of stage-8', 0, R::stage_number( 'stage-8' ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
