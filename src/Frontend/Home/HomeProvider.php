<?php
/**
 * 0.8.0: one kind of course on the new Home (a Thinking Quest course or an ordinary Tutor
 * course). A provider only reads; it returns the panel view model that HomeView prints:
 *
 * array(
 *   'kind'     => 'quest' | 'course',
 *   'state'    => 'ok' | 'empty' | 'error',
 *   'course'   => array( id, title, url ),
 *   'chapters' => list of array( id, label, published, current ) (Thinking Quest only),
 *   'chapter'  => chapter id or 0,
 *   'hero'     => array( eyebrow, text, progress_label, progress, progress_text, button, note ),
 *   'cards'    => list of cards (array with 'type' and the card's own values),
 * )
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Home;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface HomeProvider {

	/**
	 * @param int $course_id Tutor course id.
	 * @return bool
	 */
	public function supports( $course_id );

	/**
	 * @param array $course     array( id, title, url ) of a published course the learner is enrolled in.
	 * @param int   $user_id    The signed-in learner.
	 * @param int   $chapter_id Chapter asked for (0 = none).
	 * @return array Panel view model.
	 */
	public function panel( $course, $user_id, $chapter_id );
}
