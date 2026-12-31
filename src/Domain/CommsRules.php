<?php
/**
 * 0.11.0: rules for private messages and class discussions. Pure PHP (no WordPress), so it is
 * unit tested.
 *
 * - A conversation belongs to one learner and one context: an activity step (predict, test,
 *   check), a project stage, or 'general'. Never more than one per learner and context.
 * - Texts are plain: line breaks kept, tags removed by the caller (wp_kses with no tags), then
 *   trimmed and cut here. Limits: message 2000, post 2000, reply 1000, post title 120.
 * - Unread counts only count messages from the other person.
 * - Reading, posting or replying never verifies or unlocks any work.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CommsRules {

	const CTX_STEP    = 'activity_step';
	const CTX_STAGE   = 'project_stage';
	const CTX_GENERAL = 'general';

	const STEP_KEYS = array( 'predict', 'test', 'check' );

	const MESSAGE_MAX = 2000;
	const POST_MAX    = 2000;
	const REPLY_MAX   = 1000;
	const TITLE_MAX   = 120;
	const EXCERPT_MAX = 90;

	const PAGE = 50;

	const PENDING  = 'pending';
	const APPROVED = 'approved';
	const HIDDEN   = 'hidden';

	/**
	 * Context of a conversation about one learner item, or null when the step does not fit it.
	 *
	 * @param string $item_key Item key ('activity-1'.., 'stage-1'..).
	 * @param string $step     Step ('predict' | 'test' | 'check' for activities; ignored for stages).
	 * @return array{type: string, key: string}|null
	 */
	public static function context_for_item( $item_key, $step ) {
		$item_key = (string) $item_key;
		if ( 1 === preg_match( '/^activity-[1-3]$/', $item_key ) ) {
			$step = (string) $step;
			return in_array( $step, self::STEP_KEYS, true ) ? array( 'type' => self::CTX_STEP, 'key' => $step ) : null;
		}
		if ( 1 === preg_match( '/^stage-[1-7]$/', $item_key ) ) {
			return array( 'type' => self::CTX_STAGE, 'key' => $item_key );
		}
		return null;
	}

	/**
	 * Category of a conversation in the learner's Messages tree.
	 *
	 * @param string $context_type Context type.
	 * @return string 'activities' | 'project' | 'general'
	 */
	public static function category( $context_type ) {
		if ( self::CTX_STEP === $context_type ) {
			return 'activities';
		}
		return self::CTX_STAGE === $context_type ? 'project' : 'general';
	}

	/**
	 * Plain text: line breaks normalised, spaces at both ends removed, cut to $max characters.
	 * Returns '' when nothing is left (the caller refuses it).
	 *
	 * @param mixed $text Text (tags already removed).
	 * @param int   $max  Characters.
	 * @return string
	 */
	public static function clean( $text, $max ) {
		if ( ! is_string( $text ) ) {
			return '';
		}
		$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
		$text = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text );
		$text = trim( (string) $text );
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );
		return '' === $text ? '' : self::cut( $text, $max );
	}

	/**
	 * Too long? (Checked before cutting: the server refuses a text over the limit.)
	 *
	 * @param mixed $text Text.
	 * @param int   $max  Characters.
	 * @return bool
	 */
	public static function too_long( $text, $max ) {
		if ( ! is_string( $text ) ) {
			return false;
		}
		$text = trim( str_replace( array( "\r\n", "\r" ), "\n", $text ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
		return $len > (int) $max;
	}

	/**
	 * @param mixed $id Request id from the browser.
	 * @return bool
	 */
	public static function request_id_ok( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^[A-Za-z0-9-]{8,40}$/', $id );
	}

	/**
	 * One line for a list: line breaks become spaces, cut with an ellipsis.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function excerpt( $text ) {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', (string) $text ) );
		$len  = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
		return $len > self::EXCERPT_MAX ? rtrim( self::cut( $text, self::EXCERPT_MAX - 1 ) ) . '…' : $text;
	}

	/**
	 * Unread messages for one person: from someone else and newer than what they read.
	 *
	 * @param array[] $messages  Rows with 'id' and 'sender_id'.
	 * @param int     $user_id   The reader.
	 * @param int     $last_read Last read message id.
	 * @return int
	 */
	public static function unread( $messages, $user_id, $last_read ) {
		$n = 0;
		foreach ( (array) $messages as $m ) {
			if ( (int) $m['sender_id'] !== (int) $user_id && (int) $m['id'] > (int) $last_read ) {
				$n++;
			}
		}
		return $n;
	}

	/**
	 * Inbox order: unread first, then newest message first, then newest id.
	 *
	 * @param array[] $threads DTOs with 'unread', 'last_message_at', 'id'.
	 * @return array[]
	 */
	public static function sort_inbox( $threads ) {
		$threads = array_values( (array) $threads );
		usort(
			$threads,
			static function ( $a, $b ) {
				$ua = (int) $a['unread'] > 0 ? 1 : 0;
				$ub = (int) $b['unread'] > 0 ? 1 : 0;
				if ( $ua !== $ub ) {
					return $ub - $ua;
				}
				$c = strcmp( (string) $b['last_message_at'], (string) $a['last_message_at'] );
				return 0 !== $c ? $c : (int) $b['id'] - (int) $a['id'];
			}
		);
		return $threads;
	}

	/**
	 * The learner's Messages tree: chapter -> category -> work item -> conversations. Only
	 * conversations with at least one message. Branches: unread first, then newest.
	 *
	 * @param array[] $threads DTOs: id, chapter_id, chapter_title, category, item_key,
	 *                         context_key, unread, total, last_message_at.
	 * @return array[] Chapters: chapter_id, title, unread, last, categories[ key, unread, last,
	 *                 items[ key, unread, last, threads[] ] ].
	 */
	public static function tree( $threads ) {
		$chapters = array();
		foreach ( self::sort_inbox( $threads ) as $t ) {
			if ( (int) $t['total'] <= 0 ) {
				continue;
			}
			$c   = (int) $t['chapter_id'];
			$cat = (string) $t['category'];
			$key = (string) $t['item_key'];
			if ( ! isset( $chapters[ $c ] ) ) {
				$chapters[ $c ] = array(
					'chapter_id' => $c,
					'title'      => (string) $t['chapter_title'],
					'unread'     => 0,
					'last'       => '',
					'categories' => array(),
				);
			}
			if ( ! isset( $chapters[ $c ]['categories'][ $cat ] ) ) {
				$chapters[ $c ]['categories'][ $cat ] = array(
					'key'    => $cat,
					'unread' => 0,
					'last'   => '',
					'items'  => array(),
				);
			}
			if ( ! isset( $chapters[ $c ]['categories'][ $cat ]['items'][ $key ] ) ) {
				$chapters[ $c ]['categories'][ $cat ]['items'][ $key ] = array(
					'key'     => $key,
					'unread'  => 0,
					'last'    => '',
					'threads' => array(),
				);
			}
			$u    = (int) $t['unread'];
			$last = (string) $t['last_message_at'];
			$chapters[ $c ]['unread']                                       += $u;
			$chapters[ $c ]['categories'][ $cat ]['unread']                 += $u;
			$chapters[ $c ]['categories'][ $cat ]['items'][ $key ]['unread'] += $u;
			$chapters[ $c ]['last']                                          = max( $chapters[ $c ]['last'], $last );
			$chapters[ $c ]['categories'][ $cat ]['last']                    = max( $chapters[ $c ]['categories'][ $cat ]['last'], $last );
			$chapters[ $c ]['categories'][ $cat ]['items'][ $key ]['last']   = max( $chapters[ $c ]['categories'][ $cat ]['items'][ $key ]['last'], $last );
			$chapters[ $c ]['categories'][ $cat ]['items'][ $key ]['threads'][] = $t;
		}
		$order = static function ( $list ) {
			$list = array_values( $list );
			usort(
				$list,
				static function ( $a, $b ) {
					$ua = $a['unread'] > 0 ? 1 : 0;
					$ub = $b['unread'] > 0 ? 1 : 0;
					return $ua !== $ub ? $ub - $ua : strcmp( $b['last'], $a['last'] );
				}
			);
			return $list;
		};
		foreach ( $chapters as $c => $chapter ) {
			foreach ( $chapter['categories'] as $k => $cat ) {
				$chapters[ $c ]['categories'][ $k ]['items'] = $order( $cat['items'] );
			}
			$chapters[ $c ]['categories'] = $order( $chapters[ $c ]['categories'] );
		}
		return $order( $chapters );
	}

	/**
	 * Post status after a teacher's action, or '' when the action does not apply.
	 *
	 * @param string $status Current status.
	 * @param string $action 'approve' | 'hide' | 'unhide'.
	 * @return string
	 */
	public static function post_after( $status, $action ) {
		if ( 'approve' === $action && self::PENDING === $status ) {
			return self::APPROVED;
		}
		if ( 'hide' === $action && in_array( $status, array( self::PENDING, self::APPROVED ), true ) ) {
			return self::HIDDEN;
		}
		if ( 'unhide' === $action && self::HIDDEN === $status ) {
			return self::APPROVED;
		}
		return '';
	}

	/**
	 * Status filter for the posts list.
	 *
	 * @param mixed $status From the request.
	 * @param bool  $manager The reader moderates the course.
	 * @return string pending | approved | hidden ('approved' for a learner, whatever was asked).
	 */
	public static function list_status( $status, $manager ) {
		if ( $manager && in_array( $status, array( self::PENDING, self::HIDDEN ), true ) ) {
			return (string) $status;
		}
		return self::APPROVED;
	}

	/**
	 * Who gets 'post_reply' for a new reply: the post author and earlier repliers, without the
	 * one who just replied.
	 *
	 * @param int   $author   Post author.
	 * @param int[] $repliers Earlier repliers (visible replies).
	 * @param int   $sender   The new reply's author.
	 * @return int[]
	 */
	public static function reply_recipients( $author, $repliers, $sender ) {
		$out = array();
		foreach ( array_merge( array( (int) $author ), array_map( 'intval', (array) $repliers ) ) as $id ) {
			if ( $id > 0 && $id !== (int) $sender ) {
				$out[ $id ] = $id;
			}
		}
		return array_values( $out );
	}

	/**
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	public static function cut( $text, $max ) {
		$text = (string) $text;
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, (int) $max, 'UTF-8' );
		}
		return substr( $text, 0, (int) $max );
	}
}
