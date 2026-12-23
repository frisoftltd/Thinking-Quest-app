<?php
/**
 * Plain PHP unit test for ShortcodeNormalizer. No WordPress needed.
 *
 * Run: php tests/Unit/ShortcodeNormalizerTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Frontend/ShortcodeNormalizer.php';

use Tangnest\ThinkingQuest\Frontend\ShortcodeNormalizer;

$n        = new ShortcodeNormalizer( 'tangnest_thinking_quest' );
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
	echo 'FAIL  ' . $name . PHP_EOL . '      expected: ' . var_export( $expected, true ) . PHP_EOL . '      actual:   ' . var_export( $actual, true ) . PHP_EOL;
}

$good  = '[tangnest_thinking_quest chapter="chapter-01"]';
$nbsp  = "\xC2\xA0";
$zwsp  = "\xE2\x80\x8B";
$ldq   = "\xE2\x80\x9C";
$rdq   = "\xE2\x80\x9D";
$lsq   = "\xE2\x80\x98";
$rsq   = "\xE2\x80\x99";

echo '--- Spaces after the tag' . PHP_EOL;
tq_check( 'already correct: unchanged', $good, $n->normalize( $good ) );
tq_check( 'raw U+00A0 after tag', $good, $n->normalize( "[tangnest_thinking_quest{$nbsp}chapter=\"chapter-01\"]" ) );
tq_check( '&nbsp; entity after tag', $good, $n->normalize( '[tangnest_thinking_quest&nbsp;chapter="chapter-01"]' ) );
tq_check( '&#160; entity after tag', $good, $n->normalize( '[tangnest_thinking_quest&#160;chapter="chapter-01"]' ) );
tq_check( 'zero-width space after tag', '[tangnest_thinking_quest  chapter="chapter-01"]', $n->normalize( "[tangnest_thinking_quest{$zwsp} chapter=\"chapter-01\"]" ) );

echo '--- Quotes' . PHP_EOL;
tq_check( 'curly double quotes', $good, $n->normalize( "[tangnest_thinking_quest chapter={$ldq}chapter-01{$rdq}]" ) );
tq_check( 'right curly quote on both sides', $good, $n->normalize( "[tangnest_thinking_quest chapter={$rdq}chapter-01{$rdq}]" ) );
tq_check( 'curly single quotes', "[tangnest_thinking_quest chapter='chapter-01']", $n->normalize( "[tangnest_thinking_quest chapter={$lsq}chapter-01{$rsq}]" ) );
tq_check( 'texturized entities', $good, $n->normalize( '[tangnest_thinking_quest chapter=&#8221;chapter-01&#8221;]' ) );
tq_check( 'NBSP and curly quotes together', $good, $n->normalize( "[tangnest_thinking_quest{$nbsp}chapter={$rdq}chapter-01{$rdq}]" ) );

echo '--- Only our tag is touched' . PHP_EOL;
$other = "<p>Text{$nbsp}with {$ldq}quotes{$rdq}.</p>[h5p id={$rdq}3{$rdq}]";
tq_check( 'other text and other shortcodes unchanged', $other . $good, $n->normalize( $other . "[tangnest_thinking_quest{$nbsp}chapter={$rdq}chapter-01{$rdq}]" ) );
tq_check( 'longer tag name not touched', "[tangnest_thinking_quest_extra{$nbsp}x={$rdq}y{$rdq}]", $n->normalize( "[tangnest_thinking_quest_extra{$nbsp}x={$rdq}y{$rdq}]" ) );
tq_check( 'hyphenated tag name not touched', "[tangnest_thinking_quest-x{$nbsp}a=1]", $n->normalize( "[tangnest_thinking_quest-x{$nbsp}a=1]" ) );
tq_check( 'two occurrences both repaired', $good . ' ' . $good, $n->normalize( "[tangnest_thinking_quest{$nbsp}chapter=\"chapter-01\"] [tangnest_thinking_quest&nbsp;chapter={$rdq}chapter-01{$rdq}]" ) );
tq_check( 'bare tag unchanged', '[tangnest_thinking_quest]', $n->normalize( '[tangnest_thinking_quest]' ) );
tq_check( 'no tag: same string', 'plain text', $n->normalize( 'plain text' ) );
tq_check( 'non-string passes through', null, $n->normalize( null ) );

echo '--- contains()' . PHP_EOL;
tq_check( 'contains: plain', true, $n->contains( 'x ' . $good ) );
tq_check( 'contains: with NBSP', true, $n->contains( "[tangnest_thinking_quest{$nbsp}chapter=\"chapter-01\"]" ) );
tq_check( 'contains: bare', true, $n->contains( '[tangnest_thinking_quest]' ) );
tq_check( 'contains: longer tag is not ours', false, $n->contains( '[tangnest_thinking_quest_extra]' ) );
tq_check( 'contains: rendered HTML only', false, $n->contains( '<div class="tq-chapter">Chapter</div>' ) );

echo '--- Attribute recovery and cleaning' . PHP_EOL;
tq_check( 'positional after &nbsp; recovered', array( 0 => '&nbsp;chapter="chapter-01"', 'chapter' => 'chapter-01' ), $n->recover_named( array( '&nbsp;chapter="chapter-01"' ), array( 'chapter', 'programme' ) ) );
tq_check( 'named attribute is kept', array( 'chapter' => 'chapter-02', 0 => 'chapter="x"' ), $n->recover_named( array( 'chapter' => 'chapter-02', 0 => 'chapter="x"' ), array( 'chapter' ) ) );
tq_check( 'two positional pairs', array( 0 => "&nbsp;chapter={$rdq}chapter-03{$rdq} programme='beginner-programme'", 'chapter' => 'chapter-03', 'programme' => 'beginner-programme' ), $n->recover_named( array( "&nbsp;chapter={$rdq}chapter-03{$rdq} programme='beginner-programme'" ), array( 'chapter', 'programme' ) ) );
tq_check( 'non-array attributes', array(), $n->recover_named( '', array( 'chapter' ) ) );
tq_check( 'clean: curly-quoted value', 'chapter-01', $n->clean_value( "{$rdq}chapter-01{$rdq}" ) );
tq_check( 'clean: NBSP around value', 'chapter-01', $n->clean_value( "{$nbsp}chapter-01{$nbsp}" ) );
tq_check( 'clean: straight quotes', 'chapter-01', $n->clean_value( '"chapter-01"' ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
