<?php
/**
 * REST API for teacher review (0.5.0), namespace tangnest-quest/v1:
 *
 *   GET  /chapters/{id}/review                    items with counts, and the dashboard metrics
 *   GET  /chapters/{id}/review/items/{key}        one item's learner cards
 *        ?filter=waiting|revision|verified|all|not_started&search=&page=&learner=
 *   GET  /chapters/{id}/review/learners/{user_id} one learner's whole chapter
 *   POST /items/{id}/review                       { decision, comment, lock_version, submission_id }
 *
 * Who: the course instructor, or an administrator with tq_view_private_records (each access
 * logged, ids only). Only learners enrolled in the chapter's course are listed, never the
 * reviewer. Guest 401; anything else not allowed or missing: the same 404. Schema below 10: 503.
 * Teachers see submitted work only: a draft's text is never sent, only that a draft exists.
 * Every review is audit-logged with ids and statuses only (never the comment or learner text).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\FileRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Domain\BadgeState;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\ProjectRules;
use Tangnest\ThinkingQuest\Domain\ReviewRules;
use Tangnest\ThinkingQuest\Domain\StepRules;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Domain\TeacherQueue;
use Tangnest\ThinkingQuest\Data\ReplyRepository;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReviewController {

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

	/** @var AccessService */
	private $access;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array> Chapters checked in this request: id => chapter. */
	private $checked_chapters = array();

	/** @var array<int, array> Items checked in this request: id => array( item, chapter ). */
	private $checked_items = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ContentRepository $content, ItemRepository $items, ReviewRepository $reviews, AccessService $access, AuditLog $audit ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->content  = $content;
		$this->items    = $items;
		$this->reviews  = $reviews;
		$this->access   = $access;
		$this->audit    = $audit;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		$id_arg = array(
			'type'              => 'integer',
			'minimum'           => 1,
			'required'          => true,
			'sanitize_callback' => 'absint',
		);
		$ns     = RestController::NAMESPACE_V1;

		register_rest_route(
			$ns,
			'/chapters/(?P<id>\d+)/review',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_overview' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/chapters/(?P<id>\d+)/review/items/(?P<key>[a-z0-9-]{1,40})',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_item_cards' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/chapters/(?P<id>\d+)/review/learners/(?P<user_id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_learner' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array(
					'id'      => $id_arg,
					'user_id' => $id_arg,
				),
			)
		);
		// 0.9.0: the teacher workspace (setting on, schema 14). Same checks as the review routes.
		register_rest_route(
			$ns,
			'/chapters/(?P<id>\d+)/teacher/overview',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_teacher_overview' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/chapters/(?P<id>\d+)/teacher/queue',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_teacher_queue' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/items/(?P<id>\d+)/review',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'post_review' ),
				'permission_callback' => array( $this, 'item_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
	}

	/* ---------------- Permission callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function chapter_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		if ( ! Migrator::review_ready() ) {
			return $this->not_ready();
		}
		$id      = (int) $request['id'];
		$chapter = $this->chapters->find( $id );
		if ( ! $chapter || ! $this->access->can_review_chapter( $chapter, true ) ) {
			return $this->not_found();
		}
		$this->checked_chapters[ $id ] = $chapter;
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function item_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		if ( ! Migrator::review_ready() ) {
			return $this->not_ready();
		}
		$id      = (int) $request['id'];
		$item    = $this->items->find( $id );
		$chapter = $item ? $this->chapters->find( (int) $item['chapter_id'] ) : null;
		if ( ! $item || ! $chapter || ! $this->access->can_review_item( $item, $chapter ) ) {
			return $this->not_found();
		}
		$this->checked_items[ $id ] = array( $item, $chapter );
		return true;
	}

	/* ---------------- Callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_overview( $request ) {
		$chapter = $this->checked_chapter( $request );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		$learners = $this->learners( $chapter );
		$rows     = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'] );
		$out      = array();
		$waiting  = 0;
		$verified = 0;
		foreach ( $this->keys( $chapter ) as $key ) {
			$counts    = ReviewRules::counts( ReviewRules::rows( $learners, isset( $rows[ $key ] ) ? $rows[ $key ] : array() ) );
			$waiting  += $counts['waiting'];
			$verified += $counts['verified'];
			$out[]     = array(
				'key'    => $key,
				'counts' => $counts,
			);
		}
		return new \WP_REST_Response(
			array(
				'chapter_id' => (int) $chapter['id'],
				'metrics'    => array(
					'learners' => count( $learners ),
					'waiting'  => $waiting,
					'verified' => $verified,
				),
				'items'      => $out,
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item_cards( $request ) {
		$chapter = $this->checked_chapter( $request );
		$key     = (string) $request['key'];
		if ( ! $chapter || ! in_array( $key, $this->keys( $chapter ), true ) ) {
			return $this->not_found();
		}
		$only     = (int) $request->get_param( 'learner' );
		$learners = $this->learners( $chapter, $only <= 0 );
		if ( $only > 0 ) {
			if ( ! isset( $learners[ $only ] ) || ! $this->access->can_review_learner( $chapter, $only ) ) {
				return $this->not_found();
			}
			$learners = array( $only => $learners[ $only ] );
		}
		$filter = $only > 0 ? ReviewRules::FILTER_ALL : (string) $request->get_param( 'filter' );
		$search = ReviewRules::clean_search( $request->get_param( 'search' ) );
		$page   = max( 1, (int) $request->get_param( 'page' ) );

		$rows   = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'], $key );
		$all    = ReviewRules::rows( $learners, isset( $rows[ $key ] ) ? $rows[ $key ] : array() );
		$step_counts = null;
		if ( StepService::active() ) {
			// 0.9.0: Waiting = a step to decide (ready or replied); Clarify; Revise; Verified;
			// Not started and All stay as secondary filters.
			list( $all, $step_counts ) = $this->step_filtered( $all, $only > 0 ? 'all' : $filter );
			$filter = $only > 0 ? 'all' : ( in_array( $filter, array( 'waiting', 'clarify', 'revision', 'verified', 'all', 'not_started' ), true ) ? $filter : 'waiting' );
			$paged  = ReviewRules::page( $all, ReviewRules::FILTER_ALL, $search, $page );
		} else {
			$paged  = ReviewRules::page( $all, $filter, $search, $page );
			$filter = in_array( $filter, ReviewRules::filters(), true ) ? $filter : ReviewRules::FILTER_WAITING;
		}

		return new \WP_REST_Response(
			array(
				'key'      => $key,
				'filter'   => $filter,
				'search'   => $search,
				'page'     => $paged['page'],
				'pages'    => $paged['pages'],
				'total'    => $paged['total'],
				'per_page' => $paged['per_page'],
				'counts'   => null !== $step_counts ? $step_counts : ReviewRules::counts( $all ),
				'cards'    => $this->cards( $key, $paged['rows'], $chapter ),
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_learner( $request ) {
		$chapter  = $this->checked_chapter( $request );
		$user_id  = (int) $request['user_id'];
		$learners = $chapter ? $this->learners( $chapter, false ) : array();
		if ( ! $chapter || ! isset( $learners[ $user_id ] ) || ! $this->access->can_review_learner( $chapter, $user_id ) ) {
			return $this->not_found();
		}
		$rows      = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'] );
		$items     = array();
		$statuses  = array();
		$activity  = 0;
		$stages    = 0;
		$total_act = 0;
		$total_stg = 0;
		foreach ( $this->keys( $chapter ) as $key ) {
			$row   = isset( $rows[ $key ][ $user_id ] ) ? $rows[ $key ][ $user_id ] : null;
			$one   = ReviewRules::rows( array( $user_id => $learners[ $user_id ] ), $row ? array( $user_id => $row ) : array() );
			$state = $one[0]['state'];
			if ( ItemRules::is_activity_key( $key ) ) {
				$total_act++;
				$activity += ReviewRules::STATE_VERIFIED === $state ? 1 : 0;
			} else {
				$total_stg++;
				$stages += ReviewRules::STATE_VERIFIED === $state ? 1 : 0;
			}
			$statuses[ $key ] = $row ? $row['status'] : '';
			$items[]          = array(
				'key'          => $key,
				'state'        => $state,
				'draft'        => $one[0]['draft'],
				'submitted_at' => WorkService::iso( $one[0]['submitted_at'] ),
			);
		}
		return new \WP_REST_Response(
			array(
				'user_id' => $user_id,
				'name'    => $learners[ $user_id ],
				'items'   => $items,
				'counts'  => array(
					'activities_verified' => $activity,
					'activities_total'    => $total_act,
					'stages_verified'     => $stages,
					'stages_total'        => $total_stg,
					'project_unlocked'    => ProjectRules::unlocked( $statuses ),
				),
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_review( $request ) {
		$id = (int) $request['id'];
		if ( ! isset( $this->checked_items[ $id ] ) ) {
			return $this->not_found();
		}
		list( $item, $chapter ) = $this->checked_items[ $id ];
		$body                   = $request->get_json_params();
		$body                   = is_array( $body ) ? $body : array();
		if ( StepService::active() ) {
			return $this->post_step_review( $item, $chapter, $body );
		}
		$check                  = ReviewRules::validate( isset( $body['decision'] ) ? $body['decision'] : null, array_key_exists( 'comment', $body ) ? $body['comment'] : null );
		$fields                 = $check['fields'];
		$lock                   = $this->int_field( $body, 'lock_version', $fields );
		$submission_id          = $this->int_field( $body, 'submission_id', $fields );
		if ( $fields ) {
			return new \WP_Error(
				'tq_invalid',
				__( 'Some fields are missing or not valid.', 'tangnest-thinking-quest' ),
				array(
					'status' => 422,
					'fields' => array_values( array_unique( $fields ) ),
				)
			);
		}
		$decision = $check['decision'];
		if ( ! ReviewRules::allows( $item['status'], $decision ) ) {
			return $this->refusal( 'tq_not_reviewable', __( 'This item cannot be reviewed in its current state.', 'tangnest-thinking-quest' ), $item, $chapter );
		}

		$result = $this->reviews->apply( $item['id'], (int) get_current_user_id(), $decision, $check['comment'], $lock, $submission_id );
		if ( ReviewRepository::CONFLICT === $result['result'] ) {
			$fresh = $this->items->find( $item['id'] );
			return $this->refusal( 'tq_conflict', __( 'This work was changed by someone else. Its latest version is shown.', 'tangnest-thinking-quest' ), $fresh ? $fresh : $item, $chapter );
		}
		if ( ReviewRepository::OK !== $result['result'] ) {
			return new \WP_Error( 'tq_not_saved', __( 'The review could not be saved. Please try again.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
		}

		// Ids and statuses only: never the comment or learner text.
		$this->audit->log(
			(int) get_current_user_id(),
			ReviewRules::DECISION_REOPEN === $decision ? 'item_reopened' : 'item_reviewed',
			'item',
			$item['id'],
			$item['status'],
			array(
				'status'        => ReviewRules::to_status( $decision ),
				'review_id'     => $result['review_id'],
				'submission_id' => $submission_id,
				'learner_id'    => (int) $item['user_id'],
			)
		);

		$fresh = $this->items->find( $item['id'] );
		return new \WP_REST_Response(
			array(
				'card'   => $this->card_for( $fresh ? $fresh : $item, $chapter ),
				'counts' => $this->item_counts( $chapter, $item['item_key'] ),
			),
			200
		);
	}

	/**
	 * 0.9.0: the rows of one item filtered by step state, and the counts of each filter.
	 *
	 * @param array[] $all    ReviewRules rows.
	 * @param string  $filter Filter.
	 * @return array array( rows, counts )
	 */
	private function step_filtered( $all, $filter ) {
		$ids = array();
		foreach ( $all as $row ) {
			if ( $row['item'] ) {
				$ids[] = (int) $row['item']['id'];
			}
		}
		$data   = StepService::load( $ids );
		$counts = array_fill_keys( array( 'waiting', 'clarify', 'revision', 'verified', 'not_started', 'all' ), 0 );
		$keep   = array();
		foreach ( $all as $row ) {
			$tags = array( 'all' );
			if ( ! $row['item'] || ReviewRules::STATE_NOT_STARTED === $row['state'] ) {
				$tags[] = 'not_started';
			} else {
				$item             = $row['item'];
				$item['item_key'] = isset( $item['item_key'] ) ? $item['item_key'] : '';
				$states           = StepService::states( $item, $data );
				if ( array_intersect( $states, array( StepRules::S_READY, StepRules::S_REPLIED ) ) ) {
					$tags[] = 'waiting';
				}
				if ( in_array( StepRules::S_CLARIFY, $states, true ) ) {
					$tags[] = 'clarify';
				}
				if ( in_array( StepRules::S_REVISE, $states, true ) ) {
					$tags[] = 'revision';
				}
				if ( ReviewRules::STATE_VERIFIED === $row['state'] ) {
					$tags[] = 'verified';
				}
			}
			foreach ( $tags as $tag ) {
				$counts[ $tag ]++;
			}
			if ( in_array( $filter, $tags, true ) || ( ! in_array( $filter, array_keys( $counts ), true ) && in_array( 'waiting', $tags, true ) ) ) {
				$keep[] = $row;
			}
		}
		return array( $keep, $counts );
	}

	/**
	 * 0.9.0: the step states of every learner item in the chapter.
	 *
	 * @param array $chapter Chapter.
	 * @return array{learners: array, items: array[]}
	 */
	private function step_items( $chapter ) {
		$learners = $this->learners( $chapter );
		$rows     = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'] );
		$keys     = $this->keys( $chapter );
		$rows     = array_intersect_key( $rows, array_flip( $keys ) );
		$ids      = array();
		foreach ( $rows as $by_user ) {
			foreach ( $by_user as $uid => $row ) {
				if ( isset( $learners[ (int) $uid ] ) ) {
					$ids[] = (int) $row['id'];
				}
			}
		}
		$data = StepService::load( $ids );
		return array(
			'learners' => $learners,
			'keys'     => $keys,
			'items'    => TeacherQueue::items( $learners, $rows, $data['reviews'], $data['replies'] ),
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_teacher_overview( $request ) {
		$chapter = $this->checked_chapter( $request );
		if ( ! $chapter || ! StepService::active() ) {
			return $this->not_found();
		}
		$all  = $this->step_items( $chapter );
		$acts = array_values( array_filter( $all['keys'], array( ItemRules::class, 'is_activity_key' ) ) );
		$stgs = array_values( array_filter( $all['keys'], array( ItemRules::class, 'is_stage_key' ) ) );
		$out  = TeacherQueue::overview( $all['learners'], $all['items'], $acts, $stgs );
		// 0.14.1: with an examination the ring counts eligible learners (as My learners and Progress
		// reports); "Badges awarded" counts learners with an active badge (only while badges are on).
		$exam = ExamState::active() ? ExamState::service() : null;
		if ( $exam && $exam->exists( $chapter ) ) {
			$out['meeting'] = $exam->eligible_count( $chapter );
		}
		if ( BadgeState::active() && BadgeState::service() ) {
			$out['badges'] = BadgeState::service()->badged_count( $chapter );
		}
		$q    = TeacherQueue::queue( $all['items'] );
		$out['chapter_id'] = (int) $chapter['id'];
		$out['keys']       = $all['keys'];
		$out['preview']    = array();
		foreach ( StepRules::tabs() as $tab ) {
			$out['preview'][ $tab ] = array_map( array( $this, 'queue_row' ), array_slice( $q[ $tab ], 0, 5 ) );
		}
		return new \WP_REST_Response( $out, 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_teacher_queue( $request ) {
		$chapter = $this->checked_chapter( $request );
		if ( ! $chapter || ! StepService::active() ) {
			return $this->not_found();
		}
		$tab = (string) $request->get_param( 'tab' );
		$tab = in_array( $tab, StepRules::tabs(), true ) ? $tab : StepRules::TAB_READY;
		$all = $this->step_items( $chapter );
		$q   = TeacherQueue::queue( $all['items'] );
		// Activities and My projects: one kind of item each ('' = every item).
		$kind = (string) $request->get_param( 'kind' );
		if ( 'activity' === $kind || 'stage' === $kind ) {
			$test = 'activity' === $kind ? array( ItemRules::class, 'is_activity_key' ) : array( ItemRules::class, 'is_stage_key' );
			foreach ( $q as $name => $list ) {
				$q[ $name ] = array_values(
					array_filter(
						$list,
						static function ( $row ) use ( $test ) {
							return call_user_func( $test, $row['key'] );
						}
					)
				);
			}
		} else {
			$kind = '';
		}
		$per   = TeacherQueue::PER_PAGE;
		$total = count( $q[ $tab ] );
		$pages = max( 1, (int) ceil( $total / $per ) );
		$page  = min( $pages, max( 1, (int) $request->get_param( 'page' ) ) );
		$counts = array();
		foreach ( $q as $name => $list ) {
			$n = 0;
			foreach ( $list as $row ) {
				$n += StepRules::TAB_READY === $name ? 1 : $row['count'];
			}
			$counts[ $name ] = $n;
		}
		return new \WP_REST_Response(
			array(
				'tab'    => $tab,
				'kind'   => $kind,
				'page'   => $page,
				'pages'  => $pages,
				'total'  => $total,
				'counts' => $counts,
				'rows'   => array_map( array( $this, 'queue_row' ), array_slice( $q[ $tab ], ( $page - 1 ) * $per, $per ) ),
			),
			200
		);
	}

	/**
	 * A queue row as sent: no learner text, only names, item, steps and the time.
	 *
	 * @param array $row TeacherQueue row.
	 * @return array
	 */
	public function queue_row( $row ) {
		$row['since'] = WorkService::iso( $row['since'] );
		return $row;
	}

	/**
	 * 0.9.0: a decision on ONE step (setting on, schema 14). A request without a step comes from a
	 * page opened before the update: "Please reload" (H), nothing is saved.
	 *
	 * @param array $item    Item.
	 * @param array $chapter Chapter.
	 * @param array $body    JSON body.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function post_step_review( $item, $chapter, $body ) {
		if ( ! array_key_exists( 'step', $body ) ) {
			return new \WP_Error( 'tq_reload', __( 'Please reload this page.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
		}
		$step     = $body['step'];
		$decision = isset( $body['decision'] ) && is_string( $body['decision'] ) ? $body['decision'] : '';
		// Comment rules as for item reviews; a question (clarify) needs text like a revision.
		$as     = array(
			StepRules::DECISION_VERIFY  => ReviewRules::DECISION_VERIFY,
			StepRules::DECISION_CLARIFY => ReviewRules::DECISION_REVISE,
			StepRules::DECISION_REVISE  => ReviewRules::DECISION_REVISE,
			StepRules::DECISION_REOPEN  => ReviewRules::DECISION_REOPEN,
		);
		$check  = ReviewRules::validate( isset( $as[ $decision ] ) ? $as[ $decision ] : '', array_key_exists( 'comment', $body ) ? $body['comment'] : null );
		$fields = $check['fields'];
		if ( ! in_array( $decision, StepRules::decisions(), true ) ) {
			$fields[] = 'decision';
		}
		if ( ! StepRules::is_step( $item['item_key'], $step ) ) {
			$fields[] = 'step';
		}
		$lock          = $this->int_field( $body, 'lock_version', $fields );
		$submission_id = $this->int_field( $body, 'submission_id', $fields );
		if ( $fields ) {
			return new \WP_Error(
				'tq_invalid',
				__( 'Some fields are missing or not valid.', 'tangnest-thinking-quest' ),
				array(
					'status' => 422,
					'fields' => array_values( array_unique( $fields ) ),
				)
			);
		}
		$replies = ( new ReplyRepository() )->for_items( array( $item['id'] ) );
		$result  = $this->reviews->apply_step( $item['id'], $step, (int) get_current_user_id(), $decision, $check['comment'], $lock, $submission_id, isset( $replies[ $item['id'] ] ) ? $replies[ $item['id'] ] : array() );
		if ( ReviewRepository::REFUSED === $result['result'] ) {
			return $this->refusal( 'tq_not_reviewable', __( 'This step cannot be reviewed in its current state.', 'tangnest-thinking-quest' ), $item, $chapter );
		}
		if ( ReviewRepository::CONFLICT === $result['result'] ) {
			$fresh = $this->items->find( $item['id'] );
			return $this->refusal( 'tq_conflict', __( 'This work was changed by someone else. Its latest version is shown.', 'tangnest-thinking-quest' ), $fresh ? $fresh : $item, $chapter );
		}
		if ( ReviewRepository::OK !== $result['result'] ) {
			return new \WP_Error( 'tq_not_saved', __( 'The review could not be saved. Please try again.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
		}
		// User, time (audit row), item, step, decision and ids: never the comment or learner text.
		$this->audit->log(
			(int) get_current_user_id(),
			'step_reviewed',
			'item',
			$item['id'],
			$result['from'],
			array(
				'step'          => (string) $step,
				'decision'      => $decision,
				'status'        => $result['status'],
				'review_id'     => $result['review_id'],
				'submission_id' => $submission_id,
				'learner_id'    => (int) $item['user_id'],
			)
		);
		$fresh = $this->items->find( $item['id'] );
		return new \WP_REST_Response(
			array(
				'card'   => $this->card_for( $fresh ? $fresh : $item, $chapter ),
				'counts' => $this->item_counts( $chapter, $item['item_key'] ),
			),
			200
		);
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * Enrolled learners of the chapter's course, without the current user: id => display name,
	 * in id order.
	 *
	 * @param array $chapter Chapter.
	 * @return array<int, string>
	 */
	private function learners( $chapter, $view = true ) {
		$me  = (int) get_current_user_id();
		$ids = array_values(
			array_filter(
				$this->adapter->enrolled_user_ids( (int) $chapter['tutor_course_id'] ),
				function ( $id ) use ( $me ) {
					return $id !== $me;
				}
			)
		);
		// 0.17.0: only the learners of the teacher's classrooms (switch on); lists also follow
		// the "My classrooms" choice, direct addresses only the classroom scope.
		$course = (int) $chapter['tutor_course_id'];
		$ids    = $view ? $this->access->view_ids( $course, $ids ) : $this->access->scope_ids( $course, $ids );
		return $this->names( $ids );
	}

	/**
	 * @param int[] $ids User ids.
	 * @return array<int, string> id => display name (users that no longer exist are left out).
	 */
	private function names( $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) );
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
	 * Item keys of the chapter's published content (activities and, when ready, stages).
	 *
	 * @param array $chapter Chapter.
	 * @return string[]
	 */
	private function keys( $chapter ) {
		$version = $this->content->published_for( $chapter );
		return $version ? WorkService::item_keys( $version['content'] ) : array();
	}

	/**
	 * @param array  $chapter Chapter.
	 * @param string $key     Item key.
	 * @return array
	 */
	private function item_counts( $chapter, $key ) {
		$rows = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'], $key );
		return ReviewRules::counts( ReviewRules::rows( $this->learners( $chapter ), isset( $rows[ $key ] ) ? $rows[ $key ] : array() ) );
	}

	/**
	 * The card of one item (after a review or a refusal).
	 *
	 * @param array $item    Item.
	 * @param array $chapter Chapter.
	 * @return array|null
	 */
	private function card_for( $item, $chapter ) {
		$rows  = $this->reviews->chapter_rows( (int) $chapter['tutor_course_id'], (int) $chapter['id'], $item['item_key'] );
		$names = $this->names( array( (int) $item['user_id'] ) );
		$row   = isset( $rows[ $item['item_key'] ][ (int) $item['user_id'] ] ) ? $rows[ $item['item_key'] ][ (int) $item['user_id'] ] : null;
		$list  = ReviewRules::rows( array( (int) $item['user_id'] => isset( $names[ (int) $item['user_id'] ] ) ? $names[ (int) $item['user_id'] ] : '' ), $row ? array( (int) $item['user_id'] => $row ) : array() );
		$cards = $this->cards( $item['item_key'], $list, $chapter );
		return $cards ? $cards[0] : null;
	}

	/**
	 * Cards for listing rows: submitted work, files and review history.
	 *
	 * @param string     $key     Item key.
	 * @param array[]    $rows    ReviewRules rows.
	 * @param array|null $chapter 0.6.0: chapter, to tell version 3 answers from version 2.
	 * @return array[]
	 */
	private function cards( $key, $rows, $chapter = null ) {
		$sub_ids  = array();
		$item_ids = array();
		foreach ( $rows as $row ) {
			if ( $row['item'] ) {
				$item_ids[] = $row['item']['id'];
				if ( ReviewRules::STATE_NOT_STARTED !== $row['state'] && $row['item']['current_submission_id'] > 0 ) {
					$sub_ids[] = $row['item']['current_submission_id'];
				}
			}
		}
		$subs      = $this->reviews->submissions( $sub_ids );
		$history   = $this->reviews->history( $item_ids );
		$steps_on  = StepService::active(); // 0.9.0
		$replies   = $steps_on ? ( new ReplyRepository() )->for_items( $item_ids ) : array();
		$reviewers = array();
		foreach ( $history as $list ) {
			foreach ( $list as $review ) {
				$reviewers[] = $review['reviewer_id'];
			}
		}
		$reviewer_names = $this->names( $reviewers );

		$out = array();
		foreach ( $rows as $row ) {
			$item = $row['item'];
			$card = array(
				'key'           => $key,
				'user_id'       => $row['user_id'],
				'name'          => $row['name'],
				'state'         => $row['state'],
				'draft'         => $row['draft'],
				'item_id'       => $item ? $item['id'] : 0,
				'lock_version'  => $item ? $item['lock_version'] : 0,
				'submission_id' => 0,
				'submitted_at'  => null,
				'revision_no'   => 0,
				'response'      => null,
				'content_version' => 2, // 0.6.0: 3 for answers given with the redesigned activities.
				'file'          => null,
				'files'         => (object) array(),
				'reviews'       => array(),
			);
			$sid = $item ? $item['current_submission_id'] : 0;
			if ( ReviewRules::STATE_NOT_STARTED !== $row['state'] && isset( $subs[ $sid ] ) ) {
				$sub                   = $subs[ $sid ];
				$card['submission_id'] = $sub['id'];
				$card['submitted_at']  = WorkService::iso( $sub['submitted_at'] );
				$card['revision_no']   = $sub['revision_no'];
				$card['response']      = $sub['response'];
				if ( $chapter && ItemRules::is_activity_key( $key ) ) {
					// Old submissions always display with their own version.
					$card['content_version'] = ContentRepository::is_v3( $this->content->version( $chapter, $sub['content_version_id'] ) ) ? 3 : 2;
					if ( 3 === $card['content_version'] ) {
						$card['content_version_id'] = (int) $sub['content_version_id']; // 0.15.0: drawn with its own questions.
					}
				}
				$card['file']          = $sub['file_id'] > 0 ? FileRepository::public_meta( $sub['file_id'] ) : null;
				$files                 = array();
				foreach ( $sub['slots'] as $slot => $file_id ) {
					$meta = FileRepository::public_meta( $file_id );
					if ( $meta ) {
						$files[ $slot ] = $meta;
					}
				}
				$card['files'] = (object) $files;
			}
			if ( $item && isset( $history[ $item['id'] ] ) ) {
				foreach ( $history[ $item['id'] ] as $review ) {
					$card['reviews'][] = array(
						'id'            => $review['id'],
						'decision'      => $review['decision'],
						'comment'       => $review['comment'],
						'created_at'    => WorkService::iso( $review['created_at'] ),
						'submission_id' => $review['submission_id'],
						'reviewer'      => isset( $reviewer_names[ $review['reviewer_id'] ] ) ? $reviewer_names[ $review['reviewer_id'] ] : '',
						'step'          => $review['step'],
					);
				}
			}
			if ( $steps_on && $item ) {
				$card['steps'] = (object) self::card_steps( $item, isset( $history[ $item['id'] ] ) ? $history[ $item['id'] ] : array(), isset( $replies[ $item['id'] ] ) ? $replies[ $item['id'] ] : array(), $reviewer_names );
			}
			$out[] = $card;
		}
		return $out;
	}

	/**
	 * 0.9.0: each step of a card for the teacher: state, the latest decision on it, the open
	 * question with the learner's replies (question and replies together), and since when it waits.
	 *
	 * @param array   $item     Item row (chapter_rows shape).
	 * @param array[] $reviews  The item's review rows.
	 * @param array[] $replies  The item's replies.
	 * @param array   $names    Reviewer id => name.
	 * @return array<string, array>
	 */
	public static function card_steps( $item, $reviews, $replies, $names = array() ) {
		$item['item_key'] = isset( $item['item_key'] ) ? $item['item_key'] : '';
		$states           = StepRules::states( $item, $reviews, $replies );
		$out              = array();
		foreach ( $states as $step => $state ) {
			$latest = null;
			foreach ( $reviews as $row ) {
				if ( $step === $row['step'] || '' === $row['step'] ) {
					$latest = $row;
				}
			}
			$entry = array(
				'state'    => $state,
				'decision' => $latest ? $latest['decision'] : '',
				'comment'  => $latest ? $latest['comment'] : '',
				'legacy'   => $latest ? '' === $latest['step'] : false,
				'reviewer' => $latest && isset( $names[ $latest['reviewer_id'] ] ) ? $names[ $latest['reviewer_id'] ] : '',
				'at'       => $latest ? WorkService::iso( $latest['created_at'] ) : null,
				'question' => '',
				'replies'  => array(),
				'since'    => $latest ? WorkService::iso( $latest['created_at'] ) : null,
			);
			if ( $latest && StepRules::STORED_CLARIFY === $latest['decision'] ) {
				$entry['question'] = $latest['comment'];
				foreach ( $replies as $reply ) {
					if ( (int) $reply['review_id'] === (int) $latest['id'] && $step === $reply['step'] ) {
						$entry['replies'][] = array(
							'body' => $reply['body'],
							'at'   => WorkService::iso( $reply['created_at'] ),
						);
						$entry['since'] = WorkService::iso( $reply['created_at'] );
					}
				}
			}
			$out[ $step ] = $entry;
		}
		return $out;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return array|null
	 */
	private function checked_chapter( $request ) {
		$id = (int) $request['id'];
		return isset( $this->checked_chapters[ $id ] ) ? $this->checked_chapters[ $id ] : null;
	}

	/**
	 * A whole number >= 0 from the body; adds the field name to $fields when it is not one.
	 *
	 * @param array    $body   Body.
	 * @param string   $name   Field.
	 * @param string[] $fields Errors (by reference).
	 * @return int
	 */
	private function int_field( $body, $name, &$fields ) {
		if ( ! isset( $body[ $name ] ) || ! is_int( $body[ $name ] ) || $body[ $name ] < 0 ) {
			$fields[] = $name;
			return 0;
		}
		return $body[ $name ];
	}

	/**
	 * 409 with the item's current card.
	 *
	 * @param string $code    Error code.
	 * @param string $message Message.
	 * @param array  $item    Item.
	 * @param array  $chapter Chapter.
	 * @return \WP_Error
	 */
	private function refusal( $code, $message, $item, $chapter ) {
		return new \WP_Error(
			$code,
			$message,
			array(
				'status' => 409,
				'card'   => $this->card_for( $item, $chapter ),
				'counts' => $this->item_counts( $chapter, $item['item_key'] ),
			)
		);
	}

	/**
	 * @return \WP_Error
	 */
	private function unauthorised() {
		return new \WP_Error( 'tq_not_logged_in', __( 'Please log in.', 'tangnest-thinking-quest' ), array( 'status' => 401 ) );
	}

	/**
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'tq_not_found', __( 'Not found.', 'tangnest-thinking-quest' ), array( 'status' => 404 ) );
	}

	/**
	 * @return \WP_Error
	 */
	private function not_ready() {
		return new \WP_Error( 'tq_not_ready', __( 'The chapter is being updated. Please try again in a few minutes.', 'tangnest-thinking-quest' ), array( 'status' => 503 ) );
	}
}
