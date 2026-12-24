<?php
/**
 * Learner-facing wording of a chapter home that is not activity content (0.3.1, from the
 * approved V1.5 Chapter 1 home): the line under the title, the age pill, the hero card, the
 * progress texts, and the Phase 2 and Phase 3 cards. Translatable.
 *
 * The activity rows come from the published content. `activities` here is only a fallback
 * for when no content is published (or the database update has not finished): plain text,
 * shown with "Opening soon". Only chapter-01 has an outline; any other chapter gets empty
 * values and shows its title only.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ChapterOutline {

	/**
	 * @param string $slug Chapter slug, for example "chapter-01".
	 * @return array{
	 *   tagline: string, ages: string,
	 *   start: array{eyebrow: string, lines: string[], text: string}|null,
	 *   progress: array{text: string, note: string}|null,
	 *   project: array{pill: string, icon: string, title: string, text: string, note: string}|null,
	 *   exam: array{pill: string, text: string}|null,
	 *   activities: array<int, array{icon: string, title: string, text: string}>
	 * }
	 */
	public static function for_slug( $slug ) {
		switch ( (string) $slug ) {
			case 'chapter-01':
				return array(
					'tagline'    => __( 'Think clearly → Communicate clearly → Execute ideas through coding → Learn from evidence.', 'tangnest-thinking-quest' ),
					'ages'       => __( 'Ages 11–14', 'tangnest-thinking-quest' ),
					'start'      => array(
						'eyebrow' => __( 'Start here · Grid Map', 'tangnest-thinking-quest' ),
						'lines'   => array(
							__( 'Build a plan.', 'tangnest-thinking-quest' ),
							__( 'Run the code.', 'tangnest-thinking-quest' ),
							__( 'Explain the result.', 'tangnest-thinking-quest' ),
						),
						'text'    => __( 'Explore three robot missions, answer six thinking questions, complete your seven-stage project and take your level-up challenge.', 'tangnest-thinking-quest' ),
					),
					'progress'   => array(
						'text' => __( 'Complete your missions, share your evidence, and see your teacher\'s feedback as you work toward the next level.', 'tangnest-thinking-quest' ),
						'note' => __( 'Your chapter journey begins here. Plan carefully, experiment, and explain what you learn.', 'tangnest-thinking-quest' ),
					),
					'project'    => array(
						'pill'  => __( 'Seven thinking stages', 'tangnest-thinking-quest' ),
						'icon'  => "\u{1F3F0}", // Castle.
						'title' => __( 'Mission: Castle Explorer', 'tangnest-thinking-quest' ),
						'text'  => __( 'On the Castle Crasher Playground, visit three, four or five castles without touching them, then return to the starting position facing your original direction. Use only connected Drive For and Turn For blocks. The precise safe stopping points must be checked in VEXcode VR.', 'tangnest-thinking-quest' ),
						'note'  => __( '🔒 Complete teacher verification of all three activities to unlock the chapter project.', 'tangnest-thinking-quest' ),
						// 0.4.0, V1.5 wording once the project screens exist.
						'note_explore' => __( '🔒 Complete teacher verification of all three activities to unlock the chapter project. You can explore the stages and save drafts now.', 'tangnest-thinking-quest' ),
						'note_open'    => __( '🔓 All three activities have been verified. Your seven-stage project is available.', 'tangnest-thinking-quest' ),
					),
					'exam'       => array(
						'pill' => __( '10 questions · 100 marks', 'tangnest-thinking-quest' ),
						'text' => __( 'Four multiple-choice, two predictions, two debugging questions and two written explanations. Objective responses are automatically marked after submission; the teacher reviews written answers.', 'tangnest-thinking-quest' ),
					),
					'activities' => array(
						array(
							'icon'  => "\u{1F697}", // Car.
							'title' => __( 'Testing the Drive For Block', 'tangnest-thinking-quest' ),
							'text'  => __( 'Discover how Drive For controls distance and direction.', 'tangnest-thinking-quest' ),
						),
						array(
							'icon'  => "\u{1F504}", // Arrows in a circle.
							'title' => __( 'Testing the Turn For Block', 'tangnest-thinking-quest' ),
							'text'  => __( 'Discover how Turn For changes the way a robot is facing.', 'tangnest-thinking-quest' ),
						),
						array(
							'icon'  => "\u{1F9E9}", // Puzzle piece.
							'title' => __( 'Combining Drives and Turns', 'tangnest-thinking-quest' ),
							'text'  => __( 'Join the blocks into an algorithm and test it on the Grid Map.', 'tangnest-thinking-quest' ),
						),
					),
				);
		}

		return array(
			'tagline'    => '',
			'ages'       => '',
			'start'      => null,
			'progress'   => null,
			'project'    => null,
			'exam'       => null,
			'activities' => array(),
		);
	}
}
