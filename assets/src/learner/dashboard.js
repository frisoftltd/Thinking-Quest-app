/**
 * Tangnest Thinking Quest 0.8.0: the new Home's course and chapter selectors.
 *
 * Choosing a course or a chapter asks the server for that course's panel (POST home/panel,
 * rendered and checked on the server) and swaps hero, progress, button and cards together,
 * without leaving Home. Without JavaScript the same selectors submit a normal GET form.
 * Nothing is stored in the browser (no localStorage, no IndexedDB). When the page comes back
 * from the browser's Back/Forward cache it is reloaded, so Home always shows fresh state.
 *
 * 0.8.1: on every dashboard page of a Home learner, when Tutor shows the site name instead of a
 * dark-mode logo, the name is split into two lines in the menu ("Tangnest" over "STEM ACADEMY").
 *
 * 0.9.3: Student demo (staff only): "Back to teacher view" in Tutor's learner view first asks
 * Tutor to switch back to the instructor view (Tutor's own AJAX action), then follows the link.
 *
 * Node: window is absent; only the pure helpers are exported for the unit tests.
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

	/** 0.8.1: the site name as two lines: the first word, then the rest (may be empty). */
	function brandParts(name) {
		var words = String(name || '').replace(/\s+/g, ' ').trim().split(' ');
		var first = words.shift() || '';
		return { name: first, sub: words.join(' ') };
	}

	function brand() {
		var body = document.body;
		if (!body || !body.classList.contains('tq-dash-learner') || body.classList.contains('tq-dash-logo')) {
			return;
		}
		var logo = document.querySelector('.tutor-dashboard-sidebar-logo .tutor-brand-logo');
		if (!logo || logo.classList.contains('tq-dash-brand')) {
			return;
		}
		var parts = brandParts(logo.getAttribute('aria-label'));
		if (!parts.name) {
			return;
		}
		var wrap = document.createElement('span');
		wrap.setAttribute('aria-hidden', 'true');
		var line = document.createElement('span');
		line.className = 'tq-dash-brand__name';
		line.textContent = parts.name;
		wrap.appendChild(line);
		if (parts.sub) {
			var sub = document.createElement('span');
			sub.className = 'tq-dash-brand__sub';
			sub.textContent = parts.sub;
			wrap.appendChild(sub);
		}
		logo.classList.add('tq-dash-brand');
		logo.setAttribute('role', 'img');
		logo.appendChild(wrap);
	}

	/**
	 * 0.9.1: how far to scroll the menu so the current item is visible (0 = it is); the item is
	 * centred when it has to move. Rectangles: top / bottom in page pixels.
	 */
	function scrollDelta(item, nav) {
		if (item.top >= nav.top && item.bottom <= nav.bottom) {
			return 0;
		}
		return Math.round(item.top - nav.top - Math.max(0, (nav.bottom - nav.top - (item.bottom - item.top)) / 2));
	}

	/** 0.9.1: the current item into view inside the scrolling menu (the page does not move). */
	function sideFit() {
		var body = document.body;
		var side = body && body.classList.contains('tq-dash-learner') ? document.querySelector('.tutor-dashboard-sidebar.tq-side') : null;
		var nav = side ? side.querySelector('.tutor-dashboard-sidebar-nav') : null;
		if (!nav || !side.getClientRects().length || getComputedStyle(nav).overflowY !== 'auto') {
			return;
		}
		var item = nav.querySelector('a.active, a[aria-current="page"]');
		if (item) {
			var a = item.getBoundingClientRect();
			var n = nav.getBoundingClientRect();
			var d = scrollDelta({ top: a.top, bottom: a.bottom }, { top: n.top, bottom: n.top + nav.clientHeight });
			if (d) {
				nav.scrollTop += d;
			}
		}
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
				celebrate(panel);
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
		// 0.12.0: "Great!" on the badge celebration marks the new badges seen and closes the card.
		root.addEventListener('click', function (event) {
			var btn = event.target && event.target.closest ? event.target.closest('[data-tq-badge-dismiss]') : null;
			var card = btn ? btn.closest('[data-tq-badge-cele]') : null;
			if (!card) {
				return;
			}
			var ids = String(card.getAttribute('data-tq-badge-cele') || '').split(',').map(Number).filter(function (n) {
				return n > 0;
			});
			var hero = root.querySelector('.tq-dash-hero__badges a, [data-tq-dash-hero]');
			if (card.parentNode) {
				card.parentNode.removeChild(card);
			}
			if (hero) {
				hero.focus();
			}
			if (ids.length && cfg.restUrl && window.fetch) {
				fetch(cfg.restUrl + 'me/badges/seen', {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
					body: JSON.stringify({ ids: ids })
				}).catch(function () {});
			}
		});
		celebrate(root);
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

	/** 0.12.0: a short pop of the new badge (none under prefers-reduced-motion). */
	function celebrate(scope) {
		var card = scope && scope.querySelector ? scope.querySelector('[data-tq-badge-cele]') : null;
		if (!card || !card.animate || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
			return;
		}
		card.animate([{ opacity: 0, transform: 'translateY(12px)' }, { opacity: 1, transform: 'none' }], { duration: 500, easing: 'ease-out' });
		var gem = card.querySelector('.tq-dash-cele__gem');
		if (gem) {
			gem.animate([{ transform: 'scale(0.3) rotate(-30deg)' }, { transform: 'scale(1.15) rotate(8deg)', offset: 0.6 }, { transform: 'none' }], { duration: 900, delay: 150, easing: 'ease-out', fill: 'backwards' });
		}
	}

	/** 0.9.3: Tutor's view switch before following "Back to teacher view". */
	function switchBack(link) {
		var url = link.getAttribute('data-tq-ajax');
		var field = link.getAttribute('data-tq-field');
		if (!url || !field || !window.fetch || !window.URLSearchParams || link.getAttribute('aria-busy') === 'true') {
			return false;
		}
		var data = new window.URLSearchParams();
		data.append('action', link.getAttribute('data-tq-action') || 'tutor_switch_profile');
		data.append(field, link.getAttribute('data-tq-nonce') || '');
		data.append('current_mode', 'student');
		link.setAttribute('aria-busy', 'true');
		var go = function () {
			window.location.href = link.href;
		};
		window.fetch(url, { method: 'POST', credentials: 'same-origin', body: data }).then(go, go);
		return true;
	}

	if (typeof window !== 'undefined' && typeof document !== 'undefined') {
		document.addEventListener('click', function (event) {
			var link = event.target && event.target.closest ? event.target.closest('a[data-tq-demo-back][data-tq-switch-view]') : null;
			if (link && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && switchBack(link)) {
				event.preventDefault();
			}
		});
		window.addEventListener('pageshow', function (event) {
			if (event.persisted && document.querySelector('[data-tq-dash]')) {
				window.location.reload();
			}
		});
		var start = function () {
			brand();
			sideFit();
			window.addEventListener('resize', sideFit);
			Array.prototype.forEach.call(document.querySelectorAll('[data-tq-dash]'), init);
		};
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', start);
		} else {
			start();
		}
	}
	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { body: body, brandParts: brandParts, scrollDelta: scrollDelta };
	}
}());
