<?php
/**
 * 0.11.0: private messages between a learner and the teachers of the course, attached to one
 * piece of work (an activity step or a project stage).
 *
 * Who may read and write a conversation: the learner who owns the work (still enrolled), and
 * those who may review that learner's work (the same rule as reviews: an instructor of the
 * course, or an administrator with private access; an administrator's opening is logged).
 * Every list is scoped on the server: a learner's own conversations, or the courses the teacher
 * may review. Messages never change, verify or unlock any work. No model answers, teacher
 * guidance or grades are part of any reply here.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\ThreadRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MessageService {

	const LEARNER = 'learner';
	const TEACHER = 'teacher';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ItemRepository */
	private $items;

	/** @var ThreadRepository */
	private $threads;

	/** @var NotificationService */
	private $notes;

	/** @var AccessService */
	private $access;

	/** @var array<int, array|null> */
	private $chapter_cache = array();

	/** @var array<int, array|null> */
	private $item_cache = array();

	/** @var array<int, string> */
	private $names = array();

	/** @var array<int, array>|null */
	private $managed = null;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ItemRepository $items, ThreadRepository $threads, NotificationService $notes, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->items    = $items;
		$this->threads  = $threads;
		$this->notes    = $notes;
		$this->access   = $access;
	}

	/**
	 * Messages and discussions are on: the "New Home dashboard" setting and schema 16.
	 *
	 * @return bool
	 */
	public static function active() {
		return Settings::home_dashboard() && Migrator::comms_ready();
	}

	/* ---------------- Courses and chapters ---------------- */

	/**
	 * @param int $id Chapter.
	 * @return array|null
	 */
	public function chapter( $id ) {
		$id = (int) $id;
		if ( ! array_key_exists( $id, $this->chapter_cache ) ) {
			$this->chapter_cache[ $id ] = $id > 0 ? $this->chapters->find( $id ) : null;
		}
		return $this->chapter_cache[ $id ];
	}

	/**
	 * The course's first mapped, published chapter, or null.
	 *
	 * @param int $course_id Course.
	 * @return array|null
	 */
	public function chapter_of_course( $course_id ) {
		$best = null;
		foreach ( $this->chapters->find_mapped_by_course( (int) $course_id ) as $chapter ) {
			if ( ChapterRepository::is_published( $chapter ) && ( ! $best || (int) $chapter['position'] < (int) $best['position'] ) ) {
				$best = $chapter;
			}
		}
		return $best;
	}

	/**
	 * Courses (mapped, published chapter) where the current user may review work.
	 *
	 * @return array<int, array> course id => array( 'id', 'title' ).
	 */
	public function managed_courses() {
		if ( null !== $this->managed ) {
			return $this->managed;
		}
		$out = array();
		foreach ( $this->chapters->published() as $chapter ) {
			if ( ! ChapterRepository::is_mapped( $chapter ) ) {
				continue;
			}
			$course = (int) $chapter['tutor_course_id'];
			if ( isset( $out[ $course ] ) || ! $this->access->can_manage_sessions( $course ) ) {
				continue;
			}
			$out[ $course ] = array(
				'id'    => $course,
				'title' => (string) $this->adapter->course_title( $course ),
			);
		}
		$this->managed = $out;
		return $out;
	}

	/**
	 * Lesson address of a chapter plus a hash ('' = none).
	 *
	 * @param int    $chapter_id Chapter.
	 * @param string $hash       E.g. '#tq-msg-4'.
	 * @return string
	 */
	public function lesson_url( $chapter_id, $hash ) {
		$chapter = $this->chapter( $chapter_id );
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) ) {
			return '';
		}
		$url = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
		return '' !== $url ? $url . $hash : '';
	}

	/* ---------------- Who may read ---------------- */

	/**
	 * The current user's role in a conversation: 'learner', 'teacher' or '' (no access).
	 *
	 * @param array $thread Thread row.
	 * @param bool  $log    Log an administrator's opening (ids only).
	 * @return string
	 */
	public function role( $thread, $log = false ) {
		$chapter = $this->chapter( (int) $thread['chapter_id'] );
		if ( ! $chapter || ! $this->access->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) || (int) $chapter['tutor_course_id'] !== (int) $thread['course_id'] ) {
			return '';
		}
		$uid = (int) get_current_user_id();
		if ( $uid <= 0 ) {
			return '';
		}
		if ( $uid === (int) $thread['learner_id'] ) {
			$subject = $this->access->subject_for_course( (int) $thread['course_id'] );
			return ( $subject->tutor_available && $subject->is_enrolled ) ? self::LEARNER : '';
		}
		if ( $this->access->can_review_learner( $chapter, (int) $thread['learner_id'] ) ) {
			if ( $log ) {
				$this->access->can_review_chapter( $chapter, true ); // Logs an administrator's access.
			}
			return self::TEACHER;
		}
		return '';
	}

	/* ---------------- Start a conversation ---------------- */

	/**
	 * Finds or creates the conversation about one item and step.
	 *
	 * @param int    $item_id Item.
	 * @param string $step    Step (activities).
	 * @return array{status: int, thread?: array, created?: bool}
	 */
	public function start_for_item( $item_id, $step ) {
		$item = $this->item( (int) $item_id );
		if ( ! $item ) {
			return array( 'status' => 404 );
		}
		$ctx = CommsRules::context_for_item( (string) $item['item_key'], (string) $step );
		if ( ! $ctx ) {
			return array( 'status' => 400 );
		}
		$chapter = $this->chapter( (int) $item['chapter_id'] );
		if ( ! $chapter ) {
			return array( 'status' => 404 );
		}
		$uid = (int) get_current_user_id();
		$ok  = $uid === (int) $item['user_id'] ? $this->access->can_work_on_item( $item, $chapter ) : $this->access->can_review_item( $item, $chapter );
		if ( ! $ok ) {
			return array( 'status' => $this->refused_status( (int) $item['course_id'] ) );
		}
		$result = $this->threads->find_or_create( (int) $item['course_id'], (int) $item['chapter_id'], (int) $item['user_id'], $ctx['type'], (int) $item['id'], $ctx['key'] );
		if ( ! $result['thread'] ) {
			return array( 'status' => 500 );
		}
		return array( 'status' => $result['created'] ? 201 : 200, 'thread' => $result['thread'], 'created' => $result['created'] );
	}

	/**
	 * Finds or creates a learner's general conversation in a course.
	 *
	 * @param int $course_id  Course.
	 * @param int $learner_id Learner (0 = the current user).
	 * @return array{status: int, thread?: array, created?: bool}
	 */
	public function start_general( $course_id, $learner_id ) {
		$chapter = $this->chapter_of_course( (int) $course_id );
		if ( ! $chapter ) {
			return array( 'status' => 404 );
		}
		$uid     = (int) get_current_user_id();
		$learner = $learner_id > 0 ? (int) $learner_id : $uid;
		if ( $learner === $uid ) {
			$subject = $this->access->subject_for_course( (int) $course_id );
			$ok      = $subject->tutor_available && $subject->is_enrolled;
		} else {
			$ok = $this->access->can_review_learner( $chapter, $learner );
		}
		if ( ! $ok ) {
			return array( 'status' => $this->refused_status( (int) $course_id ) );
		}
		$result = $this->threads->find_or_create( (int) $course_id, (int) $chapter['id'], $learner, CommsRules::CTX_GENERAL, (int) $course_id, '' );
		if ( ! $result['thread'] ) {
			return array( 'status' => 500 );
		}
		return array( 'status' => $result['created'] ? 201 : 200, 'thread' => $result['thread'], 'created' => $result['created'] );
	}

	/* ---------------- Read ---------------- */

	/**
	 * @param int $id Thread.
	 * @return array|null
	 */
	public function find( $id ) {
		return $this->threads->find( (int) $id );
	}

	/**
	 * One page of a conversation for the current user.
	 *
	 * @param array  $thread Thread (role already checked).
	 * @param string $role   Role.
	 * @param int    $before Older than this message id (0 = newest page).
	 * @return array
	 */
	public function page( $thread, $role, $before ) {
		$uid  = (int) get_current_user_id();
		$page = $this->threads->messages( (int) $thread['id'], (int) $before );
		$out  = array();
		foreach ( $page['messages'] as $m ) {
			$out[] = $this->message_dto( $m, $thread, $uid );
		}
		$summary = $this->summary_for( $thread, $role );
		return array(
			'thread'   => $summary,
			'messages' => $out,
			'more'     => $page['more'],
		);
	}

	/**
	 * @param array $m      Message.
	 * @param array $thread Thread.
	 * @param int   $uid    Reader.
	 * @return array
	 */
	private function message_dto( $m, $thread, $uid ) {
		$from_learner = (int) $m['sender_id'] === (int) $thread['learner_id'];
		return array(
			'id'   => (int) $m['id'],
			'mine' => (int) $m['sender_id'] === $uid,
			'from' => $from_learner ? self::LEARNER : self::TEACHER,
			'name' => $this->name( (int) $m['sender_id'] ),
			'body' => (string) $m['body'],
			'at'   => self::iso( (string) $m['created_at'] ),
		);
	}

	/**
	 * Summary of one conversation for its list row (counts for the current user).
	 *
	 * @param array  $thread Thread.
	 * @param string $role   Role.
	 * @return array
	 */
	private function summary_for( $thread, $role ) {
		$uid  = (int) get_current_user_id();
		$rows = self::LEARNER === $role ? $this->threads->summaries_for_learner( $uid ) : $this->threads->summaries_for_courses( array( (int) $thread['course_id'] ), $uid, $this->scopes( array( (int) $thread['course_id'] ) ) );
		foreach ( $rows as $row ) {
			if ( (int) $row['id'] === (int) $thread['id'] ) {
				return $this->dto( $row, $role );
			}
		}
		$thread['total']       = 0;
		$thread['unread']      = 0;
		$thread['last_body']   = '';
		$thread['last_sender'] = 0;
		return $this->dto( $thread, $role );
	}

	/**
	 * The learner's Messages tree.
	 *
	 * @return array
	 */
	public function learner_tree() {
		$uid  = (int) get_current_user_id();
		$list = array();
		foreach ( $this->threads->summaries_for_learner( $uid ) as $row ) {
			if ( self::LEARNER !== $this->role( $row ) ) {
				continue; // Not enrolled any more, or the chapter closed.
			}
			$list[] = $this->dto( $row, self::LEARNER );
		}
		$unread = 0;
		foreach ( $list as $t ) {
			$unread += (int) $t['unread'];
		}
		return array(
			'mode'    => self::LEARNER,
			'tree'    => CommsRules::tree( $list ),
			'threads' => $list,
			'unread'  => $unread,
		);
	}

	/**
	 * The teacher's inbox across the courses they may review (unread first, then newest).
	 *
	 * @return array
	 */
	public function teacher_inbox() {
		$uid     = (int) get_current_user_id();
		$courses = $this->managed_courses();
		$list    = array();
		foreach ( $this->threads->summaries_for_courses( array_keys( $courses ), $uid, $this->scopes( array_keys( $courses ) ) ) as $row ) {
			if ( self::TEACHER !== $this->role( $row ) ) {
				continue; // The learner left the course, or the chapter closed.
			}
			$list[] = $this->dto( $row, self::TEACHER );
		}
		$list   = CommsRules::sort_inbox( $list );
		$unread = 0;
		foreach ( $list as $t ) {
			$unread += (int) $t['unread'];
		}
		$course_list = array();
		foreach ( $courses as $c ) {
			$course_list[] = $c;
		}
		return array(
			'mode'    => self::TEACHER,
			'threads' => $list,
			'unread'  => $unread,
			'courses' => $course_list,
		);
	}

	/**
	 * Unread counts for the menus (learner: own conversations; teacher: their courses).
	 *
	 * @return array{learner: int, teacher: int}
	 */
	public function unread_counts() {
		$uid     = (int) get_current_user_id();
		$courses = array_keys( $this->managed_courses() );
		return array(
			'learner' => $this->threads->unread_total( 'learner', $uid ),
			'teacher' => $courses ? $this->threads->unread_total( 'courses', $uid, $courses, $this->scopes( $courses ) ) : 0,
		);
	}

	/**
	 * Unread per item and step for one learner's chapter (the "Ask your teacher" buttons).
	 *
	 * @param int $chapter_id Chapter.
	 * @return array<string, array> item key => array( step/context key => array( thread, unread, total ) ).
	 */
	public function learner_counts( $chapter_id ) {
		$out = array();
		foreach ( $this->threads->summaries_for_learner( (int) get_current_user_id() ) as $row ) {
			if ( (int) $row['chapter_id'] !== (int) $chapter_id ) {
				continue;
			}
			$item = $this->item( (int) $row['context_id'] );
			if ( ! $item || CommsRules::CTX_GENERAL === $row['context_type'] ) {
				continue;
			}
			$out[ (string) $item['item_key'] ][ (string) $row['context_key'] ] = array(
				'thread' => (int) $row['id'],
				'unread' => (int) $row['unread'],
				'total'  => (int) $row['total'],
			);
		}
		return $out;
	}

	/**
	 * DTO of a conversation summary. No answers, guidance or grades.
	 *
	 * @param array  $row  Summary row.
	 * @param string $role Reader's role.
	 * @return array
	 */
	public function dto( $row, $role ) {
		$uid     = (int) get_current_user_id();
		$chapter = $this->chapter( (int) $row['chapter_id'] );
		$item    = CommsRules::CTX_GENERAL === $row['context_type'] ? null : $this->item( (int) $row['context_id'] );
		$dto     = array(
			'id'              => (int) $row['id'],
			'course_id'       => (int) $row['course_id'],
			'chapter_id'      => (int) $row['chapter_id'],
			'chapter_title'   => $chapter ? (string) $chapter['title'] : '',
			'category'        => CommsRules::category( (string) $row['context_type'] ),
			'context_type'    => (string) $row['context_type'],
			'item_id'         => $item ? (int) $item['id'] : 0,
			'item_key'        => $item ? (string) $item['item_key'] : '',
			'context_key'     => (string) $row['context_key'],
			'unread'          => isset( $row['unread'] ) ? (int) $row['unread'] : 0,
			'total'           => isset( $row['total'] ) ? (int) $row['total'] : 0,
			'last_message_at' => self::iso( (string) $row['last_message_at'] ),
			'excerpt'         => isset( $row['last_body'] ) ? CommsRules::excerpt( (string) $row['last_body'] ) : '',
			'last_mine'       => isset( $row['last_sender'] ) && (int) $row['last_sender'] === $uid,
			'lesson_url'      => $this->lesson_url( (int) $row['chapter_id'], '' ),
		);
		if ( self::TEACHER === $role ) {
			$dto['learner_id']   = (int) $row['learner_id'];
			$dto['learner_name'] = $this->name( (int) $row['learner_id'] );
			$dto['course_title'] = (string) $this->adapter->course_title( (int) $row['course_id'] );
		}
		return $dto;
	}

	/* ---------------- Write ---------------- */

	/**
	 * Sends a message. The same request id returns the first message, once.
	 *
	 * @param array  $thread     Thread (role already checked).
	 * @param string $role       Sender's role.
	 * @param string $body       Clean text.
	 * @param string $request_id Request id.
	 * @return array{status: int, message?: array}
	 */
	public function send( $thread, $role, $body, $request_id ) {
		$uid   = (int) get_current_user_id();
		$first = $this->threads->message_by_request( $request_id );
		if ( $first ) {
			if ( (int) $first['thread_id'] !== (int) $thread['id'] || (int) $first['sender_id'] !== $uid ) {
				return array( 'status' => 400 );
			}
			return array( 'status' => 200, 'message' => $this->message_dto( $first, $thread, $uid ) );
		}
		$result = $this->threads->add_message( (int) $thread['id'], $uid, $body, $request_id );
		if ( ! $result['message'] ) {
			return array( 'status' => 500 );
		}
		$message = $result['message'];
		if ( (int) $message['thread_id'] !== (int) $thread['id'] || (int) $message['sender_id'] !== $uid ) {
			return array( 'status' => 400 );
		}
		if ( $result['created'] ) {
			$this->threads->mark_read( (int) $thread['id'], $uid, (int) $message['id'] );
			$this->notify( $thread, $role, $uid );
		}
		return array( 'status' => $result['created'] ? 201 : 200, 'message' => $this->message_dto( $message, $thread, $uid ) );
	}

	/**
	 * Marks the conversation read for the current user (and its bell items).
	 *
	 * @param array $thread Thread.
	 * @return array{bell: int}
	 */
	public function mark_read( $thread ) {
		$uid  = (int) get_current_user_id();
		$last = $this->threads->last_message_id( (int) $thread['id'] );
		if ( $last > 0 ) {
			$this->threads->mark_read( (int) $thread['id'], $uid, $last );
		}
		return array( 'bell' => $this->notes->mark_read_ref( $uid, NotificationRules::REF_THREAD, (int) $thread['id'] ) );
	}

	/**
	 * 'message_new' for the other side: the learner, or the course's instructors and anyone
	 * else who wrote in the conversation. One unread notification per conversation at most.
	 *
	 * @param array  $thread Thread.
	 * @param string $role   Sender's role.
	 * @param int    $sender Sender.
	 */
	private function notify( $thread, $role, $sender ) {
		$about = $this->about( $thread );
		if ( self::TEACHER === $role ) {
			$to    = array( (int) $thread['learner_id'] );
			$title = __( 'Your teacher replied', 'tangnest-thinking-quest' );
			$url   = $this->lesson_url( (int) $thread['chapter_id'], '#tq-msg-' . (int) $thread['id'] );
		} else {
			// 0.17.0: with the switch on, the learner's classroom teacher (none while the
			// classroom needs a teacher: administrators see it in the inbox) instead of every
			// instructor; earlier writers only while they may still read the conversation.
			$to = $this->access->teachers_of( (int) $thread['course_id'], (int) $thread['learner_id'] );
			foreach ( $this->threads->senders( (int) $thread['id'] ) as $id ) {
				$to[] = (int) $id;
			}
			$to = $this->access->may_see_learner( (int) $thread['course_id'], (int) $thread['learner_id'], $to );
			$to = array_values(
				array_filter(
					array_unique( $to ),
					static function ( $id ) use ( $sender, $thread ) {
						return (int) $id !== (int) $sender && (int) $id !== (int) $thread['learner_id'];
					}
				)
			);
			/* translators: %s: learner's name. */
			$title = sprintf( __( 'New message from %s', 'tangnest-thinking-quest' ), $this->name( (int) $thread['learner_id'] ) );
			$url   = $this->lesson_url( (int) $thread['chapter_id'], '#tq-t-msg-' . (int) $thread['id'] );
		}
		if ( $to ) {
			$this->notes->notify( $to, NotificationRules::MESSAGE, $title, $about, $url, NotificationRules::REF_THREAD, (int) $thread['id'] );
		}
	}

	/**
	 * "Activity 2 · Predict" / "Project stage 3" (the notification body; never the message text).
	 *
	 * @param array $thread Thread.
	 * @return string
	 */
	private function about( $thread ) {
		$item = CommsRules::CTX_GENERAL === $thread['context_type'] ? null : $this->item( (int) $thread['context_id'] );
		if ( ! $item ) {
			return __( 'A message about your learning', 'tangnest-thinking-quest' );
		}
		$steps = array(
			'predict' => __( 'Predict', 'tangnest-thinking-quest' ),
			'test'    => __( 'Test', 'tangnest-thinking-quest' ),
			'check'   => __( 'Check', 'tangnest-thinking-quest' ),
		);
		if ( 1 === preg_match( '/^activity-(\d+)$/', (string) $item['item_key'], $m ) ) {
			$step = isset( $steps[ $thread['context_key'] ] ) ? $steps[ $thread['context_key'] ] : '';
			/* translators: 1: activity number, 2: step name. */
			return sprintf( __( 'Activity %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $m[1], $step );
		}
		if ( 1 === preg_match( '/^stage-(\d+)$/', (string) $item['item_key'], $m ) ) {
			/* translators: %d: stage number. */
			return sprintf( __( 'Project stage %d', 'tangnest-thinking-quest' ), (int) $m[1] );
		}
		return '';
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * 0.17.0: a refusal answers like a missing record while the course's switch is on (403 as
	 * in 0.15.0 while it is off).
	 *
	 * @param int $course_id Course.
	 * @return int
	 */
	private function refused_status( $course_id ) {
		$scope = $this->access->class_scope();
		return $scope && $scope->is_on( (int) $course_id ) ? 404 : 403;
	}

	/**
	 * 0.17.0: classroom scope of the current user per course (see AccessService::learner_scope()).
	 *
	 * @param int[] $courses Courses.
	 * @return array course id => 'all' | int[]
	 */
	private function scopes( $courses ) {
		$out = array();
		foreach ( (array) $courses as $course ) {
			$out[ (int) $course ] = $this->access->learner_scope( (int) $course );
		}
		return $out;
	}

	/**
	 * @param int $id Item.
	 * @return array|null
	 */
	private function item( $id ) {
		$id = (int) $id;
		if ( ! array_key_exists( $id, $this->item_cache ) ) {
			$this->item_cache[ $id ] = $id > 0 ? $this->items->find( $id ) : null;
		}
		return $this->item_cache[ $id ];
	}

	/**
	 * @param int $user_id User.
	 * @return string Display name.
	 */
	public function name( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! isset( $this->names[ $user_id ] ) ) {
			$user                   = $user_id > 0 ? get_userdata( $user_id ) : false;
			$this->names[ $user_id ] = $user ? (string) $user->display_name : '';
		}
		return $this->names[ $user_id ];
	}

	/**
	 * UTC MySQL time as ISO 8601 ('' stays '').
	 *
	 * @param string $utc Time.
	 * @return string
	 */
	public static function iso( $utc ) {
		return '' === $utc ? '' : str_replace( ' ', 'T', $utc ) . 'Z';
	}
}
