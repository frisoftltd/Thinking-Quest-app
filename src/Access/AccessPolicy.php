<?php
/**
 * Access rules as plain PHP (no WordPress calls), so they can be unit tested.
 *
 * Rules (Phase 1):
 * - Guest or not enrolled: nothing.
 * - Enrolled learner: the chapter and only their own record.
 * - Course instructor: the chapter and all learners' records in that course.
 * - Unrelated instructor: nothing.
 * - Administrator: the chapter and the mapping; other people's records only with
 *   tq_view_private_records, and each such view is logged.
 * - Rights add up: an administrator who teaches the course has instructor rights there.
 * - Tutor LMS missing or older than 4.0: no chapter or record access for anyone.
 *
 * Rule added in Phase 2 (0.3.0):
 * - Activity work (read the draft, save, submit, withdraw): only the enrolled owner.
 *   Instructors and administrators never read unsubmitted drafts or change learner work.
 *
 * Rule added in 0.3.6:
 * - Evidence file download: the enrolled owner at any time; the course instructor and an
 *   administrator with tq_view_private_records only once the file is part of a submission
 *   that has not been withdrawn (an administrator's view of someone else's file is logged).
 *   Upload and remove follow can_work_on_item (only the enrolled owner).
 *
 * Rules added in 0.5.0 (teacher review; the rules above are unchanged):
 * - Review (open the Teacher dashboard, read submitted work, verify, ask to revise, reopen):
 *   the course instructor; an administrator only with tq_view_private_records (logged).
 *   Everyone else, including an administrator without that capability, gets nothing.
 * - A review always concerns a learner enrolled in that course, and never the reviewer's own work.
 *
 * Rules added in 0.7.0 (the rules above are unchanged):
 * - An unpublished chapter (the placeholders for chapters 2 to 6) is closed to everyone,
 *   administrators included: every request for it is refused.
 * - The learner's last place (resume position): only the enrolled learner, for their own
 *   record, on a mapped chapter; never in staff preview.
 * - Private chapter content (upload, summary, delete): administrators (tq_manage) only.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AccessPolicy {

	const DENY         = 'deny';
	const ALLOW        = 'allow';
	const ALLOW_LOGGED = 'allow_logged';

	/**
	 * May the subject open the chapter?
	 *
	 * @param Subject $subject Subject for the chapter's mapped course.
	 * @param bool    $mapped  The chapter is mapped to a course and lesson.
	 * @return bool
	 */
	public function can_view_chapter( Subject $subject, $mapped ) {
		if ( $subject->is_guest() || ! $subject->tutor_available ) {
			return false;
		}
		if ( $subject->is_admin ) {
			return true; // Administrators also see an unmapped chapter (with a "not mapped" note).
		}
		if ( ! $mapped ) {
			return false;
		}
		return $subject->is_enrolled || $subject->is_instructor;
	}

	/**
	 * May the subject change the chapter mapping?
	 *
	 * @param Subject $subject Subject.
	 * @return bool
	 */
	public function can_manage_mapping( Subject $subject ) {
		return ! $subject->is_guest() && $subject->is_admin;
	}

	/**
	 * May the subject read a progress record?
	 *
	 * @param Subject $subject  Subject for the record's course.
	 * @param int     $owner_id User id that owns the record.
	 * @return string One of DENY, ALLOW, ALLOW_LOGGED.
	 */
	public function record_decision( Subject $subject, $owner_id ) {
		$owner_id = (int) $owner_id;
		if ( $subject->is_guest() || ! $subject->tutor_available || $owner_id <= 0 ) {
			return self::DENY;
		}

		$own = $owner_id === $subject->user_id;

		if ( $own && $subject->is_enrolled ) {
			return self::ALLOW;
		}
		if ( $subject->is_instructor ) {
			return self::ALLOW;
		}
		if ( $subject->is_admin && $subject->can_view_private ) {
			return $own ? self::ALLOW : self::ALLOW_LOGGED;
		}
		return self::DENY;
	}

	/**
	 * May the subject read the draft of, save, submit or withdraw an activity item? (0.3.0)
	 *
	 * @param Subject $subject  Subject for the item's course.
	 * @param int     $owner_id User id that owns the item.
	 * @return bool
	 */
	public function can_work_on_item( Subject $subject, $owner_id ) {
		$owner_id = (int) $owner_id;
		if ( $subject->is_guest() || ! $subject->tutor_available || $owner_id <= 0 ) {
			return false;
		}
		return $owner_id === $subject->user_id && $subject->is_enrolled;
	}

	/**
	 * May the subject download an evidence file? (0.3.6)
	 *
	 * @param Subject $subject   Subject for the file's course.
	 * @param int     $owner_id  User id that owns the file.
	 * @param bool    $submitted The file is part of a submission that was not withdrawn.
	 * @return string One of DENY, ALLOW, ALLOW_LOGGED.
	 */
	public function file_decision( Subject $subject, $owner_id, $submitted ) {
		$owner_id = (int) $owner_id;
		if ( $subject->is_guest() || ! $subject->tutor_available || $owner_id <= 0 ) {
			return self::DENY;
		}
		$own = $owner_id === $subject->user_id;
		if ( $own && $subject->is_enrolled ) {
			return self::ALLOW;
		}
		if ( ! $submitted ) {
			return self::DENY;
		}
		if ( $subject->is_instructor ) {
			return self::ALLOW;
		}
		if ( $subject->is_admin && $subject->can_view_private ) {
			return $own ? self::ALLOW : self::ALLOW_LOGGED;
		}
		return self::DENY;
	}

	/**
	 * May the subject review work in the course (Teacher dashboard)? (0.5.0)
	 *
	 * @param Subject $subject Subject for the course.
	 * @return string One of DENY, ALLOW, ALLOW_LOGGED.
	 */
	public function review_decision( Subject $subject ) {
		if ( $subject->is_guest() || ! $subject->tutor_available ) {
			return self::DENY;
		}
		if ( $subject->is_instructor ) {
			return self::ALLOW;
		}
		if ( $subject->is_admin && $subject->can_view_private ) {
			return self::ALLOW_LOGGED;
		}
		return self::DENY;
	}

	/**
	 * May the subject review one learner's work in the course? (0.5.0)
	 *
	 * @param Subject $subject        Subject for the course.
	 * @param int     $owner_id       The learner.
	 * @param bool    $owner_enrolled The learner is enrolled in the course (checked on this request).
	 * @return string One of DENY, ALLOW, ALLOW_LOGGED.
	 */
	public function review_learner_decision( Subject $subject, $owner_id, $owner_enrolled ) {
		$owner_id = (int) $owner_id;
		if ( $owner_id <= 0 || ! $owner_enrolled || $owner_id === $subject->user_id ) {
			return self::DENY;
		}
		return $this->review_decision( $subject );
	}

	/**
	 * 0.7.0: an unpublished chapter is closed to everyone.
	 *
	 * @param bool $published The chapter is published.
	 * @return bool
	 */
	public function chapter_open( $published ) {
		return (bool) $published;
	}

	/**
	 * 0.7.0: may the subject save this resume position?
	 *
	 * @param Subject $subject  Subject for the chapter's mapped course.
	 * @param bool    $mapped   The chapter is mapped.
	 * @param int     $owner_id User id that owns the progress record.
	 * @param bool    $preview  The subject only previews the chapter (staff preview).
	 * @return bool
	 */
	public function can_save_position( Subject $subject, $mapped, $owner_id, $preview ) {
		if ( $subject->is_guest() || ! $subject->tutor_available || ! $mapped || $preview ) {
			return false;
		}
		return $subject->is_enrolled && (int) $owner_id === (int) $subject->user_id;
	}

	/**
	 * 0.7.0: may the subject upload, see the summary of, or delete private chapter content?
	 *
	 * @param Subject $subject Subject.
	 * @return bool
	 */
	public function can_manage_private_content( Subject $subject ) {
		return ! $subject->is_guest() && $subject->is_admin;
	}

	/**
	 * 0.10.0: may the subject plan, edit and cancel live classes of the course? Same rule as
	 * reviews: an instructor of the course, or an administrator with private access.
	 *
	 * @param Subject $subject Subject for the course.
	 * @return bool
	 */
	public function can_manage_sessions( Subject $subject ) {
		return self::DENY !== $this->review_decision( $subject );
	}

	/**
	 * 0.10.0: may the subject see the live classes of the course (and the Join link)? Enrolled
	 * learners, and those who may manage them.
	 *
	 * @param Subject $subject Subject for the course.
	 * @return bool
	 */
	public function can_view_sessions( Subject $subject ) {
		if ( $subject->is_guest() || ! $subject->tutor_available ) {
			return false;
		}
		return $subject->is_enrolled || $this->can_manage_sessions( $subject );
	}

	/**
	 * Role label keys for display, e.g. array( 'admin', 'instructor' ).
	 *
	 * @param Subject $subject Subject.
	 * @return string[]
	 */
	public function roles( Subject $subject ) {
		$roles = array();
		if ( $subject->is_admin ) {
			$roles[] = 'admin';
		}
		if ( $subject->is_instructor ) {
			$roles[] = 'instructor';
		}
		if ( $subject->is_enrolled ) {
			$roles[] = 'learner';
		}
		return $roles;
	}
}
