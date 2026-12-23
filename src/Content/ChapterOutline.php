<?php
/**
 * Learner-facing outline of a chapter: the second part of the greeting and the quest stops.
 *
 * Plain text only (no links, activities, scores or progress). Only chapter-01 has an outline
 * now; any other chapter gets an empty lead and no stops, so the panel shows only the hero.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ChapterOutline {

	const TYPE_ACTIVITY = 'activity';
	const TYPE_PROJECT  = 'project';
	const TYPE_EXAM     = 'exam';

	/**
	 * @param string $slug Chapter slug, for example "chapter-01".
	 * @return array{lead: string, stops: array<int, array{type: string, icon: string, title: string, text: string}>}
	 */
	public static function for_slug( $slug ) {
		switch ( (string) $slug ) {
			case 'chapter-01':
				return array(
					'lead'  => __( 'Plan a route, test your ideas and guide your robot safely around the castles.', 'tangnest-thinking-quest' ),
					'stops' => array(
						array(
							'type'  => self::TYPE_ACTIVITY,
							'icon'  => "\u{1F697}", // Car.
							'title' => __( 'Testing the Drive For Block', 'tangnest-thinking-quest' ),
							'text'  => __( 'Discover how Drive For controls distance and direction.', 'tangnest-thinking-quest' ),
						),
						array(
							'type'  => self::TYPE_ACTIVITY,
							'icon'  => "\u{1F504}", // Arrows in a circle.
							'title' => __( 'Testing the Turn For Block', 'tangnest-thinking-quest' ),
							'text'  => __( 'Discover how Turn For changes the way a robot is facing.', 'tangnest-thinking-quest' ),
						),
						array(
							'type'  => self::TYPE_ACTIVITY,
							'icon'  => "\u{1F9E9}", // Puzzle piece.
							'title' => __( 'Combining Drives and Turns', 'tangnest-thinking-quest' ),
							'text'  => __( 'Join the blocks into an algorithm and test it on the Grid Map.', 'tangnest-thinking-quest' ),
						),
						array(
							'type'  => self::TYPE_PROJECT,
							'icon'  => "\u{1F3F0}", // Castle.
							'title' => __( 'Mission: Castle Explorer', 'tangnest-thinking-quest' ),
							'text'  => __( 'Your final project, in seven thinking stages.', 'tangnest-thinking-quest' ),
						),
						array(
							'type'  => self::TYPE_EXAM,
							'icon'  => "\u{1F4DD}", // Memo.
							'title' => __( 'Chapter Examination', 'tangnest-thinking-quest' ),
							'text'  => __( 'Ten questions to show what you have learned.', 'tangnest-thinking-quest' ),
						),
					),
				);
		}

		return array(
			'lead'  => '',
			'stops' => array(),
		);
	}
}
