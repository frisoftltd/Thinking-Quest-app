<?php
/**
 * 0.9.1: builds the teacher menu for TeacherShell, for the chapter view ('chapter') and for
 * Tutor's dashboard pages ('tutor'): Tutor's instructor items, our addresses, icons, the current
 * entry, the phone bar and Tutor's "switch to learner view" request.
 *
 * Chapter view: our entries open screens in the page (#tq-teacher, #tq-t-activities,
 * #tq-t-projects). Tutor pages: the same screens through the Class overview address
 * (lesson?tq_view=teacher#...). Course tools is open by default on Tutor pages and closed on
 * the chapter view (staff.js remembers the teacher's choice).
 *
 * 0.9.3: 'locked' (an instructor without a chapter to review): the Class overview opens Tutor's
 * dashboard home (the notice page, current there) and our other entries are disabled.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Teacher;

use Tangnest\ThinkingQuest\Domain\BadgeState;
use Tangnest\ThinkingQuest\Domain\ExamState;
use Tangnest\ThinkingQuest\Domain\ReportState;
use Tangnest\ThinkingQuest\Domain\CommsState;
use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Domain\MenuRules;
use Tangnest\ThinkingQuest\Integration\StaffLanding;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class StaffMenu {

	/** @var TutorAdapter */
	private $adapter;

	/**
	 * @param TutorAdapter $adapter Tutor adapter (any object with the same methods; the test
	 *                              pages pass a stand-in).
	 */
	public function __construct( $adapter ) {
		$this->adapter = $adapter;
	}

	/** @var \Tangnest\ThinkingQuest\Integration\TutorGuard|null 0.17.0 */
	private static $guard = null;

	/**
	 * 0.17.0: Tutor's learner pages leave "Course tools" for a teacher limited to their classrooms.
	 *
	 * @param \Tangnest\ThinkingQuest\Integration\TutorGuard $guard Guard.
	 */
	public static function set_guard( $guard ) {
		self::$guard = $guard;
	}

	/**
	 * @param array $o {
	 *     @type string $context 'chapter' or 'tutor'.
	 *     @type string $id      Unique id part.
	 *     @type string $landing Class overview address (Tutor pages).
	 *     @type bool   $project The chapter has project stages.
	 *     @type string $slug    Tutor's dashboard page query var (Tutor pages).
	 *     @type bool   $tutor_home Tutor's Home shown through ?tq_tutor_home=1 (Tutor pages).
	 *     @type bool   $locked  0.9.3: no chapter to review (Tutor pages).
	 * }
	 * @return array TeacherShell::render() data.
	 */
	public function build( array $o ) {
		$context = isset( $o['context'] ) && 'tutor' === $o['context'] ? 'tutor' : 'chapter';
		$project = ! empty( $o['project'] );
		$locked  = 'tutor' === $context && ! empty( $o['locked'] );
		$dash    = (string) $this->adapter->dashboard_url();
		if ( $locked ) {
			$urls = array(
				'overview'   => $dash,
				'activities' => '',
				'projects'   => '',
			);
		} elseif ( 'tutor' === $context ) {
			$landing = isset( $o['landing'] ) ? (string) $o['landing'] : '';
			$base    = (string) preg_replace( '/#.*$/s', '', $landing );
			$urls    = array(
				'overview'   => $landing,
				'activities' => '' !== $base ? $base . '#tq-t-activities' : '',
				'projects'   => ( $project && '' !== $base ) ? $base . '#tq-t-projects' : '',
			);
			if ( LiveService::active() && '' !== $base ) {
				$urls['live'] = $base . '#tq-t-live'; // 0.10.0
			}
			if ( CommsState::active() && '' !== $base ) {
				$urls['messages']    = $base . '#tq-t-messages'; // 0.11.0
				$urls['discussions'] = $base . '#tq-t-discussions';
			}
			if ( BadgeState::active() && '' !== $base ) {
				$urls['learners'] = $base . '#tq-t-learners'; // 0.12.0
				$urls['badges']   = $base . '#tq-t-badges';
			}
			if ( ExamState::active() && '' !== $base ) {
				$urls['exams'] = $base . '#tq-t-exams'; // 0.13.0
			}
			if ( ReportState::active() && '' !== $base ) {
				$urls['reports'] = $base . '#tq-t-reports'; // 0.14.0
			}
		} else {
			$urls = array(
				'overview'   => '#tq-teacher',
				'activities' => '#tq-t-activities',
				'projects'   => $project ? '#tq-t-projects' : '',
			);
			if ( LiveService::active() ) {
				$urls['live'] = '#tq-t-live'; // 0.10.0
			}
			if ( CommsState::active() ) {
				$urls['messages']    = '#tq-t-messages'; // 0.11.0
				$urls['discussions'] = '#tq-t-discussions';
			}
			if ( BadgeState::active() ) {
				$urls['learners'] = '#tq-t-learners'; // 0.12.0
				$urls['badges']   = '#tq-t-badges';
			}
			if ( ExamState::active() ) {
				$urls['exams'] = '#tq-t-exams'; // 0.13.0
			}
			if ( ReportState::active() ) {
				$urls['reports'] = '#tq-t-reports'; // 0.14.0
			}
		}
		if ( isset( $urls['messages'] ) ) {
			$counts                    = CommsState::counts(); // 0.11.0: unread messages; waiting posts.
			$urls['messages_count']    = $counts['teacher'];
			$urls['discussions_count'] = $counts['waiting'];
		}
		$switch = $this->adapter->switch_view_request();
		$urls  += array(
			'tutor_home' => '' !== $dash ? add_query_arg( StaffLanding::ESCAPE, '1', $dash ) : '',
			'profile'    => (string) $this->adapter->account_url( 'profile' ),
			'settings'   => (string) $this->adapter->account_url( 'settings' ),
			'switch'     => $switch ? $dash : '',
			'logout'     => (string) $this->adapter->logout_url(),
		);
		$slug   = isset( $o['slug'] ) ? (string) $o['slug'] : '';
		$kids   = $this->adapter->is_kids_mode();
		$groups = MenuRules::teacher( $this->adapter->instructor_nav_items(), $urls, TeacherShell::labels(), $locked );
		if ( self::$guard ) {
			foreach ( $groups as $g => $group ) {
				$groups[ $g ]['entries'] = array_values(
					array_filter(
						$group['entries'],
						static function ( $e ) {
							$key = 'tutor' === $e['kind'] ? ( isset( $e['tutor_key'] ) ? (string) $e['tutor_key'] : (string) $e['key'] ) : ( 'tutor-home' === $e['key'] ? 'tutor-home' : '' );
							return '' === $key || ! self::$guard->hides( $key );
						}
					)
				);
				if ( ! $groups[ $g ]['entries'] && 'tools' === $group['key'] ) {
					unset( $groups[ $g ] );
				}
			}
			$groups = array_values( $groups );
		}
		foreach ( $groups as $g => $group ) {
			foreach ( $group['entries'] as $i => $e ) {
				$cur = 'tutor' === $context && MenuRules::teacher_current( $e, $slug );
				if ( 'tutor-home' === $e['key'] ) {
					$cur = 'tutor' === $context && '' === $slug && ! empty( $o['tutor_home'] );
				} elseif ( $locked && 'overview' === $e['key'] ) {
					$cur = '' === $slug && empty( $o['tutor_home'] ); // 0.9.3: the notice page.
				}
				$e['current'] = $cur;
				if ( 'tutor' === $e['kind'] ) {
					$e['svg']   = $this->adapter->svg_icon( ( $cur && ! $kids ) ? $e['active_icon'] : $e['icon'], 24 );
					$e['svg20'] = $this->adapter->svg_icon( ( $cur && ! $kids ) ? $e['active_icon'] : $e['icon'], 20 );
				}
				$groups[ $g ]['entries'][ $i ] = $e;
			}
		}
		$phone = MenuRules::teacher_phone( $groups, $context );
		foreach ( array( 'bar', 'more', 'account' ) as $part ) {
			foreach ( $phone[ $part ] as $i => $e ) {
				if ( isset( $e['svg20'] ) ) {
					$phone[ $part ][ $i ]['svg'] = $e['svg20'];
				}
			}
		}
		$uid  = (int) get_current_user_id();
		$user = get_userdata( $uid );
		$name = $user ? (string) $user->display_name : '';
		return array(
			'id'         => isset( $o['id'] ) ? (string) $o['id'] : 'dash',
			'context'    => $context,
			'groups'     => $groups,
			'phone'      => $phone,
			'tools_open' => 'tutor' === $context,
			'switch'     => $switch ? $switch : array(),
			'name'       => $name,
			'initials'   => MenuRules::initials( (string) get_user_meta( $uid, 'first_name', true ), (string) get_user_meta( $uid, 'last_name', true ), $name ),
			'back_url'   => home_url( '/' ),
		);
	}
}
