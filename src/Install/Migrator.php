<?php
/**
 * Runs numbered database migrations when tq_db_version is behind.
 *
 * Called on every load (Update Now skips the activation hook) and on activation.
 * A lock stops two requests from running it together; every migration can run
 * twice without changing anything.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install;

use Tangnest\ThinkingQuest\Install\Migrations\Migration001CreateTables;
use Tangnest\ThinkingQuest\Install\Migrations\Migration002Seed;
use Tangnest\ThinkingQuest\Install\Migrations\Migration003Capabilities;
use Tangnest\ThinkingQuest\Install\Migrations\Migration004ContentVersions;
use Tangnest\ThinkingQuest\Install\Migrations\Migration005ImportChapterContent;
use Tangnest\ThinkingQuest\Install\Migrations\Migration006LearnerWork;
use Tangnest\ThinkingQuest\Install\Migrations\Migration007ProgrammeTitle;
use Tangnest\ThinkingQuest\Install\Migrations\Migration008EvidenceFiles;
use Tangnest\ThinkingQuest\Install\Migrations\Migration009FinalProject;
use Tangnest\ThinkingQuest\Install\Migrations\Migration010Reviews;
use Tangnest\ThinkingQuest\Install\Migrations\Migration011ActivitiesV3;
use Tangnest\ThinkingQuest\Install\Migrations\Migration012Workspace;
use Tangnest\ThinkingQuest\Install\Migrations\Migration013Places;
use Tangnest\ThinkingQuest\Install\Migrations\Migration014StepReviews;
use Tangnest\ThinkingQuest\Install\Migrations\Migration015LiveClasses;
use Tangnest\ThinkingQuest\Install\Migrations\Migration016Messages;
use Tangnest\ThinkingQuest\Install\Migrations\Migration017Awards;
use Tangnest\ThinkingQuest\Install\Migrations\Migration018Exam;
use Tangnest\ThinkingQuest\Install\Migrations\Migration019ReportNotes;
use Tangnest\ThinkingQuest\Install\Migrations\Migration020ActivitiesV4;
use Tangnest\ThinkingQuest\Install\Migrations\Migration021Classrooms;
use Tangnest\ThinkingQuest\Install\Migrations\Migration022ClassAccess;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migrator {

	const OPTION   = 'tq_db_version';
	const LOCK     = 'tq_migration_lock';
	const LOCK_TTL = 300;

	/** Learner work needs migrations 1-6 (content, items, submissions). */
	const WORK_SCHEMA = 6;

	/** Evidence files need migration 8 (tq_files, file_id columns). 0.3.6 */
	const FILES_SCHEMA = 8;

	/** The Final Project needs migration 9 (content version 2, slot file tables). 0.4.0 */
	const PROJECT_SCHEMA = 9;

	/** Teacher reviews need migration 10 (tq_reviews). 0.5.0 */
	const REVIEW_SCHEMA = 10;

	/** The redesigned activities need migration 11 (content version 3, item version pins). 0.6.0 */
	const ACTIVITIES_V3_SCHEMA = 11;

	/** The learner workspace needs migration 12 (resume place, chapter status, private content). 0.7.0 */
	const WORKSPACE_SCHEMA = 12;

	/** Saved places per activity and stage (tq_places) need migration 13. 0.8.0 */
	const PLACES_SCHEMA = 13;

	/** 0.9.0: step-level reviews (tq_reviews.step) and learner replies (tq_replies). */
	const STEPS_SCHEMA = 14;

	/** Schema with live classes and notifications (0.10.0). */
	const LIVE_SCHEMA = 15;

	/** Schema with private messages and class discussions (0.11.0). */
	const COMMS_SCHEMA = 16;

	/** Schema with thinking badges (0.12.0). */
	const BADGES_SCHEMA = 17;

	/** Schema with the chapter examination (0.13.0). */
	const EXAM_SCHEMA = 18;

	/** Schema with progress report summaries (0.14.0). */
	const REPORTS_SCHEMA = 19;

	/** Schema with content version 4 (0.15.0: new wording of some activity questions). */
	const ACTIVITIES_V4_SCHEMA = 20;

	/** Schema with classrooms, placements and their history (0.16.0). */
	const CLASSROOMS_SCHEMA = 21;

	/** Schema with classroom access: switch table, classroom_id on sessions and posts (0.17.0). */
	const CLASS_ACCESS_SCHEMA = 22;

	/**
	 * Numbered migrations, in order.
	 *
	 * @return array<int, string>
	 */
	public static function migrations() {
		return array(
			1 => Migration001CreateTables::class,
			2 => Migration002Seed::class,
			3 => Migration003Capabilities::class,
			4 => Migration004ContentVersions::class,
			5 => Migration005ImportChapterContent::class,
			6 => Migration006LearnerWork::class,
			7 => Migration007ProgrammeTitle::class,
			8 => Migration008EvidenceFiles::class,
			9 => Migration009FinalProject::class,
			10 => Migration010Reviews::class,
			11 => Migration011ActivitiesV3::class,
			12 => Migration012Workspace::class,
			13 => Migration013Places::class,
			14 => Migration014StepReviews::class,
			15 => Migration015LiveClasses::class,
			16 => Migration016Messages::class,
			17 => Migration017Awards::class,
			18 => Migration018Exam::class,
			19 => Migration019ReportNotes::class,
			20 => Migration020ActivitiesV4::class,
			21 => Migration021Classrooms::class,
			22 => Migration022ClassAccess::class,
		);
	}

	/**
	 * @return int
	 */
	public static function target_version() {
		return (int) max( array_keys( self::migrations() ) );
	}

	/**
	 * True when the stored schema has the learner-work tables (0.3.1 guard: if a migration
	 * stopped before 6, the activities stay hidden instead of failing on missing tables).
	 *
	 * @return bool
	 */
	public static function work_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::WORK_SCHEMA;
	}

	/**
	 * True when the stored schema has the evidence-file table and columns (0.3.6). Below 8 the
	 * evidence box shows the note only and the file routes answer 503.
	 *
	 * @return bool
	 */
	public static function files_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::FILES_SCHEMA;
	}

	/**
	 * True when the stored schema has the Final Project (0.4.0). Below 9 the project card says
	 * "Opening soon", no stage items are created and slot uploads are refused.
	 *
	 * @return bool
	 */
	public static function project_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::PROJECT_SCHEMA;
	}

	/**
	 * True when the stored schema has the review table (0.5.0). Below 10 the Teacher tab stays
	 * "Opening soon" and the review routes answer 503.
	 *
	 * @return bool
	 */
	public static function review_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::REVIEW_SCHEMA;
	}

	/**
	 * True when the stored schema has content version 3 and the item version column (0.6.0).
	 * Below 11 every activity uses the published version, as in 0.5.1.
	 *
	 * @return bool
	 */
	public static function activities_v3_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::ACTIVITIES_V3_SCHEMA;
	}

	/**
	 * True when the stored schema has the workspace columns and tables (0.7.0). Below 12 the
	 * plugin behaves as 0.6.0: the old top bar, no menu, no resume, no private upload.
	 *
	 * @return bool
	 */
	public static function workspace_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::WORKSPACE_SCHEMA;
	}

	/**
	 * True when the stored schema has the saved-places table (0.8.0). Below 13 places live only
	 * in the tq_progress resume columns, as in 0.7.1, and the new Home stays off.
	 *
	 * @return bool
	 */
	public static function places_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::PLACES_SCHEMA;
	}

	/**
	 * True when the stored schema has step reviews and replies (0.9.0). Below 14 every review is
	 * item-level, as in 0.8.4.
	 *
	 * @return bool
	 */
	public static function steps_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::STEPS_SCHEMA;
	}

	/**
	 * True when the stored schema has live classes and notifications (0.10.0).
	 *
	 * @return bool
	 */
	public static function live_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::LIVE_SCHEMA;
	}

	/**
	 * True when the stored schema has messages and discussions (0.11.0).
	 *
	 * @return bool
	 */
	public static function comms_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::COMMS_SCHEMA;
	}

	/**
	 * True when the stored schema has thinking badges (0.12.0).
	 *
	 * @return bool
	 */
	public static function badges_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::BADGES_SCHEMA;
	}

	/**
	 * True when the stored schema has the examination tables (0.13.0).
	 *
	 * @return bool
	 */
	public static function exam_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::EXAM_SCHEMA;
	}

	/**
	 * True when the stored schema has the report summary table (0.14.0).
	 *
	 * @return bool
	 */
	public static function reports_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::REPORTS_SCHEMA;
	}

	/**
	 * True when the stored schema has the classroom tables (0.16.0).
	 *
	 * @return bool
	 */
	public static function classrooms_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::CLASSROOMS_SCHEMA;
	}

	/**
	 * True when the stored schema has classroom access (0.17.0).
	 *
	 * @return bool
	 */
	public static function class_access_ready() {
		return (int) get_option( self::OPTION, 0 ) >= self::CLASS_ACCESS_SCHEMA;
	}

	/**
	 * Runs the missing migrations. Returns true when the database is up to date.
	 *
	 * @return bool
	 */
	public function maybe_migrate() {
		if ( (int) get_option( self::OPTION, 0 ) >= self::target_version() ) {
			return true;
		}

		if ( ! $this->acquire_lock() ) {
			return false; // Another request is migrating.
		}

		try {
			// Read the stored version again from the database, not the option cache.
			$current = $this->stored_version();
			foreach ( self::migrations() as $number => $class ) {
				if ( $number <= $current ) {
					continue;
				}
				$migration = new $class();
				$migration->up();
				update_option( self::OPTION, $number, true );
				$current = $number;
			}
			return true;
		} catch ( \Throwable $e ) {
			error_log( '[Tangnest Thinking Quest] Migration failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return false;
		} finally {
			$this->release_lock();
		}
	}

	/**
	 * @return int
	 */
	private function stored_version() {
		global $wpdb;
		$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION ) );
		return (int) $value;
	}

	/**
	 * Atomic lock: INSERT IGNORE on the unique option_name succeeds for one request only.
	 * (add_option() is not usable here: it uses INSERT ... ON DUPLICATE KEY UPDATE.)
	 *
	 * @return bool
	 */
	private function acquire_lock() {
		global $wpdb;

		if ( $this->insert_lock() ) {
			return true;
		}

		$since = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK ) );
		if ( null !== $since && ( time() - (int) $since ) > self::LOCK_TTL ) {
			// Stale lock left by a request that died: remove exactly that row, then try once more.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", self::LOCK, $since ) );
			return $this->insert_lock();
		}

		return false;
	}

	/**
	 * @return bool
	 */
	private function insert_lock() {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
				self::LOCK,
				(string) time()
			)
		);
		return 1 === (int) $wpdb->rows_affected;
	}

	private function release_lock() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", self::LOCK ) );
		wp_cache_delete( self::LOCK, 'options' );
	}
}
