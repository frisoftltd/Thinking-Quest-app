<?php
/**
 * 0.8.0: saved places per activity and project stage.
 *
 * One row per learner, chapter and item (activity-N or stage-N): the step, the Activity 2
 * prediction and trial, the field that had the focus and the item's content version. No text
 * is stored here: the text comes back from the item's draft. Existing places stay in the
 * tq_progress resume columns (no data is copied); the code falls back to them when an item has
 * no row yet.
 *
 * Running it twice changes nothing (CREATE TABLE through dbDelta). 0.7.1 never reads this table.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration013Places implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$table   = Tables::places();

		dbDelta(
			"CREATE TABLE {$table} (
  course_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL,
  item_key varchar(40) NOT NULL,
  step varchar(20) NULL DEFAULT NULL,
  prediction tinyint(3) unsigned NULL DEFAULT NULL,
  trial tinyint(3) unsigned NULL DEFAULT NULL,
  field varchar(64) NULL DEFAULT NULL,
  content_version_id bigint(20) unsigned NULL DEFAULT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (course_id,user_id,chapter_id,item_key),
  KEY user_chapter (user_id,chapter_id,updated_at)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $found !== $table ) {
			throw new \RuntimeException( 'Table was not created: ' . $table );
		}
	}
}
