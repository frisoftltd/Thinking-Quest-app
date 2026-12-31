<?php
/**
 * Plain PHP unit test for 0.8.2: Domain\MenuRules (menu order) and Frontend\Home\DashboardChrome
 * (markup); 0.8.3: the same menu on the lesson page. No WordPress needed: the few escaping functions are stubbed. Synthetic values only.
 *
 * Run: php tests/Unit/MenuRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $s ) {
		return str_replace( array( '"', '<', '>' ), '', (string) $s );
	}
}
if ( ! function_exists( 'sanitize_html_class' ) ) {
	function sanitize_html_class( $s ) {
		return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $s );
	}
}

require dirname( __DIR__, 2 ) . '/src/Domain/MenuRules.php';
require dirname( __DIR__, 2 ) . '/src/Frontend/Home/DashboardChrome.php';

use Tangnest\ThinkingQuest\Domain\MenuRules as M;
use Tangnest\ThinkingQuest\Frontend\Home\DashboardChrome;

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

$urls   = array(
	'explore'  => 'https://example.test/courses/',
	'profile'  => 'https://example.test/dashboard/account/profile',
	'settings' => 'https://example.test/dashboard/account/settings',
	'logout'   => 'https://example.test/wp-login.php?action=logout&amp;_wpnonce=abc123',
);
$labels = array(
	'badges'   => 'My badges',
	'messages' => 'Messages',
	'live'     => 'Live Classes',
	'explore'  => 'Explore Courses',
	'profile'  => 'Profile',
	'settings' => 'Settings',
	'logout'   => 'Log out',
);
/**
 * @param string $title Title.
 * @param string $key   Key.
 * @return array
 */
function tq_item( $title, $key ) {
	return array(
		'title'       => $title,
		'url'         => 'https://example.test/dashboard/' . $key . '/',
		'icon'        => $key,
		'active_icon' => $key . '-fill',
	);
}
/**
 * @param array $entries Entries.
 * @return string Keys joined.
 */
function tq_keys( array $entries ) {
	return implode( ',', array_map( function ( $e ) { return $e['key']; }, $entries ) );
}

function tq_keys_arr( array $entries ) {
	return array_column( $entries, 'key' );
}

echo '--- staging-like menu (Tutor Pro Calendar, no live class add-on)' . PHP_EOL;
$staging = array(
	'index'             => tq_item( 'Home', 'index' ),
	'courses'           => tq_item( 'Courses', 'courses' ),
	'tq-tool-vault'     => tq_item( 'Tool Vault', 'tq-tool-vault' ),
	'discussions'       => tq_item( 'Discussions', 'discussions' ),
	'calendar'          => tq_item( 'Calendar', 'calendar' ),
	'retrieve-password' => tq_item( 'Retrieve Password', 'retrieve-password' ),
	'account'           => tq_item( 'Account', 'account' ),
);
$m = M::menu( $staging, $urls, $labels );
tq_check( 'main order as the pilot', 'index,courses,tq-tool-vault,my-badges,messages,live-classes,calendar,discussions,explore', tq_keys( $m['main'] ) );
tq_check( 'account list', 'profile,settings,logout', tq_keys( $m['account'] ) );
tq_check( 'no unrecognised items', array(), $m['extra'] );
$by = array();
foreach ( array_merge( $m['main'], $m['account'] ) as $e ) {
	$by[ $e['key'] ] = $e;
}
foreach ( array( 'my-badges', 'messages', 'live-classes' ) as $k ) {
	tq_check( $k . ' is soon', 'soon', $by[ $k ]['kind'] );
	tq_check( $k . ' has no URL', '', $by[ $k ]['url'] );
}
tq_check( 'Live Classes title', 'Live Classes', $by['live-classes']['title'] );
tq_check( 'Home keeps Tutor title and URL', array( 'Home', 'https://example.test/dashboard/index/' ), array( $by['index']['title'], $by['index']['url'] ) );
tq_check( 'Tool Vault keeps its Tutor icon', array( 'tutor', 'tq-tool-vault' ), array( $by['tq-tool-vault']['kind'], $by['tq-tool-vault']['icon'] ) );
tq_check( 'Explore is external, archive URL', array( 'external', $urls['explore'] ), array( $by['explore']['kind'], $by['explore']['url'] ) );
tq_check( 'Profile URL is Tutor account profile', $urls['profile'], $by['profile']['url'] );
tq_check( 'Settings URL is Tutor account settings', $urls['settings'], $by['settings']['url'] );
tq_check( 'Log out URL keeps the nonce', true, false !== strpos( $by['logout']['url'], '_wpnonce=' ) );
tq_check( 'route items never listed', false, isset( $by['retrieve-password'] ) || isset( $by['account'] ) );

