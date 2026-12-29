<?php
/**
 * 0.9.0: the teacher Overview numbers and the "Needs my attention" queue (pure, no WordPress).
 *
 * Ready: ONE row per item ("3 steps ready", or fewer when a step is already decided).
 * Clarify, Revise and Replies: one row per step. Oldest waiting first.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class TeacherQueue {

	const PER_PAGE = 20;

	/**
	 * Every learner item with its step states.
	 *
	 * @param array<int, string>              $learners id => name.
	 * @param array<string, array<int,array>> $rows     ReviewRepository::chapter_rows().
	 * @param array<int, array[]>             $history  Review rows by item id.
	 * @param array<int, array[]>             $replies  Replies by item id.
	 * @return array[] Each: user_id, name, key, item (row), states.
	 */
	public static function items( $learners, $rows, $history, $replies ) {
		$out = array();
		foreach ( (array) $rows as $key => $by_user ) {
			foreach ( (array) $by_user as $uid => $row ) {
				if ( ! isset( $learners[ (int) $uid ] ) ) {
					continue;
				}
				$item              = $row;
				$item['item_key']  = (string) $key;
				$item['has_saved'] = ! empty( $row['has_draft'] );
				$id                = (int) $row['id'];
				$out[]             = array(
					'user_id' => (int) $uid,
					'name'    => (string) $learners[ (int) $uid ],
					'key'     => (string) $key,
					'item'    => $item,
					'reviews' => isset( $history[ $id ] ) ? $history[ $id ] : array(),
					'replies' => isset( $replies[ $id ] ) ? $replies[ $id ] : array(),
					'states'  => StepRules::states( $item, isset( $history[ $id ] ) ? $history[ $id ] : array(), isset( $replies[ $id ] ) ? $replies[ $id ] : array() ),
				);
			}
		}
		return $out;
	}

	/**
	 * Queue rows of every tab, each list oldest first.
	 *
	 * @param array[] $items items() result.
	 * @return array<string, array[]> tab => rows
	 */
	public static function queue( $items ) {
		$out = array_fill_keys( StepRules::tabs(), array() );
		foreach ( $items as $entry ) {
			$ready = array();
			foreach ( $entry['states'] as $step => $state ) {
				$tab = StepRules::tab( $state );
				if ( StepRules::TAB_READY === $tab ) {
					$ready[] = $step;
				} elseif ( '' !== $tab ) {
					$out[ $tab ][] = self::row( $entry, $tab, array( $step ), self::since( $entry, $step, $state ) );
				}
			}
			if ( $ready ) {
				$out[ StepRules::TAB_READY ][] = self::row( $entry, StepRules::TAB_READY, $ready, (string) $entry['item']['submitted_at'] );
			}
		}
		foreach ( $out as $tab => $list ) {
			usort( $list, array( __CLASS__, 'compare' ) );
			$out[ $tab ] = $list;
		}
		return $out;
	}

	/**
	 * @param array    $entry Item entry.
	 * @param string   $tab   Tab.
	 * @param string[] $steps Steps.
	 * @param string   $since MySQL time it waits since.
	 * @return array
	 */
	private static function row( $entry, $tab, $steps, $since ) {
		return array(
			'tab'     => $tab,
			'user_id' => $entry['user_id'],
			'name'    => $entry['name'],
			'key'     => $entry['key'],
			'item_id' => (int) $entry['item']['id'],
			'steps'   => array_values( $steps ),
			'count'   => count( $steps ),
			'of'      => count( $entry['states'] ),
			'since'   => (string) $since,
		);
	}

	/**
	 * Since when a step waits: the question or revision time; for a reply, the first reply.
	 *
	 * @param array  $entry Item entry.
	 * @param string $step  Step.
	 * @param string $state State.
	 * @return string
	 */
	private static function since( $entry, $step, $state ) {
		$latest = null;
		foreach ( $entry['reviews'] as $row ) {
			$on = isset( $row['step'] ) ? (string) $row['step'] : '';
			if ( '' === $on || $step === $on ) {
				$latest = $row;
			}
		}
		if ( ! $latest ) {
			return (string) $entry['item']['submitted_at'];
		}
		if ( StepRules::S_REPLIED === $state ) {
			foreach ( $entry['replies'] as $reply ) {
				if ( (int) $reply['review_id'] === (int) $latest['id'] && $step === $reply['step'] ) {
					return (string) $reply['created_at'];
				}
			}
		}
		return (string) $latest['created_at'];
	}

	/**
	 * Oldest first, then name, then item, then the first step.
	 *
	 * @param array $a Row.
	 * @param array $b Row.
	 * @return int
	 */
	public static function compare( $a, $b ) {
		$c = strcmp( (string) $a['since'], (string) $b['since'] );
		if ( 0 !== $c ) {
			return $c;
		}
		$c = strcasecmp( (string) $a['name'], (string) $b['name'] );
		if ( 0 !== $c ) {
			return $c;
		}
		$c = strcmp( (string) $a['key'], (string) $b['key'] );
		return 0 !== $c ? $c : strcmp( implode( ',', $a['steps'] ), implode( ',', $b['steps'] ) );
	}

	/**
	 * Overview numbers.
	 *
	 * @param array<int, string> $learners      id => name.
	 * @param array[]            $items         items() result.
	 * @param string[]           $activity_keys Activity keys of the chapter.
	 * @param string[]           $stage_keys    Stage keys of the chapter.
	 * @return array
	 */
	public static function overview( $learners, $items, $activity_keys, $stage_keys ) {
		$by = array();
		foreach ( $items as $entry ) {
			$by[ $entry['user_id'] ][ $entry['key'] ] = $entry['item'];
		}
		$submitted_acts = 0;
		$all_acts       = 0;
		$all_stages     = 0;
		$proj_sent      = 0;
		$started        = 0;
		foreach ( array_keys( (array) $learners ) as $uid ) {
			$mine = isset( $by[ $uid ] ) ? $by[ $uid ] : array();
			// "Started": at least one item sent or with saved work (an opened, empty item does not count).
			foreach ( $mine as $item ) {
				if ( ItemRules::STATUS_DRAFT !== (string) $item['status'] || ! empty( $item['has_saved'] ) ) {
					$started++;
					break;
				}
			}
			$acts = 0;
			foreach ( $activity_keys as $key ) {
				$status = isset( $mine[ $key ] ) ? (string) $mine[ $key ]['status'] : '';
				if ( '' !== $status && ItemRules::STATUS_DRAFT !== $status ) {
					$submitted_acts++;
				}
				$acts += ItemRules::STATUS_VERIFIED === $status ? 1 : 0;
			}
			if ( $activity_keys && count( $activity_keys ) === $acts ) {
				$all_acts++;
			}
			$sent  = 0;
			$verif = 0;
			foreach ( $stage_keys as $key ) {
				$status = isset( $mine[ $key ] ) ? (string) $mine[ $key ]['status'] : '';
				$sent  += ( '' !== $status && ItemRules::STATUS_DRAFT !== $status ) ? 1 : 0;
				$verif += ItemRules::STATUS_VERIFIED === $status ? 1 : 0;
			}
			if ( $stage_keys && count( $stage_keys ) === $sent ) {
				$proj_sent++;
			}
			if ( $stage_keys && count( $stage_keys ) === $verif ) {
				$all_stages++;
			}
		}
		$queue  = self::queue( $items );
		$counts = array();
		foreach ( $queue as $tab => $list ) {
			$n = 0;
			foreach ( $list as $row ) {
				$n += StepRules::TAB_READY === $tab ? 1 : $row['count'];
			}
			$counts[ $tab ] = $n;
		}
		$learner_count = count( (array) $learners );
		return array(
			'learners'            => $learner_count,
			'started'             => $started,
			'activities_sent'     => $submitted_acts,
			'activities_possible' => $learner_count * count( $activity_keys ),
			'projects_sent'       => $proj_sent,
			'tabs'                => $counts,
			'meeting'             => $all_acts,
			'activities_verified' => $all_acts,
			'projects_verified'   => $all_stages,
			'has_project'         => (bool) $stage_keys,
		);
	}
}
