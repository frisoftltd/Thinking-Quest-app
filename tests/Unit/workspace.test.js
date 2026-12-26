/*
 * Node test for the plain parts of assets/src/learner/workspace.js (0.7.0): which menu entry a
 * screen belongs to, which place is stored for a screen, and where "Continue where I left off"
 * goes for a stored place. No npm packages.
 * Run: node tests/Unit/workspace.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var W = require(path.join(__dirname, '..', '..', 'assets', 'src', 'learner', 'workspace.js'));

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

console.log('--- menuFor');
[[null, 'home'], ['', 'home'], ['home', 'home'], ['vault', 'vault'], ['activities', 'activities'], ['activity-1', 'activities'], ['activity-12', 'activities'],
	['project', 'project'], ['stage-7', 'project'], ['teacher', 'teacher'], ['learner-42', 'teacher'], ['exam', 'home'], ['activity-0', 'home'], ['stage-x', 'home']].forEach(function (c) {
	check('menuFor(' + JSON.stringify(c[0]) + ')', c[1], W.menuFor(c[0]));
});

console.log('--- placeFor');
check('no screen: nothing stored', null, W.placeFor({ key: null }));
check('activity v3 with step and field', { kind: 'activity', key: 'activity-2', step: '1', field: 'tq-a3-x' }, W.placeFor({ key: 'activity-2', step: 1, field: 'tq-a3-x', v3: true }));
check('activity v2: no step', { kind: 'activity', key: 'activity-1', step: '', field: '' }, W.placeFor({ key: 'activity-1', step: 1, field: '', v3: false }));
check('step 21 dropped', '', W.placeFor({ key: 'activity-1', step: 21, v3: true }).step);
check('negative step dropped', '', W.placeFor({ key: 'activity-1', step: -1, v3: true }).step);
check('field with a space dropped', '', W.placeFor({ key: 'activity-1', field: 'a b', v3: true }).field);
check('field of 65 characters dropped', '', W.placeFor({ key: 'activity-1', field: 'a' + new Array(66).join('b'), v3: true }).field);
check('stage: field, no step', { kind: 'stage', key: 'stage-3', step: '', field: 'tq-s3' }, W.placeFor({ key: 'stage-3', step: 2, field: 'tq-s3' }));
check('vault', { kind: 'vault', key: '', step: '', field: '' }, W.placeFor({ key: 'vault', field: 'tq-vt-1-mm' }));
check('My activities', { kind: 'activities', key: '', step: '', field: '' }, W.placeFor({ key: 'activities' }));
check('My project', { kind: 'project', key: '', step: '', field: '' }, W.placeFor({ key: 'project' }));
check('teacher page: nothing stored', null, W.placeFor({ key: 'teacher' }));
check('learner card: nothing stored', null, W.placeFor({ key: 'learner-5' }));
check('unknown key: nothing stored', null, W.placeFor({ key: 'exam' }));

console.log('--- resolve');
var ACTS = ['activity-1', 'activity-2', 'activity-3'];
function state(extra) {
	var s = {
		activities: ACTS,
		versions: { 'activity-1': 13, 'activity-2': 13, 'activity-3': 13, 'stage-1': 9 },
		lockedBy: function () { return 0; },
		firstOpen: 'activity-1',
		projectOpen: true,
		projectUnlocked: true,
		stageValid: function (k) { return /^stage-[1-7]$/.test(k); }
	};
	Object.keys(extra || {}).forEach(function (k) { s[k] = extra[k]; });
	return s;
}
check('nothing stored: first open activity', { key: 'activity-1', step: null, field: '', note: '', lockedBy: 0 }, W.resolve(null, state()));
check('nothing stored, Activity 1 submitted: Activity 2', 'activity-2', W.resolve(null, state({ firstOpen: 'activity-2' })).key);
check('activity: same place, step and field', { key: 'activity-2', step: 1, field: 'tq-x', note: '', lockedBy: 0 }, W.resolve({ kind: 'activity', key: 'activity-2', step: '1', field: 'tq-x', version: 13 }, state()));
check('activity without step: step null', null, W.resolve({ kind: 'activity', key: 'activity-2', step: '', field: '', version: 13 }, state()).step);
check('activity locked: the activity it waits for, with a note', { key: 'activity-1', step: null, field: '', note: 'locked', lockedBy: 1 },
	W.resolve({ kind: 'activity', key: 'activity-2', step: '1', field: 'tq-x', version: 13 }, state({ lockedBy: function (k) { return k === 'activity-2' ? 1 : 0; } })));
check('activity changed (other content version): its beginning, with a note', { key: 'activity-2', step: null, field: '', note: 'changed', lockedBy: 0 },
	W.resolve({ kind: 'activity', key: 'activity-2', step: '1', field: 'tq-x', version: 9 }, state()));
check('activity stored without version: not treated as changed', '', W.resolve({ kind: 'activity', key: 'activity-2', step: '1', version: 0 }, state()).note);
check('activity gone: first open, note missing', { key: 'activity-1', step: null, field: '', note: 'missing', lockedBy: 0 }, W.resolve({ kind: 'activity', key: 'activity-9', version: 13 }, state()));
check('lock wins over a version change', 'locked', W.resolve({ kind: 'activity', key: 'activity-3', version: 9 }, state({ lockedBy: function (k) { return k === 'activity-3' ? 2 : 0; } })).note);
check('stage: same place with field', { key: 'stage-1', step: null, field: 'tq-s1', note: '', lockedBy: 0 }, W.resolve({ kind: 'stage', key: 'stage-1', field: 'tq-s1', version: 9 }, state()));
check('stage, project still locked: My project with a note', { key: 'project', step: null, field: '', note: 'project', lockedBy: 0 }, W.resolve({ kind: 'stage', key: 'stage-3' }, state({ projectUnlocked: false })));
check('stage, project not in this chapter: first open, note missing', 'missing', W.resolve({ kind: 'stage', key: 'stage-3' }, state({ projectOpen: false })).note);
check('stage that no longer exists: My project, note missing', { key: 'project', step: null, field: '', note: 'missing', lockedBy: 0 }, W.resolve({ kind: 'stage', key: 'stage-9' }, state()));
check('stage changed: its beginning, note changed', 'changed', W.resolve({ kind: 'stage', key: 'stage-1', field: 'tq-s1', version: 4 }, state()).note);
check('project', 'project', W.resolve({ kind: 'project' }, state()).key);
check('project not in this chapter: first open, note missing', 'missing', W.resolve({ kind: 'project' }, state({ projectOpen: false })).note);
check('vault', { key: 'vault', step: null, field: '', note: '', lockedBy: 0 }, W.resolve({ kind: 'vault' }, state()));
check('My activities', 'activities', W.resolve({ kind: 'activities' }, state()).key);
check('home: first open activity', 'activity-1', W.resolve({ kind: 'home' }, state()).key);
check('unknown kind: first open activity', { key: 'activity-1', step: null, field: '', note: '', lockedBy: 0 }, W.resolve({ kind: 'exam' }, state()));
check('no activities at all: key null', null, W.resolve(null, state({ activities: [], firstOpen: null })).key);

console.log('\n' + (checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