echo '--- Pro-like menu with a live class add-on, an unknown item, Reviews and Billing' . PHP_EOL;
$pro                 = $staging;
$pro['google-meet']  = tq_item( 'Google Meet', 'google-meet' );
$pro['zoom']         = tq_item( 'Zoom', 'zoom' );
$pro['assignments']  = tq_item( 'Assignments', 'assignments' );
$pro['reviews']      = tq_item( 'Reviews', 'reviews' );
$pro['billing']      = tq_item( 'Billing', 'billing' );
$pro['purchase_history'] = tq_item( 'Order History', 'purchase_history' );
$m2                  = M::menu( $pro, $urls, $labels );
tq_check( 'zoom wins as Live Classes; google-meet and assignments kept after Discussions', 'index,courses,tq-tool-vault,my-badges,messages,live-classes,calendar,discussions,google-meet,assignments,explore', tq_keys( $m2['main'] ) );
$live = $m2['main'][5];
tq_check( 'Live Classes links to the add-on page', array( 'tutor', 'https://example.test/dashboard/zoom/', 'zoom' ), array( $live['kind'], $live['url'], $live['tutor_key'] ) );
tq_check( 'unrecognised items reported', array( 'google-meet', 'assignments' ), $m2['extra'] );
tq_check( 'Reviews and Billing hidden', false, false !== strpos( tq_keys( $m2['main'] ), 'reviews' ) || false !== strpos( tq_keys( $m2['main'] ), 'billing' ) || false !== strpos( tq_keys( $m2['main'] ), 'purchase' ) );
$only_meet = $staging + array( 'google-meet' => tq_item( 'Google Meet', 'google-meet' ) );
$m3        = M::menu( $only_meet, $urls, $labels );
tq_check( 'google-meet alone is Live Classes', 'https://example.test/dashboard/google-meet/', $m3['main'][5]['url'] );

echo '--- free Tutor, no Tool Vault, no Discussions, no URLs' . PHP_EOL;
$free = array(
	'index'   => tq_item( 'Home', 'index' ),
	'courses' => tq_item( 'Courses', 'courses' ),
);
$m4   = M::menu( $free, array(), $labels );
tq_check( 'missing items left out, soon items kept', 'index,courses,my-badges,messages,live-classes', tq_keys( $m4['main'] ) );
tq_check( 'no account list without URLs', array(), $m4['account'] );
$odd = M::menu( array( 'courses' => 'Courses' ), $urls, $labels );
tq_check( 'a string item is accepted', 'Courses', $odd['main'][0]['title'] );

echo '--- current page (Tutor rule: key, Home = "")' . PHP_EOL;
tq_check( 'Home current on ""', true, M::is_current( $by['index'], '' ) );
tq_check( 'Home current on "index"', true, M::is_current( $by['index'], 'index' ) );
tq_check( 'Home not current on courses', false, M::is_current( $by['index'], 'courses' ) );
tq_check( 'Courses current on courses', true, M::is_current( $by['courses'], 'courses' ) );
tq_check( 'Live Classes current on its add-on page', true, M::is_current( $live, 'zoom' ) );
tq_check( 'soon never current', false, M::is_current( $by['my-badges'], '' ) );
tq_check( 'Explore never current', false, M::is_current( $by['explore'], '' ) );
tq_check( 'Profile never current', false, M::is_current( $by['profile'], '' ) );

echo '--- phone bar' . PHP_EOL;
$ph = M::phone( $m['main'] );
tq_check( 'bar: Home, Courses, Tool Vault', 'index,courses,tq-tool-vault', tq_keys( $ph['bar'] ) );
tq_check( 'More: the rest in the same order', 'my-badges,messages,live-classes,calendar,discussions,explore', tq_keys( $ph['more'] ) );
$ph4 = M::phone( $m4['main'] );
tq_check( 'bar without Tool Vault', 'index,courses', tq_keys( $ph4['bar'] ) );

echo '--- initials' . PHP_EOL;
tq_check( 'first + last', 'AR', M::initials( 'Alex', 'Rivera', 'Alex Rivera' ) );
tq_check( 'first only', 'A', M::initials( 'alex', '', 'whatever name' ) );
tq_check( 'display name two words', 'L1', M::initials( '', '', 'Learner 1' ) );
tq_check( 'display name three words keeps two', 'MA', M::initials( '', '', 'Maria Ana Lopez' ) );
tq_check( 'accented letter', 'ÉZ', M::initials( 'élodie', 'zola', '' ) );
tq_check( 'nothing', '', M::initials( '', '', '   ' ) );

