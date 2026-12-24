<?php
/**
 * Final Project rules (0.4.0). Plain PHP, no WordPress calls, so it can be unit tested.
 *
 * - The seven stages and what each one holds: a text ("My thinking"), a tool (route planner,
 *   algorithm builder or experiments) and files.
 * - Stages can always be saved as drafts. A stage can be submitted only when all three
 *   Learn & Practice activities are verified by the teacher (checked on the server).
 * - Files: the main evidence file on stage 2 (projects and screenshots, optional) and stage 6
 *   (projects only, required); one optional file per experiment on stage 5 (slot "x-" + the
 *   experiment id, projects and screenshots). Activities keep the 0.3.6 rule.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProjectRules {

	const TOOL_NONE        = '';
	const TOOL_ROUTE       = 'route';
	const TOOL_ALGORITHM   = 'algorithm';
	const TOOL_EXPERIMENTS = 'experiments';

	const FILE_NONE     = '';
	const FILE_EVIDENCE = 'evidence';
	const FILE_FINAL    = 'final';

	/** Main file slot (tq_items.file_id). */
	const SLOT_MAIN = '';

	/** Experiment file slot: "x-" + the experiment id. */
	const SLOT_PATTERN = '/^x-[a-z0-9]{8}$/';

	/** Experiment ids: 8 lowercase letters or digits, made by the browser. */
	const TEST_ID_PATTERN = '/^[a-z0-9]{8}$/';

	/**
	 * @var array<int, array{tool: string, text: bool, file: string}> Stage number => what it holds.
	 */
	const STAGES = array(
		1 => array(
			'tool' => self::TOOL_NONE,
			'text' => true,
			'file' => self::FILE_NONE,
		),
		2 => array(
			'tool' => self::TOOL_NONE,
			'text' => true,
			'file' => self::FILE_EVIDENCE,
		),
		3 => array(
			'tool' => self::TOOL_ROUTE,
			'text' => true,
			'file' => self::FILE_NONE,
		),
		4 => array(
			'tool' => self::TOOL_ALGORITHM,
			'text' => false,
			'file' => self::FILE_NONE,
		),
		5 => array(
			'tool' => self::TOOL_EXPERIMENTS,
			'text' => false,
			'file' => self::FILE_NONE,
		),
		6 => array(
			'tool' => self::TOOL_NONE,
			'text' => true,
			'file' => self::FILE_FINAL,
		),
		7 => array(
			'tool' => self::TOOL_NONE,
			'text' => true,
			'file' => self::FILE_NONE,
		),
	);

	/**
	 * @param string $key Item key.
	 * @return array{tool: string, text: bool, file: string}|null Null when the key is not a stage.
	 */
	public static function stage( $key ) {
		$number = ItemRules::stage_number( $key );
		return $number ? self::STAGES[ $number ] : null;
	}

	/**
	 * The project can be submitted: all three activities are verified.
	 *
	 * @param array<string, string> $statuses Item key => status (other keys are ignored).
	 * @return bool
	 */
	public static function unlocked( $statuses ) {
		foreach ( ItemRules::ITEM_KEYS as $key ) {
			if ( ! isset( $statuses[ $key ] ) || ItemRules::STATUS_VERIFIED !== $statuses[ $key ] ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Item key => status, from items keyed by item_key.
	 *
	 * @param array<string, array> $items Items.
	 * @return array<string, string>
	 */
	public static function statuses( $items ) {
		$out = array();
		foreach ( $items as $key => $item ) {
			$out[ (string) $key ] = isset( $item['status'] ) ? (string) $item['status'] : '';
		}
		return $out;
	}

	/**
	 * Number of verified stages.
	 *
	 * @param array<string, string> $statuses Item key => status.
	 * @return int
	 */
	public static function verified_stages( $statuses ) {
		$count = 0;
		foreach ( ItemRules::STAGE_KEYS as $key ) {
			if ( isset( $statuses[ $key ] ) && ItemRules::STATUS_VERIFIED === $statuses[ $key ] ) {
				$count++;
			}
		}
		return $count;
	}

	/**
	 * @param mixed $slot Slot from the request ('' = the main file).
	 * @return bool
	 */
	public static function valid_slot( $slot ) {
		return self::SLOT_MAIN === $slot || ( is_string( $slot ) && 1 === preg_match( self::SLOT_PATTERN, $slot ) );
	}

	/**
	 * @param string $test_id Experiment id.
	 * @return string Slot name.
	 */
	public static function test_slot( $test_id ) {
		return 'x-' . $test_id;
	}

	/**
	 * Which kinds of file (FileRules::KIND_) an item accepts in a slot.
	 *
	 * @param string $key  Item key.
	 * @param string $slot Slot ('' = main).
	 * @return string[] Empty: no file is accepted there.
	 */
	public static function file_kinds( $key, $slot ) {
		$both = array( FileRules::KIND_PROJECT, FileRules::KIND_IMAGE );
		if ( ! self::valid_slot( $slot ) ) {
			return array();
		}
		if ( ItemRules::is_activity_key( $key ) ) {
			return self::SLOT_MAIN === $slot ? $both : array();
		}
		$stage = self::stage( $key );
		if ( ! $stage ) {
			return array();
		}
		if ( self::SLOT_MAIN !== $slot ) {
			return self::TOOL_EXPERIMENTS === $stage['tool'] ? $both : array();
		}
		if ( self::FILE_EVIDENCE === $stage['file'] ) {
			return $both;
		}
		if ( self::FILE_FINAL === $stage['file'] ) {
			return array( FileRules::KIND_PROJECT );
		}
		return array();
	}

	/**
	 * A main file must be attached before the stage can be submitted (stage 6).
	 *
	 * @param string $key Item key.
	 * @return bool
	 */
	public static function file_required( $key ) {
		$stage = self::stage( $key );
		return $stage && self::FILE_FINAL === $stage['file'];
	}

	/**
	 * The experiment slots a validated stage response refers to (only these files are frozen
	 * with a submission).
	 *
	 * @param array $value Validated stage response.
	 * @return string[]
	 */
	public static function slots_in( $value ) {
		$slots = array();
		if ( isset( $value['tests'] ) && is_array( $value['tests'] ) ) {
			foreach ( $value['tests'] as $test ) {
				if ( isset( $test['id'] ) && is_string( $test['id'] ) && 1 === preg_match( self::TEST_ID_PATTERN, $test['id'] ) ) {
					$slots[] = self::test_slot( $test['id'] );
				}
			}
		}
		return array_values( array_unique( $slots ) );
	}
}
