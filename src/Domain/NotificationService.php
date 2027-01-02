<?php
/**
 * 0.10.0: in-app notifications (the bell) and the optional e-mail copy.
 *
 * - Live classes: learners only (the caller passes learner ids).
 * - 0.11.0: messages and discussions also reach teachers. These types are coalesced: no second
 *   unread notification for the same user, type and reference.
 * - Idempotent per user, type and reference within the same minute (NotificationRepository).
 * - E-mail copy per type, off by default (Settings::notify_email()), sent with wp_mail().
 *   No learner text is logged.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Data\NotificationRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NotificationService {

	/** @var NotificationRepository */
	private $repo;

	public function __construct( NotificationRepository $repo ) {
		$this->repo = $repo;
	}

	/**
	 * Notifications are on: the "New Home dashboard" setting is on and the schema is 15.
	 *
	 * @return bool
	 */
	public static function active() {
		return Settings::home_dashboard() && Migrator::live_ready();
	}

	/**
	 * Creates the notification for the users (and the e-mail copy when that type is ticked).
	 *
	 * @param int[]  $user_ids Learners.
	 * @param string $type     NotificationRules type.
	 * @param string $title    Title.
	 * @param string $body     Body.
	 * @param string $url      Link.
	 * @param string $ref_type Reference type.
	 * @param int    $ref_id   Reference id.
	 * @return int Users notified.
	 */
	public function notify( $user_ids, $type, $title, $body, $url, $ref_type, $ref_id ) {
		if ( ! in_array( $type, NotificationRules::types(), true ) ) {
			return 0;
		}
		if ( in_array( $type, NotificationRules::coalesced(), true ) ) {
			$user_ids = NotificationRules::to_create( $user_ids, $this->repo->unread_holders( $user_ids, $type, $ref_type, $ref_id ) );
		}
		$made = $this->repo->create( $user_ids, $type, $title, $body, $url, $ref_type, $ref_id );
		if ( $made && in_array( $type, Settings::notify_email(), true ) && function_exists( 'wp_mail' ) ) {
			foreach ( $made as $user_id ) {
				$user = get_userdata( (int) $user_id );
				if ( ! $user || ! isset( $user->user_email ) || ! is_email( $user->user_email ) ) {
					continue;
				}
				wp_mail( $user->user_email, $title, $body . "\n\n" . $url );
			}
		}
		return count( $made );
	}

	/**
	 * @param int $user_id User.
	 * @param int $page    Page.
	 * @return array{items: array[], more: bool, unread: int}
	 */
	public function page( $user_id, $page ) {
		$result = $this->repo->page( $user_id, $page );
		$keep   = array();
		$hidden = array();
		foreach ( $result['items'] as $item ) {
			// 0.17.0: a notification about a learner the user may no longer see (moved to another
			// classroom, or the teacher changed) is left out, and marked read if it was unread.
			if ( $this->filter && ! call_user_func( $this->filter, $item, (int) $user_id ) ) {
				if ( ! $item['read'] ) {
					$hidden[] = (int) $item['id'];
				}
				continue;
			}
			unset( $item['ref_type'], $item['ref_id'] );
			$keep[] = $item;
		}
		if ( $hidden ) {
			$this->repo->mark_read( $user_id, $hidden );
		}
		$result['items']  = $keep;
		$result['unread'] = $this->unread( $user_id );
		return $result;
	}

	/** @var callable|null 0.17.0: function( array $item, int $user_id ): bool (true = show). */
	private $filter = null;

	/**
	 * 0.17.0: hides notifications about learners outside the user's classrooms.
	 *
	 * @param callable $filter Filter.
	 */
	public function set_filter( callable $filter ) {
		$this->filter = $filter;
		self::$shared = $this;
	}

	/** @var NotificationService|null 0.17.0: the filtered service, for the bell's count. */
	private static $shared = null;

	/**
	 * 0.17.0: the unread count shown on the bell (filtered when a filter is set).
	 *
	 * @param int $user_id User.
	 * @return int
	 */
	public static function unread_for( $user_id ) {
		return self::$shared ? self::$shared->unread( $user_id ) : ( new NotificationRepository() )->unread( $user_id );
	}

	/**
	 * Unread notifications the user may still see. 0.17.0: unread notifications about learners
	 * the user may no longer see are marked read first (never deleted), so the count never
	 * counts them.
	 *
	 * @param int $user_id User.
	 * @return int
	 */
	public function unread( $user_id ) {
		if ( $this->filter && ( ! $this->filter instanceof \Tangnest\ThinkingQuest\Access\NoteScope || $this->filter->active() ) ) {
			$hidden = array();
			foreach ( $this->repo->unread_refs( $user_id ) as $item ) {
				if ( ! call_user_func( $this->filter, $item, (int) $user_id ) ) {
					$hidden[] = (int) $item['id'];
				}
			}
			if ( $hidden ) {
				$this->repo->mark_read( $user_id, $hidden );
			}
		}
		return $this->repo->unread( $user_id );
	}

	/**
	 * @param int        $user_id User.
	 * @param int[]|null $ids     Ids, or null for all.
	 * @return int Unread left.
	 */
	public function mark_read( $user_id, $ids ) {
		$this->repo->mark_read( $user_id, $ids );
		return $this->unread( $user_id );
	}

	/**
	 * 0.11.0: the user's notifications about one reference are read (conversation opened).
	 *
	 * @param int    $user_id  User.
	 * @param string $ref_type Reference type.
	 * @param int    $ref_id   Reference id.
	 * @return int Unread left.
	 */
	public function mark_read_ref( $user_id, $ref_type, $ref_id ) {
		$this->repo->mark_read_ref( $user_id, $ref_type, $ref_id );
		return $this->unread( $user_id );
	}
}
