<?php
/**
 * 0.10.0: planned live classes (table tq_sessions). Rows are never deleted: a cancelled class
 * keeps its row with status 'cancelled'.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SessionRepository {

	/**
	 * @param int $id Session id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		if ( (int) $id <= 0 ) {
			return null;
		}
		$table = Tables::sessions();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A );
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * @param int    $course_id  Course.
	 * @param string $request_id Request id.
	 * @return array|null
	 */
	public function find_by_request( $course_id, $request_id ) {
		global $wpdb;
		$table = Tables::sessions();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND request_id = %s", (int) $course_id, (string) $request_id ), ARRAY_A );
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * Inserts a planned class. The same request id for the same course returns the first row.
	 *
	 * @param array $v course_id, chapter_id, title, starts_at, minutes, meet_url, note, created_by, request_id.
	 * @return array{id: int, created: bool}
	 */
	public function insert( $v ) {
		global $wpdb;
		$first = $this->find_by_request( $v['course_id'], $v['request_id'] );
		if ( $first ) {
			return array( 'id' => $first['id'], 'created' => false );
		}
		$table    = Tables::sessions();
		$now      = Tables::now();
		$previous = $wpdb->suppress_errors( true );
		// 0.17.0: classroom_id only for a classroom class (the column exists from schema 22).
		$room     = isset( $v['classroom_id'] ) ? (int) $v['classroom_id'] : 0;
		$col      = $room > 0 ? ', classroom_id' : '';
		$val      = $room > 0 ? ', ' . $room : '';
		$ok       = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (course_id, chapter_id, title, starts_at, minutes, meet_url, note, status, created_by, request_id, created_at, updated_at{$col}) VALUES (%d, %d, %s, %s, %d, %s, %s, 'planned', %d, %s, %s, %s{$val})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $v['course_id'],
				(int) $v['chapter_id'],
				(string) $v['title'],
				(string) $v['starts_at'],
				(int) $v['minutes'],
				(string) $v['meet_url'],
				(string) $v['note'],
				(int) $v['created_by'],
				(string) $v['request_id'],
				$now,
				$now
			)
		);
		$wpdb->suppress_errors( $previous );
		if ( 1 !== (int) $ok ) {
			$first = $this->find_by_request( $v['course_id'], $v['request_id'] );
			return array( 'id' => $first ? $first['id'] : 0, 'created' => false );
		}
		return array( 'id' => (int) $wpdb->insert_id, 'created' => true );
	}

	/**
	 * Updates the teacher's fields. A moved class may be reminded again (reminded_at cleared).
	 *
	 * @param int   $id           Session id.
	 * @param array $v            title, starts_at, minutes, meet_url, note.
	 * @param bool  $clear_remind Clear reminded_at.
	 * @return bool
	 */
	public function update( $id, $v, $clear_remind ) {
		global $wpdb;
		$table = Tables::sessions();
		$sql   = "UPDATE {$table} SET title = %s, starts_at = %s, minutes = %d, meet_url = %s, note = %s, updated_at = %s" . ( $clear_remind ? ', reminded_at = NULL' : '' ) . " WHERE id = %d AND status = 'planned'";
		$ok    = $wpdb->query( $wpdb->prepare( $sql, (string) $v['title'], (string) $v['starts_at'], (int) $v['minutes'], (string) $v['meet_url'], (string) $v['note'], Tables::now(), (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return false !== $ok;
	}

	/**
	 * @param int $id Session id.
	 * @return bool True when this call cancelled it (false if it was already cancelled).
	 */
	public function cancel( $id ) {
		global $wpdb;
		$table = Tables::sessions();
		return 1 === (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = 'cancelled', updated_at = %s WHERE id = %d AND status = 'planned'", Tables::now(), (int) $id ) );
	}

	/**
	 * @param int      $id      Session id.
	 * @param int|null $post_id Mirror post id or null.
	 */
	public function set_mirror( $id, $post_id ) {
		global $wpdb;
		$table = Tables::sessions();
		if ( $post_id ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET mirror_post_id = %d WHERE id = %d", (int) $post_id, (int) $id ) );
		} else {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET mirror_post_id = NULL WHERE id = %d", (int) $id ) );
		}
	}

	/**
	 * Claims the reminder: true for exactly one caller (reminded_at goes from NULL to now).
	 *
	 * @param int $id Session id.
	 * @return bool
	 */
	public function claim_reminder( $id ) {
		global $wpdb;
		$table = Tables::sessions();
		return 1 === (int) $wpdb->query( $wpdb->prepare( "UPDATE {$table} SET reminded_at = %s WHERE id = %d AND reminded_at IS NULL AND status = 'planned'", Tables::now(), (int) $id ) );
	}

	/**
	 * Every class of some courses (planned and cancelled), oldest first.
	 *
	 * @param int[] $course_ids Courses.
	 * @return array[]
	 */
	public function for_courses( $course_ids ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $course_ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		$table = Tables::sessions();
		$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id IN ({$in}) ORDER BY starts_at, id LIMIT 500", $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( self::class, 'normalise' ), (array) $rows );
	}

	/**
	 * Planned classes of some courses that end after $after_utc (coming), soonest first.
	 *
	 * @param int[]  $course_ids Courses.
	 * @param string $after_utc  UTC.
	 * @param string $until_utc  Last start (UTC), '' = no limit.
	 * @return array[]
	 */
	public function planned_after( $course_ids, $after_utc, $until_utc = '' ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $course_ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		$table = Tables::sessions();
		$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$args  = array_merge( $ids, array( (string) $after_utc ) );
		$until = '';
		if ( '' !== $until_utc ) {
			$until  = ' AND starts_at <= %s';
			$args[] = (string) $until_utc;
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id IN ({$in}) AND status = 'planned' AND DATE_ADD(starts_at, INTERVAL minutes MINUTE) > %s{$until} ORDER BY starts_at, id LIMIT 50", $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( self::class, 'normalise' ), (array) $rows );
	}

	/**
	 * @param array $row Raw row.
	 * @return array
	 */
	public static function normalise( $row ) {
		return array(
			'id'             => (int) $row['id'],
			'course_id'      => (int) $row['course_id'],
			'chapter_id'     => empty( $row['chapter_id'] ) ? 0 : (int) $row['chapter_id'],
			'title'          => (string) $row['title'],
			'starts_at'      => (string) $row['starts_at'],
			'minutes'        => (int) $row['minutes'],
			'meet_url'       => (string) $row['meet_url'],
			'note'           => (string) $row['note'],
			'status'         => 'cancelled' === $row['status'] ? 'cancelled' : 'planned',
			'created_by'     => (int) $row['created_by'],
			'mirror_post_id' => empty( $row['mirror_post_id'] ) ? 0 : (int) $row['mirror_post_id'],
			'reminded_at'    => empty( $row['reminded_at'] ) ? null : (string) $row['reminded_at'],
			'created_at'     => (string) $row['created_at'],
			'updated_at'     => (string) $row['updated_at'],
			'classroom_id'   => empty( $row['classroom_id'] ) ? 0 : (int) $row['classroom_id'],
		);
	}
}
