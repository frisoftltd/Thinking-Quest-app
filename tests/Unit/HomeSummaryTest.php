<?php
/**
 * Plain PHP unit test for HomeSummary (My chapter rules, 0.7.1): row pills, the project pill,
 * "X of Y verified", the hero button and the teacher feedback list. Made-up items and comments
 * only. No WordPress needed.
 *
 * Run: php tests/Unit/HomeSummaryTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ProjectRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/HomeSummary.php';

use Tangnest\ThinkingQuest\Domain\HomeSummary as H;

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
 * A made-up item row.
 *
 * @param string     $status Status.
 * @param mixed|null $draft  Draft.
 * @param array      $more   Extra fields.
 * @return array
 */
function tq_item( $status, $draft = null, $more = array() ) {
	return array_merge( array( 'status' => $status, 'draft' => $draft, 'file_id' => 0 ), $more );
}

$acts = array( 'activity-1', 'activity-2', 'activity-3' );

echo '--- Saved work' . PHP_EOL;
tq_check( 'no item', false, H::has_saved( null ) );
tq_check( 'empty draft row', false, H::has_saved( tq_item( 'draft' ) ) );
tq_check( 'draft stored', true, H::has_saved( tq_item( 'draft', '{"a":1}' ) ) );
tq_check( 'empty string draft', false, H::has_saved( tq_item( 'draft', '' ) ) );
tq_check( 'file only', true, H::has_saved( tq_item( 'draft', null, array( 'file_id' => 4 ) ) ) );
tq_check( 'browser item with saved_at', true, H::has_saved( array( 'status' => 'draft', 'saved_at' => '2026-12-20T10:00:00Z' ) ) );
tq_check( 'browser item never saved', false, H::has_saved( array( 'status' => 'draft', 'saved_at' => null ) ) );

echo '--- Activity pills' . PHP_EOL;
tq_check( 'never opened, open', H::START, H::activity_status( null, 0, false ) );
tq_check( 'never opened, waits', H::LOCKED, H::activity_status( null, 1, false ) );
tq_check( 'started', H::CONTINUE, H::activity_status( tq_item( 'draft', '{"x":1}' ), 0, false ) );
tq_check( 'submitted', H::SUBMITTED, H::activity_status( tq_item( 'submitted', '{}' ), 0, false ) );
tq_check( 'sent back', H::REVISE, H::activity_status( tq_item( 'revision', '{}' ), 0, false ) );
tq_check( 'verified', H::VERIFIED, H::activity_status( tq_item( 'verified', '{}' ), 0, false ) );
tq_check( 'verified even if a lock is passed', H::VERIFIED, H::activity_status( tq_item( 'verified', '{}' ), 2, false ) );
tq_check( 'empty draft, waits', H::LOCKED, H::activity_status( tq_item( 'draft' ), 2, false ) );
tq_check( 'preview: start', H::START, H::activity_status( tq_item( 'verified', '{}' ), 0, true ) );
tq_check( 'preview: never locked', H::START, H::activity_status( null, 1, true ) );
tq_check( 'unknown status = draft rules', H::START, H::activity_status( array( 'status' => 'odd' ), 0, false ) );

echo '--- Project pill' . PHP_EOL;
$stages = array();
foreach ( array( 1, 2, 3, 4, 5, 6, 7 ) as $n ) {
	$stages[ 'stage-' . $n ] = tq_item( 'draft' );
}
tq_check( 'not available', H::SOON, H::project_status( $stages, false, false ) );
tq_check( 'not available in preview', H::SOON, H::project_status( array(), false, true ) );
tq_check( 'preview', H::START, H::project_status( $stages, true, true ) );
tq_check( 'nothing yet', H::START, H::project_status( $stages, true, false ) );
tq_check( 'no stage items', H::START, H::project_status( array(), true, false ) );
$s       = $stages;
$s['stage-2'] = tq_item( 'draft', '{"text":"made up"}' );
tq_check( 'one stage started', H::CONTINUE, H::project_status( $s, true, false ) );
$s['stage-1'] = tq_item( 'submitted', '{}' );
tq_check( 'one sent, one started', H::CONTINUE, H::project_status( $s, true, false ) );
$s['stage-5'] = tq_item( 'revision', '{}' );
tq_check( 'any sent back = revise', H::REVISE, H::project_status( $s, true, false ) );
$all = array();
foreach ( array_keys( $stages ) as $k ) {
	$all[ $k ] = tq_item( 'submitted', '{}' );
}
tq_check( 'all sent', H::SUBMITTED, H::project_status( $all, true, false ) );
$all['stage-7'] = tq_item( 'verified', '{}' );
tq_check( 'all sent, some verified', H::SUBMITTED, H::project_status( $all, true, false ) );
foreach ( array_keys( $stages ) as $k ) {
	$all[ $k ] = tq_item( 'verified', '{}' );
}
tq_check( 'all verified', H::VERIFIED, H::project_status( $all, true, false ) );
tq_check( 'never locked even with no activities', true, H::LOCKED !== H::project_status( array(), true, false ) );

echo '--- Project waits for the activities' . PHP_EOL;
$items = array(
	'activity-1' => tq_item( 'verified', '{}' ),
	'activity-2' => tq_item( 'verified', '{}' ),
	'activity-3' => tq_item( 'submitted', '{}' ),
);
tq_check( 'two of three verified: waits', true, H::project_waits( $items, true, false ) );
$items['activity-3'] = tq_item( 'verified', '{}' );
tq_check( 'all three verified: open', false, H::project_waits( $items, true, false ) );
tq_check( 'not available: no note', false, H::project_waits( array(), false, false ) );
tq_check( 'preview: no note', false, H::project_waits( array(), true, true ) );

