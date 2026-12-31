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
echo "--- Rollback RB (0.11.0 code on the schema-17 database left by the 0.12.0 flow)\n";
Settings::set_home_dashboard( true );
$a0 = total( 'SELECT COUNT(*) FROM wp_tq_awards' ); $sum0 = (string) $wpdb->get_var( 'SELECT MD5( GROUP_CONCAT( id, badge, learner_id, IFNULL( revoked_at, "" ), IFNULL( seen_at, "" ) ORDER BY id ) ) FROM wp_tq_awards' ); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' );
echo "      awards $a0, notifications $n0\n";
check( 'RB: running code is 0.11.0 (target schema 16)', 16, Migrator::target_version() );
check( 'RB: stored schema 17 >= 16: maybe_migrate does nothing', true, ( new Migrator() )->maybe_migrate() );
check( 'RB: stored schema stays 17', 17, get_option( 'tq_db_version' ) );
check( 'RB: readiness flags true at schema 17 (live and messages included)', array( true, true, true, true, true, true, true ), array( Migrator::review_ready(), Migrator::project_ready(), Migrator::workspace_ready(), Migrator::places_ready(), Migrator::steps_ready(), Migrator::live_ready(), Migrator::comms_ready() ) );
check( 'RB: 0.11.0 has no badge code', false, file_exists( TQ_PLUGIN_DIR . 'src/Domain/BadgeService.php' ) );
as_user( 30 );
check( 'RB: teacher overview 200', 200, out( overview() )[0] );
check( 'RB: learner view 200', 200, out( learner_view( 102 ) )[0] );
as_user( 102 );
check( 'RB: learner work 200', 200, out( get_work() )[0] );
$elog = ini_get( 'error_log' ); $tmp = __DIR__ . '/rb0110-err.txt'; @unlink( $tmp ); ini_set( 'error_log', $tmp );
$p = new_home()->panel( 5, 1 );
ini_set( 'error_log', (string) $elog );
check( 'RB: 0.11.0 Home panel: no error logged', '', file_exists( $tmp ) ? trim( file_get_contents( $tmp ) ) : '' ); @unlink( $tmp );
check( 'RB: 0.11.0 Home panel has cards', true, count( $p['cards'] ) > 0 );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$live = new \Tangnest\ThinkingQuest\Domain\LiveService( $adapter, $chapters, new \Tangnest\ThinkingQuest\Data\SessionRepository(), $notes, new \Tangnest\ThinkingQuest\Integration\MeetMirror( $adapter ), $access );
$lc = new \Tangnest\ThinkingQuest\Rest\LiveController( $live, $notes, $audit );
as_user( 102 );
$bl = call( $lc, 'me_permission', 'get_notifications', array(), null, array( 'page' => 1 ) );
check( 'RB: 0.11.0 bell lists the newer badge notifications without error', array( 200, true ), array( out( $bl )[0], $bl instanceof WP_REST_Response && count( $bl->data['items'] ) > 0 ) );
check( 'RB: 0.11.0 live classes still 200', 200, out( call( $lc, 'view_permission', 'get_sessions', array( 'id' => 5 ), null, array( 'scope' => 'coming' ) ) )[0] );
as_user( 125 );
$bl = call( $lc, 'me_permission', 'get_notifications', array(), null, array( 'page' => 1 ) );
check( 'RB: 0.11.0 bell of the awarded learner lists the badge_awarded row without error', array( 200, true ), array( out( $bl )[0], $bl instanceof WP_REST_Response && (bool) array_filter( $bl->data['items'], function ( $x ) { return 'badge_awarded' === ( $x['type'] ?? '' ); } ) ) );
check( 'RB: 0.11.0 Home panel has no badge row', false, isset( $p['badges'] ) );
$ms = new \Tangnest\ThinkingQuest\Domain\MessageService( $adapter, $chapters, $items, new \Tangnest\ThinkingQuest\Data\ThreadRepository(), $notes, $access );
$cc = new \Tangnest\ThinkingQuest\Rest\CommsController( $ms, new \Tangnest\ThinkingQuest\Domain\DiscussionService( $adapter, new \Tangnest\ThinkingQuest\Data\PostRepository(), $ms, $notes, $access ), $audit );
as_user( 102 );
check( 'RB: 0.11.0 Messages still 200', 200, out( call( $cc, 'me_permission', 'get_my_threads', array() ) )[0] );
check( 'RB: badge table left in place, rows untouched, no notification sent', array( $a0, $sum0, $n0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_awards' ), (string) $wpdb->get_var( 'SELECT MD5( GROUP_CONCAT( id, badge, learner_id, IFNULL( revoked_at, "" ), IFNULL( seen_at, "" ) ORDER BY id ) ) FROM wp_tq_awards' ), total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) ) );
check( 'RB: awards existed', true, $a0 > 0 );
