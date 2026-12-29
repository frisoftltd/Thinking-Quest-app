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
			need('match', !v.match);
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
			return [predicted, tested && !!v.match && !isBlank(v.explain), false];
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
		range: range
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

		App.prototype.act3Labels = function () {
			return (this.activityContent && this.activityContent.labels) || {};
		};

		App.prototype.act3Def = function (key) {
			var list = (this.activityContent && this.activityContent.activities) || [];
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
				heroArt()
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

		/* ---- Practice here (saves nothing) ---- */

		App.prototype.act3Practice = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			var p = d.practice || {};
			var labels = this.act3Labels();
			var details = el('details', { className: 'tq-a3__demo' }, [el('summary', { text: p.summary || '' })]);
			details.appendChild(el('p', { text: p.intro || '' }));
			var state = { x: 0, y: 0, d: 0 };

			if (d.flow === 'turns') {
				var needle = svgEl('g', { 'class': 'tq-a3__needle' });
				var now = el('strong', { className: 'tq-a3__now', 'aria-live': 'polite' });
				var paintTurn = function () {
					needle.setAttribute('transform', 'rotate(' + state.d + ' 130 80)');
					var dir = headingId(state.d);
					now.textContent = fmt(txt(t, 'facingNow', 'Facing %s'), label(labels.dirs, dir) || (((state.d % 360) + 360) % 360) + '°');
				};
				var choice = el('div', { className: 'tq-a3__choice' }, (p.buttons || []).map(function (b) {
					return el('button', { type: 'button', className: 'tq-a3__btn', text: b.label, onclick: function () {
						state.d += b.op === 'turn_left' ? -b.v : b.v;
						paintTurn();
					} });
				}));
				var svg = svgEl('svg', { viewBox: '0 0 260 160', width: '260', 'class': 'tq-a3__compass', role: 'img', 'aria-label': txt(t, 'compass', 'Compass') });
				svg.appendChild(svgEl('circle', { cx: 130, cy: 80, r: 51, fill: '#f4f9fd', stroke: '#b6c9dc' }));
				svg.appendChild(svgEl('path', { d: 'M130 26V134M75 80H185', stroke: '#a5b8cc', 'stroke-dasharray': '4 4' }));
				var names = [['n', 130, 17], ['s', 130, 154], ['w', 46, 85], ['e', 214, 85]];
				names.forEach(function (n) {
					var tx = svgEl('text', { x: n[1], y: n[2], 'text-anchor': 'middle', fill: '#132241', 'font-size': 13, 'font-weight': 700 });
					var dl = (labels.dirs || []).filter(function (o) {
						return o.id === n[0];
					})[0];
					tx.textContent = dl ? dl.name : n[0];
					svg.appendChild(tx);
				});
				needle.appendChild(svgEl('rect', { x: 108, y: 57, width: 44, height: 46, rx: 11, fill: '#132241' }));
				needle.appendChild(svgEl('path', { fill: '#06d5d9', d: 'M130 62l15 32-15-7-15 7Z' }));
				svg.appendChild(needle);
				details.appendChild(el('div', { className: 'tq-a3__split' }, [
					el('div', null, [
						el('b', { text: p.order_title || '' }),
						el('p', { text: p.order || '' }),
						choice,
						el('button', { type: 'button', className: 'tq-a3__link', text: p.reset || '', onclick: function () {
							state.d = 0;
							paintTurn();
						} })
					]),
					el('div', { className: 'tq-a3__center' }, [svg, el('br'), now])
				]));
				paintTurn();
				return details;
			}

			var bot = svgEl('g', { 'class': 'tq-a3__bot' });
			var info = el('small', { className: 'tq-a3__demo-info', 'aria-live': 'polite', text: txt(t, 'practiceStart', 'Start facing north ↑.') });
			var paint = function (text) {
				bot.setAttribute('transform', 'translate(' + state.x + ' ' + state.y + ') rotate(' + state.d + ' 120 62)');
				info.textContent = text;
			};
			var row = el('div', { className: 'tq-a3__row' }, (p.buttons || []).map(function (b) {
				return el('button', { type: 'button', className: 'tq-a3__btn', text: b.label, onclick: function () {
					if (isTurn(b.op)) {
						state.d += b.op === 'turn_left' ? -b.v : b.v;
					} else {
						var sign = b.op === 'drive_reverse' ? -1 : 1;
						var nx = state.x + Math.round(Math.sin(state.d * Math.PI / 180) * 36) * sign;
						var ny = state.y - Math.round(Math.cos(state.d * Math.PI / 180) * 36) * sign;
						if (Math.abs(nx) > 95 || Math.abs(ny) > 41) {
							info.textContent = txt(t, 'practiceFar', 'Reset the mini demo to try again.');
							return;
						}
						state.x = nx;
						state.y = ny;
					}
					paint(fmt(txt(t, 'practiceInfo', '%1$s · Heading %2$s°'), b.label, ((state.d % 360) + 360) % 360));
				} });
			}));
			row.appendChild(el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'reset', 'Reset'), onclick: function () {
				state.x = 0;
				state.y = 0;
				state.d = 0;
				paint(txt(t, 'practiceReset', 'Reset · Heading 0°'));
			} }));
			details.appendChild(row);
			var svg2 = svgEl('svg', { viewBox: '0 0 240 124', 'class': 'tq-a3__demo-svg', 'aria-hidden': 'true', focusable: 'false' });
			svg2.appendChild(svgEl('path', { d: 'M120 5V119M15 62H225', stroke: '#b1cad6', 'stroke-dasharray': '3 3' }));
			svg2.appendChild(svgEl('circle', { cx: 120, cy: 62, r: 5, fill: 'teal' }));
			bot.appendChild(svgEl('rect', { x: 106, y: 47, width: 28, height: 30, rx: 8, fill: '#132241' }));
			bot.appendChild(svgEl('path', { fill: '#06d5d9', d: 'M120 50l9 19-9-4-9 4Z' }));
			svg2.appendChild(bot);
			details.appendChild(svg2);
			details.appendChild(info);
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
					disabled: gate,
					onclick: function () {
						self.act3Go(key, i);
					}
				}, [el('span', { className: 'tq-a3__tab-mark', text: done[i] ? '✓' : (i + 1) + ' ·' }), ' ', el('span', { text: name }), done[i] ? el('span', { className: 'tq-work__sr', text: ' ' + txt(t, 'done', '(done)') }) : null]);
				if (gate) {
					b.setAttribute('title', txt(t, 'testGate', 'Make all three predictions first.'));
				}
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

		function heroArt() {
			var svg = svgEl('svg', { viewBox: '0 0 200 102', 'class': 'tq-a3__art-svg', 'aria-hidden': 'true', focusable: 'false' });
			svg.appendChild(svgEl('path', { d: 'M8 92H194', stroke: '#aac9d7', 'stroke-width': 2.5 }));
			svg.appendChild(svgEl('path', { d: 'M70 80C95 70 105 74 112 84', stroke: '#00a9ac', 'stroke-width': 2.5, 'stroke-dasharray': '5 4', fill: 'none' }));
			svg.appendChild(svgEl('path', { d: 'M112 91V44h10v8h9v-8h9v20h14V44h10v8h9v-8h9v47Z', fill: '#d1e6fa', stroke: '#132241', 'stroke-width': 2.5, 'stroke-linejoin': 'round' }));
			svg.appendChild(svgEl('path', { d: 'M140 91V79a7 7 0 0 1 14 0V91', fill: '#132241' }));
			svg.appendChild(svgEl('path', { d: 'M147 44V12l22 7-22 6', fill: '#ff9c68', stroke: '#132241', 'stroke-width': 2.5, 'stroke-linejoin': 'round' }));
			svg.appendChild(svgEl('rect', { x: 16, y: 50, width: 46, height: 30, rx: 10, fill: '#06d5d9', stroke: '#132241', 'stroke-width': 2.5 }));
			svg.appendChild(svgEl('rect', { x: 23, y: 57, width: 32, height: 15, rx: 7, fill: '#132241' }));
			svg.appendChild(svgEl('path', { d: 'M32 61v6M46 61v6', stroke: '#fff', 'stroke-width': 4 }));
			svg.appendChild(svgEl('path', { d: 'M39 50V39', stroke: '#132241', 'stroke-width': 2.5 }));
			svg.appendChild(svgEl('circle', { cx: 39, cy: 36, r: 4, fill: '#ffcc58', stroke: '#132241', 'stroke-width': 2 }));
			svg.appendChild(svgEl('rect', { x: 11, y: 80, width: 56, height: 10, rx: 5, fill: '#96b9da', stroke: '#132241', 'stroke-width': 2 }));
			svg.appendChild(svgEl('path', { d: 'M84 18l4 10 10 4-10 4-4 10-4-10-10-4 10-4Z', fill: '#ffbf38' }));
			return svg;
		}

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
				if (d.flow === 'turns' && i === 1 && ui.step !== 1) {
					b.disabled = !allPredicted(v) && !(item && item.status !== 'draft' && item.status !== 'revision');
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

		App.prototype.act3Code = function (key, step) {
			var t = this.t;
			var d = this.act3Def(key);
			var labels = this.act3Labels();
			var prog = d.program || {};
			return el('div', { className: 'tq-a3__code' }, [
				el('h3', { className: 'tq-a3__h3', text: prog.title || '' }),
				el('small', { text: txt(t, 'startNorth', 'Start facing north ↑') }),
				el('ol', { className: 'tq-a3__blocks' }, (prog.blocks || []).map(function (b, i) {
					return el('li', { className: 'tq-a3__block' + (isTurn(b.op) ? ' tq-a3__block--turn' : ''), text: (i + 1) + '. ' + blockText(labels, b) });
				})),
				el('small', { text: step === 0 ? prog.predict_note : prog.test_note })
			]);
		};

		App.prototype.act3VexLinks = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			return el('p', { className: 'tq-a3__links' }, [
				this.externalLink('https://vr.vex.com/', txt(t, 'openVex', 'Open VEXcode VR'), 'tq-a3__btn tq-a3__btn--dark'),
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
			var self = this;
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var right = el('div', null, this.act3Head(txt(t, 'q1', 'Question 1 · Predict'), d.predict.prompt));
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
			void self;
			return el('div', { className: 'tq-a3__split' }, [this.act3Code(key, 0), right]);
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
			var right = el('div', null, [
				el('label', { className: 'tq-a3__tick', 'for': ranId }, [this.act3Field('ran', ran), ' ', d.test.ran]),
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
			return el('div', null, this.act3Head(txt(t, 'q2', 'Question 2 · Test my prediction'), d.test.title, d.test.intro).concat([el('div', { className: 'tq-a3__split' }, [left, right])]));
		};

		App.prototype.act3Apply = function (key, read) {
			var t = this.t;
			var d = this.act3Def(key);
			var item = this.items[key];
			var parts;
			if (d.flow === 'grid') {
				parts = this.act3Head(txt(t, 'q3', 'Question 3 · Check my understanding'), d.apply.title, d.apply.intro);
				parts.push(el('div', { className: 'tq-a3__box', text: d.apply.box }));
				var map = el('div', { className: 'tq-a3__map', 'aria-live': 'polite' });
				this.refs.a3map = map;
				var labels = this.act3Labels();
				var right = el('div', null, [
					el('div', { className: 'tq-a3__code' }, [
						el('h3', { className: 'tq-a3__h3', text: d.apply.done }),
						el('ol', { className: 'tq-a3__blocks' }, ((d.program && d.program.blocks) || []).map(function (b, i) {
							return el('li', { className: 'tq-a3__block' + (isTurn(b.op) ? ' tq-a3__block--turn' : ''), text: (i + 1) + '. ' + blockText(labels, b) });
						}))
					]),
					el('h3', { className: 'tq-a3__h3 tq-a3__h3--gap', text: d.apply.add_title }),
					el('small', { text: d.apply.hint }),
					this.act3Rows(key, read)
				]);
				parts.push(el('div', { className: 'tq-a3__split' }, [el('div', null, map), right]));
				this.act3PaintMap(key);
			} else {
				parts = this.act3Head(txt(t, 'q3', 'Question 3 · Check my understanding'), d.apply.prompt);
				var result = el('div', { className: 'tq-a3__result', 'aria-live': 'polite' });
				this.refs.a3result = result;
				var self = this;
				var see = el('button', { type: 'button', className: 'tq-a3__btn', text: txt(t, 'seeWhere', '▷ See where it stops'), onclick: function () {
					self.act3Preview(key);
				} });
				parts.push(el('div', { className: 'tq-a3__split' }, [
					el('div', null, el('div', { className: 'tq-a3__box', text: d.apply.note })),
					el('div', null, [el('h3', { className: 'tq-a3__h3', text: d.apply.title }), this.act3Rows(key, read), see, result])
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
			this.act3DrawRoute(out, d, v.blocks);
		};

		/** Route preview drawing (Activity 1), also used by the teacher's card. */
		App.prototype.act3DrawRoute = function (out, d, blocks) {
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
			svg.appendChild(svgEl('path', { transform: 'translate(' + last[0] + ' ' + last[1] + ') rotate(' + r.d + ')', d: 'M0 -13L10 10L0 5L-10 10Z', fill: '#132241' }));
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
			this.act3DrawMap(map, this.act3Def(key), this.editFor(key).values.blocks, 'tq-a3-squares');
		};

		/** The home map drawing (Activity 3), also used by the teacher's card. */
		App.prototype.act3DrawMap = function (map, d, blocks, patternId) {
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
			var g = svgEl('g', { transform: 'translate(' + robot[0] + ' ' + robot[1] + ') rotate(' + home.d + ')' });
			g.appendChild(svgEl('circle', { r: 16, fill: '#132241', stroke: '#fff', 'stroke-width': 2 }));
			g.appendChild(svgEl('path', { d: 'M0 -12L9 9L0 5L-9 9Z', fill: '#08e1dd' }));
			svg.appendChild(g);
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
			var parts = this.act3Head(txt(t, 'q1', 'Question 1 · Predict'), fmt(d.predict.heading, i + 1), d.predict.intro);
			parts.push(el('div', { className: 'tq-a3__split' }, [
				el('div', { className: 'tq-a3__code' }, [
					el('h3', { className: 'tq-a3__h3', text: d.test.start }),
					el('div', { className: 'tq-a3__block tq-a3__block--turn', text: trial.block }),
					el('small', { text: d.predict.think })
				]),
				el('div', null, [
					el('h3', { className: 'tq-a3__h3', id: qId, text: fmt(d.predict.question, trial.turn) }),
					this.act3Choices(key, 'p.' + i, labels.dirs || [], function () {
						return v.p[i];
					}, function (id) {
						v.p[i] = id;
						self.act3PaintAdvance(key);
					}, qId),
					this.act3Text(key, 'why.' + i, txt(t, 'reason', 'Why do you think so?'), function () {
						return v.why[i];
					}, function (s) {
						v.why[i] = s;
						self.act3PaintAdvance(key);
					})
				])
			]));
			return el('div', null, parts);
		};

		/** Activity 2: the "Next prediction" button and the count follow the answers. */
		App.prototype.act3PaintAdvance = function (key) {
			var refs = this.refs;
			if (!refs.a3advance) {
				return;
			}
			var d = this.act3Def(key);
			var ui = this.act3UI(key);
			var v = this.editFor(key).values;
			var i = ui.page || 0;
			var ready = !!v.p[i] && !isBlank(v.why[i]);
			var all = allPredicted(v);
			refs.a3advance.disabled = !ready && !this.act3ReadOnly(key);
			refs.a3advance.textContent = i < TRIALS - 1 ? d.predict.next : (all ? d.predict.go : d.predict.need);
			if (refs.a3count) {
				var n = 0;
				for (var j = 0; j < TRIALS; j++) {
					n += v.p[j] && !isBlank(v.why[j]) ? 1 : 0;
				}
				refs.a3count.textContent = fmt(d.predict.count, n);
			}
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
				var notes = d.trials.map(function (trial, j) {
					return el('div', { className: 'tq-a3__note' }, [
						el('b', { text: fmt(txt(t, 'testN', 'Test %s'), j + 1) + ' · ' + trial.label }),
						el('span', { text: txt(t, 'predictionShort', 'Prediction') + ' · ' + (label(labels.dirs, v.p[j]) || '—') }),
						el('span', { text: txt(t, 'resultShort', 'Result') + ' · ' + (label(labels.dirs, v.t[j]) || '—') }),
						sent ? null : el('button', { type: 'button', className: 'tq-a3__link', text: fmt(d.test.view, j + 1), onclick: function () {
							ui.trial = j;
							self.act3Fill(key);
							self.act3FocusStep();
							self.act3Placed();
						} })
					]);
				});
				return el('div', null, this.act3Head(txt(t, 'q2', 'Question 2 · Test my prediction'), d.test.compare_title, d.test.compare_intro).concat(notes, [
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
				]));
			}
			var trial = d.trials[i];
			var qId = 'tq-a3-' + key + '-faceq';
			var parts = this.act3Head(txt(t, 'q2', 'Question 2 · Test my prediction'), fmt(d.test.heading, i + 1, trial.turn));
			parts.push(el('div', { className: 'tq-a3__box' }, [el('b', { text: d.test.reset }), ' ' + d.test.reset_more]));
			parts.push(el('div', { className: 'tq-a3__split' }, [
				el('div', null, [
					el('div', { className: 'tq-a3__code' }, [
						el('p', { className: 'tq-a3__eyebrow', text: fmt(d.test.card, i + 1) }),
						el('h3', { className: 'tq-a3__h3', text: d.test.start }),
						el('div', { className: 'tq-a3__block tq-a3__block--turn', text: trial.block }),
						el('small', { text: i ? d.test.next_note : d.test.first_note })
					]),
					this.act3VexLinks(key)
				]),
				el('div', null, [
					el('h3', { className: 'tq-a3__h3', text: d.test.where }),
					el('ol', { className: 'tq-a3__steps' }, [
						el('li', { text: d.test.step_reset }),
						el('li', { text: fmt(i ? d.test.step_change : d.test.step_add, trial.turn) }),
						el('li', { text: d.test.step_run })
					]),
					el('div', { className: 'tq-a3__box' }, [txt(t, 'myPrediction', 'My prediction') + ' · ', el('b', { text: label(labels.dirs, v.p[i]) || '—' })]),
					el('h3', { className: 'tq-a3__h3', id: qId, text: d.test.face }),
					this.act3Choices(key, 't.' + i, labels.dirs || [], function () {
						return v.t[i];
					}, function (id) {
						v.t[i] = id;
					}, qId)
				])
			]));
			return el('div', null, parts);
		};

		App.prototype.act3TurnApply = function (key) {
			var t = this.t;
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var labels = this.act3Labels();
			var item = this.items[key];
			var a = d.apply;
			var qId = 'tq-a3-' + key + '-pickq';
			var parts = this.act3Head(txt(t, 'q3', 'Question 3 · Check my understanding'), a.title, a.intro);
			parts.push(el('div', { className: 'tq-a3__box tq-a3__turnbox' }, [
				el('div', null, [a.start, el('br'), el('b', { className: 'tq-a3__big', text: label(labels.dirs, a.from) })]),
				el('b', { text: a.one }),
				el('div', null, [a.finish, el('br'), el('b', { className: 'tq-a3__big', text: label(labels.dirs, a.to) })])
			]));
			parts.push(el('h3', { className: 'tq-a3__h3', id: qId, text: a.question }));
			parts.push(this.act3Choices(key, 'pick', a.choices || [], function () {
				return v.pick;
			}, function (id) {
				v.pick = id;
			}, qId));
			if (item && (item.status === 'submitted' || item.status === 'verified')) {
				this.act3SentNote(key);
			}
			return el('div', null, parts);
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
					if (!(v.p[i] && !isBlank(v.why[i])) && !self.act3ReadOnly(key)) {
						return;
					}
					if (i < TRIALS - 1) {
						self.act3Go(key, 0, { page: i + 1 });
					} else if (allPredicted(v) || self.act3ReadOnly(key)) {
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

		/* ---- Submit: browser pre-check, server refusals ---- */

		App.prototype.act3NeedText = function (key, field) {
			var t = this.t;
			var need = txt(t, 'need', {});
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
			if (field === 'match' && d.flow === 'turns') {
				return need.matchTurns;
			}
			return need[field] || t.needAnswers || '';
		};

		/** Opens the step of the first missing field, focuses it and says what is needed. */
		App.prototype.act3ShowNeed = function (key, fields) {
			var d = this.act3Def(key);
			var e = this.editFor(key);
			var field = fields[0];
			var place = stepOf(d.flow, field);
			var ui = this.act3UI(key);
			var same = ui.step === place.step && (place.page === undefined || place.page === ui.page) && (place.trial === undefined || place.trial === ui.trial);
			if (!same) {
				this.act3Go(key, place.step, { page: place.page, trial: place.trial, noFocus: true });
			}
			e.needMsg = this.act3NeedText(key, field);
			this.setState(key, 'needAnswers');
			var node = this.refs.fields && (this.refs.fields[field] || this.refs.fields[field.replace(/\.(op|v)$/, '.op')] || this.refs.fields.blocks);
			if (node) {
				node.focus();
			}
		};

		App.prototype.act3Check = function (key) {
			var d = this.act3Def(key);
			var v = this.editFor(key).values;
			var fields = missing(d.flow, v, d);
			if (fields.length) {
				this.act3ShowNeed(key, fields);
				return false;
			}
			return true;
		};

		App.prototype.act3Invalid = function (key, fields) {
			var list = (fields || []).map(function (f) {
				return String(f).replace(/^response\./, '');
			}).filter(function (f) {
				return f !== 'response' && f !== 'lock_version' && f !== 'request_id';
			});
			if (list.length) {
				this.act3ShowNeed(key, list);
			} else {
				this.setState(key, 'needAnswers');
			}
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
				lines.push(d.test.match_label + ' ' + (label(d.test.match, values.match) || '—'));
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
