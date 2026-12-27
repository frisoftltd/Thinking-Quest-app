<?php
/**
 * 0.7.0: PUT chapters/{id}/position stores the learner's last place ("Continue where I left off").
 *
 * Only the enrolled learner, for their own progress record, on a published and mapped chapter;
 * never in staff preview. The body is checked by ResumeRules (allow-list): kind, key, step and
 * field id only, never text. Below schema 12 the route answers 503. The browser ignores every
 * failure, so a failed save never blocks the learner or shows an error over their work.
 *
 * 0.8.0: optional prediction and trial for the Activity 2 ("turns") steps (ResumeRules::turn()),
 * 409 tq_activity_locked for an activity that waits for the previous one, and from schema 13 a
 * separate place per activity and stage in tq_places (Home and Tool Vault only update tq_progress).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\PlaceRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Domain\ResumeRules;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PositionController {

	/** Largest body accepted, in bytes (a place is a few short values). */
	const MAX_BODY = 1024;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ProgressRepository */
	private $progress;

	/** @var AccessService */
	private $access;

	/** @var WorkService */
	private $work;

	/** @var PlaceRepository 0.8.0 */
	private $places;

	public function __construct( ChapterRepository $chapters, ProgressRepository $progress, AccessService $access, WorkService $work, ?PlaceRepository $places = null ) {
		$this->chapters = $chapters;
		$this->progress = $progress;
		$this->access   = $access;
		$this->work     = $work;
		$this->places   = $places ? $places : new PlaceRepository();
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		register_rest_route(
			RestController::NAMESPACE_V1,
			'/chapters/(?P<id>\d+)/position',
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'put_position' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'id' => array(
						'type'              => 'integer',
						'minimum'           => 1,
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'tq_not_logged_in', __( 'Please log in.', 'tangnest-thinking-quest' ), array( 'status' => 401 ) );
		}
		if ( ! Migrator::workspace_ready() ) {
			return new \WP_Error( 'tq_not_ready', __( 'The chapter is being updated. Please try again in a few minutes.', 'tangnest-thinking-quest' ), array( 'status' => 503 ) );
		}
		$chapter = $this->chapters->find( (int) $request['id'] );
		if ( ! $chapter || ! $this->access->can_view_chapter( $chapter ) ) {
			return $this->not_found();
		}
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function put_position( $request ) {
		$chapter = $this->chapters->find( (int) $request['id'] );
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) ) {
			return $this->not_found();
		}
		if ( strlen( (string) $request->get_body() ) > self::MAX_BODY ) {
			return $this->invalid();
		}
		$subject = $this->access->subject_for_chapter( $chapter );
		$context = $this->work->context( $chapter, $subject );
		$preview = WorkService::MODE_PREVIEW === $context['mode'];
		$record  = $preview ? null : $this->progress->find_for( (int) $chapter['tutor_course_id'], $subject->user_id, (int) $chapter['id'] );
		if ( ! $record || ! $this->access->can_save_position( $chapter, $record, $preview ) ) {
			return $this->not_found(); // Staff preview and anyone but the owner: nothing is saved.
		}

		$raw   = $request->get_json_params();
		$place = ResumeRules::clean( $raw, array_keys( $context['items'] ) );
		if ( ! $place ) {
			return $this->invalid();
		}
		$item    = ( '' !== $place['key'] && isset( $context['items'][ $place['key'] ] ) ) ? $context['items'][ $place['key'] ] : null;
		$version = $item ? (int) $item['content_version_id'] : 0;

		// 0.8.0: Activity 2 prediction page and trial tab, checked against the item's own activity.
		$trials = 0;
		if ( $item && ResumeRules::KIND_ACTIVITY === $place['kind'] ) {
			$info     = $this->work->item_version( $chapter, $item );
			$activity = is_array( $info['activity'] ) ? $info['activity'] : array();
			if ( isset( $activity['flow'] ) && 'turns' === $activity['flow'] && isset( $activity['trials'] ) && is_array( $activity['trials'] ) ) {
				$trials = count( $activity['trials'] );
			}
		}
		$turn = ResumeRules::turn( $raw, $place, $trials );
		if ( null === $turn ) {
			return $this->invalid();
		}
		// 0.8.0: a locked activity is refused before anything is saved (activities stay sequential).
		if ( $item && ResumeRules::KIND_ACTIVITY === $place['kind'] ) {
			$locked = $this->work->locked_by( $item, $context['items'] );
			if ( $locked > 0 ) {
				return new \WP_Error( 'tq_activity_locked', __( 'Submit the previous activity first.', 'tangnest-thinking-quest' ), array( 'status' => 409, 'locked_by' => (int) $locked ) );
			}
		}

		if ( ! $this->progress->save_position( (int) $record['id'], $place, $version ) ) {
			return new \WP_Error( 'tq_db_error', __( 'Not saved.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
		}
		// 0.8.0: each activity and stage keeps its own place (Home and Tool Vault do not).
		if ( $item && Migrator::places_ready() && ( ResumeRules::KIND_ACTIVITY === $place['kind'] || ResumeRules::KIND_STAGE === $place['kind'] ) ) {
			$this->places->save( (int) $chapter['tutor_course_id'], $subject->user_id, (int) $chapter['id'], $place, $turn, $version );
		}
		return new \WP_REST_Response( array( 'saved' => true ), 200 );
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
	private function invalid() {
		return new \WP_Error( 'tq_invalid_position', __( 'This place cannot be saved.', 'tangnest-thinking-quest' ), array( 'status' => 400 ) );
	}
}
