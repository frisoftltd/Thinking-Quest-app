/* 0.9.3 checks (scratch harness, synthetic data, real Tutor 4.2.5 CSS).
   ?s=notice|demo|courses|restyle|home|off  &page=<slug>  &dark=1  &plain=1 */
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
	function bc(c) { return document.body.classList.contains(c); }
	function focusable(el) { return !!el && el.tabIndex >= 0 && !el.disabled; }
	function ring(el) { el.focus(); var s = getComputedStyle(el); return s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) >= 2; }
	var KIDS = document.documentElement.getAttribute('data-tutor-ui') === 'kids';
	var DARK = document.documentElement.getAttribute('data-tutor-theme') === 'dark';
	var HC = document.documentElement.getAttribute('data-tutor-contrast') === 'high';

	function common() {
		check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth);
	}

	/* The content fills the width next to the menu: right edge = window - padding. */
	function width(sel, pad) {
		var el = q(sel);
		if (!vis(el)) { check('content box ' + sel + ' visible', false); return; }
		var r = el.getBoundingClientRect(), cs = getComputedStyle(el);
		var right = r.right - parseFloat(cs.paddingRight);
		var expect = W - pad;
		check('content right edge = window - ' + pad + 'px at ' + W + 'px', Math.abs(right - expect) <= 2, Math.round(right) + '/' + expect);
		check('no max-width cap on ' + sel, cs.maxWidth === 'none', cs.maxWidth);
	}
	function pad() { return W >= 1280 ? 32 : (W > 700 ? 24 : 16); }

	function notice() {
		common();
		var side = q('.tq-ls--side.tq-ls--teacher'), phone = q('.tq-ls--phone .tq-ls-phone');
		check('staff shell (navy), not a light page', bc('tq-staff-shell') && bc('tq-ws-teacher') && !KIDS);
		if (!PAGE) {
			var n = q('.tq-notice');
			check('notice shown', vis(n), !!n);
			check('notice: not assigned + what happens next', /not assigned to a course/.test(txt(n)) && /What happens next:/.test(txt(n)) && /reload this page/.test(txt(n)), txt(n));
			var cur = q('a[aria-current="page"]', side);
			check('Class overview is current on the notice page', !!cur && cur.parentNode.classList.contains('tq-ts-item-overview'), cur && cur.parentNode.className);
		} else {
			check('no notice on ' + PAGE, !q('.tq-notice'));
		}
		check('no Student demo button for an instructor without a course', !q('.tq-demo-btn, [data-tq-demo]'));
		var off = qa('li.tq-nav-off-item', side);
		var keys = off.map(function (li) { return (/tq-ts-item-([a-z-]+)/.exec(li.className) || [])[1]; });
		check('Activities and My projects disabled', keys.indexOf('activities') >= 0 && keys.indexOf('projects') >= 0, keys.join(','));
		check('Soon items disabled too', keys.indexOf('learners') >= 0 && keys.indexOf('exams') >= 0, keys.join(','));
		check('Class overview not disabled', keys.indexOf('overview') < 0);
		check('disabled items: no link, no button, aria-disabled', off.every(function (li) { return !q('a[href], button', li) && q('[aria-disabled="true"]', li); }));
		check('disabled items are not in the Tab order', off.every(function (li) { return qa('*', li).every(function (e) { return e.tabIndex < 0; }); }));
		var ov = q('.tq-ts-item-overview a', side);
		check('Class overview opens the dashboard (notice page)', !!ov && !/tq_view=teacher/.test(ov.href), ov && ov.href);
		['my-courses', 'announcements', 'profile'].forEach(function (k) {
			var a = q('.tq-ts-item-' + k + ' a[href]', side);
			check(k + ' still a working link', !!a && !q('.tq-ts-item-' + k + '.tq-nav-off-item', side));
		});
		if (WIDE) {
			var d = q('.tq-nav-off', side);
			if (d) { var cs = getComputedStyle(d); check('disabled look: dimmed, not-allowed cursor', parseFloat(cs.opacity) < 1 || cs.cursor === 'not-allowed', cs.opacity + ' ' + cs.cursor); }
			var links = qa('a, button', side).filter(vis);
			check('every visible menu control is focusable', links.every(focusable));
			width('.tutor-dashboard-page', pad());
		} else {
			var labels = qa('.tutor-dashboard-nav-mobile-list > li > a', phone).map(txt).join('|');
			check('phone bar has no disabled entries', !/Activities|My projects/.test(labels) && !qa('.tutor-dashboard-nav-mobile-list > li > .tq-nav-off', phone).length, labels);
			if (!PAGE) {
				var nr = q('.tq-notice').getBoundingClientRect();
				check('notice readable on a phone: inside the window, body text >= 15px', nr.left >= 0 && nr.right <= W && parseFloat(getComputedStyle(q('.tq-notice p')).fontSize) >= 15, Math.round(nr.left) + '/' + Math.round(nr.right) + ' ' + getComputedStyle(q('.tq-notice p')).fontSize);
			}
		}
	}

	function demo() {
		common();
		check('learner chrome (kids) in the demo', KIDS && bc('tq-dash-learner') && bc('tq-dash-demo') && !bc('tq-staff-shell'));
		var bar = q('.tq-topbar'), back = q('.tq-topbar .tq-demo-btn--back'), note = q('[data-tq-demo-note]');
		check('Back to teacher view in the slim bar', vis(back) && /Back to teacher view/.test(txt(back)) && focusable(back), txt(back));
		check('Back to teacher view: 44px tall, focus ring', back.getBoundingClientRect().height >= 44 && ring(back), back.getBoundingClientRect().height);
		check('Back link points at the teacher landing', /\/p\/77\/|tq_view=teacher/.test(back.getAttribute('href') || ''), back.getAttribute('href'));
		check('demo note shown', vis(note) && /Student demo:/.test(txt(note)), txt(note));
		var br = bar.getBoundingClientRect(), nr = note.getBoundingClientRect();
		check('note sits right under the slim bar', nr.top >= br.bottom - 1 && nr.top - br.bottom <= 24, Math.round(br.bottom) + '/' + Math.round(nr.top));
		if (W >= 1024) {
			var lh = parseFloat(getComputedStyle(note).lineHeight) || parseFloat(getComputedStyle(note).fontSize) * 1.5;
			var inner = nr.height - parseFloat(getComputedStyle(note).paddingTop) - parseFloat(getComputedStyle(note).paddingBottom);
			check('note is one line at ' + W + 'px', inner <= lh * 1.3, Math.round(inner) + '/' + Math.round(lh));
		}
		var side = q('.tutor-dashboard-sidebar') || document;
		var hrefs = qa('a[href]', side).map(function (a) { return a.getAttribute('href'); }).filter(function (h) { return /example\.test\/dashboard\//.test(h) && !/#tq-/.test(h); });
		check('Tutor menu links keep ?tq_demo=1', hrefs.length > 0 && hrefs.every(function (h) { return /tq_demo=1/.test(h); }), hrefs.slice(0, 3).join(' '));
		check('no Notes item in the menu', !qa('a', side).some(function (a) { return /^Notes$/.test(txt(a)); }));
		if (PAGE === '' ) {
			check('demo home: the Home panel, no form posts', !!q('.tq-dash--demo') && !q('.tq-dash--demo form[method="post"]'));
		}
		if (PAGE === 'courses') { courses(true); }
		if (PAGE === 'calendar' || PAGE === 'account') { restyle(true); }
	}

	function courses(inDemo) {
		if (!inDemo) { common(); }
		check('Courses: restyle classes', bc('tq-dash-courses') && bc('tq-dash-restyle'));
		var tab = q('.tutor-dashboard-courses-tab');
		check('tab bar hidden (no Wishlist / Quiz Attempts tabs)', !vis(tab) && !qa('.tutor-nav-link').some(function (a) { return vis(a) && /Wishlist|Quiz Attempts/.test(txt(a)); }));
		var cards = qa('.tq-ccard');
		check('cards shown', cards.length > 0 && cards.every(vis), cards.length);
		var list = q('.tutor-dashboard-courses-list');
		var cols = getComputedStyle(list).gridTemplateColumns.split(' ').length;
		var want = W >= 1920 ? 4 : W >= 1280 ? 3 : W >= 768 ? 2 : 1;
		check(want + ' card(s) per row at ' + W + 'px', cols === want, cols);
		if (cards.length >= 2 && want > 1) {
			var a = cards[0].getBoundingClientRect(), b = cards[1].getBoundingClientRect();
			check('first two cards side by side, same height row', Math.abs(a.top - b.top) <= 1, a.top + '/' + b.top);
		}
		cards.forEach(function (c, i) {
			var cov = q('.tq-ccard__cover', c), r = cov.getBoundingClientRect();
			var t = txt(q('.tq-ccard__title', c));
			check('card ' + (i + 1) + ' cover 2:1', Math.abs(r.width / r.height - 2) < 0.03, (r.width / r.height).toFixed(3));
			var img = q('img', cov), ini = q('.tq-ccard__initials', cov);
			if (c.classList.contains('tq-ccard--plain')) { check('card ' + (i + 1) + ' plain navy cover with initials', !img && vis(ini) && /^[A-Z0-9]{1,3}$/.test(txt(ini)), txt(ini)); }
			else { check('card ' + (i + 1) + ' cover picture loaded, decorative', !!img && img.alt === '' && img.complete && img.naturalWidth > 0, img && img.src.slice(-40)); }
			if (c.classList.contains('tq-ccard--castle')) { check('card ' + (i + 1) + ' castle only on a Quest course', /Quest/.test(t), t); }
			if (c.classList.contains('tq-ccard--plain') || c.classList.contains('tq-ccard--img')) { check('card ' + (i + 1) + ' no castle on a non-Quest course', !/castle/.test((img || {}).src || ''), t); }
			var bar = q('[role="progressbar"]', c), n = parseInt(bar.getAttribute('aria-valuenow'), 10);
			var btn = q('.tq-ccard__btn', c);
			check('card ' + (i + 1) + ' button says ' + (n > 0 ? 'Continue' : 'Start'), new RegExp('^' + (n > 0 ? 'Continue' : 'Start') + '\\b').test(txt(btn)) && vis(btn), txt(btn) + ' ' + n);
			check('card ' + (i + 1) + ' button >= 44px, focus ring', btn.getBoundingClientRect().height >= 44 && ring(btn), btn.getBoundingClientRect().height);
			check('card ' + (i + 1) + ' title not clipped', q('.tq-ccard__title', c).scrollWidth <= q('.tq-ccard__title', c).clientWidth + 1);
			if (inDemo) { check('demo card: 0%, opens the demo lesson', n === 0 && /\/p\/77\//.test(btn.getAttribute('href')), n + ' ' + btn.getAttribute('href')); }
		});
		width('.tutor-dashboard-page', pad());
	}

	function restyle(inDemo) {
		if (!inDemo) { common(); }
		var on = KIDS && !DARK && !HC;
		var v = getComputedStyle(document.body).getPropertyValue('--tutor-button-primary').trim().toLowerCase();
		check('restyle tokens ' + (on ? 'applied (light)' : 'not applied (' + (DARK ? 'dark' : 'high contrast') + ')'), on ? v === '#0b7a72' : v !== '#0b7a72', v);
		check('restyle class present', bc('tq-dash-restyle'));
		if (on) { check('body font Nunito-first', /^"?Nunito/.test(getComputedStyle(document.body).getPropertyValue('--tutor-font-family-body').trim())); }
		width('.tutor-dashboard-page', pad());
	}

	function home() {
		common();
		var hero = q('.tq-dash-hero'), art = q('.tq-dash-hero__art'), text = q('.tq-dash-hero__text');
		if (!hero) { check('hero present', false); return; }
		var img = q('img', art), ar = art.getBoundingClientRect(), ir = img.getBoundingClientRect(), hr = hero.getBoundingClientRect(), tr = text.getBoundingClientRect();
		check('hero picture loaded', img.complete && img.naturalWidth > 0, img.currentSrc.slice(-40));
		if (W >= 1600) {
			check('picture box 3:1 at ' + W + 'px', Math.abs(ar.width / ar.height - 3) < 0.02, (ar.width / ar.height).toFixed(3) + ' ' + Math.round(ar.width) + 'x' + Math.round(ar.height));
			check('image fills its box, no crop (3:1 picture in a 3:1 box)', Math.abs(ir.width - ar.width) <= 1 && Math.abs(ir.height - ar.height) <= 1 && Math.abs(img.naturalWidth / img.naturalHeight - ir.width / ir.height) < 0.02, Math.round(ir.width) + 'x' + Math.round(ir.height) + ' nat ' + img.naturalWidth + 'x' + img.naturalHeight);
			check('picture at the bottom right, inside the hero', Math.abs(ar.right - hr.right) <= 1 && Math.abs(ar.bottom - hr.bottom) <= 1 && ar.height <= hr.height + 1, Math.round(ar.right) + '/' + Math.round(hr.right) + ' ' + Math.round(ar.bottom) + '/' + Math.round(hr.bottom));
			var kids = qa('*', text).filter(vis), maxr = Math.max.apply(null, [tr.right].concat(kids.map(function (e) { return e.getBoundingClientRect().right; })));
			check('text never overlaps the picture', maxr <= ar.left + 1, Math.round(maxr) + ' vs art ' + Math.round(ar.left));
		}
		width('.tutor-dashboard-page', pad());
		var bar = q('.tq-topbar__inner');
		if (bar) { var cs = getComputedStyle(bar); check('slim bar uncapped', cs.maxWidth === 'none', cs.maxWidth); }
	}

	function off() {
		common();
		check('setting off: no 0.9.3 classes or cards', !bc('tq-dash-restyle') && !bc('tq-dash-courses') && !q('.tq-ccard') && !KIDS);
		check('setting off: no plugin stylesheet, Tutor tabs in the markup', !q('#tq-dashboard-css'));
	}

	function run() {
		if (SC === 'notice') { notice(); }
		else if (SC === 'demo') { demo(); }
		else if (SC === 'courses') { courses(false); }
		else if (SC === 'restyle') { restyle(false); }
		else if (SC === 'home') { home(); }
		else if (SC === 'off') { off(); }
		var errs = window.__tqErrors || [];
		check('no script errors', errs.length === 0, errs.join(' | '));
		finish();
	}
	window.__tqErrors = [];
	window.addEventListener('error', function (e) { window.__tqErrors.push(e.message); });
	function prescroll(done) { var cs = qa('.tq-ccard'), i = 0; (function step() { if (i < cs.length) { cs[i++].scrollIntoView(); setTimeout(step, 120); return; } window.scrollTo(0, 0); setTimeout(done, cs.length ? 500 : 0); }()); }
	window.addEventListener('load', function () { setTimeout(function () { prescroll(function () { try { run(); } catch (e) { check('driver error', false, e.message + ' ' + (e.stack || '').split('\n')[1]); finish(); } }); }, 400); });
}());
