<?php
/**
 * WordPress side of access control: builds a Subject from the session (never from the
 * request), checks enrolment again on every call, asks AccessPolicy and logs private views.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Access;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AccessService {

	/** @var TutorAdapter */
	private $adapter;

	/** @var AccessPolicy */
	private $policy;

	/** @var AuditLog */
	private $audit;

	/** @var ClassScope|null 0.17.0: null = no classroom limits (tests of older versions). */
	private $scope;

	public function __construct( TutorAdapter $adapter, AccessPolicy $policy, AuditLog $audit, ?ClassScope $scope = null ) {
		$this->adapter = $adapter;
		$this->policy  = $policy;
		$this->audit   = $audit;
		$this->scope   = $scope;
	}

	/* ---------------- 0.17.0: classroom scope (ONE rule, ONE place) ---------------- */

	/**
	 * The learners the current user may see in the course: 'all', or a list of learner ids.
	 *
	 * 'all' = an administrator with tq_view_private_records, or the course's switch "Teachers see
	 * only their own classrooms" is off (0.15.0 behaviour). Otherwise the learners placed in the
	 * classrooms the current user leads in the course (an empty list = no classroom yet). A
	 * learner's own records are never limited by this (see scoped()).
	 *
	 * @param int $course_id Course.
	 * @return string|int[]
	 */
	public function learner_scope( $course_id ) {
		$course_id = (int) $course_id;
		if ( ! $this->limited( $course_id ) ) {
			return 'all';
		}
		$user_id = (int) get_current_user_id();
		return $this->scope->learners_in( $course_id, array_keys( $this->scope->teacher_rooms( $course_id, $user_id ) ) );
	}

	/**
	 * Is the current user limited to their classrooms in the course?
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function limited( $course_id ) {
		if ( ! $this->scope || (int) $course_id <= 0 || ! $this->scope->is_on( (int) $course_id ) ) {
			return false;
		}
		$user_id = (int) get_current_user_id();
		return ! ( $user_id > 0 && Capabilities::can_manage( $user_id ) && Capabilities::has_private_access( $user_id ) );
	}

	/**
	 * May the current user see this learner of the course (classroom scope only)?
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner.
	 * @return bool
	 */
	public function in_scope( $course_id, $learner_id ) {
		$scope = $this->learner_scope( $course_id );
		return 'all' === $scope || in_array( (int) $learner_id, $scope, true );
	}

	/**
	 * Keeps only the learners the current user may see (order kept).
	 *
	 * @param int   $course_id Course.
	 * @param int[] $ids       User ids.
	 * @return int[]
	 */
	public function scope_ids( $course_id, $ids ) {
		$scope = $this->learner_scope( $course_id );
		$ids   = array_map( 'intval', (array) $ids );
		if ( 'all' === $scope ) {
			return $ids;
		}
		$keep = array_flip( $scope );
		return array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $keep ) {
					return isset( $keep[ $id ] );
				}
			)
		);
	}

	/**
	 * Lists on the teacher's screens: scope_ids() and then the teacher's chosen classroom
	 * ("My classrooms" selector; the choice is checked again here on every request).
	 *
	 * @param int   $course_id Course.
	 * @param int[] $ids       User ids.
	 * @return int[]
	 */
	public function view_ids( $course_id, $ids ) {
		$ids = $this->scope_ids( $course_id, $ids );
		$room = $this->chosen_room( $course_id );
		if ( $room <= 0 ) {
			return $ids;
		}
		$keep = array_flip( $this->scope->learners_in( (int) $course_id, array( $room ) ) );
		return array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $keep ) {
					return isset( $keep[ $id ] );
				}
			)
		);
	}

	/**
	 * The current teacher's chosen classroom in the course (0 = all of their classrooms, or the
	 * user is not limited).
	 *
	 * @param int $course_id Course.
	 * @return int
	 */
	public function chosen_room( $course_id ) {
		if ( ! $this->limited( $course_id ) ) {
			return 0;
		}
		return $this->scope->choice( (int) $course_id, (int) get_current_user_id() );
	}

	/**
	 * Who teaches the learner in the course, for notifications: every instructor of the course
	 * while the switch is off (0.15.0); with it on, only the teacher of the learner's classroom
	 * while that teacher is still an approved instructor of the course (none = no classroom, or
	 * the classroom needs a teacher).
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner.
	 * @return int[]
	 */
	public function teachers_of( $course_id, $learner_id ) {
		$course_id = (int) $course_id;
		if ( ! $this->scope || ! $this->scope->is_on( $course_id ) ) {
			return array_map( 'intval', (array) $this->adapter->instructor_ids( $course_id ) );
		}
		$room = $this->scope->room_of( $course_id, (int) $learner_id );
		if ( ! $room || $room['teacher_id'] <= 0 || 'archived' === $room['state'] ) {
			return array();
		}
		return $this->adapter->is_course_instructor( $room['teacher_id'], $course_id ) ? array( $room['teacher_id'] ) : array();
	}

	/**
	 * Keeps the users (not only the current one) who may see the learner under the classroom
	 * scope: everyone while the switch is off; with it on, administrators with
	 * tq_view_private_records, the learner, and the teacher of the learner's classroom.
	 *
	 * @param int   $course_id  Course.
	 * @param int   $learner_id Learner.
	 * @param int[] $user_ids   Users.
	 * @return int[]
	 */
	public function may_see_learner( $course_id, $learner_id, $user_ids ) {
		$user_ids = array_values( array_unique( array_map( 'intval', (array) $user_ids ) ) );
		if ( ! $this->scope || ! $this->scope->is_on( (int) $course_id ) ) {
			return $user_ids;
		}
		$room    = $this->scope->room_of( (int) $course_id, (int) $learner_id );
		$teacher = $room && 'archived' !== $room['state'] ? $room['teacher_id'] : 0;
		return array_values(
			array_filter(
				$user_ids,
				static function ( $id ) use ( $learner_id, $teacher ) {
					return $id > 0 && ( $id === (int) $learner_id || $id === $teacher || ( Capabilities::can_manage( $id ) && Capabilities::has_private_access( $id ) ) );
				}
			)
		);
	}

	/**
	 * @return ClassScope|null
	 */
	public function class_scope() {
		return $this->scope;
	}

	/**
	 * A decision about someone else's learner record, limited to the classroom scope. The
	 * owner's own access is never limited.
	 *
	 * @param string  $decision  Policy decision.
	 * @param Subject $subject   Subject.
	 * @param int     $owner_id  Owner.
	 * @param int     $course_id Course.
	 * @return string
	 */
	private function scoped( $decision, Subject $subject, $owner_id, $course_id ) {
		if ( AccessPolicy::DENY === $decision || (int) $owner_id === $subject->user_id ) {
			return $decision;
		}
		return $this->in_scope( $course_id, (int) $owner_id ) ? $decision : AccessPolicy::DENY;
	}

	/**
	 * Subject for the logged-in user and one course.
	 *
	 * @param int $course_id Course id (0 = no course).
	 * @return Subject
	 */
	public function subject_for_course( $course_id ) {
		$user_id = (int) get_current_user_id();
		if ( $user_id <= 0 ) {
			return new Subject( 0, false, false, false, false, $this->adapter->is_available() );
		}
		return new Subject(
			$user_id,
			Capabilities::can_manage( $user_id ),
			Capabilities::has_private_access( $user_id ),
			$this->adapter->is_enrolled( $course_id, $user_id ),
			$this->adapter->is_course_instructor( $user_id, $course_id ),
			$this->adapter->is_available()
		);
	}

	/**
	 * Subject for a chapter: always against the chapter's mapped course.
	 *
	 * @param array $chapter Chapter.
	 * @return Subject
	 */
	public function subject_for_chapter( $chapter ) {
		return $this->subject_for_course( ChapterRepository::is_mapped( $chapter ) ? (int) $chapter['tutor_course_id'] : 0 );
	}

	/**
	 * @param array $chapter Chapter.
	 * @return bool
	 */
	public function can_view_chapter( $chapter ) {
		if ( ! $this->open( $chapter ) ) {
			return false;
		}
		return $this->policy->can_view_chapter( $this->subject_for_chapter( $chapter ), ChapterRepository::is_mapped( $chapter ) );
	}

	/**
	 * @return bool
	 */
	public function can_manage_mapping() {
		return $this->policy->can_manage_mapping( $this->subject_for_course( 0 ) );
	}

	/**
	 * Checks a record and logs an administrator's view of someone else's record.
	 * Call once per request per record.
	 *
	 * @param array $record Progress record.
	 * @return bool
	 */
	public function can_view_record( $record ) {
		$subject  = $this->subject_for_course( (int) $record['course_id'] );
		$decision = $this->scoped( $this->policy->record_decision( $subject, (int) $record['user_id'] ), $subject, (int) $record['user_id'], (int) $record['course_id'] );
		if ( AccessPolicy::ALLOW_LOGGED === $decision ) {
			$this->audit->log( $subject->user_id, 'private_record_viewed', 'progress', (int) $record['id'] );
		}
		return AccessPolicy::DENY !== $decision;
	}

	/**
	 * May the current user work on this item? The item's course must still be the chapter's
	 * mapped course, and enrolment in it is checked again on this call. (0.3.0)
	 *
	 * @param array $item    Item.
	 * @param array $chapter The item's chapter.
	 * @return bool
	 */
	public function can_work_on_item( $item, $chapter ) {
		if ( ! $this->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) || (int) $chapter['tutor_course_id'] !== (int) $item['course_id'] ) {
			return false;
		}
		return $this->policy->can_work_on_item( $this->subject_for_course( (int) $item['course_id'] ), (int) $item['user_id'] );
	}

	/**
	 * May the current user download this evidence file? Logs an administrator's view of
	 * someone else's file (ids only). Call once per request. (0.3.6)
	 *
	 * @param array $file      File row.
	 * @param array $item      The file's item.
	 * @param array $chapter   The item's chapter.
	 * @param bool  $submitted Part of a submission that was not withdrawn.
	 * @return bool
	 */
	public function can_download_file( $file, $item, $chapter, $submitted ) {
		if ( ! $this->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) || (int) $chapter['tutor_course_id'] !== (int) $item['course_id'] ) {
			return false;
		}
		if ( (int) $file['item_id'] !== (int) $item['id'] || (int) $file['user_id'] !== (int) $item['user_id'] ) {
			return false;
		}
		$subject  = $this->subject_for_course( (int) $item['course_id'] );
		$decision = $this->scoped( $this->policy->file_decision( $subject, (int) $item['user_id'], (bool) $submitted ), $subject, (int) $item['user_id'], (int) $item['course_id'] );
		if ( AccessPolicy::ALLOW_LOGGED === $decision ) {
			$this->audit->log( $subject->user_id, 'private_file_viewed', 'file', (int) $file['id'] );
		}
		return AccessPolicy::DENY !== $decision;
	}

	/**
	 * May the current user open the Teacher dashboard of this chapter? Logs an administrator's
	 * access (ids only) when $log is true. (0.5.0)
	 *
	 * @param array $chapter Chapter.
	 * @param bool  $log     Write the administrator's access to the audit log.
	 * @return bool
	 */
	public function can_review_chapter( $chapter, $log = false ) {
		if ( ! $this->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) ) {
			return false;
		}
		$subject  = $this->subject_for_chapter( $chapter );
		$decision = $this->policy->review_decision( $subject );
		if ( $log && AccessPolicy::ALLOW_LOGGED === $decision ) {
			$this->audit->log( $subject->user_id, 'private_reviews_viewed', 'chapter', (int) $chapter['id'] );
		}
		return AccessPolicy::DENY !== $decision;
	}

	/**
	 * May the current user review this learner's work in the chapter? Enrolment of the learner
	 * is checked again on this call. (0.5.0)
	 *
	 * @param array $chapter Chapter (must be mapped).
	 * @param int   $user_id The learner.
	 * @return bool
	 */
	public function can_review_learner( $chapter, $user_id ) {
		if ( ! $this->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) ) {
			return false;
		}
		$course  = (int) $chapter['tutor_course_id'];
		$subject = $this->subject_for_course( $course );
		if ( AccessPolicy::DENY === $this->policy->review_decision( $subject ) ) {
			return false; // No enrolment lookup for someone who may not review at all.
		}
		if ( ! $this->in_scope( $course, (int) $user_id ) ) {
			return false; // 0.17.0: outside the teacher's classrooms (answers like a missing learner).
		}
		return AccessPolicy::DENY !== $this->policy->review_learner_decision( $subject, (int) $user_id, $this->adapter->is_enrolled( $course, (int) $user_id ) );
	}

	/**
	 * May the current user review this item? Same as can_review_learner() for its owner, and the
	 * item must belong to the chapter's mapped course. (0.5.0)
	 *
	 * @param array $item    Item.
	 * @param array $chapter The item's chapter.
	 * @return bool
	 */
	public function can_review_item( $item, $chapter ) {
		if ( ! $this->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) || (int) $chapter['tutor_course_id'] !== (int) $item['course_id'] || (int) $chapter['id'] !== (int) $item['chapter_id'] ) {
			return false;
		}
		return $this->can_review_learner( $chapter, (int) $item['user_id'] );
	}

	/**
	 * 0.7.0: the chapter is published (unpublished chapters are refused for everyone).
	 *
	 * @param array $chapter Chapter.
	 * @return bool
	 */
	public function open( $chapter ) {
		return $this->policy->chapter_open( ChapterRepository::is_published( $chapter ) );
	}

	/**
	 * 0.7.0: may the current user save their resume position for this record?
	 *
	 * @param array $chapter Chapter.
	 * @param array $record  Progress record.
	 * @param bool  $preview The page is a staff preview.
	 * @return bool
	 */
	public function can_save_position( $chapter, $record, $preview ) {
		if ( ! $this->open( $chapter ) || (int) $record['chapter_id'] !== (int) $chapter['id'] ) {
			return false;
		}
		$mapped = ChapterRepository::is_mapped( $chapter );
		if ( ! $mapped || (int) $record['course_id'] !== (int) $chapter['tutor_course_id'] ) {
			return false;
		}
		return $this->policy->can_save_position( $this->subject_for_course( (int) $chapter['tutor_course_id'] ), $mapped, (int) $record['user_id'], (bool) $preview );
	}

	/**
	 * 0.7.0: private chapter content (upload, summary, delete).
	 *
	 * @return bool
	 */
	public function can_manage_private_content() {
		return $this->policy->can_manage_private_content( $this->subject_for_course( 0 ) );
	}

	/**
	 * 0.10.0: may the current user manage the course's live classes? (The caller checks that the
	 * course has a mapped, published chapter.)
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_manage_sessions( $course_id ) {
		return (int) $course_id > 0 && $this->policy->can_manage_sessions( $this->subject_for_course( (int) $course_id ) );
	}

	/**
	 * 0.10.0: may the current user see the course's live classes?
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_view_sessions( $course_id ) {
		return (int) $course_id > 0 && $this->policy->can_view_sessions( $this->subject_for_course( (int) $course_id ) );
	}

	/**
	 * Translated role label, e.g. "Administrator, Course instructor".
	 *
	 * @param Subject $subject Subject.
	 * @return string
	 */
	public function role_label( Subject $subject ) {
		$labels = array(
			'admin'      => __( 'Administrator', 'tangnest-thinking-quest' ),
			'instructor' => __( 'Course instructor', 'tangnest-thinking-quest' ),
			'learner'    => __( 'Learner', 'tangnest-thinking-quest' ),
		);
		$out = array();
		foreach ( $this->policy->roles( $subject ) as $key ) {
			$out[] = $labels[ $key ];
		}
		return implode( ', ', $out );
	}
}