echo '--- markup' . PHP_EOL;
$view = new DashboardChrome();
$add  = function ( array $entries, $cur ) {
	foreach ( $entries as $i => $e ) {
		$entries[ $i ]['current'] = M::is_current( $e, $cur );
		$entries[ $i ]['svg']     = '<svg data-i="' . $e['icon'] . '"></svg>';
	}
	return $entries;
};
$lab  = array(
	'nav'         => 'Learner menu',
	'account_nav' => 'Account',
	'soon'        => 'Soon',
	'newtab'      => '(opens in a new tab)',
	'more_label'  => 'More',
	'back'        => 'Back to Site',
);
$side = $view->sidebar(
	array(
		'logo'     => '<span class="tutor-brand-logo" aria-label="Site"></span>',
		'home_url' => 'https://example.test/',
		'main'     => $add( $m['main'], 'courses' ),
		'account'  => $add( $m['account'], 'courses' ),
	) + $lab
);
tq_check( 'Tutor sidebar classes kept', 3, substr_count( $side, 'tutor-dashboard-sidebar' ) );
tq_check( 'nav has a name', true, false !== strpos( $side, 'role="navigation" aria-label="Learner menu"' ) );
tq_check( 'one current item with aria-current', 1, substr_count( $side, 'aria-current="page"' ) );
tq_check( 'Courses is the current one', 1, preg_match( '#<a href="https://example.test/dashboard/courses/" class="active" aria-current="page">#', $side ) );
tq_check( 'three soon items', 3, substr_count( $side, 'aria-disabled="true"' ) );
preg_match_all( '#<li class="[^"]*tq-nav-soon-item">(.*?)</li>#', $side, $soon );
$soon_links = 0;
foreach ( $soon[1] as $li ) {
	$soon_links += substr_count( $li, '<a' ) + substr_count( $li, 'href=' ) + substr_count( $li, 'tabindex' );
}
tq_check( 'soon items: no link, no href, no tabindex', 0, $soon_links );
tq_check( 'soon read as "My badges, Soon"', true, false !== strpos( $side, 'My badges</span><span class="tq-nav-soon__tag"><span class="tq-dash-sr">, </span>Soon' ) );
tq_check( 'account list is its own list after the main one', true, strpos( $side, '<ul class="tq-nav-account"' ) > strpos( $side, 'Explore Courses' ) );
tq_check( 'Explore opens a new tab and says so', true, false !== strpos( $side, 'target="_blank" rel="noopener"' ) && false !== strpos( $side, '(opens in a new tab)' ) );
tq_check( 'Log out keeps &amp;_wpnonce and data-no-instant', 1, preg_match( '#href="[^"]*&amp;_wpnonce=abc123"[^>]*data-no-instant#', $side ) );
tq_check( 'logo kept', true, false !== strpos( $side, 'class="tutor-dashboard-sidebar-logo"' ) );
$nologo = $view->sidebar( array( 'logo' => null, 'home_url' => '', 'main' => array(), 'account' => array() ) + $lab );
tq_check( 'no logo block when Tutor shows the site header', false, strpos( $nologo, 'sidebar-logo' ) );
$order = array();
preg_match_all( '#<span(?: class="tq-nav-soon__name")?>([^<]+)</span>#', $side, $order );
tq_check( 'rendered order', 'Home,Courses,Tool Vault,My badges,Messages,Live Classes,Calendar,Discussions,Explore Courses,Profile,Settings,Log out', implode( ',', $order[1] ) );

$phone = $view->phone(
	array(
		'bar'      => $add( $ph['bar'], '' ),
		'more'     => $add( $ph['more'], '' ),
		'account'  => $add( $m['account'], '' ),
		'back_url' => 'https://example.test/',
		'more_svg' => '',
		'back_svg' => '',
	) + $lab
);
tq_check( 'phone: Tutor classes and popover attributes kept', true, false !== strpos( $phone, 'class="tutor-dashboard-nav-mobile tq-phone"' ) && false !== strpos( $phone, 'x-data="tutorPopover(' ) && false !== strpos( $phone, 'role="menu"' ) );
tq_check( 'phone: 3 bar links + More button', array( 3, 1 ), array( substr_count( strstr( $phone, '<li x-data', true ), '<a ' ), substr_count( $phone, '<button' ) ) );
tq_check( 'phone: More has the separator, account items, Back to Site last', 1, preg_match( '#role="separator"></li>.*Profile.*Settings.*Log out.*Back to Site</span></a></li></ul></div></li></ul></div>$#s', $phone ) );
tq_check( 'phone: soon rows are menuitems with aria-disabled, no href', 3, preg_match_all( '#<span role="menuitem" aria-disabled="true" class="tq-nav-soon">#', $phone ) );
tq_check( 'phone: Home current', 1, substr_count( $phone, 'aria-current="page"' ) );

