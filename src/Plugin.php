<?php
/**
 * Wires the plugin together.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest;

use Tangnest\ThinkingQuest\Access\AccessPolicy;
use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Admin\LessonEditorButton;
use Tangnest\ThinkingQuest\Admin\PrivateContentPage;
use Tangnest\ThinkingQuest\Admin\SettingsPage;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\FileRepository;
use Tangnest\ThinkingQuest\Data\FileStore;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository;
use Tangnest\ThinkingQuest\Data\ProgressRepository;
use Tangnest\ThinkingQuest\Data\ReviewRepository;
use Tangnest\ThinkingQuest\Domain\MappingService;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Frontend\ChapterShortcode;
use Tangnest\ThinkingQuest\Frontend\LessonLayout;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\CompletionGuard;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Rest\FileController;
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
		$access   = new AccessService( $adapter, new AccessPolicy(), $audit );
		$mapping  = new MappingService( $adapter, $chapters, $audit );
		$content  = new ContentRepository();
		$items    = new ItemRepository();
		$work     = new WorkService( $content, $items, $access );

		$shortcode = new ChapterShortcode( $adapter, $chapters, $progress, $access, $work );

		( new CompletionGuard( $adapter, $chapters, $audit ) )->register();
		$shortcode->register();
		( new LessonLayout( $chapters ) )->register();
		( new RestController( $adapter, $chapters, $progress, $access, $mapping ) )->register();
		( new WorkController( $chapters, $content, $items, $access, $work ) )->register();
		( new FileController( $chapters, $items, $access, new FileRepository(), new FileStore(), $audit, $work ) )->register();
		( new ReviewController( $adapter, $chapters, $content, $items, new ReviewRepository(), $access, $audit ) )->register(); // 0.5.0
		( new PositionController( $chapters, $progress, $access, $work ) )->register(); // 0.7.0
		PrivateContentPage::register_purge(); // 0.7.0: WP-Cron deletes expired pending uploads.
		// Both course builders (wp-admin and the Pro front-end dashboard), so not admin-only.
		( new LessonEditorButton( $chapters, $shortcode ) )->register();

		if ( is_admin() ) {
			( new SettingsPage( $adapter, $chapters, $audit, $mapping, $items ) )->register();
			( new PrivateContentPage( $chapters, new PrivateContentRepository(), $access, $audit ) )->register(); // 0.7.0
		}
	}
}
