<?php
/**
 * 0.8.4: which lesson page a viewer gets (pure rules, no WordPress).
 * 0.9.1: staff() and login_target(): the staff shell on Tutor's dashboard and the landing.
 * 0.9.3: staff_kind() (reviewer / instructor) and demo(): every approved instructor gets the
 * teacher shell; staff in the Student demo (or Tutor's learner view) get the learner chrome.
 *
 * - 'shell'   : the 0.8.3 learner shell (a Home learner on the mapped lesson); unchanged.
 * - 'preview' : staff preview of the mapped lesson with the "New Home dashboard" setting on: the
 *               same shell, read-only, with Home inside the page.
 * - ''        : the page as before (0.8.0 / 0.7.1).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ShellRules {

	const SHELL   = 'shell';
	const PREVIEW = 'preview';

	/** Query value that asks for today's teacher view in staff preview. */
	const TEACHER_VIEW = 'teacher';

	/** 0.9.3: staff kinds. A reviewer has a chapter to review; an instructor has none yet. */
	const REVIEWER   = 'reviewer';
	const INSTRUCTOR = 'instructor';

	/** 0.9.3: the Student demo query argument (?tq_demo=1). */
	const DEMO_ARG = 'tq_demo';

	/**
	 * @param array $f {
	 *     @type bool $setting    "New Home dashboard" is on.
	 *     @type bool $fill       The mapped lesson (not a plain page).
	 *     @type bool $preview    Staff preview (WorkService::MODE_PREVIEW).
	 *     @type bool $record     The learner has a progress record.
	 *     @type bool $shows_home HomeService::shows_home() for the current user.
	 *     @type bool $menu       The dashboard menu is available (TutorDashboard).
	 *     @type bool $teacher    Staff preview asked for the teacher view (?tq_view=teacher).
	 * }
	 * @return string self::SHELL, self::PREVIEW or ''.
	 */
	public static function mode( array $f ) {
		$on = ! empty( $f['setting'] ) && ! empty( $f['fill'] ) && ! empty( $f['menu'] );
		if ( ! $on ) {
			return '';
		}
		if ( empty( $f['preview'] ) ) {
			return ( ! empty( $f['record'] ) && ! empty( $f['shows_home'] ) ) ? self::SHELL : '';
		}
		return empty( $f['teacher'] ) ? self::PREVIEW : '';
	}

	/**
	 * 0.9.1: does this request get the staff shell (Tutor dashboard pages) or the staff landing?
	 *
	 * @param array $f {
	 *     @type bool   $setting         "New Home dashboard" is on.
	 *     @type bool   $steps           StepService::active() (schema 14 and the setting).
	 *     @type bool   $logged_in       A signed-in user.
	 *     @type string $landing         The user's Class overview address ('' = none).
	 *     @type bool   $admin           A wp-admin request.
	 *     @type bool   $ajax            An AJAX request.
	 *     @type bool   $rest            A REST request.
	 *     @type bool   $xmlrpc          An XML-RPC request.
	 *     @type bool   $cron            A WP-Cron request.
	 *     @type bool   $tutor_page      A Tutor dashboard page (then Tutor's view mode counts).
	 *     @type bool   $instructor_view Tutor's instructor view mode for this user.
	 *     @type bool   $demo            0.9.3: the Student demo was asked for (?tq_demo=1).
	 *     @type bool   $site_admin      0.9.3: see staff_kind().
	 *     @type bool   $approved_instructor 0.9.3: see staff_kind().
	 * }
	 * 0.9.3: any staff kind (staff_kind()); on a Tutor page only in Tutor's instructor view and
	 * not in the Student demo.
	 *
	 * @return bool
	 */
	public static function staff( array $f ) {
		if ( '' === self::staff_kind( $f ) ) {
			return false;
		}
		if ( empty( $f['tutor_page'] ) ) {
			return true;
		}
		return ! empty( $f['instructor_view'] ) && empty( $f['demo'] );
	}

	/**
	 * 0.9.3: what kind of staff member this is ('' = none: learners, administrators without a
	 * chapter to review, pending instructor applicants, any request that is not a page).
	 *
	 * - self::REVIEWER: has a Class overview (an instructor of a mapped course, or an
	 *   administrator with private access): the 0.9.1 behaviour.
	 * - self::INSTRUCTOR: an approved Tutor instructor who is not a site administrator and has no
	 *   chapter to review: the teacher shell with the notice, no redirect.
	 *
	 * @param array $f staff() flags, plus {
	 *     @type bool $site_admin          manage_options or Tutor's administrator.
	 *     @type bool $approved_instructor Tutor's approved instructor.
	 * }
	 * @return string self::REVIEWER, self::INSTRUCTOR or ''.
	 */
	public static function staff_kind( array $f ) {
		foreach ( array( 'setting', 'steps', 'logged_in' ) as $k ) {
			if ( empty( $f[ $k ] ) ) {
				return '';
			}
		}
		foreach ( array( 'admin', 'ajax', 'rest', 'xmlrpc', 'cron' ) as $k ) {
			if ( ! empty( $f[ $k ] ) ) {
				return '';
			}
		}
		if ( isset( $f['landing'] ) && '' !== (string) $f['landing'] ) {
			return self::REVIEWER;
		}
		if ( empty( $f['site_admin'] ) && ! empty( $f['approved_instructor'] ) ) {
			return self::INSTRUCTOR;
		}
		return '';
	}

	/**
	 * 0.9.3: does this Tutor page get the learner chrome of the Student demo? Any staff kind, on
	 * a Tutor dashboard page, in Tutor's learner view or with ?tq_demo=1. Nothing is stored: a
	 * page without the flag in the instructor view is the teacher shell again.
	 *
	 * @param array $f As staff().
	 * @return bool
	 */
	public static function demo( array $f ) {
		if ( '' === self::staff_kind( $f ) || empty( $f['tutor_page'] ) ) {
			return false;
		}
		return empty( $f['instructor_view'] ) || ! empty( $f['demo'] );
	}

	/**
	 * 0.9.3: is the raw ?tq_demo value the Student demo flag?
	 *
	 * @param mixed $value Raw query value.
	 * @return bool
	 */
	public static function demo_flag( $value ) {
		return is_string( $value ) && '1' === $value;
	}

	/**
	 * 0.9.1: where wp-login.php sends a user after signing in (filter login_redirect).
	 *
	 * The default is kept for errors, AJAX / REST / interim / reauth logins, users who are not
	 * staff with a landing, a wp-admin address and any explicit page other than the dashboard
	 * home. An empty request or the dashboard home itself goes to the Class overview.
	 *
	 * @param array $f {
	 *     @type string $default   The address WordPress would use.
	 *     @type string $requested The raw redirect_to value ('' = none).
	 *     @type bool   $staff     staff() for this user, as of the login.
	 *     @type string $landing   The user's Class overview address.
	 *     @type string $dashboard Tutor's dashboard home address.
	 *     @type string $admin_url admin_url() of the site.
	 *     @type bool   $error     The login failed (WP_Error).
	 *     @type bool   $ajax      An AJAX request.
	 *     @type bool   $rest      A REST request.
	 *     @type bool   $interim   interim-login (session expiry pop-up).
	 *     @type bool   $reauth    reauth=1.
	 * }
	 * @return string
	 */
	public static function login_target( array $f ) {
		$default = isset( $f['default'] ) ? (string) $f['default'] : '';
		foreach ( array( 'error', 'ajax', 'rest', 'interim', 'reauth' ) as $k ) {
			if ( ! empty( $f[ $k ] ) ) {
				return $default;
			}
		}
		$landing = isset( $f['landing'] ) ? (string) $f['landing'] : '';
		if ( empty( $f['staff'] ) || '' === $landing ) {
			return $default;
		}
		$requested = trim( isset( $f['requested'] ) ? (string) $f['requested'] : '' );
		if ( '' === $requested ) {
			return $landing;
		}
		$admin = isset( $f['admin_url'] ) ? (string) $f['admin_url'] : '';
		if ( '' !== $admin && 0 === strpos( self::bare( $requested ), self::bare( $admin ) ) ) {
			return $default;
		}
		$dash = isset( $f['dashboard'] ) ? (string) $f['dashboard'] : '';
		if ( '' !== $dash && self::bare( $requested ) === self::bare( $dash ) ) {
			return $landing;
		}
		return $default;
	}

	/**
	 * An address without scheme, query, fragment and trailing slash, lower-case host.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	public static function bare( $url ) {
		$url = (string) preg_replace( '/[?#].*$/s', '', trim( (string) $url ) );
		$url = (string) preg_replace( '#^[a-z][a-z0-9+.-]*://#i', '', $url );
		$cut = strpos( $url, '/' );
		$host = false === $cut ? $url : substr( $url, 0, $cut );
		$path = false === $cut ? '' : substr( $url, $cut );
		return strtolower( $host ) . rtrim( $path, '/' );
	}

	/**
	 * Is the request's tq_view value the teacher view?
	 *
	 * @param mixed $value Raw query value.
	 * @return bool
	 */
	public static function teacher_view( $value ) {
		return is_string( $value ) && self::TEACHER_VIEW === $value;
	}

	/**
	 * Is this address hash one of the teacher screens (#tq-teacher, #tq-learner-N)?
	 *
	 * @param string $hash Address hash with or without '#'.
	 * @return bool
	 */
	public static function is_teacher_hash( $hash ) {
		return 1 === preg_match( '/^#?tq-(teacher|learner-[0-9]+)$/', (string) $hash );
	}

	/**
	 * The Home panel's links to this lesson become in-page hashes (no reload in preview).
	 * Every 'url' value that starts with "$lesson#" is replaced by its hash; others are kept.
	 *
	 * @param array  $panel  HomeProvider panel.
	 * @param string $lesson This lesson's address.
	 * @return array
	 */
	public static function local_links( array $panel, $lesson ) {
		$lesson = (string) $lesson;
		if ( '' === $lesson ) {
			return $panel;
		}
		$prefix = $lesson . '#';
		$walk   = static function ( $value ) use ( &$walk, $prefix ) {
			if ( ! is_array( $value ) ) {
				return $value;
			}
			foreach ( $value as $k => $v ) {
				if ( 'url' === $k && is_string( $v ) && 0 === strpos( $v, $prefix ) ) {
					$value[ $k ] = '#' . substr( $v, strlen( $prefix ) );
				} elseif ( is_array( $v ) ) {
					$value[ $k ] = $walk( $v );
				}
			}
			return $value;
		};
		return $walk( $panel );
	}
}
