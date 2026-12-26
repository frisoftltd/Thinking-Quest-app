<?php
/**
 * Full-area layout for a chapter's MAPPED lesson in the Tutor LMS 4.x learning area.
 *
 * Only Tutor's own filters and a body class are used (no Tutor calls, no Tutor file edits):
 * - body_class adds "tq-chapter-lesson" (CSS in assets/src/styles/chapter.css is scoped to it);
 * - tutor_lesson_single_nav_items (classes/Lesson.php:1105) keeps only "overview", so the tab
 *   bar is not printed (templates/learning-area/lesson/content.php:83);
 * - tutor_learning_area_lesson_mark_as_complete (templates/learning-area/lesson/footer.php:77)
 *   hides "Mark as Complete" (the completion guard blocks completion anyway).
 * Previous/Next and the course sidebar stay; since 0.3.3 chapter.css hides Tutor's top bar and
 * our bar takes its place (back button, course menu). Other lessons are unchanged.
 * 0.7.0 (schema 12): body class "tq-ws" too; workspace.css then hides Tutor's course sidebar on
 * this lesson only, and our learner menu (with "Course lessons" to open Tutor's list) takes it over.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LessonLayout {

	const BODY_CLASS = 'tq-chapter-lesson';

	/** 0.7.0: added with BODY_CLASS once Migration012 has finished. */
	const WS_CLASS = 'tq-ws';

	/** @var ChapterRepository */
	private $chapters;

	/** @var array<int, bool> Mapped-lesson answers per post id (request cache). */
	private $cache = array();

	public function __construct( ChapterRepository $chapters ) {
		$this->chapters = $chapters;
	}

	public function register() {
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'tutor_lesson_single_nav_items', array( $this, 'nav_items' ), 20 );
		add_filter( 'tutor_learning_area_lesson_mark_as_complete', array( $this, 'mark_as_complete' ), 20 );
	}

	/**
	 * Is this post the mapped lesson of a chapter?
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public function is_mapped_lesson( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return false;
		}
		if ( ! array_key_exists( $post_id, $this->cache ) ) {
			$chapter                 = $this->chapters->find_by_lesson( $post_id );
			$this->cache[ $post_id ] = $chapter && ChapterRepository::is_mapped( $chapter );
		}
		return $this->cache[ $post_id ];
	}

	/**
	 * The lesson being shown: the current post (also set by Tutor's AJAX lesson load), else the
	 * queried object.
	 *
	 * @return int
	 */
	private function current_lesson_id() {
		$id = (int) get_the_ID();
		return $id > 0 ? $id : (int) get_queried_object_id();
	}

	/**
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( is_singular() && $this->is_mapped_lesson( (int) get_queried_object_id() ) ) {
			$classes[] = self::BODY_CLASS;
			// 0.7.0: the learner menu replaces Tutor's course sidebar on this lesson (schema 12).
			if ( Migrator::workspace_ready() ) {
				$classes[] = self::WS_CLASS;
			}
		}
		return $classes;
	}

	/**
	 * Only the Overview item on the mapped lesson, so Tutor prints no tab bar.
	 *
	 * @param array $items Nav items keyed by id (overview, files, comments, ...).
	 * @return array
	 */
	public function nav_items( $items ) {
		if ( ! is_array( $items ) || ! isset( $items['overview'] ) || ! $this->is_mapped_lesson( $this->current_lesson_id() ) ) {
			return $items;
		}
		return array( 'overview' => $items['overview'] );
	}

	/**
	 * No "Mark as Complete" button on the mapped lesson.
	 *
	 * @param string $html Button form HTML.
	 * @return string
	 */
	public function mark_as_complete( $html ) {
		return $this->is_mapped_lesson( $this->current_lesson_id() ) ? '' : $html;
	}
}
