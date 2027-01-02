<?php
/**
 * 0.14.0: progress reports (teacher workspace: Progress reports list and one learner's report).
 *
 * - Only those who may review the chapter (an instructor of the course, or an administrator;
 *   BadgeService::can_teach) get a list, a report or may save a summary. Learners never get a
 *   report, not even their own.
 * - The list and the report reuse the My learners roster (BadgeService::roster): the same
 *   learners (enrolled, not staff), Verified N/18 (or /16 without an examination), Badges n/5
 *   and Progression. The Exam column is the best released total, "pending" while an attempt
 *   waits for marks, none otherwise.
 * - A report carries the learner's name only: no e-mail address, username or id.
 * - The report table, the teacher notes and the history come from existing data (items, step
 *   reviews, badge awards, exam attempts); only the "Report summary" is stored
 *   (tq_report_notes, 0..2000 characters).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Data\AwardRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\ReportNotesRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportService {

	/** @var BadgeService */
	private $badges;

	/** @var ContentRepository */
	private $content;

	/** @var ItemRepository */
	private $items;

	/** @var AwardRepository */
	private $awards;

	/** @var ReportNotesRepository */
	private $notes;

	/** @var array<int, string> */
	private $names = array();

	/** @var array<int, array> Roster per chapter (one request). */
	private $rosters = array();

	public function __construct( BadgeService $badges, ContentRepository $content, ItemRepository $items, AwardRepository $awards, ReportNotesRepository $notes ) {
		$this->badges  = $badges;
		$this->content = $content;
		$this->items   = $items;
		$this->awards  = $awards;
		$this->notes   = $notes;
	}

	/**
	 * Progress reports are on: the "New Home dashboard" setting and schema 19.
	 *
	 * @return bool
	 */
	public static function active() {
		return Settings::home_dashboard() && Migrator::reports_ready();
	}

	/**
	 * @param int $id Chapter.
	 * @return array|null
	 */
	public function chapter( $id ) {
		return $this->badges->chapter( $id );
	}

	/**
	 * May the current user open reports of this chapter (a reviewer of the course)?
	 *
	 * @param array $chapter Chapter.
	 * @param bool  $log     Log an administrator's opening.
	 * @return bool
	 */
	public function can_teach( $chapter, $log = false ) {
		return $this->badges->can_teach( $chapter, $log );
	}

	/**
	 * The list: one row per learner, sorted by name.
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return array chapter_id, exam (bool), learners: user_id, name, initial, steps_verified,
	 *               steps_total, exam_best, exam_pending, badges, badges_total, progression.
	 */
	public function reports( $chapter ) {
		$roster   = $this->roster( $chapter );
		$exam     = $this->exam();
		$has_exam = $exam && $exam->exists( $chapter );
		$tries    = $exam ? $exam->chapter_attempts( $chapter ) : array();
		$out      = array();
		foreach ( $roster['learners'] as $row ) {
			$out[] = $this->list_row( $row, $has_exam ? ( isset( $tries[ (int) $row['user_id'] ] ) ? $tries[ (int) $row['user_id'] ] : array() ) : null );
		}
		return array(
			'chapter_id' => (int) $chapter['id'],
			'exam'       => $has_exam,
			'learners'   => ReportRules::sort_by_name( $out ),
		);
	}

	/**
	 * One learner's report, or a status (404: not a learner of the course).
	 *
	 * @param array $chapter    Chapter (access checked).
	 * @param int   $learner_id Learner.
	 * @return array status, report (when 200).
	 */
	public function report( $chapter, $learner_id ) {
		$row = $this->learner_row( $chapter, $learner_id );
		if ( ! $row ) {
			return array( 'status' => 404 );
		}
		$learner_id = (int) $learner_id;
		$course_id  = (int) $chapter['tutor_course_id'];
		$exam       = $this->exam();
		$attempts   = ( $exam && $exam->exists( $chapter ) ) ? $exam->attempts( $chapter, $learner_id ) : null;

		$keys   = $this->keys( $chapter );
		$acts   = array_values( array_filter( $keys, array( ItemRules::class, 'is_activity_key' ) ) );
		$stages = array_values( array_filter( $keys, array( ItemRules::class, 'is_stage_key' ) ) );
		$items  = array_intersect_key( $this->items->for_learner( $course_id, $learner_id, (int) $chapter['id'] ), array_flip( $keys ) );
		$ids    = array();
		foreach ( $items as $item ) {
			$ids[] = (int) $item['id'];
		}
		$data    = StepService::load( $ids );
		$states  = StepService::all_states( $items, $data );
		$reviews = array();
		foreach ( $items as $key => $item ) {
			$id = (int) $item['id'];
			if ( ! empty( $data['reviews'][ $id ] ) ) {
				$reviews[ (string) $key ] = $data['reviews'][ $id ];
			}
		}
		$all    = $this->awards->for_learner_chapter( $course_id, (int) $chapter['id'], $learner_id );
		$active = BadgeRules::active_by_badge( $all );
		$badges = array();
		foreach ( $active as $badge => $a ) {
			$badges[] = array(
				'badge'        => (string) $badge,
				'independence' => (string) $a['independence'],
				'explanation'  => (string) $a['explanation'],
				'awarded_at'   => BadgeService::iso( (string) $a['awarded_at'] ),
			);
		}
		$history = array();
		foreach ( ReportRules::history( $reviews, $all, array( $this, 'name' ) ) as $e ) {
			$e['at']   = BadgeService::iso( $e['at'] );
			$history[] = $e;
		}
		$comments = array();
		foreach ( ReportRules::comments( array_merge( $acts, $stages ), $reviews ) as $c ) {
			$c['at']    = BadgeService::iso( $c['at'] );
			$comments[] = $c;
		}
		$note = $this->notes->find( $learner_id, $course_id, (int) $chapter['id'] );
		$list = $this->list_row( $row, $attempts );
		unset( $list['user_id'], $list['initial'] );
		return array(
			'status' => 200,
			'report' => array(
				'chapter_id'       => (int) $chapter['id'],
				'chapter_position' => (int) $chapter['position'],
				'exam'             => null !== $attempts,
				'summary'          => $list,
				'sections'         => ReportRules::sections( $acts, $stages, $states, ReportRules::levels( $active ), $attempts ),
				'comments'         => $comments,
				'badges'           => $badges,
				'history'          => $history,
				'note'             => array(
					'summary'    => $note ? $note['summary'] : '',
					'updated_at' => $note ? BadgeService::iso( $note['updated_at'] ) : '',
					'updated_by' => $note ? $this->name( $note['updated_by'] ) : '',
				),
			),
		);
	}

	/**
	 * Saves the report summary of one learner (0..2000 characters).
	 *
	 * @param array $chapter    Chapter (access checked).
	 * @param int   $learner_id Learner.
	 * @param mixed $summary    Raw summary.
	 * @return array status (200, 404, 422, 500), note (when 200).
	 */
	public function save_note( $chapter, $learner_id, $summary ) {
		if ( ! $this->learner_row( $chapter, $learner_id ) ) {
			return array( 'status' => 404 );
		}
		$clean = ReportRules::clean_summary( $summary );
		if ( null === $clean ) {
			return array( 'status' => 422 );
		}
		$row = $this->notes->save( (int) $learner_id, (int) $chapter['tutor_course_id'], (int) $chapter['id'], $clean, (int) get_current_user_id() );
		if ( ! $row ) {
			return array( 'status' => 500 );
		}
		return array(
			'status' => 200,
			'note'   => array(
				'summary'    => $row['summary'],
				'updated_at' => BadgeService::iso( $row['updated_at'] ),
				'updated_by' => $this->name( $row['updated_by'] ),
			),
		);
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * @param array        $row      Roster row.
	 * @param array[]|null $attempts Exam attempts (null = no exam).
	 * @return array
	 */
	private function list_row( $row, $attempts ) {
		$cell = ReportRules::exam_cell( $attempts );
		return array(
			'user_id'        => (int) $row['user_id'],
			'name'           => (string) $row['name'],
			'initial'        => (string) $row['initial'],
			'steps_verified' => (int) $row['steps_verified'],
			'steps_total'    => (int) $row['steps_total'],
			'exam_best'      => $cell['best'],
			'exam_pending'   => $cell['pending'],
			'badges'         => (int) $row['badges'],
			'badges_total'   => (int) $row['badges_total'],
			'progression'    => isset( $row['progression'] ) ? (string) $row['progression'] : 'not_yet',
		);
	}

	/**
	 * The roster row of a learner of the chapter's course, or null.
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return array|null
	 */
	private function learner_row( $chapter, $learner_id ) {
		// 0.17.0: a direct address checks the classroom scope, not the "My classrooms" choice.
		foreach ( $this->roster( $chapter, false )['learners'] as $row ) {
			if ( (int) $row['user_id'] === (int) $learner_id && (int) $learner_id > 0 ) {
				return $row;
			}
		}
		return null;
	}

	/**
	 * @param array $chapter Chapter.
	 * @return array BadgeService::roster() result.
	 */
	private function roster( $chapter, $view = true ) {
		$id = (int) $chapter['id'] . ( $view ? 'v' : 's' );
		if ( ! isset( $this->rosters[ $id ] ) ) {
			$this->rosters[ $id ] = $this->badges->roster( $chapter, $view );
		}
		return $this->rosters[ $id ];
	}

	/**
	 * @return ExamService|null
	 */
	private function exam() {
		return ExamState::active() ? ExamState::service() : null;
	}

	/**
	 * Item keys of the chapter's published content.
	 *
	 * @param array $chapter Chapter.
	 * @return string[]
	 */
	private function keys( $chapter ) {
		$version = $this->content->published_for( $chapter );
		return $version ? WorkService::item_keys( $version['content'] ) : array();
	}

	/**
	 * Display name (never the e-mail address or username).
	 *
	 * @param int $user_id User.
	 * @return string
	 */
	public function name( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! isset( $this->names[ $user_id ] ) ) {
			$user                    = $user_id > 0 ? get_userdata( $user_id ) : false;
			$this->names[ $user_id ] = $user ? (string) $user->display_name : '';
		}
		return $this->names[ $user_id ];
	}
}
