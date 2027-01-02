<?php
/**
 * 0.8.0: who gets the new Home, which courses it lists and which course it shows.
 *
 * Every value is computed once per request for the current user. All Tutor calls go through
 * TutorAdapter. The rules themselves are in Domain\DashboardRules (unit tested).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Home;

use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Access\ClassScope;
use Tangnest\ThinkingQuest\Integration\ClassroomInfo;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Domain\BadgeState;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\DashboardRules;
use Tangnest\ThinkingQuest\Domain\CommsState;
use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HomeService {

	/** User meta: the last course chosen on Home (course id only). */
	const LAST_COURSE_META = 'tq_home_course';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var HomeProvider[] */
	private $providers = array();

	/** @var array|null Request cache for the current user. */
	private $cache = null;

	/** @var bool Inside qualifies(): Tutor's own preference reads must not call us again. */
	private $busy = false;

	/** @var LiveService|null 0.10.0: the "Next class" card. */
	private $live = null;

	/** @var ClassScope|null 0.17.0: the "Your class" card (switch on only). */
	private $classes = null;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
	}

	/**
	 * 0.10.0.
	 *
	 * @param LiveService $live Live classes.
	 */
	public function set_live( LiveService $live ) {
		$this->live = $live;
	}

	/**
	 * 0.10.0: puts the "Next class" card first when the course has a planned live class in the
	 * next 14 days (live classes on). Otherwise the panel is unchanged.
	 *
	 * @param array $p       Panel.
	 * @param int   $course  Course.
	 * @param bool  $preview Staff preview or Student demo (read-only: no Join link).
	 * @return array
	 */
	private function with_live( $p, $course, $preview ) {
		if ( ! $this->live || ! LiveService::active() || ! isset( $p['state'] ) || in_array( $p['state'], array( 'error', 'empty' ), true ) ) {
			return $p;
		}
		try {
			$next = $this->live->next_for( array( (int) $course ) );
		} catch ( \Throwable $e ) {
			$next = null;
		}
		if ( $next ) {
			array_unshift(
				$p['cards'],
				array(
					'type'    => 'live',
					'session' => $next,
					'page'    => $this->live->learner_url( (int) $course ),
					'preview' => (bool) $preview,
				)
			);
		}
		return $p;
	}

	/**
	 * 0.17.0.
	 *
	 * @param ClassScope $classes Classroom scope.
	 */
	public function set_classes( ClassScope $classes ) {
		$this->classes = $classes;
	}

	/**
	 * 0.17.0: "Your class" (classroom name, teacher, weekly time, next class) while the course's
	 * switch "Teachers see only their own classrooms" is on. A learner without a classroom sees
	 * "Your teacher and class time will appear here soon." Switch off: the panel is unchanged.
	 * Only the learner's own classroom; never other learners.
	 *
	 * @param array $p      Panel.
	 * @param int   $course Course.
	 * @return array
	 */
	private function with_classroom( $p, $course ) {
		if ( ! $this->classes || ! isset( $p['state'] ) || in_array( $p['state'], array( 'error', 'empty' ), true ) || ! $this->classes->is_on( (int) $course ) ) {
			return $p;
		}
		$card = array(
			'type' => 'classroom',
			'info' => ClassroomInfo::for_learner( (int) get_current_user_id(), (int) $course ),
		);
		$at   = ( isset( $p['cards'][0]['type'] ) && 'live' === $p['cards'][0]['type'] ) ? 1 : 0;
		array_splice( $p['cards'], $at, 0, array( $card ) );
		return $p;
	}

	/**
	 * 0.11.0: unread messages for the hero line "You have N new messages" (only when N > 0).
	 *
	 * @param array $p Panel.
	 * @return array
	 */
	private function with_comms( $p ) {
		if ( ! CommsState::active() || ! isset( $p['state'] ) || in_array( $p['state'], array( 'error', 'empty' ), true ) ) {
			return $p;
		}
		$n   = CommsState::counts()['messages'];
		$url = $this->comms_url( '#tq-messages' );
		if ( $n > 0 && '' !== $url ) {
			$p['messages'] = array(
				'count' => $n,
				'url'   => $url,
			);
		}
		return $p;
	}

	/**
	 * 0.12.0: the learner's earned badges in the panel's chapter, for the small diamonds after the
	 * progress bar and the celebration of a new award. Staff preview and the Student demo show two
	 * sample diamonds and no celebration. Earned badges only; no criteria.
	 *
	 * @param array $p       Panel.
	 * @param bool  $preview Staff preview or Student demo.
	 * @return array
	 */
	private function with_badges( $p, $preview ) {
		if ( ! BadgeState::active() || ! isset( $p['state'], $p['kind'] ) || 'ok' !== $p['state'] || 'quest' !== $p['kind'] || empty( $p['chapter'] ) ) {
			return $p;
		}
		$chapter = $this->chapters->find( (int) $p['chapter'] );
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) ) {
			return $p;
		}
		$lesson = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
		$url    = '' !== $lesson ? $lesson . '#tq-badges' : '';
		if ( $preview ) {
			$earned = array(
				array( 'id' => 0, 'badge' => 'planner', 'awarded_at' => '', 'seen' => true ),
				array( 'id' => 0, 'badge' => 'detective', 'awarded_at' => '', 'seen' => true ),
			);
		} else {
			try {
				$earned = BadgeState::service()->earned_in( (int) $chapter['id'] );
			} catch ( \Throwable $e ) {
				$earned = array();
			}
		}
		if ( ! $earned ) {
			return $p;
		}
		$new = array();
		foreach ( $earned as $e ) {
			if ( ! $preview && ! $e['seen'] ) {
				$new[] = $e;
			}
		}
		$p['badges'] = array(
			'url'     => $url,
			'earned'  => $earned,
			'new'     => $new,
			'preview' => (bool) $preview,
		);
		return $p;
	}

	/**
	 * @param HomeProvider $provider Provider; the first that supports a course is used.
	 */
	public function add_provider( HomeProvider $provider ) {
		$this->providers[] = $provider;
	}

	/**
	 * Courses with a mapped, published chapter: course id => lowest chapter position.
	 *
	 * @return array<int, int>
	 */
	public function quest_courses() {
		$this->load();
		return $this->cache['quest'];
	}

	/**
	 * The Home list (Settings): Thinking Quest courses plus the ticked ones.
	 *
	 * @return int[]
	 */
	public function listed_courses() {
		$this->load();
		return $this->cache['listed'];
	}

	/**
	 * The learner's published, enrolled courses in selector order: id => array( id, title, url ).
	 *
	 * @return array<int, array>
	 */
	public function enrolled_courses() {
		$this->load();
		return $this->cache['enrolled'];
	}

	/**
	 * Kids default and the preference rule: everything but Kids mode itself.
	 *
	 * @return bool
	 */
	public function qualifies() {
		if ( $this->busy ) {
			return false;
		}
		$this->load();
		return $this->cache['qualifies'];
	}

	/**
	 * Does the current user get Home (qualifies() and Tutor's Kids mode)?
	 *
	 * @return bool
	 */
	public function shows_home() {
		if ( ! $this->qualifies() ) {
			return false;
		}
		if ( null === $this->cache['kids'] ) {
			$this->cache['kids'] = $this->adapter->is_kids_mode();
		}
		return DashboardRules::shows_home(
			array(
				'setting'         => true,
				'schema'          => true,
				'logged_in'       => true,
				'student_view'    => true,
				'listed_enrolled' => 1,
				'kids'            => $this->cache['kids'],
			)
		);
	}

	/**
	 * Has the learner a Thinking Quest course (Tool Vault menu item and card)?
	 *
	 * @return bool
	 */
	public function has_quest_course() {
		$this->load();
		return (bool) array_intersect( array_keys( $this->cache['enrolled'] ), array_keys( $this->cache['quest'] ) );
	}

	/**
	 * The course Home shows (DashboardRules::choose_course()).
	 *
	 * @param int $requested Course asked for (0 = none).
	 * @return int
	 */
	public function choose_course( $requested = 0 ) {
		$this->load();
		$last = (int) get_user_meta( $this->cache['user'], self::LAST_COURSE_META, true );
		return DashboardRules::choose_course( (int) $requested, $last, array_keys( $this->cache['enrolled'] ), $this->cache['quest'] );
	}

	/**
	 * Remembers the course chosen in the selector (course id only, one user meta value).
	 *
	 * @param int $course_id A course of enrolled_courses().
	 */
	public function remember_course( $course_id ) {
		$this->load();
		$course_id = (int) $course_id;
		if ( $course_id > 0 && isset( $this->cache['enrolled'][ $course_id ] ) && (int) get_user_meta( $this->cache['user'], self::LAST_COURSE_META, true ) !== $course_id ) {
			update_user_meta( $this->cache['user'], self::LAST_COURSE_META, $course_id );
		}
	}

	/**
	 * The panel of one course; an error state when its provider fails.
	 *
	 * @param int $course_id  A course of enrolled_courses().
	 * @param int $chapter_id Chapter asked for (0 = none).
	 * @return array
	 */
	public function panel( $course_id, $chapter_id = 0 ) {
		$this->load();
		$course = isset( $this->cache['enrolled'][ (int) $course_id ] ) ? $this->cache['enrolled'][ (int) $course_id ] : null;
		if ( ! $course ) {
			return self::error_panel( array( 'id' => 0, 'title' => '', 'url' => '' ) );
		}
		try {
			foreach ( $this->providers as $provider ) {
				if ( $provider->supports( (int) $course_id ) ) {
					return $this->with_classroom( $this->with_badges( $this->with_comms( $this->with_live( $provider->panel( $course, $this->cache['user'], (int) $chapter_id ), (int) $course_id, false ) ), false ), (int) $course_id );
				}
			}
		} catch ( \Throwable $e ) {
			error_log( '[Tangnest Thinking Quest] Home panel failed for course ' . (int) $course_id . ': ' . get_class( $e ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return self::error_panel( $course );
	}

	/**
	 * 0.8.4: the panel a brand-new learner would see for this chapter, for staff preview of the
	 * lesson page (setting on). Read-only: the provider is asked for user 0, so no learner's
	 * progress, items or places are read and nothing is written. No enrolment check (staff are
	 * not enrolled); the caller has already checked that the user may view the chapter.
	 *
	 * @param int $course_id  The chapter's Tutor course.
	 * @param int $chapter_id The chapter.
	 * @return array|null Panel, or null when the setting or the schema is not ready.
	 */
	public function preview_panel( $course_id, $chapter_id ) {
		if ( ! Settings::home_dashboard() || ! Migrator::places_ready() ) {
			return null;
		}
		$courses = $this->adapter->published_courses( array( (int) $course_id ) );
		$course  = isset( $courses[ (int) $course_id ] ) ? $courses[ (int) $course_id ] : null;
		if ( ! $course ) {
			return self::error_panel( array( 'id' => 0, 'title' => '', 'url' => '' ) );
		}
		try {
			foreach ( $this->providers as $provider ) {
				if ( $provider->supports( (int) $course_id ) ) {
					return $this->with_badges( $this->with_live( $provider->panel( $course, 0, (int) $chapter_id ), (int) $course_id, true ), true );
				}
			}
		} catch ( \Throwable $e ) {
			error_log( '[Tangnest Thinking Quest] Preview Home panel failed for course ' . (int) $course_id . ': ' . get_class( $e ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
		return self::error_panel( $course );
	}

	/**
	 * @param array $course Course.
	 * @return array
	 */
	public static function error_panel( $course ) {
		return array(
			'kind'     => 'course',
			'state'    => 'error',
			'course'   => $course,
			'chapters' => array(),
			'chapter'  => 0,
			'hero'     => array(),
			'cards'    => array(),
		);
	}

	/**
	 * Address of the Tool Vault of the learner's default Thinking Quest chapter ('' = none).
	 *
	 * @return string
	 */
	public function vault_url() {
		$base = $this->default_lesson_url();
		return '' !== $base ? $base . '#tq-vault' : '';
	}

	/**
	 * 0.10.0: address of the Live classes page of the learner's default chapter ('' = none or
	 * live classes off).
	 *
	 * @return string
	 */
	public function live_url() {
		if ( ! LiveService::active() ) {
			return '';
		}
		$base = $this->default_lesson_url();
		return '' !== $base ? $base . '#tq-live' : '';
	}

	/**
	 * 0.11.0: the learner's Messages or Discussions page on the default chapter ('' = off or none).
	 *
	 * @param string $hash '#tq-messages' or '#tq-discussions'.
	 * @return string
	 */
	public function comms_url( $hash ) {
		if ( ! CommsState::active() ) {
			return '';
		}
		$base = $this->default_lesson_url();
		return '' !== $base ? $base . $hash : '';
	}

	/**
	 * 0.12.0: the learner's My badges page on the default chapter ('' = off or none).
	 *
	 * @return string
	 */
	public function badges_url() {
		if ( ! BadgeState::active() ) {
			return '';
		}
		$base = $this->default_lesson_url();
		return '' !== $base ? $base . '#tq-badges' : '';
	}

	/**
	 * 0.13.0: the learner's Examination page on the default chapter ('' = off or none).
	 *
	 * @return string
	 */
	public function exam_url() {
		if ( ! ExamState::active() ) {
			return '';
		}
		$base = $this->default_lesson_url();
		return '' !== $base ? $base . '#tq-exam' : '';
	}

	/**
	 * Lesson address of the learner's default Thinking Quest chapter ('' = none).
	 *
	 * @return string
	 */
	private function default_lesson_url() {
		$this->load();
		$quest = array_intersect_key( $this->cache['quest'], $this->cache['enrolled'] );
		if ( ! $quest ) {
			return '';
		}
		$course = DashboardRules::choose_course( 0, (int) get_user_meta( $this->cache['user'], self::LAST_COURSE_META, true ), array_keys( $quest ), $quest );
		$best   = null;
		foreach ( $this->cache['chapters'] as $chapter ) {
			if ( (int) $chapter['tutor_course_id'] === $course && ChapterRepository::is_mapped( $chapter ) && ChapterRepository::is_published( $chapter ) && ( ! $best || (int) $chapter['position'] < (int) $best['position'] ) ) {
				$best = $chapter;
			}
		}
		return $best ? (string) $this->adapter->lesson_url( (int) $best['tutor_lesson_id'] ) : '';
	}

	/**
	 * Forget the request cache (tests, or after a settings change).
	 */
	public function reset() {
		$this->cache = null;
	}

	private function load() {
		$user_id = (int) get_current_user_id();
		if ( null !== $this->cache && $this->cache['user'] === $user_id ) {
			return;
		}
		$this->busy  = true;
		$this->cache = array(
			'user'      => $user_id,
			'chapters'  => array(),
			'quest'     => array(),
			'listed'    => array(),
			'enrolled'  => array(),
			'qualifies' => false,
			'kids'      => null,
		);
		try {
			$setting = Settings::home_dashboard();
			$schema  = Migrator::places_ready();
			if ( $setting && $schema ) {
				$this->cache['chapters'] = $this->chapters->all();
				foreach ( $this->cache['chapters'] as $chapter ) {
					if ( ChapterRepository::is_mapped( $chapter ) && ChapterRepository::is_published( $chapter ) ) {
						$course = (int) $chapter['tutor_course_id'];
						if ( ! isset( $this->cache['quest'][ $course ] ) || (int) $chapter['position'] < $this->cache['quest'][ $course ] ) {
							$this->cache['quest'][ $course ] = (int) $chapter['position'];
						}
					}
				}
				$this->cache['listed'] = DashboardRules::listed_courses( array_keys( $this->cache['quest'] ), Settings::home_courses() );
			}
			if ( $setting && $schema && $user_id > 0 ) {
				$this->cache['enrolled'] = $this->adapter->published_courses( $this->adapter->enrolled_course_ids( $user_id ) );
				$listed_enrolled         = count( array_intersect( array_keys( $this->cache['enrolled'] ), $this->cache['listed'] ) );
				$this->cache['qualifies'] = DashboardRules::qualifies(
					array(
						'setting'             => $setting,
						'schema'              => $schema,
						'logged_in'           => true,
						'student_view'        => $listed_enrolled > 0 && $this->adapter->is_student_view(),
						'admin_or_instructor' => $listed_enrolled > 0 && ( Capabilities::can_manage( $user_id ) || $this->adapter->is_admin_or_instructor( $user_id ) ),
						'listed_enrolled'     => $listed_enrolled,
					)
				);
			}
		} catch ( \Throwable $e ) {
			$this->cache['qualifies'] = false;
			error_log( '[Tangnest Thinking Quest] Home check failed: ' . get_class( $e ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		} finally {
			$this->busy = false;
		}
	}
}
