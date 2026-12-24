<?php
/**
 * Teacher review rules (0.5.0). Plain PHP, no WordPress calls, so they can be unit tested.
 *
 * Decisions:
 * - verify:  submitted -> verified. Comment optional.
 * - revise:  submitted -> revision (the learner can edit and submit again). Comment required.
 * - reopen:  verified  -> revision. Only a teacher can do this; comment required.
 * A draft (never submitted, or withdrawn) cannot be reviewed.
 *
 * Listing (the item view): one row per enrolled learner, filtered, searched by name, sorted
 * (waiting: oldest submission first) and paged. Who may review is AccessPolicy's job.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReviewRules {

	const DECISION_VERIFY = 'verify';
	const DECISION_REVISE = 'revise';
	const DECISION_REOPEN = 'reopen';

	/** Stored in tq_reviews.decision. */
	const STORED_VERIFIED = 'verified';
	const STORED_REVISION = 'revision';
	const STORED_REOPEN   = 'reopen';

	const FILTER_WAITING     = 'waiting';
	const FILTER_REVISION    = 'revision';
	const FILTER_VERIFIED    = 'verified';
	const FILTER_ALL         = 'all';
	const FILTER_NOT_STARTED = 'not_started';

	/** A learner's state for one item in the teacher's view. */
	const STATE_WAITING     = 'submitted';
	const STATE_REVISION    = 'revision';
	const STATE_VERIFIED    = 'verified';
	const STATE_NOT_STARTED = 'not_started';

	const PER_PAGE    = 20;
	const MAX_COMMENT = 2000;
	const MAX_SEARCH  = 60;

	/**
	 * @return string[]
	 */
	public static function decisions() {
		return array( self::DECISION_VERIFY, self::DECISION_REVISE, self::DECISION_REOPEN );
	}

	/**
	 * @return string[]
	 */
	public static function filters() {
		return array( self::FILTER_WAITING, self::FILTER_REVISION, self::FILTER_VERIFIED, self::FILTER_ALL, self::FILTER_NOT_STARTED );
	}

	/**
	 * The status an item must have for a decision ('' = unknown decision).
	 *
	 * @param string $decision Decision.
	 * @return string
	 */
	public static function from_status( $decision ) {
		$map = array(
			self::DECISION_VERIFY => ItemRules::STATUS_SUBMITTED,
			self::DECISION_REVISE => ItemRules::STATUS_SUBMITTED,
			self::DECISION_REOPEN => ItemRules::STATUS_VERIFIED,
		);
		return isset( $map[ $decision ] ) ? $map[ $decision ] : '';
	}

	/**
	 * The status a decision sets ('' = unknown decision).
	 *
	 * @param string $decision Decision.
	 * @return string
	 */
	public static function to_status( $decision ) {
		$map = array(
			self::DECISION_VERIFY => ItemRules::STATUS_VERIFIED,
			self::DECISION_REVISE => ItemRules::STATUS_REVISION,
			self::DECISION_REOPEN => ItemRules::STATUS_REVISION,
		);
		return isset( $map[ $decision ] ) ? $map[ $decision ] : '';
	}

	/**
	 * What is stored in tq_reviews.decision ('' = unknown decision).
	 *
	 * @param string $decision Decision.
	 * @return string
	 */
	public static function stored( $decision ) {
		$map = array(
			self::DECISION_VERIFY => self::STORED_VERIFIED,
			self::DECISION_REVISE => self::STORED_REVISION,
			self::DECISION_REOPEN => self::STORED_REOPEN,
		);
		return isset( $map[ $decision ] ) ? $map[ $decision ] : '';
	}

	/**
	 * May an item in $status get $decision?
	 *
	 * @param string $status   Item status.
	 * @param string $decision Decision.
	 * @return bool
	 */
	public static function allows( $status, $decision ) {
		$from = self::from_status( $decision );
		return '' !== $from && (string) $status === $from;
	}

	/**
	 * Does the decision need a comment?
	 *
	 * @param string $decision Decision.
	 * @return bool
	 */
	public static function comment_required( $decision ) {
		return self::DECISION_REVISE === $decision || self::DECISION_REOPEN === $decision;
	}

	/**
	 * Checks a decision and comment from the request.
	 *
	 * @param mixed $decision Decision.
	 * @param mixed $comment  Comment (string or missing/null).
	 * @return array{valid: bool, fields: string[], decision: string, comment: string}
	 */
	public static function validate( $decision, $comment ) {
		$fields   = array();
		$decision = is_string( $decision ) ? $decision : '';
		if ( ! in_array( $decision, self::decisions(), true ) ) {
			$fields[] = 'decision';
		}
		if ( null === $comment ) {
			$comment = '';
		}
		if ( ! is_string( $comment ) || ! self::valid_text( $comment ) ) {
			$fields[] = 'comment';
			$comment  = '';
		} else {
			$comment = self::clean( $comment );
			if ( self::length( $comment ) > self::MAX_COMMENT ) {
				$fields[] = 'comment';
			} elseif ( '' === $comment && in_array( $decision, self::decisions(), true ) && self::comment_required( $decision ) ) {
				$fields[] = 'comment';
			}
		}
		return array(
			'valid'    => ! $fields,
			'fields'   => $fields,
			'decision' => $decision,
			'comment'  => $comment,
		);
	}

	/**
	 * A learner's state for one item: their item row (or null when they never opened it).
	 *
	 * @param array|null $row Row with 'status'.
	 * @return string One of the STATE_ constants.
	 */
	public static function state( $row ) {
		$status = is_array( $row ) && isset( $row['status'] ) ? (string) $row['status'] : '';
		switch ( $status ) {
			case ItemRules::STATUS_SUBMITTED:
				return self::STATE_WAITING;
			case ItemRules::STATUS_REVISION:
				return self::STATE_REVISION;
			case ItemRules::STATUS_VERIFIED:
				return self::STATE_VERIFIED;
		}
		return self::STATE_NOT_STARTED;
	}

	/**
	 * Does a row match a filter?
	 *
	 * @param string $state  STATE_ constant.
	 * @param string $filter FILTER_ constant.
	 * @return bool
	 */
	public static function matches( $state, $filter ) {
		switch ( $filter ) {
			case self::FILTER_ALL:
				return true;
			case self::FILTER_WAITING:
				return self::STATE_WAITING === $state;
			case self::FILTER_REVISION:
				return self::STATE_REVISION === $state;
			case self::FILTER_VERIFIED:
				return self::STATE_VERIFIED === $state;
			case self::FILTER_NOT_STARTED:
				return self::STATE_NOT_STARTED === $state;
		}
		return false;
	}

	/**
	 * Counts per state for a list of rows (each with 'state').
	 *
	 * @param array[] $rows Rows.
	 * @return array{waiting: int, revision: int, verified: int, not_started: int}
	 */
	public static function counts( $rows ) {
		$out = array(
			'waiting'     => 0,
			'revision'    => 0,
			'verified'    => 0,
			'not_started' => 0,
		);
		foreach ( $rows as $row ) {
			switch ( $row['state'] ) {
				case self::STATE_WAITING:
					$out['waiting']++;
					break;
				case self::STATE_REVISION:
					$out['revision']++;
					break;
				case self::STATE_VERIFIED:
					$out['verified']++;
					break;
				default:
					$out['not_started']++;
			}
		}
		return $out;
	}

	/**
	 * Builds the teacher's rows for one item: one per learner, with state and sort data.
	 *
	 * @param array<int, string> $learners  Enrolled learners: user id => display name.
	 * @param array<int, array>  $items     Item rows for this item key: user id => row with status,
	 *                                      submitted_at ('' when none) and has_draft.
	 * @return array[] Rows: user_id, name, state, draft (bool), submitted_at, item (row|null).
	 */
	public static function rows( $learners, $items ) {
		$out = array();
		foreach ( $learners as $user_id => $name ) {
			$row   = isset( $items[ $user_id ] ) ? $items[ $user_id ] : null;
			$state = self::state( $row );
			$out[] = array(
				'user_id'      => (int) $user_id,
				'name'         => (string) $name,
				'state'        => $state,
				'draft'        => self::STATE_NOT_STARTED === $state && $row && ! empty( $row['has_draft'] ),
				'submitted_at' => $row && isset( $row['submitted_at'] ) ? (string) $row['submitted_at'] : '',
				'item'         => $row,
			);
		}
		return $out;
	}

	/**
	 * Filters, searches, sorts and pages rows.
	 *
	 * Order: waiting first, then revise requested, verified, not started; inside a group the
	 * oldest submission comes first (not started: by name), then by name, then by user id.
	 *
	 * @param array[] $rows     rows().
	 * @param string  $filter   FILTER_ constant (unknown = waiting).
	 * @param string  $search   Part of a learner name ('' = all).
	 * @param int     $page     Page, from 1 (clamped).
	 * @param int     $per_page Rows per page.
	 * @return array{rows: array[], total: int, page: int, pages: int, per_page: int}
	 */
	public static function page( $rows, $filter, $search, $page, $per_page = self::PER_PAGE ) {
		$filter   = in_array( $filter, self::filters(), true ) ? $filter : self::FILTER_WAITING;
		$search   = self::search_key( $search );
		$per_page = max( 1, (int) $per_page );
		$list     = array();
		foreach ( $rows as $row ) {
			if ( ! self::matches( $row['state'], $filter ) ) {
				continue;
			}
			if ( '' !== $search && false === strpos( self::search_key( $row['name'] ), $search ) ) {
				continue;
			}
			$list[] = $row;
		}
		usort( $list, array( __CLASS__, 'compare' ) );
		$total = count( $list );
		$pages = max( 1, (int) ceil( $total / $per_page ) );
		$page  = min( max( 1, (int) $page ), $pages );
		return array(
			'rows'     => array_slice( $list, ( $page - 1 ) * $per_page, $per_page ),
			'total'    => $total,
			'page'     => $page,
			'pages'    => $pages,
			'per_page' => $per_page,
		);
	}

	/**
	 * Sort order for page().
	 *
	 * @param array $a Row.
	 * @param array $b Row.
	 * @return int
	 */
	public static function compare( $a, $b ) {
		$rank = array(
			self::STATE_WAITING     => 0,
			self::STATE_REVISION    => 1,
			self::STATE_VERIFIED    => 2,
			self::STATE_NOT_STARTED => 3,
		);
		$ra   = isset( $rank[ $a['state'] ] ) ? $rank[ $a['state'] ] : 4;
		$rb   = isset( $rank[ $b['state'] ] ) ? $rank[ $b['state'] ] : 4;
		if ( $ra !== $rb ) {
			return $ra < $rb ? -1 : 1;
		}
		$ta = (string) $a['submitted_at'];
		$tb = (string) $b['submitted_at'];
		if ( $ta !== $tb ) {
			if ( '' === $ta ) {
				return 1;
			}
			if ( '' === $tb ) {
				return -1;
			}
			return strcmp( $ta, $tb ); // MySQL datetimes sort as text.
		}
		$na = self::search_key( $a['name'] );
		$nb = self::search_key( $b['name'] );
		if ( $na !== $nb ) {
			return strcmp( $na, $nb );
		}
		return (int) $a['user_id'] - (int) $b['user_id'];
	}

	/**
	 * A name or search text made comparable: trimmed, lower case, inner spaces collapsed, at
	 * most MAX_SEARCH characters for a search.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	public static function search_key( $text ) {
		$text = is_string( $text ) ? $text : '';
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, 190, 'UTF-8' );
		}
		return substr( $text, 0, 190 );
	}

	/**
	 * Search text from the request: a string of at most MAX_SEARCH characters, else ''.
	 *
	 * @param mixed $text Text.
	 * @return string
	 */
	public static function clean_search( $text ) {
		if ( ! is_string( $text ) || ! self::valid_text( $text ) ) {
			return '';
		}
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		return self::length( $text ) > self::MAX_SEARCH ? self::cut( $text, self::MAX_SEARCH ) : $text;
	}

	/**
	 * Valid UTF-8 without control characters other than tab and line breaks.
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	private static function valid_text( $text ) {
		if ( '' === $text ) {
			return true;
		}
		if ( 1 !== preg_match( '//u', $text ) ) {
			return false;
		}
		return 1 !== preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $text );
	}

	/**
	 * Comment as stored: line breaks as \n, outer whitespace trimmed.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function clean( $text ) {
		return trim( str_replace( array( "\r\n", "\r" ), "\n", $text ) );
	}

	/**
	 * @param string $text UTF-8 text.
	 * @return int Characters.
	 */
	private static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}

	/**
	 * @param string $text  UTF-8 text.
	 * @param int    $limit Characters.
	 * @return string
	 */
	private static function cut( $text, $limit ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $limit, 'UTF-8' ) : substr( $text, 0, $limit );
	}
}
