<?php
/**
 * 0.13.0: the chapter examination ("Level-Up Challenge").
 *
 * - tq_exam_attempts: one attempt of a learner at a chapter's examination. It pins the stored
 *   private version the questions came from (private_version_id) and the version of each slot
 *   (variants: one digit 0..2 per slot, slot 1 first). "At most one draft or submitted attempt per
 *   learner and chapter" is enforced in code (SELECT ... FOR UPDATE in a transaction).
 * - tq_exam_answers: one answer per attempt and slot. Answers change only while the attempt is a
 *   draft; marks and comments are the teacher's (written questions).
 *
 * dbDelta only: no existing row is touched and no notification is sent. Running it twice
 * changes nothing. 0.12.0 ignores these tables (rollback = install the 0.12.0 zip; they stay).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration018Exam implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate  = $wpdb->get_charset_collate();
		$attempts = Tables::exam_attempts();
		$answers  = Tables::exam_answers();

		dbDelta(
			"CREATE TABLE {$attempts} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  learner_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL,
  private_version_id bigint(20) unsigned NOT NULL,
  number smallint(5) unsigned NOT NULL,
  variants char(10) NOT NULL,
  status varchar(12) NOT NULL,
  started_at datetime NOT NULL,
  submitted_at datetime NULL,
  released_at datetime NULL,
  released_by bigint(20) unsigned NULL,
  auto_score smallint(5) NULL,
  written_score smallint(5) NULL,
  total smallint(5) NULL,
  passed tinyint(1) NULL,
  teacher_draft_at datetime NULL,
  PRIMARY KEY  (id),
  KEY learner_chapter (learner_id,chapter_id,status),
  KEY course_chapter (course_id,chapter_id)
) {$collate};"
		);
		dbDelta(
			"CREATE TABLE {$answers} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  attempt_id bigint(20) unsigned NOT NULL,
  slot tinyint(3) unsigned NOT NULL,
  variant tinyint(3) unsigned NOT NULL,
  answer text NOT NULL,
  answered_at datetime NOT NULL,
  auto_points smallint(5) NULL,
  marks varchar(8) NULL,
  comment varchar(1000) NULL,
  marked_by bigint(20) unsigned NULL,
  marked_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY attempt_slot (attempt_id,slot)
) {$collate};"
		);

		foreach ( array( $attempts, $answers ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				throw new \RuntimeException( 'Migration 18 did not complete.' );
			}
		}
	}
}
