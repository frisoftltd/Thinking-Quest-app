# 0.9.3 real-keyboard checks (synthetic pages only): Tab order skips disabled items, Student demo and
# Back to teacher view by keyboard, phone More list, card buttons, contrast, console errors.
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
n = fails = 0
def chk(name, ok, info=''):
    global n, fails
    n += 1
    if not ok: fails += 1
    print(('PASS ' if ok else 'FAIL ') + name + ('' if ok else '  ' + str(info)), flush=True)
LUM = r"""(el) => {
  const rgb = s => (s.match(/[\d.]+/g) || []).map(Number);
  const lum = c => { const a = c.slice(0, 3).map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2]; };
  const bgOf = e => { while (e) { const c = rgb(getComputedStyle(e).backgroundColor); if (c.length === 3 || (c.length === 4 && c[3] > 0.5)) return c; e = e.parentElement; } return [255, 255, 255]; };
  const fg = rgb(getComputedStyle(el).color), bg = bgOf(el);
  const L1 = lum(fg), L2 = lum(bg);
  return Math.round(((Math.max(L1, L2) + 0.05) / (Math.min(L1, L2) + 0.05)) * 100) / 100; }"""
RING = r"""(el) => { const c = getComputedStyle(el); return { ok: (c.outlineStyle !== 'none' && parseFloat(c.outlineWidth) >= 2) || (c.boxShadow && c.boxShadow !== 'none'), desc: c.outlineStyle + ' ' + c.outlineWidth + ' | ' + c.boxShadow }; }"""
ACTIVE = r"""() => { const e = document.activeElement; if (!e || e === document.body) return ''; const li = e.closest('li'); return (li ? li.className : '') + ' :: ' + e.tagName + ' ' + (e.getAttribute('class') || '') + ' ' + (e.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 40); }"""

def tab_walk(pg, limit=80):
    seen = []
    pg.evaluate('() => { document.activeElement && document.activeElement.blur(); window.scrollTo(0, 0); }')
    pg.mouse.click(2, 2)
    for _ in range(limit):
        pg.keyboard.press('Tab'); a = pg.evaluate(ACTIVE)
        if not a or a in seen: break
        seen.append(a)
    return seen

