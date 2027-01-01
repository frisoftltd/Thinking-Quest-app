/**
 * Tangnest Thinking Quest - 0.13.0 chapter examination ("Level-Up Challenge") on the chapter page.
 *
 *   #tq-exam        learner: Coming soon / How to unlock / intro / questions (autosave, Save draft,
 *                   Submit) / waiting (own answers only) / result (after the teacher released it:
 *                   totals, written marks and comments, Correct / Not correct per choice question,
 *                   Take Another Challenge, My earlier attempts). The questions come from
 *                   GET /me/exam: the learner view only (never the correct option, the why, the
 *                   criteria or the model answer). Staff preview and the Student demo: the intro
 *                   only, Begin disabled, no request.
 *   #tq-t-exams     teacher: one row per learner, waiting for marks first.
 *   #tq-t-exam-N    teacher: marking screen of attempt N (automatic panel, written panels with
 *                   3 criteria 0..5 and a comment, live final score, Save as draft, Release result).
 *   Class overview  Examinations card, "Exams · N waiting" chip, "Exams marked" bar, "Examination"
 *                   task row; the learner view (#tq-learner-N) gets an Examination section.
 *
 * Installed into work.js (window.TQExam.install). Only while the examination is on (the page config
 * has `exam`). Teacher strings (i18n.examTeacher) reach only those who may review.
 */
