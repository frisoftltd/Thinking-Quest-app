/*
 * Node test for the plain part of assets/src/teacher/staff.js (0.9.1 teacher menu): Course tools
 * open or closed, how far the menu scrolls to show the current item, and static checks that
 * staff.css is scoped and keeps builders out. No npm packages.
 * Run: node tests/Unit/staff.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
var root = path.join(__dirname, '..', '..');
var S = require(path.join(root, 'assets', 'src', 'teacher', 'staff.js'));
var D = require(path.join(root, 'assets', 'src', 'learner', 'dashboard.js'));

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

console.log('--- toolsOpen');
check('default open', true, S.toolsOpen(null, true, false));
check('default closed', false, S.toolsOpen(null, false, false));
check('stored open wins over default', true, S.toolsOpen('open', false, false));
check('stored closed wins over default', false, S.toolsOpen('closed', true, false));
check('current item forces open', true, S.toolsOpen('closed', false, true));
check('unknown stored value = default', false, S.toolsOpen('maybe', false, false));

console.log('--- scrollDelta');
var nav = { top: 100, bottom: 500 };
check('visible: 0', 0, S.scrollDelta({ top: 150, bottom: 198 }, nav));
check('exactly at the edges: 0', 0, S.scrollDelta({ top: 100, bottom: 500 }, nav));
check('below: centred', 576 - 100 - 176, S.scrollDelta({ top: 576, bottom: 624 }, nav));
check('above: negative', -40 - 176, S.scrollDelta({ top: 60, bottom: 108 }, nav));
check('taller than the menu: top aligned', 400, S.scrollDelta({ top: 500, bottom: 1000 }, nav));
check('dashboard.js uses the same rule', S.scrollDelta({ top: 576, bottom: 624 }, nav), D.scrollDelta({ top: 576, bottom: 624 }, nav));

console.log('--- staff.css');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'staff.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
var selectors = [];
css.replace(/([^{}]+)\{/g, function (m, sel) {
	sel = sel.trim();
	if (sel && sel.charAt(0) !== '@') {
		sel.split(',').forEach(function (one) {
			selectors.push(one.trim());
		});
	}
	return m;
});
check('has rules', true, selectors.length > 20);
var unscoped = selectors.filter(function (sel) {
	return !/^body\.tq-staff-shell\b/.test(sel) && !/^html:not\(\[data-tutor-theme="dark"\]\):not\(\[data-tutor-contrast="high"\]\) body\.tq-staff-restyle\b/.test(sel);
});
check('every selector scoped to the staff shell', [], unscoped);
check('no builder pages restyled', false, /create-course|create-bundle|course-builder/.test(css));
check('restyle only through Tutor tokens', true, /--tutor-button-primary:/.test(css) && /--tutor-font-family-body:/.test(css));
var dash = fs.readFileSync(path.join(root, 'src', 'Integration', 'TutorDashboard.php'), 'utf8');
var allow = /const RESTYLE = array\(([^)]*)\)/.exec(dash);
check('allow-list found', true, !!allow);
check('allow-list keeps builders out', false, allow ? /create-course|create-bundle/.test(allow[1]) : true);

console.log('--- scroll CSS');
var ls = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'lesson-shell.css'), 'utf8');
check('lesson shell: menu scrolls', true, /\.tq-ls \.tutor-dashboard-sidebar-nav \{[^}]*overflow-y: auto/.test(ls));
check('lesson shell: tall hides the picture in the teacher menu only', true, /\.tq-shell--teacher \.tutor-dashboard-sidebar\.tq-side--tall::after \{\s*display: none;/.test(ls));
check('lesson shell: no other tall rule', 1, (ls.match(/tq-side--tall/g) || []).length);
var dc = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'dashboard.css'), 'utf8');
check('dashboard: menu scrolls', true, /tq-side > \.tutor-dashboard-sidebar-nav \{[^}]*overflow-y: auto/.test(dc));
check('dashboard: learner picture keeps the 0.8.1 rule', false, /tq-side--tall/.test(dc));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
