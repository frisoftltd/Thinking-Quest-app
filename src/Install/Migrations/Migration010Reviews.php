<?php
/**
 * 0.5.0: teacher reviews.
 *
 * tq_reviews keeps every review of an item, oldest first: who reviewed which submission, the
 * decision (verified, revision or reopen) and the comment. Rows are only ever added; nothing in
 * the plugin updates or deletes them, so the review history is kept.
 * The item's status itself stays in tq_items.status. Running it twice changes nothing.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration010Reviews implements Migration {

	public function up() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$collate = $wpdb->get_charset_collate();
		$reviews = Tables::reviews();

		dbDelta(
			"CREATE TABLE {$reviews} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  item_id bigint(20) unsigned NOT NULL,
  submission_id bigint(20) unsigned NOT NULL,
  reviewer_id bigint(20) unsigned NOT NULL,
  decision varchar(20) NOT NULL,
  comment text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY item_id (item_id,id),
  KEY submission_id (submission_id),
  KEY reviewer_id (reviewer_id)
) {$collate};"
		);

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $reviews ) ) );
		if ( $found !== $reviews ) {
			throw new \RuntimeException( 'Table was not created: ' . $reviews );
		}
	}
}
