<?php
/**
 * Plain PHP unit test for the 0.3.1 schema guard (Migrator::work_ready) and the programme
 * rename (Migration007), the 0.3.6 file guard, the 0.4.0 Final Project guard (project_ready) and the 0.5.0 review guard (review_ready) and the 0.6.0 activities guard (activities_v3_ready) and the 0.7.0 workspace guard (workspace_ready). WordPress is replaced by two tiny stand-ins: get_option() and a
 * $wpdb that records queries. No database needed.
 *
 * Run: php tests/Unit/MigratorReadyTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$tq_options = array();

/**
 * @param string $name    Option name.
 * @param mixed  $default Default.
 * @return mixed
 */
function get_option( $name, $default = false ) {
	global $tq_options;
	return array_key_exists( $name, $tq_options ) ? $tq_options[ $name ] : $default;
}

/** Records the prepared queries; query() returns the next queued result. */
final class TQ_Fake_Wpdb {
	public $prefix  = 'wp_';
	public $queries = array();
	public $result  = 1;

	public function prepare( $sql, ...$args ) {
		foreach ( $args as $arg ) {
			$sql = preg_replace( '/%[sd]/', is_int( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'", $sql, 1 );
		}
		return $sql;
	}

	public function query( $sql ) {
		$this->queries[] = $sql;
		return $this->result;
	}
}

$wpdb = new TQ_Fake_Wpdb();

$root = dirname( __DIR__, 2 );
require $root . '/src/Data/Tables.php';
require $root . '/src/Install/Migrations/Migration.php';
require $root . '/src/Install/Migrations/Migration002Seed.php';
require $root . '/src/Install/Migrations/Migration007ProgrammeTitle.php';
require $root . '/src/Install/Migrator.php';

use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Install\Migrations\Migration007ProgrammeTitle;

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

echo '--- Migration list' . PHP_EOL;
tq_check( 'migrations are numbered 1 to 22 without gaps', range( 1, 22 ), array_keys( Migrator::migrations() ) );
tq_check( 'target schema is 22', 22, Migrator::target_version() );
tq_check( 'classroom access needs schema 22', 22, Migrator::CLASS_ACCESS_SCHEMA );
tq_check( 'classrooms need schema 21', 21, Migrator::CLASSROOMS_SCHEMA );
tq_check( 'content version 4 needs schema 20', 20, Migrator::ACTIVITIES_V4_SCHEMA );
tq_check( 'migration 18 is the chapter examination (0.13.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration018Exam', Migrator::migrations()[18] );
tq_check( 'the examination needs schema 18', 18, Migrator::EXAM_SCHEMA );
tq_check( 'migration 19 is the report summaries (0.14.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration019ReportNotes', Migrator::migrations()[19] );
tq_check( 'progress reports need schema 19', 19, Migrator::REPORTS_SCHEMA );
tq_check( 'migration 16 is messages and discussions (0.11.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration016Messages', Migrator::migrations()[16] );
tq_check( 'migration 17 is thinking badges (0.12.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration017Awards', Migrator::migrations()[17] );
tq_check( 'messages and discussions need schema 16', 16, Migrator::COMMS_SCHEMA );
tq_check( 'migration 15 is the live classes (0.10.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration015LiveClasses', Migrator::migrations()[15] );
tq_check( 'live classes need schema 15', 15, Migrator::LIVE_SCHEMA );
tq_check( 'migration 14 is the step reviews (0.9.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration014StepReviews', Migrator::migrations()[14] );
tq_check( 'step reviews need schema 14', 14, Migrator::STEPS_SCHEMA );
tq_check( 'migration 13 is the saved places (0.8.0)', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration013Places', Migrator::migrations()[13] );
tq_check( 'saved places need schema 13', 13, Migrator::PLACES_SCHEMA );
tq_check( 'migration 12 is the learner workspace', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration012Workspace', Migrator::migrations()[12] );
tq_check( 'the learner workspace needs schema 12', 12, Migrator::WORKSPACE_SCHEMA );
tq_check( 'migration 11 is the redesigned activities', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration011ActivitiesV3', Migrator::migrations()[11] );
tq_check( 'the redesigned activities need schema 11', 11, Migrator::ACTIVITIES_V3_SCHEMA );
tq_check( 'migration 10 is teacher reviews', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration010Reviews', Migrator::migrations()[10] );
tq_check( 'teacher reviews need schema 10', 10, Migrator::REVIEW_SCHEMA );
tq_check( 'migration 9 is the Final Project', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration009FinalProject', Migrator::migrations()[9] );
tq_check( 'the Final Project needs schema 9', 9, Migrator::PROJECT_SCHEMA );
tq_check( 'migration 8 is evidence files', 'Tangnest\\ThinkingQuest\\Install\\Migrations\\Migration008EvidenceFiles', Migrator::migrations()[8] );
tq_check( 'evidence files need schema 8', 8, Migrator::FILES_SCHEMA );
tq_check( 'migration 7 is the programme rename', Migration007ProgrammeTitle::class, Migrator::migrations()[7] );
tq_check( 'learner work needs schema 6', 6, Migrator::WORK_SCHEMA );

echo '--- Schema guard' . PHP_EOL;
$cases = array(
	'option missing (fresh install before migrations)' => array( null, false ),
	'schema 0'                                        => array( 0, false ),
	'schema 3 (0.2.4)'                                => array( 3, false ),
	'schema 4 (stopped after migration 4)'            => array( 4, false ),
	'schema 5 (stopped after migration 5)'            => array( 5, false ),
	'schema 6 (work tables ready)'                    => array( 6, true ),
	'schema 7 (0.3.1)'                                => array( 7, true ),
	'stored as the string "6"'                        => array( '6', true ),
	'stored as the string "5"'                        => array( '5', false ),
	'junk value'                                      => array( 'abc', false ),
);
foreach ( $cases as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': work_ready', $case[1], Migrator::work_ready() );
}

echo '--- Evidence file guard (0.3.6)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 6' => array( 6, false ), 'schema 7 (0.3.5)' => array( 7, false ), 'schema 8' => array( 8, true ), 'string "8"' => array( '8', true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': files_ready', $case[1], Migrator::files_ready() );
}

echo '--- Final Project guard (0.4.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 6' => array( 6, false ), 'schema 8 (0.3.7)' => array( 8, false ), 'schema 9' => array( 9, true ), 'string "9"' => array( '9', true ), 'string "8"' => array( '8', false ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': project_ready', $case[1], Migrator::project_ready() );
}
$tq_options = array( Migrator::OPTION => 9 );
tq_check( 'schema 9: files_ready too', true, Migrator::files_ready() );

echo '--- Review guard (0.5.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 6' => array( 6, false ), 'schema 9 (0.4.0)' => array( 9, false ), 'schema 10' => array( 10, true ), 'string "10"' => array( '10', true ), 'string "9"' => array( '9', false ), 'junk value' => array( 'abc', false ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': review_ready', $case[1], Migrator::review_ready() );
}
$tq_options = array( Migrator::OPTION => 10 );
tq_check( 'schema 10: project_ready too', true, Migrator::project_ready() );
tq_check( 'schema 10: work_ready too', true, Migrator::work_ready() );

echo '--- Activities version 3 guard (0.6.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 10 (0.5.1)' => array( 10, false ), 'schema 11' => array( 11, true ), 'string "11"' => array( '11', true ), 'string "10"' => array( '10', false ), 'junk value' => array( 'abc', false ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': activities_v3_ready', $case[1], Migrator::activities_v3_ready() );
}
$tq_options = array( Migrator::OPTION => 11 );
tq_check( 'schema 11: review_ready too', true, Migrator::review_ready() );

echo '--- Workspace guard (0.7.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 11 (0.6.0)' => array( 11, false ), 'schema 12' => array( 12, true ), 'string "12"' => array( '12', true ), 'string "11"' => array( '11', false ), 'junk value' => array( 'abc', false ), 'schema 5 (not ready)' => array( 5, false ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': workspace_ready', $case[1], Migrator::workspace_ready() );
}
$tq_options = array( Migrator::OPTION => 12 );
tq_check( 'schema 12: activities_v3_ready too', true, Migrator::activities_v3_ready() );
tq_check( 'schema 12: review_ready too', true, Migrator::review_ready() );

echo '--- Saved places guard (0.8.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 12 (0.7.1)' => array( 12, false ), 'schema 13' => array( 13, true ), 'string "13"' => array( '13', true ), 'string "12"' => array( '12', false ), 'junk value' => array( 'abc', false ), 'schema 14 (later)' => array( 14, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': places_ready', $case[1], Migrator::places_ready() );
}
$tq_options = array( Migrator::OPTION => 13 );
tq_check( 'schema 13: workspace_ready too', true, Migrator::workspace_ready() );

