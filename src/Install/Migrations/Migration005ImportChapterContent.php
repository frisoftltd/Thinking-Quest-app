<?php
/**
 * 0.3.0: imports content/chapter-01/v1.php as version 1 of Chapter 1 and publishes it.
 *
 * Running it again creates no copy (INSERT IGNORE on chapter_id + version_no) and never
 * changes an existing version, even if the file differs: a published version is never edited.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration005ImportChapterContent implements Migration {

	const FILE       = 'content/chapter-01/v1.php';
	const VERSION_NO = 1;

	public function up() {
		global $wpdb;
		$chapters = Tables::chapters();
		$versions = Tables::content_versions();

		$programmes = Tables::programmes();
		$chapter_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT c.id FROM {$chapters} c INNER JOIN {$programmes} p ON p.id = c.programme_id WHERE p.slug = %s AND c.slug = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
		if ( ! is_array( $content ) || empty( $content['activities'] ) ) {
			throw new \RuntimeException( 'Content file is not valid: ' . self::FILE );
		}

		$json = ContentRepository::encode( $content );
		if ( '' === $json ) {
			throw new \RuntimeException( 'Content could not be encoded: ' . self::FILE );
		}
		$now = Tables::now();

		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$versions} (chapter_id, version_no, schema_version, status, content, checksum, published_at) VALUES (%d, %d, %d, %s, %s, %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$chapter_id,
				self::VERSION_NO,
				(int) $content['schema_version'],
				ContentRepository::STATUS_PUBLISHED,
				$json,
				hash( 'sha256', $json ),
				$now
			)
		);

		$version_id = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$versions} WHERE chapter_id = %d AND version_no = %d", $chapter_id, self::VERSION_NO ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( ! $version_id ) {
			throw new \RuntimeException( 'Content version was not saved.' );
		}

		// Publish only when nothing is published yet (a later version is never replaced by v1).
		$wpdb->query(
			$wpdb->prepare( "UPDATE {$chapters} SET published_version_id = %d WHERE id = %d AND published_version_id IS NULL", $version_id, $chapter_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}
}
