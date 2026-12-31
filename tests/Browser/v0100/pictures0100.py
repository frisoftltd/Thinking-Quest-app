# 0.10.0 pictures (synthetic pages only, rendered locally).
import os, sys, subprocess
from playwright.sync_api import sync_playwright
from PIL import Image, ImageDraw, ImageFont
S = r'@@WORK_WIN@@'
H = S + r'\harness'
OUT = sys.argv[1]; os.makedirs(OUT, exist_ok=True)
U = 'file:///' + H.replace('\\', '/') + '/'
# Fresh Home pages (the Join window is relative to the render time).
for name, mode in (('h100-home', 'open'), ('h100-home-later', 'later')):
    e = dict(os.environ, TQ_LIVE=mode, TQ_PAGE='', TQ_DRIVER='drive0100.js')
    r = subprocess.run(['php', 'home_render0100.php', '@@PLUGIN_FWD@@', '101'], cwd=S + r'\t080', env=e, capture_output=True)
    open(H + '\\' + name + '.html', 'wb').write(r.stdout)
font = ImageFont.truetype('C:/Windows/Fonts/segoeuib.ttf', 26)
def label(img, text):
    out = Image.new('RGB', (img.width, img.height + 48), 'white'); out.paste(img.convert('RGB'), (0, 48))
    d = ImageDraw.Draw(out); d.rectangle([0, 0, img.width, 48], fill=(19, 34, 65)); d.text((14, 9), text, fill='white', font=font)
    return out
def pair(a, b, path):
    w = a.width + b.width + 24; h = max(a.height, b.height)
    out = Image.new('RGB', (w, h), (200, 205, 215)); out.paste(a, (0, 0)); out.paste(b, (a.width + 24, 0)); out.save(path)
tmp = os.path.join(S, 'v0100', 'shots'); os.makedirs(tmp, exist_ok=True)
def shot(pg, url, w, h, name, js=None, wait=None, clip=None):
    pg.goto('about:blank'); pg.set_viewport_size({'width': w, 'height': h}); pg.goto(U + url); pg.wait_for_timeout(1500)
    if wait: pg.wait_for_selector(wait, timeout=10000)
    if js: pg.evaluate(js); pg.wait_for_timeout(900)
    f = os.path.join(tmp, name + '.png'); pg.screenshot(path=f, clip=clip); return Image.open(f)
made = []
def save(img, fn):
    p = os.path.join(OUT, fn); img.save(p); made.append(p)
FORM = "() => { document.querySelector('[data-tq-live-plan]').click(); }"
BELL = "() => { const bs = [...document.querySelectorAll('[data-tq-bell-btn]')]; const top = bs.find(b => { const r = b.getBoundingClientRect(); const h = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return h && b.contains(h); }) || bs[0]; top.click(); }"
# Mock of Tutor Pro's Calendar (the Pro source is not available here): month grid with the mirrored post.
cal = '''<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{margin:0;font-family:Segoe UI,sans-serif;background:#f4f6fb;color:#1f2a44} .w{padding:28px}
h1{font-size:22px;margin:0 0 6px} p.n{margin:0 0 18px;color:#5b6478;font-size:14px}
.grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;max-width:980px} .h{font-weight:600;font-size:13px;color:#5b6478;padding:4px}
.d{background:#fff;border:1px solid #dfe3ec;border-radius:8px;min-height:86px;padding:6px;font-size:13px} .d b{display:block;color:#5b6478;font-weight:600}
.ev{margin-top:6px;background:#e8f1ff;border-left:4px solid #3e64de;border-radius:4px;padding:4px 6px;font-size:12px}
.side{display:flex;gap:28px;align-items:flex-start} .list{background:#fff;border:1px solid #dfe3ec;border-radius:10px;padding:14px;width:300px;font-size:13px}
.list h2{font-size:15px;margin:0 0 8px} .muted{color:#7a8296}
</style></head><body><div class="w"><h1>Calendar (mock of Tutor Pro's Calendar page)</h1>
<p class="n">Synthetic data. The event is the 'tutor-google-meet' post our plugin mirrors for a planned live class (parent = course). Tutor Pro's source is not available locally, so this page is a model, not Pro's markup.</p>
<div class="side"><div class="grid">GRID</div><div class="list"><h2>Learner enrolled in the course</h2>EVENT<h2 style="margin-top:16px">Learner in another course</h2><p class="muted">No events this month.</p></div></div></div></body></html>'''
days = ''.join('<div class="h">%s</div>' % d for d in ('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'))
cells = ''
for i in range(35):
    dn = i - 3 + 1
    inner = ('<b>%d</b>' % dn) if 1 <= dn <= 31 else ''
    if dn == 12: inner += '<div class="ev">17:00 Live class: I Can Control a Robot<br><span class="muted">Google Meet</span></div>'
    cells += '<div class="d">%s</div>' % inner
