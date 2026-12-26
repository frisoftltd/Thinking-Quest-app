<?php
/**
 * Which content version an activity item uses, and whether an activity is locked (0.6.0).
 * Plain PHP, no WordPress calls.
 *
 * Version rules (the chapter has an old version, the published one, and a new activity version):
 * - Without a new activity version (schema below 11), every item uses the old version.
 * - An item whose draft holds text or answers and has no "format": 3 uses the old version
 *   (version 2 shape). This is the only rule that moves an item from version 3 back to 2: it
 *   happens when 0.5.1 saved a version 2 draft into an item after a rollback.
 * - Otherwise a pinned item (content_version_id > 0) keeps its pinned version.
 * - Otherwise (unpinned, no old-shape draft) the item uses the new version.
 * An item with no draft never moves.
 *
 * Lock rules: Activity 2 and 3 open only when the previous activity is submitted, revise
 * requested or verified. An item that already holds work is never locked (so withdrawing
 * Activity 1 keeps a started Activity 2 open).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ActivityVersion {

	const FORMAT = 3;

	/**
	 * @param mixed $draft Decoded draft.
	 * @return bool A version 3 response.
	 */
	public static function is_v3_draft( $draft ) {
		return is_array( $draft ) && isset( $draft['format'] ) && self::FORMAT === $draft['format'];
	}

	/**
	 * Does the draft hold anything the learner typed or chose? (Empty strings, null, false,
	 * empty lists and "format" do not count.)
	 *
	 * @param mixed $draft Decoded draft.
	 * @return bool
	 */
	public static function draft_has_content( $draft ) {
		if ( ! is_array( $draft ) ) {
			return false;
		}
		foreach ( $draft as $key => $value ) {
			if ( 'format' === $key ) {
				continue;
			}
			if ( self::value_has_content( $value ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function value_has_content( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $inner ) {
				if ( self::value_has_content( $inner ) ) {
					return true;
				}
			}
			return false;
		}
		if ( is_string( $value ) ) {
			return ! ResponseValidator::is_blank( $value );
		}
		if ( is_bool( $value ) ) {
			return $value;
		}
		return is_int( $value ) || is_float( $value );
	}

	/**
	 * A draft that exists, is not empty and has no "format": 3.
	 *
	 * @param array $item Normalised item.
	 * @return bool
	 */
	public static function holds_old_draft( $item ) {
		$draft = isset( $item['draft'] ) ? $item['draft'] : null;
		return self::draft_has_content( $draft ) && ! self::is_v3_draft( $draft );
	}

	/**
	 * The content version id an item uses.
	 *
	 * @param array $item   Normalised item (draft, content_version_id).
	 * @param int   $old_id The chapter's published version (version 2).
	 * @param int   $new_id The chapter's activity version (version 3), 0 when not ready.
	 * @return int
	 */
	public static function effective( $item, $old_id, $new_id ) {
		$old_id = (int) $old_id;
		$new_id = (int) $new_id;
		$pinned = isset( $item['content_version_id'] ) ? (int) $item['content_version_id'] : 0;
		if ( $new_id <= 0 ) {
			return $old_id;
		}
		if ( self::holds_old_draft( $item ) ) {
			return ( $pinned > 0 && $pinned !== $new_id ) ? $pinned : $old_id;
		}
		if ( $pinned > 0 ) {
			return $pinned;
		}
		return $new_id;
	}

	/**
	 * Migration 11 backfill: items that already hold work stay on the old version.
	 *
	 * @param array $item Normalised item.
	 * @return bool
	 */
	public static function has_work( $item ) {
		$status = isset( $item['status'] ) ? (string) $item['status'] : ItemRules::STATUS_DRAFT;
		if ( ItemRules::STATUS_DRAFT !== $status ) {
			return true;
		}
		if ( ! empty( $item['current_submission_id'] ) || ! empty( $item['file_id'] ) ) {
			return true;
		}
		return self::draft_has_content( isset( $item['draft'] ) ? $item['draft'] : null );
	}

	/**
	 * Does this status open the next activity? Submitted, revise requested or verified.
	 *
	 * @param string $status Item status.
	 * @return bool
	 */
	public static function opens_next( $status ) {
		return in_array( (string) $status, array( ItemRules::STATUS_SUBMITTED, ItemRules::STATUS_REVISION, ItemRules::STATUS_VERIFIED ), true );
	}

	/**
	 * Is this activity locked? Activity 1 never is; an item with work never is.
	 *
	 * @param string $key   Item key.
	 * @param array  $items Normalised activity items keyed by item_key.
	 * @return int The number of the activity to submit first, 0 when open.
	 */
	public static function locked_by( $key, $items ) {
		$index = array_search( (string) $key, ItemRules::ITEM_KEYS, true );
		if ( false === $index || 0 === $index ) {
			return 0;
		}
		if ( isset( $items[ $key ] ) && self::has_work( $items[ $key ] ) ) {
			return 0;
		}
		$previous = ItemRules::ITEM_KEYS[ $index - 1 ];
		$status   = isset( $items[ $previous ]['status'] ) ? $items[ $previous ]['status'] : '';
		return self::opens_next( $status ) ? 0 : $index;
	}
}
