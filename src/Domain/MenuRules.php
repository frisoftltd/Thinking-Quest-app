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

	/** Placed after Live Classes. */
	const PLACED_AFTER_LIVE = array( 'calendar', 'discussions' );

	/**
	 * The menu.
	 *
	 * @param array $tutor  Tutor's items: key => array( 'title', 'url', 'icon', 'active_icon' ).
	 * @param array $urls   'explore', 'profile', 'settings', 'logout' ('' = left out).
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
		$main[] = self::soon( 'my-badges', self::label( $labels, 'badges' ), 'badge' );
		$main[] = self::soon( 'messages', self::label( $labels, 'messages' ), 'message' );

		$live = null;
		foreach ( self::LIVE_KEYS as $key ) {
			if ( isset( $items[ $key ] ) && '' !== $items[ $key ]['url'] ) {
				$live   = $items[ $key ];
				$used[] = $key;
				break;
			}
		}
		if ( $live ) {
			$live['key']   = 'live-classes';
			$live['title'] = self::label( $labels, 'live' );
			$main[]        = $live;
		} else {
			$main[] = self::soon( 'live-classes', self::label( $labels, 'live' ), 'video' );
		}

		foreach ( self::PLACED_AFTER_LIVE as $key ) {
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

	/**
	 * Is this entry the current page? Tutor's own rule: the item key ('' for Home) equals the
	 * dashboard page query var. Our own entries and "soon" entries are never current.
	 *
	 * @param array  $entry Menu entry.
	 * @param string $slug  Tutor's tutor_dashboard_page query var ('' on Home).
	 * @return bool
	 */
	public static function is_current( array $entry, $slug ) {
		if ( 'soon' === $entry['kind'] || 'external' === $entry['kind'] || '' === (string) $entry['tutor_key'] ) {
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
