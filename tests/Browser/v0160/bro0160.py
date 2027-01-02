# 0.16.0 Classrooms admin screen: rendered pages (from flow0160.php) in a mock wp-admin frame, checked in
# headless Edge at 1440 / 1024 / 390 with the keyboard; pictures at 1440 and 390. Synthetic data only.
# Usage: python -I bro0160.py <scratch dir> <repo dir> <pictures dir>
import os, re, sys
from playwright.sync_api import sync_playwright
W, REPO, PICS = sys.argv[1], sys.argv[2], sys.argv[3]
PAGES = os.path.join(W, 'v0160', 'pages')
os.makedirs(PICS, exist_ok=True)
shell_css = open(os.path.join(W, 'v0160', 'admin-shell.css'), encoding='utf-8').read()
own_css = open(os.path.join(REPO, 'assets', 'src', 'styles', 'classrooms-admin.css'), encoding='utf-8').read()
extra = ('.screen-reader-text{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}'
         'select,input{font:inherit;min-height:30px;border:1px solid #8c8f94;border-radius:4px;padding:0 8px;background:#fff}'
         'label{cursor:pointer}.description{color:#50575e}.notice-info{border-left-color:#72aee6}.notice-warning{border-left-color:#dba617}'
         'fieldset{min-width:0}table{max-width:100%}'
         '@media (max-width:782px){#menu{display:none}#content{margin-left:0;padding:10px 12px}.button,button{min-height:40px;line-height:2.6}}')
def wrap(name):
    body = open(os.path.join(PAGES, name + '.html'), encoding='utf-8').read()
    html = ('<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            '<title>Classrooms</title><style>' + shell_css + extra + own_css + '</style></head><body>'
            '<div id="bar">WordPress admin (mock frame for screenshots)</div><div id="menu"><div>Dashboard</div><div>Tutor LMS</div>'
            '<div class="on">Thinking Quest</div><div style="padding-left:24px">Settings</div><div style="padding-left:24px;font-weight:600">Classrooms</div></div>'
            '<div id="content">' + body + '</div></body></html>')
    out = os.path.join(PAGES, 'w-' + name + '.html')
    open(out, 'w', encoding='utf-8').write(html)
    return 'file:///' + out.replace('\\', '/')

passed = failed = 0
def check(name, ok, detail=''):
    global passed, failed
    if ok: passed += 1; print('PASS  ' + name)
    else: failed += 1; print('FAIL  ' + name + ('  ' + str(detail) if detail else ''))

NO_SCROLL = 'document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1'
UNLABELLED = '''() => [...document.querySelectorAll('#content input:not([type=hidden]), #content select, #content textarea')]
  .filter(e => !(e.labels && e.labels.length) && !e.getAttribute('aria-label') && !e.closest('label')).map(e => e.name || e.id)'''
FOCUS_VISIBLE = '''() => { const e = document.activeElement; if (!e || e === document.body) return 'none';
  const s = getComputedStyle(e); return (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none' ? 'ok' : 'hidden:' + e.tagName; }'''
def tab_to(pg, rx, limit=120):
    for _ in range(limit):
        pg.keyboard.press('Tab')
        t = pg.evaluate("() => (document.activeElement.innerText || document.activeElement.value || '').trim()")
        if re.search(rx, t): return True
    return False

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for w in (1440, 1024, 390):
        ctx = b.new_context(viewport={'width': w, 'height': 900}, reduced_motion='reduce')
        pg = ctx.new_page()
        for name in ('overview', 'preview', 'roster', 'move', 'teacher', 'create', 'overview-after'):
            pg.goto(wrap(name)); pg.wait_for_timeout(150)
            check(f'{name} @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL), pg.evaluate('document.documentElement.scrollWidth'))
            un = pg.evaluate(UNLABELLED)
            check(f'{name} @{w}: every field has a label', un == [], un)
        pg.goto(wrap('overview'))
        check(f'overview @{w}: Tab reaches Create classroom, focus visible', tab_to(pg, r'^Create classroom$') and pg.evaluate(FOCUS_VISIBLE) == 'ok', pg.evaluate(FOCUS_VISIBLE))
        check(f'overview @{w}: Tab reaches Preview next learners, focus visible', tab_to(pg, r'^Preview next learners$') and pg.evaluate(FOCUS_VISIBLE) == 'ok')
        check(f'overview @{w}: four counts with words', pg.locator('.tq-cr__counts li').count() == 4 and 'Open seats' in pg.inner_text('.tq-cr__counts'))
        st = pg.locator('.tq-cr__status').all_inner_texts()
        check(f'overview @{w}: every status has text', len(st) >= 4 and all(s.strip() for s in st), st)
        if w == 390:
            disp = pg.evaluate("getComputedStyle(document.querySelector('.tq-cr__table td')).display")
            lab = pg.evaluate("getComputedStyle(document.querySelector('.tq-cr__table td[data-label]'), '::before').content")
            check('overview @390: rows stack with text labels', disp == 'block' and 'Order' in lab, (disp, lab))
        pg.goto(wrap('preview'))
        check(f'preview @{w}: Tab reaches Confirm, focus visible', tab_to(pg, r'^Confirm: place 5 learners$') and pg.evaluate(FOCUS_VISIBLE) == 'ok')
        check(f'preview @{w}: overflow-free list of names and the next round', 'After this:' in pg.inner_text('#content') and pg.locator('.tq-cr__plan li').count() == 5)
        pg.goto(wrap('move'))
        check(f'move @{w}: Tab reaches Confirm move', tab_to(pg, r'^Confirm move$'))
        pg.goto(wrap('roster'))
        check(f'roster @{w}: Tab reaches the first Preview move and Remove', tab_to(pg, r'^Preview move') and tab_to(pg, r'^Remove from classroom'))
        pg.goto(wrap('teacher'))
        pg.keyboard.press('Tab')
        check(f'teacher @{w}: radio choices reachable by keyboard', tab_to(pg, r'', 60) and pg.locator('input[type=radio]').count() >= 2)
        if w in (1440, 390):
            for name in ('overview', 'preview', 'roster', 'move'):
                pg.goto(wrap(name)); pg.wait_for_timeout(150)
                pg.screenshot(path=os.path.join(PICS, f'classrooms-{name}-{w}.png'), full_page=True)
        ctx.close()
    b.close()
print(f'\n{passed} of {passed + failed} checks passed')
sys.exit(1 if failed else 0)
