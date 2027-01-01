<?php
/**
 * 0.13.0: the chapter examination ("Level-Up Challenge"), pure rules (no WordPress calls).
 *
 * - Which version of each slot an attempt gets (the pilot's rule).
 * - Cleaning a learner's answer, automatic marks for choice questions, the teacher's marks for
 *   written questions ("5,4,3": three criteria, 0..5 each) and the comment rule.
 * - The statuses of an attempt and of a learner in the teacher's list.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamRules {

	const SLOTS    = 10;
	const VERSIONS = 3;

	const DRAFT     = 'draft';
	const SUBMITTED = 'submitted';
	const RELEASED  = 'released';

	/** Pass mark (the private file's threshold, checked by PrivateContentValidator). */
	const THRESHOLD = 70;

	const ANSWER_MAX  = 1500;
	const COMMENT_MAX = 1000;
	const CRITERIA    = 3;
	const MARK_MAX    = 5;

	/* Teacher list statuses. */
	const L_LOCKED    = 'locked';
	const L_READY     = 'ready';
	const L_PROGRESS  = 'in_progress';
	const L_WAITING   = 'waiting';
	const L_RELEASED  = 'released';

	/**
	 * Versions of the 10 slots for attempt number $n (0 = first attempt): slot i (0-based) gets
	 * (n + i) mod 3 while n < 3, otherwise a random version per slot.
	 *
	 * @param int           $n    Attempt number counted from 0.
	 * @param callable|null $rand Random 0..2 (tests); null = random_int.
	 * @return string Ten digits, slot 1 first.
	 */
	public static function variants( $n, $rand = null ) {
		$n   = max( 0, (int) $n );
		$out = '';
		for ( $i = 0; $i < self::SLOTS; $i++ ) {
			if ( $n < self::VERSIONS ) {
				$out .= (string) ( ( $n + $i ) % self::VERSIONS );
			} else {
				$v    = null !== $rand ? (int) call_user_func( $rand ) : random_int( 0, self::VERSIONS - 1 );
				$out .= (string) ( ( $v % self::VERSIONS + self::VERSIONS ) % self::VERSIONS );
			}
		}
		return $out;
	}

	/**
	 * Version of one slot (1-based) in a variants string.
	 *
	 * @param string $variants Variants.
	 * @param int    $slot     Slot 1..10.
	 * @return int 0..2
	 */
	public static function variant_of( $variants, $slot ) {
		$c = substr( (string) $variants, (int) $slot - 1, 1 );
		return ( '' !== $c && ctype_digit( $c ) ) ? min( self::VERSIONS - 1, (int) $c ) : 0;
	}

	/**
	 * @param mixed $variants Variants.
	 * @return bool
	 */
	public static function variants_ok( $variants ) {
		return is_string( $variants ) && 1 === preg_match( '/^[0-2]{10}$/', $variants );
	}

	/**
	 * @param string $kind Kind.
	 * @return bool
	 */
	public static function is_choice( $kind ) {
		return in_array( (string) $kind, array( 'mc', 'prediction', 'debug' ), true );
	}

	/**
	 * @param mixed $slot Slot.
	 * @return bool
	 */
	public static function slot_ok( $slot ) {
		return is_int( $slot ) && $slot >= 1 && $slot <= self::SLOTS;
	}

	/**
	 * A learner's answer as stored: the option number as a string for choice questions, plain
	 * text (at most ANSWER_MAX characters) for written ones. '' = cleared (unanswered).
	 *
	 * @param array $question Question (kind, options).
	 * @param mixed $raw      Raw answer.
	 * @return string|null Null = not valid.
	 */
	public static function clean_answer( $question, $raw ) {
		$kind = isset( $question['kind'] ) ? (string) $question['kind'] : '';
		if ( self::is_choice( $kind ) ) {
			if ( '' === $raw || null === $raw ) {
				return '';
			}
			if ( is_int( $raw ) || ( is_string( $raw ) && ctype_digit( $raw ) ) ) {
				$i     = (int) $raw;
				$count = isset( $question['options'] ) && is_array( $question['options'] ) ? count( $question['options'] ) : 0;
				return ( $i >= 0 && $i < $count ) ? (string) $i : null;
			}
			return null;
		}
		if ( 'writing' !== $kind || ! is_string( $raw ) ) {
			return null;
		}
		$text = preg_replace( '/<[^>]*>/', '', $raw );
		$text = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		$text = preg_replace( '/[^\P{C}\n\t]/u', '', $text );
		$text = trim( (string) $text );
		return self::length( $text ) > self::ANSWER_MAX ? null : $text;
	}

	/**
	 * @param string $text Text.
	 * @return int Characters.
	 */
	public static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( (string) $text, 'UTF-8' ) : strlen( (string) $text );
	}

	/**
	 * Automatic marks of a choice answer (0 when wrong or unanswered).
	 *
	 * @param array  $question Full question (pts, a).
	 * @param string $answer   Stored answer.
	 * @return int
	 */
	public static function auto_points( $question, $answer ) {
		if ( ! self::is_choice( isset( $question['kind'] ) ? $question['kind'] : '' ) || '' === (string) $answer || ! ctype_digit( (string) $answer ) ) {
			return 0;
		}
		return ( isset( $question['a'] ) && (int) $question['a'] === (int) $answer ) ? (int) $question['pts'] : 0;
	}

	/**
	 * Slot numbers without an answer.
	 *
	 * @param array<int, string> $answers Slot => stored answer.
	 * @return int[]
	 */
	public static function unanswered( $answers ) {
		$out = array();
		for ( $slot = 1; $slot <= self::SLOTS; $slot++ ) {
			if ( ! isset( $answers[ $slot ] ) || '' === trim( (string) $answers[ $slot ] ) ) {
				$out[] = $slot;
			}
		}
		return $out;
	}

	/**
	 * Teacher's marks of a written answer: three whole numbers 0..5.
	 *
	 * @param mixed $marks List from the request.
	 * @return string|null "5,4,3", '' when none given, null when not valid.
	 */
	public static function clean_marks( $marks ) {
		if ( null === $marks || ( is_array( $marks ) && ! $marks ) ) {
			return '';
		}
		if ( ! is_array( $marks ) || self::CRITERIA !== count( $marks ) ) {
			return null;
		}
		$out = array();
		foreach ( array_values( $marks ) as $m ) {
			if ( ! ( is_int( $m ) || ( is_string( $m ) && ctype_digit( $m ) ) ) ) {
				return null;
			}
			$m = (int) $m;
			if ( $m < 0 || $m > self::MARK_MAX ) {
				return null;
			}
			$out[] = $m;
		}
		return implode( ',', $out );
	}

	/**
	 * @param string|null $marks Stored marks.
	 * @return int[]|null Three numbers, or null.
	 */
	public static function parse_marks( $marks ) {
		if ( ! is_string( $marks ) || 1 !== preg_match( '/^[0-5],[0-5],[0-5]$/', $marks ) ) {
			return null;
		}
		return array_map( 'intval', explode( ',', $marks ) );
	}

	/**
	 * Written points from stored marks (0 when none).
	 *
	 * @param string|null $marks Stored marks.
	 * @return int
	 */
	public static function written_points( $marks ) {
		$m = self::parse_marks( $marks );
		return $m ? array_sum( $m ) : 0;
	}

	/**
	 * A teacher comment as stored (plain text), or null when too long.
	 *
	 * @param mixed $raw Raw comment.
	 * @return string|null
	 */
	public static function clean_comment( $raw ) {
		if ( null === $raw ) {
			return '';
		}
		if ( ! is_string( $raw ) ) {
			return null;
		}
		$text = preg_replace( '/<[^>]*>/', '', $raw );
		$text = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		$text = preg_replace( '/[^\P{C}\n\t]/u', '', $text );
		$text = trim( (string) $text );
		return self::length( $text ) > self::COMMENT_MAX ? null : $text;
	}

	/**
	 * Written slots that may not be released yet: marks missing or comment empty.
	 *
	 * @param array<int, array> $written Slot => array( 'marks' => string|null, 'comment' => string|null ).
	 * @return int[]
	 */
	public static function release_missing( $written ) {
		$out = array();
		foreach ( (array) $written as $slot => $w ) {
			$ok = null !== self::parse_marks( isset( $w['marks'] ) ? $w['marks'] : null );
			$c  = isset( $w['comment'] ) ? trim( (string) $w['comment'] ) : '';
			if ( ! $ok || '' === $c || self::length( $c ) > self::COMMENT_MAX ) {
				$out[] = (int) $slot;
			}
		}
		return $out;
	}

	/**
	 * @param int $total Total.
	 * @return bool
	 */
	public static function passed( $total ) {
		return (int) $total >= self::THRESHOLD;
	}

	/**
	 * A learner's status in the teacher's list.
	 *
	 * @param bool       $unlocked 9 steps and 7 stages verified.
	 * @param array|null $latest   Latest attempt (status) or null.
	 * @return string
	 */
	public static function list_status( $unlocked, $latest ) {
		if ( $latest ) {
			$map = array(
				self::DRAFT     => self::L_PROGRESS,
				self::SUBMITTED => self::L_WAITING,
				self::RELEASED  => self::L_RELEASED,
			);
			$s = isset( $latest['status'] ) ? (string) $latest['status'] : '';
			if ( isset( $map[ $s ] ) ) {
				return $map[ $s ];
			}
		}
		return $unlocked ? self::L_READY : self::L_LOCKED;
	}

	/**
	 * Teacher list order: waiting first (oldest submission first), then by name.
	 *
	 * @param array[] $rows Rows: status, since, name, user_id.
	 * @return array[]
	 */
	public static function sort_list( $rows ) {
		$rows = array_values( (array) $rows );
		usort(
			$rows,
			static function ( $a, $b ) {
				$wa = self::L_WAITING === $a['status'];
				$wb = self::L_WAITING === $b['status'];
				if ( $wa !== $wb ) {
					return $wa ? -1 : 1;
				}
				if ( $wa && (string) $a['since'] !== (string) $b['since'] ) {
					return strcmp( (string) $a['since'], (string) $b['since'] );
				}
				$c = strcasecmp( (string) $a['name'], (string) $b['name'] );
				return 0 !== $c ? $c : (int) $a['user_id'] - (int) $b['user_id'];
			}
		);
		return $rows;
	}

	/**
	 * May the learner begin a new attempt after these attempts? (None yet, or the latest was
	 * released and not passed.) An open attempt is returned, not a new one.
	 *
	 * @param array[] $attempts The learner's attempts in the chapter, any order.
	 * @return bool
	 */
	public static function may_start( $attempts ) {
		$latest = self::latest( $attempts );
		if ( ! $latest ) {
			return true;
		}
		foreach ( (array) $attempts as $a ) {
			if ( self::RELEASED === (string) $a['status'] && ! empty( $a['passed'] ) ) {
				return false; // Passed once: the next step is Chapter 2.
			}
		}
		return self::RELEASED === (string) $latest['status'];
	}

	/**
	 * The attempt with the highest number (or id).
	 *
	 * @param array[] $attempts Attempts.
	 * @return array|null
	 */
	public static function latest( $attempts ) {
		$best = null;
		foreach ( (array) $attempts as $a ) {
			if ( null === $best || (int) $a['number'] > (int) $best['number'] || ( (int) $a['number'] === (int) $best['number'] && (int) $a['id'] > (int) $best['id'] ) ) {
				$best = $a;
			}
		}
		return $best;
	}

	/**
	 * Has any attempt been released (the teacher-marked written answers exist)?
	 *
	 * @param array[] $attempts Attempts.
	 * @return bool
	 */
	public static function any_released( $attempts ) {
		foreach ( (array) $attempts as $a ) {
			if ( self::RELEASED === (string) $a['status'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Has any released attempt passed?
	 *
	 * @param array[] $attempts Attempts.
	 * @return bool
	 */
	public static function any_passed( $attempts ) {
		foreach ( (array) $attempts as $a ) {
			if ( self::RELEASED === (string) $a['status'] && ! empty( $a['passed'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Best released total (null when none).
	 *
	 * @param array[] $attempts Attempts.
	 * @return int|null
	 */
	public static function best_total( $attempts ) {
		$best = null;
		foreach ( (array) $attempts as $a ) {
			if ( self::RELEASED === (string) $a['status'] && null !== $a['total'] ) {
				$best = null === $best ? (int) $a['total'] : max( $best, (int) $a['total'] );
			}
		}
		return $best;
	}
}
