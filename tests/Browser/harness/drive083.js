/* 0.8.3 lesson page in the app shell for a learner who gets Home (scratch harness, synthetic data). ?s=<scenario>. */
(function () {
	'use strict';
	var Q = location.search, S = (/[?&]s=([a-z0-9]+)/.exec(Q) || [0, ''])[1];
	if (/shot/.test(Q)) { return; }
	var M = window.__mock, W = window.innerWidth;
	var st = {}; try { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); } catch (e) { st = {}; }
	var lines = st.lines || [];
	function check(name, ok, info) { lines.push((ok ? 'PASS  ' : 'FAIL  ') + name + (ok || info === undefined ? '' : ' (' + info + ')')); try { sessionStorage.setItem('tqprog', JSON.stringify(lines)); } catch (e) {} }
	function vis(el) { if (!el) { return false; } var r = el.getBoundingClientRect(); var c = getComputedStyle(el); return r.width > 0 && r.height > 0 && c.visibility !== 'hidden' && c.display !== 'none'; }
	function q(s) { return document.querySelector(s); }
	function finish() { sessionStorage.removeItem('tqtest'); var n = lines.filter(function (l) { return /^(PASS|FAIL)/.test(l); }).length, f = lines.filter(function (l) { return /^FAIL/.test(l); }).length; var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = lines.join('\n') + '\n' + (n - f) + ' of ' + n + ' checks passed.'; (parent !== window ? parent.document.body : document.body).appendChild(pre); }
	function homeLink() { var a = q('.tq-ls--side .tutor-dashboard-sidebar-nav a[data-tq-leave]'); if (vis(a)) { return a; } return q('.tq-ls-phone a[data-tq-leave]'); }
	function leave(phase, btn) { sessionStorage.setItem('tqtest', JSON.stringify({ phase: phase, lines: lines })); (btn || homeLink()).click(); }
	function rect(el) { return el ? el.getBoundingClientRect() : { left: -1, top: -1, right: -1, bottom: -1, width: 0, height: 0 }; }
	function overlap(a, b) { return a.left < b.right && b.left < a.right && a.top < b.bottom && b.top < a.bottom; }
	function fmt(s, v) { return String(s || '').replace('%s', v).replace('%1$s', v); }
	var WIDE = W >= 1024;
	function frame() {
		check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth);
		check('body has tq-ws-shell (not tq-ws-dash)', document.body.classList.contains('tq-ws-shell') && !document.body.classList.contains('tq-ws-dash'));
		check('the 0.7.1 learner menu is not printed', !q('.tq-nav') && !q('[data-tq-nav-open]'));
		var side = q('.tq-ls--side'), ph = q('.tq-ls-phone'), sr = rect(side);
		if (WIDE) {
			check('navy menu shown at ' + W + 'px: 220px at the left edge', vis(side) && Math.round(sr.width) === 220 && Math.round(sr.left) === 0, JSON.stringify([sr.left, sr.width]));
			check('phone bar hidden at ' + W + 'px', !vis(ph));
		} else {
			check('navy menu hidden at ' + W + 'px', !vis(side));
			check('phone bar shown at the bottom at ' + W + 'px', vis(ph) && Math.abs(rect(ph).bottom - innerHeight) <= 1, JSON.stringify(rect(ph)));
		}
		check('Tutor\'s lesson header ("Back to dashboard") hidden', !vis(q('.tutor-learning-header')));
		check('no "← Dashboard" in the top bar', !q('.tq-tb__dash'));
		var work = q('.tq-work:not([hidden])'), bar = work && work.querySelector('.tq-tb--shell');
		check('the open screen has the slim bar', vis(bar));
		if (bar) {
			var t = bar.querySelector('.tq-tb__title');
			check('bar title is the chapter name', !!t && t.textContent.trim() === 'Chapter 1 · Castle Explorer', t && t.textContent);
			check('"Course lessons", chapter picker and initials disc in the bar', vis(bar.querySelector('.tq-tb__lessons')) && vis(bar.querySelector('.tq-tb__pick')) && vis(bar.querySelector('.tq-tb__disc')));
			var tr = rect(bar.querySelector('.tq-tb__title')), lr = rect(bar.querySelector('.tq-tb__lessons'));
			check('title left of "Course lessons"' + (W > 700 ? ' on one row' : ''), W > 700 ? (tr.right <= lr.left + 1 && Math.abs((tr.top + tr.bottom) / 2 - (lr.top + lr.bottom) / 2) < 12) : tr.bottom <= lr.top + 1);
			check('top bar buttons at least 44px high', lr.height >= 44 && rect(bar.querySelector('.tq-tb__pick')).height >= 44);
			check('the bar name is the learner\'s first name or hidden', !vis(bar.querySelector('.tq-tb__name')) || /\S/.test(bar.querySelector('.tq-tb__name').textContent));
		}
		if (work) {
			var wr = rect(work);
			check('the screen starts ' + (WIDE ? 'right of the menu (220px)' : 'at the left edge'), Math.round(wr.left) === (WIDE ? 220 : 0), wr.left);
			check('the screen ends ' + (WIDE ? 'at the bottom' : 'above the phone bar'), WIDE ? Math.abs(wr.bottom - innerHeight) <= 1 : Math.abs(wr.bottom - rect(ph).top) <= 1, wr.bottom + ' vs ' + (WIDE ? innerHeight : rect(ph).top));
		}
	}
	function later(ms, fn) { setTimeout(fn, ms); }
	var C3 = window.__CONTENT3 || {};
	function a2() { return (C3.activities || [])[1] || {}; }

	function run() {
		if (st.phase === 'back2') {
			check('Back from Home returns to the lesson at its activity, no redirect loop', /#tq-activity-1$/.test(location.href) && !document.documentElement.classList.contains('tq-dash-leaving') && vis(q('.tq-work')), location.hash);
			return finish();
		}
		if (S === 'act2') {
			frame();
			var head = fmt(a2().predict && a2().predict.heading, 2);
			check('Activity 2 reopens at its saved prediction page (2)', !!head && document.body.textContent.indexOf(head) >= 0, head);
			location.hash = '#tq-vault';
			later(700, function () {
				var ret = q('[data-tq-vault-return]');
				check('Tool Vault shows "Return to Activity 2"', vis(ret) && /Activity 2/.test(ret.textContent), ret && ret.textContent);
				check('places are sent at most once every 5 seconds (the newest place wins)', (M.positions || []).length === 1, (M.positions || []).length);
				ret.click();
				later(700, function () {
					check('Return goes back to Activity 2 at the same prediction page', /#tq-activity-2$/.test(location.href) && document.body.textContent.indexOf(head) >= 0);
					var sent = (M.positions || []).map(function (p) { return p.body; }).filter(function (b) { return b && b.key === 'activity-2'; });
					check('Activity 2 place sent with prediction 2', sent.some(function (b) { return b.step === '0' && b.prediction === 2; }), JSON.stringify(sent.slice(-2)));
					location.hash = '#tq-vault-drive';
					later(700, function () {
						var card = q('[data-tq-vault-anchor="drive"]');
						check('#tq-vault-drive opens the Tool Vault at that tool, highlighted and focused', !!card && card.classList.contains('tq-vt--focus') && card.contains(document.activeElement), card ? card.className : 'no card');
						location.hash = '#tq-activity-2';
						later(600, function () {
							document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
							later(300, function () {
								check('Esc does not leave the activity', /#tq-activity-2$/.test(location.href) && vis(q('.tq-work')));
								var lb = q('.tq-tb__lessons'); lb.click();
								later(200, function () {
									check('"Course lessons" opens Tutor\'s lesson list (aria-expanded true)', lb.getAttribute('aria-expanded') === 'true' || document.body.classList.contains('tq-lessons-drawer'));
									document.body.click();
									later(200, function () {
										leave('act2');
									});
								});
							});
						});
					});
				});
			});
			return;
		}
		if (S === 'trial') {
			frame();
			var on = q('.tq-a3__tabs--sub [aria-selected="true"]');
			var subs = document.querySelectorAll('.tq-a3__tabs--sub [role="tab"]');
			check('Activity 2 reopens at its saved trial tab (Test 3)', !!on && on === subs[2], on && on.textContent);
			if (subs[3]) { subs[3].click(); }
			later(5600, function () {
				var last = (M.positions || []).map(function (p) { return p.body; }).filter(function (b) { return b && b.key === 'activity-2'; }).pop();
				check('a trial tab click (Compare) is saved as trial 4', !!last && last.step === '1' && last.trial === 4, JSON.stringify(last));
				finish();
			});
			return;
		}
		if (S === 'fail') {
			frame();
			var ta = q('.tq-work textarea');
			check('Activity 1 has a text box', !!ta);
			if (!ta) { return finish(); }
			ta.value = 'SYNTH unsaved learner sentence'; ta.dispatchEvent(new Event('input', { bubbles: true }));
			M.mode = 'offline';
			homeLink().click();
			later(2500, function () {
				var note = q('[data-tq-leave-note]');
				check('save fails: the learner stays on the page', /#tq-activity-1$/.test(location.href) && !document.documentElement.classList.contains('tq-dash-leaving'));
				check('the text is still in the box', q('.tq-work textarea').value === 'SYNTH unsaved learner sentence');
				check('an alert explains and offers Try again', !!note && note.getAttribute('role') === 'alert' && vis(note.querySelector('.tq-ws-note__retry')));
				check('nothing about the text in localStorage or sessionStorage', JSON.stringify(localStorage).indexOf('SYNTH') < 0 && JSON.stringify(sessionStorage).indexOf('SYNTH') < 0);
				M.mode = 'normal';
				var retry = note && note.querySelector('.tq-ws-note__retry');
				if (!retry) { return finish(); }
				sessionStorage.setItem('tqtest', JSON.stringify({ phase: 'retry after a failed save', lines: lines.concat(['PASS  Try again pressed with the connection back']) }));
				retry.click();
				later(3000, function () { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); lines = st.lines || lines; check('Try again saved and left (still here after 3 s?)', false, 'no navigation'); finish(); });
			});
			return;
		}
		if (S === 'locked') {
			frame();
			var work = q('.tq-work');
			check('locked Activity 3 shows why it is locked', !!work && /Activity 2/.test(work.textContent));
			check('locked Activity 3 has no editable square, choice or text box', !q('.tq-work .tq-a3__cell:not([disabled])') && !q('.tq-work textarea:not([disabled])'));
			return finish();
		}
		if (S === 'act3') {
			frame();
			var cell = Array.prototype.filter.call(document.querySelectorAll('.tq-a3__cell'), function (c) { return c.getAttribute('data-k') !== '0,0'; })[2];
			check('Activity 3 grid present', !!cell);
			if (!cell) { return finish(); }
			var k = cell.getAttribute('data-k'); cell.click();
			var opt = q('.tq-a3__choice .tq-a3__opt'); var id = opt && opt.getAttribute('data-id'); if (opt) { opt.click(); }
			later(6500, function () {
				var d = M.lastDraft || {};
				check('square ("point") is in the saved draft', d.point === k, JSON.stringify({ point: d.point }));
				check('direction ("pred") is in the saved draft', !!id && d.pred === id, JSON.stringify({ pred: d.pred }));
				finish();
			});
			return;
		}
		if (S === 'act3rt' && st.phase !== 'act3rt-back') {
			frame();
			var cells = Array.prototype.filter.call(document.querySelectorAll('.tq-a3__cell[data-k]'), function (c) { return c.getAttribute('data-k') !== '0,0'; });
			var cl = cells[2];
			check('Activity 3 grid present', !!cl);
			if (!cl) { return finish(); }
			var kk = cl.getAttribute('data-k'); cl.click();
			var op = q('.tq-a3__choice .tq-a3__opt'); var oid = op && op.getAttribute('data-id'); if (op) { op.click(); }
			later(6500, function () {
				var d = M.lastDraft || {};
				check('square and direction saved before leaving', d.point === kk && d.pred === oid, JSON.stringify({ point: d.point, pred: d.pred }));
				sessionStorage.setItem('tqrtpick', JSON.stringify({ point: kk, pred: oid }));
				leave('act3rt');
			});
			return;
		}
		if (S === 'act3rt' && st.phase === 'act3rt-back') {
			var want = JSON.parse(sessionStorage.getItem('tqrtpick') || '{}');
			check('Continue from Home opened Activity 3', /#tq-activity-3$/.test(location.href) && vis(q('.tq-work')), location.hash);
			var picked = q('.tq-a3__cell--pick[data-k]');
			check('the chosen square is still selected', !!picked && picked.getAttribute('data-k') === want.point && picked.getAttribute('aria-pressed') === 'true', picked ? picked.getAttribute('data-k') + ' vs ' + want.point : 'none selected');
			var on = q('.tq-a3__choice .tq-a3__opt[aria-pressed="true"]');
			check('the chosen direction is still selected', !!on && on.getAttribute('data-id') === want.pred, on ? on.getAttribute('data-id') + ' vs ' + want.pred : 'none selected');
			sessionStorage.removeItem('tqsrv17'); sessionStorage.removeItem('tqrtpick');
			return finish();
		}
		if (S === 'back') {
			frame();
			leave('back');
			return;
		}
		if (S === 'anyway') {
			frame();
			var tx = q('.tq-work textarea');
			check('Activity 1 has a text box', !!tx);
			if (!tx) { return finish(); }
			tx.value = 'SYNTH unsaved learner sentence'; tx.dispatchEvent(new Event('input', { bubbles: true }));
			M.mode = 'offline';
			var link = homeLink();
			link.click();
			later(2500, function () {
				var note = q('[data-tq-leave-note]');
				check('failed save: the learner sees the alert first', /#tq-activity-1$/.test(location.href) && !!note && note.getAttribute('role') === 'alert');
				check('the alert says the link can be chosen again', !!note && !!note.querySelector('.tq-ws-note__anyway') && /again/.test(note.textContent));
				check('the text is still in the box', q('.tq-work textarea').value === 'SYNTH unsaved learner sentence');
				sessionStorage.setItem('tqtest', JSON.stringify({ phase: 'anyway', lines: lines.concat(['PASS  the link chosen again while still offline']) }));
				homeLink().click();
				later(3000, function () { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); lines = st.lines || lines; check('the link worked after the error (still here after 3 s?)', false, 'trapped on the page'); finish(); });
			});
			return;
		}
		if (S === 'menu') {
			frame();
			var root = WIDE ? q('.tq-ls--side') : q('.tq-ls-phone');
			var names = Array.prototype.map.call(document.querySelectorAll('.tq-ls--side .tutor-dashboard-sidebar-nav > ul:not(.tq-nav-account) > li'), function (li) { var n = li.querySelector('.tq-nav-soon__name, a > span:not(.tq-dash-sr)'); return n ? n.textContent.trim() : '?'; });
			var acc = Array.prototype.map.call(document.querySelectorAll('.tq-ls--side .tq-nav-account > li'), function (li) { return li.textContent.trim(); });
			var want = ['Home', 'Courses', 'Tool Vault', 'My badges', 'Messages', 'Live Classes'].concat(/l83-pro/.test(location.href) ? ['Calendar'] : []).concat(['Discussions', 'Explore Courses']);
			check('menu items in the pilot order', JSON.stringify(names) === JSON.stringify(want), JSON.stringify(names));
			check('account items: Profile, Settings, Log out', JSON.stringify(acc) === JSON.stringify(['Profile', 'Settings', 'Log out']), JSON.stringify(acc));
			check('Tutor\'s hidden items stay hidden (no Reviews)', document.querySelector('.tq-ls').textContent.indexOf('Reviews') < 0);
			check('no item is current on an activity', !document.querySelector('.tq-ls [aria-current]') && !document.querySelector('.tq-ls a.active'));
			check('"Soon" items are not links and not in the Tab order', Array.prototype.every.call(document.querySelectorAll('.tq-ls .tq-nav-soon'), function (n) { return n.tagName === 'SPAN' && n.getAttribute('aria-disabled') === 'true' && !n.querySelector('a,button,[tabindex]'); }));
			check('every leaving link saves first (data-tq-leave), Tool Vault stays on the page', Array.prototype.every.call(document.querySelectorAll('.tq-ls a[href]'), function (a) { var h = a.getAttribute('href'); return h.charAt(0) === '#' ? (!a.hasAttribute('data-tq-leave') && a.getAttribute('data-tq-nav') === 'vault') : (a.target === '_blank' ? !a.hasAttribute('data-tq-leave') : a.hasAttribute('data-tq-leave')); }));
			check('Explore Courses opens a new tab and says so', (function () { var e = Array.prototype.filter.call(document.querySelectorAll('.tq-ls--side a'), function (a) { return /Explore/.test(a.textContent); })[0]; return !!e && e.target === '_blank' && /new tab/.test(e.textContent); }()));
			if (WIDE) {
				var rows = Array.prototype.map.call(document.querySelectorAll('.tq-ls--side li > a, .tq-ls--side .tq-nav-soon'), function (a) { return Math.round(rect(a).height); });
				check('menu rows 40-52px high', rows.every(function (h) { return h >= 40 && h <= 52; }), JSON.stringify(rows));
				var oneLine = Array.prototype.every.call(document.querySelectorAll('.tq-ls--side li > a > span:not(.tq-dash-sr), .tq-ls--side .tq-nav-soon__name'), function (sp) { return rect(sp).height <= 26; });
				check('menu names on one line', oneLine);
				check('screen-reader text not visible', Array.prototype.every.call(document.querySelectorAll('.tq-ls .tq-dash-sr'), function (n) { return rect(n).width <= 1; }));
				var cs = getComputedStyle(q('.tq-ls--side .tutor-dashboard-sidebar')), ls = getComputedStyle(q('.tq-ls--side li a'));
				check('menu matches the dashboard: navy, 16px 600 rows, 12px corners, padding 12px 15px', cs.backgroundColor === 'rgb(19, 34, 65)' && ls.fontSize === '16px' && ls.fontWeight === '600' && ls.borderTopLeftRadius === '12px' && ls.paddingTop === '12px' && ls.paddingLeft === '15px' && ls.color === 'rgb(231, 239, 255)', [cs.backgroundColor, ls.fontSize, ls.fontWeight, ls.borderTopLeftRadius, ls.padding, ls.color].join(' / '));
				check('logo: site name in two lines', !!q('.tq-ls--side .tq-dash-brand__name') && q('.tq-ls--side .tq-dash-brand__name').textContent === 'Tangnest' && /STEM/.test(q('.tq-ls--side .tq-dash-brand__sub').textContent));
			}
			var bar = Array.prototype.map.call(document.querySelectorAll('.tq-ls-phone .tutor-dashboard-nav-mobile-list > li > a .tutor-dashboard-nav-mobile-text, .tq-ls-phone .tutor-dashboard-nav-mobile-list > li > button .tutor-dashboard-nav-mobile-text'), function (n) { return n.textContent.trim(); });
			check('phone bar: Home, Courses, Tool Vault, More', JSON.stringify(bar) === JSON.stringify(['Home', 'Courses', 'Tool Vault', 'More']), JSON.stringify(bar));
			var vault = Array.prototype.filter.call(root.querySelectorAll('a[data-tq-nav="vault"]'), vis)[0];
			check('Tool Vault link visible', !!vault);
			if (!vault) { return finish(); }
			vault.focus();
			check('Tool Vault link takes keyboard focus', document.activeElement === vault);
			vault.click();
			later(800, function () {
				check('Tool Vault opens this chapter\'s #tq-vault', /#tq-vault$/.test(location.href) && vis(q('.tq-work.tq-work--vault')), location.hash);
				var cur = Array.prototype.filter.call(document.querySelectorAll('.tq-ls a[aria-current="page"]'), function () { return true; });
				check('Tool Vault is current (and only it)', cur.length >= 1 && cur.every(function (a) { return a.getAttribute('data-tq-nav') === 'vault' && a.classList.contains('active'); }), cur.length);
				if (WIDE) { var vs = getComputedStyle(q('.tq-ls--side a.active')); check('current item turquoise with navy text', vs.backgroundColor === 'rgb(6, 213, 217)' && vs.color === 'rgb(19, 34, 65)', vs.backgroundColor); }
				else { var ic = getComputedStyle(q('.tq-ls-phone a.active .tutor-dashboard-nav-mobile-icon')); check('phone bar: Tool Vault icon turquoise', ic.backgroundColor === 'rgb(6, 213, 217)', ic.backgroundColor); }
				var cards = document.querySelectorAll('.tq-work--vault .tq-vt__grid > li');
				var tops = Array.prototype.map.call(cards, function (c) { return Math.round(rect(c).top); });
				if (W >= 1024) { check('Tool Vault: the three cards in one row at ' + W + 'px', cards.length === 3 && tops[0] === tops[1] && tops[1] === tops[2], JSON.stringify(tops)); }
				location.hash = '#tq-activity-1';
				later(800, function () {
					check('back on an activity: no item current', !document.querySelector('.tq-ls [aria-current]'));
					var col = q('.tq-work').clientWidth, mainEl = q('.tq-work .tq-a3__main');
					if (mainEl) { check('Activity layout follows the screen column (' + col + 'px): list ' + (col > 950 ? 'beside Predict/Test/Check' : 'as a row on top, the 0.7.1 layout'), getComputedStyle(mainEl).display === (col > 950 ? 'flex' : 'block')); }
					if (W >= 1171) { check('Activity list beside Predict/Test/Check at ' + W + 'px', getComputedStyle(mainEl).display === 'flex'); }
					lines.push('INFO  ' + W + 'px: screen column ' + col + 'px');
					finish();
				});
			});
			return;
		}
		if (S === 'phone') {
			frame();
			var h0 = location.hash;
			var more = q('[data-tq-more]'), list = q('[data-tq-more-list]');
			check('More button and its list', vis(more) && !!list && list.hidden && list.getAttribute('role') === 'menu' && more.getAttribute('aria-expanded') === 'false');
			var save = q('.tq-work .tq-work__savebar');
			var phr = rect(q('.tq-ls-phone'));
			check('sticky save bar visible above the phone bar', vis(save) && rect(save).bottom <= phr.top + 1, JSON.stringify([rect(save).bottom, phr.top]));
			more.focus(); more.click();
			later(400, function () {
				check('More opens the list (aria-expanded true)', !list.hidden && vis(list) && more.getAttribute('aria-expanded') === 'true');
				check('focus moves into the list', list.contains(document.activeElement) && document.activeElement.getAttribute('role') === 'menuitem');
				check('list items are role=menuitem (soon items disabled)', Array.prototype.every.call(list.querySelectorAll('a'), function (a) { return a.getAttribute('role') === 'menuitem'; }) && Array.prototype.every.call(list.querySelectorAll('.tq-nav-soon'), function (n) { return n.getAttribute('aria-disabled') === 'true'; }));
				var lr = rect(list);
				var btns = Array.prototype.filter.call(document.querySelectorAll('.tq-work .tq-work__savebar button, .tq-work .tq-work__savebar a'), vis);
				check('the open list never covers the save bar\'s buttons', btns.length > 0 && btns.every(function (b) { return !overlap(rect(b), lr); }), JSON.stringify(btns.map(function (b) { return [Math.round(rect(b).top), Math.round(rect(b).bottom)]; })) + ' list ' + Math.round(lr.top));
				check('the open list fits on the screen', lr.top >= 0 && lr.bottom <= phr.top + 1, JSON.stringify([lr.top, lr.bottom]));
				document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
				later(300, function () {
					check('Escape closes the list', list.hidden && more.getAttribute('aria-expanded') === 'false');
					check('focus returns to More', document.activeElement === more);
					check('Escape did not close the screen', location.hash === h0 && vis(q('.tq-work')));
					check('save bar back above the phone bar', rect(q('.tq-work .tq-work__savebar')).bottom <= rect(q('.tq-ls-phone')).top + 1);
					more.click();
					later(300, function () {
						document.body.dispatchEvent(new MouseEvent('click', { bubbles: true }));
						later(300, function () {
							check('a click outside closes the list', list.hidden);
							finish();
						});
					});
				});
			});
			return;
		}
		if (S === 'off') {
			check('setting off / Modern: menu button, no "← Dashboard"', vis(q('[data-tq-nav-open]')) || vis(q('.tq-nav')), 'menu');
			check('no app shell (no navy menu, no phone bar, no tq-ws-shell)', !q('.tq-ls') && !document.body.classList.contains('tq-ws-shell'));
			check('no "← Dashboard" and no top-bar "Course lessons"', !q('.tq-tb__dash') && !q('.tq-tb__lessons'));
			check('empty address shows My chapter (no redirect)', !document.documentElement.classList.contains('tq-dash-leaving') && /l8[03]-/.test(location.href));
			return finish();
		}
		check('unknown scenario ' + S, false);
		finish();
	}
	window.addEventListener('load', function () { setTimeout(run, 1500); });
	window.addEventListener('pageshow', function (e) { if (e.persisted) { try { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); } catch (x) { st = {}; } lines = st.lines || lines; check('page came back from the browser cache', true); setTimeout(run, 800); } });
}());
