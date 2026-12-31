// 0.3.4: the bar works after it moved to <body> (live count, Tool Vault tab, focus return).
(function () {
	function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	var out = [];
	function ok(name, cond, info) { out.push((cond ? 'PASS  ' : 'FAIL  ') + name + (cond ? '' : '  -> ' + info)); }
	wait(1500).then(function () {
		var holder = document.querySelector('[data-tq-lessonbar]');
		var bar = holder && holder.querySelector('.tq-topbar--lesson');
		ok('bar moved to <body>', !!bar && holder.parentElement === document.body && !document.querySelector('.tq-chapter--fill .tq-topbar'));
		ok('live verified count in the moved bar', bar && bar.querySelector('.tq-topbar__xp').textContent === '1 / 3 verified', bar && bar.querySelector('.tq-topbar__xp').textContent);
		ok('back button = course page, first in the bar', bar.firstElementChild.className === 'tq-topbar__back' && bar.firstElementChild.getAttribute('href') === 'https://example.test/courses/computer-science/');
		var vault = bar.querySelector('a[href="#tq-vault"]');
		vault.focus();
		vault.click();
		return wait(800).then(function () {
			var screen = document.querySelector('.tq-work');
			ok('Tool Vault opens from the moved bar', !!screen && location.hash === '#tq-vault', location.hash);
			ok('screen covers the bar (z-index)', !!screen && parseInt(getComputedStyle(screen).zIndex, 10) > parseInt(getComputedStyle(holder).zIndex, 10));
			var close = screen && [].slice.call(screen.querySelectorAll('.tq-topbar .tq-tab')).filter(function (t) { return t.textContent.indexOf('Chapter') !== -1; })[0];
			if (close) { close.click(); }
			return wait(800);
		}).then(function () {
			ok('screen closed, focus back on the bar tab', !document.querySelector('.tq-work:not([hidden])') || location.hash === '', location.hash);
			ok('focus returned to the Tool Vault tab', document.activeElement === vault, document.activeElement && document.activeElement.outerHTML.slice(0, 60));
		});
	}).catch(function (e) { ok('no exception', false, e && e.stack); }).then(function () {
		var p = document.createElement('pre'); p.id = 'tq-results'; p.textContent = out.join('\n'); document.body.appendChild(p);
	});
}());
