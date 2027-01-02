/*
 * Tangnest Thinking Quest — Teacher dashboard (0.5.0). Plain JS, no build step.
 *
 * Loaded before work.js, which calls TQReview.install(App, helpers) to add:
 * - #tq-teacher: the item view (default). Left, every item (Activities 1-3, Project stages 1-7)
 *   with "n waiting · n verified · n not started"; right, every learner's submission for the
 *   chosen item as stacked cards, with filters, name search, paging (oldest waiting first) and a
 *   review box on each card: comment + Verify / Ask to revise (verified work: Reopen for revision).
 *   Saving one card moves focus to the next card without leaving the page.
 *   0.5.1: a filter only ever lists cards with its status. A reviewed card shows its confirmation
 *   for about 2 seconds, then leaves a filter it no longer matches; focus goes straight to the next
 *   waiting card. An item with nothing left waiting shows "All caught up" with a button for the
 *   next item that has waiting work (never switched on its own). Each fresh open of the dashboard
 *   starts on the first item with waiting work, on the Waiting filter.
 * - #tq-learner-N: one learner's whole chapter, with the same inline review card per item.
 * The server decides who may review (course instructor; administrator with private access) and
 * which learners are listed. Comments being typed stay in memory only (never localStorage or
 * IndexedDB: computers are shared). All text is inserted as text, never as HTML.
 */
