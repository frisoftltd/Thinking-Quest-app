<?php
/**
 * 0.8.0: POST home/panel swaps Home's course or chapter without leaving the page.
 *
 * Only for the signed-in learner who gets Home, only for one of their own published, enrolled
 * courses (checked on every request); anything else answers 404 with no detail. The answer is
 * the panel markup rendered on the server (HomeView), never another learner's data. The chosen
 * course is remembered in one user meta value (course id only). Answers are never cached.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Frontend\Home\HomeService;
use Tangnest\ThinkingQuest\Frontend\Home\HomeView;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Integration\TutorDashboard;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HomeController {

	/** @var TutorAdapter */
	private $adapter;

	/** @var HomeService */
	private $home;

	public function __construct( TutorAdapter $adapter, HomeService $home ) {
		$this->adapter = $adapter;
		$this->home    = $home;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		register_rest_route(
			RestController::NAMESPACE_V1,
			'/home/panel',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'post_panel' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'course'  => array(
						'type'              => 'integer',
						'minimum'           => 1,
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'chapter' => array(
						'type'              => 'integer',
						'minimum'           => 0,
						'required'          => false,
						'default'           => 0,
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
		if ( ! Settings::home_dashboard() || ! $this->home->shows_home() ) {
			return $this->not_found();
		}
		$courses = $this->home->enrolled_courses();
		if ( ! isset( $courses[ (int) $request['course'] ] ) ) {
			return $this->not_found();
		}
		return true;
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function post_panel( $request ) {
		$course  = (int) $request['course'];
		$chapter = (int) $request['chapter'];
		$this->home->remember_course( $course );
		$view     = new HomeView();
		$response = new \WP_REST_Response(
			array(
				'course' => $course,
				'html'   => $view->panel( $this->home->panel( $course, $chapter ), TutorDashboard::first_name( (int) get_current_user_id() ), $this->adapter->dashboard_url() ),
			),
			200
		);
		$response->header( 'Cache-Control', 'no-store, private' );
		return $response;
	}

	/**
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'tq_not_found', __( 'Not found.', 'tangnest-thinking-quest' ), array( 'status' => 404 ) );
	}
}
