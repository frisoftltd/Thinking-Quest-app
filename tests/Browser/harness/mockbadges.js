// 0.12.0 scratch fake of the badge routes (synthetic data only). Same rules as BadgeRules / BadgeService:
// one active award per learner and badge, evidence = a verified stage in the badge's list, explanation 20..500,
// request_id idempotent, revoke reason required. Learner 10 (Alex K); teacher 30 sees the mockreview learners 101-125.
// Wraps the fetch set up before it (mockreview must load first).
(function () {
	var B = window.__badges = { log: [], nextId: 400, rids: {} };
	var teacherView = !!window.__teacher;
	var KEYS = ['planner', 'architect', 'detective', 'solver', 'reflective'];
	var EVIDENCE = { planner: ['stage-1', 'stage-2', 'stage-3'], architect: ['stage-3', 'stage-4', 'stage-6'], detective: ['stage-5'], solver: ['stage-5', 'stage-6'], reflective: ['stage-7'] };
	function iso(minAgo) { return new Date(Date.now() - minAgo * 60000).toISOString().replace(/\.\d{3}Z$/, 'Z'); }
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(JSON.stringify(body)); } }); }
	function err(status, code, message, data) { data = data || {}; data.status = status; return res(status, { code: code, message: message || code, data: data }); }
	function clean(t) { return String(t || '').replace(/<[^>]*>/g, '').replace(/\r\n?/g, '\n').trim(); }
	function len(t) { return Array.from(String(t)).length; }

	/* Teacher side: the first two mockreview learners have stage 1, 3 and 5 verified. */
	var rev = (window.__mock && window.__mock.rev) || null;
	var learners = [];
	if (rev && rev.rows) {
		Object.keys(rev.rows['stage-1']).forEach(function (u) { learners.push({ user_id: +u, name: rev.rows['stage-1'][u].name }); });
		['stage-1', 'stage-3', 'stage-5'].forEach(function (k) {
			Object.keys(rev.rows[k]).forEach(function (u) {
				var row = rev.rows[k][u];
				if (row.state === 'submitted') {
					row.state = 'verified';
					row.reviews.push({ id: 990 + (+u), decision: 'verified', comment: '', created_at: row.submitted_at, submission_id: row.submission_id, reviewer: 'Teacher One' });
				}
			});
		});
	}
	function verified(uid) {
		var v = {};
		if (!rev) { return v; }
		Object.keys(EVIDENCE).forEach(function (b) { EVIDENCE[b].forEach(function (k) { var r = rev.rows[k] && rev.rows[k][uid]; if (r && r.state === 'verified') { v[k] = r.item_id; } }); });
		return v;
	}
	var awards = []; // active and revoked, teacher side
	function add(uid, badge, by, mine, key, days) {
		var a = { id: B.nextId++, learner_id: uid, chapter_id: 1, badge: badge, independence: 'independent', evidence_type: 'project_stage', evidence_id: (verified(uid)[key] || 0), evidence_key: key, explanation: 'Synthetic explanation: the plan names the goal and the order of the journeys.', awarded_by: by, awarded_at: iso(days * 1440), can_revoke: mine, revoked: false };
		awards.push(a);
		return a;
	}
	if (learners.length) {
		add(learners[0].user_id, 'planner', 'Synthetic Teacher', true, 'stage-1', 2);
		add(learners[1].user_id, 'detective', 'Teacher Two', false, 'stage-5', 1);
	}
	function active(uid, badge) { return awards.filter(function (a) { return !a.revoked && a.learner_id === uid && a.badge === badge; })[0] || null; }
	function dto(a) { var o = {}; Object.keys(a).forEach(function (k) { if (k !== 'revoked') { o[k] = a[k]; } }); return o; }
	function grid() {
		return {
			chapter_id: 1, badges: KEYS, evidence: EVIDENCE, limits: { min: 20, max: 500, reason: 300 },
			learners: learners.map(function (L) {
				var aw = {};
				KEYS.forEach(function (k) { var a = active(L.user_id, k); if (a) { aw[k] = dto(a); } });
				return { user_id: L.user_id, name: L.name, verified: verified(L.user_id), awards: aw };
			})
		};
	}
	function roster() {
		return {
			chapter_id: 1, messages: true,
			learners: learners.map(function (L, i) {
				var acts = 0, stages = 0, waiting = 0;
				Object.keys(rev.rows).forEach(function (k) {
					var r = rev.rows[k][L.user_id];
					if (!r) { return; }
					if (r.state === 'verified') { if (/^activity-/.test(k)) { acts++; } else { stages++; } }
					if (r.state === 'submitted') { waiting += /^activity-/.test(k) ? 1 : 1; }
				});
				var n = KEYS.filter(function (k) { return !!active(L.user_id, k); }).length;
				return {
					user_id: L.user_id, name: L.name, initial: L.name.charAt(0).toUpperCase(),
					steps_verified: acts * 3 + stages, steps_total: 16,
					activities_verified: acts, activities_total: 3, stages_verified: stages, stages_total: 7,
					waiting: waiting, unread: i % 4 === 0 ? 2 : 0, badges: n, badges_total: 5,
					last_activity: i === 24 ? '' : iso(30 + i * 400)
				};
			}).sort(function (a, b) { return a.name.toLowerCase() < b.name.toLowerCase() ? -1 : (a.name.toLowerCase() > b.name.toLowerCase() ? 1 : a.user_id - b.user_id); })
		};
	}

	/* Learner side: Alex K has two badges in chapter 1; the detective is unseen when the page says so. */
	var mine = [
		{ id: 71, badge: 'planner', chapter_id: 1, position: 1, awarded_at: iso(3 * 1440), explanation: 'You set a clear goal and explained why your journeys go in that order.', seen: true },
		{ id: 72, badge: 'detective', chapter_id: 1, position: 1, awarded_at: iso(1440), explanation: 'You tested each idea and wrote down what went wrong before changing it.', seen: !window.__bgUnseen }
	];
	function myBadges() {
		return {
			chapter_id: 1, position: 1, title: 'I Can Control a Robot', badges: KEYS,
			awards: mine.slice(),
			history: [1, 2, 3, 4, 5, 6].map(function (p) { return { position: p, started: p <= 2, earned: p === 1 ? 2 : 0, of: 5 }; }),
			unseen: mine.filter(function (a) { return !a.seen; }).map(function (a) { return a.id; })
		};
	}

	var prev = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var full = String(url).split('/tangnest-quest/v1/')[1] || '';
		var parts = full.split('?'), p0 = parts[0], q = {}, mm;
		(parts[1] || '').split('&').forEach(function (kv) { if (kv) { var p = kv.split('='); q[p[0]] = decodeURIComponent(p[1] || ''); } });
		var body = opts.body ? JSON.parse(opts.body) : null;
		if (p0 === 'me/notifications' && method === 'GET' && !teacherView && prev) {
			// The bell: a badge item first (the server's title, body and address for badge_awarded).
			return prev.apply(this, arguments).then(function (r) {
				return r.json().then(function (j) {
					if (j && Array.isArray(j.items) && +(q.page || 1) === 1) {
						j.items.unshift({ id: 9001, type: 'badge_awarded', title: 'You earned the Evidence Detective badge!', body: 'I Can Control a Robot', url: 'https://example.test/p/77/#tq-badges', read: false, created_at: '2027-02-11 08:00:00' });
						j.unread = (j.unread || 0) + 1;
					}
					return res(r.status, j);
				});
			});
		}
		var ours = /^(chapters\/\d+\/badges|chapters\/\d+\/learners|learners\/\d+\/awards|awards\/\d+\/revoke|me\/badges)/.test(p0);
		if (!ours) { return prev ? prev.apply(this, arguments) : Promise.reject(new TypeError('no route')); }
		B.log.push(method + ' ' + full + (body ? ' ' + JSON.stringify(body) : ''));
		return new Promise(function (r) { setTimeout(r, 60); }).then(function () {
			if (p0 === 'me/badges' && method === 'GET') {
				return teacherView ? err(403, 'tq_forbidden', 'You cannot open this.') : res(200, myBadges());
			}
			if (p0 === 'me/badges/seen' && method === 'POST') {
				var n = 0;
				mine.forEach(function (a) { if (!a.seen && (body.ids || []).indexOf(a.id) !== -1) { a.seen = true; n++; } });
				return res(200, { marked: n });
			}
			if (!teacherView) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
			if (p0 === 'chapters/1/badges' && method === 'GET') { return res(200, grid()); }
			if (p0 === 'chapters/1/learners' && method === 'GET') { return res(200, roster()); }
			if ((mm = /^learners\/(\d+)\/awards$/.exec(p0)) && method === 'POST') {
				var uid = +mm[1];
				if (!learners.some(function (L) { return L.user_id === uid; })) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
				if (body.request_id && B.rids[body.request_id]) { return res(200, { award: dto(B.rids[body.request_id]), created: false }); }
				var fields = [];
				if (KEYS.indexOf(body.badge) === -1) { fields.push('badge'); }
				if (['independent', 'guided'].indexOf(body.independence) === -1) { fields.push('independence'); }
				var ex = clean(body.explanation);
				if (len(ex) < 20 || len(ex) > 500) { fields.push('explanation'); }
				if (!/^[A-Za-z0-9_-]{8,40}$/.test(String(body.request_id || ''))) { fields.push('request_id'); }
				var v = verified(uid);
				if (!body.evidence_key || (EVIDENCE[body.badge] || []).indexOf(body.evidence_key) === -1 || !v[body.evidence_key]) { fields.push('evidence'); }
				if (fields.length) { return err(400, 'tq_invalid', 'Check the marked fields.', { fields: fields }); }
				var ex0 = active(uid, body.badge);
				if (ex0) { return res(200, { award: dto(ex0), created: false }); }
				var a = add(uid, body.badge, 'Synthetic Teacher', true, body.evidence_key, 0);
				a.independence = body.independence; a.explanation = ex; a.awarded_at = iso(0);
				B.rids[body.request_id] = a;
				return res(201, { award: dto(a), created: true });
			}
			if ((mm = /^awards\/(\d+)\/revoke$/.exec(p0)) && method === 'POST') {
				var aw = awards.filter(function (x) { return x.id === +mm[1]; })[0];
				if (!aw) { return err(404, 'tq_not_found', 'Not found.'); }
				if (!aw.can_revoke) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
				if (aw.revoked) { return err(409, 'tq_conflict', 'Already revoked.'); }
				var reason = clean(body.reason);
				if (!reason || len(reason) > 300) { return err(400, 'tq_invalid', 'Check the marked fields.', { fields: ['reason'] }); }
				aw.revoked = true;
				return res(200, { revoked: true });
			}
			return err(404, 'rest_no_route', 'No route.');
		});
	};
}());
