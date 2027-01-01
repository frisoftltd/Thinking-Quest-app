<?php
/**
 * 0.14.2: one font (Nunito, shipped in assets/fonts) on every Thinking Quest screen in our shell.
 *
 * assets/src/styles/fonts.css holds the @font-face rules ("TQ Nunito") and the rules that apply the
 * font under the shell's body classes (tq-ws-shell, tq-ws-dash, tq-dash-learner). It is loaded only
 * while the setting "New Home dashboard" is on, so with the setting off every page is unchanged.
 * When a page prints its styles inline (the page was not recognised early enough), inline() prints
 * this file too, with the font address made absolute (the same idea as the ../../img/ replacement).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Fonts {

	const HANDLE = 'tq-fonts';
	const CSS    = 'assets/src/styles/fonts.css';

	/** @var bool */
	private static $printed = false;

	/**
	 * Enqueue the stylesheet (call from wp_enqueue_scripts, only while the setting is on).
	 */
	public static function enqueue() {
		if ( ! wp_style_is( self::HANDLE, 'enqueued' ) ) {
			wp_enqueue_style( self::HANDLE, TQ_PLUGIN_URL . self::CSS, array(), TQ_VERSION );
		}
	}

	/**
	 * @return bool The stylesheet is (or was) printed as a link.
	 */
	public static function loaded() {
		return wp_style_is( self::HANDLE, 'enqueued' ) || wp_style_is( self::HANDLE, 'done' );
	}

	/**
	 * The stylesheet with absolute font addresses, safe inside a style element.
	 *
	 * @return string
	 */
	public static function css() {
		$file = TQ_PLUGIN_DIR . self::CSS;
		$css  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$css  = str_replace( '../../fonts/', esc_url_raw( TQ_PLUGIN_URL . 'assets/fonts/' ), $css );
		return str_ireplace( '</style', '<\/style', $css );
	}

	/**
	 * A style element when the stylesheet was not enqueued (once per page); '' otherwise.
	 *
	 * @return string
	 */
	public static function inline() {
		if ( self::$printed || self::loaded() ) {
			return '';
		}
		$css = self::css();
		if ( '' === $css ) {
			return '';
		}
		self::$printed = true;
		return '<style id="tq-fonts-inline-css">' . $css . '</style>';
	}
}
