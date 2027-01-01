if ( ! function_exists( 'wp_kses' ) ) { function wp_kses( $s, $allowed ) { return strip_tags( (string) $s ); } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
$GLOBALS['ptype_cache'] = array();
echo "--- Forward again RF (0.13.0 code after the 0.12.0 run)\n";
Settings::set_home_dashboard( true );
check( 'RF: running code is 0.13.0 (target 18), examination active', array( 18, true ), array( Migrator::target_version(), \Tangnest\ThinkingQuest\Domain\ExamService::active() ) );
check( 'RF: maybe_migrate no-op at 18', true, ( new Migrator() )->maybe_migrate() );
$x0 = total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts' ); $a0 = total( 'SELECT COUNT(*) FROM wp_tq_exam_answers' ); $n0 = total( 'SELECT COUNT(*) FROM wp_tq_notifications' );
( new \Tangnest\ThinkingQuest\Install\Migrations\Migration018Exam() )->up();
check( 'RF: migration 18 again: rows kept, no notification sent', array( $x0, $a0, $n0 ), array( total( 'SELECT COUNT(*) FROM wp_tq_exam_attempts' ), total( 'SELECT COUNT(*) FROM wp_tq_exam_answers' ), total( 'SELECT COUNT(*) FROM wp_tq_notifications' ) ) );
$notes = new \Tangnest\ThinkingQuest\Domain\NotificationService( new \Tangnest\ThinkingQuest\Data\NotificationRepository() );
$svc = new \Tangnest\ThinkingQuest\Domain\ExamService( $adapter, $chapters, $items, new \Tangnest\ThinkingQuest\Data\ReviewRepository(), new \Tangnest\ThinkingQuest\Data\ExamRepository(), new \Tangnest\ThinkingQuest\Data\PrivateContentRepository(), $notes, $access );
\Tangnest\ThinkingQuest\Domain\ExamState::init( $svc );
$ec = new \Tangnest\ThinkingQuest\Rest\ExamController( $svc, $audit );
as_user( 110 );
$m = call( $ec, 'me_permission', 'get_mine', array(), null, array( 'chapter_id' => 1 ) );
check( 'RF: learner result still there (released, passed)', array( 200, 'released', true ), array( out( $m )[0], $m->data['current']['status'] ?? null, $m->data['current']['result']['passed'] ?? null ) );
as_user( 111 );
$m = call( $ec, 'me_permission', 'get_mine', array(), null, array( 'chapter_id' => 1 ) );
check( 'RF: retry draft still open', array( 200, 'draft', 2 ), array( out( $m )[0], $m->data['current']['status'] ?? null, $m->data['current']['number'] ?? null ) );
as_user( 30 );
check( 'RF: teacher list 200', 200, out( call( $ec, 'teacher_permission', 'get_list', array( 'id' => 1 ) ) )[0] );
as_user( 110 );
check( 'RF: learner work 200', 200, out( get_work() )[0] );