$top = $view->header( array( 'title' => 'My <learning>', 'name' => 'Alex', 'initials' => 'AR', 'home' => true ) );
tq_check( 'top bar escapes and holds title, name, disc', '<div class="tq-topbar tq-topbar--home"><div class="tq-topbar__inner"><p class="tq-topbar__title">My &lt;learning&gt;</p><div class="tq-topbar__user"><span class="tq-topbar__name">Alex</span><span class="tq-topbar__disc" aria-hidden="true">AR</span></div></div></div>', $top );
tq_check( 'top bar has no bell, avatar image or switch', 0, preg_match( '/bell|notification|<img|avatar|switch/i', $top ) );
tq_check( 'top bar elsewhere has no home modifier', false, strpos( $view->header( array( 'title' => 'Courses', 'name' => '', 'initials' => '' ) ), 'tq-topbar--home' ) );
tq_check( 'line icon uses currentColor and is hidden from readers', 1, preg_match( '#^<svg class="tq-nav-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"[^>]*aria-hidden="true"#', DashboardChrome::icon( 'badge' ) ) );
tq_check( 'unknown icon is empty', '', DashboardChrome::icon( 'nope' ) );

echo '--- 0.8.3 lesson page' . PHP_EOL;
$lmain = $add( $m['main'], '' );
foreach ( $lmain as $i => $e ) {
	$lmain[ $i ]['current'] = false;
	if ( 'tq-tool-vault' === $e['key'] ) {
		$lmain[ $i ]['url'] = '#tq-vault';
	}
}
$lside = $view->sidebar(
	array(
		'lesson'   => true,
		'logo'     => null,
		'home_url' => '',
		'main'     => $lmain,
		'account'  => $add( $m['account'], '' ),
	) + $lab
);
tq_check( 'lesson: nothing current', 0, substr_count( $lside, 'aria-current' ) + substr_count( $lside, 'class="active"' ) );
tq_check( 'lesson: Tool Vault stays on the page (data-tq-nav, no data-tq-leave)', 1, preg_match( '#<a href="\#tq-vault" data-tq-nav="vault" class="">#', $lside ) );
tq_check( 'lesson: Home, Courses, Calendar, Discussions, Profile, Settings, Log out save first', 7, substr_count( $lside, ' data-tq-leave' ) );
tq_check( 'lesson: Explore opens a new tab, not marked as leaving', 1, preg_match( '#<a href="[^"]*courses/" target="_blank" rel="noopener">|<a href="[^"]*" class="" target="_blank" rel="noopener">#', $lside ) );
tq_check( 'lesson: soon items unchanged (3, not links)', 3, substr_count( $lside, 'aria-disabled="true"' ) );
tq_check( 'lesson: same order as the dashboard', 1, preg_match( '#Home.*Courses.*Tool Vault.*My badges.*Messages.*Live Classes.*Calendar.*Discussions.*Explore Courses.*Profile.*Settings.*Log out#s', $lside ) );
$lph = M::phone( $lmain );
$lphone = $view->phone(
	array(
		'lesson'   => true,
		'id'       => '7',
		'bar'      => $lph['bar'],
		'more'     => $lph['more'],
		'account'  => $add( $m['account'], '' ),
		'back_url' => 'https://example.test/',
		'more_svg' => '',
		'back_svg' => '',
	) + $lab
);
tq_check( 'lesson phone: no Alpine attributes', 0, preg_match( '#x-data|x-ref|x-show|@click|:aria#', $lphone ) );
tq_check( 'lesson phone: More button controls a hidden role=menu list', 1, preg_match( '#<button type="button" data-tq-more aria-controls="tq-ls-more-7" aria-expanded="false" aria-haspopup="true">.*<div id="tq-ls-more-7" class="[^"]*" role="menu" aria-label="More" data-tq-more-list hidden>#s', $lphone ) );
tq_check( 'lesson phone: bar Home, Courses, Tool Vault', 1, preg_match( '#Home</span></a></li><li><a class="" href="[^"]*courses/" data-tq-leave>.*Courses</span></a></li><li><a class="" href="\#tq-vault" data-tq-nav="vault">#s', $lphone ) );
tq_check( 'lesson phone: menu items are role=menuitem, Back to Site saves first', 1, preg_match( '#<a role="menuitem" href="https://example.test/" data-tq-leave>.*Back to Site#s', $lphone ) );
tq_check( 'lesson phone: separator before account items', 1, preg_match( '#role="separator"></li>.*Profile.*Settings.*Log out#s', $lphone ) );
tq_check( 'dashboard markup unchanged when lesson is not set', false, strpos( $side . $phone, 'data-tq-' ) );
$llogo = $view->sidebar( array( 'lesson' => true, 'logo' => '<span class="tutor-brand-logo"></span>', 'home_url' => 'https://example.test/', 'main' => array(), 'account' => array() ) + $lab );
tq_check( 'lesson: the logo link saves first too', 1, substr_count( $llogo, 'class="tutor-dashboard-sidebar-logo" data-tq-leave>' ) );

