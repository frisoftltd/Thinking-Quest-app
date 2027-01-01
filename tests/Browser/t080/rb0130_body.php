$progress = new \Tangnest\ThinkingQuest\Data\ProgressRepository();
$places = new \Tangnest\ThinkingQuest\Data\PlaceRepository();
function new_home() {
	global $adapter, $chapters, $progress, $items, $content, $places, $access;
	$h = new \Tangnest\ThinkingQuest\Frontend\Home\HomeService( $adapter, $chapters );
	$h->add_provider( new \Tangnest\ThinkingQuest\Frontend\Home\QuestHomeProvider( $adapter, $chapters, $progress, $items, $content, $places, $access ) );
	$h->add_provider( new \Tangnest\ThinkingQuest\Frontend\Home\CourseHomeProvider( $adapter ) );
	return $h;
}
if ( ! function_exists( 'wp_timezone_string' ) ) { function wp_timezone_string() { return 'Africa/Kigali'; } }
if ( ! function_exists( 'wp_date' ) ) { function wp_date( $f, $ts, $tz = null ) { $d = new DateTime( '@' . (int) $ts ); $d->setTimezone( $tz ? $tz : new DateTimeZone( 'Africa/Kigali' ) ); return $d->format( $f ); } }
if ( ! function_exists( 'get_post_meta' ) ) { function get_post_meta( $id, $k = '', $single = false ) { return ''; } }
if ( ! function_exists( 'wp_script_is' ) ) { function wp_script_is( $h, $l = 'enqueued' ) { return false; } }
$GLOBALS['ptype_cache'] = array();
echo "--- Rollback RB (0.13.0 code on the schema-19 database left by the 0.14.0 flow)\n";
Settings::set_home_dashboard( true );
$exsum = function () { global $wpdb; return (string) $wpdb->get_var( 'SELECT MD5( GROUP_CONCAT( id, learner_id, status, IFNULL( total, "" ), IFNULL( released_at, "" ) ORDER BY id ) ) FROM wp_tq_exam_attempts' ) . '/' . (string) $wpdb->get_var( 'SELECT MD5( GROUP_CONCAT( id, attempt_id, slot, answer, IFNULL( marks, "" ), IFNULL( comment, "" ) ORDER BY id ) ) FROM wp_tq_exam_answers' ); };
$x0 = total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts' ); $s0 = $exsum(); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' ); $p0 = total( 'SELECT COUNT(*) FROM wp_tq_private_content' );
$rnsum = function () { global $wpdb; return (string) $wpdb->get_var( 'SELECT MD5( GROUP_CONCAT( id, learner_id, course_id, chapter_id, summary, updated_by, updated_at ORDER BY id ) ) FROM wp_tq_report_notes' ); };
$r0 = total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ); $rs0 = $rnsum();
echo "      attempts $x0, report summaries $r0, notifications $n0\n";
check( 'RB: running code is 0.13.0 (target schema 18)', 18, Migrator::target_version() );
check( 'RB: stored schema 19 >= 18: maybe_migrate does nothing', true, ( new Migrator() )->maybe_migrate() );
check( 'RB: stored schema stays 19', 19, get_option( 'tq_db_version' ) );
check( 'RB: readiness flags true at schema 19 (examination included)', array( true, true, true, true, true, true, true, true, true ), array( Migrator::review_ready(), Migrator::project_ready(), Migrator::workspace_ready(), Migrator::places_ready(), Migrator::steps_ready(), Migrator::live_ready(), Migrator::comms_ready(), Migrator::badges_ready(), Migrator::exam_ready() ) );
check( 'RB: 0.13.0 has no progress report code', false, file_exists( TQ_PLUGIN_DIR . 'src/Domain/ReportService.php' ) );
as_user( 30 );
check( 'RB: teacher overview 200', 200, out( overview() )[0] );
check( 'RB: learner view 200 (learner with a released attempt)', 200, out( learner_view( 110 ) )[0] );
as_user( 110 );
check( 'RB: learner work 200', 200, out( get_work() )[0] );
$elog = ini_get( 'error_log' ); $tmp = __DIR__ . '/rb0130-err.txt'; @unlink( $tmp ); ini_set( 'error_log', $tmp );
$p = new_home()->panel( 5, 1 );
ini_set( 'error_log', (string) $elog );
check( 'RB: 0.13.0 Home panel: no error logged', '', file_exists( $tmp ) ? trim( file_get_contents( $tmp ) ) : '' ); @unlink( $tmp );
check( 'RB: 0.13.0 Home panel has cards', true, count( $p['cards'] ) > 0 );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$live = new \Tangnest\ThinkingQuest\Domain\LiveService( $adapter, $chapters, new \Tangnest\ThinkingQuest\Data\SessionRepository(), $notes, new \Tangnest\ThinkingQuest\Integration\MeetMirror( $adapter ), $access );
$lc = new \Tangnest\ThinkingQuest\Rest\LiveController( $live, $notes, $audit );
as_user( 110 );
$bl = call( $lc, 'me_permission', 'get_notifications', array(), null, array( 'page' => 1 ) );
check( 'RB: 0.13.0 bell of the learner lists the exam_released row without error', array( 200, true ), array( out( $bl )[0], $bl instanceof WP_REST_Response && (bool) array_filter( $bl->data['items'], function ( $x ) { return 'exam_released' === ( $x['type'] ?? '' ); } ) ) );
as_user( 30 );
$bl = call( $lc, 'me_permission', 'get_notifications', array(), null, array( 'page' => 1 ) );
check( 'RB: 0.13.0 bell of the teacher lists the exam_submitted row without error', array( 200, true ), array( out( $bl )[0], $bl instanceof WP_REST_Response && (bool) array_filter( $bl->data['items'], function ( $x ) { return 'exam_submitted' === ( $x['type'] ?? '' ); } ) ) );
$es = new \Tangnest\ThinkingQuest\Domain\ExamService( $adapter, $chapters, $items, new \Tangnest\ThinkingQuest\Data\ReviewRepository(), new \Tangnest\ThinkingQuest\Data\ExamRepository(), new \Tangnest\ThinkingQuest\Data\PrivateContentRepository(), $notes, $access );
\Tangnest\ThinkingQuest\Domain\ExamState::init( $es );
$bs = new \Tangnest\ThinkingQuest\Domain\BadgeService( $adapter, $chapters, $content, $items, new \Tangnest\ThinkingQuest\Data\ReviewRepository(), new \Tangnest\ThinkingQuest\Data\AwardRepository(), $notes, $access );
\Tangnest\ThinkingQuest\Domain\BadgeState::init( $bs );
$bc = new \Tangnest\ThinkingQuest\Rest\BadgeController( $bs, $audit );
as_user( 30 );
$ro = call( $bc, 'teacher_permission', 'get_roster', array( 'id' => 1 ) );
check( 'RB: 0.13.0 My learners 200 (no Report column data needed), 18 items', array( 200, 18 ), array( out( $ro )[0], ( function ( $r ) { foreach ( $r->data['learners'] as $l ) { if ( 110 === $l['user_id'] ) { return $l['steps_total']; } } return null; } )( $ro ) ) );
check( 'RB: 0.13.0 badges grid 200', 200, out( call( $bc, 'teacher_permission', 'get_grid', array( 'id' => 1 ) ) )[0] );
$ec = new \Tangnest\ThinkingQuest\Rest\ExamController( $es, $audit );
as_user( 110 );
$m = call( $ec, 'me_permission', 'get_mine', array(), null, array( 'chapter_id' => 1 ) );
check( 'RB: 0.13.0 learner result still there (released, passed)', array( 200, 'released', true ), array( out( $m )[0], $m->data['current']['status'] ?? null, $m->data['current']['result']['passed'] ?? null ) );
as_user( 30 );
check( 'RB: 0.13.0 teacher exam list 200', 200, out( call( $ec, 'teacher_permission', 'get_list', array( 'id' => 1 ) ) )[0] );
check( 'RB: 0.13.0 still refuses deleting a stored version an attempt uses', true, ( new \Tangnest\ThinkingQuest\Data\PrivateContentRepository() )->usage() > 0 );
check( 'RB: report summary table left in place, rows untouched; exam rows, private content kept; no notification sent', array( $r0, $rs0, $x0, $s0, $p0, $n0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ), $rnsum(), total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts' ), $exsum(), total( 'SELECT COUNT(*) FROM wp_tq_private_content' ), total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) ) );
check( 'RB: report summaries existed', true, $r0 > 0 );
