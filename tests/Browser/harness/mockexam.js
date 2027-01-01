// 0.13.0 scratch fake of the examination routes (synthetic data only: made-up questions, never the
// private file). Same rules as ExamRules / ExamService: one open attempt, drafts until submit, every
// slot answered to submit, marks 0..5 and a comment per written answer to release, release twice =
// the same result, a new attempt only after a failed released one. Learner 10; teacher 30.
// Scenario from the page address: ?s=ex-intro | ex-locked | ex-q | ex-wait | ex-result | ex-fail |
// ex-list | ex-mark. Wraps the fetch set up before it.
(function () {
	var scen = (/[?&]s=([\w-]+)/.exec(location.search) || [])[1] || 'ex-intro';
	var teacherView = !!window.__teacher;
	var E = window.__exam = { log: [], nextId: 700 };
	var KINDS = ['mc', 'mc', 'mc', 'mc', 'prediction', 'prediction', 'debug', 'debug', 'writing', 'writing'];
	var PTS = [5, 5, 5, 5, 10, 10, 15, 15, 15, 15];
	function iso(minAgo) { return new Date(Date.now() - minAgo * 60000).toISOString().replace(/\.\d{3}Z$/, 'Z'); }
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(JSON.stringify(body)); } }); }
	function err(status, code, message, data) { data = data || {}; data.status = status; return res(status, { code: code, message: message || code, data: data }); }
	function clean(t) { return String(t || '').replace(/<[^>]*>/g, '').replace(/\r\n?/g, '\n').trim(); }
	function len(t) { return Array.from(String(t)).length; }

	function question(slot, teacher) {
		var k = KINDS[slot - 1];
		var q = { slot: slot, q: slot, kind: k, pts: PTS[slot - 1], stem: 'Made-up question ' + slot + ': ' + (k === 'writing' ? 'explain in your own words how the made-up robot reaches the made-up castle.' : 'which made-up choice fits best?') };
		if (k !== 'writing') {
			q.options = ['Made-up option A', 'Made-up option B', 'Made-up option C'];
			if (k === 'debug') { q.blocks = ['Made-up block: forward 200', 'Made-up block: turn right 90', 'Made-up block: forward 100']; }
			if (teacher) { q.a = slot % 3; q.why = 'Synthetic reason for the made-up answer.'; }
		} else if (teacher) {
			q.criteria = ['Synthetic criterion one', 'Synthetic criterion two', 'Synthetic criterion three'];
			q.model = 'Synthetic model answer for the made-up question.';
		}
		return q;
	}
	function questions(teacher) { var out = []; for (var s = 1; s <= 10; s++) { out.push(question(s, teacher)); } return out; }
	function fullAnswers(right) {
		var a = {};
		for (var s = 1; s <= 10; s++) { a[s] = KINDS[s - 1] === 'writing' ? 'Synthetic answer: the robot goes forward, turns right, then goes forward again to reach the castle.' : String(right ? s % 3 : (s + 1) % 3); }
		return a;
	}
	function auto(answers) { var p = 0; for (var s = 1; s <= 8; s++) { if (String(answers[s]) === String(s % 3)) { p += PTS[s - 1]; } } return p; }

	/* Attempts: learner 10's own, then the teacher's learners. */
	var attempts = [];
	function mk(learner, number, status, answers, opts) {
		var a = { id: E.nextId++, learner_id: learner, number: number, status: status, answers: answers || {}, started_at: iso(300), submitted_at: status !== 'draft' ? iso(120) : '', released_at: '', marks: {}, comments: {}, draft_at: '', auto: null, written: null, total: null, passed: null, released_by: '' };
		if (status !== 'draft') { a.auto = auto(a.answers); }
		if (opts) { Object.keys(opts).forEach(function (k) { a[k] = opts[k]; }); }
		attempts.push(a);
		return a;
	}
	function release(a, by) {
		var w = 0;
		[9, 10].forEach(function (s) { (a.marks[s] || []).forEach(function (m) { w += m; }); });
		a.written = w; a.total = a.auto + w; a.passed = a.total >= 70; a.status = 'released'; a.released_at = iso(0); a.released_by = by;
	}
	var unlocked = scen !== 'ex-locked';
	if (scen === 'ex-q') { mk(10, 1, 'draft', { 1: '1', 2: '2', 9: 'Synthetic draft: the robot goes forward first.' }); }
	if (scen === 'ex-wait') { mk(10, 1, 'submitted', fullAnswers(true)); }
	if (scen === 'ex-result' || scen === 'ex-fail') {
		var f = mk(10, 1, 'submitted', fullAnswers(false), { started_at: iso(9000), submitted_at: iso(8900) });
		f.marks = { 9: [1, 2, 1], 10: [2, 1, 1] }; f.comments = { 9: 'Synthetic comment: name each move.', 10: 'Synthetic comment: say why the order matters.' };
		release(f, 'Synthetic Teacher A'); f.released_at = iso(8000);
		if (scen === 'ex-result') {
			var p = mk(10, 2, 'submitted', fullAnswers(true));
			p.marks = { 9: [5, 4, 4], 10: [4, 4, 5] }; p.comments = { 9: 'Synthetic comment: clear and complete.', 10: 'Synthetic comment: good reasoning about the order.' };
			release(p, 'Synthetic Teacher A');
		}
	}
	var people = [[101, 'Synthetic Learner 101'], [102, 'Synthetic Learner 102'], [103, 'Synthetic Learner 103'], [104, 'Synthetic Learner 104'], [105, 'Synthetic Learner 105'], [106, 'Synthetic Learner 106']];
	var unlockedT = { 101: true, 102: true, 103: true, 104: true, 105: false, 106: false };
	if (teacherView) {
		mk(101, 1, 'submitted', fullAnswers(true), { submitted_at: iso(2900) });
		var d = mk(102, 1, 'submitted', fullAnswers(false), { submitted_at: iso(600) }); d.marks = { 9: [3, 3, 2] }; d.comments = { 9: 'Synthetic draft comment.' }; d.draft_at = iso(300);
		var r1 = mk(103, 1, 'submitted', fullAnswers(true)); r1.marks = { 9: [5, 5, 4], 10: [4, 5, 4] }; r1.comments = { 9: 'Synthetic comment.', 10: 'Synthetic comment.' }; release(r1, 'Synthetic Teacher A');
		mk(104, 1, 'draft', { 1: '1' });
	}
	function mine() { return attempts.filter(function (a) { return a.learner_id === 10; }); }
	function latest(list) { return list.length ? list[list.length - 1] : null; }
	function anyPassed(list) { return list.some(function (a) { return a.status === 'released' && a.passed; }); }
	function summary(a) {
		var rel = a.status === 'released';
		return { id: a.id, number: a.number, status: a.status, started_at: a.started_at, submitted_at: a.submitted_at, released_at: rel ? a.released_at : '', total: rel ? a.total : null, passed: rel ? a.passed : null };
	}
	function dto(a) {
		var o = summary(a);
		o.questions = questions(false);
		o.answers = {};
		Object.keys(a.answers).forEach(function (s) { o.answers[s] = a.answers[s]; });
		if (a.status === 'released') {
			var review = {};
			for (var s = 1; s <= 10; s++) {
				if (KINDS[s - 1] === 'writing') {
					var m = a.marks[s] || null, pts = 0;
					(m || []).forEach(function (x) { pts += x; });
					review[s] = { marks: m, points: pts, comment: a.comments[s] || '' };
				} else {
					review[s] = { correct: String(a.answers[s]) === String(s % 3) };
				}
			}
			o.result = { auto: a.auto, auto_max: 70, written: a.written, written_max: 30, total: a.total, passed: a.passed, review: review };
		}
		return o;
	}
	function mayStart(list) { var l = latest(list); return !l || (l.status === 'released' && !anyPassed(list)); }
	function myExam() {
		var list = mine(), cur = latest(list);
		return {
			chapter_id: 1, available: true, unlocked: unlocked,
			left: unlocked ? { steps: 0, steps_total: 9, stages: 0, stages_total: 7 } : { steps: 2, steps_total: 9, stages: 3, stages_total: 7 },
			can_start: mayStart(list), eligible: unlocked && anyPassed(list),
			max: { auto: 70, written: 30, total: 100 }, threshold: 70, kinds: KINDS.slice(),
			current: cur ? dto(cur) : null,
			earlier: list.slice(0, -1).reverse().map(summary)
		};
	}
	function nameOf(uid) { var p = people.filter(function (x) { return x[0] === uid; })[0]; return p ? p[1] : ''; }
	function list() {
		var rows = people.map(function (p) {
			var mineT = attempts.filter(function (a) { return a.learner_id === p[0]; }), l = latest(mineT);
			var status = l ? { draft: 'in_progress', submitted: 'waiting', released: 'released' }[l.status] : (unlockedT[p[0]] ? 'ready' : 'locked');
			return { user_id: p[0], name: p[1], status: status, since: l && l.status === 'submitted' ? l.submitted_at : '', attempt: l ? l.id : 0, attempts: mineT.length, total: l && l.status === 'released' ? l.total : null, passed: l && l.status === 'released' ? l.passed : null, draft: !!(l && l.status === 'submitted' && l.draft_at), eligible: anyPassed(mineT) };
		});
		var order = { waiting: 0, in_progress: 1, ready: 2, released: 3, locked: 4 };
		rows.sort(function (a, b) { return order[a.status] - order[b.status] || (a.since < b.since ? -1 : a.since > b.since ? 1 : 0) || a.name.localeCompare(b.name); });
		return { chapter_id: 1, available: true, learners: rows };
	}
	function marking(a) {
		var rows = questions(true).map(function (q) {
			var s = q.slot;
			return { question: q, answer: a.answers[s] || '', points: q.kind !== 'writing' && a.status !== 'draft' ? (String(a.answers[s]) === String(s % 3) ? q.pts : 0) : null, marks: a.marks[s] || null, comment: a.comments[s] || '' };
		});
		return { id: a.id, chapter_id: 1, learner_id: a.learner_id, name: nameOf(a.learner_id), number: a.number, status: a.status, started_at: a.started_at, submitted_at: a.submitted_at, released_at: a.released_at, released_by: a.released_by, teacher_draft_at: a.draft_at, auto: a.auto, written: a.written, total: a.total, passed: a.passed, max: { auto: 70, written: 30 }, threshold: 70, rows: rows };
	}
	function find(id) { return attempts.filter(function (a) { return a.id === +id; })[0]; }

	var prev = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var full = String(url).split('/tangnest-quest/v1/')[1] || '';
		var p0 = full.split('?')[0], mm;
		var body = opts.body ? JSON.parse(opts.body) : null;
		var ours = /^(me\/exam|chapters\/\d+\/exams|exam-attempts\/)/.test(p0);
		if (!ours) { return prev ? prev.apply(this, arguments) : Promise.reject(new TypeError('no route')); }
		E.log.push(method + ' ' + full + (body ? ' ' + JSON.stringify(body) : ''));
		return new Promise(function (r) { setTimeout(r, 60); }).then(function () {
			if (/^me\//.test(p0) && teacherView) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
			if (p0 === 'me/exam' && method === 'GET') { return res(200, myExam()); }
			if (p0 === 'me/exam/begin' && method === 'POST') {
				if (!/^[A-Za-z0-9_-]{8,40}$/.test(String(body.request_id || ''))) { return err(400, 'tq_invalid', 'Some fields are missing or not valid.', { fields: ['request_id'] }); }
				if (!unlocked) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
				var list0 = mine(), l0 = latest(list0);
				if (l0 && l0.status !== 'released') { return res(200, { attempt: dto(l0), created: false }); }
				if (!mayStart(list0)) { return err(409, 'tq_conflict', 'A new challenge cannot start now.'); }
				return res(201, { attempt: dto(mk(10, list0.length + 1, 'draft', {})), created: true });
			}
			if ((mm = /^me\/exam\/attempts\/(\d+)$/.exec(p0)) && method === 'GET') {
				var a1 = find(mm[1]);
				return a1 && a1.learner_id === 10 ? res(200, { attempt: dto(a1) }) : err(404, 'tq_not_found', 'Not found.');
			}
			if ((mm = /^me\/exam\/attempts\/(\d+)\/answers$/.exec(p0)) && method === 'PUT') {
				var a2 = find(mm[1]);
				if (!a2 || a2.learner_id !== 10) { return err(404, 'tq_not_found', 'Not found.'); }
				if (a2.status !== 'draft') { return err(409, 'tq_conflict', 'Your answers are already locked for teacher review.'); }
				var bad = [];
				Object.keys(body.answers || {}).forEach(function (s) {
					var v = body.answers[s], k = KINDS[+s - 1];
					if (!k) { bad.push(+s); return; }
					if (k === 'writing') { v = clean(v); if (len(v) > 1500) { bad.push(+s); return; } } else if (v !== '' && !/^[0-2]$/.test(String(v))) { bad.push(+s); return; }
					if (v === '') { delete a2.answers[s]; } else { a2.answers[s] = String(v); }
				});
				if (bad.length) { return err(400, 'tq_invalid', 'An answer is not valid. Written answers can be up to 1500 characters.', { fields: bad }); }
				return res(200, { saved: Object.keys(body.answers || {}).length });
			}
			if ((mm = /^me\/exam\/attempts\/(\d+)\/submit$/.exec(p0)) && method === 'POST') {
				var a3 = find(mm[1]);
				if (!a3 || a3.learner_id !== 10) { return err(404, 'tq_not_found', 'Not found.'); }
				if (a3.status !== 'draft') { return err(409, 'tq_conflict', 'Your answers are already locked for teacher review.'); }
				var miss = [];
				for (var s = 1; s <= 10; s++) { if (!a3.answers[s] || !String(a3.answers[s]).trim()) { miss.push(s); } }
				if (miss.length) { return err(422, 'tq_unanswered', 'Some questions have no answer yet.', { unanswered: miss }); }
				a3.status = 'submitted'; a3.submitted_at = iso(0); a3.auto = auto(a3.answers);
				return res(200, { attempt: dto(a3) });
			}
			if (!teacherView) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
			if (p0 === 'chapters/1/exams' && method === 'GET') { return res(200, list()); }
			if ((mm = /^chapters\/1\/exams\/learners\/(\d+)$/.exec(p0)) && method === 'GET') {
				var uid = +mm[1], mineL = attempts.filter(function (a) { return a.learner_id === uid; });
				return res(200, { available: true, attempts: mineL.slice().reverse().map(summary), eligible: anyPassed(mineL) });
			}
			if ((mm = /^exam-attempts\/(\d+)$/.exec(p0)) && method === 'GET') {
				var a4 = find(mm[1]);
				return a4 && a4.learner_id !== 10 ? res(200, { attempt: marking(a4) }) : err(404, 'tq_not_found', 'Not found.');
			}
			if ((mm = /^exam-attempts\/(\d+)\/marks$/.exec(p0)) && method === 'POST') {
				var a5 = find(mm[1]);
				if (!a5 || a5.learner_id === 10) { return err(404, 'tq_not_found', 'Not found.'); }
				if (a5.status === 'released') { return body.release ? res(200, { attempt: marking(a5), released: false }) : err(409, 'tq_conflict', 'This result was already released and cannot be changed.'); }
				if (a5.status !== 'submitted') { return err(409, 'tq_conflict', 'Not submitted.'); }
				var w = body.written || {}, badM = [], next = { marks: {}, comments: {} };
				[9, 10].forEach(function (s) {
					var g = w[s] || w[String(s)] || {};
					var m = g.marks, c = g.comment !== undefined ? clean(g.comment) : (a5.comments[s] || '');
					if (m === undefined) { m = a5.marks[s] || []; }
					if (m && m.length && (m.length !== 3 || m.some(function (x) { return !(x >= 0 && x <= 5 && Math.floor(x) === x); }))) { badM.push(s); return; }
					if (len(c) > 1000) { badM.push(s); return; }
					if (body.release && (!m || m.length !== 3 || !c)) { badM.push(s); return; }
					next.marks[s] = m && m.length ? m.map(Number) : null; next.comments[s] = c;
				});
				if (badM.length) { return err(400, 'tq_invalid', 'Give each criterion a mark from 0 to 5 and write a comment (up to 1000 characters) for each written answer.', { fields: badM }); }
				[9, 10].forEach(function (s) { if (next.marks[s]) { a5.marks[s] = next.marks[s]; } else { delete a5.marks[s]; } a5.comments[s] = next.comments[s]; });
				if (body.release) { release(a5, 'Synthetic Teacher A'); } else { a5.draft_at = iso(0); }
				return res(200, { attempt: marking(a5), released: !!body.release });
			}
			return err(404, 'rest_no_route', 'No route.');
		});
	};
	E.attempts = attempts;
}());