echo '--- 0.8.4 staff preview of the lesson page' . PHP_EOL;
$pmain = $lmain;
foreach ( $pmain as $i => $e ) {
	if ( 'index' === $e['key'] ) {
		$pmain[ $i ]['url'] = '#tq-home';
	}
}
$pside = $view->sidebar( array( 'lesson' => true, 'logo' => null, 'home_url' => '', 'main' => $pmain, 'account' => $add( $m['account'], '' ) ) + $lab );
tq_check( 'preview: Home stays on the page (#tq-home, data-tq-nav="home", no data-tq-leave)', 1, preg_match( '#<a href="\#tq-home" data-tq-nav="home" class="">#', $pside ) );
tq_check( 'preview: Tool Vault stays on the page', 1, preg_match( '#<a href="\#tq-vault" data-tq-nav="vault" class="">#', $pside ) );
tq_check( 'preview: Courses, Calendar, Discussions, Profile, Settings, Log out leave as links (6)', 6, substr_count( $pside, ' data-tq-leave' ) );
tq_check( 'preview: same order as the learner menu', 1, preg_match( '#Home.*Courses.*Tool Vault.*My badges.*Messages.*Live Classes.*Calendar.*Discussions.*Explore Courses.*Profile.*Settings.*Log out#s', $pside ) );
tq_check( 'preview: nothing current in the markup', 0, substr_count( $pside, 'aria-current' ) + substr_count( $pside, 'class="active"' ) );
$pph    = M::phone( $pmain );
$pphone = $view->phone( array( 'lesson' => true, 'id' => '7', 'bar' => $pph['bar'], 'more' => $pph['more'], 'account' => $add( $m['account'], '' ), 'back_url' => 'https://example.test/', 'more_svg' => '', 'back_svg' => '' ) + $lab );
tq_check( 'preview phone: bar Home on the page', 1, preg_match( '#<li><a class="" href="\#tq-home" data-tq-nav="home">#', $pphone ) );

