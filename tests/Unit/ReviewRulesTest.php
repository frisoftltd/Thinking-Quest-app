<?php
/**
 * Plain PHP unit test for ReviewRules (0.5.0 teacher review): decisions, comments, the item
 * view's rows, filters, search, order and paging. No WordPress needed. Synthetic names only.
 *
 * Run: php tests/Unit/ReviewRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/ReviewRules.php';

use Tangnest\ThinkingQuest\Domain\ReviewRules as R;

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

echo '--- Decisions and statuses' . PHP_EOL;
tq_check( 'three decisions', array( 'verify', 'revise', 'reopen' ), R::decisions() );
tq_check( 'five filters', array( 'waiting', 'revision', 'verified', 'all', 'not_started' ), R::filters() );
// status => array( verify, revise, reopen ).
$matrix = array(
	'draft'     => array( false, false, false ),
	'submitted' => array( true, true, false ),
	'revision'  => array( false, false, false ),
	'verified'  => array( false, false, true ),
	''          => array( false, false, false ),
	'unknown'   => array( false, false, false ),
);
foreach ( $matrix as $status => $expected ) {
	$label = '' === $status ? '(empty)' : $status;
	tq_check( $label . ': verify', $expected[0], R::allows( $status, 'verify' ) );
	tq_check( $label . ': revise', $expected[1], R::allows( $status, 'revise' ) );
	tq_check( $label . ': reopen', $expected[2], R::allows( $status, 'reopen' ) );
}
tq_check( 'unknown decision never allowed', false, R::allows( 'submitted', 'approve' ) );
tq_check( 'verify sets verified', 'verified', R::to_status( 'verify' ) );
tq_check( 'revise sets revision', 'revision', R::to_status( 'revise' ) );
tq_check( 'reopen sets revision', 'revision', R::to_status( 'reopen' ) );
tq_check( 'unknown decision sets nothing', '', R::to_status( 'nope' ) );
tq_check( 'verify is stored as verified', 'verified', R::stored( 'verify' ) );
tq_check( 'revise is stored as revision', 'revision', R::stored( 'revise' ) );
tq_check( 'reopen is stored as reopen', 'reopen', R::stored( 'reopen' ) );
tq_check( 'verify needs no comment', false, R::comment_required( 'verify' ) );
tq_check( 'revise needs a comment', true, R::comment_required( 'revise' ) );
tq_check( 'reopen needs a comment', true, R::comment_required( 'reopen' ) );

echo '--- validate()' . PHP_EOL;
$v = R::validate( 'verify', null );
tq_check( 'verify without comment is valid', true, $v['valid'] );
tq_check( 'verify without comment: empty comment', '', $v['comment'] );
$v = R::validate( 'verify', '' );
tq_check( 'verify with empty comment is valid', true, $v['valid'] );
$v = R::validate( 'revise', '' );
tq_check( 'revise with empty comment refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'revise', "   \n\t " );
tq_check( 'revise with blank comment refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'reopen', null );
tq_check( 'reopen without comment refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'revise', "  Explain your second turn.\r\nThanks  " );
tq_check( 'revise with comment valid', true, $v['valid'] );
tq_check( 'comment trimmed, CRLF -> LF', "Explain your second turn.\nThanks", $v['comment'] );
$v = R::validate( 'approve', 'ok' );
tq_check( 'unknown decision refused', array( 'decision' ), $v['fields'] );
$v = R::validate( null, null );
tq_check( 'missing decision refused', array( 'decision' ), $v['fields'] );
$v = R::validate( array( 'verify' ), 'x' );
tq_check( 'decision as array refused', array( 'decision' ), $v['fields'] );
$v = R::validate( 'verify', 12 );
tq_check( 'number as comment refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'verify', array( 'a' ) );
tq_check( 'array as comment refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'verify', "bad\x00byte" );
tq_check( 'control character refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'verify', "\xC3\x28" );
tq_check( 'invalid UTF-8 refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'verify', str_repeat( 'é', 2000 ) );
tq_check( '2000 characters (multibyte) accepted', true, $v['valid'] );
$v = R::validate( 'verify', str_repeat( 'a', 2001 ) );
tq_check( '2001 characters refused', array( 'comment' ), $v['fields'] );
$v = R::validate( 'nope', 5 );
tq_check( 'both wrong: both fields', array( 'decision', 'comment' ), $v['fields'] );

echo '--- state()' . PHP_EOL;
tq_check( 'no row: not started', 'not_started', R::state( null ) );
tq_check( 'draft: not started', 'not_started', R::state( array( 'status' => 'draft' ) ) );
tq_check( 'submitted: waiting', 'submitted', R::state( array( 'status' => 'submitted' ) ) );
tq_check( 'revision', 'revision', R::state( array( 'status' => 'revision' ) ) );
tq_check( 'verified', 'verified', R::state( array( 'status' => 'verified' ) ) );
tq_check( 'junk: not started', 'not_started', R::state( array( 'status' => 'odd' ) ) );

echo '--- rows() and counts()' . PHP_EOL;
$learners = array(
	11 => 'Learner Kilo',
	12 => 'Learner Alpha',
	13 => 'learner bravo',
	14 => 'Learner Echo',
	15 => 'Learner Delta',
	16 => 'Learner Foxtrot',
	17 => 'Learner Golf',
);
$items    = array(
	11 => array( 'status' => 'submitted', 'submitted_at' => '2026-12-03 10:00:00', 'has_draft' => true ),
	12 => array( 'status' => 'submitted', 'submitted_at' => '2026-12-01 09:00:00', 'has_draft' => true ),
	13 => array( 'status' => 'verified', 'submitted_at' => '2026-11-30 08:00:00', 'has_draft' => true ),
	14 => array( 'status' => 'revision', 'submitted_at' => '2026-12-02 08:00:00', 'has_draft' => true ),
	15 => array( 'status' => 'draft', 'submitted_at' => '', 'has_draft' => true ),
	16 => array( 'status' => 'draft', 'submitted_at' => '', 'has_draft' => false ),
	99 => array( 'status' => 'submitted', 'submitted_at' => '2026-01-01 00:00:00', 'has_draft' => true ), // Not enrolled: never listed.
);
$rows     = R::rows( $learners, $items );
tq_check( 'one row per enrolled learner', 7, count( $rows ) );
tq_check( 'unenrolled user 99 not listed', false, in_array( 99, array_column( $rows, 'user_id' ), true ) );
$by = array();
foreach ( $rows as $row ) {
	$by[ $row['user_id'] ] = $row;
}
tq_check( 'draft with saved work: draft flag', true, $by[15]['draft'] );
tq_check( 'draft without saved work: no flag', false, $by[16]['draft'] );
tq_check( 'never opened: no flag', false, $by[17]['draft'] );
tq_check( 'never opened: not started', 'not_started', $by[17]['state'] );
tq_check( 'never opened: item null', null, $by[17]['item'] );
tq_check( 'submitted: no draft flag even with draft', false, $by[11]['draft'] );
tq_check( 'counts', array( 'waiting' => 2, 'revision' => 1, 'verified' => 1, 'not_started' => 3 ), R::counts( $rows ) );
tq_check( 'counts of nothing', array( 'waiting' => 0, 'revision' => 0, 'verified' => 0, 'not_started' => 0 ), R::counts( array() ) );

echo '--- page(): filters and order' . PHP_EOL;
$ids = function ( $result ) {
	return array_column( $result['rows'], 'user_id' );
};
tq_check( 'waiting: oldest submission first', array( 12, 11 ), $ids( R::page( $rows, 'waiting', '', 1 ) ) );
tq_check( 'unknown filter = waiting', array( 12, 11 ), $ids( R::page( $rows, 'bogus', '', 1 ) ) );
tq_check( 'revision filter', array( 14 ), $ids( R::page( $rows, 'revision', '', 1 ) ) );
tq_check( 'verified filter', array( 13 ), $ids( R::page( $rows, 'verified', '', 1 ) ) );
tq_check( 'not started: by name (Delta, Foxtrot, Golf)', array( 15, 16, 17 ), $ids( R::page( $rows, 'not_started', '', 1 ) ) );
tq_check( 'all: waiting, revision, verified, not started', array( 12, 11, 14, 13, 15, 16, 17 ), $ids( R::page( $rows, 'all', '', 1 ) ) );

echo '--- page(): search' . PHP_EOL;
tq_check( 'search is case-insensitive', array( 13 ), $ids( R::page( $rows, 'all', 'BRAVO', 1 ) ) );
tq_check( 'search matches part of a name, keeps the order', array( 11, 14, 13, 16, 17 ), $ids( R::page( $rows, 'all', 'o', 1 ) ) );
tq_check( 'search "learner" + waiting', array( 12, 11 ), $ids( R::page( $rows, 'waiting', 'learner', 1 ) ) );
tq_check( 'search with extra spaces', array( 12 ), $ids( R::page( $rows, 'all', '  learner   alpha ', 1 ) ) );
tq_check( 'search with no match', array(), $ids( R::page( $rows, 'all', 'zulu', 1 ) ) );
tq_check( 'search inside filter only', array(), $ids( R::page( $rows, 'verified', 'alpha', 1 ) ) );
tq_check( 'clean_search trims and collapses', 'a b', R::clean_search( "  a \t b " ) );
tq_check( 'clean_search refuses arrays', '', R::clean_search( array( 'a' ) ) );
tq_check( 'clean_search refuses control characters', '', R::clean_search( "a\x01" ) );
tq_check( 'clean_search cuts at 60 characters', 60, strlen( R::clean_search( str_repeat( 'x', 80 ) ) ) );
tq_check( 'clean_search of null', '', R::clean_search( null ) );

echo '--- page(): paging' . PHP_EOL;
$big = array();
$its = array();
for ( $i = 1; $i <= 45; $i++ ) {
	$big[ 100 + $i ] = sprintf( 'Synthetic %02d', $i );
	// Submitted in reverse order: learner 145 submitted first.
	$its[ 100 + $i ] = array( 'status' => 'submitted', 'submitted_at' => sprintf( '2026-12-%02d 10:00:00', 28 - (int) floor( $i / 2 ) ) . '', 'has_draft' => true );
}
$big_rows = R::rows( $big, $its );
$p1       = R::page( $big_rows, 'waiting', '', 1 );
tq_check( 'page 1 has 20', 20, count( $p1['rows'] ) );
tq_check( 'total 45', 45, $p1['total'] );
tq_check( '3 pages', 3, $p1['pages'] );
tq_check( 'per page 20', 20, $p1['per_page'] );
$p3 = R::page( $big_rows, 'waiting', '', 3 );
tq_check( 'page 3 has 5', 5, count( $p3['rows'] ) );
tq_check( 'page 99 clamps to 3', 3, R::page( $big_rows, 'waiting', '', 99 )['page'] );
tq_check( 'page 0 clamps to 1', 1, R::page( $big_rows, 'waiting', '', 0 )['page'] );
tq_check( 'page -5 clamps to 1', 1, R::page( $big_rows, 'waiting', '', -5 )['page'] );
$all_ids = array_merge( $ids( $p1 ), $ids( R::page( $big_rows, 'waiting', '', 2 ) ), $ids( $p3 ) );
tq_check( 'pages cover everyone once', 45, count( array_unique( $all_ids ) ) );
$dates = array();
foreach ( array( 1, 2, 3 ) as $n ) {
	foreach ( R::page( $big_rows, 'waiting', '', $n )['rows'] as $row ) {
		$dates[] = $row['submitted_at'];
	}
}
$sorted = $dates;
sort( $sorted );
tq_check( 'oldest first across pages', $sorted, $dates );
tq_check( 'same time: by name (Synthetic 44 before 45)', array( 144, 145 ), array_slice( $ids( $p1 ), 0, 2 ) );
$empty = R::page( array(), 'waiting', '', 1 );
tq_check( 'empty list: page 1 of 1', array( 1, 1, 0 ), array( $empty['page'], $empty['pages'], $empty['total'] ) );
tq_check( 'custom per page', 9, R::page( $big_rows, 'all', '', 1, 9 )['per_page'] );

echo '--- compare()' . PHP_EOL;
$a = array( 'state' => 'submitted', 'submitted_at' => '2026-12-01 00:00:00', 'name' => 'B', 'user_id' => 2 );
$b = array( 'state' => 'submitted', 'submitted_at' => '', 'name' => 'A', 'user_id' => 1 );
tq_check( 'a time before no time', -1, R::compare( $a, $b ) );
tq_check( 'no time after a time', 1, R::compare( $b, $a ) );
$c = array( 'state' => 'submitted', 'submitted_at' => '', 'name' => 'Same', 'user_id' => 3 );
$d = array( 'state' => 'submitted', 'submitted_at' => '', 'name' => 'same', 'user_id' => 5 );
tq_check( 'same name: by user id', true, R::compare( $c, $d ) < 0 );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
