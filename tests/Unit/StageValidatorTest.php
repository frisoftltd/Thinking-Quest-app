<?php
/**
 * Plain PHP unit test for StageValidator (0.4.0 Final Project stage responses).
 * No WordPress needed. Synthetic text only.
 *
 * Run: php tests/Unit/StageValidatorTest.php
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
require $root . '/src/Domain/ResponseValidator.php';
require $root . '/src/Domain/StageValidator.php';

use Tangnest\ThinkingQuest\Domain\ResponseValidator as RV;
use Tangnest\ThinkingQuest\Domain\StageValidator;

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

$v = new StageValidator();

/**
 * Validates decoded JSON, as the REST controller receives it.
 *
 * @param string $json JSON.
 * @param string $key  Stage key.
 * @param string $mode Mode.
 * @return array
 */
function tq_json( $json, $key, $mode = RV::MODE_DRAFT ) {
	global $v;
	return $v->validate( json_decode( $json, true ), $key, $mode );
}

echo '--- Empty responses (stage shapes)' . PHP_EOL;
tq_check( 'stage 1', array( 'text' => '' ), StageValidator::empty_response( 'stage-1' ) );
tq_check( 'stage 3', array( 'text' => '', 'route' => array() ), StageValidator::empty_response( 'stage-3' ) );
tq_check( 'stage 4', array( 'blocks' => array() ), StageValidator::empty_response( 'stage-4' ) );
tq_check( 'stage 5', array( 'tests' => array() ), StageValidator::empty_response( 'stage-5' ) );
tq_check( 'not a stage', array(), StageValidator::empty_response( 'activity-1' ) );

echo '--- Drafts' . PHP_EOL;
tq_check( 'empty object is a valid draft', true, tq_json( '{}', 'stage-1' )['valid'] );
tq_check( 'empty draft value is the stage shape', array( 'text' => '', 'route' => array() ), tq_json( '{}', 'stage-3' )['value'] );
tq_check( 'text draft', array( 'text' => 'My goal' ), tq_json( '{"text":"My goal"}', 'stage-1' )['value'] );
tq_check( 'blank text is fine in a draft', true, tq_json( '{"text":"   "}', 'stage-7' )['valid'] );
tq_check( 'a list is refused', array( 'response' ), tq_json( '["a"]', 'stage-1' )['fields'] );
tq_check( 'a string is refused', array( 'response' ), tq_json( '"a"', 'stage-1' )['fields'] );
tq_check( 'an activity key is refused', array( 'response' ), tq_json( '{}', 'activity-1' )['fields'] );
tq_check( 'unknown field refused', array( 'answers' ), tq_json( '{"text":"a","answers":["x"]}', 'stage-1' )['fields'] );
tq_check( 'route on stage 1 refused', array( 'route' ), tq_json( '{"route":[]}', 'stage-1' )['fields'] );
tq_check( 'text on stage 4 refused (no text box in V1.5)', array( 'text' ), tq_json( '{"text":"a"}', 'stage-4' )['fields'] );
tq_check( 'tests on stage 3 refused', array( 'tests' ), tq_json( '{"tests":[]}', 'stage-3' )['fields'] );
tq_check( 'text not a string', array( 'text' ), tq_json( '{"text":5}', 'stage-1' )['fields'] );
tq_check( 'text 5,000 characters accepted', true, $v->validate( array( 'text' => str_repeat( 'é', 5000 ) ), 'stage-1' )['valid'] );
tq_check( 'text 5,001 characters refused', array( 'text' ), $v->validate( array( 'text' => str_repeat( 'a', 5001 ) ), 'stage-1' )['fields'] );
tq_check( 'invalid UTF-8 refused', array( 'text' ), $v->validate( array( 'text' => "a\xC3" ), 'stage-1' )['fields'] );

