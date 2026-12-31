# 0.10.0 real-keyboard checks (synthetic pages only): bell by keyboard (Tab, Enter, Esc), learner Join by
# Tab, teacher plan form by keyboard (open, Tab through fields, confirm with Esc-free buttons), focus rings,
# contrast of the new controls, no console errors.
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
def act(pg): return pg.evaluate("() => { const e = document.activeElement; return e ? (e.id || '') + '|' + (e.getAttribute('class') || '') + '|' + [...e.attributes].map(a => a.name).join(',') : ''; }")

def page(b, url, w, h):
    ctx = b.new_context(viewport={'width': w, 'height': h}); pg = ctx.new_page()
    errs = []
    pg.on('console', lambda m: errs.append(m.text) if m.type == 'error' and 'example.test' not in str(m.location.get('url', '')) else None)
    pg.on('pageerror', lambda e: errs.append('pageerror: ' + str(e)))
    pg.route('**/example.test/**', lambda r: r.abort())
    pg.goto(U + url); pg.wait_for_timeout(1200)
    return ctx, pg, errs

def tab_to(pg, test, limit=150):
    for _ in range(limit):
        pg.keyboard.press('Tab')
        if pg.evaluate('(t) => { const e = document.activeElement; return !!e && e.matches(t); }', test): return True
    return False

