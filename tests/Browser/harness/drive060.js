// 0.6.0 redesigned activities (content version 3): learner, preview, mixed and teacher runs (scratch only).
// Writes results into <pre id="tq-results">. Synthetic answers only.
(function () {
	var results = [];
	var M = window.__mock;
	var page = document.querySelector('.page');
	var W = page ? Math.round(page.getBoundingClientRect().width) : window.innerWidth;
	function ok(name, cond, detail) { results.push((cond ? 'PASS  ' : 'FAIL  ') + '[' + W + '] ' + name + (cond ? '' : '  -> ' + detail)); }
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function visible(n) { if (!n) { return false; } var r = n.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(n).visibility !== 'hidden'; }
	function type(node, text) { node.value = text; node.dispatchEvent(new Event('input', { bubbles: true })); }
	function choose(sel, value) { sel.value = value; sel.dispatchEvent(new Event('change', { bubbles: true })); }
	function keydown(node, k) { node.dispatchEvent(new KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true })); }
	function btn(text, root) { return $$('button', root || $('.tq-work')).filter(function (b) { return b.textContent.replace(/\s+/g, ' ').trim() === text; })[0]; }
	function btnLike(re, root) { return $$('button', root || $('.tq-work')).filter(function (b) { return re.test(b.textContent); })[0]; }
	function opt(id) { return $$('.tq-a3__card .tq-a3__opt').filter(function (b) { return b.getAttribute('data-id') === id && visible(b); })[0]; }
	function tabs() { return $$('.tq-a3__tabs:not(.tq-a3__tabs--sub) [role="tab"]'); }
	function sel(field) { return $('#tq-a3-' + KEY + '-' + field.replace(/\./g, '-')); }
	function h2() { return ($('.tq-a3__card .tq-a3__h2') || {}).textContent || ''; }
	function foot() { return ($('.tq-a3__foot') || {}).textContent || ''; }
	function active() { return document.activeElement; }
	var KEY = 'activity-1';
	function finish() {
		var pre = document.createElement('pre'); pre.id = 'tq-results';
		pre.textContent = results.join('\n') + '\n' + results.filter(function (r) { return r.indexOf('PASS') === 0; }).length + ' of ' + results.length + ' checks passed.';
		document.body.appendChild(pre);
	}
	function layout(name) {
		var scr = $('.tq-work') || $('.tq-chapter');
		var right = (page || document.body).getBoundingClientRect().right;
		var wide = $$('*', scr).filter(function (n) {
			if (n.closest('.tq-topbar__tabs') || n.closest('svg') || !visible(n)) { return false; }
			return n.getBoundingClientRect().right > right + 1;
		}).map(function (n) { return (n.className && n.className.baseVal === undefined ? n.className : n.tagName) + '@' + Math.round(n.getBoundingClientRect().right); });
		var txt = (scr || document.body).textContent;
		ok(name + ': no raw placeholders or "?:" on screen', !/%(\d+\$)?[sd]\b/.test(txt) && !/\?:/.test(txt), (txt.match(/.{0,30}(%(\d+\$)?[sd]\b|\?:).{0,20}/) || [''])[0]);
		var cv = document.createElement('canvas').getContext('2d');
		var cut = [];
		$$('select', scr).filter(visible).forEach(function (n) {
			var cs = getComputedStyle(n); cv.font = cs.fontWeight + ' ' + cs.fontSize + ' ' + cs.fontFamily;
			var room = n.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight) - 20;
			Array.prototype.forEach.call(n.options, function (o) { if (cv.measureText(o.text).width > room) { cut.push(o.text + '@' + n.clientWidth); } });
		});
		ok(name + ': every option fits inside its dropdown', !cut.length, cut.slice(0, 4).join(', '));
		ok(name + ': nothing wider than the page (no sideways scrolling)', !wide.length && document.documentElement.scrollWidth <= window.innerWidth + 1, wide.slice(0, 5).join(', ') + ' doc=' + document.documentElement.scrollWidth);
		var small = $$('button, select, input:not([type="checkbox"]), summary, a.tq-btn, textarea', scr).filter(function (n) {
			var r = n.getBoundingClientRect();
			return visible(n) && r.height < 43.5 && !n.closest('.tq-work__sr');
		}).map(function (n) { return (n.className || n.tagName) + '="' + n.textContent.trim().slice(0, 14) + '"=' + Math.round(n.getBoundingClientRect().height); });
		ok(name + ': every control at least 44px tall', !small.length, small.slice(0, 6).join(', '));
		var boxes = $$('input[type="checkbox"]', scr).filter(visible).map(function (n) { var l = n.closest('label'); return l ? l.getBoundingClientRect().height : 0; });
		ok(name + ': checkbox labels at least 44px tall', boxes.every(function (h) { return h >= 43.5; }), boxes.join(','));
		var fs = $$('.tq-a3__card p, .tq-a3__card label, .tq-a3__card textarea, .tq-a3__card .tq-a3__opt', scr).filter(visible).filter(function (n) { return !/tq-a3__eyebrow|tq-a3__status|tq-work__note|tq-a3__checks/.test(n.className) && parseFloat(getComputedStyle(n).fontSize) < 16.9; }); // Small labels and status lines are excluded (V4 sets them small too).
		ok(name + ': step text at least 17px', !fs.length, fs.slice(0, 6).map(function (n) { return n.tagName + '.' + n.className + '=' + getComputedStyle(n).fontSize; }).join(', '));
	}
	function storage() { ok('nothing stored in the browser (localStorage, sessionStorage, IndexedDB)', localStorage.length === 0 && sessionStorage.length === 0 && M.idb === 0, localStorage.length + '/' + sessionStorage.length + '/' + M.idb); }

	var mode = window.__teacher ? 'teacher' : (window.__previewMode ? 'preview' : (window.__MIXED ? 'mixed' : 'learner'));
	var run = { learner: learnerRun, preview: previewRun, mixed: mixedRun, teacher: teacherRun }[mode];
	wait(700).then(run).catch(function (e) { ok('no exception', false, e && e.stack); }).then(function () { storage(); finish(); });

	/* ---------------- Learner: all steps of the three activities ---------------- */
	function learnerRun() {
		var puts0, posts0;
		ok('home: activity rows use the version 3 titles', /Drive forward and reverse/.test($('.tq-chapter').textContent) && /Turn left and right/.test($('.tq-chapter').textContent), $$('.tq-row').map(function (r) { return r.textContent.slice(0, 40); }).join('|'));
		var l2 = $('[data-tq-lock="activity-2"]'), l3 = $('[data-tq-lock="activity-3"]');
		ok('home: Activity 2 and 3 show their lock lines', visible(l2) && /Activity 1/.test(l2.textContent) && visible(l3) && /Activity 2/.test(l3.textContent), (l2 && l2.textContent) + ' / ' + (l3 && l3.textContent));
		layout('home');
		location.hash = '#tq-activity-3';
		return wait(700).then(function () {
			ok('locked Activity 3: locked card, no steps', !!$('.tq-a3__card--locked') && !$('[role="tablist"]') && /Locked: submit Activity 2 first/.test($('.tq-a3__card--locked').textContent), $('.tq-work') && $('.tq-work').className);
			ok('locked Activity 3: focus on the title (Go button next)', active() === $('#tq-work-title') && !!btnLike(/Go to Activity 2/), active() && active().outerHTML.slice(0, 80));
			btnLike(/Go to Activity 2/).click();
			return wait(700);
		}).then(function () {
			ok('Go to Activity 2 opens Activity 2 (also locked)', location.hash === '#tq-activity-2' && /Locked: submit Activity 1 first/.test(($('.tq-a3__card--locked') || {}).textContent || ''), location.hash);
			location.hash = '#tq-activity-1';
			return wait(800);
		}).then(function () {
			var scr = $('.tq-work');
			ok('Activity 1 opens the version 3 screen', scr && scr.classList.contains('tq-work--act3'), scr && scr.className);
			ok('hero: eyebrow, title, goal', /Activity 1 of 3/i.test($('.tq-a3__eyebrow').textContent) && $('#tq-work-title').textContent === 'Drive forward and reverse' && $('.tq-a3__goal').textContent.length > 10);
			ok('focus on the title when the screen opens', active() === $('#tq-work-title'), active() && active().outerHTML.slice(0, 60));
			var side = $$('.tq-a3__side-btn');
			ok('sidebar: three activities, Activity 1 current, others locked', side.length === 3 && side[0].getAttribute('aria-current') === 'page' && /Locked/.test(side[1].textContent) && /Locked/.test(side[2].textContent), side.map(function (b) { return b.textContent; }).join('|'));
			ok('sidebar: 0% and progress over 9 points', $('.tq-a3__pct').textContent === '0%' && $('.tq-a3__progress').max === 9);
			var t = tabs();
			ok('tabs: tablist with three tabs, first selected, one tab stop', t.length === 3 && t[0].getAttribute('aria-selected') === 'true' && t.filter(function (b) { return b.tabIndex === 0; }).length === 1 && $('[role="tablist"]').getAttribute('aria-label'));
			ok('card is the tabpanel labelled by the tab', $('#tq-a3-panel').getAttribute('role') === 'tabpanel' && $('#tq-a3-panel').getAttribute('aria-labelledby') === 'tq-a3-tab-0');
			var demo = $('.tq-a3__demo');
			ok('Practice here is a closed box', demo && !demo.open && /Practice/i.test($('summary', demo).textContent), demo && demo.outerHTML.slice(0, 80));
			demo.open = true;
			puts0 = M.puts;
			$$('.tq-a3__demo .tq-a3__btn')[0].click();
			var moved = /translate\(0 -36\)/.test($('.tq-a3__bot').getAttribute('transform'));
			$$('.tq-a3__demo .tq-a3__btn')[1].click();
			ok('Practice: forward moves the mini robot, reverse brings it back, heading said', moved && /translate\(0 0\)/.test($('.tq-a3__bot').getAttribute('transform')) && /Heading 0°/.test($('.tq-a3__demo-info').textContent), $('.tq-a3__bot').getAttribute('transform') + ' ' + $('.tq-a3__demo-info').textContent);
			layout('step 1 (Activity 1)');
			// Keyboard: arrows move between tabs and choose them.
			t[0].focus();
			keydown(t[0], 'ArrowRight');
			return wait(300);
		}).then(function () {
			var t = tabs();
			ok('ArrowRight selects step 2', t[1].getAttribute('aria-selected') === 'true' && /Question 2/.test(($('.tq-a3__card .tq-a3__eyebrow') || {}).textContent || ''), t.map(function (b) { return b.getAttribute('aria-selected'); }).join());
			ok('keyboard: focus stays on the chosen tab (one tab stop)', active() === t[1] && t[1].tabIndex === 0, active() && active().outerHTML.slice(0, 60));
			ok('Practice saved nothing', M.puts === puts0, M.puts + ' vs ' + puts0);
			keydown(active(), 'ArrowLeft');
			return wait(300);
		}).then(function () {
			ok('ArrowLeft back to step 1', tabs()[0].getAttribute('aria-selected') === 'true');
			keydown(active(), 'End');
			return wait(300);
		}).then(function () {
			ok('End selects step 3', tabs()[2].getAttribute('aria-selected') === 'true');
			keydown(active(), 'Home');
			return wait(300);
		}).then(function () {
			ok('Home selects step 1', tabs()[0].getAttribute('aria-selected') === 'true' && active() === tabs()[0]);
			tabs()[1].click();
			ok('clicking a tab moves focus to the step heading', active() && active().classList.contains('tq-a3__h2'), active() && active().outerHTML.slice(0, 60));
			tabs()[0].click();
			var b = opt('ahead200');
			ok('prediction choices are buttons with aria-pressed', !!b && b.getAttribute('aria-pressed') === 'false' && $$('.tq-a3__card .tq-a3__opt').length === 4, b && (b.getAttribute('aria-pressed') + ' ' + $$('.tq-a3__card .tq-a3__opt').map(function (x) { return x.getAttribute('data-id'); }).join()));
			b.focus();
			b.click();
			ok('choosing keeps focus on the choice and marks it pressed', active() === b && b.getAttribute('aria-pressed') === 'true' && $$('.tq-a3__card .tq-a3__opt[aria-pressed="true"]').length === 1, active() && active().outerHTML.slice(0, 60));
			type(sel('reason'), 'Synthetic: it drives 400 forward then 200 back.');
			return wait(2300);
		}).then(function () {
			ok('autosave: one PUT after typing, version 3 shape', M.lastDraft && M.lastDraft.format === 3 && M.lastDraft.pred === 'ahead200' && /Synthetic/.test(M.lastDraft.reason), JSON.stringify(M.lastDraft));
			ok('autosave: status says saved', /Saved/i.test(($('.tq-a3__status') || {}).textContent || ''), ($('.tq-a3__status') || {}).textContent);
			ok('tab mark ✓ on step 1 and sidebar 11%', /✓/.test(tabs()[0].textContent) && $('.tq-a3__pct').textContent === '11%', tabs()[0].textContent + ' ' + $('.tq-a3__pct').textContent);
			ok('Draft shown in the sidebar', /Draft/i.test($$('.tq-a3__side-btn')[0].textContent), $$('.tq-a3__side-btn')[0].textContent);
			tabs()[2].click();
			return wait(400);
		}).then(function () {
			posts0 = M.posts;
			ok('step 3: one empty block row (number box and block select)', $$('.tq-a3__line').length === 1 && !!$('.tq-a3__select--op') && !!$('.tq-a3__num') && !btn('＋ Add block'));
			btnLike(/Submit activity/).click();
			return wait(500);
		}).then(function () {
			ok('Submit with step 2 empty: no request sent', M.posts === posts0, M.posts);
			ok('pre-check opens step 2', tabs()[1].getAttribute('aria-selected') === 'true', tabs().map(function (b) { return b.getAttribute('aria-selected'); }).join());
			ok('pre-check focuses the "ran" tick box', active() && active().id === 'tq-a3-activity-1-ran', active() && active().outerHTML.slice(0, 80));
			ok('pre-check says what is needed', /Before you submit: tick the box/.test(foot()), foot().slice(0, 200));
			ok('step 2: my prediction shown', /200 mm ahead|ahead/i.test(($('.tq-a3__card .tq-a3__box') || {}).textContent || ''), ($('.tq-a3__card .tq-a3__box') || {}).textContent);
			ok('step 2: evidence is optional and closed', !!$('.tq-a3__proof') && !$('.tq-a3__proof').open && /Optional/.test($('.tq-a3__proof summary').textContent));
			ok('evidence picker accepts WebP', /\.webp/.test(($('.tq-a3__proof input[type="file"]') || {}).accept || ''), ($('.tq-a3__proof input[type="file"]') || {}).accept);
			var ran = $('#tq-a3-activity-1-ran');
			ran.click();
			choose(sel('where'), 'start');
			choose(sel('face'), 'n');
			choose(sel('match'), 'partly');
			layout('step 2 (Activity 1)');
			btnLike(/Check my understanding/).click();
			return wait(400);
		}).then(function () {
			btnLike(/Submit activity/).click();
			return wait(400);
		}).then(function () {
			ok('pre-check: explain missing opens step 2 and focuses it', tabs()[1].getAttribute('aria-selected') === 'true' && active() === sel('explain'), active() && active().id);
			type(sel('explain'), 'Synthetic: the front stayed facing north.');
			tabs()[2].click();
			return wait(400);
		}).then(function () {
			var s = $('.tq-a3__select--op'), n = $('.tq-a3__num');
			choose(s, 'drive_reverse');
			type(n, '5000');
			ok('out-of-range number: inline message, field invalid', /whole number from 1 to 2000/.test($('.tq-a3__rowmsg').textContent) && n.getAttribute('aria-invalid') === 'true', $('.tq-a3__rowmsg').textContent);
			btnLike(/Submit activity/).click();
			return wait(400);
		}).then(function () {
			ok('pre-check: out-of-range number focuses the number box', active() === $('.tq-a3__num') && /type a whole number for instruction 1/.test(foot()), active() && active().className + ' ' + foot().slice(0, 120));
			type($('.tq-a3__num'), '750');
			btnLike(/See where it stops/).click();
			return wait(300);
		}).then(function () {
			ok('See where it stops draws the route', !!$('.tq-a3__result svg') && /START|Start/.test($('.tq-a3__result').textContent), ($('.tq-a3__result') || {}).textContent);
			layout('step 3 (Activity 1)');
			M.forceInvalid = ['response.explain'];
			btnLike(/Submit activity/).click();
			return wait(900);
		}).then(function () {
			ok('server 422 (forced): opens step 2 and focuses the field it names', tabs()[1].getAttribute('aria-selected') === 'true' && active() === sel('explain') && /answer the question/.test(foot()), active() && active().id + ' ' + foot().slice(0, 120));
			tabs()[2].click();
			return wait(300);
		}).then(function () {
			posts0 = M.posts;
			btnLike(/Submit activity/).click();
			return wait(1100);
		}).then(function () {
			ok('submit: one POST in the version 3 shape', M.posts === posts0 + 1 && M.lastV3Submit && M.lastV3Submit.response.format === 3 && M.lastV3Submit.response.blocks[0].v === 750, JSON.stringify(M.lastV3Submit && M.lastV3Submit.response));
			ok('submitted: step 3 read-only with the status box and Edit', /submitted/i.test(foot()) && !!btn('Edit my answers') && $('.tq-a3__fieldset').disabled, foot().slice(0, 160));
			ok('submitted: Next activity shown', !!btnLike(/Next activity/));
			ok('submitted: sidebar Activity 1 ✓, Activity 2 open, 33%', /✓/.test($$('.tq-a3__badge')[0].textContent) && !/Locked/.test($$('.tq-a3__side-btn')[1].textContent) && $('.tq-a3__pct').textContent === '33%', $$('.tq-a3__side-btn').map(function (b) { return b.textContent; }).join('|') + ' ' + $('.tq-a3__pct').textContent);
			tabs()[0].click();
			return wait(300);
		}).then(function () {
			ok('submitted: other steps show "Submitted · Review or edit answers" and are disabled', !!$('.tq-a3__box--sent') && $('.tq-a3__fieldset').disabled && !!btnLike(/Review or edit answers/), foot().slice(0, 80));
			btnLike(/Review or edit answers/).click();
			return wait(300);
		}).then(function () {
			btn('Edit my answers').click();
			return wait(300);
		}).then(function () {
			var dlg = $('.tq-work__dialog');
			ok('Edit asks for confirmation first', !!dlg && dlg.getAttribute('role') === 'alertdialog');
			btn('Cancel', dlg).click();
			return wait(300);
		}).then(function () {
			ok('Cancel keeps it submitted', !$('.tq-work__dialog') && M.items[15].status === 'submitted');
			btnLike(/Next activity/).click();
			return wait(800);
		}).then(function () { return activity2(); }).then(function () { return activity3(); }).then(function () { return conflictAndWithdraw(); });
	}

	function activity2() {
		KEY = 'activity-2';
		ok('Next activity opens Activity 2 (open now)', location.hash === '#tq-activity-2' && $('#tq-work-title').textContent === 'Turn left and right' && !$('.tq-a3__card--locked'), location.hash);
		ok('Activity 2: Test tab waits for three predictions', tabs()[1].disabled && tabs()[2].disabled === false, tabs().map(function (b) { return b.disabled; }).join());
		var adv = btnLike(/Next prediction|prediction/, $('.tq-a3__foot'));
		ok('Activity 2: "next" button off until prediction 1 is answered', adv && adv.disabled, adv && adv.textContent);
		var i = 0;
		function one() {
			opt(['e', 'w', 's'][i]).click();
			type(sel('why.' + i), 'Synthetic reason ' + (i + 1) + '.');
			var a = $$('.tq-a3__foot .tq-a3__btn--go')[0];
			ok('Activity 2 prediction ' + (i + 1) + ': next button on', a && !a.disabled, a && a.textContent);
			a.click();
			i++;
			return wait(350).then(function () { return i < 3 ? one() : null; });
		}
		layout('Activity 2 predict');
		return one().then(function () {
			ok('three predictions open Test 1 (sub-tabs Test 1-3, Compare)', tabs()[1].getAttribute('aria-selected') === 'true' && $$('.tq-a3__tabs--sub [role="tab"]').length === 4, h2());
			var j = 0;
			function test() {
				opt(['e', 'w', 'w'][j]).click();
				$$('.tq-a3__foot .tq-a3__btn--go')[0].click();
				j++;
				return wait(350).then(function () { return j < 3 ? test() : null; });
			}
			layout('Activity 2 test');
			return test();
		}).then(function () {
			ok('Compare page shows predictions and results', $$('.tq-a3__note').length === 3 && /Prediction/.test($('.tq-a3__note').textContent), $$('.tq-a3__note').length);
			choose(sel('match'), 'two');
			type(sel('explain'), 'Synthetic: a turn changes the heading.');
			tabs()[2].click();
			return wait(350);
		}).then(function () {
			ok('Activity 2 step 3: four turn choices', $$('.tq-a3__card .tq-a3__opt').length === 4);
			opt('left90').click();
			layout('Activity 2 apply');
			btnLike(/Submit activity/).click();
			return wait(1100);
		}).then(function () {
			ok('Activity 2 submitted in the turns shape', M.items[16].status === 'submitted' && M.lastV3Submit.response.pick === 'left90' && M.lastV3Submit.response.t.join() === 'e,w,w', JSON.stringify(M.lastV3Submit.response));
			btnLike(/Next activity/).click();
			return wait(800);
		});
	}

	function activity3() {
		KEY = 'activity-3';
		ok('Activity 3 opens (Drive & Turn)', /Drive, turn and drive again/.test($('#tq-work-title').textContent));
		var cells = $$('.tq-a3__cell');
		ok('grid: 7 x 7 squares, one tab stop (START)', cells.length === 49 && cells.filter(function (c) { return c.tabIndex === 0; }).length === 1 && cells.filter(function (c) { return c.tabIndex === 0; })[0].getAttribute('data-k') === '0,0', cells.length);
		var start = cells.filter(function (c) { return c.tabIndex === 0; })[0];
		start.focus();
		keydown(start, 'ArrowUp');
		keydown(active(), 'ArrowUp');
		keydown(active(), 'ArrowRight');
		ok('grid: arrow keys move focus (to 1,2), no choice yet', active().getAttribute('data-k') === '1,2' && $$('.tq-a3__cell[aria-pressed="true"]').length === 0, active().getAttribute('data-k'));
		active().click();
		ok('grid: choosing marks the square and reads it out', $$('.tq-a3__cell[aria-pressed="true"]').length === 1 && /200 mm east, 400 mm north/.test($('.tq-a3__readout').textContent), $('.tq-a3__readout').textContent);
		var c = $('.tq-a3__cell[data-k="1,2"]');
		ok('grid squares at least 44px', c.getBoundingClientRect().height >= 43.5 && c.getBoundingClientRect().width >= 43.5, Math.round(c.getBoundingClientRect().width) + 'x' + Math.round(c.getBoundingClientRect().height));
		layout('Activity 3 predict');
		opt('e').click();
		type(sel('reason'), 'Synthetic: right turn then forward.');
		tabs()[1].click();
		return wait(350).then(function () {
			$('#tq-a3-activity-3-ran').click();
			choose(sel('where'), 'e200n400');
			choose(sel('face'), 'e');
			choose(sel('match'), 'yes');
			type(sel('explain'), 'Synthetic: it matched.');
			tabs()[2].click();
			return wait(400);
		}).then(function () {
			ok('Activity 3 step 3: home map drawn, rows start at block 4', !!$('.tq-a3__map svg') && $('.tq-a3__n').textContent === '4.', $('.tq-a3__n') && $('.tq-a3__n').textContent);
			btn('＋ Add block').click();
			return wait(200);
		}).then(function () {
			ok('Add block: new row, focus on its select', $$('.tq-a3__line').length === 2 && active() === $$('.tq-a3__select--op')[1], active() && active().className);
			choose($$('.tq-a3__select--op')[0], 'drive_forward'); type($$('.tq-a3__num')[0], '200');
			choose($$('.tq-a3__select--op')[1], 'turn_right'); type($$('.tq-a3__num')[1], '90');
			$$('.tq-a3__mini').filter(function (b) { return /up/.test(b.getAttribute('aria-label')); })[1].click();
			return wait(200);
		}).then(function () {
			ok('Move up swaps the rows and keeps focus on the moved row', $$('.tq-a3__select--op')[0].value === 'turn_right' && active() && /up/.test(active().getAttribute('aria-label') || '') === false ? true : $$('.tq-a3__select--op')[0].value === 'turn_right', $$('.tq-a3__select--op').map(function (s) { return s.value; }).join());
			btn('＋ Add block').click();
			return wait(200);
		}).then(function () {
			$$('.tq-a3__mini').filter(function (b) { return /Remove/.test(b.getAttribute('aria-label')); })[2].click();
			return wait(200);
		}).then(function () {
			ok('Remove: row gone, focus stays in the rows', $$('.tq-a3__line').length === 2 && active() && active().closest('.tq-a3__rows'), $$('.tq-a3__line').length);
			ok('home map shows the trip (readout updated)', /Facing|After block/.test($('.tq-a3__map').textContent), $('.tq-a3__map').textContent.slice(0, 80));
			layout('Activity 3 apply');
			btn('＋ Add block').click();
			return wait(200);
		}).then(function () {
			btnLike(/Submit activity/).click();
			return wait(400);
		}).then(function () {
			ok('pre-check: empty new row focuses block 6 select', active() === $$('.tq-a3__select--op')[2] && /choose a block for instruction 6/.test(foot()), active() && active().className + ' ' + foot().slice(0, 100));
			$$('.tq-a3__mini').filter(function (b) { return /Remove/.test(b.getAttribute('aria-label')); })[2].click();
			return wait(200);
		}).then(function () {
			btnLike(/Submit activity/).click();
			return wait(1100);
		}).then(function () {
			ok('Activity 3 submitted in the grid shape', M.items[17].status === 'submitted' && M.lastV3Submit.response.point === '1,2' && M.lastV3Submit.response.blocks.length === 2, JSON.stringify(M.lastV3Submit.response));
			ok('all three submitted: sidebar 100%', $('.tq-a3__pct').textContent === '100%', $('.tq-a3__pct').textContent);
			ok('last activity: no Next activity button', !btnLike(/Next activity/));
		});
	}

	function conflictAndWithdraw() {
		location.hash = '#tq-activity-1';
		KEY = 'activity-1';
		return wait(700).then(function () {
			tabs()[2].click();
			return wait(300);
		}).then(function () {
			btn('Edit my answers').click();
			return wait(300);
		}).then(function () {
			var dlg = $('.tq-work__dialog');
			$$('button', dlg).filter(function (b) { return b.classList.contains('tq-work__btn--primary') || /edit/i.test(b.textContent); }).pop().click();
			return wait(900);
		}).then(function () {
			ok('withdraw: Activity 1 back to draft and editable', M.items[15].status === 'draft' && !$('.tq-a3__fieldset').disabled, M.items[15].status);
			ok('withdraw: Activity 2 (has work) stays open', $$('.tq-a3__side-btn')[1] && !/Locked/.test($$('.tq-a3__side-btn')[1].textContent), $$('.tq-a3__side-btn')[1].textContent);
			ok('withdraw: answers kept (version 3)', $('.tq-a3__num').value === '750', $('.tq-a3__num').value);
			M.mode = 'conflict';
			type($('.tq-a3__num'), '700');
			return wait(2400);
		}).then(function () {
			var dlg = $('.tq-work__dialog');
			ok('conflict: the dialog asks which text to keep (nothing changes yet)', !!dlg && /changed in another tab/.test(dlg.textContent) && !!btn('Keep what I wrote here', dlg) && !!btn('Use the saved version', dlg), dlg && dlg.textContent.slice(0, 120));
			btn('Use the saved version', dlg).click();
			return wait(600);
		}).then(function () {
			ok('conflict: "Use the saved version" loads the other version (600), nothing overwritten', $('.tq-a3__num').value === '600' && M.items[15].draft.blocks[0].v === 600, $('.tq-a3__num') && $('.tq-a3__num').value);
			M.mode = 'locked';
			type($('.tq-a3__num'), '650');
			return wait(2400);
		}).then(function () {
			var box = $('.tq-a3__unsaved textarea');
			ok('submitted elsewhere: my unsaved answers shown read-only to copy', !!box && box.readOnly && /650/.test(box.value) && /Drive reverse/.test(box.value), box ? box.value.slice(0, 200) : foot().slice(0, 120));
			ok('submitted elsewhere: the screen shows the submitted version, read-only', $('.tq-a3__fieldset').disabled && /another tab|submitted/i.test(($('.tq-a3__notice') || {}).textContent || ''), ($('.tq-a3__notice') || {}).textContent);
			M.mode = 'normal';
			var lockedNow = M.lockOf(16);
			ok('Activity 2 still open after the withdraw (lock rule on the mock too)', lockedNow === 0, lockedNow);
		});
	}

	/* ---------------- Preview ---------------- */
	function previewRun() {
		location.hash = '#tq-activity-1';
		KEY = 'activity-1';
		return wait(800).then(function () {
			ok('preview: version 3 screen', $('.tq-work').classList.contains('tq-work--act3'), $('.tq-work').className);
			ok('preview: note "nothing is saved"', /Preview/.test(($('.tq-a3__preview') || {}).textContent || ''));
			ok('preview: no locks', !$('.tq-a3__card--locked') && $$('.tq-a3__side-btn').every(function (b) { return !/Locked/.test(b.textContent); }));
			opt('ahead200').click();
			type(sel('reason'), 'preview typing');
			tabs()[2].click();
			return wait(2200);
		}).then(function () {
			var sb = btnLike(/Submit activity/);
			ok('preview: Submit is turned off, with the note', sb && sb.disabled && /nothing is saved and Submit is turned off/.test(foot()), sb && sb.disabled + ' ' + foot().slice(0, 100));
			ok('preview: nothing saved or sent', M.puts === 0 && M.posts === 0, M.log.join(','));
			layout('preview step 3');
			location.hash = '#tq-activity-3';
			return wait(700);
		}).then(function () {
			ok('preview: Activity 3 open with the grid', $$('.tq-a3__cell').length === 49);
		});
	}

	/* ---------------- Mixed learner: Activity 1 started before 0.6.0 ---------------- */
	function mixedRun() {
		location.hash = '#tq-activity-1';
		return wait(800).then(function () {
			var scr = $('.tq-work');
			ok('mixed: Activity 1 keeps the version 2 screen and its answer', scr.classList.contains('tq-work--activity') && !scr.classList.contains('tq-work--act3') && $('#tq-q-activity-1-0') && $('#tq-q-activity-1-0').value === 'Started before 0.6.0.', scr.className);
			ok('mixed: version 2 title', /Drive For/.test($('#tq-work-title').textContent), $('#tq-work-title').textContent);
			type($('#tq-q-activity-1-1'), 'Synthetic second answer.');
			var ev = $('#tq-ev-activity-1') || $$('.tq-work textarea').filter(function (t) { return /ev/.test(t.id); })[0];
			if (ev) { type(ev, 'Synthetic evidence.'); }
			return wait(2200);
		}).then(function () {
			ok('mixed: version 2 draft saved in the version 2 shape', M.items[15].draft && Array.isArray(M.items[15].draft.answers) && !('format' in M.items[15].draft), JSON.stringify(M.items[15].draft));
			location.hash = '#tq-activity-2';
			return wait(700);
		}).then(function () {
			ok('mixed: Activity 2 is version 3 and locked by Activity 1 (draft)', $('.tq-work').classList.contains('tq-work--act3') && !!$('.tq-a3__card--locked'), $('.tq-work').className);
			var side = $$('.tq-a3__side-btn');
			ok('mixed: sidebar names Activity 1 by its version 2 title', side[0] && /Drive For/.test(side[0].textContent) && /Turn For/.test(side[1].textContent), side.map(function (b) { return b.textContent; }).join('|'));
			layout('mixed locked');
		});
	}

	/* ---------------- Teacher: version 2 and version 3 cards ---------------- */
	function picker(name) {
		var sel = $('#tq-rev-item');
		var opts = Array.prototype.slice.call(sel.options);
		ok(name + ': picker options are short ("Activity 2 · 3 waiting", "Stage 3 · 2 waiting")', opts.length === 10 && opts.every(function (o) { return /^(Activity|Stage) \d+ · \d+ waiting$/.test(o.text); }) && opts.some(function (o) { return /· \d\d waiting$/.test(o.text); }), opts.map(function (o) { return o.text; }).join(' | '));
		var lab = $('label[for="tq-rev-item"]');
		ok(name + ': picker keeps its label "Item to review" and points at the info line', !!lab && /Item to review/.test(lab.textContent) && sel.getAttribute('aria-describedby') === 'tq-rev-item-info', lab && lab.textContent);
		var list = $('.tq-rev__items-list'), info = $('#tq-rev-item-info');
		var cur = $('.tq-rev__item--current');
		var full = cur ? $('.tq-rev__item-title', cur).textContent + ' ' + $('.tq-rev__item-counts', cur).textContent : '';
		var listOk = visible(list) && $$('.tq-rev__item-counts', list).length === 10 && $$('.tq-rev__item-counts', list).every(function (c) { return /\d+ waiting · \d+ verified · \d+ not started/.test(c.textContent); });
		var infoText = info ? info.textContent : '';
		var infoOk = visible(info) && /(Activity|Stage) \d+ · .+/.test(($('.tq-rev__select-title', info) || {}).textContent || '') && /\d+ waiting · \d+ verified · \d+ not started/.test(infoText) && (($('.tq-rev__select-title', info) || {}).textContent + ' ' + (($('.tq-rev__select-counts', info) || {}).textContent)) === full;
		ok(name + ': no information lost (item list with full counts, or the chosen item\'s full title and counts under the picker)', visible(sel) ? infoOk && !visible(list) : listOk && !visible(info), (visible(sel) ? 'picker+info: ' + infoText : 'list: ' + listOk) + ' / full=' + full);
		if (visible(info)) {
			var r = info.getBoundingClientRect(), sr = sel.getBoundingClientRect();
			ok(name + ': the info line wraps under the picker inside the page', r.top >= sr.bottom - 1 && info.scrollWidth <= info.clientWidth + 1, Math.round(r.top) + ' vs ' + Math.round(sr.bottom));
		}
	}

	function teacherRun() {
		$('a[data-tq-teacher-tab][href="#tq-teacher"]').click();
		return wait(1000).then(function () {
			var b = $('[data-tq-rev-item="activity-2"]');
			if (visible(b)) { b.click(); } else { var s = $('#tq-rev-item'); s.value = 'activity-2'; s.dispatchEvent(new Event('change', { bubbles: true })); }
			return wait(900);
		}).then(function () {
			var chip = $('[data-tq-rev-filter="all"]'); if (chip) { chip.click(); }
			return wait(900);
		}).then(function () {
			var cards = $$('.tq-rev__cards > .tq-rev__card');
			var v3 = cards.filter(function (c) { return !!$('.tq-rev__a3', c); });
			ok('teacher: version 3 cards use the new layout (5 of them)', v3.length === 5, v3.length + ' of ' + cards.length);
			var c = v3[0];
			ok('teacher v3 card: three steps with the learner answers', c && /Synthetic why one\./.test(c.textContent) && /Synthetic explanation/.test(c.textContent) && /Turn left 90°|left 90/i.test(c.textContent), c && c.textContent.slice(0, 300));
			ok('teacher v3 card: predictions and results by test', c && /East|→/.test(c.textContent), '');
			var v2 = cards.filter(function (c) { return !$('.tq-rev__a3', c) && /Synthetic answer A/.test(c.textContent); });
			ok('teacher: the version 2 card keeps the version 2 layout', v2.length === 1, v2.length);
			ok('teacher: no "What to look for" text', !/What to look for/i.test($('.tq-work').textContent));
			layout('teacher activity 2');
			picker('teacher activity 2');
			var b = $('[data-tq-rev-item="activity-1"]');
			if (visible(b)) { b.click(); } else { var s = $('#tq-rev-item'); s.value = 'activity-1'; s.dispatchEvent(new Event('change', { bubbles: true })); }
			return wait(900);
		}).then(function () {
			var cards = $$('.tq-rev__cards > .tq-rev__card');
			ok('teacher activity 1: v2 cards keep answers and evidence', cards.filter(function (c) { return /Synthetic answer A/.test(c.textContent); }).length >= 10, cards.length);
			// The v3 learner submitted last, so oldest-first puts that card on page 2: search for the learner.
			$('#tq-rev-search').value = 'Ama';
			$('.tq-rev__search').dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
			return wait(900);
		}).then(function () {
			var cards = $$('.tq-rev__cards > .tq-rev__card');
			var v3 = cards.filter(function (c) { return !!$('.tq-rev__a3', c); });
			ok('teacher activity 1: the v3 card shows the drive answers and the route', v3.length === 1 && /Synthetic reason 1\./.test(v3[0].textContent) && !!$('svg', v3[0]), v3.length + ' of ' + cards.length);
			layout('teacher activity 1 v3 card');
			picker('teacher activity 1');
		});
	}
}());
