<?php
/**
 * 0.7.0: the learner workspace.
 *
 * - tq_progress gets the learner's last place (kind, key, step, field, the item's content
 *   version and a time). No text is stored there: the text comes back from the item's draft.
 * - tq_chapters gets a status (published | unpublished). Chapter 1 keeps 'published' (the
 *   column default); chapters 2 to 6 are added as unpublished placeholders with no mapping
 *   and no content.
 * - tq_private_content keeps the private chapter files an administrator uploads (answers,
 *   rubrics, teacher probes). Stored rows are only ever added; pending rows expire.
 *
 * Running it twice changes nothing: columns are added only when missing, CREATE TABLE goes
 * through dbDelta and the placeholders use INSERT IGNORE on the unique (programme, slug).
 * 0.6.0 ignores all of it (its own code never reads these columns or this table).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration012Workspace implements Migration {

	/** Placeholder chapters: number => slug. Titles are "Chapter N". */
	const PLACEHOLDERS = array(
		2 => 'chapter-02',
		3 => 'chapter-03',
		4 => 'chapter-04',
		5 => 'chapter-05',
		6 => 'chapter-06',
	);

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$progress = Tables::progress();
		$chapters = Tables::chapters();

		$this->add_column( $progress, 'resume_kind', 'varchar(20) NULL DEFAULT NULL' );
		$this->add_column( $progress, 'resume_key', 'varchar(40) NULL DEFAULT NULL' );
		$this->add_column( $progress, 'resume_step', 'varchar(20) NULL DEFAULT NULL' );
		$this->add_column( $progress, 'resume_field', 'varchar(64) NULL DEFAULT NULL' );
		$this->add_column( $progress, 'resume_content_version_id', 'bigint(20) unsigned NULL DEFAULT NULL' );
		$this->add_column( $progress, 'resume_at', 'datetime NULL DEFAULT NULL' );

		$this->add_column( $chapters, 'status', "varchar(20) NOT NULL DEFAULT 'published'" );

		$this->placeholders();
		$this->private_table();
	}

	private function placeholders() {
		global $wpdb;
		$chapters   = Tables::chapters();
		$programmes = Tables::programmes();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are fixed.
		$programme_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$programmes} WHERE slug = %s", Migration002Seed::PROGRAMME_SLUG ) );
		if ( $programme_id <= 0 ) {
			throw new \RuntimeException( 'Programme not found for the placeholder chapters.' );
		}
		foreach ( self::PLACEHOLDERS as $number => $slug ) {
			$wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$chapters} (programme_id, slug, position, title, status) VALUES (%d, %s, %d, %s, %s)",
					$programme_id,
					$slug,
					$number,
					'Chapter ' . $number,
					'unpublished'
				)
			);
		}
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$chapters} WHERE programme_id = %d AND slug IN (%s, %s, %s, %s, %s)",
				$programme_id,
				'chapter-02',
				'chapter-03',
				'chapter-04',
				'chapter-05',
				'chapter-06'
			)
		);
		// phpcs:enable
		if ( count( self::PLACEHOLDERS ) !== $count ) {
			throw new \RuntimeException( 'Placeholder chapters were not added.' );
		}
	}

	private function private_table() {
		global $wpdb;
		$collate = $wpdb->get_charset_collate();
		$table   = Tables::private_content();

		dbDelta(
			"CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  chapter_id bigint(20) unsigned NOT NULL,
  version_no int(10) unsigned NULL DEFAULT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  format varchar(20) NOT NULL DEFAULT '',
  content longtext NOT NULL,
  checksum char(64) NOT NULL,
  byte_size int(10) unsigned NOT NULL DEFAULT 0,
  summary text NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  expires_at datetime NULL DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY chapter_version (chapter_id,version_no),
  KEY status_expires (status,expires_at),
  KEY chapter_checksum (chapter_id,checksum)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $found !== $table ) {
			throw new \RuntimeException( 'Table was not created: ' . $table );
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
