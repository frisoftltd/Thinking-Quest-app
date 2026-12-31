<?php
/**
 * Plain PHP unit test for CommsRules (0.11.0: private messages and class discussions) and the
 * Messages / Discussions menu entries of MenuRules. No WordPress.
 *
 * Run: php tests/Unit/CommsRulesTest.php
 * Exits with code 1 when any check fails.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__, 2 ) . '/src/Domain/CommsRules.php';
require dirname( __DIR__, 2 ) . '/src/Domain/MenuRules.php';

use Tangnest\ThinkingQuest\Domain\CommsRules as C;
use Tangnest\ThinkingQuest\Domain\MenuRules as M;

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
	echo 'FAIL  ' . $name . ' expected ' . json_encode( $expected ) . ' got ' . json_encode( $actual ) . PHP_EOL;
}

echo '--- Contexts' . PHP_EOL;
tq_check( 'activity predict', array( 'type' => 'activity_step', 'key' => 'predict' ), C::context_for_item( 'activity-1', 'predict' ) );
tq_check( 'activity check', array( 'type' => 'activity_step', 'key' => 'check' ), C::context_for_item( 'activity-3', 'check' ) );
tq_check( 'activity without a step: refused', null, C::context_for_item( 'activity-2', '' ) );
tq_check( 'activity with a stage step: refused', null, C::context_for_item( 'activity-2', 'stage' ) );
tq_check( 'activity 4 does not exist', null, C::context_for_item( 'activity-4', 'test' ) );
tq_check( 'stage: key is the stage', array( 'type' => 'project_stage', 'key' => 'stage-3' ), C::context_for_item( 'stage-3', '' ) );
tq_check( 'stage: step ignored', array( 'type' => 'project_stage', 'key' => 'stage-7' ), C::context_for_item( 'stage-7', 'predict' ) );
tq_check( 'stage 8 does not exist', null, C::context_for_item( 'stage-8', '' ) );
tq_check( 'junk key', null, C::context_for_item( 'vault', 'test' ) );
tq_check( 'category activities', 'activities', C::category( 'activity_step' ) );
tq_check( 'category project', 'project', C::category( 'project_stage' ) );
tq_check( 'category general', 'general', C::category( 'general' ) );

echo '--- Texts' . PHP_EOL;
tq_check( 'clean trims and keeps line breaks', "Hello\nteacher", C::clean( "  Hello\r\nteacher \n", 2000 ) );
tq_check( 'clean: three or more blank lines become one blank line', "a\n\nb", C::clean( "a\n\n\n\n\nb", 2000 ) );
tq_check( 'clean removes control characters', 'ab', C::clean( "a\x07b", 2000 ) );
tq_check( 'clean: only spaces is empty', '', C::clean( "   \n\t ", 2000 ) );
tq_check( 'clean: not a string', '', C::clean( array( 'x' ), 2000 ) );
tq_check( 'clean cuts to the limit (characters, not bytes)', 'ééé', C::clean( 'éééé', 3 ) );
tq_check( 'too long: 2001 characters', true, C::too_long( str_repeat( 'a', 2001 ), C::MESSAGE_MAX ) );
tq_check( 'too long: 2000 characters is fine', false, C::too_long( str_repeat( 'a', 2000 ), C::MESSAGE_MAX ) );
tq_check( 'too long: 2000 multibyte characters is fine', false, C::too_long( str_repeat( 'é', 2000 ), C::MESSAGE_MAX ) );
tq_check( 'too long: spaces at the ends do not count', false, C::too_long( '  ' . str_repeat( 'a', 1000 ) . '  ', C::REPLY_MAX ) );
tq_check( 'limits: message 2000, post 2000, reply 1000, title 120', array( 2000, 2000, 1000, 120 ), array( C::MESSAGE_MAX, C::POST_MAX, C::REPLY_MAX, C::TITLE_MAX ) );
tq_check( 'excerpt: line breaks become spaces', 'Hi there', C::excerpt( "Hi\n\nthere" ) );
tq_check( 'excerpt: long text cut with an ellipsis', 90, mb_strlen( C::excerpt( str_repeat( 'word ', 40 ) ), 'UTF-8' ) );
tq_check( 'excerpt ends with an ellipsis', '…', mb_substr( C::excerpt( str_repeat( 'word ', 40 ) ), -1, 1, 'UTF-8' ) );

echo '--- Request ids' . PHP_EOL;
tq_check( 'request id ok', true, C::request_id_ok( 'm-abcdefgh12345678' ) );
tq_check( 'request id too short', false, C::request_id_ok( 'abc' ) );
tq_check( 'request id too long', false, C::request_id_ok( str_repeat( 'a', 41 ) ) );
tq_check( 'request id with a space', false, C::request_id_ok( 'abc defgh' ) );
tq_check( 'request id not a string', false, C::request_id_ok( 12345678 ) );

echo '--- Unread' . PHP_EOL;
$msgs = array(
	array( 'id' => 1, 'sender_id' => 10 ),
	array( 'id' => 2, 'sender_id' => 20 ),
	array( 'id' => 3, 'sender_id' => 20 ),
	array( 'id' => 4, 'sender_id' => 10 ),
);
tq_check( 'learner 10 never read: 2 incoming', 2, C::unread( $msgs, 10, 0 ) );
tq_check( 'learner 10 read up to 2: 1 incoming', 1, C::unread( $msgs, 10, 2 ) );
tq_check( 'teacher 20 read up to 3: 1 incoming', 1, C::unread( $msgs, 20, 3 ) );
tq_check( 'own messages never unread', 0, C::unread( array( array( 'id' => 9, 'sender_id' => 10 ) ), 10, 0 ) );

echo '--- Inbox order and tree' . PHP_EOL;
$t = static function ( $id, $chapter, $cat, $key, $ctx, $unread, $last, $total = 1 ) {
	return array( 'id' => $id, 'chapter_id' => $chapter, 'chapter_title' => 'Chapter ' . $chapter, 'category' => $cat, 'item_key' => $key, 'context_key' => $ctx, 'unread' => $unread, 'total' => $total, 'last_message_at' => $last );
};
$list = array(
	$t( 1, 1, 'activities', 'activity-1', 'predict', 0, '2027-01-10T10:00:00Z' ),
	$t( 2, 1, 'activities', 'activity-1', 'test', 2, '2027-01-09T10:00:00Z' ),
	$t( 3, 1, 'project', 'stage-2', 'stage-2', 0, '2027-01-12T10:00:00Z' ),
	$t( 4, 1, 'activities', 'activity-2', 'check', 0, '2027-01-11T10:00:00Z' ),
	$t( 5, 1, 'activities', 'activity-3', 'check', 0, '2027-01-13T10:00:00Z', 0 ),
);
tq_check( 'inbox: unread first, then newest', array( 2, 5, 3, 4, 1 ), array_column( C::sort_inbox( $list ), 'id' ) );
$tree = C::tree( $list );
tq_check( 'tree: one chapter', 1, count( $tree ) );
tq_check( 'tree: chapter unread is the sum', 2, $tree[0]['unread'] );
tq_check( 'tree: activities (unread) before the project (newer)', array( 'activities', 'project' ), array_column( $tree[0]['categories'], 'key' ) );
tq_check( 'tree: activity with unread first, then newest; empty conversation left out', array( 'activity-1', 'activity-2' ), array_column( $tree[0]['categories'][0]['items'], 'key' ) );
tq_check( 'tree: activity unread is the sum of its steps', 2, $tree[0]['categories'][0]['items'][0]['unread'] );
tq_check( 'tree: steps of an activity, unread first', array( 2, 1 ), array_column( $tree[0]['categories'][0]['items'][0]['threads'], 'id' ) );
tq_check( 'tree: nothing for no conversations', array(), C::tree( array() ) );

echo '--- Posts' . PHP_EOL;
tq_check( 'approve a waiting post', 'approved', C::post_after( 'pending', 'approve' ) );
tq_check( 'hide a waiting post', 'hidden', C::post_after( 'pending', 'hide' ) );
tq_check( 'hide a published post', 'hidden', C::post_after( 'approved', 'hide' ) );
tq_check( 'unhide a hidden post', 'approved', C::post_after( 'hidden', 'unhide' ) );
tq_check( 'approve twice: nothing', '', C::post_after( 'approved', 'approve' ) );
tq_check( 'unhide a published post: nothing', '', C::post_after( 'approved', 'unhide' ) );
tq_check( 'unknown action: nothing', '', C::post_after( 'pending', 'delete' ) );
tq_check( 'learner asking for waiting posts gets approved', 'approved', C::list_status( 'pending', false ) );
tq_check( 'learner asking for hidden posts gets approved', 'approved', C::list_status( 'hidden', false ) );
tq_check( 'teacher may list waiting posts', 'pending', C::list_status( 'pending', true ) );
tq_check( 'teacher junk status: approved', 'approved', C::list_status( 'all', true ) );
tq_check( 'reply recipients: author and earlier repliers, not the sender, once each', array( 5, 7 ), C::reply_recipients( 5, array( 7, 9, 7 ), 9 ) );
tq_check( 'reply recipients: author replying to own post notifies repliers only', array( 7 ), C::reply_recipients( 5, array( 7, 5 ), 5 ) );

echo '--- Menu entries' . PHP_EOL;
$labels = array( 'badges' => 'My badges', 'messages' => 'Messages', 'live' => 'Live Classes', 'discussions' => 'Discussions' );
$tutor  = array(
	'index'       => array( 'title' => 'Home', 'url' => '/d' ),
	'discussions' => array( 'title' => 'Q&A', 'url' => '/d/discussions' ),
);
$off    = M::menu( $tutor, array(), $labels );
$keys   = array_column( $off['main'], 'kind', 'key' );
tq_check( 'off: Messages is soon', 'soon', $keys['messages'] );
tq_check( 'off: Discussions is Tutor\'s', 'tutor', $keys['discussions'] );
tq_check( 'off: no count on Messages', false, isset( $off['main'][2]['count'] ) );
$on   = M::menu( $tutor, array( 'messages' => '/l#tq-messages', 'messages_count' => 3, 'discussions' => '/l#tq-discussions' ), $labels );
$byk  = array();
foreach ( $on['main'] as $e ) {
	$byk[ $e['key'] ] = $e;
}
tq_check( 'on: Messages links to our page', '/l#tq-messages', $byk['messages']['url'] );
tq_check( 'on: Messages has the unread count', 3, $byk['messages']['count'] );
tq_check( 'on: Discussions is ours', 'ours', $byk['discussions']['kind'] );
tq_check( 'on: Discussions links to our page, not Tutor Q&A', '/l#tq-discussions', $byk['discussions']['url'] );
tq_check( 'on: Tutor Q&A is not listed as another item', array(), $on['extra'] );
$groups = M::teacher( $tutor, array( 'overview' => '#tq-teacher', 'messages' => '#tq-t-messages', 'messages_count' => 2, 'discussions' => '#tq-t-discussions', 'discussions_count' => 4 ), array( 'messages' => 'Messages', 'discussions' => 'Discussions' ) );
$comm   = array();
$tools  = array();
foreach ( $groups as $g ) {
	foreach ( $g['entries'] as $e ) {
		if ( 'communication' === $g['key'] ) {
			$comm[ $e['key'] ] = $e;
		} elseif ( 'tools' === $g['key'] ) {
			$tools[] = $e['key'];
		}
	}
}
tq_check( 'teacher: Messages is ours with the unread count', array( 'ours', 2 ), array( $comm['messages']['kind'], $comm['messages']['count'] ) );
tq_check( 'teacher: Discussions is ours with the waiting count', array( 'ours', '#tq-t-discussions', 4 ), array( $comm['discussions']['kind'], $comm['discussions']['url'], $comm['discussions']['count'] ) );
tq_check( 'teacher: Tutor Q&A stays under Course tools', true, in_array( 'discussions', $tools, true ) );
$old = M::teacher( $tutor, array( 'overview' => '#tq-teacher' ), array() );
$oc  = array();
foreach ( $old as $g ) {
	if ( 'communication' === $g['key'] ) {
		$oc = array_column( $g['entries'], 'kind', 'key' );
	}
}
tq_check( 'teacher off: Messages soon, Discussions is Tutor\'s (as 0.10.0)', array( 'soon', 'tutor' ), array( $oc['messages'], $oc['discussions'] ) );

echo PHP_EOL . ( $checks - $failures ) . ' of ' . $checks . ' checks passed.' . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
