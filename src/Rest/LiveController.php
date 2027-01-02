<?php
/**
 * 0.10.0: live classes and notifications.
 *
 *   GET  /courses/{id}/sessions?scope=coming|past   enrolled learners, instructors, admins with private access
 *   POST /courses/{id}/sessions                     { title, date, time, minutes, meet_url, note, request_id }
 *   PUT  /sessions/{id}                             { title, date, time, minutes, meet_url, note }
 *   POST /sessions/{id}/cancel
 *   GET  /me/notifications?page=                    the user's own notifications
 *   POST /me/notifications/read                     { ids: [..] } or { all: true }
 *
 * Writes: instructors of the course and administrators with private access (same rule as reviews),
 * on courses with a mapped, published chapter. Cookie auth with the wp_rest nonce (WordPress checks
 * it). Guest 401; anything else not allowed or missing: the same 404. Setting off: 404. Schema below
 * 15: 503.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Domain\NotificationRules;
use Tangnest\ThinkingQuest\Domain\NotificationService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LiveController {

	/** @var LiveService */
	private $live;

	/** @var NotificationService */
	private $notes;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array> Sessions checked in this request. */
	private $checked = array();

	public function __construct( LiveService $live, NotificationService $notes, AuditLog $audit ) {
		$this->live  = $live;
		$this->notes = $notes;
		$this->audit = $audit;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		$ns     = RestController::NAMESPACE_V1;
		$id_arg = array(
			'type'              => 'integer',
			'minimum'           => 1,
			'required'          => true,
			'sanitize_callback' => 'absint',
		);
		register_rest_route(
			$ns,
			'/courses/(?P<id>\d+)/sessions',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_sessions' ),
					'permission_callback' => array( $this, 'view_permission' ),
					'args'                => array( 'id' => $id_arg ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'post_session' ),
					'permission_callback' => array( $this, 'manage_course_permission' ),
					'args'                => array( 'id' => $id_arg ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/sessions/(?P<id>\d+)',
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'put_session' ),
				'permission_callback' => array( $this, 'manage_session_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/sessions/(?P<id>\d+)/cancel',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'cancel_session' ),
				'permission_callback' => array( $this, 'manage_session_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
		register_rest_route(
			$ns,
			'/me/notifications',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_notifications' ),
				'permission_callback' => array( $this, 'me_permission' ),
			)
		);
		register_rest_route(
			$ns,
			'/me/notifications/read',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'read_notifications' ),
				'permission_callback' => array( $this, 'me_permission' ),
			)
		);
	}

	/* ---------------- Permission callbacks ---------------- */

	/**
	 * @return true|\WP_Error|null Null = go on.
	 */
	private function gate() {
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		if ( ! Settings::home_dashboard() ) {
			return $this->not_found();
		}
		if ( ! Migrator::live_ready() ) {
			return $this->not_ready();
		}
		return null;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function view_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		return $this->live->can_view( (int) $request['id'] ) ? true : $this->not_found();
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function manage_course_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		return $this->live->can_manage( (int) $request['id'] ) ? true : $this->not_found();
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function manage_session_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		$session = $this->live->find( (int) $request['id'] );
		if ( ! $session || ! $this->live->can_manage( (int) $session['course_id'] ) || 'manage' !== $this->live->session_access( $session ) ) {
			return $this->not_found(); // 0.17.0: another classroom's class answers like a missing one.
		}
		$this->checked[ (int) $session['id'] ] = $session;
		return true;
	}

	/**
	 * @return true|\WP_Error
	 */
	public function me_permission() {
		$gate = $this->gate();
		return null !== $gate ? $gate : true;
	}

	/* ---------------- Callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_sessions( $request ) {
		$course  = (int) $request['id'];
		$scope   = 'past' === $request->get_param( 'scope' ) ? 'past' : ( 'all' === $request->get_param( 'scope' ) ? 'all' : 'coming' );
		$manager = $this->live->can_manage( $course );
		return new \WP_REST_Response(
			array(
				'sessions' => $this->live->list_for( $course, $scope, $manager ),
				'manage'   => $manager,
				'now'      => $this->live->now(),
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_session( $request ) {
		$body       = $this->body( $request );
		$request_id = isset( $body['request_id'] ) && is_string( $body['request_id'] ) ? $body['request_id'] : '';
		if ( 1 !== preg_match( '/^[A-Za-z0-9-]{8,64}$/', $request_id ) ) {
			return $this->invalid( array( 'request_id' ) );
		}
		$course = (int) $request['id'];
		$result = $this->live->plan( $course, $body, $request_id );
		if ( ! $result['ok'] ) {
			return $this->invalid( $result['fields'] );
		}
		if ( $result['created'] ) {
			$this->audit->log( (int) get_current_user_id(), 'session_planned', 'session', (int) $result['session']['id'], null, array( 'course_id' => $course ) );
		}
		return new \WP_REST_Response( array( 'session' => $this->live->dto( $result['session'] ) ), $result['created'] ? 201 : 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function put_session( $request ) {
		$session = $this->checked[ (int) $request['id'] ];
		$result  = $this->live->edit( $session, $this->body( $request ) );
		if ( ! $result['ok'] ) {
			if ( array( 'status' ) === $result['fields'] ) {
				return new \WP_Error( 'tq_cancelled', __( 'This live class was cancelled.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) );
			}
			return $this->invalid( $result['fields'] );
		}
		$this->audit->log( (int) get_current_user_id(), 'session_changed', 'session', (int) $session['id'], null, array( 'course_id' => (int) $session['course_id'] ) );
		return new \WP_REST_Response( array( 'session' => $this->live->dto( $result['session'] ) ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function cancel_session( $request ) {
		$session = $this->checked[ (int) $request['id'] ];
		$was     = $session['status'];
		$fresh   = $this->live->cancel( $session );
		if ( 'planned' === $was ) {
			$this->audit->log( (int) get_current_user_id(), 'session_cancelled', 'session', (int) $session['id'], null, array( 'course_id' => (int) $session['course_id'] ) );
		}
		return new \WP_REST_Response( array( 'session' => $this->live->dto( $fresh ) ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_notifications( $request ) {
		$page = NotificationRules::page( $request->get_param( 'page' ) );
		return new \WP_REST_Response( $this->notes->page( (int) get_current_user_id(), $page ) + array( 'page' => $page ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function read_notifications( $request ) {
		$body = $this->body( $request );
		$ids  = ! empty( $body['all'] ) ? null : NotificationRules::ids( isset( $body['ids'] ) ? $body['ids'] : array() );
		return new \WP_REST_Response( array( 'unread' => $this->notes->mark_read( (int) get_current_user_id(), $ids ) ), 200 );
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
	 * @param string[] $fields Wrong fields.
	 * @return \WP_Error
	 */
	private function invalid( $fields ) {
		$messages = array(
			'title'      => __( 'Give the live class a title.', 'tangnest-thinking-quest' ),
			'when'       => __( 'Choose a date and a start time.', 'tangnest-thinking-quest' ),
			'minutes'    => __( 'The length must be between 15 and 240 minutes.', 'tangnest-thinking-quest' ),
			'meet_url'   => __( 'Paste a Google Meet link like https://meet.google.com/abc-defg-hij. Other links are not accepted.', 'tangnest-thinking-quest' ),
			'request_id' => __( 'Please reload the page and try again.', 'tangnest-thinking-quest' ),
		);
		$text = array();
		foreach ( (array) $fields as $f ) {
			if ( isset( $messages[ $f ] ) ) {
				$text[ $f ] = $messages[ $f ];
			}
		}
		return new \WP_Error(
			'tq_invalid',
			$text ? implode( ' ', $text ) : __( 'The live class could not be saved. Please try again.', 'tangnest-thinking-quest' ),
			array(
				'status' => $text ? 400 : 500,
				'fields' => $text,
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
