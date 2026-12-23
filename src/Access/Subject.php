<?php
/**
 * What is known about the current user for one course. Plain PHP, no WordPress calls.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Subject {

	/** @var int 0 = guest. */
	public $user_id;

	/** @var bool Has tq_manage (administrator). */
	public $is_admin;

	/** @var bool Has tq_view_private_records in the user's own stored capabilities. */
	public $can_view_private;

	/** @var bool Enrolled in the course (checked on this request). */
	public $is_enrolled;

	/** @var bool Approved instructor of the course (checked on this request). */
	public $is_instructor;

	/** @var bool Tutor LMS 4.0+ is loaded. */
	public $tutor_available;

	/**
	 * @param int  $user_id          User id (0 = guest).
	 * @param bool $is_admin         Administrator.
	 * @param bool $can_view_private Own tq_view_private_records capability.
	 * @param bool $is_enrolled      Enrolled in the course.
	 * @param bool $is_instructor    Instructor of the course.
	 * @param bool $tutor_available  Tutor LMS available.
	 */
	public function __construct( $user_id, $is_admin, $can_view_private, $is_enrolled, $is_instructor, $tutor_available ) {
		$this->user_id          = max( 0, (int) $user_id );
		$this->is_admin         = (bool) $is_admin;
		$this->can_view_private = (bool) $can_view_private;
		$this->is_enrolled      = (bool) $is_enrolled;
		$this->is_instructor    = (bool) $is_instructor;
		$this->tutor_available  = (bool) $tutor_available;
	}

	/**
	 * @return bool
	 */
	public function is_guest() {
		return $this->user_id <= 0;
	}
}
