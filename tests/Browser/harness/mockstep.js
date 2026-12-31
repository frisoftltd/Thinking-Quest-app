// Fake of the 0.9.0 step-review API (scratch only, synthetic learners). Same rules as StepRules / TeacherQueue:
// Ready = one row per item, Clarify / Revise / Replies = one row per step, oldest first.
// Teacher side builds on mockreview.js rows (M.rev.rows); learner side adds `steps` to the work items of mock.js.
(function () {
	var M = window.__mock;
	var R = M.rev;
	var S = M.step = { posts: [], replies: [], log: [] };
	var STEPS = ['predict', 'test', 'check'];
	function stepsFor(key) { return /^activity-/.test(key) ? STEPS : ['stage']; }
	function iso(min) { var d = new Date(Date.UTC(2026, 11, 20, 8, 0, 0) + min * 60000); return d.toISOString().replace('.000', ''); }
	function blank(at) { return { state: 'ready', decision: '', comment: '', legacy: false, reviewer: '', at: null, question: '', replies: [], since: at || null }; }
	var nextReview = 5000;
	// ---------- Teacher rows ----------
	if (R && R.rows) {
		Object.keys(R.rows).forEach(function (key) {
			Object.keys(R.rows[key]).forEach(function (u, i) {
				var row = R.rows[key][u];
				row.steps = {};
				stepsFor(key).forEach(function (st) {
					var e = blank(row.submitted_at);
					if (row.state === 'verified') { e.state = 'verified'; e.decision = 'verified'; e.legacy = true; e.reviewer = 'Teacher One'; e.at = iso(620); }
					if (row.state === 'revision') { e.state = 'revise'; e.decision = 'revision'; e.comment = 'Please explain why the robot turned right.'; e.legacy = true; e.reviewer = 'Teacher One'; e.at = iso(610); e.since = iso(610); }
					if (row.state === 'not_started') { e.state = row.draft ? 'in_progress' : 'not_started'; e.since = null; }
					row.steps[st] = e;
				});
				if (key === 'activity-1' && row.state === 'submitted') {
					if (i === 1) { set(row, 'predict', 'verified', 'verified', ''); set(row, 'test', 'clarify', 'clarify', 'Synthetic question: which way did the robot face at the start?'); }
					if (i === 2) { set(row, 'test', 'clarify', 'clarify', 'Synthetic question: where did you start the run?'); row.steps.test.state = 'replied'; row.steps.test.replies = [{ body: 'Synthetic reply <b>not bold</b>\nsecond line.', at: iso(800) }]; row.steps.test.since = iso(800); }
					if (i === 3) { set(row, 'check', 'revise', 'revision', 'Synthetic note: look at the second block again.'); row.state = 'revision'; }
				}
			});
		});
	}
	function set(row, step, state, decision, comment) {
		var e = row.steps[step];
		e.state = state; e.decision = decision; e.comment = comment; e.legacy = false; e.reviewer = 'Teacher One'; e.at = iso(700 + nextReview % 50); e.since = e.at;
		e.question = decision === 'clarify' ? comment : ''; e.replies = []; e.review_id = nextReview++;
	}
	function itemStatus(row) {
		var st = Object.keys(row.steps).map(function (k) { return row.steps[k].state; });
		if (st.indexOf('revise') >= 0) { return 'revision'; }
		if (st.every(function (s) { return s === 'verified'; })) { return 'verified'; }
		return 'submitted';
	}
	var TAB = { ready: 'ready', clarify: 'clarify', revise: 'revise', replied: 'replies' };
	function allRows() {
		var out = [];
		Object.keys(R.rows).forEach(function (key) { Object.keys(R.rows[key]).forEach(function (u) { out.push(R.rows[key][u]); }); });
		return out;
	}
	function queue(kind) {
		var q = { ready: [], clarify: [], revise: [], replies: [] };
		allRows().forEach(function (row) {
			if (row.state === 'not_started') { return; }
			if (kind === 'activity' && !/^activity-/.test(row.key)) { return; }
			if (kind === 'stage' && !/^stage-/.test(row.key)) { return; }
			var ready = [], of = Object.keys(row.steps).length;
			Object.keys(row.steps).forEach(function (st) {
				var e = row.steps[st], tab = TAB[e.state];
				if (tab === 'ready') { ready.push(st); } else if (tab) { q[tab].push({ tab: tab, user_id: row.user_id, name: row.name, key: row.key, item_id: row.item_id, steps: [st], count: 1, of: of, since: e.since }); }
			});
			if (ready.length) { q.ready.push({ tab: 'ready', user_id: row.user_id, name: row.name, key: row.key, item_id: row.item_id, steps: ready, count: ready.length, of: of, since: row.submitted_at }); }
		});
		Object.keys(q).forEach(function (t) { q[t].sort(function (a, b) { return String(a.since).localeCompare(String(b.since)) || a.name.localeCompare(b.name) || a.key.localeCompare(b.key); }); });
		return q;
	}
	function tabCounts(q) { var c = {}; Object.keys(q).forEach(function (t) { c[t] = q[t].reduce(function (n, r) { return n + (t === 'ready' ? 1 : r.count); }, 0); }); return c; }
	function tags(row) {
		var t = ['all'];
		if (row.state === 'not_started') { t.push('not_started'); return t; }
		var st = Object.keys(row.steps).map(function (k) { return row.steps[k].state; });
		if (st.indexOf('ready') >= 0 || st.indexOf('replied') >= 0) { t.push('waiting'); }
		if (st.indexOf('clarify') >= 0) { t.push('clarify'); }
		if (st.indexOf('revise') >= 0) { t.push('revision'); }
		if (row.state === 'verified') { t.push('verified'); }
		return t;
	}
	function counts(key) {
		var c = { waiting: 0, clarify: 0, revision: 0, verified: 0, not_started: 0, all: 0 };
		Object.keys(R.rows[key]).forEach(function (u) { tags(R.rows[key][u]).forEach(function (t) { c[t]++; }); });
		return c;
	}
	function card(row) {
		var c = JSON.parse(JSON.stringify(row));
		if (c.state === 'not_started') { c.response = null; c.file = null; c.files = {}; c.submission_id = 0; c.submitted_at = null; }
		c.draft = row.state === 'not_started' && row.draft;
		return c;
	}
	// ---------- Learner items (mock.js) ----------
	// window.__steps = { <item id>: { status, steps: { step: {state, comment, decision, question, replies, review_id} } } }
	if (!window.__steps && /[?&]s=l[a-z0-9]*/.test(location.search) && M.items && M.items[15]) {
		// Learner chips: activity 1 sent back (Predict verified, Test question, Check to improve), activity 2 sent with a reply waiting.
		M.items[15].status = 'revision'; M.items[15].saved_at = '2026-12-23T12:00:00Z'; M.items[15].lock_version = 4; M.items[15].submission_id = 90;
		M.items[16].status = 'submitted'; M.items[16].saved_at = '2026-12-23T12:30:00Z'; M.items[16].lock_version = 2; M.items[16].submission_id = 91;
		window.__steps = {
			15: { steps: { predict: { state: 'verified', decision: 'verified', comment: 'Synthetic note: clear prediction.' }, test: { state: 'clarify', decision: 'clarify', comment: 'Synthetic question: where did you start?', question: 'Synthetic question: where did you start?', review_id: 801 }, check: { state: 'revise', decision: 'revision', comment: 'Synthetic note: look at the second block.' } } },
			16: { steps: { predict: { state: 'replied', decision: 'clarify', comment: 'Synthetic question two.', question: 'Synthetic question two.', review_id: 802, replies: [{ body: 'Synthetic earlier reply.', at: '2026-12-23T13:00:00Z' }] }, test: { state: 'ready' }, check: { state: 'ready' } } }
		};
	}
	var L = window.__steps || null;
	function learnerSteps(it) {
		var fix = L && L[it.id];
		if (!fix) { return; }
		if (fix.status) { it.status = fix.status; it.state = fix.status; }
		var out = {};
		stepsFor(it.key).forEach(function (st) {
			var f = fix.steps[st] || {};
			out[st] = { state: f.state || 'ready', comment: f.comment || '', decision: f.decision || '', at: f.decision ? iso(700) : null, question: f.question || '', replies: (f.replies || []).slice() };
			if (f.review_id) { out[st].review_id = f.review_id; }
		});
		it.steps = out;
	}
	function patch(json) {
		if (!json) { return json; }
		if (Array.isArray(json.items)) { json.items.forEach(learnerSteps); }
		if (json.item) { learnerSteps(json.item); }
		if (json.data && json.data.item) { learnerSteps(json.data.item); }
		return json;
	}
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(JSON.stringify(body)); } }); }
	function err(status, code, data) { data = data || {}; data.status = status; return res(status, { code: code, message: code, data: data }); }
	var prev = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var full = String(url).split('/tangnest-quest/v1/')[1] || '';
		var parts = full.split('?'), p0 = parts[0], q = {}, m;
		(parts[1] || '').split('&').forEach(function (kv) { if (kv) { var p = kv.split('='); q[p[0]] = decodeURIComponent(p[1] || ''); } });
		var body = opts.body && typeof opts.body === 'string' ? (function () { try { return JSON.parse(opts.body); } catch (e) { return null; } }()) : null;
		var teacherPath = /^chapters\/1\/teacher\//.test(p0) || /^chapters\/1\/review\/items\//.test(p0) || (/^items\/\d+\/review$/.test(p0) && method === 'POST');
		if (/^items\/(\d+)\/reply$/.test(p0) && method === 'POST') {
			S.log.push(method + ' ' + p0);
			S.replies.push(body);
			return new Promise(function (r) { setTimeout(r, 80); }).then(function () {
				var id = +/^items\/(\d+)/.exec(p0)[1];
				var fix = L && L[id], it = M.items[id];
				if (!fix || !it) { return err(404, 'tq_not_found'); }
				var f = body && fix.steps[body.step];
				if (!f || !f.question) { return err(409, 'tq_no_question'); }
				var text = String(body.body || '').replace(/\r\n?/g, '\n').replace(/<[^>]*>/g, '').trim();
				if (!text || text.length > 2000 || !/^[A-Za-z0-9-]{8,64}$/.test(String(body.request_id || ''))) { return err(422, 'tq_invalid', { fields: ['body'] }); }
				f.replies = f.replies || [];
				f.replies.push({ body: text, at: iso(900 + f.replies.length) });
				f.state = 'replied';
				var out = JSON.parse(JSON.stringify(it));
				out.status = it.status; out.state = it.status;
				learnerSteps(out);
				return res(200, { item: out });
			});
		}
		if (!teacherPath) {
			var r0 = prev.apply(this, arguments);
			if (L && method !== 'DELETE') {
				return r0.then(function (r) {
					if (!r || typeof r.json !== 'function') { return r; }
					return r.json().then(function (j) { var pj = patch(j); return { status: r.status, ok: r.ok, json: function () { return Promise.resolve(pj); }, text: function () { return Promise.resolve(JSON.stringify(pj)); } }; });
				});
			}
			return r0;
		}
		S.log.push(method + ' ' + full);
		return new Promise(function (r) { setTimeout(r, 100); }).then(function () {
			if (!window.__teacher) { return err(404, 'tq_not_found'); }
			if (method === 'GET' && p0 === 'chapters/1/teacher/overview') {
				var qq = queue(''), rows = allRows();
				var learners = Object.keys(R.rows['activity-1']).length;
				var acts = rows.filter(function (x) { return /^activity-/.test(x.key) && x.state !== 'not_started'; }).length;
				var proj = {};
				rows.forEach(function (x) { if (/^stage-/.test(x.key) && x.state !== 'not_started') { proj[x.user_id] = 1; } });
				var meeting = Object.keys(R.rows['activity-1']).filter(function (u) { return ['activity-1', 'activity-2', 'activity-3'].every(function (k) { return R.rows[k][u].state === 'verified'; }); }).length;
				var preview = {};
				Object.keys(qq).forEach(function (t) { preview[t] = qq[t].slice(0, 5); });
				var started = Object.keys(R.rows['activity-1']).filter(function (u) { return Object.keys(R.rows).some(function (k) { var x = R.rows[k][u]; return x.state !== 'not_started' || x.draft; }); }).length;
				return res(200, { chapter_id: 1, learners: learners, started: started, activities_sent: acts, activities_possible: learners * 3, projects_sent: Object.keys(proj).length, tabs: tabCounts(qq), meeting: meeting, activities_verified: meeting, projects_verified: 0, has_project: true, keys: Object.keys(R.rows), preview: preview });
			}
			if (method === 'GET' && p0 === 'chapters/1/teacher/queue') {
				var kind = q.kind === 'activity' || q.kind === 'stage' ? q.kind : '';
				var tab = ['ready', 'clarify', 'revise', 'replies'].indexOf(q.tab) >= 0 ? q.tab : 'ready';
				var qk = queue(kind), per = 20, total = qk[tab].length, pages = Math.max(1, Math.ceil(total / per));
				var page = Math.min(pages, Math.max(1, parseInt(q.page, 10) || 1));
				S.lastQueue = { kind: kind, tab: tab };
				return res(200, { tab: tab, kind: kind, page: page, pages: pages, total: total, counts: tabCounts(qk), rows: qk[tab].slice((page - 1) * per, page * per) });
			}
			if (method === 'GET' && (m = /^chapters\/1\/review\/items\/([a-z0-9-]+)$/.exec(p0))) {
				var key = m[1];
				if (!R.rows[key]) { return err(404, 'tq_not_found'); }
				var filter = ['waiting', 'clarify', 'revision', 'verified', 'not_started', 'all'].indexOf(q.filter) >= 0 ? q.filter : 'waiting';
				var search = String(q.search || '').trim().toLowerCase().slice(0, 60);
				var list = Object.keys(R.rows[key]).map(function (u) { return R.rows[key][u]; });
				if (q.learner) { list = list.filter(function (x) { return String(x.user_id) === q.learner; }); }
				else { list = list.filter(function (x) { return tags(x).indexOf(filter) >= 0 && (!search || x.name.toLowerCase().indexOf(search) >= 0); }); }
				list.sort(function (a, b) { return String(a.submitted_at || 'z').localeCompare(String(b.submitted_at || 'z')) || a.name.localeCompare(b.name); });
				var per2 = 20, total2 = list.length, pages2 = Math.max(1, Math.ceil(total2 / per2));
				var page2 = Math.min(pages2, Math.max(1, parseInt(q.page, 10) || 1));
				return res(200, { key: key, filter: filter, search: search, page: page2, pages: pages2, total: total2, per_page: per2, counts: counts(key), cards: list.slice((page2 - 1) * per2, page2 * per2).map(card) });
			}
			if (method === 'POST' && (m = /^items\/(\d+)\/review$/.exec(p0))) {
				S.posts.push(body);
				var row = null;
				allRows().forEach(function (x) { if (x.item_id === +m[1]) { row = x; } });
				if (!row) { return err(404, 'tq_not_found'); }
				if (!body || !Object.prototype.hasOwnProperty.call(body, 'step')) { return err(409, 'tq_reload'); }
				var fields = [], dec = body.decision, comment = typeof body.comment === 'string' ? body.comment.replace(/\r\n?/g, '\n').trim() : '';
				if (['verify', 'clarify', 'revise', 'reopen'].indexOf(dec) < 0) { fields.push('decision'); }
				if (dec !== 'verify' && !comment) { fields.push('comment'); }
				if (comment.length > 2000) { fields.push('comment'); }
				if (!row.steps[body.step]) { fields.push('step'); }
				if (fields.length) { return err(422, 'tq_invalid', { fields: fields }); }
				var e = row.steps[body.step];
				var ok = dec === 'reopen' ? e.state === 'verified' : ['ready', 'clarify', 'replied'].indexOf(e.state) >= 0;
				if (!ok) { return err(409, 'tq_not_reviewable', { card: card(row), counts: counts(row.key) }); }
				if (body.lock_version !== row.lock_version || body.submission_id !== row.submission_id) { return err(409, 'tq_conflict', { card: card(row), counts: counts(row.key) }); }
				var stored = { verify: 'verified', clarify: 'clarify', revise: 'revision', reopen: 'reopen' }[dec];
				set(row, body.step, { verify: 'verified', clarify: 'clarify', revise: 'revise', reopen: 'revise' }[dec], stored, comment);
				row.state = itemStatus(row);
				row.lock_version++;
				row.reviews.push({ id: nextReview++, decision: stored, step: body.step, comment: comment || null, created_at: iso(900 + S.posts.length), submission_id: row.submission_id, reviewer: 'Teacher One' });
				return res(200, { card: card(row), counts: counts(row.key) });
			}
			return err(404, 'tq_not_found');
		});
	};
}());