echo '--- 0.9.1 teacher()' . PHP_EOL;
$it = function ( $title, $icon = 'x' ) {
	return array( 'title' => $title, 'url' => 'https://example.test/dashboard/' . strtolower( str_replace( ' ', '-', $title ) ) . '/', 'icon' => $icon, 'active_icon' => $icon . '-fill' );
};
$tins = array(
	'index'                => $it( 'Home' ),
	'my-courses'           => $it( 'Courses' ),
	'announcements'        => $it( 'Announcements' ),
	'quiz-attempts'        => $it( 'Quiz Attempts' ),
	'discussions'          => $it( 'Discussions' ),
	'tq-teacher-workspace' => $it( 'Thinking Quest' ),
	'withdraw'             => $it( 'Withdraw' ),
	'reviews'              => $it( 'Reviews' ),
	'zoom'                 => $it( 'Zoom' ),
	'assignments'          => $it( 'Assignments' ),
	'certificate'          => $it( 'Certificate' ),
	'analytics'            => $it( 'Analytics' ),
	'my-new-thing'         => $it( 'New thing' ),
	'create-course'        => $it( 'Create Course' ),
	'account'              => $it( 'Account' ),
);
$turls = array( 'overview' => '#tq-teacher', 'activities' => '#tq-t-activities', 'projects' => '#tq-t-projects', 'profile' => 'https://example.test/dashboard/account/profile', 'settings' => 'https://example.test/dashboard/account/settings', 'switch' => 'https://example.test/dashboard/', 'logout' => 'https://example.test/logout' );
$tlab  = array( 'overview' => 'Class overview', 'live' => 'Live Classes', 'switch' => 'Switch to learner view' );
$tg    = M::teacher( $tins, $turls, $tlab );
$gkeys = array_column( $tg, 'key' );
tq_check( 'teacher: groups', array( 'classroom', 'assessment', 'communication', 'tools', 'account' ), $gkeys );
$byg = array();
foreach ( $tg as $g ) {
	$byg[ $g['key'] ] = $g['entries'];
}
tq_check( 'teacher: classroom', array( 'overview', 'learners' ), array_column( $byg['classroom'], 'key' ) );
tq_check( 'teacher: overview title', 'Class overview', $byg['classroom'][0]['title'] );
tq_check( 'teacher: overview ours', 'ours', $byg['classroom'][0]['kind'] );
tq_check( 'teacher: learners soon', 'soon', $byg['classroom'][1]['kind'] );
tq_check( 'teacher: assessment', array( 'activities', 'projects', 'exams', 'badges' ), array_column( $byg['assessment'], 'key' ) );
tq_check( 'teacher: assessment kinds', array( 'ours', 'ours', 'soon', 'soon' ), array_column( $byg['assessment'], 'kind' ) );
tq_check( 'teacher: communication', array( 'messages', 'reports', 'discussions', 'announcements', 'live-classes' ), array_column( $byg['communication'], 'key' ) );
tq_check( 'teacher: discussions Tutor url', 'https://example.test/dashboard/discussions/', $byg['communication'][2]['url'] );
tq_check( 'teacher: live = zoom, renamed', array( 'Live Classes', 'tutor', 'zoom' ), array( $byg['communication'][4]['title'], $byg['communication'][4]['kind'], $byg['communication'][4]['tutor_key'] ) );
tq_check( 'teacher: course tools in Tutor order', array( 'my-courses', 'quiz-attempts', 'assignments', 'certificate', 'analytics', 'my-new-thing' ), array_column( $byg['tools'], 'key' ) );
tq_check( 'teacher: account', array( 'profile', 'settings', 'switch', 'logout' ), array_column( $byg['account'], 'key' ) );
tq_check( 'teacher: switch kind', 'switch', $byg['account'][2]['kind'] );
$all = array();
foreach ( $tg as $g ) {
	$all = array_merge( $all, array_column( $g['entries'], 'key' ) );
}
foreach ( array( 'index', 'tq-teacher-workspace', 'withdraw', 'reviews', 'create-course', 'account', 'zoom' ) as $k ) {
	tq_check( 'teacher: ' . $k . ' left out', false, in_array( $k, $all, true ) );
}
$tg2 = M::teacher( array( 'my-courses' => $it( 'Courses' ) ), array( 'overview' => '#tq-teacher', 'activities' => '#tq-t-activities' ), $tlab );
$b2  = array();
foreach ( $tg2 as $g ) {
	$b2[ $g['key'] ] = $g['entries'];
}
tq_check( 'teacher: no project = soon', 'soon', $b2['assessment'][1]['kind'] );
tq_check( 'teacher: no Tutor Q&A = no discussions', array( 'messages', 'reports', 'live-classes' ), array_column( $b2['communication'], 'key' ) );
tq_check( 'teacher: no live item = soon', 'soon', $b2['communication'][2]['kind'] );
tq_check( 'teacher: no account urls = no account group', false, isset( $b2['account'] ) );
$tg3 = M::teacher( array(), array( 'overview' => '#tq-teacher' ), $tlab );
tq_check( 'teacher: no Tutor items = no Course tools', array( 'classroom', 'assessment', 'communication' ), array_column( $tg3, 'key' ) );
$tg4 = M::teacher( array( 'google-meet' => $it( 'Google Meet' ), 'zoom' => array( 'title' => 'Zoom', 'url' => '' ) ), array(), $tlab );
$c4  = $tg4[2]['entries'];
tq_check( 'teacher: zoom without url skipped, google-meet used', 'google-meet', $c4[2]['tutor_key'] );
tq_check( 'teacher: empty-url zoom not in tools', array( 'classroom', 'assessment', 'communication' ), array_column( $tg4, 'key' ) );
$tg5 = M::teacher( array( 'my-courses' => 'Courses' ), array(), $tlab );
tq_check( 'teacher: string item kept as title', 'Courses', $tg5[3]['entries'][0]['title'] );

echo '--- 0.9.1 teacher_phone()' . PHP_EOL;
$ph = M::teacher_phone( $tg, 'tutor' );
tq_check( 'phone tutor: bar', array( 'overview', 'activities', 'discussions', 'my-courses' ), array_column( $ph['bar'], 'key' ) );
tq_check( 'phone tutor: more keeps order, no bar items', array( 'learners', 'projects', 'exams', 'badges', 'messages', 'reports', 'announcements', 'live-classes', 'quiz-attempts', 'assignments', 'certificate', 'analytics', 'my-new-thing' ), array_column( $ph['more'], 'key' ) );
tq_check( 'phone tutor: account', array( 'profile', 'settings', 'switch', 'logout' ), array_column( $ph['account'], 'key' ) );
$pc = M::teacher_phone( $tg, 'chapter' );
tq_check( 'phone chapter: bar', array( 'overview', 'activities', 'projects', 'discussions' ), array_column( $pc['bar'], 'key' ) );
$pc2 = M::teacher_phone( $tg2, 'chapter' );
tq_check( 'phone chapter: soon projects not on bar', array( 'overview', 'activities' ), array_column( $pc2['bar'], 'key' ) );
tq_check( 'phone: unknown context = chapter', array_column( $pc['bar'], 'key' ), array_column( M::teacher_phone( $tg, 'x' )['bar'], 'key' ) );

echo '--- 0.9.1 teacher_current()' . PHP_EOL;
$courses = $byg['tools'][0];
tq_check( 'current: my-courses on my-courses', true, M::teacher_current( $courses, 'my-courses' ) );
tq_check( 'current: my-courses elsewhere', false, M::teacher_current( $courses, 'quiz-attempts' ) );
tq_check( 'current: nothing on the home', false, M::teacher_current( $courses, '' ) );
tq_check( 'current: ours never', false, M::teacher_current( $byg['classroom'][0], 'overview' ) );
tq_check( 'current: live by Tutor key', true, M::teacher_current( $byg['communication'][4], 'zoom' ) );

