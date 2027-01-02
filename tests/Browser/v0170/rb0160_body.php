/* ---------------- Rollback: 0.16.0 code on the schema-22 database left by flow0170.php ---------------- */
// Usage: php rb0160.php <0.16.0 plugin dir>. Synthetic data only (database tq170).
require dirname( __DIR__ ) . '/v0160/common0160.php';
$wpdb->raw( 'USE tq170' );
$GLOBALS['schema'] = 22; $GLOBALS['clock'] = strtotime( '2027-02-01 08:00:00' );
$GLOBALS['instructors'] = array( 30 => array( 5 ), 31 => array( 5, 6 ), 33 => array( 5 ) );
$pass = 0; $fail = 0;
function check( $name, $exp, $got ) { global $pass, $fail; if ( $exp === $got ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name expected " . json_encode( $exp ) . ' got ' . json_encode( $got ) . "\n"; } }
function total( $sql ) { global $wpdb; return (int) $wpdb->get_var( $sql ); }
function st( $r ) { return $r instanceof WP_Error ? $r->data['status'] : $r->status; }
preg_match( "/define\\( 'TQ_VERSION', '([^']+)'/", file_get_contents( TQ_PLUGIN_DIR . 'tangnest-thinking-quest.php' ), $m );
check( 'RB: code under test is 0.16.0', '0.16.0', $m[1] );
check( 'RB: 0.16.0 has no classroom scope code', false, file_exists( TQ_PLUGIN_DIR . 'src/Access/ClassScope.php' ) );
// The switch is left on in the database (as after turning it on in 0.17.0).
$wpdb->query( "INSERT INTO wp_tq_class_access (course_id, private_on, changed_by, changed_at) VALUES (5, 1, 40, '2027-01-20 08:00:00') ON DUPLICATE KEY UPDATE private_on = 1" );
$tabs = array( 'wp_tq_classrooms', 'wp_tq_placements', 'wp_tq_classroom_events', 'wp_tq_class_access', 'wp_tq_sessions', 'wp_tq_posts', 'wp_tq_items', 'wp_tq_messages', 'wp_tq_notifications' );
$snap = function () use ( $tabs ) { global $wpdb; $o = array(); foreach ( $tabs as $t ) { $o[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t ORDER BY 1", ARRAY_A ) ) ); } return $o; };
$before = $snap();
check( 'RB: 0.16.0 target is 21, stored 22: nothing to run', array( 21, true ), array( Migrator::target_version(), ( new Migrator() )->maybe_migrate() ) );
$adapter = new TutorAdapter(); $audit = new AuditLog(); $access = new AccessService( $adapter, new AccessPolicy(), $audit );
$chapters = new ChapterRepository(); $content = new ContentRepository(); $items = new ItemRepository();
$work = new WorkService( $content, $items, $access );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
function call( $c, $perm, $cb, $params ) { $req = new WP_REST_Request( $params ); $p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p; }
$GLOBALS['uid'] = 125;
check( 'RB: a placed learner opens their work (200)', 200, st( call( new WorkController( $chapters, $content, $items, $access, $work ), 'chapter_permission', 'get_work', array( 'id' => 1 ) ) ) );
$GLOBALS['uid'] = 30;
check( 'RB: the instructor opens the Teacher dashboard (200)', 200, st( call( new ReviewController( $adapter, $chapters, $content, $items, new ReviewRepository(), $access, $audit ), 'chapter_permission', 'get_overview', array( 'id' => 1 ) ) ) );
$bs = new \Tangnest\ThinkingQuest\Domain\BadgeService( $adapter, $chapters, $content, $items, new ReviewRepository(), new \Tangnest\ThinkingQuest\Data\AwardRepository(), $notes, $access );
$ids = array_map( function ( $l ) { return (int) $l['user_id']; }, (array) ( $bs->roster( $chapters->find( 1 ) )['learners'] ?? $bs->roster( $chapters->find( 1 ) ) ) );
check( 'RB: back on 0.16.0 the instructor sees the whole course again (learners of other classrooms and unassigned)', array( true, true, true ), array( in_array( 125, $ids, true ), in_array( 110, $ids, true ), in_array( 101, $ids, true ) ) );
$live = new \Tangnest\ThinkingQuest\Domain\LiveService( $adapter, $chapters, new \Tangnest\ThinkingQuest\Data\SessionRepository(), $notes, new \Tangnest\ThinkingQuest\Integration\MeetMirror( $adapter ), $access );
$GLOBALS['uid'] = 102; $GLOBALS['clock'] = strtotime( '2027-01-05 08:00:00' ); $live->set_now( $GLOBALS['clock'] );
$titles = array_map( function ( $s ) { return $s['title']; }, (array) $live->list_for( 5, 'coming', false ) );
check( 'RB: live classes list works with classroom sessions in the table (0.16.0 shows them to the whole course)', true, in_array( 'Synthetic class B', $titles, true ) );
$GLOBALS['uid'] = 40;
$ov = ( new \Tangnest\ThinkingQuest\Domain\ClassroomService( $adapter, new \Tangnest\ThinkingQuest\Data\ClassroomRepository() ) )->overview( 5 );
check( 'RB: 0.16.0 Classrooms overview reads the classrooms and placements', true, count( $ov['rooms'] ) >= 7 && ! in_array( 125, $ov['unassigned'], true ) );
check( 'RB: nothing deleted or changed (classrooms, placements, switch, sessions, posts, work, messages, notifications)', $before, $snap() );
check( 'no SQL errors', array(), $wpdb->errors );
echo "\n$pass of " . ( $pass + $fail ) . " checks passed.\n";
exit( $fail ? 1 : 0 );
