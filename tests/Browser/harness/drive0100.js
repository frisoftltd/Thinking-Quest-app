/* 0.10.0 checks (scratch harness, synthetic data only).
   ?s=learner|teacher|home  &live=open|later|empty */
(function () {
	'use strict';
	var Q = location.search;
	if (/shot/.test(Q)) { return; }
	function arg(k) { var m = new RegExp('[?&]' + k + '=([a-z0-9-]*)').exec(Q); return m ? m[1] : ''; }
	var SC = arg('s'), LIVE = arg('live') || 'open', W = window.innerWidth;
	var lines = [];
	function check(name, ok, info) { lines.push((ok ? 'PASS  ' : 'FAIL  ') + name + (ok || info === undefined ? '' : ' (' + info + ')')); }
	function vis(el) { if (!el) { return false; } var r = el.getBoundingClientRect(); var c = getComputedStyle(el); return r.width > 0 && r.height > 0 && c.visibility !== 'hidden' && c.display !== 'none'; }
	function q(s, root) { return (root || document).querySelector(s); }
	function qa(s, root) { return Array.prototype.slice.call((root || document).querySelectorAll(s)); }
	function txt(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
	function inside(el) { var r = el.getBoundingClientRect(); return r.left >= -1 && r.right <= W + 1; }
	function finish() { var n = lines.length, f = lines.filter(function (l) { return /^FAIL/.test(l); }).length; var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = lines.join('\n') + '\n' + (n - f) + ' of ' + n + ' checks passed.'; document.body.appendChild(pre); }
	function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function until(fn, ms) {
		var end = Date.now() + (ms || 8000);
		return new Promise(function (resolve) {
			(function loop() { var v; try { v = fn(); } catch (e) { v = null; } if (v || Date.now() > end) { resolve(v); return; } setTimeout(loop, 60); }());
		});
	}
	function click(el) { el.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true })); }
	function setVal(el, v) { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }
	function noScroll() { check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth); }

	/* The bell: in the bar, count, panel inside the window, list, Show more, Esc closes and returns focus. */
	function bell(expectMore) {
		// The lesson shell bar is copied over the open screen (by design): use the bell on top.
		function onTop(r) { var x = q('[data-tq-bell-btn]', r); if (!vis(x)) { return false; } var bb = x.getBoundingClientRect(); var hit = document.elementFromPoint(bb.left + bb.width / 2, bb.top + bb.height / 2); return !!hit && r.contains(hit); }
		var tops = qa('[data-tq-bell]').filter(onTop);
		var root = tops[0] || q('[data-tq-bell]');
		var btn = q('[data-tq-bell-btn]', root);
		check('bell: one bell on top (copies under the screen covered)', tops.length === 1, tops.length + ' of ' + qa('[data-tq-bell]').length);
		check('bell: button visible', vis(btn));
		if (!vis(btn)) { return Promise.resolve(); }
		check('bell: inside the window', inside(btn));
		check('bell: unread count 3 shown', txt(q('[data-tq-bell-count]', root)) === '3' && vis(q('[data-tq-bell-count]', root)), txt(q('[data-tq-bell-count]', root)));
		check('bell: label names the count', /3/.test(btn.getAttribute('aria-label') || ''), btn.getAttribute('aria-label'));
		check('bell: closed, aria-expanded false', btn.getAttribute('aria-expanded') === 'false' && q('[data-tq-bell-panel]', root).hasAttribute('hidden'));
		var b = btn.getBoundingClientRect();
		check('bell: tap target at least 40px', b.width >= 40 && b.height >= 40, Math.round(b.width) + 'x' + Math.round(b.height));
		click(btn);
		return until(function () { return qa('[data-tq-bell-list] > li', root).length >= 20; }).then(function () {
			var panel = q('[data-tq-bell-panel]', root);
			check('bell: open, aria-expanded true', btn.getAttribute('aria-expanded') === 'true' && !panel.hasAttribute('hidden'));
			check('bell: panel visible', vis(panel));
			var r = panel.getBoundingClientRect();
			check('bell: panel inside the window', r.left >= -1 && r.right <= W + 1, Math.round(r.left) + '..' + Math.round(r.right));
			check('bell: panel not taller than the window', r.bottom <= window.innerHeight + 1 || getComputedStyle(panel).overflowY !== 'visible', Math.round(r.bottom));
			var items = qa('[data-tq-bell-list] > li', root);
			check('bell: first page shows 20', items.length === 20, items.length);
			check('bell: unread items marked', qa('[data-tq-bell-list] .is-unread, [data-tq-bell-list] [data-unread]', root).length >= 1 || /New/.test(txt(q('[data-tq-bell-list]', root))));
			var more = q('[data-tq-bell-more]', root);
			check('bell: Show more ' + (expectMore ? 'shown' : 'hidden'), expectMore ? vis(more) : !vis(more));
			noScroll();
			if (expectMore && vis(more)) {
				click(more);
				return until(function () { return qa('[data-tq-bell-list] > li', root).length === 23; }).then(function () {
					check('bell: Show more adds the rest', qa('[data-tq-bell-list] > li', root).length === 23, qa('[data-tq-bell-list] > li', root).length);
				});
			}
		}).then(function () {
			var all = q('[data-tq-bell-all]', root);
			click(all);
			return until(function () { return !vis(q('[data-tq-bell-count]', root)); }).then(function () {
				check('bell: Mark all as read hides the count', !vis(q('[data-tq-bell-count]', root)));
			});
		}).then(function () {
			document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return sleep(80).then(function () {
				check('bell: Esc closes', q('[data-tq-bell-panel]', root).hasAttribute('hidden') && btn.getAttribute('aria-expanded') === 'false');
				check('bell: focus back on the bell', document.activeElement === btn, document.activeElement && document.activeElement.className);
			});
		});
	}

	function openHash(h, sel) {
		return until(function () { return q('.tq-work') && !q('.tq-work[aria-busy="true"]'); }, 10000).then(function () {
			location.hash = h;
			return until(function () { return q(sel); }, 8000);
		});
	}

	function learner() {
		return openHash('#tq-live', '.tq-live--learner .tq-live__next, .tq-live--learner .tq-live__empty').then(function () {
			var wrap = q('.tq-live--learner');
			check('learner: Live classes screen shown', vis(wrap));
			check('learner: title', txt(q('#tq-work-title')) === 'Live classes', txt(q('#tq-work-title')));
			check('learner: menu has Live Classes to #tq-live', qa('a[href$="#tq-live"]').length >= 1);
			var next = q('.tq-live__next');
			check('learner: next class card visible', vis(next));
			var join = next && q('[data-tq-live-join]', next);
			if (LIVE === 'later') {
				check('learner: Join not open yet (not a link)', join && join.classList.contains('is-off') && !join.getAttribute('href') && join.getAttribute('aria-disabled') === 'true');
				check('learner: says Opens at HH:MM', /^Opens at \d\d:\d\d$/.test(txt(join)), txt(join));
			} else {
				check('learner: Join is a link', join && !join.classList.contains('is-off') && join.getAttribute('href') === 'https://meet.google.com/abc-defg-hij');
				check('learner: Join opens a new tab safely', join && join.target === '_blank' && join.rel === 'noopener');
				check('learner: Join text', /Join the class/.test(txt(join)), txt(join));
				var jr = join.getBoundingClientRect();
				check('learner: Join at least 44px tall', jr.height >= 44, Math.round(jr.height));
			}
			check('learner: cancelled class shows Cancelled, no link', /Cancelled/.test(txt(wrap)) && qa('.tq-live__list a[href]', wrap).every(function (a) { return /meet\.google\.com/.test(a.href); }));
			check('learner: no edit or cancel buttons', !q('[data-tq-live-edit], [data-tq-live-cancel], [data-tq-live-plan]', wrap));
			check('learner: past classes listed', /Past classes \(1\)/.test(txt(wrap)), txt(q('.tq-live__past')));
			check('learner: note shown', /Bring your robot map/.test(txt(wrap)));
			check('learner: content inside the window', qa('.tq-live__next, .tq-live__row', wrap).every(inside));
			noScroll();
			return bell(true);
		});
	}

	function teacher() {
		return openHash('#tq-t-live', '.tq-live--teacher [data-tq-live-plan]').then(function () {
			var wrap = q('.tq-live--teacher');
			check('teacher: screen shown', vis(wrap));
			check('teacher: menu item to #tq-t-live', qa('a[href$="#tq-t-live"]').length >= 1);
			check('teacher: mirror note shown', /not in Tutor.s Google Meet page/.test(txt(wrap)), txt(wrap).slice(0, 80));
			var first = q('.tq-live__next', wrap);
			var j = first && q('[data-tq-live-join]', first);
			check('teacher: Join is not a link for the teacher', j && !j.getAttribute('href'));
			check('teacher: Edit and Cancel class on planned classes', qa('[data-tq-live-edit]', wrap).length >= 2 && qa('[data-tq-live-cancel]', wrap).length >= 2);
			check('teacher: course select lists mapped courses', qa('#tq-live-course option').length === 2, qa('#tq-live-course option').length);
			click(q('[data-tq-live-plan]'));
			return until(function () { return q('.tq-live__form'); });
		}).then(function () {
			var f = q('.tq-live__form');
			check('teacher: form opens', vis(f));
			check('teacher: default title', q('#tq-live-f-title').value === 'Live class: I Can Control a Robot', q('#tq-live-f-title').value);
			check('teacher: time zone hint', /Africa\/Kigali/.test(txt(f)));
			check('teacher: length choices 30/45/60/90/other', qa('#tq-live-f-length option').length === 5, qa('#tq-live-f-length option').length);
			check('teacher: fields inside the window', qa('.tq-live__input', f).every(inside));
			var labels = qa('.tq-live__input', f).every(function (i) { return (i.id && q('label[for="' + i.id + '"]')) || (i.getAttribute('aria-label') || '').trim() !== ''; }); // label or aria-label
			check('teacher: every field has a label', labels);
			noScroll();
			var d = new Date(Date.now() + 86400000);
			setVal(q('#tq-live-f-date'), d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2));
			setVal(q('#tq-live-f-time'), '17:00');
			setVal(q('#tq-live-f-meet'), 'https://zoom.us/j/123');
			click(q('.tq-live__btn--main', f));
			return sleep(150);
		}).then(function () {
			var meet = q('#tq-live-f-meet');
			check('teacher: wrong link refused with a message', /Google Meet link/.test(txt(q('.tq-live__form'))) && meet.getAttribute('aria-invalid') === 'true');
			check('teacher: focus moves to the link field', document.activeElement === meet, document.activeElement && document.activeElement.id);
			check('teacher: nothing sent for a wrong link', !window.__live.log.some(function (l) { return /^POST courses/.test(l); }));
			setVal(meet, 'https://meet.google.com/xyz-abcd-efg');
			click(q('.tq-live__form .tq-live__btn--main'));
			return until(function () { return q('.tq-live__done'); });
		}).then(function () {
			check('teacher: planned, learners told message', /The live class is planned/.test(txt(q('.tq-live__done'))));
			check('teacher: POST sent once', window.__live.log.filter(function (l) { return /^POST courses\/5\/sessions/.test(l); }).length === 1);
			check('teacher: form closed', !q('.tq-live__form'));
			var cancel = q('.tq-live--teacher [data-tq-live-cancel]');
			click(cancel);
			return until(function () { return q('[data-tq-live-yes]'); });
		}).then(function () {
			var yes = q('[data-tq-live-yes]');
			check('teacher: confirm asks first', vis(yes) && /Cancel this live class\?/.test(txt(q('.tq-live__confirm'))));
			check('teacher: focus on Yes, cancel it', document.activeElement === yes);
			check('teacher: nothing cancelled yet', !window.__live.log.some(function (l) { return /cancel$/.test(l); }));
			click(yes);
			return until(function () { return q('.tq-live__done'); });
		}).then(function () {
			check('teacher: cancelled message', /cancelled/.test(txt(q('.tq-live__done'))));
			check('teacher: cancel sent once', window.__live.log.filter(function (l) { return /cancel$/.test(l); }).length === 1);
			click(q('.tq-live--teacher [data-tq-live-edit]'));
			return until(function () { return q('.tq-live__form'); });
		}).then(function () {
			check('teacher: edit form prefilled', /^https:\/\/meet\.google\.com\//.test(q('#tq-live-f-meet').value) && q('#tq-live-f-date').value !== '');
			check('teacher: edit says Save changes', /Save changes/.test(txt(q('.tq-live__form'))));
			noScroll();
			return bell(true);
		});
	}

	function home() {
		var card = q('.tq-dash-card--live');
		check('home: Next class card visible', vis(card));
		if (!card) { return Promise.resolve(); }
		check('home: card title', /Next class/.test(txt(q('.tq-dash-card__title', card))), txt(q('.tq-dash-card__title', card)));
		check('home: card inside the window', inside(card));
		check('home: card is the first card of its column', !card.previousElementSibling || !card.previousElementSibling.classList.contains('tq-dash-card'));
		var j = q('[data-tq-join]', card);
		return sleep(200).then(function () {
			if (LIVE === 'later') {
				check('home: Join not open yet', j && !j.getAttribute('href') && /Opens at \d\d:\d\d/.test(txt(j)), txt(j));
			} else {
				check('home: Join is a link to Meet', j && j.getAttribute('href') === 'https://meet.google.com/abc-defg-hij' && j.target === '_blank' && j.rel === 'noopener');
			}
			var all = qa('a', card).filter(function (a) { return /All live classes/.test(txt(a)); })[0];
			check('home: All live classes link to #tq-live', all && /#tq-live$/.test(all.getAttribute('href')), all && all.getAttribute('href'));
			noScroll();
			return bell(true);
		});
	}

	window.addEventListener('load', function () {
		setTimeout(function () {
			(SC === 'learner' ? learner() : SC === 'teacher' ? teacher() : home()).then(finish, function (e) { check('driver error', false, String(e && e.message)); finish(); });
		}, 300);
	});
}());
