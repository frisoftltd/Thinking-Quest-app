<?php
/**
 * 0.7.0: the learner allow-list for private chapter content.
 *
 * Builds a NEW array from an uploaded chapter file, copying only fields named here. Anything
 * not named (answer numbers, explanations, marking criteria, model answers, teacher probes,
 * teacher review lines, follow-up questions and rules, links and gaps, observations, the whole
 * examination) is never copied. Nothing in 0.7.0 sends this to a learner: it is written and
 * tested now so that a later release can publish from it safely.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LearnerProjection {

	/** Activity fields a learner may see. */
	const ACTIVITY = array( 'id', 'title', 'goal', 'steps', 'predict', 'observe', 'program', 'apply', 'practice', 'trials', 'resetBetweenBlocks' );

	/** Stage fields a learner may see. */
	const STAGE = array( 'id', 'title', 'skill' );

	/** Goal and knowledge group fields a learner may see. */
	const GROUP = array( 'id', 'label', 'prompt', 'placeholder', 'color' );

	/** Choice fields a learner may see (never "probe"). */
	const CHOICE = array( 'id', 'text', 'castles' );

	/** Grid fields a learner may see. */
	const GRID = array( 'sideMm', 'cellMm', 'start', 'svgSide', 'castleDrawingCoordinates', 'coordinatesNote' );

	/**
	 * @param array $data Validated private chapter file.
	 * @return array Learner-safe copy.
	 */
	public static function project( $data ) {
		$out = array(
			'version' => isset( $data['version'] ) ? (string) $data['version'] : '',
			'chapter' => isset( $data['chapter'] ) ? (int) $data['chapter'] : 0,
			'name'    => isset( $data['name'] ) ? (string) $data['name'] : '',
		);

		$out['activities'] = array();
		foreach ( self::rows( $data, 'activities' ) as $activity ) {
			$out['activities'][] = self::pick( $activity, self::ACTIVITY );
		}

		$project            = isset( $data['project'] ) && is_array( $data['project'] ) ? $data['project'] : array();
		$out['project']     = array(
			'stages'    => array(),
			'goal'      => self::groups( $project, 'goal' ),
			'knowledge' => self::groups( $project, 'knowledge' ),
			'grid'      => isset( $project['grid'] ) && is_array( $project['grid'] ) ? self::pick( $project['grid'], self::GRID ) : array(),
			'proofList' => isset( $project['proofList'] ) && is_array( $project['proofList'] ) ? array_values( array_filter( $project['proofList'], 'is_string' ) ) : array(),
		);
		foreach ( self::rows( $project, 'stages' ) as $stage ) {
			$out['project']['stages'][] = self::pick( $stage, self::STAGE );
		}

		$out['badges'] = array();
		foreach ( self::rows( $data, 'badges' ) as $badge ) {
			$out['badges'][] = self::pick( $badge, array( 'label' ) );
		}
		return $out;
	}

	/**
	 * @param array  $project Project.
	 * @param string $name    goal | knowledge.
	 * @return array
	 */
	private static function groups( $project, $name ) {
		$out = array();
		foreach ( self::rows( $project, $name ) as $group ) {
			$copy            = self::pick( $group, self::GROUP );
			$copy['choices'] = array();
			foreach ( self::rows( $group, 'choices' ) as $choice ) {
				$copy['choices'][] = self::pick( $choice, self::CHOICE );
			}
			$out[] = $copy;
		}
		return $out;
	}

	/**
	 * @param array  $parent Parent.
	 * @param string $name   List field.
	 * @return array[]
	 */
	private static function rows( $parent, $name ) {
		if ( ! is_array( $parent ) || ! isset( $parent[ $name ] ) || ! is_array( $parent[ $name ] ) ) {
			return array();
		}
		return array_values( array_filter( $parent[ $name ], 'is_array' ) );
	}

	/**
	 * Copies only the allowed fields (scalars and lists of scalars or of scalar lists).
	 *
	 * @param array    $row     Row.
	 * @param string[] $allowed Allowed fields.
	 * @return array
	 */
	private static function pick( $row, $allowed ) {
		$out = array();
		foreach ( $allowed as $name ) {
			if ( array_key_exists( $name, $row ) ) {
				$out[ $name ] = $row[ $name ];
			}
		}
		return $out;
	}
}
