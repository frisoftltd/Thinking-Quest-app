<?php
/**
 * Plain PHP unit test for FileRules (evidence file names, types and sizes, 0.3.6).
 * Every file is a few synthetic bytes built in memory. No WordPress needed.
 *
 * Run: php tests/Unit/FileRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/FileRules.php';

use Tangnest\ThinkingQuest\Domain\FileRules as F;

$failures = 0;
$checks   = 0;

/**
 * @param string $name     Check name.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
function tq_check( $name, $expected, $actual ) {
	global $failures, $checks;
	$checks++;
	if ( $expected === $actual ) {
		echo 'PASS  ' . $name . PHP_EOL;
		return;
	}
	$failures++;
	echo 'FAIL  ' . $name . ' (expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . ')' . PHP_EOL;
}

/**
 * Runs check() on in-memory bytes.
 *
 * @param string $name  File name.
 * @param string $bytes Content.
 * @return array
 */
function tq_file( $name, $bytes ) {
	return F::check( $name, strlen( $bytes ), $bytes );
}

$png     = "\x89PNG\r\n\x1A\n" . str_repeat( "\0", 24 );
$jpg     = "\xFF\xD8\xFF\xE0" . str_repeat( "\0", 20 );
$project = '{"mode":"Blocks","workspace":"<xml></xml>","note":"Tour du parc é"}';
$python  = "def main():\n    drivetrain.drive_for(FORWARD, 200, MM)\n";

echo '--- File names' . PHP_EOL;
$n = function ( $name ) {
	$r = F::normalise_name( $name );
	return null === $r ? null : $r['name'];
};
tq_check( '.vrblocks kept', 'Route 1.vrblocks', $n( 'Route 1.vrblocks' ) );
tq_check( '.vrpython kept', 'maze.vrpython', $n( 'maze.vrpython' ) );
tq_check( '.vrblocks.txt saved as .vrblocks', 'Route 1.vrblocks', $n( 'Route 1.vrblocks.txt' ) );
tq_check( '.vrpython.txt saved as .vrpython', 'maze.vrpython', $n( 'maze.VRPYTHON.TXT' ) );
tq_check( 'extension lower-cased', 'shot.png', $n( 'shot.PNG' ) );
tq_check( '.jpeg kept', 'robot.jpeg', $n( 'robot.jpeg' ) );
tq_check( 'Windows path stripped', 'a.png', $n( 'C:\\Users\\x\\a.png' ) );
tq_check( 'Unix path stripped', 'b.png', $n( '../../etc/b.png' ) );
tq_check( 'control characters dropped', 'ab.png', $n( "a\x01b.png" ) );
tq_check( 'reserved characters dropped', 'ab.png', $n( 'a<>:"|?*b.png' ) );
tq_check( 'empty base becomes evidence', 'evidence.png', $n( '<>.png' ) );
tq_check( 'plain .txt refused', null, $n( 'notes.txt' ) );
tq_check( '.gif refused', null, $n( 'a.gif' ) );
tq_check( '.svg refused', null, $n( 'a.svg' ) );
tq_check( '.php refused', null, $n( 'shell.php' ) );
tq_check( '.png.php refused', null, $n( 'a.png.php' ) );
tq_check( 'no extension refused', null, $n( 'vrblocks' ) );
tq_check( 'empty name refused', null, $n( '' ) );
tq_check( 'invalid UTF-8 refused', null, $n( "a\xC3(.png" ) );
$long = F::normalise_name( str_repeat( 'é', 300 ) . '.vrblocks' );
tq_check( 'long name truncated to 120 characters', 120, mb_strlen( $long['name'], 'UTF-8' ) );
tq_check( 'long name keeps its extension', 'vrblocks', $long['ext'] );

