<?php
/**
 * 0.10.0: mirrors a live class as a Tutor Pro Google Meet post, so Tutor's Calendar lists it.
 *
 * Our table tq_sessions is the source of truth. The mirror is written only while Tutor Pro's
 * Google Meet add-on is on (TutorAdapter::meet_addon_enabled()); otherwise there is no mirror
 * and our own Live classes page is the only place the class is shown.
 *
 * - Create: wp_insert_post( post_type tutor-google-meet, post_parent = course, menu_order from
 *   tutor_utils()->get_next_course_content_order_id() ), then the four Tutor Pro meta keys in
 *   Tutor Pro's order (times in the site time zone) and our meta _tq_session_id.
 * - Edit: wp_update_post + the same meta.
 * - Cancel: wp_delete_post( id, true ).
 * No Google API is called (the event id in the details is empty, there are no attendees).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Integration;

use Tangnest\ThinkingQuest\Domain\SessionRules;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MeetMirror {

	const META_SESSION = '_tq_session_id';

	/** Key Tutor Pro's Events::extend_course_details_response() adds the Meet posts under. */
	const DETAILS_KEY = 'google_meet_meetings';

	/** @var TutorAdapter */
	private $adapter;

	public function __construct( TutorAdapter $adapter ) {
		$this->adapter = $adapter;
	}

	/**
	 * Hides our mirror posts from Tutor's course builder data where Tutor offers a filter.
	 */
	public function register() {
		add_filter( 'tutor_course_details_response', array( $this, 'hide_in_course_details' ), 20 );
	}

	/**
	 * Creates or updates the mirror. Returns the post id, or 0 (add-on off or a failure).
	 *
	 * @param array  $session Session row (with id, course_id, title, starts_at, minutes, meet_url, note, mirror_post_id).
	 * @param string $email   Organiser e-mail (the teacher).
	 * @param string $tz      Site time zone.
	 * @return int
	 */
	public function save( $session, $email, $tz ) {
		if ( ! $this->adapter->meet_addon_enabled() ) {
			return 0;
		}
		$start = SessionRules::utc_to_local( $session['starts_at'], $tz, 'Y-m-d H:i:s' );
		$end   = SessionRules::utc_to_local( gmdate( 'Y-m-d H:i:s', (int) SessionRules::ts( $session['starts_at'] ) + 60 * (int) $session['minutes'] ), $tz, 'Y-m-d H:i:s' );
		$post  = array(
			'post_type'    => TutorAdapter::MEET_POST_TYPE,
			'post_title'   => $session['title'],
			'post_content' => $session['note'],
			'post_status'  => 'publish',
			'post_parent'  => (int) $session['course_id'],
		);
		$id = (int) $session['mirror_post_id'];
		if ( $id > 0 && TutorAdapter::MEET_POST_TYPE === get_post_type( $id ) ) {
			$post['ID'] = $id;
			$result     = wp_update_post( wp_slash( $post ), true );
		} else {
			$post['menu_order'] = $this->adapter->next_content_order( (int) $session['course_id'] );
			$result             = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $result ) || ! $result ) {
			return 0;
		}
		$id      = (int) $result;
		$details = array(
			'id'             => '',
			'kind'           => 'calendar#event',
			'event_type'     => 'default',
			'html_link'      => '',
			'organizer'      => array( 'email' => (string) $email ),
			'recurrence'     => null,
			'reminders'      => array( 'useDefault' => false ),
			'status'         => 'confirmed',
			'transparency'   => 'opaque',
			'visibility'     => 'default',
			'meet_link'      => $session['meet_url'],
			'start_datetime' => $start,
			'end_datetime'   => $end,
			'attendees'      => 'No',
			'timezone'       => $tz,
		);
		update_post_meta( $id, TutorAdapter::MEET_META_START, $start );
		update_post_meta( $id, TutorAdapter::MEET_META_END, $end );
		update_post_meta( $id, TutorAdapter::MEET_META_DETAILS, wp_slash( wp_json_encode( $details ) ) );
		update_post_meta( $id, TutorAdapter::MEET_META_LINK, $session['meet_url'] );
		update_post_meta( $id, self::META_SESSION, (int) $session['id'] );
		return $id;
	}

	/**
	 * Deletes the mirror (only our own mirror posts).
	 *
	 * @param int $post_id Mirror post id.
	 */
	public function delete( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 || TutorAdapter::MEET_POST_TYPE !== get_post_type( $post_id ) || ! get_post_meta( $post_id, self::META_SESSION, true ) ) {
			return;
		}
		wp_delete_post( $post_id, true );
	}

	/**
	 * Removes our mirror posts from the course builder's details response. Tutor Pro's
	 * Events::extend_course_details_response() adds the course's Meet posts under one key,
	 * 'google_meet_meetings'; only that list is filtered (the teacher's own Meet posts stay).
	 *
	 * @param mixed $data Response data.
	 * @return mixed
	 */
	public function hide_in_course_details( $data ) {
		if ( ! is_array( $data ) || empty( $data[ self::DETAILS_KEY ] ) || ! is_array( $data[ self::DETAILS_KEY ] ) ) {
			return $data;
		}
		$kept    = array();
		$removed = false;
		foreach ( $data[ self::DETAILS_KEY ] as $entry ) {
			$id = 0;
			if ( is_object( $entry ) && isset( $entry->ID ) ) {
				$id = (int) $entry->ID;
			} elseif ( is_array( $entry ) && isset( $entry['ID'] ) ) {
				$id = (int) $entry['ID'];
			}
			if ( $id > 0 && get_post_meta( $id, self::META_SESSION, true ) ) {
				$removed = true;
				continue;
			}
			$kept[] = $entry;
		}
		if ( $removed ) {
			$data[ self::DETAILS_KEY ] = $kept;
		}
		return $data;
	}
}
