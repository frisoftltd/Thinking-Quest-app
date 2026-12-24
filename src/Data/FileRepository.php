<?php
/**
 * Evidence file rows (tq_files, 0.3.6). File names are the learner's own text: they are never
 * written to a log (queries that carry one run with wpdb errors off).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FileRepository {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables.

	/**
	 * @param int    $item_id     Item.
	 * @param int    $user_id     Owner.
	 * @param int    $course_id   Course.
	 * @param string $stored_name Stored name (FileStore).
	 * @param string $name        Cleaned original name.
	 * @param string $mime        Type to send it with.
	 * @param int    $size        Bytes.
	 * @param string $sha256      Hash of the bytes.
	 * @return int New id, 0 on failure.
	 */
	public function create( $item_id, $user_id, $course_id, $stored_name, $name, $mime, $size, $sha256 ) {
		global $wpdb;
		$table    = Tables::files();
		$previous = $wpdb->suppress_errors( true );
		$ok       = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (item_id, user_id, course_id, stored_name, original_name, mime, size_bytes, sha256, created_at, removed_at) VALUES (%d, %d, %d, %s, %s, %s, %d, %s, %s, NULL)",
				(int) $item_id,
				(int) $user_id,
				(int) $course_id,
				(string) $stored_name,
				(string) $name,
				(string) $mime,
				(int) $size,
				(string) $sha256,
				Tables::now()
			)
		);
		$wpdb->suppress_errors( $previous );
		return 1 === (int) $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * A file that has not been removed.
	 *
	 * @param int $id File id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::files();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d AND removed_at IS NULL", (int) $id ), ARRAY_A );
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * Is the file part of a submission that has not been withdrawn? (Teachers may see it.)
	 *
	 * @param int $id File id.
	 * @return bool
	 */
	public function in_active_submission( $id ) {
		global $wpdb;
		$table = Tables::submissions();
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE file_id = %d AND withdrawn_at IS NULL", (int) $id ) ) > 0 ) {
			return true;
		}
		if ( ! Migrator::project_ready() ) {
			return false;
		}
		// 0.4.0: an experiment file frozen with a submission.
		$links = Tables::submission_files();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$links} l INNER JOIN {$table} s ON s.id = l.submission_id WHERE l.file_id = %d AND s.withdrawn_at IS NULL", (int) $id ) ) > 0;
	}

	/**
	 * Is the file part of any submission, withdrawn ones included? (Then it is kept.)
	 *
	 * @param int $id File id.
	 * @return bool
	 */
	public function in_any_submission( $id ) {
		global $wpdb;
		$table = Tables::submissions();
		if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE file_id = %d", (int) $id ) ) > 0 ) {
			return true;
		}
		if ( ! Migrator::project_ready() ) {
			return false;
		}
		$links = Tables::submission_files();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$links} WHERE file_id = %d", (int) $id ) ) > 0;
	}

	/**
	 * Marks a file removed (the row stays, without its bytes when they were deleted).
	 *
	 * @param int $id File id.
	 * @return bool
	 */
	public function mark_removed( $id ) {
		global $wpdb;
		$table = Tables::files();
		return false !== $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET removed_at = %s WHERE id = %d AND removed_at IS NULL", Tables::now(), (int) $id ) );
	}

	/**
	 * What the learner's screen shows about a file.
	 *
	 * @param int $id File id (0 = none).
	 * @return array{id: int, name: string, size: int, type: string}|null
	 */
	public static function public_meta( $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			return null;
		}
		global $wpdb;
		$table = Tables::files();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT id, original_name, size_bytes, mime FROM {$table} WHERE id = %d AND removed_at IS NULL", $id ), ARRAY_A );
		if ( ! $row ) {
			return null;
		}
		return array(
			'id'   => (int) $row['id'],
			'name' => (string) $row['original_name'],
			'size' => (int) $row['size_bytes'],
			'type' => 0 === strpos( (string) $row['mime'], 'image/' ) ? 'image' : 'project',
		);
	}

	/**
	 * What the learner's screen shows about an item's experiment files (0.4.0).
	 *
	 * @param int $item_id Item id.
	 * @return array<string, array> Slot => public_meta().
	 */
	public static function slot_meta( $item_id ) {
		if ( ! Migrator::project_ready() ) {
			return array();
		}
		global $wpdb;
		$links = Tables::item_files();
		$table = Tables::files();
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT l.slot, f.id, f.original_name, f.size_bytes, f.mime FROM {$links} l INNER JOIN {$table} f ON f.id = l.file_id WHERE l.item_id = %d AND f.removed_at IS NULL ORDER BY l.slot", (int) $item_id ),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (string) $row['slot'] ] = array(
				'id'   => (int) $row['id'],
				'name' => (string) $row['original_name'],
				'size' => (int) $row['size_bytes'],
				'type' => 0 === strpos( (string) $row['mime'], 'image/' ) ? 'image' : 'project',
			);
		}
		return $out;
	}

	/**
	 * @param array $row Row.
	 * @return array
	 */
	private static function normalise( $row ) {
		return array(
			'id'            => (int) $row['id'],
			'item_id'       => (int) $row['item_id'],
			'user_id'       => (int) $row['user_id'],
			'course_id'     => (int) $row['course_id'],
			'stored_name'   => (string) $row['stored_name'],
			'original_name' => (string) $row['original_name'],
			'mime'          => (string) $row['mime'],
			'size_bytes'    => (int) $row['size_bytes'],
			'sha256'        => (string) $row['sha256'],
			'created_at'    => (string) $row['created_at'],
		);
	}
}
