<?php
/**
 * REST API: tangnest-quest/v1.
 *
 * Cookie authentication with the wp_rest nonce (without it WordPress treats the request as
 * a guest). Guests get 401; a forbidden and a missing chapter or record get the same 404.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Domain\MappingService;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RestController {

	const NAMESPACE_V1 = 'tangnest-quest/v1';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ProgressRepository */
	private $progress;

	/** @var AccessService */
	private $access;

	/** @var MappingService */
	private $mapping;

	/** @var array<int, bool> Records checked in this request (so a private view is logged once). */
	private $checked_records = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ProgressRepository $progress, AccessService $access, MappingService $mapping ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->progress = $progress;
		$this->access   = $access;
		$this->mapping  = $mapping;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( $this, 'no_store' ), 10, 3 );
	}

	public function routes() {
		$id_arg = array(
			'type'              => 'integer',
			'minimum'           => 1,
			'required'          => true,
			'sanitize_callback' => 'absint',
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/chapters/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_chapter' ),
				'permission_callback' => array( $this, 'chapter_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/chapters/(?P<id>\d+)/mapping',
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'put_mapping' ),
				'permission_callback' => array( $this, 'mapping_permission' ),
				'args'                => array(
					'id'        => $id_arg,
					'course_id' => array(
						'type'     => 'integer',
						'minimum'  => 0,
						'required' => true,
					),
					'lesson_id' => array(
						'type'     => 'integer',
						'minimum'  => 0,
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/progress/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_progress' ),
				'permission_callback' => array( $this, 'progress_permission' ),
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
		$chapter = $this->chapters->find( (int) $request['id'] );
		if ( ! $chapter || ! $this->access->can_view_chapter( $chapter ) ) {
			return $this->not_found();
		}
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function mapping_permission( $request ) {
		unset( $request );
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		if ( ! $this->access->can_manage_mapping() ) {
			return new \WP_Error( 'tq_forbidden', __( 'You are not allowed to change the mapping.', 'tangnest-thinking-quest' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function progress_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		$id     = (int) $request['id'];
		$record = $this->progress->find( $id );
		// 0.7.0: a record of an unpublished chapter is refused like a missing one.
		$chapter = $record ? $this->chapters->find( (int) $record['chapter_id'] ) : null;
		if ( ! $record || ! $chapter || ! $this->access->open( $chapter ) || ! $this->access->can_view_record( $record ) ) {
			return $this->not_found();
		}
		$this->checked_records[ $id ] = true;
		return true;
	}

	/* ---------------- Callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_chapter( $request ) {
		$chapter = $this->chapters->find( (int) $request['id'] );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		$user_id = get_current_user_id();
		$subject = $this->access->subject_for_chapter( $chapter );
		$mapped  = ChapterRepository::is_mapped( $chapter );

		return new \WP_REST_Response(
			array(
				'id'               => $chapter['id'],
				'slug'             => $chapter['slug'],
				'title'            => $chapter['title'],
				'position'         => $chapter['position'],
				'mapped'           => $mapped,
				'course_id'        => $chapter['tutor_course_id'],
				'lesson_id'        => $chapter['tutor_lesson_id'],
				'lesson_completed' => $mapped ? $this->adapter->is_lesson_completed( $chapter['tutor_lesson_id'], $user_id ) : false,
				'role'             => $this->access->role_label( $subject ),
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function put_mapping( $request ) {
		$result = $this->mapping->save( (int) $request['id'], (int) $request['course_id'], (int) $request['lesson_id'], get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new \WP_REST_Response(
			array(
				'id'                   => $result['chapter']['id'],
				'course_id'            => $result['chapter']['tutor_course_id'],
				'lesson_id'            => $result['chapter']['tutor_lesson_id'],
				'changed'              => $result['changed'],
				'previous_completions' => $result['previous_completions'],
			),
			200
		);
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_progress( $request ) {
		$id = (int) $request['id'];
		if ( empty( $this->checked_records[ $id ] ) ) {
			return $this->not_found();
		}
		$record = $this->progress->find( $id );
		if ( ! $record ) {
			return $this->not_found();
		}
		return new \WP_REST_Response(
			array(
				'id'           => $record['id'],
				'chapter_id'   => $record['chapter_id'],
				'course_id'    => $record['course_id'],
				'user_id'      => $record['user_id'],
				'own'          => $record['user_id'] === get_current_user_id(),
				'status'       => $record['status'],
				'lock_version' => $record['lock_version'],
				'created_at'   => $record['created_at'],
				'updated_at'   => $record['updated_at'],
			),
			200
		);
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * Cache-Control: no-store on every response of this namespace, errors included.
	 *
	 * @param \WP_HTTP_Response $result  Response.
	 * @param \WP_REST_Server   $server  Server.
	 * @param \WP_REST_Request  $request Request.
	 * @return \WP_HTTP_Response
	 */
	public function no_store( $result, $server, $request ) {
		unset( $server );
		if ( $result instanceof \WP_HTTP_Response && 0 === strpos( (string) $request->get_route(), '/' . self::NAMESPACE_V1 ) ) {
			$result->header( 'Cache-Control', 'no-store, private' );
		}
		return $result;
	}

	/**
	 * @return \WP_Error
	 */
	private function unauthorised() {
		return new \WP_Error( 'tq_not_logged_in', __( 'Please log in.', 'tangnest-thinking-quest' ), array( 'status' => 401 ) );
	}

	/**
	 * Same answer for "forbidden" and "does not exist".
	 *
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'tq_not_found', __( 'Not found.', 'tangnest-thinking-quest' ), array( 'status' => 404 ) );
	}
}
