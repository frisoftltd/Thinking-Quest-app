/*
 * Node test for assets/src/shared/route-math.js. No npm packages.
 * Run: node tests/Unit/route-math.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var M = require(path.join(__dirname, '..', '..', 'assets', 'src', 'shared', 'route-math.js'));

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

function drive(dir, value) {
	return { type: 'drive', dir: dir, value: value };
}

function turn(dir, value) {
	return { type: 'turn', dir: dir, value: value };
}

function end(blocks) {
	var r = M.run(blocks);
	return { x: r.x, y: r.y, heading: r.heading };
}

console.log('--- Required cases');
var first = [drive('forward', 400), turn('right', 90), drive('forward', 200)];
check('forward 400, right 90, forward 200 = (200 east, 400 north), heading 90', { x: 200, y: 400, heading: 90 }, end(first));
var back = first.concat([drive('reverse', 200), turn('left', 90), drive('reverse', 400)]);
check('then reverse 200, left 90, reverse 400 = (0, 0), heading 0', { x: 0, y: 0, heading: 0 }, end(back));
check('left 90 = heading 270', 270, M.run([turn('left', 90)]).heading);
var square = [];
for (var i = 0; i < 4; i++) {
	square.push(drive('forward', 200), turn('right', 90));
}
check('four times forward 200 and right 90 = (0, 0), heading 0', { x: 0, y: 0, heading: 0 }, end(square));

console.log('--- More');
check('start is (0, 0) facing north', { x: 0, y: 0, heading: 0 }, end([]));
check('reverse moves backwards without turning', { x: 0, y: -300, heading: 0 }, end([drive('reverse', 300)]));
check('right 360 keeps heading 0', 0, M.run([turn('right', 360)]).heading);
check('left 450 = heading 270', 270, M.run([turn('left', 360), turn('left', 90)]).heading);
check('heading never negative or 360', true, [M.normalizeHeading(-90), M.normalizeHeading(360), M.normalizeHeading(720)].every(function (h) {
	return h >= 0 && h <= 359;
}));
check('no -0 in results', '0,0', (function () {
	var r = M.run([drive('forward', 200), turn('left', 180), drive('forward', 200)]);
	return [Object.is(r.x, -0) ? '-0' : String(r.x), Object.is(r.y, -0) ? '-0' : String(r.y)].join(',');
}()));
check('blocks counted', 3, M.run(first).blocks);
check('points: start plus one per drive', 3, M.run(first).points.length);
check('invalid blocks are skipped', { x: 0, y: 0, heading: 0 }, end([drive('forward', 0), turn('up', 90), drive('forward', 2001), drive('forward', 1.5)]));
check('isValidBlock: drive 2000', true, M.isValidBlock(drive('forward', 2000)));
check('isValidBlock: turn 361', false, M.isValidBlock(turn('right', 361)));
check('isValidBlock: text value', false, M.isValidBlock({ type: 'drive', dir: 'forward', value: '200' }));

console.log('--- Describe (text result)');
check('describe the first route', { ew: 'east', ewValue: 200, ns: 'north', nsValue: 400, heading: 90, blocks: 3 }, M.describe(M.run(first)));
check('negative x is west, negative y is south', { ew: 'west', ewValue: 200, ns: 'south', nsValue: 400, heading: 180 }, (function () {
	var d = M.describe(M.run([turn('left', 90), drive('forward', 200), turn('left', 90), drive('forward', 400)]));
	return { ew: d.ew, ewValue: d.ewValue, ns: d.ns, nsValue: d.nsValue, heading: d.heading };
}()));
check('45 degree drive rounds to whole mm', { ew: 'east', ewValue: 141, ns: 'north', nsValue: 141, heading: 45, blocks: 2 }, M.describe(M.run([turn('right', 45), drive('forward', 200)])));

console.log('--- Bounds (drawing fits)');
check('bounds snap to the 200 mm grid with a margin', { minX: -200, maxX: 400, minY: -200, maxY: 600 }, M.bounds(M.run(first).points, 200));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
