<?php
/**
 * 0.10.0: strings for assets/src/learner/live.js (learner Live classes page and teacher screen).
 * Kids wording on the learner side: "Join the class", "Opens at", "Finished".
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LiveStrings {

	/**
	 * @return array<string, string>
	 */
	public static function all() {
		return array(
			'title'          => __( 'Live classes', 'tangnest-thinking-quest' ),
			'eyebrow'        => __( 'My classes', 'tangnest-thinking-quest' ),
			'intro'          => __( 'Join your teacher and your class on Google Meet.', 'tangnest-thinking-quest' ),
			'teacherTitle'   => __( 'Live classes', 'tangnest-thinking-quest' ),
			'teacherEyebrow' => __( 'Classroom', 'tangnest-thinking-quest' ),
			'teacherIntro'   => __( 'Plan a class, paste its Google Meet link, and your learners see it on their Home and get a notification.', 'tangnest-thinking-quest' ),
			'loading'        => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'     => __( 'The live classes could not be loaded. Please reload the page.', 'tangnest-thinking-quest' ),
			'empty'          => __( 'No live class is planned yet. Your teacher will add one here.', 'tangnest-thinking-quest' ),
			'teacherEmpty'   => __( 'No live class is planned yet.', 'tangnest-thinking-quest' ),
			'readOnly'       => __( 'Student demo: this is what a learner sees. The Join button does not open here.', 'tangnest-thinking-quest' ),
			'next'           => __( 'Next class', 'tangnest-thinking-quest' ),
			'coming'         => __( 'Coming classes', 'tangnest-thinking-quest' ),
			/* translators: %s: number of past classes. */
			'past'           => __( 'Past classes (%s)', 'tangnest-thinking-quest' ),
			/* translators: 1: weekday, 2: date, 3: start time, 4: end time. */
			'when'           => __( '%1$s %2$s, %3$s to %4$s', 'tangnest-thinking-quest' ),
			/* translators: %s: minutes. */
			'length'         => __( '%s minutes', 'tangnest-thinking-quest' ),
			/* translators: %s: teacher's name. */
			'with'           => __( 'with %s', 'tangnest-thinking-quest' ),
			'join'           => __( 'Join the class', 'tangnest-thinking-quest' ),
			/* translators: %s: time, e.g. 16:50. */
			'opensAt'        => __( 'Opens at %s', 'tangnest-thinking-quest' ),
			'finished'       => __( 'Finished', 'tangnest-thinking-quest' ),
			'cancelled'      => __( 'Cancelled', 'tangnest-thinking-quest' ),
			'nowOn'          => __( 'On now', 'tangnest-thinking-quest' ),
			'newTab'         => __( '(opens in a new tab)', 'tangnest-thinking-quest' ),
			'course'         => __( 'Course', 'tangnest-thinking-quest' ),
			'plan'           => __( 'Plan a live class', 'tangnest-thinking-quest' ),
			'editTitle'      => __( 'Change the live class', 'tangnest-thinking-quest' ),
			'edit'           => __( 'Edit', 'tangnest-thinking-quest' ),
			/* translators: %s: class title. */
			'editAria'       => __( 'Edit %s', 'tangnest-thinking-quest' ),
			'cancel'         => __( 'Cancel class', 'tangnest-thinking-quest' ),
			/* translators: %s: class title. */
			'cancelAria'     => __( 'Cancel %s', 'tangnest-thinking-quest' ),
			'confirmTitle'   => __( 'Cancel this live class?', 'tangnest-thinking-quest' ),
			'confirmText'    => __( 'Cancel this live class? Your learners get a notification. It stays in the list as cancelled.', 'tangnest-thinking-quest' ),
			'confirmYes'     => __( 'Yes, cancel it', 'tangnest-thinking-quest' ),
			'confirmNo'      => __( 'Keep it', 'tangnest-thinking-quest' ),
			'cancelledDone'  => __( 'The live class was cancelled. Your learners were told.', 'tangnest-thinking-quest' ),
			'plannedDone'    => __( 'The live class is planned. Your learners were told.', 'tangnest-thinking-quest' ),
			'changedDone'    => __( 'The live class was saved.', 'tangnest-thinking-quest' ),
			'saveFailed'     => __( 'The live class could not be saved. Please try again.', 'tangnest-thinking-quest' ),
			'fixFields'      => __( 'Please check the marked fields.', 'tangnest-thinking-quest' ),
			/* translators: %s: chapter title. */
			'defaultTitle'   => __( 'Live class: %s', 'tangnest-thinking-quest' ),
			'fTitle'         => __( 'Title', 'tangnest-thinking-quest' ),
			'fDate'          => __( 'Date', 'tangnest-thinking-quest' ),
			'fTime'          => __( 'Start time', 'tangnest-thinking-quest' ),
			'fLength'        => __( 'Length', 'tangnest-thinking-quest' ),
			'fMeet'          => __( 'Google Meet link', 'tangnest-thinking-quest' ),
			'fNote'          => __( 'Note for learners (optional)', 'tangnest-thinking-quest' ),
			/* translators: %s: minutes. */
			'minutesOpt'     => __( '%s minutes', 'tangnest-thinking-quest' ),
			'custom'         => __( 'Other length', 'tangnest-thinking-quest' ),
			'customLength'   => __( 'Length in minutes (15 to 240)', 'tangnest-thinking-quest' ),
			'tzHint'         => self::tz_hint(),
			'meetHint'       => __( 'Create the meeting in Google Calendar or Meet, then paste its link here.', 'tangnest-thinking-quest' ),
			'save'           => __( 'Plan the class', 'tangnest-thinking-quest' ),
			'saveChanges'    => __( 'Save changes', 'tangnest-thinking-quest' ),
			'close'          => __( 'Close', 'tangnest-thinking-quest' ),
			'errTitle'       => __( 'Give the live class a title.', 'tangnest-thinking-quest' ),
			'errWhen'        => __( 'Choose a date and a start time.', 'tangnest-thinking-quest' ),
			'errMinutes'     => __( 'The length must be between 15 and 240 minutes.', 'tangnest-thinking-quest' ),
			'errMeet'        => __( 'Paste a Google Meet link like https://meet.google.com/abc-defg-hij. Other links are not accepted.', 'tangnest-thinking-quest' ),
			'mirrorNote'     => __( 'Manage live classes here, not in Tutor\'s Google Meet page.', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * @return string "Times are in Africa/Kigali time."
	 */
	private static function tz_hint() {
		$tz = function_exists( 'wp_timezone_string' ) ? (string) wp_timezone_string() : 'UTC';
		/* translators: %s: site time zone, e.g. Africa/Kigali. */
		return sprintf( __( 'Times are in %s time.', 'tangnest-thinking-quest' ), $tz );
	}
}
