<?php
/**
 * Chapters and their Tutor LMS mapping.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ChapterRepository {

	const STATUS_PUBLISHED   = 'published';
	const STATUS_UNPUBLISHED = 'unpublished';

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables.

	/**
	 * @param int $id Chapter id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::chapters();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A );
		return $row ? $this->normalise( $row ) : null;
	}

	/**
	 * @param string $programme_slug Programme slug.
	 * @param string $chapter_slug   Chapter slug.
	 * @return array|null
	 */
	public function find_by_slug( $programme_slug, $chapter_slug ) {
		global $wpdb;
		$chapters   = Tables::chapters();
		$programmes = Tables::programmes();
		$row        = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT c.* FROM {$chapters} c INNER JOIN {$programmes} p ON p.id = c.programme_id WHERE p.slug = %s AND c.slug = %s",
				(string) $programme_slug,
				(string) $chapter_slug
			),
			ARRAY_A
		);
		return $row ? $this->normalise( $row ) : null;
	}

	/**
	 * @param int $lesson_id Tutor lesson id.
	 * @return array|null
	 */
	public function find_by_lesson( $lesson_id ) {
		global $wpdb;
		if ( (int) $lesson_id <= 0 ) {
			return null;
		}
		$table = Tables::chapters();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE tutor_lesson_id = %d", (int) $lesson_id ), ARRAY_A );
		return $row ? $this->normalise( $row ) : null;
	}

	/**
	 * Mapped chapters of a Tutor course.
	 *
	 * @param int $course_id Tutor course id.
	 * @return array[]
	 */
	public function find_mapped_by_course( $course_id ) {
		global $wpdb;
		if ( (int) $course_id <= 0 ) {
			return array();
		}
		$table = Tables::chapters();
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE tutor_course_id = %d AND tutor_lesson_id IS NOT NULL", (int) $course_id ),
			ARRAY_A
		);
		return array_map( array( $this, 'normalise' ), (array) $rows );
	}

	/**
	 * @return array[]
	 */
	public function all() {
		global $wpdb;
		$table = Tables::chapters();
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY programme_id, position, id", ARRAY_A );
		return array_map( array( $this, 'normalise' ), (array) $rows );
	}

	/**
	 * Sets or clears the mapping. Returns false on a database error (for example a duplicate lesson).
	 *
	 * @param int      $id        Chapter id.
	 * @param int|null $course_id Tutor course id, or null to clear.
	 * @param int|null $lesson_id Tutor lesson id, or null to clear.
	 * @return bool
	 */
	public function set_mapping( $id, $course_id, $lesson_id ) {
		global $wpdb;
		$result = $wpdb->update(
			Tables::chapters(),
			array(
				'tutor_course_id' => null === $course_id ? null : (int) $course_id,
				'tutor_lesson_id' => null === $lesson_id ? null : (int) $lesson_id,
			),
			array( 'id' => (int) $id ),
			array( '%d', '%d' ),
			array( '%d' )
		);
		return false !== $result;
	}

	/**
	 * @param int $programme_id Programme id.
	 * @return string Empty when not found.
	 */
	public function programme_slug( $programme_id ) {
		global $wpdb;
		$table = Tables::programmes();
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT slug FROM {$table} WHERE id = %d", (int) $programme_id ) );
	}

	/**
	 * @param int $programme_id Programme id.
	 * @return string Empty when not found.
	 */
	public function programme_title( $programme_id ) {
		global $wpdb;
		$table = Tables::programmes();
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT title FROM {$table} WHERE id = %d", (int) $programme_id ) );
	}

	/**
	 * @param array $row Database row.
	 * @return array
	 */
	private function normalise( $row ) {
		return array(
			'id'              => (int) $row['id'],
			'programme_id'    => (int) $row['programme_id'],
			'slug'            => (string) $row['slug'],
			'position'        => (int) $row['position'],
			'title'           => (string) $row['title'],
			'tutor_course_id' => null === $row['tutor_course_id'] ? 0 : (int) $row['tutor_course_id'],
			'tutor_lesson_id' => null === $row['tutor_lesson_id'] ? 0 : (int) $row['tutor_lesson_id'],
			// 0.3.0 column; missing before Migration004 has run.
			'published_version_id' => empty( $row['published_version_id'] ) ? 0 : (int) $row['published_version_id'],
			// 0.6.0 column; missing before Migration011 has run.
			'activity_version_id'  => empty( $row['activity_version_id'] ) ? 0 : (int) $row['activity_version_id'],
			// 0.7.0 column; missing before Migration012 has run (then every chapter is published).
			'status'               => ( isset( $row['status'] ) && self::STATUS_UNPUBLISHED === $row['status'] ) ? self::STATUS_UNPUBLISHED : self::STATUS_PUBLISHED,
		);
	}

	/**
	 * 0.7.0: false for the placeholder chapters (2 to 6). The server refuses every request for
	 * an unpublished chapter (AccessService), not only the menu.
	 *
	 * @param array $chapter Normalised chapter.
	 * @return bool
	 */
	public static function is_published( $chapter ) {
		return ! isset( $chapter['status'] ) || self::STATUS_UNPUBLISHED !== $chapter['status'];
	}

	/**
	 * 0.7.0: published chapters only, in order (Settings and the lesson editor button).
	 *
	 * @return array[]
	 */
	public function published() {
		return array_values( array_filter( $this->all(), array( self::class, 'is_published' ) ) );
	}

	/**
	 * @param array $chapter Normalised chapter.
	 * @return bool
	 */
	public static function is_mapped( $chapter ) {
		return ! empty( $chapter['tutor_course_id'] ) && ! empty( $chapter['tutor_lesson_id'] );
	}
}
