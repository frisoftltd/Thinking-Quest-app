<?php
/**
 * 0.9.0: learner replies to a teacher's question on one step (tq_replies).
 *
 * A reply is plain text (StepRules::clean_reply). Rows are never changed or deleted. The same
 * request id twice saves one row. Reply text is never written to a log.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReplyRepository {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables; IN lists are placeholders.

	/**
	 * Replies of items, oldest first, keyed by item id.
	 *
	 * @param int[] $item_ids Item ids.
	 * @return array<int, array[]>
	 */
	public function for_items( $item_ids ) {
		$item_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $item_ids ) ) ) );
		if ( ! $item_ids || ! Migrator::steps_ready() ) {
			return array();
		}
		global $wpdb;
		$table = Tables::replies();
		$in    = implode( ', ', array_fill( 0, count( $item_ids ), '%d' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, item_id, review_id, step, user_id, body, created_at FROM {$table} WHERE item_id IN ({$in}) ORDER BY item_id, id", $item_ids ), ARRAY_A );
		$out   = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['item_id'] ][] = array(
				'id'         => (int) $row['id'],
				'item_id'    => (int) $row['item_id'],
				'review_id'  => (int) $row['review_id'],
				'step'       => (string) $row['step'],
				'user_id'    => (int) $row['user_id'],
				'body'       => (string) $row['body'],
				'created_at' => (string) $row['created_at'],
			);
		}
		return $out;
	}

	/**
	 * Saves a reply. The same request id again returns the first row's id.
	 *
	 * @param int    $item_id    Item id.
	 * @param int    $review_id  The question answered.
	 * @param string $step       Step.
	 * @param int    $user_id    Learner.
	 * @param string $body       Clean text.
	 * @param string $request_id Request id.
	 * @return int Reply id, 0 on failure.
	 */
	public function add( $item_id, $review_id, $step, $user_id, $body, $request_id ) {
		global $wpdb;
		$table    = Tables::replies();
		$first    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE item_id = %d AND request_id = %s", (int) $item_id, (string) $request_id ) );
		if ( $first > 0 ) {
			return $first;
		}
		$previous = $wpdb->suppress_errors( true ); // A failed insert must not log the text.
		$ok       = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (item_id, review_id, step, user_id, body, request_id, created_at) VALUES (%d, %d, %s, %d, %s, %s, %s)",
				(int) $item_id,
				(int) $review_id,
				(string) $step,
				(int) $user_id,
				(string) $body,
				(string) $request_id,
				Tables::now()
			)
		);
		$wpdb->suppress_errors( $previous );
		if ( 1 !== (int) $ok ) {
			return (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE item_id = %d AND request_id = %s", (int) $item_id, (string) $request_id ) );
		}
		return (int) $wpdb->insert_id;
	}
}
