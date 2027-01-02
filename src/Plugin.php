<?php
/**
 * Wires the plugin together.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest;

use Tangnest\ThinkingQuest\Access\AccessPolicy;
use Tangnest\ThinkingQuest\Access\ClassScope;
use Tangnest\ThinkingQuest\Access\NoteScope;
use Tangnest\ThinkingQuest\Integration\ClassroomInfo;
use Tangnest\ThinkingQuest\Integration\TutorGuard;
use Tangnest\ThinkingQuest\Frontend\Teacher\StaffMenu;
use Tangnest\ThinkingQuest\Frontend\Teacher\ClassroomBar;
use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Admin\ClassroomsPage;
use Tangnest\ThinkingQuest\Admin\LessonEditorButton;
use Tangnest\ThinkingQuest\Admin\PrivateContentPage;
use Tangnest\ThinkingQuest\Admin\SettingsPage;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\AwardRepository;
use Tangnest\ThinkingQuest\Data\ExamRepository;
use Tangnest\ThinkingQuest\Data\ReportNotesRepository;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ClassroomRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\FileRepository;
use Tangnest\ThinkingQuest\Data\FileStore;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\NotificationRepository;
use Tangnest\ThinkingQuest\Data\PostRepository;
use Tangnest\ThinkingQuest\Data\ThreadRepository;
use Tangnest\ThinkingQuest\Data\SessionRepository;
use Tangnest\ThinkingQuest\Data\PlaceRepository;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Domain\BadgeService;
use Tangnest\ThinkingQuest\Domain\ClassroomService;
use Tangnest\ThinkingQuest\Domain\BadgeState;
use Tangnest\ThinkingQuest\Domain\ExamService;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\ReportService;
use Tangnest\ThinkingQuest\Domain\ReportState;
use Tangnest\ThinkingQuest\Domain\CommsState;
use Tangnest\ThinkingQuest\Domain\DiscussionService;
use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Domain\MessageService;
use Tangnest\ThinkingQuest\Domain\MappingService;
use Tangnest\ThinkingQuest\Domain\NotificationService;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Frontend\ChapterShortcode;
use Tangnest\ThinkingQuest\Frontend\Home\CourseHomeProvider;
use Tangnest\ThinkingQuest\Frontend\Home\HomeService;
use Tangnest\ThinkingQuest\Frontend\Home\QuestHomeProvider;
use Tangnest\ThinkingQuest\Frontend\LessonLayout;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\CompletionGuard;
use Tangnest\ThinkingQuest\Integration\MeetMirror;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Integration\StaffLanding;
use Tangnest\ThinkingQuest\Integration\TeacherNav;
use Tangnest\ThinkingQuest\Integration\TutorDashboard;
use Tangnest\ThinkingQuest\Rest\FileController;
use Tangnest\ThinkingQuest\Rest\HomeController;
use Tangnest\ThinkingQuest\Rest\BadgeController;
use Tangnest\ThinkingQuest\Rest\ExamController;
use Tangnest\ThinkingQuest\Rest\ReportController;
use Tangnest\ThinkingQuest\Rest\CommsController;
use Tangnest\ThinkingQuest\Rest\LiveController;
use Tangnest\ThinkingQuest\Rest\PositionController;
use Tangnest\ThinkingQuest\Rest\RestController;
use Tangnest\ThinkingQuest\Rest\ReviewController;
use Tangnest\ThinkingQuest\Rest\WorkController;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	/** @var bool */
	private static $booted = false;

	/**
	 * Activation hook: create or update the database.
	 */
	public static function activate() {
		( new Migrator() )->maybe_migrate();
	}

	/**
	 * Runs on plugins_loaded, on every request.
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		load_plugin_textdomain( 'tangnest-thinking-quest', false, dirname( TQ_PLUGIN_BASENAME ) . '/languages' );

		// Update Now does not run the activation hook, so compare the schema version on load.
		( new Migrator() )->maybe_migrate();

		$adapter  = new TutorAdapter();
		$chapters = new ChapterRepository();
		$progress = new ProgressRepository();
		$audit    = new AuditLog();
		$classes  = new ClassScope(); // 0.17.0: classroom scope (switch off = no limit).
		$access   = new AccessService( $adapter, new AccessPolicy(), $audit, $classes );
		ClassroomInfo::init( $classes, $adapter ); // 0.17.0: read-only facts for other plugins.
		$mapping  = new MappingService( $adapter, $chapters, $audit );
		$content  = new ContentRepository();
		$items    = new ItemRepository();
		$work     = new WorkService( $content, $items, $access );

		$places    = new PlaceRepository(); // 0.8.0

		// 0.8.0: the new Home (off by default). One provider per kind of course; the first that
		// supports a course is used, so the Thinking Quest provider comes first.
		$home = new HomeService( $adapter, $chapters );
		$home->add_provider( new QuestHomeProvider( $adapter, $chapters, $progress, $items, $content, $places, $access ) );
		$home->add_provider( new CourseHomeProvider( $adapter ) );

		// 0.10.0: live classes and notifications (setting on + schema 15; see LiveService::active()).
		$notes = new NotificationService( new NotificationRepository() );
		$live  = new LiveService( $adapter, $chapters, new SessionRepository(), $notes, new MeetMirror( $adapter ), $access );
		$home->set_live( $live );
		$home->set_classes( $classes ); // 0.17.0
		// 0.11.0: messages and discussions (setting on + schema 16; see MessageService::active()).
		$msgs    = new MessageService( $adapter, $chapters, $items, new ThreadRepository(), $notes, $access );
		$discuss = new DiscussionService( $adapter, new PostRepository(), $msgs, $notes, $access );
		CommsState::init( $msgs, $discuss );
		$notes->set_filter( new NoteScope( $access, new ThreadRepository(), new ExamRepository(), $discuss ) ); // 0.17.0
		// 0.12.0: thinking badges and My learners (setting on + schema 17; see BadgeService::active()).
		$reviews = new ReviewRepository();
		$awards  = new AwardRepository();
		$badges  = new BadgeService( $adapter, $chapters, $content, $items, $reviews, $awards, $notes, $access );
		BadgeState::init( $badges );
		// 0.13.0: the chapter examination (setting on + schema 18; see ExamService::active()).
		$exam = new ExamService( $adapter, $chapters, $items, $reviews, new ExamRepository(), new PrivateContentRepository(), $notes, $access );
		ExamState::init( $exam );
		// 0.14.0: progress reports (setting on + schema 19; see ReportService::active()).
		$reports = new ReportService( $badges, $content, $items, $awards, new ReportNotesRepository() );
		ReportState::init( $reports );

		$tnav      = new TeacherNav( $adapter, $chapters, $access );
		$staff     = new StaffLanding( $adapter, $tnav ); // 0.9.1
		$guard     = new TutorGuard( $adapter, $access, $tnav ); // 0.17.0: Tutor's learner pages for limited teachers.
		StaffMenu::set_guard( $guard );
		$guard->register();
		$dashboard = new TutorDashboard( $adapter, $home, $staff ); // 0.8.0; staff shell 0.9.1
		// 0.8.3: the lesson page shows the dashboard's menu to a Home learner.
		$shortcode = new ChapterShortcode( $adapter, $chapters, $progress, $access, $work, $home, $places, array( $dashboard, 'lesson_menu' ) );

		$shortcode->set_live( $live ); // 0.10.0
		( new CompletionGuard( $adapter, $chapters, $audit ) )->register();
		$shortcode->register();
		( new LessonLayout( $chapters ) )->register();
		( new RestController( $adapter, $chapters, $progress, $access, $mapping ) )->register();
		( new WorkController( $chapters, $content, $items, $access, $work ) )->register();
		( new FileController( $chapters, $items, $access, new FileRepository(), new FileStore(), $audit, $work ) )->register();
		( new ReviewController( $adapter, $chapters, $content, $items, $reviews, $access, $audit ) )->register(); // 0.5.0
		( new PositionController( $chapters, $progress, $access, $work, $places ) )->register(); // 0.7.0, places 0.8.0
		$dashboard->register(); // 0.8.0
		$staff->register(); // 0.9.1: staff land on the Class overview (the 0.9.0 menu item is gone).
		( new HomeController( $adapter, $home ) )->register(); // 0.8.0
		$live->register(); // 0.10.0: reminder cron + course builder filter.
		( new ClassroomBar( $access ) )->register(); // 0.17.0: "My classrooms" choice (admin-post).
		( new LiveController( $live, $notes, $audit ) )->register(); // 0.10.0
		( new CommsController( $msgs, $discuss, $audit ) )->register(); // 0.11.0
		( new BadgeController( $badges, $audit ) )->register(); // 0.12.0
		( new ExamController( $exam, $audit ) )->register(); // 0.13.0
		( new ReportController( $reports, $audit ) )->register(); // 0.14.0
		PrivateContentPage::register_purge(); // 0.7.0: WP-Cron deletes expired pending uploads.
		// Both course builders (wp-admin and the Pro front-end dashboard), so not admin-only.
		( new LessonEditorButton( $chapters, $shortcode ) )->register();

		if ( is_admin() ) {
			( new SettingsPage( $adapter, $chapters, $audit, $mapping, $items ) )->register();
			( new PrivateContentPage( $chapters, new PrivateContentRepository(), $access, $audit ) )->register(); // 0.7.0
			( new ClassroomsPage( $adapter, $chapters, new ClassroomService( $adapter, new ClassroomRepository(), $notes, $classes ), $classes ) )->register(); // 0.16.0; access switch 0.17.0
		}
	}
}
