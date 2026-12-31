/* 0.8.0 lesson page for a learner who gets Home (scratch harness, synthetic data). ?s=<scenario>. */
(function () {
	'use strict';
	var Q = location.search, S = (/[?&]s=([a-z0-9]+)/.exec(Q) || [0, ''])[1];
	if (/shot/.test(Q)) { return; }
	var M = window.__mock, W = window.innerWidth;
	var st = {}; try { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); } catch (e) { st = {}; }
	var lines = st.lines || [];
	function check(name, ok, info) { lines.push((ok ? 'PASS  ' : 'FAIL  ') + name + (ok || info === undefined ? '' : ' (' + info + ')')); try { sessionStorage.setItem('tqprog', JSON.stringify(lines)); } catch (e) {} }
	function vis(el) { if (!el) { return false; } var r = el.getBoundingClientRect(); var c = getComputedStyle(el); return r.width > 0 && r.height > 0 && c.visibility !== 'hidden' && c.display !== 'none'; }
	function q(s) { return document.querySelector(s); }
	function finish() { sessionStorage.removeItem('tqtest'); var n = lines.length, f = lines.filter(function (l) { return /^FAIL/.test(l); }).length; var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = lines.join('\n') + '\n' + (n - f) + ' of ' + n + ' checks passed.'; (parent !== window ? parent.document.body : document.body).appendChild(pre); }
	function leave(phase, btn) { sessionStorage.setItem('tqtest', JSON.stringify({ phase: phase, lines: lines })); (btn || q('[data-tq-dash-back]')).click(); }
	function fmt(s, v) { return String(s || '').replace('%s', v).replace('%1$s', v); }
	function frame() {
		check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth);
		check('left menu hidden for a Home learner', !vis(q('.tq-nav')));
		check('"← Dashboard" in the top bar, menu button gone', vis(q('.tq-tb__dash')) && !vis(q('[data-tq-nav-open]')));
		check('"Course lessons" in the top bar', vis(q('.tq-tb__lessons')));
		var dl = q('.tq-tb__dash'), dc = dl && getComputedStyle(dl);
		check('"← Dashboard" is readable: white on navy, rounded', !!dc && dc.backgroundColor === 'rgb(19, 34, 65)' && dc.color === 'rgb(255, 255, 255)' && parseFloat(dc.borderTopLeftRadius) >= 8, dc && dc.backgroundColor + ' / ' + dc.color + ' / ' + dc.borderTopLeftRadius);
		check('top bar buttons at least 44px high', q('.tq-tb__dash').getBoundingClientRect().height >= 44 && q('.tq-tb__lessons').getBoundingClientRect().height >= 44);
	}
	function later(ms, fn) { setTimeout(fn, ms); }
	var C3 = window.__CONTENT3 || {};
	function a2() { return (C3.activities || [])[1] || {}; }

	function run() {
		if (st.phase === 'back2') {
			check('Back from Home returns to the lesson at its activity, no redirect loop', /#tq-activity-1$/.test(location.href) && !document.documentElement.classList.contains('tq-dash-leaving') && vis(q('.tq-work')), location.hash);
			return finish();
		}
		if (S === 'act2') {
			frame();
			var head = fmt(a2().predict && a2().predict.heading, 2);
			check('Activity 2 reopens at its saved prediction page (2)', !!head && document.body.textContent.indexOf(head) >= 0, head);
			location.hash = '#tq-vault';
			later(700, function () {
				var ret = q('[data-tq-vault-return]');
				check('Tool Vault shows "Return to Activity 2"', vis(ret) && /Activity 2/.test(ret.textContent), ret && ret.textContent);
				check('places are sent at most once every 5 seconds (the newest place wins)', (M.positions || []).length === 1, (M.positions || []).length);
				ret.click();
				later(700, function () {
					check('Return goes back to Activity 2 at the same prediction page', /#tq-activity-2$/.test(location.href) && document.body.textContent.indexOf(head) >= 0);
					var sent = (M.positions || []).map(function (p) { return p.body; }).filter(function (b) { return b && b.key === 'activity-2'; });
					check('Activity 2 place sent with prediction 2', sent.some(function (b) { return b.step === '0' && b.prediction === 2; }), JSON.stringify(sent.slice(-2)));
					location.hash = '#tq-vault-drive';
					later(700, function () {
						var card = q('[data-tq-vault-anchor="drive"]');
						check('#tq-vault-drive opens the Tool Vault at that tool, highlighted and focused', !!card && card.classList.contains('tq-vt--focus') && card.contains(document.activeElement), card ? card.className : 'no card');
						location.hash = '#tq-activity-2';
						later(600, function () {
							document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
							later(300, function () {
								check('Esc does not leave the activity', /#tq-activity-2$/.test(location.href) && vis(q('.tq-work')));
								var lb = q('.tq-tb__lessons'); lb.click();
								later(200, function () {
									check('"Course lessons" opens Tutor\'s lesson list (aria-expanded true)', lb.getAttribute('aria-expanded') === 'true' || document.body.classList.contains('tq-lessons-drawer'));
									document.body.click();
									later(200, function () {
										leave('act2');
									});
								});
							});
						});
					});
				});
			});
			return;
		}
		if (S === 'trial') {
			frame();
			var on = q('.tq-a3__tabs--sub [aria-selected="true"]');
			var subs = document.querySelectorAll('.tq-a3__tabs--sub [role="tab"]');
			check('Activity 2 reopens at its saved trial tab (Test 3)', !!on && on === subs[2], on && on.textContent);
			if (subs[3]) { subs[3].click(); }
			later(5600, function () {
				var last = (M.positions || []).map(function (p) { return p.body; }).filter(function (b) { return b && b.key === 'activity-2'; }).pop();
				check('a trial tab click (Compare) is saved as trial 4', !!last && last.step === '1' && last.trial === 4, JSON.stringify(last));
				finish();
			});
			return;
		}
		if (S === 'fail') {
			frame();
			var ta = q('.tq-work textarea');
			check('Activity 1 has a text box', !!ta);
			if (!ta) { return finish(); }
			ta.value = 'SYNTH unsaved learner sentence'; ta.dispatchEvent(new Event('input', { bubbles: true }));
			M.mode = 'offline';
			q('[data-tq-dash-back]').click();
			later(2500, function () {
				var note = q('[data-tq-leave-note]');
				check('save fails: the learner stays on the page', /#tq-activity-1$/.test(location.href) && !document.documentElement.classList.contains('tq-dash-leaving'));
				check('the text is still in the box', q('.tq-work textarea').value === 'SYNTH unsaved learner sentence');
				check('an alert explains and offers Try again', !!note && note.getAttribute('role') === 'alert' && vis(note.querySelector('.tq-ws-note__retry')));
				check('nothing about the text in localStorage or sessionStorage', JSON.stringify(localStorage).indexOf('SYNTH') < 0 && JSON.stringify(sessionStorage).indexOf('SYNTH') < 0);
				M.mode = 'normal';
				var retry = note && note.querySelector('.tq-ws-note__retry');
				if (!retry) { return finish(); }
				sessionStorage.setItem('tqtest', JSON.stringify({ phase: 'retry after a failed save', lines: lines.concat(['PASS  Try again pressed with the connection back']) }));
				retry.click();
				later(3000, function () { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); lines = st.lines || lines; check('Try again saved and left (still here after 3 s?)', false, 'no navigation'); finish(); });
			});
			return;
		}
		if (S === 'locked') {
			frame();
			var work = q('.tq-work');
			check('locked Activity 3 shows why it is locked', !!work && /Activity 2/.test(work.textContent));
			check('locked Activity 3 has no editable square, choice or text box', !q('.tq-work .tq-a3__cell:not([disabled])') && !q('.tq-work textarea:not([disabled])'));
			return finish();
		}
		if (S === 'act3') {
			frame();
			var cell = Array.prototype.filter.call(document.querySelectorAll('.tq-a3__cell'), function (c) { return c.getAttribute('data-k') !== '0,0'; })[2];
			check('Activity 3 grid present', !!cell);
			if (!cell) { return finish(); }
			var k = cell.getAttribute('data-k'); cell.click();
			var opt = q('.tq-a3__choice .tq-a3__opt'); var id = opt && opt.getAttribute('data-id'); if (opt) { opt.click(); }
			later(6500, function () {
				var d = M.lastDraft || {};
				check('square ("point") is in the saved draft', d.point === k, JSON.stringify({ point: d.point }));
				check('direction ("pred") is in the saved draft', !!id && d.pred === id, JSON.stringify({ pred: d.pred }));
				finish();
			});
			return;
		}
		if (S === 'act3rt' && st.phase !== 'act3rt-back') {
			frame();
			var cells = Array.prototype.filter.call(document.querySelectorAll('.tq-a3__cell[data-k]'), function (c) { return c.getAttribute('data-k') !== '0,0'; });
			var cl = cells[2];
			check('Activity 3 grid present', !!cl);
			if (!cl) { return finish(); }
			var kk = cl.getAttribute('data-k'); cl.click();
			var op = q('.tq-a3__choice .tq-a3__opt'); var oid = op && op.getAttribute('data-id'); if (op) { op.click(); }
			later(6500, function () {
				var d = M.lastDraft || {};
				check('square and direction saved before leaving', d.point === kk && d.pred === oid, JSON.stringify({ point: d.point, pred: d.pred }));
				sessionStorage.setItem('tqrtpick', JSON.stringify({ point: kk, pred: oid }));
				leave('act3rt');
			});
			return;
		}
		if (S === 'act3rt' && st.phase === 'act3rt-back') {
			var want = JSON.parse(sessionStorage.getItem('tqrtpick') || '{}');
			check('Continue from Home opened Activity 3', /#tq-activity-3$/.test(location.href) && vis(q('.tq-work')), location.hash);
			var picked = q('.tq-a3__cell--pick[data-k]');
			check('the chosen square is still selected', !!picked && picked.getAttribute('data-k') === want.point && picked.getAttribute('aria-pressed') === 'true', picked ? picked.getAttribute('data-k') + ' vs ' + want.point : 'none selected');
			var on = q('.tq-a3__choice .tq-a3__opt[aria-pressed="true"]');
			check('the chosen direction is still selected', !!on && on.getAttribute('data-id') === want.pred, on ? on.getAttribute('data-id') + ' vs ' + want.pred : 'none selected');
			sessionStorage.removeItem('tqsrv17'); sessionStorage.removeItem('tqrtpick');
			return finish();
		}
		if (S === 'back') {
			frame();
			leave('back');
			return;
		}
		if (S === 'off') {
			check('setting off / Modern: menu button, no "← Dashboard"', vis(q('[data-tq-nav-open]')) || vis(q('.tq-nav')), 'menu');
			check('no "← Dashboard" and no top-bar "Course lessons"', !q('.tq-tb__dash') && !q('.tq-tb__lessons'));
			check('empty address shows My chapter (no redirect)', !document.documentElement.classList.contains('tq-dash-leaving') && /l80-/.test(location.href));
			return finish();
		}
		check('unknown scenario ' + S, false);
		finish();
	}
	window.addEventListener('load', function () { setTimeout(run, 1500); });
	window.addEventListener('pageshow', function (e) { if (e.persisted) { try { st = JSON.parse(sessionStorage.getItem('tqtest') || '{}'); } catch (x) { st = {}; } lines = st.lines || lines; check('page came back from the browser cache', true); setTimeout(run, 800); } });
}());
