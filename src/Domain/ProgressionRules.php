<?php
/**
 * 0.13.0: advancement to the next chapter (pure, no WordPress).
 *
 * Eligible = the 9 activity steps and the 7 project stages verified, and a released examination
 * attempt that passed. No badge condition. Progress (18 items) and the pass stay separate.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProgressionRules {

	/**
	 * Are the 9 activity steps and 7 project stages verified?
	 *
	 * @param array<string, array<string, string>> $states item key => step => state.
	 * @return bool
	 */
	public static function practical_done( $states ) {
		foreach ( StepRules::ITEMS as $row ) {
			if ( ! $row['exists'] ) {
				continue;
			}
			if ( ! isset( $states[ $row['item'] ][ $row['step'] ] ) || StepRules::S_VERIFIED !== $states[ $row['item'] ][ $row['step'] ] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * What is still outstanding before the examination opens (counts only).
	 *
	 * @param array<string, array<string, string>> $states item key => step => state.
	 * @return array{steps: int, steps_total: int, stages: int, stages_total: int}
	 */
	public static function outstanding( $states ) {
		$out = array( 'steps' => 0, 'steps_total' => 0, 'stages' => 0, 'stages_total' => 0 );
		foreach ( StepRules::ITEMS as $row ) {
			if ( ! $row['exists'] ) {
				continue;
			}
			$kind = StepRules::STAGE === $row['step'] ? 'stages' : 'steps';
			++$out[ $kind . '_total' ];
			if ( ! isset( $states[ $row['item'] ][ $row['step'] ] ) || StepRules::S_VERIFIED !== $states[ $row['item'] ][ $row['step'] ] ) {
				++$out[ $kind ];
			}
		}
		return $out;
	}

	/**
	 * Eligible for the next chapter.
	 *
	 * @param array<string, array<string, string>> $states   item key => step => state.
	 * @param array[]                              $attempts The learner's attempts in the chapter.
	 * @return bool
	 */
	public static function eligible( $states, $attempts ) {
		return self::practical_done( $states ) && ExamRules::any_passed( $attempts );
	}

	/**
	 * 0.14.1: how many of the listed learners are eligible (Class overview ring).
	 *
	 * @param int[]                $learner_ids Learners (the My learners roster).
	 * @param array<int, array>    $states      learner id => item key => step => state.
	 * @param array<int, array[]>  $attempts    learner id => attempts.
	 * @return int
	 */
	public static function eligible_count( $learner_ids, $states, $attempts ) {
		$n = 0;
		foreach ( (array) $learner_ids as $id ) {
			$id = (int) $id;
			if ( self::eligible( isset( $states[ $id ] ) ? (array) $states[ $id ] : array(), isset( $attempts[ $id ] ) ? (array) $attempts[ $id ] : array() ) ) {
				++$n;
			}
		}
		return $n;
	}
}
