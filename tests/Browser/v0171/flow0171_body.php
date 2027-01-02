echo "--- Phase AC (0.17.1): acceptance rows 2, 16, 18 and 20; the Turn off confirm page\n";
// Row 16: review by activity and the next learner stay in the chosen classroom (teacher A chooses VR 03 = learner 122).
$cs170->set_choice( 5, 30, $RC ); CS170::bump();
$bulk = function ( $res ) { return false !== strpos( json_encode( $res instanceof WP_REST_Response ? $res->data : $res ), 'Bulk Learner' ); };
$c1 = ( function () { as_user( 30 ); return cards( 'activity-1', array( 'filter' => 'all' ) ); } )();
$c2 = ( function () { as_user( 30 ); return cards( 'activity-2', array( 'filter' => 'all' ) ); } )();
check( 'AC row 16: cards by activity list only the chosen classroom (122), no bulk learner', array( array( 122 ), array( 122 ), false ), array( array_values( array_intersect( seen17( $c1 ), $L ) ), array_values( array_intersect( seen17( $c2 ), $L ) ), $bulk( $c1 ) || $bulk( $c2 ) ) );
$q16 = array(); foreach ( SR170::tabs() as $tab ) { $q16[ $tab ] = tq9( $tab, 'activity', 30 ); }
echo 'INFO  row 16 queues, learners seen per tab (ids): ' . json_encode( array_map( function ( $r ) use ( $L ) { return array( array_values( array_intersect( seen17( $r ), $L ) ), $r instanceof WP_REST_Response ? array_values( array_unique( array_column( (array) $r->data['rows'], 'key' ) ) ) : out( $r ) ); }, $q16 ) ) . "\n";
check( 'AC row 16: the chosen classroom learner is in the queues (not an empty list)', true, (bool) array_filter( $q16, function ( $r ) { return in_array( 122, seen17( $r ), true ); } ) );
check( 'AC row 16: activity queues (the next learner) only from the chosen classroom', array(), ( function () use ( $q16, $L, $bulk ) { $bad = array(); foreach ( $q16 as $tab => $res ) { if ( array_diff( array_intersect( seen17( $res ), $L ), array( 122 ) ) || $bulk( $res ) ) { $bad[] = $tab; } } return $bad; } )() );
check( 'AC row 16: queue rows keep the activity kind', array(), ( function () use ( $q16 ) { $bad = array(); foreach ( $q16 as $res ) { foreach ( (array) ( $res instanceof WP_REST_Response ? ( $res->data['rows'] ?? array() ) : array() ) as $row ) { if ( isset( $row['key'] ) && 0 !== strpos( $row['key'], 'activity-' ) ) { $bad[] = $row['key']; } } } return $bad; } )() );
$cs170->set_choice( 5, 30, 0 ); CS170::bump();

// Row 2: one classroom, one learner: 1/25, 24 open seats in it, the teacher sees one learner.
as_user( 40 );
$r2 = cr17()->create( 5, array( 'name' => 'VR 20', 'teacher_id' => 31, 'state' => 'ready', 'rotation_order' => 20 ), op17( 'r2' ), 'n' );
$R20 = total( "SELECT id FROM wp_tq_classrooms WHERE course_id = 5 AND name = 'VR 20'" );
$p2 = cr17()->place_exception( 5, $R20, array( 101 ), 'Synthetic one learner', op17( 'p2' ), tok17(), 'n' );
$ov2 = cr17()->overview( 5 );
check( 'AC row 2: one learner placed: 1/25, 24 open seats in the classroom', array( true, true, 1, 24 ), array( $r2['ok'], $p2['ok'], (int) $ov2['rooms'][ $R20 ]['count'], 25 - (int) $ov2['rooms'][ $R20 ]['count'] ) );
CS170::bump();
check( 'AC row 2: the teacher sees exactly that one learner (overview, roster, bar)', array( array( 101 ), array( 101 ), true ), array( array_values( array_intersect( seen17( tov9( 31 ) ), $L ) ), array_values( array_intersect( seen17( $roster( 31 ) ), $L ) ), has( $bar( 31 ), '1 learner' ) ) );
foreach ( lists17( 31 ) as $k => $res ) { leak17( "AC row 2: teacher B, $k: nothing but learner 101", $res, array_values( array_diff( $L, array( 101 ) ) ) ); }

// Row 18: two siblings in different classrooms: each child sees only their own classroom.
$sib = function ( $uid ) use ( $h170 ) { as_user( $uid ); $p = $h170()->panel( 5, 1 ); $c = array_values( array_filter( (array) $p['cards'], function ( $c ) { return 'classroom' === $c['type']; } ) ); return $c[0]['info']['classroom'] ?? null; };
check( 'AC row 18: sibling 102 Home card = VR 01, sibling 125 Home card = VR 02', array( 'VR 01', 'VR 02' ), array( $sib( 102 ), $sib( 125 ) ) );
check( 'AC row 18: ClassroomInfo per child (read-only, for the parent part later)', array( 'VR 01', 'VR 02' ), array( CI170::for_learner( 102, 5 )['classroom'] ?? null, CI170::for_learner( 125, 5 )['classroom'] ?? null ) );
check( 'AC row 18: each child sees only their own classroom classes and topics', array( false, false, false ), array( in_array( $SB, $sids( $cs100( 102, 5 ) ), true ), in_array( $SA, $sids( $cs100( 125, 5 ) ), true ), in_array( $P125, (array) $ids( $posts( 102, 5 ) ), true ) ) );

