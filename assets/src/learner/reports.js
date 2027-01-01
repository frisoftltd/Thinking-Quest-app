/**
 * Tangnest Thinking Quest - progress reports (0.14.0). Teachers of the course only.
 *
 *   #tq-t-reports    Progress reports: one row per learner (Verified N/18, Exam, Badges n/5,
 *                    Progression, Report), search by name, sort by name (default) or verified.
 *   #tq-t-report-N   One learner's report: name, "Chapter 1 · Progress report", Print / Save PDF
 *                    (window.print with the print stylesheet in reports.css), the summary line,
 *                    the Section / Status / Evidence level table, History, Teacher notes and the
 *                    "Report summary" (0..2000 characters, saved on blur and with Save, printed
 *                    as text).
 *
 * Links: My learners gets a "Report" column and the learner view a "Progress report" link. The
 * page shows the learner's name only (no e-mail address, username or id). Texts come from
 * i18n.reports, which only teachers of the course receive.
 */
(function () {
	'use strict';

	var Pure = {
		/** Characters as PHP mb_strlen counts them (code points). */
		length: function (text) {
			return Array.from(String(text || '')).length;
		},
		search: function (rows, query) {
			var q = String(query || '').trim().toLowerCase();
			return (rows || []).filter(function (r) {
				return !q || String(r.name || '').toLowerCase().indexOf(q) !== -1;
			});
		},
		sort: function (rows, by) {
			return (rows || []).slice().sort(function (a, b) {
				if (by === 'verified' && a.steps_verified !== b.steps_verified) {
					return b.steps_verified - a.steps_verified;
				}
				var c = String(a.name || '').localeCompare(String(b.name || ''), undefined, { sensitivity: 'base' });
				return c !== 0 ? c : a.user_id - b.user_id;
			});
		},
		/** "85/100", "Pending" or "—". */
		exam: function (row, t) {
			if (row.exam_best !== null && row.exam_best !== undefined) {
				return String(t.examTotal || '%s/100').replace('%s', String(row.exam_best));
			}
			return row.exam_pending ? (t.pending || 'Pending') : (t.none || '—');
		},
		/** Section label: "Activity 1 · Predict", "Project stage 3", "Level-Up Challenge · Written answer 1". */
		section: function (row, t, fmt) {
			if (row.kind === 'stage') {
				return fmt(t.secStage, row.number);
			}
			if (row.kind === 'exam') {
				return fmt(t.secExam, row.number);
			}
			if (row.kind === 'badge') {
				return fmt(t.secBadge, (t.badgeNames || {})[row.badge] || row.badge);
			}
			var step = (t.steps || {})[row.step];
			return step ? fmt(t.secActStep, row.number, step) : fmt(t.secAct, row.number);
		}
	};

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

		App.prototype.isReportKey = function (key) {
			return /^(t-reports|t-report-\d+)$/.test(String(key || ''));
		};

		App.prototype.reportsOn = function () {
			var c = this.cfg.reports;
			return !!(c && c.teacher);
		};

		App.prototype.rpT = function (k) {
			var t = (this.t && this.t.reports) || {};
			return typeof t[k] === 'string' ? t[k] : '';
		};

		App.prototype.rpAll = function () {
			return (this.t && this.t.reports) || {};
		};

		App.prototype.rpS = function () {
			if (!this.rpState) {
				this.rpState = { token: 0, query: '', sort: 'name', note: null };
			}
			return this.rpState;
		};

		App.prototype.rpLive = function (token) {
			return this.rpS().token === token && !!this.screen && this.isReportKey(this.current);
		};

		App.prototype.rpMsg = function (text, role) {
			return el('p', { className: 'tq-rp__msg', role: role || null, text: text });
		};

		App.prototype.rpFail = function (host, r) {
			var self = this;
			host.textContent = '';
			var code = r && r.status;
			host.appendChild(el('div', { className: 'tq-rp__problem', role: 'alert' }, [
				el('p', { text: code === 401 ? this.rpT('signIn') : (code === 403 ? this.rpT('forbidden') : this.rpT('loadFailed')) }),
				el('button', { type: 'button', className: 'tq-work__btn tq-rp__noprint', text: this.rpT('retry'), onclick: function () {
					self.render(self.current, 'title');
				} })
			]));
		};

		/* ---------------- Print: only the report ---------------- */

		/** Marks the report's ancestors so the print stylesheet hides everything else. */
		App.prototype.rpPrintPath = function (on) {
			var root = document.documentElement;
			Array.prototype.forEach.call(document.querySelectorAll('.tq-rp-path'), function (n) {
				n.classList.remove('tq-rp-path');
			});
			root.classList.toggle('tq-rp-open', !!on);
			var s = this.rpState;
			if (!on || !s || !s.wrap) {
				return;
			}
			for (var n = s.wrap.parentNode; n && n !== document.body && n !== root; n = n.parentNode) {
				if (n.classList) {
					n.classList.add('tq-rp-path');
				}
			}
		};

		/* ---------------- Screen ---------------- */

		App.prototype.renderReports = function (key) {
			var s = this.rpS();
			s.token++;
			var one = key !== 't-reports';
			var body = el('div', { className: 'tq-rp__body' });
			var wrap = el('div', { className: 'tq-work__inner tq-rp ' + (one ? 'tq-rp--one' : 'tq-rp--list') }, [body]);
			s.body = body;
			s.wrap = wrap;
			s.note = null;
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-rp__title', tabindex: '-1', text: one ? this.rpT('loading') : this.rpT('lTitle') });
			this.refs.title = title;
			s.title = title;
			body.appendChild(el('div', { className: 'tq-rp__head' }, [title]));
			var token = s.token;
			if (one) {
				this.rpReport(Number(key.slice(9)), token);
			} else {
				this.rpList(token);
			}
			return wrap;
		};

		/* ---------------- List ---------------- */

		App.prototype.rpList = function (token) {
			var self = this;
			var s = this.rpS();
			s.body.appendChild(el('p', { className: 'tq-rp__intro', text: this.rpT('lIntro') }));
			var host = el('div', { className: 'tq-rp__listwrap' }, this.rpMsg(this.rpT('loading'), 'status'));
			s.body.appendChild(host);
			this.api('GET', 'chapters/' + this.cfg.reports.chapter + '/reports').then(function (r) {
				if (!self.rpLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.learners)) {
					throw r;
				}
				self.rpPaintList(host, r.json);
			}).catch(function (r) {
				if (self.rpLive(token)) {
					self.rpFail(host, r);
				}
			});
		};

		App.prototype.rpPaintList = function (host, data) {
			var self = this;
			var s = this.rpS();
			var t = this.rpAll();
			host.textContent = '';
			if (!data.learners.length) {
				host.appendChild(this.rpMsg(this.rpT('noLearners')));
				return;
			}
			var search = el('input', { type: 'search', id: 'tq-rp-search', className: 'tq-rp__input', autocomplete: 'off', value: s.query || '' });
			var sort = el('select', { id: 'tq-rp-sort', className: 'tq-rp__input' }, [
				el('option', { value: 'name', selected: s.sort === 'name' ? true : null, text: this.rpT('sortName') }),
				el('option', { value: 'verified', selected: s.sort === 'verified' ? true : null, text: this.rpT('sortVerified') })
			]);
			host.appendChild(el('div', { className: 'tq-rp__tools' }, [
				el('div', { className: 'tq-rp__tool' }, [el('label', { className: 'tq-rp__label', 'for': 'tq-rp-search', text: this.rpT('search') }), search]),
				el('div', { className: 'tq-rp__tool' }, [el('label', { className: 'tq-rp__label', 'for': 'tq-rp-sort', text: this.rpT('sortBy') }), sort])
			]));
			var count = el('p', { className: 'tq-rp__count', role: 'status', 'aria-live': 'polite' });
			var tableHost = el('div', { className: 'tq-rp__tablewrap' });
			host.appendChild(count);
			host.appendChild(tableHost);
			var cell = function (label, value) {
				return el('td', { 'data-label': label }, [el('span', { className: 'tq-rp__cell-label', 'aria-hidden': 'true', text: label }), el('span', { className: 'tq-rp__cell-val', text: value })]);
			};
			var paint = function () {
				tableHost.textContent = '';
				var rows = Pure.sort(Pure.search(data.learners, s.query), s.sort);
				count.textContent = rows.length === 1 ? self.rpT('nLearner') : fmt(self.rpT('nLearners'), rows.length);
				if (!rows.length) {
					tableHost.appendChild(self.rpMsg(self.rpT('noMatch')));
					return;
				}
				tableHost.appendChild(el('table', { className: 'tq-rp__table tq-rp__table--list' }, [
					el('caption', { className: 'tq-work__sr', text: self.rpT('lTitle') }),
					el('thead', null, el('tr', null, [
						el('th', { scope: 'col', text: self.rpT('colLearner') }),
						el('th', { scope: 'col', text: self.rpT('colVerified') }),
						el('th', { scope: 'col', text: self.rpT('colExam') }),
						el('th', { scope: 'col', text: self.rpT('colBadges') }),
						el('th', { scope: 'col', text: self.rpT('colProg') }),
						el('th', { scope: 'col', className: 'tq-work__sr', text: self.rpT('colReport') })
					])),
					el('tbody', null, rows.map(function (r) {
						return el('tr', null, [
							el('th', { scope: 'row', className: 'tq-rp__name' }, [el('span', { className: 'tq-rp__avatar', 'aria-hidden': 'true', text: r.initial || '?' }), el('span', { text: r.name })]),
							cell(self.rpT('colVerified'), fmt(self.rpT('nOf'), r.steps_verified, r.steps_total)),
							cell(self.rpT('colExam'), Pure.exam(r, t)),
							cell(self.rpT('colBadges'), fmt(self.rpT('nOf'), r.badges, r.badges_total)),
							cell(self.rpT('colProg'), r.progression === 'eligible' ? self.rpT('eligible') : self.rpT('notYet')),
							el('td', { className: 'tq-rp__action' }, self.rpReportLink(r, 'tq-work__btn tq-work__btn--sm', self.rpT('report')))
						]);
					}))
				]));
			};
			search.addEventListener('input', function () {
				s.query = search.value;
				paint();
			});
			sort.addEventListener('change', function () {
				s.sort = sort.value === 'verified' ? 'verified' : 'name';
				paint();
			});
			paint();
		};

		/** The "Report" link of a learner row (list and My learners). */
		App.prototype.rpReportLink = function (r, className, text) {
			return el('a', { className: className, href: '#tq-t-report-' + Number(r.user_id), 'data-tq-rp-open': Number(r.user_id), 'aria-label': fmt(this.rpT('openReport'), r.name), text: text });
		};

		/* ---------------- One report ---------------- */

		App.prototype.rpReport = function (id, token) {
			var self = this;
			var s = this.rpS();
			var host = el('div', { className: 'tq-rp__reportwrap' }, this.rpMsg(this.rpT('loading'), 'status'));
			s.body.insertBefore(el('a', { className: 'tq-rp__back tq-rp__noprint', href: '#tq-t-reports', text: '← ' + this.rpT('back') }), s.body.firstChild);
			s.body.appendChild(host);
			this.api('GET', 'chapters/' + this.cfg.reports.chapter + '/reports/' + encodeURIComponent(id)).then(function (r) {
				if (!self.rpLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !r.json.report) {
					throw r;
				}
				self.rpPaintReport(host, r.json.report, id);
			}).catch(function (r) {
				if (self.rpLive(token)) {
					s.title.textContent = self.rpT('lTitle');
					self.rpFail(host, r);
				}
			});
		};

		App.prototype.rpPaintReport = function (host, rep, id) {
			var self = this;
			var s = this.rpS();
			var t = this.rpAll();
			var sum = rep.summary || {};
			host.textContent = '';
			s.title.textContent = sum.name || '';
			var head = s.body.querySelector('.tq-rp__head');
			head.appendChild(el('p', { className: 'tq-rp__sub', text: this.rpT('rSub') }));
			head.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--primary tq-rp__print tq-rp__noprint', 'data-tq-rp-print': '', text: this.rpT('print'), onclick: function () {
				self.rpPrintPath(true);
				window.print();
			} }));

			var examText = rep.exam ? Pure.exam(sum, t) : this.rpT('none');
			host.appendChild(el('section', { className: 'tq-rp__card tq-rp__summary', 'aria-label': this.rpT('lTitle') }, [
				el('p', { className: 'tq-rp__line' }, [
					el('span', { className: 'tq-rp__stat', text: fmt(this.rpT('sumVerified'), sum.steps_verified, sum.steps_total) }),
					el('span', { className: 'tq-rp__stat', text: fmt(this.rpT('sumExam'), examText) }),
					el('span', { className: 'tq-rp__stat', text: fmt(this.rpT('sumBadges'), sum.badges, sum.badges_total) })
				]),
				el('p', { className: 'tq-rp__prog tq-rp__prog--' + (sum.progression === 'eligible' ? 'eligible' : 'not-yet'), text: sum.progression === 'eligible' ? this.rpT('progEligible') : this.rpT('progNotYet') })
			]));

			var statuses = t.status || {};
			var levels = t.levels || {};
			host.appendChild(el('section', { className: 'tq-rp__card', 'aria-labelledby': 'tq-rp-sec' }, [
				el('h3', { id: 'tq-rp-sec', className: 'tq-rp__h', text: this.rpT('sections') }),
				el('table', { className: 'tq-rp__table tq-rp__table--sections' }, [
					el('thead', null, el('tr', null, [
						el('th', { scope: 'col', text: this.rpT('colSection') }),
						el('th', { scope: 'col', text: this.rpT('colStatus') }),
						el('th', { scope: 'col', text: this.rpT('colLevel') })
					])),
					el('tbody', null, (rep.sections || []).map(function (row) {
						return el('tr', null, [
							el('th', { scope: 'row', text: Pure.section(row, t, fmt) }),
							el('td', null, el('span', { className: 'tq-rp__st tq-rp__st--' + row.status, text: statuses[row.status] || row.status })),
							el('td', { text: levels[row.level] || self.rpT('none') })
						]);
					}))
				])
			]));

			var decisions = t.decisions || {};
			var hist = rep.history || [];
			host.appendChild(el('section', { className: 'tq-rp__card', 'aria-labelledby': 'tq-rp-hist' }, [
				el('h3', { id: 'tq-rp-hist', className: 'tq-rp__h', text: this.rpT('history') }),
				hist.length ? el('table', { className: 'tq-rp__table tq-rp__table--history' }, [
					el('thead', null, el('tr', null, [
						el('th', { scope: 'col', text: this.rpT('colDate') }),
						el('th', { scope: 'col', text: this.rpT('colSection') }),
						el('th', { scope: 'col', text: this.rpT('colDecision') }),
						el('th', { scope: 'col', text: this.rpT('colReviewer') })
					])),
					el('tbody', null, hist.map(function (e) {
						return el('tr', null, [
							el('td', { text: longDate(e.at) }),
							el('td', { text: Pure.section(e, t, fmt) }),
							el('td', { text: decisions[e.decision] || e.decision }),
							el('td', { text: e.by || self.rpT('none') })
						]);
					}))
				]) : this.rpMsg(this.rpT('noHistory'))
			]));

			var notes = el('div', { className: 'tq-rp__notes' });
			(rep.comments || []).forEach(function (c) {
				notes.appendChild(el('div', { className: 'tq-rp__note' }, [el('p', { className: 'tq-rp__note-h', text: Pure.section(c, t, fmt) }), el('p', { className: 'tq-rp__note-text', text: c.comment })]));
			});
			(rep.badges || []).forEach(function (b) {
				notes.appendChild(el('div', { className: 'tq-rp__note tq-rp__note--badge' }, [
					el('p', { className: 'tq-rp__note-h', text: Pure.section({ kind: 'badge', badge: b.badge }, t, fmt) + (levels[b.independence] ? ' · ' + levels[b.independence] : '') }),
					el('p', { className: 'tq-rp__note-text', text: b.explanation })
				]));
			});
			if (!notes.children.length) {
				notes.appendChild(this.rpMsg(this.rpT('noNotes')));
			}
			var card = el('section', { className: 'tq-rp__card', 'aria-labelledby': 'tq-rp-notes' }, [el('h3', { id: 'tq-rp-notes', className: 'tq-rp__h', text: this.rpT('notes') }), notes]);
			card.appendChild(this.rpSummaryBox(rep, id));
			host.appendChild(card);
			this.rpPrintPath(true);
		};

		/* ---------------- Report summary ---------------- */

		App.prototype.rpSummaryBox = function (rep, id) {
			var self = this;
			var s = this.rpS();
			var max = Number(this.cfg.reports.max) || 2000;
			var note = rep.note || {};
			var state = { id: id, saved: note.summary || '', saving: false, again: false };
			s.note = state;
			var area = el('textarea', { id: 'tq-rp-summary', className: 'tq-rp__area tq-rp__noprint', rows: 6, 'aria-describedby': 'tq-rp-summary-help tq-rp-summary-count' });
			area.value = state.saved;
			var counter = el('p', { id: 'tq-rp-summary-count', className: 'tq-rp__counter tq-rp__noprint' });
			var flash = el('p', { className: 'tq-rp__flash tq-rp__noprint', role: 'status', 'aria-live': 'polite' });
			var last = el('p', { className: 'tq-rp__last tq-rp__noprint' });
			var printed = el('div', { className: 'tq-rp__printed', 'aria-hidden': 'true' });
			var save = el('button', { type: 'button', className: 'tq-work__btn tq-rp__save tq-rp__noprint', 'data-tq-rp-save': '', text: this.rpT('save') });
			var showLast = function (n) {
				last.textContent = n && n.updated_at ? fmt(self.rpT('lastSaved'), longDate(n.updated_at), n.updated_by || self.rpT('none')) : '';
			};
			var refresh = function () {
				var n = Pure.length(area.value);
				counter.textContent = fmt(self.rpT('counter'), n, max);
				counter.classList.toggle('is-over', n > max);
				printed.textContent = area.value.trim() ? area.value : self.rpT('noSummary');
			};
			state.send = function () {
				var text = area.value;
				if (Pure.length(text) > max) {
					flash.textContent = fmt(self.rpT('tooLong'), max);
					flash.className = 'tq-rp__flash tq-rp__noprint is-error';
					return;
				}
				if (text === state.saved) {
					return;
				}
				if (state.saving) {
					state.again = true;
					return;
				}
				state.saving = true; // The Save button stays enabled: Tab from the box lands on it while this runs.
				flash.className = 'tq-rp__flash tq-rp__noprint';
				flash.textContent = self.rpT('saving');
				self.api('PUT', 'chapters/' + self.cfg.reports.chapter + '/reports/' + encodeURIComponent(state.id) + '/summary', { summary: text }).then(function (r) {
					state.saving = false;
					if (r.status !== 200 || !r.json || !r.json.note) {
						throw r;
					}
					state.saved = text;
					showLast(r.json.note);
					flash.textContent = self.rpT('saved');
					if (state.again) {
						state.again = false;
						state.send();
					}
				}).catch(function (r) {
					state.saving = false;
					flash.className = 'tq-rp__flash tq-rp__noprint is-error';
					flash.textContent = r && r.status === 400 ? fmt(self.rpT('tooLong'), max) : self.rpT('notSaved');
				});
			};
			state.dirty = function () {
				return area.value !== state.saved;
			};
			area.addEventListener('input', refresh);
			area.addEventListener('blur', function () {
				state.send();
			});
			save.addEventListener('click', function () {
				state.send();
			});
			refresh();
			showLast(note);
			return el('div', { className: 'tq-rp__summarybox' }, [
				el('h3', { className: 'tq-rp__h tq-rp__h--sub' }, el('label', { 'for': 'tq-rp-summary', text: this.rpT('summary') })),
				el('p', { id: 'tq-rp-summary-help', className: 'tq-rp__help tq-rp__noprint', text: this.rpT('summaryHelp') }),
				area,
				el('div', { className: 'tq-rp__saverow tq-rp__noprint' }, [save, counter]),
				flash,
				last,
				printed
			]);
		};

		/* Leaving a report: an unsaved summary is sent; the print marks are removed. */
		var render = App.prototype.render;
		App.prototype.render = function (key) {
			var s = this.rpState;
			if (s && s.shown !== key) {
				if (s.note && s.note.dirty && s.note.dirty()) {
					s.note.send();
				}
				s.shown = this.isReportKey(key) ? key : null;
				this.rpPrintPath(false);
			}
			return render.apply(this, arguments);
		};
		if (typeof window !== 'undefined') {
			window.addEventListener('beforeprint', function () {
				var apps = (window.TQReports && window.TQReports.apps) || [];
				apps.forEach(function (app) {
					if (app.rpState && app.current && /^t-report-\d+$/.test(app.current)) {
						app.rpPrintPath(true);
					}
				});
			});
		}
		var rpSeen = App.prototype.rpS;
		App.prototype.rpS = function () {
			var first = !this.rpState;
			var out = rpSeen.call(this);
			if (first && typeof window !== 'undefined' && window.TQReports) {
				window.TQReports.apps = (window.TQReports.apps || []).concat([this]);
			}
			return out;
		};

		/* ---------------- Links: learner view and My learners ---------------- */

		if (App.prototype.revPaintLearner) {
			var revPaintLearner = App.prototype.revPaintLearner;
			App.prototype.revPaintLearner = function (data, token) {
				revPaintLearner.call(this, data, token);
				var host = this.refs && this.refs.revLearner;
				if (!this.reportsOn() || !host || !data || !data.user_id) {
					return;
				}
				host.insertBefore(el('p', { className: 'tq-rp__learnerlink' }, el('a', { className: 'tq-work__btn tq-work__btn--sm', href: '#tq-t-report-' + Number(data.user_id), 'data-tq-rp-learner': Number(data.user_id), text: this.rpT('learnerLink') })), host.firstChild);
			};
		}

		/** My learners: the "Report" cell of a roster row (badges.js asks for it). */
		App.prototype.rpRosterCell = function (r) {
			return el('td', { className: 'tq-rp__rostercell', 'data-label': this.rpT('colReport') }, this.rpReportLink(r, 'tq-rp__rosterlink', this.rpT('report')));
		};
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { Pure: Pure };
	} else {
		window.TQReports = { install: install, Pure: Pure };
	}
}());
