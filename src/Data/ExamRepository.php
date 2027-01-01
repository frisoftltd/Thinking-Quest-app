<?php
/**
 * 0.13.0: examination attempts and answers (tq_exam_attempts, tq_exam_answers).
 *
 * - begin(): at most one draft or submitted attempt per learner and chapter. A database lock
 *   named after the two, then a transaction that reads the learner's attempts with SELECT ... FOR
 *   UPDATE, returns the open attempt when there is one and only then inserts.
 * - save_answer(): the attempt row is read FOR UPDATE; answers change only while it is a draft.
 * - submit(): one UPDATE ... WHERE status = 'draft' (a second submit changes nothing).
 * - mark(): teacher marks and comments while the attempt is submitted; release is one UPDATE ...
 *   WHERE status = 'submitted'. A released attempt never changes again.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Domain\ExamRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamRepository {

	/**
	 * @param int $id Attempt.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::exam_attempts();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::normalise( $row ) : null;
	}

	/**
	 * A learner's attempts in a chapter, oldest first.
	 *
	 * @param int $learner_id Learner.
	 * @param int $chapter_id Chapter.
	 * @return array[]
	 */
	public function for_learner( $learner_id, $chapter_id ) {
		global $wpdb;
		$table = Tables::exam_attempts();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE learner_id = %d AND chapter_id = %d ORDER BY number ASC, id ASC", (int) $learner_id, (int) $chapter_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( self::class, 'normalise' ), (array) $rows );
	}

	/**
	 * Every attempt of a course's chapter, oldest first.
	 *
	 * @param int $course_id  Course.
	 * @param int $chapter_id Chapter.
	 * @return array[]
	 */
	public function for_chapter( $course_id, $chapter_id ) {
		global $wpdb;
		$table = Tables::exam_attempts();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND chapter_id = %d ORDER BY number ASC, id ASC", (int) $course_id, (int) $chapter_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( self::class, 'normalise' ), (array) $rows );
	}

	/**
	 * Submitted attempts (waiting for marks) in these courses.
	 *
	 * @param int[] $course_ids Courses.
	 * @return int
	 */
	public function waiting_in( $course_ids ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $course_ids ) ) );
		if ( ! $ids ) {
			return 0;
		}
		$table = Tables::exam_attempts();
		$in    = implode( ',', $ids );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE course_id IN ({$in}) AND status = %s", ExamRules::SUBMITTED ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Opens an attempt, or returns the learner's open one.
	 *
	 * @param array    $row     learner_id, course_id, chapter_id, private_version_id.
	 * @param callable $allowed function( array $attempts ): bool, may a new attempt start?
	 * @param callable $variants function( int $n ): string, variants for attempt number n (0-based).
	 * @return array{attempt: array|null, created: bool, refused: bool}
	 */
	public function begin( $row, $allowed, $variants ) {
		global $wpdb;
		$table = Tables::exam_attempts();
		$lock  = 'tq_exam_' . (int) $row['learner_id'] . '_' . (int) $row['chapter_id'];
		$got   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) );
		if ( 1 !== $got ) {
			return array( 'attempt' => null, 'created' => false, 'refused' => false );
		}
		try {
			$wpdb->query( 'START TRANSACTION' );
			$rows     = (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE learner_id = %d AND chapter_id = %d ORDER BY number ASC, id ASC FOR UPDATE", (int) $row['learner_id'], (int) $row['chapter_id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$attempts = array_map( array( self::class, 'normalise' ), $rows );
			foreach ( $attempts as $a ) {
				if ( ExamRules::DRAFT === $a['status'] || ExamRules::SUBMITTED === $a['status'] ) {
					$wpdb->query( 'COMMIT' );
					return array( 'attempt' => $a, 'created' => false, 'refused' => false );
				}
			}
			if ( ! call_user_func( $allowed, $attempts ) ) {
				$wpdb->query( 'COMMIT' );
				return array( 'attempt' => null, 'created' => false, 'refused' => true );
			}
			$n  = count( $attempts );
			$ok = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"INSERT INTO {$table} (learner_id, course_id, chapter_id, private_version_id, number, variants, status, started_at) VALUES (%d, %d, %d, %d, %d, %s, %s, %s)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					(int) $row['learner_id'],
					(int) $row['course_id'],
					(int) $row['chapter_id'],
					(int) $row['private_version_id'],
					$n + 1,
					(string) call_user_func( $variants, $n ),
					ExamRules::DRAFT,
					Tables::now()
				)
			);
			if ( false === $ok ) {
				$wpdb->query( 'ROLLBACK' );
				return array( 'attempt' => null, 'created' => false, 'refused' => false );
			}
			$id = (int) $wpdb->insert_id;
			$wpdb->query( 'COMMIT' );
			return array( 'attempt' => $this->find( $id ), 'created' => true, 'refused' => false );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	/**
	 * Answers of an attempt: slot => row.
	 *
	 * @param int $attempt_id Attempt.
	 * @return array<int, array>
	 */
	public function answers( $attempt_id ) {
		global $wpdb;
		$table = Tables::exam_answers();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE attempt_id = %d ORDER BY slot ASC", (int) $attempt_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['slot'] ] = array(
				'slot'        => (int) $r['slot'],
				'variant'     => (int) $r['variant'],
				'answer'      => (string) $r['answer'],
				'answered_at' => (string) $r['answered_at'],
				'auto_points' => null === $r['auto_points'] ? null : (int) $r['auto_points'],
				'marks'       => null === $r['marks'] ? null : (string) $r['marks'],
				'comment'     => null === $r['comment'] ? null : (string) $r['comment'],
				'marked_by'   => null === $r['marked_by'] ? null : (int) $r['marked_by'],
				'marked_at'   => null === $r['marked_at'] ? null : (string) $r['marked_at'],
			);
		}
		return $out;
	}

	/**
	 * Saves answers while the attempt is a draft.
	 *
	 * @param int                $attempt_id Attempt.
	 * @param array<int, array>  $answers    slot => array( 'variant' => int, 'answer' => string ).
	 * @return int 200 saved, 409 not a draft (nothing changed), 404 missing, 500 database error.
	 */
	public function save_answers( $attempt_id, $answers ) {
		global $wpdb;
		$attempts = Tables::exam_attempts();
		$table    = Tables::exam_answers();
		$wpdb->query( 'START TRANSACTION' );
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$attempts} WHERE id = %d FOR UPDATE", (int) $attempt_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( null === $status ) {
			$wpdb->query( 'ROLLBACK' );
			return 404;
		}
		if ( ExamRules::DRAFT !== (string) $status ) {
			$wpdb->query( 'ROLLBACK' );
			return 409;
		}
		$now = Tables::now();
		foreach ( (array) $answers as $slot => $a ) {
			$ok = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"INSERT INTO {$table} (attempt_id, slot, variant, answer, answered_at) VALUES (%d, %d, %d, %s, %s) ON DUPLICATE KEY UPDATE answer = VALUES(answer), answered_at = VALUES(answered_at)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					(int) $attempt_id,
					(int) $slot,
					(int) $a['variant'],
					(string) $a['answer'],
					$now
				)
			);
			if ( false === $ok ) {
				$wpdb->query( 'ROLLBACK' );
				return 500;
			}
		}
		$wpdb->query( 'COMMIT' );
		return 200;
	}

	/**
	 * Submits a draft: status, time and automatic marks in one transaction.
	 *
	 * @param int             $attempt_id Attempt.
	 * @param callable        $score      function( array $answers ): array|int, with the attempt
	 *                                    row locked: array( 'points' => slot => int, 'auto' => int )
	 *                                    or an HTTP status (422 unanswered).
	 * @return array{status: int, unanswered?: int[]}
	 */
	public function submit( $attempt_id, $score ) {
		global $wpdb;
		$attempts = Tables::exam_attempts();
		$table    = Tables::exam_answers();
		$wpdb->query( 'START TRANSACTION' );
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$attempts} WHERE id = %d FOR UPDATE", (int) $attempt_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( null === $status ) {
			$wpdb->query( 'ROLLBACK' );
			return array( 'status' => 404 );
		}
		if ( ExamRules::DRAFT !== (string) $status ) {
			$wpdb->query( 'ROLLBACK' );
			return array( 'status' => 409 );
		}
		$result = call_user_func( $score, $this->answers( (int) $attempt_id ) );
		if ( ! is_array( $result ) || isset( $result['unanswered'] ) ) {
			$wpdb->query( 'ROLLBACK' );
			return is_array( $result ) ? array( 'status' => 422, 'unanswered' => $result['unanswered'] ) : array( 'status' => 500 );
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$attempts} SET status = %s, submitted_at = %s, auto_score = %d WHERE id = %d AND status = %s", ExamRules::SUBMITTED, Tables::now(), (int) $result['auto'], (int) $attempt_id, ExamRules::DRAFT ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( 1 !== (int) $wpdb->rows_affected ) {
			$wpdb->query( 'ROLLBACK' );
			return array( 'status' => 409 );
		}
		foreach ( (array) $result['points'] as $slot => $points ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET auto_points = %d WHERE attempt_id = %d AND slot = %d", (int) $points, (int) $attempt_id, (int) $slot ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$wpdb->query( 'COMMIT' );
		return array( 'status' => 200 );
	}

	/**
	 * Saves the teacher's marks and comments of written answers; with $release, releases the
	 * result in the same transaction.
	 *
	 * @param int               $attempt_id Attempt.
	 * @param array<int, array> $written    slot => array( 'marks' => string|null, 'comment' => string ).
	 * @param int               $by         Teacher.
	 * @param array|null        $release    null = draft; array( 'written' => int, 'total' => int,
	 *                                      'passed' => bool ) = release.
	 * @return int 200, 404, 409 (not submitted: released already or still a draft), 500.
	 */
	public function mark( $attempt_id, $written, $by, $release = null ) {
		global $wpdb;
		$attempts = Tables::exam_attempts();
		$table    = Tables::exam_answers();
		$wpdb->query( 'START TRANSACTION' );
		$status = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$attempts} WHERE id = %d FOR UPDATE", (int) $attempt_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( null === $status ) {
			$wpdb->query( 'ROLLBACK' );
			return 404;
		}
		if ( ExamRules::SUBMITTED !== (string) $status ) {
			$wpdb->query( 'ROLLBACK' );
			return 409;
		}
		$now = Tables::now();
		foreach ( (array) $written as $slot => $w ) {
			$marks = ( null === $w['marks'] || '' === $w['marks'] ) ? 'NULL' : $wpdb->prepare( '%s', (string) $w['marks'] );
			$ok    = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"UPDATE {$table} SET marks = {$marks}, comment = %s, marked_by = %d, marked_at = %s WHERE attempt_id = %d AND slot = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					(string) $w['comment'],
					(int) $by,
					$now,
					(int) $attempt_id,
					(int) $slot
				)
			);
			if ( false === $ok ) {
				$wpdb->query( 'ROLLBACK' );
				return 500;
			}
		}
		if ( null === $release ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$attempts} SET teacher_draft_at = %s WHERE id = %d AND status = %s", $now, (int) $attempt_id, ExamRules::SUBMITTED ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$wpdb->query( $wpdb->prepare( "UPDATE {$attempts} SET status = %s, written_score = %d, total = %d, passed = %d, released_at = %s, released_by = %d WHERE id = %d AND status = %s", ExamRules::RELEASED, (int) $release['written'], (int) $release['total'], $release['passed'] ? 1 : 0, $now, (int) $by, (int) $attempt_id, ExamRules::SUBMITTED ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( 1 !== (int) $wpdb->rows_affected ) {
				$wpdb->query( 'ROLLBACK' );
				return 409;
			}
		}
		$wpdb->query( 'COMMIT' );
		return 200;
	}

	/**
	 * @param array $row Raw row.
	 * @return array
	 */
	public static function normalise( $row ) {
		$int = array( 'id', 'learner_id', 'course_id', 'chapter_id', 'private_version_id', 'number' );
		foreach ( $int as $k ) {
			$row[ $k ] = (int) $row[ $k ];
		}
		foreach ( array( 'released_by', 'auto_score', 'written_score', 'total', 'passed' ) as $k ) {
			$row[ $k ] = ( ! isset( $row[ $k ] ) || null === $row[ $k ] ) ? null : (int) $row[ $k ];
		}
		foreach ( array( 'submitted_at', 'released_at', 'teacher_draft_at' ) as $k ) {
			$row[ $k ] = ( ! isset( $row[ $k ] ) || null === $row[ $k ] ) ? null : (string) $row[ $k ];
		}
		$row['variants'] = (string) $row['variants'];
		$row['status']   = (string) $row['status'];
		return $row;
	}
}
