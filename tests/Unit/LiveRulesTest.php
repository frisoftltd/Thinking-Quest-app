<?php
/**
 * Plain PHP unit test for SessionRules and NotificationRules (0.10.0: live classes). No WordPress.
 *
 * Run: php tests/Unit/LiveRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/SessionRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/NotificationRules.php';

use Tangnest\ThinkingQuest\Domain\SessionRules as S;
use Tangnest\ThinkingQuest\Domain\NotificationRules as N;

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

$tz = 'Africa/Kigali'; // UTC+2, no daylight saving.

echo '--- Meet link' . PHP_EOL;
tq_check( 'plain link', 'https://meet.google.com/abc-defg-hij', S::meet_url( 'https://meet.google.com/abc-defg-hij' ) );
tq_check( 'spaces and capitals cleaned', 'https://meet.google.com/abc-defg-hij', S::meet_url( '  HTTPS://Meet.Google.com/ABC-DEFG-HIJ ' ) );
foreach ( array(
	'http'          => 'http://meet.google.com/abc-defg-hij',
	'other host'    => 'https://meet.google.com.evil.example/abc-defg-hij',
	'zoom'          => 'https://zoom.us/j/123456789',
	'query string'  => 'https://meet.google.com/abc-defg-hij?authuser=1',
	'short code'    => 'https://meet.google.com/ab-defg-hij',
	'digits'        => 'https://meet.google.com/ab1-defg-hij',
	'lookup path'   => 'https://meet.google.com/lookup/abcdefg',
	'javascript'    => 'javascript:alert(1)',
	'empty'         => '',
	'array'         => array( 'https://meet.google.com/abc-defg-hij' ),
	'trailing path' => 'https://meet.google.com/abc-defg-hij/x',
	'userinfo'      => 'https://x@meet.google.com/abc-defg-hij',
) as $name => $url ) {
	tq_check( 'rejected: ' . $name, '', S::meet_url( $url ) );
}

echo '--- Length' . PHP_EOL;
tq_check( '15 is the shortest', 15, S::minutes( 15 ) );
tq_check( '240 is the longest', 240, S::minutes( '240' ) );
tq_check( '14 refused', 0, S::minutes( 14 ) );
tq_check( '241 refused', 0, S::minutes( 241 ) );
tq_check( '"45x" refused', 0, S::minutes( '45x' ) );
tq_check( 'float refused', 0, S::minutes( 45.5 ) );
tq_check( 'null refused', 0, S::minutes( null ) );

echo '--- Time zone' . PHP_EOL;
tq_check( 'Kigali 17:00 is 15:00 UTC', '2027-01-15 15:00:00', S::local_to_utc( '2027-01-15', '17:00', $tz ) );
tq_check( 'Kigali 01:30 is the day before in UTC', '2027-01-14 23:30:00', S::local_to_utc( '2027-01-15', '01:30', $tz ) );
tq_check( 'offset zone +02:00', '2027-01-15 15:00:00', S::local_to_utc( '2027-01-15', '17:00', '+02:00' ) );
tq_check( 'empty zone = UTC', '2027-01-15 17:00:00', S::local_to_utc( '2027-01-15', '17:00', '' ) );
tq_check( 'bad zone = UTC', '2027-01-15 17:00:00', S::local_to_utc( '2027-01-15', '17:00', 'Mars/Base' ) );
tq_check( 'daylight saving zone (London summer)', '2027-07-01 16:00:00', S::local_to_utc( '2027-07-01', '17:00', 'Europe/London' ) );
tq_check( 'invalid date refused', '', S::local_to_utc( '2027-02-30', '10:00', $tz ) );
tq_check( 'invalid time refused', '', S::local_to_utc( '2027-02-10', '24:00', $tz ) );
tq_check( 'time with seconds refused', '', S::local_to_utc( '2027-02-10', '10:00:00', $tz ) );
tq_check( 'non-string refused', '', S::local_to_utc( 20270210, '10:00', $tz ) );
tq_check( 'UTC back to Kigali', '2027-01-15 17:00', S::utc_to_local( '2027-01-15 15:00:00', $tz ) );
tq_check( 'UTC back to Kigali, time only', '01:30', S::utc_to_local( '2027-01-14 23:30:00', $tz, 'H:i' ) );
tq_check( 'round trip', '2027-03-09 08:05', S::utc_to_local( S::local_to_utc( '2027-03-09', '08:05', $tz ), $tz ) );
tq_check( 'bad UTC value gives empty', '', S::utc_to_local( 'soon', $tz ) );

echo '--- Join window' . PHP_EOL;
$start = '2027-01-15 15:00:00';
$t     = S::ts( $start );
tq_check( '11 minutes before: before', S::JOIN_BEFORE, S::join_state( $start, 45, $t - 660 ) );
tq_check( '10 minutes before: open', S::JOIN_OPEN, S::join_state( $start, 45, $t - 600 ) );
tq_check( 'at the start: open', S::JOIN_OPEN, S::join_state( $start, 45, $t ) );
tq_check( 'last second: open', S::JOIN_OPEN, S::join_state( $start, 45, $t + 45 * 60 - 1 ) );
tq_check( 'at the end: finished', S::JOIN_FINISHED, S::join_state( $start, 45, $t + 45 * 60 ) );
tq_check( 'bad start: finished', S::JOIN_FINISHED, S::join_state( 'x', 45, $t ) );
tq_check( 'still coming while it runs', true, S::is_coming( array( 'starts_at' => $start, 'minutes' => 45 ), $t + 60 ) );
tq_check( 'not coming after the end', false, S::is_coming( array( 'starts_at' => $start, 'minutes' => 45 ), $t + 46 * 60 ) );

echo '--- Next class (Home card)' . PHP_EOL;
$now  = S::ts( '2027-01-10 08:00:00' );
$rows = array(
	array( 'id' => 1, 'status' => 'planned', 'starts_at' => '2027-01-30 08:00:00', 'minutes' => 60 ), // 20 days: too far.
	array( 'id' => 2, 'status' => 'cancelled', 'starts_at' => '2027-01-11 08:00:00', 'minutes' => 60 ),
	array( 'id' => 3, 'status' => 'planned', 'starts_at' => '2027-01-12 08:00:00', 'minutes' => 60 ),
	array( 'id' => 4, 'status' => 'planned', 'starts_at' => '2027-01-09 08:00:00', 'minutes' => 60 ), // Past.
);
tq_check( 'first planned class within 14 days', 3, S::next( $rows, $now )['id'] );
tq_check( 'none within 1 day', null, S::next( $rows, $now, 1 ) );
tq_check( 'exactly 14 days counts', 1, S::next( array( $rows[0] ), S::ts( '2027-01-16 08:00:00' ) )['id'] );
tq_check( 'a running class is still next', 5, S::next( array( array( 'id' => 5, 'status' => 'planned', 'starts_at' => '2027-01-10 07:30:00', 'minutes' => 60 ) ), $now )['id'] );
tq_check( 'nothing: null', null, S::next( array(), $now ) );

echo '--- Reminder (once, on the day, from 07:00 site time)' . PHP_EOL;
$s = array( 'status' => 'planned', 'starts_at' => '2027-01-15 15:00:00', 'minutes' => 60, 'reminded_at' => null ); // 17:00 Kigali.
tq_check( 'day before: not due', false, S::reminder_due( $s, S::ts( '2027-01-14 20:00:00' ), $tz ) );
tq_check( '06:59 Kigali on the day: not due', false, S::reminder_due( $s, S::ts( '2027-01-15 04:59:00' ), $tz ) );
tq_check( '07:00 Kigali on the day: due', true, S::reminder_due( $s, S::ts( '2027-01-15 05:00:00' ), $tz ) );
tq_check( 'planned at 06:00 the same day: due at once', true, S::reminder_due( $s, S::ts( '2027-01-15 04:00:00' ), $tz, true ) );
tq_check( 'planned the day before: not due at create', false, S::reminder_due( $s, S::ts( '2027-01-14 10:00:00' ), $tz, true ) );
$done = $s;
$done['reminded_at'] = '2027-01-15 05:00:00';
tq_check( 'already reminded: never again', false, S::reminder_due( $done, S::ts( '2027-01-15 09:00:00' ), $tz ) );
$off = $s;
$off['status'] = 'cancelled';
tq_check( 'cancelled: not due', false, S::reminder_due( $off, S::ts( '2027-01-15 09:00:00' ), $tz ) );
tq_check( 'after the end: not due', false, S::reminder_due( $s, S::ts( '2027-01-15 16:30:00' ), $tz ) );
tq_check( 'next day (late cron): not due', false, S::reminder_due( $s, S::ts( '2027-01-16 06:00:00' ), $tz ) );
$early = array( 'status' => 'planned', 'starts_at' => '2027-01-14 23:30:00', 'minutes' => 60, 'reminded_at' => null ); // 01:30 Kigali on the 15th.
tq_check( 'class at 01:30 Kigali: the day is the 15th Kigali', false, S::reminder_due( $early, S::ts( '2027-01-14 22:00:00' ), $tz ) );
tq_check( 'reminder time is 07:00 Kigali = 05:00 UTC', S::ts( '2027-01-15 05:00:00' ), S::reminder_time( '2027-01-15 15:00:00', $tz ) );
tq_check( 'reminder time for 01:30 Kigali is 07:00 the same Kigali day', S::ts( '2027-01-15 05:00:00' ), S::reminder_time( '2027-01-14 23:30:00', $tz ) );

echo '--- Form' . PHP_EOL;
$ok = S::validate(
	array(
		'title'    => "  Live class: <b>Thinking</b>\n tools ",
		'date'     => '2027-01-15',
		'time'     => '17:00',
		'minutes'  => '45',
		'meet_url' => 'https://meet.google.com/abc-defg-hij',
		'note'     => 'Bring your notebook.',
	),
	$tz
);
tq_check( 'valid form', true, $ok['ok'] );
tq_check( 'title cleaned (no tags, one line)', 'Live class: Thinking tools', $ok['value']['title'] );
tq_check( 'stored in UTC', '2027-01-15 15:00:00', $ok['value']['starts_at'] );
tq_check( 'length kept', 45, $ok['value']['minutes'] );
$bad = S::validate( array( 'title' => ' ', 'date' => 'x', 'time' => '17:00', 'minutes' => 5, 'meet_url' => 'https://zoom.us/j/1' ), $tz );
tq_check( 'every wrong field named', array( 'title', 'when', 'minutes', 'meet_url' ), $bad['fields'] );
tq_check( 'note is optional', '', $ok['value']['note'] === 'Bring your notebook.' ? '' : 'x' );
tq_check( 'title cut to 160', 160, strlen( S::validate( array( 'title' => str_repeat( 'a', 300 ) ), $tz )['value']['title'] ) );
tq_check( 'note cut to 500', 500, strlen( S::validate( array( 'note' => str_repeat( 'b', 900 ) ), $tz )['value']['note'] ) );
tq_check( 'non-array input', false, S::validate( 'x', $tz )['ok'] );

echo '--- Changed for learners' . PHP_EOL;
$old = array( 'starts_at' => '2027-01-15 15:00:00', 'minutes' => 45, 'meet_url' => 'https://meet.google.com/abc-defg-hij', 'title' => 'A' );
tq_check( 'title only: no notification', false, S::changed_for_learners( $old, array_merge( $old, array( 'title' => 'B' ) ) ) );
tq_check( 'time moved', true, S::changed_for_learners( $old, array_merge( $old, array( 'starts_at' => '2027-01-15 16:00:00' ) ) ) );
tq_check( 'length changed', true, S::changed_for_learners( $old, array_merge( $old, array( 'minutes' => 60 ) ) ) );
tq_check( 'link changed', true, S::changed_for_learners( $old, array_merge( $old, array( 'meet_url' => 'https://meet.google.com/xyz-defg-hij' ) ) ) );

echo '--- Notifications' . PHP_EOL;
tq_check( 'types: four live class types, the 0.11.0 message and discussion types, then the 0.12.0 badge type, the 0.13.0 examination types and the 0.17.0 classroom type', array( 'session_planned', 'session_changed', 'session_cancelled', 'session_today', 'message_new', 'post_waiting', 'post_approved', 'post_reply', 'badge_awarded', 'exam_submitted', 'exam_released', 'classroom_changed' ), N::types() );
tq_check( 'classroom_changed is not coalesced', false, in_array( 'classroom_changed', N::coalesced(), true ) );
tq_check( 'coalesced: only the message and discussion types (not badge_awarded)', array( 'message_new', 'post_waiting', 'post_approved', 'post_reply' ), N::coalesced() );
tq_check( 'minute start', '2027-01-15 15:04:00', N::minute_start( '2027-01-15 15:04:59' ) );
tq_check( 'idempotent: already notified users skipped', array( 3, 5 ), N::to_create( array( 1, 3, 3, '5', 0, -2 ), array( 1 ) ) );
tq_check( 'idempotent: second call creates nothing', array(), N::to_create( array( 1, 3, 5 ), array( 1, 3, 5 ) ) );
tq_check( 'ids cleaned', array( 4, 7 ), N::ids( array( 4, '7', '7', 'x', -1, 0, 1.5, null ) ) );
tq_check( 'ids: not an array', array(), N::ids( 'all' ) );
tq_check( 'ids capped at 100', 100, count( N::ids( range( 1, 150 ) ) ) );
tq_check( 'page default', 1, N::page( null ) );
tq_check( 'page 3', 3, N::page( '3' ) );
tq_check( 'page negative', 1, N::page( -4 ) );
tq_check( 'page of 20', 20, N::PAGE );
tq_check( 'cut', 'abc', N::cut( 'abcdef', 3 ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
