// Fake of the 0.5.0 review API (scratch only, synthetic learners). Same rules as ReviewRules/ReviewController:
// rank waiting < revision < verified < not_started, then oldest submitted, then name; drafts never sent.
// 0.15.0 copy of mockreview.js: cards carry content_version_id (13 = version 3, 14 = version 4).
(function () {
	var M = window.__mock;
	var R = M.rev = { posts: 0, gets: 0, race: false, leak: false, leaked: 0, log: [] };
	var KEYS = ['activity-1', 'activity-2', 'activity-3', 'stage-1', 'stage-2', 'stage-3', 'stage-4', 'stage-5', 'stage-6', 'stage-7'];
	var NAMES = ['Ama Test', 'Bo Sample', 'Cy Example', 'Dee Synth', 'Eli Mock', 'Fay Fixture', 'Gus Dummy', 'Hal Probe', 'Ivy Trial', 'Jo Stub',
		'Kai Check', 'Lu Pilot', 'Mo Draft', 'Nia Case', 'Oz Model', 'Pia Demo', 'Quin Bench', 'Ray Proto', 'Sol Spec', 'Tia Unit',
		'Uma Seed', 'Vic Field', 'Wyn Frame', 'Xan Grid', 'Yara Node'];
	var learners = NAMES.map(function (n, i) { return { id: 101 + i, name: n }; });
	var rows = {}; // key -> user -> row
	var nextItem = 500, nextReview = 900, nextSub = 700;
	function iso(min) { var d = new Date(Date.UTC(2026, 11, 20, 8, 0, 0) + min * 60000); return d.toISOString().replace('.000', ''); }
	function response(key, i) {
		if (/^activity-/.test(key)) {
			return { answers: ['Synthetic answer A for learner ' + i + '.', i % 5 === 0 ? '' : 'Synthetic answer B, a little longer, so the card wraps onto a second line at phone width.'], evidence: 'Synthetic observation ' + i + '.', route: i % 3 === 0 ? [] : [{ type: 'drive', dir: 'forward', value: 400 }, { type: 'turn', dir: 'right', value: 90 }, { type: 'drive', dir: 'forward', value: 300 }] };
		}
		var n = +key.slice(6);
		if (n === 3) { return { text: 'Synthetic plan ' + i + '.', route: [{ k: 0, v: 300, c: 0 }, { k: 2, v: 90, c: 1 }, { k: 0, v: 200, c: 2 }, { k: 4, v: 0, c: 3 }] }; }
		if (n === 4) { return { blocks: [{ k: 0, v: 300 }, { k: 3, v: 90 }, { k: 1, v: 100 }] }; }
		if (n === 5) { return { tests: [{ id: 'abcd1234', a: ['Try one.', 'It moved.', 'Good.', ''], r: 'worked', saved: true }, { id: 'efgh5678', a: ['Try two.', 'It hit a wall.', 'Too far.', 'Shorter drive.'], r: 'improve', saved: true }] }; }
		return { text: 'Synthetic stage ' + n + ' text from learner ' + i + '.' };
	}
	KEYS.forEach(function (key, ki) {
		rows[key] = {};
		learners.forEach(function (l, i) {
			var state = 'not_started', draft = false;
			if (ki === 0) {
				// activity-1: 22 waiting (2 pages), 1 revision, 1 verified, 1 draft.
				state = i < 22 ? 'submitted' : (i === 22 ? 'revision' : (i === 23 ? 'verified' : 'not_started'));
				draft = i === 24;
			} else if (ki === 1) {
				state = i < 3 ? 'submitted' : (i < 6 ? 'verified' : 'not_started');
				draft = i === 7 || i === 8;
			} else if (ki === 2) {
				state = i < 4 ? 'verified' : 'not_started';
			} else if (key === 'stage-3' || key === 'stage-5' || key === 'stage-1') {
				state = i < 2 ? 'submitted' : 'not_started';
			}
			var sub = state !== 'not_started';
			var row = rows[key][l.id] = { key: key, user_id: l.id, name: l.name, state: state, draft: draft, item_id: (sub || draft) ? nextItem++ : 0, lock_version: sub ? 3 : (draft ? 1 : 0), submission_id: sub ? nextSub++ : 0, submitted_at: sub ? iso((ki * 97 + (24 - i) * 13) % 600) : null, revision_no: sub ? 1 : 0, response: sub ? response(key, i + 1) : null, file: sub && /^activity-/.test(key) && i % 2 === 0 ? { id: 50 + i, name: 'evidence-' + (i + 1) + '.png', size: 20480 + i, type: 'image' } : null, files: {}, reviews: [] };
			if (key === 'stage-5' && sub) { row.files = { 'x-abcd1234': { id: 80 + i, name: 'test-1.vrblocks', size: 4096, type: 'project' } }; }
			// 0.6.0 (v3 world): activity 2 answers from learners 2-6 and activity 1 of learner 1 were given with version 3.
			if (window.__V3 && sub && ((key === 'activity-2' && i >= 1) || (key === 'activity-1' && i === 0))) {
				row.content_version = 3; row.content_version_id = (key === 'activity-2' && i === 1) ? 13 : 14; // 0.15.0: learner 2's answer was given with version 3
				row.response = key === 'activity-1'
					? { format: 3, pred: 'ahead200', reason: 'Synthetic reason ' + (i + 1) + '.', ran: true, where: 'start', face: 'n', match: 'partly', explain: 'Synthetic explanation ' + (i + 1) + '.', blocks: [{ op: 'drive_reverse', v: 750 }] }
					: { format: 3, p: ['e', 's', 'w'], why: ['Synthetic why one.', 'Synthetic why two.', 'Synthetic why three.'], t: ['e', 'w', 'w'], match: 'two', explain: 'Synthetic explanation ' + (i + 1) + '.', pick: 'left90' };
			} else if (sub && /^activity-/.test(key)) { row.content_version = 2; }
			if (state === 'revision') { row.reviews.push({ id: nextReview++, decision: 'revision', comment: 'Please explain why the robot turned right.', created_at: iso(610), submission_id: row.submission_id, reviewer: 'Teacher One' }); }
			if (state === 'verified') { row.reviews.push({ id: nextReview++, decision: 'verified', comment: '', created_at: iso(620), submission_id: row.submission_id, reviewer: 'Teacher One' }); }
		});
	});
	R.rows = rows;
	var RANK = { submitted: 0, revision: 1, verified: 2, not_started: 3 };
	function counts(key) {
		var c = { waiting: 0, revision: 0, verified: 0, not_started: 0 };
		Object.keys(rows[key]).forEach(function (u) { var s = rows[key][u].state; c[s === 'submitted' ? 'waiting' : s]++; });
		return c;
	}
	function card(row) {
		var c = JSON.parse(JSON.stringify(row));
		if (c.state === 'not_started') { c.response = null; c.file = null; c.files = {}; c.submission_id = 0; c.submitted_at = null; }
		c.draft = row.state === 'not_started' && row.draft;
		return c;
	}
	function matches(row, filter) {
		if (filter === 'all') { return true; }
		if (filter === 'waiting') { return row.state === 'submitted'; }
		return row.state === filter;
	}
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); } }); }
	function err(status, code, data) { data = data || {}; data.status = status; return res(status, { code: code, message: code, data: data }); }
	var base = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var path = (url.split('/tangnest-quest/v1/')[1] || '');
		var m;
		var isRev = /^chapters\/1\/review/.test(path) || /^items\/\d+\/review$/.test(path);
		if (!isRev) { return base.apply(this, arguments); }
		R.log.push(method + ' ' + path);
		var body = opts.body ? JSON.parse(opts.body) : null;
		return new Promise(function (r) { setTimeout(r, 120); }).then(function () {
			if (!window.__teacher) { return err(404, 'tq_not_found'); }
			var q = {};
			var parts = path.split('?');
			(parts[1] || '').split('&').forEach(function (kv) { if (kv) { var p = kv.split('='); q[p[0]] = decodeURIComponent(p[1] || ''); } });
			var p0 = parts[0];
			if (method === 'GET' && p0 === 'chapters/1/review') {
				R.gets++;
				var w = 0, v = 0;
				var items = KEYS.map(function (k) { var c = counts(k); w += c.waiting; v += c.verified; return { key: k, counts: c }; });
				return res(200, { chapter_id: 1, metrics: { learners: learners.length, waiting: w, verified: v }, items: items });
			}
			if (method === 'GET' && (m = /^chapters\/1\/review\/items\/([a-z0-9-]+)$/.exec(p0))) {
				R.gets++;
				var key = m[1];
				if (!rows[key]) { return err(404, 'tq_not_found'); }
				var filter = ['waiting', 'revision', 'verified', 'all', 'not_started'].indexOf(q.filter) >= 0 ? q.filter : 'waiting';
				var search = String(q.search || '').trim().toLowerCase().slice(0, 60);
				var list = Object.keys(rows[key]).map(function (u) { return rows[key][u]; });
				if (q.learner) { list = list.filter(function (x) { return String(x.user_id) === q.learner; }); }
				else {
					list = list.filter(function (x) { return matches(x, filter) && (!search || x.name.toLowerCase().indexOf(search) >= 0); });
				}
				list.sort(function (a, b) {
					return (RANK[a.state] - RANK[b.state]) || ((a.submitted_at ? 0 : 1) - (b.submitted_at ? 0 : 1)) || String(a.submitted_at || '').localeCompare(String(b.submitted_at || '')) || a.name.localeCompare(b.name) || (a.user_id - b.user_id);
				});
				var per = 20, total = list.length, pages = Math.max(1, Math.ceil(total / per));
				var page = Math.min(pages, Math.max(1, parseInt(q.page, 10) || 1));
				var out = list.slice((page - 1) * per, page * per).map(card);
				if (R.leak && filter !== 'all') {
					// 0.5.1 guard test: a broken server slips one card of another status into the list.
					var odd = Object.keys(rows[key]).map(function (u) { return rows[key][u]; }).filter(function (x) { return !matches(x, filter); })[0];
					if (odd) { out.splice(1, 0, card(odd)); R.leaked++; }
				}
				return res(200, { key: key, filter: filter, search: search, page: page, pages: pages, total: total, per_page: per, counts: counts(key), cards: out });
			}
			if (method === 'GET' && (m = /^chapters\/1\/review\/learners\/(\d+)$/.exec(p0))) {
				R.gets++;
				var uid = +m[1];
				var who = learners.filter(function (l) { return l.id === uid; })[0];
				if (!who) { return err(404, 'tq_not_found'); }
				var its = KEYS.map(function (k) { var x = rows[k][uid]; return { key: k, state: x.state, draft: x.state === 'not_started' && x.draft, submitted_at: x.state === 'not_started' ? null : x.submitted_at }; });
				var av = its.filter(function (x) { return /^activity-/.test(x.key) && x.state === 'verified'; }).length;
				var sv = its.filter(function (x) { return /^stage-/.test(x.key) && x.state === 'verified'; }).length;
				return res(200, { user_id: uid, name: who.name, items: its, counts: { activities_verified: av, activities_total: 3, stages_verified: sv, stages_total: 7, project_unlocked: av === 3 } });
			}
			if (method === 'POST' && (m = /^items\/(\d+)\/review$/.exec(p0))) {
				R.posts++;
				R.lastBody = body;
				var row = null;
				KEYS.forEach(function (k) { Object.keys(rows[k]).forEach(function (u) { if (rows[k][u].item_id === +m[1]) { row = rows[k][u]; } }); });
				if (!row) { return err(404, 'tq_not_found'); }
				var fields = [];
				var dec = body && body.decision;
				if (['verify', 'revise', 'reopen'].indexOf(dec) < 0) { fields.push('decision'); }
				var comment = typeof body.comment === 'string' ? body.comment.replace(/\r\n?/g, '\n').trim() : '';
				if ((dec === 'revise' || dec === 'reopen') && !comment) { fields.push('comment'); }
				if (comment.length > 2000) { fields.push('comment'); }
				if (fields.length) { return err(422, 'tq_invalid', { fields: fields }); }
				if (R.race) {
					// Another teacher verified it first.
					R.race = false;
					if (row.state === 'submitted') { row.state = 'verified'; row.lock_version++; row.reviews.push({ id: nextReview++, decision: 'verified', comment: '', created_at: iso(700), submission_id: row.submission_id, reviewer: 'Teacher Two' }); }
				}
				var from = dec === 'reopen' ? 'verified' : 'submitted';
				if (row.state !== from) { return err(409, 'tq_not_reviewable', { card: card(row), counts: counts(row.key) }); }
				if (body.lock_version !== row.lock_version || body.submission_id !== row.submission_id) { return err(409, 'tq_conflict', { card: card(row), counts: counts(row.key) }); }
				row.state = dec === 'verify' ? 'verified' : 'revision';
				row.lock_version++;
				row.reviews.push({ id: nextReview++, decision: dec === 'verify' ? 'verified' : (dec === 'revise' ? 'revision' : 'reopen'), comment: comment || null, created_at: iso(720 + R.posts), submission_id: row.submission_id, reviewer: 'Teacher One' });
				return res(200, { card: card(row), counts: counts(row.key) });
			}
			return err(404, 'tq_not_found');
		});
	};
}());
