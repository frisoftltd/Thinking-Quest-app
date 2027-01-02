<?php
/**
 * 0.16.0: classrooms, placements and classroom events (SQL only; the rules live in
 * Domain/PlacementRules and Domain/ClassroomService).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Access\ClassScope;
use Tangnest\ThinkingQuest\Domain\ItemRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassroomRepository {

	/* ---------------- Classrooms ---------------- */

	/**
	 * @param int $id Classroom id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$t   = Tables::classrooms();
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * Classrooms of a course in id order (archived included when asked).
	 *
	 * @param int  $course_id Course.
	 * @param bool $archived  Include archived classrooms.
	 * @param bool $for_update Lock the rows (inside a transaction).
	 * @return array[]
	 */
	public function for_course( $course_id, $archived = true, $for_update = false ) {
		global $wpdb;
		$t   = Tables::classrooms();
		$sql = "SELECT * FROM {$t} WHERE course_id = %d" . ( $archived ? '' : " AND state <> 'archived'" ) . ' ORDER BY id' . ( $for_update ? ' FOR UPDATE' : '' );
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, (int) $course_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( array( __CLASS__, 'normalise' ), (array) $rows );
	}

	/**
	 * Classrooms a teacher leads (not archived), any course.
	 *
	 * @param int $teacher_id Teacher.
	 * @return array[]
	 */
	public function for_teacher( $teacher_id ) {
		global $wpdb;
		$t    = Tables::classrooms();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE teacher_id = %d AND state <> 'archived' ORDER BY course_id, rotation_order, id", (int) $teacher_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'normalise' ), (array) $rows );
	}

	/**
	 * @param array $row Raw row.
	 * @return array
	 */
	public static function normalise( array $row ) {
		foreach ( array( 'id', 'course_id', 'rotation_order', 'version', 'created_by' ) as $k ) {
			$row[ $k ] = (int) $row[ $k ];
		}
		$row['teacher_id'] = null === $row['teacher_id'] ? 0 : (int) $row['teacher_id'];
		$row['weekday']    = null === $row['weekday'] ? 0 : (int) $row['weekday'];
		$row['start_time'] = null === $row['start_time'] ? '' : (string) $row['start_time'];
		$row['end_time']   = null === $row['end_time'] ? '' : (string) $row['end_time'];
		return $row;
	}

	/**
	 * @param array $data Columns.
	 * @return int New id (0 on failure).
	 */
	public function insert( array $data ) {
		global $wpdb;
		$ok = $wpdb->insert( Tables::classrooms(), $data );
		ClassScope::bump();
		return false === $ok ? 0 : (int) $wpdb->insert_id;
	}

	/**
	 * Updates a classroom and raises its version.
	 *
	 * @param int   $id   Classroom.
	 * @param array $data Columns (NULL allowed).
	 * @return bool
	 */
	public function update( $id, array $data ) {
		global $wpdb;
		$t    = Tables::classrooms();
		$set  = array();
		$args = array();
		foreach ( $data as $col => $value ) {
			if ( null === $value ) {
				$set[] = "{$col} = NULL";
			} else {
				$set[]  = "{$col} = %s";
				$args[] = (string) $value;
			}
		}
		$set[]  = 'version = version + 1';
		$set[]  = 'updated_at = %s';
		$args[] = Tables::now();
		$args[] = (int) $id;
		$r      = $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET " . implode( ', ', $set ) . ' WHERE id = %d', $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		ClassScope::bump();
		return false !== $r;
	}

	/**
	 * Raises the version of classrooms (their roster changed).
	 *
	 * @param int[] $ids Classroom ids.
	 * @return bool
	 */
	public function bump( array $ids ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( ! $ids ) {
			return true;
		}
		$t = Tables::classrooms();
		$r = $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET version = version + 1, updated_at = %s WHERE id IN (" . implode( ',', $ids ) . ')', Tables::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return false !== $r;
	}

	/**
	 * Names used in a course (archived included).
	 *
	 * @param int $course_id Course.
	 * @return string[]
	 */
	public function names( $course_id ) {
		global $wpdb;
		$t = Tables::classrooms();
		return array_map( 'strval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT name FROM {$t} WHERE course_id = %d", (int) $course_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param int    $course_id Course.
	 * @param string $name      Name.
	 * @param int    $except    Classroom id to ignore.
	 * @return bool
	 */
	public function name_taken( $course_id, $name, $except = 0 ) {
		global $wpdb;
		$t = Tables::classrooms();
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE course_id = %d AND name = %s AND id <> %d LIMIT 1", (int) $course_id, (string) $name, (int) $except ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Highest rotation order in a course.
	 *
	 * @param int $course_id Course.
	 * @return int
	 */
	public function max_order( $course_id ) {
		global $wpdb;
		$t = Tables::classrooms();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(rotation_order) FROM {$t} WHERE course_id = %d", (int) $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/* ---------------- Placements ---------------- */

	/**
	 * Current placements of a course: learner id => classroom id.
	 *
	 * @param int  $course_id  Course.
	 * @param bool $for_update Lock the rows (inside a transaction).
	 * @return array<int, int>
	 */
	public function placements( $course_id, $for_update = false ) {
		global $wpdb;
		$t    = Tables::placements();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT learner_id, classroom_id FROM {$t} WHERE course_id = %d ORDER BY id" . ( $for_update ? ' FOR UPDATE' : '' ), (int) $course_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['learner_id'] ] = (int) $row['classroom_id'];
		}
		return $out;
	}

	/**
	 * Full placement rows of a course (for the enrolment check).
	 *
	 * @param int $course_id Course.
	 * @return array[]
	 */
	public function placement_rows( $course_id ) {
		global $wpdb;
		$t = Tables::placements();
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE course_id = %d ORDER BY id", (int) $course_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Learner ids of one classroom, in placement order.
	 *
	 * @param int $classroom_id Classroom.
	 * @return int[]
	 */
	public function roster( $classroom_id ) {
		global $wpdb;
		$t = Tables::placements();
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT learner_id FROM {$t} WHERE classroom_id = %d ORDER BY assigned_at, id", (int) $classroom_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Learner ids of several classrooms.
	 *
	 * @param int[] $classroom_ids Classrooms.
	 * @return int[]
	 */
	public function rosters( array $classroom_ids ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $classroom_ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$t = Tables::placements();
		return array_map( 'intval', (array) $wpdb->get_col( "SELECT learner_id FROM {$t} WHERE classroom_id IN (" . implode( ',', $ids ) . ') ORDER BY learner_id' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Classroom of a learner in a course (0 = unassigned).
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner.
	 * @return int
	 */
	public function classroom_of( $course_id, $learner_id ) {
		global $wpdb;
		$t = Tables::placements();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT classroom_id FROM {$t} WHERE course_id = %d AND learner_id = %d", (int) $course_id, (int) $learner_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param int $course_id    Course.
	 * @param int $learner_id   Learner.
	 * @param int $classroom_id Classroom.
	 * @param int $actor_id     Administrator.
	 * @return bool
	 */
	public function place( $course_id, $learner_id, $classroom_id, $actor_id ) {
		global $wpdb;
		$ok = $wpdb->insert(
			Tables::placements(),
			array(
				'course_id'    => (int) $course_id,
				'learner_id'   => (int) $learner_id,
				'classroom_id' => (int) $classroom_id,
				'assigned_by'  => (int) $actor_id,
				'assigned_at'  => Tables::now(),
			)
		);
		ClassScope::bump();
		return false !== $ok && 1 === (int) $wpdb->rows_affected;
	}

	/**
	 * Moves a placement (same course) from one classroom to another.
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner.
	 * @param int $from       Current classroom.
	 * @param int $to         New classroom.
	 * @param int $actor_id   Administrator.
	 * @return bool True when exactly one row moved.
	 */
	public function move( $course_id, $learner_id, $from, $to, $actor_id ) {
		global $wpdb;
		$t = Tables::placements();
		$r = $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET classroom_id = %d, assigned_by = %d, assigned_at = %s WHERE course_id = %d AND learner_id = %d AND classroom_id = %d", (int) $to, (int) $actor_id, Tables::now(), (int) $course_id, (int) $learner_id, (int) $from ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		ClassScope::bump();
		return 1 === (int) $r;
	}

	/**
	 * Removes a placement (the learner goes back to Unassigned; their work is not touched).
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner.
	 * @param int $from       Current classroom.
	 * @return bool True when exactly one row was removed.
	 */
	public function unplace( $course_id, $learner_id, $from ) {
		global $wpdb;
		$t = Tables::placements();
		$r = $wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE course_id = %d AND learner_id = %d AND classroom_id = %d", (int) $course_id, (int) $learner_id, (int) $from ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		ClassScope::bump();
		return 1 === (int) $r;
	}

	/**
	 * 0.17.0: marks read the users' unread notifications about one learner of the course
	 * (conversations, examination attempts and discussion posts of that learner). Nothing is
	 * deleted.
	 *
	 * @param int[] $user_ids   Users (the old teacher).
	 * @param int   $course_id  Course.
	 * @param int   $learner_id Learner.
	 */
	public function silence_notes( array $user_ids, $course_id, $learner_id ) {
		global $wpdb;
		$users = array_values( array_unique( array_filter( array_map( 'intval', $user_ids ) ) ) );
		if ( ! $users ) {
			return;
		}
		$n   = Tables::notifications();
		$t   = Tables::threads();
		$e   = Tables::exam_attempts();
		$p   = Tables::posts();
		$in  = implode( ',', $users );
		$sql = "UPDATE {$n} SET read_at = %s WHERE read_at IS NULL AND user_id IN ({$in}) AND ("
			. "(ref_type = 'thread' AND ref_id IN (SELECT id FROM {$t} WHERE course_id = %d AND learner_id = %d))"
			. " OR (ref_type = 'exam_attempt' AND ref_id IN (SELECT id FROM {$e} WHERE course_id = %d AND learner_id = %d))"
			. " OR (ref_type = 'post' AND ref_id IN (SELECT id FROM {$p} WHERE course_id = %d AND author_id = %d)))";
		$prev = $wpdb->suppress_errors( true );
		$wpdb->query( $wpdb->prepare( $sql, Tables::now(), (int) $course_id, (int) $learner_id, (int) $course_id, (int) $learner_id, (int) $course_id, (int) $learner_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->suppress_errors( $prev );
	}

	/* ---------------- Events ---------------- */

	/**
	 * @param string $operation_id Operation.
	 * @return bool
	 */
	public function operation_done( $operation_id ) {
		global $wpdb;
		$t = Tables::classroom_events();
		return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE operation_id = %s LIMIT 1", (string) $operation_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param array $data Columns (operation_id, type, actor_id, course_id, ...).
	 * @return bool True when the row was written (false also on a duplicate operation row).
	 */
	public function event( array $data ) {
		global $wpdb;
		$data['created_at'] = Tables::now();
		if ( isset( $data['reason'] ) && null !== $data['reason'] ) {
			$data['reason'] = function_exists( 'mb_substr' ) ? mb_substr( (string) $data['reason'], 0, 200 ) : substr( (string) $data['reason'], 0, 200 );
		}
		$old = $wpdb->suppress_errors( true );
		$ok  = $wpdb->insert( Tables::classroom_events(), $data );
		$wpdb->suppress_errors( $old );
		return false !== $ok && 1 === (int) $wpdb->rows_affected;
	}

	/**
	 * Latest events of a course (newest first).
	 *
	 * @param int $course_id Course.
	 * @param int $limit     Rows.
	 * @return array[]
	 */
	public function events( $course_id, $limit = 30 ) {
		global $wpdb;
		$t = Tables::classroom_events();
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE course_id = %d ORDER BY id DESC LIMIT %d", (int) $course_id, (int) $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/* ---------------- Reviews ---------------- */

	/**
	 * Submitted activity and stage items waiting for a review, per learner, in a course.
	 *
	 * @param int   $course_id Course.
	 * @param int[] $learners  Learner ids (empty = none).
	 * @return int
	 */
	public function open_reviews( $course_id, array $learners ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $learners ) ) ) );
		if ( ! $ids ) {
			return 0;
		}
		$t = Tables::items();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE course_id = %d AND status = %s AND user_id IN (" . implode( ',', $ids ) . ')', (int) $course_id, ItemRules::STATUS_SUBMITTED ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * 0.17.0: open reviews (submitted items) per learner.
	 *
	 * @param int   $course_id Course.
	 * @param int[] $learners  Learners.
	 * @return array<int, int> learner => open reviews (learners with none left out).
	 */
	public function open_reviews_by_learner( $course_id, array $learners ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $learners ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$t    = Tables::items();
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, COUNT(*) AS n FROM {$t} WHERE course_id = %d AND status = %s AND user_id IN (" . implode( ',', $ids ) . ') GROUP BY user_id ORDER BY user_id', (int) $course_id, ItemRules::STATUS_SUBMITTED ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row['user_id'] ] = (int) $row['n'];
		}
		return $out;
	}

	/* ---------------- Locks and transactions ---------------- */

	/**
	 * Named lock per course (GET_LOCK), waits at most $wait seconds.
	 *
	 * @param int $course_id Course.
	 * @param int $wait      Seconds.
	 * @return bool
	 */
	public function lock( $course_id, $wait = 10 ) {
		global $wpdb;
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', self::lock_name( $course_id ), (int) $wait ) );
	}

	/**
	 * @param int $course_id Course.
	 */
	public function unlock( $course_id ) {
		global $wpdb;
		$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', self::lock_name( $course_id ) ) );
	}

	/**
	 * @param int $course_id Course.
	 * @return string
	 */
	private static function lock_name( $course_id ) {
		global $wpdb;
		return substr( $wpdb->prefix . 'tq_classrooms_' . (int) $course_id, 0, 64 );
	}

	public function begin() {
		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
	}

	public function commit() {
		global $wpdb;
		ClassScope::bump();
		return false !== $wpdb->query( 'COMMIT' );
	}

	public function rollback() {
		global $wpdb;
		$wpdb->query( 'ROLLBACK' );
		ClassScope::bump();
	}
}
