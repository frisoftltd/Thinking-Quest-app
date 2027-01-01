/**
 * Tangnest Thinking Quest - 0.12.0 thinking badges and My learners on the chapter page.
 *
 *   #tq-badges       learner: My badges (this chapter's five slots, then "My history" of six
 *                    chapters). Earned slots show the diamond, the date and what the teacher
 *                    wrote; empty slots show a grey outline and the name only (no criteria).
 *   #tq-t-badges     teacher: grid learners x five badges for the open chapter. An empty slot
 *                    opens the award panel (Look for, verified evidence with the work read-only
 *                    beside it, independence, explanation); an earned slot opens its details and,
 *                    for the awarding teacher or an administrator with private access, Revoke.
 *   #tq-t-learners   teacher: My learners (roster): progress, verified work, waiting items,
 *                    unread messages, badges and last activity; search and sort; a row opens the
 *                    learner's work (#tq-learner-N).
 *   Celebration      "You earned the ... badge!" the first time a learner sees a new award (a
 *                    short animation, none under reduced motion); the button marks it seen.
 *
 * Installed into work.js (window.TQBadges.install). Only while badges are on (the page config has
 * `badges`). Badges never open or close a gate. The teacher help texts come only in the teacher
 * strings (i18n.badgesTeacher), which learner pages never receive. Staff preview and the Student
 * demo show a read-only sample with two badges and send no request.
 */
