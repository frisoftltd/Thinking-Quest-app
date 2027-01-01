<?php
/**
 * 0.14.0: progress report texts (teacher workspace only; learner pages never receive them).
 *
 * Placeholders filled in the browser are %s or %N$s (work.js fmt() fills nothing else).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportStrings {

	/**
	 * @param int $n Chapter number.
	 * @return array
	 */
	public static function teacher( $n ) {
		return array(
			'lTitle'       => __( 'Progress reports', 'tangnest-thinking-quest' ),
			'lIntro'       => __( 'Open an individual report to print or save as PDF.', 'tangnest-thinking-quest' ),
			'search'       => __( 'Search by name', 'tangnest-thinking-quest' ),
			'sortBy'       => __( 'Sort by', 'tangnest-thinking-quest' ),
			'sortName'     => __( 'Name', 'tangnest-thinking-quest' ),
			'sortVerified' => __( 'Verified (most first)', 'tangnest-thinking-quest' ),
			'colLearner'   => __( 'Learner', 'tangnest-thinking-quest' ),
			'colVerified'  => __( 'Verified', 'tangnest-thinking-quest' ),
			'colExam'      => __( 'Exam', 'tangnest-thinking-quest' ),
			'colBadges'    => __( 'Badges', 'tangnest-thinking-quest' ),
			'colProg'      => __( 'Progression', 'tangnest-thinking-quest' ),
			'colReport'    => __( 'Report', 'tangnest-thinking-quest' ),
			/* translators: 1: verified items, 2: all items. */
			'nOf'          => __( '%1$s/%2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: best released total (0..100). */
			'examTotal'    => __( '%s/100', 'tangnest-thinking-quest' ),
			'pending'      => __( 'Pending', 'tangnest-thinking-quest' ),
			'none'         => '—',
			'eligible'     => __( 'Eligible', 'tangnest-thinking-quest' ),
			'notYet'       => __( 'Not yet', 'tangnest-thinking-quest' ),
			'report'       => __( 'Report', 'tangnest-thinking-quest' ),
			/* translators: %s: learner's name. */
			'openReport'   => __( 'Open the progress report of %s', 'tangnest-thinking-quest' ),
			/* translators: %s: number of learners. */
			'nLearners'    => __( '%s learners', 'tangnest-thinking-quest' ),
			'nLearner'     => __( '1 learner', 'tangnest-thinking-quest' ),
			'noLearners'   => __( 'No learners are enrolled in this course yet.', 'tangnest-thinking-quest' ),
			'noMatch'      => __( 'No learner matches this search.', 'tangnest-thinking-quest' ),

			/* translators: %s: chapter number. */
			'rSub'         => sprintf( __( 'Chapter %s · Progress report', 'tangnest-thinking-quest' ), (int) $n ),
			'print'        => __( 'Print / Save PDF', 'tangnest-thinking-quest' ),
			'back'         => __( 'All progress reports', 'tangnest-thinking-quest' ),
			/* translators: 1: verified items, 2: all items. */
			'sumVerified'  => __( 'Verified · %1$s/%2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: best exam total out of 100, "Pending" or "—". */
			'sumExam'      => __( 'Exam · %s', 'tangnest-thinking-quest' ),
			/* translators: 1: badges earned, 2: all badges. */
			'sumBadges'    => __( 'Badges · %1$s/%2$s', 'tangnest-thinking-quest' ),
			'progEligible' => __( 'Eligible for the next chapter: activities, project and challenge are done.', 'tangnest-thinking-quest' ),
			'progNotYet'   => __( 'Not yet eligible for the next chapter.', 'tangnest-thinking-quest' ),
			'sections'     => __( 'Sections', 'tangnest-thinking-quest' ),
			'colSection'   => __( 'Section', 'tangnest-thinking-quest' ),
			'colStatus'    => __( 'Status', 'tangnest-thinking-quest' ),
			'colLevel'     => __( 'Evidence level', 'tangnest-thinking-quest' ),
			'status'       => array(
				'verified'    => __( 'Verified', 'tangnest-thinking-quest' ),
				'revise'      => __( 'Revise', 'tangnest-thinking-quest' ),
				'clarify'     => __( 'Clarify', 'tangnest-thinking-quest' ),
				'waiting'     => __( 'Waiting', 'tangnest-thinking-quest' ),
				'not_started' => __( 'Not started', 'tangnest-thinking-quest' ),
			),
			'levels'       => array(
				'independent' => __( 'Independent', 'tangnest-thinking-quest' ),
				'guided'      => __( 'After guiding questions', 'tangnest-thinking-quest' ),
			),
			'steps'        => array(
				'predict' => __( 'Predict', 'tangnest-thinking-quest' ),
				'test'    => __( 'Test', 'tangnest-thinking-quest' ),
				'check'   => __( 'Check', 'tangnest-thinking-quest' ),
			),
			/* translators: 1: activity number, 2: step name. */
			'secActStep'   => __( 'Activity %1$s · %2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'secAct'       => __( 'Activity %s', 'tangnest-thinking-quest' ),
			/* translators: %s: project stage number. */
			'secStage'     => __( 'Project stage %s', 'tangnest-thinking-quest' ),
			/* translators: %s: written question number (1 or 2). */
			'secExam'      => __( 'Level-Up Challenge · Written answer %s', 'tangnest-thinking-quest' ),
			/* translators: %s: badge name. */
			'secBadge'     => __( '%s badge', 'tangnest-thinking-quest' ),
			'badgeNames'   => BadgeStrings::names(),
			'history'      => __( 'History', 'tangnest-thinking-quest' ),
			'colDate'      => __( 'Date', 'tangnest-thinking-quest' ),
			'colDecision'  => __( 'Decision', 'tangnest-thinking-quest' ),
			'colReviewer'  => __( 'Reviewer', 'tangnest-thinking-quest' ),
			'decisions'    => array(
				'verified' => __( 'Verified', 'tangnest-thinking-quest' ),
				'clarify'  => __( 'Clarify', 'tangnest-thinking-quest' ),
				'revise'   => __( 'Revise', 'tangnest-thinking-quest' ),
				'reopened' => __( 'Reopened', 'tangnest-thinking-quest' ),
				'awarded'  => __( 'Badge awarded', 'tangnest-thinking-quest' ),
				'revoked'  => __( 'Badge revoked', 'tangnest-thinking-quest' ),
			),
			'noHistory'    => __( 'No reviews or badges yet.', 'tangnest-thinking-quest' ),
			'notes'        => __( 'Teacher notes', 'tangnest-thinking-quest' ),
			'noNotes'      => __( 'No comments yet.', 'tangnest-thinking-quest' ),
			'summary'      => __( 'Report summary', 'tangnest-thinking-quest' ),
			'summaryHelp'  => __( 'Saved when you leave the box, or with Save. It is printed with the report.', 'tangnest-thinking-quest' ),
			/* translators: 1: characters used, 2: maximum. */
			'counter'      => __( '%1$s / %2$s characters', 'tangnest-thinking-quest' ),
			'save'         => __( 'Save', 'tangnest-thinking-quest' ),
			'saving'       => __( 'Saving…', 'tangnest-thinking-quest' ),
			'saved'        => __( 'Saved', 'tangnest-thinking-quest' ),
			'notSaved'     => __( 'Not saved. Please try again.', 'tangnest-thinking-quest' ),
			/* translators: %s: maximum characters. */
			'tooLong'      => __( 'The summary can have at most %s characters.', 'tangnest-thinking-quest' ),
			/* translators: 1: date, 2: reviewer's name. */
			'lastSaved'    => __( 'Last saved %1$s by %2$s', 'tangnest-thinking-quest' ),
			'noSummary'    => __( 'No summary yet.', 'tangnest-thinking-quest' ),
			'learnerLink'  => __( 'Progress report', 'tangnest-thinking-quest' ),
			'loading'      => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'   => __( 'This could not be loaded. Please try again.', 'tangnest-thinking-quest' ),
			'retry'        => __( 'Try again', 'tangnest-thinking-quest' ),
			'forbidden'    => __( 'Only the teachers of this course can open progress reports.', 'tangnest-thinking-quest' ),
			'signIn'       => __( 'Please log in again.', 'tangnest-thinking-quest' ),
		);
	}
}
