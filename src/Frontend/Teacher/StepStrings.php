<?php
/**
 * 0.9.0: words for step reviews (teacher workspace and the learner's step chips), sent to
 * work.js / review.js only while step reviews are on (ChapterShortcode::work_attr()).
 *
 * The learner never sees the internal state names: the chips use the words below.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Teacher;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class StepStrings {

	/**
	 * @return array<string, mixed>
	 */
	public static function all() {
		return array(
			'names'          => array(
				'predict' => __( 'Predict', 'tangnest-thinking-quest' ),
				'test'    => __( 'Test', 'tangnest-thinking-quest' ),
				'check'   => __( 'Check', 'tangnest-thinking-quest' ),
				'stage'   => __( 'Stage', 'tangnest-thinking-quest' ),
			),
			// Learner chips (correction 6).
			'chips'          => array(
				'ready'    => __( 'Sent to teacher', 'tangnest-thinking-quest' ),
				'clarify'  => __( 'Your teacher asked a question', 'tangnest-thinking-quest' ),
				'replied'  => __( 'Waiting for your teacher', 'tangnest-thinking-quest' ),
				'revise'   => __( 'Please improve this step', 'tangnest-thinking-quest' ),
				'verified' => __( 'Verified', 'tangnest-thinking-quest' ),
			),
			'learnerHead'    => __( 'Your teacher’s review, step by step', 'tangnest-thinking-quest' ),
			'teacherWrote'   => __( 'Your teacher wrote:', 'tangnest-thinking-quest' ),
			'teacherAsked'   => __( 'Your teacher asked:', 'tangnest-thinking-quest' ),
			'youReplied'     => __( 'You replied:', 'tangnest-thinking-quest' ),
			'replyLabel'     => __( 'Your reply', 'tangnest-thinking-quest' ),
			'replyMore'      => __( 'Add another reply', 'tangnest-thinking-quest' ),
			'replySend'      => __( 'Send reply', 'tangnest-thinking-quest' ),
			'replySending'   => __( 'Sending…', 'tangnest-thinking-quest' ),
			'replySent'      => __( 'Your reply was sent to your teacher.', 'tangnest-thinking-quest' ),
			'replyEmpty'     => __( 'Write your reply first.', 'tangnest-thinking-quest' ),
			/* translators: %s: largest number of characters. */
			'replyTooLong'   => __( 'Your reply is too long (%s characters at most).', 'tangnest-thinking-quest' ),
			'replyFailed'    => __( 'Your reply was not sent. Check your connection, then try again.', 'tangnest-thinking-quest' ),
			'replyClosed'    => __( 'This question is closed. Reload the page to see the latest.', 'tangnest-thinking-quest' ),
			'stepKept'       => __( 'Your teacher has accepted this step, so it stays as it is.', 'tangnest-thinking-quest' ),
			'projectLocked'  => __( 'Your project opens once all 3 activities are verified. Nothing was saved.', 'tangnest-thinking-quest' ),
			'fileLocked'     => __( 'The evidence file belongs to the Test step, which your teacher has accepted.', 'tangnest-thinking-quest' ),

			// Teacher workspace.
			'overview'       => __( 'Overview', 'tangnest-thinking-quest' ),
			'overviewTitle'  => __( 'Class overview', 'tangnest-thinking-quest' ),
			/* translators: 1: chapter name, 2: number of learners. */
			'overviewSub'    => __( '%1$s · %2$s learners started', 'tangnest-thinking-quest' ),
			/* translators: %s: chapter name. */
			'overviewSubOne' => __( '%s · 1 learner started', 'tangnest-thinking-quest' ),
			'cardLearners'   => __( 'Learners', 'tangnest-thinking-quest' ),
			'roster'         => __( 'View class roster', 'tangnest-thinking-quest' ),
			'cardActs'       => __( 'Activities', 'tangnest-thinking-quest' ),
			'subActs'        => __( 'Activities submitted', 'tangnest-thinking-quest' ),
			'cardProjects'   => __( 'My projects', 'tangnest-thinking-quest' ),
			'subProjects'    => __( 'Projects submitted', 'tangnest-thinking-quest' ),
			'cardExams'      => __( 'Examinations', 'tangnest-thinking-quest' ),
			'comingSoon'     => __( 'Coming soon', 'tangnest-thinking-quest' ),
			'soon'           => __( 'Soon', 'tangnest-thinking-quest' ),
			'attention'      => __( 'Needs my attention', 'tangnest-thinking-quest' ),
			'tabs'           => array(
				'ready'   => __( 'Ready', 'tangnest-thinking-quest' ),
				'clarify' => __( 'Clarify', 'tangnest-thinking-quest' ),
				'revise'  => __( 'Revise', 'tangnest-thinking-quest' ),
				'replies' => __( 'Replies', 'tangnest-thinking-quest' ),
			),
			/* translators: 1: tab name, 2: number of items. */
			'tabItems'       => __( '%1$s · %2$s items', 'tangnest-thinking-quest' ),
			/* translators: 1: tab name, 2: number of steps. */
			'tabSteps'       => __( '%1$s · %2$s steps', 'tangnest-thinking-quest' ),
			/* translators: %s: tab name. */
			'tabItemsOne'    => __( '%s · 1 item', 'tangnest-thinking-quest' ),
			/* translators: %s: tab name. */
			'tabStepsOne'    => __( '%s · 1 step', 'tangnest-thinking-quest' ),
			'colLearner'     => __( 'Learner', 'tangnest-thinking-quest' ),
			'colItem'        => __( 'Review item', 'tangnest-thinking-quest' ),
			'colWhen'        => __( 'When', 'tangnest-thinking-quest' ),
			'open'           => __( 'Open', 'tangnest-thinking-quest' ),
			'viewQueue'      => __( 'View queue', 'tangnest-thinking-quest' ),
			'emptyTab'       => __( 'Nothing waiting here.', 'tangnest-thinking-quest' ),
			/* translators: 1: item name, 2: number of steps. */
			'stepsReady'     => __( '%1$s · %2$s steps ready', 'tangnest-thinking-quest' ),
			/* translators: %s: item name. */
			'stepReady'      => __( '%s · 1 step ready', 'tangnest-thinking-quest' ),
			/* translators: 1: item name, 2: step name. */
			'itemStep'       => __( '%1$s · %2$s', 'tangnest-thinking-quest' ),
			'progress'       => __( 'Chapter progress', 'tangnest-thinking-quest' ),
			'meeting'        => __( 'Learners meeting the requirements', 'tangnest-thinking-quest' ),
			'eligible'       => __( 'Eligible', 'tangnest-thinking-quest' ),
			'barActs'        => __( 'Activities verified', 'tangnest-thinking-quest' ),
			'barProjects'    => __( 'Projects verified', 'tangnest-thinking-quest' ),
			'barExams'       => __( 'Exams marked', 'tangnest-thinking-quest' ),
			'barBadges'      => __( 'Badges awarded', 'tangnest-thinking-quest' ),
			'byTask'         => __( 'Review by task', 'tangnest-thinking-quest' ),
			'taskStages'     => __( 'Project stages', 'tangnest-thinking-quest' ),
			'taskWritten'    => __( 'Written questions', 'tangnest-thinking-quest' ),
			'taskWrittenSub' => __( 'Check questions across activities', 'tangnest-thinking-quest' ),
			'activities'     => __( 'Activities', 'tangnest-thinking-quest' ),
			'projects'       => __( 'My projects', 'tangnest-thinking-quest' ),
			'queueIntro'     => __( 'Oldest waiting first. Open a row to review it.', 'tangnest-thinking-quest' ),
			/* translators: 1: page, 2: pages. */
			'pageOf'         => __( 'Page %1$s of %2$s', 'tangnest-thinking-quest' ),
			'prev'           => __( 'Previous', 'tangnest-thinking-quest' ),
			'next'           => __( 'Next', 'tangnest-thinking-quest' ),
			'backOverview'   => __( '← Overview', 'tangnest-thinking-quest' ),
			'justNow'        => __( 'just now', 'tangnest-thinking-quest' ),
			/* translators: %s: minutes. */
			'minAgo'         => __( '%s min ago', 'tangnest-thinking-quest' ),
			/* translators: %s: hours. */
			'hoursAgo'       => __( '%s h ago', 'tangnest-thinking-quest' ),
			'dayAgo'         => __( '1 day ago', 'tangnest-thinking-quest' ),
			/* translators: %s: days. */
			'daysAgo'        => __( '%s days ago', 'tangnest-thinking-quest' ),
			'states'         => array(
				'not_started' => __( 'Not started', 'tangnest-thinking-quest' ),
				'in_progress' => __( 'In progress', 'tangnest-thinking-quest' ),
				'ready'       => __( 'Ready', 'tangnest-thinking-quest' ),
				'clarify'     => __( 'Question sent', 'tangnest-thinking-quest' ),
				'replied'     => __( 'Learner replied', 'tangnest-thinking-quest' ),
				'revise'      => __( 'Sent back to improve', 'tangnest-thinking-quest' ),
				'verified'    => __( 'Verified', 'tangnest-thinking-quest' ),
			),
			'filters'        => array(
				'waiting'     => __( 'Waiting', 'tangnest-thinking-quest' ),
				'clarify'     => __( 'Question sent', 'tangnest-thinking-quest' ),
				'revision'    => __( 'Improving', 'tangnest-thinking-quest' ),
				'verified'    => __( 'Verified', 'tangnest-thinking-quest' ),
				'not_started' => __( 'Not started', 'tangnest-thinking-quest' ),
				'all'         => __( 'All', 'tangnest-thinking-quest' ),
			),
			'stepsTitle'     => __( 'Review by step', 'tangnest-thinking-quest' ),
			'verify'         => __( 'Verify step', 'tangnest-thinking-quest' ),
			'clarify'        => __( 'Ask a question', 'tangnest-thinking-quest' ),
			'revise'         => __( 'Ask to improve', 'tangnest-thinking-quest' ),
			'reopen'         => __( 'Reopen step', 'tangnest-thinking-quest' ),
			'reopenOpen'     => __( 'Reopen this step…', 'tangnest-thinking-quest' ),
			/* translators: %s: step name. */
			'commentFor'     => __( 'Your comment on %s', 'tangnest-thinking-quest' ),
			'verbatim'       => __( 'The learner reads this exactly as you write it. Type it yourself; do not paste answers or teaching notes.', 'tangnest-thinking-quest' ),
			'needComment'    => __( 'Write a comment first: the learner needs to know what to do.', 'tangnest-thinking-quest' ),
			'yourQuestion'   => __( 'Your question:', 'tangnest-thinking-quest' ),
			'learnerReply'   => __( 'Learner’s reply:', 'tangnest-thinking-quest' ),
			'lastComment'    => __( 'Last comment:', 'tangnest-thinking-quest' ),
			'legacy'         => __( 'Reviewed as a whole before step reviews.', 'tangnest-thinking-quest' ),
			'waitLearner'    => __( 'Waiting for the learner.', 'tangnest-thinking-quest' ),
			'notSent'        => __( 'Not sent yet.', 'tangnest-thinking-quest' ),
			'reload'         => __( 'This page is out of date. Please reload it; nothing was saved.', 'tangnest-thinking-quest' ),
			/* translators: 1: step name, 2: learner name. */
			'savedStep'      => __( '%1$s saved for %2$s.', 'tangnest-thinking-quest' ),
			'writtenIntro'   => __( 'The Check step of each activity, learner by learner.', 'tangnest-thinking-quest' ),
			'chooseActivity' => __( 'Activity', 'tangnest-thinking-quest' ),
		);
	}
}
