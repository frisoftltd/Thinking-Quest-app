// Drives work.js through the scenarios and writes the results into <pre id="tq-results">.
(function () {
	var results = [];
	var M = window.__mock;
	function ok(name, cond, detail) { console.log((cond ? 'PASS ' : 'FAIL ') + name); results.push((cond ? 'PASS  ' : 'FAIL  ') + name + (cond ? '' : '  -> ' + detail)); }
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function $(sel) { return document.querySelector(sel); }
	function $$(sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); }
	function type(node, text) { node.value = text; node.dispatchEvent(new Event('input', { bubbles: true })); }
	function key(k, shift) { document.dispatchEvent(new KeyboardEvent('keydown', { key: k, shiftKey: !!shift, bubbles: true })); }
	function status() { var s = $('.tq-work .tq-work__status'); return s ? s.textContent : '(none)'; }
	function msg() { var s = $('.tq-work .tq-work__savebar .tq-work__message'); return s ? s.textContent : ''; }
	function btn(text) { return $$('.tq-work button').filter(function (b) { return b.textContent.trim() === text; }); }
	function finish() {
		var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = results.join('\n') + '\n' + results.filter(function (r) { return r.indexOf('PASS') === 0; }).length + ' of ' + results.length + ' checks passed.';
		document.body.appendChild(pre);
	}
	var preview = !!window.__previewMode;
	var notReady = !document.querySelector('[data-tq-work]');
	var run = notReady ? notReadyRun : (preview ? previewRun : learnerRun);
	function tabs(scope) { return $$(scope + ' .tq-topbar .tq-tab').map(function (t) { return t.textContent.replace(/\s+/g, ' ').trim(); }); }
	function counts() { return $$('[data-tq-count="verified"]').map(function (n) { return n.textContent; }).join(','); }
	function notReadyRun() {
		ok('not ready: no activity links, no Explore button', !$('a[href^="#tq-activity"]'));
		ok('not ready: three rows say Opening soon', $$('.tq-row .tq-pill').length === 3 && $$('.tq-row .tq-pill').every(function (p) { return p.textContent === 'Opening soon'; }));
		ok('not ready: Tool Vault tab disabled', /Tool Vault, Opening soon/.test(tabs('.tq-chapter').join('|')) && !$('a[href="#tq-vault"]'));
		location.hash = '#tq-activity-1';
		return wait(300).then(function () { ok('not ready: no screen opens', !$('.tq-work')); });
	}
	wait(400).then(run).catch(function (e) { ok('no exception', false, e && e.stack); }).then(finish);

	function previewRun() {
		location.hash = '#tq-activity-1';
		return wait(400).then(function () {
			ok('preview: screen open', !!$('.tq-work'));
			ok('preview (0.5.0 Q8): no Teacher tab for an administrator without private access', !/Teacher/.test(tabs('.tq-chapter').join('|')), tabs('.tq-chapter').join('|'));
			ok('preview: activity screen has the V1.5 header, no Thinking Quest bar', !!$('.tq-work > .tq-work__bar') && !$('.tq-work .tq-topbar'));
			var pv = $('.tq-work .tq-work__preview'), pn = $('.tq-work .tq-work__nav--top');
			ok('preview: note sits below the top row with a gap, rounded', pv && pn && pv.getBoundingClientRect().top - pn.getBoundingClientRect().bottom >= 12 && parseFloat(getComputedStyle(pv).borderTopLeftRadius) >= 10, pv && pn && (pv.getBoundingClientRect().top - pn.getBoundingClientRect().bottom));
			ok('preview: banner on the home', $('.tq-chapter .tq-preview').textContent === 'Preview. Nothing you type is saved.');
			ok('preview: badge eyebrow without a name', $('.tq-badges .tq-eyebrow').textContent === 'Level 1 of 6');
			ok('preview: no status pills on the rows', !$('.tq-row [data-tq-status]') && $$('.tq-row a.tq-btn').length === 3);
			ok('preview: banner on the activity screen', ($('.tq-work .tq-work__preview') || {}).textContent === 'Preview: nothing is saved.', ($('.tq-work .tq-work__preview') || {}).textContent);
			ok('preview: no save bar', !$('.tq-work .tq-work__savebar'));
			ok('0.3.6 preview: evidence box shown, picker disabled, note Preview: nothing is saved', !!$('.tq-work__filebox') && $('#tq-file-activity-1').disabled && ($('.tq-work__filebox .tq-work__preview') || {}).textContent === 'Preview: nothing is saved.' && /No file selected yet/.test($('.tq-work__filestate').textContent));
			ok('preview: Next works', btn('Next Activity →').every(function (b) { return !b.disabled; }) && btn('Next Activity →').length === 2);
			type($('#tq-q-activity-1-0'), 'typing in preview');
			return wait(2500);
		}).then(function () {
			ok('preview: nothing saved', M.puts === 0 && M.posts === 0 && M.files === 0, M.log.join(','));
			btn('Next Activity →')[0].click();
			return wait(300);
		}).then(function () {
			ok('preview: next opens activity 2', location.hash === '#tq-activity-2' && /Turn For/.test($('#tq-work-title').textContent), location.hash);
		});
	}

	function pick(name, bytes) {
		var input = $('#tq-file-activity-1');
		var dt = new DataTransfer();
		dt.items.add(new File([bytes], name));
		input.files = dt.files;
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}
	function fstate() { return ($('.tq-work__filestate') || {}).textContent || ''; }
	function fmsg() { return ($('.tq-work__filemsg') || {}).textContent || ''; }
	function fileFlow() {
		var sent = M.files, typed = $('#tq-q-activity-1-0').value;
		pick('notes.gif', 'GIF89a');
		return wait(200).then(function () {
			ok('0.3.6 wrong type: message, nothing sent', M.files === sent && /\.vrblocks/.test(fmsg()) && fstate() === 'No file selected yet', fmsg());
			pick('huge.png', new Uint8Array(5242881));
			return wait(200);
		}).then(function () {
			ok('0.3.6 too big: message with the limit, nothing sent', M.files === sent && /5 MB/.test(fmsg()), fmsg());
			pick('shot.png', '\x89PNG');
			ok('0.3.6 uploading: picker disabled while busy', $('#tq-file-activity-1').disabled && /Uploading/.test(fstate()), fstate());
			return wait(500);
		}).then(function () {
			ok('0.3.6 upload: name, size and Remove shown, message cleared', /shot\.png/.test(fstate()) && btn('Remove').length === 1 && fmsg() === '', fstate() + ' / ' + fmsg());
			ok('0.3.6 upload: Remove button names the file for screen readers', btn('Remove')[0].getAttribute('aria-label') === 'Remove shot.png');
			ok('0.3.6 upload: typed text untouched', $('#tq-q-activity-1-0').value === typed);
			pick('route.vrblocks.txt', '{"mode":"Blocks"}');
			return wait(500);
		}).then(function () {
			ok('0.3.6 replace: Safari .vrblocks.txt shown as route.vrblocks', /route\.vrblocks/.test(fstate()) && !/shot\.png/.test(fstate()), fstate());
			// Catch the hidden link instead of starting a real download (headless Edge stalls on it).
			var realClick = HTMLAnchorElement.prototype.click, caught = null;
			HTMLAnchorElement.prototype.click = function () { caught = { href: this.href, name: this.download, inBody: document.body.contains(this) }; };
			$('.tq-work__filename').click();
			return wait(300).then(function () { HTMLAnchorElement.prototype.click = realClick; return caught; });
		}).then(function (caught) {
			ok('0.3.6 download goes through the REST route with the nonce', M.blobs === 1 && M.log.indexOf('GET files/2') !== -1, M.log.slice(-3).join(','));
			ok('0.3.6 download: in-memory blob link named after the file, removed afterwards', !!caught && /^blob:/.test(caught.href) && caught.name === 'route.vrblocks' && !$('a[download]'), JSON.stringify(caught));
			btn('Remove')[0].click();
			return wait(500);
		}).then(function () {
			ok('0.3.6 remove: back to No file selected yet, focus on the picker', fstate() === 'No file selected yet' && document.activeElement === $('#tq-file-activity-1'), fstate());
			pick('route.vrblocks', '{"mode":"Blocks"}');
			return wait(500);
		}).then(function () {
			ok('0.3.6 one request at a time with files too', M.maxInflight === 1, M.maxInflight);
			ok('0.3.6 no file data in localStorage', window.localStorage.length === 0);
		});
	}

	function learnerRun() {
		var top = $('.tq-chapter > .tq-topbar');
		ok('top bar: first thing in the panel', !!top && top === $('.tq-chapter').firstElementChild);
		ok('top bar: brand', top.querySelector('.tq-topbar__brand').textContent === '✦ TANGNEST THINKING QUEST');
		ok('top bar: tabs for a learner (no Teacher)', tabs('.tq-chapter').join('|') === '🏠 Chapter 1|🎒 Tool Vault|📝 Exam, Opening soon|🏅 Badges, Opening soon', tabs('.tq-chapter').join('|'));
		ok('top bar: locked tabs show a lock icon, a tooltip and screen-reader text, no visible Opening soon', $$('.tq-chapter .tq-tab--locked').length === 2 && $$('.tq-chapter .tq-tab--locked').every(function (b) { return b.getAttribute('aria-disabled') === 'true' && b.title === 'Opening soon' && !!b.querySelector('svg.tq-tab__lock[aria-hidden="true"]') && b.querySelector('.tq-tab__sr').textContent === ', Opening soon' && b.querySelector('.tq-tab__sr').getBoundingClientRect().width <= 1; }));
		ok('top bar: brand keeps the star, text in its own span', !!$('.tq-chapter .tq-topbar__star') && /TANGNEST/.test($('.tq-chapter .tq-topbar__brand-text').textContent));
		ok('top bar: Chapter 1 is current', top.querySelector('[aria-current="page"]').textContent.indexOf('Chapter 1') !== -1);
		ok('top bar: Exam and Badges disabled', $$('.tq-chapter .tq-topbar [aria-disabled="true"]').length === 2);
		ok('top bar: sticky on a wide window', getComputedStyle(top).position === 'sticky');
		ok('top bar: live verified count after load (activity 3 verified)', top.querySelector('.tq-topbar__xp').textContent === '1 / 3 verified', top.querySelector('.tq-topbar__xp').textContent);
		ok('header: eyebrow (shown in capitals)', $('.tq-pagehead .tq-eyebrow').textContent === 'Foundation Programme 2027 · Chapter 01' && getComputedStyle($('.tq-pagehead .tq-eyebrow')).textTransform === 'uppercase');
		ok('header: title, line, Ages pill', $('.tq-pagehead h2').textContent === 'I Can Control a Robot' && /^Think clearly → Communicate clearly/.test($('.tq-pagehead__line').textContent) && $('.tq-pagehead .tq-pill').textContent === 'Ages 11–14');
		ok('hero: START HERE · GRID MAP and three lines', $('.tq-start .tq-eyebrow').textContent === 'Start here · Grid Map' && $('.tq-start__title').innerHTML === 'Build a plan.<br>Run the code.<br>Explain the result.');
		ok('hero: Explore Activity 1 button', ($('.tq-start__actions a') || {}).textContent === 'Explore Activity 1 →');
		ok('0.3.2: hero and progress stack on a 1000 px panel (side by side from 1150 px, see widths)', getComputedStyle($('.tq-intro')).gridTemplateColumns.split(' ').length === 1, getComputedStyle($('.tq-intro')).gridTemplateColumns);
		ok('progress: three boxes', $$('.tq-metric').map(function (m) { return m.textContent; }).join('|') === '1/3Activities verified|–Exam submitted|0/7Project stages verified', $$('.tq-metric').map(function (m) { return m.textContent; }).join('|'));
		ok('progress: both V1.5 texts', /see your teacher's feedback/.test($('.tq-progress .tq-small').textContent) && /journey begins here/.test($('.tq-progress .tq-soft-note').textContent));
		ok('badges: first name, level, title, 5 grey icons', $('.tq-badges .tq-eyebrow').textContent === 'Alex · Level 1 of 6' && $('.tq-badges__title').textContent.trim() === 'My Thinking Badges · 0/5' && $$('.tq-medal').length === 5 && getComputedStyle($('.tq-medal')).filter.indexOf('grayscale') !== -1);
		ok('badges: display only (no buttons)', !$('.tq-badges button, .tq-badges a'));
		ok('no robot hero, no greeting, no Tool Vault card', !$('.tq-hero') && !$('.tq-vault-card') && document.body.textContent.indexOf('Hi Alex') === -1);
		ok('home: three phase headings in order', $$('.tq-sectionhead__title').map(function (h) { return h.textContent; }).join(' | ') === 'Phase 1 · Learn & Practice | Phase 2 · My Final Project | Phase 3 · Chapter Examination', $$('.tq-sectionhead__title').map(function (h) { return h.textContent; }).join(' | '));
		ok('rows: number, icon, title, goal, tag, pill, Open', $$('.tq-row').length === 3 && $('.tq-row__num').textContent === '1' && $$('.tq-tag').map(function (t) { return t.textContent; }).join('|') === 'Guided Practice|Guided Practice|Thinking Challenge' && $$('.tq-row a.tq-btn').length === 3 && /^Open →/.test($('.tq-row a.tq-btn').textContent));
		ok('rows: live pill colour (activity 3 Verified, green)', $('[data-tq-status="activity-3"]').textContent === 'Verified' && $('[data-tq-status="activity-3"]').className === 'tq-status tq-status--verified');
		ok('project card (0.4.0): locked note, Open disabled, Explore project link', /^🔒 Complete teacher verification of all three activities to unlock the chapter project\. You can explore the stages and save drafts now\.$/.test($('.tq-phase--project .tq-soft-note').textContent) && $('.tq-phase--project button').disabled && $('.tq-phase--project button').textContent === 'Open My Final Project →' && $('.tq-phase--project a').getAttribute('href') === '#tq-project');
		ok('exam card: V1.5 text, button disabled Opening soon', /^Four multiple-choice/.test($('.tq-phase--exam .tq-panel p').textContent) && $('.tq-phase--exam button').disabled && !$('.tq-phase--exam a'));
		ok('Signed in as kept', /Signed in as/.test($('.tq-details').textContent));
		// Staging: something raises the admin bar above our screen. Reproduce it for this run.
		var fakeBar = document.getElementById('wpadminbar');
		if (!fakeBar) { // The plain page has none: add a WordPress-like 32/46 px fixed bar.
			fakeBar = document.createElement('div');
			fakeBar.id = 'wpadminbar';
			fakeBar.style.cssText = 'position:fixed;top:0;left:0;right:0;height:' + (window.innerWidth <= 782 ? 46 : 32) + 'px;background:#1d2327';
			document.body.appendChild(fakeBar);
		}
		fakeBar.style.zIndex = '1000000';
		$('.tq-row a[href="#tq-activity-1"]').click();
		return wait(400).then(function () {
			var screen = $('.tq-work');
			ok('screen: added directly under body', screen && screen.parentNode === document.body);
			var wbar = $('.tq-work > .tq-work__bar');
			var parts = wbar ? Array.prototype.map.call(wbar.firstElementChild.children, function (n) { return n.textContent; }) : [];
			ok('header: V1.5 header first, Back | Activity 1 | title, no Thinking Quest bar', !!wbar && wbar === screen.firstElementChild && parts[0] === '← Back' && parts[1] === 'Activity 1' && parts[2] === $('#tq-work-title').textContent.replace(/^\S+ /, '') && !$('.tq-work .tq-topbar'), parts.join(' | '));
			var ab = document.getElementById('wpadminbar').getBoundingClientRect();
			ok('admin bar: screen starts right below it', Math.abs(screen.getBoundingClientRect().top - ab.bottom) < 1, screen.getBoundingClientRect().top + ' vs ' + ab.bottom);
			var hb = wbar.getBoundingClientRect();
			var hit = document.elementFromPoint(hb.left + hb.width / 2, hb.top + 2);
			ok('admin bar: header fully visible even with a raised admin bar', hb.top >= ab.bottom - 0.5 && !!hit && wbar.contains(hit), hit && hit.outerHTML.slice(0, 60));
			ok('header: centred in 920 px', Math.abs(wbar.firstElementChild.getBoundingClientRect().width - Math.min(920, hb.width)) < 1, wbar.firstElementChild.getBoundingClientRect().width);
			var q0 = $('.tq-work__question');
			ok('thinking: intro line, pill tag, bold question, hint without "Hint:", placeholder', /^Write before or after running VEXcode VR/.test((q0 ? q0.parentNode.querySelector('.tq-work__note') : {}).textContent || '') && /^QUESTION 1\.1 · /.test(q0.querySelector('.tq-work__tag').textContent) && !/Hint/.test(q0.querySelector('.tq-work__qhint').textContent) && $('#tq-q-activity-1-0').placeholder === 'Write a clear, short response...', q0 && q0.querySelector('.tq-work__tag').textContent);
			ok('ideas: each in a bordered row with a round check', $$('.tq-work__idea').length > 0 && $$('.tq-work__idea').every(function (li) { return li.querySelector('.tq-work__check').textContent === '✓' && parseFloat(getComputedStyle(li).borderTopWidth) > 0; }));
			ok('steps: arrows between chips, hidden from screen readers', $$('.tq-work__arrow').length === $$('.tq-work__chip').length - 1 && $$('.tq-work__arrow').every(function (a) { return a.getAttribute('aria-hidden') === 'true'; }));
			var ml = $$('.tq-work__links a');
			ok('mission: turquoise filled + white outlined buttons', ml.length === 2 && /tq-work__btn--cyan/.test(ml[0].className) && !/--cyan/.test(ml[1].className) && getComputedStyle($('.tq-work__section--mission')).borderLeftWidth === '5px');
			ok('route: map shown from the start with the start line', !!$('.tq-route__svg polygon') && !$('.tq-route__svg path') && $('.tq-route__result').textContent === 'Start: (0, 0), facing north. Add blocks and select Run.', $('.tq-route__result').textContent);
			ok('route: labels kept for screen readers only', ['type', 'dir', 'amount'].every(function (k) { var l = $('label[for="tq-route-activity-1-' + k + '"] .tq-work__sr'); return l && l.getBoundingClientRect().width <= 1; }));
			var rm = $('.tq-route__map').getBoundingClientRect(), rb = $('.tq-route__build').getBoundingClientRect();
			ok('route: map left, controls right (wide) / stacked (narrow)', window.innerWidth > 784 ? (rb.left > rm.right && Math.abs(rb.top - rm.top) < 2) : rb.top >= rm.bottom, [window.innerWidth, rm.right, rb.left, rm.bottom, rb.top].join(','));
			ok('evidence: V1.5 note', /^Your teacher will check the evidence/.test(($('.tq-work__soft') || {}).textContent || ''));
			var fb = $('.tq-work__filebox'), ev = $('#tq-evidence-activity-1');
			ok('0.3.6 evidence box: under the reflection box, before the amber note', !!fb && !!ev && (ev.compareDocumentPosition(fb) & 4) && (fb.compareDocumentPosition($('.tq-work__soft')) & 4));
			var fcs = fb && getComputedStyle(fb);
			ok('0.3.6 evidence box: dashed turquoise border, light background', fcs && fcs.borderTopStyle === 'dashed' && fcs.borderTopColor === 'rgb(139, 201, 202)' && fcs.backgroundColor === 'rgb(241, 251, 251)', fcs && [fcs.borderTopStyle, fcs.borderTopColor, fcs.backgroundColor].join(' '));
			ok('0.3.6 evidence box: heading, attach text, picker with label, No file selected yet', /📎\s*Evidence/.test(fb.querySelector('.tq-work__filehead').textContent) && /VEXcode VR project/.test(fb.textContent) && !!$('#tq-file-activity-1') && $('#tq-file-activity-1').type === 'file' && !!$('label[for="tq-file-activity-1"]') && $('.tq-work__filestate').textContent === 'No file selected yet', fb && fb.textContent);
			ok('0.3.6 picker: accept list, described by the attach text, enabled for a draft', $('#tq-file-activity-1').accept === '.vrblocks,.vrpython,.png,.jpg,.jpeg,.webp,.txt' && $('#tq-file-activity-1').getAttribute('aria-describedby') === 'tq-file-activity-1-help' && !$('#tq-file-activity-1').disabled);
			ok('0.3.6 picker: 44 px tall', $('#tq-file-activity-1').getBoundingClientRect().height >= 44, $('#tq-file-activity-1').getBoundingClientRect().height);
			var sb = $('.tq-work__savebar'), nb = $('.tq-work__nav--bottom');
			ok('0.3.6 order: Activities/Next row above the save bar, save bar last', !!sb && !!nb && nb.nextElementSibling === sb && sb === sb.parentNode.lastElementChild, sb && sb.parentNode.lastElementChild.className);
			var scs = sb && getComputedStyle(sb);
			ok('0.3.6 save bar: sticky bottom, white, top border, shadow', scs.position === 'sticky' && scs.bottom === '0px' && scs.backgroundColor === 'rgb(255, 255, 255)' && parseFloat(scs.borderTopWidth) >= 1 && scs.boxShadow !== 'none', [scs.position, scs.bottom, scs.backgroundColor, scs.borderTopWidth, scs.boxShadow].join(' '));
			var col = $('.tq-work__section').getBoundingClientRect(), sr = sb.getBoundingClientRect();
			ok('0.3.6 save bar: lined up with the cards (V1.5)', Math.abs(sr.left - col.left) < 1 && Math.abs(sr.right - col.right) < 1, [sr.left, col.left, sr.right, col.right].join(','));
			ok('0.3.6 save bar: pinned to the bottom of the screen while scrolling', Math.abs(sr.bottom - screen.getBoundingClientRect().bottom) < 1.5, sr.bottom + ' vs ' + screen.getBoundingClientRect().bottom);
			ok('0.3.6 buttons 44 px', $$('.tq-work__savebar button:not([hidden])').every(function (b) { return b.getBoundingClientRect().height >= 44; }));
			ok('0.3.6 scroll padding follows the bar height', Math.abs(parseFloat(getComputedStyle(screen).scrollPaddingBottom) - (sb.offsetHeight + 12)) < 1, getComputedStyle(screen).scrollPaddingBottom + ' vs ' + sb.offsetHeight);
			screen.scrollTop = screen.scrollHeight;
			var lastNav = nb.getBoundingClientRect(), sb2 = sb.getBoundingClientRect();
			ok('0.3.6 scrolled to the end: the bar covers nothing (nav row fully above it)', lastNav.bottom <= sb2.top + 0.5, lastNav.bottom + ' vs ' + sb2.top);
			screen.scrollTop = 0;
			ok('screen: focus moved to the title', document.activeElement && document.activeElement.id === 'tq-work-title', document.activeElement && document.activeElement.outerHTML.slice(0, 80));
			ok('screen: kicker', ($('.tq-work__kicker') || {}).textContent === 'Activity 1 of 3 · Guided Practice', ($('.tq-work__kicker') || {}).textContent);
			ok('screen: section order', $$('.tq-work__h3').map(function (h) { return h.textContent; }).join(' | ') === '🎯 Your mission | Learn the Idea | My Thinking · Two Formative Questions | Try Your Robot Route | My Evidence & Reflection', $$('.tq-work__h3').map(function (h) { return h.textContent; }).join(' | '));
			var links = $$('.tq-work__links a');
			ok('screen: two links, new tab, rel noopener', links.length === 2 && links.every(function (a) { return a.target === '_blank' && a.rel === 'noopener'; }) && /Official VEX Activity/.test(links[0].textContent) && /Launch VEXcode VR/.test(links[1].textContent));
			ok('screen: evidence label and placeholder', $('label[for="tq-evidence-activity-1"]').textContent === 'What did your VEXcode VR program show?' && $('#tq-evidence-activity-1').placeholder === 'Expected... Observed... If different, I changed...');
			ok('screen: every textarea has a label', $$('.tq-work textarea').every(function (t) { return !!$('label[for="' + t.id + '"]'); }));
			ok('nav: Next disabled before submit (top and bottom)', btn('Next Activity →').length === 2 && btn('Next Activity →').every(function (b) { return b.disabled; }));
			ok('nav: Activities button top and bottom', btn('← Activities').length === 2);
			ok('save label empty before typing', status() === '', status());
			type($('#tq-q-activity-1-0'), 'I predict it drives forward.');
			return wait(700);
		}).then(function () {
			ok('autosave: not before 1.5 s', M.puts === 0 && status() === 'Changes not saved yet', M.puts + ' ' + status());
			return wait(1400);
		}).then(function () {
			ok('autosave: one save after typing stops', M.puts === 1, M.puts);
			ok('autosave: "Saved at HH:MM" only after the server confirmed', /^Saved at \d\d:\d\d$/.test(status()), status());
			ok('home: label Draft after first save', $('[data-tq-status="activity-1"]').textContent === 'Draft');
			ok('save bar: status pill Draft beside the Saved at text', ($('.tq-work__pill') || {}).textContent === 'Draft' && $('.tq-work__pill').parentNode === $('.tq-work__status').parentNode, ($('.tq-work__pill') || {}).textContent);
			// Route tool.
			var amount = $('#tq-route-activity-1-amount');
			ok('route: defaults 200 mm', amount.value === '200');
			type(amount, '400');
			btn('+ Add block')[0].click();
			var typeSel = $('#tq-route-activity-1-type');
			typeSel.value = 'turn'; typeSel.dispatchEvent(new Event('change'));
			ok('route: turn default 90 degrees', amount.value === '90');
			btn('+ Add block')[0].click();
			typeSel.value = 'drive'; typeSel.dispatchEvent(new Event('change'));
			btn('+ Add block')[0].click();
			ok('route: list starts with When Started, 3 blocks', $$('.tq-route__block').map(function (b) { return b.firstChild.textContent || b.textContent; })[0] === 'When Started' && $$('.tq-route__block').length === 4);
			btn('▶ Run route')[0].click();
			ok('route: text result', $('.tq-route__result').textContent === 'End position: (200 mm east, 400 mm north), heading 90° clockwise from north. 3 block(s).', $('.tq-route__result').textContent);
			ok('route: drawing', !!$('.tq-route__svg path') && !!$('.tq-route__svg polygon'));
			type(amount, '2001');
			btn('+ Add block')[0].click();
			ok('route: 2001 mm refused with a message', $$('.tq-route__block').length === 4 && /1 to 2000/.test($$('.tq-route .tq-work__message')[0].textContent), $$('.tq-route .tq-work__message')[0].textContent);
			return wait(2000);
		}).then(function () {
			ok('route saved with the draft', M.items[15].draft.route.length === 3, JSON.stringify(M.items[15].draft.route));
			ok('one request at a time', M.maxInflight === 1, M.maxInflight);
			return fileFlow();
		}).then(function () {
			var puts = M.puts;
			btn('Submit for teacher review')[0].click();
			return wait(300).then(function () { return puts; });
		}).then(function (puts) {
			ok('submit with empty fields: message, nothing sent', M.posts === 0 && msg() === 'Answer both questions and write your evidence before you submit.', M.posts + ' ' + msg());
			ok('submit with empty fields: focus on the first empty box', document.activeElement && document.activeElement.id === 'tq-q-activity-1-1', document.activeElement && document.activeElement.id);
			type($('#tq-q-activity-1-1'), 'It went half as far.');
			type($('#tq-evidence-activity-1'), 'Expected 400. Observed 400.');
			btn('Submit for teacher review')[0].click();
			return wait(600);
		}).then(function () {
			ok('submitted: banner', /Your activity has been submitted!/.test(($('.tq-work__banner') || {}).textContent || '') && /awaiting teacher review/.test($('.tq-work__banner').textContent));
			ok('submitted: everything locked (text and route)', $$('.tq-work textarea').every(function (t) { return t.disabled; }) && $$('.tq-route button, .tq-route select, .tq-route input').filter(function (n) { return n.textContent !== '▶ Run route'; }).every(function (n) { return n.disabled; }));
			ok('submitted: no Save/Submit buttons', !btn('Save draft').length && !btn('Submit for teacher review').length);
			ok('submitted: Next works', btn('Next Activity →').every(function (b) { return !b.disabled; }));
			ok('home: Awaiting teacher, gold pill', $('[data-tq-status="activity-1"]').textContent === 'Awaiting teacher' && $('[data-tq-status="activity-1"]').className === 'tq-status tq-status--submitted');
			ok('submit sent once', M.posts === 1, M.posts);
			ok('save bar: pill Awaiting teacher after submit', ($('.tq-work__pill') || {}).textContent === 'Awaiting teacher', ($('.tq-work__pill') || {}).textContent);
			ok('0.3.6 submitted: picker disabled, file name shown, no Remove', $('#tq-file-activity-1').disabled && /route\.vrblocks/.test($('.tq-work__filestate').textContent) && !btn('Remove').length, $('.tq-work__filestate').textContent);
			ok('0.3.6 submitted: file kept with the submission (mock)', (M.items[15].file || {}).name === 'route.vrblocks');
			btn('Edit submitted responses')[0].click();
			return wait(100);
		}).then(function () {
			var dialog = $('.tq-work__dialog');
			ok('edit: in-page dialog with the exact question', dialog && dialog.textContent.indexOf('You have already submitted this work. Do you want to edit your responses? The next button will be disabled until you submit again.') !== -1);
			key('Escape');
			return wait(100);
		}).then(function () {
			ok('Escape closes the dialog first, screen stays', !$('.tq-work__dialog') && !!$('.tq-work'));
			ok('cancel changed nothing', M.items[15].status === 'submitted');
			btn('Edit submitted responses')[0].click();
			return wait(50);
		}).then(function () {
			btn('Cancel')[0].click();
			ok('Cancel: still submitted', M.items[15].status === 'submitted' && !$('.tq-work__dialog'));
			btn('Edit submitted responses')[0].click();
			return wait(50);
		}).then(function () {
			btn('Yes, edit my responses')[0].click();
			return wait(500);
		}).then(function () {
			ok('withdraw: draft again, text kept', M.items[15].status === 'draft' && $('#tq-q-activity-1-0').value === 'I predict it drives forward.' && !$('#tq-q-activity-1-0').disabled);
			ok('withdraw: Next disabled again', btn('Next Activity →').every(function (b) { return b.disabled; }));
			ok('home: back to Draft', $('[data-tq-status="activity-1"]').textContent === 'Draft' && $('[data-tq-status="activity-1"]').className === 'tq-status tq-status--draft');
			// Conflict (another tab).
			M.mode = 'conflict';
			type($('#tq-q-activity-1-0'), 'My newer text');
			return wait(2000);
		}).then(function () {
			var d = $('.tq-work__dialog');
			ok('conflict: both choices, nothing chosen for the learner', d && btn('Keep what I wrote here').length === 1 && btn('Use the saved version').length === 1 && $('#tq-q-activity-1-0').value === 'My newer text');
			ok('conflict: label says not saved', status() === 'Not saved. Try again', status());
			btn('Keep what I wrote here')[0].click();
			return wait(600);
		}).then(function () {
			ok('conflict: keep mine saves on the new version', M.items[15].draft.answers[0] === 'My newer text' && /^Saved at/.test(status()), M.items[15].draft.answers[0] + ' / ' + status());
			M.mode = 'conflict';
			type($('#tq-q-activity-1-0'), 'Another edit');
			return wait(2000);
		}).then(function () {
			btn('Use the saved version')[0].click();
			return wait(200);
		}).then(function () {
			ok('conflict: use saved replaces the text', $('#tq-q-activity-1-0').value === 'TEXT FROM OTHER TAB', $('#tq-q-activity-1-0').value);
			// Offline.
			M.mode = 'offline';
			type($('#tq-q-activity-1-0'), 'Offline text');
			return wait(2000);
		}).then(function () {
			ok('offline: Not saved. Try again + text kept', status() === 'Not saved. Try again' && /No connection/.test(msg()) && $('#tq-q-activity-1-0').value === 'Offline text' && btn('Try again').length === 1 && !btn('Try again')[0].hidden, status() + ' / ' + msg());
			var warned = false;
			var ev = new Event('beforeunload', { cancelable: true });
			window.dispatchEvent(ev);
			warned = ev.defaultPrevented;
			ok('offline: warns before the page closes', warned);
			M.mode = 'normal';
			return wait(4000);
		}).then(function () {
			ok('offline: retried and saved', M.items[15].draft.answers[0] === 'Offline text' && /^Saved at/.test(status()), status());
			// Session ended.
			M.mode = 'expired';
			type($('#tq-q-activity-1-0'), 'After session ended');
			return wait(2200);
		}).then(function () {
			ok('session ended: sign-in message, text kept', msg() === 'Please sign in again in a new tab, then press Try again.' && $('#tq-q-activity-1-0').value === 'After session ended', msg());
			ok('session ended: fresh nonce requested', M.log.indexOf('nonce') !== -1);
			M.mode = 'normal';
			btn('Try again')[0].click();
			return wait(1200);
		}).then(function () {
			ok('session back: saved after Try again', M.items[15].draft.answers[0] === 'After session ended' && /^Saved at/.test(status()), status() + ' ' + M.items[15].draft.answers[0]);
			// A different learner signed in.
			M.mode = 'expiredOther';
			type($('#tq-q-activity-1-0'), 'PRIVATE TEXT');
			return wait(2200);
		}).then(function () {
			ok('different learner: warned, not saved to them', /different account/.test(msg()) && M.items[15].draft.answers[0] !== 'PRIVATE TEXT', msg());
			var puts = M.puts;
			M.mode = 'normal';
			M.userId = 99; // Still the other person.
			btn('Try again')[0].click();
			return wait(1500).then(function () { return puts; });
		}).then(function (puts) {
			ok('different learner: Try again still sends nothing', M.puts === puts && /different account/.test(msg()), M.puts + ' vs ' + puts + ' ' + msg());
			M.userId = 10;
			btn('Try again')[0].click();
			return wait(1500);
		}).then(function () {
			ok('own account again: saved', M.items[15].draft.answers[0] === 'PRIVATE TEXT' && /^Saved at/.test(status()), status());
			// Submitted on another device while this tab has unsaved text.
			M.mode = 'locked';
			type($('#tq-q-activity-1-0'), 'Unsaved here');
			return wait(2000);
		}).then(function () {
			var box = $('.tq-work__unsaved textarea');
			ok('locked elsewhere: submitted version shown locked', $('#tq-q-activity-1-0').value === 'SUBMITTED ELSEWHERE' && $('#tq-q-activity-1-0').disabled);
			ok('locked elsewhere: unsaved text kept in a read-only box', box && box.readOnly && box.value.indexOf('Unsaved here') !== -1);
			M.mode = 'normal';
			ok('no localStorage, no IndexedDB', window.localStorage.length === 0 && M.idb === 0);
			var link = $('.tq-row a[href="#tq-activity-1"]');
			key('Escape');
			return wait(300).then(function () { return link; });
		}).then(function (link) {
			ok('Escape closes the screen', !$('.tq-work'));
			ok('focus back to the Open button', document.activeElement === document.querySelector('.tq-row a[href="#tq-activity-1"]'), document.activeElement && document.activeElement.outerHTML.slice(0, 60));
			ok('verified count stayed 1 everywhere', counts() === '1,1', counts());
			ok('hash cleared', location.hash === '', location.hash);
			location.hash = '#tq-vault';
			return wait(400);
		}).then(function () {
			ok('vault: title and three tools', /My Coding Tools/.test($('#tq-work-title').textContent) && $$('.tq-vault__tool').length === 3);
			var vbtn = $('.tq-vault__panel .tq-vault__actions a');
			ok('vault: link opens in a new tab', !!vbtn && vbtn.target === '_blank' && vbtn.rel === 'noopener');
			var W = window.innerWidth, gs = function (n) { return getComputedStyle(n); };
			var vhead = $('.tq-vault__head'), vpanel = $('.tq-vault__panel'), vtools = $$('.tq-vault__tool');
			ok('0.3.7 vault: no Activities button, no header card', !btn('\u2190 Activities').length && !$('.tq-work__head') && !$('.tq-work__nav'));
			var eb = $('.tq-vault__eyebrow');
			ok('0.3.7 vault: eyebrow (capitals by CSS), then the title, no card', !!vhead && !!eb && eb.textContent === 'My Coding Tools \u00b7 Chapter 1' && gs(eb).textTransform === 'uppercase' && gs(eb).color === 'rgb(12, 121, 136)' && $('#tq-work-title').textContent === 'My Coding Tools' && gs(vhead).backgroundColor === 'rgba(0, 0, 0, 0)' && gs($('#tq-work-title')).fontSize === '27px', eb && eb.textContent);
			ok('0.3.7 vault: one white card holding intro, 3 tools, then the button', !!vpanel && vpanel.firstElementChild.className === 'tq-vault__intro' && /^Every great programmer/.test(vpanel.firstElementChild.textContent) && vpanel.children[1].className === 'tq-vault' && vtools.length === 3 && vpanel.lastElementChild.contains(vbtn) && $$('.tq-vault__panel').length === 1);
			var pc = gs(vpanel);
			ok('0.3.7 vault: card values (white, 1px #e0e9f0, radius 22, padding 24/16)', pc.backgroundColor === 'rgb(255, 255, 255)' && pc.borderTopWidth === '1px' && pc.borderTopColor === 'rgb(224, 233, 240)' && pc.borderTopLeftRadius === '22px' && pc.paddingTop === (W <= 700 ? '16px' : '24px'), [pc.borderTopWidth, pc.borderTopColor, pc.borderTopLeftRadius, pc.paddingTop].join(' '));
			var tc = gs(vtools[0]);
			ok('0.3.7 vault: tool card values (1.5px #e0e8ef, radius 17, padding 17)', /^1(\.5)?px$/.test(tc.borderTopWidth) && tc.borderTopColor === 'rgb(224, 232, 239)' && tc.borderTopLeftRadius === '17px' && tc.paddingTop === '17px', [tc.borderTopWidth, tc.borderTopColor, tc.borderTopLeftRadius, tc.paddingTop].join(' '));
			var t0 = vtools[0];
			ok('0.3.7 vault: tool order icon, name, grey text, divider with Try it: / Why?', t0.children[0].className === 'tq-vault__icon' && t0.children[0].getAttribute('aria-hidden') === 'true' && gs(t0.children[0]).fontSize === '35px' && t0.children[1].tagName === 'H3' && t0.children[1].textContent === 'When Started' && t0.children[2].textContent === 'The connected program begins here.' && gs(t0.children[2]).color === 'rgb(96, 116, 138)' && gs(t0.children[3]).borderTopStyle === 'solid' && Array.prototype.map.call(t0.querySelectorAll('.tq-vault__example b'), function (x) { return x.textContent; }).join('|') === 'Try it:|Why?' && gs(t0.querySelector('.tq-vault__example b')).color === 'rgb(7, 89, 118)', t0.textContent);
			ok('0.3.7 vault: no What it does label', document.querySelector('.tq-work').textContent.indexOf('What it does') === -1 && document.querySelector('.tq-work').textContent.indexOf('Why it works') === -1);
			ok('0.3.7 vault: tools are a list of 3 items', $('.tq-vault').tagName === 'UL' && $$('.tq-vault > li').length === 3);
			var tops = vtools.map(function (n) { return Math.round(n.getBoundingClientRect().top); });
			ok('0.3.7 vault: 3 side by side when wide, stacked on phones', W > 760 ? (tops[0] === tops[1] && tops[1] === tops[2]) : (tops[0] < tops[1] && tops[1] < tops[2]), tops.join(','));
			var bc = gs(vbtn);
			ok('0.3.7 vault: filled turquoise button, bottom left, 44px', /Open official VEXcode VR/.test(vbtn.textContent) && bc.backgroundColor === 'rgb(4, 197, 202)' && bc.borderTopLeftRadius === '12px' && vbtn.getBoundingClientRect().height >= 44 && Math.abs(vbtn.getBoundingClientRect().left - vpanel.firstElementChild.getBoundingClientRect().left) < 1, [bc.backgroundColor, vbtn.getBoundingClientRect().height].join(' '));
			var vi = $('.tq-vault__inner').getBoundingClientRect(), tb = $('.tq-work .tq-topbar').getBoundingClientRect();
			ok('0.3.7 vault: content below the top bar, centred, at most 1140px', vhead.getBoundingClientRect().top > tb.bottom && vi.width <= 1140.5 && Math.abs(vi.left - (W - vi.right)) < 2, [vi.left, vi.width, tb.bottom].join(','));
			ok('0.3.7 vault: V1.5 background gradient', /linear-gradient/.test(gs($('.tq-work')).backgroundImage));
			ok('0.3.7 vault: title focused without a ring', document.activeElement === $('#tq-work-title') && gs($('#tq-work-title')).outlineStyle === 'none');
			ok('vault: Tool Vault tab is current', /Tool Vault/.test(($('.tq-work .tq-topbar [aria-current="page"]') || {}).textContent || ''));
			$$('.tq-work .tq-topbar [aria-disabled="true"]')[0].click();
			ok('vault: Exam tab does nothing', location.hash === '#tq-vault' && !!$('.tq-work'));
			$$('.tq-work .tq-topbar .tq-tab')[0].click();
			return wait(300);
		}).then(function () {
			ok('top bar: Chapter 1 closes the screen', !$('.tq-work') && location.hash === '', location.hash);
			$$('.tq-chapter .tq-topbar a.tq-tab')[0].click();
			return wait(400);
		}).then(function () {
			ok('top bar: Tool Vault tab opens the vault', !!$('.tq-work') && location.hash === '#tq-vault');
			$$('.tq-work .tq-topbar .tq-tab')[0].click();
			return wait(300);
		}).then(function () {
			ok('focus back to the Tool Vault tab', document.activeElement === $$('.tq-chapter .tq-topbar a.tq-tab')[0]);
			location.hash = '#tq-activity-3';
			return wait(400);
		}).then(function () {
			ok('activity 3: Return to Chapter Overview', btn('Return to Chapter Overview →').length === 2);
			location.hash = '';
			return wait(300);
		}).then(function () {
			ok('Back (hash removed) closes the screen', !$('.tq-work'));
		});
	}
}());
