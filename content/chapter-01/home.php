<?php
/**
 * Chapter 1 home texts (0.7.1): the chapter's display name, the hero and the short lines on the
 * My chapter rows. Learner text only. The title stored in the database and the Tutor lesson
 * title are not changed; this display name is used in the chapter selector instead.
 *
 * @package Tangnest\ThinkingQuest
 */

defined( 'ABSPATH' ) || exit;

return array(
	'display'    => __( 'Castle Explorer', 'tangnest-thinking-quest' ),
	'eyebrow'    => __( 'Chapter 01 · Virtual robotics', 'tangnest-thinking-quest' ),
	'title'      => __( 'Castle Explorer', 'tangnest-thinking-quest' ),
	'text'       => __( 'Guide your robot to the castles without touching them. Come back to START facing north.', 'tangnest-thinking-quest' ),
	'activities' => array(
		'activity-1' => __( 'Drive For', 'tangnest-thinking-quest' ),
		'activity-2' => __( 'Turn For', 'tangnest-thinking-quest' ),
		'activity-3' => __( 'Drive For + Turn For', 'tangnest-thinking-quest' ),
	),
	'project'    => array(
		'title' => __( 'Castle Explorer', 'tangnest-thinking-quest' ),
		'text'  => __( 'From My Goal to My Reflection', 'tangnest-thinking-quest' ),
	),
	'exam'       => array(
		'title' => __( 'Chapter challenge', 'tangnest-thinking-quest' ),
		'text'  => __( '10 questions · 100 marks', 'tangnest-thinking-quest' ),
	),
	'next'       => __( 'Get your activities and project verified. Score at least 70/100 on the exam. Badges are optional.', 'tangnest-thinking-quest' ),
);
