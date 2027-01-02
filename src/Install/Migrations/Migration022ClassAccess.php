<?php
/**
 * 0.17.0: classroom access.
 *
 * - tq_sessions.classroom_id and tq_posts.classroom_id (NULL = whole course). Every existing
 *   live class and discussion topic stays "Whole course".
 * - tq_class_access: the per-course switch "Teachers see only their own classrooms". One row
 *   per course that has ever been switched; no row = off. Turning it on or off never changes a
 *   learner's work, message, review, placement or classroom.
 *
 * The switch starts off for every course, so nothing changes until an administrator turns it
 * on. ALTER TABLE only adds columns when missing; running it twice changes nothing; no
 * notification is sent. 0.16.0 ignores the new columns and table (rollback = install the 0.16.0
 * zip; they stay, and instructors see the whole course again).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration022ClassAccess implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$this->add_column( Tables::sessions(), 'classroom_id', 'bigint(20) unsigned NULL DEFAULT NULL' );
		$this->add_column( Tables::posts(), 'classroom_id', 'bigint(20) unsigned NULL DEFAULT NULL' );

		$collate = $wpdb->get_charset_collate();
		$access  = Tables::class_access();
		dbDelta(
			"CREATE TABLE {$access} (
  course_id bigint(20) unsigned NOT NULL,
  private_on tinyint(1) unsigned NOT NULL DEFAULT 0,
  changed_by bigint(20) unsigned NOT NULL DEFAULT 0,
  changed_at datetime NOT NULL,
  PRIMARY KEY  (course_id)
) ENGINE=InnoDB {$collate};"
		);
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $access ) ) );
		if ( $found !== $access ) {
			throw new \RuntimeException( 'Migration 22 did not complete.' );
		}
	}

	/**
	 * Adds a column when it is missing.
	 *
	 * @param string $table      Table.
	 * @param string $column     Column name (fixed text, never from a request).
	 * @param string $definition Column definition (fixed text).
	 */
	private function add_column( $table, $column, $definition ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column names are fixed.
		$exists = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} LIKE %s", $column ) );
		if ( $exists === $column ) {
			return;
		}
		if ( false === $wpdb->query( "ALTER TABLE {$table} ADD COLUMN {$column} {$definition}" ) ) {
			throw new \RuntimeException( 'Column was not added: ' . $table . '.' . $column );
		}
		// phpcs:enable
	}
}
