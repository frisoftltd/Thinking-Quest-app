// 0.4.0 Final Project checks (scratch only). Writes results into <pre id="tq-results">.
(function () {
	var results = [];
	var M = window.__mock;
	var W = window.innerWidth;
	function ok(name, cond, detail) { console.log((cond ? 'PASS ' : 'FAIL ') + name); results.push((cond ? 'PASS  ' : 'FAIL  ') + name + (cond ? '' : '  -> ' + detail)); }
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function $(sel) { return document.querySelector(sel); }
	function $$(sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); }
	function gs(n) { return getComputedStyle(n); }
	function type(node, text) { node.value = text; node.dispatchEvent(new Event('input', { bubbles: true })); }
	function btn(text) { return $$('.tq-work button').filter(function (b) { return b.textContent.trim() === text; }); }
	function msg() { var s = $('.tq-work .tq-work__savebar .tq-work__message'); return s ? s.textContent : ''; }
	function pill() { var s = $('.tq-work .tq-work__savebar .tq-work__pill'); return s ? s.textContent : ''; }
	function head() { return [($('.tq-work__bar-num') || {}).textContent, ($('.tq-work__bar-title') || {}).textContent].join(' | '); }
	function go(hash) { location.replace(hash); return wait(500); }
	function pickFile(input, name, bytes) {
		var dt = new DataTransfer();
		dt.items.add(new File([bytes || 'synthetic project'], name));
		input.files = dt.files;
		input.dispatchEvent(new Event('change', { bubbles: true }));
	}
	function dialogOk() { var b = $$('.tq-work__dialog button').filter(function (x) { return x.textContent === 'OK' || /Yes/.test(x.textContent); })[0]; if (b) { b.click(); } return !!b; }
	function finish() {
		var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = results.join('\n') + '\n' + results.filter(function (r) { return r.indexOf('PASS') === 0; }).length + ' of ' + results.length + ' checks passed.';
		document.body.appendChild(pre);
	}
	function noOverflow(name) {
		var s = $('.tq-work');
		ok(name + ': no sideways scrolling', s && s.scrollWidth <= s.clientWidth + 1, s && (s.scrollWidth + ' > ' + s.clientWidth));
	}
	function taps(name) {
		var small = $$('.tq-work button, .tq-work a, .tq-work select, .tq-work input[type=number], .tq-work input[type=file]').filter(function (n) {
			var r = n.getBoundingClientRect();
			return r.width > 0 && r.height > 0 && r.height < 43.5 && !n.closest('.tq-work__sr');
		});
		ok(name + ': every control at least 44px tall', !small.length, small.map(function (n) { return (n.className || n.tagName) + '=' + Math.round(n.getBoundingClientRect().height); }).join(', '));
	}
	var preview = !!window.__previewMode;
	var unlocked = !!window.__unlock;
	var notReady = !document.querySelector('[data-tq-work]');
	var run = notReady ? notReadyRun : (preview ? previewRun : (unlocked ? unlockedRun : lockedRun));
	wait(500).then(run).catch(function (e) { ok('no exception', false, e && e.stack); }).then(function () {
		ok('nothing stored in the browser (localStorage, IndexedDB)', localStorage.length === 0 && sessionStorage.length === 0 && (!M || M.idb === 0));
		finish();
	});

	function notReadyRun() {
		var card = $('.tq-phase--project');
		ok('not ready: project card says Opening soon, no project link', card && /Opening soon/.test(card.textContent) && !$('a[href="#tq-project"]'));
		return go('#tq-project').then(function () { ok('not ready: no project screen', !$('.tq-work')); });
	}

	function previewRun() {
		var card = $('.tq-phase--project');
		ok('preview home: Open disabled, Explore link', card.querySelector('button.tq-btn--cyan').disabled && !!card.querySelector('a.tq-btn--secondary[href="#tq-project"]'));
		return go('#tq-project').then(function () {
			ok('preview project: preview note and "Complete the three activities first."', /Preview: nothing is saved/.test($('.tq-work').textContent) && ($('.tq-proj__notice') || {}).textContent === 'Complete the three activities first.');
			ok('preview project: Draft pills', $$('.tq-proj__pill').every(function (p) { return p.textContent === 'Draft'; }) && $$('.tq-proj__pill').length === 7);
			btn('Open stage →')[2].click();
			return wait(500);
		}).then(function () {
			ok('preview stage 3: no save bar, planner works locally', !$('.tq-work__savebar') && !!$('.tq-proj__castle'));
			btn('+ Add')[0].click();
			return wait(1800);
		}).then(function () {
			ok('preview stage 3: step drawn, nothing sent', $$('.tq-proj__command').length === 1 && M.puts === 0 && M.posts === 0, M.log.join(','));
			return go('#tq-stage-6');
		}).then(function () {
			ok('preview stage 6: file picker disabled', $('#tq-file-stage-6') && $('#tq-file-stage-6').disabled);
		});
	}

	function homeChecks(open) {
		var card = $('.tq-phase--project');
		var openBtn = card.querySelector('.tq-btn--cyan');
		var explore = card.querySelector('a.tq-btn--secondary');
		ok('home: card title, text and V1.5 note', /Mission: Castle Explorer/.test(card.textContent) && (open ? /🔓 All three activities have been verified\. Your seven-stage project is available\./ : /🔒 Complete teacher verification of all three activities to unlock the chapter project\. You can explore the stages and save drafts now\./).test(card.querySelector('.tq-soft-note').textContent));
		ok('home: Open My Final Project → ' + (open ? 'enabled link' : 'disabled button'), openBtn.textContent === 'Open My Final Project →' && (open ? openBtn.tagName === 'A' && openBtn.getAttribute('href') === '#tq-project' : openBtn.disabled));
		ok('home: Explore project link, white outlined', explore && explore.textContent === 'Explore project' && gs(explore).backgroundColor === 'rgb(255, 255, 255)' && gs(explore).borderTopColor === 'rgb(203, 220, 230)');
		ok('home: buttons 44px tall, 12px apart', openBtn.getBoundingClientRect().height >= 44 && Math.round(explore.getBoundingClientRect().left - openBtn.getBoundingClientRect().right) === 12 || W < 500, Math.round(explore.getBoundingClientRect().left - openBtn.getBoundingClientRect().right));
		ok('home: positive note green when open', !open || gs(card.querySelector('.tq-soft-note')).backgroundColor === 'rgb(228, 247, 238)');
		ok('home: Project stages verified 0/7 (live count)', ($('[data-tq-count="stages"]') || {}).textContent === '0' && /0\/7/.test($('[data-tq-count="stages"]').parentNode.textContent));
	}

	function projectChecks(open) {
		ok('project: header My Final Project | Seven thinking stages', head() === 'My Final Project | Seven thinking stages', head());
		ok('project: eyebrow in capitals', ($('.tq-proj__eyebrow') || {}).textContent === 'My Final Project · Chapter 1 Capstone' && gs($('.tq-proj__eyebrow')).textTransform === 'uppercase');
		ok('project: title and intro', $('#tq-work-title').textContent === '🏰 Castle Explorer — My Final Project' && /Seven stages document your thinking\./.test($('.tq-proj__small').textContent));
		ok('project: lock notice ' + (open ? 'hidden' : 'shown (preview text)'), open ? !$('.tq-proj__notice') : $('.tq-proj__notice').textContent === 'Preview mode: you may explore and save a draft, but the project cannot be submitted before all three activities are verified.');
		var hint = $('.tq-proj__hint');
		ok('project: Castle Explorer hint with Open VEXcode VR ↗ (new tab)', hint && /🏰 Castle Explorer mission/.test(hint.textContent) && /Castle Crasher Playground/.test(hint.textContent) && hint.querySelector('a').getAttribute('href') === 'https://vr.vex.com/' && hint.querySelector('a').target === '_blank' && /Open VEXcode VR ↗/.test(hint.querySelector('a').textContent));
		var cards = $$('.tq-proj__stage');
		ok('project: 7 stage cards, V1.5 names', cards.length === 7 && cards.map(function (c) { return c.querySelector('h3').textContent; }).join('|') === '1. My Goal|2. My Knowledge|3. My Strategy|4. My Algorithm|5. My Experiments|6. My Final Proof|7. My Reflection');
		ok('project: Open stage → on every card', btn('Open stage →').length === 7);
		var c0 = gs(cards[0]);
		ok('project: card values (1px #dce7ee, radius 16, padding 15)', c0.borderTopWidth === '1px' && c0.borderTopColor === 'rgb(220, 231, 238)' && c0.borderTopLeftRadius === '16px' && c0.paddingTop === '15px', [c0.borderTopWidth, c0.borderTopColor, c0.borderTopLeftRadius].join(' '));
		var tops = cards.slice(0, 3).map(function (c) { return Math.round(c.getBoundingClientRect().top); });
		ok('project: 3 cards a row on a wide window, 1 on phones', W >= 900 ? tops[0] === tops[1] && tops[1] === tops[2] : tops[0] < tops[1], tops.join(','));
		ok('project: progress panel', /Project progress/.test($('.tq-proj__panel').textContent) && /0 of 7 stages verified · Not yet approved/.test($('.tq-proj__panel').textContent) && /inside each stage, not in a separate conversation feed/.test($('.tq-proj__panel').textContent));
		noOverflow('project');
		taps('project');
	}

	function stageBasics(n, name, open) {
		ok('stage ' + n + ': header ' + name + ' | Castle Explorer', head() === name + ' | Castle Explorer', head());
		ok('stage ' + n + ': ← All 7 stages', btn('← All 7 stages').length === 1);
		ok('stage ' + n + ': STAGE ' + n + ' OF 7', $('.tq-proj__eyebrow').textContent === 'Stage ' + n + ' of 7' && gs($('.tq-proj__eyebrow')).textTransform === 'uppercase');
		ok('stage ' + n + ': title and description box', $('#tq-work-title').textContent === name && gs($('.tq-proj__desc')).borderLeftColor === 'rgb(8, 182, 183)');
		ok('stage ' + n + ': lock notice ' + (open ? 'hidden' : 'shown'), open ? !$('.tq-proj__notice') : $('.tq-proj__notice').textContent === 'Save a draft now. Your teacher needs to verify all three activities before you can submit project stages.');
	}

	function lockedRun() {
		homeChecks(false);
		$('.tq-phase--project a.tq-btn--secondary').click();
		return wait(500).then(function () {
			ok('Explore project opens #tq-project', location.hash === '#tq-project' && !!$('.tq-work.tq-work--project'));
			projectChecks(false);
			btn('Open stage →')[0].click();
			return wait(500);
		}).then(function () {
			stageBasics(1, 'My Goal', false);
			ok('stage 1: My thinking label and V1.5 placeholder', $('.tq-proj__label').textContent === 'My thinking' && /visit four castles without touching them/.test($('.tq-proj__text').placeholder));
			ok('stage 1: no file box', !$('.tq-work__filebox'));
			ok('stage 1: save bar Draft · All stages · Save draft · Submit stage (disabled)', pill() === 'Draft' && btn('All stages').length === 1 && btn('Save draft').length === 1 && btn('Submit stage').length === 1 && btn('Submit stage')[0].disabled);
			ok('stage 1: no Next before submitting', btn('Next Thinking Stage →').length === 0);
			type($('.tq-proj__text'), 'Draft goal');
			return wait(2200);
		}).then(function () {
			ok('stage 1: draft saved before unlock', M.items[18].draft.text === 'Draft goal' && Object.keys(M.items[18].draft).join() === 'text' && /Saved at/.test($('.tq-work__status').textContent), JSON.stringify(M.items[18].draft));
			btn('Submit stage')[0].click();
			return wait(400);
		}).then(function () {
			ok('stage 1: Submit stays disabled, nothing sent', M.posts === 0);
			btn('All stages')[0].click();
			return wait(400);
		}).then(function () {
			ok('All stages returns to the list; stage 1 pill Draft', location.hash === '#tq-project' && $$('.tq-proj__pill')[0].textContent === 'Draft');
			return go('#tq-stage-2');
		}).then(function () {
			stageBasics(2, 'My Knowledge', false);
			ok('stage 2: 📎 Evidence box', /📎 Evidence/.test(($('.tq-work__filehead') || {}).textContent || '') && $('#tq-file-stage-2').accept === '.vrblocks,.vrpython,.png,.jpg,.jpeg,.webp,.txt');
			pickFile($('#tq-file-stage-2'), 'shot.png', '\x89PNG');
			return wait(700);
		}).then(function () {
			ok('stage 2: screenshot uploaded', M.items[19].file && M.items[19].file.name === 'shot.png' && /shot\.png/.test($('.tq-work__filestate').textContent));
			return go('#tq-stage-3');
		}).then(function () {
			stageBasics(3, 'My Strategy', false);
			var moves = $$('.tq-proj__moves .tq-proj__tiny');
			ok('stage 3: Draw my pathway / Route controls', $$('.tq-proj__h3').map(function (x) { return x.textContent; }).join('|') === 'Draw my pathway|Route controls');
			ok('stage 3: 5 moves, Drive forward pressed', moves.map(function (b) { return b.textContent; }).join('|') === '↑ Drive forward|↓ Drive reverse|↶ Turn left|↷ Turn right|⚑ Mark visit' && moves[0].getAttribute('aria-pressed') === 'true' && gs(moves[0]).backgroundColor === 'rgb(19, 34, 65)');
			ok('stage 3: amount 100 mm, colour Red, + Add', $('.tq-proj__amount').value === '100' && $('.tq-proj__unit').textContent === 'mm' && $('.tq-proj__select').value === '0' && btn('+ Add').length === 1);
			ok('stage 3: map with grid, START, 5 castles', !!$('.tq-proj__castle') && $$('.tq-proj__castle g[transform^="translate"] rect').length >= 5 && /START/.test($('.tq-proj__castle').textContent) && /url\(#tq-proj-squares\)/.test($('.tq-proj__castle > rect').getAttribute('fill')));
			ok('stage 3: map status line', /2,000 × 2,000 mm · Heading 0° · 0 visits marked/.test($('.tq-proj__mapstatus').textContent) && /At the start · Dashed lines mean reverse\./.test($('.tq-proj__mapstatus').textContent), $('.tq-proj__mapstatus').textContent);
			ok('stage 3: No steps yet.', /No steps yet\./.test($('.tq-proj__stack').textContent));
			$('.tq-proj__amount').value = '0';
			btn('+ Add')[0].click();
			ok('stage 3: 0 refused with the V1.5 message', /Enter a positive value up to 3000 mm/.test($('.tq-proj__msg').textContent));
			$('.tq-proj__amount').value = '12.5';
			btn('+ Add')[0].click();
			ok('stage 3: 12.5 refused', $$('.tq-proj__command').length === 0);
			$('.tq-proj__amount').value = '500';
			btn('+ Add')[0].click();
			moves[3].click();
			ok('stage 3: Turn right shows 90 degrees', $('.tq-proj__amount').value === '90' && $('.tq-proj__unit').textContent === 'degrees');
			$('.tq-proj__amount').value = '361';
			btn('+ Add')[0].click();
			ok('stage 3: 361° refused', /Enter a positive value up to 360°/.test($('.tq-proj__msg').textContent));
			$('.tq-proj__amount').value = '90';
			btn('+ Add')[0].click();
			$$('.tq-proj__moves .tq-proj__tiny')[4].click();
			ok('stage 3: Mark visit hides the amount', $('.tq-proj__amount').hidden && $('.tq-proj__unit').textContent === 'Stop here' && btn('Mark visit').length === 1);
			btn('Mark visit')[0].click();
			var rows = $$('.tq-proj__command');
			ok('stage 3: three steps listed', rows.length === 3 && rows.map(function (r) { return r.querySelector('b').textContent; }).join('|') === '1. ↑ Drive forward 500 mm|2. ↷ Turn right 90°|3. ⚑ Mark visit', rows.map(function (r) { return r.textContent; }).join('|'));
			ok('stage 3: colour after a visit moves to Green', $('.tq-proj__select').value === '1');
			ok('stage 3: map draws the line, label and visit', $$('.tq-proj__castle path[stroke="#c22947"]').length === 1 && /500 mm/.test($('.tq-proj__castle').textContent) && $$('.tq-proj__castle circle[r="57"]').length === 1);
			ok('stage 3: status heading 90°, 1 visit, 500 mm from start', /Heading 90° · 1 visits marked/.test($('.tq-proj__mapstatus').textContent) && /500 mm from start/.test($('.tq-proj__mapstatus').textContent), $('.tq-proj__mapstatus').textContent);
			ok('stage 3: step buttons Edit ↑ ↓ ×, first ↑ and last ↓ disabled', rows[0].querySelectorAll('button').length === 4 && rows[0].querySelectorAll('button')[1].disabled && rows[2].querySelectorAll('button')[2].disabled && rows[0].querySelector('button').getAttribute('aria-label') === 'Edit step 1');
			rows[1].querySelectorAll('button')[3].click();
			ok('stage 3: × deletes a step', $$('.tq-proj__command').length === 2);
			btn('Undo')[0].click();
			ok('stage 3: Undo brings it back', $$('.tq-proj__command').length === 3);
			$$('.tq-proj__command')[0].querySelector('button').click();
			ok('stage 3: Edit loads the step (Update step)', $('.tq-proj__amount').value === '500' && btn('Update step').length === 1);
			$('.tq-proj__amount').value = '600';
			btn('Update step')[0].click();
			ok('stage 3: step updated', /600 mm/.test($$('.tq-proj__command')[0].textContent));
			type($('.tq-proj__text'), 'Castle at the top first.');
			return wait(2200);
		}).then(function () {
			ok('stage 3: route and text saved in the V1.5 shape', JSON.stringify(M.items[20].draft) === JSON.stringify({ text: 'Castle at the top first.', route: [{ k: 0, v: 600, c: 0 }, { k: 3, v: 90, c: 0 }, { k: 4, v: 0, c: 0 }] }), JSON.stringify(M.items[20].draft));
			btn('Reset')[0].click();
			ok('stage 3: Reset asks Clear these steps?', /Clear these steps\?/.test(($('.tq-work__dialog') || {}).textContent || ''));
			$$('.tq-work__dialog button')[0].click();
			ok('stage 3: Cancel keeps the steps', $$('.tq-proj__command').length === 3);
			noOverflow('stage 3');
			taps('stage 3');
			var cols = $$('.tq-proj__split-col').map(function (c) { return Math.round(c.getBoundingClientRect().top); });
			ok('stage 3: map and controls side by side when wide, stacked when narrow', W > 900 ? cols[0] === cols[1] : cols[0] < cols[1], cols.join(','));
			return go('#tq-stage-4');
		}).then(function () {
			stageBasics(4, 'My Algorithm', false);
			ok('stage 4: My saved pathway / My instructions', $$('.tq-proj__h3').map(function (x) { return x.textContent; }).join('|') === 'My saved pathway|My instructions');
			ok('stage 4: map shows the stage 3 pathway', /600 mm/.test($('.tq-proj__castle').textContent));
			ok('stage 4: 4 moves (no Mark visit), no colour', $$('.tq-proj__moves .tq-proj__tiny').length === 4 && !$('.tq-proj__select'));
			ok('stage 4: no My thinking box', !$('.tq-proj__text'));
			ok('stage 4: Submit My Algorithm', btn('Submit My Algorithm').length === 1);
			$('.tq-proj__amount').value = '400';
			btn('+ Add')[0].click();
			return wait(2200);
		}).then(function () {
			ok('stage 4: blocks saved', JSON.stringify(M.items[21].draft) === JSON.stringify({ blocks: [{ k: 0, v: 400 }] }), JSON.stringify(M.items[21].draft));
			ok('stage 4: algorithm step border blue', gs($('.tq-proj__command')).borderLeftColor === 'rgb(8, 120, 186)');
			return go('#tq-stage-5');
		}).then(function () {
			stageBasics(5, 'My Experiments', false);
			ok('stage 5: tip and See my algorithm', /Test one part of your route at a time\./.test($('.tq-proj__tip').textContent) && $('.tq-proj__details summary').textContent === 'See my algorithm' && /Drive forward 400 mm/.test($('.tq-proj__details').textContent));
			btn('+ Add experiment')[0].click();
			return wait(300);
		}).then(function () {
			var trial = $('.tq-proj__trial');
			ok('stage 5: Experiment 1 form (4 prompts, result, optional evidence)', /Experiment 1/.test(trial.textContent) && trial.querySelectorAll('textarea').length === 4 && trial.querySelector('select') && /Optional evidence/.test(trial.textContent) && trial.querySelectorAll('textarea')[3].placeholder === 'If it worked, leave this blank.');
			btn('Save experiment')[0].click();
			ok('stage 5: incomplete experiment refused', /Complete your prediction, observation and result\./.test(trial.textContent));
			pickFile(trial.querySelector('input[type=file]'), 'trial.vrblocks');
			return wait(700);
		}).then(function () {
			var trial = $('.tq-proj__trial');
			ok('stage 5: experiment file uploaded to its own slot', M.slotPosts === 1 && /^x-[a-z0-9]{8}$/.test(M.lastSlot) && /trial\.vrblocks/.test(trial.textContent), M.lastSlot);
			var ts = trial.querySelectorAll('textarea');
			type(ts[0], 'Trip to castle 1'); type(ts[1], 'Stop near it'); type(ts[2], 'It stopped near it');
			var sel = trial.querySelector('select'); sel.value = 'worked'; sel.dispatchEvent(new Event('change'));
			btn('Save experiment')[0].click();
			return wait(2200);
		}).then(function () {
			var art = $('article.tq-proj__trial');
			ok('stage 5: saved as Test 1 · Worked as expected, No change needed', art && /Test 1 · Worked as expected/.test(art.textContent) && /No change needed/.test(art.textContent));
			ok('stage 5: Download trial.vrblocks and Edit experiment', btn('Download trial.vrblocks').length === 1 && btn('Edit experiment').length === 1);
			var t = M.items[22].draft.tests[0];
			ok('stage 5: test saved on the server (id, a, r, saved)', t && Object.keys(t).join() === 'id,a,r,saved' && t.r === 'worked' && t.saved === true && 'x-' + t.id === M.lastSlot, JSON.stringify(M.items[22].draft));
			btn('Edit experiment')[0].click();
			return wait(300);
		}).then(function () {
			btn('Remove')[0] && btn('Remove').filter(function (b) { return !b.closest('.tq-work__filestate'); })[0].click();
			ok('stage 5: Remove asks Remove this experiment?', /Remove this experiment\?/.test(($('.tq-work__dialog') || {}).textContent || ''));
			dialogOk();
			return wait(2400);
		}).then(function () {
			ok('stage 5: experiment and its file removed', M.items[22].draft.tests.length === 0 && M.slotDeletes === 1 && !$('.tq-proj__trial'), JSON.stringify(M.items[22].draft) + ' del=' + M.slotDeletes);
			return go('#tq-stage-6');
		}).then(function () {
			stageBasics(6, 'My Final Proof', false);
			ok('stage 6: How my program works', $('.tq-proj__label').textContent === 'How my program works');
			ok('stage 6: Upload My Final Project box (projects only)', $('.tq-work__filehead').textContent === 'Upload My Final Project' && /Upload your finished \.vrblocks project\./.test($('.tq-work__filebox').textContent) && $('#tq-file-stage-6').accept === '.vrblocks,.vrpython,.txt');
			var before = M.files;
			pickFile($('#tq-file-stage-6'), 'shot.png', '\x89PNG');
			ok('stage 6: a screenshot is refused in the browser', M.files === before && /Choose a \.vrblocks project file\./.test($('.tq-work__filebox').textContent));
			pickFile($('#tq-file-stage-6'), 'final.vrpython');
			return wait(700);
		}).then(function () {
			ok('stage 6: final project uploaded', M.items[23].file && M.items[23].file.name === 'final.vrpython');
			return go('#tq-stage-7');
		}).then(function () {
			stageBasics(7, 'My Reflection', false);
			noOverflow('stage 7');
			taps('stage 7');
			var bar = $('.tq-work__savebar');
			ok('save bar sticky at the bottom, as wide as the cards', gs(bar).position === 'sticky' && Math.abs(bar.getBoundingClientRect().width - $('.tq-proj__work').getBoundingClientRect().width) < 2, bar.getBoundingClientRect().width + ' vs ' + $('.tq-proj__work').getBoundingClientRect().width);
			$('.tq-work__btn--back').click();
			return wait(400);
		}).then(function () {
			ok('← Back closes to the home, focus on the project link', !$('.tq-work') && location.hash === '' && document.activeElement === $('a[href="#tq-project"]'), location.hash + ' ' + (document.activeElement && document.activeElement.outerHTML.slice(0, 80)));
			ok('home: activity count unchanged by stages', ($$('[data-tq-count="verified"]')[0] || {}).textContent === '1');
		});
	}

	function unlockedRun() {
		homeChecks(true);
		$('.tq-phase--project a.tq-btn--cyan').click();
		return wait(500).then(function () {
			projectChecks(true);
			return go('#tq-stage-1');
		}).then(function () {
			stageBasics(1, 'My Goal', true);
			ok('stage 1: Submit stage enabled', !btn('Submit stage')[0].disabled);
			btn('Submit stage')[0].click();
			return wait(400);
		}).then(function () {
			ok('stage 1: empty text: Write your response first., nothing sent', msg() === 'Write your response first.' && M.posts === 0 && document.activeElement === $('.tq-proj__text'), msg());
			type($('.tq-proj__text'), 'Visit four castles.');
			btn('Submit stage')[0].click();
			return wait(900);
		}).then(function () {
			var box = $('.tq-proj__success');
			ok('stage 1: submitted box (V1.5)', box && $('.tq-proj__success-title').textContent === 'My Goal submitted!' && /Waiting for review/.test(box.textContent) && /Your teacher can now review your work\./.test(box.textContent));
			ok('stage 1: focus on the submitted box', document.activeElement === $('.tq-proj__success-title'));
			ok('stage 1: Awaiting teacher, Edit response, Next Thinking Stage → (bar and rail)', pill() === 'Awaiting teacher' && btn('Edit response').length === 1 && btn('Next Thinking Stage →').length === 2 && btn('Save draft').length === 0);
			ok('stage 1: text read-only', $('.tq-proj__text').readOnly);
			ok('stage 1: request body is the stage shape', JSON.stringify(M.lastStageBody.response) === JSON.stringify({ text: 'Visit four castles.' }));
			btn('← All 7 stages')[0].click();
			return wait(400);
		}).then(function () {
			ok('project: stage 1 pill Not yet reviewed (gold)', $$('.tq-proj__pill')[0].textContent === 'Not yet reviewed' && gs($$('.tq-proj__pill')[0]).backgroundColor === 'rgb(255, 240, 200)');
			return go('#tq-stage-1');
		}).then(function () {
			btn('Edit response')[0].click();
			ok('Edit response asks first', /already submitted this work/.test(($('.tq-work__dialog') || {}).textContent || ''));
			dialogOk();
			return wait(700);
		}).then(function () {
			ok('Edit response: editable again (withdrawn)', M.items[18].status === 'draft' && btn('Submit stage').length === 1 && !$('.tq-proj__text').readOnly);
			return go('#tq-stage-3');
		}).then(function () {
			$$('.tq-proj__moves .tq-proj__tiny')[4].click();
			btn('Mark visit')[0].click();
			type($('.tq-proj__text'), 'Plan');
			btn('Submit stage')[0].click();
			return wait(400);
		}).then(function () {
			ok('stage 3: only a visit: Draw your route with drive commands.', msg() === 'Draw your route with drive commands.', msg());
			return go('#tq-stage-4');
		}).then(function () {
			btn('Submit My Algorithm')[0].click();
			return wait(300);
		}).then(function () {
			ok('stage 4: Add your first block.', msg() === 'Add your first block.', msg());
			return go('#tq-stage-5');
		}).then(function () {
			btn('Submit stage')[0].click();
			ok('stage 5: no experiments: Complete and save each experiment first.', msg() === 'Complete and save each experiment first.', msg());
			return go('#tq-stage-6');
		}).then(function () {
			type($('.tq-proj__text'), 'It drives to three castles.');
			btn('Submit stage')[0].click();
			return wait(300);
		}).then(function () {
			ok('stage 6: no file: Upload your final .vrblocks file first.', msg() === 'Upload your final .vrblocks file first.' && M.posts === 1, msg());
			pickFile($('#tq-file-stage-6'), 'final.vrblocks');
			return wait(800);
		}).then(function () {
			btn('Submit stage')[0].click();
			return wait(900);
		}).then(function () {
			ok('stage 6: submitted with the file', M.items[23].status === 'submitted' && /My Final Proof submitted!/.test($('.tq-proj__success').textContent));
			return go('#tq-stage-7');
		}).then(function () {
			type($('.tq-proj__text'), 'I learned to test in small steps.');
			M.items[15].status = 'submitted'; // A teacher takes a verification back: the server refuses.
			btn('Submit stage')[0].click();
			return wait(900);
		}).then(function () {
			ok('stage 7: server lock (409 tq_project_locked) shows the V1.5 lock text', msg() === 'Save a draft now. Your teacher needs to verify all three activities before you can submit project stages.' && M.items[24].status === 'draft', msg());
			M.items[15].status = 'verified';
			btn('Submit stage')[0].click();
			return wait(900);
		}).then(function () {
			ok('stage 7: Return to Chapter Overview → after submitting', btn('Return to Chapter Overview →').length === 2);
			btn('Return to Chapter Overview →')[0].click();
			return wait(400);
		}).then(function () {
			ok('stage 7: Return to Chapter Overview closes the screen', !$('.tq-work') && location.hash === '');
		});
	}
}());
