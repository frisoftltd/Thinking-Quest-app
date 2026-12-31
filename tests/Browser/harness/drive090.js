/* 0.9.0 teacher workspace and learner step chips. Scratch harness, synthetic data. ?s=<scenario>. */
(function () {
	'use strict';
	var Q = location.search, SC = (/[?&]s=([a-z0-9]+)/.exec(Q) || [0, ''])[1];
	if (/shot/.test(Q)) { return; }
	var M = window.__mock, W = window.innerWidth, WIDE = W >= 1024;
	var lines = [];
	function check(name, ok, info) { lines.push((ok ? 'PASS  ' : 'FAIL  ') + name + (ok || info === undefined ? '' : ' (' + info + ')')); }
	function vis(el) { if (!el) { return false; } var r = el.getBoundingClientRect(); var c = getComputedStyle(el); return r.width > 0 && r.height > 0 && c.visibility !== 'hidden' && c.display !== 'none'; }
	function q(s, root) { return (root || document).querySelector(s); }
	function qa(s, root) { return Array.prototype.slice.call((root || document).querySelectorAll(s)); }
	function txt(el) { return el ? el.textContent.replace(/\s+/g, ' ').trim() : ''; }
	function finish() { var n = lines.length, f = lines.filter(function (l) { return /^FAIL/.test(l); }).length; var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = lines.join('\n') + '\n' + (n - f) + ' of ' + n + ' checks passed.'; document.body.appendChild(pre); }
	function waitFor(test, then, label, ms) {
		var t0 = Date.now();
		(function poll() {
			var v = null;
			try { v = test(); } catch (e) { v = null; }
			if (v) { return then(v); }
			if (Date.now() - t0 > (ms || 8000)) { check('waited for ' + label, false, 'timeout'); return finish(); }
			setTimeout(poll, 60);
		}());
	}
	function noScroll() { check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth); }
	function screen() { return q('.tq-work:not([hidden])'); }
	function frameTeacher() {
		check('body has tq-ws-shell and tq-ws-teacher', document.body.classList.contains('tq-ws-shell') && document.body.classList.contains('tq-ws-teacher'));
		var side = q('.tq-ls--side.tq-ls--teacher'), ph = q('.tq-ls--phone.tq-ls--teacher .tq-ls-phone') || q('.tq-ls-phone');
		if (WIDE) {
			check('navy teacher menu shown at ' + W + 'px', vis(side));
			check('phone bar hidden at ' + W + 'px', !vis(ph));
			check('group captions (0.9.1: Classroom, Assessment, Communication, Course tools, Account)', qa('.tq-ts-cap', side).filter(vis).map(txt).join('|') === 'Classroom|Assessment|Communication|Course tools|Account', qa('.tq-ts-cap', side).map(txt).join('|'));
			check('menu foot shows the name and "Teacher"', /Teacher/.test(txt(q('.tq-ts-who', side))));
			var soon = qa('li', side).filter(function (li) { return /Soon/i.test(txt(li)); });
			check('Soon entries are not links', soon.length >= 5 && soon.every(function (li) { return !q('a[href]', li); }), soon.length);
		} else {
			check('teacher menu hidden at ' + W + 'px', !vis(side));
			check('phone bar shown at ' + W + 'px', vis(ph));
		}
		var bar = q('.tq-tb--teacher');
		check('slim bar: "Chapter workspace" and the course name', /Chapter workspace/.test(txt(bar)) && /Computer Science with VEX/.test(txt(bar)), txt(bar).slice(0, 120));
		var sw = bar && q('a.tq-demo-btn[data-tq-demo]', bar);
		check('0.9.3: Student demo button in the bar (replaces the Learner / Teacher switch)', !!sw && /Student demo/.test(txt(sw)) && /tq_demo=1|t90-learner/.test(sw.getAttribute('href') || '') && !q('.tq-tb__switch', bar), sw && sw.getAttribute('href'));
		check('no mail icon in the bar', !q('.tq-tb__mail, [data-tq-mail]', bar));
	}
	function rowsSince(host) { return qa('.tq-ts-row time', host).map(function (t) { return t.getAttribute('datetime'); }); }
	function sorted(a) { return a.every(function (v, i) { return i === 0 || String(a[i - 1]) <= String(v); }); }

	function tov() {
		waitFor(function () { return q('.tq-ts-cards'); }, function () {
			frameTeacher();
			check('hash is #tq-teacher', location.hash === '#tq-teacher', location.hash);
			var cards = qa('.tq-ts-card');
			check('four overview cards', cards.length === 4, cards.length);
			check('title "Class overview", no kicker', txt(q('.tq-ts--overview .tq-ts-title')) === 'Class overview' && !q('.tq-ts--overview .tq-ts-head .tq-rev__eyebrow'), txt(q('.tq-ts--overview .tq-ts-head')));
			check('subtitle "Chapter 1 · Castle Explorer · N learners started"', /^Chapter 1 · Castle Explorer · \d+ learners? started$/.test(txt(q('.tq-ts--overview [data-tq-ts-intro]'))), txt(q('.tq-ts--overview [data-tq-ts-intro]')));
			check('each card has a line icon on a tinted disc', cards.every(function (c) { var i = q('.tq-ts-card__icon svg path', c); var d = q('.tq-ts-card__icon', c); return !!i && getComputedStyle(d).backgroundColor !== 'rgba(0, 0, 0, 0)' && q('.tq-ts-card__icon svg', c).getAttribute('stroke') === 'currentColor'; }));
			var nums = function (c) { return [txt(q('.tq-ts-card__value', c)), txt(q('.tq-ts-card__of', c))]; };
			check('"n / total" numbers on Activities and My projects', /^\d+$/.test(nums(cards[1])[0]) && nums(cards[1])[1] === '/ 75' && /^\d+$/.test(nums(cards[2])[0]) && nums(cards[2])[1] === '/ 25', JSON.stringify([nums(cards[1]), nums(cards[2])]));
			var ring = q('.tq-ts-ring');
			check('progress ring "n / 25" with "Eligible" under it', !!ring && /^\d+ \/ 25$/.test(txt(q('.tq-ts-ring__num', ring))) && txt(q('.tq-ts-ring__label', ring)) === 'Eligible' && q('.tq-ts-ring__label', ring).getBoundingClientRect().top >= q('.tq-ts-ring__num', ring).getBoundingClientRect().bottom - 1);
			check('bars after the ring; Exams and Badges are Soon', !!ring && !!q('.tq-ts-bars') && (ring.compareDocumentPosition(q('.tq-ts-bars')) & 4) && qa('.tq-ts-bar--soon').length === 2);
			check('cards: Learners, Activities submitted, Projects submitted, Exams', /Learners/.test(txt(cards[0])) && /Activit/.test(txt(cards[1])) && /Project/.test(txt(cards[2])) && /Exam/.test(txt(cards[3])), cards.map(txt).join(' | '));
			check('Activities card shows n/(3 x learners)', /\/\s*75|of 75|75/.test(txt(cards[1])), txt(cards[1]));
			check('"View class roster" is Soon, not a link', /roster/i.test(txt(cards[0])) && !q('a[href]', cards[0]));
			var tabs = qa('.tq-ts-tab');
			check('four tabs: Ready counts items, the others count steps', tabs.length === 4 && /items?$/.test(txt(tabs[0])) && tabs.slice(1).every(function (b) { return /steps?$/.test(txt(b)); }), tabs.map(txt).join(' | '));
			var r = rowsSince(q('.tq-ts-panel--attention'));
			check('Needs my attention lists rows, oldest first', r.length > 0 && sorted(r), r.join(','));
			var t = q('.tq-ts-row time');
			check('"When" is relative with the full date on hover', !!t && !!t.getAttribute('title') && t.getAttribute('title') !== txt(t), t && (txt(t) + ' / ' + t.getAttribute('title')));
			check('Ready row label "<item> · N step(s) ready"', /(Activity|Stage) \d · \d steps? ready/.test(txt(q('.tq-ts-row td:nth-child(2)'))), txt(q('.tq-ts-row td:nth-child(2)')));
			check('"View queue" opens Activities', (q('.tq-ts-viewq') || {}).getAttribute && q('.tq-ts-viewq').getAttribute('href') === '#tq-t-activities');
			check('Chapter progress: meeting line and bars', /meeting the requirements/.test(txt(q('.tq-ts-meeting'))) && qa('.tq-ts-bar').length >= 3);
			var tasks = qa('.tq-ts-task').map(txt).join('|');
			check('Review by task: activities, project stages, written questions', /Activity 1/.test(tasks) && /stage/i.test(tasks) && /Written/i.test(tasks), tasks);
			if (W <= 700) {
				var c0 = cards[0].getBoundingClientRect(), c1 = cards[1].getBoundingClientRect();
				check('phone: cards stack (one column)', Math.abs(c0.left - c1.left) < 2 && c1.top >= c0.bottom - 1, JSON.stringify([c0.left, c1.left, c0.bottom, c1.top]));
				var tr = q('.tq-ts-row');
				check('phone: the queue table becomes a list (rows as blocks)', !!tr && getComputedStyle(tr).display === 'block', tr && getComputedStyle(tr).display);
				var th = q('.tq-ts-table thead'), thr = th && th.getBoundingClientRect();
				check('phone: the table head is hidden (screen-reader only)', !!th && (!vis(th) || (thr.width <= 1 && thr.height <= 1)), th && JSON.stringify([thr.width, thr.height]));
				var cell = q('.tq-ts-row td:nth-child(2)');
				check('phone: list cells carry their label', !!cell && cell.getAttribute('data-label') === 'Review item');
			} else {
				check('cards in one row at ' + W + 'px', cards.length === 4 && Math.abs(cards[0].getBoundingClientRect().top - cards[1].getBoundingClientRect().top) < 2);
			}
			noScroll();
			// Clarify tab: one row per step.
			tabs[1].click();
			setTimeout(function () {
				var lab = txt(q('.tq-ts-panel--attention .tq-ts-row td:nth-child(2)'));
				check('Clarify tab: one row per step ("Activity 1 · Test")', lab === 'Activity 1 · Test', lab);
				check('learner text never in the overview', !/Synthetic answer|Synthetic reply/.test(txt(screen())));
				finish();
			}, 200);
		}, 'overview');
	}

	function tq() {
		location.hash = '#tq-t-activities';
		waitFor(function () { return q('.tq-ts--queue .tq-ts-row'); }, function () {
			frameTeacher();
			check('Activities queue asks kind=activity', M.step.lastQueue && M.step.lastQueue.kind === 'activity', JSON.stringify(M.step.lastQueue));
			var r = rowsSince(q('.tq-ts--queue'));
			check('queue oldest first', sorted(r), r.join(','));
			check('queue pages at 20 rows', qa('.tq-ts--queue .tq-ts-row').length <= 20 && qa('.tq-ts--queue .tq-ts-row').length > 0);
			check('Ready rows are one per item', qa('.tq-ts--queue .tq-ts-row td:nth-child(2)').every(function (td) { return /steps? ready$/.test(txt(td)); }));
			check('menu marks Activities current', WIDE ? !!q('.tq-ls--side a[data-tq-nav="t-activities"][aria-current]') : true);
			noScroll();
			var btn = qa('.tq-ts--queue [data-tq-ts-tab]').filter(function (b) { return b.getAttribute('data-tq-ts-tab') === 'replies'; })[0];
			btn.click();
			waitFor(function () { return M.step.lastQueue.tab === 'replies' && q('.tq-ts--queue .tq-ts-row') && /Test$/.test(txt(q('.tq-ts--queue .tq-ts-row td:nth-child(2)'))) && q('.tq-ts--queue .tq-ts-row'); }, function (row) {
				check('Replies tab: one row per step', /Activity 1 · Test/.test(txt(row)), txt(row));
				q('.tq-ts-rowbtn', row).click();
				waitFor(function () { return q('.tq-step[data-tq-step="test"]'); }, function () {
					check('a row opens the item view at #tq-t-item-activity-1', /#tq-t-item-activity-1$/.test(location.hash), location.hash);
					check('opened on the learner of the row (search preset)', qa('.tq-rev__card, [data-tq-card]').length >= 1 && /Cy Example/.test(txt(screen())));
					check('three step boxes: Predict, Test, Check', qa('.tq-step').map(function (s) { return s.getAttribute('data-tq-step'); }).join(',').indexOf('predict,test,check') === 0);
					var fl = qa('button, [role=tab], a').map(txt).join('|');
					check('secondary filters Not started and All present', /Not started/.test(fl) && /\bAll\b/.test(fl));
					finish();
				}, 'item view');
			}, 'replies tab');
		}, 'queue');
	}

	function tstep() {
		location.hash = '#tq-t-activities';
		waitFor(function () { return q('.tq-ts--queue [data-tq-ts-tab="replies"]'); }, function (b) {
			b.click();
			waitFor(function () { return M.step.lastQueue.tab === 'replies' && q('.tq-ts--queue .tq-ts-rowbtn'); }, function (rb) {
				rb.click();
				waitFor(function () { return q('.tq-step[data-tq-step="test"]'); }, function (st) {
					var steps = qa('.tq-step');
					check('step pills: Predict Ready, Test Learner replied, Check Ready', steps.map(function (s) { return s.getAttribute('data-tq-step-state'); }).join(',') === 'ready,replied,ready', steps.map(function (s) { return s.getAttribute('data-tq-step-state'); }).join(','));
					check('teacher sees the question and the reply together', !!q('.tq-step__talk', st) && /Your question/.test(txt(q('.tq-step__talk', st))) && !!q('.tq-step__reply', st));
					var rp = q('.tq-step__reply .tq-step__text', st);
					check('the reply is plain text (no <b> element)', !!rp && !q('b', rp) && /<b>not bold<\/b>/.test(rp.textContent), rp && rp.innerHTML);
					check('the reply keeps its line break', !!rp && /\n/.test(rp.textContent) && /pre-wrap|pre-line/.test(getComputedStyle(rp).whiteSpace), rp && getComputedStyle(rp).whiteSpace);
					var pred = steps[0];
					var area = q('textarea', pred);
					check('comment box starts empty (nothing pasted for the teacher)', !!area && area.value === '');
					check('verbatim note under every box', qa('.tq-step .tq-rev__note').filter(function (n) { return /exactly as you write/.test(txt(n)); }).length === 3);
					check('Predict box: Verify, Ask a question, Send back', qa('[data-tq-step-decision]', pred).map(function (x) { return x.getAttribute('data-tq-step-decision'); }).join(',') === 'verify,clarify,revise');
					var n0 = M.step.posts.length;
					q('[data-tq-step-decision="clarify"]', pred).click();
					check('question without a comment: message, nothing sent', M.step.posts.length === n0 && /Write a comment first/.test(txt(q('.tq-rev__flash', pred))), txt(q('.tq-rev__flash', pred)));
					noScroll();
					q('[data-tq-step-decision="verify"]', pred).click();
					waitFor(function () { return M.step.posts.length > n0 && q('.tq-step[data-tq-step="predict"][data-tq-step-state="verified"]'); }, function () {
						var bd = M.step.posts[M.step.posts.length - 1];
						check('verify sends the step', bd.step === 'predict' && bd.decision === 'verify' && typeof bd.lock_version === 'number' && typeof bd.submission_id === 'number', JSON.stringify(bd));
						check('after verify Predict shows Reopen only', !!q('.tq-step[data-tq-step="predict"] .tq-rev__reopen-btn'));
						check('saved message names the step', /Predict/.test(txt(q('.tq-step[data-tq-step="predict"] .tq-rev__flash'))), txt(q('.tq-step[data-tq-step="predict"] .tq-rev__flash')));
						var t = q('.tq-step[data-tq-step="test"]');
						q('textarea', t).value = 'Synthetic follow-up question.';
						q('textarea', t).dispatchEvent(new Event('input'));
						q('[data-tq-step-decision="clarify"]', t).click();
						waitFor(function () { return M.step.posts.length > n0 + 1 && q('.tq-step[data-tq-step="test"][data-tq-step-state="clarify"]'); }, function () {
							var b2 = M.step.posts[M.step.posts.length - 1];
							check('question sends step test, decision clarify, typed text', b2.step === 'test' && b2.decision === 'clarify' && b2.comment === 'Synthetic follow-up question.');
							finish();
						}, 'clarify saved');
					}, 'verify saved');
				}, 'step boxes');
			}, 'replies row');
		}, 'queue tabs');
	}

	function twritten() {
		location.hash = '#tq-t-written';
		waitFor(function () { return q('.tq-step'); }, function () {
			var st = qa('.tq-step').map(function (s) { return s.getAttribute('data-tq-step'); });
			check('Written questions shows only the Check step', st.length > 0 && st.every(function (k) { return k === 'check'; }), st.join(','));
			noScroll();
			finish();
		}, 'written view');
	}

	function lchips() {
		location.hash = '#tq-activity-1';
		waitFor(function () { return q('.tq-work:not([hidden]) .tq-lsteps'); }, function (box) {
			var chip = function (step) { return txt(q('[data-tq-lstep="' + step + '"] .tq-lsteps__chip', box)); };
			check('chip Verified', chip('predict') === 'Verified', chip('predict'));
			check('chip "Your teacher asked a question"', chip('test') === 'Your teacher asked a question', chip('test'));
			check('chip "Please improve this step"', chip('check') === 'Please improve this step', chip('check'));
			check('teacher comment shown verbatim', /Synthetic note: look at the second block\./.test(txt(q('[data-tq-lstep="check"]', box))));
			check('the question is shown', /Synthetic question: where did you start\?/.test(txt(q('[data-tq-lstep="test"]', box))));
			var area = q('[data-tq-lstep="test"] textarea', box);
			check('reply box on the question step only', !!area && qa('textarea', box).length === 1);
			check('no Edit button once a step is decided', !qa('.tq-work:not([hidden]) button').some(function (b) { return /^Edit/.test(txt(b)) && vis(b); }));
			check('closed steps read-only with the "kept" note', qa('.tq-work:not([hidden]) .tq-lsteps__kept').length >= 1, qa('.tq-lsteps__kept').length);
			noScroll();
			area.value = 'Synthetic learner reply.';
			area.dispatchEvent(new Event('input'));
			q('[data-tq-lstep="test"] .tq-lsteps__send', box).click();
			waitFor(function () { return M.step.replies.length && q('.tq-work:not([hidden]) [data-tq-lstep="test"] .tq-lsteps__chip--replied'); }, function () {
				var b = M.step.replies[0];
				check('reply POST {step, body, request_id}', b.step === 'test' && b.body === 'Synthetic learner reply.' && /^[A-Za-z0-9-]{8,64}$/.test(b.request_id), JSON.stringify(b));
				var t = txt(q('.tq-work:not([hidden]) [data-tq-lstep="test"]'));
				check('chip becomes "Waiting for your teacher" with the reply shown', /Waiting for your teacher/.test(t) && /Synthetic learner reply\./.test(t));
				check('the learner may reply again', !!q('.tq-work:not([hidden]) [data-tq-lstep="test"] textarea'));
				var store = JSON.stringify(localStorage) + JSON.stringify(sessionStorage);
				check('reply text not in localStorage / sessionStorage', store.indexOf('Synthetic learner reply') < 0);
				location.hash = '#tq-activity-2';
				waitFor(function () { var b2 = q('.tq-work:not([hidden]) .tq-lsteps'); return b2 && !/Synthetic learner reply/.test(b2.textContent) && q('[data-tq-lstep="predict"] .tq-lsteps__chip', b2); }, function () {
					var c2 = txt(q('.tq-work:not([hidden]) [data-tq-lstep="predict"] .tq-lsteps__chip'));
					var c3 = txt(q('.tq-work:not([hidden]) [data-tq-lstep="test"] .tq-lsteps__chip'));
					check('chip "Waiting for your teacher"', c2 === 'Waiting for your teacher', c2);
					check('chip "Sent to teacher"', c3 === 'Sent to teacher', c3);
					finish();
				}, 'activity 2 chips');
			}, 'reply saved');
		}, 'learner step panel');
	}

	function lstage() {
		location.hash = '#tq-stage-1';
		waitFor(function () { return screen() && /stage-1|Stage 1/i.test(screen().getAttribute('data-tq-key') || txt(screen())) && screen(); }, function (s) {
			setTimeout(function () {
				var areas = qa('textarea, input[type=text]', screen()).filter(vis);
				var editable = areas.filter(function (a) { return !a.readOnly && !a.disabled; });
				check('locked project: stage fields not editable', editable.length === 0, editable.length + ' of ' + areas.length);
				check('no Save / Send button on a locked stage', !qa('button', screen()).some(function (b) { return vis(b) && !b.disabled && /^(Save|Send)/.test(txt(b)); }));
				finish();
			}, 600);
		}, 'stage screen');
	}

	var RUN = { tov: tov, tq: tq, tstep: tstep, twritten: twritten, lchips: lchips, lstage: lstage }[SC];
	if (!RUN) { return; }
	window.addEventListener('load', function () { setTimeout(RUN, 400); });
}());
