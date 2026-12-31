/* 0.12.0 checks (scratch harness, synthetic data only).
   ?s=mine|cele|prev|grid|roster|pick|over|home */
(function () {
	'use strict';
	var Q = location.search;
	if (/shot/.test(Q)) { return; }
	function arg(k) { var m = new RegExp('[?&]' + k + '=([a-z0-9-]*)').exec(Q); return m ? m[1] : ''; }
	var SC = arg('s'), W = window.innerWidth;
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
	function blog(re) { return ((window.__badges || {}).log || []).filter(function (l) { return re.test(l); }).length; }
	function size(svg) { var r = svg.getBoundingClientRect(); return Math.round(r.width); }
	function cfg() { var n = q('[data-tq-work]'); try { return JSON.parse(n.getAttribute('data-tq-work')); } catch (e) { return {}; } }
	function targets(root, name) {
		var small = qa('button, a.tq-bg__rlink, select, input[type=search], input[type=text], textarea', root).filter(vis).filter(function (b) { var r = b.getBoundingClientRect(); return r.height < 43.5; });
		check(name + ': controls at least 44px tall', small.length === 0, small.slice(0, 3).map(function (b) { return (b.className || b.tagName) + ' ' + Math.round(b.getBoundingClientRect().height); }).join(', '));
	}
	var BANNED = /\b(points?|score|rank(ing)?|leaderboard|level up|XP)\b/i;
	function kidsWords(root, name) { check(name + ': no points, ranking or leaderboard words', !BANNED.test(txt(root)), (BANNED.exec(txt(root)) || [])[0]); }
	function openHash(h, sel) {
		return until(function () { return q('.tq-work') && !q('.tq-work[aria-busy="true"]'); }, 10000).then(function () {
			if (location.hash !== h) { location.hash = h; }
			return until(function () { return q(sel); }, 8000);
		});
	}
	function noTeacherText(name) {
		var c = cfg();
		check(name + ': no teacher strings in the page config', !(c.i18n && c.i18n.badgesTeacher), Object.keys((c.i18n || {})).join(','));
		check(name + ': no "Look for" help in the page', !/Look for|lookFor/.test(document.documentElement.outerHTML));
	}

	/* ---------------- Learner: My badges ---------------- */
	function mine() {
		return openHash('#tq-badges', '.tq-bg__slots').then(function () {
			check('mine: My badges title', txt(q('#tq-work-title')) === 'My badges', txt(q('#tq-work-title')));
			check('mine: menu link to #tq-badges', qa('a[href$="#tq-badges"]').length >= 1);
			var slots = qa('.tq-bg__slots > li');
			check('mine: five slots', slots.length === 5, slots.length);
			check('mine: chapter heading', /^Chapter 1$/.test(txt(q('.tq-bg__h3'))), txt(q('.tq-bg__h3')));
			check('mine: "2 of 5" earned', /2 of 5/.test(txt(q('.tq-bg__count'))), txt(q('.tq-bg__count')));
			var earned = qa('.tq-bg__slot--earned'), empty = qa('.tq-bg__slot--empty');
			check('mine: 2 earned, 3 "Not yet"', earned.length === 2 && empty.length === 3 && empty.every(function (e) { return /Not yet/.test(txt(e)); }));
			check('mine: diamonds 96px', qa('.tq-bg__slot svg').every(function (s) { return size(s) === 96; }), qa('.tq-bg__slot svg').map(size).join(','));
			check('mine: earned diamonds have names ("… badge, earned …")', earned.every(function (e) { var s = q('svg', e); return s.getAttribute('role') === 'img' && /earned/.test(s.getAttribute('aria-label') || ''); }), q('svg', earned[0]).getAttribute('aria-label'));
			check('mine: empty diamonds have names ("not yet")', empty.every(function (e) { var s = q('svg', e); return s.getAttribute('role') === 'img' && /not yet/i.test(s.getAttribute('aria-label') || ''); }), q('svg', empty[0]).getAttribute('aria-label'));
			check('mine: "You earned" and a <time>', earned.every(function (e) { return /You earned/.test(txt(e)) && !!q('time', e); }));
			check('mine: "Your teacher wrote" with the explanation', earned.every(function (e) { return /Your teacher wrote/.test(txt(e)) && txt(q('.tq-bg__said-text', e)).length >= 20; }));
			check('mine: planner and detective earned', /Strategic Planner/.test(txt(earned[0])) && /Evidence Detective/.test(txt(earned[1])), earned.map(txt).join(' | ').slice(0, 120));
			var hist = qa('.tq-bg__hrow');
			check('mine: My history, chapters 1-6', hist.length === 6 && /My history/.test(txt(q('.tq-bg'))), hist.length);
			check('mine: chapter 1 "2 of 5", chapter 2 "0 of 5", 3-6 "Not started"', /2 of 5/.test(txt(hist[0])) && /0 of 5/.test(txt(hist[1])) && hist.slice(2).every(function (h) { return /Not started/.test(txt(h)); }), hist.map(txt).join(' | '));
			check('mine: one GET me/badges', blog(/^GET me\/badges\?chapter_id=1/) === 1, blog(/^GET me\/badges/));
			check('mine: no celebration when all seen', !q('[data-tq-bg-cele]'));
			check('mine: slots inside the window', qa('.tq-bg__slot').filter(vis).every(inside));
			var cols = new Set(qa('.tq-bg__slots > li').map(function (li) { return Math.round(li.getBoundingClientRect().left); })).size;
			check('mine: slot columns ' + (W >= 1200 ? 5 : (W >= 700 ? 3 : 2)), cols === (W >= 1200 ? 5 : (W >= 700 ? 3 : 2)), cols);
			check('mine: body text at least 16px', parseFloat(getComputedStyle(q('.tq-bg__said-text')).fontSize) >= 16);
			kidsWords(q('.tq-bg'), 'mine');
			noTeacherText('mine');
			return bell();
		}).then(function () {
			check('mine: nothing stored in the browser', Object.keys(localStorage).concat(Object.keys(sessionStorage)).every(function (k) { return !/badge|award/i.test(k); }));
			noScroll();
		});
	}

	/* The bell lists the badge item, linking to My badges. */
	function bell() {
		function onTop(r) { var x = q('[data-tq-bell-btn]', r); if (!vis(x)) { return false; } var bb = x.getBoundingClientRect(); var hit = document.elementFromPoint(bb.left + bb.width / 2, bb.top + bb.height / 2); return !!hit && r.contains(hit); }
		var root = qa('[data-tq-bell]').filter(onTop)[0] || q('[data-tq-bell]');
		var btn = root && q('[data-tq-bell-btn]', root);
		check('bell: visible', vis(btn));
		if (!vis(btn)) { return Promise.resolve(); }
		click(btn);
		return until(function () { return qa('[data-tq-bell-list] > li', root).length >= 2; }).then(function () {
			var list = txt(q('[data-tq-bell-list]', root));
			check('bell: lists "You earned the Evidence Detective badge!"', list.indexOf('You earned the Evidence Detective badge!') >= 0, list.slice(0, 120));
			var link = qa('[data-tq-bell-list] a', root).filter(function (a) { return /#tq-badges$/.test(a.getAttribute('href') || ''); })[0];
			check('bell: the badge item links to My badges', !!link, qa('[data-tq-bell-list] a', root).slice(0, 2).map(function (a) { return a.getAttribute('href'); }).join(' '));
			check('bell: panel inside the window', inside(q('[data-tq-bell-panel]', root)));
			(document.activeElement || document.body).dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return sleep(80);
		});
	}

	/* ---------------- Learner: celebration on another screen ---------------- */
	function cele() {
		var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
		return openHash('#tq-activities', '[data-tq-bg-cele]').then(function () {
			var card = q('[data-tq-bg-cele]');
			check('cele: card shown on Activities', vis(card));
			check('cele: "You earned the Evidence Detective badge!"', txt(q('.tq-badge-cele__title', card)) === 'You earned the Evidence Detective badge!', txt(q('.tq-badge-cele__title', card)));
			check('cele: "Great!" button and "See my badges" link', txt(q('[data-tq-bg-dismiss]', card)) === 'Great!' && q('.tq-badge-cele__link', card).getAttribute('href') === '#tq-badges');
			check('cele: card at the top of the screen', q('.tq-work__inner').firstElementChild === card);
			var anims = card.getAnimations ? card.getAnimations({ subtree: true }).length : 0;
			var cssAnim = qa('*', card).concat([card]).some(function (n) { return getComputedStyle(n).animationName !== 'none'; });
			check(reduce ? 'cele: no animation under reduced motion' : 'cele: animated without reduced motion', reduce ? (anims === 0 && !cssAnim) : (anims > 0 || cssAnim), anims + ' ' + cssAnim);
			check('cele: inside the window', inside(card));
			targets(card, 'cele');
			kidsWords(card, 'cele');
			noTeacherText('cele');
			click(q('[data-tq-bg-dismiss]', card));
			return until(function () { return !q('[data-tq-bg-cele]') && blog(/^POST me\/badges\/seen/) === 1; });
		}).then(function () {
			check('cele: "Great!" removes the card', !q('[data-tq-bg-cele]'));
			check('cele: POST me/badges/seen once with id 72', blog(/^POST me\/badges\/seen \{"ids":\[72\]\}/) === 1, (window.__badges.log || []).join(' ; '));
			check('cele: focus moves to the screen title', document.activeElement === q('#tq-work-title'), document.activeElement && document.activeElement.id);
			location.hash = '#tq-badges';
			return until(function () { return q('.tq-bg__slots'); });
		}).then(function () {
			return sleep(300);
		}).then(function () {
			check('cele: not shown again on My badges after "Great!"', !q('[data-tq-bg-cele]'));
			noScroll();
		});
	}

	/* ---------------- Staff preview: sample My badges ---------------- */
	function prev() {
		return openHash('#tq-badges', '.tq-bg__slots').then(function () {
			check('prev: preview note', /preview with sample badges/.test(txt(q('.tq-bg__note'))), txt(q('.tq-bg__note')));
			check('prev: sample with 2 earned', qa('.tq-bg__slot--earned').length === 2 && qa('.tq-bg__slot--empty').length === 3);
			check('prev: sample diamonds named without dates', qa('.tq-bg__slot--earned svg').every(function (s) { return !/earned \d/.test(s.getAttribute('aria-label') || ''); }));
			check('prev: no request sent', blog(/./) === 0, (window.__badges.log || []).join(' ; '));
			check('prev: no celebration', !q('[data-tq-bg-cele]'));
			noTeacherText('prev');
			noScroll();
		});
	}

	/* ---------------- Teacher: grid, award panel, revoke ---------------- */
	function grid() {
		var opener, before;
		return openHash('#tq-t-badges', '.tq-bg__grid').then(function () {
			check('grid: Thinking badges title', /Thinking badges/.test(txt(q('#tq-work-title'))), txt(q('#tq-work-title')));
			check('grid: menu link to #tq-t-badges', qa('a[href$="#tq-t-badges"]').length >= 1);
			var rows = qa('.tq-bg__grid tbody tr');
			check('grid: 25 learners, 5 badge columns', rows.length === 25 && qa('.tq-bg__grid thead th').length === 6, rows.length + ' / ' + qa('.tq-bg__grid thead th').length);
			check('grid: learners by name (Ama Test first)', /Ama Test/.test(txt(q('th', rows[0]))), txt(q('th', rows[0])));
			check('grid: slot diamonds 48px', qa('.tq-bg__slotbtn svg').slice(0, 10).every(function (s) { return size(s) === 48; }), qa('.tq-bg__slotbtn svg').slice(0, 3).map(size).join(','));
			check('grid: earned slots marked and named', q('[data-tq-bg-slot="101:planner"]').classList.contains('is-earned') && /Strategic Planner.*Ama Test/.test(q('[data-tq-bg-slot="101:planner"]').getAttribute('aria-label')), q('[data-tq-bg-slot="101:planner"]').getAttribute('aria-label'));
			check('grid: empty slots say "Award"', /^Award/.test(q('[data-tq-bg-slot="101:architect"]').getAttribute('aria-label')), q('[data-tq-bg-slot="101:architect"]').getAttribute('aria-label'));
			var wrap = q('.tq-bg__gridwrap');
			check('grid: table scrolls inside its own box, page does not', inside(wrap));
			var lc = q('.tq-bg__learner');
			check('grid: learner column sticky', getComputedStyle(lc).position === 'sticky');
			targets(q('.tq-bg'), 'grid');
			noScroll();
			opener = q('[data-tq-bg-slot="101:architect"]');
			click(opener);
			return until(function () { return q('[data-tq-bg-panel] .tq-bg__form'); });
		}).then(function () {
			var panel = q('[data-tq-bg-panel] [role="dialog"]');
			check('award: dialog with aria-modal and a title', !!panel && panel.getAttribute('aria-modal') === 'true' && !!panel.getAttribute('aria-labelledby'));
			check('award: badge and learner named', /Architect/.test(txt(q('.tq-bg__who-badge'))) && txt(q('.tq-bg__who-learner')) === 'Ama Test', txt(q('.tq-bg__who')));
			check('award: "Look for" and evidence help shown (teacher-only)', txt(q('.tq-bg__help-text')).length > 20 && /Look for/i.test(txt(q('.tq-bg__help'))), txt(q('.tq-bg__help')).slice(0, 80));
			var ev = qa('input[name="tq-bg-ev"]');
			check('award: evidence = the verified stages in the badge list (stage 3)', ev.length === 1 && ev[0].value === 'stage-3', ev.map(function (e) { return e.value; }).join(','));
			check('award: two independence options', qa('input[name="tq-bg-ind"]').map(function (i) { return i.value; }).join(',') === 'independent,guided');
			check('award: "Direct assistance" is a note, not an option', /Direct assistance/.test(txt(q('.tq-bg__direct'))) && !qa('input[name="tq-bg-ind"]').some(function (i) { return /direct/.test(i.value); }));
			check('award: counter 0 / 500', /0 \/ 500/.test(txt(q('.tq-bg__counter'))), txt(q('.tq-bg__counter')));
			check('award: focus inside the dialog', panel.contains(document.activeElement));
			if (W >= 1024) { var f = q('.tq-bg__form').getBoundingClientRect(), w = q('.tq-bg__work').getBoundingClientRect(); check('award: work read-only on the right', w.left >= f.right - 1, Math.round(f.right) + ' / ' + Math.round(w.left)); }
			else { check('award: work below the form on small screens', q('.tq-bg__work').getBoundingClientRect().top >= q('.tq-bg__form').getBoundingClientRect().top); }
			check('award: dialog inside the window', inside(panel));
			targets(panel, 'award');
			click(q('[data-tq-bg-award]'));
			return sleep(150);
		}).then(function () {
			check('award: empty form refused before sending, fields marked', blog(/^POST learners/) === 0 && qa('[data-tq-bg-field][aria-invalid="true"], [data-tq-bg-field] [aria-invalid="true"], .tq-bg__set.is-invalid, [aria-invalid="true"]').length >= 1 && txt(q('.tq-bg__errors')).length > 0, txt(q('.tq-bg__errors')));
			var ev = q('input[name="tq-bg-ev"]'); ev.checked = true; ev.dispatchEvent(new Event('change', { bubbles: true }));
			var ind = q('input[name="tq-bg-ind"][value="guided"]'); ind.checked = true; ind.dispatchEvent(new Event('change', { bubbles: true }));
			setVal(q('#tq-bg-exp'), 'Too short.');
			return until(function () { return q('[data-tq-bg-work] .tq-rev__sub, [data-tq-bg-work] [class*="tq-rev"]') || /Synthetic plan/.test(txt(q('[data-tq-bg-work]'))); });
		}).then(function () {
			check('award: picking evidence shows the work read-only', /Synthetic plan 1/.test(txt(q('[data-tq-bg-work]'))), txt(q('[data-tq-bg-work]')).slice(0, 80));
			check('award: work has no inputs (read-only)', qa('[data-tq-bg-work] input, [data-tq-bg-work] textarea, [data-tq-bg-work] select').length === 0);
			check('award: counter follows typing', /10 \/ 500/.test(txt(q('.tq-bg__counter'))), txt(q('.tq-bg__counter')));
			click(q('[data-tq-bg-award]'));
			return sleep(150);
		}).then(function () {
			check('award: explanation under 20 characters refused, nothing sent', blog(/^POST learners/) === 0 && q('#tq-bg-exp').getAttribute('aria-invalid') === 'true');
			setVal(q('#tq-bg-exp'), 'SYNTHAWARD You compared three strategies and chose the shortest safe one.');
			before = blog(/^POST learners/);
			var b = q('[data-tq-bg-award]');
			click(b); click(b);
			return until(function () { return !q('[data-tq-bg-panel]') && q('[data-tq-bg-slot="101:architect"]') && q('[data-tq-bg-slot="101:architect"]').classList.contains('is-earned'); });
		}).then(function () {
			check('award: sent once (double click)', blog(/^POST learners\/101\/awards/) === before + 1, blog(/^POST learners\/101\/awards/));
			var body = (window.__badges.log.filter(function (l) { return /^POST learners\/101\/awards/.test(l); })[0] || '');
			check('award: body has badge, independence, evidence, explanation and request id', /"badge":"architect"/.test(body) && /"independence":"guided"/.test(body) && /"evidence_key":"stage-3"/.test(body) && /"request_id":"b-[A-Za-z0-9]{24}"/.test(body), body.slice(0, 200));
			check('award: grid slot now earned', q('[data-tq-bg-slot="101:architect"]').classList.contains('is-earned'));
			check('award: focus back on the slot', document.activeElement === q('[data-tq-bg-slot="101:architect"]'), document.activeElement && document.activeElement.className);
			check('award: "Badge awarded." status', /awarded/i.test(txt(q('.tq-bg__flash'))), txt(q('.tq-bg__flash')));
			click(q('[data-tq-bg-slot="102:detective"]'));
			return until(function () { return q('[data-tq-bg-panel] .tq-bg__dl'); });
		}).then(function () {
			var p = q('[data-tq-bg-panel]');
			check('details: shows who awarded, independence and explanation', /Teacher Two/.test(txt(p)) && /independ/i.test(txt(p)) && /Synthetic explanation/.test(txt(p)), txt(p).slice(0, 160));
			check('details: no revoke for another teacher\'s award', !q('[data-tq-bg-revoke]', p));
			(document.activeElement || document.body).dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return until(function () { return !q('[data-tq-bg-panel]'); });
		}).then(function () {
			check('details: Esc closes, focus back on the slot', document.activeElement === q('[data-tq-bg-slot="102:detective"]'), document.activeElement && document.activeElement.className);
			click(q('[data-tq-bg-slot="101:planner"]'));
			return until(function () { return q('[data-tq-bg-revoke]'); });
		}).then(function () {
			click(q('[data-tq-bg-revoke]'));
			return sleep(150);
		}).then(function () {
			check('revoke: reason required, nothing sent', blog(/^POST awards/) === 0 && q('#tq-bg-reason').getAttribute('aria-invalid') === 'true');
			setVal(q('#tq-bg-reason'), 'Awarded to the wrong learner.');
			click(q('[data-tq-bg-revoke]'));
			return until(function () { return !q('[data-tq-bg-panel]') && !q('[data-tq-bg-slot="101:planner"]').classList.contains('is-earned'); });
		}).then(function () {
			check('revoke: sent once with the reason', blog(/^POST awards\/\d+\/revoke \{"reason":"Awarded to the wrong learner\."\}/) === 1, (window.__badges.log || []).slice(-2).join(' ; '));
			check('revoke: slot empty again', !q('[data-tq-bg-slot="101:planner"]').classList.contains('is-earned'));
			kidsWords(q('.tq-bg'), 'grid');
			noScroll();
		});
	}

	/* ---------------- Teacher: My learners ---------------- */
	function roster() {
		return openHash('#tq-t-learners', '.tq-bg__roster').then(function () {
			check('roster: My learners title', /My learners/.test(txt(q('#tq-work-title'))), txt(q('#tq-work-title')));
			check('roster: menu link to #tq-t-learners', qa('a[href$="#tq-t-learners"]').length >= 1);
			var heads = qa('.tq-bg__roster thead th').map(txt);
			check('roster: name + 7 columns (progress, activities, stages, waiting, unread, badges, last activity)', heads.length === 8, heads.join(' | '));
			var rows = qa('.tq-bg__roster tbody tr');
			check('roster: 25 learners, by name', rows.length === 25 && /Ama Test/.test(txt(rows[0])), rows.length + ' ' + txt(rows[0]).slice(0, 40));
			check('roster: avatar initial', txt(q('.tq-bg__avatar', rows[0])) === 'A');
			check('roster: "N of 16", "/3", "/7", "/5"', /of 16/.test(txt(rows[0])) && /\d\/3/.test(txt(rows[0])) && /\d\/7/.test(txt(rows[0])) && /\d\/5/.test(txt(rows[0])), txt(rows[0]));
			check('roster: "No activity yet" when none', rows.some(function (r) { return /No activity yet/.test(txt(r)); }));
			check('roster: no marks or e-mail column', !/mark|grade|score|e-mail|email/i.test(heads.join(' ')));
			check('roster: row links to the learner view', q('a.tq-bg__rlink', rows[0]).getAttribute('href') === '#tq-learner-101');
			check('roster: one GET', blog(/^GET chapters\/1\/learners/) === 1);
			setVal(q('#tq-bg-search'), 'ama');
			var r2 = qa('.tq-bg__roster tbody tr');
			check('roster: search by name', r2.length === 1 && /Ama Test/.test(txt(r2[0])) && /1 learner/.test(txt(q('.tq-bg__count'))), r2.length + ' ' + txt(q('.tq-bg__count')));
			setVal(q('#tq-bg-search'), 'zzz');
			check('roster: no match message', /No learner/i.test(txt(q('.tq-bg__rosterwrap'))), txt(q('.tq-bg__rosterwrap')));
			setVal(q('#tq-bg-search'), '');
			var sel = q('#tq-bg-sort'); sel.value = 'waiting'; sel.dispatchEvent(new Event('change', { bubbles: true }));
			var w = qa('.tq-bg__roster tbody tr').map(function (r) { return +txt(q('[data-label="Waiting"] .tq-bg__cell-val', r) || qa('td', r)[3]); });
			check('roster: sort by waiting (most first)', w.every(function (v, i) { return i === 0 || w[i - 1] >= v; }) && w[0] > 0, w.slice(0, 6).join(','));
			check('roster: labels for each cell (phone cards)', qa('.tq-bg__roster td').every(function (td) { return !!td.getAttribute('data-label'); }));
			if (W < 700) { check('roster: phone rows as cards inside the window', qa('.tq-bg__roster tbody tr').slice(0, 5).every(inside)); }
			targets(q('.tq-bg'), 'roster');
			kidsWords(q('.tq-bg'), 'roster');
			noScroll();
			click(q('a.tq-bg__rlink'));
			return until(function () { return /^#tq-learner-\d+$/.test(location.hash); });
		}).then(function () {
			check('roster: a row opens the learner view', /^#tq-learner-\d+$/.test(location.hash), location.hash);
		});
	}

	/* ---------------- Teacher: "Award a badge" on the learner view ---------------- */
	function pick() {
		var btn;
		return openHash('#tq-learner-101', '[data-tq-bg-award-learner]').then(function () {
			btn = q('[data-tq-bg-award-learner]');
			check('pick: "Award a badge" button on the learner view', vis(btn) && /Award a badge/.test(txt(btn)), txt(btn));
			targets(btn.parentNode, 'pick');
			click(btn);
			return until(function () { return qa('[data-tq-bg-pick]').length === 5; });
		}).then(function () {
			var picks = qa('[data-tq-bg-pick]');
			check('pick: five badges, earned one marked', picks.length === 5 && picks[0].classList.contains('is-earned') && !picks[1].classList.contains('is-earned'));
			check('pick: diamonds 48px', qa('[data-tq-bg-pick] svg').every(function (s) { return size(s) === 48; }), qa('[data-tq-bg-pick] svg').map(size).join(','));
			click(picks[1]);
			return until(function () { return q('[data-tq-bg-panel] .tq-bg__form'); });
		}).then(function () {
			check('pick: choosing a badge opens the award panel for that learner', /Architect/.test(txt(q('.tq-bg__who-badge'))) && txt(q('.tq-bg__who-learner')) === 'Ama Test', txt(q('.tq-bg__who')));
			noScroll();
		});
	}

	/* ---------------- Teacher: Class overview Learners card ---------------- */
	function over() {
		return openHash('#tq-teacher', '[data-tq-bg-roster-link]').then(function () {
			var a = q('[data-tq-bg-roster-link]');
			check('over: Learners card links to My learners', !!a && a.getAttribute('href') === '#tq-t-learners', a && a.outerHTML);
			check('over: no disabled "View class roster" left', !qa('button[disabled], a[aria-disabled="true"]').some(function (b) { return /class roster/i.test(txt(b)); }));
			noScroll();
		});
	}

	/* ---------------- Home: diamonds and celebration ---------------- */
	function home() {
		var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
		return until(function () { return q('.tq-dash-hero__badges'); }).then(function () {
			var links = qa('.tq-dash-hero__badges a');
			check('home: 2 diamonds after the progress bar', links.length === 2 && !!q('.tq-dash-hero__badges').previousElementSibling, links.length);
			check('home: diamonds 48px', qa('.tq-dash-hero__badges svg').every(function (s) { return size(s) === 48; }), qa('.tq-dash-hero__badges svg').map(size).join(','));
			check('home: diamonds link to My badges', links.every(function (a) { return /#tq-badges$/.test(a.getAttribute('href')); }));
			check('home: accessible names "X badge, earned <date>"', links.every(function (a) { return /badge, earned \d{1,2} \w+ \d{4}$/.test(a.getAttribute('aria-label')); }), links.map(function (a) { return a.getAttribute('aria-label'); }).join(' | '));
			check('home: links at least 44px', links.every(function (a) { var r = a.getBoundingClientRect(); return r.height >= 43.5 && r.width >= 43.5; }));
			var card = q('[data-tq-badge-cele]');
			check('home: celebration card for the unseen badge', vis(card) && /You earned the Evidence Detective badge!/.test(txt(card)), txt(card).slice(0, 80));
			var anims = card.getAnimations ? card.getAnimations({ subtree: true }).length : 0;
			check(reduce ? 'home: no animation under reduced motion' : 'home: animated without reduced motion', reduce ? anims === 0 : anims > 0, anims);
			check('home: card inside the window', inside(card));
			kidsWords(document.body, 'home');
			check('home: no teacher help in the page', !/Look for/.test(document.documentElement.outerHTML));
			noScroll();
			click(q('[data-tq-badge-dismiss]'));
			return until(function () { return !q('[data-tq-badge-cele]'); });
		}).then(function () {
			check('home: "Great!" removes the card', !q('[data-tq-badge-cele]'));
			var f = (window.__fetches || []).filter(function (b) { return b && Array.isArray(b.ids); });
			check('home: marks it seen (one request with its id)', f.length === 1 && f[0].ids.length === 1, JSON.stringify(window.__fetches || []));
		});
	}

	var run = { mine: mine, cele: cele, prev: prev, grid: grid, roster: roster, pick: pick, over: over, home: home }[SC];
	var t0 = Date.now();
	function ready() { return SC === 'home' ? document.readyState === 'complete' : !!q('.tq-work'); }
	until(ready, 15000).then(function () {
		if (!run) { check('known scenario', false, SC); return null; }
		return run();
	}).catch(function (e) { check('scenario ran without error', false, e && (e.stack || e.message || e)); }).then(function () {
		check('finished within 60 s', Date.now() - t0 < 60000);
		finish();
	});
	window.addEventListener('error', function (e) { check('no script error', false, e.message); });
}());
