// Measures the 0.3.2 layout rules on the chapter home and on the activity screen.
(function () {
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function all(sel, root) { return [].slice.call((root || document).querySelectorAll(sel)); }
	function rect(n) { return n.getBoundingClientRect(); }
	function lines(n) { var cs = getComputedStyle(n); var lh = parseFloat(cs.lineHeight); var h = rect(n).height - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom) - parseFloat(cs.borderTopWidth) - parseFloat(cs.borderBottomWidth); return Math.round(h / lh); }
	function overlap(a, b) { return !(a.right <= b.left || b.right <= a.left || a.bottom <= b.top || b.bottom <= a.top); }
	function barInfo(bar) {
		var brand = bar.querySelector('.tq-topbar__brand');
		var text = bar.querySelector('.tq-topbar__brand-text');
		var tabs = bar.querySelector('.tq-topbar__tabs');
		var xp = bar.querySelector('.tq-topbar__xp');
		var cb = rect(brand), ct = rect(tabs), cx = rect(xp);
		var mid = function (r) { return (r.top + r.bottom) / 2; };
		var oneRow = Math.abs(mid(cb) - mid(ct)) < 8 && Math.abs(mid(ct) - mid(cx)) < 8;
		var rows = oneRow ? 1 : (Math.abs(mid(cb) - mid(cx)) < 8 && ct.top >= cx.bottom - 1 ? 2 : 'other');
		return {
			rows: rows,
			brandText: rect(text).width > 2,
			tabsScroll: tabs.scrollWidth > tabs.clientWidth + 1,
			pillOneLine: lines(xp) === 1,
			pillInside: cx.right <= rect(bar).right + 0.5,
			barHeight: Math.round(rect(bar).height)
		};
	}
	function small(scope) {
		return all('button,select,input,a.tq-btn,.tq-tab,a.tq-work__link', scope).filter(function (b) {
			var r = rect(b);
			return r.height > 0 && r.width > 0 && r.height < 44;
		}).map(function (b) { return b.textContent.trim().slice(0, 18) + ':' + Math.round(rect(b).height); });
	}
	var R = { window: innerWidth };
	wait(500).then(function () {
		var panel = document.querySelector('.tq-chapter');
		R.panel = Math.round(rect(panel).width);
		R.home = barInfo(panel.querySelector('.tq-topbar'));
		R.teacher = !!panel.querySelector('.tq-topbar--teacher');
		(function () {
			var bar = panel.querySelector('.tq-topbar'), cs = getComputedStyle(bar);
			var tabs = bar.querySelector('.tq-topbar__tabs');
			var tabsW = [].slice.call(tabs.children).reduce(function (t, li) { return t + rect(li).width; }, 0) + 7 * (tabs.children.length - 1) + 12;
			var brandFull = bar.querySelector('.tq-topbar__star').getBoundingClientRect().width + bar.querySelector('.tq-topbar__brand-text').scrollWidth;
			R.barNeedsWithBrand = Math.ceil(parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight) + brandFull + 12 + tabsW + 12 + rect(bar.querySelector('.tq-topbar__xp')).width);
			R.barNeedsStarOnly = Math.ceil(R.barNeedsWithBrand - bar.querySelector('.tq-topbar__brand-text').scrollWidth);
		}());
		var hero = rect(document.querySelector('.tq-start'));
		var card = rect(document.querySelector('.tq-start__copy'));
		var robot = rect(document.querySelector('.tq-start__map rect[rx="13"]'));
		var route = rect(document.querySelector('.tq-start__map path[stroke-width="12"]'));
		R.heroWidth = Math.round(hero.width);
		R.heroMode = rect(document.querySelector('.tq-start__map')).top >= card.bottom - 1 ? 'strip under card' : 'beside card';
		R.robotCovered = overlap(card, robot);
		R.routeCovered = overlap(card, route);
		R.robotInside = robot.left >= hero.left && robot.right <= hero.right && robot.top >= hero.top && robot.bottom <= hero.bottom;
		R.cardShare = Math.round(100 * card.width / hero.width) + '%';
		R.introColumns = getComputedStyle(document.querySelector('.tq-intro')).gridTemplateColumns.split(' ').length;
		R.labelLines = all('.tq-metric > span').map(lines);
		R.pageScroll = document.documentElement.scrollWidth > document.documentElement.clientWidth;
		R.overflowing = all('.tq-chapter *').filter(function (n) { return !n.closest('.tq-topbar__tabs') && rect(n).right > document.documentElement.clientWidth + 0.5; }).length;
		R.under44Home = small(panel);
		location.hash = '#tq-activity-1';
		return wait(700);
	}).then(function () {
		var screen = document.querySelector('.tq-work');
		R.screen = screen ? barInfo(screen.querySelector('.tq-topbar')) : 'no screen';
		R.screenScroll = screen ? screen.scrollWidth > screen.clientWidth : null;
		R.under44Screen = screen ? small(screen) : null;
		location.hash = '';
		return wait(300);
	}).then(function () {
		var pre = document.createElement('pre');
		pre.id = 'tq-results';
		pre.textContent = JSON.stringify(R);
		(parent !== window ? parent.document.body : document.body).appendChild(pre);
	});
}());
