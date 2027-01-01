<?php
/**
 * 0.14.0: progress report rules (pure; no WordPress calls, no database).
 *
 * - Section status: the existing step states in five words, as the teacher queue uses them:
 *   verified = Verified, revise = Revise, clarify = Clarify, ready and replied = Waiting, not
 *   started and in progress = Not started. A written examination question is Verified once an
 *   attempt is released, Waiting while an attempt waits for marks, Not started otherwise.
 * - Evidence level: reviews record no independence; the level is the independence recorded on
 *   the earliest active thinking badge whose evidence is that section (independent / guided),
 *   "—" (none) otherwise.
 * - Report summary: plain text, 0..2000 characters after tags are removed and line ends are
 *   normalised; longer text is refused (never cut).
 * - History: reviews and badge awards (and revokes), oldest first.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportRules {

	/** Report summary: at most 2000 characters. */
	const SUMMARY_MAX = 2000;

	const ST_VERIFIED    = 'verified';
	const ST_REVISE      = 'revise';
	const ST_CLARIFY     = 'clarify';
	const ST_WAITING     = 'waiting';
	const ST_NOT_STARTED = 'not_started';

	const LEVEL_NONE = '';

	/** Written examination questions on a report (15 + 15 marks). */
	const EXAM_WRITTEN = 2;

	/**
	 * The report status of a step state.
	 *
	 * @param string $state StepRules::S_* state.
	 * @return string ST_*
	 */
	public static function status( $state ) {
		switch ( (string) $state ) {
			case StepRules::S_VERIFIED:
				return self::ST_VERIFIED;
			case StepRules::S_REVISE:
				return self::ST_REVISE;
			case StepRules::S_CLARIFY:
				return self::ST_CLARIFY;
			case StepRules::S_READY:
			case StepRules::S_REPLIED:
				return self::ST_WAITING;
			default:
				return self::ST_NOT_STARTED;
		}
	}

	/**
	 * The report status of a written examination question.
	 *
	 * @param array[] $attempts The learner's attempts in the chapter.
	 * @return string ST_*
	 */
	public static function exam_status( $attempts ) {
		if ( ExamRules::any_released( $attempts ) ) {
			return self::ST_VERIFIED;
		}
		foreach ( (array) $attempts as $a ) {
			if ( ExamRules::SUBMITTED === (string) $a['status'] ) {
				return self::ST_WAITING;
			}
		}
		return self::ST_NOT_STARTED;
	}

	/**
	 * Cleans a report summary. Null when it is not text or longer than SUMMARY_MAX characters.
	 *
	 * @param mixed $raw Raw value.
	 * @return string|null
	 */
	public static function clean_summary( $raw ) {
		if ( ! is_string( $raw ) || 1 !== preg_match( '//u', $raw ) ) {
			return null; // Not text, or not valid UTF-8.
		}
		$text = str_replace( array( "\r\n", "\r" ), "\n", $raw );
		$text = trim( strip_tags( $text ) );
		$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text );
		return self::length( $text ) > self::SUMMARY_MAX ? null : $text;
	}

	/**
	 * @param string $text Text.
	 * @return int Characters.
	 */
	public static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( (string) $text, 'UTF-8' ) : strlen( utf8_decode( (string) $text ) );
	}

	/**
	 * Evidence level of each section from the active awards: item key => 'independent'|'guided'.
	 * The earliest active award on a section decides.
	 *
	 * @param array[] $awards Active awards (evidence_step = the stage key).
	 * @return array<string, string>
	 */
	public static function levels( $awards ) {
		$by = array();
		foreach ( (array) $awards as $a ) {
			if ( ! empty( $a['revoked_at'] ) || BadgeRules::EVIDENCE_STAGE !== (string) $a['evidence_type'] ) {
				continue;
			}
			$key = (string) $a['evidence_step'];
			if ( '' === $key || ! in_array( (string) $a['independence'], BadgeRules::independence(), true ) ) {
				continue;
			}
			if ( ! isset( $by[ $key ] ) || (int) $a['id'] < (int) $by[ $key ]['id'] ) {
				$by[ $key ] = $a;
			}
		}
		$out = array();
		foreach ( $by as $key => $a ) {
			$out[ $key ] = (string) $a['independence'];
		}
		return $out;
	}

	/**
	 * The report table: one row per activity step, per project stage, per written exam question.
	 *
	 * @param string[]                             $activity_keys Activity keys, in order.
	 * @param string[]                             $stage_keys    Stage keys, in order.
	 * @param array<string, array<string, string>> $states        item key => step => state.
	 * @param array<string, string>                $levels        levels() result.
	 * @param array[]|null                         $attempts      Exam attempts (null = no exam).
	 * @return array[] kind (activity|stage|exam), number, step, status, level.
	 */
	public static function sections( $activity_keys, $stage_keys, $states, $levels, $attempts ) {
		$rows = array();
		foreach ( (array) $activity_keys as $key ) {
			foreach ( StepRules::steps_for( $key ) as $step ) {
				$rows[] = self::row( 'activity', $key, $step, isset( $states[ $key ][ $step ] ) ? $states[ $key ][ $step ] : '', $levels );
			}
		}
		foreach ( (array) $stage_keys as $key ) {
			$rows[] = self::row( 'stage', $key, StepRules::STAGE, isset( $states[ $key ][ StepRules::STAGE ] ) ? $states[ $key ][ StepRules::STAGE ] : '', $levels );
		}
		if ( null !== $attempts ) {
			$status = self::exam_status( $attempts );
			for ( $n = 1; $n <= self::EXAM_WRITTEN; $n++ ) {
				$rows[] = array(
					'kind'   => 'exam',
					'number' => $n,
					'step'   => '',
					'status' => $status,
					'level'  => self::LEVEL_NONE,
				);
			}
		}
		return $rows;
	}

	/**
	 * @param string $kind   activity|stage.
	 * @param string $key    Item key.
	 * @param string $step   Step.
	 * @param string $state  Step state ('' = none).
	 * @param array  $levels levels() result.
	 * @return array
	 */
	private static function row( $kind, $key, $step, $state, $levels ) {
		return array(
			'kind'   => $kind,
			'number' => self::number( $key ),
			'step'   => 'activity' === $kind ? (string) $step : '',
			'status' => self::status( $state ),
			'level'  => isset( $levels[ $key ] ) ? $levels[ $key ] : self::LEVEL_NONE,
		);
	}

	/**
	 * The number of an item key (activity-3 = 3, stage-5 = 5).
	 *
	 * @param string $key Item key.
	 * @return int
	 */
	public static function number( $key ) {
		return preg_match( '/-(\d+)$/', (string) $key, $m ) ? (int) $m[1] : 0;
	}

	/**
	 * Teacher notes: the reviewers' latest non-empty comment per section (activity step, or the
	 * whole item for a review before 0.9.0; project stage), in table order.
	 *
	 * @param string[]             $keys    Activity then stage keys, in order.
	 * @param array<string, array> $reviews item key => review rows (oldest first).
	 * @return array[] kind, number, step, comment, at (UTC MySQL time).
	 */
	public static function comments( $keys, $reviews ) {
		$out = array();
		foreach ( (array) $keys as $key ) {
			$kind   = ItemRules::is_stage_key( $key ) ? 'stage' : 'activity';
			$latest = array();
			foreach ( isset( $reviews[ $key ] ) ? (array) $reviews[ $key ] : array() as $r ) {
				if ( '' === trim( (string) $r['comment'] ) ) {
					continue;
				}
				$step            = 'activity' === $kind ? (string) $r['step'] : '';
				$latest[ $step ] = $r;
			}
			$order = 'activity' === $kind ? array_merge( array( '' ), StepRules::ACTIVITY_STEPS ) : array( '' );
			foreach ( $order as $step ) {
				if ( isset( $latest[ $step ] ) ) {
					$out[] = array(
						'kind'    => $kind,
						'number'  => self::number( $key ),
						'step'    => $step,
						'comment' => (string) $latest[ $step ]['comment'],
						'at'      => (string) $latest[ $step ]['created_at'],
					);
				}
			}
		}
		return $out;
	}

	/**
	 * History: every review and every award (and its revoke), oldest first.
	 *
	 * @param array<string, array> $reviews item key => review rows.
	 * @param array[]              $awards  All awards of the learner in the chapter (revoked too).
	 * @param callable             $name    user id => display name.
	 * @return array[] at, kind (activity|stage|badge), number, step, badge, decision, by.
	 */
	public static function history( $reviews, $awards, $name ) {
		$events = array();
		foreach ( (array) $reviews as $key => $list ) {
			$kind = ItemRules::is_stage_key( $key ) ? 'stage' : 'activity';
			foreach ( (array) $list as $r ) {
				$events[] = array(
					'at'       => (string) $r['created_at'],
					'order'    => array( 0, (int) $r['id'] ),
					'kind'     => $kind,
					'number'   => self::number( $key ),
					'step'     => 'activity' === $kind ? (string) $r['step'] : '',
					'badge'    => '',
					'decision' => self::decision( (string) $r['decision'] ),
					'by'       => (string) call_user_func( $name, (int) $r['reviewer_id'] ),
				);
			}
		}
		foreach ( (array) $awards as $a ) {
			if ( ! BadgeRules::is_badge( isset( $a['badge'] ) ? $a['badge'] : null ) ) {
				continue;
			}
			$events[] = array(
				'at'       => (string) $a['awarded_at'],
				'order'    => array( 1, (int) $a['id'] ),
				'kind'     => 'badge',
				'number'   => 0,
				'step'     => '',
				'badge'    => (string) $a['badge'],
				'decision' => 'awarded',
				'by'       => (string) call_user_func( $name, (int) $a['awarded_by'] ),
			);
			if ( ! empty( $a['revoked_at'] ) ) {
				$events[] = array(
					'at'       => (string) $a['revoked_at'],
					'order'    => array( 2, (int) $a['id'] ),
					'kind'     => 'badge',
					'number'   => 0,
					'step'     => '',
					'badge'    => (string) $a['badge'],
					'decision' => 'revoked',
					'by'       => (string) call_user_func( $name, (int) $a['revoked_by'] ),
				);
			}
		}
		usort(
			$events,
			static function ( $x, $y ) {
				$c = strcmp( $x['at'], $y['at'] );
				if ( 0 !== $c ) {
					return $c;
				}
				return $x['order'] <=> $y['order'];
			}
		);
		foreach ( $events as $i => $e ) {
			unset( $events[ $i ]['order'] );
		}
		return array_values( $events );
	}

	/**
	 * A stored review decision as a history word: verified, clarify, revise or reopened.
	 *
	 * @param string $stored Stored decision.
	 * @return string
	 */
	public static function decision( $stored ) {
		switch ( (string) $stored ) {
			case StepRules::STORED_VERIFIED:
				return 'verified';
			case StepRules::STORED_CLARIFY:
				return 'clarify';
			case StepRules::STORED_REVISION:
				return 'revise';
			default:
				return 'reopened';
		}
	}

	/**
	 * The exam column of the list and the summary: best released total, or "pending" while an
	 * attempt waits for marks, or none.
	 *
	 * @param array[]|null $attempts Attempts (null = no exam).
	 * @return array{best: int|null, pending: bool}
	 */
	public static function exam_cell( $attempts ) {
		$best    = null === $attempts ? null : ExamRules::best_total( $attempts );
		$pending = false;
		if ( null === $best ) {
			foreach ( (array) $attempts as $a ) {
				$pending = $pending || ExamRules::SUBMITTED === (string) $a['status'];
			}
		}
		return array(
			'best'    => $best,
			'pending' => $pending,
		);
	}

	/**
	 * Report list rows sorted by name (case-insensitive, then id).
	 *
	 * @param array[] $rows Rows with name and user_id.
	 * @return array[]
	 */
	public static function sort_by_name( $rows ) {
		$rows = array_values( (array) $rows );
		usort(
			$rows,
			static function ( $a, $b ) {
				$c = strcasecmp( (string) $a['name'], (string) $b['name'] );
				return 0 !== $c ? $c : ( (int) $a['user_id'] <=> (int) $b['user_id'] );
			}
		);
		return $rows;
	}
}