echo '--- Step reviews guard (0.9.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 13 (0.8.4)' => array( 13, false ), 'schema 14' => array( 14, true ), 'string "14"' => array( '14', true ), 'junk value' => array( 'abc', false ), 'schema 15 (later)' => array( 15, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': steps_ready', $case[1], Migrator::steps_ready() );
}
$tq_options = array( Migrator::OPTION => 14 );
tq_check( 'schema 14: places_ready too', true, Migrator::places_ready() );

echo '--- Live classes guard (0.10.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 14 (0.9.3)' => array( 14, false ), 'schema 15' => array( 15, true ), 'string "15"' => array( '15', true ), 'junk value' => array( 'abc', false ), 'schema 16 (later)' => array( 16, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': live_ready', $case[1], Migrator::live_ready() );
}
$tq_options = array( Migrator::OPTION => 15 );
tq_check( 'schema 15: steps_ready too', true, Migrator::steps_ready() );

echo '--- Messages and discussions guard (0.11.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 15 (0.10.0)' => array( 15, false ), 'schema 16' => array( 16, true ), 'string "16"' => array( '16', true ), 'junk value' => array( 'abc', false ), 'schema 17 (later)' => array( 17, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': comms_ready', $case[1], Migrator::comms_ready() );
}
$tq_options = array( Migrator::OPTION => 16 );
tq_check( 'schema 16: live_ready too', true, Migrator::live_ready() );