echo '--- Content and size' . PHP_EOL;
$r = tq_file( 'shot.png', $png );
tq_check( 'png accepted', true, $r['ok'] );
tq_check( 'png mime', 'image/png', $r['mime'] );
tq_check( 'png kind', F::KIND_IMAGE, $r['kind'] );
tq_check( 'jpg accepted', true, tq_file( 'shot.jpg', $jpg )['ok'] );
tq_check( 'jpeg accepted, mime image/jpeg', 'image/jpeg', tq_file( 'shot.jpeg', $jpg )['mime'] );
$webp = 'RIFF' . pack( 'V', 20 ) . 'WEBPVP8 ' . str_repeat( "\0", 12 ); // 0.6.0, synthetic bytes.
$r    = tq_file( 'shot.webp', $webp );
tq_check( 'webp accepted', true, $r['ok'] );
tq_check( 'webp mime', 'image/webp', $r['mime'] );
tq_check( 'webp kind', F::KIND_IMAGE, $r['kind'] );
tq_check( 'webp extension upper case', 'shot.webp', tq_file( 'shot.WEBP', $webp )['name'] );
tq_check( 'RIFF without WEBP (a WAV) named .webp refused', F::ERROR_TYPE, tq_file( 'x.webp', 'RIFF' . pack( 'V', 20 ) . 'WAVEfmt ' . str_repeat( "\0", 12 ) )['error'] );
tq_check( 'png named .webp refused', F::ERROR_TYPE, tq_file( 'x.webp', $png )['error'] );
tq_check( 'webp named .png refused', F::ERROR_TYPE, tq_file( 'x.png', $webp )['error'] );
tq_check( 'too short for a webp refused', F::ERROR_TYPE, tq_file( 'x.webp', 'RIFF1234WEB' )['error'] );
$r = tq_file( 'route.vrblocks', $project );
tq_check( 'vrblocks project accepted', true, $r['ok'] );
tq_check( 'project kind', F::KIND_PROJECT, $r['kind'] );
tq_check( 'project mime', 'application/octet-stream', $r['mime'] );
tq_check( 'vrpython project accepted', true, tq_file( 'maze.vrpython', $python )['ok'] );
$r = tq_file( 'route.vrblocks.txt', $project );
tq_check( '.vrblocks.txt accepted', true, $r['ok'] );
tq_check( '.vrblocks.txt stored name', 'route.vrblocks', $r['name'] );
tq_check( 'text named .png refused', F::ERROR_TYPE, tq_file( 'x.png', 'hello' )['error'] );
tq_check( 'exe named .png refused', F::ERROR_TYPE, tq_file( 'x.png', "MZ\x90\0\3\0\0\0" )['error'] );
tq_check( 'png named .jpg refused', F::ERROR_TYPE, tq_file( 'x.jpg', $png )['error'] );
tq_check( 'jpg named .png refused', F::ERROR_TYPE, tq_file( 'x.png', $jpg )['error'] );
tq_check( 'png named .vrblocks refused (NUL bytes)', F::ERROR_TYPE, tq_file( 'x.vrblocks', $png )['error'] );
tq_check( 'project with a NUL byte refused', F::ERROR_TYPE, tq_file( 'x.vrblocks', "{\"a\":1}\0" )['error'] );
tq_check( 'project with invalid UTF-8 refused', F::ERROR_TYPE, tq_file( 'x.vrpython', "print('\xC3(')" )['error'] );
tq_check( 'gif refused', F::ERROR_TYPE, tq_file( 'x.gif', "GIF89a\1\0\1\0" )['error'] );
tq_check( 'empty file refused', F::ERROR_EMPTY, tq_file( 'x.png', '' )['error'] );
tq_check( 'negative size refused as empty', F::ERROR_EMPTY, F::check( 'x.png', -1, '' )['error'] );
tq_check( '5 MB + 1 byte refused before reading', F::ERROR_SIZE, F::check( 'x.png', F::MAX_BYTES + 1, null )['error'] );
$five = "\x89PNG\r\n\x1A\n" . str_repeat( "\0", F::MAX_BYTES - 8 );
tq_check( 'exactly 5 MB accepted', true, tq_file( 'big.png', $five )['ok'] );
tq_check( 'size that does not match the bytes refused', F::ERROR_TYPE, F::check( 'x.png', 999, $png )['error'] );
tq_check( 'missing content refused', F::ERROR_TYPE, F::check( 'x.png', 32, null )['error'] );
tq_check( 'refusal carries no name', '', tq_file( 'x.gif', 'a' )['name'] );

echo '--- Picker' . PHP_EOL;
tq_check( 'accept list (0.6.0: .webp)', '.vrblocks,.vrpython,.png,.jpg,.jpeg,.webp,.txt', F::ACCEPT );
tq_check( 'max is 5 MB', 5242880, F::MAX_BYTES );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
