<?php
/**
 * 0.11.0: class discussions of a course (our tables; Tutor's Q&A is not used or migrated).
 *
 * - Read: learners enrolled in the course, and those who may moderate it.
 * - Moderate (approve, hide, unhide, hide a reply): the same rule as reviews (an instructor of
 *   the course, or an administrator with private access).
 * - A learner's post waits for a teacher ('pending'); a teacher's post is published at once.
 *   Replies to a published post are visible at once; a teacher can hide them.
 * - Only titles and texts written here are shown: no private work, feedback, messages or grades.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\PostRepository;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DiscussionService {

	/** @var TutorAdapter */
	private $adapter;

	/** @var PostRepository */
	private $posts;

	/** @var MessageService */
	private $messages;

	/** @var NotificationService */
	private $notes;

	/** @var AccessService */
	private $access;

	/** @var array<int, string> */
	private $roles = array();

	public function __construct( TutorAdapter $adapter, PostRepository $posts, MessageService $messages, NotificationService $notes, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->posts    = $posts;
		$this->messages = $messages;
		$this->notes    = $notes;
		$this->access   = $access;
	}

	/* ---------------- Who may ---------------- */

	/**
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_moderate( $course_id ) {
		return MessageService::active() && null !== $this->messages->chapter_of_course( $course_id ) && $this->access->can_manage_sessions( (int) $course_id );
	}

	/**
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_read( $course_id ) {
		return MessageService::active() && null !== $this->messages->chapter_of_course( $course_id ) && $this->access->can_view_sessions( (int) $course_id );
	}

	/**
	 * Learners write only in courses they are enrolled in; moderators may write too.
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_write( $course_id ) {
		if ( ! $this->can_read( $course_id ) ) {
			return false;
		}
		if ( $this->can_moderate( $course_id ) ) {
			return true;
		}
		$subject = $this->access->subject_for_course( (int) $course_id );
		return $subject->tutor_available && $subject->is_enrolled;
	}

	/* ---------------- Read ---------------- */

	/**
	 * @param int $id Post.
	 * @return array|null
	 */
	public function find( $id ) {
		return $this->posts->find( (int) $id );
	}

	/**
	 * @param int $id Reply.
	 * @return array|null
	 */
	public function find_reply( $id ) {
		return $this->posts->find_reply( (int) $id );
	}

	/**
	 * Posts of a course for the current user.
	 *
	 * @param int    $course_id Course (already checked with can_read()).
	 * @param string $status    Requested status (learners always get approved + own pending).
	 * @return array
	 */
	public function list_for( $course_id, $status ) {
		$manager = $this->can_moderate( $course_id );
		$status  = CommsRules::list_status( $status, $manager );
		$uid     = (int) get_current_user_id();
		$rows    = $this->posts->for_course( (int) $course_id, $status, $manager ? 0 : $uid );
		$replies = $this->posts->replies(
			array_map(
				static function ( $p ) {
					return $p['id'];
				},
				$rows
			),
			$manager
		);
		$out = array();
		foreach ( $rows as $row ) {
			$out[] = $this->dto( $row, isset( $replies[ $row['id'] ] ) ? $replies[ $row['id'] ] : array(), $manager );
		}
		return array(
			'course'   => (int) $course_id,
			'title'    => (string) $this->adapter->course_title( (int) $course_id ),
			'status'   => $status,
			'manage'   => $manager,
			'write'    => $this->can_write( $course_id ),
			'posts'    => $out,
			'counts'   => $manager ? $this->posts->counts( (int) $course_id ) : null,
		);
	}

	/**
	 * Waiting posts in the courses the current user moderates (menu and Class overview count).
	 *
	 * @return int
	 */
	public function waiting_count() {
		$courses = array_keys( $this->messages->managed_courses() );
		return $courses ? $this->posts->count( $courses, CommsRules::PENDING ) : 0;
	}

	/**
	 * @param array   $row     Post.
	 * @param array[] $replies Its replies.
	 * @param bool    $manager The reader moderates.
	 * @return array
	 */
	public function dto( $row, $replies, $manager ) {
		$uid = (int) get_current_user_id();
		$out = array(
			'id'          => (int) $row['id'],
			'course_id'   => (int) $row['course_id'],
			'title'       => (string) $row['title'],
			'body'        => (string) $row['body'],
			'status'      => (string) $row['status'],
			'mine'        => (int) $row['author_id'] === $uid,
			'author'      => $this->messages->name( (int) $row['author_id'] ),
			'teacher'     => $this->is_teacher( (int) $row['author_id'], (int) $row['course_id'] ),
			'at'          => MessageService::iso( (string) $row['created_at'] ),
			'reply_count' => (int) $row['reply_count'],
			'replies'     => array(),
		);
		foreach ( (array) $replies as $r ) {
			$out['replies'][] = array(
				'id'      => (int) $r['id'],
				'body'    => (string) $r['body'],
				'mine'    => (int) $r['author_id'] === $uid,
				'author'  => $this->messages->name( (int) $r['author_id'] ),
				'teacher' => $this->is_teacher( (int) $r['author_id'], (int) $row['course_id'] ),
				'hidden'  => $manager && CommsRules::HIDDEN === $r['status'],
				'at'      => MessageService::iso( (string) $r['created_at'] ),
			);
		}
		return $out;
	}

	/**
	 * @param int $user_id   User.
	 * @param int $course_id Course.
	 * @return bool The user teaches the course (instructor or administrator).
	 */
	private function is_teacher( $user_id, $course_id ) {
		$k = $user_id . ':' . $course_id;
		if ( ! isset( $this->roles[ $k ] ) ) {
			$this->roles[ $k ] = ( Capabilities::can_manage( $user_id ) || $this->adapter->is_course_instructor( $user_id, $course_id ) ) ? '1' : '0';
		}
		return '1' === $this->roles[ $k ];
	}

	/* ---------------- Write ---------------- */

	/**
	 * New post. Learners: waiting for a teacher; teachers: published.
	 *
	 * @param int    $course_id Course (already checked with can_write()).
	 * @param string $title     Clean title.
	 * @param string $body      Clean text.
	 * @return array|null DTO.
	 */
	public function create( $course_id, $title, $body ) {
		$uid     = (int) get_current_user_id();
		$manager = $this->can_moderate( $course_id );
		$chapter = $this->messages->chapter_of_course( $course_id );
		$id      = $this->posts->create( (int) $course_id, $chapter ? (int) $chapter['id'] : 0, $uid, $title, $body, $manager ? CommsRules::APPROVED : CommsRules::PENDING, $manager ? $uid : 0 );
		$row     = $id ? $this->posts->find( $id ) : null;
		if ( ! $row ) {
			return null;
		}
		if ( ! $manager ) {
			$to = array_values(
				array_filter(
					$this->adapter->instructor_ids( (int) $course_id ),
					static function ( $id ) use ( $uid ) {
						return (int) $id !== $uid;
					}
				)
			);
			if ( $to ) {
				/* translators: %s: learner's name. */
				$this->notes->notify( $to, NotificationRules::POST_WAITING, sprintf( __( '%s shared a post with the class', 'tangnest-thinking-quest' ), $this->messages->name( $uid ) ), $title, $this->url( $course_id, '#tq-t-discussions' ), NotificationRules::REF_POST, $id );
			}
		}
		return $this->dto( $row, array(), $manager );
	}

	/**
	 * Reply to a published post.
	 *
	 * @param array  $post Post (already checked with can_write() for its course).
	 * @param string $body Clean text.
	 * @return array|null Fresh post DTO.
	 */
	public function reply( $post, $body ) {
		$uid      = (int) get_current_user_id();
		$repliers = $this->posts->repliers( (int) $post['id'] );
		$id       = $this->posts->add_reply( (int) $post['id'], $uid, $body );
		if ( ! $id ) {
			return null;
		}
		$to = CommsRules::reply_recipients( (int) $post['author_id'], $repliers, $uid );
		if ( $to ) {
			$this->notes->notify( $to, NotificationRules::POST_REPLY, __( 'New reply in Discussions', 'tangnest-thinking-quest' ), (string) $post['title'], $this->url( (int) $post['course_id'], '#tq-discussions' ), NotificationRules::REF_POST, (int) $post['id'] );
		}
		return $this->fresh( (int) $post['id'] );
	}

	/**
	 * Approve, hide or unhide a post.
	 *
	 * @param array  $post   Post (moderation already checked).
	 * @param string $action approve | hide | unhide.
	 * @return array{status: int, post?: array}
	 */
	public function moderate( $post, $action ) {
		$to = CommsRules::post_after( (string) $post['status'], $action );
		if ( '' === $to ) {
			return array( 'status' => 409, 'post' => $this->fresh( (int) $post['id'] ) );
		}
		$uid = (int) get_current_user_id();
		$this->posts->set_status( (int) $post['id'], $to, $uid );
		if ( 'approve' === $action && (int) $post['author_id'] !== $uid ) {
			$this->notes->notify( array( (int) $post['author_id'] ), NotificationRules::POST_APPROVED, __( 'Your post is now shared with your class', 'tangnest-thinking-quest' ), (string) $post['title'], $this->url( (int) $post['course_id'], '#tq-discussions' ), NotificationRules::REF_POST, (int) $post['id'] );
		}
		return array( 'status' => 200, 'post' => $this->fresh( (int) $post['id'] ) );
	}

	/**
	 * @param array $reply Reply (moderation already checked).
	 * @return array|null Fresh post DTO.
	 */
	public function hide_reply( $reply ) {
		$this->posts->hide_reply( (int) $reply['id'], (int) $reply['post_id'] );
		return $this->fresh( (int) $reply['post_id'] );
	}

	/**
	 * @param int $post_id Post.
	 * @return array|null
	 */
	private function fresh( $post_id ) {
		$row = $this->posts->find( $post_id );
		if ( ! $row ) {
			return null;
		}
		$manager = $this->can_moderate( (int) $row['course_id'] );
		$replies = $this->posts->replies( array( $post_id ), $manager );
		return $this->dto( $row, isset( $replies[ $post_id ] ) ? $replies[ $post_id ] : array(), $manager );
	}

	/**
	 * @param int    $course_id Course.
	 * @param string $hash      Hash.
	 * @return string
	 */
	private function url( $course_id, $hash ) {
		$chapter = $this->messages->chapter_of_course( (int) $course_id );
		return $chapter ? $this->messages->lesson_url( (int) $chapter['id'], $hash ) : '';
	}
}
