<?php
/**
 * 0.15.0: content version 4 (new wording of some "Test my prediction" questions).
 *
 * 1. Imports content/chapter-01/v4.php as version 4 of Chapter 1 (status published).
 * 2. Only when tq_chapters.activity_version_id points to version 3: pins every activity item that
 *    already holds work and is not pinned yet to version 3 (saves and submits pin already; this
 *    only covers an item that somehow has work without a pin), then moves activity_version_id
 *    to version 4. Items started on version 3 keep version 3 and its question text.
 *
 * Nothing else changes: no answer, submission, review or notification is touched. Running it
 * twice changes nothing. 0.14.2 keeps working on schema 20: version 4 has the version 3 shape.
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

final class Migration020ActivitiesV4 implements Migration {

	const FILE       = 'content/chapter-01/v4.php';
	const VERSION_NO = 4;

	public function up() {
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
		$v4 = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$versions} WHERE chapter_id = %d AND version_no = %d", $chapter_id, self::VERSION_NO ) );
		if ( ! $v4 ) {
			throw new \RuntimeException( 'Content version was not saved.' );
		}
		$v3 = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$versions} WHERE chapter_id = %d AND version_no = %d", $chapter_id, Migration011ActivitiesV3::VERSION_NO ) );
		$current = (int) $wpdb->get_var( $wpdb->prepare( "SELECT activity_version_id FROM {$chapters} WHERE id = %d", $chapter_id ) );
		if ( $v3 <= 0 || $current !== $v3 ) {
			return; // Already moved, or another version is chosen: never replaced.
		}
		$this->pin_started( $chapter_id, $v3 );
		$wpdb->query( $wpdb->prepare( "UPDATE {$chapters} SET activity_version_id = %d WHERE id = %d AND activity_version_id = %d", $v4, $chapter_id, $v3 ) );
		// phpcs:enable
	}

	/**
	 * Pins started, unpinned activity items of the chapter to version 3.
	 *
	 * @param int $chapter_id Chapter.
	 * @param int $v3         Version 3 id.
	 */
	private function pin_started( $chapter_id, $v3 ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from Tables; IN list is placeholders.
		$items = Tables::items();
		$keys  = ItemRules::ITEM_KEYS;
		$in    = implode( ', ', array_fill( 0, count( $keys ), '%s' ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, status, draft, current_submission_id, file_id FROM {$items} WHERE chapter_id = %d AND content_version_id = 0 AND item_key IN ({$in})",
				array_merge( array( $chapter_id ), $keys )
			),
			ARRAY_A
		);
		if ( null === $rows && '' !== (string) $wpdb->last_error ) {
			throw new \RuntimeException( 'Activity items could not be read.' );
		}
		foreach ( (array) $rows as $row ) {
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
			// Only version 3 work: an old-shape draft already resolves to the old version.
			if ( ! ActivityVersion::has_work( $item ) || ActivityVersion::holds_old_draft( $item ) ) {
				continue;
			}
			if ( false === $wpdb->query( $wpdb->prepare( "UPDATE {$items} SET content_version_id = %d WHERE id = %d AND content_version_id = 0", $v3, (int) $row['id'] ) ) ) {
				throw new \RuntimeException( 'Activity item could not be pinned.' );
			}
		}
		// phpcs:enable
	}
}
