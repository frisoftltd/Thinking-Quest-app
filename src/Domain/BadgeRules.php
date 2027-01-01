<?php
/**
 * 0.12.0: rules for thinking badges and the My learners roster. Pure PHP (no WordPress), so it
 * is unit tested.
 *
 * Five badges per chapter, awarded explicitly by a teacher. Each award rests on one verified
 * project stage from the badge's evidence list, records the learner's independence and carries
 * the teacher's explanation to the learner. Badges never open or close a gate and never change
 * progress or marks. The teacher help texts ("Look for", evidence) live in BadgeStrings and are
 * only sent to teachers.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BadgeRules {

	/** The five badges, in order. */
	const KEYS = array( 'planner', 'architect', 'detective', 'solver', 'reflective' );

	/**
	 * Evidence of each badge (the guide's Evidence column): project stage keys.
	 * 1 Goal, 2 Knowledge, 3 Strategy, 4 Algorithm, 5 Experiments, 6 Final Proof, 7 Reflection.
	 */
	const EVIDENCE = array(
		'planner'    => array( 'stage-1', 'stage-2', 'stage-3' ),
		'architect'  => array( 'stage-3', 'stage-4', 'stage-6' ),
		'detective'  => array( 'stage-5' ),
		'solver'     => array( 'stage-5', 'stage-6' ),
		'reflective' => array( 'stage-7' ),
	);

	const INDEPENDENT = 'independent';
	const GUIDED      = 'guided';

	const EVIDENCE_STAGE = 'project_stage';

	const EXPLAIN_MIN = 20;
	const EXPLAIN_MAX = 500;
	const REASON_MAX  = 300;

	/** Chapters shown in "My history". */
	const HISTORY_CHAPTERS = 6;

	/** Roster: "N of 16" = 9 activity steps + 7 project stages. */
	const SORT_NAME    = 'name';
	const SORT_WAITING = 'waiting';

	/**
	 * @param mixed $key Badge key.
	 * @return bool
	 */
	public static function is_badge( $key ) {
		return is_string( $key ) && in_array( $key, self::KEYS, true );
	}

	/**
	 * @return string[]
	 */
	public static function independence() {
		return array( self::INDEPENDENT, self::GUIDED );
	}

	/**
	 * Stage keys that can be evidence for a badge.
	 *
	 * @param string $badge Badge.
	 * @return string[]
	 */
	public static function evidence_keys( $badge ) {
		return isset( self::EVIDENCE[ $badge ] ) ? self::EVIDENCE[ $badge ] : array();
	}

	/**
	 * Characters of a text, counted like the browser (code points).
	 *
	 * @param string $text Text.
	 * @return int
	 */
	public static function length( $text ) {
		$text = (string) $text;
		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * Cleans a teacher text: line breaks normalised, control characters removed, ends trimmed,
	 * at most two line breaks in a row. Not cut: a text over the limit is refused.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	public static function clean( $text ) {
		if ( ! is_string( $text ) ) {
			return '';
		}
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text );
		$text = trim( $text );
		return (string) preg_replace( "/\n{3,}/", "\n\n", $text );
	}

	/**
	 * Checks an award request (already cleaned texts). Returns the fields that are wrong.
	 *
	 * @param array $in badge, independence, evidence_key, explanation, request_id.
	 * @return string[]
	 */
	public static function award_errors( $in ) {
		$fields = array();
		$badge  = isset( $in['badge'] ) ? $in['badge'] : null;
		if ( ! self::is_badge( $badge ) ) {
			$fields[] = 'badge';
		}
		if ( ! isset( $in['independence'] ) || ! in_array( $in['independence'], self::independence(), true ) ) {
			$fields[] = 'independence';
		}
		$key = isset( $in['evidence_key'] ) ? $in['evidence_key'] : null;
		if ( ! is_string( $key ) || ! self::is_badge( $badge ) || ! in_array( $key, self::evidence_keys( $badge ), true ) ) {
			$fields[] = 'evidence';
		}
		$text = isset( $in['explanation'] ) && is_string( $in['explanation'] ) ? $in['explanation'] : '';
		$len  = self::length( $text );
		if ( $len < self::EXPLAIN_MIN || $len > self::EXPLAIN_MAX ) {
			$fields[] = 'explanation';
		}
		if ( ! isset( $in['request_id'] ) || ! is_string( $in['request_id'] ) || 1 !== preg_match( '/^[A-Za-z0-9-]{8,40}$/', $in['request_id'] ) ) {
			$fields[] = 'request_id';
		}
		return $fields;
	}

	/**
	 * Checks a revoke reason (cleaned): 1..300 characters.
	 *
	 * @param string $reason Reason.
	 * @return bool
	 */
	public static function reason_ok( $reason ) {
		$len = self::length( (string) $reason );
		return $len >= 1 && $len <= self::REASON_MAX;
	}

	/**
	 * Who may revoke: the teacher who awarded it, or an administrator with private access.
	 *
	 * @param array $award          Award row.
	 * @param int   $user_id        Current user.
	 * @param bool  $private_access Current user has private access (administrator).
	 * @return bool
	 */
	public static function may_revoke( $award, $user_id, $private_access ) {
		return (int) $user_id > 0 && ( (int) $award['awarded_by'] === (int) $user_id || (bool) $private_access );
	}

	/**
	 * Active (not revoked) awards keyed by badge, in badge order. When two rows are active for
	 * one badge (two requests at once), the first one counts.
	 *
	 * @param array[] $rows Award rows of one learner and chapter.
	 * @return array<string, array> badge => row
	 */
	public static function active_by_badge( $rows ) {
		$out = array();
		foreach ( (array) $rows as $row ) {
			if ( ! empty( $row['revoked_at'] ) || ! self::is_badge( isset( $row['badge'] ) ? $row['badge'] : null ) ) {
				continue;
			}
			$b = (string) $row['badge'];
			if ( ! isset( $out[ $b ] ) || (int) $row['id'] < (int) $out[ $b ]['id'] ) {
				$out[ $b ] = $row;
			}
		}
		$sorted = array();
		foreach ( self::KEYS as $k ) {
			if ( isset( $out[ $k ] ) ) {
				$sorted[ $k ] = $out[ $k ];
			}
		}
		return $sorted;
	}

	/**
	 * "My history": one row per chapter position 1..6 with the earned count (active awards).
	 *
	 * @param array<int, int> $earned_by_position Chapter position => active awards.
	 * @param array<int, int> $started_positions  Positions where the learner has started work.
	 * @return array[] Each: position, earned, of (5), started (bool).
	 */
	public static function history( $earned_by_position, $started_positions ) {
		$out = array();
		for ( $p = 1; $p <= self::HISTORY_CHAPTERS; $p++ ) {
			$earned = isset( $earned_by_position[ $p ] ) ? min( count( self::KEYS ), max( 0, (int) $earned_by_position[ $p ] ) ) : 0;
			$out[]  = array(
				'position' => $p,
				'earned'   => $earned,
				'of'       => count( self::KEYS ),
				'started'  => $earned > 0 || in_array( $p, array_map( 'intval', (array) $started_positions ), true ),
			);
		}
		return $out;
	}

	/**
	 * One roster row per learner.
	 *
	 * @param array<int, string> $learners      id => name.
	 * @param array[]            $items         TeacherQueue::items() result (with 'states').
	 * @param string[]           $activity_keys Activity keys.
	 * @param string[]           $stage_keys    Stage keys.
	 * @param array<int, int>    $unread        Learner id => unread messages for the teacher.
	 * @param array<int, int>    $badges        Learner id => active badges in the chapter.
	 * @param array<int, string> $last          Learner id => last activity (UTC MySQL time).
	 * @return array[]
	 */
	public static function roster( $learners, $items, $activity_keys, $stage_keys, $unread, $badges, $last ) {
		$by = array();
		foreach ( (array) $items as $entry ) {
			$by[ (int) $entry['user_id'] ][ (string) $entry['key'] ] = $entry;
		}
		$steps_total = 0;
		foreach ( $activity_keys as $key ) {
			$steps_total += count( StepRules::steps_for( $key ) );
		}
		$steps_total += count( $stage_keys );
		$out = array();
		foreach ( (array) $learners as $uid => $name ) {
			$uid     = (int) $uid;
			$mine    = isset( $by[ $uid ] ) ? $by[ $uid ] : array();
			$steps   = 0;
			$acts    = 0;
			$stages  = 0;
			$waiting = 0;
			foreach ( $mine as $key => $entry ) {
				$is_act = in_array( $key, $activity_keys, true );
				$is_stg = in_array( $key, $stage_keys, true );
				if ( ! $is_act && ! $is_stg ) {
					continue;
				}
				foreach ( (array) $entry['states'] as $state ) {
					if ( StepRules::S_VERIFIED === $state ) {
						$steps++;
					}
					if ( StepRules::S_READY === $state || StepRules::S_REPLIED === $state ) {
						$waiting++;
					}
				}
				$verified = ItemRules::STATUS_VERIFIED === (string) $entry['item']['status'];
				$acts    += $is_act && $verified ? 1 : 0;
				$stages  += $is_stg && $verified ? 1 : 0;
			}
			$out[] = array(
				'user_id'             => $uid,
				'name'                => (string) $name,
				'initial'             => self::initial( (string) $name ),
				'steps_verified'      => min( $steps, $steps_total ),
				'steps_total'         => $steps_total,
				'activities_verified' => $acts,
				'activities_total'    => count( $activity_keys ),
				'stages_verified'     => $stages,
				'stages_total'        => count( $stage_keys ),
				'waiting'             => $waiting,
				'unread'              => isset( $unread[ $uid ] ) ? max( 0, (int) $unread[ $uid ] ) : 0,
				'badges'              => isset( $badges[ $uid ] ) ? min( count( self::KEYS ), max( 0, (int) $badges[ $uid ] ) ) : 0,
				'badges_total'        => count( self::KEYS ),
				'last_activity'       => isset( $last[ $uid ] ) ? (string) $last[ $uid ] : '',
			);
		}
		return self::sort_roster( $out, self::SORT_NAME );
	}

	/**
	 * Sorts roster rows: by name (default), or by waiting items (most first, then name).
	 *
	 * @param array[] $rows Rows.
	 * @param string  $by   SORT_NAME or SORT_WAITING.
	 * @return array[]
	 */
	public static function sort_roster( $rows, $by ) {
		$rows = array_values( (array) $rows );
		usort(
			$rows,
			static function ( $a, $b ) use ( $by ) {
				if ( self::SORT_WAITING === $by && (int) $a['waiting'] !== (int) $b['waiting'] ) {
					return (int) $b['waiting'] - (int) $a['waiting'];
				}
				$c = strcasecmp( (string) $a['name'], (string) $b['name'] );
				return 0 !== $c ? $c : (int) $a['user_id'] - (int) $b['user_id'];
			}
		);
		return $rows;
	}

	/**
	 * First letter of a name, upper case ('?' when none).
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function initial( $name ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			return '?';
		}
		$first = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1, 'UTF-8' ) : substr( $name, 0, 1 );
		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first, 'UTF-8' ) : strtoupper( $first );
	}

	/**
	 * 0.14.1: how many of the listed learners hold at least one active (not revoked) badge
	 * (Class overview "Badges awarded").
	 *
	 * @param int[]   $learner_ids Learners (the My learners roster).
	 * @param array[] $awards      Award rows of the chapter (any learner).
	 * @return int
	 */
	public static function badged_count( $learner_ids, $awards ) {
		$wanted = array_flip( array_map( 'intval', (array) $learner_ids ) );
		$by     = array();
		foreach ( (array) $awards as $a ) {
			$id = isset( $a['learner_id'] ) ? (int) $a['learner_id'] : 0;
			if ( isset( $wanted[ $id ] ) ) {
				$by[ $id ][] = $a;
			}
		}
		$n = 0;
		foreach ( $by as $list ) {
			$n += self::active_by_badge( $list ) ? 1 : 0;
		}
		return $n;
	}
}
