<?php
/**
 * What may happen to an activity item in each status. Plain PHP, no WordPress calls.
 *
 * Statuses: draft, submitted, revision, verified. Phase 2 reaches only draft and submitted;
 * revision (editable) and verified (fully locked) are set by Phase 3, and already handled here.
 * Who may act (only the enrolled owner) is decided by AccessPolicy::can_work_on_item().
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ItemRules {

	const STATUS_DRAFT     = 'draft';
	const STATUS_SUBMITTED = 'submitted';
	const STATUS_REVISION  = 'revision';
	const STATUS_VERIFIED  = 'verified';

	const ACTION_SAVE     = 'save';
	const ACTION_SUBMIT   = 'submit';
	const ACTION_WITHDRAW = 'withdraw';

	/** Display state for a draft item that was never saved. */
	const STATE_NOT_STARTED = 'not_started';

	/** @var string[] The Learn & Practice items of a chapter, in order. */
	const ITEM_KEYS = array( 'activity-1', 'activity-2', 'activity-3' );

	/**
	 * @param string $status Item status.
	 * @param string $action One of the ACTION_ constants.
	 * @return bool
	 */
	public static function allows( $status, $action ) {
		$matrix = array(
			self::ACTION_SAVE     => array( self::STATUS_DRAFT, self::STATUS_REVISION ),
			self::ACTION_SUBMIT   => array( self::STATUS_DRAFT, self::STATUS_REVISION ),
			self::ACTION_WITHDRAW => array( self::STATUS_SUBMITTED ),
		);
		return isset( $matrix[ $action ] ) && in_array( (string) $status, $matrix[ $action ], true );
	}

	/**
	 * Statuses in which an action is allowed (for the SQL WHERE clause).
	 *
	 * @param string $action Action.
	 * @return string[]
	 */
	public static function statuses_for( $action ) {
		$out = array();
		foreach ( self::statuses() as $status ) {
			if ( self::allows( $status, $action ) ) {
				$out[] = $status;
			}
		}
		return $out;
	}

	/**
	 * @return string[]
	 */
	public static function statuses() {
		return array( self::STATUS_DRAFT, self::STATUS_SUBMITTED, self::STATUS_REVISION, self::STATUS_VERIFIED );
	}

	/**
	 * The learner can type in this status.
	 *
	 * @param string $status Status.
	 * @return bool
	 */
	public static function is_editable( $status ) {
		return self::allows( $status, self::ACTION_SAVE );
	}

	/**
	 * Counts as "submitted" on the chapter home (a verified activity was submitted too).
	 *
	 * @param string $status Status.
	 * @return bool
	 */
	public static function counts_as_submitted( $status ) {
		return in_array( (string) $status, array( self::STATUS_SUBMITTED, self::STATUS_VERIFIED ), true );
	}

	/**
	 * The next activity may be opened (submitted or verified).
	 *
	 * @param string $status Status.
	 * @return bool
	 */
	public static function unlocks_next( $status ) {
		return self::counts_as_submitted( $status );
	}

	/**
	 * Display state: like the status, but a draft that was never saved is "not_started".
	 *
	 * @param string $status    Status.
	 * @param bool   $has_saved A draft has been saved at least once.
	 * @return string
	 */
	public static function display_state( $status, $has_saved ) {
		if ( self::STATUS_DRAFT === $status && ! $has_saved ) {
			return self::STATE_NOT_STARTED;
		}
		return in_array( (string) $status, self::statuses(), true ) ? (string) $status : self::STATE_NOT_STARTED;
	}

	/**
	 * @param string $key Item key.
	 * @return bool
	 */
	public static function is_item_key( $key ) {
		return in_array( (string) $key, self::ITEM_KEYS, true );
	}
}
