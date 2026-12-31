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
	public function create( $course_id, $chapter_id, $author_id, $title, $body, $status, $approved_by ) {
		global $wpdb;
		$now = Tables::now();
		$ok  = $wpdb->insert(
			Tables::posts(),
			array(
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
			),
			array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%d' )
		);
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
	public function for_course( $course_id, $status, $own_pending_for = 0 ) {
		global $wpdb;
		$table = Tables::posts();
		if ( $own_pending_for > 0 ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND (status = %s OR (status = %s AND author_id = %d)) ORDER BY created_at DESC, id DESC LIMIT %d", (int) $course_id, (string) $status, CommsRules::PENDING, (int) $own_pending_for, self::LIST_MAX ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE course_id = %d AND status = %s ORDER BY created_at DESC, id DESC LIMIT %d", (int) $course_id, (string) $status, self::LIST_MAX ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return array_map( array( __CLASS__, 'cast' ), (array) $rows );
	}

	/**
	 * Count of posts with one status in these courses.
	 *
	 * @param int[]  $course_ids Courses.
	 * @param string $status     Status.
	 * @return int
	 */
	public function count( $course_ids, $status ) {
		global $wpdb;
		$ids = array_values( array_filter( array_map( 'intval', (array) $course_ids ) ) );
		if ( ! $ids ) {
			return 0;
		}
		$table = Tables::posts();
		$in    = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s AND course_id IN ({$in})", array_merge( array( (string) $status ), $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Count per status for one course.
	 *
	 * @param int $course_id Course.
	 * @return array<string, int>
	 */
	public function counts( $course_id ) {
		global $wpdb;
		$table = Tables::posts();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n FROM {$table} WHERE course_id = %d GROUP BY status", (int) $course_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
