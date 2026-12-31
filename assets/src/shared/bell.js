/**
 * Tangnest Thinking Quest - 0.10.0 notification bell (every slim bar) and Join buttons.
 *
 * - Document-level handlers: workspace.js copies the top bar to every screen without its
 *   handlers, so the panel is always found next to the button that was used.
 * - The count is checked every 60 s, only while the tab is visible. No push, no service worker.
 * - Clicking a notification marks it read and follows its link.
 * - [data-tq-join] buttons (Home "Next class") open and close on time while the page stays open.
 * Nothing is stored in the browser.
 */
(function () {
	'use strict';

	var POLL = 60000;
	var JOIN_TICK = 30000;

	var Pure = {
		/** Badge text: '' (hidden), '1'..'99', '99+'. */
		countText: function (n) {
			n = Number(n) || 0;
			if (n <= 0) {
				return '';
			}
			return n > 99 ? '99+' : String(n);
		},
		/** 'before' | 'open' | 'finished' for a Join button. */
		joinState: function (opens, end, now) {
			if (now < opens) {
				return 'before';
			}
			return now < end ? 'open' : 'finished';
		},
		/** Only http(s) links and same-page hashes are followed. */
		safeUrl: function (url) {
			url = String(url || '');
			return /^(https?:\/\/|#tq-)/i.test(url) ? url : '';
		}
	};

	var cfg = typeof window !== 'undefined' ? window.tqBell || null : null;

	function t(key) {
		return (cfg && cfg.i18n && cfg.i18n[key]) || '';
	}

	function api(method, path, body) {
		var headers = { 'Accept': 'application/json', 'X-WP-Nonce': cfg.nonce };
		if (body) {
			headers['Content-Type'] = 'application/json';
		}
		return fetch(cfg.rest + path, {
			method: method,
			credentials: 'same-origin',
			cache: 'no-store',
			keepalive: method === 'POST',
			headers: headers,
			body: body ? JSON.stringify(body) : undefined
		}).then(function (r) {
			return r.json().catch(function () {
				return null;
			}).then(function (json) {
				return { status: r.status, json: json };
			});
		});
	}

	function setCount(n) {
		var text = Pure.countText(n);
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-bell-count]'), function (node) {
			node.textContent = text;
			if (text) {
				node.removeAttribute('hidden');
			} else {
				node.setAttribute('hidden', '');
			}
		});
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-bell-btn]'), function (btn) {
			btn.setAttribute('aria-label', n > 0 ? t('unread').replace('%d', String(n)) : t('title'));
		});
	}

	function when(iso) {
		var d = new Date(String(iso || '').replace(' ', 'T') + 'Z');
		if (isNaN(d.getTime())) {
			return '';
		}
		try {
			return d.toLocaleString(undefined, { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
		} catch (e) {
			return d.toLocaleString();
		}
	}

	function item(n) {
		var li = document.createElement('li');
		var url = Pure.safeUrl(n.url);
		var a = document.createElement(url ? 'a' : 'div');
		a.className = 'tq-bell__item' + (n.read ? '' : ' is-new');
		if (url) {
			a.href = url;
		}
		a.setAttribute('data-tq-bell-item', String(n.id));
		var title = document.createElement('b');
		title.className = 'tq-bell__item-title';
		title.textContent = n.title;
		if (!n.read) {
			var dot = document.createElement('span');
			dot.className = 'tq-bell__dot';
			var sr = document.createElement('span');
			sr.className = 'tq-sr';
			sr.textContent = t('new') + ': ';
			title.insertBefore(sr, title.firstChild);
			a.appendChild(dot);
		}
		var body = document.createElement('span');
		body.className = 'tq-bell__item-body';
		body.textContent = n.body;
		var time = document.createElement('time');
		time.className = 'tq-bell__item-time';
		time.dateTime = String(n.created_at || '').replace(' ', 'T') + 'Z';
		time.textContent = when(n.created_at);
		a.appendChild(title);
		a.appendChild(body);
		a.appendChild(time);
		li.appendChild(a);
		return li;
	}

	function load(root, page) {
		var list = root.querySelector('[data-tq-bell-list]');
		var empty = root.querySelector('[data-tq-bell-empty]');
		var more = root.querySelector('[data-tq-bell-more]');
		return api('GET', 'me/notifications?page=' + page).then(function (r) {
			if (r.status !== 200 || !r.json) {
				throw new Error('load');
			}
			if (page === 1) {
				list.textContent = '';
			}
			(r.json.items || []).forEach(function (n) {
				list.appendChild(item(n));
			});
			root.setAttribute('data-tq-bell-page', String(page));
			empty.textContent = t('empty');
			if (list.children.length) {
				empty.setAttribute('hidden', '');
			} else {
				empty.removeAttribute('hidden');
			}
			if (r.json.more) {
				more.removeAttribute('hidden');
			} else {
				more.setAttribute('hidden', '');
			}
			setCount(r.json.unread || 0);
		}).catch(function () {
			if (page === 1) {
				list.textContent = '';
			}
			empty.textContent = t('error');
			empty.removeAttribute('hidden');
		});
	}

	function closeAll(except) {
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-bell]'), function (root) {
			if (root === except) {
				return;
			}
			var panel = root.querySelector('[data-tq-bell-panel]');
			var btn = root.querySelector('[data-tq-bell-btn]');
			if (panel && !panel.hasAttribute('hidden')) {
				panel.setAttribute('hidden', '');
				btn.setAttribute('aria-expanded', 'false');
			}
		});
	}

	function open(root) {
		var panel = root.querySelector('[data-tq-bell-panel]');
		var btn = root.querySelector('[data-tq-bell-btn]');
		closeAll(root);
		panel.removeAttribute('hidden');
		btn.setAttribute('aria-expanded', 'true');
		load(root, 1).then(function () {
			var first = panel.querySelector('[data-tq-bell-item], [data-tq-bell-all]');
			if (first && document.activeElement === btn) {
				first.focus();
			}
		});
	}

	/**
	 * A lesson screen (.tq-work) carries a copy of the slim bar over the chapter. While a screen is
	 * open, the bells outside it are covered: keep them out of the Tab order so Tab reaches the bell
	 * the learner sees.
	 */
	function syncFocus() {
		var roots = Array.prototype.slice.call(document.querySelectorAll('[data-tq-bell]'));
		var screen = null;
		roots.forEach(function (root) {
			var w = root.closest('.tq-work');
			if (!screen && w && w.getClientRects().length) {
				screen = w;
			}
		});
		roots.forEach(function (root) {
			var btn = root.querySelector('[data-tq-bell-btn]');
			if (screen && !screen.contains(root)) {
				btn.setAttribute('tabindex', '-1');
			} else {
				btn.removeAttribute('tabindex');
			}
		});
	}

	function poll() {
		if (document.visibilityState && document.visibilityState !== 'visible') {
			return;
		}
		api('GET', 'me/notifications?page=1').then(function (r) {
			if (r.status === 200 && r.json) {
				setCount(r.json.unread || 0);
			}
		}).catch(function () {});
	}

	/* ---------------- Join buttons (Home "Next class") ---------------- */

	function updateJoins() {
		var now = Math.floor(Date.now() / 1000);
		Array.prototype.forEach.call(document.querySelectorAll('[data-tq-join]'), function (a) {
			var state = Pure.joinState(Number(a.getAttribute('data-opens')), Number(a.getAttribute('data-end')), now);
			var url = a.getAttribute('data-url') || '';
			var label = a.querySelector('span');
			if (state === 'open' && url) {
				a.setAttribute('href', url);
				a.setAttribute('target', '_blank');
				a.setAttribute('rel', 'noopener');
				a.removeAttribute('aria-disabled');
				a.classList.remove('is-off');
				label.textContent = t('join');
			} else {
				a.removeAttribute('href');
				a.removeAttribute('target');
				a.setAttribute('aria-disabled', 'true');
				a.classList.add('is-off');
				label.textContent = state === 'before' ? t('opensAt').replace('%s', a.getAttribute('data-opens-at') || '') : t('finished');
			}
		});
	}

	function init() {
		if (!cfg || !window.fetch) {
			return;
		}
		document.addEventListener('click', function (e) {
			var target = e.target && e.target.closest ? e.target : null;
			if (!target) {
				return;
			}
			var btn = target.closest('[data-tq-bell-btn]');
			if (btn) {
				e.preventDefault();
				var root = btn.closest('[data-tq-bell]');
				var panel = root.querySelector('[data-tq-bell-panel]');
				if (panel.hasAttribute('hidden')) {
					open(root);
				} else {
					closeAll(null);
				}
				return;
			}
			var all = target.closest('[data-tq-bell-all]');
			if (all) {
				var r1 = all.closest('[data-tq-bell]');
				api('POST', 'me/notifications/read', { all: true }).then(function (r) {
					if (r.status === 200 && r.json) {
						setCount(r.json.unread || 0);
						Array.prototype.forEach.call(r1.querySelectorAll('.tq-bell__item.is-new'), function (node) {
							node.classList.remove('is-new');
							var dot = node.querySelector('.tq-bell__dot');
							var sr = node.querySelector('.tq-sr');
							if (dot) {
								dot.parentNode.removeChild(dot);
							}
							if (sr) {
								sr.parentNode.removeChild(sr);
							}
						});
					}
				});
				return;
			}
			var more = target.closest('[data-tq-bell-more]');
			if (more) {
				var r2 = more.closest('[data-tq-bell]');
				load(r2, (Number(r2.getAttribute('data-tq-bell-page')) || 1) + 1);
				return;
			}
			var it = target.closest('[data-tq-bell-item]');
			if (it) {
				if (it.classList.contains('is-new')) {
					api('POST', 'me/notifications/read', { ids: [Number(it.getAttribute('data-tq-bell-item'))] }).then(function (r) {
						if (r.status === 200 && r.json) {
							setCount(r.json.unread || 0);
						}
					});
				}
				var href = it.getAttribute('href') || '';
				if (href.indexOf('#') === 0 || (href.split('#')[0] === window.location.href.split('#')[0] && href.indexOf('#') > 0)) {
					closeAll(null); // Same page: the hash change opens the screen.
				}
				return;
			}
			if (!target.closest('[data-tq-bell-panel]')) {
				closeAll(null);
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key !== 'Escape' && e.key !== 'Esc') {
				return;
			}
			// The bell around the focus, else any open bell (a mouse click does not always focus the button).
			var panel = e.target && e.target.closest ? e.target.closest('[data-tq-bell]') : null;
			if (!panel || panel.querySelector('[data-tq-bell-panel]').hasAttribute('hidden')) {
				panel = null;
				Array.prototype.forEach.call(document.querySelectorAll('[data-tq-bell]'), function (root) {
					if (!panel && !root.querySelector('[data-tq-bell-panel]').hasAttribute('hidden')) {
						panel = root;
					}
				});
			}
			if (panel) {
				e.preventDefault();
				e.stopPropagation();
				closeAll(null);
				panel.querySelector('[data-tq-bell-btn]').focus();
			}
		}, true);
		document.addEventListener('visibilitychange', function () {
			if (document.visibilityState === 'visible') {
				poll();
			}
		});
		setInterval(poll, POLL);
		syncFocus();
		window.addEventListener('hashchange', function () {
			setTimeout(syncFocus, 0);
			setTimeout(syncFocus, 400); // The screen is drawn after the hash change.
		});
		setTimeout(syncFocus, 600); // A page opened on a screen (#tq-live) draws it after load.
		updateJoins();
		setInterval(updateJoins, JOIN_TICK);
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { Pure: Pure };
	} else {
		window.TQBell = { Pure: Pure, setCount: setCount }; // 0.11.0: comms.js updates the count after reading.
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', init);
		} else {
			init();
		}
	}
}());
