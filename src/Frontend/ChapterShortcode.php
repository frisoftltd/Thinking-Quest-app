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

use Tangnest\ThinkingQuest\Frontend\Teacher\ClassroomBar;
use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Content\ChapterOutline;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\PlaceRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Domain\ActivityVersion;
use Tangnest\ThinkingQuest\Domain\FileRules;
use Tangnest\ThinkingQuest\Domain\HomeSummary;
use Tangnest\ThinkingQuest\Domain\BadgeRules;
use Tangnest\ThinkingQuest\Domain\BadgeState;
use Tangnest\ThinkingQuest\Domain\CommsRules;
use Tangnest\ThinkingQuest\Domain\CommsState;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\ReportState;
use Tangnest\ThinkingQuest\Domain\ReportRules;
use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Domain\ResumeRules;
use Tangnest\ThinkingQuest\Domain\ShellRules;
use Tangnest\ThinkingQuest\Domain\StepService;
use Tangnest\ThinkingQuest\Domain\ReviewRules;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Frontend\Home\HomeService;
use Tangnest\ThinkingQuest\Frontend\Teacher\StepStrings;
use Tangnest\ThinkingQuest\Frontend\Teacher\StaffMenu;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Install\Migrations\Migration002Seed;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Integration\TutorDashboard;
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

	// 0.4.0 Final Project screens (loaded before work.js, which uses them).
	const CASTLE_HANDLE  = 'tq-castle-map';
	const CASTLE_JS      = 'assets/src/shared/castle-map.js';
	const PROJECT_HANDLE = 'tq-project';
	const PROJECT_JS     = 'assets/src/learner/project.js';

	// 0.5.0 Teacher dashboard (loaded before work.js, which installs it).
	const REVIEW_HANDLE = 'tq-review';
	const REVIEW_JS     = 'assets/src/teacher/review.js';

	/** 0.6.0: the redesigned activity screens (content version 3). */
	const ACT3_HANDLE = 'tq-activity3';
	const ACT3_JS     = 'assets/src/learner/activity3.js';

	/** 0.7.0: the learner menu, resume and Tool Vault (needs schema 12). */
	const WS_HANDLE = 'tq-workspace';
	const WS_JS     = 'assets/src/learner/workspace.js';
	const WS_CSS    = 'assets/src/styles/workspace.css';

	/** 0.8.3: the dashboard's menu and slim bar on the lesson page (Home learners only). */
	const LS_HANDLE = 'tq-lesson-shell';
	const LS_CSS    = 'assets/src/styles/lesson-shell.css';
	/** 0.9.0: step reviews, the teacher workspace and the learner's step chips (setting on, schema 14). */
	const STEPS_HANDLE = 'tq-steps';
	const STEPS_CSS    = 'assets/src/styles/steps.css';

	/** 0.8.4: the learner dashboard's Home styles, for Home inside the lesson in staff preview. */
	/** 0.10.0: live classes (loaded only while live classes are on). */
	const LIVE_HANDLE = 'tq-live';
	const LIVE_JS     = 'assets/src/learner/live.js';

	/** 0.11.0: messages and discussions (loaded only while they are on). */
	const COMMS_HANDLE = 'tq-comms';
	const COMMS_JS     = 'assets/src/learner/comms.js';
	const COMMS_CSS    = 'assets/src/styles/comms.css';

	/** 0.12.0: thinking badges and My learners (loaded only while they are on). */
	const BADGES_HANDLE = 'tq-badges';
	const BADGES_JS     = 'assets/src/learner/badges.js';
	const BADGES_CSS    = 'assets/src/styles/badges.css';

	/** 0.13.0: the chapter examination (loaded only while it is on). */
	const EXAM_HANDLE = 'tq-exam';
	const EXAM_JS     = 'assets/src/learner/exam.js';
	const EXAM_CSS    = 'assets/src/styles/exam.css';

	/** 0.14.0: progress reports (loaded only while they are on). */
	const REPORTS_HANDLE = 'tq-reports';
	const REPORTS_JS     = 'assets/src/learner/reports.js';
	const REPORTS_CSS    = 'assets/src/styles/reports.css';

	const DASH_CSS    = 'assets/src/styles/dashboard.css';
	const DASH_HANDLE = 'tq-dashboard';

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

	/** @var HomeService|null 0.8.0: who gets the new Home. */
	private $dash;

	/** @var PlaceRepository|null 0.8.0: saved places per activity and stage. */
	private $places;

	/** @var callable|null 0.8.3: TutorDashboard::lesson_menu() (the Home learner's menu), or null. */
	private $lesson_menu;

	/** @var LiveService|null 0.10.0 */
	private $live = null;

	/**
	 * 0.10.0: live classes.
	 *
	 * @param LiveService $live Live classes.
	 */
	public function set_live( LiveService $live ) {
		$this->live = $live;
	}

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ProgressRepository $progress, AccessService $access, WorkService $work, ?HomeService $dash = null, ?PlaceRepository $places = null, ?callable $lesson_menu = null ) {
		$this->adapter    = $adapter;
		$this->chapters   = $chapters;
		$this->progress   = $progress;
		$this->access     = $access;
		$this->work       = $work;
		$this->home       = new ChapterHome();
		$this->normalizer = new ShortcodeNormalizer( self::TAG );
		$this->dash       = $dash;
		$this->places      = $places;
		$this->lesson_menu = $lesson_menu;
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
		wp_enqueue_script( self::CASTLE_HANDLE, TQ_PLUGIN_URL . self::CASTLE_JS, array(), TQ_VERSION, true );
		wp_enqueue_script( self::PROJECT_HANDLE, TQ_PLUGIN_URL . self::PROJECT_JS, array( self::CASTLE_HANDLE ), TQ_VERSION, true );
		wp_enqueue_script( self::REVIEW_HANDLE, TQ_PLUGIN_URL . self::REVIEW_JS, array(), TQ_VERSION, true );
		wp_enqueue_script( self::ACT3_HANDLE, TQ_PLUGIN_URL . self::ACT3_JS, array(), TQ_VERSION, true );
		// 0.7.0: always loaded; it does nothing until the page says the workspace is on.
		wp_enqueue_style( self::WS_HANDLE, TQ_PLUGIN_URL . self::WS_CSS, array( self::HANDLE, self::WORK_HANDLE ), TQ_VERSION );
		wp_enqueue_script( self::WS_HANDLE, TQ_PLUGIN_URL . self::WS_JS, array(), TQ_VERSION, true );
		// 0.14.2: one font (Nunito) in the shell; only while the setting is on.
		if ( Settings::home_dashboard() ) {
			Fonts::enqueue();
		}
		// 0.8.3: only for a learner who may get the lesson shell (nothing changes for anyone else).
		if ( $this->lesson_menu && $this->dash && Settings::home_dashboard() && $this->dash->shows_home() ) {
			wp_enqueue_style( self::LS_HANDLE, TQ_PLUGIN_URL . self::LS_CSS, array( self::WS_HANDLE ), TQ_VERSION );
		}
		// 0.9.0: only while step reviews are on (setting on, schema 14).
		if ( StepService::active() ) {
			// After the lesson shell's styles when they are loaded, so the teacher shell rules win.
			$deps = wp_style_is( self::LS_HANDLE, 'enqueued' ) ? array( self::WS_HANDLE, self::LS_HANDLE ) : array( self::WS_HANDLE );
			wp_enqueue_style( self::STEPS_HANDLE, TQ_PLUGIN_URL . self::STEPS_CSS, $deps, TQ_VERSION );
		}
		$work_deps = array( self::ROUTE_HANDLE, self::PROJECT_HANDLE, self::REVIEW_HANDLE, self::ACT3_HANDLE, self::WS_HANDLE );
		if ( LiveService::active() ) {
			// 0.10.0: only while live classes are on (setting on, schema 15).
			wp_enqueue_script( self::LIVE_HANDLE, TQ_PLUGIN_URL . self::LIVE_JS, array(), TQ_VERSION, true );
			$work_deps[] = self::LIVE_HANDLE;
			NotificationBell::enqueue();
		}
		if ( CommsState::active() ) {
			// 0.11.0: only while messages and discussions are on (setting on, schema 16).
			wp_enqueue_style( self::COMMS_HANDLE, TQ_PLUGIN_URL . self::COMMS_CSS, array( self::WS_HANDLE ), TQ_VERSION );
			wp_enqueue_script( self::COMMS_HANDLE, TQ_PLUGIN_URL . self::COMMS_JS, array(), TQ_VERSION, true );
			$work_deps[] = self::COMMS_HANDLE;
			NotificationBell::enqueue();
		}
		if ( BadgeState::active() ) {
			// 0.12.0: only while badges are on (setting on, schema 17).
			wp_enqueue_style( self::BADGES_HANDLE, TQ_PLUGIN_URL . self::BADGES_CSS, array( self::WS_HANDLE ), TQ_VERSION );
			wp_enqueue_script( self::BADGES_HANDLE, TQ_PLUGIN_URL . self::BADGES_JS, array(), TQ_VERSION, true );
			$work_deps[] = self::BADGES_HANDLE;
			NotificationBell::enqueue();
		}
		if ( ExamState::active() ) {
			// 0.13.0: only while the examination is on (setting on, schema 18).
			wp_enqueue_style( self::EXAM_HANDLE, TQ_PLUGIN_URL . self::EXAM_CSS, array( self::WS_HANDLE ), TQ_VERSION );
			wp_enqueue_script( self::EXAM_HANDLE, TQ_PLUGIN_URL . self::EXAM_JS, array(), TQ_VERSION, true );
			$work_deps[] = self::EXAM_HANDLE;
			NotificationBell::enqueue();
		}
		if ( ReportState::active() ) {
			// 0.14.0: only while progress reports are on (setting on, schema 19).
			wp_enqueue_style( self::REPORTS_HANDLE, TQ_PLUGIN_URL . self::REPORTS_CSS, array( self::WS_HANDLE ), TQ_VERSION );
			wp_enqueue_script( self::REPORTS_HANDLE, TQ_PLUGIN_URL . self::REPORTS_JS, array(), TQ_VERSION, true );
			$work_deps[] = self::REPORTS_HANDLE;
		}
		wp_enqueue_script( self::WORK_HANDLE, TQ_PLUGIN_URL . self::WORK_JS, $work_deps, TQ_VERSION, true );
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
		// 0.7.0: a placeholder chapter (2 to 6) shows one line, for everyone, and nothing else.
		if ( $chapter && ! ChapterRepository::is_published( $chapter ) ) {
			return $this->inline_css() . '<div class="tq-chapter tq-chapter--denied"><p>' . esc_html__( 'This chapter is not published yet.', 'tangnest-thinking-quest' ) . '</p></div>';
		}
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
		$total   = ( $content && ! empty( $content['activities'] ) ) ? count( $content['activities'] ) : count( $outline['activities'] );
		// 0.5.0: the Teacher tab is for the course instructor and for administrators with private
		// access; it opens once the review table exists and the chapter is mapped.
		$teacher = $subject->is_instructor || ( $subject->is_admin && $subject->can_view_private );
		$open    = $teacher && $content && Migrator::review_ready() && $this->access->can_review_chapter( $chapter );
		$bar     = ChapterHome::topbar_config( $chapter, $teacher, $total, (bool) $content, $open );
		$fill    = $this->in_mapped_lesson( $chapter );

		// 0.6.0: each activity row shows the version its item uses (preview: version 3), and
		// whether it waits for the previous activity.
		$versions = array();
		$locks    = array();
		if ( $content && ! empty( $content['activities'] ) ) {
			foreach ( $content['activities'] as $activity ) {
				$key = isset( $activity['key'] ) ? (string) $activity['key'] : '';
				if ( isset( $context['items'][ $key ] ) ) {
					$info             = $this->work->item_version( $chapter, $context['items'][ $key ] );
					$versions[ $key ] = $info['v3'] ? $info['activity'] : null;
					$locks[ $key ]    = $this->work->locked_by( $context['items'][ $key ], $context['items'] );
				} elseif ( $preview && $context['activity_version'] ) {
					$versions[ $key ] = ContentRepository::activity( $context['activity_version'], $key );
				}
			}
		}

		// 0.7.0: the learner menu, resume and Tool Vault once Migration012 has finished.
		$workspace = ( $content && Migrator::workspace_ready() ) ? $this->workspace( $chapter, $content, $preview, $record, $teacher, $open, $fill, $user, $context['items'], $versions, $locks ) : null;

		ob_start();
		if ( $workspace && '' !== $workspace['dash'] ) {
			// 0.8.0: a Home learner who opens the lesson itself (no work address) goes to Home at once,
			// before the page is drawn; replace() adds no history entry, so Back skips the lesson.
			echo '<script>(function(){var h=window.location.hash;if(document.body){document.body.classList.add(' . ( $workspace['shell'] ? '"tq-ws-shell"' : '"tq-ws-dash"' ) . ');}if(h===""||h==="#"||h==="#tq-home"){document.documentElement.classList.add("tq-dash-leaving");window.location.replace(' . wp_json_encode( $workspace['dash'] ) . ');}}());</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded URL.
		}
		if ( $workspace && ! empty( $workspace['preview'] ) ) {
			// 0.8.4: staff preview in the learner shell; a teacher screen address opens today's teacher view.
			echo '<script>(function(){if(document.body){document.body.classList.add("tq-ws-shell","tq-ws-preview");}if(/^#tq-(teacher|learner-[0-9]+)$/.test(window.location.hash)){document.documentElement.classList.add("tq-dash-leaving");window.location.replace(' . wp_json_encode( $workspace['teacher_base'] ) . '+window.location.hash);}}());</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-encoded URL.
			if ( ! wp_style_is( self::DASH_HANDLE, 'enqueued' ) && ! wp_style_is( self::DASH_HANDLE, 'done' ) ) {
				$css = str_replace( '../../img/', esc_url_raw( TQ_PLUGIN_URL . 'assets/img/' ), $this->read_asset( self::DASH_CSS ) );
				echo '<style id="tq-preview-home-inline-css">' . str_ireplace( '</style', '<\/style', $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own file.
			}
		}
		if ( $workspace && ! empty( $workspace['tshell'] ) ) {
			// 0.9.0: the teacher workspace; an empty address or #tq-home opens the Overview.
			echo '<script>(function(){if(document.body){document.body.classList.add("tq-ws-shell","tq-ws-teacher");}var h=window.location.hash;if(h===""||h==="#"||h==="#tq-home"){window.location.replace("#tq-teacher");}}());</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static.
		}
		if ( $workspace && ! empty( $workspace['tshell'] ) ) {
			// 0.9.1: Course tools, the menu's scrolling and the learner-view switch (footer script).
			wp_enqueue_script( TutorDashboard::STAFF_HANDLE, TQ_PLUGIN_URL . TutorDashboard::STAFF_JS, array(), TQ_VERSION, true );
		}
		if ( $workspace && ( '' !== $workspace['dash'] || ! empty( $workspace['preview'] ) || ! empty( $workspace['tshell'] ) ) ) {
			// 0.14.2: the font rules, when the page was not recognised early enough ('' when enqueued).
			echo Fonts::inline(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own file.
		}
		if ( $workspace && $workspace['shell'] && ! wp_style_is( self::LS_HANDLE, 'enqueued' ) && ! wp_style_is( self::LS_HANDLE, 'done' ) ) {
			// 0.8.3: the page was not recognised early enough: print the shell's styles here.
			$css = str_replace( '../../img/', esc_url_raw( TQ_PLUGIN_URL . 'assets/img/' ), $this->read_asset( self::LS_CSS ) );
			echo '<style id="tq-lesson-shell-inline-css">' . str_ireplace( '</style', '<\/style', $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own file.
		}
		// 0.9.0: after the lesson shell's styles, so the teacher shell rules win.
		if ( $content && StepService::active() && ! wp_style_is( self::STEPS_HANDLE, 'enqueued' ) && ! wp_style_is( self::STEPS_HANDLE, 'done' ) ) {
			echo '<style id="tq-steps-inline-css">' . $this->read_asset( self::STEPS_CSS ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own file.
		}
		?>
		<div class="tq-chapter<?php echo $fill ? ' tq-chapter--fill' : ''; ?><?php echo $workspace ? ' tq-chapter--ws' : ''; ?>" data-tq-chapter="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php echo $this->config_attr( $chapter, $subject, $record, $context['items'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in config_attr(). ?><?php echo $this->work_attr( $chapter, $content, $preview, $bar, $workspace ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in work_attr(). ?>>
			<?php
			$this->home->render(
				array(
					'chapter'   => $chapter,
					'programme' => $this->chapters->programme_title( (int) $chapter['programme_id'] ),
					'outline'   => $outline,
					'content'   => $content,
					'items'     => $context['items'],
					'versions'  => $versions,
					'locks'     => $locks,
					'preview'   => $preview,
					'name'      => $preview ? '' : $this->first_name( $user ),
					'bar'       => $bar,
					'lesson'    => $fill ? ChapterHome::lesson_bar( $this->adapter->course_url( (int) $chapter['tutor_course_id'] ) ) : null,
					'workspace' => $workspace,
				)
			);
			?>
			<?php if ( $subject->is_admin && ! Migrator::work_ready() ) : ?>
				<p class="tq-chapter__note">
					<?php
					/* translators: 1: stored database schema, 2: schema this version needs. */
					printf( esc_html__( 'Database update not finished (schema %1$d/%2$d). The activities stay hidden until it is. Reload this page; if this stays, check the PHP error log.', 'tangnest-thinking-quest' ), (int) get_option( Migrator::OPTION, 0 ), (int) Migrator::target_version() );
					?>
				</p>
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
	 * 0.7.0: what the learner menu, the resume panel and workspace.js need.
	 *
	 * @param array      $chapter Chapter.
	 * @param array      $content Published content.
	 * @param bool       $preview Staff preview.
	 * @param array|null $record  The learner's progress record.
	 * @param bool       $teacher Course instructor or administrator with private access.
	 * @param bool       $open    The teacher may open Review work.
	 * @param bool       $fill    On the mapped lesson.
	 * @param \WP_User   $user    Current user.
	 * @param array      $items    0.7.1: the learner's own items keyed by item key (none in preview).
	 * @param array      $versions 0.7.1: activity key => version 3 activity (title) or null.
	 * @param array      $locks    0.7.1: activity key => ActivityVersion::locked_by().
	 * @return array{menu: array, home: array, dash: string, shell: bool, tshell: bool, preview: bool, teacher_base: string, js: array}
	 */
	private function workspace( $chapter, $content, $preview, $record, $teacher, $open, $fill, $user, $items = array(), $versions = array(), $locks = array() ) {
		$project_on = Migrator::project_ready() && (bool) ContentRepository::stage_keys( $content );
		$place      = ( ! $preview && $record ) ? ResumeRules::from_row( $this->progress->position( (int) $record['id'] ) ) : null;
		$resume     = '';
		if ( $place ) {
			$resume = ChapterHome::hash_for( '' !== $place['key'] ? $place['key'] : $place['kind'] );
		}
		$number   = (int) $chapter['position'] > 0
			/* translators: %d: chapter number. */
			? sprintf( __( 'Chapter %d', 'tangnest-thinking-quest' ), (int) $chapter['position'] )
			: __( 'Chapter', 'tangnest-thinking-quest' );
		$siblings = array_values(
			array_filter(
				$this->chapters->all(),
				static function ( $row ) use ( $chapter ) {
					return (int) $row['programme_id'] === (int) $chapter['programme_id'];
				}
			)
		);
		$vault_file = TQ_PLUGIN_DIR . 'content/' . sanitize_key( $chapter['slug'] ) . '/vault.php';
		$vault      = is_readable( $vault_file ) ? require $vault_file : null;
		// 0.7.1: the chapter's display name and home texts (learner text only).
		$home_file = TQ_PLUGIN_DIR . 'content/' . sanitize_key( $chapter['slug'] ) . '/home.php';
		$texts     = is_readable( $home_file ) ? require $home_file : array();
		$texts     = is_array( $texts ) ? $texts : array();
		$home      = $this->home_view( $chapter, $content, $preview, $items, $versions, $locks, $texts, $project_on, $resume );
		// 0.8.0: a learner who gets the new Home sees this lesson without the left menu, with
		// "← Dashboard" and "Course lessons"; the per-item places are sent while the setting is on.
		$dash   = ( $fill && ! $preview && $record && $this->dash && Settings::home_dashboard() && $this->dash->shows_home() ) ? $this->adapter->dashboard_url() : '';
		// 0.8.3: the same learner sees the dashboard's menu and slim bar here (teacher preview never).
		$chrome = ( '' !== $dash && $this->lesson_menu ) ? call_user_func( $this->lesson_menu ) : null;
		$chrome = is_array( $chrome ) ? $chrome : null;
		// 0.8.4: staff preview with the setting on gets the same shell (learner menu, Home inside the
		// page, read-only); ?tq_view=teacher keeps today's teacher view. Learners are decided above.
		$lesson_url   = ( $fill && $preview && $this->lesson_menu && Settings::home_dashboard() ) ? (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] ) : '';
		$teacher_view = $preview && ShellRules::teacher_view( isset( $_GET['tq_view'] ) ? sanitize_key( wp_unslash( $_GET['tq_view'] ) ) : null ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view choice.
		$pv_on        = '' !== $lesson_url && ShellRules::PREVIEW === ShellRules::mode(
			array(
				'setting' => Settings::home_dashboard(),
				'fill'    => $fill,
				'preview' => $preview,
				'menu'    => (bool) $this->lesson_menu,
				'teacher' => $teacher_view,
			)
		);
		$pv_chrome    = $pv_on ? call_user_func( $this->lesson_menu, true ) : null;
		if ( is_array( $pv_chrome ) ) {
			$chrome = $pv_chrome;
		} else {
			$pv_on = false;
		}
		$teacher_base = '' !== $lesson_url ? add_query_arg( 'tq_view', ShellRules::TEACHER_VIEW, $lesson_url ) : '';
		$teacher_url  = ( $pv_on && $teacher && $open ) ? $teacher_base . '#tq-teacher' : '';
		// 0.9.0: ?tq_view=teacher with step reviews on: the teacher workspace shell.
		$tshell       = $teacher_view && $teacher && $open && ! $pv_on && '' !== $lesson_url && StepService::active();
		$places = null;
		if ( ! $preview && $record && $this->places && Settings::home_dashboard() && Migrator::places_ready() ) {
			$places = (object) $this->places->for_chapter( (int) $chapter['tutor_course_id'], isset( $record['user_id'] ) ? (int) $record['user_id'] : (int) get_current_user_id(), (int) $chapter['id'] );
		}
		$home['id']  = (string) $chapter['id'];
		$home['top'] = array(
			'id'       => (string) $chapter['id'],
			'name'     => $this->first_name( $user ),
			'chapters' => $siblings,
			'current'  => (int) $chapter['id'],
			'display'  => isset( $texts['display'] ) ? (string) $texts['display'] : '',
			'switch'   => (bool) ( $teacher && $open ),
			'dash'     => $dash,
		);
		if ( $chrome ) {
			$home['top']['shell'] = array( 'initials' => isset( $chrome['initials'] ) ? (string) $chrome['initials'] : '' );
		}
		if ( $pv_on ) {
			$home['top']['shell'] += array(
				'preview' => true,
				'teacher' => $teacher_url,
			);
			$panel = ( $this->dash && method_exists( $this->dash, 'preview_panel' ) ) ? $this->dash->preview_panel( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) : null;
			if ( is_array( $panel ) ) {
				$home['preview_home'] = array(
					'panel'  => ShellRules::local_links( $panel, $lesson_url ),
					'name'   => $this->first_name( $user ),
					'action' => $lesson_url,
				);
			}
		} elseif ( $teacher_view && Settings::home_dashboard() && '' !== $lesson_url && $this->lesson_menu ) {
			// 0.8.4: today's teacher view; "Learner" goes back to the preview shell.
			$home['top']['learner'] = $lesson_url . '#tq-home';
			if ( $tshell ) {
				$home['top']['tshell'] = array(
					'course'  => $this->adapter->course_title( (int) $chapter['tutor_course_id'] ),
					'learner' => $lesson_url . '#tq-home',
					'classes' => $this->access instanceof \Tangnest\ThinkingQuest\Access\AccessService ? ( new ClassroomBar( $this->access ) )->data( (int) $chapter['tutor_course_id'] ) : null, // 0.17.0
					'back'    => $teacher_base,
				);
			}
		}
		$tmenu = null;
		if ( $tshell ) {
			// 0.9.1: the grouped staff menu (Course tools and Account included).
			$tmenu = ( new StaffMenu( $this->adapter ) )->build(
				array(
					'context' => 'chapter',
					'id'      => (string) $chapter['id'],
					'project' => $project_on,
				)
			);
		}

		$js = array(
			'on'        => true,
			'canResume' => ! $preview && (bool) $record,
			'position'  => $place,
			'lesson'    => (bool) $fill,
			'vault'     => is_array( $vault ) ? $vault : null,
		);
		// 0.8.0: only while the "New Home dashboard" setting is on; absent, the page is 0.7.1's.
		if ( '' !== $dash ) {
			$js['dash'] = array( 'url' => $dash );
			if ( $chrome ) {
				$js['dash']['shell'] = true; // 0.8.3
			}
		}
		if ( null !== $places ) {
			$js['places'] = $places;
		}
		if ( $pv_on ) {
			$js['pshell'] = array( 'teacher' => $teacher_base ); // 0.8.4
		}
		if ( $tshell ) {
			$js['tshell'] = array( // 0.9.0
				'learner' => $lesson_url . '#tq-home',
				/* translators: 1: chapter number, 2: chapter name. */
				'title'   => sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], ! empty( $texts['display'] ) ? (string) $texts['display'] : (string) $chapter['title'] ),
			);
		}

		return array(
			'menu' => array(
				'id'      => (string) $chapter['id'],
				'chapter' => $number,
				'title'   => (string) $chapter['title'],
				'items'   => LearnerMenu::items(
					array(
						'content'     => true,
						'project'     => $project_on,
						'teacher'     => (bool) $teacher,
						'teacherOpen' => (bool) $open,
						'exam'        => ExamState::active(), // 0.13.0
					)
				),
				'back'    => $this->adapter->course_url( (int) $chapter['tutor_course_id'] ),
				'lesson'  => (bool) $fill,
				'dash'    => $dash,
			) + ( $chrome ? array( 'chrome' => $chrome ) : array() ) + ( $tmenu ? array( 'tshell' => $tmenu ) : array() ),
			'home'         => $home,
			'dash'         => $dash,
			'shell'        => (bool) $chrome || $tshell,
			'tshell'       => $tshell,
			'preview'      => $pv_on,
			'teacher_base' => $teacher_base,
			'js'           => $js,
		);
	}

	/**
	 * 0.7.1: what My chapter shows (WorkspaceHome::render()).
	 *
	 * @param array  $chapter    Chapter.
	 * @param array  $content    Published content.
	 * @param bool   $preview    Staff preview.
	 * @param array  $items      The learner's own items keyed by item key.
	 * @param array  $versions   Activity key => version 3 activity or null.
	 * @param array  $locks      Activity key => locked_by().
	 * @param array  $texts      content/<chapter>/home.php.
	 * @param bool   $project_on The project is available.
	 * @param string $resume     Hash of the saved place ('' = none).
	 * @return array
	 */
	private function home_view( $chapter, $content, $preview, $items, $versions, $locks, $texts, $project_on, $resume ) {
		$items  = $preview ? array() : (array) $items;
		$subs   = isset( $texts['activities'] ) && is_array( $texts['activities'] ) ? $texts['activities'] : array();
		$rows   = array();
		$titles = array();
		$keys   = array();
		foreach ( ( isset( $content['activities'] ) && is_array( $content['activities'] ) ) ? $content['activities'] : array() as $i => $activity ) {
			$key = isset( $activity['key'] ) ? (string) $activity['key'] : '';
			if ( '' === $key ) {
				continue;
			}
			$title = isset( $versions[ $key ]['title'] ) ? (string) $versions[ $key ]['title'] : ( isset( $activity['title'] ) ? (string) $activity['title'] : '' );
			$item  = isset( $items[ $key ] ) ? $items[ $key ] : null;
			// No item yet (never opened): the lock comes from the previous activity, as on the activity row.
			$lock = isset( $locks[ $key ] ) ? (int) $locks[ $key ] : ( ( ! $preview && Migrator::activities_v3_ready() ) ? ActivityVersion::locked_by( $key, $items ) : 0 );
			$rows[]         = array(
				'key'    => $key,
				'n'      => $i + 1,
				'title'  => $title,
				'sub'    => isset( $subs[ $key ] ) ? (string) $subs[ $key ] : '',
				'status' => HomeSummary::activity_status( $item, $lock, $preview ),
				'locked' => $lock,
			);
			$titles[ $key ] = $title;
			$keys[]         = $key;
		}
		if ( $project_on && isset( $content['project']['stages'] ) && is_array( $content['project']['stages'] ) ) {
			foreach ( $content['project']['stages'] as $stage ) {
				if ( isset( $stage['key'] ) && is_string( $stage['key'] ) ) {
					$titles[ $stage['key'] ] = isset( $stage['name'] ) ? (string) $stage['name'] : $stage['key'];
				}
			}
		}
		// Only the signed-in learner's own items (one query), never in staff preview.
		$reviews = array();
		if ( ! $preview && Migrator::review_ready() ) {
			$by_id = array();
			foreach ( $items as $key => $item ) {
				if ( isset( $titles[ $key ], $item['id'] ) && (int) $item['id'] > 0 ) {
					$by_id[ (int) $item['id'] ] = (string) $key;
				}
			}
			foreach ( ( new ReviewRepository() )->history( array_keys( $by_id ) ) as $item_id => $list ) {
				if ( isset( $by_id[ (int) $item_id ] ) ) {
					$reviews[ $by_id[ (int) $item_id ] ] = $list;
				}
			}
		}
		$project = isset( $texts['project'] ) && is_array( $texts['project'] ) ? $texts['project'] : array();
		$exam    = isset( $texts['exam'] ) && is_array( $texts['exam'] ) ? $texts['exam'] : array();
		return array(
			'preview'  => (bool) $preview,
			'hero'     => array(
				'eyebrow' => isset( $texts['eyebrow'] ) ? (string) $texts['eyebrow'] : '',
				'title'   => isset( $texts['title'] ) ? (string) $texts['title'] : (string) $chapter['title'],
				'text'    => isset( $texts['text'] ) ? (string) $texts['text'] : '',
				'mode'    => HomeSummary::hero( $resume, $preview ),
				'resume'  => $preview ? '' : (string) $resume,
			),
			'counts'   => self::step_counts( HomeSummary::counts( $items, $keys, $project_on ), $items, $project_on, ExamState::progress_bits( $chapter, $preview ? 0 : (int) get_current_user_id() ) ),
			'rows'     => $rows,
			'project'  => array(
				'open'   => (bool) $project_on,
				'title'  => isset( $project['title'] ) ? (string) $project['title'] : __( 'My project', 'tangnest-thinking-quest' ),
				'text'   => isset( $project['text'] ) ? (string) $project['text'] : '',
				'status' => HomeSummary::project_status( $items, $project_on, $preview ),
				'waits'  => HomeSummary::project_waits( $items, $project_on, $preview ),
			),
			'exam'     => array(
				'title' => isset( $exam['title'] ) ? (string) $exam['title'] : __( 'Examination', 'tangnest-thinking-quest' ),
				'text'  => isset( $exam['text'] ) ? (string) $exam['text'] : '',
			) + ( ExamState::active() ? array( 'open' => true ) : array() ), // 0.13.0: the row opens #tq-exam.
			'feedback' => HomeSummary::feedback( $reviews, $titles, $preview ),
			'next'     => isset( $texts['next'] ) ? (string) $texts['next'] : '',
		);
	}

	/**
	 * The learner's first name (profile "First name"), or the display name when it is empty.
	 *
	 * @param \WP_User $user Current user.
	 * @return string Plain text (escape on output).
	 */
	/**
	 * 0.9.0: with step reviews on, "X of 16 verified" counts verified steps and stages.
	 *
	 * @param array $counts     HomeSummary::counts().
	 * @param array $items      Items keyed by item key.
	 * @param bool  $project_on Project available.
	 * @param array|null $exam  0.13.0: ExamState::progress_bits() (null = 16 items).
	 * @return array
	 */
	private static function step_counts( $counts, $items, $project_on, $exam = null ) {
		if ( ! StepService::active() || ! $project_on ) {
			return $counts;
		}
		$ids = array();
		foreach ( (array) $items as $one ) {
			if ( is_array( $one ) && isset( $one['id'] ) ) {
				$ids[] = (int) $one['id'];
			}
		}
		$steps              = StepService::progress( $items, StepService::load( $ids ), $exam );
		$counts['verified'] = $steps['verified'];
		$counts['total']    = $steps['total'];
		return $counts;
	}

	private function first_name( $user ) {
		$first = trim( (string) get_user_meta( (int) $user->ID, 'first_name', true ) );
		return '' !== $first ? $first : trim( (string) $user->display_name );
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
	 * @param array      $bar     Top bar (ChapterHome::topbar_config()).
	 * @param array|null $ws      0.7.0: workspace() result, or null below schema 12.
	 * @return string
	 */
	private function work_attr( $chapter, $content, $preview, $bar, $ws = null ) {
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
			'topbar'    => $bar,
			// 0.3.6: evidence upload (schema 8). maxBytes is the smaller of 5 MB and PHP's limit.
			'files'     => array(
				'ready'    => Migrator::files_ready(),
				'maxBytes' => (int) min( FileRules::MAX_BYTES, function_exists( 'wp_max_upload_size' ) ? max( 1, (int) wp_max_upload_size() ) : FileRules::MAX_BYTES ),
				'accept'   => FileRules::ACCEPT,
				// 0.4.0: stage 6 takes VEXcode VR projects only.
				'finalAccept' => '.vrblocks,.vrpython,.txt',
			),
			// 0.4.0: the Final Project screens need schema 9 and content version 2.
			'project'   => array(
				'ready' => Migrator::project_ready() && $content && (bool) ContentRepository::stage_keys( $content ),
			),
			// 0.5.0: the Teacher dashboard (topbar teacherOpen says whether this user may open it).
			'review'    => array(
				'ready'   => ! empty( $bar['teacherOpen'] ),
				'perPage' => ReviewRules::PER_PAGE,
				'maxComment' => ReviewRules::MAX_COMMENT,
			),
			'i18n'      => ChapterHome::strings(),
			// 0.7.0: absent below schema 12, so the page behaves as 0.6.0.
			'workspace' => $ws ? $ws['js'] : null,
		);
		if ( $ws ) {
			$config['i18n']['ws'] = LearnerMenu::strings( '' !== (string) $ws['dash'] );
			// 0.15.0: a Home learner goes back to Home (this course and chapter) after a confirmed submit.
			if ( '' !== (string) $ws['dash'] && ! $preview ) {
				$config['homeAfterSubmit'] = add_query_arg(
					array(
						'tq_course'  => (int) $chapter['tutor_course_id'],
						'tq_chapter' => (int) $chapter['id'],
					),
					(string) $ws['dash']
				);
			}
		}
		// 0.9.0: step reviews (absent with the setting off or below schema 14, as in 0.8.4).
		if ( StepService::active() ) {
			$config['review']['steps']   = true;
			$config['review']['maxReply'] = \Tangnest\ThinkingQuest\Domain\StepRules::MAX_REPLY;
			$config['i18n']['steps']      = StepStrings::all();
			// The teacher's history and the learner's earlier comments name a question too.
			$config['i18n']['decisionNames']['clarify'] = __( 'Question', 'tangnest-thinking-quest' );
		}
		// 0.10.0: live classes (absent with the setting off or below schema 15, as in 0.9.3).
		if ( $ws && $this->live && LiveService::active() && ChapterRepository::is_mapped( $chapter ) ) {
			$course = (int) $chapter['tutor_course_id'];
			$manage = $this->live->can_manage( $course );
			$view   = $manage || $this->live->can_view( $course );
			if ( $view ) {
				$courses = array();
				if ( $manage ) {
					foreach ( $this->live->managed_courses() as $c ) {
						$courses[] = array(
							'id'           => (int) $c['id'],
							'title'        => (string) $c['title'],
							'chapterTitle' => (string) $c['chapter_title'],
						);
					}
				}
				$config['live']         = array(
					'course'       => $course,
					'view'         => true,
					'manage'       => $manage,
					'preview'      => (bool) $preview,
					'courses'      => $courses,
					'chapterTitle' => (string) $chapter['title'],
					'mirrorNote'   => $manage,
				);
				$config['i18n']['live'] = LiveStrings::all();
			}
		}
		// 0.11.0: messages and discussions (absent with the setting off or below schema 16, as in 0.10.0).
		if ( $ws && CommsState::active() && ChapterRepository::is_mapped( $chapter ) ) {
			$comms = $this->comms_config( $chapter, (bool) $preview );
			if ( $comms ) {
				$config['comms']         = $comms;
				$config['i18n']['comms'] = CommsStrings::all();
			}
		}
		// 0.12.0: thinking badges and My learners (absent with the setting off or below schema 17).
		if ( $ws && BadgeState::active() && ChapterRepository::is_mapped( $chapter ) ) {
			$badges = $this->badges_config( $chapter, (bool) $preview );
			if ( $badges ) {
				$config['badges']         = $badges;
				$config['i18n']['badges'] = BadgeStrings::learner();
				if ( $badges['teacher'] ) {
					// Teacher help texts ("Look for", evidence): only for those who may review.
					$config['i18n']['badgesTeacher'] = BadgeStrings::teacher();
				}
			}
		}
		// 0.13.0: the chapter examination (absent with the setting off or below schema 18).
		if ( $ws && ExamState::active() && ChapterRepository::is_mapped( $chapter ) ) {
			$exam = $this->exam_config( $chapter, (bool) $preview );
			if ( $exam ) {
				$config['exam']         = $exam;
				$config['i18n']['exam'] = ExamStrings::learner( (int) $chapter['position'] );
				if ( $exam['teacher'] ) {
					// Marking texts: only for those who may review.
					$config['i18n']['examTeacher'] = ExamStrings::teacher( (int) $chapter['position'] );
				}
			}
		}
		// 0.14.0: progress reports (reviewers only; absent with the setting off or below schema 19).
		if ( $ws && ReportState::active() && ChapterRepository::is_mapped( $chapter ) && ReportState::service()->can_teach( $chapter ) ) {
			$config['reports']         = array(
				'chapter'  => (int) $chapter['id'],
				'position' => (int) $chapter['position'],
				'teacher'  => true,
				'max'      => ReportRules::SUMMARY_MAX,
			);
			$config['i18n']['reports'] = ReportStrings::teacher( (int) $chapter['position'] );
		}
		return ' data-tq-work="' . esc_attr( (string) wp_json_encode( $config ) ) . '"';
	}

	/**
	 * 0.12.0: what the chapter page needs for My badges and the teacher screens, or null when the
	 * user is neither an enrolled learner nor a teacher of the chapter (nor in preview).
	 *
	 * @param array $chapter Chapter (mapped).
	 * @param bool  $preview Staff preview / Student demo (read-only sample with two badges).
	 * @return array|null
	 */
	private function badges_config( $chapter, $preview ) {
		$service = BadgeState::service();
		$learner = ! $preview && $service->is_learner( $chapter );
		// Staff always open the chapter page in preview mode (as for messages in 0.11.0): the teacher
		// screens follow the review rule, not the work mode.
		$teacher = $service->can_teach( $chapter );
		if ( ! $learner && ! $teacher && ! $preview ) {
			return null;
		}
		$unseen = array();
		if ( $learner ) {
			foreach ( $service->earned_in( (int) $chapter['id'] ) as $e ) {
				if ( ! $e['seen'] ) {
					$unseen[] = array(
						'id'    => (int) $e['id'],
						'badge' => (string) $e['badge'],
					);
				}
			}
		}
		return array(
			'chapter'  => (int) $chapter['id'],
			'position' => (int) $chapter['position'],
			'learner'  => $learner,
			'teacher'  => $teacher,
			'preview'  => $preview,
			'keys'     => BadgeRules::KEYS,
			'unseen'   => $unseen,
		);
	}

	/**
	 * 0.13.0: what the chapter page needs for the examination, or null when the user is neither an
	 * enrolled learner nor a teacher of the chapter (nor in preview). No question, answer or mark is
	 * put on the page: the learner's screens ask GET /me/exam (learner view only).
	 *
	 * @param array $chapter Chapter (mapped).
	 * @param bool  $preview Staff preview / Student demo (intro only, Begin disabled).
	 * @return array|null
	 */
	private function exam_config( $chapter, $preview ) {
		$service = ExamState::service();
		$learner = ! $preview && $service->is_learner( $chapter );
		$teacher = $service->can_teach( $chapter );
		if ( ! $learner && ! $teacher && ! $preview ) {
			return null;
		}
		return array(
			'chapter'   => (int) $chapter['id'],
			'position'  => (int) $chapter['position'],
			'learner'   => $learner,
			'teacher'   => $teacher,
			'preview'   => $preview,
			'available' => $service->exists( $chapter ),
			'summary'   => $teacher ? $service->summary( $chapter ) : null,
		);
	}

	/**
	 * 0.11.0: what the chapter page needs for Messages and Discussions, or null when the user has
	 * neither (not enrolled and not a teacher of the course).
	 *
	 * @param array $chapter Chapter (mapped).
	 * @param bool  $preview Staff preview / Student demo (read-only, sample empty states).
	 * @return array|null
	 */
	private function comms_config( $chapter, $preview ) {
		$msgs    = CommsState::messages();
		$discuss = CommsState::discussions();
		$course  = (int) $chapter['tutor_course_id'];
		$subject = $this->access->subject_for_course( $course );
		$learner = $subject->tutor_available && $subject->is_enrolled;
		$managed = $msgs->managed_courses();
		$teacher = isset( $managed[ $course ] );
		if ( ! $learner && ! $teacher && ! $preview ) {
			return null;
		}
		$courses = array();
		foreach ( $this->chapters->published() as $c ) {
			$cid = ChapterRepository::is_mapped( $c ) ? (int) $c['tutor_course_id'] : 0;
			if ( $cid <= 0 || isset( $courses[ $cid ] ) ) {
				continue;
			}
			if ( isset( $managed[ $cid ] ) || ( ! $preview && $discuss->can_read( $cid ) ) ) {
				$courses[ $cid ] = array(
					'id'     => $cid,
					'title'  => (string) $this->adapter->course_title( $cid ),
					'manage' => isset( $managed[ $cid ] ),
				);
			}
		}
		$counts = CommsState::counts();
		return array(
			'chapter'  => (int) $chapter['id'],
			'course'   => $course,
			'learner'  => $learner && ! $preview,
			'teacher'  => (bool) $managed,
			'preview'  => $preview,
			'courses'  => array_values( $courses ),
			'counts'   => $counts,
			'steps'    => ( $learner && ! $preview ) ? (object) $msgs->learner_counts( (int) $chapter['id'] ) : new \stdClass(),
			'max'      => array(
				'message' => CommsRules::MESSAGE_MAX,
				'post'    => CommsRules::POST_MAX,
				'reply'   => CommsRules::REPLY_MAX,
				'title'   => CommsRules::TITLE_MAX,
			),
		);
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
		$css                      = $this->read_asset( self::CSS ) . "\n" . $this->read_asset( self::WORK_CSS ) . "\n" . $this->read_asset( self::WS_CSS );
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
			$js   = $this->read_asset( self::ROUTE_JS ) . "\n" . $this->read_asset( self::CASTLE_JS ) . "\n" . $this->read_asset( self::PROJECT_JS ) . "\n" . $this->read_asset( self::REVIEW_JS ) . "\n" . $this->read_asset( self::ACT3_JS ) . "\n" . $this->read_asset( self::WS_JS ) . "\n" . $this->read_asset( self::WORK_JS );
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
