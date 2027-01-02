<?php
/**
 * 0.10.0: rules for in-app notifications. Pure PHP (no WordPress), so it is unit tested.
 *
 * A notification is created at most once per user, type and reference within the same minute
 * (a double click or a repeated request does not send it twice).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NotificationRules {

	const PLANNED   = 'session_planned';
	const CHANGED   = 'session_changed';
	const CANCELLED = 'session_cancelled';
	const TODAY     = 'session_today';

	/** 0.11.0: messages and discussions. */
	const MESSAGE       = 'message_new';
	const POST_WAITING  = 'post_waiting';
	const POST_APPROVED = 'post_approved';
	const POST_REPLY    = 'post_reply';

	/** 0.12.0: a thinking badge was awarded (to the learner). */
	const BADGE = 'badge_awarded';

	/* 0.13.0: the chapter examination. */
	const EXAM_SUBMITTED = 'exam_submitted';
	const EXAM_RELEASED  = 'exam_released';

	/** 0.17.0: a learner's classroom or a classroom's teacher changed (in-app only, never e-mailed). */
	const CLASSROOM = 'classroom_changed';

	const REF_SESSION = 'session';
	const REF_THREAD  = 'thread';
	const REF_POST    = 'post';
	const REF_AWARD   = 'award';
	const REF_EXAM    = 'exam_attempt';
	const REF_CLASSROOM = 'classroom';

	const PAGE = 20;

	const TITLE_MAX = 160;
	const BODY_MAX  = 500;
	const URL_MAX   = 255;

	/**
	 * @return string[]
	 */
	public static function types() {
		return array( self::PLANNED, self::CHANGED, self::CANCELLED, self::TODAY, self::MESSAGE, self::POST_WAITING, self::POST_APPROVED, self::POST_REPLY, self::BADGE, self::EXAM_SUBMITTED, self::EXAM_RELEASED, self::CLASSROOM );
	}

	/**
	 * 0.11.0: types that are "coalesced": a user gets a new one only when they have no unread
	 * notification of the same type and reference (one per conversation or post until read).
	 *
	 * @return string[]
	 */
	public static function coalesced() {
		return array( self::MESSAGE, self::POST_WAITING, self::POST_APPROVED, self::POST_REPLY );
	}

	/**
	 * Start of the minute of a UTC time ('Y-m-d H:i:00').
	 *
	 * @param string $utc 'Y-m-d H:i:s'.
	 * @return string
	 */
	public static function minute_start( $utc ) {
		return substr( (string) $utc, 0, 16 ) . ':00';
	}

	/**
	 * Users still to notify: ids cleaned, duplicates and already-notified users removed.
	 *
	 * @param int[] $user_ids Users.
	 * @param int[] $already  Users who got the same notification in this minute.
	 * @return int[]
	 */
	public static function to_create( $user_ids, $already ) {
		$done = array_flip( array_map( 'intval', (array) $already ) );
		$out  = array();
		foreach ( (array) $user_ids as $id ) {
			$id = (int) $id;
			if ( $id > 0 && ! isset( $done[ $id ] ) && ! isset( $out[ $id ] ) ) {
				$out[ $id ] = $id;
			}
		}
		return array_values( $out );
	}

	/**
	 * Clean ids for "mark read".
	 *
	 * @param mixed $ids Ids from the request.
	 * @return int[]
	 */
	public static function ids( $ids ) {
		if ( ! is_array( $ids ) ) {
			return array();
		}
		$out = array();
		foreach ( $ids as $id ) {
			if ( ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) && (int) $id > 0 ) {
				$out[ (int) $id ] = (int) $id;
			}
			if ( count( $out ) >= 100 ) {
				break;
			}
		}
		return array_values( $out );
	}

	/**
	 * Page number from the request (1 when missing or wrong).
	 *
	 * @param mixed $page Page.
	 * @return int
	 */
	public static function page( $page ) {
		$p = is_numeric( $page ) ? (int) $page : 1;
		return max( 1, min( 1000, $p ) );
	}

	/**
	 * Cuts a text to $max characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	public static function cut( $text, $max ) {
		$text = (string) $text;
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $max, 'UTF-8' );
		}
		return substr( $text, 0, $max );
	}
}
