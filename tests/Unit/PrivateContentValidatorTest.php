<?php
/**
 * Plain PHP unit test for PrivateContentValidator and LearnerProjection (0.7.0). Uses the
 * made-up file in private-fixture.php only. Every teacher-only text there carries the marker
 * SYNTH-PRIVATE; the test proves no error message and no learner copy contains it.
 *
 * Run: php tests/Unit/PrivateContentValidatorTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/**
 * @param string $text Text.
 * @return string
 */
function __( $text ) {
	return $text;
}

require dirname( __DIR__, 2 ) . '/src/Domain/PrivateContentValidator.php';
require dirname( __DIR__, 2 ) . '/src/Domain/LearnerProjection.php';

use Tangnest\ThinkingQuest\Domain\LearnerProjection;
use Tangnest\ThinkingQuest\Domain\PrivateContentValidator;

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

$base      = require __DIR__ . '/private-fixture.php';
$validator = new PrivateContentValidator();
$leaks     = 0;

/**
 * Validates a changed copy; checks it is refused, that one error names the expected place, and
 * that no error repeats a value from the file.
 *
 * @param string   $name   Check name.
 * @param callable $change Changes the copy.
 * @param string   $where  Expected start of one error ("activities[2].id").
 */
function tq_refuse( $name, $change, $where ) {
	global $base, $validator, $leaks;
	$copy = $base;
	$change( $copy );
	$r     = $validator->validate( $copy, 1 );
	$found = false;
	foreach ( $r['errors'] as $error ) {
		if ( 0 === strpos( $error, $where ) ) {
			$found = true;
		}
		if ( preg_match( '/SYNTH|Made-up|LEAK/i', $error ) ) {
			++$leaks;
		}
	}
	tq_check( 'refused: ' . $name . ' (' . $where . ')', array( false, true, array() ), array( $r['ok'], $found, $r['summary'] ) );
	if ( ! $found ) {
		echo '      errors: ' . implode( ' | ', $r['errors'] ) . PHP_EOL;
	}
}

echo '--- Decode' . PHP_EOL;
$json = json_encode( $base );
$d    = PrivateContentValidator::decode( $json );
tq_check( 'valid JSON decodes', array( true, array() ), array( is_array( $d['data'] ), $d['errors'] ) );
tq_check( 'a UTF-8 byte order mark is allowed', true, is_array( PrivateContentValidator::decode( "\xEF\xBB\xBF" . $json )['data'] ) );
tq_check( 'empty file refused', null, PrivateContentValidator::decode( '' )['data'] );
tq_check( 'file over 256 KB refused', array( null, 1 ), array( PrivateContentValidator::decode( str_repeat( ' ', 262145 ) )['data'], count( PrivateContentValidator::decode( str_repeat( ' ', 262145 ) )['errors'] ) ) );
tq_check( 'exactly 256 KB is not refused for size', false, (bool) preg_match( '/256 KB/', implode( '', PrivateContentValidator::decode( str_pad( $json, 262144, ' ' ) )['errors'] ) ) );
tq_check( 'invalid UTF-8 refused', null, PrivateContentValidator::decode( "{\"name\":\"\xC3\x28\"}" )['data'] );
$bad = PrivateContentValidator::decode( '{"name": "LEAK-VALUE", ' );
tq_check( 'broken JSON refused without repeating the file', array( null, false ), array( $bad['data'], (bool) preg_match( '/LEAK/', implode( '', $bad['errors'] ) ) ) );
tq_check( 'a JSON list is refused (one object needed)', null, PrivateContentValidator::decode( '[1,2]' )['data'] );
tq_check( 'a JSON string is refused', null, PrivateContentValidator::decode( '"LEAK"' )['data'] );
tq_check( 'nesting deeper than 32 refused', null, PrivateContentValidator::decode( str_repeat( '{"a":', 40 ) . '1' . str_repeat( '}', 40 ) )['data'] );

echo '--- Valid made-up file' . PHP_EOL;
$r = $validator->validate( $d['data'], 1 );
tq_check( 'made-up file is valid', array( true, array() ), array( $r['ok'], $r['errors'] ) );
tq_check(
	'summary counts',
	array( 'stages' => 7, 'goal_groups' => 2, 'knowledge_groups' => 3, 'castles' => 2, 'choices' => 7, 'activities' => 3, 'badges' => 3, 'exam_slots' => 10, 'exam_variants' => 30, 'exam_marks' => 100, 'written' => 2, 'threshold' => 70 ),
	$r['summary']
);
tq_check( 'summary holds numbers only', true, array_reduce( $r['summary'], function ( $c, $v ) { return $c && is_int( $v ); }, true ) );
$min = $base;
unset( $min['visibility'], $min['sources'], $min['exam']['rotation'], $min['project']['proofList'], $min['project']['observations'], $min['project']['links'], $min['project']['gaps'], $min['project']['followUpRules'] );
tq_check( 'optional parts may be left out', true, $validator->validate( $min, 1 )['ok'] );