echo '--- 0.9.3 learner Notes hidden (reverses the 0.9.2 move)' . PHP_EOL;
$withnotes = $staging + array( 'notes' => tq_item( 'Notes', 'notes' ) );
tq_check( 'notes key: not listed', 'index,courses,tq-tool-vault,my-badges,messages,live-classes,calendar,discussions,explore', tq_keys( M::menu( $withnotes, $urls, $labels )['main'] ) );
tq_check( 'notes: not listed as extra', array(), M::menu( $withnotes, $urls, $labels )['extra'] );
tq_check( 'notes: not on the phone bar or More', false, in_array( 'notes', array_merge( tq_keys_arr( M::phone( M::menu( $withnotes, $urls, $labels )['main'] )['bar'] ), tq_keys_arr( M::phone( M::menu( $withnotes, $urls, $labels )['main'] )['more'] ) ), true ) );
$titled = $staging + array( 'pro-notebook' => tq_item( 'Notes', 'pro-notebook' ) );
tq_check( 'item titled Notes: not listed', 'index,courses,tq-tool-vault,my-badges,messages,live-classes,calendar,discussions,explore', tq_keys( M::menu( $titled, $urls, $labels )['main'] ) );
tq_check( 'no Notes: order unchanged', 'index,courses,tq-tool-vault,my-badges,messages,live-classes,calendar,discussions,explore', tq_keys( M::menu( $staging, $urls, $labels )['main'] ) );
$novault = $staging;
unset( $novault['tq-tool-vault'] );
$novault['my-notes'] = tq_item( 'My Notes', 'my-notes' );
tq_check( 'no Tool Vault: my-notes key not listed', 'index,courses,my-badges,messages,live-classes,calendar,discussions,explore', tq_keys( M::menu( $novault, $urls, $labels )['main'] ) );
$twonotes = $staging + array( 'notes' => tq_item( 'Notes', 'notes' ), 'other-notes' => tq_item( 'Notes', 'other-notes' ) );
tq_check( 'only one Notes item is dropped (a second one stays an extra)', array( 'other-notes' ), M::menu( $twonotes, $urls, $labels )['extra'] );

echo '--- 0.9.3 teacher() locked (instructor without a chapter to review)' . PHP_EOL;
$lk  = M::teacher( $tins, array( 'overview' => 'https://example.test/dashboard/' ) + $turls, $tlab, true );
$lkg = array();
foreach ( $lk as $g ) {
	foreach ( $g['entries'] as $e ) {
		$lkg[ $e['key'] ] = $e;
	}
}
tq_check( 'locked: overview links to the notice page', array( 'ours', 'https://example.test/dashboard/' ), array( $lkg['overview']['kind'], $lkg['overview']['url'] ) );
foreach ( array( 'learners', 'activities', 'projects', 'exams', 'badges', 'messages', 'reports' ) as $k ) {
	tq_check( 'locked: ' . $k . ' disabled, no address', array( 'disabled', '' ), array( $lkg[ $k ]['kind'], $lkg[ $k ]['url'] ) );
}
tq_check( 'locked: Tutor items keep working', 'tutor', $lkg['discussions']['kind'] );
tq_check( 'locked: Live Classes from Tutor works', 'tutor', $lkg['live-classes']['kind'] );
$lk2 = M::teacher( array(), array( 'overview' => 'https://example.test/dashboard/' ), $tlab, true );
$k2  = array();
foreach ( $lk2 as $g ) {
	foreach ( $g['entries'] as $e ) {
		$k2[ $e['key'] ] = $e['kind'];
	}
}
tq_check( 'locked: Live Classes without Tutor\'s add-on disabled (not soon)', 'disabled', $k2['live-classes'] );
tq_check( 'locked: no soon entry left', false, in_array( 'soon', $k2, true ) );
tq_check( 'locked: account group kept', true, in_array( 'logout', array_keys( $lkg ), true ) );
tq_check( 'locked: groups as before', array_column( M::teacher( $tins, $turls, $tlab ), 'key' ), array_column( $lk, 'key' ) );
$lph = M::teacher_phone( $lk, 'tutor' );
tq_check( 'locked phone: bar has no disabled entry', array(), array_values( array_filter( array_column( $lph['bar'], 'kind' ), function ( $k ) { return 'disabled' === $k; } ) ) );
tq_check( 'locked phone: bar = overview, discussions, my-courses', 'overview,discussions,my-courses', implode( ',', array_column( $lph['bar'], 'key' ) ) );
tq_check( 'locked phone: disabled entries under More', true, in_array( 'activities', array_column( $lph['more'], 'key' ), true ) );
tq_check( 'disabled entry never current', false, M::is_current( $lkg['activities'], 'activities' ) );
tq_check( 'unlocked: unchanged (activities ours)', 'ours', array_column( array_merge( ...array_column( M::teacher( $tins, $turls, $tlab ), 'entries' ) ), 'kind', 'key' )['activities'] );

