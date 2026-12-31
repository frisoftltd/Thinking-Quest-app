# 0.12.0 real-keyboard checks (synthetic pages only): learner My badges and the bell badge item, the
# celebration card (keyboard, focus, motion and reduced motion), teacher grid and award panel (Tab into the
# dialog, focus trap, radios, Esc, award by keyboard), My learners (search, sort, row link), Home diamonds and
# celebration, focus rings, contrast of the new controls, no console errors.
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
RING = r"""(el) => { const c = getComputedStyle(el); return (c.outlineStyle !== 'none' && parseFloat(c.outlineWidth) >= 2) || (c.boxShadow && c.boxShadow !== 'none'); }"""
MOVING = r"""(sel) => [...document.querySelectorAll(sel)].filter(e => { const c = getComputedStyle(e); const d = s => s.split(',').some(x => parseFloat(x) > 0.01); return d(c.transitionDuration) || (c.animationName !== 'none' && d(c.animationDuration)) || (e.getAnimations && e.getAnimations().length > 0); }).map(e => e.className.baseVal !== undefined ? e.className.baseVal : e.className).slice(0, 3)"""
def act(pg): return pg.evaluate("() => { const e = document.activeElement; return e ? (e.id || '') + '|' + (e.getAttribute('class') || '') + '|' + [...e.attributes].map(a => a.name).join(',') : ''; }")
def focused(pg, sel): return pg.evaluate('(s) => { const e = document.activeElement; return !!e && e.matches(s); }', sel)

def page(b, url, w, h, rm=None):
    ctx = b.new_context(viewport={'width': w, 'height': h}, reduced_motion=rm or 'no-preference'); pg = ctx.new_page()
    ctx.add_init_script("window.__anim = 0; (function () { var a = Element.prototype.animate; Element.prototype.animate = function () { window.__anim++; return a.apply(this, arguments); }; }());")
    errs = []
    pg.on('console', lambda m: errs.append(m.text) if m.type == 'error' and 'example.test' not in str(m.location.get('url', '')) else None)
    pg.on('pageerror', lambda e: errs.append('pageerror: ' + str(e)))
    pg.route('**/example.test/**', lambda r: r.abort())
    pg.goto(U + url); pg.wait_for_timeout(1200)
    return ctx, pg, errs

def tab_to(pg, test, limit=150):
    for _ in range(limit):
        pg.keyboard.press('Tab')
        if focused(pg, test): return True
    return False

