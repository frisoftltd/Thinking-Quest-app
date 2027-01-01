<?php
/**
 * 0.12.0: thinking badge awards (tq_awards).
 *
 * One active (not revoked) award per learner, chapter and badge, enforced here: award() takes
 * a database lock named after the three, looks for an active row and only then inserts. A
 * request id makes a repeated request harmless (the first row is returned).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AwardRepository {

	/**
	 * @param int $id Award.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::awards();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * @param string $request_id Request id.
	 * @return array|null
	 */
	public function by_request( $request_id ) {
		global $wpdb;
		$table = Tables::awards();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE request_id = %s", (string) $request_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * The active award of one learner, chapter and badge, or null.
	 *
	 * @param int    $learner_id Learner.
	 * @param int    $chapter_id Chapter.
	 * @param string $badge      Badge.
	 * @return array|null
	 */
	public function active( $learner_id, $chapter_id, $badge ) {
		global $wpdb;
		$table = Tables::awards();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE learner_id = %d AND chapter_id = %d AND badge = %s AND revoked_at IS NULL ORDER BY id ASC LIMIT 1", (int) $learner_id, (int) $chapter_id, (string) $badge ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * Inserts an award unless one is already active for the learner, chapter and badge.
	 *
	 * @param array $row learner_id, course_id, chapter_id, badge, independence, evidence_type,
	 *                   evidence_id, evidence_step, explanation, awarded_by, request_id.
	 * @return array{award: array|null, created: bool}
	 */
	public function award( $row ) {
		global $wpdb;
		$table = Tables::awards();
		$lock  = 'tq_award_' . (int) $row['learner_id'] . '_' . (int) $row['chapter_id'] . '_' . (string) $row['badge'];
		$got   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
		try {
			if ( 1 !== $got ) {
				return array( 'award' => null, 'created' => false );
			}
			$same = $this->by_request( (string) $row['request_id'] );
			if ( $same ) {
				return array( 'award' => $same, 'created' => false );
			}
			$active = $this->active( (int) $row['learner_id'], (int) $row['chapter_id'], (string) $row['badge'] );
			if ( $active ) {
				return array( 'award' => $active, 'created' => false );
			}
			$ok = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"INSERT IGNORE INTO {$table} (learner_id, course_id, chapter_id, badge, independence, evidence_type, evidence_id, evidence_step, explanation, awarded_by, awarded_at, request_id) VALUES (%d, %d, %d, %s, %s, %s, %d, %s, %s, %d, %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					(int) $row['learner_id'],
					(int) $row['course_id'],
					(int) $row['chapter_id'],
					(string) $row['badge'],
					(string) $row['independence'],
					(string) $row['evidence_type'],
					(int) $row['evidence_id'],
					(string) $row['evidence_step'],
					(string) $row['explanation'],
					(int) $row['awarded_by'],
					Tables::now(),
					(string) $row['request_id']
				)
			);
			$created = false !== $ok && 1 === (int) $wpdb->rows_affected;
			$award   = $created ? $this->find( (int) $wpdb->insert_id ) : $this->by_request( (string) $row['request_id'] );
			return array( 'award' => $award, 'created' => $created );
		} finally {
			if ( 1 === $got ) {
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
			}
		}
	}

	/**
	 * Revokes an active award. False when it was already revoked.
	 *
	 * @param int    $id     Award.
	 * @param int    $by     User.
	 * @param string $reason Reason.
	 * @return bool
	 */
	public function revoke( $id, $by, $reason ) {
		global $wpdb;
		$table = Tables::awards();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET revoked_at = %s, revoked_by = %d, revoke_reason = %s WHERE id = %d AND revoked_at IS NULL", Tables::now(), (int) $by, (string) $reason, (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return 1 === (int) $wpdb->rows_affected;
	}

	/**
	 * Active awards of a chapter for a course (the teacher grid).
	 *
	 * @param int $course_id  Course.
	 * @param int $chapter_id Chapter.
	 * @return array[]
	 */
	public function for_chapter( $course_id, $chapter_id ) {
		global $wpdb;
		$table = Tables::awards();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND chapter_id = %d AND revoked_at IS NULL ORDER BY id ASC", (int) $course_id, (int) $chapter_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'normalise' ), (array) $rows );
	}

	/**
	 * 0.14.0: every award of one learner in one chapter, revoked ones too, oldest first (the
	 * progress report history).
	 *
	 * @param int $course_id  Course.
	 * @param int $chapter_id Chapter.
	 * @param int $learner_id Learner.
	 * @return array[]
	 */
	public function for_learner_chapter( $course_id, $chapter_id, $learner_id ) {
		global $wpdb;
		$table = Tables::awards();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND chapter_id = %d AND learner_id = %d ORDER BY id ASC", (int) $course_id, (int) $chapter_id, (int) $learner_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'normalise' ), (array) $rows );
	}

	/**
	 * Active awards of one learner (every chapter).
	 *
	 * @param int $learner_id Learner.
	 * @return array[]
	 */
	public function for_learner( $learner_id ) {
		global $wpdb;
		$table = Tables::awards();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE learner_id = %d AND revoked_at IS NULL ORDER BY id ASC", (int) $learner_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'normalise' ), (array) $rows );
	}

	/**
	 * Marks the learner's own awards seen (only active, unseen ones).
	 *
	 * @param int   $learner_id Learner.
	 * @param int[] $ids        Award ids.
	 * @return int Rows changed.
	 */
	public function mark_seen( $learner_id, $ids ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( ! $ids ) {
			return 0;
		}
		$table = Tables::awards();
		$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$args  = array_merge( array( Tables::now(), (int) $learner_id ), $ids );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET seen_at = %s WHERE learner_id = %d AND seen_at IS NULL AND revoked_at IS NULL AND id IN ({$in})", $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return (int) $wpdb->rows_affected;
	}

	/**
	 * Chapters where the learner has work (any item), for "My history".
	 *
	 * @param int $learner_id Learner.
	 * @return int[]
	 */
	public function started_chapters( $learner_id ) {
		global $wpdb;
		$items = Tables::items();
		$col   = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT chapter_id FROM {$items} WHERE user_id = %d", (int) $learner_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( 'intval', (array) $col );
	}

	/**
	 * Last learner activity in a chapter: newest saved place or sent work, per learner.
	 *
	 * @param int   $course_id  Course.
	 * @param int   $chapter_id Chapter.
	 * @param int[] $learners   Learner ids.
	 * @return array<int, string> learner id => UTC MySQL time
	 */
	public function last_activity( $course_id, $chapter_id, $learners ) {
		global $wpdb;
		$learners = array_values( array_unique( array_filter( array_map( 'intval', (array) $learners ) ) ) );
		if ( ! $learners ) {
			return array();
		}
		$in     = implode( ',', array_fill( 0, count( $learners ), '%d' ) );
		$places = Tables::places();
		$items  = Tables::items();
		$subs   = Tables::submissions();
		$out    = array();
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, MAX(updated_at) AS at FROM {$places} WHERE course_id = %d AND chapter_id = %d AND user_id IN ({$in}) GROUP BY user_id", array_merge( array( (int) $course_id, (int) $chapter_id ), $learners ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['user_id'] ] = (string) $r['at'];
		}
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT i.user_id, MAX(s.submitted_at) AS at FROM {$subs} s JOIN {$items} i ON i.id = s.item_id WHERE i.course_id = %d AND i.chapter_id = %d AND i.user_id IN ({$in}) GROUP BY i.user_id", array_merge( array( (int) $course_id, (int) $chapter_id ), $learners ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		foreach ( (array) $rows as $r ) {
			$uid = (int) $r['user_id'];
			if ( ! isset( $out[ $uid ] ) || strcmp( (string) $r['at'], $out[ $uid ] ) > 0 ) {
				$out[ $uid ] = (string) $r['at'];
			}
		}
		return $out;
	}

	/**
	 * @param array $row Row.
	 * @return array
	 */
	private static function normalise( $row ) {
		foreach ( array( 'id', 'learner_id', 'course_id', 'chapter_id', 'evidence_id', 'awarded_by', 'revoked_by' ) as $k ) {
			if ( isset( $row[ $k ] ) ) {
				$row[ $k ] = (int) $row[ $k ];
			}
		}
		foreach ( array( 'seen_at', 'revoked_at', 'revoke_reason' ) as $k ) {
			if ( ! isset( $row[ $k ] ) ) {
				$row[ $k ] = null;
			}
		}
		return $row;
	}
}
