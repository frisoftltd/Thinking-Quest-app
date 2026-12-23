<?php
/**
 * 0.3.0: versioned chapter content. Creates tq_content_versions and adds
 * published_version_id to tq_chapters (dbDelta adds the missing column only).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration004ContentVersions implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate  = $wpdb->get_charset_collate();
		$versions = Tables::content_versions();
		$chapters = Tables::chapters();

		// dbDelta format: one field per line, two spaces after PRIMARY KEY.
		dbDelta(
			"CREATE TABLE {$versions} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  chapter_id bigint(20) unsigned NOT NULL,
  version_no int(10) unsigned NOT NULL,
  schema_version int(10) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  content longtext NOT NULL,
  checksum char(64) NOT NULL,
  published_at datetime DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY chapter_version (chapter_id,version_no),
  KEY status (status)
) {$collate};"
		);

		// Same definition as Migration001 plus the new column.
		dbDelta(
			"CREATE TABLE {$chapters} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  programme_id bigint(20) unsigned NOT NULL,
  slug varchar(100) NOT NULL,
  position int(10) unsigned NOT NULL DEFAULT 0,
  title varchar(191) NOT NULL,
  tutor_course_id bigint(20) unsigned DEFAULT NULL,
  tutor_lesson_id bigint(20) unsigned DEFAULT NULL,
  published_version_id bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY programme_slug (programme_id,slug),
  UNIQUE KEY tutor_lesson_id (tutor_lesson_id),
  KEY tutor_course_id (tutor_course_id)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $versions ) ) );
		if ( $found !== $versions ) {
			throw new \RuntimeException( 'Table was not created: ' . $versions );
		}
		$column = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$chapters} LIKE %s", 'published_version_id' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( 'published_version_id' !== $column ) {
			throw new \RuntimeException( 'Column was not added: published_version_id' );
		}
	}
}
