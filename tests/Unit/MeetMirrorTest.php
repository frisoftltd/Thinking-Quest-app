<?php
/**
 * Plain PHP unit test for MeetMirror::hide_in_course_details (0.11.0). No WordPress.
 *
 * Run: php tests/Unit/MeetMirrorTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$GLOBALS['tq_meta']      = array( 501 => '7', 503 => '9' ); // Our mirror posts carry _tq_session_id.
$GLOBALS['tq_type_call'] = 0;

/**
 * Stand-in: post meta lookup.
 *
 * @param int    $id     Post id.
 * @param string $key    Meta key.
 * @param bool   $single Single.
 * @return string
 */
function get_post_meta( $id, $key = '', $single = false ) {
	return '_tq_session_id' === $key && isset( $GLOBALS['tq_meta'][ (int) $id ] ) ? $GLOBALS['tq_meta'][ (int) $id ] : '';
}

/**
 * Stand-in: must not be called by hide_in_course_details any more.
 *
 * @param int $id Post id.
 * @return string
 */
function get_post_type( $id ) {
	$GLOBALS['tq_type_call']++;
	return 'tutor-google-meet';
}

function add_filter() {}
function add_action() {}

require dirname( __DIR__, 2 ) . '/src/Integration/MeetMirror.php';

use Tangnest\ThinkingQuest\Integration\MeetMirror;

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

$m = ( new ReflectionClass( MeetMirror::class ) )->newInstanceWithoutConstructor();

$post = function ( $id ) {
	return (object) array( 'ID' => $id, 'post_title' => 'Meet ' . $id );
};
$ids  = function ( $list ) {
	return array_map(
		function ( $e ) {
			return is_object( $e ) ? $e->ID : $e['ID'];
		},
		$list
	);
};

tq_check( 'key name is Tutor Pro\'s', 'google_meet_meetings', MeetMirror::DETAILS_KEY );

$in  = array(
	'title'                => 'Course',
	'google_meet_meetings' => array( $post( 501 ), $post( 502 ), $post( 503 ) ),
	'zoom_meetings'        => array( $post( 501 ) ),
	'topics'               => array( array( 'ID' => 503 ) ),
);
$out = $m->hide_in_course_details( $in );
tq_check( 'our mirror posts removed from google_meet_meetings', array( 502 ), $ids( $out['google_meet_meetings'] ) );
tq_check( 'teacher-made Meet post kept', 'Meet 502', $out['google_meet_meetings'][0]->post_title );
tq_check( 'list stays a list (0-based)', array( 0 ), array_keys( $out['google_meet_meetings'] ) );
tq_check( 'other keys untouched (zoom list)', array( 501 ), $ids( $out['zoom_meetings'] ) );
tq_check( 'other keys untouched (topics)', array( 503 ), $ids( $out['topics'] ) );
tq_check( 'title untouched', 'Course', $out['title'] );
tq_check( 'get_post_type never called', 0, $GLOBALS['tq_type_call'] );

$arr = $m->hide_in_course_details( array( 'google_meet_meetings' => array( array( 'ID' => 501 ), array( 'ID' => 504 ) ) ) );
tq_check( 'array entries handled too', array( 504 ), $ids( $arr['google_meet_meetings'] ) );

$none = array( 'google_meet_meetings' => array( $post( 502 ) ) );
tq_check( 'nothing of ours: same data', $none, $m->hide_in_course_details( $none ) );
$nokey = array( 'a' => array( $post( 501 ) ) );
tq_check( 'no key: same data', $nokey, $m->hide_in_course_details( $nokey ) );
tq_check( 'empty key: same data', array( 'google_meet_meetings' => array() ), $m->hide_in_course_details( array( 'google_meet_meetings' => array() ) ) );
tq_check( 'non-array data passes through', 'x', $m->hide_in_course_details( 'x' ) );
tq_check( 'non-array key passes through', array( 'google_meet_meetings' => 'x' ), $m->hide_in_course_details( array( 'google_meet_meetings' => 'x' ) ) );
tq_check( 'all ours: empty list', array(), $m->hide_in_course_details( array( 'google_meet_meetings' => array( $post( 501 ), $post( 503 ) ) ) )['google_meet_meetings'] );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures ? 1 : 0 );
