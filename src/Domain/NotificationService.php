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
		$result           = $this->repo->page( $user_id, $page );
		$result['unread'] = $this->repo->unread( $user_id );
		return $result;
	}

	/**
	 * @param int $user_id User.
	 * @return int
	 */
	public function unread( $user_id ) {
		return $this->repo->unread( $user_id );
	}

	/**
	 * @param int        $user_id User.
	 * @param int[]|null $ids     Ids, or null for all.
	 * @return int Unread left.
	 */
	public function mark_read( $user_id, $ids ) {
		$this->repo->mark_read( $user_id, $ids );
		return $this->repo->unread( $user_id );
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
		return $this->repo->unread( $user_id );
	}
}
