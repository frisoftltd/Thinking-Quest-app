<?php
/**
 * 0.10.0: in-app notifications (table tq_notifications). Tutor Pro's own notifications table is
 * not used.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Domain\NotificationRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NotificationRepository {

	/**
	 * Creates one notification per user, at most once per user, type and reference in the
	 * same minute. Returns the users who got a new row.
	 *
	 * @param int[]  $user_ids Users.
	 * @param string $type     Type.
	 * @param string $title    Title.
	 * @param string $body     Body.
	 * @param string $url      Link.
	 * @param string $ref_type Reference type.
	 * @param int    $ref_id   Reference id.
	 * @return int[]
	 */
	public function create( $user_ids, $type, $title, $body, $url, $ref_type, $ref_id ) {
		global $wpdb;
		$users = NotificationRules::to_create( $user_ids, array() );
		if ( ! $users ) {
			return array();
		}
		$table   = Tables::notifications();
		$now     = Tables::now();
		$in      = implode( ',', array_fill( 0, count( $users ), '%d' ) );
		$args    = array_merge( array( (string) $type, (string) $ref_type, (int) $ref_id, NotificationRules::minute_start( $now ) ), $users );
		$already = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$table} WHERE type = %s AND ref_type = %s AND ref_id = %d AND created_at >= %s AND user_id IN ({$in})", $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$users   = NotificationRules::to_create( $users, (array) $already );
		$made    = array();
		foreach ( array_chunk( $users, 200 ) as $chunk ) {
			$values = array();
			$params = array();
			foreach ( $chunk as $user ) {
				$values[] = '(%d, %s, %s, %s, %s, %s, %d, %s)';
				array_push(
					$params,
					$user,
					(string) $type,
					NotificationRules::cut( $title, NotificationRules::TITLE_MAX ),
					NotificationRules::cut( $body, NotificationRules::BODY_MAX ),
					NotificationRules::cut( $url, NotificationRules::URL_MAX ),
					(string) $ref_type,
					(int) $ref_id,
					$now
				);
			}
			$ok = $wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (user_id, type, title, body, url, ref_type, ref_id, created_at) VALUES " . implode( ',', $values ), $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( false !== $ok ) {
				$made = array_merge( $made, $chunk );
			}
		}
		return $made;
	}

	/**
	 * Newest first, 20 a page (one more is read to know if there is a next page).
	 *
	 * @param int $user_id User.
	 * @param int $page    Page (1 = newest).
	 * @return array{items: array[], more: bool}
	 */
	public function page( $user_id, $page ) {
		global $wpdb;
		$table  = Tables::notifications();
		$offset = ( NotificationRules::page( $page ) - 1 ) * NotificationRules::PAGE;
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT id, type, title, body, url, read_at, created_at, ref_type, ref_id FROM {$table} WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", (int) $user_id, NotificationRules::PAGE + 1, $offset ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows   = (array) $rows;
		$more   = count( $rows ) > NotificationRules::PAGE;
		$items  = array();
		foreach ( array_slice( $rows, 0, NotificationRules::PAGE ) as $row ) {
			$items[] = array(
				'id'         => (int) $row['id'],
				'type'       => (string) $row['type'],
				'title'      => (string) $row['title'],
				'body'       => (string) $row['body'],
				'url'        => (string) $row['url'],
				'read'       => ! empty( $row['read_at'] ),
				'created_at' => (string) $row['created_at'],
				'ref_type'   => (string) $row['ref_type'], // 0.17.0: removed before sending (NotificationService::page()).
				'ref_id'     => (int) $row['ref_id'],
			);
		}
		return array(
			'items' => $items,
			'more'  => $more,
		);
	}

	/**
	 * @param int $user_id User.
	 * @return int
	 */
	public function unread( $user_id ) {
		global $wpdb;
		$table = Tables::notifications();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND read_at IS NULL", (int) $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * 0.17.0: the user's unread notifications with their reference (newest first, at most 500),
	 * for the classroom filter of the unread count.
	 *
	 * @param int $user_id User.
	 * @return array[] id, type, ref_type, ref_id.
	 */
	public function unread_refs( $user_id ) {
		global $wpdb;
		$table = Tables::notifications();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, type, ref_type, ref_id FROM {$table} WHERE user_id = %d AND read_at IS NULL ORDER BY id DESC LIMIT 500", (int) $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array(
				'id'       => (int) $r['id'],
				'type'     => (string) $r['type'],
				'ref_type' => (string) $r['ref_type'],
				'ref_id'   => (int) $r['ref_id'],
			);
		}
		return $out;
	}

	/**
	 * Marks the user's own notifications read (ids of other users are ignored).
	 *
	 * @param int        $user_id User.
	 * @param int[]|null $ids     Ids, or null for all.
	 * @return int Rows changed.
	 */
	public function mark_read( $user_id, $ids ) {
		global $wpdb;
		$table = Tables::notifications();
		if ( null === $ids ) {
			return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET read_at = %s WHERE user_id = %d AND read_at IS NULL", Tables::now(), (int) $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$ids = NotificationRules::ids( $ids );
		if ( ! $ids ) {
			return 0;
		}
		$in = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET read_at = %s WHERE user_id = %d AND read_at IS NULL AND id IN ({$in})", array_merge( array( Tables::now(), (int) $user_id ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * 0.11.0: users among $user_ids who still have an unread notification of this type and
	 * reference (coalesced types get no second one until it is read).
	 *
	 * @param int[]  $user_ids Users.
	 * @param string $type     Type.
	 * @param string $ref_type Reference type.
	 * @param int    $ref_id   Reference id.
	 * @return int[]
	 */
	public function unread_holders( $user_ids, $type, $ref_type, $ref_id ) {
		global $wpdb;
		$users = NotificationRules::to_create( $user_ids, array() );
		if ( ! $users ) {
			return array();
		}
		$table = Tables::notifications();
		$in    = implode( ',', array_fill( 0, count( $users ), '%d' ) );
		$args  = array_merge( array( (string) $type, (string) $ref_type, (int) $ref_id ), $users );
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM {$table} WHERE type = %s AND ref_type = %s AND ref_id = %d AND read_at IS NULL AND user_id IN ({$in})", $args ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * 0.11.0: marks the user's notifications about one reference read (opening a conversation).
	 *
	 * @param int    $user_id  User.
	 * @param string $ref_type Reference type.
	 * @param int    $ref_id   Reference id.
	 * @return int Rows changed.
	 */
	public function mark_read_ref( $user_id, $ref_type, $ref_id ) {
		global $wpdb;
		$table = Tables::notifications();
		return (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET read_at = %s WHERE user_id = %d AND ref_type = %s AND ref_id = %d AND read_at IS NULL", Tables::now(), (int) $user_id, (string) $ref_type, (int) $ref_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