echo '--- Route (stage 3)' . PHP_EOL;
$ok = '{"text":"","route":[{"k":0,"v":500,"c":0},{"k":1,"v":3000,"c":5},{"k":2,"v":1,"c":1},{"k":3,"v":360,"c":2},{"k":4,"v":0,"c":3}]}';
tq_check( 'all five moves at their limits', true, tq_json( $ok, 'stage-3' )['valid'] );
tq_check( 'value kept', 5, count( tq_json( $ok, 'stage-3' )['value']['route'] ) );
$bad = array(
	'drive 0'             => array( '{"k":0,"v":0,"c":0}', 'route.0.v' ),
	'drive 3001'          => array( '{"k":0,"v":3001,"c":0}', 'route.0.v' ),
	'reverse -5'          => array( '{"k":1,"v":-5,"c":0}', 'route.0.v' ),
	'turn 361'            => array( '{"k":3,"v":361,"c":0}', 'route.0.v' ),
	'turn 0'              => array( '{"k":2,"v":0,"c":0}', 'route.0.v' ),
	'drive 12.5'          => array( '{"k":0,"v":12.5,"c":0}', 'route.0.v' ),
	'drive "500"'         => array( '{"k":0,"v":"500","c":0}', 'route.0.v' ),
	'mark with a value'   => array( '{"k":4,"v":10,"c":0}', 'route.0.v' ),
	'move 5'              => array( '{"k":5,"v":10,"c":0}', 'route.0.k' ),
	'move "0"'            => array( '{"k":"0","v":10,"c":0}', 'route.0.k' ),
	'colour 6'            => array( '{"k":0,"v":10,"c":6}', 'route.0.c' ),
	'colour missing'      => array( '{"k":0,"v":10}', 'route.0.c' ),
	'extra field'         => array( '{"k":0,"v":10,"c":0,"x":1}', 'route.0.x' ),
	'a list for a step'   => array( '[0,10,0]', 'route.0' ),
);
foreach ( $bad as $name => $case ) {
	tq_check( 'route: ' . $name, array( $case[1] ), tq_json( '{"route":[' . $case[0] . ']}', 'stage-3' )['fields'] );
}
$forty = '{"route":[' . implode( ',', array_fill( 0, 40, '{"k":0,"v":10,"c":0}' ) ) . ']}';
$many  = '{"route":[' . implode( ',', array_fill( 0, 41, '{"k":0,"v":10,"c":0}' ) ) . ']}';
tq_check( '40 steps accepted', true, tq_json( $forty, 'stage-3' )['valid'] );
tq_check( '41 steps refused', array( 'route' ), tq_json( $many, 'stage-3' )['fields'] );
tq_check( 'route as an object refused', array( 'route' ), tq_json( '{"route":{"a":1}}', 'stage-3' )['fields'] );

echo '--- Algorithm (stage 4)' . PHP_EOL;
tq_check( 'blocks accepted', array( 'blocks' => array( array( 'k' => 0, 'v' => 400 ), array( 'k' => 3, 'v' => 90 ) ) ), tq_json( '{"blocks":[{"k":0,"v":400},{"k":3,"v":90}]}', 'stage-4' )['value'] );
tq_check( 'no visit marks in the algorithm', array( 'blocks.0.k' ), tq_json( '{"blocks":[{"k":4,"v":0}]}', 'stage-4' )['fields'] );
tq_check( 'no colour in the algorithm', array( 'blocks.0.c' ), tq_json( '{"blocks":[{"k":0,"v":10,"c":0}]}', 'stage-4' )['fields'] );

echo '--- Experiments (stage 5)' . PHP_EOL;
$t = function ( $over = array() ) {
	return array_merge( array( 'id' => 'ab12cd34', 'a' => array( 'p', 'o', 'r', '' ), 'r' => 'worked', 'saved' => true ), $over );
};
tq_check( 'a saved experiment', true, $v->validate( array( 'tests' => array( $t() ) ), 'stage-5' )['valid'] );
tq_check( 'missing answers become empty strings', array( 'id' => 'ab12cd34', 'a' => array( 'x', '', '', '' ), 'r' => '', 'saved' => false ), $v->validate( array( 'tests' => array( array( 'id' => 'ab12cd34', 'a' => array( 'x' ) ) ) ), 'stage-5' )['value']['tests'][0] );
tq_check( 'bad id', array( 'tests.0.id' ), $v->validate( array( 'tests' => array( $t( array( 'id' => 'AB12CD34' ) ) ) ), 'stage-5' )['fields'] );
tq_check( 'duplicate id', array( 'tests.1.id' ), $v->validate( array( 'tests' => array( $t(), $t() ) ), 'stage-5' )['fields'] );
tq_check( 'five answers', array( 'tests.0.a' ), $v->validate( array( 'tests' => array( $t( array( 'a' => array( '', '', '', '', '' ) ) ) ) ), 'stage-5' )['fields'] );
tq_check( 'answer not a string', array( 'tests.0.a.1' ), $v->validate( array( 'tests' => array( $t( array( 'a' => array( '', 3 ) ) ) ) ), 'stage-5' )['fields'] );
tq_check( 'bad result', array( 'tests.0.r' ), $v->validate( array( 'tests' => array( $t( array( 'r' => 'It worked' ) ) ) ), 'stage-5' )['fields'] );
tq_check( 'saved not a boolean', array( 'tests.0.saved' ), $v->validate( array( 'tests' => array( $t( array( 'saved' => 1 ) ) ) ), 'stage-5' )['fields'] );
tq_check( 'extra field', array( 'tests.0.file' ), $v->validate( array( 'tests' => array( $t( array( 'file' => 3 ) ) ) ), 'stage-5' )['fields'] );
$ten    = array();
$eleven = array();
for ( $i = 0; $i < 11; $i++ ) {
	$test = $t( array( 'id' => sprintf( 'test%04d', $i ) ) );
	if ( $i < 10 ) {
		$ten[] = $test;
	}
	$eleven[] = $test;
}
tq_check( '10 experiments accepted', true, $v->validate( array( 'tests' => $ten ), 'stage-5' )['valid'] );
tq_check( '11 experiments refused', array( 'tests' ), $v->validate( array( 'tests' => $eleven ), 'stage-5' )['fields'] );

