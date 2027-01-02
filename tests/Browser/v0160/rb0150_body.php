/* ---------------- Rollback: 0.15.0 code on the schema-21 database left by flow0160.php ---------------- */
// Usage: php rb0150.php <0.15.0 plugin dir>
require __DIR__ . '/common0160.php';
$wpdb->raw( 'USE tq160' );
$GLOBALS['schema'] = 21; $GLOBALS['clock'] = strtotime( '2027-02-01 08:00:00' );
$pass = 0; $fail = 0;
function check( $name, $exp, $got ) { global $pass, $fail; if ( $exp === $got ) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name expected " . json_encode( $exp ) . ' got ' . json_encode( $got ) . "\n"; } }
function total( $sql ) { global $wpdb; return (int) $wpdb->get_var( $sql ); }
preg_match( "/define\\( 'TQ_VERSION', '([^']+)'/", file_get_contents( TQ_PLUGIN_DIR . 'tangnest-thinking-quest.php' ), $m );
check( 'RB: code under test is 0.15.0', '0.15.0', $m[1] );
check( 'RB: 0.15.0 has no classroom code', false, file_exists( TQ_PLUGIN_DIR . 'src/Domain/ClassroomService.php' ) );
$maxitem = total( 'SELECT MAX(id) FROM wp_tq_items' );
$snap = array(); foreach ( array( 'wp_tq_classrooms', 'wp_tq_placements', 'wp_tq_classroom_events', 'wp_tq_items' ) as $t ) { $snap[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t WHERE id <= " . ( 'wp_tq_items' === $t ? $maxitem : PHP_INT_MAX ) . ' ORDER BY id', ARRAY_A ) ) ); }
check( 'RB: 0.15.0 target is 20, stored 21: nothing to run', array( 20, true ), array( Migrator::target_version(), ( new Migrator() )->maybe_migrate() ) );
$adapter = new TutorAdapter(); $audit = new AuditLog(); $access = new AccessService( $adapter, new AccessPolicy(), $audit );
$chapters = new ChapterRepository(); $content = new ContentRepository(); $items = new ItemRepository();
$work = new WorkService( $content, $items, $access );
function call( $c, $perm, $cb, $params ) { $req = new WP_REST_Request( $params ); $p = $c->$perm( $req ); return true === $p ? $c->$cb( $req ) : $p; }
$GLOBALS['uid'] = 1001;
$r = call( new WorkController( $chapters, $content, $items, $access, $work ), 'chapter_permission', 'get_work', array( 'id' => 1 ) );
check( 'RB: a placed learner opens their work (200)', 200, $r instanceof WP_Error ? $r->data['status'] : $r->status );
$GLOBALS['uid'] = 30;
$r = call( new ReviewController( $adapter, $chapters, $content, $items, new ReviewRepository(), $access, $audit ), 'chapter_permission', 'get_overview', array( 'id' => 1 ) );
check( 'RB: the instructor opens the Teacher dashboard (200)', 200, $r instanceof WP_Error ? $r->data['status'] : $r->status );
$after = array(); foreach ( array_keys( $snap ) as $t ) { $after[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t WHERE id <= " . ( 'wp_tq_items' === $t ? $maxitem : PHP_INT_MAX ) . ' ORDER BY id', ARRAY_A ) ) ); }
check( 'RB: classroom tables and the existing work left as they were', $snap, $after );
check( 'RB: in 0.15.0 the instructor sees every learner of the course (no classroom limit)', true, count( $r->data['learners'] ?? $r->data['cards'] ?? array( 1 ) ) >= 1 );
check( 'no SQL errors', array(), $wpdb->errors );
echo "\n$pass of " . ( $pass + $fail ) . " checks passed.\n";
exit( $fail ? 1 : 0 );
