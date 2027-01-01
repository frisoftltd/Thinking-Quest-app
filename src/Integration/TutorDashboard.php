<?php
/**
 * 0.8.0: the new Home inside Tutor's learner dashboard.
 *
 * - tutor_get_template_path (110): our dashboard/student/dashboard.php, only when Home is shown.
 * - tutor_user_preference_defaults (20): Kids is the default for qualifying learners.
 * - tutor_user_preference_data (20): keeps a learner's own Kids / Modern choice (rules in
 *   DashboardRules::preference_data()), only inside Tutor's own save request, only for the
 *   current user, only while the setting is on and the learner qualifies.
 * - tutor_student_dashboard_nav (99): "Tool Vault" after "Courses", only for a learner with a
 *   Thinking Quest course who gets Home.
 * - body_class, wp_enqueue_scripts: the Home styles and script, on the dashboard home only.
 *   0.8.1: for a learner who gets Home, every Tutor dashboard page gets the body class
 *   tq-dash-learner and the same stylesheet (menu rules only); tq-dash-home stays Home-only.
 * - 0.8.2, same filter tutor_get_template_path, same learner (on_learner()): Tutor's
 *   dashboard/components/header.php, sidebar.php and sidebar-nav-mobile.php are replaced by
 *   ours (templates/tutor/dashboard/components/): a slim top bar without the bell, the avatar
 *   menu or the mode switch, and the menu in the pilot's order (Domain\MenuRules). Tutor's
 *   account pages (Profile, Settings ...) and isolated pages use other templates and keep
 *   Tutor's look. Tutor's profile completion card is no longer printed on Home.
 *
 * 0.9.1, staff (Integration\StaffLanding::is_staff(): Tutor's instructor view, setting on,
 * schema 14, a chapter to review): the same three templates print the teacher menu
 * (Frontend\Teacher\TeacherShell, Tutor context) and a slim bar; body classes tq-staff-shell
 * and tq-staff-page-<page>; lesson-shell.css, steps.css and staff.css draw it (staff.css also
 * restyles an allow-list of Tutor pages with Tutor's own tokens). Learners are not affected.
 *
 * 0.9.3:
 * - every approved instructor is staff (StaffLanding::kind()); one without a chapter to review
 *   gets our notice page (templates/tutor/dashboard/notice.php) in place of Tutor's instructor
 *   Home, with our entries disabled in the teacher menu;
 * - the Student demo (StaffLanding::is_demo(): Tutor's learner view or ?tq_demo=1) gets the
 *   LEARNER chrome on every Tutor dashboard page, the demo note under the slim bar and "Back to
 *   teacher view"; menu links keep ?tq_demo=1; the dashboard home shows the preview Home of the
 *   landing chapter;
 * - Courses page (Home learners and the demo), through Tutor's own filters: only the Enrolled
 *   list (tutor_enrolled_courses_page_tabs), our big course card
 *   (tutor_dashboard_course_card_template -> templates/tutor/dashboard/courses/course-card.php)
 *   and, in the demo, the landing course (tutor_dashboard_courses_list);
 * - body class tq-dash-restyle on the learner Calendar, Discussions, Profile, Settings and
 *   Courses pages (dashboard.css maps Tutor's tokens there, light mode only).
 *
 * With the setting off every filter returns its input unchanged (exactly 0.7.1).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Domain\DashboardRules;
use Tangnest\ThinkingQuest\Domain\BadgeState;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\CommsState;
use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Domain\MenuRules;
use Tangnest\ThinkingQuest\Domain\ShellRules;
use Tangnest\ThinkingQuest\Frontend\Home\DashboardChrome;
use Tangnest\ThinkingQuest\Frontend\Home\HomeService;
use Tangnest\ThinkingQuest\Frontend\Home\HomeView;
use Tangnest\ThinkingQuest\Frontend\Fonts;
use Tangnest\ThinkingQuest\Frontend\NotificationBell;
use Tangnest\ThinkingQuest\Frontend\Teacher\StaffMenu;
use Tangnest\ThinkingQuest\Frontend\Teacher\TeacherShell;
use Tangnest\ThinkingQuest\Rest\RestController;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TutorDashboard {

	const TEMPLATE = 'templates/tutor/dashboard/student/dashboard.php';

	/** 0.9.3: the notice page of an instructor without a chapter to review. */
	const NOTICE = 'templates/tutor/dashboard/notice.php';

	/** 0.9.3: our course card on Tutor's Courses page. */
	const CARD = 'templates/tutor/dashboard/courses/course-card.php';

	/** 0.9.3: learner pages with the token restyle (Home learners and the demo). */
	const LEARNER_RESTYLE = array( 'calendar', 'discussions', 'question-answer', 'account', 'courses' );

	/** 0.9.3: the castle picture (course covers of Thinking Quest courses without a picture). */
	const CASTLE = 'assets/img/castle-explorer-800.webp';

	/** 0.8.2: Tutor template name => our file, for a learner who gets Home on any dashboard page. */
	const CHROME = array(
		'dashboard/components/header'             => 'templates/tutor/dashboard/components/header.php',
		'dashboard/components/sidebar'            => 'templates/tutor/dashboard/components/sidebar.php',
		'dashboard/components/sidebar-nav-mobile' => 'templates/tutor/dashboard/components/sidebar-nav-mobile.php',
	);
	const HANDLE   = 'tq-dashboard';
	const CSS      = 'assets/src/styles/dashboard.css';
	const JS       = 'assets/src/learner/dashboard.js';

	/** 0.9.1: the staff shell on Tutor pages (and Course tools on the chapter view). */
	const STAFF_HANDLE = 'tq-staff';
	const STAFF_CSS    = 'assets/src/styles/staff.css';
	const STAFF_JS     = 'assets/src/teacher/staff.js';
	const LS_HANDLE    = 'tq-lesson-shell';
	const LS_CSS       = 'assets/src/styles/lesson-shell.css';
	const STEPS_HANDLE = 'tq-steps';
	const STEPS_CSS    = 'assets/src/styles/steps.css';

	/** 0.9.1: Tutor pages restyled for staff (generic Tutor markup only; builders never). */
	const RESTYLE = array( 'my-courses', 'quiz-attempts', 'announcements', 'discussions', 'account', 'assignments', 'certificate', 'analytics', 'zoom', 'google-meet', 'my-bundles', 'bundles' );

	/** @var TutorAdapter */
	private $adapter;

	/** @var HomeService */
	private $home;

	/** @var bool|null Home is shown on this dashboard request. */
	private $on_home = null;

	/** @var bool|null A learner who gets Home is on any Tutor dashboard page (0.8.1). */
	private $on_learner = null;

	/** @var array|null 0.8.2: menu entries of this request. */
	private $menu = null;

	/** @var StaffLanding|null 0.9.1 */
	private $staff;

	/** @var bool|null 0.9.1: staff shell on this Tutor page. */
	private $on_staff = null;

	/** @var bool|null 0.9.3: Student demo (learner chrome) on this Tutor page. */
	private $on_demo = null;

	/** @var array|null 0.9.3: the demo menu of this request. */
	private $demo_menu = null;

	public function __construct( TutorAdapter $adapter, HomeService $home, ?StaffLanding $staff = null ) {
		$this->adapter = $adapter;
		$this->home    = $home;
		$this->staff   = $staff;
	}

	public function register() {
		add_filter( 'tutor_get_template_path', array( $this, 'template_path' ), 110, 2 );
		add_filter( 'tutor_user_preference_defaults', array( $this, 'preference_defaults' ), 20 );
		add_filter( 'tutor_user_preference_data', array( $this, 'preference_data' ), 20, 2 );
		add_filter( 'tutor_student_dashboard_nav', array( $this, 'nav' ), 99 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'tangnest_quest_dashboard_home', array( $this, 'render' ) );
		add_action( 'tangnest_quest_dashboard_header', array( $this, 'render_header' ) );
		add_action( 'tangnest_quest_dashboard_sidebar', array( $this, 'render_sidebar' ) );
		add_action( 'tangnest_quest_dashboard_nav_mobile', array( $this, 'render_nav_mobile' ) );
		add_action( 'tangnest_quest_dashboard_notice', array( $this, 'render_notice' ) ); // 0.9.3
		add_action( 'tangnest_quest_course_card', array( $this, 'render_course_card' ) ); // 0.9.3
		add_filter( 'tutor_enrolled_courses_page_tabs', array( $this, 'course_tabs' ), 99 ); // 0.9.3
		add_filter( 'tutor_dashboard_course_card_template', array( $this, 'course_card_template' ), 99, 2 ); // 0.9.3
		add_filter( 'tutor_dashboard_courses_list', array( $this, 'courses_list' ), 99, 2 ); // 0.9.3
		add_filter( 'language_attributes', array( $this, 'language_attributes' ), 20 ); // 0.9.3
	}

	/**
	 * 0.9.3, filter language_attributes: in the Student demo the page is drawn as a child sees it
	 * (Tutor's Kids attribute on <html>, which Tutor adds itself for Kids learners).
	 *
	 * @param mixed $output Attributes.
	 * @return mixed
	 */
	public function language_attributes( $output ) {
		if ( ! is_string( $output ) || ! $this->enabled() || false !== strpos( $output, 'data-tutor-ui' ) || ! $this->on_demo() ) {
			return $output;
		}
		return $output . ' data-tutor-ui="kids"';
	}

	/**
	 * Is the setting on at all? Cheap check first, so the filters cost nothing when it is off.
	 *
	 * @return bool
	 */
	private function enabled() {
		return Settings::home_dashboard();
	}

	/**
	 * @param string $location Tutor's template file.
	 * @param string $template Template name (dots already turned into folder separators).
	 * @return string
	 */
	public function template_path( $location, $template = '' ) {
		if ( ! $this->enabled() ) {
			return $location;
		}
		$name = str_replace( '\\', '/', (string) $template );
		if ( isset( self::CHROME[ $name ] ) ) {
			if ( ! $this->on_learner() && ! $this->on_staff() && ! $this->on_demo() ) {
				return $location;
			}
			$file = TQ_PLUGIN_DIR . self::CHROME[ $name ];
			return is_readable( $file ) ? $file : $location;
		}
		if ( 'dashboard/dashboard' === $name ) {
			// 0.9.3: Tutor's instructor Home: the notice (no chapter to review) or the demo Home.
			$file = '';
			if ( $this->on_demo() ) {
				$file = '' !== $this->staff->nav()->demo_url() ? self::TEMPLATE : self::NOTICE;
			} elseif ( $this->on_staff() && ShellRules::INSTRUCTOR === $this->staff->kind() && ! StaffLanding::tutor_home_requested() ) {
				$file = self::NOTICE;
			}
			return ( '' !== $file && is_readable( TQ_PLUGIN_DIR . $file ) ) ? TQ_PLUGIN_DIR . $file : $location;
		}
		if ( 'dashboard/student/dashboard' !== $name ) {
			return $location;
		}
		if ( $this->on_demo() ) {
			// 0.9.3: Tutor's learner view of staff: the demo Home when there is a chapter.
			$file = TQ_PLUGIN_DIR . self::TEMPLATE;
			return ( '' !== $this->staff->nav()->demo_url() && is_readable( $file ) ) ? $file : $location;
		}
		if ( ! $this->home->shows_home() ) {
			return $location;
		}
		$file = TQ_PLUGIN_DIR . self::TEMPLATE;
		return is_readable( $file ) ? $file : $location;
	}

	/**
	 * @param mixed $defaults Tutor's default preferences.
	 * @return mixed
	 */
	public function preference_defaults( $defaults ) {
		if ( ! is_array( $defaults ) || ! $this->enabled() || ! $this->home->qualifies() ) {
			return $defaults;
		}
		$defaults['learning_mood'] = DashboardRules::MOOD_KIDS;
		return $defaults;
	}

	/**
	 * @param mixed $prefs   Tutor's combined preferences about to be stored.
	 * @param int   $user_id User whose preferences are saved.
	 * @return mixed
	 */
	public function preference_data( $prefs, $user_id = 0 ) {
		if ( ! is_array( $prefs ) || ! $this->enabled() || ! $this->adapter->is_preference_save_request() ) {
			return $prefs;
		}
		$current = (int) get_current_user_id();
		if ( $current <= 0 || (int) $user_id !== $current || ! $this->home->qualifies() ) {
			return $prefs;
		}
		return DashboardRules::preference_data( $prefs, $this->adapter->posted_learning_mood(), $this->adapter->stored_learning_mood( $current ) );
	}

	/**
	 * @param mixed $items Tutor's learner menu.
	 * @return mixed
	 */
	public function nav( $items ) {
		if ( ! is_array( $items ) || ! $this->enabled() || ! $this->home->shows_home() || ! $this->home->has_quest_course() ) {
			return $items;
		}
		$url = $this->home->vault_url();
		if ( '' === $url || isset( $items['tq-tool-vault'] ) ) {
			return $items;
		}
		$entry = array(
			'tq-tool-vault' => array(
				'title'       => __( 'Tool Vault', 'tangnest-thinking-quest' ),
				'icon'        => 'bulb-line',
				'active_icon' => 'bulb',
				'url'         => $url,
			),
		);
		$out   = array();
		$added = false;
		foreach ( $items as $key => $item ) {
			$out[ $key ] = $item;
			if ( 'courses' === $key ) {
				$out   = array_merge( $out, $entry );
				$added = true;
			}
		}
		return $added ? $out : array_merge( $out, $entry );
	}

	/**
	 * Home is shown on this request (Tutor's dashboard home for a learner who gets Home).
	 *
	 * @return bool
	 */
	private function on_home() {
		if ( null === $this->on_home ) {
			$this->on_home = $this->enabled() && $this->adapter->is_dashboard_home() && $this->home->shows_home();
		}
		return $this->on_home;
	}

	/**
	 * 0.8.1: the same learner on any Tutor dashboard page (menu rules only).
	 *
	 * @return bool
	 */
	private function on_learner() {
		if ( null === $this->on_learner ) {
			$this->on_learner = $this->enabled() && $this->adapter->is_dashboard_page() && $this->home->shows_home();
		}
		return $this->on_learner;
	}

	/**
	 * 0.9.1: a staff member in Tutor's instructor view on a Tutor dashboard page (and not a Home
	 * learner).
	 *
	 * @return bool
	 */
	public function on_staff() {
		if ( null === $this->on_staff ) {
			$this->on_staff = $this->enabled() && null !== $this->staff && $this->adapter->is_dashboard_page() && ! $this->on_learner() && $this->staff->is_staff();
		}
		return $this->on_staff;
	}

	/**
	 * 0.9.3: a staff member in the Student demo (Tutor's learner view or ?tq_demo=1) on a Tutor
	 * dashboard page (and not a Home learner).
	 *
	 * @return bool
	 */
	public function on_demo() {
		if ( null === $this->on_demo ) {
			$this->on_demo = $this->enabled() && null !== $this->staff && $this->adapter->is_dashboard_page() && ! $this->on_learner() && $this->staff->is_demo();
		}
		return $this->on_demo;
	}

	/**
	 * 0.9.3: the demo Home (the dashboard home in the demo, with a chapter to show).
	 *
	 * @return bool
	 */
	private function on_demo_home() {
		return $this->on_demo() && $this->adapter->is_dashboard_home() && '' !== $this->staff->nav()->demo_url();
	}

	/**
	 * 0.9.1: the page name for body classes ('home' for the dashboard home).
	 *
	 * @return string
	 */
	private function staff_page() {
		$slug = sanitize_html_class( $this->adapter->dashboard_slug() );
		return '' !== $slug ? $slug : 'home';
	}

	/**
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( $this->on_staff() ) {
			$page      = $this->staff_page();
			$classes[] = 'tq-ws-shell'; // lesson-shell.css draws the navy menu and the phone bar.
			$classes[] = 'tq-ws-teacher';
			$classes[] = 'tq-staff-shell';
			$classes[] = 'tq-staff-page-' . $page;
			if ( in_array( $page, self::RESTYLE, true ) ) {
				$classes[] = 'tq-staff-restyle';
			}
			return $classes;
		}
		$demo = $this->on_demo();
		if ( ! $demo && ! $this->on_learner() ) {
			return $classes;
		}
		$classes[] = 'tq-dash-learner'; // Navy menu on every dashboard page.
		if ( $this->adapter->has_dark_brand_logo() ) {
			$classes[] = 'tq-dash-logo'; // Tutor's dark-mode logo is shown instead of the site name.
		}
		if ( $demo ? $this->on_demo_home() : $this->on_home() ) {
			$classes[] = 'tq-dash-home'; // dashboard.css hides Tutor's header greeting: Home greets once.
		}
		if ( $demo ) {
			$classes[] = 'tq-dash-demo'; // 0.9.3: the Student demo.
		}
		$slug = (string) $this->adapter->dashboard_slug();
		if ( in_array( $slug, self::LEARNER_RESTYLE, true ) ) {
			$classes[] = 'tq-dash-restyle'; // 0.9.3: Tutor's tokens in our colours (light mode).
			if ( 'courses' === $slug ) {
				$classes[] = 'tq-dash-courses'; // 0.9.3: our course cards.
			}
		}
		return $classes;
	}

	public function enqueue() {
		if ( $this->on_staff() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			Fonts::enqueue(); // 0.14.2: one font in the shell.
			wp_enqueue_style( self::LS_HANDLE, TQ_PLUGIN_URL . self::LS_CSS, array(), TQ_VERSION );
			wp_enqueue_style( self::STEPS_HANDLE, TQ_PLUGIN_URL . self::STEPS_CSS, array( self::LS_HANDLE ), TQ_VERSION );
			wp_enqueue_style( self::STAFF_HANDLE, TQ_PLUGIN_URL . self::STAFF_CSS, array( self::STEPS_HANDLE ), TQ_VERSION );
			wp_enqueue_script( self::STAFF_HANDLE, TQ_PLUGIN_URL . self::STAFF_JS, array(), TQ_VERSION, true );
			NotificationBell::enqueue(); // 0.10.0: nothing when live classes are off.
			return;
		}
		$demo = $this->on_demo();
		if ( ! $demo && ! $this->on_learner() ) {
			return;
		}
		if ( $demo || $this->on_home() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
		Fonts::enqueue(); // 0.14.2: one font in the shell.
		wp_enqueue_style( self::HANDLE, TQ_PLUGIN_URL . self::CSS, array(), TQ_VERSION );
		wp_enqueue_script( self::HANDLE, TQ_PLUGIN_URL . self::JS, array(), TQ_VERSION, true );
		NotificationBell::enqueue(); // 0.10.0: nothing when live classes are off.
	}

	/**
	 * Our template: Tutor's hooks and notices, then Home.
	 */
	public function render() {
		$user_id = (int) get_current_user_id();
		do_action( 'tutor_before_dashboard_content' );
		if ( $this->on_demo() ) {
			echo $this->demo_home(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in HomeView.
			return;
		}
		if ( $this->adapter->has_pending_instructor_application( $user_id ) ) {
			$this->adapter->load_template( 'dashboard.instructor.instructor-request-alert' );
		}
		if ( ! wp_style_is( self::HANDLE, 'done' ) && ! wp_style_is( self::HANDLE, 'enqueued' ) ) {
			// The page was not recognised as the dashboard home early enough: print the styles here.
			$css = is_readable( TQ_PLUGIN_DIR . self::CSS ) ? (string) file_get_contents( TQ_PLUGIN_DIR . self::CSS ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$css = str_replace( '../../img/', esc_url_raw( TQ_PLUGIN_URL . 'assets/img/' ), $css ); // 0.8.1: the menu picture.
			echo '<style id="tq-dashboard-inline-css">' . str_ireplace( '</style', '<\/style', $css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- our own file.
			echo Fonts::inline(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 0.14.2: our own file.
			wp_enqueue_script( self::HANDLE, TQ_PLUGIN_URL . self::JS, array(), TQ_VERSION, true );
		}
		echo $this->markup( isset( $_GET['tq_course'] ) ? absint( wp_unslash( $_GET['tq_course'] ) ) : 0, isset( $_GET['tq_chapter'] ) ? absint( wp_unslash( $_GET['tq_chapter'] ) ) : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped,WordPress.Security.NonceVerification.Recommended -- escaped in HomeView; a course id is checked against enrolment.
		// 0.8.2: Tutor's profile completion card is not printed for Home learners.
		do_action( 'tutor_after_continue_learning_section' );
	}

	/**
	 * 0.8.2: the slim top bar ("My learning" on Home, Tutor's page title elsewhere).
	 */
	public function render_header() {
		if ( $this->on_staff() ) {
			$this->render_staff_header();
			return;
		}
		$demo = $this->on_demo();
		if ( ! $demo && ! $this->on_learner() ) {
			return;
		}
		$user_id = (int) get_current_user_id();
		$user    = get_userdata( $user_id );
		$view    = new DashboardChrome();
		$home    = $demo ? $this->on_demo_home() : $this->on_home();
		$extra   = array();
		if ( $demo ) {
			// 0.9.3: "Back to teacher view" (Tutor's view switch too when Tutor is in learner view).
			$back  = $this->staff->nav()->url();
			$extra = array(
				'demo' => TeacherShell::demo_link(
					'' !== $back ? $back : (string) $this->adapter->dashboard_url(),
					true,
					$this->adapter->is_instructor_view() ? array() : (array) $this->adapter->switch_view_request()
				),
				'note' => true,
			);
		}
		echo $view->header( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in DashboardChrome.
			$extra + array(
				'bell'     => NotificationBell::html( 'dash' ), // 0.10.0: '' when live classes are off.
				'home'     => $home,
				'title'    => $home ? __( 'My learning', 'tangnest-thinking-quest' ) : $this->adapter->dashboard_page_title(),
				'name'     => self::first_name( $user_id ),
				'initials' => MenuRules::initials(
					(string) get_user_meta( $user_id, 'first_name', true ),
					(string) get_user_meta( $user_id, 'last_name', true ),
					$user ? (string) $user->display_name : ''
				),
			)
		);
	}

	/**
	 * 0.8.2: the left menu.
	 */
	public function render_sidebar() {
		if ( $this->on_staff() ) {
			$this->render_staff_menu();
			return;
		}
		if ( ! $this->on_demo() && ! $this->on_learner() ) {
			return;
		}
		$menu = $this->on_demo() ? $this->demo_menu() : $this->menu();
		$view = new DashboardChrome();
		echo $view->sidebar( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in DashboardChrome; the logo is Tutor's own template output.
			array(
				'logo'        => $this->adapter->shows_dashboard_site_header() ? null : $this->adapter->template_html( 'shared.brand-logo' ),
				'home_url'    => home_url( '/' ),
				'main'        => $this->with_icons( $menu['main'], $this->kids_size( 24, 20 ) ),
				'account'     => $this->with_icons( $menu['account'], $this->kids_size( 24, 20 ) ),
			) + $this->labels()
		);
	}

	/**
	 * 0.8.2: the phone bar and its More list.
	 */
	public function render_nav_mobile() {
		if ( $this->on_staff() ) {
			return; // 0.9.1: the staff phone bar is printed with the side menu.
		}
		if ( ! $this->on_demo() && ! $this->on_learner() ) {
			return;
		}
		$menu  = $this->on_demo() ? $this->demo_menu() : $this->menu();
		$phone = MenuRules::phone( $menu['main'] );
		$small = $this->kids_size( 20, 16 );
		$view  = new DashboardChrome();
		echo $view->phone( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in DashboardChrome.
			array(
				'bar'      => $this->with_icons( $phone['bar'], 20 ),
				'more'     => $this->with_icons( $phone['more'], $small ),
				'account'  => $this->with_icons( $menu['account'], $small ),
				'back_url' => home_url( '/' ),
				'more_svg' => $this->adapter->svg_icon( 'ellipses', 20 ),
				'back_svg' => $this->adapter->svg_icon( 'back-2', $small ),
			) + $this->labels()
		);
	}

	/**
	 * 0.9.1: the staff slim bar: Tutor's page title, first name and initials (no bell, no
	 * avatar menu, no mode switch).
	 */
	private function render_staff_header() {
		$user_id = (int) get_current_user_id();
		$user    = get_userdata( $user_id );
		$view    = new DashboardChrome();
		$demo    = $this->staff->nav()->demo_url(); // 0.9.3: '' for an instructor without a chapter.
		echo $view->header( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in DashboardChrome.
			array(
				'demo'     => '' !== $demo ? TeacherShell::demo_link( $demo ) : '',
				'bell'     => NotificationBell::html( 'dash' ), // 0.10.0: '' when live classes are off.
				'home'     => false,
				'title'    => $this->adapter->dashboard_page_title(),
				'name'     => self::first_name( $user_id ),
				'initials' => MenuRules::initials(
					(string) get_user_meta( $user_id, 'first_name', true ),
					(string) get_user_meta( $user_id, 'last_name', true ),
					$user ? (string) $user->display_name : ''
				),
			)
		);
	}

	/**
	 * 0.9.1: the teacher menu in place of Tutor's sidebar (side menu and phone bar).
	 */
	private function render_staff_menu() {
		$nav  = $this->staff->nav();
		$menu = ( new StaffMenu( $this->adapter ) )->build(
			array(
				'context'    => 'tutor',
				'id'         => 'dash',
				'landing'    => $nav->url(),
				'project'    => $nav->has_project(),
				'slug'       => $this->adapter->dashboard_slug(),
				'tutor_home' => StaffLanding::tutor_home_requested(),
				'locked'     => ShellRules::INSTRUCTOR === $this->staff->kind(), // 0.9.3
			)
		);
		( new TeacherShell() )->render( $menu );
	}

	/**
	 * 0.8.3: the same menu for the chapter's lesson page (ChapterShortcode), or null when this
	 * learner does not get Home. Nothing is current (workspace.js marks Tool Vault while it is
	 * open); Tool Vault opens this chapter's own #tq-vault.
	 *
	 * 0.8.4: $preview = staff preview of the lesson (setting on, any staff member): the LEARNER
	 * menu (Tutor's learner items, not the instructor menu Tutor gives staff), Home opens this
	 * page's #tq-home, Tool Vault is added here (the dashboard adds it only for Home learners).
	 *
	 * @param bool $preview Staff preview.
	 * @return array|null Entries with icons, labels and the logo for LearnerMenu / DashboardChrome.
	 */
	public function lesson_menu( $preview = false ) {
		if ( ! $this->enabled() || ( ! $preview && ! $this->home->shows_home() ) ) {
			return null;
		}
		$menu = $preview ? $this->preview_menu() : $this->menu();
		if ( empty( $menu['main'] ) ) {
			return null;
		}
		$size = $preview ? 24 : $this->kids_size( 24, 20 );
		$main = $this->lesson_entries( $menu['main'], $preview );
		$user = get_userdata( (int) get_current_user_id() );
		$uid  = (int) get_current_user_id();
		$ph   = MenuRules::phone( $main );
		return array(
			'logo'      => $this->adapter->shows_dashboard_site_header() ? null : $this->adapter->template_html( 'shared.brand-logo' ),
			'dark_logo' => $this->adapter->has_dark_brand_logo(),
			'home_url'  => home_url( '/' ),
			'main'      => $this->with_lesson_icons( $main, $size ),
			'account'   => $this->with_lesson_icons( $menu['account'], $size ),
			'bar'       => $this->with_lesson_icons( $ph['bar'], 20 ),
			'more'      => $this->with_lesson_icons( $ph['more'], $preview ? 20 : $this->kids_size( 20, 16 ) ),
			'more_acc'  => $this->with_lesson_icons( $menu['account'], $preview ? 20 : $this->kids_size( 20, 16 ) ),
			'back_url'  => home_url( '/' ),
			'more_svg'  => $this->adapter->svg_icon( 'ellipses', 20 ),
			'back_svg'  => $this->adapter->svg_icon( 'back-2', $preview ? 20 : $this->kids_size( 20, 16 ) ),
			'initials'  => MenuRules::initials(
				(string) get_user_meta( $uid, 'first_name', true ),
				(string) get_user_meta( $uid, 'last_name', true ),
				$user ? (string) $user->display_name : ''
			),
			'labels'    => $this->labels(),
		);
	}

	/**
	 * 0.8.3: Tool Vault points to this page's #tq-vault. 0.8.4: in staff preview Home points to
	 * this page's #tq-home (staff have Tutor's instructor dashboard at the dashboard address).
	 *
	 * @param array $entries Main entries.
	 * @param bool  $preview Staff preview.
	 * @return array
	 */
	private function lesson_entries( array $entries, $preview = false ) {
		foreach ( $entries as $i => $e ) {
			if ( 'tq-tool-vault' === $e['key'] ) {
				$entries[ $i ]['url'] = '#tq-vault';
			} elseif ( 'live-classes' === $e['key'] && 'ours' === $e['kind'] ) {
				$entries[ $i ]['url'] = '#tq-live'; // 0.10.0
			} elseif ( 'messages' === $e['key'] && 'ours' === $e['kind'] ) {
				$entries[ $i ]['url'] = '#tq-messages'; // 0.11.0
			} elseif ( 'discussions' === $e['key'] && 'ours' === $e['kind'] ) {
				$entries[ $i ]['url'] = '#tq-discussions'; // 0.11.0
			} elseif ( 'my-badges' === $e['key'] && 'ours' === $e['kind'] ) {
				$entries[ $i ]['url'] = '#tq-badges'; // 0.12.0
			} elseif ( 'exam' === $e['key'] && 'ours' === $e['kind'] ) {
				$entries[ $i ]['url'] = '#tq-exam'; // 0.13.0
			} elseif ( $preview && 'index' === $e['key'] ) {
				$entries[ $i ]['url'] = '#tq-home';
			}
		}
		return $entries;
	}

	/**
	 * 0.8.4: the learner menu for staff preview: Tutor's learner items plus Tool Vault after
	 * Courses (its address is set to #tq-vault by lesson_entries()).
	 *
	 * @return array
	 */
	private function preview_menu() {
		return $this->demo_items( '#tq-vault', '', LiveService::active() ? '#tq-live' : '', CommsState::active() ? '#tq-' : '', BadgeState::active() ? '#tq-badges' : '', ExamState::active() ? '#tq-exam' : '' );
	}

	/**
	 * 0.9.3: the learner menu of the Student demo: Tutor's learner items with ?tq_demo=1 (so the
	 * next Tutor page keeps the learner chrome), Tool Vault after Courses when given, Profile and
	 * Settings with the flag too.
	 *
	 * @param string $vault Tool Vault address ('' = left out).
	 * @param string $home  Home address ('' = Tutor's, with the flag).
	 * @param string $live  0.10.0: our Live classes page ('' = as 0.9.3).
	 * @param string $comms 0.11.0: address prefix of Messages / Discussions ('…#tq-'; '' = off).
	 * @param string $badges 0.12.0: My badges address ('' = off).
	 * @param string $exam   0.13.0: Examination address ('' = off; the demo shows the intro only).
	 * @return array MenuRules::menu() result.
	 */
	private function demo_items( $vault, $home = '', $live = '', $comms = '', $badges = '', $exam = '' ) {
		$items = array();
		foreach ( $this->adapter->learner_nav_items() as $key => $item ) {
			if ( is_array( $item ) && isset( $item['url'] ) && '' !== (string) $item['url'] ) {
				$item['url'] = self::demo_arg( (string) $item['url'] );
			}
			if ( 'index' === $key && '' !== $home && is_array( $item ) ) {
				$item['url'] = $home;
			}
			$items[ $key ] = $item;
			if ( 'courses' === $key && '' !== $vault ) {
				$items['tq-tool-vault'] = array(
					'title'       => __( 'Tool Vault', 'tangnest-thinking-quest' ),
					'url'         => $vault,
					'icon'        => 'bulb-line',
					'active_icon' => 'bulb',
				);
			}
		}
		return MenuRules::menu(
			$items,
			array(
				'live'        => $live,
				'messages'    => '' !== $comms ? $comms . 'messages' : '', // 0.11.0: read-only demo.
				'discussions' => '' !== $comms ? $comms . 'discussions' : '',
				'badges'      => $badges, // 0.12.0: read-only sample.
				'exam'        => $exam, // 0.13.0: intro only.
				'explore'     => $this->adapter->course_archive_url(),
				'profile'     => self::demo_arg( (string) $this->adapter->account_url( 'profile' ) ),
				'settings' => self::demo_arg( (string) $this->adapter->account_url( 'settings' ) ),
				'logout'   => $this->adapter->logout_url(),
			),
			$this->menu_labels()
		);
	}

	/**
	 * 0.9.3: the Student demo menu on Tutor pages: Home and Tool Vault open the landing chapter's
	 * preview (#tq-home, #tq-vault); without a chapter, Tutor's Home and no Tool Vault.
	 *
	 * @return array
	 */
	private function demo_menu() {
		if ( null === $this->demo_menu ) {
			$lesson          = $this->staff->nav()->demo_url();
			$this->demo_menu = $this->demo_items( '' !== $lesson ? $lesson . '#tq-vault' : '', '' !== $lesson ? $lesson . '#tq-home' : '', ( '' !== $lesson && LiveService::active() ) ? $lesson . '#tq-live' : '', ( '' !== $lesson && CommsState::active() ) ? $lesson . '#tq-' : '', ( '' !== $lesson && BadgeState::active() ) ? $lesson . '#tq-badges' : '', ( '' !== $lesson && ExamState::active() ) ? $lesson . '#tq-exam' : '' );
		}
		return $this->demo_menu;
	}

	/**
	 * 0.9.3: an address with ?tq_demo=1 ('' stays '').
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function demo_arg( $url ) {
		return '' === (string) $url ? '' : (string) add_query_arg( ShellRules::DEMO_ARG, '1', (string) $url );
	}

	/**
	 * 0.9.3: the demo Home: the preview Home of the landing chapter (read-only, as on the lesson
	 * preview), or the notice when there is no chapter.
	 *
	 * @return string
	 */
	private function demo_home() {
		$chapter = $this->staff->nav()->landing_chapter();
		$lesson  = $this->staff->nav()->demo_url();
		$panel   = ( $chapter && '' !== $lesson ) ? $this->home->preview_panel( (int) $chapter['tutor_course_id'], (int) $chapter['id'] ) : null;
		if ( ! is_array( $panel ) ) {
			return $this->notice_markup();
		}
		$view = new HomeView();
		return '<div class="tq-dash tq-dash--preview tq-dash--demo"><div class="tq-dash__panel">'
			. $view->panel( $panel, self::first_name( (int) get_current_user_id() ), $lesson, array( 'pick' => false ) )
			. '</div></div>';
	}

	/**
	 * 0.9.3: action tangnest_quest_dashboard_notice (our notice template).
	 */
	public function render_notice() {
		do_action( 'tutor_before_dashboard_content' );
		echo $this->notice_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped below.
	}

	/**
	 * 0.9.3: the notice of an instructor without a chapter to review.
	 *
	 * @return string
	 */
	public function notice_markup() {
		return '<section class="tq-notice" aria-labelledby="tq-notice-title">'
			. '<h2 class="tq-notice__title" id="tq-notice-title">' . esc_html__( 'Overview', 'tangnest-thinking-quest' ) . '</h2>'
			. '<p class="tq-notice__text">' . esc_html__( 'You are not assigned to a course yet. Ask your administrator to make you an instructor of a course with a Thinking Quest chapter.', 'tangnest-thinking-quest' ) . '</p>'
			. '<p class="tq-notice__next"><b>' . esc_html__( 'What happens next:', 'tangnest-thinking-quest' ) . '</b> ' . esc_html__( 'once you are assigned, reload this page and your Class overview opens here.', 'tangnest-thinking-quest' ) . '</p>'
			. '</section>';
	}

	/* ---------------- 0.9.3: the Courses page ---------------- */

	/**
	 * Is the Courses page ours on this request (Home learners and the Student demo)?
	 *
	 * @return bool
	 */
	private function courses_ours() {
		return $this->enabled() && ( $this->on_learner() || $this->on_demo() );
	}

	/**
	 * Filter tutor_enrolled_courses_page_tabs: only the Enrolled list (other tab addresses fall
	 * back to it in Tutor's template; Wishlist and Quiz Attempts keep their own pages).
	 *
	 * @param mixed $tabs Tutor's tabs.
	 * @return mixed
	 */
	public function course_tabs( $tabs ) {
		if ( ! is_array( $tabs ) || ! isset( $tabs['courses'] ) || ! $this->courses_ours() ) {
			return $tabs;
		}
		return array( 'courses' => $tabs['courses'] );
	}

	/**
	 * Filter tutor_dashboard_course_card_template: our card template.
	 *
	 * @param mixed $template  Tutor's card file.
	 * @param int   $course_id Course id.
	 * @return mixed
	 */
	public function course_card_template( $template, $course_id = 0 ) {
		if ( ! $this->courses_ours() || ! is_readable( TQ_PLUGIN_DIR . self::CARD ) ) {
			return $template;
		}
		return TQ_PLUGIN_DIR . self::CARD;
	}

	/**
	 * Filter tutor_dashboard_courses_list: in the Student demo the Enrolled list shows the landing
	 * chapter's course (staff are not enrolled).
	 *
	 * @param mixed  $list       Tutor's query.
	 * @param string $active_tab Tab.
	 * @return mixed
	 */
	public function courses_list( $list, $active_tab = 'courses' ) {
		if ( 'courses' !== $active_tab || ! $this->enabled() || ! $this->on_demo() ) {
			return $list;
		}
		$chapter = $this->staff->nav()->landing_chapter();
		if ( ! $chapter ) {
			return $list;
		}
		$query = $this->adapter->courses_query( array( (int) $chapter['tutor_course_id'] ) );
		return $query ? $query : $list;
	}

	/**
	 * Action tangnest_quest_course_card: one big course card (cover, title, progress, one button).
	 *
	 * @param int $course_id Course id.
	 */
	public function render_course_card( $course_id ) {
		echo $this->course_card( (int) $course_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in course_card().
	}

	/**
	 * @param int $course_id Course id.
	 * @return string
	 */
	public function course_card( $course_id ) {
		$course_id = (int) $course_id;
		$title     = $this->adapter->course_title( $course_id );
		if ( $course_id <= 0 || '' === $title ) {
			return '';
		}
		$demo     = $this->on_demo();
		$thumb    = $this->adapter->course_thumbnail_url( $course_id );
		$quest    = array_key_exists( $course_id, $this->home->quest_courses() );
		$progress = $demo ? 0 : $this->adapter->course_progress( $course_id, (int) get_current_user_id() );
		$url      = $demo ? $this->staff->nav()->demo_url() : '';
		$url      = '' !== $url ? $url : $this->adapter->course_continue_url( $course_id );
		$cover    = '' !== $thumb ? 'img' : ( $quest ? 'castle' : 'plain' );
		$h        = '<article class="tq-ccard tq-ccard--' . $cover . '">';
		$h       .= '<div class="tq-ccard__cover" aria-hidden="true">';
		if ( 'plain' === $cover ) {
			$h .= '<span class="tq-ccard__initials">' . esc_html( MenuRules::initials( '', '', $title ) ) . '</span>';
		} else {
			$h .= '<img src="' . esc_url( 'img' === $cover ? $thumb : TQ_PLUGIN_URL . self::CASTLE ) . '" alt="" loading="lazy" decoding="async">';
		}
		$h .= '</div><div class="tq-ccard__body">';
		$h .= '<h3 class="tq-ccard__title">' . esc_html( $title ) . '</h3>';
		/* translators: %d: percent of the course completed. */
		$done = sprintf( __( '%d%% complete', 'tangnest-thinking-quest' ), $progress );
		$h   .= '<div class="tq-ccard__progress"><div class="tq-ccard__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . (int) $progress . '" aria-label="' . esc_attr__( 'Course progress', 'tangnest-thinking-quest' ) . '"><span style="width:' . (int) $progress . '%"></span></div>';
		$h   .= '<span class="tq-ccard__pct">' . esc_html( $done ) . '</span></div>';
		if ( '' !== $url ) {
			$h .= '<a class="tq-ccard__btn" href="' . esc_url( $url ) . '">' . esc_html( $progress > 0 ? __( 'Continue', 'tangnest-thinking-quest' ) : __( 'Start', 'tangnest-thinking-quest' ) ) . '<span class="tq-dash-sr">: ' . esc_html( $title ) . '</span></a>';
		}
		return $h . '</div></article>';
	}

	/**
	 * 0.8.3: icons for the lesson page; no entry is current there.
	 *
	 * @param array $entries Entries.
	 * @param int   $size    Icon size.
	 * @return array
	 */
	private function with_lesson_icons( array $entries, $size ) {
		foreach ( $entries as $i => $e ) {
			$entries[ $i ]['current'] = false;
			$entries[ $i ]['svg']     = 'tutor' === $e['kind'] ? $this->adapter->svg_icon( $e['icon'], $size ) : DashboardChrome::icon( $e['icon'], $size );
		}
		return $entries;
	}

	/**
	 * 0.8.2: the menu entries for this request (Tutor's items, read once per request).
	 *
	 * @return array
	 */
	private function menu() {
		if ( null === $this->menu ) {
			$this->menu = MenuRules::menu(
				$this->adapter->dashboard_nav_items(),
				array(
					'live'     => $this->home->live_url(), // 0.10.0: '' when live classes are off.
					'messages' => $this->home->comms_url( '#tq-messages' ), // 0.11.0: '' when off.
					'messages_count' => CommsState::counts()['messages'],
					'discussions' => $this->home->comms_url( '#tq-discussions' ),
					'badges'   => $this->home->badges_url(), // 0.12.0: '' when off.
					'exam'     => $this->home->exam_url(), // 0.13.0: '' when off.
					'explore'  => $this->adapter->course_archive_url(),
					'profile'  => $this->adapter->account_url( 'profile' ),
					'settings' => $this->adapter->account_url( 'settings' ),
					'logout'   => $this->adapter->logout_url(),
				),
				$this->menu_labels()
			);
		}
		return $this->menu;
	}

	/**
	 * @return array Labels for MenuRules::menu().
	 */
	private function menu_labels() {
		return array(
			'badges'   => __( 'My badges', 'tangnest-thinking-quest' ),
			'exam'     => __( 'Examination', 'tangnest-thinking-quest' ), // 0.13.0
			'messages' => __( 'Messages', 'tangnest-thinking-quest' ),
			'discussions' => __( 'Discussions', 'tangnest-thinking-quest' ), // 0.11.0
			'live'     => __( 'Live Classes', 'tangnest-thinking-quest' ),
			'explore'  => __( 'Explore Courses', 'tangnest-thinking-quest' ),
			'profile'  => __( 'Profile', 'tangnest-thinking-quest' ),
			'settings' => __( 'Settings', 'tangnest-thinking-quest' ),
			'logout'   => __( 'Log out', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * @return array Labels for DashboardChrome.
	 */
	private function labels() {
		return array(
			'nav'         => __( 'Learner menu', 'tangnest-thinking-quest' ),
			'account_nav' => __( 'Account', 'tangnest-thinking-quest' ),
			'soon'        => __( 'Soon', 'tangnest-thinking-quest' ),
			'newtab'      => __( '(opens in a new tab)', 'tangnest-thinking-quest' ),
			'more_label'  => __( 'More', 'tangnest-thinking-quest' ),
			'back'        => __( 'Back to Site', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Adds 'current' and the icon HTML to each entry.
	 *
	 * @param array $entries Entries.
	 * @param int   $size    Icon size.
	 * @return array
	 */
	private function with_icons( array $entries, $size ) {
		$slug = $this->adapter->dashboard_slug();
		$kids = $this->adapter->is_kids_mode();
		foreach ( $entries as $i => $e ) {
			$cur                      = MenuRules::is_current( $e, $slug );
			$entries[ $i ]['current'] = $cur;
			if ( 'tutor' === $e['kind'] ) {
				$entries[ $i ]['svg'] = $this->adapter->svg_icon( ( $cur && ! $kids ) ? $e['active_icon'] : $e['icon'], $size );
			} else {
				$entries[ $i ]['svg'] = DashboardChrome::icon( $e['icon'], $size );
			}
		}
		return $entries;
	}

	/**
	 * @param int $kids  Size in Kids mode.
	 * @param int $other Size otherwise.
	 * @return int
	 */
	private function kids_size( $kids, $other ) {
		return ( $this->adapter->is_kids_mode() || $this->on_demo() ) ? $kids : $other;
	}

	/**
	 * The Home markup for the current learner.
	 *
	 * @param int $course_id  Course asked for (0 = default).
	 * @param int $chapter_id Chapter asked for (0 = default).
	 * @return string
	 */
	public function markup( $course_id, $chapter_id ) {
		$courses = $this->home->enrolled_courses();
		$course  = $this->home->choose_course( $course_id );
		if ( $course > 0 && $course === (int) $course_id ) {
			$this->home->remember_course( $course );
		}
		$view = new HomeView();
		return $view->render(
			array(
				'courses'     => $courses,
				'course'      => $course,
				'panel'       => $this->home->panel( $course, $course === (int) $course_id ? $chapter_id : 0 ),
				'name'        => self::first_name( (int) get_current_user_id() ),
				'action'      => $this->adapter->dashboard_url(),
				'courses_url' => $this->adapter->dashboard_url( 'courses' ),
				'rest'        => esc_url_raw( rest_url( RestController::NAMESPACE_V1 . '/' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
			)
		);
	}

	/**
	 * The learner's first name (profile "First name"), or the display name.
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public static function first_name( $user_id ) {
		$first = trim( (string) get_user_meta( (int) $user_id, 'first_name', true ) );
		if ( '' !== $first ) {
			return $first;
		}
		$user = get_userdata( (int) $user_id );
		return $user ? trim( (string) $user->display_name ) : '';
	}
}
