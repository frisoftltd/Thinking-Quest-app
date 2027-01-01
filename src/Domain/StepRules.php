<?php
/**
 * 0.9.0: step-level reviews (pure rules, no WordPress calls).
 *
 * A teacher decision applies to ONE step of an item: predict, test or check for an activity,
 * 'stage' for a project stage. A step's state comes from the latest review row that applies to
 * it (a legacy item-level row, step '', applies to every step) and from the learner's replies.
 * The item's status in tq_items is written from the step states in the same transaction as the
 * decision, so every older reader (activity list, Home, sequential unlock, project lock) keeps
 * working without change.
 *
 * Stored decision words stay the 0.5.0 ones ('verified', 'revision', 'reopen') plus 'clarify', so
 * 0.8.4 understands every row except 'clarify'.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class StepRules {

	const PREDICT = 'predict';
	const TEST    = 'test';
	const CHECK   = 'check';
	const STAGE   = 'stage';

	/** Legacy item-level rows (0.5.0 to 0.8.4). */
	const LEGACY = '';

	const ACTIVITY_STEPS = array( self::PREDICT, self::TEST, self::CHECK );

	/* Decisions (request words). */
	const DECISION_VERIFY  = 'verify';
	const DECISION_CLARIFY = 'clarify';
	const DECISION_REVISE  = 'revise';
	const DECISION_REOPEN  = 'reopen';

	/* Stored words in tq_reviews.decision. */
	const STORED_VERIFIED = 'verified';
	const STORED_CLARIFY  = 'clarify';
	const STORED_REVISION = 'revision';
	const STORED_REOPEN   = 'reopen';

	/* Internal step states (never shown as such to a child). */
	const S_NOT_STARTED = 'not_started';
	const S_DRAFT       = 'in_progress';
	const S_READY       = 'ready';
	const S_CLARIFY     = 'clarify';
	const S_REPLIED     = 'replied';
	const S_REVISE      = 'revise';
	const S_VERIFIED    = 'verified';

	/* Queue tabs. */
	const TAB_READY   = 'ready';
	const TAB_CLARIFY = 'clarify';
	const TAB_REVISE  = 'revise';
	const TAB_REPLIES = 'replies';

	const MAX_REPLY = 2000;

	/**
	 * The guide's 18 progress items. 'exists' = counted in the denominator today; the two
	 * examination items are listed as Coming soon and count from the release that ships them.
	 */
	const ITEMS = array(
		array( 'item' => 'activity-1', 'step' => self::PREDICT, 'exists' => true ),
		array( 'item' => 'activity-1', 'step' => self::TEST, 'exists' => true ),
		array( 'item' => 'activity-1', 'step' => self::CHECK, 'exists' => true ),
		array( 'item' => 'activity-2', 'step' => self::PREDICT, 'exists' => true ),
		array( 'item' => 'activity-2', 'step' => self::TEST, 'exists' => true ),
		array( 'item' => 'activity-2', 'step' => self::CHECK, 'exists' => true ),
		array( 'item' => 'activity-3', 'step' => self::PREDICT, 'exists' => true ),
		array( 'item' => 'activity-3', 'step' => self::TEST, 'exists' => true ),
		array( 'item' => 'activity-3', 'step' => self::CHECK, 'exists' => true ),
		array( 'item' => 'stage-1', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'stage-2', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'stage-3', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'stage-4', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'stage-5', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'stage-6', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'stage-7', 'step' => self::STAGE, 'exists' => true ),
		array( 'item' => 'exam-q9', 'step' => self::STAGE, 'exists' => false ),
		array( 'item' => 'exam-q10', 'step' => self::STAGE, 'exists' => false ),
	);

	/**
	 * Steps of an item key ('' when the key has no steps).
	 *
	 * @param string $item_key Item key.
	 * @return string[]
	 */
	public static function steps_for( $item_key ) {
		if ( ItemRules::is_activity_key( $item_key ) ) {
			return self::ACTIVITY_STEPS;
		}
		if ( ItemRules::is_stage_key( $item_key ) ) {
			return array( self::STAGE );
		}
		return array();
	}

	/**
	 * @param string $item_key Item key.
	 * @param mixed  $step     Step.
	 * @return bool
	 */
	public static function is_step( $item_key, $step ) {
		return is_string( $step ) && in_array( $step, self::steps_for( $item_key ), true );
	}

	/**
	 * Fields of each step of a version 3 activity, in the order of the learner's screens
	 * (activity3.js stepOf): Predict, Test my prediction (with the match and explanation), Check.
	 * The optional evidence file belongs to Test.
	 *
	 * @param string $flow drive | turns | grid.
	 * @return array<string, string[]>
	 */
	public static function fields( $flow ) {
		if ( 'turns' === $flow ) {
			return array(
				self::PREDICT => array( 'p', 'why' ),
				self::TEST    => array( 't', 'match', 'explain' ),
				self::CHECK   => array( 'pick' ),
			);
		}
		if ( 'drive' === $flow || 'grid' === $flow ) {
			return array(
				self::PREDICT => 'grid' === $flow ? array( 'point', 'pred', 'reason' ) : array( 'pred', 'reason' ),
				self::TEST    => array( 'ran', 'where', 'face', 'match', 'explain' ),
				self::CHECK   => array( 'blocks' ),
			);
		}
		return array();
	}

	/**
	 * D: on a revision the learner may change only the reopened steps. The other steps' fields
	 * are copied from the last submission, so a verified step can never change.
	 *
	 * @param string   $flow       Flow.
	 * @param array    $value      Validated response from the learner.
	 * @param array    $previous   Response of the current submission.
	 * @param string[] $open_steps Steps the learner may change.
	 * @return array
	 */
	public static function merge( $flow, $value, $previous, $open_steps ) {
		$out = is_array( $value ) ? $value : array();
		if ( ! is_array( $previous ) ) {
			return $out;
		}
		foreach ( self::fields( $flow ) as $step => $names ) {
			if ( in_array( $step, (array) $open_steps, true ) ) {
				continue;
			}
			foreach ( $names as $name ) {
				if ( array_key_exists( $name, $previous ) ) {
					$out[ $name ] = $previous[ $name ];
				}
			}
		}
		return $out;
	}

	/**
	 * Step states of one item.
	 *
	 * @param array   $item    Item: status, current_submission_id, item_key, has_saved (optional).
	 * @param array[] $reviews The item's review rows, any order: id, step, decision, submission_id.
	 * @param array[] $replies The item's reply rows: id, step, review_id.
	 * @return array<string, string> step => state
	 */
	public static function states( $item, $reviews, $replies = array() ) {
		$steps  = self::steps_for( isset( $item['item_key'] ) ? (string) $item['item_key'] : '' );
		$status = isset( $item['status'] ) ? (string) $item['status'] : ItemRules::STATUS_DRAFT;
		$out    = array();
		if ( ItemRules::STATUS_DRAFT === $status ) {
			$state = ! empty( $item['has_saved'] ) ? self::S_DRAFT : self::S_NOT_STARTED;
			foreach ( $steps as $step ) {
				$out[ $step ] = $state;
			}
			return $out;
		}
		$current = isset( $item['current_submission_id'] ) ? (int) $item['current_submission_id'] : 0;
		$rows    = (array) $reviews;
		usort(
			$rows,
			function ( $a, $b ) {
				return (int) $a['id'] - (int) $b['id'];
			}
		);
		// An item in revision with no step rows was sent back as a whole (0.7.1 / 0.8.4): every
		// step is open. Once step rows exist, a step without a decision is simply waiting.
		$step_rows = false;
		foreach ( $rows as $row ) {
			$step_rows = $step_rows || self::LEGACY !== ( isset( $row['step'] ) ? (string) $row['step'] : self::LEGACY );
		}
		$no_row = ( ItemRules::STATUS_REVISION === $status && ! $step_rows ) ? self::S_REVISE : self::S_READY;
		foreach ( $steps as $step ) {
			$latest = null;
			foreach ( $rows as $row ) {
				$on = isset( $row['step'] ) ? (string) $row['step'] : self::LEGACY;
				if ( self::LEGACY === $on || $step === $on ) {
					$latest = $row;
				}
			}
			$out[ $step ] = null === $latest ? $no_row : self::state_from( $latest, $current, $step, $replies );
		}
		return $out;
	}

	/**
	 * @param array|null $row     Latest applicable review row.
	 * @param int        $current Current submission id.
	 * @param string     $step    Step.
	 * @param array[]    $replies Reply rows.
	 * @return string
	 */
	private static function state_from( $row, $current, $step, $replies ) {
		$decision = (string) $row['decision'];
		$older    = (int) $row['submission_id'] < $current;
		switch ( $decision ) {
			case self::STORED_VERIFIED:
				return self::S_VERIFIED;
			case self::STORED_CLARIFY:
				foreach ( (array) $replies as $reply ) {
					if ( (int) $reply['review_id'] === (int) $row['id'] && (string) $reply['step'] === $step ) {
						return self::S_REPLIED;
					}
				}
				return self::S_CLARIFY;
			case self::STORED_REVISION:
			case self::STORED_REOPEN:
				return $older ? self::S_READY : self::S_REVISE;
		}
		return self::S_READY;
	}

	/**
	 * C: the item status written from the step states.
	 *
	 * @param array<string, string> $states step => state.
	 * @return string verified | revision | submitted
	 */
	public static function item_status( $states ) {
		$states = array_values( (array) $states );
		if ( ! $states ) {
			return ItemRules::STATUS_SUBMITTED;
		}
		if ( in_array( self::S_REVISE, $states, true ) ) {
			return ItemRules::STATUS_REVISION;
		}
		foreach ( $states as $state ) {
			if ( self::S_VERIFIED !== $state ) {
				return ItemRules::STATUS_SUBMITTED;
			}
		}
		return ItemRules::STATUS_VERIFIED;
	}

	/**
	 * Steps the learner may change now.
	 *
	 * @param array<string, string> $states step => state.
	 * @return string[]
	 */
	public static function open_steps( $states ) {
		$out = array();
		foreach ( (array) $states as $step => $state ) {
			if ( self::S_REVISE === $state || self::S_DRAFT === $state || self::S_NOT_STARTED === $state ) {
				$out[] = (string) $step;
			}
		}
		return $out;
	}

	/**
	 * @return string[]
	 */
	public static function decisions() {
		return array( self::DECISION_VERIFY, self::DECISION_CLARIFY, self::DECISION_REVISE, self::DECISION_REOPEN );
	}

	/**
	 * May a step in $state get $decision?
	 *
	 * @param string $state    Step state.
	 * @param string $decision Decision.
	 * @return bool
	 */
	public static function allows( $state, $decision ) {
		$waiting = array( self::S_READY, self::S_CLARIFY, self::S_REPLIED );
		switch ( $decision ) {
			case self::DECISION_VERIFY:
			case self::DECISION_CLARIFY:
			case self::DECISION_REVISE:
				return in_array( (string) $state, $waiting, true );
			case self::DECISION_REOPEN:
				return self::S_VERIFIED === (string) $state;
		}
		return false;
	}

	/**
	 * @param string $decision Decision.
	 * @return string Stored word ('' = unknown).
	 */
	public static function stored( $decision ) {
		$map = array(
			self::DECISION_VERIFY  => self::STORED_VERIFIED,
			self::DECISION_CLARIFY => self::STORED_CLARIFY,
			self::DECISION_REVISE  => self::STORED_REVISION,
			self::DECISION_REOPEN  => self::STORED_REOPEN,
		);
		return isset( $map[ $decision ] ) ? $map[ $decision ] : '';
	}

	/**
	 * @param string $decision Decision.
	 * @return bool
	 */
	public static function comment_required( $decision ) {
		return in_array( $decision, array( self::DECISION_CLARIFY, self::DECISION_REVISE, self::DECISION_REOPEN ), true );
	}

	/**
	 * Which queue tab a step in $state belongs to ('' = none).
	 *
	 * @param string $state State.
	 * @return string
	 */
	public static function tab( $state ) {
		$map = array(
			self::S_READY   => self::TAB_READY,
			self::S_CLARIFY => self::TAB_CLARIFY,
			self::S_REVISE  => self::TAB_REVISE,
			self::S_REPLIED => self::TAB_REPLIES,
		);
		return isset( $map[ $state ] ) ? $map[ $state ] : '';
	}

	/**
	 * @return string[]
	 */
	public static function tabs() {
		return array( self::TAB_READY, self::TAB_CLARIFY, self::TAB_REVISE, self::TAB_REPLIES );
	}

	/**
	 * May the learner reply on this step? (Several replies are fine while the question is open.)
	 *
	 * @param string $state State.
	 * @return bool
	 */
	public static function can_reply( $state ) {
		return in_array( (string) $state, array( self::S_CLARIFY, self::S_REPLIED ), true );
	}

	/**
	 * E: withdraw is refused once any step decision exists on the current submission.
	 *
	 * @param array   $item    Item (current_submission_id).
	 * @param array[] $reviews Review rows.
	 * @return bool
	 */
	public static function can_withdraw( $item, $reviews ) {
		$current = isset( $item['current_submission_id'] ) ? (int) $item['current_submission_id'] : 0;
		foreach ( (array) $reviews as $row ) {
			if ( self::LEGACY !== (string) ( isset( $row['step'] ) ? $row['step'] : '' ) && (int) $row['submission_id'] === $current ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Items counted in the chapter progress (exists = true; 0.13.0: the two written examination
	 * items count too when the chapter has an examination, so 16 becomes 18).
	 *
	 * @param bool $exam The chapter has a stored examination (0.13.0).
	 * @return int
	 */
	public static function total( $exam = false ) {
		$n = 0;
		foreach ( self::ITEMS as $row ) {
			$n += ( $row['exists'] || ( $exam && self::is_exam_item( $row['item'] ) ) ) ? 1 : 0;
		}
		return $n;
	}

	/**
	 * Verified progress items (existing ones only).
	 *
	 * @param array<string, array<string, string>> $states item key => step => state; 0.13.0:
	 *                                                     exam-q9 / exam-q10 => stage => verified
	 *                                                     once an attempt is released.
	 * @param bool                                 $exam   The chapter has a stored examination.
	 * @return int
	 */
	public static function verified( $states, $exam = false ) {
		$n = 0;
		foreach ( self::ITEMS as $row ) {
			$counted = $row['exists'] || ( $exam && self::is_exam_item( $row['item'] ) );
			if ( $counted && isset( $states[ $row['item'] ][ $row['step'] ] ) && self::S_VERIFIED === $states[ $row['item'] ][ $row['step'] ] ) {
				$n++;
			}
		}
		return $n;
	}

	/**
	 * 0.13.0: one of the two written examination progress items.
	 *
	 * @param string $item Item key.
	 * @return bool
	 */
	public static function is_exam_item( $item ) {
		return 'exam-q9' === $item || 'exam-q10' === $item;
	}

	/**
	 * 0.13.0: the examination progress states (both written items verified once an attempt is
	 * released, whatever the score).
	 *
	 * @param bool $released The learner has a released attempt.
	 * @return array<string, array<string, string>>
	 */
	public static function exam_states( $released ) {
		$state = $released ? self::S_VERIFIED : self::S_NOT_STARTED;
		return array(
			'exam-q9'  => array( self::STAGE => $state ),
			'exam-q10' => array( self::STAGE => $state ),
		);
	}

	/**
	 * Clean learner reply text: plain text, no HTML, at most MAX_REPLY characters.
	 *
	 * @param mixed $text Raw text.
	 * @return string '' when not valid or empty.
	 */
	public static function clean_reply( $text ) {
		if ( ! is_string( $text ) ) {
			return '';
		}
		$text = preg_replace( '/<[^>]*>/', '', $text );
		$text = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		$text = preg_replace( '/[^\P{C}\n\t]/u', '', $text );
		$text = trim( (string) $text );
		if ( '' === $text ) {
			return '';
		}
		if ( function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) > self::MAX_REPLY : strlen( $text ) > self::MAX_REPLY ) {
			return '';
		}
		return $text;
	}
}