echo '--- Refusals (location and rule only)' . PHP_EOL;
tq_refuse( 'wrong chapter number', function ( &$c ) { $c['chapter'] = 2; }, 'chapter' );
tq_refuse( 'chapter as text', function ( &$c ) { $c['chapter'] = '1'; }, 'chapter' );
tq_refuse( 'format 2', function ( &$c ) { $c['version'] = '2.0'; }, 'version' );
tq_refuse( 'version not a number', function ( &$c ) { $c['version'] = 'LEAK'; }, 'version' );
tq_refuse( 'version with a newline', function ( &$c ) { $c['version'] = "1.0\n"; }, 'version' );
tq_refuse( 'unknown top field', function ( &$c ) { $c['LEAK-answers'] = 'x'; }, '$: has a field that is not allowed' );
tq_refuse( 'missing exam', function ( &$c ) { unset( $c['exam'] ); }, '$: is missing the field "exam"' );
tq_refuse( 'two activities', function ( &$c ) { array_pop( $c['activities'] ); }, 'activities' );
tq_refuse( 'activity ids out of order', function ( &$c ) { $c['activities'][1]['id'] = 'a3'; }, 'activities[2].id' );
tq_refuse( 'activity with 2 steps', function ( &$c ) { array_pop( $c['activities'][0]['steps'] ); }, 'activities[1].steps' );
tq_refuse( 'unknown activity field', function ( &$c ) { $c['activities'][0]['answer'] = 'LEAK'; }, 'activities[1]: has a field that is not allowed' );
tq_refuse( 'review pair of 3', function ( &$c ) { $c['activities'][0]['review'][0][] = 'LEAK'; }, 'activities[1].review[1]' );
tq_refuse( 'resetBetweenBlocks not a boolean', function ( &$c ) { $c['activities'][0]['resetBetweenBlocks'] = 'yes'; }, 'activities[1].resetBetweenBlocks' );
tq_refuse( 'HTML in a title', function ( &$c ) { $c['activities'][0]['title'] = '<script>LEAK</script>'; }, 'activities[1].title: must not contain HTML' );
tq_refuse( 'HTML entity in a goal', function ( &$c ) { $c['activities'][0]['goal'] = 'LEAK &#60;b&#62;'; }, 'activities[1].goal: must not contain HTML' );
tq_refuse( 'control character', function ( &$c ) { $c['activities'][0]['goal'] = "LEAK\x07"; }, 'activities[1].goal: must not contain control characters' );
tq_refuse( 'empty text', function ( &$c ) { $c['activities'][0]['goal'] = '   '; }, 'activities[1].goal: must be text that is not empty' );
tq_refuse( 'text too long', function ( &$c ) { $c['activities'][0]['title'] = str_repeat( 'L', 121 ); }, 'activities[1].title: is longer than 120' );
tq_refuse( 'model answer over 1000 characters', function ( &$c ) { $c['exam']['slots'][8]['variants'][0]['model'] = str_repeat( 'L', 1001 ); }, 'exam.slots[9].variants[1].model: is longer than 1000' );
tq_refuse( 'six stages', function ( &$c ) { array_pop( $c['project']['stages'] ); }, 'project.stages' );
tq_refuse( 'stage id out of order', function ( &$c ) { $c['project']['stages'][2]['id'] = 'p9'; }, 'project.stages[3].id' );
tq_refuse( 'group id upper case', function ( &$c ) { $c['project']['goal'][0]['id'] = 'Action'; }, 'project.goal[1].id' );
tq_refuse( 'group id used twice', function ( &$c ) { $c['project']['goal'][1]['id'] = 'action'; }, 'project.goal[2].id' );
tq_refuse( 'choice id out of order', function ( &$c ) { $c['project']['goal'][0]['choices'][1]['id'] = 'action.5'; }, 'project.goal[1].choices[2].id' );
tq_refuse( 'probe on a knowledge choice', function ( &$c ) { $c['project']['knowledge'][0]['choices'][0]['probe'] = 'LEAK'; }, 'project.knowledge[1].choices[1]: has a field that is not allowed' );
tq_refuse( 'castles 6', function ( &$c ) { $c['project']['goal'][0]['choices'][0]['castles'] = 6; }, 'project.goal[1].choices[1].castles' );
tq_refuse( 'colour with a hash', function ( &$c ) { $c['project']['goal'][0]['color'] = '#ff0000'; }, 'project.goal[1].color' );
tq_refuse( 'cell does not divide the side', function ( &$c ) { $c['project']['grid']['cellMm'] = 300; }, 'project.grid.cellMm' );
tq_refuse( 'start outside the drawing', function ( &$c ) { $c['project']['grid']['start'] = array( 2500, 10 ); }, 'project.grid.start' );
tq_refuse( 'castle named by two letters', function ( &$c ) { $c['project']['grid']['castleDrawingCoordinates']['AB'] = array( 'x', 1, 1, 1 ); }, 'project.grid.castleDrawingCoordinates[3]' );
tq_refuse( 'castle outside the drawing', function ( &$c ) { $c['project']['grid']['castleDrawingCoordinates']['A'][1] = 5000; }, 'project.grid.castleDrawingCoordinates[1]: must lie inside' );
tq_refuse( 'link to an unknown choice', function ( &$c ) { $c['project']['links']['know.1'] = array( 'use.9' ); }, 'project.links[1][1]' );
tq_refuse( 'link inside the same group', function ( &$c ) { $c['project']['links']['know.1'] = array( 'know.1' ); }, 'project.links[1][1]' );
tq_refuse( 'gap from an unknown choice', function ( &$c ) { $c['project']['gaps'] = array( 'LEAK.1' => array( 'gap.1' ) ); }, 'project.gaps[1]' );
tq_refuse( 'rule priority 0', function ( &$c ) { $c['project']['followUpRules'][0]['priority'] = 0; }, 'project.followUpRules[1].priority' );
tq_refuse( 'badge primary not a stage', function ( &$c ) { $c['badges'][0]['primary'] = 'p8'; }, 'badges[1].primary' );
tq_refuse( 'eleven badges', function ( &$c ) { $c['badges'] = array_fill( 0, 11, $c['badges'][0] ); }, 'badges' );
tq_refuse( 'threshold 60', function ( &$c ) { $c['exam']['threshold'] = 60; }, 'exam.threshold' );
tq_refuse( 'nine slots', function ( &$c ) { array_pop( $c['exam']['slots'] ); }, 'exam.slots' );
tq_refuse( 'slot id out of order', function ( &$c ) { $c['exam']['slots'][3]['id'] = 'q7'; }, 'exam.slots[4].id' );
tq_refuse( 'two versions in a slot', function ( &$c ) { array_pop( $c['exam']['slots'][0]['variants'] ); }, 'exam.slots[1].variants' );
tq_refuse( 'unknown kind', function ( &$c ) { $c['exam']['slots'][0]['variants'][0]['kind'] = 'essay'; }, 'exam.slots[1].variants[1].kind' );
tq_refuse( 'q differs from the slot', function ( &$c ) { $c['exam']['slots'][0]['variants'][2]['q'] = 2; }, 'exam.slots[1].variants[3].q' );
tq_refuse( 'answer number outside the options', function ( &$c ) { $c['exam']['slots'][0]['variants'][0]['a'] = 3; }, 'exam.slots[1].variants[1].a: the correct option number' );
tq_refuse( 'negative answer number', function ( &$c ) { $c['exam']['slots'][0]['variants'][0]['a'] = -1; }, 'exam.slots[1].variants[1].a' );
tq_refuse( 'one option', function ( &$c ) { $c['exam']['slots'][0]['variants'][0]['options'] = array( 'LEAK' ); }, 'exam.slots[1].variants[1].options' );
tq_refuse( 'missing why', function ( &$c ) { unset( $c['exam']['slots'][0]['variants'][0]['why'] ); }, 'exam.slots[1].variants[1]: is missing the field "why"' );
tq_refuse( 'written answer worth 10', function ( &$c ) { foreach ( $c['exam']['slots'][8]['variants'] as $i => $v ) { $c['exam']['slots'][8]['variants'][ $i ]['pts'] = 10; } }, 'exam.slots[9].variants[1].pts: a written answer is worth 15' );
tq_refuse( 'two criteria', function ( &$c ) { array_pop( $c['exam']['slots'][8]['variants'][0]['criteria'] ); }, 'exam.slots[9].variants[1].criteria' );
tq_refuse( 'versions with different marks', function ( &$c ) { $c['exam']['slots'][0]['variants'][1]['pts'] = 6; }, 'exam.slots[1].variants[2]: must have the same kind and marks' );
tq_refuse( 'marks add up to 105', function ( &$c ) { foreach ( $c['exam']['slots'][0]['variants'] as $i => $v ) { $c['exam']['slots'][0]['variants'][ $i ]['pts'] = 10; } }, 'exam.slots: the marks of the 10 slots must add up to 100' );
tq_refuse( 'a list where an object belongs', function ( &$c ) { $c['project'] = array( 1, 2 ); }, 'project: must be an object' );
tq_check( 'not an array at all', false, $validator->validate( 'LEAK', 1 )['ok'] );
$many = $base;
foreach ( $many['activities'] as $i => $a ) {
	$many['activities'][ $i ]['title'] = '<b>';
	$many['activities'][ $i ]['goal']  = '<b>';
	$many['activities'][ $i ]['steps'] = array( '<b>', '<b>', '<b>' );
}
foreach ( $many['project']['stages'] as $i => $st ) {
	$many['project']['stages'][ $i ]['title'] = '<b>';
}
tq_check( 'at most 20 errors are listed', 20, count( $validator->validate( $many, 1 )['errors'] ) );
tq_check( 'no error repeats a value from the file (SYNTH, Made-up or LEAK)', 0, $leaks );

