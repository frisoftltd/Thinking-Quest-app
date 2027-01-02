<?php
/**
 * 0.11.0: class discussions (tq_posts, tq_post_replies). Our own tables: Tutor's Q&A is not
 * read or written.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Domain\CommsRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PostRepository {

	/** Most posts listed at once (newest first). */
	const LIST_MAX = 100;

	/**
	 * @param int $id Post.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::posts();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::cast( $row ) : null;
	}

	/**
	 * @param int $id Reply.
	 * @return array|null
	 */
	public function find_reply( $id ) {
		global $wpdb;
		$table = Tables::post_replies();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::cast_reply( $row ) : null;
	}

	/**
	 * @param int      $course_id   Course.
	 * @param int|null $chapter_id  Chapter (null = none).
	 * @param int      $author_id   Author.
	 * @param string   $title       Clean title.
	 * @param string   $body        Clean text.
	 * @param string   $status      pending | approved.
	 * @param int      $approved_by Approver (0 = none).
	 * @return int New id (0 = failed).
	 */
	public function create( $course_id, $chapter_id, $author_id, $title, $body, $status, $approved_by, $classroom_id = 0 ) {
		global $wpdb;
		$now     = Tables::now();
		$data    = array(
			'course_id'   => (int) $course_id,
			'chapter_id'  => $chapter_id ? (int) $chapter_id : null,
			'author_id'   => (int) $author_id,
			'title'       => (string) $title,
			'body'        => (string) $body,
			'status'      => (string) $status,
			'approved_by' => $approved_by ? (int) $approved_by : null,
			'approved_at' => $approved_by ? $now : null,
			'created_at'  => $now,
			'reply_count' => 0,
		);
		$formats = array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%d' );
		if ( (int) $classroom_id > 0 ) {
			// 0.17.0: a classroom topic (the column exists from schema 22; 0 = whole course).
			$data['classroom_id'] = (int) $classroom_id;
			$formats[]            = '%d';
		}
		$ok = $wpdb->insert( Tables::posts(), $data, $formats );
		return false === $ok ? 0 : (int) $wpdb->insert_id;
	}

	/**
	 * Posts of a course with one status, newest first. $own_pending_for > 0 adds that user's
	 * own pending posts (a learner sees "Waiting for your teacher" on them).
	 *
	 * @param int    $course_id       Course.
	 * @param string $status          Status.
	 * @param int    $own_pending_for User whose pending posts are added (0 = none).
	 * @return array[]
	 */
	public function for_course( $course_id, $status, $own_pending_for = 0, $rooms = null ) {
		global $wpdb;
		$table = Tables::posts();
		$extra = self::rooms_where( $rooms, $own_pending_for > 0 );
		if ( $own_pending_for > 0 ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND (status = %s OR (status = %s AND author_id = %d)){$extra} ORDER BY created_at DESC, id DESC LIMIT %d", (int) $course_id, (string) $status, CommsRules::PENDING, (int) $own_pending_for, self::LIST_MAX ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND status = %s{$extra} ORDER BY created_at DESC, id DESC LIMIT %d", (int) $course_id, (string) $status, self::LIST_MAX ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return array_map( array( __CLASS__, 'cast' ), (array) $rows );
	}

	/**
	 * 0.17.0: " AND (...)" limiting posts to some classrooms plus the published whole-course
	 * topics ('' = no limit).
	 *
	 * @param int[]|null $rooms   Classroom ids (null = no limit).
	 * @param bool       $learner Learner list (the status condition already limits waiting posts to
	 *                            the learner's own, so every whole-course row it allows is kept).
	 * @return string
	 */
	private static function rooms_where( $rooms, $learner = false ) {
		global $wpdb;
		if ( null === $rooms ) {
			return '';
		}
		$ids  = array_values( array_unique( array_filter( array_map( 'intval', (array) $rooms ) ) ) );
		$null = $learner ? 'classroom_id IS NULL' : $wpdb->prepare( '(classroom_id IS NULL AND status = %s)', CommsRules::APPROVED );
		return $ids ? ' AND (classroom_id IN (' . implode( ',', $ids ) . ') OR ' . $null . ')' : ' AND ' . $null;
	}

	/**
	 * 0.17.0: posts of some classrooms only (no whole-course topics), for counts.
	 *
	 * @param int[]|null $rooms Classroom ids (null = no limit).
	 * @return string
	 */
	private static function rooms_only( $rooms ) {
		if ( null === $rooms ) {
			return '';
		}
		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $rooms ) ) ) );
		return $ids ? ' AND classroom_id IN (' . implode( ',', $ids ) . ')' : ' AND 1 = 0';
	}

	/**
	 * Count of posts with one status in these courses.
	 *
	 * @param int[]  $course_ids Courses.
	 * @param string $status     Status.
	 * @return int
	 */
	public function count( $course_ids, $status, $rooms = array() ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $course_ids ) ) );
		if ( ! $ids ) {
			return 0;
		}
		$table = Tables::posts();
		$total = 0;
		$free  = array();
		foreach ( $ids as $course ) {
			if ( isset( $rooms[ $course ] ) && null !== $rooms[ $course ] ) {
				// 0.17.0: a course limited to the reader's classrooms.
				$total += (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s AND course_id = %d" . self::rooms_only( $rooms[ $course ] ), (string) $status, $course ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			} else {
				$free[] = $course;
			}
		}
		if ( $free ) {
			$in     = implode( ',', array_fill( 0, count( $free ), '%d' ) );
			$total += (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s AND course_id IN ({$in})", array_merge( array( (string) $status ), $free ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return $total;
	}

	/**
	 * Count per status for one course.
	 *
	 * @param int $course_id Course.
	 * @return array<string, int>
	 */
	public function counts( $course_id, $rooms = null ) {
		global $wpdb;
		$table = Tables::posts();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n FROM {$table} WHERE course_id = %d" . self::rooms_only( $rooms ) . ' GROUP BY status', (int) $course_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = array(
			CommsRules::PENDING  => 0,
			CommsRules::APPROVED => 0,
			CommsRules::HIDDEN   => 0,
		);
		foreach ( (array) $rows as $row ) {
			if ( isset( $out[ $row['status'] ] ) ) {
				$out[ $row['status'] ] = (int) $row['n'];
			}
		}
		return $out;
	}

	/**
	 * Replies of these posts, oldest first.
	 *
	 * @param int[] $post_ids    Posts.
	 * @param bool  $with_hidden Include hidden replies (teachers).
	 * @return array<int, array[]> post id => replies.
	 */
	public function replies( $post_ids, $with_hidden ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $post_ids ) ) );
		$out = array();
		if ( ! $ids ) {
			return $out;
		}
		$table = Tables::post_replies();
		$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$extra = $with_hidden ? '' : $wpdb->prepare( ' AND status = %s', CommsRules::APPROVED );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE post_id IN ({$in}){$extra} ORDER BY created_at ASC, id ASC", $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $rows as $row ) {
			$reply                      = self::cast_reply( $row );
			$out[ $reply['post_id'] ][] = $reply;
		}
		return $out;
	}

	/**
	 * Authors of the visible replies of a post.
	 *
	 * @param int $post_id Post.
	 * @return int[]
	 */
	public function repliers( $post_id ) {
		global $wpdb;
		$table = Tables::post_replies();
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT author_id FROM {$table} WHERE post_id = %d AND status = %s", (int) $post_id, CommsRules::APPROVED ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param int    $post_id   Post.
	 * @param int    $author_id Author.
	 * @param string $body      Clean text.
	 * @return int New id (0 = failed).
	 */
	public function add_reply( $post_id, $author_id, $body ) {
		global $wpdb;
		$ok = $wpdb->insert(
			Tables::post_replies(),
			array(
				'post_id'    => (int) $post_id,
				'author_id'  => (int) $author_id,
				'body'       => (string) $body,
				'status'     => CommsRules::APPROVED,
				'created_at' => Tables::now(),
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);
		if ( false === $ok ) {
			return 0;
		}
		$id = (int) $wpdb->insert_id;
		$this->recount( $post_id );
		return $id;
	}

	/**
	 * @param int    $post_id Post.
	 * @param string $status  New status.
	 * @param int    $by      Teacher (approving only).
	 */
	public function set_status( $post_id, $status, $by ) {
		global $wpdb;
		$table = Tables::posts();
		if ( CommsRules::APPROVED === $status && $by > 0 ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = %s, approved_by = COALESCE(approved_by, %d), approved_at = COALESCE(approved_at, %s) WHERE id = %d", $status, (int) $by, Tables::now(), (int) $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			return;
		}
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = %s WHERE id = %d", (string) $status, (int) $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param int $reply_id Reply.
	 * @param int $post_id  Its post.
	 */
	public function hide_reply( $reply_id, $post_id ) {
		global $wpdb;
		$table = Tables::post_replies();
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET status = %s WHERE id = %d", CommsRules::HIDDEN, (int) $reply_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->recount( $post_id );
	}

	/**
	 * reply_count = visible replies.
	 *
	 * @param int $post_id Post.
	 */
	private function recount( $post_id ) {
		global $wpdb;
		$posts   = Tables::posts();
		$replies = Tables::post_replies();
		$wpdb->query( $wpdb->prepare( "UPDATE {$posts} SET reply_count = (SELECT COUNT(*) FROM {$replies} WHERE post_id = %d AND status = %s) WHERE id = %d", (int) $post_id, CommsRules::APPROVED, (int) $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param array $row Row.
	 * @return array
	 */
	private static function cast( $row ) {
		return array(
			'id'          => (int) $row['id'],
			'course_id'   => (int) $row['course_id'],
			'chapter_id'  => null === $row['chapter_id'] ? 0 : (int) $row['chapter_id'],
			'author_id'   => (int) $row['author_id'],
			'title'       => (string) $row['title'],
			'body'        => (string) $row['body'],
			'status'      => (string) $row['status'],
			'approved_by' => null === $row['approved_by'] ? 0 : (int) $row['approved_by'],
			'created_at'  => (string) $row['created_at'],
			'reply_count' => (int) $row['reply_count'],
			'classroom_id' => isset( $row['classroom_id'] ) ? (int) $row['classroom_id'] : 0,
		);
	}

	/**
	 * @param array $row Row.
	 * @return array
	 */
	private static function cast_reply( $row ) {
		return array(
			'id'         => (int) $row['id'],
			'post_id'    => (int) $row['post_id'],
			'author_id'  => (int) $row['author_id'],
			'body'       => (string) $row['body'],
			'status'     => (string) $row['status'],
			'created_at' => (string) $row['created_at'],
		);
	}
}
