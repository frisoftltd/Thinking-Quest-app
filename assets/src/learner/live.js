/**
 * Tangnest Thinking Quest - 0.10.0 live classes on the chapter page.
 *
 *   #tq-live    learner page: next class large (Join), then coming, then past (collapsed).
 *   #tq-t-live  teacher screen: plan, edit and cancel live classes of a course.
 *
 * Installed into work.js (window.TQLive.install). Only while live classes are on (the page
 * config has `live`). The Join link opens Google Meet in a new tab, from 10 minutes before the
 * start until the end. Staff preview and the Student demo are read-only (no Join, no form).
 * Nothing typed here is stored in the browser.
 */
(function () {
	'use strict';

	var MEET_RE = /^https:\/\/meet\.google\.com\/[a-z]{3}-[a-z]{4}-[a-z]{3}$/;
	var LENGTHS = [30, 45, 60, 90];

	var Pure = {
		/** 'before' | 'open' | 'finished' at now (Unix seconds). */
		joinState: function (s, now) {
			if (now < s.opens) {
				return 'before';
			}
			return now < s.end ? 'open' : 'finished';
		},
		/** The link is usable now. */
		canJoin: function (s, now, readOnly) {
			return !readOnly && s.status === 'planned' && !!s.url && Pure.joinState(s, now) === 'open';
		},
		/** Clean Meet link or ''. */
		meetUrl: function (v) {
			v = String(v || '').trim().toLowerCase();
			return MEET_RE.test(v) ? v : '';
		},
		/** Minutes 15..240 or 0. */
		minutes: function (v) {
			if (!/^\d{1,3}$/.test(String(v).trim())) {
				return 0;
			}
			var m = parseInt(v, 10);
			return m >= 15 && m <= 240 ? m : 0;
		},
		/** Fields that are wrong (same names as the server). */
		check: function (f) {
			var bad = [];
			if (!String(f.title || '').trim()) {
				bad.push('title');
			}
			if (!/^\d{4}-\d{2}-\d{2}$/.test(f.date || '') || !/^([01]\d|2[0-3]):[0-5]\d$/.test(f.time || '')) {
				bad.push('when');
			}
			if (!Pure.minutes(f.minutes)) {
				bad.push('minutes');
			}
			if (!Pure.meetUrl(f.meet_url)) {
				bad.push('meet_url');
			}
			return bad;
		},
		/** Length choice for a value: one of LENGTHS or 'custom'. */
		lengthChoice: function (m) {
			return LENGTHS.indexOf(Number(m)) >= 0 ? String(m) : 'custom';
		},
		/** Next planned class that has not ended (the list is soonest first). */
		next: function (list, now) {
			for (var i = 0; i < list.length; i++) {
				if (list[i].status === 'planned' && now < list[i].end) {
					return list[i];
				}
			}
			return null;
		},
		requestId: function () {
			var a = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var out = 'live-';
			for (var i = 0; i < 24; i++) {
				out += a.charAt(Math.floor(Math.random() * a.length));
			}
			return out;
		}
	};

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;

		App.prototype.isLiveKey = function (key) {
			return key === 'live' || key === 't-live';
		};

		App.prototype.liveOn = function (key) {
			var c = this.cfg.live;
			if (!c || !c.course) {
				return false;
			}
			if (key === 't-live') {
				return !!c.manage && !!(this.cfg.workspace && this.cfg.workspace.tshell);
			}
			return !!c.view && !(this.cfg.workspace && this.cfg.workspace.tshell);
		};

		App.prototype.liveT = function (k) {
			var t = (this.t && this.t.live) || {};
			return t[k] || '';
		};

		App.prototype.liveState = function () {
			if (!this.liveS) {
				this.liveS = { course: this.cfg.live.course, token: 0, timer: null, skew: 0, coming: [], past: [], form: null, confirm: 0, msg: '' };
			}
			return this.liveS;
		};

		App.prototype.liveNow = function () {
			return Math.floor(Date.now() / 1000) + this.liveState().skew;
		};

		App.prototype.liveReadOnly = function () {
			return !!(this.preview || this.cfg.preview || this.cfg.live.preview);
		};

		/** The screen (work.js render()). */
		App.prototype.renderLive = function (key) {
			var self = this;
			var s = this.liveState();
			var teacher = key === 't-live';
			s.token++;
			s.form = null;
			s.confirm = 0;
			var token = s.token;
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-live__title', tabindex: '-1', text: this.liveT(teacher ? 'teacherTitle' : 'title') });
			this.refs.title = title;
			var head = el('div', { className: 'tq-live__head' }, [
				el('span', { className: 'tq-live__eyebrow', text: this.liveT(teacher ? 'teacherEyebrow' : 'eyebrow') }),
				title,
				el('p', { className: 'tq-live__intro', text: this.liveT(teacher ? 'teacherIntro' : 'intro') })
			]);
			var body = el('div', { className: 'tq-live__body', 'aria-live': 'polite' }, el('p', { className: 'tq-live__msg', text: this.liveT('loading') }));
			var wrap = el('div', { className: 'tq-work__inner tq-live' + (teacher ? ' tq-live--teacher' : ' tq-live--learner') }, [head, body]);
			s.body = body;
			s.teacher = teacher;
			this.liveLoad(token);
			if (s.timer) {
				clearInterval(s.timer);
			}
			s.timer = setInterval(function () {
				if (!self.screen || !self.current || !self.isLiveKey(self.current)) {
					clearInterval(s.timer);
					s.timer = null;
					return;
				}
				self.liveTick();
			}, 30000);
			return wrap;
		};

		App.prototype.liveLoad = function (token) {
			var self = this;
			var s = this.liveState();
			var base = 'courses/' + s.course + '/sessions?scope=';
			Promise.all([this.api('GET', base + 'coming'), this.api('GET', base + 'past')]).then(function (r) {
				if (token !== s.token) {
					return;
				}
				if (r[0].status !== 200 || !r[0].json || r[1].status !== 200 || !r[1].json) {
					throw new Error('load');
				}
				s.skew = typeof r[0].json.now === 'number' ? r[0].json.now - Math.floor(Date.now() / 1000) : 0;
				s.coming = r[0].json.sessions || [];
				s.past = r[1].json.sessions || [];
				self.liveDraw();
			}).catch(function () {
				if (token !== s.token) {
					return;
				}
				s.body.textContent = '';
				s.body.appendChild(el('p', { className: 'tq-live__msg tq-live__msg--error', role: 'alert', text: self.liveT('loadFailed') }));
			});
		};

		/** Every 30 s: Join opens and closes on time; a class that ended moves to Past. */
		App.prototype.liveTick = function () {
			var s = this.liveState();
			if (s.form || s.confirm) {
				this.liveRefreshJoins();
				return;
			}
			var now = this.liveNow();
			var moved = false;
			s.coming = s.coming.filter(function (x) {
				if (now >= x.end) {
					s.past.unshift(x);
					moved = true;
					return false;
				}
				return true;
			});
			if (moved) {
				this.liveDraw(true);
			} else {
				this.liveRefreshJoins();
			}
		};

		App.prototype.liveRefreshJoins = function () {
			var self = this;
			var s = this.liveState();
			if (!s.body) {
				return;
			}
			Array.prototype.forEach.call(s.body.querySelectorAll('[data-tq-live-join]'), function (node) {
				var id = Number(node.getAttribute('data-tq-live-join'));
				var item = s.coming.concat(s.past).filter(function (x) {
					return x.id === id;
				})[0];
				if (item) {
					var fresh = self.liveJoin(item, node.className.indexOf('tq-live__join--sm') >= 0);
					if (document.activeElement === node) {
						node.parentNode.replaceChild(fresh, node);
						fresh.focus();
					} else {
						node.parentNode.replaceChild(fresh, node);
					}
				}
			});
		};

		/** The Join control: a link while open; otherwise "Opens at 16:50" / "Finished" (not a link). */
		App.prototype.liveJoin = function (x, small) {
			var now = this.liveNow();
			var ro = this.liveReadOnly() || this.liveState().teacher;
			var state = Pure.joinState(x, now);
			var label;
			if (x.status === 'cancelled') {
				label = this.liveT('cancelled');
			} else if (state === 'finished') {
				label = this.liveT('finished');
			} else if (state === 'before') {
				label = fmt(this.liveT('opensAt'), x.opensAt);
			} else {
				label = this.liveT('join');
			}
			var cls = 'tq-live__join' + (small ? ' tq-live__join--sm' : '');
			var icon = el('span', { className: 'tq-live__join-ic', 'aria-hidden': 'true' });
			if (Pure.canJoin(x, now, ro)) {
				return el('a', { className: cls, href: x.url, target: '_blank', rel: 'noopener', 'data-tq-live-join': x.id }, [icon, el('span', { text: label }), el('span', { className: 'tq-sr', text: ' ' + this.liveT('newTab') })]);
			}
			if (state === 'open' && x.status === 'planned' && ro) {
				label = this.liveT(this.liveState().teacher ? 'nowOn' : 'join');
			}
			return el('a', { className: cls + ' is-off', 'aria-disabled': 'true', 'data-tq-live-join': x.id }, [icon, el('span', { text: label })]);
		};

		App.prototype.liveWhen = function (x) {
			return fmt(this.liveT('when'), x.day, x.dateText, x.time, x.endTime);
		};

		/** Draws the lists (and the form when open). keepFocus: after a tick. */
		App.prototype.liveDraw = function (keepFocus) {
			var self = this;
			var s = this.liveState();
			var now = this.liveNow();
			var c = this.cfg.live;
			var body = s.body;
			if (!body) {
				return;
			}
			body.textContent = '';
			if (s.msg) {
				body.appendChild(el('p', { className: 'tq-live__done', role: 'status', tabindex: '-1', text: s.msg }));
				s.msg = '';
			}
			if (s.teacher) {
				body.appendChild(this.liveTeacherBar());
				if (s.form) {
					body.appendChild(this.liveForm());
				}
			} else if (this.liveReadOnly()) {
				body.appendChild(el('p', { className: 'tq-live__ro', role: 'note', text: this.liveT('readOnly') }));
			}
			var next = Pure.next(s.coming, now);
			var rest = s.coming.filter(function (x) {
				return x !== next;
			});
			if (!next && !rest.length) {
				body.appendChild(el('p', { className: 'tq-live__empty', text: this.liveT(s.teacher ? 'teacherEmpty' : 'empty') }));
			}
			if (next) {
				body.appendChild(this.liveNext(next));
			}
			if (rest.length) {
				body.appendChild(el('section', { className: 'tq-live__sec', 'aria-labelledby': 'tq-live-coming' }, [
					el('h3', { id: 'tq-live-coming', className: 'tq-live__h3', text: this.liveT('coming') }),
					el('ul', { className: 'tq-live__list' }, rest.map(function (x) {
						return self.liveRow(x, false);
					}))
				]));
			}
			if (s.past.length) {
				body.appendChild(el('details', { className: 'tq-live__past' }, [
					el('summary', { className: 'tq-live__h3', text: fmt(this.liveT('past'), s.past.length) }),
					el('ul', { className: 'tq-live__list' }, s.past.map(function (x) {
						return self.liveRow(x, true);
					}))
				]));
			}
			if (s.teacher && c.mirrorNote) {
				body.appendChild(el('p', { className: 'tq-live__note', text: this.liveT('mirrorNote') }));
			}
			if (!keepFocus && s.focus) {
				var f = body.querySelector(s.focus);
				s.focus = null;
				if (f) {
					f.focus();
				}
			}
		};

		/** The next class, large. */
		App.prototype.liveNext = function (x) {
			var kids = [
				el('span', { className: 'tq-live__badge', text: this.liveT('next') }),
				el('h3', { className: 'tq-live__name', text: x.title }),
				el('p', { className: 'tq-live__when', text: this.liveWhen(x) }),
				el('p', { className: 'tq-live__meta', text: fmt(this.liveT('length'), x.minutes) + (x.teacher ? ' · ' + fmt(this.liveT('with'), x.teacher) : '') + (x.classroom ? ' · ' + x.classroom : '') })
			];
			if (x.note) {
				kids.push(el('p', { className: 'tq-live__note-text', text: x.note }));
			}
			var actions = el('div', { className: 'tq-live__actions' }, [this.liveJoin(x, false)]);
			if (this.liveState().teacher) {
				this.liveManage(actions, x);
			}
			kids.push(actions);
			if (this.liveState().teacher && this.liveState().confirm === x.id) {
				kids.push(this.liveConfirm(x));
			}
			return el('section', { className: 'tq-live__next' + (x.status === 'cancelled' ? ' is-cancelled' : ''), 'aria-label': this.liveT('next') }, kids);
		};

		App.prototype.liveRow = function (x, past) {
			var s = this.liveState();
			var kids = [
				el('div', { className: 'tq-live__row-main' }, [
					el('p', { className: 'tq-live__row-when', text: this.liveWhen(x) }),
					el('p', { className: 'tq-live__row-title', text: x.title + (x.classroom ? ' · ' + x.classroom : '') + (x.status === 'cancelled' ? ' · ' + this.liveT('cancelled') : '') })
				])
			];
			var actions = el('div', { className: 'tq-live__row-actions' });
			if (!past) {
				actions.appendChild(this.liveJoin(x, true));
			}
			if (s.teacher && !past) {
				this.liveManage(actions, x);
			}
			kids.push(actions);
			if (s.teacher && s.confirm === x.id) {
				kids.push(this.liveConfirm(x));
			}
			return el('li', { className: 'tq-live__row' + (x.status === 'cancelled' ? ' is-cancelled' : '') }, kids);
		};

		/** Edit and Cancel for a coming planned class (teacher). */
		App.prototype.liveManage = function (actions, x) {
			var self = this;
			if (x.status !== 'planned' || x.editable === false) {
				return; // 0.17.0: another classroom's or a whole-course class (administrators change it).
			}
			actions.appendChild(el('button', { type: 'button', className: 'tq-live__btn tq-live__btn--line', 'data-tq-live-edit': x.id, 'aria-label': fmt(this.liveT('editAria'), x.title), text: this.liveT('edit'), onclick: function () {
				self.liveOpenForm(x);
			} }));
			actions.appendChild(el('button', { type: 'button', className: 'tq-live__btn tq-live__btn--danger', 'data-tq-live-cancel': x.id, 'aria-label': fmt(this.liveT('cancelAria'), x.title), text: this.liveT('cancel'), onclick: function () {
				self.liveState().confirm = x.id;
				self.liveState().focus = '[data-tq-live-yes]';
				self.liveDraw();
			} }));
		};

		App.prototype.liveConfirm = function (x) {
			var self = this;
			return el('div', { className: 'tq-live__confirm', role: 'group', 'aria-label': this.liveT('confirmTitle') }, [
				el('p', { text: this.liveT('confirmText') }),
				el('div', { className: 'tq-live__row-actions' }, [
					el('button', { type: 'button', className: 'tq-live__btn tq-live__btn--danger', 'data-tq-live-yes': x.id, text: this.liveT('confirmYes'), onclick: function (e) {
						self.liveCancel(x, e.currentTarget);
					} }),
					el('button', { type: 'button', className: 'tq-live__btn tq-live__btn--line', text: this.liveT('confirmNo'), onclick: function () {
						self.liveState().confirm = 0;
						self.liveState().focus = '[data-tq-live-cancel="' + x.id + '"]';
						self.liveDraw();
					} })
				])
			]);
		};

		App.prototype.liveCancel = function (x, button) {
			var self = this;
			var s = this.liveState();
			button.disabled = true;
			this.api('POST', 'sessions/' + x.id + '/cancel', {}).then(function (r) {
				if (r.status !== 200 || !r.json || !r.json.session) {
					throw new Error('cancel');
				}
				s.confirm = 0;
				s.msg = self.liveT('cancelledDone');
				s.focus = '.tq-live__done';
				self.liveReplace(r.json.session);
			}).catch(function () {
				button.disabled = false;
				window.alert(self.liveT('saveFailed'));
			});
		};

		App.prototype.liveReplace = function (item) {
			var s = this.liveState();
			var now = this.liveNow();
			s.coming = s.coming.filter(function (x) {
				return x.id !== item.id;
			});
			s.past = s.past.filter(function (x) {
				return x.id !== item.id;
			});
			if (now < item.end) {
				s.coming.push(item);
				s.coming.sort(function (a, b) {
					return a.start - b.start || a.id - b.id;
				});
			} else {
				s.past.unshift(item);
			}
			this.liveDraw();
		};

		/** Course choice and "Plan a live class" (teacher). */
		App.prototype.liveTeacherBar = function () {
			var self = this;
			var s = this.liveState();
			var c = this.cfg.live;
			var kids = [];
			var courses = c.courses || [];
			if (courses.length > 1) {
				var pick = el('select', { id: 'tq-live-course', className: 'tq-live__select', onchange: function (e) {
					s.course = Number(e.currentTarget.value);
					s.form = null;
					s.confirm = 0;
					s.token++;
					s.body.textContent = '';
					s.body.appendChild(el('p', { className: 'tq-live__msg', text: self.liveT('loading') }));
					self.liveLoad(s.token);
				} }, courses.map(function (co) {
					return el('option', { value: co.id, selected: co.id === s.course ? true : null, text: co.title });
				}));
				kids.push(el('label', { className: 'tq-live__label', 'for': 'tq-live-course', text: this.liveT('course') }), pick);
			}
			if (!s.form) {
				kids.push(el('button', { type: 'button', className: 'tq-live__btn tq-live__btn--main', 'data-tq-live-plan': '', text: this.liveT('plan'), onclick: function () {
					self.liveOpenForm(null);
				} }));
			}
			return el('div', { className: 'tq-live__bar' }, kids);
		};

		App.prototype.liveCourse = function () {
			var s = this.liveState();
			var list = this.cfg.live.courses || [];
			for (var i = 0; i < list.length; i++) {
				if (list[i].id === s.course) {
					return list[i];
				}
			}
			return { id: s.course, title: '', chapterTitle: this.cfg.live.chapterTitle || '' };
		};

		App.prototype.liveOpenForm = function (x) {
			var s = this.liveState();
			var co = this.liveCourse();
			s.confirm = 0;
			s.form = x ? { id: x.id, title: x.title, date: x.date, time: x.timeIn, minutes: x.minutes, meet_url: x.url, note: x.note, errors: {} } : {
				id: 0,
				title: co.chapterTitle ? fmt(this.liveT('defaultTitle'), co.chapterTitle) : '',
				date: '',
				time: '',
				minutes: 45,
				meet_url: '',
				note: '',
				errors: {},
				requestId: Pure.requestId()
			};
			s.focus = '#tq-live-f-title';
			this.liveDraw();
		};

		App.prototype.liveForm = function () {
			var self = this;
			var s = this.liveState();
			var f = s.form;
			var t = function (k) {
				return self.liveT(k);
			};
			function field(id, label, input, err, hint) {
				var kids = [el('label', { className: 'tq-live__label', 'for': id, text: label }), input];
				if (hint) {
					kids.push(el('p', { className: 'tq-live__hint', id: id + '-hint', text: hint }));
				}
				if (err) {
					kids.push(el('p', { className: 'tq-live__err', id: id + '-err', text: err }));
				}
				return el('div', { className: 'tq-live__field' }, kids);
			}
			function describe(id, err, hint) {
				var ids = [];
				if (hint) {
					ids.push(id + '-hint');
				}
				if (err) {
					ids.push(id + '-err');
				}
				return ids.length ? ids.join(' ') : null;
			}
			var e = f.errors || {};
			var choice = Pure.lengthChoice(f.minutes);
			var custom = el('input', { type: 'number', id: 'tq-live-f-custom', className: 'tq-live__input tq-live__input--num', min: 15, max: 240, step: 5, value: choice === 'custom' ? String(f.minutes || '') : '', 'aria-label': t('customLength'), hidden: choice === 'custom' ? null : true, 'aria-invalid': e.minutes ? 'true' : null });
			var length = el('select', { id: 'tq-live-f-length', className: 'tq-live__select', 'aria-describedby': describe('tq-live-f-length', e.minutes), onchange: function (ev) {
				var custom_on = ev.currentTarget.value === 'custom';
				if (custom_on) {
					custom.removeAttribute('hidden');
					custom.focus();
				} else {
					custom.setAttribute('hidden', '');
				}
			} }, LENGTHS.map(function (m) {
				return el('option', { value: String(m), selected: choice === String(m) ? true : null, text: fmt(t('minutesOpt'), m) });
			}).concat([el('option', { value: 'custom', selected: choice === 'custom' ? true : null, text: t('custom') })]));
			var inputs = {
				title: el('input', { type: 'text', id: 'tq-live-f-title', className: 'tq-live__input', maxlength: 160, value: f.title || '', required: true, 'aria-invalid': e.title ? 'true' : null, 'aria-describedby': describe('tq-live-f-title', e.title) }),
				date: el('input', { type: 'date', id: 'tq-live-f-date', className: 'tq-live__input', value: f.date || '', required: true, 'aria-invalid': e.when ? 'true' : null, 'aria-describedby': describe('tq-live-f-date', e.when, t('tzHint')) }),
				time: el('input', { type: 'time', id: 'tq-live-f-time', className: 'tq-live__input', value: f.time || '', required: true, step: 300, 'aria-invalid': e.when ? 'true' : null }),
				meet: el('input', { type: 'url', id: 'tq-live-f-meet', className: 'tq-live__input', value: f.meet_url || '', required: true, placeholder: 'https://meet.google.com/abc-defg-hij', inputmode: 'url', autocomplete: 'off', spellcheck: 'false', 'aria-invalid': e.meet_url ? 'true' : null, 'aria-describedby': describe('tq-live-f-meet', e.meet_url, t('meetHint')) }),
				note: el('textarea', { id: 'tq-live-f-note', className: 'tq-live__input tq-live__textarea', maxlength: 500, rows: 3 })
			};
			inputs.note.value = f.note || '';
			var errors = Object.keys(e).length ? el('p', { className: 'tq-live__err tq-live__err--all', role: 'alert', tabindex: '-1', text: e._all || t('fixFields') }) : null;
			var save = el('button', { type: 'submit', className: 'tq-live__btn tq-live__btn--main', text: f.id ? t('saveChanges') : t('save') });
			var form = el('form', { className: 'tq-live__form', 'aria-labelledby': 'tq-live-form-title', novalidate: true, onsubmit: function (ev) {
				ev.preventDefault();
				f.title = inputs.title.value;
				f.date = inputs.date.value;
				f.time = inputs.time.value;
				f.minutes = length.value === 'custom' ? custom.value : length.value;
				f.meet_url = inputs.meet.value;
				f.note = inputs.note.value;
				self.liveSave(save);
			} }, [
				el('h3', { id: 'tq-live-form-title', className: 'tq-live__h3', text: f.id ? t('editTitle') : t('plan') }),
				errors,
				field('tq-live-f-title', t('fTitle'), inputs.title, e.title),
				el('div', { className: 'tq-live__grid' }, [
					field('tq-live-f-date', t('fDate'), inputs.date, e.when, t('tzHint')),
					field('tq-live-f-time', t('fTime'), inputs.time, null),
					el('div', { className: 'tq-live__field' }, [el('label', { className: 'tq-live__label', 'for': 'tq-live-f-length', text: t('fLength') }), length, custom, e.minutes ? el('p', { className: 'tq-live__err', id: 'tq-live-f-length-err', text: e.minutes }) : null])
				]),
				field('tq-live-f-meet', t('fMeet'), inputs.meet, e.meet_url, t('meetHint')),
				field('tq-live-f-note', t('fNote'), inputs.note, null),
				el('div', { className: 'tq-live__row-actions' }, [
					save,
					el('button', { type: 'button', className: 'tq-live__btn tq-live__btn--line', text: t('close'), onclick: function () {
						var id = f.id;
						s.form = null;
						s.focus = id ? '[data-tq-live-edit="' + id + '"]' : '[data-tq-live-plan]';
						self.liveDraw();
					} })
				])
			]);
			return form;
		};

		App.prototype.liveSave = function (button) {
			var self = this;
			var s = this.liveState();
			var f = s.form;
			var bad = Pure.check(f);
			var labels = { title: this.liveT('errTitle'), when: this.liveT('errWhen'), minutes: this.liveT('errMinutes'), meet_url: this.liveT('errMeet') };
			if (bad.length) {
				f.errors = {};
				bad.forEach(function (k) {
					f.errors[k] = labels[k];
				});
				s.focus = { title: '#tq-live-f-title', when: '#tq-live-f-date', minutes: '#tq-live-f-length', meet_url: '#tq-live-f-meet' }[bad[0]];
				this.liveDraw();
				return;
			}
			var body = { title: f.title, date: f.date, time: f.time, minutes: Number(f.minutes), meet_url: Pure.meetUrl(f.meet_url), note: f.note };
			var req;
			if (f.id) {
				req = this.api('PUT', 'sessions/' + f.id, body);
			} else {
				body.request_id = f.requestId;
				req = this.api('POST', 'courses/' + s.course + '/sessions', body);
			}
			button.disabled = true;
			req.then(function (r) {
				if ((r.status === 200 || r.status === 201) && r.json && r.json.session) {
					s.form = null;
					s.msg = f.id ? self.liveT('changedDone') : self.liveT('plannedDone');
					s.focus = '.tq-live__done';
					self.liveReplace(r.json.session);
					return;
				}
				f.errors = {};
				var fields = r.json && r.json.data && r.json.data.fields ? r.json.data.fields : null;
				if (fields && typeof fields === 'object') {
					Object.keys(fields).forEach(function (k) {
						f.errors[k] = fields[k];
					});
				}
				if (!Object.keys(f.errors).length) {
					f.errors._all = (r.json && r.json.message) || self.liveT('saveFailed');
				}
				s.focus = '.tq-live__err--all';
				self.liveDraw();
			}).catch(function () {
				button.disabled = false;
				f.errors = { _all: self.liveT('saveFailed') };
				s.focus = '.tq-live__err--all';
				self.liveDraw();
			});
		};
	}

	if (typeof window !== 'undefined') {
		window.TQLive = { install: install, Pure: Pure };
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { Pure: Pure };
	}
}());
