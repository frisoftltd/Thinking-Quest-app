<?php
/**
 * 0.9.0: step reviews, read side. Loads review rows and replies for items and turns them into
 * step states (StepRules) for the learner's own screens, the teacher queue and Home.
 *
 * Step reviews are on only when the "New Home dashboard" setting is on and the schema is 14.
 * Setting off = 0.7.1 item-level review, unchanged.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Data\ReplyRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class StepService {

	/**
	 * @return bool
	 */
	public static function active() {
		return Migrator::steps_ready() && Settings::home_dashboard();
	}

	/**
	 * Review rows and replies of items.
	 *
	 * @param int[] $item_ids Item ids.
	 * @return array{reviews: array<int, array[]>, replies: array<int, array[]>}
	 */
	public static function load( $item_ids ) {
		$ids = array_values( array_filter( array_map( 'intval', (array) $item_ids ) ) );
		return array(
			'reviews' => $ids ? ( new ReviewRepository() )->history( $ids ) : array(),
			'replies' => $ids ? ( new ReplyRepository() )->for_items( $ids ) : array(),
		);
	}

	/**
	 * @param array $item Item (id, item_key, status, current_submission_id; has_saved optional).
	 * @param array $data load() result.
	 * @return array<string, string>
	 */
	public static function states( $item, $data ) {
		$id = (int) $item['id'];
		return StepRules::states(
			$item,
			isset( $data['reviews'][ $id ] ) ? $data['reviews'][ $id ] : array(),
			isset( $data['replies'][ $id ] ) ? $data['replies'][ $id ] : array()
		);
	}

	/**
	 * The steps as the item's OWNER sees them: state, the teacher's latest comment on that step
	 * and, while a question is open, the question and the learner's replies. Comments are the
	 * teacher's own typed text (never private content); never who reviewed.
	 *
	 * @param array $item Item.
	 * @param array $data load() result.
	 * @return array<string, array>
	 */
	public static function learner_steps( $item, $data ) {
		$id      = (int) $item['id'];
		$reviews = isset( $data['reviews'][ $id ] ) ? $data['reviews'][ $id ] : array();
		$replies = isset( $data['replies'][ $id ] ) ? $data['replies'][ $id ] : array();
		$states  = StepRules::states( $item, $reviews, $replies );
		$out     = array();
		foreach ( $states as $step => $state ) {
			$latest = null;
			foreach ( $reviews as $row ) {
				if ( $step === $row['step'] ) {
					$latest = $row;
				}
			}
			$entry = array(
				'state'    => $state,
				'comment'  => $latest ? (string) $latest['comment'] : '',
				'decision' => $latest ? (string) $latest['decision'] : '',
				'at'       => $latest ? WorkService::iso( $latest['created_at'] ) : null,
				'question' => '',
				'replies'  => array(),
			);
			if ( $latest && StepRules::STORED_CLARIFY === $latest['decision'] ) {
				$entry['question'] = (string) $latest['comment'];
				foreach ( $replies as $reply ) {
					if ( (int) $reply['review_id'] === (int) $latest['id'] && $step === $reply['step'] ) {
						$entry['replies'][] = array(
							'body' => (string) $reply['body'],
							'at'   => WorkService::iso( $reply['created_at'] ),
						);
					}
				}
				$entry['review_id'] = (int) $latest['id'];
			}
			$out[ $step ] = $entry;
		}
		return $out;
	}

	/**
	 * The activity's evidence file belongs to the Test step: while the activity is sent back for
	 * other steps only, the file cannot change.
	 *
	 * @param array $item Item.
	 * @return bool
	 */
	public static function file_locked( $item ) {
		if ( ! self::active() || ! ItemRules::is_activity_key( $item['item_key'] ) || ItemRules::STATUS_REVISION !== $item['status'] ) {
			return false;
		}
		$open = StepRules::open_steps( self::states( $item, self::load( array( (int) $item['id'] ) ) ) );
		return ! in_array( StepRules::TEST, $open, true );
	}

	/**
	 * 0.9.0 progress: verified steps and stages over the items that exist (16 today).
	 *
	 * @param array<string, array> $items Items keyed by item key.
	 * @param array                $data  load() result for those items.
	 * @param array|null           $exam  0.13.0: null = no examination (16); else
	 *                                    array( 'released' => bool ) (18).
	 * @return array{verified: int, total: int}
	 */
	public static function progress( $items, $data, $exam = null ) {
		$states = array();
		foreach ( (array) $items as $key => $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$states[ (string) $key ] = self::states( $item, $data );
			}
		}
		if ( is_array( $exam ) ) {
			$states = array_merge( $states, StepRules::exam_states( ! empty( $exam['released'] ) ) );
		}
		return array(
			'verified' => StepRules::verified( $states, is_array( $exam ) ),
			'total'    => StepRules::total( is_array( $exam ) ),
		);
	}

	/**
	 * 0.13.0: step states of a learner's items keyed by item key (for the exam lock and
	 * eligibility).
	 *
	 * @param array<string, array> $items Items keyed by item key.
	 * @param array                $data  load() result for those items.
	 * @return array<string, array<string, string>>
	 */
	public static function all_states( $items, $data ) {
		$states = array();
		foreach ( (array) $items as $key => $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$states[ (string) $key ] = self::states( $item, $data );
			}
		}
		return $states;
	}
}
