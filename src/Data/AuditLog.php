<?php
/**
 * Append-only audit log. This class has no update or delete. Never store learner text here.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AuditLog {

	/**
	 * @param int        $actor_id    User who acted (0 = system).
	 * @param string     $action      Short action key, e.g. mapping_changed.
	 * @param string     $object_type Object type, e.g. chapter, progress, user, lesson.
	 * @param int        $object_id   Object id.
	 * @param mixed|null $old_value   Old value (ids and flags only).
	 * @param mixed|null $new_value   New value (ids and flags only).
	 * @return bool
	 */
	public function log( $actor_id, $action, $object_type, $object_id, $old_value = null, $new_value = null ) {
		global $wpdb;
		$result = $wpdb->insert(
			Tables::audit(),
			array(
				'actor_id'    => max( 0, (int) $actor_id ),
				'action'      => substr( (string) $action, 0, 64 ),
				'object_type' => substr( (string) $object_type, 0, 32 ),
				'object_id'   => max( 0, (int) $object_id ),
				'old_value'   => $this->encode( $old_value ),
				'new_value'   => $this->encode( $new_value ),
				'created_at'  => Tables::now(),
			),
			array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
		);
		if ( false === $result ) {
			error_log( '[Tangnest Thinking Quest] Audit log write failed for action ' . $action ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return false !== $result;
	}

	/**
	 * Latest entries for the settings screen.
	 *
	 * @param int $limit Number of rows.
	 * @return array[]
	 */
	public function latest( $limit = 20 ) {
		global $wpdb;
		$table = Tables::audit();
		return (array) $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", max( 1, (int) $limit ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
	}

	/**
	 * @param mixed $value Value.
	 * @return string|null
	 */
	private function encode( $value ) {
		if ( null === $value ) {
			return null;
		}
		if ( is_scalar( $value ) ) {
			return (string) $value;
		}
		return wp_json_encode( $value );
	}
}
