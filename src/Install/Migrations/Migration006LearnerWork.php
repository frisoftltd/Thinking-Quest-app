<?php
/**
 * 0.3.0: learner work. tq_items holds one learner's draft per activity; tq_submissions holds
 * every submitted response (never changed after it is saved, only withdrawn_at is set).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration006LearnerWork implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate     = $wpdb->get_charset_collate();
		$items       = Tables::items();
		$submissions = Tables::submissions();

		dbDelta(
			"CREATE TABLE {$items} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL,
  item_key varchar(40) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  draft longtext NULL,
  current_submission_id bigint(20) unsigned DEFAULT NULL,
  lock_version int(10) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY course_user_chapter_item (course_id,user_id,chapter_id,item_key),
  KEY user_id (user_id),
  KEY chapter_id (chapter_id)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$submissions} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  item_id bigint(20) unsigned NOT NULL,
  revision_no int(10) unsigned NOT NULL,
  content_version_id bigint(20) unsigned NOT NULL DEFAULT 0,
  response longtext NOT NULL,
  request_id varchar(64) NOT NULL,
  submitted_at datetime NOT NULL,
  withdrawn_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY item_revision (item_id,revision_no),
  UNIQUE KEY item_request (item_id,request_id)
) {$collate};"
		);

		foreach ( array( $items, $submissions ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				throw new \RuntimeException( 'Table was not created: ' . $table );
			}
		}
	}
}
