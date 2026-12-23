<?php
/**
 * Seeds the Beginner Programme and Chapter 1. No users or learner records.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration002Seed implements Migration {

	const PROGRAMME_SLUG = 'beginner-programme';
	const CHAPTER_SLUG   = 'chapter-01';

	public function up() {
		global $wpdb;
		$programmes = Tables::programmes();
		$chapters   = Tables::chapters();

		// INSERT IGNORE on the unique slugs: running twice changes nothing.
		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$programmes} (slug, title) VALUES (%s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::PROGRAMME_SLUG,
				'Beginner Programme'
			)
		);

		$programme_id = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$programmes} WHERE slug = %s", self::PROGRAMME_SLUG ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( ! $programme_id ) {
			throw new \RuntimeException( 'Programme seed failed.' );
		}

		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$chapters} (programme_id, slug, position, title) VALUES (%d, %s, %d, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$programme_id,
				self::CHAPTER_SLUG,
				1,
				'I Can Control a Robot'
			)
		);

		$chapter_id = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$chapters} WHERE programme_id = %d AND slug = %s", $programme_id, self::CHAPTER_SLUG ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		if ( ! $chapter_id ) {
			throw new \RuntimeException( 'Chapter seed failed.' );
		}
	}
}
