<?php
/**
 * 0.9.1: staff land on the Class overview.
 *
 * - login_redirect (100): after wp-login.php, a staff member (an instructor of a mapped
 *   course, or an administrator with private access) in Tutor's instructor view who asked for
 *   no page, or for Tutor's dashboard home, goes to the Class overview of the first chapter
 *   they may review. wp-admin and any other requested page are kept, as are failed, AJAX, REST,
 *   interim and reauth logins (Domain\ShellRules::login_target()).
 * - template_redirect (9): Tutor's dashboard home (GET / HEAD) sends the same staff member to
 *   the Class overview, once per 15 seconds per user (a transient guards against loops).
 *
 * - ?tq_tutor_home=1 on the dashboard home: no redirect, Tutor's instructor Home is shown once
 *   inside the staff shell ("Tutor statistics" at the end of Course tools links to it).
 * - wp_logout clears the user's loop guard.
 *
 * Nothing happens while the "New Home dashboard" setting is off, without schema 14, in Tutor's
 * learner view, or when no chapter can be found (Tutor's default stays).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Domain\ShellRules;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class StaffLanding {

	/** Loop guard: transient name prefix and lifetime. */
	const GUARD     = 'tq_land_';
	const GUARD_TTL = 15;

	/** Query argument: show Tutor's instructor Home once instead of redirecting. */
	const ESCAPE = 'tq_tutor_home';

	/** @var TutorAdapter */
	private $adapter;

	/** @var TeacherNav */
	private $nav;

	/** @var bool|null staff() for the current request. */
	private $staff = null;

	public function __construct( TutorAdapter $adapter, TeacherNav $nav ) {
		$this->adapter = $adapter;
		$this->nav     = $nav;
	}

	public function register() {
		$this->adapter->on_login_redirect( array( $this, 'login_redirect' ) );
		add_action( 'template_redirect', array( $this, 'dashboard_redirect' ), 9 );
		add_action( 'wp_logout', array( $this, 'clear_guard' ), 10, 1 );
	}

	/**
	 * Was Tutor's instructor Home asked for (?tq_tutor_home=1)?
	 *
	 * @return bool
	 */
	public static function tutor_home_requested() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display flag.
		return isset( $_GET[ self::ESCAPE ] ) && is_string( $_GET[ self::ESCAPE ] ) && '1' === sanitize_key( wp_unslash( $_GET[ self::ESCAPE ] ) );
	}

	/**
	 * Action wp_logout: forget the loop guard of the user who logged out.
	 *
	 * @param int $user_id User id (WordPress 5.5 and later; else the current user).
	 */
	public function clear_guard( $user_id = 0 ) {
		$uid = (int) $user_id;
		if ( $uid <= 0 ) {
			$uid = (int) get_current_user_id();
		}
		if ( $uid > 0 ) {
			delete_transient( self::GUARD . $uid );
		}
	}

	/**
	 * @return TeacherNav
	 */
	public function nav() {
		return $this->nav;
	}

	/**
	 * The request context flags for ShellRules::staff().
	 *
	 * @return array
	 */
	private function context() {
		return array(
			'setting' => Settings::home_dashboard(),
			'steps'   => StepService::active(),
			'admin'   => is_admin(),
			'ajax'    => function_exists( 'wp_doing_ajax' ) && wp_doing_ajax(),
			'rest'    => defined( 'REST_REQUEST' ) && REST_REQUEST,
			'xmlrpc'  => defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST,
			'cron'    => function_exists( 'wp_doing_cron' ) && wp_doing_cron(),
		);
	}

	/**
	 * Does the current user get the staff shell on this Tutor dashboard page?
	 *
	 * @return bool
	 */
	public function is_staff() {
		if ( null !== $this->staff ) {
			return $this->staff;
		}
		$this->staff = false;
		if ( ! Settings::home_dashboard() || ! is_user_logged_in() || ! StepService::active() ) {
			return false;
		}
		$tutor = $this->adapter->is_dashboard_page();
		$view  = $tutor && $this->adapter->is_instructor_view();
		if ( $tutor && ! $view ) {
			return false; // Learner view: nothing to look up.
		}
		$this->staff = ShellRules::staff(
			array(
				'logged_in'       => true,
				'landing'         => $this->nav->url(),
				'tutor_page'      => $tutor,
				'instructor_view' => $view,
			) + $this->context()
		);
		return $this->staff;
	}

	/**
	 * Filter login_redirect.
	 *
	 * @param string $redirect_to Address WordPress will use.
	 * @param string $requested   The requested redirect_to ('' = none).
	 * @param mixed  $user        WP_User or WP_Error.
	 * @return string
	 */
	public function login_redirect( $redirect_to, $requested = '', $user = null ) {
		if ( ! Settings::home_dashboard() ) {
			return $redirect_to;
		}
		$error = ! ( $user instanceof \WP_User ) || ( function_exists( 'is_wp_error' ) && is_wp_error( $user ) );
		// phpcs:disable WordPress.Security.NonceVerification -- read-only flags of wp-login.php.
		$interim = isset( $_REQUEST['interim-login'] );
		$reauth  = ! empty( $_REQUEST['reauth'] );
		// phpcs:enable WordPress.Security.NonceVerification
		$flags = array(
			'default'   => (string) $redirect_to,
			'requested' => is_string( $requested ) ? $requested : '',
			'error'     => $error,
			'ajax'      => function_exists( 'wp_doing_ajax' ) && wp_doing_ajax(),
			'rest'      => defined( 'REST_REQUEST' ) && REST_REQUEST,
			'interim'   => $interim,
			'reauth'    => $reauth,
			'staff'     => false,
			'landing'   => '',
		);
		if ( ! $error && ! $flags['ajax'] && ! $flags['rest'] && ! $interim && ! $reauth ) {
			try {
				$uid     = (int) $user->ID;
				$landing = $this->nav->url_for( $uid );
				if ( '' !== $landing ) {
					$flags['landing']   = $landing;
					$flags['staff']     = ShellRules::staff(
						array(
							'logged_in'       => true,
							'landing'         => $landing,
							'tutor_page'      => true, // Tutor's view mode decides, as on its pages.
							'instructor_view' => $this->instructor_view_for( $uid ),
						) + $this->context()
					);
					$flags['dashboard'] = (string) $this->adapter->dashboard_url();
					$flags['admin_url'] = admin_url();
				}
			} catch ( \Throwable $e ) {
				return $redirect_to;
			}
		}
		$target = ShellRules::login_target( $flags );
		if ( $target === (string) $redirect_to ) {
			return $redirect_to;
		}
		return wp_validate_redirect( $target, $redirect_to );
	}

	/**
	 * Tutor's view mode for a user (read as that user, then the current user is restored).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	private function instructor_view_for( $user_id ) {
		$before = (int) get_current_user_id();
		if ( $before !== (int) $user_id ) {
			wp_set_current_user( (int) $user_id );
		}
		$view = $this->adapter->is_instructor_view();
		if ( (int) get_current_user_id() !== $before ) {
			wp_set_current_user( $before );
		}
		return $view;
	}

	/**
	 * Action template_redirect (9): Tutor's dashboard home sends staff to the Class overview.
	 */
	public function dashboard_redirect() {
		$target = $this->redirect_target();
		if ( '' === $target ) {
			return;
		}
		nocache_headers();
		if ( wp_safe_redirect( $target, 302 ) ) {
			exit;
		}
	}

	/**
	 * Where the dashboard home should send this request ('' = stay). Sets the loop guard.
	 *
	 * @return string
	 */
	public function redirect_target() {
		if ( ! Settings::home_dashboard() ) {
			return '';
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method && 'HEAD' !== $method ) {
			return '';
		}
		if ( ! $this->adapter->is_dashboard_home() || ! $this->is_staff() ) {
			return '';
		}
		if ( self::tutor_home_requested() ) {
			return ''; // Tutor's instructor Home, once, inside the staff shell.
		}
		$target = $this->nav->url();
		if ( '' === $target ) {
			return '';
		}
		$here = isset( $_SERVER['HTTP_HOST'], $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) . wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared only.
		if ( '' !== $here && ShellRules::bare( $here ) === ShellRules::bare( $target ) ) {
			return '';
		}
		$key = self::GUARD . (int) get_current_user_id();
		if ( get_transient( $key ) ) {
			return ''; // Sent there a moment ago: stay on Tutor's page instead of looping.
		}
		set_transient( $key, 1, self::GUARD_TTL );
		return $target;
	}
}
