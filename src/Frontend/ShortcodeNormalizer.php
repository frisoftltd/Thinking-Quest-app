<?php
/**
 * Repairs our shortcode as editors save it. Plain PHP, no WordPress calls (unit tested).
 *
 * Tutor LMS's course-builder TinyMCE saves with entity_encoding "raw", so a non-breaking
 * space typed after the tag is stored as U+00A0. WordPress's do_shortcode() then reads
 * "tangnest_thinking_quest chapter" as the tag name and prints the shortcode as text
 * (wp-includes/shortcodes.php, tag scan [^<>&/\[\]\x00-\x20=]). Pasted text can also bring
 * curly quotes. Only the inside of our own tag is changed; everything else is left as it is.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ShortcodeNormalizer {

	/** @var string[] Space-like sequences replaced by a plain space inside our tag. */
	const SPACES = array( "\xC2\xA0", "\xE2\x80\x8B", '&nbsp;', '&#160;', '&#xa0;', '&#xA0;', '&#8203;' );

	/** @var string[] Double-quote look-alikes. */
	const DOUBLE_QUOTES = array( "\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x9E", "\xE2\x80\xB3", '&#8220;', '&#8221;', '&#8222;', '&#8243;', '&quot;' );

	/** @var string[] Single-quote look-alikes. */
	const SINGLE_QUOTES = array( "\xE2\x80\x98", "\xE2\x80\x99", "\xE2\x80\xB2", '&#8216;', '&#8217;', '&#8242;', '&#039;', '&#39;' );

	/** @var string */
	private $tag;

	/**
	 * @param string $tag Shortcode tag.
	 */
	public function __construct( $tag ) {
		$this->tag = (string) $tag;
	}

	/**
	 * Regex for the opening of our tag up to the first "]". The tag must not continue with a
	 * word character or hyphen (same rule as WordPress), so other tags are never touched.
	 *
	 * @return string
	 */
	private function pattern() {
		return '/\[' . preg_quote( $this->tag, '/' ) . '(?![\w-])[^\]]*\]/';
	}

	/**
	 * Does the text contain our tag (repaired or not)?
	 *
	 * @param string $content Text.
	 * @return bool
	 */
	public function contains( $content ) {
		return is_string( $content ) && false !== strpos( $content, '[' . $this->tag ) && 1 === preg_match( $this->pattern(), $content );
	}

	/**
	 * Repairs every occurrence of our tag in the text.
	 *
	 * @param string $content Text.
	 * @return string
	 */
	public function normalize( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '[' . $this->tag ) ) {
			return $content;
		}
		$result = preg_replace_callback(
			$this->pattern(),
			function ( $match ) {
				return $this->repair( $match[0] );
			},
			$content
		);
		return null === $result ? $content : $result;
	}

	/**
	 * @param string $shortcode One opening tag, e.g. [tangnest_thinking_quest chapter=”x”].
	 * @return string
	 */
	public function repair( $shortcode ) {
		$fixed = str_replace( self::SPACES, ' ', $shortcode );
		$fixed = str_replace( self::DOUBLE_QUOTES, '"', $fixed );
		$fixed = str_replace( self::SINGLE_QUOTES, "'", $fixed );
		return $fixed;
	}

	/**
	 * Recovers named attributes that WordPress left in positional form, e.g. when the space
	 * before them was an &nbsp; entity: array( 0 => '&nbsp;chapter="chapter-01"' ).
	 *
	 * @param array    $atts  Attributes from WordPress.
	 * @param string[] $names Attribute names to recover.
	 * @return array
	 */
	public function recover_named( $atts, $names ) {
		$atts = is_array( $atts ) ? $atts : array();
		foreach ( $atts as $key => $value ) {
			if ( ! is_int( $key ) || ! is_string( $value ) ) {
				continue;
			}
			$text = $this->repair( $value );
			foreach ( $names as $name ) {
				if ( isset( $atts[ $name ] ) ) {
					continue;
				}
				if ( preg_match( '/(?:^|[\s])' . preg_quote( $name, '/' ) . '\s*=\s*["\']?([^"\'\s\]]+)/i', ' ' . $text, $m ) ) {
					$atts[ $name ] = $m[1];
				}
			}
		}
		return $atts;
	}

	/**
	 * Cleans an attribute value: strips quote look-alikes and space-like characters.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public function clean_value( $value ) {
		$value = $this->repair( (string) $value );
		return trim( $value, " \t\n\r\0\x0B\"'" );
	}
}
