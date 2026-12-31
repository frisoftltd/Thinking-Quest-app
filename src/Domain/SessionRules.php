<?php
/**
 * 0.10.0: rules for live classes. Pure PHP (no WordPress), so it is unit tested.
 *
 * - The teacher pastes a Google Meet link: https://meet.google.com/abc-defg-hij, nothing else.
 * - Times are entered and shown in the site time zone and stored in UTC ('Y-m-d H:i:s').
 * - Join opens 10 minutes before the start and closes when the class ends.
 * - The "today" reminder goes once, on the day of the class, from 07:00 site time (or at once
 *   when the class is planned on its own day).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SessionRules {

	const STATUS_PLANNED   = 'planned';
	const STATUS_CANCELLED = 'cancelled';

	const MIN_MINUTES = 15;
	const MAX_MINUTES = 240;

	const TITLE_MAX = 160;
	const NOTE_MAX  = 500;

	/** Join opens this many seconds before the start. */
	const EARLY = 600;

	/** The Home card shows a class this many days ahead. */
	const HOME_DAYS = 14;

	/** The reminder goes from this hour (site time) on the day of the class. */
	const REMIND_HOUR = 7;

	const JOIN_BEFORE   = 'before';
	const JOIN_OPEN     = 'open';
	const JOIN_FINISHED = 'finished';

	/**
	 * The link, cleaned, or '' when it is not a Google Meet link.
	 *
	 * @param mixed $url Pasted link.
	 * @return string
	 */
	public static function meet_url( $url ) {
		if ( ! is_string( $url ) ) {
			return '';
		}
		$url = strtolower( trim( $url ) );
		return 1 === preg_match( '#^https://meet\.google\.com/[a-z]{3}-[a-z]{4}-[a-z]{3}$#', $url ) ? $url : '';
	}

	/**
	 * @param mixed $minutes Length in minutes.
	 * @return int The length, or 0 when it is out of range.
	 */
	public static function minutes( $minutes ) {
		if ( is_string( $minutes ) && 1 !== preg_match( '/^\d{1,3}$/', trim( $minutes ) ) ) {
			return 0;
		}
		if ( ! is_int( $minutes ) && ! is_string( $minutes ) ) {
			return 0;
		}
		$m = (int) $minutes;
		return ( $m >= self::MIN_MINUTES && $m <= self::MAX_MINUTES ) ? $m : 0;
	}

	/**
	 * Plain one-line text, cut to $max characters.
	 *
	 * @param mixed $text Text.
	 * @param int   $max  Characters.
	 * @return string
	 */
	public static function clean_text( $text, $max ) {
		if ( ! is_string( $text ) ) {
			return '';
		}
		$text = preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', $text );
		$text = trim( preg_replace( '/\s+/u', ' ', strip_tags( (string) $text ) ) );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $max, 'UTF-8' );
		}
		return substr( $text, 0, $max );
	}

	/**
	 * Site date + time to UTC.
	 *
	 * @param mixed  $date 'Y-m-d' in the site time zone.
	 * @param mixed  $time 'H:i' in the site time zone.
	 * @param string $tz   Site time zone name (e.g. Africa/Kigali or +02:00).
	 * @return string 'Y-m-d H:i:s' UTC, or '' when the date or time is not valid.
	 */
	public static function local_to_utc( $date, $time, $tz ) {
		if ( ! is_string( $date ) || ! is_string( $time ) ) {
			return '';
		}
		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || 1 !== preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $time ) ) {
			return '';
		}
		$zone = self::zone( $tz );
		$dt   = \DateTime::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, $zone );
		if ( ! $dt || $dt->format( 'Y-m-d H:i' ) !== $date . ' ' . $time ) {
			return ''; // 2027-02-30 and the like.
		}
		$dt->setTimezone( new \DateTimeZone( 'UTC' ) );
		return $dt->format( 'Y-m-d H:i:s' );
	}

	/**
	 * UTC to the site time zone.
	 *
	 * @param string $utc    'Y-m-d H:i:s' UTC.
	 * @param string $tz     Site time zone name.
	 * @param string $format PHP date format.
	 * @return string
	 */
	public static function utc_to_local( $utc, $tz, $format = 'Y-m-d H:i' ) {
		$ts = self::ts( $utc );
		if ( null === $ts ) {
			return '';
		}
		$dt = new \DateTime( '@' . $ts );
		$dt->setTimezone( self::zone( $tz ) );
		return $dt->format( $format );
	}

	/**
	 * @param string $utc 'Y-m-d H:i:s' UTC.
	 * @return int|null Unix time.
	 */
	public static function ts( $utc ) {
		if ( ! is_string( $utc ) || 1 !== preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $utc ) ) {
			return null;
		}
		$dt = \DateTime::createFromFormat( '!Y-m-d H:i:s', $utc, new \DateTimeZone( 'UTC' ) );
		return $dt ? $dt->getTimestamp() : null;
	}

	/**
	 * Join state of a class at $now.
	 *
	 * @param string $starts_utc Start, UTC.
	 * @param int    $minutes    Length.
	 * @param int    $now        Unix time.
	 * @return string JOIN_BEFORE, JOIN_OPEN or JOIN_FINISHED.
	 */
	public static function join_state( $starts_utc, $minutes, $now ) {
		$start = self::ts( $starts_utc );
		if ( null === $start ) {
			return self::JOIN_FINISHED;
		}
		if ( $now < $start - self::EARLY ) {
			return self::JOIN_BEFORE;
		}
		if ( $now < $start + 60 * (int) $minutes ) {
			return self::JOIN_OPEN;
		}
		return self::JOIN_FINISHED;
	}

	/**
	 * The class has not ended yet (it is "coming" while it runs).
	 *
	 * @param array $session Row (starts_at, minutes).
	 * @param int   $now     Unix time.
	 * @return bool
	 */
	public static function is_coming( $session, $now ) {
		return self::JOIN_FINISHED !== self::join_state( (string) $session['starts_at'], (int) $session['minutes'], $now );
	}

	/**
	 * The first planned class that has not ended and starts within $days days, or null.
	 *
	 * @param array[] $sessions Rows (status, starts_at, minutes).
	 * @param int     $now      Unix time.
	 * @param int     $days     Days ahead.
	 * @return array|null
	 */
	public static function next( $sessions, $now, $days = self::HOME_DAYS ) {
		$best = null;
		foreach ( (array) $sessions as $s ) {
			if ( self::STATUS_PLANNED !== $s['status'] || ! self::is_coming( $s, $now ) ) {
				continue;
			}
			$start = self::ts( (string) $s['starts_at'] );
			if ( null === $start || $start > $now + 86400 * (int) $days ) {
				continue;
			}
			if ( null === $best || $start < self::ts( (string) $best['starts_at'] ) || ( $start === self::ts( (string) $best['starts_at'] ) && (int) $s['id'] < (int) $best['id'] ) ) {
				$best = $s;
			}
		}
		return $best;
	}

	/**
	 * Is the "today" reminder due now?
	 *
	 * @param array  $session   Row (status, starts_at, minutes, reminded_at).
	 * @param int    $now       Unix time.
	 * @param string $tz        Site time zone.
	 * @param bool   $at_create Called when the class is planned or moved (same-day rule).
	 * @return bool
	 */
	public static function reminder_due( $session, $now, $tz, $at_create = false ) {
		if ( self::STATUS_PLANNED !== $session['status'] || ! empty( $session['reminded_at'] ) ) {
			return false;
		}
		if ( ! self::is_coming( $session, $now ) ) {
			return false;
		}
		$zone = self::zone( $tz );
		$day  = self::utc_to_local( (string) $session['starts_at'], $tz, 'Y-m-d' );
		$here = new \DateTime( '@' . $now );
		$here->setTimezone( $zone );
		if ( $here->format( 'Y-m-d' ) !== $day ) {
			return false;
		}
		return $at_create || (int) $here->format( 'G' ) >= self::REMIND_HOUR;
	}

	/**
	 * When the reminder event should run: 07:00 site time on the day of the class (Unix time).
	 *
	 * @param string $starts_utc Start, UTC.
	 * @param string $tz         Site time zone.
	 * @return int
	 */
	public static function reminder_time( $starts_utc, $tz ) {
		$day = self::utc_to_local( $starts_utc, $tz, 'Y-m-d' );
		$dt  = \DateTime::createFromFormat( '!Y-m-d H:i', $day . ' ' . sprintf( '%02d:00', self::REMIND_HOUR ), self::zone( $tz ) );
		return $dt ? $dt->getTimestamp() : 0;
	}

	/**
	 * Checks the teacher's form. Returns the clean values or the list of fields that are wrong.
	 *
	 * @param array  $in  title, date, time, minutes, meet_url, note.
	 * @param string $tz  Site time zone.
	 * @return array{ok: bool, fields: string[], value: array}
	 */
	public static function validate( $in, $tz ) {
		$in     = is_array( $in ) ? $in : array();
		$fields = array();
		$title  = self::clean_text( isset( $in['title'] ) ? $in['title'] : '', self::TITLE_MAX );
		if ( '' === $title ) {
			$fields[] = 'title';
		}
		$starts = self::local_to_utc( isset( $in['date'] ) ? $in['date'] : '', isset( $in['time'] ) ? $in['time'] : '', $tz );
		if ( '' === $starts ) {
			$fields[] = 'when';
		}
		$minutes = self::minutes( isset( $in['minutes'] ) ? $in['minutes'] : 0 );
		if ( 0 === $minutes ) {
			$fields[] = 'minutes';
		}
		$url = self::meet_url( isset( $in['meet_url'] ) ? $in['meet_url'] : '' );
		if ( '' === $url ) {
			$fields[] = 'meet_url';
		}
		$note = self::clean_text( isset( $in['note'] ) ? $in['note'] : '', self::NOTE_MAX );
		return array(
			'ok'     => ! $fields,
			'fields' => $fields,
			'value'  => array(
				'title'     => $title,
				'starts_at' => $starts,
				'minutes'   => $minutes,
				'meet_url'  => $url,
				'note'      => $note,
			),
		);
	}

	/**
	 * Which learner-facing values changed (time or link = "changed" notification).
	 *
	 * @param array $old Row.
	 * @param array $new Clean values.
	 * @return bool
	 */
	public static function changed_for_learners( $old, $new ) {
		return (string) $old['starts_at'] !== (string) $new['starts_at']
			|| (int) $old['minutes'] !== (int) $new['minutes']
			|| (string) $old['meet_url'] !== (string) $new['meet_url'];
	}

	/**
	 * @param string $tz Time zone name or offset.
	 * @return \DateTimeZone
	 */
	public static function zone( $tz ) {
		try {
			return new \DateTimeZone( is_string( $tz ) && '' !== $tz ? $tz : 'UTC' );
		} catch ( \Exception $e ) {
			return new \DateTimeZone( 'UTC' );
		}
	}
}
