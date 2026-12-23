/* Tangnest Thinking Quest — test panel (Phase 1 checks plus the 0.3.0 activity check). Plain JS, no build step. */
(function () {
	'use strict';

	function format(text, value) {
		return String(text).replace('%s', String(value));
	}

	function addLine(panel, cfg, label, status, message, ok) {
		var list = panel.querySelector('.tq-test-panel__output');
		if (!list) {
			return;
		}
		var item = document.createElement('li');
		item.className = ok === true ? 'tq-ok' : (ok === false ? 'tq-bad' : '');
		var statusText = status ? format(cfg.i18n.status, status) + ' — ' : '';
		item.textContent = label + ': ' + statusText + message;
		list.appendChild(item);
	}

	function rest(cfg, method, path, body, withNonce) {
		var headers = { 'Accept': 'application/json' };
		if (body) {
			headers['Content-Type'] = 'application/json';
		}
		if (withNonce) {
			headers['X-WP-Nonce'] = cfg.restNonce;
		}
		return fetch(cfg.restUrl + path, {
			method: method,
			credentials: 'same-origin',
			cache: 'no-store',
			headers: headers,
			body: body ? JSON.stringify(body) : undefined
		}).then(function (response) {
			return response.json().catch(function () {
				return null;
			}).then(function (json) {
				return { status: response.status, json: json };
			});
		});
	}

	var tests = {
		'read-chapter': function (cfg, panel, label) {
			return rest(cfg, 'GET', 'chapters/' + cfg.chapterId, null, true).then(function (r) {
				if (r.status === 200) {
					addLine(panel, cfg, label, r.status, cfg.i18n.chapterAllowed, true);
				} else {
					addLine(panel, cfg, label, r.status, cfg.i18n.chapterRefused, false);
				}
			});
		},

		'read-record': function (cfg, panel, label) {
			var input = panel.querySelector('[data-tq-record-input]');
			var id = input ? parseInt(input.value, 10) : 0;
			if (!id || id < 1) {
				addLine(panel, cfg, label, 0, cfg.i18n.recordMissing, null);
				return Promise.resolve();
			}
			return rest(cfg, 'GET', 'progress/' + id, null, true).then(function (r) {
				if (r.status === 200) {
					addLine(panel, cfg, label, r.status, format(cfg.i18n.recordAllowed, id), true);
				} else if (r.status === 404) {
					addLine(panel, cfg, label, r.status, format(cfg.i18n.recordRefused, id), null);
				} else {
					addLine(panel, cfg, label, r.status, cfg.i18n.otherStatus, false);
				}
			});
		},

		'change-mapping': function (cfg, panel, label) {
			if (cfg.isAdmin) {
				return Promise.resolve(); // Would be allowed; the button is disabled.
			}
			// Sends the current mapping back unchanged, so even an unexpected "allowed" changes nothing.
			var body = { course_id: cfg.courseId, lesson_id: cfg.lessonId };
			return rest(cfg, 'PUT', 'chapters/' + cfg.chapterId + '/mapping', body, true).then(function (r) {
				if (r.status === 403 || r.status === 401) {
					addLine(panel, cfg, label, r.status, cfg.i18n.mappingRefused, true);
				} else if (r.status === 200) {
					addLine(panel, cfg, label, r.status, cfg.i18n.mappingAllowed, false);
				} else {
					addLine(panel, cfg, label, r.status, cfg.i18n.otherStatus, false);
				}
			});
		},

		'change-item': function (cfg, panel, label) {
			var input = panel.querySelector('[data-tq-item-input]');
			var id = input ? parseInt(input.value, 10) : 0;
			if (!id || id < 1) {
				addLine(panel, cfg, label, 0, cfg.i18n.itemMissing, null);
				return Promise.resolve();
			}
			// lock_version 999999 can never match, so even the owner's own draft cannot change.
			var body = { response: { answers: ['', ''], evidence: '', route: [] }, lock_version: 999999 };
			return rest(cfg, 'PUT', 'items/' + id + '/draft', body, true).then(function (r) {
				if (r.status === 404) {
					addLine(panel, cfg, label, r.status, cfg.i18n.itemNotYours, true);
				} else if (r.status === 409) {
					addLine(panel, cfg, label, r.status, cfg.i18n.itemOutOfDate, true);
				} else if (r.status === 200) {
					addLine(panel, cfg, label, r.status, cfg.i18n.itemChanged, false);
				} else {
					addLine(panel, cfg, label, r.status, cfg.i18n.otherStatus, false);
				}
			});
		},

		'no-nonce': function (cfg, panel, label) {
			return rest(cfg, 'GET', 'chapters/' + cfg.chapterId, null, false).then(function (r) {
				if (r.status === 401) {
					addLine(panel, cfg, label, r.status, cfg.i18n.noNonceRefused, true);
				} else if (r.status === 200) {
					addLine(panel, cfg, label, r.status, cfg.i18n.noNonceAllowed, false);
				} else {
					addLine(panel, cfg, label, r.status, cfg.i18n.otherStatus, false);
				}
			});
		},

		'complete-lesson': function (cfg, panel, label) {
			// Only ever the mapped lesson: lessonId comes from the server's mapping, never from the page.
			if (!cfg.lessonId || !cfg.tutor || !cfg.tutor.field) {
				addLine(panel, cfg, label, 0, cfg.i18n.lessonNotMapped, null);
				return Promise.resolve();
			}
			var form = new URLSearchParams();
			form.append('action', 'sync_video_playback');
			form.append('post_id', String(cfg.lessonId));
			form.append('currentTime', '1');
			form.append('duration', '1');
			form.append('is_ended', '1');
			form.append(cfg.tutor.field, cfg.tutor.value);

			return fetch(cfg.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				cache: 'no-store',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: form.toString()
			}).then(function (response) {
				addLine(panel, cfg, label, response.status, cfg.i18n.lessonSent, null);
				// Reload the real completion state from the server.
				return rest(cfg, 'GET', 'chapters/' + cfg.chapterId, null, true);
			}).then(function (r) {
				if (r.status === 200 && r.json) {
					if (r.json.lesson_completed) {
						addLine(panel, cfg, label, r.status, cfg.i18n.lessonCompleted, false);
					} else {
						addLine(panel, cfg, label, r.status, cfg.i18n.lessonBlocked, true);
					}
				} else {
					addLine(panel, cfg, label, r.status, cfg.i18n.lessonStateUnknown, false);
				}
			});
		}
	};

	function init(root) {
		if (root.getAttribute('data-tq-ready') === '1') {
			return;
		}
		var raw = root.getAttribute('data-tq-config');
		var panel = root.querySelector('.tq-test-panel');
		if (!raw || !panel) {
			return;
		}
		var cfg;
		try {
			cfg = JSON.parse(raw);
		} catch (e) {
			return;
		}
		root.setAttribute('data-tq-ready', '1');

		panel.addEventListener('click', function (event) {
			var button = event.target.closest ? event.target.closest('[data-tq-test]') : null;
			if (!button || button.disabled) {
				return;
			}
			var name = button.getAttribute('data-tq-test');
			if (!tests[name]) {
				return;
			}
			var label = button.textContent.trim();
			button.disabled = true;
			tests[name](cfg, panel, label).catch(function () {
				addLine(panel, cfg, label, 0, cfg.i18n.networkError, false);
			}).then(function () {
				button.disabled = false;
			});
		});
	}

	function initAll() {
		var roots = document.querySelectorAll('.tq-chapter[data-tq-config]');
		for (var i = 0; i < roots.length; i++) {
			init(roots[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
	// Content loaded later (for example a lesson loaded by AJAX).
	window.addEventListener('load', initAll);
}());
