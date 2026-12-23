<?php
/**
 * Checks a learner response. Plain PHP, no WordPress calls.
 *
 * Shape (from JSON):
 * {
 *   "answers":  [ string, string ],
 *   "evidence": string,
 *   "route":    [ { "type": "drive", "dir": "forward|reverse", "value": 1..2000 },
 *                 { "type": "turn",  "dir": "right|left",      "value": 1..360  } ]
 * }
 * - Each text: valid UTF-8, up to 5,000 characters.
 * - Route: up to 20 blocks, whole numbers only (JSON integers). Unknown fields are refused.
 * - A draft may be incomplete (missing keys become empty values). A submission needs both
 *   answers and the evidence with more than spaces; the route stays optional.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ResponseValidator {

	const MODE_DRAFT  = 'draft';
	const MODE_SUBMIT = 'submit';

	const MAX_TEXT    = 5000;
	const MAX_BLOCKS  = 20;
	const ANSWERS     = 2;
	const DRIVE_MIN   = 1;
	const DRIVE_MAX   = 2000;
	const TURN_MIN    = 1;
	const TURN_MAX    = 360;

	/**
	 * @param mixed  $response Decoded JSON.
	 * @param string $mode     MODE_DRAFT or MODE_SUBMIT.
	 * @return array{valid: bool, fields: string[], value: array}
	 */
	public function validate( $response, $mode = self::MODE_DRAFT ) {
		$fields = array();
		$value  = self::empty_response();
		$submit = self::MODE_SUBMIT === $mode;

		if ( ! is_array( $response ) || ( ! empty( $response ) && self::is_list( $response ) ) ) {
			return self::result( array( 'response' ), $value );
		}

		foreach ( array_keys( $response ) as $key ) {
			if ( ! in_array( $key, array( 'answers', 'evidence', 'route' ), true ) ) {
				$fields[] = (string) $key;
			}
		}

		// Answers.
		if ( array_key_exists( 'answers', $response ) ) {
			$answers = $response['answers'];
			if ( ! is_array( $answers ) || ! self::is_list( $answers ) || count( $answers ) > self::ANSWERS ) {
				$fields[] = 'answers';
			} else {
				foreach ( $answers as $i => $text ) {
					if ( ! self::valid_text( $text ) ) {
						$fields[] = 'answers.' . $i;
					} else {
						$value['answers'][ $i ] = $text;
					}
				}
			}
		}

		// Evidence.
		if ( array_key_exists( 'evidence', $response ) ) {
			if ( ! self::valid_text( $response['evidence'] ) ) {
				$fields[] = 'evidence';
			} else {
				$value['evidence'] = $response['evidence'];
			}
		}

		// Route.
		if ( array_key_exists( 'route', $response ) ) {
			$route = $response['route'];
			if ( ! is_array( $route ) || ! self::is_list( $route ) || count( $route ) > self::MAX_BLOCKS ) {
				$fields[] = 'route';
			} else {
				foreach ( $route as $i => $block ) {
					$block_fields = self::block_errors( $block, 'route.' . $i );
					if ( $block_fields ) {
						$fields = array_merge( $fields, $block_fields );
					} else {
						$value['route'][] = array(
							'type'  => $block['type'],
							'dir'   => $block['dir'],
							'value' => $block['value'],
						);
					}
				}
			}
		}

		if ( $submit ) {
			for ( $i = 0; $i < self::ANSWERS; $i++ ) {
				if ( self::is_blank( $value['answers'][ $i ] ) && ! in_array( 'answers.' . $i, $fields, true ) && ! in_array( 'answers', $fields, true ) ) {
					$fields[] = 'answers.' . $i;
				}
			}
			if ( self::is_blank( $value['evidence'] ) && ! in_array( 'evidence', $fields, true ) ) {
				$fields[] = 'evidence';
			}
		}

		return self::result( array_values( array_unique( $fields ) ), $value );
	}

	/**
	 * @return array
	 */
	public static function empty_response() {
		return array(
			'answers'  => array_fill( 0, self::ANSWERS, '' ),
			'evidence' => '',
			'route'    => array(),
		);
	}

	/**
	 * Has the learner typed or built anything?
	 *
	 * @param array $value Validated response.
	 * @return bool
	 */
	public static function has_content( $value ) {
		if ( ! empty( $value['route'] ) ) {
			return true;
		}
		foreach ( array_merge( (array) $value['answers'], array( $value['evidence'] ) ) as $text ) {
			if ( ! self::is_blank( (string) $text ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Empty or only white space (Unicode spaces and zero-width characters too).
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function is_blank( $text ) {
		$stripped = preg_replace( '/[\s\p{Z}\x{200B}\x{200C}\x{200D}\x{2060}\x{FEFF}]+/u', '', (string) $text );
		return null === $stripped ? true : '' === $stripped;
	}

	/**
	 * @param mixed $text Text.
	 * @return bool
	 */
	private static function valid_text( $text ) {
		if ( ! is_string( $text ) || 1 !== preg_match( '//u', $text ) ) {
			return false; // Not a string, or not valid UTF-8.
		}
		return self::length( $text ) <= self::MAX_TEXT;
	}

	/**
	 * Characters (Unicode code points), without needing mbstring.
	 *
	 * @param string $text Valid UTF-8.
	 * @return int
	 */
	private static function length( $text ) {
		if ( function_exists( 'mb_strlen' ) ) {
			return (int) mb_strlen( $text, 'UTF-8' );
		}
		return (int) preg_match_all( '/./us', $text );
	}

	/**
	 * @param mixed  $block Block.
	 * @param string $path  Field path, e.g. "route.3".
	 * @return string[] Field names with errors (empty = valid).
	 */
	private static function block_errors( $block, $path ) {
		if ( ! is_array( $block ) || ( ! empty( $block ) && self::is_list( $block ) ) ) {
			return array( $path );
		}
		$errors = array();
		foreach ( array_keys( $block ) as $key ) {
			if ( ! in_array( $key, array( 'type', 'dir', 'value' ), true ) ) {
				$errors[] = $path . '.' . $key;
			}
		}
		$type = isset( $block['type'] ) ? $block['type'] : null;
		if ( 'drive' === $type ) {
			$dirs = array( 'forward', 'reverse' );
			$min  = self::DRIVE_MIN;
			$max  = self::DRIVE_MAX;
		} elseif ( 'turn' === $type ) {
			$dirs = array( 'right', 'left' );
			$min  = self::TURN_MIN;
			$max  = self::TURN_MAX;
		} else {
			$errors[] = $path . '.type';
			return $errors;
		}
		if ( ! isset( $block['dir'] ) || ! in_array( $block['dir'], $dirs, true ) ) {
			$errors[] = $path . '.dir';
		}
		if ( ! isset( $block['value'] ) || ! is_int( $block['value'] ) || $block['value'] < $min || $block['value'] > $max ) {
			$errors[] = $path . '.value';
		}
		return $errors;
	}

	/**
	 * Keys 0..n-1 in order (array_is_list for PHP 7.4).
	 *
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
