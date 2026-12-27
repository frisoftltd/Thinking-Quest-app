<?php
/**
 * Plain PHP unit test for ResumeRules (0.7.0 "Continue where I left off"). No WordPress needed.
 *
 * Run: php tests/Unit/ResumeRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/ResumeRules.php';

use Tangnest\ThinkingQuest\Domain\ResumeRules;

$failures = 0;
$checks   = 0;

/**
 * @param string $name     Check name.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
function tq_check( $name, $expected, $actual ) {
	global $failures, $checks;
	$checks++;
	if ( $expected === $actual ) {
		echo 'PASS  ' . $name . PHP_EOL;
		return;
	}
	$failures++;
	echo 'FAIL  ' . $name . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' . PHP_EOL;
}

$keys = array( 'activity-1', 'activity-2', 'activity-3', 'stage-1', 'stage-2', 'stage-3', 'stage-4', 'stage-5', 'stage-6', 'stage-7' );

/**
 * @param array $raw Place.
 * @return array|null
 */
function tq_clean( $raw ) {
	global $keys;
	return ResumeRules::clean( $raw, $keys );
}

echo '--- Accepted places' . PHP_EOL;
tq_check( 'activity with step and field', array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'field' => 'tq-a3-activity-2-reason' ), tq_clean( array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'field' => 'tq-a3-activity-2-reason' ) ) );
tq_check( 'activity step as a number', '2', tq_clean( array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => 2, 'field' => '' ) )['step'] );
tq_check( 'activity without step or field', array( 'kind' => 'activity', 'key' => 'activity-3', 'step' => '', 'field' => '' ), tq_clean( array( 'kind' => 'activity', 'key' => 'activity-3' ) ) );
tq_check( 'stage with field', array( 'kind' => 'stage', 'key' => 'stage-4', 'step' => '', 'field' => 'tq-stage-4-text' ), tq_clean( array( 'kind' => 'stage', 'key' => 'stage-4', 'step' => '', 'field' => 'tq-stage-4-text' ) ) );
foreach ( array( 'home', 'vault', 'activities', 'project' ) as $kind ) {
	tq_check( $kind . ' with no key', array( 'kind' => $kind, 'key' => '', 'step' => '', 'field' => '' ), tq_clean( array( 'kind' => $kind, 'key' => '', 'step' => '', 'field' => '' ) ) );
}
tq_check( 'step 20 (highest)', '20', tq_clean( array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '20' ) )['step'] );
tq_check( 'field of 64 characters', 64, strlen( tq_clean( array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => 'a' . str_repeat( 'b', 63 ) ) )['field'] ) );

echo '--- Refused places' . PHP_EOL;
$refused = array(
	'not an array'                          => 'activity-1',
	'null'                                  => null,
	'empty array'                           => array(),
	'unknown kind'                          => array( 'kind' => 'exam' ),
	'kind not a string'                     => array( 'kind' => 1 ),
	'extra field (text)'                    => array( 'kind' => 'activity', 'key' => 'activity-1', 'text' => 'Made-up learner text' ),
	'extra field (draft)'                   => array( 'kind' => 'vault', 'draft' => array() ),
	'activity key not in the learner items' => array( 'kind' => 'activity', 'key' => 'activity-9' ),
	'activity key of a stage'               => array( 'kind' => 'activity', 'key' => 'stage-1' ),
	'stage key of an activity'              => array( 'kind' => 'stage', 'key' => 'activity-1' ),
	'activity key with a newline'           => array( 'kind' => 'activity', 'key' => "activity-1\n" ),
	'activity without key'                  => array( 'kind' => 'activity' ),
	'vault with a key'                      => array( 'kind' => 'vault', 'key' => 'activity-1' ),
	'project with a key'                    => array( 'kind' => 'project', 'key' => 'stage-1' ),
	'step 21'                               => array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '21' ),
	'step -1'                               => array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '-1' ),
	'step 1.5'                              => array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => '1.5' ),
	'step with a newline'                   => array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => "1\n" ),
	'step as an array'                      => array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => array( 1 ) ),
	'step as a float'                       => array( 'kind' => 'activity', 'key' => 'activity-1', 'step' => 1.0 ),
	'step on a stage'                       => array( 'kind' => 'stage', 'key' => 'stage-1', 'step' => '1' ),
	'step on the vault'                     => array( 'kind' => 'vault', 'step' => '1' ),
	'field on the vault'                    => array( 'kind' => 'vault', 'field' => 'tq-x' ),
	'field starting with a digit'           => array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => '1abc' ),
	'field with a space'                    => array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => 'tq a' ),
	'field with a newline'                  => array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => "tq-a\n" ),
	'field with HTML'                       => array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => '<b>x' ),
	'field of 65 characters'                => array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => 'a' . str_repeat( 'b', 64 ) ),
	'field as a number'                     => array( 'kind' => 'activity', 'key' => 'activity-1', 'field' => 5 ),
	'key as a number'                       => array( 'kind' => 'activity', 'key' => 1 ),
);
foreach ( $refused as $name => $raw ) {
	tq_check( 'refused: ' . $name, null, tq_clean( $raw ) );
}

