<?php
/**
 * Validates and saves a chapter's Tutor course + lesson mapping. Used by the settings
 * screen and the REST API. The caller checks tq_manage first.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MappingService {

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

	/**
	 * Saves the mapping; course 0 and lesson 0 remove it.
	 *
	 * @param int $chapter_id Chapter id.
	 * @param int $course_id  Tutor course id.
	 * @param int $lesson_id  Tutor lesson id.
	 * @param int $actor_id   Administrator.
	 * @return array|\WP_Error { chapter, changed, previous_completions }
	 */
	public function save( $chapter_id, $course_id, $lesson_id, $actor_id ) {
		$chapter_id = (int) $chapter_id;
		$course_id  = (int) $course_id;
		$lesson_id  = (int) $lesson_id;

		$chapter = $this->chapters->find( $chapter_id );
		// 0.7.0: an unpublished chapter (placeholder) cannot be mapped; same answer as missing.
		if ( ! $chapter || ! ChapterRepository::is_published( $chapter ) ) {
			return $this->error( 'tq_not_found', __( 'Not found.', 'tangnest-thinking-quest' ), 404 );
		}

		$old = array(
			'course_id' => $chapter['tutor_course_id'],
			'lesson_id' => $chapter['tutor_lesson_id'],
		);

		// Remove the mapping.
		if ( 0 === $course_id && 0 === $lesson_id ) {
			if ( ! ChapterRepository::is_mapped( $chapter ) ) {
				return array(
					'chapter'              => $chapter,
					'changed'              => false,
					'previous_completions' => 0,
				);
			}
			if ( ! $this->chapters->set_mapping( $chapter_id, null, null ) ) {
				return $this->error( 'tq_db_error', __( 'The mapping could not be saved.', 'tangnest-thinking-quest' ), 500 );
			}
			$this->audit->log( $actor_id, 'mapping_removed', 'chapter', $chapter_id, $old, null );
			return array(
				'chapter'              => $this->chapters->find( $chapter_id ),
				'changed'              => true,
				'previous_completions' => 0,
			);
		}

		if ( ! $this->adapter->is_available() ) {
			return $this->error( 'tq_tutor_missing', __( 'Tutor LMS 4.0 or newer is needed to map a chapter.', 'tangnest-thinking-quest' ), 422 );
		}
		if ( $course_id <= 0 || ! $this->adapter->is_course( $course_id ) ) {
			return $this->error( 'tq_not_a_course', __( 'The chosen course is not a Tutor LMS course.', 'tangnest-thinking-quest' ), 422 );
		}
		if ( $lesson_id <= 0 ) {
			return $this->error( 'tq_no_lesson', __( 'Choose a lesson.', 'tangnest-thinking-quest' ), 422 );
		}
		$lesson_course = $this->adapter->course_of_lesson( $lesson_id );
		if ( 0 === $lesson_course ) {
			return $this->error( 'tq_not_a_lesson', __( 'The chosen item is not a Tutor LMS lesson.', 'tangnest-thinking-quest' ), 422 );
		}
		if ( $lesson_course !== $course_id ) {
			return $this->error( 'tq_lesson_other_course', __( 'This lesson belongs to another course. Choose a lesson from the selected course.', 'tangnest-thinking-quest' ), 422 );
		}

		$other = $this->chapters->find_by_lesson( $lesson_id );
		if ( $other && $other['id'] !== $chapter_id ) {
			return $this->error(
				'tq_lesson_already_mapped',
				/* translators: %s: chapter title. */
				sprintf( __( 'This lesson is already mapped to the chapter "%s". Remove that mapping first.', 'tangnest-thinking-quest' ), $other['title'] ),
				409
			);
		}

		$previous = $this->adapter->count_lesson_completions( $lesson_id );

		if ( $old['course_id'] === $course_id && $old['lesson_id'] === $lesson_id ) {
			return array(
				'chapter'              => $chapter,
				'changed'              => false,
				'previous_completions' => $previous,
			);
		}

		if ( ! $this->chapters->set_mapping( $chapter_id, $course_id, $lesson_id ) ) {
			// The unique key on tutor_lesson_id caught a mapping saved at the same moment.
			return $this->error( 'tq_lesson_already_mapped', __( 'This lesson is already mapped to another chapter.', 'tangnest-thinking-quest' ), 409 );
		}

		$this->audit->log(
			$actor_id,
			'mapping_changed',
			'chapter',
			$chapter_id,
			$old,
			array(
				'course_id' => $course_id,
				'lesson_id' => $lesson_id,
			)
		);

		return array(
			'chapter'              => $this->chapters->find( $chapter_id ),
			'changed'              => true,
			'previous_completions' => $previous,
		);
	}

	/**
	 * @param string $code    Code.
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 * @return \WP_Error
	 */
	private function error( $code, $message, $status ) {
		return new \WP_Error( $code, $message, array( 'status' => $status ) );
	}
}
