# 0.12.0 pictures (synthetic pages only, rendered locally): teacher grid, award panel, learner My badges,
# Home with 2 diamonds, celebration card, My learners.
import os, sys
from playwright.sync_api import sync_playwright
from PIL import Image, ImageDraw, ImageFont
S = r'@@WORK_WIN@@'
H = S + r'\harness'
OUT = sys.argv[1]; os.makedirs(OUT, exist_ok=True)
U = 'file:///' + H.replace('\\', '/') + '/'
font = ImageFont.truetype('C:/Windows/Fonts/segoeuib.ttf', 26)
def label(img, text):
    out = Image.new('RGB', (img.width, img.height + 48), 'white'); out.paste(img.convert('RGB'), (0, 48))
    d = ImageDraw.Draw(out); d.rectangle([0, 0, img.width, 48], fill=(19, 34, 65)); d.text((14, 9), text, fill='white', font=font)
    return out
made = []
def pair(a, b, fn):
    w = a.width + b.width + 24; h = max(a.height, b.height)
    out = Image.new('RGB', (w, h), (200, 205, 215)); out.paste(a, (0, 0)); out.paste(b, (a.width + 24, 0)); out.save(os.path.join(OUT, fn)); made.append(fn)
tmp = os.path.join(S, 'v0120', 'shots'); os.makedirs(tmp, exist_ok=True)
GO = "(h) => new Promise(r => { const t = setInterval(() => { if (document.querySelector('.tq-work') && !document.querySelector('.tq-work[aria-busy=\"true\"]')) { clearInterval(t); location.hash = h; setTimeout(r, 900); } }, 100); })"
def at(pg, url, w, h, hash_, wait, then=None, then_wait=None):
    pg.goto('about:blank'); pg.set_viewport_size({'width': w, 'height': h}); pg.goto(U + url); pg.wait_for_timeout(1200)
    if hash_: pg.evaluate(GO, hash_)
    pg.wait_for_selector(wait, timeout=10000)
    if then: pg.evaluate(then); pg.wait_for_timeout(300)
    if then_wait: pg.wait_for_selector(then_wait, timeout=10000)
    pg.wait_for_timeout(900)
def snap(pg, name):
    f = os.path.join(tmp, name + '.png'); pg.screenshot(path=f); return Image.open(f)
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    ctx = b.new_context(reduced_motion='reduce'); pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
    L = 'l120-learner.html?shot#tq-activities'; T = 'l120-teacher.html?shot#tq-teacher'
    # 1. Teacher grid.
    at(pg, T, 1440, 900, '#tq-t-badges', '.tq-bg__grid'); a = label(snap(pg, 'g1'), 'Teacher: Thinking badges grid (1440)')
    at(pg, T, 390, 844, '#tq-t-badges', '.tq-bg__grid'); c = label(snap(pg, 'g2'), 'Grid (390)')
    pair(a, c, '1-teacher-grid.png')
    # 2. Award panel with the evidence picked (work read-only on the right).
    PICK = "() => { document.querySelector('[data-tq-bg-slot=\"101:architect\"]').click(); }"
    FILL = "() => { const e = document.querySelector('input[name=\"tq-bg-ev\"]'); e.checked = true; e.dispatchEvent(new Event('change', { bubbles: true })); const i = document.querySelector('input[name=\"tq-bg-ind\"][value=\"independent\"]'); i.checked = true; i.dispatchEvent(new Event('change', { bubbles: true })); const t = document.querySelector('#tq-bg-exp'); t.value = 'You compared three strategies and chose the shortest safe one.'; t.dispatchEvent(new Event('input', { bubbles: true })); }"
    at(pg, T, 1440, 900, '#tq-t-badges', '.tq-bg__grid', PICK, '[data-tq-bg-panel] .tq-bg__form'); pg.evaluate(FILL); pg.wait_for_timeout(1200)
    a = label(snap(pg, 'p1'), 'Award panel: Look for, evidence, independence, explanation; work on the right (1440)')
    at(pg, T, 390, 844, '#tq-t-badges', '.tq-bg__grid', PICK, '[data-tq-bg-panel] .tq-bg__form'); c = label(snap(pg, 'p2'), 'Award panel (390)')
    pair(a, c, '2-award-panel.png')
    # 3. Learner My badges.
    at(pg, L, 1440, 900, '#tq-badges', '.tq-bg__slots'); a = label(snap(pg, 'm1'), 'Learner: My badges, 2 of 5 earned (1440)')
    at(pg, L, 390, 844, '#tq-badges', '.tq-bg__slots'); c = label(snap(pg, 'm2'), 'My badges (390)')
    pair(a, c, '3-learner-my-badges.png')
    # 4. Home with 2 diamonds (seen) and 5. the celebration card (unseen detective).
    for name, page, title in (('4-home-two-diamonds.png', 'h120-seen.html?shot', 'Home: 2 earned diamonds after the progress bar'), ('5-celebration-card.png', 'h120-home.html?shot', 'Home: celebration card for a new badge')):
        shots = []
        for w, h in ((1440, 900), (390, 844)):
            pg.goto('about:blank'); pg.set_viewport_size({'width': w, 'height': h}); pg.goto(U + page); pg.wait_for_selector('.tq-dash-hero__badges', timeout=10000); pg.wait_for_timeout(1200)
            shots.append(label(snap(pg, name + str(w)), title + ' (%d)' % w))
        pair(shots[0], shots[1], name)
    # 6. My learners.
    at(pg, T, 1440, 900, '#tq-t-learners', '.tq-bg__roster'); a = label(snap(pg, 'r1'), 'Teacher: My learners (1440)')
    at(pg, T, 390, 844, '#tq-t-learners', '.tq-bg__roster'); c = label(snap(pg, 'r2'), 'My learners (390)')
    pair(a, c, '6-my-learners.png')
    b.close()
for m in made: print(m)
