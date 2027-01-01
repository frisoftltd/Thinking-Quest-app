<?php
/**
 * Made-up private chapter content for the 0.7.0 tests. It has the shape of the private file
 * format and nothing from the real file: every teacher-only text carries the marker
 * SYNTH-PRIVATE so a test can prove it never reaches an error, a learner copy or a response.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tq_private = array(
	'version'    => '1.0',
	'chapter'    => 1,
	'name'       => 'Made-up chapter',
	'visibility' => 'Made-up note about who sees what.',
	'sources'    => array( 'Made-up source one' ),
	'activities' => array(),
	'project'    => array(
		'stages'        => array(),
		'goal'          => array(),
		'knowledge'     => array(),
		'grid'          => array(
			'sideMm'                   => 2000,
			'cellMm'                   => 250,
			'start'                    => array( 100, 1900 ),
			'svgSide'                  => 2000,
			'castleDrawingCoordinates' => array(
				'A' => array( 'Made-up castle A', 300, 300, 120 ),
				'B' => array( 'Made-up castle B', 1700, 300, 120 ),
			),
			'coordinatesNote'          => 'Made-up note.',
		),
		'proofList'     => array( 'Made-up proof line' ),
		'observations'  => array( 'SYNTH-PRIVATE observation' ),
		'links'         => array( 'know.1' => array( 'use.1' ) ),
		'gaps'          => array( 'use.1' => array( 'gap.1' ) ),
		'followUpRules' => array(
			array(
				'when'     => 'SYNTH-PRIVATE when',
				'ask'      => 'SYNTH-PRIVATE ask',
				'priority' => 2,
			),
		),
	),
	'badges'     => array(),
	'exam'       => array(
		'threshold' => 70,
		'rotation'  => 'Made-up rotation note.',
		'slots'     => array(),
	),
);

for ( $tq_i = 1; $tq_i <= 3; $tq_i++ ) {
	$tq_private['activities'][] = array(
		'id'                 => 'a' . $tq_i,
		'title'              => 'Made-up activity ' . $tq_i,
		'goal'               => 'Made-up goal ' . $tq_i,
		'steps'              => array( 'Made-up step 1', 'Made-up step 2', 'Made-up step 3' ),
		'predict'            => 'Made-up predict',
		'observe'            => 'Made-up observe',
		'program'            => array( 'Made-up program line' ),
		'apply'              => 'Made-up apply',
		'review'             => array( array( 'SYNTH-PRIVATE review look', 'SYNTH-PRIVATE review say' ) ),
		'followUps'          => array( array( 'SYNTH-PRIVATE follow-up', 'SYNTH-PRIVATE follow-up reason' ) ),
		'practice'           => array( 'Made-up practice' ),
		'trials'             => array( 'Made-up trial' ),
		'resetBetweenBlocks' => true,
	);
}
for ( $tq_i = 1; $tq_i <= 7; $tq_i++ ) {
	$tq_private['project']['stages'][] = array(
		'id'       => 'p' . $tq_i,
		'title'    => 'Made-up stage ' . $tq_i,
		'skill'    => 'Made-up skill',
		'guidance' => array( 'SYNTH-PRIVATE guidance' ),
	);
}
foreach ( array( 'action', 'outcome' ) as $tq_g ) {
	$tq_private['project']['goal'][] = array(
		'id'          => $tq_g,
		'label'       => 'Made-up ' . $tq_g,
		'prompt'      => 'Made-up prompt',
		'placeholder' => 'Made-up placeholder',
		'color'       => 'teal',
		'choices'     => array(
			array(
				'id'      => $tq_g . '.1',
				'text'    => 'Made-up choice 1',
				'probe'   => 'SYNTH-PRIVATE probe',
				'castles' => 2,
			),
			array(
				'id'   => $tq_g . '.2',
				'text' => 'Made-up choice 2',
			),
		),
	);
}
foreach ( array( 'know', 'use', 'gap' ) as $tq_g ) {
	$tq_private['project']['knowledge'][] = array(
		'id'      => $tq_g,
		'label'   => 'Made-up ' . $tq_g,
		'color'   => 'navy',
		'choices' => array(
			array(
				'id'   => $tq_g . '.1',
				'text' => 'Made-up knowledge choice',
			),
		),
	);
}
for ( $tq_i = 1; $tq_i <= 3; $tq_i++ ) {
	$tq_private['badges'][] = array(
		'label'          => 'Made-up badge ' . $tq_i,
		'primary'        => 'p' . $tq_i,
		'checks'         => array( 'SYNTH-PRIVATE badge check' ),
		'eligibleLevels' => array( 'Made-up level' ),
	);
}
// Marks: 4 x 5 (mc) + 2 x 10 (prediction) + 2 x 15 (debug) + 2 x 15 (writing) = 100.
$tq_kinds = array( 'mc', 'mc', 'mc', 'mc', 'prediction', 'prediction', 'debug', 'debug', 'writing', 'writing' );
$tq_marks = array( 5, 5, 5, 5, 10, 10, 15, 15, 15, 15 );
foreach ( $tq_kinds as $tq_i => $tq_kind ) {
	$tq_variants = array();
	for ( $tq_v = 1; $tq_v <= 3; $tq_v++ ) {
		$tq_base = array(
			'q'    => $tq_i + 1,
			'kind' => $tq_kind,
			'pts'  => $tq_marks[ $tq_i ],
			'stem' => 'Made-up question ' . ( $tq_i + 1 ) . ' version ' . $tq_v,
		);
		if ( 'writing' === $tq_kind ) {
			$tq_base['criteria'] = array( 'SYNTH-PRIVATE criterion 1', 'SYNTH-PRIVATE criterion 2', 'SYNTH-PRIVATE criterion 3' );
			$tq_base['model']    = 'SYNTH-PRIVATE model answer';
		} else {
			$tq_base['options'] = array( 'Made-up option A', 'Made-up option B', 'Made-up option C' );
			$tq_base['a']       = ( $tq_i + $tq_v ) % 3; // 0.13.0: the correct option varies.
			$tq_base['why']     = 'SYNTH-PRIVATE why';
			if ( 'debug' === $tq_kind ) {
				$tq_base['blocks'] = array( 'Made-up block line' );
			}
		}
		$tq_variants[] = $tq_base;
	}
	$tq_private['exam']['slots'][] = array(
		'id'       => 'q' . ( $tq_i + 1 ),
		'variants' => $tq_variants,
	);
}
unset( $tq_i, $tq_g, $tq_v, $tq_kind, $tq_variants, $tq_base, $tq_kinds, $tq_marks );

return $tq_private;
