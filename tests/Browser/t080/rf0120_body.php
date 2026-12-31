if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $allowed ) { return strip_tags( (string) $s ); } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
$GLOBALS['ptype_cache'] = array();
echo "--- Forward again RF (0.12.0 code after the 0.11.0 run)\n";
Settings::set_home_dashboard( true );
check( 'RF: running code is 0.12.0 (target 17), badges active', array( 17, true ), array( Migrator::target_version(), \Tangnest\ThinkingQuest\Domain\BadgeService::active() ) );
check( 'RF: maybe_migrate no-op at 17', true, ( new Migrator() )->maybe_migrate() );
$a0 = total( 'SELECT COUNT(*) FROM wp_tq_awards' ); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' );
( new \Tangnest\ThinkingQuest\Install\Migrations\Migration017Awards() )->up();
check( 'RF: migration 17 again: rows kept, no notification sent', array( $a0, $n0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_awards' ), total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) ) );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$svc = new \Tangnest\ThinkingQuest\Domain\BadgeService( $adapter, $chapters, $content, $items, new \Tangnest\ThinkingQuest\Data\ReviewRepository(), new \Tangnest\ThinkingQuest\Data\AwardRepository(), $notes, $access );
\Tangnest\ThinkingQuest\Domain\BadgeState::init( $svc );
$bc = new \Tangnest\ThinkingQuest\Rest\BadgeController( $svc, $audit );
as_user( 125 );
$mb = call( $bc, 'me_permission', 'get_mine', array(), null, array( 'chapter_id' => 1 ) );
check( 'RF: learner My badges 200 with the earlier awards', array( 200, true ), array( out( $mb )[0], $mb instanceof WP_REST_Response && count( $mb->data['awards'] ) > 0 ) );
as_user( 30 );
check( 'RF: teacher grid 200', 200, out( call( $bc, 'teacher_permission', 'get_grid', array( 'id' => 1 ) ) )[0] );
check( 'RF: My learners 200', 200, out( call( $bc, 'teacher_permission', 'get_roster', array( 'id' => 1 ) ) )[0] );
as_user( 102 );
check( 'RF: learner work 200', 200, out( get_work() )[0] );
