/*
 * Node test for the pure helpers of assets/src/teacher/review.js (0.5.0 Teacher dashboard; 0.5.1 filters and focus).
 * No npm packages. Run: node tests/Unit/review.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var R = require(path.join(__dirname, '..', '..', 'assets', 'src', 'teacher', 'review.js')).pure;

var checks = 0;
var failures = 0;

function check(name, expected, actual) {
	checks++;
	if (JSON.stringify(expected) === JSON.stringify(actual)) {
		console.log('PASS  ' + name);
	} else {
		failures++;
		console.log('FAIL  ' + name + ' (expected ' + JSON.stringify(expected) + ', got ' + JSON.stringify(actual) + ')');
	}
}

console.log('--- range');
check('empty', [0, 0, 0], R.range(1, 20, 0));
check('page 1 of 45', [1, 20, 45], R.range(1, 20, 45));
check('page 2 of 45', [21, 40, 45], R.range(2, 20, 45));
check('page 3 of 45', [41, 45, 45], R.range(3, 20, 45));
check('exactly 20', [1, 20, 20], R.range(1, 20, 20));
check('one learner', [1, 1, 1], R.range(1, 20, 1));

console.log('--- matches (0.5.1: a filter only lists its own status)');
var states = ['submitted', 'revision', 'verified', 'not_started'];
var expect = { waiting: 'submitted', revision: 'revision', verified: 'verified', not_started: 'not_started' };
Object.keys(expect).forEach(function (filter) {
	states.forEach(function (state) {
		check(filter + ' / ' + state, state === expect[filter], R.matches(filter, { state: state }));
	});
});
states.forEach(function (state) {
	check('all / ' + state, true, R.matches('all', { state: state }));
});
check('draft (not started) is not waiting', false, R.matches('waiting', { state: 'not_started', draft: true }));
check('unknown filter lists nothing', false, R.matches('everything', { state: 'submitted' }));
check('prototype key is not a filter', false, R.matches('toString', { state: 'submitted' }));
check('missing card', false, R.matches('all', null));
check('unknown state only under all', [false, true], [R.matches('waiting', { state: 'odd' }), R.matches('all', { state: 'odd' })]);

console.log('--- keep');
var mixed = [{ user_id: 1, state: 'submitted' }, { user_id: 2, state: 'verified' }, { user_id: 3, state: 'submitted' }, { user_id: 4, state: 'revision' }];
check('waiting keeps waiting cards, in order', [1, 3], R.keep('waiting', mixed).map(function (c) { return c.user_id; }));
check('verified keeps verified only', [2], R.keep('verified', mixed).map(function (c) { return c.user_id; }));
check('all keeps every card', [1, 2, 3, 4], R.keep('all', mixed).map(function (c) { return c.user_id; }));
check('no cards', [], R.keep('waiting', null));
Object.keys(expect).forEach(function (filter) {
	check('no ' + filter + ' result has another status', true, R.keep(filter, mixed).every(function (c) { return c.state === expect[filter]; }));
});

console.log('--- filterOf');
check('submitted -> waiting', 'waiting', R.filterOf('submitted'));
check('verified -> verified', 'verified', R.filterOf('verified'));
check('revision -> revision', 'revision', R.filterOf('revision'));
check('not started -> not_started', 'not_started', R.filterOf('not_started'));
check('unknown -> empty', '', R.filterOf('odd'));

console.log('--- pickNext (focus after a review)');
check('next waiting after i', { index: 3, waiting: true }, R.pickNext(['verified', null, 'revision', 'submitted'], 1));
check('skips leaving cards', { index: 2, waiting: true }, R.pickNext([null, null, 'submitted'], 0));
check('wraps to an earlier waiting card', { index: 0, waiting: true }, R.pickNext(['submitted', null, 'verified'], 1));
check('no waiting: next card after i', { index: 2, waiting: false }, R.pickNext(['verified', null, 'verified'], 1));
check('no waiting, last card: the one before', { index: 0, waiting: false }, R.pickNext(['verified', null], 1));
check('only leaving cards: none', null, R.pickNext([null, null], 0));
check('empty: none', null, R.pickNext([], 0));
check('i = -1 finds the first waiting', { index: 1, waiting: true }, R.pickNext(['verified', 'submitted'], -1));

console.log('--- ordered and nextItem');
var left = [
	{ key: 'stage-1', counts: { waiting: 1 } },
	{ key: 'activity-1', counts: { waiting: 0 } },
	{ key: 'activity-2', counts: { waiting: 1 } },
	{ key: 'activity-3', counts: { waiting: 0 } },
	{ key: 'stage-2', counts: { waiting: 2 } }
];
check('activities first, then stages', ['activity-1', 'activity-2', 'activity-3', 'stage-1', 'stage-2'], R.ordered(left).map(function (i) { return i.key; }));
check('next below with waiting work', 'activity-2', R.nextItem(left, 'activity-1').key);
check('skips items without waiting', 'stage-1', R.nextItem(left, 'activity-2').key);
check('stage after stage', 'stage-2', R.nextItem(left, 'stage-1').key);
check('wraps to the top', 'activity-2', R.nextItem(left, 'stage-2').key);
check('never the current item', null, R.nextItem([{ key: 'activity-1', counts: { waiting: 3 } }], 'activity-1'));
check('nothing waiting anywhere', null, R.nextItem([{ key: 'activity-1', counts: { waiting: 0 } }, { key: 'activity-2', counts: { waiting: 0 } }], 'activity-1'));
check('unknown key: first with waiting work', 'activity-2', R.nextItem(left, 'activity-9').key);
check('no items', null, R.nextItem([], 'activity-1'));

console.log('--- totals');
var items = [
	{ key: 'activity-1', counts: { waiting: 2, revision: 1, verified: 3, not_started: 4 } },
	{ key: 'activity-2', counts: { waiting: 0, revision: 0, verified: 5, not_started: 5 } },
	{ key: 'stage-1', counts: { waiting: 1, revision: 0, verified: 0, not_started: 9 } }
];
check('waiting and verified summed', { waiting: 3, verified: 8 }, R.totals(items));
check('no items', { waiting: 0, verified: 0 }, R.totals([]));
check('missing list', { waiting: 0, verified: 0 }, R.totals(null));

console.log('--- firstKey');
check('first item with work waiting', 'activity-1', R.firstKey(items));
check('skips items without waiting', 'stage-1', R.firstKey(items.slice(1)));
check('nothing waiting: first item', 'activity-2', R.firstKey([items[1]]));
check('no items: null', null, R.firstKey([]));

console.log('--- needsComment');
check('verify: no', false, R.needsComment('verify'));
check('revise: yes', true, R.needsComment('revise'));
check('reopen: yes', true, R.needsComment('reopen'));
check('unknown: no', false, R.needsComment('x'));

console.log('--- filterCount');
var counts = { waiting: 2, revision: 1, verified: 3, not_started: 4 };
check('waiting', 2, R.filterCount(counts, 'waiting'));
check('revision', 1, R.filterCount(counts, 'revision'));
check('verified', 3, R.filterCount(counts, 'verified'));
check('not started', 4, R.filterCount(counts, 'not_started'));
check('all = sum', 10, R.filterCount(counts, 'all'));
check('missing counts', 0, R.filterCount(null, 'all'));

console.log('--- 0.9.0 step reviews');
var W = {
	justNow: 'just now', minAgo: '%s min ago', hoursAgo: '%s h ago', dayAgo: '1 day ago', daysAgo: '%s days ago',
	tabs: { ready: 'Ready', clarify: 'Clarify', revise: 'Revise', replies: 'Replies' },
	tabItems: '%1$s · %2$s items', tabSteps: '%1$s · %2$s steps', tabItemsOne: '%s · 1 item', tabStepsOne: '%s · 1 step',
	stepsReady: '%1$s · %2$s steps ready', stepReady: '%s · 1 step ready', itemStep: '%1$s · %2$s',
	names: { predict: 'Predict', test: 'Test', check: 'Check', stage: 'Stage' }
};
var now = Date.parse('2026-12-20T12:00:00Z');
check('rel: bad', '', R.relTime('', now, W));
check('rel: just now', 'just now', R.relTime('2026-12-20T11:59:40Z', now, W));
check('rel: minutes', '5 min ago', R.relTime('2026-12-20T11:55:00Z', now, W));
check('rel: hours', '3 h ago', R.relTime('2026-12-20T09:00:00Z', now, W));
check('rel: 1 day', '1 day ago', R.relTime('2026-12-19T09:00:00Z', now, W));
check('rel: days', '4 days ago', R.relTime('2026-12-16T09:00:00Z', now, W));
check('rel: future = just now', 'just now', R.relTime('2026-12-21T09:00:00Z', now, W));
check('tab ready counts items', 'Ready · 3 items', R.tabLabel('ready', 3, W));
check('tab clarify counts steps', 'Clarify · 2 steps', R.tabLabel('clarify', 2, W));
check('tab replies counts steps', 'Replies · 0 steps', R.tabLabel('replies', 0, W));
check('tab ready, one item: singular', 'Ready · 1 item', R.tabLabel('ready', 1, W));
check('tab clarify, one step: singular', 'Clarify · 1 step', R.tabLabel('clarify', 1, W));
check('row ready 3', 'Activity 1 · 3 steps ready', R.rowLabel({ tab: 'ready', count: 3, steps: ['predict', 'test', 'check'] }, 'Activity 1', W));
check('row ready 1', 'Activity 2 · 1 step ready', R.rowLabel({ tab: 'ready', count: 1, steps: ['test'] }, 'Activity 2', W));
check('row clarify step', 'Activity 1 · Test', R.rowLabel({ tab: 'clarify', count: 1, steps: ['test'] }, 'Activity 1', W));
check('row stage', 'Stage 3', R.rowLabel({ tab: 'revise', count: 1, steps: ['stage'] }, 'Stage 3', W));
check('tab filter ready', 'waiting', R.tabFilter('ready'));
check('tab filter replies', 'waiting', R.tabFilter('replies'));
check('tab filter clarify', 'clarify', R.tabFilter('clarify'));
check('tab filter revise', 'revision', R.tabFilter('revise'));
check('tab filter unknown', 'waiting', R.tabFilter('x'));
check('decisions ready', ['verify', 'clarify', 'revise'], R.stepDecisions('ready'));
check('decisions clarify', ['verify', 'clarify', 'revise'], R.stepDecisions('clarify'));
check('decisions replied', ['verify', 'clarify', 'revise'], R.stepDecisions('replied'));
check('decisions verified', ['reopen'], R.stepDecisions('verified'));
check('decisions revise', [], R.stepDecisions('revise'));
check('decisions in progress', [], R.stepDecisions('in_progress'));
check('decisions not started', [], R.stepDecisions('not_started'));
check('comment: verify no', false, R.stepNeedsComment('verify'));
check('comment: clarify yes', true, R.stepNeedsComment('clarify'));
check('comment: revise yes', true, R.stepNeedsComment('revise'));
check('comment: reopen yes', true, R.stepNeedsComment('reopen'));
check('chip ready', 'ready', R.chipFor('ready'));
check('chip replied', 'replied', R.chipFor('replied'));
check('chip in progress none', '', R.chipFor('in_progress'));
check('chip not started none', '', R.chipFor('not_started'));
check('key t-activities', true, R.isWorkspaceKey('t-activities'));
check('key t-projects', true, R.isWorkspaceKey('t-projects'));
check('key t-written', true, R.isWorkspaceKey('t-written'));
check('key t-item-activity-2', true, R.isWorkspaceKey('t-item-activity-2'));
check('key t-item-stage-7', true, R.isWorkspaceKey('t-item-stage-7'));
check('key t-item-exam-1 no', false, R.isWorkspaceKey('t-item-exam-1'));
check('key teacher no', false, R.isWorkspaceKey('teacher'));
check('percent', 50, R.percent(2, 4));
check('percent zero total', 0, R.percent(2, 0));
check('percent capped', 100, R.percent(5, 4));

console.log('\n' + (checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
