<?php
/**
 * 0.15.0: Activity 2 (flow "turns") rules shared by saving, submitting and teacher review.
 * Plain PHP, no WordPress calls. activity3.js has the same functions with the same test cases.
 *
 * - Automatic matching: each test's saved prediction p[i] is compared with its observation t[i].
 *   Both must be one of the four directions; two blanks never match. A match only means the two
 *   entries agree: it never grades, scores or verifies anything.
 * - The old manual "match" answer of Activity 2 is kept as stored and never used: a new value
 *   sent by a browser is ignored.
 * - Prediction lock: once any observation t[] is saved, the filled predictions p[] and their
 *   reasons why[] stay as they are (empty ones can still be filled), unless the teacher asked
 *   for changes on the Predict step.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ActivityV3Rules {

	const TRIALS = 3;

	const WAITING     = 'waiting';
	const MATCHED     = 'matched';
	const NOT_MATCHED = 'not_matched';

	/**
	 * A direction as its id (n, e, s, w), from an id, a letter, a name or a label such as
	 * "→ East". Anything else is ''.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function direction( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$text = strtolower( trim( preg_replace( '/[^A-Za-z]+/', ' ', $value ) ) );
		$map  = array(
			'n'     => 'n',
			'north' => 'n',
			'e'     => 'e',
			'east'  => 'e',
			's'     => 's',
			'south' => 's',
			'w'     => 'w',
			'west'  => 'w',
		);
		return isset( $map[ $text ] ) ? $map[ $text ] : '';
	}

	/**
	 * Each test's status and the counts.
	 *
	 * @param mixed $p Saved predictions.
	 * @param mixed $t Recorded observations.
	 * @return array{status: string[], recorded: int, matched: int, total: int}
	 */
	public static function turn_results( $p, $t ) {
		$out = array(
			'status'   => array(),
			'recorded' => 0,
			'matched'  => 0,
			'total'    => self::TRIALS,
		);
		for ( $i = 0; $i < self::TRIALS; $i++ ) {
			$a = self::direction( is_array( $p ) && isset( $p[ $i ] ) ? $p[ $i ] : '' );
			$b = self::direction( is_array( $t ) && isset( $t[ $i ] ) ? $t[ $i ] : '' );
			if ( '' === $a || '' === $b ) {
				$out['status'][] = self::WAITING;
				continue;
			}
			++$out['recorded'];
			if ( $a === $b ) {
				++$out['matched'];
				$out['status'][] = self::MATCHED;
			} else {
				$out['status'][] = self::NOT_MATCHED;
			}
		}
		return $out;
	}

	/**
	 * Has any observation been saved?
	 *
	 * @param mixed $stored Stored turns draft.
	 * @return bool
	 */
	public static function observed( $stored ) {
		if ( ! is_array( $stored ) || ! isset( $stored['t'] ) || ! is_array( $stored['t'] ) ) {
			return false;
		}
		foreach ( $stored['t'] as $one ) {
			if ( is_string( $one ) && '' !== $one ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The value to save for Activity 2: the stored manual match, and the locked predictions.
	 *
	 * @param array      $value  Validated turns value.
	 * @param array|null $stored Stored turns draft (format 3) or null.
	 * @param bool       $open   The teacher asked for changes on the Predict step.
	 * @return array
	 */
	public static function keep_turns( $value, $stored, $open ) {
		$stored         = is_array( $stored ) ? $stored : array();
		$value['match'] = isset( $stored['match'] ) && is_string( $stored['match'] ) ? $stored['match'] : '';
		if ( $open || ! self::observed( $stored ) ) {
			return $value;
		}
		for ( $i = 0; $i < self::TRIALS; $i++ ) {
			$p = isset( $stored['p'][ $i ] ) && is_string( $stored['p'][ $i ] ) ? $stored['p'][ $i ] : '';
			if ( '' !== $p ) {
				$value['p'][ $i ] = $p;
			}
			$why = isset( $stored['why'][ $i ] ) && is_string( $stored['why'][ $i ] ) ? $stored['why'][ $i ] : '';
			if ( ! ResponseValidator::is_blank( $why ) ) {
				$value['why'][ $i ] = $why;
			}
		}
		return $value;
	}
}
