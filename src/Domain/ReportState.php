<?php
/**
 * 0.14.0: the progress report service for the request (set by Plugin), so the staff menu and
 * the chapter page can ask whether reports are on without building the service again.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportState {

	/** @var ReportService|null */
	private static $service = null;

	/**
	 * @param ReportService $service Service.
	 */
	public static function init( ReportService $service ) {
		self::$service = $service;
	}

	/**
	 * Reports are on (setting on, schema 19) for a logged-in user.
	 *
	 * @return bool
	 */
	public static function active() {
		return null !== self::$service && ReportService::active() && function_exists( 'is_user_logged_in' ) && is_user_logged_in();
	}

	/**
	 * @return ReportService|null
	 */
	public static function service() {
		return self::$service;
	}
}
