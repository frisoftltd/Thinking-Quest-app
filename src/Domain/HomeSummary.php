<?php
/**
 * My chapter (0.7.1): the status of each row, the "X of 10 verified" count, the hero button and
 * the teacher feedback list. Plain PHP, no WordPress calls (unit tested). workspace.js applies
 * the same rules when the learner's work changes on the page (homeStatus, homeCount).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Home view rules.
 */
final class HomeSummary {

	const START     = 'start';
	const CONTINUE  = 'continue';
	const SUBMITTED = 'submitted';
	const REVISE    = 'revise';
	const VERIFIED  = 'verified';
	const LOCKED    = 'locked';
	const SOON      = 'soon';

	/** Longest feedback text shown on My chapter (the full comment is on the item's screen). */
	const SNIPPET = 140;

	/** Feedback rows on My chapter. */
	const FEEDBACK_ROWS = 3;

	/**
	 * Does the item hold saved work the learner can continue?
	 *
	 * @param array|null $item Item row (status, draft, file_id) or the item sent to the browser.
	 * @return bool
	 */
	public static function has_saved( $item ) {
		if ( ! is_array( $item ) ) {
			return false;
		}
		if ( ! empty( $item['saved_at'] ) || ! empty( $item['file_id'] ) ) {
			return true;
		}
		return array_key_exists( 'draft', $item ) && null !== $item['draft'] && '' !== $item['draft'];
	}

	/**
	 * One activity's pill.
	 *
	 * @param array|null $item    The learner's item, or null when it does not exist yet.
	 * @param int        $locked  ActivityVersion::locked_by() (0 = open).
	 * @param bool       $preview Staff preview (nothing is saved, nothing is locked).
	 * @return string One of the constants.
	 */
	public static function activity_status( $item, $locked, $preview ) {
		if ( $preview ) {
			return self::START;
		}
		$status = is_array( $item ) && isset( $item['status'] ) ? (string) $item['status'] : ItemRules::STATUS_DRAFT;
		if ( ItemRules::STATUS_VERIFIED === $status ) {
			return self::VERIFIED;
		}
		if ( ItemRules::STATUS_REVISION === $status ) {
			return self::REVISE;
		}
		if ( ItemRules::STATUS_SUBMITTED === $status ) {
			return self::SUBMITTED;
		}
		if ( (int) $locked > 0 ) {
			return self::LOCKED;
		}
		return self::has_saved( $item ) ? self::CONTINUE : self::START;
	}

	/**
	 * The project's pill. Never "locked": the project can always be explored; only submitting
	 * waits for the activities (see project_waits()).
	 *
	 * @param array<string, array> $items   The learner's items keyed by item key.
	 * @param bool                 $open    The project is available (schema 9, content version 2).
	 * @param bool                 $preview Staff preview.
	 * @return string
	 */
	public static function project_status( $items, $open, $preview ) {
		if ( ! $open ) {
			return self::SOON;
		}
		if ( $preview ) {
			return self::START;
		}
		$verified = 0;
		$sent     = 0;
		$work     = 0;
		foreach ( ItemRules::STAGE_KEYS as $key ) {
			$item   = isset( $items[ $key ] ) && is_array( $items[ $key ] ) ? $items[ $key ] : null;
			$status = $item && isset( $item['status'] ) ? (string) $item['status'] : ItemRules::STATUS_DRAFT;
			if ( ItemRules::STATUS_REVISION === $status ) {
				return self::REVISE;
			}
			if ( ItemRules::STATUS_VERIFIED === $status ) {
				$verified++;
				$sent++;
				$work++;
			} elseif ( ItemRules::STATUS_SUBMITTED === $status ) {
				$sent++;
				$work++;
			} elseif ( self::has_saved( $item ) ) {
				$work++;
			}
		}
		$total = count( ItemRules::STAGE_KEYS );
		if ( $verified === $total ) {
			return self::VERIFIED;
		}
		if ( $sent === $total ) {
			return self::SUBMITTED;
		}
		return $work > 0 ? self::CONTINUE : self::START;
	}

