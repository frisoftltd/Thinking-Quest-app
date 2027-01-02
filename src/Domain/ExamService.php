<?php
/**
 * 0.13.0: the chapter examination ("Level-Up Challenge").
 *
 * Where the questions come from: the newest STORED private version of the chapter. No stored
 * version, or an unpublished chapter: the examination is "Coming soon" everywhere and progress
 * stays at 16 items. An attempt pins the version it started on (private_version_id).
 *
 * Who may do what:
 * - begin, answer, submit, read own attempts: the enrolled learner, own attempts only; begin only
 *   when the 9 activity steps and the 7 project stages are verified;
 * - list, marking screen, draft marks, release: those who may review the learner (the step review
 *   rule). The marking screen is the only caller of ExamContent::teacher_view().
 * Every learner payload goes through ExamContent::learner_view(): never the correct option, its
 * explanation, the criteria or the model answer. Before release a learner sees their own answers
 * only (no score); after release: Correct / Not correct per choice question, the teacher's marks
 * and comments on written ones, the totals.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ExamRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamService {

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ItemRepository */
	private $items;

	/** @var ReviewRepository */
	private $reviews;

	/** @var ExamRepository */
	private $exams;

	/** @var PrivateContentRepository */
	private $private;

	/** @var NotificationService */
	private $notes;

	/** @var AccessService */
	private $access;

	/** @var array<int, array|null> Stored version id => slots. */
	private $slots = array();

	/** @var array<string, array> */
	private $cache = array();

	/** @var array<int, string> */
	private $names = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ItemRepository $items, ReviewRepository $reviews, ExamRepository $exams, PrivateContentRepository $private, NotificationService $notes, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->items    = $items;
		$this->reviews  = $reviews;
		$this->exams    = $exams;
		$this->private  = $private;
		$this->notes    = $notes;
		$this->access   = $access;
	}

	/**
	 * The examination is on: the "New Home dashboard" setting and schema 18.
	 *
	 * @return bool
	 */
	public static function active() {
		return Settings::home_dashboard() && Migrator::exam_ready();
	}

	/**
	 * @param int $id Chapter.
	 * @return array|null
	 */
	public function chapter( $id ) {
		return (int) $id > 0 ? $this->chapters->find( (int) $id ) : null;
	}

	/**
	 * May the current user open the teacher screens of this chapter?
	 *
	 * @param array $chapter Chapter.
	 * @param bool  $log     Log an administrator's opening.
	 * @return bool
	 */
	public function can_teach( $chapter, $log = false ) {
		return $chapter && $this->access->can_review_chapter( $chapter, $log );
	}

	/**
	 * Is the current user an enrolled learner of this chapter's course?
	 *
	 * @param array $chapter Chapter.
	 * @return bool
	 */
	public function is_learner( $chapter ) {
		if ( ! $chapter || ! $this->access->open( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) ) {
			return false;
		}
		$subject = $this->access->subject_for_course( (int) $chapter['tutor_course_id'] );
		return $subject->tutor_available && $subject->is_enrolled;
	}

	/**
	 * Id of the stored version the chapter's examination comes from (0 = "Coming soon").
	 *
	 * @param array $chapter Chapter.
	 * @return int
	 */
	public function version_id( $chapter ) {
		if ( ! $chapter || ! ChapterRepository::is_published( $chapter ) ) {
			return 0;
		}
		$id = $this->private->newest_stored_id( (int) $chapter['id'] );
		return ( $id > 0 && null !== $this->slots_of( $id ) ) ? $id : 0;
	}

	/**
	 * Does the chapter have an examination?
	 *
	 * @param array $chapter Chapter.
	 * @return bool
	 */
	public function exists( $chapter ) {
		return $this->version_id( $chapter ) > 0;
	}

	/**
	 * Slots of a stored version (server side only).
	 *
	 * @param int $id Stored version.
	 * @return array[]|null
	 */
	private function slots_of( $id ) {
		$id = (int) $id;
		if ( ! array_key_exists( $id, $this->slots ) ) {
			$row                = $id > 0 ? $this->private->stored_content( $id ) : null;
			$this->slots[ $id ] = $row ? ExamContent::slots( $row['content'] ) : null;
		}
		return $this->slots[ $id ];
	}

	/* ---------------- States ---------------- */

	/**
	 * Step states of one learner's items in the chapter.
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return array<string, array<string, string>>
	 */
	public function states( $chapter, $learner_id ) {
		$key = 's' . (int) $chapter['id'] . '_' . (int) $learner_id;
		if ( ! isset( $this->cache[ $key ] ) ) {
			$items = $this->items->for_learner( (int) $chapter['tutor_course_id'], (int) $learner_id, (int) $chapter['id'] );
			$ids   = array();
			foreach ( $items as $item ) {
				$ids[] = (int) $item['id'];
			}
			$this->cache[ $key ] = StepService::all_states( $items, StepService::load( $ids ) );
		}
		return $this->cache[ $key ];
	}

	/**
	 * A learner's attempts in the chapter (cached per request).
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return array[]
	 */
	public function attempts( $chapter, $learner_id ) {
		$key = 'a' . (int) $chapter['id'] . '_' . (int) $learner_id;
		if ( ! isset( $this->cache[ $key ] ) ) {
			$this->cache[ $key ] = $this->exams->for_learner( (int) $learner_id, (int) $chapter['id'] );
		}
		return $this->cache[ $key ];
	}

	/**
	 * 0.13.0 progress: null when the chapter has no examination (16 items), otherwise whether the
	 * learner has a released attempt (the two written items count as verified).
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return array|null
	 */
	public function progress_bits( $chapter, $learner_id ) {
		if ( ! self::active() || ! $this->exists( $chapter ) ) {
			return null;
		}
		return array( 'released' => (int) $learner_id > 0 && ExamRules::any_released( $this->attempts( $chapter, (int) $learner_id ) ) );
	}

	/**
	 * 0.14.1: eligible learners of the My learners roster (Class overview ring).
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return int
	 */
	public function eligible_count( $chapter ) {
		$learners = $this->learners( $chapter );
		return ProgressionRules::eligible_count( array_keys( $learners ), $this->chapter_states( $chapter, $learners ), $this->chapter_attempts( $chapter ) );
	}

	/**
	 * Eligible for the next chapter (9 steps + 7 stages + a passed released attempt).
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return bool
	 */
	public function eligible( $chapter, $learner_id ) {
		return ProgressionRules::eligible( $this->states( $chapter, $learner_id ), $this->attempts( $chapter, $learner_id ) );
	}

	/* ---------------- Learner ---------------- */

	/**
	 * The current learner's examination page.
	 *
	 * @param array $chapter Chapter (learner checked).
	 * @return array
	 */
	public function mine( $chapter ) {
		$uid      = (int) get_current_user_id();
		$out      = array(
			'chapter_id' => (int) $chapter['id'],
			'available'  => false,
		);
		$version  = $this->version_id( $chapter );
		if ( ! $version ) {
			return $out;
		}
		$states   = $this->states( $chapter, $uid );
		$attempts = $this->attempts( $chapter, $uid );
		$latest   = ExamRules::latest( $attempts );
		$left     = ProgressionRules::outstanding( $states );
		$slots    = $this->slots_of( $version );
		$max      = ExamContent::maxima( $slots );
		$out      = array(
			'chapter_id' => (int) $chapter['id'],
			'available'  => true,
			'unlocked'   => ProgressionRules::practical_done( $states ),
			'left'       => $left,
			'can_start'  => ExamRules::may_start( $attempts ),
			'eligible'   => ProgressionRules::eligible( $states, $attempts ),
			'max'        => array( 'auto' => $max['auto'], 'written' => $max['written'], 'total' => $max['auto'] + $max['written'] ),
			'threshold'  => ExamRules::THRESHOLD,
			'kinds'      => ExamContent::kinds( $slots ),
			'current'    => $latest ? $this->learner_dto( $latest ) : null,
			'earlier'    => array(),
		);
		foreach ( array_reverse( $attempts ) as $a ) {
			if ( $latest && (int) $a['id'] === (int) $latest['id'] ) {
				continue;
			}
			$out['earlier'][] = $this->learner_summary( $a );
		}
		return $out;
	}

	/**
	 * The Home "Examination" card and hero for a learner (no questions, no marks).
	 *
	 * @param array  $chapter    Chapter.
	 * @param int    $learner_id Learner (0 = staff preview / demo).
	 * @param string $lesson     Lesson address ('' = none).
	 * @return array|null Null = examination off (the card stays as in 0.12.0).
	 */
	public function home_state( $chapter, $learner_id, $lesson ) {
		if ( ! self::active() ) {
			return null;
		}
		$url = '' !== (string) $lesson ? $lesson . '#tq-exam' : '';
		if ( ! $this->exists( $chapter ) ) {
			return array( 'state' => 'soon', 'url' => '' );
		}
		if ( (int) $learner_id <= 0 ) {
			return array( 'state' => 'preview', 'url' => $url );
		}
		$states   = $this->states( $chapter, (int) $learner_id );
		$attempts = $this->attempts( $chapter, (int) $learner_id );
		$latest   = ExamRules::latest( $attempts );
		$out      = array(
			'url'      => $url,
			'left'     => ProgressionRules::outstanding( $states ),
			'eligible' => ProgressionRules::eligible( $states, $attempts ),
		);
		if ( ! $latest ) {
			$out['state'] = ProgressionRules::practical_done( $states ) ? 'ready' : 'locked';
		} elseif ( ExamRules::DRAFT === $latest['status'] ) {
			$out['state'] = 'draft';
		} elseif ( ExamRules::SUBMITTED === $latest['status'] ) {
			$out['state'] = 'waiting';
		} else {
			$out['state']  = 'released';
			$out['total']  = (int) $latest['total'];
			$out['passed'] = ExamRules::any_passed( $attempts );
			$out['best']   = (int) ExamRules::best_total( $attempts );
		}
		return $out;
	}

	/**
	 * One of the current learner's attempts (earlier attempts list), read-only.
	 *
	 * @param int $id Attempt.
	 * @return array{status: int, attempt?: array}
	 */
	public function mine_attempt( $id ) {
		$a = $this->exams->find( (int) $id );
		if ( ! $a || (int) $a['learner_id'] !== (int) get_current_user_id() ) {
			return array( 'status' => 404 );
		}
		$chapter = $this->chapter( (int) $a['chapter_id'] );
		if ( ! $chapter || ! $this->is_learner( $chapter ) ) {
			return array( 'status' => 404 );
		}
		return array( 'status' => 200, 'attempt' => $this->learner_dto( $a ) );
	}

	/**
	 * An attempt without questions (lists).
	 *
	 * @param array $a Attempt.
	 * @return array
	 */
	private function learner_summary( $a ) {
		$released = ExamRules::RELEASED === $a['status'];
		return array(
			'id'           => (int) $a['id'],
			'number'       => (int) $a['number'],
			'status'       => (string) $a['status'],
			'started_at'   => self::iso( (string) $a['started_at'] ),
			'submitted_at' => self::iso( (string) $a['submitted_at'] ),
			'released_at'  => $released ? self::iso( (string) $a['released_at'] ) : '',
			'total'        => $released ? (int) $a['total'] : null,
			'passed'       => $released ? (bool) $a['passed'] : null,
		);
	}

	/**
	 * An attempt as its learner sees it. Questions through learner_view() only; before release
	 * no score and no marks; after release Correct / Not correct, marks, comments and totals.
	 *
	 * @param array $a Attempt.
	 * @return array
	 */
	public function learner_dto( $a ) {
		$out   = $this->learner_summary( $a );
		$slots = $this->slots_of( (int) $a['private_version_id'] );
		if ( null === $slots ) {
			$out['questions'] = array();
			$out['answers']   = (object) array();
			return $out;
		}
		$answers          = $this->exams->answers( (int) $a['id'] );
		$out['questions'] = ExamContent::learner_view( $slots, (string) $a['variants'] );
		$mine             = array();
		foreach ( $answers as $slot => $row ) {
			$mine[ (string) $slot ] = (string) $row['answer'];
		}
		$out['answers'] = (object) $mine;
		if ( ExamRules::RELEASED === $a['status'] ) {
			$max    = ExamContent::maxima( $slots );
			$review = array();
			foreach ( $out['questions'] as $q ) {
				$slot = (int) $q['slot'];
				$row  = isset( $answers[ $slot ] ) ? $answers[ $slot ] : null;
				if ( ExamRules::is_choice( $q['kind'] ) ) {
					$review[ (string) $slot ] = array( 'correct' => $row && (int) $row['auto_points'] > 0 );
				} else {
					$review[ (string) $slot ] = array(
						'marks'   => $row ? ExamRules::parse_marks( $row['marks'] ) : null,
						'points'  => $row ? ExamRules::written_points( $row['marks'] ) : 0,
						'comment' => $row && null !== $row['comment'] ? (string) $row['comment'] : '',
					);
				}
			}
			$out['result'] = array(
				'auto'        => (int) $a['auto_score'],
				'auto_max'    => $max['auto'],
				'written'     => (int) $a['written_score'],
				'written_max' => $max['written'],
				'total'       => (int) $a['total'],
				'passed'      => (bool) $a['passed'],
				'review'      => (object) $review,
			);
		}
		return $out;
	}

	/**
	 * Begins an attempt (or returns the open one).
	 *
	 * @param array  $chapter    Chapter.
	 * @param string $request_id Request id (idempotency comes from "one open attempt").
	 * @return array{status: int, attempt?: array, created?: bool}
	 */
	public function begin( $chapter, $request_id ) {
		if ( ! $chapter || ! $this->is_learner( $chapter ) ) {
			return array( 'status' => 403 );
		}
		if ( ! is_string( $request_id ) || 1 !== preg_match( '/^[A-Za-z0-9_-]{8,40}$/', $request_id ) ) {
			return array( 'status' => 422 );
		}
		$version = $this->version_id( $chapter );
		if ( ! $version ) {
			return array( 'status' => 404 );
		}
		$uid = (int) get_current_user_id();
		if ( ! ProgressionRules::practical_done( $this->states( $chapter, $uid ) ) ) {
			return array( 'status' => 403 );
		}
		$result = $this->exams->begin(
			array(
				'learner_id'         => $uid,
				'course_id'          => (int) $chapter['tutor_course_id'],
				'chapter_id'         => (int) $chapter['id'],
				'private_version_id' => $version,
			),
			array( ExamRules::class, 'may_start' ),
			array( ExamRules::class, 'variants' )
		);
		unset( $this->cache[ 'a' . (int) $chapter['id'] . '_' . $uid ] );
		if ( $result['refused'] ) {
			return array( 'status' => 409 );
		}
		if ( ! $result['attempt'] ) {
			return array( 'status' => 500 );
		}
		return array(
			'status'  => $result['created'] ? 201 : 200,
			'attempt' => $this->learner_dto( $result['attempt'] ),
			'created' => $result['created'],
		);
	}

	/**
	 * The current learner's own draft attempt and its questions.
	 *
	 * @param int $id Attempt.
	 * @return array{status: int, attempt?: array, slots?: array[]}
	 */
	private function own( $id ) {
		$a = $this->exams->find( (int) $id );
		if ( ! $a || (int) $a['learner_id'] !== (int) get_current_user_id() ) {
			return array( 'status' => 404 );
		}
		$chapter = $this->chapter( (int) $a['chapter_id'] );
		if ( ! $chapter || ! $this->is_learner( $chapter ) ) {
			return array( 'status' => 404 );
		}
		$slots = $this->slots_of( (int) $a['private_version_id'] );
		if ( null === $slots ) {
			return array( 'status' => 404 );
		}
		return array( 'status' => 200, 'attempt' => $a, 'slots' => $slots, 'chapter' => $chapter );
	}

	/**
	 * Saves answers of a draft (autosave, Save draft).
	 *
	 * @param int   $id      Attempt.
	 * @param mixed $answers slot => raw answer.
	 * @return array{status: int, fields?: int[], saved?: int}
	 */
	public function save( $id, $answers ) {
		$own = $this->own( $id );
		if ( 200 !== $own['status'] ) {
			return $own;
		}
		$a = $own['attempt'];
		if ( ExamRules::DRAFT !== $a['status'] ) {
			return array( 'status' => 409 );
		}
		if ( ! is_array( $answers ) || ! $answers || count( $answers ) > ExamRules::SLOTS ) {
			return array( 'status' => 422, 'fields' => array() );
		}
		$clean = array();
		$bad   = array();
		foreach ( $answers as $slot => $raw ) {
			$slot = is_int( $slot ) || ( is_string( $slot ) && ctype_digit( $slot ) ) ? (int) $slot : 0;
			if ( ! ExamRules::slot_ok( $slot ) ) {
				$bad[] = $slot;
				continue;
			}
			$q     = ExamContent::question( $own['slots'], (string) $a['variants'], $slot );
			$value = ExamRules::clean_answer( $q, $raw );
			if ( null === $value ) {
				$bad[] = $slot;
				continue;
			}
			$clean[ $slot ] = array(
				'variant' => ExamRules::variant_of( (string) $a['variants'], $slot ),
				'answer'  => $value,
			);
		}
		if ( $bad ) {
			return array( 'status' => 422, 'fields' => $bad );
		}
		$status = $this->exams->save_answers( (int) $a['id'], $clean );
		return array( 'status' => $status, 'saved' => count( $clean ) );
	}

	/**
	 * Submits a draft: every slot answered, choice questions marked automatically, reviewers told.
	 *
	 * @param int $id Attempt.
	 * @return array{status: int, attempt?: array, unanswered?: int[]}
	 */
	public function submit( $id ) {
		$own = $this->own( $id );
		if ( 200 !== $own['status'] ) {
			return $own;
		}
		$a = $own['attempt'];
		if ( ExamRules::DRAFT !== $a['status'] ) {
			return array( 'status' => 409 );
		}
		$slots    = $own['slots'];
		$variants = (string) $a['variants'];
		$result   = $this->exams->submit(
			(int) $a['id'],
			static function ( $answers ) use ( $slots, $variants ) {
				$given = array();
				foreach ( $answers as $slot => $row ) {
					$given[ (int) $slot ] = (string) $row['answer'];
				}
				$missing = ExamRules::unanswered( $given );
				if ( $missing ) {
					return array( 'unanswered' => $missing );
				}
				$points = array();
				$auto   = 0;
				for ( $slot = 1; $slot <= ExamRules::SLOTS; $slot++ ) {
					$q = ExamContent::question( $slots, $variants, $slot );
					if ( ExamRules::is_choice( isset( $q['kind'] ) ? $q['kind'] : '' ) ) {
						$points[ $slot ] = ExamRules::auto_points( $q, $given[ $slot ] );
						$auto           += $points[ $slot ];
					}
				}
				return array( 'points' => $points, 'auto' => $auto );
			}
		);
		if ( 200 !== $result['status'] ) {
			return $result;
		}
		$fresh = $this->exams->find( (int) $a['id'] );
		$this->notify_submitted( $fresh, $own['chapter'] );
		return array( 'status' => 200, 'attempt' => $this->learner_dto( $fresh ) );
	}

	/**
	 * 'exam_submitted' to the course's reviewers (instructors), once per attempt.
	 *
	 * @param array $a       Attempt.
	 * @param array $chapter Chapter.
	 */
	private function notify_submitted( $a, $chapter ) {
		$uid = (int) $a['learner_id'];
		$to  = array_values(
			array_filter(
				array_map( 'intval', $this->access->teachers_of( (int) $chapter['tutor_course_id'], $uid ) ), // 0.17.0: the classroom's teacher.
				static function ( $id ) use ( $uid ) {
					return $id > 0 && $id !== $uid;
				}
			)
		);
		if ( ! $to ) {
			return;
		}
		$url = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
		$this->notes->notify(
			$to,
			NotificationRules::EXAM_SUBMITTED,
			/* translators: %s: learner's name. */
			sprintf( __( '%s finished the challenge: written answers are waiting for marks', 'tangnest-thinking-quest' ), $this->name( $uid ) ),
			(string) $chapter['title'],
			'' !== $url ? $url . '#tq-t-exam-' . (int) $a['id'] : '',
			NotificationRules::REF_EXAM,
			(int) $a['id']
		);
	}

	/* ---------------- Teacher ---------------- */

	/**
	 * Examinations list: one row per enrolled learner of the chapter's course.
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return array
	 */
	public function teacher_list( $chapter ) {
		$learners = $this->learners( $chapter );
		$version  = $this->version_id( $chapter );
		$out      = array(
			'chapter_id' => (int) $chapter['id'],
			'available'  => $version > 0,
			'learners'   => array(),
		);
		if ( ! $version ) {
			return $out;
		}
		$states = $this->chapter_states( $chapter, $learners );
		$by     = array();
		foreach ( $this->exams->for_chapter( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) as $a ) {
			$by[ (int) $a['learner_id'] ][] = $a;
		}
		$rows = array();
		foreach ( $learners as $id => $name ) {
			$attempts = isset( $by[ $id ] ) ? $by[ $id ] : array();
			$latest   = ExamRules::latest( $attempts );
			$unlocked = ProgressionRules::practical_done( isset( $states[ $id ] ) ? $states[ $id ] : array() );
			$status   = ExamRules::list_status( $unlocked, $latest );
			$rows[]   = array(
				'user_id'  => (int) $id,
				'name'     => (string) $name,
				'status'   => $status,
				'since'    => $latest && ExamRules::SUBMITTED === $latest['status'] ? self::iso( (string) $latest['submitted_at'] ) : '',
				'attempt'  => $latest ? (int) $latest['id'] : 0,
				'attempts' => count( $attempts ),
				'total'    => $latest && ExamRules::RELEASED === $latest['status'] ? (int) $latest['total'] : null,
				'passed'   => $latest && ExamRules::RELEASED === $latest['status'] ? (bool) $latest['passed'] : null,
				'draft'    => $latest && ExamRules::SUBMITTED === $latest['status'] && null !== $latest['teacher_draft_at'],
				'eligible' => ProgressionRules::eligible( isset( $states[ $id ] ) ? $states[ $id ] : array(), $attempts ),
			);
		}
		$out['learners'] = ExamRules::sort_list( $rows );
		return $out;
	}

	/**
	 * Counts for the Class overview, Needs my attention and Chapter progress.
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return array{available: bool, waiting: int, released: int, learners: int}
	 */
	public function summary( $chapter ) {
		$learners = $this->learners( $chapter );
		$out      = array(
			'available' => $this->exists( $chapter ),
			'waiting'   => 0,
			'released'  => 0,
			'learners'  => count( $learners ),
		);
		if ( ! $out['available'] ) {
			return $out;
		}
		$released = array();
		foreach ( $this->exams->for_chapter( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) as $a ) {
			if ( ! isset( $learners[ (int) $a['learner_id'] ] ) ) {
				continue;
			}
			if ( ExamRules::SUBMITTED === $a['status'] ) {
				++$out['waiting'];
			} elseif ( ExamRules::RELEASED === $a['status'] ) {
				$released[ (int) $a['learner_id'] ] = true;
			}
		}
		$out['released'] = count( $released );
		return $out;
	}

	/**
	 * A learner's attempts for the learner-across-their-work view (teacher).
	 *
	 * @param array $chapter    Chapter.
	 * @param int   $learner_id Learner.
	 * @return array{status: int, attempts?: array[], available?: bool}
	 */
	public function learner_attempts( $chapter, $learner_id ) {
		if ( ! $chapter || ! $this->access->can_review_learner( $chapter, (int) $learner_id ) ) {
			return array( 'status' => $this->refused( $chapter ) );
		}
		$list = array();
		foreach ( array_reverse( $this->attempts( $chapter, (int) $learner_id ) ) as $a ) {
			$list[] = $this->learner_summary( $a );
		}
		return array(
			'status'    => 200,
			'available' => $this->exists( $chapter ),
			'attempts'  => $list,
			'eligible'  => $this->eligible( $chapter, (int) $learner_id ),
		);
	}

	/**
	 * The marking screen of an attempt: the only caller of ExamContent::teacher_view().
	 *
	 * @param int $id Attempt.
	 * @return array{status: int, attempt?: array}
	 */
	public function marking( $id ) {
		$a = $this->exams->find( (int) $id );
		if ( ! $a ) {
			return array( 'status' => 404 );
		}
		$chapter = $this->chapter( (int) $a['chapter_id'] );
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) || (int) $chapter['tutor_course_id'] !== (int) $a['course_id'] || ! $this->access->can_review_learner( $chapter, (int) $a['learner_id'] ) || (int) $a['learner_id'] === (int) get_current_user_id() ) {
			return array( 'status' => $this->refused( $chapter ) );
		}
		$slots = $this->slots_of( (int) $a['private_version_id'] );
		if ( null === $slots ) {
			return array( 'status' => 404 );
		}
		$answers   = $this->exams->answers( (int) $a['id'] );
		$questions = ExamContent::teacher_view( $slots, (string) $a['variants'] );
		$max       = ExamContent::maxima( $slots );
		$rows      = array();
		foreach ( $questions as $q ) {
			$slot = (int) $q['slot'];
			$row  = isset( $answers[ $slot ] ) ? $answers[ $slot ] : null;
			$rows[] = array(
				'question' => $q,
				'answer'   => $row ? (string) $row['answer'] : '',
				'points'   => $row && null !== $row['auto_points'] ? (int) $row['auto_points'] : null,
				'marks'    => $row ? ExamRules::parse_marks( $row['marks'] ) : null,
				'comment'  => $row && null !== $row['comment'] ? (string) $row['comment'] : '',
			);
		}
		return array(
			'status'  => 200,
			'attempt' => array(
				'id'               => (int) $a['id'],
				'chapter_id'       => (int) $a['chapter_id'],
				'learner_id'       => (int) $a['learner_id'],
				'name'             => $this->name( (int) $a['learner_id'] ),
				'number'           => (int) $a['number'],
				'status'           => (string) $a['status'],
				'started_at'       => self::iso( (string) $a['started_at'] ),
				'submitted_at'     => self::iso( (string) $a['submitted_at'] ),
				'released_at'      => self::iso( (string) $a['released_at'] ),
				'released_by'      => null !== $a['released_by'] ? $this->name( (int) $a['released_by'] ) : '',
				'teacher_draft_at' => self::iso( (string) $a['teacher_draft_at'] ),
				'auto'             => null !== $a['auto_score'] ? (int) $a['auto_score'] : null,
				'written'          => null !== $a['written_score'] ? (int) $a['written_score'] : null,
				'total'            => null !== $a['total'] ? (int) $a['total'] : null,
				'passed'           => null !== $a['passed'] ? (bool) $a['passed'] : null,
				'max'              => array( 'auto' => $max['auto'], 'written' => $max['written'] ),
				'threshold'        => ExamRules::THRESHOLD,
				'rows'             => $rows,
			),
		);
	}

	/**
	 * Saves the teacher's marks and comments (draft) or releases the result.
	 *
	 * @param int   $id      Attempt.
	 * @param mixed $in      slot => array( 'marks' => int[3], 'comment' => string ).
	 * @param bool  $release Release.
	 * @return array{status: int, fields?: int[], attempt?: array, released?: bool}
	 */
	public function mark( $id, $in, $release ) {
		$a = $this->exams->find( (int) $id );
		if ( ! $a ) {
			return array( 'status' => 404 );
		}
		$chapter = $this->chapter( (int) $a['chapter_id'] );
		$uid     = (int) get_current_user_id();
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) || (int) $chapter['tutor_course_id'] !== (int) $a['course_id'] || ! $this->access->can_review_learner( $chapter, (int) $a['learner_id'] ) || (int) $a['learner_id'] === $uid ) {
			return array( 'status' => $this->refused( $chapter ) );
		}
		if ( ExamRules::RELEASED === $a['status'] ) {
			// Release twice: the same result (idempotent). A released result is never edited.
			return $release ? array( 'status' => 200, 'released' => false, 'attempt' => $this->marking( (int) $a['id'] )['attempt'] ) : array( 'status' => 409 );
		}
		if ( ExamRules::SUBMITTED !== $a['status'] ) {
			return array( 'status' => 409 );
		}
		$slots = $this->slots_of( (int) $a['private_version_id'] );
		if ( null === $slots ) {
			return array( 'status' => 404 );
		}
		$max     = ExamContent::maxima( $slots );
		$answers = $this->exams->answers( (int) $a['id'] );
		$in      = is_array( $in ) ? $in : array();
		$written = array();
		$bad     = array();
		foreach ( $max['written_slots'] as $slot ) {
			$given = isset( $in[ $slot ] ) ? $in[ $slot ] : ( isset( $in[ (string) $slot ] ) ? $in[ (string) $slot ] : null );
			$prev  = isset( $answers[ $slot ] ) ? $answers[ $slot ] : array( 'marks' => null, 'comment' => null );
			$marks = is_array( $given ) && array_key_exists( 'marks', $given ) ? ExamRules::clean_marks( $given['marks'] ) : (string) $prev['marks'];
			$text  = is_array( $given ) && array_key_exists( 'comment', $given ) ? ExamRules::clean_comment( $given['comment'] ) : (string) $prev['comment'];
			if ( null === $marks || null === $text ) {
				$bad[] = $slot;
				continue;
			}
			$written[ $slot ] = array(
				'marks'   => $marks,
				'comment' => $text,
			);
		}
		if ( ! $bad && $release ) {
			$bad = ExamRules::release_missing( $written );
		}
		if ( $bad ) {
			return array( 'status' => 422, 'fields' => $bad );
		}
		$store = array();
		foreach ( $written as $slot => $w ) {
			$store[ $slot ] = array(
				'marks'   => '' === $w['marks'] ? null : $w['marks'],
				'comment' => $w['comment'],
			);
		}
		$totals = null;
		if ( $release ) {
			$w = 0;
			foreach ( $written as $row ) {
				$w += ExamRules::written_points( $row['marks'] );
			}
			$total  = (int) $a['auto_score'] + $w;
			$totals = array(
				'written' => $w,
				'total'   => $total,
				'passed'  => ExamRules::passed( $total ),
			);
		}
		$status = $this->exams->mark( (int) $a['id'], $store, $uid, $totals );
		if ( 409 === $status && $release ) {
			$again = $this->exams->find( (int) $a['id'] );
			if ( $again && ExamRules::RELEASED === $again['status'] ) {
				return array( 'status' => 200, 'released' => false, 'attempt' => $this->marking( (int) $a['id'] )['attempt'] );
			}
		}
		if ( 200 !== $status ) {
			return array( 'status' => $status );
		}
		if ( $release ) {
			$this->notify_released( $this->exams->find( (int) $a['id'] ), $chapter );
		}
		return array( 'status' => 200, 'released' => (bool) $release, 'attempt' => $this->marking( (int) $a['id'] )['attempt'] );
	}

	/**
	 * 'exam_released' to the learner, once per attempt.
	 *
	 * @param array $a       Attempt.
	 * @param array $chapter Chapter.
	 */
	private function notify_released( $a, $chapter ) {
		$url = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
		$this->notes->notify(
			array( (int) $a['learner_id'] ),
			NotificationRules::EXAM_RELEASED,
			__( 'Your challenge result is ready', 'tangnest-thinking-quest' ),
			(string) $chapter['title'],
			'' !== $url ? $url . '#tq-exam' : '',
			NotificationRules::REF_EXAM,
			(int) $a['id']
		);
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * Step states of every listed learner: learner id => item key => step => state.
	 *
	 * @param array              $chapter  Chapter.
	 * @param array<int, string> $learners Learners.
	 * @return array<int, array>
	 */
	public function chapter_states( $chapter, $learners ) {
		$rows = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'] );
		$ids  = array();
		foreach ( $rows as $by_user ) {
			foreach ( $by_user as $uid => $row ) {
				if ( isset( $learners[ (int) $uid ] ) ) {
					$ids[] = (int) $row['id'];
				}
			}
		}
		$data = StepService::load( $ids );
		$out  = array();
		foreach ( TeacherQueue::items( $learners, $rows, $data['reviews'], $data['replies'] ) as $entry ) {
			$out[ (int) $entry['user_id'] ][ (string) $entry['key'] ] = $entry['states'];
		}
		return $out;
	}

	/**
	 * Attempts of every learner of the chapter: learner id => attempts.
	 *
	 * @param array $chapter Chapter.
	 * @return array<int, array[]>
	 */
	public function chapter_attempts( $chapter ) {
		$by = array();
		foreach ( $this->exams->for_chapter( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) as $a ) {
			$by[ (int) $a['learner_id'] ][] = $a;
		}
		return $by;
	}

	/**
	 * Enrolled learners of the chapter's course without the current user, its instructors and
	 * administrators: id => name (the BadgeService rule).
	 *
	 * @param array $chapter Chapter.
	 * @return array<int, string>
	 */
	public function learners( $chapter, $view = true ) {
		// 0.17.0: only the teacher's classrooms (lists also follow the "My classrooms" choice).
		$all    = $this->all_learners( $chapter );
		$course = (int) $chapter['tutor_course_id'];
		$keep   = $view ? $this->access->view_ids( $course, array_keys( $all ) ) : $this->access->scope_ids( $course, array_keys( $all ) );
		return array_intersect_key( $all, array_flip( $keep ) );
	}

	/**
	 * Every learner of the course (no classroom limit), cached per user and chapter.
	 *
	 * @param array $chapter Chapter.
	 * @return array<int, string>
	 */
	private function all_learners( $chapter ) {
		$key = 'l' . (int) $chapter['id'] . '_' . (int) get_current_user_id();
		if ( isset( $this->cache[ $key ] ) ) {
			return $this->cache[ $key ];
		}
		$me  = (int) get_current_user_id();
		$ids = array();
		foreach ( (array) $this->adapter->enrolled_user_ids( (int) $chapter['tutor_course_id'] ) as $id ) {
			if ( (int) $id <= 0 || (int) $id === $me ) {
				continue;
			}
			if ( Capabilities::can_manage( (int) $id ) || $this->adapter->is_course_instructor( (int) $id, (int) $chapter['tutor_course_id'] ) ) {
				continue;
			}
			$ids[] = (int) $id;
		}
		$ids = array_values( array_unique( $ids ) );
		$out = array();
		if ( $ids ) {
			$users = get_users(
				array(
					'include' => $ids,
					'fields'  => array( 'ID', 'display_name' ),
					'orderby' => 'ID',
					'number'  => count( $ids ),
				)
			);
			foreach ( (array) $users as $user ) {
				$out[ (int) $user->ID ] = (string) $user->display_name;
			}
			ksort( $out );
		}
		$this->cache[ $key ] = $out;
		return $out;
	}

	/**
	 * 0.17.0: a refused attempt or learner answers like a missing one while the course's switch is
	 * on (403 as in 0.15.0 while it is off).
	 *
	 * @param array|null $chapter Chapter.
	 * @return int
	 */
	private function refused( $chapter ) {
		$cs = $this->access->class_scope();
		return $chapter && ChapterRepository::is_mapped( $chapter ) && $cs && $cs->is_on( (int) $chapter['tutor_course_id'] ) ? 404 : 403;
	}

	/**
	 * @param int $user_id User.
	 * @return string
	 */
	private function name( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! isset( $this->names[ $user_id ] ) ) {
			$user                    = $user_id > 0 ? get_userdata( $user_id ) : false;
			$this->names[ $user_id ] = $user ? (string) $user->display_name : '';
		}
		return $this->names[ $user_id ];
	}

	/**
	 * @param string $utc UTC MySQL time.
	 * @return string
	 */
	public static function iso( $utc ) {
		return '' === (string) $utc ? '' : str_replace( ' ', 'T', (string) $utc ) . 'Z';
	}
}
