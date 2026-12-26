/*
 * Node test for the plain helpers of assets/src/learner/activity3.js (0.6.0). No npm packages.
 * The option lists come from content/chapter-01/v3.php through `php` when it is on the PATH;
 * otherwise a small synthetic copy of the ids is used.
 * Run: node tests/Unit/activity3.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var childProcess = require('child_process');
var P = require(path.join(__dirname, '..', '..', 'assets', 'src', 'learner', 'activity3.js'));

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

function opts(list) {
	return list.map(function (id) {
		return { id: id, label: id };
	});
}

var content = null;
try {
	var file = path.join(__dirname, '..', '..', 'content', 'chapter-01', 'v3.php').replace(/\\/g, '/');
	content = JSON.parse(childProcess.execFileSync('php', ['-r', 'define("ABSPATH", "x"); echo json_encode(require "' + file + '");'], { encoding: 'utf8' }));
	console.log('INFO  option lists read from content/chapter-01/v3.php');
} catch (e) {
	console.log('INFO  php not found: synthetic option lists');
	var match = opts(['yes', 'partly', 'no']);
	content = {
		labels: { dirs: opts(['n', 'e', 's', 'w']) },
		activities: [
			{ key: 'activity-1', flow: 'drive', predict: { options: opts(['start', 'ahead200', 'ahead600', 'behind200', 'else']) }, test: { where: opts(['start', 'ahead200', 'ahead600', 'behind200', 'else']), match: match }, apply: { ops: ['drive_forward', 'drive_reverse'], max_blocks: 1, start: { x: 0, y: 750, heading: 0 } } },
			{ key: 'activity-2', flow: 'turns', test: { match: opts(['all', 'two', 'one', 'none']) }, apply: { choices: opts(['left90', 'right90', 'left180', 'right180']) } },
			{ key: 'activity-3', flow: 'grid', predict: { grid: { x_min: -3, x_max: 3, y_min: -1, y_max: 5, square: 200 } }, test: { where: opts(['start', 'e200n400', 'e400n200', 'w200n400', 'n600', 'else']), match: match }, apply: { ops: ['drive_forward', 'drive_reverse', 'turn_left', 'turn_right'], max_blocks: 20, start: { x: 200, y: 400, heading: 90 } } }
		]
	};
}
var labels = content.labels;
var a1 = content.activities[0];
var a2 = content.activities[1];
var a3 = content.activities[2];

console.log('--- Text and content');
check('isBlank: spaces and zero-width', true, P.isBlank(' \u200b\u00a0\n'));
check('isBlank: text', false, P.isBlank(' a '));
check('isBlank: null', true, P.isBlank(null));
check('hasContent: empty response', false, P.hasContent(P.emptyResponse('grid')));
check('hasContent: format only', false, P.hasContent({ format: 3 }));
check('hasContent: ran true', true, P.hasContent({ ran: true }));
check('hasContent: deep number', true, P.hasContent({ blocks: [{ op: '', v: 5 }] }));
check('isV3Draft: 3', true, P.isV3Draft({ format: 3 }));
check('isV3Draft: "3"', false, P.isV3Draft({ format: '3' }));
check('isV3Draft: null', false, P.isV3Draft(null));

console.log('--- Empty responses (same keys as the server)');
check('drive keys', ['format', 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks'], Object.keys(P.emptyResponse('drive')));
check('turns keys', ['format', 'p', 'why', 't', 'match', 'explain', 'pick'], Object.keys(P.emptyResponse('turns')));
check('grid keys', ['format', 'point', 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks'], Object.keys(P.emptyResponse('grid')));

console.log('--- normalize');
check('version 2 draft becomes empty', P.emptyResponse('drive'), P.normalize('drive', { prediction: 'x' }, a1, labels));
check('null becomes empty', P.emptyResponse('turns'), P.normalize('turns', null, a2, labels));
var n1 = P.normalize('drive', { format: 3, pred: 'ahead200', where: 'nowhere', face: 'up', ran: 'yes', reason: 7, blocks: [{ op: 'turn_left', v: 90 }] }, a1, labels);
check('drive: known id kept, unknown ids dropped', ['ahead200', '', '', false, ''], [n1.pred, n1.where, n1.face, n1.ran, n1.reason]);
check('drive: turn op on activity 1 is dropped (the number stays, as on the server)', [{ op: '', v: 90 }], n1.blocks);
var n1b = P.normalize('drive', { format: 3, blocks: [{ op: 'drive_forward', v: 100 }, { op: 'drive_forward', v: 200 }] }, a1, labels);
check('drive: blocks cut to max_blocks', 1, n1b.blocks.length);
check('drive: out-of-range number becomes null', [{ op: 'drive_forward', v: null }], P.normalize('drive', { format: 3, blocks: [{ op: 'drive_forward', v: 2001 }] }, a1, labels).blocks);
var n2 = P.normalize('turns', { format: 3, p: ['e', 'x'], why: ['a'], t: ['s', 's', 's', 's'], pick: 'right90', match: 'two' }, a2, labels);
check('turns: three slots, unknown ids empty', [['e', '', ''], ['a', '', ''], ['s', 's', 's'], 'right90', 'two'], [n2.p, n2.why, n2.t, n2.pick, n2.match]);
check('grid: valid point kept', '1,2', P.normalize('grid', { format: 3, point: '1,2' }, a3, labels).point);
check('grid: point outside the grid dropped', '', P.normalize('grid', { format: 3, point: '4,2' }, a3, labels).point);
check('grid: prediction is a direction', 'e', P.normalize('grid', { format: 3, pred: 'e' }, a3, labels).pred);

console.log('--- missing (same order as the server)');
check('drive: nothing', ['pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks'], P.missing('drive', P.emptyResponse('drive'), a1));
check('grid: nothing', ['point', 'pred', 'reason', 'ran', 'where', 'face', 'match', 'explain', 'blocks'], P.missing('grid', P.emptyResponse('grid'), a3));
check('turns: nothing', ['p.0', 'why.0', 'p.1', 'why.1', 'p.2', 'why.2', 't.0', 't.1', 't.2', 'match', 'explain', 'pick'], P.missing('turns', P.emptyResponse('turns'), a2));
var full = { format: 3, point: '0,1', pred: 'n', reason: 'r', ran: true, where: 'start', face: 'n', match: 'yes', explain: 'e', blocks: [{ op: 'turn_left', v: 90 }, { op: '', v: 200 }, { op: 'drive_forward', v: null }] };
check('grid: incomplete rows', ['blocks.1.op', 'blocks.2.v'], P.missing('grid', full, a3));
full.blocks = [];
check('grid: no rows', ['blocks'], P.missing('grid', full, a3));
full.reason = '\u200b ';
full.blocks = [{ op: 'turn_left', v: 90 }];
check('grid: blank reason', ['reason'], P.missing('grid', full, a3));

console.log('--- stepOf (where the pre-check sends the learner)');
check('point -> step 1', { step: 0 }, P.stepOf('grid', 'point'));
check('reason -> step 1', { step: 0 }, P.stepOf('drive', 'reason'));
check('ran -> step 2', { step: 1 }, P.stepOf('drive', 'ran'));
check('blocks.0.v -> step 3', { step: 2 }, P.stepOf('grid', 'blocks.0.v'));
check('turns why.1 -> predict page 2', { step: 0, page: 1 }, P.stepOf('turns', 'why.1'));
check('turns t.2 -> test 3', { step: 1, trial: 2 }, P.stepOf('turns', 't.2'));
check('turns match -> compare page', { step: 1, trial: 3 }, P.stepOf('turns', 'match'));
check('turns pick -> step 3', { step: 2 }, P.stepOf('turns', 'pick'));

console.log('--- Locks (same rules as the server)');
function item(status, more) {
	var out = { status: status, submission_id: 0, file: null, draft: null };
	Object.keys(more || {}).forEach(function (k) {
		out[k] = more[k];
	});
	return out;
}
check('activity 1 never locked', 0, P.lockedBy('activity-1', {}));
check('activity 2 locked when nothing exists', 1, P.lockedBy('activity-2', {}));
check('activity 3 locked by 2', 2, P.lockedBy('activity-3', { 'activity-1': item('submitted') }));
['submitted', 'revision', 'verified'].forEach(function (s) {
	check('activity 1 ' + s + ': activity 2 open', 0, P.lockedBy('activity-2', { 'activity-1': item(s) }));
});
check('activity 1 draft: activity 2 locked', 1, P.lockedBy('activity-2', { 'activity-1': item('draft', { draft: { format: 3, pred: 'start' } }) }));
var withdrawn = {
	'activity-1': item('draft', { submission_id: 4, draft: { format: 3, pred: 'start' } }),
	'activity-2': item('draft', { draft: { format: 3, p: ['e', '', ''] } }),
	'activity-3': item('draft')
};
check('withdrawn activity 1, activity 2 has work: stays open', 0, P.lockedBy('activity-2', withdrawn));
check('withdrawn activity 1: activity 3 still locked by 2', 2, P.lockedBy('activity-3', withdrawn));
check('activity 2 with only a file is open', 0, P.lockedBy('activity-2', { 'activity-2': item('draft', { file: { name: 'x.png' } }) }));
check('activity 2 with an empty draft is locked', 1, P.lockedBy('activity-2', { 'activity-2': item('draft', { draft: P.emptyResponse('turns') }) }));

console.log('--- simulate and headings');
var s1 = P.simulate(a1.apply.start, [{ op: 'drive_reverse', v: 750 }]);
check('activity 1: reverse 750 from 750 ahead reaches START facing north', [0, 0, 0], [s1.x, s1.y, s1.d]);
var s3 = P.simulate(a3.apply.start, [{ op: 'turn_right', v: 90 }, { op: 'drive_forward', v: 400 }, { op: 'turn_right', v: 90 }, { op: 'drive_forward', v: 200 }, { op: 'turn_right', v: 90 }]);
check('activity 3: a trip home', [0, 0, 0, 5], [s3.x, s3.y, s3.d, s3.count]);
var s4 = P.simulate({ x: 0, y: 0, heading: 0 }, [{ op: 'drive_forward', v: 200 }, { op: '', v: 100 }, { op: 'drive_forward', v: 200 }]);
check('stops at the first incomplete block', [0, 200, 1], [s4.x, s4.y, s4.count]);
check('turn left from north is west', 270, P.simulate({ x: 0, y: 0, heading: 0 }, [{ op: 'turn_left', v: 90 }]).d);
check('turn right 360 is north', 0, P.simulate({ x: 0, y: 0, heading: 0 }, [{ op: 'turn_right', v: 360 }]).d);
check('headingId 0/90/180/270', ['n', 'e', 's', 'w'], [0, 90, 180, 270].map(P.headingId));
check('headingId -90 is west', 'w', P.headingId(-90));
check('headingId 45 has no id', '', P.headingId(45));
var t = { east: '%s mm east', west: '%s mm west', northOf: '%s mm north', southOf: '%s mm south' };
check('coordText east and north', '200 mm east, 400 mm north', P.coordText(200, 400, t));
check('coordText west and south', '200 mm west, 200 mm south', P.coordText(-200, -200, t));
check('coordText at START', '', P.coordText(0.2, -0.3, t));

console.log('--- Ranges and points');
check('drive 1 and 2000 valid', [true, true], [P.validValue('drive_forward', 1), P.validValue('drive_reverse', 2000)]);
check('drive 0, 2001, 1.5 invalid', [false, false, false], [P.validValue('drive_forward', 0), P.validValue('drive_forward', 2001), P.validValue('drive_forward', 1.5)]);
check('turn 360 valid, 361 invalid', [true, false], [P.validValue('turn_left', 360), P.validValue('turn_left', 361)]);
check('turn "90" (string) invalid', false, P.validValue('turn_left', '90'));
check('range of a turn', { min: 1, max: 360 }, P.range('turn_right'));
check('points valid', [true, true, true], ['', '-3,-1', '3,5'].map(function (p) { return P.validPoint(p, a3); }));
check('points refused', [false, false, false, false], ['-0,1', '4,0', '0,6', '1, 2'].map(function (p) { return P.validPoint(p, a3); }));

console.log('--- Progress');
check('drive: nothing done', [false, false, false], P.stepsDone('drive', P.emptyResponse('drive'), 'draft'));
check('submitted: all done', [true, true, true], P.stepsDone('drive', P.emptyResponse('drive'), 'submitted'));
check('verified: all done', [true, true, true], P.stepsDone('turns', P.emptyResponse('turns'), 'verified'));
var g = P.emptyResponse('grid');
g.pred = 'n';
g.reason = 'x';
check('grid: predict needs the point too', [false, false, false], P.stepsDone('grid', g, 'draft'));
g.point = '0,1';
check('grid: predict done', [true, false, false], P.stepsDone('grid', g, 'draft'));
var tr = P.emptyResponse('turns');
tr.p = ['e', 'w', 's'];
tr.why = ['a', 'b', ''];
check('turns: not all predicted', false, P.allPredicted(tr));
tr.why[2] = 'c';
check('turns: all predicted', true, P.allPredicted(tr));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
