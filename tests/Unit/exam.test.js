/*
 * Node test for the plain parts of assets/src/learner/exam.js (0.13.0 chapter examination):
 * request ids, unanswered questions, letters, live final score and the release check; plus static
 * checks: no browser storage, no HTML insertion, reduced motion respected, exam.css scoped, the
 * learner screens read only the learner view fields. No npm packages.
 * Run: node tests/Unit/exam.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
var root = path.join(__dirname, '..', '..');
var E = require(path.join(root, 'assets', 'src', 'learner', 'exam.js')).Pure;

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

console.log('--- Pure');
check('request id: e- and 24 characters', true, /^e-[a-z0-9]{24}$/.test(E.requestId()));
check('request ids differ', true, E.requestId() !== E.requestId());
check('unanswered: all when empty', [1, 2, 3, 4, 5, 6, 7, 8, 9, 10], E.unanswered({}));
check('unanswered: blanks count as missing', [2, 10], E.unanswered({ 1: '0', 3: '1', 4: '2', 5: '0', 6: '1', 7: '0', 8: '2', 9: 'text', 10: '   ' }));
check('answered count', 8, E.answered({ 1: '0', 3: '1', 4: '2', 5: '0', 6: '1', 7: '0', 8: '2', 9: 'text' }));
check('option 0 is an answer', 1, E.answered({ 1: '0' }));
check('letters', ['A', 'B', 'F'], [E.letter(0), E.letter(1), E.letter(5)]);
check('length counts code points and trims', 3, E.length('  a😀b \n'));
check('written points of three marks', 12, E.writtenPoints([5, 4, 3]));
check('written points: missing mark', null, E.writtenPoints([5, null, 3]));
check('written points: out of range', null, E.writtenPoints([6, 0, 0]));
check('live score: 55 + marks so far', { written: 17, total: 72, met: true }, E.live(55, { 9: [5, 5, 2], 10: [5, null, null] }, 70));
check('live score: below benchmark', { written: 0, total: 40, met: false }, E.live(40, { 9: [null, null, null] }, 70));
check('release ready: every slot marked with a comment', true, E.releaseReady({ 9: { marks: [1, 2, 3], comment: 'Good start' }, 10: { marks: [0, 0, 0], comment: 'Try again' } }));
check('release refused: missing comment', false, E.releaseReady({ 9: { marks: [1, 2, 3], comment: ' ' } }));
check('release refused: comment over 1000', false, E.releaseReady({ 9: { marks: [1, 2, 3], comment: new Array(1002).join('x') } }));
check('release refused: missing mark', false, E.releaseReady({ 9: { marks: [1, null, 3], comment: 'ok' } }));

console.log('--- Static checks');
var js = fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'exam.js'), 'utf8');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'exam.css'), 'utf8');
check('no innerHTML / insertAdjacentHTML', false, /innerHTML|insertAdjacentHTML|outerHTML/.test(js));
check('no browser storage', false, /localStorage|sessionStorage|indexedDB/.test(js));
check('no eval', false, /\beval\(|new Function/.test(js));
check('reduced motion respected', true, /prefers-reduced-motion/.test(css));
var unscoped = css.split('\n').filter(function (line) {
	return /^[.#a-z]/i.test(line) && !/^\.tq-ex/.test(line) && !/^@media/.test(line);
});
check('exam.css rules are scoped to .tq-ex', [], unscoped);
var learnerPart = js.slice(js.indexOf('/* ---------------- Learner ---------------- */'), js.indexOf('/* ---------------- Teacher: Examinations list ---------------- */'));
check('learner screens never read q.a, q.why, q.criteria or q.model', false, /\bq\.(a|why|criteria|model)\b/.test(learnerPart));
check('30 s of changes are not lost: autosave after 2 s', true, /setTimeout\([\s\S]{0,120}2000\)/.test(js));
check('leaving the page sends pending answers (keepalive)', true, /exSave\(false, true\)/.test(js));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
