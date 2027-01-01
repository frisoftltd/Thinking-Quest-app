// 0.14.1 scratch fake of the Class overview additions (made-up data only). Wraps the overview route set up
// before it (mockstep.js) the way ReviewController::get_teacher_overview does from 0.14.1:
// - "badges": learners of My learners with an active badge (sent only while badges are on);
// - "meeting": with an examination, the eligible learners (ProgressionRules::eligible).
// The numbers are computed from the mockreports.js Progress reports list, so the ring, My learners and
// Progress reports agree. ?ov=off = badges off (no "badges" value: the bar keeps "Soon"; ring unchanged).
(function () {
	var off = /[?&]ov=off\b/.test(location.search);
	var prev = window.fetch;
	window.__ov141 = { seen: 0 };
	window.fetch = function (url, opts) {
		var p0 = (String(url).split('/tangnest-quest/v1/')[1] || '').split('?')[0];
		var call = prev.apply(this, arguments);
		if (p0 !== 'chapters/1/teacher/overview' || off) { return call; }
		return call.then(function (r) {
			if (r.status !== 200) { return r; }
			return r.json().then(function (o) {
				return prev(String(url).split('/tangnest-quest/v1/')[0] + '/tangnest-quest/v1/chapters/1/reports', { method: 'GET' }).then(function (l) { return l.json(); }).then(function (list) {
					var rows = (list && list.learners) || [];
					o.badges = rows.filter(function (x) { return x.badges > 0; }).length;
					o.meeting = rows.filter(function (x) { return x.progression === 'eligible'; }).length;
					window.__ov141 = { seen: 1, badges: o.badges, meeting: o.meeting, learners: o.learners };
					return { status: 200, ok: true, json: function () { return Promise.resolve(o); }, text: function () { return Promise.resolve(JSON.stringify(o)); } };
				});
			});
		});
	};
}());
