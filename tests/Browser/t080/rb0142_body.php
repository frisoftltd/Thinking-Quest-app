if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $allowed ) { return strip_tags( (string) $s ); } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
$GLOBALS['ptype_cache'] = array();
if ( ! function_exists( 'person' ) ) { function person( $id, $name ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_users (ID, display_name) VALUES (%d, %s)', $id, $name ) ); } }
if ( ! function_exists( 'enrol' ) ) { function enrol( $uid, $course, $status = 'completed' ) { global $wpdb; $wpdb->query( $wpdb->prepare( 'INSERT INTO wp_posts (post_author, post_type, post_parent, post_status) VALUES (%d, %s, %d, %s)', $uid, 'tutor_enrolled', $course, $status ) ); } }
echo "--- Rollback RB (0.14.2 code on the schema-20 database left by the 0.15.0 flow)\n";
Settings::set_home_dashboard( true );
$v3 = total( 'SELECT id FROM wp_tq_content_versions WHERE chapter_id = 1 AND version_no = 3' );
$v4 = total( 'SELECT id FROM wp_tq_content_versions WHERE chapter_id = 1 AND version_no = 4' );
$snap = function () { global $wpdb; return md5( json_encode( array( $wpdb->get_results( 'SELECT s.* FROM wp_tq_submissions s JOIN wp_tq_items i ON i.id = s.item_id WHERE i.user_id <> 170 ORDER BY s.id', ARRAY_A ), $wpdb->get_results( 'SELECT id, content_version_id, draft, status FROM wp_tq_items WHERE user_id <> 170 ORDER BY id', ARRAY_A ), $wpdb->get_results( 'SELECT * FROM wp_tq_content_versions ORDER BY id', ARRAY_A ) ) ) ); };
$n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' ); $s0 = $snap();
check( 'RB: running code is 0.14.2 (target schema 19)', array( '0.14.2', 19 ), array( TQ_VERSION_UNDER_TEST, Migrator::target_version() ) );
check( 'RB: stored schema 20 >= 19: maybe_migrate does nothing', true, ( new Migrator() )->maybe_migrate() );
check( 'RB: 0.14.2 has no migration 20 class loaded', false, class_exists( '\Tangnest\ThinkingQuest\Install\Migrations\Migration020ActivitiesV4', false ) );
check( 'RB: chapter on version 4 (version 3 kept)', array( $v4, true ), array( total( 'SELECT activity_version_id FROM wp_tq_chapters WHERE id = 1' ), $v3 > 0 ) );
$w = function ( $uid ) { as_user( $uid ); return get_work(); };
$g150 = $w( 150 );
$it = null; foreach ( $g150->data['items'] as $x ) { if ( 'activity-2' === $x['key'] ) { $it = $x; } }
check( 'RB: learner with v3 work: work 200, item still v3 (pin kept)', array( 200, 3, $v3 ), array( out( $g150 )[0], $it['content_version'], $it['content_version_id'] ) );
check( 'RB: 0.14.2 sends version 4 as the activity content (same shape)', array( $v4, 3 ), array( $g150->data['activity_version_id'], count( $g150->data['activity_content']['activities'] ) ) );
$g153 = $w( 153 );
$it3 = null; foreach ( $g153->data['items'] as $x ) { if ( 'activity-3' === $x['key'] ) { $it3 = $x; } }
check( 'RB: learner with v4 work: work 200, v4 items drawn as version 3 shape', array( 200, 3, $v4 ), array( out( $g153 )[0], $it3['content_version'], $it3['content_version_id'] ) );
person( 170, 'Synthetic Rollback Learner 170' ); enrol( 170, 5 ); learner_open( 170 );
check( 'RB: a new learner on 0.14.2 starts on version 4', $v4, witem( 170, 'activity-1' )['content_version_id'] );
check( 'RB: 0.14.2 saves and submits on version 4', array( array( 200, 'ok' ), array( 200, 'ok' ), $v4 ), array( out( put( 170, 'activity-1', array( 'format' => 3, 'pred' => 'ahead200' ) ) ), out( submit_item( 170, 'activity-1', $full1 ) ), sub_version( 170, 'activity-1' ) ) );
check( 'RB: 0.14.2 Activity 2 on version 4 (needs the manual match again)', array( array( 'response.match' ), array( 200, 'ok' ) ), array( fields( submit_item( 170, 'activity-2', array_diff_key( $full2, array( 'match' => 1 ) ) ) ), out( submit_item( 170, 'activity-2', $full2 ) ) ) );
$c = tcard( 150, 'activity-2' );
check( 'RB: teacher card of a 0.15.0 submission (no match stored): 200, version 3 shape', array( 3, true ), array( $c['content_version'], is_array( $c['response'] ) ) );
check( 'RB: teacher overview 200', 200, out( overview() )[0] );
check( 'RB: other learners\' answers, pins and the versions untouched', $s0, $snap() );
check( 'RB: notifications only from the rollback learner\'s two submits', 0, total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) - $n0 - total( "SELECT COUNT(*) FROM wp_tq_notifications WHERE created_at >= '2027-06-20'" ) );
