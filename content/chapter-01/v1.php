<?php
/**
 * Chapter 1 content, version 1. Imported once into the content_versions table by
 * Migration005ImportChapterContent and published; learners read it through the REST API.
 * A published version is never edited: later text changes become version 2.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'schema_version' => 1,
	'chapter'        => 'chapter-01',
	'activities'     => array(
		array(
			'key'       => 'activity-1',
			'number'    => 1,
			'title'     => 'Testing the Drive For Block',
			'type'      => 'Guided Practice',
			'icon'      => '🚗',
			'vex_link'  => 'https://education.vex.com/stemlabs/vr/vr-activity-labs/getting-started-with-vexcode-vr/testing-the-drive-for-block',
			'goal'      => 'Discover how Drive For controls distance and direction on the Grid Map.',
			'mission'   => 'Test a forward 400 mm movement, then change the distance to 200 mm and compare.',
			'steps'     => array( 'Predict', 'Code', 'Observe', 'Explain' ),
			'ideas'     => array(
				'On the Grid Map, use Drive For with a distance in millimeters.',
				'Reset the Playground between the two trials.',
				'Write what actually changed, not only what you expected.',
			),
			'questions' => array(
				array(
					'key'   => '1.1',
					'stage' => 'Predict',
					'text'  => 'You program your robot to drive forward 400 mm. What do you predict will happen when you run the program?',
					'hint'  => 'Describe direction and distance in a short sentence.',
				),
				array(
					'key'   => '1.2',
					'stage' => 'Observe & explain',
					'text'  => 'Run the program. Then change the distance from 400 mm to 200 mm and run it again. What changed, and why?',
					'hint'  => 'Compare the two distances and explain how the Drive For value affects the robot.',
				),
			),
		),
		array(
			'key'       => 'activity-2',
			'number'    => 2,
			'title'     => 'Testing the Turn For Block',
			'type'      => 'Guided Practice',
			'icon'      => '🔄',
			'vex_link'  => 'https://education.vex.com/stemlabs/vr/vr-activity-labs/getting-started-with-vexcode-vr/testing-the-turn-for-block',
			'goal'      => 'Discover how Turn For changes the direction a robot is facing.',
			'mission'   => 'Try a right 90° turn, reset, and compare it with a right 180° turn.',
			'steps'     => array( 'Predict', 'Code', 'Observe', 'Explain' ),
			'ideas'     => array(
				'Turning changes heading; it does not have to move the robot to a new position.',
				'Reset between trials so both start facing the same way.',
				'A 90° turn is a quarter turn; 180° is a half turn.',
			),
			'questions' => array(
				array(
					'key'   => '2.1',
					'stage' => 'Predict',
					'text'  => 'The robot begins facing forward. You set Turn For to turn right 90°. What do you expect to happen to its direction?',
					'hint'  => 'State the difference between the original and final heading.',
				),
				array(
					'key'   => '2.2',
					'stage' => 'Observe & explain',
					'text'  => 'Reset the playground between tests. Run a 90° right turn, then a 180° right turn. How are the final directions different?',
					'hint'  => 'Explain quarter turn versus half turn, using your observations.',
				),
			),
		),
		array(
			'key'       => 'activity-3',
			'number'    => 3,
			'title'     => 'Combining Drives and Turns',
			'type'      => 'Thinking Challenge',
			'icon'      => '🧩',
			'vex_link'  => 'https://education.vex.com/stemlabs/vr/vr-activity-labs/getting-started-with-vexcode-vr/combining-drives-and-turns',
			'goal'      => 'Create an algorithm with connected Drive For and Turn For blocks and test it on the Grid Map.',
			'mission'   => 'Plan and test: forward 400 mm → right 90° → forward 200 mm. You can also explore the official square-route extension.',
			'steps'     => array( 'Plan', 'Write Algorithm', 'Code', 'Test', 'Explain' ),
			'ideas'     => array(
				'Plan the commands in order before building the program.',
				'Blocks must connect to When Started to run.',
				'Compare the path with your written plan; explain any change.',
			),
			'questions' => array(
				array(
					'key'   => '3.1',
					'stage' => 'Plan & algorithm',
					'text'  => 'Your robot must drive forward 400 mm, turn right 90°, then drive forward 200 mm. Write the instructions in the correct order.',
					'hint'  => 'Write three numbered steps, including exact distances and angle.',
				),
				array(
					'key'   => '3.2',
					'stage' => 'Test & explain',
					'text'  => 'Build the program and run it. Did your robot follow the instructions you wrote? If not, identify what you would change.',
					'hint'  => 'Record expected versus observed behaviour and explain any correction.',
				),
			),
		),
	),
	'tool_vault'     => array(
		'title' => 'My Coding Tools',
		'intro' => 'Every great programmer starts by understanding their tools. Explore each block, try an example in VEXcode VR, and discover how your instructions control your robot.',
		'link'  => array(
			'url'   => 'https://vr.vex.com/',
			'label' => 'Open official VEXcode VR',
		),
		'tools' => array(
			array(
				'name'   => 'When Started',
				'icon'   => '▶️',
				'what'   => 'The connected program begins here.',
				'try_it' => 'Open VEXcode VR. Place Drive For forward 200 mm below When Started and run. Now disconnect it. What changes?',
				'why'    => 'When Started runs the blocks connected beneath it.',
			),
			array(
				'name'   => 'Drive For',
				'icon'   => '↕️',
				'what'   => 'Move forward or reverse by a specified distance (mm).',
				'try_it' => 'Connect Drive For forward 400 mm. Observe its travel. Change the value to 200 mm and test again.',
				'why'    => 'The number tells the robot how far to drive; a smaller distance makes a shorter trip.',
			),
			array(
				'name'   => 'Turn For',
				'icon'   => '↪️',
				'what'   => 'Rotate left or right by a specified angle (degrees).',
				'try_it' => 'Connect Turn For right 90°. Run it. Reset and change the turn to right 180°.',
				'why'    => 'A 90° turn changes heading by a quarter turn, while 180° makes a half turn.',
			),
		),
	),
);
