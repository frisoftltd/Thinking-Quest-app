# 0.14.2: the 0.14.0 real-keyboard checks on the 0.14.2 pages (one font, fake Inter theme). 0.14.0 real-keyboard checks (synthetic pages only: mockexam.js, mockreports.js). Progress reports: list (search,
# sort, Report), one report (back link, Print / Save PDF, summary saved on blur and with Save), My learners Report link,
# learner view Progress report link, contrast, reduced motion. 0.13.0 part: learner intro, questions (radios by arrow keys,
# written answers, Save draft, Submit dialog with Esc and focus return, confirm), result (toggle, earlier attempt),
# teacher list and marking (selects by keyboard, comment, Release dialog), focus rings, contrast, reduced motion,
# no console errors.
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
    EVAL = '(r) => (new Function("return " + r))()(document.activeElement)'
    # Contrast against an explicit background (the cover is a gradient: its lighter stop #1d3a6b; the
    # chip's rgba(255,255,255,.14) over that stop = rgb(61,86,128)).
    LUMON = r"""([el, bg]) => { const rgb = s => (s.match(/[\d.]+/g) || []).map(Number);
      const lum = c => { const a = c.slice(0, 3).map(v => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }); return 0.2126 * a[0] + 0.7152 * a[1] + 0.0722 * a[2]; };
      const L1 = lum(rgb(getComputedStyle(el).color)), L2 = lum(bg); return Math.round(((Math.max(L1, L2) + 0.05) / (Math.min(L1, L2) + 0.05)) * 100) / 100; }"""
    def lum_on(pg, sel, bg): return pg.evaluate('([s, bg, f]) => (new Function("return " + f))()([document.querySelector(s), bg])', [sel, bg, LUMON])
    def quiet(errs): return [e for e in errs if 'Failed to load resource' not in e]

    # 1. Learner: intro, Begin, questions by keyboard, Submit dialog.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l142-learner.html?s=ex-intro&shot#tq-exam', w, h); t = 'questions %d' % w
        pg.wait_for_selector('[data-tq-ex-begin]', timeout=10000); pg.wait_for_timeout(300)
        for sel, name, bg in (('.tq-ex__cover-text', 'cover text', [29, 58, 107]), ('.tq-ex__cover-title', 'cover title', [29, 58, 107]), ('.tq-ex__cover .tq-ex__eyebrow', 'cover eyebrow', [29, 58, 107]), ('.tq-ex__cover .tq-ex__chip', 'cover chip', [61, 86, 128])):
            v = lum_on(pg, sel, bg); chk(t + ': %s contrast >= 4.5 (on the gradient)' % name, v >= 4.5, v)
        for sel, name in (('.tq-ex__small', 'small print'), ('.tq-ex__pill', 'pill')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': Tab reaches Begin', tab_to(pg, '[data-tq-ex-begin]'))
        chk(t + ': Begin focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-ex__question', timeout=6000); pg.wait_for_timeout(300)
        chk(t + ': Enter on Begin opens the questions', pg.locator('.tq-ex__question').count() == 10)
        for sel, name in (('.tq-ex__stem', 'question'), ('.tq-ex__otext', 'option'), ('.tq-ex__qmarks', 'marks'), ('.tq-ex__qlabel', 'label'), ('.tq-ex__count', 'counter'), ('.tq-ex__eyebrow', 'eyebrow')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': Tab reaches question 1', tab_to(pg, '#tq-ex-q1 input'))
        chk(t + ': radio focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Space'); pg.keyboard.press('ArrowDown'); pg.wait_for_timeout(100)
        chk(t + ': arrow keys choose within the question', pg.locator('#tq-ex-q1-o1').is_checked(), act(pg))
        pg.keyboard.press('Tab')
        chk(t + ': Tab moves to question 2 (one stop per question)', focused(pg, '#tq-ex-q2 input'), act(pg))
        chk(t + ': Tab reaches the first written answer', tab_to(pg, '#tq-ex-q9-text'))
        chk(t + ': textarea focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.type('Synthetic keyboard answer.')
        chk(t + ': counter follows typing', '26 / 1500' in pg.locator('#tq-ex-q9-count').inner_text(), pg.locator('#tq-ex-q9-count').inner_text())
        chk(t + ': Tab reaches Save draft', tab_to(pg, '[data-tq-ex-save]'))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(500)
        chk(t + ': Save draft by keyboard', pg.evaluate("() => window.__exam.log.filter(l => /^PUT /.test(l)).length") >= 1)
        chk(t + ': Tab reaches Submit', tab_to(pg, '[data-tq-ex-submit]'))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(200)
        chk(t + ': Submit with gaps: focus on the first unanswered question', focused(pg, '#tq-ex-q2 input'), act(pg))
        chk(t + ': the gap message is an alert', pg.locator('[data-tq-ex-problem]').get_attribute('role') == 'alert' and '2, 3' in pg.locator('[data-tq-ex-problem]').inner_text())
        for s in range(2, 9):
            pg.locator('#tq-ex-q%d-o0' % s).check()
        pg.locator('#tq-ex-q10-text').fill('Synthetic second answer.')
        pg.locator('[data-tq-ex-submit]').focus(); pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-work__dialog', timeout=3000)
        chk(t + ': dialog opens with focus inside', pg.evaluate("() => !!document.activeElement.closest('.tq-work__dialog')"), act(pg))
        pg.keyboard.press('Escape'); pg.wait_for_timeout(200)
        chk(t + ': Esc closes the dialog, focus back on Submit', pg.locator('.tq-work__dialog').count() == 0 and focused(pg, '[data-tq-ex-submit]'), act(pg))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-work__dialog', timeout=3000)
        chk(t + ': Tab stays in the dialog', all((pg.keyboard.press('Tab') or True) and pg.evaluate("() => !!document.activeElement.closest('.tq-work__dialog')") for _ in range(4)))
        pg.locator('.tq-work__dialog .tq-work__btn--primary').focus(); pg.keyboard.press('Enter')
        pg.wait_for_selector('.tq-ex__card--ok', timeout=6000); pg.wait_for_timeout(200)
        chk(t + ': confirm by keyboard: waiting screen, focus on the title', focused(pg, '#tq-work-title'), act(pg))
        chk(t + ': no sideways scrolling', pg.evaluate('() => document.documentElement.scrollWidth') <= w + 1)
        chk(t + ': no console errors', not quiet(errs), errs[:3])
        ctx.close()

    # 2. Result, reviewed answers and an earlier attempt.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l142-learner.html?s=ex-result&shot#tq-exam', w, h); t = 'result %d' % w
        pg.wait_for_selector('.tq-ex__outcome', timeout=10000); pg.wait_for_timeout(300)
        for sel, name in (('.tq-ex__outcome-head', 'outcome'), ('.tq-ex__score', 'score'), ('.tq-ex__outcome-text', 'outcome text'), ('.tq-ex__split', 'split'), ('.tq-ex__wbox-head', 'written box'), ('.tq-ex__erow--btn', 'earlier row')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': Tab reaches "View reviewed answers"', tab_to(pg, '[data-tq-ex-toggle]'))
        pg.keyboard.press('Enter'); pg.wait_for_timeout(200)
        chk(t + ': Enter shows the answers (aria-expanded true)', pg.locator('[data-tq-ex-toggle]').get_attribute('aria-expanded') == 'true' and pg.locator('.tq-ex__ritem').count() == 10)
        for sel, name in (('.tq-ex__verdict.is-correct', 'Correct'), ('.tq-ex__verdict.is-wrong', 'Not correct'), ('.tq-ex__mine-text', 'own answer')):
            if pg.locator(sel).count():
                v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': the disabled "Go to Level 2" is skipped or announced', pg.locator('button[disabled][aria-describedby="tq-ex-next"]').count() == 1)
        chk(t + ': Tab reaches the earlier attempt', tab_to(pg, '[data-tq-ex-earlier]'))
        chk(t + ': earlier row focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-ex__outcome.is-notyet', timeout=5000)
        chk(t + ': Enter opens the earlier result', pg.locator('.tq-ex__outcome.is-notyet').count() == 1)
        chk(t + ': no console errors', not quiet(errs), errs[:3])
        ctx.close()

    # 3. Teacher: list and marking by keyboard.
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l142-teacher.html?s=ex-list&shot#tq-t-exams', w, h); t = 'teacher %d' % w
        pg.wait_for_selector('.tq-ex__table', timeout=10000); pg.wait_for_timeout(300)
        for sel, name in (('.tq-ex__table th', 'header'), ('.tq-ex__st--waiting', 'waiting'), ('.tq-ex__st--locked', 'locked'), ('.tq-ex__draftnote', 'draft note')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': Tab reaches "Mark"', tab_to(pg, '[data-tq-ex-mark]'))
        chk(t + ': Mark focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-ex__panel--final', timeout=6000); pg.wait_for_timeout(300)
        for sel, name in (('.tq-ex__why', 'reason'), ('.tq-ex__model', 'model answer'), ('.tq-ex__legend', 'legend'), ('.tq-ex__hint', 'hint'), ('.tq-ex__pts', 'points'), ('.tq-ex__final-num', 'final')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': Tab reaches the first criterion select', tab_to(pg, '.tq-ex__select'))
        chk(t + ': select focus ring', pg.evaluate(EVAL, RING))
        for i in range(6):
            if not focused(pg, '.tq-ex__select'):
                tab_to(pg, '.tq-ex__select', 20)
            pg.keyboard.press('ArrowDown'); pg.keyboard.press('ArrowDown'); pg.keyboard.press('ArrowDown'); pg.keyboard.press('ArrowDown'); pg.keyboard.press('ArrowDown')
            if i in (2, 5):
                pg.keyboard.press('Tab'); pg.keyboard.type('Synthetic keyboard comment.')
            else:
                pg.keyboard.press('Tab')
        vals = pg.evaluate("() => [...document.querySelectorAll('.tq-ex__select')].map(s => s.value).join(',')")
        chk(t + ': marks chosen by keyboard', '' not in vals.split(','), vals)
        chk(t + ': comments typed', pg.evaluate("() => [...document.querySelectorAll('[data-tq-ex-comment]')].every(a => /keyboard/.test(a.value))"))
        chk(t + ': Tab reaches Release', tab_to(pg, '[data-tq-ex-release]'))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-work__dialog', timeout=3000)
        chk(t + ': Release dialog with focus inside', pg.evaluate("() => !!document.activeElement.closest('.tq-work__dialog')"))
        pg.locator('.tq-work__dialog .tq-work__btn--primary').focus(); pg.keyboard.press('Enter')
        pg.wait_for_function("() => ![...document.querySelectorAll('.tq-ex__select')].some(s => !s.disabled)", timeout=6000); pg.wait_for_timeout(200)
        chk(t + ': released by keyboard, focus on the title', focused(pg, '#tq-work-title'), act(pg))
        chk(t + ': no sideways scrolling', pg.evaluate('() => document.documentElement.scrollWidth') <= w + 1)
        chk(t + ': no console errors', not quiet(errs), errs[:3])
        ctx.close()

    # 4. Reduced motion: nothing in the examination moves.
    ctx, pg, errs = page(b, 'l142-learner.html?s=ex-result&shot#tq-exam', 1440, 900, 'reduce'); t = 'reduced motion'
    pg.wait_for_selector('.tq-ex__outcome', timeout=10000); pg.wait_for_timeout(600)
    moving = pg.evaluate(MOVING, '.tq-ex, .tq-ex *')
    chk(t + ': nothing moves', not moving, moving)
    ctx.close()
    # 5. Progress reports by keyboard (0.14.0).
    def puts(pg): return pg.evaluate("() => (window.__reports.log || []).filter(l => /^PUT /.test(l)).length")
    for w, h in ((1440, 900), (390, 844)):
        ctx, pg, errs = page(b, 'l142-teacher.html?s=rp-list&shot#tq-t-reports', w, h); t = 'reports %d' % w
        pg.wait_for_selector('.tq-rp__table--list tbody tr', timeout=10000); pg.wait_for_timeout(300)
        for sel, name in (('.tq-rp__intro', 'intro'), ('.tq-rp__label', 'label'), ('.tq-rp__count', 'count'), ('.tq-rp__name', 'name'), ('.tq-rp__cell-val', 'cell'), ('[data-tq-rp-open]', 'Report button')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        if w > 700:
            v = pg.locator('.tq-rp__table--list thead th').first.evaluate(LUM); chk(t + ': header contrast >= 4.5', v >= 4.5, v)
        chk(t + ': Tab reaches the search box', tab_to(pg, '#tq-rp-search'))
        chk(t + ': search focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.type('yara'); pg.wait_for_timeout(150)
        chk(t + ': typing filters the list', pg.locator('.tq-rp__table--list tbody tr').count() == 1)
        pg.keyboard.press('Control+A'); pg.keyboard.press('Backspace'); pg.wait_for_timeout(150)
        pg.keyboard.press('Tab')
        chk(t + ': Tab moves to Sort by', focused(pg, '#tq-rp-sort'), act(pg))
        chk(t + ': sort focus ring', pg.evaluate(EVAL, RING))
        chk(t + ': Tab reaches the first Report button', tab_to(pg, '[data-tq-rp-open]'))
        chk(t + ': Report focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-rp__table--sections', timeout=6000); pg.wait_for_timeout(300)
        chk(t + ': Enter opens the report, focus on the learner name', focused(pg, '#tq-work-title') and pg.locator('#tq-work-title').inner_text() == 'Ama Test', act(pg))
        t = 'report %d' % w
        for sel, name in (('.tq-rp__sub', 'subtitle'), ('.tq-rp__stat', 'summary'), ('.tq-rp__prog', 'progression'), ('.tq-rp__st--verified', 'Verified'), ('.tq-rp__table--sections tbody td:last-child', 'evidence level'), ('.tq-rp__table--history td', 'history'), ('.tq-rp__note-h', 'note heading'), ('.tq-rp__note-text', 'note'), ('.tq-rp__help', 'help'), ('.tq-rp__counter', 'counter'), ('.tq-rp__last', 'last saved'), ('.tq-rp__back', 'back link')):
            v = pg.locator(sel).first.evaluate(LUM); chk(t + ': %s contrast >= 4.5' % name, v >= 4.5, v)
        chk(t + ': Tab reaches the back link', tab_to(pg, '.tq-rp__back'))
        chk(t + ': back link focus ring', pg.evaluate(EVAL, RING))
        chk(t + ': Tab reaches Print / Save PDF', tab_to(pg, '[data-tq-rp-print]'))
        chk(t + ': Print focus ring', pg.evaluate(EVAL, RING))
        chk(t + ': Tab reaches the summary box', tab_to(pg, '#tq-rp-summary'))
        chk(t + ': summary focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Control+End'); pg.keyboard.type(' Typed by keyboard.')
        pg.keyboard.press('Tab'); pg.wait_for_timeout(500)
        chk(t + ': leaving the box saves it (one PUT)', puts(pg) == 1, puts(pg))
        chk(t + ': Tab after the box lands on Save', focused(pg, '[data-tq-rp-save]'), act(pg))
        chk(t + ': Save focus ring', pg.evaluate(EVAL, RING))
        chk(t + ': "Saved" announced in a status line', pg.locator('.tq-rp__flash').get_attribute('role') == 'status' and pg.locator('.tq-rp__flash').inner_text() == 'Saved')
        pg.locator('#tq-rp-summary').focus(); pg.keyboard.type(' Again.'); pg.locator('[data-tq-rp-save]').focus(); pg.wait_for_timeout(400)
        pg.keyboard.press('Enter'); pg.wait_for_timeout(500)
        chk(t + ': Save by keyboard (no duplicate PUT)', puts(pg) == 2, puts(pg))
        pg.locator('.tq-rp__back').focus(); pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-rp__table--list', timeout=6000); pg.wait_for_timeout(200)
        chk(t + ': back link by keyboard returns to the list, focus on the title', focused(pg, '#tq-work-title'), act(pg))
        chk(t + ': no sideways scrolling', pg.evaluate('() => document.documentElement.scrollWidth') <= w + 1)
        chk(t + ': no console errors', not quiet(errs), errs[:3])
        ctx.close()
        ctx, pg, errs = page(b, 'l142-teacher.html?s=rp-links&shot#tq-t-learners', w, h); t = 'links %d' % w
        pg.wait_for_selector('.tq-rp__rosterlink', timeout=10000); pg.wait_for_timeout(300)
        v = pg.locator('.tq-rp__rosterlink').first.evaluate(LUM); chk(t + ': roster Report link contrast >= 4.5', v >= 4.5, v)
        chk(t + ': Tab reaches a roster Report link', tab_to(pg, '.tq-rp__rosterlink'))
        chk(t + ': roster link focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-rp__table--sections', timeout=6000); pg.wait_for_timeout(200)
        chk(t + ': Enter opens that report', focused(pg, '#tq-work-title'), act(pg))
        go(pg, '#tq-learner-102', '[data-tq-rp-learner]')
        chk(t + ': Tab reaches "Progress report" on the learner view', tab_to(pg, '[data-tq-rp-learner]'))
        chk(t + ': learner view link focus ring', pg.evaluate(EVAL, RING))
        pg.keyboard.press('Enter'); pg.wait_for_selector('.tq-rp__table--sections', timeout=6000); pg.wait_for_timeout(200)
        chk(t + ': Enter opens the report of that learner', pg.locator('#tq-work-title').inner_text() == 'Bo Sample', pg.locator('#tq-work-title').inner_text())
        chk(t + ': no console errors', not quiet(errs), errs[:3])
        ctx.close()
    ctx, pg, errs = page(b, 'l142-teacher.html?s=rp-one&shot#tq-t-report-101', 1440, 900, 'reduce'); t = 'reduced motion reports'
    pg.wait_for_selector('.tq-rp__table--sections', timeout=10000); pg.wait_for_timeout(600)
    moving = pg.evaluate(MOVING, '.tq-rp, .tq-rp *')
    chk(t + ': nothing moves', not moving, moving)
    ctx.close()
    b.close()
print('%d of %d checks passed.' % (n - fails, n))
