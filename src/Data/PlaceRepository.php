<?php
/**
 * 0.8.0: saved places per activity and project stage (tq_places, schema 13).
 *
 * One row per learner, chapter and item key. Only positions are stored (step, Activity 2
 * prediction and trial, a field id, the item's content version), never text. Rows are only
 * written for the signed-in learner's own items by PositionController.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PlaceRepository {

	/**
	 * Adds or replaces the place of one item.
	 *
	 * @param int    $course_id  Course id.
	 * @param int    $user_id    User id.
	 * @param int    $chapter_id Chapter id.
	 * @param array  $place      ResumeRules::clean() result (activity or stage).
	 * @param array  $turn       ResumeRules::turn() result.
	 * @param int    $version    The item's content version (0 = none).
	 * @return bool
	 */
	public function save( $course_id, $user_id, $chapter_id, $place, $turn, $version ) {
		global $wpdb;
		if ( (int) $course_id <= 0 || (int) $user_id <= 0 || (int) $chapter_id <= 0 || '' === (string) $place['key'] ) {
			return false;
		}
		$table = Tables::places();
		$step  = '' === $place['step'] ? null : (string) $place['step'];
		$field = '' === $place['field'] ? null : (string) $place['field'];
		$pred  = ! empty( $turn['prediction'] ) ? (int) $turn['prediction'] : null;
		$trial = ! empty( $turn['trial'] ) ? (int) $turn['trial'] : null;
		$ver   = (int) $version > 0 ? (int) $version : null;
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table name.
		$sql    = "INSERT INTO {$table} (course_id, user_id, chapter_id, item_key, step, prediction, trial, field, content_version_id, updated_at)
			VALUES (%d, %d, %d, %s, " . ( null === $step ? 'NULL' : '%s' ) . ', ' . ( null === $pred ? 'NULL' : '%d' ) . ', ' . ( null === $trial ? 'NULL' : '%d' ) . ', ' . ( null === $field ? 'NULL' : '%s' ) . ', ' . ( null === $ver ? 'NULL' : '%d' ) . ', %s)
			ON DUPLICATE KEY UPDATE step = VALUES(step), prediction = VALUES(prediction), trial = VALUES(trial), field = VALUES(field), content_version_id = VALUES(content_version_id), updated_at = VALUES(updated_at)';
		$args   = array( (int) $course_id, (int) $user_id, (int) $chapter_id, (string) $place['key'] );
		foreach ( array( $step, $pred, $trial, $field, $ver ) as $value ) {
			if ( null !== $value ) {
				$args[] = $value;
			}
		}
		$args[] = Tables::now();
		$result = $wpdb->query( $wpdb->prepare( $sql, $args ) );
		// phpcs:enable
		return false !== $result;
	}

	/**
	 * The learner's places in one chapter, keyed by item key.
	 *
	 * @param int $course_id  Course id.
	 * @param int $user_id    User id.
	 * @param int $chapter_id Chapter id.
	 * @return array<string, array{step: string, prediction: int, trial: int, field: string, version: int, at: string}>
	 */
	public function for_chapter( $course_id, $user_id, $chapter_id ) {
		global $wpdb;
		if ( (int) $course_id <= 0 || (int) $user_id <= 0 || (int) $chapter_id <= 0 ) {
			return array();
		}
		$table = Tables::places();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table name.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT item_key, step, prediction, trial, field, content_version_id, updated_at FROM {$table} WHERE course_id = %d AND user_id = %d AND chapter_id = %d", (int) $course_id, (int) $user_id, (int) $chapter_id ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ (string) $row['item_key'] ] = array(
				'step'       => null === $row['step'] ? '' : (string) $row['step'],
				'prediction' => null === $row['prediction'] ? 0 : (int) $row['prediction'],
				'trial'      => null === $row['trial'] ? 0 : (int) $row['trial'],
				'field'      => null === $row['field'] ? '' : (string) $row['field'],
				'version'    => null === $row['content_version_id'] ? 0 : (int) $row['content_version_id'],
				'at'         => (string) $row['updated_at'],
			);
		}
		return $out;
	}
}
