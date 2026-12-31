<?php
/**
 * 0.11.0: private messages and class discussions.
 *
 * - tq_threads: one conversation per learner and piece of work (activity step, project stage)
 *   or 'general'. Never more than one per learner and context (unique key).
 * - tq_messages: the messages of a conversation (request_id makes a repeated send harmless).
 * - tq_thread_reads: how far each person has read a conversation.
 * - tq_posts / tq_post_replies: class discussions of a course (our tables, not Tutor's Q&A).
 *
 * dbDelta only: no existing row is touched and no notification is sent. Running it twice
 * changes nothing. 0.10.0 ignores these tables (rollback = install the 0.10.0 zip; they stay).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration016Messages implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$threads = Tables::threads();
		$msgs    = Tables::messages();
		$reads   = Tables::thread_reads();
		$posts   = Tables::posts();
		$replies = Tables::post_replies();

		dbDelta(
			"CREATE TABLE {$threads} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NOT NULL DEFAULT 0,
  learner_id bigint(20) unsigned NOT NULL,
  context_type varchar(24) NOT NULL,
  context_id bigint(20) unsigned NOT NULL DEFAULT 0,
  context_key varchar(32) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  last_message_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY learner_context (learner_id,context_type,context_id,context_key),
  KEY course_last (course_id,last_message_at)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$msgs} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  thread_id bigint(20) unsigned NOT NULL,
  sender_id bigint(20) unsigned NOT NULL,
  body text NOT NULL,
  created_at datetime NOT NULL,
  request_id varchar(40) NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY request_id (request_id),
  KEY thread_created (thread_id,created_at)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$reads} (
  thread_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  last_read_message_id bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (thread_id,user_id)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$posts} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  course_id bigint(20) unsigned NOT NULL,
  chapter_id bigint(20) unsigned NULL,
  author_id bigint(20) unsigned NOT NULL,
  title varchar(120) NOT NULL,
  body text NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'pending',
  approved_by bigint(20) unsigned NULL,
  approved_at datetime NULL,
  created_at datetime NOT NULL,
  reply_count int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY course_status (course_id,status,created_at)
) {$collate};"
		);

		dbDelta(
			"CREATE TABLE {$replies} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  post_id bigint(20) unsigned NOT NULL,
  author_id bigint(20) unsigned NOT NULL,
  body text NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'approved',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY post_created (post_id,created_at)
) {$collate};"
		);

		foreach ( array( $threads, $msgs, $reads, $posts, $replies ) as $table ) {
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				throw new \RuntimeException( 'Migration 16 did not complete.' );
			}
		}
	}
}
