<?php
/**
 * 0.9.0: "Thinking Quest" in Tutor's instructor menu.
 *
 * Tutor 4.2.5 passes the instructor items of its dashboard menu through
 * 'tutor_dashboard/instructor_nav_items' (TutorAdapter::on_instructor_nav()). The item is added
 * only while the "New Home dashboard" setting is on and schema 14 is in place, and only for a
 * user who may review at least one published, mapped chapter. It opens the first such chapter's
 * teacher workspace (lesson address + ?tq_view=teacher#tq-teacher), with an own 'url' like our
 * learner items. With the setting off the filter returns its input unchanged.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Domain\ShellRules;
use Tangnest\ThinkingQuest\Domain\StepService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TeacherNav {

	const KEY = 'tq-teacher-workspace';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var AccessService */
	private $access;

	/** @var string|null Address worked out once per request. */
	private $url = null;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, AccessService $access ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->access   = $access;
	}

	public function register() {
		$this->adapter->on_instructor_nav( array( $this, 'nav' ), 99 );
	}

	/**
	 * @param mixed $items Tutor's instructor items.
	 * @return mixed
	 */
	public function nav( $items ) {
		if ( ! is_array( $items ) || ! StepService::active() || ! is_user_logged_in() ) {
			return $items;
		}
		$url = $this->url();
		if ( '' === $url ) {
			return $items;
		}
		$items[ self::KEY ] = array(
			'title'       => __( 'Thinking Quest', 'tangnest-thinking-quest' ),
			'url'         => $url,
			'icon'        => 'bulb-line',
			'active_icon' => 'bulb',
		);
		return $items;
	}

	/**
	 * The first published, mapped chapter this user may review (by programme, then position).
	 *
	 * @return string '' when there is none.
	 */
	public function url() {
		if ( null !== $this->url ) {
			return $this->url;
		}
		$this->url = '';
		foreach ( $this->chapters->all() as $chapter ) {
			if ( ! ChapterRepository::is_published( $chapter ) || ! ChapterRepository::is_mapped( $chapter ) ) {
				continue;
			}
			if ( ! $this->access->can_review_chapter( $chapter ) ) {
				continue;
			}
			$lesson = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
			if ( '' !== $lesson ) {
				$this->url = add_query_arg( 'tq_view', ShellRules::TEACHER_VIEW, $lesson ) . '#tq-teacher';
				break;
			}
		}
		return $this->url;
	}
}
