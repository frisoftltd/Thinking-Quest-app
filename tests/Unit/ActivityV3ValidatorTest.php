<?php
/**
 * Plain PHP unit test for ActivityV3Validator (0.6.0): version 3 activity responses, checked
 * against the real content/chapter-01/v3.php option lists. Synthetic answers only.
 *
 * Run: php tests/Unit/ActivityV3ValidatorTest.php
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
require $root . '/src/Domain/ActivityV3Validator.php';

use Tangnest\ThinkingQuest\Domain\ActivityV3Validator as A;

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

$content = require $root . '/content/chapter-01/v3.php';
$labels  = $content['labels'];
list( $a1, $a2, $a3 ) = $content['activities'];
$v = new A();

/**
 * @return array{valid: bool, fields: string[], value: array}
 */
function tq_run( $response, $activity, $mode = A::MODE_DRAFT ) {
	global $v, $labels;
	return $v->validate( $response, $activity, $labels, $mode );
}

$full1 = array(
	'format'  => 3,
	'pred'    => 'ahead200',
	'reason'  => 'Synthetic reason.',
	'ran'     => true,
	'where'   => 'start',
	'face'    => 'n',
	'match'   => 'yes',
	'explain' => 'Synthetic explanation.',
	'blocks'  => array( array( 'op' => 'drive_reverse', 'v' => 750 ) ),
);
$full2 = array(
	'format'  => 3,
	'p'       => array( 'e', 's', 'w' ),
	'why'     => array( 'One.', 'Two.', 'Three.' ),
	't'       => array( 'e', 'w', 's' ),
	'match'   => 'two',
	'explain' => 'Synthetic explanation.',
	'pick'    => 'left90',
);
$full3 = array_merge(
	$full1,
	array(
		'point'  => '1,2',
		'pred'   => 'e',
		'where'  => 'e200n400',
		'blocks' => array( array( 'op' => 'turn_left', 'v' => 90 ), array( 'op' => 'drive_forward', 'v' => 400 ) ),
	)
);

