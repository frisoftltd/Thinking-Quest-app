<?php
/**
 * 0.11.0: the messages and discussions services for the menus and page chrome (left menu, phone
 * bar, Home hero, Class overview), read once per request. Nothing here decides who may read:
 * the services and the REST routes do.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CommsState {

	/** @var MessageService|null */
	private static $messages = null;

	/** @var DiscussionService|null */
	private static $discussions = null;

	/** @var array|null */
	private static $counts = null;

	/**
	 * @param MessageService    $messages    Messages.
	 * @param DiscussionService $discussions Discussions.
	 */
	public static function init( MessageService $messages, DiscussionService $discussions ) {
		self::$messages    = $messages;
		self::$discussions = $discussions;
		self::$counts      = null;
	}

	/**
	 * On for this request: setting on, schema 16, logged in.
	 *
	 * @return bool
	 */
	public static function active() {
		return null !== self::$messages && MessageService::active() && function_exists( 'is_user_logged_in' ) && is_user_logged_in();
	}

	/**
	 * @return MessageService|null
	 */
	public static function messages() {
		return self::$messages;
	}

	/**
	 * @return DiscussionService|null
	 */
	public static function discussions() {
		return self::$discussions;
	}

	/**
	 * Counts for the current user: unread messages as a learner and as a teacher, waiting posts.
	 *
	 * @return array{messages: int, teacher: int, waiting: int}
	 */
	public static function counts() {
		if ( ! self::active() ) {
			return array( 'messages' => 0, 'teacher' => 0, 'waiting' => 0 );
		}
		if ( null === self::$counts ) {
			$unread       = self::$messages->unread_counts();
			self::$counts = array(
				'messages' => (int) $unread['learner'],
				'teacher'  => (int) $unread['teacher'],
				'waiting'  => self::$discussions->waiting_count(),
			);
		}
		return self::$counts;
	}
}
