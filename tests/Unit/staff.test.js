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

console.log('--- 0.9.3 width, Student demo, learner restyle');
function sels(text) {
	var out = [];
	text.replace(/\/\*[\s\S]*?\*\//g, '').replace(/([^{}]+)\{/g, function (m, sel) {
		sel = sel.trim();
		if (sel && sel.charAt(0) !== '@') {
			sel.split(',').forEach(function (one) { out.push(one.trim()); });
		}
		return m;
	});
	return out;
}
function block(text, start) {
	var i = text.indexOf(start);
	if (i < 0) {
		return '';
	}
	var c = text.lastIndexOf('/*', i);
	return text.slice(c < 0 ? i : c);
}
var ls93 = block(ls, '0.9.3: no empty band');
check('lesson shell: 0.9.3 width block found', true, ls93.length > 0);
check('lesson shell: width rules only with the shell', [], sels(ls93).filter(function (s) { return !/^body\.tq-ws-shell\b/.test(s); }));
check('lesson shell: caps are 1600px or none', [], (ls93.match(/^\s+max-width: [^;]+;/gm) || []).map(function (v) { return v.trim(); }).filter(function (v) { return v !== 'max-width: none;' && v !== 'max-width: 1600px;'; }));
check('lesson shell: overview, vault, chapter home, preview Home uncapped', true, /tq-ts--overview \{\s*max-width: none;/.test(ls93) && /tq-vault__inner \{\s*max-width: none;/.test(ls93) && /\.tq-wh,[\s\S]*?max-width: none;/.test(ls93) && /\.tq-pvh \{\s*max-width: none;/.test(ls93));
check('lesson shell: 32 / 24 / 16px padding', true, /--tq-pad: 32px/.test(ls93) && /max-width: 1279px\) \{\s*body\.tq-ws-shell \{\s*--tq-pad: 24px/.test(ls93) && /max-width: 700px\) \{\s*body\.tq-ws-shell \{\s*--tq-pad: 16px/.test(ls93));
var st93 = block(fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'staff.css'), 'utf8'), '0.9.3: full width');
check('staff: Tutor page uncapped with 32px padding', true, /\.tutor-dashboard-page \{[^}]*max-width: none;[^}]*padding-inline: 32px;/.test(st93));
check('staff: disabled entries dimmed, not-allowed', true, /\.tq-nav-off \{[^}]*cursor: not-allowed;/.test(st93));
check('staff: Student demo button 44px', true, /\.tq-demo-btn \{[^}]*min-height: 44px;/.test(st93));
var dc93 = block(dc, '0.9.3 (owner comments 3-5)');
check('dashboard: 0.9.3 block found', true, dc93.length > 0);
check('dashboard: every 0.9.3 selector under the learner chrome', [], sels(dc93).filter(function (s) { return !/^\[data-tutor-ui="kids"\](:not\(\[data-tutor-theme="dark"\]\):not\(\[data-tutor-contrast="high"\]\))? (body\.tq-dash-(learner|home|demo)|\.tq-dash-hero)/.test(s); }));
check('dashboard: learner restyle light mode only', true, /\[data-tutor-ui="kids"\]:not\(\[data-tutor-theme="dark"\]\):not\(\[data-tutor-contrast="high"\]\) body\.tq-dash-learner\.tq-dash-restyle \{[^}]*--tutor-button-primary: #0b7a72;/.test(dc93));
check('dashboard: learner restyle = staff token map', (st93 ? fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'staff.css'), 'utf8') : '').match(/--tutor-[a-z0-9-]+: [^;]+;/g).sort(), (dc93.match(/body\.tq-dash-learner\.tq-dash-restyle \{([^}]*)\}/) || ['', ''])[1].match(/--tutor-[a-z0-9-]+: [^;]+;/g).sort());
check('dashboard: no 1350px cap left after 0.9.3', true, /body\.tq-dash-home \.tutor-dashboard-layout \.tutor-dashboard-page \{\s*box-sizing: border-box;\s*max-width: none;/.test(dc93));
check('dashboard: hero 3:1 box from 1600px', true, /@media \(min-width: 1600px\) \{[\s\S]*?\.tq-dash-hero__art \{[^}]*aspect-ratio: 3 \/ 1;/.test(dc93));
check('dashboard: Courses tab bar hidden', true, /tq-dash-courses \.tutor-dashboard-courses-tab \{\s*display: none;/.test(dc93));
check('dashboard: Courses grid 1 / 2 / 3 / 4 columns', true, /courses-list \{[^}]*grid-template-columns: minmax\(0, 1fr\);/.test(dc93) && /min-width: 768px\)[\s\S]*?repeat\(2,/.test(dc93) && /min-width: 1280px\)[\s\S]*?repeat\(3,/.test(dc93) && /min-width: 1920px\)[\s\S]*?repeat\(4,/.test(dc93));
var wc = fs.readFileSync(path.join(root, 'assets', 'src', 'styles', 'workspace.css'), 'utf8');
check('workspace: Student demo button scoped to our bars', [], sels(block(wc, '0.9.3: "Student demo"')).filter(function (s) { return !/^\.tq-(chapter|work) \.tq-tb \.tq-demo-btn/.test(s); }));
check('staff.js: switch keeps instructor as the default mode', true, /data-tq-mode'\) === 'student' \? 'student' : 'instructor'/.test(fs.readFileSync(path.join(root, 'assets', 'src', 'teacher', 'staff.js'), 'utf8')));
check('dashboard.js: back switch only on the demo back link', true, /a\[data-tq-demo-back\]\[data-tq-switch-view\]/.test(fs.readFileSync(path.join(root, 'assets', 'src', 'learner', 'dashboard.js'), 'utf8')));

console.log('');
console.log((checks - failures) + ' of ' + checks + ' checks passed.');
process.exit(failures ? 1 : 0);
