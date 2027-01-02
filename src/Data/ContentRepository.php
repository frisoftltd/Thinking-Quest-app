<?php
/**
 * Published chapter content (tq_content_versions). Read only at run time: versions are
 * written by migrations and never edited.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ContentRepository {

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names come from Tables.

	const STATUS_PUBLISHED = 'published';

	/** @var array<int, array|null> Request cache by version id. */
	private $cache = array();

	/**
	 * JSON for storage: unescaped Unicode and slashes, so the checksum is stable.
	 *
	 * @param array $content Content.
	 * @return string Empty on failure.
	 */
	public static function encode( $content ) {
		$json = json_encode( $content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- stable bytes for the checksum.
		return is_string( $json ) ? $json : '';
	}

	/**
	 * The chapter's published version, or null.
	 *
	 * @param array $chapter Normalised chapter.
	 * @return array|null array( id, version_no, schema_version, content(array) )
	 */
	public function published_for( $chapter ) {
		$id = isset( $chapter['published_version_id'] ) ? (int) $chapter['published_version_id'] : 0;
		return $this->version( $chapter, $id );
	}

	/**
	 * The chapter's activity version (0.6.0: version 3), or null below schema 11 or when the
	 * chapter has none.
	 *
	 * @param array $chapter Normalised chapter row.
	 * @return array|null Same shape as published_for().
	 */
	public function activity_version_for( $chapter ) {
		if ( ! Migrator::activities_v3_ready() ) {
			return null;
		}
		$id = isset( $chapter['activity_version_id'] ) ? (int) $chapter['activity_version_id'] : 0;
		return $this->version( $chapter, $id );
	}

	/**
	 * One published version of the chapter by id (0.6.0: an item's or a submission's version).
	 *
	 * @param array $chapter Normalised chapter row.
	 * @param int   $id      Version id.
	 * @return array|null Same shape as published_for().
	 */
	public function version( $chapter, $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			return null;
		}
		if ( array_key_exists( $id, $this->cache ) ) {
			$cached = $this->cache[ $id ];
			return ( $cached && $cached['chapter_id'] === (int) $chapter['id'] ) ? $cached : null;
		}
		global $wpdb;
		$table = Tables::content_versions();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, chapter_id, version_no, schema_version, status, content FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);
		$result = null;
		if ( $row && self::STATUS_PUBLISHED === $row['status'] ) {
			$content = json_decode( (string) $row['content'], true );
			if ( is_array( $content ) ) {
				$result = array(
					'id'             => (int) $row['id'],
					'chapter_id'     => (int) $row['chapter_id'],
					'version_no'     => (int) $row['version_no'],
					'schema_version' => (int) $row['schema_version'],
					'content'        => $content,
				);
			}
		}
		$this->cache[ $id ] = $result;
		return ( $result && $result['chapter_id'] === (int) $chapter['id'] ) ? $result : null;
	}

	/**
	 * 0.15.0: every other published version 3-shape activity version of the chapter, by id, so
	 * an item or a submission started on an older one (version 3) keeps its own questions.
	 *
	 * @param array $chapter    Normalised chapter row.
	 * @param int   $except_id  The chapter's current activity version (sent on its own).
	 * @return array<int, array> id => content
	 */
	public function other_activity_versions( $chapter, $except_id ) {
		if ( ! Migrator::activities_v3_ready() ) {
			return array();
		}
		global $wpdb;
		$table = Tables::content_versions();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name comes from Tables.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$table} WHERE chapter_id = %d AND status = %s AND schema_version >= 3 AND id <> %d ORDER BY id", (int) $chapter['id'], self::STATUS_PUBLISHED, (int) $except_id ) );
		$out = array();
		foreach ( (array) $ids as $id ) {
			$version = $this->version( $chapter, (int) $id );
			if ( self::is_v3( $version ) ) {
				$out[ (int) $id ] = $version['content'];
			}
		}
		return $out;
	}

	/**
	 * One activity definition from a version's content.
	 *
	 * @param array|null $version Version (published_for() shape).
	 * @param string     $key     Activity key.
	 * @return array|null
	 */
	public static function activity( $version, $key ) {
		if ( ! $version || empty( $version['content']['activities'] ) ) {
			return null;
		}
		foreach ( (array) $version['content']['activities'] as $activity ) {
			if ( isset( $activity['key'] ) && $activity['key'] === $key ) {
				return $activity;
			}
		}
		return null;
	}

	/**
	 * Is this a version 3 activity version (activities with a flow)?
	 *
	 * @param array|null $version Version.
	 * @return bool
	 */
	public static function is_v3( $version ) {
		return $version && (int) $version['schema_version'] >= 3 && isset( $version['content']['activities'][0]['flow'] );
	}

	/**
	 * Activity keys of a content array, in order.
	 *
	 * @param array $content Content.
	 * @return string[]
	 */
	public static function activity_keys( $content ) {
		$keys = array();
		if ( isset( $content['activities'] ) && is_array( $content['activities'] ) ) {
			foreach ( $content['activities'] as $activity ) {
				if ( isset( $activity['key'] ) && is_string( $activity['key'] ) ) {
					$keys[] = $activity['key'];
				}
			}
		}
		return $keys;
	}

	/**
	 * Project stage keys of a content array, in order (0.4.0; empty before content version 2).
	 *
	 * @param array $content Content.
	 * @return string[]
	 */
	public static function stage_keys( $content ) {
		$keys = array();
		if ( isset( $content['project']['stages'] ) && is_array( $content['project']['stages'] ) ) {
			foreach ( $content['project']['stages'] as $stage ) {
				if ( isset( $stage['key'] ) && is_string( $stage['key'] ) ) {
					$keys[] = $stage['key'];
				}
			}
		}
		return $keys;
	}
}
