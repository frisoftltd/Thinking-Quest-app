# 0.11.0 pictures (synthetic pages only, rendered locally).
import os, sys, subprocess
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
def pair(a, b, path):
    w = a.width + b.width + 24; h = max(a.height, b.height)
    out = Image.new('RGB', (w, h), (200, 205, 215)); out.paste(a, (0, 0)); out.paste(b, (a.width + 24, 0)); out.save(path)
tmp = os.path.join(S, 'v0110', 'shots'); os.makedirs(tmp, exist_ok=True)
def shot(pg, url, w, h, name, js=None, wait=None, clip=None):
    pg.goto('about:blank'); pg.set_viewport_size({'width': w, 'height': h}); pg.goto(U + url); pg.wait_for_timeout(1500)
    if wait: pg.wait_for_selector(wait, timeout=10000)
    if js: pg.evaluate(js); pg.wait_for_timeout(900)
    f = os.path.join(tmp, name + '.png'); pg.screenshot(path=f, clip=clip); return Image.open(f)
made = []
def save(img, fn):
    p = os.path.join(OUT, fn); img.save(p); made.append(p)

GO = "(h) => new Promise(r => { const t = setInterval(() => { if (document.querySelector('.tq-work') && !document.querySelector('.tq-work[aria-busy=\"true\"]')) { clearInterval(t); location.hash = h; setTimeout(r, 900); } }, 100); })"
def at(pg, url, w, h, hash_, wait, then=None, then_wait=None):
    pg.goto('about:blank'); pg.set_viewport_size({'width': w, 'height': h}); pg.goto(U + url); pg.wait_for_timeout(1200)
    pg.evaluate(GO, hash_); pg.wait_for_selector(wait, timeout=10000)
    if then: pg.evaluate(then); pg.wait_for_timeout(300)
    if then_wait: pg.wait_for_selector(then_wait, timeout=10000)
    pg.wait_for_timeout(700)
def snap(pg, name, full=False):
    f = os.path.join(tmp, name + '.png'); pg.screenshot(path=f, full_page=full); return Image.open(f)
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    pg = b.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
    L = 'l110-learner.html?shot#tq-activities'; T = 'l110-teacher.html?shot#tq-teacher'
    # 1. Learner Messages tree: a conversation open (1440) and the tree on a phone (390).
    at(pg, L, 1440, 900, '#tq-msg-11', '.tq-cm__chat .tq-cm__bubble'); a = label(snap(pg, 'm1'), 'Learner Messages: tree and conversation (1440)')
    at(pg, L, 390, 844, '#tq-messages', '.tq-cm__tree .tq-cm__row'); c = label(snap(pg, 'm2'), 'Tree (390)')
    pair(a, c, os.path.join(OUT, '1-learner-messages-tree.png')); made.append('1-learner-messages-tree.png')
    # 2. "Ask your teacher" side panel on Activity 1.
    at(pg, L, 1440, 900, '#tq-activity-1', '[data-tq-cm-ask]', "() => document.querySelector('[data-tq-cm-ask]').click()", '[data-tq-cm-panel] .tq-cm__bubble'); a = label(snap(pg, 'a1'), 'Step side panel: Ask your teacher (1440)')
    at(pg, L, 390, 844, '#tq-activity-1', '[data-tq-cm-ask]', "() => document.querySelector('[data-tq-cm-ask]').click()", '[data-tq-cm-panel] .tq-cm__bubble'); c = label(snap(pg, 'a2'), 'Panel (390)')
    pair(a, c, os.path.join(OUT, '2-step-side-panel.png')); made.append('2-step-side-panel.png')
    # 3. Teacher inbox, conversation with the learner's work on the right.
    at(pg, T, 1440, 900, '#tq-t-msg-21', '.tq-cm__work .tq-cm__work-body', None, '.tq-cm__chat .tq-cm__bubble'); pg.wait_for_timeout(800)
    save(label(snap(pg, 't1'), "Teacher Messages: chat left, learner's work right (1440)"), '3-teacher-inbox-with-work.png')
    # 4. Learner Discussions.
    at(pg, L, 1440, 900, '#tq-discussions', '.tq-cm__post'); a = label(snap(pg, 'd1'), 'Learner Discussions (1440)')
    at(pg, L, 390, 844, '#tq-discussions', '.tq-cm__post'); c = label(snap(pg, 'd2'), 'Discussions (390)')
    pair(a, c, os.path.join(OUT, '4-learner-discussions.png')); made.append('4-learner-discussions.png')
    # 5. Teacher Discussions, Waiting tab.
    at(pg, T, 1440, 900, '#tq-t-discussions', '.tq-cm__tabs .tq-cm__tab'); pg.wait_for_selector('.tq-cm__post'); a = label(snap(pg, 'w1'), 'Teacher Discussions: Waiting tab (1440)')
    at(pg, T, 390, 844, '#tq-t-discussions', '.tq-cm__tabs .tq-cm__tab'); pg.wait_for_selector('.tq-cm__post'); c = label(snap(pg, 'w2'), 'Waiting (390)')
    pair(a, c, os.path.join(OUT, '5-teacher-waiting-tab.png')); made.append('5-teacher-waiting-tab.png')
    # 6. Bell panel with message and discussion items.
    OPEN = "() => { const bs = [...document.querySelectorAll('[data-tq-bell-btn]')].filter(x => { const r = x.getBoundingClientRect(); if (!r.width) return false; const h = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return h && x.contains(h); }); (bs[0] || document.querySelector('[data-tq-bell-btn]')).click(); }"
    at(pg, L, 1440, 900, '#tq-messages', '.tq-cm__tree', OPEN, '[data-tq-bell-list] > li'); a = label(snap(pg, 'b1'), 'Bell: message and discussion items (1440)')
    at(pg, L, 390, 844, '#tq-messages', '.tq-cm__tree', OPEN, '[data-tq-bell-list] > li'); c = label(snap(pg, 'b2'), 'Bell (390)')
    pair(a, c, os.path.join(OUT, '6-bell-panel.png')); made.append('6-bell-panel.png')
    b.close()
for m in made: print(m)