echo '--- 0.9.1 Tutor statistics (escape hatch)' . PHP_EOL;
$th  = M::teacher( $tins, $turls + array( 'tutor_home' => 'https://example.test/dashboard/?tq_tutor_home=1' ), $tlab + array( 'tutor_home' => 'Tutor statistics' ) );
$thg = array();
foreach ( $th as $g ) {
	$thg[ $g['key'] ] = $g['entries'];
}
$last = end( $thg['tools'] );
tq_check( 'statistics: last Course tools entry', array( 'tutor-home', 'Tutor statistics', 'ours', 'https://example.test/dashboard/?tq_tutor_home=1' ), array( $last['key'], $last['title'], $last['kind'], $last['url'] ) );
tq_check( 'statistics: Tutor items keep their order before it', array_column( $byg['tools'], 'key' ), array_slice( array_column( $thg['tools'], 'key' ), 0, -1 ) );
tq_check( 'statistics: never current by Tutor rule', false, M::teacher_current( $last, '' ) );
tq_check( 'statistics: left out without an address', false, in_array( 'tutor-home', array_column( $byg['tools'], 'key' ), true ) );
$only = M::teacher( array(), array( 'tutor_home' => 'https://example.test/dashboard/?tq_tutor_home=1' ), $tlab );
tq_check( 'statistics alone still makes Course tools', array( 'classroom', 'assessment', 'communication', 'tools' ), array_column( $only, 'key' ) );
$tph = M::teacher_phone( $th, 'tutor' );
tq_check( 'statistics: under More on the phone', true, in_array( 'tutor-home', array_column( $tph['more'], 'key' ), true ) );

echo '--- 0.10.0: our Live classes' . PHP_EOL;
$with_meet = $staging + array( 'google-meet' => tq_item( 'Google Meet', 'google-meet' ) );
$lm        = M::menu( $with_meet, $urls + array( 'live' => 'https://example.test/lesson/x/#tq-live' ), $labels );
$lv        = array_values( array_filter( $lm['main'], function ( $e ) { return 'live-classes' === $e['key']; } ) );
tq_check( 'learner: one Live Classes entry', 1, count( $lv ) );
tq_check( 'learner: ours, our page, video icon', array( 'ours', 'https://example.test/lesson/x/#tq-live', 'video', 'Live Classes' ), array( $lv[0]['kind'], $lv[0]['url'], $lv[0]['icon'], $lv[0]['title'] ) );
tq_check( 'learner: Tutor Google Meet not listed', false, in_array( 'google-meet', tq_keys_arr( $lm['main'] ), true ) );
tq_check( 'learner: Tutor Google Meet not in extra', false, in_array( 'google-meet', $lm['extra'], true ) );
$lm0 = M::menu( $with_meet, $urls + array( 'live' => '' ), $labels );
$lm1 = M::menu( $with_meet, $urls, $labels );
tq_check( 'learner: empty live url = as 0.9.3', $lm1, $lm0 );
$tgl = M::teacher( $tins, $turls + array( 'live' => '#tq-t-live' ), $tlab );
$bl  = array();
foreach ( $tgl as $g ) {
	$bl[ $g['key'] ] = $g['entries'];
}
tq_check( 'teacher live: under Classroom', array( 'overview', 'learners', 'live-classes' ), array_column( $bl['classroom'], 'key' ) );
tq_check( 'teacher live: ours, our screen', array( 'ours', '#tq-t-live', 'Live Classes' ), array( $bl['classroom'][2]['kind'], $bl['classroom'][2]['url'], $bl['classroom'][2]['title'] ) );
tq_check( 'teacher live: not in Communication', array( 'messages', 'reports', 'discussions', 'announcements' ), array_column( $bl['communication'], 'key' ) );
tq_check( 'teacher live: Tutor Zoom under Course tools', true, in_array( 'zoom', array_column( $bl['tools'], 'key' ), true ) );
tq_check( 'teacher live: empty url = as 0.9.3', M::teacher( $tins, $turls, $tlab ), M::teacher( $tins, $turls + array( 'live' => '' ), $tlab ) );
$tlk = M::teacher( $tins, $turls + array( 'live' => '#tq-t-live' ), $tlab, true );
$all = array();
foreach ( $tlk as $g ) {
	$all = array_merge( $all, array_column( $g['entries'], 'key' ) );
}
tq_check( 'teacher live: locked = as 0.9.3 locked', M::teacher( $tins, $turls, $tlab, true ), $tlk );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures ? 1 : 0 );
