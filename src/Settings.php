<?php
/**
 * Plugin settings stored in the option tq_settings.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	const OPTION = 'tq_settings';

	/**
	 * @return array
	 */
	private static function all() {
		$value = get_option( self::OPTION, array() );
		return is_array( $value ) ? $value : array();
	}

	/**
	 * Whether the Phase 1 test panel is shown (off by default).
	 *
	 * @return bool
	 */
	public static function show_test_panel() {
		$all = self::all();
		return ! empty( $all['show_test_panel'] );
	}

	/**
	 * @param bool $show Show the test panel.
	 */
	public static function set_show_test_panel( $show ) {
		$all                    = self::all();
		$all['show_test_panel'] = (bool) $show;
		update_option( self::OPTION, $all, false );
	}

	/**
	 * Whether a chapter is shown automatically in its mapped lesson (off by default).
	 *
	 * @return bool
	 */
	public static function auto_show_in_lesson() {
		$all = self::all();
		return ! empty( $all['auto_show_in_lesson'] );
	}

	/**
	 * @param bool $show Show automatically.
	 */
	public static function set_auto_show_in_lesson( $show ) {
		$all                        = self::all();
		$all['auto_show_in_lesson'] = (bool) $show;
		update_option( self::OPTION, $all, false );
	}

	/**
	 * 0.8.0: whether the new Home dashboard replaces Tutor's learner dashboard home (off by default).
	 *
	 * @return bool
	 */
	public static function home_dashboard() {
		$all = self::all();
		return ! empty( $all['home_dashboard'] );
	}

	/**
	 * @param bool $on Use the new Home.
	 */
	public static function set_home_dashboard( $on ) {
		$all                   = self::all();
		$all['home_dashboard'] = (bool) $on;
		update_option( self::OPTION, $all, false );
	}

	/**
	 * 0.8.0: Tutor courses the administrator ticked for the new Home (courses with a mapped,
	 * published chapter are always included, see DashboardRules::listed_courses()).
	 *
	 * @return int[]
	 */
	public static function home_courses() {
		$all = self::all();
		$ids = isset( $all['home_courses'] ) && is_array( $all['home_courses'] ) ? $all['home_courses'] : array();
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		sort( $ids );
		return $ids;
	}

	/** Notification types that may get an e-mail copy (0.10.0; 0.11.0 adds messages and discussions). */
	const EMAIL_TYPES = array( 'session_planned', 'session_changed', 'session_cancelled', 'session_today', 'message_new', 'post_waiting', 'post_approved', 'post_reply', 'badge_awarded', 'exam_submitted', 'exam_released' );

	/**
	 * 0.10.0: notification types that are also sent to the learner by e-mail (none by default).
	 *
	 * @return string[]
	 */
	public static function notify_email() {
		$all   = self::all();
		$types = isset( $all['notify_email'] ) && is_array( $all['notify_email'] ) ? $all['notify_email'] : array();
		return array_values( array_intersect( self::EMAIL_TYPES, array_map( 'strval', $types ) ) );
	}

	/**
	 * @param string[] $types Types to e-mail.
	 */
	public static function set_notify_email( $types ) {
		$all                 = self::all();
		$all['notify_email'] = array_values( array_intersect( self::EMAIL_TYPES, array_map( 'strval', (array) $types ) ) );
		update_option( self::OPTION, $all, false );
	}

	/**
	 * @param int[] $ids Course ids.
	 */
	public static function set_home_courses( $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		sort( $ids );
		$all                 = self::all();
		$all['home_courses'] = $ids;
		update_option( self::OPTION, $all, false );
	}

	/**
	 * 0.15.0: the Robot picture chosen in the settings (an attachment id, 0 = none).
	 *
	 * @return int
	 */
	public static function robot_picture() {
		$all = self::all();
		return isset( $all['robot_picture'] ) ? max( 0, (int) $all['robot_picture'] ) : 0;
	}

	/**
	 * @param int $id Attachment id, 0 = remove.
	 */
	public static function set_robot_picture( $id ) {
		$all                  = self::all();
		$all['robot_picture'] = max( 0, (int) $id );
		update_option( self::OPTION, $all, false );
	}

	/** Image types a Robot picture may have. */
	const ROBOT_TYPES = array( 'image/png', 'image/webp' );

	/**
	 * Is this attachment a usable Robot picture (PNG or WebP, file present)?
	 *
	 * @param int $id Attachment id.
	 * @return bool
	 */
	public static function robot_picture_ok( $id ) {
		$id = (int) $id;
		if ( $id <= 0 || ! function_exists( 'get_post_mime_type' ) || ! in_array( (string) get_post_mime_type( $id ), self::ROBOT_TYPES, true ) ) {
			return false;
		}
		$file = get_attached_file( $id );
		return is_string( $file ) && '' !== $file && file_exists( $file );
	}

	/**
	 * The robot marker picture: the Robot picture when set and its file exists, otherwise the
	 * plugin's own drawing (front facing up).
	 *
	 * @return string URL.
	 */
	public static function robot_picture_url() {
		$id = self::robot_picture();
		if ( $id > 0 && self::robot_picture_ok( $id ) ) {
			$url = wp_get_attachment_url( $id );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}
		return TQ_PLUGIN_URL . 'assets/img/robot-marker.svg';
	}
}
