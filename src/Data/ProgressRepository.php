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
	 * 0.7.0: the learner's last place, or null. Read apart from find()/find_for() so the place
	 * never appears in the progress record answers. Needs Migration012.
	 *
	 * @param int $id Record id.
	 * @return array|null Row with the resume_* columns.
	 */
	public function position( $id ) {
		global $wpdb;
		$table = Tables::progress();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT resume_kind, resume_key, resume_step, resume_field, resume_content_version_id, resume_at FROM {$table} WHERE id = %d", (int) $id ),
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * 0.8.0: the learner's records in one course with their last place (Home: the chapter used
	 * last and the old single place). One query. Needs Migration012.
	 *
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 * @return array<int, array> chapter id => row (id, chapter_id and the resume_* columns).
	 */
	public function places_for_course( $course_id, $user_id ) {
		global $wpdb;
		if ( (int) $course_id <= 0 || (int) $user_id <= 0 ) {
			return array();
		}
		$table = Tables::progress();
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, chapter_id, resume_kind, resume_key, resume_step, resume_field, resume_content_version_id, resume_at FROM {$table} WHERE course_id = %d AND user_id = %d", (int) $course_id, (int) $user_id ),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['chapter_id'] ] = $row;
		}
		return $out;
	}

	/**
	 * 0.7.0: stores the learner's last place (no text). Needs Migration012.
	 *
	 * @param int   $id                 Record id.
	 * @param array $place              ResumeRules::clean() result.
	 * @param int   $content_version_id The item's content version (0 when none).
	 * @return bool
	 */
	public function save_position( $id, $place, $content_version_id ) {
		global $wpdb;
		$result = $wpdb->update(
			Tables::progress(),
			array(
				'resume_kind'               => (string) $place['kind'],
				'resume_key'                => '' === $place['key'] ? null : (string) $place['key'],
				'resume_step'               => '' === $place['step'] ? null : (string) $place['step'],
				'resume_field'              => '' === $place['field'] ? null : (string) $place['field'],
				'resume_content_version_id' => $content_version_id > 0 ? (int) $content_version_id : null,
				'resume_at'                 => Tables::now(),
			),
			array( 'id' => (int) $id ),
			array( '%s', '%s', '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);
		return false !== $result;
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
