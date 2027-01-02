<?php
/**
 * 0.11.0: private conversations (tq_threads, tq_messages, tq_thread_reads).
 *
 * Every query is scoped by the caller: a learner's own conversations, or the courses the
 * teacher may review. Nothing here decides who may read; MessageService does.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Domain\CommsRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ThreadRepository {

	/** Most conversations listed in one inbox. */
	const INBOX_MAX = 300;

	/**
	 * @param int $id Thread id.
	 * @return array|null
	 */
	public function find( $id ) {
		global $wpdb;
		$table = Tables::threads();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::cast( $row ) : null;
	}

	/**
	 * @param int    $learner_id Learner.
	 * @param string $type       Context type.
	 * @param int    $context_id Context id.
	 * @param string $key        Context key.
	 * @return array|null
	 */
	public function find_context( $learner_id, $type, $context_id, $key ) {
		global $wpdb;
		$table = Tables::threads();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE learner_id = %d AND context_type = %s AND context_id = %d AND context_key = %s", (int) $learner_id, (string) $type, (int) $context_id, (string) $key ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::cast( $row ) : null;
	}

	/**
	 * Returns the learner's conversation for the context, creating it when there is none
	 * (INSERT IGNORE on the unique key: two requests at once still make one).
	 *
	 * @param int    $course_id  Course.
	 * @param int    $chapter_id Chapter.
	 * @param int    $learner_id Learner.
	 * @param string $type       Context type.
	 * @param int    $context_id Context id.
	 * @param string $key        Context key.
	 * @return array{thread: array|null, created: bool}
	 */
	public function find_or_create( $course_id, $chapter_id, $learner_id, $type, $context_id, $key ) {
		global $wpdb;
		$found = $this->find_context( $learner_id, $type, $context_id, $key );
		if ( $found ) {
			return array( 'thread' => $found, 'created' => false );
		}
		$table = Tables::threads();
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (course_id, chapter_id, learner_id, context_type, context_id, context_key, created_at) VALUES (%d, %d, %d, %s, %d, %s, %s)", (int) $course_id, (int) $chapter_id, (int) $learner_id, (string) $type, (int) $context_id, (string) $key, Tables::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$created = 1 === (int) $wpdb->rows_affected;
		return array( 'thread' => $this->find_context( $learner_id, $type, $context_id, $key ), 'created' => $created );
	}

	/**
	 * One page of messages, oldest first. $before = 0: the newest page.
	 *
	 * @param int $thread_id Thread.
	 * @param int $before    Only messages with a smaller id (0 = none).
	 * @return array{messages: array[], more: bool}
	 */
	public function messages( $thread_id, $before ) {
		global $wpdb;
		$table = Tables::messages();
		$limit = CommsRules::PAGE + 1;
		if ( (int) $before > 0 ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, thread_id, sender_id, body, created_at FROM {$table} WHERE thread_id = %d AND id < %d ORDER BY id DESC LIMIT %d", (int) $thread_id, (int) $before, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, thread_id, sender_id, body, created_at FROM {$table} WHERE thread_id = %d ORDER BY id DESC LIMIT %d", (int) $thread_id, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$rows = (array) $rows;
		$more = count( $rows ) > CommsRules::PAGE;
		$rows = array_reverse( array_slice( $rows, 0, CommsRules::PAGE ) );
		return array(
			'messages' => array_map( array( __CLASS__, 'cast_message' ), $rows ),
			'more'     => $more,
		);
	}

	/**
	 * @param string $request_id Request id.
	 * @return array|null
	 */
	public function message_by_request( $request_id ) {
		global $wpdb;
		$table = Tables::messages();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT id, thread_id, sender_id, body, created_at FROM {$table} WHERE request_id = %s", (string) $request_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::cast_message( $row ) : null;
	}

	/**
	 * Adds a message once per request id. Returns the message and whether it is new.
	 *
	 * @param int    $thread_id  Thread.
	 * @param int    $sender_id  Sender.
	 * @param string $body       Clean text.
	 * @param string $request_id Request id.
	 * @return array{message: array|null, created: bool}
	 */
	public function add_message( $thread_id, $sender_id, $body, $request_id ) {
		global $wpdb;
		$table = Tables::messages();
		$now   = Tables::now();
		$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (thread_id, sender_id, body, created_at, request_id) VALUES (%d, %d, %s, %s, %s)", (int) $thread_id, (int) $sender_id, (string) $body, $now, (string) $request_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$created = 1 === (int) $wpdb->rows_affected;
		$message = $this->message_by_request( $request_id );
		if ( $created && $message ) {
			$threads = Tables::threads();
			$wpdb->query( $wpdb->prepare( "UPDATE {$threads} SET last_message_at = %s WHERE id = %d", $now, (int) $thread_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return array( 'message' => $message, 'created' => $created );
	}

	/**
	 * The user has read the conversation up to $upto (never goes back).
	 *
	 * @param int $thread_id Thread.
	 * @param int $user_id   User.
	 * @param int $upto      Message id.
	 */
	public function mark_read( $thread_id, $user_id, $upto ) {
		global $wpdb;
		$table = Tables::thread_reads();
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$table} (thread_id, user_id, last_read_message_id) VALUES (%d, %d, %d) ON DUPLICATE KEY UPDATE last_read_message_id = GREATEST(last_read_message_id, VALUES(last_read_message_id))", (int) $thread_id, (int) $user_id, (int) $upto ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param int $thread_id Thread.
	 * @return int Newest message id (0 = none).
	 */
	public function last_message_id( $thread_id ) {
		global $wpdb;
		$table = Tables::messages();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM {$table} WHERE thread_id = %d", (int) $thread_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Distinct senders of a conversation.
	 *
	 * @param int $thread_id Thread.
	 * @return int[]
	 */
	public function senders( $thread_id ) {
		global $wpdb;
		$table = Tables::messages();
		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT sender_id FROM {$table} WHERE thread_id = %d", (int) $thread_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * The learner's own conversations that have messages, with counts for the learner.
	 *
	 * @param int $learner_id Learner (the reader).
	 * @return array[]
	 */
	public function summaries_for_learner( $learner_id ) {
		return $this->summaries( 't.learner_id = %d', array( (int) $learner_id ), (int) $learner_id );
	}

	/**
	 * Conversations with messages in these courses, with counts for the teacher.
	 *
	 * @param int[] $course_ids Courses the viewer may review.
	 * @param int   $viewer     The reader.
	 * @param array $scopes     0.17.0: course id => 'all' | learner ids (missing = 'all').
	 * @return array[]
	 */
	public function summaries_for_courses( $course_ids, $viewer, $scopes = array() ) {
		$where = self::courses_where( $course_ids, $scopes );
		if ( ! $where ) {
			return array();
		}
		return $this->summaries( $where[0] . ' AND t.learner_id <> %d', array_merge( $where[1], array( (int) $viewer ) ), (int) $viewer );
	}

	/**
	 * 0.17.0: condition for "these courses", where a course can be limited to some learners
	 * (the classroom scope). No learner allowed in a limited course = that course is left out.
	 *
	 * @param int[] $course_ids Courses.
	 * @param array $scopes     course id => 'all' | int[] (missing = 'all').
	 * @return array|null array( sql, args ), or null when nothing is allowed.
	 */
	private static function courses_where( $course_ids, $scopes ) {
		$all   = array();
		$parts = array();
		$args  = array();
		foreach ( array_values( array_unique( array_filter( array_map( 'intval', (array) $course_ids ) ) ) ) as $course ) {
			$scope = isset( $scopes[ $course ] ) ? $scopes[ $course ] : 'all';
			if ( 'all' === $scope ) {
				$all[] = $course;
				continue;
			}
			$learners = array_values( array_unique( array_filter( array_map( 'intval', (array) $scope ) ) ) );
			if ( ! $learners ) {
				continue;
			}
			$parts[] = '(t.course_id = %d AND t.learner_id IN (' . implode( ',', array_fill( 0, count( $learners ), '%d' ) ) . '))';
			$args    = array_merge( $args, array( $course ), $learners );
		}
		if ( $all ) {
			array_unshift( $parts, 't.course_id IN (' . implode( ',', array_fill( 0, count( $all ), '%d' ) ) . ')' );
			$args = array_merge( $all, $args );
		}
		return $parts ? array( '(' . implode( ' OR ', $parts ) . ')', $args ) : null;
	}

	/**
	 * @param string $where  Condition with placeholders.
	 * @param array  $args   Its values.
	 * @param int    $viewer The reader (unread = from someone else, newer than their read mark).
	 * @return array[]
	 */
	private function summaries( $where, $args, $viewer ) {
		global $wpdb;
		$t   = Tables::threads();
		$m   = Tables::messages();
		$r   = Tables::thread_reads();
		$sql = "SELECT t.*,
			(SELECT COUNT(*) FROM {$m} m WHERE m.thread_id = t.id) AS total,
			(SELECT COUNT(*) FROM {$m} m WHERE m.thread_id = t.id AND m.sender_id <> %d AND m.id > COALESCE(rd.last_read_message_id, 0)) AS unread,
			(SELECT m.body FROM {$m} m WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_body,
			(SELECT m.sender_id FROM {$m} m WHERE m.thread_id = t.id ORDER BY m.id DESC LIMIT 1) AS last_sender
			FROM {$t} t LEFT JOIN {$r} rd ON rd.thread_id = t.id AND rd.user_id = %d
			WHERE t.last_message_at IS NOT NULL AND {$where}
			ORDER BY t.last_message_at DESC, t.id DESC LIMIT %d";
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( array( (int) $viewer, (int) $viewer ), $args, array( self::INBOX_MAX ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$thread                = self::cast( $row );
			$thread['total']       = (int) $row['total'];
			$thread['unread']      = (int) $row['unread'];
			$thread['last_body']   = (string) $row['last_body'];
			$thread['last_sender'] = (int) $row['last_sender'];
			$out[]                 = $thread;
		}
		return $out;
	}

	/**
	 * Unread messages for the reader, without loading the list (menu counts).
	 *
	 * @param string $scope   'learner' | 'courses'.
	 * @param int    $viewer  Reader.
	 * @param int[]  $courses Courses (scope 'courses').
	 * @return int
	 */
	public function unread_total( $scope, $viewer, $courses = array(), $scopes = array() ) {
		global $wpdb;
		$t = Tables::threads();
		$m = Tables::messages();
		$r = Tables::thread_reads();
		if ( 'learner' === $scope ) {
			$where = 't.learner_id = %d';
			$args  = array( (int) $viewer );
		} else {
			$cond = self::courses_where( $courses, $scopes );
			if ( ! $cond ) {
				return 0;
			}
			$where = $cond[0] . ' AND t.learner_id <> %d';
			$args  = array_merge( $cond[1], array( (int) $viewer ) );
		}
		$sql = "SELECT COUNT(*) FROM {$m} m INNER JOIN {$t} t ON t.id = m.thread_id LEFT JOIN {$r} rd ON rd.thread_id = t.id AND rd.user_id = %d WHERE m.sender_id <> %d AND m.id > COALESCE(rd.last_read_message_id, 0) AND {$where}";
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, array_merge( array( (int) $viewer, (int) $viewer ), $args ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * @param array $row Row.
	 * @return array
	 */
	private static function cast( $row ) {
		return array(
			'id'              => (int) $row['id'],
			'course_id'       => (int) $row['course_id'],
			'chapter_id'      => (int) $row['chapter_id'],
			'learner_id'      => (int) $row['learner_id'],
			'context_type'    => (string) $row['context_type'],
			'context_id'      => (int) $row['context_id'],
			'context_key'     => (string) $row['context_key'],
			'created_at'      => (string) $row['created_at'],
			'last_message_at' => null === $row['last_message_at'] ? '' : (string) $row['last_message_at'],
		);
	}

	/**
	 * @param array $row Row.
	 * @return array
	 */
	public static function cast_message( $row ) {
		return array(
			'id'         => (int) $row['id'],
			'thread_id'  => (int) $row['thread_id'],
			'sender_id'  => (int) $row['sender_id'],
			'body'       => (string) $row['body'],
			'created_at' => (string) $row['created_at'],
		);
	}
}
