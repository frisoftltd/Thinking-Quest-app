# 0.13.0 pictures (synthetic pages only: mockexam.js): intro, questions, waiting, result, earlier attempt, teacher list, marking.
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
tmp = os.path.join(S, 'v0130', 'shots'); os.makedirs(tmp, exist_ok=True)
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
    BEGIN = "() => document.querySelector('[data-tq-ex-begin]').click()"
    shots = [
        ('1-intro.png', 'l130-learner.html?s=ex-intro&shot#tq-activities', '#tq-exam', '[data-tq-ex-begin]', None, None, 'Learner: challenge intro'),
        ('2-questions.png', 'l130-learner.html?s=ex-q&shot#tq-activities', '#tq-exam', '[data-tq-ex-begin]', BEGIN, '.tq-ex__question', 'Questions (draft)'),
        ('3-waiting.png', 'l130-learner.html?s=ex-wait&shot#tq-activities', '#tq-exam', '.tq-ex__card--ok', None, None, 'Waiting for marks'),
        ('4-result.png', 'l130-learner.html?s=ex-result&shot#tq-activities', '#tq-exam', '.tq-ex__outcome', None, None, 'Result (passed)'),
        ('5-earlier.png', 'l130-learner.html?s=ex-result&shot#tq-activities', '#tq-exam', '.tq-ex__outcome', "() => document.querySelector('[data-tq-ex-earlier]').click()", '.tq-ex__outcome.is-notyet', 'Earlier attempt (read-only)'),
        ('6-locked.png', 'l130-learner.html?s=ex-locked&shot#tq-activities', '#tq-exam', '.tq-ex__card--locked', None, None, 'Locked'),
        ('7-list.png', 'l130-teacher.html?s=ex-list&shot#tq-teacher', '#tq-t-exams', '.tq-ex__table', None, None, 'Teacher: Examinations list'),
        ('8-marking.png', 'l130-teacher.html?s=ex-mark&shot#tq-teacher', '#tq-t-exam-700', '.tq-ex__panel--final', None, None, 'Marking screen'),
        ('9-overview.png', 'l130-teacher.html?s=ex-over&shot#tq-teacher', '#tq-teacher', '.tq-ts-card--exams', None, None, 'Class overview'),
    ]
    for fn, url, h, wait, then, then_wait, name in shots:
        at(pg, url, 1440, 900, h, wait, then, then_wait); a = label(snap(pg, fn + '-a'), name + ' (1440)')
        at(pg, url, 390, 844, h, wait, then, then_wait); c = label(snap(pg, fn + '-c'), '(390)')
        pair(a, c, fn)
    b.close()
print('\n'.join(made))
