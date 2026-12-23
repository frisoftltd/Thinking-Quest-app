<?php
/**
 * Plain PHP unit test for content/chapter-01/v1.php: 3 activities, 6 questions, 9 ideas,
 * 3 tools, every field filled. No WordPress needed.
 *
 * Run: php tests/Unit/ContentFileTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';

use Tangnest\ThinkingQuest\Domain\ItemRules;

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

$file    = dirname( __DIR__, 2 ) . '/content/chapter-01/v1.php';
$source  = (string) file_get_contents( $file );
$content = require $file;

echo '--- File' . PHP_EOL;
tq_check( 'file returns an array', true, is_array( $content ) );
tq_check( 'file exits without ABSPATH', true, false !== strpos( $source, "if ( ! defined( 'ABSPATH' ) ) {\n\texit;" ) );
tq_check( 'file is valid UTF-8', 1, preg_match( '//u', $source ) );
tq_check( 'no UTF-8 byte order mark', false, 0 === strpos( $source, "\xEF\xBB\xBF" ) );
tq_check( 'schema_version 1', 1, $content['schema_version'] );
tq_check( 'chapter slug', 'chapter-01', $content['chapter'] );
tq_check( 'encodes as JSON', true, is_string( json_encode( $content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );

echo '--- Activities' . PHP_EOL;
$activities = $content['activities'];
tq_check( '3 activities', 3, count( $activities ) );
$keys      = array();
$questions = 0;
$ideas     = 0;
$empty     = array();
foreach ( $activities as $i => $a ) {
	$keys[] = $a['key'];
	tq_check( 'activity ' . ( $i + 1 ) . ' number', $i + 1, $a['number'] );
	foreach ( array( 'key', 'title', 'type', 'icon', 'vex_link', 'goal', 'mission' ) as $field ) {
		if ( ! tq_filled( isset( $a[ $field ] ) ? $a[ $field ] : null ) ) {
			$empty[] = $a['key'] . '.' . $field;
		}
	}
	tq_check( $a['key'] . ': official link is https', 0, strpos( $a['vex_link'], 'https://education.vex.com/' ) );
	tq_check( $a['key'] . ': has steps', true, count( $a['steps'] ) >= 4 );
	foreach ( $a['steps'] as $s => $step ) {
		if ( ! tq_filled( $step ) ) {
			$empty[] = $a['key'] . '.steps.' . $s;
		}
	}
	tq_check( $a['key'] . ': 3 ideas', 3, count( $a['ideas'] ) );
	foreach ( $a['ideas'] as $d => $idea ) {
		$ideas++;
		if ( ! tq_filled( $idea ) ) {
			$empty[] = $a['key'] . '.ideas.' . $d;
		}
	}
	tq_check( $a['key'] . ': 2 questions', 2, count( $a['questions'] ) );
	foreach ( $a['questions'] as $q => $question ) {
		$questions++;
		tq_check( $a['key'] . ': question key', ( $i + 1 ) . '.' . ( $q + 1 ), $question['key'] );
		foreach ( array( 'stage', 'text', 'hint' ) as $field ) {
			if ( ! tq_filled( isset( $question[ $field ] ) ? $question[ $field ] : null ) ) {
				$empty[] = $a['key'] . '.questions.' . $q . '.' . $field;
			}
		}
	}
}
tq_check( 'keys match the item keys', ItemRules::ITEM_KEYS, $keys );
tq_check( '6 questions in all', 6, $questions );
tq_check( '9 ideas in all', 9, $ideas );
tq_check( 'activity steps (activity 3)', array( 'Plan', 'Write Algorithm', 'Code', 'Test', 'Explain' ), $activities[2]['steps'] );

echo '--- Tool Vault' . PHP_EOL;
$vault = $content['tool_vault'];
foreach ( array( 'title', 'intro' ) as $field ) {
	if ( ! tq_filled( $vault[ $field ] ) ) {
		$empty[] = 'tool_vault.' . $field;
	}
}
tq_check( 'vault link', 'https://vr.vex.com/', $vault['link']['url'] );
tq_check( 'vault link label', 'Open official VEXcode VR', $vault['link']['label'] );
tq_check( '3 tools', 3, count( $vault['tools'] ) );
tq_check( 'tool names', array( 'When Started', 'Drive For', 'Turn For' ), array_column( $vault['tools'], 'name' ) );
foreach ( $vault['tools'] as $n => $tool ) {
	foreach ( array( 'name', 'icon', 'what', 'try_it', 'why' ) as $field ) {
		if ( ! tq_filled( isset( $tool[ $field ] ) ? $tool[ $field ] : null ) ) {
			$empty[] = 'tool_vault.tools.' . $n . '.' . $field;
		}
	}
}

echo '--- Every field filled' . PHP_EOL;
tq_check( 'no empty field', array(), $empty );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
