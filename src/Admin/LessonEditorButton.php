<?php
/**
 * "Add Thinking Quest Chapter" button in Tutor LMS's course-builder lesson editor.
 *
 * Tutor 4.2.5 offers no hook, filter or JS slot for editor buttons (its TinyMCE plugins and
 * toolbars are fixed in the React bundle). Both builders (wp-admin admin.php?page=create-course
 * and the Pro front-end dashboard/create-course) fire tutor_before_course_builder_load, so a
 * small script is enqueued there. It places the button next to "Add H5P Content" (or next to
 * "Add Media") inside the lesson modal, the same DOM approach Tutor uses for its H5P button.
 * When Tutor's markup changes, the button simply does not appear. Users with tq_manage only.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Admin;

use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Frontend\ChapterShortcode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LessonEditorButton {

	const HANDLE = 'tq-lesson-editor-button';
	const JS     = 'assets/src/teacher/lesson-editor-button.js';

	/** @var ChapterRepository */
	private $chapters;

	/** @var ChapterShortcode */
	private $shortcode;

	public function __construct( ChapterRepository $chapters, ChapterShortcode $shortcode ) {
		$this->chapters  = $chapters;
		$this->shortcode = $shortcode;
	}

	/** @var bool Enqueued in this request. */
	private $done = false;

	public function register() {
		// Fired by Tutor right before it prints either course builder (after its own enqueue at 10).
		add_action( 'tutor_before_course_builder_load', array( $this, 'enqueue' ), 20 );
		// Second entry point: Tutor's front-end dashboard create-course template
		// (templates/dashboard/create-course.php:25), in case a builder is served from there.
		add_action( 'tutor_frontend_course_builder', array( $this, 'enqueue' ), 5 );
	}

	public function enqueue() {
		if ( $this->done || ! current_user_can( Capabilities::MANAGE ) ) {
			return;
		}

		$chapters = array();
		// 0.7.0: published chapters only (the placeholders for chapters 2 to 6 are left out).
		foreach ( $this->chapters->published() as $chapter ) {
			$chapters[] = array(
				'title'     => $chapter['title'],
				'shortcode' => $this->shortcode->shortcode_for( $chapter ),
			);
		}
		if ( ! $chapters ) {
			return;
		}

		$config = array(
			'chapters' => $chapters,
			'i18n'     => array(
				'button'   => __( 'Add Thinking Quest Chapter', 'tangnest-thinking-quest' ),
				'choose'   => __( 'Choose a chapter', 'tangnest-thinking-quest' ),
				'inserted' => __( 'Chapter shortcode added to the lesson content.', 'tangnest-thinking-quest' ),
				'noEditor' => __( 'Click into the lesson content first, then try again.', 'tangnest-thinking-quest' ),
			),
		);

		$this->done = true;
		wp_enqueue_script( self::HANDLE, TQ_PLUGIN_URL . self::JS, array(), TQ_VERSION, true );
		wp_add_inline_script( self::HANDLE, 'window.tqLessonEditor = ' . wp_json_encode( $config ) . ';', 'before' );
	}
}
