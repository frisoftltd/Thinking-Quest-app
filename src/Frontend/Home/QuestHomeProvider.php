<?php
/**
 * 0.8.0: Home for a course with a Thinking Quest chapter.
 *
 * Reads only: the course's mapped chapters, the learner's own items, the published content,
 * the learner's saved places and the old single place. Nothing is created here (the lesson page
 * creates the record and the items when the learner opens it). Every title, count and link
 * comes from the published chapter content, content/<chapter>/home.php or Tutor.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Home;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\PlaceRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\ActivityVersion;
use Tangnest\ThinkingQuest\Domain\DashboardRules;
use Tangnest\ThinkingQuest\Domain\HomeSummary;
use Tangnest\ThinkingQuest\Domain\ResumeRules;
use Tangnest\ThinkingQuest\Domain\StepRules;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class QuestHomeProvider implements HomeProvider {

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ProgressRepository */
	private $progress;

	/** @var ItemRepository */
	private $items;

	/** @var ContentRepository */
	private $content;

	/** @var PlaceRepository */
	private $places;

	/** @var AccessService */
	private $access;

	/** @var array<int, array[]> Mapped chapters per course (request cache). */
	private $by_course = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ProgressRepository $progress, ItemRepository $items, ContentRepository $content, PlaceRepository $places, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->progress = $progress;
		$this->items    = $items;
		$this->content  = $content;
		$this->places   = $places;
		$this->access   = $access;
	}

	/**
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function supports( $course_id ) {
		foreach ( $this->mapped( $course_id ) as $chapter ) {
			if ( ChapterRepository::is_published( $chapter ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param int $course_id Course id.
	 * @return array[] Mapped chapters in position order.
	 */
	private function mapped( $course_id ) {
		$course_id = (int) $course_id;
		if ( ! isset( $this->by_course[ $course_id ] ) ) {
			$rows = $this->chapters->find_mapped_by_course( $course_id );
			usort(
				$rows,
				static function ( $a, $b ) {
					return array( (int) $a['position'], (int) $a['id'] ) <=> array( (int) $b['position'], (int) $b['id'] );
				}
			);
			$this->by_course[ $course_id ] = $rows;
		}
		return $this->by_course[ $course_id ];
	}

	/**
	 * @param array $course     Course.
	 * @param int   $user_id    Learner.
	 * @param int   $chapter_id Chapter asked for.
	 * @return array
	 */
	public function panel( $course, $user_id, $chapter_id ) {
		$course_id = (int) $course['id'];
		$mapped    = $this->mapped( $course_id );
		$records   = $this->progress->places_for_course( $course_id, $user_id );
		$rows      = array();
		foreach ( $mapped as $chapter ) {
			$rows[] = array(
				'id'        => (int) $chapter['id'],
				'position'  => (int) $chapter['position'],
				'published' => ChapterRepository::is_published( $chapter ),
			);
		}
		$current = DashboardRules::choose_chapter( (int) $chapter_id, DashboardRules::last_chapter( $records ), $rows );

		$list = array();
		foreach ( $mapped as $chapter ) {
			$texts  = self::texts( $chapter['slug'] );
			$list[] = array(
				'id'        => (int) $chapter['id'],
				'label'     => isset( $texts['display'] ) && '' !== (string) $texts['display'] ? (string) $texts['display'] : (string) $chapter['title'],
				'published' => ChapterRepository::is_published( $chapter ),
				'current'   => (int) $chapter['id'] === $current,
			);
		}

		$panel = array(
			'kind'     => 'quest',
			'state'    => 'ok',
			'course'   => $course,
			'chapters' => $list,
			'chapter'  => $current,
			'hero'     => array(),
			'cards'    => array(),
		);
		$chapter = null;
		foreach ( $mapped as $row ) {
			if ( (int) $row['id'] === $current ) {
				$chapter = $row;
			}
		}
		if ( ! $chapter || ! $this->access->can_view_chapter( $chapter ) ) {
			$panel['state'] = 'empty';
			return $panel;
		}
		$version = Migrator::work_ready() ? $this->content->published_for( $chapter ) : null;
		$content = $version ? $version['content'] : null;
		if ( ! $content ) {
			$panel['state'] = 'empty';
			return $panel;
		}
		$v3 = $this->content->activity_version_for( $chapter );

		$lesson = $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
		$texts  = self::texts( $chapter['slug'] );
		$items  = $this->items->for_learner( $course_id, $user_id, (int) $chapter['id'] );
		$record = isset( $records[ (int) $chapter['id'] ] ) ? $records[ (int) $chapter['id'] ] : null;
		$places = Migrator::places_ready() ? $this->places->for_chapter( $course_id, $user_id, (int) $chapter['id'] ) : array();

		$activity_keys = ContentRepository::activity_keys( $content );
		$stage_keys    = Migrator::project_ready() ? ContentRepository::stage_keys( $content ) : array();
		$project_on    = (bool) $stage_keys;

		$status = array();
		$saved  = array();
		$locked = array();
		foreach ( array_merge( $activity_keys, $stage_keys ) as $key ) {
			$item           = isset( $items[ $key ] ) ? $items[ $key ] : null;
			$status[ $key ] = $item && isset( $item['status'] ) ? (string) $item['status'] : 'draft';
			$saved[ $key ]  = HomeSummary::has_saved( $item );
		}
		foreach ( $activity_keys as $key ) {
			$locked[ $key ] = Migrator::activities_v3_ready() ? ActivityVersion::locked_by( $key, $items ) : 0;
		}
		$missing  = DashboardRules::unlock_missing( $status, $activity_keys );
		$unlocked = $project_on && ! $missing;

		// Activities card.
		$subs     = isset( $texts['activities'] ) && is_array( $texts['activities'] ) ? $texts['activities'] : array();
		$titles   = array();
		$act_rows = array();
		foreach ( $activity_keys as $i => $key ) {
			$def            = ( $v3 ? ContentRepository::activity( $v3, $key ) : null );
			$def            = $def ? $def : ContentRepository::activity( $version, $key );
			$title          = $def && isset( $def['title'] ) ? (string) $def['title'] : '';
			$titles[ $key ] = $title;
			$pill           = HomeSummary::activity_status( isset( $items[ $key ] ) ? $items[ $key ] : null, $locked[ $key ], false );
			$act_rows[]     = array(
				'key'    => $key,
				'n'      => $i + 1,
				'title'  => $title,
				'sub'    => isset( $subs[ $key ] ) ? (string) $subs[ $key ] : '',
				'status' => $pill,
				'locked' => (int) $locked[ $key ],
				'url'    => ( '' !== $lesson && HomeSummary::LOCKED !== $pill ) ? $lesson . '#tq-' . $key : '',
			);
		}
		$verified_acts = 0;
		foreach ( $activity_keys as $key ) {
			$verified_acts += 'verified' === $status[ $key ] ? 1 : 0;
		}
		$panel['cards'][] = array(
			'type'     => 'activities',
			'lesson'   => '' !== $lesson ? $this->adapter->lesson_title( (int) $chapter['tutor_lesson_id'] ) : '',
			'rows'      => $act_rows,
			'verified'  => $verified_acts,
			'submitted' => DashboardRules::submitted_count( $status, $activity_keys ), // 0.15.0
			'total'     => count( $activity_keys ),
		);

		// Project card.
		$project = isset( $texts['project'] ) && is_array( $texts['project'] ) ? $texts['project'] : array();
		if ( $project_on ) {
			$waits = array();
			foreach ( $missing as $key ) {
				$n       = array_search( $key, $activity_keys, true );
				$waits[] = array(
					'n'     => false === $n ? 0 : $n + 1,
					'title' => isset( $titles[ $key ] ) ? $titles[ $key ] : '',
				);
			}
			$panel['cards'][] = array(
				'type'     => 'project',
				'title'    => isset( $project['title'] ) ? (string) $project['title'] : '',
				'text'     => isset( $project['text'] ) ? (string) $project['text'] : '',
				'unlocked' => $unlocked,
				'waits'    => $waits,
				'counts'   => DashboardRules::project_counts( $status, $stage_keys ),
				'status'   => HomeSummary::project_status( $items, true, false ),
				'url'      => ( $unlocked && '' !== $lesson ) ? $lesson . ( $this->project_entered( $items, $stage_keys ) ? '#tq-project' : '#tq-stage-1' ) : '', // 0.15.0: My Goal on first entry.
			) + $this->project_state( $status, $activity_keys, $unlocked, $titles, $items, (string) $lesson );
		}

		// Examination card: not published in 0.8.0.
		$exam             = isset( $texts['exam'] ) && is_array( $texts['exam'] ) ? $texts['exam'] : array();
		$exam_card        = array(
			'type'  => 'exam',
			'title' => isset( $exam['title'] ) ? (string) $exam['title'] : '',
			'text'  => isset( $exam['text'] ) ? (string) $exam['text'] : '',
		);
		// 0.13.0: the examination's state (absent with the setting off or below schema 18).
		$exam_state = ExamState::active() ? ExamState::service()->home_state( $chapter, (int) $user_id, (string) $lesson ) : null;
		if ( null !== $exam_state ) {
			$exam_card['exam'] = $exam_state;
		}
		$panel['cards'][] = $exam_card;

		// Tool Vault card: the tool names of the published content, each a link to its block.
		$vault  = isset( $content['tool_vault'] ) && is_array( $content['tool_vault'] ) ? $content['tool_vault'] : array();
		$extra  = self::vault_extra( $chapter['slug'] );
		$kinds  = isset( $extra['examples'] ) && is_array( $extra['examples'] ) ? array_keys( $extra['examples'] ) : array();
		$chips  = array();
		$tools  = isset( $vault['tools'] ) && is_array( $vault['tools'] ) ? array_values( $vault['tools'] ) : array();
		foreach ( $tools as $i => $tool ) {
			$kind    = isset( $kinds[ $i ] ) ? self::vault_anchor( (string) $kinds[ $i ] ) : '';
			$chips[] = array(
				'name' => isset( $tool['name'] ) ? (string) $tool['name'] : '',
				'url'  => '' !== $lesson ? $lesson . ( '' !== $kind ? '#tq-vault-' . $kind : '#tq-vault' ) : '',
			);
		}
		$panel['cards'][] = array(
			'type'  => 'vault',
			'title' => isset( $vault['title'] ) ? (string) $vault['title'] : '',
			'text'  => isset( $vault['intro'] ) ? (string) $vault['intro'] : '',
			'chips' => $chips,
			'url'   => '' !== $lesson ? $lesson . '#tq-vault' : '',
		);

		// Hero: chapter progress (ours) = verified items of this chapter.
		$counted = 0;
		$total   = count( $activity_keys ) + count( $stage_keys );
		foreach ( array_merge( $activity_keys, $stage_keys ) as $key ) {
			$counted += 'verified' === $status[ $key ] ? 1 : 0;
		}
		if ( StepService::active() && $project_on ) {
			// 0.9.0: verified steps (9) and stages (7) over the items that exist (16 today).
			$ids = array();
			foreach ( $items as $one ) {
				$ids[] = (int) $one['id'];
			}
			$steps   = StepService::progress( $items, StepService::load( $ids ), ExamState::progress_bits( $chapter, (int) $user_id ) ); // 0.13.0: 18 with an examination.
			$counted = $steps['verified'];
			$total   = $steps['total'];
		}
		$times = array();
		foreach ( $places as $key => $place ) {
			$times[ $key ] = $place['at'];
		}
		$old    = $record ? ResumeRules::from_row( $record ) : null;
		$target = DashboardRules::hero(
			array(
				'order'   => array_merge( $activity_keys, $stage_keys ),
				'status'  => $status,
				'saved'   => $saved,
				'locked'  => $locked,
				'project' => $unlocked,
				'places'  => $times,
				'old'     => $old,
			)
		);
		$hash = '';
		if ( '' !== $target['key'] ) {
			$hash = '#tq-' . $target['key'];
		} elseif ( DashboardRules::HERO_DONE === $target['mode'] ) {
			$hash = $unlocked ? '#tq-project' : '#tq-activities';
		}
		$panel['hero'] = array(
			/* translators: 1: chapter number, 2: chapter name. */
			'eyebrow'        => sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], isset( $texts['display'] ) && '' !== (string) $texts['display'] ? (string) $texts['display'] : (string) $chapter['title'] ),
			'heading'        => isset( $texts['title'] ) ? (string) $texts['title'] : (string) $chapter['title'],
			'text'           => isset( $texts['text'] ) ? (string) $texts['text'] : '',
			'progress_label' => 'chapter',
			'progress'       => DashboardRules::percent( $counted, $total ),
			'done'           => $counted,
			'total'          => $total,
			'mode'           => $target['mode'],
			'url'            => '' !== $lesson ? $lesson . $hash : '',
			'complete'       => $total > 0 && $counted === $total,
		);
		if ( null !== $exam_state && 'draft' === $exam_state['state'] && '' !== $exam_state['url'] ) {
			// 0.13.0: an open challenge is what "Continue" opens.
			$panel['hero']['mode'] = 'exam';
			$panel['hero']['url']  = $exam_state['url'];
		}
		if ( null !== $exam_state && ! empty( $exam_state['eligible'] ) ) {
			$panel['hero']['eligible'] = true; // 0.13.0: "Ready for Chapter 2".
		}
		return $panel;
	}

	/**
	 * 0.15.0: has the learner opened the project yet (any stage saved or past draft)?
	 *
	 * @param array    $items      Items by key.
	 * @param string[] $stage_keys Stage keys.
	 * @return bool
	 */
	private function project_entered( $items, $stage_keys ) {
		foreach ( $stage_keys as $key ) {
			$item = isset( $items[ $key ] ) ? $items[ $key ] : null;
			if ( HomeSummary::has_saved( $item ) || ( $item && isset( $item['status'] ) && 'draft' !== $item['status'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * 0.15.0: the My project card's state and its link: the exact activity and step the teacher
	 * sent back, or the next unfinished activity.
	 *
	 * @return array{state: string, link: array|null, acts: int}
	 */
	private function project_state( $status, $activity_keys, $unlocked, $titles, $items, $lesson ) {
		$ps   = DashboardRules::project_state( $status, $activity_keys, $unlocked );
		$link = null;
		if ( '' !== $ps['key'] && '' !== $lesson ) {
			$n    = array_search( $ps['key'], $activity_keys, true );
			$url  = $lesson;
			$step = '';
			if ( 'revise' === $ps['state'] && StepService::active() && isset( $items[ $ps['key'] ] ) ) {
				$item   = $items[ $ps['key'] ];
				$states = StepService::states( $item, StepService::load( array( (int) $item['id'] ) ) );
				foreach ( array( StepRules::PREDICT, StepRules::TEST, StepRules::CHECK ) as $one ) {
					if ( isset( $states[ $one ] ) && StepRules::S_REVISE === $states[ $one ] ) {
						$step = $one;
						break;
					}
				}
				if ( '' !== $step ) {
					$url = add_query_arg( 'tq_step', $step, $lesson );
				}
			}
			$names = array(
				StepRules::PREDICT => __( 'Predict', 'tangnest-thinking-quest' ),
				StepRules::TEST    => __( 'Test my prediction', 'tangnest-thinking-quest' ),
				StepRules::CHECK   => __( 'Check my understanding', 'tangnest-thinking-quest' ),
			);
			$link = array(
				'n'     => false === $n ? 0 : $n + 1,
				'title' => isset( $titles[ $ps['key'] ] ) ? $titles[ $ps['key'] ] : '',
				'step'  => '' !== $step ? $names[ $step ] : '',
				'url'   => $url . '#tq-' . $ps['key'],
			);
		}
		return array(
			'state' => $ps['state'],
			'link'  => $link,
			'acts'  => count( $activity_keys ),
		);
	}

	/**
	 * content/<chapter>/home.php (learner text only).
	 *
	 * @param string $slug Chapter slug.
	 * @return array
	 */
	public static function texts( $slug ) {
		$file = TQ_PLUGIN_DIR . 'content/' . sanitize_key( (string) $slug ) . '/home.php';
		$data = is_readable( $file ) ? require $file : array();
		return is_array( $data ) ? $data : array();
	}

	/**
	 * content/<chapter>/vault.php (Tool Vault examples).
	 *
	 * @param string $slug Chapter slug.
	 * @return array
	 */
	private static function vault_extra( $slug ) {
		$file = TQ_PLUGIN_DIR . 'content/' . sanitize_key( (string) $slug ) . '/vault.php';
		$data = is_readable( $file ) ? require $file : array();
		return is_array( $data ) ? $data : array();
	}

	/**
	 * The Tool Vault anchor of an example kind (#tq-vault-start, -drive, -turn).
	 *
	 * @param string $kind vault.php example key.
	 * @return string
	 */
	public static function vault_anchor( $kind ) {
		$kind = 'when_started' === $kind ? 'start' : $kind;
		return preg_match( '/^[a-z][a-z0-9]{0,15}$/D', $kind ) ? $kind : '';
	}
}
