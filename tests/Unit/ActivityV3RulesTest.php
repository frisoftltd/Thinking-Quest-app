<?php
/**
 * Plain PHP unit test for src/Domain/ActivityV3Rules.php (0.15.0): Activity 2 automatic matching
 * and the prediction lock. The cases are in tests/Unit/turn-cases.json (synthetic), shared with
 * activity3.test.js so PHP and JS give the same results.
 *
 * Run: php tests/Unit/ActivityV3RulesTest.php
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
require $root . '/src/Domain/ActivityV3Rules.php';

use Tangnest\ThinkingQuest\Domain\ActivityV3Rules as R;

$passed = 0;
$failed = 0;

function tq_check( $name, $expected, $actual ) {
	global $passed, $failed;
	if ( $expected === $actual ) {
		++$passed;
		echo 'PASS  ' . $name . "\n";
	} else {
		++$failed;
		echo 'FAIL  ' . $name . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ")\n";
	}
}

$cases = json_decode( (string) file_get_contents( __DIR__ . '/turn-cases.json' ), true );

echo "--- Automatic matching\n";
foreach ( $cases['match'] as $c ) {
	$r = R::turn_results( $c['p'], $c['t'] );
	tq_check( $c['name'] . ' (status)', $c['status'], $r['status'] );
	tq_check( $c['name'] . ' (counts)', array( $c['recorded'], $c['matched'], 3 ), array( $r['recorded'], $r['matched'], $r['total'] ) );
}
tq_check( 'not arrays: all waiting', array( 'waiting', 'waiting', 'waiting' ), R::turn_results( null, 'x' )['status'] );
foreach ( array( 'n' => 'n', 'N' => 'n', 'North' => 'n', '↑ North' => 'n', '→ East' => 'e', 'e' => 'e', 'S' => 's', '← West' => 'w', 'west' => 'w', 'NE' => '', 'x' => '', '' => '' ) as $in => $out ) {
	tq_check( 'direction "' . $in . '"', $out, R::direction( (string) $in ) );
}
tq_check( 'direction of a number', '', R::direction( 5 ) );

echo "--- Kept values (old match, prediction lock)\n";
foreach ( $cases['keep'] as $c ) {
	$v = R::keep_turns( $c['value'], $c['stored'], $c['open'] );
	tq_check( $c['name'] . ' (p)', $c['p'], $v['p'] );
	tq_check( $c['name'] . ' (why)', $c['why'], $v['why'] );
	tq_check( $c['name'] . ' (match)', $c['match'], $v['match'] );
	tq_check( $c['name'] . ' (t unchanged)', $c['value']['t'], $v['t'] );
}
tq_check( 'observed: empty', false, R::observed( array( 't' => array( '', '', '' ) ) ) );
tq_check( 'observed: one', true, R::observed( array( 't' => array( '', 'e', '' ) ) ) );
tq_check( 'observed: not an array', false, R::observed( null ) );

echo "\n" . $passed . ' of ' . ( $passed + $failed ) . " checks passed.\n";
exit( $failed ? 1 : 0 );
