<?php
/**
 * 0.12.0: the badge diamonds (simple SVG, one colour per badge: blue, green, orange, purple,
 * pink). The same shapes are drawn by badges.js. Decorative unless a label is given.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BadgeArt {

	/** Fill and dark edge per badge. */
	const COLOURS = array(
		'planner'    => array( '#3B82F6', '#1E3A8A' ),
		'architect'  => array( '#22C55E', '#14532D' ),
		'detective'  => array( '#F97316', '#7C2D12' ),
		'solver'     => array( '#A855F7', '#4C1D95' ),
		'reflective' => array( '#EC4899', '#831843' ),
	);

	/**
	 * @param string $badge Badge key.
	 * @param int    $size  Pixels.
	 * @param string $label Accessible name ('' = decorative).
	 * @return string SVG.
	 */
	public static function svg( $badge, $size, $label = '' ) {
		$c    = isset( self::COLOURS[ $badge ] ) ? self::COLOURS[ $badge ] : array( '#94A3B8', '#334155' );
		$size = (int) $size;
		$a11y = '' !== $label ? ' role="img" aria-label="' . esc_attr( $label ) . '"' : ' aria-hidden="true" focusable="false"';
		return '<svg class="tq-badge-gem tq-badge-gem--' . esc_attr( $badge ) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48"' . $a11y . '>'
			. '<path d="M24 3 45 24 24 45 3 24Z" fill="' . esc_attr( $c[0] ) . '" stroke="' . esc_attr( $c[1] ) . '" stroke-width="2.5" stroke-linejoin="round"/>'
			. '<path d="M24 3 33 24 24 45 15 24Z" fill="#FFFFFF" fill-opacity=".28"/>'
			. '<path d="M3 24H45" stroke="#FFFFFF" stroke-opacity=".45" stroke-width="1.5"/>'
			. '</svg>';
	}
}
