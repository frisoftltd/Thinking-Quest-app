// 0.3.3: measures the mapped-lesson bar inside the Tutor 4.2.5 mock (real Tutor CSS).
(function () {
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function rect(n) { return n.getBoundingClientRect(); }
	function inside(n, x, y) { var e = document.elementFromPoint(x, y); return !!e && (n === e || n.contains(e)); }
	function lines(n) { var cs = getComputedStyle(n); var h = rect(n).height - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom); return Math.round(h / parseFloat(cs.lineHeight)); }
	var R = { window: innerWidth };
	var q = location.search;
	function report() {
		var p = document.createElement('pre');
		p.id = 'tq-results';
		p.textContent = JSON.stringify(R);
		(parent !== window ? parent.document.body : document.body).appendChild(p);
	}
	wait(700).then(function () {
		var bar = document.querySelector('.tq-topbar--lesson') || document.querySelector('.tq-chapter .tq-topbar');
		var b = rect(bar);
		var admin = rect(document.getElementById('wpadminbar'));
		var cw = document.documentElement.clientWidth;
		var posNode = bar.closest('.tq-lessonbar') || bar; var fixed = getComputedStyle(posNode).position === 'fixed';
		R.lessonBody = document.body.classList.contains('tq-chapter-lesson');
		var holder = bar.closest('.tq-lessonbar');
		R.barInBody = !!holder && holder.parentElement === document.body;
		R.holderFullWidth = !!holder && Math.abs(rect(holder).left) <= 1 && Math.abs(rect(holder).right - cw) <= 1;
		// Contents centred in 1160px: brand-side and pill-side gaps match at wide windows.
		var first = bar.firstElementChild, last = bar.querySelector('.tq-topbar__xp');
		R.barContentLeft = Math.round(rect(first).left);
		R.barContentRight = Math.round(cw - rect(last).right);
		R.barCentred = Math.abs(R.barContentLeft - R.barContentRight) <= 2 && (cw < 1200 || Math.round(rect(last).right - rect(first).left) <= 1160);
		var cont = document.querySelector('.tutor-learning-area-container'), ca = document.querySelector('.tutor-learning-area-content');
		var cr = rect(cont), car = rect(ca), cs2 = getComputedStyle(ca);
		var innerL = car.left + parseFloat(cs2.paddingLeft), innerR = car.right - parseFloat(cs2.paddingRight);
		R.contentWidth = Math.round(cr.width);
		R.contentCentred = cr.width <= 1160.5 && Math.abs((cr.left - innerL) - (innerR - cr.right)) <= 2;
		var banner = document.querySelector('.tq-chapter .tq-preview');
		R.bannerVisible = !banner || (rect(banner).top >= b.bottom - 0.5 && inside(banner, rect(banner).left + 20, rect(banner).top + rect(banner).height / 2));
		R.whiteBand = Math.round((holder || bar).getBoundingClientRect().top - admin.bottom);
		R.tutorHeaderShown = getComputedStyle(document.querySelector('.tutor-learning-header')).display !== 'none';
		R.barPosition = getComputedStyle(posNode).position;
		R.barTop = Math.round(b.top);
		R.adminBottom = Math.round(admin.bottom);
		R.barUnderAdmin = Math.abs(b.top - admin.bottom) <= 1;
		R.barFullWidth = Math.abs(b.left) <= 1 && Math.abs(b.right - cw) <= 1;
		R.barHeight = Math.round(b.height);
		R.barVar = document.body.style.getPropertyValue('--tq-bar-h') || '(css)';
		var back = bar.querySelector('.tq-topbar__back');
		R.back = back ? back.getAttribute('href') : null;
		var menu = bar.querySelector('.tq-topbar__menu');
		R.menuShown = !!menu && getComputedStyle(menu).display !== 'none';
		var tabs = bar.querySelector('.tq-topbar__tabs'), xp = bar.querySelector('.tq-topbar__xp');
		R.rows = rect(tabs).top >= rect(xp).bottom - 2 ? 2 : 1;
		R.brandText = rect(bar.querySelector('.tq-topbar__brand-text')).width > 2;
		R.tabsScroll = tabs.scrollWidth > tabs.clientWidth + 1;
		R.pillOneLine = lines(xp) === 1;
		R.pillInside = rect(xp).right <= b.right + 0.5 && rect(xp).left >= b.left - 0.5;
		R.under44 = [].slice.call(bar.querySelectorAll('a, button')).filter(function (n) { var r = rect(n); return r.width > 0 && (r.height < 44 || r.width < 44); }).map(function (n) { return n.className; });
		// Page header right under the bar, fully visible, not covered.
		var head = ['.tq-eyebrow', '.tq-chapter__title', '.tq-pagehead .tq-pill'].map(function (s) { return document.querySelector('.tq-chapter ' + s); });
		R.gapToHeader = Math.round(rect(head[0]).top - b.bottom);
		R.headerVisible = head.every(function (n) { var r = rect(n); return r.top >= b.bottom - 0.5 && r.bottom <= innerHeight && inside(n, r.left + Math.min(20, r.width / 2), r.top + r.height / 2); });
		R.barOnTop = inside(bar, Math.min(150, cw / 3), b.top + b.height / 2);
		// Sidebar: below the bar, never under it.
		var area = document.getElementById('tutorArea'), sb = document.getElementById('tutorSidebar');
		var s = rect(sb);
		R.sidebarMode = innerWidth <= 992 ? 'drawer' : (area.classList.contains('is-fullscreen') ? 'closed' : 'open');
		R.sidebarVisible = s.right > 1 && s.left < cw - 1 && getComputedStyle(sb).display !== 'none';
		R.sidebarTop = Math.round(s.top);
		R.sidebarBelowBar = !R.sidebarVisible || !fixed || s.top >= b.bottom - 0.5;
		R.sidebarFitsWindow = !R.sidebarVisible || s.bottom <= innerHeight + 1;
		R.panelLeft = Math.round(rect(document.querySelector('.tq-chapter')).left);
		R.pageScroll = document.documentElement.scrollWidth > cw;
		// A link target lands below the bar.
		var target = document.getElementById('tq-progress-title-1');
		target.scrollIntoView();
		return wait(150).then(function () {
			var bb = rect(bar), t = rect(target);
			R.targetBelowBar = t.top >= (fixed ? bb.bottom : rect(document.getElementById('wpadminbar')).bottom) - 0.5 && inside(target, t.left + 10, t.top + t.height / 2);
			window.scrollTo(0, 0);
			if (!/drawer/.test(q) || !menu) { return null; }
			menu.click();
			return wait(450).then(function () {
				var d = rect(sb), bb2 = rect(bar);
				R.drawerOpen = sb.classList.contains('is-open');
				R.drawerTop = Math.round(d.top);
				R.drawerBelowBar = !fixed || d.top >= bb2.bottom - 0.5;
				R.drawerInView = d.left < cw && d.right > 0;
			});
		});
	}).catch(function (e) { R.error = String(e && e.stack); }).then(report);
}());
