<?php
/**
 * 0.17.0: hides a teacher's notification about a learner outside their classrooms (the learner
 * moved, or the classroom's teacher changed). Only while the course's switch is on; nothing is
 * deleted (NotificationService marks a hidden unread notification read).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Access;

use Tangnest\ThinkingQuest\Data\ExamRepository;
use Tangnest\ThinkingQuest\Data\ThreadRepository;
use Tangnest\ThinkingQuest\Domain\DiscussionService;
use Tangnest\ThinkingQuest\Domain\NotificationRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NoteScope {

	/** @var AccessService */
	private $access;

	/** @var ThreadRepository */
	private $threads;

	/** @var ExamRepository */
	private $exams;

	/** @var DiscussionService */
	private $discussions;

	public function __construct( AccessService $access, ThreadRepository $threads, ExamRepository $exams, DiscussionService $discussions ) {
		$this->access      = $access;
		$this->threads     = $threads;
		$this->exams       = $exams;
		$this->discussions = $discussions;
	}

	/**
	 * Does any course have the switch on (otherwise nothing is filtered)?
	 *
	 * @return bool
	 */
	public function active() {
		$scope = $this->access->class_scope();
		return $scope && (bool) $scope->courses_on();
	}

	/**
	 * @param array $item    Notification (with ref_type and ref_id).
	 * @param int   $user_id Its reader.
	 * @return bool True = show.
	 */
	public function __invoke( $item, $user_id ) {
		$scope = $this->access->class_scope();
		if ( ! $scope || ! $scope->courses_on() ) {
			return true; // No course has the switch on: 0.15.0.
		}
		$ref = isset( $item['ref_id'] ) ? (int) $item['ref_id'] : 0;
		switch ( isset( $item['type'] ) ? (string) $item['type'] : '' ) {
			case NotificationRules::MESSAGE:
				$thread = $ref > 0 ? $this->threads->find( $ref ) : null;
				if ( ! $thread || (int) $thread['learner_id'] === (int) $user_id ) {
					return true;
				}
				return (bool) $this->access->may_see_learner( (int) $thread['course_id'], (int) $thread['learner_id'], array( (int) $user_id ) );
			case NotificationRules::EXAM_SUBMITTED:
				$attempt = $ref > 0 ? $this->exams->find( $ref ) : null;
				if ( ! $attempt ) {
					return true;
				}
				return (bool) $this->access->may_see_learner( (int) $attempt['course_id'], (int) $attempt['learner_id'], array( (int) $user_id ) );
			case NotificationRules::POST_WAITING:
			case NotificationRules::POST_REPLY:
			case NotificationRules::POST_APPROVED:
				$post = $ref > 0 ? $this->discussions->find( $ref ) : null;
				if ( ! $post || ! $scope->is_on( (int) $post['course_id'] ) || (int) get_current_user_id() !== (int) $user_id ) {
					return true;
				}
				return '' !== $this->discussions->post_access( $post );
		}
		return true;
	}
}
