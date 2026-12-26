<?php
/**
 * Chapter 1 Tool Vault additions (0.7.0): the seven thinking prompts, one per project stage,
 * and the settings of the "Try it here" examples. Learner text only, approved before release.
 *
 * Not part of the versioned chapter content (no learner response refers to it), so it is read
 * from this file on each page load. The tool cards themselves (name, what it does, Try it,
 * Why) still come from the published content version.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'link'     => 'https://vr.vex.com/',
	'examples' => array(
		'when_started' => array(
			'block' => array(
				'type'  => 'drive',
				'dir'   => 'forward',
				'value' => 200,
			),
		),
		'drive'        => array(
			'dirs'    => array( 'forward', 'reverse' ),
			'value'   => 400,
			'min'     => 1,
			'max'     => 2000,
		),
		'turn'         => array(
			'dirs'   => array( 'right', 'left' ),
			'angles' => array( 90, 180, 270 ),
			'value'  => 90,
		),
	),
	'prompts'  => array(
		array(
			'stage'    => __( 'My Goal', 'tangnest-thinking-quest' ),
			'idea'     => __( 'A goal says what you want to achieve and how you can check it.', 'tangnest-thinking-quest' ),
			'question' => __( 'Choose a number of castles. What will you see at the end of a successful run?', 'tangnest-thinking-quest' ),
		),
		array(
			'stage'    => __( 'My Knowledge', 'tangnest-thinking-quest' ),
			'idea'     => __( 'Connect a tool you know to a job on your route. Identify something you still need to discover.', 'tangnest-thinking-quest' ),
			'question' => __( 'Imagine running just one block. Would your robot move, turn or start a sequence?', 'tangnest-thinking-quest' ),
		),
		array(
			'stage'    => __( 'My Strategy', 'tangnest-thinking-quest' ),
			'idea'     => __( 'A strategy is the approach you choose and the reason for choosing it.', 'tangnest-thinking-quest' ),
			'question' => __( 'Compare two possible first stops. Where might you need a bend to avoid a castle?', 'tangnest-thinking-quest' ),
		),
		array(
			'stage'    => __( 'My Algorithm', 'tangnest-thinking-quest' ),
			'idea'     => __( 'An algorithm gives exact instructions in order.', 'tangnest-thinking-quest' ),
			'question' => __( 'Imagine standing where your robot stopped. Which way are you facing now?', 'tangnest-thinking-quest' ),
		),
		array(
			'stage'    => __( 'My Experiments', 'tangnest-thinking-quest' ),
			'idea'     => __( 'Test one part at a time.', 'tangnest-thinking-quest' ),
			'question' => __( 'Keep the working steps and change just one thing before you try again.', 'tangnest-thinking-quest' ),
		),
		array(
			'stage'    => __( 'My Final Proof', 'tangnest-thinking-quest' ),
			'idea'     => __( 'Show what your program did.', 'tangnest-thinking-quest' ),
			'question' => __( 'Compare the final position and heading with your original goal.', 'tangnest-thinking-quest' ),
		),
		array(
			'stage'    => __( 'My Reflection', 'tangnest-thinking-quest' ),
			'idea'     => __( 'Look back at what you learned.', 'tangnest-thinking-quest' ),
			'question' => __( 'Which discovery would change how you tackle a new route?', 'tangnest-thinking-quest' ),
		),
	),
);
