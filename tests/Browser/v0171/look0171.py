# 0.17.1 look fixes and the Turn off confirm page, headless Edge at 1440 and 390, with the pictures. Synthetic data only.
# Lesson pages: harness/l150-learner.html and f150-learner.html (pages0150.sh with gen_harness0170.php, CSS inlined:
# rebuild them after a CSS change). Confirm page markup: written by flow0171.php (TQ_PAGES=<work>/v0171/pages).
# Usage: python -I look0171.py <work dir> <repo dir> <pictures dir> [width]   (default: 1440 then 390; one width per run
# suits a small PC)
import os, re, sys
from playwright.sync_api import sync_playwright
W, REPO, PICS = sys.argv[1], sys.argv[2], sys.argv[3]
WIDTHS = (int(sys.argv[4]),) if len(sys.argv) > 4 else (1440, 390)
H = 'file:///' + os.path.join(W, 'harness').replace('\\', '/') + '/'
PAGES = os.path.join(W, 'v0171', 'pages')
os.makedirs(PICS, exist_ok=True)
A1 = 'window.__statuses={"15":"submitted"};'
A12 = 'window.__statuses={"15":"submitted","16":"submitted"};'
A2D = A1 + 'window.__drafts={16:{format:3,p:["e","s","w"],why:["Synthetic a.","Synthetic b.","Synthetic c."],t:["e","n","w"],match:"",explain:"",pick:""}};'
NR = A12 + 'window.__drafts={17:{format:3,point:"1,2",pred:"e",reason:"Synthetic reason.",ran:false,where:"e200n400",face:"e",match:"partly",explain:"Synthetic explanation.",blocks:[{op:"turn_right",v:90},{op:"drive_forward",v:400}]}};'
R = "function R(e){var r=e.getBoundingClientRect();return {t:r.top,b:r.bottom,l:r.left,r:r.right};}"
NO_SCROLL = 'document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1'
FOCUS_VISIBLE = '''() => { const e = document.activeElement; if (!e || e === document.body) return 'none';
  const s = getComputedStyle(e); return (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none' ? 'ok' : 'hidden:' + e.tagName; }'''

passed = failed = 0
def check(name, ok, detail=''):
    global passed, failed
    if ok: passed += 1; print('PASS  ' + name, flush=True)
    else: failed += 1; print('FAIL  ' + name + ('  ' + str(detail) if detail != '' else ''), flush=True)
def gap_ok(g): return g is not None and 8 <= g <= 16  # The spacing used elsewhere (8 to 12 px, margins up to 16).

def lesson(b, w, page, init=''):
    ctx = b.new_context(viewport={'width': w, 'height': 900 if w > 500 else 844}, reduced_motion='reduce'); ctx.add_init_script(init)
    ctx.set_default_timeout(60000)
    pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort()); pg.route('**/vr.vex.com/**', lambda r: r.abort())
    pg.goto(H + page); pg.wait_for_timeout(1000)
    return ctx, pg
def tab(pg, n): pg.locator('.tq-a3__tab').nth(n).click(); pg.wait_for_timeout(400)
def btn(pg, rx, scope='body'): pg.locator(scope + ' button').filter(has_text=re.compile(rx)).first.click(); pg.wait_for_timeout(300)
def shot(pg, sel, name, w, pad=24):
    el = pg.locator(sel).first; el.scroll_into_view_if_needed(); pg.wait_for_timeout(200)
    r = el.bounding_box(); vw = pg.viewport_size['width']
    x = max(0, r['x'] - pad); y = max(0, r['y'] - pad)
    pg.screenshot(path=os.path.join(PICS, f'{name}-{w}.png'), clip={'x': x, 'y': y, 'width': min(vw - x, r['width'] + 2 * pad), 'height': r['height'] + 2 * pad})
    print('picture', f'{name}-{w}', flush=True)
def open_practice(pg): pg.evaluate("document.querySelector('details').open=true"); pg.wait_for_timeout(300)

