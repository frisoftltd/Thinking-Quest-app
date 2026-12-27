/**
 * Tangnest Thinking Quest 0.8.0: the new Home's course and chapter selectors.
 *
 * Choosing a course or a chapter asks the server for that course's panel (POST home/panel,
 * rendered and checked on the server) and swaps hero, progress, button and cards together,
 * without leaving Home. Without JavaScript the same selectors submit a normal GET form.
 * Nothing is stored in the browser (no localStorage, no IndexedDB). When the page comes back
 * from the browser's Back/Forward cache it is reloaded, so Home always shows fresh state.
 *
 * Node: window is absent; only the pure helper is exported for the unit tests.
 */
(function () {
	'use strict';

	/** The body sent for a selector change. */
	function body(course, chapter) {
		var out = { course: Number(course) || 0 };
		if (Number(chapter) > 0) {
			out.chapter = Number(chapter);
		}
		return out;
	}

	function init(root) {
		var cfg = {};
		try {
			cfg = JSON.parse(root.getAttribute('data-tq-dash-config') || '{}');
		} catch (e) {
			cfg = {};
		}
		var i18n = cfg.i18n || {};
		var panel = root.querySelector('[data-tq-dash-panel]');
		var courseSel = root.querySelector('[data-tq-dash-course]');
		var busy = false;
		root.classList.add('tq-dash--js');

		function message(text) {
			var old = root.querySelector('[data-tq-dash-msg]');
			if (old && old.parentNode) {
				old.parentNode.removeChild(old);
			}
			if (!text) {
				return;
			}
			var p = document.createElement('p');
			p.className = 'tq-dash-state tq-dash-state--error';
			p.setAttribute('role', 'alert');
			p.setAttribute('data-tq-dash-msg', '');
			p.textContent = text;
			panel.parentNode.insertBefore(p, panel);
		}

		function load(course, chapter, focusChapter) {
			if (busy || !panel || !cfg.restUrl) {
				return;
			}
			busy = true;
			panel.setAttribute('aria-busy', 'true');
			message('');
			fetch(cfg.restUrl + 'home/panel', {
				method: 'POST',
				credentials: 'same-origin',
				cache: 'no-store',
				headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
				body: JSON.stringify(body(course, chapter))
			}).then(function (response) {
				return response.json().catch(function () {
					return null;
				}).then(function (json) {
					return { status: response.status, json: json };
				});
			}).then(function (r) {
				busy = false;
				panel.setAttribute('aria-busy', 'false');
				if (r.status !== 200 || !r.json || typeof r.json.html !== 'string') {
					message(i18n.failed || '');
					return;
				}
				panel.innerHTML = r.json.html;
				if (focusChapter) {
					var pick = panel.querySelector('[data-tq-dash-chapter]');
					if (pick) {
						pick.focus();
					}
				}
			}, function () {
				busy = false;
				panel.setAttribute('aria-busy', 'false');
				message(i18n.failed || '');
			});
		}

		if (courseSel) {
			courseSel.addEventListener('change', function () {
				load(courseSel.value, 0, false);
			});
		}
		root.addEventListener('change', function (event) {
			var target = event.target;
			if (target && target.hasAttribute && target.hasAttribute('data-tq-dash-chapter')) {
				load(courseSel ? courseSel.value : 0, target.value, true);
			}
		});
		// Enter in a selector, or a form without JavaScript: same as choosing.
		root.addEventListener('submit', function (event) {
			var form = event.target;
			if (!form || !form.hasAttribute || !form.hasAttribute('data-tq-dash-form')) {
				return;
			}
			event.preventDefault();
			var chapter = form.querySelector('[data-tq-dash-chapter]');
			load(courseSel ? courseSel.value : 0, chapter ? chapter.value : 0, !!chapter);
		});
	}

	if (typeof window !== 'undefined' && typeof document !== 'undefined') {
		window.addEventListener('pageshow', function (event) {
			if (event.persisted && document.querySelector('[data-tq-dash]')) {
				window.location.reload();
			}
		});
		var start = function () {
			Array.prototype.forEach.call(document.querySelectorAll('[data-tq-dash]'), init);
		};
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', start);
		} else {
			start();
		}
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { body: body };
	}
}());