def page(b, name, w, h):
    ctx = b.new_context(viewport={'width': w, 'height': h}); pg = ctx.new_page()
    errs = []
    pg.on('console', lambda m: errs.append(m.text) if m.type == 'error' and 'example.test' not in str(m.location.get('url', '')) else None)
    pg.on('pageerror', lambda e: errs.append('pageerror: ' + str(e)))
    pg.route('**/example.test/**', lambda r: r.abort())
    pg.goto(U + name + '.html?shot'); pg.wait_for_timeout(900)
    return ctx, pg, errs

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    # 1. Instructor without a course: disabled items never get focus; the rest does.
    for name in ('n93-notice', 'n93-notice-ann'):
        ctx, pg, errs = page(b, name, 1440, 900); t = name + ' 1440'
        seen = tab_walk(pg)
        chk(t + ': no console errors', not errs, errs[:3])
        chk(t + ': Tab never lands on a disabled item', not any('tq-nav-off' in s for s in seen), [s for s in seen if 'tq-nav-off' in s][:3])
        chk(t + ': Tab reaches Class overview, Courses, Announcements, Profile', all(any('tq-ts-item-' + k in s for s in seen) for k in ('overview', 'my-courses', 'announcements', 'profile')), len(seen))
        chk(t + ': no Student demo control in the Tab order', not any('tq-demo-btn' in s for s in seen))
        el = pg.query_selector('.tq-notice p') if name == 'n93-notice' else None
        if el: cr = pg.evaluate(LUM, el); chk(t + ': notice text contrast >= 4.5', cr >= 4.5, cr)
        off = pg.query_selector('.tq-nav-off .tq-nav-off__name')
        if off: print('INFO ' + t + ': disabled label contrast ' + str(pg.evaluate(LUM, off)) + ' (disabled controls are exempt from 1.4.3)', flush=True)
        ctx.close()
        ctx, pg, errs = page(b, name, 390, 844); t = name + ' 390'
        more = pg.query_selector('.tq-ls--phone [data-tq-more]')
        chk(t + ': More button present', bool(more))
        if more:
            more.focus(); pg.keyboard.press('Enter'); pg.wait_for_timeout(300)
            items = pg.evaluate("() => Array.from(document.querySelectorAll('.tq-ls--phone [role=\"menuitem\"]')).filter(e => e.getBoundingClientRect().height > 0).map(e => [e.tagName, e.getAttribute('aria-disabled'), e.tabIndex, e.textContent.replace(/\\s+/g, ' ').trim()])")
            dis = [i for i in items if i[1] == 'true']
            chk(t + ': More list opens by keyboard', len(items) > 0, items[:3])
            chk(t + ': More list marks Activities / My projects disabled, not focusable', any('Activities' in i[3] for i in dis) and all(i[0] != 'A' and i[2] < 0 for i in dis), dis[:4])
            pg.keyboard.press('Escape'); pg.wait_for_timeout(200)
            chk(t + ': Escape closes More', more.get_attribute('aria-expanded') == 'false')
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    # 2. Reviewer: Student demo in the slim bar by keyboard.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'st91-home', w, h); t = 'st91-home ' + str(w)
        btn = pg.query_selector('.tq-topbar .tq-demo-btn')
        chk(t + ': Student demo button present, 44px', bool(btn) and btn.bounding_box()['height'] >= 44, btn and btn.bounding_box())
        if btn:
            chk(t + ': Student demo has an accessible name', 'Student demo' in (btn.inner_text() + (btn.get_attribute('aria-label') or '') + pg.evaluate('(e) => e.textContent', btn)))
            pg.mouse.click(2, 2); seen = tab_walk(pg)
            chk(t + ': Student demo reachable by Tab', any('tq-demo-btn' in s for s in seen), len(seen))
            btn.focus(); r = pg.evaluate(RING, btn); chk(t + ': Student demo focus ring', r['ok'], r['desc'])
            cr = pg.evaluate(LUM, btn); chk(t + ': Student demo text contrast >= 4.5', cr >= 4.5, cr)
            href = btn.get_attribute('href') or ''
            chk(t + ': Student demo opens the learner preview with the flag', 'tq_demo=1' in href or '/p/77/' in href, href)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    # 3. Demo pages: Back to teacher view by keyboard (switches the Tutor view first, then follows the link).
    for name in ('d93-home', 'd93-courses', 'd93-calendar', 'd93-sv-courses'):
        for w, h in ((1440, 900), (390, 844)):
            ctx, pg, errs = page(b, name, w, h); t = name + ' ' + str(w)
            back = pg.query_selector('.tq-topbar .tq-demo-btn--back')
            seen = tab_walk(pg)
            chk(t + ': Back to teacher view reachable by Tab', any('tq-demo-btn--back' in s for s in seen), len(seen))
            back.focus(); r = pg.evaluate(RING, back); chk(t + ': Back focus ring', r['ok'], r['desc'])
            cr = pg.evaluate(LUM, back); chk(t + ': Back text contrast >= 4.5', cr >= 4.5, cr)
            note = pg.query_selector('[data-tq-demo-note]'); cr = pg.evaluate(LUM, note); chk(t + ': note text contrast >= 4.5', cr >= 4.5, cr)
            if 'courses' in name:
                cb = pg.query_selector('.tq-ccard__btn')
                cb.focus(); r = pg.evaluate(RING, cb); chk(t + ': card button focus ring', r['ok'], r['desc'])
                cr = pg.evaluate(LUM, cb); chk(t + ': card button contrast >= 4.5', cr >= 4.5, cr)
            sw = back.get_attribute('data-tq-switch-view') is not None
            if sw:
                posts = []
                pg.expose_function('tqRec', lambda s: posts.append('POST ' + s))
                pg.evaluate("""() => { const f = window.fetch; window.fetch = function (u, o) { const b = o && o.body ? String(o.body) : ''; window.tqRec(String(u) + ' ' + b); return Promise.resolve(new Response('{"success":true}')); }; }""")
                pg.unroute('**/example.test/**'); pg.route('**/example.test/**', lambda r: (posts.append('NAV ' + r.request.url) if r.request.resource_type == 'document' else None, r.abort()))
                back.focus(); pg.keyboard.press('Enter'); pg.wait_for_timeout(1200)
                chk(t + ': Enter on Back posts the switch (current_mode=student) then follows the link', any('current_mode=student' in x for x in posts) and any(x.startswith('NAV ') and '/p/77/' in x for x in posts), posts[:3])
            else:
                chk(t + ': Back without switch is a plain link to the landing', '/p/77/' in (back.get_attribute('href') or ''), back.get_attribute('href'))
            chk(t + ': no console errors', not errs, errs[:3])
            ctx.close()
    # 4. Learner Courses and restyled pages: contrast of card text, console errors.
    for name in ('c93-140', 'c93-144', 'c93-145', 'c93-cal', 'c93-acc', 'c93-home'):
        ctx, pg, errs = page(b, name, 1440, 900); t = name + ' 1440'
        for sel, label in (('.tq-ccard__title', 'card title'), ('.tq-ccard__pct', 'card percent'), ('.tq-ccard__btn', 'card button'), ('.tq-ccard__initials', 'initials')):
            el = pg.query_selector(sel)
            if el: cr = pg.evaluate(LUM, el); chk(t + ': ' + label + ' contrast >= ' + ('3' if label == 'initials' else '4.5'), cr >= (3 if label == 'initials' else 4.5), cr)
        for sel, label in (('.tq-mock-content .tutor-btn-primary', 'primary button'), ('.tq-mock-content a', 'link')):
            el = pg.query_selector(sel)
            if el: cr = pg.evaluate(LUM, el); chk(t + ': restyled ' + label + ' contrast >= 4.5', cr >= 4.5, cr)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    b.close()
print(f'{n - fails} of {n} checks passed.')
