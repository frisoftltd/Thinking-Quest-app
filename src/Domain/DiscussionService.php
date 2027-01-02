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
			$rule = $this->room_rule( $course_id );
			return ! $rule || ! $rule['manage'] || (bool) $rule['rooms']; // 0.17.0: a teacher with no classroom yet reads only.
		}
		$subject = $this->access->subject_for_course( (int) $course_id );
		return $subject->tutor_available && $subject->is_enrolled;
	}

	/* ---------------- 0.17.0: classroom topics ---------------- */

	/**
	 * Classroom limit of the current user in the course: null = none (switch off, or an
	 * administrator with private access); else array( 'rooms' => classroom ids the user may
	 * read, 'manage' => the user moderates those classrooms (their teacher) ).
	 *
	 * @param int $course_id Course.
	 * @return array|null
	 */
	public function room_rule( $course_id ) {
		$course_id = (int) $course_id;
		$scope     = $this->access->class_scope();
		if ( ! $scope || ! $scope->is_on( $course_id ) || ! $this->access->limited( $course_id ) ) {
			return null;
		}
		$uid = (int) get_current_user_id();
		if ( $this->can_moderate( $course_id ) ) {
			return array(
				'rooms'  => array_keys( $scope->teacher_rooms( $course_id, $uid ) ),
				'manage' => true,
			);
		}
		$room = $scope->room_of( $course_id, $uid );
		return array(
			'rooms'  => $room && 'archived' !== $room['state'] ? array( $room['id'] ) : array(),
			'manage' => false,
		);
	}

	/**
	 * What the current user may do with one post: 'manage', 'read' or '' (treated as missing).
	 *
	 * @param array $post Post.
	 * @return string
	 */
	public function post_access( $post ) {
		$course = (int) $post['course_id'];
		if ( ! $this->can_read( $course ) ) {
			return '';
		}
		$uid    = (int) get_current_user_id();
		$shared = CommsRules::APPROVED === $post['status'] || ( CommsRules::PENDING === $post['status'] && (int) $post['author_id'] === $uid );
		$rule   = $this->room_rule( $course );
		if ( ! $rule ) {
			if ( $this->can_moderate( $course ) ) {
				return 'manage';
			}
			return $shared ? 'read' : '';
		}
		$room = isset( $post['classroom_id'] ) ? (int) $post['classroom_id'] : 0;
		if ( $room <= 0 ) {
			// Whole-course topics: everyone in the course reads the shared ones; only
			// administrators with private access moderate them. A limited teacher does not see
			// a topic written by a learner outside their classrooms.
			if ( $rule['manage'] && ! $this->visible_author( $course, (int) $post['author_id'] ) ) {
				return '';
			}
			return $shared ? 'read' : '';
		}
		if ( ! in_array( $room, $rule['rooms'], true ) ) {
			return '';
		}
		if ( $rule['manage'] ) {
			return 'manage';
		}
		return $shared ? 'read' : '';
	}

	/**
	 * Is the switch on for the course? (Refusals then answer like a missing post.)
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function limited_course( $course_id ) {
		$scope = $this->access->class_scope();
		return $scope && $scope->is_on( (int) $course_id );
	}

	/**
	 * Classroom of a new post. Switch off: 0 (whole course). Learner: their classroom (0 = none
	 * yet: a whole-course post that administrators moderate). Teacher: the asked classroom when
	 * they lead it, else their "My classrooms" choice, else their first classroom. Administrator
	 * with private access: the asked classroom of the course, else 0.
	 *
	 * @param int $course_id Course.
	 * @param int $asked     Requested classroom (0 = none).
	 * @return int
	 */
	private function new_post_room( $course_id, $asked ) {
		$scope = $this->access->class_scope();
		if ( ! $scope || ! $scope->is_on( (int) $course_id ) ) {
			return 0;
		}
		$rule = $this->room_rule( $course_id );
		if ( ! $rule ) {
			$room = $asked > 0 ? $scope->room( $asked ) : null;
			return $room && (int) $room['course_id'] === (int) $course_id && 'archived' !== $room['state'] ? (int) $room['id'] : 0;
		}
		if ( ! $rule['manage'] ) {
			return $rule['rooms'] ? (int) $rule['rooms'][0] : 0;
		}
		if ( $asked > 0 && in_array( (int) $asked, $rule['rooms'], true ) ) {
			return (int) $asked;
		}
		$chosen = $this->access->chosen_room( $course_id );
		if ( $chosen > 0 ) {
			return $chosen;
		}
		return $rule['rooms'] ? (int) $rule['rooms'][0] : 0;
	}

	/**
	 * Keeps the notification recipients who may still read the post (a classroom topic: its
	 * current learners, its teacher, administrators with private access).
	 *
	 * @param array $post Post.
	 * @param int[] $to   Users.
	 * @return int[]
	 */
	private function readers( $post, $to ) {
		$room_id = isset( $post['classroom_id'] ) ? (int) $post['classroom_id'] : 0;
		$scope   = $this->access->class_scope();
		if ( $room_id <= 0 || ! $scope || ! $scope->is_on( (int) $post['course_id'] ) ) {
			return $to;
		}
		$room    = $scope->room( $room_id );
		$teacher = $room && 'archived' !== $room['state'] ? (int) $room['teacher_id'] : 0;
		$members = array_flip( $scope->learners_in( (int) $post['course_id'], array( $room_id ) ) );
		return array_values(
			array_filter(
				array_map( 'intval', (array) $to ),
				static function ( $id ) use ( $teacher, $members ) {
					return $id > 0 && ( $id === $teacher || isset( $members[ $id ] ) || ( Capabilities::can_manage( $id ) && Capabilities::has_private_access( $id ) ) );
				}
			)
		);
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
		$rule    = $this->room_rule( $course_id ); // 0.17.0
		$status  = CommsRules::list_status( $status, $manager );
		$uid     = (int) get_current_user_id();
		$rows    = $this->posts->for_course( (int) $course_id, $status, $manager ? 0 : $uid, $rule ? $rule['rooms'] : null );
		if ( $rule && $rule['manage'] ) {
			// 0.17.0: a limited teacher does not see whole-course topics written by learners
			// outside their classrooms.
			$rows = array_values(
				array_filter(
					$rows,
					function ( $row ) use ( $course_id ) {
						return (int) $row['classroom_id'] > 0 || $this->visible_author( (int) $course_id, (int) $row['author_id'] );
					}
				)
			);
		}
		$managed = array();
		$read    = array();
		foreach ( $rows as $row ) {
			if ( $manager && ( ! $rule || 'manage' === $this->post_access( $row ) ) ) {
				$managed[] = $row['id'];
			} else {
				$read[] = $row['id'];
			}
		}
		$replies = $this->posts->replies( $managed, true ) + $this->posts->replies( $read, false );
		$out     = array();
		foreach ( $rows as $row ) {
			$out[] = $this->dto( $row, isset( $replies[ $row['id'] ] ) ? $replies[ $row['id'] ] : array(), in_array( $row['id'], $managed, true ) );
		}
		$list = array(
			'course'   => (int) $course_id,
			'title'    => (string) $this->adapter->course_title( (int) $course_id ),
			'status'   => $status,
			'manage'   => $manager,
			'write'    => $this->can_write( $course_id ),
			'posts'    => $out,
			'counts'   => $manager ? $this->posts->counts( (int) $course_id, $rule ? $rule['rooms'] : null ) : null,
		);
		return $list;
	}

	/**
	 * Waiting posts in the courses the current user moderates (menu and Class overview count).
	 *
	 * @return int
	 */
	public function waiting_count() {
		$courses = array_keys( $this->messages->managed_courses() );
		$rooms   = array();
		foreach ( $courses as $course ) {
			$rule             = $this->room_rule( $course ); // 0.17.0: only the teacher's classrooms.
			$rooms[ $course ] = $rule ? $rule['rooms'] : null;
		}
		return $courses ? $this->posts->count( $courses, CommsRules::PENDING, $rooms ) : 0;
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
			'classroom'   => $this->room_name( $row ), // 0.17.0: '' = whole course.
			'manage'      => (bool) $manager, // 0.17.0: the reader moderates this post.
		);
		$rule = $this->room_rule( (int) $row['course_id'] );
		$cut  = $rule && $rule['manage']; // 0.17.0: a limited teacher.
		foreach ( (array) $replies as $r ) {
			if ( $cut && ! $this->visible_author( (int) $row['course_id'], (int) $r['author_id'] ) ) {
				// A reply by a learner outside the teacher's classrooms (whole-course topics).
				$out['reply_count'] = max( 0, $out['reply_count'] - ( CommsRules::HIDDEN === $r['status'] ? 0 : 1 ) );
				continue;
			}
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
	 * 0.17.0: may the current (limited) teacher see who wrote this? Staff, themselves, and the
	 * learners of their classrooms.
	 *
	 * @param int $course_id Course.
	 * @param int $author_id Author.
	 * @return bool
	 */
	private function visible_author( $course_id, $author_id ) {
		return (int) get_current_user_id() === (int) $author_id || $this->is_teacher( (int) $author_id, (int) $course_id ) || $this->access->in_scope( (int) $course_id, (int) $author_id );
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
	public function create( $course_id, $title, $body, $asked_room = 0 ) {
		$uid     = (int) get_current_user_id();
		$manager = $this->can_moderate( $course_id );
		$chapter = $this->messages->chapter_of_course( $course_id );
		$room    = $this->new_post_room( $course_id, (int) $asked_room ); // 0.17.0
		$id      = $this->posts->create( (int) $course_id, $chapter ? (int) $chapter['id'] : 0, $uid, $title, $body, $manager ? CommsRules::APPROVED : CommsRules::PENDING, $manager ? $uid : 0, $room );
		$row     = $id ? $this->posts->find( $id ) : null;
		if ( ! $row ) {
			return null;
		}
		if ( ! $manager ) {
			// 0.17.0: with the switch on, the learner's classroom teacher only.
			$to = array_values(
				array_filter(
					$this->access->teachers_of( (int) $course_id, $uid ),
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
		$to = $this->readers( $post, CommsRules::reply_recipients( (int) $post['author_id'], $repliers, $uid ) );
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
		if ( 'approve' === $action && (int) $post['author_id'] !== $uid && $this->readers( $post, array( (int) $post['author_id'] ) ) ) {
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
		$manager = 'manage' === $this->post_access( $row );
		$replies = $this->posts->replies( array( $post_id ), $manager );
		return $this->dto( $row, isset( $replies[ $post_id ] ) ? $replies[ $post_id ] : array(), $manager );
	}

	/**
	 * @param array $row Post.
	 * @return string Classroom name ('' = whole course).
	 */
	private function room_name( $row ) {
		$id    = isset( $row['classroom_id'] ) ? (int) $row['classroom_id'] : 0;
		$scope = $this->access->class_scope();
		$room  = $id > 0 && $scope ? $scope->room( $id ) : null;
		return $room ? $room['name'] : '';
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
