# 0.17.0 screens in headless Edge at 1440 / 1024 / 390 with the keyboard, and the pictures. Synthetic data only.
# Markup: written by flow0170.php (TQ_PAGES=<work>/v0170/pages): the admin switch pages, the teacher bar with one,
# two and no classrooms, and the learner Home panel with and without a classroom. The teacher bar goes into the
# top bar of the 0.17.0 teacher test page (harness/l170-teacher.html, gen_harness0170.php); the Home panel into
# a Home test page (harness/h150-home-102.html). The plugin's own CSS is linked from the checkout.
# Usage: python -I bro0170.py <work dir> <repo dir> <pictures dir>
import os, re, sys
from playwright.sync_api import sync_playwright
W, REPO, PICS = sys.argv[1], sys.argv[2], sys.argv[3]
PAGES = os.path.join(W, 'v0170', 'pages')
H = 'file:///' + os.path.join(W, 'harness').replace('\\', '/') + '/'
os.makedirs(PICS, exist_ok=True)
def read(n): return open(os.path.join(PAGES, n + '.html'), encoding='utf-8').read()
shell_css = open(os.path.join(W, 'v0160', 'admin-shell.css'), encoding='utf-8').read()
own_css = open(os.path.join(REPO, 'assets', 'src', 'styles', 'classrooms-admin.css'), encoding='utf-8').read()
extra = ('.screen-reader-text{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}'
         'select,input{font:inherit;min-height:30px;border:1px solid #8c8f94;border-radius:4px;padding:0 8px;background:#fff}'
         'label{cursor:pointer}.description{color:#50575e}.notice-info{border-left-color:#72aee6}.notice-warning{border-left-color:#dba617}.notice-success{border-left-color:#00a32a}'
         'fieldset{min-width:0}table{max-width:100%}'
         '@media (max-width:782px){#menu{display:none}#content{margin-left:0;padding:10px 12px}.button,button{min-height:40px;line-height:2.6}}')
def wrap(name):
    html = ('<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            '<title>Classrooms</title><style>' + shell_css + extra + own_css + '</style></head><body>'
            '<div id="bar">WordPress admin (mock frame for screenshots)</div><div id="menu"><div>Dashboard</div><div>Tutor LMS</div>'
            '<div class="on">Thinking Quest</div><div style="padding-left:24px">Settings</div><div style="padding-left:24px;font-weight:600">Classrooms</div></div>'
            '<div id="content">' + read(name) + '</div></body></html>')
    out = os.path.join(PAGES, 'w-' + name + '.html')
    open(out, 'w', encoding='utf-8').write(html)
    return 'file:///' + out.replace('\\', '/')

passed = failed = 0
def check(name, ok, detail=''):
    global passed, failed
    if ok: passed += 1; print('PASS  ' + name, flush=True)
    else: failed += 1; print('FAIL  ' + name + ('  ' + str(detail) if detail else ''), flush=True)

NO_SCROLL = 'document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1'
UNLABELLED = '''(root) => [...document.querySelectorAll(root + ' input:not([type=hidden]), ' + root + ' select, ' + root + ' textarea')]
  .filter(e => !(e.labels && e.labels.length) && !e.getAttribute('aria-label') && !e.closest('label')).map(e => e.name || e.id)'''
FOCUS_VISIBLE = '''() => { const e = document.activeElement; if (!e || e === document.body) return 'none';
  const s = getComputedStyle(e); return (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none' ? 'ok' : 'hidden:' + e.tagName; }'''
def tab_to(pg, test, limit=160):
    for _ in range(limit):
        pg.keyboard.press('Tab')
        if pg.evaluate(test): return True
    return False
def teacher(pg, bar):
    # The bar goes into the server-rendered top bar (as TeacherShell writes it), before any script runs.
    src = open(os.path.join(W, 'harness', 'l170-teacher.html'), encoding='utf-8').read()
    mark = '</p></div><div class="tq-tb__tools">'
    assert src.count(mark) >= 1
    out = os.path.join(W, 'harness', 'l170-teacher-' + bar + '.html')
    open(out, 'w', encoding='utf-8').write(src.replace(mark, '</p>' + read(bar) + '</div><div class="tq-tb__tools">', 1))
    pg.goto(H + 'l170-teacher-' + bar + '.html?shot#tq-teacher'); pg.wait_for_timeout(700)
