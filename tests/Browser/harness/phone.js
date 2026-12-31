(function () {
	function w(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
	function all(s, r) { return [].slice.call((r || document).querySelectorAll(s)); }
	function inScroller(n) { return !!n.closest('.tq-topbar__tabs'); }
	function check(scope, label, out) {
		var wide = all('*', scope).filter(function (n) { return !inScroller(n) && n.getBoundingClientRect().right > innerWidth + 0.5; }).map(function (n) { return n.className || n.tagName; });
		var small = all('button,select,input,a.tq-btn,.tq-tab,a.tq-work__link', scope).filter(function (b) { var r = b.getBoundingClientRect(); return r.height > 0 && r.height < 44; }).map(function (b) { return b.textContent.trim().slice(0, 24) + ':' + Math.round(b.getBoundingClientRect().height); });
		out.push(label + ': docScroll=' + document.documentElement.scrollWidth + ' iw=' + innerWidth + ' overflowing=' + JSON.stringify(wide.slice(0, 6)) + ' under44=' + JSON.stringify(small));
	}
	var out = ['innerWidth=' + innerWidth];
	w(500).then(function () {
		check(document.querySelector('.tq-chapter'), 'home', out);
		out.push('intro columns=' + getComputedStyle(document.querySelector('.tq-intro')).gridTemplateColumns.split(' ').length + ' topbar position=' + getComputedStyle(document.querySelector('.tq-topbar')).position + ' tabs scroll=' + getComputedStyle(document.querySelector('.tq-topbar__tabs')).overflowX);
		var row = document.querySelector('.tq-row__right').getBoundingClientRect();
		var d = document.querySelector('.tq-row__desc').getBoundingClientRect();
		out.push('row pill and button below the text=' + (row.top >= d.bottom - 1));
		location.hash = '#tq-activity-1';
		return w(600);
	}).then(function () {
		check(document.querySelector('.tq-work'), 'activity', out);
		out.push('screen topbar position=' + getComputedStyle(document.querySelector('.tq-work .tq-topbar')).position);
		location.hash = '#tq-vault';
		return w(500);
	}).then(function () {
		check(document.querySelector('.tq-work'), 'vault', out);
	}).then(function () {
		var p = document.createElement('pre');
		p.id = 'tq-results';
		p.textContent = out.join('\n');
		(parent !== window ? parent.document.body : document.body).appendChild(p);
	});
}());
