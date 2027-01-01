<?php
/**
 * 0.14.0: progress report routes (reviewers of the chapter's course only).
 *
 *   GET /chapters/{id}/reports                      the list (one row per learner).
 *   GET /chapters/{id}/reports/{learner}            one learner's report.
 *   PUT /chapters/{id}/reports/{learner}/summary    { summary } 0..2000 characters.
 *
 * Guests 401; setting off 404; schema below 19 503; a learner (or an instructor of another
 * course) 403; a user who is not a learner of the course 404. A summary over 2000 characters
 * is refused (400 tq_invalid, fields ["summary"]).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Domain\ReportRules;
use Tangnest\ThinkingQuest\Domain\ReportService;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportController {

	/** @var ReportService */
	private $reports;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array> Chapters checked by the permission callback. */
	private $checked = array();

	public function __construct( ReportService $reports, AuditLog $audit ) {
		$this->reports = $reports;
		$this->audit   = $audit;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		$ns      = RestController::NAMESPACE_V1;
		$int     = array(
			'type'              => 'integer',
			'minimum'           => 1,
			'required'          => true,
			'sanitize_callback' => 'absint',
		);
		$learner = array(
			'id'      => $int,
			'learner' => $int,
		);
		$routes  = array(
			array( '/chapters/(?P<id>\d+)/reports', 'GET', 'get_list', array( 'id' => $int ) ),
			array( '/chapters/(?P<id>\d+)/reports/(?P<learner>\d+)', 'GET', 'get_report', $learner ),
			array( '/chapters/(?P<id>\d+)/reports/(?P<learner>\d+)/summary', 'PUT', 'put_summary', $learner ),
		);
		foreach ( $routes as $r ) {
			register_rest_route(
				$ns,
				$r[0],
				array(
					'methods'             => $r[1],
					'callback'            => array( $this, $r[2] ),
					'permission_callback' => array( $this, 'teacher_permission' ),
					'args'                => $r[3],
				)
			);
		}
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function teacher_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return new \WP_Error( 'tq_not_logged_in', __( 'Please log in.', 'tangnest-thinking-quest' ), array( 'status' => 401 ) );
		}
		if ( ! Settings::home_dashboard() ) {
			return $this->not_found();
		}
		if ( ! Migrator::reports_ready() ) {
			return new \WP_Error( 'tq_not_ready', __( 'The chapter is being updated. Please try again in a few minutes.', 'tangnest-thinking-quest' ), array( 'status' => 503 ) );
		}
		$chapter = $this->reports->chapter( (int) $request['id'] );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		if ( ! $this->reports->can_teach( $chapter, true ) ) {
			return new \WP_Error( 'tq_forbidden', __( 'You cannot open this.', 'tangnest-thinking-quest' ), array( 'status' => 403 ) );
		}
		$this->checked[ (int) $chapter['id'] ] = $chapter;
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return array|null
	 */
	private function checked( $request ) {
		$id = (int) $request['id'];
		return isset( $this->checked[ $id ] ) ? $this->checked[ $id ] : null;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_list( $request ) {
		$chapter = $this->checked( $request );
		return $chapter ? new \WP_REST_Response( $this->reports->reports( $chapter ), 200 ) : $this->not_found();
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_report( $request ) {
		$chapter = $this->checked( $request );
		$result  = $chapter ? $this->reports->report( $chapter, (int) $request['learner'] ) : array( 'status' => 404 );
		return 200 === $result['status'] ? new \WP_REST_Response( array( 'report' => $result['report'] ), 200 ) : $this->not_found();
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function put_summary( $request ) {
		$chapter = $this->checked( $request );
		if ( ! $chapter ) {
			return $this->not_found();
		}
		$body   = $request->get_json_params();
		$body   = is_array( $body ) ? $body : array();
		$result = $this->reports->save_note( $chapter, (int) $request['learner'], array_key_exists( 'summary', $body ) ? $body['summary'] : null );
		if ( 422 === $result['status'] ) {
			/* translators: %d: characters. */
			return new \WP_Error( 'tq_invalid', sprintf( __( 'The summary can have at most %d characters.', 'tangnest-thinking-quest' ), ReportRules::SUMMARY_MAX ), array( 'status' => 400, 'fields' => array( 'summary' ) ) );
		}
		if ( 404 === $result['status'] ) {
			return $this->not_found();
		}
		if ( 200 !== $result['status'] ) {
			return new \WP_Error( 'tq_failed', __( 'Something went wrong. Please try again.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
		}
		$this->audit->log( (int) get_current_user_id(), 'report_summary_saved', 'learner', (int) $request['learner'], null, array( 'chapter_id' => (int) $chapter['id'] ) );
		return new \WP_REST_Response( array( 'note' => $result['note'] ), 200 );
	}

	/**
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'tq_not_found', __( 'Not found.', 'tangnest-thinking-quest' ), array( 'status' => 404 ) );
	}
}
