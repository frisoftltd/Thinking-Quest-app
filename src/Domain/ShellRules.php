<?php
/**
 * 0.8.4: which lesson page a viewer gets (pure rules, no WordPress).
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
