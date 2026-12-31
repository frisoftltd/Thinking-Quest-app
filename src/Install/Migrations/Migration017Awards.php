<?php
/**
 * 0.12.0: thinking badges.
 *
 * - tq_awards: one badge given by a teacher to a learner for one chapter, with the evidence it
 *   rests on, the independence and the teacher's explanation. A revoked award keeps its row
 *   (revoked_at set). "One active award per learner, chapter and badge" is enforced in code
 *   (a revoked badge can be awarded again). seen_at marks that the learner saw the celebration.
 *
 * dbDelta only: no existing row is touched and no notification is sent. Running it twice
 * changes nothing. 0.11.0 ignores this table (rollback = install the 0.11.0 zip; it stays).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration017Awards implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$awards  = Tables::awards();

		dbDelta(
			"CREATE TABLE {$awards} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  learner_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL,
  badge varchar(16) NOT NULL,
  independence varchar(16) NOT NULL,
  evidence_type varchar(24) NOT NULL DEFAULT '',
  evidence_id bigint(20) unsigned NOT NULL DEFAULT 0,
  evidence_step varchar(32) NOT NULL DEFAULT '',
  explanation varchar(500) NOT NULL,
  awarded_by bigint(20) unsigned NOT NULL,
  awarded_at datetime NOT NULL,
  request_id varchar(40) NOT NULL,
  seen_at datetime NULL,
  revoked_at datetime NULL,
  revoked_by bigint(20) unsigned NULL,
  revoke_reason varchar(300) NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY request_id (request_id),
  KEY learner_chapter (learner_id,chapter_id,badge),
  KEY course_chapter (course_id,chapter_id)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $awards ) ) );
		if ( $found !== $awards ) {
			throw new \RuntimeException( 'Migration 17 did not complete.' );
		}
	}
}
