<?php
/**
 * Creates the programmes, chapters, progress and audit tables.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration001CreateTables implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate    = $wpdb->get_charset_collate();
		$programmes = Tables::programmes();
		$chapters   = Tables::chapters();
		$progress   = Tables::progress();
		$audit      = Tables::audit();

		// dbDelta format: one field per line, two spaces after PRIMARY KEY.
		dbDelta(
			"CREATE TABLE {$programmes} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  slug varchar(100) NOT NULL,
  title varchar(191) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY slug (slug)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$chapters} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  programme_id bigint(20) unsigned NOT NULL,
  slug varchar(100) NOT NULL,
  position int(10) unsigned NOT NULL DEFAULT 0,
  title varchar(191) NOT NULL,
  tutor_course_id bigint(20) unsigned DEFAULT NULL,
  tutor_lesson_id bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY programme_slug (programme_id,slug),
  UNIQUE KEY tutor_lesson_id (tutor_lesson_id),
  KEY tutor_course_id (tutor_course_id)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$progress} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'started',
  lock_version int(10) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY course_user_chapter (course_id,user_id,chapter_id),
  KEY user_id (user_id),
  KEY chapter_id (chapter_id)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$audit} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(64) NOT NULL,
  object_type varchar(32) NOT NULL,
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  old_value text NULL,
  new_value text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY object (object_type,object_id),
  KEY actor_id (actor_id)
) {$collate};"
		);

		foreach ( array( $programmes, $chapters, $progress, $audit ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				throw new \RuntimeException( 'Table was not created: ' . $table );
			}
		}
	}
}
