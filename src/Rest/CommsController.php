<?php
/**
 * 0.11.0: private messages and class discussions.
 *
 *   GET  /me/threads?as=learner|teacher   learner: own Messages tree; teacher: inbox of their courses
 *   GET  /me/comms                        unread messages and waiting posts (menus)
 *   GET  /me/comms/chapter/{id}           the learner's per-step counts in one chapter
 *   POST /threads                         { item_id, step } or { course_id, learner_id? } (general)
 *   GET  /threads/{id}?before=            one page of 50 messages, oldest first
 *   POST /threads/{id}/messages           { body, request_id }   (request_id: same message once)
 *   POST /threads/{id}/read
 *   GET  /courses/{id}/posts?status=      learners: approved + own waiting; teachers: any status
 *   POST /courses/{id}/posts              { title, body }
 *   POST /posts/{id}/replies              { body }
 *   POST /posts/{id}/approve|hide|unhide
 *   POST /replies/{id}/hide
 *
 * Cookie auth with the wp_rest nonce (WordPress checks it). Guest 401. Setting off 404. Schema
 * below 16: 503. A conversation or post the user may not open: 403 (missing: 404). Texts are
 * plain (tags removed); limits are checked here, not only in the browser.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Domain\CommsRules;
use Tangnest\ThinkingQuest\Domain\DiscussionService;
use Tangnest\ThinkingQuest\Domain\MessageService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CommsController {

	/** @var MessageService */
	private $messages;

	/** @var DiscussionService */
	private $discussions;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array{thread: array, role: string}> */
	private $threads = array();

	/** @var array<int, array> */
	private $posts = array();

	/** @var array<int, array> */
	private $replies = array();

	public function __construct( MessageService $messages, DiscussionService $discussions, AuditLog $audit ) {
		$this->messages    = $messages;
		$this->discussions = $discussions;
		$this->audit       = $audit;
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
		$id     = array( 'id' => $id_arg );
		$routes = array(
			array( '/me/threads', 'GET', 'get_my_threads', 'me_permission', array() ),
			array( '/me/comms', 'GET', 'get_counts', 'me_permission', array() ),
			array( '/me/comms/chapter/(?P<id>\d+)', 'GET', 'get_chapter_counts', 'me_permission', $id ),
			array( '/threads', 'POST', 'post_thread', 'me_permission', array() ),
			array( '/threads/(?P<id>\d+)', 'GET', 'get_thread', 'thread_permission', $id ),
			array( '/threads/(?P<id>\d+)/messages', 'POST', 'post_message', 'thread_permission', $id ),
			array( '/threads/(?P<id>\d+)/read', 'POST', 'read_thread', 'thread_permission', $id ),
			array( '/courses/(?P<id>\d+)/posts', 'GET', 'get_posts', 'course_read_permission', $id ),
			array( '/courses/(?P<id>\d+)/posts', 'POST', 'post_post', 'course_write_permission', $id ),
			array( '/posts/(?P<id>\d+)/replies', 'POST', 'post_reply', 'reply_permission', $id ),
			array( '/posts/(?P<id>\d+)/(?P<action>approve|hide|unhide)', 'POST', 'moderate_post', 'moderate_post_permission', $id ),
			array( '/replies/(?P<id>\d+)/hide', 'POST', 'hide_reply', 'moderate_reply_permission', $id ),
		);
		$grouped = array();
		foreach ( $routes as $r ) {
			$grouped[ $r[0] ][] = array(
				'methods'             => $r[1],
				'callback'            => array( $this, $r[2] ),
				'permission_callback' => array( $this, $r[3] ),
				'args'                => $r[4],
			);
		}
		foreach ( $grouped as $path => $handlers ) {
			register_rest_route( $ns, $path, $handlers );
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
		if ( ! Migrator::comms_ready() ) {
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
	public function thread_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		$thread = $this->messages->find( (int) $request['id'] );
		if ( ! $thread ) {
			return $this->not_found();
		}
		$role = $this->messages->role( $thread, 'GET' === $request->get_method() );
		if ( '' === $role ) {
			// 0.17.0: with the switch on, a conversation outside the teacher's classrooms answers
			// like a missing one.
			return $this->discussions->limited_course( (int) $thread['course_id'] ) ? $this->not_found() : $this->forbidden();
		}
		$this->threads[ (int) $thread['id'] ] = array(
			'thread' => $thread,
			'role'   => $role,
		);
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function course_read_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		return $this->discussions->can_read( (int) $request['id'] ) ? true : $this->forbidden();
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function course_write_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		return $this->discussions->can_write( (int) $request['id'] ) ? true : $this->forbidden();
	}

	/**
	 * Replies: the post is published and the user may write in its course.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function reply_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		$post = $this->discussions->find( (int) $request['id'] );
		if ( ! $post ) {
			return $this->not_found();
		}
		if ( ! $this->discussions->can_write( (int) $post['course_id'] ) ) {
			return $this->forbidden();
		}
		$access = $this->discussions->post_access( $post ); // 0.17.0: classroom topics.
		if ( '' === $access && $this->discussions->limited_course( (int) $post['course_id'] ) ) {
			return $this->not_found();
		}
		if ( CommsRules::APPROVED !== $post['status'] ) {
			// A waiting or hidden post: invisible to learners, closed to replies for everyone.
			return $this->discussions->can_moderate( (int) $post['course_id'] ) ? new \WP_Error( 'tq_closed', __( 'Only shared posts can get replies.', 'tangnest-thinking-quest' ), array( 'status' => 409 ) ) : $this->forbidden();
		}
		$this->posts[ (int) $post['id'] ] = $post;
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function moderate_post_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		$post = $this->discussions->find( (int) $request['id'] );
		if ( ! $post ) {
			return $this->not_found();
		}
		if ( ! $this->discussions->can_moderate( (int) $post['course_id'] ) ) {
			return $this->forbidden();
		}
		if ( 'manage' !== $this->discussions->post_access( $post ) ) {
			return $this->not_found(); // 0.17.0: another classroom's topic, or a whole-course topic for a limited teacher.
		}
		$this->posts[ (int) $post['id'] ] = $post;
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function moderate_reply_permission( $request ) {
		$gate = $this->gate();
		if ( null !== $gate ) {
			return $gate;
		}
		$reply = $this->discussions->find_reply( (int) $request['id'] );
		$post  = $reply ? $this->discussions->find( (int) $reply['post_id'] ) : null;
		if ( ! $reply || ! $post ) {
			return $this->not_found();
		}
		if ( ! $this->discussions->can_moderate( (int) $post['course_id'] ) ) {
			return $this->forbidden();
		}
		if ( 'manage' !== $this->discussions->post_access( $post ) ) {
			return $this->not_found(); // 0.17.0
		}
		$this->replies[ (int) $reply['id'] ] = $reply;
		return true;
	}

	/* ---------------- Messages ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_my_threads( $request ) {
		if ( 'teacher' === $request->get_param( 'as' ) ) {
			if ( ! $this->messages->managed_courses() ) {
				return $this->forbidden(); // A learner cannot open the teacher inbox.
			}
			return new \WP_REST_Response( $this->messages->teacher_inbox(), 200 );
		}
		return new \WP_REST_Response( $this->messages->learner_tree(), 200 );
	}

	/**
	 * @return \WP_REST_Response
	 */
	public function get_counts() {
		$unread = $this->messages->unread_counts();
		return new \WP_REST_Response(
			array(
				'messages' => $unread['learner'],
				'teacher'  => $unread['teacher'],
				'waiting'  => $this->discussions->waiting_count(),
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_chapter_counts( $request ) {
		return new \WP_REST_Response( array( 'items' => (object) $this->messages->learner_counts( (int) $request['id'] ) ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_thread( $request ) {
		$body = $this->body( $request );
		if ( isset( $body['item_id'] ) ) {
			$result = $this->messages->start_for_item( absint( $body['item_id'] ), isset( $body['step'] ) && is_string( $body['step'] ) ? $body['step'] : '' );
		} elseif ( isset( $body['course_id'] ) ) {
			$result = $this->messages->start_general( absint( $body['course_id'] ), isset( $body['learner_id'] ) ? absint( $body['learner_id'] ) : 0 );
		} else {
			$result = array( 'status' => 400 );
		}
		if ( ! isset( $result['thread'] ) ) {
			return $this->status_error( $result['status'] );
		}
		$role = $this->messages->role( $result['thread'] );
		if ( '' === $role ) {
			return $this->forbidden();
		}
		return new \WP_REST_Response( $this->messages->page( $result['thread'], $role, 0 ), $result['status'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_thread( $request ) {
		$c      = $this->threads[ (int) $request['id'] ];
		$before = absint( $request->get_param( 'before' ) );
		return new \WP_REST_Response( $this->messages->page( $c['thread'], $c['role'], $before ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_message( $request ) {
		$c    = $this->threads[ (int) $request['id'] ];
		$body = $this->body( $request );
		$rid  = isset( $body['request_id'] ) ? $body['request_id'] : '';
		if ( ! CommsRules::request_id_ok( $rid ) ) {
			return $this->invalid( 'request_id', __( 'Please reload the page and try again.', 'tangnest-thinking-quest' ) );
		}
		$raw = isset( $body['body'] ) && is_string( $body['body'] ) ? wp_kses( $body['body'], array() ) : '';
		if ( CommsRules::too_long( $raw, CommsRules::MESSAGE_MAX ) ) {
			/* translators: %d: characters. */
			return $this->invalid( 'body', sprintf( __( 'Your message is too long. Keep it under %d characters.', 'tangnest-thinking-quest' ), CommsRules::MESSAGE_MAX ) );
		}
		$text = CommsRules::clean( $raw, CommsRules::MESSAGE_MAX );
		if ( '' === $text ) {
			return $this->invalid( 'body', __( 'Write your message first.', 'tangnest-thinking-quest' ) );
		}
		$result = $this->messages->send( $c['thread'], $c['role'], $text, $rid );
		if ( ! isset( $result['message'] ) ) {
			return $this->status_error( $result['status'] );
		}
		if ( 201 === $result['status'] ) {
			$this->audit->log( (int) get_current_user_id(), 'message_sent', 'thread', (int) $c['thread']['id'] );
		}
		return new \WP_REST_Response( array( 'message' => $result['message'] ), $result['status'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function read_thread( $request ) {
		$c    = $this->threads[ (int) $request['id'] ];
		$bell = $this->messages->mark_read( $c['thread'] );
		$all  = $this->messages->unread_counts();
		return new \WP_REST_Response(
			array(
				'bell'     => $bell['bell'],
				'messages' => $all['learner'],
				'teacher'  => $all['teacher'],
			),
			200
		);
	}

	/* ---------------- Discussions ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_posts( $request ) {
		return new \WP_REST_Response( $this->discussions->list_for( (int) $request['id'], (string) $request->get_param( 'status' ) ), 200 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_post( $request ) {
		$body      = $this->body( $request );
		$raw_title = isset( $body['title'] ) && is_string( $body['title'] ) ? wp_kses( $body['title'], array() ) : '';
		$raw_body  = isset( $body['body'] ) && is_string( $body['body'] ) ? wp_kses( $body['body'], array() ) : '';
		$fields    = array();
		if ( CommsRules::too_long( $raw_title, CommsRules::TITLE_MAX ) ) {
			/* translators: %d: characters. */
			$fields['title'] = sprintf( __( 'The title is too long. Keep it under %d characters.', 'tangnest-thinking-quest' ), CommsRules::TITLE_MAX );
		}
		if ( CommsRules::too_long( $raw_body, CommsRules::POST_MAX ) ) {
			/* translators: %d: characters. */
			$fields['body'] = sprintf( __( 'Your post is too long. Keep it under %d characters.', 'tangnest-thinking-quest' ), CommsRules::POST_MAX );
		}
		$title = trim( (string) preg_replace( '/\s+/u', ' ', CommsRules::clean( $raw_title, CommsRules::TITLE_MAX ) ) );
		$text  = CommsRules::clean( $raw_body, CommsRules::POST_MAX );
		if ( ! isset( $fields['title'] ) && '' === $title ) {
			$fields['title'] = __( 'Give your post a title.', 'tangnest-thinking-quest' );
		}
		if ( ! isset( $fields['body'] ) && '' === $text ) {
			$fields['body'] = __( 'Write your post first.', 'tangnest-thinking-quest' );
		}
		if ( $fields ) {
			return new \WP_Error( 'tq_invalid', implode( ' ', $fields ), array( 'status' => 400, 'fields' => $fields ) );
		}
		$post = $this->discussions->create( (int) $request['id'], $title, $text, (int) $request->get_param( 'classroom' ) );
		if ( ! $post ) {
			return $this->status_error( 500 );
		}
		$this->audit->log( (int) get_current_user_id(), 'post_created', 'post', (int) $post['id'], null, array( 'course_id' => (int) $request['id'] ) );
		return new \WP_REST_Response( array( 'post' => $post ), 201 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function post_reply( $request ) {
		$post = $this->posts[ (int) $request['id'] ];
		$body = $this->body( $request );
		$raw  = isset( $body['body'] ) && is_string( $body['body'] ) ? wp_kses( $body['body'], array() ) : '';
		if ( CommsRules::too_long( $raw, CommsRules::REPLY_MAX ) ) {
			/* translators: %d: characters. */
			return $this->invalid( 'body', sprintf( __( 'Your reply is too long. Keep it under %d characters.', 'tangnest-thinking-quest' ), CommsRules::REPLY_MAX ) );
		}
		$text = CommsRules::clean( $raw, CommsRules::REPLY_MAX );
		if ( '' === $text ) {
			return $this->invalid( 'body', __( 'Write your reply first.', 'tangnest-thinking-quest' ) );
		}
		$fresh = $this->discussions->reply( $post, $text );
		if ( ! $fresh ) {
			return $this->status_error( 500 );
		}
		return new \WP_REST_Response( array( 'post' => $fresh ), 201 );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function moderate_post( $request ) {
		$post   = $this->posts[ (int) $request['id'] ];
		$action = (string) $request['action'];
		$result = $this->discussions->moderate( $post, $action );
		if ( 200 === $result['status'] ) {
			$this->audit->log( (int) get_current_user_id(), 'post_' . $action, 'post', (int) $post['id'] );
		}
		return new \WP_REST_Response( array( 'post' => $result['post'] ), $result['status'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function hide_reply( $request ) {
		$reply = $this->replies[ (int) $request['id'] ];
		$fresh = $this->discussions->hide_reply( $reply );
		$this->audit->log( (int) get_current_user_id(), 'reply_hidden', 'post_reply', (int) $reply['id'] );
		return new \WP_REST_Response( array( 'post' => $fresh ), 200 );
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
	 * @param string $field   Field.
	 * @param string $message Message.
	 * @return \WP_Error
	 */
	private function invalid( $field, $message ) {
		return new \WP_Error( 'tq_invalid', $message, array( 'status' => 400, 'fields' => array( $field => $message ) ) );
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
		if ( 400 === $status ) {
			return new \WP_Error( 'tq_invalid', __( 'This could not be sent. Please reload the page and try again.', 'tangnest-thinking-quest' ), array( 'status' => 400 ) );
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
