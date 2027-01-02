<?php
/**
 * Plain PHP unit test for Domain/PlacementRules (0.16.0): every row of the handoff's
 * allocation table, 12 + 11, 76 + 24, 10/8/10/10, pause and catch-up, the 101st child, derived
 * statuses, open seats, round text, exceptions, names and weekly times. Synthetic ids only.
 *
 * Run: php tests/Unit/PlacementRulesTest.php
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
require dirname( __DIR__, 2 ) . '/src/Domain/PlacementRules.php';

use Tangnest\ThinkingQuest\Domain\PlacementRules as R;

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

/** Four ready, staffed rooms A-D (ids 11-14, order 1-4) with the given counts. */
function rooms( $a, $b, $c, $d ) {
	$out = array();
	foreach ( array( $a, $b, $c, $d ) as $i => $n ) {
		$out[] = array( 'id' => 11 + $i, 'rotation_order' => 1 + $i, 'state' => 'ready', 'staffed' => true, 'count' => $n );
	}
	return $out;
}
function letter( $room ) {
	return null === $room ? 'none' : chr( ord( 'A' ) + (int) $room['id'] - 11 );
}
function learners( $from, $n ) {
	return range( $from, $from + $n - 1 );
}
function counts( $plan ) {
	return array_values( $plan['after'] );
}
/** Apply a plan's "after" counts to the rooms. */
function apply_plan( $rooms, $plan ) {
	foreach ( $rooms as $i => $room ) {
		$rooms[ $i ]['count'] = $plan['after'][ $room['id'] ];
	}
	return $rooms;
}

// The allocation table (Assigned -> next placement).
$table = array(
	array( 1, array( 1, 0, 0, 0 ), 'A' ),
	array( 5, array( 5, 0, 0, 0 ), 'B' ),
	array( 12, array( 5, 5, 2, 0 ), 'C' ),
	array( 20, array( 5, 5, 5, 5 ), 'A' ),
	array( 23, array( 8, 5, 5, 5 ), 'A' ),
	array( 40, array( 10, 10, 10, 10 ), 'A' ),
	array( 60, array( 15, 15, 15, 15 ), 'A' ),
	array( 76, array( 20, 20, 20, 16 ), 'D' ),
	array( 80, array( 20, 20, 20, 20 ), 'A' ),
	array( 100, array( 25, 25, 25, 25 ), 'none' ),
);
foreach ( $table as $row ) {
	list( $assigned, $c, $next ) = $row;
	tq_check( "table $assigned: next placement $next", $next, letter( R::next_room( rooms( $c[0], $c[1], $c[2], $c[3] ) ) ) );
	$plan = R::plan( rooms( 0, 0, 0, 0 ), learners( 1, $assigned ) );
	tq_check( "table $assigned: placing $assigned from empty gives " . implode( '/', $c ), $c, counts( $plan ) );
}

// One at a time gives the same result as one batch, at every step to 100.
$r = rooms( 0, 0, 0, 0 );
$same = true;
for ( $i = 1; $i <= 100; $i++ ) {
	$r = apply_plan( $r, R::plan( $r, array( $i ) ) );
	if ( array_column( $r, 'count' ) !== counts( R::plan( rooms( 0, 0, 0, 0 ), learners( 1, $i ) ) ) ) {
		$same = false;
	}
}
tq_check( 'one at a time = one batch at every step 1..100', true, $same );
tq_check( 'one at a time ends 25/25/25/25', array( 25, 25, 25, 25 ), array_column( $r, 'count' ) );

// Place six one at a time: A gets five, B starts with one, C and D stay ready.
$r = rooms( 0, 0, 0, 0 );
$who = array();
for ( $i = 1; $i <= 6; $i++ ) {
	$p     = R::plan( $r, array( $i ) );
	$who[] = chr( ord( 'A' ) + $p['placements'][ $i ] - 11 );
	$r     = apply_plan( $r, $p );
}
tq_check( 'six one at a time: A A A A A B', array( 'A', 'A', 'A', 'A', 'A', 'B' ), $who );
tq_check( 'six one at a time: C and D still ready (0 learners)', array( 'ready', 'ready' ), array( R::status( $r[2] ), R::status( $r[3] ) ) );

// 12, then (reload) 11: 5/5/2/0 becomes 8/5/5/5, no turn reset.
$p1 = R::plan( rooms( 0, 0, 0, 0 ), learners( 1, 12 ) );
tq_check( '12: 5/5/2/0', array( 5, 5, 2, 0 ), counts( $p1 ) );
$p2 = R::plan( rooms( 5, 5, 2, 0 ), learners( 13, 11 ) );
tq_check( '12 + 11: 8/5/5/5', array( 8, 5, 5, 5 ), counts( $p2 ) );
tq_check( '12 + 11: the 11 go C C C D D D D D A A A', array( 13, 13, 13, 14, 14, 14, 14, 14, 11, 11, 11 ), array_values( $p2['placements'] ) );

