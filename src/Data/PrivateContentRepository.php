<?php
/**
 * 0.7.0: private chapter files (answers, rubrics, teacher probes) in tq_private_content.
 *
 * Only administrators reach this through PrivateContentPage. A file is first kept as a pending
 * row (owner, 30 minutes) while the administrator reads the summary; Confirm turns it into a
 * stored version (highest version number plus one). A stored row is never changed. Expired
 * pending rows are deleted (not hidden). Nothing here is sent to a learner or a teacher.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PrivateContentRepository {

	const STATUS_PENDING = 'pending';
	const STATUS_STORED  = 'stored';

	/** Minutes a pending upload is kept. */
	const PENDING_MINUTES = 30;

	/** File format tag for content format 1.x. */
	const FORMAT = 'chapter-1';

	/**
	 * Places that will point at a stored version in later releases. While any of them exists and
	 * points at a stored version, "Delete all private content" is refused. Table => column.
	 */
	const USED_BY = array(
		'tq_content_versions' => 'private_content_id', // 0.8.0: public content built from a stored version.
		'tq_exam_attempts'    => 'private_version_id', // 0.10.0: an exam attempt uses a stored version.
	);

	/**
	 * Keeps a checked file as pending for its owner (one pending file per owner).
	 *
	 * @param int    $chapter_id Chapter id.
	 * @param string $json       The file, re-encoded from the checked data.
	 * @param array  $summary    Counts only (no text from the file).
	 * @param int    $user_id    Administrator.
	 * @return int Row id, 0 on failure.
	 */
	public function add_pending( $chapter_id, $json, $summary, $user_id ) {
		global $wpdb;
		$this->delete_pending_of( $user_id );
		$ok = $wpdb->insert(
			Tables::private_content(),
			array(
				'chapter_id' => (int) $chapter_id,
				'status'     => self::STATUS_PENDING,
				'format'     => self::FORMAT,
				'content'    => (string) $json,
				'checksum'   => hash( 'sha256', (string) $json ),
				'byte_size'  => strlen( (string) $json ),
				'summary'    => (string) wp_json_encode( $summary ),
				'created_by' => (int) $user_id,
				'created_at' => Tables::now(),
				'expires_at' => gmdate( 'Y-m-d H:i:s', (int) strtotime( Tables::now() . ' UTC' ) + self::PENDING_MINUTES * 60 ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s' )
		);
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * The owner's pending row, without the file (summary and checksum only), or null.
	 *
	 * @param int $id      Row id.
	 * @param int $user_id Administrator.
	 * @return array|null
	 */
	public function find_pending( $id, $user_id ) {
		global $wpdb;
		$table = Tables::private_content();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, chapter_id, checksum, byte_size, summary, created_at, expires_at FROM {$table} WHERE id = %d AND status = %s AND created_by = %d AND expires_at > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $id,
				self::STATUS_PENDING,
				(int) $user_id,
				Tables::now()
			),
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * Version number of a stored file with this checksum, or 0.
	 *
	 * @param int    $chapter_id Chapter id.
	 * @param string $checksum   SHA-256.
	 * @return int
	 */
	public function stored_with_checksum( $chapter_id, $checksum ) {
		global $wpdb;
		$table = Tables::private_content();
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT version_no FROM {$table} WHERE chapter_id = %d AND checksum = %s AND status = %s ORDER BY version_no DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $chapter_id,
				(string) $checksum,
				self::STATUS_STORED
			)
		);
	}

	/**
	 * Turns the owner's pending row into the next stored version. Returns the version number,
	 * 0 when the row is gone, expired or already stored.
	 *
	 * @param int $id      Row id.
	 * @param int $user_id Administrator.
	 * @return int
	 */
	public function confirm( $id, $user_id ) {
		global $wpdb;
		$row = $this->find_pending( $id, $user_id );
		if ( ! $row ) {
			return 0;
		}
		$table = Tables::private_content();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name is fixed.
		for ( $try = 0; $try < 3; $try++ ) {
			$next = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(version_no) FROM {$table} WHERE chapter_id = %d AND status = %s", (int) $row['chapter_id'], self::STATUS_STORED ) );
			// The unique (chapter_id, version_no) key refuses a number another request just took.
			$changed = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET status = %s, version_no = %d, expires_at = NULL WHERE id = %d AND status = %s AND created_by = %d AND expires_at > %s",
					self::STATUS_STORED,
					$next,
					(int) $id,
					self::STATUS_PENDING,
					(int) $user_id,
					Tables::now()
				)
			);
			if ( 1 === (int) $changed ) {
				return $next;
			}
			if ( ! $this->find_pending( $id, $user_id ) ) {
				return 0;
			}
		}
		// phpcs:enable
		return 0;
	}

	/**
	 * Deletes the owner's pending row (Cancel).
	 *
	 * @param int $id      Row id.
	 * @param int $user_id Administrator.
	 * @return bool
	 */
	public function cancel( $id, $user_id ) {
		global $wpdb;
		return (bool) $wpdb->delete(
			Tables::private_content(),
			array(
				'id'         => (int) $id,
				'status'     => self::STATUS_PENDING,
				'created_by' => (int) $user_id,
			),
			array( '%d', '%s', '%d' )
		);
	}

	/**
	 * @param int $user_id Administrator.
	 */
	private function delete_pending_of( $user_id ) {
		global $wpdb;
		$wpdb->delete(
			Tables::private_content(),
			array(
				'status'     => self::STATUS_PENDING,
				'created_by' => (int) $user_id,
			),
			array( '%s', '%d' )
		);
	}

	/**
	 * Deletes every expired pending row (the rows are removed, not hidden).
	 *
	 * @return int Rows deleted.
	 */
	public function purge_expired() {
		global $wpdb;
		$table = Tables::private_content();
		$done  = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE status = %s AND expires_at <= %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::STATUS_PENDING,
				Tables::now()
			)
		);
		return (int) $done;
	}

	/**
	 * Stored versions, newest first, without the files.
	 *
	 * @return array[]
	 */
	public function stored_list() {
		global $wpdb;
		$table = Tables::private_content();
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, chapter_id, version_no, checksum, byte_size, summary, created_by, created_at FROM {$table} WHERE status = %s ORDER BY chapter_id, version_no DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::STATUS_STORED
			),
			ARRAY_A
		);
		return (array) $rows;
	}

	/**
	 * 0.13.0: id of the newest stored version of a chapter (0 = none). Cached per request.
	 *
	 * @param int $chapter_id Chapter.
	 * @return int
	 */
	public function newest_stored_id( $chapter_id ) {
		static $cache = array();
		$chapter_id = (int) $chapter_id;
		if ( ! isset( $cache[ $chapter_id ] ) ) {
			global $wpdb;
			$table                = Tables::private_content();
			$cache[ $chapter_id ] = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE chapter_id = %d AND status = %s ORDER BY version_no DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$chapter_id,
					self::STATUS_STORED
				)
			);
		}
		return $cache[ $chapter_id ];
	}

	/**
	 * 0.13.0: one stored version with its file (the examination reads its questions from it).
	 * Server side only: callers pass the content through ExamContent before anything leaves.
	 *
	 * @param int $id Stored row.
	 * @return array|null id, chapter_id, version_no, content (decoded array).
	 */
	public function stored_content( $id ) {
		global $wpdb;
		$table = Tables::private_content();
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, chapter_id, version_no, content FROM {$table} WHERE id = %d AND status = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $id,
				self::STATUS_STORED
			),
			ARRAY_A
		);
		if ( ! $row ) {
			return null;
		}
		$data = json_decode( (string) $row['content'], true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		return array(
			'id'         => (int) $row['id'],
			'chapter_id' => (int) $row['chapter_id'],
			'version_no' => (int) $row['version_no'],
			'content'    => $data,
		);
	}

	/**
	 * How many rows of later releases point at a stored version (0 in 0.7.0).
	 *
	 * @return int
	 */
	public function usage() {
		global $wpdb;
		$used = 0;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column names are fixed.
		foreach ( self::USED_BY as $short => $column ) {
			$table = $wpdb->prefix . $short;
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
			if ( $found !== $table ) {
				continue;
			}
			$has = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$table} LIKE %s", $column ) );
			if ( $has !== $column ) {
				continue;
			}
			$private = Tables::private_content();
			$used   += (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} t INNER JOIN {$private} p ON p.id = t.{$column} WHERE p.status = 'stored'" );
		}
		// phpcs:enable
		return $used;
	}

	/**
	 * Deletes every row (stored and pending). The caller has checked usage() first.
	 *
	 * @return int Rows deleted, -1 on a database error.
	 */
	public function delete_all() {
		global $wpdb;
		$table = Tables::private_content();
		$done  = $wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return false === $done ? -1 : (int) $done;
	}

	/**
	 * Counts per status (for the page and the Environment lines).
	 *
	 * @return array{stored: int, pending: int}
	 */
	public function counts() {
		global $wpdb;
		$table = Tables::private_content();
		$rows  = $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array(
			'stored'  => 0,
			'pending' => 0,
		);
		foreach ( (array) $rows as $row ) {
			if ( isset( $out[ $row['status'] ] ) ) {
				$out[ $row['status'] ] = (int) $row['n'];
			}
		}
		return $out;
	}
}
