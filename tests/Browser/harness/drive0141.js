/* 0.14.0 checks (scratch harness, synthetic data only: mockexam.js and mockreports.js, never the private file).
   ?s=ex-intro|ex-locked|ex-q|ex-wait|ex-result|ex-fail|ex-prev|ex-list|ex-mark|ex-over (0.13.0)
   ?s=rp-list|rp-one|rp-pending|rp-links|rp-print|rp-learner (0.14.0)
   ?s=ov-on|ov-off (0.14.1: Class overview ring and Badges awarded; ov-off pages add &ov=off) */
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
	function pick(radio) { radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); }
	function noScroll() { check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth); }
	function xlog(re) { return ((window.__exam || {}).log || []).filter(function (l) { return re.test(l); }).length; }
	function cfg() { var n = q('[data-tq-work]'); try { return JSON.parse(n.getAttribute('data-tq-work')); } catch (e) { return {}; } }
	var T = (cfg().i18n || {}).exam || {}, TT = (cfg().i18n || {}).examTeacher || {};
	function targets(root, name) {
		var small = qa('button, a.tq-work__btn, select, textarea, .tq-ex__option, .tq-ex__erow--btn', root).filter(vis).filter(function (b) { var r = b.getBoundingClientRect(); return r.height < 43.5; });
		check(name + ': controls at least 44px tall', small.length === 0, small.slice(0, 3).map(function (b) { return (b.className || b.tagName) + ' ' + Math.round(b.getBoundingClientRect().height); }).join(', '));
	}
	function title() { return txt(q('#tq-work-title')); }
	function dialogYes() { return until(function () { return q('.tq-work__dialog .tq-work__btn--primary'); }, 4000).then(function (b) { check('confirm dialog shown (alertdialog, labelled)', !!b && q('.tq-work__dialog').getAttribute('role') === 'alertdialog'); if (b) { click(b); } }); }
	function openHash(h, sel) {
		return until(function () { return q('.tq-work') && !q('.tq-work[aria-busy="true"]'); }, 10000).then(function () {
			if (location.hash !== h) { location.hash = h; }
			return until(function () { return q(sel); }, 8000);
		});
	}
	var SECRET = /Synthetic reason|Synthetic criterion|Synthetic model|SYNTH-PRIVATE|tq-ex__why|tq-ex__model|Correct option/;
	function noTeacher(name) {
		var c = cfg();
		check(name + ': no teacher strings in the learner page config', !(c.i18n && c.i18n.examTeacher));
		check(name + ': no correct option, reason, criteria or model answer in the page', !SECRET.test(document.documentElement.outerHTML), (SECRET.exec(document.documentElement.outerHTML) || [])[0]);
	}
	function menuLink(name) { check(name + ': menu link to #tq-exam', qa('a[href$="#tq-exam"]').length >= 1); }

	/* ---------------- Learner ---------------- */
	function intro() {
		return openHash('#tq-exam', '[data-tq-ex-begin]').then(function () {
			check('intro: title', title() === T.introTitle, title());
			menuLink('intro');
			check('intro: three chips', qa('.tq-ex__pills .tq-ex__chip').length === 3);
			var b = q('[data-tq-ex-begin]');
			check('intro: Begin button enabled', b && !b.disabled && txt(b) === T.begin, txt(b));
			noTeacher('intro'); targets(q('.tq-ex'), 'intro'); noScroll();
			click(b);
			return until(function () { return qa('.tq-ex__question').length === 10; });
		}).then(function () {
			check('questions: ten questions after Begin', qa('.tq-ex__question').length === 10);
			check('questions: begin sent once', xlog(/^POST me\/exam\/begin/) === 1, xlog(/begin/));
			check('questions: every question is a fieldset with a legend', qa('.tq-ex__question').every(function (f) { return f.tagName === 'FIELDSET' && q('legend', f); }));
			check('questions: radios are labelled', qa('.tq-ex__radio').every(function (r) { return q('label[for="' + r.id + '"]'); }));
			check('questions: written answers have a label and a counter', qa('.tq-ex__area').length === 2 && qa('.tq-ex__area').every(function (a) { return q('label[for="' + a.id + '"]') && q('#' + a.id.replace('-text', '-count')); }));
			check('questions: debug questions show their blocks', qa('.tq-ex__question--debug .tq-ex__blocks').length === 2);
			noTeacher('questions'); targets(q('.tq-ex'), 'questions'); noScroll();
			click(q('[data-tq-ex-submit]'));
			return sleep(150);
		}).then(function () {
			check('questions: submit with nothing answered lists the slots, nothing sent', /1, 2, 3/.test(txt(q('[data-tq-ex-problem]'))) && xlog(/submit/) === 0, txt(q('[data-tq-ex-problem]')));
			check('questions: focus moves to the first unanswered question', document.activeElement && document.activeElement.closest('[data-tq-ex-slot="1"]'));
			pick(q('#tq-ex-q1-o2'));
			setVal(q('#tq-ex-q9-text'), 'Synthetic typed answer.');
			check('questions: the counter follows the answers', /2/.test(txt(q('[data-tq-ex-count]'))), txt(q('[data-tq-ex-count]')));
			check('questions: the character counter updates', /23/.test(txt(q('#tq-ex-q9-count'))), txt(q('#tq-ex-q9-count')));
			click(q('[data-tq-ex-save]'));
			return until(function () { return xlog(/^PUT me\/exam\/attempts\/\d+\/answers/) >= 1 && txt(q('[data-tq-ex-status]')); }, 5000);
		}).then(function () {
			check('questions: Save draft sends the changed answers', xlog(/^PUT .*"1":"2".*"9":"Synthetic typed answer\."/) === 1, (window.__exam.log || []).join(' | '));
			check('questions: saved message', txt(q('[data-tq-ex-status]')) !== '', txt(q('[data-tq-ex-status]')));
		});
	}
	function locked() {
		return openHash('#tq-exam', '.tq-ex__card--locked').then(function () {
			check('locked: title and card', title() === T.introTitle && !!q('.tq-ex__card--locked'), title());
			check('locked: steps and stages left', qa('.tq-ex__left li').length === 2 && /2/.test(txt(q('.tq-ex__left li'))), txt(q('.tq-ex__left')));
			check('locked: no Begin button', !q('[data-tq-ex-begin]'));
			check('locked: link back to the activities', !!q('.tq-ex__card--locked a[href="#tq-activities"]'));
			noTeacher('locked'); targets(q('.tq-ex'), 'locked'); noScroll();
		});
	}
	function draft() {
		return openHash('#tq-exam', '[data-tq-ex-begin]').then(function () {
			check('draft: intro first with "Continue"', txt(q('[data-tq-ex-begin]')) === T['continue'], txt(q('[data-tq-ex-begin]')));
			click(q('[data-tq-ex-begin]'));
			return until(function () { return qa('.tq-ex__question').length === 10; });
		}).then(function () {
			check('draft: no second begin request', xlog(/begin/) === 0);
			check('draft: saved answers come back (leave and return)', q('#tq-ex-q1-o1').checked && q('#tq-ex-q2-o2').checked && /Synthetic draft/.test(q('#tq-ex-q9-text').value));
			check('draft: 3 answered', /3/.test(txt(q('[data-tq-ex-count]'))), txt(q('[data-tq-ex-count]')));
			for (var s = 3; s <= 8; s++) { pick(q('#tq-ex-q' + s + '-o0')); }
			setVal(q('#tq-ex-q10-text'), 'Synthetic second written answer.');
			click(q('[data-tq-ex-submit]'));
			return dialogYes();
		}).then(function () {
			return until(function () { return q('.tq-ex__card--ok'); }, 6000);
		}).then(function () {
			check('draft: submit saves then submits', xlog(/^PUT /) >= 1 && xlog(/\/submit \{\}$/) === 1, (window.__exam.log || []).join(' | '));
			check('draft: waiting card after submit', !!q('.tq-ex__card--ok') && txt(q('.tq-ex__pill')) === T.waitingPill, txt(q('.tq-ex__pill')));
			check('draft: focus on the title', document.activeElement === q('#tq-work-title'));
			noTeacher('submitted'); noScroll();
		});
	}
	function waiting() {
		return openHash('#tq-exam', '.tq-ex__card--ok').then(function () {
			check('waiting: title and pill', title() === T.resultTitle && txt(q('.tq-ex__pill')) === T.waitingPill, title() + ' / ' + txt(q('.tq-ex__pill')));
			check('waiting: no score', !q('.tq-ex__score') && !q('.tq-ex__outcome'));
			var t = q('[data-tq-ex-toggle]');
			check('waiting: answers hidden, toggle collapsed', q('#tq-ex-answers').hidden && t.getAttribute('aria-expanded') === 'false');
			click(t);
			check('waiting: own answers shown read-only, no verdicts', qa('.tq-ex__ritem').length === 10 && !q('.tq-ex__verdict') && !q('#tq-ex-answers input, #tq-ex-answers textarea'));
			check('waiting: toggle expanded', t.getAttribute('aria-expanded') === 'true');
			noTeacher('waiting'); targets(q('.tq-ex'), 'waiting'); noScroll();
		});
	}
	function result() {
		return openHash('#tq-exam', '.tq-ex__outcome').then(function () {
			check('result: passed outcome', q('.tq-ex__outcome').classList.contains('is-pass') && txt(q('.tq-ex__outcome-head')) === T.passHead, txt(q('.tq-ex__outcome-head')));
			check('result: eligible line', txt(q('.tq-ex__outcome-text')) === T.eligibleText, txt(q('.tq-ex__outcome-text')));
			check('result: score and split', /\d/.test(txt(q('.tq-ex__score'))) && /70/.test(txt(q('.tq-ex__split'))) && /30/.test(txt(q('.tq-ex__split'))), txt(q('.tq-ex__split')));
			check('result: two written boxes with comments', qa('.tq-ex__wbox').length === 2 && qa('.tq-ex__wbox .tq-ex__said').length === 2);
			var next = qa('.tq-ex__actions button').filter(function (b) { return txt(b) === T.nextLevel; })[0];
			check('result: "Go to Level 2" disabled with its reason', next && next.disabled && next.title === T.nextLevelTitle);
			check('result: no Take Another Challenge after a pass', !q('[data-tq-ex-again]'));
			click(q('[data-tq-ex-toggle]'));
			var v = qa('#tq-ex-answers .tq-ex__verdict');
			check('result: reviewed answers: Correct / Not correct for 8, marks for 2', qa('.tq-ex__verdict.is-correct, .tq-ex__verdict.is-wrong').length === 8 && v.length === 10, v.length);
			check('result: no correct option shown to the learner', !/Correct option|correctOption/.test(txt(q('.tq-ex'))));
			var e = qa('[data-tq-ex-earlier]');
			check('result: one earlier attempt button', e.length === 1 && /1/.test(txt(e[0])), e.length);
			noTeacher('result'); targets(q('.tq-ex'), 'result'); noScroll();
			click(e[0]);
			return until(function () { return q('.tq-ex__note') && /1/.test(txt(q('.tq-ex__note'))); }, 5000);
		}).then(function () {
			check('earlier: read-only earlier result', q('.tq-ex__outcome').classList.contains('is-notyet') && !q('[data-tq-ex-again]') && !q('.tq-ex input, .tq-ex textarea'));
			check('earlier: fetched through the learner route', xlog(/^GET me\/exam\/attempts\/\d+$/) === 1);
			var back = qa('.tq-ex__actions button').filter(function (b) { return txt(b) === T.backToResult; })[0];
			check('earlier: back button', !!back);
			noTeacher('earlier'); targets(q('.tq-ex'), 'earlier'); noScroll();
			if (back) { click(back); }
			check('earlier: back to the latest result', q('.tq-ex__outcome').classList.contains('is-pass'));
		});
	}
	function fail() {
		return openHash('#tq-exam', '.tq-ex__outcome').then(function () {
			check('fail: not-yet outcome', q('.tq-ex__outcome').classList.contains('is-notyet') && txt(q('.tq-ex__outcome-head')) === T.failHead);
			var a = q('[data-tq-ex-again]');
			check('fail: Take Another Challenge', !!a && txt(a) === T.again);
			targets(q('.tq-ex'), 'fail'); noScroll();
			click(a);
			return dialogYes();
		}).then(function () {
			return until(function () { return qa('.tq-ex__question').length === 10; }, 5000);
		}).then(function () {
			check('fail: retry opens a new attempt', qa('.tq-ex__question').length === 10 && xlog(/begin/) === 1);
			check('fail: the new attempt starts empty', qa('.tq-ex__radio:checked').length === 0);
			noTeacher('retry');
		});
	}
	function prev() {
		return openHash('#tq-exam', '[data-tq-ex-begin]').then(function () {
			var b = q('[data-tq-ex-begin]');
			check('demo: intro with Begin disabled and the note', b.disabled && txt(q('#tq-ex-demo')) === T.demoNote && b.getAttribute('aria-describedby') === 'tq-ex-demo');
			check('demo: nothing fetched', ((window.__exam || {}).log || []).length === 0);
			noTeacher('demo'); noScroll();
		});
	}

	/* ---------------- Teacher ---------------- */
	function list() {
		return openHash('#tq-t-exams', '.tq-ex__table').then(function () {
			check('list: title', title() === TT.lTitle, title());
			var rows = qa('.tq-ex__table tbody tr');
			check('list: six learners', rows.length === 6, rows.length);
			check('list: waiting first (oldest first)', /101/.test(txt(q('th', rows[0]))) && /102/.test(txt(q('th', rows[1]))) && rows[0].classList.contains('is-waiting'));
			check('list: Mark links only for waiting, Open for released', qa('[data-tq-ex-mark]').length === 3 && qa('.tq-ex__table a.tq-work__btn--primary').length === 2);
			check('list: draft marks note', qa('.tq-ex__draftnote').length === 1);
			var r103 = rows.filter(function (r) { return /103/.test(txt(q('th', r))); })[0];
			check('list: progression column (released pass = eligible)', r103 && txt(r103).indexOf(TT.eligible) !== -1, txt(r103));
			check('list: locked learners listed', qa('.tq-ex__st--locked').length === 2);
			check('list: menu entry Exams current', !!q('[data-tq-nav="t-exams"][aria-current="page"], [aria-current="page"][data-tq-nav="t-exams"]') || qa('[aria-current="page"]').some(function (a) { return /t-exams/.test(a.getAttribute('href') || ''); }), qa('[aria-current="page"]').map(function (a) { return a.getAttribute('href'); }).join(','));
			targets(q('.tq-ex'), 'list'); noScroll();
			click(q('[data-tq-ex-mark]'));
			return until(function () { return q('.tq-ex__panel--final'); }, 6000);
		}).then(function () {
			check('list: Mark opens the marking screen', location.hash === '#tq-t-exam-700' && !!q('.tq-ex__panel--final'), location.hash);
		});
	}
	function mark() {
		return openHash('#tq-t-exam-700', '.tq-ex__panel--final').then(function () {
			check('mark: title and learner', title() === TT.mTitle && /101/.test(txt(q('.tq-ex__sub'))), title());
			check('mark: eight automatic answers with the correct option and reason', qa('.tq-ex__auto').length === 8 && qa('.tq-ex__why').length === 8);
			check('mark: two written panels, model answer, three criteria each', qa('.tq-ex__panel--written').length === 2 && qa('.tq-ex__model').length === 2 && qa('.tq-ex__select').length === 6);
			check('mark: selects labelled and default "–"', qa('.tq-ex__select').every(function (s) { return q('label[for="' + s.id + '"]') && s.value === ''; }));
			check('mark: comment boxes labelled with a hint', qa('[data-tq-ex-comment]').every(function (a) { return q('label[for="' + a.id + '"]') && a.getAttribute('aria-describedby'); }));
			var base = txt(q('[data-tq-ex-total]'));
			check('mark: live final from the automatic part', /\d/.test(base), base);
			click(q('[data-tq-ex-release]'));
			check('mark: release without marks refused in the page', txt(q('.tq-ex__flash')) === TT.needAll && xlog(/marks/) === 0, txt(q('.tq-ex__flash')));
			qa('.tq-ex__select').forEach(function (s) { setVal(s, '4'); });
			check('mark: the final follows the marks', txt(q('[data-tq-ex-total]')) !== base, txt(q('[data-tq-ex-total]')));
			targets(q('.tq-ex'), 'mark'); noScroll();
			qa('[data-tq-ex-comment]').forEach(function (a) { setVal(a, 'Synthetic teacher comment.'); });
			click(q('[data-tq-ex-draft]'));
			return until(function () { return xlog(/marks .*"release":false/) === 1 && q('[data-tq-ex-release]') && !q('[data-tq-ex-release]').disabled; }, 5000);
		}).then(function () {
			check('mark: Save as draft sent, still editable', xlog(/marks .*"release":false/) === 1 && !q('.tq-ex__select').disabled);
			check('mark: draft kept the marks', qa('.tq-ex__select').every(function (s) { return s.value === '4'; }));
			click(q('[data-tq-ex-release]'));
			return dialogYes();
		}).then(function () {
			return until(function () { return qa('.tq-ex__select').length && qa('.tq-ex__select').every(function (s) { return s.disabled; }); }, 5000);
		}).then(function () {
			check('mark: released: read-only, no buttons', !q('[data-tq-ex-release]') && !q('[data-tq-ex-draft]') && qa('[data-tq-ex-comment]').every(function (a) { return a.readOnly; }));
			check('mark: release sent once', xlog(/marks .*"release":true/) === 1);
			check('mark: released note', /Synthetic Teacher A/.test(txt(q('.tq-ex__note'))), txt(q('.tq-ex__note')));
			noScroll();
		});
	}
	function over() {
		return openHash('#tq-teacher', '.tq-ts-card--exams').then(function () {
			check('overview: Examinations card', !!q('.tq-ts-card--exams'));
			var chip = q('[data-tq-ex-chip]');
			check('overview: "Exams · 2 waiting" chip links to the list', chip && /2/.test(txt(chip)) && chip.getAttribute('href') === '#tq-t-exams', txt(chip));
			check('overview: Exams marked bar', qa('.tq-ts-bar').some(function (b) { return /1/.test(txt(b)); }));
			noScroll();
		});
	}

	/* ---------------- 0.14.0 progress reports (mockreports.js, made-up data) ---------------- */
	var RT = (cfg().i18n || {}).reports || {};
	function rlog(re) { return ((window.__reports || {}).log || []).filter(function (l) { return re.test(l); }).length; }
	var EMAIL = /@example\.test|user_email|synthetic-\d+@/;
	function rpCommon(name) {
		check(name + ': no e-mail address on the page', !EMAIL.test(document.body.innerText));
		check(name + ': no private file strings', !SECRET.test(document.documentElement.outerHTML), (SECRET.exec(document.documentElement.outerHTML) || [])[0]);
		targets(q('.tq-rp'), name); noScroll();
	}
	function rpMenu(name) {
		var a = qa('a[href$="#tq-t-reports"]').filter(function (x) { return x.getAttribute('data-tq-nav') === 't-reports'; });
		check(name + ': menu entry Progress reports is a link (no Soon)', a.length >= 1 && !qa('.tq-nav-soon').some(function (s) { return /Progress reports/.test(txt(s)); }));
		check(name + ': menu entry marked current', a.some(function (x) { return x.getAttribute('aria-current') === 'page'; }));
	}
	function rpList() {
		return openHash('#tq-t-reports', '.tq-rp__table--list tbody tr').then(function () {
			check('reports: title', title() === RT.lTitle, title());
			rpMenu('reports');
			var rows = qa('.tq-rp__table--list tbody tr');
			check('reports: one row per learner (25)', rows.length === 25, rows.length);
			check('reports: columns Learner, Verified, Exam, Badges, Progression, Report', qa('.tq-rp__table--list thead th').map(txt).join('|') === [RT.colLearner, RT.colVerified, RT.colExam, RT.colBadges, RT.colProg, RT.colReport].join('|'), qa('.tq-rp__table--list thead th').map(txt).join('|'));
			var names = rows.map(function (r) { return txt(q('th', r)).replace(/^\S\s/, ''); });
			var sorted = names.slice().sort(function (a, b) { return a.localeCompare(b, undefined, { sensitivity: 'base' }); });
			check('reports: sorted by name by default', JSON.stringify(names) === JSON.stringify(sorted), names.slice(0, 3).join(','));
			var first = rows[0];
			check('reports: first row values (18/18, 86/100, 3/5, Eligible)', /18\/18/.test(txt(first)) && /86\/100/.test(txt(first)) && /3\/5/.test(txt(first)) && txt(first).indexOf(RT.eligible) !== -1, txt(first));
			check('reports: Pending and — shown', rows.some(function (r) { return txt(r).indexOf(RT.pending) !== -1; }) && rows.some(function (r) { return /—/.test(txt(r)); }));
			check('reports: Report buttons link to one report', qa('[data-tq-rp-open]').length === 25 && /#tq-t-report-\d+$/.test(q('[data-tq-rp-open]').getAttribute('href')));
			setVal(q('#tq-rp-search'), 'yara');
			check('reports: search by name', qa('.tq-rp__table--list tbody tr').length === 1 && /Yara Node/.test(txt(q('.tq-rp__table--list tbody tr'))) && /1 learner/.test(txt(q('.tq-rp__count'))));
			setVal(q('#tq-rp-search'), 'zzz');
			check('reports: no match message', !!q('.tq-rp__listwrap .tq-rp__msg'));
			setVal(q('#tq-rp-search'), '');
			setVal(q('#tq-rp-sort'), 'verified');
			check('reports: sort by verified puts 18/18 first', /18\/18/.test(txt(q('.tq-rp__table--list tbody tr'))));
			setVal(q('#tq-rp-sort'), 'name');
			rpCommon('reports');
			click(q('[data-tq-rp-open]'));
			return until(function () { return q('.tq-rp__table--sections'); });
		}).then(function (t) {
			check('reports: Report opens the learner report', !!t && /^#tq-t-report-\d+$/.test(location.hash), location.hash);
		});
	}
	function rpOne() {
		return openHash('#tq-t-report-101', '.tq-rp__table--sections').then(function () {
			check('report: title is the learner name only', title() === 'Ama Test', title());
			check('report: subtitle', txt(q('.tq-rp__sub')) === RT.rSub, txt(q('.tq-rp__sub')));
			rpMenu('report');
			var pb = q('[data-tq-rp-print]');
			check('report: Print / Save PDF button', !!pb && txt(pb) === RT.print);
			var line = txt(q('.tq-rp__line'));
			check('report: summary line', line.indexOf('Verified · 18/18') !== -1 && line.indexOf('Exam · 86/100') !== -1 && line.indexOf('Badges · 3/5') !== -1, line);
			check('report: progression text', txt(q('.tq-rp__prog')) === RT.progEligible);
			var rows = qa('.tq-rp__table--sections tbody tr');
			check('report: 18 section rows (9 steps, 7 stages, 2 written answers)', rows.length === 18, rows.length);
			check('report: first row Activity 1 · Predict', /^Activity 1 · Predict/.test(txt(rows[0])), txt(rows[0]));
			check('report: written answer rows last', /Written answer 2/.test(txt(rows[17])), txt(rows[17]));
			check('report: evidence level Independent on stage 1', /Project stage 1\s*Verified\s*Independent/.test(txt(rows[9])), txt(rows[9]));
			check('report: evidence level — elsewhere', /—$/.test(txt(rows[0])));
			check('report: table header Section / Status / Evidence level', qa('.tq-rp__table--sections thead th').map(txt).join('|') === [RT.colSection, RT.colStatus, RT.colLevel].join('|'));
			var hist = qa('.tq-rp__table--history tbody tr');
			check('report: history rows (reviews and badges)', hist.length === 16, hist.length);
			check('report: history shows badge awards and reviewer names', hist.some(function (r) { return /Strategic Planner badge\s*Badge awarded\s*Synthetic Teacher A/.test(txt(r)); }));
			var notes = qa('.tq-rp__note');
			check('report: teacher notes: 3 comments + 2 badge explanations', notes.length === 5 && qa('.tq-rp__note--badge').length === 2, notes.length);
			check('report: no "Progress report" user id text', !/\b101\b/.test(document.querySelector('.tq-rp').innerText));
			var area = q('#tq-rp-summary');
			check('report: summary textarea with label', !!area && !!q('label[for="tq-rp-summary"]') && area.value === 'Made-up summary: strong reasoning in every stage.');
			check('report: printed copy of the summary', txt(q('.tq-rp__printed')) === area.value);
			check('report: last saved line', /Synthetic Teacher A/.test(txt(q('.tq-rp__last'))));
			rpCommon('report');
			area.focus();
			setVal(area, 'Made-up summary, second version.');
			check('report: counter follows typing', txt(q('.tq-rp__counter')) === '32 / 2000 characters', txt(q('.tq-rp__counter')));
			area.blur();
			return until(function () { return rlog(/^PUT chapters\/1\/reports\/101\/summary/) === 1 && txt(q('.tq-rp__flash')) === RT.saved; }, 4000);
		}).then(function (ok) {
			check('report: saved on blur (one PUT)', !!ok, rlog(/^PUT/));
			check('report: printed copy updated', txt(q('.tq-rp__printed')) === 'Made-up summary, second version.');
			click(q('[data-tq-rp-save]'));
			return sleep(300);
		}).then(function () {
			check('report: Save with no change sends nothing', rlog(/^PUT/) === 1);
			var area = q('#tq-rp-summary');
			setVal(area, new Array(2002).join('x'));
			check('report: counter warns over 2000', q('.tq-rp__counter').classList.contains('is-over'));
			click(q('[data-tq-rp-save]'));
			return sleep(300);
		}).then(function () {
			check('report: over 2000 characters refused in the page (no PUT)', rlog(/^PUT/) === 1 && q('.tq-rp__flash').classList.contains('is-error'), txt(q('.tq-rp__flash')));
			setVal(q('#tq-rp-summary'), 'Made-up summary, third version.');
			click(q('[data-tq-rp-save]'));
			return until(function () { return rlog(/^PUT/) === 2; }, 4000);
		}).then(function (ok) {
			check('report: Save button sends the summary', !!ok);
			var back = q('.tq-rp__back');
			check('report: back link to the list', !!back && back.getAttribute('href') === '#tq-t-reports');
		});
	}
	function rpPending() {
		return openHash('#tq-t-report-103', '.tq-rp__table--sections').then(function () {
			var line = txt(q('.tq-rp__line'));
			check('pending report: Exam · Pending', line.indexOf('Exam · ' + RT.pending) !== -1, line);
			var rows = qa('.tq-rp__table--sections tbody tr');
			check('pending report: written answers Waiting', /Waiting/.test(txt(rows[16])) && /Waiting/.test(txt(rows[17])));
			check('pending report: statuses use the five words', rows.every(function (r) { return /(Verified|Revise|Clarify|Waiting|Not started)/.test(txt(r)); }));
			check('pending report: Not yet text', txt(q('.tq-rp__prog')) === RT.progNotYet);
			check('pending report: empty summary prints "No summary yet."', txt(q('.tq-rp__printed')) === RT.noSummary);
			rpCommon('pending report');
		});
	}
	function rpLinks() {
		return openHash('#tq-t-learners', '.tq-bg__roster tbody tr').then(function () {
			var links = qa('.tq-rp__rosterlink');
			check('links: My learners has a Report column', links.length === qa('.tq-bg__roster tbody tr').length && qa('.tq-bg__roster thead th').map(txt).indexOf(RT.colReport) !== -1, links.length);
			check('links: roster Report link names the learner', /Open the progress report of /.test(links[0].getAttribute('aria-label') || ''));
			targets(q('.tq-bg__roster'), 'links: roster'); noScroll();
			return openHash('#tq-learner-102', '[data-tq-rp-learner]');
		}).then(function (a) {
			check('links: learner view has Progress report', !!a && txt(a) === RT.learnerLink && a.getAttribute('href') === '#tq-t-report-102');
			if (a) { targets(a.parentNode, 'links: learner view'); click(a); }
			return until(function () { return q('.tq-rp__table--sections') && title() === 'Bo Sample'; });
		}).then(function (ok) {
			check('links: Progress report opens that report', !!ok, title());
		});
	}
	function rpPrint() {
		return openHash('#tq-t-report-101', '.tq-rp__table--sections').then(function () {
			check('print page: report painted, print marks set', document.documentElement.classList.contains('tq-rp-open') && qa('.tq-rp-path').length > 0);
			location.hash = '#tq-t-reports';
			return until(function () { return q('.tq-rp__table--list'); });
		}).then(function () {
			check('print page: leaving the report removes the print marks', !document.documentElement.classList.contains('tq-rp-open') && qa('.tq-rp-path').length === 0);
			location.hash = '#tq-t-report-101';
			return until(function () { return q('.tq-rp__table--sections') && document.documentElement.classList.contains('tq-rp-open'); });
		}).then(function (ok) {
			check('print page: back on the report', !!ok);
		});
	}
	function rpLearner() {
		var c = cfg();
		check('learner page: no report config or texts', !c.reports && !(c.i18n && c.i18n.reports));
		check('learner page: no Progress reports link', !qa('a[href$="#tq-t-reports"]').length);
		return openHash('#tq-exam', '.tq-ex').then(function () {
			location.hash = '#tq-t-reports';
			return sleep(600);
		}).then(function () {
			check('learner page: #tq-t-reports does not open', !q('.tq-rp'));
			check('learner page: no report request', rlog(/reports/) === 0);
		});
	}


	/* ---------------- 0.14.1 Class overview (mockov0141.js, made-up data) ---------------- */
	function ovOn() {
		return openHash('#tq-teacher', '.tq-ts-panel--progress').then(function () { return until(function () { return q('[data-tq-ex-bar]') && window.__ov141 && window.__ov141.seen; }, 8000); }).then(function () {
			var o = window.__ov141 || {};
			var ring = q('.tq-ts-ring');
			var bars = qa('.tq-ts-bar').map(function (b) { return txt(q('.tq-ts-bar__label', b)); });
			check('ov-on: the overview route sent badges and the exam-aware ring', o.seen === 1 && typeof o.badges === 'number' && typeof o.meeting === 'number', JSON.stringify(o));
			check('ov-on: ring number = eligible learners of Progress reports', ring && txt(q('.tq-ts-ring__num', ring)) === o.meeting + ' / ' + o.learners, txt(ring));
			check('ov-on: ring label and aria-label', ring && /Eligible/.test(txt(q('.tq-ts-ring__label', ring))) && ring.getAttribute('aria-label') === o.meeting + ' / ' + o.learners + ' ' + txt(q('.tq-ts-ring__label', ring)), ring && ring.getAttribute('aria-label'));
			var b = qa('.tq-ts-bar').filter(function (x) { return /Badges awarded/.test(txt(x)); })[0];
			check('ov-on: "Badges awarded" is a normal bar (no Soon)', b && !q('.tq-ts-soon', b) && !b.classList.contains('tq-ts-bar--soon'), b && b.className);
			check('ov-on: "Badges awarded" shows learners with a badge / learners', b && txt(q('.tq-ts-bar__num', b)) === o.badges + '/' + o.learners, b && txt(b));
			var fill = b && q('.tq-ts-bar__fill', b);
			var pct = o.learners ? Math.round(o.badges * 100 / o.learners) : 0;
			check('ov-on: badge bar track with a fill of the right width', fill && q('.tq-ts-bar__track', b).getAttribute('role') === 'img' && q('.tq-ts-bar__track', b).getAttribute('aria-label') === o.badges + '/' + o.learners && Math.abs(parseFloat(fill.style.width) - pct) <= 1, fill && fill.style.width);
			check('ov-on: Exams marked bar still filled by the examination', !!q('[data-tq-ex-bar]'));
			check('ov-on: no "Soon" chip left in Chapter progress', !qa('.tq-ts-panel--progress .tq-ts-soon').length, qa('.tq-ts-panel--progress .tq-ts-soon').length);
			check('ov-on: bar order Activities, Project, Exams, Badges', /Badges awarded/.test(bars[bars.length - 1] || '') && bars.length === 4, bars.join('|'));
			check('ov-on: no private file strings', !SECRET.test(document.documentElement.outerHTML));
			noScroll();
		});
	}
	function ovOff() {
		return openHash('#tq-teacher', '.tq-ts-panel--progress').then(function () { return until(function () { return q('[data-tq-ex-bar]'); }, 8000); }).then(function () {
			var b = qa('.tq-ts-bar').filter(function (x) { return /Badges awarded/.test(txt(x)); })[0];
			check('ov-off: without a badges value the bar keeps "Soon"', b && !!q('.tq-ts-soon', b) && b.classList.contains('tq-ts-bar--soon') && !q('.tq-ts-bar__track', b), b && b.className);
			check('ov-off: ring shows the overview count unchanged', /^\d+ \/ \d+$/.test(txt(q('.tq-ts-ring__num'))), txt(q('.tq-ts-ring__num')));
			noScroll();
		});
	}

	var run = { 'ex-intro': intro, 'ex-locked': locked, 'ex-q': draft, 'ex-wait': waiting, 'ex-result': result, 'ex-fail': fail, 'ex-prev': prev, 'ex-list': list, 'ex-mark': mark, 'ex-over': over, 'rp-list': rpList, 'rp-one': rpOne, 'rp-pending': rpPending, 'rp-links': rpLinks, 'rp-print': rpPrint, 'rp-learner': rpLearner, 'ov-on': ovOn, 'ov-off': ovOff }[SC];
	window.addEventListener('load', function () {
		(run ? run() : Promise.resolve(check('known scenario', false, SC))).catch(function (e) { check('no script error', false, e && e.message); }).then(function () {
			check('no uncaught errors', !(window.__errors || []).length, (window.__errors || []).join(' | '));
			finish();
		});
	});
	window.__errors = [];
	window.addEventListener('error', function (e) { window.__errors.push(e.message); });
}());
