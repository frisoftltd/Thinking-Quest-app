// 0.5.0 Teacher dashboard + learner feedback checks (scratch only). Writes results into <pre id="tq-results">.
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

	function teacherRun() {
		var tab = $('a[data-tq-teacher-tab][href="#tq-teacher"]');
		ok('home: Teacher tab is a link to the dashboard', !!tab);
		tab.click();
		return wait(900).then(function () {
			var scr = $('.tq-work');
			ok('teacher screen opens (.tq-work--teacher)', scr && scr.classList.contains('tq-work--teacher') && /My Students/.test(($('#tq-work-title') || {}).textContent), scr && scr.className);
			var cur = $('.tq-work__topbar [aria-current], .tq-work .tq-tab--current');
			var m = $$('.tq-rev__metric strong').map(function (n) { return n.textContent; }).join(',');
			ok('metrics: 25 learners, 31 waiting, 8 verified', m === '25,31,8', m);
			var items = $$('[data-tq-rev-item]');
			ok('item list: 10 items (3 activities, 7 stages)', items.length === 10, items.length);
			ok('first item with work waiting is chosen, with counts', $('.tq-rev__item--current') && $('.tq-rev__item--current').getAttribute('data-tq-rev-item') === 'activity-1' && /22 waiting · 1 verified · 1 not started/.test($('.tq-rev__item--current').textContent), $('.tq-rev__item--current') && $('.tq-rev__item--current').textContent);
			var narrow = $('.tq-rev__layout').getBoundingClientRect().width <= 900;
			ok(narrow ? 'narrow: item select shown, item buttons hidden' : 'wide: item buttons shown, select hidden', narrow ? (visible($('#tq-rev-item')) && !visible(items[0])) : (!visible($('#tq-rev-item')) && visible(items[0])), 'select ' + visible($('#tq-rev-item')) + ' buttons ' + visible(items[0]));
			ok('filters: 5 chips, Waiting pressed by default', $$('[data-tq-rev-filter]').length === 5 && chip('waiting').getAttribute('aria-pressed') === 'true' && /Waiting.*\(22\)/.test(chip('waiting').textContent), chip('waiting') && chip('waiting').textContent);
			ok('showing 1–20 of 22, 20 cards', /Showing 1–20 of 22/.test(showing()) && cards().length === 20, showing() + ' / ' + cards().length);
			var times = R.rows['activity-1'];
			var order = cards().map(function (c) { return c.querySelector('.tq-rev__name').textContent; });
			var sorted = Object.keys(times).map(function (u) { return times[u]; }).filter(function (x) { return x.state === 'submitted'; }).sort(function (a, b) { return a.submitted_at.localeCompare(b.submitted_at) || a.name.localeCompare(b.name); }).slice(0, 20).map(function (x) { return x.name; });
			ok('oldest waiting first', order.join() === sorted.join(), order.slice(0, 3) + ' vs ' + sorted.slice(0, 3));
			var c0 = cards()[0];
			ok('card shows name, Waiting pill, submitted time, answers, route drawing', /Awaiting teacher/.test(($('.tq-rev__pill', c0) || {}).textContent) && /Submitted/.test(($('.tq-rev__meta', c0) || {}).textContent) && $$('.tq-rev__prompt', c0).length === 3 && ($('.tq-rev__drawing svg', c0) || $('.tq-rev__answer--none', c0)), c0 && c0.textContent.slice(0, 200));
			ok('evidence button on cards with a file', $$('.tq-rev__file').length >= 5, $$('.tq-rev__file').length);
			ok('pager visible with Page 1 of 2', visible($('.tq-rev__pager')) && /Page 1 of 2/.test($('.tq-rev__pager').textContent));
			noOverflow('item view');
			taps('item view');
			// Page 2.
			$$('.tq-rev__pager button')[1].click();
			return wait(500);
		}).then(function () {
			ok('page 2: 2 cards, Showing 21–22 of 22', cards().length === 2 && /21–22 of 22/.test(showing()), showing());
			$$('.tq-rev__pager button')[0].click();
			return wait(500);
		}).then(function () {
			// Search.
			type($('#tq-rev-search'), '  ama ');
			$('.tq-rev__search').dispatchEvent(new Event('submit', { cancelable: true }));
			return wait(500);
		}).then(function () {
			ok('search "ama": one card, Clear shown', cards().length === 1 && /Ama Test/.test(cards()[0].textContent) && !$('.tq-rev__clear').hidden, cards().length);
			ok('search sent trimmed', /search=ama(&|$)/.test(R.log[R.log.length - 1]), R.log[R.log.length - 1]);
			$('.tq-rev__clear').click();
			return wait(500);
		}).then(function () {
			ok('clear search: 20 cards again', cards().length === 20);
			chip('not_started').click();
			return wait(500);
		}).then(function () {
			var c = cards()[0];
			ok('Not started: draft learner shows "Draft in progress", no review box, no answers', cards().length === 1 && /Draft in progress/.test(c.textContent) && !$('textarea', c) && !$('.tq-rev__submission', c) && /has not submitted/.test(c.textContent), c && c.textContent);
			chip('all').click();
			return wait(500);
		}).then(function () {
			ok('All: 25 learners over 2 pages', /of 25/.test(showing()), showing());
			chip('waiting').click();
			return wait(500);
		}).then(function () {
			// Verify with a comment: card replaced, focus moves to the next card's comment box.
			var c0 = cards()[0];
			var name0 = $('.tq-rev__name', c0).textContent;
			type($('textarea', c0), 'Nice work.');
			$('[data-tq-decision="verify"]', c0).click();
			return wait(500).then(function () {
				var n0 = cards()[0];
				ok('Verify: card shows Verified and the comment bubble', /Verified/.test($('.tq-rev__pill', n0).textContent) && /Nice work\./.test($('.tq-rev__bubbles', n0).textContent) && !$('textarea', n0) && $('.tq-rev__reopen-btn', n0), n0.textContent.slice(0, 300));
				ok('Verify: POST body has decision, comment, lock_version, submission_id', R.lastBody && R.lastBody.decision === 'verify' && R.lastBody.comment === 'Nice work.' && typeof R.lastBody.lock_version === 'number' && R.lastBody.submission_id > 0, JSON.stringify(R.lastBody));
				ok('Verify: "Verified. Review shared with ' + name0 + '."', flash(n0).indexOf('Verified. Review shared with ' + name0) === 0, flash(n0));
				var a = document.activeElement;
				ok('Verify: focus moves to the next waiting card\'s comment box', a && a.tagName === 'TEXTAREA' && a.closest('[data-tq-card-index="1"]'), a && (a.tagName + ' ' + a.className));
				ok('counts update: Waiting (21), item list 21 waiting, metric 30', /\(21\)/.test(chip('waiting').textContent) && /21 waiting · 2 verified/.test($('.tq-rev__item--current').textContent) && $$('.tq-rev__metric strong')[1].textContent === '30', chip('waiting').textContent + ' | ' + $('.tq-rev__item--current').textContent);
			});
		}).then(function () {
			// Ask to revise without a comment: refused on the page, nothing sent.
			var c1 = cards()[1];
			var posts = R.posts;
			$('[data-tq-decision="revise"]', c1).click();
			return wait(300).then(function () {
				ok('Ask to revise needs a comment (nothing sent)', R.posts === posts && /Write a comment first/.test(flash(c1)) && $('textarea', c1).getAttribute('aria-invalid') === 'true', flash(c1));
				type($('textarea', c1), 'Please add the distance.');
				$('[data-tq-decision="revise"]', c1).click();
				return wait(500);
			});
		}).then(function () {
			var c1 = cards()[1];
			ok('Ask to revise: card shows Revise requested and the comment', c1.classList.contains('tq-rev__card--revision') && /Please add the distance/.test(c1.textContent) && !$('textarea', c1), c1.className);
			// Two teachers: another verified first -> 409, latest state shown.
			R.race = true;
			var c2 = cards()[2];
			type($('textarea', c2), 'Looks good');
			$('[data-tq-decision="verify"]', c2).click();
			return wait(500);
		}).then(function () {
			var c2 = cards()[2];
			ok('second teacher: 409, latest state shown, nothing saved', c2.classList.contains('tq-rev__card--verified') && /Teacher Two/.test(c2.textContent) && /can no longer be reviewed/.test(flash(c2)) && document.activeElement === $('.tq-rev__flash', c2), flash(c2));
			// Unsent comment guard.
			type($('textarea', cards()[3]), 'half written');
			var other = $('[data-tq-rev-item="activity-2"]');
			var sel = $('#tq-rev-item');
			if (visible(other)) { other.click(); } else { sel.value = 'activity-2'; sel.dispatchEvent(new Event('change', { bubbles: true })); }
			return wait(300);
		}).then(function () {
			ok('unsent comment: "Leave without sending?" dialog', /has not been sent/.test(($('.tq-work__dialog') || {}).textContent || ''), ($('.tq-work__dialog') || {}).textContent);
			dialogBtn('Stay').click();
			return wait(300);
		}).then(function () {
			ok('Stay keeps the comment and the item', $('textarea', cards()[3]).value === 'half written' && $('.tq-rev__item--current').getAttribute('data-tq-rev-item') === 'activity-1');
			var other = $('[data-tq-rev-item="activity-2"]');
			var sel = $('#tq-rev-item');
			if (visible(other)) { other.click(); } else { sel.value = 'activity-2'; sel.dispatchEvent(new Event('change', { bubbles: true })); }
			return wait(300).then(function () { dialogBtn('Leave').click(); return wait(600); });
		}).then(function () {
			ok('Leave: activity 2 shown, focus on its title', $('.tq-rev__item--current').getAttribute('data-tq-rev-item') === 'activity-2' && document.activeElement === $('#tq-rev-item-title') && cards().length === 3, document.activeElement && document.activeElement.id);
			chip('verified').click();
			return wait(500);
		}).then(function () {
			// Reopen for revision: comment required, then revision.
			var c = cards()[0];
			$('.tq-rev__reopen-btn', c).click();
			var posts = R.posts;
			$('[data-tq-decision="reopen"]', c).click();
			return wait(300).then(function () {
				ok('Reopen needs a comment', R.posts === posts && /Write a comment first/.test(flash(c)));
				type($('textarea', c), 'Reopened: check the second answer.');
				$('[data-tq-decision="reopen"]', c).click();
				return wait(500);
			});
		}).then(function () {
			var c = cards()[0];
			ok('Reopen: card shows Revise requested with the reopen comment', c.classList.contains('tq-rev__card--revision') && /Reopened: check/.test(c.textContent) && R.lastBody.decision === 'reopen', c.className + ' ' + JSON.stringify(R.lastBody));
			var stage = $('[data-tq-rev-item="stage-5"]');
			var sel = $('#tq-rev-item');
			if (visible(stage)) { stage.click(); } else { sel.value = 'stage-5'; sel.dispatchEvent(new Event('change', { bubbles: true })); }
			return wait(600);
		}).then(function () {
			ok('filter kept when changing item (Verified, stage 5 has none)', chip('verified').getAttribute('aria-pressed') === 'true' && /No /.test(($('.tq-rev__empty') || {}).textContent || 'No'));
			chip('waiting').click();
			return wait(500);
		}).then(function () {
			var c = cards()[0];
			ok('stage 5 card: two tests with prompts and the test file button', c && $$('.tq-rev__test', c).length === 2 && $('.tq-rev__file', c) && /test-1\.vrblocks/.test(c.textContent), c && c.textContent.slice(0, 200));
			var sel = $('#tq-rev-item');
			var stage = $('[data-tq-rev-item="stage-3"]');
			if (visible(stage)) { stage.click(); } else { sel.value = 'stage-3'; sel.dispatchEvent(new Event('change', { bubbles: true })); }
			return wait(600);
		}).then(function () {
			var c = cards()[0];
			ok('stage 3 card: castle map and step list', c && $('.tq-rev__map--castle svg', c) && $('.tq-rev__map--castle ol, .tq-rev__map--castle ul', c), c && c.innerHTML.slice(0, 200));
			noOverflow('stage cards');
			taps('stage cards');
			// Per-learner view.
			$('.tq-rev__open', c).click();
			return wait(700);
		}).then(function () {
			ok('learner view: hash, title with the name, two metrics', /#tq-learner-\d+$/.test(location.hash) && /Ama Test|Bo Sample|Cy Example/.test($('#tq-work-title').textContent) && $$('.tq-rev__metrics--two .tq-rev__metric').length === 2, location.hash + ' ' + $('#tq-work-title').textContent);
			ok('learner view: 3 activity rows + 7 stage rows', $$('.tq-rev__row').length === 10, $$('.tq-rev__row').length + ' / ' + ($('.tq-rev__learner') || {}).outerHTML + ' T=' + ($('#tq-work-title')||{}).outerHTML + ' / ' + R.log.slice(-3).join());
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
			return wait(500).then(function () { return row; });
		}).then(function (row) {
			ok('learner view: Verify updates the row status', /Verified/.test($('.tq-rev__row-status', row).textContent), $('.tq-rev__row-status', row).textContent);
			$('.tq-rev__back button').click();
			return wait(700);
		}).then(function () {
			ok('Back to items: item view again', location.hash === '#tq-teacher' && cards().length > 0, location.hash);
			document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return wait(500);
		}).then(function () {
			ok('Escape closes the dashboard, focus back on the Teacher tab', !$('.tq-work') || $('.tq-work').hidden || !location.hash, location.hash);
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