// 76, then 24: 20/20/20/16 becomes 25/25/25/25.
$p1 = R::plan( rooms( 0, 0, 0, 0 ), learners( 1, 76 ) );
tq_check( '76: 20/20/20/16', array( 20, 20, 20, 16 ), counts( $p1 ) );
$p2 = R::plan( rooms( 20, 20, 20, 16 ), learners( 77, 24 ) );
tq_check( '76 + 24: 25/25/25/25', array( 25, 25, 25, 25 ), counts( $p2 ) );
tq_check( '76 + 24: D gets the first 4', array( 14, 14, 14, 14, 11 ), array_slice( array_values( $p2['placements'] ), 0, 5 ) );
tq_check( '76 + 24: nobody left over', array(), $p2['unplaced'] );
$ri = R::round_info( rooms( 20, 20, 20, 16 ) );
tq_check( '76: Round 4 of 5, D next, 4 more to reach 20', array( 'room_id' => 14, 'round' => 4, 'of' => 5, 'more' => 4, 'reach' => 20 ), $ri );
tq_check( '76: 24 open seats', 24, R::open_seats( rooms( 20, 20, 20, 16 ) ) );

// 10/8/10/10: the next two go to B.
$p = R::plan( rooms( 10, 8, 10, 10 ), learners( 1, 3 ) );
tq_check( '10/8/10/10: next two go to B, then A', array( 12, 12, 11 ), array_values( $p['placements'] ) );

// Pause C and later resume it: no placements during the pause, then C closes its gap first.
$r = rooms( 5, 5, 5, 5 );
$r[2]['state'] = 'paused';
$p = R::plan( $r, learners( 1, 15 ) );
tq_check( 'C paused: 15 learners go A, B, D (10/10/5/10)', array( 10, 10, 5, 10 ), counts( $p ) );
tq_check( 'C paused: no learner for C', false, in_array( 13, $p['placements'], true ) );
$r = apply_plan( $r, $p );
$r[2]['state'] = 'ready';
$p = R::plan( $r, learners( 100, 6 ) );
tq_check( 'C resumed: the next 5 close its gap, then A', array( 13, 13, 13, 13, 13, 11 ), array_values( $p['placements'] ) );

// A late room (joins empty when the others have 10): it catches up first.
$r   = rooms( 10, 10, 10, 0 );
$p   = R::plan( $r, learners( 1, 10 ) );
tq_check( 'late room D at 10/10/10/0 takes the next 10', array( 10, 10, 10, 10 ), counts( $p ) );

// The 101st child: visible as unplaced, no class above 25.
$p = R::plan( rooms( 25, 25, 25, 25 ), array( 101 ) );
tq_check( '101st child: unplaced (no seat)', array( 101 => 'no_seat' ), $p['unplaced'] );
tq_check( '101st child: nothing placed', array(), $p['placements'] );
$p = R::plan( rooms( 0, 0, 0, 0 ), learners( 1, 101 ) );
tq_check( '101 from empty: 25 each, one unplaced', array( array( 25, 25, 25, 25 ), array( 101 => 'no_seat' ) ), array( counts( $p ), $p['unplaced'] ) );
tq_check( 'no room above 25 ever', 25, max( $p['after'] ) );

// With only one eligible classroom: 25, then the next stays unassigned.
$one = array( array( 'id' => 11, 'rotation_order' => 1, 'state' => 'ready', 'staffed' => true, 'count' => 0 ) );
$p   = R::plan( $one, learners( 1, 26 ) );
tq_check( 'one classroom: 25/25 and one unassigned', array( array( 25 ), array( 26 => 'no_seat' ) ), array( counts( $p ), $p['unplaced'] ) );
tq_check( 'one classroom at 25: status full', 'full', R::status( array( 'state' => 'ready', 'staffed' => true, 'count' => 25 ) ) );
tq_check( 'one learner: active 1/25, 24 open seats', array( 'active', 24 ), array( R::status( array( 'state' => 'ready', 'staffed' => true, 'count' => 1 ) ), R::open_seats( array( array( 'state' => 'ready', 'staffed' => true, 'count' => 1 ) ) ) ) );

