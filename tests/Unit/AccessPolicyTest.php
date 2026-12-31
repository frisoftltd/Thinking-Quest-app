<?php
/**
 * Plain PHP unit test for AccessPolicy (0.5.0: teacher review rules added; 0.7.0: workspace rules). No WordPress needed.
 *
 * Run: php tests/Unit/AccessPolicyTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

// The plugin files exit without ABSPATH; define it for the test only.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Access/Subject.php';
require dirname( __DIR__, 2 ) . '/src/Access/AccessPolicy.php';

use Tangnest\ThinkingQuest\Access\AccessPolicy;
use Tangnest\ThinkingQuest\Access\Subject;

$policy   = new AccessPolicy();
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

// Subject( user_id, is_admin, can_view_private, is_enrolled, is_instructor, tutor_available ).
$me    = 10;
$other = 20;

$guest        = new Subject( 0, false, false, false, false, true );
$not_enrolled = new Subject( $me, false, false, false, false, true );
$learner      = new Subject( $me, false, false, true, false, true );
$instructor   = new Subject( $me, false, false, false, true, true );
$unrelated    = new Subject( $me, false, false, false, false, true ); // Instructor of another course: no flags here.
$admin        = new Subject( $me, true, false, false, false, true );
$admin_priv   = new Subject( $me, true, true, false, false, true );
$admin_instr  = new Subject( $me, true, false, false, true, true );
$admin_learn  = new Subject( $me, true, false, true, false, true );
$priv_only    = new Subject( $me, false, true, false, false, true ); // Capability without admin role.
$no_tutor_l   = new Subject( $me, false, false, true, false, false );
$no_tutor_a   = new Subject( $me, true, true, false, false, false );

echo '--- Guest' . PHP_EOL;
tq_check( 'guest: chapter (mapped)', false, $policy->can_view_chapter( $guest, true ) );
tq_check( 'guest: any record', AccessPolicy::DENY, $policy->record_decision( $guest, $other ) );
tq_check( 'guest: mapping', false, $policy->can_manage_mapping( $guest ) );

echo '--- Not enrolled' . PHP_EOL;
tq_check( 'not enrolled: chapter', false, $policy->can_view_chapter( $not_enrolled, true ) );
tq_check( 'not enrolled: own record', AccessPolicy::DENY, $policy->record_decision( $not_enrolled, $me ) );
tq_check( 'not enrolled: other record', AccessPolicy::DENY, $policy->record_decision( $not_enrolled, $other ) );

echo '--- Enrolled learner' . PHP_EOL;
tq_check( 'learner: chapter (mapped)', true, $policy->can_view_chapter( $learner, true ) );
tq_check( 'learner: chapter (unmapped)', false, $policy->can_view_chapter( $learner, false ) );
tq_check( 'learner: own record', AccessPolicy::ALLOW, $policy->record_decision( $learner, $me ) );
tq_check( 'learner: other record', AccessPolicy::DENY, $policy->record_decision( $learner, $other ) );
tq_check( 'learner: mapping', false, $policy->can_manage_mapping( $learner ) );

echo '--- Course instructor' . PHP_EOL;
tq_check( 'instructor: chapter (mapped)', true, $policy->can_view_chapter( $instructor, true ) );
tq_check( 'instructor: chapter (unmapped)', false, $policy->can_view_chapter( $instructor, false ) );
tq_check( 'instructor: learner record in course', AccessPolicy::ALLOW, $policy->record_decision( $instructor, $other ) );
tq_check( 'instructor: mapping', false, $policy->can_manage_mapping( $instructor ) );

echo '--- Unrelated instructor' . PHP_EOL;
tq_check( 'unrelated instructor: chapter', false, $policy->can_view_chapter( $unrelated, true ) );
tq_check( 'unrelated instructor: record', AccessPolicy::DENY, $policy->record_decision( $unrelated, $other ) );

echo '--- Administrator' . PHP_EOL;
tq_check( 'admin: chapter (mapped)', true, $policy->can_view_chapter( $admin, true ) );
tq_check( 'admin: chapter (unmapped)', true, $policy->can_view_chapter( $admin, false ) );
tq_check( 'admin: mapping', true, $policy->can_manage_mapping( $admin ) );
tq_check( 'admin without private cap: other record', AccessPolicy::DENY, $policy->record_decision( $admin, $other ) );
tq_check( 'admin with private cap: other record is logged', AccessPolicy::ALLOW_LOGGED, $policy->record_decision( $admin_priv, $other ) );
tq_check( 'admin with private cap: own record not logged', AccessPolicy::ALLOW, $policy->record_decision( $admin_priv, $me ) );

echo '--- Administrator who is also course instructor / learner' . PHP_EOL;
tq_check( 'admin+instructor: learner record (instructor right, not logged)', AccessPolicy::ALLOW, $policy->record_decision( $admin_instr, $other ) );
tq_check( 'admin+learner: own record', AccessPolicy::ALLOW, $policy->record_decision( $admin_learn, $me ) );
tq_check( 'admin+learner: other record without private cap', AccessPolicy::DENY, $policy->record_decision( $admin_learn, $other ) );

echo '--- Private capability without administrator' . PHP_EOL;
tq_check( 'private cap only: other record', AccessPolicy::DENY, $policy->record_decision( $priv_only, $other ) );
tq_check( 'private cap only: chapter', false, $policy->can_view_chapter( $priv_only, true ) );

echo '--- Tutor LMS missing or older than 4.0' . PHP_EOL;
tq_check( 'no tutor: learner chapter', false, $policy->can_view_chapter( $no_tutor_l, true ) );
tq_check( 'no tutor: learner own record', AccessPolicy::DENY, $policy->record_decision( $no_tutor_l, $me ) );
tq_check( 'no tutor: admin chapter', false, $policy->can_view_chapter( $no_tutor_a, true ) );
tq_check( 'no tutor: admin with private cap, other record', AccessPolicy::DENY, $policy->record_decision( $no_tutor_a, $other ) );

echo '--- Invalid input' . PHP_EOL;
tq_check( 'record with owner 0', AccessPolicy::DENY, $policy->record_decision( $admin_priv, 0 ) );
tq_check( 'roles label keys for admin+instructor', array( 'admin', 'instructor' ), $policy->roles( $admin_instr ) );

echo '--- Activity work (0.3.0): only the enrolled owner' . PHP_EOL;
tq_check( 'work: guest', false, $policy->can_work_on_item( $guest, $other ) );
tq_check( 'work: enrolled learner, own item', true, $policy->can_work_on_item( $learner, $me ) );
tq_check( 'work: enrolled learner, other learner item', false, $policy->can_work_on_item( $learner, $other ) );
tq_check( 'work: not enrolled (any more), own item', false, $policy->can_work_on_item( $not_enrolled, $me ) );
tq_check( 'work: course instructor, learner item', false, $policy->can_work_on_item( $instructor, $other ) );
tq_check( 'work: administrator, learner item', false, $policy->can_work_on_item( $admin, $other ) );
tq_check( 'work: administrator with private cap, learner item', false, $policy->can_work_on_item( $admin_priv, $other ) );
tq_check( 'work: administrator who is enrolled, own item', true, $policy->can_work_on_item( $admin_learn, $me ) );
tq_check( 'work: no tutor, own item', false, $policy->can_work_on_item( $no_tutor_l, $me ) );
tq_check( 'work: owner 0', false, $policy->can_work_on_item( $learner, 0 ) );

echo '--- Evidence file download (0.3.6)' . PHP_EOL;
foreach ( array( false, true ) as $sub ) {
	$w = $sub ? 'submitted' : 'not submitted';
	tq_check( "file ($w): guest", AccessPolicy::DENY, $policy->file_decision( $guest, $other, $sub ) );
	tq_check( "file ($w): enrolled owner", AccessPolicy::ALLOW, $policy->file_decision( $learner, $me, $sub ) );
	tq_check( "file ($w): other learner", AccessPolicy::DENY, $policy->file_decision( $learner, $other, $sub ) );
	tq_check( "file ($w): owner no longer enrolled", AccessPolicy::DENY, $policy->file_decision( $not_enrolled, $me, $sub ) );
	tq_check( "file ($w): unrelated user", AccessPolicy::DENY, $policy->file_decision( $unrelated, $other, $sub ) );
	tq_check( "file ($w): administrator without private cap", AccessPolicy::DENY, $policy->file_decision( $admin, $other, $sub ) );
	tq_check( "file ($w): private cap without administrator", AccessPolicy::DENY, $policy->file_decision( $priv_only, $other, $sub ) );
	tq_check( "file ($w): no tutor, owner", AccessPolicy::DENY, $policy->file_decision( $no_tutor_l, $me, $sub ) );
	tq_check( "file ($w): no tutor, admin with private cap", AccessPolicy::DENY, $policy->file_decision( $no_tutor_a, $other, $sub ) );
}
tq_check( 'file (not submitted): course instructor', AccessPolicy::DENY, $policy->file_decision( $instructor, $other, false ) );
tq_check( 'file (submitted): course instructor', AccessPolicy::ALLOW, $policy->file_decision( $instructor, $other, true ) );
tq_check( 'file (not submitted): administrator with private cap', AccessPolicy::DENY, $policy->file_decision( $admin_priv, $other, false ) );
tq_check( 'file (submitted): administrator with private cap is logged', AccessPolicy::ALLOW_LOGGED, $policy->file_decision( $admin_priv, $other, true ) );
tq_check( 'file (submitted): admin+instructor (instructor right, not logged)', AccessPolicy::ALLOW, $policy->file_decision( $admin_instr, $other, true ) );
tq_check( 'file: owner 0', AccessPolicy::DENY, $policy->file_decision( $admin_priv, 0, true ) );

echo '--- Teacher review (0.5.0)' . PHP_EOL;
$instr_learn = new Subject( $me, false, false, true, true, true ); // Instructor who is also enrolled.
tq_check( 'review: guest', AccessPolicy::DENY, $policy->review_decision( $guest ) );
tq_check( 'review: enrolled learner', AccessPolicy::DENY, $policy->review_decision( $learner ) );
tq_check( 'review: not enrolled user', AccessPolicy::DENY, $policy->review_decision( $not_enrolled ) );
tq_check( 'review: course instructor', AccessPolicy::ALLOW, $policy->review_decision( $instructor ) );
tq_check( 'review: instructor of another course', AccessPolicy::DENY, $policy->review_decision( $unrelated ) );
tq_check( 'review: administrator without private cap', AccessPolicy::DENY, $policy->review_decision( $admin ) );
tq_check( 'review: administrator with private cap is logged', AccessPolicy::ALLOW_LOGGED, $policy->review_decision( $admin_priv ) );
tq_check( 'review: admin+instructor (instructor right, not logged)', AccessPolicy::ALLOW, $policy->review_decision( $admin_instr ) );
tq_check( 'review: enrolled administrator without private cap', AccessPolicy::DENY, $policy->review_decision( $admin_learn ) );
tq_check( 'review: private cap without administrator', AccessPolicy::DENY, $policy->review_decision( $priv_only ) );
tq_check( 'review: no tutor, instructor', AccessPolicy::DENY, $policy->review_decision( new Subject( $me, false, false, false, true, false ) ) );
tq_check( 'review: no tutor, admin with private cap', AccessPolicy::DENY, $policy->review_decision( $no_tutor_a ) );
tq_check( 'review learner: instructor, enrolled learner', AccessPolicy::ALLOW, $policy->review_learner_decision( $instructor, $other, true ) );
tq_check( 'review learner: instructor, learner not enrolled', AccessPolicy::DENY, $policy->review_learner_decision( $instructor, $other, false ) );
tq_check( 'review learner: instructor, own work', AccessPolicy::DENY, $policy->review_learner_decision( $instr_learn, $me, true ) );
tq_check( 'review learner: instructor, learner 0', AccessPolicy::DENY, $policy->review_learner_decision( $instructor, 0, true ) );
tq_check( 'review learner: admin with private cap is logged', AccessPolicy::ALLOW_LOGGED, $policy->review_learner_decision( $admin_priv, $other, true ) );
tq_check( 'review learner: admin with private cap, not enrolled', AccessPolicy::DENY, $policy->review_learner_decision( $admin_priv, $other, false ) );
tq_check( 'review learner: admin without private cap', AccessPolicy::DENY, $policy->review_learner_decision( $admin, $other, true ) );
tq_check( 'review learner: enrolled learner, other learner', AccessPolicy::DENY, $policy->review_learner_decision( $learner, $other, true ) );
tq_check( 'review learner: guest', AccessPolicy::DENY, $policy->review_learner_decision( $guest, $other, true ) );
tq_check( 'review learner: no tutor', AccessPolicy::DENY, $policy->review_learner_decision( new Subject( $me, false, false, false, true, false ), $other, true ) );
tq_check( 'existing rule unchanged: instructor still may not work on learner item', false, $policy->can_work_on_item( $instructor, $other ) );

echo '--- Workspace (0.7.0)' . PHP_EOL;
tq_check( 'chapter open: published', true, $policy->chapter_open( true ) );
tq_check( 'chapter open: unpublished', false, $policy->chapter_open( false ) );
tq_check( 'position: enrolled learner, own record', true, $policy->can_save_position( $learner, true, $me, false ) );
tq_check( 'position: enrolled learner, record of another user', false, $policy->can_save_position( $learner, true, $other, false ) );
tq_check( 'position: enrolled learner, unmapped chapter', false, $policy->can_save_position( $learner, false, $me, false ) );
tq_check( 'position: staff preview never saves', false, $policy->can_save_position( $admin_learn, true, $me, true ) );
tq_check( 'position: learner flagged preview', false, $policy->can_save_position( $learner, true, $me, true ) );
tq_check( 'position: guest', false, $policy->can_save_position( $guest, true, 0, false ) );
tq_check( 'position: not enrolled', false, $policy->can_save_position( $not_enrolled, true, $me, false ) );
tq_check( 'position: instructor (not enrolled)', false, $policy->can_save_position( $instructor, true, $me, false ) );
tq_check( 'position: administrator with private cap (not enrolled)', false, $policy->can_save_position( $admin_priv, true, $me, false ) );
tq_check( 'position: Tutor LMS missing', false, $policy->can_save_position( $no_tutor_l, true, $me, false ) );
tq_check( 'private content: administrator', true, $policy->can_manage_private_content( $admin ) );
tq_check( 'private content: administrator with private cap', true, $policy->can_manage_private_content( $admin_priv ) );
tq_check( 'private content: instructor', false, $policy->can_manage_private_content( $instructor ) );
tq_check( 'private content: learner', false, $policy->can_manage_private_content( $learner ) );
tq_check( 'private content: private cap without administrator', false, $policy->can_manage_private_content( $priv_only ) );
tq_check( 'private content: guest', false, $policy->can_manage_private_content( $guest ) );

echo '--- Live classes (0.10.0)' . PHP_EOL;
$no_tutor = new Subject( $me, false, false, true, true, false );
tq_check( 'manage classes: course instructor', true, $policy->can_manage_sessions( $instructor ) );
tq_check( 'manage classes: administrator with private access', true, $policy->can_manage_sessions( $admin_priv ) );
tq_check( 'manage classes: administrator without private access', false, $policy->can_manage_sessions( $admin ) );
tq_check( 'manage classes: enrolled learner', false, $policy->can_manage_sessions( $learner ) );
tq_check( 'manage classes: instructor of another course', false, $policy->can_manage_sessions( $unrelated ) );
tq_check( 'manage classes: guest', false, $policy->can_manage_sessions( $guest ) );
tq_check( 'manage classes: Tutor missing', false, $policy->can_manage_sessions( $no_tutor ) );
tq_check( 'see classes: enrolled learner', true, $policy->can_view_sessions( $learner ) );
tq_check( 'see classes: not enrolled user', false, $policy->can_view_sessions( $not_enrolled ) );
tq_check( 'see classes: course instructor', true, $policy->can_view_sessions( $instructor ) );
tq_check( 'see classes: administrator with private access', true, $policy->can_view_sessions( $admin_priv ) );
tq_check( 'see classes: administrator without private access, not enrolled', false, $policy->can_view_sessions( $admin ) );
tq_check( 'see classes: administrator enrolled', true, $policy->can_view_sessions( $admin_learn ) );
tq_check( 'see classes: guest', false, $policy->can_view_sessions( $guest ) );
tq_check( 'see classes: Tutor missing', false, $policy->can_view_sessions( $no_tutor ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
