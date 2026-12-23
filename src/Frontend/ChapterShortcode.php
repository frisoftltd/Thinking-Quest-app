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
use Tangnest\ThinkingQuest\Content\ChapterOutline;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Domain\WorkService;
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

	// 0.3.0 learner screens.
	const WORK_HANDLE  = 'tq-work';
	const WORK_CSS     = 'assets/src/styles/work.css';
	const WORK_JS      = 'assets/src/learner/work.js';
	const ROUTE_HANDLE = 'tq-route-math';
	const ROUTE_JS     = 'assets/src/shared/route-math.js';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ProgressRepository */
	private $progress;

	/** @var AccessService */
	private $access;

	/** @var WorkService */
	private $work;

	/** @var ChapterHome */
	private $home;

	/** @var bool Inline CSS already printed in this request. */
	private $inline_css_printed = false;

	/** @var bool Inline JS already printed in this request. */
	private $inline_js_printed = false;

	/** @var ShortcodeNormalizer */
	private $normalizer;

	/** @var array<int, array|null> Auto-insert chapter per lesson id (request cache). */
	private $auto_cache = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ProgressRepository $progress, AccessService $access, WorkService $work ) {
		$this->adapter    = $adapter;
		$this->chapters   = $chapters;
		$this->progress   = $progress;
		$this->access     = $access;
		$this->work       = $work;
		$this->home       = new ChapterHome();
		$this->normalizer = new ShortcodeNormalizer( self::TAG );
	}

	public function register() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'prepare_page' ), 1 );

		// Repair our tag before wptexturize (10) and do_shortcode (11); optionally add the chapter.
		add_filter( 'the_content', array( $this, 'filter_content' ), 9 );
		// Tutor's legacy/AJAX lesson output: render our tag if it is still raw (our tag only).
		add_filter( 'tutor_lesson/single/content', array( $this, 'fallback_render' ), 20 );
		// Keep Tutor's Overview tab visible when the chapter is added automatically to an empty lesson.
		add_filter( 'tutor_has_lesson_content', array( $this, 'has_lesson_content' ), 20, 2 );
	}

	/**
	 * Before any output: no caching and assets only on pages that show the chapter.
	 */
	public function prepare_page() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$uses_shortcode = has_shortcode( $this->normalizer->normalize( (string) $post->post_content ), self::TAG );
		if ( ! $uses_shortcode && ! $this->auto_chapter_for( (int) $post->ID ) ) {
			return;
		}
		$this->no_cache();
		nocache_headers();
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * the_content, priority 9: repair our tag; add the chapter to its mapped lesson when the
	 * setting is on and the lesson does not already contain our shortcode.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function filter_content( $content ) {
		if ( ! is_string( $content ) ) {
			return $content;
		}
		$content = $this->normalizer->normalize( $content );

		$post = get_post();
		if ( $post instanceof \WP_Post && ! $this->normalizer->contains( $content ) ) {
			$chapter = $this->auto_chapter_for( (int) $post->ID );
			if ( $chapter ) {
				$content .= "\n\n" . $this->shortcode_for( $chapter ) . "\n";
			}
		}
		return $content;
	}

	/**
	 * Fallback for Tutor output that did not pass through do_shortcode: run OUR tag only.
	 *
	 * @param string $html Lesson HTML.
	 * @return string
	 */
	public function fallback_render( $html ) {
		if ( ! is_string( $html ) || ! $this->normalizer->contains( $html ) ) {
			return $html;
		}
		$html   = $this->normalizer->normalize( $html );
		$regex  = get_shortcode_regex( array( self::TAG ) );
		$result = preg_replace_callback( '/' . $regex . '/', 'do_shortcode_tag', $html );
		return null === $result ? $html : $result;
	}

	/**
	 * @param mixed $has       Tutor's value.
	 * @param int   $lesson_id Lesson id.
	 * @return mixed
	 */
	public function has_lesson_content( $has, $lesson_id = 0 ) {
		if ( $has ) {
			return $has;
		}
		return $this->auto_chapter_for( (int) $lesson_id ) ? true : $has;
	}

	/**
	 * Chapter to add automatically to this lesson, or null (setting off, not a mapped lesson,
	 * or not a front-end view).
	 *
	 * @param int $post_id Post id.
	 * @return array|null
	 */
	private function auto_chapter_for( $post_id ) {
		if ( $post_id <= 0 || ! Settings::auto_show_in_lesson() ) {
			return null;
		}
		if ( ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return null;
		}
		if ( ! array_key_exists( $post_id, $this->auto_cache ) ) {
			$chapter                      = $this->chapters->find_by_lesson( $post_id );
			$this->auto_cache[ $post_id ] = ( $chapter && ChapterRepository::is_mapped( $chapter ) ) ? $chapter : null;
		}
		return $this->auto_cache[ $post_id ];
	}

	/**
	 * Shortcode text for a chapter (straight quotes, plain spaces).
	 *
	 * @param array $chapter Chapter.
	 * @return string
	 */
	public function shortcode_for( $chapter ) {
		$programme = $this->chapters->programme_slug( (int) $chapter['programme_id'] );
		$text      = '[' . self::TAG . ' chapter="' . $chapter['slug'] . '"';
		if ( '' !== $programme && Migration002Seed::PROGRAMME_SLUG !== $programme ) {
			$text .= ' programme="' . $programme . '"';
		}
		return $text . ']';
	}

	public function enqueue() {
		wp_enqueue_style( self::HANDLE, TQ_PLUGIN_URL . self::CSS, array(), TQ_VERSION );
		wp_enqueue_style( self::WORK_HANDLE, TQ_PLUGIN_URL . self::WORK_CSS, array(), TQ_VERSION );
		wp_enqueue_script( self::ROUTE_HANDLE, TQ_PLUGIN_URL . self::ROUTE_JS, array(), TQ_VERSION, true );
		wp_enqueue_script( self::WORK_HANDLE, TQ_PLUGIN_URL . self::WORK_JS, array( self::ROUTE_HANDLE ), TQ_VERSION, true );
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

		// Named attributes WordPress left in positional form (e.g. after an &nbsp; entity).
		$atts = $this->normalizer->recover_named( is_array( $atts ) ? $atts : array(), array( 'chapter', 'programme' ) );
		$atts = shortcode_atts(
			array(
				'chapter'   => Migration002Seed::CHAPTER_SLUG,
				'programme' => Migration002Seed::PROGRAMME_SLUG,
			),
			$atts,
			self::TAG
		);

		$programme_slug = sanitize_key( $this->normalizer->clean_value( $atts['programme'] ) );
		$chapter_slug   = sanitize_key( $this->normalizer->clean_value( $atts['chapter'] ) );
		$chapter        = $this->chapters->find_by_slug( $programme_slug, $chapter_slug );
		if ( ! $chapter || ! $this->access->can_view_chapter( $chapter ) ) {
			return $this->inline_css() . $this->denied();
		}

		$user    = wp_get_current_user();
		$subject = $this->access->subject_for_chapter( $chapter );
		$mapped  = ChapterRepository::is_mapped( $chapter );
		$outline = ChapterOutline::for_slug( $chapter['slug'] );

		// An enrolled learner gets their progress record created when missing.
		$record = null;
		if ( $mapped && $subject->is_enrolled ) {
			$record = $this->progress->create_if_missing( $chapter['tutor_course_id'], $subject->user_id, $chapter['id'] );
		}

		// 0.3.0: published content and, for the enrolled learner only, their own items.
		$context = $this->work->context( $chapter, $subject );
		$content = $context['version'] ? $context['version']['content'] : null;
		$preview = WorkService::MODE_PREVIEW === $context['mode'];

		ob_start();
		?>
		<div class="tq-chapter<?php echo $this->in_mapped_lesson( $chapter ) ? ' tq-chapter--fill' : ''; ?>" data-tq-chapter="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php echo $this->config_attr( $chapter, $subject, $record, $context['items'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in config_attr(). ?><?php echo $this->work_attr( $chapter, $content, $preview ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in work_attr(). ?>>
			<section class="tq-hero">
				<?php $this->hero_scene(); ?>
				<div class="tq-hero__copy">
					<p class="tq-hero__eyebrow">
						<?php
						if ( (int) $chapter['position'] > 0 ) {
							/* translators: %d: chapter number. */
							printf( esc_html__( 'Thinking Quest, Chapter %d', 'tangnest-thinking-quest' ), (int) $chapter['position'] );
						} else {
							esc_html_e( 'Thinking Quest', 'tangnest-thinking-quest' );
						}
						?>
					</p>
					<h2 class="tq-chapter__title"><?php echo esc_html( $chapter['title'] ); ?></h2>
					<p class="tq-hero__lead"><?php echo esc_html( $this->greeting( $user, $outline['lead'] ) ); ?></p>
					<?php $this->home->hero_button( $content ); ?>
				</div>
			</section>
			<?php if ( $content ) : ?>
				<?php $this->home->render( $chapter, $content, $context['items'], $preview ); ?>
			<?php elseif ( ! empty( $outline['stops'] ) ) : ?>
				<?php // No published content (import failed): the 0.2.4 plain-text quest. ?>
				<section class="tq-quest">
					<div class="tq-quest__head"><h3 class="tq-quest__title"><?php esc_html_e( 'Your quest', 'tangnest-thinking-quest' ); ?></h3><span class="tq-pill"><?php esc_html_e( 'Opening soon', 'tangnest-thinking-quest' ); ?></span></div>
					<ol class="tq-quest__list">
						<?php foreach ( $outline['stops'] as $stop ) : ?>
							<li class="tq-stop tq-stop--<?php echo esc_attr( $stop['type'] ); ?>"><span class="tq-stop__icon" aria-hidden="true"><?php echo esc_html( $stop['icon'] ); ?></span><h4 class="tq-stop__title"><?php echo esc_html( $stop['title'] ); ?></h4><p class="tq-stop__text"><?php echo esc_html( $stop['text'] ); ?></p></li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>
			<div class="tq-details">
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
			</div>
			<?php if ( ! $mapped ) : ?>
				<p class="tq-chapter__note"><?php esc_html_e( 'This chapter is not mapped to a Tutor LMS lesson yet. Only administrators can see it.', 'tangnest-thinking-quest' ); ?></p>
			<?php endif; ?>
			<?php
			if ( Settings::show_test_panel() ) {
				$this->test_panel( $chapter, $subject, $record, $context['items'] );
			}
			?>
		</div>
		<?php
		$html = (string) ob_get_clean();
		return $this->inline_css() . $html . $this->inline_js();
	}

	/**
	 * "Hi Alex! <lead>" — the lead is left out when the chapter has no outline.
	 *
	 * @param \WP_User $user Current user.
	 * @param string   $lead Second part of the sentence, or ''.
	 * @return string Plain text (escape on output).
	 */
	private function greeting( $user, $lead ) {
		$name  = trim( (string) $user->display_name );
		$hello = '' !== $name
			/* translators: %s: the signed-in user's display name. */
			? sprintf( __( 'Hi %s!', 'tangnest-thinking-quest' ), $name )
			: __( 'Hi!', 'tangnest-thinking-quest' );
		return '' !== $lead ? $hello . ' ' . $lead : $hello;
	}

	/**
	 * Decorative scene for the hero (inline SVG, static markup, hidden from screen readers).
	 */
	private function hero_scene() {
		?>
		<svg class="tq-hero__scene" viewBox="560 40 440 350" aria-hidden="true" focusable="false">
			<g fill="#ffcf28" stroke="#c98f00" stroke-width="3" stroke-linejoin="round">
				<path d="M845 110V62h14v12h12V62h14v12h12V62h14v48z"/><path d="M590 160v-40h12v10h10v-10h12v10h10v-10h12v40z"/>
			</g>
			<path d="M871 110V94a7 7 0 0 1 14 0v16zM613 160v-13a5 5 0 0 1 10 0v13z" fill="#132241"/>
			<path class="tq-scene__route" pathLength="100" d="M600 350V250H750V150H900V210" fill="none" stroke="#0b6f7c" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/>
			<circle cx="600" cy="350" r="15" fill="#fff" stroke="#0b6f7c" stroke-width="7"/>
			<g transform="translate(900 268)">
				<path d="M0-56v-20" stroke="#132241" stroke-width="7" stroke-linecap="round"/><circle cy="-82" r="9" fill="#ffd166" stroke="#132241" stroke-width="5"/>
				<rect x="-68" y="-22" width="18" height="60" rx="8" fill="#0b6f7c"/><rect x="50" y="-22" width="18" height="60" rx="8" fill="#0b6f7c"/>
				<rect x="-56" y="-56" width="112" height="104" rx="30" fill="#132241"/><rect x="-42" y="-38" width="84" height="52" rx="20" fill="#24466b"/>
				<circle cx="-19" cy="-14" r="9" fill="#06d5d9"/><circle cx="19" cy="-14" r="9" fill="#06d5d9"/>
				<path d="M-13 28q13 10 26 0" fill="none" stroke="#06d5d9" stroke-width="6" stroke-linecap="round"/>
			</g>
		</svg>
		<?php
	}

	/**
	 * Is the panel rendering inside its own mapped lesson? (Full-area layout.)
	 *
	 * @param array $chapter Chapter.
	 * @return bool
	 */
	private function in_mapped_lesson( $chapter ) {
		if ( ! ChapterRepository::is_mapped( $chapter ) ) {
			return false;
		}
		$id = (int) get_the_ID();
		if ( $id <= 0 ) {
			$id = (int) get_queried_object_id();
		}
		return $id === (int) $chapter['tutor_lesson_id'];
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
	 * @param array<string, array>               $items   Own activity items (0.3.0).
	 * @return string
	 */
	private function config_attr( $chapter, $subject, $record, $items = array() ) {
		if ( ! Settings::show_test_panel() ) {
			return '';
		}
		$mapped = ChapterRepository::is_mapped( $chapter );
		$config = array(
			'restUrl'   => esc_url_raw( rest_url( RestController::NAMESPACE_V1 . '/' ) ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'chapterId' => $chapter['id'],
			'recordId'  => $record ? $record['id'] : 0,
			'itemIds'   => array_values( wp_list_pluck( $items, 'id' ) ),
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
	 * data-tq-work attribute (JSON), read by work.js: what the activity screens need to load
	 * and save. Only when the chapter has published content.
	 *
	 * @param array      $chapter Chapter.
	 * @param array|null $content Published content.
	 * @param bool       $preview Preview mode (nothing is saved).
	 * @return string
	 */
	private function work_attr( $chapter, $content, $preview ) {
		if ( ! $content ) {
			return '';
		}
		$config = array(
			'restUrl'   => esc_url_raw( rest_url( RestController::NAMESPACE_V1 . '/' ) ),
			'restNonce' => wp_create_nonce( 'wp_rest' ),
			'nonceUrl'  => esc_url_raw( add_query_arg( 'action', 'rest-nonce', admin_url( 'admin-ajax.php' ) ) ),
			'chapterId' => $chapter['id'],
			'userId'    => (int) get_current_user_id(),
			'preview'   => (bool) $preview,
			'i18n'      => ChapterHome::strings(),
		);
		return ' data-tq-work="' . esc_attr( (string) wp_json_encode( $config ) ) . '"';
	}

	/**
	 * @param array                              $chapter Chapter.
	 * @param \Tangnest\ThinkingQuest\Access\Subject $subject Subject.
	 * @param array|null                         $record  Own record.
	 * @param array<string, array>               $items   Own activity items.
	 */
	private function test_panel( $chapter, $subject, $record, $items = array() ) {
		$mapped = ChapterRepository::is_mapped( $chapter );
		?>
		<div class="tq-test-panel">
			<h3><?php esc_html_e( 'Test panel', 'tangnest-thinking-quest' ); ?></h3>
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
				<span>
					<?php
					if ( $items ) {
						$numbers = array();
						foreach ( $items as $key => $item ) {
							$numbers[] = $key . ' = ' . (int) $item['id'];
						}
						/* translators: %s: list such as "activity-1 = 15, activity-2 = 16". */
						printf( esc_html__( 'Your activity numbers: %s', 'tangnest-thinking-quest' ), esc_html( implode( ', ', $numbers ) ) );
					} else {
						esc_html_e( 'You have no activity numbers (only an enrolled learner has them).', 'tangnest-thinking-quest' );
					}
					?>
				</span>
			</div>
			<div class="tq-test-panel__row">
				<label>
					<?php esc_html_e( 'Activity number', 'tangnest-thinking-quest' ); ?>
					<input type="number" min="1" step="1" data-tq-item-input value="<?php echo esc_attr( $items ? (string) reset( $items )['id'] : '' ); ?>">
				</label>
				<button type="button" data-tq-test="change-item"><?php esc_html_e( 'Try to change an activity by number', 'tangnest-thinking-quest' ); ?></button>
				<span class="tq-test-panel__muted"><?php esc_html_e( 'Sends a draft with lock_version 999999, so nothing can change.', 'tangnest-thinking-quest' ); ?></span>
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
		$css                      = $this->read_asset( self::CSS ) . "\n" . $this->read_asset( self::WORK_CSS );
		return '' !== $css ? '<style id="tq-chapter-inline-css">' . $css . '</style>' : '';
	}

	/**
	 * Inline JS (after the markup, so it finds the panel) when the script was not enqueued.
	 * NOT VERIFIED on staging.
	 *
	 * @return string
	 */
	private function inline_js() {
		if ( $this->inline_js_printed ) {
			return '';
		}
		$this->inline_js_printed = true;
		$out                     = '';
		if ( ! wp_script_is( self::WORK_HANDLE, 'enqueued' ) && ! wp_script_is( self::WORK_HANDLE, 'done' ) ) {
			$js   = $this->read_asset( self::ROUTE_JS ) . "\n" . $this->read_asset( self::WORK_JS );
			$out .= '<script id="tq-work-inline-js">' . $js . '</script>';
		}
		if ( Settings::show_test_panel() && ! wp_script_is( self::HANDLE, 'enqueued' ) && ! wp_script_is( self::HANDLE, 'done' ) ) {
			$js = $this->read_asset( self::JS );
			if ( '' !== $js ) {
				$out .= '<script id="tq-chapter-inline-js">' . $js . '</script>';
			}
		}
		return $out;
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
			'itemMissing'        => __( 'Type an activity number first.', 'tangnest-thinking-quest' ),
			'itemNotYours'       => __( 'Refused (404): this activity is not yours, or it does not exist (same answer on purpose). Nothing changed.', 'tangnest-thinking-quest' ),
			'itemOutOfDate'      => __( 'Refused (409): this activity is yours, but the change was out of date, so nothing changed.', 'tangnest-thinking-quest' ),
			'itemChanged'        => __( 'Unexpected: the change was accepted.', 'tangnest-thinking-quest' ),
		);
	}
}
