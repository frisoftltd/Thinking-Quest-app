<?php
/**
 * 0.9.0: the teacher workspace shell on the chapter's lesson page.
 *
 * For a course instructor, or an administrator with private access, who opens the lesson with
 * ?tq_view=teacher while the "New Home dashboard" setting is on and schema 14 is in place
 * (ChapterShortcode decides). The same navy menu as the learner shell (lesson-shell.css draws
 * .tq-ls), with the teacher's groups: Classroom, Assessment, Communication. "Soon" entries are
 * not links and are not in the Tab order.
 * The slim bar: "Chapter workspace" and the course name, the Learner / Teacher switch and the
 * chapter picker (no mail icon). Every value is escaped here; icons are our own line drawings.
 *
 * 0.9.1: one grouped menu (Domain\MenuRules::teacher()) for the chapter view and for Tutor's
 * dashboard pages (Integration\TutorDashboard): Classroom, Assessment, Communication, a
 * collapsible "Course tools" group with Tutor's instructor items, and Account. The phone bar
 * has its own markup (current entry marked on Tutor pages); "More" stays a plain button.
 *
 * 0.9.3: the Learner / Teacher switch of the slim bar becomes one "Student demo" link (the 0.8.4
 * preview). Entries of kind 'disabled' (an instructor without a chapter to review) are dimmed
 * spans with aria-disabled="true", outside the Tab order.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Teacher;

use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Frontend\Home\DashboardChrome;
use Tangnest\ThinkingQuest\Frontend\LearnerMenu;
use Tangnest\ThinkingQuest\Frontend\NotificationBell;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TeacherShell {

	/** Original line drawings (24 x 24, stroke, currentColor). */
	const ICONS = array(
		'overview'  => 'M4 4h7v7H4z M13 4h7v4h-7z M13 10h7v10h-7z M4 13h7v7H4z',
		'learners'  => 'M9 4a3.5 3.5 0 1 0 0 7 3.5 3.5 0 1 0 0-7 M2.5 20c1-3.6 3.5-5.4 6.5-5.4s5.5 1.8 6.5 5.4 M16 5a3 3 0 0 1 0 6 M18 14.8c1.8.6 3 2.4 3.5 5.2',
		'activity'  => 'M6 3h9l4 4v14H6z M15 3v4h4 M9 12h7 M9 16h5',
		'project'   => 'M3 7h7l2 2h9v11H3z M3 7V5h6l2 2',
		'exam'      => 'M5 3h14v18H5z M9 8h6 M9 12h6 M9 16h3',
		'badge'     => 'M12 3a6 6 0 1 0 0 12 6 6 0 1 0 0-12 M8.6 13.8L7 21l5-2.8 5 2.8-1.6-7.2',
		'message'   => 'M4 5h16v11H9l-5 4z M8 9.5h8 M8 12.5h5',
		'report'    => 'M4 20V10 M10 20V4 M16 20v-7 M21 20H3',
		'discuss'   => 'M3 5h12v8H8l-5 4z M17 9h4v9l-3-2.5h-6v-2.5',
		'switch'    => 'M4 8h13l-3-3 M20 16H7l3 3',
		'stats'     => 'M4 20h16 M7 17v-5 M12 17V7 M17 17v-8',
		'chevron'   => 'M6 9l6 6 6-6',
		'more'      => 'M5 12h.01 M12 12h.01 M19 12h.01',
		'eye'       => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z M12 9a3 3 0 1 0 0 6 3 3 0 1 0 0-6',
		'back'      => 'M15 18l-6-6 6-6',
	);

	/**
	 * A line icon.
	 *
	 * @param string $name Icon name.
	 * @param int    $size Pixels.
	 * @return string
	 */
	public static function icon( $name, $size = 24 ) {
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return '';
		}
		$size = (int) $size;
		return '<svg class="tq-nav-icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . esc_attr( self::ICONS[ $name ] ) . '"/></svg>';
	}

	/**
	 * 0.9.1: the menu labels for Domain\MenuRules::teacher().
	 *
	 * @return array<string, string>
	 */
	public static function labels() {
		return array(
			'overview'   => __( 'Class overview', 'tangnest-thinking-quest' ),
			'learners'   => __( 'My learners', 'tangnest-thinking-quest' ),
			'activities' => __( 'Activities', 'tangnest-thinking-quest' ),
			'projects'   => __( 'My projects', 'tangnest-thinking-quest' ),
			'exams'      => __( 'Examinations', 'tangnest-thinking-quest' ),
			'badges'     => __( 'Thinking badges', 'tangnest-thinking-quest' ),
			'messages'   => __( 'Messages', 'tangnest-thinking-quest' ),
			'discussions' => __( 'Discussions', 'tangnest-thinking-quest' ), // 0.11.0
			'reports'    => __( 'Progress reports', 'tangnest-thinking-quest' ),
			'live'       => __( 'Live Classes', 'tangnest-thinking-quest' ),
			'profile'    => __( 'Profile', 'tangnest-thinking-quest' ),
			'settings'   => __( 'Settings', 'tangnest-thinking-quest' ),
			'switch'     => __( 'Switch to learner view', 'tangnest-thinking-quest' ),
			'tutor_home' => __( 'Tutor statistics', 'tangnest-thinking-quest' ),
			'logout'     => __( 'Log out', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * 0.9.3: the "Student demo" link of a slim bar (teacher side) or "Back to teacher view" (in
	 * the demo). Optional data attributes carry Tutor's view switch (Tutor's learner view).
	 *
	 * @param string $url    Address.
	 * @param bool   $back   "Back to teacher view" instead of "Student demo".
	 * @param array  $switch Tutor's switch request (url, action, field, value) or empty.
	 * @return string
	 */
	public static function demo_link( $url, $back = false, array $switch = array() ) {
		$h = '<a class="tq-demo-btn' . ( $back ? ' tq-demo-btn--back' : '' ) . '" href="' . esc_url( (string) $url ) . '"' . ( $back ? ' data-tq-demo-back' : ' data-tq-demo' );
		if ( $switch && ! empty( $switch['url'] ) ) {
			$h .= ' data-tq-switch-view data-tq-mode="student" data-tq-ajax="' . esc_url( (string) $switch['url'] ) . '"'
				. ' data-tq-action="' . esc_attr( isset( $switch['action'] ) ? (string) $switch['action'] : '' ) . '"'
				. ' data-tq-field="' . esc_attr( isset( $switch['field'] ) ? (string) $switch['field'] : '' ) . '"'
				. ' data-tq-nonce="' . esc_attr( isset( $switch['value'] ) ? (string) $switch['value'] : '' ) . '"';
		}
		return $h . '>' . self::icon( $back ? 'back' : 'eye', 18 ) . '<span>' . esc_html( $back ? __( 'Back to teacher view', 'tangnest-thinking-quest' ) : __( 'Student demo', 'tangnest-thinking-quest' ) ) . '</span></a>';
	}

	/**
	 * @return array<string, string>
	 */
	public static function groups() {
		return array(
			'classroom'     => __( 'Classroom', 'tangnest-thinking-quest' ),
			'assessment'    => __( 'Assessment', 'tangnest-thinking-quest' ),
			'communication' => __( 'Communication', 'tangnest-thinking-quest' ),
			'tools'         => __( 'Course tools', 'tangnest-thinking-quest' ),
			'account'       => __( 'Account', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * The icon HTML for an entry: the caller's for Tutor items ('svg' already set), ours
	 * otherwise (TeacherShell::ICONS, then DashboardChrome::ICONS).
	 *
	 * @param array $e    Entry.
	 * @param int   $size Pixels.
	 * @return string
	 */
	public static function entry_icon( array $e, $size ) {
		if ( isset( $e['svg'] ) && is_string( $e['svg'] ) && '' !== $e['svg'] ) {
			return $e['svg'];
		}
		$name = isset( $e['icon'] ) ? (string) $e['icon'] : '';
		$svg  = self::icon( $name, $size );
		return '' !== $svg ? $svg : DashboardChrome::icon( $name, $size );
	}

	/**
	 * The menu block: side menu and phone bar (chapter view: workspace.js moves it to <body>;
	 * Tutor pages: printed in place of Tutor's sidebar).
	 *
	 * @param array $t {
	 *     @type string $id         Unique id part (chapter id, or 'dash').
	 *     @type array  $groups     MenuRules::teacher() groups; entries may carry 'svg' and 'current'.
	 *     @type array  $phone      MenuRules::teacher_phone() (entries may carry 'svg' / 'current').
	 *     @type string $context    'chapter' or 'tutor'.
	 *     @type bool   $tools_open Course tools open by default.
	 *     @type array  $switch     Tutor's switch request (url, action, field, value) or empty.
	 *     @type string $name       Teacher's name.
	 *     @type string $initials   Initials.
	 *     @type string $back_url   Site address.
	 * }
	 */
	public function render( array $t ) {
		echo $this->markup( $t ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup().
	}

	/**
	 * @param array $t As render().
	 * @return string
	 */
	public function markup( array $t ) {
		$id      = sanitize_html_class( (string) $t['id'] );
		$context = isset( $t['context'] ) && 'tutor' === $t['context'] ? 'tutor' : 'chapter';
		$soon    = __( 'Soon', 'tangnest-thinking-quest' );
		$titles  = self::groups();
		$switch  = isset( $t['switch'] ) && is_array( $t['switch'] ) ? $t['switch'] : array();
		$h       = '<div class="tq-chapter tq-shell tq-shell--ls tq-shell--teacher" data-tq-shell data-tq-staff="' . esc_attr( $context ) . '">';
		$h      .= '<div class="tq-ls tq-ls--side tq-ls--teacher"><div class="tutor-dashboard-sidebar tq-side tq-ts-side" data-tq-side>';
		$h      .= '<p class="tutor-dashboard-sidebar-logo tq-ts-logo"><span class="tutor-brand-logo tq-dash-brand">' . LearnerMenu::logo_mark() . '<span><span class="tq-dash-brand__name">Tangnest</span><span class="tq-dash-brand__sub">' . esc_html__( 'Teacher workspace', 'tangnest-thinking-quest' ) . '</span></span></span></p>';
		$h      .= '<nav class="tutor-dashboard-sidebar-nav" aria-label="' . esc_attr__( 'Teacher menu', 'tangnest-thinking-quest' ) . '" data-tq-side-nav>';
		foreach ( (array) $t['groups'] as $group ) {
			$key     = sanitize_html_class( (string) $group['key'] );
			$entries = (array) $group['entries'];
			if ( ! $entries || ! isset( $titles[ $group['key'] ] ) ) {
				continue;
			}
			$cap   = 'tq-ts-' . $id . '-' . $key;
			$items = '';
			$cur   = false;
			foreach ( $entries as $e ) {
				$items .= $this->side_item( $e, $soon, $context, $switch );
				$cur    = $cur || ! empty( $e['current'] );
			}
			if ( 'tools' === $group['key'] ) {
				$open = $cur || ! empty( $t['tools_open'] );
				$list = $cap . '-list';
				$h   .= '<div class="tq-ts-tools" data-tq-tools' . ( $cur ? ' data-tq-tools-current' : '' ) . '>';
				$h   .= '<p class="tq-ts-cap tq-ts-cap--tools" id="' . esc_attr( $cap ) . '"><button type="button" class="tq-ts-toggle" aria-expanded="' . ( $open ? 'true' : 'false' ) . '" aria-controls="' . esc_attr( $list ) . '" data-tq-tools-toggle>'
					. '<span>' . esc_html( $titles['tools'] ) . '</span>' . self::icon( 'chevron', 16 ) . '</button></p>';
				$h   .= '<ul id="' . esc_attr( $list ) . '" aria-labelledby="' . esc_attr( $cap ) . '"' . ( $open ? '' : ' hidden' ) . '>' . $items . '</ul></div>';
				continue;
			}
			$h .= '<p class="tq-ts-cap" id="' . esc_attr( $cap ) . '">' . esc_html( $titles[ $group['key'] ] ) . '</p>';
			$h .= '<ul aria-labelledby="' . esc_attr( $cap ) . '"' . ( 'account' === $group['key'] ? ' class="tq-nav-account"' : '' ) . '>' . $items . '</ul>';
		}
		$h .= '</nav>';
		$h .= '<div class="tq-ts-foot">';
		if ( '' !== (string) $t['initials'] ) {
			$h .= '<span class="tq-ts-disc" aria-hidden="true">' . esc_html( (string) $t['initials'] ) . '</span>';
		}
		$h .= '<span class="tq-ts-who"><b>' . esc_html( (string) $t['name'] ) . '</b><small>' . esc_html__( 'Teacher', 'tangnest-thinking-quest' ) . '</small></span></div>';
		$h .= '</div></div>';
		$h .= '<div class="tq-ls tq-ls--phone tq-ls--teacher">' . $this->phone( $t, $id, $context, $soon, $switch ) . '</div>';
		return $h . '</div>';
	}

	/**
	 * The phone bar and its More list (a plain button and list: workspace.js on the chapter
	 * view, staff.js on Tutor pages).
	 *
	 * @param array  $t       render() data.
	 * @param string $id      Id part.
	 * @param string $context Context.
	 * @param string $soon    "Soon".
	 * @param array  $switch  Switch request.
	 * @return string
	 */
	private function phone( array $t, $id, $context, $soon, array $switch ) {
		$ph   = isset( $t['phone'] ) && is_array( $t['phone'] ) ? $t['phone'] : array();
		$list = 'tq-ls-more-t' . $id;
		$h    = '<div class="tutor-dashboard-nav-mobile tq-phone tq-ls-phone" role="navigation" aria-label="' . esc_attr__( 'Teacher menu', 'tangnest-thinking-quest' ) . '"><ul class="tutor-dashboard-nav-mobile-list">';
		foreach ( isset( $ph['bar'] ) ? (array) $ph['bar'] : array() as $e ) {
			$cur = ! empty( $e['current'] );
			$h  .= '<li><a class="' . ( $cur ? 'active' : '' ) . '"' . $this->link_attrs( $e, $context, $switch ) . ( $cur ? ' aria-current="page"' : '' ) . '>'
				. '<span class="tutor-dashboard-nav-mobile-icon">' . self::entry_icon( $e, 20 ) . '</span>'
				. '<span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . esc_html( (string) $e['title'] ) . '</span>' . DashboardChrome::count_badge( $e ) . '</a></li>';
		}
		$h .= '<li class="tq-ls-more">'
			. '<button type="button" data-tq-more aria-controls="' . esc_attr( $list ) . '" aria-expanded="false" aria-haspopup="true">'
			. '<span class="tutor-dashboard-nav-mobile-icon">' . self::icon( 'more', 20 ) . '</span>'
			. '<span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . esc_html__( 'More', 'tangnest-thinking-quest' ) . '</span></button>'
			. '<div id="' . esc_attr( $list ) . '" class="tutor-popover tutor-dashboard-nav-mobile-more-popover" role="menu" aria-label="' . esc_attr__( 'More', 'tangnest-thinking-quest' ) . '" data-tq-more-list hidden><ul role="none">';
		foreach ( isset( $ph['more'] ) ? (array) $ph['more'] : array() as $e ) {
			$h .= $this->more_item( $e, $soon, $context, $switch );
		}
		if ( ! empty( $ph['account'] ) ) {
			$h .= '<li class="tq-nav-divider" role="separator"></li>';
			foreach ( (array) $ph['account'] as $e ) {
				$h .= $this->more_item( $e, $soon, $context, $switch );
			}
		}
		$h .= '<li class="tutor-dashboard-nav-mobile-more-back" role="none"><a role="menuitem" href="' . esc_url( (string) $t['back_url'] ) . '"' . ( 'chapter' === $context ? ' data-tq-leave' : '' ) . '>'
			. '<span class="tutor-tiny">' . esc_html__( 'Back to Site', 'tangnest-thinking-quest' ) . '</span></a></li>';
		return $h . '</ul></div></li></ul></div>';
	}

	/**
	 * href and data attributes of a link. Chapter view: #tq-... opens a screen (data-tq-nav),
	 * other links leave the page (data-tq-leave). The switch carries Tutor's request.
	 *
	 * @param array  $e       Entry.
	 * @param string $context Context.
	 * @param array  $switch  Switch request.
	 * @return string
	 */
	private function link_attrs( array $e, $context, array $switch ) {
		$url = (string) $e['url'];
		$out = ' href="' . esc_url( $url ) . '"';
		if ( 'switch' === $e['kind'] ) {
			$out .= ' data-tq-switch-view data-tq-ajax="' . esc_url( isset( $switch['url'] ) ? (string) $switch['url'] : '' ) . '"'
				. ' data-tq-action="' . esc_attr( isset( $switch['action'] ) ? (string) $switch['action'] : '' ) . '"'
				. ' data-tq-field="' . esc_attr( isset( $switch['field'] ) ? (string) $switch['field'] : '' ) . '"'
				. ' data-tq-nonce="' . esc_attr( isset( $switch['value'] ) ? (string) $switch['value'] : '' ) . '"';
		} elseif ( 0 === strpos( $url, '#tq-' ) ) {
			$out .= ' data-tq-nav="' . esc_attr( substr( $url, 4 ) ) . '"';
		} elseif ( 'chapter' === $context ) {
			$out .= ' data-tq-leave';
		}
		if ( 'logout' === $e['key'] ) {
			$out .= ' data-no-instant';
		}
		return $out;
	}

	/**
	 * @param array  $e       Entry.
	 * @param string $soon    "Soon".
	 * @param string $context Context.
	 * @param array  $switch  Switch request.
	 * @return string
	 */
	private function side_item( array $e, $soon, $context, array $switch ) {
		$key = sanitize_html_class( (string) $e['key'] );
		$svg = self::entry_icon( $e, 24 );
		if ( 'disabled' === $e['kind'] ) {
			return '<li class="tq-ts-item-' . $key . ' tq-nav-off-item"><span class="tq-nav-off" aria-disabled="true">' . $svg
				. '<span class="tq-nav-off__name">' . esc_html( (string) $e['title'] ) . '</span></span></li>';
		}
		if ( 'soon' === $e['kind'] ) {
			return '<li class="tq-ts-item-' . $key . ' tq-nav-soon-item"><span class="tq-nav-soon" aria-disabled="true">' . $svg
				. '<span class="tq-nav-soon__name">' . esc_html( (string) $e['title'] ) . '</span>'
				. '<span class="tq-nav-soon__tag"><span class="tq-dash-sr">, </span>' . esc_html( $soon ) . '</span></span></li>';
		}
		$cur = ! empty( $e['current'] );
		return '<li class="tq-ts-item-' . $key . '"><a' . $this->link_attrs( $e, $context, $switch ) . ' class="' . ( $cur ? 'active' : '' ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . '>' . $svg . '<span>' . esc_html( (string) $e['title'] ) . '</span>' . DashboardChrome::count_badge( $e ) . '</a></li>';
	}

	/**
	 * @param array  $e       Entry.
	 * @param string $soon    "Soon".
	 * @param string $context Context.
	 * @param array  $switch  Switch request.
	 * @return string
	 */
	private function more_item( array $e, $soon, $context, array $switch ) {
		$svg = self::entry_icon( $e, 20 );
		if ( 'disabled' === $e['kind'] ) {
			return '<li role="none" class="tq-nav-off-item"><span role="menuitem" aria-disabled="true" class="tq-nav-off">' . $svg
				. '<span class="tutor-tiny tq-nav-off__name">' . esc_html( (string) $e['title'] ) . '</span></span></li>';
		}
		if ( 'soon' === $e['kind'] ) {
			return '<li role="none" class="tq-nav-soon-item"><span role="menuitem" aria-disabled="true" class="tq-nav-soon">' . $svg
				. '<span class="tutor-tiny tq-nav-soon__name">' . esc_html( (string) $e['title'] ) . '</span>'
				. '<span class="tq-nav-soon__tag"><span class="tq-dash-sr">, </span>' . esc_html( $soon ) . '</span></span></li>';
		}
		$cur = ! empty( $e['current'] );
		return '<li role="none"><a role="menuitem" class="' . ( $cur ? 'active' : '' ) . '"' . $this->link_attrs( $e, $context, $switch ) . ( $cur ? ' aria-current="page"' : '' ) . '>' . $svg . '<span class="tutor-tiny">' . esc_html( (string) $e['title'] ) . '</span>' . DashboardChrome::count_badge( $e ) . '</a></li>';
	}

	/**
	 * The slim bar: "Chapter workspace" and the course name; "Student demo" (0.9.3; it opens the
	 * staff preview of the lesson) and the chapter picker. workspace.js copies
	 * it to the top of every screen.
	 *
	 * @param array $t LearnerMenu::topbar() data with 'tshell' => array( 'course', 'learner' ).
	 */
	public function topbar( array $t ) {
		$select_id = 'tq-chapter-pick-' . $t['id'];
		$course    = isset( $t['tshell']['course'] ) ? (string) $t['tshell']['course'] : '';
		$learner   = isset( $t['tshell']['learner'] ) ? (string) $t['tshell']['learner'] : '';
		$h         = '<header class="tq-tb tq-tb--shell tq-tb--teacher" data-tq-topbar>';
		$h        .= '<div class="tq-tb__who"><p class="tq-tb__title"><span class="tq-tb__kicker">' . esc_html__( 'Chapter workspace', 'tangnest-thinking-quest' ) . '</span>' . ( '' !== $course ? '<span class="tq-tb__course">' . esc_html( $course ) . '</span>' : '' ) . '</p>'
			. ClassroomBar::html( isset( $t['tshell']['classes'] ) ? $t['tshell']['classes'] : null, isset( $t['tshell']['back'] ) ? (string) $t['tshell']['back'] : '' ) . '</div>'; // 0.17.0
		$h        .= '<div class="tq-tb__tools">';
		$h        .= self::demo_link( '' !== $learner ? $learner : '#tq-home' ); // 0.9.3
		$h        .= '<select class="tq-tb__pick" id="' . esc_attr( $select_id ) . '" data-tq-chapter-pick aria-label="' . esc_attr__( 'Chapter', 'tangnest-thinking-quest' ) . '">';
		foreach ( (array) $t['chapters'] as $chapter ) {
			$published = ChapterRepository::is_published( $chapter );
			$is_this   = (int) $chapter['id'] === (int) $t['current'];
			$name      = ( $is_this && '' !== $t['display'] ) ? $t['display'] : (string) $chapter['title'];
			$label     = $published
				/* translators: 1: chapter number, 2: chapter name. */
				? sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], $name )
				/* translators: %d: chapter number. */
				: sprintf( __( 'Chapter %d · Not published yet', 'tangnest-thinking-quest' ), (int) $chapter['position'] );
			$h .= '<option value="' . esc_attr( (string) $chapter['id'] ) . '"' . ( $is_this ? ' selected' : '' ) . ( $published ? '' : ' disabled' ) . '>' . esc_html( $label ) . '</option>';
		}
		$h .= '</select>' . NotificationBell::html( 'teacher' ) . '</div></header>'; // 0.10.0: '' when live classes are off.
		echo $h; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}
