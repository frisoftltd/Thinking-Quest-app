<?php
/**
 * 0.6.0: the redesigned activities (content version 3).
 *
 * 1. Adds tq_items.content_version_id (0 = not pinned yet) and tq_chapters.activity_version_id
 *    (the version learners start new activities with; NULL = none).
 * 2. Before anything else, pins every activity item that already holds work (a draft with
 *    text, a file, a submission or a status other than draft) to its chapter's published
 *    version (version 2), so started work keeps its old layout and rules.
 * 3. Imports content/chapter-01/v3.php as version 3 of Chapter 1 (status published) and points
 *    activity_version_id at it. published_version_id stays at version 2: the Final Project and
 *    the tool vault still come from there, and 0.5.1 keeps working after a rollback.
 *
 * Running it twice changes nothing.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\Tables;
use Tangnest\ThinkingQuest\Domain\ActivityVersion;
use Tangnest\ThinkingQuest\Domain\ItemRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration011ActivitiesV3 implements Migration {

	const FILE       = 'content/chapter-01/v3.php';
	const VERSION_NO = 3;

	public function up() {
		$this->add_column( Tables::items(), 'content_version_id', 'bigint(20) unsigned NOT NULL DEFAULT 0 AFTER file_id' );
		$this->add_column( Tables::chapters(), 'activity_version_id', 'bigint(20) unsigned DEFAULT NULL AFTER published_version_id' );
		$this->backfill();
		$this->import_content();
	}

	/** Pins started activity items to their chapter's published version. */
	private function backfill() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables; IN list is placeholders.
		$items    = Tables::items();
		$chapters = Tables::chapters();
		$keys     = ItemRules::ITEM_KEYS;
		$in       = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$rows     = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.id, i.status, i.draft, i.current_submission_id, i.file_id, c.published_version_id FROM {$items} i INNER JOIN {$chapters} c ON c.id = i.chapter_id WHERE i.content_version_id = 0 AND i.item_key IN ({$in})",
				$keys
			),
			ARRAY_A
		);
		if ( null === $rows && '' !== (string) $wpdb->last_error ) {
			throw new \RuntimeException( 'Activity items could not be read.' );
		}
		foreach ( (array) $rows as $row ) {
			$version = (int) $row['published_version_id'];
			if ( $version <= 0 ) {
				continue;
			}
			$draft = null;
			if ( null !== $row['draft'] && '' !== $row['draft'] ) {
				$decoded = json_decode( (string) $row['draft'], true );
				$draft   = is_array( $decoded ) ? $decoded : null;
			}
			$item = array(
				'status'                => (string) $row['status'],
				'draft'                 => $draft,
				'current_submission_id' => (int) $row['current_submission_id'],
				'file_id'               => (int) $row['file_id'],
			);
			if ( ! ActivityVersion::has_work( $item ) ) {
				continue;
			}
			$done = $wpdb->query( $wpdb->prepare( "UPDATE {$items} SET content_version_id = %d WHERE id = %d AND content_version_id = 0", $version, (int) $row['id'] ) );
			if ( false === $done ) {
				throw new \RuntimeException( 'Activity item could not be pinned.' );
			}
		}
		// phpcs:enable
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
		if ( ! is_array( $content ) || empty( $content['activities'] ) || 3 !== count( $content['activities'] ) ) {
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

		// Set only when no activity version is chosen yet (a later version is never replaced).
		$wpdb->query( $wpdb->prepare( "UPDATE {$chapters} SET activity_version_id = %d WHERE id = %d AND activity_version_id IS NULL", $version_id, $chapter_id ) );
		// phpcs:enable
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
