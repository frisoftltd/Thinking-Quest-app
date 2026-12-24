<?php
/**
 * Checks a Final Project stage response (0.4.0). Plain PHP, no WordPress calls.
 *
 * Shape (from JSON); a stage accepts only its own fields (see ProjectRules::STAGES):
 * {
 *   "text":   string,                                    stages 1, 2, 3, 6, 7
 *   "route":  [ { "k": 0..4, "v": int, "c": 0..5 } ],     stage 3 (route planner)
 *   "blocks": [ { "k": 0..3, "v": int } ],               stage 4 (algorithm)
 *   "tests":  [ { "id": "abcd1234", "a": [4 strings],    stage 5 (experiments)
 *                 "r": "" | "worked" | "improve", "saved": bool } ]
 * }
 * - k: 0 drive forward, 1 drive reverse, 2 turn left, 3 turn right, 4 mark a visit.
 *   Drives 1-3000 mm, turns 1-360°, a visit mark has v 0. c is the line colour (0-5).
 * - Up to 40 steps, 10 experiments; each text valid UTF-8, up to 5,000 characters.
 * - Whole numbers only (JSON integers). Unknown fields are refused.
 * - A draft may be incomplete. A submission needs (as in V1.5): the text with more than
 *   spaces; on stage 3 at least one drive; on stage 4 at least one block; on stage 5 at least
 *   one experiment, each complete and saved. Stage 6's file is checked by the controller.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class StageValidator {

	const MAX_TEXT   = 5000;
	const MAX_STEPS  = 40;
	const MAX_TESTS  = 10;
	const PROMPTS    = 4;
	const DRIVE_MIN  = 1;
	const DRIVE_MAX  = 3000;
	const TURN_MIN   = 1;
	const TURN_MAX   = 360;
	const COLOURS    = 6;
	const MARK       = 4;
	const RESULT_OK  = 'worked';
	const RESULT_FIX = 'improve';

	/**
	 * @param mixed  $response Decoded JSON.
	 * @param string $key      Stage item key.
	 * @param string $mode     ResponseValidator::MODE_DRAFT or MODE_SUBMIT.
	 * @return array{valid: bool, fields: string[], value: array}
	 */
	public function validate( $response, $key, $mode = ResponseValidator::MODE_DRAFT ) {
		$stage  = ProjectRules::stage( $key );
		$value  = self::empty_response( $key );
		$fields = array();
		$submit = ResponseValidator::MODE_SUBMIT === $mode;

		if ( ! $stage || ! is_array( $response ) || ( ! empty( $response ) && self::is_list( $response ) ) ) {
			return self::result( array( 'response' ), $value );
		}

		$allowed = array_keys( $value );
		foreach ( array_keys( $response ) as $field ) {
			if ( ! in_array( $field, $allowed, true ) ) {
				$fields[] = (string) $field;
			}
		}

		if ( $stage['text'] && array_key_exists( 'text', $response ) ) {
			if ( self::valid_text( $response['text'] ) ) {
				$value['text'] = $response['text'];
			} else {
				$fields[] = 'text';
			}
		}

		if ( ProjectRules::TOOL_ROUTE === $stage['tool'] && array_key_exists( 'route', $response ) ) {
			$steps = self::steps( $response['route'], 'route', true, $fields );
			if ( null !== $steps ) {
				$value['route'] = $steps;
			}
		}
		if ( ProjectRules::TOOL_ALGORITHM === $stage['tool'] && array_key_exists( 'blocks', $response ) ) {
			$steps = self::steps( $response['blocks'], 'blocks', false, $fields );
			if ( null !== $steps ) {
				$value['blocks'] = $steps;
			}
		}
		if ( ProjectRules::TOOL_EXPERIMENTS === $stage['tool'] && array_key_exists( 'tests', $response ) ) {
			$tests = self::tests( $response['tests'], $fields );
			if ( null !== $tests ) {
				$value['tests'] = $tests;
			}
		}

		if ( $submit && ! $fields ) {
			$fields = self::missing( $stage, $value );
		}

		return self::result( array_values( array_unique( $fields ) ), $value );
	}

	/**
	 * What a stage holds when nothing is saved yet.
	 *
	 * @param string $key Stage item key.
	 * @return array
	 */
	public static function empty_response( $key ) {
		$stage = ProjectRules::stage( $key );
		$out   = array();
		if ( ! $stage ) {
			return $out;
		}
		if ( $stage['text'] ) {
			$out['text'] = '';
		}
		if ( ProjectRules::TOOL_ROUTE === $stage['tool'] ) {
			$out['route'] = array();
		} elseif ( ProjectRules::TOOL_ALGORITHM === $stage['tool'] ) {
			$out['blocks'] = array();
		} elseif ( ProjectRules::TOOL_EXPERIMENTS === $stage['tool'] ) {
			$out['tests'] = array();
		}
		return $out;
	}

	/**
	 * Is an experiment complete? (V1.5 validTest: a result, the first three answers, and the
	 * change unless it worked.)
	 *
	 * @param array $test Validated experiment.
	 * @return bool
	 */
	public static function test_complete( $test ) {
		if ( self::RESULT_OK !== $test['r'] && self::RESULT_FIX !== $test['r'] ) {
			return false;
		}
		for ( $i = 0; $i < self::PROMPTS; $i++ ) {
			if ( 3 === $i && self::RESULT_OK === $test['r'] ) {
				continue;
			}
			if ( ResponseValidator::is_blank( $test['a'][ $i ] ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @param array $stage ProjectRules stage.
	 * @param array $value Validated value.
	 * @return string[] Fields that a submission still needs.
	 */
	private static function missing( $stage, $value ) {
		$fields = array();
		if ( $stage['text'] && ResponseValidator::is_blank( $value['text'] ) ) {
			$fields[] = 'text';
		}
		if ( ProjectRules::TOOL_ROUTE === $stage['tool'] ) {
			$drives = array_filter(
				$value['route'],
				function ( $step ) {
					return $step['k'] < 2;
				}
			);
			if ( ! $drives ) {
				$fields[] = 'route';
			}
		}
		if ( ProjectRules::TOOL_ALGORITHM === $stage['tool'] && ! $value['blocks'] ) {
			$fields[] = 'blocks';
		}
		if ( ProjectRules::TOOL_EXPERIMENTS === $stage['tool'] ) {
			if ( ! $value['tests'] ) {
				$fields[] = 'tests';
			}
			foreach ( $value['tests'] as $i => $test ) {
				if ( ! $test['saved'] || ! self::test_complete( $test ) ) {
					$fields[] = 'tests.' . $i;
				}
			}
		}
		return $fields;
	}

	/**
	 * @param mixed    $list   Steps.
	 * @param string   $name   Field name.
	 * @param bool     $route  Route planner (marks and colours) rather than the algorithm.
	 * @param string[] $fields Errors (by reference).
	 * @return array|null Null when the list itself is not valid.
	 */
	private static function steps( $list, $name, $route, &$fields ) {
		if ( ! is_array( $list ) || ! self::is_list( $list ) || count( $list ) > self::MAX_STEPS ) {
			$fields[] = $name;
			return null;
		}
		$out = array();
		foreach ( $list as $i => $step ) {
			$path = $name . '.' . $i;
			if ( ! is_array( $step ) || ( ! empty( $step ) && self::is_list( $step ) ) ) {
				$fields[] = $path;
				continue;
			}
			$keys = $route ? array( 'k', 'v', 'c' ) : array( 'k', 'v' );
			$bad  = false;
			foreach ( array_keys( $step ) as $field ) {
				if ( ! in_array( $field, $keys, true ) ) {
					$fields[] = $path . '.' . $field;
					$bad      = true;
				}
			}
			$k   = isset( $step['k'] ) ? $step['k'] : null;
			$max = $route ? self::MARK : 3;
			if ( ! is_int( $k ) || $k < 0 || $k > $max ) {
				$fields[] = $path . '.k';
				continue;
			}
			$v = isset( $step['v'] ) ? $step['v'] : null;
			if ( self::MARK === $k ) {
				$ok = 0 === $v;
			} elseif ( $k < 2 ) {
				$ok = is_int( $v ) && $v >= self::DRIVE_MIN && $v <= self::DRIVE_MAX;
			} else {
				$ok = is_int( $v ) && $v >= self::TURN_MIN && $v <= self::TURN_MAX;
			}
			if ( ! $ok ) {
				$fields[] = $path . '.v';
				$bad      = true;
			}
			$clean = array(
				'k' => $k,
				'v' => $v,
			);
			if ( $route ) {
				$c = isset( $step['c'] ) ? $step['c'] : null;
				if ( ! is_int( $c ) || $c < 0 || $c >= self::COLOURS ) {
					$fields[] = $path . '.c';
					$bad      = true;
				}
				$clean['c'] = $c;
			}
			if ( ! $bad ) {
				$out[] = $clean;
			}
		}
		return $out;
	}

	/**
	 * @param mixed    $list   Experiments.
	 * @param string[] $fields Errors (by reference).
	 * @return array|null
	 */
	private static function tests( $list, &$fields ) {
		if ( ! is_array( $list ) || ! self::is_list( $list ) || count( $list ) > self::MAX_TESTS ) {
			$fields[] = 'tests';
			return null;
		}
		$out  = array();
		$seen = array();
		foreach ( $list as $i => $test ) {
			$path = 'tests.' . $i;
			if ( ! is_array( $test ) || ( ! empty( $test ) && self::is_list( $test ) ) ) {
				$fields[] = $path;
				continue;
			}
			$bad = false;
			foreach ( array_keys( $test ) as $field ) {
				if ( ! in_array( $field, array( 'id', 'a', 'r', 'saved' ), true ) ) {
					$fields[] = $path . '.' . $field;
					$bad      = true;
				}
			}
			$id = isset( $test['id'] ) ? $test['id'] : null;
			if ( ! is_string( $id ) || 1 !== preg_match( ProjectRules::TEST_ID_PATTERN, $id ) || isset( $seen[ $id ] ) ) {
				$fields[] = $path . '.id';
				$bad      = true;
			} else {
				$seen[ $id ] = true;
			}
			$answers = array_fill( 0, self::PROMPTS, '' );
			if ( array_key_exists( 'a', $test ) ) {
				$a = $test['a'];
				if ( ! is_array( $a ) || ! self::is_list( $a ) || count( $a ) > self::PROMPTS ) {
					$fields[] = $path . '.a';
					$bad      = true;
				} else {
					foreach ( $a as $j => $text ) {
						if ( self::valid_text( $text ) ) {
							$answers[ $j ] = $text;
						} else {
							$fields[] = $path . '.a.' . $j;
							$bad      = true;
						}
					}
				}
			}
			$r = array_key_exists( 'r', $test ) ? $test['r'] : '';
			if ( ! in_array( $r, array( '', self::RESULT_OK, self::RESULT_FIX ), true ) ) {
				$fields[] = $path . '.r';
				$bad      = true;
			}
			$saved = array_key_exists( 'saved', $test ) ? $test['saved'] : false;
			if ( ! is_bool( $saved ) ) {
				$fields[] = $path . '.saved';
				$bad      = true;
			}
			if ( ! $bad ) {
				$out[] = array(
					'id'    => $id,
					'a'     => $answers,
					'r'     => $r,
					'saved' => $saved,
				);
			}
		}
		return $out;
	}

	/**
	 * @param mixed $text Text.
	 * @return bool
	 */
	private static function valid_text( $text ) {
		if ( ! is_string( $text ) || 1 !== preg_match( '//u', $text ) ) {
			return false;
		}
		$length = function_exists( 'mb_strlen' ) ? (int) mb_strlen( $text, 'UTF-8' ) : (int) preg_match_all( '/./us', $text );
		return $length <= self::MAX_TEXT;
	}

	/**
	 * @param array $array Array.
	 * @return bool
	 */
	private static function is_list( $array ) {
		if ( empty( $array ) ) {
			return true;
		}
		return array_keys( $array ) === range( 0, count( $array ) - 1 );
	}

	/**
	 * @param string[] $fields Fields with errors.
	 * @param array    $value  Normalised value.
	 * @return array
	 */
	private static function result( $fields, $value ) {
		return array(
			'valid'  => empty( $fields ),
			'fields' => $fields,
			'value'  => $value,
		);
	}
}