def go(pg, h, sel):
    pg.wait_for_selector('.tq-work'); pg.evaluate("(h) => { location.hash = h; }", h)
    pg.wait_for_selector(sel, timeout=10000); pg.wait_for_timeout(300)

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])

    # 1. Learner: My badges, the bell badge item.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l120-learner.html?shot#tq-badges', w, h); t = 'learner %d' % w
        pg.wait_for_selector('.tq-bg__slots', timeout=10000); pg.wait_for_timeout(300)
        chk(t + ': "Not yet" contrast >= 4.5', pg.locator('.tq-bg__slot--empty .tq-bg__state').first.evaluate(LUM) >= 4.5, pg.locator('.tq-bg__slot--empty .tq-bg__state').first.evaluate(LUM))
        chk(t + ': badge name contrast >= 4.5', pg.locator('.tq-bg__name').first.evaluate(LUM) >= 4.5, pg.locator('.tq-bg__name').first.evaluate(LUM))
        chk(t + ': "Your teacher wrote" text contrast >= 4.5', pg.locator('.tq-bg__said-text').first.evaluate(LUM) >= 4.5, pg.locator('.tq-bg__said-text').first.evaluate(LUM))
        chk(t + ': history contrast >= 4.5', pg.locator('.tq-bg__hval').last.evaluate(LUM) >= 4.5, pg.locator('.tq-bg__hval').last.evaluate(LUM))
        chk(t + ': Tab reaches the bell', tab_to(pg, '[data-tq-bell-btn]'))
        pg.evaluate("() => { document.querySelectorAll('[data-tq-kb-bell]').forEach(e => e.removeAttribute('data-tq-kb-bell')); document.activeElement.setAttribute('data-tq-kb-bell', ''); }")
        btn = pg.locator('[data-tq-kb-bell]')
        pg.keyboard.press('Enter'); pg.wait_for_timeout(600)
        panel = btn.locator('xpath=ancestor::*[@data-tq-bell][1]').locator('[data-tq-bell-panel]')
        chk(t + ': Enter opens the bell with the badge item', panel.is_visible() and 'You earned the Evidence Detective badge!' in panel.inner_text(), panel.inner_text()[:120] if panel.is_visible() else '')
        chk(t + ': Tab reaches the badge item link', tab_to(pg, '[data-tq-bell-panel] a[href$="#tq-badges"]', 30), act(pg))
        pg.keyboard.press('Escape'); pg.wait_for_timeout(150)
        chk(t + ': Esc closes, focus back on the bell', focused(pg, '[data-tq-kb-bell]'), act(pg))
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()

    # 2. Celebration on the chapter page, with and without reduced motion.
    for rm in ('no-preference', 'reduce'):
        ctx, pg, errs = page(b, 'l120-new.html?shot#tq-activities', 1440, 900, rm); t = 'celebration (%s)' % rm
        pg.wait_for_selector('[data-tq-bg-cele]', timeout=10000)
        moving = pg.evaluate(MOVING, '[data-tq-bg-cele], [data-tq-bg-cele] *')
        if rm == 'reduce': chk(t + ': no animation', not moving, moving)
        else: chk(t + ': animated', bool(moving), moving)
        chk(t + ': Tab reaches "Great!"', tab_to(pg, '[data-tq-bg-dismiss]'), act(pg))
        chk(t + ': focus ring', pg.locator('[data-tq-bg-dismiss]').evaluate(RING))
        chk(t + ': "Great!" contrast >= 4.5', pg.locator('[data-tq-bg-dismiss]').evaluate(LUM) >= 4.5, pg.locator('[data-tq-bg-dismiss]').evaluate(LUM))
        chk(t + ': title contrast >= 4.5', pg.locator('.tq-badge-cele__title').evaluate(LUM) >= 4.5, pg.locator('.tq-badge-cele__title').evaluate(LUM))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(300)
        chk(t + ': Enter removes the card, focus on the screen title', pg.locator('[data-tq-bg-cele]').count() == 0 and focused(pg, '#tq-work-title'), act(pg))
        chk(t + ': marked seen once', pg.evaluate("() => window.__badges.log.filter(l => /^POST me\\/badges\\/seen/.test(l)).length") == 1)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()

    # 3. Teacher grid and award panel by keyboard.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l120-teacher.html?shot#tq-t-badges', w, h); t = 'grid %d' % w
        pg.wait_for_selector('.tq-bg__grid', timeout=10000); pg.wait_for_timeout(300)
        chk(t + ': Tab reaches a slot', tab_to(pg, '[data-tq-bg-slot]', 200), act(pg))
        chk(t + ': slot focus ring', pg.evaluate("() => document.activeElement.matches('[data-tq-bg-slot]')") and pg.evaluate('(r) => (new Function("return " + r))()(document.activeElement)', RING))
        chk(t + ': Tab reaches Ama Test architect slot', focused(pg, '[data-tq-bg-slot="101:architect"]') or tab_to(pg, '[data-tq-bg-slot="101:architect"]', 20), act(pg))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-bg-panel] .tq-bg__form', timeout=8000); pg.wait_for_timeout(200)
        chk(t + ': Enter opens the dialog, focus inside', pg.evaluate("() => !!document.activeElement.closest('[role=dialog]')"), act(pg))
        trapped = True
        for _ in range(40):
            pg.keyboard.press('Tab')
            if not pg.evaluate("() => !!document.activeElement.closest('[role=dialog]')"): trapped = False; break
        chk(t + ': Tab stays inside the dialog', trapped, act(pg))
        pg.keyboard.press('Escape'); pg.wait_for_timeout(200)
        chk(t + ': Esc closes, focus back on the slot', pg.locator('[data-tq-bg-panel]').count() == 0 and focused(pg, '[data-tq-bg-slot="101:architect"]'), act(pg))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-bg-panel] .tq-bg__form', timeout=8000); pg.wait_for_timeout(200)
        chk(t + ': "Look for" help contrast >= 4.5', pg.locator('.tq-bg__help-text').first.evaluate(LUM) >= 4.5, pg.locator('.tq-bg__help-text').first.evaluate(LUM))
        chk(t + ': "Direct assistance" note contrast >= 4.5', pg.locator('.tq-bg__direct').evaluate(LUM) >= 4.5, pg.locator('.tq-bg__direct').evaluate(LUM))
        chk(t + ': Tab reaches the evidence radio', tab_to(pg, 'input[name="tq-bg-ev"]', 30), act(pg))
        pg.keyboard.press('Space'); pg.wait_for_timeout(400)
        chk(t + ': Space picks the evidence, work shown', pg.locator('input[name="tq-bg-ev"]').first.is_checked() and 'Synthetic plan 1' in pg.locator('[data-tq-bg-work]').inner_text(), pg.locator('[data-tq-bg-work]').inner_text()[:80])
        chk(t + ': Tab reaches independence', tab_to(pg, 'input[name="tq-bg-ind"]', 10), act(pg))
        pg.keyboard.press('ArrowDown'); pg.wait_for_timeout(100)
        chk(t + ': arrow keys move between the two options', pg.locator('input[name="tq-bg-ind"][value="guided"]').is_checked() or pg.locator('input[name="tq-bg-ind"][value="independent"]').is_checked())
        chk(t + ': radio focus ring', pg.evaluate('(r) => (new Function("return " + r))()(document.activeElement)', RING))
        chk(t + ': Tab reaches the explanation', tab_to(pg, '#tq-bg-exp', 10), act(pg))
        ex = 'You compared three strategies and chose the shortest safe one.'
        pg.keyboard.type(ex)
        chk(t + ': counter follows typing', '%d / 500' % len(ex) in pg.locator('.tq-bg__counter').inner_text(), pg.locator('.tq-bg__counter').inner_text())
        chk(t + ': Tab reaches Award', tab_to(pg, '[data-tq-bg-award]', 10), act(pg))
        chk(t + ': Award contrast >= 4.5', pg.locator('[data-tq-bg-award]').evaluate(LUM) >= 4.5, pg.locator('[data-tq-bg-award]').evaluate(LUM))
        chk(t + ': Award focus ring', pg.locator('[data-tq-bg-award]').evaluate(RING))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(800)
        chk(t + ': Enter awards, dialog closes, focus back on the slot (now earned)', pg.locator('[data-tq-bg-panel]').count() == 0 and focused(pg, '[data-tq-bg-slot="101:architect"].is-earned'), act(pg))
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()

    # 4. My learners by keyboard.
    ctx, pg, errs = page(b, 'l120-teacher.html?shot#tq-t-learners', 1440, 900); t = 'roster'
    pg.wait_for_selector('.tq-bg__roster', timeout=10000); pg.wait_for_timeout(300)
    chk(t + ': Tab reaches the search', tab_to(pg, '#tq-bg-search', 200), act(pg))
    chk(t + ': search focus ring', pg.locator('#tq-bg-search').evaluate(RING))
    pg.keyboard.type('bo'); pg.wait_for_timeout(200)
    chk(t + ': typing filters the rows', pg.locator('.tq-bg__roster tbody tr').count() == 1, pg.locator('.tq-bg__roster tbody tr').count())
    pg.keyboard.press('Control+A'); pg.keyboard.press('Backspace'); pg.wait_for_timeout(200)
    chk(t + ': Tab reaches the sort', tab_to(pg, '#tq-bg-sort', 5), act(pg))
    pg.keyboard.press('ArrowDown'); pg.wait_for_timeout(200)
    chk(t + ': arrow key changes the sort', pg.locator('#tq-bg-sort').input_value() == 'waiting', pg.locator('#tq-bg-sort').input_value())
    chk(t + ': cell contrast >= 4.5', pg.locator('.tq-bg__roster .tq-bg__cell-val').first.evaluate(LUM) >= 4.5, pg.locator('.tq-bg__roster .tq-bg__cell-val').first.evaluate(LUM))
    chk(t + ': Tab reaches a learner link', tab_to(pg, 'a.tq-bg__rlink', 5), act(pg))
    chk(t + ': link focus ring', pg.evaluate('(r) => (new Function("return " + r))()(document.activeElement)', RING))
    pg.keyboard.press('Enter'); pg.wait_for_timeout(600)
    chk(t + ': Enter opens the learner view', pg.evaluate("() => /^#tq-learner-\\d+$/.test(location.hash)"), pg.evaluate('() => location.hash'))
    chk(t + ': no console errors', not errs, errs[:3])
    ctx.close()

    # 5. Home: diamonds and celebration, with and without reduced motion.
    for rm in ('no-preference', 'reduce'):
        ctx, pg, errs = page(b, 'h120-home.html?shot', 1440, 900, rm); t = 'home (%s)' % rm
        pg.wait_for_selector('[data-tq-badge-cele]', timeout=10000)
        moving = pg.evaluate(MOVING, '[data-tq-badge-cele], [data-tq-badge-cele] *'); calls = pg.evaluate('() => window.__anim')
        if rm == 'reduce': chk(t + ': no animation', not moving and calls == 0, (moving, calls))
        else: chk(t + ': animated', bool(moving) or calls > 0, (moving, calls))
        chk(t + ': Tab reaches a diamond link', tab_to(pg, '.tq-dash-hero__badges a', 200), act(pg))
        chk(t + ': diamond focus ring', pg.evaluate('(r) => (new Function("return " + r))()(document.activeElement)', RING))
        chk(t + ': Tab reaches "Great!"', tab_to(pg, '[data-tq-badge-dismiss]', 30), act(pg))
        chk(t + ': "Great!" focus ring', pg.locator('[data-tq-badge-dismiss]').evaluate(RING))
        chk(t + ': "Great!" contrast >= 4.5', pg.locator('[data-tq-badge-dismiss]').evaluate(LUM) >= 4.5, pg.locator('[data-tq-badge-dismiss]').evaluate(LUM))
        chk(t + ': title contrast >= 4.5', pg.locator('[data-tq-badge-cele] h2').evaluate(LUM) >= 4.5, pg.locator('[data-tq-badge-cele] h2').evaluate(LUM))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(300)
        chk(t + ': Enter removes the card, focus not lost', pg.locator('[data-tq-badge-cele]').count() == 0 and not focused(pg, 'body'), act(pg))
        chk(t + ': no console errors', not [e for e in errs if 'Failed to load resource' not in e], errs[:3])
        ctx.close()
    b.close()
print('%d of %d checks passed.' % (n - fails, n))
