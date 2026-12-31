if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $allowed ) { return strip_tags( (string) $s ); } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
$GLOBALS['ptype_cache'] = array();
echo "--- Forward again RF (0.11.0 code after the 0.10.0 run)\n";
Settings::set_home_dashboard( true );
check( 'RF: running code is 0.11.0 (target 16), messages active', array( 16, true ), array( Migrator::target_version(), \Tangnest\ThinkingQuest\Domain\MessageService::active() ) );
check( 'RF: maybe_migrate no-op at 16', true, ( new Migrator() )->maybe_migrate() );
$m0 = total( 'SELECT COUNT(*) FROM wp_tq_messages' ); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' );
( new \Tangnest\ThinkingQuest\Install\Migrations\Migration016Messages() )->up();
check( 'RF: migration 16 again: rows kept, no notification sent', array( $m0, $n0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_messages' ), total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) ) );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$ms = new \Tangnest\ThinkingQuest\Domain\MessageService( $adapter, $chapters, $items, new \Tangnest\ThinkingQuest\Data\ThreadRepository(), $notes, $access );
$ds = new \Tangnest\ThinkingQuest\Domain\DiscussionService( $adapter, new \Tangnest\ThinkingQuest\Data\PostRepository(), $ms, $notes, $access );
$cc = new \Tangnest\ThinkingQuest\Rest\CommsController( $ms, $ds, $audit );
as_user( 102 );
$tr = call( $cc, 'me_permission', 'get_my_threads', array() );
check( 'RF: learner Messages tree 200 with the earlier conversations', array( 200, true ), array( out( $tr )[0], $tr instanceof WP_REST_Response && count( $tr->data['threads'] ) > 0 ) );
as_user( 102 );
check( 'RF: learner work 200', 200, out( get_work() )[0] );
