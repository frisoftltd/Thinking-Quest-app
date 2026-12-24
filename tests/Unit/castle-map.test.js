/*
 * Node test for assets/src/shared/castle-map.js (0.4.0 Castle Explorer map). No npm packages.
 * Run: node tests/Unit/castle-map.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var M = require(path.join(__dirname, '..', '..', 'assets', 'src', 'shared', 'castle-map.js'));

var checks = 0;
var failures = 0;

function check(name, expected, actual) {
	checks++;
	var ok = JSON.stringify(expected) === JSON.stringify(actual);
	if (ok) {
		console.log('PASS  ' + name);
	} else {
		failures++;
		console.log('FAIL  ' + name + ' (expected ' + JSON.stringify(expected) + ', got ' + JSON.stringify(actual) + ')');
	}
}

console.log('--- Limits (same as StageValidator)');
check('limits', { steps: 40, tests: 10, drive: 3000, turn: 360, colours: 6 }, M.LIMITS);
check('start', { x: 1000, y: 1700, heading: 0 }, M.START);
check('five castles', 5, M.CASTLES.length);
check('six colours', 6, M.COLOURS.length);

console.log('--- isValidStep');
check('drive 1', true, M.isValidStep({ k: 0, v: 1, c: 0 }, true));
check('reverse 3000', true, M.isValidStep({ k: 1, v: 3000, c: 5 }, true));
check('turn 360', true, M.isValidStep({ k: 3, v: 360, c: 0 }, true));
check('mark 0', true, M.isValidStep({ k: 4, v: 0, c: 2 }, true));
check('drive 0', false, M.isValidStep({ k: 0, v: 0, c: 0 }, true));
check('drive 3001', false, M.isValidStep({ k: 0, v: 3001, c: 0 }, true));
check('turn 361', false, M.isValidStep({ k: 2, v: 361, c: 0 }, true));
check('drive 12.5', false, M.isValidStep({ k: 0, v: 12.5, c: 0 }, true));
check('drive "500"', false, M.isValidStep({ k: 0, v: '500', c: 0 }, true));
check('mark 10', false, M.isValidStep({ k: 4, v: 10, c: 0 }, true));
check('colour 6', false, M.isValidStep({ k: 0, v: 10, c: 6 }, true));
check('route step needs a colour', false, M.isValidStep({ k: 0, v: 10 }, true));
check('extra field', false, M.isValidStep({ k: 0, v: 10, c: 0, x: 1 }, true));
check('algorithm block', true, M.isValidStep({ k: 3, v: 90 }, false));
check('algorithm: no colour', false, M.isValidStep({ k: 0, v: 10, c: 0 }, false));
check('algorithm: no mark', false, M.isValidStep({ k: 4, v: 0 }, false));
check('null', false, M.isValidStep(null, true));

console.log('--- amount (typed values)');
check('"500" mm', 500, M.amount(0, '500'));
check('"0" refused', null, M.amount(0, '0'));
check('"12.5" refused', null, M.amount(1, '12.5'));
check('"3001" refused', null, M.amount(0, '3001'));
check('"360" degrees', 360, M.amount(2, '360'));
check('"361" degrees refused', null, M.amount(3, '361'));
check('"" refused', null, M.amount(0, ''));
check('"abc" refused', null, M.amount(0, 'abc'));
check('mark is always 0', 0, M.amount(4, 'anything'));

console.log('--- run');
var empty = M.run([]);
check('empty route: at the start', [1000, 1700, 0, 0, false, 0], [empty.x, empty.y, empty.heading, empty.visits, empty.out, empty.fromStart]);
var r = M.run([{ k: 0, v: 500, c: 0 }, { k: 3, v: 90, c: 0 }, { k: 0, v: 300, c: 1 }, { k: 4, v: 0, c: 1 }]);
check('forward 500 goes up', { x1: 1000, y1: 1700, x2: 1000, y2: 1200, c: 0, reverse: false }, r.segments[0]);
check('turn right 90 then forward goes right', { x1: 1000, y1: 1200, x2: 1300, y2: 1200, c: 1, reverse: false }, r.segments[1]);
check('pose', [1300, 1200, 90], [r.x, r.y, r.heading]);
check('visit mark numbered 1 at the robot', [{ x: 1300, y: 1200, n: 1, c: 1 }], r.marks);
check('distance from start', 583, Math.round(r.fromStart));
check('vertical drive label shifted right', { x: 1205, y: 1410, c: 0, kind: 'drive', v: 500, left: false }, r.labels[0]);
check('turn label', { x: 815, y: 1260, c: 0, kind: 'turn', v: 90, left: false }, r.labels[1]);
var back = M.run([{ k: 1, v: 200, c: 2 }]);
check('reverse goes down, dashed', { x1: 1000, y1: 1700, x2: 1000, y2: 1900, c: 2, reverse: true }, back.segments[0]);
check('reverse keeps the heading', 0, back.heading);
check('left turn wraps', 270, M.run([{ k: 2, v: 90, c: 0 }]).heading);
check('360 turn returns to 0', 0, M.run([{ k: 3, v: 360, c: 0 }]).heading);
check('turn 180 then forward goes down (no float noise)', [1000, 1800], (function () { var m = M.run([{ k: 3, v: 180, c: 0 }, { k: 0, v: 100, c: 0 }]); return [m.x, m.y]; }()));
check('leaving the playground is reported', true, M.run([{ k: 0, v: 1800, c: 0 }]).out);
check('coming back still reports it left', true, M.run([{ k: 0, v: 1800, c: 0 }, { k: 1, v: 1800, c: 0 }]).out);
check('label near the right edge shifts left', -205 + 1700, M.run([{ k: 3, v: 90, c: 0 }, { k: 0, v: 700, c: 0 }, { k: 2, v: 90, c: 0 }, { k: 0, v: 200, c: 0 }]).labels[3].x);
check('visits counted', 2, M.run([{ k: 4, v: 0, c: 0 }, { k: 4, v: 0, c: 1 }]).visits);

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
