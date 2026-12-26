<?php
/**
 * 0.7.0: strict check of an uploaded private chapter file (content format 1.x), as plain PHP
 * for unit tests.
 *
 * The file holds the activities, the project, the badges and the examination with its answer
 * keys, marking criteria, model answers and teacher probes. Nothing in it is ever shown to a
 * learner in 0.7.0. The check refuses anything it does not know: unknown fields, wrong counts,
 * wrong marks, answer numbers outside the options, links to ids that do not exist, HTML and
 * control characters.
 *
 * Errors name a location (for example "exam.slots[4].variants[2].a") and a rule. They never
 * contain a value from the file, and never the name of an unknown field, so an error message
 * cannot show an answer.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PrivateContentValidator {

	/** Largest file accepted, in bytes. The chapter 1 file is about 43 KB. */
	const MAX_BYTES = 262144;

	/** Deepest nesting accepted by the JSON decoder. */
	const MAX_DEPTH = 32;

	/** Longest single text accepted. */
	const MAX_TEXT = 1000;

	/** Most errors reported at once. */
	const MAX_ERRORS = 20;

	/** The pass mark this version accepts. */
	const THRESHOLD = 70;

	/** Marks of a written answer. */
	const WRITTEN_POINTS = 15;

	/** Kinds of question: kind => needs options and an answer number. */
	const KINDS = array(
		'mc'         => true,
		'prediction' => true,
		'debug'      => true,
		'writing'    => false,
	);

	/** @var string[] */
	private $errors = array();

	/** @var array<string, string> Choice id => group id, for links and gaps. */
	private $choice_ids = array();

	/** @var string[] */
	private $stage_ids = array();

	/**
	 * Reads the raw bytes. Returns the decoded array, or an error list.
	 *
	 * @param string $bytes File contents.
	 * @return array{data: array|null, errors: string[]}
	 */
	public static function decode( $bytes ) {
		if ( ! is_string( $bytes ) || '' === $bytes ) {
			return array( 'data' => null, 'errors' => array( __( 'The file is empty.', 'tangnest-thinking-quest' ) ) );
		}
		if ( strlen( $bytes ) > self::MAX_BYTES ) {
			return array( 'data' => null, 'errors' => array( __( 'The file is larger than 256 KB.', 'tangnest-thinking-quest' ) ) );
		}
		if ( 0 === strpos( $bytes, "\xEF\xBB\xBF" ) ) {
			$bytes = substr( $bytes, 3 ); // A UTF-8 byte order mark is allowed.
		}
		if ( ! preg_match( '//u', $bytes ) ) {
			return array( 'data' => null, 'errors' => array( __( 'The file is not valid UTF-8 text.', 'tangnest-thinking-quest' ) ) );
		}
		$data = json_decode( $bytes, true, self::MAX_DEPTH );
		if ( JSON_ERROR_NONE !== json_last_error() ) {
			/* translators: %s: the JSON decoder's own error text (it never contains the file's text). */
			return array( 'data' => null, 'errors' => array( sprintf( __( 'The file is not valid JSON: %s.', 'tangnest-thinking-quest' ), json_last_error_msg() ) ) );
		}
		if ( ! is_array( $data ) || array_values( $data ) === $data ) {
			return array( 'data' => null, 'errors' => array( __( 'The file must contain one JSON object.', 'tangnest-thinking-quest' ) ) );
		}
		return array( 'data' => $data, 'errors' => array() );
	}

	/**
	 * Checks the decoded file for the chosen chapter.
	 *
	 * @param array $data    Decoded file.
	 * @param int   $chapter Chapter number the administrator chose.
	 * @return array{ok: bool, errors: string[], summary: array<string, mixed>}
	 */
	public function validate( $data, $chapter ) {
		$this->errors     = array();
		$this->choice_ids = array();
		$this->stage_ids  = array();

		if ( ! is_array( $data ) ) {
			$this->fail( '$', __( 'must be an object', 'tangnest-thinking-quest' ) );
			return $this->result( array() );
		}
		$this->keys( $data, '$', array( 'version', 'chapter', 'name', 'visibility', 'sources', 'activities', 'project', 'badges', 'exam' ), array( 'version', 'chapter', 'name', 'activities', 'project', 'badges', 'exam' ) );

		if ( isset( $data['version'] ) && ( ! is_string( $data['version'] ) || ! preg_match( '/^[1-9][0-9]?\.[0-9]{1,3}(\.[0-9]{1,3})?$/D', $data['version'] ) || 0 !== strpos( $data['version'], '1.' ) ) ) {
			$this->fail( 'version', __( 'must be a format 1 version such as 1.0', 'tangnest-thinking-quest' ) );
		}
		if ( isset( $data['chapter'] ) && ( ! is_int( $data['chapter'] ) || (int) $chapter !== $data['chapter'] ) ) {
			$this->fail( 'chapter', __( 'must be the number of the chapter chosen on this page', 'tangnest-thinking-quest' ) );
		}
		if ( isset( $data['name'] ) ) {
			$this->text( $data['name'], 'name', 80 );
		}
		if ( isset( $data['visibility'] ) ) {
			$this->text( $data['visibility'], 'visibility', 300 );
		}
		if ( isset( $data['sources'] ) ) {
			$this->texts( $data['sources'], 'sources', 0, 20, 200 );
		}

		$summary = array();
		if ( isset( $data['project'] ) ) {
			$summary = array_merge( $summary, $this->project( $data['project'] ) );
		}
		if ( isset( $data['activities'] ) ) {
			$summary['activities'] = $this->activities( $data['activities'] );
		}
		if ( isset( $data['badges'] ) ) {
			$summary['badges'] = $this->badges( $data['badges'] );
		}
		if ( isset( $data['exam'] ) ) {
			$summary = array_merge( $summary, $this->exam( $data['exam'] ) );
		}
		return $this->result( $summary );
	}

	/**
	 * @param array<string, mixed> $summary Counts.
	 * @return array{ok: bool, errors: string[], summary: array<string, mixed>}
	 */
	private function result( $summary ) {
		return array(
			'ok'      => ! $this->errors,
			'errors'  => array_slice( $this->errors, 0, self::MAX_ERRORS ),
			'summary' => $this->errors ? array() : $summary,
		);
	}

	/* ---------------- Activities ---------------- */

	/**
	 * @param mixed $list Activities.
	 * @return int
	 */
	private function activities( $list ) {
		if ( ! $this->is_list( $list ) || 3 !== count( $list ) ) {
			$this->fail( 'activities', __( 'must be a list of 3 activities', 'tangnest-thinking-quest' ) );
			return 0;
		}
		foreach ( $list as $i => $activity ) {
			$at = 'activities[' . ( $i + 1 ) . ']';
			if ( ! $this->is_object( $activity ) ) {
				$this->fail( $at, __( 'must be an object', 'tangnest-thinking-quest' ) );
				continue;
			}
			$this->keys( $activity, $at, array( 'id', 'title', 'goal', 'steps', 'predict', 'observe', 'program', 'apply', 'review', 'followUps', 'practice', 'trials', 'resetBetweenBlocks' ), array( 'id', 'title', 'goal', 'steps' ) );
			if ( isset( $activity['id'] ) && 'a' . ( $i + 1 ) !== $activity['id'] ) {
				$this->fail( $at . '.id', __( 'must be a1, a2, a3 in order', 'tangnest-thinking-quest' ) );
			}
			foreach ( array( 'title' => 120, 'goal' => 500, 'predict' => 500, 'observe' => 500, 'apply' => 500 ) as $name => $max ) {
				if ( isset( $activity[ $name ] ) ) {
					$this->text( $activity[ $name ], $at . '.' . $name, $max );
				}
			}
			if ( isset( $activity['steps'] ) ) {
				$this->texts( $activity['steps'], $at . '.steps', 3, 3, 120 );
			}
			foreach ( array( 'program', 'practice', 'trials' ) as $name ) {
				if ( isset( $activity[ $name ] ) ) {
					$this->texts( $activity[ $name ], $at . '.' . $name, 1, 10, 200 );
				}
			}
			foreach ( array( 'review', 'followUps' ) as $name ) {
				if ( isset( $activity[ $name ] ) ) {
					$this->pairs( $activity[ $name ], $at . '.' . $name );
				}
			}
			if ( isset( $activity['resetBetweenBlocks'] ) && ! is_bool( $activity['resetBetweenBlocks'] ) ) {
				$this->fail( $at . '.resetBetweenBlocks', __( 'must be true or false', 'tangnest-thinking-quest' ) );
			}
		}
		return count( $list );
	}

	/**
	 * A list of [text, text] pairs (teacher review lines and follow-up questions).
	 *
	 * @param mixed  $list List.
	 * @param string $at   Location.
	 */
	private function pairs( $list, $at ) {
		if ( ! $this->is_list( $list ) || count( $list ) > 10 ) {
			$this->fail( $at, __( 'must be a list of at most 10 pairs', 'tangnest-thinking-quest' ) );
			return;
		}
		foreach ( $list as $i => $pair ) {
			$this->texts( $pair, $at . '[' . ( $i + 1 ) . ']', 2, 2, 500 );
		}
	}

	/* ---------------- Project ---------------- */

	/**
	 * @param mixed $project Project.
	 * @return array<string, int>
	 */
	private function project( $project ) {
		$out = array();
		if ( ! $this->is_object( $project ) ) {
			$this->fail( 'project', __( 'must be an object', 'tangnest-thinking-quest' ) );
			return $out;
		}
		$this->keys( $project, 'project', array( 'stages', 'goal', 'knowledge', 'grid', 'proofList', 'observations', 'links', 'gaps', 'followUpRules' ), array( 'stages', 'goal', 'knowledge', 'grid' ) );

		if ( isset( $project['stages'] ) ) {
			$out['stages'] = $this->stages( $project['stages'] );
		}
		if ( isset( $project['goal'] ) ) {
			$out['goal_groups'] = $this->groups( $project['goal'], 'project.goal', true );
		}
		if ( isset( $project['knowledge'] ) ) {
			$out['knowledge_groups'] = $this->groups( $project['knowledge'], 'project.knowledge', false );
		}
		if ( isset( $project['grid'] ) ) {
			$out['castles'] = $this->grid( $project['grid'] );
		}
		if ( isset( $project['proofList'] ) ) {
			$this->texts( $project['proofList'], 'project.proofList', 1, 20, 300 );
		}
		if ( isset( $project['observations'] ) ) {
			$this->texts( $project['observations'], 'project.observations', 1, 30, 300 );
		}
		foreach ( array( 'links', 'gaps' ) as $name ) {
			if ( isset( $project[ $name ] ) ) {
				$this->links( $project[ $name ], 'project.' . $name );
			}
		}
		if ( isset( $project['followUpRules'] ) ) {
			$this->rules( $project['followUpRules'] );
		}
		$out['choices'] = count( $this->choice_ids );
		return $out;
	}

	/**
	 * @param mixed $list Stages.
	 * @return int
	 */
	private function stages( $list ) {
		if ( ! $this->is_list( $list ) || 7 !== count( $list ) ) {
			$this->fail( 'project.stages', __( 'must be a list of 7 stages', 'tangnest-thinking-quest' ) );
			return 0;
		}
		foreach ( $list as $i => $stage ) {
			$at = 'project.stages[' . ( $i + 1 ) . ']';
			if ( ! $this->is_object( $stage ) ) {
				$this->fail( $at, __( 'must be an object', 'tangnest-thinking-quest' ) );
				continue;
			}
			$this->keys( $stage, $at, array( 'id', 'title', 'skill', 'guidance' ), array( 'id', 'title' ) );
			if ( isset( $stage['id'] ) && 'p' . ( $i + 1 ) !== $stage['id'] ) {
				$this->fail( $at . '.id', __( 'must be p1 to p7 in order', 'tangnest-thinking-quest' ) );
			} else {
				$this->stage_ids[] = 'p' . ( $i + 1 );
			}
			if ( isset( $stage['title'] ) ) {
				$this->text( $stage['title'], $at . '.title', 120 );
			}
			if ( isset( $stage['skill'] ) ) {
				$this->text( $stage['skill'], $at . '.skill', 120 );
			}
			if ( isset( $stage['guidance'] ) ) {
				$this->texts( $stage['guidance'], $at . '.guidance', 1, 5, 500 );
			}
		}
		return count( $list );
	}

	/**
	 * Goal or knowledge groups: id, label, prompt, placeholder, colour and choices.
	 *
	 * @param mixed  $list       Groups.
	 * @param string $at         Location.
	 * @param bool   $with_probe Goal choices may have a teacher probe and a castle count.
	 * @return int
	 */
	private function groups( $list, $at, $with_probe ) {
		if ( ! $this->is_list( $list ) || count( $list ) < 1 || count( $list ) > 6 ) {
			$this->fail( $at, __( 'must be a list of 1 to 6 groups', 'tangnest-thinking-quest' ) );
			return 0;
		}
		$group_ids = array();
		foreach ( $list as $i => $group ) {
			$g_at = $at . '[' . ( $i + 1 ) . ']';
			if ( ! $this->is_object( $group ) ) {
				$this->fail( $g_at, __( 'must be an object', 'tangnest-thinking-quest' ) );
				continue;
			}
			$this->keys( $group, $g_at, array( 'id', 'label', 'prompt', 'placeholder', 'color', 'choices' ), array( 'id', 'label', 'choices' ) );
			$id = isset( $group['id'] ) ? $group['id'] : null;
			if ( ! is_string( $id ) || ! preg_match( '/^[a-z][a-z0-9]{0,19}$/D', $id ) || in_array( $id, $group_ids, true ) ) {
				$this->fail( $g_at . '.id', __( 'must be a short lower-case id, used once', 'tangnest-thinking-quest' ) );
				continue;
			}
			$group_ids[] = $id;
			foreach ( array( 'label' => 120, 'prompt' => 300, 'placeholder' => 300 ) as $name => $max ) {
				if ( isset( $group[ $name ] ) ) {
					$this->text( $group[ $name ], $g_at . '.' . $name, $max );
				}
			}
			if ( isset( $group['color'] ) && ( ! is_string( $group['color'] ) || ! preg_match( '/^[a-z]{3,12}$/D', $group['color'] ) ) ) {
				$this->fail( $g_at . '.color', __( 'must be a colour name in lower case', 'tangnest-thinking-quest' ) );
			}
			$choices = isset( $group['choices'] ) ? $group['choices'] : null;
			if ( ! $this->is_list( $choices ) || count( $choices ) < 1 || count( $choices ) > 20 ) {
				$this->fail( $g_at . '.choices', __( 'must be a list of 1 to 20 choices', 'tangnest-thinking-quest' ) );
				continue;
			}
			$allowed = $with_probe ? array( 'id', 'text', 'probe', 'castles' ) : array( 'id', 'text' );
			foreach ( $choices as $c => $choice ) {
				$c_at = $g_at . '.choices[' . ( $c + 1 ) . ']';
				if ( ! $this->is_object( $choice ) ) {
					$this->fail( $c_at, __( 'must be an object', 'tangnest-thinking-quest' ) );
					continue;
				}
				$this->keys( $choice, $c_at, $allowed, array( 'id', 'text' ) );
				if ( ! isset( $choice['id'] ) || $id . '.' . ( $c + 1 ) !== $choice['id'] ) {
					$this->fail( $c_at . '.id', __( 'must be the group id, a dot and the choice number, in order', 'tangnest-thinking-quest' ) );
				} else {
					$this->choice_ids[ $choice['id'] ] = $id;
				}
				if ( isset( $choice['text'] ) ) {
					$this->text( $choice['text'], $c_at . '.text', 300 );
				}
				if ( isset( $choice['probe'] ) ) {
					$this->text( $choice['probe'], $c_at . '.probe', 500 );
				}
				if ( isset( $choice['castles'] ) && ( ! is_int( $choice['castles'] ) || $choice['castles'] < 1 || $choice['castles'] > 5 ) ) {
					$this->fail( $c_at . '.castles', __( 'must be a whole number from 1 to 5', 'tangnest-thinking-quest' ) );
				}
			}
		}
		return count( $list );
	}

	/**
	 * @param mixed $grid Grid.
	 * @return int Number of castles.
	 */
	private function grid( $grid ) {
		if ( ! $this->is_object( $grid ) ) {
			$this->fail( 'project.grid', __( 'must be an object', 'tangnest-thinking-quest' ) );
			return 0;
		}
		$this->keys( $grid, 'project.grid', array( 'sideMm', 'cellMm', 'start', 'svgSide', 'castleDrawingCoordinates', 'coordinatesNote' ), array( 'sideMm', 'cellMm', 'start', 'svgSide', 'castleDrawingCoordinates' ) );
		$side = isset( $grid['sideMm'] ) ? $grid['sideMm'] : null;
		$cell = isset( $grid['cellMm'] ) ? $grid['cellMm'] : null;
		$svg  = isset( $grid['svgSide'] ) ? $grid['svgSide'] : null;
		if ( ! is_int( $side ) || $side < 100 || $side > 10000 ) {
			$this->fail( 'project.grid.sideMm', __( 'must be a whole number from 100 to 10000', 'tangnest-thinking-quest' ) );
		}
		if ( ! is_int( $cell ) || $cell < 10 || ! is_int( $side ) || 0 !== $side % $cell ) {
			$this->fail( 'project.grid.cellMm', __( 'must be a whole number that divides the side', 'tangnest-thinking-quest' ) );
		}
		if ( ! is_int( $svg ) || $svg < 100 || $svg > 2000 ) {
			$this->fail( 'project.grid.svgSide', __( 'must be a whole number from 100 to 2000', 'tangnest-thinking-quest' ) );
		}
		$start = isset( $grid['start'] ) ? $grid['start'] : null;
		if ( ! $this->is_list( $start ) || 2 !== count( $start ) || ! is_int( $start[0] ) || ! is_int( $start[1] ) || ! is_int( $svg ) || $start[0] < 0 || $start[1] < 0 || $start[0] > $svg || $start[1] > $svg ) {
			$this->fail( 'project.grid.start', __( 'must be two whole numbers inside the drawing', 'tangnest-thinking-quest' ) );
		}
		if ( isset( $grid['coordinatesNote'] ) ) {
			$this->text( $grid['coordinatesNote'], 'project.grid.coordinatesNote', 500 );
		}
		$castles = isset( $grid['castleDrawingCoordinates'] ) ? $grid['castleDrawingCoordinates'] : null;
		if ( ! $this->is_object( $castles ) || count( $castles ) < 1 || count( $castles ) > 10 ) {
			$this->fail( 'project.grid.castleDrawingCoordinates', __( 'must be an object with 1 to 10 castles', 'tangnest-thinking-quest' ) );
			return 0;
		}
		$n = 0;
		foreach ( $castles as $letter => $castle ) {
			++$n;
			$at = 'project.grid.castleDrawingCoordinates[' . $n . ']';
			if ( ! is_string( $letter ) || ! preg_match( '/^[A-Z]$/D', $letter ) ) {
				$this->fail( $at, __( 'must be named by one capital letter', 'tangnest-thinking-quest' ) );
				continue;
			}
			if ( ! $this->is_list( $castle ) || 4 !== count( $castle ) || ! is_string( $castle[0] ) || ! is_int( $castle[1] ) || ! is_int( $castle[2] ) || ! is_int( $castle[3] ) ) {
				$this->fail( $at, __( 'must be a label and three whole numbers', 'tangnest-thinking-quest' ) );
				continue;
			}
			$this->text( $castle[0], $at . '[1]', 60 );
			if ( is_int( $svg ) && ( $castle[1] < 0 || $castle[2] < 0 || $castle[3] < 1 || $castle[1] > $svg || $castle[2] > $svg || $castle[3] > $svg ) ) {
				$this->fail( $at, __( 'must lie inside the drawing', 'tangnest-thinking-quest' ) );
			}
		}
		return $n;
	}

	/**
	 * Links and gaps: choice id => list of choice ids, all of them existing choices.
	 *
	 * @param mixed  $map Map.
	 * @param string $at  Location.
	 */
	private function links( $map, $at ) {
		if ( ! $this->is_object( $map ) || count( $map ) > 50 ) {
			$this->fail( $at, __( 'must be an object with at most 50 entries', 'tangnest-thinking-quest' ) );
			return;
		}
		$n = 0;
		foreach ( $map as $from => $targets ) {
			++$n;
			$e_at = $at . '[' . $n . ']';
			if ( ! is_string( $from ) || ! isset( $this->choice_ids[ $from ] ) ) {
				$this->fail( $e_at, __( 'must start from an existing choice id', 'tangnest-thinking-quest' ) );
				continue;
			}
			if ( ! $this->is_list( $targets ) || count( $targets ) < 1 || count( $targets ) > 20 ) {
				$this->fail( $e_at, __( 'must be a list of 1 to 20 choice ids', 'tangnest-thinking-quest' ) );
				continue;
			}
			foreach ( $targets as $t => $target ) {
				if ( ! is_string( $target ) || ! isset( $this->choice_ids[ $target ] ) || $this->choice_ids[ $target ] === $this->choice_ids[ $from ] ) {
					$this->fail( $e_at . '[' . ( $t + 1 ) . ']', __( 'must be an existing choice id of another group', 'tangnest-thinking-quest' ) );
				}
			}
		}
	}

	/**
	 * @param mixed $list Follow-up rules.
	 */
	private function rules( $list ) {
		if ( ! $this->is_list( $list ) || count( $list ) > 20 ) {
			$this->fail( 'project.followUpRules', __( 'must be a list of at most 20 rules', 'tangnest-thinking-quest' ) );
			return;
		}
		foreach ( $list as $i => $rule ) {
			$at = 'project.followUpRules[' . ( $i + 1 ) . ']';
			if ( ! $this->is_object( $rule ) ) {
				$this->fail( $at, __( 'must be an object', 'tangnest-thinking-quest' ) );
				continue;
			}
			$this->keys( $rule, $at, array( 'when', 'ask', 'priority' ), array( 'when', 'ask', 'priority' ) );
			if ( isset( $rule['when'] ) ) {
				$this->text( $rule['when'], $at . '.when', 200 );
			}
			if ( isset( $rule['ask'] ) ) {
				$this->text( $rule['ask'], $at . '.ask', 500 );
			}
			if ( isset( $rule['priority'] ) && ( ! is_int( $rule['priority'] ) || $rule['priority'] < 1 || $rule['priority'] > 9 ) ) {
				$this->fail( $at . '.priority', __( 'must be a whole number from 1 to 9', 'tangnest-thinking-quest' ) );
			}
		}
	}

	/* ---------------- Badges ---------------- */

	/**
	 * @param mixed $list Badges.
	 * @return int
	 */
	private function badges( $list ) {
		if ( ! $this->is_list( $list ) || count( $list ) < 1 || count( $list ) > 10 ) {
			$this->fail( 'badges', __( 'must be a list of 1 to 10 badges', 'tangnest-thinking-quest' ) );
			return 0;
		}
		foreach ( $list as $i => $badge ) {
			$at = 'badges[' . ( $i + 1 ) . ']';
			if ( ! $this->is_object( $badge ) ) {
				$this->fail( $at, __( 'must be an object', 'tangnest-thinking-quest' ) );
				continue;
			}
			$this->keys( $badge, $at, array( 'label', 'primary', 'checks', 'eligibleLevels' ), array( 'label', 'primary', 'checks', 'eligibleLevels' ) );
			if ( isset( $badge['label'] ) ) {
				$this->text( $badge['label'], $at . '.label', 120 );
			}
			if ( isset( $badge['primary'] ) && ( ! is_string( $badge['primary'] ) || ! in_array( $badge['primary'], $this->stage_ids, true ) ) ) {
				$this->fail( $at . '.primary', __( 'must be the id of a project stage', 'tangnest-thinking-quest' ) );
			}
			if ( isset( $badge['checks'] ) ) {
				$this->texts( $badge['checks'], $at . '.checks', 1, 10, 300 );
			}
			if ( isset( $badge['eligibleLevels'] ) ) {
				$this->texts( $badge['eligibleLevels'], $at . '.eligibleLevels', 1, 5, 80 );
			}
		}
		return count( $list );
	}

	/* ---------------- Examination ---------------- */

	/**
	 * @param mixed $exam Examination.
	 * @return array<string, int>
	 */
	private function exam( $exam ) {
		$out = array();
		if ( ! $this->is_object( $exam ) ) {
			$this->fail( 'exam', __( 'must be an object', 'tangnest-thinking-quest' ) );
			return $out;
		}
		$this->keys( $exam, 'exam', array( 'threshold', 'rotation', 'slots' ), array( 'threshold', 'slots' ) );
		if ( isset( $exam['threshold'] ) && self::THRESHOLD !== $exam['threshold'] ) {
			$this->fail( 'exam.threshold', __( 'must be 70', 'tangnest-thinking-quest' ) );
		}
		if ( isset( $exam['rotation'] ) ) {
			$this->text( $exam['rotation'], 'exam.rotation', 200 );
		}
		$slots = isset( $exam['slots'] ) ? $exam['slots'] : null;
		if ( ! $this->is_list( $slots ) || 10 !== count( $slots ) ) {
			$this->fail( 'exam.slots', __( 'must be a list of 10 question slots', 'tangnest-thinking-quest' ) );
			return $out;
		}
		$total   = 0;
		$written = 0;
		$marks_ok = true;
		foreach ( $slots as $i => $slot ) {
			$n  = $i + 1;
			$at = 'exam.slots[' . $n . ']';
			if ( ! $this->is_object( $slot ) ) {
				$this->fail( $at, __( 'must be an object', 'tangnest-thinking-quest' ) );
				$marks_ok = false;
				continue;
			}
			$this->keys( $slot, $at, array( 'id', 'variants' ), array( 'id', 'variants' ) );
			if ( isset( $slot['id'] ) && 'q' . $n !== $slot['id'] ) {
				$this->fail( $at . '.id', __( 'must be q1 to q10 in order', 'tangnest-thinking-quest' ) );
			}
			$variants = isset( $slot['variants'] ) ? $slot['variants'] : null;
			if ( ! $this->is_list( $variants ) || 3 !== count( $variants ) ) {
				$this->fail( $at . '.variants', __( 'must be a list of 3 versions', 'tangnest-thinking-quest' ) );
				$marks_ok = false;
				continue;
			}
			$kind = null;
			$pts  = null;
			foreach ( $variants as $v => $variant ) {
				$v_at = $at . '.variants[' . ( $v + 1 ) . ']';
				$got  = $this->variant( $variant, $v_at, $n );
				if ( ! $got ) {
					$marks_ok = false;
					continue;
				}
				if ( null === $kind ) {
					$kind = $got['kind'];
					$pts  = $got['pts'];
				} elseif ( $kind !== $got['kind'] || $pts !== $got['pts'] ) {
					$this->fail( $v_at, __( 'must have the same kind and marks as the other versions of this slot', 'tangnest-thinking-quest' ) );
					$marks_ok = false;
				}
			}
			if ( null !== $pts ) {
				$total += $pts;
				if ( 'writing' === $kind ) {
					++$written;
				}
			}
		}
		if ( $marks_ok && 100 !== $total ) {
			$this->fail( 'exam.slots', __( 'the marks of the 10 slots must add up to 100', 'tangnest-thinking-quest' ) );
		}
		$out['exam_slots']    = 10;
		$out['exam_variants'] = 30;
		$out['exam_marks']    = $total;
		$out['written']       = $written;
		$out['threshold']     = self::THRESHOLD;
		return $out;
	}

	/**
	 * One version of a question. The answer number, its explanation, the criteria and the model
	 * answer are checked but never named in an error by value.
	 *
	 * @param mixed  $variant Version.
	 * @param string $at      Location.
	 * @param int    $number  Question number (slot).
	 * @return array{kind: string, pts: int}|null
	 */
	private function variant( $variant, $at, $number ) {
		if ( ! $this->is_object( $variant ) ) {
			$this->fail( $at, __( 'must be an object', 'tangnest-thinking-quest' ) );
			return null;
		}
		$kind = isset( $variant['kind'] ) ? $variant['kind'] : null;
		if ( ! is_string( $kind ) || ! array_key_exists( $kind, self::KINDS ) ) {
			$this->fail( $at . '.kind', __( 'must be mc, prediction, debug or writing', 'tangnest-thinking-quest' ) );
			return null;
		}
		$choice = self::KINDS[ $kind ];
		if ( $choice ) {
			$this->keys( $variant, $at, array( 'q', 'kind', 'pts', 'stem', 'options', 'a', 'why', 'blocks' ), array( 'q', 'kind', 'pts', 'stem', 'options', 'a', 'why' ) );
		} else {
			$this->keys( $variant, $at, array( 'q', 'kind', 'pts', 'stem', 'criteria', 'model' ), array( 'q', 'kind', 'pts', 'stem', 'criteria', 'model' ) );
		}
		$ok = true;
		if ( ! isset( $variant['q'] ) || $number !== $variant['q'] ) {
			$this->fail( $at . '.q', __( 'must be the slot number', 'tangnest-thinking-quest' ) );
			$ok = false;
		}
		$pts = isset( $variant['pts'] ) ? $variant['pts'] : null;
		if ( ! is_int( $pts ) || $pts < 1 || $pts > 50 ) {
			$this->fail( $at . '.pts', __( 'must be a whole number of marks', 'tangnest-thinking-quest' ) );
			return null;
		}
		if ( ! $choice && self::WRITTEN_POINTS !== $pts ) {
			$this->fail( $at . '.pts', __( 'a written answer is worth 15 marks', 'tangnest-thinking-quest' ) );
			$ok = false;
		}
		if ( isset( $variant['stem'] ) ) {
			$this->text( $variant['stem'], $at . '.stem', 600 );
		}
		if ( $choice ) {
			$options = isset( $variant['options'] ) ? $variant['options'] : null;
			$count   = $this->is_list( $options ) ? count( $options ) : 0;
			if ( $count < 2 || $count > 6 ) {
				$this->fail( $at . '.options', __( 'must be a list of 2 to 6 options', 'tangnest-thinking-quest' ) );
				$ok = false;
			} else {
				$this->texts( $options, $at . '.options', 2, 6, 300 );
			}
			$a = isset( $variant['a'] ) ? $variant['a'] : null;
			if ( ! is_int( $a ) || $a < 0 || $a >= $count ) {
				$this->fail( $at . '.a', __( 'the correct option number must point to one of the options', 'tangnest-thinking-quest' ) );
				$ok = false;
			}
			if ( isset( $variant['why'] ) ) {
				$this->text( $variant['why'], $at . '.why', 600 );
			}
			if ( isset( $variant['blocks'] ) ) {
				$this->texts( $variant['blocks'], $at . '.blocks', 1, 10, 120 );
			}
		} else {
			if ( isset( $variant['criteria'] ) ) {
				$this->texts( $variant['criteria'], $at . '.criteria', 3, 3, 500 );
			}
			if ( isset( $variant['model'] ) ) {
				$this->text( $variant['model'], $at . '.model', self::MAX_TEXT );
			}
		}
		return $ok ? array( 'kind' => $kind, 'pts' => $pts ) : null;
	}

	/* ---------------- Shared checks ---------------- */

	/**
	 * Unknown fields are refused without naming them (a field name could carry an answer).
	 *
	 * @param array    $object   Object.
	 * @param string   $at       Location.
	 * @param string[] $allowed  Allowed fields.
	 * @param string[] $required Required fields.
	 */
	private function keys( $object, $at, $allowed, $required ) {
		$unknown = false;
		foreach ( array_keys( $object ) as $name ) {
			if ( ! in_array( $name, $allowed, true ) ) {
				$unknown = true;
			}
		}
		if ( $unknown ) {
			$this->fail( $at, __( 'has a field that is not allowed', 'tangnest-thinking-quest' ) );
		}
		foreach ( $required as $name ) {
			if ( ! array_key_exists( $name, $object ) ) {
				/* translators: %s: the name of a field this format requires (from the format, not the file). */
				$this->fail( $at, sprintf( __( 'is missing the field "%s"', 'tangnest-thinking-quest' ), $name ) );
			}
		}
	}

	/**
	 * @param mixed  $value Value.
	 * @param string $at    Location.
	 * @param int    $max   Longest length in characters.
	 */
	private function text( $value, $at, $max ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			$this->fail( $at, __( 'must be text that is not empty', 'tangnest-thinking-quest' ) );
			return;
		}
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
		if ( $length > min( $max, self::MAX_TEXT ) ) {
			/* translators: %d: largest number of characters. */
			$this->fail( $at, sprintf( __( 'is longer than %d characters', 'tangnest-thinking-quest' ), min( $max, self::MAX_TEXT ) ) );
		}
		if ( preg_match( '/<\s*[a-z!\/?]/i', $value ) || false !== strpos( $value, '&#' ) ) {
			$this->fail( $at, __( 'must not contain HTML', 'tangnest-thinking-quest' ) );
		}
		if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value ) ) {
			$this->fail( $at, __( 'must not contain control characters', 'tangnest-thinking-quest' ) );
		}
	}

	/**
	 * @param mixed  $list List of texts.
	 * @param string $at   Location.
	 * @param int    $min  Fewest items.
	 * @param int    $max  Most items.
	 * @param int    $len  Longest text.
	 */
	private function texts( $list, $at, $min, $max, $len ) {
		if ( ! $this->is_list( $list ) || count( $list ) < $min || count( $list ) > $max ) {
			/* translators: 1: fewest items, 2: most items. */
			$this->fail( $at, sprintf( __( 'must be a list of %1$d to %2$d texts', 'tangnest-thinking-quest' ), $min, $max ) );
			return;
		}
		foreach ( $list as $i => $value ) {
			$this->text( $value, $at . '[' . ( $i + 1 ) . ']', $len );
		}
	}

	/**
	 * @param mixed $value Value.
	 * @return bool
	 */
	private function is_list( $value ) {
		return is_array( $value ) && ( array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) );
	}

	/**
	 * @param mixed $value Value.
	 * @return bool
	 */
	private function is_object( $value ) {
		return is_array( $value ) && array() !== $value && ! $this->is_list( $value );
	}

	/**
	 * @param string $at   Location (built from fixed names and numbers, never from file values).
	 * @param string $rule Rule text.
	 */
	private function fail( $at, $rule ) {
		if ( count( $this->errors ) < self::MAX_ERRORS ) {
			$this->errors[] = $at . ': ' . $rule;
		}
	}
}
