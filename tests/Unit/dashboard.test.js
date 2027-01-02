/*
 * Node test for the plain part of assets/src/learner/dashboard.js (0.8.0 Home dashboard):
 * the body of the POST home/panel request; 0.8.1: the site name split into two menu lines,
 * and static checks on dashboard.css and the menu picture. No npm packages.
 * Run: node tests/Unit/dashboard.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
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

console.log('--- brandParts (0.8.1)');
check('two words and more', { name: 'Tangnest', sub: 'STEM Academy' }, D.brandParts('Tangnest STEM Academy'));
check('one word', { name: 'Tangnest', sub: '' }, D.brandParts('Tangnest'));
check('extra spaces', { name: 'A', sub: 'B C' }, D.brandParts('  A   B \n C '));
check('empty', { name: '', sub: '' }, D.brandParts(''));
check('missing', { name: '', sub: '' }, D.brandParts(null));

console.log('--- dashboard.css scope (0.8.1)');
var root = path.join(__dirname, '..', '..');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'dashboard.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
var selectors = [];
css.replace(/([^{}]+)\{/g, function (m, sel) {
	sel = sel.trim();
	if (sel && sel.charAt(0) !== '@' && !/^(from|to|\d+%)$/.test(sel)) {
		var depth = 0, cur = '';
		for (var i = 0; i < sel.length; i++) {
			var ch = sel.charAt(i);
			if (ch === '(') { depth++; } else if (ch === ')') { depth--; }
			if (ch === ',' && depth === 0) { selectors.push(cur.trim()); cur = ''; } else { cur += ch; }
		}
		selectors.push(cur.trim());
	}
	return m;
});
var tutorSel = selectors.filter(function (sel) { return /\.tutor-/.test(sel); });
var badTutor = tutorSel.filter(function (sel) { return !/body\.tq-dash-(learner|home)/.test(sel); });
check('selectors found', true, selectors.length > 150);
check('every Tutor selector is under body.tq-dash-learner or body.tq-dash-home', [], badTutor);
var homeOnly = tutorSel.filter(function (sel) { return /tutor-dashboard-page|tutor-dashboard-header/.test(sel); });
// 0.9.3: every learner page fills the width (owner comment 4); Tutor's header stays Home-only.
check('page width rules are on learner pages only', [], homeOnly.filter(function (sel) { return /tutor-dashboard-page/.test(sel) && !/body\.tq-dash-(home|learner)/.test(sel); }));
check('header rules are Home-only', [], homeOnly.filter(function (sel) { return /tutor-dashboard-header/.test(sel) && !/body\.tq-dash-home/.test(sel); }));
var menuSel = tutorSel.filter(function (sel) { return /tutor-dashboard-(sidebar|nav-mobile)|tutor-see-all/.test(sel); });
check('menu rules use tq-dash-learner', [], menuSel.filter(function (sel) { return !/body\.tq-dash-learner/.test(sel); }));
var loose = selectors.filter(function (sel) { return !/\.tq-dash|body\.tq-dash-(learner|home)/.test(sel); });
check('no selector outside our classes', [], loose);
check('sidebar transitions off for reduced motion', true, /prefers-reduced-motion[\s\S]*tq-dash-learner \.tutor-dashboard-sidebar \*[\s\S]*transition: none/.test(css));
check('focus ring is 2px turquoise', true, /tutor-dashboard-sidebar a:focus-visible[\s\S]*?outline: 2px solid #06d5d9/.test(css));
check('menu colours do not depend on dark mode', [], menuSel.filter(function (sel) { return /data-tutor-theme/.test(sel); }));

console.log('--- sidebar-art.svg (0.8.1)');
var art = fs.readFileSync(path.join(root, 'assets', 'img', 'sidebar-art.svg'), 'utf8');
check('under 6 KB', true, Buffer.byteLength(art) < 6144);
check('no text', false, /<text|<tspan|<title|<desc/i.test(art));
check('no script, link or image', false, /<script|<a[\s>]|href|<image|<foreignObject|on[a-z]+=/i.test(art));
check('decorative', true, /aria-hidden="true"/.test(art));
check('is an svg', true, /^<svg[\s\S]*<\/svg>\s*$/.test(art));

// 0.15.0: the one-time message after a submit (from the real statuses) and the refresh pace.
var rows3 = function (a, b, c) {
	return [{ key: 'activity-1', status: a, title: 'One', open: true }, { key: 'activity-2', status: b, title: 'Two', open: b !== 'locked' }, { key: 'activity-3', status: c, title: 'Three', open: c !== 'locked' }];
};
var m1 = D.sentMessage(rows3('submitted', 'start', 'locked'), 'activity-1', {});
check('sent: one activity, next open', ['One submitted!', 'Waiting for teacher feedback. You can continue with the next activity while you wait.'], [m1.title, m1.lines[0]]);
var m2 = D.sentMessage(rows3('verified', 'verified', 'submitted'), 'activity-3', {});
check('sent: all three in, one waiting', ["You've submitted all 3 activities!", 'Waiting for teacher feedback', 'My Project will unlock when your teacher verifies all 3 activities.'], [m2.title].concat(m2.lines));
var m3 = D.sentMessage(rows3('verified', 'submitted', 'locked'), 'activity-2', {});
check('sent: no next activity offered when none is open', ['Waiting for teacher feedback.'], m3.lines);
check('sent: nothing when the status is not submitted', null, D.sentMessage(rows3('revise', 'start', 'locked'), 'activity-1', {}));
check('sent: nothing for an unknown key', null, D.sentMessage(rows3('submitted', 'start', 'locked'), 'activity-9', {}));
check('refresh: not within 30 seconds', false, D.refreshDue(100000, 80000));
check('refresh: after 30 seconds', true, D.refreshDue(110000, 80000));


console.log('\n' + (checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
