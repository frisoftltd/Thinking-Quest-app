// 0.14.0 scratch fake of the progress report routes (synthetic data only: made-up names, comments and
// badge explanations; never the private file). Same rules as ReportService / ReportController: teachers
// only (learners 403), learners of the course only (others 404), summary 0..2000 characters after tags
// are removed (longer = 400 tq_invalid, field summary), one summary per learner. Learners are the
// mockreview ones (101-125) when mockreview.js ran first. Wraps the fetch set up before it.
(function () {
	var teacherView = !!window.__teacher;
	var R = window.__reports = { log: [], notes: {} };
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(JSON.stringify(body)); } }); }
	function err(status, code, message, data) { data = data || {}; data.status = status; return res(status, { code: code, message: message || code, data: data }); }
	function clean(t) { return String(t).replace(/<[^>]*>/g, '').replace(/\r\n?/g, '\n').replace(/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/g, '').trim(); }
	function len(t) { return Array.from(String(t)).length; }
	function iso(daysAgo, h) { var d = new Date(Date.UTC(2027, 0, 20, h || 9, 0, 0) - daysAgo * 86400000); return d.toISOString().replace(/\.\d{3}Z$/, 'Z'); }

	var rev = (window.__mock && window.__mock.rev) || null;
	var learners = [];
	if (rev && rev.rows && rev.rows['stage-1']) {
		Object.keys(rev.rows['stage-1']).forEach(function (u) { learners.push({ user_id: +u, name: rev.rows['stage-1'][u].name }); });
	} else {
		for (var u = 101; u <= 106; u++) { learners.push({ user_id: u, name: 'Synthetic Learner ' + u }); }
	}
	var STATES = ['verified', 'verified', 'waiting', 'revise', 'clarify', 'not_started'];
	function row(L, i) {
		var v = Math.max(0, 18 - i * 3);
		return {
			user_id: L.user_id, name: L.name, initial: L.name.charAt(0).toUpperCase(),
			steps_verified: v, steps_total: 18,
			exam_best: i === 0 ? 86 : (i === 1 ? 64 : null), exam_pending: i === 2,
			badges: Math.max(0, 3 - i), badges_total: 5,
			progression: i === 0 ? 'eligible' : 'not_yet'
		};
	}
	function list() {
		return { chapter_id: 1, exam: true, learners: learners.map(row).sort(function (a, b) { var c = a.name.localeCompare(b.name, undefined, { sensitivity: 'base' }); return c || a.user_id - b.user_id; }) };
	}
	function report(i) {
		var L = learners[i], r = row(L, i), sections = [], n, s;
		delete r.user_id; delete r.initial;
		for (n = 1; n <= 3; n++) {
			['predict', 'test', 'check'].forEach(function (step, k) {
				sections.push({ kind: 'activity', number: n, step: step, status: i === 0 ? 'verified' : STATES[(n + k + i) % STATES.length], level: '' });
			});
		}
		for (n = 1; n <= 7; n++) {
			sections.push({ kind: 'stage', number: n, step: '', status: i === 0 ? 'verified' : STATES[(n + i) % STATES.length], level: n === 1 ? 'independent' : (n === 5 ? 'guided' : '') });
		}
		for (n = 1; n <= 2; n++) { sections.push({ kind: 'exam', number: n, step: '', status: i === 0 || i === 1 ? 'verified' : (i === 2 ? 'waiting' : 'not_started'), level: '' }); }
		var history = [];
		for (s = 0; s < 14; s++) {
			history.push({ at: iso(30 - s * 2), kind: s % 4 === 3 ? 'stage' : 'activity', number: (s % 3) + 1, step: s % 4 === 3 ? '' : ['predict', 'test', 'check'][s % 3], badge: '', decision: ['verified', 'clarify', 'revise', 'verified'][s % 4], by: s % 2 ? 'Synthetic Teacher B' : 'Synthetic Teacher A' });
		}
		history.splice(6, 0, { at: iso(19, 10), kind: 'badge', number: 0, step: '', badge: 'planner', decision: 'awarded', by: 'Synthetic Teacher A' });
		history.push({ at: iso(1, 11), kind: 'badge', number: 0, step: '', badge: 'detective', decision: 'awarded', by: 'Synthetic Teacher B' });
		var note = R.notes[L.user_id] || { summary: i === 0 ? 'Made-up summary: strong reasoning in every stage.' : '', updated_at: i === 0 ? iso(2) : '', updated_by: i === 0 ? 'Synthetic Teacher A' : '' };
		return {
			chapter_id: 1, chapter_position: 1, exam: true, summary: r, sections: sections,
			comments: [
				{ kind: 'activity', number: 1, step: 'predict', comment: 'Made-up comment: you explained why the robot stops there.', at: iso(20) },
				{ kind: 'activity', number: 2, step: 'test', comment: 'Made-up comment: compare the test with your prediction.', at: iso(15) },
				{ kind: 'stage', number: 3, step: '', comment: 'Made-up comment: a clear plan with a reason for each journey.\nKeep the order.', at: iso(8) }
			],
			badges: i > 2 ? [] : [
				{ badge: 'planner', independence: 'independent', explanation: 'Made-up explanation: the goal and the gap were clear and the journeys had a reason.', awarded_at: iso(19, 10) },
				{ badge: 'detective', independence: 'guided', explanation: 'Made-up explanation: found the faulty turn after one guiding question.', awarded_at: iso(1, 11) }
			],
			history: history,
			note: note
		};
	}
	function idx(uid) { for (var i = 0; i < learners.length; i++) { if (learners[i].user_id === uid) { return i; } } return -1; }

	var prev = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var p0 = (String(url).split('/tangnest-quest/v1/')[1] || '').split('?')[0], mm;
		if (!/^chapters\/\d+\/reports/.test(p0)) { return prev ? prev.apply(this, arguments) : Promise.reject(new TypeError('no route')); }
		var body = opts.body ? JSON.parse(opts.body) : null;
		R.log.push(method + ' ' + p0 + (body ? ' ' + JSON.stringify(body) : ''));
		return new Promise(function (r) { setTimeout(r, 60); }).then(function () {
			if (!teacherView) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
			if (p0 === 'chapters/1/reports' && method === 'GET') { return res(200, list()); }
			if ((mm = /^chapters\/1\/reports\/(\d+)$/.exec(p0)) && method === 'GET') {
				var i = idx(+mm[1]);
				return i < 0 ? err(404, 'tq_not_found', 'Not found.') : res(200, { report: report(i) });
			}
			if ((mm = /^chapters\/1\/reports\/(\d+)\/summary$/.exec(p0)) && method === 'PUT') {
				if (idx(+mm[1]) < 0) { return err(404, 'tq_not_found', 'Not found.'); }
				var raw = body && body.summary;
				if (typeof raw !== 'string' || len(clean(raw)) > 2000) { return err(400, 'tq_invalid', 'The summary can have at most 2000 characters.', { fields: ['summary'] }); }
				var note = { summary: clean(raw), updated_at: new Date().toISOString().replace(/\.\d{3}Z$/, 'Z'), updated_by: 'Synthetic Teacher A' };
				R.notes[+mm[1]] = note;
				return res(200, { note: note });
			}
			return err(404, 'rest_no_route', 'No route.');
		});
	};
}());
