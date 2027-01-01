if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $allowed ) { return strip_tags( (string) $s ); } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
$GLOBALS['ptype_cache'] = array();
echo "--- Forward again RF (0.14.0 code after the 0.13.0 run)\n";
Settings::set_home_dashboard( true );
check( 'RF: running code is 0.14.0 (target 19), reports active', array( 19, true ), array( Migrator::target_version(), \Tangnest\ThinkingQuest\Domain\ReportService::active() ) );
check( 'RF: maybe_migrate no-op at 19', true, ( new Migrator() )->maybe_migrate() );
$r0 = total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' );
( new \Tangnest\ThinkingQuest\Install\Migrations\Migration019ReportNotes() )->up();
check( 'RF: migration 19 again: rows kept, no notification sent', array( $r0, $n0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_report_notes' ), total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) ) );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$es = new \Tangnest\ThinkingQuest\Domain\ExamService( $adapter, $chapters, $items, new \Tangnest\ThinkingQuest\Data\ReviewRepository(), new \Tangnest\ThinkingQuest\Data\ExamRepository(), new \Tangnest\ThinkingQuest\Data\PrivateContentRepository(), $notes, $access );
\Tangnest\ThinkingQuest\Domain\ExamState::init( $es );
$aw = new \Tangnest\ThinkingQuest\Data\AwardRepository();
$bs = new \Tangnest\ThinkingQuest\Domain\BadgeService( $adapter, $chapters, $content, $items, new \Tangnest\ThinkingQuest\Data\ReviewRepository(), $aw, $notes, $access );
\Tangnest\ThinkingQuest\Domain\BadgeState::init( $bs );
$rs = new \Tangnest\ThinkingQuest\Domain\ReportService( $bs, $content, $items, $aw, new \Tangnest\ThinkingQuest\Data\ReportNotesRepository() );
\Tangnest\ThinkingQuest\Domain\ReportState::init( $rs );
$rc = new \Tangnest\ThinkingQuest\Rest\ReportController( $rs, $audit );
as_user( 30 );
$l = call( $rc, 'teacher_permission', 'get_list', array( 'id' => 1 ) );
check( 'RF: reports list 200', 200, out( $l )[0] );
$o = call( $rc, 'teacher_permission', 'get_report', array( 'id' => 1, 'learner' => 111 ) );
$stored = (string) $wpdb->get_var( 'SELECT summary FROM wp_tq_report_notes WHERE learner_id = 111 AND chapter_id = 1' );
check( 'RF: the stored summary is still there', array( 200, true, $stored ), array( out( $o )[0], '' !== $stored, $o->data['report']['note']['summary'] ?? null ) );
$req = new WP_REST_Request( array( 'id' => 1, 'learner' => 111 ), array( 'summary' => 'Saved after the rollback.' ), array() ); $req->method = 'PUT';
check( 'RF: saving works again', array( 200, 'Saved after the rollback.' ), ( function () use ( $rc, $req ) { $r = true === $rc->teacher_permission( $req ) ? $rc->put_summary( $req ) : null; return array( out( $r )[0], $r->data['note']['summary'] ?? null ); } )() );
as_user( 110 );
check( 'RF: learner work 200', 200, out( get_work() )[0] );