def home(pg, panel):
    pg.goto(H + 'h150-home-102.html'); pg.wait_for_timeout(800)
    pg.evaluate('(h) => { const p = document.querySelector("[data-tq-dash-panel]"); p.innerHTML = h; }', read(panel))
    pg.wait_for_timeout(200)

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for w in (1440, 1024, 390):
        ctx = b.new_context(viewport={'width': w, 'height': 900}, reduced_motion='reduce')
        pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
        # Administrator: the check page and the overview with the switch on.
        for name in ('admin-check', 'admin-on'):
            pg.goto(wrap(name)); pg.wait_for_timeout(150)
            check(f'{name} @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL), pg.evaluate('document.documentElement.scrollWidth'))
            un = pg.evaluate(UNLABELLED, '#content')
            check(f'{name} @{w}: every field has a label', un == [], un)
        pg.goto(wrap('admin-check'))
        check(f'admin-check @{w}: three headed sections', pg.locator('#content h3').count() >= 3, pg.locator('#content h3').all_inner_texts())
        check(f'admin-check @{w}: Tab reaches the Turn on button, focus visible', tab_to(pg, "() => /^Turn on/.test((document.activeElement.innerText || document.activeElement.value || '').trim())") and pg.evaluate(FOCUS_VISIBLE) == 'ok', pg.evaluate(FOCUS_VISIBLE))
        pg.goto(wrap('admin-on'))
        check(f'admin-on @{w}: Tab reaches Turn off, focus visible', tab_to(pg, "() => /^Turn off/.test((document.activeElement.innerText || document.activeElement.value || '').trim())") and pg.evaluate(FOCUS_VISIBLE) == 'ok', pg.evaluate(FOCUS_VISIBLE))
        check(f'admin-on @{w}: open reviews table has headers', pg.locator('#tq-cr-unassigned-reviews ~ table th').count() >= 2)
        # Teacher: one classroom, two classrooms, none.
        for bar in ('bar-one', 'bar-two', 'bar-none'):
            teacher(pg, bar)
            check(f'teacher {bar} @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL), pg.evaluate('document.documentElement.scrollWidth'))
            check(f'teacher {bar} @{w}: bar visible in the top bar', pg.locator('.tq-tb__class:visible').count() >= 1)
            box = pg.locator('.tq-tb__class:visible').first.bounding_box()
            check(f'teacher {bar} @{w}: bar inside the viewport', box is not None and box['x'] >= 0 and box['x'] + box['width'] <= w + 1, box)
        teacher(pg, 'bar-two')
        un = pg.evaluate(UNLABELLED, '.tq-tb__class')
        vis = pg.evaluate("() => [...document.querySelectorAll('.tq-tb__class')].filter(e => { const r = e.getBoundingClientRect(); return e.offsetParent && r.bottom > 0 && r.top < innerHeight && r.right > 0 && r.left < innerWidth; }).length")
        check(f'teacher bar-two @{w}: the bar is on screen (the open screen repeats the top bar in the same place)', vis >= 1, vis)
        check(f'teacher bar-two @{w}: selector labelled "My classrooms"', un == [] and 'My classrooms' in pg.locator('.tq-tb__class:visible label').first.inner_text(), un)
        check(f'teacher bar-two @{w}: Tab reaches the selector, focus visible', tab_to(pg, "() => document.activeElement && document.activeElement.name === 'room'") and pg.evaluate(FOCUS_VISIBLE) == 'ok', pg.evaluate(FOCUS_VISIBLE))
        pg.keyboard.press('Tab')
        check(f'teacher bar-two @{w}: Tab reaches Show, focus visible', pg.evaluate("() => (document.activeElement.innerText || '').trim()") == 'Show' and pg.evaluate(FOCUS_VISIBLE) == 'ok', pg.evaluate(FOCUS_VISIBLE))
        hs = pg.evaluate("() => [...document.querySelectorAll('.tq-tb__class select, .tq-tb__class button')].filter(e => e.offsetParent).map(e => Math.round(e.getBoundingClientRect().height))")
        check(f'teacher bar-two @{w}: controls at least 40px high', all(h >= 40 for h in hs), hs)
        # Learner Home: with and without a classroom.
        for panel, text in (('home-class', 'Teacher: '), ('home-noclass', 'Your teacher and class time will appear here soon.')):
            home(pg, panel)
            check(f'{panel} @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL), pg.evaluate('document.documentElement.scrollWidth'))
            card = pg.locator('.tq-dash-card--class')
            check(f'{panel} @{w}: Your class card visible with its text', card.count() == 1 and card.is_visible() and text in card.inner_text(), card.inner_text() if card.count() else 'no card')
            check(f'{panel} @{w}: card heading is a heading', pg.locator('.tq-dash-card--class h3').count() == 1)
        ctx.close()
    # Pictures.
    shots = (('teacher-one-classroom', 'bar-one', 1440), ('teacher-one-classroom', 'bar-one', 390), ('teacher-two-classrooms', 'bar-two', 1440), ('teacher-two-classrooms', 'bar-two', 390),
             ('learner-home-with-classroom', 'home-class', 1440), ('learner-home-with-classroom', 'home-class', 390), ('learner-home-without-classroom', 'home-noclass', 1440), ('learner-home-without-classroom', 'home-noclass', 390),
             ('admin-check', 'admin-check', 1440), ('admin-switch-on', 'admin-on', 1440))
    for name, src, w in shots:
        ctx = b.new_context(viewport={'width': w, 'height': 900 if w > 500 else 844}, reduced_motion='reduce'); pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
        if src.startswith('bar'):
            teacher(pg, src); pg.screenshot(path=os.path.join(PICS, f'{name}-{w}.png'), full_page=False)
        elif src.startswith('home'):
            home(pg, src); pg.locator('.tq-dash-card--class').scroll_into_view_if_needed(); pg.screenshot(path=os.path.join(PICS, f'{name}-{w}.png'), full_page=False)
        else:
            pg.goto(wrap(src)); pg.wait_for_timeout(150); pg.screenshot(path=os.path.join(PICS, f'{name}-{w}.png'), full_page=True)
        print('picture', f'{name}-{w}', flush=True)
        ctx.close()
    b.close()
print(f'\n{passed} of {passed + failed} checks passed.')
sys.exit(1 if failed else 0)
