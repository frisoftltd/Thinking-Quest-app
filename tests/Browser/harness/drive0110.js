/* 0.11.0 checks (scratch harness, synthetic data only).
   ?s=msgs|ask|disc|tmsgs|tdisc|tstep|prev */
(function () {
	'use strict';
	var Q = location.search;
	if (/shot/.test(Q)) { return; }
	function arg(k) { var m = new RegExp('[?&]' + k + '=([a-z0-9-]*)').exec(Q); return m ? m[1] : ''; }
	var SC = arg('s'), W = window.innerWidth, H = window.innerHeight;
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
	function log(re) { return window.__comms.log.filter(function (l) { return re.test(l); }).length; }
	function bodyFont(el) { return parseFloat(getComputedStyle(el).fontSize); }
	/* Visible buttons, links and fields in root at least 44px tall (WCAG target, kids). */
	function targets(root, name) {
		var small = qa('button, a.tq-cm__btn, a.tq-cm__row, select, input[type=text], textarea', root).filter(vis).filter(function (b) { var r = b.getBoundingClientRect(); return r.height < 43.5; });
		check(name + ': controls at least 44px tall', small.length === 0, small.slice(0, 3).map(function (b) { return (b.className || b.tagName) + ' ' + Math.round(b.getBoundingClientRect().height); }).join(', '));
	}
	function screen() { return q('.tq-cm'); }
	function openHash(h, sel) {
		return until(function () { return q('.tq-work') && !q('.tq-work[aria-busy="true"]'); }, 10000).then(function () {
			location.hash = h;
			return until(function () { return q(sel); }, 8000);
		});
	}
	function navCount(key) {
		var all = qa('[data-tq-dash-navcount="' + key + '"]');
		var shown = all.filter(function (n) { return !n.hasAttribute('hidden'); });
		return { all: all.length, text: shown.length ? txt(q('[aria-hidden="true"]', shown[0])) : '' };
	}

	/* The bell with message and discussion items. */
	function bell(expect) {
		function onTop(r) { var x = q('[data-tq-bell-btn]', r); if (!vis(x)) { return false; } var bb = x.getBoundingClientRect(); var hit = document.elementFromPoint(bb.left + bb.width / 2, bb.top + bb.height / 2); return !!hit && r.contains(hit); }
		var tops = qa('[data-tq-bell]').filter(onTop);
		var root = tops[0] || q('[data-tq-bell]');
		var btn = root && q('[data-tq-bell-btn]', root);
		check('bell: visible', vis(btn));
		if (!vis(btn)) { return Promise.resolve(); }
		click(btn);
		return until(function () { return qa('[data-tq-bell-list] > li', root).length >= 20; }).then(function () {
			var panel = q('[data-tq-bell-panel]', root);
			var list = txt(q('[data-tq-bell-list]', root));
			check('bell: panel inside the window', vis(panel) && inside(panel));
			check('bell: lists "' + expect[0] + '"', list.indexOf(expect[0]) >= 0, list.slice(0, 120));
			check('bell: lists "' + expect[1] + '"', list.indexOf(expect[1]) >= 0);
			var link = qa('[data-tq-bell-list] a', root).filter(function (a) { return /#tq-(t-)?msg-\d+$/.test(a.getAttribute('href') || ''); })[0];
			check('bell: a message item links to its conversation', !!link, qa('[data-tq-bell-list] a', root).slice(0, 2).map(function (a) { return a.getAttribute('href'); }).join(' '));
			check('bell: no message text in the list (only "Activity N · Step")', !/I think the robot|Is it because/.test(list));
			noScroll();
			document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return sleep(80).then(function () { check('bell: Esc closes, focus back', q('[data-tq-bell-panel]', root).hasAttribute('hidden') && document.activeElement === btn); });
		});
	}

	/* ---------------- Learner: Messages tree ---------------- */
	function msgs() {
		var before;
		return openHash('#tq-messages', '.tq-cm__tree').then(function () {
			var s = screen();
			check('tree: Messages screen shown', vis(s) && txt(q('#tq-work-title')) === 'Messages', txt(q('#tq-work-title')));
			check('tree: menu has Messages to #tq-messages', qa('a[href$="#tq-messages"]').length >= 1);
			before = navCount('messages');
			check('tree: menu count 3 (unread messages)', before.text === '3', JSON.stringify(before));
			var chapters = qa('.tq-cm__chapter');
			check('tree: two chapters, unread one first', chapters.length === 2 && /I Can Control a Robot/.test(txt(q('.tq-cm__h3', chapters[0]))) && /Loops/.test(txt(q('.tq-cm__h3', chapters[1]))), chapters.map(function (c) { return txt(q('.tq-cm__h3', c)); }).join(' | '));
			check('tree: chapter badge 3 new', /3, 3 new/.test(txt(q('.tq-cm__h3 .tq-cm__badge', chapters[0]))) || txt(q('.tq-cm__h3 .tq-cm__badge [aria-hidden]', chapters[0])) === '3', txt(q('.tq-cm__h3', chapters[0])));
			var cats = qa('.tq-cm__h4', chapters[0]).map(txt);
			check('tree: My activities and My project', cats.some(function (c) { return /^My activities/.test(c); }) && cats.some(function (c) { return /^My project/.test(c); }), cats.join(' | '));
			var names = qa('.tq-cm__item-name', chapters[0]).map(txt);
			check('tree: work items named (Activity 1: title)', names.some(function (n) { return /^Activity 1: \S/.test(n); }), names.join(' | '));
			var rows = qa('.tq-cm__row', chapters[0]);
			check('tree: unread rows marked', rows.filter(function (r) { return r.classList.contains('is-unread'); }).length === 2);
			check('tree: step names on rows', /Predict/.test(txt(rows[0])) || /Predict/.test(txt(chapters[0])));
			check('tree: excerpt and "You:" for own last message', /Good idea\. Why do you think it turns\?/.test(txt(chapters[0])) && /You: Thank you!/.test(txt(chapters[0])));
			check('tree: rows link to #tq-msg-N', rows.every(function (r) { return /^#tq-msg-\d+$/.test(r.getAttribute('href')); }));
			check('tree: dates are <time>', qa('time.tq-cm__when', chapters[0]).length >= 3);
			check('tree: "Choose a conversation" when none open', !!q('.tq-cm__pick') && (W <= 860 ? true : vis(q('.tq-cm__pick'))));
			check('tree: body text at least 16px', bodyFont(q('.tq-cm__intro')) >= 16 && bodyFont(q('.tq-cm__row-text')) >= 16, bodyFont(q('.tq-cm__row-text')));
			check('tree: content inside the window', qa('.tq-cm__row', s).filter(vis).every(inside));
			targets(q('.tq-cm__tree'), 'tree');
			noScroll();
			click(q('a[href="#tq-msg-11"]'));
			return until(function () { return qa('.tq-cm__chat[data-tq-cm-chat="11"] .tq-cm__bubble').length === 3; });
		}).then(function () {
			check('chat: hash #tq-msg-11', location.hash === '#tq-msg-11', location.hash);
			var chat = q('.tq-cm__chat');
			check('chat: three messages, oldest first', qa('.tq-cm__bubble', chat).length === 3 && /roll ahead/.test(txt(qa('.tq-cm__bubble', chat)[0])));
			check('chat: teacher messages say "Your teacher"', qa('.tq-cm__bubble.is-teacher', chat).every(function (b) { return /^Your teacher/.test(txt(q('.tq-cm__bubble-head', b))); }));
			check('chat: own message says "You"', /^You/.test(txt(q('.tq-cm__bubble.is-mine .tq-cm__bubble-head', chat))));
			check('chat: heading names the step', /Activity 1: .* · Predict/.test(txt(q('.tq-cm__chat-title', chat))), txt(q('.tq-cm__chat-title', chat)));
			check('chat: private note', /Only you and your teachers/.test(txt(chat)));
			check('chat: "Go to my work" button', vis(q('[data-tq-cm-go]')));
			check('chat: composer labelled', !!q('label[for="' + q('[data-tq-cm-text]').id + '"]') && /Your message to your teacher/.test(txt(q('.tq-cm__composer label'))));
			check('chat: character counter', /0 \/ 2000 characters/.test(txt(q('.tq-cm__count'))), txt(q('.tq-cm__count')));
			if (W <= 860) { check('chat: phone shows the chat alone, back link', !vis(q('.tq-cm__tree')) && vis(q('.tq-cm__back'))); }
			else { var tr = q('.tq-cm__tree').getBoundingClientRect(), pr = q('.tq-cm__pane').getBoundingClientRect(); check('chat: tree left, chat right', tr.right <= pr.left + 1, Math.round(tr.right) + ' / ' + Math.round(pr.left)); }
			return until(function () { return log(/^POST threads\/11\/read/) === 1 && navCount('messages').text === '1'; });
		}).then(function () {
			check('read: POST read once on opening', log(/^POST threads\/11\/read/) === 1);
			check('read: menu count now 1', navCount('messages').text === '1', JSON.stringify(navCount('messages')));
			check('read: unread badge gone from the row', !q('[data-tq-cm-thread="11"] .tq-cm__badge'));
			check('read: chapter badge now 1, My activities and Activity 1 badges gone', txt(q('[data-tq-cm-sum="c1"] .tq-cm__badge [aria-hidden]')) === '1' && !q('[data-tq-cm-sum="k1:activities"] .tq-cm__badge') && !q('[data-tq-cm-sum="i1:activity-1"] .tq-cm__badge') && txt(q('[data-tq-cm-sum="k1:project"] .tq-cm__badge [aria-hidden]')) === '1', txt(q('[data-tq-cm-sum="c1"]')));
			targets(q('.tq-cm__pane'), 'chat');
			noScroll();
			var area = q('[data-tq-cm-text]');
			click(q('[data-tq-cm-send]'));
			check('send: empty message refused, says why', /Write your message first/.test(txt(q('.tq-cm__status'))) && area.getAttribute('aria-invalid') === 'true' && log(/^POST threads\/11\/messages/) === 0);
			setVal(area, 'SYNTHMSG Because the left wheel stops?');
			check('send: counter follows typing', /38 \/ 2000/.test(txt(q('.tq-cm__count'))), txt(q('.tq-cm__count')));
			click(q('[data-tq-cm-send]'));
			return until(function () { return qa('.tq-cm__chat .tq-cm__bubble').length === 4; });
		}).then(function () {
			check('send: message added once', qa('.tq-cm__bubble').length === 4 && log(/^POST threads\/11\/messages/) === 1);
			check('send: box emptied, "Sent."', q('[data-tq-cm-text]').value === '' && /Sent\./.test(txt(q('.tq-cm__status'))));
			check('send: focus back in the box', document.activeElement === q('[data-tq-cm-text]'));
			check('send: nothing stored in the browser', !Object.keys(localStorage).concat(Object.keys(sessionStorage)).some(function (k) { return /cm|msg|comms/i.test(k) && /SYNTHMSG/.test(localStorage.getItem(k) || sessionStorage.getItem(k) || ''); }));
			click(q('[data-tq-cm-go]'));
			return until(function () { return location.hash === '#tq-activity-1' && q('.tq-cm__ask'); }, 8000);
		}).then(function () {
			check('go: "Go to my work" opens Activity 1', location.hash === '#tq-activity-1', location.hash);
			check('go: on the Predict step (its Ask button)', !!q('[data-tq-cm-ask="predict"]'), (q('.tq-cm__ask') || {}).outerHTML);
			return bell(['Your teacher replied', 'New reply in Discussions']);
		});
	}

	/* ---------------- Learner: "Ask your teacher" side panel ---------------- */
	function ask() {
		var btn;
		return openHash('#tq-activity-1', '[data-tq-cm-ask]').then(function (b) {
			btn = b;
			check('ask: button on the activity step', vis(btn) && /Ask your teacher/.test(txt(btn)), txt(btn));
			check('ask: unread count on the step (2)', txt(q('.tq-cm__badge [aria-hidden]', btn)) === '2', txt(btn));
			check('ask: button at least 44px', btn.getBoundingClientRect().height >= 44, Math.round(btn.getBoundingClientRect().height));
			check('ask: inside the window', inside(btn));
			btn.focus();
			click(btn);
			return until(function () { return qa('[data-tq-cm-panel] .tq-cm__bubble').length === 3; });
		}).then(function () {
			var layer = q('[data-tq-cm-panel]'), panel = q('.tq-cm__panel', layer);
			check('panel: a dialog (aria-modal, labelled)', panel.getAttribute('role') === 'dialog' && panel.getAttribute('aria-modal') === 'true' && txt(q('#' + panel.getAttribute('aria-labelledby'))) === 'Ask your teacher');
			check('panel: opens the step conversation (POST threads with item and step)', log(/^POST threads$/) === 1 && /Predict/.test(txt(q('.tq-cm__chat-title', panel))));
			var r = panel.getBoundingClientRect();
			check('panel: inside the window', r.left >= -1 && r.right <= W + 1 && r.bottom <= H + 1, Math.round(r.left) + '..' + Math.round(r.right) + ' x ' + Math.round(r.bottom));
			if (W <= 600) { check('panel: full width on phones', r.width >= W - 2, Math.round(r.width)); } else { check('panel: side panel (not full width)', r.width < W * 0.75 && r.right >= W - 2, Math.round(r.left) + '..' + Math.round(r.right)); }
			check('panel: close button 44px with a label', q('[data-tq-cm-close]').getBoundingClientRect().height >= 44 && q('[data-tq-cm-close]').getAttribute('aria-label') === 'Close');
			check('panel: focus inside', panel.contains(document.activeElement));
			targets(panel, 'panel');
			noScroll();
			return until(function () { return !q('.tq-cm__badge', btn); });
		}).then(function () {
			check('panel: opening clears the step badge', !q('.tq-cm__badge', btn));
			setVal(q('[data-tq-cm-panel] [data-tq-cm-text]'), 'SYNTHMSG Is 90 degrees a quarter turn?');
			click(q('[data-tq-cm-panel] [data-tq-cm-send]'));
			return until(function () { return qa('[data-tq-cm-panel] .tq-cm__bubble').length === 4; });
		}).then(function () {
			check('panel: message sent from the panel', log(/^POST threads\/11\/messages/) === 1);
			check('panel: work unchanged by messages (no work request)', !window.__comms.log.some(function (l) { return /submit|draft|review/.test(l); }));
			q('[data-tq-cm-panel]').dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
			return sleep(80);
		}).then(function () {
			check('panel: Esc closes', !q('[data-tq-cm-panel]'));
			check('panel: focus back on "Ask your teacher"', document.activeElement === btn, document.activeElement && document.activeElement.className);
			noScroll();
		});
	}

	/* ---------------- Learner: Discussions ---------------- */
	function disc() {
		return openHash('#tq-discussions', '.tq-cm__posts').then(function () {
			var s = screen();
			check('disc: screen and title', vis(s) && txt(q('#tq-work-title')) === 'Discussions');
			check('disc: menu Discussions opens #tq-discussions (not Tutor Q&A)', qa('a[href$="#tq-discussions"]').length >= 1 && !qa('a').some(function (a) { return /p=discussions$|question-answer/.test(a.getAttribute('href') || '') && vis(a); }));
			var posts = qa('.tq-cm__post');
			check('disc: three posts, newest first (own waiting post first)', posts.length === 3 && posts[0].getAttribute('data-tq-cm-post') === '203' && posts[2].getAttribute('data-tq-cm-post') === '201', posts.map(function (p) { return p.getAttribute('data-tq-cm-post'); }).join(','));
			check('disc: own post says "Waiting for your teacher"', /Waiting for your teacher/.test(txt(posts[0])));
			check('disc: waiting post has no Reply', !q('[data-tq-cm-reply]', posts[0]));
			check('disc: reply counts', /2 replies/.test(txt(posts[2])) && /1 reply/.test(txt(posts[1])), txt(q('.tq-cm__replies-n', posts[1])));
			check('disc: hidden reply not shown to learners', !/Off topic reply/.test(txt(s)));
			check('disc: teacher tag', !!q('.tq-cm__tag', posts[2]));
			check('disc: no moderation buttons for learners', !q('[data-tq-cm-act], [data-tq-cm-hide-reply]', s));
			check('disc: body text at least 16px', bodyFont(q('.tq-cm__post-text')) >= 16);
			targets(s, 'disc');
			noScroll();
			click(q('[data-tq-cm-new]'));
			return until(function () { return q('#tq-cm-post-title'); });
		}).then(function () {
			check('form: focus on the title', document.activeElement === q('#tq-cm-post-title'));
			check('form: labels and the teacher-check note', !!q('label[for="tq-cm-post-title"]') && !!q('label[for="tq-cm-post-body"]') && /check your post before the class sees it/.test(txt(q('.tq-cm__form'))));
			check('form: button "Share with your class"', /Share with your class/.test(txt(q('[data-tq-cm-share]'))));
			click(q('[data-tq-cm-share]'));
			check('form: empty title refused', /Give your post a title/.test(txt(q('.tq-cm__form .tq-cm__status'))) && document.activeElement === q('#tq-cm-post-title') && log(/^POST courses/) === 0);
			setVal(q('#tq-cm-post-title'), 'My first post');
			setVal(q('#tq-cm-post-body'), 'SYNTHPOST The robot made a square.');
			targets(q('.tq-cm__form'), 'form');
			noScroll();
			click(q('[data-tq-cm-share]'));
			return until(function () { return q('[data-tq-cm-flash]'); });
		}).then(function () {
			check('form: sent once, flash says waiting', log(/^POST courses\/5\/posts/) === 1 && /waiting for your teacher/.test(txt(q('[data-tq-cm-flash]'))), txt(q('[data-tq-cm-flash]')));
			check('form: flash focused', document.activeElement === q('[data-tq-cm-flash]'));
			check('form: new post listed as waiting', /My first post/.test(txt(q('.tq-cm__posts'))) && qa('.tq-cm__post.is-pending').length === 2);
			click(q('[data-tq-cm-reply="201"]'));
			return until(function () { return q('#tq-cm-reply-text-201'); });
		}).then(function () {
			check('reply: box opens, focused', document.activeElement === q('#tq-cm-reply-text-201'));
			setVal(q('#tq-cm-reply-text-201'), 'SYNTHREPLY Thanks!');
			click(q('[data-tq-cm-reply-send="201"]'));
			return until(function () { return q('[data-tq-cm-flash]') && /reply was added/.test(txt(q('[data-tq-cm-flash]'))); });
		}).then(function () {
			check('reply: added at once', /3 replies/.test(txt(q('[data-tq-cm-post="201"]'))) && /SYNTHREPLY Thanks!/.test(txt(q('[data-tq-cm-post="201"]'))));
			noScroll();
		});
	}

	/* ---------------- Teacher: inbox ---------------- */
	function tmsgs() {
		return openHash('#tq-t-messages', '.tq-cm__rows--inbox').then(function () {
			var s = screen();
			check('inbox: screen shown', vis(s) && /Messages/.test(txt(q('#tq-work-title'))));
			check('inbox: menu item to #tq-t-messages with count 3', qa('a[href$="#tq-t-messages"]').length >= 1 && navCount('messages').text === '3', JSON.stringify(navCount('messages')));
			var rows = qa('.tq-cm__rows--inbox .tq-cm__row');
			check('inbox: five conversations, unread first', rows.length === 5 && rows[0].classList.contains('is-unread') && rows[1].classList.contains('is-unread') && !rows[2].classList.contains('is-unread'), rows.length);
			check('inbox: learner name and work on each row', /Ama Test/.test(txt(rows[0])) && /Activity 1: .* · Predict/.test(txt(rows[0])), txt(rows[0]));
			check('inbox: filters labelled', !!q('label[for="tq-cm-f-learner"]') && !!q('label[for="tq-cm-f-work"]'));
			setVal(q('#tq-cm-f-learner'), '101');
			check('inbox: learner filter', qa('.tq-cm__rows--inbox .tq-cm__row').length === 2);
			setVal(q('#tq-cm-f-learner'), '');
			setVal(q('#tq-cm-f-work'), 'activity-1');
			check('inbox: activity filter', qa('.tq-cm__rows--inbox .tq-cm__row').length === 3, qa('.tq-cm__rows--inbox .tq-cm__row').length);
			setVal(q('#tq-cm-f-work'), '');
			targets(s, 'inbox');
			noScroll();
			click(q('a[href="#tq-t-msg-21"]'));
			return until(function () { return qa('.tq-cm__chat .tq-cm__bubble').length === 3 && q('.tq-cm__work .tq-cm__work-body') && !/Loading/.test(txt(q('.tq-cm__work-body'))); }, 10000);
		}).then(function () {
			var chat = q('.tq-cm__chatwrap'), work = q('.tq-cm__work');
			check('duo: conversation with Ama Test', /Conversation with Ama Test/.test(txt(q('.tq-cm__chat-title'))));
			check('duo: Back link keeps its own look under theme link styles', /rgba\(0, 0, 0, 0\)|transparent/.test(getComputedStyle(q('.tq-cm__back')).backgroundColor) && getComputedStyle(q('.tq-cm__back')).color === 'rgb(31, 95, 214)', getComputedStyle(q('.tq-cm__back')).backgroundColor);
			check('duo: learner\'s work on the side, read-only', vis(work) && /Learner.s work \(read-only\)/.test(txt(work)) && txt(q('.tq-cm__work-body')).length > 20, txt(q('.tq-cm__work-body')).slice(0, 80));
			check('duo: no review buttons or fields in the work panel', !q('textarea, input, [data-tq-step-decision], [data-tq-rev-decision]', work));
			check('duo: asked for the exact learner\'s card', window.__mock.rev.log.concat((window.__mock.step || {}).log || []).some(function (l) { return /review\/items\/activity-1\?learner=101/.test(l); }), ((window.__mock.step || {}).log || []).slice(-2).join(' '));
			var cr = chat.getBoundingClientRect(), wr = work.getBoundingClientRect();
			if (W >= 1024) { check('duo: chat left, work right', cr.right <= wr.left + 1, Math.round(cr.right) + ' / ' + Math.round(wr.left)); }
			else { check('duo: stacked (chat above work)', cr.bottom <= wr.top + 1, Math.round(cr.bottom) + ' / ' + Math.round(wr.top)); }
			check('duo: composer "Your message to the learner"', /Your message to the learner/.test(txt(q('.tq-cm__composer'))));
			check('duo: learner messages named', /Ama Test/.test(txt(q('.tq-cm__bubble.is-learner .tq-cm__bubble-head'))));
			return until(function () { return log(/^POST threads\/21\/read/) === 1 && navCount('messages').text === '1'; });
		}).then(function () {
			check('duo: opening marks read, count 1', navCount('messages').text === '1', JSON.stringify(navCount('messages')));
			setVal(q('[data-tq-cm-text]'), 'SYNTHMSG Good thinking. Test it!');
			click(q('[data-tq-cm-send]'));
			return until(function () { return qa('.tq-cm__chat .tq-cm__bubble').length === 4; });
		}).then(function () {
			check('duo: reply sent once', log(/^POST threads\/21\/messages/) === 1);
			targets(q('.tq-cm__duo'), 'duo');
			noScroll();
			location.hash = '#tq-t-msg-25';
			return until(function () { return q('.tq-cm__work') && /another chapter/.test(txt(q('.tq-cm__work'))); });
		}).then(function () {
			check('duo: work in another chapter: link to that chapter', /another chapter/.test(txt(q('.tq-cm__work'))) && /loops\/#tq-t-msg-25$/.test((q('.tq-cm__work a') || {}).href || ''));
			return bell(['New message from Ama Test', 'shared a post with the class']);
		});
	}

	/* ---------------- Teacher: discussions ---------------- */
	function tdisc() {
		return openHash('#tq-t-discussions', '.tq-cm__tabs').then(function () {
			var s = screen();
			check('tdisc: screen shown', vis(s) && /Discussions/.test(txt(q('#tq-work-title'))));
			check('tdisc: menu item with waiting count 2', qa('a[href$="#tq-t-discussions"]').length >= 1 && navCount('discussions').text === '2', JSON.stringify(navCount('discussions')));
			var tabs = qa('[role=tab]');
			check('tdisc: tabs Waiting (2) / Published (2) / Hidden (1)', tabs.length === 3 && /Waiting \(2\)/.test(txt(tabs[0])) && /Published \(2\)/.test(txt(tabs[1])) && /Hidden \(1\)/.test(txt(tabs[2])), tabs.map(txt).join(' | '));
			check('tdisc: tabs on one row, inside the window', tabs.every(function (x) { return Math.abs(x.getBoundingClientRect().top - tabs[0].getBoundingClientRect().top) < 2 && inside(x); }), tabs.map(function (x) { return Math.round(x.getBoundingClientRect().top); }).join(','));
			check('tdisc: Waiting selected', tabs[0].getAttribute('aria-selected') === 'true' && tabs[0].tabIndex === 0 && tabs[1].tabIndex === -1);
			check('tdisc: tabpanel labelled by the tab', q('#tq-cm-posts').getAttribute('role') === 'tabpanel' && q('#tq-cm-posts').getAttribute('aria-labelledby') === 'tq-cm-tab-pending');
			check('tdisc: course select (two courses)', qa('#tq-cm-course option').length === 2 && !!q('label[for="tq-cm-course"]'));
			var posts = qa('.tq-cm__post');
			check('tdisc: two waiting posts with Approve and Hide', posts.length === 2 && posts.every(function (p) { return q('[data-tq-cm-act="approve"]', p) && q('[data-tq-cm-act="hide"]', p); }));
			check('tdisc: action buttons name the post', /^Approve: /.test(q('[data-tq-cm-act="approve"]').getAttribute('aria-label')));
			check('tdisc: no "Waiting for your teacher" text for the teacher', !/Waiting for your teacher/.test(txt(s)));
			targets(s, 'tdisc');
			noScroll();
			click(q('[data-tq-cm-post="204"] [data-tq-cm-act="approve"]'));
			return until(function () { return q('[data-tq-cm-flash]'); });
		}).then(function () {
			check('approve: flash, sent once', /Approved/.test(txt(q('[data-tq-cm-flash]'))) && log(/^POST posts\/204\/approve/) === 1);
			check('approve: Waiting (1), menu count 1', /Waiting \(1\)/.test(txt(q('#tq-cm-tab-pending'))) && navCount('discussions').text === '1', txt(q('#tq-cm-tab-pending')) + ' ' + JSON.stringify(navCount('discussions')));
			q('#tq-cm-tab-pending').focus();
			q('.tq-cm__tabs').dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
			return until(function () { return q('#tq-cm-tab-approved[aria-selected="true"]') && q('[data-tq-cm-post="201"]'); });
		}).then(function () {
			check('tabs: arrow key moves to Published', document.activeElement === q('#tq-cm-tab-approved'));
			check('published: hidden reply shown to the teacher with a tag', /Off topic reply/.test(txt(q('[data-tq-cm-post="202"]'))) && !!q('[data-tq-cm-post="202"] .tq-cm__tag--off'));
			check('published: Hide reply buttons', qa('[data-tq-cm-hide-reply]').length >= 3);
			click(q('[data-tq-cm-hide-reply="403"]'));
			return until(function () { return q('[data-tq-cm-flash]') && /reply is hidden/.test(txt(q('[data-tq-cm-flash]'))); });
		}).then(function () {
			check('hide reply: sent once', log(/^POST replies\/403\/hide/) === 1);
			click(q('#tq-cm-tab-hidden'));
			return until(function () { return q('[data-tq-cm-post="205"]'); });
		}).then(function () {
			check('hidden: post with Unhide', !!q('[data-tq-cm-post="205"] [data-tq-cm-act="unhide"]'));
			noScroll();
		});
	}

	/* ---------------- Teacher: "Message" on the step review ---------------- */
	function tstep() {
		var mb;
		location.hash = '#tq-t-activities';
		return until(function () { return q('.tq-ts--queue [data-tq-ts-tab="replies"]'); }, 10000).then(function (b) {
			click(b);
			return until(function () { return q('.tq-ts--queue .tq-ts-rowbtn') && window.__mock.step.lastQueue.tab === 'replies'; });
		}).then(function (rb) {
			click(q('.tq-ts--queue .tq-ts-rowbtn'));
			return until(function () { return q('.tq-step[data-tq-step="predict"] [data-tq-cm-message]'); });
		}).then(function (b) {
			mb = b;
			check('step: "Message" on each step', qa('.tq-step [data-tq-cm-message]').length === 3, qa('.tq-step [data-tq-cm-message]').length);
			check('step: names the learner', /^Message .+ about this step$/.test(mb.getAttribute('aria-label')), mb.getAttribute('aria-label'));
			check('step: 44px', mb.getBoundingClientRect().height >= 44, Math.round(mb.getBoundingClientRect().height));
			click(mb);
			return until(function () { return q('[data-tq-cm-panel] [data-tq-cm-text]'); });
		}).then(function () {
			check('step panel: "Message the learner"', txt(q('#tq-cm-panel-title')) === 'Message the learner');
			check('step panel: new conversation, empty', /No messages yet/.test(txt(q('[data-tq-cm-panel]'))));
			setVal(q('[data-tq-cm-panel] [data-tq-cm-text]'), 'SYNTHMSG draft not sent');
			click(q('[data-tq-cm-close]'));
			return sleep(80);
		}).then(function () {
			check('step panel: closed, focus back on Message', !q('[data-tq-cm-panel]') && document.activeElement === mb);
			var pred = q('.tq-step[data-tq-step="predict"]');
			var area = q('textarea', pred);
			check('step: review comment box still empty (chat draft not copied)', area && area.value === '');
			var n0 = window.__mock.step.posts.length;
			click(q('[data-tq-step-decision="verify"]', pred));
			return sleep(200).then(function () {
				check('step: unsent chat draft blocks the review save', window.__mock.step.posts.length === n0 && /Send or clear your message first/.test(txt(q('.tq-rev__flash', pred))), txt(q('.tq-rev__flash', pred)));
				click(mb);
				return until(function () { return q('[data-tq-cm-panel] [data-tq-cm-text]'); });
			}).then(function () {
				check('step panel: draft kept (memory only)', q('[data-tq-cm-panel] [data-tq-cm-text]').value === 'SYNTHMSG draft not sent');
				click(qa('[data-tq-cm-panel] .tq-cm__actions button')[1]);
				click(q('[data-tq-cm-close]'));
				return sleep(80);
			}).then(function () {
				click(q('[data-tq-step-decision="verify"]', q('.tq-step[data-tq-step="predict"]')));
				return until(function () { return window.__mock.step.posts.length > n0; });
			}).then(function () {
				check('step: after Clear the review saves', window.__mock.step.posts.length === n0 + 1);
				noScroll();
			});
		});
	}

	/* ---------------- Staff preview / Student demo: read-only ---------------- */
	function prev() {
		return openHash('#tq-messages', '.tq-cm__empty').then(function () {
			check('preview: Messages sample empty state', /This is a preview/.test(txt(q('.tq-cm__empty'))));
			check('preview: nothing to type', !q('.tq-cm textarea, .tq-cm input'));
			check('preview: no request for conversations', log(/^GET me\/threads/) === 0);
			check('preview: no "Ask your teacher" anywhere', !q('[data-tq-cm-ask]'));
			location.hash = '#tq-discussions';
			return until(function () { return q('.tq-cm--discuss .tq-cm__empty'); });
		}).then(function () {
			check('preview: Discussions sample empty state', /Nothing can be posted from the preview/.test(txt(q('.tq-cm__empty'))));
			check('preview: no New post, no posts request', !q('[data-tq-cm-new]') && log(/posts/) === 0);
			check('preview: no writes at all', !window.__comms.log.some(function (l) { return /^POST/.test(l); }));
			noScroll();
		});
	}

	window.addEventListener('load', function () {
		setTimeout(function () {
			var run = { msgs: msgs, ask: ask, disc: disc, tmsgs: tmsgs, tdisc: tdisc, tstep: tstep, prev: prev }[SC];
			(run ? run() : Promise.reject(new Error('no scenario ' + SC))).then(finish, function (e) { check('driver error', false, String(e && e.message)); finish(); });
		}, 300);
	});
}());
