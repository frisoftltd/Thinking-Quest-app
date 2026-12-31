// 0.7.1 workspace look (schema 12): frame, top bar, My chapter, Tool Vault, My activities (scratch only).
// Superset of drive070 for the new markup. Writes results into <pre id="tq-results">. Made-up data only.
// ?shot / ?shot=nav: screenshot modes (no checks). ?measure: layout dump.
(function () {
	var Q = location.search;
	function outPre(lines) { var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = lines.join('\n'); document.body.appendChild(pre); }
	if (/measure/.test(Q)) {
		setTimeout(function () {
			var lines = []; var n = document.querySelector('.tq-tb');
			while (n && n !== document.documentElement) { var c = getComputedStyle(n); var r = n.getBoundingClientRect(); lines.push((n.className || n.tagName).toString().slice(0, 60) + ' x=' + Math.round(r.left) + ' y=' + Math.round(r.top) + ' w=' + Math.round(r.width) + ' pad=' + c.padding + ' mar=' + c.margin); n = n.parentElement; }
			lines.push('done'); outPre(lines);
		}, 1500);
		return;
	}
	if (/shot/.test(Q)) {
		if (/shot=nav/.test(Q)) { setTimeout(function () { var b = document.querySelector('[data-tq-nav-open]'); if (b) { b.click(); } }, 900); }
		if (/leftlist/.test(Q)) {
			// Experiment only: the reference's wide layout (list on the left) at any width.
			var st = document.createElement('style');
			st.textContent = '.tq-work--act3 .tq-work__inner.tq-a3__inner{padding:30px 24px 40px!important}.tq-work--act3 .tq-a3__main{display:flex!important}.tq-work--act3 .tq-a3__side{position:sticky!important;width:237px!important;padding:16px!important;margin:0!important}.tq-work--act3 .tq-a3__list{display:block!important}.tq-work--act3 .tq-a3__side-btn{display:flex!important;flex:none!important;margin:6px 0!important;padding:12px 7px!important;text-align:left!important;font-size:inherit!important}.tq-work--act3 .tq-a3__badge{display:inline-grid!important}.tq-work--act3 .tq-a3__side-status{font-size:14px!important}';
			document.head.appendChild(st);
		}
		var am = /act=(\d)/.exec(Q);
		if (am) {
			setTimeout(function () { location.hash = '#tq-activity-' + am[1]; }, 700);
			setTimeout(function () {
				var step = +((/step=(\d)/.exec(Q) || [0, 1])[1]);
				var tabs = document.querySelectorAll('.tq-a3__tabs:not(.tq-a3__tabs--sub) [role="tab"]');
				if (tabs[step - 1]) { tabs[step - 1].click(); }
			}, 1700);
			setTimeout(function () {
				var rows = +((/rows=(\d)/.exec(Q) || [0, 0])[1]);
				function fill() {
					Array.prototype.forEach.call(document.querySelectorAll('.tq-a3__select--op'), function (sel, i) {
						if (!sel.value && sel.options.length > 1) { var longest = 1; for (var k = 1; k < sel.options.length; k++) { if (sel.options[k].text.length > sel.options[longest].text.length) { longest = k; } } sel.value = sel.options[(i % 2) ? 1 : longest].value; sel.dispatchEvent(new Event('change', { bubbles: true })); }
					});
					Array.prototype.forEach.call(document.querySelectorAll('.tq-a3__num'), function (n) { if (!n.value) { n.value = '400'; n.dispatchEvent(new Event('input', { bubbles: true })); } });
				}
				fill(); for (var r = 0; r < 8 && document.querySelectorAll('.tq-a3__line').length < rows; r++) { var add = document.querySelector('.tq-a3__btn--add'); if (!add || add.disabled) { break; } add.click(); fill(); }
				fill();
				var card = document.querySelector('.tq-a3__rows'); if (card) { card.scrollIntoView({ block: 'center' }); }
				var w = document.querySelector('.tq-work'); var cut = []; Array.prototype.forEach.call(document.querySelectorAll('.tq-work .tq-a3__line, .tq-work .tq-a3__line *, .tq-a3__side-btn *'), function (n) { var r = n.getBoundingClientRect(); var p = n.closest('.tq-a3__card, .tq-a3__side'); if (r.width && p && (r.right > p.getBoundingClientRect().right + 1 || n.scrollWidth > n.clientWidth + 1 && getComputedStyle(n).overflow !== 'visible')) { cut.push((n.className || n.tagName) + '@' + Math.round(r.right)); } });
				document.title = 'LINES=' + document.querySelectorAll('.tq-a3__line').length + ' SW=' + w.scrollWidth + '/' + w.clientWidth + ' CUT=' + cut.slice(0, 6).join(',');
				var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.style.display = 'none'; pre.textContent = document.title; document.body.appendChild(pre);
			}, 2600);
			setTimeout(function () {
				var rows = +((/rows=(\d)/.exec(Q) || [0, 0])[1]);
				for (var g = 0; g < 8 && rows && document.querySelectorAll('.tq-a3__line').length > rows; g++) {
					var ls = document.querySelectorAll('.tq-a3__line'); var x = ls[ls.length - 1].parentNode.querySelector('button[aria-label^="Remove"]');
					if (!x) { break; } x.click();
				}
				var card = document.querySelector('.tq-a3__rows'); if (card) { card.scrollIntoView({ block: 'center' }); }
			}, 3600);
		}
		return;
	}

	var results = [];
	var M = window.__mock;
	var W = window.innerWidth;
	var LESSON = document.body.classList.contains('tq-chapter-lesson');
	function ok(name, cond, detail) { results.push((cond ? 'PASS  ' : 'FAIL  ') + '[' + W + (LESSON ? ' lesson' : '') + '] ' + name + (cond ? '' : '  -> ' + detail)); }
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function $(sel, root) { return (root || document).querySelector(sel); }
	function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
	function visible(n) { if (!n) { return false; } var r = n.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(n).visibility !== 'hidden' && getComputedStyle(n).display !== 'none'; }
	function type(node, text) { node.value = text; node.dispatchEvent(new Event('input', { bubbles: true })); }
	function keydown(node, k, shift) { var e = new KeyboardEvent('keydown', { key: k, shiftKey: !!shift, bubbles: true, cancelable: true }); node.dispatchEvent(e); return e; }
	function active() { return document.activeElement; }
	function navLink(id) { return $('.tq-nav a[data-tq-nav="' + id + '"]'); }
	function current() { var a = $('.tq-nav a[aria-current="page"]'); return a ? a.getAttribute('data-tq-nav') : ''; }
	function puts() { return (M.positions || []).filter(function (p) { return p.body; }); }
	function txt(n) { return n ? n.textContent.replace(/\s+/g, ' ').trim() : ''; }
	function row(key) { return $('.tq-wh [data-tq-row="' + key + '"]'); }
	function pill(key) { return txt($('[data-tq-row-pill]', row(key))); }
	function sub(key) { return txt($('small', row(key))); }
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
		var t = (scr || document.body).textContent;
		ok(name + ': no raw placeholders', !/%(\d+\$)?[sd]\b/.test(t), (t.match(/.{0,30}%(\d+\$)?[sd]\b.{0,20}/) || [''])[0]);
		var small = $$('.tq-nav a, .tq-nav button, .tq-tb button, .tq-tb select, .tq-tb a, .tq-wh a.tq-wh-btn, .tq-wh a.tq-wh-row, .tq-vt select, .tq-vt input:not([type="checkbox"]), .tq-vt__prompt summary, .tq-a3__side-btn').filter(function (n) {
			return visible(n) && n.getBoundingClientRect().height < 43.5;
		}).map(function (n) { return (n.className || n.tagName) + '=' + Math.round(n.getBoundingClientRect().height); });
		ok(name + ': controls at least 44px tall', !small.length, small.slice(0, 5).join(', '));
		var cut = $$('.tq-wh *, .tq-tb *').filter(function (n) { return visible(n) && !n.closest('svg, .tq-sr') && n.children.length === 0 && n.scrollWidth > n.clientWidth + 1 && getComputedStyle(n).overflow !== 'visible'; }).map(function (n) { return n.className || n.tagName; });
		ok(name + ': no clipped text on My chapter and the top bar', !cut.length, cut.slice(0, 5).join(', '));
	}
	function noEmoji(name) {
		var t = ($('.tq-wh') ? $('.tq-wh').textContent : '') + ($('.tq-nav') ? $('.tq-nav').textContent : '') + ($('.tq-tb') ? $('.tq-tb').textContent : '');
		var m = t.match(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{1F000}-\u{1F2FF}]/u);
		ok(name + ': no emoji in the menu, top bar or My chapter', !m, m && m[0]);
	}
	function storage() { ok('nothing stored in the browser (localStorage, sessionStorage, IndexedDB)', localStorage.length === 0 && sessionStorage.length === 0 && M.idb === 0, localStorage.length + '/' + sessionStorage.length + '/' + M.idb); }
	function onlyPlaces() {
		var bad = puts().filter(function (p) { var k = Object.keys(p.body).sort().join(); return k !== 'field,key,kind,step' || /SYNTH|Made-up|Synthetic/i.test(JSON.stringify(p.body)); });
		ok('position requests carry only kind, key, step and field (no text)', !bad.length, JSON.stringify(bad.slice(0, 2)));
	}
	function noOverlap(name) {
		var s = $('.tq-work'), nav = $('.tq-nav');
		if (!s) { return; }
		var top = $('[data-tq-topbar]', s);
		ok(name + ': the top bar is at the top of the screen', !!top && visible(top) && Math.abs(top.getBoundingClientRect().top - s.getBoundingClientRect().top) < 2 && !$('[data-tq-topbar] [id]:not([id$="-screen"])', s), top ? top.getBoundingClientRect().top + '/' + s.getBoundingClientRect().top : 'none');
		if (narrow) {
			ok(name + ': the screen fills the width, menu button in its top bar', Math.round(s.getBoundingClientRect().left) === 0 && visible($('[data-tq-nav-open]', s)), s.getBoundingClientRect().left);
		} else {
			ok(name + ': the screen starts right of the 220px menu', Math.round(s.getBoundingClientRect().left) >= Math.round(nav.getBoundingClientRect().right) - 1 && Math.round(nav.getBoundingClientRect().width) === 220, Math.round(s.getBoundingClientRect().left) + ' nav=' + nav.getBoundingClientRect().width);
		}
	}
	// 0.7.1 owner decision: the reference's own rule. The list sits on the left when the activity
	// area (the .tq-work container) is wider than 950px, and becomes a 3-column row at 950px or less.
	function areaWidth() { var w = $('.tq-work'); var c = getComputedStyle(w); return w.clientWidth - parseFloat(c.paddingLeft) - parseFloat(c.paddingRight); }
	function inside(a, b) { var r = a.getBoundingClientRect(), q = b.getBoundingClientRect(); return r.left >= q.left - 1 && r.right <= q.right + 1 && r.top >= q.top - 1 && r.bottom <= q.bottom + 1; }
	function clipped(n) { return n.scrollWidth > n.clientWidth + 1 && getComputedStyle(n).overflow !== 'visible'; }
	function actList(name, expect) {
		var side = $('.tq-a3__side');
		var area = Math.round(areaWidth());
		var mode = area > 950 ? 'left' : 'row';
		ok(name + ': activity list present, heading "Activities", % and progress bar', !!side && side.tagName === 'NAV' && side.getAttribute('aria-label') === 'Activities' && txt($('.tq-a3__row b', side)) === 'Activities' && !!$('.tq-a3__pct', side) && !!$('.tq-a3__progress', side), side ? txt(side).slice(0, 60) : 'none');
		if (!side) { return []; }
		if (expect) { ok(name + ': the area is on the expected side of the switch (' + expect + ', area ' + area + 'px)', mode === expect, area); }
		var b = $$('.tq-a3__side-btn', side);
		var card = $('.tq-a3__art, .tq-a3__card, .tq-a3__hero');
		var sr = side.getBoundingClientRect();
		if (mode === 'left') {
			ok(name + ': list on the left (area ' + area + 'px > 950), 237px, sticky', Math.round(sr.width) === 237 && getComputedStyle(side).position === 'sticky' && (!card || sr.right <= card.getBoundingClientRect().left + 1), Math.round(sr.width) + ' ' + getComputedStyle(side).position);
			ok(name + ': left list: buttons stacked, 29px badges, 12px 7px padding', b.length === 3 && b[1].getBoundingClientRect().top > b[0].getBoundingClientRect().bottom - 1 && b.every(function (x) { var g = $('.tq-a3__badge', x); return visible(g) && Math.round(g.getBoundingClientRect().width) === 29 && getComputedStyle(x).padding === '12px 7px'; }), b.map(function (x) { return getComputedStyle(x).padding; }).join());
		} else {
			var tops = b.map(function (x) { return Math.round(x.getBoundingClientRect().top); });
			ok(name + ': 3-column row (area ' + area + 'px <= 950), above the activity, full width', b.length === 3 && tops[0] === tops[1] && tops[1] === tops[2] && (!card || sr.bottom <= card.getBoundingClientRect().top + 1) && getComputedStyle(side).position === 'static', tops.join());
			ok(name + ': row: reference sizes (13px buttons, 8px 3px padding, 3px gap, 10px panel padding)', b.every(function (x) { var c = getComputedStyle(x); return c.fontSize === '13px' && c.padding === '8px 3px'; }) && getComputedStyle($('.tq-a3__list', side)).columnGap === '3px' && getComputedStyle(side).padding === '10px', b.map(function (x) { return getComputedStyle(x).fontSize + '/' + getComputedStyle(x).padding; }).join());
			ok(name + ': row: number badges hidden, ticks only for sent activities', b.every(function (x) { var g = $('.tq-a3__badge', x); return visible(g) === g.classList.contains('tq-a3__badge--done') && (!visible(g) || g.textContent === '✓'); }), b.map(function (x) { return $('.tq-a3__badge', x).textContent + ':' + visible($('.tq-a3__badge', x)); }).join());
		}
		var st = b.map(function (x) { return $('.tq-a3__side-status', x); });
		var nm = b.map(function (x) { return $('.tq-a3__side-name', x); });
		ok(name + ': status and lock text at least 12px', st.every(function (x) { return !x.textContent || parseFloat(getComputedStyle(x).fontSize) >= 12; }), st.map(function (x) { return getComputedStyle(x).fontSize; }).join());
		var bad = [];
		b.forEach(function (x, i) { [nm[i], st[i]].forEach(function (n) { if (n.textContent && (!visible(n) || clipped(n) || !inside(n, x))) { bad.push(n.className + '#' + i + ':' + n.textContent); } }); if (!inside(x, side)) { bad.push('btn#' + i); } });
		ok(name + ': names, statuses and lock reasons fully readable (nothing clipped or outside its button)', !bad.length, bad.join(' | '));
		return b;
	}

	function homeOrder(name) {
		var wh = $('.tq-wh');
		var parts = [$('.tq-tb'), $('.tq-wh-hero', wh), $('.tq-wh-progress', wh), $('.tq-wh-path', wh), $('.tq-wh-side', wh)];
		var inOrder = parts.every(Boolean) && parts.every(function (p, i) { return i === 0 || (parts[i - 1].compareDocumentPosition(p) & Node.DOCUMENT_POSITION_FOLLOWING); });
		ok(name + ': order top bar, hero, progress, learning path, right column', inOrder, parts.map(function (p) { return !!p; }).join());
		var heads = $$('.tq-wh-path h3').map(txt);
		ok(name + ': learning path headings', heads.join('|') === 'My activities|02 · My project|03 · Examination' && txt($('.tq-wh-path .tq-wh-cap')) === '01 · Learn and practise', heads.join('|'));
		var side = $$('.tq-wh-side h3').map(txt);
		ok(name + ': right column: feedback, badges, next chapter', side.length === 3 && side[0] === 'Teacher feedback' && /^Thinking badges · 0\/5$/.test(side[1]) && side[2] === 'Next chapter', side.join('|'));
		ok(name + ': next chapter sentence', /^Get your activities and project verified\. Score at least 70\/100 on the exam\. Badges are optional\.$/.test(txt($('.tq-wh-side .tq-wh-text'))), txt($('.tq-wh-side .tq-wh-text')));
		var gone = ['.tq-pagehead', '.tq-ws-hero', '.tq-ws-acts', '.tq-shell__bar', '.tq-phases', '.tq-badges', '.tq-topbar', '[data-tq-goal]'].filter(function (s) { return !!$(s); });
		ok(name + ': old home parts are gone', !gone.length, gone.join());
		ok(name + ': hero texts', txt($('.tq-wh-hero .tq-wh-cap')) === 'Chapter 01 · Virtual robotics' && txt($('[data-tq-home-title]')) === 'Castle Explorer' && /without touching them/.test(txt($('.tq-wh-hero__line'))), txt($('.tq-wh-hero')).slice(0, 120));
		ok(name + ': progress small text "3 activities · 7 project stages"', txt($('.tq-wh-progress .tq-wh-small')) === '3 activities · 7 project stages', txt($('.tq-wh-progress .tq-wh-small')));
		var ex = row('exam');
		ok(name + ': exam row: Opening soon, not a link, no chevron', ex && ex.tagName !== 'A' && !ex.closest('a') && pill('exam') === 'Opening soon' && $$('svg', ex).length === 1, ex && ex.outerHTML.slice(0, 80));
		var flats = $$('.tq-wh-flat');
		ok(name + ': All messages and View badges are not links, with Opening soon', flats.length === 2 && flats.every(function (f) { return f.tagName !== 'A' && f.getAttribute('aria-disabled') === 'true' && /Opening soon/.test(f.textContent); }), flats.map(txt).join('|'));
		var t = $('[data-tq-topbar]');
		var pick = $('[data-tq-chapter-pick]', t);
		ok(name + ': top bar selector "Chapter 1 · Castle Explorer"', pick && pick.options[pick.selectedIndex].text.trim() === 'Chapter 1 · Castle Explorer', pick && pick.options[pick.selectedIndex].text);
		noEmoji(name);
		if (!narrow) {
			var split = $('.tq-wh-split');
			var cols = getComputedStyle(split).gridTemplateColumns.split(' ').length;
			var wantTwo = split.getBoundingClientRect().width >= 880 * 0.98 && $('.tq-chapter--ws').getBoundingClientRect().width > 880;
			ok(name + ': ' + (wantTwo ? 'two columns' : 'one column') + ' (area ' + Math.round($('.tq-chapter--ws').getBoundingClientRect().width) + 'px)', wantTwo ? cols === 2 : cols === 1, getComputedStyle(split).gridTemplateColumns);
		}
	}

	var mode = window.__teacher ? 'teacher' : (window.__previewMode ? 'preview' : 'learner');
	var run = /pos=/.test(Q) ? posRun : { learner: learnerRun, preview: previewRun, teacher: teacherRun }[mode];
	if (window.__prog) { run = progRun; }
	if (window.__longfb) { run = longRun; }
	if (/notready/.test(Q)) { run = notReadyRun; }
	if (/proj/.test(Q)) { run = projRun; }
	if (/lessons/.test(Q)) { run = lessonsRun; }
	if (/zoom/.test(Q)) { run = zoomRun; }
	if (/edge=/.test(Q)) { run = edgeRun; }
	if (/blocks/.test(Q)) { run = blocksRun; }
	if (/alldone/.test(Q)) {
		[15, 16, 17].forEach(function (id, i) { M.items[id].status = i === 1 ? 'submitted' : 'verified'; M.items[id].lock_version = 3; M.items[id].submission_id = 80 + i; M.items[id].saved_at = '2026-12-2' + (i + 1) + 'T10:00:00Z'; });
		run = allDoneRun;
	}
	if (/sub1/.test(Q)) { M.items[15].status = 'submitted'; M.items[15].lock_version = 2; M.items[15].submission_id = 90; M.items[15].saved_at = '2026-12-24T10:00:00Z'; }
	wait(900).then(run).catch(function (e) { ok('no exception', false, e && e.stack); }).then(function () { storage(); finish(); });

	/* ---------------- Learner (new) ---------------- */
	function learnerRun() {
		ok('menu present with the learner entries', !!navLink('home') && !!navLink('vault') && !!navLink('activities') && !!navLink('project') && !navLink('teacher'), $$('.tq-nav a').map(function (a) { return a.getAttribute('data-tq-nav'); }).join());
		var soon = $$('.tq-nav .tq-nav__link--soon');
		ok('Examination, My badges and Messages are dimmed "Opening soon" entries (not links)', soon.length === 3 && soon.every(function (n) { return n.tagName !== 'A' && n.getAttribute('aria-disabled') === 'true' && /Opening soon/.test(n.textContent); }), soon.map(function (n) { return n.tagName + ':' + txt(n); }).join('|'));
		ok('menu: logo "Tangnest" / "Thinking Quest" and captions', /Tangnest\s*Thinking Quest/.test(txt($('.tq-logo'))) && $$('.tq-nav__cap').map(txt).join('|') === 'Workspace|My learning|Progress|Course', $$('.tq-nav__cap').map(txt).join('|'));
		ok('menu: Back to course and Course lessons at the bottom', !!$('.tq-nav__foot a[href*="courses/computer-science"]') && (!LESSON || !!$('.tq-nav__foot [data-tq-course-lessons]')), '');
		ok('My chapter is the current entry', current() === 'home', current());
		ok('the menu has a label and the open button controls it', $('nav.tq-nav').getAttribute('aria-label') === 'Learner menu' && $('[data-tq-nav-open]').getAttribute('aria-controls') === $('nav.tq-nav').id);
		ok('top bar: learner first name, no Learner/Teacher switch', txt($('.tq-tb__name')) === 'Alex' && !$('[data-tq-switch]'), txt($('.tq-tb__name')));
		homeOrder('new learner');
		var btn = $('[data-tq-resume]');
		ok('new learner: hero button "Explore the Tool Vault" to #tq-vault', btn.getAttribute('data-tq-resume') === 'vault' && btn.getAttribute('href') === '#tq-vault' && /^Explore the Tool Vault$/.test(txt(btn)), btn.outerHTML.slice(0, 120));
		ok('new learner: count "0 of 10 verified", empty bar', txt($('[data-tq-ws-count]')) === '0 of 10 verified' && $('[data-tq-ws-bar]').getAttribute('aria-valuemax') === '10' && $('[data-tq-ws-bar] > div').style.width === '0%', txt($('[data-tq-ws-count]')));
		ok('new learner: pills Start, Locked, Locked with lock reasons', pill('activity-1') === 'Start' && pill('activity-2') === 'Locked' && pill('activity-3') === 'Locked' && sub('activity-2') === 'Submit Activity 1 first' && sub('activity-3') === 'Submit Activity 2 first' && sub('activity-1') === 'Drive For', [pill('activity-1'), pill('activity-2'), pill('activity-3'), sub('activity-2')].join('|'));
		ok('new learner: project pill Start (never Locked), small text says submitting waits', pill('project') === 'Start' && sub('project') === 'You can submit once all 3 activities are verified' && row('project').tagName === 'A' && row('project').getAttribute('href') === '#tq-project', pill('project') + '|' + sub('project'));
		ok('new learner: feedback empty text', txt($('.tq-wh-side .tq-wh-muted')) === 'Your conversations will appear here.' && !$('.tq-wh-row--fb'), txt($('.tq-wh-side .tq-wh-card')));
		var pick = $('[data-tq-chapter-pick]');
		var opts = pick ? Array.prototype.slice.call(pick.options) : [];
		ok('chapter selector: 6 chapters, 2-6 disabled "Not published yet"', opts.length === 6 && opts.filter(function (o) { return o.disabled; }).length === 5 && /Chapter 2 · Not published yet/.test(opts[1].text) && opts[0].selected, opts.map(function (o) { return o.text.trim() + (o.disabled ? '(d)' : ''); }).join('|'));
		pick.value = '2'; pick.dispatchEvent(new Event('change', { bubbles: true }));
		ok('chapter selector: an unpublished chapter cannot be chosen', pick.value === '1', pick.value);
		layout('home');
		if (narrow) {
			ok('phone: menu button visible in the top bar, menu hidden', visible($('.tq-tb [data-tq-nav-open]')) && !visible($('.tq-nav')), visible($('.tq-nav')));
		} else {
			ok('wide: no menu button in the top bar', !visible($('.tq-tb [data-tq-nav-open]')), '');
			if (LESSON) {
				ok('lesson: menu fixed at the left, 220px, full height', $('.tq-shell').parentNode === document.body && getComputedStyle($('.tq-nav')).position === 'fixed' && Math.round($('.tq-nav').getBoundingClientRect().width) === 220 && Math.round($('.tq-nav').getBoundingClientRect().bottom) === window.innerHeight, getComputedStyle($('.tq-nav')).position);
				ok('lesson: Tutor course sidebar hidden', !visible($('.tutor-learning-sidebar')), '');
				ok('lesson: top bar edge to edge right of the menu', Math.round($('.tq-tb').getBoundingClientRect().left) === 220 && Math.round($('.tq-tb').getBoundingClientRect().right) >= document.documentElement.clientWidth - 1, Math.round($('.tq-tb').getBoundingClientRect().left) + '..' + Math.round($('.tq-tb').getBoundingClientRect().right));
			} else {
				ok('another page: menu shown as a row at the top of the chapter (not fixed)', $('.tq-shell').parentNode !== document.body && getComputedStyle($('.tq-nav')).position !== 'fixed', $('.tq-shell').parentNode.className);
			}
		}
		ok('no position sent on My chapter', puts().length === 0, JSON.stringify(puts()));
		var p0;
		btn.click();
		return wait(900).then(function () {
			ok('hero button opens the Tool Vault', location.hash === '#tq-vault' && !!$('.tq-work'), location.hash);
			return openEntry('home');
		}).then(function () {
			return openEntry('vault');
		}).then(function () {
			var s = $('.tq-work');
			ok('Tool Vault opens from the menu', location.hash === '#tq-vault' && s && /My Coding Tools/.test(($('#tq-work-title') || {}).textContent || ''), location.hash);
			ok('Tool Vault: aria-current moves to the Vault', current() === 'vault', current());
			ok('Tool Vault screen is a region, not a modal dialog', s.getAttribute('role') === 'region' && !s.hasAttribute('aria-modal'), s.getAttribute('role') + '/' + s.getAttribute('aria-modal'));
			noOverlap('Tool Vault');
			var tools = $$('.tq-vault__tool');
			ok('Tool Vault: three tool cards, each with "Try it here:" under the example', tools.length === 3 && tools.every(function (t) { var tr = $('.tq-vt__try', t); return tr && txt($('.tq-vt__try-title', tr)) === 'Try it here:' && getComputedStyle(tr).borderTopStyle === 'solid'; }), tools.length);
			ok('Tool Vault: the 0.7.0 note and intro lines are gone', !$('.tq-vt__note') && !$('.tq-vt__intro'), '');
			var prompts = $$('.tq-vt__prompt');
			ok('Tool Vault: seven thinking prompts (closed panels)', prompts.length === 7 && prompts.every(function (p) { return !$('details', p).open; }), prompts.length);
			ok('Tool Vault: prompt panels drawn as #f1f7fa', prompts.length && getComputedStyle(prompts[0]).backgroundColor === 'rgb(241, 247, 250)', prompts.length && getComputedStyle(prompts[0]).backgroundColor);
			ok('Tool Vault: VEXcode VR link opens in a new tab', !!$$('.tq-vault__actions a').filter(function (a) { return /vr\.vex\.com/.test(a.href) && a.target === '_blank' && /noopener/.test(a.rel); })[0], $$('.tq-vault__actions a').map(function (a) { return a.href + ' ' + a.target + ' ' + a.rel; }).join());
			var box = $('.tq-vault__tool input[type="checkbox"]');
			var res0 = $$('.tq-vt__result')[0].textContent;
			box.click();
			var res1 = $$('.tq-vt__result')[0].textContent;
			ok('When Started example: unticking says nothing runs', res0 !== res1 && /Nothing moves/.test(res1), res0 + ' / ' + res1);
			var mm = $('.tq-vt__input');
			type(mm, '5000');
			ok('Drive For example: an out-of-range distance shows the range message', /2000/.test($$('.tq-vt__msg')[1].textContent), $$('.tq-vt__msg').map(function (m) { return m.textContent; }).join('|'));
			type(mm, '600');
			ok('Drive For example: 600 mm updates the result', /600/.test($$('.tq-vt__result')[1].textContent) && !$$('.tq-vt__msg')[1].textContent, $$('.tq-vt__result')[1].textContent);
			var deg = $$('.tq-vt__select').filter(function (x) { return /deg/.test(x.id); })[0];
			deg.value = '180'; deg.dispatchEvent(new Event('change', { bubbles: true }));
			ok('Turn For example: 180 degrees updates the result', /180/.test($$('.tq-vt__result')[2].textContent), $$('.tq-vt__result')[2].textContent);
			ok('Tool Vault examples saved no work', M.puts === 0, M.puts);
			layout('Tool Vault');
			return wait(400);
		}).then(function () {
			var v = puts().filter(function (p) { return p.body.kind === 'vault'; });
			ok('position saved for the Vault (kind vault, no key)', v.length >= 1 && v[0].body.key === '', JSON.stringify(puts()));
			return openEntry('activities');
		}).then(function () {
			ok('My activities opens the next activity (Activity 1 for a new learner)', location.hash === '#tq-activity-1' && !!$('.tq-a3__side'), location.hash);
			ok('My activities: current entry', current() === 'activities', current());
			var b = actList('Activity 1');
			ok('activity list: 3 activities, current marked, locks with reason', b.length === 3 && b[0].getAttribute('aria-current') === 'page' && /Locked: submit Activity 1 first/.test(b[1].textContent) && /Locked: submit Activity 2 first/.test(b[2].textContent), b.map(function (x) { return x.textContent; }).join('|'));
			ok('no My activities list page and no 0.7.0 row', !$('.tq-a3__side--page') && !$('.tq-a3__side--row') && !$('.tq-work--acts'), '');
			noOverlap('Activity 1');
			layout('Activity 1');
			b[1].click();
			return wait(700);
		}).then(function () {
			ok('one click on Activity 2 in the list moves there (locked card)', location.hash === '#tq-activity-2' && !!$('.tq-a3__card--locked'), location.hash);
			location.hash = '#tq-activities';
			return wait(1100);
		}).then(function () {
			ok('the old #tq-activities link still works (opens Activity 1)', location.hash === '#tq-activity-1' && !!$('.tq-a3__side'), location.hash);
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
			return wait(3500);
		}).then(function () {
			ok('the draft autosaved', M.puts > 0, M.puts);
			return openEntry('home');
		}).then(function () {
			ok('My chapter from a screen closes the screen and focuses the chapter title', !$('.tq-work') && active() === $('[data-tq-home-title]'), (active() && active().outerHTML.slice(0, 80)));
			ok('My chapter: current entry is My chapter', current() === 'home', current());
			ok('live: Activity 1 pill is Continue after the save', pill('activity-1') === 'Continue' && $('[data-tq-row-pill]', row('activity-1')).classList.contains('tq-wh-tag--continue'), pill('activity-1'));
			ok('live: Activity 2 still waits until Activity 1 is submitted (0.6.0 rule)', pill('activity-2') === 'Locked' && sub('activity-2') === 'Submit Activity 1 first', pill('activity-2') + '|' + sub('activity-2'));
			var btn2 = $('[data-tq-resume]');
			ok('live: hero button now "Continue where I left off" to the saved place', btn2.getAttribute('data-tq-resume') === 'place' && /Continue where I left off/.test(txt(btn2)) && /^#tq-activity-1$/.test(btn2.getAttribute('href')), btn2.outerHTML.slice(0, 120));
			btn2.click();
			return wait(1200);
		}).then(function () {
			ok('hero Continue reopens Activity 1', location.hash === '#tq-activity-1', location.hash);
			return openEntry('project');
		}).then(function () {
			ok('My project opens from the menu', /^#tq-(project|stage-1)$/.test(location.hash) && !!$('.tq-work'), location.hash);
			noOverlap('My project');
			layout('My project');
			return openEntry('home');
		}).then(function () {
			row('project').click();
			return wait(900);
		}).then(function () {
			ok('the project row opens My project', location.hash === '#tq-project' && !!$('.tq-work'), location.hash);
			location.hash = '#tq-stage-1';
			return wait(900);
		}).then(function () {
			ok('the old #tq-stage-1 (Go to My Goal) link still works', location.hash === '#tq-stage-1' && !!$('.tq-work'), location.hash);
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
			var b = $$('[data-tq-nav-open]').filter(visible)[0];
			b.click();
		}
		return wait(250).then(function () { a.click(); return wait(900); });
	}

	/* ---------------- Drawer (960px or less) ---------------- */
	function drawerRun() {
		var btn = $$('[data-tq-nav-open]').filter(visible)[0];
		btn.focus();
		btn.click();
		return wait(400).then(function () {
			ok('drawer: opens, aria-expanded true, scrim shown', document.body.classList.contains('tq-nav-open') && btn.getAttribute('aria-expanded') === 'true' && !$('[data-tq-nav-scrim]').hidden && visible($('.tq-nav')), btn.getAttribute('aria-expanded'));
			ok('drawer: 220px wide (or 86% of a narrow window)', Math.round($('.tq-nav').getBoundingClientRect().width) === Math.min(220, Math.floor(W * 0.86)), $('.tq-nav').getBoundingClientRect().width);
			ok('drawer: focus moves into the menu (close button)', $('.tq-nav').contains(active()) && active().hasAttribute('data-tq-nav-close'), active() && active().outerHTML.slice(0, 60));
			var cl = $('[data-tq-nav-close]').getBoundingClientRect();
			ok('drawer: the 44px close button sits inside the menu', cl.width >= 44 && cl.height >= 44 && cl.right <= $('.tq-nav').getBoundingClientRect().right + 0.5, cl.width + 'x' + cl.height + ' r=' + cl.right);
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
			ok('drawer: Esc closes it and focus returns to the menu button', !document.body.classList.contains('tq-nav-open') && active() === btn && btn.getAttribute('aria-expanded') === 'false', active() && active().outerHTML.slice(0, 60));
			ok('drawer: nothing left inert', !$$('[inert]').length, $$('[inert]').length);
			ok('drawer: the screen is still open behind', !!$('.tq-work'), '');
			btn.click();
			return wait(300);
		}).then(function () {
			$('[data-tq-nav-scrim]').click();
			return wait(300);
		}).then(function () {
			ok('drawer: a click on the scrim closes it', !document.body.classList.contains('tq-nav-open'), '');
			btn.click();
			return wait(300);
		}).then(function () {
			$('[data-tq-nav-close]').click();
			return wait(300);
		}).then(function () {
			ok('drawer: the close button closes it, focus back on the menu button', !document.body.classList.contains('tq-nav-open') && active() === btn, active() && active().outerHTML.slice(0, 60));
		});
	}

	/* ---------------- Resume (stored place) ---------------- */
	function posRun() {
		var want = (/pos=([a-z0-9-]+)/.exec(Q) || [])[1];
		var link = $('[data-tq-resume]');
		ok('saved place: hero button "Continue where I left off"', /Continue where I left off/.test(txt(link)) && link.getAttribute('data-tq-resume') === 'place', txt(link));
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

	/* ---------------- In progress, with feedback ---------------- */
	function progRun() {
		homeOrder('in progress');
		ok('in progress: pills Verified, Revise, Continue', pill('activity-1') === 'Verified' && pill('activity-2') === 'Revise' && pill('activity-3') === 'Continue', [pill('activity-1'), pill('activity-2'), pill('activity-3')].join('|'));
		ok('in progress: pill colours (verified green, revise red)', getComputedStyle($('[data-tq-row-pill]', row('activity-1'))).backgroundColor === 'rgb(222, 247, 236)' && getComputedStyle($('[data-tq-row-pill]', row('activity-2'))).color === 'rgb(173, 40, 68)', '');
		ok('in progress: project Continue (a stage has work), still waits for the activities', pill('project') === 'Continue' && /once all 3 activities are verified/.test(sub('project')), pill('project') + '|' + sub('project'));
		ok('in progress: count "1 of 10 verified" and a 10% bar', txt($('[data-tq-ws-count]')) === '1 of 10 verified' && $('[data-tq-ws-bar] > div').style.width === '10%', txt($('[data-tq-ws-count]')) + ' ' + $('[data-tq-ws-bar] > div').style.width);
		var fb = $$('.tq-wh-row--fb');
		ok('feedback: the learner\'s own two items, newest first', fb.length === 2 && /Turn left and right/.test(txt(fb[0])) && /Drive forward and reverse/.test(txt(fb[1])), fb.map(txt).join('|'));
		ok('feedback: "Teacher · " and the comment', /^Teacher · Synthetic note: add one more test/.test(txt($('small', fb[0]))), txt($('small', fb[0])));
		ok('feedback: another learner\'s note never shown', !/OTHER LEARNER NOTE/.test(document.body.textContent), '');
		ok('feedback: no empty text when there is feedback', !$('.tq-wh-side .tq-wh-muted'), '');
		var btn = $('[data-tq-resume]');
		ok('in progress: hero button continues to the saved place (Activity 3)', btn.getAttribute('data-tq-resume') === 'place' && btn.getAttribute('href') === '#tq-activity-3' && /Continue where I left off/.test(txt(btn)), btn.outerHTML.slice(0, 120));
		layout('in progress');
		fb[0].click();
		return wait(1000).then(function () {
			ok('a feedback row opens its item', location.hash === '#tq-activity-2' && !!$('.tq-work'), location.hash);
			return openEntry('home');
		}).then(function () {
			return openEntry('activities');
		}).then(function () {
			ok('My activities opens the activity to do next (Activity 2, sent back)', location.hash === '#tq-activity-2', location.hash);
			var b = actList('My activities (in progress)');
			ok('activity list keeps the real statuses and the tick', b.length === 3 && /Verified/.test(b[0].textContent) && /✓/.test($('.tq-a3__badge', b[0]).textContent) && /revision/i.test(b[1].textContent), b.map(function (x) { return x.textContent; }).join('|'));
			layout('My activities (in progress)');
			return openEntry('home');
		}).then(function () {
			var b2 = $('[data-tq-resume]');
			ok('hero follows the place saved on this visit (Activity 2)', b2.getAttribute('href') === '#tq-activity-2', b2.getAttribute('href'));
			b2.click();
			return wait(1200);
		}).then(function () {
			ok('hero Continue opens Activity 2', location.hash === '#tq-activity-2', location.hash);
		});
	}

	/* ---------------- All activities submitted or verified ---------------- */
	function allDoneRun() {
		ok('all done: pills repainted after load (Verified, Submitted, Verified)', pill('activity-1') === 'Verified' && pill('activity-2') === 'Submitted' && pill('activity-3') === 'Verified', [pill('activity-1'), pill('activity-2'), pill('activity-3')].join('|'));
		ok('all done: count 2 of 10', txt($('[data-tq-ws-count]')) === '2 of 10 verified', txt($('[data-tq-ws-count]')));
		return openEntry('activities').then(function () {
			ok('all done: My activities opens the last one used (the saved place, Activity 2)', location.hash === '#tq-activity-2', location.hash);
		});
	}

	/* ---------------- Long name and long feedback ---------------- */
	function longRun() {
		var name = $('.tq-tb__name');
		ok('long name shown whole', /Konstantinopoulou/.test(txt(name)), txt(name));
		ok('long name stays inside the top bar', name.getBoundingClientRect().right <= $('.tq-tb').getBoundingClientRect().right + 1, name.getBoundingClientRect().right);
		var fb = $('.tq-wh-row--fb small');
		ok('long feedback cut with an ellipsis (140 characters)', /…$/.test(txt(fb)) && txt(fb).length <= 'Teacher · '.length + 141, txt(fb).length);
		layout('long name and feedback');
		return openEntry('activities').then(function () {
			noOverlap('long name: screen');
			layout('long name: screen');
		});
	}

	/* ---------------- 200% zoom (half-width window) ---------------- */
	function zoomRun() {
		homeOrder('zoom');
		layout('zoom: My chapter');
		return openEntry('vault').then(function () {
			layout('zoom: Tool Vault');
			return openEntry('activities');
		}).then(function () {
			layout('zoom: activity');
			return narrow ? drawerRun() : null;
		});
	}

	/* ---------------- Preview ---------------- */
	function previewRun() {
		ok('preview: blue "Preview" box', /Preview\s*Nothing you type is saved\./.test(txt($('.tq-wh-box'))), txt($('.tq-wh-box')));
		ok('preview: every pill Start, no lock reasons', ['activity-1', 'activity-2', 'activity-3', 'project'].every(function (k) { return pill(k) === 'Start'; }) && sub('activity-2') === 'Turn For', ['activity-1', 'activity-2', 'activity-3', 'project'].map(pill).join('|'));
		ok('preview: no learner feedback (empty text)', !$('.tq-wh-row--fb') && txt($('.tq-wh-side .tq-wh-muted')) === 'Your conversations will appear here.', '');
		ok('preview: hero opens the Vault, count 0 of 10', $('[data-tq-resume]').getAttribute('data-tq-resume') === 'vault' && txt($('[data-tq-ws-count]')) === '0 of 10 verified', '');
		ok('preview: project row has no "waits" text', sub('project') === 'From My Goal to My Reflection', sub('project'));
		ok('preview (admin): no Learner/Teacher switch', !$('[data-tq-switch]'), '');
		homeOrder('preview');
		layout('preview home');
		return openEntry('vault').then(function () {
			return openEntry('activities');
		}).then(function () {
			ok('preview: My activities opens Activity 1', location.hash === '#tq-activity-1', location.hash);
			actList('preview Activity 1');
			$$('.tq-a3__side-btn')[1].click();
			return wait(900);
		}).then(function () {
			window.dispatchEvent(new Event('pagehide'));
			document.dispatchEvent(new Event('visibilitychange'));
			return wait(5500);
		}).then(function () {
			ok('preview: no position request at all (vault, activities, activity, page leave)', !(M.positions || []).length, JSON.stringify(M.positions));
			return openEntry('home');
		}).then(function () {
			row('project').click();
			return wait(900);
		}).then(function () {
			ok('preview: the project row opens My project', location.hash === '#tq-project' && !!$('.tq-work'), location.hash);
			location.hash = '#tq-stage-1';
			return wait(900);
		}).then(function () {
			ok('preview: #tq-stage-1 opens stage 1', location.hash === '#tq-stage-1' && !!$('.tq-work'), location.hash);
			layout('preview stage 1');
			ok('preview: still no position request', !(M.positions || []).length, JSON.stringify(M.positions));
		});
	}

	/* ---------------- Teacher ---------------- */
	function teacherRun() {
		var rev = navLink('teacher');
		ok('teacher: Teaching → Review work entry', !!rev && /Review work/.test(rev.textContent), $$('.tq-nav a').map(function (a) { return txt(a); }).join('|'));
		var sw = $$('.tq-chapter [data-tq-switch]');
		ok('teacher: Learner/Teacher switch shown, Learner current', sw.length === 2 && sw[0].getAttribute('aria-current') === 'page' && !sw[1].hasAttribute('aria-current'), sw.map(function (a) { return txt(a) + ':' + a.getAttribute('aria-current'); }).join());
		ok('teacher: switch colours (current turquoise)', getComputedStyle(sw[0]).backgroundColor === 'rgb(6, 213, 217)', getComputedStyle(sw[0]).backgroundColor);
		homeOrder('teacher');
		layout('teacher home');
		sw[1].click();
		return wait(1000).then(function () {
			ok('teacher: the switch opens the teacher page', location.hash === '#tq-teacher' && $('.tq-work').classList.contains('tq-work--teacher'), location.hash);
			var sw2 = $$('.tq-work [data-tq-switch]');
			ok('teacher page: the switch in its top bar marks Teacher', sw2.length === 2 && sw2[1].getAttribute('aria-current') === 'page' && !sw2[0].hasAttribute('aria-current'), sw2.map(function (a) { return a.getAttribute('aria-current'); }).join());
			ok('teacher: current entry is Review work', current() === 'teacher', current());
			noOverlap('teacher page');
			layout('teacher page');
			sw2[0].click();
			return wait(900);
		}).then(function () {
			ok('teacher: Learner in the switch returns to My chapter', !$('.tq-work') && current() === 'home', location.hash);
			return wait(5500);
		}).then(function () {
			ok('teacher: no position request', !(M.positions || []).length, JSON.stringify(M.positions));
		});
	}

	/* ---------------- Project open (all activities verified) ---------------- */
	function projRun() {
		ok('project open: no "waits" text, project pill Start', sub('project') === 'From My Goal to My Reflection' && pill('project') === 'Start', sub('project'));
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
		if (narrow) { $$('[data-tq-nav-open]').filter(visible)[0].click(); }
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
				$('.tq-wh-hero').click();
				return wait(300);
			}).then(function () {
				ok('lesson: a click outside closes the course list', !visible(side), '');
			});
		});
	}

	/* ---------------- Just above / below the 950px switch ---------------- */
	function edgeRun() {
		var expect = /edge=left/.test(Q) ? 'left' : 'row';
		return openEntry('activities').then(function () {
			actList('switch ' + expect, expect);
			layout('switch ' + expect);
		});
	}

	/* ---------------- Activity 3, step 3, five block rows ---------------- */
	function blocksRun() {
		location.hash = '#tq-activity-3';
		return wait(1000).then(function () {
			var tabs = $$('.tq-a3__tabs:not(.tq-a3__tabs--sub) [role="tab"]');
			if (tabs[2]) { tabs[2].click(); }
			return wait(600);
		}).then(function () {
			function fill() {
				$$('.tq-a3__select--op').forEach(function (sel, i) {
					if (!sel.value && sel.options.length > 1) { var longest = 1; for (var k = 1; k < sel.options.length; k++) { if (sel.options[k].text.length > sel.options[longest].text.length) { longest = k; } } sel.value = sel.options[(i % 2) ? 1 : longest].value; sel.dispatchEvent(new Event('change', { bubbles: true })); }
				});
				$$('.tq-a3__num').forEach(function (n) { if (!n.value) { n.value = '400'; n.dispatchEvent(new Event('input', { bubbles: true })); } });
			}
			fill();
			for (var g = 0; g < 8 && $$('.tq-a3__line').length < 5; g++) { var add = $('.tq-a3__btn--add'); if (!add || add.disabled) { break; } add.click(); fill(); }
			fill();
			var lines = $$('.tq-a3__line');
			ok('Activity 3 step 3: five block rows', lines.length === 5, lines.length);
			var card = lines.length ? lines[0].closest('.tq-a3__card') : null;
			var bad = [];
			lines.forEach(function (l, i) {
				[l].concat($$('*', l)).forEach(function (n) { if (!visible(n) || n.closest('svg')) { return; } if (!inside(n, card) || (n.children.length === 0 && clipped(n) && n.tagName !== 'SELECT')) { bad.push(i + ':' + (n.className || n.tagName) + '@' + Math.round(n.getBoundingClientRect().right)); } });
				$$('select', l).forEach(function (sel) { if (sel.getBoundingClientRect().width < 60) { bad.push(i + ':narrow select ' + Math.round(sel.getBoundingClientRect().width)); } });
			});
			ok('block rows: every menu, number and button inside the card, nothing cut off', !!card && !bad.length, bad.slice(0, 6).join(', '));
			var btns = $$('.tq-a3__line button').filter(visible);
			ok('block rows: row buttons still clickable size (at least 32px)', btns.every(function (x) { var r = x.getBoundingClientRect(); return r.width >= 32 && r.height >= 32; }), btns.map(function (x) { return Math.round(x.getBoundingClientRect().width) + 'x' + Math.round(x.getBoundingClientRect().height); }).slice(0, 6).join());
			actList('Activity 3 block rows');
			layout('Activity 3 block rows');
		});
	}

	/* ---------------- Below schema 12 ---------------- */
	function notReadyRun() {
		ok('schema 11: no learner menu, no 0.7.1 home, the 0.6.0 topbar and home are back', !$('.tq-shell') && !$('.tq-wh') && !$('.tq-tb') && !!$('.tq-topbar') && !!$('.tq-pagehead') && !document.body.classList.contains('tq-ws-on'), '');
		location.hash = '#tq-activity-1';
		return wait(900).then(function () {
			ok('schema 11: Activity 1 opens with the 0.6.0 activity list', !!$('.tq-a3__side') && !$('.tq-a3__side--row'), '');
			actList('schema 11 Activity 1');
			location.hash = '#tq-activities';
			return wait(600);
		}).then(function () {
			ok('schema 11: #tq-activities is not a screen', !$('.tq-work') || !$('.tq-work--acts'), '');
			ok('schema 11: no position request', !(M.positions || []).length, '');
		});
	}
}());
