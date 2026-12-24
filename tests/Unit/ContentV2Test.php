<?php
/**
 * Plain PHP unit test for content/chapter-01/v2.php (0.4.0): v1 unchanged plus the Final
 * Project (seven stages that match ProjectRules). No WordPress needed.
 *
 * Run: php tests/Unit/ContentV2Test.php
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
use Tangnest\ThinkingQuest\Domain\ProjectRules;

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
 * @param mixed $value Value.
 * @return bool A non-empty string (more than spaces).
 */
function tq_filled( $value ) {
	return is_string( $value ) && '' !== trim( $value );
}

$file   = $root . '/content/chapter-01/v2.php';
$source = (string) file_get_contents( $file );
$v2     = require $file;
$v1     = require $root . '/content/chapter-01/v1.php';

echo '--- File' . PHP_EOL;
tq_check( 'file returns an array', true, is_array( $v2 ) );
tq_check( 'file exits without ABSPATH', true, false !== strpos( $source, "if ( ! defined( 'ABSPATH' ) ) {\n\texit;" ) );
tq_check( 'file is valid UTF-8', 1, preg_match( '//u', $source ) );
tq_check( 'no UTF-8 byte order mark', false, 0 === strpos( $source, "\xEF\xBB\xBF" ) );
tq_check( 'schema_version 2', 2, $v2['schema_version'] );
tq_check( 'encodes as JSON', true, is_string( json_encode( $v2, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );

echo '--- Version 1 content unchanged' . PHP_EOL;
$rest = $v2;
unset( $rest['project'], $rest['schema_version'] );
$old = $v1;
unset( $old['schema_version'] );
tq_check( 'v2 without the project equals v1', true, $old === $rest );

echo '--- Final Project' . PHP_EOL;
$p     = $v2['project'];
$empty = array();
foreach ( array( 'eyebrow', 'icon', 'title', 'intro' ) as $field ) {
	if ( ! tq_filled( isset( $p[ $field ] ) ? $p[ $field ] : null ) ) {
		$empty[] = 'project.' . $field;
	}
}
foreach ( array( 'icon', 'title', 'text' ) as $field ) {
	if ( ! tq_filled( isset( $p['hint'][ $field ] ) ? $p['hint'][ $field ] : null ) ) {
		$empty[] = 'project.hint.' . $field;
	}
}
tq_check( 'title', 'Castle Explorer — My Final Project', $p['title'] );
tq_check( 'hint link', array( 'url' => 'https://vr.vex.com/', 'label' => 'Open VEXcode VR' ), $p['hint']['link'] );
tq_check( 'seven stages', 7, count( $p['stages'] ) );
tq_check( 'stage keys match ItemRules', ItemRules::STAGE_KEYS, array_column( $p['stages'], 'key' ) );
tq_check( 'stage names (V1.5)', array( 'My Goal', 'My Knowledge', 'My Strategy', 'My Algorithm', 'My Experiments', 'My Final Proof', 'My Reflection' ), array_column( $p['stages'], 'name' ) );
foreach ( $p['stages'] as $i => $stage ) {
	$rule = ProjectRules::stage( $stage['key'] );
	tq_check( $stage['key'] . ': number', $i + 1, $stage['number'] );
	tq_check( $stage['key'] . ': tool matches ProjectRules', $rule['tool'], $stage['tool'] );
	tq_check( $stage['key'] . ': file matches ProjectRules', $rule['file'], $stage['file'] );
	tq_check( $stage['key'] . ': text box matches ProjectRules', $rule['text'], tq_filled( $stage['label'] ) && tq_filled( $stage['placeholder'] ) );
	if ( ! $rule['text'] ) {
		tq_check( $stage['key'] . ': no label or placeholder', array( '', '' ), array( $stage['label'], $stage['placeholder'] ) );
	}
	if ( ! tq_filled( $stage['description'] ) ) {
		$empty[] = $stage['key'] . '.description';
	}
}
tq_check( 'stage 4 submit label', 'Submit My Algorithm', $p['stages'][3]['submit'] );
tq_check( 'stage 6 label', 'How my program works', $p['stages'][5]['label'] );
tq_check( 'no empty field', array(), $empty );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