echo '--- Learner copy (LearnerProjection)' . PHP_EOL;
$copy = LearnerProjection::project( $base );
$flat = json_encode( $copy );
tq_check( 'no teacher-only text (SYNTH-PRIVATE) in the learner copy', false, false !== strpos( $flat, 'SYNTH' ) );
tq_check( 'no exam in the learner copy', false, array_key_exists( 'exam', $copy ) );
foreach ( array( 'review', 'followUps', 'probe', 'criteria', 'model', 'why', 'observations', 'links', 'gaps', 'followUpRules', 'guidance', 'checks' ) as $name ) {
	tq_check( 'no "' . $name . '" key anywhere in the learner copy', false, (bool) preg_match( '/"' . $name . '"/', $flat ) );
}
tq_check( 'activities keep their learner text', array( 'a1', 'Made-up activity 1', 3 ), array( $copy['activities'][0]['id'], $copy['activities'][0]['title'], count( $copy['activities'][0]['steps'] ) ) );
tq_check( 'stages keep id, title and skill', array( 'id' => 'p2', 'title' => 'Made-up stage 2', 'skill' => 'Made-up skill' ), $copy['project']['stages'][1] );
tq_check( 'goal choice keeps id, text and castles (no probe)', array( 'id' => 'action.1', 'text' => 'Made-up choice 1', 'castles' => 2 ), $copy['project']['goal'][0]['choices'][0] );
tq_check( 'badges keep the label only', array( array( 'label' => 'Made-up badge 1' ), array( 'label' => 'Made-up badge 2' ), array( 'label' => 'Made-up badge 3' ) ), $copy['badges'] );
tq_check( 'grid copied', 2, count( $copy['project']['grid']['castleDrawingCoordinates'] ) );
$odd = $base;
$odd['activities'][0]['LEAK'] = 'SYNTH-PRIVATE unknown';
$odd['project']['goal'][0]['choices'][0]['answer'] = 'SYNTH-PRIVATE unknown';
tq_check( 'unknown fields are never copied', false, false !== strpos( json_encode( LearnerProjection::project( $odd ) ), 'SYNTH' ) );
// Teacher-only by default: project stage guidance and activity follow-up questions (0.7.0 decision).
$tq = $base;
foreach ( $tq['project']['stages'] as $i => $stage ) {
	$tq['project']['stages'][ $i ]['guidance'] = array( 'SYNTH-GUIDANCE stage ' . $i, 'SYNTH-GUIDANCE more ' . $i );
}
foreach ( $tq['activities'] as $i => $activity ) {
	$tq['activities'][ $i ]['followUps'] = array( array( 'SYNTH-FOLLOWUP question ' . $i, 'SYNTH-FOLLOWUP reason ' . $i ), array( 'SYNTH-FOLLOWUP second ' . $i, 'SYNTH-FOLLOWUP why ' . $i ) );
}
$tq_copy = LearnerProjection::project( $tq );
$tq_flat = json_encode( $tq_copy );
tq_check( 'project stage guidance is teacher-only: never in the learner copy', false, false !== strpos( $tq_flat, 'SYNTH-GUIDANCE' ) );
tq_check( 'activity follow-up questions are teacher-only: never in the learner copy', false, false !== strpos( $tq_flat, 'SYNTH-FOLLOWUP' ) );
$tq_stage_keys = array();
foreach ( $tq_copy['project']['stages'] as $stage ) {
	$tq_stage_keys = array_merge( $tq_stage_keys, array_keys( $stage ) );
}
tq_check( 'learner stages carry only id, title and skill', array( 'id', 'skill', 'title' ), array_values( array_unique( ( function ( $k ) { sort( $k ); return $k; } )( $tq_stage_keys ) ) ) );
$tq_act_keys = array();
foreach ( $tq_copy['activities'] as $activity ) {
	$tq_act_keys = array_merge( $tq_act_keys, array_keys( $activity ) );
}
tq_check( 'learner activities carry no followUps key', false, in_array( 'followUps', $tq_act_keys, true ) );
tq_check( 'broken input gives empty lists, no warning', array( array(), array() ), array( LearnerProjection::project( array( 'activities' => 'x', 'project' => 5 ) )['activities'], LearnerProjection::project( array() )['project']['stages'] ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
