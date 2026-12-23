<?php
/**
 * Plain PHP unit test for ResponseValidator. No WordPress needed.
 *
 * Run: php tests/Unit/ResponseValidatorTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ResponseValidator.php';

use Tangnest\ThinkingQuest\Domain\ResponseValidator;

$v        = new ResponseValidator();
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
 * @param array  $response Response.
 * @param string $mode     Mode.
 * @return array
 */
function tq_fields( $response, $mode = ResponseValidator::MODE_DRAFT ) {
	global $v;
	return $v->validate( $response, $mode )['fields'];
}

$full = array(
	'answers'  => array( 'I think it moves forward.', 'It went half as far.' ),
	'evidence' => 'Expected 400 mm. Observed 400 mm.',
	'route'    => array(
		array( 'type' => 'drive', 'dir' => 'forward', 'value' => 400 ),
		array( 'type' => 'turn', 'dir' => 'right', 'value' => 90 ),
	),
);

echo '--- Shape' . PHP_EOL;
tq_check( 'full response is a valid draft', array(), tq_fields( $full ) );
tq_check( 'full response is a valid submission', array(), tq_fields( $full, ResponseValidator::MODE_SUBMIT ) );
tq_check( 'not an object: refused', array( 'response' ), tq_fields( 'text' ) );
tq_check( 'a list instead of an object: refused', array( 'response' ), tq_fields( array( 'a', 'b' ) ) );
tq_check( 'unknown top-level field refused', array( 'score' ), tq_fields( array_merge( $full, array( 'score' => 10 ) ) ) );
tq_check( 'three answers refused', array( 'answers' ), tq_fields( array( 'answers' => array( 'a', 'b', 'c' ) ) ) );
tq_check( 'answers as an object refused', array( 'answers' ), tq_fields( array( 'answers' => array( 'x' => 'a' ) ) ) );
tq_check( 'answer that is not text refused', array( 'answers.1' ), tq_fields( array( 'answers' => array( 'a', 5 ) ) ) );
tq_check( 'evidence that is not text refused', array( 'evidence' ), tq_fields( array( 'evidence' => array() ) ) );

echo '--- Drafts may be incomplete' . PHP_EOL;
tq_check( 'empty object is a valid draft', array(), tq_fields( array() ) );
tq_check( 'one answer only is a valid draft', array(), tq_fields( array( 'answers' => array( 'only one' ) ) ) );
$filled = $v->validate( array( 'answers' => array( 'only one' ) ) )['value'];
tq_check( 'missing answer becomes empty text', array( 'only one', '' ), $filled['answers'] );
tq_check( 'missing route becomes empty list', array(), $filled['route'] );

echo '--- Submission needs both answers and the evidence' . PHP_EOL;
tq_check( 'empty object cannot be submitted', array( 'answers.0', 'answers.1', 'evidence' ), tq_fields( array(), ResponseValidator::MODE_SUBMIT ) );
$spaces = array(
	'answers'  => array( "   \n\t", 'ok' ),
	'evidence' => "\u{00A0}\u{200B} ",
);
tq_check( 'only spaces (incl. NBSP, zero-width) is not an answer', array( 'answers.0', 'evidence' ), tq_fields( $spaces, ResponseValidator::MODE_SUBMIT ) );
$no_route = $full;
unset( $no_route['route'] );
tq_check( 'route is optional for a submission', array(), tq_fields( $no_route, ResponseValidator::MODE_SUBMIT ) );

echo '--- Text length' . PHP_EOL;
tq_check( '5,000 characters allowed', array(), tq_fields( array( 'evidence' => str_repeat( 'a', 5000 ) ) ) );
tq_check( '5,001 characters refused', array( 'evidence' ), tq_fields( array( 'evidence' => str_repeat( 'a', 5001 ) ) ) );
tq_check( '5,000 emoji (multi-byte) allowed', array(), tq_fields( array( 'evidence' => str_repeat( "\u{1F697}", 5000 ) ) ) );
tq_check( 'invalid UTF-8 refused', array( 'answers.0' ), tq_fields( array( 'answers' => array( "bad \xC3\x28 bytes" ) ) ) );

echo '--- Route' . PHP_EOL;
$blocks = array_fill( 0, 20, array( 'type' => 'drive', 'dir' => 'forward', 'value' => 200 ) );
tq_check( '20 blocks allowed', array(), tq_fields( array( 'route' => $blocks ) ) );
$blocks[] = array( 'type' => 'turn', 'dir' => 'left', 'value' => 90 );
tq_check( '21 blocks refused', array( 'route' ), tq_fields( array( 'route' => $blocks ) ) );
tq_check( 'drive 1 mm allowed', array(), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'reverse', 'value' => 1 ) ) ) ) );
tq_check( 'drive 2000 mm allowed', array(), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'forward', 'value' => 2000 ) ) ) ) );
tq_check( 'drive 0 mm refused', array( 'route.0.value' ), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'forward', 'value' => 0 ) ) ) ) );
tq_check( 'drive 2001 mm refused', array( 'route.0.value' ), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'forward', 'value' => 2001 ) ) ) ) );
tq_check( 'drive 200.5 mm refused (whole numbers only)', array( 'route.0.value' ), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'forward', 'value' => 200.5 ) ) ) ) );
tq_check( 'drive "200" as text refused', array( 'route.0.value' ), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'forward', 'value' => '200' ) ) ) ) );
tq_check( 'drive direction "right" refused', array( 'route.0.dir' ), tq_fields( array( 'route' => array( array( 'type' => 'drive', 'dir' => 'right', 'value' => 200 ) ) ) ) );
tq_check( 'turn 360 allowed', array(), tq_fields( array( 'route' => array( array( 'type' => 'turn', 'dir' => 'left', 'value' => 360 ) ) ) ) );
tq_check( 'turn 361 refused', array( 'route.0.value' ), tq_fields( array( 'route' => array( array( 'type' => 'turn', 'dir' => 'right', 'value' => 361 ) ) ) ) );
tq_check( 'turn 0 refused', array( 'route.0.value' ), tq_fields( array( 'route' => array( array( 'type' => 'turn', 'dir' => 'right', 'value' => 0 ) ) ) ) );
tq_check( 'turn direction "forward" refused', array( 'route.0.dir' ), tq_fields( array( 'route' => array( array( 'type' => 'turn', 'dir' => 'forward', 'value' => 90 ) ) ) ) );
tq_check( 'unknown block type refused', array( 'route.0.type' ), tq_fields( array( 'route' => array( array( 'type' => 'jump', 'dir' => 'up', 'value' => 1 ) ) ) ) );
tq_check( 'unknown block field refused', array( 'route.1.speed' ), tq_fields( array( 'route' => array( array( 'type' => 'turn', 'dir' => 'left', 'value' => 90 ), array( 'type' => 'drive', 'dir' => 'forward', 'value' => 9, 'speed' => 5 ) ) ) ) );
tq_check( 'block that is not an object refused', array( 'route.0' ), tq_fields( array( 'route' => array( 'drive' ) ) ) );

echo '--- Helpers' . PHP_EOL;
tq_check( 'has_content: empty response', false, ResponseValidator::has_content( ResponseValidator::empty_response() ) );
tq_check( 'has_content: a route only', true, ResponseValidator::has_content( array( 'answers' => array( '', '' ), 'evidence' => '', 'route' => array( 1 ) ) ) );
tq_check( 'is_blank: tabs and NBSP', true, ResponseValidator::is_blank( "\t\u{00A0}" ) );
tq_check( 'is_blank: a word', false, ResponseValidator::is_blank( ' a ' ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
