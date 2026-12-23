<?php
/**
 * Table names: site prefix plus tq_.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Tables {

	/** @return string */
	public static function programmes() {
		global $wpdb;
		return $wpdb->prefix . 'tq_programmes';
	}

	/** @return string */
	public static function chapters() {
		global $wpdb;
		return $wpdb->prefix . 'tq_chapters';
	}

	/** @return string */
	public static function progress() {
		global $wpdb;
		return $wpdb->prefix . 'tq_progress';
	}

	/** @return string */
	public static function audit() {
		global $wpdb;
		return $wpdb->prefix . 'tq_audit';
	}

	/**
	 * UTC time in MySQL format.
	 *
	 * @return string
	 */
	public static function now() {
		return current_time( 'mysql', true );
	}
}
