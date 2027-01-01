<?php
/**
 * 0.13.0: the examination service for menus, Home and page chrome, read once per request.
 * Nothing here decides who may read: the service and the REST routes do.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamState {

	/** @var ExamService|null */
	private static $service = null;

	/**
	 * @param ExamService $service Examination.
	 */
	public static function init( ExamService $service ) {
		self::$service = $service;
	}

	/**
	 * On for this request: setting on, schema 18, logged in.
	 *
	 * @return bool
	 */
	public static function active() {
		return null !== self::$service && ExamService::active() && function_exists( 'is_user_logged_in' ) && is_user_logged_in();
	}

	/**
	 * @return ExamService|null
	 */
	public static function service() {
		return self::$service;
	}

	/**
	 * Progress bits of a learner in a chapter (null = no examination, 16 items).
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return array|null
	 */
	public static function progress_bits( $chapter, $learner_id ) {
		return ( self::active() && $chapter ) ? self::$service->progress_bits( $chapter, (int) $learner_id ) : null;
	}
}
