<?php
/**
 * Table names: site prefix plus tq_.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Tables {

	/** @return string */
	public static function programmes() {
		global $wpdb;
		return $wpdb->prefix . 'tq_programmes';
	}

	/** @return string */
	public static function chapters() {
		global $wpdb;
		return $wpdb->prefix . 'tq_chapters';
	}

	/** @return string */
	public static function progress() {
		global $wpdb;
		return $wpdb->prefix . 'tq_progress';
	}

	/** @return string */
	public static function audit() {
		global $wpdb;
		return $wpdb->prefix . 'tq_audit';
	}

	/** @return string Published chapter content, one row per version (0.3.0). */
	public static function content_versions() {
		global $wpdb;
		return $wpdb->prefix . 'tq_content_versions';
	}

	/** @return string One learner's work on one activity (0.3.0). */
	public static function items() {
		global $wpdb;
		return $wpdb->prefix . 'tq_items';
	}

	/** @return string Submitted responses; a response is never changed once saved (0.3.0). */
	public static function submissions() {
		global $wpdb;
		return $wpdb->prefix . 'tq_submissions';
	}

	/** @return string Evidence files; the bytes live in the protected folder (0.3.6). */
	public static function files() {
		global $wpdb;
		return $wpdb->prefix . 'tq_files';
	}

	/** @return string A stage's per-experiment files, one per slot (0.4.0). */
	public static function item_files() {
		global $wpdb;
		return $wpdb->prefix . 'tq_item_files';
	}

	/** @return string Slot files frozen with a submission (0.4.0). */
	public static function submission_files() {
		global $wpdb;
		return $wpdb->prefix . 'tq_submission_files';
	}

	/** @return string Teacher reviews, one row per review; rows are never changed (0.5.0). */
	public static function reviews() {
		global $wpdb;
		return $wpdb->prefix . 'tq_reviews';
	}

	/** @return string Private chapter files (answers, rubrics, teacher probes); admin only (0.7.0). */
	public static function private_content() {
		global $wpdb;
		return $wpdb->prefix . 'tq_private_content';
	}

	/** @return string Learner replies to a teacher's question on one step (0.9.0, schema 14). */
	public static function replies() {
		global $wpdb;
		return $wpdb->prefix . 'tq_replies';
	}

	/** @return string Saved places per activity and stage (0.8.0, schema 13). */
	public static function places() {
		global $wpdb;
		return $wpdb->prefix . 'tq_places';
	}

	/** @return string Planned live classes (0.10.0, schema 15). */
	public static function sessions() {
		global $wpdb;
		return $wpdb->prefix . 'tq_sessions';
	}

	/** @return string In-app notifications (0.10.0, schema 15). */
	public static function notifications() {
		global $wpdb;
		return $wpdb->prefix . 'tq_notifications';
	}

	/** 0.11.0 */
	public static function threads() {
		global $wpdb;
		return $wpdb->prefix . 'tq_threads';
	}

	/** 0.11.0 */
	public static function messages() {
		global $wpdb;
		return $wpdb->prefix . 'tq_messages';
	}

	/** 0.11.0 */
	public static function thread_reads() {
		global $wpdb;
		return $wpdb->prefix . 'tq_thread_reads';
	}

	/** 0.11.0 */
	public static function posts() {
		global $wpdb;
		return $wpdb->prefix . 'tq_posts';
	}

	/** 0.11.0 */
	public static function post_replies() {
		global $wpdb;
		return $wpdb->prefix . 'tq_post_replies';
	}

	/** @return string Thinking badges awarded by teachers (0.12.0, schema 17). */
	public static function awards() {
		global $wpdb;
		return $wpdb->prefix . 'tq_awards';
	}

	/** @return string Examination attempts (0.13.0, schema 18). */
	public static function exam_attempts() {
		global $wpdb;
		return $wpdb->prefix . 'tq_exam_attempts';
	}

	/** @return string Examination answers (0.13.0, schema 18). */
	public static function exam_answers() {
		global $wpdb;
		return $wpdb->prefix . 'tq_exam_answers';
	}

	/** @return string Classrooms of a course (0.16.0, schema 21). */
	public static function classrooms() {
		global $wpdb;
		return $wpdb->prefix . 'tq_classrooms';
	}

	/** @return string Current classroom of a learner in a course, one row per learner and course (0.16.0). */
	public static function placements() {
		global $wpdb;
		return $wpdb->prefix . 'tq_placements';
	}

	/** @return string Classroom change history; ids and reasons only, no message text or links (0.16.0). */
	public static function classroom_events() {
		global $wpdb;
		return $wpdb->prefix . 'tq_classroom_events';
	}

	/** @return string Per-course switch "Teachers see only their own classrooms" (0.17.0, schema 22). */
	public static function class_access() {
		global $wpdb;
		return $wpdb->prefix . 'tq_class_access';
	}

	/** @return string Progress report summaries (0.14.0, schema 19). */
	public static function report_notes() {
		global $wpdb;
		return $wpdb->prefix . 'tq_report_notes';
	}

	/**
	 * UTC time in MySQL format.
	 *
	 * @return string
	 */
	public static function now() {
		return current_time( 'mysql', true );
	}
}
