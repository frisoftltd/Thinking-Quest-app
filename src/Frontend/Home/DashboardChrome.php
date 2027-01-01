<?php
/**
 * 0.8.2: the Home learner's slim top bar, left menu and phone bar inside Tutor's dashboard.
 *
 * Printed in place of Tutor's dashboard/components/header.php, sidebar.php and
 * sidebar-nav-mobile.php (Integration\TutorDashboard, filter tutor_get_template_path), only
 * for a learner who gets Home. Everyone else keeps Tutor's templates.
 *
 * The markup keeps Tutor's class names (.tutor-dashboard-sidebar, -sidebar-nav, -nav-mobile ...)
 * so Tutor's layout and the 0.8.1 navy styles still apply. Entries come from
 * Domain\MenuRules; "soon" entries are not links and are not in the Tab order. Every value is
 * escaped here. Icons: Tutor's own for Tutor's items (rendered by the caller), our line icons
 * (24 x 24, stroke, currentColor) for the new ones.
 *
 * 0.8.3: with 'lesson' => true the same menu is printed on the chapter's lesson page (styles:
 * assets/src/styles/lesson-shell.css). Links that leave the page carry data-tq-leave (workspace.js
 * saves the learner's work first), links inside the chapter (#tq-...) carry data-tq-nav, and the
 * phone bar's "More" list is a plain button and list (workspace.js) instead of Tutor's popover.
 * Without 'lesson' the output is the 0.8.2 output, byte for byte.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Home;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DashboardChrome {

	/** Original line drawings. */
	const ICONS = array(
		'exam'    => 'M6 3h12v18H6z M9 8h6 M9 12h6 M9 16h3', // 0.13.0
		'badge'   => 'M12 3a6 6 0 1 0 0 12 6 6 0 1 0 0-12 M8.6 13.8L7 21l5-2.8 5 2.8-1.6-7.2',
		'message' => 'M4 5h16v11H9l-5 4z M8 9.5h8 M8 12.5h5',
		'discuss' => 'M3 5h12v8H8l-5 4z M17 9h4v9l-3-2.5h-6v-2.5', // 0.11.0
		'video'   => 'M3 7h12v10H3z M15 10.5l6-3.5v10l-6-3.5',
		'user'    => 'M12 4a4 4 0 1 0 0 8 4 4 0 1 0 0-8 M4.5 20c1.4-3.8 4.2-5.6 7.5-5.6s6.1 1.8 7.5 5.6',
		'gear'    => 'M12 9a3 3 0 1 0 0 6 3 3 0 1 0 0-6 M12 2.5v3 M12 18.5v3 M5.3 5.3l2.1 2.1 M16.6 16.6l2.1 2.1 M2.5 12h3 M18.5 12h3 M5.3 18.7l2.1-2.1 M16.6 7.4l2.1-2.1',
		'logout'  => 'M10 4H5v16h5 M14 8l4 4-4 4 M18 12H9',
		'explore' => 'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18 M15.5 8.5l-2 5-5 2 2-5z',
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
	 * The slim top bar: page title, first name, initials disc.
	 *
	 * @param array $d 'title', 'name', 'initials', 'home' (bool); 0.9.3: 'demo' (link HTML from
	 *                 TeacherShell::demo_link()) and 'note' (bool: the Student demo note);
	 *                 0.10.0: 'bell' (NotificationBell::html(), '' when live classes are off).
	 * @return string
	 */
	public function header( array $d ) {
		$title    = isset( $d['title'] ) ? (string) $d['title'] : '';
		$name     = isset( $d['name'] ) ? (string) $d['name'] : '';
		$initials = isset( $d['initials'] ) ? (string) $d['initials'] : '';
		$h        = '<div class="tq-topbar' . ( ! empty( $d['home'] ) ? ' tq-topbar--home' : '' ) . '"><div class="tq-topbar__inner">';
		$h       .= '<p class="tq-topbar__title">' . esc_html( $title ) . '</p>';
		if ( isset( $d['demo'] ) && '' !== (string) $d['demo'] ) {
			$h .= (string) $d['demo']; // 0.9.3: TeacherShell::demo_link(), escaped there.
		}
		if ( isset( $d['bell'] ) && '' !== (string) $d['bell'] ) {
			$h .= (string) $d['bell']; // 0.10.0: NotificationBell::html(), escaped there.
		}
		if ( '' !== $name || '' !== $initials ) {
			$h .= '<div class="tq-topbar__user">';
			if ( '' !== $name ) {
				$h .= '<span class="tq-topbar__name">' . esc_html( $name ) . '</span>';
			}
			if ( '' !== $initials ) {
				$h .= '<span class="tq-topbar__disc" aria-hidden="true">' . esc_html( $initials ) . '</span>';
			}
			$h .= '</div>';
		}
		$h .= '</div></div>';
		if ( ! empty( $d['note'] ) ) {
			// 0.9.3: the Student demo note, one line under the slim bar (as on the lesson preview).
			// Tutor's pages save to the staff member's own account, so the note says so.
			$h .= '<p class="tq-ls-note tq-topbar-note" role="note" data-tq-demo-note><b>' . esc_html__( 'Student demo:', 'tangnest-thinking-quest' ) . '</b> ' . esc_html__( 'this is what a learner sees. Tutor\'s own pages still use your account.', 'tangnest-thinking-quest' ) . '</p>';
		}
		return $h;
	}

	/**
	 * The left menu.
	 *
	 * @param array $d 'logo' (HTML from Tutor's brand-logo template, or null = no logo block),
	 *                 'home_url', 'main' / 'account' (entries with 'svg' and 'current'), labels
	 *                 'nav', 'account_nav', 'soon', 'newtab'.
	 * @return string
	 */
	public function sidebar( array $d ) {
		$h = '<div class="tutor-dashboard-sidebar tq-side">';
		if ( isset( $d['logo'] ) && null !== $d['logo'] ) {
			$h .= '<a href="' . esc_url( (string) $d['home_url'] ) . '" class="tutor-dashboard-sidebar-logo"' . ( ! empty( $d['lesson'] ) ? ' data-tq-leave' : '' ) . '>' . $d['logo'] . '</a>'; // Tutor's own template output.
		}
		$h .= '<div class="tutor-dashboard-sidebar-nav" role="navigation" aria-label="' . esc_attr( (string) $d['nav'] ) . '">';
		$h .= '<ul>';
		foreach ( (array) $d['main'] as $e ) {
			$h .= $this->side_item( $e, $d );
		}
		$h .= '</ul>';
		if ( ! empty( $d['account'] ) ) {
			$h .= '<ul class="tq-nav-account" aria-label="' . esc_attr( (string) $d['account_nav'] ) . '">';
			foreach ( (array) $d['account'] as $e ) {
				$h .= $this->side_item( $e, $d );
			}
			$h .= '</ul>';
		}
		return $h . '</div></div>';
	}

	/**
	 * The phone bar and its "More" list (Tutor's Alpine popover attributes kept).
	 *
	 * @param array $d 'bar', 'more', 'account' (entries), labels 'nav', 'more_label', 'soon',
	 *                 'newtab', 'back', 'back_url', 'more_svg', 'back_svg'.
	 * @return string
	 */
	public function phone( array $d ) {
		if ( ! empty( $d['lesson'] ) ) {
			return $this->lesson_phone( $d );
		}
		$h = '<div class="tutor-dashboard-nav-mobile tq-phone" role="navigation" aria-label="' . esc_attr( (string) $d['nav'] ) . '"><ul class="tutor-dashboard-nav-mobile-list">';
		foreach ( (array) $d['bar'] as $e ) {
			$cur = ! empty( $e['current'] );
			$h  .= '<li><a class="' . ( $cur ? 'active' : '' ) . '" href="' . esc_url( (string) $e['url'] ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . '>'
				. '<span class="tutor-dashboard-nav-mobile-icon">' . $e['svg'] . '</span>'
				. '<span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . esc_html( (string) $e['title'] ) . '</span></a></li>';
		}
		$h .= '<li x-data="tutorPopover({ placement: \'top-end\', offset: 16 })">'
			. '<button type="button" x-ref="trigger" @click="toggle()" :aria-expanded="open ? \'true\' : \'false\'" aria-expanded="false" aria-haspopup="true">'
			. '<span class="tutor-dashboard-nav-mobile-icon">' . ( isset( $d['more_svg'] ) ? $d['more_svg'] : '' ) . '</span>'
			. '<span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . esc_html( (string) $d['more_label'] ) . '</span></button>'
			. '<div x-ref="content" x-show="open" x-cloak @click.outside="handleClickOutside()" class="tutor-popover tutor-dashboard-nav-mobile-more-popover" role="menu" aria-label="' . esc_attr( (string) $d['more_label'] ) . '" x-transition.origin.bottom.right><ul>';
		foreach ( (array) $d['more'] as $e ) {
			$h .= $this->more_item( $e, $d );
		}
		if ( ! empty( $d['account'] ) ) {
			$h .= '<li class="tq-nav-divider" role="separator"></li>';
			foreach ( (array) $d['account'] as $e ) {
				$h .= $this->more_item( $e, $d );
			}
		}
		$h .= '<li class="tutor-dashboard-nav-mobile-more-back" role="none"><a role="menuitem" href="' . esc_url( (string) $d['back_url'] ) . '" @click="open = false">'
			. ( isset( $d['back_svg'] ) ? $d['back_svg'] : '' ) . '<span class="tutor-tiny">' . esc_html( (string) $d['back'] ) . '</span></a></li>';
		return $h . '</ul></div></li></ul></div>';
	}

	/**
	 * 0.8.3: the phone bar on the lesson page. "More" is a button that opens a list (role=menu);
	 * workspace.js opens and closes it (Escape, outside click, focus back to the button).
	 *
	 * @param array $d As phone(), plus 'id' (unique id part).
	 * @return string
	 */
	private function lesson_phone( array $d ) {
		$list = 'tq-ls-more-' . sanitize_html_class( isset( $d['id'] ) ? (string) $d['id'] : '0' );
		$h    = '<div class="tutor-dashboard-nav-mobile tq-phone tq-ls-phone" role="navigation" aria-label="' . esc_attr( (string) $d['nav'] ) . '"><ul class="tutor-dashboard-nav-mobile-list">';
		foreach ( (array) $d['bar'] as $e ) {
			$h .= '<li><a class=""' . $this->lesson_attrs( $e ) . '>'
				. '<span class="tutor-dashboard-nav-mobile-icon">' . $e['svg'] . '</span>'
				. '<span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . esc_html( (string) $e['title'] ) . '</span></a></li>';
		}
		$h .= '<li class="tq-ls-more">'
			. '<button type="button" data-tq-more aria-controls="' . esc_attr( $list ) . '" aria-expanded="false" aria-haspopup="true">'
			. '<span class="tutor-dashboard-nav-mobile-icon">' . ( isset( $d['more_svg'] ) ? $d['more_svg'] : '' ) . '</span>'
			. '<span class="tutor-tiny tutor-dashboard-nav-mobile-text">' . esc_html( (string) $d['more_label'] ) . '</span></button>'
			. '<div id="' . esc_attr( $list ) . '" class="tutor-popover tutor-dashboard-nav-mobile-more-popover" role="menu" aria-label="' . esc_attr( (string) $d['more_label'] ) . '" data-tq-more-list hidden><ul role="none">';
		foreach ( (array) $d['more'] as $e ) {
			$h .= $this->more_item( $e, $d );
		}
		if ( ! empty( $d['account'] ) ) {
			$h .= '<li class="tq-nav-divider" role="separator"></li>';
			foreach ( (array) $d['account'] as $e ) {
				$h .= $this->more_item( $e, $d );
			}
		}
		$h .= '<li class="tutor-dashboard-nav-mobile-more-back" role="none"><a role="menuitem" href="' . esc_url( (string) $d['back_url'] ) . '" data-tq-leave>'
			. ( isset( $d['back_svg'] ) ? $d['back_svg'] : '' ) . '<span class="tutor-tiny">' . esc_html( (string) $d['back'] ) . '</span></a></li>';
		return $h . '</ul></div></li></ul></div>';
	}

	/**
	 * 0.11.0: unread / waiting count on a menu entry ('' when the entry has none). Always printed
	 * for such an entry (hidden at 0) so the page can update it.
	 *
	 * @param array $e Entry.
	 * @return string
	 */
	public static function count_badge( array $e ) {
		if ( ! isset( $e['count'] ) ) {
			return '';
		}
		$n = max( 0, (int) $e['count'] );
		/* translators: %d: number of new items. */
		$sr = sprintf( __( '%d new', 'tangnest-thinking-quest' ), $n );
		return '<span class="tq-dash-navcount" data-tq-dash-navcount="' . esc_attr( (string) $e['key'] ) . '"' . ( $n > 0 ? '' : ' hidden' ) . '><span aria-hidden="true">' . esc_html( $n > 99 ? '99+' : (string) $n ) . '</span><span class="tq-dash-sr">, ' . esc_html( $sr ) . '</span></span>';
	}

	/**
	 * 0.8.3: href and data attributes of a lesson-page link (never current from the server:
	 * workspace.js marks Tool Vault while it is open).
	 *
	 * @param array $e Entry.
	 * @return string
	 */
	private function lesson_attrs( array $e ) {
		$url = (string) $e['url'];
		$out = ' href="' . esc_url( $url ) . '"';
		if ( 0 === strpos( $url, '#tq-' ) ) {
			$out .= ' data-tq-nav="' . esc_attr( substr( $url, 4 ) ) . '"';
		} elseif ( 'external' !== $e['kind'] ) {
			$out .= ' data-tq-leave';
		}
		return $out;
	}

	/**
	 * @param array $e Entry.
	 * @param array $d Labels.
	 * @return string
	 */
	private function side_item( array $e, array $d ) {
		$key = sanitize_html_class( (string) $e['key'] );
		if ( 'soon' === $e['kind'] ) {
			return '<li class="tutor-dashboard-menu-' . $key . ' tq-nav-soon-item"><span class="tq-nav-soon" aria-disabled="true">' . $e['svg']
				. '<span class="tq-nav-soon__name">' . esc_html( (string) $e['title'] ) . '</span>'
				. '<span class="tq-nav-soon__tag"><span class="tq-dash-sr">, </span>' . esc_html( (string) $d['soon'] ) . '</span></span></li>';
		}
		$cur   = ! empty( $e['current'] );
		$attrs = ! empty( $d['lesson'] ) ? $this->lesson_attrs( $e ) . ' class=""' : ' href="' . esc_url( (string) $e['url'] ) . '" class="' . ( $cur ? 'active' : '' ) . '"' . ( $cur ? ' aria-current="page"' : '' );
		$after = '';
		if ( 'external' === $e['kind'] ) {
			$attrs .= ' target="_blank" rel="noopener"';
			$after  = '<span class="tq-dash-sr"> ' . esc_html( (string) $d['newtab'] ) . '</span>';
		}
		if ( 'logout' === $e['key'] ) {
			$attrs .= ' data-no-instant';
		}
		return '<li class="tutor-dashboard-menu-' . $key . '"><a' . $attrs . '>' . $e['svg'] . '<span>' . esc_html( (string) $e['title'] ) . '</span>' . self::count_badge( $e ) . $after . '</a></li>';
	}

	/**
	 * @param array $e Entry.
	 * @param array $d Labels.
	 * @return string
	 */
	private function more_item( array $e, array $d ) {
		if ( 'soon' === $e['kind'] ) {
			return '<li role="none" class="tq-nav-soon-item"><span role="menuitem" aria-disabled="true" class="tq-nav-soon">' . $e['svg']
				. '<span class="tutor-tiny tq-nav-soon__name">' . esc_html( (string) $e['title'] ) . '</span>'
				. '<span class="tq-nav-soon__tag"><span class="tq-dash-sr">, </span>' . esc_html( (string) $d['soon'] ) . '</span></span></li>';
		}
		$cur   = ! empty( $e['current'] );
		$attrs = ! empty( $d['lesson'] ) ? ' role="menuitem" class=""' . $this->lesson_attrs( $e ) : ' role="menuitem" class="' . ( $cur ? 'active' : '' ) . '" href="' . esc_url( (string) $e['url'] ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . ' @click="open = false"';
		$after = '';
		if ( 'external' === $e['kind'] ) {
			$attrs .= ' target="_blank" rel="noopener"';
			$after  = '<span class="tq-dash-sr"> ' . esc_html( (string) $d['newtab'] ) . '</span>';
		}
		if ( 'logout' === $e['key'] ) {
			$attrs .= ' data-no-instant';
		}
		return '<li role="none"><a' . $attrs . '>' . $e['svg'] . '<span class="tutor-tiny">' . esc_html( (string) $e['title'] ) . '</span>' . self::count_badge( $e ) . $after . '</a></li>';
	}
}
