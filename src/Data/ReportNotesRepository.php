<?php
/**
 * 0.14.0: progress report summaries (tq_report_notes).
 *
 * One row per learner, course and chapter (UNIQUE key): save() inserts or replaces the summary
 * in one statement (INSERT ... ON DUPLICATE KEY UPDATE), so two reviewers saving at the same
 * time never create two rows; the last save wins.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportNotesRepository {

	/**
	 * The stored summary of one learner, course and chapter, or null.
	 *
	 * @param int $learner_id Learner.
	 * @param int $course_id  Course.
	 * @param int $chapter_id Chapter.
	 * @return array|null id, learner_id, course_id, chapter_id, summary, updated_by, updated_at.
	 */
	public function find( $learner_id, $course_id, $chapter_id ) {
		global $wpdb;
		$table = Tables::report_notes();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE learner_id = %d AND course_id = %d AND chapter_id = %d", (int) $learner_id, (int) $course_id, (int) $chapter_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * Inserts or replaces the summary (already cleaned and checked by ReportRules).
	 *
	 * @param int    $learner_id Learner.
	 * @param int    $course_id  Course.
	 * @param int    $chapter_id Chapter.
	 * @param string $summary    Summary (0..2000 characters).
	 * @param int    $user_id    Who saved it.
	 * @return array|null The stored row, or null when the database refused it.
	 */
	public function save( $learner_id, $course_id, $chapter_id, $summary, $user_id ) {
		global $wpdb;
		$table = Tables::report_notes();
		$now   = Tables::now();
		$done  = $wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (learner_id, course_id, chapter_id, summary, updated_by, updated_at) VALUES (%d, %d, %d, %s, %d, %s) ON DUPLICATE KEY UPDATE summary = VALUES(summary), updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)", (int) $learner_id, (int) $course_id, (int) $chapter_id, (string) $summary, (int) $user_id, $now ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( false === $done ) {
			return null;
		}
		return $this->find( $learner_id, $course_id, $chapter_id );
	}

	/**
	 * @param array $row Raw row.
	 * @return array
	 */
	private static function normalise( $row ) {
		return array(
			'id'         => (int) $row['id'],
			'learner_id' => (int) $row['learner_id'],
			'course_id'  => (int) $row['course_id'],
			'chapter_id' => (int) $row['chapter_id'],
			'summary'    => (string) $row['summary'],
			'updated_by' => (int) $row['updated_by'],
			'updated_at' => (string) $row['updated_at'],
		);
	}
}
