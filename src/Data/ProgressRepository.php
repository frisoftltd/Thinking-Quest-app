<?php
/**
 * Learner progress records (one per course, user and chapter).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProgressRepository {

	const STATUS_STARTED = 'started';

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables.

	/**
	 * @param int $id Record id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::progress();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A );
		return $row ? $this->normalise( $row ) : null;
	}

	/**
	 * @param int $course_id  Course id.
	 * @param int $user_id    User id.
	 * @param int $chapter_id Chapter id.
	 * @return array|null
	 */
	public function find_for( $course_id, $user_id, $chapter_id ) {
		global $wpdb;
		$table = Tables::progress();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE course_id = %d AND user_id = %d AND chapter_id = %d",
				(int) $course_id,
				(int) $user_id,
				(int) $chapter_id
			),
			ARRAY_A
		);
		return $row ? $this->normalise( $row ) : null;
	}

	/**
	 * Creates the record if it is missing; the unique key makes this safe under concurrency.
	 *
	 * @param int $course_id  Course id.
	 * @param int $user_id    User id.
	 * @param int $chapter_id Chapter id.
	 * @return array|null
	 */
	public function create_if_missing( $course_id, $user_id, $chapter_id ) {
		global $wpdb;
		if ( $course_id <= 0 || $user_id <= 0 || $chapter_id <= 0 ) {
			return null;
		}

		$existing = $this->find_for( $course_id, $user_id, $chapter_id );
		if ( $existing ) {
			return $existing;
		}

		$table = Tables::progress();
		$now   = Tables::now();
		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$table} (course_id, user_id, chapter_id, status, lock_version, created_at, updated_at) VALUES (%d, %d, %d, %s, 0, %s, %s)",
				(int) $course_id,
				(int) $user_id,
				(int) $chapter_id,
				self::STATUS_STARTED,
				$now,
				$now
			)
		);

		return $this->find_for( $course_id, $user_id, $chapter_id );
	}

	/**
	 * @param array $row Database row.
	 * @return array
	 */
	private function normalise( $row ) {
		return array(
			'id'           => (int) $row['id'],
			'course_id'    => (int) $row['course_id'],
			'user_id'      => (int) $row['user_id'],
			'chapter_id'   => (int) $row['chapter_id'],
			'status'       => (string) $row['status'],
			'lock_version' => (int) $row['lock_version'],
			'created_at'   => (string) $row['created_at'],
			'updated_at'   => (string) $row['updated_at'],
		);
	}
}
