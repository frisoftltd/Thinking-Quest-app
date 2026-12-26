/**
 * Tangnest Thinking Quest 0.7.0: the learner workspace (needs schema 12; the page sets
 * data-tq-work.workspace.on, otherwise nothing here runs and the page behaves as 0.6.0).
 *
 * - One learner menu (rendered by LearnerMenu.php). On the mapped lesson it is moved to <body>
 *   as a fixed 220px sidebar; on another page it is moved there while a screen is open. At
 *   960px or less it is a drawer: Menu button, focus kept inside, Esc or the scrim closes it,
 *   focus goes back to the button. aria-current follows the open screen.
 * - "Course lessons" opens Tutor's own course list (Tutor's drawer at 991px or less, an
 *   overlay above that). "Back to course" is a plain link.
 * - Resume: the last place (kind, key, step, field id; never text) is sent to the server at
 *   most every 5 seconds and when the page is left. A failed save is ignored: it never blocks
 *   the learner or shows an error. Staff preview never sends. "Continue where I left off" and
 *   "Go to My Goal" reopen the place; the text comes back from the item's draft, which follows
 *   the existing save rules. A locked, changed or missing place opens the next step with a note.
 * - My activities: the activity list with % and progress bar, short names, real status, ticks
 *   and lock reasons (the same parts as the activity row in activity3.js).
 * - Tool Vault: the three tool cards with an example learners can change (nothing is saved),
 *   the seven thinking prompts and the VEXcode VR link.
 *
 * Browser: window.TQWorkspace.install(App, helpers), called by work.js. Node: the pure parts
 * (resolve, menuFor, placeFor) for the unit tests.
 */
