<?php
/**
 * 0.17.0: "My classrooms" at the top of the teacher workspace (only while the course's switch
 * "Teachers see only their own classrooms" is on and the teacher is limited by it).
 *
 * - No classroom: "You have no assigned classroom yet."
 * - One classroom: its name, time and learner count (no selector).
 * - Two or more: a selector (All my classrooms, or one). The choice is saved per course and
 *   checked again on every request (AccessService::view_ids()); a classroom the teacher no longer
 *   leads falls back to all of their classrooms.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Teacher;

use Tangnest\ThinkingQuest\Access\AccessService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassroomBar {

	const ACTION = 'tq_classroom_choice';

	/** @var AccessService */
	private $access;

	public function __construct( AccessService $access ) {
		$this->access = $access;
	}

	public function register() {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Data for the bar, or null when the current user is not limited in the course.
	 *
	 * @param int $course_id Course.
	 * @return array|null array( course, rooms => array[], chosen ).
	 */
	public function data( $course_id ) {
		$scope = $this->access->class_scope();
		if ( ! $scope || ! $this->access->limited( (int) $course_id ) ) {
			return null;
		}
		return array(
			'course' => (int) $course_id,
			'rooms'  => array_values( $scope->teacher_rooms( (int) $course_id, (int) get_current_user_id() ) ),
			'chosen' => $this->access->chosen_room( (int) $course_id ),
		);
	}

	/**
	 * @param array|null $bar  data().
	 * @param string     $back Address to come back to after a choice.
	 * @return string HTML ('' = nothing to show).
	 */
	public static function html( $bar, $back = '' ) {
		if ( ! is_array( $bar ) ) {
			return '';
		}
		$rooms  = (array) $bar['rooms'];
		$notice = \Tangnest\ThinkingQuest\Integration\TutorGuard::notice_text();
		$h      = '<div class="tq-tb__class" data-tq-classbar>' . ( '' !== $notice ? '<p class="tq-tb__class-note" role="status">' . esc_html( $notice ) . '</p>' : '' );
		if ( ! $rooms ) {
			return $h . '<p class="tq-tb__class-none">' . esc_html__( 'You have no assigned classroom yet.', 'tangnest-thinking-quest' ) . '</p></div>';
		}
		if ( 1 === count( $rooms ) ) {
			$room = $rooms[0];
			return $h . '<p class="tq-tb__class-one"><b>' . esc_html( $room['name'] ) . '</b> · ' . esc_html( self::time_text( $room ) ) . ' · ' . esc_html( self::count_text( (int) $room['count'] ) ) . '</p></div>';
		}
		$h .= '<form class="tq-tb__class-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$h .= '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		$h .= '<input type="hidden" name="course" value="' . esc_attr( (string) (int) $bar['course'] ) . '">';
		$h .= '<input type="hidden" name="back" value="' . esc_attr( $back ) . '">';
		$h .= wp_nonce_field( self::ACTION, '_tqnonce', false, false );
		$h .= '<label><span>' . esc_html__( 'My classrooms', 'tangnest-thinking-quest' ) . '</span> <select name="room">';
		$h .= '<option value="0"' . ( 0 === (int) $bar['chosen'] ? ' selected' : '' ) . '>' . esc_html__( 'All my classrooms', 'tangnest-thinking-quest' ) . '</option>';
		foreach ( $rooms as $room ) {
			/* translators: 1: classroom name, 2: day and time, 3: number of learners text. */
			$label = sprintf( __( '%1$s · %2$s · %3$s', 'tangnest-thinking-quest' ), $room['name'], self::time_text( $room ), self::count_text( (int) $room['count'] ) );
			$h    .= '<option value="' . esc_attr( (string) (int) $room['id'] ) . '"' . ( (int) $room['id'] === (int) $bar['chosen'] ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		}
		$h .= '</select></label> <button type="submit" class="tq-tb__class-go">' . esc_html__( 'Show', 'tangnest-thinking-quest' ) . '</button></form>';
		return $h . '</div>';
	}

	/**
	 * Saves the choice and goes back. A classroom the teacher does not lead is refused (the
	 * saved choice stays as it was).
	 */
	public function handle() {
		$uid = (int) get_current_user_id();
		if ( $uid <= 0 || ! isset( $_POST['_tqnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_tqnonce'] ) ), self::ACTION ) ) {
			wp_die( esc_html__( 'This link has expired. Go back, reload the page and try again.', 'tangnest-thinking-quest' ), '', array( 'response' => 403 ) );
		}
		$course = isset( $_POST['course'] ) ? absint( wp_unslash( $_POST['course'] ) ) : 0;
		$room   = isset( $_POST['room'] ) ? absint( wp_unslash( $_POST['room'] ) ) : 0;
		$scope  = $this->access->class_scope();
		if ( $scope && $course > 0 && $this->access->limited( $course ) ) {
			$scope->set_choice( $course, $uid, $room );
		}
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : '';
		$back = '' !== $back ? wp_validate_redirect( $back, home_url( '/' ) ) : home_url( '/' );
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * "Tuesday 15:00–16:00 (Kigali time)" or "No time yet".
	 *
	 * @param array $room Classroom with weekday, start_time, end_time.
	 * @return string
	 */
	public static function time_text( array $room ) {
		$days  = array( 1 => __( 'Monday', 'tangnest-thinking-quest' ), __( 'Tuesday', 'tangnest-thinking-quest' ), __( 'Wednesday', 'tangnest-thinking-quest' ), __( 'Thursday', 'tangnest-thinking-quest' ), __( 'Friday', 'tangnest-thinking-quest' ), __( 'Saturday', 'tangnest-thinking-quest' ), __( 'Sunday', 'tangnest-thinking-quest' ) );
		$parts = array();
		if ( ! empty( $room['weekday'] ) && isset( $days[ (int) $room['weekday'] ] ) ) {
			$parts[] = $days[ (int) $room['weekday'] ];
		}
		if ( '' !== (string) $room['start_time'] ) {
			$parts[] = $room['start_time'] . ( '' !== (string) $room['end_time'] ? '–' . $room['end_time'] : '' );
		}
		if ( ! $parts ) {
			return __( 'No time yet', 'tangnest-thinking-quest' );
		}
		/* translators: %s: day and time. */
		return sprintf( __( '%s (Kigali time)', 'tangnest-thinking-quest' ), implode( ' ', $parts ) );
	}

	/**
	 * @param int $n Learners.
	 * @return string
	 */
	public static function count_text( $n ) {
		/* translators: %d: number of learners. */
		return sprintf( _n( '%d learner', '%d learners', (int) $n, 'tangnest-thinking-quest' ), (int) $n );
	}
}
