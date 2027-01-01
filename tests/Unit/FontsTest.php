<?php
/**
 * Plain PHP unit test for 0.14.2 (one font): Frontend\Fonts and assets/src/styles/fonts.css.
 * Checks the shipped font files, the @font-face rules, the shell scope, the exclusions (program code,
 * icons, the WordPress toolbar), the inline copy with absolute font addresses, and that the shell-only
 * stylesheets use the shared variable. No WordPress needed: the few functions used are stubbed.
 *
 * Run: php tests/Unit/FontsTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
define( 'TQ_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );
define( 'TQ_PLUGIN_URL', 'https://example.test/wp-content/plugins/tangnest-thinking-quest/' );
define( 'TQ_VERSION', '0.0.0-test' );
$GLOBALS['tq_styles'] = array();
function esc_url_raw( $s ) {
	return (string) $s;
}
function wp_style_is( $handle, $list = 'enqueued' ) {
	return 'enqueued' === $list && isset( $GLOBALS['tq_styles'][ $handle ] );
}
function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['tq_styles'][ $handle ] = array( $src, $ver );
}

require dirname( __DIR__, 2 ) . '/src/Frontend/Fonts.php';

use Tangnest\ThinkingQuest\Frontend\Fonts;

$checks   = 0;
$failures = 0;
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

$root  = dirname( __DIR__, 2 ) . '/';
$css   = (string) file_get_contents( $root . Fonts::CSS );
$files = array( 'nunito-latin-wght-normal.woff2', 'nunito-latin-ext-wght-normal.woff2' );

echo '--- Font files' . PHP_EOL;
foreach ( $files as $f ) {
	$p = $root . 'assets/fonts/' . $f;
	tq_check( $f . ' is shipped and is WOFF2', array( true, 'wOF2' ), array( is_file( $p ), is_file( $p ) ? (string) file_get_contents( $p, false, null, 0, 4 ) : '' ) );
}
$lic = is_file( $root . 'assets/fonts/OFL-Nunito.txt' ) ? (string) file_get_contents( $root . 'assets/fonts/OFL-Nunito.txt' ) : '';
tq_check( 'licence text beside the fonts (.txt, kept in the zip)', array( true, true, true ), array( false !== strpos( $lic, 'SIL OPEN FONT LICENSE Version 1.1' ), false !== strpos( $lic, '@fontsource-variable/nunito 6.0.2' ), false !== strpos( $lic, 'Nunito Project Authors' ) ) );

echo '--- @font-face' . PHP_EOL;
preg_match_all( '/@font-face\s*\{([^}]*)\}/', $css, $faces );
tq_check( 'two @font-face rules (latin and latin-ext)', 2, count( $faces[1] ) );
$srcs = array();
foreach ( $faces[1] as $face ) {
	preg_match( '/url\(\.\.\/\.\.\/fonts\/([a-z-]+\.woff2)\)/', $face, $m );
	$srcs[] = isset( $m[1] ) ? $m[1] : '';
	tq_check( 'family "TQ Nunito", normal style, weight 200 1000, swap: ' . ( isset( $m[1] ) ? $m[1] : '?' ), array( true, true, true, true, true ), array( false !== strpos( $face, 'font-family: "TQ Nunito"' ), false !== strpos( $face, 'font-style: normal' ), false !== strpos( $face, 'font-weight: 200 1000' ), false !== strpos( $face, 'font-display: swap' ), false !== strpos( $face, 'unicode-range: U+0, U+D, U+20' ) ) );
}
sort( $srcs );
$want = $files;
sort( $want );
tq_check( 'the two files, addressed relative to the stylesheet', $want, $srcs );
tq_check( 'latin range includes basic Latin and Latin-1', true, (bool) preg_match( '/nunito-latin-wght-normal\.woff2\)[^;]*;\s*unicode-range: U\+0, U\+D, U\+20-7E, U\+A0-FF/', $css ) );
tq_check( 'no request to Google or any other host', array( 0, 0 ), array( preg_match_all( '/googleapis|gstatic|https?:/', $css ), preg_match_all( '/@import/', $css ) ) );

echo '--- Scope and exclusions' . PHP_EOL;
$scopes = array( 'body.tq-ws-shell', 'body.tq-ws-dash', 'body.tq-dash-learner' );
preg_match( '/((?:body\.[a-z-]+,\s*)+body\.[a-z-]+)\s*\{\s*--tq-font:\s*([^;]+);([^}]*)\}/', $css, $v );
tq_check( 'the variable is set only under the three shell body classes', $scopes, isset( $v[1] ) ? array_map( 'trim', explode( ',', $v[1] ) ) : array() );
tq_check( '--tq-font as in the brief', '"TQ Nunito", Nunito, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif', isset( $v[2] ) ? trim( $v[2] ) : '' );
tq_check( "Tutor's body, heading and toast fonts follow it", array( true, true, true ), isset( $v[3] ) ? array( false !== strpos( $v[3], '--tutor-font-family-body: var(--tq-font)' ), false !== strpos( $v[3], '--tutor-font-family-heading: var(--tq-font)' ), false !== strpos( $v[3], '--tutor-toast-font: var(--tq-font)' ) ) : array() );
preg_match( '/((?:body\.[a-z-]+ :not\([^)]*(?:\([^)]*\)[^)]*)*\),?\s*)+)\{\s*font-family: var\(--tq-font\) !important;\s*\}/', $css, $u );
$rule = isset( $u[1] ) ? $u[1] : '';
$heads = array();
preg_match_all( '/(body\.[a-z-]+) :not\(/', $rule, $hm );
tq_check( 'the forcing rule has the same three scopes', $scopes, $hm[1] );
foreach ( array( 'code, code *', 'pre, pre *', 'kbd, kbd *', 'samp, samp *', '.tq-ex__block, .tq-ex__block *', '.tq-test-panel__output, .tq-test-panel__output *', '[class^="tutor-icon-"], [class*=" tutor-icon-"]', '.dashicons, .dashicons-before', '#wpadminbar, #wpadminbar *' ) as $skip ) {
	tq_check( 'left out of every scope: ' . $skip, 3, substr_count( $rule, $skip ) );
}
tq_check( 'no selector outside the shell (no bare :root, html or body rule)', 0, preg_match_all( '/(^|\})\s*(:root|html|body)\s*[,{]/', $css ) );

echo '--- Fonts class' . PHP_EOL;
$inline = Fonts::inline();
tq_check( 'inline copy: absolute font addresses, no relative ones left', array( true, 0 ), array( false !== strpos( $inline, 'url(https://example.test/wp-content/plugins/tangnest-thinking-quest/assets/fonts/nunito-latin-wght-normal.woff2)' ), substr_count( $inline, '../../fonts/' ) ) );
tq_check( 'inline copy in its own style element', 0, strpos( $inline, '<style id="tq-fonts-inline-css">' ) );
tq_check( 'printed once per page', '', Fonts::inline() );
Fonts::enqueue();
tq_check( 'enqueue: our handle, the stylesheet address, the plugin version', array( TQ_PLUGIN_URL . 'assets/src/styles/fonts.css', TQ_VERSION ), $GLOBALS['tq_styles'][ Fonts::HANDLE ] );
tq_check( 'loaded() once enqueued', true, Fonts::loaded() );

echo '--- Stylesheets' . PHP_EOL;
foreach ( array( 'dashboard.css', 'lesson-shell.css', 'staff.css' ) as $f ) {
	$s = (string) file_get_contents( $root . 'assets/src/styles/' . $f );
	preg_match_all( '/font(?:-family)?\s*:[^;]*;/', $s, $decl );
	$plain = array_values( array_filter( $decl[0], function ( $d ) {
		return ! preg_match( '/inherit|var\(--tq-font|var\(--tutor-font-family-body\)/', $d ) && preg_match( '/Nunito|Inter|Segoe|system-ui|sans-serif/', $d );
	} ) );
	tq_check( $f . ' (shell only): every font list goes through --tq-font', array(), $plain );
}
$mono = array();
foreach ( glob( $root . 'assets/src/styles/*.css' ) as $f ) {
	if ( 'fonts.css' !== basename( $f ) && preg_match_all( '/monospace/', (string) file_get_contents( $f ) ) ) {
		$mono[] = basename( $f );
	}
}
sort( $mono );
tq_check( 'monospace only for program code (chapter.css, exam.css)', array( 'chapter.css', 'exam.css' ), $mono );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
