<?php
/**
 * 0.12.0: thinking badges and the My learners roster.
 *
 *   GET  /chapters/{id}/badges        teacher grid: learners x five badges, verified evidence
 *   GET  /chapters/{id}/learners      teacher roster (My learners)
 *   POST /learners/{id}/awards        { chapter_id, badge, independence, evidence_key,
 *                                       explanation, request_id }  (same request id or an active
 *                                       award of the same badge: the existing award, 200)
 *   POST /awards/{id}/revoke          { reason }
 *   GET  /me/badges?chapter_id=       the learner's own badges and history
 *   POST /me/badges/seen              { ids: [] }  (own awards only)
 *
 * Cookie auth with the wp_rest nonce. Guest 401. Setting off 404. Schema below 17: 503. Teacher
 * routes for someone who may not review the chapter or learner: 403. Texts are plain (tags
 * removed) and limits are checked here. Learner replies never carry criteria or evidence.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Domain\BadgeRules;
use Tangnest\ThinkingQuest\Domain\BadgeService;
use Tangnest\ThinkingQuest\Domain\NotificationRules;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BadgeController {

	/** @var BadgeService */
	private $badges;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array> */
	private $checked = array();

	public function __construct( BadgeService $badges, AuditLog $audit ) {
		$this->badges = $badges;
		$this->audit  = $audit;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		$ns     = RestController::NAMESPACE_V1;
		$id     = array(
			'id' => array(
				'type'              => 'integer',
				'minimum'           => 1,
				'required'          => true,
				'sanitize_callback' => 'absint',
			),
		);
		$routes = array(
			array( '/chapters/(?P<id>\d+)/badges', 'GET', 'get_grid', 'teacher_permission', $id ),
			array( '/chapters/(?P<id>\d+)/learners', 'GET', 'get_roster', 'teacher_permission', $id ),
			array( '/learners/(?P<id>\d+)/awards', 'POST', 'post_award', 'me_permission', $id ),
			array( '/awards/(?P<id>\d+)/revoke', 'POST', 'post_revoke', 'me_permission', $id ),
			array( '/me/badges', 'GET', 'get_mine', 'me_permission', array() ),
			array( '/me/badges/seen', 'POST', 'post_seen', 'me_permission', array() ),
		);
		foreach ( $routes as $r ) {
			register_rest_route(
				$ns,
				$r[0],
				array(
					'methods'             => $r[1],
					'callback'            => array( $this, $r[2] ),
					'permission_callback' => array( $this, $r[3] ),
					'args'                => $r[4],
				)
			);
		}
	}

	/* ---------------- Permission callbacks ---------------- */

	/**
	 * @return \WP_Error|null Null = go on.
	 */
	private function gate() {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'tq_not_logged_in', __( 'Please log in.', 'tangnest-thinking-quest' ), array( 'status' => 401 ) );
		}
		if ( ! Settings::home_dashboard() ) {
			return $this->not_found();
		}
		if ( ! Migrator::badges_ready() ) {
			return new \WP_Error( 'tq_not_ready', __( 'The chapter is being updated. Please try again in a few minutes.', 'tangnest-thinking-quest' ), array( 'status' => 503 ) );
		}
		return null;
	}

	/**
	 * @return true|\WP_Error
	 */
	public function me_permission() {
		$gate = $this->gate();
		return null !== $gate ? $gate : true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function teacher_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		$chapter = $this->badges->chapter( (int) $request['id'] );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		if ( ! $this->badges->can_teach( $chapter, true ) ) {
			return $this->forbidden();
		}
		$this->checked[ (int) $chapter['id'] ] = $chapter;
		return true;
	}

	/* ---------------- Callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_grid( $request ) {
		$id = (int) $request['id'];
		if ( ! isset( $this->checked[ $id ] ) ) {
			return $this->forbidden();
		}
		return new \WP_REST_Response( $this->badges->grid( $this->checked[ $id ] ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_roster( $request ) {
		$id = (int) $request['id'];
		if ( ! isset( $this->checked[ $id ] ) ) {
			return $this->forbidden();
		}
		return new \WP_REST_Response( $this->badges->roster( $this->checked[ $id ] ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_award( $request ) {
		$body = $this->body( $request );
		$raw  = isset( $body['explanation'] ) && is_string( $body['explanation'] ) ? wp_kses( $body['explanation'], array() ) : '';
		$text = BadgeRules::clean( $raw );
		if ( BadgeRules::length( $text ) > BadgeRules::EXPLAIN_MAX ) {
			/* translators: %d: characters. */
			return $this->invalid( array( 'explanation' ), sprintf( __( 'The explanation is too long. Keep it under %d characters.', 'tangnest-thinking-quest' ), BadgeRules::EXPLAIN_MAX ) );
		}
		$in     = array(
			'chapter_id'   => isset( $body['chapter_id'] ) && is_numeric( $body['chapter_id'] ) ? (int) $body['chapter_id'] : 0,
			'badge'        => isset( $body['badge'] ) && is_string( $body['badge'] ) ? $body['badge'] : '',
			'independence' => isset( $body['independence'] ) && is_string( $body['independence'] ) ? $body['independence'] : '',
			'evidence_key' => isset( $body['evidence_key'] ) && is_string( $body['evidence_key'] ) ? $body['evidence_key'] : '',
			'explanation'  => $text,
			'request_id'   => isset( $body['request_id'] ) && is_string( $body['request_id'] ) ? $body['request_id'] : '',
		);
		$result = $this->badges->award( (int) $request['id'], $in );
		if ( ! isset( $result['award'] ) ) {
			if ( 422 === $result['status'] || 400 === $result['status'] ) {
				return $this->invalid( isset( $result['fields'] ) ? $result['fields'] : array(), __( 'Some fields are missing or not valid.', 'tangnest-thinking-quest' ) );
			}
			return $this->status_error( $result['status'] );
		}
		if ( ! empty( $result['created'] ) ) {
			// Ids only: never the explanation.
			$this->audit->log( (int) get_current_user_id(), 'badge_awarded', 'award', (int) $result['award']['id'], null, array( 'badge' => $result['award']['badge'], 'learner_id' => (int) $request['id'], 'chapter_id' => $in['chapter_id'] ) );
		}
		return new \WP_REST_Response(
			array(
				'award'   => $result['award'],
				'created' => ! empty( $result['created'] ),
			),
			$result['status']
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_revoke( $request ) {
		$body   = $this->body( $request );
		$raw    = isset( $body['reason'] ) && is_string( $body['reason'] ) ? wp_kses( $body['reason'], array() ) : '';
		$reason = BadgeRules::clean( $raw );
		$result = $this->badges->revoke( (int) $request['id'], $reason );
		if ( 200 !== $result['status'] ) {
			if ( 422 === $result['status'] ) {
				/* translators: %d: characters. */
				return $this->invalid( array( 'reason' ), sprintf( __( 'Write a reason (at most %d characters).', 'tangnest-thinking-quest' ), BadgeRules::REASON_MAX ) );
			}
			if ( 409 === $result['status'] ) {
				return new \WP_Error( 'tq_conflict', __( 'This badge was already revoked.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
			}
			return $this->status_error( $result['status'] );
		}
		$this->audit->log( (int) get_current_user_id(), 'badge_revoked', 'award', (int) $request['id'], null, array( 'badge' => (string) $result['award']['badge'], 'learner_id' => (int) $result['award']['learner_id'] ) );
		return new \WP_REST_Response( array( 'revoked' => (int) $request['id'] ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_mine( $request ) {
		$chapter = $this->badges->chapter( (int) $request->get_param( 'chapter_id' ) );
		return new \WP_REST_Response( $this->badges->mine( $chapter ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function post_seen( $request ) {
		$body = $this->body( $request );
		$ids  = NotificationRules::ids( isset( $body['ids'] ) ? $body['ids'] : null );
		return new \WP_REST_Response( array( 'seen' => $this->badges->mark_seen( $ids ) ), 200 );
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return array
	 */
	private function body( $request ) {
		$body = $request->get_json_params();
		return is_array( $body ) ? $body : array();
	}

	/**
	 * @param string[] $fields  Fields.
	 * @param string   $message Message.
	 * @return \WP_Error
	 */
	private function invalid( $fields, $message ) {
		return new \WP_Error( 'tq_invalid', $message, array( 'status' => 400, 'fields' => array_values( (array) $fields ) ) );
	}

	/**
	 * @param int $status Status.
	 * @return \WP_Error
	 */
	private function status_error( $status ) {
		if ( 403 === $status ) {
			return $this->forbidden();
		}
		if ( 404 === $status ) {
			return $this->not_found();
		}
		return new \WP_Error( 'tq_failed', __( 'Something went wrong. Please try again.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
	}

	/**
	 * @return \WP_Error
	 */
	private function forbidden() {
		return new \WP_Error( 'tq_forbidden', __( 'You cannot open this.', 'tangnest-thinking-quest' ), array( 'status' => 403 ) );
	}

	/**
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'tq_not_found', __( 'Not found.', 'tangnest-thinking-quest' ), array( 'status' => 404 ) );
	}
}