def wrap(name):
    shell_css = open(os.path.join(W, 'v0160', 'admin-shell.css'), encoding='utf-8').read()
    own_css = open(os.path.join(REPO, 'assets', 'src', 'styles', 'classrooms-admin.css'), encoding='utf-8').read()
    extra = ('.screen-reader-text{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}'
             '.description{color:#50575e}'
             '@media (max-width:782px){#menu{display:none}#content{margin-left:0;padding:10px 12px}.button,button{min-height:40px;line-height:2.6}}')
    body = open(os.path.join(PAGES, name + '.html'), encoding='utf-8').read()
    html = ('<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            '<title>Classrooms</title><style>' + shell_css + extra + own_css + '</style></head><body>'
            '<div id="bar">WordPress admin (mock frame for screenshots)</div><div id="menu"><div>Dashboard</div><div>Tutor LMS</div>'
            '<div class="on">Thinking Quest</div><div style="padding-left:24px">Settings</div><div style="padding-left:24px;font-weight:600">Classrooms</div></div>'
            '<div id="content" class="tq-cr">' + body + '</div></body></html>')
    out = os.path.join(PAGES, 'w-' + name + '.html')
    open(out, 'w', encoding='utf-8').write(html)
    return 'file:///' + out.replace('\\', '/')

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files', '--disable-gpu'])
    for w in WIDTHS:
        # 1. Launch panel: the text below the button has its own space. 2. Arrows after the link text.
        ctx, pg = lesson(b, w, 'l150-learner.html#tq-activity-1')
        tab(pg, 1)
        g = pg.evaluate("(function(){var L=document.querySelector('.tq-a3__card .tq-a3__launch');var bt=L.querySelector('.tq-a3__launch-btn');var tx=L.querySelector('.tq-a3__launch-text');return tx.getBoundingClientRect().top-bt.getBoundingClientRect().bottom;})()")
        check(f'1 launch panel @{w}: space between the button and "Choose the Castle Crasher playground"', gap_ok(g), g)
        ARROW = "(function(){return [].slice.call(document.querySelectorAll('a.tq-a3__btn')).filter(function(a){return a.offsetParent&&a.querySelector('span[aria-hidden]');}).map(function(a){var rg=document.createRange();rg.selectNodeContents(a.firstChild);return [a.firstChild.textContent, a.querySelector('span[aria-hidden]').getBoundingClientRect().left-rg.getBoundingClientRect().right];});})()"
        arr = pg.evaluate(ARROW)
        check(f'2 arrows @{w}: "Open VEXcode VR" and "Official VEX activity" have a space before the arrow', {x[0] for x in arr} >= {'Open VEXcode VR', 'Official VEX activity'} and all(6 <= x[1] <= 12 for x in arr), arr)
        check(f'1-2 @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL))
        shot(pg, '.tq-a3__card .tq-a3__launch', 'launch-panel', w)
        off = pg.locator('a.tq-a3__btn').filter(has_text='Official VEX activity').first
        shot(pg, 'a.tq-a3__btn >> text=Official VEX activity', 'official-vex-activity-arrow', w, 16) if off.count() else None
        ctx.close()
        # 3. Activity 3 practice: map and Reset; compass and Position from START.
        ctx, pg = lesson(b, w, 'l150-learner.html#tq-activity-3', A12)
        open_practice(pg)
        d = pg.evaluate("(function(){var d=document.querySelector('details[open]');var reset=[].slice.call(d.querySelectorAll('.tq-a3__pbtns button')).pop();var svg=d.querySelector('svg.tq-a3__pmap');var c8=d.querySelector('.tq-a3__c8');var pos=c8.nextElementSibling;return [svg.getBoundingClientRect().top-reset.getBoundingClientRect().bottom, pos.getBoundingClientRect().top-c8.getBoundingClientRect().bottom, pos.textContent.indexOf('Position from START')===0];})()")
        check(f'3 activity 3 practice @{w}: the map does not touch the Reset button', gap_ok(d[0]), d)
        check(f'3 activity 3 practice @{w}: "Position from START" does not touch the compass', gap_ok(d[1]) and d[2], d)
        check(f'3 @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL))
        shot(pg, 'details[open] .tq-a3__pview', 'practice-activity-3-map-and-reset', w, 12)
        shot(pg, 'details[open] .tq-a3__pside', 'practice-activity-3-compass-and-position', w, 12)
        ctx.close()
        # 4. Activity 1 practice: Position from START under the map.
        ctx, pg = lesson(b, w, 'l150-learner.html#tq-activity-1')
        open_practice(pg)
        g = pg.evaluate("(function(){var d=document.querySelector('details[open]');var svg=d.querySelector('svg.tq-a3__pmap');var pos=d.querySelector('.tq-a3__ppos');return pos.getBoundingClientRect().top-svg.getBoundingClientRect().bottom;})()")
        check(f'4 activity 1 practice @{w}: "Position from START" does not touch the map', gap_ok(g), g)
        shot(pg, 'details[open] .tq-a3__pview', 'practice-activity-1-map-and-position', w, 12)
        ctx.close()
        # 5. Run checkbox marked missing: the outline clears the "I"; the help text has left padding.
        ctx, pg = lesson(b, w, 'f150-learner.html#tq-activity-3', NR)
        tab(pg, 2); btn(pg, '^Submit activity'); pg.locator('.tq-a3n button').first.click(); pg.wait_for_timeout(600)
        d = pg.evaluate("(function(){var c=document.getElementById('tq-a3-activity-3-ran');var lab=c.closest('label');var tn=[].filter.call(lab.childNodes,function(n){return n.nodeType===3&&n.textContent.trim();})[0];var rg=document.createRange();rg.selectNodeContents(tn);var cs=getComputedStyle(c);var out=c.getBoundingClientRect().right+parseFloat(cs.outlineWidth)+parseFloat(cs.outlineOffset);var m=document.querySelector('.tq-a3n__inline');return {need:c.classList.contains('tq-a3__need'), clear:rg.getBoundingClientRect().left-out, first:tn.textContent.trim().charAt(0), pad:m?parseFloat(getComputedStyle(m).paddingLeft):null};})()")
        check(f'5 run checkbox @{w}: marked missing, the outline does not cover the "I" of "I ran the program"', d['need'] and d['first'] == 'I' and d['clear'] >= 4, d)
        check(f'5 run checkbox @{w}: the yellow help text has left padding', d['pad'] is not None and 8 <= d['pad'] <= 16, d)
        check(f'5 @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL))
        pg.locator('.tq-a3__tick').first.scroll_into_view_if_needed()
        r1 = pg.locator('.tq-a3__tick').first.bounding_box(); r2 = pg.locator('.tq-a3n__inline').first.bounding_box()
        top = max(0, r1['y'] - 20); pg.screenshot(path=os.path.join(PICS, f'run-checkbox-missing-{w}.png'), clip={'x': 0, 'y': top, 'width': w, 'height': r2['y'] + r2['height'] + 20 - top}); print('picture', f'run-checkbox-missing-{w}', flush=True)
        ctx.close()
        # 6. Match table: on a phone "View test N" lines up with the left edge.
        ctx, pg = lesson(b, w, 'l150-learner.html#tq-activity-2', A2D)
        tab(pg, 1); btn(pg, '^Compare$')
        rows = pg.evaluate("(function(){return [].slice.call(document.querySelectorAll('.tq-a3m__row')).map(function(r){var v=r.querySelector('button.tq-a3__link');var rg=document.createRange();rg.selectNodeContents(v);return [v.getBoundingClientRect().left-r.getBoundingClientRect().left, rg.getBoundingClientRect().left-r.getBoundingClientRect().left, v.getBoundingClientRect().height];});})()")
        if w <= 640:
            check(f'6 match table @{w}: "View test N" starts at the left edge of its row', len(rows) == 3 and all(abs(x[0]) < 1 and abs(x[1]) < 1 for x in rows), rows)
        else:
            check(f'6 match table @{w}: "View test N" keeps its column (unchanged on wide screens)', len(rows) == 3 and all(x[0] > 100 for x in rows), rows)
        check(f'6 match table @{w}: "View test N" keeps a 44px target', all(x[2] >= 44 for x in rows), rows)
        check(f'6 @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL))
        shot(pg, '.tq-a3m', 'match-table', w, 12)
        ctx.close()
        # Part 2: the Turn off confirm page.
        ctx = b.new_context(viewport={'width': w, 'height': 900 if w > 500 else 844}, reduced_motion='reduce'); pg = ctx.new_page()
        pg.goto(wrap('admin-off-confirm')); pg.wait_for_timeout(150)
        t = pg.locator('#content').inner_text()
        check(f'Part 2 confirm page @{w}: says what turning off changes', 'Every instructor of the course sees all learners again' in t and 'with their join links, become visible to the whole course' in t, t[:300])
        tb = pg.locator('#content button').filter(has_text=re.compile('^Turn off$')); kp = pg.locator('#content a.button').filter(has_text=re.compile('^Keep it on$'))
        check(f'Part 2 confirm page @{w}: Turn off and Keep it on, both visible', tb.count() == 1 and kp.count() == 1 and tb.is_visible() and kp.is_visible())
        if w <= 782:
            check(f'Part 2 confirm page @{w}: buttons at least 40px high', tb.bounding_box()['height'] >= 40 and kp.bounding_box()['height'] >= 40, (tb.bounding_box(), kp.bounding_box()))
        check(f'Part 2 confirm page @{w}: no sideways scrolling', pg.evaluate(NO_SCROLL))
        pg.screenshot(path=os.path.join(PICS, f'admin-turn-off-confirm-{w}.png'), full_page=True); print('picture', f'admin-turn-off-confirm-{w}', flush=True)
        seen = []
        for _ in range(40):
            pg.keyboard.press('Tab'); txt = pg.evaluate('(document.activeElement.innerText || "").trim()')
            if txt in ('Turn off', 'Keep it on'): seen.append((txt, pg.evaluate(FOCUS_VISIBLE)))
            if len(seen) == 2: break
        check(f'Part 2 confirm page @{w}: Tab reaches Turn off then Keep it on, focus visible', [s[0] for s in seen] == ['Turn off', 'Keep it on'] and all(s[1] == 'ok' for s in seen), seen)
        lis = pg.evaluate("[].map.call(document.querySelectorAll('.tq-cr__offlist li'), function(l){return Math.round(l.getBoundingClientRect().left);})")
        check(f'Part 2 confirm page @{w}: the two consequences are listed one under the other', len(lis) == 2 and lis[0] == lis[1], lis)
        ctx.close()
    b.close()
print(f'\n{passed} of {passed + failed} checks passed.')
sys.exit(1 if failed else 0)
