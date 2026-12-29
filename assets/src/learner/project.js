/*
 * Tangnest Thinking Quest — Final Project screens (0.4.0). Plain JS, no build step.
 *
 * Loaded before work.js, which calls TQProject.install(App, helpers) to add the project screens
 * to its App: the project list (#tq-project) and the seven stage screens (#tq-stage-1 … 7), with
 * the V1.5 route planner (stage 3), algorithm builder (stage 4) and experiments (stage 5).
 * Saving, submitting, Edit response, conflicts and sign-in problems use work.js's code, so the
 * stages behave like the activities. Drafts live on the server only (never localStorage or
 * IndexedDB). All text is inserted as text, never as HTML.
 */
(function () {
	'use strict';

	var STAGE_RE = /^stage-(\d+)$/;
	var ACTIVITY_KEYS = ['activity-1', 'activity-2', 'activity-3'];
	var RESULTS = ['worked', 'improve'];

	function install(App, h) {
		var el = h.el;
		var fmt = h.fmt;
		var svgEl = h.svgEl;
		var clone = h.clone;
		var isBlank = h.isBlank;
		var sizeText = h.sizeText;
		var M = window.TQCastleMap;

		function newId() {
			var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var bytes = new Uint8Array(8);
			if (window.crypto && window.crypto.getRandomValues) {
				window.crypto.getRandomValues(bytes);
			} else {
				for (var i = 0; i < 8; i++) {
					bytes[i] = Math.floor(Math.random() * 256);
				}
			}
			return Array.prototype.map.call(bytes, function (b) {
				return chars.charAt(b % chars.length);
			}).join('');
		}

		/* ---------------- Keys and content ---------------- */

		App.prototype.isStageKey = function (key) {
			return STAGE_RE.test(String(key || ''));
		};

		App.prototype.isProjectKey = function (key) {
			return key === 'project' || this.isStageKey(key);
		};

		App.prototype.projectOn = function () {
			var p = this.content && this.content.project;
			return !!(this.cfg.project && this.cfg.project.ready && p && Array.isArray(p.stages) && p.stages.length);
		};

		/** A project key that exists in the published content. */
		App.prototype.projectKeyValid = function (key) {
			return this.projectOn() && (key === 'project' || !!this.stageInfo(key));
		};

		App.prototype.stageInfo = function (key) {
			var list = (this.content && this.content.project && this.content.project.stages) || [];
			for (var i = 0; i < list.length; i++) {
				if (list[i].key === key) {
					return { data: list[i], index: i, total: list.length };
				}
			}
			return null;
		};

		/** What a stage holds, from the content: a text box, a tool, a file. */
		App.prototype.stageSpec = function (key) {
			var info = this.stageInfo(key);
			var d = info ? info.data : {};
			return {
				text: !!(d.placeholder || d.label),
				tool: d.tool || '',
				file: d.file || ''
			};
		};

		/** All three activities verified: stages can be submitted (the server checks again). */
		App.prototype.projectUnlocked = function () {
			var items = this.items;
			return ACTIVITY_KEYS.every(function (key) {
				return items[key] && items[key].status === 'verified';
			});
		};

		App.prototype.stageVerifiedCount = function () {
			var items = this.items;
			return Object.keys(items).filter(function (key) {
				return STAGE_RE.test(key) && items[key].status === 'verified';
			}).length;
		};

		/** A stage draft from the server, made safe to edit (only the stage's own fields). */
		App.prototype.stageNormalize = function (key, draft) {
			var spec = this.stageSpec(key);
			var d = draft && typeof draft === 'object' ? draft : {};
			var out = {};
			if (spec.text) {
				out.text = typeof d.text === 'string' ? d.text : '';
			}
			if (spec.tool === 'route') {
				out.route = (Array.isArray(d.route) ? d.route : []).filter(function (s) {
					return M.isValidStep(s, true);
				}).slice(0, M.LIMITS.steps).map(function (s) {
					return { k: s.k, v: s.v, c: s.c };
				});
			} else if (spec.tool === 'algorithm') {
				out.blocks = (Array.isArray(d.blocks) ? d.blocks : []).filter(function (s) {
					return M.isValidStep(s, false);
				}).slice(0, M.LIMITS.steps).map(function (s) {
					return { k: s.k, v: s.v };
				});
			} else if (spec.tool === 'experiments') {
				var seen = {};
				out.tests = (Array.isArray(d.tests) ? d.tests : []).slice(0, M.LIMITS.tests).map(function (t) {
					t = t && typeof t === 'object' ? t : {};
					var id = typeof t.id === 'string' && /^[a-z0-9]{8}$/.test(t.id) && !seen[t.id] ? t.id : newId();
					seen[id] = true;
					var a = [0, 1, 2, 3].map(function (i) {
						return Array.isArray(t.a) && typeof t.a[i] === 'string' ? t.a[i] : '';
					});
					return { id: id, a: a, r: RESULTS.indexOf(t.r) >= 0 ? t.r : '', saved: t.saved === true };
				});
			}
			return out;
		};

		/** Header texts: centre and right (V1.5 overlay title and meta). */
		App.prototype.projectHeader = function (key) {
			var p = this.t.project || {};
			if (key === 'project') {
				return [p.header, p.headerMeta];
			}
			var info = this.stageInfo(key);
			return [info ? info.data.name : '', p.stageMeta];
		};

		/* ---------------- Project list ---------------- */

		App.prototype.renderProject = function () {
			var self = this;
			var t = this.t;
			var p = t.project || {};
			var c = this.content.project;
			var unlocked = this.projectUnlocked();
			var inner = el('div', { className: 'tq-work__inner tq-proj' });

			if (this.preview) {
				inner.appendChild(el('p', { className: 'tq-work__preview', role: 'note', text: t.preview }));
			}
			inner.appendChild(el('p', { className: 'tq-proj__eyebrow', text: c.eyebrow }));
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-proj__title', tabindex: '-1' }, [
				el('span', { 'aria-hidden': 'true', text: c.icon + ' ' }),
				c.title
			]);
			this.refs.title = title;
			inner.appendChild(title);
			inner.appendChild(el('p', { className: 'tq-proj__small', text: c.intro }));
			if (!unlocked) {
				inner.appendChild(el('p', { className: 'tq-proj__notice', role: 'note', text: this.preview ? p.lockFirst : p.lockPreview }));
			}
			if (c.hint) {
				inner.appendChild(el('div', { className: 'tq-proj__hint' }, [
					el('p', { className: 'tq-proj__hint-title' }, [el('span', { 'aria-hidden': 'true', text: c.hint.icon + ' ' }), c.hint.title]),
					el('p', { className: 'tq-proj__hint-text', text: c.hint.text }),
					c.hint.link && /^https:\/\//.test(c.hint.link.url) ? el('a', { className: 'tq-proj__hint-link', href: c.hint.link.url, target: '_blank', rel: 'noopener' }, [
						c.hint.link.label + ' ↗',
						el('span', { className: 'tq-work__sr', text: ' ' + t.newTab })
					]) : null
				]));
			}
			var cards = p.cardStates || {};
			inner.appendChild(el('ul', { className: 'tq-proj__grid' }, c.stages.map(function (stage, i) {
				var item = self.items[stage.key];
				var status = item ? item.status : 'draft';
				var name = (i + 1) + '. ' + stage.name;
				return el('li', { className: 'tq-proj__stage' }, [
					el('h3', { className: 'tq-proj__stage-name', text: name }),
					el('p', { className: 'tq-proj__stage-text', text: stage.description }),
					el('span', { className: 'tq-work__pill tq-proj__pill tq-work__pill--' + status, text: cards[status] || '' }),
					el('div', { className: 'tq-proj__stage-open' }, el('button', {
						type: 'button',
						className: 'tq-work__btn tq-work__btn--sm',
						'aria-label': p.openStage + ' ' + name,
						text: p.openStage,
						onclick: function () {
							self.goTo(stage.key);
						}
					}))
				]);
			})));
			var verified = this.stageVerifiedCount();
			inner.appendChild(el('section', { className: 'tq-proj__panel', 'aria-labelledby': 'tq-proj-progress' }, [
				el('h3', { className: 'tq-proj__panel-title', id: 'tq-proj-progress', text: p.progressTitle }),
				el('p', { className: 'tq-proj__small', text: fmt(p.progressLine, verified, p.notApproved) }),
				el('p', { className: 'tq-proj__small', text: p.progressNote })
			]));
			return inner;
		};

		/* ---------------- Stage screen ---------------- */

		App.prototype.renderStage = function (key) {
			var self = this;
			var t = this.t;
			var p = t.project || {};
			var info = this.stageInfo(key);
			var s = info.data;
			var spec = this.stageSpec(key);
			var item = this.items[key];
			var e = this.editFor(key);
			var unlocked = this.projectUnlocked();
			// 0.9.0: with step reviews a stage cannot change while the project is locked.
			var locked = !this.preview && !!item && (!this.isEditable(item) || this.stageStepLocked(key));
			var inner = el('div', { className: 'tq-work__inner tq-proj tq-proj--stage' });

			var rail = el('nav', { className: 'tq-work__nav tq-proj__rail' }, [
				el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: p.allStages, onclick: function () {
					self.goTo('project');
				} }),
				locked ? this.nextStageButton(key, 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan') : null
			]);
			inner.appendChild(rail);
			if (this.preview) {
				inner.appendChild(el('p', { className: 'tq-work__preview', role: 'note', text: t.preview }));
			}

			// Notices: submitted in another tab, text that was not saved.
			if (e.notice === 'lockedElsewhere') {
				inner.appendChild(el('p', { className: 'tq-work__notice', role: 'status', text: t.lockedElsewhere }));
			}
			if (item && item.status === 'submitted') {
				var done = el('h3', { className: 'tq-proj__success-title', tabindex: '-1', text: fmt(p.submitted, s.name) });
				this.refs.banner = done;
				inner.appendChild(el('div', { className: 'tq-proj__success', role: 'status' }, [
					el('div', { className: 'tq-proj__success-icon', 'aria-hidden': 'true', text: '✅' }),
					done,
					el('p', { text: p.waiting }),
					el('p', { className: 'tq-proj__success-small', text: p.reviewNow })
				]));
			} else if (item && (item.status === 'verified' || item.status === 'revision') && !this.stepDecided(item)) {
				// 0.5.0: work.js's V1.5 feedback box, with the teacher's latest comment.
				inner.appendChild(this.feedbackBox(item, 'tq-proj__success', 'tq-proj__success-title'));
			}
			var stepBox = item && this.stepPanel ? this.stepPanel(item) : null; // 0.9.0
			if (stepBox) {
				inner.appendChild(stepBox);
			}
			var earlier = item && this.earlierComments ? this.earlierComments(item) : null;
			if (earlier) {
				inner.appendChild(earlier);
			}
			if (e.unsaved) {
				var boxId = 'tq-unsaved-' + key;
				var box = el('textarea', { id: boxId, className: 'tq-work__text tq-work__text--readonly', rows: '6', readonly: true });
				box.value = this.stageUnsavedText(key, e.unsaved);
				inner.appendChild(el('div', { className: 'tq-work__unsaved' }, [el('label', { className: 'tq-work__label', 'for': boxId, text: t.unsavedBox }), box]));
			}

			inner.appendChild(el('p', { className: 'tq-proj__eyebrow', text: fmt(p.stageOf, info.index + 1, info.total) }));
			var title = el('h2', { id: 'tq-work-title', className: 'tq-work__title tq-proj__title', tabindex: '-1', text: s.name });
			this.refs.title = title;
			inner.appendChild(title);
			inner.appendChild(el('div', { className: 'tq-proj__desc', text: s.description }));
			if (!unlocked) {
				inner.appendChild(el('p', { className: 'tq-proj__notice', role: 'note', text: p.stageLock }));
			}

			var work = el('div', { className: 'tq-proj__work' });
			var tool = el('div', { className: 'tq-proj__tool' });
			work.appendChild(tool);
			if (spec.tool === 'route' || spec.tool === 'algorithm') {
				tool.appendChild(this.builder(key, spec.tool === 'route', locked));
			} else if (spec.tool === 'experiments') {
				tool.appendChild(this.experiments(key, locked));
			}
			if (spec.text) {
				var areaId = 'tq-stage-text-' + key;
				var area = el('textarea', {
					id: areaId,
					className: 'tq-work__text tq-proj__text', // V1.5: 94px high (min-height).
					rows: '2',
					maxlength: '5000',
					placeholder: s.placeholder || '',
					readonly: locked || null
				});
				area.value = e.values.text || '';
				area.addEventListener('input', function () {
					e.values.text = area.value;
					self.onEdit(key);
				});
				this.refs.answer0 = area;
				work.appendChild(el('label', { className: 'tq-proj__label', 'for': areaId, text: s.label || '' }));
				work.appendChild(area);
			}
			if (spec.file) {
				var final = spec.file === 'final';
				var fileBox = this.fileBox(key, final ? { head: p.finalHead, intro: p.finalIntro, accept: (this.cfg.files || {}).finalAccept, icon: '' } : null);
				if (fileBox) {
					work.appendChild(fileBox);
				}
			}
			inner.appendChild(work);

			if (!this.preview && item) {
				inner.appendChild(this.stageSaveBar(key, locked, unlocked, s));
			}
			return inner;
		};

		App.prototype.nextStageButton = function (key, className) {
			var self = this;
			var p = this.t.project || {};
			var info = this.stageInfo(key);
			var isLast = info.index === info.total - 1;
			return el('button', { type: 'button', className: className, text: isLast ? this.t.overview : p.nextStage, onclick: function () {
				if (isLast) {
					self.close(false);
				} else {
					self.goTo(self.content.project.stages[info.index + 1].key);
				}
			} });
		};

		/** V1.5 save bar: status pill; All stages, Save draft, Submit (or Edit response and Next). */
		App.prototype.stageSaveBar = function (key, locked, unlocked, stage) {
			var self = this;
			var t = this.t;
			var p = t.project || {};
			var item = this.items[key];
			var status = el('p', { className: 'tq-work__status', role: 'status', 'aria-live': 'polite' });
			var message = el('p', { className: 'tq-work__message', 'aria-live': 'polite' });
			var retry = el('button', { type: 'button', className: 'tq-work__btn', text: t.tryAgain, hidden: true, onclick: function () {
				self.tryAgain(key);
			} });
			var pill = el('span', { className: 'tq-work__pill' });
			this.refs.status = status;
			this.refs.message = message;
			this.refs.retry = retry;
			this.refs.pill = pill;
			var bar = el('div', { className: 'tq-work__savebar tq-proj__savebar' }, [el('div', { className: 'tq-work__savestate' }, [pill, status]), message]);
			var actions = el('div', { className: 'tq-work__actions' }, [
				retry,
				el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: p.allShort, onclick: function () {
					self.goTo('project');
				} })
			]);
			if (locked) {
				if (item.status === 'submitted' && !this.stepDecided(item)) {
					var edit = el('button', { type: 'button', className: 'tq-work__btn', text: p.editResponse });
					edit.addEventListener('click', function () {
						self.confirmEdit(key, edit);
					});
					actions.appendChild(edit);
				} else if (item.status === 'verified') {
					actions.appendChild(el('span', { className: 'tq-proj__reviewed', text: p.lockedReview }));
				}
				actions.appendChild(this.nextStageButton(key, 'tq-work__btn tq-work__btn--cyan'));
			} else {
				this.refs.saveBtn = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--secondary', text: t.saveDraft, disabled: !!this.busy, onclick: function () {
					var e = self.editFor(key);
					e.dirty = true;
					e.version++;
					self.save(key);
				} });
				this.refs.submitBtn = el('button', {
					type: 'button',
					className: 'tq-work__btn tq-work__btn--cyan',
					text: stage.submit || p.submitStage,
					disabled: !unlocked || !!this.busy,
					'data-tq-keep-disabled': unlocked ? null : '1',
					onclick: function () {
						self.submit(key);
					}
				});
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
		 * Before a submit: the V1.5 checks, in V1.5 order. Returns true when the stage can be sent;
		 * otherwise shows the V1.5 message in the save bar and focuses the place to fix.
		 */
		App.prototype.stageCheck = function (key) {
			var p = this.t.project || {};
			var spec = this.stageSpec(key);
			var e = this.editFor(key);
			var v = e.values;
			var item = this.items[key];
			var problem = '';
			var focus = null;
			if (!this.projectUnlocked()) {
				problem = p.stageLock;
			} else if (spec.text && isBlank(v.text)) {
				problem = p.needText;
				focus = this.refs.answer0;
			} else if (spec.tool === 'route' && !(v.route || []).some(function (s) {
				return s.k < 2;
			})) {
				problem = p.needRoute;
				focus = this.refs.toolFocus;
			} else if (spec.tool === 'algorithm' && !(v.blocks || []).length) {
				problem = p.needBlocks;
				focus = this.refs.toolFocus;
			} else if (spec.tool === 'experiments' && (!(v.tests || []).length || v.tests.some(function (test) {
				return !test.saved || !testComplete(test);
			}))) {
				problem = p.needTests;
				focus = this.refs.toolFocus;
			} else if (e.fileBusy || Object.keys(e.slotBusy || {}).length) {
				problem = p.needWait;
			} else if (spec.file === 'final' && !(item && item.file)) {
				problem = p.needFile;
				focus = this.refs.fileInput;
			}
			if (!problem) {
				return true;
			}
			e.stageMsg = problem;
			this.setState(key, 'stageNeed');
			if (focus && !focus.disabled) {
				focus.focus();
			}
			return false;
		};

		/** The server refused a submit with 422: the V1.5 message for the first missing field. */
		App.prototype.stageInvalid = function (key, fields) {
			var p = this.t.project || {};
			var list = (fields || []).join(' ');
			var msg = this.t.invalid;
			if (/(^| )file( |$)/.test(list)) {
				msg = p.needFile;
			} else if (/response\.text/.test(list)) {
				msg = p.needText;
			} else if (/response\.route/.test(list)) {
				msg = p.needRoute;
			} else if (/response\.blocks/.test(list)) {
				msg = p.needBlocks;
			} else if (/response\.tests/.test(list)) {
				msg = p.needTests;
			}
			this.editFor(key).stageMsg = msg;
			this.setState(key, 'stageNeed');
		};

		App.prototype.stageUnsavedText = function (key, values) {
			var p = this.t.project || {};
			var lines = [];
			var info = this.stageInfo(key);
			if (typeof values.text === 'string') {
				lines.push((info.data.label || '') + '\n' + values.text);
			}
			(values.route || values.blocks || []).forEach(function (s, j) {
				lines.push((j + 1) + '. ' + stepText(p, s));
			});
			(values.tests || []).forEach(function (test, j) {
				lines.push(fmt(p.testN, j + 1) + '\n' + (p.prompts || []).map(function (q, i) {
					return q + '\n' + (test.a[i] || '');
				}).join('\n'));
			});
			return lines.join('\n\n');
		};

		/* ---------------- Castle map (V1.5 drawing) ---------------- */

		function stepText(p, s) {
			var moves = p.moves || [];
			if (s.k === 4) {
				return moves[4] || '';
			}
			return (moves[s.k] || '') + ' ' + s.v + (s.k < 2 ? ' ' + p.mm : '°');
		}

		function testComplete(test) {
			if (RESULTS.indexOf(test.r) < 0) {
				return false;
			}
			return [0, 1, 2, 3].every(function (i) {
				return (i === 3 && test.r === 'worked') || !isBlank(test.a[i]);
			});
		}

		App.prototype.castleMap = function (route, grid) {
			var p = this.t.project || {};
			var res = M.run(route);
			var svg = svgEl('svg', { 'class': 'tq-proj__castle', viewBox: '-65 -65 2130 2130', role: 'img', 'aria-label': fmt(p.mapLabel, res.visits) });
			var defs = svgEl('defs');
			var pattern = svgEl('pattern', { id: 'tq-proj-squares', width: 100, height: 100, patternUnits: 'userSpaceOnUse' });
			pattern.appendChild(svgEl('path', { d: 'M100 0H0V100', fill: 'none', stroke: '#c3d9e5', 'stroke-width': 4 }));
			defs.appendChild(pattern);
			svg.appendChild(defs);
			svg.appendChild(svgEl('rect', { width: M.SIZE, height: M.SIZE, fill: grid ? 'url(#tq-proj-squares)' : '#ffffff', stroke: '#c72f39', 'stroke-width': 28 }));
			M.CASTLES.forEach(function (castle) {
				var w = castle[2];
				var g = svgEl('g', { transform: 'translate(' + (castle[0] - w / 2) + ' ' + (castle[1] - w / 2) + ')' });
				g.appendChild(svgEl('rect', { width: w, height: w, rx: 13, fill: '#ffcf28', stroke: '#dfa50c', 'stroke-width': 7 }));
				g.appendChild(svgEl('path', { d: 'M0 0L' + (w / 2) + ' ' + (w / 2) + 'L' + w + ' 0', fill: '#ffe87a' }));
				if (w > 250) {
					g.appendChild(svgEl('path', { d: 'M0 ' + (w / 2) + 'h' + w + 'M' + (w / 2) + ' 0v' + w, stroke: '#ffffff', 'stroke-width': 24 }));
				}
				svg.appendChild(g);
			});
			svg.appendChild(svgEl('circle', { cx: M.START.x, cy: M.START.y, r: 80, fill: '#e0fffc', stroke: '#00807b', 'stroke-width': 9, 'stroke-dasharray': '15 7' }));
			res.segments.forEach(function (seg) {
				var attrs = { d: 'M' + seg.x1 + ' ' + seg.y1 + 'L' + seg.x2 + ' ' + seg.y2, stroke: M.COLOURS[seg.c], 'stroke-width': 14 };
				if (seg.reverse) {
					attrs['stroke-dasharray'] = '26 12';
				}
				svg.appendChild(svgEl('path', attrs));
			});
			var text = svgEl('g', { 'text-anchor': 'middle', 'font-size': 54, 'font-weight': 800 });
			var start = svgEl('text', { x: M.START.x, y: 1900, fill: '#087577' });
			start.textContent = p.mapStart;
			text.appendChild(start);
			var labels = svgEl('g', { stroke: '#ffffff', 'stroke-width': 13, 'paint-order': 'stroke' });
			res.labels.forEach(function (label) {
				var node = svgEl('text', { x: label.x, y: label.y, fill: M.COLOURS[label.c] });
				node.textContent = label.kind === 'drive' ? label.v + ' ' + p.mm : (label.left ? '↶' : '↷') + label.v + '°';
				labels.appendChild(node);
			});
			text.appendChild(labels);
			var robot = svgEl('g', { transform: 'translate(' + res.x + ' ' + res.y + ') rotate(' + res.heading + ')' });
			robot.appendChild(svgEl('rect', { x: -61, y: -54, width: 122, height: 116, rx: 24, fill: '#132241' }));
			robot.appendChild(svgEl('path', { d: 'M0 -120L-49 -60H49Z', fill: '#00868c' }));
			robot.appendChild(svgEl('path', { d: 'M-24 -15v30M24 -15v30', stroke: '#06d5d9', 'stroke-width': 18 }));
			text.appendChild(robot);
			res.marks.forEach(function (mark) {
				text.appendChild(svgEl('circle', { cx: mark.x, cy: mark.y, r: 57, fill: M.COLOURS[mark.c], stroke: '#ffffff', 'stroke-width': 7 }));
				var n = svgEl('text', { x: mark.x, y: mark.y + 22, fill: '#ffffff' });
				n.textContent = String(mark.n);
				text.appendChild(n);
			});
			svg.appendChild(text);
			var where = res.out ? p.mapOut : (res.fromStart < 0.1 ? p.mapAtStart : fmt(p.mapFrom, Math.round(res.fromStart)));
			var status = el('p', { className: 'tq-proj__small tq-proj__mapstatus' }, [
				fmt(p.mapStatus, Math.round(res.heading), res.visits),
				el('br'),
				where + ' · ' + p.mapDashed
			]);
			return [svg, status];
		};

		/** The steps as V1.5 command rows. edit: buttons to change them (onAction(j, a)). */
		App.prototype.stepList = function (list, edit, onAction) {
			var p = this.t.project || {};
			var actions = p.stepActions || [];
			if (!list.length) {
				return el('p', { className: 'tq-proj__small', text: p.noSteps });
			}
			return el('ol', { className: 'tq-proj__steps' }, list.map(function (s, j) {
				var colour = s.c !== undefined ? M.COLOURS[s.c] : (s.k < 2 ? '#0878ba' : '#8156c4');
				var row = el('li', { className: 'tq-proj__command' }, el('b', { text: (j + 1) + '. ' + stepText(p, s) }));
				row.style.borderLeftColor = colour;
				if (edit) {
					row.appendChild(el('div', { className: 'tq-proj__command-tools' }, [p.stepEdit, '↑', '↓', '×'].map(function (label, a) {
						return el('button', {
							type: 'button',
							className: 'tq-proj__tiny tq-proj__tiny--step',
							text: label,
							'aria-label': fmt(p.stepLabel, actions[a] || '', j + 1),
							disabled: (j === 0 && a === 1) || (j === list.length - 1 && a === 2),
							onclick: function () {
								onAction(j, a);
							}
						});
					})));
				}
				return row;
			}));
		};

		/* ---------------- Route planner (stage 3) and algorithm builder (stage 4) ---------------- */

		App.prototype.builder = function (key, plan, locked) {
			var self = this;
			var p = this.t.project || {};
			var e = this.editFor(key);
			var field = plan ? 'route' : 'blocks';
			if (!Array.isArray(e.values[field])) {
				e.values[field] = [];
			}
			var list = e.values[field];
			var base = 'tq-build-' + key;
			var edit = -1;
			var chosen = 0;
			var colour = plan ? list.filter(function (s) {
				return s.k === 4;
			}).length % M.LIMITS.colours : undefined;
			var history = [];

			var drawing = el('div', { className: 'tq-proj__drawing' });
			var grid = el('input', { type: 'checkbox', id: base + '-grid', checked: true });
			var steps = el('div', { className: 'tq-proj__stack' });
			var msg = el('p', { className: 'tq-work__message tq-proj__msg', 'aria-live': 'polite' });

			function route() {
				// Stage 4 shows the stage 3 pathway (V1.5).
				var source = plan ? list : (self.editFor('stage-3').values.route || []);
				return source.filter(function (s) {
					return M.isValidStep(s, true);
				});
			}

			function draw() {
				drawing.textContent = '';
				self.castleMap(route(), grid.checked).forEach(function (node) {
					drawing.appendChild(node);
				});
			}
			grid.addEventListener('change', draw);

			var left = el('div', { className: 'tq-proj__split-col' }, [
				el('h3', { className: 'tq-proj__h3', text: plan ? p.drawPath : p.savedPath }),
				drawing,
				el('label', { className: 'tq-proj__check', 'for': base + '-grid' }, [grid, ' ' + p.grid]),
				el('p', { className: 'tq-proj__small', text: p.mapNote })
			]);
			var right = el('div', { className: 'tq-proj__split-col' }, [el('h3', { className: 'tq-proj__h3', text: plan ? p.routeControls : p.instructions })]);

			var moveButtons = [];
			var amount;
			var unit;
			var ink;
			var add;
			var undo;

			function pick(k, v) {
				chosen = k;
				moveButtons.forEach(function (b, i) {
					b.setAttribute('aria-pressed', i === k ? 'true' : 'false');
				});
				amount.hidden = k === 4;
				unit.textContent = k < 2 ? p.mm : (k === 4 ? p.stopHere : p.degrees);
				amount.value = String(v !== undefined ? v : (k < 2 ? 100 : 90));
				if (ink) {
					ink.value = String(colour);
				}
				add.textContent = edit >= 0 ? p.update : (k === 4 ? p.markVisit : p.add);
			}

			function paint() {
				draw();
				steps.textContent = '';
				steps.appendChild(self.stepList(list, !locked, function (j, a) {
					var s = list[j];
					if (a === 0) {
						edit = j;
						if (plan) {
							colour = s.c;
						}
						pick(s.k, s.k === 4 ? undefined : s.v);
						amount.focus();
						return;
					}
					history.push(clone(list));
					if (a === 3) {
						list.splice(j, 1);
					} else {
						list.splice(j + (a === 1 ? -1 : 1), 0, list.splice(j, 1)[0]);
					}
					finish();
				}));
				if (undo) {
					undo.disabled = !history.length && !list.length;
				}
			}

			function finish() {
				edit = -1;
				msg.textContent = '';
				self.onEdit(key);
				pick(0);
				paint();
			}

			if (!locked) {
				var moves = (p.moves || []).slice(0, plan ? 5 : 4);
				moveButtons = moves.map(function (label, k) {
					return el('button', { type: 'button', className: 'tq-proj__tiny', 'aria-pressed': 'false', text: label, onclick: function () {
						pick(k);
					} });
				});
				this.refs.toolFocus = moveButtons[0];
				amount = el('input', { type: 'number', id: base + '-amount', className: 'tq-proj__amount', min: '1', step: '1', inputmode: 'numeric', 'aria-label': p.amount });
				unit = el('b', { className: 'tq-proj__unit' });
				if (plan) {
					ink = el('select', { className: 'tq-proj__select', 'aria-label': p.lineColour }, (p.colours || []).map(function (name, i) {
						return el('option', { value: String(i), text: name });
					}));
					ink.addEventListener('change', function () {
						colour = Number(ink.value);
					});
				}
				add = el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan', onclick: function () {
					var k = chosen;
					var v = M.amount(k, amount.value);
					if (v === null) {
						msg.textContent = k < 2 ? p.limitDrive : p.limitTurn;
						amount.focus();
						return;
					}
					if (edit < 0 && list.length >= M.LIMITS.steps) {
						msg.textContent = p.stepsFull;
						return;
					}
					history.push(clone(list));
					var step = plan ? { k: k, v: v, c: colour } : { k: k, v: v };
					if (edit < 0) {
						list.push(step);
					} else {
						list[edit] = step;
					}
					if (plan && k === 4) {
						colour = (colour + 1) % M.LIMITS.colours;
					}
					finish();
					steps.scrollTop = steps.scrollHeight;
				} });
				undo = el('button', { type: 'button', className: 'tq-proj__tiny', text: p.undo, onclick: function () {
					if (history.length) {
						list.splice.apply(list, [0, list.length].concat(history.pop()));
					} else {
						list.pop();
					}
					finish();
				} });
				var reset = el('button', { type: 'button', className: 'tq-proj__tiny', text: p.reset, onclick: function () {
					self.openDialog({
						text: p.clearSteps,
						opener: reset,
						buttons: [
							{ label: self.t.cancel, action: function () {} },
							{ label: p.ok, primary: true, action: function () {
								history.push(clone(list));
								list.length = 0;
								finish();
							} }
						]
					});
				} });
				right.appendChild(el('div', { className: 'tq-proj__row tq-proj__moves', role: 'group', 'aria-label': plan ? p.routeControls : p.instructions }, moveButtons));
				right.appendChild(el('div', { className: 'tq-proj__row' }, [amount, unit, ink, add]));
				right.appendChild(el('div', { className: 'tq-proj__row' }, [undo, reset]));
				right.appendChild(msg);
			}
			right.appendChild(steps);
			paint();
			if (!locked) {
				pick(0);
			}
			return el('div', { className: 'tq-proj__split' }, [left, right]);
		};

		/* ---------------- Experiments (stage 5) ---------------- */

		App.prototype.experiments = function (key, locked) {
			var self = this;
			var p = this.t.project || {};
			var e = this.editFor(key);
			if (!Array.isArray(e.values.tests)) {
				e.values.tests = [];
			}
			var host = el('div', { className: 'tq-proj__tests' });
			this.refs.tests = host;
			var algorithm = (this.editFor('stage-4').values.blocks || []).filter(function (s) {
				return M.isValidStep(s, false);
			});
			var details = el('details', { className: 'tq-proj__details' }, [
				el('summary', { text: p.seeAlgorithm }),
				this.stepList(algorithm, false)
			]);
			var wrap = el('div', null, [
				el('div', { className: 'tq-proj__tip' }, [
					el('p', { className: 'tq-proj__tip-title', text: p.tipTitle }),
					el('p', { className: 'tq-proj__tip-text', text: p.tipText })
				]),
				details,
				host
			]);
			this.paintTests(key, locked);
			return wrap;
		};

		App.prototype.paintTests = function (key, locked, focusIndex) {
			var self = this;
			var t = this.t;
			var p = t.project || {};
			var host = this.refs.tests;
			if (!host || this.current !== key) {
				return;
			}
			if (locked === undefined) {
				var it = this.items[key];
				locked = !this.preview && !!it && !this.isEditable(it);
			}
			var e = this.editFor(key);
			var tests = e.values.tests;
			var item = this.items[key];
			var files = (item && item.files) || {};
			e.slotBusy = e.slotBusy || {};
			e.slotMsg = e.slotMsg || {};
			host.textContent = '';
			var focusTarget = null;
			this.refs.toolFocus = null;

			tests.forEach(function (test, j) {
				var slot = 'x-' + test.id;
				var file = files[slot];
				if (locked || test.saved) {
					var result = test.r === 'worked' ? p.worked : (test.r === 'improve' ? p.improve : p.testDraft);
					var card = el('article', { className: 'tq-proj__trial' }, [el('h4', { className: 'tq-proj__trial-head', tabindex: '-1', text: fmt(p.testHead, j + 1, result) })]);
					(p.prompts || []).forEach(function (q, i) {
						card.appendChild(el('p', null, [el('b', { text: q }), el('br'), test.a[i] || p.noChange]));
					});
					var row = el('div', { className: 'tq-proj__row' });
					if (file) {
						row.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: fmt(p.download, file.name), onclick: function () {
							self.openFile(key, file);
						} }));
					}
					if (!locked) {
						row.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: p.editTest, onclick: function () {
							test.saved = false;
							self.onEdit(key);
							self.paintTests(key, false, j);
						} }));
					}
					if (row.childNodes.length) {
						card.appendChild(row);
					}
					if (j === focusIndex) {
						focusTarget = card.firstChild;
					}
					host.appendChild(card);
					return;
				}

				var box = el('div', { className: 'tq-proj__trial' });
				var head = el('h4', { className: 'tq-proj__trial-title', tabindex: '-1', text: fmt(p.testN, j + 1) });
				box.appendChild(head);
				(p.prompts || []).forEach(function (q, i) {
					var id = 'tq-test-' + test.id + '-' + i;
					var area = el('textarea', { id: id, className: 'tq-work__text tq-proj__trial-text', rows: '2', maxlength: '5000', placeholder: (p.promptHints || [])[i] || '' });
					area.value = test.a[i] || '';
					area.addEventListener('input', function () {
						test.a[i] = area.value;
						self.onEdit(key);
					});
					box.appendChild(el('label', { className: 'tq-proj__trial-label', 'for': id, text: q }));
					box.appendChild(area);
					if (!self.refs.toolFocus) {
						self.refs.toolFocus = area;
					}
				});
				var select = el('select', { className: 'tq-proj__select', 'aria-label': p.result }, [
					el('option', { value: '', text: p.chooseResult }),
					el('option', { value: 'worked', text: p.worked }),
					el('option', { value: 'improve', text: p.improve })
				]);
				select.value = test.r || '';
				select.addEventListener('change', function () {
					test.r = select.value;
					self.onEdit(key);
				});
				box.appendChild(select);
				box.appendChild(self.slotBox(key, test, file, e));
				var msg = el('p', { className: 'tq-work__message tq-proj__msg', 'aria-live': 'polite' });
				box.appendChild(msg);
				box.appendChild(el('div', { className: 'tq-proj__row' }, [
					el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm tq-work__btn--cyan', text: p.saveTest, onclick: function () {
						if (e.slotBusy[slot] || !testComplete(test)) {
							msg.textContent = p.testIncomplete;
							return;
						}
						test.saved = true;
						self.onEdit(key);
						self.paintTests(key, false, j);
					} }),
					el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: p.removeTest, onclick: function (event) {
						self.openDialog({
							text: p.removeAsk,
							opener: event.currentTarget,
							buttons: [
								{ label: t.cancel, action: function () {} },
								{ label: p.ok, primary: true, action: function () {
									var index = tests.indexOf(test);
									if (index >= 0) {
										tests.splice(index, 1);
									}
									if (files[slot]) {
										self.removeSlot(key, slot);
									}
									self.onEdit(key);
									self.paintTests(key, false);
								} }
							]
						});
					} })
				]));
				if (j === focusIndex) {
					focusTarget = head;
				}
				host.appendChild(box);
			});

			if (!locked && !this.preview) {
				host.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-proj__addtest', text: p.addTest, onclick: function () {
					if (tests.length >= M.LIMITS.tests) {
						return;
					}
					tests.push({ id: newId(), a: ['', '', '', ''], r: '', saved: false });
					self.onEdit(key);
					self.paintTests(key, false, tests.length - 1);
				}, disabled: tests.length >= M.LIMITS.tests }));
				if (tests.length >= M.LIMITS.tests) {
					host.appendChild(el('p', { className: 'tq-proj__small', text: p.testsFull }));
				}
				if (!this.refs.toolFocus) {
					this.refs.toolFocus = host.lastChild;
				}
			} else if (this.preview && !tests.length) {
				host.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-proj__addtest', text: p.addTest, disabled: true }));
			}
			if (focusTarget) {
				focusTarget.focus();
			}
		};

		/** "Optional evidence": one file per experiment (projects and screenshots). */
		App.prototype.slotBox = function (key, test, file, e) {
			var self = this;
			var t = this.t;
			var p = t.project || {};
			var files = this.cfg.files || {};
			var slot = 'x-' + test.id;
			var id = 'tq-slot-' + test.id;
			var busy = e.slotBusy[slot];
			var box = el('div', { className: 'tq-proj__slot' });
			box.appendChild(el('p', { className: 'tq-proj__slot-head' }, [p.optional + ' · ', file ? file.name : '']));
			if (!files.ready || this.preview) {
				return box;
			}
			var input = el('input', { type: 'file', id: id, className: 'tq-work__file tq-proj__slot-file', accept: files.accept || '', disabled: !!busy || !this.canSave(key) });
			input.addEventListener('change', function () {
				var chosen = input.files && input.files[0];
				input.value = '';
				if (chosen) {
					self.uploadSlot(key, slot, chosen);
				}
			});
			box.appendChild(el('label', { className: 'tq-work__sr', 'for': id, text: t.fileLabel + ' · ' + fmt(p.testN, '') }));
			box.appendChild(input);
			var state = el('div', { className: 'tq-work__filestate', role: 'status', 'aria-live': 'polite' });
			if (busy) {
				state.appendChild(el('span', { className: 'tq-work__filenote', text: busy === 'remove' ? t.fileRemoving : t.fileUploading }));
			} else if (file) {
				state.appendChild(el('button', { type: 'button', className: 'tq-work__filename', 'aria-label': fmt(t.fileOpenLabel, file.name), onclick: function () {
					self.openFile(key, file);
				} }, [
					el('span', { 'aria-hidden': 'true', text: file.type === 'image' ? '🖼️ ' : '🤖 ' }),
					el('span', { className: 'tq-work__filetext', text: file.name }),
					el('span', { className: 'tq-work__filesize', text: ' · ' + sizeText(file.size) })
				]));
				state.appendChild(el('button', { type: 'button', className: 'tq-work__btn tq-work__btn--sm', text: t.fileRemove, 'aria-label': fmt(t.fileRemoveLabel, file.name), onclick: function () {
					self.removeSlot(key, slot);
				} }));
			}
			box.appendChild(state);
			if (e.slotMsg[slot]) {
				box.appendChild(el('p', { className: 'tq-work__message tq-work__message--on', text: e.slotMsg[slot] }));
			}
			return box;
		};

		App.prototype.uploadSlot = function (key, slot, file) {
			var self = this;
			var t = this.t;
			var e = this.editFor(key);
			var max = (this.cfg.files && this.cfg.files.maxBytes) || 5242880;
			e.slotBusy = e.slotBusy || {};
			e.slotMsg = e.slotMsg || {};
			if (!this.canSave(key) || e.slotBusy[slot]) {
				return;
			}
			var problem = h.fileProblem(file, max, ['project', 'image']);
			e.slotMsg[slot] = problem === 'type' ? t.fileType : (problem === 'size' ? fmt(t.fileTooBig, sizeText(max)) : (problem === 'empty' ? t.fileEmpty : ''));
			if (!problem && this.authProblem) {
				e.slotMsg[slot] = this.authProblem === 'other' ? t.otherUser : t.signIn;
			}
			if (e.slotMsg[slot]) {
				this.paintTests(key);
				return;
			}
			e.slotBusy[slot] = 'upload';
			this.paintTests(key);
			this.enqueue(function () {
				var item = self.items[key];
				var form = new FormData();
				form.append('lock_version', String(item.lock_version));
				form.append('slot', slot);
				form.append('file', file, file.name);
				return self.sendForm('items/' + item.id + '/file', form).then(function (r) {
					self.afterSlot(key, slot, r);
				}, function () {
					e.slotMsg[slot] = t.fileOffline;
				});
			}).then(function () {
				delete e.slotBusy[slot];
				self.paintTests(key);
			});
		};

		App.prototype.removeSlot = function (key, slot) {
			var self = this;
			var e = this.editFor(key);
			e.slotBusy = e.slotBusy || {};
			e.slotMsg = e.slotMsg || {};
			if (!this.canSave(key) || e.slotBusy[slot]) {
				return;
			}
			e.slotBusy[slot] = 'remove';
			e.slotMsg[slot] = '';
			this.paintTests(key);
			this.enqueue(function () {
				var item = self.items[key];
				var path = 'items/' + item.id + '/file?lock_version=' + encodeURIComponent(item.lock_version) + '&slot=' + encodeURIComponent(slot);
				return self.api('DELETE', path).then(function (r) {
					self.afterSlot(key, slot, r);
				}, function () {
					e.slotMsg[slot] = self.t.fileOffline;
				});
			}).then(function () {
				delete e.slotBusy[slot];
				self.paintTests(key);
			});
		};

		/** Answer to a slot upload or remove: work.js's afterFile() handles every case. */
		App.prototype.afterSlot = function (key, slot, r) {
			var e = this.editFor(key);
			this.afterFile(key, r);
			e.slotMsg[slot] = e.fileMsg || '';
			e.fileMsg = '';
		};
	}

	window.TQProject = { install: install };
}());
