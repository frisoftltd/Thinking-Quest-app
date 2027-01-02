<?php
/**
 * Plain PHP unit test for content/chapter-01/v4.php (0.15.0): a copy of version 3 with only some
 * question texts of "Test my prediction" changed. Same keys, option ids, programs, start points,
 * schema_version 3. Version 3 itself is never edited.
 *
 * Run: php tests/Unit/ContentV4Test.php
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$root = dirname( __DIR__, 2 );
$v3   = require $root . '/content/chapter-01/v3.php';
$v4   = require $root . '/content/chapter-01/v4.php';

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

/** Every leaf path => value. */
function tq_leaves( $a, $prefix = '' ) {
	$out = array();
	foreach ( $a as $k => $v ) {
		$p = '' === $prefix ? (string) $k : $prefix . '.' . $k;
		if ( is_array( $v ) ) {
			$out += tq_leaves( $v, $p );
		} else {
			$out[ $p ] = $v;
		}
	}
	return $out;
}

$l3 = tq_leaves( $v3 );
$l4 = tq_leaves( $v4 );
tq_check( 'same paths (keys, option ids, programs, start points)', array_keys( $l3 ), array_keys( $l4 ) );
$changed = array();
foreach ( $l3 as $path => $value ) {
	if ( isset( $l4[ $path ] ) && $l4[ $path ] !== $value ) {
		$changed[] = $path;
	}
}
tq_check(
	'only these question texts changed',
	array( 'activities.0.test.where_label', 'activities.0.test.why', 'activities.1.predict.prompt', 'activities.1.test.face', 'activities.2.test.why' ),
	$changed
);
tq_check( 'schema_version 3', 3, $v4['schema_version'] );
tq_check( 'Activity 1 program unchanged (forward 400, reverse 200)', $v3['activities'][0]['program']['blocks'], $v4['activities'][0]['program']['blocks'] );
tq_check( 'Activity 1 challenge starts at 750 mm', 750, $v4['activities'][0]['apply']['start']['y'] );
tq_check( 'Activity 2 reflection question kept', $v3['activities'][1]['test']['why'], $v4['activities'][1]['test']['why'] );
foreach ( $changed as $path ) {
	tq_check( 'new text is plain and short: ' . $path, true, is_string( $l4[ $path ] ) && strlen( $l4[ $path ] ) < 140 && false === strpos( $l4[ $path ], '<' ) );
}

echo "\n" . $passed . ' of ' . ( $passed + $failed ) . " checks passed.\n";
exit( $failed ? 1 : 0 );
