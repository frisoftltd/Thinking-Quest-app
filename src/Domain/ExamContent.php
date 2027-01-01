<?php
/**
 * 0.13.0: the questions of an attempt, read from a stored private version (pure, no WordPress).
 *
 * The private file holds the correct option ('a'), its explanation ('why'), the criteria and the
 * model answer of written questions. A LEARNER may only ever receive q, kind, pts, stem, options
 * and blocks: learner_view() is the one place that builds what a learner gets (page config, REST
 * answers, JS state). teacher_view() keeps everything; only the marking screen calls it, after the
 * reviewer check (ExamService::marking()).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamContent {

	/** The only keys a learner may receive. */
	const LEARNER_KEYS = array( 'q', 'kind', 'pts', 'stem', 'options', 'blocks' );

	/** Extra keys of the teacher view. */
	const TEACHER_KEYS = array( 'a', 'why', 'criteria', 'model' );

	/**
	 * The 10 slots of a private file, or null when the file has no usable examination.
	 *
	 * @param mixed $content Decoded private file.
	 * @return array[]|null Each slot: list of 3 versions.
	 */
	public static function slots( $content ) {
		$slots = is_array( $content ) && isset( $content['exam']['slots'] ) && is_array( $content['exam']['slots'] ) ? array_values( $content['exam']['slots'] ) : array();
		if ( ExamRules::SLOTS !== count( $slots ) ) {
			return null;
		}
		$out = array();
		foreach ( $slots as $slot ) {
			$versions = is_array( $slot ) && isset( $slot['variants'] ) && is_array( $slot['variants'] ) ? array_values( $slot['variants'] ) : array();
			if ( ExamRules::VERSIONS !== count( $versions ) ) {
				return null;
			}
			foreach ( $versions as $v ) {
				if ( ! is_array( $v ) || ! isset( $v['kind'], $v['pts'], $v['stem'] ) ) {
					return null;
				}
			}
			$out[] = $versions;
		}
		return $out;
	}

	/**
	 * Full question of one slot (1-based) for the given variants (teacher and server use).
	 *
	 * @param array[] $slots    slots().
	 * @param string  $variants Variants.
	 * @param int     $slot     1..10.
	 * @return array
	 */
	public static function question( $slots, $variants, $slot ) {
		$v = ExamRules::variant_of( $variants, $slot );
		return isset( $slots[ $slot - 1 ][ $v ] ) ? $slots[ $slot - 1 ][ $v ] : array();
	}

	/**
	 * One question as a learner may see it.
	 *
	 * @param array $q    Full question.
	 * @param int   $slot Slot 1..10.
	 * @return array
	 */
	public static function learner_question( $q, $slot ) {
		$out = array( 'slot' => (int) $slot );
		foreach ( self::LEARNER_KEYS as $k ) {
			if ( ! array_key_exists( $k, (array) $q ) ) {
				continue;
			}
			$val = $q[ $k ];
			if ( 'options' === $k || 'blocks' === $k ) {
				$val = array_values( array_map( 'strval', array_filter( (array) $val, 'is_scalar' ) ) );
			} elseif ( 'q' === $k || 'pts' === $k ) {
				$val = (int) $val;
			} else {
				$val = (string) $val;
			}
			$out[ $k ] = $val;
		}
		return $out;
	}

	/**
	 * The questions of an attempt for a learner (slot order). Never a, why, criteria or model.
	 *
	 * @param array[] $slots    slots().
	 * @param string  $variants Variants.
	 * @return array[]
	 */
	public static function learner_view( $slots, $variants ) {
		$out = array();
		for ( $slot = 1; $slot <= ExamRules::SLOTS; $slot++ ) {
			$out[] = self::learner_question( self::question( $slots, $variants, $slot ), $slot );
		}
		return $out;
	}

	/**
	 * The questions of an attempt for the marking screen (everything the file holds).
	 *
	 * @param array[] $slots    slots().
	 * @param string  $variants Variants.
	 * @return array[]
	 */
	public static function teacher_view( $slots, $variants ) {
		$out = array();
		for ( $slot = 1; $slot <= ExamRules::SLOTS; $slot++ ) {
			$q   = self::question( $slots, $variants, $slot );
			$row = self::learner_question( $q, $slot );
			foreach ( self::TEACHER_KEYS as $k ) {
				if ( array_key_exists( $k, $q ) ) {
					$row[ $k ] = 'a' === $k ? (int) $q[ $k ] : ( 'criteria' === $k ? array_values( array_map( 'strval', (array) $q[ $k ] ) ) : (string) $q[ $k ] );
				}
			}
			$out[] = $row;
		}
		return $out;
	}

	/**
	 * Maximum automatic and written marks of the file (70 and 30 with a valid file).
	 *
	 * @param array[] $slots slots().
	 * @return array{auto: int, written: int, written_slots: int[]}
	 */
	public static function maxima( $slots ) {
		$auto    = 0;
		$written = 0;
		$wslots  = array();
		foreach ( (array) $slots as $i => $versions ) {
			$q = $versions[0];
			if ( ExamRules::is_choice( $q['kind'] ) ) {
				$auto += (int) $q['pts'];
			} else {
				$written += (int) $q['pts'];
				$wslots[] = $i + 1;
			}
		}
		return array(
			'auto'          => $auto,
			'written'       => $written,
			'written_slots' => $wslots,
		);
	}

	/**
	 * Kinds of the 10 slots (from version 1).
	 *
	 * @param array[] $slots slots().
	 * @return string[]
	 */
	public static function kinds( $slots ) {
		$out = array();
		foreach ( (array) $slots as $versions ) {
			$out[] = (string) $versions[0]['kind'];
		}
		return $out;
	}
}