ev = '<p><b>Mon 12 January 2027, 17:00 to 17:45</b><br>Live class: I Can Control a Robot<br><span class="muted">Join: https://meet.google.com/abc-defg-hij</span></p>'
open(H + r'\cal100-mock.html', 'w', encoding='utf-8').write(cal.replace('GRID', days + cells).replace('EVENT', ev))
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files']); pg = b.new_page()
    pg.route('**/example.test/**', lambda r: r.abort())
    a = label(shot(pg, 't100-teacher.html?shot#tq-t-live', 1440, 900, 't-1440', wait='[data-tq-live-plan]'), 'Teacher: Live classes (1440)')
    c = label(shot(pg, 't100-teacher.html?shot#tq-t-live', 390, 844, 't-390', wait='[data-tq-live-plan]'), 'Phone (390)')
    pair(a, c, os.path.join(OUT, 'teacher-live-classes.png')); made.append(os.path.join(OUT, 'teacher-live-classes.png'))
    a = label(shot(pg, 't100-teacher.html?shot#tq-t-live', 1440, 1100, 'tf-1440', wait='[data-tq-live-plan]', js=FORM), 'Teacher: Plan a live class form (1440)')
    c = label(shot(pg, 't100-teacher.html?shot#tq-t-live', 390, 844, 'tf-390', wait='[data-tq-live-plan]', js=FORM), 'Phone (390)')
    pair(a, c, os.path.join(OUT, 'teacher-plan-form.png')); made.append(os.path.join(OUT, 'teacher-plan-form.png'))
    a = label(shot(pg, 'l100-learner.html?shot#tq-live', 1440, 900, 'l-1440', wait='.tq-live__next'), 'Learner: Live classes, Join open (1440)')
    c = label(shot(pg, 'l100-learner.html?shot&live=later#tq-live', 390, 844, 'l-390', wait='.tq-live__next'), 'Phone, not open yet (390)')
    pair(a, c, os.path.join(OUT, 'learner-live-classes.png')); made.append(os.path.join(OUT, 'learner-live-classes.png'))
    a = label(shot(pg, 'h100-home.html?shot', 1440, 900, 'h-1440'), 'Home: Next class card (1440)')
    c = label(shot(pg, 'h100-home-later.html?shot', 390, 844, 'h-390'), 'Phone, opens later (390)')
    pair(a, c, os.path.join(OUT, 'home-next-class.png')); made.append(os.path.join(OUT, 'home-next-class.png'))
    a = label(shot(pg, 'h100-home.html?shot', 1440, 900, 'b-1440', js=BELL), 'Bell panel on Home (1440)')
    c = label(shot(pg, 'l100-learner.html?shot#tq-live', 390, 844, 'b-390', wait='.tq-live__next', js=BELL), 'Bell panel, lesson page phone (390)')
    pair(a, c, os.path.join(OUT, 'bell-panel.png')); made.append(os.path.join(OUT, 'bell-panel.png'))
    save(label(shot(pg, 'cal100-mock.html', 1440, 760, 'cal'), 'Tutor Calendar with the mirrored live class (mock)'), 'tutor-calendar-mirror-mock.png')
    b.close()
for m in made: print(m)
