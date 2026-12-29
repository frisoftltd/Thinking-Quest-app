<?php
/**
 * Chapter work for the current user: published content plus, for the enrolled learner only,
 * their own items (three activities and, since 0.4.0, seven project stages; created when
 * missing). Used by the REST API and the
 * chapter home, so both show the same state.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Subject;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\FileRepository;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WorkService {

	const MODE_LEARNER = 'learner';
	const MODE_PREVIEW = 'preview';

	/** @var ContentRepository */
	private $content;

	/** @var ItemRepository */
	private $items;

	/** @var AccessService */
	private $access;

	public function __construct( ContentRepository $content, ItemRepository $items, AccessService $access ) {
		$this->content = $content;
		$this->items   = $items;
		$this->access  = $access;
	}

	/**
	 * The caller has already checked that the user may view the chapter.
	 *
	 * @param array   $chapter Chapter.
	 * @param Subject $subject Subject for the chapter.
	 * @return array{mode: string, version: array|null, items: array<string, array>}
	 */
	public function context( $chapter, Subject $subject ) {
		// 0.3.1: no content and no items until migrations 1-6 have finished.
		$version = Migrator::work_ready() ? $this->content->published_for( $chapter ) : null;
		$v3      = $version ? $this->content->activity_version_for( $chapter ) : null; // 0.6.0
		$mapped  = ChapterRepository::is_mapped( $chapter );

		// Only the enrolled learner gets items, and only their own. Everyone else previews.
		if ( $mapped && $subject->is_enrolled && ! $subject->is_guest() ) {
			$keys  = $version ? self::item_keys( $version['content'] ) : array();
			$items = $keys ? $this->items->ensure( (int) $chapter['tutor_course_id'], $subject->user_id, (int) $chapter['id'], $keys ) : array();
			return array(
				'mode'             => self::MODE_LEARNER,
				'version'          => $version,
				'activity_version' => $v3,
				'items'            => $items,
			);
		}

		return array(
			'mode'             => self::MODE_PREVIEW,
			'version'          => $version,
			'activity_version' => $v3,
			'items'            => array(),
		);
	}

	/**
	 * The content version an item uses (0.6.0). For activities: version 3 or the old version
	 * by ActivityVersion::effective(); for project stages: the published version.
	 *
	 * @param array $chapter Chapter.
	 * @param array $item    Item.
	 * @return array{id: int, version: array|null, v3: bool, activity: array|null}
	 */
	public function item_version( $chapter, $item ) {
		$old = $this->content->published_for( $chapter );
		$out = array(
			'id'       => $old ? $old['id'] : 0,
			'version'  => $old,
			'v3'       => false,
			'activity' => null,
		);
		if ( ! ItemRules::is_activity_key( $item['item_key'] ) ) {
			return $out;
		}
		$new = $this->content->activity_version_for( $chapter );
		$id  = ActivityVersion::effective( $item, $out['id'], $new ? $new['id'] : 0 );
		if ( $new && $id === $new['id'] ) {
			$ver = $new;
		} elseif ( $id === $out['id'] ) {
			$ver = $old;
		} else {
			$ver = $this->content->version( $chapter, $id );
			if ( ! $ver ) {
				$ver = $old;
				$id  = $out['id'];
			}
		}
		$out['id']       = $id;
		$out['version']  = $ver;
		$out['v3']       = ContentRepository::is_v3( $ver );
		$out['activity'] = ContentRepository::activity( $ver, $item['item_key'] );
		return $out;
	}

	/**
	 * Which activity must be submitted before this item opens (0.6.0); 0 = open. Below schema 11
	 * nothing is locked.
	 *
	 * @param array      $item     Item.
	 * @param array|null $siblings The learner's items in the chapter, keyed by item_key.
	 * @return int
	 */
	public function locked_by( $item, $siblings = null ) {
		if ( ! Migrator::activities_v3_ready() || ! ItemRules::is_activity_key( $item['item_key'] ) || ActivityVersion::has_work( $item ) ) {
			return 0;
		}
		if ( null === $siblings ) {
			$siblings = $this->items->for_learner( $item['course_id'], $item['user_id'], $item['chapter_id'] );
		}
		return ActivityVersion::locked_by( $item['item_key'], $siblings );
	}

	/**
	 * Item as sent to its owner, with its content version and lock (0.6.0).
	 *
	 * @param array      $item     Item.
	 * @param array      $chapter  Chapter.
	 * @param array|null $siblings The learner's items in the chapter, when already loaded.
	 * @return array
	 */
	public function describe( $item, $chapter, $siblings = null ) {
		return self::public_item( $item, $this->item_version( $chapter, $item ), $this->locked_by( $item, $siblings ) );
	}

	/**
	 * The item keys a content version needs: its activities and, from schema 9 (0.4.0), the
	 * project stages when the content has a project.
	 *
	 * @param array $content Content.
	 * @return string[]
	 */
	public static function item_keys( $content ) {
		$keys = array_values( array_intersect( ContentRepository::activity_keys( $content ), ItemRules::ITEM_KEYS ) );
		if ( Migrator::project_ready() ) {
			$keys = array_merge( $keys, array_values( array_intersect( ContentRepository::stage_keys( $content ), ItemRules::STAGE_KEYS ) ) );
		}
		return $keys;
	}

	/**
	 * Project state for the learner's screens (0.4.0). unlocked: stages can be submitted.
	 *
	 * @param array<string, array> $items Items keyed by item_key.
	 * @return array{unlocked: bool, verified: int, total: int}
	 */
	public static function project_summary( $items ) {
		$statuses = ProjectRules::statuses( $items );
		return array(
			'unlocked' => ProjectRules::unlocked( $statuses ),
			'verified' => ProjectRules::verified_stages( $statuses ),
			'total'    => count( ItemRules::STAGE_KEYS ),
		);
	}

	/**
	 * Item as sent to its owner (never to anyone else).
	 *
	 * @param array      $item   Item.
	 * @param array|null $info   0.6.0: item_version() result (activities).
	 * @param int        $locked 0.6.0: locked_by() result.
	 * @return array
	 */
	public static function public_item( $item, $info = null, $locked = 0 ) {
		$file_id = isset( $item['file_id'] ) ? (int) $item['file_id'] : 0;
		$stage   = ProjectRules::stage( $item['item_key'] );
		$slots   = $stage && ProjectRules::TOOL_EXPERIMENTS === $stage['tool'] ? FileRepository::slot_meta( (int) $item['id'] ) : array();
		$saved   = null !== $item['draft'] || $file_id > 0 || $slots; // 0.3.6: an uploaded file counts as saved work.
		$v3      = ! $stage && $info && $info['v3'] && $info['activity'];
		if ( $stage ) {
			$empty = StageValidator::empty_response( $item['item_key'] );
		} elseif ( $v3 ) {
			$empty = ActivityV3Validator::empty_response( (string) $info['activity']['flow'] );
		} else {
			$empty = ResponseValidator::empty_response();
		}
		$draft = null !== $item['draft'] ? $item['draft'] : $empty;
		if ( $v3 && ! ActivityVersion::is_v3_draft( $draft ) ) {
			$draft = $empty; // An empty old-shape draft: nothing to keep.
		}
		$out     = array(
			'id'            => $item['id'],
			'key'           => $item['item_key'],
			'status'        => $item['status'],
			'state'         => ItemRules::display_state( $item['status'], $saved ),
			'draft'         => $draft,
			'lock_version'  => $item['lock_version'],
			'submission_id' => $item['current_submission_id'],
			'saved_at'      => $saved ? self::iso( $item['updated_at'] ) : null,
			'file'          => $file_id > 0 ? FileRepository::public_meta( $file_id ) : null,
		);
		if ( ! $stage && $info ) {
			$out['content_version']    = $v3 ? 3 : 2; // Version 1 has the version 2 shape.
			$out['content_version_id'] = (int) $info['id'];
			$out['locked']             = (int) $locked;
		}
		if ( $stage && ProjectRules::TOOL_EXPERIMENTS === $stage['tool'] ) {
			$out['files'] = (object) $slots; // 0.4.0: experiment files, slot => file (a JSON object).
		}
		$out['reviews'] = self::public_reviews( (int) $item['id'] );
		if ( StepService::active() && StepRules::steps_for( $item['item_key'] ) ) {
			// 0.9.0: each step's state, the teacher's latest comment and an open question.
			$item['has_saved'] = $saved;
			$out['steps']      = (object) StepService::learner_steps( $item, StepService::load( array( (int) $item['id'] ) ) );
		}
		return $out;
	}

	/**
	 * The teacher's reviews of an item as its owner sees them, oldest first: decision, comment
	 * and time; never who reviewed. Empty below schema 10. (0.5.0)
	 *
	 * @param int $item_id Item id.
	 * @return array[]
	 */
	public static function public_reviews( $item_id ) {
		if ( $item_id <= 0 || ! Migrator::review_ready() ) {
			return array();
		}
		$out = array();
		foreach ( ReviewRepository::for_item( $item_id ) as $review ) {
			$out[] = array(
				'decision'   => $review['decision'],
				'comment'    => $review['comment'],
				'created_at' => self::iso( $review['created_at'] ),
			);
			if ( '' !== $review['step'] ) {
				$out[ count( $out ) - 1 ]['step'] = $review['step']; // 0.9.0
			}
		}
		return $out;
	}

	/**
	 * @param array<string, array> $items Items.
	 * @param int                  $total Number of activities.
	 * @return array{submitted: int, verified: int, total: int}
	 */
	public static function counts( $items, $total ) {
		$submitted = 0;
		$verified  = 0;
		foreach ( $items as $item ) {
			if ( ! ItemRules::is_activity_key( $item['item_key'] ) ) {
				continue; // 0.4.0: project stages are counted by project_summary().
			}
			if ( ItemRules::counts_as_submitted( $item['status'] ) ) {
				$submitted++;
			}
			if ( ItemRules::STATUS_VERIFIED === $item['status'] ) {
				$verified++;
			}
		}
		return array(
			'submitted' => $submitted,
			'verified'  => $verified,
			'total'     => (int) $total,
		);
	}

	/**
	 * MySQL UTC datetime to ISO 8601 (the browser shows local time).
	 *
	 * @param string $mysql UTC datetime.
	 * @return string|null
	 */
	public static function iso( $mysql ) {
		if ( ! is_string( $mysql ) || '' === $mysql || 0 === strpos( $mysql, '0000' ) ) {
			return null;
		}
		return str_replace( ' ', 'T', $mysql ) . 'Z';
	}
}
