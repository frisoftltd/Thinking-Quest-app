<?php
/**
 * 0.13.0: the chapter examination.
 *
 *   GET  /me/exam?chapter_id=                    the learner's examination page (own attempts)
 *   POST /me/exam/begin                          { chapter_id, request_id } (an open attempt is
 *                                                returned as it is: 200; new: 201; locked: 403)
 *   GET  /me/exam/attempts/{id}                  one own attempt, read-only
 *   PUT  /me/exam/attempts/{id}/answers          { answers: { slot: value } }  (draft only: 409)
 *   POST /me/exam/attempts/{id}/submit           (unanswered: 422 with the slots; twice: 409)
 *   GET  /chapters/{id}/exams                    teacher list
 *   GET  /chapters/{id}/exams/learners/{learner} a learner's attempts (teacher)
 *   GET  /exam-attempts/{id}                     marking screen (reviewers of the learner only)
 *   POST /exam-attempts/{id}/marks               { written: { slot: { marks: [0..5 x3],
 *                                                comment } }, release: bool }
 *
 * Cookie auth with the wp_rest nonce. Guest 401. Setting off 404. Schema below 18: 503. Learner
 * replies never carry the correct option, its explanation, the criteria or the model answer.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Domain\ExamService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExamController {

	/** @var ExamService */
	private $exam;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array> */
	private $checked = array();

	public function __construct( ExamService $exam, AuditLog $audit ) {
		$this->exam  = $exam;
		$this->audit = $audit;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		$ns     = RestController::NAMESPACE_V1;
		$int    = array(
			'type'              => 'integer',
			'minimum'           => 1,
			'required'          => true,
			'sanitize_callback' => 'absint',
		);
		$id     = array( 'id' => $int );
		$routes = array(
			array( '/me/exam', 'GET', 'get_mine', 'me_permission', array() ),
			array( '/me/exam/begin', 'POST', 'post_begin', 'me_permission', array() ),
			array( '/me/exam/attempts/(?P<id>\d+)', 'GET', 'get_attempt', 'me_permission', $id ),
			array( '/me/exam/attempts/(?P<id>\d+)/answers', 'PUT', 'put_answers', 'me_permission', $id ),
			array( '/me/exam/attempts/(?P<id>\d+)/submit', 'POST', 'post_submit', 'me_permission', $id ),
			array( '/chapters/(?P<id>\d+)/exams', 'GET', 'get_list', 'teacher_permission', $id ),
			array( '/chapters/(?P<id>\d+)/exams/learners/(?P<learner>\d+)', 'GET', 'get_learner', 'teacher_permission', array( 'id' => $int, 'learner' => $int ) ),
			array( '/exam-attempts/(?P<id>\d+)', 'GET', 'get_marking', 'me_permission', $id ),
			array( '/exam-attempts/(?P<id>\d+)/marks', 'POST', 'post_marks', 'me_permission', $id ),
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
		if ( ! Migrator::exam_ready() ) {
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
		$chapter = $this->exam->chapter( (int) $request['id'] );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		if ( ! $this->exam->can_teach( $chapter, true ) ) {
			return $this->forbidden();
		}
		$this->checked[ (int) $chapter['id'] ] = $chapter;
		return true;
	}

	/* ---------------- Learner ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_mine( $request ) {
		$chapter = $this->exam->chapter( (int) $request->get_param( 'chapter_id' ) );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		if ( ! $this->exam->is_learner( $chapter ) ) {
			return $this->forbidden();
		}
		return new \WP_REST_Response( $this->exam->mine( $chapter ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_begin( $request ) {
		$body    = $this->body( $request );
		$chapter = $this->exam->chapter( isset( $body['chapter_id'] ) && is_numeric( $body['chapter_id'] ) ? (int) $body['chapter_id'] : 0 );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		$result = $this->exam->begin( $chapter, isset( $body['request_id'] ) ? $body['request_id'] : '' );
		if ( ! isset( $result['attempt'] ) ) {
			if ( 422 === $result['status'] ) {
				return $this->invalid( array( 'request_id' ), __( 'Some fields are missing or not valid.', 'tangnest-thinking-quest' ) );
			}
			if ( 409 === $result['status'] ) {
				return new \WP_Error( 'tq_conflict', __( 'A new challenge cannot start now.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
			}
			return $this->status_error( $result['status'] );
		}
		if ( ! empty( $result['created'] ) ) {
			$this->audit->log( (int) get_current_user_id(), 'exam_begun', 'exam_attempt', (int) $result['attempt']['id'], null, array( 'chapter_id' => (int) $chapter['id'] ) );
		}
		return new \WP_REST_Response(
			array(
				'attempt' => $result['attempt'],
				'created' => ! empty( $result['created'] ),
			),
			$result['status']
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_attempt( $request ) {
		$result = $this->exam->mine_attempt( (int) $request['id'] );
		return isset( $result['attempt'] ) ? new \WP_REST_Response( array( 'attempt' => $result['attempt'] ), 200 ) : $this->status_error( $result['status'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function put_answers( $request ) {
		$body   = $this->body( $request );
		$result = $this->exam->save( (int) $request['id'], isset( $body['answers'] ) ? $body['answers'] : null );
		if ( 200 === $result['status'] ) {
			return new \WP_REST_Response( array( 'saved' => (int) $result['saved'] ), 200 );
		}
		if ( 422 === $result['status'] ) {
			/* translators: %d: characters. */
			return $this->invalid( isset( $result['fields'] ) ? $result['fields'] : array(), sprintf( __( 'An answer is not valid. Written answers can be up to %d characters.', 'tangnest-thinking-quest' ), 1500 ) );
		}
		if ( 409 === $result['status'] ) {
			return new \WP_Error( 'tq_conflict', __( 'Your answers are already locked for teacher review.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
		}
		return $this->status_error( $result['status'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_submit( $request ) {
		$result = $this->exam->submit( (int) $request['id'] );
		if ( 200 === $result['status'] ) {
			$this->audit->log( (int) get_current_user_id(), 'exam_submitted', 'exam_attempt', (int) $request['id'] );
			return new \WP_REST_Response( array( 'attempt' => $result['attempt'] ), 200 );
		}
		if ( 422 === $result['status'] ) {
			return new \WP_Error( 'tq_unanswered', __( 'Some questions have no answer yet.', 'tangnest-thinking-quest' ), array( 'status' => 422, 'unanswered' => isset( $result['unanswered'] ) ? array_values( $result['unanswered'] ) : array() ) );
		}
		if ( 409 === $result['status'] ) {
			return new \WP_Error( 'tq_conflict', __( 'Your answers are already locked for teacher review.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
		}
		return $this->status_error( $result['status'] );
	}

	/* ---------------- Teacher ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_list( $request ) {
		$id = (int) $request['id'];
		if ( ! isset( $this->checked[ $id ] ) ) {
			return $this->forbidden();
		}
		return new \WP_REST_Response( $this->exam->teacher_list( $this->checked[ $id ] ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_learner( $request ) {
		$id = (int) $request['id'];
		if ( ! isset( $this->checked[ $id ] ) ) {
			return $this->forbidden();
		}
		$result = $this->exam->learner_attempts( $this->checked[ $id ], (int) $request['learner'] );
		if ( 200 !== $result['status'] ) {
			return $this->status_error( $result['status'] );
		}
		unset( $result['status'] );
		return new \WP_REST_Response( $result, 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_marking( $request ) {
		$result = $this->exam->marking( (int) $request['id'] );
		if ( ! isset( $result['attempt'] ) ) {
			return $this->status_error( $result['status'] );
		}
		return new \WP_REST_Response( array( 'attempt' => $result['attempt'] ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_marks( $request ) {
		$body    = $this->body( $request );
		$release = isset( $body['release'] ) && true === $body['release'];
		$result  = $this->exam->mark( (int) $request['id'], isset( $body['written'] ) ? $body['written'] : null, $release );
		if ( 200 === $result['status'] ) {
			if ( ! empty( $result['released'] ) ) {
				// Ids only: never the marks or the comments.
				$this->audit->log( (int) get_current_user_id(), 'exam_released', 'exam_attempt', (int) $request['id'] );
			}
			return new \WP_REST_Response(
				array(
					'attempt'  => $result['attempt'],
					'released' => ! empty( $result['released'] ),
				),
				200
			);
		}
		if ( 422 === $result['status'] ) {
			return $this->invalid( isset( $result['fields'] ) ? $result['fields'] : array(), __( 'Give each criterion a mark from 0 to 5 and write a comment (up to 1000 characters) for each written answer.', 'tangnest-thinking-quest' ) );
		}
		if ( 409 === $result['status'] ) {
			return new \WP_Error( 'tq_conflict', __( 'This result was already released and cannot be changed.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
		}
		return $this->status_error( $result['status'] );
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
	 * @param array  $fields  Fields.
	 * @param string $message Message.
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