	/**
	 * Is submitting the project still waiting for the three activities?
	 *
	 * @param array<string, array> $items   Items keyed by item key.
	 * @param bool                 $open    The project is available.
	 * @param bool                 $preview Staff preview.
	 * @return bool
	 */
	public static function project_waits( $items, $open, $preview ) {
		return $open && ! $preview && ! ProjectRules::unlocked( ProjectRules::statuses( $items ) );
	}

	/**
	 * "X of Y verified": the activities plus the project stages when the project is available.
	 *
	 * @param array<string, array> $items         Items keyed by item key.
	 * @param string[]             $activity_keys Activity keys of the published content.
	 * @param bool                 $project_open  The project is available.
	 * @return array{verified: int, total: int, activities: int, stages: int}
	 */
	public static function counts( $items, $activity_keys, $project_open ) {
		$keys = array_values( array_map( 'strval', (array) $activity_keys ) );
		if ( $project_open ) {
			$keys = array_merge( $keys, ItemRules::STAGE_KEYS );
		}
		$verified = 0;
		foreach ( $keys as $key ) {
			if ( isset( $items[ $key ]['status'] ) && ItemRules::STATUS_VERIFIED === (string) $items[ $key ]['status'] ) {
				$verified++;
			}
		}
		$stages = $project_open ? count( ItemRules::STAGE_KEYS ) : 0;
		return array(
			'verified'   => $verified,
			'total'      => count( $keys ),
			'activities' => count( $keys ) - $stages,
			'stages'     => $stages,
		);
	}

	/**
	 * The hero button: back to the saved place, or the Tool Vault for a new learner.
	 *
	 * @param string $resume  Hash of the saved place ('' = none).
	 * @param bool   $preview Staff preview (never a saved place).
	 * @return string 'continue' | 'vault'
	 */
	public static function hero( $resume, $preview ) {
		return ( ! $preview && '' !== (string) $resume ) ? 'continue' : 'vault';
	}

	/**
	 * The teacher feedback rows: per item the newest review with a comment, newest first, at most
	 * FEEDBACK_ROWS. Only the signed-in learner's own items are passed in; staff preview gets none.
	 *
	 * @param array<string, array> $reviews Item key => reviews (decision, comment, created_at), oldest first.
	 * @param array<string, string> $titles Item key => title shown on the row.
	 * @param bool                  $preview Staff preview.
	 * @return array<int, array{key: string, title: string, text: string, at: string}>
	 */
	public static function feedback( $reviews, $titles, $preview ) {
		if ( $preview || ! is_array( $reviews ) ) {
			return array();
		}
		$rows = array();
		foreach ( $reviews as $key => $list ) {
			$key = (string) $key;
			if ( ! isset( $titles[ $key ] ) || ! is_array( $list ) ) {
				continue;
			}
			$latest = null;
			foreach ( $list as $review ) {
				$comment = is_array( $review ) && isset( $review['comment'] ) ? trim( (string) $review['comment'] ) : '';
				if ( '' === $comment ) {
					continue;
				}
				$at = isset( $review['created_at'] ) ? (string) $review['created_at'] : '';
				if ( null === $latest || strcmp( $at, $latest['at'] ) >= 0 ) {
					$latest = array( 'text' => $comment, 'at' => $at );
				}
			}
			if ( $latest ) {
				$rows[] = array(
					'key'   => $key,
					'title' => (string) $titles[ $key ],
					'text'  => self::snippet( $latest['text'] ),
					'at'    => $latest['at'],
				);
			}
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				$order = strcmp( $b['at'], $a['at'] );
				return 0 !== $order ? $order : strcmp( $a['key'], $b['key'] );
			}
		);
		return array_slice( $rows, 0, self::FEEDBACK_ROWS );
	}

	/**
	 * A comment cut to SNIPPET characters at a word end, with an ellipsis.
	 *
	 * @param string $text Comment.
	 * @return string Plain text (escape on output).
	 */
	public static function snippet( $text ) {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', (string) $text ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
		if ( $len <= self::SNIPPET ) {
			return $text;
		}
		$cut   = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::SNIPPET, 'UTF-8' ) : substr( $text, 0, self::SNIPPET );
		$space = strrpos( $cut, ' ' );
		if ( false !== $space && $space > 60 ) {
			$cut = substr( $cut, 0, $space );
		}
		return rtrim( $cut, " \t.,;:" ) . '…';
	}
}
