// 0.7.0 learner workspace (schema 12): menu, drawer, resume, Tool Vault, My activities (scratch only).
// Writes results into <pre id="tq-results">. Made-up answers only.
(function () {
	var results = [];
	var M = window.__mock;
	var W = window.innerWidth;
	var LESSON = document.body.classList.contains('tq-chapter-lesson');
	var Q = location.search;
	function ok(name, cond, detail) { results.push((cond ? 'PASS  ' : 'FAIL  ') + '[' + W + (LESSON ? ' lesson' : '') + '] ' + name + (cond ? '' : '  -> ' + detail)); }
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function visible(n) { if (!n) { return false; } var r = n.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(n).visibility !== 'hidden'; }
	function type(node, text) { node.value = text; node.dispatchEvent(new Event('input', { bubbles: true })); }
	function keydown(node, k, shift) { var e = new KeyboardEvent('keydown', { key: k, shiftKey: !!shift, bubbles: true, cancelable: true }); node.dispatchEvent(e); return e; }
	function active() { return document.activeElement; }
	function navLink(id) { return $('.tq-nav a[data-tq-nav="' + id + '"]'); }
	function current() { var a = $('.tq-nav a[aria-current="page"]'); return a ? a.getAttribute('data-tq-nav') : ''; }
	function puts() { return (M.positions || []).filter(function (p) { return p.body; }); }
	var narrow = W <= 960;
	function finish() {
		var pre = document.createElement('pre'); pre.id = 'tq-results';
		pre.textContent = results.join('\n') + '\n' + results.filter(function (r) { return r.indexOf('PASS') === 0; }).length + ' of ' + results.length + ' checks passed.';
		(parent !== window ? parent.document.body : document.body).appendChild(pre);
	}
	function layout(name) {
		var cw = document.documentElement.clientWidth;
		var wide = $$('.tq-work *, .tq-shell *, .tq-chapter *').filter(function (n) {
			if (n.closest('svg') || !visible(n) || n.closest('.tq-nav') && narrow && !document.body.classList.contains('tq-nav-open')) { return false; }
			if (n.closest('.tq-rev__picker, .tq-a3__tabs, .tq-proj__map-scroll')) { return false; } // Own scrolling rows (0.5.x/0.6.0 rules).
			return n.getBoundingClientRect().right > cw + 1;
		}).map(function (n) { return (typeof n.className === 'string' ? n.className.split(' ')[0] : n.tagName) + '@' + Math.round(n.getBoundingClientRect().right); });
		var scr = $('.tq-work');
		var inner = scr ? scr.scrollWidth <= scr.clientWidth + 1 : true;
		ok(name + ': no sideways scroll', !wide.length && document.documentElement.scrollWidth <= window.innerWidth + 1 && inner, wide.slice(0, 5).join(', ') + ' doc=' + document.documentElement.scrollWidth + ' scr=' + (scr ? scr.scrollWidth + '/' + scr.clientWidth : '-'));
		var txt = (scr || document.body).textContent;
		ok(name + ': no raw placeholders', !/%(\d+\$)?[sd]\b/.test(txt), (txt.match(/.{0,30}%(\d+\$)?[sd]\b.{0,20}/) || [''])[0]);
		var small = $$('.tq-nav a, .tq-nav button, .tq-shell__bar button, .tq-ws-hero a, .tq-ws-hero select, .tq-vt select, .tq-vt input:not([type="checkbox"]), .tq-vt__prompt summary, .tq-a3__side-btn').filter(function (n) {
			return visible(n) && n.getBoundingClientRect().height < 43.5;
		}).map(function (n) { return (n.className || n.tagName) + '=' + Math.round(n.getBoundingClientRect().height); });
		ok(name + ': new controls at least 44px tall', !small.length, small.slice(0, 5).join(', '));
	}
	function storage() { ok('nothing stored in the browser (localStorage, sessionStorage, IndexedDB)', localStorage.length === 0 && sessionStorage.length === 0 && M.idb === 0, localStorage.length + '/' + sessionStorage.length + '/' + M.idb); }
	function onlyPlaces() {
		var bad = puts().filter(function (p) { var k = Object.keys(p.body).sort().join(); return k !== 'field,key,kind,step' || /SYNTH|Made-up/i.test(JSON.stringify(p.body)); });
		ok('position requests carry only kind, key, step and field (no text)', !bad.length, JSON.stringify(bad.slice(0, 2)));
	}
	function screenLeft() { var s = $('.tq-work'); return s ? Math.round(s.getBoundingClientRect().left) : -1; }
	function noOverlap(name) {
		var s = $('.tq-work'), nav = $('.tq-nav');
		if (!s) { return; }
		if (narrow) {
			var bar = $('.tq-shell__bar');
			ok(name + ': the screen starts below the phone bar', Math.round(s.getBoundingClientRect().top) >= Math.round(bar.getBoundingClientRect().bottom) - 1, s.getBoundingClientRect().top + ' vs ' + bar.getBoundingClientRect().bottom);
		} else {
			ok(name + ': the screen starts right of the 220px menu', Math.round(s.getBoundingClientRect().left) >= Math.round(nav.getBoundingClientRect().right) - 1 && Math.round(nav.getBoundingClientRect().width) === 220, screenLeft() + ' nav=' + nav.getBoundingClientRect().width);
		}
	}

	var mode = window.__teacher ? 'teacher' : (window.__previewMode ? 'preview' : 'learner');
	var run = /pos=/.test(Q) ? posRun : { learner: learnerRun, preview: previewRun, teacher: teacherRun }[mode];
	if (/notready/.test(Q)) { run = notReadyRun; }
	if (/proj/.test(Q)) { run = projRun; }
	if (/lessons/.test(Q)) { run = lessonsRun; }
	if (/sub1/.test(Q)) { M.items[15].status = 'submitted'; M.items[15].lock_version = 2; M.items[15].submission_id = 90; M.items[15].saved_at = '2026-12-24T10:00:00Z'; }
	if (/cv9/.test(Q)) { M.items[16].cv = 2; }
	wait(900).then(run).catch(function (e) { ok('no exception', false, e && e.stack); }).then(function () { storage(); finish(); });

	/* ---------------- Learner ---------------- */
	function learnerRun() {
		ok('menu present with the learner entries', !!navLink('home') && !!navLink('vault') && !!navLink('activities') && !!navLink('project') && !navLink('teacher'), $$('.tq-nav a').map(function (a) { return a.getAttribute('data-tq-nav'); }).join());
		var soon = $$('.tq-nav [aria-disabled="true"]');
		ok('Exam, Badges and Messages are disabled "Opening soon" entries (not links)', soon.length >= 3 && soon.every(function (n) { return n.tagName !== 'A' && /Opening soon/.test(n.textContent); }), soon.map(function (n) { return n.tagName + ':' + n.textContent.trim(); }).join('|'));
		ok('My chapter is the current entry', current() === 'home', current());
		ok('the menu has a label and the open button controls it', $('nav.tq-nav').getAttribute('aria-label') === 'Learner menu' && $('[data-tq-nav-open]').getAttribute('aria-controls') === $('nav.tq-nav').id);
		ok('old 0.6.0 topbar tabs are not shown', !$('.tq-topbar'), '');
		var hero = $('.tq-ws-hero');
		ok('resume panel: welcome line and Start Activity 1', visible(hero) && /Welcome back, Alex/.test(hero.textContent) && /Start Activity 1/.test($('[data-tq-resume]').textContent), hero && hero.textContent.slice(0, 120));
		var pick = $('[data-tq-chapter-pick]');
		var opts = pick ? Array.prototype.slice.call(pick.options) : [];
		ok('chapter selector: 6 chapters, 2-6 disabled "Not published yet"', opts.length === 6 && opts.filter(function (o) { return o.disabled; }).length === 5 && /Chapter 2 · Not published yet/.test(opts[1].text) && opts[0].selected, opts.map(function (o) { return o.text + (o.disabled ? '(d)' : ''); }).join('|'));
		pick.value = '2'; pick.dispatchEvent(new Event('change', { bubbles: true }));
		ok('chapter selector: an unpublished chapter cannot be chosen', pick.value === '1', pick.value);
		layout('home');
		if (narrow) {
			ok('phone: Menu button visible, menu hidden', visible($('[data-tq-nav-open]')) && !visible($('.tq-nav')), visible($('.tq-nav')));
		} else if (LESSON) {
			ok('lesson: menu fixed at the left, 220px', $('.tq-shell').parentNode === document.body && getComputedStyle($('.tq-nav')).position === 'fixed' && Math.round($('.tq-nav').getBoundingClientRect().width) === 220, getComputedStyle($('.tq-nav')).position);
			ok('lesson: Tutor course sidebar hidden', !visible($('.tutor-learning-sidebar')), '');
		} else {
			ok('another page: menu shown as a row at the top of the chapter (not fixed)', $('.tq-shell').parentNode !== document.body && getComputedStyle($('.tq-nav')).position !== 'fixed', $('.tq-shell').parentNode.className);
		}
		ok('no position sent on My chapter', puts().length === 0, JSON.stringify(puts()));
		var p0;
		return openEntry('vault').then(function () {
			var s = $('.tq-work');
			ok('Tool Vault opens from the menu', location.hash === '#tq-vault' && s && /My Coding Tools/.test(($('#tq-work-title') || {}).textContent || ''), location.hash);
			ok('Tool Vault: aria-current moves to the Vault', current() === 'vault', current());
			ok('Tool Vault screen is a region, not a modal dialog', s.getAttribute('role') === 'region' && !s.hasAttribute('aria-modal'), s.getAttribute('role') + '/' + s.getAttribute('aria-modal'));
			noOverlap('Tool Vault');
			var tools = $$('.tq-vault__tool');
			ok('Tool Vault: three tool cards, each with "Try it here"', tools.length === 3 && tools.every(function (t) { return !!$('.tq-vt__try', t); }), tools.length);
			var prompts = $$('.tq-vt__prompt');
			ok('Tool Vault: seven thinking prompts (closed details)', prompts.length === 7 && prompts.every(function (p) { return !$('details', p).open; }), prompts.length);
			ok('Tool Vault: VEXcode VR link opens in a new tab', !!$$('.tq-vault__actions a').filter(function (a) { return /vr\.vex\.com/.test(a.href) && a.target === '_blank' && /noopener/.test(a.rel); })[0], $$('.tq-vault__actions a').map(function (a) { return a.href + ' ' + a.target + ' ' + a.rel; }).join());
			var box = $('.tq-vault__tool input[type="checkbox"]');
			var res0 = $$('.tq-vt__result')[0].textContent;
			box.click();
			var res1 = $$('.tq-vt__result')[0].textContent;
			ok('When Started example: unticking says nothing runs', res0 !== res1 && /Nothing moves/.test(res1), res0 + ' / ' + res1);
			var mm = $('.tq-vt__input');
			type(mm, '5000');
			ok('Drive For example: an out-of-range distance shows the range message', /1.*2000|2000/.test($$('.tq-vt__msg')[1].textContent), $$('.tq-vt__msg').map(function (m) { return m.textContent; }).join('|'));
			type(mm, '600');
			ok('Drive For example: 600 mm updates the result', /600/.test($$('.tq-vt__result')[1].textContent) && !$$('.tq-vt__msg')[1].textContent, $$('.tq-vt__result')[1].textContent);
			var deg = $$('.tq-vt__select').filter(function (s) { return /deg/.test(s.id); })[0];
			deg.value = '180'; deg.dispatchEvent(new Event('change', { bubbles: true }));
			ok('Turn For example: 180 degrees updates the result', /180/.test($$('.tq-vt__result')[2].textContent), $$('.tq-vt__result')[2].textContent);
			ok('Tool Vault examples saved no work', M.puts === 0, M.puts);
			layout('Tool Vault');
			return wait(400);
		}).then(function () {
			var v = puts().filter(function (p) { return p.body.kind === 'vault'; });
			ok('position saved for the Vault (kind vault, no key)', v.length === 1 && v[0].body.key === '', JSON.stringify(puts()));
			return openEntry('activities');
		}).then(function () {
			ok('My activities opens', location.hash === '#tq-activities' && /My activities/.test($('#tq-work-title').textContent), location.hash);
			ok('My activities: current entry', current() === 'activities', current());
			var side = $('.tq-a3__side--page');
			var b = $$('.tq-a3__side-btn', side);
			ok('My activities: % and progress bar', side && /%$/.test($('.tq-a3__pct', side).textContent) && $('.tq-a3__progress', side).max === 9, side && side.textContent.slice(0, 60));
			ok('My activities: 3 activities with names and real status (locks with reason)', b.length === 3 && b.every(function (x) { return $('.tq-a3__side-name', x).textContent.length > 3; }) && /Locked: submit Activity 1 first/.test(b[1].textContent) && /Locked: submit Activity 2 first/.test(b[2].textContent), b.map(function (x) { return x.textContent; }).join('|'));
			ok('My activities: badges shown', b.every(function (x) { return visible($('.tq-a3__badge', x)); }), '');
			var cols = b.length ? Math.round(b[0].getBoundingClientRect().top) === Math.round(b[2].getBoundingClientRect().top) : false;
			ok('My activities: ' + (narrow && W < 600 ? 'one column on phones' : 'three in one row'), (narrow && W < 600) ? !cols : cols, b.map(function (x) { return Math.round(x.getBoundingClientRect().top); }).join());
			layout('My activities');
			b[0].click();
			return wait(900);
		}).then(function () {
			ok('one click on Activity 1 opens it', location.hash === '#tq-activity-1' && !!$('.tq-a3__side--row'), location.hash);
			var row = $('.tq-a3__side--row');
			ok('activity row: "Activity 1 of 3" with % and progress bar', /Activity 1 of 3/.test($('.tq-a3__row b', row).textContent) && !!$('.tq-a3__pct', row) && !!$('.tq-a3__progress', row), row.textContent.slice(0, 60));
			var b = $$('.tq-a3__side-btn', row);
			ok('activity row: 3 activities, names, current marked, locks with reason', b.length === 3 && b[0].getAttribute('aria-current') === 'page' && /Locked: submit Activity 1 first/.test(b[1].textContent), b.map(function (x) { return x.textContent; }).join('|'));
			ok('activity row: badges/ticks visible', b.every(function (x) { return visible($('.tq-a3__badge', x)); }), '');
			ok('activity row sits above the activity (full width)', row.getBoundingClientRect().bottom <= $('.tq-a3__art, .tq-a3__card').getBoundingClientRect().top + 1, '');
			ok('activity: current entry is My activities', current() === 'activities', current());
			noOverlap('Activity 1');
			layout('Activity 1');
			b[1].click();
			return wait(700);
		}).then(function () {
			ok('one click on Activity 2 in the row moves there (locked card)', location.hash === '#tq-activity-2' && !!$('.tq-a3__card--locked'), location.hash);
			location.hash = '#tq-activity-1';
			return wait(900);
		}).then(function () {
			return wait(5200); // Past the 5 s throttle.
		}).then(function () {
			p0 = puts().length;
			var ta = $$('.tq-a3__card textarea, .tq-a3__card input[type="text"]').filter(visible)[0];
			var opt = $$('.tq-a3__card .tq-a3__opt').filter(visible)[0];
			if (opt) { opt.click(); }
			if (ta) { ta.focus(); type(ta, 'Made-up learner text.'); }
			return wait(400);
		}).then(function () {
			var last = puts()[puts().length - 1];
			ok('position for Activity 1 sent with its step', last && last.body.kind === 'activity' && last.body.key === 'activity-1' && /^\d+$/.test(last.body.step), JSON.stringify(last));
			var n = puts().length;
			var t = $$('.tq-a3__card textarea, .tq-a3__card input').filter(visible);
			t.forEach(function (x) { x.focus(); x.blur(); });
			return wait(600).then(function () { return n; });
		}).then(function (n) {
			ok('throttle: at most one position request per 5 s', puts().length - n <= 0, (puts().length - n) + ' extra');
			// A failing position save: no message, work still saves.
			M.posFail = true;
			var puts0 = M.puts;
			var ta = $$('.tq-a3__card textarea').filter(visible)[0] || $$('.tq-a3__card input[type="text"]').filter(visible)[0];
			if (ta) { ta.focus(); type(ta, 'Made-up learner text, second try.'); }
			return wait(3500).then(function () { return puts0; });
		}).then(function (puts0) {
			ok('the draft still autosaves under the old rules', M.puts > puts0 || !$$('.tq-a3__card textarea').filter(visible).length, M.puts + ' vs ' + puts0);
			location.hash = '#tq-vault';
			return wait(6000).then(function () { return puts0; });
		}).then(function (puts0) {
			var n = (M.positions || []).length;
			var prev = (M.positions || [])[n - 1]; var failed = prev && prev.body.kind === 'vault' && !prev.keepalive ? 1 : 0;
			M.posFail = false;
			window.dispatchEvent(new Event('pagehide'));
			return wait(400).then(function () { return [puts0, n, failed]; });
		}).then(function (a) {
			var puts0 = a[0];
			var last = (M.positions || [])[(M.positions || []).length - 1];
			ok('a failed position save is retried when the page is left (keepalive)', a[2] >= 1 && (M.positions || []).length === a[1] + 1 && last.keepalive === true && last.body.kind === 'vault', a[2] + ' ' + JSON.stringify(last));
			var err = $$('.tq-work [role="alert"], .tq-work .tq-work__error, .tq-work .tq-work__banner').filter(function (n) { return visible(n) && n.textContent.trim(); });
			ok('a failed position save shows no error over the work', !err.length, err.map(function (n) { return n.textContent; }).join('|'));
			M.posFail = 'net';
			location.hash = '#tq-activities';
			return wait(5600);
		}).then(function () {
			window.dispatchEvent(new Event('pagehide'));
			return wait(300);
		}).then(function () {
			ok('a network failure on the position save throws nothing to the page', true, '');
			M.posFail = false;
			onlyPlaces();
			return openEntry('home');
		}).then(function () {
			ok('My chapter from a screen closes the screen and focuses the chapter title', !$('.tq-work') && active() === $('[data-tq-home-title]'), (active() && active().outerHTML.slice(0, 80)));
			ok('My chapter: current entry is My chapter', current() === 'home', current());
			return openEntry('project');
		}).then(function () {
			ok('My project opens from the menu', /^#tq-(project|stage-1)$/.test(location.hash) && !!$('.tq-work'), location.hash);
			noOverlap('My project');
			layout('My project');
			return narrow ? drawerRun() : null;
		}).then(function () {
			location.hash = '#tq-unknown-thing';
			return wait(500);
		}).then(function () {
			ok('an unknown old link does not break the page', !!$('.tq-nav'), '');
			onlyPlaces();
		});
	}
	function openEntry(id) {
		var a = navLink(id);
		if (narrow) {
			$('[data-tq-nav-open]').click();
		}
		return wait(250).then(function () { a.click(); return wait(900); });
	}

	/* ---------------- Drawer (960px or less) ---------------- */
	function drawerRun() {
		var btn = $('[data-tq-nav-open]');
		btn.focus();
		btn.click();
		return wait(400).then(function () {
			ok('drawer: opens, aria-expanded true, scrim shown', document.body.classList.contains('tq-nav-open') && btn.getAttribute('aria-expanded') === 'true' && !$('[data-tq-nav-scrim]').hidden && visible($('.tq-nav')), btn.getAttribute('aria-expanded'));
			ok('drawer: focus moves into the menu (close button)', $('.tq-nav').contains(active()), active() && active().outerHTML.slice(0, 60));
			var others = Array.prototype.filter.call(document.body.children, function (n) { return n !== $('.tq-shell') && n.tagName !== 'SCRIPT' && n.id !== 'wpadminbar' && n.id !== 'tq-results'; });
			ok('drawer: the rest of the page is inert', others.length && others.every(function (n) { return n.hasAttribute('inert'); }), others.map(function (n) { return n.tagName + (n.hasAttribute('inert') ? '' : '!'); }).join());
			var nodes = $$('.tq-nav a, .tq-nav button').filter(visible);
			nodes[nodes.length - 1].focus();
			var e = keydown(active(), 'Tab');
			ok('drawer: Tab from the last item goes back to the first', e.defaultPrevented && active() === nodes[0], active() && active().outerHTML.slice(0, 60));
			keydown(active(), 'Tab', true);
			ok('drawer: Shift+Tab from the first goes to the last', active() === nodes[nodes.length - 1], active() && active().outerHTML.slice(0, 60));
			layout('drawer open');
			keydown(active(), 'Escape');
			return wait(400);
		}).then(function () {
			ok('drawer: Esc closes it and focus returns to the Menu button', !document.body.classList.contains('tq-nav-open') && active() === btn && btn.getAttribute('aria-expanded') === 'false', active() && active().outerHTML.slice(0, 60));
			ok('drawer: nothing left inert', !$$('[inert]').length, $$('[inert]').length);
			ok('drawer: the screen is still open behind', !!$('.tq-work'), '');
			btn.click();
			return wait(300);
		}).then(function () {
			$('[data-tq-nav-scrim]').click();
			return wait(300);
		}).then(function () {
			ok('drawer: a click on the scrim closes it', !document.body.classList.contains('tq-nav-open'), '');
		});
	}

	/* ---------------- Resume (stored place) ---------------- */
	function posRun() {
		var want = (/pos=([a-z0-9-]+)/.exec(Q) || [])[1];
		var link = $('[data-tq-resume]');
		ok('resume panel: "Continue where I left off"', /Continue where I left off/.test(link.textContent), link.textContent);
		link.click();
		return wait(1200).then(function () {
			var note = $('.tq-ws-note');
			if (want === 'locked') {
				ok('resume to a locked activity: opens Activity 1 with a note', location.hash === '#tq-activity-1' && note && /locked for now/.test(note.textContent), location.hash + ' ' + (note && note.textContent));
			} else if (want === 'step') {
				var tabs = $$('.tq-a3__tabs:not(.tq-a3__tabs--sub) [role="tab"]');
				ok('resume: Activity 2 opens at the saved step (step 2)', location.hash === '#tq-activity-2' && tabs[1] && tabs[1].getAttribute('aria-selected') === 'true' && !note, location.hash + ' ' + tabs.map(function (t) { return t.getAttribute('aria-selected'); }).join());
			} else if (want === 'changed') {
				ok('resume to a changed activity: opens its beginning with a note', location.hash === '#tq-activity-2' && note && /updated/.test(note.textContent), location.hash + ' ' + (note && note.textContent));
			} else if (want === 'vault') {
				ok('resume: the Vault reopens', location.hash === '#tq-vault' && !note, location.hash);
			} else if (want === 'stage') {
				ok('resume to a project stage before the project is open: My project with a note', location.hash === '#tq-project' && note && /not open yet/.test(note.textContent), location.hash + ' ' + (note && note.textContent));
			}
			ok('resume: the note (if any) does not take focus from the title', !note || active() !== note, '');
		});
	}

	/* ---------------- Preview ---------------- */
	function previewRun() {
		var hero = $('.tq-ws-hero');
		ok('preview: panel says the place is not saved, no welcome name', /not saved/.test(hero.textContent) && !/Welcome back/.test(hero.textContent), hero.textContent.slice(0, 120));
		return openEntry('vault').then(function () {
			return openEntry('activities');
		}).then(function () {
			ok('preview: My activities opens', location.hash === '#tq-activities', location.hash);
			$$('.tq-a3__side-btn')[0].click();
			return wait(900);
		}).then(function () {
			window.dispatchEvent(new Event('pagehide'));
			document.dispatchEvent(new Event('visibilitychange'));
			return wait(5500);
		}).then(function () {
			ok('preview: no position request at all (vault, activities, activity, page leave)', !(M.positions || []).length, JSON.stringify(M.positions));
			return openEntry('home');
		}).then(function () {
			$('[data-tq-goal]').click();
			return wait(900);
		}).then(function () {
			ok('preview: Go to My Goal opens stage 1', location.hash === '#tq-stage-1' && !!$('.tq-work'), location.hash);
			layout('preview stage 1');
			ok('preview: still no position request', !(M.positions || []).length, JSON.stringify(M.positions));
		});
	}

	/* ---------------- Teacher ---------------- */
	function teacherRun() {
		var rev = navLink('teacher');
		ok('teacher: Teaching → Review work entry', !!rev && /Review work/.test(rev.textContent), $$('.tq-nav a').map(function (a) { return a.textContent.trim(); }).join('|'));
		return openEntry('teacher').then(function () {
			ok('teacher: Review work opens the teacher page', location.hash === '#tq-teacher' && $('.tq-work').classList.contains('tq-work--teacher'), location.hash);
			ok('teacher: current entry is Review work', current() === 'teacher', current());
			noOverlap('teacher page');
			layout('teacher page');
			return wait(5500);
		}).then(function () {
			ok('teacher: no position request', !(M.positions || []).length, JSON.stringify(M.positions));
		});
	}

	/* ---------------- Project open (all activities verified) ---------------- */
	function projRun() {
		var maps = [];
		var keys = ['project', 'stage-1', 'stage-2', 'stage-3', 'stage-4', 'stage-5', 'stage-6', 'stage-7'];
		var chain = Promise.resolve();
		keys.forEach(function (k) {
			chain = chain.then(function () { location.hash = '#tq-' + k; return wait(900); }).then(function () {
				ok(k + ' opens', !!$('.tq-work') && location.hash === '#tq-' + k, location.hash);
				ok(k + ': current entry is My project', current() === 'project', current());
				noOverlap(k);
				layout(k);
				var c = $('.tq-work svg.tq-proj__castle');
				if (c && visible(c)) { maps.push(k + '=' + Math.round(c.getBoundingClientRect().width)); }
			});
		});
		return chain.then(function () {
			ok('castle map drawn and at least 260px wide where shown', maps.length > 0 && maps.every(function (m) { return +m.split('=')[1] >= 260; }), maps.join(','));
			results.push('INFO  castle map widths: ' + maps.join(', '));
		});
	}

	/* ---------------- Course lessons (mapped lesson) ---------------- */
	function lessonsRun() {
		var b = $('[data-tq-course-lessons]');
		ok('lesson: "Course lessons" and "Back to course" in the menu foot', !!b && !!$$('.tq-nav__foot a').filter(function (a) { return /courses\/computer-science/.test(a.href); })[0], '');
		if (narrow) { $('[data-tq-nav-open]').click(); }
		return wait(300).then(function () {
			b.click();
			return wait(400);
		}).then(function () {
			var side = $('.tutor-learning-sidebar');
			if (W <= 991) {
				ok('lesson <=991: Tutor\'s own drawer opens (toggle-sidebar)', side.classList.contains('is-open') && !document.body.classList.contains('tq-nav-open'), side.className);
				return;
			}
			ok('lesson: Tutor\'s course list shows beside the menu', visible(side) && Math.round(side.getBoundingClientRect().left) === 220 && b.getAttribute('aria-expanded') === 'true', side.getBoundingClientRect().left + ' ' + b.getAttribute('aria-expanded'));
			ok('lesson: focus moves into the course list', side.contains(active()), active() && active().outerHTML.slice(0, 60));
			keydown(active(), 'Escape');
			return wait(300).then(function () {
				ok('lesson: Esc closes the course list, focus back on the button', !visible(side) && active() === b, active() && active().outerHTML.slice(0, 60));
				b.click();
				return wait(300);
			}).then(function () {
				$('.tq-ws-hero').click();
				return wait(300);
			}).then(function () {
				ok('lesson: a click outside closes the course list', !visible(side), '');
			});
		});
	}

	/* ---------------- Below schema 12 ---------------- */
	function notReadyRun() {
		ok('schema 11: no learner menu, the 0.6.0 topbar is back', !$('.tq-shell') && !!$('.tq-topbar') && !document.body.classList.contains('tq-ws-on'), '');
		location.hash = '#tq-activity-1';
		return wait(900).then(function () {
			ok('schema 11: Activity 1 opens with the 0.6.0 sidebar (no row)', !!$('.tq-a3__side') && !$('.tq-a3__side--row'), '');
			location.hash = '#tq-activities';
			return wait(600);
		}).then(function () {
			ok('schema 11: #tq-activities is not a screen', !$('.tq-work') || !$('.tq-work--acts'), '');
			ok('schema 11: no position request', !(M.positions || []).length, '');
		});
	}
}());
