/*
 * Node test for the plain parts of assets/src/learner/badges.js (0.12.0 thinking badges and My
 * learners): request ids, explanation limits, evidence options, roster search and sort; plus
 * static checks: no criteria text in the learner path, no browser storage, no HTML insertion,
 * reduced motion respected, badges.css scoped. No npm packages.
 * Run: node tests/Unit/badges.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
var root = path.join(__dirname, '..', '..');
var B = require(path.join(root, 'assets', 'src', 'learner', 'badges.js')).Pure;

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

console.log('--- Request ids');
var a = B.requestId();
check('request id: b- and 24 characters', true, /^b-[a-z0-9]{24}$/.test(a));
check('request ids differ', true, a !== B.requestId());
check('request id accepted by the server rule (8-40 letters, digits, hyphens)', true, /^[A-Za-z0-9-]{8,40}$/.test(a));

console.log('--- Explanation');
check('clean: CRLF and ends', 'a\nb', B.clean('  a\r\nb \n'));
check('length counts code points', 3, B.length('aé😀'));
check('19 characters too short', false, B.explanationOk(new Array(20).join('a'), 20, 500));
check('20 characters ok', true, B.explanationOk(new Array(21).join('a'), 20, 500));
check('500 ok, 501 too long', [true, false], [B.explanationOk(new Array(501).join('a'), 20, 500), B.explanationOk(new Array(502).join('a'), 20, 500)]);
check('spaces only do not count', false, B.explanationOk('                         ', 20, 500));

console.log('--- Evidence options');
var ev = { planner: ['stage-1', 'stage-2', 'stage-3'], detective: ['stage-5'] };
check('only verified stages of the badge, in order', ['stage-1', 'stage-3'], B.evidenceOptions('planner', ev, { 'stage-3': 30, 'stage-1': 10, 'stage-5': 50 }));
check('none verified: empty', [], B.evidenceOptions('detective', ev, { 'stage-1': 10 }));
check('unknown badge: empty', [], B.evidenceOptions('leader', ev, { 'stage-1': 1 }));
check('stage number', [5, 0], [B.stageNumber('stage-5'), B.stageNumber('activity-1')]);
check('earned count', 2, B.earned({ planner: {}, solver: {}, other: {} }));

console.log('--- Roster');
var rows = [
	{ user_id: 3, name: 'zoë', waiting: 1 },
	{ user_id: 1, name: 'Amina', waiting: 0 },
	{ user_id: 2, name: 'bob', waiting: 4 },
	{ user_id: 4, name: 'Bea', waiting: 1 }
];
check('sort by name (case-insensitive)', ['Amina', 'Bea', 'bob', 'zoë'], B.sort(rows, 'name').map(function (r) {
	return r.name;
}));
check('sort by waiting, then name', ['bob', 'Bea', 'zoë', 'Amina'], B.sort(rows, 'waiting').map(function (r) {
	return r.name;
}));
check('search by name, case-insensitive', ['bob', 'Bea'], B.search(rows, 'B').map(function (r) {
	return r.name;
}));
check('empty search: everyone', 4, B.search(rows, '  ').length);
check('sort does not change the list', 'zoë', rows[0].name);

console.log('--- Static checks');
var js = fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'badges.js'), 'utf8');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'badges.css'), 'utf8');
check('badges.js: nothing stored in the browser', false, /localStorage|sessionStorage|document\.cookie/.test(js));
check('badges.js: text never inserted as HTML', false, /innerHTML|insertAdjacentHTML|outerHTML/.test(js));
check('badges.js: help texts read only from the teacher strings', true, /badgesTeacher \|\| \{\}\)\.lookFor/.test(js) && !/badges \|\| \{\}\)\.lookFor/.test(js));
check('badges.js: the learner path (bgMine / bgSlot) never reads lookFor or evidenceOf', false, /lookFor|evidenceOf/.test(js.slice(js.indexOf('App.prototype.bgMine'), js.indexOf('/* ---------------- Celebration'))));
check('badges.js: preview and demo send no request in My badges', true, /if \(c\.preview \|\| !c\.learner\) \{[\s\S]*?return;\s*\}\s*s\.body\.appendChild/.test(js));
check('badges.js: no points, ranking or leaderboard', false, /\bpoints\b(?! counted)|leaderboard|ranking/i.test(js.replace(/code points/g, '')));
check('badges.css: reduced motion turns the animation off', true, /@media \(prefers-reduced-motion: reduce\) \{[\s\S]*?animation: none;/.test(css));
var sels = [];
css.replace(/\/\*[\s\S]*?\*\//g, '').replace(/@keyframes[^{]+\{(?:[^{}]*\{[^}]*\})*[^}]*\}/g, '').replace(/([^{}]+)\{/g, function (m, s) {
	s.split(',').forEach(function (one) {
		one = one.trim();
		if (one && one.charAt(0) !== '@') {
			sels.push(one);
		}
	});
	return m;
});
check('badges.css: selectors found', true, sels.length > 60);
check('badges.css: every selector is ours (.tq-bg, .tq-badge-cele)', [], sels.filter(function (s) {
	return !/^\.tq-(bg|badge-cele)/.test(s);
}));
check('badges.css: touch targets at least 44px', true, /\.tq-bg__slotbtn \{[^}]*min-height: 56px/.test(css) && /\.tq-bg__close \{[^}]*height: 44px/.test(css));
var dash = fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'dashboard.js'), 'utf8');
check('dashboard.js: the Home celebration skips animation under reduced motion', true, /prefers-reduced-motion: reduce/.test(dash));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
