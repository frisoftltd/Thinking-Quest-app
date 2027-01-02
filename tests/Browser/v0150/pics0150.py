import re, os
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
OUT = os.path.expanduser(r'~\Downloads\tq-0.15.0-pictures'); os.makedirs(OUT, exist_ok=True)
A1 = 'window.__statuses={"15":"submitted"};'
A12 = 'window.__statuses={"15":"submitted","16":"submitted"};'
A2D = A1 + 'window.__drafts={16:{format:3,p:["e","s","w"],why:["Synthetic a.","Synthetic b.","Synthetic c."],t:["e","n","w"],match:"",explain:"",pick:""}};'
NR = A12 + 'window.__drafts={17:{format:3,point:"1,2",pred:"e",reason:"Synthetic reason.",ran:false,where:"e200n400",face:"e",match:"partly",explain:"Synthetic explanation.",blocks:[{op:"turn_right",v:90},{op:"drive_forward",v:400}]}};'
SEED = lambda k: "if(!sessionStorage.getItem('seeded')){sessionStorage.setItem('seeded','1');sessionStorage.setItem('tq-submitted', JSON.stringify({key:'%s',sub:999,chapter:1}));}" % k
def b_(pg, rx, scope='body'): pg.locator(scope + ' button').filter(has_text=re.compile(rx)).first.click(); pg.wait_for_timeout(250)
def practice1(pg):
    pg.evaluate("document.querySelector('details').open=true"); pg.select_option('#tq-a3-p1-activity-1-dir', 'reverse'); pg.select_option('#tq-a3-p1-activity-1-mm', '600'); b_(pg, 'Try the block')
    pg.locator('details').first.scroll_into_view_if_needed()
def practice3(pg):
    pg.evaluate("document.querySelector('details').open=true"); s = pg.locator('details[open] select').first
    s.select_option('400'); b_(pg, '^Drive forward', 'details[open]'); b_(pg, '^Drive forward', 'details[open]'); b_(pg, '^Turn right', 'details[open]'); s.select_option('200'); b_(pg, '^Drive forward', 'details[open]')
    pg.locator('details').first.scroll_into_view_if_needed()
def compass(pg):
    practice3(pg); pg.locator('details[open] .tq-a3__c8').scroll_into_view_if_needed()
def match(pg):
    pg.locator('.tq-a3__tab').nth(1).click(); pg.wait_for_timeout(300); b_(pg, '^Compare$'); pg.locator('.tq-a3m').scroll_into_view_if_needed()
def challenge(pg):
    pg.locator('.tq-a3__tab').nth(2).click(); pg.wait_for_timeout(400); pg.locator('.tq-a3__card').scroll_into_view_if_needed()
def notice(pg):
    pg.locator('.tq-a3__tab').nth(2).click(); pg.wait_for_timeout(300); b_(pg, '^Submit activity'); pg.wait_for_timeout(300)
def focused(pg):
    notice(pg); pg.locator('.tq-a3n button').first.click(); pg.wait_for_timeout(600)
JOBS = [('practice-activity-1', 'l150-learner.html#tq-activity-1', '', practice1),
        ('practice-activity-3', 'l150-learner.html#tq-activity-3', A12, practice3),
        ('compass-with-route', 'l150-learner.html#tq-activity-3', A12, compass),
        ('match-table', 'l150-learner.html#tq-activity-2', A2D, match),
        ('home-challenge-activity-1', 'l150-learner.html#tq-activity-1', '', challenge),
        ('home-challenge-activity-2-east', 'l150-learner.html#tq-activity-2', A2D, challenge),
        ('missing-work-notice', 'f150-learner.html#tq-activity-3', NR, notice),
        ('focused-field', 'f150-learner.html#tq-activity-3', NR, focused),
        ('home-after-one-submission', 'h150-home-101.html', SEED('activity-1'), None),
        ('home-after-three-submissions', 'h150-home-108.html', SEED('activity-3'), None)]
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for w, h in ((1440, 900), (390, 844)):
        for name, page, init, fn in JOBS:
            ctx = b.new_context(viewport={'width': w, 'height': h}, reduced_motion='reduce'); ctx.add_init_script(init)
            pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort()); pg.route('**/vr.vex.com/**', lambda r: r.abort())
            pg.goto(U + page); pg.wait_for_timeout(1000)
            if fn: fn(pg)
            pg.wait_for_timeout(400)
            pg.screenshot(path=os.path.join(OUT, '%s-%d.png' % (name, w)))
            ctx.close(); print('ok', name, w, flush=True)
    b.close()
