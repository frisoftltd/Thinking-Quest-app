/*
 * Tangnest Thinking Quest — learner activity screens (0.3.0). Plain JS, no build step.
 *
 * - Reads the published content and the learner's own items from GET /chapters/{id}/work.
 * - Full-screen activity and Tool Vault screens, added directly under <body>, opened by the
 *   address hash (#tq-activity-1, #tq-vault) so Back and reload keep the learner's place.
 * - 0.4.0: the Final Project screens (#tq-project, #tq-stage-1 … 7) come from project.js,
 *   loaded first; the stages use the same saving, submitting and conflict code.
 * - 0.5.0: the Teacher dashboard (#tq-teacher, #tq-learner-N) comes from teacher/review.js,
 *   loaded first. The learner's screens show the teacher's comment in the V1.5 feedback box.
 * - Saves drafts on the server only (never localStorage or IndexedDB: computers are shared):
 *   1.5 s after typing stops, when leaving the screen and with "Save draft"; one request at a
 *   time; the label only says "Saved" after the server confirms.
 * - Never marks, judges or suggests an answer.
 * All text is inserted as text (textContent), never as HTML.
 */
(function () {
	'use strict';

	var AUTOSAVE_MS = 1500;
	var RETRY_MIN_MS = 2000;
	var RETRY_MAX_MS = 30000;
	var MAX_TEXT = 5000;
	var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

	/* ---------------- Small helpers ---------------- */

	/** "%s" and "%1$s" placeholders, as in WordPress strings. */
	function fmt(text) {
		var args = arguments;
		var next = 0;
		return String(text).replace(/%(\d+)\$s|%s/g, function (match, n) {
			if (n) {
				return String(args[parseInt(n, 10)]);
			}
			next++;
			return String(args[next]);
		});
	}

	function el(tag, props, kids) {
		var node = document.createElement(tag);
		if (props) {
			Object.keys(props).forEach(function (key) {
				var value = props[key];
				if (value === null || value === undefined || value === false) {
					return;
				}
				if (key === 'className') {
					node.className = value;
				} else if (key === 'text') {
					node.textContent = value;
				} else if (key.indexOf('on') === 0 && typeof value === 'function') {
					node.addEventListener(key.slice(2), value);
				} else {
					node.setAttribute(key, value === true ? '' : String(value));
				}
			});
		}
		append(node, kids);
		return node;
	}

	function append(node, kids) {
		if (kids === null || kids === undefined) {
			return node;
		}
		(Array.isArray(kids) ? kids : [kids]).forEach(function (kid) {
			if (kid === null || kid === undefined || kid === false) {
				return;
			}
			node.appendChild(typeof kid === 'string' ? document.createTextNode(kid) : kid);
		});
		return node;
	}

	function svgEl(tag, attrs) {
		var node = document.createElementNS('http://www.w3.org/2000/svg', tag);
		Object.keys(attrs || {}).forEach(function (key) {
			node.setAttribute(key, String(attrs[key]));
		});
		return node;
	}

	function clone(value) {
		return JSON.parse(JSON.stringify(value));
	}

	function emptyResponse() {
		return { answers: ['', ''], evidence: '', route: [] };
	}

	/** A draft from the server, made safe to edit. */
	function normalizeDraft(draft) {
		var out = emptyResponse();
		if (draft && typeof draft === 'object') {
			if (Array.isArray(draft.answers)) {
				out.answers[0] = typeof draft.answers[0] === 'string' ? draft.answers[0] : '';
				out.answers[1] = typeof draft.answers[1] === 'string' ? draft.answers[1] : '';
			}
			out.evidence = typeof draft.evidence === 'string' ? draft.evidence : '';
			if (Array.isArray(draft.route)) {
				out.route = draft.route.filter(function (block) {
					return window.TQRouteMath && window.TQRouteMath.isValidBlock(block);
				}).map(function (block) {
					return { type: block.type, dir: block.dir, value: block.value };
				});
			}
		}
		return out;
	}

	function isBlank(text) {
		return String(text || '').replace(/[\s ​‌‍⁠﻿]+/g, '') === '';
	}

	function uuid() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}
		var bytes = new Uint8Array(16);
		if (window.crypto && window.crypto.getRandomValues) {
			window.crypto.getRandomValues(bytes);
		} else {
			for (var i = 0; i < 16; i++) {
				bytes[i] = Math.floor(Math.random() * 256);
			}
		}
		return Array.prototype.map.call(bytes, function (b) {
			return ('0' + b.toString(16)).slice(-2);
		}).join('').replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
	}

	function localTime(iso) {
		var date = new Date(iso);
		if (isNaN(date.getTime())) {
			return '';
		}
		try {
			return date.toLocaleTimeString(document.documentElement.lang || undefined, { hour: '2-digit', minute: '2-digit', hour12: false });
		} catch (e) {
			return ('0' + date.getHours()).slice(-2) + ':' + ('0' + date.getMinutes()).slice(-2);
		}
	}

	/** 0.5.0: date and time for review history and submission times. */
	function localDate(iso) {
		var date = new Date(iso);
		if (isNaN(date.getTime())) {
			return '';
		}
		try {
			return date.toLocaleString(document.documentElement.lang || undefined, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false });
		} catch (e) {
			return date.toISOString().slice(0, 16).replace('T', ' ');
		}
	}

	function visible(node) {
		return !!(node.offsetWidth || node.offsetHeight || node.getClientRects().length);
	}

	/* ---------------- App ---------------- */

	function App(root, cfg) {
		this.root = root;
		this.cfg = cfg;
		this.t = cfg.i18n || {};
		this.preview = !!cfg.preview;
		this.nonce = cfg.restNonce;
		this.loaded = false;
		this.loadFailed = false;
		this.content = null;
		this.activityContent = null; // 0.6.0
		this.items = {};
		this.edit = {};
		this.screen = null;
		this.current = null;
		this.refs = {};
		this.dialog = null;
		this.pushed = false;
		this.returnFocus = null;
		this.prevOverflow = '';
		this.chain = Promise.resolve();
		this.authProblem = null; // null | 'signin' | 'other'
	}

	App.prototype.start = function () {
		var self = this;

		var onLink = function (event) {
			var link = event.target.closest ? event.target.closest('a[href^="#tq-"]') : null;
			if (link) {
				self.returnFocus = link;
				self.pushed = true; // The browser adds a history entry for the hash.
			}
		};
		this.root.addEventListener('click', onLink);
		// 0.3.4: on the mapped lesson the top bar lives in <body> (lessonBar()), outside the root.
		var lessonHolder = document.querySelector('[data-tq-lessonbar]');
		if (lessonHolder) {
			lessonHolder.addEventListener('click', onLink);
		}
		window.addEventListener('hashchange', function () {
			self.route();
		});
		document.addEventListener('keydown', function (event) {
			self.onKey(event);
		});
		// 0.7.1: the activity heading takes focus when an activity opens (for screen readers); its
		// ring shows only once the learner uses the keyboard, not after a mouse click, a tap or a
		// page opened from a link.
		document.addEventListener('keydown', function (event) {
			if (['Shift', 'Control', 'Alt', 'Meta'].indexOf(event.key) === -1) {
				document.body.classList.add('tq-keyboard');
			}
		}, true);
		document.addEventListener('pointerdown', function () {
			document.body.classList.remove('tq-keyboard');
		}, true);
		window.addEventListener('beforeunload', function (event) {
			if (self.hasUnsaved()) {
				event.preventDefault();
				event.returnValue = self.t.leaveWarning || '';
				return self.t.leaveWarning || '';
			}
			return undefined;
		});
		document.addEventListener('visibilitychange', function () {
			if (document.visibilityState === 'hidden') {
				self.saveAll(true);
			}
		});
		window.addEventListener('pagehide', function () {
			self.saveAll(true);
		});
		window.addEventListener('online', function () {
			self.saveAll(false);
		});
		// 0.3.5: the admin bar changes height at 782 px; keep the screen just below it.
		window.addEventListener('resize', function () {
			self.placeScreen();
		});

		// 0.7.0: the learner menu, resume and Tool Vault (workspace.js; only with schema 12).
		if (this.wsInit) {
			this.wsInit();
		}

		this.load().then(function () {
			self.route();
		}, function () {
			self.loadFailed = true;
			self.route();
		});
		if (this.hashKey()) {
			this.route(); // Show "Loading…" at once after a reload.
		}
	};

	/* ---------------- Server ---------------- */

	App.prototype.api = function (method, path, body, keepalive) {
		var headers = { 'Accept': 'application/json', 'X-WP-Nonce': this.nonce };
		if (body) {
			headers['Content-Type'] = 'application/json';
		}
		return fetch(this.cfg.restUrl + path, {
			method: method,
			credentials: 'same-origin',
			cache: 'no-store',
			keepalive: !!keepalive,
			headers: headers,
			body: body ? JSON.stringify(body) : undefined
		}).then(function (response) {
			return response.json().catch(function () {
				return null;
			}).then(function (json) {
				return { status: response.status, json: json };
			});
		});
	};

	/** One request at a time. */
	App.prototype.enqueue = function (task) {
		this.chain = this.chain.then(task, task);
		return this.chain;
	};

	App.prototype.load = function () {
		var self = this;
		return this.api('GET', 'chapters/' + this.cfg.chapterId + '/work').then(function (r) {
			if (r.status !== 200 || !r.json || !r.json.content) {
				throw new Error('load');
			}
			self.content = r.json.content;
			// 0.6.0: the redesigned activities (version 3), for the items that use them.
			self.activityContent = r.json.activity_content && Array.isArray(r.json.activity_content.activities) ? r.json.activity_content : null;
			self.activityVersions = r.json.activity_versions && typeof r.json.activity_versions === 'object' ? r.json.activity_versions : {}; // 0.15.0
			self.preview = self.preview || !!r.json.preview;
			(r.json.items || []).forEach(function (item) {
				self.setItem(item, true);
			});
			self.loaded = true;
			self.updateHome();
		});
	};

	/** Stores the server's item. When replaceText, the text on screen becomes the server's. */
	App.prototype.setItem = function (item, replaceText) {
		this.items[item.key] = item;
		var e = this.edit[item.key];
		if (!e) {
			e = this.edit[item.key] = this.newEdit();
			replaceText = true;
		}
		if (replaceText) {
			e.values = this.normalize(item.key, item.draft);
			e.dirty = false;
		}
		return e;
	};

	/** A draft made safe to edit: an activity's shape, or (0.4.0) a project stage's. */
	App.prototype.normalize = function (key, draft) {
		if (this.isStageKey && this.isStageKey(key) && this.stageNormalize) {
			return this.stageNormalize(key, draft);
		}
		if (this.isV3Key && this.isV3Key(key)) {
			return this.act3Normalize(key, draft); // 0.6.0: version 3 shape.
		}
		return normalizeDraft(draft);
	};

	/** 0.6.0: a version 2 draft made safe, whatever version the item uses (teacher cards). */
	App.prototype.normalizeV2 = function (draft) {
		return normalizeDraft(draft);
	};

	/** 0.6.0: an activity from the published (version 2) content, never version 3. */
	App.prototype.activityV2 = function (key) {
		var list = (this.content && this.content.activities) || [];
		for (var i = 0; i < list.length; i++) {
			if (list[i].key === key) {
				return { data: list[i], index: i, total: list.length };
			}
		}
		return null;
	};

	App.prototype.newEdit = function () {
		return {
			values: emptyResponse(),
			dirty: false,
			version: 0,
			state: 'idle',
			message: '',
			conflict: null,
			unsaved: null,
			gone: false,
			requestId: null,
			timer: null,
			retryTimer: null,
			retryDelay: RETRY_MIN_MS,
			routeResult: null,
			fileBusy: false, // 0.3.6: false | 'upload' | 'remove'
			fileMsg: ''
		};
	};

	App.prototype.editFor = function (key) {
		if (!this.edit[key]) {
			this.edit[key] = this.newEdit();
			this.edit[key].values = this.normalize(key, null);
		}
		return this.edit[key];
	};

	App.prototype.isEditable = function (item) {
		return !item || item.status === 'draft' || item.status === 'revision';
	};

	App.prototype.canSave = function (key) {
		var item = this.items[key];
		// 0.6.0: an activity waiting for the previous one is not saved (the server refuses too).
		return !this.preview && !!item && this.isEditable(item) && !(this.act3LockedBy && this.act3LockedBy(key)) && !this.stageStepLocked(key);
	};

	App.prototype.hasUnsaved = function () {
		var self = this;
		return Object.keys(this.edit).some(function (key) {
			var e = self.edit[key];
			return self.canSave(key) && (e.dirty || !!e.fileBusy || Object.keys(e.slotBusy || {}).length > 0);
		}) || !!(this.teacherUnsent && this.teacherUnsent()); // 0.5.0: a teacher comment not sent yet.
	};

	/* ---------------- Saving ---------------- */

	App.prototype.onEdit = function (key) {
		var e = this.editFor(key);
		if (!this.canSave(key)) {
			return; // Preview: nothing is saved.
		}
		e.dirty = true;
		e.version++;
		if (e.state === 'saved' || e.state === 'idle') {
			this.setState(key, 'unsaved');
		}
		clearTimeout(e.timer);
		var self = this;
		e.timer = setTimeout(function () {
			self.save(key);
		}, AUTOSAVE_MS);
	};

	App.prototype.saveAll = function (keepalive) {
		var self = this;
		Object.keys(this.edit).forEach(function (key) {
			if (self.edit[key].dirty) {
				self.save(key, keepalive);
			}
		});
	};

	App.prototype.save = function (key, keepalive) {
		var self = this;
		var e = this.editFor(key);
		clearTimeout(e.timer);
		clearTimeout(e.retryTimer);
		return this.enqueue(function () {
			return self.doSave(key, keepalive);
		});
	};

	App.prototype.doSave = function (key, keepalive) {
		var self = this;
		var e = this.editFor(key);
		var item = this.items[key];
		if (!this.canSave(key) || !e.dirty || e.gone) {
			return Promise.resolve();
		}
		if (e.conflict) {
			this.setState(key, 'conflict');
			return Promise.resolve();
		}
		if (this.authProblem) {
			this.setState(key, this.authProblem === 'other' ? 'other' : 'signin');
			return Promise.resolve();
		}
		var sent = e.version;
		// 0.6.0: a save started while "Before you submit: …" is shown keeps that message.
		e.keepNeed = e.state === 'needAnswers' && !!e.needMsg;
		if (!e.keepNeed) {
			this.setState(key, 'saving');
		}
		var body = { response: clone(e.values), lock_version: item.lock_version };
		return this.api('PUT', 'items/' + item.id + '/draft', body, keepalive).then(function (r) {
			return self.afterWrite(key, r, sent, 'save');
		}, function () {
			self.offline(key);
		});
	};

	/** Shared handling of a draft save or a submit answer. */
	App.prototype.afterWrite = function (key, r, sent, kind) {
		var e = this.editFor(key);
		var code = r.json && r.json.code;
		var data = r.json && r.json.data;

		if (r.status === 200 && r.json && r.json.item) {
			this.setItem(r.json.item, false);
			e.retryDelay = RETRY_MIN_MS;
			if (e.version === sent) {
				e.dirty = false;
				this.setState(key, e.keepNeed && e.needMsg && e.state === 'needAnswers' ? 'needAnswers' : 'saved');
			} else {
				this.setState(key, 'unsaved');
				var self = this;
				e.timer = setTimeout(function () {
					self.save(key);
				}, 300);
			}
			this.updateHome();
			return true;
		}
		if (r.status === 401 || (r.status === 403 && code === 'rest_cookie_invalid_nonce')) {
			this.setState(key, 'signin');
			return this.checkSession(key, kind === 'save');
		}
		if (r.status === 404) {
			e.gone = true;
			this.setState(key, 'gone');
			return false;
		}
		if (r.status === 409 && code === 'tq_locked' && data && data.item) {
			this.lockedElsewhere(key, data.item);
			return false;
		}
		if (r.status === 409 && code === 'tq_activity_locked') {
			// 0.6.0: the previous activity must be submitted first.
			if (data && data.item) {
				this.setItem(data.item, false);
			}
			e.needMsg = (this.t.act3 || {}).lockedSave || '';
			this.setState(key, 'needAnswers');
			return false;
		}
		if (r.status === 423 && code === 'tq_project_locked') {
			// 0.9.0: no stage drafts while the project is locked.
			e.stageMsg = (this.t.steps || {}).projectLocked || (this.t.project || {}).stageLock;
			this.setState(key, 'stageNeed');
			return false;
		}
		if (r.status === 409 && code === 'tq_project_locked') {
			// 0.4.0: all three activities must be verified first (checked by the server).
			e.stageMsg = (this.t.project || {}).stageLock;
			this.setState(key, 'stageNeed');
			return false;
		}
		if (r.status === 409 && data && data.item) {
			e.conflict = data.item;
			this.setState(key, 'conflict');
			this.openConflict(key);
			return false;
		}
		if (r.status === 422) {
			if (kind === 'submit' && this.isStageKey && this.isStageKey(key)) {
				this.stageInvalid(key, data && data.fields);
				return false;
			}
			if (kind === 'submit' && this.isV3Key && this.isV3Key(key)) {
				this.act3Invalid(key, data && data.fields);
				return false;
			}
			this.setState(key, kind === 'submit' ? 'needAnswers' : 'invalid');
			return false;
		}
		if (kind === 'submit' && this.isV3Key && this.isV3Key(key)) {
			this.setState(key, 'sendFailed'); // 0.15.0: the draft is kept; Try again sends the same request.
			return false;
		}
		this.offline(key);
		return false;
	};

	App.prototype.offline = function (key) {
		var e = this.editFor(key);
		var self = this;
		this.setState(key, 'offline');
		clearTimeout(e.retryTimer);
		e.retryTimer = setTimeout(function () {
			self.save(key);
		}, e.retryDelay);
		e.retryDelay = Math.min(RETRY_MAX_MS, e.retryDelay * 2);
	};

	/**
	 * The session ended or the nonce expired: get a fresh nonce, then make sure the same
	 * learner is still signed in before anything is sent again.
	 */
	App.prototype.checkSession = function (key, retry) {
		var self = this;
		return fetch(this.cfg.nonceUrl, { credentials: 'same-origin', cache: 'no-store' }).then(function (response) {
			return response.text().then(function (text) {
				return { ok: response.ok, text: String(text || '').trim() };
			});
		}).then(function (answer) {
			if (!answer.ok || !/^[a-f0-9]{8,32}$/i.test(answer.text)) {
				self.authProblem = 'signin';
				self.setState(key, 'signin');
				return false;
			}
			self.nonce = answer.text;
			return self.api('GET', 'chapters/' + self.cfg.chapterId + '/work').then(function (r) {
				if (r.status === 200 && r.json && r.json.user_id === self.cfg.userId) {
					self.authProblem = null;
					if (retry) {
						self.setState(key, 'unsaved');
						var e = self.editFor(key);
						e.timer = setTimeout(function () {
							self.save(key);
						}, 0);
					} else {
						self.setState(key, self.editFor(key).dirty ? 'unsaved' : 'idle');
					}
					return true;
				}
				// Someone else is signed in now: never send this text to their account.
				self.authProblem = r.status === 200 ? 'other' : 'signin';
				self.setState(key, self.authProblem === 'other' ? 'other' : 'signin');
				return false;
			});
		}, function () {
			self.authProblem = 'signin';
			self.setState(key, 'signin');
			return false;
		});
	};

	App.prototype.tryAgain = function (key) {
		var e = this.editFor(key);
		if (e.state === 'sendFailed') {
			this.submit(key); // 0.15.0: sends again with the same request id.
			return;
		}
		if (e.conflict) {
			this.openConflict(key);
			return;
		}
		if (this.authProblem) {
			var self = this;
			this.authProblem = null;
			this.checkSession(key, true).then(function (ok) {
				if (ok === false && !self.authProblem) {
					self.authProblem = 'signin';
				}
			});
			return;
		}
		e.retryDelay = RETRY_MIN_MS;
		this.save(key);
	};

	/* ---------------- Submit and withdraw ---------------- */

	App.prototype.submit = function (key) {
		var self = this;
		var e = this.editFor(key);
		if (!this.canSave(key)) {
			return;
		}
		if (this.isStageKey && this.isStageKey(key)) {
			if (!this.stageCheck(key)) {
				return; // 0.4.0: the V1.5 project checks; the server checks again.
			}
		} else if (this.isV3Key && this.isV3Key(key)) {
			if (!this.act3Check(key)) {
				return; // 0.6.0: opens the step, focuses the field and says what is needed.
			}
		} else {
			var firstBlank = null;
			[0, 1].forEach(function (i) {
				if (!firstBlank && isBlank(e.values.answers[i])) {
					firstBlank = self.refs['answer' + i];
				}
			});
			if (!firstBlank && isBlank(e.values.evidence)) {
				firstBlank = this.refs.evidence;
			}
			if (firstBlank) {
				this.setState(key, 'needAnswers');
				firstBlank.focus();
				return;
			}
		}
		clearTimeout(e.timer);
		this.setBusy(true);
		this.enqueue(function () {
			var item = self.items[key];
			if (!self.canSave(key)) {
				return null;
			}
			if (self.authProblem) {
				self.setState(key, self.authProblem === 'other' ? 'other' : 'signin');
				return null;
			}
			e.requestId = e.requestId || uuid(); // Same id when the learner presses Submit again.
			var sent = e.version;
			var v3 = !!(self.isV3Key && self.isV3Key(key));
			self.setState(key, v3 ? 'sending' : 'saving'); // 0.15.0: "Sending…"
			self.refs.submitBtn && self.refs.submitBtn.setAttribute('aria-busy', 'true');
			var body = { response: clone(e.values), lock_version: item.lock_version, request_id: e.requestId };
			return self.api('POST', 'items/' + item.id + '/submit', body).then(function (r) {
				if (v3 ? [200, 404, 409, 422, 423].indexOf(r.status) >= 0 : (r.status !== 401 && r.status !== 403)) {
					e.requestId = null; // A final answer: a new submit needs a new id (0.15.0: a server error keeps it).
				}
				if (r.status === 200) {
					e.notice = null;
				}
				var done = self.afterWrite(key, r, sent, 'submit');
				if (v3 && r.status === 200 && r.json && r.json.item && self.act3Home) {
					self.act3Home(key, r.json.item); // 0.15.0: back to Home after the server confirmed.
				}
				return done;
			}, function () {
				self.offline(key);
				return null;
			});
		}).then(function () {
			self.setBusy(false);
			if (self.refs.submitBtn) {
				self.refs.submitBtn.removeAttribute('aria-busy');
			}
			if (self.current === key) {
				var item = self.items[key];
				if (item && !self.isEditable(item)) {
					self.render(key, 'banner');
				}
			}
		});
	};

	App.prototype.confirmEdit = function (key, opener) {
		var self = this;
		var t = this.t;
		this.openDialog({
			text: t.editConfirm,
			opener: opener,
			buttons: [
				{ label: t.cancel, action: function () {} },
				{ label: t.editYes, primary: true, action: function () {
					self.withdraw(key);
				} }
			]
		});
	};

	App.prototype.withdraw = function (key) {
		var self = this;
		this.setBusy(true);
		this.enqueue(function () {
			var item = self.items[key];
			if (!item || item.status !== 'submitted') {
				return null;
			}
			var body = { submission_id: item.submission_id, lock_version: item.lock_version };
			return self.api('POST', 'items/' + item.id + '/withdraw', body).then(function (r) {
				var data = r.json && r.json.data;
				if (r.status === 200 && r.json && r.json.item) {
					self.setItem(r.json.item, true);
					self.setState(key, 'saved');
				} else if (r.status === 409 && data && data.item) {
					self.setItem(data.item, true);
				} else if (r.status === 401 || r.status === 403) {
					self.setState(key, 'signin');
					return self.checkSession(key, false);
				} else if (r.status === 404) {
					self.editFor(key).gone = true;
					self.setState(key, 'gone');
				} else {
					self.setState(key, 'offline');
				}
				return null;
			}, function () {
				self.setState(key, 'offline');
			});
		}).then(function () {
			self.setBusy(false);
			self.updateHome();
			if (self.current === key) {
				self.render(key, self.isEditable(self.items[key]) ? 'answer0' : 'banner');
			}
		});
	};

	/** Submitted in another tab: show the submitted version locked, keep this tab's text. */
	App.prototype.lockedElsewhere = function (key, serverItem) {
		var e = this.editFor(key);
		if (e.dirty) {
			e.unsaved = clone(e.values);
		}
		e.notice = 'lockedElsewhere';
		this.setItem(serverItem, true);
		this.setState(key, 'idle');
		this.updateHome();
		if (this.current === key) {
			this.render(key, 'banner');
		}
	};

	/* ---------------- Conflict and confirmation dialogs ---------------- */

	App.prototype.openConflict = function (key) {
		var self = this;
		var t = this.t;
		var e = this.editFor(key);
		if (!e.conflict || this.current !== key) {
			return;
		}
		this.openDialog({
			title: t.conflictTitle,
			text: t.conflictText,
			buttons: [
				{ label: t.keepMine, primary: true, action: function () {
					var server = e.conflict;
					e.conflict = null;
					var item = self.items[key];
					item.lock_version = server.lock_version;
					item.status = server.status;
					e.dirty = true;
					e.version++;
					self.save(key);
				} },
				{ label: t.useSaved, action: function () {
					var server = e.conflict;
					e.conflict = null;
					self.setItem(server, true);
					self.setState(key, 'saved');
					self.render(key, 'answer0');
				} }
			]
		});
	};

	App.prototype.openDialog = function (opts) {
		if (!this.screen) {
			return;
		}
		this.closeDialog();
		var self = this;
		var id = 'tq-work-dialog-' + Date.now();
		var box = el('div', { className: 'tq-work__dialog', role: 'alertdialog', 'aria-modal': 'true', 'aria-labelledby': opts.title ? id + '-t' : id + '-d', 'aria-describedby': id + '-d' });
		if (opts.title) {
			box.appendChild(el('h2', { className: 'tq-work__dialog-title', id: id + '-t', text: opts.title }));
		}
		box.appendChild(el('p', { className: 'tq-work__dialog-text', id: id + '-d', text: opts.text }));
		var row = el('div', { className: 'tq-work__dialog-actions' });
		var first = null;
		opts.buttons.forEach(function (b) {
			var button = el('button', { type: 'button', className: 'tq-work__btn' + (b.primary ? ' tq-work__btn--primary' : ''), text: b.label, onclick: function () {
				self.closeDialog();
				b.action();
			} });
			row.appendChild(button);
			first = first || button;
		});
		box.appendChild(row);
		var backdrop = el('div', { className: 'tq-work__backdrop' }, box);
		this.screen.appendChild(backdrop);
		this.dialog = { node: backdrop, opener: opts.opener || document.activeElement };
		first.focus();
	};

	App.prototype.closeDialog = function () {
		if (!this.dialog) {
			return;
		}
		var opener = this.dialog.opener;
		this.dialog.node.parentNode.removeChild(this.dialog.node);
		this.dialog = null;
		if (opener && document.body.contains(opener) && visible(opener)) {
			opener.focus();
		}
	};

	/* ---------------- Routing and the screen ---------------- */

	App.prototype.hashKey = function () {
		// 0.7.0: home (My chapter) and activities (My activities) are workspace routes.
		// 0.8.0: vault-<tool> (#tq-vault-start, -drive, -turn) opens the Tool Vault at that tool.
		// 0.9.0: t-activities, t-projects, t-written and t-item-<key> are teacher workspace screens.
		// 0.10.0: live (learner Live classes) and t-live (teacher), only while live classes are on.
		// 0.11.0: messages, msg-N, discussions, t-messages, t-msg-N, t-discussions (while they are on).
		// 0.12.0: badges (learner My badges), t-badges and t-learners (while badges are on).
		// 0.13.0: exam (learner challenge), t-exams and t-exam-N (while the examination is on).
		// 0.14.0: t-reports and t-report-N (teachers, while progress reports are on).
		var match = /^#tq-(activity-\d+|vault|vault-[a-z]{1,16}|project|stage-\d+|teacher|learner-\d+|home|activities|t-activities|t-projects|t-written|t-item-(?:activity|stage)-\d+|live|t-live|messages|msg-\d+|discussions|t-messages|t-msg-\d+|t-discussions|badges|t-badges|t-learners|exam|t-exams|t-exam-\d+|t-reports|t-report-\d+)$/.exec(window.location.hash || '');
		if (match && /^vault-/.test(match[1]) && !(this.wsDashOn && this.wsDashOn())) {
			return null; // Only Home links to a tool; otherwise as 0.7.1.
		}
		if (match && /^(t-)?live$/.test(match[1]) && !(this.liveOn && this.liveOn(match[1]))) {
			return null; // Live classes off: as 0.9.3.
		}
		if (match && this.isCommsKey && this.isCommsKey(match[1]) && !this.commsOn(match[1])) {
			return null; // Messages and discussions off: as 0.10.0.
		}
		if (match && !this.isCommsKey && /^(t-)?(messages|msg-\d+|discussions)$/.test(match[1])) {
			return null;
		}
		if (match && /^(badges|t-badges|t-learners)$/.test(match[1]) && !(this.isBadgeKey && this.badgesOn(match[1]))) {
			return null; // Badges off: as 0.11.0.
		}
		if (match && /^(exam|t-exams|t-exam-\d+)$/.test(match[1]) && !(this.isExamKey && this.examOn(match[1]))) {
			return null; // Examination off: as 0.12.0.
		}
		if (match && /^(t-reports|t-report-\d+)$/.test(match[1]) && !(this.isReportKey && this.reportsOn(match[1]))) {
			return null; // Progress reports off (or not a teacher of the course): as 0.13.0.
		}
		return match ? match[1] : null;
	};

	App.prototype.activity = function (key) {
		// 0.6.0: an item on version 3 reads its activity from the version 3 content.
		var list = (this.isV3Key && this.isV3Key(key) ? (this.act3Content ? this.act3Content(key) : this.activityContent).activities : (this.content && this.content.activities)) || [];
		for (var i = 0; i < list.length; i++) {
			if (list[i].key === key) {
				return { data: list[i], index: i, total: list.length };
			}
		}
		return null;
	};

	App.prototype.route = function () {
		var key = this.hashKey();
		// 0.8.0: a learner who gets the new Home goes there from an empty address or #tq-home.
		if (this.wsDashRoute && (!key || key === 'home') && this.wsDashRoute(key)) {
			return;
		}
		this.vaultFocus = null;
		if (key && /^vault-/.test(key)) {
			this.vaultFocus = key.slice(6);
			key = 'vault';
		}
		if (!key && this.cfg.workspace && this.cfg.workspace.tshell && this.teacherOn && this.teacherOn()) {
			window.location.replace('#tq-teacher'); // 0.9.0: the teacher workspace starts on its Overview.
			return;
		}
		if (!key) {
			if (this.current) {
				this.close(true);
			}
			if (this.wsMark) {
				this.wsMark(null);
			}
			return;
		}
		if (this.wsRoute && this.wsRoute(key)) {
			return; // 0.7.0: My chapter and My activities.
		}
		if (this.isLiveKey && this.isLiveKey(key)) {
			this.open(key); // 0.10.0: hashKey() already checked liveOn().
			return;
		}
		if (this.isCommsKey && this.isCommsKey(key)) {
			this.open(key); // 0.11.0: hashKey() already checked commsOn().
			return;
		}
		if (this.isBadgeKey && this.isBadgeKey(key)) {
			this.open(key); // 0.12.0: hashKey() already checked badgesOn().
			return;
		}
		if (this.isExamKey && this.isExamKey(key)) {
			this.open(key); // 0.13.0: hashKey() already checked examOn().
			return;
		}
		if (this.isReportKey && this.isReportKey(key)) {
			this.open(key); // 0.14.0: hashKey() already checked reportsOn().
			return;
		}
		var isProject = this.isProjectKey && this.isProjectKey(key);
		if (this.isTeacherKey && this.isTeacherKey(key)) {
			if (!this.teacherOn()) { // 0.5.0: only for those who may review.
				this.clearHash();
				return;
			}
			this.open(key);
			return;
		}
		if (/^(teacher|learner-\d+|t-.+)$/.test(key)) {
			this.clearHash();
			return;
		}
		if (this.loaded && key !== 'vault' && (isProject ? !this.projectKeyValid(key) : !this.activity(key))) {
			this.clearHash();
			return;
		}
		this.open(key);
	};

	App.prototype.clearHash = function () {
		if (window.history && window.history.replaceState) {
			window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
		} else {
			window.location.hash = '';
		}
	};

	App.prototype.open = function (key) {
		if (this.current && this.current !== key && this.edit[this.current] && this.edit[this.current].dirty) {
			this.save(this.current);
		}
		if (!this.screen) {
			// 0.7.0: with the learner menu beside it, the screen is a region (the menu stays usable),
			// not a modal dialog.
			this.screen = this.ws
				? el('div', { className: 'tq-work', role: 'region', 'aria-labelledby': 'tq-work-title' })
				: el('div', { className: 'tq-work', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'tq-work-title' });
			document.body.appendChild(this.screen);
			this.prevOverflow = document.documentElement.style.overflow;
			document.documentElement.style.overflow = 'hidden';
			if (!this.returnFocus) {
				this.returnFocus = this.root.querySelector('a[href="#tq-' + key + '"]');
			}
		}
		if (this.wsBeforeOpen) {
			this.wsBeforeOpen(this.current, key); // 0.8.0: "Return to my activity" in the Tool Vault.
		}
		this.current = key;
		this.render(key, 'title');
	};

	/** fromHash: the address already changed (Back button); otherwise remove the hash. */
	App.prototype.close = function (fromHash) {
		// 0.8.0: for a learner who gets the new Home, every "back to my chapter" goes to Home
		// (the open work is saved first; the screen stays when that fails).
		if (!fromHash && this.wsDashOn && this.wsDashOn()) {
			this.wsLeave(false);
			return;
		}
		var key = this.current;
		if (key && this.edit[key] && this.edit[key].dirty) {
			this.save(key);
		}
		this.closeDialog();
		this.watchSaveBar(null);
		if (this.screen) {
			this.screen.parentNode.removeChild(this.screen);
			this.screen = null;
			document.documentElement.style.overflow = this.prevOverflow;
		}
		this.current = null;
		this.refs = {};
		if (this.ws) {
			this.wsPlace(); // 0.7.0: the menu goes back to its place.
			this.wsMark(null);
		}
		var target = this.returnFocus;
		if (!target || !document.body.contains(target)) {
			target = key ? this.root.querySelector('a[href="#tq-' + key + '"]') : null;
			if (!target && key && this.isProjectKey && this.isProjectKey(key)) {
				target = this.root.querySelector('a[href="#tq-project"]');
			}
			if (!target && key && this.isTeacherKey && this.isTeacherKey(key)) {
				target = document.querySelector('a[href="#tq-teacher"]');
			}
		}
		this.returnFocus = null;
		if (!fromHash) {
			if (this.pushed && window.history.length > 1) {
				window.history.back();
			} else {
				this.clearHash();
			}
		}
		this.pushed = false;
		if (target) {
			target.focus();
		}
	};

	App.prototype.goTo = function (key) {
		window.location.replace('#tq-' + key);
	};

	App.prototype.onKey = function (event) {
		if (!this.screen) {
			return;
		}
		if (this.ws && (this.ws.drawer || this.ws.lessons)) {
			return; // 0.7.0: workspace.js handles the keys of the open drawer or course list.
		}
		if (event.key === 'Escape' || event.key === 'Esc') {
			event.preventDefault();
			if (this.dialog) {
				this.closeDialog(); // A confirmation dialog closes first.
			} else if (this.wsDashOn && this.wsDashOn() && !(this.current && this.isTeacherKey && this.isTeacherKey(this.current))) {
				return; // 0.8.0: Esc never leaves the page for a learner who gets Home.
			} else if (this.teacherLeave) {
				this.teacherLeave(); // 0.5.0: asks first when a comment was not sent.
			} else {
				this.close(false);
			}
			return;
		}
		if (event.key !== 'Tab') {
			return;
		}
		if (this.ws && !this.dialog) {
			return; // 0.7.0: no focus trap in the screen; the learner menu beside it stays reachable.
		}
		var scope = this.dialog ? this.dialog.node : this.screen;
		var nodes = Array.prototype.filter.call(scope.querySelectorAll(FOCUSABLE), visible);
		if (!nodes.length) {
			return;
		}
		var first = nodes[0];
		var last = nodes[nodes.length - 1];
		var active = document.activeElement;
		if (!scope.contains(active)) {
			event.preventDefault();
			first.focus();
		} else if (event.shiftKey && (active === first || active === scope)) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && active === last) {
			event.preventDefault();
			first.focus();
		}
	};

	App.prototype.setBusy = function (busy) {
		this.busy = busy;
		['saveBtn', 'submitBtn'].forEach(function (name) {
			var button = this.refs[name];
			if (button) {
				button.disabled = busy || button.getAttribute('data-tq-keep-disabled') === '1';
			}
		}, this);
	};

	/* ---------------- Rendering ---------------- */

	/** focus: 'title' | 'banner' | 'answer0' */
	App.prototype.render = function (key, focus) {
		if (!this.screen) {
			return;
		}
		this.closeDialog();
		this.refs = {};
		this.watchSaveBar(null);
		var inner;
		var isReport = !!(this.isReportKey && this.isReportKey(key));
		var isExam = !!(this.isExamKey && this.isExamKey(key)) || isReport;
		var isBadges = !!(this.isBadgeKey && this.isBadgeKey(key)) || isExam;
		var isComms = !!(this.isCommsKey && this.isCommsKey(key)) || isBadges;
		var isLive = !!(this.isLiveKey && this.isLiveKey(key)) || isComms;
		if (isReport) {
			inner = this.renderReports(key); // 0.14.0: needs no chapter content.
		} else if (isExam) {
			inner = this.renderExam(key); // 0.13.0: needs no chapter content.
		} else if (isBadges) {
			inner = this.renderBadges(key); // 0.12.0: needs no chapter content.
		} else if (isComms) {
			inner = this.renderComms(key); // 0.11.0: needs no chapter content.
		} else if (isLive) {
			inner = this.renderLive(key); // 0.10.0: needs no chapter content.
		} else if (!this.loaded) {
			inner = this.renderMessage(this.loadFailed ? this.t.loadFailed : this.t.loading);
		} else if (key === 'vault') {
			inner = this.ws && this.wsRenderVault ? this.wsRenderVault() : this.renderVault(); // 0.7.0
		} else if (key === 'project') {
			inner = this.renderProject();
		} else if (this.isTeacherKey && this.isTeacherKey(key)) {
			inner = this.renderTeacher(key);
		} else if (this.isStageKey && this.isStageKey(key)) {
			inner = this.renderStage(key);
		} else if (this.isV3Key && this.isV3Key(key)) {
			inner = this.renderAct3(key); // 0.6.0: the redesigned activity screen.
		} else {
			inner = this.renderActivity(key);
		}
		this.screen.textContent = '';
		// 0.3.5: an activity screen has the V1.5 header alone; the Tool Vault keeps the top bar.
		// 0.4.0: the project screens use the activity frame (V1.5 overlay) too.
		// 0.5.0: the Teacher dashboard keeps the top bar, like the Tool Vault.
		var isTeacher = !!(this.isTeacherKey && this.isTeacherKey(key)) || key === 't-live' || (isComms && /^t-/.test(key));
		// 0.6.0: the version 3 activity screen keeps the Thinking Quest top bar (V4 layout).
		var isAct3 = this.loaded && !isLive && !!(this.isV3Key && this.isV3Key(key));
		var isActivity = key !== 'vault' && key !== 'activities' && !isTeacher && !isAct3 && !isLive;
		var isProject = this.isProjectKey && this.isProjectKey(key);
		this.screen.className = 'tq-work' + (isAct3 ? ' tq-work--act3' : (isActivity ? ' tq-work--activity' : (isTeacher ? ' tq-work--teacher' : (this.loaded || isLive ? ' tq-work--vault' : '')))) + (isProject ? ' tq-work--project' : '') + (isLive ? (isComms ? ' tq-work--comms' : ' tq-work--live') : '');
		this.placeScreen();
		var bar = isActivity ? this.activityHeader(key) : this.topbar(key);
		if (bar) {
			this.screen.appendChild(bar);
		}
		this.screen.appendChild(inner);
		this.screen.scrollTop = 0;
		var target = (focus && this.refs[focus]) || this.refs.title;
		if (target) {
			target.focus();
		}
		if (this.wsAfterRender) {
			this.wsAfterRender(key); // 0.7.0: menu mark, resume step and field, place.
		}
	};

	/**
	 * 0.3.5: the screen starts below the WordPress admin bar, measured, so a theme that raises the
	 * admin bar's z-index can no longer hide our header. No admin bar: the screen starts at 0.
	 */
	App.prototype.placeScreen = function () {
		if (!this.screen) {
			return;
		}
		var adminBar = document.getElementById('wpadminbar');
		var top = 0;
		if (adminBar) {
			var rect = adminBar.getBoundingClientRect();
			top = rect.height > 0 ? Math.max(0, Math.round(rect.bottom)) : 0;
		}
		this.screen.style.setProperty('--tq-work-top', top + 'px');
	};

	/** 0.3.5: V1.5 activity header: "← Back" left, "Activity N" centre, the title right. */
	App.prototype.activityHeader = function (key) {
		var self = this;
		var t = this.t;
		var info = this.activity(key);
		var texts = info ? [fmt(t.activityN, info.index + 1), info.data.title] : ['', ''];
		if (this.isProjectKey && this.isProjectKey(key) && this.loaded) {
			texts = this.projectHeader(key); // 0.4.0: "My Final Project" / a stage name.
		}
		return el('div', { className: 'tq-work__bar' }, el('div', { className: 'tq-work__bar-inner' }, [
			el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--back', text: t.back, onclick: function () {
				self.close(false);
			} }),
			el('strong', { className: 'tq-work__bar-num', text: texts[0] || '' }),
			el('span', { className: 'tq-work__bar-title', text: texts[1] || '' })
		]));
	};

	/** 0.3.1: the same navy top bar as on the chapter home (Chapter 1 closes the screen). */
	App.prototype.topbar = function (key) {
		var b = this.cfg.topbar;
		if (!b || this.ws) {
			return null; // 0.7.0: the learner menu replaces the top bar.
		}
		var self = this;
		function lockIcon() {
			var svg = svgEl('svg', { 'class': 'tq-tab__lock', viewBox: '0 0 16 16', width: 13, height: 13, 'aria-hidden': 'true', focusable: 'false' });
			svg.appendChild(svgEl('path', { d: 'M4.75 7.25V5.5a3.25 3.25 0 0 1 6.5 0v1.75', fill: 'none', stroke: 'currentColor', 'stroke-width': '1.8', 'stroke-linecap': 'round' }));
			svg.appendChild(svgEl('rect', { x: 3, y: 7, width: 10, height: 7.5, rx: 2, fill: 'currentColor' }));
			return svg;
		}
		/* A tab that is not open yet: lock, tooltip and screen-reader text "Opening soon". */
		function soonTab(icon, label) {
			return el('li', null, el('button', { type: 'button', className: 'tq-tab tq-tab--locked', 'aria-disabled': 'true', title: b.soon }, [
				el('span', { 'aria-hidden': 'true', text: icon + ' ' }), label, lockIcon(), el('span', { className: 'tq-tab__sr', text: ', ' + b.soon })
			]));
		}
		var onTeacher = !!(this.isTeacherKey && this.isTeacherKey(key));
		var teacherTab = null;
		if (b.showTeacher && b.teacherOpen) {
			teacherTab = el('li', null, onTeacher
				? el('button', { type: 'button', className: 'tq-tab tq-tab--current', 'aria-current': 'page', onclick: function () { self.goTo('teacher'); } }, [el('span', { 'aria-hidden': 'true', text: '👩‍🏫 ' }), b.teacher])
				: el('button', { type: 'button', className: 'tq-tab', onclick: function () { self.goTo('teacher'); } }, [el('span', { 'aria-hidden': 'true', text: '👩‍🏫 ' }), b.teacher]));
		} else if (b.showTeacher) {
			teacherTab = soonTab('👩‍🏫', b.teacher);
		}
		var vaultTab = key === 'vault'
			? el('button', { type: 'button', className: 'tq-tab tq-tab--current', 'aria-current': 'page' }, [el('span', { 'aria-hidden': 'true', text: '🎒 ' }), b.vault])
			: el('button', { type: 'button', className: 'tq-tab', onclick: function () { self.goTo('vault'); } }, [el('span', { 'aria-hidden': 'true', text: '🎒 ' }), b.vault]);
		var parts = String(b.verified).split(/(%1\$s|%2\$s)/);
		var xp = el('p', { className: 'tq-topbar__xp' }, parts.map(function (part) {
			if (part === '%1$s') {
				return el('span', { 'data-tq-count': 'verified', text: String(self.countVerified()) });
			}
			return part === '%2$s' ? String(b.total) : part;
		}));
		return el('nav', { className: 'tq-topbar' + (b.showTeacher ? ' tq-topbar--teacher' : ''), 'aria-label': b.label }, [
			el('p', { className: 'tq-topbar__brand' }, [
				el('span', { className: 'tq-topbar__star', 'aria-hidden': 'true', text: '✦' }),
				el('span', { className: 'tq-topbar__brand-text' }, [' TANGNEST ', el('span', { className: 'tq-topbar__brand-accent', text: 'THINKING QUEST' })])
			]),
			el('ul', { className: 'tq-topbar__tabs' }, [
				el('li', null, el('button', { type: 'button', className: 'tq-tab', onclick: function () {
					if (self.teacherLeave) {
						self.teacherLeave();
					} else {
						self.close(false);
					}
				} }, [el('span', { 'aria-hidden': 'true', text: '🏠 ' }), b.chapter])),
				el('li', null, vaultTab),
				soonTab('📝', b.exam),
				soonTab('🏅', b.badges),
				teacherTab
			]),
			xp
		]);
	};

	App.prototype.countVerified = function () {
		var items = this.items;
		return Object.keys(items).filter(function (key) {
			return /^activity-/.test(key) && items[key].status === 'verified'; // 0.4.0: stages are counted apart.
		}).length;
	};

	App.prototype.renderMessage = function (text) {
		var self = this;
		var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title', tabindex: '-1', text: text });
		this.refs.title = title;
		return el('div', { className: 'tq-work__inner' }, [
			el('nav', { className: 'tq-work__nav' }, el('button', { type: 'button', className: 'tq-work__btn', text: this.t.activities, onclick: function () {
				self.close(false);
			} })),
			title
		]);
	};

	App.prototype.navBar = function (key, where) {
		var self = this;
		var t = this.t;
		var nav = el('nav', { className: 'tq-work__nav tq-work__nav--' + where });
		nav.appendChild(el('button', { type: 'button', className: 'tq-work__btn' + (key === 'vault' ? '' : ' tq-work__btn--sm'), text: t.activities, onclick: function () {
			self.close(false);
		} }));
		if (key === 'vault') {
			return nav;
		}
		var info = this.activity(key);
		var item = this.items[key];
		var open = this.preview || (item && (item.status === 'submitted' || item.status === 'verified'));
		var isLast = info.index === info.total - 1;
		var hintId = 'tq-work-next-hint-' + where;
		var next = el('button', {
			type: 'button',
			className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan',
			text: isLast ? t.overview : t.next,
			disabled: !open,
			'aria-describedby': open ? null : hintId,
			onclick: function () {
				if (isLast) {
					self.close(false);
				} else {
					self.goTo(self.content.activities[info.index + 1].key);
				}
			}
		});
		nav.appendChild(next);
		if (!open) {
			nav.appendChild(el('p', { className: 'tq-work__hint', id: hintId, text: t.nextLocked }));
		}
		return nav;
	};

	App.prototype.renderActivity = function (key) {
		var self = this;
		var t = this.t;
		var info = this.activity(key);
		var a = info.data;
		var item = this.items[key];
		var e = this.editFor(key);
		var locked = !this.preview && !!item && !this.isEditable(item);
		var inner = el('div', { className: 'tq-work__inner' });

		inner.appendChild(this.navBar(key, 'top'));
		if (this.preview) {
			inner.appendChild(el('p', { className: 'tq-work__preview', role: 'note', text: t.preview }));
		}

		// Header.
		var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title', tabindex: '-1' }, [
			el('span', { className: 'tq-work__icon', 'aria-hidden': 'true', text: a.icon }),
			' ',
			a.title
		]);
		this.refs.title = title;
		inner.appendChild(el('header', { className: 'tq-work__head tq-work__head--activity' }, [
			el('p', { className: 'tq-work__kicker', text: fmt(t.kicker, info.index + 1, info.total, a.type) }),
			title,
			el('p', { className: 'tq-work__goal', text: a.goal }),
			el('ol', { className: 'tq-work__steps', 'aria-label': t.steps }, (a.steps || []).map(function (step, i) {
				// The arrow between chips is decoration only (V1.5 "Predict → Code → …").
				return el('li', { className: 'tq-work__step' }, [
					i ? el('span', { className: 'tq-work__arrow', 'aria-hidden': 'true', text: '→' }) : null,
					el('span', { className: 'tq-work__chip', text: step })
				]);
			}))
		]));

		// Status banner (submitted / verified / revision) and notices.
		var banner = this.banner(key, item, e);
		if (banner) {
			inner.appendChild(banner);
		}

		// Your mission.
		var mission = this.section(t.mission, [
			el('p', { className: 'tq-work__mission', text: a.mission }),
			el('p', { className: 'tq-work__links' }, [
				this.externalLink(a.vex_link, t.officialLink, 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan'),
				this.externalLink(this.content.tool_vault && this.content.tool_vault.link ? this.content.tool_vault.link.url : '', t.launchLink, 'tq-work__btn tq-work__btn--sm')
			])
		], '🎯');
		mission.className += ' tq-work__section--mission';
		inner.appendChild(mission);

		// Learn the Idea: one bordered row per idea with a round check.
		inner.appendChild(this.section(t.learn, el('ul', { className: 'tq-work__ideas' }, (a.ideas || []).map(function (idea) {
			return el('li', { className: 'tq-work__idea' }, [
				el('span', { className: 'tq-work__check', 'aria-hidden': 'true', text: '✓' }),
				el('span', { className: 'tq-work__idea-text', text: idea })
			]);
		}))));

		// My Thinking.
		var questions = (a.questions || []).slice(0, 2).map(function (q, i) {
			var id = 'tq-q-' + key + '-' + i;
			var area = el('textarea', {
				id: id,
				className: 'tq-work__text',
				rows: '5',
				maxlength: String(MAX_TEXT),
				placeholder: t.answerHint,
				'aria-describedby': id + '-hint',
				disabled: locked
			});
			area.value = e.values.answers[i] || '';
			area.addEventListener('input', function () {
				e.values.answers[i] = area.value;
				self.onEdit(key);
			});
			self.refs['answer' + i] = area;
			return el('div', { className: 'tq-work__question' }, [
				el('p', { className: 'tq-work__tag', text: fmt(t.questionTag, q.key, q.stage) }),
				el('label', { className: 'tq-work__label tq-work__label--question', 'for': id, text: q.text }),
				el('p', { className: 'tq-work__qhint', id: id + '-hint', text: q.hint }),
				area
			]);
		});
		inner.appendChild(this.section(t.thinking, [el('p', { className: 'tq-work__note', text: t.thinkingIntro })].concat(questions)));

		// Route tool.
		inner.appendChild(this.section(t.routeTitle, [
			el('p', { className: 'tq-work__note', text: t.routeNote }),
			this.routeTool(key, locked)
		]));

		// Evidence.
		var evidenceId = 'tq-evidence-' + key;
		var evidence = el('textarea', {
			id: evidenceId,
			className: 'tq-work__text',
			rows: '6',
			maxlength: String(MAX_TEXT),
			placeholder: t.evidenceHint,
			disabled: locked
		});
		evidence.value = e.values.evidence || '';
		evidence.addEventListener('input', function () {
			e.values.evidence = evidence.value;
			self.onEdit(key);
		});
		this.refs.evidence = evidence;
		inner.appendChild(this.section(t.evidenceTitle, [
			el('label', { className: 'tq-work__label', 'for': evidenceId, text: t.evidenceLabel }),
			evidence,
			this.fileBox(key),
			el('p', { className: 'tq-work__soft', text: t.evidenceNote })
		]));

		// 0.3.6: the Activities / Next row comes first; the save bar is the last thing on screen.
		inner.appendChild(this.navBar(key, 'bottom'));
		if (!this.preview && item) {
			inner.appendChild(this.saveBar(key, locked));
		}
		return inner;
	};

	/** icon (optional): a decorative emoji before the heading text. */
	App.prototype.section = function (heading, kids, icon) {
		var h3 = el('h3', { className: 'tq-work__h3' }, [
			icon ? el('span', { className: 'tq-work__icon', 'aria-hidden': 'true', text: icon + ' ' }) : null,
			heading
		]);
		return el('section', { className: 'tq-work__section' }, [h3].concat(kids));
	};

	/** buttonClass (optional, 0.3.5): show the link as a V1.5 button with a "↗" mark. */
	/* ---------------- 0.9.0: step reviews (learner side) ---------------- */

	App.prototype.stepsOn = function () {
		return !!(this.cfg.review && this.cfg.review.steps);
	};

	/** The teacher took a decision on at least one step of this item. */
	App.prototype.stepDecided = function (item) {
		var st = item && item.steps;
		return !!st && Object.keys(st).some(function (k) {
			return !!st[k].decision;
		});
	};

	/** While the item is sent back, only the steps to improve can change. */
	App.prototype.stepClosed = function (item, step) {
		if (!item || !item.steps || item.status !== 'revision' || !step || !item.steps[step]) {
			return false;
		}
		return ['revise', 'in_progress', 'not_started'].indexOf(item.steps[step].state) < 0;
	};

	/** 0.9.0: no stage drafts while the project is locked (the server answers 423 too). */
	App.prototype.stageStepLocked = function (key) {
		return this.stepsOn() && !!(this.isStageKey && this.isStageKey(key)) && !!this.projectUnlocked && !this.projectUnlocked();
	};

	/** The step chips with the teacher's words; a reply box while the teacher waits for an answer. */
	App.prototype.stepPanel = function (item) {
		var self = this;
		var w = this.t.steps || {};
		if (!this.stepsOn() || !item || !item.steps || item.status === 'draft' || this.preview) {
			return null;
		}
		var keys = Object.keys(item.steps).filter(function (k) {
			return !!(w.chips || {})[item.steps[k].state];
		});
		if (!keys.length) {
			return null;
		}
		var box = el('section', { className: 'tq-lsteps', 'aria-label': w.learnerHead });
		box.appendChild(el('h3', { className: 'tq-lsteps__title', text: w.learnerHead }));
		var list = el('ul', { className: 'tq-lsteps__list' });
		keys.forEach(function (step) {
			var info = item.steps[step];
			var name = step === 'stage' ? '' : ((w.names || {})[step] || step);
			var li = el('li', { className: 'tq-lsteps__step tq-lsteps__step--' + info.state, 'data-tq-lstep': step });
			li.appendChild(el('div', { className: 'tq-lsteps__head' }, [
				name ? el('b', { className: 'tq-lsteps__name', text: name }) : null,
				el('span', { className: 'tq-lsteps__chip tq-lsteps__chip--' + info.state, text: w.chips[info.state] })
			]));
			if (info.question) {
				li.appendChild(el('div', { className: 'tq-lsteps__talk' }, [
					el('small', { text: w.teacherAsked }),
					el('p', { className: 'tq-lsteps__text', text: info.question })
				]));
				(info.replies || []).forEach(function (reply) {
					li.appendChild(el('div', { className: 'tq-lsteps__talk tq-lsteps__talk--me' }, [
						el('small', { text: w.youReplied + (reply.at ? ' · ' + localDate(reply.at) : '') }),
						el('p', { className: 'tq-lsteps__text', text: reply.body })
					]));
				});
				if (info.state === 'clarify' || info.state === 'replied') {
					li.appendChild(self.stepReplyBox(item, step, info));
				}
			} else if (info.comment) {
				li.appendChild(el('div', { className: 'tq-lsteps__talk' }, [
					el('small', { text: w.teacherWrote }),
					el('p', { className: 'tq-lsteps__text', text: info.comment })
				]));
			}
			list.appendChild(li);
		});
		box.appendChild(list);
		return box;
	};

	/** A random request id (the server ignores a repeated one). */
	function requestId() {
		var out = '';
		var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		var bytes = (window.crypto && window.crypto.getRandomValues) ? window.crypto.getRandomValues(new Uint8Array(24)) : null;
		for (var i = 0; i < 24; i++) {
			out += chars.charAt((bytes ? bytes[i] : Math.floor(Math.random() * 256)) % chars.length);
		}
		return 'r-' + out;
	}

	/** Reply box: plain text, kept in memory only (shared computers). */
	App.prototype.stepReplyBox = function (item, step, info) {
		var self = this;
		var w = this.t.steps || {};
		var max = (this.cfg.review && this.cfg.review.maxReply) || 2000;
		var e = this.editFor(item.key);
		e.replies = e.replies || {};
		var id = 'tq-reply-' + item.key + '-' + step;
		var area = el('textarea', { id: id, className: 'tq-work__text tq-lsteps__reply', rows: '3', maxlength: String(max) });
		area.value = e.replies[step] || '';
		area.addEventListener('input', function () {
			e.replies[step] = area.value;
		});
		var msg = el('p', { className: 'tq-lsteps__msg', role: 'status', tabindex: '-1' });
		var send = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan tq-lsteps__send', text: w.replySend });
		var rid = null;
		send.addEventListener('click', function () {
			var body = area.value.replace(/\r\n?/g, '\n').trim();
			msg.className = 'tq-lsteps__msg';
			if (!body) {
				msg.textContent = w.replyEmpty;
				msg.className = 'tq-lsteps__msg tq-lsteps__msg--error';
				area.focus();
				return;
			}
			if (body.length > max) {
				msg.textContent = fmt(w.replyTooLong, max);
				msg.className = 'tq-lsteps__msg tq-lsteps__msg--error';
				area.focus();
				return;
			}
			rid = rid || requestId();
			send.disabled = true;
			area.readOnly = true;
			msg.textContent = w.replySending;
			self.api('POST', 'items/' + item.id + '/reply', { step: step, body: body, request_id: rid }).then(function (r) {
				send.disabled = false;
				area.readOnly = false;
				if (r.status === 200 && r.json && r.json.item) {
					delete e.replies[step];
					self.setItem(r.json.item, false);
					self.stepRepaint(item.key, step, w.replySent);
					return;
				}
				if (r.status === 409) {
					if (r.json && r.json.data && r.json.data.item) {
						self.setItem(r.json.data.item, false);
					}
					msg.textContent = w.replyClosed;
				} else {
					msg.textContent = r.status === 422 ? fmt(w.replyTooLong, max) : w.replyFailed;
				}
				msg.className = 'tq-lsteps__msg tq-lsteps__msg--error';
				msg.focus();
			}, function () {
				send.disabled = false;
				area.readOnly = false;
				msg.textContent = w.replyFailed;
				msg.className = 'tq-lsteps__msg tq-lsteps__msg--error';
			});
		});
		return el('div', { className: 'tq-lsteps__form' }, [
			el('label', { className: 'tq-lsteps__label', 'for': id, text: (info.replies || []).length ? w.replyMore : w.replyLabel }),
			area,
			el('div', { className: 'tq-lsteps__actions' }, [send]),
			msg
		]);
	};

	/** Draws the step panel again after a reply, and says it was sent. */
	App.prototype.stepRepaint = function (key, step, text) {
		var old = this.screen ? this.screen.querySelector('.tq-lsteps') : null;
		var fresh = this.stepPanel(this.items[key]);
		if (old && fresh) {
			old.parentNode.replaceChild(fresh, old);
			var li = fresh.querySelector('[data-tq-lstep="' + step + '"]');
			var note = el('p', { className: 'tq-lsteps__msg tq-lsteps__msg--ok', role: 'status', tabindex: '-1', text: text });
			(li || fresh).appendChild(note);
			note.focus();
		}
	};

	App.prototype.externalLink = function (url, label, buttonClass) {
		if (!/^https:\/\//.test(String(url || ''))) {
			return null;
		}
		return el('a', { className: buttonClass || 'tq-work__link', href: url, target: '_blank', rel: 'noopener' }, [
			label,
			buttonClass ? el('span', { 'aria-hidden': 'true', text: ' ↗' }) : null,
			el('span', { className: 'tq-work__sr', text: ' ' + this.t.newTab })
		]);
	};

	App.prototype.banner = function (key, item, e) {
		var self = this;
		var t = this.t;
		var parts = [];
		if (e.notice === 'lockedElsewhere') {
			parts.push(el('p', { className: 'tq-work__notice', role: 'status', text: t.lockedElsewhere }));
		}
		var decided = this.stepDecided(item); // 0.9.0: step reviews replace the item-level box.
		if (item && item.status === 'submitted') {
			var heading = el('h3', { className: 'tq-work__banner-title', tabindex: '-1', text: t.submittedTitle });
			this.refs.banner = heading;
			var edit = decided ? null : el('button', { type: 'button', className: 'tq-work__btn', text: t.edit });
			if (edit) {
				edit.addEventListener('click', function () {
					self.confirmEdit(key, edit);
				});
			}
			parts.push(el('div', { className: 'tq-work__banner tq-work__banner--submitted', role: 'status' }, [
				el('span', { className: 'tq-work__banner-icon', 'aria-hidden': 'true', text: '✅' }),
				heading,
				el('p', { text: t.submittedText }),
				edit
			]));
		} else if (item && (item.status === 'verified' || item.status === 'revision') && !decided) {
			// 0.5.0: the V1.5 feedback box with the teacher's latest comment.
			parts.push(this.feedbackBox(item, 'tq-work__banner tq-work__banner--' + item.status, 'tq-work__banner-title'));
		}
		var stepBox = this.stepPanel(item);
		if (stepBox) {
			parts.push(stepBox);
		}
		var earlier = this.earlierComments(item);
		if (earlier) {
			parts.push(earlier);
		}
		if (e.unsaved) {
			var boxId = 'tq-unsaved-' + key;
			var box = el('textarea', { id: boxId, className: 'tq-work__text tq-work__text--readonly', rows: '6', readonly: true });
			box.value = this.unsavedText(key, e.unsaved);
			parts.push(el('div', { className: 'tq-work__unsaved' }, [el('label', { className: 'tq-work__label', 'for': boxId, text: t.unsavedBox }), box]));
		}
		return parts.length ? el('div', { className: 'tq-work__banners' }, parts) : null;
	};

	/**
	 * 0.5.0: V1.5 feedback box. Verified: "Your teacher reviewed your work!"; revision: "Your
	 * teacher has a suggestion". Then the teacher's latest comment (as text, line breaks kept), or,
	 * without a comment, the plain status sentence.
	 */
	App.prototype.feedbackBox = function (item, boxClass, titleClass) {
		var t = this.t;
		var revision = item.status === 'revision';
		var latest = this.latestReview(item);
		var title = el('h3', { className: titleClass, tabindex: '-1', text: revision ? t.suggestionTitle : t.reviewedTitle });
		this.refs.banner = title;
		var comment = latest && latest.comment ? latest.comment : '';
		var activity = /^activity-/.test(item.key);
		var fallback = activity ? (revision ? t.revisionTitle : t.verifiedTitle) : (revision ? t.stageRevision : t.stageVerified);
		return el('div', { className: boxClass + ' tq-feedback', role: 'status' }, [
			title,
			el('p', { className: 'tq-feedback__comment' + (comment ? '' : ' tq-feedback__comment--none'), text: comment || fallback }),
			revision ? el('p', { className: 'tq-feedback__note', text: t.reviseNote }) : null
		]);
	};

	/** The newest review that set the item's current status (null when there is none). */
	App.prototype.latestReview = function (item) {
		var list = (item && Array.isArray(item.reviews)) ? item.reviews : [];
		return list.length ? list[list.length - 1] : null;
	};

	/**
	 * 0.5.0: older teacher comments under the feedback box (all of them while the work is
	 * submitted again and waiting). Null when there are none.
	 */
	App.prototype.earlierComments = function (item) {
		var t = this.t;
		var list = (item && Array.isArray(item.reviews)) ? item.reviews.slice() : [];
		if (this.stepDecided(item)) {
			// 0.9.0: step comments are in the step panel; here only the item-level ones.
			list = list.filter(function (r) {
				return !r.step;
			});
		} else if (item && (item.status === 'verified' || item.status === 'revision')) {
			list.pop(); // The latest is in the box.
		}
		list = list.filter(function (r) {
			return r.comment;
		});
		if (!list.length) {
			return null;
		}
		var names = t.decisionNames || {};
		return el('details', { className: 'tq-feedback__earlier' }, [
			el('summary', { text: t.earlierComments + ' (' + list.length + ')' }),
			el('ol', { className: 'tq-feedback__list' }, list.reverse().map(function (r) {
				return el('li', { className: 'tq-feedback__item' }, [
					el('small', { text: (names[r.decision] || '') + (r.created_at ? ' · ' + localDate(r.created_at) : '') }),
					el('p', { text: r.comment })
				]);
			}))
		]);
	};

	App.prototype.unsavedText = function (key, values) {
		if (this.isV3Key && this.isV3Key(key)) {
			return this.act3UnsavedText(key, values); // 0.6.0
		}
		var a = this.activity(key).data;
		var t = this.t;
		var lines = [];
		(a.questions || []).slice(0, 2).forEach(function (q, i) {
			lines.push(fmt(t.question, q.key, q.stage) + '\n' + (values.answers[i] || ''));
		});
		lines.push(t.evidenceLabel + '\n' + (values.evidence || ''));
		if (values.route && values.route.length) {
			lines.push(t.routeTitle + '\n' + values.route.map(this.blockText, this).join('\n'));
		}
		return lines.join('\n\n');
	};

	App.prototype.saveBar = function (key, locked) {
		var self = this;
		var t = this.t;
		var status = el('p', { className: 'tq-work__status', role: 'status', 'aria-live': 'polite' });
		var message = el('p', { className: 'tq-work__message', 'aria-live': 'polite' });
		var retry = el('button', { type: 'button', className: 'tq-work__btn', text: t.tryAgain, hidden: true, onclick: function () {
			self.tryAgain(key);
		} });
		this.refs.status = status;
		this.refs.message = message;
		this.refs.retry = retry;
		// 0.3.5: V1.5 status pill (Draft / Awaiting teacher …) beside our live "Saved at" text.
		var pill = el('span', { className: 'tq-work__pill' });
		this.refs.pill = pill;
		var bar = el('div', { className: 'tq-work__savebar' }, [el('div', { className: 'tq-work__savestate' }, [pill, status]), message]);
		var actions = el('div', { className: 'tq-work__actions' }, [retry]);
		if (!locked) {
			this.refs.saveBtn = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--secondary', text: t.saveDraft, disabled: !!this.busy, onclick: function () {
				var e = self.editFor(key);
				e.dirty = true;
				e.version++;
				self.save(key);
			} });
			this.refs.submitBtn = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--cyan', text: t.submit, disabled: !!this.busy, onclick: function () {
				self.submit(key);
			} });
			actions.appendChild(this.refs.saveBtn);
			actions.appendChild(this.refs.submitBtn);
		}
		bar.appendChild(actions);
		this.watchSaveBar(bar);
		setTimeout(function () {
			self.paintState(key);
		}, 0);
		return bar;
	};

	/**
	 * 0.3.6: the screen's scroll padding follows the save bar's height, so the browser never
	 * scrolls a box the learner is typing in behind the sticky bar. bar null = stop.
	 */
	App.prototype.watchSaveBar = function (bar) {
		if (this.saveObserver) {
			this.saveObserver.disconnect();
			this.saveObserver = null;
		}
		var screen = this.screen;
		if (!screen) {
			return;
		}
		var set = function () {
			screen.style.setProperty('--tq-savebar-h', (bar ? bar.offsetHeight : 0) + 'px');
		};
		if (bar && window.ResizeObserver) {
			this.saveObserver = new window.ResizeObserver(set);
			this.saveObserver.observe(bar);
		}
		setTimeout(set, 0);
	};

	/* ---------------- Evidence file (0.3.6) ---------------- */

	/**
	 * The V1.5 "📎 Evidence" box; null before migration 8 (the note is shown alone).
	 * opts (0.4.0, stage 6): { head, intro, accept, icon } in place of the evidence texts.
	 */
	App.prototype.fileBox = function (key, opts) {
		var self = this;
		var t = this.t;
		var files = this.cfg.files || {};
		if (!files.ready) {
			return null;
		}
		opts = opts || {};
		var id = 'tq-file-' + key;
		var input = el('input', { type: 'file', id: id, className: 'tq-work__file', accept: opts.accept || files.accept || '', 'aria-describedby': id + '-help', disabled: true });
		input.addEventListener('change', function () {
			var file = input.files && input.files[0];
			input.value = '';
			if (file) {
				self.uploadFile(key, file);
			}
		});
		this.refs.fileInput = input;
		this.refs.fileState = el('div', { className: 'tq-work__filestate', role: 'status', 'aria-live': 'polite' });
		this.refs.fileMsg = el('p', { className: 'tq-work__message tq-work__filemsg', 'aria-live': 'polite' });
		var box = el('div', { className: 'tq-work__filebox' }, [
			el('p', { className: 'tq-work__filehead' }, [opts.icon === '' ? null : el('span', { 'aria-hidden': 'true', text: '📎 ' }), opts.head || t.fileHead]),
			el('p', { className: 'tq-work__note', id: id + '-help', text: opts.intro || t.fileIntro }),
			this.preview ? el('p', { className: 'tq-work__preview tq-work__preview--file', role: 'note', text: t.preview }) : null,
			el('label', { className: 'tq-work__sr', 'for': id, text: t.fileLabel }),
			input,
			this.refs.fileState,
			this.refs.fileMsg
		]);
		this.paintFile(key);
		return box;
	};

	/** Shows the saved file (name, Remove) or "No file selected yet". */
	App.prototype.paintFile = function (key) {
		var refs = this.refs;
		if (this.current !== key || !refs.fileState) {
			return;
		}
		var self = this;
		var t = this.t;
		var e = this.editFor(key);
		var item = this.items[key];
		var file = item && item.file;
		var editable = this.canSave(key);
		refs.fileInput.disabled = !editable || !!e.fileBusy;
		refs.fileState.textContent = '';
		if (e.fileBusy) {
			refs.fileState.appendChild(el('span', { className: 'tq-work__filenote', text: e.fileBusy === 'remove' ? t.fileRemoving : t.fileUploading }));
		} else if (file) {
			refs.fileState.appendChild(el('button', { type: 'button', className: 'tq-work__filename', 'aria-label': fmt(t.fileOpenLabel, file.name), onclick: function () {
				self.openFile(key, file);
			} }, [
				el('span', { 'aria-hidden': 'true', text: file.type === 'image' ? '🖼️ ' : '🤖 ' }),
				el('span', { className: 'tq-work__filetext', text: file.name }),
				el('span', { className: 'tq-work__filesize', text: ' · ' + sizeText(file.size) })
			]));
			if (editable) {
				refs.fileState.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: t.fileRemove, 'aria-label': fmt(t.fileRemoveLabel, file.name), onclick: function () {
					self.removeFile(key);
				} }));
			}
		} else {
			refs.fileState.appendChild(el('span', { className: 'tq-work__filenote', text: t.fileNone }));
		}
		refs.fileMsg.textContent = e.fileMsg || '';
	};

	/**
	 * Browser-side check (the server checks again): accepted name and size.
	 * kinds (0.4.0): ['project'] for stage 6; default projects and screenshots.
	 */
	function fileProblem(file, max, kinds) {
		var name = String(file.name || '').toLowerCase().replace(/\.(vrblocks|vrpython)\.txt$/, '.$1');
		kinds = kinds || ['project', 'image'];
		var project = kinds.indexOf('project') >= 0 && /\.(vrblocks|vrpython)$/.test(name);
		var image = kinds.indexOf('image') >= 0 && /\.(png|jpe?g|webp)$/.test(name);
		if (!project && !image) {
			return 'type';
		}
		if (!file.size) {
			return 'empty';
		}
		return file.size > max ? 'size' : '';
	}

	function sizeText(bytes) {
		return bytes >= 1048576 ? (Math.round(bytes / 104857.6) / 10) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
	}

	/** multipart request with the REST nonce (FormData sets its own Content-Type). */
	App.prototype.sendForm = function (path, form) {
		return fetch(this.cfg.restUrl + path, {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: { 'Accept': 'application/json', 'X-WP-Nonce': this.nonce },
			body: form
		}).then(function (response) {
			return response.json().catch(function () {
				return null;
			}).then(function (json) {
				return { status: response.status, json: json };
			});
		});
	};

	App.prototype.uploadFile = function (key, file) {
		var self = this;
		var t = this.t;
		var e = this.editFor(key);
		var max = (this.cfg.files && this.cfg.files.maxBytes) || 5242880;
		if (!this.canSave(key) || e.fileBusy) {
			return;
		}
		var finalFile = this.isStageKey && this.isStageKey(key) && this.stageSpec(key).file === 'final';
		var problem = fileProblem(file, max, finalFile ? ['project'] : null);
		var typeText = finalFile ? (t.project || {}).finalType : t.fileType;
		e.fileMsg = problem === 'type' ? typeText : (problem === 'size' ? fmt(t.fileTooBig, sizeText(max)) : (problem === 'empty' ? t.fileEmpty : ''));
		if (!problem && this.authProblem) {
			e.fileMsg = this.authProblem === 'other' ? t.otherUser : t.signIn; // Never send it to another account.
		}
		if (e.fileMsg) {
			this.paintFile(key);
			return;
		}
		e.fileBusy = 'upload';
		this.paintFile(key);
		this.enqueue(function () {
			var item = self.items[key];
			var form = new FormData();
			form.append('lock_version', String(item.lock_version));
			form.append('file', file, file.name);
			return self.sendForm('items/' + item.id + '/file', form).then(function (r) {
				self.afterFile(key, r);
			}, function () {
				e.fileMsg = t.fileOffline;
			});
		}).then(function () {
			e.fileBusy = false;
			self.paintFile(key);
		});
	};

	App.prototype.removeFile = function (key) {
		var self = this;
		var e = this.editFor(key);
		if (!this.canSave(key) || e.fileBusy) {
			return;
		}
		e.fileBusy = 'remove';
		e.fileMsg = '';
		this.paintFile(key);
		this.enqueue(function () {
			var item = self.items[key];
			return self.api('DELETE', 'items/' + item.id + '/file?lock_version=' + encodeURIComponent(item.lock_version)).then(function (r) {
				self.afterFile(key, r);
			}, function () {
				e.fileMsg = self.t.fileOffline;
			});
		}).then(function () {
			e.fileBusy = false;
			self.paintFile(key);
			if (self.refs.fileInput && !self.refs.fileInput.disabled) {
				self.refs.fileInput.focus();
			}
		});
	};

	/** Answer to an upload or remove. The text being typed is never replaced. */
	App.prototype.afterFile = function (key, r) {
		var t = this.t;
		var e = this.editFor(key);
		var code = r.json && r.json.code;
		var data = r.json && r.json.data;
		if (r.status === 200 && r.json && r.json.item) {
			this.setItem(r.json.item, false);
			e.fileMsg = '';
			this.paintState(key);
			this.updateHome();
			return;
		}
		if (r.status === 401 || (r.status === 403 && code === 'rest_cookie_invalid_nonce')) {
			e.fileMsg = t.signIn;
			this.checkSession(key, false);
			return;
		}
		if (r.status === 404) {
			e.gone = true;
			this.setState(key, 'gone');
			return;
		}
		if (r.status === 409 && code === 'tq_locked' && data && data.item) {
			this.lockedElsewhere(key, data.item);
			return;
		}
		if (r.status === 409 && data && data.item) {
			e.fileMsg = t.fileConflict;
			e.conflict = data.item;
			this.setState(key, 'conflict');
			this.openConflict(key);
			return;
		}
		var typeText = r.json && r.json.message && r.status === 415 ? r.json.message : t.fileType;
		e.fileMsg = r.status === 413 ? fmt(t.fileTooBig, sizeText((this.cfg.files && this.cfg.files.maxBytes) || 5242880)) : (r.status === 415 ? typeText : (r.status === 422 ? t.fileEmpty : t.fileFailed));
	};

	/** Downloads the file with the REST nonce; it is kept in memory only, never stored. */
	App.prototype.openFile = function (key, file) {
		var self = this;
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
			self.editFor(key).fileMsg = self.t.fileOpenFailed;
			self.paintFile(key);
		});
	};

	App.prototype.setState = function (key, state) {
		this.editFor(key).state = state;
		this.paintState(key);
	};

	/** Writes the save label. "Saved" only after the server confirmed. */
	App.prototype.paintState = function (key) {
		if (this.current !== key || !this.refs.status) {
			return;
		}
		var t = this.t;
		var e = this.editFor(key);
		var item = this.items[key];
		var label = '';
		var message = '';
		var retry = false;
		switch (e.state) {
			case 'saving':
				label = t.saving;
				break;
			case 'sending':
				label = (t.act3 || {}).sending || t.saving; // 0.15.0
				break;
			case 'sendFailed':
				label = t.notSaved;
				message = (t.act3 || {}).sendFailed || t.offline; // 0.15.0
				retry = true;
				break;
			case 'saved':
				label = item && item.saved_at ? fmt(t.savedAt, localTime(item.saved_at)) : '';
				break;
			case 'unsaved':
				label = t.unsaved;
				break;
			case 'offline':
				label = t.notSaved;
				message = t.offline;
				retry = true;
				break;
			case 'signin':
				label = t.notSaved;
				message = t.signIn;
				retry = true;
				break;
			case 'other':
				label = t.notSaved;
				message = t.otherUser;
				retry = true;
				break;
			case 'conflict':
				label = t.notSaved;
				message = t.conflictTitle;
				retry = true;
				break;
			case 'gone':
				label = t.notSaved;
				message = t.gone;
				break;
			case 'invalid':
				label = t.notSaved;
				message = t.invalid;
				retry = true;
				break;
			case 'stageNeed':
				message = e.stageMsg || '';
				label = e.dirty ? t.unsaved : (item && item.saved_at ? fmt(t.savedAt, localTime(item.saved_at)) : '');
				break;
			case 'needAnswers':
				message = e.needMsg || t.needAnswers; // 0.6.0: the version 3 screen names the missing step.
				label = e.dirty ? t.unsaved : (item && item.saved_at ? fmt(t.savedAt, localTime(item.saved_at)) : '');
				break;
			default:
				label = item && item.saved_at && !e.dirty ? fmt(t.savedAt, localTime(item.saved_at)) : '';
		}
		this.refs.status.textContent = label;
		if (this.refs.pill) {
			// Display only: the item's status as on the chapter home (saved text = Draft).
			var pillState = !item ? 'not_started' : (item.status !== 'draft' ? item.status : (item.saved_at ? 'draft' : 'not_started'));
			if (pillState === 'not_started' && this.isStageKey && this.isStageKey(key)) {
				pillState = 'draft'; // 0.4.0: V1.5 shows "Draft" on a new project stage.
			}
			var states = t.states || {};
			this.refs.pill.textContent = states[pillState] || '';
			this.refs.pill.className = 'tq-work__pill tq-work__pill--' + pillState;
		}
		this.refs.message.textContent = message;
		this.refs.message.className = 'tq-work__message' + (message ? ' tq-work__message--on' : '');
		this.refs.retry.hidden = !retry;
	};

	/* ---------------- Route tool ---------------- */

	App.prototype.blockText = function (block) {
		var t = this.t;
		if (block.type === 'turn') {
			return t.turnFor + ' ' + t[block.dir] + ' ' + block.value + '°';
		}
		return t.driveFor + ' ' + t[block.dir] + ' ' + block.value + ' ' + t.mm;
	};

	App.prototype.routeTool = function (key, locked) {
		var self = this;
		var t = this.t;
		var M = window.TQRouteMath;
		var e = this.editFor(key);
		var base = 'tq-route-' + key;

		var typeSel = el('select', { id: base + '-type', className: 'tq-work__select', disabled: locked }, [
			el('option', { value: 'drive', text: t.driveFor }),
			el('option', { value: 'turn', text: t.turnFor })
		]);
		var dirSel = el('select', { id: base + '-dir', className: 'tq-work__select', disabled: locked });
		var amount = el('input', { id: base + '-amount', className: 'tq-work__input', type: 'number', inputmode: 'numeric', step: '1', disabled: locked });
		var unit = el('span', { className: 'tq-work__unit', 'aria-hidden': 'true' });
		var add = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan', text: t.addBlock, disabled: locked });
		var msg = el('p', { className: 'tq-work__message', 'aria-live': 'polite', id: base + '-msg' });
		var list = el('ol', { className: 'tq-route__list', 'aria-label': t.routeList });
		var run = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: t.runRoute });
		var clear = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: t.clear, disabled: locked });
		var drawing = el('div', { className: 'tq-route__drawing' });
		var result = el('p', { className: 'tq-route__result', role: 'status', 'aria-live': 'polite' });

		function fillDirections() {
			var type = typeSel.value;
			var rule = M.LIMITS[type];
			dirSel.textContent = '';
			rule.dirs.forEach(function (dir) {
				dirSel.appendChild(el('option', { value: dir, text: t[dir] }));
			});
			amount.min = String(rule.min);
			amount.max = String(rule.max);
			amount.value = type === 'drive' ? '200' : '90';
			amount.setAttribute('aria-label', t.amount + ' (' + (type === 'drive' ? t.mm : t.degrees) + ')');
			unit.textContent = type === 'drive' ? t.mm : '°';
		}

		function paintList() {
			list.textContent = '';
			list.appendChild(el('li', { className: 'tq-route__block tq-route__block--start', text: t.whenStarted }));
			e.values.route.forEach(function (block, i) {
				var text = self.blockText(block);
				var remove = el('button', { type: 'button', className: 'tq-route__remove', 'aria-label': fmt(t.removeBlock, text), text: '×', disabled: locked });
				remove.addEventListener('click', function () {
					e.values.route.splice(i, 1);
					changed();
					var buttons = list.querySelectorAll('.tq-route__remove');
					(buttons[Math.min(i, buttons.length - 1)] || add).focus();
				});
				list.appendChild(el('li', { className: 'tq-route__block tq-route__block--' + block.type }, [el('span', { text: text }), remove]));
			});
			add.disabled = locked || e.values.route.length >= M.LIMITS.blocks;
			if (!locked && e.values.route.length >= M.LIMITS.blocks) {
				msg.textContent = t.routeFull;
			}
		}

		function changed() {
			msg.textContent = '';
			paintList();
			self.onEdit(key);
		}

		typeSel.addEventListener('change', fillDirections);
		add.addEventListener('click', function () {
			var rule = M.LIMITS[typeSel.value];
			var value = Number(amount.value);
			var block = { type: typeSel.value, dir: dirSel.value, value: value };
			if (!M.isValidBlock(block)) {
				msg.textContent = fmt(t.amountRange, rule.min, rule.max);
				amount.focus();
				return;
			}
			if (e.values.route.length >= M.LIMITS.blocks) {
				msg.textContent = t.routeFull;
				return;
			}
			e.values.route.push(block);
			changed();
		});
		run.addEventListener('click', function () {
			e.routeResult = M.run(e.values.route);
			self.drawRoute(drawing, result, e.routeResult);
		});
		clear.addEventListener('click', function () {
			e.values.route = [];
			e.routeResult = null;
			self.drawRoute(drawing, result, null);
			changed();
		});

		fillDirections();
		paintList();
		// 0.3.5: the map shows from the start (V1.5); the last run is drawn when there is one.
		this.drawRoute(drawing, result, e.routeResult || null);

		// Labels stay for screen readers but are hidden on screen, as in V1.5's single control row.
		return el('div', { className: 'tq-route' }, [
			el('div', { className: 'tq-route__map' }, [drawing, result]),
			el('div', { className: 'tq-route__build' }, [
				el('h4', { className: 'tq-route__h4', text: t.buildRoute }),
				el('div', { className: 'tq-route__controls' }, [
					el('label', { className: 'tq-work__field', 'for': base + '-type' }, [el('span', { className: 'tq-work__sr', text: t.blockType }), typeSel]),
					el('label', { className: 'tq-work__field', 'for': base + '-dir' }, [el('span', { className: 'tq-work__sr', text: t.direction }), dirSel]),
					el('label', { className: 'tq-work__field', 'for': base + '-amount' }, [el('span', { className: 'tq-work__sr', text: t.amount }), el('span', { className: 'tq-work__amount' }, [amount, unit])])
				]),
				el('div', { className: 'tq-route__buttons' }, [add, run, clear]),
				msg,
				list,
				el('p', { className: 'tq-work__note tq-route__foot', text: t.routeFoot })
			])
		]);
	};

	App.prototype.routeSentence = function (res) {
		var t = this.t;
		var d = window.TQRouteMath.describe(res);
		return fmt(
			t.result,
			fmt(d.ew === 'west' ? t.west : t.east, d.ewValue),
			fmt(d.ns === 'south' ? t.southOf : t.northOf, d.nsValue),
			d.heading,
			d.blocks
		);
	};

	/**
	 * 0.3.5, V1.5 look: a square map centred on the start, grid every 200 mm, axes through the
	 * start, "N ↑", "Start (0,0)", turquoise path, navy arrow. res null = the empty start map.
	 * The map always shows at least ±600 mm and grows to fit the route.
	 */
	App.prototype.drawRoute = function (host, resultNode, res) {
		var t = this.t;
		var empty = !res;
		if (empty) {
			res = { points: [{ x: 0, y: 0 }], heading: 0 };
		}
		var far = 600;
		res.points.forEach(function (p) {
			far = Math.max(far, Math.abs(p.x), Math.abs(p.y));
		});
		var half = (far + 140) * 240 / 215; // V1.5: the route's reach uses 215 of 240 half-width px.
		var s = half / 240; // Map units per pixel of a 480 px map, for strokes and text.
		var sentence = empty ? t.startLine : this.routeSentence(res);
		var svg = svgEl('svg', { viewBox: [-half, -half, 2 * half, 2 * half].join(' '), role: 'img', 'aria-label': t.routeDrawing + '. ' + sentence, preserveAspectRatio: 'xMidYMid meet', 'class': 'tq-route__svg' });
		svg.appendChild(svgEl('rect', { x: -half, y: -half, width: 2 * half, height: 2 * half, fill: '#ffffff' }));
		var grid = svgEl('g', { stroke: '#e0edf0', 'stroke-width': s });
		for (var g = 200; g < half; g += 200) {
			[g, -g].forEach(function (v) {
				grid.appendChild(svgEl('line', { x1: v, y1: -half, x2: v, y2: half }));
				grid.appendChild(svgEl('line', { x1: -half, y1: v, x2: half, y2: v }));
			});
		}
		svg.appendChild(grid);
		var axes = svgEl('g', { stroke: '#8eaeb6', 'stroke-width': 2 * s });
		axes.appendChild(svgEl('line', { x1: 0, y1: -half, x2: 0, y2: half }));
		axes.appendChild(svgEl('line', { x1: -half, y1: 0, x2: half, y2: 0 }));
		svg.appendChild(axes);
		if (res.points.length > 1) {
			var d = res.points.map(function (p, i) {
				return (i ? 'L' : 'M') + p.x + ' ' + (-p.y);
			}).join(' ');
			svg.appendChild(svgEl('path', { d: d, fill: 'none', stroke: '#03aeb8', 'stroke-width': 5 * s, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
		}
		var end = res.points[res.points.length - 1];
		svg.appendChild(svgEl('polygon', {
			points: [[0, -19 * s], [15 * s, 15 * s], [-15 * s, 15 * s]].map(function (p) {
				return p.join(',');
			}).join(' '),
			fill: '#132241',
			transform: 'translate(' + end.x + ' ' + (-end.y) + ') rotate(' + res.heading + ')'
		}));
		var text = function (value, tx, ty) {
			var node = svgEl('text', { x: tx, y: ty, 'font-size': 13 * s, fill: '#17364a', 'font-weight': 700 });
			node.textContent = value;
			return node;
		};
		svg.appendChild(text(t.north, -half + 12 * s, -half + 23 * s));
		svg.appendChild(text(t.start, 6 * s, 18 * s));
		host.textContent = '';
		host.appendChild(svg);
		resultNode.textContent = sentence;
	};

	/* ---------------- Tool Vault ---------------- */

	/**
	 * 0.3.7: an exact copy of the V1.5 Tool Vault: eyebrow and title without a card, then one white
	 * card with the intro, the 3 tools side by side and the turquoise VEXcode VR button.
	 */
	App.prototype.renderVault = function () {
		var t = this.t;
		var v = this.content.tool_vault || {};
		var bar = this.cfg.topbar || {};
		var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-vault__title', tabindex: '-1', text: v.title || '' });
		this.refs.title = title;
		var head = el('div', { className: 'tq-vault__head' }, el('div', null, [
			el('span', { className: 'tq-vault__eyebrow', text: bar.chapter ? fmt(t.vaultEyebrow, bar.chapter) : (v.title || '') }),
			title
		]));
		var tools = el('ul', { className: 'tq-vault' }, (v.tools || []).map(function (tool) {
			return el('li', { className: 'tq-vault__tool' }, [
				el('div', { className: 'tq-vault__icon', 'aria-hidden': 'true', text: tool.icon }),
				el('h3', { className: 'tq-vault__name', text: tool.name }),
				el('p', { className: 'tq-vault__what', text: tool.what }),
				el('div', { className: 'tq-vault__example' }, [
					el('b', { text: t.toolTry }), ' ' + (tool.try_it || ''),
					el('br'),
					el('b', { text: t.toolWhy }), ' ' + (tool.why || '')
				])
			]);
		}));
		var link = v.link ? this.externalLink(v.link.url, v.link.label, 'tq-work__btn tq-vault__btn') : null;
		var panel = el('div', { className: 'tq-vault__panel' }, [
			el('p', { className: 'tq-vault__intro', text: v.intro || '' }),
			tools,
			link ? el('div', { className: 'tq-vault__actions' }, link) : null
		]);
		return el('div', { className: 'tq-work__inner tq-vault__inner' }, [head, panel]);
	};

	/* ---------------- Chapter home ---------------- */

	App.prototype.updateHome = function () {
		var self = this;
		var states = this.t.states || {};
		var submitted = 0;
		var verified = 0;
		Object.keys(this.items).forEach(function (key) {
			var item = self.items[key];
			var state = item.state;
			if (item.status !== 'draft') {
				state = item.status;
			} else if (item.saved_at) {
				state = 'draft';
			}
			var isActivity = /^activity-/.test(key); // 0.4.0: stages are counted apart.
			if (isActivity && (item.status === 'submitted' || item.status === 'verified')) {
				submitted++;
			}
			if (isActivity && item.status === 'verified') {
				verified++;
			}
			var label = self.root.querySelector('[data-tq-status="' + key + '"]');
			if (label && states[state]) {
				label.textContent = states[state];
				label.className = 'tq-status tq-status--' + state;
			}
		});
		if (this.act3UpdateHome) {
			this.act3UpdateHome(); // 0.6.0: lock lines on the chapter home.
			this.act3PaintSide();
		}
		if (this.wsUpdateHome) {
			this.wsUpdateHome(); // 0.7.1: My chapter pills, count and bar.
		}
		var s = this.root.querySelector('[data-tq-count="submitted"]');
		if (s) {
			s.textContent = String(submitted);
		}
		var stages = this.root.querySelector('[data-tq-count="stages"]');
		if (stages && this.stageVerifiedCount) {
			stages.textContent = String(this.stageVerifiedCount());
		}
		// Top bar and progress box on the home, the top bar on an open screen, and the mapped
		// lesson's bar, which lives in <body> since 0.3.4.
		[this.root, this.screen, document.querySelector('[data-tq-lessonbar]')].forEach(function (scope) {
			if (!scope) {
				return;
			}
			Array.prototype.forEach.call(scope.querySelectorAll('[data-tq-count="verified"]'), function (node) {
				node.textContent = String(verified);
			});
		});
	};

	/* ---------------- Mapped-lesson bar (0.3.3, moved to <body> in 0.3.4) ---------------- */

	/*
	 * On the mapped lesson our bar replaces Tutor's top bar. 0.3.4: the bar is moved out of the
	 * panel into a full-width holder near the top of <body>. A theme rule (transform, filter,
	 * contain, will-change...) on any wrapper around the panel makes position: fixed relative to
	 * that wrapper instead of the window; at <body> level that cannot happen. The holder has the
	 * class tq-chapter so the bar's scoped styles and container queries keep working. Before
	 * this runs (or without JavaScript) the bar stays in the panel, in the page flow.
	 * Its real height goes into --tq-bar-h on <body>, which chapter.css uses for the content
	 * offset, scroll-margin and the top of Tutor's course sidebar. The course-menu button
	 * fires Tutor's own "toggle-sidebar" window event; the click must not bubble, or Tutor's
	 * click-outside handler closes the sidebar again (Tutor uses @click.stop).
	 */
	function lessonBar() {
		var bar = document.querySelector('.tq-chapter [data-tq-lesson-bar]');
		if (!bar || bar.getAttribute('data-tq-bar-ready') === '1' || !document.body) {
			return;
		}
		bar.setAttribute('data-tq-bar-ready', '1');
		var holder = document.createElement('div');
		holder.className = 'tq-chapter tq-lessonbar';
		holder.setAttribute('data-tq-lessonbar', '');
		// Tutor's theme-header mode: under the theme header, else first in <body>.
		var page = document.querySelector('.tutor-has-site-shell') ? document.querySelector('.tutor-learning-page') : null;
		if (page && page.parentNode) {
			page.parentNode.insertBefore(holder, page);
		} else {
			document.body.insertBefore(holder, document.body.firstChild);
		}
		holder.appendChild(bar);
		document.body.classList.add('tq-lessonbar-on');
		var measure = function () {
			var height = Math.ceil(bar.getBoundingClientRect().height);
			if (height > 0) {
				document.body.style.setProperty('--tq-bar-h', height + 'px');
			}
		};
		measure();
		if (window.ResizeObserver) {
			new window.ResizeObserver(measure).observe(bar);
		} else {
			window.addEventListener('resize', measure);
		}
		var menu = bar.querySelector('[data-tq-course-menu]');
		if (menu && typeof window.CustomEvent === 'function') {
			menu.addEventListener('click', function (event) {
				event.stopPropagation();
				window.dispatchEvent(new window.CustomEvent('toggle-sidebar'));
			});
		}
	}

	/* ---------------- Final Project (0.4.0, project.js) ---------------- */

	if (window.TQProject && typeof window.TQProject.install === 'function') {
		window.TQProject.install(App, {
			el: el,
			fmt: fmt,
			svgEl: svgEl,
			clone: clone,
			isBlank: isBlank,
			sizeText: sizeText,
			fileProblem: fileProblem
		});
	}

	/* ---------------- Redesigned activities (0.6.0, activity3.js) ---------------- */

	if (window.TQActivity3 && typeof window.TQActivity3.install === 'function') {
		window.TQActivity3.install(App, {
			el: el,
			fmt: fmt,
			svgEl: svgEl,
			clone: clone,
			isBlank: isBlank
		});
	}

	/* ---------------- Teacher dashboard (0.5.0, teacher/review.js) ---------------- */

	if (window.TQReview && typeof window.TQReview.install === 'function') {
		window.TQReview.install(App, {
			el: el,
			fmt: fmt,
			svgEl: svgEl,
			clone: clone,
			isBlank: isBlank,
			localDate: localDate,
			sizeText: sizeText,
			visible: visible,
			focusable: FOCUSABLE
		});
	}

	/* ---------------- Live classes (0.10.0, learner/live.js) ---------------- */

	if (window.TQLive && typeof window.TQLive.install === 'function') {
		window.TQLive.install(App, {
			el: el,
			fmt: fmt,
			svgEl: svgEl,
			visible: visible
		});
	}

	/* ---------------- Messages and discussions (0.11.0, learner/comms.js) ---------------- */

	if (window.TQComms && typeof window.TQComms.install === 'function') {
		window.TQComms.install(App, {
			el: el,
			fmt: fmt,
			visible: visible,
			localDate: localDate,
			focusable: FOCUSABLE
		});
	}

	/* ---------------- Thinking badges and My learners (0.12.0, learner/badges.js) ---------------- */

	if (window.TQBadges && typeof window.TQBadges.install === 'function') {
		window.TQBadges.install(App, {
			el: el,
			fmt: fmt,
			visible: visible,
			localDate: localDate,
			focusable: FOCUSABLE
		});
	}

	/* ---------------- Chapter examination (0.13.0, learner/exam.js) ---------------- */

	if (window.TQExam && typeof window.TQExam.install === 'function') {
		window.TQExam.install(App, {
			el: el,
			fmt: fmt,
			visible: visible,
			localDate: localDate,
			focusable: FOCUSABLE
		});
	}

	/* ---------------- Progress reports (0.14.0, learner/reports.js) ---------------- */

	if (window.TQReports && typeof window.TQReports.install === 'function') {
		window.TQReports.install(App, {
			el: el,
			fmt: fmt,
			visible: visible,
			localDate: localDate,
			focusable: FOCUSABLE
		});
	}

	/* ---------------- Learner workspace (0.7.0, workspace.js) ---------------- */

	if (window.TQWorkspace && typeof window.TQWorkspace.install === 'function') {
		window.TQWorkspace.install(App, {
			el: el,
			fmt: fmt,
			svgEl: svgEl,
			visible: visible,
			focusable: FOCUSABLE
		});
	}

	/* ---------------- Start ---------------- */

	function init() {
		lessonBar();
		var root = document.querySelector('.tq-chapter[data-tq-work]');
		if (!root || root.getAttribute('data-tq-work-ready') === '1' || !window.fetch || !window.TQRouteMath) {
			return;
		}
		var cfg;
		try {
			cfg = JSON.parse(root.getAttribute('data-tq-work'));
		} catch (e) {
			return;
		}
		root.setAttribute('data-tq-work-ready', '1');
		new App(root, cfg).start();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
	window.addEventListener('load', init);
}());
