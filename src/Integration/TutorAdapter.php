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

	/** Tutor's user preference meta (TUTOR\UserPreference::META_KEY, Tutor 4.x). 0.8.0 */
	const PREFERENCES_META = 'tutor_user_preferences';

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
	 * 0.16.0: completed enrolments of the course with their time: learner id => enrolment time
	 * ('Y-m-d H:i:s', the earliest completed record). Same records as enrolled_user_ids(). Read only.
	 *
	 * @param int $course_id Course id.
	 * @return array<int, string>
	 */
	public function enrolment_times( $course_id ) {
		$course_id = (int) $course_id;
		if ( $course_id <= 0 || ! $this->is_available() ) {
			return array();
		}
		global $wpdb;
		$type = function_exists( 'tutor' ) && isset( tutor()->enrollment_post_type ) ? (string) tutor()->enrollment_post_type : 'tutor_enrolled';
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.post_author AS user_id, MIN(p.post_date) AS enrolled_at FROM {$wpdb->posts} p INNER JOIN {$wpdb->users} u ON u.ID = p.post_author WHERE p.post_type = %s AND p.post_parent = %d AND p.post_status = %s GROUP BY p.post_author",
				$type,
				$course_id,
				'completed'
			),
			ARRAY_A
		);
		$out = array();
		foreach ( (array) $rows as $row ) {
			if ( (int) $row['user_id'] > 0 ) {
				$out[ (int) $row['user_id'] ] = (string) $row['enrolled_at'];
			}
		}
		return $out;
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
	 * 0.11.0: approved instructors (and co-instructors) of the course: the course author and the
	 * users Tutor links to it (user meta _tutor_instructor_course_id), each checked again with
	 * is_course_instructor(). Read only.
	 *
	 * @param int $course_id Course id.
	 * @return int[]
	 */
	public function instructor_ids( $course_id ) {
		$course_id = (int) $course_id;
		if ( $course_id <= 0 || ! $this->is_available() ) {
			return array();
		}
		global $wpdb;
		$ids   = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s", '_tutor_instructor_course_id', (string) $course_id ) ) );
		$ids[] = (int) get_post_field( 'post_author', $course_id );
		$out   = array();
		foreach ( array_unique( array_filter( $ids ) ) as $id ) {
			if ( $this->is_course_instructor( $id, $course_id ) ) {
				$out[] = (int) $id;
			}
		}
		return $out;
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
	 * 0.8.0: public address of a Tutor lesson, or '' when it is not a lesson.
	 *
	 * @param int $lesson_id Lesson id.
	 * @return string
	 */
	public function lesson_url( $lesson_id ) {
		$lesson_id = (int) $lesson_id;
		if ( $lesson_id <= 0 || ! $this->is_available() || get_post_type( $lesson_id ) !== tutor()->lesson_post_type ) {
			return '';
		}
		$url = get_permalink( $lesson_id );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * 0.8.1: title of a Tutor lesson, or '' when the post is not a Tutor lesson.
	 *
	 * @param int $lesson_id Lesson id.
	 * @return string
	 */
	public function lesson_title( $lesson_id ) {
		$lesson_id = (int) $lesson_id;
		if ( $lesson_id <= 0 || ! $this->is_available() || get_post_type( $lesson_id ) !== tutor()->lesson_post_type ) {
			return '';
		}
		return trim( wp_strip_all_tags( (string) get_the_title( $lesson_id ) ) );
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

	/* ---------------- 0.8.0: Home dashboard ---------------- */

	/**
	 * Tutor's learner dashboard address ('' when Tutor is not loaded).
	 *
	 * @param string $sub Sub-page such as 'enrolled-courses' ('' = dashboard home).
	 * @return string
	 */
	public function dashboard_url( $sub = '' ) {
		if ( ! $this->is_available() ) {
			return '';
		}
		try {
			$url = (string) tutor_utils()->tutor_dashboard_url( (string) $sub );
		} catch ( \Throwable $e ) {
			$this->log( 'tutor_dashboard_url failed: ' . $e->getMessage() );
			return '';
		}
		return $url;
	}

	/**
	 * Tutor's course catalogue ('' when Tutor is not loaded).
	 *
	 * @return string
	 */
	public function course_archive_url() {
		if ( ! $this->is_available() ) {
			return '';
		}
		try {
			return (string) tutor_utils()->course_archive_page_url();
		} catch ( \Throwable $e ) {
			$this->log( 'course_archive_page_url failed: ' . $e->getMessage() );
			return '';
		}
	}

	/**
	 * Is this request Tutor's learner dashboard home (no sub-page)?
	 *
	 * @return bool
	 */
	public function is_dashboard_home() {
		if ( ! $this->is_dashboard_page() ) {
			return false;
		}
		global $wp_query;
		$sub = ( $wp_query && isset( $wp_query->query_vars['tutor_dashboard_page'] ) ) ? (string) $wp_query->query_vars['tutor_dashboard_page'] : '';
		return '' === $sub || 'index' === $sub;
	}

	/**
	 * 0.8.1: any page of Tutor's frontend dashboard (Home, Courses, Discussions, Settings ...).
	 *
	 * @return bool
	 */
	public function is_dashboard_page() {
		if ( ! $this->is_available() || is_admin() ) {
			return false;
		}
		try {
			return (bool) tutor_utils()->is_dashboard_page();
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * 0.8.1: Tutor's "Brand Logo, Dark Mode" image is set (Tutor LMS > Settings > Design >
	 * Appearance > Brand Logo > Dark Mode). Tutor prints it in the dashboard sidebar.
	 *
	 * @return bool
	 */
	public function has_dark_brand_logo() {
		if ( ! $this->is_available() || ! function_exists( 'get_tutor_option' ) ) {
			return false;
		}
		try {
			$id = absint( get_tutor_option( 'brand_logo_dark', 0 ) );
		} catch ( \Throwable $e ) {
			return false;
		}
		return $id > 0 && wp_attachment_is_image( $id );
	}

	/**
	 * 0.8.2: Tutor's learner menu items as Tutor's sidebar prints them (tutor_dashboard_nav_ui_items(),
	 * permissions applied), each with its address resolved the way sidebar.php does it: the item's
	 * own 'url', else get_tutor_dashboard_page_permalink( key ), then Tutor's filter
	 * tutor_dashboard_menu_link.
	 *
	 * @return array key => array( 'title', 'url', 'icon', 'active_icon' ).
	 */
	public function dashboard_nav_items() {
		if ( ! $this->is_available() ) {
			return array();
		}
		try {
			$items = tutor_utils()->tutor_dashboard_nav_ui_items();
		} catch ( \Throwable $e ) {
			$this->log( 'tutor_dashboard_nav_ui_items failed: ' . $e->getMessage() );
			return array();
		}
		return $this->resolve_nav( (array) $items );
	}

	/**
	 * 0.8.4: Tutor's LEARNER menu items, also for an instructor or administrator (staff preview of
	 * the lesson page): Tutor's default_menus() (which runs tutor_student_dashboard_nav, where
	 * Tutor Pro adds its learner items) through the filters Tutor's learner view uses, without
	 * hidden items and without items that need a capability; addresses as dashboard_nav_items().
	 *
	 * @return array key => array( 'title', 'url', 'icon', 'active_icon' ).
	 */
	public function learner_nav_items() {
		if ( ! $this->is_available() || ! method_exists( tutor_utils(), 'default_menus' ) ) {
			return array();
		}
		try {
			$items = (array) apply_filters( 'tutor_dashboard/nav_items', tutor_utils()->default_menus() ); // Tutor's own filters.
			$items = (array) apply_filters( 'tutor_dashboard/nav_items_all', $items );
		} catch ( \Throwable $e ) {
			$this->log( 'default_menus failed: ' . $e->getMessage() );
			return array();
		}
		foreach ( $items as $key => $item ) {
			if ( is_array( $item ) && ( ( isset( $item['show_ui'] ) && ! $item['show_ui'] ) || isset( $item['auth_cap'] ) ) ) {
				unset( $items[ $key ] );
			}
		}
		return $this->resolve_nav( $items );
	}

	/**
	 * @param array $items Tutor menu items.
	 * @return array key => array( 'title', 'url', 'icon', 'active_icon' ).
	 */
	private function resolve_nav( array $items ) {
		$out = array();
		foreach ( $items as $key => $item ) {
			$key   = (string) $key;
			$title = is_array( $item ) ? (string) ( $item['title'] ?? '' ) : (string) $item;
			try {
				$url = is_array( $item ) && isset( $item['url'] ) ? (string) $item['url'] : (string) tutor_utils()->get_tutor_dashboard_page_permalink( $key );
			} catch ( \Throwable $e ) {
				$url = '';
			}
			$url         = (string) apply_filters( 'tutor_dashboard_menu_link', $url, $title ); // Tutor's own filter, as in its sidebar.
			$icon        = is_array( $item ) ? (string) ( $item['icon'] ?? '' ) : '';
			$out[ $key ] = array(
				'title'       => $title,
				'url'         => $url,
				'icon'        => $icon,
				'active_icon' => is_array( $item ) && isset( $item['active_icon'] ) ? (string) $item['active_icon'] : $icon,
			);
		}
		return $out;
	}

	/**
	 * 0.8.2: Tutor's dashboard page query var ('' on the dashboard home).
	 *
	 * @return string
	 */
	public function dashboard_slug() {
		global $wp_query;
		$slug = ( $wp_query && isset( $wp_query->query_vars['tutor_dashboard_page'] ) ) ? (string) $wp_query->query_vars['tutor_dashboard_page'] : '';
		return 'index' === $slug ? '' : $slug;
	}

	/**
	 * 0.8.2: the page title Tutor's dashboard.php computes (its screen-reader heading):
	 * TUTOR\Dashboard::get_page_meta_data() over 'index' plus the menu items; for a page that is
	 * not in the menu, its name from the address ('my-quiz-attempts' = 'My quiz attempts').
	 *
	 * @return string
	 */
	public function dashboard_page_title() {
		if ( ! $this->is_available() ) {
			return '';
		}
		global $wp_query;
		$slug = $this->dashboard_slug();
		$sub  = ( $wp_query && isset( $wp_query->query_vars['tutor_dashboard_sub_page'] ) ) ? (string) $wp_query->query_vars['tutor_dashboard_sub_page'] : '';
		try {
			$pages = array_merge( array( 'index' => array( 'title' => __( 'Dashboard', 'tangnest-thinking-quest' ) ) ), (array) tutor_utils()->tutor_dashboard_nav_ui_items() );
			if ( class_exists( '\TUTOR\Dashboard' ) && method_exists( '\TUTOR\Dashboard', 'get_page_meta_data' ) ) {
				$meta  = \TUTOR\Dashboard::get_page_meta_data( '' !== $slug ? $slug : 'index', $sub, $pages );
				$title = isset( $meta['page_data']['title'] ) ? (string) $meta['page_data']['title'] : '';
			} else {
				$key   = '' !== $slug ? $slug : 'index';
				$title = isset( $pages[ $key ]['title'] ) ? (string) $pages[ $key ]['title'] : '';
			}
		} catch ( \Throwable $e ) {
			$this->log( 'page title failed: ' . $e->getMessage() );
			return '';
		}
		$title = trim( wp_strip_all_tags( $title ) );
		if ( '' === $title && '' !== $slug ) {
			// A page Tutor does not list in its menu: its name from the address, as Tutor's own
			// sub-page titles (Dashboard::get_page_meta_data()).
			$title = ucfirst( trim( str_replace( array( '-', '_', '/' ), ' ', $slug ) ) );
		}
		return $title;
	}

	/**
	 * 0.8.2: Tutor's account page address (Profile, Settings), as its avatar menu used.
	 *
	 * @param string $page 'profile' or 'settings'.
	 * @return string
	 */
	public function account_url( $page ) {
		if ( ! $this->is_available() || ! class_exists( '\TUTOR\Dashboard' ) || ! method_exists( '\TUTOR\Dashboard', 'get_account_page_url' ) ) {
			return '';
		}
		try {
			return (string) \TUTOR\Dashboard::get_account_page_url( (string) $page );
		} catch ( \Throwable $e ) {
			$this->log( 'get_account_page_url failed: ' . $e->getMessage() );
			return '';
		}
	}

	/**
	 * 0.8.2: log out, back to Tutor's dashboard, exactly as Tutor's avatar menu
	 * (wp_logout_url() carries WordPress's own log-out nonce).
	 *
	 * @return string
	 */
	public function logout_url() {
		$back = $this->dashboard_url();
		return (string) wp_logout_url( '' !== $back ? $back : home_url( '/' ) );
	}

	/**
	 * 0.8.2: Tutor prints its sidebar logo only when the site header is not shown on the dashboard
	 * (Tutor option show_dashboard_site_header).
	 *
	 * @return bool
	 */
	public function shows_dashboard_site_header() {
		if ( ! $this->is_available() || ! function_exists( 'get_tutor_option' ) ) {
			return false;
		}
		try {
			return (bool) get_tutor_option( 'show_dashboard_site_header' );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * 0.8.2: the output of one Tutor template as a string (e.g. 'shared.brand-logo').
	 *
	 * @param string $name Template name with dots.
	 * @return string
	 */
	public function template_html( $name ) {
		ob_start();
		$this->load_template( $name );
		return (string) ob_get_clean();
	}

	/**
	 * 0.8.2: one of Tutor's icons (Tutor\Components\SvgIcon), '' when unavailable.
	 *
	 * @param string $name Tutor icon name.
	 * @param int    $size Pixels.
	 * @return string
	 */
	public function svg_icon( $name, $size ) {
		if ( '' === (string) $name || ! $this->is_available() || ! class_exists( '\Tutor\Components\SvgIcon' ) ) {
			return '';
		}
		try {
			ob_start();
			\Tutor\Components\SvgIcon::make()->name( (string) $name )->size( (int) $size )->render();
			return (string) ob_get_clean();
		} catch ( \Throwable $e ) {
			if ( ob_get_level() > 0 ) {
				ob_end_clean();
			}
			return '';
		}
	}

	/**
	 * Course ids with a completed enrolment, in Tutor's order (newest enrolment first).
	 *
	 * @param int $user_id User id.
	 * @return int[]
	 */
	public function enrolled_course_ids( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! $this->is_available() ) {
			return array();
		}
		try {
			$ids = (array) tutor_utils()->get_enrolled_courses_ids_by_user( $user_id );
		} catch ( \Throwable $e ) {
			$this->log( 'get_enrolled_courses_ids_by_user failed: ' . $e->getMessage() );
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	/**
	 * Published Tutor courses among the ids, in the order given (one query).
	 *
	 * @param int[] $ids Course ids.
	 * @return array<int, array{id: int, title: string, url: string}>
	 */
	public function published_courses( $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( ! $ids || ! $this->is_available() ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'        => tutor()->course_post_type,
				'post__in'         => $ids,
				'post_status'      => 'publish',
				'numberposts'      => count( $ids ),
				'orderby'          => 'post__in',
				'suppress_filters' => true,
				'no_found_rows'    => true,
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$url                    = get_permalink( $post );
			$out[ (int) $post->ID ] = array(
				'id'    => (int) $post->ID,
				'title' => (string) get_the_title( $post ),
				'url'   => is_string( $url ) ? $url : '',
			);
		}
		return $out;
	}

	/**
	 * Every published Tutor course (Settings list).
	 *
	 * @return array<int, string> id => title
	 */
	public function all_published_courses() {
		if ( ! $this->is_available() ) {
			return array();
		}
		$posts = get_posts(
			array(
				'post_type'        => tutor()->course_post_type,
				'post_status'      => 'publish',
				'numberposts'      => 500,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => true,
				'no_found_rows'    => true,
			)
		);
		$out = array();
		foreach ( $posts as $post ) {
			$out[ (int) $post->ID ] = (string) get_the_title( $post );
		}
		return $out;
	}

	/**
	 * Tutor's learner view (not the instructor view of an instructor or administrator).
	 *
	 * @return bool
	 */
	public function is_student_view() {
		if ( ! $this->is_available() || ! class_exists( '\TUTOR\User' ) || ! method_exists( '\TUTOR\User', 'is_student_view' ) ) {
			return false;
		}
		try {
			return (bool) \TUTOR\User::is_student_view();
		} catch ( \Throwable $e ) {
			$this->log( 'is_student_view failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Tutor's Kids mode for the current request.
	 *
	 * @return bool
	 */
	public function is_kids_mode() {
		if ( ! $this->is_available() ) {
			return false;
		}
		try {
			return method_exists( tutor_utils(), 'is_kids_mode' ) && (bool) tutor_utils()->is_kids_mode();
		} catch ( \Throwable $e ) {
			$this->log( 'is_kids_mode failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Tutor administrator or (approved) Tutor instructor.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function is_admin_or_instructor( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return false;
		}
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		if ( ! $this->is_available() || ! class_exists( '\TUTOR\User' ) ) {
			return false;
		}
		try {
			return (bool) \TUTOR\User::is_admin( $user_id ) || (bool) \TUTOR\User::is_instructor( $user_id );
		} catch ( \Throwable $e ) {
			$this->log( 'is_instructor failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Tutor's site Learning Mode option ('' when Tutor is not loaded).
	 *
	 * @return string
	 */
	public function site_learning_mode() {
		if ( ! $this->is_available() ) {
			return '';
		}
		try {
			return (string) tutor_utils()->get_option( 'learning_mode', 'modern' );
		} catch ( \Throwable $e ) {
			return '';
		}
	}

	/**
	 * The learner's stored learning mode in Tutor's preferences ('' = none stored). Read straight
	 * from the user meta, never through Tutor's merged defaults.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public function stored_learning_mood( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return '';
		}
		$prefs = get_user_meta( $user_id, self::PREFERENCES_META, true );
		return ( is_array( $prefs ) && isset( $prefs['learning_mood'] ) && is_string( $prefs['learning_mood'] ) ) ? $prefs['learning_mood'] : '';
	}

	/**
	 * Inside Tutor's own "save preferences" request (its nonce is checked by Tutor before the
	 * preferences are saved): the learning mode sent, or '' when none was sent.
	 *
	 * @return string 'modern', 'kids' or ''.
	 */
	public function posted_learning_mood() {
		if ( ! $this->is_preference_save_request() ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Tutor checks its nonce before it saves.
		$value = isset( $_POST['learning_mood'] ) ? sanitize_key( wp_unslash( $_POST['learning_mood'] ) ) : '';
		return in_array( $value, array( 'modern', 'kids' ), true ) ? $value : '';
	}

	/**
	 * Tutor's AJAX action that saves the learner preferences.
	 *
	 * @return bool
	 */
	public function is_preference_save_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- read only; Tutor checks its nonce.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		return wp_doing_ajax() && 'tutor_save_user_preferences' === $action;
	}

	/**
	 * Tutor's own course progress for the learner (0-100).
	 *
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 * @return int
	 */
	public function course_progress( $course_id, $user_id ) {
		if ( (int) $course_id <= 0 || (int) $user_id <= 0 || ! $this->is_available() ) {
			return 0;
		}
		try {
			$value = tutor_utils()->get_course_completed_percent( (int) $course_id, (int) $user_id );
		} catch ( \Throwable $e ) {
			$this->log( 'get_course_completed_percent failed: ' . $e->getMessage() );
			return 0;
		}
		return max( 0, min( 100, (int) str_replace( ',', '', (string) $value ) ) );
	}

	/**
	 * Tutor's course completion record.
	 *
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 * @return bool
	 */
	public function is_course_completed( $course_id, $user_id ) {
		if ( (int) $course_id <= 0 || (int) $user_id <= 0 || ! $this->is_available() ) {
			return false;
		}
		try {
			return (bool) tutor_utils()->is_completed_course( (int) $course_id, (int) $user_id );
		} catch ( \Throwable $e ) {
			$this->log( 'is_completed_course failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * The course's topics and items in Tutor's order, with the learner's state, and the next
	 * unfinished item. Our own rule, because Tutor's get_course_first_lesson() counts only
	 * completed lessons and attempted quizzes, so a submitted assignment would keep the learner
	 * on the same item:
	 * - lesson: done when Tutor marked it complete;
	 * - quiz: done when an attempt has ended (not "attempt_started"), as Tutor's course progress;
	 * - assignment: done when submitted (comment status "submitted", not "submitting").
	 * Other content types (Zoom, Meet, Pro) are skipped. Four queries at most.
	 *
	 * @param int $course_id Course id.
	 * @param int $user_id   User id.
	 * @return array{topics: array, total: int, done: int, next: array|null}
	 */
	public function course_outline( $course_id, $user_id ) {
		global $wpdb;
		$out = array(
			'topics' => array(),
			'total'  => 0,
			'done'   => 0,
			'next'   => null,
		);
		if ( ! $this->is_course( $course_id ) || (int) $user_id <= 0 ) {
			return $out;
		}
		// tutor() is a Config object with __get() but no __isset(): read the values directly.
		$config = tutor();
		$lesson = (string) $config->lesson_post_type;
		$quiz   = (string) $config->quiz_post_type;
		$assign = (string) $config->assignment_post_type;
		$topic  = (string) $config->topics_post_type;
		$quiz   = '' !== $quiz ? $quiz : 'tutor_quiz';
		$assign = '' !== $assign ? $assign : 'tutor_assignments';
		$topic  = '' !== $topic ? $topic : 'topics';
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT t.ID AS topic_id, t.post_title AS topic_title, i.ID AS item_id, i.post_title AS item_title, i.post_type AS item_type
				FROM {$wpdb->posts} t
				LEFT JOIN {$wpdb->posts} i ON i.post_parent = t.ID AND i.post_status = 'publish' AND i.post_type IN (%s, %s, %s)
				WHERE t.post_parent = %d AND t.post_type = %s AND t.post_status = 'publish'
				ORDER BY t.menu_order ASC, t.ID ASC, i.menu_order ASC, i.ID ASC",
				$lesson,
				$quiz,
				$assign,
				(int) $course_id,
				$topic
			),
			ARRAY_A
		);
		$quizzes = array();
		$assigns = array();
		foreach ( (array) $rows as $row ) {
			if ( $quiz === $row['item_type'] ) {
				$quizzes[] = (int) $row['item_id'];
			} elseif ( $assign === $row['item_type'] ) {
				$assigns[] = (int) $row['item_id'];
			}
		}
		$quiz_done   = array();
		$assign_done = array();
		if ( $quizzes ) {
			$table = isset( $wpdb->tutor_quiz_attempts ) ? $wpdb->tutor_quiz_attempts : $wpdb->prefix . 'tutor_quiz_attempts';
			$in    = implode( ',', array_fill( 0, count( $quizzes ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders built above.
			$ids       = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT quiz_id FROM {$table} WHERE user_id = %d AND attempt_status != %s AND quiz_id IN ({$in})", array_merge( array( (int) $user_id, 'attempt_started' ), $quizzes ) ) );
			$quiz_done = array_flip( array_map( 'intval', (array) $ids ) );
		}
		if ( $assigns ) {
			$in = implode( ',', array_fill( 0, count( $assigns ), '%d' ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders built above.
			$ids         = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT comment_post_ID FROM {$wpdb->comments} WHERE comment_type = %s AND comment_approved = %s AND user_id = %d AND comment_post_ID IN ({$in})", array_merge( array( 'tutor_assignment', 'submitted', (int) $user_id ), $assigns ) ) );
			$assign_done = array_flip( array_map( 'intval', (array) $ids ) );
		}
		$topics = array();
		foreach ( (array) $rows as $row ) {
			$tid = (int) $row['topic_id'];
			if ( ! isset( $topics[ $tid ] ) ) {
				$topics[ $tid ] = array(
					'id'    => $tid,
					'title' => (string) $row['topic_title'],
					'items' => array(),
				);
			}
			if ( empty( $row['item_id'] ) ) {
				continue;
			}
			$id   = (int) $row['item_id'];
			$type = (string) $row['item_type'];
			if ( $lesson === $type ) {
				$done = $this->is_lesson_completed( $id, $user_id );
				$kind = 'lesson';
			} elseif ( $quiz === $type ) {
				$done = isset( $quiz_done[ $id ] );
				$kind = 'quiz';
			} else {
				$done = isset( $assign_done[ $id ] );
				$kind = 'assignment';
			}
			$item                       = array(
				'id'    => $id,
				'title' => (string) $row['item_title'],
				'kind'  => $kind,
				'done'  => (bool) $done,
				'url'   => (string) get_permalink( $id ),
			);
			$topics[ $tid ]['items'][]  = $item;
			$out['total']++;
			if ( $done ) {
				$out['done']++;
			} elseif ( null === $out['next'] ) {
				$out['next'] = $item;
			}
		}
		$out['topics'] = array_values( $topics );
		return $out;
	}

	/**
	 * Loads one of Tutor's own templates (for our dashboard template).
	 *
	 * @param string $name Template name with dots, as Tutor's tutor_load_template().
	 * @param array  $vars Variables.
	 */
	public function load_template( $name, $vars = array() ) {
		if ( ! $this->is_available() || ! function_exists( 'tutor_load_template' ) ) {
			return;
		}
		try {
			tutor_load_template( (string) $name, (array) $vars );
		} catch ( \Throwable $e ) {
			$this->log( 'tutor_load_template failed: ' . $e->getMessage() );
		}
	}

	/**
	 * Tutor's pending instructor application (Tutor's dashboard shows an alert for it).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function has_pending_instructor_application( $user_id ) {
		if ( (int) $user_id <= 0 || ! $this->is_available() || ! class_exists( '\TUTOR\User' ) || ! method_exists( '\TUTOR\User', 'has_pending_instructor_application' ) ) {
			return false;
		}
		try {
			return (bool) \TUTOR\User::has_pending_instructor_application( (int) $user_id );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * 0.9.0: Tutor's Question & Answer page of the dashboard (the teacher's "Discussions"), or ''.
	 *
	 * @return string
	 */
	public function discussions_url() {
		return $this->dashboard_url( 'question-answer' );
	}

	/**
	 * 0.9.0: a course's title, or '' when it is not a course.
	 *
	 * @param int $course_id Course id.
	 * @return string
	 */
	public function course_title( $course_id ) {
		if ( ! $this->is_course( $course_id ) ) {
			return '';
		}
		return wp_strip_all_tags( (string) get_the_title( (int) $course_id ) );
	}

	/**
	 * 0.9.0: adds a callback to the filter Tutor 4.2.5 runs on the instructor items of its
	 * dashboard menu (instructor_menus(), merged into the learner list afterwards).
	 *
	 * @param callable $callback Receives and returns the item array.
	 * @param int      $priority Priority.
	 */
	public function on_instructor_nav( $callback, $priority = 99 ) {
		add_filter( 'tutor_dashboard/instructor_nav_items', $callback, (int) $priority );
	}

	/* ---------------- 0.9.1: staff dashboard ---------------- */

	/**
	 * 0.9.1: Tutor's INSTRUCTOR menu items, as Tutor's instructor view builds them:
	 * instructor_menus() through 'tutor_dashboard/instructor_nav_items' and
	 * 'tutor_dashboard/nav_items_all', without hidden items, without items whose capability the
	 * current user lacks (administrators keep them, as in Tutor) and without the 0.9.0
	 * "Thinking Quest" item; addresses as dashboard_nav_items().
	 *
	 * @return array key => array( 'title', 'url', 'icon', 'active_icon' ).
	 */
	public function instructor_nav_items() {
		if ( ! $this->is_available() || ! method_exists( tutor_utils(), 'instructor_menus' ) ) {
			return array();
		}
		try {
			$items = (array) apply_filters( 'tutor_dashboard/instructor_nav_items', tutor_utils()->instructor_menus() ); // Tutor's own filters.
			$items = (array) apply_filters( 'tutor_dashboard/nav_items_all', $items );
			$admin = class_exists( '\TUTOR\User' ) && method_exists( '\TUTOR\User', 'is_admin' ) ? (bool) \TUTOR\User::is_admin() : current_user_can( 'manage_options' );
		} catch ( \Throwable $e ) {
			$this->log( 'instructor_menus failed: ' . $e->getMessage() );
			return array();
		}
		unset( $items['tq-teacher-workspace'] );
		foreach ( $items as $key => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			if ( ( isset( $item['show_ui'] ) && ! $item['show_ui'] ) || ( isset( $item['auth_cap'] ) && ! $admin && ! current_user_can( (string) $item['auth_cap'] ) ) ) {
				unset( $items[ $key ] );
			}
		}
		return $this->resolve_nav( $items );
	}

	/**
	 * 0.9.1: Tutor's instructor view mode for the current user (Tutor 4: the user's own choice,
	 * instructor by default for administrators and instructors).
	 *
	 * @return bool
	 */
	public function is_instructor_view() {
		if ( ! $this->is_available() || ! class_exists( '\TUTOR\User' ) ) {
			return false;
		}
		try {
			if ( method_exists( '\TUTOR\User', 'is_instructor_view' ) ) {
				return (bool) \TUTOR\User::is_instructor_view();
			}
			return method_exists( '\TUTOR\User', 'is_student_view' ) && ! \TUTOR\User::is_student_view();
		} catch ( \Throwable $e ) {
			$this->log( 'is_instructor_view failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * 0.9.1: what Tutor's "switch to learner view" needs: its AJAX action (registered by Tutor 4
	 * as wp_ajax_tutor_switch_profile) with Tutor's nonce, posted with current_mode=instructor.
	 *
	 * @return array{url: string, action: string, field: string, value: string}|null
	 */
	public function switch_view_request() {
		if ( ! $this->is_available() || ! has_action( 'wp_ajax_tutor_switch_profile' ) ) {
			return null;
		}
		$nonce = $this->ajax_nonce();
		if ( ! $nonce ) {
			return null;
		}
		return array(
			'url'    => admin_url( 'admin-ajax.php' ),
			'action' => 'tutor_switch_profile',
			'field'  => $nonce['field'],
			'value'  => $nonce['value'],
		);
	}

	/**
	 * 0.9.1: adds a callback to WordPress's login_redirect filter (wp-login.php only: Tutor's
	 * own AJAX login does not run it).
	 *
	 * @param callable $callback Receives ( $redirect_to, $requested, $user ).
	 */
	public function on_login_redirect( $callback ) {
		add_filter( 'login_redirect', $callback, 100, 3 );
	}

	/* ---------------- 0.9.3: every instructor, Courses page ---------------- */

	/**
	 * 0.9.3: Tutor's APPROVED instructor (status "approved"; pending applicants are not).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function is_approved_instructor( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! $this->is_available() || ! class_exists( '\TUTOR\User' ) || ! method_exists( '\TUTOR\User', 'is_instructor' ) ) {
			return false;
		}
		try {
			return (bool) \TUTOR\User::is_instructor( $user_id, true );
		} catch ( \Throwable $e ) {
			$this->log( 'is_instructor failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * 0.9.3: a site administrator (manage_options, or Tutor's administrator).
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function is_site_admin( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return false;
		}
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		if ( ! $this->is_available() || ! class_exists( '\TUTOR\User' ) || ! method_exists( '\TUTOR\User', 'is_admin' ) ) {
			return false;
		}
		try {
			return (bool) \TUTOR\User::is_admin( $user_id );
		} catch ( \Throwable $e ) {
			$this->log( 'is_admin failed: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * 0.9.3: the course's own featured image address, or '' when it has none (Tutor's
	 * placeholder picture is not used).
	 *
	 * @param int $course_id Course id.
	 * @return string
	 */
	public function course_thumbnail_url( $course_id ) {
		$course_id = (int) $course_id;
		if ( $course_id <= 0 || ! has_post_thumbnail( $course_id ) ) {
			return '';
		}
		$url = get_the_post_thumbnail_url( $course_id, 'large' );
		return is_string( $url ) ? $url : '';
	}

	/**
	 * 0.9.3: Tutor's next lesson for the current user (the address Tutor's own course card uses),
	 * else the course page.
	 *
	 * @param int $course_id Course id.
	 * @return string
	 */
	public function course_continue_url( $course_id ) {
		$course_id = (int) $course_id;
		if ( ! $this->is_course( $course_id ) ) {
			return '';
		}
		try {
			$url = tutor_utils()->get_course_first_lesson( $course_id );
		} catch ( \Throwable $e ) {
			$this->log( 'get_course_first_lesson failed: ' . $e->getMessage() );
			$url = '';
		}
		if ( ! is_string( $url ) || '' === $url ) {
			$url = get_permalink( $course_id );
		}
		return is_string( $url ) ? $url : '';
	}

	/**
	 * 0.9.3: a query of published courses among the ids, in that order (the Student demo's
	 * Courses list).
	 *
	 * @param int[] $ids Course ids.
	 * @return \WP_Query|null
	 */
	public function courses_query( $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
		if ( ! $ids || ! $this->is_available() || ! class_exists( '\WP_Query' ) ) {
			return null;
		}
		return new \WP_Query(
			array(
				'post_type'      => tutor()->course_post_type,
				'post__in'       => $ids,
				'post_status'    => 'publish',
				'posts_per_page' => count( $ids ),
				'orderby'        => 'post__in',
			)
		);
	}

	/* ---------------- 0.10.0: live classes (Tutor Pro Google Meet mirror) ---------------- */

	/** Tutor Pro's Google Meet post type (TutorPro\GoogleMeet\Models\EventsModel::POST_TYPE). */
	const MEET_POST_TYPE = 'tutor-google-meet';

	/** Tutor Pro's meta keys for a Google Meet event, in the order Tutor Pro writes them. */
	const MEET_META_START   = 'tutor-google-meet-start-datetime';
	const MEET_META_END     = 'tutor-google-meet-end-datetime';
	const MEET_META_DETAILS = 'tutor-google-meet-event-details';
	const MEET_META_LINK    = 'tutor-google-meet-link';

	/**
	 * True when Tutor Pro's Google Meet add-on is on: only then does Tutor's Calendar list
	 * meet posts (TUTOR_PRO_C\Tutor_Calendar::get_calendar_materials checks the same).
	 * Nothing here talks to Google.
	 *
	 * @return bool
	 */
	public function meet_addon_enabled() {
		$class = '\TutorPro\GoogleMeet\Validator\Validator';
		if ( ! $this->is_available() || ! class_exists( $class ) || ! method_exists( $class, 'is_addon_enabled' ) ) {
			return false;
		}
		try {
			return (bool) call_user_func( array( $class, 'is_addon_enabled' ) );
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * Next curriculum order under a course or topic (tutor_utils()->get_next_course_content_order_id).
	 *
	 * @param int $parent_id Course or topic id.
	 * @return int
	 */
	public function next_content_order( $parent_id ) {
		if ( ! $this->is_available() || ! method_exists( tutor_utils(), 'get_next_course_content_order_id' ) ) {
			return 0;
		}
		return (int) tutor_utils()->get_next_course_content_order_id( (int) $parent_id );
	}

	/**
	 * @param string $message Message.
	 */
	private function log( $message ) {
		error_log( '[Tangnest Thinking Quest] Tutor LMS: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
