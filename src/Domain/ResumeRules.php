<?php
/**
 * 0.7.0: the learner's last place ("Continue where I left off"), as plain PHP for unit tests.
 *
 * A place is a kind (home, vault, activities, project, activity, stage), a key for an activity
 * or a stage ("activity-2", "stage-3"), a step number inside it and the id of the field that
 * had the focus. Only these values are stored, never text: the text comes back from the item's
 * saved draft. Everything is checked against an allow-list; anything else is refused (null).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ResumeRules {

	const KIND_HOME       = 'home';
	const KIND_VAULT      = 'vault';
	const KIND_ACTIVITIES = 'activities';
	const KIND_PROJECT    = 'project';
	const KIND_ACTIVITY   = 'activity';
	const KIND_STAGE      = 'stage';

	/** Highest step number accepted (activities have 3 steps; pages and trials stay below this). */
	const MAX_STEP = 20;

	/** Longest field id accepted (matches the resume_field column). */
	const MAX_FIELD = 64;

	/**
	 * @return string[]
	 */
	public static function kinds() {
		return array( self::KIND_HOME, self::KIND_VAULT, self::KIND_ACTIVITIES, self::KIND_PROJECT, self::KIND_ACTIVITY, self::KIND_STAGE );
	}

	/**
	 * Checks a place sent by the browser.
	 *
	 * @param mixed    $raw       Decoded JSON body.
	 * @param string[] $item_keys The learner's own item keys in this chapter.
	 * @return array{kind: string, key: string, step: string, field: string}|null Null when refused.
	 */
	public static function clean( $raw, $item_keys ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		// 0.8.0: prediction and trial are checked by turn(); here only their names are allowed.
		$allowed = array( 'kind', 'key', 'step', 'field', 'prediction', 'trial' );
		foreach ( array_keys( $raw ) as $name ) {
			if ( ! in_array( $name, $allowed, true ) ) {
				return null;
			}
		}
		$kind  = isset( $raw['kind'] ) && is_string( $raw['kind'] ) ? $raw['kind'] : '';
		$key   = isset( $raw['key'] ) ? $raw['key'] : '';
		$step  = isset( $raw['step'] ) ? $raw['step'] : '';
		$field = isset( $raw['field'] ) ? $raw['field'] : '';
		if ( ! in_array( $kind, self::kinds(), true ) || ! is_string( $key ) || ! is_string( $field ) ) {
			return null;
		}
		if ( is_int( $step ) ) {
			$step = (string) $step;
		}
		if ( ! is_string( $step ) ) {
			return null;
		}

		if ( self::KIND_ACTIVITY === $kind || self::KIND_STAGE === $kind ) {
			$pattern = self::KIND_ACTIVITY === $kind ? '/^activity-[1-9][0-9]?$/D' : '/^stage-[1-9][0-9]?$/D';
			if ( ! preg_match( $pattern, $key ) || ! in_array( $key, (array) $item_keys, true ) ) {
				return null;
			}
		} elseif ( '' !== $key ) {
			return null; // Home, vault, activities and project have no key.
		}

		if ( '' !== $step ) {
			if ( ! preg_match( '/^[0-9]{1,2}$/D', $step ) || (int) $step > self::MAX_STEP ) {
				return null;
			}
			if ( self::KIND_ACTIVITY !== $kind ) {
				return null; // Only activities have steps.
			}
		}

		if ( '' !== $field ) {
			if ( self::KIND_ACTIVITY !== $kind && self::KIND_STAGE !== $kind ) {
				return null;
			}
			if ( strlen( $field ) > self::MAX_FIELD || ! preg_match( '/^[A-Za-z][A-Za-z0-9_-]*$/D', $field ) ) {
				return null;
			}
		}

		return array(
			'kind'  => $kind,
			'key'   => $key,
			'step'  => $step,
			'field' => $field,
		);
	}

	/**
	 * 0.8.0: the Activity 2 ("turns") prediction page and trial tab of a place.
	 *
	 * prediction: which prediction page is open on step 0 (1 to the number of trials).
	 * trial: which tab is open on step 1 (1 to the number of trials, plus one for the compare tab).
	 * Both are optional and never sent together. They are refused for any other kind, step or
	 * flow, so a forged value cannot reach the database.
	 *
	 * @param mixed $raw    Decoded JSON body (already accepted by clean()).
	 * @param array $place  clean() result.
	 * @param int   $trials Number of trials of the activity's "turns" flow; 0 for any other flow.
	 * @return array{prediction: int, trial: int}|null Null when refused; 0 = not sent.
	 */
	public static function turn( $raw, $place, $trials ) {
		$out = array(
			'prediction' => 0,
			'trial'      => 0,
		);
		if ( ! is_array( $raw ) || ! is_array( $place ) ) {
			return null;
		}
		$has_p = array_key_exists( 'prediction', $raw ) && null !== $raw['prediction'];
		$has_t = array_key_exists( 'trial', $raw ) && null !== $raw['trial'];
		if ( ! $has_p && ! $has_t ) {
			return $out;
		}
		$trials = (int) $trials;
		if ( ( $has_p && $has_t ) || self::KIND_ACTIVITY !== $place['kind'] || $trials <= 0 || $trials > self::MAX_STEP ) {
			return null;
		}
		$name  = $has_p ? 'prediction' : 'trial';
		$value = $raw[ $name ];
		if ( is_string( $value ) && preg_match( '/^[0-9]{1,2}$/D', $value ) ) {
			$value = (int) $value;
		}
		if ( ! is_int( $value ) ) {
			return null;
		}
		$max  = $has_p ? $trials : $trials + 1;
		$step = $has_p ? '0' : '1';
		if ( $value < 1 || $value > $max || $step !== $place['step'] ) {
			return null;
		}
		$out[ $name ] = $value;
		return $out;
	}

	/**
	 * The stored place as sent to the browser, or null when nothing usable is stored.
	 *
	 * @param array|null $row Progress row with the resume_* columns.
	 * @return array{kind: string, key: string, step: string, field: string, version: int}|null
	 */
	public static function from_row( $row ) {
		if ( ! is_array( $row ) || empty( $row['resume_kind'] ) ) {
			return null;
		}
		$clean = self::clean(
			array(
				'kind'  => (string) $row['resume_kind'],
				'key'   => (string) ( isset( $row['resume_key'] ) ? $row['resume_key'] : '' ),
				'step'  => (string) ( isset( $row['resume_step'] ) ? $row['resume_step'] : '' ),
				'field' => (string) ( isset( $row['resume_field'] ) ? $row['resume_field'] : '' ),
			),
			isset( $row['resume_key'] ) ? array( (string) $row['resume_key'] ) : array()
		);
		if ( ! $clean ) {
			return null;
		}
		$clean['version'] = isset( $row['resume_content_version_id'] ) ? (int) $row['resume_content_version_id'] : 0;
		return $clean;
	}
}
