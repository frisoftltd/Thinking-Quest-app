<?php
/**
 * Chapter 1 content, version 4 (0.15.0): a copy of version 3 with only the wording of some
 * questions learners answer in "Test my prediction" changed. Same keys, option ids, programs,
 * start points, schema_version 3 and response format 3. Imported once by Migration020ActivitiesV4,
 * which moves tq_chapters.activity_version_id from version 3 to version 4. Items started on
 * version 3 keep version 3 and its question text.
 *
 * Learner text only: nothing in this file is meant for teachers, and nothing here says which
 * answer is expected. Option ids are what a response stores; labels are what learners see.
 *
 * A published version is never edited: later text changes become version 5.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'schema_version' => 3,
	'chapter'        => 'chapter-01',
	'labels'         => array(
		'dirs' => array(
			array( 'id' => 'n', 'label' => '↑ North', 'arrow' => '↑', 'name' => 'North' ),
			array( 'id' => 'e', 'label' => '→ East', 'arrow' => '→', 'name' => 'East' ),
			array( 'id' => 's', 'label' => '↓ South', 'arrow' => '↓', 'name' => 'South' ),
			array( 'id' => 'w', 'label' => '← West', 'arrow' => '←', 'name' => 'West' ),
		),
		'ops'  => array(
			array( 'id' => 'drive_forward', 'label' => 'Drive forward', 'unit' => 'mm' ),
			array( 'id' => 'drive_reverse', 'label' => 'Drive reverse', 'unit' => 'mm' ),
			array( 'id' => 'turn_left', 'label' => 'Turn left', 'unit' => '°' ),
			array( 'id' => 'turn_right', 'label' => 'Turn right', 'unit' => '°' ),
		),
	),
	'activities'     => array(
		array(
			'key'      => 'activity-1',
			'number'   => 1,
			'icon'     => '🚗',
			'type'     => 'Guided Practice',
			'vex_link' => 'https://education.vex.com/stemlabs/vr/vr-activity-labs/getting-started-with-vexcode-vr/testing-the-drive-for-block',
			'flow'     => 'drive',
			'short'    => 'Drive For',
			'title'    => 'Drive forward and reverse',
			'goal'     => 'Forward means go ahead. Reverse means go backwards.',
			'practice' => array(
				'summary' => 'Practice here · Try a block',
				'intro'   => 'Tap a button to move the robot. Watch the arrow. It shows which way the robot faces. We measure distance in millimetres (mm).',
				'buttons' => array(
					array( 'op' => 'drive_forward', 'v' => 100, 'label' => 'Drive forward 100 mm' ),
					array( 'op' => 'drive_reverse', 'v' => 100, 'label' => 'Drive reverse 100 mm' ),
				),
			),
			'program'  => array(
				'title'        => 'Your program',
				'blocks'       => array(
					array( 'op' => 'drive_forward', 'v' => 400 ),
					array( 'op' => 'drive_reverse', 'v' => 200 ),
				),
				'predict_note' => 'Read the blocks from top to bottom. Make your prediction before you press Run.',
				'test_note'    => 'Join these blocks under When started. Press Run once.',
			),
			'predict'  => array(
				'prompt'  => 'Where will the robot stop?',
				'options' => array(
					array( 'id' => 'start', 'label' => 'At START' ),
					array( 'id' => 'ahead200', 'label' => '200 mm ahead of START' ),
					array( 'id' => 'ahead600', 'label' => '600 mm ahead of START' ),
					array( 'id' => 'behind200', 'label' => '200 mm behind START' ),
				),
			),
			'test'     => array(
				'title'       => 'What did you see in VEXcode VR?',
				'intro'       => 'Open Castle Crasher in VEXcode VR. Reset the playground. Run the blocks together.',
				'ran'         => 'I ran the program in VEXcode VR.',
				'where_label' => 'Where did the robot stop? How far was it from START?',
				'where'       => array(
					array( 'id' => 'start', 'label' => 'At START' ),
					array( 'id' => 'ahead200', 'label' => '200 mm ahead of START' ),
					array( 'id' => 'ahead600', 'label' => '600 mm ahead of START' ),
					array( 'id' => 'behind200', 'label' => '200 mm behind START' ),
					array( 'id' => 'else', 'label' => 'Somewhere else' ),
				),
				'face_label'  => 'Which way did it face?',
				'match_label' => 'Did the robot do what you thought?',
				'match'       => array(
					array( 'id' => 'yes', 'label' => 'Yes' ),
					array( 'id' => 'partly', 'label' => 'Partly' ),
					array( 'id' => 'no', 'label' => 'No' ),
				),
				'why'         => 'When the robot moved backwards, did it turn around? What did you see?',
			),
			'apply'    => array(
				'prompt'     => 'The robot drove forward 750 mm. Can you get it back to START without turning?',
				'note'       => 'Use one Drive For block. Choose forward or reverse. Then type the distance in mm.',
				'title'      => 'My instructions',
				'ops'        => array( 'drive_forward', 'drive_reverse' ),
				'max_blocks' => 1,
				'first'      => 1,
				'start'      => array( 'x' => 0, 'y' => 750, 'heading' => 0 ),
			),
		),
		array(
			'key'      => 'activity-2',
			'number'   => 2,
			'icon'     => '🔄',
			'type'     => 'Guided Practice',
			'vex_link' => 'https://education.vex.com/stemlabs/vr/vr-activity-labs/getting-started-with-vexcode-vr/testing-the-turn-for-block',
			'flow'     => 'turns',
			'short'    => 'Turn For',
			'title'    => 'Turn left and right',
			'goal'     => 'Use one Turn For block. Try it three times. Start each test facing north ↑.',
			'practice' => array(
				'summary'     => 'Practice here · Try 90° and 180° turns',
				'intro'       => 'The arrow shows which way the robot faces. We call this its heading. Each turn starts where the last turn ended.',
				'order_title' => 'Try these three clicks in order',
				'order'       => 'Right 90° → Right 90° → Left 180°',
				'buttons'     => array(
					array( 'op' => 'turn_right', 'v' => 90, 'label' => 'Right 90°' ),
					array( 'op' => 'turn_left', 'v' => 90, 'label' => 'Left 90°' ),
					array( 'op' => 'turn_right', 'v' => 180, 'label' => 'Right 180°' ),
					array( 'op' => 'turn_left', 'v' => 180, 'label' => 'Left 180°' ),
				),
				'reset'       => '↺ Reset to north',
			),
			'program'  => array(
				'title'        => 'Three separate trials',
				'blocks'       => array(
					array( 'op' => 'turn_right', 'v' => 90 ),
					array( 'op' => 'turn_right', 'v' => 180 ),
					array( 'op' => 'turn_left', 'v' => 90 ),
				),
				'predict_note' => 'Reset to north before each test. Predict all three turns before testing.',
				'test_note'    => 'Reset to north before each test. Predict all three turns before testing.',
			),
			'trials'   => array(
				array( 'op' => 'turn_right', 'v' => 90, 'label' => 'Right 90°', 'block' => 'Turn right for 90°', 'turn' => 'right 90°' ),
				array( 'op' => 'turn_right', 'v' => 180, 'label' => 'Right 180°', 'block' => 'Turn right for 180°', 'turn' => 'right 180°' ),
				array( 'op' => 'turn_left', 'v' => 90, 'label' => 'Left 90°', 'block' => 'Turn left for 90°', 'turn' => 'left 90°' ),
			),
			'predict'  => array(
				'prompt'   => 'Turn right 90°. Where does the front point now?',
				'intro'    => 'Start facing north each time. Make all three predictions before you run the robot.',
				'heading'  => 'Prediction %s of 3',
				'question' => 'The robot turns %s. Which way will it face?',
				'think'    => 'Think about this turn only.',
				'previous' => '← Previous prediction',
				'next'     => 'Next prediction →',
				'go'       => 'Test my prediction →',
				'need'     => 'Choose a direction and explain why',
				'count'    => '%s of 3 predictions complete',
			),
			'test'     => array(
				'tabs'          => array( 'Test 1', 'Test 2', 'Test 3', 'Compare' ),
				'heading'       => 'Test %1$s of 3 · Turn %2$s',
				'reset'         => 'Reset before every test.',
				'reset_more'    => 'Always start facing north. Keep just one Turn For block in your program.',
				'card'          => 'Test %s of 3 · One block',
				'start'         => 'Start facing ↑ North',
				'first_note'    => 'Use just one Turn For block under When started.',
				'next_note'     => 'Change the settings on the same Turn For block.',
				'where'         => 'In Castle Crasher',
				'step_reset'    => 'Reset the playground. Check that the robot faces up ↑.',
				'step_add'      => 'Add one block to turn %s.',
				'step_change'   => 'Change the same block to turn %s. Use only this block.',
				'step_run'      => 'Press Run. Watch where the front points when it stops.',
				'face'          => 'Which way did the robot face after this turn?',
				'next_test'     => 'Go to test %s',
				'compare'       => 'Compare tests',
				'compare_title' => 'What did you notice?',
				'compare_intro' => 'Each test started facing north. Compare your results here.',
				'view'          => 'View test %s',
				'match_label'   => 'How many predictions matched what you saw?',
				'match'         => array(
					array( 'id' => 'all', 'label' => 'All three' ),
					array( 'id' => 'two', 'label' => 'Two' ),
					array( 'id' => 'one', 'label' => 'One' ),
					array( 'id' => 'none', 'label' => 'None' ),
				),
				'why'           => 'Look at tests 1 and 2. Both tests started with the robot facing north. Why did the robot face different directions at the end of each test?',
			),
			'apply'    => array(
				'prompt'   => 'Your robot faces east. Turn it to face north in one instruction.',
				'short'    => 'From east, turn to face north.',
				'title'    => 'Can you turn back to north?',
				'intro'    => 'The robot faces east →. Choose one turn to face north ↑.',
				'start'    => 'Start facing',
				'finish'   => 'Finish facing',
				'one'      => 'One turn',
				'from'     => 'e',
				'to'       => 'n',
				'question' => 'Which Turn For block would you use?',
				'choices'  => array(
					array( 'id' => 'left90', 'op' => 'turn_left', 'v' => 90, 'label' => 'Turn left 90°' ),
					array( 'id' => 'right90', 'op' => 'turn_right', 'v' => 90, 'label' => 'Turn right 90°' ),
					array( 'id' => 'left180', 'op' => 'turn_left', 'v' => 180, 'label' => 'Turn left 180°' ),
					array( 'id' => 'right180', 'op' => 'turn_right', 'v' => 180, 'label' => 'Turn right 180°' ),
				),
			),
		),
		array(
			'key'      => 'activity-3',
			'number'   => 3,
			'icon'     => '🧩',
			'type'     => 'Thinking Challenge',
			'vex_link' => 'https://education.vex.com/stemlabs/vr/vr-activity-labs/getting-started-with-vexcode-vr/combining-drives-and-turns',
			'flow'     => 'grid',
			'short'    => 'Drive & Turn',
			'title'    => 'Drive, turn and drive again',
			'goal'     => 'First, drive straight. Then turn. Which way will the robot go next?',
			'practice' => array(
				'summary' => 'Practice here · Try a block',
				'intro'   => 'Try a turn. Then tap Drive forward. Watch which way the robot moves.',
				'buttons' => array(
					array( 'op' => 'turn_left', 'v' => 90, 'label' => 'Turn left 90°' ),
					array( 'op' => 'drive_forward', 'v' => 100, 'label' => 'Drive forward 100 mm' ),
				),
			),
			'program'  => array(
				'title'        => 'Your program',
				'blocks'       => array(
					array( 'op' => 'drive_forward', 'v' => 400 ),
					array( 'op' => 'turn_right', 'v' => 90 ),
					array( 'op' => 'drive_forward', 'v' => 200 ),
				),
				'predict_note' => 'Read the blocks from top to bottom. Make your prediction before you press Run.',
				'test_note'    => 'Join these blocks under When started. Press Run once.',
			),
			'predict'  => array(
				'prompt'    => 'Where will the robot stop?',
				'grid_step' => '1. Tap the square where you think it will stop.',
				'face_step' => '2. Which way will it face?',
				'grid_note' => 'North ↑ · Each square is 200 mm.',
				'grid'      => array( 'x_min' => -3, 'x_max' => 3, 'y_min' => -1, 'y_max' => 5, 'square' => 200 ),
			),
			'test'     => array(
				'title'       => 'What did you see in VEXcode VR?',
				'intro'       => 'Open Castle Crasher in VEXcode VR. Reset the playground. Run the blocks together.',
				'ran'         => 'I ran the program in VEXcode VR.',
				'where_label' => 'Where did the robot stop?',
				'where'       => array(
					array( 'id' => 'start', 'label' => 'At START' ),
					array( 'id' => 'e200n400', 'label' => '200 mm east, 400 mm north' ),
					array( 'id' => 'e400n200', 'label' => '400 mm east, 200 mm north' ),
					array( 'id' => 'w200n400', 'label' => '200 mm west, 400 mm north' ),
					array( 'id' => 'n600', 'label' => '600 mm north' ),
					array( 'id' => 'else', 'label' => 'Somewhere else' ),
				),
				'face_label'  => 'Which way did it face?',
				'match_label' => 'Did the robot do what you thought?',
				'match'       => array(
					array( 'id' => 'yes', 'label' => 'Yes' ),
					array( 'id' => 'partly', 'label' => 'Partly' ),
					array( 'id' => 'no', 'label' => 'No' ),
				),
				'why'         => 'Which block changed the direction of the next drive?',
			),
			'apply'    => array(
				'prompt'     => 'Keep blocks 1 to 3. Add blocks to go back to START and face north ↑.',
				'title'      => 'Can you bring the robot home?',
				'intro'      => 'Look at the blue line. After block 3, the robot was facing east →.',
				'box'        => 'Keep the first three blocks. Start with block 4. Get back to START. Finish facing north ↑.',
				'done'       => 'Already done',
				'add_title'  => 'What will you add next?',
				'hint'       => 'Choose a block. Type a distance in mm or an angle in degrees (°). Watch the map change.',
				'trip_out'   => 'Trip out',
				'trip_home'  => 'Trip home',
				'at_start'   => 'At START',
				'get_start'  => 'Get to START',
				'facing_n'   => 'Facing north',
				'face_n'     => 'Face north ↑',
				'home'       => 'You made it home facing north!',
				'ops'        => array( 'drive_forward', 'drive_reverse', 'turn_left', 'turn_right' ),
				'max_blocks' => 20,
				'first'      => 4,
				'start'      => array( 'x' => 200, 'y' => 400, 'heading' => 90 ),
			),
		),
	),
);
