<?php
/**
 * 0.17.0: Tutor LMS's own learner pages for a teacher limited to their classrooms.
 *
 * Tutor does not know about classrooms. While a course the person teaches has the switch
 * "Teachers see only their own classrooms" on, and the person is not an administrator with
 * private access, this class:
 *
 * - leaves Tutor's learner-listing pages out of "Course tools" (and Tutor's wp-admin menu);
 * - sends their direct addresses (frontend dashboard: students, quiz attempts, assignments, Q&A,
 *   analytics, Tutor statistics; wp-admin: Students, Quiz Attempts, Q&A, Analytics, Assignments,
 *   Gradebook, Reports) back to the Class overview with a short message.
 *
 * Tutor's files are not edited, and this is NOT full privacy: Tutor's AJAX actions, REST routes,
 * course pages and e-mails keep working as Tutor decides (listed in HANDOFF.md).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TutorGuard {

	/** Query flag shown on the Class overview after a redirect. */
	const NOTICE = 'tq_notice';

	/** Tutor frontend dashboard pages that list learners or their work. */
	const FRONT = array( 'students', 'my-students', 'quiz-attempts', 'assignments', 'question-answer', 'discussions', 'analytics', 'gradebook', 'reports' );

	/** Tutor wp-admin pages that list learners or their work. */
	const ADMIN = array( 'tutor-students', 'tutor_quiz_attempts', 'question_answer', 'tutor_analytics', 'tutor-analytics', 'tutor-assignments', 'tutor_assignments', 'tutor_gradebook', 'tutor-gradebook', 'tutor_report', 'tutor-report' );

	/** @var TutorAdapter */
	private $adapter;

	/** @var AccessService */
	private $access;

	/** @var TeacherNav */
	private $nav;

	/** @var bool|null */
	private $limited = null;

	public function __construct( TutorAdapter $adapter, AccessService $access, TeacherNav $nav ) {
		$this->adapter = $adapter;
		$this->access  = $access;
		$this->nav     = $nav;
	}

	public function register() {
		add_action( 'template_redirect', array( $this, 'front_redirect' ), 8 );
		add_action( 'admin_init', array( $this, 'admin_redirect' ), 1 );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 999 );
	}

	/**
	 * Is the current user limited in at least one course they teach?
	 *
	 * @return bool
	 */
	public function limited() {
		if ( null !== $this->limited ) {
			return $this->limited;
		}
		$this->limited = false;
		$uid           = (int) get_current_user_id();
		$scope         = $this->access->class_scope();
		if ( $uid <= 0 || ! $scope || ( Capabilities::can_manage( $uid ) && Capabilities::has_private_access( $uid ) ) ) {
			return false;
		}
		foreach ( $scope->courses_on() as $course ) {
			if ( $this->adapter->is_course_instructor( $uid, $course ) ) {
				$this->limited = true;
				break;
			}
		}
		return $this->limited;
	}

	/**
	 * Is this Tutor menu key hidden for the current user?
	 *
	 * @param string $key Tutor dashboard key, or 'tutor-home' (our "Tutor statistics" entry).
	 * @return bool
	 */
	public function hides( $key ) {
		return ( 'tutor-home' === (string) $key || in_array( (string) $key, self::FRONT, true ) ) && $this->limited();
	}

	/**
	 * Action template_redirect (8): a hidden Tutor dashboard page goes to the Class overview.
	 */
	public function front_redirect() {
		if ( ! $this->adapter->is_dashboard_page() ) {
			return;
		}
		$slug = strtok( (string) $this->adapter->dashboard_slug(), '/' );
		$home = '' === (string) $slug && StaffLanding::tutor_home_requested();
		if ( ! $home && ! in_array( (string) $slug, self::FRONT, true ) ) {
			return;
		}
		if ( ! $this->limited() ) {
			return;
		}
		$this->go();
	}

	/**
	 * Action admin_init (1): a hidden Tutor wp-admin page goes to the Class overview.
	 */
	public function admin_redirect() {
		if ( wp_doing_ajax() ) {
			return; // Tutor's AJAX is not limited here (reported, not blocked).
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing.
		if ( '' === $page || ! in_array( $page, self::ADMIN, true ) || ! $this->limited() ) {
			return;
		}
		$this->go();
	}

	/**
	 * Action admin_menu (999): hides the same pages from Tutor's wp-admin menu.
	 */
	public function admin_menu() {
		if ( ! $this->limited() ) {
			return;
		}
		foreach ( self::ADMIN as $slug ) {
			remove_submenu_page( 'tutor', $slug );
		}
	}

	/**
	 * Redirect to the Class overview with the notice flag (the Tutor dashboard when there is no
	 * Class overview).
	 */
	private function go() {
		$target = (string) $this->nav->url();
		if ( '' === $target ) {
			$target = (string) $this->adapter->dashboard_url();
		}
		if ( '' === $target ) {
			$target = home_url( '/' );
		}
		$hash   = '';
		$pos    = strpos( $target, '#' );
		if ( false !== $pos ) {
			$hash   = substr( $target, $pos );
			$target = substr( $target, 0, $pos );
		}
		nocache_headers();
		if ( wp_safe_redirect( add_query_arg( self::NOTICE, 'tutor', $target ) . $hash, 302 ) ) {
			exit;
		}
	}

	/**
	 * The short message shown after a redirect ('' = none asked for).
	 *
	 * @return string
	 */
	public static function notice_text() {
		$flag = isset( $_GET[ self::NOTICE ] ) ? sanitize_key( wp_unslash( $_GET[ self::NOTICE ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return 'tutor' === $flag ? __( 'That Tutor page lists every learner, so it is closed while you see only your own classrooms. Your learners are here.', 'tangnest-thinking-quest' ) : '';
	}
}
