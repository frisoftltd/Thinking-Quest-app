/**
 * Tangnest Thinking Quest 0.9.1: the teacher menu (chapter view and Tutor's dashboard pages).
 *
 * - Course tools: the heading opens and closes Tutor's instructor items. The choice is kept in
 *   localStorage ('tq-ts-tools': 'open' / 'closed'; a menu preference, never learner text).
 *   When the current page is one of those items the group stays open.
 * - The menu scrolls inside the side panel; the current item is scrolled into view there (the
 *   page itself does not move). tq-side--tall is set when the menu needs the room.
 * - Tutor pages only (data-tq-staff="tutor"): the phone bar's More list (Escape and an outside
 *   click close it; focus goes back to the button). On the chapter view workspace.js does this.
 * - "Switch to learner view": Tutor's own AJAX action (tutor_switch_profile, with Tutor's nonce
 *   and current_mode=instructor), then Tutor's dashboard.
 *
 * Node: window is absent; only the pure helpers are exported for the unit tests.
 */
(function () {
	'use strict';

	var KEY = 'tq-ts-tools';

	/** Is Course tools open? The current page inside wins, then the stored choice, then the default. */
	function toolsOpen(stored, defaultOpen, current) {
		if (current) {
			return true;
		}
		if (stored === 'open') {
			return true;
		}
		if (stored === 'closed') {
			return false;
		}
		return !!defaultOpen;
	}

	/**
	 * How far to scroll the menu so the item is visible (0 = already visible). The item is
	 * centred when it has to move. Rectangles: top / bottom in page pixels.
	 */
	function scrollDelta(item, nav) {
		if (item.top >= nav.top && item.bottom <= nav.bottom) {
			return 0;
		}
		var room = nav.bottom - nav.top;
		var size = item.bottom - item.top;
		return Math.round(item.top - nav.top - Math.max(0, (room - size) / 2));
	}

	if (typeof window === 'undefined' || typeof document === 'undefined') {
		if (typeof module !== 'undefined' && module.exports) {
			module.exports = { toolsOpen: toolsOpen, scrollDelta: scrollDelta };
		}
		return;
	}

	function readStored() {
		try {
			return window.localStorage.getItem(KEY);
		} catch (e) {
			return null;
		}
	}

	function store(open) {
		try {
			window.localStorage.setItem(KEY, open ? 'open' : 'closed');
		} catch (e) {
			// Storage blocked: the choice lasts for this page only.
		}
	}

	function setTools(box, open) {
		var btn = box.querySelector('[data-tq-tools-toggle]');
		var list = btn ? document.getElementById(btn.getAttribute('aria-controls')) : null;
		if (!btn || !list) {
			return;
		}
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		list.hidden = !open;
	}

	function visible(node) {
		return !!(node && (node.offsetWidth || node.offsetHeight || node.getClientRects().length));
	}

	/** tq-side--tall when the menu needs the picture's room; then the current item into view. */
	function fit(side) {
		var nav = side.querySelector('[data-tq-side-nav]') || side.querySelector('.tutor-dashboard-sidebar-nav');
		if (!nav || !visible(side)) {
			return;
		}
		side.classList.remove('tq-side--tall');
		if (nav.scrollHeight > nav.clientHeight + 1) {
			side.classList.add('tq-side--tall');
		}
		reveal(nav);
	}

	function reveal(nav) {
		var item = nav.querySelector('a.active, a[aria-current="page"]');
		if (!item) {
			return;
		}
		var a = item.getBoundingClientRect();
		var n = nav.getBoundingClientRect();
		var d = scrollDelta({ top: a.top, bottom: a.bottom }, { top: n.top, bottom: n.top + nav.clientHeight });
		if (d) {
			nav.scrollTop += d;
		}
	}

	function fitAll() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-shell] [data-tq-side]'), fit);
	}

	/* ---------------- Tutor pages: the phone bar's More list ---------------- */

	function morePhone(shell) {
		var btn = shell.querySelector('[data-tq-more]');
		var list = shell.querySelector('[data-tq-more-list]');
		var bar = shell.querySelector('.tq-ls-phone');
		if (!btn || !list) {
			return;
		}
		var open = false;
		function barHeight() {
			var h = bar && visible(bar) ? Math.round(bar.getBoundingClientRect().height) : 0;
			document.body.style.setProperty('--tq-ls-bar-h', h + 'px');
			if (!h && open) {
				set(false, true);
			}
		}
		function set(on, quiet) {
			if (open === !!on) {
				return;
			}
			open = !!on;
			list.hidden = !open;
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) {
				var first = Array.prototype.filter.call(list.querySelectorAll('a[role="menuitem"]'), visible)[0];
				if (first) {
					first.focus();
				}
			} else if (!quiet) {
				btn.focus();
			}
		}
		btn.addEventListener('click', function (event) {
			event.stopPropagation();
			set(!open);
		});
		document.addEventListener('click', function (event) {
			if (open && !list.contains(event.target) && !btn.contains(event.target)) {
				set(false, true);
			}
		});
		document.addEventListener('keydown', function (event) {
			if (open && event.key === 'Escape') {
				event.preventDefault();
				set(false);
			}
		});
		window.addEventListener('resize', barHeight);
		barHeight();
	}

	/* ---------------- Switch to learner view ---------------- */

	function switchView(link) {
		var url = link.getAttribute('data-tq-ajax');
		var field = link.getAttribute('data-tq-field');
		if (!url || !field || !window.fetch || link.getAttribute('aria-busy') === 'true') {
			return false;
		}
		var body = new window.URLSearchParams();
		body.append('action', link.getAttribute('data-tq-action') || 'tutor_switch_profile');
		body.append(field, link.getAttribute('data-tq-nonce') || '');
		body.append('current_mode', link.getAttribute('data-tq-mode') === 'student' ? 'student' : 'instructor'); // 0.9.3
		link.setAttribute('aria-busy', 'true');
		var go = function () {
			window.location.href = link.href;
		};
		window.fetch(url, { method: 'POST', credentials: 'same-origin', body: body }).then(go, function () {
			link.removeAttribute('aria-busy');
		});
		return true;
	}

	function init() {
		var stored = readStored();
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-shell] [data-tq-tools]'), function (box) {
			var btn = box.querySelector('[data-tq-tools-toggle]');
			if (!btn) {
				return;
			}
			var current = box.hasAttribute('data-tq-tools-current');
			setTools(box, toolsOpen(stored, btn.getAttribute('aria-expanded') === 'true', current));
			btn.addEventListener('click', function () {
				var open = btn.getAttribute('aria-expanded') !== 'true';
				setTools(box, open);
				store(open);
				stored = open ? 'open' : 'closed';
				fitAll();
			});
		});
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-shell][data-tq-staff="tutor"]'), morePhone);
		document.addEventListener('click', function (event) {
			var link = event.target.closest ? event.target.closest('a[data-tq-switch-view]') : null;
			if (link && event.button === 0 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && switchView(link)) {
				event.preventDefault();
			}
		});
		fitAll();
		window.addEventListener('resize', fitAll);
		window.addEventListener('load', fitAll);
		// Chapter view: workspace.js marks the open screen after the address changes.
		window.addEventListener('hashchange', function () {
			window.setTimeout(fitAll, 0);
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
