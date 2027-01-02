<?php
/**
 * 0.16.0: classrooms and placements (administrators only).
 *
 * Every write: administrator rights (tq_manage) and a nonce, one GET_LOCK per course, then ONE
 * transaction that reads the course's classrooms FOR UPDATE in id order, compares the version
 * the preview was made from, checks enrolment, teacher, state and seats again, and writes the
 * placement and its event. Any failure rolls everything back. The same operation id twice has
 * one effect. 25 is the maximum everywhere, also for the named exception (which needs a reason).
 *
 * Enrolments are checked again on every screen load and every write (Tutor can change them
 * without telling us): a placement whose learner is no longer enrolled is closed, its seat freed
 * and an "enrolment_ended" event written. The learner's work is never touched.
 *
 * Learners only: course instructors, site administrators and accounts with a parent role are
 * never counted or placed. Names are shown on the administrator's screen only; events hold ids.
 *
 * Nothing here changes what teachers or learners see in 0.16.0. 0.17.0: while the course's
 * switch "Teachers see only their own classrooms" is on, a move or a teacher change sends one
 * in-app notification per person concerned (never e-mailed).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Access\ClassScope;
use Tangnest\ThinkingQuest\Data\ClassroomRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassroomService {

	/** Nonce action of every classroom write. */
	const NONCE = 'tq_classrooms';

	/** Maximum length of an exception reason. */
	const REASON_MAX = 200;

	/** @var TutorAdapter */
	private $adapter;

	/** @var ClassroomRepository */
	private $repo;

	/** @var array<int, array<int,string>> Learners per course for this request. */
	private $learner_cache = array();

	/** @var array<string, bool> Teacher eligibility for this request ("teacher:course"). */
	private $teacher_cache = array();

	/** @var NotificationService|null 0.17.0 */
	private $notes;

	/** @var ClassScope|null 0.17.0 */
	private $classes;

	public function __construct( TutorAdapter $adapter, ClassroomRepository $repo, ?NotificationService $notes = null, ?ClassScope $classes = null ) {
		$this->adapter = $adapter;
		$this->repo    = $repo;
		$this->notes   = $notes;
		$this->classes = $classes;
	}

	/* ------------------------------------------------------------------
	 * 0.17.0: after a move or a teacher change (switch on only)
	 * ------------------------------------------------------------------ */

	/**
	 * Is the course's switch "Teachers see only their own classrooms" on?
	 *
	 * @param int $course_id Course.
	 * @return bool
	 */
	public function switch_on( $course_id ) {
		return $this->classes && $this->classes->is_on( (int) $course_id );
	}

	/**
	 * One in-app notification per person concerned by a move: the learner, the new teacher and
	 * the old teacher. The old teacher's unread notifications about the learner are marked read.
	 * Never e-mailed; nothing about other learners.
	 *
	 * @param int   $course_id Course.
	 * @param int   $learner   Learner.
	 * @param array $from      Old classroom row.
	 * @param array $to        New classroom row.
	 */
	private function after_move( $course_id, $learner, array $from, array $to ) {
		if ( ! $this->switch_on( $course_id ) ) {
			return;
		}
		$old = $this->valid_teacher( (int) $from['teacher_id'], $course_id );
		$new = $this->valid_teacher( (int) $to['teacher_id'], $course_id );
		if ( $old > 0 && $old !== $new ) {
			$this->repo->silence_notes( array( $old ), $course_id, $learner );
		}
		if ( ! $this->notes ) {
			return;
		}
		$ref = (int) $to['id'];
		/* translators: %s: classroom name. */
		$this->notes->notify( array( $learner ), NotificationRules::CLASSROOM, __( 'Your class changed', 'tangnest-thinking-quest' ), sprintf( __( 'You are now in %s. All your work stays with you.', 'tangnest-thinking-quest' ), $to['name'] ), '', NotificationRules::REF_CLASSROOM, $ref );
		if ( $new > 0 ) {
			// No learner name: the note stays readable after the teacher loses the learner.
			/* translators: %s: classroom name. */
			$this->notes->notify( array( $new ), NotificationRules::CLASSROOM, __( 'A learner joined your classroom', 'tangnest-thinking-quest' ), sprintf( __( 'A learner moved into %s. Open the Class overview to see them.', 'tangnest-thinking-quest' ), $to['name'] ), '', NotificationRules::REF_CLASSROOM, $ref );
		}
		if ( $old > 0 && $old !== $new ) {
			/* translators: %s: classroom name. */
			$this->notes->notify( array( $old ), NotificationRules::CLASSROOM, __( 'A learner left your classroom', 'tangnest-thinking-quest' ), sprintf( __( 'A learner moved out of %s.', 'tangnest-thinking-quest' ), $from['name'] ), '', NotificationRules::REF_CLASSROOM, (int) $from['id'] );
		}
	}

	/**
	 * One in-app notification per person concerned by a teacher change: the new teacher, the old
	 * teacher and each learner of the classroom. The old teacher's unread notifications about
	 * those learners are marked read.
	 *
	 * @param int   $course_id Course.
	 * @param array $room      Classroom row (before the change).
	 * @param int   $old       Old teacher.
	 * @param int   $new       New teacher (0 = none).
	 * @param int[] $learners  The classroom's learners.
	 */
	private function after_teacher_change( $course_id, array $room, $old, $new, array $learners ) {
		if ( ! $this->switch_on( $course_id ) ) {
			return;
		}
		$old = $this->valid_teacher( (int) $old, $course_id );
		$new = (int) $new;
		if ( $old > 0 ) {
			foreach ( $learners as $learner ) {
				$this->repo->silence_notes( array( $old ), $course_id, (int) $learner );
			}
		}
		if ( ! $this->notes ) {
			return;
		}
		$ref = (int) $room['id'];
		if ( $new > 0 ) {
			/* translators: %s: classroom name. */
			$this->notes->notify( array( $new ), NotificationRules::CLASSROOM, __( 'You lead a new classroom', 'tangnest-thinking-quest' ), sprintf( __( 'You are now the teacher of %s.', 'tangnest-thinking-quest' ), $room['name'] ), '', NotificationRules::REF_CLASSROOM, $ref );
		}
		if ( $old > 0 ) {
			/* translators: %s: classroom name. */
			$this->notes->notify( array( $old ), NotificationRules::CLASSROOM, __( 'Classroom change', 'tangnest-thinking-quest' ), sprintf( __( 'You are no longer the teacher of %s.', 'tangnest-thinking-quest' ), $room['name'] ), '', NotificationRules::REF_CLASSROOM, $ref );
		}
		$learners = array_values( array_filter( array_map( 'intval', $learners ) ) );
		if ( $learners ) {
			$body = $new > 0
				/* translators: %s: classroom name. */
				? sprintf( __( 'Your class %s has a new teacher.', 'tangnest-thinking-quest' ), $room['name'] )
				/* translators: %s: classroom name. */
				: sprintf( __( 'Your class %s will get a new teacher soon.', 'tangnest-thinking-quest' ), $room['name'] );
			$this->notes->notify( $learners, NotificationRules::CLASSROOM, __( 'Your teacher changed', 'tangnest-thinking-quest' ), $body, '', NotificationRules::REF_CLASSROOM, $ref );
		}
	}

	/**
	 * What turning the switch on would mean for the course (the check page): learners without a
	 * classroom (only administrators will see them), classrooms without a teacher, and approved
	 * instructors of the course who lead no classroom with learners (they will see nobody).
	 *
	 * @param int $course_id Course.
	 * @return array{on: bool, ready: bool, unassigned: int[], no_teacher: array[], idle: int[]}
	 */
	public function switch_check( $course_id ) {
		$course_id = (int) $course_id;
		$data      = $this->overview( $course_id );
		$leading   = array();
		foreach ( $data['rooms'] as $room ) {
			if ( PlacementRules::STATE_ARCHIVED !== $room['state'] && $room['staffed'] && $room['count'] > 0 ) {
				$leading[ (int) $room['teacher_id'] ] = true;
			}
		}
		return array(
			'on'         => $this->switch_on( $course_id ),
			'ready'      => (bool) ( $this->classes && $this->classes->ready() ),
			'unassigned' => $data['unassigned'],
			'no_teacher' => $data['needs_teacher'],
			'idle'       => array_values( array_diff( array_keys( $this->eligible_teachers( $course_id ) ), array_keys( $leading ) ) ),
		);
	}

	/**
	 * Turns the switch on or off (administrators, nonce). Changes no learner record, placement,
	 * classroom or message; sends no notification. The change is written to the history.
	 *
	 * @param int    $course_id Course.
	 * @param bool   $on        On.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function set_switch( $course_id, $on, $nonce ) {
		$course_id = (int) $course_id;
		if ( ! $this->classes || ! $this->classes->ready() ) {
			return self::fail( 'schema', __( 'This is available after the database update (schema 22).', 'tangnest-thinking-quest' ) );
		}
		if ( ! $this->can_manage() || ! wp_verify_nonce( (string) $nonce, self::NONCE ) ) {
			return self::fail( 'forbidden', __( 'You are not allowed to do this, or the page expired. Reload the page and try again.', 'tangnest-thinking-quest' ) );
		}
		$actor = (int) get_current_user_id();
		if ( ! $this->classes->set( $course_id, (bool) $on, $actor ) ) {
			return self::fail( 'write', self::write_text() );
		}
		$this->repo->event(
			array(
				'operation_id' => 'access-' . ( $on ? 'on' : 'off' ) . '-' . wp_generate_password( 20, false, false ),
				'type'         => $on ? 'access_on' : 'access_off',
				'actor_id'     => $actor,
				'course_id'    => $course_id,
				'classroom_id' => null,
				'learner_id'   => 0,
			)
		);
		return array(
			'ok'      => true,
			'code'    => 'ok',
			'repeat'  => false,
			'message' => $on
				? __( 'Teachers now see only the learners of their own classrooms in this course.', 'tangnest-thinking-quest' )
				: __( 'Teachers see every learner of this course again.', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Open reviews of learners without a classroom (administrators see them): learner => count.
	 *
	 * @param int $course_id Course.
	 * @return array<int, int>
	 */
	public function unassigned_reviews( $course_id ) {
		$data = $this->overview( (int) $course_id );
		return $this->repo->open_reviews_by_learner( (int) $course_id, $data['unassigned'] );
	}

	/**
	 * @param int $teacher   User.
	 * @param int $course_id Course.
	 * @return int The user when still an approved instructor of the course, else 0.
	 */
	private function valid_teacher( $teacher, $course_id ) {
		return $teacher > 0 && $this->teacher_ok( $teacher, $course_id ) ? $teacher : 0;
	}

	/**
	 * Schema 21 is in place.
	 *
	 * @return bool
	 */
	public static function ready() {
		return Migrator::classrooms_ready();
	}

	/**
	 * @return ClassroomRepository
	 */
	public function repo() {
		return $this->repo;
	}

	/* ------------------------------------------------------------------
	 * Reading
	 * ------------------------------------------------------------------ */

	/**
	 * The current user may manage classrooms.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return is_user_logged_in() && current_user_can( Capabilities::MANAGE );
	}

	/**
	 * Enrolled learners of a course (staff and parents left out): id => enrolment time.
	 *
	 * @param int  $course_id Course.
	 * @param bool $fresh     Read again (inside a write).
	 * @return array<int, string>
	 */
	public function learners( $course_id, $fresh = false ) {
		$course_id = (int) $course_id;
		if ( ! $fresh && isset( $this->learner_cache[ $course_id ] ) ) {
			return $this->learner_cache[ $course_id ];
		}
		$staff = array_flip( array_map( 'intval', (array) $this->adapter->instructor_ids( $course_id ) ) );
		$times = $this->adapter->enrolment_times( $course_id );
		$users = array();
		if ( $times ) {
			// One query for all accounts (WordPress also primes its user cache here).
			foreach ( (array) get_users( array( 'include' => array_keys( $times ), 'fields' => 'all', 'number' => count( $times ) ) ) as $user ) {
				$users[ (int) $user->ID ] = $user;
			}
		}
		$out = array();
		foreach ( $times as $id => $at ) {
			if ( isset( $staff[ (int) $id ] ) || ! isset( $users[ (int) $id ] ) || ! $this->is_learner_account( $users[ (int) $id ] ) ) {
				continue;
			}
			$out[ (int) $id ] = (string) $at;
		}
		$this->learner_cache[ $course_id ] = $out;
		return $out;
	}

	/**
	 * Not a site administrator and no parent role.
	 *
	 * @param \WP_User|object $user User.
	 * @return bool
	 */
	private function is_learner_account( $user ) {
		if ( $this->adapter->is_site_admin( (int) $user->ID ) ) {
			return false;
		}
		foreach ( (array) $user->roles as $role ) {
			if ( false !== strpos( strtolower( (string) $role ), 'parent' ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * A teacher who may lead a classroom of the course: an approved Tutor instructor of the course
	 * whose account exists.
	 *
	 * @param int $teacher_id Teacher.
	 * @param int $course_id  Course.
	 * @return bool
	 */
	public function teacher_ok( $teacher_id, $course_id ) {
		$teacher_id = (int) $teacher_id;
		$course_id  = (int) $course_id;
		if ( $teacher_id <= 0 || $course_id <= 0 ) {
			return false;
		}
		$key = $teacher_id . ':' . $course_id;
		if ( ! isset( $this->teacher_cache[ $key ] ) ) {
			$this->teacher_cache[ $key ] = false !== get_userdata( $teacher_id )
				&& $this->adapter->is_course_instructor( $teacher_id, $course_id )
				&& $this->adapter->is_approved_instructor( $teacher_id );
		}
		return $this->teacher_cache[ $key ];
	}

	/**
	 * Eligible teachers of a course: id => display name.
	 *
	 * @param int $course_id Course.
	 * @return array<int, string>
	 */
	public function eligible_teachers( $course_id ) {
		$ids = array();
		foreach ( (array) $this->adapter->instructor_ids( (int) $course_id ) as $id ) {
			if ( $this->teacher_ok( (int) $id, (int) $course_id ) ) {
				$ids[] = (int) $id;
			}
		}
		return $this->names( $ids );
	}

	/**
	 * Display names (screen only), in id order.
	 *
	 * @param int[] $ids Users.
	 * @return array<int, string>
	 */
	public function names( array $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( ! $ids ) {
			return array();
		}
		$out = array();
		foreach ( (array) get_users( array( 'include' => $ids, 'fields' => array( 'ID', 'display_name' ), 'orderby' => 'ID', 'number' => count( $ids ) ) ) as $u ) {
			$out[ (int) $u->ID ] = (string) $u->display_name;
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Classrooms with their counts and derived status, in rotation order.
	 *
	 * @param int  $course_id  Course.
	 * @param bool $archived   Include archived classrooms.
	 * @param bool $for_update Lock the rows (inside a write).
	 * @return array[]
	 */
	public function rooms( $course_id, $archived = true, $for_update = false ) {
		$rows       = $this->repo->for_course( (int) $course_id, true, $for_update );
		$placements = $this->repo->placements( (int) $course_id, $for_update );
		$counts     = array_count_values( $placements );
		$out        = array();
		foreach ( $rows as $row ) {
			$row['count']   = (int) ( $counts[ $row['id'] ] ?? 0 );
			$row['staffed'] = $this->teacher_ok( $row['teacher_id'], (int) $course_id );
			$row['status']  = PlacementRules::status( $row );
			$row['blocked'] = PlacementRules::blocked_reason( $row );
			if ( $archived || PlacementRules::STATE_ARCHIVED !== $row['state'] ) {
				$out[ $row['id'] ] = $row;
			}
		}
		uasort(
			$out,
			static function ( $a, $b ) {
				return array( $a['rotation_order'], $a['id'] ) <=> array( $b['rotation_order'], $b['id'] );
			}
		);
		return $out;
	}

	/**
	 * Preview token: every classroom id and version of the course (any change makes it stale).
	 *
	 * @param array[] $rooms Rooms.
	 * @return string
	 */
	public static function token( array $rooms ) {
		$parts = array();
		foreach ( $rooms as $room ) {
			$parts[ (int) $room['id'] ] = (int) $room['id'] . ':' . (int) $room['version'];
		}
		ksort( $parts );
		return sha1( implode( ';', $parts ) );
	}

	/**
	 * Everything the overview needs. Runs the enrolment check first.
	 *
	 * @param int $course_id Course.
	 * @return array
	 */
	public function overview( $course_id ) {
		$course_id = (int) $course_id;
		$this->check_enrolments( $course_id );
		$learners   = $this->learners( $course_id, true );
		$placements = array_intersect_key( $this->repo->placements( $course_id ), $learners );
		$rooms      = $this->rooms( $course_id );
		$active     = array_filter(
			$rooms,
			static function ( $r ) {
				return PlacementRules::STATE_ARCHIVED !== $r['state'];
			}
		);
		$unassigned = PlacementRules::order_learners( array_diff_key( $learners, $placements ) );
		return array(
			'course_id'     => $course_id,
			'rooms'         => $rooms,
			'enrolled'      => count( $learners ),
			'assigned'      => count( $placements ),
			'unassigned'    => $unassigned,
			'open_seats'    => PlacementRules::open_seats( $active ),
			'round'         => PlacementRules::round_info( $active ),
			'needs_teacher' => array_values(
				array_filter(
					$active,
					static function ( $r ) {
						return ! $r['staffed'];
					}
				)
			),
			'placements'    => $placements,
			'token'         => self::token( $rooms ),
		);
	}

	/**
	 * Open reviews (submitted, not yet reviewed) of one classroom's learners.
	 *
	 * @param array $room Room.
	 * @return int
	 */
	public function room_open_reviews( array $room ) {
		return $this->repo->open_reviews( (int) $room['course_id'], $this->repo->roster( (int) $room['id'] ) );
	}

	/**
	 * A teacher's workload: their classrooms (not archived, any course), learners and open reviews.
	 *
	 * @param int $teacher_id Teacher.
	 * @return array{classrooms:int, learners:int, open_reviews:int}
	 */
	public function workload( $teacher_id ) {
		$rooms    = $this->repo->for_teacher( (int) $teacher_id );
		$learners = 0;
		$open     = 0;
		foreach ( $rooms as $room ) {
			$roster    = $this->repo->roster( (int) $room['id'] );
			$learners += count( $roster );
			$open     += $this->repo->open_reviews( (int) $room['course_id'], $roster );
		}
		return array(
			'classrooms'   => count( $rooms ),
			'learners'     => $learners,
			'open_reviews' => $open,
		);
	}

	/**
	 * Other classrooms of the same teacher whose weekly time overlaps (both fully known).
	 *
	 * @param int   $teacher_id Teacher.
	 * @param array $time       Keys weekday, start_time, end_time.
	 * @param int   $except     Classroom to ignore.
	 * @return array[] Rooms.
	 */
	public function overlaps( $teacher_id, array $time, $except = 0 ) {
		$out = array();
		if ( (int) $teacher_id <= 0 ) {
			return $out;
		}
		foreach ( $this->repo->for_teacher( (int) $teacher_id ) as $room ) {
			if ( (int) $room['id'] !== (int) $except && PlacementRules::times_overlap( $room, $time ) ) {
				$out[] = $room;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Previews (no writes apart from the enrolment check)
	 * ------------------------------------------------------------------ */

	/**
	 * Rounds of five for the chosen unassigned learners.
	 *
	 * @param int   $course_id Course.
	 * @param int[] $selected  Learner ids (any order; only unassigned learners are kept).
	 * @return array{plan:array, token:string, learners:int[], ignored:int[]}
	 */
	public function preview_rounds( $course_id, array $selected ) {
		$view     = $this->overview( (int) $course_id );
		$selected = array_values( array_unique( array_map( 'intval', $selected ) ) );
		$ordered  = PlacementRules::order_learners( array_intersect_key( $this->learners( (int) $course_id ), array_flip( $view['unassigned'] ) ), $selected );
		$active   = array_filter(
			$view['rooms'],
			static function ( $r ) {
				return PlacementRules::STATE_ARCHIVED !== $r['state'];
			}
		);
		return array(
			'plan'     => PlacementRules::plan( $active, $ordered ),
			'token'    => $view['token'],
			'learners' => $ordered,
			'ignored'  => array_values( array_diff( $selected, $ordered ) ),
			'rooms'    => $view['rooms'],
		);
	}

	/**
	 * The first N unassigned learners in enrolment order.
	 *
	 * @param int $course_id Course.
	 * @param int $n         How many.
	 * @return int[]
	 */
	public function next_unassigned( $course_id, $n ) {
		$view = $this->overview( (int) $course_id );
		return array_slice( $view['unassigned'], 0, max( 0, (int) $n ) );
	}

	/* ------------------------------------------------------------------
	 * Writes
	 * ------------------------------------------------------------------ */

	/**
	 * Confirms a rounds preview: the same learners, the same classrooms, or nothing.
	 *
	 * @param int    $course_id Course.
	 * @param string $operation Operation id (from the preview).
	 * @param string $token     Preview token.
	 * @param array  $expected  learner id => classroom id from the preview.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function confirm_rounds( $course_id, $operation, $token, array $expected, $nonce ) {
		$course_id = (int) $course_id;
		$expected  = self::int_map( $expected );
		if ( ! $expected ) {
			return self::fail( 'empty', __( 'Nobody to place. Choose learners first.', 'tangnest-thinking-quest' ) );
		}
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $token, $expected ) {
				$rooms = $this->locked_rooms( $course_id, $token );
				$learners   = $this->learners( $course_id, true );
				$placements = $this->repo->placements( $course_id );
				foreach ( array_keys( $expected ) as $learner ) {
					$this->assert_placeable( $course_id, $learner, $learners, $placements, $rooms );
				}
				$active = array_filter(
					$rooms,
					static function ( $r ) {
						return PlacementRules::STATE_ARCHIVED !== $r['state'];
					}
				);
				$plan = PlacementRules::plan( $active, PlacementRules::order_learners( $learners, array_keys( $expected ) ) );
				if ( $plan['placements'] != $expected ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- same keys and values, any order.
					throw new ClassroomConflict( 'stale', self::stale_text() );
				}
				foreach ( $plan['placements'] as $learner => $room_id ) {
					$this->write_place( $course_id, $learner, $room_id, $actor, 'placed', null );
				}
				$this->repo->bump( array_unique( array_values( $plan['placements'] ) ) );
				return array(
					'placed' => count( $plan['placements'] ),
					/* translators: %d: number of learners. */
					'message' => sprintf( _n( '%d learner placed.', '%d learners placed.', count( $plan['placements'] ), 'tangnest-thinking-quest' ), count( $plan['placements'] ) ),
				);
			}
		);
	}

	/**
	 * Named exception: all the chosen learners go to one classroom, or none. Needs a reason.
	 *
	 * @param int    $course_id Course.
	 * @param int    $room_id   Classroom.
	 * @param int[]  $learners  Learners.
	 * @param string $reason    Reason (required).
	 * @param string $operation Operation id.
	 * @param string $token     Token of the screen the choice was made on.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function place_exception( $course_id, $room_id, array $learners, $reason, $operation, $token, $nonce ) {
		$course_id = (int) $course_id;
		$room_id   = (int) $room_id;
		$learners  = array_values( array_unique( array_filter( array_map( 'intval', $learners ) ) ) );
		$reason    = trim( (string) $reason );
		if ( ! $learners ) {
			return self::fail( 'empty', __( 'Choose at least one learner.', 'tangnest-thinking-quest' ) );
		}
		if ( '' === $reason ) {
			return self::fail( 'reason', __( 'Write the reason for this exception.', 'tangnest-thinking-quest' ) );
		}
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $room_id, $learners, $reason, $token ) {
				$rooms = $this->locked_rooms( $course_id, $token );
				if ( ! isset( $rooms[ $room_id ] ) ) {
					throw new ClassroomConflict( 'missing', __( 'That classroom was not found.', 'tangnest-thinking-quest' ) );
				}
				$room = $rooms[ $room_id ];
				$all  = $this->learners( $course_id, true );
				$now  = $this->repo->placements( $course_id );
				foreach ( $learners as $learner ) {
					$this->assert_placeable( $course_id, $learner, $all, $now, $rooms );
				}
				$why = PlacementRules::exception_refusal( $room, count( $learners ) );
				if ( PlacementRules::WHY_FULL === $why ) {
					throw new ClassroomConflict(
						'seats',
						sprintf(
							/* translators: 1: classroom name, 2: seats left, 3: learners selected. */
							__( '%1$s has %2$d seats left. You selected %3$d learners. Choose %2$d or select another classroom.', 'tangnest-thinking-quest' ),
							$room['name'],
							PlacementRules::seats_left( $room ),
							count( $learners )
						)
					);
				}
				if ( '' !== $why ) {
					throw new ClassroomConflict( 'closed', self::blocked_text( $room ) );
				}
				foreach ( $learners as $learner ) {
					$this->write_place( $course_id, $learner, $room_id, $actor, 'placed_exception', self::clip( $reason ) );
				}
				$this->repo->bump( array( $room_id ) );
				return array(
					'placed'  => count( $learners ),
					/* translators: 1: number of learners, 2: classroom name. */
					'message' => sprintf( _n( '%1$d learner placed in %2$s.', '%1$d learners placed in %2$s.', count( $learners ), 'tangnest-thinking-quest' ), count( $learners ), $room['name'] ),
				);
			}
		);
	}

	/**
	 * Moves a learner to another classroom of the same course (atomic; a full target keeps the
	 * original placement).
	 *
	 * @param int    $course_id Course.
	 * @param int    $learner   Learner.
	 * @param int    $to        Target classroom.
	 * @param string $operation Operation id.
	 * @param string $token     Token of the screen the move was previewed on.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function move( $course_id, $learner, $to, $operation, $token, $nonce ) {
		$course_id = (int) $course_id;
		$learner   = (int) $learner;
		$to        = (int) $to;
		$rows      = array();
		$result    = $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $learner, $to, $token, &$rows ) {
				$rooms = $this->locked_rooms( $course_id, $token );
				$rows  = $rooms;
				$from  = $this->repo->classroom_of( $course_id, $learner );
				if ( $from <= 0 || ! isset( $rooms[ $from ] ) ) {
					throw new ClassroomConflict( 'unassigned', __( 'This learner is not in a classroom. Use Assign learners.', 'tangnest-thinking-quest' ) );
				}
				if ( ! isset( $rooms[ $to ] ) || $to === $from ) {
					throw new ClassroomConflict( 'missing', __( 'Choose another classroom of this course.', 'tangnest-thinking-quest' ) );
				}
				if ( ! isset( $this->learners( $course_id, true )[ $learner ] ) ) {
					throw new ClassroomConflict( 'enrolment', __( 'This learner is no longer enrolled. Nothing was saved.', 'tangnest-thinking-quest' ) );
				}
				$target = $rooms[ $to ];
				if ( PlacementRules::WHY_FULL === PlacementRules::blocked_reason( $target ) ) {
					throw new ClassroomConflict(
						'full',
						/* translators: %s: classroom name. */
						sprintf( __( '%s is full (25 of 25). The learner stays in their classroom.', 'tangnest-thinking-quest' ), $target['name'] )
					);
				}
				if ( '' !== PlacementRules::blocked_reason( $target ) ) {
					throw new ClassroomConflict( 'closed', self::blocked_text( $target ) );
				}
				if ( ! $this->repo->move( $course_id, $learner, $from, $to, $actor ) ) {
					throw new ClassroomConflict( 'stale', self::stale_text() );
				}
				$this->write_event( 'moved', $actor, $course_id, $to, $learner, array( 'old_classroom_id' => $from, 'new_classroom_id' => $to ) );
				$this->repo->bump( array( $from, $to ) );
				$this->settle_empty( $rooms[ $from ], -1 );
				return array(
					'moved'   => 1,
					'from'    => $from,
					'to'      => $to,
					/* translators: 1: old classroom, 2: new classroom. */
					'message' => sprintf( __( 'Learner moved from %1$s to %2$s. All their work stays with them.', 'tangnest-thinking-quest' ), $rooms[ $from ]['name'], $target['name'] ),
				);
			}
		);
		if ( ! empty( $result['ok'] ) && empty( $result['repeat'] ) && ! empty( $result['moved'] ) && isset( $rows[ $result['from'] ], $rows[ $result['to'] ] ) ) {
			$this->after_move( $course_id, $learner, $rows[ $result['from'] ], $rows[ $result['to'] ] ); // 0.17.0
		}
		return $result;
	}

	/**
	 * Returns a learner to Unassigned (enrolment and work kept).
	 *
	 * @param int    $course_id Course.
	 * @param int    $learner   Learner.
	 * @param string $operation Operation id.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function remove( $course_id, $learner, $operation, $nonce ) {
		$course_id = (int) $course_id;
		$learner   = (int) $learner;
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $learner ) {
				$rooms = $this->locked_rooms( $course_id, null );
				$from  = $this->repo->classroom_of( $course_id, $learner );
				if ( $from <= 0 || ! isset( $rooms[ $from ] ) || ! $this->repo->unplace( $course_id, $learner, $from ) ) {
					throw new ClassroomConflict( 'unassigned', __( 'This learner is not in a classroom.', 'tangnest-thinking-quest' ) );
				}
				$this->write_event( 'removed', $actor, $course_id, $from, $learner, array( 'old_classroom_id' => $from ) );
				$this->repo->bump( array( $from ) );
				$this->settle_empty( $rooms[ $from ], -1 );
				return array(
					'removed' => 1,
					/* translators: %s: classroom name. */
					'message' => sprintf( __( 'Learner removed from %s. They are back in Unassigned; their work is kept.', 'tangnest-thinking-quest' ), $rooms[ $from ]['name'] ),
				);
			}
		);
	}

	/**
	 * Creates a classroom.
	 *
	 * @param int    $course_id Course.
	 * @param array  $fields    name, teacher_id, state (draft|ready), weekday, start_time, end_time, rotation_order.
	 * @param string $operation Operation id.
	 * @param string $nonce     Nonce.
	 * @return array Result (with 'id' and 'warnings').
	 */
	public function create( $course_id, array $fields, $operation, $nonce ) {
		$course_id = (int) $course_id;
		$clean     = $this->clean_fields( $course_id, $fields, 0 );
		if ( isset( $clean['error'] ) ) {
			return $clean['error'];
		}
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $clean ) {
				$this->locked_rooms( $course_id, null );
				if ( $this->repo->name_taken( $course_id, $clean['name'] ) ) {
					throw new ClassroomConflict( 'name', __( 'This name is already used in this course. Choose another name.', 'tangnest-thinking-quest' ) );
				}
				$now = \Tangnest\ThinkingQuest\Data\Tables::now();
				$id  = $this->repo->insert(
					array(
						'course_id'      => $course_id,
						'name'           => $clean['name'],
						'teacher_id'     => $clean['teacher_id'] ? $clean['teacher_id'] : null,
						'state'          => $clean['state'],
						'rotation_order' => $clean['rotation_order'] > 0 ? $clean['rotation_order'] : $this->repo->max_order( $course_id ) + 1,
						'weekday'        => $clean['weekday'] ? $clean['weekday'] : null,
						'start_time'     => '' !== $clean['start_time'] ? $clean['start_time'] : null,
						'end_time'       => '' !== $clean['end_time'] ? $clean['end_time'] : null,
						'version'        => 1,
						'created_by'     => $actor,
						'created_at'     => $now,
						'updated_at'     => $now,
					)
				);
				if ( $id <= 0 ) {
					throw new ClassroomConflict( 'write', self::write_text() );
				}
				$this->write_event( 'created', $actor, $course_id, $id, 0, array( 'new_teacher_id' => $clean['teacher_id'] ? $clean['teacher_id'] : null ) );
				return array(
					'id'       => $id,
					'warnings' => $this->overlap_warnings( $clean, $id ),
					/* translators: %s: classroom name. */
					'message'  => sprintf( __( '%s was created.', 'tangnest-thinking-quest' ), $clean['name'] ),
				);
			}
		);
	}

	/**
	 * Edits name, weekly time, order and Draft / Ready (the teacher changes with change_teacher()).
	 *
	 * @param int    $room_id   Classroom.
	 * @param array  $fields    name, state (draft|ready), weekday, start_time, end_time, rotation_order.
	 * @param int    $version   Version the form was made from.
	 * @param string $operation Operation id.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function edit( $room_id, array $fields, $version, $operation, $nonce ) {
		$room = $this->repo->find( (int) $room_id );
		if ( ! $room ) {
			return self::fail( 'missing', __( 'That classroom was not found.', 'tangnest-thinking-quest' ) );
		}
		$course_id            = (int) $room['course_id'];
		$fields['teacher_id'] = $room['teacher_id'];
		$clean                = $this->clean_fields( $course_id, $fields, (int) $room['id'] );
		if ( isset( $clean['error'] ) ) {
			return $clean['error'];
		}
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $room, $clean, $version ) {
				$rooms = $this->locked_rooms( $course_id, null );
				$now   = $rooms[ $room['id'] ] ?? null;
				if ( ! $now || (int) $now['version'] !== (int) $version ) {
					throw new ClassroomConflict( 'stale', self::stale_text() );
				}
				if ( PlacementRules::STATE_ARCHIVED === $now['state'] ) {
					throw new ClassroomConflict( 'archived', __( 'An archived classroom cannot be changed.', 'tangnest-thinking-quest' ) );
				}
				if ( $this->repo->name_taken( $course_id, $clean['name'], (int) $room['id'] ) ) {
					throw new ClassroomConflict( 'name', __( 'This name is already used in this course. Choose another name.', 'tangnest-thinking-quest' ) );
				}
				$state = $clean['state'];
				if ( PlacementRules::STATE_PAUSED === $now['state'] ) {
					$state = PlacementRules::STATE_PAUSED; // Pause and Resume have their own buttons.
				} elseif ( PlacementRules::STATE_DRAFT === $state && $now['count'] > 0 ) {
					throw new ClassroomConflict( 'draft', __( 'A classroom with learners cannot go back to Draft. Use Pause new placements instead.', 'tangnest-thinking-quest' ) );
				}
				$ok = $this->repo->update(
					(int) $room['id'],
					array(
						'name'           => $clean['name'],
						'state'          => $state,
						'rotation_order' => $clean['rotation_order'] > 0 ? $clean['rotation_order'] : $now['rotation_order'],
						'weekday'        => $clean['weekday'] ? $clean['weekday'] : null,
						'start_time'     => '' !== $clean['start_time'] ? $clean['start_time'] : null,
						'end_time'       => '' !== $clean['end_time'] ? $clean['end_time'] : null,
					)
				);
				if ( ! $ok ) {
					throw new ClassroomConflict( 'write', self::write_text() );
				}
				$this->write_event( 'updated', $actor, $course_id, (int) $room['id'], 0, array() );
				return array(
					'warnings' => $this->overlap_warnings( array_merge( $clean, array( 'teacher_id' => $now['teacher_id'] ) ), (int) $room['id'] ),
					/* translators: %s: classroom name. */
					'message'  => sprintf( __( '%s was saved.', 'tangnest-thinking-quest' ), $clean['name'] ),
				);
			}
		);
	}

	/**
	 * Changes (or removes, with 0) the classroom's teacher.
	 *
	 * @param int    $room_id    Classroom.
	 * @param int    $teacher_id New teacher (0 = none).
	 * @param int    $version    Version the form was made from.
	 * @param string $operation  Operation id.
	 * @param string $nonce      Nonce.
	 * @return array Result.
	 */
	public function change_teacher( $room_id, $teacher_id, $version, $operation, $nonce ) {
		$room = $this->repo->find( (int) $room_id );
		if ( ! $room ) {
			return self::fail( 'missing', __( 'That classroom was not found.', 'tangnest-thinking-quest' ) );
		}
		$course_id  = (int) $room['course_id'];
		$teacher_id = (int) $teacher_id;
		if ( $teacher_id > 0 && ! $this->teacher_ok( $teacher_id, $course_id ) ) {
			return self::fail( 'teacher', __( 'This person cannot lead a classroom of this course. They must be an approved Tutor instructor of the course.', 'tangnest-thinking-quest' ) );
		}
		$result = $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $room, $teacher_id, $version ) {
				$rooms = $this->locked_rooms( $course_id, null );
				$now   = $rooms[ $room['id'] ] ?? null;
				if ( ! $now || (int) $now['version'] !== (int) $version ) {
					throw new ClassroomConflict( 'stale', self::stale_text() );
				}
				if ( PlacementRules::STATE_ARCHIVED === $now['state'] ) {
					throw new ClassroomConflict( 'archived', __( 'An archived classroom cannot be changed.', 'tangnest-thinking-quest' ) );
				}
				if ( (int) $now['teacher_id'] === $teacher_id ) {
					throw new ClassroomConflict( 'same', __( 'This teacher already leads the classroom.', 'tangnest-thinking-quest' ) );
				}
				$data = array( 'teacher_id' => $teacher_id > 0 ? $teacher_id : null );
				if ( $teacher_id <= 0 && PlacementRules::STATE_READY === $now['state'] && 0 === $now['count'] ) {
					$data['state'] = PlacementRules::STATE_DRAFT; // Empty and unstaffed: back to Draft.
				}
				if ( ! $this->repo->update( (int) $room['id'], $data ) ) {
					throw new ClassroomConflict( 'write', self::write_text() );
				}
				$this->write_event(
					'teacher_changed',
					$actor,
					$course_id,
					(int) $room['id'],
					0,
					array(
						'old_teacher_id' => $now['teacher_id'] ? $now['teacher_id'] : null,
						'new_teacher_id' => $teacher_id > 0 ? $teacher_id : null,
					)
				);
				return array(
					'old_teacher' => (int) $now['teacher_id'],
					'new_teacher' => $teacher_id,
					'learners'    => $this->repo->roster( (int) $room['id'] ),
					/* translators: %s: classroom name. */
					'message'     => sprintf( __( 'The teacher of %s was changed.', 'tangnest-thinking-quest' ), $now['name'] ),
				);
			}
		);
		if ( ! empty( $result['ok'] ) && empty( $result['repeat'] ) && isset( $result['new_teacher'] ) ) {
			$this->after_teacher_change( $course_id, $room, (int) $result['old_teacher'], (int) $result['new_teacher'], (array) $result['learners'] ); // 0.17.0
		}
		return $result;
	}

	/**
	 * Pause new placements (true) or Resume (false).
	 *
	 * @param int    $room_id   Classroom.
	 * @param bool   $pause     Pause.
	 * @param string $operation Operation id.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function set_paused( $room_id, $pause, $operation, $nonce ) {
		$room = $this->repo->find( (int) $room_id );
		if ( ! $room ) {
			return self::fail( 'missing', __( 'That classroom was not found.', 'tangnest-thinking-quest' ) );
		}
		$course_id = (int) $room['course_id'];
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $room, $pause ) {
				$rooms = $this->locked_rooms( $course_id, null );
				$now   = $rooms[ $room['id'] ];
				if ( $pause && PlacementRules::STATE_READY !== $now['state'] ) {
					throw new ClassroomConflict( 'state', __( 'Only a classroom that is ready for learners can be paused.', 'tangnest-thinking-quest' ) );
				}
				if ( ! $pause && PlacementRules::STATE_PAUSED !== $now['state'] ) {
					throw new ClassroomConflict( 'state', __( 'This classroom is not paused.', 'tangnest-thinking-quest' ) );
				}
				if ( ! $this->repo->update( (int) $room['id'], array( 'state' => $pause ? PlacementRules::STATE_PAUSED : PlacementRules::STATE_READY ) ) ) {
					throw new ClassroomConflict( 'write', self::write_text() );
				}
				$this->write_event( $pause ? 'paused' : 'resumed', $actor, $course_id, (int) $room['id'], 0, array() );
				return array(
					'message' => $pause
						/* translators: %s: classroom name. */
						? sprintf( __( 'New placements in %s are paused. Lessons, reviews and messages go on.', 'tangnest-thinking-quest' ), $now['name'] )
						/* translators: %s: classroom name. */
						: sprintf( __( '%s takes new learners again.', 'tangnest-thinking-quest' ), $now['name'] ),
				);
			}
		);
	}

	/**
	 * Archives an empty classroom (history kept).
	 *
	 * @param int    $room_id   Classroom.
	 * @param string $operation Operation id.
	 * @param string $nonce     Nonce.
	 * @return array Result.
	 */
	public function archive( $room_id, $operation, $nonce ) {
		$room = $this->repo->find( (int) $room_id );
		if ( ! $room ) {
			return self::fail( 'missing', __( 'That classroom was not found.', 'tangnest-thinking-quest' ) );
		}
		$course_id = (int) $room['course_id'];
		return $this->run(
			$course_id,
			$operation,
			$nonce,
			function ( $actor ) use ( $course_id, $room ) {
				$rooms = $this->locked_rooms( $course_id, null );
				$now   = $rooms[ $room['id'] ];
				if ( PlacementRules::STATE_ARCHIVED === $now['state'] ) {
					throw new ClassroomConflict( 'archived', __( 'This classroom is already archived.', 'tangnest-thinking-quest' ) );
				}
				if ( $now['count'] > 0 ) {
					throw new ClassroomConflict(
						'occupied',
						/* translators: 1: classroom name, 2: number of learners. */
						sprintf( __( '%1$s still has %2$d learners. Move or remove them first, then archive it.', 'tangnest-thinking-quest' ), $now['name'], $now['count'] )
					);
				}
				if ( ! $this->repo->update( (int) $room['id'], array( 'state' => PlacementRules::STATE_ARCHIVED ) ) ) {
					throw new ClassroomConflict( 'write', self::write_text() );
				}
				$this->write_event( 'archived', $actor, $course_id, (int) $room['id'], 0, array() );
				return array(
					/* translators: %s: classroom name. */
					'message' => sprintf( __( '%s was archived. Its history is kept.', 'tangnest-thinking-quest' ), $now['name'] ),
				);
			}
		);
	}

	/**
	 * Closes the placements of learners who are no longer enrolled (seat freed, work kept,
	 * event written). Takes the course lock itself; inside a write use close_ended().
	 *
	 * @param int $course_id Course.
	 * @return int Placements closed.
	 */
	public function check_enrolments( $course_id ) {
		$course_id = (int) $course_id;
		if ( ! self::ready() || $course_id <= 0 ) {
			return 0;
		}
		if ( ! $this->repo->lock( $course_id, 5 ) ) {
			return 0; // Another write runs its own check.
		}
		$closed = 0;
		try {
			$this->repo->begin();
			$this->repo->for_course( $course_id, true, true );
			$closed = $this->close_ended( $course_id );
			$this->repo->commit();
		} catch ( \Throwable $e ) {
			$this->repo->rollback();
			$closed = 0;
		} finally {
			$this->repo->unlock( $course_id );
		}
		return $closed;
	}

	/* ------------------------------------------------------------------
	 * Internals
	 * ------------------------------------------------------------------ */

	/**
	 * Lock, idempotency, transaction, rollback on any failure.
	 *
	 * @param int      $course_id Course.
	 * @param string   $operation Operation id.
	 * @param string   $nonce     Nonce.
	 * @param callable $fn        function( int $actor ): array (throws ClassroomConflict).
	 * @return array Result.
	 */
	private function run( $course_id, $operation, $nonce, callable $fn ) {
		if ( ! self::ready() ) {
			return self::fail( 'schema', __( 'Classrooms are available after the database update (schema 21).', 'tangnest-thinking-quest' ) );
		}
		if ( ! $this->can_manage() || ! wp_verify_nonce( (string) $nonce, self::NONCE ) ) {
			return self::fail( 'forbidden', __( 'You are not allowed to do this, or the page expired. Reload the page and try again.', 'tangnest-thinking-quest' ) );
		}
		$operation = self::clean_operation( $operation );
		if ( '' === $operation ) {
			return self::fail( 'operation', __( 'The page expired. Reload the page and try again.', 'tangnest-thinking-quest' ) );
		}
		if ( ! $this->repo->lock( (int) $course_id ) ) {
			return self::fail( 'busy', __( 'Another change is being saved. Please try again.', 'tangnest-thinking-quest' ) );
		}
		try {
			if ( $this->repo->operation_done( $operation ) ) {
				return array(
					'ok'      => true,
					'code'    => 'repeat',
					'repeat'  => true,
					'message' => __( 'This change was already saved. Nothing was done twice.', 'tangnest-thinking-quest' ),
				);
			}
			$this->operation = $operation;
			$this->repo->begin();
			$result = $fn( (int) get_current_user_id() );
			if ( ! $this->repo->commit() ) {
				throw new ClassroomConflict( 'write', self::write_text() );
			}
			return array_merge(
				array(
					'ok'     => true,
					'code'   => 'ok',
					'repeat' => false,
				),
				$result
			);
		} catch ( ClassroomConflict $e ) {
			$this->repo->rollback();
			return self::fail( $e->reason, $e->getMessage() );
		} catch ( \Throwable $e ) {
			$this->repo->rollback();
			return self::fail( 'write', self::write_text() );
		} finally {
			$this->operation = '';
			$this->repo->unlock( (int) $course_id );
		}
	}

	/** @var string Operation of the running write. */
	private $operation = '';

	/**
	 * Inside a write: closes ended enrolments, then reads the classrooms FOR UPDATE (id order)
	 * and compares the token ( null = no token check).
	 *
	 * @param int         $course_id Course.
	 * @param string|null $token     Preview token.
	 * @return array[] Rooms by id.
	 */
	private function locked_rooms( $course_id, $token ) {
		$this->repo->for_course( (int) $course_id, true, true ); // Row locks in id order first.
		$this->close_ended( (int) $course_id );
		$rooms = $this->rooms( (int) $course_id, true, true );
		if ( null !== $token && ! hash_equals( self::token( $rooms ), (string) $token ) ) {
			throw new ClassroomConflict( 'stale', self::stale_text() );
		}
		return $rooms;
	}

	/**
	 * Closes placements whose learner is no longer an enrolled learner (inside a transaction).
	 *
	 * @param int $course_id Course.
	 * @return int Closed.
	 */
	private function close_ended( $course_id ) {
		$learners = $this->learners( (int) $course_id, true );
		$closed   = 0;
		$bump     = array();
		foreach ( $this->repo->placement_rows( (int) $course_id ) as $row ) {
			$learner = (int) $row['learner_id'];
			if ( isset( $learners[ $learner ] ) ) {
				continue;
			}
			if ( ! $this->repo->unplace( (int) $course_id, $learner, (int) $row['classroom_id'] ) ) {
				throw new ClassroomConflict( 'write', self::write_text() );
			}
			$this->repo->event(
				array(
					'operation_id'     => 'enrolment-ended-' . (int) $row['id'] . '-' . md5( (string) $row['assigned_at'] ),
					'type'             => 'enrolment_ended',
					'actor_id'         => 0,
					'course_id'        => (int) $course_id,
					'classroom_id'     => (int) $row['classroom_id'],
					'learner_id'       => $learner,
					'old_classroom_id' => (int) $row['classroom_id'],
				)
			);
			$bump[] = (int) $row['classroom_id'];
			++$closed;
		}
		if ( $bump ) {
			$this->repo->bump( $bump );
			foreach ( array_unique( $bump ) as $room_id ) {
				$room = $this->repo->find( $room_id );
				if ( $room ) {
					$room['count']   = count( $this->repo->roster( $room_id ) );
					$room['staffed'] = $this->teacher_ok( $room['teacher_id'], (int) $course_id );
					$this->settle_empty( $room, 0 );
				}
			}
		}
		return $closed;
	}

	/**
	 * An emptied classroom without a teacher goes back to Draft (handoff: "Remove from classroom").
	 *
	 * @param array $room  Room (count before the change).
	 * @param int   $delta Change of count.
	 */
	private function settle_empty( array $room, $delta ) {
		if ( (int) $room['count'] + (int) $delta > 0 || ! empty( $room['staffed'] ) || PlacementRules::STATE_READY !== $room['state'] ) {
			return;
		}
		$this->repo->update( (int) $room['id'], array( 'state' => PlacementRules::STATE_DRAFT ) );
	}

	/**
	 * The learner may be placed now: an enrolled learner of the course, not placed yet.
	 *
	 * @param int     $course_id  Course.
	 * @param int     $learner    Learner.
	 * @param array   $learners   Enrolled learners (fresh).
	 * @param array   $placements Current placements.
	 * @param array[] $rooms      Rooms by id.
	 */
	private function assert_placeable( $course_id, $learner, array $learners, array $placements, array $rooms ) {
		if ( ! isset( $learners[ (int) $learner ] ) ) {
			throw new ClassroomConflict( 'enrolment', __( 'A selected learner is not enrolled in this course (or no longer). Nothing was saved. Refresh and try again.', 'tangnest-thinking-quest' ) );
		}
		if ( isset( $placements[ (int) $learner ] ) ) {
			$in = $rooms[ $placements[ (int) $learner ] ]['name'] ?? '';
			throw new ClassroomConflict(
				'placed',
				/* translators: %s: classroom name. */
				sprintf( __( 'This learner is already in %s. Use Move learner to change classrooms.', 'tangnest-thinking-quest' ), $in )
			);
		}
	}

	/**
	 * Writes one placement and its event (both or an exception).
	 *
	 * @param int         $course_id Course.
	 * @param int         $learner   Learner.
	 * @param int         $room_id   Classroom.
	 * @param int         $actor     Administrator.
	 * @param string      $type      Event type.
	 * @param string|null $reason    Reason.
	 */
	private function write_place( $course_id, $learner, $room_id, $actor, $type, $reason ) {
		if ( ! $this->repo->place( $course_id, $learner, $room_id, $actor ) ) {
			throw new ClassroomConflict( 'stale', self::stale_text() );
		}
		$this->write_event( $type, $actor, $course_id, $room_id, $learner, array( 'new_classroom_id' => $room_id, 'reason' => $reason ) );
	}

	/**
	 * @param string $type      Event type.
	 * @param int    $actor     Administrator.
	 * @param int    $course_id Course.
	 * @param int    $room_id   Classroom.
	 * @param int    $learner   Learner (0 = none).
	 * @param array  $extra     Other columns.
	 */
	private function write_event( $type, $actor, $course_id, $room_id, $learner, array $extra ) {
		$ok = $this->repo->event(
			array_merge(
				array(
					'operation_id' => $this->operation,
					'type'         => $type,
					'actor_id'     => (int) $actor,
					'course_id'    => (int) $course_id,
					'classroom_id' => (int) $room_id > 0 ? (int) $room_id : null,
					'learner_id'   => (int) $learner,
				),
				$extra
			)
		);
		if ( ! $ok ) {
			throw new ClassroomConflict( 'write', self::write_text() );
		}
	}

	/**
	 * Checks and cleans the form fields. Returns the clean fields or array( 'error' => result ).
	 *
	 * @param int   $course_id Course.
	 * @param array $f         Raw fields.
	 * @param int   $room_id   Classroom being edited (0 = new).
	 * @return array
	 */
	private function clean_fields( $course_id, array $f, $room_id ) {
		$name    = trim( (string) ( $f['name'] ?? '' ) );
		$teacher = (int) ( $f['teacher_id'] ?? 0 );
		$state   = (string) ( $f['state'] ?? PlacementRules::STATE_DRAFT );
		$weekday = trim( (string) ( $f['weekday'] ?? '' ) );
		$start   = trim( (string) ( $f['start_time'] ?? '' ) );
		$end     = trim( (string) ( $f['end_time'] ?? '' ) );
		$order   = (int) ( $f['rotation_order'] ?? 0 );
		if ( (int) $course_id <= 0 ) {
			return array( 'error' => self::fail( 'course', __( 'Choose a course first.', 'tangnest-thinking-quest' ) ) );
		}
		if ( ! PlacementRules::valid_name( $name ) ) {
			return array( 'error' => self::fail( 'name', __( 'Give the classroom a name of 1 to 60 characters.', 'tangnest-thinking-quest' ) ) );
		}
		if ( ! in_array( $state, array( PlacementRules::STATE_DRAFT, PlacementRules::STATE_READY ), true ) ) {
			$state = PlacementRules::STATE_DRAFT;
		}
		if ( $teacher > 0 && 0 === (int) $room_id && ! $this->teacher_ok( $teacher, (int) $course_id ) ) {
			return array( 'error' => self::fail( 'teacher', __( 'This person cannot lead a classroom of this course. They must be an approved Tutor instructor of the course.', 'tangnest-thinking-quest' ) ) );
		}
		if ( PlacementRules::STATE_READY === $state && ! $this->teacher_ok( $teacher, (int) $course_id ) ) {
			return array( 'error' => self::fail( 'ready', __( 'A classroom needs an approved teacher before it is ready for learners. Save it as Draft, or choose a teacher.', 'tangnest-thinking-quest' ) ) );
		}
		$problem = PlacementRules::time_problem( $weekday, $start, $end );
		if ( '' !== $problem ) {
			return array( 'error' => self::fail( 'time', __( 'Check the weekly time: a day, and a start before the end (for example 16:00 to 17:00). Leave them empty if the time is not known yet.', 'tangnest-thinking-quest' ) ) );
		}
		return array(
			'name'           => $name,
			'teacher_id'     => $teacher > 0 ? $teacher : 0,
			'state'          => $state,
			'weekday'        => '' === $weekday ? 0 : (int) $weekday,
			'start_time'     => $start,
			'end_time'       => $end,
			'rotation_order' => max( 0, $order ),
		);
	}

	/**
	 * Warnings (never a refusal) about the teacher's overlapping weekly times.
	 *
	 * @param array $clean   Clean fields.
	 * @param int   $room_id This classroom.
	 * @return string[]
	 */
	private function overlap_warnings( array $clean, $room_id ) {
		$out = array();
		foreach ( $this->overlaps( (int) $clean['teacher_id'], $clean, (int) $room_id ) as $other ) {
			/* translators: %s: other classroom name. */
			$out[] = sprintf( __( 'This teacher already has %s at an overlapping time.', 'tangnest-thinking-quest' ), $other['name'] );
		}
		return $out;
	}

	/**
	 * @param array $room Room.
	 * @return string
	 */
	private static function blocked_text( array $room ) {
		switch ( PlacementRules::blocked_reason( $room ) ) {
			case PlacementRules::WHY_PAUSED:
				/* translators: %s: classroom name. */
				return sprintf( __( '%s is paused. Resume it first.', 'tangnest-thinking-quest' ), $room['name'] );
			case PlacementRules::WHY_TEACHER:
				/* translators: %s: classroom name. */
				return sprintf( __( '%s needs a teacher first.', 'tangnest-thinking-quest' ), $room['name'] );
			case PlacementRules::WHY_ARCHIVED:
				/* translators: %s: classroom name. */
				return sprintf( __( '%s is archived.', 'tangnest-thinking-quest' ), $room['name'] );
			case PlacementRules::WHY_FULL:
				/* translators: %s: classroom name. */
				return sprintf( __( '%s is full (25 of 25).', 'tangnest-thinking-quest' ), $room['name'] );
			default:
				/* translators: %s: classroom name. */
				return sprintf( __( '%s is a draft. Make it ready for learners first.', 'tangnest-thinking-quest' ), $room['name'] );
		}
	}

	/** @return string */
	private static function stale_text() {
		return __( 'Another administrator changed these classrooms, or a seat was taken. Nothing was saved. Look at the new preview and confirm again.', 'tangnest-thinking-quest' );
	}

	/** @return string */
	private static function write_text() {
		return __( 'The change could not be saved. Nothing was changed. Please try again.', 'tangnest-thinking-quest' );
	}

	/**
	 * @param string $code    Code.
	 * @param string $message Message.
	 * @return array
	 */
	private static function fail( $code, $message ) {
		return array(
			'ok'      => false,
			'code'    => (string) $code,
			'repeat'  => false,
			'message' => (string) $message,
		);
	}

	/**
	 * @param string $reason Reason.
	 * @return string
	 */
	private static function clip( $reason ) {
		$reason = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $reason ) ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $reason, 0, self::REASON_MAX ) : substr( $reason, 0, self::REASON_MAX );
	}

	/**
	 * Operation ids: letters, digits and dashes, 8 to 64 characters.
	 *
	 * @param mixed $operation Raw.
	 * @return string '' when not valid.
	 */
	public static function clean_operation( $operation ) {
		$operation = (string) $operation;
		return preg_match( '/^[A-Za-z0-9-]{8,64}$/', $operation ) ? $operation : '';
	}

	/**
	 * @param array $map Raw learner => classroom map.
	 * @return array<int, int>
	 */
	private static function int_map( array $map ) {
		$out = array();
		foreach ( $map as $k => $v ) {
			if ( (int) $k > 0 && (int) $v > 0 ) {
				$out[ (int) $k ] = (int) $v;
			}
		}
		return $out;
	}
}
