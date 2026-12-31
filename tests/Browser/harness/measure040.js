// Prints rects of ours for comparison with V1.5 dumps (scratch only).
(function () {
	var map = {
		'.nav-rail': '.tq-proj__rail', '.nav-rail .btn': '.tq-proj__rail button', '.overlay main > .eyebrow': '.tq-proj__eyebrow', '.overlay main h1': '#tq-work-title',
		'.focusdesc': '.tq-proj__desc', '.overlay main p.noticebox': '.tq-proj__notice', '#work': '.tq-proj__work', '#work label.eyebrow': '.tq-proj__label', '#thought': '.tq-proj__text',
		'.savebar': '.tq-work__savebar', '.savebar .btn': '.tq-work__savebar button', '.fileline': '.tq-work__filebox', '.fileline b': '.tq-work__filehead', '.fileline p': '.tq-work__filebox p',
		'.tip': '.tq-proj__tip', 'details': '.tq-proj__details', '.trial': '.tq-proj__trial', '.trial h3': '.tq-proj__trial h4', '.trial label': '.tq-proj__trial label', '.trial textarea': '.tq-proj__trial textarea',
		'.trial select': '.tq-proj__trial select', '.trial .row': '.tq-proj__trial .tq-proj__row', '.trial .row .btn': '.tq-proj__trial .tq-proj__row button', '#tests > .btn': '.tq-proj__addtest',
		'article.trial': 'article.tq-proj__trial', 'article.trial b': 'article.tq-proj__trial b', 'article.trial p': 'article.tq-proj__trial p', '#tests .btn': '.tq-proj__tests .tq-work__btn',
		'.split': '.tq-proj__split', '.split h2': '.tq-proj__h3', '.castle': '.tq-proj__castle', '.stack': '.tq-proj__stack', '.command': '.tq-proj__command', '.command b': '.tq-proj__command b', '.command .tiny': '.tq-proj__command .tq-proj__tiny',
		'.quest-hint': '.tq-proj__hint', '.journey-grid': '.tq-proj__grid', '.journey-item': '.tq-proj__stage', '.journey-item .pill': '.tq-proj__pill', '.journey-item .btn': '.tq-proj__stage button', '.overlay main > .panel': '.tq-proj__panel',
		'.overlay main .noticebox': '.tq-proj__notice', '.overlay main > p.small': '.tq-proj > .tq-proj__small', '.soft-note': '.tq-phase--project .tq-soft-note', '#openProject': '.tq-phase--project .tq-btn--cyan', '#previewProject': '.tq-phase--project .tq-btn--secondary', '.panel h2': '.tq-phase--project h2'
	};
	setTimeout(function () {
		var out = {};
		Object.keys(map).forEach(function (k) { var n = document.querySelector(map[k]); if (n) { var r = n.getBoundingClientRect(), cs = getComputedStyle(n); out[k] = { _rect: [Math.round(r.left), Math.round(r.top), Math.round(r.width), Math.round(r.height)], padding: cs.padding, margin: cs.margin, 'font-size': cs.fontSize, 'line-height': cs.lineHeight }; } });
		var pre = document.createElement('pre'); pre.id = 'tqdump'; pre.textContent = JSON.stringify(out); document.body.appendChild(pre);
	}, 5200);
}());
