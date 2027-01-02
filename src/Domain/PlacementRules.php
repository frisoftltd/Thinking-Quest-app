<?php
/**
 * 0.16.0: classroom placement rules as plain PHP (no WordPress, no database), so they can be
 * unit tested.
 *
 * Five learners per turn: for each learner (in enrolment time order, then id) the target is
 *
 *     min( floor( count / 5 ), rotation_order, classroom_id )
 *
 * over the classrooms that can take a learner now: state "ready" (not draft, paused or
 * archived), an eligible teacher, and fewer than 25 learners. Counts include the placements
 * already proposed in the same preview, so a teacher's turn continues across separate batches
 * and a classroom that fell behind (paused, or joined late) catches up first.
 *
 * Active, Full and Needs teacher are derived here from the counts and the teacher, never stored.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PlacementRules {

	/** Maximum learners in one classroom, everywhere (rounds, exception, move). */
	const CAPACITY = 25;

	/** Learners per turn (the hand-over point, never a minimum class size). */
	const GROUP = 5;

	const STATE_DRAFT    = 'draft';
	const STATE_READY    = 'ready';
	const STATE_PAUSED   = 'paused';
	const STATE_ARCHIVED = 'archived';

	/** Reasons a classroom cannot take a learner now. */
	const WHY_DRAFT    = 'draft';
	const WHY_PAUSED   = 'paused';
	const WHY_ARCHIVED = 'archived';
	const WHY_TEACHER  = 'needs_teacher';
	const WHY_FULL     = 'full';

	/** Reason a learner stays unassigned in a preview. */
	const UNPLACED_NO_SEAT = 'no_seat';

	/**
	 * @return string[]
	 */
	public static function states() {
		return array( self::STATE_DRAFT, self::STATE_READY, self::STATE_PAUSED, self::STATE_ARCHIVED );
	}

	/**
	 * Why a classroom cannot take a learner now ('' = it can).
	 *
	 * @param array $room  Keys: state, staffed (bool), count (int).
	 * @return string
	 */
	public static function blocked_reason( array $room ) {
		$state = isset( $room['state'] ) ? (string) $room['state'] : '';
		if ( self::STATE_ARCHIVED === $state ) {
			return self::WHY_ARCHIVED;
		}
		if ( self::STATE_PAUSED === $state ) {
			return self::WHY_PAUSED;
		}
		if ( self::STATE_READY !== $state ) {
			return self::WHY_DRAFT;
		}
		if ( empty( $room['staffed'] ) ) {
			return self::WHY_TEACHER;
		}
		if ( (int) $room['count'] >= self::CAPACITY ) {
			return self::WHY_FULL;
		}
		return '';
	}

	/**
	 * @param array $room Keys: state, staffed, count.
	 * @return bool
	 */
	public static function accepts( array $room ) {
		return '' === self::blocked_reason( $room );
	}

	/**
	 * Derived status for display: archived, draft, needs_teacher, paused, full, active or ready.
	 * Needs teacher wins over paused and full (it needs action); an empty ready room is "ready".
	 *
	 * @param array $room Keys: state, staffed, count.
	 * @return string
	 */
	public static function status( array $room ) {
		$state = isset( $room['state'] ) ? (string) $room['state'] : '';
		$count = (int) ( $room['count'] ?? 0 );
		if ( self::STATE_ARCHIVED === $state ) {
			return 'archived';
		}
		if ( self::STATE_DRAFT === $state && $count <= 0 ) {
			return 'draft';
		}
		if ( empty( $room['staffed'] ) ) {
			return 'needs_teacher';
		}
		if ( self::STATE_PAUSED === $state ) {
			return 'paused';
		}
		if ( $count >= self::CAPACITY ) {
			return 'full';
		}
		if ( self::STATE_DRAFT === $state ) {
			return 'draft';
		}
		return $count > 0 ? 'active' : 'ready';
	}

	/**
	 * Sort key of a classroom that accepts learners.
	 *
	 * @param array $room Keys: id, rotation_order, count.
	 * @return int[]
	 */
	private static function key( array $room ) {
		return array( intdiv( (int) $room['count'], self::GROUP ), (int) $room['rotation_order'], (int) $room['id'] );
	}

	/**
	 * The classroom the next learner goes to, or null when none accepts learners.
	 *
	 * @param array[] $rooms Each: id, rotation_order, state, staffed, count.
	 * @return array|null The room.
	 */
	public static function next_room( array $rooms ) {
		$best = null;
		foreach ( $rooms as $room ) {
			if ( ! self::accepts( $room ) ) {
				continue;
			}
			if ( null === $best || self::key( $room ) < self::key( $best ) ) {
				$best = $room;
			}
		}
		return $best;
	}

	/**
	 * Learners in enrolment time order, then id.
	 *
	 * @param array<int, string> $enrolled learner id => enrolment time ('Y-m-d H:i:s', '' = unknown, sorted last).
	 * @param int[]              $only     Keep only these ids (empty = all).
	 * @return int[]
	 */
	public static function order_learners( array $enrolled, array $only = array() ) {
		$keep = $only ? array_flip( array_map( 'intval', $only ) ) : null;
		$list = array();
		foreach ( $enrolled as $id => $at ) {
			$id = (int) $id;
			if ( $id <= 0 || ( null !== $keep && ! isset( $keep[ $id ] ) ) ) {
				continue;
			}
			$list[] = array( '' === (string) $at ? '9999-12-31 23:59:59' : (string) $at, $id );
		}
		usort(
			$list,
			static function ( $a, $b ) {
				return $a[0] === $b[0] ? $a[1] <=> $b[1] : strcmp( $a[0], $b[0] );
			}
		);
		return array_map(
			static function ( $x ) {
				return $x[1];
			},
			$list
		);
	}

	/**
	 * Plans rounds of five for the learners, in the given order.
	 *
	 * @param array[] $rooms    Each: id, rotation_order, state, staffed, count.
	 * @param int[]   $learners Learner ids, already in enrolment order.
	 * @return array{placements: array<int,int>, unplaced: array<int,string>, before: array<int,int>, after: array<int,int>}
	 */
	public static function plan( array $rooms, array $learners ) {
		$before = array();
		$work   = array();
		foreach ( $rooms as $room ) {
			$id            = (int) $room['id'];
			$before[ $id ] = (int) $room['count'];
			$work[ $id ]   = $room;
		}
		$placements = array();
		$unplaced   = array();
		foreach ( $learners as $learner ) {
			$learner = (int) $learner;
			if ( isset( $placements[ $learner ] ) || isset( $unplaced[ $learner ] ) ) {
				continue; // Duplicate id: ignored.
			}
			$target = self::next_room( $work );
			if ( null === $target ) {
				$unplaced[ $learner ] = self::UNPLACED_NO_SEAT;
				continue;
			}
			$placements[ $learner ] = (int) $target['id'];
			$work[ (int) $target['id'] ]['count']++;
		}
		$after = array();
		foreach ( $work as $id => $room ) {
			$after[ $id ] = (int) $room['count'];
		}
		return array(
			'placements' => $placements,
			'unplaced'   => $unplaced,
			'before'     => $before,
			'after'      => $after,
		);
	}

	/**
	 * "Round 4 of 5 · <room> next · 4 more to reach 20": the next room, the round it is filling
	 * and how many learners complete that round. Null when no room accepts learners.
	 *
	 * @param array[] $rooms Each: id, rotation_order, state, staffed, count.
	 * @return array{room_id:int, round:int, of:int, more:int, reach:int}|null
	 */
	public static function round_info( array $rooms ) {
		$room = self::next_room( $rooms );
		if ( null === $room ) {
			return null;
		}
		$round = intdiv( (int) $room['count'], self::GROUP ) + 1;
		$reach = min( self::CAPACITY, $round * self::GROUP );
		return array(
			'room_id' => (int) $room['id'],
			'round'   => $round,
			'of'      => intdiv( self::CAPACITY, self::GROUP ),
			'more'    => $reach - (int) $room['count'],
			'reach'   => $reach,
		);
	}

	/**
	 * Open seats: seats left in the classrooms that accept learners now.
	 *
	 * @param array[] $rooms Each: state, staffed, count.
	 * @return int
	 */
	public static function open_seats( array $rooms ) {
		$seats = 0;
		foreach ( $rooms as $room ) {
			if ( self::accepts( $room ) ) {
				$seats += self::CAPACITY - (int) $room['count'];
			}
		}
		return $seats;
	}

	/**
	 * Named exception: all the learners go to one classroom, or none (the 25 limit still applies).
	 *
	 * @param array $room    Keys: state, staffed, count.
	 * @param int   $wanted  Number of learners.
	 * @return string '' = allowed, otherwise a WHY_* reason ('full' also when they do not all fit).
	 */
	public static function exception_refusal( array $room, $wanted ) {
		$why = self::blocked_reason( $room );
		if ( '' !== $why ) {
			return $why;
		}
		return (int) $room['count'] + (int) $wanted > self::CAPACITY ? self::WHY_FULL : '';
	}

	/**
	 * Seats left in one classroom (never below 0).
	 *
	 * @param array $room Keys: count.
	 * @return int
	 */
	public static function seats_left( array $room ) {
		return max( 0, self::CAPACITY - (int) $room['count'] );
	}

	/**
	 * Next free name "VR 01", "VR 02", ... not used in the course (archived names count as used).
	 *
	 * @param string[] $names Names used in the course.
	 * @return string
	 */
	public static function suggest_name( array $names ) {
		$used = array();
		foreach ( $names as $name ) {
			$used[ strtolower( trim( (string) $name ) ) ] = true;
		}
		for ( $n = 1; $n < 1000; $n++ ) {
			$candidate = sprintf( 'VR %02d', $n );
			if ( ! isset( $used[ strtolower( $candidate ) ] ) ) {
				return $candidate;
			}
		}
		return 'VR ' . ( count( $names ) + 1 );
	}

	/**
	 * Do two weekly times overlap? Only when both have a day, a start and an end ('HH:MM').
	 *
	 * @param array $a Keys: weekday, start_time, end_time (null = unknown).
	 * @param array $b Same.
	 * @return bool
	 */
	public static function times_overlap( array $a, array $b ) {
		foreach ( array( $a, $b ) as $x ) {
			if ( empty( $x['weekday'] ) || empty( $x['start_time'] ) || empty( $x['end_time'] ) ) {
				return false;
			}
		}
		if ( (int) $a['weekday'] !== (int) $b['weekday'] ) {
			return false;
		}
		return strcmp( (string) $a['start_time'], (string) $b['end_time'] ) < 0 && strcmp( (string) $b['start_time'], (string) $a['end_time'] ) < 0;
	}

	/**
	 * Valid weekly time: weekday 1 (Monday) to 7 (Sunday), times 'HH:MM', start before end.
	 * Everything empty is valid (time not known yet).
	 *
	 * @param mixed $weekday Weekday or ''.
	 * @param mixed $start   'HH:MM' or ''.
	 * @param mixed $end     'HH:MM' or ''.
	 * @return string '' = valid, otherwise 'weekday', 'start', 'end' or 'order'.
	 */
	public static function time_problem( $weekday, $start, $end ) {
		$weekday = (string) $weekday;
		$start   = (string) $start;
		$end     = (string) $end;
		if ( '' !== $weekday && ! preg_match( '/^[1-7]$/', $weekday ) ) {
			return 'weekday';
		}
		foreach ( array( 'start' => $start, 'end' => $end ) as $field => $value ) {
			if ( '' !== $value && ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ) {
				return $field;
			}
		}
		if ( '' !== $start && '' !== $end && strcmp( $start, $end ) >= 0 ) {
			return 'order';
		}
		return '';
	}

	/**
	 * Valid classroom name: 1 to 60 characters after trimming, no angle brackets.
	 *
	 * @param string $name Name.
	 * @return bool
	 */
	public static function valid_name( $name ) {
		$name = trim( (string) $name );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $name ) : strlen( $name );
		return $len >= 1 && $len <= 60 && ! preg_match( '/[<>]/', $name );
	}
}
