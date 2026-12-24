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

console.log('\n' + (checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
