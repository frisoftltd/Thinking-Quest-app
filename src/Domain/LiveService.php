<?php
/**
 * 0.10.0: live classes. The teacher pastes a Google Meet link; we never call Google.
 *
 * - On only when the "New Home dashboard" setting is on and the schema is 15 (active()).
 * - Plan / edit / cancel write tq_sessions, keep the Tutor Pro mirror in step (MeetMirror) and
 *   notify the enrolled learners (never teachers or administrators).
 * - The "today" reminder is one WP-Cron event per class (tq_live_reminder, args: id) at 07:00
 *   site time on the day; reminded_at makes it go once.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\SessionRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\MeetMirror;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LiveService {

	const CRON = 'tq_live_reminder';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var SessionRepository */
	private $sessions;

	/** @var NotificationService */
	private $notes;

	/** @var MeetMirror */
	private $mirror;

	/** @var AccessService */
	private $access;

	/** @var int|null Fixed "now" for tests. */
	private $now = null;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, SessionRepository $sessions, NotificationService $notes, MeetMirror $mirror, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->sessions = $sessions;
		$this->notes    = $notes;
		$this->mirror   = $mirror;
		$this->access   = $access;
	}

	/**
	 * @return bool
	 */
	public static function active() {
		return Settings::home_dashboard() && Migrator::live_ready();
	}

	public function register() {
		add_action( self::CRON, array( $this, 'run_reminder' ) );
		$this->mirror->register();
	}

	/**
	 * @return string Site time zone (name or offset).
	 */
	public static function tz() {
		if ( function_exists( 'wp_timezone_string' ) ) {
			return (string) wp_timezone_string();
		}
		$tz = (string) get_option( 'timezone_string', '' );
		return '' !== $tz ? $tz : 'UTC';
	}

	/**
	 * @param int|null $ts Fixed time (tests), null = real time.
	 */
	public function set_now( $ts ) {
		$this->now = null === $ts ? null : (int) $ts;
	}

	/**
	 * @return int
	 */
	public function now() {
		return null === $this->now ? time() : $this->now;
	}

	/* ---------------- Courses ---------------- */

	/**
	 * The course's first mapped, published chapter (by position), or null.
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
	 * The current user may manage the course's classes (mapped, published chapter + rule).
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_manage( $course_id ) {
		return self::active() && null !== $this->chapter_of_course( $course_id ) && $this->access->can_manage_sessions( $course_id );
	}

	/**
	 * The current user may see the course's classes.
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function can_view( $course_id ) {
		return self::active() && null !== $this->chapter_of_course( $course_id ) && $this->access->can_view_sessions( $course_id );
	}

	/**
	 * Mapped courses the current user may manage, for the form's course list.
	 *
	 * @return array[] id, title, chapter_title.
	 */
	public function managed_courses() {
		$out = array();
		foreach ( $this->chapters->published() as $chapter ) {
			if ( ! ChapterRepository::is_mapped( $chapter ) ) {
				continue;
			}
			$course = (int) $chapter['tutor_course_id'];
			if ( isset( $out[ $course ] ) || ! $this->access->can_manage_sessions( $course ) ) {
				continue;
			}
			$first          = $this->chapter_of_course( $course );
			$out[ $course ] = array(
				'id'            => $course,
				'title'         => (string) $this->adapter->course_title( $course ),
				'chapter_title' => $first ? (string) $first['title'] : '',
			);
		}
		return array_values( $out );
	}

	/**
	 * Address of the learner Live classes page of a course ('' = none).
	 *
	 * @param int $course_id Course.
	 * @return string
	 */
	public function learner_url( $course_id ) {
		$chapter = $this->chapter_of_course( $course_id );
		$url     = $chapter ? (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] ) : '';
		return '' !== $url ? $url . '#tq-live' : '';
	}

	/* ---------------- Write ---------------- */

	/**
	 * Plans a class. The same request id returns the first class without notifying again.
	 *
	 * @param int    $course_id  Course (already checked with can_manage()).
	 * @param array  $in         Form values.
	 * @param string $request_id Request id.
	 * @return array{ok: bool, fields?: string[], session?: array, created?: bool}
	 */
	public function plan( $course_id, $in, $request_id ) {
		$check = SessionRules::validate( $in, self::tz() );
		$first = $this->sessions->find_by_request( $course_id, $request_id );
		if ( $first ) {
			return array( 'ok' => true, 'session' => $first, 'created' => false );
		}
		if ( ! $check['ok'] ) {
			return array( 'ok' => false, 'fields' => $check['fields'] );
		}
		$room = $this->new_session_room( $course_id, isset( $in['classroom'] ) ? (int) $in['classroom'] : 0 ); // 0.17.0
		if ( $room < 0 ) {
			return array( 'ok' => false, 'fields' => array( 'classroom' ) );
		}
		$chapter = $this->chapter_of_course( $course_id );
		$v       = $check['value'];
		$result  = $this->sessions->insert(
			array(
				'course_id'  => (int) $course_id,
				'chapter_id' => $chapter ? (int) $chapter['id'] : 0,
				'title'      => $v['title'],
				'starts_at'  => $v['starts_at'],
				'minutes'    => $v['minutes'],
				'meet_url'   => $v['meet_url'],
				'note'       => $v['note'],
				'created_by'   => (int) get_current_user_id(),
				'request_id'   => (string) $request_id,
				'classroom_id' => $room,
			)
		);
		$session = $this->sessions->find( $result['id'] );
		if ( ! $session ) {
			return array( 'ok' => false, 'fields' => array() );
		}
		if ( $result['created'] ) {
			$session = $this->sync_mirror( $session );
			$this->send( $session, NotificationRules::PLANNED );
			$this->schedule( $session );
		}
		return array( 'ok' => true, 'session' => $session, 'created' => $result['created'] );
	}

	/**
	 * Edits a planned class. Learners are told only when the time, length or link changed.
	 *
	 * @param array $session Row (planned).
	 * @param array $in      Form values.
	 * @return array{ok: bool, fields?: string[], session?: array}
	 */
	public function edit( $session, $in ) {
		if ( SessionRules::STATUS_PLANNED !== $session['status'] ) {
			return array( 'ok' => false, 'fields' => array( 'status' ) );
		}
		$check = SessionRules::validate( $in, self::tz() );
		if ( ! $check['ok'] ) {
			return array( 'ok' => false, 'fields' => $check['fields'] );
		}
		$v       = $check['value'];
		$changed = SessionRules::changed_for_learners( $session, $v );
		$moved   = $session['starts_at'] !== $v['starts_at'];
		$this->sessions->update( $session['id'], $v, $moved );
		$fresh = $this->sessions->find( $session['id'] );
		if ( ! $fresh ) {
			return array( 'ok' => false, 'fields' => array() );
		}
		$fresh = $this->sync_mirror( $fresh );
		if ( $changed ) {
			$this->send( $fresh, NotificationRules::CHANGED );
		}
		if ( $moved ) {
			$this->schedule( $fresh );
		}
		return array( 'ok' => true, 'session' => $fresh );
	}

	/**
	 * Cancels a class: the row stays (status cancelled), the mirror is deleted, learners are told.
	 *
	 * @param array $session Row.
	 * @return array Fresh row.
	 */
	public function cancel( $session ) {
		if ( $this->sessions->cancel( $session['id'] ) ) {
			if ( $session['mirror_post_id'] ) {
				$this->mirror->delete( $session['mirror_post_id'] );
				$this->sessions->set_mirror( $session['id'], null );
			}
			wp_clear_scheduled_hook( self::CRON, array( (int) $session['id'] ) );
			$fresh = $this->sessions->find( $session['id'] );
			if ( $fresh && SessionRules::is_coming( $fresh, $this->now() ) ) {
				$this->send( $fresh, NotificationRules::CANCELLED );
			}
		}
		$fresh = $this->sessions->find( $session['id'] );
		return $fresh ? $fresh : $session;
	}

	/**
	 * Creates or updates the Tutor Pro mirror (no mirror when the add-on is off).
	 *
	 * @param array $session Row.
	 * @return array Row with mirror_post_id.
	 */
	private function sync_mirror( $session ) {
		if ( ! empty( $session['classroom_id'] ) ) {
			return $session; // 0.17.0: a classroom class is never copied to the Tutor calendar.
		}
		$author = get_userdata( (int) $session['created_by'] );
		$post   = $this->mirror->save( $session, ( $author && isset( $author->user_email ) ) ? (string) $author->user_email : '', self::tz() );
		if ( $post !== (int) $session['mirror_post_id'] ) {
			if ( ! $post && $session['mirror_post_id'] ) {
				$this->mirror->delete( $session['mirror_post_id'] ); // The add-on was switched off.
			}
			$this->sessions->set_mirror( $session['id'], $post ? $post : null );
			$session['mirror_post_id'] = $post;
		}
		return $session;
	}

	/* ---------------- Reminder ---------------- */

	/**
	 * Schedules the reminder at 07:00 site time on the day, or sends it now when that time has
	 * passed on the day itself.
	 *
	 * @param array $session Row.
	 */
	private function schedule( $session ) {
		wp_clear_scheduled_hook( self::CRON, array( (int) $session['id'] ) );
		if ( SessionRules::reminder_due( $session, $this->now(), self::tz(), true ) ) {
			$this->remind( $session );
			return;
		}
		$at = SessionRules::reminder_time( $session['starts_at'], self::tz() );
		if ( $at > $this->now() ) {
			wp_schedule_single_event( $at, self::CRON, array( (int) $session['id'] ) );
		}
	}

	/**
	 * WP-Cron handler.
	 *
	 * @param int $session_id Session id.
	 */
	public function run_reminder( $session_id ) {
		if ( ! self::active() ) {
			return;
		}
		$session = $this->sessions->find( (int) $session_id );
		if ( $session && SessionRules::reminder_due( $session, $this->now(), self::tz() ) ) {
			$this->remind( $session );
		}
	}

	/**
	 * Sends "today" once (claim_reminder() lets one caller through).
	 *
	 * @param array $session Row.
	 */
	private function remind( $session ) {
		if ( $this->sessions->claim_reminder( $session['id'] ) ) {
			$this->send( $session, NotificationRules::TODAY );
		}
	}

	/* ---------------- Notifications ---------------- */

	/**
	 * Enrolled learners of the course, without its instructors and administrators.
	 *
	 * @param int $course_id Course.
	 * @return int[]
	 */
	public function learners( $course_id ) {
		$out = array();
		foreach ( $this->adapter->enrolled_user_ids( (int) $course_id ) as $user_id ) {
			if ( Capabilities::can_manage( $user_id ) || $this->adapter->is_course_instructor( $user_id, (int) $course_id ) ) {
				continue;
			}
			$out[] = (int) $user_id;
		}
		return $out;
	}

	/**
	 * 0.17.0: who hears about a class: every learner of the course for a whole-course class; only
	 * the classroom's current learners for a classroom class.
	 *
	 * @param array $session Row.
	 * @return int[]
	 */
	public function audience( $session ) {
		$all  = $this->learners( $session['course_id'] );
		$room = isset( $session['classroom_id'] ) ? (int) $session['classroom_id'] : 0;
		$cs   = $this->access->class_scope();
		if ( $room <= 0 || ! $cs ) {
			return $all;
		}
		return array_values( array_intersect( $all, $cs->learners_in( (int) $session['course_id'], array( $room ) ) ) );
	}

	/**
	 * @param array  $session Row.
	 * @param string $type    Type.
	 */
	private function send( $session, $type ) {
		$titles = array(
			NotificationRules::PLANNED   => __( 'New live class', 'tangnest-thinking-quest' ),
			NotificationRules::CHANGED   => __( 'Live class changed', 'tangnest-thinking-quest' ),
			NotificationRules::CANCELLED => __( 'Live class cancelled', 'tangnest-thinking-quest' ),
			NotificationRules::TODAY     => __( 'Live class today', 'tangnest-thinking-quest' ),
		);
		$ts   = (int) SessionRules::ts( $session['starts_at'] );
		/* translators: 1: class title, 2: weekday and date, 3: start time. */
		$body = sprintf( __( '%1$s: %2$s, %3$s', 'tangnest-thinking-quest' ), $session['title'], self::format( $ts, 'l j F' ), self::format( $ts, 'H:i' ) );
		$this->notes->notify( $this->audience( $session ), $type, $titles[ $type ], $body, $this->learner_url( $session['course_id'] ), NotificationRules::REF_SESSION, $session['id'] );
	}

	/* ---------------- Read ---------------- */

	/**
	 * The course's classes for a screen.
	 *
	 * @param int    $course_id Course.
	 * @param string $scope     coming | past | all.
	 * @param bool   $manager   The viewer manages the classes (sees cancelled past classes).
	 * @return array[] DTOs.
	 */
	public function list_for( $course_id, $scope, $manager ) {
		$now  = $this->now();
		$out  = array();
		$rows = $this->sessions->for_courses( array( (int) $course_id ) );
		foreach ( $rows as $s ) {
			if ( '' === $this->session_access( $s ) ) {
				continue; // 0.17.0: another classroom's class.
			}
			$coming = SessionRules::is_coming( $s, $now );
			if ( ( 'coming' === $scope && ! $coming ) || ( 'past' === $scope && $coming ) ) {
				continue;
			}
			if ( ! $coming && ! $manager && SessionRules::STATUS_CANCELLED === $s['status'] ) {
				continue;
			}
			$out[] = $this->dto( $s );
		}
		if ( 'past' === $scope ) {
			$out = array_reverse( $out ); // Newest first.
		}
		return $out;
	}

	/**
	 * The "Next class" of the courses for the Home card (planned, within 14 days), or null.
	 *
	 * @param int[] $course_ids Courses.
	 * @return array|null DTO.
	 */
	public function next_for( $course_ids ) {
		$now  = $this->now();
		$rows = $this->sessions->planned_after( $course_ids, gmdate( 'Y-m-d H:i:s', $now ), gmdate( 'Y-m-d H:i:s', $now + 86400 * SessionRules::HOME_DAYS ) );
		$rows = array_values(
			array_filter(
				$rows,
				function ( $s ) {
					return '' !== $this->session_access( $s ); // 0.17.0
				}
			)
		);
		$next = SessionRules::next( $rows, $now );
		return $next ? $this->dto( $next ) : null;
	}

	/**
	 * @param array $s Row.
	 * @return array
	 */
	public function dto( $s ) {
		$tz      = self::tz();
		$start   = (int) SessionRules::ts( $s['starts_at'] );
		$teacher = get_userdata( (int) $s['created_by'] );
		return array(
			'id'       => (int) $s['id'],
			'course'   => (int) $s['course_id'],
			'title'    => $s['title'],
			'status'   => $s['status'],
			'state'    => SessionRules::join_state( $s['starts_at'], $s['minutes'], $this->now() ),
			'start'    => $start,
			'end'      => $start + 60 * (int) $s['minutes'],
			'opens'    => $start - SessionRules::EARLY,
			'minutes'  => (int) $s['minutes'],
			'day'      => self::format( $start, 'l' ),
			'dateText' => self::format( $start, 'j F Y' ),
			'time'     => self::format( $start, 'H:i' ),
			'endTime'  => self::format( $start + 60 * (int) $s['minutes'], 'H:i' ),
			'opensAt'  => self::format( $start - SessionRules::EARLY, 'H:i' ),
			'date'     => SessionRules::utc_to_local( $s['starts_at'], $tz, 'Y-m-d' ),
			'timeIn'   => SessionRules::utc_to_local( $s['starts_at'], $tz, 'H:i' ),
			'url'      => SessionRules::STATUS_PLANNED === $s['status'] && ! $this->link_hidden( $s ) ? $s['meet_url'] : '',
			'note'     => $s['note'],
			'teacher'  => ( $teacher && isset( $teacher->display_name ) ) ? (string) $teacher->display_name : '',
			'mirrored' => (int) $s['mirror_post_id'] > 0,
			'classroom' => $this->room_name( $s ), // 0.17.0: '' = whole course.
			'editable'  => 'manage' === $this->session_access( $s ),
		);
	}

	/* ---------------- 0.17.0: classroom classes ---------------- */

	/**
	 * Classroom limit of the current user in the course: null = none (switch off, or an
	 * administrator with private access); else array( 'rooms' => classrooms whose classes the
	 * user sees, 'manage' => the user plans them (their teacher) ).
	 *
	 * @param int $course_id Course.
	 * @return array|null
	 */
	public function room_rule( $course_id ) {
		$course_id = (int) $course_id;
		$cs        = $this->access->class_scope();
		if ( ! $cs || ! $cs->is_on( $course_id ) || ! $this->access->limited( $course_id ) ) {
			return null;
		}
		$uid = (int) get_current_user_id();
		if ( $this->access->can_manage_sessions( $course_id ) ) {
			return array(
				'rooms'  => array_keys( $cs->teacher_rooms( $course_id, $uid ) ),
				'manage' => true,
			);
		}
		$room = $cs->room_of( $course_id, $uid );
		return array(
			'rooms'  => $room && 'archived' !== $room['state'] ? array( $room['id'] ) : array(),
			'manage' => false,
		);
	}

	/**
	 * What the current user may do with a class: 'manage', 'view' or '' (treated as missing).
	 * Whole-course classes: everyone in the course sees them; with the switch on only
	 * administrators with private access change them.
	 *
	 * @param array $s Row.
	 * @return string
	 */
	public function session_access( $s ) {
		$course = (int) $s['course_id'];
		$rule   = $this->room_rule( $course );
		if ( ! $rule ) {
			if ( $this->access->can_manage_sessions( $course ) ) {
				return 'manage';
			}
			return $this->access->can_view_sessions( $course ) ? 'view' : '';
		}
		$room = isset( $s['classroom_id'] ) ? (int) $s['classroom_id'] : 0;
		if ( $room <= 0 ) {
			return $this->access->can_view_sessions( $course ) ? 'view' : '';
		}
		if ( ! in_array( $room, $rule['rooms'], true ) ) {
			return '';
		}
		return $rule['manage'] ? 'manage' : 'view';
	}

	/**
	 * Classroom of a new class: 0 = whole course, -1 = refused (a limited teacher without a
	 * classroom). Teachers: the asked classroom they lead, else their "My classrooms" choice,
	 * else their first classroom. Administrators with private access: the asked classroom of the
	 * course, else the whole course.
	 *
	 * @param int $course_id Course.
	 * @param int $asked     Requested classroom.
	 * @return int
	 */
	private function new_session_room( $course_id, $asked ) {
		$cs = $this->access->class_scope();
		if ( ! $cs || ! $cs->is_on( (int) $course_id ) ) {
			return 0;
		}
		$rule = $this->room_rule( $course_id );
		if ( ! $rule ) {
			$room = $asked > 0 ? $cs->room( $asked ) : null;
			return $room && (int) $room['course_id'] === (int) $course_id && 'archived' !== $room['state'] ? (int) $room['id'] : 0;
		}
		if ( ! $rule['rooms'] ) {
			return -1;
		}
		if ( $asked > 0 && in_array( (int) $asked, $rule['rooms'], true ) ) {
			return (int) $asked;
		}
		$chosen = $this->access->chosen_room( $course_id );
		return $chosen > 0 ? $chosen : (int) $rule['rooms'][0];
	}

	/**
	 * The Join link of a classroom class is hidden while the classroom needs a teacher.
	 *
	 * @param array $s Row.
	 * @return bool
	 */
	private function link_hidden( $s ) {
		$room_id = isset( $s['classroom_id'] ) ? (int) $s['classroom_id'] : 0;
		$cs      = $this->access->class_scope();
		if ( $room_id <= 0 || ! $cs || ! $cs->is_on( (int) $s['course_id'] ) ) {
			return false;
		}
		$room = $cs->room( $room_id );
		return ! $room || 'archived' === $room['state'] || $room['teacher_id'] <= 0 || ! $this->adapter->is_course_instructor( $room['teacher_id'], (int) $s['course_id'] );
	}

	/**
	 * @param array $s Row.
	 * @return string
	 */
	private function room_name( $s ) {
		$id   = isset( $s['classroom_id'] ) ? (int) $s['classroom_id'] : 0;
		$cs   = $this->access->class_scope();
		$room = $id > 0 && $cs ? $cs->room( $id ) : null;
		return $room ? $room['name'] : '';
	}

	/**
	 * A Unix time in the site time zone (translated month and day names when WordPress is there).
	 *
	 * @param int    $ts     Unix time.
	 * @param string $format Format.
	 * @return string
	 */
	public static function format( $ts, $format ) {
		if ( function_exists( 'wp_date' ) ) {
			return (string) wp_date( $format, (int) $ts, SessionRules::zone( self::tz() ) );
		}
		return SessionRules::utc_to_local( gmdate( 'Y-m-d H:i:s', (int) $ts ), self::tz(), $format );
	}

	/**
	 * Session row (for the REST controller).
	 *
	 * @param int $id Session id.
	 * @return array|null
	 */
	public function find( $id ) {
		return $this->sessions->find( $id );
	}
}