// Row 20: enrolment removed while the switch is on: seat freed and access gone; the work stays.
$items20 = md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items WHERE user_id = 122 ORDER BY id', ARRAY_A ) ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'cancel' WHERE post_author = 122 AND post_parent = 5 AND post_type = 'tutor_enrolled'" );
$ov20 = cr17()->overview( 5 ); CS170::bump();
check( 'AC row 20: enrolment ended: seat freed in VR 03, event written, work kept', array( 0, 0, 1, $items20 ), array( cr17()->repo()->classroom_of( 5, 122 ), (int) $ov20['rooms'][ $RC ]['count'], total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'enrolment_ended' AND learner_id = 122" ), md5( json_encode( $wpdb->get_results( 'SELECT * FROM wp_tq_items WHERE user_id = 122 ORDER BY id', ARRAY_A ) ) ) ) );
check( 'AC row 20: teacher A no longer lists or opens 122', array( array(), 404 ), array( array_values( array_intersect( seen17( $roster( 30 ) ), array( 122 ) ) ), st17( ( function () { as_user( 30 ); return learner_view( 122 ); } )() ) ) );
$wpdb->query( "UPDATE wp_posts SET post_status = 'completed' WHERE post_author = 122 AND post_parent = 5 AND post_type = 'tutor_enrolled'" ); CS170::bump();
check( 'AC row 20: re-enrolled learner comes back through Unassigned', 0, ( function () { cr17()->overview( 5 ); return cr17()->repo()->classroom_of( 5, 122 ); } )() );

// Part 2: Turn off asks first. The first click changes nothing; Turn off on the confirm page turns it off.
as_user( 40 ); $n10 = $nrows100(); $off0 = total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" );
$click = function ( $uid, array $post ) use ( $page170 ) { as_user( $uid ); $_POST = $post; try { $page170->handle_switch(); $r = 'no exit'; } catch ( TQ_Exit $e ) { $r = $e->getMessage(); } $_POST = array(); return $r; };
$_GET = array( 'course' => 5 ); ob_start(); $page170->render(); $hon = ob_get_clean(); $_GET = array();
check( 'AC Turn off: the overview button posts on=0 without the confirm field', array( true, false ), array( has( $hon, 'name="on" value="0"' ), has( $hon, 'name="confirmed"' ) ) );
check( 'AC Turn off: first click (the overview button) opens the confirm page, nothing changes', array( 'redirect', true, $off0, $n10 ), array( $click( 40, array( 'course' => 5, 'on' => 0, '_wpnonce' => 'n', 'op' => 'x' ) ), $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ), $nrows100() ) );
$_GET = array( 'course' => 5, 'view' => 'access_off' ); as_user( 40 ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
page17( 'admin-off-confirm', $hc );
check( 'AC Turn off: confirm page text, Turn off and Keep it on, confirm field, nonce', array( true, true, true, true, true, true, false ), array( has( $hc, 'Every instructor of the course sees all learners again' ), has( $hc, 'with their join links, become visible to the whole course' ), has( $hc, '>Turn off</button>' ), has( $hc, '>Keep it on</a>' ), has( $hc, 'name="confirmed" value="1"' ), has( $hc, '_wpnonce' ), has( $hc, 'Teachers see only their own classrooms: On.' ) ) );
check( 'AC Turn off: rendering the confirm page changes nothing', array( true, $off0 ), array( $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ) ) );
check( 'AC Turn off: an instructor cannot open the confirm page or turn it off', array( true, true, true ), array( 0 === strpos( ( function () use ( $page170 ) { as_user( 30 ); $_GET = array( 'course' => 5, 'view' => 'access_off' ); try { ob_start(); $page170->render(); ob_end_clean(); $r = 'shown'; } catch ( TQ_Exit $e ) { ob_end_clean(); $r = $e->getMessage(); } $_GET = array(); return $r; } )(), 'die:' ), 0 === strpos( $click( 30, array( 'course' => 5, 'on' => 0, 'confirmed' => 1, '_wpnonce' => 'n' ) ), 'die:' ), $cs170->is_on( 5 ) ) );
$GLOBALS['badnonce'] = true; $rb = $click( 40, array( 'course' => 5, 'on' => 0, 'confirmed' => 1, '_wpnonce' => 'n' ) ); $GLOBALS['badnonce'] = false;
check( 'AC Turn off: an expired form (bad nonce) is refused, still on', array( true, true ), array( 0 === strpos( $rb, 'die:' ), $cs170->is_on( 5 ) ) );
$r2c = $click( 40, array( 'course' => 5, 'on' => 0, 'confirmed' => 1, '_wpnonce' => 'n' ) );
$r = array( 'ok' => 'redirect' === $r2c && ! $cs170->is_on( 5 ) );
check( 'AC Turn off: second click (Turn off on the confirm page) turns it off', array( 'redirect', false, $off0 + 1 ), array( $r2c, $cs170->is_on( 5 ), total( "SELECT COUNT(*) FROM wp_tq_classroom_events WHERE type = 'access_off'" ) ) );
$_GET = array( 'course' => 5, 'view' => 'access_off' ); as_user( 40 ); ob_start(); $page170->render(); $hc = ob_get_clean(); $_GET = array();
check( 'AC Turn off: confirm page when already off says so, no form', array( true, false ), array( has( $hc, 'This is already off for this course.' ), has( $hc, 'name="confirmed"' ) ) );
