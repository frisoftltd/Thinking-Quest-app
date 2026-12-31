<?php
/**
 * 0.9.0: "Thinking Quest" in Tutor's instructor menu.
 * 0.9.1: the menu item is gone (the staff shell replaces Tutor's menu); this class is now the
 * source of the staff landing: the Class overview of the first published, mapped chapter the
 * user may review (lesson address + ?tq_view=teacher#tq-teacher). Only while the "New Home
 * dashboard" setting is on and schema 14 is in place; '' otherwise and on any failure.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Domain\ShellRules;
use Tangnest\ThinkingQuest\Domain\StepService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TeacherNav {

	/** The 0.9.0 menu key (still removed from Tutor's items if another copy adds it). */
	const KEY = 'tq-teacher-workspace';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var AccessService */
	private $access;

	/** @var array<int, string> Address per user, worked out once per request. */
	private $urls = array();

	/** @var array<int, array|null> The landing chapter per user. */
	private $found = array();

	/** @var array<int, string> 0.9.3: the landing chapter's lesson address per user. */
	private $lessons = array();

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->access   = $access;
	}

	/**
	 * The current user's Class overview address.
	 *
	 * @return string '' when there is none.
	 */
	public function url() {
		return $this->url_for( (int) get_current_user_id() );
	}

	/**
	 * A user's Class overview address. Access is checked as that user (the current user is set
	 * for the lookup and restored afterwards). Any failure gives '' (Tutor's default stays).
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public function url_for( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! StepService::active() ) {
			return '';
		}
		if ( isset( $this->urls[ $user_id ] ) ) {
			return $this->urls[ $user_id ];
		}
		$before = (int) get_current_user_id();
		$url    = '';
		try {
			if ( $before !== $user_id ) {
				wp_set_current_user( $user_id );
			}
			foreach ( $this->chapters->all() as $chapter ) {
				if ( ! ChapterRepository::is_published( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) ) {
					continue;
				}
				if ( ! $this->access->can_review_chapter( $chapter ) ) {
					continue;
				}
				$lesson = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
				if ( '' !== $lesson ) {
					$url                     = add_query_arg( 'tq_view', ShellRules::TEACHER_VIEW, $lesson ) . '#tq-teacher';
					$this->found[ $user_id ] = $chapter;
					$this->lessons[ $user_id ] = $lesson;
					break;
				}
			}
		} catch ( \Throwable $e ) {
			$url = '';
		}
		if ( (int) get_current_user_id() !== $before ) {
			wp_set_current_user( $before );
		}
		$this->urls[ $user_id ] = $url;
		if ( '' === $url ) {
			$this->found[ $user_id ] = null;
		}
		return $url;
	}

	/**
	 * 0.9.3: the Student demo address: the landing chapter's lesson (the 0.8.4 preview), or ''.
	 *
	 * @return string
	 */
	public function demo_url() {
		$uid = (int) get_current_user_id();
		if ( '' === $this->url_for( $uid ) ) {
			return '';
		}
		return isset( $this->lessons[ $uid ] ) ? (string) $this->lessons[ $uid ] : '';
	}

	/**
	 * 0.9.3: the current user's landing chapter, or null.
	 *
	 * @return array|null
	 */
	public function landing_chapter() {
		$uid = (int) get_current_user_id();
		if ( '' === $this->url_for( $uid ) ) {
			return null;
		}
		return empty( $this->found[ $uid ] ) ? null : $this->found[ $uid ];
	}

	/**
	 * Does the current user's landing chapter have project stages (My projects is a link)?
	 *
	 * @return bool
	 */
	public function has_project() {
		$uid = (int) get_current_user_id();
		if ( '' === $this->url_for( $uid ) || empty( $this->found[ $uid ] ) || ! Migrator::project_ready() ) {
			return false;
		}
		try {
			$version = ( new ContentRepository() )->published_for( $this->found[ $uid ] );
		} catch ( \Throwable $e ) {
			return false;
		}
		return $version && (bool) ContentRepository::stage_keys( $version['content'] );
	}
}
