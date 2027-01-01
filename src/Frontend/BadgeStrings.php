<?php
/**
 * 0.12.0: strings for assets/src/learner/badges.js.
 *
 * learner(): badge names and kids wording ("You earned", "Not yet", "Your teacher wrote"). Sent
 * on every page where badges are on.
 * teacher(): the guide's "Look for" and evidence help texts and the teacher screens. Sent ONLY to
 * those who may review the chapter: never part of a learner page or payload.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BadgeStrings {

	/**
	 * Badge names, in order.
	 *
	 * @return array<string, string>
	 */
	public static function names() {
		return array(
			'planner'    => __( 'Strategic Planner', 'tangnest-thinking-quest' ),
			'architect'  => __( 'Algorithm Architect', 'tangnest-thinking-quest' ),
			'detective'  => __( 'Evidence Detective', 'tangnest-thinking-quest' ),
			'solver'     => __( 'Problem Solver', 'tangnest-thinking-quest' ),
			'reflective' => __( 'Reflective Thinker', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Teacher-only help: "Look for" per badge (the guide's section 5 table).
	 *
	 * @return array<string, string>
	 */
	public static function look_for() {
		return array(
			'planner'    => __( 'Clear goal, relevant gap, manageable journeys and a reason for their order', 'tangnest-thinking-quest' ),
			'architect'  => __( 'Steps with correct order, distance, units, turns and a connection to the goal', 'tangnest-thinking-quest' ),
			'detective'  => __( 'A prediction, a real observation and a comparison that explains the result', 'tangnest-thinking-quest' ),
			'solver'     => __( 'A reasoned adjustment and retest or an explanation of how the learner ruled out a problem', 'tangnest-thinking-quest' ),
			'reflective' => __( 'A specific change in understanding and a justified next action', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Teacher-only help: the evidence column per badge.
	 *
	 * @return array<string, string>
	 */
	public static function evidence() {
		return array(
			'planner'    => __( 'Goal, Knowledge, Strategy', 'tangnest-thinking-quest' ),
			'architect'  => __( 'Strategy, Algorithm, Final Proof', 'tangnest-thinking-quest' ),
			'detective'  => __( 'Experiments and evidence', 'tangnest-thinking-quest' ),
			'solver'     => __( 'Experiments and proof', 'tangnest-thinking-quest' ),
			'reflective' => __( 'Reflection linked to earlier work', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Learner strings (and the shared ones). No criteria.
	 *
	 * @return array<string, string>
	 */
	public static function learner() {
		return array(
			'names'         => self::names(),
			'title'         => __( 'My badges', 'tangnest-thinking-quest' ),
			'eyebrow'       => __( 'Thinking badges', 'tangnest-thinking-quest' ),
			'intro'         => __( 'Your teacher gives a badge when your work shows a kind of thinking. Badges never lock or unlock anything.', 'tangnest-thinking-quest' ),
			/* translators: %s: chapter number. */
			'chapterN'      => __( 'Chapter %s', 'tangnest-thinking-quest' ),
			/* translators: 1: badges earned, 2: badges in a chapter. */
			'earnedOf'      => __( '%1$s of %2$s earned', 'tangnest-thinking-quest' ),
			'notYet'        => __( 'Not yet', 'tangnest-thinking-quest' ),
			'youEarned'     => __( 'You earned', 'tangnest-thinking-quest' ),
			'teacherWrote'  => __( 'Your teacher wrote', 'tangnest-thinking-quest' ),
			'history'       => __( 'My history', 'tangnest-thinking-quest' ),
			'notStarted'    => __( 'Not started', 'tangnest-thinking-quest' ),
			'noneYet'       => __( 'No badges yet. Keep thinking out loud in your work: your teacher is watching for great thinking.', 'tangnest-thinking-quest' ),
			/* translators: 1: badge name, 2: date. */
			'earnedA11y'    => __( '%1$s badge, earned %2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: badge name. */
			'notYetA11y'    => __( '%s badge, not yet earned', 'tangnest-thinking-quest' ),
			/* translators: %s: badge name. */
			'celebrate'     => __( 'You earned the %s badge!', 'tangnest-thinking-quest' ),
			'celebrateMore' => __( 'See my badges', 'tangnest-thinking-quest' ),
			'dismiss'       => __( 'Great!', 'tangnest-thinking-quest' ),
			'previewNote'   => __( 'This is a preview with sample badges. A learner sees the badges their teacher gave them here.', 'tangnest-thinking-quest' ),
			'sampleText'    => __( 'You explained clearly why your robot turned the wrong way and fixed it.', 'tangnest-thinking-quest' ),
			'loading'       => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'    => __( 'This could not be loaded. Please try again.', 'tangnest-thinking-quest' ),
			'retry'         => __( 'Try again', 'tangnest-thinking-quest' ),
			'signIn'        => __( 'Please sign in again.', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Teacher strings: help texts and the grid, award panel and roster.
	 *
	 * @return array<string, mixed>
	 */
	public static function teacher() {
		return array(
			'lookFor'       => self::look_for(),
			'evidenceOf'    => self::evidence(),
			'tTitle'        => __( 'Thinking badges', 'tangnest-thinking-quest' ),
			'tEyebrow'      => __( 'Assessment', 'tangnest-thinking-quest' ),
			'tIntro'        => __( 'Award a badge when verified work shows the thinking. Badges never open or close any step, project or exam.', 'tangnest-thinking-quest' ),
			'gridLabel'     => __( 'Badges of each learner in this chapter', 'tangnest-thinking-quest' ),
			'learner'       => __( 'Learner', 'tangnest-thinking-quest' ),
			'noLearners'    => __( 'No learners are enrolled in this course yet.', 'tangnest-thinking-quest' ),
			/* translators: 1: badge name, 2: learner name. */
			'awardSlot'     => __( 'Award %1$s to %2$s', 'tangnest-thinking-quest' ),
			/* translators: 1: badge name, 2: learner name, 3: date. */
			'earnedSlot'    => __( '%1$s, earned by %2$s on %3$s: details', 'tangnest-thinking-quest' ),
			'awardTitle'    => __( 'Award a badge', 'tangnest-thinking-quest' ),
			'detailsTitle'  => __( 'Badge details', 'tangnest-thinking-quest' ),
			'lookForLabel'  => __( 'Look for', 'tangnest-thinking-quest' ),
			'evidenceLabel' => __( 'Evidence', 'tangnest-thinking-quest' ),
			'teacherOnly'   => __( 'Only teachers see this help.', 'tangnest-thinking-quest' ),
			'pickEvidence'  => __( 'Verified work this badge rests on', 'tangnest-thinking-quest' ),
			'noEvidence'    => __( 'No verified work for this badge yet. Verify one of these project stages first.', 'tangnest-thinking-quest' ),
			/* translators: 1: stage number, 2: stage name. */
			'stageNamed'    => __( 'Stage %1$s: %2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: stage number. */
			'stageN'        => __( 'Project stage %s', 'tangnest-thinking-quest' ),
			'independence'  => __( 'How did the learner show it?', 'tangnest-thinking-quest' ),
			'ind_independent' => __( 'Independent', 'tangnest-thinking-quest' ),
			'ind_guided'    => __( 'After guiding questions', 'tangnest-thinking-quest' ),
			'directNote'    => __( 'Direct assistance: needs more evidence. If you gave the solution, do not award yet: give the learner another chance to show it.', 'tangnest-thinking-quest' ),
			'explanation'   => __( 'Explanation for the learner', 'tangnest-thinking-quest' ),
			'explainHint'   => __( 'Write to the learner in simple, kind words: what in their work shows this thinking.', 'tangnest-thinking-quest' ),
			/* translators: 1: minimum characters, 2: maximum characters. */
			'explainLimits' => __( 'Between %1$s and %2$s characters.', 'tangnest-thinking-quest' ),
			/* translators: 1: characters used, 2: maximum. */
			'counter'       => __( '%1$s / %2$s', 'tangnest-thinking-quest' ),
			'award'         => __( 'Award', 'tangnest-thinking-quest' ),
			'awarding'      => __( 'Awarding…', 'tangnest-thinking-quest' ),
			'awarded'       => __( 'Badge awarded. The learner will see it next time they open their dashboard.', 'tangnest-thinking-quest' ),
			'cancel'        => __( 'Cancel', 'tangnest-thinking-quest' ),
			'close'         => __( 'Close', 'tangnest-thinking-quest' ),
			'learnerWork'   => __( 'Learner\'s work', 'tangnest-thinking-quest' ),
			'pickToSee'     => __( 'Choose a piece of work to see it here.', 'tangnest-thinking-quest' ),
			'notSent'       => __( 'This work has not been sent yet.', 'tangnest-thinking-quest' ),
			'awardedBy'     => __( 'Awarded by', 'tangnest-thinking-quest' ),
			'awardedOn'     => __( 'Awarded on', 'tangnest-thinking-quest' ),
			'evidenceUsed'  => __( 'Evidence', 'tangnest-thinking-quest' ),
			'revoke'        => __( 'Revoke', 'tangnest-thinking-quest' ),
			'revokeReason'  => __( 'Reason for revoking (only teachers see it)', 'tangnest-thinking-quest' ),
			'revoking'      => __( 'Revoking…', 'tangnest-thinking-quest' ),
			'revoked'       => __( 'Badge revoked. The learner\'s slot is empty again.', 'tangnest-thinking-quest' ),
			'revokeOnly'    => __( 'Only the teacher who awarded this badge or an administrator with private access can revoke it.', 'tangnest-thinking-quest' ),
			'fixFields'     => __( 'Please check the highlighted fields.', 'tangnest-thinking-quest' ),
			'notSaved'      => __( 'This could not be saved. Please try again.', 'tangnest-thinking-quest' ),
			'awardButton'   => __( 'Award a badge', 'tangnest-thinking-quest' ),
			'pickBadge'     => __( 'Choose a badge to award', 'tangnest-thinking-quest' ),
			// Roster.
			'rTitle'        => __( 'My learners', 'tangnest-thinking-quest' ),
			'rEyebrow'      => __( 'Classroom', 'tangnest-thinking-quest' ),
			'rIntro'        => __( 'Everyone enrolled in this course. Open a learner to review all their work.', 'tangnest-thinking-quest' ),
			'search'        => __( 'Search by name', 'tangnest-thinking-quest' ),
			'sortBy'        => __( 'Sort by', 'tangnest-thinking-quest' ),
			'sortName'      => __( 'Name', 'tangnest-thinking-quest' ),
			'sortWaiting'   => __( 'Waiting items', 'tangnest-thinking-quest' ),
			'colProgress'   => __( 'Chapter progress', 'tangnest-thinking-quest' ),
			'colActivities' => __( 'Activities verified', 'tangnest-thinking-quest' ),
			'colStages'     => __( 'Project stages verified', 'tangnest-thinking-quest' ),
			'colWaiting'    => __( 'Waiting', 'tangnest-thinking-quest' ),
			'colUnread'     => __( 'Unread messages', 'tangnest-thinking-quest' ),
			'colBadges'     => __( 'Badges', 'tangnest-thinking-quest' ),
			'colProgression' => __( 'Progression', 'tangnest-thinking-quest' ), // 0.13.0
			'progEligible'  => __( 'Eligible', 'tangnest-thinking-quest' ),
			'progNotYet'    => __( 'Not yet', 'tangnest-thinking-quest' ),
			'colLast'       => __( 'Last activity', 'tangnest-thinking-quest' ),
			/* translators: 1: done, 2: total. */
			'nOf'           => __( '%1$s of %2$s', 'tangnest-thinking-quest' ),
			'never'         => __( 'No activity yet', 'tangnest-thinking-quest' ),
			'noMatch'       => __( 'No learner matches this search.', 'tangnest-thinking-quest' ),
			/* translators: %s: learner name. */
			'openLearner'   => __( 'Open %s\'s work', 'tangnest-thinking-quest' ),
			/* translators: %d: number of learners. */
			'nLearner'      => __( '1 learner', 'tangnest-thinking-quest' ),
			/* translators: %s: number of learners shown. */
			'nLearners'     => __( '%s learners', 'tangnest-thinking-quest' ),
		);
	}
}