(function () {
	'use strict';

	var SEND_EVERY = 5000;
	var FIELD_RE = /^[A-Za-z][A-Za-z0-9_-]{0,63}$/;
	var ACTIVITY_RE = /^activity-[1-9][0-9]?$/;
	var STAGE_RE = /^stage-[1-9][0-9]?$/;

	/** Menu entry for a screen key (null = My chapter). */
	function menuFor(key) {
		if (!key || key === 'home') {
			return 'home';
		}
		if (ACTIVITY_RE.test(key) || key === 'activities') {
			return 'activities';
		}
		if (STAGE_RE.test(key) || key === 'project') {
			return 'project';
		}
		if (key === 'teacher' || /^learner-\d+$/.test(key)) {
			return 'teacher';
		}
		return key === 'vault' ? 'vault' : 'home';
	}

	/**
	 * The place to store for the open screen, or null (teacher screens, My chapter).
	 * s: { key, step (number|null), field ('' or an element id), v3 (bool) }
	 */
	function placeFor(s) {
		var key = s && s.key;
		if (!key) {
			return null;
		}
		var field = s.field && FIELD_RE.test(s.field) ? s.field : '';
		if (ACTIVITY_RE.test(key)) {
			var step = s.v3 && typeof s.step === 'number' && s.step >= 0 && s.step <= 20 ? String(Math.floor(s.step)) : '';
			return { kind: 'activity', key: key, step: step, field: field };
		}
		if (STAGE_RE.test(key)) {
			return { kind: 'stage', key: key, step: '', field: field };
		}
		if (key === 'vault' || key === 'activities' || key === 'project') {
			return { kind: key, key: '', step: '', field: '' };
		}
		return null;
	}

	/**
	 * Where "Continue where I left off" goes.
	 * place: stored place or null. s: {
	 *   activities: [keys], versions: {key: content version id}, lockedBy: fn(key) -> number,
	 *   firstOpen: key, projectOpen: bool, projectUnlocked: bool, stageValid: fn(key) -> bool
	 * }
	 * Returns { key, step (number|null), field, note: '' | 'changed' | 'locked' | 'project' | 'missing', lockedBy }.
	 */
	function resolve(place, s) {
		var first = s.firstOpen || s.activities[0] || null;
		var none = { key: first, step: null, field: '', note: '', lockedBy: 0 };
		if (!place || !place.kind) {
			return none;
		}
		var changed = function (key) {
			var now = s.versions ? s.versions[key] : 0;
			return !!(place.version && now && Number(place.version) !== Number(now));
		};
		if (place.kind === 'activity') {
			if (s.activities.indexOf(place.key) === -1) {
				return { key: first, step: null, field: '', note: 'missing', lockedBy: 0 };
			}
			var waits = s.lockedBy ? s.lockedBy(place.key) : 0;
			if (waits) {
				return { key: 'activity-' + waits, step: null, field: '', note: 'locked', lockedBy: waits };
			}
			if (changed(place.key)) {
				return { key: place.key, step: null, field: '', note: 'changed', lockedBy: 0 };
			}
			return { key: place.key, step: place.step === '' || place.step === undefined || place.step === null ? null : Number(place.step), field: place.field || '', note: '', lockedBy: 0 };
		}
		if (place.kind === 'stage') {
			if (!s.projectOpen) {
				return { key: first, step: null, field: '', note: 'missing', lockedBy: 0 };
			}
			if (!s.projectUnlocked) {
				return { key: 'project', step: null, field: '', note: 'project', lockedBy: 0 };
			}
			if (!s.stageValid || !s.stageValid(place.key)) {
				return { key: 'project', step: null, field: '', note: 'missing', lockedBy: 0 };
			}
			if (changed(place.key)) {
				return { key: place.key, step: null, field: '', note: 'changed', lockedBy: 0 };
			}
			return { key: place.key, step: null, field: place.field || '', note: '', lockedBy: 0 };
		}
		if (place.kind === 'project') {
			return s.projectOpen ? { key: 'project', step: null, field: '', note: '', lockedBy: 0 } : { key: first, step: null, field: '', note: 'missing', lockedBy: 0 };
		}
		if (place.kind === 'vault' || place.kind === 'activities') {
			return { key: place.kind, step: null, field: '', note: '', lockedBy: 0 };
		}
		return none;
	}

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;
		var visible = h.visible;
		var FOCUSABLE = h.focusable;

		App.prototype.wsOn = function () {
			return !!(this.cfg.workspace && this.cfg.workspace.on && this.ws);
		};

		App.prototype.wsT = function (name) {
			var ws = this.t.ws || {};
			return ws[name] || '';
		};

		App.prototype.wsInit = function () {
			var self = this;
			var shell = this.root.querySelector('[data-tq-shell]');
			if (!shell || !this.cfg.workspace || !this.cfg.workspace.on) {
				return;
			}
			this.ws = {
				shell: shell,
				nav: shell.querySelector('.tq-nav'),
				openBtn: shell.querySelector('[data-tq-nav-open]'),
				scrim: shell.querySelector('[data-tq-nav-scrim]'),
				lessonsBtn: shell.querySelector('[data-tq-course-lessons]'),
				home: shell.parentNode,
				next: shell.nextSibling,
				drawer: false,
				lessons: false,
				inert: [],
				place: this.cfg.workspace.position || null,
				pending: null,
				lastSent: '',
				sentAt: 0,
				timer: null,
				resume: null,
				lastKey: undefined
			};
			document.body.classList.add('tq-ws-on');
			if (this.cfg.workspace.lesson) {
				document.body.classList.add('tq-ws-lesson');
			}
			this.wsPlace();

			shell.addEventListener('click', function (event) {
				var link = event.target.closest ? event.target.closest('a[href^="#tq-"]') : null;
				if (!link) {
					return;
				}
				self.returnFocus = null;
				self.pushed = true;
				if (self.ws.drawer) {
					self.wsDrawer(false, true);
				}
				// The same entry again: no hashchange, so route by hand (e.g. My chapter from a screen).
				if (link.getAttribute('href') === window.location.hash) {
					event.preventDefault();
					self.route();
				}
			});
			if (this.ws.openBtn) {
				this.ws.openBtn.addEventListener('click', function () {
					self.wsDrawer(!self.ws.drawer);
				});
			}
			var closeBtn = shell.querySelector('[data-tq-nav-close]');
			if (closeBtn) {
				closeBtn.addEventListener('click', function () {
					self.wsDrawer(false);
				});
			}
			if (this.ws.scrim) {
				this.ws.scrim.addEventListener('click', function () {
					self.wsDrawer(false);
				});
			}
			if (this.ws.lessonsBtn) {
				this.ws.lessonsBtn.addEventListener('click', function (event) {
					event.stopPropagation(); // Tutor's click-outside handler would close its list again.
					self.wsLessons(event);
				});
			}
			document.addEventListener('click', function (event) {
				if (!self.ws.lessons) {
					return;
				}
				var side = document.querySelector('.tutor-learning-sidebar');
				if (side && side.contains(event.target)) {
					return;
				}
				self.wsLessonsClose(false);
			});

			Array.prototype.forEach.call(this.root.querySelectorAll('[data-tq-resume]'), function (link) {
				link.addEventListener('click', function (event) {
					event.preventDefault();
					self.returnFocus = link;
					self.wsResume();
				});
			});
			Array.prototype.forEach.call(this.root.querySelectorAll('[data-tq-goal]'), function (link) {
				link.addEventListener('click', function (event) {
					event.preventDefault();
					self.returnFocus = link;
					self.wsGoal();
				});
			});
			var pick = this.root.querySelector('[data-tq-chapter-pick]');
			if (pick) {
				var current = pick.value;
				pick.addEventListener('change', function () {
					pick.value = current; // Only this chapter is published; the others cannot be chosen.
				});
			}

			// Keyboard for the drawer and the course list: before the screen's own handler.
			document.addEventListener('keydown', function (event) {
				self.wsKey(event);
			}, true);
			document.addEventListener('focusin', function (event) {
				if (self.screen && self.screen.contains(event.target)) {
					self.wsQueue();
				}
			});
			document.addEventListener('visibilitychange', function () {
				if (document.visibilityState === 'hidden') {
					self.wsQueue(true);
					self.wsFlush(true);
				}
			});
			window.addEventListener('pagehide', function () {
				self.wsQueue(true);
				self.wsFlush(true);
			});
			var place = function () {
				self.wsTop();
			};
			window.addEventListener('resize', function () {
				self.wsTop();
				if (self.ws.drawer && !self.wsNarrow()) {
					self.wsDrawer(false, true);
				}
			});
			window.addEventListener('scroll', place, { passive: true });
			this.wsTop();
			this.wsMark(null);
		};

		App.prototype.wsNarrow = function () {
			return !!(window.matchMedia && window.matchMedia('(max-width: 960px)').matches);
		};

		/** Top of the fixed menu and phone bar: just below the WordPress admin bar. */
		App.prototype.wsTop = function () {
			var bar = document.getElementById('wpadminbar');
			var top = 0;
			if (bar) {
				var rect = bar.getBoundingClientRect();
				top = rect.height > 0 ? Math.max(0, Math.round(rect.bottom)) : 0;
			}
			document.body.style.setProperty('--tq-ws-top', top + 'px');
		};

		/**
		 * The menu sits in <body> (fixed) on the mapped lesson, while a screen is open and while the
		 * drawer is open; otherwise in its place at the top of the chapter.
		 */
		App.prototype.wsPlace = function () {
			var ws = this.ws;
			if (!ws) {
				return;
			}
			var fixed = !!(this.cfg.workspace.lesson || this.screen || ws.drawer);
			if (fixed && ws.shell.parentNode !== document.body) {
				document.body.appendChild(ws.shell);
			} else if (!fixed && ws.shell.parentNode === document.body && ws.home) {
				ws.home.insertBefore(ws.shell, ws.next && ws.next.parentNode === ws.home ? ws.next : ws.home.firstChild);
			}
			ws.shell.classList.toggle('tq-shell--fixed', fixed);
			document.body.classList.toggle('tq-ws-fixed', fixed);
		};

		/** aria-current on the menu entry for the open screen. */
		App.prototype.wsMark = function (key) {
			if (!this.ws) {
				return;
			}
			var id = menuFor(key);
			Array.prototype.forEach.call(this.ws.nav.querySelectorAll('a[data-tq-nav]'), function (link) {
				if (link.getAttribute('data-tq-nav') === id) {
					link.setAttribute('aria-current', 'page');
				} else {
					link.removeAttribute('aria-current');
				}
			});
		};

		/* ---------------- Drawer ---------------- */

		App.prototype.wsDrawer = function (open, keepFocus) {
			var ws = this.ws;
			if (!ws || ws.drawer === !!open) {
				return;
			}
			ws.drawer = !!open;
			this.wsPlace();
			document.body.classList.toggle('tq-nav-open', ws.drawer);
			if (ws.openBtn) {
				ws.openBtn.setAttribute('aria-expanded', ws.drawer ? 'true' : 'false');
			}
			if (ws.scrim) {
				ws.scrim.hidden = !ws.drawer;
			}
			if (ws.drawer) {
				this.wsLessonsClose(true);
				// Everything else becomes inert while the drawer is open.
				ws.inert = [];
				Array.prototype.forEach.call(document.body.children, function (node) {
					if (node !== ws.shell && node.id !== 'wpadminbar' && !node.hasAttribute('inert') && node.tagName !== 'SCRIPT') {
						node.setAttribute('inert', '');
						ws.inert.push(node);
					}
				});
				var first = ws.nav.querySelector('[data-tq-nav-close]') || ws.nav.querySelector('a, button');
				if (first) {
					first.focus();
				}
			} else {
				ws.inert.forEach(function (node) {
					node.removeAttribute('inert');
				});
				ws.inert = [];
				this.wsPlace();
				if (!keepFocus && ws.openBtn && visible(ws.openBtn)) {
					ws.openBtn.focus();
				}
			}
		};

		/** Returns true when the key was handled (the drawer or the course list was open). */
		App.prototype.wsKey = function (event) {
			var ws = this.ws;
			if (!ws) {
				return false;
			}
			var esc = event.key === 'Escape' || event.key === 'Esc';
			if (ws.lessons && esc) {
				event.preventDefault();
				event.stopPropagation();
				this.wsLessonsClose(false);
				return true;
			}
			if (!ws.drawer) {
				return false;
			}
			if (esc) {
				event.preventDefault();
				event.stopPropagation();
				this.wsDrawer(false);
				return true;
			}
			if (event.key !== 'Tab') {
				return false;
			}
			var nodes = Array.prototype.filter.call(ws.nav.querySelectorAll(FOCUSABLE), visible);
			if (!nodes.length) {
				return false;
			}
			var first = nodes[0];
			var last = nodes[nodes.length - 1];
			var active = document.activeElement;
			event.stopPropagation();
			if (!ws.nav.contains(active)) {
				event.preventDefault();
				first.focus();
			} else if (event.shiftKey && active === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && active === last) {
				event.preventDefault();
				first.focus();
			}
			return true;
		};

		/* ---------------- Course lessons (Tutor's list) ---------------- */

		App.prototype.wsLessons = function () {
			var ws = this.ws;
			if (ws.drawer) {
				this.wsDrawer(false, true);
			}
			if (window.matchMedia && window.matchMedia('(max-width: 991px)').matches) {
				// Tutor's own drawer at its own breakpoint (Tutor listens for this window event).
				document.body.classList.add('tq-lessons-drawer');
				if (typeof window.CustomEvent === 'function') {
					window.dispatchEvent(new window.CustomEvent('toggle-sidebar'));
				}
				return;
			}
			if (ws.lessons) {
				this.wsLessonsClose(false);
				return;
			}
			ws.lessons = true;
			document.body.classList.add('tq-lessons-open');
			if (ws.lessonsBtn) {
				ws.lessonsBtn.setAttribute('aria-expanded', 'true');
			}
			var side = document.querySelector('.tutor-learning-sidebar');
			var link = side ? side.querySelector('a[href], button') : null;
			if (link) {
				link.focus();
			}
		};

		App.prototype.wsLessonsClose = function (quiet) {
			var ws = this.ws;
			if (!ws || !ws.lessons) {
				return;
			}
			ws.lessons = false;
			document.body.classList.remove('tq-lessons-open');
			if (ws.lessonsBtn) {
				ws.lessonsBtn.setAttribute('aria-expanded', 'false');
				if (!quiet) {
					ws.lessonsBtn.focus();
				}
			}
		};

		/* ---------------- Routes ---------------- */

		/** Handles My chapter and My activities. Returns true when handled. */
		App.prototype.wsRoute = function (key) {
			if (!this.wsOn()) {
				return false;
			}
			if (key === 'home') {
				if (this.current) {
					this.close(true);
				}
				this.wsMark(null);
				var title = this.root.querySelector('[data-tq-home-title]');
				if (title) {
					title.focus();
				}
				return true;
			}
			if (key === 'activities') {
				this.open(key);
				return true;
			}
			return false;
		};

		/** Called by work.js after every screen render. */
		App.prototype.wsAfterRender = function (key) {
			if (!this.wsOn()) {
				return;
			}
			this.wsPlace();
			this.wsMark(key);
			var r = this.ws.resume;
			if (r && r.key === key && this.loaded) {
				this.ws.resume = null;
				if (r.step !== null && this.isV3Key && this.isV3Key(key) && this.act3Go && !this.act3LockedBy(key)) {
					this.act3Go(key, r.step, { noFocus: true });
				}
				var field = r.field ? document.getElementById(r.field) : null;
				if (field && this.screen && this.screen.contains(field) && visible(field) && !field.disabled) {
					field.focus();
				}
				if (r.note) {
					this.wsNote(r);
				}
			}
			if (key !== this.ws.lastKey) {
				this.ws.lastKey = key;
				this.wsQueue();
			}
		};

		App.prototype.wsNote = function (r) {
			var text = '';
			if (r.note === 'changed') {
				text = this.wsT('noteChanged');
			} else if (r.note === 'locked') {
				text = fmt(this.wsT('noteLocked'), r.lockedBy);
			} else if (r.note === 'project') {
				text = this.wsT('noteProject');
			} else {
				text = this.wsT('noteMissing');
			}
			var inner = this.screen && this.screen.querySelector('.tq-work__inner');
			if (!inner || !text) {
				return;
			}
			var note = el('p', { className: 'tq-ws-note', role: 'status', text: text });
			inner.insertBefore(note, inner.firstChild);
		};

		/* ---------------- Resume ---------------- */

		App.prototype.wsState = function () {
			var self = this;
			var acts = ((this.content && this.content.activities) || []).map(function (a) {
				return a.key;
			});
			var versions = {};
			Object.keys(this.items).forEach(function (key) {
				versions[key] = Number(self.items[key].content_version_id || 0);
			});
			var lockedBy = function (key) {
				return self.act3LockedBy ? (self.act3LockedBy(key) || 0) : 0;
			};
			var firstOpen = acts[0] || null;
			for (var i = 0; i < acts.length; i++) {
				var item = this.items[acts[i]];
				if (!lockedBy(acts[i]) && !(item && (item.status === 'submitted' || item.status === 'verified'))) {
					firstOpen = acts[i];
					break;
				}
			}
			return {
				activities: acts,
				versions: versions,
				lockedBy: lockedBy,
				firstOpen: firstOpen,
				projectOpen: !!(this.projectOn && this.projectOn()),
				projectUnlocked: !!(this.projectUnlocked && this.projectUnlocked()),
				stageValid: function (key) {
					return !!(self.projectKeyValid && self.projectKeyValid(key));
				}
			};
		};

		App.prototype.wsGo = function (r) {
			if (!r || !r.key) {
				return;
			}
			this.ws.resume = r;
			this.pushed = true;
			var hash = '#tq-' + r.key;
			if (window.location.hash === hash) {
				this.route();
			} else {
				window.location.hash = hash;
			}
		};

		App.prototype.wsResume = function () {
			if (!this.loaded) {
				var link = this.root.querySelector('[data-tq-resume]');
				if (link) {
					window.location.hash = link.getAttribute('href');
				}
				return;
			}
			var place = this.preview ? null : this.ws.place;
			this.wsGo(resolve(place, this.wsState()));
		};

		App.prototype.wsGoal = function () {
			if (!this.loaded) {
				window.location.hash = '#tq-stage-1';
				return;
			}
			var place = this.ws.place;
			var goal = !this.preview && place && place.kind === 'stage' && place.key === 'stage-1' ? place : { kind: 'stage', key: 'stage-1', step: '', field: '' };
			var s = this.wsState();
			if (this.preview) {
				s.projectUnlocked = true; // Preview may explore every stage; nothing is saved.
			}
			this.wsGo(resolve(goal, s));
		};

		/* ---------------- Saving the place ---------------- */

		App.prototype.wsCanSave = function () {
			return !!(this.ws && this.cfg.workspace.canResume && !this.preview && this.loaded);
		};

		/** Takes the place now; sends it at most every 5 seconds (force: keep it for the flush). */
		App.prototype.wsQueue = function (force) {
			if (!this.wsCanSave()) {
				return;
			}
			var key = this.current;
			var active = document.activeElement;
			var field = '';
			if (active && this.screen && this.screen.contains(active) && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName) && active.id) {
				field = active.id;
			}
			var step = null;
			var v3 = !!(key && this.isV3Key && this.isV3Key(key));
			if (v3 && this.act3UI) {
				step = this.act3UI(key).step;
			}
			var place = placeFor({ key: key, step: typeof step === 'number' ? step : null, field: field, v3: v3 });
			if (!place) {
				return;
			}
			var json = JSON.stringify(place);
			if (json === this.ws.lastSent && !this.ws.pending) {
				return;
			}
			this.ws.pending = place;
			if (force) {
				return;
			}
			var self = this;
			var wait = this.ws.sentAt + SEND_EVERY - Date.now();
			if (wait <= 0) {
				this.wsFlush(false);
			} else if (!this.ws.timer) {
				this.ws.timer = window.setTimeout(function () {
					self.ws.timer = null;
					self.wsFlush(false);
				}, wait);
			}
		};

		/** Sends the waiting place. Every failure is ignored on purpose. */
		App.prototype.wsFlush = function (keepalive) {
			var ws = this.ws;
			if (!ws || !ws.pending || !this.wsCanSave()) {
				return;
			}
			if (ws.timer) {
				window.clearTimeout(ws.timer);
				ws.timer = null;
			}
			var place = ws.pending;
			var json = JSON.stringify(place);
			ws.pending = null;
			if (json === ws.lastSent) {
				return;
			}
			ws.lastSent = json;
			ws.sentAt = Date.now();
			var item = place.key ? this.items[place.key] : null;
			ws.place = { kind: place.kind, key: place.key, step: place.step, field: place.field, version: item ? Number(item.content_version_id || 0) : 0 };
			try {
				// A failed save is retried with the next place or when the page is left; nothing is shown.
				var retry = function () {
					if (ws.lastSent === json) {
						ws.lastSent = '';
					}
				};
				this.api('PUT', 'chapters/' + this.cfg.chapterId + '/position', place, !!keepalive).then(function (r) {
					if (!r || r.status !== 200) {
						retry();
					}
				}, retry);
			} catch (e) {
				// Ignored: the place is a convenience, the learner's work is saved separately.
			}
		};

		/* ---------------- My activities ---------------- */

		App.prototype.wsRenderActivities = function () {
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-ws-acts__title', tabindex: '-1', text: this.wsT('myActivities') });
			this.refs.title = title;
			var list = this.act3Side ? this.act3Side(null, 'page') : null;
			return el('div', { className: 'tq-work__inner tq-ws-acts' }, [
				el('p', { className: 'tq-ws-acts__eyebrow', text: (this.cfg.topbar && this.cfg.topbar.chapter) || '' }),
				title,
				el('p', { className: 'tq-ws-acts__intro', text: this.wsT('myActivitiesText') }),
				this.preview ? el('p', { className: 'tq-work__preview', role: 'note', text: this.t.preview }) : null,
				list
			]);
		};

		/* ---------------- Tool Vault ---------------- */

		App.prototype.wsRenderVault = function () {
			var self = this;
			var t = this.t;
			var v = this.content.tool_vault || {};
			var extra = this.cfg.workspace.vault || {};
			var bar = this.cfg.topbar || {};
			var M = window.TQRouteMath;
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-vault__title', tabindex: '-1', text: v.title || '' });
			this.refs.title = title;
			var head = el('div', { className: 'tq-vault__head' }, el('div', null, [
				el('span', { className: 'tq-vault__eyebrow', text: bar.chapter ? fmt(this.wsT('vaultEyebrow'), bar.chapter) : '' }),
				title
			]));
			var ex = extra.examples || {};
			var tools = (v.tools || []).map(function (tool, i) {
				var kind = ['when_started', 'drive', 'turn'][i] || '';
				var card = el('li', { className: 'tq-vault__tool tq-vt' }, [
					el('div', { className: 'tq-vault__icon', 'aria-hidden': 'true', text: tool.icon }),
					el('h3', { className: 'tq-vault__name', text: tool.name }),
					el('p', { className: 'tq-vault__what', text: tool.what }),
					el('div', { className: 'tq-vault__example' }, [
						el('b', { text: t.toolTry }), ' ' + (tool.try_it || ''),
						el('br'),
						el('b', { text: t.toolWhy }), ' ' + (tool.why || '')
					])
				]);
				if (M && ex[kind]) {
					card.appendChild(self.wsVaultExample(kind, ex[kind], i));
				}
				return card;
			});
			var link = (extra.link || (v.link && v.link.url)) ? this.externalLink(extra.link || v.link.url, (v.link && v.link.label) || 'VEXcode VR', 'tq-work__btn tq-vault__btn') : null;
			var prompts = (extra.prompts || []).map(function (p, i) {
				return el('li', { className: 'tq-vt__prompt' }, el('details', null, [
					el('summary', { text: fmt(self.wsT('stageN'), i + 1, p.stage) }),
					el('p', { className: 'tq-vt__idea', text: p.idea }),
					el('p', { className: 'tq-vt__question', text: p.question })
				]));
			});
			var panel = el('div', { className: 'tq-vault__panel' }, [
				el('p', { className: 'tq-vault__intro', text: v.intro || '' }),
				el('p', { className: 'tq-vt__note', text: this.wsT('vaultTryNote') }),
				el('ul', { className: 'tq-vault tq-vt__grid' }, tools),
				link ? el('div', { className: 'tq-vault__actions' }, link) : null
			]);
			var thinking = prompts.length ? el('section', { className: 'tq-vault__panel tq-vt__thinking', 'aria-labelledby': 'tq-vt-thinking' }, [
				el('h3', { id: 'tq-vt-thinking', className: 'tq-vt__h3', text: this.wsT('thinkingTools') }),
				el('p', { className: 'tq-vt__intro', text: this.wsT('thinkingIntro') }),
				el('ul', { className: 'tq-vt__prompts' }, prompts)
			]) : null;
			return el('div', { className: 'tq-work__inner tq-vault__inner' }, [head, panel, thinking]);
		};

		/** One "Try it here" box: controls, a small map and a sentence. Nothing is saved. */
		App.prototype.wsVaultExample = function (kind, ex, index) {
			var self = this;
			var t = this.t;
			var M = window.TQRouteMath;
			var base = 'tq-vt-' + index;
			var map = el('div', { className: 'tq-vt__map' });
			var result = el('p', { className: 'tq-vt__result', role: 'status', 'aria-live': 'polite', id: base + '-result' });
			var msg = el('p', { className: 'tq-vt__msg', 'aria-live': 'polite', id: base + '-msg' });
			var controls = el('div', { className: 'tq-vt__controls' });
			var paint;

			if (kind === 'when_started') {
				var box = el('input', { type: 'checkbox', id: base + '-on', checked: true, 'aria-describedby': base + '-result' });
				controls.appendChild(el('label', { className: 'tq-vt__check', 'for': base + '-on' }, [box, ' ' + this.wsT('vaultConnected')]));
				paint = function () {
					var res = M.run(box.checked ? [ex.block] : []);
					self.drawRoute(map, result, res);
					if (!box.checked) {
						result.textContent = self.wsT('vaultNotRun');
					}
				};
				box.addEventListener('change', paint);
			} else if (kind === 'drive' || kind === 'turn') {
				var dir = el('select', { id: base + '-dir', className: 'tq-vt__select' }, (ex.dirs || []).map(function (d) {
					return el('option', { value: d, text: t[d] || d });
				}));
				controls.appendChild(el('label', { className: 'tq-vt__field', 'for': base + '-dir' }, [el('span', { text: this.wsT('vaultDirection') }), dir]));
				var amount;
				if (kind === 'drive') {
					amount = el('input', { id: base + '-mm', className: 'tq-vt__input', type: 'number', inputmode: 'numeric', min: String(ex.min), max: String(ex.max), step: '1', value: String(ex.value), 'aria-describedby': base + '-msg' });
					controls.appendChild(el('label', { className: 'tq-vt__field', 'for': base + '-mm' }, [el('span', { text: this.wsT('vaultDistance') }), amount]));
				} else {
					amount = el('select', { id: base + '-deg', className: 'tq-vt__select' }, (ex.angles || []).map(function (a) {
						return el('option', { value: String(a), text: a + '°', selected: a === ex.value });
					}));
					controls.appendChild(el('label', { className: 'tq-vt__field', 'for': base + '-deg' }, [el('span', { text: this.wsT('vaultAngle') }), amount]));
				}
				paint = function () {
					var value = Number(amount.value);
					var block = { type: kind, dir: dir.value, value: value };
					if (!M.isValidBlock(block)) {
						msg.textContent = fmt(self.wsT('vaultRange'), M.LIMITS[kind].min, M.LIMITS[kind].max);
						return;
					}
					msg.textContent = '';
					self.drawRoute(map, result, M.run([block]));
				};
				dir.addEventListener('change', paint);
				amount.addEventListener(kind === 'drive' ? 'input' : 'change', paint);
			}
			if (paint) {
				paint();
			}
			return el('div', { className: 'tq-vt__try' }, [
				el('p', { className: 'tq-vt__try-title', text: this.wsT('vaultTryHere') }),
				controls,
				msg,
				el('div', { className: 'tq-vt__out' }, [map, result])
			]);
		};
	}

	var api = { install: install, resolve: resolve, menuFor: menuFor, placeFor: placeFor };
	if (typeof window !== 'undefined') {
		window.TQWorkspace = api;
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	}
}());
