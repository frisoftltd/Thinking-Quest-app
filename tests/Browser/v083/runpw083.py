# Runs drive083 jobs in Playwright (msedge) at the exact viewport; waits for #tq-results.
import sys, html
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
jobs = [l.strip().split('|') for l in open(sys.argv[1], encoding='utf-8') if l.strip()]
only = sys.argv[2] if len(sys.argv) > 2 else ''
tot = fails = 0
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for j in jobs:
        if only and only not in j[0]: continue
        w = int(j[2]); h = int(j[3]) if len(j) > 3 else 900
        ctx = b.new_context(viewport={'width': w, 'height': h}); pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
        try:
            pg.goto(U + j[1]); pg.wait_for_selector('#tq-results', state='attached', timeout=120000)
            r = pg.eval_on_selector('#tq-results', 'e => e.textContent')
        except Exception as e:
            r = 'NO RESULTS ' + str(e).splitlines()[0]
        ctx.close()
        lines = r.split('\n'); last = lines[-1]
        print('=== %s: %s' % (j[0], last), flush=True)
        for l in lines:
            if l.startswith('FAIL') or 'NO RESULTS' in l: print(l, flush=True)
        import re
        m = re.match(r'(\d+) of (\d+) checks passed', last)
        if m: tot += int(m.group(2)); fails += int(m.group(2)) - int(m.group(1))
        else: fails += 1
    b.close()
print('TOTAL: %d of %d passed, %d failed' % (tot - fails, tot, fails))
