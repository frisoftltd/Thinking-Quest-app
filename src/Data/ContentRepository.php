<?php
/**
 * Published chapter content (tq_content_versions). Read only at run time: versions are
 * written by migrations and never edited.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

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
		if ( $id <= 0 ) {
			return null;
		}
		if ( array_key_exists( $id, $this->cache ) ) {
			return $this->cache[ $id ];
		}
		global $wpdb;
		$table = Tables::content_versions();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT id, chapter_id, version_no, schema_version, status, content FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);
		$result = null;
		if ( $row && (int) $row['chapter_id'] === (int) $chapter['id'] && self::STATUS_PUBLISHED === $row['status'] ) {
			$content = json_decode( (string) $row['content'], true );
			if ( is_array( $content ) ) {
				$result = array(
					'id'             => (int) $row['id'],
					'version_no'     => (int) $row['version_no'],
					'schema_version' => (int) $row['schema_version'],
					'content'        => $content,
				);
			}
		}
		$this->cache[ $id ] = $result;
		return $result;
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
