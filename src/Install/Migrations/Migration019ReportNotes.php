<?php
/**
 * 0.14.0: progress reports.
 *
 * - tq_report_notes: the "Report summary" a course reviewer writes for one learner, course and
 *   chapter (0..2000 characters). One row per learner, course and chapter (UNIQUE key); saving
 *   again replaces the summary and records who saved it and when.
 *
 * dbDelta only: no existing row is touched and no notification is sent. Running it twice
 * changes nothing. 0.13.0 ignores this table (rollback = install the 0.13.0 zip; it stays).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration019ReportNotes implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$notes   = Tables::report_notes();

		dbDelta(
			"CREATE TABLE {$notes} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  learner_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL,
  summary text NOT NULL,
  updated_by bigint(20) unsigned NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY learner_course_chapter (learner_id,course_id,chapter_id)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $notes ) ) );
		if ( $found !== $notes ) {
			throw new \RuntimeException( 'Migration 19 did not complete.' );
		}
	}
}
