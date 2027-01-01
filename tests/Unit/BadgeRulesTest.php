<?php
/**
 * Plain PHP unit test for BadgeRules (0.12.0: thinking badges and My learners), the badge and
 * learner menu entries of MenuRules, and the split of BadgeStrings (teacher help texts never in
 * the learner strings). No WordPress.
 *
 * Run: php tests/Unit/BadgeRulesTest.php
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
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES );
	}
}

require dirname( __DIR__, 2 ) . '/src/Domain/ItemRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/StepRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/BadgeRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/MenuRules.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/BadgeStrings.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/BadgeArt.php';

use Tangnest\ThinkingQuest\Domain\BadgeRules as B;
use Tangnest\ThinkingQuest\Domain\MenuRules as M;
use Tangnest\ThinkingQuest\Domain\StepRules as S;
use Tangnest\ThinkingQuest\Frontend\BadgeArt;
use Tangnest\ThinkingQuest\Frontend\BadgeStrings;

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

echo '--- Badges and evidence' . PHP_EOL;
tq_check( 'five badges in the guide order', array( 'planner', 'architect', 'detective', 'solver', 'reflective' ), B::KEYS );
tq_check( 'Strategic Planner: Goal, Knowledge, Strategy', array( 'stage-1', 'stage-2', 'stage-3' ), B::evidence_keys( 'planner' ) );
tq_check( 'Algorithm Architect: Strategy, Algorithm, Final Proof', array( 'stage-3', 'stage-4', 'stage-6' ), B::evidence_keys( 'architect' ) );
tq_check( 'Evidence Detective: Experiments', array( 'stage-5' ), B::evidence_keys( 'detective' ) );
tq_check( 'Problem Solver: Experiments and proof', array( 'stage-5', 'stage-6' ), B::evidence_keys( 'solver' ) );
tq_check( 'Reflective Thinker: Reflection', array( 'stage-7' ), B::evidence_keys( 'reflective' ) );
tq_check( 'unknown badge: no evidence', array(), B::evidence_keys( 'leader' ) );
tq_check( 'is_badge planner', true, B::is_badge( 'planner' ) );
tq_check( 'is_badge rejects other strings and types', array( false, false, false ), array( B::is_badge( 'Planner' ), B::is_badge( 1 ), B::is_badge( null ) ) );
tq_check( 'independence: independent and guided only (direct help is not an option)', array( 'independent', 'guided' ), B::independence() );

echo '--- Award request checks' . PHP_EOL;
$ok = array(
	'badge'        => 'detective',
	'independence' => 'guided',
	'evidence_key' => 'stage-5',
	'explanation'  => 'You compared your prediction with what happened.',
	'request_id'   => 'b-abcdefgh12',
);
tq_check( 'a complete request passes', array(), B::award_errors( $ok ) );
tq_check( 'guided is eligible', array(), B::award_errors( array_merge( $ok, array( 'independence' => 'guided' ) ) ) );
tq_check( 'direct assistance is refused', array( 'independence' ), B::award_errors( array_merge( $ok, array( 'independence' => 'direct' ) ) ) );
tq_check( 'wrong badge', array( 'badge', 'evidence' ), B::award_errors( array_merge( $ok, array( 'badge' => 'leader' ) ) ) );
tq_check( 'evidence outside the badge list', array( 'evidence' ), B::award_errors( array_merge( $ok, array( 'evidence_key' => 'stage-1' ) ) ) );
tq_check( 'explanation of 19 characters refused', array( 'explanation' ), B::award_errors( array_merge( $ok, array( 'explanation' => str_repeat( 'a', 19 ) ) ) ) );
tq_check( 'explanation of 20 characters accepted', array(), B::award_errors( array_merge( $ok, array( 'explanation' => str_repeat( 'a', 20 ) ) ) ) );
tq_check( 'explanation of 500 characters accepted', array(), B::award_errors( array_merge( $ok, array( 'explanation' => str_repeat( 'a', 500 ) ) ) ) );
tq_check( 'explanation of 501 characters refused', array( 'explanation' ), B::award_errors( array_merge( $ok, array( 'explanation' => str_repeat( 'a', 501 ) ) ) ) );
tq_check( '500 accented characters count as 500', array(), B::award_errors( array_merge( $ok, array( 'explanation' => str_repeat( 'é', 500 ) ) ) ) );
tq_check( 'bad request id', array( 'request_id' ), B::award_errors( array_merge( $ok, array( 'request_id' => 'short' ) ) ) );
tq_check( 'missing everything', array( 'badge', 'independence', 'evidence', 'explanation', 'request_id' ), B::award_errors( array() ) );
tq_check( 'clean: CRLF, controls, ends', "a\nb", B::clean( "  a\r\n\x07b  " ) );
tq_check( 'clean: at most one empty line', "a\n\nb", B::clean( "a\n\n\n\nb" ) );
tq_check( 'clean: not a string', '', B::clean( array( 'x' ) ) );
tq_check( 'reason: empty refused, 300 ok, 301 refused', array( false, true, false ), array( B::reason_ok( '' ), B::reason_ok( str_repeat( 'r', 300 ) ), B::reason_ok( str_repeat( 'r', 301 ) ) ) );

echo '--- Revoke rule' . PHP_EOL;
$award = array( 'awarded_by' => 7 );
tq_check( 'the awarding teacher may revoke', true, B::may_revoke( $award, 7, false ) );
tq_check( 'another teacher may not', false, B::may_revoke( $award, 8, false ) );
tq_check( 'an administrator with private access may', true, B::may_revoke( $award, 9, true ) );
tq_check( 'nobody (user 0) may not', false, B::may_revoke( $award, 0, true ) );

echo '--- One active award per badge' . PHP_EOL;
$rows = array(
	array( 'id' => 5, 'badge' => 'solver', 'revoked_at' => null ),
	array( 'id' => 3, 'badge' => 'planner', 'revoked_at' => '2027-01-02 10:00:00' ),
	array( 'id' => 4, 'badge' => 'planner', 'revoked_at' => null ),
	array( 'id' => 6, 'badge' => 'planner', 'revoked_at' => null ),
	array( 'id' => 7, 'badge' => 'unknown', 'revoked_at' => null ),
);
$active = B::active_by_badge( $rows );
tq_check( 'badge order, revoked and unknown left out', array( 'planner', 'solver' ), array_keys( $active ) );
tq_check( 'two active rows: the first counts', 4, $active['planner']['id'] );
tq_check( 'a revoked badge can be awarded again (only active rows count)', array(), B::active_by_badge( array( array( 'id' => 1, 'badge' => 'planner', 'revoked_at' => '2027-01-02 10:00:00' ) ) ) );

echo '--- Class overview: learners with an active badge (0.14.1)' . PHP_EOL;
$aw = array(
	array( 'id' => 1, 'learner_id' => 11, 'badge' => 'planner', 'revoked_at' => null ),
	array( 'id' => 2, 'learner_id' => 11, 'badge' => 'solver', 'revoked_at' => null ),
	array( 'id' => 3, 'learner_id' => 12, 'badge' => 'planner', 'revoked_at' => '2027-01-02 10:00:00' ),
	array( 'id' => 4, 'learner_id' => 13, 'badge' => 'planner', 'revoked_at' => '2027-01-02 10:00:00' ),
	array( 'id' => 5, 'learner_id' => 13, 'badge' => 'solver', 'revoked_at' => null ),
	array( 'id' => 6, 'learner_id' => 99, 'badge' => 'planner', 'revoked_at' => null ),
	array( 'id' => 7, 'learner_id' => 14, 'badge' => 'unknown', 'revoked_at' => null ),
);
tq_check( 'two badges count once; a revoked-only learner does not count; a revoke plus an active badge counts', 2, B::badged_count( array( 11, 12, 13, 14 ), $aw ) );
tq_check( 'learners outside the roster are not counted', 1, B::badged_count( array( 11 ), $aw ) );
tq_check( 'no awards = 0', 0, B::badged_count( array( 11, 12 ), array() ) );

echo '--- My history' . PHP_EOL;
$hist = B::history( array( 1 => 3, 2 => 9 ), array( 1, 3 ) );
tq_check( 'six chapters', array( 1, 2, 3, 4, 5, 6 ), array_column( $hist, 'position' ) );
tq_check( 'earned counts (capped at 5)', array( 3, 5, 0, 0, 0, 0 ), array_column( $hist, 'earned' ) );
tq_check( 'started: own work or a badge', array( true, true, true, false, false, false ), array_column( $hist, 'started' ) );
tq_check( 'out of 5', 5, $hist[0]['of'] );

echo '--- Roster' . PHP_EOL;
$acts   = array( 'activity-1', 'activity-2', 'activity-3' );
$stages = array( 'stage-1', 'stage-2', 'stage-3', 'stage-4', 'stage-5', 'stage-6', 'stage-7' );
$items  = array(
	array( 'user_id' => 2, 'key' => 'activity-1', 'item' => array( 'status' => 'verified' ), 'states' => array( 'predict' => S::S_VERIFIED, 'test' => S::S_VERIFIED, 'check' => S::S_VERIFIED ) ),
	array( 'user_id' => 2, 'key' => 'activity-2', 'item' => array( 'status' => 'submitted' ), 'states' => array( 'predict' => S::S_VERIFIED, 'test' => S::S_READY, 'check' => S::S_REPLIED ) ),
	array( 'user_id' => 2, 'key' => 'stage-1', 'item' => array( 'status' => 'verified' ), 'states' => array( 'stage' => S::S_VERIFIED ) ),
	array( 'user_id' => 2, 'key' => 'stage-2', 'item' => array( 'status' => 'submitted' ), 'states' => array( 'stage' => S::S_CLARIFY ) ),
	array( 'user_id' => 3, 'key' => 'activity-1', 'item' => array( 'status' => 'draft' ), 'states' => array( 'predict' => S::S_DRAFT, 'test' => S::S_DRAFT, 'check' => S::S_DRAFT ) ),
	array( 'user_id' => 99, 'key' => 'activity-1', 'item' => array( 'status' => 'verified' ), 'states' => array( 'predict' => S::S_VERIFIED ) ),
	array( 'user_id' => 2, 'key' => 'other', 'item' => array( 'status' => 'verified' ), 'states' => array( 'x' => S::S_VERIFIED ) ),
);
$r = B::roster( array( 3 => 'zoë', 2 => 'Amina', 4 => 'Bob' ), $items, $acts, $stages, array( 2 => 4 ), array( 2 => 2, 4 => 7 ), array( 2 => '2027-01-02 09:00:00' ) );
tq_check( 'one row per learner, sorted by name', array( 'Amina', 'Bob', 'zoë' ), array_column( $r, 'name' ) );
tq_check( 'N of 16: 3 + 1 verified activity steps + 1 stage', array( 5, 16 ), array( $r[0]['steps_verified'], $r[0]['steps_total'] ) );
tq_check( 'activities verified /3', array( 1, 3 ), array( $r[0]['activities_verified'], $r[0]['activities_total'] ) );
tq_check( 'stages verified /7', array( 1, 7 ), array( $r[0]['stages_verified'], $r[0]['stages_total'] ) );
tq_check( 'waiting = ready + replied steps (clarify not)', 2, $r[0]['waiting'] );
tq_check( 'unread and badges', array( 4, 2, 5 ), array( $r[0]['unread'], $r[0]['badges'], $r[0]['badges_total'] ) );
tq_check( 'badges capped at 5', 5, $r[1]['badges'] );
tq_check( 'last activity', array( '2027-01-02 09:00:00', '' ), array( $r[0]['last_activity'], $r[1]['last_activity'] ) );
tq_check( 'a learner with no work: zeros', array( 0, 0, 0, 0 ), array( $r[1]['steps_verified'], $r[1]['activities_verified'], $r[1]['stages_verified'], $r[1]['waiting'] ) );
tq_check( 'initials', array( 'A', 'B', 'Z', '?' ), array( $r[0]['initial'], $r[1]['initial'], $r[2]['initial'], B::initial( '  ' ) ) );
tq_check( 'no marks, no e-mails in a row', false, (bool) array_intersect( array_keys( $r[0] ), array( 'email', 'user_email', 'mark', 'marks', 'score', 'grade' ) ) );
$w = B::sort_roster( $r, B::SORT_WAITING );
tq_check( 'sort by waiting: most first, then name', array( 'Amina', 'Bob', 'zoë' ), array_column( $w, 'name' ) );
$w2 = B::sort_roster( array( array( 'user_id' => 1, 'name' => 'B', 'waiting' => 0 ), array( 'user_id' => 2, 'name' => 'A', 'waiting' => 3 ), array( 'user_id' => 3, 'name' => 'C', 'waiting' => 3 ) ), B::SORT_WAITING );
tq_check( 'sort by waiting with ties', array( 'A', 'C', 'B' ), array_column( $w2, 'name' ) );

echo '--- Menus (0.12.0)' . PHP_EOL;
$labels = array( 'badges' => 'My badges', 'messages' => 'Messages', 'live' => 'Live Classes' );
$on     = M::menu( array(), array( 'badges' => '#tq-badges' ), $labels );
$off    = M::menu( array(), array(), $labels );
$find   = function ( $menu, $key ) {
	foreach ( $menu['main'] as $e ) {
		if ( $key === $e['key'] ) {
			return $e;
		}
	}
	return null;
};
tq_check( 'learner: My badges is our link when on', array( 'ours', '#tq-badges' ), array( $find( $on, 'my-badges' )['kind'], $find( $on, 'my-badges' )['url'] ) );
tq_check( 'learner: My badges is "soon" when off (as 0.11.0)', 'soon', $find( $off, 'my-badges' )['kind'] );
$tl     = array( 'overview' => 'Class overview', 'learners' => 'My learners', 'badges' => 'Thinking badges' );
$t_on   = M::teacher( array(), array( 'overview' => '#tq-teacher', 'learners' => '#tq-t-learners', 'badges' => '#tq-t-badges' ), $tl );
$t_off  = M::teacher( array(), array( 'overview' => '#tq-teacher' ), $tl );
$t_lock = M::teacher( array(), array( 'overview' => '#tq-teacher', 'learners' => '#tq-t-learners', 'badges' => '#tq-t-badges' ), $tl, true );
$tfind  = function ( $groups, $key ) {
	foreach ( $groups as $g ) {
		foreach ( $g['entries'] as $e ) {
			if ( $key === $e['key'] ) {
				return array( $g['key'], $e['kind'], $e['url'] );
			}
		}
	}
	return null;
};
tq_check( 'teacher: My learners under Classroom', array( 'classroom', 'ours', '#tq-t-learners' ), $tfind( $t_on, 'learners' ) );
tq_check( 'teacher: Thinking badges under Assessment', array( 'assessment', 'ours', '#tq-t-badges' ), $tfind( $t_on, 'badges' ) );
tq_check( 'teacher off: both "soon" (as 0.11.0)', array( 'soon', 'soon' ), array( $tfind( $t_off, 'learners' )[1], $tfind( $t_off, 'badges' )[1] ) );
tq_check( 'teacher locked: both disabled', array( 'disabled', 'disabled' ), array( $tfind( $t_lock, 'learners' )[1], $tfind( $t_lock, 'badges' )[1] ) );

echo '--- Strings: teacher help never in learner strings' . PHP_EOL;
$learner = json_encode( BadgeStrings::learner() );
$leak    = 0;
foreach ( array_merge( array_values( BadgeStrings::look_for() ), array_values( BadgeStrings::evidence() ) ) as $text ) {
	$leak += false !== strpos( $learner, json_encode( $text ) ) || false !== strpos( $learner, substr( json_encode( $text ), 1, -1 ) ) ? 1 : 0;
}
tq_check( 'no "Look for" or evidence text in the learner strings', 0, $leak );
tq_check( 'learner strings have no lookFor / evidenceOf keys', array( false, false ), array( isset( BadgeStrings::learner()['lookFor'] ), isset( BadgeStrings::learner()['evidenceOf'] ) ) );
tq_check( 'teacher strings carry the five help texts', array( 5, 5 ), array( count( BadgeStrings::teacher()['lookFor'] ), count( BadgeStrings::teacher()['evidenceOf'] ) ) );
tq_check( 'names for every badge, in order', B::KEYS, array_keys( BadgeStrings::names() ) );
tq_check( 'kids wording', array( 'You earned', 'Not yet', 'Your teacher wrote' ), array( BadgeStrings::learner()['youEarned'], BadgeStrings::learner()['notYet'], BadgeStrings::learner()['teacherWrote'] ) );
$all = strtolower( json_encode( BadgeStrings::learner() ) . json_encode( BadgeStrings::teacher() ) );
tq_check( 'no points, ranking or leaderboard words', array( false, false, false ), array( false !== strpos( $all, 'point' ), false !== strpos( $all, 'rank' ), false !== strpos( $all, 'leaderboard' ) ) );

echo '--- Diamonds' . PHP_EOL;
$svg = BadgeArt::svg( 'detective', 96, 'Evidence Detective badge, earned 3 January 2027' );
tq_check( 'labelled diamond: role img and the accessible name', true, false !== strpos( $svg, 'role="img" aria-label="Evidence Detective badge, earned 3 January 2027"' ) && false !== strpos( $svg, 'width="96"' ) );
tq_check( 'decorative diamond is hidden', true, false !== strpos( BadgeArt::svg( 'planner', 48 ), 'aria-hidden="true"' ) );
tq_check( 'five colours: blue, green, orange, purple, pink', array( '#3B82F6', '#22C55E', '#F97316', '#A855F7', '#EC4899' ), array_map( function ( $c ) {
	return $c[0];
}, array_values( BadgeArt::COLOURS ) ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
