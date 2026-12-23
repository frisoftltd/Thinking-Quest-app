<?php
/**
 * Plugin capabilities.
 *
 * tq_manage is given to the administrator role by Migration 003.
 * tq_view_private_records is given to nobody automatically: an administrator grants it to
 * one named user. It is read from the user's own stored capabilities (never has_cap), so a
 * multisite super admin does not get it silently.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Access;

use Tangnest\ThinkingQuest\Data\AuditLog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Capabilities {

	const MANAGE       = 'tq_manage';
	const VIEW_PRIVATE = 'tq_view_private_records';

	/**
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function can_manage( $user_id ) {
		return (int) $user_id > 0 && user_can( (int) $user_id, self::MANAGE );
	}

	/**
	 * Own stored capability only.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public static function has_private_access( $user_id ) {
		if ( (int) $user_id <= 0 ) {
			return false;
		}
		$user = get_userdata( (int) $user_id );
		return $user instanceof \WP_User && ! empty( $user->caps[ self::VIEW_PRIVATE ] );
	}

	/**
	 * @param int      $user_id  Target user.
	 * @param int      $actor_id Administrator making the change.
	 * @param AuditLog $audit    Audit log.
	 * @return bool True when changed.
	 */
	public static function grant_private_access( $user_id, $actor_id, AuditLog $audit ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof \WP_User || self::has_private_access( $user->ID ) ) {
			return false;
		}
		$user->add_cap( self::VIEW_PRIVATE, true );
		$audit->log( $actor_id, 'private_access_granted', 'user', $user->ID, '0', '1' );
		return true;
	}

	/**
	 * @param int      $user_id  Target user.
	 * @param int      $actor_id Administrator making the change.
	 * @param AuditLog $audit    Audit log.
	 * @return bool True when changed.
	 */
	public static function revoke_private_access( $user_id, $actor_id, AuditLog $audit ) {
		$user = get_userdata( (int) $user_id );
		if ( ! $user instanceof \WP_User || ! isset( $user->caps[ self::VIEW_PRIVATE ] ) ) {
			return false;
		}
		$user->remove_cap( self::VIEW_PRIVATE );
		$audit->log( $actor_id, 'private_access_revoked', 'user', $user->ID, '1', '0' );
		return true;
	}

	/**
	 * Users who hold tq_view_private_records on this site.
	 *
	 * @return \WP_User[]
	 */
	public static function private_access_holders() {
		global $wpdb;
		$users = get_users(
			array(
				'meta_key'     => $wpdb->get_blog_prefix() . 'capabilities', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'   => '"' . self::VIEW_PRIVATE . '"', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'meta_compare' => 'LIKE',
				'number'       => 100,
			)
		);
		return array_values(
			array_filter(
				$users,
				static function ( $user ) {
					return self::has_private_access( $user->ID );
				}
			)
		);
	}
}
