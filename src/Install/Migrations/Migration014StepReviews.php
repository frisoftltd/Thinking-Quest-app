<?php
/**
 * 0.9.0: step-level reviews and learner replies.
 *
 * - tq_reviews gets a `step` column: '' for every existing (item-level) row, which counts for all
 *   steps; predict | test | check | stage for new rows. Index item_step (item_id, step, id).
 * - New table tq_replies: a learner's answer to a teacher's question on one step.
 * - tq_items gets the index chapter_status (chapter_id, status, updated_at) for the queue tabs.
 *
 * dbDelta only: no row is rewritten, nothing is deleted. Running it twice changes nothing.
 * 0.8.4 ignores the new column and table.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration014StepReviews implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$reviews = Tables::reviews();
		$replies = Tables::replies();
		$items   = Tables::items();

		// Same definition as migration 10 plus the column and the index (dbDelta adds only what is missing).
		dbDelta(
			"CREATE TABLE {$reviews} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  item_id bigint(20) unsigned NOT NULL,
  submission_id bigint(20) unsigned NOT NULL,
  reviewer_id bigint(20) unsigned NOT NULL,
  decision varchar(20) NOT NULL,
  comment text NULL,
  created_at datetime NOT NULL,
  step varchar(12) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY item_id (item_id,id),
  KEY submission_id (submission_id),
  KEY reviewer_id (reviewer_id),
  KEY item_step (item_id,step,id)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$replies} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  item_id bigint(20) unsigned NOT NULL,
  review_id bigint(20) unsigned NOT NULL,
  step varchar(12) NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  body text NOT NULL,
  request_id varchar(64) NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY item_request (item_id,request_id),
  KEY item_step (item_id,step,id),
  KEY review_id (review_id)
) {$collate};"
		);

		// Indexes added by hand when missing (some dbDelta versions skip a key on an existing table).
		$wpdb->suppress_errors( true );
		$has = $wpdb->get_var( $wpdb->prepare( "SHOW INDEX FROM {$items} WHERE Key_name = %s", 'chapter_status' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $has ) {
			$wpdb->query( "ALTER TABLE {$items} ADD KEY chapter_status (chapter_id,status,updated_at)" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$has = $wpdb->get_var( $wpdb->prepare( "SHOW INDEX FROM {$reviews} WHERE Key_name = %s", 'item_step' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $has ) {
			$wpdb->query( "ALTER TABLE {$reviews} ADD KEY item_step (item_id,step,id)" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$wpdb->suppress_errors( false );

		$column = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$reviews} LIKE %s", 'step' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$found  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $replies ) ) );
		$index  = $wpdb->get_var( $wpdb->prepare( "SHOW INDEX FROM {$items} WHERE Key_name = %s", 'chapter_status' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( 'step' !== $column || $found !== $replies || ! $index ) {
			throw new \RuntimeException( 'Migration 14 did not complete.' );
		}
	}
}
