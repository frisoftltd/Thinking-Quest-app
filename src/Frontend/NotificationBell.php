<?php
/**
 * 0.10.0: the notification bell in our slim bars (learner Home and Tutor pages, lesson shell,
 * teacher workspace, Student demo). Printed only while live classes are on (setting on + schema
 * 15), so with the setting off every bar is unchanged.
 *
 * The panel is filled by assets/src/shared/bell.js (GET /me/notifications). workspace.js copies
 * the top bar to every screen, so the script finds the panel next to the button that was used.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Data\NotificationRepository;
use Tangnest\ThinkingQuest\Domain\NotificationService;
use Tangnest\ThinkingQuest\Rest\RestController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class NotificationBell {

	const HANDLE = 'tq-bell';
	const JS     = 'assets/src/shared/bell.js';
	const CSS    = 'assets/src/styles/live.css';

	/**
	 * @return bool
	 */
	public static function shows() {
		return is_user_logged_in() && NotificationService::active();
	}

	/**
	 * Styles and script (call from wp_enqueue_scripts; html() calls it too as a fallback).
	 */
	public static function enqueue() {
		if ( ! self::shows() || wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, TQ_PLUGIN_URL . self::CSS, array(), TQ_VERSION );
		wp_enqueue_script( self::HANDLE, TQ_PLUGIN_URL . self::JS, array(), TQ_VERSION, true );
		wp_localize_script(
			self::HANDLE,
			'tqBell',
			array(
				'rest'  => esc_url_raw( rest_url( RestController::NAMESPACE_V1 . '/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'i18n'  => array(
					'title'    => __( 'Notifications', 'tangnest-thinking-quest' ),
					/* translators: %d: number of unread notifications. */
					'unread'   => __( 'Notifications, %d new', 'tangnest-thinking-quest' ),
					'empty'    => __( 'No notifications yet.', 'tangnest-thinking-quest' ),
					'allRead'  => __( 'Mark all as read', 'tangnest-thinking-quest' ),
					'more'     => __( 'Show more', 'tangnest-thinking-quest' ),
					'error'    => __( 'The notifications could not be loaded. Please try again.', 'tangnest-thinking-quest' ),
					'new'      => __( 'New', 'tangnest-thinking-quest' ),
					'join'     => __( 'Join the class', 'tangnest-thinking-quest' ),
					/* translators: %s: time, e.g. 16:50. */
					'opensAt'  => __( 'Opens at %s', 'tangnest-thinking-quest' ),
					'finished' => __( 'Finished', 'tangnest-thinking-quest' ),
				),
			)
		);
	}

	/**
	 * The bell button and its (empty) panel.
	 *
	 * @param string $context dash | lesson | teacher (a class for the bar's own spacing).
	 * @return string Safe HTML, or '' when the bell is off.
	 */
	public static function html( $context ) {
		if ( ! self::shows() ) {
			return '';
		}
		self::enqueue();
		$unread = ( new NotificationRepository() )->unread( (int) get_current_user_id() );
		/* translators: %d: number of unread notifications. */
		$label = $unread > 0 ? sprintf( __( 'Notifications, %d new', 'tangnest-thinking-quest' ), $unread ) : __( 'Notifications', 'tangnest-thinking-quest' );
		$h     = '<div class="tq-bell tq-bell--' . esc_attr( $context ) . '" data-tq-bell>';
		$h    .= '<button type="button" class="tq-bell__btn" data-tq-bell-btn aria-expanded="false" aria-label="' . esc_attr( $label ) . '">';
		$h    .= LearnerMenu::icon( 'bell', 20 );
		$h    .= '<span class="tq-bell__count" data-tq-bell-count' . ( $unread > 0 ? '' : ' hidden' ) . '>' . esc_html( $unread > 99 ? '99+' : (string) $unread ) . '</span>';
		$h    .= '</button>';
		$h    .= '<div class="tq-bell__panel" data-tq-bell-panel role="region" aria-label="' . esc_attr__( 'Notifications', 'tangnest-thinking-quest' ) . '" hidden>';
		$h    .= '<div class="tq-bell__head"><p class="tq-bell__title">' . esc_html__( 'Notifications', 'tangnest-thinking-quest' ) . '</p>';
		$h    .= '<button type="button" class="tq-bell__all" data-tq-bell-all>' . esc_html__( 'Mark all as read', 'tangnest-thinking-quest' ) . '</button></div>';
		$h    .= '<ul class="tq-bell__list" data-tq-bell-list></ul>';
		$h    .= '<p class="tq-bell__empty" data-tq-bell-empty hidden>' . esc_html__( 'No notifications yet.', 'tangnest-thinking-quest' ) . '</p>';
		$h    .= '<button type="button" class="tq-bell__more" data-tq-bell-more hidden>' . esc_html__( 'Show more', 'tangnest-thinking-quest' ) . '</button>';
		$h    .= '</div></div>';
		return $h;
	}
}
