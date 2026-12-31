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
echo "--- Rollback RB (0.10.0 code on the schema-16 database left by the 0.11.0 flow)\n";
Settings::set_home_dashboard( true );
$t0 = total( 'SELECT COUNT(*) FROM wp_tq_threads' ); $m0 = total( 'SELECT COUNT(*) FROM wp_tq_messages' ); $p0 = total( 'SELECT COUNT(*) FROM wp_tq_posts' ); $r0 = total( 'SELECT COUNT(*) FROM wp_tq_post_replies' ); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' );
echo "      threads $t0, messages $m0, posts $p0, replies $r0, notifications $n0\n";
check( 'RB: running code is 0.10.0 (target schema 15)', 15, Migrator::target_version() );
check( 'RB: stored schema 16 >= 15: maybe_migrate does nothing', true, ( new Migrator() )->maybe_migrate() );
check( 'RB: stored schema stays 16', 16, get_option( 'tq_db_version' ) );
check( 'RB: readiness flags true at schema 16 (live included)', array( true, true, true, true, true, true ), array( Migrator::review_ready(), Migrator::project_ready(), Migrator::workspace_ready(), Migrator::places_ready(), Migrator::steps_ready(), Migrator::live_ready() ) );
check( 'RB: 0.10.0 has no messages code', false, file_exists( TQ_PLUGIN_DIR . 'src/Domain/MessageService.php' ) );
as_user( 30 );
check( 'RB: teacher overview 200', 200, out( overview() )[0] );
check( 'RB: learner view 200', 200, out( learner_view( 102 ) )[0] );
as_user( 102 );
check( 'RB: learner work 200', 200, out( get_work() )[0] );
$elog = ini_get( 'error_log' ); $tmp = __DIR__ . '/rb0100-err.txt'; @unlink( $tmp ); ini_set( 'error_log', $tmp );
$p = new_home()->panel( 5, 1 );
ini_set( 'error_log', (string) $elog );
check( 'RB: 0.10.0 Home panel: no error logged', '', file_exists( $tmp ) ? trim( file_get_contents( $tmp ) ) : '' ); @unlink( $tmp );
check( 'RB: 0.10.0 Home panel has cards', true, count( $p['cards'] ) > 0 );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$live = new \Tangnest\ThinkingQuest\Domain\LiveService( $adapter, $chapters, new \Tangnest\ThinkingQuest\Data\SessionRepository(), $notes, new \Tangnest\ThinkingQuest\Integration\MeetMirror( $adapter ), $access );
$lc = new \Tangnest\ThinkingQuest\Rest\LiveController( $live, $notes, $audit );
as_user( 102 );
$bl = call( $lc, 'me_permission', 'get_notifications', array(), null, array( 'page' => 1 ) );
check( 'RB: 0.10.0 bell lists the newer message/discussion notifications without error', array( 200, true ), array( out( $bl )[0], $bl instanceof WP_REST_Response && count( $bl->data['items'] ) > 0 ) );
check( 'RB: 0.10.0 live classes still 200', 200, out( call( $lc, 'view_permission', 'get_sessions', array( 'id' => 5 ), null, array( 'scope' => 'coming' ) ) )[0] );
check( 'RB: 0.11.0 tables left in place, rows untouched', array( $t0, $m0, $p0, $r0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_threads' ), total( 'SELECT COUNT(*) FROM wp_tq_messages' ), total( 'SELECT COUNT(*) FROM wp_tq_posts' ), total( 'SELECT COUNT(*) FROM wp_tq_post_replies' ) ) );
check( 'RB: messages and posts existed', true, $t0 > 0 && $m0 > 0 && $p0 > 0 && $r0 > 0 );