def bell_kb(pg, t):
    chk(t + ': Tab reaches the bell', tab_to(pg, '[data-tq-bell-btn]'))
    # Two bells exist on a lesson screen (the shell bar is copied over the screen): use the one Tab reached.
    pg.evaluate("() => { document.querySelectorAll('[data-tq-kb-bell]').forEach(e => e.removeAttribute('data-tq-kb-bell')); document.activeElement.setAttribute('data-tq-kb-bell', ''); }")
    btn = pg.locator('[data-tq-kb-bell]')
    chk(t + ': the bell Tab reaches is the one on top', btn.evaluate("b => { const r = b.getBoundingClientRect(); const h = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return !!h && b.contains(h); }"))
    chk(t + ': bell focus ring', btn.evaluate(RING))
    chk(t + ': bell contrast >= 3', btn.evaluate(LUM) >= 3, btn.evaluate(LUM))
    pg.keyboard.press('Enter'); pg.wait_for_timeout(500)
    chk(t + ': Enter opens the panel', btn.get_attribute('aria-expanded') == 'true' and btn.locator('xpath=ancestor::*[@data-tq-bell][1]').locator('[data-tq-bell-panel]').is_visible())
    pg.keyboard.press('Tab')
    inside = pg.evaluate("() => !!document.activeElement.closest('[data-tq-bell-panel]')")
    chk(t + ': next Tab goes into the panel', inside, act(pg))
    pg.keyboard.press('Shift+Tab')  # Mark all as read is in the panel header, before the list.
    chk(t + ': Mark all as read reachable by keyboard', pg.evaluate("() => document.activeElement.matches('[data-tq-bell-all]')") or tab_to(pg, '[data-tq-bell-all]', 30), act(pg))
    pg.keyboard.press('Escape'); pg.wait_for_timeout(150)
    chk(t + ': Esc closes and focus is back on the bell', btn.get_attribute('aria-expanded') == 'false' and pg.evaluate("() => document.activeElement.matches('[data-tq-kb-bell]')"), act(pg))

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    # 1. Learner page: Join by keyboard, then the bell.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l100-learner.html?shot#tq-live', w, h); t = 'learner %d' % w
        pg.wait_for_selector('.tq-work'); pg.evaluate("() => { location.hash = '#tq-live'; }")
        pg.wait_for_selector('.tq-live__next [data-tq-live-join]', timeout=10000)
        pg.mouse.click(2, 2)
        chk(t + ': Tab reaches Join the class', tab_to(pg, '.tq-live__next a[data-tq-live-join][href]'))
        j = pg.locator('.tq-live__next a[data-tq-live-join]')
        chk(t + ': Join focus ring', j.evaluate(RING))
        chk(t + ': Join contrast >= 4.5', j.evaluate(LUM) >= 4.5, j.evaluate(LUM))
        chk(t + ': the off Join (Opens at) is not in the Tab order', pg.evaluate("() => [...document.querySelectorAll('a.is-off[data-tq-live-join]')].every(a => { const was = document.activeElement; a.focus(); const got = document.activeElement === a; if (was && was.focus) was.focus(); return !a.hasAttribute('href') && !got; })"))
        pg.evaluate('() => window.scrollTo(0, 0)'); pg.mouse.click(2, 2)
        bell_kb(pg, t)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    # 2. Teacher screen: plan by keyboard, confirm cancel by keyboard.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 't100-teacher.html?shot#tq-t-live', w, h); t = 'teacher %d' % w
        pg.wait_for_selector('.tq-work'); pg.evaluate("() => { location.hash = '#tq-t-live'; }")
        pg.wait_for_selector('[data-tq-live-plan]', timeout=10000)
        pg.mouse.click(2, 2)
        chk(t + ': Tab reaches Plan a live class', tab_to(pg, '[data-tq-live-plan]'))
        chk(t + ': Plan focus ring', pg.locator('[data-tq-live-plan]').evaluate(RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-live__form')
        pg.wait_for_timeout(200)
        chk(t + ': focus goes to the title field', pg.evaluate("() => document.activeElement.id") == 'tq-live-f-title', act(pg))
        order = []
        for _ in range(10):
            pg.keyboard.press('Tab'); order.append(pg.evaluate("() => document.activeElement.id || document.activeElement.textContent.trim().slice(0, 20)"))
        order = [x for i, x in enumerate(order) if i == 0 or x != order[i - 1]]  # date/time inputs have inner parts (day, month...)
        chk(t + ': Tab order date, time, length, link, note', order[:5] == ['tq-live-f-date', 'tq-live-f-time', 'tq-live-f-length', 'tq-live-f-meet', 'tq-live-f-note'], order)
        pg.evaluate("() => { const set = (id, v) => { const e = document.getElementById(id); e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); }; const d = new Date(Date.now() + 86400000); set('tq-live-f-date', d.toISOString().slice(0, 10)); set('tq-live-f-time', '17:00'); }")
        pg.focus('#tq-live-f-meet'); pg.keyboard.type('https://meet.google.com/kbd-test-abc')
        tab_to(pg, '.tq-live__form .tq-live__btn--main', 10)
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-live__done', timeout=8000)
        pg.wait_for_timeout(200)
        chk(t + ': planned by keyboard, message gets focus', pg.evaluate("() => document.activeElement.classList.contains('tq-live__done')"), act(pg))
        pg.mouse.click(2, 2)
        chk(t + ': Tab reaches Cancel class', tab_to(pg, '[data-tq-live-cancel]'))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-live-yes]'); pg.wait_for_timeout(150)
        chk(t + ': confirm: focus on Yes, cancel it', pg.evaluate("() => document.activeElement.matches('[data-tq-live-yes]')"), act(pg))
        pg.keyboard.press('Tab')
        chk(t + ': Tab moves to Keep it', 'Keep it' in pg.evaluate("() => document.activeElement.textContent"), act(pg))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(200)
        chk(t + ': Keep it returns focus to Cancel class', pg.evaluate("() => document.activeElement.matches('[data-tq-live-cancel]')"), act(pg))
        chk(t + ': Keep it sent nothing', not pg.evaluate("() => window.__live.log.some(l => /cancel$/.test(l))"))
        chk(t + ': Cancel class contrast >= 4.5', pg.locator('[data-tq-live-cancel]').first.evaluate(LUM) >= 4.5, pg.locator('[data-tq-live-cancel]').first.evaluate(LUM))
        pg.evaluate('() => window.scrollTo(0, 0)'); pg.mouse.click(2, 2)
        bell_kb(pg, t)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    # 3. Home: Join on the Next class card, then the bell.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'h100-home.html?shot', w, h); t = 'home %d' % w
        pg.mouse.click(2, 2)
        chk(t + ': Tab reaches Join on the Next class card', tab_to(pg, '.tq-dash-card--live a[data-tq-join][href]'))
        jj = pg.locator('.tq-dash-card--live a[data-tq-join]')
        chk(t + ': Join focus ring', jj.evaluate(RING))
        chk(t + ': Join contrast >= 4.5', jj.evaluate(LUM) >= 4.5, jj.evaluate(LUM))
        pg.evaluate('() => window.scrollTo(0, 0)'); pg.mouse.click(2, 2)
        bell_kb(pg, t)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    b.close()
print('%d of %d checks passed.' % (n - fails, n))
