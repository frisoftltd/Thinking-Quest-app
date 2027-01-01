<?php
/**
 * Plain PHP unit test for the 0.13.0 chapter examination: ExamRules (versions, answers, automatic
 * marks, teacher marks and comments, statuses), ExamContent (the learner view never carries the
 * correct option, the why, the criteria or the model answer), ProgressionRules and the 18-item
 * progress of StepRules. Uses the SYNTHETIC private file tests/Unit/private-fixture.php (made-up
 * questions; every teacher-only text carries the marker SYNTH-PRIVATE). No WordPress.
 *
 * Run: php tests/Unit/ExamRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! function_exists( '__' ) ) {
	function __( $text ) {
		return $text;
	}
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/StepRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ExamRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ExamContent.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ProgressionRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/PrivateContentValidator.php';
require dirname( __DIR__, 2 ) . '/src/Domain/MenuRules.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/ExamStrings.php';

use Tangnest\ThinkingQuest\Domain\ExamContent as C;
use Tangnest\ThinkingQuest\Domain\ExamRules as R;
use Tangnest\ThinkingQuest\Domain\MenuRules as M;
use Tangnest\ThinkingQuest\Domain\PrivateContentValidator;
use Tangnest\ThinkingQuest\Domain\ProgressionRules as P;
use Tangnest\ThinkingQuest\Domain\StepRules as S;
use Tangnest\ThinkingQuest\Frontend\ExamStrings;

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
	echo 'FAIL  ' . $name . ' expected ' . json_encode( $expected ) . ' got ' . json_encode( $actual ) . PHP_EOL;
}

$file = require __DIR__ . '/private-fixture.php';

echo '--- Synthetic file' . PHP_EOL;
$result = ( new PrivateContentValidator() )->validate( $file, 1 );
tq_check( 'the synthetic private file passes the validator', array(), $result['errors'] );
$slots = C::slots( $file );
tq_check( '10 slots of 3 versions', array( 10, 3 ), array( count( $slots ), count( $slots[0] ) ) );
tq_check( 'no exam in a file without slots', null, C::slots( array( 'exam' => array( 'slots' => array() ) ) ) );
tq_check( 'maxima 70 + 30, written slots 9 and 10', array( 'auto' => 70, 'written' => 30, 'written_slots' => array( 9, 10 ) ), C::maxima( $slots ) );

echo '--- Versions (the pilot rule)' . PHP_EOL;
tq_check( 'attempt 1: 0120120120', '0120120120', R::variants( 0 ) );
tq_check( 'attempt 2: 1201201201', '1201201201', R::variants( 1 ) );
tq_check( 'attempt 3: 2012012012', '2012012012', R::variants( 2 ) );
$seq = array( 2, 0, 1, 1, 2, 0, 0, 1, 2, 2 );
$i   = 0;
tq_check( 'attempt 4: random per slot', '2011200122', R::variants( 3, function () use ( $seq, &$i ) {
	return $seq[ $i++ ];
} ) );
tq_check( 'random stays 0..2', true, R::variants_ok( R::variants( 7 ) ) );
tq_check( 'variant of slot 3 in 0120120120', 2, R::variant_of( '0120120120', 3 ) );
tq_check( 'variants must be 10 digits 0..2', array( true, false, false ), array( R::variants_ok( '0000000000' ), R::variants_ok( '012012012' ), R::variants_ok( '0120120123' ) ) );

echo '--- Learner view (never a, why, criteria, model)' . PHP_EOL;
$view = C::learner_view( $slots, '0120120120' );
$json = json_encode( $view );
tq_check( 'ten questions in slot order', array( 1, 2, 3, 4, 5, 6, 7, 8, 9, 10 ), array_column( $view, 'slot' ) );
tq_check( 'no SYNTH-PRIVATE text', false, false !== strpos( $json, 'SYNTH-PRIVATE' ) );
$keys = array();
foreach ( $view as $q ) {
	$keys = array_merge( $keys, array_keys( $q ) );
}
$keys = array_values( array_unique( $keys ) );
sort( $keys );
tq_check( 'only slot, q, kind, pts, stem, options, blocks', array( 'blocks', 'kind', 'options', 'pts', 'q', 'slot', 'stem' ), $keys );
tq_check( 'slot 2 uses version 2', 'Made-up question 2 version 2', $view[1]['stem'] );
$tview = json_encode( C::teacher_view( $slots, '0120120120' ) );
tq_check( 'teacher view keeps why, criteria and model', array( true, true, true ), array( false !== strpos( $tview, 'SYNTH-PRIVATE why' ), false !== strpos( $tview, 'SYNTH-PRIVATE criterion 1' ), false !== strpos( $tview, 'SYNTH-PRIVATE model answer' ) ) );
tq_check( 'teacher view has the correct option', true, false !== strpos( $tview, '"a":' ) );
tq_check( 'learner view has no "a" key', false, false !== strpos( $json, '"a":' ) );
$odd = C::learner_question( array( 'q' => 1, 'kind' => 'mc', 'pts' => 5, 'stem' => 'x', 'options' => array( 'o' ), 'a' => 0, 'why' => 'w', 'extra' => 'SYNTH-PRIVATE extra' ), 1 );
tq_check( 'unknown keys are dropped too', false, false !== strpos( json_encode( $odd ), 'SYNTH-PRIVATE' ) );

echo '--- Answers and automatic marks' . PHP_EOL;
$mc  = C::question( $slots, '0120120120', 1 );
$wr  = C::question( $slots, '0120120120', 9 );
tq_check( 'choice answer: option number as a string', '2', R::clean_answer( $mc, 2 ) );
tq_check( 'choice answer from a string', '0', R::clean_answer( $mc, '0' ) );
tq_check( 'choice answer outside the options', null, R::clean_answer( $mc, 3 ) );
tq_check( 'choice answer not a number', null, R::clean_answer( $mc, 'b' ) );
tq_check( 'choice answer cleared', '', R::clean_answer( $mc, '' ) );
tq_check( 'written answer: tags removed, trimmed', 'Because it turns.', R::clean_answer( $wr, '  <b>Because</b> it turns. ' ) );
tq_check( 'written answer: 1500 characters ok', 1500, strlen( (string) R::clean_answer( $wr, str_repeat( 'a', 1500 ) ) ) );
tq_check( 'written answer: 1501 characters refused', null, R::clean_answer( $wr, str_repeat( 'a', 1501 ) ) );
tq_check( 'written answer must be text', null, R::clean_answer( $wr, 5 ) );
tq_check( 'right option earns the marks', 5, R::auto_points( $mc, (string) $mc['a'] ) );
tq_check( 'wrong option earns 0', 0, R::auto_points( $mc, (string) ( ( $mc['a'] + 1 ) % 3 ) ) );
tq_check( 'no answer earns 0', 0, R::auto_points( $mc, '' ) );
tq_check( 'written answers are never auto-marked', 0, R::auto_points( $wr, '1' ) );
tq_check( 'unanswered slots', array( 2, 10 ), R::unanswered( array( 1 => '0', 3 => '1', 4 => '1', 5 => '0', 6 => '0', 7 => '2', 8 => '1', 9 => 'text', 10 => '  ' ) ) );

echo '--- Teacher marks and comments' . PHP_EOL;
tq_check( 'three marks 0..5', '5,4,3', R::clean_marks( array( 5, 4, 3 ) ) );
tq_check( 'marks from strings', '0,0,5', R::clean_marks( array( '0', '0', '5' ) ) );
tq_check( 'mark 6 refused', null, R::clean_marks( array( 6, 0, 0 ) ) );
tq_check( 'mark -1 refused', null, R::clean_marks( array( -1, 0, 0 ) ) );
tq_check( 'two marks refused', null, R::clean_marks( array( 1, 2 ) ) );
tq_check( 'no marks = empty (draft)', '', R::clean_marks( array() ) );
tq_check( 'written points', 12, R::written_points( '5,4,3' ) );
tq_check( 'written points without marks', 0, R::written_points( null ) );
tq_check( 'comment 1000 characters ok', 1000, strlen( (string) R::clean_comment( str_repeat( 'x', 1000 ) ) ) );
tq_check( 'comment 1001 characters refused', null, R::clean_comment( str_repeat( 'x', 1001 ) ) );
tq_check( 'release needs marks and a comment on each written slot', array( 10 ), R::release_missing( array( 9 => array( 'marks' => '5,5,5', 'comment' => 'Well done' ), 10 => array( 'marks' => '5,5,5', 'comment' => '  ' ) ) ) );
tq_check( 'release refused without marks', array( 9 ), R::release_missing( array( 9 => array( 'marks' => null, 'comment' => 'ok' ) ) ) );
tq_check( 'pass at 70', array( true, false ), array( R::passed( 70 ), R::passed( 69 ) ) );

echo '--- Attempts' . PHP_EOL;
$a1 = array( 'id' => 1, 'number' => 1, 'status' => 'released', 'passed' => 0, 'total' => 55 );
$a2 = array( 'id' => 2, 'number' => 2, 'status' => 'draft', 'passed' => null, 'total' => null );
$a3 = array( 'id' => 3, 'number' => 2, 'status' => 'released', 'passed' => 1, 'total' => 82 );
tq_check( 'first attempt may start', true, R::may_start( array() ) );
tq_check( 'after a failed released attempt: may start again', true, R::may_start( array( $a1 ) ) );
tq_check( 'with an open attempt: no new one', false, R::may_start( array( $a1, $a2 ) ) );
tq_check( 'after a pass: no new attempt', false, R::may_start( array( $a1, $a3 ) ) );
tq_check( 'latest attempt', 2, R::latest( array( $a1, $a2 ) )['id'] );
tq_check( 'best released total', 82, R::best_total( array( $a1, $a3 ) ) );
tq_check( 'any released / any passed', array( true, false, true ), array( R::any_released( array( $a1 ) ), R::any_passed( array( $a1 ) ), R::any_passed( array( $a1, $a3 ) ) ) );
tq_check( 'list status: locked / ready / in progress / waiting / released', array( 'locked', 'ready', 'in_progress', 'waiting', 'released' ), array(
	R::list_status( false, null ),
	R::list_status( true, null ),
	R::list_status( true, $a2 ),
	R::list_status( true, array( 'status' => 'submitted' ) ),
	R::list_status( true, $a1 ),
) );
$rows = R::sort_list(
	array(
		array( 'user_id' => 1, 'name' => 'Ana', 'status' => 'released', 'since' => '' ),
		array( 'user_id' => 2, 'name' => 'Ben', 'status' => 'waiting', 'since' => '2027-01-02T10:00:00Z' ),
		array( 'user_id' => 3, 'name' => 'Cleo', 'status' => 'waiting', 'since' => '2027-01-01T10:00:00Z' ),
		array( 'user_id' => 4, 'name' => 'Abe', 'status' => 'locked', 'since' => '' ),
	)
);
tq_check( 'waiting first (oldest first), then by name', array( 3, 2, 4, 1 ), array_column( $rows, 'user_id' ) );

echo '--- Progress of 18 and eligibility' . PHP_EOL;
$all = array();
foreach ( S::ITEMS as $row ) {
	if ( $row['exists'] ) {
		$all[ $row['item'] ][ $row['step'] ] = S::S_VERIFIED;
	}
}
tq_check( 'no exam: 16 items', array( 16, 16 ), array( S::total(), S::verified( $all ) ) );
tq_check( 'with an exam: 18 items, 16 verified before release', array( 18, 16 ), array( S::total( true ), S::verified( $all + S::exam_states( false ), true ) ) );
tq_check( 'released attempt: 18 of 18', 18, S::verified( $all + S::exam_states( true ), true ) );
tq_check( 'exam states without an exam do not count', 16, S::verified( $all + S::exam_states( true ) ) );
tq_check( 'practical work done', true, P::practical_done( $all ) );
$less = $all;
$less['stage-3']['stage'] = S::S_READY;
$less['activity-1']['test'] = S::S_REVISE;
tq_check( 'outstanding counts', array( 'steps' => 1, 'steps_total' => 9, 'stages' => 1, 'stages_total' => 7 ), P::outstanding( $less ) );
tq_check( 'locked when a stage waits', false, P::practical_done( $less ) );
tq_check( 'eligible: 9 + 7 + a passed released attempt', true, P::eligible( $all, array( $a1, $a3 ) ) );
tq_check( 'not eligible without a pass', false, P::eligible( $all, array( $a1 ) ) );
tq_check( 'not eligible without the practical work', false, P::eligible( $less, array( $a3 ) ) );
// 0.14.1: Class overview ring. 11 = all verified, no exam; 12 = waiting for marks; 13 = released below 70;
// 14 = passed; 15 = passed but practical work open; 99 = passed but not in the roster.
$sub    = array( 'id' => 9, 'number' => 1, 'status' => 'submitted', 'passed' => null, 'total' => null );
$ring_s = array( 11 => $all, 12 => $all, 13 => $all, 14 => $all, 15 => $less, 99 => $all );
$ring_a = array( 12 => array( $sub ), 13 => array( $a1 ), 14 => array( $a1, $a3 ), 15 => array( $a3 ), 99 => array( $a3 ) );
tq_check( 'ring: only the passed learner with verified practical work counts', 1, P::eligible_count( array( 11, 12, 13, 14, 15 ), $ring_s, $ring_a ) );
tq_check( 'ring: learners outside the roster are not counted', 1, P::eligible_count( array( 11, 14 ), $ring_s, $ring_a ) );
tq_check( 'ring: retry draft after a pass keeps eligibility', 1, P::eligible_count( array( 14 ), $ring_s, array( 14 => array( $a3, $a2 ) ) ) );
tq_check( 'ring: nobody listed = 0', 0, P::eligible_count( array(), $ring_s, $ring_a ) );

echo '--- Menus and strings' . PHP_EOL;
$menu = M::menu( array(), array( 'exam' => 'https://example.test/lesson/#tq-exam' ), array( 'exam' => 'Examination' ) );
$keys = array_column( $menu['main'], 'key' );
tq_check( 'learner menu: Examination when on', true, in_array( 'exam', $keys, true ) );
$menu = M::menu( array(), array(), array() );
tq_check( 'learner menu: no Examination when off (as 0.12.0)', false, in_array( 'exam', array_column( $menu['main'], 'key' ), true ) );
$teacher = M::teacher( array(), array( 'exams' => '#tq-t-exams' ), array( 'exams' => 'Examinations' ) );
$found   = null;
foreach ( $teacher as $g ) {
	foreach ( $g['entries'] as $e ) {
		if ( 'exams' === $e['key'] ) {
			$found = $e;
		}
	}
}
tq_check( 'teacher menu: Examinations is a link when on', array( 'ours', '#tq-t-exams' ), array( $found['kind'], $found['url'] ) );
$teacher = M::teacher( array(), array(), array( 'exams' => 'Examinations' ) );
$found   = null;
foreach ( $teacher as $g ) {
	foreach ( $g['entries'] as $e ) {
		if ( 'exams' === $e['key'] ) {
			$found = $e;
		}
	}
}
tq_check( 'teacher menu: Examinations stays Soon when off', 'soon', $found['kind'] );
$ls = ExamStrings::learner( 1 );
tq_check( 'pilot texts', array( 'Chapter 1 · Level-Up Challenge', 'Begin Chapter 1 Challenge', 'Go to Level 2', 'Chapter 2 is being prepared' ), array( $ls['introTitle'], $ls['begin'], $ls['nextLevel'], $ls['nextLevelTitle'] ) );
$words = strtolower( json_encode( $ls ) );
tq_check( 'no ranking, leaderboard or "failed" words for learners', array( false, false, false ), array( false !== strpos( $words, 'rank' ), false !== strpos( $words, 'leaderboard' ), false !== strpos( $words, 'failed' ) && false === strpos( $words, 'could not' ) ) );
tq_check( 'teacher legend', '0 = missing · 1-4 = partial · 5 = fully demonstrated', ExamStrings::teacher( 1 )['legend'] );
// The page's fmt() fills %s and %1$s only: no %d may reach the browser.
$all_strings = json_encode( array( ExamStrings::learner( 1 ), ExamStrings::teacher( 1 ) ) );
tq_check( 'strings: placeholders are %s / %N$s (no %d for the browser)', 0, preg_match_all( '/%(\d+\$)?d/', $all_strings ) );
tq_check( 'strings: qPill, counter and split use %s', array( '%s/10 answers · 100 marks', '%1$s / %2$s characters' ), array( $ls['qPill'], $ls['counter'] ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
