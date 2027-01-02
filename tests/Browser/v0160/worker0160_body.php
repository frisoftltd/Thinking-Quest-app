/* ---------------- 0.16.0 worker: one administrator's confirm, started at a given moment ---------------- */
// Usage: php worker0160.php <plugin dir> <job.json>
require __DIR__ . '/common0160.php';
$wpdb->raw( 'USE tq160' );
$GLOBALS['schema'] = 21;
$job = json_decode( file_get_contents( $argv[2] ), true );
as_user_w( (int) $job['uid'] );
function as_user_w( $u ) { $GLOBALS['uid'] = $u; }
$svc = cr_svc();
while ( microtime( true ) < (float) $job['start_at'] ) { usleep( 2000 ); }
if ( 'rounds' === $job['kind'] ) {
	$r = $svc->confirm_rounds( (int) $job['course'], $job['op'], $job['token'], $job['expected'], 'n' );
} else {
	$r = $svc->place_exception( (int) $job['course'], (int) $job['room'], $job['learners'], 'Synthetic reason', $job['op'], $job['token'], 'n' );
}
echo json_encode( array( 'ok' => $r['ok'], 'code' => $r['code'] ) );
