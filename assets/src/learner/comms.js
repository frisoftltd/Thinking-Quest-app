/**
 * Tangnest Thinking Quest - 0.11.0 private messages and class discussions on the chapter page.
 *
 *   #tq-messages, #tq-msg-N       learner: Messages tree (chapter -> My activities / My project ->
 *                                 work -> step), one conversation open beside it.
 *   #tq-t-messages, #tq-t-msg-N   teacher: inbox of their courses (unread first), the chat on the
 *                                 left and the learner's work, read-only, on the right.
 *   #tq-discussions               learner: class posts, "New post", replies.
 *   #tq-t-discussions             teacher: Waiting / Published / Hidden tabs.
 *   "Ask your teacher"            a button on each activity step and project stage; opens the
 *                                 conversation in a side panel. Teachers get a "Message" button on
 *                                 each step review.
 *
 * Installed into work.js (window.TQComms.install). Only while messages and discussions are on (the
 * page config has `comms`). Messages never change, verify or unlock work. The chat draft is kept
 * apart from the review comment and never copied into it. Staff preview and the Student demo are
 * read-only with sample empty states. Nothing typed here is stored in the browser.
 */
(function () {
	'use strict';

	var STEPS = ['predict', 'test', 'check'];
	var POLL = 30000;

	var Pure = {
		/** A random request id (the server sends the same message once per id). */
		requestId: function () {
			var out = 'm-';
			var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var bytes = (typeof window !== 'undefined' && window.crypto && window.crypto.getRandomValues) ? window.crypto.getRandomValues(new Uint8Array(24)) : null;
			for (var i = 0; i < 24; i++) {
				out += chars.charAt((bytes ? bytes[i] : Math.floor(Math.random() * 256)) % chars.length);
			}
			return out;
		},
		/** Text as the server will keep it (line breaks normalised, ends trimmed). */
		clean: function (text) {
			return String(text || '').replace(/\r\n?/g, '\n').trim();
		},
		/** Characters, counted like the server (code points). */
		length: function (text) {
			return Array.from ? Array.from(Pure.clean(text)).length : Pure.clean(text).length;
		},
		/** Badge text: '' (none), '1'..'99', '99+'. */
		count: function (n) {
			n = Number(n) || 0;
			return n <= 0 ? '' : (n > 99 ? '99+' : String(n));
		},
		/** Number of an item key ('activity-2' -> 2), 0 when none. */
		itemNumber: function (key) {
			var m = /-(\d+)$/.exec(String(key || ''));
			return m ? Number(m[1]) : 0;
		},
		/** Step index of a context key for "Go to my work" (-1 = none). */
		stepIndex: function (key) {
			return STEPS.indexOf(key);
		},
		/** Inbox rows kept by the filters ('' = all). */
		filter: function (list, learner, work) {
			return (list || []).filter(function (t) {
				return (!learner || String(t.learner_id) === String(learner)) && (!work || t.item_key === work);
			});
		},
		/** Sum of unread. */
		unread: function (list) {
			var n = 0;
			(list || []).forEach(function (t) {
				n += Number(t.unread) || 0;
			});
			return n;
		},
		/** Thread id from a key ('msg-4', 't-msg-4'), 0 when none. */
		threadOf: function (key) {
			var m = /^(?:t-)?msg-(\d+)$/.exec(String(key || ''));
			return m ? Number(m[1]) : 0;
		}
	};

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;
		var localDate = h.localDate;

		/* ---------------- Keys and state ---------------- */

		App.prototype.isCommsKey = function (key) {
			return /^(messages|msg-\d+|discussions|t-messages|t-msg-\d+|t-discussions)$/.test(String(key || ''));
		};

		App.prototype.commsOn = function (key) {
			var c = this.cfg.comms;
			if (!c) {
				return false;
			}
			if (/^t-/.test(key)) {
				return !!c.teacher;
			}
			if (key === 'discussions') {
				return !!(c.learner || c.preview || (c.courses || []).length);
			}
			return !!(c.learner || c.preview);
		};

		App.prototype.cmT = function (k) {
			var t = (this.t && this.t.comms) || {};
			return t[k] || '';
		};

		App.prototype.cmS = function () {
			if (!this.cmState) {
				this.cmState = { token: 0, drafts: {}, rids: {}, ctx: {}, filter: { learner: '', work: '' }, course: 0, tab: 'pending', posts: null, poll: null, panel: null, open: 0, form: null, replyFor: 0, replyDrafts: {} };
			}
			return this.cmState;
		};

		/** Learner screens are read-only in staff preview and the Student demo. */
		App.prototype.cmReadOnly = function (teacher) {
			var c = this.cfg.comms || {};
			return teacher ? false : !!(c.preview || this.preview || !c.learner);
		};

		App.prototype.cmTeacherShell = function () {
			return !!(this.cfg.workspace && this.cfg.workspace.tshell);
		};

		/* ---------------- Labels ---------------- */

		App.prototype.cmItemLabel = function (t) {
			var key = t.item_key || '';
			var n = Pure.itemNumber(key);
			var same = Number(t.chapter_id) === Number(this.cfg.chapterId) && this.loaded;
			if (/^activity-/.test(key)) {
				var a = same && this.activity ? this.activity(key) : null;
				return a ? fmt(this.cmT('activityNamed'), n, a.data.title) : fmt(this.cmT('activityN'), n);
			}
			if (/^stage-/.test(key)) {
				var s = same && this.stageInfo ? this.stageInfo(key) : null;
				return s && s.data ? fmt(this.cmT('stageNamed'), n, s.data.name) : fmt(this.cmT('stageN'), n);
			}
			return this.cmT('general');
		};

		App.prototype.cmStepLabel = function (t) {
			if (t.context_type === 'activity_step') {
				return this.cmT('step_' + t.context_key) || t.context_key;
			}
			return t.context_type === 'project_stage' ? this.cmT('stageWork') : this.cmT('general');
		};

		App.prototype.cmAbout = function (t) {
			return t.context_type === 'activity_step' ? this.cmItemLabel(t) + ' · ' + this.cmStepLabel(t) : this.cmItemLabel(t);
		};

		function badge(n, label) {
			var text = Pure.count(n);
			if (!text) {
				return null;
			}
			return el('span', { className: 'tq-cm__badge' }, [el('span', { 'aria-hidden': 'true', text: text }), el('span', { className: 'tq-work__sr', text: ', ' + label })]);
		}

		function when(iso) {
			return iso ? el('time', { className: 'tq-cm__when', datetime: iso, text: localDate(iso) }) : null;
		}

		/* ---------------- Screen ---------------- */

		App.prototype.renderComms = function (key) {
			var s = this.cmS();
			s.token++;
			this.cmStopPoll();
			var teacher = /^t-/.test(key);
			var discuss = /discussions$/.test(key);
			var titleKey = discuss ? (teacher ? 'tdTitle' : 'dTitle') : (teacher ? 'tTitle' : 'title');
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-cm__title', tabindex: '-1', text: this.cmT(titleKey) });
			this.refs.title = title;
			var head = el('div', { className: 'tq-cm__head' }, [
				el('span', { className: 'tq-cm__eyebrow', text: this.cmT(discuss ? (teacher ? 'tdEyebrow' : 'dEyebrow') : (teacher ? 'tEyebrow' : 'eyebrow')) }),
				title,
				el('p', { className: 'tq-cm__intro', text: this.cmT(discuss ? (teacher ? 'tdIntro' : 'dIntro') : (teacher ? 'tIntro' : 'intro')) })
			]);
			var body = el('div', { className: 'tq-cm__body' });
			var wrap = el('div', { className: 'tq-work__inner tq-cm ' + (discuss ? 'tq-cm--discuss' : 'tq-cm--messages') + (teacher ? ' tq-cm--teacher' : ' tq-cm--learner') }, [head, body]);
			s.body = body;
			s.key = key;
			if (discuss) {
				this.cmDiscussions(teacher, s.token);
			} else if (teacher) {
				this.cmInbox(Pure.threadOf(key), s.token);
			} else {
				this.cmTree(Pure.threadOf(key), s.token);
			}
			return wrap;
		};

		App.prototype.cmLive = function (token) {
			return this.cmS().token === token && !!this.screen && this.isCommsKey(this.current);
		};

		App.prototype.cmMsg = function (text, role) {
			return el('p', { className: 'tq-cm__msg', role: role || null, text: text });
		};

		App.prototype.cmFail = function (host, r, retry) {
			var self = this;
			host.textContent = '';
			var code = r && r.status;
			host.appendChild(el('div', { className: 'tq-cm__problem', role: 'alert' }, [
				el('p', { text: code === 401 ? this.cmT('signIn') : (code === 403 || code === 404 ? this.cmT('gone') : this.cmT('loadFailed')) }),
				retry ? el('button', { type: 'button', className: 'tq-cm__btn', text: this.cmT('retry'), onclick: function () {
					retry.call(self);
				} }) : null
			]));
		};

		/* ---------------- Learner: Messages tree ---------------- */

		App.prototype.cmTree = function (openId, token) {
			var self = this;
			var s = this.cmS();
			var body = s.body;
			if (this.cmReadOnly(false)) {
				body.appendChild(el('div', { className: 'tq-cm__empty' }, [
					el('p', { className: 'tq-cm__empty-title', text: this.cmT('emptyTitle') }),
					el('p', { text: this.cmT('previewEmpty') })
				]));
				return;
			}
			body.appendChild(this.cmMsg(this.cmT('loading'), 'status'));
			this.api('GET', 'me/threads').then(function (r) {
				if (!self.cmLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.tree)) {
					throw r;
				}
				s.tree = r.json;
				self.cmCounts({ messages: r.json.unread });
				self.cmPaintTree(openId, token);
			}).catch(function (r) {
				if (self.cmLive(token)) {
					self.cmFail(body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.cmPaintTree = function (openId, token) {
			var self = this;
			var s = this.cmS();
			var body = s.body;
			body.textContent = '';
			var data = s.tree;
			if (!data.tree.length) {
				body.appendChild(el('div', { className: 'tq-cm__empty' }, [
					el('p', { className: 'tq-cm__empty-title', text: this.cmT('emptyTitle') }),
					el('p', { text: this.cmT('empty') })
				]));
				return;
			}
			var open = null;
			data.threads.forEach(function (t) {
				if (t.id === openId) {
					open = t;
				}
			});
			var layout = el('div', { className: 'tq-cm__split' + (open ? ' is-open' : '') });
			s.sums = {}; // Unread per chapter, category and work item: kept in step when a conversation is read.
			var nav = el('nav', { className: 'tq-cm__tree', 'aria-label': this.cmT('treeLabel') });
			data.tree.forEach(function (chapter) {
				var sec = el('section', { className: 'tq-cm__chapter' });
				var ck = 'c' + chapter.chapter_id;
				s.sums[ck] = chapter.unread;
				sec.appendChild(el('h3', { className: 'tq-cm__h3', 'data-tq-cm-sum': ck }, [chapter.title || self.cmT('chapter'), badge(chapter.unread, fmt(self.cmT('nNew'), chapter.unread))]));
				chapter.categories.forEach(function (cat) {
					var kk = 'k' + chapter.chapter_id + ':' + cat.key;
					s.sums[kk] = cat.unread;
					sec.appendChild(el('h4', { className: 'tq-cm__h4', 'data-tq-cm-sum': kk }, [self.cmT('cat_' + cat.key), badge(cat.unread, fmt(self.cmT('nNew'), cat.unread))]));
					var items = el('ul', { className: 'tq-cm__items' });
					cat.items.forEach(function (item) {
						var first = item.threads[0];
						var li = el('li', { className: 'tq-cm__item' });
						var ik = 'i' + chapter.chapter_id + ':' + item.key;
						s.sums[ik] = item.unread;
						li.appendChild(el('p', { className: 'tq-cm__item-name', 'data-tq-cm-sum': ik }, [self.cmItemLabel(first), badge(item.unread, fmt(self.cmT('nNew'), item.unread))]));
						var rows = el('ul', { className: 'tq-cm__rows' });
						item.threads.forEach(function (t) {
							rows.appendChild(el('li', null, self.cmRow(t, '#tq-msg-' + t.id, open && open.id === t.id, self.cmStepLabel(t))));
						});
						li.appendChild(rows);
						items.appendChild(li);
					});
					sec.appendChild(items);
				});
				nav.appendChild(sec);
			});
			layout.appendChild(nav);
			var pane = el('div', { className: 'tq-cm__pane' });
			if (open) {
				pane.appendChild(el('a', { className: 'tq-cm__back', href: '#tq-messages', text: this.cmT('backAll') }));
				var chat = el('div', { className: 'tq-cm__chatwrap' });
				pane.appendChild(chat);
				var go = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line tq-cm__go', 'data-tq-cm-go': '', text: this.cmT('goWork'), onclick: function () {
					self.cmGoWork(open);
				} });
				this.cmChat(chat, { threadId: open.id, teacher: false, readOnly: false, token: token, extra: open.item_key ? go : null, headingLevel: 'h3' });
			} else {
				pane.appendChild(el('p', { className: 'tq-cm__pick', text: this.cmT('pick') }));
			}
			layout.appendChild(pane);
			body.appendChild(layout);
		};

		/** One conversation row (a link to its address). */
		App.prototype.cmRow = function (t, href, current, label, who) {
			var kids = [
				el('span', { className: 'tq-cm__row-top' }, [
					el('span', { className: 'tq-cm__row-name', text: label }),
					when(t.last_message_at)
				]),
				who ? el('span', { className: 'tq-cm__row-who', text: who }) : null,
				el('span', { className: 'tq-cm__row-text', text: (t.last_mine ? this.cmT('youPrefix') + ' ' : '') + (t.excerpt || '') }),
				badge(t.unread, fmt(this.cmT('nNew'), t.unread))
			];
			return el('a', { className: 'tq-cm__row' + (t.unread ? ' is-unread' : '') + (current ? ' is-current' : ''), href: href, 'aria-current': current ? 'true' : null, 'data-tq-cm-thread': t.id }, kids);
		};

		/** "Go to my work": the exact step of the activity, or the stage. */
		App.prototype.cmGoWork = function (t) {
			if (Number(t.chapter_id) !== Number(this.cfg.chapterId)) {
				if (t.lesson_url) {
					window.location.href = t.lesson_url + '#tq-' + t.item_key;
				}
				return;
			}
			var step = Pure.stepIndex(t.context_key);
			if (step >= 0 && this.editFor && this.act3UI && this.isV3Key && this.isV3Key(t.item_key)) {
				var ui = this.act3UI(t.item_key);
				ui.step = step;
				ui.page = 0;
			}
			window.location.hash = '#tq-' + t.item_key;
		};

		/* ---------------- The chat (Messages pane, side panel, teacher inbox) ---------------- */

		/**
		 * Draws a conversation into host. o: { threadId | start: {item_id, step}, teacher, readOnly,
		 * token, extra (node under the heading), headingLevel, onThread(t) }.
		 */
		App.prototype.cmChat = function (host, o) {
			var self = this;
			var s = this.cmS();
			host.textContent = '';
			host.appendChild(this.cmMsg(this.cmT('loading'), 'status'));
			var req = o.threadId ? this.api('GET', 'threads/' + o.threadId) : this.api('POST', 'threads', o.start);
			req.then(function (r) {
				if ((r.status !== 200 && r.status !== 201) || !r.json || !r.json.thread) {
					throw r;
				}
				if (o.alive && !o.alive()) {
					return;
				}
				var data = r.json;
				if (o.start) {
					s.ctx[o.start.item_id + ':' + (o.start.step || 'stage')] = data.thread.id;
				}
				if (o.onThread) {
					o.onThread(data.thread);
				}
				self.cmPaintChat(host, data, o);
				self.cmRead(data.thread);
			}).catch(function (r) {
				if (!o.alive || o.alive()) {
					self.cmFail(host, r, function () {
						self.cmChat(host, o);
					});
				}
			});
		};

		App.prototype.cmPaintChat = function (host, data, o) {
			var self = this;
			var s = this.cmS();
			var t = data.thread;
			var teacher = !!o.teacher;
			host.textContent = '';
			var hid = 'tq-cm-chat-' + t.id + (o.panel ? '-p' : '');
			var heading = el(o.headingLevel || 'h3', { id: hid, className: 'tq-cm__chat-title', tabindex: '-1', text: teacher ? fmt(this.cmT('withLearner'), t.learner_name || '') : this.cmAbout(t) });
			var box = el('section', { className: 'tq-cm__chat', 'aria-labelledby': hid, 'data-tq-cm-chat': t.id });
			box.appendChild(heading);
			box.appendChild(el('p', { className: 'tq-cm__about', text: teacher ? this.cmAbout(t) : this.cmT('private') }));
			if (o.extra) {
				box.appendChild(o.extra);
			}
			var list = el('ol', { className: 'tq-cm__list', 'aria-label': this.cmT('conversation') });
			var older = null;
			var first = data.messages.length ? data.messages[0].id : 0;
			var addMsgs = function (msgs, top) {
				var frag = document.createDocumentFragment();
				msgs.forEach(function (m) {
					frag.appendChild(self.cmBubble(m, teacher));
				});
				if (top) {
					list.insertBefore(frag, list.firstChild);
				} else {
					list.appendChild(frag);
				}
			};
			if (data.more) {
				older = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line tq-cm__older', text: this.cmT('older'), onclick: function () {
					older.disabled = true;
					self.api('GET', 'threads/' + t.id + '?before=' + first).then(function (r) {
						if (r.status !== 200 || !r.json) {
							throw r;
						}
						addMsgs(r.json.messages, true);
						if (r.json.messages.length) {
							first = r.json.messages[0].id;
						}
						if (!r.json.more) {
							older.parentNode.removeChild(older);
						} else {
							older.disabled = false;
						}
					}).catch(function () {
						older.disabled = false;
					});
				} });
				box.appendChild(older);
			}
			if (!data.messages.length) {
				list.appendChild(el('li', { className: 'tq-cm__none', 'data-tq-cm-none': '', text: this.cmT(teacher ? 'tNoneYet' : 'noneYet') }));
			}
			addMsgs(data.messages, false);
			box.appendChild(list);
			if (o.readOnly) {
				box.appendChild(el('p', { className: 'tq-cm__ro', role: 'note', text: this.cmT('readOnly') }));
			} else {
				box.appendChild(this.cmComposer(t, list, teacher));
			}
			host.appendChild(box);
			list.scrollTop = list.scrollHeight;
			s.openThread = { id: t.id, list: list, teacher: teacher, last: data.messages.length ? data.messages[data.messages.length - 1].id : 0 };
			this.cmStartPoll();
		};

		App.prototype.cmBubble = function (m, teacher) {
			var who = m.mine ? this.cmT('you') : (m.from === 'teacher' ? (teacher ? (m.name || this.cmT('teacherLabel')) : this.cmT('yourTeacher')) : (m.name || this.cmT('learnerLabel')));
			return el('li', { className: 'tq-cm__bubble' + (m.mine ? ' is-mine' : '') + ' is-' + m.from, 'data-tq-cm-msg': m.id }, [
				el('p', { className: 'tq-cm__bubble-head' }, [el('b', { text: who }), ' ', when(m.at)]),
				el('p', { className: 'tq-cm__bubble-text', text: m.body })
			]);
		};

		App.prototype.cmComposer = function (t, list, teacher) {
			var self = this;
			var s = this.cmS();
			var max = ((this.cfg.comms || {}).max || {}).message || 2000;
			s.uid = (s.uid || 0) + 1;
			var id = 'tq-cm-text-' + t.id + '-' + s.uid;
			var area = el('textarea', { id: id, className: 'tq-cm__text', rows: '3', maxlength: String(max), 'aria-describedby': id + '-count', 'data-tq-cm-text': t.id });
			area.value = s.drafts[t.id] || '';
			var counter = el('p', { className: 'tq-cm__count', id: id + '-count', text: fmt(this.cmT('chars'), Pure.length(area.value), max) });
			var status = el('p', { className: 'tq-cm__status', role: 'status', tabindex: '-1' });
			var send = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--main', 'data-tq-cm-send': '', text: this.cmT('send') });
			area.addEventListener('input', function () {
				s.drafts[t.id] = area.value; // Memory only (shared computers).
				counter.textContent = fmt(self.cmT('chars'), Pure.length(area.value), max);
				area.removeAttribute('aria-invalid');
			});
			var clear = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line', text: this.cmT('clear'), onclick: function () {
				area.value = '';
				delete s.drafts[t.id];
				delete s.rids[t.id];
				counter.textContent = fmt(self.cmT('chars'), 0, max);
				area.focus();
			} });
			send.addEventListener('click', function () {
				var text = Pure.clean(area.value);
				status.className = 'tq-cm__status';
				if (!text) {
					status.textContent = self.cmT('writeFirst');
					status.className = 'tq-cm__status is-error';
					area.setAttribute('aria-invalid', 'true');
					area.focus();
					return;
				}
				if (Pure.length(text) > max) {
					status.textContent = fmt(self.cmT('tooLong'), max);
					status.className = 'tq-cm__status is-error';
					area.focus();
					return;
				}
				// The same text sent again (a retry) keeps its request id: the server keeps it once.
				if (!s.rids[t.id] || s.rids[t.id].text !== text) {
					s.rids[t.id] = { id: Pure.requestId(), text: text };
				}
				send.disabled = true;
				status.textContent = self.cmT('sending');
				self.api('POST', 'threads/' + t.id + '/messages', { body: text, request_id: s.rids[t.id].id }).then(function (r) {
					send.disabled = false;
					if ((r.status !== 200 && r.status !== 201) || !r.json || !r.json.message) {
						throw r;
					}
					delete s.rids[t.id];
					delete s.drafts[t.id];
					area.value = '';
					counter.textContent = fmt(self.cmT('chars'), 0, max);
					var none = list.querySelector('[data-tq-cm-none]');
					if (none) {
						none.parentNode.removeChild(none);
					}
					if (!list.querySelector('[data-tq-cm-msg="' + r.json.message.id + '"]')) {
						list.appendChild(self.cmBubble(r.json.message, teacher));
					}
					if (s.openThread && s.openThread.id === t.id) {
						s.openThread.last = Math.max(s.openThread.last, r.json.message.id);
					}
					list.scrollTop = list.scrollHeight;
					status.textContent = self.cmT('sent');
					area.focus();
				}).catch(function (r) {
					send.disabled = false;
					var msg = r && r.json && r.json.message;
					status.textContent = (r && r.status === 400 && msg) ? msg : self.cmT('sendFailed');
					status.className = 'tq-cm__status is-error';
					area.focus();
				});
			});
			return el('div', { className: 'tq-cm__composer' }, [
				el('label', { className: 'tq-cm__label', 'for': id, text: this.cmT(teacher ? 'tReplyLabel' : 'replyLabel') }),
				area,
				counter,
				el('div', { className: 'tq-cm__actions' }, [send, clear]),
				status
			]);
		};

		/** Marks the conversation read; updates the menus, the bell and the Ask buttons. */
		App.prototype.cmRead = function (t) {
			var self = this;
			if (!t || !t.unread) {
				return;
			}
			var was = Number(t.unread) || 0;
			this.api('POST', 'threads/' + t.id + '/read', {}).then(function (r) {
				if (r.status !== 200 || !r.json) {
					return;
				}
				self.cmTreeRead(t, was);
				self.cmCounts({ messages: r.json.messages, teacher: r.json.teacher });
				if (window.TQBell && window.TQBell.setCount) {
					window.TQBell.setCount(r.json.bell || 0);
				}
				var steps = (self.cfg.comms || {}).steps || {};
				if (t.item_key && steps[t.item_key] && steps[t.item_key][t.context_key]) {
					steps[t.item_key][t.context_key].unread = 0;
				}
				Array.prototype.forEach.call(document.querySelectorAll('[data-tq-cm-thread="' + t.id + '"] .tq-cm__badge'), function (n) {
					n.parentNode.removeChild(n);
				});
				Array.prototype.forEach.call(document.querySelectorAll('[data-tq-cm-ask-thread="' + t.id + '"] .tq-cm__badge'), function (n) {
					n.parentNode.removeChild(n);
				});
			});
		};

		/** The tree's chapter, category and work badges after a conversation was read. */
		App.prototype.cmTreeRead = function (t, was) {
			var s = this.cmS();
			var self = this;
			if (!s.sums || !was) {
				return;
			}
			['c' + t.chapter_id, 'k' + t.chapter_id + ':' + t.category, 'i' + t.chapter_id + ':' + t.item_key].forEach(function (key) {
				if (typeof s.sums[key] !== 'number') {
					return;
				}
				s.sums[key] = Math.max(0, s.sums[key] - was);
				Array.prototype.forEach.call(document.querySelectorAll('[data-tq-cm-sum="' + key + '"]'), function (node) {
					var old = node.querySelector('.tq-cm__badge');
					if (old) {
						node.removeChild(old);
					}
					var b = badge(s.sums[key], fmt(self.cmT('nNew'), s.sums[key]));
					if (b) {
						node.appendChild(b);
					}
				});
			});
			(s.tree && s.tree.threads || []).forEach(function (x) {
				if (x.id === t.id) {
					x.unread = 0;
				}
			});
		};

		/** New messages while a conversation is open (every 30 s, only while the tab is visible). */
		App.prototype.cmStartPoll = function () {
			var self = this;
			var s = this.cmS();
			if (s.poll) {
				return;
			}
			s.poll = setInterval(function () {
				var o = s.openThread;
				if (!o || !document.body.contains(o.list)) {
					self.cmStopPoll();
					return;
				}
				if (document.visibilityState && document.visibilityState !== 'visible') {
					return;
				}
				self.api('GET', 'threads/' + o.id).then(function (r) {
					if (r.status !== 200 || !r.json || !document.body.contains(o.list)) {
						return;
					}
					var fresh = r.json.messages.filter(function (m) {
						return m.id > o.last && !o.list.querySelector('[data-tq-cm-msg="' + m.id + '"]');
					});
					if (fresh.length) {
						var none = o.list.querySelector('[data-tq-cm-none]');
						if (none) {
							none.parentNode.removeChild(none);
						}
						fresh.forEach(function (m) {
							o.list.appendChild(self.cmBubble(m, o.teacher));
							o.last = Math.max(o.last, m.id);
						});
						o.list.scrollTop = o.list.scrollHeight;
						self.cmRead(r.json.thread);
					}
				});
			}, POLL);
		};

		App.prototype.cmStopPoll = function () {
			var s = this.cmS();
			if (s.poll) {
				clearInterval(s.poll);
				s.poll = null;
			}
			s.openThread = null;
		};

		/** Menu badges (learner: unread messages; teacher: unread messages, waiting posts). */
		App.prototype.cmCounts = function (c) {
			var teacher = this.cmTeacherShell();
			var counts = (this.cfg.comms || {}).counts || {};
			Object.keys(c).forEach(function (k) {
				if (typeof c[k] === 'number') {
					counts[k] = c[k];
				}
			});
			var map = teacher ? { messages: counts.teacher, discussions: counts.waiting } : { messages: counts.messages };
			var t = this;
			Object.keys(map).forEach(function (key) {
				var n = Number(map[key]) || 0;
				Array.prototype.forEach.call(document.querySelectorAll('[data-tq-dash-navcount="' + key + '"]'), function (node) {
					node.textContent = '';
					node.appendChild(el('span', { 'aria-hidden': 'true', text: Pure.count(n) || '0' }));
					node.appendChild(el('span', { className: 'tq-dash-sr', text: ', ' + fmt(t.cmT('nNew'), n) }));
					if (n > 0) {
						node.removeAttribute('hidden');
					} else {
						node.setAttribute('hidden', '');
					}
				});
			});
		};

		/* ---------------- Side panel ("Ask your teacher", teacher "Message") ---------------- */

		App.prototype.cmPanel = function (opts, opener) {
			var self = this;
			var s = this.cmS();
			this.cmClosePanel(false);
			var title = el('h2', { id: 'tq-cm-panel-title', className: 'tq-cm__panel-title', tabindex: '-1', text: this.cmT(opts.teacher ? 'tPanelTitle' : 'ask') });
			var close = el('button', { type: 'button', className: 'tq-cm__close', 'aria-label': this.cmT('close'), 'data-tq-cm-close': '', text: '×', onclick: function () {
				self.cmClosePanel(true);
			} });
			var host = el('div', { className: 'tq-cm__panel-body' });
			var panel = el('div', { className: 'tq-cm__panel', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'tq-cm-panel-title' }, [
				el('div', { className: 'tq-cm__panel-head' }, [title, close]),
				host
			]);
			var scrim = el('div', { className: 'tq-cm__scrim', onclick: function () {
				self.cmClosePanel(true);
			} });
			var root = el('div', { className: 'tq-cm-layer', 'data-tq-cm-panel': '' }, [scrim, panel]);
			(this.screen || document.body).appendChild(root);
			root.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' || e.key === 'Esc') {
					e.preventDefault();
					e.stopPropagation();
					self.cmClosePanel(true);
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
			s.panel = { root: root, opener: opener };
			title.focus();
			this.cmChat(host, {
				start: opts.start,
				teacher: !!opts.teacher,
				readOnly: false,
				panel: true,
				headingLevel: 'h3',
				alive: function () {
					return !!s.panel && s.panel.root === root;
				},
				onThread: function (t) {
					if (opener && opener.setAttribute) {
						opener.setAttribute('data-tq-cm-ask-thread', t.id);
					}
				}
			});
		};

		App.prototype.cmClosePanel = function (focus) {
			var s = this.cmS();
			if (!s.panel) {
				return;
			}
			var p = s.panel;
			s.panel = null;
			this.cmStopPoll();
			if (p.root.parentNode) {
				p.root.parentNode.removeChild(p.root);
			}
			if (focus && p.opener && document.body.contains(p.opener)) {
				p.opener.focus();
			}
		};

		/** "Ask your teacher" for an item and step (learner, own work). */
		App.prototype.cmAskButton = function (item, step) {
			var self = this;
			var c = this.cfg.comms;
			if (!c || !c.learner || this.preview || !item || !item.id) {
				return null;
			}
			var info = ((c.steps || {})[item.key] || {})[step === 'stage' ? item.key : step] || null;
			var unread = info ? info.unread : 0;
			var b = el('button', { type: 'button', className: 'tq-cm__ask', 'data-tq-cm-ask': step, 'data-tq-cm-ask-thread': info ? info.thread : null }, [
				el('span', { className: 'tq-cm__ask-icon', 'aria-hidden': 'true', text: '💬' }),
				el('span', { text: this.cmT('ask') }),
				badge(unread, fmt(this.cmT('nNew'), unread))
			]);
			b.addEventListener('click', function () {
				self.cmPanel({ start: { item_id: item.id, step: step === 'stage' ? '' : step } }, b);
			});
			return el('div', { className: 'tq-cm__askrow' }, b);
		};

		/* ---------------- Teacher: inbox ---------------- */

		App.prototype.cmInbox = function (openId, token) {
			var self = this;
			var s = this.cmS();
			s.body.appendChild(this.cmMsg(this.cmT('loading'), 'status'));
			this.api('GET', 'me/threads?as=teacher').then(function (r) {
				if (!self.cmLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.threads)) {
					throw r;
				}
				s.inbox = r.json;
				self.cmCounts({ teacher: r.json.unread });
				self.cmPaintInbox(openId, token);
			}).catch(function (r) {
				if (self.cmLive(token)) {
					self.cmFail(s.body, r, function () {
						self.render(self.current, 'title');
					});
				}
			});
		};

		App.prototype.cmPaintInbox = function (openId, token) {
			var self = this;
			var s = this.cmS();
			var body = s.body;
			body.textContent = '';
			var all = s.inbox.threads;
			var open = null;
			all.forEach(function (t) {
				if (t.id === openId) {
					open = t;
				}
			});
			if (!all.length) {
				body.appendChild(el('div', { className: 'tq-cm__empty' }, [el('p', { className: 'tq-cm__empty-title', text: this.cmT('tEmpty') })]));
				return;
			}
			if (open) {
				body.appendChild(el('a', { className: 'tq-cm__back tq-cm__back--inbox', href: '#tq-t-messages', text: this.cmT('backInbox') }));
				var split = el('div', { className: 'tq-cm__duo' });
				var chat = el('div', { className: 'tq-cm__chatwrap' });
				var work = el('section', { className: 'tq-cm__work', 'aria-labelledby': 'tq-cm-work-title' });
				split.appendChild(chat);
				split.appendChild(work);
				body.appendChild(split);
				this.cmChat(chat, { threadId: open.id, teacher: true, readOnly: false, token: token, headingLevel: 'h3', alive: function () {
					return self.cmLive(token);
				} });
				this.cmWork(work, open, token);
				return;
			}
			// Filters: learner and work.
			var learners = {};
			var works = {};
			all.forEach(function (t) {
				learners[t.learner_id] = t.learner_name;
				if (t.item_key) {
					works[t.item_key] = t;
				}
			});
			var lsel = el('select', { id: 'tq-cm-f-learner', className: 'tq-cm__select', onchange: function (e) {
				s.filter.learner = e.currentTarget.value;
				paint();
			} }, [el('option', { value: '', text: this.cmT('allLearners') })].concat(Object.keys(learners).sort(function (a, b) {
				return String(learners[a]).localeCompare(String(learners[b]));
			}).map(function (id) {
				return el('option', { value: id, selected: String(s.filter.learner) === String(id) ? true : null, text: learners[id] });
			})));
			var wsel = el('select', { id: 'tq-cm-f-work', className: 'tq-cm__select', onchange: function (e) {
				s.filter.work = e.currentTarget.value;
				paint();
			} }, [el('option', { value: '', text: this.cmT('allWork') })].concat(Object.keys(works).sort().map(function (k) {
				return el('option', { value: k, selected: s.filter.work === k ? true : null, text: self.cmItemLabel(works[k]) });
			})));
			body.appendChild(el('div', { className: 'tq-cm__filters' }, [
				el('div', { className: 'tq-cm__field' }, [el('label', { className: 'tq-cm__label', 'for': 'tq-cm-f-learner', text: this.cmT('filterLearner') }), lsel]),
				el('div', { className: 'tq-cm__field' }, [el('label', { className: 'tq-cm__label', 'for': 'tq-cm-f-work', text: this.cmT('filterWork') }), wsel])
			]));
			var listHost = el('div', { className: 'tq-cm__inbox', 'aria-live': 'polite' });
			body.appendChild(listHost);
			var paint = function () {
				listHost.textContent = '';
				var rows = Pure.filter(all, s.filter.learner, s.filter.work);
				if (!rows.length) {
					listHost.appendChild(el('p', { className: 'tq-cm__empty-title', text: self.cmT('tEmptyFilter') }));
					return;
				}
				listHost.appendChild(el('ul', { className: 'tq-cm__rows tq-cm__rows--inbox', 'aria-label': self.cmT('tTitle') }, rows.map(function (t) {
					return el('li', null, self.cmRow(t, '#tq-t-msg-' + t.id, false, t.learner_name, self.cmAbout(t)));
				})));
			};
			paint();
		};

		/** The learner's work for the conversation, read-only (as in review by task). */
		App.prototype.cmWork = function (host, t, token) {
			var self = this;
			var title = el('h3', { id: 'tq-cm-work-title', className: 'tq-cm__work-title', text: this.cmT('learnerWork') });
			host.appendChild(title);
			host.appendChild(el('p', { className: 'tq-cm__about', text: this.cmAbout(t) }));
			var slot = el('div', { className: 'tq-cm__work-body' }, this.cmMsg(this.cmT('loading'), 'status'));
			host.appendChild(slot);
			var same = Number(t.chapter_id) === Number(this.cfg.chapterId);
			if (!t.item_key || !same || !this.revSubmission) {
				slot.textContent = '';
				slot.appendChild(el('p', { text: this.cmT('workOther') }));
				if (t.lesson_url) {
					slot.appendChild(el('a', { className: 'tq-cm__btn tq-cm__btn--line', href: t.lesson_url + '#tq-t-msg-' + t.id, text: this.cmT('openChapter') }));
				}
				return;
			}
			this.api('GET', 'chapters/' + t.chapter_id + '/review/items/' + encodeURIComponent(t.item_key) + '?learner=' + t.learner_id).then(function (r) {
				if (!self.cmLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.cards) || !r.json.cards.length) {
					throw r;
				}
				var card = r.json.cards[0];
				slot.textContent = '';
				if (card.state === 'not_started') {
					slot.appendChild(el('p', { text: self.cmT('notSent') }));
					return;
				}
				slot.appendChild(self.revSubmission(card, 'tq-cm-work-' + t.id));
			}).catch(function (r) {
				if (self.cmLive(token)) {
					self.cmFail(slot, r, null);
				}
			});
		};

		/* ---------------- Discussions ---------------- */

		App.prototype.cmCourses = function (teacher) {
			return ((this.cfg.comms || {}).courses || []).filter(function (c) {
				return teacher ? c.manage : true;
			});
		};

		App.prototype.cmDiscussions = function (teacher, token) {
			var self = this;
			var s = this.cmS();
			var body = s.body;
			var courses = this.cmCourses(teacher);
			if (!teacher && this.cmReadOnly(false)) {
				body.appendChild(el('div', { className: 'tq-cm__empty' }, [
					el('p', { className: 'tq-cm__empty-title', text: this.cmT('dEmptyTitle') }),
					el('p', { text: this.cmT('dPreviewEmpty') })
				]));
				return;
			}
			if (!courses.length) {
				body.appendChild(el('div', { className: 'tq-cm__empty' }, [el('p', { className: 'tq-cm__empty-title', text: this.cmT('dNone') })]));
				return;
			}
			var ok = courses.some(function (c) {
				return c.id === s.course;
			});
			if (!ok) {
				var here = courses.filter(function (c) {
					return c.id === (self.cfg.comms || {}).course;
				})[0];
				s.course = (here || courses[0]).id;
			}
			s.teacherD = teacher;
			if (!teacher) {
				s.tab = 'approved';
			} else if (['pending', 'approved', 'hidden'].indexOf(s.tab) < 0) {
				s.tab = 'pending';
			}
			s.form = null;
			this.cmLoadPosts(token);
		};

		App.prototype.cmLoadPosts = function (token, focus) {
			var self = this;
			var s = this.cmS();
			s.body.textContent = '';
			s.body.appendChild(this.cmMsg(this.cmT('loading'), 'status'));
			this.api('GET', 'courses/' + s.course + '/posts?status=' + s.tab).then(function (r) {
				if (!self.cmLive(token)) {
					return;
				}
				if (r.status !== 200 || !r.json || !Array.isArray(r.json.posts)) {
					throw r;
				}
				s.posts = r.json;
				if (s.teacherD && r.json.counts) {
					self.cmCounts({ waiting: self.cmWaitingTotal(r.json.counts.pending) });
				}
				self.cmPaintPosts(token, focus);
			}).catch(function (r) {
				if (self.cmLive(token)) {
					self.cmFail(s.body, r, function () {
						self.cmLoadPosts(token);
					});
				}
			});
		};

		/** Waiting total across courses: this course's fresh count plus the others' known share. */
		App.prototype.cmWaitingTotal = function (pending) {
			var s = this.cmS();
			if (!s.waitingBase) {
				s.waitingBase = {};
			}
			s.waitingBase[s.course] = pending;
			var c = (this.cfg.comms || {}).counts || {};
			if (this.cmCourses(true).length <= 1) {
				return pending;
			}
			if (s.waitingOther === undefined) {
				s.waitingOther = Math.max(0, (Number(c.waiting) || 0) - pending);
			}
			return s.waitingOther + pending;
		};

		App.prototype.cmPaintPosts = function (token, focus) {
			var self = this;
			var s = this.cmS();
			var d = s.posts;
			var body = s.body;
			var teacher = s.teacherD;
			body.textContent = '';
			var courses = this.cmCourses(teacher);
			var bar = el('div', { className: 'tq-cm__bar' });
			if (courses.length > 1) {
				var pick = el('select', { id: 'tq-cm-course', className: 'tq-cm__select', onchange: function (e) {
					s.course = Number(e.currentTarget.value);
					s.form = null;
					s.waitingOther = undefined;
					self.cmLoadPosts(token);
				} }, courses.map(function (c) {
					return el('option', { value: c.id, selected: c.id === s.course ? true : null, text: c.title });
				}));
				bar.appendChild(el('div', { className: 'tq-cm__field' }, [el('label', { className: 'tq-cm__label', 'for': 'tq-cm-course', text: this.cmT('course') }), pick]));
			}
			if (d.write && !s.form) {
				bar.appendChild(el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--main', 'data-tq-cm-new': '', text: this.cmT('newPost'), onclick: function () {
					s.form = { title: '', body: '' };
					self.cmPaintPosts(token, 'form');
				} }));
			}
			body.appendChild(bar);
			if (s.flash) {
				body.appendChild(el('p', { className: 'tq-cm__flash', role: 'status', tabindex: '-1', 'data-tq-cm-flash': '', text: s.flash }));
				s.flash = '';
			}
			if (s.form) {
				body.appendChild(this.cmPostForm(token));
			}
			if (teacher) {
				body.appendChild(this.cmTabs(d.counts || {}, token));
			}
			var list = el('div', { className: 'tq-cm__posts', id: 'tq-cm-posts', role: teacher ? 'tabpanel' : null, 'aria-labelledby': teacher ? 'tq-cm-tab-' + s.tab : null });
			if (!d.posts.length) {
				list.appendChild(el('p', { className: 'tq-cm__empty-title', text: this.cmT(teacher ? 'empty_' + s.tab : 'dEmpty') }));
			}
			d.posts.forEach(function (p) {
				list.appendChild(self.cmPost(p, teacher, token));
			});
			body.appendChild(list);
			var target = null;
			if (focus === 'form') {
				target = body.querySelector('#tq-cm-post-title');
			} else if (focus === 'flash') {
				target = body.querySelector('[data-tq-cm-flash]');
			} else if (focus && /^reply-/.test(focus)) {
				target = body.querySelector('#tq-cm-' + focus);
			} else if (focus && /^tab-/.test(focus)) {
				target = body.querySelector('#tq-cm-' + focus);
			}
			if (target) {
				target.focus();
			}
		};

		App.prototype.cmTabs = function (counts, token) {
			var self = this;
			var s = this.cmS();
			var tabs = ['pending', 'approved', 'hidden'];
			var buttons = [];
			var list = el('div', { className: 'tq-cm__tabs', role: 'tablist', 'aria-label': this.cmT('tabsLabel') });
			tabs.forEach(function (tab, i) {
				var on = s.tab === tab;
				var b = el('button', { type: 'button', role: 'tab', id: 'tq-cm-tab-' + tab, className: 'tq-cm__tab' + (on ? ' is-on' : ''), 'aria-selected': on ? 'true' : 'false', 'aria-controls': 'tq-cm-posts', tabindex: on ? '0' : '-1', onclick: function () {
					if (s.tab !== tab) {
						s.tab = tab;
						self.cmLoadPosts(token, 'tab-' + tab);
					}
				} }, [self.cmT('tab_' + tab), ' ', el('span', { className: 'tq-cm__tab-n', text: '(' + (Number(counts[tab]) || 0) + ')' })]);
				buttons.push(b);
				list.appendChild(b);
			});
			list.addEventListener('keydown', function (e) {
				var i = buttons.indexOf(document.activeElement);
				if (i < 0) {
					return;
				}
				var next = -1;
				if (e.key === 'ArrowRight') {
					next = (i + 1) % buttons.length;
				} else if (e.key === 'ArrowLeft') {
					next = (i + buttons.length - 1) % buttons.length;
				} else if (e.key === 'Home') {
					next = 0;
				} else if (e.key === 'End') {
					next = buttons.length - 1;
				}
				if (next >= 0) {
					e.preventDefault();
					buttons[next].click();
					buttons[next].focus();
				}
			});
			return list;
		};

		App.prototype.cmPostForm = function (token) {
			var self = this;
			var s = this.cmS();
			var max = (this.cfg.comms || {}).max || {};
			var tmax = max.title || 120;
			var bmax = max.post || 2000;
			var title = el('input', { type: 'text', id: 'tq-cm-post-title', className: 'tq-cm__input', maxlength: String(tmax), 'aria-describedby': 'tq-cm-post-title-n' });
			var text = el('textarea', { id: 'tq-cm-post-body', className: 'tq-cm__text', rows: '5', maxlength: String(bmax), 'aria-describedby': 'tq-cm-post-body-n tq-cm-post-note' });
			title.value = s.form.title;
			text.value = s.form.body;
			var tn = el('p', { className: 'tq-cm__count', id: 'tq-cm-post-title-n', text: fmt(this.cmT('chars'), Pure.length(title.value), tmax) });
			var bn = el('p', { className: 'tq-cm__count', id: 'tq-cm-post-body-n', text: fmt(this.cmT('chars'), Pure.length(text.value), bmax) });
			title.addEventListener('input', function () {
				s.form.title = title.value;
				tn.textContent = fmt(self.cmT('chars'), Pure.length(title.value), tmax);
				title.removeAttribute('aria-invalid');
			});
			text.addEventListener('input', function () {
				s.form.body = text.value;
				bn.textContent = fmt(self.cmT('chars'), Pure.length(text.value), bmax);
				text.removeAttribute('aria-invalid');
			});
			var status = el('p', { className: 'tq-cm__status', role: 'status' });
			var share = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--main', 'data-tq-cm-share': '', text: this.cmT(s.teacherD ? 'tShare' : 'share') });
			share.addEventListener('click', function () {
				var tv = Pure.clean(title.value);
				var bv = Pure.clean(text.value);
				status.className = 'tq-cm__status is-error';
				if (!tv) {
					status.textContent = self.cmT('noTitle');
					title.setAttribute('aria-invalid', 'true');
					title.focus();
					return;
				}
				if (!bv) {
					status.textContent = self.cmT('noBody');
					text.setAttribute('aria-invalid', 'true');
					text.focus();
					return;
				}
				share.disabled = true;
				status.className = 'tq-cm__status';
				status.textContent = self.cmT('sending');
				self.api('POST', 'courses/' + s.course + '/posts', { title: tv, body: bv }).then(function (r) {
					share.disabled = false;
					if (r.status !== 201 || !r.json || !r.json.post) {
						throw r;
					}
					s.form = null;
					s.flash = self.cmT(r.json.post.status === 'pending' ? 'posted' : 'postedNow');
					if (s.teacherD) {
						s.tab = 'approved';
					}
					self.cmLoadPosts(token, 'flash');
				}).catch(function (r) {
					share.disabled = false;
					status.className = 'tq-cm__status is-error';
					status.textContent = (r && r.status === 400 && r.json && r.json.message) ? r.json.message : self.cmT('sendFailed');
				});
			});
			return el('form', { className: 'tq-cm__form', 'aria-labelledby': 'tq-cm-form-title', onsubmit: function (e) {
				e.preventDefault();
			} }, [
				el('h3', { id: 'tq-cm-form-title', className: 'tq-cm__h3', text: this.cmT('newPost') }),
				el('label', { className: 'tq-cm__label', 'for': 'tq-cm-post-title', text: this.cmT('postTitle') }),
				title,
				tn,
				el('label', { className: 'tq-cm__label', 'for': 'tq-cm-post-body', text: this.cmT('postBody') }),
				text,
				bn,
				el('p', { className: 'tq-cm__note', id: 'tq-cm-post-note', text: this.cmT(s.teacherD ? 'tPostNote' : 'postNote') }),
				el('div', { className: 'tq-cm__actions' }, [share, el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line', text: this.cmT('cancel'), onclick: function () {
					s.form = null;
					self.cmPaintPosts(token);
					var b = s.body.querySelector('[data-tq-cm-new]');
					if (b) {
						b.focus();
					}
				} })]),
				status
			]);
		};

		App.prototype.cmPost = function (p, teacher, token) {
			var self = this;
			var s = this.cmS();
			var hid = 'tq-cm-post-' + p.id;
			var art = el('article', { className: 'tq-cm__post is-' + p.status, 'aria-labelledby': hid, 'data-tq-cm-post': p.id });
			art.appendChild(el('h3', { id: hid, className: 'tq-cm__post-title', text: p.title }));
			art.appendChild(el('p', { className: 'tq-cm__post-meta' }, [
				el('b', { text: p.mine ? this.cmT('you') : p.author }),
				p.teacher ? el('span', { className: 'tq-cm__tag', text: this.cmT('teacherTag') }) : null,
				p.classroom ? el('span', { className: 'tq-cm__tag tq-cm__tag--class', text: p.classroom }) : null,
				' ', when(p.at)
			]));
			if (p.status === 'pending' && !teacher) {
				art.appendChild(el('p', { className: 'tq-cm__waiting', text: this.cmT('waiting') }));
			}
			art.appendChild(el('p', { className: 'tq-cm__post-text', text: p.body }));
			if (teacher && p.manage !== false) { // 0.17.0: a whole-course or other classroom's post is read-only
				var acts = el('div', { className: 'tq-cm__actions' });
				var act = function (action, label, flash, main) {
					acts.appendChild(el('button', { type: 'button', className: 'tq-cm__btn' + (main ? ' tq-cm__btn--main' : ' tq-cm__btn--line'), 'data-tq-cm-act': action, 'aria-label': label + ': ' + p.title, text: label, onclick: function (e) {
						e.currentTarget.disabled = true;
						self.api('POST', 'posts/' + p.id + '/' + action, {}).then(function (r) {
							if (!r.json) {
								throw r;
							}
							s.flash = r.status === 200 ? flash : self.cmT('changed');
							self.cmLoadPosts(token, 'flash');
						}).catch(function () {
							s.flash = self.cmT('sendFailed');
							self.cmLoadPosts(token, 'flash');
						});
					} }));
				};
				if (p.status === 'pending') {
					act('approve', this.cmT('approve'), this.cmT('approved'), true);
					act('hide', this.cmT('hide'), this.cmT('hidden'), false);
				} else if (p.status === 'approved') {
					act('hide', this.cmT('hide'), this.cmT('hidden'), false);
				} else {
					act('unhide', this.cmT('unhide'), this.cmT('unhidden'), false);
				}
				art.appendChild(acts);
			}
			if (p.status !== 'approved') {
				return art;
			}
			var n = p.reply_count;
			var replies = el('section', { className: 'tq-cm__replies', 'aria-label': n === 1 ? this.cmT('oneReply') : fmt(this.cmT('nReplies'), n) });
			replies.appendChild(el('p', { className: 'tq-cm__replies-n', text: n === 1 ? this.cmT('oneReply') : fmt(this.cmT('nReplies'), n) }));
			if (p.replies.length) {
				replies.appendChild(el('ul', { className: 'tq-cm__reply-list' }, p.replies.map(function (r) {
					return el('li', { className: 'tq-cm__reply' + (r.hidden ? ' is-hidden' : '') }, [
						el('p', { className: 'tq-cm__post-meta' }, [
							el('b', { text: r.mine ? self.cmT('you') : r.author }),
							r.teacher ? el('span', { className: 'tq-cm__tag', text: self.cmT('teacherTag') }) : null,
							r.hidden ? el('span', { className: 'tq-cm__tag tq-cm__tag--off', text: self.cmT('hiddenTag') }) : null,
							' ', when(r.at)
						]),
						el('p', { className: 'tq-cm__post-text', text: r.body }),
						teacher && !r.hidden ? el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line tq-cm__btn--sm', 'data-tq-cm-hide-reply': r.id, text: self.cmT('hideReply'), onclick: function (e) {
							e.currentTarget.disabled = true;
							self.api('POST', 'replies/' + r.id + '/hide', {}).then(function () {
								s.flash = self.cmT('replyHidden');
								self.cmLoadPosts(token, 'flash');
							});
						} }) : null
					]);
				})));
			}
			if (s.posts && s.posts.write) {
				replies.appendChild(this.cmReplyBox(p, token));
			}
			art.appendChild(replies);
			return art;
		};

		App.prototype.cmReplyBox = function (p, token) {
			var self = this;
			var s = this.cmS();
			var max = ((this.cfg.comms || {}).max || {}).reply || 1000;
			var holder = el('div', { className: 'tq-cm__replybox' });
			if (s.replyFor !== p.id) {
				holder.appendChild(el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line', id: 'tq-cm-reply-' + p.id, 'data-tq-cm-reply': p.id, 'aria-label': this.cmT('reply') + ': ' + p.title, text: this.cmT('reply'), onclick: function () {
					s.replyFor = p.id;
					self.cmPaintPosts(token, 'reply-text-' + p.id);
				} }));
				return holder;
			}
			var id = 'tq-cm-reply-text-' + p.id;
			var area = el('textarea', { id: id, className: 'tq-cm__text', rows: '3', maxlength: String(max), 'aria-describedby': id + '-n' });
			area.value = s.replyDrafts[p.id] || '';
			var cnt = el('p', { className: 'tq-cm__count', id: id + '-n', text: fmt(this.cmT('chars'), Pure.length(area.value), max) });
			area.addEventListener('input', function () {
				s.replyDrafts[p.id] = area.value;
				cnt.textContent = fmt(self.cmT('chars'), Pure.length(area.value), max);
			});
			var status = el('p', { className: 'tq-cm__status', role: 'status' });
			var send = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--main', 'data-tq-cm-reply-send': p.id, text: this.cmT('send'), onclick: function () {
				var text = Pure.clean(area.value);
				if (!text) {
					status.className = 'tq-cm__status is-error';
					status.textContent = self.cmT('writeFirst');
					area.focus();
					return;
				}
				send.disabled = true;
				self.api('POST', 'posts/' + p.id + '/replies', { body: text }).then(function (r) {
					send.disabled = false;
					if (r.status !== 201) {
						throw r;
					}
					delete s.replyDrafts[p.id];
					s.replyFor = 0;
					s.flash = self.cmT('replied');
					self.cmLoadPosts(token, 'flash');
				}).catch(function (r) {
					send.disabled = false;
					status.className = 'tq-cm__status is-error';
					status.textContent = (r && r.status === 400 && r.json && r.json.message) ? r.json.message : self.cmT('sendFailed');
				});
			} });
			holder.appendChild(el('label', { className: 'tq-cm__label', 'for': id, text: this.cmT('replyPostLabel') }));
			holder.appendChild(area);
			holder.appendChild(cnt);
			holder.appendChild(el('div', { className: 'tq-cm__actions' }, [send, el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line', text: this.cmT('cancel'), onclick: function () {
				s.replyFor = 0;
				self.cmPaintPosts(token, 'reply-' + p.id);
			} })]));
			holder.appendChild(status);
			return holder;
		};

		/* ---------------- Hooks into the activity, stage and review screens ---------------- */

		if (App.prototype.act3Fill) {
			var act3Fill = App.prototype.act3Fill;
			App.prototype.act3Fill = function (key) {
				act3Fill.call(this, key);
				var card = this.refs.a3card;
				var ui = this.act3UI ? this.act3UI(key) : null;
				if (card && ui && this.cfg.comms) {
					var ask = this.cmAskButton(this.items[key], STEPS[ui.step] || 'predict');
					if (ask) {
						card.appendChild(ask);
					}
				}
			};
		}

		if (App.prototype.renderStage) {
			var renderStage = App.prototype.renderStage;
			App.prototype.renderStage = function (key) {
				var inner = renderStage.call(this, key);
				if (this.cfg.comms && inner) {
					var ask = this.cmAskButton(this.items[key], 'stage');
					var desc = inner.querySelector('.tq-proj__desc');
					if (ask && desc && desc.parentNode) {
						desc.parentNode.insertBefore(ask, desc.nextSibling);
					}
				}
				return inner;
			};
		}

		if (App.prototype.tsStep) {
			var tsStep = App.prototype.tsStep;
			App.prototype.tsStep = function (card, step, info, base, node, ctx) {
				var wrap = tsStep.call(this, card, step, info, base, node, ctx);
				var self = this;
				if (this.cfg.comms && this.cfg.comms.teacher && card.item_id) {
					var name = card.name || '';
					var b = el('button', { type: 'button', className: 'tq-cm__btn tq-cm__btn--line tq-cm__btn--sm tq-cm__msgbtn', 'data-tq-cm-message': step, 'aria-label': fmt(this.cmT('messageAria'), name), text: this.cmT('message') });
					b.addEventListener('click', function () {
						self.cmPanel({ start: { item_id: card.item_id, step: step === 'stage' ? '' : step }, teacher: true }, b);
					});
					var head = wrap.querySelector('.tq-step__head');
					if (head) {
						head.appendChild(b);
					} else {
						wrap.appendChild(b);
					}
				}
				return wrap;
			};
		}

		if (App.prototype.tsSend) {
			var tsSend = App.prototype.tsSend;
			App.prototype.tsSend = function (card, step, name, decision, area, buttons, flashNode, node, ctx) {
				var s = this.cmS();
				var thread = s.ctx[card.item_id + ':' + (step === 'stage' ? 'stage' : step)];
				if (thread && Pure.clean(s.drafts[thread])) {
					// The chat draft is separate from the review comment and never copied into it.
					flashNode.textContent = this.cmT('clearFirst');
					flashNode.className = 'tq-rev__flash tq-rev__flash--error';
					flashNode.focus();
					return;
				}
				return tsSend.call(this, card, step, name, decision, area, buttons, flashNode, node, ctx);
			};
		}

		if (App.prototype.tsPaintOverview) {
			var tsPaintOverview = App.prototype.tsPaintOverview;
			App.prototype.tsPaintOverview = function (host, o) {
				tsPaintOverview.call(this, host, o);
				var c = this.cfg.comms;
				var cards = host.querySelector('.tq-ts-cards');
				if (!c || !c.teacher || !cards) {
					return;
				}
				var self = this;
				var make = function (cls, label, value, sub, href, link) {
					return el('li', { className: 'tq-ts-card tq-ts-card--' + cls, 'data-tq-cm-card': cls }, [
						el('div', { className: 'tq-ts-card__top' }, [el('span', { className: 'tq-ts-card__label', text: label })]),
						el('p', { className: 'tq-ts-card__nums' }, [el('strong', { className: 'tq-ts-card__value', 'data-tq-cm-card-n': cls, text: String(value) })]),
						el('span', { className: 'tq-ts-card__sub', text: sub }),
						el('a', { className: 'tq-ts-card__link', href: href, text: link })
					]);
				};
				var counts = c.counts || {};
				cards.appendChild(make('messages', this.cmT('cardMessages'), counts.teacher || 0, this.cmT('cardUnread'), '#tq-t-messages', this.cmT('cardOpenMessages')));
				cards.appendChild(make('discussions', this.cmT('cardDiscussions'), counts.waiting || 0, this.cmT('cardWaiting'), '#tq-t-discussions', this.cmT('cardOpenDiscussions')));
				this.api('GET', 'me/comms').then(function (r) {
					if (r.status !== 200 || !r.json) {
						return;
					}
					var m = host.querySelector('[data-tq-cm-card-n="messages"]');
					var d = host.querySelector('[data-tq-cm-card-n="discussions"]');
					if (m) {
						m.textContent = String(r.json.teacher || 0);
					}
					if (d) {
						d.textContent = String(r.json.waiting || 0);
					}
					self.cmCounts({ teacher: r.json.teacher, waiting: r.json.waiting, messages: r.json.messages });
				});
			};
		}
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { Pure: Pure };
	} else {
		window.TQComms = { install: install, Pure: Pure };
	}
}());