// Rooms that never receive learners.
$mixed = array(
	array( 'id' => 1, 'rotation_order' => 1, 'state' => 'draft', 'staffed' => true, 'count' => 0 ),
	array( 'id' => 2, 'rotation_order' => 2, 'state' => 'archived', 'staffed' => true, 'count' => 0 ),
	array( 'id' => 3, 'rotation_order' => 3, 'state' => 'ready', 'staffed' => false, 'count' => 0 ),
	array( 'id' => 4, 'rotation_order' => 4, 'state' => 'paused', 'staffed' => true, 'count' => 0 ),
	array( 'id' => 5, 'rotation_order' => 5, 'state' => 'ready', 'staffed' => true, 'count' => 25 ),
);
tq_check( 'draft, archived, unstaffed, paused, full: nobody placed', array( 7 => 'no_seat' ), R::plan( $mixed, array( 7 ) )['unplaced'] );
tq_check( 'blocked reasons', array( 'draft', 'archived', 'needs_teacher', 'paused', 'full' ), array_map( array( R::class, 'blocked_reason' ), $mixed ) );
tq_check( 'derived statuses', array( 'draft', 'archived', 'needs_teacher', 'paused', 'full' ), array_map( array( R::class, 'status' ), $mixed ) );
tq_check( 'open seats count only accepting rooms', 0, R::open_seats( $mixed ) );
tq_check( 'round info null when nothing accepts', null, R::round_info( $mixed ) );
tq_check( 'needs teacher wins over paused and full', array( 'needs_teacher', 'needs_teacher' ), array( R::status( array( 'state' => 'paused', 'staffed' => false, 'count' => 3 ) ), R::status( array( 'state' => 'ready', 'staffed' => false, 'count' => 25 ) ) ) );
tq_check( 'ready with learners = active', 'active', R::status( array( 'state' => 'ready', 'staffed' => true, 'count' => 7 ) ) );

// Rotation order wins over id; id breaks a tie.
$r = array(
	array( 'id' => 9, 'rotation_order' => 1, 'state' => 'ready', 'staffed' => true, 'count' => 0 ),
	array( 'id' => 3, 'rotation_order' => 2, 'state' => 'ready', 'staffed' => true, 'count' => 0 ),
	array( 'id' => 2, 'rotation_order' => 2, 'state' => 'ready', 'staffed' => true, 'count' => 0 ),
);
tq_check( 'rotation order first, then id', array( 9, 9, 9, 9, 9, 2 ), array_values( R::plan( $r, learners( 1, 6 ) )['placements'] ) );
tq_check( 'duplicate learner ids are placed once', array( 5 => 9 ), R::plan( $r, array( 5, 5 ) )['placements'] );

// Enrolment order, then id; unknown time last.
tq_check(
	'order by enrolment time then id',
	array( 7, 3, 8, 9, 4 ),
	R::order_learners( array( 3 => '2026-01-02 08:00:00', 4 => '', 7 => '2026-01-01 09:00:00', 9 => '2026-01-02 08:00:00', 8 => '2026-01-02 08:00:00' ) )
);
tq_check( 'order keeps only the selected', array( 7, 4 ), R::order_learners( array( 3 => '2026-01-02 08:00:00', 4 => '', 7 => '2026-01-01 09:00:00' ), array( 4, 7 ) ) );

// Named exception: all or nothing, 25 still applies.
$room = array( 'state' => 'ready', 'staffed' => true, 'count' => 23 );
tq_check( 'exception: three with two seats left is refused (full)', 'full', R::exception_refusal( $room, 3 ) );
tq_check( 'exception: two with two seats left is allowed', '', R::exception_refusal( $room, 2 ) );
tq_check( 'exception: paused room refused', 'paused', R::exception_refusal( array( 'state' => 'paused', 'staffed' => true, 'count' => 0 ), 1 ) );
tq_check( 'seats left', array( 2, 0 ), array( R::seats_left( $room ), R::seats_left( array( 'count' => 30 ) ) ) );

// Names.
tq_check( 'suggest VR 01 first', 'VR 01', R::suggest_name( array() ) );
tq_check( 'suggest the next free name (archived names count)', 'VR 03', R::suggest_name( array( 'VR 01', 'vr 02', 'Morning group' ) ) );
tq_check( 'valid names', array( true, false, false, false ), array( R::valid_name( 'VR 01' ), R::valid_name( '   ' ), R::valid_name( str_repeat( 'x', 61 ) ), R::valid_name( '<b>' ) ) );

// Weekly times.
$t = function ( $d, $s, $e ) {
	return array( 'weekday' => $d, 'start_time' => $s, 'end_time' => $e );
};
tq_check( 'overlap: same day, crossing times', true, R::times_overlap( $t( 2, '16:00', '17:00' ), $t( 2, '16:30', '17:30' ) ) );
tq_check( 'no overlap: back to back', false, R::times_overlap( $t( 2, '16:00', '17:00' ), $t( 2, '17:00', '18:00' ) ) );
tq_check( 'no overlap: other day', false, R::times_overlap( $t( 2, '16:00', '17:00' ), $t( 3, '16:00', '17:00' ) ) );
tq_check( 'no warning when a time is missing', false, R::times_overlap( $t( 2, '16:00', null ), $t( 2, '16:00', '17:00' ) ) );
tq_check( 'no warning when a day is missing', false, R::times_overlap( $t( null, '16:00', '17:00' ), $t( 2, '16:00', '17:00' ) ) );
tq_check( 'time checks', array( '', '', 'weekday', 'start', 'order' ), array( R::time_problem( '', '', '' ), R::time_problem( '6', '09:00', '10:30' ), R::time_problem( '8', '', '' ), R::time_problem( '1', '9:00', '' ), R::time_problem( '1', '10:00', '09:00' ) ) );

echo "\n" . $passed . ' of ' . ( $passed + $failed ) . " checks passed.\n";
exit( $failed ? 1 : 0 );
