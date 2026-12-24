/*
 * Tangnest Thinking Quest — Teacher dashboard (0.5.0). Plain JS, no build step.
 *
 * Loaded before work.js, which calls TQReview.install(App, helpers) to add:
 * - #tq-teacher: the item view (default). Left, every item (Activities 1-3, Project stages 1-7)
 *   with "n waiting · n verified · n not started"; right, every learner's submission for the
 *   chosen item as stacked cards, with filters, name search, paging (oldest waiting first) and a
 *   review box on each card: comment + Verify / Ask to revise (verified work: Reopen for revision).
 *   Saving one card moves focus to the next card without leaving the page.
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

	/** Pure helpers, exported for tests. */
	var Pure = {
		/** "Showing 1–20 of 34" numbers: first, last, total (0, 0, 0 when empty). */
		range: function (page, perPage, total) {
			if (!total) {
				return [0, 0, 0];
			}
			var first = (page - 1) * perPage + 1;
			return [first, Math.min(total, first + perPage - 1), total];
		},
		/** Index of the next card still waiting for review after index i (-1 when none). */
		nextWaiting: function (cards, i) {
			for (var j = i + 1; j < cards.length; j++) {
				if (cards[j] && cards[j].state === 'submitted') {
					return j;
				}
			}
			return -1;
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
			var list = items || [];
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
			return key === 'teacher' || LEARNER_RE.test(String(key || ''));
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
			var s = this.rev();
			var q = '?filter=' + encodeURIComponent(s.filter) + '&page=' + encodeURIComponent(s.page) + (s.search ? '&search=' + encodeURIComponent(s.search) : '');
			return this.api('GET', this.revPath('/items/' + encodeURIComponent(s.key) + q)).then(function (r) {
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.cards)) {
					throw r;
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
			var m = LEARNER_RE.exec(key);
			return m ? this.renderLearnerView(parseInt(m[1], 10), s.token) : this.renderItemView(s.token);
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
			var inner = el('div', { className: 'tq-work__inner tq-rev' });
			inner.appendChild(this.revHead(this.revEyebrow(), r.title, r.intro));

			refs.revMetrics = el('ul', { className: 'tq-rev__metrics' });
			inner.appendChild(el('section', { className: 'tq-rev__panel tq-rev__panel--metrics', 'aria-label': r.title }, refs.revMetrics));

			refs.revItems = el('div', { className: 'tq-rev__items-list' });
			refs.revSelect = el('select', { id: 'tq-rev-item', className: 'tq-rev__select' });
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
			append(refs.revMain, [refs.revItemHead, el('div', { className: 'tq-rev__tools' }, [refs.revFilters, form]), refs.revShowing, refs.revCards, refs.revPager]);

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
			var groups = [
				{ title: r.learnGroup, items: o.items.filter(function (item) { return /^activity-/.test(item.key); }) },
				{ title: r.projectGroup, items: o.items.filter(function (item) { return STAGE_RE.test(item.key); }) }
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
					optgroup.appendChild(el('option', { value: item.key, text: self.revItemTitle(item.key) + ' — ' + line, selected: current }));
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
			this.revPaintOverview();
			this.revRefresh(s.token, 'itemTitle');
		};

		/** Reloads the cards; focus: 'itemTitle' | 'showing' | 'search' | null. */
		App.prototype.revRefresh = function (token, focus) {
			var self = this;
			var r = this.t.review || {};
			var refs = this.refs;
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
			FILTERS.forEach(function (filter) {
				var pressed = list.filter === filter;
				var button = el('button', {
					type: 'button',
					className: 'tq-rev__chip' + (pressed ? ' tq-rev__chip--on' : ''),
					'aria-pressed': pressed ? 'true' : 'false',
					'data-tq-rev-filter': filter,
					text: fmt(r.filterCount, (r.filters || {})[filter] || filter, Pure.filterCount(list.counts, filter)),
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

			var range = Pure.range(list.page, list.per_page, list.total);
			refs.revShowing.textContent = list.total ? fmt(r.showing, range[0], range[1], range[2]) : '';

			refs.revCards.removeAttribute('aria-busy');
			refs.revCards.textContent = '';
			if (!list.cards.length) {
				var learners = s.overview && s.overview.metrics ? s.overview.metrics.learners : 0;
				var empty = !learners ? r.noLearners : (s.search ? r.noneFound : (list.filter === 'waiting' ? r.noneWaiting : r.noneFound));
				refs.revCards.appendChild(el('p', { className: 'tq-rev__empty', text: empty }));
			}
			list.cards.forEach(function (card, i) {
				refs.revCards.appendChild(self.revCard(card, {
					index: i,
					onReviewed: function (fresh, node, flash, kind) {
						self.revReplaced(fresh, node, i, flash, kind);
					}
				}));
			});
			this.revPaintPager();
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

		/** After a review (or a refusal) in the item view: new card in place, counts, next card. */
		App.prototype.revReplaced = function (fresh, node, i, flash, kind) {
			var self = this;
			var s = this.rev();
			if (!s.list) {
				return;
			}
			if (fresh) {
				s.list.cards[i] = fresh;
			}
			var card = s.list.cards[i];
			s.flash[cardId(card)] = { text: flash, kind: kind };
			var replacement = this.revCard(card, {
				index: i,
				onReviewed: function (f, n, fl, k) {
					self.revReplaced(f, n, i, fl, k);
				}
			});
			if (node && node.parentNode) {
				node.parentNode.replaceChild(replacement, node);
			}
			delete s.flash[cardId(card)];
			if (kind !== 'ok') {
				var again = replacement.querySelector('.tq-rev__flash');
				if (again) {
					again.focus();
				}
				return;
			}
			var j = Pure.nextWaiting(s.list.cards, i);
			var nextNode = j >= 0 ? this.refs.revCards.querySelector('[data-tq-card-index="' + j + '"] textarea') : null;
			if (nextNode) {
				if (nextNode.scrollIntoView) {
					nextNode.closest('.tq-rev__card').scrollIntoView({ block: 'start' });
				}
				nextNode.focus({ preventScroll: true });
			} else {
				var done = replacement.querySelector('.tq-rev__flash');
				if (done) {
					done.focus();
				}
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
				Array.prototype.forEach.call(this.refs.revFilters.querySelectorAll('[data-tq-rev-filter]'), function (button) {
					var filter = button.getAttribute('data-tq-rev-filter');
					button.textContent = fmt(r.filterCount, (r.filters || {})[filter] || filter, Pure.filterCount(counts, filter));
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
			var node = el('article', { className: 'tq-rev__card tq-rev__card--' + card.state, 'aria-labelledby': base + '-name', 'data-tq-card-index': ctx.learnerView ? null : String(ctx.index), 'data-tq-card': id });

			var meta = [];
			if (card.submitted_at) {
				meta.push(fmt(r.submittedAt, localDate(card.submitted_at)));
			}
			if (card.revision_no > 1) {
				meta.push(fmt(r.attempt, card.revision_no));
			}
			var head = el('header', { className: 'tq-rev__card-head' }, [
				el('div', { className: 'tq-rev__who' }, [
					el('h4', { id: base + '-name', className: 'tq-rev__name', text: ctx.learnerView ? this.revItemTitle(card.key) : card.name }),
					meta.length ? el('p', { className: 'tq-rev__meta', text: meta.join(' · ') }) : null
				]),
				this.revPill(card.state),
				card.draft ? el('span', { className: 'tq-rev__pill tq-rev__pill--draft', text: r.draftInProgress }) : null,
				ctx.learnerView ? null : el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-rev__open', text: r.openLearner, 'aria-label': r.openLearner.replace(/\s*→\s*$/, '') + ': ' + card.name, onclick: function (event) {
					var opener = event.currentTarget;
					self.teacherGuard(function () {
						self.goTo('learner-' + card.user_id);
					}, opener);
				} })
			]);
			node.appendChild(head);

			if (card.state === 'not_started') {
				node.appendChild(el('div', { className: 'tq-rev__waiting' }, [
					el('b', { text: r.waitingTitle }),
					el('p', { text: r.waitingText })
				]));
				return node;
			}

			node.appendChild(this.revSubmission(card, base));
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
			var values = this.normalize(card.key, card.response || {});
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

			if (/^activity-/.test(card.key)) {
				var a = (this.activity(card.key) || { data: {} }).data;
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
			var r = this.t.review || {};
			var names = this.t.decisionNames || {};
			var box = el('section', { className: 'tq-rev__history', 'aria-label': r.conversation });
			box.appendChild(el('h5', { className: 'tq-rev__h5', text: r.conversation }));
			if (!card.reviews || !card.reviews.length) {
				box.appendChild(el('p', { className: 'tq-rev__muted', text: r.noComments }));
				return box;
			}
			box.appendChild(el('ol', { className: 'tq-rev__bubbles' }, card.reviews.map(function (review) {
				var who = [review.reviewer || r.teacher, names[review.decision] || review.decision, review.created_at ? localDate(review.created_at) : ''].filter(Boolean).join(' · ');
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
	}

	if (typeof window !== 'undefined') {
		window.TQReview = { install: install, pure: Pure };
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { pure: Pure }; // Node unit test only.
	}
}());
