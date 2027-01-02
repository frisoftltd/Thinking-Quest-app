<?php
/**
 * REST API for learner work (0.3.0), namespace tangnest-quest/v1:
 *
 *   GET  /chapters/{id}/work     published content + the learner's own items (or a preview)
 *   PUT  /items/{id}/draft       { response, lock_version }
 *   POST /items/{id}/submit      { response, lock_version, request_id }
 *   POST /items/{id}/withdraw    { submission_id, lock_version }
 *
 * Same rules as Phase 1: guest 401; missing or not yours: the same 404; enrolment checked on
 * every request; Cache-Control: no-store (RestController::no_store covers the namespace).
 * 409 when the version is old (with the saved item) or the item is locked; 422 with field names.
 * 0.4.0: project stages (stage-1 to stage-7) use the same routes. A draft can always be saved;
 * a stage can be submitted only when all three activities are verified (409 tq_project_locked
 * otherwise), and stage 6 only with its final project file (422 "file").
 * Learner text is never logged.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Domain\ActivityV3Rules;
use Tangnest\ThinkingQuest\Domain\ActivityV3Validator;
use Tangnest\ThinkingQuest\Domain\ActivityVersion;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\ProjectRules;
use Tangnest\ThinkingQuest\Domain\ResponseValidator;
use Tangnest\ThinkingQuest\Domain\StageValidator;
use Tangnest\ThinkingQuest\Domain\StepRules;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Data\ReplyRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WorkController {

	/** @var ChapterRepository */
	private $chapters;

	/** @var ContentRepository */
	private $content;

	/** @var ItemRepository */
	private $items;

	/** @var AccessService */
	private $access;

	/** @var WorkService */
	private $work;

	/** @var ResponseValidator */
	private $validator;

	/** @var StageValidator */
	private $stages;

	/** @var array<int, array> Items checked in this request: id => array( item, chapter ). */
	private $checked = array();

	/** @var ActivityV3Validator 0.6.0 */
	private $v3;

	/** @var array|null Chapter of the checked item (0.6.0: item versions). */
	private $chapter = null;

	public function __construct( ChapterRepository $chapters, ContentRepository $content, ItemRepository $items, AccessService $access, WorkService $work ) {
		$this->chapters  = $chapters;
		$this->content   = $content;
		$this->items     = $items;
		$this->access    = $access;
		$this->work      = $work;
		$this->validator = new ResponseValidator();
		$this->stages    = new StageValidator();
		$this->v3        = new ActivityV3Validator();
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
			'/chapters/(?P<id>\d+)/work',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_work' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);

		// Body fields are checked by the callbacks (422 with field names), not by WP's schema.
		register_rest_route(
			$ns,
			'/items/(?P<id>\d+)/draft',
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'put_draft' ),
				'permission_callback' => array( $this, 'item_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/items/(?P<id>\d+)/submit',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'post_submit' ),
				'permission_callback' => array( $this, 'item_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		// 0.9.0: the learner's answer to a teacher's question on one step.
		register_rest_route(
			$ns,
			'/items/(?P<id>\d+)/reply',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'post_reply' ),
				'permission_callback' => array( $this, 'item_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/items/(?P<id>\d+)/withdraw',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'post_withdraw' ),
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
		if ( ! Migrator::work_ready() ) {
			return $this->not_ready();
		}
		$chapter = $this->chapters->find( (int) $request['id'] );
		if ( ! $chapter || ! $this->access->can_view_chapter( $chapter ) ) {
			return $this->not_found();
		}
		return true;
	}

	/**
	 * Only the enrolled owner; everything else is the same 404.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function item_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		if ( ! Migrator::work_ready() ) {
			return $this->not_ready(); // The items table may not exist yet.
		}
		$id   = (int) $request['id'];
		$item = $this->items->find( $id );
		if ( ! $item || (int) $item['user_id'] !== (int) get_current_user_id() ) {
			return $this->not_found();
		}
		$chapter = $this->chapters->find( (int) $item['chapter_id'] );
		if ( ! $chapter || ! $this->access->can_work_on_item( $item, $chapter ) ) {
			return $this->not_found();
		}
		$this->checked[ $id ] = array( $item, $chapter );
		return true;
	}

	/* ---------------- Callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_work( $request ) {
		$chapter = $this->chapters->find( (int) $request['id'] );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		$subject = $this->access->subject_for_chapter( $chapter );
		$context = $this->work->context( $chapter, $subject );
		$preview = WorkService::MODE_PREVIEW === $context['mode'];

		$items = array();
		foreach ( $context['items'] as $item ) {
			$items[] = $this->work->describe( $item, $chapter, $context['items'] );
		}
		$v3 = $context['activity_version'];

		return new \WP_REST_Response(
			array(
				'chapter_id'         => $chapter['id'],
				'user_id'            => (int) get_current_user_id(),
				'preview'            => $preview,
				'content_version_id' => $context['version'] ? $context['version']['id'] : 0,
				'content'            => $context['version'] ? $context['version']['content'] : null,
				'items'              => $items,
				'project'            => WorkService::project_summary( $context['items'] ),
				// 0.6.0: the redesigned activities (version 3), for items that use it.
				'activity_version_id' => $v3 ? $v3['id'] : 0,
				'activity_content'    => $v3 ? $v3['content'] : null,
				// 0.15.0: older version 3-shape versions (version 3 after version 4 came), by id.
				'activity_versions'   => (object) ( $v3 ? $this->content->other_activity_versions( $chapter, $v3['id'] ) : array() ),
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function put_draft( $request ) {
		list( $item, $chapter ) = $this->checked_item( $request );
		if ( ! $item ) {
			return $this->not_found();
		}
		$info = $this->work->item_version( $chapter, $item );
		if ( $this->work->locked_by( $item ) ) {
			return $this->activity_locked( $item );
		}
		$body   = $this->body( $request );
		$fields = array();
		$lock   = $this->int_field( $body, 'lock_version', $fields );
		$check  = $this->check( $item, isset( $body['response'] ) ? $body['response'] : null, ResponseValidator::MODE_DRAFT, $info );
		if ( ! array_key_exists( 'response', $body ) ) {
			$fields[] = 'response';
		} elseif ( ! $check['valid'] ) {
			$fields = array_merge( $fields, $this->prefixed( $check['fields'] ) );
		}
		if ( $fields ) {
			return $this->invalid( $fields );
		}
		if ( ! ItemRules::allows( $item['status'], ItemRules::ACTION_SAVE ) ) {
			return $this->locked( $item );
		}
		if ( StepService::active() && ItemRules::is_stage_key( $item['item_key'] ) && ! $this->project_open( $item ) ) {
			return $this->project_locked( $item, 423 ); // 0.9.0: no stage drafts while the project is locked.
		}
		$check['value'] = $this->keep_closed_steps( $item, $info, $check['value'] );
		$check['value'] = $this->keep_turns( $item, $info, $check['value'] ); // 0.15.0
		if ( ! $this->items->save_draft( $item['id'], $item['user_id'], $lock, ContentRepository::encode( $check['value'] ), $this->pin( $item, $info ) ) ) {
			return $this->refused( $item['id'], ItemRules::ACTION_SAVE );
		}
		return $this->item_response( $item['id'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_submit( $request ) {
		list( $item, $chapter ) = $this->checked_item( $request );
		if ( ! $item ) {
			return $this->not_found();
		}
		$body       = $this->body( $request );
		$fields     = array();
		$lock       = $this->int_field( $body, 'lock_version', $fields );
		$request_id = isset( $body['request_id'] ) && is_string( $body['request_id'] ) ? $body['request_id'] : '';
		if ( 1 !== preg_match( '/^[A-Za-z0-9-]{8,64}$/', $request_id ) ) {
			$fields[] = 'request_id';
		}

		// The same request again: the first result, nothing new.
		if ( '' !== $request_id && ! in_array( 'request_id', $fields, true ) ) {
			$first = $this->items->submission_by_request( $item['id'], $request_id );
			if ( $first ) {
				return $this->item_response( $item['id'], $first );
			}
		}

		$info = $this->work->item_version( $chapter, $item );
		if ( $this->work->locked_by( $item ) ) {
			return $this->activity_locked( $item );
		}
		$check = $this->check( $item, isset( $body['response'] ) ? $body['response'] : null, ResponseValidator::MODE_SUBMIT, $info );
		if ( ! array_key_exists( 'response', $body ) ) {
			$fields[] = 'response';
		} elseif ( ! $check['valid'] ) {
			$fields = array_merge( $fields, $this->prefixed( $check['fields'] ) );
		}
		if ( ProjectRules::file_required( $item['item_key'] ) && $item['file_id'] <= 0 ) {
			$fields[] = 'file'; // Stage 6: the final project file comes first.
		}
		if ( $fields ) {
			return $this->invalid( $fields );
		}
		if ( ! ItemRules::allows( $item['status'], ItemRules::ACTION_SUBMIT ) ) {
			return $this->locked( $item );
		}
		$slots = array();
		if ( ItemRules::is_stage_key( $item['item_key'] ) ) {
			// Checked here on every submit, never trusted from the browser.
			$mine = $this->items->for_learner( $item['course_id'], $item['user_id'], $item['chapter_id'] );
			if ( ! ProjectRules::unlocked( ProjectRules::statuses( $mine ) ) ) {
				return $this->project_locked( $item );
			}
			$slots = ProjectRules::slots_in( $check['value'] );
		}
		$check['value'] = $this->keep_closed_steps( $item, $info, $check['value'] ); // 0.9.0 (D)
		$check['value'] = $this->keep_turns( $item, $info, $check['value'] ); // 0.15.0

		// 0.6.0: the submission stores the item's own version (version 3 or the old one).
		$result = $this->items->submit( $item['id'], $item['user_id'], $lock, ContentRepository::encode( $check['value'] ), $request_id, (int) $info['id'], $slots, $this->pin( $item, $info ) > 0 );

		if ( ItemRepository::SUBMIT_OK === $result || ItemRepository::SUBMIT_DUPLICATE === $result ) {
			return $this->item_response( $item['id'], $this->items->submission_by_request( $item['id'], $request_id ) );
		}
		if ( ItemRepository::SUBMIT_CONFLICT === $result ) {
			// A parallel call with the same request id may have won.
			$first = $this->items->submission_by_request( $item['id'], $request_id );
			if ( $first ) {
				return $this->item_response( $item['id'], $first );
			}
			return $this->refused( $item['id'], ItemRules::ACTION_SUBMIT );
		}
		return $this->server_error();
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_withdraw( $request ) {
		list( $item ) = $this->checked_item( $request );
		if ( ! $item ) {
			return $this->not_found();
		}
		$body          = $this->body( $request );
		$fields        = array();
		$lock          = $this->int_field( $body, 'lock_version', $fields );
		$submission_id = $this->int_field( $body, 'submission_id', $fields );
		if ( $fields ) {
			return $this->invalid( $fields );
		}
		if ( ! ItemRules::allows( $item['status'], ItemRules::ACTION_WITHDRAW ) ) {
			return $this->locked( $item );
		}
		if ( StepService::active() ) {
			$data = StepService::load( array( $item['id'] ) );
			if ( ! StepRules::can_withdraw( $item, isset( $data['reviews'][ $item['id'] ] ) ? $data['reviews'][ $item['id'] ] : array() ) ) {
				return $this->locked( $item ); // 0.9.0 (E): the teacher has started reviewing it.
			}
		}
		if ( ! $this->items->withdraw( $item['id'], $item['user_id'], $lock, $submission_id ) ) {
			return $this->refused( $item['id'], ItemRules::ACTION_WITHDRAW );
		}
		return $this->item_response( $item['id'] );
	}

	/**
	 * 0.9.0: a reply to the teacher's open question on one step. Plain text, at most 2000
	 * characters; several replies are fine while the question is open. Not a resubmission.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_reply( $request ) {
		list( $item ) = $this->checked_item( $request );
		if ( ! $item ) {
			return $this->not_found();
		}
		if ( ! StepService::active() ) {
			return $this->not_found();
		}
		$body       = $this->body( $request );
		$fields     = array();
		$step       = isset( $body['step'] ) ? $body['step'] : null;
		$text       = StepRules::clean_reply( isset( $body['body'] ) ? $body['body'] : null );
		$request_id = isset( $body['request_id'] ) && is_string( $body['request_id'] ) ? $body['request_id'] : '';
		if ( ! StepRules::is_step( $item['item_key'], $step ) ) {
			$fields[] = 'step';
		}
		if ( '' === $text ) {
			$fields[] = 'body';
		}
		if ( 1 !== preg_match( '/^[A-Za-z0-9-]{8,64}$/', $request_id ) ) {
			$fields[] = 'request_id';
		}
		if ( $fields ) {
			return $this->invalid( $fields );
		}
		$data   = StepService::load( array( $item['id'] ) );
		$steps  = StepService::learner_steps( $item, $data );
		$replies = new ReplyRepository();
		$review = isset( $steps[ $step ]['review_id'] ) ? (int) $steps[ $step ]['review_id'] : 0;
		if ( ! isset( $steps[ $step ] ) || ! StepRules::can_reply( $steps[ $step ]['state'] ) || $review <= 0 ) {
			return new \WP_Error(
				'tq_no_question',
				__( 'There is no question from your teacher on this step now.', 'tangnest-thinking-quest' ),
				array(
					'status' => 409,
					'item'   => $this->describe( $item ),
				)
			);
		}
		$id = $replies->add( $item['id'], $review, $step, (int) get_current_user_id(), $text, $request_id );
		if ( $id <= 0 ) {
			return $this->server_error();
		}
		// Ids only: never the reply text.
		( new AuditLog() )->log(
			(int) get_current_user_id(),
			'step_reply',
			'item',
			$item['id'],
			$step,
			array(
				'reply_id'  => $id,
				'review_id' => $review,
			)
		);
		return $this->item_response( $item['id'] );
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * 0.9.0 (D): while an activity is sent back for some steps, the other steps keep the values of
	 * the last submission (a verified step can never change). Setting off: unchanged (0.7.1).
	 *
	 * @param array      $item  Item.
	 * @param array|null $info  item_version() result.
	 * @param array      $value Validated response.
	 * @return array
	 */
	private function keep_closed_steps( $item, $info, $value ) {
		if ( ! StepService::active() || ! ItemRules::is_activity_key( $item['item_key'] ) || ItemRules::STATUS_REVISION !== $item['status'] || (int) $item['current_submission_id'] <= 0 ) {
			return $value;
		}
		if ( ! $info || empty( $info['v3'] ) || empty( $info['activity']['flow'] ) ) {
			return $value;
		}
		$data   = StepService::load( array( $item['id'] ) );
		$open   = StepRules::open_steps( StepService::states( $item, $data ) );
		$subs   = ( new ReviewRepository() )->submissions( array( (int) $item['current_submission_id'] ) );
		$before = isset( $subs[ (int) $item['current_submission_id'] ]['response'] ) ? $subs[ (int) $item['current_submission_id'] ]['response'] : null;
		return StepRules::merge( (string) $info['activity']['flow'], $value, $before, $open );
	}

	/**
	 * 0.15.0: Activity 2 keeps its stored manual match (a new one is ignored) and, once an
	 * observation is saved, its filled predictions and reasons, unless the teacher asked for
	 * changes on the Predict step. A save that tries to change a locked value keeps the stored
	 * value; the other changes are saved.
	 *
	 * @param array      $item  Item.
	 * @param array|null $info  item_version() result.
	 * @param array      $value Validated response.
	 * @return array
	 */
	private function keep_turns( $item, $info, $value ) {
		if ( ! ItemRules::is_activity_key( $item['item_key'] ) || ! $info || empty( $info['v3'] ) || empty( $info['activity']['flow'] ) || ActivityV3Validator::FLOW_TURNS !== $info['activity']['flow'] ) {
			return $value;
		}
		$stored = ActivityVersion::is_v3_draft( $item['draft'] ) ? $item['draft'] : null;
		$open   = false;
		if ( ItemRules::STATUS_REVISION === $item['status'] ) {
			$open = true; // Sent back as a whole (no step reviews).
			if ( StepService::active() ) {
				$states = StepService::states( $item, StepService::load( array( $item['id'] ) ) );
				$open   = isset( $states[ StepRules::PREDICT ] ) && StepRules::S_REVISE === $states[ StepRules::PREDICT ];
			}
		}
		return ActivityV3Rules::keep_turns( $value, $stored, $open );
	}

	/**
	 * @param array $item Item.
	 * @return bool
	 */
	private function project_open( $item ) {
		$mine = $this->items->for_learner( $item['course_id'], $item['user_id'], $item['chapter_id'] );
		return ProjectRules::unlocked( ProjectRules::statuses( $mine ) );
	}

	/**
	 * Validates a response with the rules of the item's kind (activity or project stage).
	 *
	 * @param array  $item     Item.
	 * @param mixed  $response Decoded JSON.
	 * @param string $mode     ResponseValidator mode.
	 * @return array{valid: bool, fields: string[], value: array}
	 */
	private function check( $item, $response, $mode, $info = null ) {
		if ( ItemRules::is_stage_key( $item['item_key'] ) ) {
			return $this->stages->validate( $response, $item['item_key'], $mode );
		}
		if ( $info && $info['v3'] && $info['activity'] ) {
			$labels = isset( $info['version']['content']['labels'] ) ? $info['version']['content']['labels'] : array();
			return $this->v3->validate( $response, $info['activity'], $labels, ResponseValidator::MODE_SUBMIT === $mode ? ActivityV3Validator::MODE_SUBMIT : ActivityV3Validator::MODE_DRAFT );
		}
		return $this->validator->validate( $response, $mode );
	}

	/**
	 * The version to pin in the same UPDATE as a save or submit (0.6.0): activities only, from
	 * schema 11.
	 *
	 * @param array $item Item.
	 * @param array $info item_version() result.
	 * @return int 0 = do not pin.
	 */
	private function pin( $item, $info ) {
		if ( ! Migrator::activities_v3_ready() || ! ItemRules::is_activity_key( $item['item_key'] ) ) {
			return 0;
		}
		return (int) $info['id'];
	}

	/**
	 * 0.6.0: the previous activity must be submitted first.
	 *
	 * @param array $item Item.
	 * @return \WP_Error
	 */
	private function activity_locked( $item ) {
		return new \WP_Error(
			'tq_activity_locked',
			__( 'Submit the previous activity first.', 'tangnest-thinking-quest' ),
			array(
				'status' => 409,
				'item'   => $this->describe( $item ),
			)
		);
	}

	/**
	 * @param array $item Item.
	 * @return array
	 */
	private function describe( $item ) {
		if ( $this->chapter ) {
			return $this->work->describe( $item, $this->chapter );
		}
		return WorkService::public_item( $item );
	}

	/**
	 * A stage was submitted before all three activities were verified.
	 *
	 * @param array $item Item.
	 * @return \WP_Error
	 */
	private function project_locked( $item, $status = 409 ) {
		return new \WP_Error(
			'tq_project_locked',
			__( 'Your teacher needs to verify all three activities before you can submit project stages.', 'tangnest-thinking-quest' ),
			array(
				'status' => (int) $status,
				'item'   => $this->describe( $item ),
			)
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return array array( item|null, chapter|null )
	 */
	private function checked_item( $request ) {
		$id = (int) $request['id'];
		if ( isset( $this->checked[ $id ] ) ) {
			$this->chapter = $this->checked[ $id ][1];
			return $this->checked[ $id ];
		}
		return array( null, null );
	}

	/**
	 * JSON body as an array (empty when there is none).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	private function body( $request ) {
		$json = $request->get_json_params();
		return is_array( $json ) ? $json : array();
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
	 * @param string[] $fields Validator field names.
	 * @return string[] "response.answers.0", ...
	 */
	private function prefixed( $fields ) {
		return array_map(
			function ( $field ) {
				return 'response' === $field ? 'response' : 'response.' . $field;
			},
			$fields
		);
	}

	/**
	 * @param int        $id         Item id.
	 * @param array|null $submission Submission (no text) to include.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function item_response( $id, $submission = null ) {
		$item = $this->items->find( $id );
		if ( ! $item ) {
			return $this->not_found();
		}
		$data = array( 'item' => $this->describe( $item ) );
		if ( $submission ) {
			$data['submission'] = array(
				'id'           => $submission['id'],
				'revision_no'  => $submission['revision_no'],
				'submitted_at' => WorkService::iso( $submission['submitted_at'] ),
			);
		}
		return new \WP_REST_Response( $data, 200 );
	}

	/**
	 * The update matched no row: the action is no longer allowed (locked), or it still is and
	 * the version was old (changed in another tab or device).
	 *
	 * @param int    $id     Item id.
	 * @param string $action ItemRules action that was refused.
	 * @return \WP_Error
	 */
	private function refused( $id, $action ) {
		$item = $this->items->find( $id );
		if ( ! $item ) {
			return $this->not_found();
		}
		if ( ! ItemRules::allows( $item['status'], $action ) ) {
			return $this->locked( $item );
		}
		return new \WP_Error(
			'tq_conflict',
			__( 'This activity was changed in another tab or on another device.', 'tangnest-thinking-quest' ),
			array(
				'status' => 409,
				'item'   => $this->describe( $item ),
			)
		);
	}

	/**
	 * @param array $item Item.
	 * @return \WP_Error
	 */
	private function locked( $item ) {
		return new \WP_Error(
			'tq_locked',
			__( 'This activity cannot be changed now.', 'tangnest-thinking-quest' ),
			array(
				'status' => 409,
				'item'   => $this->describe( $item ),
			)
		);
	}

	/**
	 * @param string[] $fields Field names.
	 * @return \WP_Error
	 */
	private function invalid( $fields ) {
		return new \WP_Error(
			'tq_invalid',
			__( 'Some fields are missing or not valid.', 'tangnest-thinking-quest' ),
			array(
				'status' => 422,
				'fields' => array_values( array_unique( $fields ) ),
			)
		);
	}

	/**
	 * @return \WP_Error
	 */
	private function server_error() {
		return new \WP_Error( 'tq_not_saved', __( 'The activity could not be saved. Please try again.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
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
	 * 0.3.1: migrations 1-6 have not finished.
	 *
	 * @return \WP_Error
	 */
	private function not_ready() {
		return new \WP_Error( 'tq_not_ready', __( 'The chapter is being updated. Please try again in a few minutes.', 'tangnest-thinking-quest' ), array( 'status' => 503 ) );
	}
}
