/*
 * Tangnest Thinking Quest — redesigned activity screens (0.6.0, content version 3). Plain JS,
 * no build step.
 *
 * Loaded before work.js, which calls TQActivity3.install(App, helpers) to add the version 3
 * screens: an activity sidebar, a hero, "Practice here" (saves nothing), three step tabs
 * (Predict, Test my prediction, Check my understanding) and one step card with Back / next,
 * the save status and "Submit activity →". Saving, submitting, Edit, conflicts and sign-in
 * problems use work.js's code. Items that started before 0.6.0 keep the version 2 screen.
 *
 * - Drafts live on the server only (never localStorage or IndexedDB: computers are shared).
 * - Never marks, judges or suggests an answer, and never says a prediction is wrong.
 * - All text is inserted as text, never as HTML.
 * - Focus stays on the control the learner used: a choice, a select or a block row updates
 *   in place; changing a step moves focus to the step heading.
 *
 * window.TQActivity3.pure holds the plain helpers (tested by tests/Unit/activity3.test.js).
 */
(function () {
	'use strict';

	var KEYS = ['activity-1', 'activity-2', 'activity-3'];
	var DIRS = ['n', 'e', 's', 'w'];
	var TRIALS = 3;
	var DRIVE = { min: 1, max: 2000 };
	var TURN = { min: 1, max: 360 };
	var MAX_TEXT = 5000;

	/* ---------------- Pure helpers ---------------- */

	function isBlank(text) {
		return String(text || '').replace(/[\s\u00a0\u200b\u200c\u200d\u2060\ufeff]+/g, '') === '';
	}

	function hasContent(value) {
		if (Array.isArray(value)) {
			return value.some(hasContent);
		}
		if (value && typeof value === 'object') {
			return Object.keys(value).some(function (k) {
				return k !== 'format' && hasContent(value[k]);
			});
		}
		if (typeof value === 'string') {
			return !isBlank(value);
		}
		if (typeof value === 'boolean') {
			return value;
		}
		return typeof value === 'number';
	}

	function isV3Draft(draft) {
		return !!draft && typeof draft === 'object' && draft.format === 3;
	}

	function ids(list) {
		return (list || []).map(function (o) {
			return o && o.id;
		}).filter(function (id) {
			return typeof id === 'string';
		});
	}

	function emptyResponse(flow) {
		if (flow === 'turns') {
			return { format: 3, p: ['', '', ''], why: ['', '', ''], t: ['', '', ''], match: '', explain: '', pick: '' };
		}
		var v = { format: 3 };
		if (flow === 'grid') {
			v.point = '';
		}
		v.pred = '';
		v.reason = '';
		v.ran = false;
		v.where = '';
		v.face = '';
		v.match = '';
		v.explain = '';
		v.blocks = [];
		return v;
	}

	function isTurn(op) {
		return /^turn_/.test(String(op || ''));
	}

	function range(op) {
		return isTurn(op) ? TURN : DRIVE;
	}

	function validValue(op, v) {
		var r = range(op);
		return typeof v === 'number' && Math.floor(v) === v && v >= r.min && v <= r.max;
	}

	function gridOf(activity) {
		var g = (activity && activity.predict && activity.predict.grid) || {};
		return {
			xMin: typeof g.x_min === 'number' ? g.x_min : -3,
			xMax: typeof g.x_max === 'number' ? g.x_max : 3,
			yMin: typeof g.y_min === 'number' ? g.y_min : -1,
			yMax: typeof g.y_max === 'number' ? g.y_max : 5,
			square: typeof g.square === 'number' ? g.square : 200
		};
	}

	function validPoint(point, activity) {
		if (point === '') {
			return true;
		}
		var m = /^(-?\d),(-?\d)$/.exec(String(point));
		if (!m || m[1] === '-0' || m[2] === '-0') {
			return false;
		}
		var g = gridOf(activity);
		var x = parseInt(m[1], 10);
		var y = parseInt(m[2], 10);
		return x >= g.xMin && x <= g.xMax && y >= g.yMin && y <= g.yMax;
	}

	/** A draft from the server made safe to edit: anything not valid becomes empty. */
	function normalize(flow, draft, activity, labels) {
		var out = emptyResponse(flow);
		if (!isV3Draft(draft)) {
			return out;
		}
		var dirs = ids(labels && labels.dirs);
		var test = (activity && activity.test) || {};
		var match = ids(test.match);
		function pickId(value, list) {
			return typeof value === 'string' && list.indexOf(value) >= 0 ? value : '';
		}
		function text(value) {
			return typeof value === 'string' ? value : '';
		}
		if (flow === 'turns') {
			for (var i = 0; i < TRIALS; i++) {
				out.p[i] = pickId(Array.isArray(draft.p) ? draft.p[i] : '', dirs);
				out.t[i] = pickId(Array.isArray(draft.t) ? draft.t[i] : '', dirs);
				out.why[i] = text(Array.isArray(draft.why) ? draft.why[i] : '');
			}
			out.pick = pickId(draft.pick, ids(activity && activity.apply && activity.apply.choices));
		} else {
			var preds = flow === 'grid' ? dirs : ids(activity && activity.predict && activity.predict.options);
			out.pred = pickId(draft.pred, preds);
			out.reason = text(draft.reason);
			out.ran = draft.ran === true;
			out.where = pickId(draft.where, ids(test.where));
			out.face = pickId(draft.face, dirs);
			if (flow === 'grid') {
				out.point = typeof draft.point === 'string' && validPoint(draft.point, activity) ? draft.point : '';
			}
			var ops = (activity && activity.apply && activity.apply.ops) || [];
			var max = (activity && activity.apply && activity.apply.max_blocks) || 20;
			out.blocks = (Array.isArray(draft.blocks) ? draft.blocks : []).slice(0, max).map(function (b) {
				var op = b && typeof b.op === 'string' && ops.indexOf(b.op) >= 0 ? b.op : '';
				var v = b && typeof b.v === 'number' && validValue(op, b.v) ? b.v : null;
				return { op: op, v: v };
			});
		}
		out.match = pickId(draft.match, match);
		out.explain = text(draft.explain);
		return out;
	}

	/** Fields a submission still needs, in the order the learner meets them (as the server). */
	function missing(flow, v, activity) {
		var out = [];
		function need(field, empty) {
			if (empty) {
				out.push(field);
			}
		}
		var i;
		if (flow === 'turns') {
			for (i = 0; i < TRIALS; i++) {
				need('p.' + i, !v.p[i]);
				need('why.' + i, isBlank(v.why[i]));
			}
			for (i = 0; i < TRIALS; i++) {
				need('t.' + i, !v.t[i]);
			}
			// 0.15.0: the match is worked out from p[] and t[] (turnResults); never asked.
			need('explain', isBlank(v.explain));
			need('pick', !v.pick);
			return out;
		}
		if (flow === 'grid') {
			need('point', !v.point);
		}
		need('pred', !v.pred);
		need('reason', isBlank(v.reason));
		need('ran', v.ran !== true);
		need('where', !v.where);
		need('face', !v.face);
		need('match', !v.match);
		need('explain', isBlank(v.explain));
		var max = (activity && activity.apply && activity.apply.max_blocks) || 20;
		if (!v.blocks.length || v.blocks.length > max) {
			out.push('blocks');
		} else {
			v.blocks.forEach(function (b, j) {
				need('blocks.' + j + '.op', !b.op);
				need('blocks.' + j + '.v', b.v === null);
			});
		}
		return out;
	}

	/** Which step (0, 1, 2) a field belongs to; for Activity 2 also the page or test. */
	function stepOf(flow, field) {
		var m = /^(p|why|t)\.(\d)$/.exec(field);
		if (m) {
			return m[1] === 't' ? { step: 1, trial: parseInt(m[2], 10) } : { step: 0, page: parseInt(m[2], 10) };
		}
		if (/^(point|pred|reason)$/.test(field)) {
			return { step: 0 };
		}
		if (/^(ran|where|face|match|explain)$/.test(field)) {
			return flow === 'turns' ? { step: 1, trial: 3 } : { step: 1 };
		}
		return { step: 2 };
	}

	function hasWork(item) {
		if (!item) {
			return false;
		}
		return item.status !== 'draft' || item.submission_id > 0 || !!item.file || hasContent(item.draft);
	}

	function opensNext(status) {
		return status === 'submitted' || status === 'revision' || status === 'verified';
	}

	/** The activity number to submit first (0 = open). Items with work are never locked. */
	function lockedBy(key, items) {
		var index = KEYS.indexOf(key);
		if (index <= 0) {
			return 0;
		}
		if (items[key] && hasWork(items[key])) {
			return 0;
		}
		var prev = items[KEYS[index - 1]];
		return prev && opensNext(prev.status) ? 0 : index;
	}

	/** Moves from start through the blocks; stops at the first block that is not complete. */
	function simulate(start, blocks) {
		var x = start.x;
		var y = start.y;
		var d = ((start.heading % 360) + 360) % 360;
		var path = [[x, y]];
		var count = 0;
		for (var i = 0; i < blocks.length; i++) {
			var b = blocks[i];
			if (!b.op || !validValue(b.op, b.v)) {
				break;
			}
			if (b.op === 'turn_left') {
				d = (d - b.v + 36000) % 360;
			} else if (b.op === 'turn_right') {
				d = (d + b.v) % 360;
			} else {
				var sign = b.op === 'drive_reverse' ? -1 : 1;
				x += Math.sin(d * Math.PI / 180) * b.v * sign;
				y += Math.cos(d * Math.PI / 180) * b.v * sign;
				path.push([x, y]);
			}
			count++;
		}
		return { x: Math.round(x), y: Math.round(y), d: Math.round(d) % 360, path: path, count: count };
	}

	function headingId(d) {
		var n = ((Math.round(d) % 360) + 360) % 360;
		return n % 90 === 0 ? DIRS[n / 90] : '';
	}

	/** "200 mm east, 400 mm north", or '' at START. t holds the east/west/northOf/southOf strings. */
	function coordText(x, y, t) {
		var parts = [];
		function f(text, n) {
			return String(text || '%s').replace('%s', String(n));
		}
		if (Math.round(x)) {
			parts.push(f(x > 0 ? t.east : t.west, Math.abs(Math.round(x))));
		}
		if (Math.round(y)) {
			parts.push(f(y > 0 ? t.northOf : t.southOf, Math.abs(Math.round(y))));
		}
		return parts.join(', ');
	}

	/** Steps done for the sidebar progress: [predict, test, submitted]. */
	function stepsDone(flow, v, status) {
		if (status === 'submitted' || status === 'verified') {
			return [true, true, true];
		}
		var i;
		if (flow === 'turns') {
			var predicted = true;
			var tested = true;
			for (i = 0; i < TRIALS; i++) {
				predicted = predicted && !!v.p[i] && !isBlank(v.why[i]);
				tested = tested && !!v.t[i];
			}
			return [predicted, tested && !isBlank(v.explain), false];
		}
		var first = !!v.pred && !isBlank(v.reason) && (flow !== 'grid' || !!v.point);
		var second = v.ran === true && !!v.where && !!v.face && !!v.match && !isBlank(v.explain);
		return [first, second, false];
	}

	function allPredicted(v) {
		for (var i = 0; i < TRIALS; i++) {
			if (!v.p[i] || isBlank(v.why[i])) {
				return false;
			}
		}
		return true;
	}

	/* ---- 0.15.0: automatic matching, prediction lock, positions, practice moves ---- */

	var DIR_WORDS = { n: 'n', north: 'n', e: 'e', east: 'e', s: 's', south: 's', w: 'w', west: 'w' };
	var P1_MM = [100, 200, 300, 400, 500, 600];
	var P3_MM = [100, 200, 300, 400];

	/** A direction id (n, e, s, w) from an id, a letter, a name or a label such as "→ East"; otherwise ''. */
	function direction(value) {
		if (typeof value !== 'string') {
			return '';
		}
		var text = value.replace(/[^A-Za-z]+/g, ' ').trim().toLowerCase();
		return Object.prototype.hasOwnProperty.call(DIR_WORDS, text) ? DIR_WORDS[text] : '';
	}

	/** Each test's status (waiting, matched, not_matched) and the counts (as ActivityV3Rules::turn_results). */
	function turnResults(p, t) {
		var out = { status: [], recorded: 0, matched: 0, total: TRIALS };
		for (var i = 0; i < TRIALS; i++) {
			var a = direction(Array.isArray(p) ? p[i] : '');
			var b = direction(Array.isArray(t) ? t[i] : '');
			if (!a || !b) {
				out.status.push('waiting');
				continue;
			}
			out.recorded++;
			if (a === b) {
				out.matched++;
				out.status.push('matched');
			} else {
				out.status.push('not_matched');
			}
		}
		return out;
	}

	/** Has any observation been saved? */
	function observed(stored) {
		return !!stored && Array.isArray(stored.t) && stored.t.some(function (x) {
			return typeof x === 'string' && x !== '';
		});
	}

	/** Which saved predictions and reasons are read-only: { p: [bool], why: [bool] }. */
	function turnLocks(stored, open) {
		var out = { p: [false, false, false], why: [false, false, false] };
		if (open || !isV3Draft(stored) || !observed(stored)) {
			return out;
		}
		for (var i = 0; i < TRIALS; i++) {
			out.p[i] = Array.isArray(stored.p) && typeof stored.p[i] === 'string' && stored.p[i] !== '';
			out.why[i] = Array.isArray(stored.why) && typeof stored.why[i] === 'string' && !isBlank(stored.why[i]);
		}
		return out;
	}

	/** The value the server keeps for Activity 2 (as ActivityV3Rules::keep_turns). */
	function keepTurns(value, stored, open) {
		var out = JSON.parse(JSON.stringify(value));
		var st = stored && typeof stored === 'object' ? stored : {};
		out.match = typeof st.match === 'string' ? st.match : '';
		var locks = turnLocks({ format: 3, t: st.t, p: st.p, why: st.why }, open);
		for (var i = 0; i < TRIALS; i++) {
			if (locks.p[i]) {
				out.p[i] = st.p[i];
			}
			if (locks.why[i]) {
				out.why[i] = st.why[i];
			}
		}
		return out;
	}

	function fmtOne(text, n) {
		return String(text).replace('%s', String(n));
	}

	/** "northeast" etc. for a place off both axes; '' on an axis. */
	function quadrant(x, y) {
		var nx = Math.round(x);
		var ny = Math.round(y);
		if (!nx || !ny) {
			return '';
		}
		return (ny > 0 ? 'north' : 'south') + (nx > 0 ? 'east' : 'west');
	}

	/**
	 * Position from START: north/south first, then east/west, absolute values with direction
	 * words, zero parts left out, "At START" at (0, 0), and the map area when both are non-zero.
	 */
	function positionText(x, y, t) {
		var s = t || {};
		var nx = Math.round(x);
		var ny = Math.round(y);
		if (!nx && !ny) {
			return s.atStart || 'At START';
		}
		var parts = [];
		if (ny) {
			parts.push(fmtOne(ny > 0 ? (s.posN || '%s mm north') : (s.posS || '%s mm south'), Math.abs(ny)));
		}
		if (nx) {
			parts.push(fmtOne(nx > 0 ? (s.posE || '%s mm east') : (s.posW || '%s mm west'), Math.abs(nx)));
		}
		var text = parts.join(s.and || ' and ');
		var q = quadrant(nx, ny);
		return q ? text + ', ' + fmtOne(s.quadrant || 'in the %s part of the map', q) : text;
	}

	/** The facing id for a heading in degrees (any sign); '' when not a quarter turn. */
	function facingId(a) {
		var h = ((Math.round(a) % 360) + 360) % 360;
		return h % 90 === 0 ? DIRS[h / 90] : '';
	}

	/** Activity 1 practice: one block from START (forward or reverse, 100 to 600 mm; default 200). */
	function practiceDrive(dir, mm) {
		var d = P1_MM.indexOf(mm) >= 0 ? mm : 200;
		return { x: 0, y: dir === 'reverse' ? -d : d, a: 0, mm: d, dir: dir === 'reverse' ? 'reverse' : 'forward' };
	}

	/**
	 * Activity 3 practice: one move. state { x, y, a, moves }; a is the heading in degrees, kept
	 * signed so turns animate the short way. action 'left' | 'right' | 'drive'. A drive is 100 to
	 * 400 mm (anything else is 100).
	 */
	function practiceMove(state, action, mm) {
		var s = { x: state.x, y: state.y, a: state.a, moves: (state.moves || []).slice() };
		if (action === 'left' || action === 'right') {
			var from = s.a;
			s.a += action === 'right' ? 90 : -90;
			s.moves.push({ kind: action, x: s.x, y: s.y, from: from, to: s.a });
			return s;
		}
		var d = P3_MM.indexOf(mm) >= 0 ? mm : 100;
		var id = facingId(s.a) || 'n';
		var step = { n: [0, 1], e: [1, 0], s: [0, -1], w: [-1, 0] }[id];
		var x1 = s.x;
		var y1 = s.y;
		s.x = x1 + step[0] * d;
		s.y = y1 + step[1] * d;
		s.moves.push({ kind: 'drive', mm: d, dir: id, x1: x1, y1: y1, x2: s.x, y2: s.y, a: s.a });
		return s;
	}

	/**
	 * Poses after each complete block from a start pose (stops at the first incomplete block), with
	 * the heading kept signed for animation: [{ x, y, a }], the start first.
	 */
	function poses(start, blocks) {
		var x = start.x;
		var y = start.y;
		var a = start.heading || 0;
		var out = [{ x: x, y: y, a: a }];
		for (var i = 0; i < (blocks || []).length; i++) {
			var b = blocks[i];
			if (!b || !b.op || !validValue(b.op, b.v)) {
				break;
			}
			if (b.op === 'turn_left') {
				a -= b.v;
			} else if (b.op === 'turn_right') {
				a += b.v;
			} else {
				var sign = b.op === 'drive_reverse' ? -1 : 1;
				var r = a * Math.PI / 180;
				x = Math.round((x + Math.sin(r) * b.v * sign) * 1000) / 1000;
				y = Math.round((y + Math.cos(r) * b.v * sign) * 1000) / 1000;
			}
			out.push({ x: x, y: y, a: a });
		}
		return out;
	}

	/** Activity 2 one-turn question: degrees for a direction id. */
	function dirAngle(id) {
		var i = DIRS.indexOf(id);
		return i < 0 ? 0 : i * 90;
	}

	/**
	 * The missing-work notice list for a "Next" in Activity 2: prediction page `page` (0-2), or all
	 * predictions when going on to Test my prediction.
	 */
	function nextMissing(v, page, toTest) {
		var out = [];
		for (var i = 0; i < TRIALS; i++) {
			if (toTest || i === page) {
				if (!v.p[i]) {
					out.push('p.' + i);
				}
				if (isBlank(v.why[i])) {
					out.push('why.' + i);
				}
			}
		}
		return out;
	}

	var pure = {
		isBlank: isBlank,
		hasContent: hasContent,
		isV3Draft: isV3Draft,
		emptyResponse: emptyResponse,
		normalize: normalize,
		missing: missing,
		stepOf: stepOf,
		hasWork: hasWork,
		opensNext: opensNext,
		lockedBy: lockedBy,
		simulate: simulate,
		headingId: headingId,
		coordText: coordText,
		stepsDone: stepsDone,
		allPredicted: allPredicted,
		validValue: validValue,
		validPoint: validPoint,
		range: range,
		direction: direction,
		turnResults: turnResults,
		observed: observed,
		turnLocks: turnLocks,
		keepTurns: keepTurns,
		quadrant: quadrant,
		positionText: positionText,
		facingId: facingId,
		practiceDrive: practiceDrive,
		practiceMove: practiceMove,
		poses: poses,
		dirAngle: dirAngle,
		nextMissing: nextMissing
	};

	/* ---------------- Screens ---------------- */

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;
		var svgEl = h.svgEl;

		function txt(t, name, fallback) {
			var a = t.act3 || {};
			return a[name] !== undefined ? a[name] : (fallback || '');
		}

		function label(list, id) {
			for (var i = 0; i < (list || []).length; i++) {
				if (list[i].id === id) {
					return list[i].label;
				}
			}
			return '';
		}

		function opMeta(labels, op) {
			var list = (labels && labels.ops) || [];
			for (var i = 0; i < list.length; i++) {
				if (list[i].id === op) {
					return list[i];
				}
			}
			return { id: op, label: op, unit: isTurn(op) ? '°' : 'mm' };
		}

		function blockText(labels, b) {
			var m = opMeta(labels, b.op);
			return m.label + ' ' + b.v + (isTurn(b.op) ? '°' : ' ' + m.unit);
		}

		/* ---- Keys, content, values ---- */

		/** Does this item use the version 3 screens? (Preview: when version 3 exists.) */
		App.prototype.isV3Key = function (key) {
			if (!/^activity-\d+$/.test(String(key || '')) || !this.activityContent) {
				return false;
			}
			var item = this.items[key];
			if (item) {
				return item.content_version === 3;
			}
			return !!this.preview;
		};

		/** One motion holder for the Check maps: a new replay cancels the old one. */
		App.prototype.act3Anim = function () {
			if (!this.a3anim) {
				this.a3anim = {};
			}
			return this.a3anim;
		};

		App.prototype.act3Labels = function () {
			return (this.activityContent && this.activityContent.labels) || {};
		};

		/**
		 * 0.15.0: the content of the item's own version: an item (or, in teacher review, a
		 * submission: a3ver) started on version 3 keeps its questions after version 4 came.
		 */
		App.prototype.act3Content = function (key) {
			var id = Number(this.a3ver || 0);
			if (!id) {
				var item = this.items && this.items[key];
				id = item ? Number(item.content_version_id || 0) : 0;
			}
			var map = this.activityVersions || {};
			var own = id ? map[id] : null;
			return own && Array.isArray(own.activities) ? own : this.activityContent;
		};

		App.prototype.act3Def = function (key) {
			var c = this.act3Content(key);
			var list = (c && c.activities) || [];
			for (var i = 0; i < list.length; i++) {
				if (list[i].key === key) {
					return list[i];
				}
			}
			return null;
		};

		/** Title, short name and goal of an activity in the item's own version. */
		App.prototype.act3Meta = function (key) {
			if (this.isV3Key(key)) {
				var d = this.act3Def(key) || {};
				return { short: d.short || d.title || '', title: d.title || '', flow: d.flow || '' };
			}
			var info = this.activity(key);
			var a = info ? info.data : {};
			return { short: a.title || '', title: a.title || '', flow: '' };
		};

		App.prototype.act3Normalize = function (key, draft) {
			var d = this.act3Def(key) || {};
			return normalize(d.flow, draft, d, this.act3Labels());
		};

		/** 0.6.0: the previous activity must be submitted first (the server checks too). */
		App.prototype.act3LockedBy = function (key) {
			if (!this.activityContent || this.preview || !/^activity-/.test(String(key || ''))) {
				return 0;
			}
			return lockedBy(key, this.items);
		};

		App.prototype.act3UI = function (key) {
			var e = this.editFor(key);
			if (!e.ui) {
				e.ui = { step: 0, page: 0, trial: 0 };
				var deep = this.act3DeepStep(key);
				if (deep > 0) {
					e.ui.step = deep;
				}
			}
			return e.ui;
		};

		App.prototype.act3ReadOnly = function (key) {
			var item = this.items[key];
			return this.preview || !item || !this.isEditable(item) || !!this.act3LockedBy(key);
		};

		/* ---- Screen ---- */

		/** focus: 'title' | 'banner' | 'answer0' | 'step' */
		App.prototype.renderAct3 = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			var index = KEYS.indexOf(key);
			var wrap = el('div', { className: 'tq-a3' });
			var main = el('div', { className: 'tq-a3__main' });
			var article = el('article', { className: 'tq-a3__art' });
			this.refs.a3key = key;

			// 0.7.1: the reference layout in every schema: the list on the left when the screen is wider
			// than 950px, a 3-column row above the activity at 950px or less (work.css).
			main.appendChild(this.act3Side(key));
			if (this.preview) {
				article.appendChild(el('p', { className: 'tq-a3__preview', role: 'note', text: t.preview }));
			}
			var title = el('h1', { id: 'tq-work-title', className: 'tq-a3__h1', tabindex: '-1', text: d.title });
			this.refs.title = title;
			article.appendChild(el('div', { className: 'tq-a3__hero' }, [
				el('div', { className: 'tq-a3__hero-text' }, [
					el('p', { className: 'tq-a3__eyebrow', text: fmt(txt(t, 'eyebrow', 'Castle Crasher · Activity %1$s of %2$s'), index + 1, KEYS.length) }),
					title,
					el('p', { className: 'tq-a3__goal', text: d.goal })
				]),
				this.act3BlocksPreview(key)
			]));

			var banner = this.act3Banners(key);
			if (banner) {
				article.appendChild(banner);
			}

			var locked = this.act3LockedBy(key);
			if (locked) {
				article.appendChild(this.act3LockedCard(key, locked));
			} else {
				article.appendChild(this.act3Practice(key));
				var tabs = el('div', { className: 'tq-a3__tabs-wrap' });
				var card = el('section', { className: 'tq-a3__card', role: 'tabpanel', id: 'tq-a3-panel', tabindex: '-1' });
				this.refs.a3tabs = tabs;
				this.refs.a3card = card;
				article.appendChild(tabs);
				article.appendChild(card);
				this.act3Fill(key);
			}
			main.appendChild(article);
			wrap.appendChild(main);
			return el('div', { className: 'tq-work__inner tq-a3__inner' }, wrap);
		};

		/** Feedback box, earlier comments, notices and unsaved text (as on the version 2 screen). */
		App.prototype.act3Banners = function (key) {
			var t = this.t;
			var item = this.items[key];
			var e = this.editFor(key);
			var parts = [];
			if (e.notice === 'lockedElsewhere') {
				parts.push(el('p', { className: 'tq-a3__notice', role: 'status', text: t.lockedElsewhere }));
			}
			if (item && (item.status === 'verified' || item.status === 'revision') && !this.stepDecided(item)) {
				parts.push(this.feedbackBox(item, 'tq-a3__feedback tq-a3__feedback--' + item.status, 'tq-a3__feedback-title'));
			}
			var stepBox = this.stepPanel(item); // 0.9.0
			if (stepBox) {
				parts.push(stepBox);
			}
			var earlier = this.earlierComments(item);
			if (earlier) {
				parts.push(earlier);
			}
			if (e.unsaved) {
				var boxId = 'tq-unsaved-' + key;
				var box = el('textarea', { id: boxId, className: 'tq-a3__text tq-a3__text--readonly', rows: '6', readonly: true });
				box.value = this.unsavedText(key, e.unsaved);
				parts.push(el('div', { className: 'tq-a3__unsaved' }, [el('label', { className: 'tq-a3__label', 'for': boxId, text: t.unsavedBox }), box]));
			}
			return parts.length ? el('div', { className: 'tq-a3__banners' }, parts) : null;
		};

		App.prototype.act3LockedCard = function (key, number) {
			var self = this;
			var t = this.t;
			var go = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: fmt(txt(t, 'lockedGo', 'Go to Activity %s →'), number), onclick: function () {
				self.goTo(KEYS[number - 1]);
			} });
			this.refs.answer0 = go;
			return el('section', { className: 'tq-a3__card tq-a3__card--locked' }, [
				el('h2', { className: 'tq-a3__h2', text: fmt(txt(t, 'locked', 'Locked: submit Activity %s first'), number) }),
				el('p', { text: fmt(txt(t, 'lockedText', 'This activity opens after you submit Activity %s.'), number) }),
				go
			]);
		};

		/* ---- Sidebar ---- */

		/**
		 * The activity list: % and progress bar, short names, real status, ticks and lock reasons.
		 * On the left of the activity; a 3-column row above it at 950px or less.
		 */
		App.prototype.act3Side = function (key) {
			var self = this;
			var t = this.t;
			var pct = el('strong', { className: 'tq-a3__pct' });
			var bar = el('progress', { className: 'tq-a3__progress', max: '9', value: '0', 'aria-label': txt(t, 'progressLabel', 'Activity steps done') });
			var list = el('div', { className: 'tq-a3__list' });
			this.refs.a3side = { pct: pct, bar: bar, rows: {} };
			KEYS.forEach(function (k, i) {
				if (!self.act3HasActivity(k)) {
					return;
				}
				var badge = el('i', { className: 'tq-a3__badge', 'aria-hidden': 'true' });
				var name = el('span', { className: 'tq-a3__side-name' });
				var status = el('small', { className: 'tq-a3__side-status' });
				var button = el('button', {
					type: 'button',
					className: 'tq-a3__side-btn' + (k === key ? ' tq-a3__side-btn--on' : ''),
					'aria-current': k === key ? 'page' : null,
					onclick: function () {
						if (k !== key) {
							self.goTo(k);
						}
					}
				}, [badge, el('span', { className: 'tq-a3__side-text' }, [name, status])]);
				self.refs.a3side.rows[k] = { badge: badge, name: name, status: status, n: i + 1 };
				list.appendChild(button);
			});
			var heading = txt(t, 'sideTitle', 'Activities');
			var side = el('nav', { className: 'tq-a3__side', 'aria-label': heading }, [
				el('div', { className: 'tq-a3__row' }, [el('b', { text: heading }), pct]),
				bar,
				list
			]);
			this.act3PaintSide();
			return side;
		};

		App.prototype.act3HasActivity = function (key) {
			return !!this.activity(key);
		};

		/** Updates the sidebar in place (badges, statuses, progress). */
		App.prototype.act3PaintSide = function () {
			var side = this.refs.a3side;
			if (!side) {
				return;
			}
			var self = this;
			var t = this.t;
			var states = t.states || {};
			var total = 0;
			Object.keys(side.rows).forEach(function (k) {
				var row = side.rows[k];
				var item = self.items[k];
				var status = item ? item.status : 'draft';
				var meta = self.act3Meta(k);
				var done;
				if (self.isV3Key(k)) {
					done = stepsDone(meta.flow, self.editFor(k).values, status);
				} else {
					done = (status === 'submitted' || status === 'verified') ? [true, true, true] : [false, false, false];
				}
				total += done.filter(Boolean).length;
				var sent = status === 'submitted' || status === 'verified';
				row.badge.textContent = sent ? '✓' : String(row.n);
				row.badge.classList.toggle('tq-a3__badge--done', sent);
				row.name.textContent = meta.short;
				var locked = self.act3LockedBy(k);
				var state = !item ? 'not_started' : (status !== 'draft' ? status : (item.saved_at || self.editFor(k).dirty ? 'draft' : 'not_started'));
				row.status.textContent = locked ? fmt(txt(t, 'locked', 'Locked: submit Activity %s first'), locked) : (self.preview ? '' : (states[state] || ''));
			});
			side.bar.value = total;
			side.bar.setAttribute('aria-valuetext', Math.round(total / 9 * 100) + '%');
			side.pct.textContent = Math.round(total / 9 * 100) + '%';
		};

		/* ---- 0.15.0: robot marker, motion, blocks ---- */

		function reducedMotion() {
			return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
		}

		/**
		 * Plays count segments of ms each: draw(i, p) draws segment i at progress p (0-1); earlier
		 * segments are complete. A new play on the same holder cancels the old one. Reduced motion:
		 * the final picture at once.
		 */
		function play(holder, count, ms, draw, done) {
			if (holder.anim) {
				holder.anim.stop = true;
			}
			var job = { stop: false };
			holder.anim = job;
			if (!count) {
				holder.anim = null;
				if (done) {
					done();
				}
				return job;
			}
			if (reducedMotion() || typeof window.requestAnimationFrame !== 'function') {
				draw(count - 1, 1);
				holder.anim = null;
				if (done) {
					done();
				}
				return job;
			}
			var i = 0;
			var t0 = null;
			function frame(ts) {
				if (job.stop) {
					return;
				}
				if (t0 === null) {
					t0 = ts;
				}
				var p = Math.min(1, (ts - t0) / ms);
				draw(i, p);
				if (p >= 1) {
					i++;
					t0 = null;
					if (i >= count) {
						if (holder.anim === job) {
							holder.anim = null;
						}
						if (done) {
							done();
						}
						return;
					}
				}
				window.requestAnimationFrame(frame);
			}
			window.requestAnimationFrame(frame);
			return job;
		}

		/**
		 * The one robot marker: the Robot picture (or the plugin's drawing), front facing up, with a
		 * small front pointer, both inside the rotated part. Returns { node, set(x, y, a) }.
		 */
		App.prototype.act3Marker = function (size) {
			var url = txt(this.t, 'robotUrl', '');
			var half = size / 2;
			var g = svgEl('g', { 'class': 'tq-a3-bot', 'aria-hidden': 'true' });
			var rot = svgEl('g', { 'class': 'tq-a3-bot__rot' });
			if (url) {
				var img = svgEl('image', { x: -half, y: -half, width: size, height: size, preserveAspectRatio: 'xMidYMid meet' });
				img.setAttribute('href', url);
				rot.appendChild(img);
			}
			var tip = Math.max(5, Math.round(size * 0.13));
			rot.appendChild(svgEl('path', { 'class': 'tq-a3-bot__tip', d: 'M0 ' + (-half - tip) + 'L' + tip + ' ' + (-half + tip * 0.6) + 'H' + (-tip) + 'Z', fill: '#fff', stroke: '#132241', 'stroke-width': 2, 'stroke-linejoin': 'round' }));
			g.appendChild(rot);
			return {
				node: g,
				set: function (x, y, a) {
					g.setAttribute('transform', 'translate(' + Math.round(x * 10) / 10 + ' ' + Math.round(y * 10) / 10 + ')');
					rot.setAttribute('transform', 'rotate(' + Math.round(a * 10) / 10 + ')');
				}
			};
		};

		/** A still picture of the robot facing a direction (Activity 2 one-turn question). */
		App.prototype.act3Still = function (id, size) {
			var pad = Math.round(size * 0.2);
			var full = size + pad * 2;
			var svg = svgEl('svg', { viewBox: '0 0 ' + full + ' ' + full, 'class': 'tq-a3__still', 'aria-hidden': 'true', focusable: 'false' });
			var m = this.act3Marker(size);
			m.set(full / 2, full / 2, dirAngle(id));
			svg.appendChild(m.node);
			return svg;
		};

		/** The words of a block: [word, direction, value, unit]. */
		App.prototype.act3BlockParts = function (op, v) {
			var t = this.t;
			var turn = isTurn(op);
			var dir = { drive_forward: 'dirForward', drive_reverse: 'dirReverse', turn_left: 'dirLeft', turn_right: 'dirRight' }[op] || '';
			return [txt(t, turn ? 'blockTurn' : 'blockDrive', turn ? 'turn' : 'drive'), txt(t, dir, ''), v === null || v === undefined ? '' : String(v), txt(t, turn ? 'unitDeg' : 'unitMm', turn ? 'degrees' : 'mm')];
		};

		/** One blue motion block (read-only): drive forward for 200 mm, turn right for 90 degrees. */
		App.prototype.act3Block = function (op, v) {
			var parts = this.act3BlockParts(op, v);
			return el('span', { className: 'tq-a3b', role: 'img', 'aria-label': blockText(this.act3Labels(), { op: op, v: v }) }, [
				el('span', { className: 'tq-a3b__word', 'aria-hidden': 'true', text: parts[0] }),
				el('span', { className: 'tq-a3b__field', 'aria-hidden': 'true', text: parts[1] }),
				el('span', { className: 'tq-a3b__word', 'aria-hidden': 'true', text: txt(this.t, 'blockFor', 'for') }),
				el('span', { className: 'tq-a3b__num', 'aria-hidden': 'true', text: parts[2] }),
				el('span', { className: 'tq-a3b__word', 'aria-hidden': 'true', text: parts[3] })
			]);
		};

		/** Connected blocks under "when started", in execution order, with a label. */
		App.prototype.act3Stack = function (blocks, caption) {
			var self = this;
			var list = el('ol', { className: 'tq-a3b-stack__list' }, (blocks || []).map(function (b) {
				return el('li', null, self.act3Block(b.op, b.v));
			}));
			return el('div', { className: 'tq-a3b-stack' }, [
				caption ? el('small', { className: 'tq-a3b-stack__cap', text: caption }) : null,
				el('span', { className: 'tq-a3b tq-a3b--hat', text: txt(this.t, 'whenStarted', 'when started') }),
				list
			]);
		};

		/** "Blocks you'll use" beside the title (replaces the robot-and-castle picture). */
		App.prototype.act3BlocksPreview = function (key) {
			var t = this.t;
			var d = this.act3Def(key) || {};
			var body;
			if (d.flow === 'grid') {
				body = this.act3Stack((d.program && d.program.blocks) || [], txt(t, 'yourProgram', 'Your program'));
			} else {
				var ex = d.flow === 'turns' ? [['turn_right', 90], ['turn_left', 90]] : [['drive_forward', 200], ['drive_reverse', 200]];
				var self = this;
				var kids = [el('small', { className: 'tq-a3b-stack__cap', text: txt(t, 'example', 'Example') })];
				ex.forEach(function (e, i) {
					if (i) {
						kids.push(d.flow === 'turns' ? el('span', { className: 'tq-a3b-or', text: txt(t, 'or', 'or') }) : el('span', { className: 'tq-a3b-gap', 'aria-hidden': 'true' }));
					}
					kids.push(self.act3Block(e[0], e[1]));
				});
				body = el('div', { className: 'tq-a3b-examples' }, kids);
			}
			return el('aside', { className: 'tq-a3__uses', 'aria-label': txt(t, 'blocksTitle', "Blocks you'll use") }, [
				el('b', { className: 'tq-a3__uses-title', text: txt(t, 'blocksTitle', "Blocks you'll use") }),
				body
			]);
		};

		/** Predict: the short instruction with its own button. */
		App.prototype.act3PredictLaunch = function () {
			var t = this.t;
			return el('div', { className: 'tq-a3__launch tq-a3__launch--short' }, [
				el('p', { className: 'tq-a3__launch-text', text: txt(t, 'predictLaunch', '') }),
				this.externalLink('https://vr.vex.com/', txt(t, 'launchVex', 'Open VEXcode VR'), 'tq-a3__btn tq-a3__btn--dark tq-a3__launch-btn'),
				el('small', { className: 'tq-a3__launch-help', text: txt(t, 'newTab', 'Opens in a new tab. Come back here to answer.') })
			]);
		};

		/** Test my prediction and Check my understanding: the launch panel (the step heading). */
		App.prototype.act3LaunchPanel = function (eyebrow) {
			var t = this.t;
			return el('div', { className: 'tq-a3__launch' }, [
				el('p', { className: 'tq-a3__eyebrow', text: eyebrow }),
				el('h2', { className: 'tq-a3__h2 tq-a3__launch-title', tabindex: '-1', text: txt(t, 'launchTitle', 'Open Castle Crasher in VEXcode VR') }),
				this.externalLink('https://vr.vex.com/', txt(t, 'launchVex', 'Open VEXcode VR'), 'tq-a3__btn tq-a3__btn--dark tq-a3__launch-btn'),
				el('p', { className: 'tq-a3__launch-text', text: txt(t, 'launchText', '') }),
				el('small', { className: 'tq-a3__launch-help', text: txt(t, 'newTab', 'Opens in a new tab. Come back here to answer.') })
			]);
		};

		/* ---- Practice here (saves nothing; never touches answers, predictions or progress) ---- */

		App.prototype.act3Practice = function (key) {
			var d = this.act3Def(key);
			if (d.flow === 'turns') {
				return this.act3PracticeTurns(key);
			}
			return d.flow === 'grid' ? this.act3PracticeGrid(key) : this.act3PracticeDrive(key);
		};

		/** Facing text such as "↑ North" for a heading. */
		App.prototype.act3FacingText = function (a) {
			var id = facingId(a);
			return label(this.act3Labels().dirs, id) || (((Math.round(a) % 360) + 360) % 360) + '°';
		};

		/** Activity 1: one editable blue block; every try starts again at START. */
		App.prototype.act3PracticeDrive = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var p = d.practice || {};
			var base = 'tq-a3-p1-' + key;
			var holder = {};
			var details = el('details', { className: 'tq-a3__demo' }, [el('summary', { text: p.summary || '' })]);
			details.appendChild(el('p', { text: txt(t, 'p1Intro', '') }));
			var dirSel = el('select', { id: base + '-dir', className: 'tq-a3b__select', 'aria-label': txt(t, 'direction', 'Direction') }, [
				el('option', { value: 'forward', text: txt(t, 'dirForward', 'forward') }),
				el('option', { value: 'reverse', text: txt(t, 'dirReverse', 'reverse') })
			]);
			var mmSel = el('select', { id: base + '-mm', className: 'tq-a3b__select tq-a3b__select--num', 'aria-label': txt(t, 'distance', 'Distance') }, P1_MM.map(function (n) {
				return el('option', { value: String(n), text: String(n) });
			}));
			mmSel.value = '200';
			var block = el('div', { className: 'tq-a3b tq-a3b--edit' }, [
				el('span', { className: 'tq-a3b__word', text: txt(t, 'blockDrive', 'drive') }),
				dirSel,
				el('span', { className: 'tq-a3b__word', text: txt(t, 'blockFor', 'for') }),
				mmSel,
				el('span', { className: 'tq-a3b__word', text: txt(t, 'unitMm', 'mm') })
			]);
			var W = 180;
			var H = 300;
			var cy = H / 2;
			var scale = (H / 2 - 26) / 650;
			var svg = svgEl('svg', { viewBox: '0 0 ' + W + ' ' + H, 'class': 'tq-a3__pmap tq-a3__pmap--strip', role: 'img' });
			for (var mm = -600; mm <= 600; mm += 100) {
				svg.appendChild(svgEl('path', { d: 'M24 ' + (cy - mm * scale) + 'H' + (W - 24), stroke: mm ? '#dbe6f1' : '#9fb6cc', 'stroke-width': 1 }));
			}
			var north = svgEl('text', { x: 8, y: 16, 'class': 'tq-a3__ptext' });
			north.textContent = txt(t, 'northLong', '↑ North');
			svg.appendChild(north);
			svg.appendChild(svgEl('circle', { cx: W / 2, cy: cy, r: 7, fill: '#fff', stroke: '#00837b', 'stroke-width': 3 }));
			var st = svgEl('text', { x: W / 2 + 34, y: cy + 5, 'class': 'tq-a3__ptext' });
			st.textContent = txt(t, 'startCaps', 'START');
			svg.appendChild(st);
			var trail = svgEl('path', { d: '', stroke: '#0b8686', 'stroke-width': 5, 'stroke-linecap': 'round', fill: 'none' });
			svg.appendChild(trail);
			var bot = this.act3Marker(40);
			svg.appendChild(bot.node);
			var pos = el('p', { className: 'tq-a3__ppos' });
			var live = el('p', { className: 'tq-work__sr', 'aria-live': 'polite' });
			function paint(y, final) {
				bot.set(W / 2, cy - y * scale, 0);
				trail.setAttribute('d', y ? 'M' + W / 2 + ' ' + cy + 'V' + (cy - y * scale) : '');
				var where = positionText(0, y, self.act3PosStrings());
				pos.textContent = txt(t, 'positionTitle', 'Position from START') + ': ' + where + ' · ' + txt(t, 'facingTitle', 'Facing') + ': ' + self.act3FacingText(0);
				svg.setAttribute('aria-label', fmt(txt(t, 'practiceMap', 'Practice map. %s'), pos.textContent));
				if (final) {
					live.textContent = fmt(txt(t, 'live', 'Position from START: %1$s. Facing %2$s.'), where, self.act3FacingText(0));
				}
			}
			var tryBtn = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: txt(t, 'tryBlock', 'Try the block'), onclick: function () {
				var r = practiceDrive(dirSel.value, parseInt(mmSel.value, 10));
				paint(0, false); // One block, one result: the old trail is cleared.
				play(holder, 1, 250 + r.mm, function (i, q) {
					paint(r.y * q, q >= 1);
				});
			} });
			var reset = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'reset', 'Reset'), onclick: function () {
				if (holder.anim) {
					holder.anim.stop = true;
					holder.anim = null;
				}
				dirSel.value = 'forward';
				mmSel.value = '200';
				paint(0, true);
			} });
			details.appendChild(el('div', { className: 'tq-a3__psplit' }, [
				el('div', { className: 'tq-a3__pctl' }, [block, el('div', { className: 'tq-a3__row' }, [tryBtn, reset]), el('small', { text: txt(t, 'p1Foot', '') })]),
				el('div', { className: 'tq-a3__pview' }, [svg, pos, live])
			]));
			paint(0, false);
			return details;
		};

		/** Activity 2: the turn buttons of the content, the robot on the compass. */
		App.prototype.act3PracticeTurns = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var p = d.practice || {};
			var labels = this.act3Labels();
			var holder = {};
			var state = { a: 0 };
			var details = el('details', { className: 'tq-a3__demo' }, [el('summary', { text: p.summary || '' })]);
			details.appendChild(el('p', { text: txt(t, 'p2Intro', '') }));
			var now = el('strong', { className: 'tq-a3__now', 'aria-live': 'polite' });
			var svg = svgEl('svg', { viewBox: '0 0 260 160', width: '260', 'class': 'tq-a3__compass', role: 'img', 'aria-label': txt(t, 'compass', 'Compass') });
			svg.appendChild(svgEl('circle', { cx: 130, cy: 80, r: 51, fill: '#f4f9fd', stroke: '#b6c9dc' }));
			svg.appendChild(svgEl('path', { d: 'M130 26V134M75 80H185', stroke: '#a5b8cc', 'stroke-dasharray': '4 4' }));
			[['n', 130, 17], ['s', 130, 154], ['w', 46, 85], ['e', 214, 85]].forEach(function (n) {
				var tx = svgEl('text', { x: n[1], y: n[2], 'text-anchor': 'middle', 'class': 'tq-a3__ptext' });
				var dl = (labels.dirs || []).filter(function (o) {
					return o.id === n[0];
				})[0];
				tx.textContent = dl ? dl.name : n[0];
				svg.appendChild(tx);
			});
			var bot = this.act3Marker(58);
			svg.appendChild(bot.node);
			function paint(a, final) {
				bot.set(130, 80, a);
				if (final) {
					now.textContent = fmt(txt(t, 'facingNow', 'Facing %s'), self.act3FacingText(a));
				}
			}
			function turnTo(to) {
				var from = state.a;
				state.a = to;
				play(holder, 1, 300 + Math.abs(to - from) * 3, function (i, q) {
					paint(from + (to - from) * q, q >= 1);
				});
			}
			var choice = el('div', { className: 'tq-a3__choice' }, (p.buttons || []).map(function (b) {
				return el('button', { type: 'button', className: 'tq-a3__btn', text: b.label, onclick: function () {
					turnTo(state.a + (b.op === 'turn_left' ? -b.v : b.v));
				} });
			}));
			details.appendChild(el('div', { className: 'tq-a3__split' }, [
				el('div', null, [
					el('b', { text: p.order_title || '' }),
					el('p', { text: p.order || '' }),
					choice,
					el('button', { type: 'button', className: 'tq-a3__link', text: p.reset || '', onclick: function () {
						if (holder.anim) {
							holder.anim.stop = true;
							holder.anim = null;
						}
						state.a = 0;
						paint(0, true);
					} })
				]),
				el('div', { className: 'tq-a3__center' }, [svg, el('br'), now])
			]));
			paint(0, true);
			return details;
		};

		App.prototype.act3PosStrings = function () {
			var t = this.t;
			return { atStart: txt(t, 'atStart', 'At START'), posN: txt(t, 'posN', ''), posS: txt(t, 'posS', ''), posE: txt(t, 'posE', ''), posW: txt(t, 'posW', ''), and: txt(t, 'and', ' and '), quadrant: txt(t, 'quadrant', '') };
		};

		/** Activity 3: distance, turns, drive, reset; growing trail; compass; position; Try it. */
		App.prototype.act3PracticeGrid = function (key) {
			var self = this;
			var t = this.t;
			var labels = this.act3Labels();
			var base = 'tq-a3-p3-' + key;
			var holder = {};
			var state = { x: 0, y: 0, a: 0, moves: [] };
			var details = el('details', { className: 'tq-a3__demo tq-a3__demo--grid' }, [el('summary', { text: txt(t, 'p3Summary', '') })]);
			details.appendChild(el('p', null, [el('b', { text: txt(t, 'p3Lead', '') }), ' ' + txt(t, 'p3Intro', '')]));
			var mmSel = el('select', { id: base + '-mm', className: 'tq-a3__select' }, P3_MM.map(function (n) {
				return el('option', { value: String(n), text: n + ' ' + txt(t, 'unitMm', 'mm') });
			}));
			mmSel.value = '100';
			var driveBtn = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go' });
			function driveLabel() {
				driveBtn.textContent = fmt(txt(t, 'driveMm', 'Drive forward %s mm'), mmSel.value);
			}
			mmSel.addEventListener('change', driveLabel); // Changing the distance alone never moves the robot.
			driveLabel();
			var W = 320;
			var H = 300;
			var svg = svgEl('svg', { viewBox: '0 0 ' + W + ' ' + H, 'class': 'tq-a3__pmap', role: 'img' });
			var scaleKey = el('small', { className: 'tq-a3__pscale' });
			var list = el('ol', { className: 'tq-a3__moves', 'aria-label': txt(t, 'movesTitle', 'Your moves') });
			var compass = el('div', { className: 'tq-a3__c8', role: 'group', 'aria-label': txt(t, 'compass', 'Compass') });
			var cells = {};
			[['nw', '↖', 'Northwest', 'NW'], ['n', '↑', 'North', 'N'], ['ne', '↗', 'Northeast', 'NE'], ['w', '←', 'West', 'W'], ['c', '', '', ''], ['e', '→', 'East', 'E'], ['sw', '↙', 'Southwest', 'SW'], ['s', '↓', 'South', 'S'], ['se', '↘', 'Southeast', 'SE']].forEach(function (c) {
				var name = c[2];
				if (c[0].length === 1 && c[0] !== 'c') {
					var dl = (labels.dirs || []).filter(function (o) {
						return o.id === c[0];
					})[0];
					name = dl ? dl.name : name;
				}
				var cell = el('span', { className: 'tq-a3__c8-cell tq-a3__c8-cell--' + c[0] }, c[0] === 'c' ? [] : [el('span', { className: 'tq-a3__c8-arrow', 'aria-hidden': 'true', text: c[1] }), el('span', { className: 'tq-a3__c8-name', text: name + ' (' + c[3] + ')' })]);
				cells[c[0]] = cell;
				compass.appendChild(cell);
			});
			var centre = svgEl('svg', { viewBox: '0 0 48 48', 'class': 'tq-a3__c8-bot', 'aria-hidden': 'true', focusable: 'false' });
			var mini = this.act3Marker(30);
			centre.appendChild(mini.node);
			cells.c.appendChild(centre);
			var posText = el('p', { className: 'tq-a3__ppos' });
			var faceText = el('p', { className: 'tq-a3__ppos' });
			var live = el('p', { className: 'tq-work__sr', 'aria-live': 'polite' });

			function frameOf(st) {
				var xs = [0];
				var ys = [0];
				st.moves.forEach(function (m) {
					if (m.kind === 'drive') {
						xs.push(m.x2);
						ys.push(m.y2);
					}
				});
				var minX = Math.min.apply(null, xs) - 150;
				var maxX = Math.max.apply(null, xs) + 150;
				var minY = Math.min.apply(null, ys) - 150;
				var maxY = Math.max.apply(null, ys) + 150;
				var s = Math.min((W - 24) / (maxX - minX), (H - 40) / (maxY - minY), 0.45);
				return { s: s, ox: W / 2 - s * (minX + maxX) / 2, oy: (H + 8) / 2 + s * (minY + maxY) / 2 };
			}

			function draw(st, last, q) {
				var f = frameOf(st);
				function px(x, y) {
					return [f.ox + f.s * x, f.oy - f.s * y];
				}
				svg.textContent = '';
				var step = f.s * 100 >= 14 ? 100 : 200;
				var gx0 = Math.floor(-f.ox / f.s / step) * step;
				for (var gx = gx0; f.ox + f.s * gx <= W; gx += step) {
					svg.appendChild(svgEl('path', { d: 'M' + (f.ox + f.s * gx) + ' 0V' + H, stroke: '#e1e9f2', 'stroke-width': 1 }));
				}
				var gy0 = Math.floor((f.oy - H) / f.s / step) * step;
				for (var gy = gy0; f.oy - f.s * gy >= 0; gy += step) {
					svg.appendChild(svgEl('path', { d: 'M0 ' + (f.oy - f.s * gy) + 'H' + W, stroke: '#e1e9f2', 'stroke-width': 1 }));
				}
				scaleKey.textContent = fmt(txt(t, 'scaleKey', 'Each square is %s mm'), step);
				var nt = svgEl('text', { x: 8, y: 16, 'class': 'tq-a3__ptext' });
				nt.textContent = txt(t, 'northLong', '↑ North');
				svg.appendChild(nt);
				var s0 = px(0, 0);
				svg.appendChild(svgEl('circle', { cx: s0[0], cy: s0[1], r: 8, fill: '#fff', stroke: '#00837b', 'stroke-width': 3 }));
				var stx = svgEl('text', { x: s0[0], y: s0[1] + 44, 'text-anchor': 'middle', 'class': 'tq-a3__ptext tq-a3__ptext--start' });
				stx.textContent = txt(t, 'startCaps', 'START');
				svg.appendChild(stx);
				var pose = { x: 0, y: 0, a: 0 };
				var seen = {};
				st.moves.forEach(function (m, i) {
					var part = i === last ? q : (i < last ? 1 : 0);
					if (part <= 0) {
						return;
					}
					if (m.kind === 'drive') {
						var x = m.x1 + (m.x2 - m.x1) * part;
						var y = m.y1 + (m.y2 - m.y1) * part;
						var a = px(m.x1, m.y1);
						var b = px(x, y);
						svg.appendChild(svgEl('path', { d: 'M' + a[0] + ' ' + a[1] + 'L' + b[0] + ' ' + b[1], stroke: '#0b8686', 'stroke-width': 4, 'stroke-linecap': 'round' }));
						var key2 = [m.x1, m.y1, m.x2, m.y2].join(',');
						var back = [m.x2, m.y2, m.x1, m.y1].join(',');
						var off = seen[back] ? 7 : 0; // A retraced path: arrowheads side by side.
						seen[key2] = true;
						var dx = b[0] - a[0];
						var dy = b[1] - a[1];
						var len = Math.sqrt(dx * dx + dy * dy);
						if (len > 16) {
							var ux = dx / len;
							var uy = dy / len;
							var mx = a[0] + dx * 0.45 - uy * off;
							var my = a[1] + dy * 0.45 + ux * off;
							svg.appendChild(svgEl('path', { d: 'M' + (mx + ux * 7) + ' ' + (my + uy * 7) + 'L' + (mx - ux * 5 - uy * 6) + ' ' + (my - uy * 5 + ux * 6) + 'L' + (mx - ux * 5 + uy * 6) + ' ' + (my - uy * 5 - ux * 6) + 'Z', fill: '#064f4f' }));
							if (part >= 1 && len >= 90) {
								var lt = svgEl('text', { x: a[0] + dx / 2 + uy * 32, y: a[1] + dy / 2 - ux * 16 + 4, 'text-anchor': 'middle', 'class': 'tq-a3__ptext tq-a3__ptext--mm' });
								lt.textContent = m.mm + ' ' + txt(t, 'unitMm', 'mm');
								svg.appendChild(lt);
							}
						}
						pose = { x: x, y: y, a: m.a };
					} else {
						pose = { x: m.x, y: m.y, a: m.from + (m.to - m.from) * part };
					}
				});
				// The latest curved arrow at each turning spot (consecutive turns keep the last one).
				for (var k = 0; k < st.moves.length; k++) {
					var m2 = st.moves[k];
					var nextTurnHere = st.moves[k + 1] && st.moves[k + 1].kind !== 'drive';
					if (m2.kind === 'drive' || nextTurnHere || k > last) {
						continue;
					}
					var c = px(m2.x, m2.y);
					var r = 22;
					var right = m2.kind === 'right';
					var th0 = (m2.from + (right ? -40 : 40)) * Math.PI / 180;
					var th1 = (m2.from + (right ? 50 : -50)) * Math.PI / 180;
					var p0 = [c[0] + r * Math.sin(th0), c[1] - r * Math.cos(th0)];
					var p1 = [c[0] + r * Math.sin(th1), c[1] - r * Math.cos(th1)];
					svg.appendChild(svgEl('path', { d: 'M' + p0[0] + ' ' + p0[1] + 'A' + r + ' ' + r + ' 0 0 ' + (right ? 1 : 0) + ' ' + p1[0] + ' ' + p1[1], fill: 'none', stroke: '#8a3ffc', 'stroke-width': 3 }));
					var tx = right ? Math.cos(th1) : -Math.cos(th1);
					var ty = right ? Math.sin(th1) : -Math.sin(th1);
					svg.appendChild(svgEl('path', { d: 'M' + (p1[0] + tx * 7) + ' ' + (p1[1] + ty * 7) + 'L' + (p1[0] - tx * 4 - ty * 6) + ' ' + (p1[1] - ty * 4 + tx * 6) + 'L' + (p1[0] - tx * 4 + ty * 6) + ' ' + (p1[1] - ty * 4 - tx * 6) + 'Z', fill: '#8a3ffc' }));
				}
				var bot = self.act3Marker(Math.max(30, Math.min(48, f.s * 160)));
				var bp = px(pose.x, pose.y);
				bot.set(bp[0], bp[1], pose.a);
				svg.appendChild(bot.node);
				return pose;
			}

			function paintText(st, final) {
				var where = positionText(st.x, st.y, self.act3PosStrings());
				var face = facingId(st.a);
				Object.keys(cells).forEach(function (k) {
					cells[k].classList.toggle('tq-a3__c8-cell--on', k === face);
				});
				mini.set(24, 24, st.a);
				posText.textContent = '';
				posText.appendChild(el('b', { text: txt(t, 'positionTitle', 'Position from START') + ': ' }));
				posText.appendChild(document.createTextNode(where));
				faceText.textContent = '';
				faceText.appendChild(el('b', { text: txt(t, 'facingTitle', 'Facing') + ': ' }));
				faceText.appendChild(document.createTextNode(self.act3FacingText(st.a)));
				svg.setAttribute('aria-label', fmt(txt(t, 'practiceMap', 'Practice map. %s'), where + ' · ' + self.act3FacingText(st.a)));
				list.textContent = '';
				if (!st.moves.length) {
					list.appendChild(el('li', { className: 'tq-a3__moves-none', text: txt(t, 'noMoves', 'No moves yet.') }));
				}
				st.moves.forEach(function (m) {
					var text = m.kind === 'drive' ? fmt(txt(t, 'moveDrive', 'Drive forward %1$s mm %2$s'), m.mm, (label(labels.dirs, m.dir) || '').replace(/^\S+\s/, '').toLowerCase()) : txt(t, m.kind === 'left' ? 'turnLeft90' : 'turnRight90', '');
					list.appendChild(el('li', { text: text }));
				});
				if (final) {
					live.textContent = fmt(txt(t, 'live', 'Position from START: %1$s. Facing %2$s.'), where, self.act3FacingText(st.a));
				}
			}

			function act(action) {
				if (holder.anim) {
					return; // One move at a time.
				}
				var next = practiceMove(state, action, parseInt(mmSel.value, 10));
				var last = next.moves.length - 1;
				var m = next.moves[last];
				state = next;
				play(holder, 1, m.kind === 'drive' ? 300 + m.mm * 1.5 : 450, function (i, q) {
					draw(next, last, q);
					if (q >= 1) {
						paintText(next, true);
					}
				});
			}
			var controls = el('div', { className: 'tq-a3__pctl' }, [
				el('div', { className: 'tq-a3__field' }, [el('label', { className: 'tq-a3__label', 'for': base + '-mm', text: txt(t, 'distance', 'Distance') }), mmSel]),
				el('div', { className: 'tq-a3__pbtns' }, [
					el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'turnLeft90', 'Turn left 90°'), onclick: function () {
						act('left');
					} }),
					driveBtn,
					el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'turnRight90', 'Turn right 90°'), onclick: function () {
						act('right');
					} }),
					el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'reset', 'Reset'), onclick: function () {
						if (holder.anim) {
							holder.anim.stop = true;
							holder.anim = null;
						}
						state = { x: 0, y: 0, a: 0, moves: [] };
						mmSel.value = '100';
						driveLabel();
						draw(state, -1, 1);
						paintText(state, true);
					} })
				])
			]);
			driveBtn.addEventListener('click', function () {
				act('drive');
			});
			details.appendChild(el('div', { className: 'tq-a3__psplit tq-a3__psplit--grid' }, [
				el('div', { className: 'tq-a3__pview' }, [controls, svg, scaleKey, el('b', { className: 'tq-a3__moves-title', text: txt(t, 'movesTitle', 'Your moves') }), list]),
				el('div', { className: 'tq-a3__pside' }, [compass, posText, faceText, live])
			]));
			details.appendChild(el('div', { className: 'tq-a3__tryit' }, [
				el('b', { text: txt(t, 'tryItTitle', 'Try it') }),
				el('p', { text: txt(t, 'tryIt', '') }),
				el('p', { className: 'tq-a3__starter', text: txt(t, 'starter', '') }),
				el('p', { text: txt(t, 'tryAfter', '') })
			]));
			draw(state, -1, 1);
			paintText(state, false);
			return details;
		};

		/* ---- Tabs and the step card ---- */

		/** Fills the tabs and the card for the current step (no full re-render). */
		App.prototype.act3Fill = function (key) {
			var tabs = this.refs.a3tabs;
			var card = this.refs.a3card;
			if (!tabs || !card) {
				return;
			}
			delete this.refs.status;
			delete this.refs.message;
			delete this.refs.retry;
			delete this.refs.submitBtn;
			delete this.refs.fileState;
			delete this.refs.answer0;
			this.refs.fields = {};
			tabs.textContent = '';
			card.textContent = '';
			tabs.appendChild(this.act3Tabs(key));
			var sub = this.act3SubTabs(key);
			if (sub) {
				tabs.appendChild(sub);
			}
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var item = this.items[key];
			var submitted = item && (item.status === 'submitted' || item.status === 'verified');
			if (submitted && ui.step !== 2) {
				card.appendChild(this.act3SentBox(key));
			}
			var read = this.act3ReadOnly(key);
			// 0.9.0: while sent back, a step the teacher accepted stays as it is.
			var closed = !read && this.stepClosed(item, ['predict', 'test', 'check'][ui.step]);
			if (closed) {
				read = true;
				card.appendChild(el('p', { className: 'tq-lsteps__kept', role: 'note', text: (this.t.steps || {}).stepKept }));
			}
			var fieldset = el('fieldset', { className: 'tq-a3__fieldset', disabled: read });
			var body;
			if (d.flow === 'turns') {
				body = [this.act3TurnPredict, this.act3TurnTest, this.act3TurnApply][ui.step].call(this, key, read);
			} else {
				body = [this.act3Predict, this.act3Test, this.act3Apply][ui.step].call(this, key, read);
			}
			fieldset.appendChild(body);
			card.appendChild(fieldset);
			if (ui.step === 2 || (ui.step === 1 && (d.flow !== 'turns' || ui.trial === 3))) {
				var proof = this.act3Evidence(key);
				if (proof) {
					card.appendChild(proof);
				}
			}
			card.appendChild(this.act3Foot(key));
			if (this.editFor(key).need) {
				// 0.15.0: the missing-work notice stays at the top of the card until it is done.
				this.editFor(key).need.list = this.act3NeedNow(key);
				card.insertBefore(this.act3NoticeEl(key), card.firstChild);
				this.act3MarkTarget(key);
			}
			card.setAttribute('aria-labelledby', 'tq-a3-tab-' + ui.step);
			this.act3PaintSide();
			var self = this;
			setTimeout(function () {
				self.paintState(key);
			}, 0);
		};

		App.prototype.act3Tabs = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var item = this.items[key];
			var names = txt(t, 'steps', ['Predict', 'Test my prediction', 'Check my understanding']);
			var done = stepsDone(d.flow, this.editFor(key).values, item ? item.status : 'draft');
			var list = el('div', { className: 'tq-a3__tabs', role: 'tablist', 'aria-label': txt(t, 'stepsLabel', 'Activity steps') });
			var buttons = [];
			this.refs.a3tabButtons = buttons;
			names.forEach(function (name, i) {
				var gate = d.flow === 'turns' && i === 1 && !allPredicted(self.editFor(key).values) && ui.step !== 1 && !(item && item.status !== 'draft' && item.status !== 'revision');
				var b = el('button', {
					type: 'button',
					role: 'tab',
					id: 'tq-a3-tab-' + i,
					className: 'tq-a3__tab' + (ui.step === i ? ' tq-a3__tab--on' : ''),
					'aria-selected': ui.step === i ? 'true' : 'false',
					'aria-controls': 'tq-a3-panel',
					tabindex: ui.step === i ? '0' : '-1',
					onclick: function () {
						if (gate && !self.act3ReadOnly(key)) {
							// 0.15.0: never disabled; says what to finish first.
							self.act3NeedStart(key, nextMissing(self.editFor(key).values, 0, true), 'next', { page: ui.page || 0, toTest: true });
							return;
						}
						self.act3Go(key, i);
					}
				}, [el('span', { className: 'tq-a3__tab-mark', text: done[i] ? '✓' : (i + 1) + ' ·' }), ' ', el('span', { text: name }), done[i] ? el('span', { className: 'tq-work__sr', text: ' ' + txt(t, 'done', '(done)') }) : null]);
				buttons.push(b);
				list.appendChild(b);
			});
			list.addEventListener('keydown', function (event) {
				// The tabs are drawn again on a change: focus goes back to the chosen tab.
				var next = rovingTabs(event, buttons);
				if (next >= 0 && self.refs.a3tabButtons && self.refs.a3tabButtons[next]) {
					self.refs.a3tabButtons[next].focus();
				}
			});
			return list;
		};

		/** Activity 2, step 2: Test 1, Test 2, Test 3, Compare. */
		App.prototype.act3SubTabs = function (key) {
			var self = this;
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var item = this.items[key];
			if (d.flow !== 'turns' || ui.step !== 1 || (item && (item.status === 'submitted' || item.status === 'verified'))) {
				return null;
			}
			var names = (d.test && d.test.tabs) || ['Test 1', 'Test 2', 'Test 3', 'Compare'];
			var buttons = [];
			this.refs.a3subButtons = buttons;
			var list = el('div', { className: 'tq-a3__tabs tq-a3__tabs--sub', role: 'tablist', 'aria-label': txt(this.t, 'testsLabel', 'Tests') });
			names.forEach(function (name, i) {
				var b = el('button', {
					type: 'button',
					role: 'tab',
					className: 'tq-a3__tab' + (ui.trial === i ? ' tq-a3__tab--on' : ''),
					'aria-selected': ui.trial === i ? 'true' : 'false',
					'aria-controls': 'tq-a3-panel',
					tabindex: ui.trial === i ? '0' : '-1',
					onclick: function () {
						ui.trial = i;
						self.act3Fill(key);
						self.act3FocusStep();
						self.act3Placed();
					}
				}, name);
				buttons.push(b);
				list.appendChild(b);
			});
			list.addEventListener('keydown', function (event) {
				var next = rovingTabs(event, buttons);
				if (next >= 0 && self.refs.a3subButtons && self.refs.a3subButtons[next]) {
					self.refs.a3subButtons[next].focus();
				}
			});
			return list;
		};

		/** Arrow keys move between tabs (and choose them), Home/End jump. Returns the chosen index or -1. */
		function rovingTabs(event, buttons) {
			var keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
			var index = buttons.indexOf(document.activeElement);
			if (index < 0) {
				return -1;
			}
			var next = -1;
			if (keys[event.key]) {
				next = index;
				for (var n = 0; n < buttons.length; n++) {
					next = (next + keys[event.key] + buttons.length) % buttons.length;
					if (!buttons[next].disabled) {
						break;
					}
				}
			} else if (event.key === 'Home') {
				next = 0;
			} else if (event.key === 'End') {
				next = buttons.length - 1;
			}
			if (next < 0 || buttons[next].disabled) {
				return -1;
			}
			event.preventDefault();
			buttons[next].focus();
			buttons[next].click();
			return next;
		}

		/** Changes step: new tabs and card, focus on the step heading. */
		App.prototype.act3Go = function (key, step, extra) {
			var ui = this.act3UI(key);
			ui.step = step;
			if (extra && typeof extra.page === 'number') {
				ui.page = extra.page;
			}
			if (extra && typeof extra.trial === 'number') {
				ui.trial = extra.trial;
			}
			if (this.edit[key] && this.edit[key].dirty) {
				this.save(key);
			}
			this.act3Fill(key);
			if (!extra || !extra.noFocus) {
				this.act3FocusStep();
			}
			this.act3Placed();
		};

		/** 0.8.0: the new step, prediction page or trial tab is the learner's place (only while saved places are on). */
		App.prototype.act3Placed = function () {
			if (this.wsQueue && this.ws && this.ws.places) {
				this.wsQueue();
			}
		};

		App.prototype.act3FocusStep = function () {
			var heading = this.refs.a3card && this.refs.a3card.querySelector('.tq-a3__h2');
			if (heading) {
				heading.setAttribute('tabindex', '-1');
				heading.focus();
				if (heading.scrollIntoView && this.refs.a3tabs) {
					this.refs.a3tabs.scrollIntoView({ block: 'nearest' });
				}
			}
		};

		App.prototype.act3SentBox = function (key) {
			var self = this;
			var t = this.t;
			var heading = el('strong', { tabindex: '-1', text: txt(t, 'sent', 'Submitted') });
			this.refs.banner = heading;
			return el('div', { className: 'tq-a3__box tq-a3__box--sent', role: 'status' }, [
				heading,
				' · ',
				el('button', { type: 'button', className: 'tq-a3__link', text: txt(t, 'reviewEdit', 'Review or edit answers →'), onclick: function () {
					self.act3Go(key, 2);
				} })
			]);
		};

		/* ---- Small parts ---- */

		App.prototype.act3Field = function (field, node) {
			this.refs.fields = this.refs.fields || {};
			if (!this.refs.fields[field]) {
				this.refs.fields[field] = node;
			}
			if (!this.refs.answer0) {
				this.refs.answer0 = node;
			}
			return node;
		};

		/** A changed value: save soon, update the sidebar and the tab marks in place. */
		App.prototype.act3Changed = function (key) {
			var e = this.editFor(key);
			if (e.state === 'needAnswers') {
				e.needMsg = '';
				this.setState(key, e.dirty ? 'unsaved' : 'idle');
			}
			this.onEdit(key);
			this.act3PaintSide();
			this.act3PaintTabs(key);
			this.act3NeedRecheck(key);
		};

		App.prototype.act3PaintTabs = function (key) {
			var buttons = this.refs.a3tabButtons;
			if (!buttons) {
				return;
			}
			var d = this.act3Def(key);
			var item = this.items[key];
			var ui = this.act3UI(key);
			var v = this.editFor(key).values;
			var done = stepsDone(d.flow, v, item ? item.status : 'draft');
			buttons.forEach(function (b, i) {
				var mark = b.querySelector('.tq-a3__tab-mark');
				if (mark) {
					mark.textContent = done[i] ? '✓' : (i + 1) + ' ·';
				}
			});
		};

		/** Buttons that choose one option (aria-pressed). Updates in place: focus stays. */
		App.prototype.act3Choices = function (key, field, options, get, set, labelId, extraClass) {
			var self = this;
			var group = el('div', { className: 'tq-a3__choice' + (extraClass ? ' ' + extraClass : ''), role: 'group', 'aria-labelledby': labelId });
			var buttons = [];
			options.forEach(function (o) {
				var b = el('button', { type: 'button', className: 'tq-a3__opt', 'aria-pressed': get() === o.id ? 'true' : 'false', 'data-id': o.id, onclick: function () {
					set(o.id);
					buttons.forEach(function (x) {
						x.setAttribute('aria-pressed', x.getAttribute('data-id') === o.id ? 'true' : 'false');
					});
					self.act3Changed(key);
				} }, o.label);
				buttons.push(b);
				group.appendChild(b);
			});
			this.act3Field(field, buttons[0]);
			return group;
		};

		App.prototype.act3Select = function (key, field, labelText, options, get, set) {
			var self = this;
			var t = this.t;
			var id = 'tq-a3-' + key + '-' + field.replace(/\./g, '-');
			var select = el('select', { id: id, className: 'tq-a3__select' }, [el('option', { value: '', text: txt(t, 'choose', 'Choose…') })].concat(options.map(function (o) {
				return el('option', { value: o.id, text: o.label });
			})));
			select.value = get() || '';
			select.addEventListener('change', function () {
				set(select.value);
				self.act3Changed(key);
			});
			this.act3Field(field, select);
			return el('div', { className: 'tq-a3__field' }, [el('label', { className: 'tq-a3__label', 'for': id, text: labelText }), select]);
		};

		App.prototype.act3Text = function (key, field, labelText, get, set) {
			var self = this;
			var t = this.t;
			var id = 'tq-a3-' + key + '-' + field.replace(/\./g, '-');
			var area = el('textarea', { id: id, className: 'tq-a3__text', rows: '4', maxlength: String(MAX_TEXT), placeholder: txt(t, 'placeholder', 'Write in your own words…') });
			area.value = get() || '';
			area.addEventListener('input', function () {
				set(area.value);
				self.act3Changed(key);
			});
			this.act3Field(field, area);
			return el('div', { className: 'tq-a3__field' }, [el('label', { className: 'tq-a3__label', 'for': id, text: labelText }), area]);
		};

		/** The program panel: connected blue blocks in execution order (read-only). */
		App.prototype.act3Code = function (key, step) {
			var t = this.t;
			var d = this.act3Def(key);
			var prog = d.program || {};
			return el('div', { className: 'tq-a3__code' }, [
				el('h3', { className: 'tq-a3__h3', text: txt(t, 'yourProgram', 'Your program') }),
				el('small', { text: txt(t, 'startNorth', 'Start facing north ↑') }),
				this.act3Stack(prog.blocks || [], ''),
				el('small', { className: 'tq-a3__code-note', text: step === 0 ? prog.predict_note : txt(t, 'testRun', prog.test_note) })
			]);
		};

		/** The official VEX activity (secondary; the launch button is in the launch panel). */
		App.prototype.act3VexLinks = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			return el('p', { className: 'tq-a3__links' }, [
				this.externalLink(d.vex_link, txt(t, 'official', 'Official VEX activity'), 'tq-a3__btn')
			]);
		};


		App.prototype.act3PredictionText = function (key) {
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var parts = [];
			if (d.flow === 'grid' && v.point) {
				var xy = v.point.split(',').map(Number);
				var g = gridOf(d);
				parts.push(coordText(xy[0] * g.square, xy[1] * g.square, this.t) || txt(this.t, 'atStart', 'At START'));
			}
			var pred = d.flow === 'grid' ? label(labels.dirs, v.pred) : label(d.predict && d.predict.options, v.pred);
			if (pred) {
				parts.push(pred);
			}
			return parts.length ? parts.join(' · ') : '—';
		};

		App.prototype.act3Head = function (eyebrow, heading, intro) {
			return [
				el('p', { className: 'tq-a3__eyebrow', text: eyebrow }),
				el('h2', { className: 'tq-a3__h2', tabindex: '-1', text: heading }),
				intro ? el('p', { className: 'tq-a3__intro', text: intro }) : null
			];
		};

		/* ---- Steps: drive and grid (Activities 1 and 3) ---- */

		App.prototype.act3Predict = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var right = el('div', { className: 'tq-a3__answers' }, [
				el('p', { className: 'tq-a3__side-label', text: txt(t, 'whatThink', 'What do you think will happen?') }),
				el('h2', { className: 'tq-a3__h2', tabindex: '-1', text: d.predict.prompt })
			]);
			var faceId = 'tq-a3-' + key + '-predq';
			if (d.flow === 'grid') {
				right.appendChild(el('p', { text: d.predict.grid_step }));
				right.appendChild(this.act3Grid(key));
				right.appendChild(el('b', { id: faceId, className: 'tq-a3__q', text: d.predict.face_step }));
				right.appendChild(this.act3Choices(key, 'pred', labels.dirs || [], function () {
					return v.pred;
				}, function (id) {
					v.pred = id;
				}, faceId));
			} else {
				right.appendChild(el('span', { id: faceId, className: 'tq-work__sr', text: d.predict.prompt }));
				right.appendChild(this.act3Choices(key, 'pred', d.predict.options || [], function () {
					return v.pred;
				}, function (id) {
					v.pred = id;
				}, faceId));
			}
			right.appendChild(this.act3Text(key, 'reason', txt(t, 'reason', 'Why do you think so?'), function () {
				return v.reason;
			}, function (s) {
				v.reason = s;
			}));
			return el('div', null, [
				el('p', { className: 'tq-a3__eyebrow', text: txt(t, 'q1', 'Question 1 · Predict') }),
				this.act3PredictLaunch(),
				el('div', { className: 'tq-a3__split' }, [this.act3Code(key, 0), right])
			]);
		};


		/** Activity 3 grid: one tab stop, arrow keys move, Enter or Space chooses. */
		App.prototype.act3Grid = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var g = gridOf(d);
			var v = this.editFor(key).values;
			var cols = g.xMax - g.xMin + 1;
			var readout = el('p', { className: 'tq-a3__readout', 'aria-live': 'polite' });
			var grid = el('div', { className: 'tq-a3__grid', role: 'group', 'aria-label': txt(t, 'gridLabel', 'Grid: choose the square where you think the robot will stop'), style: 'grid-template-columns:repeat(' + cols + ',minmax(0,1fr))' });
			var cells = [];
			function where(k) {
				var xy = k.split(',').map(Number);
				return coordText(xy[0] * g.square, xy[1] * g.square, t) || txt(t, 'atStart', 'At START');
			}
			function paint() {
				var active = v.point || '0,0';
				cells.forEach(function (c) {
					var k = c.getAttribute('data-k');
					var on = v.point === k;
					c.setAttribute('aria-pressed', on ? 'true' : 'false');
					c.className = 'tq-a3__cell' + (on ? ' tq-a3__cell--pick' : '') + (k === '0,0' ? ' tq-a3__cell--start' : '');
					c.textContent = on ? '●' : (k === '0,0' ? txt(t, 'startShort', 'Start') : '');
					c.setAttribute('tabindex', k === active ? '0' : '-1');
				});
				readout.textContent = v.point ? where(v.point) : txt(t, 'noPoint', 'No square chosen yet');
			}
			for (var y = g.yMax; y >= g.yMin; y--) {
				for (var x = g.xMin; x <= g.xMax; x++) {
					(function (k) {
						var c = el('button', { type: 'button', className: 'tq-a3__cell', 'data-k': k, 'aria-label': where(k), onclick: function () {
							v.point = k;
							paint();
							self.act3Changed(key);
						} });
						cells.push(c);
						grid.appendChild(c);
					}(x + ',' + y));
				}
			}
			grid.addEventListener('keydown', function (event) {
				var index = cells.indexOf(document.activeElement);
				if (index < 0) {
					return;
				}
				var move = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: cols, ArrowUp: -cols }[event.key];
				if (!move) {
					return;
				}
				var next = index + move;
				if (next < 0 || next >= cells.length || (Math.abs(move) === 1 && Math.floor(next / cols) !== Math.floor(index / cols))) {
					event.preventDefault();
					return;
				}
				event.preventDefault();
				cells[index].setAttribute('tabindex', '-1');
				cells[next].setAttribute('tabindex', '0');
				cells[next].focus();
			});
			paint();
			this.act3Field('point', cells.filter(function (c) {
				return c.getAttribute('tabindex') === '0';
			})[0] || cells[0]);
			return el('div', { className: 'tq-a3__gridwrap' }, [grid, el('small', { text: d.predict.grid_note }), readout]);
		};

		App.prototype.act3Test = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var ranId = 'tq-a3-' + key + '-ran';
			var ran = el('input', { type: 'checkbox', id: ranId, className: 'tq-a3__check' });
			ran.checked = v.ran === true;
			ran.addEventListener('change', function () {
				v.ran = ran.checked;
				self.act3Changed(key);
			});
			var left = el('div', null, [
				this.act3Code(key, 1),
				el('div', { className: 'tq-a3__box' }, [el('b', { text: txt(t, 'myPrediction', 'My prediction') }), el('br'), this.act3PredictionText(key)]),
				this.act3VexLinks(key)
			]);
			var right = el('div', { className: 'tq-a3__answers' }, [
				el('label', { className: 'tq-a3__tick', 'for': ranId }, [this.act3Field('ran', ran), ' ', d.test.ran]),
				el('h3', { className: 'tq-a3__h3 tq-a3__saw', text: txt(t, 'sawTitle', 'What did you see in VEXcode VR?') }),
				this.act3Select(key, 'where', d.test.where_label, d.test.where || [], function () {
					return v.where;
				}, function (s) {
					v.where = s;
				}),
				this.act3Select(key, 'face', d.test.face_label, labels.dirs || [], function () {
					return v.face;
				}, function (s) {
					v.face = s;
				}),
				this.act3Select(key, 'match', d.test.match_label, d.test.match || [], function () {
					return v.match;
				}, function (s) {
					v.match = s;
				}),
				this.act3Text(key, 'explain', d.test.why, function () {
					return v.explain;
				}, function (s) {
					v.explain = s;
				})
			]);
			return el('div', null, [this.act3LaunchPanel(txt(t, 'q2', 'Question 2 · Test my prediction')), el('div', { className: 'tq-a3__split' }, [left, right])]);
		};

		App.prototype.act3Apply = function (key, read) {
			var t = this.t;
			var d = this.act3Def(key);
			var item = this.items[key];
			var parts = [this.act3LaunchPanel(txt(t, 'q3', 'Question 3 · Check my understanding')), el('p', { className: 'tq-a3__guide', text: txt(t, 'checkGuide', 'Choose your answer first. Then try it in VEXcode VR.') })];
			if (d.flow === 'grid') {
				var map = el('div', { className: 'tq-a3__map', 'aria-live': 'polite' });
				this.refs.a3map = map;
				var labels = this.act3Labels();
				var right = el('div', { className: 'tq-a3__answers' }, [
					el('div', { className: 'tq-a3__code' }, [
						el('h3', { className: 'tq-a3__h3', text: d.apply.done }),
						this.act3Stack((d.program && d.program.blocks) || [], '')
					]),
					el('h3', { className: 'tq-a3__h3 tq-a3__h3--gap', text: d.apply.add_title }),
					el('small', { text: d.apply.hint }),
					this.act3Rows(key, read)
				]);
				void labels;
				parts.push(el('div', { className: 'tq-a3__split' }, [el('div', null, [
					el('h3', { className: 'tq-a3__h3', text: d.apply.title }),
					el('p', { text: d.apply.intro }),
					el('div', { className: 'tq-a3__box', text: d.apply.box }),
					map
				]), right]));
				this.act3PaintMap(key);
			} else {
				var result = el('div', { className: 'tq-a3__result', 'aria-live': 'polite' });
				this.refs.a3result = result;
				var self = this;
				var see = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'seeWhere', '▷ See where it stops'), onclick: function () {
					self.act3Preview(key);
				} });
				parts.push(el('div', { className: 'tq-a3__split' }, [
					el('div', null, [el('h3', { className: 'tq-a3__h3', text: d.apply.prompt }), el('div', { className: 'tq-a3__box', text: d.apply.note }), result]),
					el('div', { className: 'tq-a3__answers' }, [el('h3', { className: 'tq-a3__h3', text: d.apply.title }), this.act3Rows(key, read), see])
				]));
			}
			if (item && (item.status === 'submitted' || item.status === 'verified')) {
				parts.push(this.act3SentNote(key));
			}
			return el('div', null, parts);
		};

		/** Step 3 after submitting: the status, and Edit (submitted only) through the confirmation. */
		App.prototype.act3SentNote = function (key) {
			var self = this;
			var t = this.t;
			var item = this.items[key];
			var heading = el('strong', { tabindex: '-1', text: item.status === 'verified' ? t.verifiedTitle : txt(t, 'sentWait', 'Your activity is submitted. Waiting for teacher review.') });
			this.refs.banner = heading;
			var kids = [heading];
			if (item.status === 'submitted' && !this.preview && !this.stepDecided(item)) {
				var edit = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'editAnswers', 'Edit my answers') });
				edit.addEventListener('click', function () {
					self.confirmEdit(key, edit);
				});
				kids.push(el('br'));
				kids.push(edit);
			}
			// Outside the read-only fieldset (Edit must work): placed by act3Foot.
			this.refs.a3sentNote = el('div', { className: 'tq-a3__box tq-a3__box--sent', role: 'status' }, kids);
			return null;
		};

		/** The block rows of step 3. Add, remove and move re-draw the rows only. */
		App.prototype.act3Rows = function (key, read) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var max = d.apply.max_blocks || 1;
			var first = d.apply.first || 1;
			var many = max > 1;
			var holder = el('div', { className: 'tq-a3__rows' });
			if (!v.blocks.length && !read) {
				v.blocks.push({ op: '', v: null }); // An empty row to start with (not saved until used).
			}
			function draw(focus) {
				holder.textContent = '';
				v.blocks.forEach(function (b, i) {
					var n = first + i;
					var select = el('select', { className: 'tq-a3__select tq-a3__select--op', 'aria-label': fmt(txt(t, 'instruction', 'Instruction %s'), n) }, [el('option', { value: '', text: txt(t, 'chooseBlock', 'Choose block') })].concat((d.apply.ops || []).map(function (op) {
						return el('option', { value: op, text: opMeta(labels, op).label });
					})));
					select.value = b.op || '';
					var r = range(b.op);
					var input = el('input', { type: 'number', className: 'tq-a3__num', inputmode: 'numeric', step: '1', min: String(r.min), max: String(r.max), placeholder: '0', 'aria-label': fmt(txt(t, 'value', 'Value for instruction %s'), n) });
					input.value = b.v === null ? '' : String(b.v);
					var unit = el('b', { className: 'tq-a3__unit', text: b.op ? (isTurn(b.op) ? '°' : opMeta(labels, b.op).unit) : '' });
					var msg = el('small', { className: 'tq-a3__rowmsg', 'aria-live': 'polite' });
					var check = function () {
						var raw = String(input.value).trim();
						var num = /^\d+$/.test(raw) ? parseInt(raw, 10) : null;
						var rr = range(b.op);
						b.v = num !== null && num >= rr.min && num <= rr.max ? num : null;
						msg.textContent = raw !== '' && b.v === null ? fmt(txt(t, 'range', 'Use a whole number from %1$s to %2$s.'), rr.min, rr.max) : '';
						input.setAttribute('aria-invalid', msg.textContent ? 'true' : 'false');
					};
					select.addEventListener('change', function () {
						b.op = select.value;
						var rr = range(b.op);
						input.min = String(rr.min);
						input.max = String(rr.max);
						unit.textContent = b.op ? (isTurn(b.op) ? '°' : opMeta(labels, b.op).unit) : '';
						check();
						self.act3Changed(key);
						self.act3PaintMap(key);
					});
					input.addEventListener('input', function () {
						check();
						self.act3Changed(key);
						self.act3PaintMap(key);
					});
					var line = el('div', { className: 'tq-a3__line' }, [el('b', { className: 'tq-a3__n', text: n + '.' }), select, input, unit]);
					if (many && !read) {
						line.appendChild(el('button', { type: 'button', className: 'tq-a3__mini', 'aria-label': fmt(txt(t, 'moveUp', 'Move instruction %s up'), n), disabled: i === 0, text: '↑', onclick: function () {
							var moved = v.blocks.splice(i, 1)[0];
							v.blocks.splice(i - 1, 0, moved);
							self.act3Changed(key);
							draw({ index: i - 1, part: 'up' });
							self.act3PaintMap(key);
						} }));
						line.appendChild(el('button', { type: 'button', className: 'tq-a3__mini', 'aria-label': fmt(txt(t, 'removeRow', 'Remove instruction %s'), n), text: '×', onclick: function () {
							v.blocks.splice(i, 1);
							self.act3Changed(key);
							draw({ index: Math.min(i, v.blocks.length - 1), part: 'select' });
							self.act3PaintMap(key);
						} }));
					}
					holder.appendChild(el('div', { className: 'tq-a3__lineset' }, [line, msg]));
					self.act3Field('blocks.' + i + '.op', select);
					self.act3Field('blocks.' + i + '.v', input);
					if (i === 0) {
						self.act3Field('blocks', select);
					}
					if (focus && focus.index === i) {
						setTimeout(function () {
							var target = focus.part === 'up' && i > 0 ? line.querySelector('.tq-a3__mini') : select;
							(target || select).focus();
						}, 0);
					}
				});
				if (many && !read) {
					var add = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--add', text: txt(t, 'addBlock', '＋ Add block'), disabled: v.blocks.length >= max, onclick: function () {
						v.blocks.push({ op: '', v: null });
						self.act3Changed(key);
						draw({ index: v.blocks.length - 1, part: 'select' });
						self.act3PaintMap(key);
					} });
					holder.appendChild(add);
					if (!v.blocks.length) {
						self.act3Field('blocks', add);
						if (focus) {
							setTimeout(function () {
								add.focus();
							}, 0);
						}
					}
				}
			}
			draw(null);
			return holder;
		};

		/** Activity 1: route preview after "See where it stops". */
		App.prototype.act3Preview = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var out = this.refs.a3result;
			if (!out) {
				return;
			}
			out.textContent = '';
			var complete = v.blocks.length && v.blocks.every(function (b) {
				return b.op && validValue(b.op, b.v);
			});
			if (!complete) {
				out.appendChild(el('p', { className: 'tq-a3__soft', text: fmt(txt(t, 'previewNeed', 'Choose the block and type a whole number from %1$s to %2$s.'), DRIVE.min, DRIVE.max) }));
				return;
			}
			this.act3DrawRoute(out, d, v.blocks, { marker: true });
		};

		/** Route preview drawing (Activity 1), also used by the teacher's card. */
		App.prototype.act3DrawRoute = function (out, d, blocks, opts) {
			var t = this.t;
			var start = d.apply.start || { x: 0, y: 0, heading: 0 };
			var r = simulate(start, blocks);
			var all = [[0, 0]].concat(r.path);
			var m = Math.max(400, Math.max.apply(null, all.map(function (p) {
				return Math.max(Math.abs(p[0]), Math.abs(p[1]));
			})));
			var pts = r.path.map(function (p) {
				return [130 + p[0] * 103 / m, 130 - p[1] * 103 / m];
			});
			var svg = svgEl('svg', { viewBox: '0 0 260 260', 'class': 'tq-a3__route', 'aria-hidden': 'true', focusable: 'false' });
			svg.appendChild(svgEl('path', { d: 'M130 0V260M0 130H260', stroke: '#a3c6cc' }));
			var n = svgEl('text', { x: 140, y: 14, 'font-size': 12 });
			n.textContent = txt(t, 'northShort', 'N ↑');
			svg.appendChild(n);
			svg.appendChild(svgEl('circle', { cx: 130, cy: 130, r: 6, fill: '#0b8686' }));
			var s = svgEl('text', { x: 140, y: 148, 'font-size': 11 });
			s.textContent = txt(t, 'startShort', 'Start');
			svg.appendChild(s);
			svg.appendChild(svgEl('polyline', { points: pts.map(function (p) {
				return p.join(',');
			}).join(' '), fill: 'none', stroke: '#a33d91', 'stroke-width': 4, 'stroke-dasharray': '6 4' }));
			var last = pts[pts.length - 1];
			if (opts && opts.marker) {
				// 0.15.0: the robot marker replays the block (learner screen only; the teacher's card keeps the arrow).
				var bot = this.act3Marker(34);
				var ps = poses(start, blocks).map(function (q) {
					return [130 + q.x * 103 / m, 130 - q.y * 103 / m, q.a];
				});
				svg.appendChild(bot.node);
				bot.set(ps[0][0], ps[0][1], ps[0][2]);
				play(this.act3Anim(), ps.length - 1, 600, function (i, q) {
					var a = ps[i];
					var b = ps[i + 1];
					bot.set(a[0] + (b[0] - a[0]) * q, a[1] + (b[1] - a[1]) * q, a[2] + (b[2] - a[2]) * q);
				});
			} else {
				svg.appendChild(svgEl('path', { transform: 'translate(' + last[0] + ' ' + last[1] + ') rotate(' + r.d + ')', d: 'M0 -13L10 10L0 5L-10 10Z', fill: '#132241' }));
			}
			var where = coordText(r.x, r.y, t) || txt(t, 'atStart', 'At START');
			out.appendChild(el('div', { className: 'tq-a3__box' }, [
				el('b', { text: txt(t, 'routePreview', 'Route preview') }),
				svg,
				el('p', { text: where + ' · ' + fmt(txt(t, 'heading', 'Heading %s°'), r.d) }),
				el('small', { text: txt(t, 'routeFoot', 'Top view · Distances rounded to mm. Check the actual run in VR.') })
			]));
		};

		/** Activity 3: the live home map (trip out, trip home, checks). */
		App.prototype.act3PaintMap = function (key) {
			var map = this.refs.a3map;
			if (!map) {
				return;
			}
			this.act3DrawMap(map, this.act3Def(key), this.editFor(key).values.blocks, 'tq-a3-squares', { marker: true });
		};

		/** The home map drawing (Activity 3), also used by the teacher's card. */
		App.prototype.act3DrawMap = function (map, d, blocks, patternId, opts) {
			var t = this.t;
			var v = { blocks: blocks };
			var labels = this.act3Labels();
			var out = simulate({ x: 0, y: 0, heading: 0 }, (d.program && d.program.blocks) || []);
			var start = d.apply.start || { x: out.x, y: out.y, heading: out.d };
			var home = simulate(start, v.blocks);
			var path = out.path.concat(home.path.slice(1));
			var xs = path.map(function (p) {
				return p[0];
			});
			var ys = path.map(function (p) {
				return p[1];
			});
			var left = Math.min.apply(null, xs);
			var right = Math.max.apply(null, xs);
			var bottom = Math.min.apply(null, ys);
			var top = Math.max.apply(null, ys);
			var scale = Math.min(236 / Math.max(1, right - left), 180 / Math.max(1, top - bottom));
			var cx = 175 - scale * (right + left) / 2;
			var cy = 136 + scale * (top + bottom) / 2;
			function pt(p) {
				return [cx + scale * p[0], cy - scale * p[1]];
			}
			var outPts = out.path.map(pt);
			var homePts = [outPts[outPts.length - 1]].concat(home.path.slice(1).map(pt));
			var robot = homePts[homePts.length - 1];
			var atStart = home.x === 0 && home.y === 0;
			var north = home.d === 0;
			var dir = headingId(home.d);
			var head = label(labels.dirs, dir) || home.d + '°';
			var where = atStart ? txt(t, 'atStart', 'At START') : fmt(txt(t, 'ofStart', '%s of START'), coordText(home.x, home.y, t));
			var afterN = (d.apply.first || 4) - 1 + home.count;
			map.textContent = '';
			map.appendChild(el('div', { className: 'tq-a3__legend' }, [
				el('b', { className: 'tq-a3__legend-out', text: '━ ' + (d.apply.trip_out || '') }),
				el('b', { className: 'tq-a3__legend-home', text: '┅ ' + (d.apply.trip_home || '') })
			]));
			var svg = svgEl('svg', { viewBox: '0 0 350 282', 'class': 'tq-a3__mapsvg', role: 'img', 'aria-label': fmt(txt(t, 'mapLabel', 'After block %1$s, the robot is %2$s, facing %3$s'), afterN, where, head) });
			var gap = scale * 100 * Math.max(1, Math.ceil(26 / Math.max(0.01, scale * 100)));
			var defs = svgEl('defs', {});
			var pattern = svgEl('pattern', { id: patternId, width: gap, height: gap, x: cx, y: cy, patternUnits: 'userSpaceOnUse' });
			pattern.appendChild(svgEl('path', { d: 'M0 ' + gap + 'V0H' + gap, fill: 'none', stroke: '#d4e1ef' }));
			defs.appendChild(pattern);
			svg.appendChild(defs);
			svg.appendChild(svgEl('rect', { width: 350, height: 282, fill: 'url(#' + patternId + ')' }));
			var tn = svgEl('text', { x: 12, y: 21, fill: '#173554', 'font-weight': 700, 'font-size': 13 });
			tn.textContent = txt(t, 'northLong', '↑ North');
			svg.appendChild(tn);
			var ts = svgEl('text', { x: cx, y: cy + 34, 'text-anchor': 'middle', fill: '#173554', 'font-weight': 700, 'font-size': 13 });
			ts.textContent = txt(t, 'startCaps', 'START');
			svg.appendChild(ts);
			var end = outPts[outPts.length - 1];
			var tb = svgEl('text', { x: end[0], y: end[1] - 22, 'text-anchor': 'middle', fill: '#173554', 'font-weight': 700, 'font-size': 13 });
			tb.textContent = fmt(txt(t, 'blockN', 'Block %s'), (d.program && d.program.blocks || []).length);
			svg.appendChild(tb);
			var line = function (pts) {
				return pts.map(function (p) {
					return p.join(',');
				}).join(' ');
			};
			svg.appendChild(svgEl('polyline', { points: line(outPts), fill: 'none', stroke: '#256bc3', 'stroke-width': 9, 'stroke-linejoin': 'round' }));
			svg.appendChild(svgEl('circle', { cx: end[0], cy: end[1], r: 7, fill: '#256bc3' }));
			svg.appendChild(svgEl('circle', { cx: cx, cy: cy, r: 11, fill: '#fff', stroke: '#00837b', 'stroke-width': 4 }));
			svg.appendChild(svgEl('polyline', { points: line(homePts), fill: 'none', stroke: '#fff', 'stroke-width': 5 }));
			svg.appendChild(svgEl('polyline', { points: line(homePts), fill: 'none', stroke: '#b42877', 'stroke-width': 4, 'stroke-dasharray': '9 4' }));
			if (opts && opts.marker) {
				// 0.15.0: from the end of block 3, replay the learner's complete blocks; a new change cancels the old motion.
				var bot = this.act3Marker(Math.max(30, Math.min(44, scale * 120)));
				var ps = poses(start, v.blocks).map(function (q) {
					return [cx + scale * q.x, cy - scale * q.y, q.a];
				});
				svg.appendChild(bot.node);
				bot.set(ps[0][0], ps[0][1], ps[0][2]);
				play(this.act3Anim(), ps.length - 1, 450, function (i, q) {
					var a = ps[i];
					var b = ps[i + 1];
					bot.set(a[0] + (b[0] - a[0]) * q, a[1] + (b[1] - a[1]) * q, a[2] + (b[2] - a[2]) * q);
				});
			} else {
				var g = svgEl('g', { transform: 'translate(' + robot[0] + ' ' + robot[1] + ') rotate(' + home.d + ')' });
				g.appendChild(svgEl('circle', { r: 16, fill: '#132241', stroke: '#fff', 'stroke-width': 2 }));
				g.appendChild(svgEl('path', { d: 'M0 -12L9 9L0 5L-9 9Z', fill: '#08e1dd' }));
				svg.appendChild(g);
			}
			map.appendChild(svg);
			map.appendChild(el('p', { className: 'tq-a3__readout' }, [el('b', { text: fmt(txt(t, 'afterBlock', 'After block %s'), afterN) }), ' · ' + fmt(txt(t, 'facing', 'Facing %s'), head), el('br'), where]));
			if (home.count) {
				map.appendChild(el('p', { className: 'tq-a3__checks' }, [
					el('span', { text: (atStart ? '✓ ' : '○ ') + (atStart ? d.apply.at_start : d.apply.get_start) }),
					el('span', { text: (north ? '✓ ' : '○ ') + (north ? d.apply.facing_n : d.apply.face_n) })
				]));
			}
			if (home.count < v.blocks.length) {
				map.appendChild(el('small', { text: fmt(txt(t, 'finishBlock', 'Finish block %s to see the next move.'), (d.apply.first || 4) + home.count) }));
			} else if (home.count && atStart && north) {
				map.appendChild(el('strong', { className: 'tq-a3__home', text: d.apply.home }));
			}
		};

		/** A read-only grid with the learner's square (teacher's card). */
		App.prototype.act3MiniGrid = function (d, point) {
			var t = this.t;
			var g = gridOf(d);
			var cols = g.xMax - g.xMin + 1;
			var where = '';
			if (point) {
				var xy = point.split(',').map(Number);
				where = coordText(xy[0] * g.square, xy[1] * g.square, t) || txt(t, 'atStart', 'At START');
			}
			var grid = el('div', { className: 'tq-a3__grid tq-a3__grid--mini', role: 'img', 'aria-label': where || txt(t, 'noPoint', 'No square chosen yet'), style: 'grid-template-columns:repeat(' + cols + ',minmax(0,1fr))' });
			for (var y = g.yMax; y >= g.yMin; y--) {
				for (var x = g.xMin; x <= g.xMax; x++) {
					var k = x + ',' + y;
					grid.appendChild(el('span', { className: 'tq-a3__cell' + (k === point ? ' tq-a3__cell--pick' : '') + (k === '0,0' ? ' tq-a3__cell--start' : ''), 'aria-hidden': 'true', text: k === point ? '●' : (k === '0,0' ? txt(t, 'startShort', 'Start') : '') }));
				}
			}
			return el('div', { className: 'tq-a3__gridwrap' }, [grid, el('p', { className: 'tq-a3__readout', text: where || txt(t, 'noPoint', 'No square chosen yet') })]);
		};

		App.prototype.act3BlockText = function (d, b) {
			if (!b.op) {
				return '—';
			}
			var labels = this.act3Labels();
			return opMeta(labels, b.op).label + ' ' + (b.v === null ? '—' : b.v + (isTurn(b.op) ? '°' : ' ' + opMeta(labels, b.op).unit));
		};

		App.prototype.act3Label = function (list, id) {
			return label(list, id);
		};

		/* ---- Steps: turns (Activity 2) ---- */

		/** Saved predictions that are read-only (an observation is saved; no change asked for on Predict). */
		App.prototype.act3TurnLocks = function (key) {
			var item = this.items[key];
			if (!item || this.preview) {
				return turnLocks(null, true);
			}
			var steps = item.steps || null;
			var open = item.status === 'revision' && (!steps || !steps.predict || steps.predict.state === 'revise');
			return turnLocks(item.draft, open);
		};

		App.prototype.act3TurnPredict = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var i = Math.max(0, Math.min(TRIALS - 1, ui.page || 0));
			var trial = d.trials[i];
			var qId = 'tq-a3-' + key + '-turnq';
			var locks = this.act3TurnLocks(key);
			var stored = (this.items[key] && this.items[key].draft) || {};
			var right = el('div', { className: 'tq-a3__answers' }, [
				el('p', { className: 'tq-a3__side-label', text: txt(t, 'whatThink', 'What do you think will happen?') }),
				el('h2', { className: 'tq-a3__h2', tabindex: '-1', text: fmt(d.predict.heading, i + 1) }),
				el('h3', { className: 'tq-a3__h3', id: qId, text: fmt(d.predict.question, trial.turn) })
			]);
			if (locks.p[i]) {
				v.p[i] = stored.p[i];
				right.appendChild(el('p', { className: 'tq-a3__kept' }, [el('b', { text: label(labels.dirs, v.p[i]) || '—' })]));
			} else {
				right.appendChild(this.act3Choices(key, 'p.' + i, labels.dirs || [], function () {
					return v.p[i];
				}, function (id) {
					v.p[i] = id;
					self.act3PaintAdvance(key);
				}, qId));
			}
			if (locks.why[i]) {
				v.why[i] = stored.why[i];
				right.appendChild(el('div', { className: 'tq-a3__field' }, [el('b', { className: 'tq-a3__label', text: txt(t, 'reason', 'Why do you think so?') }), el('p', { className: 'tq-a3__kept', text: v.why[i] })]));
			} else {
				right.appendChild(this.act3Text(key, 'why.' + i, txt(t, 'reason', 'Why do you think so?'), function () {
					return v.why[i];
				}, function (s) {
					v.why[i] = s;
					self.act3PaintAdvance(key);
				}));
			}
			if (locks.p[i] || locks.why[i]) {
				right.appendChild(el('p', { className: 'tq-a3__soft', role: 'note', text: txt(t, 'kept', 'Your first prediction is kept so you can compare.') }));
			}
			return el('div', null, [
				el('p', { className: 'tq-a3__eyebrow', text: txt(t, 'q1', 'Question 1 · Predict') }),
				this.act3PredictLaunch(),
				el('p', { className: 'tq-a3__intro', text: d.predict.intro }),
				el('div', { className: 'tq-a3__split' }, [
					el('div', { className: 'tq-a3__code' }, [
						el('h3', { className: 'tq-a3__h3', text: txt(t, 'yourProgram', 'Your program') }),
						el('small', { text: d.test.start }),
						this.act3Stack([{ op: trial.op, v: trial.v }], ''),
						el('small', { className: 'tq-a3__code-note', text: d.predict.think })
					]),
					right
				])
			]);
		};

		/** Activity 2: the count follows the answers; the button is never disabled (0.15.0). */
		App.prototype.act3PaintAdvance = function (key) {
			var refs = this.refs;
			if (!refs.a3advance) {
				return;
			}
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var v = this.editFor(key).values;
			var i = ui.page || 0;
			refs.a3advance.disabled = false;
			refs.a3advance.textContent = i < TRIALS - 1 ? d.predict.next : d.predict.go;
			if (refs.a3count) {
				var n = 0;
				for (var j = 0; j < TRIALS; j++) {
					n += v.p[j] && !isBlank(v.why[j]) ? 1 : 0;
				}
				refs.a3count.textContent = fmt(d.predict.count, n);
			}
		};

		/** The automatic match table (learner's Compare and the teacher's review). */
		App.prototype.act3MatchTable = function (d, v, opts) {
			var self = this;
			var t = this.t;
			var o = opts || {};
			var labels = this.act3Labels();
			var r = turnResults(v.p, v.t);
			var rows = (d.trials || []).map(function (trial, j) {
				var st = r.status[j];
				var text = { matched: txt(t, 'mMatched', '✓ Matched'), not_matched: txt(t, 'mNot', '≠ Not matched'), waiting: txt(t, 'mWait', '○ Waiting') }[st];
				return el('div', { className: 'tq-a3m__row', role: 'row' }, [
					el('div', { className: 'tq-a3m__head', role: 'rowheader' }, [
						el('b', { text: fmt(txt(t, 'mHead', 'Test %1$s · %2$s'), j + 1, trial.label) }),
						el('span', { className: 'tq-a3m__status tq-a3m__status--' + st, text: text })
					]),
					el('div', { className: 'tq-a3m__cell tq-a3m__cell--pred', role: 'cell' }, [el('small', { text: txt(t, 'mPred', 'My prediction') }), el('b', { text: label(labels.dirs, direction(v.p[j])) || '—' })]),
					el('div', { className: 'tq-a3m__cell tq-a3m__cell--saw', role: 'cell' }, [el('small', { text: txt(t, 'mSaw', 'What I saw') }), el('b', { text: label(labels.dirs, direction(v.t[j])) || '—' })]),
					o.view ? el('div', { className: 'tq-a3m__cell', role: 'cell' }, el('button', { type: 'button', className: 'tq-a3__link', text: fmt(d.test.view, j + 1), onclick: function () {
						o.view(j);
					} })) : null
				]);
			});
			var count = r.recorded < TRIALS ? fmt(txt(t, 'mRecorded', '%1$s of 3 tests recorded · %2$s matched'), r.recorded, r.matched) : (o.teacher ? fmt(txt(t, 'mDoneT', '%s of 3 predictions matched what the learner saw.'), r.matched) : fmt(txt(t, 'mDone', '%s of 3 predictions matched what you saw.'), r.matched));
			void self;
			return el('div', { className: 'tq-a3m' }, [
				el('div', { className: 'tq-a3m__table', role: 'table', 'aria-label': txt(t, 'mCaption', 'Your predictions and what you saw') }, rows),
				el('p', { className: 'tq-a3m__count', role: o.teacher ? null : 'status', 'aria-live': o.teacher ? null : 'polite', text: count })
			]);
		};

		App.prototype.act3TurnTest = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var item = this.items[key];
			var sent = item && (item.status === 'submitted' || item.status === 'verified');
			var i = sent ? 3 : Math.max(0, Math.min(3, ui.trial || 0));
			if (i === 3) {
				return el('div', null, this.act3Head(txt(t, 'q2', 'Question 2 · Test my prediction'), d.test.compare_title, d.test.compare_intro).concat([
					this.act3MatchTable(d, v, { view: sent ? null : function (j) {
						ui.trial = j;
						self.act3Fill(key);
						self.act3FocusStep();
						self.act3Placed();
					} }),
					this.act3Text(key, 'explain', d.test.why, function () {
						return v.explain;
					}, function (s) {
						v.explain = s;
					})
				]));
			}
			var trial = d.trials[i];
			var qId = 'tq-a3-' + key + '-faceq';
			return el('div', null, [
				this.act3LaunchPanel(txt(t, 'q2', 'Question 2 · Test my prediction')),
				el('div', { className: 'tq-a3__split' }, [
					el('div', null, [
						el('div', { className: 'tq-a3__code' }, [
							el('p', { className: 'tq-a3__eyebrow', text: fmt(txt(t, 'testOf', 'Test %s of 3'), i + 1) }),
							el('h3', { className: 'tq-a3__h3', text: txt(t, 'yourProgram', 'Your program') }),
							el('small', { text: d.test.start }),
							this.act3Stack([{ op: trial.op, v: trial.v }], ''),
							el('small', { className: 'tq-a3__code-note', text: txt(t, 'testRunTurn', '') + ' ' + d.test.reset })
						]),
						el('div', { className: 'tq-a3__box' }, [txt(t, 'myPrediction', 'My prediction') + ' · ', el('b', { text: label(labels.dirs, v.p[i]) || '—' })]),
						this.act3VexLinks(key)
					]),
					el('div', { className: 'tq-a3__answers' }, [
						el('h3', { className: 'tq-a3__h3 tq-a3__saw', text: txt(t, 'sawTitle', 'What did you see in VEXcode VR?') }),
						el('p', { className: 'tq-a3__q', id: qId, text: d.test.face }),
						this.act3Choices(key, 't.' + i, labels.dirs || [], function () {
							return v.t[i];
						}, function (id) {
							v.t[i] = id;
						}, qId)
					])
				])
			]);
		};

		App.prototype.act3TurnApply = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var item = this.items[key];
			var a = d.apply;
			var qId = 'tq-a3-' + key + '-pickq';
			var left = el('div', null, [
				el('h3', { className: 'tq-a3__h3', text: a.title }),
				el('p', { text: a.intro }),
				el('div', { className: 'tq-a3__turnpair' }, [
					el('div', null, [el('span', { text: a.start }), this.act3Still(a.from, 64), el('strong', { text: label(labels.dirs, a.from) })]),
					el('b', { className: 'tq-a3__turnpair-one', text: a.one }),
					el('div', null, [el('span', { text: a.finish }), this.act3Still(a.to, 64), el('strong', { text: label(labels.dirs, a.to) })])
				])
			]);
			var right = el('div', { className: 'tq-a3__answers' }, [
				el('h3', { className: 'tq-a3__h3', id: qId, text: a.question }),
				this.act3Choices(key, 'pick', a.choices || [], function () {
					return v.pick;
				}, function (id) {
					v.pick = id;
				}, qId)
			]);
			if (item && (item.status === 'submitted' || item.status === 'verified')) {
				this.act3SentNote(key);
			}
			return el('div', null, [
				this.act3LaunchPanel(txt(t, 'q3', 'Question 3 · Check my understanding')),
				el('p', { className: 'tq-a3__guide', text: txt(t, 'checkGuide', 'Choose your answer first. Then try it in VEXcode VR.') }),
				el('div', { className: 'tq-a3__split' }, [left, right])
			]);
		};

		/* ---- Evidence (optional): the item's file, in a "Evidence · Optional" box ---- */

		App.prototype.act3Evidence = function (key) {
			var t = this.t;
			var item = this.items[key];
			var box = this.fileBox(key, { head: ' ', icon: '', intro: txt(t, 'evidenceIntro', 'Add a screenshot of your robot on the playground. Show where it stopped.') });
			if (!box) {
				return null;
			}
			return el('details', { className: 'tq-a3__proof', open: !!(item && item.file) || !!this.editFor(key).fileBusy }, [
				el('summary', { text: txt(t, 'evidenceSummary', 'Evidence · Optional') }),
				box,
				el('small', { text: txt(t, 'evidenceTypes', 'PNG, JPG or WebP screenshot, or your VEXcode VR project. Up to 5 MB.') })
			]);
		};

		/* ---- Card footer: Back / next, status line, Submit ---- */

		App.prototype.act3Foot = function (key) {
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var item = this.items[key];
			var sent = item && (item.status === 'submitted' || item.status === 'verified');
			var row = el('div', { className: 'tq-a3__foot-row' });
			var back = null;
			var primary = null;
			var turns = d.flow === 'turns';
			this.refs.a3advance = null;
			this.refs.a3count = null;

			if (ui.step === 0 && turns && !sent) {
				var i = ui.page || 0;
				if (i > 0) {
					back = el('button', { type: 'button', className: 'tq-a3__btn', text: d.predict.previous, onclick: function () {
						self.act3Go(key, 0, { page: i - 1 });
					} });
				}
				primary = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', onclick: function () {
					var v = self.editFor(key).values;
					var miss = self.act3ReadOnly(key) ? [] : nextMissing(v, i, i === TRIALS - 1);
					if (miss.length) {
						self.act3NeedStart(key, miss, 'next', { page: i, toTest: i === TRIALS - 1 }); // 0.15.0
						return;
					}
					self.editFor(key).need = null;
					if (i < TRIALS - 1) {
						self.act3Go(key, 0, { page: i + 1 });
					} else {
						self.act3Go(key, 1, { trial: 0 });
					}
				} });
				this.refs.a3advance = primary;
				this.refs.a3count = el('small', { className: 'tq-a3__count' });
			} else if (ui.step === 0) {
				primary = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: txt(t, 'testMy', 'Test my prediction →'), onclick: function () {
					self.act3Go(key, 1, { trial: 0 });
				} });
			} else if (ui.step === 1 && turns && !sent && (ui.trial || 0) < 3) {
				var tr = ui.trial || 0;
				back = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'back', '← Back'), onclick: function () {
					if (tr) {
						self.act3Go(key, 1, { trial: tr - 1 });
					} else {
						self.act3Go(key, 0, { page: TRIALS - 1 });
					}
				} });
				primary = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: tr === TRIALS - 1 ? d.test.compare + ' →' : fmt(d.test.next_test, tr + 2) + ' →', onclick: function () {
					self.act3Go(key, 1, { trial: tr + 1 });
				} });
			} else if (ui.step === 1) {
				back = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'backPredict', '← Predict'), onclick: function () {
					self.act3Go(key, 0, { page: 0 });
				} });
				primary = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: txt(t, 'checkMy', 'Check my understanding →'), onclick: function () {
					self.act3Go(key, 2);
				} });
			} else {
				back = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'backTest', '← Test my prediction'), onclick: function () {
					self.act3Go(key, 1, { trial: turns ? 3 : 0 });
				} });
				if (!sent) {
					var canSubmit = !this.preview && item && this.isEditable(item);
					primary = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: txt(t, 'submitAct', 'Submit activity →'), disabled: !canSubmit || !!this.busy, onclick: function () {
						self.submit(key);
					} });
					if (!canSubmit) {
						primary.setAttribute('data-tq-keep-disabled', '1');
					}
					this.refs.submitBtn = primary;
				} else {
					var index = KEYS.indexOf(key);
					var nextKey = KEYS[index + 1];
					if (nextKey && this.activity(nextKey)) {
						primary = el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go', text: txt(t, 'nextAct', 'Next activity →'), onclick: function () {
							self.goTo(nextKey);
						} });
					}
				}
			}
			if (back) {
				row.appendChild(back);
			}
			if (primary) {
				primary.className += ' tq-a3__end';
				row.appendChild(primary);
			}
			var parts = [];
			if (this.refs.a3sentNote) {
				parts.push(this.refs.a3sentNote);
				this.refs.a3sentNote = null;
			}
			parts.push(row);
			if (this.refs.a3count) {
				parts.push(this.refs.a3count);
			}
			// Save status (the same states as the version 2 save bar), and the submit messages.
			var status = el('p', { className: 'tq-a3__status', role: 'status', 'aria-live': 'polite' });
			var message = el('p', { className: 'tq-work__message tq-a3__message', 'aria-live': 'polite' });
			var retry = el('button', { type: 'button', className: 'tq-a3__btn', text: t.tryAgain, hidden: true, onclick: function () {
				self.tryAgain(key);
			} });
			if (!this.preview && item) {
				this.refs.status = status;
				this.refs.message = message;
				this.refs.retry = retry;
				parts.push(el('div', { className: 'tq-a3__save' }, [status, retry]));
				parts.push(message);
			} else if (this.preview && ui.step === 2) {
				parts.push(el('p', { className: 'tq-a3__soft', text: txt(t, 'previewSubmit', 'Preview: nothing is saved and Submit is turned off.') }));
			}
			var foot = el('div', { className: 'tq-a3__foot' }, parts);
			if (this.refs.a3advance) {
				var s = this;
				setTimeout(function () {
					s.act3PaintAdvance(key);
				}, 0);
				this.act3PaintAdvance(key);
			}
			return foot;
		};

		/* ---- Missing work (0.15.0): one notice for the browser check and a 422 from the server ---- */

		/** The instruction for a missing field (uses the real prompt; never says an answer is wrong). */
		App.prototype.act3NeedText = function (key, field) {
			var t = this.t;
			var need = txt(t, 'needN', {});
			var d = this.act3Def(key);
			var m = /^(p|why|t)\.(\d)$/.exec(field);
			if (m) {
				return fmt(need[m[1]] || '', parseInt(m[2], 10) + 1);
			}
			m = /^blocks\.(\d+)\.(op|v)$/.exec(field);
			if (m) {
				var n = (d.apply.first || 1) + parseInt(m[1], 10);
				return fmt(m[2] === 'op' ? need.blockOp : need.blockV, n);
			}
			if (field === 'pred') {
				return d.flow === 'grid' ? need.predFace : need.pred;
			}
			if (field === 'ran') {
				return fmt(need.ran || '%s', (d.test && d.test.ran) || '');
			}
			if (field === 'explain') {
				return fmt(need.explain || '%s', (d.test && d.test.why) || '');
			}
			return need[field] || t.needAnswers || '';
		};

		/** Where a missing field is (step, test or prediction) and the label of its button. */
		App.prototype.act3NeedPlace = function (key, field) {
			var t = this.t;
			var d = this.act3Def(key);
			var steps = txt(t, 'steps', ['Predict', 'Test my prediction', 'Check my understanding']);
			var place = stepOf(d.flow, field);
			var m = /^(p|why|t)\.(\d)$/.exec(field);
			var where = steps[place.step] || '';
			var button;
			if (m && m[1] === 't') {
				where += ' · ' + fmt(txt(t, 'testN', 'Test %s'), parseInt(m[2], 10) + 1);
				button = fmt(txt(t, 'goTest', 'Go to Test %s'), parseInt(m[2], 10) + 1);
			} else if (m) {
				where += ' · ' + fmt(d.predict.heading || '%s', parseInt(m[2], 10) + 1);
				button = m[1] === 'why' ? txt(t, 'writeMine', 'Write my explanation') : fmt(txt(t, 'goPrediction', 'Go to prediction %s'), parseInt(m[2], 10) + 1);
			} else if (field === 'ran') {
				button = txt(t, 'goBox', 'Go to the checkbox');
			} else if (field === 'reason' || field === 'explain') {
				button = txt(t, 'writeMine', 'Write my explanation');
			} else {
				button = [txt(t, 'goPredict', 'Go to Predict'), txt(t, 'goTestStep', 'Go to Test my prediction'), txt(t, 'goCheck', 'Go to Check my understanding')][place.step];
			}
			return { where: where, text: this.act3NeedText(key, field), button: button, place: place };
		};

		/** The fields still missing for the open notice, in learning order. */
		App.prototype.act3NeedNow = function (key) {
			var e = this.editFor(key);
			var d = this.act3Def(key);
			if (!e.need) {
				return [];
			}
			if (e.need.mode === 'next') {
				return nextMissing(e.values, e.need.page, e.need.toTest);
			}
			var now = missing(d.flow, e.values, d);
			// A 422 may name a field the browser check does not know: it stays until the next change.
			(e.need.extra || []).forEach(function (f) {
				if (now.indexOf(f) < 0) {
					now.push(f);
				}
			});
			return now;
		};

		/** Opens the notice (mode 'submit' or 'next') for these fields, in view, heading focused. */
		App.prototype.act3NeedStart = function (key, fields, mode, extra) {
			var e = this.editFor(key);
			var ui = this.act3UI(key);
			var x = extra || {};
			e.need = { mode: mode, open: true, target: null, page: x.page || 0, toTest: !!x.toTest, extra: x.extra || [], origin: { step: ui.step, page: ui.page, trial: ui.trial } };
			e.need.list = fields.length ? fields.slice() : this.act3NeedNow(key);
			if (e.state === 'needAnswers') {
				this.setState(key, e.dirty ? 'unsaved' : 'idle');
			}
			this.act3PaintNotice(key, true);
		};

		/** Draws (or redraws in place) the notice at the top of the step card. */
		App.prototype.act3PaintNotice = function (key, focus) {
			var card = this.refs.a3card;
			var e = this.editFor(key);
			if (!card) {
				return;
			}
			var old = card.querySelector('.tq-a3n');
			if (!e.need) {
				if (old) {
					old.parentNode.removeChild(old);
				}
				return;
			}
			var box = this.act3NoticeEl(key);
			if (old) {
				card.replaceChild(box, old);
			} else {
				card.insertBefore(box, card.firstChild);
			}
			this.act3MarkTarget(key);
			if (focus) {
				var heading = box.querySelector('.tq-a3n__title');
				if (heading) {
					heading.focus();
				}
				if (box.scrollIntoView) {
					box.scrollIntoView({ block: 'start' });
				}
			}
		};

		App.prototype.act3NoticeEl = function (key) {
			var self = this;
			var t = this.t;
			var e = this.editFor(key);
			var need = e.need;
			var left = need.list;
			var submit = need.mode === 'submit';
			var box = el('section', { className: 'tq-a3n' + (left.length ? '' : ' tq-a3n--ready') + (need.open || !left.length ? '' : ' tq-a3n--compact'), 'aria-labelledby': 'tq-a3n-title' });
			var title;
			if (!left.length) {
				title = txt(t, submit ? 'nReady' : 'nReadyGo', submit ? 'Ready to submit' : 'Ready to continue');
			} else if (left.length === 1) {
				title = txt(t, submit ? 'nSubmitOne' : 'nContinueOne', '');
			} else {
				title = fmt(txt(t, submit ? 'nSubmitMany' : 'nContinueMany', '%s'), left.length);
			}
			box.appendChild(el('h2', { id: 'tq-a3n-title', className: 'tq-a3n__title', tabindex: '-1' }, [el('span', { className: 'tq-a3n__icon', 'aria-hidden': 'true', text: left.length ? '⚠' : '✓' }), ' ', el('span', { text: title })]));
			if (!left.length) {
				box.appendChild(el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go tq-a3n__btn', text: txt(t, submit ? 'nReturn' : 'nContinue', ''), onclick: function () {
					self.act3NeedDone(key);
				} }));
				return box;
			}
			if (!need.open) {
				box.appendChild(el('p', { className: 'tq-a3n__left', text: fmt(txt(t, 'nLeft', '%s left to finish'), left.length) }));
				box.appendChild(el('div', { className: 'tq-a3__row' }, [
					el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go tq-a3n__btn', text: txt(t, 'nNext', 'Go to next missing answer'), onclick: function () {
						self.act3NeedGo(key, self.act3NeedNext(key));
					} }),
					el('button', { type: 'button', className: 'tq-a3__btn tq-a3n__btn', text: txt(t, 'nShow', 'Show the list'), onclick: function () {
						e.need.open = true;
						self.act3PaintNotice(key, true);
					} })
				]));
				return box;
			}
			box.appendChild(el('ol', { className: 'tq-a3n__list' }, left.map(function (field) {
				var p = self.act3NeedPlace(key, field);
				return el('li', { className: 'tq-a3n__item' }, [
					el('b', { className: 'tq-a3n__where', text: p.where }),
					el('p', { className: 'tq-a3n__text', text: p.text }),
					el('button', { type: 'button', className: 'tq-a3__btn tq-a3__btn--go tq-a3n__btn', text: p.button + ' →', onclick: function () {
						self.act3NeedGo(key, field);
					} })
				]);
			})));
			return box;
		};

		/** The next missing field after the one just visited. */
		App.prototype.act3NeedNext = function (key) {
			var e = this.editFor(key);
			var left = e.need ? e.need.list : [];
			var i = e.need && e.need.target ? left.indexOf(e.need.target) : -1;
			return left[i + 1] || left[0];
		};

		/** One click: opens the step, test or section, scrolls to the field and focuses it. */
		App.prototype.act3NeedGo = function (key, field) {
			var e = this.editFor(key);
			if (!e.need || !field) {
				return;
			}
			var place = stepOf(this.act3Def(key).flow, field);
			e.need.open = false;
			e.need.target = field;
			this.act3Go(key, place.step, { page: place.page, trial: place.trial, noFocus: true });
			var node = this.act3NeedNode(field);
			if (node) {
				if (node.scrollIntoView) {
					node.scrollIntoView({ block: 'center' });
				}
				node.focus(); // A group: its first option, never selected.
			}
		};

		App.prototype.act3NeedNode = function (field) {
			var f = this.refs.fields || {};
			return f[field] || f[field.replace(/\.(op|v)$/, '.op')] || (/^blocks/.test(field) ? f.blocks : null) || null;
		};

		/** Highlights the visited field with the instruction beside it (cleared when it is done). */
		App.prototype.act3MarkTarget = function (key) {
			var card = this.refs.a3card;
			var e = this.editFor(key);
			if (!card) {
				return;
			}
			Array.prototype.forEach.call(card.querySelectorAll('[data-tq-need]'), function (n) {
				n.removeAttribute('data-tq-need');
				n.removeAttribute('aria-invalid');
				n.removeAttribute('aria-describedby');
				n.classList.remove('tq-a3__need');
			});
			var oldMsg = card.querySelector('.tq-a3n__inline');
			if (oldMsg) {
				oldMsg.parentNode.removeChild(oldMsg);
			}
			if (!e.need || !e.need.target || e.need.list.indexOf(e.need.target) < 0) {
				return;
			}
			var node = this.act3NeedNode(e.need.target);
			if (!node) {
				return;
			}
			var group = node.closest ? node.closest('.tq-a3__choice, .tq-a3__grid, .tq-a3__tick, .tq-a3__line') : null;
			var target = group && !/^(SELECT|TEXTAREA|INPUT)$/.test(node.tagName) ? group : node;
			var holder = node.closest ? (node.closest('.tq-a3__field, .tq-a3__lineset, .tq-a3__gridwrap, .tq-a3__tick') || target) : target;
			var msg = el('p', { id: 'tq-a3n-inline', className: 'tq-a3n__inline', text: this.act3NeedText(key, e.need.target) });
			holder.parentNode.insertBefore(msg, holder.nextSibling);
			[node, target].forEach(function (n) {
				n.setAttribute('data-tq-need', '1');
				n.setAttribute('aria-describedby', 'tq-a3n-inline');
				if (/^(SELECT|TEXTAREA|INPUT)$/.test(n.tagName) || n.getAttribute('role') === 'group') {
					n.setAttribute('aria-invalid', 'true');
				}
			});
			target.classList.add('tq-a3__need');
		};

		/** After the last correction: back to Submit (or the blocked Next); never submits by itself. */
		App.prototype.act3NeedDone = function (key) {
			var e = this.editFor(key);
			var need = e.need;
			e.need = null;
			if (!need) {
				return;
			}
			if (need.mode === 'submit') {
				this.act3Go(key, 2, { noFocus: true });
				if (this.refs.submitBtn) {
					this.refs.submitBtn.focus();
				}
				return;
			}
			this.act3Go(key, need.origin.step, { page: need.origin.page, trial: need.origin.trial, noFocus: true });
			if (this.refs.a3advance) {
				this.refs.a3advance.focus();
			}
		};

		/** A change: recheck the open notice and the highlighted field. */
		App.prototype.act3NeedRecheck = function (key) {
			var e = this.editFor(key);
			if (!e.need) {
				return;
			}
			e.need.extra = [];
			e.need.list = this.act3NeedNow(key);
			this.act3PaintNotice(key, false);
		};

		App.prototype.act3Check = function (key) {
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var fields = missing(d.flow, v, d);
			if (fields.length) {
				this.act3NeedStart(key, fields, 'submit');
				return false;
			}
			this.editFor(key).need = null;
			return true;
		};

		App.prototype.act3Invalid = function (key, fields) {
			var d = this.act3Def(key);
			var known = /^(p|why|t)\.\d$|^(point|pred|reason|ran|where|face|match|explain|pick|blocks)$|^blocks\.\d+\.(op|v)$/;
			var list = (fields || []).map(function (f) {
				return String(f).replace(/^response\./, '');
			}).filter(function (f) {
				return known.test(f) && !(d.flow === 'turns' && f === 'match');
			});
			if (list.length) {
				var now = missing(d.flow, this.editFor(key).values, d);
				this.act3NeedStart(key, list, 'submit', { extra: list.filter(function (f) {
					return now.indexOf(f) < 0;
				}) });
			} else {
				this.setState(key, 'needAnswers');
			}
		};

		/** 0.15.0: after a confirmed submit a Home learner goes back to Home (one message there). */
		App.prototype.act3Home = function (key, item) {
			var url = this.cfg && this.cfg.homeAfterSubmit;
			if (!url || this.preview || !item || (item.status !== 'submitted' && item.status !== 'verified')) {
				return;
			}
			try {
				window.sessionStorage.setItem('tq-submitted', JSON.stringify({ key: key, sub: Number(item.submission_id) || 0, chapter: String(this.cfg.chapterId) }));
			} catch (err) {
				// Storage off: Home shows the statuses without the message.
			}
			if (this.wsLeave && this.ws && this.ws.dash) {
				this.wsLeave(true, url);
			} else {
				window.location.replace(url);
			}
		};

		/** 0.15.0: ?tq_step=predict|test|check opens that step once (Home's "asked for changes" link). */
		App.prototype.act3DeepStep = function (key) {
			if (this.act3DeepUsed || typeof window === 'undefined' || window.location.hash !== '#tq-' + key) {
				return -1;
			}
			this.act3DeepUsed = true;
			var m = /[?&]tq_step=(predict|test|check)(?:&|$)/.exec(window.location.search || '');
			return m ? ['predict', 'test', 'check'].indexOf(m[1]) : -1;
		};

		App.prototype.act3UnsavedText = function (key, values) {
			var t = this.t;
			var d = this.act3Def(key);
			var labels = this.act3Labels();
			var lines = [];
			var steps = txt(t, 'steps', ['Predict', 'Test my prediction', 'Check my understanding']);
			if (d.flow === 'turns') {
				d.trials.forEach(function (trial, i) {
					lines.push(trial.label + ': ' + (label(labels.dirs, values.p[i]) || '—') + ' → ' + (label(labels.dirs, values.t[i]) || '—') + '\n' + (values.why[i] || ''));
				});
				var res = turnResults(values.p, values.t);
				lines.push(fmt(txt(t, 'mRecorded', '%1$s of 3 tests recorded · %2$s matched'), res.recorded, res.matched));
				lines.push(d.test.why + '\n' + (values.explain || ''));
				lines.push(d.apply.question + ' ' + (label(d.apply.choices, values.pick) || '—'));
				return lines.join('\n\n');
			}
			lines.push(steps[0] + ': ' + this.act3PredictionText(key) + '\n' + (values.reason || ''));
			lines.push(d.test.where_label + ' ' + (label(d.test.where, values.where) || '—') + ' · ' + (label(labels.dirs, values.face) || '—'));
			lines.push(d.test.match_label + ' ' + (label(d.test.match, values.match) || '—'));
			lines.push(d.test.why + '\n' + (values.explain || ''));
			lines.push(d.apply.prompt + '\n' + values.blocks.map(function (b, i) {
				return ((d.apply.first || 1) + i) + '. ' + (b.op ? opMeta(labels, b.op).label : '—') + ' ' + (b.v === null ? '—' : b.v + (isTurn(b.op) ? '°' : ' mm'));
			}).join('\n'));
			return lines.join('\n\n');
		};

		/** Chapter home: lock lines follow the statuses (an Activity 1 submit opens Activity 2). */
		App.prototype.act3UpdateHome = function () {
			var self = this;
			var t = this.t;
			KEYS.forEach(function (key) {
				var line = self.root.querySelector('[data-tq-lock="' + key + '"]');
				if (!line) {
					return;
				}
				var n = self.act3LockedBy(key);
				line.hidden = !n;
				line.textContent = n ? fmt(txt(t, 'locked', 'Locked: submit Activity %s first'), n) : '';
			});
		};
	}

	if (typeof window !== 'undefined') {
		window.TQActivity3 = { install: install, pure: pure };
	}
	if (typeof module === 'object' && module.exports) {
		module.exports = pure;
	}
}());
