<?php
/**
 * 0.8.2: the order of the Home learner's menu (left menu and phone bar), as in the pilot.
 *
 * Pure rules, no WordPress: the caller passes Tutor's learner menu items (key => item, URLs
 * already resolved) and the account URLs; this class returns the entries in order.
 *
 *   Home, Courses, Tool Vault, My badges (soon), Messages (soon), Live Classes, Calendar,
 *   Discussions, any other Tutor item (kept, in Tutor's order), Explore Courses,
 *   then a separate list: Profile, Settings, Log out.
 *
 * Live Classes links to the first Tutor Pro live-class item found ('zoom', then 'google-meet');
 * without one it is "soon". Only Tutor's account pages Reviews and Billing are deliberately
 * left out of the menu (HIDDEN keys); their pages still work.
 *
 * 0.9.1: teacher() and teacher_phone(): the staff menu in groups (chapter view and Tutor pages).
 * 0.9.3: Tutor Pro's learner "Notes" item is no longer listed (its page still works); teacher()
 * marks our entries 'disabled' for an instructor without a chapter to review.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MenuRules {

	/** Tutor Pro learner items that stand for "Live Classes", in order of preference. */
	const LIVE_KEYS = array( 'zoom', 'google-meet' );

	/** Tutor items never listed for a Home learner (a parent pays; children do not review). */
	const HIDDEN_KEYS = array( 'reviews', 'my-reviews', 'billing', 'purchase_history', 'purchase-history', 'order-history' );

	/** Tutor items that are never menu entries (routes only). */
	const ROUTE_KEYS = array( 'retrieve-password', 'account', 'logout' );

	/** Placed by name, in this order, before the other Tutor items. */
	const PLACED = array( 'index', 'courses', 'tq-tool-vault' );

	/**
	 * 0.9.2: Tutor Pro's learner "Notes" item. Its key is not known without the Pro source: these
	 * keys, else an item titled "Notes". 0.9.3: it is left out of the menu (main and phone).
	 */
	const NOTES_KEYS = array( 'notes', 'my-notes', 'note', 'tutor-notes' );

	/** Placed after Live Classes. */
	const PLACED_AFTER_LIVE = array( 'calendar', 'discussions' );

	/**
	 * The menu.
	 *
	 * @param array $tutor  Tutor's items: key => array( 'title', 'url', 'icon', 'active_icon' ).
	 * @param array $urls   'explore', 'profile', 'settings', 'logout' ('' = left out); 0.10.0:
	 *                      'live' = our Live classes page (missing or '' = as 0.9.3).
	 * @param array $labels 'badges', 'messages', 'live', 'explore', 'profile', 'settings', 'logout'.
	 * @return array array( 'main' => entry[], 'account' => entry[], 'extra' => string[] ).
	 *               An entry: array( 'key', 'title', 'url', 'kind' (tutor = Tutor icon, ours = our
 *               line icon, soon = not a link, external = new tab),
	 *               'icon', 'active_icon', 'tutor_key' ). 'extra' lists unrecognised Tutor keys.
	 */
	public static function menu( array $tutor, array $urls, array $labels ) {
		$items = array();
		foreach ( $tutor as $key => $item ) {
			$key = (string) $key;
			if ( in_array( $key, self::ROUTE_KEYS, true ) || in_array( $key, self::HIDDEN_KEYS, true ) ) {
				continue;
			}
			$item          = is_array( $item ) ? $item : array( 'title' => (string) $item );
			$items[ $key ] = array(
				'key'         => $key,
				'title'       => isset( $item['title'] ) ? (string) $item['title'] : '',
				'url'         => isset( $item['url'] ) ? (string) $item['url'] : '',
				'kind'        => 'tutor', // Tutor's SvgIcon names (Tool Vault included).
				'icon'        => isset( $item['icon'] ) ? (string) $item['icon'] : '',
				'active_icon' => isset( $item['active_icon'] ) ? (string) $item['active_icon'] : ( isset( $item['icon'] ) ? (string) $item['icon'] : '' ),
				'tutor_key'   => $key,
			);
		}

		$main = array();
		$used = array();
		foreach ( self::PLACED as $key ) {
			if ( isset( $items[ $key ] ) ) {
				$main[] = $items[ $key ];
				$used[] = $key;
			}
		}
		$notes = '';
		foreach ( self::NOTES_KEYS as $key ) {
			if ( isset( $items[ $key ] ) ) {
				$notes = $key;
				break;
			}
		}
		if ( '' === $notes ) {
			foreach ( $items as $key => $item ) {
				if ( ! in_array( $key, $used, true ) && 'notes' === strtolower( trim( $item['title'] ) ) ) {
					$notes = $key;
					break;
				}
			}
		}
		if ( '' !== $notes ) {
			$used[] = $notes; // 0.9.3: not listed; the page still opens by its address.
		}
		if ( ! empty( $urls['exam'] ) ) {
			$main[] = self::entry( 'exam', self::label( $labels, 'exam' ), (string) $urls['exam'], 'ours', 'exam' ); // 0.13.0 (absent when off)
		}
		if ( ! empty( $urls['badges'] ) ) {
			$main[] = self::entry( 'my-badges', self::label( $labels, 'badges' ), (string) $urls['badges'], 'ours', 'badge' ); // 0.12.0
		} else {
			$main[] = self::soon( 'my-badges', self::label( $labels, 'badges' ), 'badge' );
		}
		if ( ! empty( $urls['messages'] ) ) {
			// 0.11.0: our Messages page, with the unread count.
			$entry          = self::entry( 'messages', self::label( $labels, 'messages' ), (string) $urls['messages'], 'ours', 'message' );
			$entry['count'] = isset( $urls['messages_count'] ) ? max( 0, (int) $urls['messages_count'] ) : 0;
			$main[]         = $entry;
		} else {
			$main[] = self::soon( 'messages', self::label( $labels, 'messages' ), 'message' );
		}

		$live = null;
		foreach ( self::LIVE_KEYS as $key ) {
			if ( isset( $items[ $key ] ) && '' !== $items[ $key ]['url'] ) {
				$live   = $items[ $key ];
				$used[] = $key;
				break;
			}
		}
		if ( ! empty( $urls['live'] ) ) {
			// 0.10.0: our Live classes page (live classes on). Tutor's own live pages are not listed.
			foreach ( self::LIVE_KEYS as $key ) {
				$used[] = $key;
			}
			$main[] = self::entry( 'live-classes', self::label( $labels, 'live' ), (string) $urls['live'], 'ours', 'video' );
		} elseif ( $live ) {
			$live['key']   = 'live-classes';
			$live['title'] = self::label( $labels, 'live' );
			$main[]        = $live;
		} else {
			$main[] = self::soon( 'live-classes', self::label( $labels, 'live' ), 'video' );
		}

		foreach ( self::PLACED_AFTER_LIVE as $key ) {
			if ( 'discussions' === $key && ! empty( $urls['discussions'] ) ) {
				// 0.11.0: our class discussions replace the link to Tutor's Q&A.
				$main[] = self::entry( 'discussions', self::label( $labels, 'discussions' ), (string) $urls['discussions'], 'ours', 'discuss' );
				$used[] = $key;
				continue;
			}
			if ( isset( $items[ $key ] ) ) {
				$main[] = $items[ $key ];
				$used[] = $key;
			}
		}

		$extra = array();
		foreach ( $items as $key => $item ) {
			if ( ! in_array( $key, $used, true ) ) {
				$main[]  = $item;
				$extra[] = $key;
			}
		}

		if ( ! empty( $urls['explore'] ) ) {
			$main[] = self::entry( 'explore', self::label( $labels, 'explore' ), (string) $urls['explore'], 'external', 'explore' );
		}

		$account = array();
		foreach ( array( 'profile' => 'user', 'settings' => 'gear', 'logout' => 'logout' ) as $key => $icon ) {
			if ( ! empty( $urls[ $key ] ) ) {
				$account[] = self::entry( $key, self::label( $labels, $key ), (string) $urls[ $key ], 'ours', $icon );
			}
		}

		return array(
			'main'    => $main,
			'account' => $account,
			'extra'   => $extra,
		);
	}

	/* ---------------- 0.9.1: the teacher menu ---------------- */

	/** Tutor instructor items that are never listed in the teacher menu. */
	const TEACHER_SKIP = array( 'index', 'tq-teacher-workspace', 'withdraw', 'withdrawals', 'become-an-instructor', 'create-course', 'create-bundle' );

	/** Tutor instructor items placed in one of our groups (the rest go to Course tools). */
	const TUTOR_GROUPS = array(
		'discussions'   => 'communication',
		'announcements' => 'communication',
	);

	/** Phone bar entries, by context; everything else is under More. */
	const TEACHER_BAR = array(
		'chapter' => array( 'overview', 'activities', 'projects', 'discussions' ),
		'tutor'   => array( 'overview', 'activities', 'discussions', 'my-courses' ),
	);

	/**
	 * The teacher menu, in groups: Classroom, Assessment, Communication, Course tools (Tutor's
	 * remaining instructor items, in Tutor's order; left out when empty) and Account.
	 *
	 * @param array $tutor  Tutor's instructor items: key => array( 'title', 'url', 'icon', 'active_icon' ).
	 * @param array $urls   'overview', 'activities', 'projects' ('' = soon), 0.10.0: 'live' (our
	 *                      Live classes screen, missing or '' = as 0.9.3), 'profile',
	 *                      'settings', 'logout', 'switch', 'tutor_home' ('' = left out).
	 *                      'tutor_home' ("Tutor statistics") is the last Course tools entry.
	 * @param array $labels 'overview', 'learners', 'activities', 'projects', 'exams', 'badges',
	 *                      'messages', 'reports', 'live', 'profile', 'settings', 'switch', 'logout',
	 *                      'tutor_home'.
	 * @param bool  $locked 0.9.3: no chapter to review: every entry of ours but the Class overview
	 *                      (and the "soon" Live Classes) has kind 'disabled'; Tutor's items work.
	 * @return array[] Groups: array( 'key', 'entries' => entry[] ) with entries as menu(); our
	 *                 entries have kind 'ours' (or 'soon', or 'disabled'); the switch has kind
	 *                 'switch'.
	 */
	public static function teacher( array $tutor, array $urls, array $labels, $locked = false ) {
		$items = array();
		foreach ( $tutor as $key => $item ) {
			$key = (string) $key;
			if ( in_array( $key, self::TEACHER_SKIP, true ) || in_array( $key, self::ROUTE_KEYS, true ) || in_array( $key, self::HIDDEN_KEYS, true ) ) {
				continue;
			}
			$item          = is_array( $item ) ? $item : array( 'title' => (string) $item );
			$items[ $key ] = array(
				'key'         => $key,
				'title'       => isset( $item['title'] ) ? (string) $item['title'] : '',
				'url'         => isset( $item['url'] ) ? (string) $item['url'] : '',
				'kind'        => 'tutor',
				'icon'        => isset( $item['icon'] ) ? (string) $item['icon'] : '',
				'active_icon' => isset( $item['active_icon'] ) ? (string) $item['active_icon'] : ( isset( $item['icon'] ) ? (string) $item['icon'] : '' ),
				'tutor_key'   => $key,
			);
		}
		$ours = static function ( $key, $label, $url, $icon ) use ( $labels, $locked ) {
			$url = (string) $url;
			if ( $locked && 'overview' !== $key ) {
				return self::entry( $key, self::label( $labels, $label ), '', 'disabled', $icon );
			}
			return self::entry( $key, self::label( $labels, $label ), $url, '' === $url ? 'soon' : 'ours', $icon );
		};
		$url  = static function ( $key ) use ( $urls ) {
			return isset( $urls[ $key ] ) ? (string) $urls[ $key ] : '';
		};
		$used = array();

		$classroom = array(
			$ours( 'overview', 'overview', $url( 'overview' ), 'overview' ),
			$ours( 'learners', 'learners', $url( 'learners' ), 'learners' ), // 0.12.0: '' = soon
		);
		// 0.10.0: our Live classes screen under Classroom (live classes on, a chapter to teach).
		$ours_live = ! $locked && '' !== $url( 'live' );
		if ( $ours_live ) {
			$classroom[] = $ours( 'live-classes', 'live', $url( 'live' ), 'video' );
		}
		$assessment = array(
			$ours( 'activities', 'activities', $url( 'activities' ), 'activity' ),
			$ours( 'projects', 'projects', $url( 'projects' ), 'project' ),
			$ours( 'exams', 'exams', $url( 'exams' ), 'exam' ), // 0.13.0: '' = soon
			$ours( 'badges', 'badges', $url( 'badges' ), 'badge' ), // 0.12.0: '' = soon
		);
		$messages = $ours( 'messages', 'messages', $url( 'messages' ), 'message' );
		if ( 'ours' === $messages['kind'] ) {
			$messages['count'] = isset( $urls['messages_count'] ) ? max( 0, (int) $urls['messages_count'] ) : 0; // 0.11.0
		}
		$communication = array(
			$messages,
			$ours( 'reports', 'reports', $url( 'reports' ), 'report' ), // 0.14.0: '' = soon
		);
		foreach ( self::TUTOR_GROUPS as $key => $group ) {
			if ( 'discussions' === $key && '' !== $url( 'discussions' ) ) {
				// 0.11.0: our class discussions; Tutor's Q&A stays under Course tools.
				$entry = $ours( 'discussions', 'discussions', $url( 'discussions' ), 'discuss' );
				if ( 'ours' === $entry['kind'] ) {
					$entry['count'] = isset( $urls['discussions_count'] ) ? max( 0, (int) $urls['discussions_count'] ) : 0;
				}
				$communication[] = $entry;
				continue;
			}
			if ( 'communication' === $group && isset( $items[ $key ] ) ) {
				$communication[] = $items[ $key ];
				$used[]          = $key;
			}
		}
		$live = null;
		foreach ( self::LIVE_KEYS as $key ) {
			if ( ! $ours_live && isset( $items[ $key ] ) && '' !== $items[ $key ]['url'] ) {
				$live   = $items[ $key ];
				$used[] = $key;
				break;
			}
		}
		if ( $ours_live ) {
			// 0.10.0: Tutor's own Zoom / Google Meet pages stay under Course tools.
		} elseif ( $live ) {
			$live['key']     = 'live-classes';
			$live['title']   = self::label( $labels, 'live' );
			$communication[] = $live;
		} else {
			$communication[] = $locked ? self::entry( 'live-classes', self::label( $labels, 'live' ), '', 'disabled', 'video' ) : self::soon( 'live-classes', self::label( $labels, 'live' ), 'video' );
		}
		$tools = array();
		foreach ( $items as $key => $item ) {
			if ( ! in_array( $key, $used, true ) && ( $ours_live || ! in_array( $key, self::LIVE_KEYS, true ) ) ) {
				$tools[] = $item;
			}
		}
		if ( '' !== $url( 'tutor_home' ) ) {
			$tools[] = self::entry( 'tutor-home', self::label( $labels, 'tutor_home' ), $url( 'tutor_home' ), 'ours', 'stats' );
		}
		$account = array();
		foreach ( array( 'profile' => 'user', 'settings' => 'gear', 'switch' => 'switch', 'logout' => 'logout' ) as $key => $icon ) {
			if ( '' !== $url( $key ) ) {
				$account[] = self::entry( $key, self::label( $labels, $key ), $url( $key ), 'switch' === $key ? 'switch' : 'ours', $icon );
			}
		}

		$groups = array(
			array( 'key' => 'classroom', 'entries' => $classroom ),
			array( 'key' => 'assessment', 'entries' => $assessment ),
			array( 'key' => 'communication', 'entries' => $communication ),
		);
		if ( $tools ) {
			$groups[] = array( 'key' => 'tools', 'entries' => $tools );
		}
		if ( $account ) {
			$groups[] = array( 'key' => 'account', 'entries' => $account );
		}
		return $groups;
	}

	/**
	 * Phone bar for the teacher menu: up to four linked entries on the bar (by context), the
	 * rest (account excluded) under More, in menu order.
	 *
	 * @param array  $groups  teacher() groups.
	 * @param string $context 'chapter' or 'tutor'.
	 * @return array array( 'bar' => entry[], 'more' => entry[], 'account' => entry[] ).
	 */
	public static function teacher_phone( array $groups, $context ) {
		$want = isset( self::TEACHER_BAR[ $context ] ) ? self::TEACHER_BAR[ $context ] : self::TEACHER_BAR['chapter'];
		$bar  = array();
		$more = array();
		$acc  = array();
		$all  = array();
		foreach ( $groups as $group ) {
			foreach ( (array) $group['entries'] as $entry ) {
				if ( 'account' === $group['key'] ) {
					$acc[] = $entry;
				} else {
					$all[] = $entry;
				}
			}
		}
		foreach ( $want as $key ) {
			foreach ( $all as $entry ) {
				if ( $entry['key'] === $key && 'soon' !== $entry['kind'] && 'disabled' !== $entry['kind'] ) {
					$bar[] = $entry;
					break;
				}
			}
		}
		foreach ( $all as $entry ) {
			if ( ! in_array( $entry, $bar, true ) ) {
				$more[] = $entry;
			}
		}
		return array(
			'bar'     => $bar,
			'more'    => $more,
			'account' => $acc,
		);
	}

	/**
	 * Is an entry of the teacher menu current on a Tutor page? Tutor items by Tutor's rule;
	 * our entries never (the chapter view marks them in the browser).
	 *
	 * @param array  $entry Entry.
	 * @param string $slug  Tutor's dashboard page query var.
	 * @return bool
	 */
	public static function teacher_current( array $entry, $slug ) {
		return 'tutor' === $entry['kind'] && '' !== (string) $slug && self::is_current( $entry, $slug );
	}

	/**
	 * Is this entry the current page? Tutor's own rule: the item key ('' for Home) equals the
	 * dashboard page query var. Our own entries and "soon" entries are never current.
	 *
	 * @param array  $entry Menu entry.
	 * @param string $slug  Tutor's tutor_dashboard_page query var ('' on Home).
	 * @return bool
	 */
	public static function is_current( array $entry, $slug ) {
		if ( 'soon' === $entry['kind'] || 'disabled' === $entry['kind'] || 'external' === $entry['kind'] || '' === (string) $entry['tutor_key'] ) {
			return false;
		}
		$key  = 'index' === $entry['tutor_key'] ? '' : (string) $entry['tutor_key'];
		$slug = 'index' === (string) $slug ? '' : (string) $slug;
		return $key === $slug;
	}

	/**
	 * Phone bar: the first entries stay on the bar, the rest go in "More".
	 *
	 * @param array $main Main entries from menu().
	 * @return array array( 'bar' => entry[], 'more' => entry[] ).
	 */
	public static function phone( array $main ) {
		$bar  = array();
		$more = array();
		foreach ( $main as $entry ) {
			if ( in_array( $entry['key'], self::PLACED, true ) ) {
				$bar[] = $entry;
			} else {
				$more[] = $entry;
			}
		}
		return array(
			'bar'  => $bar,
			'more' => $more,
		);
	}

	/**
	 * Initials for the top bar disc: first letters of the first and last name, else of the
	 * first two words of the display name; at most two letters, upper case.
	 *
	 * @param string $first   First name.
	 * @param string $last    Last name.
	 * @param string $display Display name.
	 * @return string
	 */
	public static function initials( $first, $last, $display ) {
		$first = trim( (string) $first );
		$last  = trim( (string) $last );
		$words = array();
		if ( '' !== $first ) {
			$words[] = $first;
			if ( '' !== $last ) {
				$words[] = $last;
			}
		} else {
			$words = preg_split( '/\s+/u', trim( (string) $display ), -1, PREG_SPLIT_NO_EMPTY );
			$words = is_array( $words ) ? array_slice( $words, 0, 2 ) : array();
		}
		$out = '';
		foreach ( $words as $word ) {
			$out .= self::first_char( $word );
		}
		return self::upper( $out );
	}

	/**
	 * @param string $key   Key.
	 * @param string $title Title.
	 * @param string $icon  Our icon name.
	 * @return array
	 */
	private static function soon( $key, $title, $icon ) {
		return self::entry( $key, $title, '', 'soon', $icon );
	}

	/**
	 * @param string $key   Key.
	 * @param string $title Title.
	 * @param string $url   URL.
	 * @param string $kind  Kind.
	 * @param string $icon  Icon name.
	 * @return array
	 */
	private static function entry( $key, $title, $url, $kind, $icon ) {
		return array(
			'key'         => $key,
			'title'       => $title,
			'url'         => $url,
			'kind'        => $kind,
			'icon'        => $icon,
			'active_icon' => $icon,
			'tutor_key'   => '',
		);
	}

	/**
	 * @param array  $labels Labels.
	 * @param string $key    Key.
	 * @return string
	 */
	private static function label( array $labels, $key ) {
		return isset( $labels[ $key ] ) ? (string) $labels[ $key ] : $key;
	}

	/**
	 * @param string $word Word.
	 * @return string
	 */
	private static function first_char( $word ) {
		$word = (string) $word;
		if ( '' === $word ) {
			return '';
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $word, 0, 1, 'UTF-8' ) : substr( $word, 0, 1 );
	}

	/**
	 * @param string $s Text.
	 * @return string
	 */
	private static function upper( $s ) {
		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( (string) $s, 'UTF-8' ) : strtoupper( (string) $s );
	}
}
