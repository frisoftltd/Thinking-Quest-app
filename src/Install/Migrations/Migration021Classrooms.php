<?php
/**
 * 0.16.0: classrooms, placements and their history (InnoDB, so placements can be written in
 * one transaction with row locks).
 *
 * - tq_classrooms: one row per classroom of a course. Name unique within the course. teacher_id
 *   NULL = no teacher yet. state = draft, ready, paused or archived. Active, Full and Needs
 *   teacher are derived from the counts and the teacher's account, never stored. version goes up
 *   with every change to the classroom or its roster (stale previews are refused).
 * - tq_placements: the current classroom of a learner in a course. One row per learner and
 *   course (UNIQUE), index on classroom_id.
 * - tq_classroom_events: history. Ids, types and an optional reason only; no message text, no
 *   links. UNIQUE (operation_id, type, learner_id): the same operation twice has one effect.
 *
 * Existing learners start in Unassigned: this migration places nobody. dbDelta only; running it
 * twice changes nothing; no notification is sent. 0.15.0 ignores these tables (rollback =
 * install the 0.15.0 zip; they stay).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration021Classrooms implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate    = $wpdb->get_charset_collate();
		$classrooms = Tables::classrooms();
		$placements = Tables::placements();
		$events     = Tables::classroom_events();

		dbDelta(
			"CREATE TABLE {$classrooms} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  name varchar(60) NOT NULL,
  teacher_id bigint(20) unsigned DEFAULT NULL,
  state varchar(10) NOT NULL DEFAULT 'draft',
  rotation_order int(10) unsigned NOT NULL DEFAULT 0,
  weekday tinyint(3) unsigned DEFAULT NULL,
  start_time char(5) DEFAULT NULL,
  end_time char(5) DEFAULT NULL,
  version int(10) unsigned NOT NULL DEFAULT 1,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY course_name (course_id,name),
  KEY teacher_id (teacher_id)
) ENGINE=InnoDB {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$placements} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  learner_id bigint(20) unsigned NOT NULL,
  classroom_id bigint(20) unsigned NOT NULL,
  assigned_by bigint(20) unsigned NOT NULL DEFAULT 0,
  assigned_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY course_learner (course_id,learner_id),
  KEY classroom_id (classroom_id)
) ENGINE=InnoDB {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$events} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  operation_id varchar(64) NOT NULL,
  type varchar(32) NOT NULL,
  actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  course_id bigint(20) unsigned NOT NULL,
  classroom_id bigint(20) unsigned DEFAULT NULL,
  learner_id bigint(20) unsigned NOT NULL DEFAULT 0,
  old_classroom_id bigint(20) unsigned DEFAULT NULL,
  new_classroom_id bigint(20) unsigned DEFAULT NULL,
  old_teacher_id bigint(20) unsigned DEFAULT NULL,
  new_teacher_id bigint(20) unsigned DEFAULT NULL,
  reason varchar(200) DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY operation_type_learner (operation_id,type,learner_id),
  KEY course_id (course_id),
  KEY classroom_id (classroom_id)
) ENGINE=InnoDB {$collate};"
		);

		foreach ( array( $classrooms, $placements, $events ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				throw new \RuntimeException( 'Migration 21 did not complete.' );
			}
		}
	}
}
