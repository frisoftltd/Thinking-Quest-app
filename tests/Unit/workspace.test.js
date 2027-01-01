/*
 * Node test for the plain parts of assets/src/learner/workspace.js (0.7.0): which menu entry a
 * screen belongs to, which place is stored for a screen, and where "Continue where I left off"
 * goes for a stored place; 0.7.1: My chapter pills, count and the My activities target.
 * No npm packages.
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
	['project', 'project'], ['stage-7', 'project'], ['teacher', 'teacher'], ['learner-42', 'teacher'], ['exam', 'exam'], ['t-exams', 't-exams'], ['t-exam-12', 't-exams'], ['activity-0', 'home'], ['stage-x', 'home']].forEach(function (c) {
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

// 0.7.1: My chapter pills, count and the My activities target (same rules as HomeSummary).
console.log('--- homeStatus');
check('never opened, open', 'start', W.homeStatus(null, 0, false));
check('never opened, waits', 'locked', W.homeStatus(null, 1, false));
check('saved draft', 'continue', W.homeStatus({ status: 'draft', saved_at: '2026-12-20T09:00:00Z' }, 0, false));
check('file only', 'continue', W.homeStatus({ status: 'draft', saved_at: null, file: { id: 3 } }, 0, false));
check('empty draft, waits', 'locked', W.homeStatus({ status: 'draft', saved_at: null }, 2, false));
check('submitted', 'submitted', W.homeStatus({ status: 'submitted' }, 0, false));
check('sent back', 'revise', W.homeStatus({ status: 'revision' }, 0, false));
check('verified', 'verified', W.homeStatus({ status: 'verified' }, 1, false));
check('preview', 'start', W.homeStatus({ status: 'verified' }, 1, true));

console.log('--- projectStatus');
function stagesWith(map) {
	var out = {};
	for (var n = 1; n <= 7; n++) { out['stage-' + n] = { status: 'draft', saved_at: null }; }
	Object.keys(map || {}).forEach(function (k) { out[k] = map[k]; });
	return out;
}
check('not available', 'soon', W.projectStatus(stagesWith(), false, false));
check('preview', 'start', W.projectStatus(stagesWith(), true, true));
check('nothing yet', 'start', W.projectStatus(stagesWith(), true, false));
check('no items', 'start', W.projectStatus({}, true, false));
check('one started', 'continue', W.projectStatus(stagesWith({ 'stage-2': { status: 'draft', saved_at: '2026-12-21T09:00:00Z' } }), true, false));
check('one sent back', 'revise', W.projectStatus(stagesWith({ 'stage-6': { status: 'revision' } }), true, false));
var sent = {}; for (var sn = 1; sn <= 7; sn++) { sent['stage-' + sn] = { status: 'submitted' }; }
check('all sent', 'submitted', W.projectStatus(sent, true, false));
var ver = {}; for (sn = 1; sn <= 7; sn++) { ver['stage-' + sn] = { status: 'verified' }; }
check('all verified', 'verified', W.projectStatus(ver, true, false));

console.log('--- homeCount');
var acts = ['activity-1', 'activity-2', 'activity-3'];
check('new learner', { verified: 0, total: 10 }, W.homeCount({}, acts, true));
check('no project', { verified: 0, total: 3 }, W.homeCount({}, acts, false));
check('verified activities and stages', { verified: 2, total: 10 }, W.homeCount({ 'activity-1': { status: 'verified' }, 'activity-2': { status: 'revision' }, 'stage-4': { status: 'verified' }, other: { status: 'verified' } }, acts, true));
check('stages ignored without the project', { verified: 1, total: 3 }, W.homeCount({ 'activity-1': { status: 'verified' }, 'stage-4': { status: 'verified' } }, acts, false));
check('does not change the keys passed in', 3, (function () { W.homeCount({}, acts, true); return acts.length; })());

console.log('--- nextActivity');
function lockFrom(map) { return function (k) { return map[k] || 0; }; }
check('new learner: Activity 1', 'activity-1', W.nextActivity(acts, {}, lockFrom({ 'activity-2': 1, 'activity-3': 2 }), null));
check('Activity 1 submitted: Activity 2', 'activity-2', W.nextActivity(acts, { 'activity-1': { status: 'submitted' } }, lockFrom({ 'activity-3': 2 }), null));
check('sent back comes first', 'activity-1', W.nextActivity(acts, { 'activity-1': { status: 'revision' }, 'activity-2': { status: 'draft' } }, lockFrom({}), null));
check('verified skipped', 'activity-3', W.nextActivity(acts, { 'activity-1': { status: 'verified' }, 'activity-2': { status: 'submitted' } }, lockFrom({}), null));
check('locked skipped', 'activity-3', W.nextActivity(acts, { 'activity-1': { status: 'verified' } }, lockFrom({ 'activity-2': 9 }), null));
var done = { 'activity-1': { status: 'verified', saved_at: '2026-12-20T09:00:00Z' }, 'activity-2': { status: 'submitted', saved_at: '2026-12-22T09:00:00Z' }, 'activity-3': { status: 'verified', saved_at: '2026-12-21T09:00:00Z' } };
check('all done: the saved place', 'activity-3', W.nextActivity(acts, done, lockFrom({}), { kind: 'activity', key: 'activity-3' }));
check('all done, place elsewhere: newest save', 'activity-2', W.nextActivity(acts, done, lockFrom({}), { kind: 'vault', key: '' }));
check('all done, place gone: newest save', 'activity-2', W.nextActivity(acts, done, lockFrom({}), { kind: 'activity', key: 'activity-9' }));
check('all done, nothing saved: the last one', 'activity-3', W.nextActivity(acts, { 'activity-1': { status: 'verified' }, 'activity-2': { status: 'verified' }, 'activity-3': { status: 'submitted' } }, null, null));
check('no activities', null, W.nextActivity([], {}, null, null));

console.log('--- placeFor turn (0.8.0)');
check('prediction page on step 0', 2, W.placeFor({ key: 'activity-2', step: 0, v3: true, turn: { prediction: 2 } }).prediction);
check('trial tab on step 1', 4, W.placeFor({ key: 'activity-2', step: 1, v3: true, turn: { trial: 4 } }).trial);
check('prediction ignored on step 1', undefined, W.placeFor({ key: 'activity-2', step: 1, v3: true, turn: { prediction: 2 } }).prediction);
check('trial ignored on step 0', undefined, W.placeFor({ key: 'activity-2', step: 0, v3: true, turn: { trial: 2 } }).trial);
check('prediction 0 ignored', undefined, W.placeFor({ key: 'activity-2', step: 0, v3: true, turn: { prediction: 0 } }).prediction);
check('string ignored', undefined, W.placeFor({ key: 'activity-2', step: 0, v3: true, turn: { prediction: '2' } }).prediction);
check('no turn: as 0.7.1', { kind: 'activity', key: 'activity-2', step: '0', field: '' }, W.placeFor({ key: 'activity-2', step: 0, v3: true }));
check('v2 activity: no turn', { kind: 'activity', key: 'activity-1', step: '', field: '' }, W.placeFor({ key: 'activity-1', step: 0, v3: false, turn: { prediction: 1 } }));

console.log('--- dashRedirect (0.8.0)');
[['', true, true], ['#', true, true], ['#tq-home', true, true], ['#tq-activity-2', true, false], ['#tq-vault-start', true, false], ['', false, false], ['#tq-home', null, false]].forEach(function (c) {
	check('dashRedirect(' + JSON.stringify(c[0]) + ', ' + c[1] + ')', c[2], W.dashRedirect(c[0], c[1]));
});

console.log('--- vaultAnchor (0.8.0)');
check('when_started', 'start', W.vaultAnchor('when_started'));
check('drive', 'drive', W.vaultAnchor('drive'));
check('turn', 'turn', W.vaultAnchor('turn'));
check('none', '', W.vaultAnchor(null));

console.log('--- menuFor (0.9.0 teacher workspace)');
[['t-activities', 't-activities'], ['t-written', 't-activities'], ['t-item-activity-3', 't-activities'], ['t-projects', 't-projects'], ['t-item-stage-2', 't-projects'], ['teacher', 'teacher'], ['learner-12', 'teacher']].forEach(function (c) {
	check('menuFor(' + JSON.stringify(c[0]) + ')', c[1], W.menuFor(c[0]));
});

console.log('\n' + (checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
