<?php
/**
 * 0.4.0: the Final Project (Castle Explorer).
 *
 * - Imports content/chapter-01/v2.php (version 1 plus the seven project stages) as version 2 of
 *   Chapter 1 and publishes it, but only while version 1 (or nothing) is published: a later
 *   version is never replaced. Version 1 stays stored, unchanged.
 * - tq_item_files: the optional per-experiment files of a stage (one row per item and slot;
 *   the main evidence file stays in tq_items.file_id).
 * - tq_submission_files: the slot files frozen with a submission.
 *
 * The stage items (stage-1 to stage-7) need no new column: they are rows of tq_items.
 * Running it twice changes nothing.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration009FinalProject implements Migration {

	const FILE       = 'content/chapter-01/v2.php';
	const VERSION_NO = 2;

	public function up() {
		$this->create_tables();
		$this->import_content();
	}

	private function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$item    = Tables::item_files();
		$sub     = Tables::submission_files();

		dbDelta(
			"CREATE TABLE {$item} (
  item_id bigint(20) unsigned NOT NULL,
  slot varchar(20) NOT NULL,
  file_id bigint(20) unsigned NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (item_id,slot),
  KEY file_id (file_id)
) {$collate};"
		);
		dbDelta(
			"CREATE TABLE {$sub} (
  submission_id bigint(20) unsigned NOT NULL,
  slot varchar(20) NOT NULL,
  file_id bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (submission_id,slot),
  KEY file_id (file_id)
) {$collate};"
		);

		foreach ( array( $item, $sub ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				throw new \RuntimeException( 'Table was not created: ' . $table );
			}
		}
	}

	private function import_content() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables.
		$chapters   = Tables::chapters();
		$versions   = Tables::content_versions();
		$programmes = Tables::programmes();

		$chapter_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT c.id FROM {$chapters} c INNER JOIN {$programmes} p ON p.id = c.programme_id WHERE p.slug = %s AND c.slug = %s",
				Migration002Seed::PROGRAMME_SLUG,
				Migration002Seed::CHAPTER_SLUG
			)
		);
		if ( ! $chapter_id ) {
			throw new \RuntimeException( 'Chapter 1 row is missing.' );
		}

		$file = TQ_PLUGIN_DIR . self::FILE;
		if ( ! is_readable( $file ) ) {
			throw new \RuntimeException( 'Content file is missing: ' . self::FILE );
		}
		$content = require $file;
		if ( ! is_array( $content ) || empty( $content['activities'] ) || empty( $content['project']['stages'] ) ) {
			throw new \RuntimeException( 'Content file is not valid: ' . self::FILE );
		}
		$json = ContentRepository::encode( $content );
		if ( '' === $json ) {
			throw new \RuntimeException( 'Content could not be encoded: ' . self::FILE );
		}

		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$versions} (chapter_id, version_no, schema_version, status, content, checksum, published_at) VALUES (%d, %d, %d, %s, %s, %s, %s)",
				$chapter_id,
				self::VERSION_NO,
				(int) $content['schema_version'],
				ContentRepository::STATUS_PUBLISHED,
				$json,
				hash( 'sha256', $json ),
				Tables::now()
			)
		);

		$version_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$versions} WHERE chapter_id = %d AND version_no = %d", $chapter_id, self::VERSION_NO ) );
		if ( ! $version_id ) {
			throw new \RuntimeException( 'Content version was not saved.' );
		}
		$v1_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$versions} WHERE chapter_id = %d AND version_no = %d", $chapter_id, Migration005ImportChapterContent::VERSION_NO ) );

		// Publish only over version 1 or nothing (a version 3 published later is never replaced).
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$chapters} SET published_version_id = %d WHERE id = %d AND (published_version_id IS NULL OR published_version_id = %d)",
				$version_id,
				$chapter_id,
				$v1_id
			)
		);
		// phpcs:enable
	}
}