echo '--- Keys and empty responses' . PHP_EOL;
tq_check( 'drive keys', array( 'format', 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks' ), A::keys( 'drive' ) );
tq_check( 'turns keys', array( 'format', 'p', 'why', 't', 'match', 'explain', 'pick' ), A::keys( 'turns' ) );
tq_check( 'grid keys', array_merge( array( 'format', 'point' ), array_slice( A::keys( 'drive' ), 1 ) ), A::keys( 'grid' ) );
tq_check( 'unknown flow has no keys', array(), A::keys( 'other' ) );
foreach ( array( 'drive', 'turns', 'grid' ) as $flow ) {
	tq_check( $flow . ': empty response keys', A::keys( $flow ), array_keys( A::empty_response( $flow ) ) );
	tq_check( $flow . ': empty response has no content', false, A::has_content( A::empty_response( $flow ) ) );
}

echo '--- Complete submissions pass' . PHP_EOL;
foreach ( array( array( $full1, $a1 ), array( $full2, $a2 ), array( $full3, $a3 ) ) as $pair ) {
	$r = tq_run( $pair[0], $pair[1], A::MODE_SUBMIT );
	tq_check( $pair[1]['key'] . ': complete submission valid', array( true, array() ), array( $r['valid'], $r['fields'] ) );
	$want = $pair[0];
	$got  = $r['value'];
	ksort( $want );
	ksort( $got );
	tq_check( $pair[1]['key'] . ': value equals input', $want, $got );
}

echo '--- Drafts may be incomplete' . PHP_EOL;
tq_check( 'drive: only format', true, tq_run( array( 'format' => 3 ), $a1 )['valid'] );
tq_check( 'drive: incomplete block row', true, tq_run( array( 'format' => 3, 'blocks' => array( array( 'op' => '', 'v' => null ) ) ), $a1 )['valid'] );
tq_check( 'turns: partial lists', true, tq_run( array( 'format' => 3, 'p' => array( 'e' ), 'why' => array( 'x' ) ), $a2 )['valid'] );
tq_check( 'turns: partial list keeps three slots', array( 'e', '', '' ), tq_run( array( 'format' => 3, 'p' => array( 'e' ) ), $a2 )['value']['p'] );
tq_check( 'grid: no point yet', true, tq_run( array( 'format' => 3, 'point' => '' ), $a3 )['valid'] );
tq_check( 'empty draft response with format is valid', true, tq_run( A::empty_response( 'grid' ), $a3 )['valid'] );

echo '--- Refusals' . PHP_EOL;
tq_check( 'empty array', array( 'response' ), tq_run( array(), $a1 )['fields'] );
tq_check( 'a list', array( 'response' ), tq_run( array( 1, 2 ), $a1 )['fields'] );
tq_check( 'a string', array( 'response' ), tq_run( 'x', $a1 )['fields'] );
tq_check( 'activity without flow', array( 'response' ), tq_run( $full1, array( 'key' => 'activity-1' ) )['fields'] );
tq_check( 'missing format', array( 'format' ), tq_run( array( 'pred' => 'start' ), $a1 )['fields'] );
tq_check( 'format "3" as string', array( 'format' ), tq_run( array( 'format' => '3' ), $a1 )['fields'] );
tq_check( 'format 2', array( 'format' ), tq_run( array( 'format' => 2 ), $a1 )['fields'] );
tq_check( 'unknown key', array( 'answer' ), tq_run( array( 'format' => 3, 'answer' => 'x' ), $a1 )['fields'] );
tq_check( 'version 2 shape is refused (cross-shape)', true, in_array( 'prediction', tq_run( array( 'format' => 3, 'prediction' => 'x' ), $a1 )['fields'], true ) );
tq_check( 'turns keys on a drive activity', array( 'p', 'pick' ), tq_run( array( 'format' => 3, 'p' => array(), 'pick' => 'left90' ), $a1 )['fields'] );
tq_check( 'drive: unknown prediction id', array( 'pred' ), tq_run( array( 'format' => 3, 'pred' => 'nowhere' ), $a1 )['fields'] );
tq_check( 'drive: grid where id on activity 1', array( 'where' ), tq_run( array( 'format' => 3, 'where' => 'e200n400' ), $a1 )['fields'] );
tq_check( 'grid: activity 1 where id on activity 3', array( 'where' ), tq_run( array( 'format' => 3, 'where' => 'ahead200' ), $a3 )['fields'] );
tq_check( 'face: label instead of id', array( 'face' ), tq_run( array( 'format' => 3, 'face' => '↑ North' ), $a1 )['fields'] );
tq_check( 'match: activity 2 id on activity 1', array( 'match' ), tq_run( array( 'format' => 3, 'match' => 'two' ), $a1 )['fields'] );
tq_check( 'ran: string', array( 'ran' ), tq_run( array( 'format' => 3, 'ran' => 'yes' ), $a1 )['fields'] );
tq_check( 'ran: 1', array( 'ran' ), tq_run( array( 'format' => 3, 'ran' => 1 ), $a1 )['fields'] );
tq_check( 'text: number', array( 'reason' ), tq_run( array( 'format' => 3, 'reason' => 5 ), $a1 )['fields'] );
tq_check( 'text: 5000 characters', true, tq_run( array( 'format' => 3, 'reason' => str_repeat( 'é', 5000 ) ), $a1 )['valid'] );
tq_check( 'text: 5001 characters', array( 'reason' ), tq_run( array( 'format' => 3, 'reason' => str_repeat( 'a', 5001 ) ), $a1 )['fields'] );
tq_check( 'text: invalid UTF-8', array( 'explain' ), tq_run( array( 'format' => 3, 'explain' => "\xC3\x28" ), $a1 )['fields'] );
tq_check( 'turns: four predictions', array( 'p' ), tq_run( array( 'format' => 3, 'p' => array( 'n', 'n', 'n', 'n' ) ), $a2 )['fields'] );
tq_check( 'turns: keyed list', array( 'p' ), tq_run( array( 'format' => 3, 'p' => array( 1 => 'n' ) ), $a2 )['fields'] );
tq_check( 'turns: bad direction in slot 1', array( 't.1' ), tq_run( array( 'format' => 3, 't' => array( 'n', 'up', 'n' ) ), $a2 )['fields'] );
tq_check( 'turns: why not a string', array( 'why.2' ), tq_run( array( 'format' => 3, 'why' => array( 'a', 'b', array() ) ), $a2 )['fields'] );
tq_check( 'turns: unknown pick', array( 'pick' ), tq_run( array( 'format' => 3, 'pick' => 'left45' ), $a2 )['fields'] );

echo '--- Blocks' . PHP_EOL;
$b = function ( $blocks, $activity ) {
	return tq_run( array( 'format' => 3, 'blocks' => $blocks ), $activity )['fields'];
};
tq_check( 'drive 1 mm', array(), $b( array( array( 'op' => 'drive_forward', 'v' => 1 ) ), $a1 ) );
tq_check( 'drive 2000 mm', array(), $b( array( array( 'op' => 'drive_forward', 'v' => 2000 ) ), $a1 ) );
tq_check( 'drive 0 mm', array( 'blocks.0.v' ), $b( array( array( 'op' => 'drive_forward', 'v' => 0 ) ), $a1 ) );
tq_check( 'drive 2001 mm', array( 'blocks.0.v' ), $b( array( array( 'op' => 'drive_forward', 'v' => 2001 ) ), $a1 ) );
tq_check( 'drive 1.5 mm', array( 'blocks.0.v' ), $b( array( array( 'op' => 'drive_forward', 'v' => 1.5 ) ), $a1 ) );
tq_check( 'drive "100" (string)', array( 'blocks.0.v' ), $b( array( array( 'op' => 'drive_forward', 'v' => '100' ) ), $a1 ) );
tq_check( 'turn on activity 1 refused', array( 'blocks.0.op' ), $b( array( array( 'op' => 'turn_left', 'v' => 90 ) ), $a1 ) );
tq_check( 'activity 1: two blocks refused', array( 'blocks' ), $b( array( array( 'op' => 'drive_forward', 'v' => 1 ), array( 'op' => 'drive_forward', 'v' => 1 ) ), $a1 ) );
tq_check( 'turn 360°', array(), $b( array( array( 'op' => 'turn_right', 'v' => 360 ) ), $a3 ) );
tq_check( 'turn 361°', array( 'blocks.0.v' ), $b( array( array( 'op' => 'turn_right', 'v' => 361 ) ), $a3 ) );
tq_check( 'turn 2000 is a turn, not a drive', array( 'blocks.0.v' ), $b( array( array( 'op' => 'turn_right', 'v' => 2000 ) ), $a3 ) );
tq_check( 'extra block key', array( 'blocks.0.label' ), $b( array( array( 'op' => 'turn_right', 'v' => 90, 'label' => 'x' ) ), $a3 ) );
tq_check( 'block is a list', array( 'blocks.0' ), $b( array( array( 'turn_right', 90 ) ), $a3 ) );
tq_check( 'blocks not a list', array( 'blocks' ), $b( array( 'a' => array( 'op' => 'turn_right', 'v' => 90 ) ), $a3 ) );
tq_check( 'activity 3: 20 blocks', array(), $b( array_fill( 0, 20, array( 'op' => 'drive_forward', 'v' => 200 ) ), $a3 ) );
tq_check( 'activity 3: 21 blocks', array( 'blocks' ), $b( array_fill( 0, 21, array( 'op' => 'drive_forward', 'v' => 200 ) ), $a3 ) );
$r = tq_run( array( 'format' => 3, 'blocks' => array( array( 'op' => 'drive_forward', 'v' => 200 ), array( 'op' => 'bad', 'v' => 1 ) ) ), $a3 );
tq_check( 'one bad block keeps no blocks', array(), $r['value']['blocks'] );

echo '--- Grid point' . PHP_EOL;
foreach ( array( '0,0', '-3,-1', '3,5', '-1,4' ) as $p ) {
	tq_check( 'point ' . $p . ' valid', array(), tq_run( array( 'format' => 3, 'point' => $p ), $a3 )['fields'] );
}
foreach ( array( '4,0', '0,6', '-4,0', '0,-2', '-0,1', '1,-0', '1, 2', '1,2,3', '12,1', 'a,b' ) as $p ) {
	tq_check( 'point "' . $p . '" refused', array( 'point' ), tq_run( array( 'format' => 3, 'point' => $p ), $a3 )['fields'] );
}
tq_check( 'point as array refused', array( 'point' ), tq_run( array( 'format' => 3, 'point' => array( 1, 2 ) ), $a3 )['fields'] );
tq_check( 'point on activity 1 is unknown', array( 'point' ), tq_run( array( 'format' => 3, 'point' => '1,1' ), $a1 )['fields'] );

echo '--- Submission needs every step (fields in learner order)' . PHP_EOL;
$order1 = array( 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks' );
tq_check( 'drive: nothing filled', $order1, tq_run( array( 'format' => 3 ), $a1, A::MODE_SUBMIT )['fields'] );
foreach ( array( 'pred', 'reason', 'where', 'face', 'match', 'explain' ) as $key ) {
	$r = $full1;
	$r[ $key ] = '';
	tq_check( 'drive: missing ' . $key, array( $key ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
}
$r = $full1;
$r['reason'] = "  \n\t ";
tq_check( 'drive: blank reason counts as missing', array( 'reason' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r = $full1;
$r['ran'] = false;
tq_check( 'drive: ran not ticked', array( 'ran' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r = $full1;
$r['blocks'] = array();
tq_check( 'drive: no block', array( 'blocks' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r['blocks'] = array( array( 'op' => '', 'v' => 100 ) );
tq_check( 'drive: block without op', array( 'blocks.0.op' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r['blocks'] = array( array( 'op' => 'drive_forward', 'v' => null ) );
tq_check( 'drive: block without number', array( 'blocks.0.v' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r['blocks'] = array( array( 'op' => 'drive_forward', 'v' => 9999 ) );
tq_check( 'drive: bad number reported once', array( 'blocks.0.v' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r = $full3;
$r['point'] = '';
tq_check( 'grid: missing point', array( 'point' ), tq_run( $r, $a3, A::MODE_SUBMIT )['fields'] );
$r['blocks'][1]['op'] = '';
tq_check( 'grid: missing point then block 2 op', array( 'point', 'blocks.1.op' ), tq_run( $r, $a3, A::MODE_SUBMIT )['fields'] );
tq_check(
	'turns: nothing filled',
	array( 'p.0', 'why.0', 'p.1', 'why.1', 'p.2', 'why.2', 't.0', 't.1', 't.2', 'explain', 'pick' ),
	tq_run( array( 'format' => 3 ), $a2, A::MODE_SUBMIT )['fields']
);
// 0.15.0: Activity 2 is complete without the manual match; Activities 1 and 3 still need it.
$r = $full2;
unset( $r['match'] );
tq_check( 'turns: complete without match (0.15.0)', array(), tq_run( $r, $a2, A::MODE_SUBMIT )['fields'] );
$r['match'] = '';
tq_check( 'turns: empty match is not missing (0.15.0)', array(), tq_run( $r, $a2, A::MODE_SUBMIT )['fields'] );
$r = $full1;
$r['match'] = '';
tq_check( 'drive: match still required (0.15.0)', array( 'match' ), tq_run( $r, $a1, A::MODE_SUBMIT )['fields'] );
$r = $full3;
$r['match'] = '';
tq_check( 'grid: match still required (0.15.0)', array( 'match' ), tq_run( $r, $a3, A::MODE_SUBMIT )['fields'] );
$r = $full2;
$r['why'][1] = ' ';
$r['t'][2]   = '';
tq_check( 'turns: missing why 2 and test 3', array( 'why.1', 't.2' ), tq_run( $r, $a2, A::MODE_SUBMIT )['fields'] );
$r = $full2;
$r['pick'] = '';
tq_check( 'turns: missing pick', array( 'pick' ), tq_run( $r, $a2, A::MODE_SUBMIT )['fields'] );
tq_check( 'missing(): same order without validate', $order1, A::missing( 'drive', A::empty_response( 'drive' ), $a1 ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