echo '--- Stored row' . PHP_EOL;
tq_check( 'no row', null, ResumeRules::from_row( null ) );
tq_check( 'empty kind (never saved)', null, ResumeRules::from_row( array( 'resume_kind' => null ) ) );
tq_check(
	'activity row with version',
	array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'field' => 'tq-x', 'version' => 13 ),
	ResumeRules::from_row( array( 'resume_kind' => 'activity', 'resume_key' => 'activity-2', 'resume_step' => '1', 'resume_field' => 'tq-x', 'resume_content_version_id' => '13' ) )
);
tq_check( 'vault row (NULL key/step/field)', array( 'kind' => 'vault', 'key' => '', 'step' => '', 'field' => '', 'version' => 0 ), ResumeRules::from_row( array( 'resume_kind' => 'vault', 'resume_key' => null, 'resume_step' => null, 'resume_field' => null, 'resume_content_version_id' => null ) ) );
tq_check( 'a row changed by hand to a bad value is ignored', null, ResumeRules::from_row( array( 'resume_kind' => 'activity', 'resume_key' => 'activity-1', 'resume_step' => '99' ) ) );
tq_check( 'kinds', array( 'home', 'vault', 'activities', 'project', 'activity', 'stage' ), ResumeRules::kinds() );

echo '--- turn (0.8.0: Activity 2 prediction page and trial tab)' . PHP_EOL;
$p0 = array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '0', 'field' => '' );
$p1 = array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'field' => '' );
tq_check( 'clean() accepts prediction', 'activity', tq_clean( array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '0', 'prediction' => 2 ) )['kind'] );
tq_check( 'clean() accepts trial', 'activity', tq_clean( array( 'kind' => 'activity', 'key' => 'activity-2', 'step' => '1', 'trial' => 3 ) )['kind'] );
tq_check( 'clean() still refuses other names', null, tq_clean( array( 'kind' => 'activity', 'key' => 'activity-2', 'page' => 1 ) ) );
tq_check( 'nothing sent', array( 'prediction' => 0, 'trial' => 0 ), ResumeRules::turn( array( 'kind' => 'activity' ), $p0, 3 ) );
tq_check( 'nulls count as not sent', array( 'prediction' => 0, 'trial' => 0 ), ResumeRules::turn( array( 'prediction' => null, 'trial' => null ), $p0, 3 ) );
tq_check( 'prediction 2 on step 0', array( 'prediction' => 2, 'trial' => 0 ), ResumeRules::turn( array( 'prediction' => 2 ), $p0, 3 ) );
tq_check( 'prediction as numeric string', array( 'prediction' => 3, 'trial' => 0 ), ResumeRules::turn( array( 'prediction' => '3' ), $p0, 3 ) );
tq_check( 'prediction above the number of trials', null, ResumeRules::turn( array( 'prediction' => 4 ), $p0, 3 ) );
tq_check( 'prediction 0', null, ResumeRules::turn( array( 'prediction' => 0 ), $p0, 3 ) );
tq_check( 'prediction on step 1', null, ResumeRules::turn( array( 'prediction' => 1 ), $p1, 3 ) );
tq_check( 'trial 4 (Compare tab) on step 1', array( 'prediction' => 0, 'trial' => 4 ), ResumeRules::turn( array( 'trial' => 4 ), $p1, 3 ) );
tq_check( 'trial 5 refused', null, ResumeRules::turn( array( 'trial' => 5 ), $p1, 3 ) );
tq_check( 'trial on step 0', null, ResumeRules::turn( array( 'trial' => 1 ), $p0, 3 ) );
tq_check( 'both sent', null, ResumeRules::turn( array( 'prediction' => 1, 'trial' => 1 ), $p0, 3 ) );
tq_check( 'float refused', null, ResumeRules::turn( array( 'prediction' => 1.5 ), $p0, 3 ) );
tq_check( 'text refused', null, ResumeRules::turn( array( 'prediction' => 'two' ), $p0, 3 ) );
tq_check( 'no trials in this activity', null, ResumeRules::turn( array( 'prediction' => 1 ), $p0, 0 ) );
tq_check( 'stage place', null, ResumeRules::turn( array( 'prediction' => 1 ), array( 'kind' => 'stage', 'key' => 'stage-1', 'step' => '', 'field' => '' ), 3 ) );
tq_check( 'vault place', null, ResumeRules::turn( array( 'trial' => 1 ), array( 'kind' => 'vault', 'key' => '', 'step' => '', 'field' => '' ), 3 ) );
tq_check( 'not an array', null, ResumeRules::turn( 'x', $p0, 3 ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
