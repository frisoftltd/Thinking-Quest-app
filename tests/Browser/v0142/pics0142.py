# 0.14.2 pictures at 1440 (synthetic pages, fake Inter theme): Examination, Class overview, Activity 1.
# Usage: python pics0142.py <work folder> <output folder>
import sys, os
from playwright.sync_api import sync_playwright
S, OUT = sys.argv[1], sys.argv[2]
U = 'file:///' + (S + '/harness').replace('\\', '/') + '/'
os.makedirs(OUT, exist_ok=True)
jobs = [('examination-1440.png', 'l142-learner.html?shot#tq-exam', 'exam'),
        ('class-overview-1440.png', 'l142-teacher.html?shot#tq-teacher', 'shot'),
        ('activity-1-1440.png', 'l142-learner.html?shot#tq-activity-1', 'shot')]
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    for name, url, mode in jobs:
        pg = b.new_page(viewport={'width': 1440, 'height': 900})
        pg.goto(U + url)
        if mode == 'drive':
            pg.wait_for_selector('#tq-results', state='attached', timeout=120000)
            pg.evaluate("() => { const r = document.getElementById('tq-results'); if (r) r.remove(); }")
        elif mode == 'exam':
            pg.wait_for_selector('.tq-ex', timeout=60000)
            b2 = pg.query_selector('.tq-ex button.tq-work__btn--primary, .tq-ex [data-tq-ex-begin]')
            if b2: b2.click(); pg.wait_for_timeout(1500)
        else:
            pg.wait_for_function('() => document.readyState === "complete" && !document.querySelector(".tq-work[aria-busy=true]")', timeout=60000)
        pg.wait_for_timeout(1500); pg.evaluate('() => document.fonts.ready.then(() => 1)'); pg.evaluate('() => window.scrollTo(0, 0)')
        pg.screenshot(path=os.path.join(OUT, name), full_page=False)
        print(name, pg.evaluate('() => getComputedStyle(document.querySelector("h1, h2, .tq-ws-title, .tq-ex h2") || document.body).fontFamily.slice(0, 30)'))
        pg.close()
    b.close()
