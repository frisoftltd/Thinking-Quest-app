<?php
/**
 * 0.12.0: the badge service for the menus and page chrome (left menu, Home hero, Class
 * overview), read once per request. Nothing here decides who may read: the service and the REST
 * routes do.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BadgeState {

	/** @var BadgeService|null */
	private static $service = null;

	/**
	 * @param BadgeService $service Badges.
	 */
	public static function init( BadgeService $service ) {
		self::$service = $service;
	}

	/**
	 * On for this request: setting on, schema 17, logged in.
	 *
	 * @return bool
	 */
	public static function active() {
		return null !== self::$service && BadgeService::active() && function_exists( 'is_user_logged_in' ) && is_user_logged_in();
	}

	/**
	 * @return BadgeService|null
	 */
	public static function service() {
		return self::$service;
	}
}
