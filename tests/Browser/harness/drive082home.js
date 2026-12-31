/* 0.8.0 Home browser checks (0.8.2 copy) (scratch, synthetic data). Results go to <pre id="tq-results">. */
(function () {
	'use strict';
	var out = [], fails = 0, n = 0;
	function check(name, ok, info) { n++; if (!ok) { fails++; } out.push((ok ? 'PASS  ' : 'FAIL  ') + name + (ok || info === undefined ? '' : ' (' + info + ')')); }
	function lum(c) { var m = /rgba?\(([\d.]+),\s*([\d.]+),\s*([\d.]+)/.exec(c); if (!m) { return null; } return [m[1], m[2], m[3]].map(function (v) { v = v / 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }).reduce(function (a, v, i) { return a + v * [0.2126, 0.7152, 0.0722][i]; }, 0); }
	function bgOf(el) { while (el) { var c = getComputedStyle(el).backgroundColor; if (c && !/rgba\(0, 0, 0, 0\)|transparent/.test(c)) { return c; } el = el.parentElement; } return 'rgb(255, 255, 255)'; }
	function ratio(el) { var a = lum(getComputedStyle(el).color), b = lum(bgOf(el)); if (a === null || b === null) { return 0; } return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05); }
	function vis(el) { var r = el.getBoundingClientRect(); return r.width > 0 && r.height > 0 && getComputedStyle(el).visibility !== 'hidden'; }
	function finish() { var pre = document.createElement('pre'); pre.id = 'tq-results'; pre.textContent = out.join('\n') + '\n' + (n - fails) + ' of ' + n + ' checks passed.'; (parent !== window ? parent.document.body : document.body).appendChild(pre); }
	function run() {
		var W = window.innerWidth, root = document.querySelector('.tq-dash');
		check('Home is there', !!root);
		if (!root) { return finish(); }
		check('no sideways scrolling at ' + W + 'px', document.documentElement.scrollWidth <= W + 1, document.documentElement.scrollWidth + ' ' + Array.prototype.filter.call(document.querySelectorAll('.tq-dash *'), function (e) { return e.getBoundingClientRect().right > 990; }).slice(0, 12).map(function (e) { return e.tagName + '.' + String(e.className).split(' ')[0] + ':' + Math.round(e.getBoundingClientRect().right) + '/' + e.scrollWidth; }).join(' '));
		var bar = document.querySelector('.tq-topbar');
		check('0.8.2: Tutor header not printed; slim bar says My learning (Home greets once)', !document.querySelector('.tutor-dashboard-header') && bar && bar.querySelector('.tq-topbar__title').textContent === 'My learning', bar ? bar.textContent : 'no bar');
		var h2 = root.querySelectorAll('h2.tq-dash-hero__title');
		check('one hero heading, an h2', h2.length === 1 && root.querySelectorAll('h1').length === 0);
		check('JavaScript on: Show buttons hidden', Array.prototype.every.call(root.querySelectorAll('.tq-dash__go, .tq-dash-go'), function (b) { return !vis(b); }));
		var img = root.querySelector('.tq-dash-hero__art img');
		if (img) {
			var src = img.currentSrc || '';
			check('picture: ' + (W <= 800 ? '800px copy on a phone' : 'full picture on a larger screen'), W <= 800 ? /castle-explorer-800\.webp$/.test(src) : /castle-explorer\.webp$/.test(src), src.split('/').pop());
			check('picture loaded', img.complete && img.naturalWidth > 0);
			check('picture is decorative (empty alt)', img.getAttribute('alt') === '');
		}
		var bg = lum(getComputedStyle(root).backgroundColor === 'rgba(0, 0, 0, 0)' ? bgOf(root) : getComputedStyle(root).backgroundColor);
		var card = root.querySelector('.tq-dash-card');
		if (card) { check('Home stays light (card background)', lum(bgOf(card.querySelector('.tq-dash-card__text, .tq-dash-rows, p') || card)) > 0.7, bgOf(card)); }
		var low = [];
		Array.prototype.forEach.call(root.querySelectorAll('.tq-dash-hero__title, .tq-dash-hero__lead, .tq-dash-hero__btn, .tq-dash-card__title, .tq-dash-card__sub, .tq-dash-pill, .tq-dash-row__t, .tq-dash-row__s, .tq-dash-btn, .tq-dash-chip, .tq-dash__label, .tq-dash-hero__plabel, .tq-dash-hero__count, .tq-dash-hero__eyebrow'), function (el) {
			if (!vis(el)) { return; }
			var r = ratio(el); var big = parseFloat(getComputedStyle(el).fontSize) >= 24 || (parseFloat(getComputedStyle(el).fontSize) >= 18.66 && +getComputedStyle(el).fontWeight >= 700);
			if (r < (big ? 3 : 4.5)) { low.push(el.className.split(' ')[0] + '=' + r.toFixed(2)); }
		});
		check('text contrast at least 4.5:1 (3:1 large)', low.length === 0, low.slice(0, 6).join(', '));
		var clipped = [];
		Array.prototype.forEach.call(root.querySelectorAll('.tq-dash-card, .tq-dash-hero, .tq-dash-row, .tq-dash-btn, .tq-dash-hero__btn, .tq-dash__select'), function (el) {
			if (vis(el) && el.scrollWidth > el.clientWidth + 2) { clipped.push(el.className.split(' ')[0]); }
		});
		check('nothing cut off sideways inside cards, rows and buttons', clipped.length === 0, clipped.slice(0, 5).join(', '));
		var small = [];
		Array.prototype.forEach.call(root.querySelectorAll('a, button, select'), function (el) { if (!vis(el)) { return; } var r = el.getBoundingClientRect(); if (r.height < 24 || r.width < 24) { small.push((el.textContent || el.className).trim().slice(0, 20) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height)); } });
		check('tap targets at least 24px', small.length === 0, small.slice(0, 5).join(', '));
		var locked = root.querySelectorAll('.tq-dash-row--locked');
		if (locked.length) { check('locked activity rows are not links', Array.prototype.every.call(locked, function (r) { return r.tagName !== 'A' && !r.querySelector('a'); })); }
		var sel = root.querySelector('[data-tq-dash-course]');
		var opts = sel ? Array.prototype.map.call(sel.options, function (o) { return o.value; }) : [];
		var other = opts.filter(function (v) { return v !== sel.value; })[0];
		if (!sel || !other) { return finish(); }
		var first = sel.value, before = root.querySelector('[data-tq-dash-panel]').innerHTML;
		sel.value = other; sel.dispatchEvent(new Event('change', { bubbles: true }));
		setTimeout(function () {
			var panel = root.querySelector('[data-tq-dash-panel]');
			check('changing the course swaps the whole panel without leaving Home', panel.innerHTML !== before && location.href.indexOf('tq_course') < 0);
			check('one request with the chosen course', (window.__fetches || []).length === 1 && String(window.__fetches[0].course) === other);
			check('panel is a live region and not busy', panel.getAttribute('aria-live') === 'polite' && panel.getAttribute('aria-busy') === 'false');
			check('no sideways scrolling after switching', document.documentElement.scrollWidth <= W + 1);
			sel.value = first; sel.dispatchEvent(new Event('change', { bubbles: true }));
			setTimeout(function () {
				var now = root.querySelector('[data-tq-dash-panel]').innerHTML.replace(/@@PLUGIN_URL_RE@@|https:\/\/example\.test\/wp-content\/plugins\/tq\//g, '').replace(/\s+/g, ' ').trim(), k = 0; before = before.replace(/@@PLUGIN_URL_RE@@|https:\/\/example\.test\/wp-content\/plugins\/tq\//g, '').replace(/\s+/g, ' ').trim(); while (k < now.length && now[k] === before[k]) { k++; } check('switching back restores the first panel', now.replace(/\s+/g, ' ').trim() === before.replace(/\s+/g, ' ').trim(), 'at ' + k + ': ' + JSON.stringify(before.slice(Math.max(0, k - 60), k + 80)) + ' VS ' + JSON.stringify(now.slice(Math.max(0, k - 60), k + 80)));
				finish();
			}, 300);
		}, 300);
	}
	window.addEventListener('load', function () { setTimeout(run, 200); });
}());