echo '--- Count' . PHP_EOL;
$c = H::counts( array(), $acts, true );
tq_check( 'new learner: 0 verified', 0, $c['verified'] );
tq_check( 'total 3 + 7', 10, $c['total'] );
tq_check( 'small text: 3 activities', 3, $c['activities'] );
tq_check( 'small text: 7 stages', 7, $c['stages'] );
$c = H::counts( array(), $acts, false );
tq_check( 'no project: total 3', 3, $c['total'] );
tq_check( 'no project: 3 activities', 3, $c['activities'] );
tq_check( 'no project: 0 stages', 0, $c['stages'] );
$mixed = array(
	'activity-1' => tq_item( 'verified' ),
	'activity-2' => tq_item( 'revision' ),
	'stage-1'    => tq_item( 'verified' ),
	'stage-2'    => tq_item( 'submitted' ),
	'other'      => tq_item( 'verified' ),
);
tq_check( 'only verified activities and stages count', 2, H::counts( $mixed, $acts, true )['verified'] );
tq_check( 'stages ignored without the project', 1, H::counts( $mixed, $acts, false )['verified'] );
tq_check( 'activity keys come from the content', 4, H::counts( array(), array( 'a', 'b', 'c', 'd' ), false )['total'] );

echo '--- Hero button' . PHP_EOL;
tq_check( 'saved place', 'continue', H::hero( '#tq-activity-2', false ) );
tq_check( 'no saved place', 'vault', H::hero( '', false ) );
tq_check( 'preview never continues', 'vault', H::hero( '#tq-activity-2', true ) );

echo '--- Teacher feedback' . PHP_EOL;
$titles = array(
	'activity-1' => 'First made-up activity',
	'activity-2' => 'Second made-up activity',
	'activity-3' => 'Third made-up activity',
	'stage-1'    => 'Made-up stage',
);
$reviews = array(
	'activity-1' => array(
		array( 'decision' => 'revision', 'comment' => 'Older made-up note.', 'created_at' => '2026-12-20 09:00:00' ),
		array( 'decision' => 'verified', 'comment' => 'Newer made-up note.', 'created_at' => '2026-12-22 09:00:00' ),
	),
	'activity-2' => array(
		array( 'decision' => 'verified', 'comment' => '', 'created_at' => '2026-12-23 09:00:00' ),
	),
	'activity-3' => array(
		array( 'decision' => 'revision', 'comment' => 'Third made-up note.', 'created_at' => '2026-12-21 09:00:00' ),
	),
	'stage-1'    => array(
		array( 'decision' => 'revision', 'comment' => 'Stage made-up note.', 'created_at' => '2026-12-24 09:00:00' ),
	),
	'unknown'    => array(
		array( 'decision' => 'revision', 'comment' => 'Not a chapter item.', 'created_at' => '2026-12-25 09:00:00' ),
	),
);
$fb = H::feedback( $reviews, $titles, false );
tq_check( 'at most 3 rows', 3, count( $fb ) );
tq_check( 'newest first', 'stage-1', $fb[0]['key'] );
tq_check( 'then activity 1', 'activity-1', $fb[1]['key'] );
tq_check( 'newest comment of an item', 'Newer made-up note.', $fb[1]['text'] );
tq_check( 'title from the content', 'First made-up activity', $fb[1]['title'] );
tq_check( 'then activity 3', 'activity-3', $fb[2]['key'] );
tq_check( 'empty comment skipped', false, in_array( 'activity-2', array_column( $fb, 'key' ), true ) );
tq_check( 'items outside the titles skipped', false, in_array( 'unknown', array_column( $fb, 'key' ), true ) );
tq_check( 'preview shows none', array(), H::feedback( $reviews, $titles, true ) );
tq_check( 'no reviews', array(), H::feedback( array(), $titles, false ) );
tq_check( 'bad input', array(), H::feedback( 'x', $titles, false ) );
$same = array(
	'activity-2' => array( array( 'comment' => 'B note.', 'created_at' => '2026-12-22 09:00:00' ) ),
	'activity-1' => array( array( 'comment' => 'A note.', 'created_at' => '2026-12-22 09:00:00' ) ),
);
tq_check( 'same time: key order', 'activity-1', H::feedback( $same, $titles, false )[0]['key'] );

echo '--- Snippet' . PHP_EOL;
tq_check( 'short kept', 'A short made-up note.', H::snippet( '  A short   made-up note. ' ) );
$long = str_repeat( 'Made-up words for a long note ', 12 );
$cut  = H::snippet( $long );
tq_check( 'long cut with ellipsis', true, '…' === mb_substr( $cut, -1, 1, 'UTF-8' ) );
tq_check( 'long cut length', true, mb_strlen( $cut, 'UTF-8' ) <= H::SNIPPET + 1 );
tq_check( 'cut at a word end', true, ' ' !== mb_substr( $cut, -2, 1, 'UTF-8' ) && false === strpos( $cut, 'wor…' ) );
$unbroken = str_repeat( 'é', 300 );
$cut      = H::snippet( $unbroken );
tq_check( 'no spaces: hard cut, valid UTF-8', true, 1 === preg_match( '//u', $cut ) && H::SNIPPET + 1 === mb_strlen( $cut, 'UTF-8' ) );
tq_check( 'new lines folded', 'one two', H::snippet( "one\n\ntwo" ) );
$fb = H::feedback( array( 'activity-1' => array( array( 'comment' => $long, 'created_at' => '2026-12-22 09:00:00' ) ) ), $titles, false );
tq_check( 'feedback rows use the snippet', H::snippet( $long ), $fb[0]['text'] );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures ? 1 : 0 );
