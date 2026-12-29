<?php
/**
 * Teacher reviews (0.5.0): the dashboard's reads and the review itself.
 *
 * A review changes the item's status and adds a tq_reviews row in one transaction. The UPDATE
 * checks the status, lock_version and current submission, so two teachers (or a teacher and a
 * learner withdrawing) cannot both succeed. Review rows are never updated or deleted.
 * Neither learner text nor comments are ever written to a log.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Domain\ReviewRules;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\StepRules;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReviewRepository {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables; IN lists are placeholders.

	const OK       = 'ok';
	const CONFLICT = 'conflict';
	const ERROR    = 'error';
	const REFUSED  = 'refused'; // 0.9.0: the step cannot take this decision in its current state.

	/** Most review rows sent for one item. */
	const MAX_HISTORY = 50;

	/**
	 * The chapter's item rows for a course, as the dashboard needs them: no response text, only
	 * whether a draft exists. Keyed by item key, then user id.
	 *
	 * @param int         $course_id  Course id.
	 * @param int         $chapter_id Chapter id.
	 * @param string|null $key        One item key, or null for all.
	 * @return array<string, array<int, array>>
	 */
	public function chapter_rows( $course_id, $chapter_id, $key = null ) {
		global $wpdb;
		$items = Tables::items();
		$subs  = Tables::submissions();
		$links = Tables::item_files();
		$where = 'i.course_id = %d AND i.chapter_id = %d';
		$args  = array( (int) $course_id, (int) $chapter_id );
		if ( null !== $key ) {
			$where .= ' AND i.item_key = %s';
			$args[] = (string) $key;
		}
		$slot_check = Migrator::project_ready() ? " OR EXISTS (SELECT 1 FROM {$links} l WHERE l.item_id = i.id)" : '';
		$rows       = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT i.id, i.user_id, i.item_key, i.status, i.lock_version, i.current_submission_id, (i.draft IS NOT NULL OR i.file_id IS NOT NULL{$slot_check}) AS has_draft, s.submitted_at, s.revision_no FROM {$items} i LEFT JOIN {$subs} s ON s.id = i.current_submission_id WHERE {$where}",
				$args
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (string) $row['item_key'] ][ (int) $row['user_id'] ] = array(
				'id'                    => (int) $row['id'],
				'user_id'               => (int) $row['user_id'],
				'item_key'              => (string) $row['item_key'],
				'status'                => (string) $row['status'],
				'lock_version'          => (int) $row['lock_version'],
				'current_submission_id' => null === $row['current_submission_id'] ? 0 : (int) $row['current_submission_id'],
				'has_draft'             => (bool) (int) $row['has_draft'],
				'submitted_at'          => null === $row['submitted_at'] ? '' : (string) $row['submitted_at'],
				'revision_no'           => null === $row['revision_no'] ? 0 : (int) $row['revision_no'],
			);
		}
		return $out;
	}

	/**
	 * Submissions with their response and files, keyed by id.
	 *
	 * @param int[] $ids Submission ids.
	 * @return array<int, array>
	 */
	public function submissions( $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		global $wpdb;
		$table = Tables::submissions();
		$in    = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, item_id, revision_no, content_version_id, response, file_id, submitted_at, withdrawn_at FROM {$table} WHERE id IN ({$in})", $ids ), ARRAY_A );
		$out   = array();
		foreach ( (array) $rows as $row ) {
			$decoded              = json_decode( (string) $row['response'], true );
			$out[ (int) $row['id'] ] = array(
				'id'           => (int) $row['id'],
				'item_id'      => (int) $row['item_id'],
				'revision_no'  => (int) $row['revision_no'],
				'content_version_id' => (int) $row['content_version_id'],
				'response'     => is_array( $decoded ) ? $decoded : array(),
				'file_id'      => null === $row['file_id'] ? 0 : (int) $row['file_id'],
				'submitted_at' => (string) $row['submitted_at'],
				'withdrawn_at' => null === $row['withdrawn_at'] ? '' : (string) $row['withdrawn_at'],
				'slots'        => array(),
			);
		}
		if ( $out && Migrator::project_ready() ) {
			$links = Tables::submission_files();
			$found = $wpdb->get_results( $wpdb->prepare( "SELECT submission_id, slot, file_id FROM {$links} WHERE submission_id IN ({$in}) ORDER BY slot", $ids ), ARRAY_A );
			foreach ( (array) $found as $link ) {
				$sid = (int) $link['submission_id'];
				if ( isset( $out[ $sid ] ) ) {
					$out[ $sid ]['slots'][ (string) $link['slot'] ] = (int) $link['file_id'];
				}
			}
		}
		return $out;
	}

	/**
	 * Review history of items, oldest first, keyed by item id.
	 *
	 * @param int[] $item_ids Item ids.
	 * @return array<int, array[]>
	 */
	public function history( $item_ids ) {
		$item_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $item_ids ) ) ) );
		if ( ! $item_ids || ! Migrator::review_ready() ) {
			return array();
		}
		global $wpdb;
		$table = Tables::reviews();
		$in    = implode( ', ', array_fill( 0, count( $item_ids ), '%d' ) );
		$step  = Migrator::steps_ready() ? ', step' : ''; // 0.9.0
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, item_id, submission_id, reviewer_id, decision, comment, created_at{$step} FROM {$table} WHERE item_id IN ({$in}) ORDER BY item_id, id", $item_ids ), ARRAY_A );
		$out   = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['item_id'] ][] = self::normalise( $row );
		}
		foreach ( $out as $id => $list ) {
			if ( count( $list ) > self::MAX_HISTORY ) {
				$out[ $id ] = array_slice( $list, -self::MAX_HISTORY );
			}
		}
		return $out;
	}

	/**
	 * One item's review history, oldest first (for the learner's own screen).
	 *
	 * @param int $item_id Item id.
	 * @return array[]
	 */
	public static function for_item( $item_id ) {
		$repo = new self();
		$all  = $repo->history( array( (int) $item_id ) );
		return isset( $all[ (int) $item_id ] ) ? $all[ (int) $item_id ] : array();
	}

	/**
	 * Applies a review: status change and history row, both or neither.
	 *
	 * @param int    $item_id       Item id.
	 * @param int    $reviewer_id   Teacher.
	 * @param string $decision      ReviewRules decision (already validated).
	 * @param string $comment       Comment (already validated).
	 * @param int    $lock_version  Version the teacher saw.
	 * @param int    $submission_id Submission the teacher reviewed.
	 * @return array{result: string, review_id: int}
	 */
	public function apply( $item_id, $reviewer_id, $decision, $comment, $lock_version, $submission_id ) {
		global $wpdb;
		$items   = Tables::items();
		$reviews = Tables::reviews();
		$from    = ReviewRules::from_status( $decision );
		$to      = ReviewRules::to_status( $decision );
		$stored  = ReviewRules::stored( $decision );
		$fail    = array(
			'result'    => self::ERROR,
			'review_id' => 0,
		);
		if ( '' === $from || '' === $to || $submission_id <= 0 ) {
			return $fail;
		}
		$now = Tables::now();

		$wpdb->query( 'START TRANSACTION' );
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$items} SET status = %s, lock_version = lock_version + 1, updated_at = %s WHERE id = %d AND lock_version = %d AND status = %s AND current_submission_id = %d",
				$to,
				$now,
				(int) $item_id,
				(int) $lock_version,
				$from,
				(int) $submission_id
			)
		);
		if ( 1 !== (int) $updated ) {
			$wpdb->query( 'ROLLBACK' );
			$fail['result'] = false === $updated ? self::ERROR : self::CONFLICT;
			return $fail;
		}
		$previous = $wpdb->suppress_errors( true ); // A failed insert must not log the comment.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$reviews} (item_id, submission_id, reviewer_id, decision, comment, created_at) VALUES (%d, %d, %d, %s, %s, %s)",
				(int) $item_id,
				(int) $submission_id,
				(int) $reviewer_id,
				$stored,
				(string) $comment,
				$now
			)
		);
		$wpdb->suppress_errors( $previous );
		if ( 1 !== (int) $inserted ) {
			$wpdb->query( 'ROLLBACK' );
			return $fail;
		}
		$review_id = (int) $wpdb->insert_id;
		$wpdb->query( 'COMMIT' );
		return array(
			'result'    => self::OK,
			'review_id' => $review_id,
		);
	}

	/**
	 * @param array $row Database row.
	 * @return array
	 */
	private static function normalise( $row ) {
		return array(
			'id'            => (int) $row['id'],
			'item_id'       => (int) $row['item_id'],
			'submission_id' => (int) $row['submission_id'],
			'reviewer_id'   => (int) $row['reviewer_id'],
			'decision'      => (string) $row['decision'],
			'comment'       => null === $row['comment'] ? '' : (string) $row['comment'],
			'created_at'    => (string) $row['created_at'],
			'step'          => isset( $row['step'] ) ? (string) $row['step'] : '',
		);
	}

	/**
	 * 0.9.0: applies a step decision. The review row and the item status written from the step
	 * states are saved in one transaction; the item row is locked first, and lock_version and the
	 * current submission must still be the ones the teacher saw.
	 *
	 * @param int    $item_id       Item id.
	 * @param string $step          Step (StepRules::is_step already checked).
	 * @param int    $reviewer_id   Teacher.
	 * @param string $decision      StepRules decision.
	 * @param string $comment       Comment (already validated).
	 * @param int    $lock_version  Version the teacher saw.
	 * @param int    $submission_id Submission the teacher reviewed.
	 * @param array  $replies       The item's reply rows (ReplyRepository::for_items).
	 * @return array{result: string, review_id: int, status: string, from: string}
	 */
	public function apply_step( $item_id, $step, $reviewer_id, $decision, $comment, $lock_version, $submission_id, $replies = array() ) {
		global $wpdb;
		$items   = Tables::items();
		$reviews = Tables::reviews();
		$stored  = StepRules::stored( $decision );
		$out     = array(
			'result'    => self::ERROR,
			'review_id' => 0,
			'status'    => '',
			'from'      => '',
		);
		if ( '' === $stored || $submission_id <= 0 ) {
			return $out;
		}
		$now = Tables::now();
		$wpdb->query( 'START TRANSACTION' );
		$item = $wpdb->get_row( $wpdb->prepare( "SELECT id, item_key, status, lock_version, current_submission_id FROM {$items} WHERE id = %d FOR UPDATE", (int) $item_id ), ARRAY_A );
		if ( ! $item || (int) $item['lock_version'] !== (int) $lock_version || (int) $item['current_submission_id'] !== (int) $submission_id || ItemRules::STATUS_DRAFT === (string) $item['status'] ) {
			$wpdb->query( 'ROLLBACK' );
			$out['result'] = $item ? self::CONFLICT : self::ERROR;
			return $out;
		}
		$out['from'] = (string) $item['status'];
		$rows        = $wpdb->get_results( $wpdb->prepare( "SELECT id, step, decision, submission_id FROM {$reviews} WHERE item_id = %d ORDER BY id", (int) $item_id ), ARRAY_A );
		$states      = StepRules::states( $item, (array) $rows, $replies );
		if ( ! isset( $states[ $step ] ) || ! StepRules::allows( $states[ $step ], $decision ) ) {
			$wpdb->query( 'ROLLBACK' );
			$out['result'] = self::REFUSED;
			return $out;
		}
		$previous = $wpdb->suppress_errors( true ); // A failed insert must not log the comment.
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$reviews} (item_id, submission_id, reviewer_id, decision, comment, created_at, step) VALUES (%d, %d, %d, %s, %s, %s, %s)",
				(int) $item_id,
				(int) $submission_id,
				(int) $reviewer_id,
				$stored,
				(string) $comment,
				$now,
				(string) $step
			)
		);
		$wpdb->suppress_errors( $previous );
		if ( 1 !== (int) $inserted ) {
			$wpdb->query( 'ROLLBACK' );
			return $out;
		}
		$review_id = (int) $wpdb->insert_id;
		$rows[]    = array(
			'id'            => $review_id,
			'step'          => (string) $step,
			'decision'      => $stored,
			'submission_id' => (int) $submission_id,
		);
		$status  = StepRules::item_status( StepRules::states( $item, $rows, $replies ) );
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$items} SET status = %s, lock_version = lock_version + 1, updated_at = %s WHERE id = %d AND lock_version = %d",
				$status,
				$now,
				(int) $item_id,
				(int) $lock_version
			)
		);
		if ( 1 !== (int) $updated ) {
			$wpdb->query( 'ROLLBACK' );
			$out['result'] = false === $updated ? self::ERROR : self::CONFLICT;
			return $out;
		}
		$wpdb->query( 'COMMIT' );
		$out['result']    = self::OK;
		$out['review_id'] = $review_id;
		$out['status']    = $status;
		return $out;
	}
}
