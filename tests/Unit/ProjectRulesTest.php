<?php
/**
 * Plain PHP unit test for ProjectRules (0.4.0 Final Project): stages, unlocking, file places.
 * No WordPress needed.
 *
 * Run: php tests/Unit/ProjectRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$root = dirname( __DIR__, 2 );
require $root . '/src/Domain/ItemRules.php';
require $root . '/src/Domain/FileRules.php';
require $root . '/src/Domain/ProjectRules.php';

use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\ProjectRules as P;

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

echo '--- Stages' . PHP_EOL;
tq_check( 'seven stages', array( 1, 2, 3, 4, 5, 6, 7 ), array_keys( P::STAGES ) );
tq_check( 'stage keys stage-1 to stage-7', ItemRules::STAGE_KEYS, array_map( function ( $n ) { return 'stage-' . $n; }, array_keys( P::STAGES ) ) );
tq_check( 'stage 3 has the route planner and text', array( 'tool' => 'route', 'text' => true, 'file' => '' ), P::stage( 'stage-3' ) );
tq_check( 'stage 4 has the algorithm, no text (V1.5)', array( 'tool' => 'algorithm', 'text' => false, 'file' => '' ), P::stage( 'stage-4' ) );
tq_check( 'stage 5 has experiments, no text (V1.5)', array( 'tool' => 'experiments', 'text' => false, 'file' => '' ), P::stage( 'stage-5' ) );
tq_check( 'stage 2 evidence file', 'evidence', P::stage( 'stage-2' )['file'] );
tq_check( 'stage 6 final file', 'final', P::stage( 'stage-6' )['file'] );
foreach ( array( 'activity-1', 'stage-0', 'stage-8', 'stage-10', 'project', '', 'Stage-1', ' stage-1' ) as $key ) {
	tq_check( '"' . $key . '" is not a stage', null, P::stage( $key ) );
}

echo '--- Unlocking (all three activities verified)' . PHP_EOL;
$v   = ItemRules::STATUS_VERIFIED;
$all = array( 'activity-1' => $v, 'activity-2' => $v, 'activity-3' => $v );
tq_check( 'all verified: unlocked', true, P::unlocked( $all ) );
foreach ( array( 'draft', 'submitted', 'revision', '' ) as $status ) {
	$s               = $all;
	$s['activity-2'] = $status;
	tq_check( 'activity 2 ' . ( '' === $status ? '(empty)' : $status ) . ': locked', false, P::unlocked( $s ) );
}
$s = $all;
unset( $s['activity-3'] );
tq_check( 'activity 3 missing: locked', false, P::unlocked( $s ) );
tq_check( 'nothing: locked', false, P::unlocked( array() ) );
tq_check( 'verified stages do not unlock', false, P::unlocked( array( 'stage-1' => $v, 'stage-2' => $v, 'stage-3' => $v ) ) );
tq_check( 'stages are ignored when unlocked', true, P::unlocked( $all + array( 'stage-1' => 'draft' ) ) );
tq_check( 'statuses from items', array( 'activity-1' => 'verified', 'stage-1' => '' ), P::statuses( array( 'activity-1' => array( 'status' => 'verified' ), 'stage-1' => array() ) ) );
tq_check( 'verified stages counted (activities ignored)', 2, P::verified_stages( $all + array( 'stage-1' => $v, 'stage-4' => $v, 'stage-5' => 'submitted' ) ) );

echo '--- Slots' . PHP_EOL;
tq_check( 'main slot valid', true, P::valid_slot( '' ) );
tq_check( 'experiment slot valid', true, P::valid_slot( 'x-ab12cd34' ) );
foreach ( array( 'x-ab12cd3', 'x-ab12cd345', 'x-AB12CD34', 'y-ab12cd34', 'x-ab12-d34', null, 0, array() ) as $slot ) {
	tq_check( 'slot ' . var_export( $slot, true ) . ' refused', false, P::valid_slot( $slot ) );
}
tq_check( 'test_slot', 'x-ab12cd34', P::test_slot( 'ab12cd34' ) );

echo '--- File kinds per place' . PHP_EOL;
$both = array( 'project', 'image' );
tq_check( 'activity main: both (0.3.6 rule)', $both, P::file_kinds( 'activity-1', '' ) );
tq_check( 'activity slot: none', array(), P::file_kinds( 'activity-1', 'x-ab12cd34' ) );
tq_check( 'stage 2 main: both', $both, P::file_kinds( 'stage-2', '' ) );
tq_check( 'stage 6 main: projects only', array( 'project' ), P::file_kinds( 'stage-6', '' ) );
tq_check( 'stage 5 experiment slot: both', $both, P::file_kinds( 'stage-5', 'x-ab12cd34' ) );
tq_check( 'stage 5 main: none', array(), P::file_kinds( 'stage-5', '' ) );
foreach ( array( 'stage-1', 'stage-3', 'stage-4', 'stage-7' ) as $key ) {
	tq_check( $key . ' main: none', array(), P::file_kinds( $key, '' ) );
}
tq_check( 'stage 2 slot: none', array(), P::file_kinds( 'stage-2', 'x-ab12cd34' ) );
tq_check( 'stage 6 slot: none', array(), P::file_kinds( 'stage-6', 'x-ab12cd34' ) );
tq_check( 'stage 5 bad slot: none', array(), P::file_kinds( 'stage-5', 'x-bad' ) );
tq_check( 'unknown key: none', array(), P::file_kinds( 'stage-9', '' ) );
tq_check( 'stage 6 needs a file', true, P::file_required( 'stage-6' ) );
foreach ( array( 'stage-1', 'stage-2', 'stage-5', 'activity-1', 'nope' ) as $key ) {
	tq_check( $key . ' does not need a file', false, (bool) P::file_required( $key ) );
}

echo '--- Slots in a response' . PHP_EOL;
tq_check( 'slots from experiments', array( 'x-aaaaaaaa', 'x-bbbbbbbb' ), P::slots_in( array( 'tests' => array( array( 'id' => 'aaaaaaaa' ), array( 'id' => 'bbbbbbbb' ), array( 'id' => 'aaaaaaaa' ), array( 'id' => 'BAD' ) ) ) ) );
tq_check( 'no experiments: no slots', array(), P::slots_in( array( 'text' => 'x' ) ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
