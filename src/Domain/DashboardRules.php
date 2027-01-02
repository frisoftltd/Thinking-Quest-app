<?php
/**
 * 0.8.0: the rules of the new Home dashboard, as plain PHP for unit tests.
 *
 * - Who gets Home: the setting is on, schema 13 is installed, the user is logged in, Tutor is in
 *   the learner view and in Kids mode, the user is not an administrator or Tutor instructor, and
 *   the user has a completed enrolment in at least one course of the Home list. The Kids default
 *   follows the same rule without the Kids condition.
 * - The Home list: courses with a mapped, published chapter (always) plus the courses the
 *   administrator ticked.
 * - Which course and chapter Home shows, which place the hero button opens, and how a learner's
 *   own Kids / Modern choice is kept (Tutor's preference save).
 *
 * Nothing here reads WordPress or Tutor: the callers pass plain values.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DashboardRules {

	const MOOD_KIDS   = 'kids';
	const MOOD_MODERN = 'modern';

	const HERO_START    = 'start';
	const HERO_CONTINUE = 'continue';
	const HERO_REVIEW   = 'review';
	const HERO_DONE     = 'done';

	/**
	 * May this user have the Kids default and Home (everything except Kids mode itself)?
	 *
	 * @param array $s {
	 *     @type bool $setting             The "New Home dashboard" setting.
	 *     @type bool $schema              Schema 13 installed.
	 *     @type bool $logged_in           Logged in.
	 *     @type bool $student_view        Tutor's learner view.
	 *     @type bool $admin_or_instructor Administrator, our managers or Tutor instructor.
	 *     @type int  $listed_enrolled     Completed enrolments in courses of the Home list.
	 * }
	 * @return bool
	 */
	public static function qualifies( $s ) {
		return ! empty( $s['setting'] )
			&& ! empty( $s['schema'] )
			&& ! empty( $s['logged_in'] )
			&& ! empty( $s['student_view'] )
			&& empty( $s['admin_or_instructor'] )
			&& isset( $s['listed_enrolled'] ) && (int) $s['listed_enrolled'] > 0;
	}

	/**
	 * Does the user get Home? qualifies() and Tutor's Kids mode.
	 *
	 * @param array $s qualifies() values plus bool 'kids'.
	 * @return bool
	 */
	public static function shows_home( $s ) {
		return self::qualifies( $s ) && ! empty( $s['kids'] );
	}

	/**
	 * Courses of the Home list: those with a mapped, published chapter, then the ticked ones.
	 *
	 * @param int[] $quest_course_ids Courses with a mapped, published chapter.
	 * @param int[] $ticked           Courses the administrator ticked.
	 * @param int[] $published        Published Tutor courses (ticked courses must be one); null = no check.
	 * @return int[] Sorted, unique.
	 */
	public static function listed_courses( $quest_course_ids, $ticked, $published = null ) {
		$ticked = array_map( 'intval', (array) $ticked );
		if ( null !== $published ) {
			$ticked = array_values( array_intersect( $ticked, array_map( 'intval', (array) $published ) ) );
		}
		$ids = array_values( array_unique( array_filter( array_merge( array_map( 'intval', (array) $quest_course_ids ), $ticked ) ) ) );
		sort( $ids );
		return $ids;
	}

	/**
	 * Which course Home shows.
	 *
	 * Order: the course asked for (selector), the last course used (our user meta), the first
	 * Thinking Quest course at its lowest chapter position, the first enrolled course. Every
	 * candidate must be one of the learner's published, enrolled courses, so a forged id or a
	 * course the learner left falls back to their own default.
	 *
	 * @param int   $requested Course asked for (0 = none).
	 * @param int   $last      Last course used (0 = none).
	 * @param int[] $enrolled  The learner's published, enrolled courses, in selector order.
	 * @param array $quest     Thinking Quest course id => lowest published chapter position.
	 * @return int 0 when the learner has no course.
	 */
	public static function choose_course( $requested, $last, $enrolled, $quest ) {
		$enrolled = array_values( array_map( 'intval', (array) $enrolled ) );
		foreach ( array( (int) $requested, (int) $last ) as $candidate ) {
			if ( $candidate > 0 && in_array( $candidate, $enrolled, true ) ) {
				return $candidate;
			}
		}
		$best     = 0;
		$best_pos = PHP_INT_MAX;
		foreach ( $enrolled as $id ) {
			if ( isset( $quest[ $id ] ) && (int) $quest[ $id ] < $best_pos ) {
				$best     = $id;
				$best_pos = (int) $quest[ $id ];
			}
		}
		if ( $best > 0 ) {
			return $best;
		}
		return $enrolled ? $enrolled[0] : 0;
	}

	/**
	 * Which chapter of a Thinking Quest course Home shows.
	 *
	 * Order: the chapter asked for, the chapter used last in this course, the lowest position.
	 * Only published chapters of this course can be chosen.
	 *
	 * @param int   $requested Chapter asked for (0 = none).
	 * @param int   $last      Chapter used last in this course (0 = none).
	 * @param array $chapters  The course's mapped chapters: rows with id, position, published.
	 * @return int 0 when the course has no published chapter.
	 */
	public static function choose_chapter( $requested, $last, $chapters ) {
		$open = array();
		foreach ( (array) $chapters as $row ) {
			if ( ! empty( $row['published'] ) ) {
				$open[ (int) $row['id'] ] = (int) $row['position'];
			}
		}
		foreach ( array( (int) $requested, (int) $last ) as $candidate ) {
			if ( $candidate > 0 && isset( $open[ $candidate ] ) ) {
				return $candidate;
			}
		}
		if ( ! $open ) {
			return 0;
		}
		$best     = 0;
		$best_pos = PHP_INT_MAX;
		foreach ( $open as $id => $pos ) {
			if ( $pos < $best_pos || ( $pos === $best_pos && $id < $best ) ) {
				$best     = $id;
				$best_pos = $pos;
			}
		}
		return $best;
	}

	/**
	 * The chapter used last: the newest resume time among the learner's records of the course.
	 *
	 * @param array $records Rows with chapter_id and resume_at ('' or null = never).
	 * @return int 0 = none.
	 */
	public static function last_chapter( $records ) {
		$best    = 0;
		$best_at = '';
		foreach ( (array) $records as $row ) {
			$at = isset( $row['resume_at'] ) ? (string) $row['resume_at'] : '';
			if ( '' !== $at && $at > $best_at ) {
				$best    = (int) $row['chapter_id'];
				$best_at = $at;
			}
		}
		return $best;
	}

	/**
	 * Tutor's preference save (filter tutor_user_preference_data), only for a qualifying
	 * learner inside Tutor's own save request:
	 * - "modern" sent: store modern (Tutor would drop it when it equals the site default);
	 * - "kids" sent and the value stored before was not "kids": store no learning_mood at all,
	 *   so our default (Kids) applies;
	 * - "kids" already stored: leave it;
	 * - nothing sent (for example a text-size change): leave everything as Tutor built it.
	 *
	 * @param array  $prefs  Tutor's combined preferences (stored values plus the new ones).
	 * @param string $sent   learning_mood posted to Tutor ('' = not sent).
	 * @param string $before learning_mood stored before this save ('' = none).
	 * @return array
	 */
	public static function preference_data( $prefs, $sent, $before ) {
		if ( ! is_array( $prefs ) ) {
			return $prefs;
		}
		if ( self::MOOD_MODERN === $sent ) {
			$prefs['learning_mood'] = self::MOOD_MODERN;
		} elseif ( self::MOOD_KIDS === $sent && self::MOOD_KIDS !== $before ) {
			unset( $prefs['learning_mood'] );
		}
		return $prefs;
	}

	/**
	 * Where the hero button goes and what it says.
	 *
	 * Order: required changes first ("Review my work"), then the newest saved place in work the
	 * learner can still change (a locked activity, the Tool Vault and Home never count), then the
	 * old single place, then the first open activity (Start when nothing is saved yet).
	 *
	 * @param array      $s {
	 *     @type array  $order    Item keys in order (activities, then stages).
	 *     @type array  $status   key => item status (draft, submitted, revision, verified).
	 *     @type array  $saved    key => bool, the item has saved work.
	 *     @type array  $locked   key => activity it waits for (0 = open).
	 *     @type bool   $project  The project is open for this learner (all activities verified).
	 *     @type array  $places   key => saved-place time (tq_places).
	 *     @type array|null $old  The old single place (ResumeRules::from_row()).
	 * }
	 * @return array{mode: string, key: string}
	 */
	public static function hero( $s ) {
		$order  = isset( $s['order'] ) ? array_values( (array) $s['order'] ) : array();
		$status = isset( $s['status'] ) ? (array) $s['status'] : array();
		$saved  = isset( $s['saved'] ) ? (array) $s['saved'] : array();
		$locked = isset( $s['locked'] ) ? (array) $s['locked'] : array();
		$places = isset( $s['places'] ) ? (array) $s['places'] : array();
		$open   = ! empty( $s['project'] );

		$st = static function ( $key ) use ( $status ) {
			return isset( $status[ $key ] ) ? (string) $status[ $key ] : 'draft';
		};
		$stage = static function ( $key ) {
			return 0 === strpos( (string) $key, 'stage-' );
		};
		$reachable = static function ( $key ) use ( $order, $locked, $open, $stage ) {
			if ( ! in_array( $key, $order, true ) ) {
				return false;
			}
			if ( $stage( $key ) ) {
				return $open;
			}
			return empty( $locked[ $key ] );
		};
		$editable = static function ( $key ) use ( $st ) {
			return in_array( $st( $key ), array( 'draft', 'revision' ), true );
		};

		foreach ( $order as $key ) {
			if ( 'revision' === $st( $key ) && $reachable( $key ) ) {
				return array( 'mode' => self::HERO_REVIEW, 'key' => $key );
			}
		}

		arsort( $places );
		foreach ( array_keys( $places ) as $key ) {
			$key = (string) $key;
			if ( $reachable( $key ) && $editable( $key ) ) {
				return array( 'mode' => self::HERO_CONTINUE, 'key' => $key );
			}
		}

		$old = isset( $s['old'] ) && is_array( $s['old'] ) ? $s['old'] : null;
		if ( $old && in_array( isset( $old['kind'] ) ? $old['kind'] : '', array( 'activity', 'stage' ), true ) ) {
			$key = isset( $old['key'] ) ? (string) $old['key'] : '';
			if ( $reachable( $key ) && $editable( $key ) ) {
				return array( 'mode' => self::HERO_CONTINUE, 'key' => $key );
			}
		}

		foreach ( $order as $key ) {
			if ( $reachable( $key ) && 'draft' === $st( $key ) ) {
				$any = false;
				foreach ( $saved as $flag ) {
					$any = $any || (bool) $flag;
				}
				foreach ( $status as $value ) {
					$any = $any || 'draft' !== $value;
				}
				return array( 'mode' => $any ? self::HERO_CONTINUE : self::HERO_START, 'key' => $key );
			}
		}

		return array( 'mode' => self::HERO_DONE, 'key' => '' );
	}

	/**
	 * Project card numbers: submitted and verified stages are counted apart.
	 *
	 * @param array    $status     key => item status.
	 * @param string[] $stage_keys Stage keys of the chapter's content.
	 * @return array{submitted: int, verified: int, total: int}
	 */
	public static function project_counts( $status, $stage_keys ) {
		$out = array(
			'submitted' => 0,
			'verified'  => 0,
			'total'     => count( (array) $stage_keys ),
		);
		foreach ( (array) $stage_keys as $key ) {
			$value = isset( $status[ $key ] ) ? (string) $status[ $key ] : 'draft';
			if ( 'submitted' === $value || 'verified' === $value ) {
				$out['submitted']++;
			}
			if ( 'verified' === $value ) {
				$out['verified']++;
			}
		}
		return $out;
	}

	/**
	 * Activities that are not verified yet ("How to unlock" on the project card), in order.
	 *
	 * @param array    $status        key => item status.
	 * @param string[] $activity_keys Activity keys of the chapter's content.
	 * @return string[]
	 */
	public static function unlock_missing( $status, $activity_keys ) {
		$out = array();
		foreach ( (array) $activity_keys as $key ) {
			if ( ! isset( $status[ $key ] ) || 'verified' !== $status[ $key ] ) {
				$out[] = (string) $key;
			}
		}
		return $out;
	}

	/**
	 * A percentage for a bar, rounded down to a whole number, 0 when there is nothing to count.
	 *
	 * @param int $part  Part.
	 * @param int $total Total.
	 * @return int
	 */
	public static function percent( $part, $total ) {
		$total = (int) $total;
		if ( $total <= 0 ) {
			return 0;
		}
		return (int) max( 0, min( 100, floor( 100 * (int) $part / $total ) ) );
	}

	/**
	 * The redirect decision of the mapped lesson page for a Home learner (mirrors workspace.js).
	 *
	 * @param string $hash   location.hash.
	 * @param bool   $home   The learner gets Home.
	 * @return bool True = go to the dashboard (location.replace).
	 */
	public static function lesson_redirect( $hash, $home ) {
		return (bool) $home && in_array( (string) $hash, array( '', '#', '#tq-home' ), true );
	}

	/**
	 * 0.15.0: activities submitted (submitted or verified; each counted once).
	 *
	 * @param array<string, string> $status Item status by key.
	 * @param string[]              $keys   Activity keys.
	 * @return int
	 */
	public static function submitted_count( $status, $keys ) {
		$n = 0;
		foreach ( $keys as $key ) {
			$s  = isset( $status[ $key ] ) ? (string) $status[ $key ] : 'draft';
			$n += in_array( $s, array( 'submitted', 'verified' ), true ) ? 1 : 0;
		}
		return $n;
	}

	/**
	 * 0.15.0: what the My project card says. ready (unlocked: all activities verified, checked by
	 * the server), revise (the teacher asked for changes: that activity comes first), waiting (all
	 * submitted or verified, at least one not verified yet) or todo (the next unfinished activity).
	 *
	 * @param array<string, string> $status   Item status by key.
	 * @param string[]              $keys     Activity keys, in order.
	 * @param bool                  $unlocked Project unlocked.
	 * @return array{state: string, key: string}
	 */
	public static function project_state( $status, $keys, $unlocked ) {
		if ( $unlocked ) {
			return array( 'state' => 'ready', 'key' => '' );
		}
		foreach ( $keys as $key ) {
			if ( isset( $status[ $key ] ) && 'revision' === $status[ $key ] ) {
				return array( 'state' => 'revise', 'key' => $key );
			}
		}
		foreach ( $keys as $key ) {
			$s = isset( $status[ $key ] ) ? (string) $status[ $key ] : 'draft';
			if ( ! in_array( $s, array( 'submitted', 'verified' ), true ) ) {
				return array( 'state' => 'todo', 'key' => $key );
			}
		}
		return array( 'state' => 'waiting', 'key' => '' );
	}
}
