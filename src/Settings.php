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
}
