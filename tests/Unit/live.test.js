/*
 * Node test for the plain parts of assets/src/learner/live.js and assets/src/shared/bell.js
 * (0.10.0 live classes and notifications): Join window, Meet link and form checks, next class,
 * badge text, plus static checks that live.css is scoped and that nothing is stored in the browser.
 * No npm packages.
 * Run: node tests/Unit/live.test.js   (exit code 1 when any check fails)
 */
'use strict';

var path = require('path');
var fs = require('fs');
var root = path.join(__dirname, '..', '..');
var L = require(path.join(root, 'assets', 'src', 'learner', 'live.js')).Pure;
var B = require(path.join(root, 'assets', 'src', 'shared', 'bell.js')).Pure;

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

var s = { id: 1, status: 'planned', start: 10000, opens: 9400, end: 12700, url: 'https://meet.google.com/abc-defg-hij' };

console.log('--- Join window');
check('11 minutes before: before', 'before', L.joinState(s, 9340));
check('10 minutes before: open', 'open', L.joinState(s, 9400));
check('last second: open', 'open', L.joinState(s, 12699));
check('at the end: finished', 'finished', L.joinState(s, 12700));
check('can join while open', true, L.canJoin(s, 10000, false));
check('read-only never joins', false, L.canJoin(s, 10000, true));
check('cancelled never joins', false, L.canJoin({ id: 1, status: 'cancelled', opens: 9400, end: 12700, url: s.url }, 10000, false));
check('no link: no join', false, L.canJoin({ id: 1, status: 'planned', opens: 9400, end: 12700, url: '' }, 10000, false));
check('bell join state matches', 'open', B.joinState(9400, 12700, 9400));
check('bell join state before', 'before', B.joinState(9400, 12700, 9399));
check('bell join state finished', 'finished', B.joinState(9400, 12700, 12700));

console.log('--- Meet link and form');
check('meet link ok', 'https://meet.google.com/abc-defg-hij', L.meetUrl(' HTTPS://meet.google.com/ABC-defg-hij '));
check('zoom refused', '', L.meetUrl('https://zoom.us/j/1'));
check('query refused', '', L.meetUrl('https://meet.google.com/abc-defg-hij?x=1'));
check('lookalike host refused', '', L.meetUrl('https://meet.google.com.example.org/abc-defg-hij'));
check('minutes 15', 15, L.minutes('15'));
check('minutes 241', 0, L.minutes(241));
check('minutes junk', 0, L.minutes('4x'));
check('valid form', [], L.check({ title: 'A', date: '2027-01-15', time: '17:00', minutes: 45, meet_url: s.url }));
check('every wrong field', ['title', 'when', 'minutes', 'meet_url'], L.check({ title: ' ', date: '15/01/2027', time: '5pm', minutes: 5, meet_url: 'x' }));
check('length choice 45', '45', L.lengthChoice(45));
check('length choice 50 = custom', 'custom', L.lengthChoice(50));
check('request id shape', true, /^[A-Za-z0-9-]{8,64}$/.test(L.requestId()));
check('request ids differ', true, L.requestId() !== L.requestId());

console.log('--- Next class');
var list = [
	{ id: 1, status: 'cancelled', end: 20000 },
	{ id: 2, status: 'planned', end: 9000 },
	{ id: 3, status: 'planned', end: 30000 },
	{ id: 4, status: 'planned', end: 40000 }
];
check('first planned, not ended', 3, L.next(list, 10000).id);
check('none', null, L.next([], 10000));

console.log('--- Bell');
check('count 0 hidden', '', B.countText(0));
check('count 7', '7', B.countText(7));
check('count 120', '99+', B.countText(120));
check('safe url: https', 'https://x.test/lesson/#tq-live', B.safeUrl('https://x.test/lesson/#tq-live'));
check('safe url: hash', '#tq-live', B.safeUrl('#tq-live'));
check('safe url: javascript refused', '', B.safeUrl('javascript:alert(1)'));
check('safe url: data refused', '', B.safeUrl('data:text/html,x'));

console.log('--- Static checks');
var css = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'live.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '');
var bad = [];
css.replace(/([^{}@]+)\{[^{}]*\}/g, function (m, sel) {
	sel.split(',').forEach(function (one) {
		one = one.trim();
		if (one && !/^(from|to|\d+%)$/.test(one) && !/\.tq-(bell|live|dash|topbar|tb|work)\b/.test(one)) {
			bad.push(one);
		}
	});
	return m;
});
check('live.css: every selector scoped', [], bad);
var js = fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'live.js'), 'utf8') + fs.readFileSync(path.join(root, 'assets', 'src', 'shared', 'bell.js'), 'utf8');
check('no localStorage / sessionStorage / IndexedDB', false, /localStorage|sessionStorage|indexedDB/.test(js));
check('Join opens in a new tab with noopener', true, /target: '_blank', rel: 'noopener'/.test(js) && /'rel', 'noopener'/.test(js));
check('no Google API call', false, /googleapis|calendar\/v3|gapi\./.test(js));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures > 0 ? 1 : 0);
