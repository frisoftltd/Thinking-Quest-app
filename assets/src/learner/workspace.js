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
 * - My activities (0.7.1): opens the activity the learner should do next (the first one that is
 *   open and not yet submitted); when all are submitted or verified, the last one they used.
 *   The activity row on that screen keeps % and progress bar, statuses, lock reasons and moves.
 * - My chapter (0.7.1): the white top bar (also copied to the top of every screen), the hero
 *   button (Explore the Tool Vault / Continue where I left off), the row pills, the "X of 10
 *   verified" count and bar, repainted when the learner's work changes.
 * - Tool Vault: the three tool cards with an example learners can change (nothing is saved),
 *   the seven thinking prompts and the VEXcode VR link.
 *
 * - 0.8.0 (only while the "New Home dashboard" setting is on): a learner who gets the new Home
 *   (workspace.dash) sees no left menu; the top bar has "← Dashboard" and "Course lessons". An
 *   empty address or #tq-home goes to Home with location.replace (dashRedirect()); "← Dashboard"
 *   saves the open work first and, when that fails, keeps the text on the page and offers
 *   "Try again". Each activity reopens its own saved place (workspace.places: step, Activity 2
 *   prediction page and trial tab). The Tool Vault has "Return to Activity N / my project" (the
 *   page's own history state, never storage) and block links #tq-vault-start, -drive, -turn.
 *
 * Browser: window.TQWorkspace.install(App, helpers), called by work.js. Node: the pure parts
 * (resolve, menuFor, placeFor, dashRedirect) for the unit tests.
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
		// 0.9.0: teacher workspace screens.
		if (key === 't-activities' || key === 't-written' || /^t-item-activity-\d+$/.test(key)) {
			return 't-activities';
		}
		if (key === 't-projects' || /^t-item-stage-\d+$/.test(key)) {
			return 't-projects';
		}
		if (key === 'live' || key === 't-live') {
			return key; // 0.10.0
		}
		// 0.11.0: messages and discussions.
		if (key === 'messages' || /^msg-\d+$/.test(key)) {
			return 'messages';
		}
		if (key === 't-messages' || /^t-msg-\d+$/.test(key)) {
			return 't-messages';
		}
		if (key === 'discussions' || key === 't-discussions') {
			return key;
		}
		// 0.12.0: My badges, Thinking badges, My learners.
		if (key === 'badges' || key === 't-badges' || key === 't-learners') {
			return key;
		}
		// 0.13.0: Examination (learner) and Examinations (teacher list, marking screen).
		if (key === 'exam') {
			return 'exam';
		}
		if (key === 't-exams' || /^t-exam-\d+$/.test(key)) {
			return 't-exams';
		}
		// 0.14.0: Progress reports (list and one report).
		if (key === 't-reports' || /^t-report-\d+$/.test(key)) {
			return 't-reports';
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
			var out = { kind: 'activity', key: key, step: step, field: field };
			// 0.8.0: Activity 2 prediction page (step 0) or trial tab (step 1), 1-based.
			var t = s.turn || null;
			if (t && step === '0' && typeof t.prediction === 'number' && t.prediction >= 1 && t.prediction <= 20) {
				out.prediction = Math.floor(t.prediction);
			} else if (t && step === '1' && typeof t.trial === 'number' && t.trial >= 1 && t.trial <= 20) {
				out.trial = Math.floor(t.trial);
			}
			return out;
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

	/**
	 * 0.8.0: does the mapped lesson send a Home learner to the dashboard for this address?
	 * Only an empty address and #tq-home do; every work address, #tq-activities and teacher
	 * links open as before.
	 */
	function dashRedirect(hash, dash) {
		return !!dash && (hash === '' || hash === '#' || hash === '#tq-home');
	}

	/** 0.8.0: the Tool Vault anchor of an example kind (#tq-vault-start, -drive, -turn). */
	function vaultAnchor(kind) {
		return kind === 'when_started' ? 'start' : String(kind || '');
	}

	var STAGES = ['stage-1', 'stage-2', 'stage-3', 'stage-4', 'stage-5', 'stage-6', 'stage-7'];

	function hasSaved(item) {
		return !!(item && (item.saved_at || item.file));
	}

	/** One activity's pill on My chapter (the rules of Domain\HomeSummary::activity_status). */
	function homeStatus(item, locked, preview) {
		if (preview) {
			return 'start';
		}
		var status = item && item.status ? item.status : 'draft';
		if (status === 'verified') {
			return 'verified';
		}
		if (status === 'revision') {
			return 'revise';
		}
		if (status === 'submitted') {
			return 'submitted';
		}
		if (locked > 0) {
			return 'locked';
		}
		return hasSaved(item) ? 'continue' : 'start';
	}

	/** The project's pill (HomeSummary::project_status): never "locked". */
	function projectStatus(items, open, preview) {
		if (!open) {
			return 'soon';
		}
		if (preview) {
			return 'start';
		}
		var verified = 0;
		var sent = 0;
		var work = 0;
		for (var i = 0; i < STAGES.length; i++) {
			var item = items[STAGES[i]] || null;
			var status = item && item.status ? item.status : 'draft';
			if (status === 'revision') {
				return 'revise';
			}
			if (status === 'verified') {
				verified++;
				sent++;
				work++;
			} else if (status === 'submitted') {
				sent++;
				work++;
			} else if (hasSaved(item)) {
				work++;
			}
		}
		if (verified === STAGES.length) {
			return 'verified';
		}
		if (sent === STAGES.length) {
			return 'submitted';
		}
		return work > 0 ? 'continue' : 'start';
	}

	/** "X of Y verified" (HomeSummary::counts). */
	function homeCount(items, activityKeys, projectOpen) {
		var keys = activityKeys.slice();
		if (projectOpen) {
			keys = keys.concat(STAGES);
		}
		var verified = 0;
		keys.forEach(function (key) {
			if (items[key] && items[key].status === 'verified') {
				verified++;
			}
		});
		return { verified: verified, total: keys.length };
	}

	/**
	 * My activities: the activity to do next (open and not submitted or verified); when every one
	 * is submitted or verified, the last one used (the saved place, else the newest save).
	 */
	function nextActivity(keys, items, lockedBy, place) {
		var i;
		for (i = 0; i < keys.length; i++) {
			var item = items[keys[i]];
			var status = item && item.status ? item.status : 'draft';
			if (!(lockedBy && lockedBy(keys[i])) && status !== 'submitted' && status !== 'verified') {
				return keys[i];
			}
		}
		if (place && place.kind === 'activity' && keys.indexOf(place.key) !== -1) {
			return place.key;
		}
		var best = null;
		var bestAt = '';
		for (i = 0; i < keys.length; i++) {
			var at = (items[keys[i]] && items[keys[i]].saved_at) || '';
			if (at && at >= bestAt) {
				best = keys[i];
				bestAt = at;
			}
		}
		return best || keys[keys.length - 1] || null;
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
				nav: shell.querySelector('.tq-nav') || shell,
				opener: null,
				topbar: this.root.querySelector('[data-tq-topbar]'),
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
				lastKey: undefined,
				// 0.8.0
				dash: (this.cfg.workspace.dash && this.cfg.workspace.dash.url) || '',
				places: this.cfg.workspace.places || null,
				restored: {},
				leaving: false,
				vaultFrom: null,
				lessonsOpener: null,
				// 0.8.3: the dashboard's menu on the lesson page (Home learners).
				shellMode: !!((this.cfg.workspace.dash && this.cfg.workspace.dash.url && this.cfg.workspace.dash.shell) || this.cfg.workspace.pshell || this.cfg.workspace.tshell),
				// 0.9.0: the teacher workspace shell (?tq_view=teacher, step reviews on).
				tshell: this.cfg.workspace.tshell || null,
				// 0.8.4: staff preview in the same shell (read-only; Home inside the page).
				pshell: this.cfg.workspace.pshell || null,
				more: false,
				moreBtn: null,
				leaveWarned: false
			};
			document.body.classList.add('tq-ws-on');
			if (this.ws.dash) {
				document.body.classList.add(this.ws.shellMode ? 'tq-ws-shell' : 'tq-ws-dash');
				document.addEventListener('click', function (event) {
					var back = event.target.closest ? event.target.closest('[data-tq-dash-back]') : null;
					if (back) {
						event.preventDefault();
						self.wsLeave(false);
						return;
					}
					// 0.8.3: a menu link that leaves the lesson saves the work first.
					var leave = event.target.closest ? event.target.closest('a[data-tq-leave]') : null;
					if (leave && !event.defaultPrevented && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
						event.preventDefault();
						self.wsMore(false, true);
						self.wsLeave(false, leave.href);
					}
				});
				// Back from Home may restore this page from the browser's cache: show it again.
				window.addEventListener('pageshow', function () {
					document.documentElement.classList.remove('tq-dash-leaving');
					self.ws.leaving = false;
				});
			}
			if (this.ws.pshell) {
				document.body.classList.add('tq-ws-shell', 'tq-ws-preview');
			}
			if (this.ws.tshell) {
				document.body.classList.add('tq-ws-shell', 'tq-ws-teacher');
			}
			if (this.cfg.workspace.lesson) {
				document.body.classList.add('tq-ws-lesson');
			}
			this.wsPlace();
			if (this.ws.shellMode) {
				this.wsShellInit();
			}

			shell.addEventListener('click', function (event) {
				var link = event.target.closest ? event.target.closest('a[href^="#tq-"]') : null;
				if (!link) {
					return;
				}
				self.returnFocus = null;
				self.pushed = true;
				self.wsMore(false, true);
				if (self.ws.drawer) {
					self.wsDrawer(false, true);
				}
				// The same entry again: no hashchange, so route by hand (e.g. My chapter from a screen).
				if (link.getAttribute('href') === window.location.hash) {
					event.preventDefault();
					self.route();
				}
			});
			// Menu buttons: the one in the top bar of My chapter and its copies on the screens.
			document.addEventListener('click', function (event) {
				var btn = event.target.closest ? event.target.closest('[data-tq-nav-open]') : null;
				if (btn) {
					self.ws.opener = btn;
					self.wsDrawer(!self.ws.drawer);
				}
			});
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
					self.ws.lessonsOpener = self.ws.lessonsBtn;
					self.wsLessons(event);
				});
			}
			// 0.8.0: "Course lessons" in the top bar (Home learners; copied to every screen).
			if (this.ws.topbar) {
				this.wsBindLessons(this.ws.topbar);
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

			// The hero button: the Tool Vault link is followed as it is; a saved place is resolved.
			this.root.addEventListener('click', function (event) {
				var link = event.target.closest ? event.target.closest('[data-tq-resume="place"]') : null;
				if (link) {
					event.preventDefault();
					self.returnFocus = link;
					self.wsResume();
				}
			});
			var pick = this.root.querySelector('[data-tq-chapter-pick]');
			this.ws.chapterValue = pick ? pick.value : '';
			document.addEventListener('change', function (event) {
				var target = event.target;
				if (target && target.hasAttribute && target.hasAttribute('data-tq-chapter-pick')) {
					target.value = self.ws.chapterValue; // Only this chapter is published; the others cannot be chosen.
				}
			});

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
				self.wsShellBar();
				if (self.ws.drawer && !self.wsNarrow()) {
					self.wsDrawer(false, true);
				}
			});
			window.addEventListener('scroll', place, { passive: true });
			this.wsTop();
			this.wsMark(null);
		};

		/** 0.8.0: binds the "Course lessons" buttons inside a top bar (or its copy). */
		App.prototype.wsBindLessons = function (bar) {
			var self = this;
			Array.prototype.forEach.call(bar.querySelectorAll('[data-tq-course-lessons]'), function (btn) {
				btn.addEventListener('click', function (event) {
					event.stopPropagation(); // Tutor's click-outside handler would close its list again.
					self.ws.lessonsOpener = btn;
					self.wsLessons(event);
				});
			});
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
			var shellMode = this.ws.shellMode;
			Array.prototype.forEach.call(this.ws.nav.querySelectorAll('a[data-tq-nav]'), function (link) {
				var on = link.getAttribute('data-tq-nav') === id;
				if (on) {
					link.setAttribute('aria-current', 'page');
				} else {
					link.removeAttribute('aria-current');
				}
				if (shellMode) {
					link.classList.toggle('active', on); // 0.8.3: the dashboard menu's current style.
				}
			});
			if (shellMode && !this.ws.tshell && this.wsSideReveal) {
				this.wsSideReveal(); // 0.9.1
			}
			// The Learner / Teacher switch (staff only) on My chapter and on every screen.
			var mode = (id === 'teacher' || /^t-/.test(id) || this.ws.tshell) ? 'teacher' : 'learner';
			Array.prototype.forEach.call(document.querySelectorAll('[data-tq-switch]'), function (link) {
				if (link.getAttribute('data-tq-switch') === mode) {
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
			Array.prototype.forEach.call(document.querySelectorAll('[data-tq-nav-open]'), function (btn) {
				btn.setAttribute('aria-expanded', ws.drawer ? 'true' : 'false');
			});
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
				if (!keepFocus && ws.opener && document.body.contains(ws.opener) && visible(ws.opener)) {
					ws.opener.focus();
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
			if (ws.more && esc) {
				event.preventDefault();
				event.stopPropagation();
				this.wsMore(false);
				return true;
			}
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
			Array.prototype.forEach.call(document.querySelectorAll('[data-tq-course-lessons]'), function (btn) {
				btn.setAttribute('aria-expanded', 'true');
			});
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
			Array.prototype.forEach.call(document.querySelectorAll('[data-tq-course-lessons]'), function (btn) {
				btn.setAttribute('aria-expanded', 'false');
			});
			var opener = ws.lessonsOpener && document.body.contains(ws.lessonsOpener) && visible(ws.lessonsOpener) ? ws.lessonsOpener : ws.lessonsBtn;
			if (!quiet && opener) {
				opener.focus();
			}
		};

		/* ---------------- Routes ---------------- */

		/** Handles My chapter and My activities. Returns true when handled. */
		App.prototype.wsRoute = function (key) {
			if (!this.wsOn()) {
				return false;
			}
			// 0.8.4: in staff preview the teacher screens are today's teacher view (a reload).
			if (this.ws.pshell && /^(teacher|learner-\d+)$/.test(key || '')) {
				document.documentElement.classList.add('tq-dash-leaving');
				window.location.replace((this.ws.pshell.teacher || '') + '#tq-' + key);
				return true;
			}
			if (key === 'home' && this.ws.tshell) {
				window.location.replace('#tq-teacher'); // 0.9.0: no learner Home in the teacher workspace.
				return true;
			}
			if (key === 'home') {
				if (this.current) {
					this.close(true);
				}
				this.wsMark(null);
				this.wsHero();
				var title = this.root.querySelector('[data-tq-home-title]');
				if (title) {
					title.focus();
				}
				return true;
			}
			if (key === 'activities') {
				if (!this.loaded) {
					this.open(key); // "Loading…"; route() runs again when the work has loaded.
					return true;
				}
				var acts = ((this.content && this.content.activities) || []).map(function (a) {
					return a.key;
				});
				var self = this;
				var next = nextActivity(acts, this.items, function (k) {
					return self.act3LockedBy ? (self.act3LockedBy(k) || 0) : 0;
				}, this.preview ? null : this.ws.place);
				if (!next) {
					this.clearHash();
					return true;
				}
				// The old #tq-activities address keeps working: it is replaced by the activity.
				window.location.replace('#tq-' + next);
				return true;
			}
			return false;
		};

		/** The hero button follows the saved place (a place saved on this visit counts too). */
		App.prototype.wsHero = function () {
			var link = this.root.querySelector('[data-tq-resume]');
			var place = this.ws && !this.preview ? this.ws.place : null;
			if (!link || !place || !place.kind) {
				return;
			}
			var text = link.querySelector('[data-tq-resume-text]');
			link.setAttribute('data-tq-resume', 'place');
			link.setAttribute('href', '#tq-' + (place.key || place.kind));
			if (text) {
				text.textContent = this.wsT('continue');
			}
		};

		/** My chapter: pills, lock reasons, the count and the bar, from the learner's items. */
		App.prototype.wsUpdateHome = function () {
			var home = this.root.querySelector('[data-tq-home]');
			if (!home || !this.loaded) {
				return;
			}
			var self = this;
			var pills = this.wsT('pills') || {};
			var acts = ((this.content && this.content.activities) || []).map(function (a) {
				return a.key;
			});
			var paint = function (row, status, sub) {
				var pill = row.querySelector('[data-tq-row-pill]');
				if (pill && pills[status]) {
					pill.textContent = pills[status];
					pill.className = 'tq-wh-tag tq-wh-tag--' + status;
				}
				var small = row.querySelector('[data-tq-row-sub]');
				if (small) {
					small.textContent = sub;
				}
			};
			acts.forEach(function (key) {
				var row = home.querySelector('[data-tq-row="' + key + '"]');
				if (!row) {
					return;
				}
				var locked = self.act3LockedBy ? (self.act3LockedBy(key) || 0) : 0;
				var status = homeStatus(self.items[key], locked, self.preview);
				var small = row.querySelector('[data-tq-row-sub]');
				var sub = status === 'locked' ? fmt(self.wsT('lockReason'), locked) : (small ? small.getAttribute('data-tq-sub') || '' : '');
				paint(row, status, sub);
			});
			var open = !!(this.projectOn && this.projectOn());
			var prow = home.querySelector('[data-tq-row="project"]');
			if (prow && open) {
				var psmall = prow.querySelector('[data-tq-row-sub]');
				var waits = !this.preview && !(this.projectUnlocked && this.projectUnlocked());
				paint(prow, projectStatus(this.items, open, this.preview), waits ? this.wsT('projectWaits') : (psmall ? psmall.getAttribute('data-tq-sub') || '' : ''));
			}
			var c = homeCount(this.preview ? {} : this.items, acts, open);
			var count = home.querySelector('[data-tq-ws-count]');
			if (count) {
				count.textContent = fmt(this.wsT('verifiedOf'), c.verified, c.total);
			}
			var bar = home.querySelector('[data-tq-ws-bar]');
			if (bar) {
				bar.setAttribute('aria-valuenow', String(c.verified));
				bar.setAttribute('aria-valuemax', String(c.total));
				if (bar.firstElementChild) {
					bar.firstElementChild.style.width = (c.total ? Math.round(10000 * c.verified / c.total) / 100 : 0) + '%';
				}
			}
		};

		/** A copy of My chapter's top bar at the top of the open screen (it scrolls with it). */
		App.prototype.wsTopbar = function () {
			if (!this.ws.topbar || !this.screen || this.screen.querySelector('[data-tq-topbar]')) {
				return;
			}
			var copy = this.ws.topbar.cloneNode(true);
			Array.prototype.forEach.call(copy.querySelectorAll('[id]'), function (node) {
				node.id = node.id + '-screen';
			});
			var pick = copy.querySelector('[data-tq-chapter-pick]');
			if (pick) {
				pick.value = this.ws.chapterValue;
			}
			this.wsBindLessons(copy);
			// 0.8.4: the Preview note right under the bar (staff preview) goes with it.
			var note = this.ws.topbar.nextElementSibling;
			if (note && note.hasAttribute('data-tq-pv-note')) {
				this.screen.insertBefore(note.cloneNode(true), this.screen.firstChild);
			}
			this.screen.insertBefore(copy, this.screen.firstChild);
		};

		/** Called by work.js after every screen render. */
		App.prototype.wsAfterRender = function (key) {
			if (!this.wsOn()) {
				return;
			}
			this.wsPlace();
			this.wsTopbar();
			this.wsMark(key);
			var r = this.ws.resume;
			// 0.8.0: the activity's own saved place (step, prediction page, trial tab), once per visit.
			if (this.loaded && key && !this.ws.restored[key]) {
				this.ws.restored[key] = true;
				if (!(r && r.key === key)) {
					this.wsRestorePlace(key);
				}
			}
			if (key === 'vault') {
				this.wsVaultFocus();
			}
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

		/** 0.8.0: reopens an activity at its own saved place (workspace.places). */
		App.prototype.wsRestorePlace = function (key) {
			var places = this.ws.places;
			var p = places && Object.prototype.hasOwnProperty.call(places, key) ? places[key] : null;
			if (!p || p.step === '' || p.step === null || p.step === undefined || !this.isV3Key || !this.isV3Key(key) || !this.act3Go || this.act3LockedBy(key)) {
				return;
			}
			var item = this.items[key];
			var now = item ? Number(item.content_version_id || 0) : 0;
			if (p.version && now && Number(p.version) !== now) {
				return; // The activity changed since: open its beginning, as resume does.
			}
			var extra = { noFocus: true };
			if (p.prediction) {
				extra.page = Number(p.prediction) - 1;
			}
			if (p.trial) {
				extra.trial = Number(p.trial) - 1;
			}
			this.act3Go(key, Number(p.step), extra);
		};

		/* ---------------- 0.8.3: the dashboard's menu on the lesson page ---------------- */

		App.prototype.wsShellInit = function () {
			var self = this;
			var ws = this.ws;
			// The site name in two lines, as dashboard.js does on the dashboard.
			var logo = ws.shell.querySelector('.tq-ls--side:not(.tq-ls--logo) .tutor-dashboard-sidebar-logo .tutor-brand-logo');
			if (logo && !logo.classList.contains('tq-dash-brand')) {
				var words = String(logo.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim().split(' ');
				var first = words.shift() || '';
				if (first) {
					var wrap = el('span', { 'aria-hidden': 'true' }, [el('span', { className: 'tq-dash-brand__name', text: first })]);
					if (words.length) {
						wrap.appendChild(el('span', { className: 'tq-dash-brand__sub', text: words.join(' ') }));
					}
					logo.classList.add('tq-dash-brand');
					logo.setAttribute('role', 'img');
					logo.appendChild(wrap);
				}
			}
			ws.moreBtn = ws.shell.querySelector('[data-tq-more]');
			ws.moreList = ws.shell.querySelector('[data-tq-more-list]');
			if (ws.moreBtn && ws.moreList) {
				ws.moreBtn.addEventListener('click', function (event) {
					event.stopPropagation();
					self.wsMore(!ws.more);
				});
				document.addEventListener('click', function (event) {
					if (ws.more && !ws.moreList.contains(event.target) && !ws.moreBtn.contains(event.target)) {
						self.wsMore(false, true);
					}
				});
			}
			this.wsShellBar();
			// 0.9.1: the menu scrolls inside its panel; the picture gives way when it needs room.
			if (!ws.tshell) {
				this.wsSideFit();
				window.addEventListener('resize', function () {
					self.wsSideFit();
				});
			}
		};

		/**
		 * 0.9.1: the current entry is scrolled into view inside the menu (the page does not
		 * move). The picture keeps its 0.8.1 rule. The teacher menu: staff.js.
		 */
		App.prototype.wsSideFit = function () {
			var ws = this.ws;
			var side = ws && ws.shell ? ws.shell.querySelector('.tq-ls--side .tutor-dashboard-sidebar') : null;
			var nav = side ? side.querySelector('.tutor-dashboard-sidebar-nav') : null;
			if (!nav || !visible(side)) {
				return;
			}
			this.wsSideReveal();
		};

		App.prototype.wsSideReveal = function () {
			var ws = this.ws;
			var nav = ws && ws.shell ? ws.shell.querySelector('.tq-ls--side .tutor-dashboard-sidebar-nav') : null;
			var item = nav ? nav.querySelector('a.active, a[aria-current="page"]') : null;
			if (!item) {
				return;
			}
			var a = item.getBoundingClientRect();
			var n = nav.getBoundingClientRect();
			var bottom = n.top + nav.clientHeight;
			if (a.top >= n.top && a.bottom <= bottom) {
				return;
			}
			nav.scrollTop += Math.round(a.top - n.top - Math.max(0, (nav.clientHeight - (a.bottom - a.top)) / 2));
		};

		/** Height of the phone bar (0 when hidden): open screens stop above it. */
		App.prototype.wsShellBar = function () {
			var ws = this.ws;
			if (!ws || !ws.shellMode) {
				return;
			}
			var bar = ws.shell.querySelector('.tq-ls-phone');
			var h = bar && visible(bar) ? Math.round(bar.getBoundingClientRect().height) : 0;
			document.body.style.setProperty('--tq-ls-bar-h', h + 'px');
			if (!h && ws.more) {
				this.wsMore(false, true);
			}
			if (ws.more && ws.moreList) {
				document.body.style.setProperty('--tq-ls-more-h', Math.round(ws.moreList.getBoundingClientRect().height + 8) + 'px');
			}
		};

		/** The phone bar's "More" list. Open: the open screen ends above it (the save bar stays visible). */
		App.prototype.wsMore = function (open, quiet) {
			var ws = this.ws;
			if (!ws || !ws.shellMode || !ws.moreBtn || !ws.moreList || ws.more === !!open) {
				return;
			}
			ws.more = !!open;
			ws.moreList.hidden = !ws.more;
			ws.moreBtn.setAttribute('aria-expanded', ws.more ? 'true' : 'false');
			document.body.classList.toggle('tq-ls-more-open', ws.more);
			if (ws.more) {
				this.wsLessonsClose(true);
				this.wsShellBar();
				var first = Array.prototype.filter.call(ws.moreList.querySelectorAll('a[role="menuitem"]'), visible)[0];
				if (first) {
					first.focus();
				}
			} else {
				document.body.style.removeProperty('--tq-ls-more-h');
				if (!quiet) {
					ws.moreBtn.focus();
				}
			}
		};

		/** 0.8.0: Home learners leave the lesson for the dashboard; the work is saved first. */
		App.prototype.wsDashOn = function () {
			return !!(this.ws && this.ws.dash);
		};

		/** 0.8.0: called by work.js route(): an empty address or #tq-home goes to Home. */
		App.prototype.wsDashRoute = function (key) {
			if (!this.wsOn() || !this.ws.dash || (key && key !== 'home') || !dashRedirect(window.location.hash || '', true)) {
				return false;
			}
			this.wsLeave(true);
			return true;
		};

		/**
		 * Leaves for url (default: Home) once the work is saved. 0.8.3: after a failed save the
		 * learner may leave anyway by choosing a link again (retry = the "Try again" button).
		 */
		App.prototype.wsLeave = function (replace, url, retry) {
			var self = this;
			var ws = this.ws;
			if (!ws || !ws.dash || ws.leaving) {
				return;
			}
			var target = url || ws.dash;
			ws.leaving = true;
			this.wsQueue(true);
			this.wsFlush(true);
			var go = function () {
				document.documentElement.classList.add('tq-dash-leaving');
				if (replace) {
					window.location.replace(target);
				} else {
					window.location.assign(target);
				}
			};
			if (!this.hasUnsaved() || (ws.leaveWarned && !retry)) {
				go();
				return;
			}
			this.wsLeaveNote('saving');
			this.saveAll(false);
			this.chain.then(function () {
				if (self.hasUnsaved()) {
					ws.leaving = false;
					ws.leaveWarned = true;
					self.wsLeaveNote('failed', replace, target);
					return;
				}
				go();
			});
		};

		/** 0.8.0: "Saving your work…" or "not saved yet" with Try again, at the top of the page. */
		App.prototype.wsLeaveNote = function (state, replace, target) {
			var self = this;
			var old = document.querySelector('[data-tq-leave-note]');
			if (old && old.parentNode) {
				old.parentNode.removeChild(old);
			}
			var holder = (this.screen && this.screen.querySelector('.tq-work__inner')) || this.root;
			if (!holder) {
				return;
			}
			var note;
			if (state === 'saving') {
				note = el('p', { className: 'tq-ws-note', role: 'status', 'data-tq-leave-note': '', text: this.wsT('dashSaving') });
			} else {
				var retry = el('button', { type: 'button', className: 'tq-ws-note__retry', text: this.wsT('dashRetry'), onclick: function () {
					self.wsLeave(!!replace, target, true);
				} });
				var words = [el('span', { text: this.wsT('dashFailed') })];
				if (this.wsT('dashAnyway')) {
					words.push(el('span', { className: 'tq-ws-note__anyway', text: ' ' + this.wsT('dashAnyway') }));
				}
				note = el('div', { className: 'tq-ws-note tq-ws-note--error', role: 'alert', 'data-tq-leave-note': '' }, words.concat([retry]));
			}
			holder.insertBefore(note, holder.firstChild);
			if (state !== 'saving') {
				note.querySelector('button').focus();
			}
		};

		/** 0.8.0: called by work.js open(): remembers the work the Tool Vault was opened from. */
		App.prototype.wsBeforeOpen = function (prev, key) {
			if (!this.ws || !this.ws.dash || key !== 'vault') {
				return;
			}
			var work = function (k) {
				return !!k && (ACTIVITY_RE.test(k) || STAGE_RE.test(k) || k === 'project');
			};
			var state = window.history && window.history.state;
			var from = work(prev) && prev !== 'vault' ? prev : (prev === 'vault' ? this.ws.vaultFrom : (state && work(state.tqReturn) ? state.tqReturn : null));
			this.ws.vaultFrom = from;
			if (from && window.history && window.history.replaceState) {
				var next = {};
				if (state && typeof state === 'object') {
					Object.keys(state).forEach(function (name) {
						next[name] = state[name];
					});
				}
				next.tqReturn = from;
				window.history.replaceState(next, '', window.location.href);
			}
		};

		/** 0.8.0: the button back to the work the Tool Vault was opened from (or null). */
		App.prototype.wsVaultReturn = function () {
			var from = this.ws && this.ws.dash ? this.ws.vaultFrom : null;
			if (!from) {
				return null;
			}
			var m = /^activity-(\d+)$/.exec(from);
			var text = m ? fmt(this.wsT('returnActivity'), m[1]) : this.wsT('returnProject');
			return el('a', { className: 'tq-work__btn tq-vault__return', href: '#tq-' + from, 'data-tq-vault-return': '', onclick: function (event) {
				event.preventDefault();
				window.location.replace('#tq-' + from);
			} }, [el('span', { 'aria-hidden': 'true', text: '\u2190 ' }), text]);
		};

		/** 0.8.0: #tq-vault-start, -drive, -turn: scroll to that tool, highlight it, focus its name. */
		App.prototype.wsVaultFocus = function () {
			var want = this.vaultFocus;
			this.vaultFocus = null;
			if (!want || !this.screen) {
				return;
			}
			var card = this.screen.querySelector('[data-tq-vault-anchor="' + want + '"]');
			if (!card) {
				return;
			}
			Array.prototype.forEach.call(this.screen.querySelectorAll('.tq-vt--focus'), function (node) {
				node.classList.remove('tq-vt--focus');
			});
			card.classList.add('tq-vt--focus');
			var name = card.querySelector('.tq-vault__name');
			if (name) {
				name.setAttribute('tabindex', '-1');
				name.focus({ preventScroll: true });
			}
			if (card.scrollIntoView) {
				card.scrollIntoView({ block: 'start' });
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
			// 0.8.0: not before the activity's own saved place is restored (a focus during the first render would send its start).
			if (this.ws.places && key && !this.ws.restored[key]) {
				return;
			}
			var active = document.activeElement;
			var field = '';
			if (active && this.screen && this.screen.contains(active) && /^(INPUT|TEXTAREA|SELECT)$/.test(active.tagName) && active.id) {
				field = active.id;
			}
			var step = null;
			var turn = null;
			var v3 = !!(key && this.isV3Key && this.isV3Key(key));
			if (v3 && this.act3UI) {
				var ui = this.act3UI(key);
				step = ui.step;
				// 0.8.0: Activity 2's prediction page and trial tab (only while the setting is on).
				var def = this.ws.places && this.act3Def ? this.act3Def(key) : null;
				if (def && def.flow === 'turns') {
					turn = ui.step === 0 ? { prediction: (ui.page || 0) + 1 } : (ui.step === 1 ? { trial: (ui.trial || 0) + 1 } : null);
				}
			}
			var place = placeFor({ key: key, step: typeof step === 'number' ? step : null, field: field, v3: v3, turn: turn });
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
			this.wsHero();
			try {
				// A failed save is retried with the next place or when the page is left; nothing is shown.
				var retry = function () {
					if (ws.lastSent === json) {
						ws.lastSent = '';
					}
				};
				this.api('PUT', 'chapters/' + this.cfg.chapterId + '/position', place, !!keepalive).then(function (r) {
					// 0.8.0: a refused place (400 invalid, 409 locked activity) is not sent again.
					if (!r || (r.status !== 200 && r.status !== 400 && r.status !== 409)) {
						retry();
					}
				}, retry);
			} catch (e) {
				// Ignored: the place is a convenience, the learner's work is saved separately.
			}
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
			var head = el('div', { className: 'tq-vault__head' }, [el('div', null, [
				el('span', { className: 'tq-vault__eyebrow', text: bar.chapter ? fmt(this.wsT('vaultEyebrow'), bar.chapter) : '' }),
				title
			]), this.wsVaultReturn()]);
			var ex = extra.examples || {};
			var tools = (v.tools || []).map(function (tool, i) {
				var kind = ['when_started', 'drive', 'turn'][i] || '';
				var card = el('li', { className: 'tq-vault__tool tq-vt', 'data-tq-vault-anchor': self.ws && self.ws.dash ? vaultAnchor(kind) || null : null }, [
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
			var prompts = (extra.prompts || []).map(function (p) {
				return el('li', { className: 'tq-vt__prompt' }, el('details', null, [
					el('summary', { text: p.stage }),
					el('p', { className: 'tq-vt__idea', text: p.idea }),
					el('p', { className: 'tq-vt__question', text: p.question })
				]));
			});
			var panel = el('div', { className: 'tq-vault__panel' }, [
				el('p', { className: 'tq-vault__intro', text: v.intro || '' }),
				el('ul', { className: 'tq-vault tq-vt__grid' }, tools),
				link ? el('div', { className: 'tq-vault__actions' }, link) : null
			]);
			var thinking = prompts.length ? el('section', { className: 'tq-vault__panel tq-vt__thinking', 'aria-labelledby': 'tq-vt-thinking' }, [
				el('h3', { id: 'tq-vt-thinking', className: 'tq-vt__h3', text: this.wsT('thinkingTools') }),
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

	var api = { install: install, resolve: resolve, menuFor: menuFor, placeFor: placeFor, homeStatus: homeStatus, projectStatus: projectStatus, homeCount: homeCount, nextActivity: nextActivity, dashRedirect: dashRedirect, vaultAnchor: vaultAnchor };
	if (typeof window !== 'undefined') {
		window.TQWorkspace = api;
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = api;
	}
}());
