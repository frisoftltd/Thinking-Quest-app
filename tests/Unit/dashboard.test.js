/*
 * Node test for the plain part of assets/src/learner/dashboard.js (0.8.0 Home dashboard):
 * the body of the POST home/panel request. No npm packages.
 * Run: node tests/Unit/dashboard.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var D = require(path.join(__dirname, '..', '..', 'assets', 'src', 'learner', 'dashboard.js'));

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

console.log('--- body');
check('course only', { course: 12 }, D.body('12'));
check('course and chapter', { course: 12, chapter: 3 }, D.body(12, '3'));
check('chapter 0 left out', { course: 12 }, D.body(12, 0));
check('bad course', { course: 0 }, D.body('x'));
check('negative chapter left out', { course: 5 }, D.body(5, -2));

console.log('\n' + (checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
