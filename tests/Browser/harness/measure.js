(function () {
	setTimeout(function () {
		var out = [];
		var bar = document.querySelector('.tq-chapter .tq-topbar');
		var brand = bar.querySelector('.tq-topbar__brand');
		var tabs = bar.querySelector('.tq-topbar__tabs');
		var xp = bar.querySelector('.tq-topbar__xp');
		// Natural (unwrapped) widths.
		tabs.style.flexWrap = 'nowrap';
		var tabW = [].slice.call(tabs.children).reduce(function (s, li) { return s + li.getBoundingClientRect().width; }, 0) + 7 * (tabs.children.length - 1);
		out.push('panel=' + Math.round(document.querySelector('.tq-chapter').getBoundingClientRect().width));
		out.push('brand=' + Math.round(brand.scrollWidth) + ' tabs=' + Math.round(tabW) + ' (' + tabs.children.length + ' tabs) xp=' + Math.round(xp.getBoundingClientRect().width));
		var card = document.querySelector('.tq-start__copy').getBoundingClientRect();
		var robot = document.querySelector('.tq-start__map rect[rx="13"]').getBoundingClientRect();
		var hero = document.querySelector('.tq-start').getBoundingClientRect();
		out.push('hero=' + Math.round(hero.width) + ' card right=' + Math.round(card.right - hero.left) + ' robot left=' + Math.round(robot.left - hero.left) + ' covered=' + (robot.left < card.right));
		var labels = [].slice.call(document.querySelectorAll('.tq-metric > span')).map(function (s) { return Math.round(s.getBoundingClientRect().height / parseFloat(getComputedStyle(s).lineHeight)); });
		out.push('metric label lines=' + labels.join(','));
		var p = document.createElement('pre'); p.id = 'tq-results'; p.textContent = out.join('\n'); document.body.appendChild(p);
	}, 600);
}());
