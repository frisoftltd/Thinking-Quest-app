<?php
/**
 * 0.17.0: which learners a teacher may see when a course has the switch "Teachers see only their
 * own classrooms" on. Read-only: it never writes a placement, classroom or learner record.
 *
 * Every answer is read from the database on the request that asks (placements and teachers can
 * change at any time). Answers are kept for the rest of the request only while nothing was
 * written through ClassroomRepository or the switch (ClassScope::bump()).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Access;

use Tangnest\ThinkingQuest\Data\Tables;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassScope {

	/** User meta: the teacher's chosen classroom per course (course id => classroom id, 0 = all). */
	const CHOICE_META = 'tq_classroom_choice';

	/** @var int Goes up with every write that can change an answer. */
	private static $generation = 0;

	/** @var array */
	private $cache = array();

	/** @var int */
	private $cache_gen = -1;

	/**
	 * Forget every cached answer (called after a placement, classroom or switch write).
	 */
	public static function bump() {
		++self::$generation;
	}

	/**
	 * @return bool The classroom tables and the switch table exist.
	 */
	public function ready() {
		return Migrator::class_access_ready();
	}

	/**
	 * Is the switch on for the course?
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function is_on( $course_id ) {
		$course_id = (int) $course_id;
		if ( $course_id <= 0 || ! $this->ready() ) {
			return false;
		}
		return (bool) $this->remember(
			'on' . $course_id,
			function () use ( $course_id ) {
				global $wpdb;
				$table = Tables::class_access();
				return (int) $wpdb->get_var( $wpdb->prepare( "SELECT private_on FROM {$table} WHERE course_id = %d", $course_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		);
	}

	/**
	 * Courses with the switch on.
	 *
	 * @return int[]
	 */
	public function courses_on() {
		if ( ! $this->ready() ) {
			return array();
		}
		return $this->remember(
			'courses',
			function () {
				global $wpdb;
				$table = Tables::class_access();
				return array_map( 'intval', (array) $wpdb->get_col( "SELECT course_id FROM {$table} WHERE private_on = 1 ORDER BY course_id" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			}
		);
	}

	/**
	 * Turns the switch on or off. Never changes a placement or any learner record.
	 *
	 * @param int  $course_id Course.
	 * @param bool $on        On.
	 * @param int  $actor_id  Administrator.
	 * @return bool
	 */
	public function set( $course_id, $on, $actor_id ) {
		global $wpdb;
		if ( (int) $course_id <= 0 || ! $this->ready() ) {
			return false;
		}
		$table = Tables::class_access();
		$done  = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"INSERT INTO {$table} (course_id, private_on, changed_by, changed_at) VALUES (%d, %d, %d, %s) ON DUPLICATE KEY UPDATE private_on = VALUES(private_on), changed_by = VALUES(changed_by), changed_at = VALUES(changed_at)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $course_id,
				$on ? 1 : 0,
				(int) $actor_id,
				Tables::now()
			)
		);
		self::bump();
		return false !== $done;
	}

	/**
	 * The teacher's classrooms in the course (archived left out), in rotation order:
	 * id => array( id, name, state, weekday, start_time, end_time, count ).
	 *
	 * @param int $course_id  Course.
	 * @param int $teacher_id Teacher.
	 * @return array<int, array>
	 */
	public function teacher_rooms( $course_id, $teacher_id ) {
		$course_id  = (int) $course_id;
		$teacher_id = (int) $teacher_id;
		if ( $course_id <= 0 || $teacher_id <= 0 || ! Migrator::classrooms_ready() ) {
			return array();
		}
		return $this->remember(
			'rooms' . $course_id . '_' . $teacher_id,
			function () use ( $course_id, $teacher_id ) {
				global $wpdb;
				$rooms  = Tables::classrooms();
				$places = Tables::placements();
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT c.id, c.name, c.state, c.weekday, c.start_time, c.end_time, (SELECT COUNT(*) FROM {$places} p WHERE p.classroom_id = c.id) AS n FROM {$rooms} c WHERE c.course_id = %d AND c.teacher_id = %d AND c.state <> 'archived' ORDER BY c.rotation_order, c.id", $course_id, $teacher_id ), ARRAY_A );
				$out  = array();
				foreach ( (array) $rows as $row ) {
					$out[ (int) $row['id'] ] = array(
						'id'         => (int) $row['id'],
						'name'       => (string) $row['name'],
						'state'      => (string) $row['state'],
						'weekday'    => null === $row['weekday'] ? null : (int) $row['weekday'],
						'start_time' => null === $row['start_time'] ? '' : (string) $row['start_time'],
						'end_time'   => null === $row['end_time'] ? '' : (string) $row['end_time'],
						'count'      => (int) $row['n'],
					);
				}
				return $out;
			}
		);
	}

	/**
	 * Learners placed in the given classrooms of the course.
	 *
	 * @param int   $course_id Course.
	 * @param int[] $room_ids  Classrooms.
	 * @return int[]
	 */
	public function learners_in( $course_id, array $room_ids ) {
		$room_ids = array_values( array_filter( array_map( 'intval', $room_ids ) ) );
		if ( ! $room_ids || ! Migrator::classrooms_ready() ) {
			return array();
		}
		sort( $room_ids );
		$course_id = (int) $course_id;
		return $this->remember(
			'in' . $course_id . '_' . implode( ',', $room_ids ),
			function () use ( $course_id, $room_ids ) {
				global $wpdb;
				$places = Tables::placements();
				$in     = implode( ',', array_fill( 0, count( $room_ids ), '%d' ) );
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT learner_id FROM {$places} WHERE course_id = %d AND classroom_id IN ({$in}) ORDER BY learner_id", array_merge( array( $course_id ), $room_ids ) ) ) );
			}
		);
	}

	/**
	 * The learner's current classroom in the course with its teacher id, or null.
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner.
	 * @return array|null array( id, name, teacher_id, state, weekday, start_time, end_time ).
	 */
	public function room_of( $course_id, $learner_id ) {
		$course_id  = (int) $course_id;
		$learner_id = (int) $learner_id;
		if ( $course_id <= 0 || $learner_id <= 0 || ! Migrator::classrooms_ready() ) {
			return null;
		}
		$row = $this->remember(
			'of' . $course_id . '_' . $learner_id,
			function () use ( $course_id, $learner_id ) {
				global $wpdb;
				$rooms  = Tables::classrooms();
				$places = Tables::placements();
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$row = $wpdb->get_row( $wpdb->prepare( "SELECT c.id, c.name, c.teacher_id, c.state, c.weekday, c.start_time, c.end_time FROM {$places} p INNER JOIN {$rooms} c ON c.id = p.classroom_id WHERE p.course_id = %d AND p.learner_id = %d", $course_id, $learner_id ), ARRAY_A );
				return $row ? $row : 0;
			}
		);
		if ( ! $row ) {
			return null;
		}
		return array(
			'id'         => (int) $row['id'],
			'name'       => (string) $row['name'],
			'teacher_id' => null === $row['teacher_id'] ? 0 : (int) $row['teacher_id'],
			'state'      => (string) $row['state'],
			'weekday'    => null === $row['weekday'] ? null : (int) $row['weekday'],
			'start_time' => null === $row['start_time'] ? '' : (string) $row['start_time'],
			'end_time'   => null === $row['end_time'] ? '' : (string) $row['end_time'],
		);
	}

	/**
	 * One classroom row (any state), or null.
	 *
	 * @param int $room_id Classroom.
	 * @return array|null
	 */
	public function room( $room_id ) {
		$room_id = (int) $room_id;
		if ( $room_id <= 0 || ! Migrator::classrooms_ready() ) {
			return null;
		}
		$row = $this->remember(
			'room' . $room_id,
			function () use ( $room_id ) {
				global $wpdb;
				$rooms = Tables::classrooms();
				$row   = $wpdb->get_row( $wpdb->prepare( "SELECT id, course_id, name, teacher_id, state FROM {$rooms} WHERE id = %d", $room_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				return $row ? $row : 0;
			}
		);
		if ( ! $row ) {
			return null;
		}
		return array(
			'id'         => (int) $row['id'],
			'course_id'  => (int) $row['course_id'],
			'name'       => (string) $row['name'],
			'teacher_id' => null === $row['teacher_id'] ? 0 : (int) $row['teacher_id'],
			'state'      => (string) $row['state'],
		);
	}

	/**
	 * The teacher's saved choice for the course, checked against the current classrooms: a
	 * classroom the teacher no longer leads falls back to 0 (all of the teacher's classrooms).
	 *
	 * @param int $course_id  Course.
	 * @param int $teacher_id Teacher.
	 * @return int Classroom id or 0.
	 */
	public function choice( $course_id, $teacher_id ) {
		$saved = get_user_meta( (int) $teacher_id, self::CHOICE_META, true );
		$room  = is_array( $saved ) && isset( $saved[ (int) $course_id ] ) ? (int) $saved[ (int) $course_id ] : 0;
		if ( $room <= 0 ) {
			return 0;
		}
		$rooms = $this->teacher_rooms( $course_id, $teacher_id );
		return isset( $rooms[ $room ] ) ? $room : 0;
	}

	/**
	 * Saves the teacher's choice (0 = all of the teacher's classrooms). Refused for a classroom
	 * the teacher does not lead.
	 *
	 * @param int $course_id  Course.
	 * @param int $teacher_id Teacher.
	 * @param int $room_id    Classroom or 0.
	 * @return bool
	 */
	public function set_choice( $course_id, $teacher_id, $room_id ) {
		$room_id = (int) $room_id;
		if ( $room_id > 0 ) {
			$rooms = $this->teacher_rooms( $course_id, $teacher_id );
			if ( ! isset( $rooms[ $room_id ] ) ) {
				return false;
			}
		}
		$saved = get_user_meta( (int) $teacher_id, self::CHOICE_META, true );
		$saved = is_array( $saved ) ? $saved : array();
		$saved[ (int) $course_id ] = $room_id;
		update_user_meta( (int) $teacher_id, self::CHOICE_META, $saved );
		return true;
	}

	/**
	 * @param string   $key  Cache key.
	 * @param callable $load Loader.
	 * @return mixed
	 */
	private function remember( $key, $load ) {
		if ( $this->cache_gen !== self::$generation ) {
			$this->cache     = array();
			$this->cache_gen = self::$generation;
		}
		if ( ! array_key_exists( $key, $this->cache ) ) {
			$this->cache[ $key ] = call_user_func( $load );
		}
		return $this->cache[ $key ];
	}
}
