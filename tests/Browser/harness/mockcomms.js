// 0.11.0 scratch fake of the messages, discussions and notification routes (synthetic data only).
// Same rules as MessageService / DiscussionService / CommsRules. Wraps the fetch set up before it.
(function () {
	var C = window.__comms = { log: [], nextMsg: 900, nextThread: 60, nextPost: 300, nextReply: 500, rids: {} };
	var teacherView = !!window.__teacher;
	var ME = teacherView ? 30 : 10;
	function iso(minAgo) { return new Date(Date.now() - minAgo * 60000).toISOString().replace(/\.\d{3}Z$/, 'Z'); }
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(JSON.stringify(body)); } }); }
	function err(status, code, message, data) { data = data || {}; data.status = status; return res(status, { code: code, message: message || code, data: data }); }
	function clean(t) { return String(t || '').replace(/<[^>]*>/g, '').replace(/\r\n?/g, '\n').trim(); }
	function len(t) { return Array.from(String(t)).length; }

	/* Conversations. Learner 10 (chapter 1 course 5, chapter 2 course 6); teacher 30 sees learners 101-103. */
	function th(o) {
		var t = { course_id: 5, chapter_id: 1, chapter_title: 'I Can Control a Robot', lesson_url: 'l110-learner.html', last_mine: false };
		Object.keys(o).forEach(function (k) { t[k] = o[k]; });
		t.category = t.context_type === 'project_stage' ? 'project' : (t.context_type === 'activity_step' ? 'activities' : 'general');
		return t;
	}
	var threads = teacherView ? [
		th({ id: 21, learner_id: 101, learner_name: 'Ama Test', course_title: 'Computer Science & Virtual Robotics', context_type: 'activity_step', item_id: 500, item_key: 'activity-1', context_key: 'predict', unread: 2, total: 3, last_message_at: iso(20), excerpt: 'Is it because the wheels turn the same way?' }),
		th({ id: 22, learner_id: 102, learner_name: 'Bo Sample', course_title: 'Computer Science & Virtual Robotics', context_type: 'activity_step', item_id: 525, item_key: 'activity-2', context_key: 'test', unread: 1, total: 1, last_message_at: iso(90), excerpt: 'My robot went the other way.' }),
		th({ id: 23, learner_id: 101, learner_name: 'Ama Test', course_title: 'Computer Science & Virtual Robotics', context_type: 'project_stage', item_id: 600, item_key: 'stage-1', context_key: 'stage-1', unread: 0, total: 2, last_message_at: iso(600), excerpt: 'Thank you!', last_mine: false }),
		th({ id: 24, learner_id: 103, learner_name: 'Cy Example', course_title: 'Computer Science & Virtual Robotics', context_type: 'activity_step', item_id: 502, item_key: 'activity-1', context_key: 'check', unread: 0, total: 2, last_message_at: iso(1500), excerpt: 'Good. Try the next one.', last_mine: true }),
		th({ id: 25, learner_id: 104, learner_name: 'Dee Synth', course_title: 'Synthetic Second Course', course_id: 6, chapter_id: 2, chapter_title: 'Loops', lesson_url: 'https://example.test/lesson/loops/', context_type: 'activity_step', item_id: 801, item_key: 'activity-1', context_key: 'predict', unread: 0, total: 1, last_message_at: iso(3000), excerpt: 'How many times does it repeat?' })
	] : [
		th({ id: 11, context_type: 'activity_step', item_id: 15, item_key: 'activity-1', context_key: 'predict', unread: 2, total: 3, last_message_at: iso(20), excerpt: 'Good idea. Why do you think it turns?' }),
		th({ id: 12, context_type: 'activity_step', item_id: 15, item_key: 'activity-1', context_key: 'test', unread: 0, total: 2, last_message_at: iso(300), excerpt: 'Thank you!', last_mine: true }),
		th({ id: 13, context_type: 'activity_step', item_id: 16, item_key: 'activity-2', context_key: 'check', unread: 0, total: 1, last_message_at: iso(2000), excerpt: 'Which way does the robot face at the end?' }),
		th({ id: 14, context_type: 'project_stage', item_id: 18, item_key: 'stage-1', context_key: 'stage-1', unread: 1, total: 2, last_message_at: iso(45), excerpt: 'Your plan looks clear. Add one more test.' }),
		th({ id: 15, course_id: 6, chapter_id: 2, chapter_title: 'Loops', lesson_url: 'https://example.test/lesson/loops/', context_type: 'activity_step', item_id: 801, item_key: 'activity-1', context_key: 'predict', unread: 0, total: 1, last_message_at: iso(4000), excerpt: 'How many times does it repeat?', last_mine: true })
	];
	var msgs = {};
	function m(tid, from, body, ago) {
		var mine = (from === 'learner') !== teacherView;
		var name = from === 'teacher' ? 'Synthetic Teacher' : (teacherView ? (threads.filter(function (t) { return t.id === tid; })[0] || {}).learner_name : 'Alex K');
		(msgs[tid] = msgs[tid] || []).push({ id: C.nextMsg++, mine: mine, from: from, name: name, body: body, at: iso(ago) });
	}
	if (teacherView) {
		m(21, 'learner', 'I think the robot will roll ahead 200 mm.', 60); m(21, 'learner', 'Wait, maybe it turns first?', 25); m(21, 'learner', 'Is it because the wheels turn the same way?', 20);
		m(22, 'learner', 'My robot went the other way.', 90);
		m(23, 'learner', 'Is my plan okay?', 700); m(23, 'teacher', 'Thank you!', 600);
		m(24, 'learner', 'I checked my answer.', 1600); m(24, 'teacher', 'Good. Try the next one.', 1500);
		m(25, 'learner', 'How many times does it repeat?', 3000);
	} else {
		m(11, 'learner', 'I think the robot will roll ahead 200 mm.', 60); m(11, 'teacher', 'Nice start! Look at the turn block again.', 30); m(11, 'teacher', 'Good idea. Why do you think it turns?', 20);
		m(12, 'learner', 'Does the robot stop at the wall?', 400); m(12, 'learner', 'Thank you!', 300);
		m(13, 'teacher', 'Which way does the robot face at the end?', 2000);
		m(14, 'learner', 'Here is my plan for the castle.', 60); m(14, 'teacher', 'Your plan looks clear. Add one more test.', 45);
		m(15, 'learner', 'How many times does it repeat?', 4000);
	}
	function find(id) { return threads.filter(function (t) { return t.id === id; })[0] || null; }
	function dto(t) { var o = JSON.parse(JSON.stringify(t)); if (!teacherView) { delete o.learner_id; delete o.learner_name; delete o.course_title; } return o; }
	function sorted() {
		return threads.slice().sort(function (a, b) { var ua = a.unread > 0 ? 1 : 0, ub = b.unread > 0 ? 1 : 0; return ua !== ub ? ub - ua : (a.last_message_at < b.last_message_at ? 1 : -1); });
	}
	function unread() { var n = 0; threads.forEach(function (t) { n += t.unread; }); return n; }
	function tree() {
		var chapters = {}, order = [];
		sorted().forEach(function (t) {
			if (t.total <= 0) { return; }
			var c = chapters[t.chapter_id];
			if (!c) { c = chapters[t.chapter_id] = { chapter_id: t.chapter_id, title: t.chapter_title, unread: 0, last: '', categories: [], _c: {} }; order.push(c); }
			var cat = c._c[t.category];
			if (!cat) { cat = c._c[t.category] = { key: t.category, unread: 0, last: '', items: [], _i: {} }; c.categories.push(cat); }
			var it = cat._i[t.item_key];
			if (!it) { it = cat._i[t.item_key] = { key: t.item_key, unread: 0, last: '', threads: [] }; cat.items.push(it); }
			c.unread += t.unread; cat.unread += t.unread; it.unread += t.unread;
			it.threads.push(dto(t));
		});
		return order.map(function (c) { delete c._c; c.categories.forEach(function (k) { delete k._i; }); return c; });
	}
	function page(t, before) {
		var all = msgs[t.id] || [];
		if (before) { all = all.filter(function (x) { return x.id < before; }); }
		var out = all.slice(-50);
		return { thread: dto(t), messages: out, more: all.length > out.length };
	}

	/* Class discussions (course 5; course 6 for the teacher). */
	function post(o) { o.replies = o.replies || []; return o; }
	var posts = [
		post({ id: 201, course_id: 5, title: 'Welcome to our class discussion', body: 'Share what you found out in your tests. Be kind and helpful.', status: 'approved', author_id: 30, author: 'Synthetic Teacher', teacher: true, at: iso(5000),
			replies: [{ id: 401, body: 'Hello everyone!', author_id: 102, author: 'Bo Sample', teacher: false, status: 'approved', at: iso(4900) }, { id: 402, body: 'Hi! I like robots.', author_id: 103, author: 'Cy Example', teacher: false, status: 'approved', at: iso(4800) }] }),
		post({ id: 202, course_id: 5, title: 'My robot turned too far', body: 'I used 90 degrees but it turned more. Did this happen to you?', status: 'approved', author_id: 102, author: 'Bo Sample', teacher: false, at: iso(800),
			replies: [{ id: 403, body: 'Mine too. I made it 85.', author_id: 101, author: 'Ama Test', teacher: false, status: 'approved', at: iso(700) }, { id: 404, body: 'Off topic reply.', author_id: 104, author: 'Dee Synth', teacher: false, status: 'hidden', at: iso(650) }] }),
		post({ id: 203, course_id: 5, title: 'Castle route idea', body: 'I think the shortest route goes around the left tower.', status: 'pending', author_id: teacherView ? 101 : 10, author: teacherView ? 'Ama Test' : 'Alex K', teacher: false, at: iso(30) }),
		post({ id: 204, course_id: 5, title: 'Question about the sensor', body: 'Can the robot see the wall?', status: 'pending', author_id: 105, author: 'Eli Mock', teacher: false, at: iso(50) }),
		post({ id: 205, course_id: 5, title: 'Hidden post', body: 'Not for the class.', status: 'hidden', author_id: 106, author: 'Fay Fixture', teacher: false, at: iso(3000) }),
		post({ id: 206, course_id: 6, title: 'Loops are fun', body: 'Repeat 4 times makes a square.', status: 'approved', author_id: 30, author: 'Synthetic Teacher', teacher: true, at: iso(900) })
	];
	function pdto(p, manager) {
		var reps = p.replies.filter(function (r) { return manager || r.status === 'approved'; });
		return { id: p.id, course_id: p.course_id, title: p.title, body: p.body, status: p.status, mine: p.author_id === ME, author: p.author, teacher: p.teacher, at: p.at,
			reply_count: p.replies.filter(function (r) { return r.status === 'approved'; }).length,
			replies: reps.map(function (r) { return { id: r.id, body: r.body, mine: r.author_id === ME, author: r.author, teacher: r.teacher, hidden: manager && r.status === 'hidden', at: r.at }; }) };
	}
	function counts(course) { var c = { pending: 0, approved: 0, hidden: 0 }; posts.forEach(function (p) { if (p.course_id === course) { c[p.status]++; } }); return c; }
	function waiting() { return posts.filter(function (p) { return p.status === 'pending'; }).length; }
	function canRead(course) { return course === 5 || (teacherView && course === 6); }

	/* Bell: message and discussion items (plus a few live-class ones). */
	var notes = [];
	var kinds = teacherView
		? [['message_new', 'New message from Ama Test', 'Activity 1 · Predict', '#tq-t-msg-21'], ['post_waiting', 'Eli Mock shared a post with the class', 'Question about the sensor', '#tq-t-discussions'], ['message_new', 'New message from Bo Sample', 'Activity 2 · Test', '#tq-t-msg-22'], ['session_planned', 'New live class', 'Live class: Robot turns', '#tq-t-live']]
		: [['message_new', 'Your teacher replied', 'Activity 1 · Predict', '#tq-msg-11'], ['post_reply', 'New reply in Discussions', 'Welcome to our class discussion', '#tq-discussions'], ['post_approved', 'Your post is now shared with your class', 'My first post', '#tq-discussions'], ['session_planned', 'New live class', 'Live class: Robot turns', '#tq-live']];
	for (var i = 0; i < 23; i++) {
		var k = kinds[i % 4];
		notes.push({ id: 100 - i, type: k[0], title: k[1], body: k[2], url: 'https://example.test/p/77/' + k[3], read: i >= 3, created_at: '2027-02-10 0' + (i % 10) + ':00:00' });
	}
	function bellUnread() { return notes.filter(function (n) { return !n.read; }).length; }

	var prev = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var full = String(url).split('/tangnest-quest/v1/')[1] || '';
		var parts = full.split('?'), p0 = parts[0], q = {}, mm;
		(parts[1] || '').split('&').forEach(function (kv) { if (kv) { var p = kv.split('='); q[p[0]] = decodeURIComponent(p[1] || ''); } });
		var body = opts.body ? JSON.parse(opts.body) : null;
		var mine = /^(me\/threads|me\/comms|threads|courses\/\d+\/posts|posts\/\d+|replies\/\d+|me\/notifications)/.test(p0);
		if (!mine) { return prev ? prev.apply(this, arguments) : Promise.reject(new TypeError('no route')); }
		C.log.push(method + ' ' + full);
		return new Promise(function (r) { setTimeout(r, 60); }).then(function () {
			if (p0 === 'me/notifications' && method === 'GET') {
				var pg = +(q.page || 1);
				return res(200, { items: notes.slice((pg - 1) * 20, pg * 20), more: notes.length > pg * 20, unread: bellUnread(), page: pg });
			}
			if (p0 === 'me/notifications/read' && method === 'POST') {
				notes.forEach(function (n) { if (!body.ids || body.ids.indexOf(n.id) !== -1) { n.read = true; } });
				return res(200, { unread: bellUnread() });
			}
			if (p0 === 'me/threads' && method === 'GET') {
				if (q.as === 'teacher') { return teacherView ? res(200, { mode: 'teacher', threads: sorted().map(dto), unread: unread(), courses: [{ id: 5, title: 'Computer Science & Virtual Robotics' }, { id: 6, title: 'Synthetic Second Course' }] }) : err(403, 'tq_forbidden', 'You cannot open this.'); }
				return res(200, { mode: 'learner', tree: tree(), threads: sorted().filter(function (t) { return t.total > 0; }).map(dto), unread: unread() });
			}
			if (p0 === 'me/comms' && method === 'GET') { return res(200, { messages: teacherView ? 0 : unread(), teacher: teacherView ? unread() : 0, waiting: teacherView ? waiting() : 0 }); }
			if (p0 === 'threads' && method === 'POST') {
				var t = null;
				if (teacherView) {
					var row = null, rows = (window.__mock && window.__mock.rev && window.__mock.rev.rows) || {};
					Object.keys(rows).forEach(function (key) { Object.keys(rows[key]).forEach(function (u) { if (rows[key][u].item_id === body.item_id) { row = rows[key][u]; } }); });
					if (!row) { return err(404, 'tq_not_found', 'Not found.'); }
					var ck = /^stage-/.test(row.key) ? row.key : body.step;
					t = threads.filter(function (x) { return x.learner_id === row.user_id && x.item_key === row.key && x.context_key === ck; })[0];
					if (!t) { t = th({ id: C.nextThread++, learner_id: row.user_id, learner_name: row.name, course_title: 'Computer Science & Virtual Robotics', context_type: /^stage-/.test(row.key) ? 'project_stage' : 'activity_step', item_id: body.item_id, item_key: row.key, context_key: ck, unread: 0, total: 0, last_message_at: '', excerpt: '' }); threads.push(t); return res(201, page(t, 0)); }
					return res(200, page(t, 0));
				}
				var keys = { 15: 'activity-1', 16: 'activity-2', 17: 'activity-3' };
				for (var n = 1; n <= 7; n++) { keys[17 + n] = 'stage-' + n; }
				var key = keys[body.item_id];
				if (!key) { return err(404, 'tq_not_found', 'Not found.'); }
				var stage = /^stage-/.test(key);
				if (!stage && ['predict', 'test', 'check'].indexOf(body.step) < 0) { return err(400, 'tq_invalid', 'This could not be sent.'); }
				var ctx = stage ? key : body.step;
				t = threads.filter(function (x) { return x.chapter_id === 1 && x.item_key === key && x.context_key === ctx; })[0];
				if (!t) { t = th({ id: C.nextThread++, context_type: stage ? 'project_stage' : 'activity_step', item_id: body.item_id, item_key: key, context_key: ctx, unread: 0, total: 0, last_message_at: '', excerpt: '' }); threads.push(t); return res(201, page(t, 0)); }
				return res(200, page(t, 0));
			}
			if ((mm = /^threads\/(\d+)(\/messages|\/read)?$/.exec(p0))) {
				var tt = find(+mm[1]);
				if (!tt) { return err(404, 'tq_not_found', 'Not found.'); }
				if (!mm[2] && method === 'GET') { return res(200, page(tt, +(q.before || 0))); }
				if (mm[2] === '/read' && method === 'POST') { tt.unread = 0; notes.forEach(function (n) { if (/msg-/.test(n.url) && n.url.indexOf('msg-' + tt.id) > -1) { n.read = true; } }); return res(200, { bell: bellUnread(), messages: teacherView ? 0 : unread(), teacher: teacherView ? unread() : 0 }); }
				if (mm[2] === '/messages' && method === 'POST') {
					if (!/^[A-Za-z0-9-]{8,40}$/.test(String(body.request_id || ''))) { return err(400, 'tq_invalid', 'Please reload the page and try again.'); }
					if (C.rids[body.request_id]) { return res(200, { message: C.rids[body.request_id] }); }
					var text = clean(body.body);
					if (len(text) > 2000) { return err(400, 'tq_invalid', 'Your message is too long. Keep it under 2000 characters.'); }
					if (!text) { return err(400, 'tq_invalid', 'Write your message first.'); }
					var msg = { id: C.nextMsg++, mine: true, from: teacherView ? 'teacher' : 'learner', name: teacherView ? 'Synthetic Teacher' : 'Alex K', body: text, at: iso(0) };
					(msgs[tt.id] = msgs[tt.id] || []).push(msg);
					C.rids[body.request_id] = msg;
					tt.total++; tt.excerpt = text.slice(0, 90); tt.last_mine = true; tt.last_message_at = msg.at;
					return res(201, { message: msg });
				}
			}
			if ((mm = /^courses\/(\d+)\/posts$/.exec(p0))) {
				var course = +mm[1];
				if (!canRead(course)) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
				if (method === 'GET') {
					var status = teacherView && ['pending', 'hidden'].indexOf(q.status) >= 0 ? q.status : 'approved';
					var list = posts.filter(function (p) { return p.course_id === course && (p.status === status || (!teacherView && p.status === 'pending' && p.author_id === ME)); });
					list.sort(function (a, b) { return a.at < b.at ? 1 : -1; });
					return res(200, { course: course, title: course === 5 ? 'Computer Science & Virtual Robotics' : 'Synthetic Second Course', status: status, manage: teacherView, write: true, posts: list.map(function (p) { return pdto(p, teacherView); }), counts: teacherView ? counts(course) : null });
				}
				if (method === 'POST') {
					var tv = clean(body.title).replace(/\s+/g, ' '), bv = clean(body.body), fields = {};
					if (len(tv) > 120) { fields.title = 'The title is too long. Keep it under 120 characters.'; }
					if (len(bv) > 2000) { fields.body = 'Your post is too long. Keep it under 2000 characters.'; }
					if (!tv && !fields.title) { fields.title = 'Give your post a title.'; }
					if (!bv && !fields.body) { fields.body = 'Write your post first.'; }
					if (Object.keys(fields).length) { return err(400, 'tq_invalid', Object.keys(fields).map(function (k) { return fields[k]; }).join(' '), { fields: fields }); }
					var np = post({ id: C.nextPost++, course_id: course, title: tv, body: bv, status: teacherView ? 'approved' : 'pending', author_id: ME, author: teacherView ? 'Synthetic Teacher' : 'Alex K', teacher: teacherView, at: iso(0) });
					posts.push(np);
					return res(201, { post: pdto(np, teacherView) });
				}
			}
			if ((mm = /^posts\/(\d+)\/(replies|approve|hide|unhide)$/.exec(p0)) && method === 'POST') {
				var p = posts.filter(function (x) { return x.id === +mm[1]; })[0];
				if (!p) { return err(404, 'tq_not_found', 'Not found.'); }
				if (mm[2] === 'replies') {
					if (p.status !== 'approved') { return teacherView ? err(409, 'tq_closed', 'Only shared posts can get replies.') : err(403, 'tq_forbidden', 'You cannot open this.'); }
					var rb = clean(body.body);
					if (len(rb) > 1000) { return err(400, 'tq_invalid', 'Your reply is too long. Keep it under 1000 characters.'); }
					if (!rb) { return err(400, 'tq_invalid', 'Write your reply first.'); }
					p.replies.push({ id: C.nextReply++, body: rb, author_id: ME, author: teacherView ? 'Synthetic Teacher' : 'Alex K', teacher: teacherView, status: 'approved', at: iso(0) });
					return res(201, { post: pdto(p, teacherView) });
				}
				if (!teacherView) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
				var to = { approve: { pending: 'approved' }, hide: { pending: 'hidden', approved: 'hidden' }, unhide: { hidden: 'approved' } }[mm[2]][p.status];
				if (!to) { return res(409, { post: pdto(p, true) }); }
				p.status = to;
				return res(200, { post: pdto(p, true) });
			}
			if ((mm = /^replies\/(\d+)\/hide$/.exec(p0)) && method === 'POST') {
				if (!teacherView) { return err(403, 'tq_forbidden', 'You cannot open this.'); }
				var host = null;
				posts.forEach(function (x) { x.replies.forEach(function (r) { if (r.id === +mm[1]) { r.status = 'hidden'; host = x; } }); });
				return host ? res(200, { post: pdto(host, true) }) : err(404, 'tq_not_found', 'Not found.');
			}
			return err(404, 'rest_no_route', 'No route.');
		});
	};
}());
