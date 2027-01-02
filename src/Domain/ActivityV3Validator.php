<?php
/**
 * Checks a version 3 activity response (0.6.0). Plain PHP, no WordPress calls.
 *
 * Every response carries "format": 3. The keys depend on the activity's flow:
 * - drive (Activity 1): pred, reason, ran, where, face, match, explain, blocks
 * - turns (Activity 2): p [3], why [3], t [3], match, explain, pick
 * - grid  (Activity 3): point "x,y", pred, reason, ran, where, face, match, explain, blocks
 * Choices are option ids from the item's own content version; texts are valid UTF-8 of up to
 * 5,000 characters; blocks are { op, v } with whole numbers (drive 1-2000 mm, turn 1-360°).
 * Unknown keys are refused. A draft may be incomplete (a block row may be { "op": "", "v": null });
 * a submission needs every step. The checks never say whether a prediction is right.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ActivityV3Validator {

	const MODE_DRAFT  = 'draft';
	const MODE_SUBMIT = 'submit';

	const MAX_TEXT  = 5000;
	const DRIVE_MIN = 1;
	const DRIVE_MAX = 2000;
	const TURN_MIN  = 1;
	const TURN_MAX  = 360;
	const TRIALS    = 3;

	const FLOW_DRIVE = 'drive';
	const FLOW_TURNS = 'turns';
	const FLOW_GRID  = 'grid';

	/**
	 * Keys allowed per flow.
	 *
	 * @param string $flow Flow.
	 * @return string[]
	 */
	public static function keys( $flow ) {
		switch ( $flow ) {
			case self::FLOW_DRIVE:
				return array( 'format', 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks' );
			case self::FLOW_TURNS:
				return array( 'format', 'p', 'why', 't', 'match', 'explain', 'pick' );
			case self::FLOW_GRID:
				return array( 'format', 'point', 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks' );
		}
		return array();
	}

	/**
	 * The empty response of a flow.
	 *
	 * @param string $flow Flow.
	 * @return array
	 */
	public static function empty_response( $flow ) {
		if ( self::FLOW_TURNS === $flow ) {
			return array(
				'format'  => ActivityVersion::FORMAT,
				'p'       => array_fill( 0, self::TRIALS, '' ),
				'why'     => array_fill( 0, self::TRIALS, '' ),
				't'       => array_fill( 0, self::TRIALS, '' ),
				'match'   => '',
				'explain' => '',
				'pick'    => '',
			);
		}
		$value = array( 'format' => ActivityVersion::FORMAT );
		if ( self::FLOW_GRID === $flow ) {
			$value['point'] = '';
		}
		return array_merge(
			$value,
			array(
				'pred'    => '',
				'reason'  => '',
				'ran'     => false,
				'where'   => '',
				'face'    => '',
				'match'   => '',
				'explain' => '',
				'blocks'  => array(),
			)
		);
	}

	/**
	 * @param mixed  $response Decoded JSON.
	 * @param array  $activity The activity definition from the item's version 3 content.
	 * @param array  $labels   The content's shared labels (dirs, ops).
	 * @param string $mode     MODE_DRAFT or MODE_SUBMIT.
	 * @return array{valid: bool, fields: string[], value: array}
	 */
	public function validate( $response, $activity, $labels, $mode = self::MODE_DRAFT ) {
		$flow   = isset( $activity['flow'] ) ? (string) $activity['flow'] : '';
		$allow  = self::keys( $flow );
		$value  = self::empty_response( $flow );
		$fields = array();
		$submit = self::MODE_SUBMIT === $mode;

		if ( ! $allow ) {
			return self::result( array( 'response' ), $value );
		}
		if ( ! is_array( $response ) || empty( $response ) || self::is_list( $response ) ) {
			return self::result( array( 'response' ), $value );
		}
		foreach ( array_keys( $response ) as $key ) {
			if ( ! in_array( $key, $allow, true ) ) {
				$fields[] = (string) $key;
			}
		}
		if ( ! isset( $response['format'] ) || ActivityVersion::FORMAT !== $response['format'] ) {
			$fields[] = 'format';
		}

		$dirs  = self::ids( isset( $labels['dirs'] ) ? $labels['dirs'] : array() );
		$test  = isset( $activity['test'] ) && is_array( $activity['test'] ) ? $activity['test'] : array();
		$match = self::ids( isset( $test['match'] ) ? $test['match'] : array() );

		if ( self::FLOW_TURNS === $flow ) {
			$this->check_list( $response, 'p', $dirs, $value, $fields );
			$this->check_list( $response, 't', $dirs, $value, $fields );
			$this->check_text_list( $response, 'why', $value, $fields );
			$picks = self::ids( isset( $activity['apply']['choices'] ) ? $activity['apply']['choices'] : array() );
			$this->check_choice( $response, 'pick', $picks, $value, $fields );
		} else {
			$preds = self::FLOW_GRID === $flow ? $dirs : self::ids( isset( $activity['predict']['options'] ) ? $activity['predict']['options'] : array() );
			$this->check_choice( $response, 'pred', $preds, $value, $fields );
			$this->check_text( $response, 'reason', $value, $fields );
			$this->check_choice( $response, 'where', self::ids( isset( $test['where'] ) ? $test['where'] : array() ), $value, $fields );
			$this->check_choice( $response, 'face', $dirs, $value, $fields );
			if ( array_key_exists( 'ran', $response ) ) {
				if ( is_bool( $response['ran'] ) ) {
					$value['ran'] = $response['ran'];
				} else {
					$fields[] = 'ran';
				}
			}
			if ( self::FLOW_GRID === $flow && array_key_exists( 'point', $response ) ) {
				$grid = isset( $activity['predict']['grid'] ) ? $activity['predict']['grid'] : array();
				if ( self::valid_point( $response['point'], $grid ) ) {
					$value['point'] = $response['point'];
				} else {
					$fields[] = 'point';
				}
			}
			$this->check_blocks( $response, $activity, $value, $fields );
		}
		$this->check_choice( $response, 'match', $match, $value, $fields );
		$this->check_text( $response, 'explain', $value, $fields );

		if ( $submit ) {
			$fields = array_merge( $fields, self::missing( $flow, $value, $activity, $fields ) );
		}

		return self::result( array_values( array_unique( $fields ) ), $value );
	}

	/**
	 * Fields a submission still needs, in the order the learner meets them.
	 *
	 * @param string   $flow     Flow.
	 * @param array    $value    Normalised value.
	 * @param array    $activity Activity definition.
	 * @param string[] $bad      Fields already refused.
	 * @return string[]
	 */
	public static function missing( $flow, $value, $activity, $bad = array() ) {
		$out  = array();
		$need = function ( $field, $empty ) use ( &$out, $bad ) {
			if ( $empty && ! in_array( $field, $bad, true ) ) {
				$out[] = $field;
			}
		};
		if ( self::FLOW_TURNS === $flow ) {
			for ( $i = 0; $i < self::TRIALS; $i++ ) {
				$need( 'p.' . $i, '' === $value['p'][ $i ] );
				$need( 'why.' . $i, ResponseValidator::is_blank( $value['why'][ $i ] ) );
			}
			for ( $i = 0; $i < self::TRIALS; $i++ ) {
				$need( 't.' . $i, '' === $value['t'][ $i ] );
			}
			// 0.15.0: the match is worked out from p[] and t[] (ActivityV3Rules); never asked.
			$need( 'explain', ResponseValidator::is_blank( $value['explain'] ) );
			$need( 'pick', '' === $value['pick'] );
			return $out;
		}
		if ( self::FLOW_GRID === $flow ) {
			$need( 'point', '' === $value['point'] );
		}
		$need( 'pred', '' === $value['pred'] );
		$need( 'reason', ResponseValidator::is_blank( $value['reason'] ) );
		$need( 'ran', true !== $value['ran'] );
		$need( 'where', '' === $value['where'] );
		$need( 'face', '' === $value['face'] );
		$need( 'match', '' === $value['match'] );
		$need( 'explain', ResponseValidator::is_blank( $value['explain'] ) );

		$max    = self::max_blocks( $activity );
		$blocks = $value['blocks'];
		$bad_block = false;
		foreach ( $bad as $field ) {
			if ( 'blocks' === $field || 0 === strpos( (string) $field, 'blocks.' ) ) {
				$bad_block = true; // Already refused: say it once.
			}
		}
		if ( ! $bad_block ) {
			if ( ! $blocks || count( $blocks ) > $max ) {
				$out[] = 'blocks';
			} else {
				foreach ( $blocks as $i => $block ) {
					$need( 'blocks.' . $i . '.op', '' === $block['op'] );
					$need( 'blocks.' . $i . '.v', null === $block['v'] );
				}
			}
		}
		return $out;
	}

	/**
	 * Has the learner chosen or typed anything?
	 *
	 * @param array $value Normalised value.
	 * @return bool
	 */
	public static function has_content( $value ) {
		return ActivityVersion::draft_has_content( $value );
	}

	/**
	 * @param array $activity Activity definition.
	 * @return int
	 */
	private static function max_blocks( $activity ) {
		return isset( $activity['apply']['max_blocks'] ) ? max( 1, (int) $activity['apply']['max_blocks'] ) : 20;
	}

	private function check_choice( $response, $key, $ids, &$value, &$fields ) {
		if ( ! array_key_exists( $key, $response ) ) {
			return;
		}
		$v = $response[ $key ];
		if ( is_string( $v ) && ( '' === $v || in_array( $v, $ids, true ) ) ) {
			$value[ $key ] = $v;
		} else {
			$fields[] = $key;
		}
	}

	private function check_text( $response, $key, &$value, &$fields ) {
		if ( ! array_key_exists( $key, $response ) ) {
			return;
		}
		if ( self::valid_text( $response[ $key ] ) ) {
			$value[ $key ] = $response[ $key ];
		} else {
			$fields[] = $key;
		}
	}

	private function check_list( $response, $key, $ids, &$value, &$fields ) {
		if ( ! array_key_exists( $key, $response ) ) {
			return;
		}
		$list = $response[ $key ];
		if ( ! is_array( $list ) || ! self::is_list( $list ) || count( $list ) > self::TRIALS ) {
			$fields[] = $key;
			return;
		}
		foreach ( $list as $i => $v ) {
			if ( is_string( $v ) && ( '' === $v || in_array( $v, $ids, true ) ) ) {
				$value[ $key ][ $i ] = $v;
			} else {
				$fields[] = $key . '.' . $i;
			}
		}
	}

	private function check_text_list( $response, $key, &$value, &$fields ) {
		if ( ! array_key_exists( $key, $response ) ) {
			return;
		}
		$list = $response[ $key ];
		if ( ! is_array( $list ) || ! self::is_list( $list ) || count( $list ) > self::TRIALS ) {
			$fields[] = $key;
			return;
		}
		foreach ( $list as $i => $v ) {
			if ( self::valid_text( $v ) ) {
				$value[ $key ][ $i ] = $v;
			} else {
				$fields[] = $key . '.' . $i;
			}
		}
	}

	private function check_blocks( $response, $activity, &$value, &$fields ) {
		if ( ! array_key_exists( 'blocks', $response ) ) {
			return;
		}
		$blocks = $response['blocks'];
		$ops    = isset( $activity['apply']['ops'] ) ? (array) $activity['apply']['ops'] : array();
		if ( ! is_array( $blocks ) || ! self::is_list( $blocks ) || count( $blocks ) > self::max_blocks( $activity ) ) {
			$fields[] = 'blocks';
			return;
		}
		foreach ( $blocks as $i => $block ) {
			$path = 'blocks.' . $i;
			if ( ! is_array( $block ) || self::is_list( $block ) ) {
				$fields[] = $path;
				continue;
			}
			$bad = false;
			foreach ( array_keys( $block ) as $key ) {
				if ( 'op' !== $key && 'v' !== $key ) {
					$fields[] = $path . '.' . $key;
					$bad      = true;
				}
			}
			$op = array_key_exists( 'op', $block ) ? $block['op'] : '';
			$v  = array_key_exists( 'v', $block ) ? $block['v'] : null;
			if ( ! is_string( $op ) || ( '' !== $op && ! in_array( $op, $ops, true ) ) ) {
				$fields[] = $path . '.op';
				$bad      = true;
			}
			$turn = is_string( $op ) && 0 === strpos( $op, 'turn_' );
			$min  = $turn ? self::TURN_MIN : self::DRIVE_MIN;
			$max  = $turn ? self::TURN_MAX : self::DRIVE_MAX;
			if ( null !== $v && ( ! is_int( $v ) || $v < $min || $v > $max ) ) {
				$fields[] = $path . '.v';
				$bad      = true;
			}
			if ( ! $bad ) {
				$value['blocks'][] = array(
					'op' => $op,
					'v'  => $v,
				);
			}
		}
		if ( count( $value['blocks'] ) !== count( $blocks ) ) {
			$value['blocks'] = array(); // Keep nothing half-checked.
		}
	}

	/**
	 * @param mixed $point Point.
	 * @param array $grid  Grid bounds.
	 * @return bool
	 */
	private static function valid_point( $point, $grid ) {
		if ( '' === $point ) {
			return true;
		}
		if ( ! is_string( $point ) || 1 !== preg_match( '/^(-?\d),(-?\d)$/', $point, $m ) ) {
			return false;
		}
		$x = (int) $m[1];
		$y = (int) $m[2];
		if ( '-0' === $m[1] || '-0' === $m[2] ) {
			return false;
		}
		$x_min = isset( $grid['x_min'] ) ? (int) $grid['x_min'] : -3;
		$x_max = isset( $grid['x_max'] ) ? (int) $grid['x_max'] : 3;
		$y_min = isset( $grid['y_min'] ) ? (int) $grid['y_min'] : -1;
		$y_max = isset( $grid['y_max'] ) ? (int) $grid['y_max'] : 5;
		return $x >= $x_min && $x <= $x_max && $y >= $y_min && $y <= $y_max;
	}

	/**
	 * @param mixed $list Option list [{id, ...}].
	 * @return string[]
	 */
	private static function ids( $list ) {
		$out = array();
		foreach ( (array) $list as $option ) {
			if ( is_array( $option ) && isset( $option['id'] ) && is_string( $option['id'] ) ) {
				$out[] = $option['id'];
			}
		}
		return $out;
	}

	private static function valid_text( $text ) {
		if ( ! is_string( $text ) || 1 !== preg_match( '//u', $text ) ) {
			return false;
		}
		$length = function_exists( 'mb_strlen' ) ? (int) mb_strlen( $text, 'UTF-8' ) : (int) preg_match_all( '/./us', $text );
		return $length <= self::MAX_TEXT;
	}

	private static function is_list( $array ) {
		if ( empty( $array ) ) {
			return true;
		}
		return array_keys( $array ) === range( 0, count( $array ) - 1 );
	}

	private static function result( $fields, $value ) {
		return array(
			'valid'  => empty( $fields ),
			'fields' => $fields,
			'value'  => $value,
		);
	}
}
