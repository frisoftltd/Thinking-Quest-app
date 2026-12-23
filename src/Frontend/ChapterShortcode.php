<?php
/**
 * [tangnest_thinking_quest chapter="chapter-01"]
 *
 * Works inside the mapped lesson or on a normal page, always with the same check against the
 * mapped course (a public Tutor course does not bypass it).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Install\Migrations\Migration002Seed;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Rest\RestController;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ChapterShortcode {

	const TAG    = 'tangnest_thinking_quest';
	const HANDLE = 'tq-chapter';
	const CSS    = 'assets/src/styles/chapter.css';
	const JS     = 'assets/src/learner/chapter.js';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ProgressRepository */
	private $progress;

	/** @var AccessService */
	private $access;

	/** @var bool Inline CSS already printed in this request. */
	private $inline_css_printed = false;

	/** @var bool Inline JS already printed in this request. */
	private $inline_js_printed = false;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ProgressRepository $progress, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->progress = $progress;
		$this->access   = $access;
	}

	public function register() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'prepare_page' ), 1 );
	}

	/**
	 * Before any output: no caching and assets only on pages that use the shortcode.
	 */
	public function prepare_page() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post || ! has_shortcode( (string) $post->post_content, self::TAG ) ) {
			return;
		}
		$this->no_cache();
		nocache_headers();
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function enqueue() {
		wp_enqueue_style( self::HANDLE, TQ_PLUGIN_URL . self::CSS, array(), TQ_VERSION );
		if ( Settings::show_test_panel() ) {
			wp_enqueue_script( self::HANDLE, TQ_PLUGIN_URL . self::JS, array(), TQ_VERSION, true );
		}
	}

	private function no_cache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}

	/**
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ) {
		$this->no_cache(); // Fallback when prepare_page() did not see the shortcode.

		$atts = shortcode_atts(
			array(
				'chapter'   => Migration002Seed::CHAPTER_SLUG,
				'programme' => Migration002Seed::PROGRAMME_SLUG,
			),
			$atts,
			self::TAG
		);

		$chapter = $this->chapters->find_by_slug( sanitize_key( $atts['programme'] ), sanitize_key( $atts['chapter'] ) );
		if ( ! $chapter || ! $this->access->can_view_chapter( $chapter ) ) {
			return $this->inline_css() . $this->denied();
		}

		$user    = wp_get_current_user();
		$subject = $this->access->subject_for_chapter( $chapter );
		$mapped  = ChapterRepository::is_mapped( $chapter );

		// An enrolled learner gets their progress record created when missing.
		$record = null;
		if ( $mapped && $subject->is_enrolled ) {
			$record = $this->progress->create_if_missing( $chapter['tutor_course_id'], $subject->user_id, $chapter['id'] );
		}

		ob_start();
		?>
		<div class="tq-chapter" data-tq-chapter="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php echo $this->config_attr( $chapter, $subject, $record ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in config_attr(). ?>>
			<div class="tq-chapter__badge"><?php esc_html_e( 'Thinking Quest', 'tangnest-thinking-quest' ); ?></div>
			<h2 class="tq-chapter__title"><?php echo esc_html( $chapter['title'] ); ?></h2>
			<p class="tq-chapter__who">
				<?php
				printf(
					/* translators: 1: user display name, 2: role(s). */
					esc_html__( 'Signed in as %1$s (%2$s)', 'tangnest-thinking-quest' ),
					'<strong>' . esc_html( $user->display_name ) . '</strong>',
					esc_html( $this->access->role_label( $subject ) )
				);
				?>
			</p>
			<?php if ( $record ) : ?>
				<p class="tq-chapter__record">
					<?php
					/* translators: %d: progress record number. */
					printf( esc_html__( 'Your progress record number: %d', 'tangnest-thinking-quest' ), (int) $record['id'] );
					?>
				</p>
			<?php endif; ?>
			<?php if ( ! $mapped ) : ?>
				<p class="tq-chapter__note"><?php esc_html_e( 'This chapter is not mapped to a Tutor LMS lesson yet. Only administrators can see it.', 'tangnest-thinking-quest' ); ?></p>
			<?php endif; ?>
			<p class="tq-chapter__placeholder"><?php esc_html_e( 'The chapter activities will appear here in a later phase.', 'tangnest-thinking-quest' ); ?></p>
			<?php
			if ( Settings::show_test_panel() ) {
				$this->test_panel( $chapter, $subject, $record );
			}
			?>
		</div>
		<?php
		$html = (string) ob_get_clean();
		return $this->inline_css() . $html . $this->inline_js();
	}

	/**
	 * Short message with no chapter details.
	 *
	 * @return string
	 */
	private function denied() {
		return '<div class="tq-chapter tq-chapter--denied"><p>' . esc_html__( 'This activity is not available for your account.', 'tangnest-thinking-quest' ) . '</p></div>';
	}

	/**
	 * data-tq-config attribute (JSON), read by chapter.js. Only for the test panel.
	 *
	 * @param array                              $chapter Chapter.
	 * @param \Tangnest\ThinkingQuest\Access\Subject $subject Subject.
	 * @param array|null                         $record  Own record.
	 * @return string
	 */
	private function config_attr( $chapter, $subject, $record ) {
		if ( ! Settings::show_test_panel() ) {
			return '';
		}
		$mapped = ChapterRepository::is_mapped( $chapter );
		$config = array(
			'restUrl'   => esc_url_raw( rest_url( RestController::NAMESPACE_V1 . '/' ) ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'chapterId' => $chapter['id'],
			'recordId'  => $record ? $record['id'] : 0,
			'courseId'  => $chapter['tutor_course_id'],
			'lessonId'  => $mapped ? $chapter['tutor_lesson_id'] : 0, // Only ever the mapped lesson.
			'isAdmin'   => $subject->is_admin,
			'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
			'tutor'     => $mapped ? $this->adapter->ajax_nonce() : null,
			'i18n'      => $this->strings(),
		);
		return ' data-tq-config="' . esc_attr( (string) wp_json_encode( $config ) ) . '"';
	}

	/**
	 * @param array                              $chapter Chapter.
	 * @param \Tangnest\ThinkingQuest\Access\Subject $subject Subject.
	 * @param array|null                         $record  Own record.
	 */
	private function test_panel( $chapter, $subject, $record ) {
		$mapped = ChapterRepository::is_mapped( $chapter );
		?>
		<div class="tq-test-panel">
			<h3><?php esc_html_e( 'Phase 1 test panel', 'tangnest-thinking-quest' ); ?></h3>
			<p class="tq-test-panel__hint"><?php esc_html_e( 'Each button sends one real request and shows the HTTP status.', 'tangnest-thinking-quest' ); ?></p>
			<div class="tq-test-panel__row">
				<button type="button" data-tq-test="read-chapter"><?php esc_html_e( 'Read this chapter', 'tangnest-thinking-quest' ); ?></button>
			</div>
			<div class="tq-test-panel__row">
				<label>
					<?php esc_html_e( 'Record number', 'tangnest-thinking-quest' ); ?>
					<input type="number" min="1" step="1" data-tq-record-input value="<?php echo esc_attr( $record ? (string) $record['id'] : '' ); ?>">
				</label>
				<button type="button" data-tq-test="read-record"><?php esc_html_e( 'Read a record by number', 'tangnest-thinking-quest' ); ?></button>
			</div>
			<div class="tq-test-panel__row">
				<button type="button" data-tq-test="change-mapping"<?php disabled( $subject->is_admin || ! $mapped ); ?>><?php esc_html_e( 'Try to change the mapping', 'tangnest-thinking-quest' ); ?></button>
				<?php if ( $subject->is_admin ) : ?>
					<span class="tq-test-panel__muted"><?php esc_html_e( 'Disabled for administrators: the change would be allowed.', 'tangnest-thinking-quest' ); ?></span>
				<?php elseif ( ! $mapped ) : ?>
					<span class="tq-test-panel__muted"><?php esc_html_e( 'Needs a mapped chapter.', 'tangnest-thinking-quest' ); ?></span>
				<?php endif; ?>
			</div>
			<div class="tq-test-panel__row">
				<button type="button" data-tq-test="no-nonce"><?php esc_html_e( 'Send a request without a nonce', 'tangnest-thinking-quest' ); ?></button>
			</div>
			<div class="tq-test-panel__row">
				<button type="button" data-tq-test="complete-lesson"<?php disabled( ! $mapped ); ?>><?php esc_html_e( 'Try to complete this lesson (sync_video_playback)', 'tangnest-thinking-quest' ); ?></button>
				<span class="tq-test-panel__muted"><?php esc_html_e( 'Only ever sent for the mapped lesson.', 'tangnest-thinking-quest' ); ?></span>
			</div>
			<ol class="tq-test-panel__output" aria-live="polite"></ol>
		</div>
		<?php
	}

	/**
	 * Inline CSS (before the markup) when the stylesheet was not enqueued, for example when
	 * Tutor loads the lesson content by AJAX. NOT VERIFIED on staging.
	 *
	 * @return string
	 */
	private function inline_css() {
		if ( $this->inline_css_printed || wp_style_is( self::HANDLE, 'enqueued' ) || wp_style_is( self::HANDLE, 'done' ) ) {
			return '';
		}
		$this->inline_css_printed = true;
		$css                      = $this->read_asset( self::CSS );
		return '' !== $css ? '<style id="tq-chapter-inline-css">' . $css . '</style>' : '';
	}

	/**
	 * Inline JS (after the markup, so it finds the panel) when the script was not enqueued.
	 * NOT VERIFIED on staging.
	 *
	 * @return string
	 */
	private function inline_js() {
		if ( $this->inline_js_printed || ! Settings::show_test_panel() || wp_script_is( self::HANDLE, 'enqueued' ) || wp_script_is( self::HANDLE, 'done' ) ) {
			return '';
		}
		$this->inline_js_printed = true;
		$js                      = $this->read_asset( self::JS );
		return '' !== $js ? '<script id="tq-chapter-inline-js">' . $js . '</script>' : '';
	}

	/**
	 * @param string $relative Path inside the plugin.
	 * @return string
	 */
	private function read_asset( $relative ) {
		$file = TQ_PLUGIN_DIR . $relative;
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$content = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		// Our own files; make sure they cannot close the tag early.
		return str_ireplace( array( '</style', '</script' ), array( '<\/style', '<\/script' ), $content );
	}

	/**
	 * Strings for chapter.js.
	 *
	 * @return array<string, string>
	 */
	private function strings() {
		return array(
			'status'             => __( 'HTTP %s', 'tangnest-thinking-quest' ),
			'networkError'       => __( 'The request could not be sent.', 'tangnest-thinking-quest' ),
			'chapterAllowed'     => __( 'Allowed: you can read this chapter.', 'tangnest-thinking-quest' ),
			'chapterRefused'     => __( 'Refused: you cannot read this chapter.', 'tangnest-thinking-quest' ),
			'recordMissing'      => __( 'Type a record number first.', 'tangnest-thinking-quest' ),
			'recordAllowed'      => __( 'Allowed: you can see record %s.', 'tangnest-thinking-quest' ),
			'recordRefused'      => __( 'Refused: record %s is not visible to you, or it does not exist (same answer on purpose).', 'tangnest-thinking-quest' ),
			'mappingRefused'     => __( 'Refused, as expected. Nothing was changed.', 'tangnest-thinking-quest' ),
			'mappingAllowed'     => __( 'Unexpected: the mapping change was allowed.', 'tangnest-thinking-quest' ),
			'noNonceRefused'     => __( 'Refused, as expected: without a nonce the request counts as a guest.', 'tangnest-thinking-quest' ),
			'noNonceAllowed'     => __( 'Unexpected: the request without a nonce was allowed.', 'tangnest-thinking-quest' ),
			'lessonNotMapped'    => __( 'This chapter has no mapped lesson, so the test was not sent.', 'tangnest-thinking-quest' ),
			'lessonSent'         => __( 'Tutor answered the completion request.', 'tangnest-thinking-quest' ),
			'lessonBlocked'      => __( 'Real completion state after reload: NOT completed. Blocked, as expected.', 'tangnest-thinking-quest' ),
			'lessonCompleted'    => __( 'Real completion state after reload: COMPLETED. The guard did not block it.', 'tangnest-thinking-quest' ),
			'lessonStateUnknown' => __( 'The completion state could not be reloaded.', 'tangnest-thinking-quest' ),
			'otherStatus'        => __( 'Unexpected answer.', 'tangnest-thinking-quest' ),
		);
	}
}
