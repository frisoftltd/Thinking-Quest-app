// 0.5.1 Teacher dashboard (cards leave the filter, focus, caught up, fresh open) + 0.5.0 checks (scratch only). Writes results into <pre id="tq-results">.
(function () {
	var results = [];
	var M = window.__mock;
	var R = M.rev;
	var W = document.querySelector('.page') ? Math.round(document.querySelector('.page').getBoundingClientRect().width) : window.innerWidth;
	function ok(name, cond, detail) { results.push((cond ? 'PASS  ' : 'FAIL  ') + '[' + W + '] ' + name + (cond ? '' : '  -> ' + detail)); }
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function visible(n) { var r = n && n.getBoundingClientRect(); return !!r && r.width > 0 && r.height > 0 && getComputedStyle(n).visibility !== 'hidden'; }
	function type(node, text) { node.value = text; node.dispatchEvent(new Event('input', { bubbles: true })); }
	function go(hash) { location.replace(hash); return wait(700); }
	function cards() { return $$('.tq-rev__cards > .tq-rev__card'); }
	function chip(f) { return $('[data-tq-rev-filter="' + f + '"]'); }
	function showing() { return ($('.tq-rev__showing') || {}).textContent || ''; }
	function flash(card) { return ($('.tq-rev__flash', card) || {}).textContent || ''; }
	function dialogBtn(label) { return $$('.tq-work__dialog button').filter(function (b) { return b.textContent.trim() === label; })[0]; }
	function finish() {
		var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = results.join('\n') + '\n' + results.filter(function (r) { return r.indexOf('PASS') === 0; }).length + ' of ' + results.length + ' checks passed.';
		document.body.appendChild(pre);
	}
	function noOverflow(name) {
		var s = $('.tq-work');
		ok(name + ': no sideways scrolling', s && s.scrollWidth <= s.clientWidth + 1 && document.documentElement.scrollWidth <= window.innerWidth + 1, s && (s.scrollWidth + ' > ' + s.clientWidth + ' / doc ' + document.documentElement.scrollWidth));
	}
	function taps(name) {
		var small = $$('.tq-work button, .tq-work a, .tq-work select, .tq-work input, .tq-work summary').filter(function (n) {
			var r = n.getBoundingClientRect();
			return r.width > 0 && r.height > 0 && r.height < 43.5 && !n.closest('.tq-work__sr') && n.type !== 'hidden';
		});
		ok(name + ': every control at least 44px tall', !small.length, small.map(function (n) { return (n.className || n.tagName) + '=' + Math.round(n.getBoundingClientRect().height); }).join(', '));
	}
	var run = window.__teacher ? teacherRun : feedbackRun;
	wait(600).then(run).catch(function (e) { ok('no exception', false, e && e.stack); }).then(function () {
		ok('nothing stored in the browser (localStorage, sessionStorage, IndexedDB)', localStorage.length === 0 && sessionStorage.length === 0 && M.idb === 0);
		finish();
	});

	var FSTATE = { waiting: 'submitted', revision: 'revision', verified: 'verified', not_started: 'not_started' };
	function pressed() { var b = $('[data-tq-rev-filter][aria-pressed="true"]'); return b ? b.getAttribute('data-tq-rev-filter') : ''; }
	function current() { var b = $('.tq-rev__item--current'); return b ? b.getAttribute('data-tq-rev-item') : ''; }
	function nameOf(c) { return ($('.tq-rev__name', c) || {}).textContent || ''; }
	function names() { return cards().map(nameOf); }
	function focusedCard() { var a = document.activeElement; return a && a.closest ? a.closest('.tq-rev__card') : null; }
	function choose(key) {
		var b = $('[data-tq-rev-item="' + key + '"]');
		if (visible(b)) { b.click(); } else { var sel = $('#tq-rev-item'); sel.value = key; sel.dispatchEvent(new Event('change', { bubbles: true })); }
	}
	function waitingOrder(key) {
		var rows = R.rows[key];
		return Object.keys(rows).map(function (u) { return rows[u]; }).filter(function (x) { return x.state === 'submitted'; })
			.sort(function (a, b) { return a.submitted_at.localeCompare(b.submitted_at) || a.name.localeCompare(b.name); }).map(function (x) { return x.name; });
	}
	// 0.5.1 rule 5: after every action, no card shown has another status than the selected filter.
	var guardRuns = 0;
	// 0.6.0: the short picker option and the info line under it follow the counts after each decision.
	function pickerCounts(name) {
		var num = function (k) { var m = /\((\d+)\)/.exec(chip(k).textContent); return m ? m[1] : '?'; };
		var sel = $('#tq-rev-item'), o = sel && sel.options[sel.selectedIndex];
		var info = ($('#tq-rev-item-info .tq-rev__select-counts') || {}).textContent || '';
		ok(name + ': picker option and info line show the new counts', !!o && new RegExp('· ' + num('waiting') + ' waiting$').test(o.text) && info.indexOf(num('waiting') + ' waiting · ' + num('verified') + ' verified') === 0, (o && o.text) + ' / ' + info + ' / chips ' + num('waiting') + ',' + num('verified'));
	}
	function guard(where) {
		guardRuns++;
		var f = pressed();
		var bad = cards().filter(function (c) {
			if (c.classList.contains('tq-rev__card--leaving')) { return false; } // Leaving: shown as a message, then removed.
			return f !== 'all' && (c.getAttribute('data-tq-state') !== FSTATE[f] || !c.classList.contains('tq-rev__card--' + FSTATE[f]));
		});
		if (bad.length) { ok('filter guard (' + where + '): only ' + f + ' cards', false, bad.map(function (c) { return nameOf(c) + '=' + c.getAttribute('data-tq-state'); }).join(', ')); }
	}

	function teacherRun() {
		var tab = $('a[data-tq-teacher-tab][href="#tq-teacher"]');
		ok('home: Teacher tab is a link to the dashboard', !!tab);
		tab.click();
		var name0, name1, top1;
		return wait(900).then(function () {
			var scr = $('.tq-work');
			ok('teacher screen opens (.tq-work--teacher)', scr && scr.classList.contains('tq-work--teacher') && /My Students/.test(($('#tq-work-title') || {}).textContent), scr && scr.className);
			var m = $$('.tq-rev__metric strong').map(function (n) { return n.textContent; }).join(',');
			ok('metrics: 25 learners, 31 waiting, 8 verified', m === '25,31,8', m);
			ok('item list: 10 items (3 activities, 7 stages)', $$('[data-tq-rev-item]').length === 10);
			ok('open: first item with work waiting (Activity 1), on Waiting', current() === 'activity-1' && pressed() === 'waiting' && /22 waiting · 1 verified · 1 not started/.test($('.tq-rev__item--current').textContent), current() + ' ' + pressed());
			var items = $$('[data-tq-rev-item]');
			var narrow = $('.tq-rev__layout').getBoundingClientRect().width <= 900;
			ok(narrow ? 'narrow: item select shown, item buttons hidden' : 'wide: item buttons shown, select hidden', narrow ? (visible($('#tq-rev-item')) && !visible(items[0])) : (!visible($('#tq-rev-item')) && visible(items[0])));
			ok('showing 1–20 of 22, 20 cards', /Showing 1–20 of 22/.test(showing()) && cards().length === 20, showing() + ' / ' + cards().length);
			ok('waiting cards: oldest submission first', names().join() === waitingOrder('activity-1').slice(0, 20).join(), names().slice(0, 3) + ' vs ' + waitingOrder('activity-1').slice(0, 3));
			guard('open');
			noOverflow('item view');
			taps('item view');
			// Each filter lists only its own status.
			var seq = Promise.resolve();
			['revision', 'verified', 'not_started', 'all', 'waiting'].forEach(function (f) {
				seq = seq.then(function () { chip(f).click(); return wait(500); }).then(function () {
					var want = f === 'all' ? null : FSTATE[f];
					var states = cards().map(function (c) { return c.getAttribute('data-tq-state'); });
					ok('filter ' + f + ': every card has that status (' + states.length + ' cards)', states.length > 0 && states.every(function (s) { return !want || s === want; }), states.join());
				});
			});
			return seq;
		}).then(function () {
			// 1. Verify the oldest waiting card.
			var c0 = cards()[0], c1 = cards()[1];
			name0 = nameOf(c0); name1 = nameOf(c1);
			type($('textarea', c0), 'Nice work.');
			$('[data-tq-decision="verify"]', c0).click();
			return wait(400);
		}).then(function () {
			var n0 = cards()[0];
			ok('Verify: POST body has decision, comment, lock_version, submission_id', R.lastBody && R.lastBody.decision === 'verify' && R.lastBody.comment === 'Nice work.' && typeof R.lastBody.lock_version === 'number' && R.lastBody.submission_id > 0, JSON.stringify(R.lastBody));
			ok('Verify: confirmation on the card, "… Moved to Verified."', nameOf(n0) === name0 && flash(n0).indexOf('Verified. Review shared with ' + name0 + '.') === 0 && /Moved to Verified\.$/.test(flash(n0)), flash(n0));
			ok('Verify: the leaving card has no buttons (no Reopen, no View learner)', n0.classList.contains('tq-rev__card--leaving') && !$('button', n0) && !$('textarea', n0), n0.innerHTML.slice(0, 200));
			ok('Verify: confirmation read out (live region)', /Moved to Verified/.test(($('.tq-rev__main [role="status"].tq-work__sr') || {}).textContent || ''));
			var a = document.activeElement;
			ok('Verify: focus moves at once to the next waiting card\'s comment box', a && a.tagName === 'TEXTAREA' && focusedCard() && nameOf(focusedCard()) === name1 && focusedCard().getAttribute('data-tq-state') === 'submitted', a && a.tagName + ' in ' + nameOf(focusedCard()));
			ok('Verify: counts at once: Waiting (21), Verified (2), item 21 waiting · 2 verified, tile 30 waiting / 9 verified', /\(21\)/.test(chip('waiting').textContent) && /\(2\)/.test(chip('verified').textContent) && /21 waiting · 2 verified/.test($('.tq-rev__item--current').textContent) && $$('.tq-rev__metric strong').map(function (n) { return n.textContent; }).join() === '25,30,9', chip('waiting').textContent + ' | ' + $('.tq-rev__item--current').textContent + ' | ' + $$('.tq-rev__metric strong').map(function (n) { return n.textContent; }).join());
			ok('Verify: the card is still shown during the confirmation', cards().length === 20);
			var bar = $('.tq-work .tq-topbar');
			var nr = n0.getBoundingClientRect();
			ok('Verify: the confirmation is in sight, below the top bar', nr.top >= (bar ? bar.getBoundingClientRect().bottom : 0) && nr.bottom <= window.innerHeight, Math.round(nr.top) + ' vs bar ' + (bar && Math.round(bar.getBoundingClientRect().bottom)));
			top1 = focusedCard().getBoundingClientRect().top;
			return wait(1300);
		}).then(function () {
			ok('Verify: still shown at about 1.7 s', cards().length === 20 && nameOf(cards()[0]) === name0);
			return wait(1000);
		}).then(function () {
			ok('Verify: after about 2 s the card has left Waiting', names().indexOf(name0) < 0 && cards().length === 19, names().slice(0, 3).join());
			ok('Verify: "Showing 1–19 of 21", pager Page 1 of 2', /Showing 1–19 of 21/.test(showing()) && /Page 1 of 2/.test($('.tq-rev__pager').textContent), showing());
			ok('Verify: focus still on the next card, which did not jump', focusedCard() && nameOf(focusedCard()) === name1 && Math.abs(focusedCard().getBoundingClientRect().top - top1) < 2, nameOf(focusedCard()) + ' ' + top1 + ' -> ' + (focusedCard() && focusedCard().getBoundingClientRect().top));
			guard('after verify');
			chip('verified').click();
			return wait(500);
		}).then(function () {
			ok('Verified filter: the verified learner is there, (2) cards', names().indexOf(name0) >= 0 && cards().length === 2 && /\(2\)/.test(chip('verified').textContent), names().join());
			var vc = cards().filter(function (c) { return nameOf(c) === name0; })[0];
			ok('Verified filter: the teacher\'s comment "Nice work." is shown on the verified card', !!vc && /Nice work\./.test(($('.tq-rev__bubbles', vc) || {}).textContent || '') && /Verified/.test(($('.tq-rev__pill', vc) || {}).textContent || ''), vc ? vc.textContent.slice(0, 300) : 'no card');
			pickerCounts('after Verify');
			guard('verified list');
			chip('waiting').click();
			return wait(500);
		}).then(function () {
			ok('back on Waiting: the verified learner is gone, page full again (20), oldest first', names().indexOf(name0) < 0 && cards().length === 20 && names().join() === waitingOrder('activity-1').slice(0, 20).join(), names().slice(0, 3).join());
			guard('waiting again');
			// 2. Ask to revise: needs a comment, then the card moves to Revise requested.
			var c0 = cards()[0];
			name0 = nameOf(c0); name1 = nameOf(cards()[1]);
			var posts = R.posts;
			$('[data-tq-decision="revise"]', c0).click();
			return wait(300).then(function () {
				ok('Ask to revise needs a comment (nothing sent, card stays)', R.posts === posts && /Write a comment first/.test(flash(c0)) && $('textarea', c0).getAttribute('aria-invalid') === 'true' && !c0.classList.contains('tq-rev__card--leaving'), flash(c0));
				type($('textarea', c0), 'Please add the distance.');
				$('[data-tq-decision="revise"]', c0).click();
				return wait(400);
			});
		}).then(function () {
			var n0 = cards()[0];
			ok('Ask to revise: "… Moved to Revise requested.", focus on the next waiting card', /^Revision requested\. Review shared with/.test(flash(n0)) && /Moved to Revise requested\.$/.test(flash(n0)) && nameOf(focusedCard()) === name1 && document.activeElement.tagName === 'TEXTAREA', flash(n0) + ' / ' + nameOf(focusedCard()));
			ok('Ask to revise: counts Waiting (20), Revise requested (2)', /\(20\)/.test(chip('waiting').textContent) && /\(2\)/.test(chip('revision').textContent), chip('revision').textContent);
			pickerCounts('after Ask to revise');
			return wait(2300);
		}).then(function () {
			ok('Ask to revise: card left Waiting', names().indexOf(name0) < 0, names().slice(0, 3).join());
			guard('after revise');
			chip('revision').click();
			return wait(500);
		}).then(function () {
			ok('Revise requested filter: the learner is there', names().indexOf(name0) >= 0 && cards().length === 2, names().join());
			guard('revision list');
			chip('waiting').click();
			return wait(500);
		}).then(function () {
			// 3. Another teacher verified first (409): message for about 4 s, then the card leaves.
			R.race = true;
			var c0 = cards()[0];
			name0 = nameOf(c0); name1 = nameOf(cards()[1]);
			type($('textarea', c0), 'Looks good');
			$('[data-tq-decision="verify"]', c0).click();
			return wait(400);
		}).then(function () {
			var n0 = cards()[0];
			ok('second teacher: 409 message on the card, focus on the next waiting card', nameOf(n0) === name0 && /can no longer be reviewed/.test(flash(n0)) && n0.classList.contains('tq-rev__card--leaving') && nameOf(focusedCard()) === name1, flash(n0) + ' / ' + nameOf(focusedCard()));
			return wait(2600);
		}).then(function () {
			ok('second teacher: message still shown at about 3 s', nameOf(cards()[0]) === name0);
			return wait(1500);
		}).then(function () {
			ok('second teacher: card left Waiting after about 4 s', names().indexOf(name0) < 0);
			guard('after conflict');
			// 4. A broken server slips a card of another status in: the browser drops it.
			R.leak = true;
			chip('all').click();
			return wait(500).then(function () { chip('waiting').click(); return wait(500); });
		}).then(function () {
			ok('guard: server added a wrong card (' + R.leaked + '), none shown', R.leaked > 0 && cards().every(function (c) { return c.getAttribute('data-tq-state') === 'submitted'; }), cards().map(function (c) { return c.getAttribute('data-tq-state'); }).join());
			chip('verified').click();
			return wait(500);
		}).then(function () {
			ok('guard: Verified filter also drops it', cards().every(function (c) { return c.getAttribute('data-tq-state') === 'verified'; }), cards().map(function (c) { return c.getAttribute('data-tq-state'); }).join());
			R.leak = false;
			chip('waiting').click();
			return wait(500);
		}).then(function () {
			// Unsent comment guard.
			type($('textarea', cards()[3]), 'half written');
			choose('activity-2');
			return wait(300);
		}).then(function () {
			ok('unsent comment: "Leave without sending?" dialog', /has not been sent/.test(($('.tq-work__dialog') || {}).textContent || ''));
			dialogBtn('Stay').click();
			return wait(300);
		}).then(function () {
			ok('Stay keeps the comment and the item', $('textarea', cards()[3]).value === 'half written' && current() === 'activity-1');
			choose('activity-2');
			return wait(300).then(function () { dialogBtn('Leave').click(); return wait(600); });
		}).then(function () {
			ok('Leave: activity 2 shown, focus on its title', current() === 'activity-2' && document.activeElement === $('#tq-rev-item-title') && cards().length === 3);
			chip('verified').click();
			return wait(500);
		}).then(function () {
			// 5. Reopen from Verified: the card moves to Revise requested; focus to the next card.
			var c = cards()[0];
			name0 = nameOf(c); name1 = nameOf(cards()[1]);
			$('.tq-rev__reopen-btn', c).click();
			var posts = R.posts;
			$('[data-tq-decision="reopen"]', c).click();
			return wait(300).then(function () {
				ok('Reopen needs a comment', R.posts === posts && /Write a comment first/.test(flash(c)));
				type($('textarea', c), 'Reopened: check the second answer.');
				$('[data-tq-decision="reopen"]', c).click();
				return wait(400);
			});
		}).then(function () {
			var n0 = cards()[0];
			ok('Reopen: "… Moved to Revise requested.", focus on the next card (its name)', R.lastBody.decision === 'reopen' && /Moved to Revise requested\.$/.test(flash(n0)) && document.activeElement.classList.contains('tq-rev__name') && nameOf(focusedCard()) === name1, flash(n0) + ' / ' + (document.activeElement && document.activeElement.className));
			ok('Reopen: counts Verified (2), Revise requested (1)', /\(2\)/.test(chip('verified').textContent) && /\(1\)/.test(chip('revision').textContent), chip('verified').textContent + ' ' + chip('revision').textContent);
			pickerCounts('after Reopen');
			return wait(2300);
		}).then(function () {
			ok('Reopen: card left Verified, 2 cards', names().indexOf(name0) < 0 && cards().length === 2, names().join());
			guard('after reopen');
			chip('revision').click();
			return wait(500);
		}).then(function () {
			ok('Revise requested: the reopened learner is there', names().indexOf(name0) >= 0 && /Reopened: check/.test(cards()[0].textContent));
			chip('verified').click();
			return wait(400).then(function () { choose('stage-5'); return wait(600); });
		}).then(function () {
			ok('filter kept when changing item (Verified, stage 5 has none)', pressed() === 'verified' && current() === 'stage-5' && /No /.test(($('.tq-rev__empty') || {}).textContent || ''), pressed() + ' ' + (($('.tq-rev__empty') || {}).textContent));
			chip('waiting').click();
			return wait(500);
		}).then(function () {
			var c = cards()[0];
			ok('stage 5 card: two tests with prompts and the test file button', c && $$('.tq-rev__test', c).length === 2 && $('.tq-rev__file', c) && /test-1\.vrblocks/.test(c.textContent));
			// 6. Activity 2 on Waiting: verify all three, then "All caught up".
			choose('activity-2');
			return wait(600);
		}).then(function () {
			ok('activity 2 on Waiting (filter kept): 3 cards, oldest first', pressed() === 'waiting' && cards().length === 3 && names().join() === waitingOrder('activity-2').join(), names().join());
			var seq = Promise.resolve();
			[0, 1, 2].forEach(function (k) {
				seq = seq.then(function () {
					var a = document.activeElement;
					var c = k === 0 ? cards()[0] : focusedCard();
					if (k > 0) { ok('activity 2: focus on waiting card ' + (k + 1) + ' after the previous review', a && a.tagName === 'TEXTAREA' && c && nameOf(c) === waitingOrder('activity-2')[0], a && a.tagName + ' ' + nameOf(c)); }
					$('[data-tq-decision="verify"]', c).click();
					return wait(400);
				});
			});
			return seq;
		}).then(function () {
			ok('last waiting card: confirmation keeps focus while shown', document.activeElement && document.activeElement.classList.contains('tq-rev__flash'), document.activeElement && document.activeElement.className);
			return wait(2400);
		}).then(function () {
			var box = $('.tq-rev__caught');
			var next = $('[data-tq-rev-next]');
			ok('"All caught up on this item" shown, focus on it', box && /All caught up on this item/.test(box.textContent) && document.activeElement === $('.tq-rev__caught-title'), box && box.textContent);
			ok('Next button: "Next: Stage 1 · … · 2 waiting →"', next && next.getAttribute('data-tq-rev-next') === 'stage-1' && /^Next: Stage 1 · .+ · 2 waiting →$/.test(next.textContent), next && next.textContent);
			ok('counts: Waiting (0), item 0 waiting · 5 verified', /\(0\)/.test(chip('waiting').textContent) && /0 waiting · 5 verified/.test($('.tq-rev__item--current').textContent), $('.tq-rev__item--current').textContent);
			noOverflow('caught up');
			taps('caught up');
			return wait(1500);
		}).then(function () {
			ok('never switches item on its own', current() === 'activity-2' && $('.tq-rev__caught'), current());
			$('[data-tq-rev-next]').click();
			return wait(600);
		}).then(function () {
			ok('Next: Stage 1 opens on Waiting, 2 cards, focus on its title', current() === 'stage-1' && pressed() === 'waiting' && cards().length === 2 && document.activeElement === $('#tq-rev-item-title'), current() + ' ' + pressed() + ' ' + cards().length);
			guard('next item');
			choose('stage-3');
			return wait(600);
		}).then(function () {
			var c = cards()[0];
			ok('stage 3 card: castle map and step list', c && $('.tq-rev__map--castle svg', c) && $('.tq-rev__map--castle ol, .tq-rev__map--castle ul', c));
			noOverflow('stage cards');
			taps('stage cards');
			chip('all').click();
			return wait(500);
		}).then(function () {
			// 7. Learner view and "← All items" keep the item and filter.
			$('.tq-rev__open', cards()[0]).click();
			return wait(700);
		}).then(function () {
			ok('learner view: hash, title with the name, two metrics', /#tq-learner-\d+$/.test(location.hash) && $$('.tq-rev__metrics--two .tq-rev__metric').length === 2, location.hash);
			ok('learner view: 3 activity rows + 7 stage rows', $$('.tq-rev__row').length === 10);
			noOverflow('learner view');
			taps('learner view');
			var waitRow = $$('.tq-rev__row--submitted')[0];
			$('.tq-rev__row-btn', waitRow.parentNode).click();
			return wait(500).then(function () { return waitRow; });
		}).then(function (row) {
			var slot = row.parentNode.querySelector('.tq-rev__row-card');
			ok('Review → opens the card inline, focus in its comment box', !slot.hidden && $('.tq-rev__card', slot) && document.activeElement === $('textarea', slot));
			type($('textarea', slot), 'Good plan.');
			$('[data-tq-decision="verify"]', slot).click();
			return wait(2600).then(function () { return row; });
		}).then(function (row) {
			var slot = row.parentNode.querySelector('.tq-rev__row-card');
			ok('learner view: Verify updates the row, card stays (not filtered)', /Verified/.test($('.tq-rev__row-status', row).textContent) && $('.tq-rev__card--verified', slot) && $('.tq-rev__reopen-btn', slot), $('.tq-rev__row-status', row).textContent);
			$('.tq-rev__back button').click();
			return wait(700);
		}).then(function () {
			ok('"← All items" keeps the item and filter (Stage 3, All)', location.hash === '#tq-teacher' && current() === 'stage-3' && pressed() === 'all', current() + ' ' + pressed());
			document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return wait(500);
		}).then(function () {
			ok('Escape closes the dashboard', !$('.tq-work') || !location.hash, location.hash);
			// 8. A fresh open starts again on the first item with waiting work, on Waiting.
			$('a[data-tq-teacher-tab][href="#tq-teacher"]').click();
			return wait(900);
		}).then(function () {
			ok('fresh open: Activity 1 on Waiting (not Stage 3 / All), oldest first', current() === 'activity-1' && pressed() === 'waiting' && names().join() === waitingOrder('activity-1').slice(0, 20).join(), current() + ' ' + pressed());
			guard('fresh open');
			ok('filter guard ran after every action (' + guardRuns + ' times), no wrong card seen', guardRuns >= 10);
		});
	}

	function feedbackRun() {
		ok('learner: no Teacher link', !$('a[href="#tq-teacher"]'));
		return go('#tq-teacher').then(function () {
			ok('learner: #tq-teacher opens nothing and is cleared', !$('.tq-work--teacher') && location.hash !== '#tq-teacher', location.hash);
			ok('learner: no review request sent', R.log.length === 0, R.log.join());
			return go('#tq-activity-1');
		}).then(function () {
			var box = $('.tq-feedback');
			ok('revision: "Your teacher has a suggestion" with the latest comment', box && /Your teacher has a suggestion/.test(box.textContent) && /Please explain why the robot turned right/.test(box.textContent) && /improve your work and submit it again/.test(box.textContent), box && box.textContent);
			var earlier = $('.tq-feedback__earlier');
			ok('revision: earlier comments listed (1), not the latest again', earlier && /\(1\)/.test(earlier.textContent) && /add the distance/.test(earlier.textContent) && !/turned right/.test(earlier.textContent), earlier && earlier.textContent);
			ok('revision: answers editable', $$('.tq-work textarea').some(function (a) { return !a.readOnly && !a.disabled; }));
			ok('no teacher name on the learner side', !/Teacher One|Teacher Two/.test($('.tq-work').textContent));
			noOverflow('feedback revision');
			taps('feedback revision');
			return go('#tq-activity-3');
		}).then(function () {
			var box = $('.tq-feedback');
			ok('verified: "Your teacher reviewed your work!" with the comment', box && /reviewed your work/.test(box.textContent) && /Clear evidence, well done\./.test(box.textContent) && !/submit it again/.test(box.textContent), box && box.textContent);
			ok('verified: no earlier comments block', !$('.tq-feedback__earlier'));
			ok('verified: answers read-only', !$$('.tq-work textarea').some(function (a) { return !a.readOnly && !a.disabled; }));
			noOverflow('feedback verified');
		});
	}
}());
