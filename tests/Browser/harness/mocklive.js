// 0.10.0 scratch fake of the live-class and notification routes (synthetic data only).
// Wraps the fetch set up by mock.js; anything else is passed through.
(function () {
	var L = window.__live = { log: [], nextId: 50 };
	var now = Math.floor(Date.now() / 1000);
	var mode = (/[?&]live=([a-z]+)/.exec(location.search) || [])[1] || 'open';
	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function hm(ts) { var d = new Date(ts * 1000); return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
	function ymd(ts) { var d = new Date(ts * 1000); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	var DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
	var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
	function mk(id, title, start, minutes, status, note) {
		var d = new Date(start * 1000);
		var s = { id: id, course: 5, title: title, status: status, start: start, end: start + minutes * 60, opens: start - 600, minutes: minutes,
			day: DAYS[d.getDay()], dateText: d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(), time: hm(start), endTime: hm(start + minutes * 60),
			opensAt: hm(start - 600), date: ymd(start), timeIn: hm(start), url: status === 'planned' ? 'https://meet.google.com/abc-defg-hij' : '', note: note || '', teacher: 'Synthetic Teacher', mirrored: true };
		s.state = now < s.opens ? 'before' : (now < s.end ? 'open' : 'finished');
		return s;
	}
	var first = mode === 'later' ? now + 3 * 3600 : now + 5 * 60;
	var sessions = [
		mk(41, 'Live class: I Can Control a Robot', first, 45, 'planned', 'Bring your robot map.'),
		mk(42, 'Live class: Robot turns', now + 26 * 3600, 60, 'planned', ''),
		mk(43, 'Live class: Grid paths', now + 74 * 3600, 30, 'cancelled', ''),
		mk(40, 'Live class: Welcome', now - 48 * 3600, 45, 'planned', '')
	];
	var notes = [];
	var titles = ['New live class', 'Live class changed', 'Live class cancelled', 'Live class today'];
	var types = ['session_planned', 'session_changed', 'session_cancelled', 'session_today'];
	for (var i = 0; i < 23; i++) {
		notes.push({ id: 100 - i, type: types[i % 4], title: titles[i % 4], body: 'Live class: Robot turns: Monday 12 January, 17:00', url: 'https://example.test/p/77/#tq-live', read: i >= 3, created_at: '2027-01-10 0' + (i % 10) + ':00:00' });
	}
	function res(status, body) { return Promise.resolve({ status: status, ok: status < 300, json: function () { return Promise.resolve(body); }, text: function () { return Promise.resolve(JSON.stringify(body)); } }); }
	function unread() { return notes.filter(function (n) { return !n.read; }).length; }
	function list(scope) {
		var out = sessions.filter(function (s) { return scope === 'past' ? s.end <= now : s.end > now; });
		out.sort(function (a, b) { return scope === 'past' ? b.start - a.start : a.start - b.start; });
		if (scope === 'past' && !window.__liveManage) { out = out.filter(function (s) { return s.status !== 'cancelled'; }); }
		return out;
	}
	function fromBody(b, old) {
		var p = (b.date || old.date).split('-'), t = (b.time || old.timeIn).split(':');
		var start = Math.floor(new Date(+p[0], +p[1] - 1, +p[2], +t[0], +t[1]).getTime() / 1000);
		var s = mk(old.id || L.nextId++, b.title || old.title, start, +(b.minutes || old.minutes), 'planned', b.note !== undefined ? b.note : old.note);
		s.url = b.meet_url || old.url;
		return s;
	}
	var prev = window.fetch;
	window.fetch = function (url, opts) {
		opts = opts || {};
		var method = (opts.method || 'GET').toUpperCase();
		var path = String(url).split('/tangnest-quest/v1/')[1] || '';
		var body = opts.body ? JSON.parse(opts.body) : null;
		var m;
		if ((m = /^courses\/5\/sessions(?:\?scope=(coming|past))?/.exec(path))) {
			L.log.push(method + ' ' + path);
			if (method === 'GET') { return res(200, { sessions: list(m[1] || 'coming') }); }
			if (method === 'POST') {
				if (!/^https:\/\/meet\.google\.com\/[a-z]{3}-[a-z]{4}-[a-z]{3}$/.test(body.meet_url || '')) { return res(400, { code: 'tq_invalid', message: 'tq_invalid', data: { status: 400, fields: { meet_url: 'Paste a Google Meet link, like https://meet.google.com/abc-defg-hij.' } } }); }
				var s = fromBody(body, {}); sessions.push(s); return res(201, { session: s });
			}
		}
		if ((m = /^sessions\/(\d+)(\/cancel)?$/.exec(path))) {
			L.log.push(method + ' ' + path);
			var idx = sessions.findIndex(function (x) { return x.id === +m[1]; });
			if (idx < 0) { return res(404, { code: 'rest_no_route', message: '', data: { status: 404 } }); }
			if (m[2]) { sessions[idx].status = 'cancelled'; sessions[idx].url = ''; return res(200, { session: sessions[idx] }); }
			sessions[idx] = fromBody(body, sessions[idx]); return res(200, { session: sessions[idx] });
		}
		if ((m = /^me\/notifications(?:\?page=(\d+))?$/.exec(path)) && method === 'GET') {
			L.log.push('GET bell ' + (m[1] || 1));
			var page = +(m[1] || 1);
			if (mode === 'empty') { return res(200, { items: [], more: false, unread: 0, page: 1 }); }
			return res(200, { items: notes.slice((page - 1) * 20, page * 20), more: notes.length > page * 20, unread: unread(), page: page });
		}
		if (path === 'me/notifications/read' && method === 'POST') {
			L.log.push('POST read');
			notes.forEach(function (n) { if (!body.ids || body.ids.indexOf(n.id) !== -1) { n.read = true; } });
			return res(200, { unread: unread() });
		}
		return prev ? prev.apply(this, arguments) : Promise.reject(new TypeError('no route'));
	};
}());
