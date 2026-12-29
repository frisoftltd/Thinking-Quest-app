<?php
/**
 * 0.9.0: the teacher workspace shell on the chapter's lesson page.
 *
 * For a course instructor, or an administrator with private access, who opens the lesson with
 * ?tq_view=teacher while the "New Home dashboard" setting is on and schema 14 is in place
 * (ChapterShortcode decides). The same navy menu as the learner shell (lesson-shell.css draws
 * .tq-ls), with the teacher's groups: Classroom, Assessment, Communication. "Soon" entries are
 * not links and are not in the Tab order. The phone bar reuses DashboardChrome's lesson bar.
 * The slim bar: "Chapter workspace" and the course name, the Learner / Teacher switch and the
 * chapter picker (no mail icon). Every value is escaped here; icons are our own line drawings.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Teacher;

use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Frontend\Home\DashboardChrome;
use Tangnest\ThinkingQuest\Frontend\LearnerMenu;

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
	 * The menu entries, in order (pure).
	 *
	 * @param array $o 'project' (bool, the chapter has project stages), 'discussions' (Tutor Q&A
	 *                 address, '' = none).
	 * @return array[] Entries: key, group, title, url ('' = soon), kind (nav|leave|soon), icon.
	 */
	public static function entries( array $o ) {
		$qa   = isset( $o['discussions'] ) ? (string) $o['discussions'] : '';
		$list = array(
			array( 'overview', 'classroom', __( 'Overview', 'tangnest-thinking-quest' ), '#tq-teacher', 'overview' ),
			array( 'learners', 'classroom', __( 'My learners', 'tangnest-thinking-quest' ), '', 'learners' ),
			array( 'activities', 'assessment', __( 'Activities', 'tangnest-thinking-quest' ), '#tq-t-activities', 'activity' ),
			array( 'projects', 'assessment', __( 'My projects', 'tangnest-thinking-quest' ), ! empty( $o['project'] ) ? '#tq-t-projects' : '', 'project' ),
			array( 'exams', 'assessment', __( 'Examinations', 'tangnest-thinking-quest' ), '', 'exam' ),
			array( 'badges', 'assessment', __( 'Thinking badges', 'tangnest-thinking-quest' ), '', 'badge' ),
			array( 'messages', 'communication', __( 'Messages', 'tangnest-thinking-quest' ), '', 'message' ),
			array( 'reports', 'communication', __( 'Progress reports', 'tangnest-thinking-quest' ), '', 'report' ),
			array( 'discussions', 'communication', __( 'Discussions', 'tangnest-thinking-quest' ), $qa, 'discuss' ),
		);
		$out = array();
		foreach ( $list as $row ) {
			$url   = (string) $row[3];
			$kind  = '' === $url ? 'soon' : ( 0 === strpos( $url, '#tq-' ) ? 'nav' : 'leave' );
			$out[] = array(
				'key'   => $row[0],
				'group' => $row[1],
				'title' => $row[2],
				'url'   => $url,
				'kind'  => $kind,
				'icon'  => $row[4],
			);
		}
		return $out;
	}

	/**
	 * @return array<string, string>
	 */
	public static function groups() {
		return array(
			'classroom'     => __( 'Classroom', 'tangnest-thinking-quest' ),
			'assessment'    => __( 'Assessment', 'tangnest-thinking-quest' ),
			'communication' => __( 'Communication', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * The menu block (side menu and phone bar). workspace.js moves it to <body>.
	 *
	 * @param array $t 'id' (chapter id), 'entries' (entries()), 'name' (teacher's name),
	 *                 'initials', 'back_url' (site address).
	 */
	public function render( array $t ) {
		$id      = sanitize_html_class( (string) $t['id'] );
		$entries = (array) $t['entries'];
		$soon    = __( 'Soon', 'tangnest-thinking-quest' );
		$h       = '<div class="tq-chapter tq-shell tq-shell--ls tq-shell--teacher" data-tq-shell>';
		$h      .= '<div class="tq-ls tq-ls--side tq-ls--teacher"><div class="tutor-dashboard-sidebar tq-side tq-ts-side">';
		$h      .= '<p class="tutor-dashboard-sidebar-logo tq-ts-logo"><span class="tutor-brand-logo tq-dash-brand">' . LearnerMenu::logo_mark() . '<span><span class="tq-dash-brand__name">Tangnest</span><span class="tq-dash-brand__sub">' . esc_html__( 'Teacher workspace', 'tangnest-thinking-quest' ) . '</span></span></span></p>';
		$h      .= '<nav class="tutor-dashboard-sidebar-nav" aria-label="' . esc_attr__( 'Teacher menu', 'tangnest-thinking-quest' ) . '">';
		$current = '';
		foreach ( $entries as $e ) {
			if ( $e['group'] !== $current ) {
				if ( '' !== $current ) {
					$h .= '</ul>';
				}
				$current = $e['group'];
				$cap     = 'tq-ts-' . $id . '-' . $current;
				$groups  = self::groups();
				$h      .= '<p class="tq-ts-cap" id="' . esc_attr( $cap ) . '">' . esc_html( $groups[ $current ] ) . '</p><ul aria-labelledby="' . esc_attr( $cap ) . '">';
			}
			$h .= $this->side_item( $e, $soon );
		}
		if ( '' !== $current ) {
			$h .= '</ul>';
		}
		$h .= '</nav>';
		$h .= '<div class="tq-ts-foot">';
		if ( '' !== (string) $t['initials'] ) {
			$h .= '<span class="tq-ts-disc" aria-hidden="true">' . esc_html( (string) $t['initials'] ) . '</span>';
		}
		$h .= '<span class="tq-ts-who"><b>' . esc_html( (string) $t['name'] ) . '</b><small>' . esc_html__( 'Teacher', 'tangnest-thinking-quest' ) . '</small></span></div>';
		$h .= '</div></div>';

		// Phone bar: Overview, Activities, My projects, Discussions; the rest under More.
		$bar  = array();
		$more = array();
		foreach ( $entries as $e ) {
			$e['svg'] = self::icon( $e['icon'], 20 );
			if ( 'leave' === $e['kind'] ) {
				$e['kind'] = 'tutor'; // DashboardChrome: a link that leaves the page.
			}
			if ( in_array( $e['key'], array( 'overview', 'activities', 'projects', 'discussions' ), true ) && 'soon' !== $e['kind'] ) {
				$bar[] = $e;
			} else {
				$more[] = $e;
			}
		}
		$view = new DashboardChrome();
		$h   .= '<div class="tq-ls tq-ls--phone tq-ls--teacher">';
		$h   .= $view->phone(
			array(
				'lesson'     => true,
				'id'         => 't' . $id,
				'bar'        => $bar,
				'more'       => $more,
				'account'    => array(),
				'back_url'   => (string) $t['back_url'],
				'more_svg'   => self::icon( 'overview', 20 ),
				'back_svg'   => '',
				'nav'        => __( 'Teacher menu', 'tangnest-thinking-quest' ),
				'more_label' => __( 'More', 'tangnest-thinking-quest' ),
				'soon'       => $soon,
				'newtab'     => __( '(opens in a new tab)', 'tangnest-thinking-quest' ),
				'back'       => __( 'Back to Site', 'tangnest-thinking-quest' ),
			)
		);
		$h .= '</div></div>';
		echo $h; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above and in DashboardChrome.
	}

	/**
	 * @param array  $e    Entry.
	 * @param string $soon "Soon".
	 * @return string
	 */
	private function side_item( array $e, $soon ) {
		$key = sanitize_html_class( (string) $e['key'] );
		$svg = self::icon( $e['icon'], 24 );
		if ( 'soon' === $e['kind'] ) {
			return '<li class="tq-ts-item-' . $key . ' tq-nav-soon-item"><span class="tq-nav-soon" aria-disabled="true">' . $svg
				. '<span class="tq-nav-soon__name">' . esc_html( (string) $e['title'] ) . '</span>'
				. '<span class="tq-nav-soon__tag"><span class="tq-dash-sr">, </span>' . esc_html( $soon ) . '</span></span></li>';
		}
		$url   = (string) $e['url'];
		$attrs = ' href="' . esc_url( $url ) . '" class=""';
		$attrs .= 'nav' === $e['kind'] ? ' data-tq-nav="' . esc_attr( substr( $url, 4 ) ) . '"' : ' data-tq-leave';
		return '<li class="tq-ts-item-' . $key . '"><a' . $attrs . '>' . $svg . '<span>' . esc_html( (string) $e['title'] ) . '</span></a></li>';
	}

	/**
	 * The slim bar: "Chapter workspace" and the course name; the switch (Teacher current;
	 * Learner opens the staff preview of the lesson) and the chapter picker. workspace.js copies
	 * it to the top of every screen.
	 *
	 * @param array $t LearnerMenu::topbar() data with 'tshell' => array( 'course', 'learner' ).
	 */
	public function topbar( array $t ) {
		$select_id = 'tq-chapter-pick-' . $t['id'];
		$course    = isset( $t['tshell']['course'] ) ? (string) $t['tshell']['course'] : '';
		$learner   = isset( $t['tshell']['learner'] ) ? (string) $t['tshell']['learner'] : '';
		$h         = '<header class="tq-tb tq-tb--shell tq-tb--teacher" data-tq-topbar>';
		$h        .= '<div class="tq-tb__who"><p class="tq-tb__title"><span class="tq-tb__kicker">' . esc_html__( 'Chapter workspace', 'tangnest-thinking-quest' ) . '</span>' . ( '' !== $course ? '<span class="tq-tb__course">' . esc_html( $course ) . '</span>' : '' ) . '</p></div>';
		$h        .= '<div class="tq-tb__tools">';
		$h        .= '<nav class="tq-tb__switch" aria-label="' . esc_attr__( 'View as', 'tangnest-thinking-quest' ) . '">';
		$h        .= '<a href="' . esc_url( '' !== $learner ? $learner : '#tq-home' ) . '" data-tq-switch="learner">' . esc_html__( 'Learner', 'tangnest-thinking-quest' ) . '</a>';
		$h        .= '<a href="#tq-teacher" data-tq-switch="teacher" aria-current="page">' . esc_html__( 'Teacher', 'tangnest-thinking-quest' ) . '</a></nav>';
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
		$h .= '</select></div></header>';
		echo $h; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}
