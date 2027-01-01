# 0.14.0 pictures (synthetic pages only: mockreports.js): reports list and one report at 1440 and 390, My learners
# with the Report column, the learner view with "Progress report". Usage: python pictures0140.py <output folder>
import sys, os
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
out = sys.argv[1]; os.makedirs(out, exist_ok=True)
shots = (
    ('r140-list-1440', 'l140-teacher.html?shot#tq-t-reports', 1440, 900, '.tq-rp__table--list tbody tr'),
    ('r140-list-390', 'l140-teacher.html?shot#tq-t-reports', 390, 844, '.tq-rp__table--list tbody tr'),
    ('r140-report-1440', 'l140-teacher.html?shot#tq-t-report-101', 1440, 900, '.tq-rp__table--sections'),
    ('r140-report-390', 'l140-teacher.html?shot#tq-t-report-103', 390, 844, '.tq-rp__table--sections'),
    ('r140-roster-1440', 'l140-teacher.html?shot#tq-t-learners', 1440, 900, '.tq-rp__rosterlink'),
    ('r140-learner-view-1024', 'l140-teacher.html?shot#tq-learner-102', 1024, 768, '[data-tq-rp-learner]'),
)
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for name, url, w, h, sel in shots:
        ctx = b.new_context(viewport={'width': w, 'height': h}); pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
        pg.goto(U + url); pg.wait_for_selector(sel, timeout=15000); pg.wait_for_timeout(500)
        pg.screenshot(path=os.path.join(out, name + '.png'), full_page=True)
        print('picture', name, flush=True)
        ctx.close()
    b.close()
