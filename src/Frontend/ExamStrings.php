<?php
/**
 * 0.13.0: strings for assets/src/learner/exam.js.
 *
 * learner(): the challenge screens (intro, questions, waiting, result, earlier attempts) in kids
 * wording. Sent on every chapter page where the examination is on.
 * teacher(): the Examinations list and the marking screen. Sent ONLY to those who may review the
 * chapter. Neither holds any question, answer, criterion or model answer: those come from the REST
 * routes (learner view for learners, teacher view for the marking screen only).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamStrings {

	/**
	 * Learner strings.
	 *
	 * @param int $n Chapter number.
	 * @return array<string, mixed>
	 */
	public static function learner( $n ) {
		$n = max( 1, (int) $n );
		return array(
			'menu'            => __( 'Examination', 'tangnest-thinking-quest' ),
			/* translators: %d: chapter number. */
			'introTitle'      => sprintf( __( 'Chapter %d · Level-Up Challenge', 'tangnest-thinking-quest' ), $n ),
			'introPill'       => __( '10 questions · 100 marks', 'tangnest-thinking-quest' ),
			/* translators: %d: level number. */
			'coverEyebrow'    => sprintf( __( 'LEVEL %d GATEWAY', 'tangnest-thinking-quest' ), $n ),
			'coverTitle'      => __( 'Ready to prove how your robot moves?', 'tangnest-thinking-quest' ),
			'coverText'       => __( 'Plan. Predict. Debug. Explain. Show that you can think like a programmer and prepare to unlock your next level.', 'tangnest-thinking-quest' ),
			'pillQuestions'   => __( '10 questions', 'tangnest-thinking-quest' ),
			'pillPass'        => __( '70/100 to pass', 'tangnest-thinking-quest' ),
			'pillTeacher'     => __( 'Teacher reviews your explanations', 'tangnest-thinking-quest' ),
			/* translators: %d: next level number. */
			'introSmall'      => sprintf( __( 'Passing this written challenge and completing your verified practical work unlocks Level %d. If you do not pass yet, practise and try a different version.', 'tangnest-thinking-quest' ), $n + 1 ),
			/* translators: %d: chapter number. */
			'begin'           => sprintf( __( 'Begin Chapter %d Challenge', 'tangnest-thinking-quest' ), $n ),
			'continue'        => __( 'Continue your challenge', 'tangnest-thinking-quest' ),
			'demoNote'        => __( 'Demo: the real challenge starts here', 'tangnest-thinking-quest' ),
			'soonTitle'       => __( 'Examination', 'tangnest-thinking-quest' ),
			'soonText'        => __( 'The examination is not open yet. It is coming soon.', 'tangnest-thinking-quest' ),
			'lockedTitle'     => __( 'How to unlock your challenge', 'tangnest-thinking-quest' ),
			'lockedText'      => __( 'Your challenge opens when your teacher has verified all your practical work.', 'tangnest-thinking-quest' ),
			/* translators: 1: steps still to be verified, 2: all steps. */
			'lockedSteps'     => __( 'Activity steps still to be verified: %1$s of %2$s', 'tangnest-thinking-quest' ),
			/* translators: 1: stages still to be verified, 2: all stages. */
			'lockedStages'    => __( 'Project stages still to be verified: %1$s of %2$s', 'tangnest-thinking-quest' ),
			'lockedLink'      => __( 'Go to my activities', 'tangnest-thinking-quest' ),
			/* translators: %d: level number. */
			'qEyebrow'        => sprintf( __( 'LEVEL %d CHALLENGE · IN PROGRESS', 'tangnest-thinking-quest' ), $n ),
			'qTitle'          => __( 'Prove How the Robot Moves', 'tangnest-thinking-quest' ),
			/* translators: %s: answered questions. */
			'qPill'           => __( '%s/10 answers · 100 marks', 'tangnest-thinking-quest' ),
			'qIntro'          => __( 'Four multiple-choice, two predictions, two debugging questions and two written explanations. Save your draft.', 'tangnest-thinking-quest' ),
			/* translators: 1: question number, 2: kind of question. */
			'qHead'           => __( 'QUESTION %1$s · %2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: marks. */
			'qMarks'          => __( '%s marks', 'tangnest-thinking-quest' ),
			'kinds'           => array(
				'mc'         => __( 'MULTIPLE CHOICE', 'tangnest-thinking-quest' ),
				'prediction' => __( 'PREDICTION', 'tangnest-thinking-quest' ),
				'debug'      => __( 'DEBUGGING', 'tangnest-thinking-quest' ),
				'writing'    => __( 'WRITTEN EXPLANATION', 'tangnest-thinking-quest' ),
			),
			'blocks'          => __( 'Blocks', 'tangnest-thinking-quest' ),
			'placeholder'     => __( 'Explain your reasoning clearly...', 'tangnest-thinking-quest' ),
			/* translators: 1: characters typed, 2: maximum characters. */
			'counter'         => __( '%1$s / %2$s characters', 'tangnest-thinking-quest' ),
			'saveDraft'       => __( 'Save draft', 'tangnest-thinking-quest' ),
			'saving'          => __( 'Saving…', 'tangnest-thinking-quest' ),
			'saved'           => __( 'Draft saved', 'tangnest-thinking-quest' ),
			'saveFailed'      => __( 'Your draft could not be saved. Check your connection and try again.', 'tangnest-thinking-quest' ),
			'submit'          => __( 'Submit challenge', 'tangnest-thinking-quest' ),
			/* translators: %s: question numbers, for example "2, 5". */
			'unanswered'      => __( 'Answer every question before you submit. Still to answer: %s', 'tangnest-thinking-quest' ),
			'confirmTitle'    => __( 'Submit your challenge?', 'tangnest-thinking-quest' ),
			'confirmSubmit'   => __( 'Answers will be locked for teacher review.', 'tangnest-thinking-quest' ),
			'confirmYes'      => __( 'Submit challenge', 'tangnest-thinking-quest' ),
			'cancel'          => __( 'Cancel', 'tangnest-thinking-quest' ),
			/* translators: %d: chapter number. */
			'resultTitle'     => sprintf( __( 'Chapter %d · Challenge Result', 'tangnest-thinking-quest' ), $n ),
			'waitingPill'     => __( 'Awaiting teacher review', 'tangnest-thinking-quest' ),
			'waitingHead'     => __( 'Your challenge has been submitted!', 'tangnest-thinking-quest' ),
			'waitingText'     => __( 'Your teacher will review your written answers. Return here to see your results.', 'tangnest-thinking-quest' ),
			'viewSubmitted'   => __( 'View submitted answers', 'tangnest-thinking-quest' ),
			'hideAnswers'     => __( 'Hide answers', 'tangnest-thinking-quest' ),
			'yourAnswer'      => __( 'Your answer', 'tangnest-thinking-quest' ),
			'noAnswer'        => __( 'No answer', 'tangnest-thinking-quest' ),
			'reviewedPill'    => __( 'Teacher reviewed', 'tangnest-thinking-quest' ),
			'passHead'        => __( 'Congratulations! You succeeded!', 'tangnest-thinking-quest' ),
			/* translators: %d: next level number. */
			'passText'        => sprintf( __( 'You passed the written challenge! Finish your teacher-verified practical work to unlock Level %d.', 'tangnest-thinking-quest' ), $n + 1 ),
			/* translators: %d: next level number. */
			'eligibleText'    => sprintf( __( 'You have earned access to the Level %d gateway. Well done!', 'tangnest-thinking-quest' ), $n + 1 ),
			'failHead'        => __( 'Sorry, you have not passed the challenge yet.', 'tangnest-thinking-quest' ),
			'failText'        => __( 'Go back and practise what you found difficult. When you are ready, take another challenge with new questions.', 'tangnest-thinking-quest' ),
			/* translators: %s: score. */
			'score'           => __( '%s/100', 'tangnest-thinking-quest' ),
			/* translators: 1: automatic marks, 2: maximum, 3: written marks, 4: maximum. */
			'split'           => __( 'Automatic: %1$s/%2$s · Written reasoning: %3$s/%4$s', 'tangnest-thinking-quest' ),
			/* translators: 1: question number, 2: marks, 3: maximum. */
			'writtenBox'      => __( 'Question %1$s: %2$s/%3$s', 'tangnest-thinking-quest' ),
			'teacherSaid'     => __( 'Your teacher wrote', 'tangnest-thinking-quest' ),
			'viewReviewed'    => __( 'View reviewed answers', 'tangnest-thinking-quest' ),
			'correct'         => __( 'Correct', 'tangnest-thinking-quest' ),
			'notCorrect'      => __( 'Not correct', 'tangnest-thinking-quest' ),
			/* translators: 1: marks, 2: maximum. */
			'marksOf'         => __( '%1$s/%2$s marks', 'tangnest-thinking-quest' ),
			'again'           => __( 'Take Another Challenge', 'tangnest-thinking-quest' ),
			'againConfirm'    => __( 'Your earlier attempt will be kept in the history. Start a new challenge with new questions?', 'tangnest-thinking-quest' ),
			'againYes'        => __( 'Start a new challenge', 'tangnest-thinking-quest' ),
			/* translators: %d: next level number. */
			'nextLevel'       => sprintf( __( 'Go to Level %d', 'tangnest-thinking-quest' ), $n + 1 ),
			/* translators: %d: next chapter number. */
			'nextLevelTitle'  => sprintf( __( 'Chapter %d is being prepared', 'tangnest-thinking-quest' ), $n + 1 ),
			'earlier'         => __( 'My earlier attempts', 'tangnest-thinking-quest' ),
			/* translators: %s: attempt number. */
			'attemptN'        => __( 'Attempt %s', 'tangnest-thinking-quest' ),
			'passedShort'     => __( 'Passed', 'tangnest-thinking-quest' ),
			'notYet'          => __( 'Not yet', 'tangnest-thinking-quest' ),
			'waitingShort'    => __( 'Waiting for your teacher', 'tangnest-thinking-quest' ),
			'backToResult'    => __( 'Back to my latest result', 'tangnest-thinking-quest' ),
			'earlierView'     => __( 'An earlier attempt (read only)', 'tangnest-thinking-quest' ),
			'loading'         => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'      => __( 'This page could not be loaded. Check your connection and try again.', 'tangnest-thinking-quest' ),
			'signIn'          => __( 'Please log in again to continue.', 'tangnest-thinking-quest' ),
			'retry'           => __( 'Try again', 'tangnest-thinking-quest' ),
			'locked409'       => __( 'Your answers are already locked for teacher review.', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Teacher strings (reviewers only).
	 *
	 * @param int $n Chapter number.
	 * @return array<string, mixed>
	 */
	public static function teacher( $n ) {
		$n = max( 1, (int) $n );
		return array(
			'lTitle'         => __( 'Examinations', 'tangnest-thinking-quest' ),
			'lEyebrow'       => __( 'Assessment', 'tangnest-thinking-quest' ),
			'lIntro'         => __( 'Challenge attempts of your learners. Written answers waiting for marks come first.', 'tangnest-thinking-quest' ),
			'lSoon'          => __( 'The examination is coming soon: upload the checked chapter file on the Private content page to open it.', 'tangnest-thinking-quest' ),
			'colLearner'     => __( 'Learner', 'tangnest-thinking-quest' ),
			'colStatus'      => __( 'Status', 'tangnest-thinking-quest' ),
			'colAttempts'    => __( 'Attempts', 'tangnest-thinking-quest' ),
			'colProgression' => __( 'Progression', 'tangnest-thinking-quest' ),
			'status'         => array(
				'locked'      => __( 'Locked', 'tangnest-thinking-quest' ),
				'ready'       => __( 'Ready to begin', 'tangnest-thinking-quest' ),
				'in_progress' => __( 'In progress', 'tangnest-thinking-quest' ),
				'waiting'     => __( 'Waiting for marks', 'tangnest-thinking-quest' ),
				'released'    => __( 'Released', 'tangnest-thinking-quest' ),
			),
			/* translators: %s: date. */
			'since'          => __( 'since %s', 'tangnest-thinking-quest' ),
			/* translators: %s: score. */
			'releasedPass'   => __( '%s/100 · passed', 'tangnest-thinking-quest' ),
			/* translators: %s: score. */
			'releasedFail'   => __( '%s/100 · not passed', 'tangnest-thinking-quest' ),
			'draftMarks'     => __( 'Draft marks saved', 'tangnest-thinking-quest' ),
			'mark'           => __( 'Mark', 'tangnest-thinking-quest' ),
			'open'           => __( 'Open', 'tangnest-thinking-quest' ),
			'eligible'       => __( 'Eligible', 'tangnest-thinking-quest' ),
			'notYet'         => __( 'Not yet', 'tangnest-thinking-quest' ),
			'noLearners'     => __( 'No learners are enrolled in this course yet.', 'tangnest-thinking-quest' ),
			/* translators: %d: chapter number. */
			'mTitle'         => sprintf( __( 'Mark Chapter %d Examination', 'tangnest-thinking-quest' ), $n ),
			/* translators: 1: learner name, 2: attempt number. */
			'mSub'           => __( '%1$s · Attempt %2$s', 'tangnest-thinking-quest' ),
			'back'           => __( 'Back to Examinations', 'tangnest-thinking-quest' ),
			/* translators: 1: automatic marks, 2: maximum. */
			'autoPanel'      => __( 'Automatically scored questions · %1$s/%2$s', 'tangnest-thinking-quest' ),
			/* translators: 1: question number. */
			'qN'             => __( 'Q%s', 'tangnest-thinking-quest' ),
			'learnerChose'   => __( 'Learner:', 'tangnest-thinking-quest' ),
			'correctOption'  => __( 'Correct:', 'tangnest-thinking-quest' ),
			'noAnswer'       => __( 'No answer', 'tangnest-thinking-quest' ),
			/* translators: 1: points, 2: maximum. */
			'points'         => __( '%1$s/%2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: question number. */
			'writtenPanel'   => __( 'Question %s · Written explanation', 'tangnest-thinking-quest' ),
			'learnerAnswer'  => __( 'Learner’s answer', 'tangnest-thinking-quest' ),
			'reference'      => __( 'Teacher reference:', 'tangnest-thinking-quest' ),
			/* translators: %s: criterion number. */
			'criterionN'     => __( 'Criterion %s', 'tangnest-thinking-quest' ),
			'legend'         => __( '0 = missing · 1-4 = partial · 5 = fully demonstrated', 'tangnest-thinking-quest' ),
			'choose'         => __( '–', 'tangnest-thinking-quest' ),
			'comment'        => __( 'Comment for the learner', 'tangnest-thinking-quest' ),
			'commentHint'    => __( 'Required before release (up to 1000 characters). Write kindly: say what went well and one thing to try next.', 'tangnest-thinking-quest' ),
			'finalPanel'     => __( 'Final score', 'tangnest-thinking-quest' ),
			/* translators: %s: total. */
			'finalScore'     => __( '%s/100', 'tangnest-thinking-quest' ),
			'met'            => __( 'Benchmark met', 'tangnest-thinking-quest' ),
			'below'          => __( 'Below benchmark', 'tangnest-thinking-quest' ),
			/* translators: 1: automatic marks, 2: maximum, 3: written marks, 4: maximum. */
			'objective'      => __( 'Objective %1$s/%2$s · Written %3$s/%4$s', 'tangnest-thinking-quest' ),
			'saveDraft'      => __( 'Save as draft', 'tangnest-thinking-quest' ),
			'release'        => __( 'Release result', 'tangnest-thinking-quest' ),
			'releaseConfirm' => __( 'Release this result and both comments to the learner?', 'tangnest-thinking-quest' ),
			'releaseYes'     => __( 'Release result', 'tangnest-thinking-quest' ),
			'cancel'         => __( 'Cancel', 'tangnest-thinking-quest' ),
			'draftSaved'     => __( 'Draft saved. The learner sees nothing new yet.', 'tangnest-thinking-quest' ),
			'released'       => __( 'Result released to the learner.', 'tangnest-thinking-quest' ),
			'needAll'        => __( 'Give every criterion a mark and write a comment for each written answer before you release.', 'tangnest-thinking-quest' ),
			'readOnly'       => __( 'This result was released and can no longer be changed.', 'tangnest-thinking-quest' ),
			/* translators: 1: date, 2: teacher name. */
			'releasedOn'     => __( 'Released %1$s by %2$s', 'tangnest-thinking-quest' ),
			'notSubmitted'   => __( 'The learner has not submitted this attempt yet.', 'tangnest-thinking-quest' ),
			'saveFailed'     => __( 'Could not save. Check your connection and try again.', 'tangnest-thinking-quest' ),
			'forbidden'      => __( 'You cannot open this attempt.', 'tangnest-thinking-quest' ),
			/* translators: %s: number of attempts waiting. */
			'chipWaiting'    => __( 'Exams · %s waiting', 'tangnest-thinking-quest' ),
			/* translators: %s: number of attempts waiting. */
			'cardWaiting'    => __( '%s waiting for marks', 'tangnest-thinking-quest' ),
			/* translators: %s: learners with a released result. */
			'cardReleased'   => __( '%s released', 'tangnest-thinking-quest' ),
			'cardOpen'       => __( 'Open Examinations', 'tangnest-thinking-quest' ),
			'taskExam'       => __( 'Examination', 'tangnest-thinking-quest' ),
			/* translators: 1: waiting, 2: released. */
			'taskExamSub'    => __( '%1$s waiting · %2$s released', 'tangnest-thinking-quest' ),
			'lvTitle'        => __( 'Examination', 'tangnest-thinking-quest' ),
			'lvNone'         => __( 'No challenge attempts yet.', 'tangnest-thinking-quest' ),
			'lvSoon'         => __( 'The examination is coming soon.', 'tangnest-thinking-quest' ),
			/* translators: %s: attempt number. */
			'attemptN'       => __( 'Attempt %s', 'tangnest-thinking-quest' ),
			'statusDraft'    => __( 'In progress', 'tangnest-thinking-quest' ),
			'statusWaiting'  => __( 'Waiting for marks', 'tangnest-thinking-quest' ),
		);
	}
}
