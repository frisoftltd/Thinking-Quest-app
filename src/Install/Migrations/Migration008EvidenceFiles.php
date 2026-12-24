<?php
/**
 * 0.3.6: evidence files. tq_files holds one row per uploaded file (the bytes are stored in the
 * protected folder, see FileStore). tq_items.file_id is the activity's current file;
 * tq_submissions.file_id is the file that was submitted, frozen with the answers.
 * Running it twice changes nothing.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration008EvidenceFiles implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$files   = Tables::files();

		dbDelta(
			"CREATE TABLE {$files} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  item_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  stored_name varchar(64) NOT NULL,
  original_name varchar(190) NOT NULL,
  mime varchar(40) NOT NULL,
  size_bytes int(10) unsigned NOT NULL,
  sha256 char(64) NOT NULL,
  created_at datetime NOT NULL,
  removed_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY stored_name (stored_name),
  KEY item_id (item_id),
  KEY user_id (user_id)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $files ) ) );
		if ( $found !== $files ) {
			throw new \RuntimeException( 'Table was not created: ' . $files );
		}

		$this->add_column( Tables::items(), 'file_id', 'bigint(20) unsigned DEFAULT NULL AFTER current_submission_id' );
		$this->add_column( Tables::submissions(), 'file_id', 'bigint(20) unsigned DEFAULT NULL AFTER response' );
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
