# 0.11.0 real-keyboard checks (messages, side panel, discussions, teacher inbox and tabs, bell, focus rings,
# contrast, reduced motion, no console errors). Built on the 0.10.0 one: (synthetic pages only): bell by keyboard (Tab, Enter, Esc), learner Join by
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

def page(b, url, w, h, rm=None):
    ctx = b.new_context(viewport={'width': w, 'height': h}, reduced_motion=rm or 'no-preference'); pg = ctx.new_page()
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


def go(pg, h, sel):
    pg.wait_for_selector('.tq-work'); pg.evaluate("(h) => { location.hash = h; }", h)
    pg.wait_for_selector(sel, timeout=10000); pg.wait_for_timeout(300)
    pg.evaluate('() => window.scrollTo(0, 0)'); pg.mouse.click(2, 2)
def focused(pg, sel): return pg.evaluate('(t) => { const e = document.activeElement; return !!e && e.matches(t); }', sel)
def ring_here(pg): return pg.evaluate("() => { const el = document.activeElement; const c = getComputedStyle(el); return (c.outlineStyle !== 'none' && parseFloat(c.outlineWidth) >= 2) || (c.boxShadow && c.boxShadow !== 'none'); }")

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    for w, h in ((1440, 900), (390, 844)):
        # 1. Learner Messages: row by Tab + Enter, type and send by keyboard, bell.
        ctx, pg, errs = page(b, 'l110-learner.html?shot#tq-activities', w, h); t = 'learner messages %d' % w
        go(pg, '#tq-messages', '.tq-cm__tree .tq-cm__row')
        chk(t + ': Tab reaches the first conversation', tab_to(pg, 'a.tq-cm__row'))
        chk(t + ': row focus ring', ring_here(pg))
        chk(t + ': row text contrast >= 4.5', pg.locator('.tq-cm__row-text').first.evaluate(LUM) >= 4.5, pg.locator('.tq-cm__row-text').first.evaluate(LUM))
        chk(t + ': unread badge contrast >= 4.5', pg.locator('.tq-cm__row .tq-cm__badge').first.evaluate(LUM) >= 4.5, pg.locator('.tq-cm__row .tq-cm__badge').first.evaluate(LUM))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-cm-text]', timeout=8000); pg.wait_for_timeout(300)
        chk(t + ': Enter opens the conversation', '#tq-msg-' in pg.evaluate('() => location.hash'), pg.evaluate('() => location.hash'))
        chk(t + ': Tab reaches the message box', tab_to(pg, '[data-tq-cm-text]', 60))
        chk(t + ': message box focus ring', ring_here(pg))
        pg.keyboard.type('SYNTHMSG typed by keyboard')
        chk(t + ': Tab reaches Send', tab_to(pg, '[data-tq-cm-send]', 5))
        chk(t + ': Send focus ring', ring_here(pg))
        chk(t + ': Send contrast >= 4.5', pg.locator('[data-tq-cm-send]').evaluate(LUM) >= 4.5, pg.locator('[data-tq-cm-send]').evaluate(LUM))
        n0 = pg.locator('.tq-cm__bubble').count()
        pg.keyboard.press('Enter'); pg.wait_for_timeout(500)
        chk(t + ': Enter on Send sends', pg.locator('.tq-cm__bubble').count() == n0 + 1, pg.locator('.tq-cm__bubble').count())
        chk(t + ': focus back in the message box', focused(pg, '[data-tq-cm-text]'), act(pg))
        pg.evaluate('() => window.scrollTo(0, 0)'); pg.mouse.click(2, 2)
        bell_kb(pg, t)
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
        # 2. "Ask your teacher" panel: open by keyboard, focus trapped, Esc back.
        ctx, pg, errs = page(b, 'l110-learner.html?shot#tq-activities', w, h); t = 'ask panel %d' % w
        go(pg, '#tq-activity-1', '[data-tq-cm-ask]')
        chk(t + ': Tab reaches Ask your teacher', tab_to(pg, '[data-tq-cm-ask]', 200))
        chk(t + ': Ask focus ring', ring_here(pg))
        chk(t + ': Ask contrast >= 4.5', pg.locator('[data-tq-cm-ask]').evaluate(LUM) >= 4.5, pg.locator('[data-tq-cm-ask]').evaluate(LUM))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-cm-panel] [data-tq-cm-text]', timeout=8000)
        chk(t + ': focus moves into the dialog', pg.evaluate("() => !!document.activeElement.closest('.tq-cm__panel')"), act(pg))
        out = 0
        for _ in range(25):
            pg.keyboard.press('Tab')
            if not pg.evaluate("() => !!document.activeElement.closest('.tq-cm__panel')"): out += 1
        chk(t + ': Tab stays inside the dialog (25 presses)', out == 0, out)
        for _ in range(5): pg.keyboard.press('Shift+Tab')
        chk(t + ': Shift+Tab stays inside', pg.evaluate("() => !!document.activeElement.closest('.tq-cm__panel')"))
        pg.keyboard.press('Escape'); pg.wait_for_timeout(150)
        chk(t + ': Esc closes, focus back on Ask', pg.locator('[data-tq-cm-panel]').count() == 0 and focused(pg, '[data-tq-cm-ask]'), act(pg))
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
        # 3. Discussions: a new post by keyboard.
        ctx, pg, errs = page(b, 'l110-learner.html?shot#tq-activities', w, h); t = 'discussions %d' % w
        go(pg, '#tq-discussions', '[data-tq-cm-new]')
        chk(t + ': Tab reaches New post', tab_to(pg, '[data-tq-cm-new]', 200))
        chk(t + ': New post focus ring', ring_here(pg))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(200)
        chk(t + ': Enter opens the form, focus on Title', focused(pg, '#tq-cm-post-title'), act(pg))
        pg.keyboard.type('Keyboard post')
        pg.keyboard.press('Tab'); chk(t + ': Tab to the post box', focused(pg, '#tq-cm-post-body'), act(pg))
        pg.keyboard.type('SYNTHPOST written with the keyboard')
        chk(t + ': Tab reaches Share with your class', tab_to(pg, '[data-tq-cm-share]', 5))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-cm-flash]', timeout=8000)
        chk(t + ': shared, message focused', focused(pg, '[data-tq-cm-flash]'), act(pg))
        chk(t + ': "Waiting for your teacher" contrast >= 4.5', pg.locator('.tq-cm__waiting').first.evaluate(LUM) >= 4.5, pg.locator('.tq-cm__waiting').first.evaluate(LUM))
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
        # 4. Teacher: inbox filter and row by keyboard; discussion tabs with arrow keys.
        ctx, pg, errs = page(b, 'l110-teacher.html?shot#tq-teacher', w, h); t = 'teacher %d' % w
        go(pg, '#tq-t-messages', '#tq-cm-f-learner')
        chk(t + ': Tab reaches the learner filter', tab_to(pg, '#tq-cm-f-learner', 200))
        chk(t + ': filter focus ring', ring_here(pg))
        chk(t + ': Tab reaches a conversation', tab_to(pg, 'a.tq-cm__row', 10))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-cm__work', timeout=8000)
        chk(t + ': Enter opens chat and work', pg.locator('.tq-cm__duo').is_visible())
        go(pg, '#tq-t-discussions', '#tq-cm-tab-pending')
        chk(t + ': Tab reaches the selected tab', tab_to(pg, '[role=tab][aria-selected=true]', 200))
        chk(t + ': only the selected tab is in the Tab order', pg.evaluate("() => [...document.querySelectorAll('[role=tab]')].filter(x => x.tabIndex === 0).length === 1"))
        chk(t + ': tab focus ring', ring_here(pg))
        pg.keyboard.press('ArrowRight'); pg.wait_for_timeout(500)
        chk(t + ': ArrowRight selects Published', focused(pg, '#tq-cm-tab-approved') and pg.locator('#tq-cm-tab-approved').get_attribute('aria-selected') == 'true', act(pg))
        pg.keyboard.press('End'); pg.wait_for_timeout(500)
        chk(t + ': End selects Hidden', focused(pg, '#tq-cm-tab-hidden'), act(pg))
        pg.keyboard.press('Home'); pg.wait_for_timeout(500)
        chk(t + ': Home back to Waiting', focused(pg, '#tq-cm-tab-pending'), act(pg))
        chk(t + ': Tab reaches Approve', tab_to(pg, '[data-tq-cm-act="approve"]', 20))
        chk(t + ': Approve contrast >= 4.5', pg.locator('[data-tq-cm-act="approve"]').first.evaluate(LUM) >= 4.5, pg.locator('[data-tq-cm-act="approve"]').first.evaluate(LUM))
        pg.keyboard.press('Enter'); pg.wait_for_selector('[data-tq-cm-flash]', timeout=8000)
        chk(t + ': Enter approves, message focused', focused(pg, '[data-tq-cm-flash]'), act(pg))
        chk(t + ': no console errors', not errs, errs[:3])
        ctx.close()
    # 5. Reduced motion: no transitions or animations on the new parts.
    ctx, pg, errs = page(b, 'l110-learner.html?shot#tq-activities', 1440, 900, 'reduce'); t = 'reduced motion'
    go(pg, '#tq-activity-1', '[data-tq-cm-ask]')
    pg.locator('[data-tq-cm-ask]').click(); pg.wait_for_selector('[data-tq-cm-panel] .tq-cm__panel', timeout=8000)
    moving = pg.evaluate("() => [...document.querySelectorAll('.tq-cm, .tq-cm *, .tq-cm-layer, .tq-cm-layer *, .tq-cm__ask')].filter(e => { const c = getComputedStyle(e); const d = s => s.split(',').some(x => parseFloat(x) > 0.01); return d(c.transitionDuration) || (c.animationName !== 'none' && d(c.animationDuration)); }).map(e => e.className).slice(0, 3)")
    chk(t + ': no transitions or animations', not moving, moving)
    ctx.close()
    b.close()
print('%d of %d checks passed.' % (n - fails, n))
