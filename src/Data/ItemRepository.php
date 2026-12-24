<?php
/**
 * Activity items (tq_items) and submissions (tq_submissions).
 *
 * Every change checks the status and lock_version inside the same UPDATE, so two tabs cannot
 * both succeed. Submit and withdraw run in a transaction (InnoDB): all or nothing.
 * Learner text is never written to a log.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ItemRepository {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables; IN lists are placeholders.

	const SUBMIT_OK        = 'ok';
	const SUBMIT_CONFLICT  = 'conflict';
	const SUBMIT_DUPLICATE = 'duplicate';
	const SUBMIT_ERROR     = 'error';

	/**
	 * @param int $id Item id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::items();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A );
		return $row ? $this->normalise( $row ) : null;
	}

	/**
	 * A learner's items for one chapter and course, keyed by item_key.
	 *
	 * @param int $course_id  Course id.
	 * @param int $user_id    User id.
	 * @param int $chapter_id Chapter id.
	 * @return array<string, array>
	 */
	public function for_learner( $course_id, $user_id, $chapter_id ) {
		global $wpdb;
		$table = Tables::items();
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE course_id = %d AND user_id = %d AND chapter_id = %d ORDER BY id",
				(int) $course_id,
				(int) $user_id,
				(int) $chapter_id
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$item                     = $this->normalise( $row );
			$out[ $item['item_key'] ] = $item;
		}
		return $out;
	}

	/**
	 * Creates the missing items (INSERT IGNORE on the unique key: safe to run twice).
	 * The caller has checked that the user is the enrolled learner.
	 *
	 * @param int      $course_id  Course id.
	 * @param int      $user_id    User id.
	 * @param int      $chapter_id Chapter id.
	 * @param string[] $keys       Item keys.
	 * @return array<string, array>
	 */
	public function ensure( $course_id, $user_id, $chapter_id, $keys ) {
		if ( $course_id <= 0 || $user_id <= 0 || $chapter_id <= 0 ) {
			return array();
		}
		$items = $this->for_learner( $course_id, $user_id, $chapter_id );
		$added = false;
		global $wpdb;
		$table = Tables::items();
		foreach ( $keys as $key ) {
			if ( isset( $items[ $key ] ) || ! ItemRules::is_item_key( $key ) ) {
				continue;
			}
			$now = Tables::now();
			$wpdb->query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$table} (course_id, user_id, chapter_id, item_key, status, draft, current_submission_id, lock_version, created_at, updated_at) VALUES (%d, %d, %d, %s, %s, NULL, NULL, 0, %s, %s)",
					(int) $course_id,
					(int) $user_id,
					(int) $chapter_id,
					$key,
					ItemRules::STATUS_DRAFT,
					$now,
					$now
				)
			);
			$added = true;
		}
		return $added ? $this->for_learner( $course_id, $user_id, $chapter_id ) : $items;
	}

	/**
	 * Saves a draft when the item is still at $lock_version and editable.
	 *
	 * @param int    $id           Item id.
	 * @param int    $user_id      Owner.
	 * @param int    $lock_version Version the learner edited.
	 * @param string $draft_json   Validated response, JSON.
	 * @return bool
	 */
	public function save_draft( $id, $user_id, $lock_version, $draft_json ) {
		global $wpdb;
		$table    = Tables::items();
		$statuses = ItemRules::statuses_for( ItemRules::ACTION_SAVE );
		$in       = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$args     = array_merge( array( $draft_json, Tables::now(), (int) $id, (int) $user_id, (int) $lock_version ), $statuses );
		$sql      = $wpdb->prepare(
			"UPDATE {$table} SET draft = %s, lock_version = lock_version + 1, updated_at = %s WHERE id = %d AND user_id = %d AND lock_version = %d AND status IN ({$in})",
			$args
		);
		return 1 === (int) $this->quiet_query( $sql );
	}

	/**
	 * Sets (or clears, $file_id 0) the item's evidence file when the item is still at
	 * $lock_version and editable, in one UPDATE: it cannot race with submit. (0.3.6)
	 *
	 * @param int $id           Item id.
	 * @param int $user_id      Owner.
	 * @param int $lock_version Version the learner saw.
	 * @param int $file_id      File id, 0 = no file.
	 * @return bool
	 */
	public function set_file( $id, $user_id, $lock_version, $file_id ) {
		global $wpdb;
		$table    = Tables::items();
		$statuses = ItemRules::statuses_for( ItemRules::ACTION_SAVE );
		$in       = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$args     = array_merge( array( (int) $file_id, Tables::now(), (int) $id, (int) $user_id, (int) $lock_version ), $statuses );
		$sql      = $wpdb->prepare(
			"UPDATE {$table} SET file_id = NULLIF(%d, 0), lock_version = lock_version + 1, updated_at = %s WHERE id = %d AND user_id = %d AND lock_version = %d AND status IN ({$in})",
			$args
		);
		return 1 === (int) $this->quiet_query( $sql );
	}

	/**
	 * @param int    $item_id    Item id.
	 * @param string $request_id Client request id.
	 * @return array|null
	 */
	public function submission_by_request( $item_id, $request_id ) {
		global $wpdb;
		$table = Tables::submissions();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, item_id, revision_no, content_version_id, request_id, submitted_at, withdrawn_at FROM {$table} WHERE item_id = %d AND request_id = %s", (int) $item_id, (string) $request_id ),
			ARRAY_A
		);
		return $row ? $this->normalise_submission( $row ) : null;
	}

	/**
	 * @param int $id Submission id.
	 * @return array|null Without the response text.
	 */
	public function find_submission( $id ) {
		global $wpdb;
		$table = Tables::submissions();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, item_id, revision_no, content_version_id, request_id, submitted_at, withdrawn_at FROM {$table} WHERE id = %d", (int) $id ),
			ARRAY_A
		);
		return $row ? $this->normalise_submission( $row ) : null;
	}

	/**
	 * Saves the draft and the submission together, or neither.
	 *
	 * @param int    $id                 Item id.
	 * @param int    $user_id            Owner.
	 * @param int    $lock_version       Version the learner edited.
	 * @param string $response_json      Validated response, JSON.
	 * @param string $request_id         Client request id.
	 * @param int    $content_version_id Published content version.
	 * @return string One of the SUBMIT_ constants.
	 */
	public function submit( $id, $user_id, $lock_version, $response_json, $request_id, $content_version_id ) {
		global $wpdb;
		$items       = Tables::items();
		$submissions = Tables::submissions();
		$statuses    = ItemRules::statuses_for( ItemRules::ACTION_SUBMIT );
		$in          = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );
		$now         = Tables::now();

		$wpdb->query( 'START TRANSACTION' );

		$args    = array_merge( array( $response_json, ItemRules::STATUS_SUBMITTED, $now, (int) $id, (int) $user_id, (int) $lock_version ), $statuses );
		$updated = $this->quiet_query(
			$wpdb->prepare(
				"UPDATE {$items} SET draft = %s, status = %s, lock_version = lock_version + 1, updated_at = %s WHERE id = %d AND user_id = %d AND lock_version = %d AND status IN ({$in})",
				$args
			)
		);
		if ( 1 !== (int) $updated ) {
			$wpdb->query( 'ROLLBACK' );
			return false === $updated ? self::SUBMIT_ERROR : self::SUBMIT_CONFLICT;
		}

		// The item row is locked by the UPDATE above, so the next revision number is safe.
		$revision = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(MAX(revision_no), 0) FROM {$submissions} WHERE item_id = %d", (int) $id ) );

		// INSERT IGNORE: a duplicate request id gives 0 rows instead of a logged database error.
		if ( Migrator::files_ready() ) {
			// 0.3.6: the item's current evidence file is frozen with the answers.
			$file_id  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(file_id, 0) FROM {$items} WHERE id = %d", (int) $id ) );
			$inserted = $this->quiet_query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$submissions} (item_id, revision_no, content_version_id, response, file_id, request_id, submitted_at, withdrawn_at) VALUES (%d, %d, %d, %s, NULLIF(%d, 0), %s, %s, NULL)",
					(int) $id,
					$revision,
					(int) $content_version_id,
					$response_json,
					$file_id,
					(string) $request_id,
					$now
				)
			);
		} else {
			$inserted = $this->quiet_query(
				$wpdb->prepare(
					"INSERT IGNORE INTO {$submissions} (item_id, revision_no, content_version_id, response, request_id, submitted_at, withdrawn_at) VALUES (%d, %d, %d, %s, %s, %s, NULL)",
					(int) $id,
					$revision,
					(int) $content_version_id,
					$response_json,
					(string) $request_id,
					$now
				)
			);
		}
		if ( 1 !== (int) $inserted ) {
			$wpdb->query( 'ROLLBACK' );
			// A unique key refused it: the same request was saved by a parallel call.
			return null !== $this->submission_by_request( $id, $request_id ) ? self::SUBMIT_DUPLICATE : self::SUBMIT_ERROR;
		}
		$submission_id = (int) $wpdb->insert_id;

		$linked = $wpdb->query( $wpdb->prepare( "UPDATE {$items} SET current_submission_id = %d WHERE id = %d", $submission_id, (int) $id ) );
		if ( 1 !== (int) $linked ) {
			$wpdb->query( 'ROLLBACK' );
			return self::SUBMIT_ERROR;
		}

		$wpdb->query( 'COMMIT' );
		return self::SUBMIT_OK;
	}

	/**
	 * Withdraws the current submission: withdrawn_at is set (the response is not changed) and
	 * the item returns to draft with its text. Both, or neither.
	 *
	 * @param int $id            Item id.
	 * @param int $user_id       Owner.
	 * @param int $lock_version  Version the learner saw.
	 * @param int $submission_id Current submission.
	 * @return bool
	 */
	public function withdraw( $id, $user_id, $lock_version, $submission_id ) {
		global $wpdb;
		$items       = Tables::items();
		$submissions = Tables::submissions();
		$now         = Tables::now();

		$wpdb->query( 'START TRANSACTION' );

		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$items} SET status = %s, current_submission_id = NULL, lock_version = lock_version + 1, updated_at = %s WHERE id = %d AND user_id = %d AND lock_version = %d AND status = %s AND current_submission_id = %d",
				ItemRules::STATUS_DRAFT,
				$now,
				(int) $id,
				(int) $user_id,
				(int) $lock_version,
				ItemRules::STATUS_SUBMITTED,
				(int) $submission_id
			)
		);
		if ( 1 !== (int) $updated ) {
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		$marked = $wpdb->query(
			$wpdb->prepare( "UPDATE {$submissions} SET withdrawn_at = %s WHERE id = %d AND item_id = %d AND withdrawn_at IS NULL", $now, (int) $submission_id, (int) $id )
		);
		if ( 1 !== (int) $marked ) {
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		$wpdb->query( 'COMMIT' );
		return true;
	}

	/**
	 * Runs a query that carries learner text with wpdb error output off: on failure wpdb would
	 * otherwise write the whole query, text included, to the PHP error log.
	 *
	 * @param string $sql Prepared SQL.
	 * @return int|bool
	 */
	private function quiet_query( $sql ) {
		global $wpdb;
		$previous = $wpdb->suppress_errors( true );
		$result   = $wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared by the caller.
		$wpdb->suppress_errors( $previous );
		return $result;
	}

	/**
	 * @param array $row Database row.
	 * @return array
	 */
	private function normalise( $row ) {
		$draft = null;
		if ( null !== $row['draft'] && '' !== $row['draft'] ) {
			$decoded = json_decode( (string) $row['draft'], true );
			$draft   = is_array( $decoded ) ? $decoded : null;
		}
		return array(
			'id'                    => (int) $row['id'],
			'course_id'             => (int) $row['course_id'],
			'user_id'               => (int) $row['user_id'],
			'chapter_id'            => (int) $row['chapter_id'],
			'item_key'              => (string) $row['item_key'],
			'status'                => (string) $row['status'],
			'draft'                 => $draft,
			'current_submission_id' => null === $row['current_submission_id'] ? 0 : (int) $row['current_submission_id'],
			'lock_version'          => (int) $row['lock_version'],
			'file_id'               => isset( $row['file_id'] ) ? (int) $row['file_id'] : 0, // 0.3.6; missing below schema 8.
			'created_at'            => (string) $row['created_at'],
			'updated_at'            => (string) $row['updated_at'],
		);
	}

	/**
	 * @param array $row Database row (no response column).
	 * @return array
	 */
	private function normalise_submission( $row ) {
		return array(
			'id'                 => (int) $row['id'],
			'item_id'            => (int) $row['item_id'],
			'revision_no'        => (int) $row['revision_no'],
			'content_version_id' => (int) $row['content_version_id'],
			'request_id'         => (string) $row['request_id'],
			'submitted_at'       => (string) $row['submitted_at'],
			'withdrawn_at'       => null === $row['withdrawn_at'] ? '' : (string) $row['withdrawn_at'],
		);
	}
}
