<?php
/**
 * 0.17.0: read-only classroom facts about one learner, for other plugins (for example a parent
 * dashboard) and for the learner's own Home card. Nothing in this plugin calls it for a parent
 * yet, and it never writes anything.
 *
 * Usage (from another plugin, after plugins_loaded):
 *
 *     if ( class_exists( '\Tangnest\ThinkingQuest\Integration\ClassroomInfo' ) ) {
 *         $info = \Tangnest\ThinkingQuest\Integration\ClassroomInfo::for_learner( $child_id, $course_id );
 *     }
 *
 * Returns null when the learner has no classroom in the course (or the classroom tables are not
 * there yet). Otherwise an array:
 *
 *     'course_id'    int     The course.
 *     'classroom'    string  Classroom name, e.g. "VR 01".
 *     'teacher'      string  Teacher's display name ('' while the classroom needs a teacher).
 *     'time'         string  Weekly time as plain text, e.g. "Tuesday 15:00–16:00 (Kigali time)",
 *                            or "No time yet".
 *     'next_session' array|null  The next planned live class of the learner's classroom or of the
 *                            whole course: 'title' (string), 'starts_at' (UTC, "Y-m-d H:i:s"),
 *                            'minutes' (int). No Join link.
 *
 * The caller decides who may see this (the function does not check the current user): only
 * call it for a learner the current user is allowed to know about (the learner themself, or
 * a verified parent of the learner). It returns no work, marks, messages or other learners.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Access\ClassScope;
use Tangnest\ThinkingQuest\Data\SessionRepository;
use Tangnest\ThinkingQuest\Frontend\Teacher\ClassroomBar;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassroomInfo {

	/** @var ClassScope|null */
	private static $scope = null;

	/** @var TutorAdapter|null */
	private static $adapter = null;

	/** @var int|null Test clock (Unix time). */
	private static $now = null;

	/**
	 * Optional: share the plugin's objects (Plugin::boot()).
	 *
	 * @param ClassScope   $scope   Classroom scope.
	 * @param TutorAdapter $adapter Tutor adapter.
	 */
	public static function init( ClassScope $scope, TutorAdapter $adapter ) {
		self::$scope   = $scope;
		self::$adapter = $adapter;
	}

	/**
	 * Test clock (null = real time).
	 *
	 * @param int|null $ts Unix time.
	 */
	public static function set_now( $ts ) {
		self::$now = null === $ts ? null : (int) $ts;
	}

	/**
	 * The learner's classroom name, teacher name, weekly time and next live class.
	 *
	 * @param int $learner_id Learner.
	 * @param int $course_id  Course.
	 * @return array|null
	 */
	public static function for_learner( $learner_id, $course_id ) {
		$learner_id = (int) $learner_id;
		$course_id  = (int) $course_id;
		if ( $learner_id <= 0 || $course_id <= 0 || ! Migrator::classrooms_ready() ) {
			return null;
		}
		$scope = self::$scope ? self::$scope : new ClassScope();
		$room  = $scope->room_of( $course_id, $learner_id );
		if ( ! $room || 'archived' === $room['state'] ) {
			return null;
		}
		$adapter = self::$adapter ? self::$adapter : new TutorAdapter();
		$teacher = '';
		if ( $room['teacher_id'] > 0 && $adapter->is_course_instructor( $room['teacher_id'], $course_id ) ) {
			$user    = get_userdata( $room['teacher_id'] );
			$teacher = $user ? (string) $user->display_name : '';
		}
		return array(
			'course_id'    => $course_id,
			'classroom'    => $room['name'],
			'teacher'      => $teacher,
			'time'         => ClassroomBar::time_text( $room ),
			'next_session' => self::next_session( $course_id, (int) $room['id'] ),
		);
	}

	/**
	 * @param int $course_id Course.
	 * @param int $room_id   Classroom.
	 * @return array|null
	 */
	private static function next_session( $course_id, $room_id ) {
		if ( ! Migrator::live_ready() ) {
			return null;
		}
		$now  = null === self::$now ? time() : self::$now;
		$rows = ( new SessionRepository() )->planned_after( array( $course_id ), gmdate( 'Y-m-d H:i:s', $now ) );
		foreach ( $rows as $s ) {
			$room = isset( $s['classroom_id'] ) ? (int) $s['classroom_id'] : 0;
			if ( 0 === $room || $room === $room_id ) {
				return array(
					'title'     => (string) $s['title'],
					'starts_at' => (string) $s['starts_at'],
					'minutes'   => (int) $s['minutes'],
				);
			}
		}
		return null;
	}
}