(function () {
	'use strict';

	var LETTERS = 'ABCDEF';
	var SLOTS = 10;
	var ANSWER_MAX = 1500;
	var COMMENT_MAX = 1000;

	var Pure = {
		/** A random request id. */
		requestId: function () {
			var out = 'e-';
			var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var bytes = (typeof window !== 'undefined' && window.crypto && window.crypto.getRandomValues) ? window.crypto.getRandomValues(new Uint8Array(24)) : null;
			for (var i = 0; i < 24; i++) {
				out += chars.charAt((bytes ? bytes[i] : Math.floor(Math.random() * 256)) % chars.length);
			}
			return out;
		},
		/** Is an answer given? */
		given: function (v) {
			return v !== undefined && v !== null && String(v).trim() !== '';
		},
		/** Slot numbers without an answer. */
		unanswered: function (answers) {
			var out = [];
			for (var s = 1; s <= SLOTS; s++) {
				if (!Pure.given(answers && answers[String(s)])) {
					out.push(s);
				}
			}
			return out;
		},
		/** Answered count. */
		answered: function (answers) {
			return SLOTS - Pure.unanswered(answers).length;
		},
		/** Option letter. */
		letter: function (i) {
			return LETTERS.charAt(Number(i)) || String(Number(i) + 1);
		},
		/** Characters, counted like the server (code points). */
		length: function (text) {
			var t = String(text || '').replace(/\r\n?/g, '\n').trim();
			return Array.from ? Array.from(t).length : t.length;
		},
		/** Written points of three marks (null = not all given). */
		writtenPoints: function (marks) {
			if (!marks || marks.length !== 3) {
				return null;
			}
			var sum = 0;
			for (var i = 0; i < 3; i++) {
				var m = marks[i];
				if (m === null || m === undefined || m === '' || isNaN(Number(m)) || Number(m) < 0 || Number(m) > 5) {
					return null;
				}
				sum += Number(m);
			}
			return sum;
		},
		/** Live final score from the automatic marks and the marks chosen so far (missing = 0). */
		live: function (auto, marksBySlot, threshold) {
			var written = 0;
			Object.keys(marksBySlot || {}).forEach(function (k) {
				(marksBySlot[k] || []).forEach(function (m) {
					if (m !== null && m !== undefined && m !== '' && !isNaN(Number(m))) {
						written += Number(m);
					}
				});
			});
			var total = Number(auto || 0) + written;
			return { written: written, total: total, met: total >= Number(threshold || 70) };
		},
		/** Can the teacher release? Every written slot: 3 marks and a comment of 1..1000 characters. */
		releaseReady: function (written) {
			var keys = Object.keys(written || {});
			if (!keys.length) {
				return true;
			}
			return keys.every(function (k) {
				var w = written[k] || {};
				var n = Pure.length(w.comment);
				return Pure.writtenPoints(w.marks) !== null && n >= 1 && n <= COMMENT_MAX;
			});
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

		/* ---------------- Keys and state ---------------- */

		App.prototype.isExamKey = function (key) {
			return /^(exam|t-exams|t-exam-\d+)$/.test(String(key || ''));
		};

		App.prototype.examOn = function (key) {
			var c = this.cfg.exam;
			if (!c) {
				return false;
			}
			if (/^t-/.test(key)) {
				return !!c.teacher;
			}
			return !!(c.learner || c.preview);
		};

		App.prototype.exT = function (k) {
			var t = (this.t && this.t.exam) || {};
			return typeof t[k] === 'string' ? t[k] : '';
		};

		App.prototype.exTT = function (k) {
			var t = (this.t && this.t.examTeacher) || {};
			return typeof t[k] === 'string' ? t[k] : '';
		};

		App.prototype.exKind = function (kind) {
			var k = ((this.t && this.t.exam) || {}).kinds || {};
			return k[kind] || String(kind || '').toUpperCase();
		};

		App.prototype.exS = function () {
			if (!this.exState) {
				this.exState = { token: 0, data: null, answers: {}, dirty: {}, timer: null, saving: false, view: '', open: false, marking: null };
			}
			return this.exState;
		};

		App.prototype.exLive = function (token) {
			return this.exS().token === token && !!this.screen && this.isExamKey(this.current);
		};

		App.prototype.exMsg = function (text, role) {
			return el('p', { className: 'tq-ex__msg', role: role || null, text: text });
		};

		App.prototype.exFail = function (host, r, retry) {
			var self = this;
			host.textContent = '';
			var code = r && r.status;
			host.appendChild(el('div', { className: 'tq-ex__problem', role: 'alert' }, [
				el('p', { text: code === 401 ? this.exT('signIn') : (code === 403 && this.exTT('forbidden') ? this.exTT('forbidden') : this.exT('loadFailed')) }),
				retry ? el('button', { type: 'button', className: 'tq-work__btn', text: this.exT('retry'), onclick: function () {
					retry.call(self);
				} }) : null
			]));
		};

		/* ---------------- Screen ---------------- */

		App.prototype.renderExam = function (key) {
			var s = this.exS();
			s.token++;
			var teacher = /^t-/.test(key);
			var body = el('div', { className: 'tq-ex__body' });
			var wrap = el('div', { className: 'tq-work__inner tq-ex ' + (teacher ? (key === 't-exams' ? 'tq-ex--list' : 'tq-ex--mark') : 'tq-ex--learner') }, [body]);
			s.body = body;
			s.wrap = wrap;
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-ex__title', tabindex: '-1', text: teacher ? (key === 't-exams' ? this.exTT('lTitle') : this.exTT('mTitle')) : this.exT('introTitle') });
			this.refs.title = title;
			s.title = title;
			body.appendChild(el('div', { className: 'tq-ex__head' }, [title]));
			if (!this.loaded && !this.loadFailed) {
				body.appendChild(this.exMsg(this.exT('loading'), 'status'));
				return wrap;
			}
			if (key === 't-exams') {
				this.exList(s.token);
			} else if (teacher) {
				this.exMarking(Number(key.slice(7)), s.token);
			} else {
				this.exLearner(s.token);
			}
			return wrap;
		};

		/** Replace everything under the title; the title text changes with the view. */
		App.prototype.exReset = function (titleText, pill) {
			var s = this.exS();
			s.body.textContent = '';
			s.title.textContent = titleText;
			var head = el('div', { className: 'tq-ex__head' }, [s.title, pill ? el('span', { className: 'tq-ex__pill', text: pill }) : null]);
			s.body.appendChild(head);
			return s.body;
		};

		/* ---------------- Learner ---------------- */

		App.prototype.exLearner = function (token) {
			var self = this;
			var s = this.exS();
			var c = this.cfg.exam || {};
			if (c.preview || !c.learner) {
				this.exPaintIntro(null, true);
				return;
			}
			if (!c.available) {
				this.exPaintSoon();
				return;
			}
			s.body.appendChild(this.exMsg(this.exT('loading'), 'status'));
			this.api('GET', 'me/exam?chapter_id=' + encodeURIComponent(this.cfg.chapterId)).then(function (r) {
				if (!self.exLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json) {
					throw r;
				}
				s.data = r.json;
				s.view = '';
				self.exPaintLearner();
			}).catch(function (r) {
				if (self.exLive(token)) {
					self.exFail(s.body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.exPaintLearner = function () {
			var s = this.exS();
			var d = s.data || {};
			var cur = d.current;
			if (!d.available) {
				this.exPaintSoon();
			} else if (!cur && !d.unlocked) {
				this.exPaintLocked(d.left || {});
			} else if (!cur) {
				this.exPaintIntro(null, false);
			} else if (cur.status === 'draft') {
				if (s.open) {
					this.exPaintQuestions(cur);
				} else {
					this.exPaintIntro(cur, false);
				}
			} else if (cur.status === 'submitted') {
				this.exPaintWaiting(cur);
			} else {
				this.exPaintResult(cur, false);
			}
		};

		App.prototype.exPaintSoon = function () {
			var body = this.exReset(this.exT('soonTitle'));
			body.appendChild(el('div', { className: 'tq-ex__card tq-ex__card--soon' }, [el('p', { text: this.exT('soonText') })]));
		};

		App.prototype.exPaintLocked = function (left) {
			var body = this.exReset(this.exT('introTitle'));
			body.appendChild(el('section', { className: 'tq-ex__card tq-ex__card--locked', 'aria-labelledby': 'tq-ex-lock' }, [
				el('h3', { id: 'tq-ex-lock', className: 'tq-ex__h3', text: this.exT('lockedTitle') }),
				el('p', { text: this.exT('lockedText') }),
				el('ul', { className: 'tq-ex__left' }, [
					el('li', { text: fmt(this.exT('lockedSteps'), left.steps || 0, left.steps_total || 0) }),
					el('li', { text: fmt(this.exT('lockedStages'), left.stages || 0, left.stages_total || 0) })
				]),
				el('a', { className: 'tq-work__btn', href: '#tq-activities', text: this.exT('lockedLink') })
			]));
		};

		App.prototype.exPaintIntro = function (draft, demo) {
			var self = this;
			var body = this.exReset(this.exT('introTitle'), this.exT('introPill'));
			body.appendChild(el('section', { className: 'tq-ex__cover', 'aria-labelledby': 'tq-ex-cover' }, [
				el('p', { className: 'tq-ex__eyebrow', text: this.exT('coverEyebrow') }),
				el('h3', { id: 'tq-ex-cover', className: 'tq-ex__cover-title', text: this.exT('coverTitle') }),
				el('p', { className: 'tq-ex__cover-text', text: this.exT('coverText') }),
				el('ul', { className: 'tq-ex__pills' }, [
					el('li', { className: 'tq-ex__chip', text: this.exT('pillQuestions') }),
					el('li', { className: 'tq-ex__chip', text: this.exT('pillPass') }),
					el('li', { className: 'tq-ex__chip', text: this.exT('pillTeacher') })
				])
			]));
			body.appendChild(el('p', { className: 'tq-ex__small', text: this.exT('introSmall') }));
			var btn = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--primary tq-ex__begin', 'data-tq-ex-begin': '', text: draft ? this.exT('continue') : this.exT('begin') });
			if (demo) {
				btn.disabled = true;
				btn.setAttribute('aria-describedby', 'tq-ex-demo');
				body.appendChild(el('div', { className: 'tq-ex__actions' }, [btn]));
				body.appendChild(el('p', { id: 'tq-ex-demo', className: 'tq-ex__note', text: this.exT('demoNote') }));
				return;
			}
			var flash = el('p', { className: 'tq-ex__flash', role: 'alert' });
			btn.addEventListener('click', function () {
				if (draft) {
					self.exS().open = true;
					self.exPaintQuestions(draft);
					return;
				}
				self.exBegin(btn, flash);
			});
			body.appendChild(el('div', { className: 'tq-ex__actions' }, [btn]));
			body.appendChild(flash);
		};

		App.prototype.exBegin = function (btn, flash) {
			var self = this;
			var s = this.exS();
			var token = s.token;
			btn.disabled = true;
			this.api('POST', 'me/exam/begin', { chapter_id: this.cfg.chapterId, request_id: Pure.requestId() }).then(function (r) {
				if (!self.exLive(token)) {
					return;
				}
				if ((r.status === 200 || r.status === 201) && r.json && r.json.attempt) {
					s.data.current = r.json.attempt;
					s.open = true;
					self.exPaintLearner();
					return;
				}
				throw r;
			}).catch(function (r) {
				if (self.exLive(token)) {
					btn.disabled = false;
					flash.textContent = (r && r.json && r.json.message) || self.exT('loadFailed');
				}
			});
		};

		/* Questions page */

		App.prototype.exPaintQuestions = function (attempt) {
			var self = this;
			var s = this.exS();
			s.attempt = attempt;
			s.answers = {};
			s.dirty = {};
			Object.keys(attempt.answers || {}).forEach(function (k) {
				s.answers[k] = String(attempt.answers[k]);
			});
			var body = this.exReset(this.exT('qTitle'));
			body.insertBefore(el('p', { className: 'tq-ex__eyebrow', text: this.exT('qEyebrow') }), body.firstChild);
			var pill = el('span', { className: 'tq-ex__pill', 'data-tq-ex-count': '' });
			body.querySelector('.tq-ex__head').appendChild(pill);
			body.appendChild(el('p', { className: 'tq-ex__intro', text: this.exT('qIntro') }));
			var bar = el('span', { className: 'tq-ex__bar-fill' });
			body.appendChild(el('div', { className: 'tq-ex__bar', 'aria-hidden': 'true' }, bar));
			var counter = function () {
				var n = Pure.answered(s.answers);
				pill.textContent = fmt(self.exT('qPill'), n);
				bar.style.width = (n * 10) + '%';
			};
			var list = el('ol', { className: 'tq-ex__questions' });
			(attempt.questions || []).forEach(function (q) {
				list.appendChild(el('li', null, self.exQuestion(q, counter)));
			});
			body.appendChild(list);
			var status = el('p', { className: 'tq-ex__status', role: 'status', 'aria-live': 'polite', 'data-tq-ex-status': '' });
			var problem = el('p', { className: 'tq-ex__flash', role: 'alert', 'data-tq-ex-problem': '' });
			s.status = status;
			var save = el('button', { type: 'button', className: 'tq-work__btn', 'data-tq-ex-save': '', text: this.exT('saveDraft') });
			var submit = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--primary', 'data-tq-ex-submit': '', text: this.exT('submit') });
			save.addEventListener('click', function () {
				self.exSave(true);
			});
			submit.addEventListener('click', function () {
				self.exSubmit(submit, problem);
			});
			body.appendChild(el('div', { className: 'tq-ex__actions tq-ex__actions--sticky' }, [save, submit, status]));
			body.appendChild(problem);
			counter();
		};

		App.prototype.exQuestion = function (q, counter) {
			var self = this;
			var s = this.exS();
			var slot = String(q.slot);
			var id = 'tq-ex-q' + slot;
			var head = el('legend', { className: 'tq-ex__qhead' }, [
				el('span', { className: 'tq-ex__qlabel', text: fmt(this.exT('qHead'), q.slot, this.exKind(q.kind)) }),
				el('span', { className: 'tq-ex__qmarks', text: fmt(this.exT('qMarks'), q.pts) })
			]);
			var parts = [head, el('p', { className: 'tq-ex__stem', id: id + '-stem', text: q.stem })];
			if (q.blocks && q.blocks.length) {
				parts.push(el('ul', { className: 'tq-ex__blocks', 'aria-label': this.exT('blocks') }, q.blocks.map(function (b) {
					return el('li', { className: 'tq-ex__block', text: b });
				})));
			}
			var changed = function (value) {
				s.answers[slot] = value;
				s.dirty[slot] = true;
				counter();
				self.exSchedule();
			};
			if (q.kind === 'writing') {
				var area = el('textarea', { id: id + '-text', className: 'tq-ex__area', rows: '6', maxlength: String(ANSWER_MAX), placeholder: this.exT('placeholder'), 'aria-describedby': id + '-stem ' + id + '-count' });
				area.value = s.answers[slot] || '';
				var count = el('p', { className: 'tq-ex__count', id: id + '-count', text: fmt(this.exT('counter'), Pure.length(area.value), ANSWER_MAX) });
				area.addEventListener('input', function () {
					count.textContent = fmt(self.exT('counter'), Pure.length(area.value), ANSWER_MAX);
					changed(area.value);
				});
				area.addEventListener('blur', function () {
					self.exSave(false);
				});
				parts.push(el('label', { className: 'tq-work__sr', 'for': id + '-text', text: fmt(this.exT('qHead'), q.slot, this.exKind(q.kind)) }));
				parts.push(area, count);
			} else {
				parts.push(el('ul', { className: 'tq-ex__options' }, (q.options || []).map(function (opt, i) {
					var rid = id + '-o' + i;
					var input = el('input', { type: 'radio', id: rid, name: id, value: String(i), className: 'tq-ex__radio' });
					input.checked = s.answers[slot] === String(i);
					input.addEventListener('change', function () {
						if (input.checked) {
							changed(String(i));
						}
					});
					input.addEventListener('blur', function () {
						self.exSave(false);
					});
					return el('li', null, el('label', { className: 'tq-ex__option', 'for': rid }, [input, el('span', { className: 'tq-ex__letter', 'aria-hidden': 'true', text: Pure.letter(i) }), el('span', { className: 'tq-ex__otext', text: opt })]));
				})));
			}
			return el('fieldset', { className: 'tq-ex__question tq-ex__question--' + q.kind, id: id, 'data-tq-ex-slot': slot, 'aria-describedby': id + '-stem' }, parts);
		};

		App.prototype.exSchedule = function () {
			var self = this;
			var s = this.exS();
			if (s.timer) {
				clearTimeout(s.timer);
			}
			s.timer = setTimeout(function () {
				s.timer = null;
				self.exSave(false);
			}, 2000);
		};

		/** Sends the changed answers (PUT, draft only). Returns a promise (true = saved). */
		App.prototype.exSave = function (manual, keepalive) {
			var self = this;
			var s = this.exS();
			if (s.timer) {
				clearTimeout(s.timer);
				s.timer = null;
			}
			var keys = Object.keys(s.dirty);
			if (!s.attempt || s.attempt.status !== 'draft') {
				return Promise.resolve(false);
			}
			if (!keys.length) {
				if (manual && s.status) {
					s.status.textContent = this.exT('saved');
				}
				return Promise.resolve(true);
			}
			var answers = {};
			keys.forEach(function (k) {
				answers[k] = s.answers[k] === undefined ? '' : s.answers[k];
			});
			s.dirty = {};
			if (s.status && !keepalive) {
				s.status.textContent = this.exT('saving');
			}
			var attemptId = s.attempt.id;
			return this.api('PUT', 'me/exam/attempts/' + attemptId + '/answers', { answers: answers }, !!keepalive).then(function (r) {
				if (r.status === 200) {
					if (s.status && s.attempt && s.attempt.id === attemptId) {
						s.status.textContent = self.exT('saved');
					}
					return true;
				}
				if (r.status === 409) {
					// Already submitted elsewhere: show the waiting page.
					if (self.exLive(s.token)) {
						s.open = false;
						self.render('exam', 'title');
					}
					return false;
				}
				throw r;
			}).catch(function () {
				keys.forEach(function (k) {
					s.dirty[k] = true;
				});
				if (s.status && s.attempt && s.attempt.id === attemptId) {
					s.status.textContent = self.exT('saveFailed');
				}
				return false;
			});
		};

		App.prototype.exSubmit = function (btn, problem) {
			var self = this;
			var s = this.exS();
			var missing = Pure.unanswered(s.answers);
			problem.textContent = '';
			if (missing.length) {
				problem.textContent = fmt(this.exT('unanswered'), missing.join(', '));
				var first = s.body.querySelector('[data-tq-ex-slot="' + missing[0] + '"] input, [data-tq-ex-slot="' + missing[0] + '"] textarea');
				if (first) {
					first.focus();
				}
				return;
			}
			this.openDialog({
				title: this.exT('confirmTitle'),
				text: this.exT('confirmSubmit'),
				opener: btn,
				buttons: [
					{ label: this.exT('cancel'), action: function () {} },
					{ label: this.exT('confirmYes'), primary: true, action: function () {
						self.exSend(btn, problem);
					} }
				]
			});
		};

		App.prototype.exSend = function (btn, problem) {
			var self = this;
			var s = this.exS();
			var token = s.token;
			btn.disabled = true;
			this.exSave(false).then(function (ok) {
				if (!ok) {
					throw { status: 0 };
				}
				return self.api('POST', 'me/exam/attempts/' + s.attempt.id + '/submit', {});
			}).then(function (r) {
				if (!self.exLive(token)) {
					return;
				}
				if (r.status === 200 && r.json && r.json.attempt) {
					s.data.current = r.json.attempt;
					s.open = false;
					s.attempt = null;
					self.exPaintLearner();
					if (s.title) {
						s.title.focus();
					}
					return;
				}
				if (r.status === 409) {
					s.open = false;
					self.render('exam', 'title');
					return;
				}
				if (r.status === 422 && r.json && r.json.data && r.json.data.unanswered) {
					btn.disabled = false;
					problem.textContent = fmt(self.exT('unanswered'), r.json.data.unanswered.join(', '));
					return;
				}
				throw r;
			}).catch(function () {
				if (self.exLive(token)) {
					btn.disabled = false;
					problem.textContent = self.exT('saveFailed');
				}
			});
		};

		/* Waiting and result */

		/** The learner's own answer as text. */
		App.prototype.exAnswerText = function (q, answer) {
			if (!Pure.given(answer)) {
				return this.exT('noAnswer');
			}
			if (q.kind === 'writing') {
				return String(answer);
			}
			var i = Number(answer);
			return Pure.letter(i) + '. ' + ((q.options || [])[i] || '');
		};

		/** Own answers (and, after release, Correct / Not correct, marks and comments). */
		App.prototype.exAnswerList = function (attempt) {
			var self = this;
			var review = (attempt.result && attempt.result.review) || null;
			return el('ol', { className: 'tq-ex__review' }, (attempt.questions || []).map(function (q) {
				var a = (attempt.answers || {})[String(q.slot)];
				var parts = [
					el('p', { className: 'tq-ex__qlabel', text: fmt(self.exT('qHead'), q.slot, self.exKind(q.kind)) }),
					el('p', { className: 'tq-ex__stem', text: q.stem })
				];
				if (q.blocks && q.blocks.length) {
					parts.push(el('ul', { className: 'tq-ex__blocks' }, q.blocks.map(function (b) {
						return el('li', { className: 'tq-ex__block', text: b });
					})));
				}
				parts.push(el('div', { className: 'tq-ex__mine' }, [el('span', { className: 'tq-ex__mine-label', text: self.exT('yourAnswer') }), el('p', { className: 'tq-ex__mine-text', text: self.exAnswerText(q, a) })]));
				var r = review ? review[String(q.slot)] : null;
				if (r && q.kind !== 'writing') {
					parts.push(el('p', { className: 'tq-ex__verdict ' + (r.correct ? 'is-correct' : 'is-wrong'), text: r.correct ? self.exT('correct') : self.exT('notCorrect') }));
				} else if (r) {
					parts.push(el('p', { className: 'tq-ex__verdict', text: fmt(self.exT('marksOf'), r.points || 0, q.pts) }));
					if (r.comment) {
						parts.push(el('div', { className: 'tq-ex__said' }, [el('span', { className: 'tq-ex__mine-label', text: self.exT('teacherSaid') }), el('p', { text: r.comment })]));
					}
				}
				return el('li', { className: 'tq-ex__ritem' }, parts);
			}));
		};

		App.prototype.exToggle = function (label, hideLabel, build) {
			var host = el('div', { className: 'tq-ex__answers', id: 'tq-ex-answers', hidden: true });
			var btn = el('button', { type: 'button', className: 'tq-work__btn', 'aria-expanded': 'false', 'aria-controls': 'tq-ex-answers', 'data-tq-ex-toggle': '', text: label });
			btn.addEventListener('click', function () {
				var show = host.hidden;
				host.hidden = !show;
				btn.setAttribute('aria-expanded', show ? 'true' : 'false');
				btn.textContent = show ? hideLabel : label;
				if (show && !host.firstChild) {
					host.appendChild(build());
				}
			});
			return [btn, host];
		};

		App.prototype.exPaintWaiting = function (attempt) {
			var self = this;
			var body = this.exReset(this.exT('resultTitle'), this.exT('waitingPill'));
			body.appendChild(el('div', { className: 'tq-ex__card tq-ex__card--ok', role: 'status' }, [
				el('p', { className: 'tq-ex__card-head', text: this.exT('waitingHead') }),
				el('p', { text: this.exT('waitingText') })
			]));
			var t = this.exToggle(this.exT('viewSubmitted'), this.exT('hideAnswers'), function () {
				return self.exAnswerList(attempt);
			});
			body.appendChild(el('div', { className: 'tq-ex__actions' }, [t[0]]));
			body.appendChild(t[1]);
			this.exPaintEarlier(body);
		};

		App.prototype.exPaintResult = function (attempt, earlier) {
			var self = this;
			var s = this.exS();
			var d = s.data || {};
			var r = attempt.result || {};
			var body = this.exReset(this.exT('resultTitle'), this.exT('reviewedPill'));
			if (earlier) {
				body.appendChild(el('p', { className: 'tq-ex__note', text: fmt(this.exT('attemptN'), attempt.number) + ' · ' + this.exT('earlierView') }));
			}
			var passed = !!r.passed;
			body.appendChild(el('section', { className: 'tq-ex__outcome ' + (passed ? 'is-pass' : 'is-notyet'), 'aria-labelledby': 'tq-ex-outcome' }, [
				el('span', { className: 'tq-ex__trophy', 'aria-hidden': 'true', text: passed ? '🏆' : '🌱' }),
				el('h3', { id: 'tq-ex-outcome', className: 'tq-ex__outcome-head', text: passed ? this.exT('passHead') : this.exT('failHead') }),
				el('p', { className: 'tq-ex__score', text: fmt(this.exT('score'), r.total || 0) }),
				el('p', { className: 'tq-ex__outcome-text', text: passed ? (d.eligible && !earlier ? this.exT('eligibleText') : this.exT('passText')) : this.exT('failText') })
			]));
			body.appendChild(el('p', { className: 'tq-ex__split', text: fmt(this.exT('split'), r.auto || 0, r.auto_max || 0, r.written || 0, r.written_max || 0) }));
			(attempt.questions || []).forEach(function (q) {
				if (q.kind !== 'writing') {
					return;
				}
				var w = (r.review || {})[String(q.slot)] || {};
				body.appendChild(el('div', { className: 'tq-ex__wbox' }, [
					el('p', { className: 'tq-ex__wbox-head', text: fmt(self.exT('writtenBox'), q.slot, w.points || 0, q.pts) }),
					w.comment ? el('div', { className: 'tq-ex__said' }, [el('span', { className: 'tq-ex__mine-label', text: self.exT('teacherSaid') }), el('p', { text: w.comment })]) : null
				]));
			});
			var t = this.exToggle(this.exT('viewReviewed'), this.exT('hideAnswers'), function () {
				return self.exAnswerList(attempt);
			});
			var actions = [t[0]];
			if (earlier) {
				actions.push(el('button', { type: 'button', className: 'tq-work__btn', text: this.exT('backToResult'), onclick: function () {
					self.exPaintLearner();
					s.title.focus();
				} }));
			} else if (!passed && d.can_start) {
				var again = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--primary', 'data-tq-ex-again': '', text: this.exT('again') });
				var flash = el('p', { className: 'tq-ex__flash', role: 'alert' });
				again.addEventListener('click', function () {
					self.openDialog({
						title: self.exT('again'),
						text: self.exT('againConfirm'),
						opener: again,
						buttons: [
							{ label: self.exT('cancel'), action: function () {} },
							{ label: self.exT('againYes'), primary: true, action: function () {
								self.exBegin(again, flash);
							} }
						]
					});
				});
				actions.push(again);
				body.appendChild(el('div', { className: 'tq-ex__actions' }, actions));
				body.appendChild(flash);
				body.appendChild(t[1]);
				this.exPaintEarlier(body);
				return;
			} else if (passed) {
				actions.push(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--primary', disabled: true, title: this.exT('nextLevelTitle'), 'aria-describedby': 'tq-ex-next', text: this.exT('nextLevel') }));
				actions.push(el('span', { id: 'tq-ex-next', className: 'tq-work__sr', text: this.exT('nextLevelTitle') }));
			}
			body.appendChild(el('div', { className: 'tq-ex__actions' }, actions));
			body.appendChild(t[1]);
			if (!earlier) {
				this.exPaintEarlier(body);
			}
		};

		/** "My earlier attempts": one line per older attempt, opening its read-only result. */
		App.prototype.exPaintEarlier = function (body) {
			var self = this;
			var list = ((this.exS().data || {}).earlier) || [];
			if (!list.length) {
				return;
			}
			body.appendChild(el('section', { className: 'tq-ex__earlier', 'aria-labelledby': 'tq-ex-earlier' }, [
				el('h3', { id: 'tq-ex-earlier', className: 'tq-ex__h3', text: this.exT('earlier') }),
				el('ul', { className: 'tq-ex__elist' }, list.map(function (a) {
					var when = longDate(a.released_at || a.submitted_at || a.started_at);
					var state = a.status === 'released' ? (fmt(self.exT('score'), a.total) + ' · ' + (a.passed ? self.exT('passedShort') : self.exT('notYet'))) : self.exT('waitingShort');
					var label = fmt(self.exT('attemptN'), a.number) + ' · ' + when + ' · ' + state;
					if (a.status !== 'released') {
						return el('li', { className: 'tq-ex__erow', text: label });
					}
					return el('li', null, el('button', { type: 'button', className: 'tq-ex__erow tq-ex__erow--btn', 'data-tq-ex-earlier': a.id, text: label, onclick: function () {
						self.exOpenEarlier(a.id);
					} }));
				}))
			]));
		};

		App.prototype.exOpenEarlier = function (id) {
			var self = this;
			var s = this.exS();
			var token = s.token;
			this.api('GET', 'me/exam/attempts/' + encodeURIComponent(id)).then(function (r) {
				if (!self.exLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !r.json.attempt) {
					throw r;
				}
				self.exPaintResult(r.json.attempt, true);
				s.title.focus();
			}).catch(function (r) {
				if (self.exLive(token)) {
					self.exFail(s.body, r, function () {
						self.render('exam', 'title');
					});
				}
			});
		};

		/* Leaving the challenge keeps the draft: pending answers are sent before another screen. */
		var render = App.prototype.render;
		App.prototype.render = function (key) {
			var s = this.exState;
			if (s && s.attempt && key !== 'exam' && Object.keys(s.dirty || {}).length) {
				this.exSave(false, true);
			}
			if (s && key !== 'exam') {
				s.open = false;
			}
			return render.apply(this, arguments);
		};
		if (typeof window !== 'undefined') {
			window.addEventListener('pagehide', function () {
				var apps = window.TQExam && window.TQExam.apps;
				(apps || []).forEach(function (app) {
					var s = app.exState;
					if (s && s.attempt && Object.keys(s.dirty || {}).length) {
						app.exSave(false, true);
					}
				});
			});
		}
		var exSeen = App.prototype.exS;
		App.prototype.exS = function () {
			var first = !this.exState;
			var out = exSeen.call(this);
			if (first && typeof window !== 'undefined' && window.TQExam) {
				window.TQExam.apps = (window.TQExam.apps || []).concat([this]);
			}
			return out;
		};

		/* ---------------- Teacher: Examinations list ---------------- */

		App.prototype.exList = function (token) {
			var self = this;
			var s = this.exS();
			var body = this.exReset(this.exTT('lTitle'));
			body.insertBefore(el('p', { className: 'tq-ex__eyebrow', text: this.exTT('lEyebrow') }), body.firstChild);
			body.appendChild(el('p', { className: 'tq-ex__intro', text: this.exTT('lIntro') }));
			var host = el('div', { className: 'tq-ex__listwrap' }, this.exMsg(this.exT('loading'), 'status'));
			body.appendChild(host);
			this.api('GET', 'chapters/' + this.cfg.chapterId + '/exams').then(function (r) {
				if (!self.exLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.learners)) {
					throw r;
				}
				self.exPaintList(host, r.json);
			}).catch(function (r) {
				if (self.exLive(token)) {
					self.exFail(host, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.exPaintList = function (host, data) {
			var self = this;
			host.textContent = '';
			if (!data.available) {
				host.appendChild(el('div', { className: 'tq-ex__card tq-ex__card--soon' }, el('p', { text: this.exTT('lSoon') })));
				return;
			}
			if (!data.learners.length) {
				host.appendChild(el('p', { className: 'tq-ex__msg', text: this.exTT('noLearners') }));
				return;
			}
			var labels = ((this.t && this.t.examTeacher) || {}).status || {};
			host.appendChild(el('table', { className: 'tq-ex__table' }, [
				el('caption', { className: 'tq-work__sr', text: this.exTT('lTitle') }),
				el('thead', null, el('tr', null, [
					el('th', { scope: 'col', text: this.exTT('colLearner') }),
					el('th', { scope: 'col', text: this.exTT('colStatus') }),
					el('th', { scope: 'col', text: this.exTT('colAttempts') }),
					el('th', { scope: 'col', text: this.exTT('colProgression') }),
					el('th', { scope: 'col', className: 'tq-work__sr', text: this.exTT('open') })
				])),
				el('tbody', null, data.learners.map(function (row) {
					var status = labels[row.status] || row.status;
					if (row.status === 'waiting' && row.since) {
						status += ' · ' + fmt(self.exTT('since'), longDate(row.since));
					} else if (row.status === 'released') {
						status += ' · ' + fmt(row.passed ? self.exTT('releasedPass') : self.exTT('releasedFail'), row.total);
					}
					var action = null;
					if (row.attempt && (row.status === 'waiting' || row.status === 'released')) {
						action = el('a', { className: 'tq-work__btn tq-work__btn--sm' + (row.status === 'waiting' ? ' tq-work__btn--primary' : ''), href: '#tq-t-exam-' + row.attempt, 'data-tq-ex-mark': row.attempt, text: row.status === 'waiting' ? self.exTT('mark') : self.exTT('open') });
					}
					return el('tr', { className: row.status === 'waiting' ? 'is-waiting' : null }, [
						el('th', { scope: 'row', text: row.name }),
						el('td', { 'data-label': self.exTT('colStatus') }, [el('span', { className: 'tq-ex__st tq-ex__st--' + row.status, text: status }), row.draft ? el('small', { className: 'tq-ex__draftnote', text: self.exTT('draftMarks') }) : null]),
						el('td', { 'data-label': self.exTT('colAttempts'), text: String(row.attempts) }),
						el('td', { 'data-label': self.exTT('colProgression'), text: row.eligible ? self.exTT('eligible') : self.exTT('notYet') }),
						el('td', null, action)
					]);
				}))
			]));
		};

		/* ---------------- Teacher: marking screen ---------------- */

		App.prototype.exMarking = function (id, token) {
			var self = this;
			var s = this.exS();
			s.body.appendChild(this.exMsg(this.exT('loading'), 'status'));
			this.api('GET', 'exam-attempts/' + encodeURIComponent(id)).then(function (r) {
				if (!self.exLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !r.json.attempt) {
					throw r;
				}
				self.exPaintMarking(r.json.attempt, '');
			}).catch(function (r) {
				if (self.exLive(token)) {
					self.exFail(s.body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.exPaintMarking = function (a, flashText) {
			var self = this;
			var s = this.exS();
			var body = this.exReset(this.exTT('mTitle'));
			body.querySelector('.tq-ex__head').appendChild(el('p', { className: 'tq-ex__sub', text: fmt(this.exTT('mSub'), a.name, a.number) }));
			body.insertBefore(el('a', { className: 'tq-ex__back', href: '#tq-t-exams', text: '← ' + this.exTT('back') }), body.firstChild);
			var released = a.status === 'released';
			if (a.status === 'draft') {
				body.appendChild(el('div', { className: 'tq-ex__card tq-ex__card--soon' }, el('p', { text: this.exTT('notSubmitted') })));
				return;
			}
			if (released) {
				body.appendChild(el('p', { className: 'tq-ex__note', role: 'status', text: this.exTT('readOnly') + ' ' + fmt(this.exTT('releasedOn'), longDate(a.released_at), a.released_by || '') }));
			}
			var choice = a.rows.filter(function (r) {
				return r.question.kind !== 'writing';
			});
			var written = a.rows.filter(function (r) {
				return r.question.kind === 'writing';
			});
			body.appendChild(el('section', { className: 'tq-ex__panel', 'aria-labelledby': 'tq-ex-auto' }, [
				el('h3', { id: 'tq-ex-auto', className: 'tq-ex__h3', text: fmt(this.exTT('autoPanel'), a.auto || 0, a.max.auto) }),
				el('ol', { className: 'tq-ex__autolist' }, choice.map(function (row) {
					var q = row.question;
					var mine = Pure.given(row.answer) ? (Pure.letter(Number(row.answer)) + '. ' + ((q.options || [])[Number(row.answer)] || '')) : self.exTT('noAnswer');
					var right = Pure.letter(q.a) + '. ' + ((q.options || [])[q.a] || '');
					var got = row.points === null ? 0 : row.points;
					return el('li', { className: 'tq-ex__auto ' + (got > 0 ? 'is-correct' : 'is-wrong') }, [
						el('div', { className: 'tq-ex__auto-top' }, [
							el('p', { className: 'tq-ex__auto-stem' }, [el('b', { text: fmt(self.exTT('qN'), q.slot) + ' ' }), document.createTextNode(q.stem)]),
							el('span', { className: 'tq-ex__pts', text: fmt(self.exTT('points'), got, q.pts) })
						]),
						q.blocks && q.blocks.length ? el('ul', { className: 'tq-ex__blocks' }, q.blocks.map(function (b) {
							return el('li', { className: 'tq-ex__block', text: b });
						})) : null,
						el('p', { className: 'tq-ex__line' }, [el('b', { text: self.exTT('learnerChose') + ' ' }), document.createTextNode(mine)]),
						el('p', { className: 'tq-ex__line' }, [el('b', { text: self.exTT('correctOption') + ' ' }), document.createTextNode(right)]),
						q.why ? el('p', { className: 'tq-ex__why', text: q.why }) : null
					]);
				}))
			]));
			var state = {};
			var total = el('strong', { className: 'tq-ex__final-num', 'data-tq-ex-total': '' });
			var split = el('p', { className: 'tq-ex__final-split' });
			var update = function () {
				var marks = {};
				Object.keys(state).forEach(function (k) {
					marks[k] = state[k].marks;
				});
				var live = Pure.live(a.auto, marks, a.threshold);
				total.textContent = fmt(self.exTT('finalScore'), live.total) + ' · ' + (live.met ? self.exTT('met') : self.exTT('below'));
				total.className = 'tq-ex__final-num ' + (live.met ? 'is-met' : 'is-below');
				split.textContent = fmt(self.exTT('objective'), a.auto || 0, a.max.auto, live.written, a.max.written);
			};
			written.forEach(function (row) {
				var q = row.question;
				var slot = String(q.slot);
				state[slot] = { marks: row.marks ? row.marks.slice() : [null, null, null], comment: row.comment || '' };
				var pid = 'tq-ex-w' + slot;
				var crit = (q.criteria || []).map(function (text, i) {
					var sid = pid + '-c' + i;
					var select = el('select', { id: sid, className: 'tq-ex__select', disabled: released ? true : null, 'data-tq-ex-mark-select': slot + '-' + i }, [el('option', { value: '', text: self.exTT('choose') })].concat([0, 1, 2, 3, 4, 5].map(function (n) {
						return el('option', { value: String(n), selected: state[slot].marks[i] === n ? true : null, text: String(n) });
					})));
					select.addEventListener('change', function () {
						state[slot].marks[i] = select.value === '' ? null : Number(select.value);
						update();
					});
					return el('li', { className: 'tq-ex__crit' }, [
						el('label', { className: 'tq-ex__crit-text', 'for': sid }, [el('b', { text: fmt(self.exTT('criterionN'), i + 1) + ' · ' }), document.createTextNode(text)]),
						el('span', { className: 'tq-ex__legend', text: self.exTT('legend') }),
						select
					]);
				});
				var cid = pid + '-comment';
				var area = el('textarea', { id: cid, className: 'tq-ex__area', rows: '4', maxlength: String(COMMENT_MAX), readonly: released ? true : null, 'aria-describedby': cid + '-hint', 'data-tq-ex-comment': slot });
				area.value = state[slot].comment;
				area.addEventListener('input', function () {
					state[slot].comment = area.value;
				});
				body.appendChild(el('section', { className: 'tq-ex__panel tq-ex__panel--written', 'aria-labelledby': pid + '-h' }, [
					el('h3', { id: pid + '-h', className: 'tq-ex__h3', text: fmt(self.exTT('writtenPanel'), q.slot) }),
					el('p', { className: 'tq-ex__stem', text: q.stem }),
					el('div', { className: 'tq-ex__mine' }, [el('span', { className: 'tq-ex__mine-label', text: self.exTT('learnerAnswer') }), el('p', { className: 'tq-ex__mine-text', text: row.answer || self.exTT('noAnswer') })]),
					q.model ? el('p', { className: 'tq-ex__model' }, [el('b', { text: self.exTT('reference') + ' ' }), document.createTextNode(q.model)]) : null,
					el('ol', { className: 'tq-ex__crits' }, crit),
					el('label', { className: 'tq-ex__label', 'for': cid, text: self.exTT('comment') }),
					el('p', { className: 'tq-ex__hint', id: cid + '-hint', text: self.exTT('commentHint') }),
					area
				]));
			});
			body.appendChild(el('section', { className: 'tq-ex__panel tq-ex__panel--final', 'aria-labelledby': 'tq-ex-final' }, [
				el('h3', { id: 'tq-ex-final', className: 'tq-ex__h3', text: this.exTT('finalPanel') }),
				el('p', { className: 'tq-ex__final', 'aria-live': 'polite' }, total),
				split
			]));
			update();
			if (released) {
				return;
			}
			var flash = el('p', { className: 'tq-ex__flash', role: 'status', 'aria-live': 'polite', text: flashText || '' });
			var draft = el('button', { type: 'button', className: 'tq-work__btn', 'data-tq-ex-draft': '', text: this.exTT('saveDraft') });
			var release = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--primary', 'data-tq-ex-release': '', text: this.exTT('release') });
			var payload = function () {
				var out = {};
				Object.keys(state).forEach(function (k) {
					var m = state[k].marks;
					out[k] = { marks: Pure.writtenPoints(m) === null ? [] : m.slice(), comment: state[k].comment };
				});
				return out;
			};
			var send = function (doRelease, btn) {
				var token = s.token;
				draft.disabled = true;
				release.disabled = true;
				self.api('POST', 'exam-attempts/' + a.id + '/marks', { written: payload(), release: doRelease }).then(function (r) {
					if (!self.exLive(token)) {
						return;
					}
					if (r.status === 200 && r.json && r.json.attempt) {
						self.exPaintMarking(r.json.attempt, doRelease ? self.exTT('released') : self.exTT('draftSaved'));
						var f = s.body.querySelector('.tq-ex__flash, .tq-ex__note');
						if (f) {
							f.textContent = doRelease ? self.exTT('released') + ' ' + f.textContent : f.textContent;
						}
						s.title.focus();
						return;
					}
					throw r;
				}).catch(function (r) {
					if (self.exLive(token)) {
						draft.disabled = false;
						release.disabled = false;
						flash.setAttribute('role', 'alert');
						flash.textContent = (r && (r.status === 400 || r.status === 422)) ? self.exTT('needAll') : ((r && r.json && r.json.message) || self.exTT('saveFailed'));
						btn.focus();
					}
				});
			};
			draft.addEventListener('click', function () {
				send(false, draft);
			});
			release.addEventListener('click', function () {
				var w = {};
				Object.keys(state).forEach(function (k) {
					w[k] = state[k];
				});
				if (!Pure.releaseReady(w)) {
					flash.setAttribute('role', 'alert');
					flash.textContent = self.exTT('needAll');
					return;
				}
				self.openDialog({
					title: self.exTT('release'),
					text: self.exTT('releaseConfirm'),
					opener: release,
					buttons: [
						{ label: self.exTT('cancel'), action: function () {} },
						{ label: self.exTT('releaseYes'), primary: true, action: function () {
							send(true, release);
						} }
					]
				});
			});
			body.appendChild(el('div', { className: 'tq-ex__actions tq-ex__actions--sticky' }, [draft, release]));
			body.appendChild(flash);
		};

		/* ---------------- Class overview ---------------- */

		if (App.prototype.tsPaintOverview) {
			var tsPaintOverview = App.prototype.tsPaintOverview;
			App.prototype.tsPaintOverview = function (host, o) {
				tsPaintOverview.call(this, host, o);
				var c = this.cfg.exam;
				if (!c || !c.teacher || !c.summary || !c.summary.available) {
					return; // No examination yet: "Coming soon" stays.
				}
				var self = this;
				var sum = c.summary;
				var w = this.tsW ? this.tsW() : {};
				var card = host.querySelector('.tq-ts-card--exams');
				if (card) {
					card.parentNode.replaceChild(el('li', { className: 'tq-ts-card tq-ts-card--exams', 'data-tq-ex-card': '' }, [
						el('div', { className: 'tq-ts-card__top' }, [el('span', { className: 'tq-ts-card__label', text: w.cardExams || this.exTT('lTitle') })]),
						el('p', { className: 'tq-ts-card__nums' }, [el('strong', { className: 'tq-ts-card__value', text: String(sum.waiting) })]),
						el('span', { className: 'tq-ts-card__sub', text: fmt(this.exTT('cardWaiting'), sum.waiting) }),
						el('small', { className: 'tq-ts-card__sub tq-ex__released', text: fmt(this.exTT('cardReleased'), sum.released) }),
						el('a', { className: 'tq-ts-card__link', href: '#tq-t-exams', text: this.exTT('cardOpen') })
					]), card);
				}
				var panel = host.querySelector('.tq-ts-panel--attention');
				if (panel && panel.children[1]) {
					panel.insertBefore(el('p', { className: 'tq-ex__chiprow' }, el('a', { className: 'tq-ex__chip tq-ex__chip--link' + (sum.waiting ? ' has-waiting' : ''), href: '#tq-t-exams', 'data-tq-ex-chip': '', text: fmt(this.exTT('chipWaiting'), sum.waiting) })), panel.children[2] || null);
				}
				Array.prototype.forEach.call(host.querySelectorAll('.tq-ts-bar'), function (li) {
					var label = li.querySelector('.tq-ts-bar__label');
					if (!label || label.textContent !== w.barExams) {
						return;
					}
					var n = Number(sum.released) || 0;
					var of = Number(sum.learners) || 0;
					var pct = of ? Math.round(n * 100 / of) : 0;
					li.parentNode.replaceChild(el('li', { className: 'tq-ts-bar', 'data-tq-ex-bar': '' }, [
						el('span', { className: 'tq-ts-bar__label', text: w.barExams }),
						el('span', { className: 'tq-ts-bar__num', text: n + '/' + of }),
						el('span', { className: 'tq-ts-bar__track', role: 'img', 'aria-label': n + '/' + of }, el('span', { className: 'tq-ts-bar__fill', style: 'width:' + pct + '%' }))
					]), li);
				});
				var tasks = host.querySelector('.tq-ts-tasks');
				if (tasks) {
					tasks.appendChild(el('li', null, el('a', { className: 'tq-ts-task', href: '#tq-t-exams', 'data-tq-ex-task': '' }, [el('b', { text: self.exTT('taskExam') }), el('span', { text: fmt(self.exTT('taskExamSub'), sum.waiting, sum.released) })])));
				}
			};
		}

		/* ---------------- Learner view: Examination section ---------------- */

		if (App.prototype.revPaintLearner) {
			var revPaintLearner = App.prototype.revPaintLearner;
			App.prototype.revPaintLearner = function (data, token) {
				revPaintLearner.call(this, data, token);
				var c = this.cfg.exam;
				var host = this.refs && this.refs.revLearner;
				if (!c || !c.teacher || !host || !data || !data.user_id) {
					return;
				}
				var self = this;
				var sec = el('section', { className: 'tq-rev__panel tq-ex__lv', 'aria-labelledby': 'tq-ex-lv', 'data-tq-ex-lv': '' }, [
					el('h3', { id: 'tq-ex-lv', className: 'tq-rev__h3', text: this.exTT('lvTitle') }),
					this.exMsg(this.exT('loading'), 'status')
				]);
				host.appendChild(sec);
				this.api('GET', 'chapters/' + this.cfg.chapterId + '/exams/learners/' + encodeURIComponent(data.user_id)).then(function (r) {
					if (r.status !== 200 || !r.json) {
						throw r;
					}
					var msg = sec.querySelector('.tq-ex__msg');
					if (msg) {
						sec.removeChild(msg);
					}
					if (!r.json.available) {
						sec.appendChild(el('p', { className: 'tq-ex__msg', text: self.exTT('lvSoon') }));
						return;
					}
					sec.appendChild(el('p', { className: 'tq-ex__line' }, [el('b', { text: self.exTT('colProgression') + ': ' }), document.createTextNode(r.json.eligible ? self.exTT('eligible') : self.exTT('notYet'))]));
					if (!r.json.attempts.length) {
						sec.appendChild(el('p', { className: 'tq-ex__msg', text: self.exTT('lvNone') }));
						return;
					}
					sec.appendChild(el('ul', { className: 'tq-ex__elist' }, r.json.attempts.map(function (a) {
						var st = a.status === 'released' ? fmt(a.passed ? self.exTT('releasedPass') : self.exTT('releasedFail'), a.total) : (a.status === 'submitted' ? self.exTT('statusWaiting') : self.exTT('statusDraft'));
						var label = fmt(self.exTT('attemptN'), a.number) + ' · ' + st;
						return el('li', null, a.status === 'draft' ? el('span', { className: 'tq-ex__erow', text: label }) : el('a', { className: 'tq-ex__erow tq-ex__erow--btn', href: '#tq-t-exam-' + a.id, text: label }));
					})));
				}).catch(function () {
					var msg = sec.querySelector('.tq-ex__msg');
					if (msg) {
						msg.textContent = self.exT('loadFailed');
					}
				});
			};
		}
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { Pure: Pure };
	} else {
		window.TQExam = { install: install, Pure: Pure, apps: [] };
	}
}());
