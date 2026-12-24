<?php
/**
 * Chapter work for the current user: published content plus, for the enrolled learner only,
 * their own three activity items (created when missing). Used by the REST API and the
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
		$mapped  = ChapterRepository::is_mapped( $chapter );

		// Only the enrolled learner gets items, and only their own. Everyone else previews.
		if ( $mapped && $subject->is_enrolled && ! $subject->is_guest() ) {
			$keys  = $version ? array_values( array_intersect( ContentRepository::activity_keys( $version['content'] ), ItemRules::ITEM_KEYS ) ) : array();
			$items = $keys ? $this->items->ensure( (int) $chapter['tutor_course_id'], $subject->user_id, (int) $chapter['id'], $keys ) : array();
			return array(
				'mode'    => self::MODE_LEARNER,
				'version' => $version,
				'items'   => $items,
			);
		}

		return array(
			'mode'    => self::MODE_PREVIEW,
			'version' => $version,
			'items'   => array(),
		);
	}

	/**
	 * Item as sent to its owner (never to anyone else).
	 *
	 * @param array $item Item.
	 * @return array
	 */
	public static function public_item( $item ) {
		$file_id = isset( $item['file_id'] ) ? (int) $item['file_id'] : 0;
		$saved   = null !== $item['draft'] || $file_id > 0; // 0.3.6: an uploaded file counts as saved work.
		$draft   = null !== $item['draft'] ? $item['draft'] : ResponseValidator::empty_response();
		return array(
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
