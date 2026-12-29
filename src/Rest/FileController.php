<?php
/**
 * REST API for evidence files (0.3.6), namespace tangnest-quest/v1:
 *
 *   POST   /items/{id}/file     multipart: file, lock_version   upload or replace
 *   DELETE /items/{id}/file?lock_version=n                       remove
 *   GET    /files/{id}                                           download
 *
 * Same rules as the work routes: guest 401; missing or not allowed: the same 404; enrolment
 * checked on every request; upload and remove only by the enrolled owner while the activity is
 * editable (409 otherwise, with the saved item); download per AccessPolicy::file_decision().
 * 413 too big, 415 not an accepted type, 422 missing fields, 503 before migration 8.
 * 0.4.0: optional "slot" ("x-" + experiment id) for the per-experiment files of stage 5 (503
 * before migration 9). Accepted kinds per item and slot come from ProjectRules::file_kinds():
 * activities and stage 2 take projects and screenshots, stage 6 projects only, stage 5 slots
 * projects and screenshots; anything else is 422 "slot".
 * File names and contents are never logged; the audit log gets ids and sizes only.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Rest;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\FileRepository;
use Tangnest\ThinkingQuest\Data\FileStore;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Domain\FileRules;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Domain\ProjectRules;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FileController {

	/** @var ChapterRepository */
	private $chapters;

	/** @var ItemRepository */
	private $items;

	/** @var AccessService */
	private $access;

	/** @var FileRepository */
	private $files;

	/** @var FileStore */
	private $store;

	/** @var AuditLog */
	private $audit;

	/** @var array<int, array> Items checked in this request: id => array( item, chapter ). */
	private $checked = array();

	/** @var array<int, array> Files checked in this request: id => file row. */
	private $checked_files = array();

	/** @var string|null Path of the file to send instead of JSON (download). */
	private $send_path = null;

	/** @var WorkService|null 0.6.0: item versions and locks. */
	private $work;

	/** @var array|null Chapter of the checked item (0.6.0). */
	private $chapter = null;

	public function __construct( ChapterRepository $chapters, ItemRepository $items, AccessService $access, FileRepository $files, FileStore $store, AuditLog $audit, ?WorkService $work = null ) {
		$this->work     = $work;
		$this->chapters = $chapters;
		$this->items    = $items;
		$this->access   = $access;
		$this->files    = $files;
		$this->store    = $store;
		$this->audit    = $audit;
	}

	public function register() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'rest_pre_serve_request', array( $this, 'serve_file' ), 10, 4 );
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
			'/items/(?P<id>\d+)/file',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload' ),
					'permission_callback' => array( $this, 'item_permission' ),
					'args'                => array( 'id' => $id_arg ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'remove' ),
					'permission_callback' => array( $this, 'item_permission' ),
					'args'                => array( 'id' => $id_arg ),
				),
			)
		);
		register_rest_route(
			$ns,
			'/files/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'download' ),
				'permission_callback' => array( $this, 'file_permission' ),
				'args'                => array( 'id' => $id_arg ),
			)
		);
	}

	/* ---------------- Permission callbacks ---------------- */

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
		if ( ! Migrator::files_ready() ) {
			return $this->not_ready();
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

	/**
	 * The owner while enrolled; the instructor or an administrator with private access once
	 * the file is submitted. Everything else is the same 404.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function file_permission( $request ) {
		if ( ! is_user_logged_in() ) {
			return $this->unauthorised();
		}
		if ( ! Migrator::files_ready() ) {
			return $this->not_ready();
		}
		$id   = (int) $request['id'];
		$file = $this->files->find( $id );
		if ( ! $file ) {
			return $this->not_found();
		}
		$item    = $this->items->find( (int) $file['item_id'] );
		$chapter = $item ? $this->chapters->find( (int) $item['chapter_id'] ) : null;
		if ( ! $item || ! $chapter ) {
			return $this->not_found();
		}
		$submitted = $this->files->in_active_submission( $id );
		if ( ! $this->access->can_download_file( $file, $item, $chapter, $submitted ) ) {
			return $this->not_found();
		}
		$this->checked_files[ $id ] = $file;
		return true;
	}

	/* ---------------- Callbacks ---------------- */

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function upload( $request ) {
		list( $item ) = $this->checked_item( $request );
		if ( ! $item ) {
			return $this->not_found();
		}
		$fields = array();
		$lock   = $this->lock_version( $request, $fields );
		$slot   = $this->slot( $request, $fields );
		$kinds  = in_array( 'slot', $fields, true ) ? array() : ProjectRules::file_kinds( $item['item_key'], $slot );
		if ( ! in_array( 'slot', $fields, true ) && ! $kinds ) {
			$fields[] = 'slot';
		}
		if ( ProjectRules::SLOT_MAIN !== $slot && ! Migrator::project_ready() ) {
			return $this->not_ready();
		}
		$params = $request->get_file_params();
		$upload = isset( $params['file'] ) && is_array( $params['file'] ) ? $params['file'] : null;

		if ( ! $upload ) {
			// PHP drops the whole body when it is bigger than post_max_size.
			if ( $this->body_too_big() ) {
				return $this->too_big();
			}
			$fields[] = 'file';
			return $this->invalid( $fields );
		}
		$error = isset( $upload['error'] ) ? (int) $upload['error'] : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return $this->too_big();
		}
		if ( UPLOAD_ERR_NO_FILE === $error ) {
			$fields[] = 'file';
		} elseif ( UPLOAD_ERR_OK !== $error ) {
			return $this->server_error();
		}
		if ( $fields ) {
			return $this->invalid( $fields );
		}

		$tmp  = isset( $upload['tmp_name'] ) ? (string) $upload['tmp_name'] : '';
		$size = isset( $upload['size'] ) ? (int) $upload['size'] : 0;
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) ) {
			return $this->invalid( array( 'file' ) );
		}
		if ( $size > FileRules::MAX_BYTES ) {
			return $this->too_big();
		}
		$content = $size > 0 ? file_get_contents( $tmp ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local temporary file.
		$check   = FileRules::check( isset( $upload['name'] ) ? (string) $upload['name'] : '', $size, false === $content ? null : $content );
		if ( ! $check['ok'] ) {
			if ( FileRules::ERROR_SIZE === $check['error'] ) {
				return $this->too_big();
			}
			if ( FileRules::ERROR_EMPTY === $check['error'] ) {
				return $this->invalid( array( 'file' ) );
			}
			return $this->wrong_type( $kinds );
		}
		if ( ! in_array( $check['kind'], $kinds, true ) ) {
			return $this->wrong_type( $kinds ); // For example a screenshot on stage 6.
		}

		if ( ! ItemRules::allows( $item['status'], ItemRules::ACTION_SAVE ) || StepService::file_locked( $item ) ) {
			return $this->locked( $item );
		}
		if ( (int) $item['lock_version'] !== $lock ) {
			return $this->refused( $item['id'] ); // Changed in another tab: nothing is stored.
		}
		if ( $this->work && $this->chapter && $this->work->locked_by( $item ) ) {
			return $this->activity_locked( $item ); // 0.6.0: the previous activity comes first.
		}
		$pin = $this->pin( $item ); // 0.6.0: pinned in the same UPDATE as the file.

		$stored = $this->store->put( $tmp );
		if ( null === $stored ) {
			return $this->server_error();
		}
		$file_id = $this->files->create( $item['id'], $item['user_id'], $item['course_id'], $stored, $check['name'], $check['mime'], $size, hash( 'sha256', (string) $content ) );
		if ( $file_id <= 0 ) {
			$this->store->delete( $stored );
			return $this->server_error();
		}
		$previous = $this->current_file( $item, $slot );
		$ok       = ProjectRules::SLOT_MAIN === $slot
			? $this->items->set_file( $item['id'], $item['user_id'], $lock, $file_id, $pin )
			: $this->items->set_slot_file( $item['id'], $item['user_id'], $lock, $slot, $file_id );
		if ( ! $ok ) {
			$this->files->mark_removed( $file_id );
			$this->store->delete( $stored );
			return $this->refused( $item['id'] );
		}
		if ( $previous > 0 ) {
			$this->retire( $previous );
		}
		$this->audit->log( (int) $item['user_id'], 'file_uploaded', 'file', $file_id, null, (string) $size );
		return $this->item_response( $item['id'] );
	}

	/**
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function remove( $request ) {
		list( $item ) = $this->checked_item( $request );
		if ( ! $item ) {
			return $this->not_found();
		}
		$fields = array();
		$lock   = $this->lock_version( $request, $fields );
		$slot   = $this->slot( $request, $fields );
		if ( $fields ) {
			return $this->invalid( $fields );
		}
		if ( ProjectRules::SLOT_MAIN !== $slot && ! Migrator::project_ready() ) {
			return $this->not_ready();
		}
		if ( ! ItemRules::allows( $item['status'], ItemRules::ACTION_SAVE ) || StepService::file_locked( $item ) ) {
			return $this->locked( $item );
		}
		$previous = $this->current_file( $item, $slot );
		if ( $previous <= 0 ) {
			return $this->item_response( $item['id'] ); // Nothing to remove.
		}
		$ok = ProjectRules::SLOT_MAIN === $slot
			? $this->items->set_file( $item['id'], $item['user_id'], $lock, 0 )
			: $this->items->set_slot_file( $item['id'], $item['user_id'], $lock, $slot, 0 );
		if ( ! $ok ) {
			return $this->refused( $item['id'] );
		}
		$this->retire( $previous );
		$this->audit->log( (int) $item['user_id'], 'file_removed', 'file', $previous );
		return $this->item_response( $item['id'] );
	}

	/**
	 * Prepares the download; serve_file() sends the bytes.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function download( $request ) {
		$id   = (int) $request['id'];
		$file = isset( $this->checked_files[ $id ] ) ? $this->checked_files[ $id ] : null;
		$path = $file ? $this->store->path( $file['stored_name'] ) : null;
		if ( ! $path || ! is_file( $path ) ) {
			return $this->not_found();
		}
		$this->send_path = $path;
		$response        = new \WP_REST_Response( null, 200 );
		foreach ( self::download_headers( $file['original_name'], $file['mime'], (int) filesize( $path ) ) as $name => $value ) {
			$response->header( $name, $value );
		}
		return $response;
	}

	/**
	 * Sends the file's bytes instead of JSON for a prepared download.
	 *
	 * @param bool              $served  Already served.
	 * @param \WP_HTTP_Response $result  Response.
	 * @param \WP_REST_Request  $request Request.
	 * @param \WP_REST_Server   $server  Server.
	 * @return bool
	 */
	public function serve_file( $served, $result, $request, $server ) {
		unset( $server );
		if ( $served || null === $this->send_path || ! $result instanceof \WP_HTTP_Response || 200 !== $result->get_status() ) {
			return $served;
		}
		if ( 1 !== preg_match( '#^/' . preg_quote( RestController::NAMESPACE_V1, '#' ) . '/files/\d+$#', (string) $request->get_route() ) ) {
			return $served;
		}
		$path            = $this->send_path;
		$this->send_path = null;
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		return true;
	}

	/**
	 * Headers for a download: always an attachment, never shown inline or sniffed.
	 *
	 * @param string $name Cleaned original name.
	 * @param string $mime Stored type.
	 * @param int    $size Bytes.
	 * @return array<string, string>
	 */
	public static function download_headers( $name, $mime, $size ) {
		$ascii = trim( (string) preg_replace( '/[^A-Za-z0-9._ -]+/', '_', (string) $name ) );
		if ( '' === $ascii ) {
			$ascii = 'evidence';
		}
		return array(
			'Content-Type'            => in_array( $mime, array( 'image/png', 'image/jpeg', 'image/webp' ), true ) ? $mime : 'application/octet-stream',
			'Content-Length'          => (string) (int) $size,
			'Content-Disposition'     => 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( (string) $name ),
			'X-Content-Type-Options'  => 'nosniff',
			'Content-Security-Policy' => "default-src 'none'; sandbox",
			'Cache-Control'           => 'no-store, private',
			'X-Robots-Tag'            => 'noindex, nofollow',
		);
	}

	/* ---------------- Helpers ---------------- */

	/**
	 * Deletes a file that the item no longer uses, unless it belongs to a submission (then the
	 * teacher may still need it and it is kept).
	 *
	 * @param int $file_id File id.
	 */
	private function retire( $file_id ) {
		if ( $this->files->in_any_submission( $file_id ) ) {
			return;
		}
		$file = $this->files->find( $file_id );
		if ( $file ) {
			$this->store->delete( $file['stored_name'] );
			$this->files->mark_removed( $file_id );
		}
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
	 * 0.6.0: the content version to pin with a file (activities, schema 11), 0 = none.
	 *
	 * @param array $item Item.
	 * @return int
	 */
	private function pin( $item ) {
		if ( ! $this->work || ! $this->chapter || ! Migrator::activities_v3_ready() || ! ItemRules::is_activity_key( $item['item_key'] ) ) {
			return 0;
		}
		$info = $this->work->item_version( $this->chapter, $item );
		return (int) $info['id'];
	}

	/**
	 * Item as sent to its owner (0.6.0: with its version and lock).
	 *
	 * @param array $item Item.
	 * @return array
	 */
	private function describe( $item ) {
		if ( $this->work && $this->chapter ) {
			return $this->work->describe( $item, $this->chapter );
		}
		return WorkService::public_item( $item );
	}

	/**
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
	 * lock_version from the form, JSON body or query: a whole number >= 0.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param string[]         $fields  Errors (by reference).
	 * @return int
	 */
	private function lock_version( $request, &$fields ) {
		$value = $request->get_param( 'lock_version' );
		if ( is_int( $value ) && $value >= 0 ) {
			return $value;
		}
		if ( is_string( $value ) && 1 === preg_match( '/^\d{1,9}$/', $value ) ) {
			return (int) $value;
		}
		$fields[] = 'lock_version';
		return 0;
	}

	/**
	 * "slot" from the form, JSON body or query: '' (the main file) or "x-" + an experiment id.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param string[]         $fields  Errors (by reference).
	 * @return string
	 */
	private function slot( $request, &$fields ) {
		$value = $request->get_param( 'slot' );
		if ( null === $value || '' === $value ) {
			return ProjectRules::SLOT_MAIN;
		}
		if ( ProjectRules::valid_slot( $value ) ) {
			return $value;
		}
		$fields[] = 'slot';
		return ProjectRules::SLOT_MAIN;
	}

	/**
	 * The file the item holds in a slot now (0 = none).
	 *
	 * @param array  $item Item.
	 * @param string $slot Slot.
	 * @return int
	 */
	private function current_file( $item, $slot ) {
		if ( ProjectRules::SLOT_MAIN === $slot ) {
			return (int) $item['file_id'];
		}
		$files = $this->items->slot_files( $item['id'] );
		return isset( $files[ $slot ] ) ? (int) $files[ $slot ] : 0;
	}

	/**
	 * Was the request body bigger than PHP's post_max_size (PHP then drops it)?
	 *
	 * @return bool
	 */
	private function body_too_big() {
		$length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
		$limit  = function_exists( 'wp_convert_hr_to_bytes' ) ? wp_convert_hr_to_bytes( (string) ini_get( 'post_max_size' ) ) : 0;
		return $limit > 0 && $length > $limit;
	}

	/**
	 * @param int $id Item id.
	 * @return \WP_REST_Response|\WP_Error
	 */
	private function item_response( $id ) {
		$item = $this->items->find( $id );
		if ( ! $item ) {
			return $this->not_found();
		}
		return new \WP_REST_Response( array( 'item' => $this->describe( $item ) ), 200 );
	}

	/**
	 * The update matched no row: locked now, or the version was old.
	 *
	 * @param int $id Item id.
	 * @return \WP_Error
	 */
	private function refused( $id ) {
		$item = $this->items->find( $id );
		if ( ! $item ) {
			return $this->not_found();
		}
		if ( ! ItemRules::allows( $item['status'], ItemRules::ACTION_SAVE ) ) {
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
	private function too_big() {
		return new \WP_Error( 'tq_file_too_big', __( 'The file is bigger than 5 MB.', 'tangnest-thinking-quest' ), array( 'status' => 413 ) );
	}

	/**
	 * @param string[] $kinds Kinds accepted here (0.4.0: stage 6 takes projects only).
	 * @return \WP_Error
	 */
	private function wrong_type( $kinds = array( FileRules::KIND_PROJECT, FileRules::KIND_IMAGE ) ) {
		if ( ! in_array( FileRules::KIND_IMAGE, $kinds, true ) ) {
			return new \WP_Error( 'tq_file_type', __( 'Only VEXcode VR projects (.vrblocks, .vrpython) can be attached here.', 'tangnest-thinking-quest' ), array( 'status' => 415 ) );
		}
		return new \WP_Error( 'tq_file_type', __( 'Only VEXcode VR projects (.vrblocks, .vrpython) and screenshots (.png, .jpg, .webp) can be attached.', 'tangnest-thinking-quest' ), array( 'status' => 415 ) );
	}

	/**
	 * @return \WP_Error
	 */
	private function server_error() {
		return new \WP_Error( 'tq_file_not_saved', __( 'The file could not be saved. Please try again.', 'tangnest-thinking-quest' ), array( 'status' => 500 ) );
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
	 * Before migration 8.
	 *
	 * @return \WP_Error
	 */
	private function not_ready() {
		return new \WP_Error( 'tq_not_ready', __( 'The chapter is being updated. Please try again in a few minutes.', 'tangnest-thinking-quest' ), array( 'status' => 503 ) );
	}
}