(function () {
	'use strict';

	var LEARNER_RE = /^learner-(\d+)$/;
	var STAGE_RE = /^stage-(\d+)$/;
	var FILTERS = ['waiting', 'revision', 'verified', 'all', 'not_started'];
	/** 0.9.0: step mode; Not started and All stay as secondary filters (correction 5). */
	var STEP_FILTERS = ['waiting', 'clarify', 'revision', 'verified', 'not_started', 'all'];
	/** The card state each filter lists (0.5.1); 'all' lists every state. */
	var FILTER_STATE = { waiting: 'submitted', revision: 'revision', verified: 'verified', not_started: 'not_started' };
	/** The filter a card in each state belongs to. */
	var STATE_FILTER = { submitted: 'waiting', revision: 'revision', verified: 'verified', not_started: 'not_started' };
	/** How long a reviewed card stays before it leaves the filter (ms): confirmation, conflict. */
	var LEAVE_OK = 2000;
	var LEAVE_ERROR = 4000;
	var FADE = 300;

	/** Pure helpers, exported for tests. */
	var Pure = {
		/** Does the card belong in the filter? Unknown filters list nothing. */
		matches: function (filter, card) {
			if (!card) {
				return false;
			}
			if (filter === 'all') {
				return true;
			}
			return Object.prototype.hasOwnProperty.call(FILTER_STATE, filter) && card.state === FILTER_STATE[filter];
		},
		/** Only the cards that belong in the filter (the guard on every list shown). */
		keep: function (filter, cards) {
			return (cards || []).filter(function (card) {
				return Pure.matches(filter, card);
			});
		},
		/** The filter a card in this state belongs to ('' when unknown). */
		filterOf: function (state) {
			return STATE_FILTER[state] || '';
		},
		/** Items in the order of the left list: activities, then project stages. */
		ordered: function (items) {
			var list = items || [];
			return list.filter(function (item) {
				return /^activity-/.test(item.key);
			}).concat(list.filter(function (item) {
				return STAGE_RE.test(item.key);
			}));
		},
		/** The next item below key (wrapping to the top) with work waiting; null when none. */
		nextItem: function (items, key) {
			var list = Pure.ordered(items);
			var at = -1;
			for (var i = 0; i < list.length; i++) {
				if (list[i].key === key) {
					at = i;
				}
			}
			for (var step = 1; step <= list.length; step++) {
				var item = list[(at + step + list.length) % list.length];
				if (item && item.key !== key && item.counts && item.counts.waiting > 0) {
					return item;
				}
			}
			return null;
		},
		/**
		 * Where focus goes after card i was reviewed. states: one entry per card shown, in order;
		 * null for a card that is leaving. The next waiting card after i, else the first waiting
		 * card before it; else (no waiting card) the next card after i, else the one before.
		 * Returns { index, waiting } or null when no other card is left.
		 */
		pickNext: function (states, i) {
			var j;
			for (j = i + 1; j < states.length; j++) {
				if (states[j] === 'submitted') {
					return { index: j, waiting: true };
				}
			}
			for (j = 0; j < i && j < states.length; j++) {
				if (states[j] === 'submitted') {
					return { index: j, waiting: true };
				}
			}
			for (j = i + 1; j < states.length; j++) {
				if (states[j]) {
					return { index: j, waiting: false };
				}
			}
			for (j = Math.min(i, states.length) - 1; j >= 0; j--) {
				if (states[j]) {
					return { index: j, waiting: false };
				}
			}
			return null;
		},
		/** "Showing 1–20 of 34" numbers: first, last, total (0, 0, 0 when empty). */
		range: function (page, perPage, total) {
			if (!total) {
				return [0, 0, 0];
			}
			var first = (page - 1) * perPage + 1;
			return [first, Math.min(total, first + perPage - 1), total];
		},
		/** Totals of the dashboard metrics from the item counts. */
		totals: function (items) {
			var out = { waiting: 0, verified: 0 };
			(items || []).forEach(function (item) {
				out.waiting += (item.counts && item.counts.waiting) || 0;
				out.verified += (item.counts && item.counts.verified) || 0;
			});
			return out;
		},
		/** The item to open first: the first with work waiting, else the first item. */
		firstKey: function (items) {
			var list = Pure.ordered(items);
			for (var i = 0; i < list.length; i++) {
				if (list[i].counts && list[i].counts.waiting > 0) {
					return list[i].key;
				}
			}
			return list.length ? list[0].key : null;
		},
		/** Does the decision need a comment? */
		needsComment: function (decision) {
			return decision === 'revise' || decision === 'reopen';
		},
		/** Count shown on a filter chip. */
		filterCount: function (counts, filter) {
			var c = counts || {};
			if (filter === 'all') {
				return (c.waiting || 0) + (c.revision || 0) + (c.verified || 0) + (c.not_started || 0);
			}
			return c[filter] || 0;
		},
		/* 0.9.0: step reviews and the teacher workspace. */
		/** "5 min ago" from an ISO time; now in ms. */
		relTime: function (iso, now, w) {
			var t = new Date(iso).getTime();
			if (!iso || isNaN(t)) {
				return '';
			}
			var mins = Math.max(0, Math.floor((now - t) / 60000));
			if (mins < 1) {
				return w.justNow;
			}
			if (mins < 60) {
				return String(w.minAgo).replace('%s', mins);
			}
			var hours = Math.floor(mins / 60);
			if (hours < 24) {
				return String(w.hoursAgo).replace('%s', hours);
			}
			var days = Math.floor(hours / 24);
			return days === 1 ? w.dayAgo : String(w.daysAgo).replace('%s', days);
		},
		/** Ready counts items; the other tabs count steps (the labels say which). */
		tabLabel: function (tab, count, w) {
			var name = (w.tabs || {})[tab] || tab;
			var one = tab === 'ready' ? w.tabItemsOne : w.tabStepsOne;
			if (Number(count) === 1 && one) {
				return String(one).replace('%s', name);
			}
			return String(tab === 'ready' ? w.tabItems : w.tabSteps).replace('%1$s', name).replace('%2$s', count);
		},
		/** A queue row's "Review item": "Activity 1 · 3 steps ready" or "Activity 1 · Test". */
		rowLabel: function (row, itemName, w) {
			if (row.tab === 'ready') {
				return row.count === 1 ? String(w.stepReady).replace('%s', itemName) : String(w.stepsReady).replace('%1$s', itemName).replace('%2$s', row.count);
			}
			var step = row.steps && row.steps[0] ? row.steps[0] : '';
			var stepName = (w.names || {})[step] || step;
			return step === 'stage' ? itemName : String(w.itemStep).replace('%1$s', itemName).replace('%2$s', stepName);
		},
		/** The item-view filter a queue tab opens on. */
		tabFilter: function (tab) {
			return { ready: 'waiting', replies: 'waiting', clarify: 'clarify', revise: 'revision' }[tab] || 'waiting';
		},
		/** Decisions a teacher may take on a step in this state. */
		stepDecisions: function (state) {
			if (state === 'ready' || state === 'clarify' || state === 'replied') {
				return ['verify', 'clarify', 'revise'];
			}
			return state === 'verified' ? ['reopen'] : [];
		},
		/** Does a step decision need a comment? */
		stepNeedsComment: function (decision) {
			return decision === 'clarify' || decision === 'revise' || decision === 'reopen';
		},
		/** The learner's chip for a step state ('' = none: not started, in progress). */
		chipFor: function (state) {
			return ['ready', 'clarify', 'replied', 'revise', 'verified'].indexOf(state) >= 0 ? state : '';
		},
		/** Teacher workspace screen keys. */
		isWorkspaceKey: function (key) {
			return /^t-(activities|projects|written|item-(activity|stage)-\d+)$/.test(String(key || ''));
		},
		/** 0..100 for a bar. */
		percent: function (n, total) {
			return total > 0 ? Math.round(Math.min(n, total) * 100 / total) : 0;
		}
	};

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;
		var isBlank = h.isBlank;
		var localDate = h.localDate;
		var sizeText = h.sizeText;

		/* ---------------- Keys, state ---------------- */

		App.prototype.isTeacherKey = function (key) {
			return key === 'teacher' || LEARNER_RE.test(String(key || '')) || (this.tsOn() && Pure.isWorkspaceKey(key));
		};

		App.prototype.teacherOn = function () {
			return !!(this.cfg.review && this.cfg.review.ready);
		};

		App.prototype.rev = function () {
			if (!this.revState) {
				this.revState = {
					overview: null,
					key: null,
					filter: 'waiting',
					search: '',
					page: 1,
					list: null,
					drafts: {},
					flash: {},
					reopen: {},
					timers: [],
					keep: false,
					token: 0
				};
			}
			return this.revState;
		};

		function cardId(card) {
			return card.key + ':' + card.user_id;
		}

		/** A comment typed on a card that can still be reviewed, not sent yet. */
		App.prototype.teacherUnsent = function () {
			var drafts = this.revState ? this.revState.drafts : {};
			return Object.keys(drafts).some(function (id) {
				return !isBlank(drafts[id]);
			});
		};

		/** Runs action now, or after "Leave without sending?" when a comment was not sent. */
		App.prototype.teacherGuard = function (action, opener) {
			var self = this;
			var r = this.t.review || {};
			if (!this.teacherUnsent()) {
				action();
				return;
			}
			this.openDialog({
				text: r.leaveConfirm,
				opener: opener,
				buttons: [
					{ label: r.stay, action: function () {} },
					{ label: r.leave, primary: true, action: function () {
						self.rev().drafts = {};
						action();
					} }
				]
			});
		};

		/** Escape and the Chapter tab: close the screen, asking first on a teacher screen. */
		App.prototype.teacherLeave = function () {
			var self = this;
			if (!this.current || !this.isTeacherKey(this.current)) {
				this.close(false);
				return;
			}
			this.teacherGuard(function () {
				self.close(false);
			});
		};

		/* ---------------- Server ---------------- */

		App.prototype.revPath = function (rest) {
			return 'chapters/' + this.cfg.chapterId + '/review' + (rest || '');
		};

		App.prototype.revLoadOverview = function () {
			var self = this;
			var s = this.rev();
			return this.api('GET', this.revPath('')).then(function (r) {
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.items)) {
					throw r;
				}
				s.overview = r.json;
				var known = s.key && r.json.items.some(function (item) {
					return item.key === s.key;
				});
				if (!known) {
					s.key = Pure.firstKey(r.json.items);
				}
				return r.json;
			});
		};

		App.prototype.revLoadCards = function () {
			var self = this;
			var s = this.rev();
			var q = '?filter=' + encodeURIComponent(s.filter) + '&page=' + encodeURIComponent(s.page) + (s.search ? '&search=' + encodeURIComponent(s.search) : '');
			return this.api('GET', this.revPath('/items/' + encodeURIComponent(s.key) + q)).then(function (r) {
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.cards)) {
					throw r;
				}
				// 0.5.1 guard: a filter never shows a card with a different status (0.9.0: in step
				// mode the server filters by step states, which item states do not show).
				if (!(self.tsOn && self.tsOn())) {
					r.json.cards = Pure.keep(r.json.filter, r.json.cards);
				}
				s.list = r.json;
				s.page = r.json.page;
				return r.json;
			});
		};

		/* ---------------- Names and labels ---------------- */

		App.prototype.revItemTitle = function (key) {
			var r = this.t.review || {};
			var info;
			if (/^activity-/.test(key)) {
				info = this.activity(key);
				return info ? fmt(r.activityN, info.index + 1) + ' · ' + info.data.title : key;
			}
			info = this.stageInfo ? this.stageInfo(key) : null;
			var m = STAGE_RE.exec(key);
			return info ? fmt(r.stageN, m ? m[1] : info.index + 1) + ' · ' + info.data.name : key;
		};

		// 0.6.0: "Activity 2" / "Stage 3" for the short picker options.
		App.prototype.revItemNumber = function (key) {
			var r = this.t.review || {};
			var info;
			if (/^activity-/.test(key)) {
				info = this.activity(key);
				return info ? fmt(r.activityN, info.index + 1) : key;
			}
			info = this.stageInfo ? this.stageInfo(key) : null;
			var m = STAGE_RE.exec(key);
			return m ? fmt(r.stageN, m[1]) : (info ? fmt(r.stageN, info.index + 1) : key);
		};

		App.prototype.revPill = function (state, extraClass) {
			var r = this.t.review || {};
			var states = r.states || {};
			return el('span', { className: 'tq-rev__pill tq-rev__pill--' + state + (extraClass ? ' ' + extraClass : ''), text: states[state] || state });
		};

		/* ---------------- Screen ---------------- */

		App.prototype.renderTeacher = function (key) {
			var s = this.rev();
			s.token++;
			s.drafts = {};
			s.reopen = {};
			this.revStopTimers();
			var m = LEARNER_RE.exec(key);
			if (m) {
				s.keep = false;
				return this.renderLearnerView(parseInt(m[1], 10), s.token);
			}
			s.written = false;
			if (this.tsOn()) {
				// 0.9.0: the teacher workspace screens.
				if (key === 'teacher') {
					s.keep = false;
					return this.tsOverview(s.token);
				}
				if (key === 't-activities' || key === 't-projects') {
					s.keep = false;
					return this.tsQueue(key === 't-projects' ? 'stage' : 'activity', s.token);
				}
				var mi = /^t-item-(.+)$/.exec(key);
				if (mi || key === 't-written') {
					if (!s.keep) {
						var preset = s.preset && (!mi || s.preset.key === mi[1]) ? s.preset : null;
						s.key = mi ? mi[1] : (s.key && /^activity-/.test(s.key) ? s.key : null);
						s.filter = preset ? preset.filter : 'waiting';
						s.search = preset ? preset.search : '';
						s.page = 1;
						s.list = null;
					}
					s.preset = null;
					s.keep = false;
					s.written = key === 't-written';
					return this.renderItemView(s.token);
				}
			}
			if (!s.keep) {
				// 0.5.1: a fresh open starts on the first item with work waiting, on Waiting.
				// "← All items" from a learner and "Try again" keep the item and filter.
				s.key = null;
				s.filter = 'waiting';
				s.search = '';
				s.page = 1;
				s.list = null;
			}
			s.keep = false;
			return this.renderItemView(s.token);
		};

		/** Cancels the pending "card leaves the filter" removals. */
		App.prototype.revStopTimers = function () {
			var s = this.rev();
			s.timers.forEach(function (timer) {
				clearTimeout(timer);
			});
			s.timers = [];
		};

		/** The screen is still the one that started a request. */
		App.prototype.revLive = function (token) {
			return !!this.screen && this.current && this.isTeacherKey(this.current) && this.rev().token === token;
		};

		App.prototype.revHead = function (eyebrow, titleText, intro) {
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-rev__title', tabindex: '-1' }, [
				el('span', { 'aria-hidden': 'true', text: '👩‍🏫 ' }),
				titleText
			]);
			this.refs.title = title;
			return el('header', { className: 'tq-rev__head' }, [
				el('span', { className: 'tq-rev__eyebrow', text: eyebrow }),
				title,
				intro ? el('p', { className: 'tq-rev__intro', text: intro }) : null
			]);
		};

		App.prototype.revEyebrow = function () {
			var r = this.t.review || {};
			var bar = this.cfg.topbar || {};
			return fmt(r.eyebrow, bar.chapter || '');
		};

		/* ---------------- Item view ---------------- */

		App.prototype.renderItemView = function (token) {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var refs = this.refs;
			var inner = el('div', { className: 'tq-work__inner tq-rev' + (this.tsOn() ? ' tq-ts tq-ts--items' : '') });
			if (this.tsOn()) {
				var w = this.tsW();
				inner.appendChild(this.tsHead(s.written ? w.taskWritten : r.title, s.written ? w.writtenIntro : r.intro, true));
			} else {
				inner.appendChild(this.revHead(this.revEyebrow(), r.title, r.intro));
			}

			refs.revMetrics = el('ul', { className: 'tq-rev__metrics' });
			inner.appendChild(el('section', { className: 'tq-rev__panel tq-rev__panel--metrics', 'aria-label': r.title }, refs.revMetrics));

			refs.revItems = el('div', { className: 'tq-rev__items-list' });
			refs.revSelect = el('select', { id: 'tq-rev-item', className: 'tq-rev__select', 'aria-describedby': 'tq-rev-item-info' });
			// 0.6.0: the picker shows short options; the chosen item's full title and counts are written under it
			// (shown on narrow screens, where the item list is hidden).
			refs.revSelectInfo = el('p', { id: 'tq-rev-item-info', className: 'tq-rev__select-info' });
			refs.revSelect.addEventListener('change', function () {
				var value = refs.revSelect.value;
				self.teacherGuard(function () {
					self.revChoose(value);
				}, refs.revSelect);
				refs.revSelect.value = s.key || '';
			});
			var nav = el('nav', { className: 'tq-rev__items', 'aria-label': r.itemsTitle }, [
				el('h3', { className: 'tq-rev__h3', text: r.itemsTitle }),
				el('label', { className: 'tq-rev__select-wrap', 'for': 'tq-rev-item' }, [el('span', { className: 'tq-rev__label', text: r.chooseItem }), refs.revSelect]),
				refs.revSelectInfo,
				refs.revItems
			]);

			refs.revMain = el('section', { className: 'tq-rev__main', 'aria-labelledby': 'tq-rev-item-title' });
			refs.revItemHead = el('div', { className: 'tq-rev__item-head' });
			refs.revFilters = el('div', { className: 'tq-rev__filters', role: 'group', 'aria-label': r.filtersLabel });
			refs.revSearchInput = el('input', { id: 'tq-rev-search', className: 'tq-rev__search-input', type: 'search', maxlength: '60', autocomplete: 'off', value: s.search });
			refs.revSearchInput.value = s.search;
			refs.revClear = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__clear', text: r.clearSearch, hidden: !s.search, onclick: function () {
				self.teacherGuard(function () {
					refs.revSearchInput.value = '';
					s.search = '';
					s.page = 1;
					self.revRefresh(token, 'search');
				}, refs.revClear);
			} });
			var form = el('form', { className: 'tq-rev__search', role: 'search' }, [
				el('label', { className: 'tq-rev__label', 'for': 'tq-rev-search', text: r.search }),
				el('div', { className: 'tq-rev__search-row' }, [
					refs.revSearchInput,
					el('button', { type: 'submit', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan', text: r.searchButton }),
					refs.revClear
				])
			]);
			form.addEventListener('submit', function (event) {
				event.preventDefault();
				self.teacherGuard(function () {
					s.search = refs.revSearchInput.value.replace(/\s+/g, ' ').trim();
					s.page = 1;
					self.revRefresh(token, 'showing');
				}, refs.revSearchInput);
			});
			refs.revShowing = el('p', { className: 'tq-rev__showing', 'aria-live': 'polite', tabindex: '-1' });
			refs.revCards = el('div', { className: 'tq-rev__cards' });
			refs.revPager = el('nav', { className: 'tq-rev__pager', 'aria-label': r.pagesLabel });
			refs.revAnnounce = el('p', { className: 'tq-work__sr', role: 'status', 'aria-live': 'polite' });
			append(refs.revMain, [refs.revItemHead, el('div', { className: 'tq-rev__tools' }, [refs.revFilters, form]), refs.revShowing, refs.revAnnounce, refs.revCards, refs.revPager]);

			inner.appendChild(el('div', { className: 'tq-rev__layout' }, [nav, refs.revMain]));
			refs.revShowing.textContent = r.loading;

			this.revLoadOverview().then(function () {
				if (!self.revLive(token)) {
					return null;
				}
				self.revPaintOverview();
				return self.revLoadCards().then(function () {
					if (self.revLive(token)) {
						self.revPaintMain();
					}
				});
			}).catch(function (err) {
				if (self.revLive(token)) {
					self.revFailed(err, token);
				}
			});
			return inner;
		};

		function append(node, kids) {
			kids.forEach(function (kid) {
				if (kid) {
					node.appendChild(kid);
				}
			});
			return node;
		}

		App.prototype.revFailed = function (err, token) {
			var self = this;
			var r = this.t.review || {};
			var status = err && err.status;
			var text = status === 401 || status === 403 ? r.signIn : (status === 404 ? r.gone : r.loadFailed);
			var host = this.refs.revCards || this.refs.revLearner;
			if (!host) {
				return;
			}
			if (this.refs.revShowing) {
				this.refs.revShowing.textContent = '';
			}
			host.textContent = '';
			host.appendChild(el('div', { className: 'tq-rev__problem', role: 'alert' }, [
				el('p', { text: text }),
				el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: r.tryAgain, onclick: function () {
					if (self.revLive(token)) {
						self.rev().keep = true;
						self.render(self.current, 'title');
					}
				} })
			]));
		};

		App.prototype.revPaintOverview = function () {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var refs = this.refs;
			var o = s.overview;
			if (!o || !refs.revMetrics) {
				return;
			}
			var totals = Pure.totals(o.items);
			refs.revMetrics.textContent = '';
			[[o.metrics.learners, r.metricLearners], [totals.waiting, r.metricWaiting], [totals.verified, r.metricVerified]].forEach(function (pair) {
				refs.revMetrics.appendChild(el('li', { className: 'tq-rev__metric' }, [el('strong', { text: String(pair[0]) }), el('span', { text: pair[1] })]));
			});

			refs.revItems.textContent = '';
			refs.revSelect.textContent = '';
			if (refs.revSelectInfo) {
				refs.revSelectInfo.textContent = '';
			}
			var groups = [
				{ title: r.learnGroup, items: o.items.filter(function (item) { return /^activity-/.test(item.key); }) },
				{ title: r.projectGroup, items: s.written ? [] : o.items.filter(function (item) { return STAGE_RE.test(item.key); }) }
			];
			groups.forEach(function (group) {
				if (!group.items.length) {
					return;
				}
				var optgroup = el('optgroup', { label: group.title });
				refs.revItems.appendChild(el('h4', { className: 'tq-rev__group', text: group.title }));
				refs.revItems.appendChild(el('ul', { className: 'tq-rev__item-list' }, group.items.map(function (item) {
					var c = item.counts;
					var line = fmt(r.itemCounts, c.waiting, c.verified, c.not_started);
					var current = item.key === s.key;
					optgroup.appendChild(el('option', { value: item.key, text: fmt(r.itemShort || '%1$s · %2$s waiting', self.revItemNumber(item.key), c.waiting), selected: current }));
					if (current && refs.revSelectInfo) {
						refs.revSelectInfo.appendChild(el('strong', { className: 'tq-rev__select-title', text: self.revItemTitle(item.key) }));
						refs.revSelectInfo.appendChild(el('span', { className: 'tq-rev__select-counts', text: line }));
					}
					var button = el('button', {
						type: 'button',
						className: 'tq-rev__item' + (current ? ' tq-rev__item--current' : '') + (c.waiting ? ' tq-rev__item--waiting' : ''),
						'aria-current': current ? 'true' : null,
						'data-tq-rev-item': item.key,
						onclick: function () {
							self.teacherGuard(function () {
								self.revChoose(item.key);
							}, button);
						}
					}, [
						el('span', { className: 'tq-rev__item-title', text: self.revItemTitle(item.key) }),
						el('span', { className: 'tq-rev__item-counts', text: line })
					]);
					return el('li', null, button);
				})));
				refs.revSelect.appendChild(optgroup);
			});
			refs.revSelect.value = s.key || '';
		};

		App.prototype.revChoose = function (key) {
			var s = this.rev();
			if (!key || key === s.key) {
				return;
			}
			s.key = key;
			s.page = 1;
			s.drafts = {};
			s.reopen = {};
			if (this.tsOn() && !s.written && window.history && window.history.replaceState) {
				window.history.replaceState(window.history.state, '', '#tq-t-item-' + key); // 0.9.0
				this.current = 't-item-' + key;
			}
			this.revPaintOverview();
			this.revRefresh(s.token, 'itemTitle');
		};

		/** Reloads the cards; focus: 'itemTitle' | 'showing' | 'search' | null. */
		App.prototype.revRefresh = function (token, focus) {
			var self = this;
			var r = this.t.review || {};
			var refs = this.refs;
			this.revStopTimers(); // The new list comes from the server: nothing left to remove.
			if (refs.revShowing) {
				refs.revShowing.textContent = r.loading;
			}
			if (refs.revCards) {
				refs.revCards.setAttribute('aria-busy', 'true');
			}
			this.revLoadCards().then(function () {
				if (!self.revLive(token)) {
					return;
				}
				self.revPaintMain();
				var target = focus === 'itemTitle' ? self.refs.revItemTitle : (focus === 'search' ? self.refs.revSearchInput : (focus ? self.refs.revShowing : null));
				if (target) {
					target.focus();
				}
			}).catch(function (err) {
				if (self.revLive(token)) {
					self.revFailed(err, token);
				}
			});
		};

		App.prototype.revPaintMain = function () {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var refs = this.refs;
			var list = s.list;
			if (!list || !refs.revMain) {
				return;
			}
			var activity = /^activity-/.test(s.key);
			refs.revItemHead.textContent = '';
			refs.revItemTitle = el('h3', { id: 'tq-rev-item-title', className: 'tq-rev__item-name', tabindex: '-1', text: this.revItemTitle(s.key) });
			append(refs.revItemHead, [
				el('span', { className: 'tq-rev__eyebrow', text: activity ? r.activityReview : r.projectReview }),
				refs.revItemTitle,
				el('span', { className: 'tq-rev__pill tq-rev__pill--info', text: activity ? r.activityPill : r.stagePill })
			]);

			refs.revFilters.textContent = '';
			var steps = this.tsOn();
			var names = steps ? (this.tsW().filters || {}) : (r.filters || {});
			(steps ? STEP_FILTERS : FILTERS).forEach(function (filter) {
				var pressed = list.filter === filter;
				var button = el('button', {
					type: 'button',
					className: 'tq-rev__chip' + (pressed ? ' tq-rev__chip--on' : ''),
					'aria-pressed': pressed ? 'true' : 'false',
					'data-tq-rev-filter': filter,
					text: fmt(r.filterCount, names[filter] || filter, steps ? ((list.counts || {})[filter] || 0) : Pure.filterCount(list.counts, filter)),
					onclick: function () {
						if (s.filter === filter && list.filter === filter) {
							return;
						}
						self.teacherGuard(function () {
							s.filter = filter;
							s.page = 1;
							self.revRefresh(s.token, 'showing');
						}, button);
					}
				});
				refs.revFilters.appendChild(button);
			});
			if (refs.revClear) {
				refs.revClear.hidden = !s.search;
			}

			this.revPaintShowing();

			refs.revCards.removeAttribute('aria-busy');
			refs.revCards.textContent = '';
			if (!list.cards.length) {
				this.revPaintEmpty();
			}
			list.cards.forEach(function (card, i) {
				refs.revCards.appendChild(self.revCard(card, self.revCtx(card, i)));
			});
			this.revPaintPager();
		};

		/** The item view's card context: the review callback finds its card by id, not index. */
		App.prototype.revCtx = function (card, i) {
			var self = this;
			var id = cardId(card);
			var ctx = {
				index: i,
				onReviewed: function (fresh, node, flash, kind) {
					if (self.tsOn() && fresh) {
						self.tsReplaced(fresh, node, ctx); // 0.9.0
						return;
					}
					self.revReplaced(fresh, node, id, flash, kind);
				}
			};
			return ctx;
		};

		App.prototype.revPaintShowing = function () {
			var r = this.t.review || {};
			var list = this.rev().list;
			var range = Pure.range(list.page, list.per_page, list.total);
			if (list.total && list.cards.length) {
				range[1] = Math.min(range[1], range[0] + list.cards.length - 1); // After cards left this page.
			}
			this.refs.revShowing.textContent = list.total ? fmt(r.showing, range[0], range[1], range[2]) : '';
		};

		/**
		 * The empty list. Waiting with no search: "All caught up on this item", with a button for
		 * the next item that has work waiting (the teacher chooses; nothing switches on its own).
		 * Returns the node to focus, or null.
		 */
		App.prototype.revPaintEmpty = function () {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var list = s.list;
			var host = this.refs.revCards;
			var learners = s.overview && s.overview.metrics ? s.overview.metrics.learners : 0;
			if (!learners || s.search || list.filter !== 'waiting') {
				var p = el('p', { className: 'tq-rev__empty', tabindex: '-1', text: !learners ? r.noLearners : r.noneFound });
				host.appendChild(p);
				return p;
			}
			var title = el('h4', { className: 'tq-rev__caught-title', tabindex: '-1', text: r.caughtUp });
			var next = Pure.nextItem(s.overview ? s.overview.items : [], s.key);
			var action;
			if (next) {
				action = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan tq-rev__next-item', 'data-tq-rev-next': next.key, text: fmt(r.nextItem, this.revItemTitle(next.key), next.counts.waiting) });
				action.addEventListener('click', function () {
					self.teacherGuard(function () {
						s.filter = 'waiting';
						s.search = '';
						if (self.refs.revSearchInput) {
							self.refs.revSearchInput.value = '';
						}
						self.revChoose(next.key);
					}, action);
				});
			} else {
				action = el('p', { className: 'tq-rev__muted', text: r.nothingWaiting });
			}
			host.appendChild(el('div', { className: 'tq-rev__empty tq-rev__caught' }, [
				el('span', { className: 'tq-rev__caught-icon', 'aria-hidden': 'true', text: '✓' }),
				title,
				action
			]));
			return title;
		};

		App.prototype.revPaintPager = function () {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var list = s.list;
			var pager = this.refs.revPager;
			pager.textContent = '';
			if (!list || list.pages <= 1) {
				pager.hidden = true;
				return;
			}
			pager.hidden = false;
			function go(page, button) {
				self.teacherGuard(function () {
					s.page = page;
					self.revRefresh(s.token, 'showing');
					if (self.refs.revMain && self.refs.revMain.scrollIntoView) {
						self.refs.revMain.scrollIntoView({ block: 'start' });
					}
				}, button);
			}
			var prev = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: r.previous, disabled: list.page <= 1 });
			prev.addEventListener('click', function () {
				go(list.page - 1, prev);
			});
			var next = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: r.next, disabled: list.page >= list.pages });
			next.addEventListener('click', function () {
				go(list.page + 1, next);
			});
			append(pager, [prev, el('span', { className: 'tq-rev__page', text: fmt(r.pageOf, list.page, list.pages) }), next]);
		};

		/**
		 * After a review (or a refusal) in the item view. The card is redrawn with its message.
		 * 0.5.1: when its new state no longer matches the filter it shows the message only, leaves
		 * after LEAVE_OK (LEAVE_ERROR for a refusal) and focus moves at once to the next waiting
		 * card. Counts were already updated by revCounts().
		 */
		App.prototype.revReplaced = function (fresh, node, id, flash, kind) {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var list = s.list;
			if (!list) {
				return;
			}
			var i = indexOfCard(list.cards, id);
			if (i < 0) {
				return;
			}
			if (fresh) {
				list.cards[i] = fresh;
			}
			var card = list.cards[i];
			var leaving = !Pure.matches(list.filter, card);
			var text = flash;
			if (leaving && kind === 'ok') {
				text += ' ' + fmt(r.movedTo, (r.filters || {})[Pure.filterOf(card.state)] || card.state);
			}
			s.flash[id] = { text: text, kind: kind };
			var ctx = this.revCtx(card, i);
			ctx.leaving = leaving;
			var replacement = this.revCard(card, ctx);
			if (node && node.parentNode) {
				node.parentNode.replaceChild(replacement, node);
			}
			delete s.flash[id];
			if (leaving && this.refs.revAnnounce) {
				this.refs.revAnnounce.textContent = text; // Focus moves on: the message is read out here.
			}
			var own = replacement.querySelector('.tq-rev__flash');
			if (!leaving) {
				if (kind !== 'ok') {
					if (own) {
						own.focus();
					}
					return;
				}
				// Only the "All" filter keeps a reviewed card: on to the next waiting card.
				if (!this.revFocusNext(replacement, true) && own) {
					own.focus();
				}
				return;
			}
			replacement.classList.add('tq-rev__card--leaving');
			this.revScrollTo(replacement); // The message stays in sight above the next card.
			if (!this.revFocusNext(replacement, false, true) && own) {
				own.focus(); // Nothing else on the page: the message keeps focus until the card leaves.
			}
			var token = s.token;
			var delay = kind === 'ok' ? LEAVE_OK : LEAVE_ERROR;
			s.timers.push(setTimeout(function () {
				if (self.revLive(token) && self.rev().list === list) {
					replacement.classList.add('tq-rev__card--fading');
				}
			}, Math.max(0, delay - FADE)));
			s.timers.push(setTimeout(function () {
				if (self.revLive(token) && self.rev().list === list) {
					self.revRemove(replacement, id);
				}
			}, delay));
		};

		function indexOfCard(cards, id) {
			for (var i = 0; i < cards.length; i++) {
				if (cards[i] && cardId(cards[i]) === id) {
					return i;
				}
			}
			return -1;
		}

		/**
		 * Focuses the card that comes next after node (Pure.pickNext): a waiting card's comment box,
		 * else that card's name; stay: do not scroll to it. Returns false when no other card is left.
		 */
		App.prototype.revFocusNext = function (node, waitingOnly, stay) {
			var nodes = Array.prototype.slice.call(this.refs.revCards.querySelectorAll('.tq-rev__card'));
			var states = nodes.map(function (n) {
				return n.classList.contains('tq-rev__card--leaving') ? null : n.getAttribute('data-tq-state');
			});
			var pick = Pure.pickNext(states, nodes.indexOf(node));
			if (!pick || (waitingOnly && !pick.waiting)) {
				return false;
			}
			var target = nodes[pick.index].querySelector(pick.waiting ? 'textarea' : '.tq-rev__name');
			if (!target) {
				return false;
			}
			if (!stay) {
				this.revScrollTo(nodes[pick.index]);
			}
			target.focus({ preventScroll: true });
			return true;
		};

		/** Scrolls a card to the top of the screen, below the sticky top bar (its height varies). */
		App.prototype.revScrollTo = function (node) {
			if (!node || !node.scrollIntoView) {
				return;
			}
			node.scrollIntoView({ block: 'start' });
			var bar = this.screen ? this.screen.querySelector('.tq-topbar') : null;
			if (bar && this.screen) {
				var overlap = bar.getBoundingClientRect().bottom + 12 - node.getBoundingClientRect().top;
				if (overlap > 0) {
					this.screen.scrollTop -= overlap;
				}
			}
		};

		/** Takes a reviewed card off the list it no longer belongs to, keeping the page still. */
		App.prototype.revRemove = function (node, id) {
			var s = this.rev();
			var list = s.list;
			var i = indexOfCard(list.cards, id);
			if (i >= 0 && !Pure.matches(list.filter, list.cards[i])) {
				list.cards.splice(i, 1);
				list.total = Math.max(0, list.total - 1);
				list.pages = Math.max(1, Math.ceil(list.total / list.per_page));
			}
			var active = document.activeElement;
			var hadFocus = !active || active === document.body || node.contains(active);
			var anchor = !hadFocus && this.refs.revCards.contains(active) ? active : null;
			var before = anchor ? anchor.getBoundingClientRect().top : 0;
			if (node.parentNode) {
				node.parentNode.removeChild(node);
			}
			if (anchor && this.screen) {
				this.screen.scrollTop += anchor.getBoundingClientRect().top - before;
			}
			this.revPaintShowing();
			this.revPaintPager();
			var focus = null;
			if (!list.cards.length) {
				if (list.total > 0) {
					// This page is empty but later pages are not: load the page again to fill it.
					this.revRefresh(s.token, hadFocus ? 'showing' : null);
					return;
				}
				this.refs.revCards.textContent = '';
				focus = this.revPaintEmpty();
			} else if (hadFocus) {
				var rest = this.refs.revCards.querySelectorAll('.tq-rev__card');
				var near = rest[Math.min(Math.max(i, 0), rest.length - 1)];
				focus = (near && near.querySelector('textarea, .tq-rev__name')) || this.refs.revShowing;
			}
			if (focus && hadFocus) {
				focus.focus();
			}
		};

		/** New counts for one item after a review: item list, chips and metrics. */
		App.prototype.revCounts = function (key, counts) {
			var s = this.rev();
			if (!counts) {
				return;
			}
			if (s.overview) {
				s.overview.items.forEach(function (item) {
					if (item.key === key) {
						item.counts = counts;
					}
				});
				this.revPaintOverview();
			}
			if (s.list && s.list.key === key && this.refs.revFilters) {
				s.list.counts = counts;
				var r = this.t.review || {};
				var steps = this.tsOn();
				var names = steps ? (this.tsW().filters || {}) : (r.filters || {});
				Array.prototype.forEach.call(this.refs.revFilters.querySelectorAll('[data-tq-rev-filter]'), function (button) {
					var filter = button.getAttribute('data-tq-rev-filter');
					button.textContent = fmt(r.filterCount, names[filter] || filter, steps ? (counts[filter] || 0) : Pure.filterCount(counts, filter));
				});
			}
		};

		/* ---------------- One learner card ---------------- */

		/**
		 * ctx: { index, onReviewed(freshCard|null, node, flashText, kind 'ok'|'error'), learnerView }
		 */
		App.prototype.revCard = function (card, ctx) {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var id = cardId(card);
			var base = 'tq-rev-' + card.key + '-' + card.user_id;
			var node = el('article', { className: 'tq-rev__card tq-rev__card--' + card.state, 'aria-labelledby': base + '-name', 'data-tq-card-index': ctx.learnerView ? null : String(ctx.index), 'data-tq-card': id, 'data-tq-state': card.state });

			var meta = [];
			if (card.submitted_at) {
				meta.push(fmt(r.submittedAt, localDate(card.submitted_at)));
			}
			if (card.revision_no > 1) {
				meta.push(fmt(r.attempt, card.revision_no));
			}
			var head = el('header', { className: 'tq-rev__card-head' }, [
				el('div', { className: 'tq-rev__who' }, [
					el('h4', { id: base + '-name', className: 'tq-rev__name', tabindex: '-1', text: ctx.learnerView ? this.revItemTitle(card.key) : card.name }),
					meta.length ? el('p', { className: 'tq-rev__meta', text: meta.join(' · ') }) : null
				]),
				this.revPill(card.state),
				card.draft ? el('span', { className: 'tq-rev__pill tq-rev__pill--draft', text: r.draftInProgress }) : null,
				ctx.learnerView || ctx.leaving ? null : el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__open', text: r.openLearner, 'aria-label': r.openLearner.replace(/\s*→\s*$/, '') + ': ' + card.name, onclick: function (event) {
					var opener = event.currentTarget;
					self.teacherGuard(function () {
						self.goTo('learner-' + card.user_id);
					}, opener);
				} })
			]);
			node.appendChild(head);

			if (ctx.leaving) {
				// 0.5.1: a card leaving its filter shows its message only, no buttons, until it goes.
				var gone = s.flash[id];
				node.appendChild(el('p', { className: 'tq-rev__flash tq-rev__flash--' + (gone ? gone.kind : 'ok'), tabindex: '-1', text: gone ? gone.text : '' }));
				return node;
			}

			if (card.state === 'not_started') {
				node.appendChild(el('div', { className: 'tq-rev__waiting' }, [
					el('b', { text: r.waitingTitle }),
					el('p', { text: r.waitingText })
				]));
				return node;
			}

			node.appendChild(this.revSubmission(card, base));
			if (this.tsOn() && card.steps) {
				// 0.9.0: one decision per step; the item-level history stays below, folded.
				node.appendChild(this.tsSteps(card, base, node, ctx));
				var past = el('details', { className: 'tq-step__history' }, [el('summary', { text: r.conversation })]);
				past.appendChild(this.revHistory(card));
				node.appendChild(past);
				return node;
			}
			node.appendChild(this.revHistory(card));

			var flash = s.flash[id];
			var flashNode = el('p', { className: 'tq-rev__flash' + (flash ? ' tq-rev__flash--' + flash.kind : ''), role: 'status', tabindex: '-1', text: flash ? flash.text : '' });
			if (card.state === 'submitted') {
				node.appendChild(this.revBox(card, base, ['verify', 'revise'], node, ctx, flashNode));
			} else if (card.state === 'verified') {
				node.appendChild(this.revReopen(card, base, node, ctx, flashNode));
			} else if (card.state === 'revision') {
				node.appendChild(el('p', { className: 'tq-rev__note', text: r.revisionWait }));
			}
			node.appendChild(flashNode);
			return node;
		};

		/** The submitted answers, drawn read-only as on the learner screen. */
		App.prototype.revSubmission = function (card, base) {
			var r = this.t.review || {};
			var p = this.t.project || {};
			var self = this;
			var box = el('section', { className: 'tq-rev__submission', 'aria-label': r.submission });
			box.appendChild(el('h5', { className: 'tq-rev__h5', text: r.submission }));
			var v3 = /^activity-/.test(card.key) && card.content_version === 3 && !!this.revSubmission3 && !!this.activityContent;
			// 0.6.0: each submission is drawn with its own version (version 1 has the version 2 shape).
			var values = v3 ? null : (/^activity-/.test(card.key) && this.normalizeV2 ? this.normalizeV2(card.response || {}) : this.normalize(card.key, card.response || {}));
			var problem = el('p', { className: 'tq-rev__file-msg', role: 'status' });

			function prompt(label, text) {
				return el('div', { className: 'tq-rev__prompt' }, [
					el('b', { text: label }),
					el('p', { className: 'tq-rev__answer' + (isBlank(text) ? ' tq-rev__answer--none' : ''), text: isBlank(text) ? r.notAnswered : text })
				]);
			}
			function fileButton(file, label) {
				return el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__file', onclick: function () {
					self.revDownload(file, problem);
				} }, [label, el('span', { className: 'tq-rev__file-name', text: ' ' + file.name + ' (' + sizeText(file.size) + ')' })]);
			}

			if (v3) {
				this.a3ver = Number(card.content_version_id || 0); // 0.15.0: the submission's own questions.
				try {
					this.revSubmission3(card, box, prompt);
				} finally {
					this.a3ver = 0;
				}
			} else if (/^activity-/.test(card.key)) {
				var a = ((this.activityV2 ? this.activityV2(card.key) : this.activity(card.key)) || { data: {} }).data;
				(a.questions || []).slice(0, 2).forEach(function (q, i) {
					box.appendChild(prompt(q.text, values.answers[i]));
				});
				box.appendChild(prompt(r.evidence, values.evidence));
				var route = el('div', { className: 'tq-rev__route' }, el('b', { text: r.route }));
				if (values.route.length) {
					route.appendChild(el('ol', { className: 'tq-rev__blocks' }, [el('li', { className: 'tq-route__block tq-route__block--start', text: this.t.whenStarted })].concat(values.route.map(function (block) {
						return el('li', { className: 'tq-route__block tq-route__block--' + block.type, text: self.blockText(block) });
					}))));
					var drawing = el('div', { className: 'tq-route__drawing tq-rev__drawing' });
					var result = el('p', { className: 'tq-route__result' });
					this.drawRoute(drawing, result, window.TQRouteMath.run(values.route));
					route.appendChild(el('div', { className: 'tq-rev__map' }, [drawing, result]));
				} else {
					route.appendChild(el('p', { className: 'tq-rev__answer tq-rev__answer--none', text: r.noRoute }));
				}
				box.appendChild(route);
			} else {
				var info = this.stageInfo(card.key);
				var d = info ? info.data : {};
				if (typeof values.text === 'string') {
					box.appendChild(prompt(d.label || r.stageResponse, values.text));
				}
				if (Array.isArray(values.route)) {
					var plan = el('div', { className: 'tq-rev__route' }, el('b', { text: r.route }));
					var drawingP = el('div', { className: 'tq-proj__drawing tq-rev__drawing' });
					this.castleMap(values.route, true).forEach(function (n) {
						drawingP.appendChild(n);
					});
					append(plan, [el('div', { className: 'tq-rev__map tq-rev__map--castle' }, [drawingP, this.stepList(values.route, false)])]);
					box.appendChild(plan);
				}
				if (Array.isArray(values.blocks)) {
					box.appendChild(el('div', { className: 'tq-rev__route' }, [el('b', { text: r.route }), this.stepList(values.blocks, false)]));
				}
				if (Array.isArray(values.tests)) {
					var files = card.files || {};
					values.tests.forEach(function (test, j) {
						var result = test.r === 'worked' ? p.worked : (test.r === 'improve' ? p.improve : p.testDraft);
						var testBox = el('div', { className: 'tq-rev__prompt tq-rev__test' }, el('b', { text: fmt(p.testHead, j + 1, result) }));
						(p.prompts || []).forEach(function (q, i) {
							var text = test.a[i];
							if (i === 3 && test.r === 'worked' && isBlank(text)) {
								text = p.noChange;
							}
							testBox.appendChild(el('p', { className: 'tq-rev__q', text: q }));
							testBox.appendChild(el('p', { className: 'tq-rev__answer' + (isBlank(text) ? ' tq-rev__answer--none' : ''), text: isBlank(text) ? r.notAnswered : text }));
						});
						var file = files['x-' + test.id];
						if (file) {
							testBox.appendChild(fileButton(file, fmt(r.testFile, j + 1, '').replace(/\s*·\s*$/, '') + ' ·'));
						}
						box.appendChild(testBox);
					});
					if (!values.tests.length) {
						box.appendChild(el('p', { className: 'tq-rev__answer tq-rev__answer--none', text: r.notAnswered }));
					}
				}
			}
			if (card.file) {
				box.appendChild(el('div', { className: 'tq-rev__files' }, fileButton(card.file, r.evidenceFile)));
			}
			box.appendChild(problem);
			return box;
		};

		/**
		 * 0.6.0: a version 3 submission in the learner's three steps: predictions and reasons,
		 * the test results, then the instructions (route preview or home map) or the chosen turn.
		 * Labels only: nothing here says which answer is expected.
		 */
		App.prototype.revSubmission3 = function (card, box, prompt) {
			var r = this.t.review || {};
			var w = r.v3 || {};
			var a3 = this.t.act3 || {};
			var steps = a3.steps || ['Predict', 'Test my prediction', 'Check my understanding'];
			var d = this.act3Def(card.key);
			if (!d) {
				box.appendChild(el('p', { className: 'tq-rev__answer tq-rev__answer--none', text: r.notAnswered }));
				return;
			}
			var labels = this.act3Labels();
			var v = window.TQActivity3.pure.normalize(d.flow, card.response || {}, d, labels);
			var self = this;
			function step(n) {
				return el('h6', { className: 'tq-rev__step', text: (n + 1) + ' · ' + steps[n] });
			}
			function line(name, value) {
				return el('p', { className: 'tq-rev__kv' }, [el('b', { text: name + (/[?:]$/.test(name) ? ' ' : ': ') }), el('span', { className: value ? '' : 'tq-rev__answer--none', text: value || r.notAnswered })]);
			}
			function blocksList(list, first) {
				if (!list.length) {
					return el('p', { className: 'tq-rev__answer tq-rev__answer--none', text: r.notAnswered });
				}
				return el('ol', { className: 'tq-a3__blocks tq-rev__a3blocks' }, list.map(function (b, i) {
					return el('li', { className: 'tq-a3__block' + (/^turn_/.test(b.op) ? ' tq-a3__block--turn' : ''), text: (first + i) + '. ' + self.act3BlockText(d, b) });
				}));
			}
			var wrap = el('div', { className: 'tq-a3 tq-rev__a3' });
			// Step 1.
			wrap.appendChild(step(0));
			if (d.flow === 'turns') {
				d.trials.forEach(function (trial, i) {
					wrap.appendChild(el('div', { className: 'tq-a3__note tq-rev__a3note' }, [
						el('b', { text: (i + 1) + '. ' + trial.label }),
						el('span', { text: (w.prediction || 'Prediction') + ' · ' + (self.act3Label(labels.dirs, v.p[i]) || '—') }),
						el('span', { text: (w.result || 'Result') + ' · ' + (self.act3Label(labels.dirs, v.t[i]) || '—') })
					]));
					wrap.appendChild(prompt((w.why || 'Why') + ' (' + (i + 1) + ')', v.why[i]));
				});
			} else {
				wrap.appendChild(el('div', { className: 'tq-a3__code' }, [
					el('b', { text: (d.program && d.program.title) || '' }),
					blocksList((d.program && d.program.blocks) || [], 1)
				]));
				wrap.appendChild(el('p', { className: 'tq-rev__q', text: d.predict.prompt }));
				if (d.flow === 'grid') {
					wrap.appendChild(this.act3MiniGrid(d, v.point));
					wrap.appendChild(line(w.facing || 'Facing', this.act3Label(labels.dirs, v.pred)));
				} else {
					wrap.appendChild(line(w.prediction || 'Prediction', this.act3Label(d.predict.options, v.pred)));
				}
				wrap.appendChild(prompt(a3.reason || 'Why do you think so?', v.reason));
			}
			// Step 2.
			wrap.appendChild(step(1));
			if (d.flow !== 'turns') {
				wrap.appendChild(line(w.ran || 'Ran in VEXcode VR', v.ran ? (w.yes || 'Yes') : ''));
				wrap.appendChild(line(d.test.where_label, this.act3Label(d.test.where, v.where)));
				wrap.appendChild(line(d.test.face_label, this.act3Label(labels.dirs, v.face)));
			}
			if (d.flow === 'turns' && this.act3MatchTable) {
				// 0.15.0: worked out from the predictions and observations (an old stored answer is never shown).
				wrap.appendChild(this.act3MatchTable(d, v, { teacher: true }));
			} else {
				wrap.appendChild(line(d.test.match_label, this.act3Label(d.test.match, v.match)));
			}
			wrap.appendChild(prompt(d.test.why, v.explain));
			// Step 3.
			wrap.appendChild(step(2));
			if (d.flow === 'turns') {
				wrap.appendChild(line(d.apply.question, this.act3Label(d.apply.choices, v.pick)));
			} else {
				wrap.appendChild(el('p', { className: 'tq-rev__q', text: d.apply.prompt }));
				wrap.appendChild(blocksList(v.blocks, d.apply.first || 1));
				var drawing = el('div', { className: 'tq-rev__a3map' });
				var complete = v.blocks.length && v.blocks.every(function (b) {
					return b.op && b.v !== null;
				});
				if (d.flow === 'grid') {
					this.act3DrawMap(drawing, d, v.blocks, 'tq-rev-sq-' + (card.item_id || 0));
					wrap.appendChild(drawing);
				} else if (complete) {
					this.act3DrawRoute(drawing, d, v.blocks);
					wrap.appendChild(drawing);
				}
			}
			box.appendChild(wrap);
		};

		App.prototype.revDownload = function (file, msg) {
			var r = this.t.review || {};
			msg.textContent = '';
			fetch(this.cfg.restUrl + 'files/' + file.id, {
				credentials: 'same-origin',
				cache: 'no-store',
				headers: { 'X-WP-Nonce': this.nonce }
			}).then(function (response) {
				if (!response.ok) {
					throw new Error('download');
				}
				return response.blob();
			}).then(function (blob) {
				var url = URL.createObjectURL(blob);
				var link = el('a', { href: url, download: file.name, hidden: true });
				document.body.appendChild(link);
				link.click();
				link.parentNode.removeChild(link);
				setTimeout(function () {
					URL.revokeObjectURL(url);
				}, 10000);
			}).catch(function () {
				msg.textContent = r.fileFailed;
			});
		};

		/** "Conversation on this item": every review, oldest first (V1.5 bubbles). */
		App.prototype.revHistory = function (card) {
			var self = this;
			var r = this.t.review || {};
			var names = this.t.decisionNames || {};
			var box = el('section', { className: 'tq-rev__history', 'aria-label': r.conversation });
			box.appendChild(el('h5', { className: 'tq-rev__h5', text: r.conversation }));
			if (!card.reviews || !card.reviews.length) {
				box.appendChild(el('p', { className: 'tq-rev__muted', text: r.noComments }));
				return box;
			}
			box.appendChild(el('ol', { className: 'tq-rev__bubbles' }, card.reviews.map(function (review) {
				var w = self.tsW ? self.tsW() : {};
				var decision = names[review.decision] || (review.decision === 'clarify' ? w.clarify : '') || review.decision;
				var stepName = review.step ? ((w.names || {})[review.step] || review.step) : '';
				var who = [review.reviewer || r.teacher, stepName, decision, review.created_at ? localDate(review.created_at) : ''].filter(Boolean).join(' · ');
				return el('li', { className: 'tq-rev__bubble tq-rev__bubble--' + review.decision }, [
					el('small', { text: who }),
					review.comment ? el('p', { text: review.comment }) : null
				]);
			})));
			return box;
		};

		/** The review box: comment, then the decision buttons. */
		App.prototype.revBox = function (card, base, decisions, node, ctx, flashNode, onCancel) {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var id = cardId(card);
			var max = (this.cfg.review && this.cfg.review.maxComment) || 2000;
			var areaId = base + '-comment';
			var area = el('textarea', { id: areaId, className: 'tq-work__text tq-rev__comment', rows: '3', maxlength: String(max), placeholder: r.commentHint, 'aria-describedby': base + '-note' });
			area.value = s.drafts[id] || '';
			area.addEventListener('input', function () {
				s.drafts[id] = area.value;
			});
			var buttons = decisions.map(function (decision) {
				var label = decision === 'verify' ? r.verify : (decision === 'revise' ? r.revise : r.reopenConfirm);
				var cls = decision === 'verify' ? ' tq-work__btn--cyan tq-rev__verify' : (decision === 'revise' ? ' tq-rev__revise' : ' tq-rev__reopen-send');
				return el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm' + cls, 'data-tq-decision': decision, text: label });
			});
			if (onCancel) {
				buttons.push(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: r.cancel, onclick: onCancel }));
			}
			buttons.forEach(function (button) {
				var decision = button.getAttribute('data-tq-decision');
				if (decision) {
					button.addEventListener('click', function () {
						self.revSend(card, decision, area, buttons, flashNode, node, ctx);
					});
				}
			});
			return el('div', { className: 'tq-rev__box' }, [
				el('label', { className: 'tq-rev__label', 'for': areaId, text: r.commentLabel }),
				area,
				el('p', { className: 'tq-rev__note', id: base + '-note', text: decisions.indexOf('reopen') >= 0 ? r.reopenNote : r.commentNote }),
				el('div', { className: 'tq-rev__actions' }, buttons)
			]);
		};

		/** Verified work: "Reopen for revision" opens a comment box (comment required). */
		App.prototype.revReopen = function (card, base, node, ctx, flashNode) {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var id = cardId(card);
			var holder = el('div', { className: 'tq-rev__reopen' });
			function paint(open, focus) {
				holder.textContent = '';
				if (!open) {
					var button = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__reopen-btn', text: r.reopen, 'aria-expanded': 'false', onclick: function () {
						s.reopen[id] = true;
						paint(true, true);
					} });
					holder.appendChild(button);
					if (focus) {
						button.focus();
					}
					return;
				}
				holder.appendChild(self.revBox(card, base, ['reopen'], node, ctx, flashNode, function () {
					delete s.reopen[id];
					delete s.drafts[id];
					paint(false, true);
				}));
				if (focus) {
					holder.querySelector('textarea').focus();
				}
			}
			paint(!!s.reopen[id], false);
			return holder;
		};

		App.prototype.revSend = function (card, decision, area, buttons, flashNode, node, ctx) {
			var self = this;
			var r = this.t.review || {};
			var s = this.rev();
			var id = cardId(card);
			var comment = area.value;
			flashNode.className = 'tq-rev__flash';
			if (Pure.needsComment(decision) && isBlank(comment)) {
				flashNode.textContent = r.needComment;
				flashNode.className = 'tq-rev__flash tq-rev__flash--error';
				area.setAttribute('aria-invalid', 'true');
				area.focus();
				return;
			}
			area.removeAttribute('aria-invalid');
			buttons.forEach(function (button) {
				button.disabled = true;
			});
			area.readOnly = true;
			flashNode.textContent = r.saving;
			var body = { decision: decision, comment: comment, lock_version: card.lock_version, submission_id: card.submission_id };
			function restore() {
				buttons.forEach(function (button) {
					button.disabled = false;
				});
				area.readOnly = false;
			}
			this.api('POST', 'items/' + card.item_id + '/review', body).then(function (res) {
				var data = res.json && res.json.data;
				if (res.status === 200 && res.json && res.json.card) {
					delete s.drafts[id];
					delete s.reopen[id];
					self.revCounts(card.key, res.json.counts);
					var shared = res.json.card.state === 'verified' ? r.sharedVerified : r.sharedRevision;
					ctx.onReviewed(res.json.card, node, fmt(shared, card.name), 'ok');
					return;
				}
				if (res.status === 409 && data && data.card) {
					self.revCounts(card.key, data.counts);
					if (data.card.state !== card.state) {
						delete s.reopen[id];
						delete s.drafts[id]; // The comment was for a state that no longer exists.
					}
					ctx.onReviewed(data.card, node, res.json.code === 'tq_not_reviewable' ? r.notReviewable : r.conflict, 'error');
					return;
				}
				restore();
				var text = r.failed;
				if (res.status === 422) {
					var fields = (data && data.fields) || [];
					text = fields.indexOf('comment') >= 0 ? (isBlank(comment) ? r.needComment : r.tooLong) : r.failed;
					area.focus();
				} else if (res.status === 401 || res.status === 403) {
					text = r.signIn;
				} else if (res.status === 404) {
					text = r.gone;
				}
				flashNode.textContent = text;
				flashNode.className = 'tq-rev__flash tq-rev__flash--error';
			}, function () {
				restore();
				flashNode.textContent = r.failed;
				flashNode.className = 'tq-rev__flash tq-rev__flash--error';
			});
		};

		/* ---------------- Per-learner view ---------------- */

		App.prototype.renderLearnerView = function (userId, token) {
			var self = this;
			var r = this.t.review || {};
			var bar = this.cfg.topbar || {};
			var inner = el('div', { className: 'tq-work__inner tq-rev tq-rev--learner' });
			inner.appendChild(el('nav', { className: 'tq-rev__back' }, el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: r.backToItems, onclick: function (event) {
				var opener = event.currentTarget;
				self.teacherGuard(function () {
					self.rev().keep = true;
					self.goTo('teacher');
				}, opener);
			} })));
			var head = this.revHead(r.learnerEyebrow, r.loading, '');
			inner.appendChild(head);
			this.refs.revLearner = el('div', { className: 'tq-rev__learner' });
			inner.appendChild(this.refs.revLearner);

			this.api('GET', this.revPath('/learners/' + userId)).then(function (res) {
				if (res.status !== 200 || !res.json || !Array.isArray(res.json.items)) {
					throw res;
				}
				if (!self.revLive(token)) {
					return;
				}
				self.refs.title.textContent = '';
				append(self.refs.title, [el('span', { 'aria-hidden': 'true', text: '👩‍🏫 ' }), document.createTextNode(fmt(r.learnerTitle, res.json.name, bar.chapter || ''))]);
				self.revPaintLearner(res.json, token);
			}).catch(function (err) {
				if (self.revLive(token)) {
					self.revFailed(err, token);
				}
			});
			return inner;
		};

		App.prototype.revPaintLearner = function (data, token) {
			var self = this;
			var r = this.t.review || {};
			var host = this.refs.revLearner;
			var c = data.counts;
			host.textContent = '';
			host.appendChild(el('section', { className: 'tq-rev__panel tq-rev__panel--metrics', 'aria-label': r.learnerEyebrow }, el('ul', { className: 'tq-rev__metrics tq-rev__metrics--two' }, [
				el('li', { className: 'tq-rev__metric' }, [el('strong', { text: c.activities_verified + '/' + c.activities_total }), el('span', { text: r.metricActivities })]),
				el('li', { className: 'tq-rev__metric' }, [el('strong', { text: c.stages_verified + '/' + c.stages_total }), el('span', { text: r.metricStages })])
			])));
			var acts = data.items.filter(function (item) {
				return /^activity-/.test(item.key);
			});
			var stages = data.items.filter(function (item) {
				return STAGE_RE.test(item.key);
			});
			[[acts, '📘 ', fmt(r.learnSection, acts.length)], [stages, '🧭 ', fmt(r.projectSection, stages.length)]].forEach(function (group) {
				if (!group[0].length) {
					return;
				}
				host.appendChild(el('section', { className: 'tq-rev__panel' }, [
					el('h3', { className: 'tq-rev__h3' }, [el('span', { 'aria-hidden': 'true', text: group[1] }), group[2]]),
					el('ul', { className: 'tq-rev__rows' }, group[0].map(function (item) {
						return self.revRow(data, item, token);
					}))
				]));
			});
		};

		/** V1.5 teacher row: title, status, "Review →" opening the inline card below. */
		App.prototype.revRow = function (data, item, token) {
			var self = this;
			var r = this.t.review || {};
			var states = r.states || {};
			var li = el('li', { className: 'tq-rev__row-wrap' });
			var slot = el('div', { className: 'tq-rev__row-card', hidden: true, id: 'tq-rev-row-' + item.key });
			var status = el('span', { className: 'tq-rev__row-status', text: (states[item.state] || item.state) + (item.draft ? ' · ' + r.draftInProgress : '') });
			var button = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__row-btn', text: r.reviewRow, 'aria-expanded': 'false', 'aria-controls': slot.id, 'aria-label': r.reviewRow.replace(/\s*→\s*$/, '') + ': ' + this.revItemTitle(item.key) });
			button.addEventListener('click', function () {
				if (!slot.hidden) {
					self.teacherGuard(function () {
						slot.hidden = true;
						slot.textContent = '';
						button.setAttribute('aria-expanded', 'false');
						button.textContent = r.reviewRow;
					}, button);
					return;
				}
				slot.hidden = false;
				button.setAttribute('aria-expanded', 'true');
				button.textContent = r.hideRow;
				slot.textContent = '';
				slot.appendChild(el('p', { className: 'tq-rev__muted', text: r.loading }));
				self.revLoadRowCard(data.user_id, item.key, slot, status, token);
			});
			li.appendChild(el('div', { className: 'tq-rev__row tq-rev__row--' + item.state }, [
				el('div', { className: 'tq-rev__row-text' }, [el('b', { text: this.revItemTitle(item.key) }), status]),
				button
			]));
			li.appendChild(slot);
			return li;
		};

		App.prototype.revLoadRowCard = function (userId, key, slot, status, token) {
			var self = this;
			var r = this.t.review || {};
			var states = r.states || {};
			this.api('GET', this.revPath('/items/' + encodeURIComponent(key) + '?learner=' + userId)).then(function (res) {
				if (res.status !== 200 || !res.json || !Array.isArray(res.json.cards) || !res.json.cards.length) {
					throw res;
				}
				if (!self.revLive(token)) {
					return;
				}
				var put = function (card, node, flash, kind) {
					var s = self.rev();
					if (flash) {
						s.flash[cardId(card)] = { text: flash, kind: kind };
					}
					var fresh = self.revCard(card, { learnerView: true, onReviewed: function (f, n, fl, k) {
						put(f || card, n, fl, k);
					} });
					delete s.flash[cardId(card)];
					Object.keys(s.flash).forEach(function (key) {
						if (key.indexOf(cardId(card) + ':') === 0) {
							delete s.flash[key]; // 0.9.0: step messages, shown once.
						}
					});
					status.textContent = (states[card.state] || card.state) + (card.draft ? ' · ' + r.draftInProgress : '');
					if (node && node.parentNode) {
						node.parentNode.replaceChild(fresh, node);
					} else {
						slot.textContent = '';
						slot.appendChild(fresh);
					}
					if (flash) {
						var f = fresh.querySelector('.tq-rev__flash');
						if (f) {
							f.focus();
						}
					}
				};
				put(res.json.cards[0], null, '', 'ok');
				var area = slot.querySelector('textarea');
				if (area) {
					area.focus();
				}
			}).catch(function (err) {
				if (!self.revLive(token)) {
					return;
				}
				var code = err && err.status;
				slot.textContent = '';
				slot.appendChild(el('p', { className: 'tq-rev__problem', role: 'alert', text: code === 401 || code === 403 ? r.signIn : (code === 404 ? r.gone : r.loadFailed) }));
			});
		};

		/* ---------------- 0.9.0: step reviews and the teacher workspace ---------------- */

		App.prototype.tsOn = function () {
			return !!(this.cfg.review && this.cfg.review.steps);
		};

		App.prototype.tsW = function () {
			return (this.t && this.t.steps) || {};
		};

		/** "5 min ago", with the full date for the title attribute. */
		App.prototype.tsWhen = function (iso) {
			return el('time', { className: 'tq-ts-when', dateTime: iso || '', title: iso ? localDate(iso) : '', text: Pure.relTime(iso, Date.now(), this.tsW()) });
		};

		App.prototype.tsHead = function (titleText, intro, back, noEyebrow) {
			var self = this;
			var w = this.tsW();
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-ts-title', tabindex: '-1', text: titleText });
			this.refs.title = title;
			return el('header', { className: 'tq-ts-head' }, [
				back ? el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-ts-back', text: w.backOverview, onclick: function (event) {
					var opener = event.currentTarget;
					self.teacherGuard(function () {
						self.goTo('teacher');
					}, opener);
				} }) : null,
				noEyebrow ? null : el('span', { className: 'tq-rev__eyebrow', text: this.revEyebrow() }),
				title,
				intro ? el('p', { className: 'tq-rev__intro', 'data-tq-ts-intro': '', text: intro }) : null
			]);
		};

		App.prototype.tsPath = function (rest) {
			return 'chapters/' + this.cfg.chapterId + '/teacher' + rest;
		};

		/** The queue table (phones: a list, by CSS). */
		App.prototype.tsTable = function (rows) {
			var self = this;
			var w = this.tsW();
			if (!rows.length) {
				return el('p', { className: 'tq-ts-empty', text: w.emptyTab });
			}
			var body = el('tbody', null, rows.map(function (row) {
				var label = Pure.rowLabel(row, self.revItemNumber(row.key), w);
				var open = el('button', { type: 'button', className: 'tq-ts-rowbtn', 'data-tq-ts-row': row.key + ':' + row.user_id, text: row.name, 'aria-label': w.open + ': ' + row.name + ', ' + label, onclick: function () {
					self.tsOpenRow(row);
				} });
				return el('tr', { className: 'tq-ts-row' }, [
					el('td', { className: 'tq-ts-cell tq-ts-cell--who', 'data-label': w.colLearner }, open),
					el('td', { className: 'tq-ts-cell', 'data-label': w.colItem, text: label }),
					el('td', { className: 'tq-ts-cell tq-ts-cell--when', 'data-label': w.colWhen }, self.tsWhen(row.since))
				]);
			}));
			return el('table', { className: 'tq-ts-table' }, [
				el('thead', null, el('tr', null, [
					el('th', { scope: 'col', text: w.colLearner }),
					el('th', { scope: 'col', text: w.colItem }),
					el('th', { scope: 'col', text: w.colWhen })
				])),
				body
			]);
		};

		/** A queue row opens the item's step review for that learner. */
		App.prototype.tsOpenRow = function (row) {
			var s = this.rev();
			s.preset = { key: row.key, filter: Pure.tabFilter(row.tab), search: row.name };
			this.goTo('t-item-' + row.key);
		};

		/** Tabs with counts; onPick(tab, button). */
		App.prototype.tsTabs = function (counts, current, onPick) {
			var w = this.tsW();
			return el('div', { className: 'tq-ts-tabs', role: 'group', 'aria-label': w.attention }, ['ready', 'clarify', 'revise', 'replies'].map(function (tab) {
				var on = tab === current;
				var button = el('button', { type: 'button', className: 'tq-ts-tab' + (on ? ' tq-ts-tab--on' : ''), 'aria-pressed': on ? 'true' : 'false', 'data-tq-ts-tab': tab, text: Pure.tabLabel(tab, (counts || {})[tab] || 0, w) });
				button.addEventListener('click', function () {
					onPick(tab, button);
				});
				return button;
			}));
		};

		/* Overview (#tq-teacher) */
		App.prototype.tsOverview = function (token) {
			var self = this;
			var w = this.tsW();
			var r = this.t.review || {};
			var bar = this.cfg.topbar || {};
			var inner = el('div', { className: 'tq-work__inner tq-rev tq-ts tq-ts--overview' });
			var tsc = this.cfg.workspace && this.cfg.workspace.tshell;
			inner.appendChild(this.tsHead(w.overviewTitle, (tsc && tsc.title) || bar.chapter || '', false, true));
			var host = el('div', { className: 'tq-ts-body', 'aria-busy': 'true' }, el('p', { className: 'tq-rev__muted', text: r.loading }));
			inner.appendChild(host);
			this.refs.revCards = host;
			this.api('GET', this.tsPath('/overview')).then(function (res) {
				if (res.status !== 200 || !res.json || !res.json.tabs) {
					throw res;
				}
				if (self.revLive(token)) {
					self.tsPaintOverview(host, res.json);
				}
			}).catch(function (err) {
				if (self.revLive(token)) {
					self.revFailed(err, token);
				}
			});
			return inner;
		};

		/* Original line drawings (same as the teacher menu): currentColor on a tinted disc. */
		var TS_ICONS = {
			learners: 'M9 4a3.5 3.5 0 1 0 0 7 3.5 3.5 0 1 0 0-7 M2.5 20c1-3.6 3.5-5.4 6.5-5.4s5.5 1.8 6.5 5.4 M16 5a3 3 0 0 1 0 6 M18 14.8c1.8.6 3 2.4 3.5 5.2',
			acts: 'M6 3h9l4 4v14H6z M15 3v4h4 M9 12h7 M9 16h5',
			projects: 'M3 7h7l2 2h9v11H3z M3 7V5h6l2 2',
			exams: 'M5 3h14v18H5z M9 8h6 M9 12h6 M9 16h3'
		};
		var SVG_NS = 'http://www.w3.org/2000/svg';
		function svgEl(name, attrs) {
			var node = document.createElementNS(SVG_NS, name);
			Object.keys(attrs || {}).forEach(function (k) {
				node.setAttribute(k, attrs[k]);
			});
			return node;
		}
		function tsIcon(kind) {
			var svg = svgEl('svg', { viewBox: '0 0 24 24', width: '20', height: '20', fill: 'none', stroke: 'currentColor', 'stroke-width': '1.8', 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false' });
			svg.appendChild(svgEl('path', { d: TS_ICONS[kind] || '' }));
			return el('span', { className: 'tq-ts-card__icon tq-ts-card__icon--' + kind }, svg);
		}
		/** Ring: n of total, "Eligible" under the number. */
		function tsRing(n, total, label) {
			var pct = Pure.percent(n, total);
			var r = 54;
			var len = 2 * Math.PI * r;
			var svg = svgEl('svg', { viewBox: '0 0 128 128', width: '128', height: '128', 'aria-hidden': 'true', focusable: 'false', 'class': 'tq-ts-ring__svg' });
			svg.appendChild(svgEl('circle', { cx: '64', cy: '64', r: String(r), fill: 'none', 'stroke-width': '10', 'class': 'tq-ts-ring__track' }));
			svg.appendChild(svgEl('circle', { cx: '64', cy: '64', r: String(r), fill: 'none', 'stroke-width': '10', 'stroke-linecap': pct > 0 ? 'round' : 'butt', 'class': 'tq-ts-ring__fill', 'stroke-dasharray': (len * pct / 100).toFixed(1) + ' ' + len.toFixed(1), transform: 'rotate(-90 64 64)' }));
			return el('div', { className: 'tq-ts-ring', role: 'img', 'aria-label': n + ' / ' + total + ' ' + label }, [
				svg,
				el('span', { className: 'tq-ts-ring__text' }, [
					el('strong', { className: 'tq-ts-ring__num', text: n + ' / ' + total }),
					el('small', { className: 'tq-ts-ring__label', text: label })
				])
			]);
		}

		App.prototype.tsPaintOverview = function (host, o) {
			var self = this;
			var w = this.tsW();
			var s = this.rev();
			host.textContent = '';
			host.removeAttribute('aria-busy');
			// Subtitle: "Chapter 1 · Castle Explorer · N learners started".
			var intro = this.refs.title && this.refs.title.parentNode && this.refs.title.parentNode.querySelector('[data-tq-ts-intro]');
			if (intro && typeof o.started === 'number') {
				var ts = this.cfg.workspace && this.cfg.workspace.tshell;
				var chapter = (ts && ts.title) || (this.cfg.topbar || {}).chapter || '';
				intro.textContent = o.started === 1 ? fmt(w.overviewSubOne, chapter) : fmt(w.overviewSub, chapter, o.started);
			}
			function card(cls, label, value, total, sub, extra) {
				return el('li', { className: 'tq-ts-card tq-ts-card--' + cls }, [
					el('div', { className: 'tq-ts-card__top' }, [
						el('span', { className: 'tq-ts-card__label', text: label }),
						tsIcon(cls)
					]),
					el('p', { className: 'tq-ts-card__nums' }, [
						el('strong', { className: 'tq-ts-card__value', text: value }),
						total ? el('span', { className: 'tq-ts-card__of', text: '/ ' + total }) : null
					]),
					sub ? el('span', { className: 'tq-ts-card__sub', text: sub }) : null,
					extra || null
				]);
			}
			host.appendChild(el('ul', { className: 'tq-ts-cards', 'aria-label': w.overviewTitle }, [
				card('learners', w.cardLearners, String(o.learners), '', '', el('span', { className: 'tq-ts-card__link', 'aria-disabled': 'true' }, [w.roster + ' ', el('span', { className: 'tq-wh-tag tq-ts-soon', text: w.soon })])),
				card('acts', w.cardActs, String(o.activities_sent), String(o.activities_possible), w.subActs),
				o.has_project ? card('projects', w.cardProjects, String(o.projects_sent), String(o.learners), w.subProjects) : card('projects', w.cardProjects, '–', '', w.comingSoon),
				card('exams', w.cardExams, '–', '', w.comingSoon)
			]));

			// Needs my attention.
			var tab = s.tsTab || 'ready';
			var tableHost = el('div', { className: 'tq-ts-tablewrap' });
			var tabsHost = el('div');
			var paint = function () {
				tabsHost.textContent = '';
				tabsHost.appendChild(self.tsTabs(o.tabs, tab, function (pick) {
					tab = pick;
					s.tsTab = pick;
					paint();
					var b = tabsHost.querySelector('[data-tq-ts-tab="' + pick + '"]');
					if (b) {
						b.focus();
					}
				}));
				tableHost.textContent = '';
				tableHost.appendChild(self.tsTable((o.preview && o.preview[tab]) || []));
			};
			paint();
			host.appendChild(el('section', { className: 'tq-ts-panel tq-ts-panel--attention', 'aria-labelledby': 'tq-ts-att' }, [
				el('div', { className: 'tq-ts-panel__head' }, [
					el('h3', { id: 'tq-ts-att', className: 'tq-ts-h3', text: w.attention }),
					el('a', { className: 'tq-work__btn tq-work__btn--sm tq-ts-viewq', href: '#tq-t-activities', text: w.viewQueue, onclick: function () {
						s.tsTab = tab;
					} })
				]),
				tabsHost,
				tableHost
			]));

			// Chapter progress.
			var bars = [[w.barActs, o.activities_verified, false]];
			if (o.has_project) {
				bars.push([w.barProjects, o.projects_verified, false]);
			}
			// 0.14.1: o.badges is sent only while badges are on; "Soon" otherwise.
			bars.push([w.barExams, 0, true], typeof o.badges === 'number' ? [w.barBadges, o.badges, false] : [w.barBadges, 0, true]);
			host.appendChild(el('section', { className: 'tq-ts-panel tq-ts-panel--progress', 'aria-labelledby': 'tq-ts-prog' }, [
				el('h3', { id: 'tq-ts-prog', className: 'tq-ts-h3', text: w.progress }),
				el('p', { className: 'tq-ts-meeting' }, w.meeting),
				tsRing(o.meeting, o.learners, w.eligible),
				el('ul', { className: 'tq-ts-bars' }, bars.map(function (b) {
					var pct = Pure.percent(b[1], o.learners);
					return el('li', { className: 'tq-ts-bar' + (b[2] ? ' tq-ts-bar--soon' : '') }, [
						el('span', { className: 'tq-ts-bar__label', text: b[0] }),
						b[2] ? el('span', { className: 'tq-wh-tag tq-ts-soon', text: w.soon }) : el('span', { className: 'tq-ts-bar__num', text: b[1] + '/' + o.learners }),
						b[2] ? null : el('span', { className: 'tq-ts-bar__track', role: 'img', 'aria-label': b[1] + '/' + o.learners }, el('span', { className: 'tq-ts-bar__fill', style: 'width:' + pct + '%' }))
					]);
				}))
			]));

			// Review by task.
			var keys = o.keys || [];
			var tasks = keys.filter(function (k) {
				return /^activity-/.test(k);
			}).map(function (k) {
				return [self.revItemTitle(k), '#tq-t-item-' + k, ''];
			});
			if (o.has_project) {
				var firstStage = keys.filter(function (k) {
					return STAGE_RE.test(k);
				})[0];
				if (firstStage) {
					tasks.push([w.taskStages, '#tq-t-item-' + firstStage, '']);
				}
			}
			tasks.push([w.taskWritten, '#tq-t-written', w.taskWrittenSub]);
			host.appendChild(el('section', { className: 'tq-ts-panel tq-ts-panel--tasks', 'aria-labelledby': 'tq-ts-task' }, [
				el('h3', { id: 'tq-ts-task', className: 'tq-ts-h3', text: w.byTask }),
				el('ul', { className: 'tq-ts-tasks' }, tasks.map(function (t) {
					return el('li', null, el('a', { className: 'tq-ts-task', href: t[1] }, [el('b', { text: t[0] }), t[2] ? el('span', { text: t[2] }) : null]));
				}))
			]));
		};

		/* Activities / My projects (#tq-t-activities, #tq-t-projects) */
		App.prototype.tsQueue = function (kind, token) {
			var self = this;
			var w = this.tsW();
			var r = this.t.review || {};
			var s = this.rev();
			var inner = el('div', { className: 'tq-work__inner tq-rev tq-ts tq-ts--queue' });
			inner.appendChild(this.tsHead(kind === 'stage' ? w.projects : w.activities, w.queueIntro, true));
			var tabsHost = el('div');
			var host = el('div', { className: 'tq-ts-tablewrap', 'aria-live': 'polite' });
			var pager = el('nav', { className: 'tq-rev__pager', 'aria-label': r.pagesLabel });
			inner.appendChild(el('section', { className: 'tq-ts-panel' }, [tabsHost, host, pager]));
			this.refs.revCards = host;
			var state = { tab: s.tsTab || 'ready', page: 1 };
			var load = function (focusTab) {
				host.setAttribute('aria-busy', 'true');
				self.api('GET', self.tsPath('/queue?kind=' + kind + '&tab=' + encodeURIComponent(state.tab) + '&page=' + state.page)).then(function (res) {
					if (res.status !== 200 || !res.json || !Array.isArray(res.json.rows)) {
						throw res;
					}
					if (!self.revLive(token)) {
						return;
					}
					var q = res.json;
					state.page = q.page;
					tabsHost.textContent = '';
					tabsHost.appendChild(self.tsTabs(q.counts, q.tab, function (pick) {
						state.tab = pick;
						s.tsTab = pick;
						state.page = 1;
						load(true);
					}));
					host.textContent = '';
					host.removeAttribute('aria-busy');
					host.appendChild(self.tsTable(q.rows));
					pager.textContent = '';
					if (q.pages > 1) {
						pager.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: w.prev, disabled: q.page <= 1, onclick: function () {
							state.page = q.page - 1;
							load(false);
						} }));
						pager.appendChild(el('span', { className: 'tq-rev__page', text: fmt(w.pageOf, q.page, q.pages) }));
						pager.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: w.next, disabled: q.page >= q.pages, onclick: function () {
							state.page = q.page + 1;
							load(false);
						} }));
					}
					if (focusTab) {
						var b = tabsHost.querySelector('[data-tq-ts-tab="' + q.tab + '"]');
						if (b) {
							b.focus();
						}
					}
				}).catch(function (err) {
					if (self.revLive(token)) {
						self.revFailed(err, token);
					}
				});
			};
			load(false);
			return inner;
		};

		/* One card's steps: state, question and replies, last comment, decision box. */
		App.prototype.tsSteps = function (card, base, node, ctx) {
			var self = this;
			var w = this.tsW();
			var s = this.rev();
			var steps = card.steps || {};
			var order = Object.keys(steps);
			if (s.written) {
				order = order.filter(function (k) {
					return k === 'check';
				});
			}
			var box = el('section', { className: 'tq-steps', 'aria-label': w.stepsTitle });
			box.appendChild(el('h5', { className: 'tq-rev__h5', text: w.stepsTitle }));
			order.forEach(function (step) {
				box.appendChild(self.tsStep(card, step, steps[step], base, node, ctx));
			});
			return box;
		};

		App.prototype.tsStep = function (card, step, info, base, node, ctx) {
			var self = this;
			var w = this.tsW();
			var s = this.rev();
			var name = (w.names || {})[step] || step;
			var id = cardId(card) + ':' + step;
			var sbase = base + '-' + step;
			var wrap = el('div', { className: 'tq-step tq-step--' + info.state, 'data-tq-step': step, 'data-tq-step-state': info.state });
			wrap.appendChild(el('div', { className: 'tq-step__head' }, [
				el('b', { className: 'tq-step__name', text: name }),
				el('span', { className: 'tq-rev__pill tq-step__pill tq-step__pill--' + info.state, text: (w.states || {})[info.state] || info.state }),
				info.at ? this.tsWhen(info.at) : null
			]));
			if (info.legacy && info.decision) {
				wrap.appendChild(el('p', { className: 'tq-rev__muted tq-step__legacy', text: w.legacy }));
			}
			if (info.question) {
				var talk = el('div', { className: 'tq-step__talk' }, [
					el('small', { text: w.yourQuestion }),
					el('p', { className: 'tq-step__text', text: info.question })
				]);
				(info.replies || []).forEach(function (reply) {
					talk.appendChild(el('div', { className: 'tq-step__reply' }, [
						el('small', null, [w.learnerReply + ' ', self.tsWhen(reply.at)]),
						el('p', { className: 'tq-step__text', text: reply.body })
					]));
				});
				wrap.appendChild(talk);
			} else if (info.comment) {
				wrap.appendChild(el('div', { className: 'tq-step__talk' }, [
					el('small', { text: w.lastComment }),
					el('p', { className: 'tq-step__text', text: info.comment })
				]));
			}
			var flash = s.flash[id];
			var flashNode = el('p', { className: 'tq-rev__flash' + (flash ? ' tq-rev__flash--' + flash.kind : ''), role: 'status', tabindex: '-1', text: flash ? flash.text : '' });
			var decisions = Pure.stepDecisions(info.state);
			if (!decisions.length) {
				wrap.appendChild(el('p', { className: 'tq-rev__note', text: info.state === 'revise' || info.state === 'clarify' ? w.waitLearner : w.notSent }));
			} else if (decisions[0] === 'reopen') {
				var holder = el('div', { className: 'tq-step__reopen' });
				var paint = function (open, focus) {
					holder.textContent = '';
					if (!open) {
						var b = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__reopen-btn', text: w.reopenOpen, 'aria-expanded': 'false', onclick: function () {
							s.reopen[id] = true;
							paint(true, true);
						} });
						holder.appendChild(b);
						if (focus) {
							b.focus();
						}
						return;
					}
					holder.appendChild(self.tsBox(card, step, name, ['reopen'], sbase, node, ctx, flashNode, function () {
						delete s.reopen[id];
						delete s.drafts[id];
						paint(false, true);
					}));
					if (focus) {
						holder.querySelector('textarea').focus();
					}
				};
				paint(!!s.reopen[id], false);
				wrap.appendChild(holder);
			} else {
				wrap.appendChild(this.tsBox(card, step, name, decisions, sbase, node, ctx, flashNode, null));
			}
			wrap.appendChild(flashNode);
			return wrap;
		};

		App.prototype.tsBox = function (card, step, name, decisions, sbase, node, ctx, flashNode, onCancel) {
			var self = this;
			var w = this.tsW();
			var r = this.t.review || {};
			var s = this.rev();
			var id = cardId(card) + ':' + step;
			var max = (this.cfg.review && this.cfg.review.maxComment) || 2000;
			var area = el('textarea', { id: sbase + '-comment', className: 'tq-work__text tq-rev__comment', rows: '2', maxlength: String(max), 'aria-describedby': sbase + '-note' });
			area.value = s.drafts[id] || '';
			area.addEventListener('input', function () {
				s.drafts[id] = area.value;
			});
			var buttons = decisions.map(function (decision) {
				return el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-step__btn tq-step__btn--' + decision + (decision === 'verify' ? ' tq-work__btn--cyan' : ''), 'data-tq-step-decision': decision, text: w[decision] });
			});
			if (onCancel) {
				buttons.push(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: r.cancel, onclick: onCancel }));
			}
			buttons.forEach(function (button) {
				var decision = button.getAttribute('data-tq-step-decision');
				if (decision) {
					button.addEventListener('click', function () {
						self.tsSend(card, step, name, decision, area, buttons, flashNode, node, ctx);
					});
				}
			});
			return el('div', { className: 'tq-rev__box tq-step__box' }, [
				el('label', { className: 'tq-rev__label', 'for': sbase + '-comment', text: fmt(w.commentFor, name) }),
				area,
				el('p', { className: 'tq-rev__note', id: sbase + '-note', text: w.verbatim }),
				el('div', { className: 'tq-rev__actions' }, buttons)
			]);
		};

		App.prototype.tsSend = function (card, step, name, decision, area, buttons, flashNode, node, ctx) {
			var self = this;
			var w = this.tsW();
			var r = this.t.review || {};
			var s = this.rev();
			var id = cardId(card) + ':' + step;
			var comment = area.value;
			flashNode.className = 'tq-rev__flash';
			if (Pure.stepNeedsComment(decision) && isBlank(comment)) {
				flashNode.textContent = w.needComment;
				flashNode.className = 'tq-rev__flash tq-rev__flash--error';
				area.setAttribute('aria-invalid', 'true');
				area.focus();
				return;
			}
			area.removeAttribute('aria-invalid');
			buttons.forEach(function (button) {
				button.disabled = true;
			});
			area.readOnly = true;
			flashNode.textContent = r.saving;
			function restore() {
				buttons.forEach(function (button) {
					button.disabled = false;
				});
				area.readOnly = false;
			}
			var body = { step: step, decision: decision, comment: decision === 'verify' && isBlank(comment) ? '' : comment, lock_version: card.lock_version, submission_id: card.submission_id };
			this.api('POST', 'items/' + card.item_id + '/review', body).then(function (res) {
				var data = res.json && res.json.data;
				if (res.status === 200 && res.json && res.json.card) {
					delete s.drafts[id];
					delete s.reopen[id];
					self.revCounts(card.key, res.json.counts);
					s.flash[id] = { text: fmt(w.savedStep, name, card.name), kind: 'ok' };
					ctx.onReviewed(res.json.card, node, '', 'ok');
					return;
				}
				if (res.status === 409 && res.json && res.json.code === 'tq_reload') {
					restore();
					flashNode.textContent = w.reload;
					flashNode.className = 'tq-rev__flash tq-rev__flash--error';
					return;
				}
				if (res.status === 409 && data && data.card) {
					self.revCounts(card.key, data.counts);
					delete s.drafts[id];
					delete s.reopen[id];
					s.flash[id] = { text: res.json.code === 'tq_not_reviewable' ? r.notReviewable : r.conflict, kind: 'error' };
					ctx.onReviewed(data.card, node, '', 'error');
					return;
				}
				restore();
				var text = r.failed;
				if (res.status === 422) {
					var fields = (data && data.fields) || [];
					text = fields.indexOf('comment') >= 0 ? (isBlank(comment) ? w.needComment : r.tooLong) : r.failed;
					area.focus();
				} else if (res.status === 401 || res.status === 403) {
					text = r.signIn;
				} else if (res.status === 404) {
					text = r.gone;
				}
				flashNode.textContent = text;
				flashNode.className = 'tq-rev__flash tq-rev__flash--error';
			}, function () {
				restore();
				flashNode.textContent = r.failed;
				flashNode.className = 'tq-rev__flash tq-rev__flash--error';
			});
		};

		/** Step mode: a reviewed card is drawn again in place (several steps per card). */
		App.prototype.tsReplaced = function (fresh, node, ctx) {
			var s = this.rev();
			if (fresh && s.list) {
				var i = indexOfCard(s.list.cards, cardId(fresh));
				if (i >= 0) {
					s.list.cards[i] = fresh;
				}
			}
			var card = fresh;
			if (!card) {
				return;
			}
			var replacement = this.revCard(card, ctx);
			var focus = null;
			Object.keys(s.flash).forEach(function (key) {
				if (key.indexOf(cardId(card) + ':') === 0) {
					var step = key.slice(cardId(card).length + 1);
					focus = replacement.querySelector('[data-tq-step="' + step + '"] .tq-rev__flash');
					delete s.flash[key];
				}
			});
			if (node && node.parentNode) {
				node.parentNode.replaceChild(replacement, node);
			}
			if (focus) {
				focus.focus();
			}
		};
	}

	if (typeof window !== 'undefined') {
		window.TQReview = { install: install, pure: Pure };
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { pure: Pure }; // Node unit test only.
	}
}());
