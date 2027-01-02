/* ======================= 0.17.0: classroom scope (synthetic data, database tq170) ======================= */
use Tangnest\ThinkingQuest\Access\ClassScope as CS170;
use Tangnest\ThinkingQuest\Access\NoteScope as NSC170;
use Tangnest\ThinkingQuest\Frontend\Teacher\ClassroomBar as CB170;
use Tangnest\ThinkingQuest\Integration\ClassroomInfo as CI170;
use Tangnest\ThinkingQuest\Integration\TutorGuard as TG170;
use Tangnest\ThinkingQuest\Domain\ClassroomService as CRS170;
use Tangnest\ThinkingQuest\Data\ClassroomRepository as CRR170;
use Tangnest\ThinkingQuest\Admin\ClassroomsPage as CRP170;
use Tangnest\ThinkingQuest\Install\Migrations\Migration021Classrooms as M21;
use Tangnest\ThinkingQuest\Install\Migrations\Migration022ClassAccess as M22;
use Tangnest\ThinkingQuest\Domain\StepRules as SR170;

echo "--- Phase CA0 (0.17.0): migrations 21 and 22\n";
if ( ! function_exists( 'wp_generate_password' ) ) { function wp_generate_password( $n = 12, $s = true, $e = false ) { return substr( str_repeat( md5( (string) mt_rand() ), 3 ), 0, $n ); } }
if ( ! function_exists( 'remove_submenu_page' ) ) { function remove_submenu_page( $p, $s ) { $GLOBALS['removed_sub'][] = $s; return true; } }
if ( ! function_exists( 'add_submenu_page' ) ) { function add_submenu_page() { return 'thinking-quest_page_classrooms'; } }
if ( ! function_exists( 'wp_enqueue_style' ) ) { function wp_enqueue_style( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'css:' . $h; } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $s ) { return htmlspecialchars( $s ); } }
if ( ! function_exists( 'checked' ) ) { function checked( $a, $b = true ) { if ( (string) $a === (string) $b ) { echo ' checked'; } } }
$GLOBALS['clock'] = strtotime( '2027-01-05 08:00:00' );
// The 0.15.0 flow's posts table has no post_date (ClassroomService reads it); helpers reused later in flow0150 are set again.
if ( ! $wpdb->get_var( "SHOW COLUMNS FROM wp_posts LIKE 'post_date'" ) ) { $wpdb->raw( "ALTER TABLE wp_posts ADD post_date datetime NOT NULL DEFAULT '2026-09-01 08:00:00'" ); }
$mine = function ( $uid, $as = '' ) use ( $cm ) { return $cm( $uid, 'me_permission', 'get_my_threads', array(), null, '' !== $as ? array( 'as' => $as ) : array() ); };
$ids  = function ( $res ) { return $res instanceof WP_REST_Response ? array_map( function ( $p ) { return $p['id']; }, $res->data['posts'] ) : null; };
$live100->set_now( $GLOBALS['clock'] );
CI170::set_now( $GLOBALS['clock'] );
// Teacher B (31) and teacher C (33) also teach course 5 now (approved Tutor instructors).
$GLOBALS['instructors'][31] = array( 5, 6 ); $GLOBALS['instructors'][33] = array( 5 );
$wpdb->query( "INSERT INTO wp_usermeta (user_id, meta_key, meta_value) VALUES (31, '_tutor_instructor_course_id', '5'), (33, '_tutor_instructor_course_id', '5')" );
if ( ! total( 'SELECT COUNT(*) FROM wp_users WHERE ID = 33' ) ) { person( 33, 'Synthetic Teacher C' ); }
$n170 = $nrows100();
$before170 = array(); foreach ( $wpdb->get_col( "SHOW TABLES LIKE 'wp_tq_%'" ) as $t ) { $before170[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t", ARRAY_A ) ) ); }
( new M21() )->up(); $GLOBALS['schema'] = 21;
check( 'CA0: schema 21: switch not ready, scope all', array( false, 'all' ), ( function () use ( $access ) { as_user( 30 ); return array( $access->class_scope()->ready(), $access->learner_scope( 5 ) ); } )() );
( new M22() )->up(); ( new M22() )->up(); $GLOBALS['schema'] = 22; CS170::bump();
check( 'CA0: migration 22: columns classroom_id on sessions and posts (NULL allowed)', array( 'YES', 'YES' ), array( $wpdb->get_var( "SELECT is_nullable FROM information_schema.columns WHERE table_schema = 'tq170' AND table_name = 'wp_tq_sessions' AND column_name = 'classroom_id'" ), $wpdb->get_var( "SELECT is_nullable FROM information_schema.columns WHERE table_schema = 'tq170' AND table_name = 'wp_tq_posts' AND column_name = 'classroom_id'" ) ) );
check( 'CA0: switch table (InnoDB), empty = every switch off', array( 'InnoDB', 0 ), array( $wpdb->get_var( "SELECT engine FROM information_schema.tables WHERE table_schema = 'tq170' AND table_name = 'wp_tq_class_access'" ), total( 'SELECT COUNT(*) FROM wp_tq_class_access' ) ) );
check( 'CA0: existing sessions and topics stay whole-course (NULL)', array( 0, 0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_sessions WHERE classroom_id IS NOT NULL' ), total( 'SELECT COUNT(*) FROM wp_tq_posts WHERE classroom_id IS NOT NULL' ) ) );
check( 'CA0: migrations send no notifications', $n170, $nrows100() );
check( 'CA0: Migrator target 22, class_access_ready', array( 22, true ), array( \Tangnest\ThinkingQuest\Install\Migrator::target_version(), \Tangnest\ThinkingQuest\Install\Migrator::class_access_ready() ) );
$chg170 = array(); foreach ( $before170 as $t => $h ) { if ( ! in_array( $t, array( 'wp_tq_sessions', 'wp_tq_posts' ), true ) && md5( json_encode( $wpdb->get_results( "SELECT * FROM $t", ARRAY_A ) ) ) !== $h ) { $chg170[] = $t; } }
check( 'CA0: no other table changed', array(), $chg170 );

$cs170 = $access->class_scope();
$ms170 = new MS110( $adapter, $chapters, $items, new TR110(), $notes100, $access );
$ds170 = new DS110( $adapter, new PR110(), $ms170, $notes100, $access );
$notes100->set_filter( new NSC170( $access, new TR110(), new ER130(), $ds170 ) );
CI170::init( $cs170, $adapter );
function cr17() { global $adapter, $notes100, $cs170; return new CRS170( $adapter, new CRR170(), $notes100, $cs170 ); }
function op17( $t = '' ) { static $n = 0; $n++; return 'op-ca-' . $n . '-' . $t; }
function tok17() { return cr17()->overview( 5 )['token']; }
$L = array_merge( range( 101, 125 ), range( 150, 154 ) );
function seen17( $res ) {
	global $L;
	$j = json_encode( $res instanceof WP_REST_Response ? $res->data : ( $res instanceof WP_Error ? array( $res->code, $res->data ) : $res ) );
	$o = array();
	foreach ( $L as $id ) {
		if ( preg_match( '/"(user_id|learner_id|author_id|learner)":"?' . $id . '\b/', $j ) || false !== strpos( $j, sprintf( 'Synthetic Learner %03d', $id ) ) ) { $o[] = $id; }
	}
	return $o;
}
function leak17( $name, $res, $forbidden ) { check( $name, array(), array_values( array_intersect( seen17( $res ), $forbidden ) ) ); }
function st17( $res ) { return out( $res )[0]; }
$PG = getenv( 'TQ_PAGES' ) ? rtrim( getenv( 'TQ_PAGES' ), '/\\' ) . '/' : '';
function page17( $name, $html ) { global $PG; if ( '' !== $PG ) { if ( ! is_dir( $PG ) ) { mkdir( $PG, 0777, true ); } file_put_contents( $PG . $name . '.html', $html ); } }
$h170 = function () use ( $live100 ) { $h = new_home(); $h->set_live( $live100 ); $h->set_classes( $GLOBALS['cs170'] ); return $h; };
$has_card = function ( $uid ) use ( $h170 ) { as_user( $uid ); $p = $h170()->panel( 5, 1 ); return in_array( 'classroom', array_column( (array) ( $p['cards'] ?? array() ), 'type' ), true ); };

echo "--- Phase CA1: two classrooms, two teachers, learners placed; switch still off (0.15.0)\n";
as_user( 30 ); check( 'CA1: an instructor cannot create a classroom', 'forbidden', cr17()->create( 5, array( 'name' => 'VR 01', 'teacher_id' => 30, 'state' => 'ready' ), op17( 'x' ), 'n' )['code'] );
as_user( 40 );
$ra = cr17()->create( 5, array( 'name' => 'VR 01', 'teacher_id' => 30, 'state' => 'ready', 'rotation_order' => 1, 'weekday' => '2', 'start_time' => '16:00', 'end_time' => '17:00' ), op17( 'a' ), 'n' );
$rb = cr17()->create( 5, array( 'name' => 'VR 02', 'teacher_id' => 31, 'state' => 'ready', 'rotation_order' => 2, 'weekday' => '4', 'start_time' => '15:00', 'end_time' => '16:00' ), op17( 'b' ), 'n' );
$RA = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 01'" ); $RB = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 02'" );
check( 'CA1: two classrooms', array( true, true, true ), array( $ra['ok'], $rb['ok'], $RA > 0 && $RB > 0 ) );
$A = array( 102, 122 ); $B = array( 104, 107, 110, 125 );
$pa = cr17()->place_exception( 5, $RA, $A, 'Synthetic test class A', op17( 'pa' ), tok17(), 'n' );
$pb = cr17()->place_exception( 5, $RB, $B, 'Synthetic test class B', op17( 'pb' ), tok17(), 'n' );
check( 'CA1: placed: A 2, B 4', array( true, true, 2, 4 ), array( $pa['ok'], $pb['ok'], total( "SELECT COUNT(*) FROM wp_tq_placements WHERE classroom_id = $RA" ), total( "SELECT COUNT(*) FROM wp_tq_placements WHERE classroom_id = $RB" ) ) );
$U = array_values( array_diff( $L, $A, $B ) );
$T104 = total( 'SELECT id FROM wp_tq_threads WHERE learner_id = 104 ORDER BY id LIMIT 1' );
$T102 = total( 'SELECT id FROM wp_tq_threads WHERE learner_id = 102 ORDER BY id LIMIT 1' );
$X110 = total( "SELECT id FROM wp_tq_exam_attempts WHERE learner_id = 110 AND status = 'released' LIMIT 1" );
$X102 = total( 'SELECT id FROM wp_tq_exam_attempts WHERE learner_id = 102 LIMIT 1' );
$X111 = total( "SELECT id FROM wp_tq_exam_attempts WHERE learner_id = 111 AND status = 'released' LIMIT 1" );
$F107 = total( 'SELECT f.id FROM wp_tq_files f JOIN wp_tq_items i ON i.id = f.item_id WHERE i.user_id = 107 LIMIT 1' );
$F122 = total( 'SELECT f.id FROM wp_tq_files f JOIN wp_tq_items i ON i.id = f.item_id WHERE i.user_id = 122 LIMIT 1' );
$W125 = total( 'SELECT id FROM wp_tq_awards WHERE learner_id = 125 AND revoked_at IS NULL ORDER BY id LIMIT 1' );
check( 'CA1: synthetic records found (thread, exam, file, award)', true, $T104 && $T102 && $X110 && $X102 && $F107 && $F122 && $W125 );
// More records for classroom B: a conversation started by learner 125.
$t125 = $start( 125, item_of( 125, 'activity-1' )['id'], 'predict' );
$T125 = $t125 instanceof WP_REST_Response ? (int) $t125->data['thread']['id'] : 0;
check( 'CA1: learner 125 starts a conversation', true, $T125 > 0 );
// Switch off: both teachers see every learner, as in 0.15.0.
check( 'CA1: switch off: teacher A sees learners of B and unassigned (0.15.0)', array( true, true ), array( ! array_diff( array( 104, 110, 125 ), seen17( $roster( 30 ) ) ), in_array( 101, seen17( $roster( 30 ) ), true ) ) );
$f107off = ( function () use ( $F107 ) { as_user( 30 ); return true === fc6()->file_permission( new WP_REST_Request( array( 'id' => $F107 ) ) ) ? 'ok' : 'no'; } )();
check( 'CA1: switch off: teacher A opens a B learner (200)', 200, st17( ( function () { as_user( 30 ); return learner_view( 125 ); } )() ) );
check( 'CA1: switch off: refusal of an outsider stays 403 (0.15.0)', 403, st17( $thread( 160, $T104 ) ) );
check( 'CA1: switch off: scope all for everyone; no Home classroom card', array( 'all', 'all', false ), ( function () use ( $access, $has_card ) { as_user( 30 ); $a = $access->learner_scope( 5 ); as_user( 40 ); $b = $access->learner_scope( 5 ); return array( $a, $b, $has_card( 102 ) ); } )() );
check( 'CA1: switch off: no teacher bar, no Tutor redirect', array( null, false ), ( function () use ( $access, $adapter, $chapters ) { as_user( 30 ); $g = new TG170( $adapter, $access, new TeacherNav( $adapter, $chapters, $access ) ); return array( ( new CB170( $access ) )->data( 5 ), $g->limited() ); } )() );

echo "--- Phase CA2: the check page and the switch (administrators only)\n";
as_user( 40 );
$chk = cr17()->switch_check( 5 );
check( 'CA2: check: unassigned learners listed, no classroom without teacher', array( true, array() ), array( in_array( 101, $chk['unassigned'], true ) && ! in_array( 125, $chk['unassigned'], true ), $chk['no_teacher'] ) );
check( 'CA2: check: instructor C (33) leads nothing: will see nobody', array( true, false, false ), array( in_array( 33, $chk['idle'], true ), in_array( 30, $chk['idle'], true ), in_array( 31, $chk['idle'], true ) ) );
$page170 = new CRP170( $adapter, $chapters, cr17(), $cs170 );
$_GET = array( 'course' => 5, 'view' => 'access' ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
page17( 'admin-check', $hc );
check( 'CA2: check page: names and a confirm button', array( true, true, true ), array( has( $hc, 'Synthetic Learner 101' ), has( $hc, (string) $wpdb->get_var( 'SELECT display_name FROM wp_users WHERE ID = 33' ) ), has( $hc, 'Turn on &quot;Teachers see only their own classrooms&quot;' ) || has( $hc, 'Turn on "Teachers see only their own classrooms"' ) ) );
as_user( 30 ); check( 'CA2: an instructor cannot turn it on', 'forbidden', cr17()->set_switch( 5, true, 'n' )['code'] );
as_user( 40 ); $GLOBALS['badnonce'] = true; check( 'CA2: a bad nonce is refused', 'forbidden', cr17()->set_switch( 5, true, 'n' )['code'] ); $GLOBALS['badnonce'] = false;
check( 'CA2: still off', false, $cs170->is_on( 5 ) );
$n2 = $nrows100();
$_POST = array( 'course' => 5, 'on' => 1, '_wpnonce' => 'n' );
try { $page170->handle_switch(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); } $_POST = array();
check( 'CA2: administrator turns it on (handler)', array( 'redirect', true ), array( $r, $cs170->is_on( 5 ) ) );
check( 'CA2: history row, no notification, no other course on', array( 1, $n2, array( 5 ) ), array( total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_on' AND course_id = 5" ), $nrows100(), $cs170->courses_on() ) );
$_GET = array( 'course' => 5 ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
page17( 'admin-on', $hc );
check( 'CA2: overview page: On notice, Turn off, open reviews of unassigned learners', array( true, true, true ), array( has( $hc, 'Teachers see only their own classrooms: On.' ), has( $hc, 'Turn off' ), has( $hc, 'Open reviews of learners without a classroom' ) ) );
$ur = cr17()->unassigned_reviews( 5 );
check( 'CA2: unassigned reviews only for learners without a classroom', array( true, array() ), array( count( $ur ) > 0, array_values( array_intersect( array_keys( $ur ), array_merge( $A, $B ) ) ) ) );

echo "--- Phase CA3: every route, by list and by direct address (teacher A = 30, teacher B = 31)\n";
CS170::bump();
// What a missing record answers, for comparison.
$miss = array(
	'learner' => out( ( function () { as_user( 30 ); return learner_view( 99999 ); } )() ),
	'thread'  => out( $thread( 30, 999999 ) ),
	'exam'    => out( $exlearn( 30, 99999 ) ),
	'mark'    => out( $exmark( 30, 999999 ) ),
	'report'  => out( $rpone( 30, 99999 ) ),
	'session' => out( $edit100( 30, 999999, $form100() ) ),
	'post'    => out( $reply( 30, 999999, 'SYNTHREPLY x' ) ),
	'file'    => ( function () { as_user( 30 ); return out( fc6()->file_permission( new WP_REST_Request( array( 'id' => 999999 ) ) ) ); } )(),
);
echo 'INFO  missing-record answers: ' . json_encode( $miss ) . "\n";
function lists17( $tu ) {
	global $mine, $counts, $cm, $posts, $cs100, $bell100, $grid, $roster, $exlist, $rplist;
	$o = array( 'teacher overview' => tov9( $tu ) );
	foreach ( SR170::tabs() as $tab ) { $o[ "queue $tab" ] = tq9( $tab, '', $tu ); }
	as_user( $tu ); $o['review overview'] = overview();
	foreach ( array( 'activity-1', 'activity-2', 'stage-1' ) as $k ) { as_user( $tu ); $o[ "cards $k" ] = cards( $k ); }
	$o['inbox'] = $mine( $tu, 'teacher' ); $o['inbox (own)'] = $mine( $tu ); $o['counts'] = $counts( $tu );
	$o['chapter counts'] = $cm( $tu, 'me_permission', 'get_chapter_counts', array( 'id' => 1 ) );
	$o['discussions'] = $posts( $tu, 5 ); $o['discussions waiting'] = $posts( $tu, 5, 'pending' );
	$o['live classes'] = $cs100( $tu, 5 ); $o['live classes past'] = $cs100( $tu, 5, 'past' );
	$o['notifications'] = $bell100( $tu );
	$o['badge grid'] = $grid( $tu ); $o['badge roster'] = $roster( $tu );
	$o['exam list'] = $exlist( $tu ); $o['reports'] = $rplist( $tu );
	return $o;
}
function direct17( $tu, $learner, $tid, $xid, $fid, $wid ) {
	global $thread, $send, $readt, $start, $exlearn, $exmark, $rpone, $rpsave, $award, $revoke;
	as_user( $tu ); $o = array( 'learner' => out( learner_view( $learner ) ) );
	as_user( $tu ); $c = cards( 'activity-1', array( 'learner' => $learner ) ); $o['cards ?learner'] = $c instanceof WP_REST_Response ? ( in_array( $learner, seen17( $c ), true ) ? 'shown' : 'none' ) : out( $c );
	$i = item_of( $learner, 'activity-1' );
	as_user( $tu ); $o['review'] = $i ? out( review( $i['id'], array( 'decision' => 'verify', 'comment' => '', 'lock_version' => $i['lock_version'], 'submission_id' => (int) $i['current_submission_id'] ) ) ) : 'no item';
	as_user( $tu ); $o['file'] = $fid ? out( fc6()->file_permission( new WP_REST_Request( array( 'id' => $fid ) ) ) ) : 'no file';
	$o['thread'] = $tid ? out( $thread( $tu, $tid ) ) : 'no thread';
	$o['send'] = $tid ? out( $send( $tu, $tid, 'SYNTHMSG teacher', 'rid-ca-' . $tu . '-' . $tid . '-' . mt_rand() ) ) : 'no thread';
	$o['read'] = $tid ? out( $readt( $tu, $tid ) ) : 'no thread';
	$o['start'] = $i ? out( $start( $tu, $i['id'], 'test' ) ) : 'no item';
	$o['exam learner'] = out( $exlearn( $tu, $learner ) );
	$o['exam marking'] = $xid ? out( $exmark( $tu, $xid ) ) : 'no attempt';
	$o['report'] = out( $rpone( $tu, $learner ) );
	$o['report save'] = out( $rpsave( $tu, $learner, array( 'summary' => 'Synthetic summary text for a scope check.' ) ) );
	$o['award'] = out( $award( $tu, $learner ) );
	$o['revoke'] = $wid ? out( $revoke( $tu, $wid, 'Synthetic scope check reason.' ) ) : 'no award';
	return $o;
}
$refused = function ( $d ) { $bad = array(); foreach ( $d as $k => $v ) { if ( ( is_array( $v ) && in_array( $v[0], array( 200, 201 ), true ) ) || 'shown' === $v || true === $v ) { $bad[] = $k; } } return $bad; };
$nsend = total( 'SELECT COUNT(*) FROM wp_tq_messages' ); $naw = total( 'SELECT COUNT(*) FROM wp_tq_awards' ); $nrn = total( 'SELECT COUNT(*) FROM wp_tq_report_notes' );
foreach ( lists17( 30 ) as $k => $res ) { leak17( "CA3: teacher A, $k: nothing about B or unassigned learners", $res, array_merge( $B, $U ) ); }
foreach ( lists17( 31 ) as $k => $res ) { leak17( "CA3: teacher B, $k: nothing about A or unassigned learners", $res, array_merge( $A, $U ) ); }
check( 'CA3: teacher A lists A learners (overview)', array( 102, 122 ), array_values( array_intersect( seen17( $roster( 30 ) ), $A ) ) );
check( 'CA3: teacher B lists B learners (overview)', $B, array_values( array_intersect( seen17( $roster( 31 ) ), $B ) ) );
foreach ( array( array( 104, $T104, 0, 0, 0 ), array( 107, 0, 0, $F107, 0 ), array( 110, 0, $X110, 0, 0 ), array( 125, $T125, 0, 0, $W125 ) ) as $x ) {
	$d = direct17( 30, $x[0], $x[1], $x[2], $x[3], $x[4] );
	check( "CA3: teacher A, direct addresses of B learner {$x[0]}: all refused", array(), $refused( $d ) );
	check( "CA3: teacher A, learner {$x[0]}: refused like a missing record", array( $miss['learner'], $miss['exam'], $miss['report'] ), array( $d['learner'], $d['exam learner'], $d['report'] ) );
	if ( $x[1] ) { check( "CA3: teacher A, thread of {$x[0]}: like a missing thread", $miss['thread'], $d['thread'] ); }
	if ( $x[2] ) { check( "CA3: teacher A, exam marking of {$x[0]}: like missing", $miss['mark'], $d['exam marking'] ); }
	if ( $x[3] ) { check( "CA3: teacher A, file of {$x[0]}: like missing", $miss['file'], $d['file'] ); }
}
$d = direct17( 31, 102, $T102, $X102, 0, 0 );
check( 'CA3: teacher B, direct addresses of A learner 102: all refused', array(), $refused( $d ) );
$d = direct17( 31, 122, 0, 0, $F122, 0 );
check( 'CA3: teacher B, file of A learner 122: refused', array(), $refused( $d ) );
$d = direct17( 30, 111, 0, $X111, 0, 0 );
check( 'CA3: teacher A, unassigned learner 111 (exam): refused', array(), $refused( $d ) );
check( 'CA3: refusals wrote nothing (messages, awards, report notes)', array( $nsend, $naw, $nrn ), array( total( 'SELECT COUNT(*) FROM wp_tq_messages' ), total( 'SELECT COUNT(*) FROM wp_tq_awards' ), total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ) ) );
check( 'CA3: teacher B opens own learners (learner, thread, file, exam, report)', array( 200, 200, $f107off, 200, 200 ), array( st17( ( function () { as_user( 31 ); return learner_view( 125 ); } )() ), st17( $thread( 31, $T104 ) ), ( function () use ( $F107 ) { as_user( 31 ); return true === fc6()->file_permission( new WP_REST_Request( array( 'id' => $F107 ) ) ) ? 'ok' : 'no'; } )(), st17( $exlearn( 31, 110 ) ), st17( $rpone( 31, 125 ) ) ) );
check( 'CA3: teacher A opens own learners (learner, thread, file, exam marking)', array( 200, 200, 'ok', 200 ), array( st17( ( function () { as_user( 30 ); return learner_view( 102 ); } )() ), st17( $thread( 30, $T102 ) ), ( function () use ( $F122 ) { as_user( 30 ); return true === fc6()->file_permission( new WP_REST_Request( array( 'id' => $F122 ) ) ) ? 'ok' : 'no'; } )(), st17( $exmark( 30, $X102 ) ) ) );
check( 'CA3: administrator with private access sees everyone', true, ! array_diff( array( 101, 102, 125 ), seen17( $roster( 41 ) ) ) );
check( 'CA3: administrator without private access: limited like a teacher with no classroom', array(), seen17( $roster( 40 ) ) );
check( 'CA3: instructor C (no classroom) sees nobody', array( array(), array() ), array( seen17( $roster( 33 ) ), seen17( $exlist( 33 ) ) ) );
check( 'CA3: learners keep their own work, thread and badges', array( 200, 200, 200 ), array( st17( learner_open( 125 ) ), st17( $thread( 125, $T125 ) ), st17( $mybg( 125 ) ) ) );
check( 'CA3: learner without a classroom keeps access (work 200)', 200, st17( learner_open( 101 ) ) );
check( 'CA3: exam summary counts only own learners (A: 102 waiting; B: none)', array( 1, 0 ), ( function () use ( $chapters ) { as_user( 30 ); $a = EST130::service()->summary( $chapters->find( 1 ) )['waiting']; as_user( 31 ); $b = EST130::service()->summary( $chapters->find( 1 ) )['waiting']; return array( $a, $b ); } )() );

echo "--- Phase CA4: messages, discussions, live classes and notifications go to the right classroom\n";
$m31 = $note( 31, 'message_new' ); $m30 = $note( 30, 'message_new' );
$r = $send( 125, $T125, 'SYNTHMSG from learner 125', 'rid-ca-125-1' );
check( 'CA4: learner 125 message: teacher B notified, teacher A not', array( true, $m31 + 1, $m30 ), array( in_array( st17( $r ), array( 200, 201 ), true ), $note( 31, 'message_new' ), $note( 30, 'message_new' ) ) );
leak17( 'CA4: teacher A inbox: nothing of 125', $mine( 30, 'teacher' ), array( 125 ) );
$p125 = $newpost( 125, 5, 'Synthetic room question', 'SYNTHPOST room B question body' );
$P125 = $p125 instanceof WP_REST_Response ? (int) $p125->data['post']['id'] : 0;
check( 'CA4: learner 125 topic belongs to classroom B', $RB, total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_posts WHERE id = $P125" ) );
check( 'CA4: teacher B sees it waiting, teacher A does not', array( true, false ), array( in_array( $P125, (array) $ids( $posts( 31, 5, 'pending' ) ), true ), in_array( $P125, (array) $ids( $posts( 30, 5, 'pending' ) ), true ) ) );
check( 'CA4: teacher A cannot moderate or reply (like missing)', array( 404, $miss['post'] ), array( st17( $mod( 30, $P125, 'approve' ) ), out( $reply( 30, $P125, 'SYNTHREPLY a' ) ) ) );
check( 'CA4: teacher B approves', 200, st17( $mod( 31, $P125, 'approve' ) ) );
check( 'CA4: approved: learner 104 (B) reads it, learner 102 (A) and 101 (none) do not', array( true, false, false ), array( in_array( $P125, (array) $ids( $posts( 104, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 102, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 101, 5 ) ), true ) ) );
check( 'CA4: whole-course topics stay readable by everyone', true, (bool) array_intersect( (array) $ids( $posts( 102, 5 ) ), (array) $ids( $posts( 104, 5 ) ) ) );
$pt = $newpost( 30, 5, 'Synthetic teacher A topic', 'SYNTHPOST teacher A body text' );
$PT = $pt instanceof WP_REST_Response ? (int) $pt->data['post']['id'] : 0;
check( 'CA4: teacher A topic goes to classroom A', $RA, total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_posts WHERE id = $PT" ) );
$s = $plan100( 31, 5, $form100( array( 'date' => '2027-01-14', 'request_id' => 'req-ca-b-1', 'title' => 'Synthetic class B' ) ) );
$SB = $s instanceof WP_REST_Response ? (int) $s->data['session']['id'] : 0;
check( 'CA4: teacher B plans a class: classroom B, no MeetMirror copy', array( $RB, 0 ), array( total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_sessions WHERE id = $SB" ), total( "SELECT COUNT(*) FROM wp_posts WHERE post_type = 'tutor-google-meet' AND post_title = 'Synthetic class B'" ) ) );
$sa = $plan100( 30, 5, $form100( array( 'date' => '2027-01-15', 'request_id' => 'req-ca-a-1', 'title' => 'Synthetic class A', 'classroom' => $RB ) ) );
$SA = $sa instanceof WP_REST_Response ? (int) $sa->data['session']['id'] : 0;
check( 'CA4: teacher A asking for classroom B gets classroom A', $RA, total( "SELECT COALESCE(classroom_id, 0) FROM wp_tq_sessions WHERE id = $SA" ) );
$sids = function ( $r ) { return $r instanceof WP_REST_Response ? array_map( function ( $x ) { return (int) $x['id']; }, $r->data['sessions'] ) : array(); };
check( 'CA4: class B: listed for B learners and teacher B only', array( true, true, false, false ), array( in_array( $SB, $sids( $cs100( 125, 5 ) ), true ), in_array( $SB, $sids( $cs100( 31, 5 ) ), true ), in_array( $SB, $sids( $cs100( 102, 5 ) ), true ), in_array( $SB, $sids( $cs100( 30, 5 ) ), true ) ) );
check( 'CA4: teacher A cannot edit or cancel class B (like missing)', array( $miss['session'], 404 ), array( out( $edit100( 30, $SB, $form100( array( 'request_id' => 'req-ca-e' ) ) ) ), st17( $cancel100( 30, $SB ) ) ) );
check( 'CA4: whole-course classes still listed for everyone', true, in_array( 1, $sids( $cs100( 102, 5 ) ), true ) && in_array( 1, $sids( $cs100( 125, 5 ) ), true ) );
check( 'CA4: whole-course class read-only for limited teachers', false, ( function ( $r ) { foreach ( $r->data['sessions'] as $x ) { if ( 1 === (int) $x['id'] ) { return $x['editable']; } } return null; } )( $cs100( 30, 5 ) ) );
check( 'CA4: class B live notification only to B learners', array( true, false ), array( (bool) $nrows100( "user_id = 125 AND ref_id = $SB AND type LIKE 'session%'" ), (bool) $nrows100( "user_id = 102 AND ref_id = $SB AND type LIKE 'session%'" ) ) );
$bn = $bell100( 30 );
check( 'CA4: teacher A bell: unread count has nothing hidden', $nrows100( 'user_id = 30 AND read_at IS NULL' ), (int) $bn->data['unread'] );
leak17( 'CA4: teacher A bell: nothing about B or unassigned learners', $bn, array_merge( $B, $U ) );

echo "--- Phase CA5: the teacher bar and Home\n";
$bar = function ( $uid ) use ( $access ) { as_user( $uid ); ob_start(); $h = CB170::html( ( new CB170( $access ) )->data( 5 ), 'https://example.test/p/77/?tq_view=teacher' ); return ob_get_clean() . $h; };
$b30 = $bar( 30 );
page17( 'bar-one', $b30 ); page17( 'bar-none', $bar( 33 ) );
check( 'CA5: one classroom: name, time and count, no selector', array( true, true, true, false ), array( has( $b30, '<b>VR 01</b>' ), has( $b30, 'Tuesday' ), has( $b30, '2 learners' ), has( $b30, '<select' ) ) );
check( 'CA5: no classroom: the message', true, has( $bar( 33 ), 'You have no assigned classroom yet.' ) );
check( 'CA5: administrator with private access: no bar', '', $bar( 41 ) );
as_user( 40 );
cr17()->create( 5, array( 'name' => 'VR 03', 'teacher_id' => 30, 'state' => 'ready', 'rotation_order' => 3, 'weekday' => '6', 'start_time' => '09:00', 'end_time' => '10:00' ), op17( 'c' ), 'n' );
$RC = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 03'" );
check( 'CA5: second classroom for teacher A; move 122 there', true, cr17()->move( 5, 122, $RC, op17( 'm122' ), tok17(), 'n' )['ok'] );
$b30 = $bar( 30 );
page17( 'bar-two', $b30 );
check( 'CA5: two classrooms: My classrooms selector with both', array( true, true, true, true ), array( has( $b30, 'My classrooms' ), has( $b30, 'All my classrooms' ), has( $b30, 'VR 01 · Tuesday' ), has( $b30, 'VR 03 · Saturday' ) ) );
$_POST = array( '_tqnonce' => 'n', 'course' => 5, 'room' => $RC, 'back' => 'https://example.test/p/77/?tq_view=teacher' );
try { as_user( 30 ); ( new CB170( $access ) )->handle(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); } $_POST = array();
check( 'CA5: choice saved, back to the page', array( 'redirect', $RC, 'https://example.test/p/77/?tq_view=teacher' ), array( $r, $cs170->choice( 5, 30 ), $GLOBALS['redirect'] ) );
check( 'CA5: chosen classroom: lists show only 122', array( array( 122 ), array( 122 ) ), array( array_values( array_intersect( seen17( $roster( 30 ) ), $L ) ), array_values( array_intersect( seen17( $exlist( 30 ) ), $L ) ) ) );
check( 'CA5: chosen classroom: 102 still reachable by address (own classroom)', 200, st17( ( function () { as_user( 30 ); return learner_view( 102 ); } )() ) );
check( 'CA5: a classroom the teacher does not lead cannot be chosen (choice kept)', $RC, ( function () use ( $cs170, $RB ) { $cs170->set_choice( 5, 30, $RB ); return $cs170->choice( 5, 30 ); } )() );
$cs170->set_choice( 5, 30, 0 );
check( 'CA5: a saved choice that is no longer valid is ignored', 0, ( function () use ( $cs170, $RB ) { update_user_meta( 30, CS170::CHOICE_META, array( 5 => $RB ) ); CS170::bump(); return $cs170->choice( 5, 30 ); } )() );
update_user_meta( 30, CS170::CHOICE_META, array() ); CS170::bump();
$hp = ( function () use ( $h170 ) { as_user( 102 ); return $h170()->panel( 5, 1 ); } )();
ob_start(); echo ( new HV100() )->panel( $hp, 'Ana', 'https://example.test/dashboard/' ); page17( 'home-class', ob_get_clean() );
$card = array_values( array_filter( (array) $hp['cards'], function ( $c ) { return 'classroom' === $c['type']; } ) );
check( 'CA5: learner Home: Your class card with classroom, teacher and time', array( 'VR 01', 'Synthetic Teacher A', true ), array( $card[0]['info']['classroom'] ?? null, $card[0]['info']['teacher'] ?? null, has( (string) ( $card[0]['info']['time'] ?? '' ), 'Tuesday' ) ) );
check( 'CA5: learner Home: next class is whole-course or own classroom (never class B)', true, isset( $card[0]['info']['next_session'] ) && 'Synthetic class B' !== $card[0]['info']['next_session']['title'] );
$hp = ( function () use ( $h170 ) { as_user( 101 ); return $h170()->panel( 5, 1 ); } )();
ob_start(); echo ( new HV100() )->panel( $hp, 'Ben', 'https://example.test/dashboard/' ); page17( 'home-noclass', ob_get_clean() );
$card = array_values( array_filter( (array) $hp['cards'], function ( $c ) { return 'classroom' === $c['type']; } ) );
check( 'CA5: learner without classroom: card without info (the soon message)', array( 1, true, null ), array( count( $card ), array_key_exists( 'info', $card[0] ?? array() ), $card[0]['info'] ?? null ) );
check( 'CA5: ClassroomInfo (parents, read-only): 125 = VR 02, teacher B, a next class that is not class A', array( 'VR 02', 'Synthetic Teacher B', true ), ( function () { $i = CI170::for_learner( 125, 5 ); return array( $i['classroom'] ?? null, $i['teacher'] ?? null, isset( $i['next_session']['title'] ) && 'Synthetic class A' !== $i['next_session']['title'] ); } )() );
check( 'CA5: ClassroomInfo: only the documented keys, no join link', array( 'classroom', 'course_id', 'next_session', 'teacher', 'time' ), ( function () { $k = array_keys( (array) CI170::for_learner( 125, 5 ) ); sort( $k ); return $k; } )() );
check( 'CA5: ClassroomInfo: no classroom = null', null, CI170::for_learner( 101, 5 ) );

echo "--- Phase CA6: Tutor pages for a limited teacher\n";
$guard = function ( $uid ) use ( $adapter, $access, $chapters ) { as_user( $uid ); return new TG170( $adapter, $access, new TeacherNav( $adapter, $chapters, $access ) ); };
$front = function ( $uid, $slug ) use ( $guard ) { global $wp_query; $keep = $wp_query; $wp_query = (object) array( 'query_vars' => array( 'tutor_dashboard_page' => $slug ) ); $GLOBALS['redirect'] = ''; try { $guard( $uid )->front_redirect(); $r = ''; } catch ( TQ_Exit $e ) { $r = $GLOBALS['redirect']; } $wp_query = $keep; return $r; };
$admin = function ( $uid, $page ) use ( $guard ) { $_GET = array( 'page' => $page ); $GLOBALS['redirect'] = ''; try { $guard( $uid )->admin_redirect(); $r = ''; } catch ( TQ_Exit $e ) { $r = $GLOBALS['redirect']; } $_GET = array(); return $r; };
foreach ( array( 'students', 'quiz-attempts', 'assignments', 'question-answer', 'analytics' ) as $slug ) {
	check( "CA6: teacher A, Tutor $slug: to Class overview with the notice", true, (bool) preg_match( '#tq_notice=tutor\#tq-teacher$#', $front( 30, $slug ) ) );
}
check( 'CA6: my-courses and announcements stay', array( '', '' ), array( $front( 30, 'my-courses' ), $front( 30, 'announcements' ) ) );
check( 'CA6: admin with private access: no redirect', '', $front( 41, 'quiz-attempts' ) );
foreach ( array( 'tutor-students', 'tutor_quiz_attempts', 'question_answer', 'tutor_analytics', 'tutor-assignments' ) as $pg ) {
	check( "CA6: wp-admin $pg: redirected", true, '' !== $admin( 30, $pg ) );
}
check( 'CA6: Tutor AJAX not blocked here (reported)', '', ( function () use ( $admin ) { $GLOBALS['ajax'] = true; $r = $admin( 30, 'tutor_quiz_attempts' ); $GLOBALS['ajax'] = false; return $r; } )() );
$_GET = array( 'tq_notice' => 'tutor' );
check( 'CA6: the short message on the Class overview bar', true, has( $bar( 30 ), 'That Tutor page lists every learner' ) );
$_GET = array();
$GLOBALS['removed_sub'] = array(); $guard( 30 )->admin_menu();
check( 'CA6: wp-admin menu entries removed', true, in_array( 'tutor_quiz_attempts', $GLOBALS['removed_sub'], true ) && in_array( 'question_answer', $GLOBALS['removed_sub'], true ) );

echo "--- Phase CA7: move a learner (104 from B to A); saved links of the old teacher\n";
$tabs7 = array(); foreach ( array( 'wp_tq_items', 'wp_tq_submissions', 'wp_tq_reviews', 'wp_tq_messages', 'wp_tq_awards', 'wp_tq_exam_attempts', 'wp_tq_files', 'wp_tq_threads', 'wp_tq_posts', 'wp_tq_replies' ) as $t ) { if ( $wpdb->get_var( "SHOW TABLES LIKE '$t'" ) ) { $tabs7[] = $t; } }
$snap7 = function () use ( $tabs7 ) { global $wpdb; $o = array(); foreach ( $tabs7 as $t ) { $o[ $t ] = md5( json_encode( $wpdb->get_results( "SELECT * FROM $t ORDER BY id", ARRAY_A ) ) ); } return $o; };
$cn = function ( $uid ) use ( $nrows100 ) { return $nrows100( "user_id = $uid AND type = 'classroom_changed'" ); };
$c0 = array( $cn( 104 ), $cn( 30 ), $cn( 31 ), $cn( 102 ) );
$send( 104, $T104, 'SYNTHMSG before the move', 'rid-ca-104-1' ); // An unread notification for teacher B about 104.
check( 'CA7: teacher B had an unread note about 104', true, $nrows100( "user_id = 31 AND type = 'message_new' AND ref_id = $T104 AND read_at IS NULL" ) > 0 );
$keep7 = $snap7(); $m0 = count( $GLOBALS['mails'] );
as_user( 40 ); $op7 = op17( 'm104' ); $mv = cr17()->move( 5, 104, $RA, $op7, tok17(), 'n' );
check( 'CA7: moved', true, $mv['ok'] );
$n7 = $nrows100();
$mv2 = cr17()->move( 5, 104, $RA, $op7, tok17(), 'n' );
check( 'CA7: retry of the same operation: one saved move, no second notification', array( true, true, $n7, 1 ), array( $mv2['ok'], ! empty( $mv2['repeat'] ), $nrows100(), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'moved' AND learner_id = 104" ) ) );
$now7 = $snap7();
check( 'CA7: everything stays with the learner (authors, times unchanged)', $keep7, $now7 );
$d = direct17( 31, 104, $T104, 0, 0, 0 );
check( 'CA7: old teacher B, saved links to 104: all refused', array(), $refused( $d ) );
check( 'CA7: old teacher B: thread like missing', $miss['thread'], $d['thread'] );
foreach ( lists17( 31 ) as $k => $res ) { leak17( "CA7: old teacher B, $k: nothing about 104", $res, array( 104 ) ); }
check( 'CA7: old teacher B: unread note about 104 marked read (kept)', array( 0, true ), array( $nrows100( "user_id = 31 AND type = 'message_new' AND ref_id = $T104 AND read_at IS NULL" ), $nrows100( "user_id = 31 AND type = 'message_new' AND ref_id = $T104" ) > 0 ) );
check( 'CA7: new teacher A sees 104 at once (learner, thread, inbox)', array( 200, 200, true ), array( st17( ( function () { as_user( 30 ); return learner_view( 104 ); } )() ), st17( $thread( 30, $T104 ) ), in_array( 104, seen17( $mine( 30, 'teacher' ) ), true ) ) );
check( 'CA7: one in-app note each: learner, new teacher, old teacher; none for others', array( $c0[0] + 1, $c0[1] + 1, $c0[2] + 1, $c0[3] ), array( $cn( 104 ), $cn( 30 ), $cn( 31 ), $cn( 102 ) ) );
check( 'CA7: no e-mail', $m0, count( $GLOBALS['mails'] ) );
$s104 = $sids( $cs100( 104, 5 ) );
check( 'CA7: moved learner sees classroom A classes, not classroom B', array( true, false ), array( in_array( $SA, $s104, true ), in_array( $SB, $s104, true ) ) );
check( 'CA7: moved learner sees the new room topics, not the old one', array( true, false ), array( in_array( $PT, (array) $ids( $posts( 104, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 104, 5 ) ), true ) ) );

echo "--- Phase CA8: change a teacher (VR 01: 30 -> 33); then classroom B needs a teacher\n";
tick( 120 ); // A new minute (notifications about one classroom are kept once per minute).
$c0 = array( $cn( 30 ), $cn( 33 ), $cn( 102 ), $cn( 104 ), $cn( 125 ) );
$ver = total( "SELECT version FROM wp_tq_classrooms WHERE id = $RA" );
as_user( 40 ); $ct = cr17()->change_teacher( $RA, 33, $ver, op17( 'ct' ), 'n' );
check( 'CA8: teacher changed', true, $ct['ok'] );
$d = direct17( 30, 102, $T102, $X102, 0, 0 );
check( 'CA8: old teacher A, saved links to 102: all refused', array(), $refused( $d ) );
$d = direct17( 30, 104, $T104, 0, 0, 0 );
check( 'CA8: old teacher A, saved links to 104: all refused', array(), $refused( $d ) );
check( 'CA8: old teacher A still has VR 03 (122)', array( 122 ), array_values( array_intersect( seen17( $roster( 30 ) ), $L ) ) );
check( 'CA8: new teacher C sees 102 and 104 at once', array( 200, 200, 200 ), array( st17( ( function () { as_user( 33 ); return learner_view( 102 ); } )() ), st17( $thread( 33, $T104 ) ), st17( $exmark( 33, $X102 ) ) ) );
check( 'CA8: notes: new teacher, old teacher, each learner of the room; not others', array( $c0[0] + 1, $c0[1] + 1, $c0[2] + 1, $c0[3] + 1, $c0[4] ), array( $cn( 30 ), $cn( 33 ), $cn( 102 ), $cn( 104 ), $cn( 125 ) ) );
leak17( 'CA8: old teacher A bell: nothing about 102 or 104 any more', $bell100( 30 ), array( 102, 104 ) );
$ver = total( "SELECT version FROM wp_tq_classrooms WHERE id = $RB" );
as_user( 40 ); $ct = cr17()->change_teacher( $RB, 0, $ver, op17( 'ct0' ), 'n' );
check( 'CA8: classroom B without a teacher', array( true, 0 ), array( $ct['ok'], total( "SELECT COALESCE(teacher_id, 0) FROM wp_tq_classrooms WHERE id = $RB" ) ) );
check( 'CA8: needs teacher: join link hidden for B learners (class listed)', '', ( function ( $r ) use ( $SB ) { foreach ( $r->data['sessions'] as $x ) { if ( $SB === (int) $x['id'] ) { return $x['url']; } } return 'missing'; } )( $cs100( 125, 5 ) ) );
check( 'CA8: whole-course join link still shown', true, ( function ( $r ) { foreach ( $r->data['sessions'] as $x ) { if ( 1 === (int) $x['id'] ) { return '' !== $x['url']; } } return false; } )( $cs100( 125, 5 ) ) );
check( 'CA8: needs teacher: placements stop', false, cr17()->place_exception( 5, $RB, array( 101 ), 'Synthetic', op17( 'nt' ), tok17(), 'n' )['ok'] );
$d = direct17( 31, 107, 0, 0, $F107, 0 );
check( 'CA8: former teacher B: saved links and attachment of 107 refused', array(), $refused( $d ) );
check( 'CA8: former teacher B sees none of B', array(), array_values( array_intersect( seen17( $roster( 31 ) ), $L ) ) );
check( 'CA8: admins see B learners (private access)', true, ! array_diff( array( 110, 125 ), seen17( $roster( 41 ) ) ) );
check( 'CA8: learner Home: teacher empty (the soon line)', '', ( function () { $i = CI170::for_learner( 125, 5 ); return $i['teacher'] ?? 'x'; } )() );

echo "--- Phase CA9: 100 learners, query counts\n";
for ( $u = 3001; $u <= 3100; $u++ ) { person( $u, sprintf( 'Bulk Learner %d', $u ) ); enrol( $u, 5 ); }
as_user( 40 );
foreach ( array_chunk( range( 3001, 3100 ), 25 ) as $i => $chunk ) {
	cr17()->create( 5, array( 'name' => 'VR 1' . $i, 'teacher_id' => 30, 'state' => 'ready', 'rotation_order' => 10 + $i ), op17( 'bulk' . $i ), 'n' );
	$rid = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 1$i'" );
	cr17()->place_exception( 5, $rid, $chunk, 'Synthetic bulk', op17( 'bp' . $i ), tok17(), 'n' );
}
check( 'CA9: 100 bulk learners placed with teacher A', 100, total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE learner_id BETWEEN 3001 AND 3100' ) );
CS170::bump(); $n0 = count( $wpdb->log ); tov9( 30 ); $qon = count( $wpdb->log ) - $n0;
CS170::bump(); $n0 = count( $wpdb->log ); as_user( 30 ); $access->learner_scope( 5 ); $access->learner_scope( 5 ); $access->in_scope( 5, 3050 ); $qscope = count( $wpdb->log ) - $n0;
echo "INFO  teacher overview queries, switch on, 101 learners in scope: $qon; learner_scope x2 + in_scope: $qscope\n";
check( 'CA9: learner_scope: few queries, cached per request', true, $qscope <= 4 );
$cs170->set( 5, false, 40 ); CS170::bump(); $n0 = count( $wpdb->log ); tov9( 30 ); $qoff = count( $wpdb->log ) - $n0; $cs170->set( 5, true, 40 ); CS170::bump();
echo "INFO  teacher overview queries, switch off (131 learners): $qoff\n";
check( 'CA9: switch on adds at most 8 queries to the overview', true, $qon - $qoff <= 8 );

echo "--- Phase CA10: switch off = 0.15.0\n";
as_user( 40 ); $n10 = $nrows100(); $r = cr17()->set_switch( 5, false, 'n' );
check( 'CA10: turned off, history row, no notification', array( true, false, 1, $n10 ), array( $r['ok'], $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ), $nrows100() ) );
CS170::bump();
check( 'CA10: teacher A sees every learner again', true, ! array_diff( array( 101, 102, 104, 110, 125 ), seen17( $roster( 30 ) ) ) );
check( 'CA10: teacher A opens B learners by address again', array( 200, 200, 200 ), array( st17( ( function () { as_user( 30 ); return learner_view( 125 ); } )() ), st17( $thread( 30, $T125 ) ), st17( $exlearn( 30, 110 ) ) ) );
check( 'CA10: refusals back to 403 (outsider)', 403, st17( $thread( 160, $T104 ) ) );
check( 'CA10: no teacher bar, no Tutor redirect, no Home card', array( '', '', false ), array( $bar( 30 ), $front( 30, 'students' ), $has_card( 102 ) ) );
check( 'CA10: every class listed again for the teacher', true, in_array( $SB, $sids( $cs100( 30, 5 ) ), true ) );
check( 'CA10: placements kept', true, total( 'SELECT COUNT(*) FROM wp_tq_placements WHERE course_id = 5' ) >= 106 );
check( 'CA10: Home setting off check still passes', 'lang="en"', ( function () use ( $d93 ) { Settings::set_home_dashboard( false ); $r = $d93( 30, 'calendar', array( 'tq_demo' => '1' ) )->language_attributes( 'lang="en"' ); Settings::set_home_dashboard( true ); return $r; } )() );
$GLOBALS['clock'] = strtotime( '2026-12-01 08:00:00' );
