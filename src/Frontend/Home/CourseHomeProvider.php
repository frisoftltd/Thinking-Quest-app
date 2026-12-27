<?php
/**
 * 0.8.0: Home for an ordinary Tutor course (no Thinking Quest chapter).
 *
 * Tutor's own course progress ("Course progress"), a button to the next unfinished item and one
 * card with the course's topics and their state. The next item follows TutorAdapter::course_outline(),
 * so a submitted assignment counts as done.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Home;

use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CourseHomeProvider implements HomeProvider {

	/** Topics shown on the card at most (the course page lists them all). */
	const MAX_TOPICS = 8;

	/** @var TutorAdapter */
	private $adapter;

	public function __construct( TutorAdapter $adapter ) {
		$this->adapter = $adapter;
	}

	/**
	 * @param int $course_id Course id.
	 * @return bool
	 */
	public function supports( $course_id ) {
		return (int) $course_id > 0;
	}

	/**
	 * @param array $course     Course.
	 * @param int   $user_id    Learner.
	 * @param int   $chapter_id Ignored.
	 * @return array
	 */
	public function panel( $course, $user_id, $chapter_id ) {
		$course_id = (int) $course['id'];
		$outline   = $this->adapter->course_outline( $course_id, $user_id );
		$progress  = $this->adapter->course_progress( $course_id, $user_id );
		$complete  = $this->adapter->is_course_completed( $course_id, $user_id ) || ( $outline['total'] > 0 && $outline['done'] === $outline['total'] );

		$topics = array();
		foreach ( $outline['topics'] as $topic ) {
			$done  = 0;
			$total = count( $topic['items'] );
			$next  = false;
			foreach ( $topic['items'] as $item ) {
				$done += $item['done'] ? 1 : 0;
				$next  = $next || ( $outline['next'] && (int) $outline['next']['id'] === (int) $item['id'] );
			}
			if ( 0 === $total ) {
				continue;
			}
			if ( $done === $total ) {
				$state = 'done';
			} elseif ( $next ) {
				$state = 'next';
			} elseif ( $done > 0 ) {
				$state = 'started';
			} else {
				$state = 'todo';
			}
			$topics[] = array(
				'title' => (string) $topic['title'],
				'done'  => $done,
				'total' => $total,
				'state' => $state,
			);
		}
		$more   = max( 0, count( $topics ) - self::MAX_TOPICS );
		$topics = array_slice( $topics, 0, self::MAX_TOPICS );

		if ( $complete ) {
			$mode = 'complete';
			$url  = (string) $course['url'];
		} elseif ( $outline['next'] ) {
			$mode = $outline['done'] > 0 || $progress > 0 ? 'continue' : 'start';
			$url  = (string) $outline['next']['url'];
		} else {
			$mode = 'empty';
			$url  = (string) $course['url'];
		}

		return array(
			'kind'     => 'course',
			'state'    => 'ok',
			'course'   => $course,
			'chapters' => array(),
			'chapter'  => 0,
			'hero'     => array(
				'eyebrow'        => '',
				'heading'        => (string) $course['title'],
				'text'           => '',
				'progress_label' => 'course',
				'progress'       => $progress,
				'mode'           => $mode,
				'url'            => $url,
				'next'           => $outline['next'] ? (string) $outline['next']['title'] : '',
				'complete'       => $complete,
			),
			'cards'    => array(
				array(
					'type'   => 'topics',
					'topics' => $topics,
					'more'   => $more,
					'empty'  => 0 === $outline['total'],
					'url'    => (string) $course['url'],
				),
			),
		);
	}
}
