<?php
/**
 * 0.10.0: live classes and notifications.
 *
 * - New table tq_sessions: one planned live class (a Google Meet link pasted by the teacher).
 *   Times are stored in UTC. Rows are never deleted: a cancelled class keeps its row.
 * - New table tq_notifications: one in-app notification for one user.
 *
 * dbDelta only: no existing row is touched. Running it twice changes nothing. 0.9.3 ignores
 * both tables (rollback = install the 0.9.3 zip; the tables stay).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration015LiveClasses implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate  = $wpdb->get_charset_collate();
		$sessions = Tables::sessions();
		$notes    = Tables::notifications();

		dbDelta(
			"CREATE TABLE {$sessions} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NULL,
  title varchar(160) NOT NULL,
  starts_at datetime NOT NULL,
  minutes smallint(5) unsigned NOT NULL,
  meet_url varchar(255) NOT NULL,
  note varchar(500) NOT NULL DEFAULT '',
  status varchar(12) NOT NULL DEFAULT 'planned',
  created_by bigint(20) unsigned NOT NULL,
  mirror_post_id bigint(20) unsigned NULL,
  reminded_at datetime NULL,
  request_id varchar(64) NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY course_request (course_id,request_id),
  KEY course_starts (course_id,starts_at)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$notes} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  type varchar(32) NOT NULL,
  title varchar(160) NOT NULL,
  body varchar(500) NOT NULL DEFAULT '',
  url varchar(255) NOT NULL DEFAULT '',
  ref_type varchar(32) NOT NULL DEFAULT '',
  ref_id bigint(20) unsigned NOT NULL DEFAULT 0,
  read_at datetime NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_read (user_id,read_at),
  KEY ref (ref_type,ref_id)
) {$collate};"
		);

		$found_s = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $sessions ) ) );
		$found_n = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $notes ) ) );
		$column  = $found_s === $sessions ? $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$sessions} LIKE %s", 'reminded_at' ) ) : ''; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $found_s !== $sessions || $found_n !== $notes || 'reminded_at' !== $column ) {
			throw new \RuntimeException( 'Migration 15 did not complete.' );
		}
	}
}
