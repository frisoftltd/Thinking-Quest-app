/*
 * Node test for the plain parts of assets/src/learner/reports.js (0.14.0 progress reports):
 * character count, search, sort, exam cell, section labels; plus static checks: no browser
 * storage, no HTML insertion, reports.css has a print stylesheet that hides everything but the
 * report, buttons and the textarea, and prints the summary as text. No npm packages.
 * Run: node tests/Unit/reports.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
var root = path.join(__dirname, '..', '..');
var P = require(path.join(root, 'assets', 'src', 'learner', 'reports.js')).Pure;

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

function fmt(text) {
	var args = Array.prototype.slice.call(arguments, 1);
	var i = 0;
	return String(text).replace(/%(\d+)\$s|%s/g, function (m, n) {
		return String(n ? args[Number(n) - 1] : args[i++]);
	});
}

var t = {
	examTotal: '%s/100', pending: 'Pending', none: '—',
	secStage: 'Project stage %s', secExam: 'Level-Up Challenge · Written answer %s', secBadge: '%s badge',
	secActStep: 'Activity %1$s · %2$s', secAct: 'Activity %s',
	steps: { predict: 'Predict', test: 'Test', check: 'Check' },
	badgeNames: { planner: 'Strategic Planner' }
};

console.log('--- Pure');
check('length counts code points', 3, P.length('a😀b'));
check('length of nothing', 0, P.length(null));
var rows = [
	{ user_id: 3, name: 'cato', steps_verified: 4 },
	{ user_id: 1, name: 'Amara', steps_verified: 12 },
	{ user_id: 2, name: 'Bella', steps_verified: 12 }
];
check('search by name, case-insensitive', [1], P.search(rows, ' amA ').map(function (r) { return r.user_id; }));
check('empty search = all', 3, P.search(rows, '').length);
check('sort by name (default)', [1, 2, 3], P.sort(rows, 'name').map(function (r) { return r.user_id; }));
check('sort by verified, then name', [1, 2, 3], P.sort(rows, 'verified').map(function (r) { return r.user_id; }));
check('sort does not change the input', 3, rows[0].user_id);
check('exam: best total', '85/100', P.exam({ exam_best: 85, exam_pending: false }, t));
check('exam: best 0 is a total', '0/100', P.exam({ exam_best: 0, exam_pending: true }, t));
check('exam: pending', 'Pending', P.exam({ exam_best: null, exam_pending: true }, t));
check('exam: none', '—', P.exam({ exam_best: null, exam_pending: false }, t));
check('section: activity step', 'Activity 2 · Test', P.section({ kind: 'activity', number: 2, step: 'test' }, t, fmt));
check('section: whole activity (review before steps)', 'Activity 2', P.section({ kind: 'activity', number: 2, step: '' }, t, fmt));
check('section: stage', 'Project stage 4', P.section({ kind: 'stage', number: 4 }, t, fmt));
check('section: written exam answer', 'Level-Up Challenge · Written answer 2', P.section({ kind: 'exam', number: 2 }, t, fmt));
check('section: badge', 'Strategic Planner badge', P.section({ kind: 'badge', badge: 'planner' }, t, fmt));

console.log('--- Static checks');
var js = fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'reports.js'), 'utf8');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'reports.css'), 'utf8');
check('no innerHTML / insertAdjacentHTML', false, /innerHTML|insertAdjacentHTML|outerHTML/.test(js));
check('no browser storage', false, /localStorage|sessionStorage|indexedDB/.test(js));
check('no eval', false, /\beval\(|new Function/.test(js));
check('print uses window.print (no PDF library)', true, /window\.print\(\)/.test(js) && !/jspdf|html2canvas|pdfmake/i.test(js));
check('summary saved on blur and with Save', true, /addEventListener\('blur'/.test(js) && /data-tq-rp-save/.test(js));
check('report never shows a user id as text', false, /text:\s*[^,}]*user_id/.test(js));
check('print stylesheet present', true, /@media print/.test(css));
check('print: A4 page', true, /@page\s*\{[^}]*size:\s*A4/.test(css));
check('print: everything but the report hidden', true, /body \*:not\(\.tq-rp-path\):not\(\.tq-rp\):not\(\.tq-rp \*\)\s*\{\s*display:\s*none !important/.test(css));
check('print: buttons and textarea hidden', true, /\.tq-rp button,[\s\S]{0,80}\.tq-rp textarea\s*\{\s*display:\s*none !important/.test(css));
check('print: summary printed as text', true, /\.tq-rp__printed\s*\{\s*display:\s*block !important/.test(css));
check('print: no page break inside tables', true, /break-inside:\s*avoid/.test(css));
var unscoped = css.split('\n').filter(function (line) {
	return /^[.#a-z]/i.test(line) && !/^\.tq-rp/.test(line) && !/^html\.tq-rp-open/.test(line);
});
check('reports.css rules are scoped (.tq-rp)', [], unscoped);

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
