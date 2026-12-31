/* 0.9.1 staff shell on Tutor's dashboard pages (real Tutor 4.2.5 CSS). Scratch harness, synthetic data.
   ?s=<scenario>&page=<slug>&pro=1&builder=1&store=open|closed */
(function () {
	'use strict';
	var Q = location.search;
	if (/shot/.test(Q)) { return; }
	function arg(k) { var m = new RegExp('[?&]' + k + '=([a-z0-9-]*)').exec(Q); return m ? m[1] : ''; }
	var SC = arg('s'), PAGE = arg('page'), W = window.innerWidth, H = window.innerHeight, WIDE = W >= 1024;
	var lines = [];
	function check(name, ok, info) { lines.push((ok ? 'PASS  ' : 'FAIL  ') + name + (ok || info === undefined ? '' : ' (' + info + ')')); }
	function vis(el) { if (!el) { return false; } var r = el.getBoundingClientRect(); var c = getComputedStyle(el); return r.width > 0 && r.height > 0 && c.visibility !== 'hidden' && c.display !== 'none'; }
	function q(s, root) { return (root || document).querySelector(s); }
	function qa(s, root) { return Array.prototype.slice.call((root || document).querySelectorAll(s)); }
	function txt(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
	function finish() { var n = lines.length, f = lines.filter(function (l) { return /^FAIL/.test(l); }).length; var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = lines.join('\n') + '\n' + (n - f) + ' of ' + n + ' checks passed.'; document.body.appendChild(pre); }
	function key(el, k, shift) { el.dispatchEvent(new KeyboardEvent('keydown', { key: k, shiftKey: !!shift, bubbles: true })); }

	var side = q('.tq-ls--side.tq-ls--teacher'), nav = q('[data-tq-side-nav]'), phone = q('.tq-ls--phone .tq-ls-phone');
	var main = q('.tutor-dashboard-main');

	function frame() {
		check('body classes', document.body.classList.contains('tq-staff-shell') && document.body.classList.contains('tq-staff-page-' + (PAGE || 'home')));
		check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth);
		check('Tutor\'s own sidebar and header are gone', !q('.tutor-dashboard-sidebar:not(.tq-side)') && !q('.tutor-dashboard-header'));
		check('no bell, no avatar menu, no mode switch', !q('.tutor-dashboard-header-right, [x-data*="profileSwitch"], .tutor-notification'));
		var bar = q('.tq-topbar');
		check('slim bar shows the page title and initials', vis(bar) && txt(q('.tq-topbar__title', bar)).length > 0 && /^[A-Z]{1,2}$/.test(txt(q('.tq-topbar__disc', bar))), txt(bar));
		var caps = qa('.tq-ts-cap', side).map(txt).join('|');
		check('groups in order', caps === 'Classroom|Assessment|Communication|Course tools|Account', caps);
		check('Class overview first, a link to the chapter', /tq_view=teacher#tq-teacher$/.test((q('.tq-ts-item-overview a', side) || {}).href || ''));
		check('Activities through the Class overview address', /tq_view=teacher#tq-t-activities$/.test((q('.tq-ts-item-activities a', side) || {}).href || ''));
		check('no Tutor Home, no builders, no withdrawals, no 0.9.0 item', !q('.tq-ts-item-index, .tq-ts-item-create-course, .tq-ts-item-create-bundle, .tq-ts-item-withdraw', side) && !/Thinking Quest/.test(txt(side)));
		var soon = qa('li.tq-nav-soon-item', side);
		check('Soon entries are not links and not in the Tab order', soon.length >= 6 && soon.every(function (li) { return !q('a[href], button', li); }), soon.length);
		check('Switch to learner view in Account', /Switch to learner view/.test(txt(q('.tq-nav-account', side))));
		var th = q('.tq-ts-item-tutor-home a', side), tl = qa('[data-tq-tools] li', side).pop();
		check('Tutor statistics: last in Course tools, opens ?tq_tutor_home=1', !!th && th.parentNode === tl && /[?&]tq_tutor_home=1$/.test(th.getAttribute('href')) && txt(th) === 'Tutor statistics', th && th.getAttribute('href'));
		if (WIDE) {
			check('navy menu shown, phone bar hidden at ' + W + 'px', vis(side) && !vis(phone));
			var sr = side.getBoundingClientRect(), mr = main.getBoundingClientRect();
			check('page starts right of the 220px menu', Math.round(sr.width) === 220 && mr.left >= 219, sr.width + '/' + mr.left);
			check('menu fills the window height', Math.abs(sr.height - H) <= 1, sr.height + '/' + H);
			check('logo pinned above the scrolling menu', q('.tq-ts-logo', side).getBoundingClientRect().bottom <= nav.getBoundingClientRect().top + 1 && getComputedStyle(nav).overflowY === 'auto');
			check('menu font is Nunito-first', /Nunito/.test(getComputedStyle(q('a', nav)).fontFamily));
		} else {
			check('menu hidden, phone bar shown at ' + W + 'px', !vis(side) && vis(phone));
			var labels = qa('.tutor-dashboard-nav-mobile-list > li > a', phone).map(txt).join('|');
			check('phone bar: Class overview, Activities, Discussions, Courses, More', labels === 'Class overview|Activities|Discussions|Courses' && /More/.test(txt(q('[data-tq-more]', phone))), labels);
			var pr = phone.getBoundingClientRect();
			check('phone bar fixed at the bottom', Math.abs(pr.bottom - H) <= 1, pr.bottom + '/' + H);
		}
	}

	function current() {
		var cur = q('a[aria-current="page"]', side);
		if (arg('esc')) {
			check('?tq_tutor_home=1: Tutor\'s Home in the shell, Tutor statistics current', !!cur && cur.parentNode.classList.contains('tq-ts-item-tutor-home') && !!q('[data-mock="stats"]') && q('[data-tq-tools-toggle]').getAttribute('aria-expanded') === 'true', cur && cur.parentNode.className);
			return;
		}
		var tutorKey = { 'my-courses': 'my-courses', 'quiz-attempts': 'quiz-attempts', announcements: 'announcements', discussions: 'discussions', zoom: 'live-classes', assignments: 'assignments', 'mystery-addon': 'mystery-addon' }[PAGE];
		if (!tutorKey) {
			check('no current entry on ' + (PAGE || 'home'), !cur);
			return;
		}
		check('current entry marked: ' + tutorKey, !!cur && cur.parentNode.classList.contains('tq-ts-item-' + tutorKey) && cur.classList.contains('active'), cur && cur.parentNode.className);
		if (!cur) { return; }
		var inTools = !!cur.closest('[data-tq-tools]');
		if (inTools) {
			check('Course tools forced open (current inside)', q('[data-tq-tools-toggle]').getAttribute('aria-expanded') === 'true' && (!WIDE || vis(cur)));
		}
		if (WIDE) {
			var a = cur.getBoundingClientRect(), n = nav.getBoundingClientRect();
			check('current entry scrolled into view inside the menu', a.top >= n.top - 1 && a.bottom <= n.top + nav.clientHeight + 1, [a.top, a.bottom, n.top, nav.clientHeight].join(','));
			check('the page itself did not scroll', window.scrollY === 0, window.scrollY);
		}
	}

	function tools() {
		var btn = q('[data-tq-tools-toggle]'), list = document.getElementById(btn.getAttribute('aria-controls'));
		var stored = arg('store');
		if (q('[data-tq-tools-current]')) {
			check('stored choice ignored while the current item is inside', btn.getAttribute('aria-expanded') === 'true');
			return;
		}
		if (stored === 'closed') {
			check('stored "closed" applied on load', btn.getAttribute('aria-expanded') === 'false' && list.hidden);
		} else {
			check('Course tools open by default on Tutor pages', btn.getAttribute('aria-expanded') === 'true' && !list.hidden);
		}
		if (!WIDE) { return; }
		var was = btn.getAttribute('aria-expanded') === 'true';
		btn.click();
		check('toggle flips aria-expanded and the list', (btn.getAttribute('aria-expanded') === 'true') === !was && list.hidden === was);
		check('choice kept in localStorage (menu preference only)', localStorage.getItem('tq-ts-tools') === (was ? 'closed' : 'open'));
		btn.focus();
		check('toggle is a real button in the Tab order', document.activeElement === btn && btn.tagName === 'BUTTON');
		btn.click();
		var keys = Object.keys(localStorage);
		check('nothing else stored in the browser', keys.length === 1 && keys[0] === 'tq-ts-tools', keys.join(','));
	}

	function scroll() {
		if (!WIDE) { return; }
		var short = H < 900;
		var art = getComputedStyle(q('.tq-ts-side'), '::after').display;
		check('no rocket picture in the teacher menu', art === 'none');
		if (short) {
			check('short window: the menu scrolls inside its panel', nav.scrollHeight > nav.clientHeight, nav.scrollHeight + '/' + nav.clientHeight);
			check('short window: the foot stays visible', vis(q('.tq-ts-foot')) && q('.tq-ts-foot').getBoundingClientRect().bottom <= H + 1);
			var last = qa('a', nav).pop();
			nav.scrollTop = nav.scrollHeight;
			var lr = last.getBoundingClientRect(), nr = nav.getBoundingClientRect();
			check('short window: the last entry (Log out) is reachable', lr.bottom <= nr.top + nav.clientHeight + 1 && /Log out/.test(txt(last)), txt(last));
		}
	}

	function more(then) {
		if (WIDE) { return then(); }
		var btn = q('[data-tq-more]', phone), list = q('[data-tq-more-list]', phone);
		btn.focus();
		btn.click();
		setTimeout(function () {
			check('More opens its list', btn.getAttribute('aria-expanded') === 'true' && vis(list));
			check('focus moves into the list', list.contains(document.activeElement));
			var t = txt(list);
			check('More lists the rest and Account', /My learners/.test(t) && /Announcements/.test(t) && /Quiz Attempts/.test(t) && /Profile/.test(t) && /Log out/.test(t) && /Switch to learner view/.test(t), t.slice(0, 200));
			var lr = list.getBoundingClientRect(), pr = phone.getBoundingClientRect();
			check('More list sits above the bar, inside the window', lr.bottom <= pr.top + 1 && lr.top >= 0 && lr.right <= W + 1, JSON.stringify([lr.top, lr.bottom, pr.top]));
			key(document.activeElement, 'Escape');
			setTimeout(function () {
				check('Escape closes and focus returns to More', list.hidden && document.activeElement === btn);
				btn.click();
				setTimeout(function () {
					document.body.click();
					check('outside click closes', list.hidden && btn.getAttribute('aria-expanded') === 'false');
					then();
				}, 50);
			}, 50);
		}, 80);
	}

	function restyle() {
		var on = document.body.classList.contains('tq-staff-restyle');
		var dark = document.documentElement.getAttribute('data-tutor-theme') === 'dark' || document.documentElement.getAttribute('data-tutor-contrast') === 'high';
		var b = q('.tq-mock-content .tutor-btn-primary');
		var bg = b ? getComputedStyle(b).backgroundColor : '';
		if (arg('builder')) {
			check('builder page: not restyled', !on && bg !== 'rgb(11, 122, 114)', bg);
		} else if (on && !dark) {
			check('restyled through Tutor\'s tokens (primary button teal)', bg === 'rgb(11, 122, 114)', bg);
			check('page font Nunito-first', /Nunito/.test(getComputedStyle(q('.tutor-dashboard-body')).fontFamily));
		} else if (dark) {
			check('dark / high contrast: Tutor\'s own colours kept', bg !== 'rgb(11, 122, 114)', bg);
		}
	}

	function keyboard() {
		if (!WIDE) { return; }
		var links = qa('a, button', side).filter(vis);
		var first = links[0];
		first.focus();
		var st = getComputedStyle(first);
		check('focus ring visible on menu links', st.outlineStyle !== 'none' && parseFloat(st.outlineWidth) >= 2, st.outlineStyle + ' ' + st.outlineWidth);
		check('every visible menu control is focusable', links.every(function (l) { return l.tabIndex >= 0; }));
	}

	function run() {
		frame();
		current();
		tools();
		scroll();
		restyle();
		keyboard();
		more(finish);
	}
	if (SC !== 'staff') { return; }
	if (arg('store') === 'closed') { try { localStorage.clear(); localStorage.setItem('tq-ts-tools', 'closed'); } catch (e) {} if (!/reloaded/.test(Q)) { location.search = Q + '&reloaded=1'; return; } }
	else { try { localStorage.clear(); } catch (e) {} }
	window.addEventListener('load', function () { setTimeout(function () { try { run(); } catch (e) { check('driver error', false, e.message); finish(); } }, 400); });
}());
