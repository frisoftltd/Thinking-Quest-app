<?php
/**
 * Stops Tutor LMS from completing a mapped lesson or its course until the chapter allows it.
 *
 * Phase 1 has no way to finish a chapter, so may_complete() always says no. Only mapped
 * lessons and their courses are affected; every other lesson and course is left alone.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CompletionGuard {

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var AuditLog */
	private $audit;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, AuditLog $audit ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->audit    = $audit;
	}

	public function register() {
		// Complete button.
		add_filter( 'tutor_validate_lesson_complete', array( $this, 'filter_lesson_complete' ), 20, 3 );
		// Course Complete form and AJAX.
		add_filter( 'tutor_user_can_complete_course', array( $this, 'filter_course_complete' ), 20, 3 );
		// sync_video_playback (is_ended) marks the lesson without the filter above.
		add_action( 'tutor_mark_lesson_complete_after', array( $this, 'undo_lesson_mark' ), 20, 2 );
		// Auto-complete and page-builder paths skip the course filter.
		add_action( 'tutor_course_complete_after', array( $this, 'undo_course_completion' ), 20, 2 );
	}

	/**
	 * The single "may complete" decision. Phase 5 replaces this.
	 *
	 * @param int   $user_id User id.
	 * @param array $chapter Chapter.
	 * @return bool
	 */
	public function may_complete( $user_id, $chapter ) {
		unset( $user_id, $chapter );
		return false;
	}

	/**
	 * @param mixed $valid     Tutor's value.
	 * @param int   $user_id   User id.
	 * @param int   $lesson_id Lesson id.
	 * @return mixed
	 */
	public function filter_lesson_complete( $valid, $user_id, $lesson_id ) {
		if ( ! $valid ) {
			return $valid;
		}
		$chapter = $this->chapters->find_by_lesson( (int) $lesson_id );
		if ( ! $chapter || $this->may_complete( (int) $user_id, $chapter ) ) {
			return $valid;
		}
		return false;
	}

	/**
	 * @param mixed $can       Tutor's value (bool or WP_Error).
	 * @param int   $user_id   User id.
	 * @param int   $course_id Course id.
	 * @return mixed
	 */
	public function filter_course_complete( $can, $user_id, $course_id ) {
		if ( is_wp_error( $can ) || ! $can ) {
			return $can;
		}
		$blocking = $this->blocking_chapter( (int) $user_id, (int) $course_id );
		if ( ! $blocking ) {
			return $can;
		}
		return new \WP_Error(
			'tq_chapter_not_finished',
			/* translators: %s: chapter title. */
			sprintf( __( 'Finish the Thinking Quest chapter "%s" before completing this course.', 'tangnest-thinking-quest' ), $blocking['title'] )
		);
	}

	/**
	 * @param int $lesson_id Lesson id.
	 * @param int $user_id   User id.
	 */
	public function undo_lesson_mark( $lesson_id, $user_id ) {
		$lesson_id = (int) $lesson_id;
		$user_id   = (int) $user_id;
		$chapter   = $this->chapters->find_by_lesson( $lesson_id );
		if ( ! $chapter || $user_id <= 0 || $this->may_complete( $user_id, $chapter ) ) {
			return;
		}
		if ( $this->adapter->remove_lesson_completion( $lesson_id, $user_id ) ) {
			$this->audit->log( $user_id, 'lesson_completion_reverted', 'lesson', $lesson_id, null, array( 'chapter_id' => $chapter['id'] ) );
		}
	}

	/**
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 */
	public function undo_course_completion( $course_id, $user_id ) {
		$course_id = (int) $course_id;
		$user_id   = (int) $user_id;
		if ( $user_id <= 0 ) {
			return;
		}
		$blocking = $this->blocking_chapter( $user_id, $course_id );
		if ( ! $blocking ) {
			return;
		}
		$removed = $this->adapter->remove_course_completion( $course_id, $user_id );
		if ( $removed > 0 ) {
			$this->audit->log( $user_id, 'course_completion_reverted', 'course', $course_id, null, array( 'chapter_id' => $blocking['id'] ) );
		}
	}

	/**
	 * First mapped chapter of the course that the user may not complete yet.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return array|null
	 */
	private function blocking_chapter( $user_id, $course_id ) {
		foreach ( $this->chapters->find_mapped_by_course( $course_id ) as $chapter ) {
			if ( ! $this->may_complete( $user_id, $chapter ) ) {
				return $chapter;
			}
		}
		return null;
	}
}