echo '--- Thinking badges guard (0.12.0)' . PHP_EOL;
foreach ( array( 'option missing' => array( null, false ), 'schema 16 (0.11.0)' => array( 16, false ), 'schema 17' => array( 17, true ), 'string "17"' => array( '17', true ), 'junk value' => array( 'abc', false ), 'schema 18 (later)' => array( 18, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': badges_ready', $case[1], Migrator::badges_ready() );
}
$tq_options = array( Migrator::OPTION => 17 );
tq_check( 'schema 17: comms_ready too', true, Migrator::comms_ready() );
foreach ( array( 'option missing' => array( null, false ), 'schema 17 (0.12.0)' => array( 17, false ), 'schema 18' => array( 18, true ), 'string "18"' => array( '18', true ), 'junk value' => array( 'abc', false ), 'schema 19 (later)' => array( 19, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': exam_ready', $case[1], Migrator::exam_ready() );
}
$tq_options = array( Migrator::OPTION => 18 );
tq_check( 'schema 18: badges_ready too', true, Migrator::badges_ready() );
foreach ( array( 'option missing' => array( null, false ), 'schema 18 (0.13.0)' => array( 18, false ), 'schema 19' => array( 19, true ), 'string "19"' => array( '19', true ), 'junk value' => array( 'abc', false ), 'schema 20 (later)' => array( 20, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': reports_ready', $case[1], Migrator::reports_ready() );
}
$tq_options = array( Migrator::OPTION => 19 );
tq_check( 'schema 19: exam_ready too', true, Migrator::exam_ready() );
foreach ( array( 'option missing' => array( null, false ), 'schema 20 (0.15.0)' => array( 20, false ), 'schema 21' => array( 21, true ), 'string "21"' => array( '21', true ), 'junk value' => array( 'abc', false ), 'schema 22 (later)' => array( 22, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': classrooms_ready', $case[1], Migrator::classrooms_ready() );
}
$tq_options = array( Migrator::OPTION => 21 );
tq_check( 'schema 21: reports_ready too', true, Migrator::reports_ready() );
foreach ( array( 'option missing' => array( null, false ), 'schema 21 (0.16.0)' => array( 21, false ), 'schema 22' => array( 22, true ), 'string "22"' => array( '22', true ), 'junk value' => array( 'abc', false ), 'schema 23 (later)' => array( 23, true ) ) as $name => $case ) {
	$tq_options = null === $case[0] ? array() : array( Migrator::OPTION => $case[0] );
	tq_check( $name . ': class_access_ready', $case[1], Migrator::class_access_ready() );
}
$tq_options = array( Migrator::OPTION => 22 );
tq_check( 'schema 22: classrooms_ready too', true, Migrator::classrooms_ready() );

echo '--- Migration 7' . PHP_EOL;
$wpdb->queries = array();
( new Migration007ProgrammeTitle() )->up();
$sql = isset( $wpdb->queries[0] ) ? $wpdb->queries[0] : '';
tq_check( 'one query', 1, count( $wpdb->queries ) );
tq_check(
	'renames only the seeded programme while it has the default title',
	"UPDATE wp_tq_programmes SET title = 'Foundation Programme 2027' WHERE slug = 'beginner-programme' AND title = 'Beginner Programme'",
	$sql
);
tq_check( 'slug is not changed', false, (bool) preg_match( '/SET[^W]*slug/', $sql ) );

$wpdb->result = 0; // Already renamed, or renamed by an administrator: nothing to change.
$threw        = false;
try {
	( new Migration007ProgrammeTitle() )->up();
} catch ( \RuntimeException $e ) {
	$threw = true;
}
tq_check( 'running again (0 rows changed) is fine', false, $threw );

$wpdb->result = false; // Database error.
$threw        = false;
try {
	( new Migration007ProgrammeTitle() )->up();
} catch ( \RuntimeException $e ) {
	$threw = true;
}
tq_check( 'a database error stops the migration (retried on the next load)', true, $threw );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