echo '--- test_complete (V1.5 validTest)' . PHP_EOL;
tq_check( 'worked: change may be blank', true, StageValidator::test_complete( $t() ) );
tq_check( 'improve: change needed', false, StageValidator::test_complete( $t( array( 'r' => 'improve' ) ) ) );
tq_check( 'improve with a change', true, StageValidator::test_complete( $t( array( 'r' => 'improve', 'a' => array( 'p', 'o', 'r', 'c' ) ) ) ) );
tq_check( 'no result', false, StageValidator::test_complete( $t( array( 'r' => '' ) ) ) );
tq_check( 'blank prediction', false, StageValidator::test_complete( $t( array( 'a' => array( ' ', 'o', 'r', '' ) ) ) ) );

echo '--- Submit' . PHP_EOL;
$s = RV::MODE_SUBMIT;
tq_check( 'stage 1 blank text', array( 'text' ), tq_json( '{"text":"  "}', 'stage-1', $s )['fields'] );
tq_check( 'stage 1 with text', true, tq_json( '{"text":"Visit four castles"}', 'stage-1', $s )['valid'] );
tq_check( 'stage 1 missing text', array( 'text' ), tq_json( '{}', 'stage-1', $s )['fields'] );
tq_check( 'stage 3 needs a drive (visit only)', array( 'route' ), tq_json( '{"text":"a","route":[{"k":4,"v":0,"c":0},{"k":3,"v":90,"c":0}]}', 'stage-3', $s )['fields'] );
tq_check( 'stage 3 reverse counts as a drive', true, tq_json( '{"text":"a","route":[{"k":1,"v":90,"c":0}]}', 'stage-3', $s )['valid'] );
tq_check( 'stage 3 text and route both missing', array( 'text', 'route' ), tq_json( '{}', 'stage-3', $s )['fields'] );
tq_check( 'stage 4 needs a block', array( 'blocks' ), tq_json( '{"blocks":[]}', 'stage-4', $s )['fields'] );
tq_check( 'stage 4 a turn is enough', true, tq_json( '{"blocks":[{"k":2,"v":90}]}', 'stage-4', $s )['valid'] );
tq_check( 'stage 5 needs an experiment', array( 'tests' ), tq_json( '{"tests":[]}', 'stage-5', $s )['fields'] );
tq_check( 'stage 5 unsaved experiment', array( 'tests.0' ), $v->validate( array( 'tests' => array( $t( array( 'saved' => false ) ) ) ), 'stage-5', $s )['fields'] );
tq_check( 'stage 5 incomplete experiment', array( 'tests.1' ), $v->validate( array( 'tests' => array( $t(), $t( array( 'id' => 'zz12cd34', 'r' => 'improve' ) ) ) ), 'stage-5', $s )['fields'] );
tq_check( 'stage 5 complete', true, $v->validate( array( 'tests' => array( $t() ) ), 'stage-5', $s )['valid'] );
tq_check( 'stage 6 text is enough here (the file is checked by the controller)', true, tq_json( '{"text":"It drives"}', 'stage-6', $s )['valid'] );
tq_check( 'format errors come before missing fields', array( 'route.0.v' ), tq_json( '{"text":"","route":[{"k":0,"v":0,"c":0}]}', 'stage-3', $s )['fields'] );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
