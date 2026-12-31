/*
 * Node test for the plain parts of assets/src/learner/comms.js (0.11.0 messages and discussions):
 * request ids, text cleaning and counting, badges, inbox filters, keys; plus static checks that
 * comms.css is scoped, that nothing typed is stored in the browser and that text is never
 * inserted as HTML. No npm packages.
 * Run: node tests/Unit/comms.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
var root = path.join(__dirname, '..', '..');
var C = require(path.join(root, 'assets', 'src', 'learner', 'comms.js')).Pure;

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
var a = C.requestId();
var b = C.requestId();
check('request id matches the server rule', true, /^[A-Za-z0-9-]{8,40}$/.test(a));
check('two request ids differ', true, a !== b);

console.log('--- Text');
check('clean: CRLF and ends', 'a\nb', C.clean('  a\r\nb \n'));
check('clean: null', '', C.clean(null));
check('length counts characters, not UTF-16 units', 3, C.length('a😀b'));
check('length ignores spaces at the ends', 2, C.length('  ab  '));

console.log('--- Badges');
check('no badge at 0', '', C.count(0));
check('badge 7', '7', C.count(7));
check('badge 99+', '99+', C.count(150));
check('badge junk', '', C.count('x'));

console.log('--- Keys');
check('item number', 2, C.itemNumber('activity-2'));
check('stage number', 7, C.itemNumber('stage-7'));
check('no number', 0, C.itemNumber('vault'));
check('step index test', 1, C.stepIndex('test'));
check('step index of a stage', -1, C.stepIndex('stage-3'));
check('thread of msg-12', 12, C.threadOf('msg-12'));
check('thread of t-msg-4', 4, C.threadOf('t-msg-4'));
check('thread of messages', 0, C.threadOf('messages'));

console.log('--- Inbox');
var list = [
	{ id: 1, learner_id: 5, item_key: 'activity-1', unread: 2 },
	{ id: 2, learner_id: 6, item_key: 'activity-1', unread: 0 },
	{ id: 3, learner_id: 5, item_key: 'stage-2', unread: 1 }
];
check('no filter: all', [1, 2, 3], C.filter(list, '', '').map(function (t) { return t.id; }));
check('learner 5', [1, 3], C.filter(list, '5', '').map(function (t) { return t.id; }));
check('activity 1', [1, 2], C.filter(list, '', 'activity-1').map(function (t) { return t.id; }));
check('learner 5 and stage 2', [3], C.filter(list, 5, 'stage-2').map(function (t) { return t.id; }));
check('unread sum', 3, C.unread(list));

console.log('--- Static checks');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'comms.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
var bad = [];
css.replace(/([^{}@]+)\{[^{}]*\}/g, function (m, sel) {
	sel.split(',').forEach(function (one) {
		one = one.trim();
		if (one && !/^(from|to|\d+%)$/.test(one) && !/\.tq-(cm|work|ts-card|dash)/.test(one)) {
			bad.push(one);
		}
	});
	return m;
});
check('comms.css: every selector scoped', [], bad);
check('comms.css: body text is 16px (1rem)', true, /\.tq-work \.tq-cm \{[^}]*font-size: 1rem/.test(css));
check('comms.css: reduced motion respected', true, /prefers-reduced-motion: reduce/.test(css));
var js = fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'comms.js'), 'utf8');
check('comms.js: nothing stored in the browser', false, /localStorage|sessionStorage|indexedDB|document\.cookie/.test(js));
check('comms.js: no innerHTML or insertAdjacentHTML', false, /innerHTML|insertAdjacentHTML|outerHTML/.test(js));
check('comms.js: the review comment is never written from the chat', false, /area\.value\s*=\s*s\.drafts/.test(js.replace(/area\.value = s\.drafts\[t\.id\] \|\| '';/, '')));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
