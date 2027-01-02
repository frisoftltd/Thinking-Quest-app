<?php
/**
 * 0.12.0: thinking badges (awarded by teachers) and the My learners roster.
 *
 * Who may do what (the review rule, as for step reviews):
 * - grid and roster: those who may review the chapter (an instructor of the course, or an
 *   administrator with private access; the administrator's opening is logged);
 * - award: those who may review the learner (enrolled in the chapter's course);
 * - revoke: the teacher who awarded it, or an administrator with private access, and only while
 *   they may still review the learner;
 * - My badges and "seen": the learner, own awards only.
 * Badges never open or close a gate and never change progress, work or marks. Learner payloads
 * carry no criteria, evidence or teacher help texts.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\AwardRepository;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Data\ThreadRepository;
use Tangnest\ThinkingQuest\Frontend\BadgeStrings;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BadgeService {

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ContentRepository */
	private $content;

	/** @var ItemRepository */
	private $items;

	/** @var ReviewRepository */
	private $reviews;

	/** @var AwardRepository */
	private $awards;

	/** @var NotificationService */
	private $notes;

	/** @var AccessService */
	private $access;

	/** @var array<int, string> */
	private $names = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ContentRepository $content, ItemRepository $items, ReviewRepository $reviews, AwardRepository $awards, NotificationService $notes, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->content  = $content;
		$this->items    = $items;
		$this->reviews  = $reviews;
		$this->awards   = $awards;
		$this->notes    = $notes;
		$this->access   = $access;
	}

	/**
	 * Badges and the roster are on: the "New Home dashboard" setting and schema 17.
	 *
	 * @return bool
	 */
	public static function active() {
		return Settings::home_dashboard() && Migrator::badges_ready();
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
	 * May the current user use My badges in this chapter's course (enrolled learner)?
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

	/* ---------------- Teacher grid ---------------- */

	/**
	 * The grid of a chapter: learners x five badges, with each learner's verified evidence.
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return array
	 */
	public function grid( $chapter ) {
		$learners = $this->learners( $chapter );
		$keys     = $this->stage_keys( $chapter );
		$rows     = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'] );
		$by       = array();
		foreach ( $this->awards->for_chapter( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) as $a ) {
			$by[ (int) $a['learner_id'] ][] = $a;
		}
		$uid     = (int) get_current_user_id();
		$private = Capabilities::has_private_access( $uid );
		$out     = array();
		foreach ( $learners as $id => $name ) {
			$verified = array();
			foreach ( $keys as $key ) {
				$row = isset( $rows[ $key ][ $id ] ) ? $rows[ $key ][ $id ] : null;
				if ( $row && ItemRules::STATUS_VERIFIED === (string) $row['status'] ) {
					$verified[ $key ] = (int) $row['id'];
				}
			}
			$awards = array();
			foreach ( BadgeRules::active_by_badge( isset( $by[ $id ] ) ? $by[ $id ] : array() ) as $badge => $a ) {
				$awards[ $badge ] = $this->teacher_dto( $a, $uid, $private );
			}
			$out[] = array(
				'user_id'  => (int) $id,
				'name'     => (string) $name,
				'verified' => (object) $verified,
				'awards'   => (object) $awards,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				$c = strcasecmp( $a['name'], $b['name'] );
				return 0 !== $c ? $c : $a['user_id'] - $b['user_id'];
			}
		);
		return array(
			'chapter_id' => (int) $chapter['id'],
			'badges'     => BadgeRules::KEYS,
			'evidence'   => BadgeRules::EVIDENCE,
			'learners'   => $out,
			'limits'     => array(
				'min'    => BadgeRules::EXPLAIN_MIN,
				'max'    => BadgeRules::EXPLAIN_MAX,
				'reason' => BadgeRules::REASON_MAX,
			),
		);
	}

	/**
	 * An award as a teacher sees it.
	 *
	 * @param array $a       Award.
	 * @param int   $uid     Current user.
	 * @param bool  $private Current user has private access.
	 * @return array
	 */
	public function teacher_dto( $a, $uid, $private ) {
		return array(
			'id'            => (int) $a['id'],
			'badge'         => (string) $a['badge'],
			'learner_id'    => (int) $a['learner_id'],
			'chapter_id'    => (int) $a['chapter_id'],
			'independence'  => (string) $a['independence'],
			'evidence_type' => (string) $a['evidence_type'],
			'evidence_id'   => (int) $a['evidence_id'],
			'evidence_key'  => (string) $a['evidence_step'],
			'explanation'   => (string) $a['explanation'],
			'awarded_by'    => $this->name( (int) $a['awarded_by'] ),
			'awarded_at'    => self::iso( (string) $a['awarded_at'] ),
			'can_revoke'    => BadgeRules::may_revoke( $a, $uid, $private ),
		);
	}

	/* ---------------- Award and revoke ---------------- */

	/**
	 * Awards a badge. The same request id, or an active award of the same badge in the same
	 * chapter, returns the existing award (no second notification).
	 *
	 * @param int   $learner_id Learner.
	 * @param array $in         chapter_id, badge, independence, evidence_key, explanation (clean), request_id.
	 * @return array{status: int, award?: array, created?: bool, fields?: string[]}
	 */
	public function award( $learner_id, $in ) {
		$chapter = $this->chapter( isset( $in['chapter_id'] ) ? (int) $in['chapter_id'] : 0 );
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) ) {
			return array( 'status' => 404 );
		}
		$learner_id = (int) $learner_id;
		$uid        = (int) get_current_user_id();
		if ( $learner_id <= 0 || $learner_id === $uid || ! $this->access->can_review_learner( $chapter, $learner_id ) ) {
			return array( 'status' => 403 );
		}
		$same = isset( $in['request_id'] ) && is_string( $in['request_id'] ) ? $this->awards->by_request( $in['request_id'] ) : null;
		if ( $same ) {
			if ( (int) $same['learner_id'] !== $learner_id || (int) $same['chapter_id'] !== (int) $chapter['id'] || (int) $same['awarded_by'] !== $uid ) {
				return array( 'status' => 400, 'fields' => array( 'request_id' ) );
			}
			return array( 'status' => 200, 'award' => $this->teacher_dto( $same, $uid, Capabilities::has_private_access( $uid ) ), 'created' => false );
		}
		$fields = BadgeRules::award_errors( $in );
		if ( $fields ) {
			return array( 'status' => 422, 'fields' => $fields );
		}
		// The evidence: the learner's verified project stage of this chapter, in the badge's list.
		$evidence = null;
		foreach ( $this->items->for_learner( (int) $chapter['tutor_course_id'], $learner_id, (int) $chapter['id'] ) as $item ) {
			if ( (string) $item['item_key'] === (string) $in['evidence_key'] ) {
				$evidence = $item;
				break;
			}
		}
		if ( ! $evidence || ItemRules::STATUS_VERIFIED !== (string) $evidence['status'] || ! in_array( (string) $in['evidence_key'], $this->stage_keys( $chapter ), true ) ) {
			return array( 'status' => 422, 'fields' => array( 'evidence' ) );
		}
		$result = $this->awards->award(
			array(
				'learner_id'    => $learner_id,
				'course_id'     => (int) $chapter['tutor_course_id'],
				'chapter_id'    => (int) $chapter['id'],
				'badge'         => (string) $in['badge'],
				'independence'  => (string) $in['independence'],
				'evidence_type' => BadgeRules::EVIDENCE_STAGE,
				'evidence_id'   => (int) $evidence['id'],
				'evidence_step' => (string) $evidence['item_key'],
				'explanation'   => (string) $in['explanation'],
				'awarded_by'    => $uid,
				'request_id'    => (string) $in['request_id'],
			)
		);
		if ( ! $result['award'] ) {
			return array( 'status' => 500 );
		}
		if ( $result['created'] ) {
			$this->notify( $result['award'], $chapter );
		}
		return array(
			'status'  => $result['created'] ? 201 : 200,
			'award'   => $this->teacher_dto( $result['award'], $uid, Capabilities::has_private_access( $uid ) ),
			'created' => $result['created'],
		);
	}

	/**
	 * Revokes an award (nothing is sent to the learner; the slot simply empties).
	 *
	 * @param int    $id     Award.
	 * @param string $reason Clean reason.
	 * @return array{status: int, award?: array, fields?: string[]}
	 */
	public function revoke( $id, $reason ) {
		$award = $this->awards->find( (int) $id );
		if ( ! $award ) {
			return array( 'status' => 404 );
		}
		$chapter = $this->chapter( (int) $award['chapter_id'] );
		$uid     = (int) get_current_user_id();
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) || ! $this->access->can_review_learner( $chapter, (int) $award['learner_id'] ) ) {
			return array( 'status' => 404 );
		}
		if ( ! BadgeRules::may_revoke( $award, $uid, Capabilities::has_private_access( $uid ) ) ) {
			return array( 'status' => 403 );
		}
		if ( ! empty( $award['revoked_at'] ) ) {
			return array( 'status' => 409 );
		}
		if ( ! BadgeRules::reason_ok( $reason ) ) {
			return array( 'status' => 422, 'fields' => array( 'reason' ) );
		}
		if ( ! $this->awards->revoke( (int) $award['id'], $uid, $reason ) ) {
			return array( 'status' => 409 );
		}
		return array( 'status' => 200, 'award' => $award );
	}

	/**
	 * 'badge_awarded' to the learner, once per award.
	 *
	 * @param array $award   Award.
	 * @param array $chapter Chapter.
	 */
	private function notify( $award, $chapter ) {
		$names = BadgeStrings::names();
		$name  = isset( $names[ $award['badge'] ] ) ? $names[ $award['badge'] ] : '';
		$url   = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
		$this->notes->notify(
			array( (int) $award['learner_id'] ),
			NotificationRules::BADGE,
			/* translators: %s: badge name. */
			sprintf( __( 'You earned the %s badge!', 'tangnest-thinking-quest' ), $name ),
			(string) $chapter['title'],
			'' !== $url ? $url . '#tq-badges' : '',
			NotificationRules::REF_AWARD,
			(int) $award['id']
		);
	}

	/* ---------------- Learner ---------------- */

	/**
	 * The current learner's badges: one section per chapter of the programme (by position),
	 * earned badges with date and the teacher's explanation. No criteria, no evidence.
	 *
	 * @param array|null $chapter The page's chapter (its programme), or null.
	 * @return array
	 */
	public function mine( $chapter ) {
		$uid       = (int) get_current_user_id();
		$all       = $this->chapters->all();
		$programme = $chapter ? (int) $chapter['programme_id'] : 0;
		$positions = array();
		$titles    = array();
		foreach ( $all as $c ) {
			if ( 0 === $programme || (int) $c['programme_id'] === $programme ) {
				$positions[ (int) $c['id'] ] = (int) $c['position'];
				$titles[ (int) $c['id'] ]    = (string) $c['title'];
			}
		}
		$by = array();
		foreach ( $this->awards->for_learner( $uid ) as $a ) {
			$by[ (int) $a['chapter_id'] ][] = $a;
		}
		$earned  = array();
		$list    = array();
		$unseen  = array();
		foreach ( $by as $chapter_id => $rows ) {
			if ( ! isset( $positions[ $chapter_id ] ) ) {
				continue;
			}
			foreach ( BadgeRules::active_by_badge( $rows ) as $badge => $a ) {
				$dto    = array(
					'id'         => (int) $a['id'],
					'badge'      => (string) $badge,
					'chapter_id' => (int) $chapter_id,
					'position'   => $positions[ $chapter_id ],
					'awarded_at' => self::iso( (string) $a['awarded_at'] ),
					'explanation' => (string) $a['explanation'],
					'seen'       => ! empty( $a['seen_at'] ),
				);
				$list[] = $dto;
				$earned[ $positions[ $chapter_id ] ] = ( isset( $earned[ $positions[ $chapter_id ] ] ) ? $earned[ $positions[ $chapter_id ] ] : 0 ) + 1;
				if ( ! $dto['seen'] ) {
					$unseen[] = $dto['id'];
				}
			}
		}
		$started = array();
		foreach ( $this->awards->started_chapters( $uid ) as $chapter_id ) {
			if ( isset( $positions[ (int) $chapter_id ] ) ) {
				$started[] = $positions[ (int) $chapter_id ];
			}
		}
		$current = $chapter ? (int) $chapter['id'] : 0;
		return array(
			'chapter_id' => $current,
			'position'   => isset( $positions[ $current ] ) ? $positions[ $current ] : 1,
			'title'      => isset( $titles[ $current ] ) ? $titles[ $current ] : '',
			'badges'     => BadgeRules::KEYS,
			'awards'     => $list,
			'history'    => BadgeRules::history( $earned, $started ),
			'unseen'     => $unseen,
		);
	}

	/**
	 * Earned badges of the current learner in one chapter (Home hero diamonds), in badge order.
	 *
	 * @param int $chapter_id Chapter.
	 * @return array[] Each: id, badge, awarded_at, seen.
	 */
	public function earned_in( $chapter_id ) {
		$rows = array();
		foreach ( $this->awards->for_learner( (int) get_current_user_id() ) as $a ) {
			if ( (int) $a['chapter_id'] === (int) $chapter_id ) {
				$rows[] = $a;
			}
		}
		$out = array();
		foreach ( BadgeRules::active_by_badge( $rows ) as $badge => $a ) {
			$out[] = array(
				'id'         => (int) $a['id'],
				'badge'      => (string) $badge,
				'awarded_at' => self::iso( (string) $a['awarded_at'] ),
				'seen'       => ! empty( $a['seen_at'] ),
			);
		}
		return $out;
	}

	/**
	 * Marks the current learner's awards seen.
	 *
	 * @param int[] $ids Award ids.
	 * @return int
	 */
	public function mark_seen( $ids ) {
		return $this->awards->mark_seen( (int) get_current_user_id(), $ids );
	}

	/* ---------------- Roster ---------------- */

	/**
	 * 0.14.1: learners of the My learners roster with at least one active badge in the chapter.
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return int
	 */
	public function badged_count( $chapter ) {
		return BadgeRules::badged_count( array_keys( $this->learners( $chapter ) ), $this->awards->for_chapter( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) );
	}

	/**
	 * My learners: one row per enrolled learner of the chapter's course. No marks, no e-mails.
	 *
	 * @param array $chapter Chapter (access checked).
	 * @return array
	 */
	public function roster( $chapter, $view = true ) {
		$learners = $this->learners( $chapter, $view );
		$rows     = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'] );
		$keys     = $this->keys( $chapter );
		$rows     = array_intersect_key( $rows, array_flip( $keys ) );
		$ids      = array();
		foreach ( $rows as $by_user ) {
			foreach ( $by_user as $id => $row ) {
				if ( isset( $learners[ (int) $id ] ) ) {
					$ids[] = (int) $row['id'];
				}
			}
		}
		$data   = StepService::load( $ids );
		$items  = TeacherQueue::items( $learners, $rows, $data['reviews'], $data['replies'] );
		$acts   = array_values( array_filter( $keys, array( ItemRules::class, 'is_activity_key' ) ) );
		$stages = array_values( array_filter( $keys, array( ItemRules::class, 'is_stage_key' ) ) );
		$badges = array();
		$by     = array();
		foreach ( $this->awards->for_chapter( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) as $a ) {
			$by[ (int) $a['learner_id'] ][] = $a;
		}
		foreach ( $by as $id => $list ) {
			$badges[ $id ] = count( BadgeRules::active_by_badge( $list ) );
		}
		$unread = array();
		if ( MessageService::active() ) {
			foreach ( ( new ThreadRepository() )->summaries_for_courses( array( (int) $chapter['tutor_course_id'] ), (int) get_current_user_id() ) as $t ) {
				$lid            = (int) $t['learner_id'];
				$unread[ $lid ] = ( isset( $unread[ $lid ] ) ? $unread[ $lid ] : 0 ) + (int) $t['unread'];
			}
		}
		$last = $this->awards->last_activity( (int) $chapter['tutor_course_id'], (int) $chapter['id'], array_keys( $learners ) );
		// 0.13.0: with an examination, progress counts 18 items and the roster shows Progression.
		$exam     = ExamState::active() ? ExamState::service() : null;
		$has_exam = $exam && $exam->exists( $chapter );
		$states   = array();
		$tries    = array();
		if ( $exam ) {
			$states = $exam->chapter_states( $chapter, $learners );
			$tries  = $exam->chapter_attempts( $chapter );
		}
		$out  = array();
		foreach ( BadgeRules::roster( $learners, $items, $acts, $stages, $unread, $badges, $last ) as $row ) {
			$row['last_activity'] = self::iso( (string) $row['last_activity'] );
			if ( $exam ) {
				$uid      = (int) $row['user_id'];
				$attempts = isset( $tries[ $uid ] ) ? $tries[ $uid ] : array();
				if ( $has_exam ) {
					$row['steps_total']   += 2;
					$row['steps_verified'] += ExamRules::any_released( $attempts ) ? 2 : 0;
				}
				$row['progression'] = ProgressionRules::eligible( isset( $states[ $uid ] ) ? $states[ $uid ] : array(), $attempts ) ? 'eligible' : 'not_yet';
			}
			$out[]                = $row;
		}
		return array(
			'chapter_id' => (int) $chapter['id'],
			'messages'   => MessageService::active(),
			'learners'   => $out,
		);
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * Enrolled learners of the chapter's course without the current user, its instructors and
	 * administrators (the LiveService rule): id => name.
	 *
	 * @param array $chapter Chapter.
	 * @return array<int, string>
	 */
	private function learners( $chapter, $view = true ) {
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
		// 0.17.0: only the teacher's classrooms (and their "My classrooms" choice).
		$ids = array_values( array_unique( $ids ) );
		$ids = $view ? $this->access->view_ids( (int) $chapter['tutor_course_id'], $ids ) : $this->access->scope_ids( (int) $chapter['tutor_course_id'], $ids );
		if ( ! $ids ) {
			return array();
		}
		$users = get_users(
			array(
				'include' => $ids,
				'fields'  => array( 'ID', 'display_name' ),
				'orderby' => 'ID',
				'number'  => count( $ids ),
			)
		);
		$out = array();
		foreach ( (array) $users as $user ) {
			$out[ (int) $user->ID ] = (string) $user->display_name;
		}
		ksort( $out );
		return $out;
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
	 * Project stage keys of the chapter's published content.
	 *
	 * @param array $chapter Chapter.
	 * @return string[]
	 */
	private function stage_keys( $chapter ) {
		return array_values( array_filter( $this->keys( $chapter ), array( ItemRules::class, 'is_stage_key' ) ) );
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
