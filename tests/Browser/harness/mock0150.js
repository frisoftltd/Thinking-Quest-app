// 0.15.0 copy of mock.js: version 4 is the current activity version (id 14), version 3 (id 13) is sent in activity_versions
// for items listed in window.__PIN3; Activity 2 needs no match; the prediction lock and the ignored match follow
// ActivityV3Rules (through TQActivity3.pure.keepTurns, the same rules); modes lostreply / err500 / offline fail one submit.
// In-memory fake of the tangnest-quest/v1 work API (scratch only). Same rules as the server:
// status + lock_version checked together; request_id replay returns the first result.
(function () {
	var M = window.__mock = { mode: 'normal', puts: 0, posts: 0, inflight: 0, maxInflight: 0, log: [], userId: 10, idb: 0 };
	var items = {};
	['activity-1', 'activity-2', 'activity-3'].forEach(function (k, i) {
		items[15 + i] = { id: 15 + i, key: k, status: 'draft', state: 'not_started', draft: { answers: ['', ''], evidence: '', route: [] }, lock_version: 0, submission_id: 0, saved_at: null, subs: [] };
	});
	if (!window.__previewMode) { items[17].status = 'verified'; items[17].saved_at = '2026-12-23T12:00:00Z'; }
	// 0.6.0: version 3 world (schema 11). Activities start empty in the v3 shape; locks follow the server rules.
	var V3 = !!window.__V3;
	var FLOWS = { 15: 'drive', 16: 'turns', 17: 'grid' };
	function emptyV3(flow) {
		if (flow === 'turns') { return { format: 3, p: ['', '', ''], why: ['', '', ''], t: ['', '', ''], match: '', explain: '', pick: '' }; }
		var v = { format: 3 }; if (flow === 'grid') { v.point = ''; }
		v.pred = ''; v.reason = ''; v.ran = false; v.where = ''; v.face = ''; v.match = ''; v.explain = ''; v.blocks = []; return v;
	}
	if (V3) { [15, 16, 17].forEach(function (id) { items[id].status = 'draft'; items[id].saved_at = null; items[id].draft = emptyV3(FLOWS[id]); items[id].cv = 3; }); }
	if (window.__statuses) { Object.keys(window.__statuses).forEach(function (id) { items[id].status = window.__statuses[id]; if (window.__statuses[id] !== 'draft') { items[id].saved_at = '2026-12-23T12:00:00Z'; items[id].submission_id = 80 + (+id); } }); } // 0.8.0 harness
	if (V3 && /[?&]s=act3rt/.test(location.search)) { try { var srv17 = JSON.parse(sessionStorage.getItem('tqsrv17') || 'null'); if (srv17) { items[17].draft = srv17; items[17].saved_at = '2026-12-23T13:05:00Z'; } } catch (e) {} } // round-trip test: the mock server keeps the saved draft
	if (V3 && window.__MIXED) { items[15].cv = 2; items[15].draft = { answers: ['Started before 0.6.0.', ''], evidence: '', route: [] }; items[15].saved_at = '2026-12-20T09:00:00Z'; }
	if (V3 && window.__drafts) { Object.keys(window.__drafts).forEach(function (id) { items[id].draft = JSON.parse(JSON.stringify(window.__drafts[id])); items[id].saved_at = '2026-12-23T12:30:00Z'; items[id].lock_version = 2; }); } // 0.15.0 tests
	function filled(v) { if (Array.isArray(v)) { return v.some(filled); } if (v && typeof v === 'object') { return Object.keys(v).some(function (k) { return k !== 'format' && filled(v[k]); }); } if (typeof v === 'string') { return v.trim() !== ''; } if (typeof v === 'boolean') { return v; } return typeof v === 'number'; }
	function hasWork(it) { return it.status !== 'draft' || it.submission_id > 0 || !!it.file || filled(it.draft); }
	function lockOf(it) {
		if (!V3 || !/^activity-/.test(it.key)) { return 0; }
		var n = +it.key.slice(9);
		if (n === 1 || hasWork(it)) { return 0; }
		var prev = items[13 + n];
		return ['submitted', 'revision', 'verified'].indexOf(prev.status) >= 0 ? 0 : n - 1;
	}
	M.lockOf = function (id) { return lockOf(items[id]); };
	function v3missing(flow, r) {
		var out = [];
		function need(f, empty) { if (empty) { out.push('response.' + f); } }
		function blank(t) { return typeof t !== 'string' || !t.replace(/[\s\u200b]+/g, ''); }
		if (flow === 'turns') {
			for (var i = 0; i < 3; i++) { need('p.' + i, !r.p || !r.p[i]); need('why.' + i, !r.why || blank(r.why[i])); }
			for (i = 0; i < 3; i++) { need('t.' + i, !r.t || !r.t[i]); }
			need('explain', blank(r.explain)); need('pick', !r.pick); return out; // 0.15.0: no manual match
		}
		if (flow === 'grid') { need('point', !r.point); }
		need('pred', !r.pred); need('reason', blank(r.reason)); need('ran', r.ran !== true); need('where', !r.where); need('face', !r.face); need('match', !r.match); need('explain', blank(r.explain));
		if (!r.blocks || !r.blocks.length) { out.push('response.blocks'); } else { r.blocks.forEach(function (b, j) { need('blocks.' + j + '.op', !b.op); need('blocks.' + j + '.v', b.v === null || b.v === undefined); }); }
		return out;
	}
	// 0.4.0 project stages: ids 18-24, drafts in each stage's own shape.
	var SHAPE = { 1: { text: '' }, 2: { text: '' }, 3: { text: '', route: [] }, 4: { blocks: [] }, 5: { tests: [] }, 6: { text: '' }, 7: { text: '' } };
	for (var sn = 1; sn <= 7; sn++) {
		items[17 + sn] = { id: 17 + sn, key: 'stage-' + sn, status: 'draft', state: 'not_started', draft: JSON.parse(JSON.stringify(SHAPE[sn])), lock_version: 0, submission_id: 0, saved_at: null, subs: [], slots: {} };
	}
	M.unlock = function () { [15, 16, 17].forEach(function (id) { items[id].status = 'verified'; items[id].saved_at = '2026-12-23T12:00:00Z'; }); };
	if (window.__unlock) { M.unlock(); }
	if (window.__fb) {
		// 0.5.0 feedback box: activity-1 sent back with two reviews, activity-3 verified with a comment.
		items[15].status = 'revision'; items[15].saved_at = '2026-12-23T12:00:00Z'; items[15].lock_version = 4; items[15].submission_id = 90;
		items[15].draft = { answers: ['My first answer.', 'My second answer.'], evidence: 'What I saw.', route: [] };
		items[15].reviews = [{ decision: 'revision', comment: 'Earlier note: add the distance.', created_at: '2026-12-21T09:00:00Z' }, { decision: 'revision', comment: 'Please explain why the robot turned right.', created_at: '2026-12-22T10:30:00Z' }];
		items[17].reviews = [{ decision: 'verified', comment: 'Clear evidence, well done.', created_at: '2026-12-22T11:00:00Z' }];
	}
	if (window.__prog) {
		// 0.7.1 home in progress (synthetic): activity 1 verified, activity 2 sent back, activity 3 and stage 1 started.
		items[15].status = 'verified'; items[15].saved_at = '2026-12-21T09:00:00Z';
		items[15].reviews = [{ decision: 'verified', comment: 'Synthetic note: clear steps, well done.', created_at: '2026-12-21T09:00:00Z' }];
		items[16].status = 'revision'; items[16].saved_at = '2026-12-22T10:00:00Z'; items[16].lock_version = 3; items[16].submission_id = 91;
		items[16].reviews = [{ decision: 'revision', comment: window.__longfb ? new Array(7).join('Explain how the robot turns at each corner and why the distance matters for the castle route. ') : 'Synthetic note: add one more test and say what changed.', created_at: '2026-12-22T10:30:00Z' }];
		items[17].status = 'draft'; items[17].saved_at = '2026-12-23T08:00:00Z'; if (items[17].draft) { items[17].draft.pred = 'n'; }
		items[18].saved_at = '2026-12-23T09:00:00Z'; items[18].draft = { text: 'synthetic' };
	}
	M.slotPosts = 0; M.slotDeletes = 0; M.lastSlot = null;
	var nextSub = 100, nextFile = 1;
	M.files = 0; M.blobs = 0;
	function pub(it) { return { id: it.id, key: it.key, status: it.status, state: it.status === 'draft' ? (it.saved_at ? 'draft' : 'not_started') : it.status, draft: JSON.parse(JSON.stringify(it.draft)), lock_version: it.lock_version, submission_id: it.submission_id, saved_at: it.saved_at, reviews: JSON.parse(JSON.stringify(it.reviews || [])), file: it.file ? JSON.parse(JSON.stringify(it.file)) : null, files: it.key === 'stage-5' ? JSON.parse(JSON.stringify(it.slots)) : undefined, content_version: /^activity-/.test(it.key) ? (it.cv || 2) : undefined, content_version_id: /^activity-/.test(it.key) ? (it.cv === 3 ? ((window.__PIN3 || []).indexOf(it.id) >= 0 ? 13 : 14) : 9) : undefined, locked: /^activity-/.test(it.key) ? lockOf(it) : undefined }; }
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(typeof body === 'string' ? body : JSON.stringify(body)); }, blob: function () { return Promise.resolve(new Blob(['synthetic'])); } }); }
	function err(status, code, data) { data = data || {}; data.status = status; return res(status, { code: code, message: code, data: data }); }
	M.items = items;
	var origOpen = window.indexedDB && window.indexedDB.open;
	if (window.indexedDB) { window.indexedDB.open = function () { M.idb++; return origOpen.apply(this, arguments); }; }
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		if (url.indexOf('rest-nonce') !== -1) {
			M.log.push('nonce');
			return res(M.mode === 'expired' ? 400 : 200, M.mode === 'expired' ? '0' : 'f00dfeed12');
		}
		var path = url.split('/tangnest-quest/v1/')[1];
		var body = opts.body instanceof FormData ? opts.body : (opts.body ? JSON.parse(opts.body) : null);
		M.log.push(method + ' ' + path);
		M.inflight++;
		M.maxInflight = Math.max(M.maxInflight, M.inflight);
		return new Promise(function (resolve) { setTimeout(resolve, 120); }).then(function () {
			M.inflight--;
			if (M.mode === 'offline') { return Promise.reject(new TypeError('offline')); }
			var m;
			if (method === 'GET' && /^chapters\/1\/work$/.test(path)) {
				var preview = !!window.__previewMode;
				return res(200, { chapter_id: 1, user_id: M.mode === 'expiredOther' ? 99 : M.userId, preview: preview, content_version_id: 9, content: window.__CONTENT, activity_version_id: V3 ? 14 : 0, activity_content: V3 ? window.__CONTENT3 : null, activity_versions: V3 && window.__CONTENT3OLD ? { 13: window.__CONTENT3OLD } : {}, items: preview ? [] : Object.keys(items).map(function (k) { return pub(items[k]); }) });
			}
			// 0.7.0: last place (PositionController). posFail makes every save fail.
			if (/^chapters\/1\/position$/.test(path)) { M.positions = M.positions || []; M.positions.push({ body: body, keepalive: !!opts.keepalive }); if (method !== 'PUT') { return err(404, 'rest_no_route'); } if (window.__previewMode) { return err(404, 'tq_not_found'); } if (M.posFail) { return M.posFail === 'net' ? Promise.reject(new TypeError('offline')) : err(500, 'tq_error'); } return res(200, { saved: true }); }
			if (M.mode === 'expired' || M.mode === 'expiredOther') { return err(401, 'tq_not_logged_in'); }
			// 0.3.6 evidence file: same order of checks as FileController.
			if ((m = /^items\/(\d+)\/file(?:\?lock_version=(\d+)(?:&slot=([a-z0-9-]+))?)?$/.exec(path))) {
				var fi = items[m[1]];
				if (!fi) { return err(404, 'tq_not_found'); }
				M.files++;
				var lock = method === 'POST' ? body.get('lock_version') : m[2];
				var slot = method === 'POST' ? (body.get('slot') || '') : (m[3] || '');
				M.lastSlot = slot;
				// 0.4.0: kinds per item and slot (ProjectRules::file_kinds).
				var kinds = /^activity-|^stage-2$/.test(fi.key) && !slot ? 'both' : (fi.key === 'stage-6' && !slot ? 'project' : (fi.key === 'stage-5' && /^x-[a-z0-9]{8}$/.test(slot) ? 'both' : ''));
				if (!kinds) { return err(422, 'tq_invalid', { fields: ['slot'] }); }
				if (method === 'POST') {
					var f = body.get('file');
					if (!f || !f.size) { return err(422, 'tq_invalid', { fields: ['file'] }); }
					if (f.size > 5242880) { return err(413, 'tq_file_too_big'); }
					var nm = f.name.replace(/\.(vrblocks|vrpython)\.txt$/i, '.$1');
					var ext = (/\.([a-z]+)$/i.exec(nm) || [])[1];
					if (!/^(vrblocks|vrpython|png|jpe?g|webp)$/i.test(ext || '')) { return err(415, 'tq_file_type'); }
					if (kinds === 'project' && !/^(vrblocks|vrpython)$/i.test(ext)) { return res(415, { code: 'tq_file_type', message: 'Only VEXcode VR projects (.vrblocks, .vrpython) can be attached here.', data: { status: 415 } }); }
				}
				if (!(fi.status === 'draft' || fi.status === 'revision')) { return err(409, 'tq_locked', { item: pub(fi) }); }
				if (String(lock) !== String(fi.lock_version)) { return err(409, 'tq_conflict', { item: pub(fi) }); }
				if (lockOf(fi)) { return err(409, 'tq_activity_locked', { item: pub(fi) }); }
				var meta = method === 'POST' ? { id: nextFile++, name: nm, size: f.size, type: /png|jpe?g|webp/i.test(ext) ? 'image' : 'project' } : null;
				if (slot) {
					if (method === 'POST') { M.slotPosts++; fi.slots[slot] = meta; } else { M.slotDeletes++; delete fi.slots[slot]; }
				} else if (method === 'POST') { fi.file = meta; } else { fi.file = null; }
				fi.lock_version++; fi.saved_at = fi.saved_at || '2026-12-24T09:00:00Z';
				return res(200, { item: pub(fi) });
			}
			if ((m = /^files\/(\d+)$/.exec(path)) && method === 'GET') {
				M.blobs++;
				return res(200, 'synthetic');
			}
			if ((m = /^items\/(\d+)\/(draft|submit|withdraw)$/.exec(path))) {
				var it = items[m[1]];
				if (!it) { return err(404, 'tq_not_found'); }
				if (m[2] === 'draft') {
					M.puts++;
					if (M.mode === 'locked') { it.status = 'submitted'; it.lock_version++; if (it.cv === 3) { it.draft = JSON.parse(JSON.stringify(it.draft)); it.draft.explain = 'SUBMITTED ELSEWHERE'; } else { it.draft.answers[0] = 'SUBMITTED ELSEWHERE'; } return err(409, 'tq_locked', { item: pub(it) }); }
					if (M.mode === 'conflict') { M.mode = 'normal'; it.lock_version++; if (it.cv === 3) { it.draft = JSON.parse(JSON.stringify(it.draft)); if (it.draft.blocks && it.draft.blocks[0]) { it.draft.blocks[0].v = 600; } it.draft.explain = 'TEXT FROM OTHER TAB'; } else { it.draft.answers[0] = 'TEXT FROM OTHER TAB'; } it.saved_at = '2026-12-23T13:04:00Z'; return err(409, 'tq_conflict', { item: pub(it) }); }
					if (lockOf(it)) { M.lockedPuts = (M.lockedPuts || 0) + 1; return err(409, 'tq_activity_locked', { item: pub(it) }); }
					if (it.cv === 3 && (!body.response || body.response.format !== 3)) { return err(422, 'tq_invalid', { fields: ['response.format'] }); }
					if (!(it.status === 'draft' || it.status === 'revision')) { return err(409, 'tq_locked', { item: pub(it) }); }
					if (body.lock_version !== it.lock_version) { return err(409, 'tq_conflict', { item: pub(it) }); }
					M.lastDraft = JSON.parse(JSON.stringify(body.response)); if (it.id === 17 && /[?&]s=act3rt/.test(location.search)) { sessionStorage.setItem('tqsrv17', JSON.stringify(body.response)); }
					if (it.cv === 3 && it.id === 16) { body.response = window.TQActivity3.pure.keepTurns(body.response, it.draft, it.status === 'revision' && !!M.predictOpen); } // 0.15.0
					it.draft = body.response; it.lock_version++; it.saved_at = '2026-12-23T13:05:00Z';
					return res(200, { item: pub(it) });
				}
				if (m[2] === 'submit') {
					M.posts++;
					var first = it.subs.filter(function (s) { return s.request_id === body.request_id; })[0];
					if (first) { return res(200, { item: pub(it), submission: first }); }
					var r = body.response;
					if (it.cv === 3 && it.id === 16 && r && typeof r === 'object') { r = window.TQActivity3.pure.keepTurns(r, it.draft, it.status === 'revision' && !!M.predictOpen); } // 0.15.0
					if (M.mode === 'err500') { M.mode = 'normal'; M.failed = (M.failed || 0) + 1; return res(500, { code: 'x', message: 'x', data: { status: 500 } }); }
					var missing = [];
					if (/^stage-/.test(it.key)) {
						var n = +it.key.slice(6);
						var keysOk = Object.keys(r).sort().join() === Object.keys(SHAPE[n]).sort().join();
						if (!keysOk) { missing.push('response'); }
						if ('text' in SHAPE[n] && !String(r.text || '').trim()) { missing.push('response.text'); }
						if (n === 3 && !(r.route || []).some(function (s) { return s.k < 2; })) { missing.push('response.route'); }
						if (n === 4 && !(r.blocks || []).length) { missing.push('response.blocks'); }
						if (n === 5 && (!(r.tests || []).length || r.tests.some(function (t) { return !t.saved; }))) { missing.push('response.tests'); }
						if (n === 6 && !it.file) { missing.push('file'); }
						M.lastStageBody = JSON.parse(JSON.stringify(body));
					} else if (it.cv === 3) {
						if (lockOf(it)) { return err(409, 'tq_activity_locked', { item: pub(it) }); }
						missing = v3missing(FLOWS[it.id], r);
						if (!missing.length && M.forceInvalid) { missing = M.forceInvalid; M.forceInvalid = null; }
						M.lastV3Submit = JSON.parse(JSON.stringify(body));
					} else {
						if (!r.answers[0].trim()) { missing.push('response.answers.0'); }
						if (!r.answers[1].trim()) { missing.push('response.answers.1'); }
						if (!r.evidence.trim()) { missing.push('response.evidence'); }
					}
					if (missing.length) { return err(422, 'tq_invalid', { fields: missing }); }
					if (!(it.status === 'draft' || it.status === 'revision')) { return err(409, 'tq_locked', { item: pub(it) }); }
					if (/^stage-/.test(it.key) && ![15, 16, 17].every(function (id) { return items[id].status === 'verified'; })) { return err(409, 'tq_project_locked', { item: pub(it) }); }
					if (body.lock_version !== it.lock_version) { return err(409, 'tq_conflict', { item: pub(it) }); }
					var sub = { id: nextSub++, revision_no: it.subs.length + 1, submitted_at: '2026-12-23T13:06:00Z', request_id: body.request_id };
					it.subs.push(sub); it.draft = r; it.status = 'submitted'; it.lock_version++; it.submission_id = sub.id; it.saved_at = '2026-12-23T13:06:00Z';
					M.notes = (M.notes || 0) + 1; M.lastSubmitted = JSON.parse(JSON.stringify(r));
					if (M.mode === 'lostreply') { M.mode = 'normal'; M.failed = (M.failed || 0) + 1; return Promise.reject(new TypeError('reply lost')); }
					return res(200, { item: pub(it), submission: sub });
				}
				if (it.status !== 'submitted') { return err(409, 'tq_locked', { item: pub(it) }); }
				if (body.lock_version !== it.lock_version || body.submission_id !== it.submission_id) { return err(409, 'tq_conflict', { item: pub(it) }); }
				it.status = 'draft'; it.submission_id = 0; it.lock_version++;
				return res(200, { item: pub(it) });
			}
			return err(404, 'tq_not_found');
		});
	};
}());
