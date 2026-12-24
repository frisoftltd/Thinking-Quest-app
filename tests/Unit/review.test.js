/*
 * Node test for the pure helpers of assets/src/teacher/review.js (0.5.0 Teacher dashboard).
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

console.log('--- nextWaiting');
var cards = [{ state: 'verified' }, { state: 'submitted' }, { state: 'revision' }, { state: 'submitted' }, { state: 'not_started' }];
check('after 0 -> 1', 1, R.nextWaiting(cards, 0));
check('after 1 -> 3', 3, R.nextWaiting(cards, 1));
check('after 3 -> none', -1, R.nextWaiting(cards, 3));
check('after last -> none', -1, R.nextWaiting(cards, 4));
check('empty list', -1, R.nextWaiting([], 0));
check('from -1 finds the first', 1, R.nextWaiting(cards, -1));
check('holes are skipped', 2, R.nextWaiting([{ state: 'verified' }, null, { state: 'submitted' }], 0));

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