(function () {
	'use strict';

	var KEYS = ['planner', 'architect', 'detective', 'solver', 'reflective'];
	var COLOURS = {
		planner: ['#3B82F6', '#1E3A8A'],
		architect: ['#22C55E', '#14532D'],
		detective: ['#F97316', '#7C2D12'],
		solver: ['#A855F7', '#4C1D95'],
		reflective: ['#EC4899', '#831843']
	};
	var SVG_NS = 'http://www.w3.org/2000/svg';

	var Pure = {
		/** A random request id (the server awards once per id). */
		requestId: function () {
			var out = 'b-';
			var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var bytes = (typeof window !== 'undefined' && window.crypto && window.crypto.getRandomValues) ? window.crypto.getRandomValues(new Uint8Array(24)) : null;
			for (var i = 0; i < 24; i++) {
				out += chars.charAt((bytes ? bytes[i] : Math.floor(Math.random() * 256)) % chars.length);
			}
			return out;
		},
		/** Text as the server keeps it (line breaks normalised, ends trimmed). */
		clean: function (text) {
			return String(text || '').replace(/\r\n?/g, '\n').trim();
		},
		/** Characters, counted like the server (code points). */
		length: function (text) {
			return Array.from ? Array.from(Pure.clean(text)).length : Pure.clean(text).length;
		},
		/** Explanation within the limits. */
		explanationOk: function (text, min, max) {
			var n = Pure.length(text);
			return n >= min && n <= max;
		},
		/** Stage keys of a badge's evidence that the learner has verified, in order. */
		evidenceOptions: function (badge, evidence, verified) {
			return ((evidence || {})[badge] || []).filter(function (key) {
				return !!(verified && verified[key]);
			});
		},
		/** Roster rows whose name contains the search (case-insensitive). */
		search: function (rows, query) {
			var q = String(query || '').trim().toLowerCase();
			return (rows || []).filter(function (r) {
				return !q || String(r.name || '').toLowerCase().indexOf(q) !== -1;
			});
		},
		/** Roster order: by name (default) or by waiting items (most first, then name). */
		sort: function (rows, by) {
			return (rows || []).slice().sort(function (a, b) {
				if (by === 'waiting' && Number(a.waiting) !== Number(b.waiting)) {
					return Number(b.waiting) - Number(a.waiting);
				}
				var c = String(a.name || '').toLowerCase().localeCompare(String(b.name || '').toLowerCase());
				return c !== 0 ? c : Number(a.user_id) - Number(b.user_id);
			});
		},
		/** Stage number from a key ('stage-5' -> 5). */
		stageNumber: function (key) {
			var m = /^stage-(\d+)$/.exec(String(key || ''));
			return m ? Number(m[1]) : 0;
		},
		/** Earned count of a learner's awards object. */
		earned: function (awards) {
			return KEYS.filter(function (k) {
				return !!(awards && awards[k]);
			}).length;
		}
	};

	/** The diamond of a badge (empty = grey outline). Decorative unless a label is given. */
	function gem(badge, size, empty, label) {
		var c = COLOURS[badge] || ['#94A3B8', '#334155'];
		var svg = document.createElementNS(SVG_NS, 'svg');
		svg.setAttribute('class', 'tq-badge-gem tq-badge-gem--' + badge + (empty ? ' tq-badge-gem--empty' : ''));
		svg.setAttribute('width', String(size));
		svg.setAttribute('height', String(size));
		svg.setAttribute('viewBox', '0 0 48 48');
		if (label) {
			svg.setAttribute('role', 'img');
			svg.setAttribute('aria-label', label);
		} else {
			svg.setAttribute('aria-hidden', 'true');
			svg.setAttribute('focusable', 'false');
		}
		var add = function (tag, attrs) {
			var n = document.createElementNS(SVG_NS, tag);
			Object.keys(attrs).forEach(function (k) {
				n.setAttribute(k, String(attrs[k]));
			});
			svg.appendChild(n);
		};
		if (empty) {
			add('path', { d: 'M24 4 44 24 24 44 4 24Z', fill: 'none', stroke: '#9AA4B2', 'stroke-width': '2.5', 'stroke-dasharray': '5 4', 'stroke-linejoin': 'round' });
		} else {
			add('path', { d: 'M24 3 45 24 24 45 3 24Z', fill: c[0], stroke: c[1], 'stroke-width': '2.5', 'stroke-linejoin': 'round' });
			add('path', { d: 'M24 3 33 24 24 45 15 24Z', fill: '#FFFFFF', 'fill-opacity': '.28' });
			add('path', { d: 'M3 24H45', stroke: '#FFFFFF', 'stroke-opacity': '.45', 'stroke-width': '1.5' });
		}
		return svg;
	}

	/** "3 January 2027" in the page language. */
	function longDate(iso) {
		var date = new Date(iso);
		if (!iso || isNaN(date.getTime())) {
			return '';
		}
		try {
			return date.toLocaleDateString(document.documentElement.lang || undefined, { day: 'numeric', month: 'long', year: 'numeric' });
		} catch (e) {
			return date.toISOString().slice(0, 10);
		}
	}

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;

		/* ---------------- Keys and state ---------------- */

		App.prototype.isBadgeKey = function (key) {
			return /^(badges|t-badges|t-learners)$/.test(String(key || ''));
		};

		App.prototype.badgesOn = function (key) {
			var c = this.cfg.badges;
			if (!c) {
				return false;
			}
			if (/^t-/.test(key)) {
				return !!c.teacher;
			}
			return !!(c.learner || c.preview);
		};

		/** Learner (shared) string, or teacher string when asked. */
		App.prototype.bgT = function (k) {
			var t = (this.t && this.t.badges) || {};
			return typeof t[k] === 'string' ? t[k] : '';
		};

		App.prototype.bgTT = function (k) {
			var t = (this.t && this.t.badgesTeacher) || {};
			return typeof t[k] === 'string' ? t[k] : '';
		};

		App.prototype.bgName = function (badge) {
			var names = ((this.t && this.t.badges) || {}).names || {};
			return names[badge] || badge;
		};

		App.prototype.bgS = function () {
			if (!this.bgState) {
				this.bgState = { token: 0, grid: null, roster: null, query: '', sort: 'name', panel: null, flash: '' };
			}
			return this.bgState;
		};

		App.prototype.bgLive = function (token) {
			return this.bgS().token === token && !!this.screen && this.isBadgeKey(this.current);
		};

		App.prototype.bgMsg = function (text, role) {
			return el('p', { className: 'tq-bg__msg', role: role || null, text: text });
		};

		App.prototype.bgFail = function (host, r, retry) {
			var self = this;
			host.textContent = '';
			var code = r && r.status;
			host.appendChild(el('div', { className: 'tq-bg__problem', role: 'alert' }, [
				el('p', { text: code === 401 ? this.bgT('signIn') : this.bgT('loadFailed') }),
				retry ? el('button', { type: 'button', className: 'tq-bg__btn', text: this.bgT('retry'), onclick: function () {
					retry.call(self);
				} }) : null
			]));
		};

		App.prototype.bgStageLabel = function (key) {
			var n = Pure.stageNumber(key);
			var info = this.loaded && this.stageInfo ? this.stageInfo(key) : null;
			return info && info.data && info.data.name ? fmt(this.bgTT('stageNamed'), n, info.data.name) : fmt(this.bgTT('stageN'), n);
		};

		/* ---------------- Screen ---------------- */

		App.prototype.renderBadges = function (key) {
			var s = this.bgS();
			s.token++;
			this.bgClosePanel(false);
			var teacher = /^t-/.test(key);
			var roster = key === 't-learners';
			var titleText = roster ? this.bgTT('rTitle') : (teacher ? this.bgTT('tTitle') : this.bgT('title'));
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-bg__title', tabindex: '-1', text: titleText });
			this.refs.title = title;
			var head = el('div', { className: 'tq-bg__head' }, [
				el('span', { className: 'tq-bg__eyebrow', text: roster ? this.bgTT('rEyebrow') : (teacher ? this.bgTT('tEyebrow') : this.bgT('eyebrow')) }),
				title,
				el('p', { className: 'tq-bg__intro', text: roster ? this.bgTT('rIntro') : (teacher ? this.bgTT('tIntro') : this.bgT('intro')) })
			]);
			var body = el('div', { className: 'tq-bg__body' });
			var wrap = el('div', { className: 'tq-work__inner tq-bg ' + (roster ? 'tq-bg--roster' : (teacher ? 'tq-bg--grid' : 'tq-bg--mine')) }, [head, body]);
			s.body = body;
			if (!this.loaded && !this.loadFailed) {
				// First route after a reload: "Loading…" only; the route after load() sends the request.
				body.appendChild(this.bgMsg(this.bgT('loading'), 'status'));
				return wrap;
			}
			if (roster) {
				this.bgRoster(s.token);
			} else if (teacher) {
				this.bgGrid(s.token);
			} else {
				this.bgMine(s.token);
			}
			return wrap;
		};

		/* ---------------- Learner: My badges ---------------- */

		App.prototype.bgMine = function (token) {
			var self = this;
			var s = this.bgS();
			var c = this.cfg.badges || {};
			if (c.preview || !c.learner) {
				// Staff preview / Student demo: a read-only sample with two badges, no request.
				var sample = this.bgT('sampleText');
				this.bgPaintMine({
					position: c.position || 1,
					awards: [
						{ id: 0, badge: 'planner', chapter_id: c.chapter, position: c.position || 1, awarded_at: '', explanation: sample, sample: true },
						{ id: 0, badge: 'detective', chapter_id: c.chapter, position: c.position || 1, awarded_at: '', explanation: sample, sample: true }
					],
					history: [1, 2, 3, 4, 5, 6].map(function (p) {
						return { position: p, earned: p === (c.position || 1) ? 2 : 0, of: 5, started: p === (c.position || 1) };
					}),
					unseen: []
				}, true);
				return;
			}
			s.body.appendChild(this.bgMsg(this.bgT('loading'), 'status'));
			this.api('GET', 'me/badges?chapter_id=' + encodeURIComponent(this.cfg.chapterId)).then(function (r) {
				if (!self.bgLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.awards)) {
					throw r;
				}
				self.bgPaintMine(r.json, false);
			}).catch(function (r) {
				if (self.bgLive(token)) {
					self.bgFail(s.body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.bgPaintMine = function (data, preview) {
			var self = this;
			var body = this.bgS().body;
			body.textContent = '';
			if (preview) {
				body.appendChild(el('p', { className: 'tq-bg__note', text: this.bgT('previewNote') }));
			}
			var pos = Number(data.position) || 1;
			var mine = {};
			(data.awards || []).forEach(function (a) {
				if (Number(a.position) === pos) {
					mine[a.badge] = a;
				}
			});
			var count = Pure.earned(mine);
			var headId = 'tq-bg-chapter';
			var slots = el('ul', { className: 'tq-bg__slots', 'aria-labelledby': headId }, KEYS.map(function (k) {
				return el('li', null, self.bgSlot(k, mine[k] || null));
			}));
			body.appendChild(el('section', { className: 'tq-bg__chapter', 'aria-labelledby': headId }, [
				el('div', { className: 'tq-bg__chapter-head' }, [
					el('h3', { id: headId, className: 'tq-bg__h3', text: fmt(this.bgT('chapterN'), pos) }),
					el('span', { className: 'tq-bg__count', text: fmt(this.bgT('earnedOf'), count, KEYS.length) })
				]),
				count ? null : el('p', { className: 'tq-bg__none', text: this.bgT('noneYet') }),
				slots
			]));
			var hist = el('ol', { className: 'tq-bg__history', 'aria-labelledby': 'tq-bg-history' }, (data.history || []).map(function (row) {
				var earnedGems = el('span', { className: 'tq-bg__hgems', 'aria-hidden': 'true' });
				for (var i = 0; i < 5; i++) {
					earnedGems.appendChild(gem(i < row.earned ? KEYS[i] : 'none', 18, i >= row.earned));
				}
				return el('li', { className: 'tq-bg__hrow' + (Number(row.position) === pos ? ' is-current' : '') }, [
					el('span', { className: 'tq-bg__hname', text: fmt(self.bgT('chapterN'), row.position) }),
					row.started ? earnedGems : null,
					el('span', { className: 'tq-bg__hval', text: row.started ? fmt(self.bgT('earnedOf'), row.earned, row.of) : self.bgT('notStarted') })
				]);
			}));
			body.appendChild(el('section', { className: 'tq-bg__past', 'aria-labelledby': 'tq-bg-history' }, [
				el('h3', { id: 'tq-bg-history', className: 'tq-bg__h3', text: this.bgT('history') }),
				hist
			]));
			if (!preview && Array.isArray(data.unseen) && data.unseen.length) {
				var first = null;
				(data.awards || []).forEach(function (a) {
					if (!first && data.unseen.indexOf(a.id) !== -1) {
						first = a;
					}
				});
				if (first) {
					this.bgCelebrate(data.unseen, first.badge);
				}
			}
		};

		/** One slot: earned (diamond, name, date, what the teacher wrote) or "Not yet". */
		App.prototype.bgSlot = function (badge, award) {
			var name = this.bgName(badge);
			if (!award) {
				return el('div', { className: 'tq-bg__slot tq-bg__slot--empty' }, [
					gem(badge, 96, true, fmt(this.bgT('notYetA11y'), name)),
					el('p', { className: 'tq-bg__name', text: name }),
					el('p', { className: 'tq-bg__state', text: this.bgT('notYet') })
				]);
			}
			var date = longDate(award.awarded_at);
			return el('div', { className: 'tq-bg__slot tq-bg__slot--earned' }, [
				gem(badge, 96, false, date ? fmt(this.bgT('earnedA11y'), name, date) : name),
				el('p', { className: 'tq-bg__name', text: name }),
				el('p', { className: 'tq-bg__state' }, [this.bgT('youEarned'), date ? el('span', { text: ' · ' }) : null, date ? el('time', { datetime: award.awarded_at, text: date }) : null]),
				award.explanation ? el('div', { className: 'tq-bg__said' }, [
					el('p', { className: 'tq-bg__said-label', text: this.bgT('teacherWrote') }),
					el('p', { className: 'tq-bg__said-text', text: award.explanation })
				]) : null
			]);
		};

		/* ---------------- Celebration ---------------- */

		App.prototype.bgCelebrate = function (ids, badge) {
			var self = this;
			var s = this.bgS();
			// Shown on each screen until "Great!" (or "See my badges") marks it seen; not on the
			// "Loading…" screen of a reload, which the screen after load() replaces.
			if (!this.screen || (!this.loaded && !this.loadFailed) || this.screen.querySelector('[data-tq-bg-cele]')) {
				return;
			}
			var title = el('h2', { id: 'tq-bg-cele-title', className: 'tq-badge-cele__title', text: fmt(this.bgT('celebrate'), this.bgName(badge)) });
			var card;
			var done = function () {
				if (card && card.parentNode) {
					card.parentNode.removeChild(card);
				}
				(self.cfg.badges || {}).unseen = [];
				if (self.refs && self.refs.title) {
					self.refs.title.focus();
				}
				self.api('POST', 'me/badges/seen', { ids: ids }).catch(function () {});
			};
			card = el('section', { className: 'tq-badge-cele tq-badge-cele--page', 'data-tq-bg-cele': '', 'aria-labelledby': 'tq-bg-cele-title' }, [
				el('span', { className: 'tq-badge-cele__gem' }, gem(badge, 72, false)),
				el('div', { className: 'tq-badge-cele__text' }, [
					title,
					el('p', { className: 'tq-badge-cele__actions' }, [
						el('button', { type: 'button', className: 'tq-badge-cele__btn', 'data-tq-bg-dismiss': '', text: this.bgT('dismiss'), onclick: done }),
						this.current !== 'badges' ? el('a', { className: 'tq-badge-cele__link', href: '#tq-badges', text: this.bgT('celebrateMore'), onclick: function () {
							done();
						} }) : null
					])
				])
			]);
			var inner = this.screen.querySelector('.tq-work__inner');
			if (inner) {
				inner.insertBefore(card, inner.firstChild);
			} else {
				this.screen.appendChild(card);
			}
		};

		/* ---------------- Dialog (award panel, details, badge picker) ---------------- */

		App.prototype.bgPanel = function (titleText, opener, wide) {
			var self = this;
			var s = this.bgS();
			this.bgClosePanel(false);
			var title = el('h2', { id: 'tq-bg-panel-title', className: 'tq-bg__panel-title', tabindex: '-1', text: titleText });
			var close = el('button', { type: 'button', className: 'tq-bg__close', 'aria-label': this.bgTT('close'), text: '×', onclick: function () {
				self.bgClosePanel(true);
			} });
			var host = el('div', { className: 'tq-bg__panel-body' });
			var panel = el('div', { className: 'tq-bg__panel' + (wide ? ' tq-bg__panel--wide' : ''), role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'tq-bg-panel-title' }, [
				el('div', { className: 'tq-bg__panel-head' }, [title, close]),
				host
			]);
			var scrim = el('div', { className: 'tq-bg__scrim', onclick: function () {
				self.bgClosePanel(true);
			} });
			var root = el('div', { className: 'tq-bg-layer', 'data-tq-bg-panel': '' }, [scrim, panel]);
			(this.screen || document.body).appendChild(root);
			root.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' || e.key === 'Esc') {
					e.preventDefault();
					e.stopPropagation();
					self.bgClosePanel(true);
					return;
				}
				if (e.key === 'Tab') {
					var nodes = Array.prototype.filter.call(panel.querySelectorAll(h.focusable), function (n) {
						return h.visible(n);
					});
					if (!nodes.length) {
						return;
					}
					var firstN = nodes[0];
					var lastN = nodes[nodes.length - 1];
					if (e.shiftKey && document.activeElement === firstN) {
						e.preventDefault();
						lastN.focus();
					} else if (!e.shiftKey && document.activeElement === lastN) {
						e.preventDefault();
						firstN.focus();
					}
				}
			});
			s.panel = { root: root, opener: opener, title: title, token: (s.panelToken = (s.panelToken || 0) + 1) };
			title.focus();
			return { host: host, title: title, token: s.panel.token };
		};

		App.prototype.bgPanelLive = function (token) {
			var p = this.bgS().panel;
			return !!p && p.token === token;
		};

		App.prototype.bgClosePanel = function (focus) {
			var s = this.bgS();
			if (!s.panel) {
				return;
			}
			var p = s.panel;
			s.panel = null;
			if (p.root.parentNode) {
				p.root.parentNode.removeChild(p.root);
			}
			if (focus && p.opener && document.body.contains(p.opener)) {
				p.opener.focus();
			}
		};

		/* ---------------- Teacher: grid ---------------- */

		App.prototype.bgLoadGrid = function () {
			var self = this;
			return this.api('GET', 'chapters/' + this.cfg.chapterId + '/badges').then(function (r) {
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.learners)) {
					throw r;
				}
				self.bgS().grid = r.json;
				return r.json;
			});
		};

		App.prototype.bgGrid = function (token) {
			var self = this;
			var s = this.bgS();
			s.body.appendChild(this.bgMsg(this.bgT('loading'), 'status'));
			this.bgLoadGrid().then(function () {
				if (self.bgLive(token)) {
					self.bgPaintGrid();
				}
			}).catch(function (r) {
				if (self.bgLive(token)) {
					self.bgFail(s.body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.bgPaintGrid = function (focusSel) {
			var self = this;
			var s = this.bgS();
			var g = s.grid;
			var body = s.body;
			body.textContent = '';
			s.status = el('p', { className: 'tq-bg__flash', role: 'status', 'aria-live': 'polite', text: s.flash || '' });
			s.flash = '';
			body.appendChild(s.status);
			if (!g.learners.length) {
				body.appendChild(el('p', { className: 'tq-bg__none', text: this.bgTT('noLearners') }));
				return;
			}
			var headRow = el('tr', null, [el('th', { scope: 'col', className: 'tq-bg__th-learner', text: this.bgTT('learner') })].concat(KEYS.map(function (k) {
				return el('th', { scope: 'col', className: 'tq-bg__th-badge' }, [gem(k, 24, false), el('span', { text: self.bgName(k) })]);
			})));
			var rows = g.learners.map(function (L) {
				return el('tr', null, [el('th', { scope: 'row', className: 'tq-bg__learner' }, [
					el('span', { className: 'tq-bg__avatar', 'aria-hidden': 'true', text: (L.name || '?').charAt(0).toUpperCase() }),
					el('span', { text: L.name })
				])].concat(KEYS.map(function (k) {
					return el('td', { className: 'tq-bg__cell' }, self.bgCellButton(L, k));
				})));
			});
			body.appendChild(el('div', { className: 'tq-bg__gridwrap', tabindex: '0', role: 'region', 'aria-label': this.bgTT('gridLabel') }, el('table', { className: 'tq-bg__grid' }, [
				el('caption', { className: 'tq-work__sr', text: this.bgTT('gridLabel') }),
				el('thead', null, headRow),
				el('tbody', null, rows)
			])));
			if (focusSel) {
				var f = body.querySelector(focusSel);
				if (f) {
					f.focus();
				}
			}
		};

		App.prototype.bgCellButton = function (L, badge) {
			var self = this;
			var a = (L.awards || {})[badge];
			var name = this.bgName(badge);
			var b = el('button', {
				type: 'button',
				className: 'tq-bg__slotbtn' + (a ? ' is-earned' : ''),
				'data-tq-bg-slot': L.user_id + ':' + badge,
				'aria-label': a ? fmt(this.bgTT('earnedSlot'), name, L.name, longDate(a.awarded_at)) : fmt(this.bgTT('awardSlot'), name, L.name)
			}, gem(badge, 48, !a));
			b.addEventListener('click', function () {
				if (a) {
					self.bgDetails(L, a, b);
				} else {
					self.bgAward(L, badge, b);
				}
			});
			return b;
		};

		/** After an award or a revoke: the grid (if open) and the learner's row are refreshed. */
		App.prototype.bgAfterChange = function (L, badge, award, message) {
			var s = this.bgS();
			if (s.grid) {
				s.grid.learners.forEach(function (row) {
					if (row.user_id === L.user_id) {
						row.awards = row.awards || {};
						if (award) {
							row.awards[badge] = award;
						} else {
							delete row.awards[badge];
						}
					}
				});
			}
			s.flash = message;
			if (this.current === 't-badges' && s.body && s.grid) {
				var opener = s.panel ? s.panel.opener : null;
				var stay = opener && opener.getAttribute && opener.getAttribute('data-tq-bg-slot');
				this.bgClosePanel(false);
				this.bgPaintGrid(stay ? '[data-tq-bg-slot="' + stay + '"]' : null);
			} else {
				var p = s.panel;
				this.bgClosePanel(true);
				if (p && p.opener && p.opener.parentNode) {
					var note = p.opener.parentNode.querySelector('[data-tq-bg-flash]');
					if (note) {
						note.textContent = message;
					}
				}
			}
		};

		/* ---------------- Award panel ---------------- */

		App.prototype.bgAward = function (L, badge, opener) {
			var self = this;
			var s = this.bgS();
			var g = s.grid || {};
			var lim = g.limits || { min: 20, max: 500 };
			var p = this.bgPanel(this.bgTT('awardTitle'), opener, true);
			var rid = Pure.requestId();
			var name = this.bgName(badge);
			var form = el('div', { className: 'tq-bg__form' });
			var work = el('section', { className: 'tq-bg__work', 'aria-labelledby': 'tq-bg-work-title' }, [
				el('h3', { id: 'tq-bg-work-title', className: 'tq-bg__work-title', text: this.bgTT('learnerWork') }),
				el('div', { className: 'tq-bg__work-body', 'data-tq-bg-work': '' }, el('p', { text: this.bgTT('pickToSee') }))
			]);
			p.host.appendChild(el('div', { className: 'tq-bg__duo' }, [form, work]));
			form.appendChild(el('div', { className: 'tq-bg__who' }, [gem(badge, 48, false), el('div', null, [
				el('p', { className: 'tq-bg__who-badge', text: name }),
				el('p', { className: 'tq-bg__who-learner', text: L.name })
			])]));
			// Teacher-only help.
			form.appendChild(el('div', { className: 'tq-bg__help' }, [
				el('p', { className: 'tq-bg__help-label', text: this.bgTT('lookForLabel') }),
				el('p', { className: 'tq-bg__help-text', text: ((this.t.badgesTeacher || {}).lookFor || {})[badge] || '' }),
				el('p', { className: 'tq-bg__help-label', text: this.bgTT('evidenceLabel') }),
				el('p', { className: 'tq-bg__help-text', text: ((this.t.badgesTeacher || {}).evidenceOf || {})[badge] || '' }),
				el('p', { className: 'tq-bg__help-note', text: this.bgTT('teacherOnly') })
			]));
			var errors = el('div', { className: 'tq-bg__errors', role: 'alert' });
			// Evidence.
			var options = Pure.evidenceOptions(badge, g.evidence, L.verified);
			var picked = '';
			var evSet = el('fieldset', { className: 'tq-bg__set', 'data-tq-bg-field': 'evidence' }, [el('legend', { className: 'tq-bg__legend', text: this.bgTT('pickEvidence') })]);
			if (!options.length) {
				evSet.appendChild(el('p', { className: 'tq-bg__none', text: this.bgTT('noEvidence') }));
			}
			options.forEach(function (key, i) {
				var id = 'tq-bg-ev-' + i;
				var input = el('input', { type: 'radio', name: 'tq-bg-ev', id: id, value: key, onchange: function () {
					picked = key;
					self.bgShowWork(work.querySelector('[data-tq-bg-work]'), L, key, p.token);
				} });
				evSet.appendChild(el('div', { className: 'tq-bg__radio' }, [input, el('label', { 'for': id, text: self.bgStageLabel(key) })]));
			});
			form.appendChild(evSet);
			// Independence.
			var ind = '';
			var indSet = el('fieldset', { className: 'tq-bg__set', 'data-tq-bg-field': 'independence' }, [el('legend', { className: 'tq-bg__legend', text: this.bgTT('independence') })]);
			['independent', 'guided'].forEach(function (v) {
				var id = 'tq-bg-ind-' + v;
				indSet.appendChild(el('div', { className: 'tq-bg__radio' }, [
					el('input', { type: 'radio', name: 'tq-bg-ind', id: id, value: v, onchange: function () {
						ind = v;
					} }),
					el('label', { 'for': id, text: self.bgTT('ind_' + v) })
				]));
			});
			indSet.appendChild(el('p', { className: 'tq-bg__direct', text: this.bgTT('directNote') }));
			form.appendChild(indSet);
			// Explanation.
			var counter = el('span', { className: 'tq-bg__counter', id: 'tq-bg-exp-count', 'aria-live': 'polite', text: fmt(this.bgTT('counter'), 0, lim.max) });
			var area = el('textarea', { id: 'tq-bg-exp', className: 'tq-bg__area', rows: '4', maxlength: String(lim.max + 50), 'aria-describedby': 'tq-bg-exp-hint tq-bg-exp-count', 'data-tq-bg-field': 'explanation' });
			area.addEventListener('input', function () {
				counter.textContent = fmt(self.bgTT('counter'), Pure.length(area.value), lim.max);
			});
			form.appendChild(el('div', { className: 'tq-bg__field' }, [
				el('label', { className: 'tq-bg__legend', 'for': 'tq-bg-exp', text: this.bgTT('explanation') }),
				el('p', { className: 'tq-bg__hint', id: 'tq-bg-exp-hint', text: this.bgTT('explainHint') + ' ' + fmt(this.bgTT('explainLimits'), lim.min, lim.max) }),
				area,
				counter
			]));
			form.appendChild(errors);
			var send = el('button', { type: 'button', className: 'tq-bg__btn', 'data-tq-bg-award': '', disabled: options.length ? null : true, text: this.bgTT('award') });
			var cancel = el('button', { type: 'button', className: 'tq-bg__btn tq-bg__btn--line', text: this.bgTT('cancel'), onclick: function () {
				self.bgClosePanel(true);
			} });
			form.appendChild(el('div', { className: 'tq-bg__actions' }, [send, cancel]));
			var mark = function (fields) {
				Array.prototype.forEach.call(form.querySelectorAll('[data-tq-bg-field]'), function (node) {
					var bad = fields.indexOf(node.getAttribute('data-tq-bg-field')) !== -1;
					if (bad) {
						node.setAttribute('aria-invalid', 'true');
						node.classList.add('is-invalid');
					} else {
						node.removeAttribute('aria-invalid');
						node.classList.remove('is-invalid');
					}
				});
			};
			send.addEventListener('click', function () {
				if (send.disabled) {
					return; // Already sending.
				}
				var fields = [];
				if (!picked) {
					fields.push('evidence');
				}
				if (!ind) {
					fields.push('independence');
				}
				if (!Pure.explanationOk(area.value, lim.min, lim.max)) {
					fields.push('explanation');
				}
				mark(fields);
				errors.textContent = fields.length ? self.bgTT('fixFields') : '';
				if (fields.length) {
					return;
				}
				send.disabled = true;
				send.textContent = self.bgTT('awarding');
				self.api('POST', 'learners/' + L.user_id + '/awards', {
					chapter_id: Number(self.cfg.chapterId),
					badge: badge,
					independence: ind,
					evidence_key: picked,
					explanation: Pure.clean(area.value),
					request_id: rid
				}).then(function (r) {
					if (!self.bgPanelLive(p.token)) {
						return;
					}
					if ((r.status === 200 || r.status === 201) && r.json && r.json.award) {
						self.bgAfterChange(L, badge, r.json.award, self.bgTT('awarded'));
						return;
					}
					send.disabled = false;
					send.textContent = self.bgTT('award');
					var f = (r.json && r.json.data && r.json.data.fields) || [];
					mark(Array.isArray(f) ? f : []);
					errors.textContent = r.status === 400 ? self.bgTT('fixFields') : self.bgTT('notSaved');
				}).catch(function () {
					if (self.bgPanelLive(p.token)) {
						send.disabled = false;
						send.textContent = self.bgTT('award');
						errors.textContent = self.bgTT('notSaved');
					}
				});
			});
		};

		/** The learner's verified stage, read-only (as in review by task). */
		App.prototype.bgShowWork = function (slot, L, key, token) {
			var self = this;
			slot.textContent = '';
			slot.appendChild(el('p', { className: 'tq-bg__about', text: this.bgStageLabel(key) }));
			var box = el('div', null, this.bgMsg(this.bgT('loading'), 'status'));
			slot.appendChild(box);
			if (!this.revSubmission) {
				box.textContent = '';
				return;
			}
			this.api('GET', 'chapters/' + this.cfg.chapterId + '/review/items/' + encodeURIComponent(key) + '?learner=' + L.user_id).then(function (r) {
				if (!self.bgPanelLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.cards) || !r.json.cards.length) {
					throw r;
				}
				var card = r.json.cards[0];
				box.textContent = '';
				if (card.state === 'not_started') {
					box.appendChild(el('p', { text: self.bgTT('notSent') }));
					return;
				}
				box.appendChild(self.revSubmission(card, 'tq-bg-work-' + L.user_id));
			}).catch(function (r) {
				if (self.bgPanelLive(token)) {
					self.bgFail(box, r, null);
				}
			});
		};

		/* ---------------- Details and revoke ---------------- */

		App.prototype.bgDetails = function (L, a, opener) {
			var self = this;
			var g = this.bgS().grid || {};
			var lim = g.limits || { reason: 300 };
			var p = this.bgPanel(this.bgTT('detailsTitle'), opener, false);
			var dl = el('dl', { className: 'tq-bg__dl' }, [
				el('dt', { text: this.bgTT('awardedBy') }), el('dd', { text: a.awarded_by || '' }),
				el('dt', { text: this.bgTT('awardedOn') }), el('dd', { text: longDate(a.awarded_at) }),
				el('dt', { text: this.bgTT('independence') }), el('dd', { text: this.bgTT('ind_' + a.independence) }),
				el('dt', { text: this.bgTT('evidenceUsed') }), el('dd', { text: a.evidence_key ? this.bgStageLabel(a.evidence_key) : '' }),
				el('dt', { text: this.bgTT('explanation') }), el('dd', { className: 'tq-bg__said-text', text: a.explanation })
			]);
			p.host.appendChild(el('div', { className: 'tq-bg__who' }, [gem(a.badge, 48, false, null), el('div', null, [
				el('p', { className: 'tq-bg__who-badge', text: this.bgName(a.badge) }),
				el('p', { className: 'tq-bg__who-learner', text: L.name })
			])]));
			p.host.appendChild(dl);
			if (!a.can_revoke) {
				p.host.appendChild(el('p', { className: 'tq-bg__note', text: this.bgTT('revokeOnly') }));
				return;
			}
			var errors = el('div', { className: 'tq-bg__errors', role: 'alert' });
			var area = el('textarea', { id: 'tq-bg-reason', className: 'tq-bg__area', rows: '3', maxlength: String((lim.reason || 300) + 50) });
			var btn = el('button', { type: 'button', className: 'tq-bg__btn tq-bg__btn--danger', 'data-tq-bg-revoke': '', text: this.bgTT('revoke') });
			p.host.appendChild(el('div', { className: 'tq-bg__field' }, [
				el('label', { className: 'tq-bg__legend', 'for': 'tq-bg-reason', text: this.bgTT('revokeReason') }),
				area,
				errors,
				el('div', { className: 'tq-bg__actions' }, [btn])
			]));
			btn.addEventListener('click', function () {
				var n = Pure.length(area.value);
				if (n < 1 || n > (lim.reason || 300)) {
					area.setAttribute('aria-invalid', 'true');
					errors.textContent = self.bgTT('fixFields');
					area.focus();
					return;
				}
				area.removeAttribute('aria-invalid');
				btn.disabled = true;
				btn.textContent = self.bgTT('revoking');
				self.api('POST', 'awards/' + a.id + '/revoke', { reason: Pure.clean(area.value) }).then(function (r) {
					if (!self.bgPanelLive(p.token)) {
						return;
					}
					if (r.status === 200 || r.status === 409) {
						self.bgAfterChange(L, a.badge, null, self.bgTT('revoked'));
						return;
					}
					btn.disabled = false;
					btn.textContent = self.bgTT('revoke');
					errors.textContent = r.status === 400 ? self.bgTT('fixFields') : self.bgTT('notSaved');
				}).catch(function () {
					if (self.bgPanelLive(p.token)) {
						btn.disabled = false;
						btn.textContent = self.bgTT('revoke');
						errors.textContent = self.bgTT('notSaved');
					}
				});
			});
		};

		/* ---------------- "Award a badge" on the learner view ---------------- */

		App.prototype.bgPick = function (userId, opener) {
			var self = this;
			var p = this.bgPanel(this.bgTT('pickBadge'), opener, false);
			p.host.appendChild(this.bgMsg(this.bgT('loading'), 'status'));
			this.bgLoadGrid().then(function (g) {
				if (!self.bgPanelLive(p.token)) {
					return;
				}
				var L = null;
				g.learners.forEach(function (row) {
					if (row.user_id === userId) {
						L = row;
					}
				});
				p.host.textContent = '';
				if (!L) {
					p.host.appendChild(el('p', { text: self.bgT('loadFailed') }));
					return;
				}
				p.host.appendChild(el('ul', { className: 'tq-bg__picks' }, KEYS.map(function (k) {
					var a = (L.awards || {})[k];
					return el('li', null, el('button', { type: 'button', className: 'tq-bg__pick' + (a ? ' is-earned' : ''), 'data-tq-bg-pick': k, onclick: function () {
						if (a) {
							self.bgDetails(L, a, opener);
						} else {
							self.bgAward(L, k, opener);
						}
					} }, [gem(k, 48, !a), el('span', { className: 'tq-bg__pick-name', text: self.bgName(k) }), el('span', { className: 'tq-bg__pick-state', text: a ? longDate(a.awarded_at) : self.bgT('notYet') })]));
				})));
				var first = p.host.querySelector('button');
				if (first) {
					first.focus();
				}
			}).catch(function (r) {
				if (self.bgPanelLive(p.token)) {
					self.bgFail(p.host, r, null);
				}
			});
		};

		if (App.prototype.revPaintLearner) {
			var revPaintLearner = App.prototype.revPaintLearner;
			App.prototype.revPaintLearner = function (data, token) {
				revPaintLearner.call(this, data, token);
				var c = this.cfg.badges;
				var host = this.refs && this.refs.revLearner;
				if (!c || !c.teacher || !host) {
					return;
				}
				var self = this;
				var btn = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-bg__awardbtn', 'data-tq-bg-award-learner': data.user_id }, [gem('planner', 20, false), el('span', { text: this.bgTT('awardButton') })]);
				btn.addEventListener('click', function () {
					self.bgPick(Number(data.user_id), btn);
				});
				host.insertBefore(el('div', { className: 'tq-bg__awardrow' }, [btn, el('span', { className: 'tq-bg__flash', role: 'status', 'data-tq-bg-flash': '' })]), host.firstChild);
			};
		}

		/* ---------------- Class overview: "Learners" opens My learners ---------------- */

		if (App.prototype.tsPaintOverview) {
			var tsPaintOverview = App.prototype.tsPaintOverview;
			App.prototype.tsPaintOverview = function (host, o) {
				tsPaintOverview.call(this, host, o);
				var c = this.cfg.badges;
				if (!c || !c.teacher) {
					return;
				}
				var card = host.querySelector('.tq-ts-card--learners .tq-ts-card__link');
				if (card) {
					var w = this.tsW ? this.tsW() : {};
					card.parentNode.replaceChild(el('a', { className: 'tq-ts-card__link', href: '#tq-t-learners', 'data-tq-bg-roster-link': '', text: w.roster || this.bgTT('rTitle') }), card);
				}
			};
		}

		/* ---------------- Teacher: My learners ---------------- */

		App.prototype.bgRoster = function (token) {
			var self = this;
			var s = this.bgS();
			s.body.appendChild(this.bgMsg(this.bgT('loading'), 'status'));
			this.api('GET', 'chapters/' + this.cfg.chapterId + '/learners').then(function (r) {
				if (!self.bgLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.learners)) {
					throw r;
				}
				s.roster = r.json;
				self.bgPaintRoster();
			}).catch(function (r) {
				if (self.bgLive(token)) {
					self.bgFail(s.body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.bgPaintRoster = function () {
			var self = this;
			var s = this.bgS();
			var data = s.roster;
			var body = s.body;
			body.textContent = '';
			if (!data.learners.length) {
				body.appendChild(el('p', { className: 'tq-bg__none', text: this.bgTT('noLearners') }));
				return;
			}
			var search = el('input', { type: 'search', id: 'tq-bg-search', className: 'tq-bg__input', autocomplete: 'off', value: s.query || '' });
			var sort = el('select', { id: 'tq-bg-sort', className: 'tq-bg__input' }, [
				el('option', { value: 'name', selected: s.sort === 'name' ? true : null, text: this.bgTT('sortName') }),
				el('option', { value: 'waiting', selected: s.sort === 'waiting' ? true : null, text: this.bgTT('sortWaiting') })
			]);
			body.appendChild(el('div', { className: 'tq-bg__tools' }, [
				el('div', { className: 'tq-bg__tool' }, [el('label', { className: 'tq-bg__legend', 'for': 'tq-bg-search', text: this.bgTT('search') }), search]),
				el('div', { className: 'tq-bg__tool' }, [el('label', { className: 'tq-bg__legend', 'for': 'tq-bg-sort', text: this.bgTT('sortBy') }), sort])
			]));
			var count = el('p', { className: 'tq-bg__count', role: 'status', 'aria-live': 'polite' });
			var listHost = el('div', { className: 'tq-bg__rosterwrap' });
			body.appendChild(count);
			body.appendChild(listHost);
			var msgs = !!data.messages;
			var paint = function () {
				listHost.textContent = '';
				var rows = Pure.sort(Pure.search(data.learners, s.query), s.sort);
				count.textContent = rows.length === 1 ? self.bgTT('nLearner') : fmt(self.bgTT('nLearners'), rows.length);
				if (!rows.length) {
					listHost.appendChild(el('p', { className: 'tq-bg__none', text: self.bgTT('noMatch') }));
					return;
				}
				var cols = [
					['colProgress', function (r) {
						return fmt(self.bgTT('nOf'), r.steps_verified, r.steps_total);
					}],
					['colActivities', function (r) {
						return r.activities_verified + '/' + r.activities_total;
					}],
					['colStages', function (r) {
						return r.stages_verified + '/' + r.stages_total;
					}],
					['colWaiting', function (r) {
						return String(r.waiting);
					}]
				];
				if (msgs) {
					cols.push(['colUnread', function (r) {
						return String(r.unread);
					}]);
				}
				cols.push(['colBadges', function (r) {
					return r.badges + '/' + r.badges_total;
				}]);
				if (rows.length && typeof rows[0].progression === 'string') {
					// 0.13.0: Eligible for the next chapter (9 steps + 7 stages + a passed challenge).
					cols.push(['colProgression', function (r) {
						return r.progression === 'eligible' ? self.bgTT('progEligible') : self.bgTT('progNotYet');
					}]);
				}
				cols.push(['colLast', function (r) {
					return r.last_activity ? longDate(r.last_activity) : self.bgTT('never');
				}]);
				// 0.14.0: a "Report" column while progress reports are on (reports.js).
				var report = !!(self.rpRosterCell && self.reportsOn && self.reportsOn());
				listHost.appendChild(el('table', { className: 'tq-bg__roster' }, [
					el('caption', { className: 'tq-work__sr', text: self.bgTT('rTitle') }),
					el('thead', null, el('tr', null, [el('th', { scope: 'col', text: self.bgTT('learner') })].concat(cols.map(function (c) {
						return el('th', { scope: 'col', text: self.bgTT(c[0]) });
					})).concat(report ? [el('th', { scope: 'col', text: self.rpT('colReport') })] : []))),
					el('tbody', null, rows.map(function (r) {
						return el('tr', { className: Number(r.waiting) > 0 ? 'has-waiting' : null }, [
							el('th', { scope: 'row', className: 'tq-bg__rname' }, el('a', { href: '#tq-learner-' + r.user_id, className: 'tq-bg__rlink', 'aria-label': fmt(self.bgTT('openLearner'), r.name) }, [
								el('span', { className: 'tq-bg__avatar', 'aria-hidden': 'true', text: r.initial || '?' }),
								el('span', { text: r.name })
							]))
						].concat(cols.map(function (c) {
							return el('td', { 'data-label': self.bgTT(c[0]) }, [el('span', { className: 'tq-bg__cell-label', 'aria-hidden': 'true', text: self.bgTT(c[0]) }), el('span', { className: 'tq-bg__cell-val', text: c[1](r) })]);
						})).concat(report ? [self.rpRosterCell(r)] : []));
					}))
				]));
			};
			search.addEventListener('input', function () {
				s.query = search.value;
				paint();
			});
			sort.addEventListener('change', function () {
				s.sort = sort.value === 'waiting' ? 'waiting' : 'name';
				paint();
			});
			paint();
		};

		/* ---------------- Celebration on any screen of the chapter page ---------------- */

		var render = App.prototype.render;
		App.prototype.render = function (key, focus) {
			var out = render.apply(this, arguments);
			var c = this.cfg.badges;
			if (c && c.learner && !c.preview && Array.isArray(c.unseen) && c.unseen.length && key !== 'badges') {
				this.bgCelebrate(c.unseen.map(function (u) {
					return u.id;
				}), c.unseen[0].badge);
			}
			return out;
		};
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { Pure: Pure };
	} else {
		window.TQBadges = { install: install, Pure: Pure };
	}
}());
