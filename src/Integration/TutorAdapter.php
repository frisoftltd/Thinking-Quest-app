<?php
/**
 * The only class that calls Tutor LMS.
 *
 * Checked against the Tutor LMS 4.2.5 source. When Tutor is missing or older than 4.0,
 * every method answers "no" and nothing fatal happens.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TutorAdapter {

	const MIN_VERSION          = '4.0';
	const LESSON_COMPLETE_META = '_tutor_completed_lesson_id_';

	/**
	 * @return bool
	 */
	public function is_available() {
		return defined( 'TUTOR_VERSION' )
			&& version_compare( (string) TUTOR_VERSION, self::MIN_VERSION, '>=' )
			&& function_exists( 'tutor_utils' )
			&& function_exists( 'tutor' )
			&& class_exists( 'Tutor\Models\EnrollmentModel' );
	}

	/**
	 * @return string Empty when Tutor LMS is not loaded.
	 */
	public function version() {
		return defined( 'TUTOR_VERSION' ) ? (string) TUTOR_VERSION : '';
	}

	/**
	 * @return string Empty when Tutor LMS Pro is not loaded.
	 */
	public function pro_version() {
		return defined( 'TUTOR_PRO_VERSION' ) ? (string) TUTOR_PRO_VERSION : '';
	}

	/**
	 * Completed enrolment only (Tutor's default). User 0 is refused here because Tutor
	 * would read it as "the current user".
	 *
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 * @return bool
	 */
	public function is_enrolled( $course_id, $user_id ) {
		$course_id = (int) $course_id;
		$user_id   = (int) $user_id;
		if ( $course_id <= 0 || $user_id <= 0 || ! $this->is_available() ) {
			return false;
		}
		try {
			return (bool) \Tutor\Models\EnrollmentModel::is_enrolled( $course_id, $user_id );
		} catch ( \Throwable $e ) {
			$this->log( 'is_enrolled failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * User ids with a completed enrolment in the course (0.5.0, Teacher dashboard).
	 *
	 * Reads Tutor's own enrolment records (post type tutor_enrolled, parent = course, author =
	 * learner, status completed: the same records EnrollmentModel::is_enrolled() reads). Read only.
	 *
	 * @param int $course_id Course id.
	 * @return int[]
	 */
	public function enrolled_user_ids( $course_id ) {
		$course_id = (int) $course_id;
		if ( $course_id <= 0 || ! $this->is_available() ) {
			return array();
		}
		global $wpdb;
		$type = function_exists( 'tutor' ) && isset( tutor()->enrollment_post_type ) ? (string) tutor()->enrollment_post_type : 'tutor_enrolled';
		$ids  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT p.post_author FROM {$wpdb->posts} p INNER JOIN {$wpdb->users} u ON u.ID = p.post_author WHERE p.post_type = %s AND p.post_parent = %d AND p.post_status = %s",
				$type,
				$course_id,
				'completed'
			)
		);
		return array_values( array_filter( array_map( 'intval', (array) $ids ) ) );
	}

	/**
	 * Approved instructor (or co-instructor) of the course.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function is_course_instructor( $user_id, $course_id ) {
		$course_id = (int) $course_id;
		$user_id   = (int) $user_id;
		if ( $course_id <= 0 || $user_id <= 0 || ! $this->is_available() ) {
			return false;
		}
		try {
			return (bool) tutor_utils()->is_instructor_of_this_course( $user_id, $course_id );
		} catch ( \Throwable $e ) {
			$this->log( 'is_instructor_of_this_course failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * @param int $course_id Post id.
	 * @return bool
	 */
	public function is_course( $course_id ) {
		if ( (int) $course_id <= 0 || ! $this->is_available() ) {
			return false;
		}
		return get_post_type( (int) $course_id ) === tutor()->course_post_type;
	}

	/**
	 * Public address of a Tutor course (the course page), or '' when it is not a course.
	 *
	 * @param int $course_id Tutor course id.
	 * @return string
	 */
	public function course_url( $course_id ) {
		if ( ! $this->is_course( $course_id ) ) {
			return '';
		}
		$url = get_permalink( (int) $course_id );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * Course of a lesson, or 0 when the post is not a Tutor lesson.
	 *
	 * @param int $lesson_id Lesson id.
	 * @return int
	 */
	public function course_of_lesson( $lesson_id ) {
		$lesson_id = (int) $lesson_id;
		if ( $lesson_id <= 0 || ! $this->is_available() ) {
			return 0;
		}
		if ( get_post_type( $lesson_id ) !== tutor()->lesson_post_type ) {
			return 0;
		}
		try {
			return (int) tutor_utils()->get_course_id_by( 'lesson', $lesson_id );
		} catch ( \Throwable $e ) {
			$this->log( 'get_course_id_by failed: ' . $e->getMessage() );
			return 0;
		}
	}

	/**
	 * Tutor courses for the mapping screen.
	 *
	 * @return array<int, string> id => title
	 */
	public function courses() {
		if ( ! $this->is_available() ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'        => tutor()->course_post_type,
				'post_status'      => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'numberposts'      => 500,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$out[ (int) $post->ID ] = get_the_title( $post );
		}
		return $out;
	}

	/**
	 * Lessons of a course, in course order.
	 *
	 * @param int $course_id Course id.
	 * @return array<int, string> id => title
	 */
	public function lessons_of_course( $course_id ) {
		if ( ! $this->is_course( $course_id ) ) {
			return array();
		}
		try {
			$ids = (array) tutor_utils()->get_course_content_ids_by( tutor()->lesson_post_type, tutor()->course_post_type, (int) $course_id );
		} catch ( \Throwable $e ) {
			$this->log( 'get_course_content_ids_by failed: ' . $e->getMessage() );
			return array();
		}
		$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
		if ( ! $ids ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'        => tutor()->lesson_post_type,
				'post__in'         => $ids,
				'post_status'      => 'any',
				'numberposts'      => count( $ids ),
				'orderby'          => 'menu_order',
				'order'            => 'ASC',
				'suppress_filters' => true,
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$out[ (int) $post->ID ] = get_the_title( $post );
		}
		return $out;
	}

	/**
	 * @param int $lesson_id Lesson id.
	 * @param int $user_id   User id.
	 * @return bool
	 */
	public function is_lesson_completed( $lesson_id, $user_id ) {
		if ( (int) $lesson_id <= 0 || (int) $user_id <= 0 ) {
			return false;
		}
		return (bool) get_user_meta( (int) $user_id, self::LESSON_COMPLETE_META . (int) $lesson_id, true );
	}

	/**
	 * Removes one user's completion mark for one lesson.
	 *
	 * @param int $lesson_id Lesson id.
	 * @param int $user_id   User id.
	 * @return bool
	 */
	public function remove_lesson_completion( $lesson_id, $user_id ) {
		if ( (int) $lesson_id <= 0 || (int) $user_id <= 0 ) {
			return false;
		}
		return delete_user_meta( (int) $user_id, self::LESSON_COMPLETE_META . (int) $lesson_id );
	}

	/**
	 * Removes one user's Tutor course-completion row for one course.
	 *
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 * @return int Rows removed.
	 */
	public function remove_course_completion( $course_id, $user_id ) {
		global $wpdb;
		if ( (int) $course_id <= 0 || (int) $user_id <= 0 ) {
			return 0;
		}
		$removed = $wpdb->delete(
			$wpdb->comments,
			array(
				'comment_post_ID' => (int) $course_id,
				'user_id'         => (int) $user_id,
				'comment_type'    => 'course_completed',
				'comment_agent'   => 'TutorLMSPlugin',
			),
			array( '%d', '%d', '%s', '%s' )
		);
		return (int) $removed;
	}

	/**
	 * How many users have the lesson marked complete.
	 *
	 * @param int $lesson_id Lesson id.
	 * @return int
	 */
	public function count_lesson_completions( $lesson_id ) {
		global $wpdb;
		if ( (int) $lesson_id <= 0 ) {
			return 0;
		}
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT user_id) FROM {$wpdb->usermeta} WHERE meta_key = %s",
				self::LESSON_COMPLETE_META . (int) $lesson_id
			)
		);
	}

	/**
	 * Tutor's AJAX nonce field name and value, for the Phase 1 test panel.
	 *
	 * @return array{field: string, value: string}|null
	 */
	public function ajax_nonce() {
		if ( ! $this->is_available() ) {
			return null;
		}
		// tutor() is a Config object with __get() but no __isset(), so read the values directly.
		$config = tutor();
		$field  = (string) $config->nonce;
		$action = (string) $config->nonce_action;
		if ( '' === $field || '' === $action ) {
			return null;
		}
		return array(
			'field' => $field,
			'value' => wp_create_nonce( $action ),
		);
	}

	/**
	 * @param string $message Message.
	 */
	private function log( $message ) {
		error_log( '[Tangnest Thinking Quest] Tutor LMS: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
