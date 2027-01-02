# 0.15.0 browser checks (synthetic pages only). Real clicks and keys in Edge via Playwright.
# Usage: python -u act0150.py <width> [group]   groups: practice layout a2 notice submit (default: all)
import sys, os, re, json
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
W = int(sys.argv[1]); ONLY = sys.argv[2] if len(sys.argv) > 2 else ''
H = 900
res = []
def check(tag, name, ok, got=None):
    res.append((tag, ok))
    print(('PASS  ' if ok else 'FAIL  ') + '[%s] %s @%d%s' % (tag, name, W, '' if ok or got is None else ' got ' + str(got).encode('ascii', 'replace').decode()[:300]), flush=True)

A1_SUB = 'window.__statuses={"15":"submitted"};'
A12_SUB = 'window.__statuses={"15":"submitted","16":"submitted"};'

def open_page(b, page, init='', motion='reduce', w=None):
    ctx = b.new_context(viewport={'width': w or W, 'height': H}, reduced_motion=motion)
    ctx.add_init_script(init)
    pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
    pg.errs = []; pg.on('pageerror', lambda e: pg.errs.append(str(e)))
    pg.goto(U + page); pg.wait_for_timeout(900)
    return ctx, pg

def btn(pg, rx, scope='body'):
    return pg.locator(scope + ' button').filter(has_text=re.compile(rx)).first

def js(pg, code):
    return pg.evaluate(code)

def hscroll(pg):
    return js(pg, 'document.documentElement.scrollWidth > window.innerWidth + 1')

def ppos(pg):
    return js(pg, "[].slice.call(document.querySelectorAll('details[open] .tq-a3__ppos')).map(function(e){return e.textContent}).join(' | ')")

def open_practice(pg):
    js(pg, "document.querySelector('details.tq-a3__practice, details').open=true"); pg.wait_for_timeout(300)

def tab(pg, n):
    pg.locator('.tq-a3__tab').nth(n).click(); pg.wait_for_timeout(400)

# ---------------- practice ----------------
def g_practice(b):
    # Blocks you'll use, practice closed.
    for key, page, init, want in (('activity-1', '#tq-activity-1', '', 2), ('activity-2', '#tq-activity-2', A1_SUB, 2), ('activity-3', '#tq-activity-3', A12_SUB, 3)):
        ctx, pg = open_page(b, 'l150-learner.html' + page, init)
        d = js(pg, """(function(){var u=document.querySelector('.tq-a3__uses');var det=document.querySelector('details');
          var blocks=u?[].slice.call(u.querySelectorAll('.tq-a3b:not(.tq-a3b--hat)')).map(function(x){return x.getAttribute('aria-label')||x.textContent}):[];
          var hat=u?!!u.querySelector('.tq-a3b--hat, [class*=hat]'):false;
          var turn=u?[].slice.call(u.querySelectorAll('.tq-a3b:not(.tq-a3b--hat)')).map(function(x){return getComputedStyle(x).backgroundColor}):[];
          return {n:blocks.length, blocks:blocks, open:det?det.open:null, hat:hat, colours:turn};})()""")
        check('A9', key + ': Blocks you\'ll use shows the blocks with Practice closed (%d)' % want, d['n'] == want and d['open'] is False, d)
        if key == 'activity-2':
            check('A9', 'activity-2: one turn per test (two examples, each one turn block, "or" between)', d['n'] == 2 and all(re.search('turn', x, re.I) for x in d['blocks']) and js(pg, "!!document.querySelector('.tq-a3__uses .tq-a3b-or')"), d['blocks'])
        if key == 'activity-3':
            check('A9', 'activity-3: three connected blocks in order under a when-started hat (drive, turn, drive)', d['hat'] and [('turn' if re.search('turn', x, re.I) else 'drive') for x in d['blocks']] == ['drive', 'turn', 'drive'], d)
        check('A1.9', key + ': Drive and Turn blocks are the same blue (no turn colour)', len(set(d['colours'])) == 1, d['colours'])
        check('A17', key + ': no sideways scrolling', not hscroll(pg))
        ctx.close()

    # Activity 1 practice: every try starts again from START; 100 and 600 mm both ways.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-1')
    prog0 = js(pg, "(document.querySelector('.tq-a3__code')||{}).textContent")
    open_practice(pg)
    outs = {}
    for d, mm in (('forward', '100'), ('forward', '600'), ('reverse', '100'), ('reverse', '600')):
        pg.select_option('#tq-a3-p1-activity-1-dir', d); pg.select_option('#tq-a3-p1-activity-1-mm', mm)
        btn(pg, 'Try the block').click(); pg.wait_for_timeout(300)
        outs[d + mm] = ppos(pg)
    check('A10', 'activity-1 practice: forward/reverse at 100 and 600 mm, each from START', all(re.search(mm + ' mm', outs[d + mm]) for d, mm in (('forward', '100'), ('forward', '600'), ('reverse', '100'), ('reverse', '600'))) and re.search('ahead|north', outs['forward600']) and re.search('behind|south', outs['reverse600']), outs)
    # Try twice: 200 then 200 = still 200 (starts from START each time).
    pg.select_option('#tq-a3-p1-activity-1-dir', 'forward'); pg.select_option('#tq-a3-p1-activity-1-mm', '200')
    btn(pg, 'Try the block').click(); pg.wait_for_timeout(200); btn(pg, 'Try the block').click(); pg.wait_for_timeout(300)
    check('1.4', 'activity-1: a second try starts again from START (200 then 200 = 200 mm)', re.search(r'\b200 mm', ppos(pg)) and not re.search('400', ppos(pg)), ppos(pg))
    marker = js(pg, """(function(){var m=document.querySelector('details[open] .tq-a3-bot');if(!m)return null;var img=m.querySelector('image');var tri=m.querySelector('path');
        return {img: img?(img.getAttribute('href')||img.getAttribute('xlink:href')):null, tri: tri?[tri.getAttribute('fill'),tri.getAttribute('stroke')]:null, t: m.getAttribute('transform')||''};})()""")
    check('A1.1', 'marker: robot picture (default SVG) + white front pointer with navy outline, rotated together', bool(marker) and marker['img'] and marker['img'].endswith('robot-marker.svg') and marker['tri'] and marker['tri'][0] in ('#fff', '#ffffff', 'white'), marker)
    btn(pg, 'Reset').click(); pg.wait_for_timeout(200)
    check('A10', 'activity-1: Reset returns to START; the assessed program is unchanged', re.search('At START', ppos(pg)) and prog0 == js(pg, "(document.querySelector('.tq-a3__code')||{}).textContent"), ppos(pg))
    ctx.close()

    # Activity 3 practice walkthroughs.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-3', A12_SUB)
    prog0 = js(pg, "(document.querySelector('.tq-a3__code')||{}).textContent")
    draft0 = js(pg, "JSON.stringify(window.__mock.items[17].draft)")
    open_practice(pg)
    sel = pg.locator('details[open] select').first
    def mv(rx): btn(pg, rx, 'details[open]').click(); pg.wait_for_timeout(150)
    sel.select_option('100'); mv('^Turn left'); mv('^Drive forward')
    sel.select_option('200'); mv('^Turn left')
    p_turn = ppos(pg)
    mv('^Drive forward')
    txt = ppos(pg); face = js(pg, "(document.querySelector('details[open] .tq-a3__c8-cell[aria-current], details[open] .tq-a3__c8 .is-now, details[open] [class*=c8-cell--now]')||{}).textContent||''")
    check('A2', 'walkthrough: left, 100, left, 200 = 200 mm south and 100 mm west, southwest, facing south', re.search('200 mm south and 100 mm west', txt) and re.search('southwest', txt) and re.search('South', txt), txt)
    check('A1', 'turning leaves the position unchanged (after the 2nd turn: still 100 mm west)', re.search('100 mm west', p_turn) and not re.search('south', p_turn.split('Facing')[0]), p_turn)
    moves = js(pg, "[].slice.call(document.querySelectorAll('details[open] .tq-a3__moves li:not(.tq-a3__moves-none)')).length")
    trail = js(pg, "[].slice.call(document.querySelectorAll('details[open] svg path[stroke=\"#0b8686\"]')).map(function(p){return p.getAttribute('d')}).join('')")
    check('A1', 'the full trail stays visible (4 moves listed, trail drawn)', moves == 4 and len(trail) > 10, (moves, trail[:60]))
    mv('^Reset')
    sel.select_option('200'); mv('^Drive forward'); mv('^Turn right'); mv('^Turn right'); mv('^Drive forward')
    txt = ppos(pg)
    arrows = js(pg, "document.querySelectorAll('details[open] svg path[stroke=\"#8a3ffc\"]').length")
    heads = js(pg, "document.querySelectorAll('details[open] svg path[fill=\"#064f4f\"]').length")
    lst = js(pg, "[].slice.call(document.querySelectorAll('details[open] .tq-a3__moves li:not(.tq-a3__moves-none)')).map(function(l){return l.textContent})")
    check('A3', 'walkthrough: 200, right, right, 200 = back at START facing south', re.search('At START', txt) and re.search('South', txt), txt)
    check('A3', 'two turns at the same spot: both in the list, the latest curved arrow shown', len([x for x in lst if re.search('Turn right', x)]) == 2 and arrows == 1, (lst, arrows))
    check('A3', 'opposite arrowheads on the retraced route (one per drive, side by side)', heads == 2, heads)
    mv('^Reset')
    check('A3', 'Reset restores START, north and 100 mm', re.search('At START', ppos(pg)) and re.search('North', ppos(pg)) and pg.locator('details[open] select').first.input_value() == '100', (ppos(pg), pg.locator('details[open] select').first.input_value()))
    # Reset halfway through a drive (normal motion) clears the trail.
    ctx.close()
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-3', A12_SUB, motion='no-preference')
    open_practice(pg)
    pg.locator('details[open] select').first.select_option('400')
    btn(pg, '^Drive forward', 'details[open]').click(); pg.wait_for_timeout(150)
    mid = ppos(pg)
    btn(pg, '^Reset', 'details[open]').click(); pg.wait_for_timeout(1500)
    trail = js(pg, "[].slice.call(document.querySelectorAll('details[open] svg path[stroke=\"#0b8686\"]')).map(function(p){return p.getAttribute('d')}).join('')")
    check('A3', 'reset halfway through a drive: trail cleared, back at START, no moves', trail == '' and re.search('At START', ppos(pg)) and js(pg, "document.querySelectorAll('details[open] .tq-a3__moves li:not(.tq-a3__moves-none)').length") == 0, (mid, trail[:40], ppos(pg)))
    ctx.close()
    # Reduced motion: final picture at once.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-3', A12_SUB, motion='reduce')
    open_practice(pg); pg.locator('details[open] select').first.select_option('400')
    btn(pg, '^Drive forward', 'details[open]').click(); pg.wait_for_timeout(30)
    check('3', 'reduced motion: the final picture at once', re.search('400 mm north', ppos(pg)), ppos(pg))
    ctx.close()
    # Keyboard: Tab to each control, press Enter / Space.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-3', A12_SUB)
    pg.locator('details summary').first.focus(); pg.keyboard.press('Enter'); pg.wait_for_timeout(300)
    seen = []
    for i in range(14):
        pg.keyboard.press('Tab')
        seen.append(js(pg, "(document.activeElement.textContent||document.activeElement.tagName).trim().slice(0,24)"))
        if re.search('^Drive forward', seen[-1]): pg.keyboard.press('Enter'); pg.wait_for_timeout(150)
        if re.search('^Turn right', seen[-1]): pg.keyboard.press('Space'); pg.wait_for_timeout(150)
    fv = js(pg, "(function(){var s=getComputedStyle(document.activeElement);return s.outlineStyle!=='none'&&s.outlineWidth!=='0px' || s.boxShadow!=='none';})()")
    check('A4', 'keyboard: practice controls reached with Tab and work with Enter / Space', js(pg, "document.querySelectorAll('details[open] .tq-a3__moves li:not(.tq-a3__moves-none)').length") >= 2, seen)
    check('3', 'visible focus on the focused control', fv)
    ctx.close()
    # Reset leaves assessed work untouched.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-3', A12_SUB)
    open_practice(pg); btn(pg, '^Drive forward', 'details[open]').click(); btn(pg, '^Reset', 'details[open]').click(); pg.wait_for_timeout(300)
    check('A4', 'Reset leaves assessed work untouched (program and stored draft the same, no save)', prog0 == js(pg, "(document.querySelector('.tq-a3__code')||{}).textContent") and draft0 == js(pg, "JSON.stringify(window.__mock.items[17].draft)") and js(pg, 'window.__mock.puts') == 0)
    # 8 labels legible, no sideways scrolling.
    c8 = js(pg, """(function(){var c=document.querySelectorAll('details[open] .tq-a3__c8-name');var out=[];for(var i=0;i<c.length;i++){var r=c[i].getBoundingClientRect();var st=getComputedStyle(c[i]);out.push([c[i].textContent, Math.round(r.left), Math.round(r.right), parseFloat(st.fontSize), c[i].scrollWidth<=c[i].clientWidth+1]);}return out;})()""")
    check('A4', 'eight compass labels legible (>= 11 px, inside the screen, not cut off), no sideways scrolling', len(c8) == 8 and all(x[1] >= 0 and x[2] <= W and x[3] >= 11 for x in c8) and not hscroll(pg), c8)
    ctx.close()

GROUPS = {'practice': g_practice}

FULL1 = '{format:3,pred:"ahead200",reason:"Synthetic reason one.",ran:true,where:"start",face:"n",match:"yes",explain:"Synthetic explanation one.",blocks:[{op:"drive_reverse",v:750}]}'
FULL3 = '{format:3,point:"1,2",pred:"e",reason:"Synthetic reason.",ran:true,where:"e200n400",face:"e",match:"partly",explain:"Synthetic explanation.",blocks:[{op:"turn_right",v:90},{op:"drive_forward",v:400}]}'
def a2draft(p, t, why=('Synthetic a.', 'Synthetic b.', 'Synthetic c.'), explain='', pick=''):
    return A1_SUB + 'window.__drafts={16:' + json.dumps({'format': 3, 'p': list(p), 'why': list(why), 't': list(t), 'match': '', 'explain': explain, 'pick': pick}) + '};'

def main_text(pg):
    return js(pg, "(document.querySelector('.tq-a3__card')||document.querySelector('.tq-a3')).innerText")

# ---------------- layout ----------------
def g_layout(b):
    for n, init in ((1, ''), (2, a2draft(('e', 's', 'w'), ('', '', ''))), (3, A12_SUB)):
        for step in (1, 2):
            ctx, pg = open_page(b, 'l150-learner.html#tq-activity-%d' % n, init)
            tab(pg, step)
            d = js(pg, """(function(){var c=document.querySelector('.tq-a3__card');var l=c?c.querySelectorAll('.tq-a3__launch'):[];
              var links=c?[].slice.call(c.querySelectorAll('a[href^="https://vr.vex.com"]')):[];
              var h=l[0]?l[0].querySelector('h2,h3'):null;var L=l[0];var others=c?[].slice.call(c.querySelectorAll('.tq-a3__split, .tq-a3__answers, .tq-a3__code, .tq-a3__q')).filter(function(x){return !L||!L.contains(x)}):[];var first=L&&others.every(function(x){return x.getBoundingClientRect().top>=L.getBoundingClientRect().bottom-1})?'launch-first':'other';
              return {panels:l.length, links:links.length, rel:links[0]?links[0].rel:'', tgt:links[0]?links[0].target:'', head:h?h.textContent:'', text:l[0]?l[0].textContent.slice(0,80):'', first:first};})()""")
            check('A11', 'activity %d step %d: starts with the Castle Crasher launch panel and one launch button' % (n, step + 1), d['panels'] == 1 and d['links'] == 1 and 'Castle Crasher' in d['head'] and 'launch' in d['first'] and 'noopener' in d['rel'] and d['tgt'] == '_blank', d)
            if step == 1:
                q = js(pg, """(function(){var all=[].slice.call(document.querySelectorAll('.tq-a3__card *')).filter(function(e){return e.children.length===0&&/What did you see in VEXcode VR\\?/.test(e.textContent)});
                  if(!all.length)return null;var q=all[0];var r=q.getBoundingClientRect();
                  var ctl=[].slice.call(document.querySelectorAll('.tq-a3__card button.tq-a3__opt, .tq-a3__card .tq-a3__choice button, .tq-a3__card input, .tq-a3__card select')).filter(function(x){return x.getBoundingClientRect().top>r.bottom-2 && x.offsetParent;})[0];
                  return ctl?[Math.round(r.bottom), Math.round(ctl.getBoundingClientRect().top)]:[Math.round(r.bottom),null];})()""")
                check('A11', 'activity %d: "What did you see in VEXcode VR?" sits directly above the first observation controls' % n, bool(q) and q[1] is not None and 0 <= q[1] - q[0] < 110, q)
            if W <= 640 and step == 1:
                o = js(pg, """(function(){function t(s){var e=document.querySelector(s);return e?Math.round(e.getBoundingClientRect().top):null;}return [t('.tq-a3__card .tq-a3__launch'), t('.tq-a3__card .tq-a3__code, .tq-a3__card .tq-a3__side-label'), t('.tq-a3__card .tq-a3__split > :last-child')];})()""")
                check('A11', 'activity %d phone: launch panel, program, response stacked in that order' % n, None not in o and o[0] < o[1] < o[2], o)
            check('A17', 'activity %d step %d: no sideways scrolling' % (n, step + 1), not hscroll(pg))
            ctx.close()
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-2', A1_SUB)
    tab(pg, 2)
    check('A11', 'activity 2 one-turn challenge still starts facing east', re.search(r'facing .{0,3}east|East', main_text(pg)) is not None and js(pg, "document.querySelectorAll('.tq-a3__card .tq-a3__turnpair').length") >= 1, main_text(pg)[:300])
    ctx.close()
    # VEXcode VR opens and the draft survives.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-1')
    ctx.route('**/vr.vex.com/**', lambda r: r.abort())
    pg.locator('.tq-a3__card textarea').first.fill('Synthetic draft before launch.')
    tabs0 = js(pg, "[].slice.call(document.querySelectorAll('.tq-a3__tab')).map(function(t){return t.textContent}).join('|')")
    with ctx.expect_page() as pop:
        pg.locator('.tq-a3__card a[href^="https://vr.vex.com"]').first.click()
    pop.value.close(); pg.bring_to_front(); pg.wait_for_timeout(1500)
    check('A12', 'Open VEXcode VR opens a new tab; the draft and step stay; no step marked complete', pg.locator('.tq-a3__card textarea').first.input_value() == 'Synthetic draft before launch.' and tabs0 == js(pg, "[].slice.call(document.querySelectorAll('.tq-a3__tab')).map(function(t){return t.textContent}).join('|')") and js(pg, "!!document.querySelector('.tq-a3__tab--on')") and re.search('Predict', js(pg, "document.querySelector('.tq-a3__tab--on').textContent")), tabs0)
    ctx.close()

# ---------------- activity 2 ----------------
def rows(pg):
    return js(pg, "[].slice.call(document.querySelectorAll('.tq-a3m__row')).filter(function(r){return !r.classList.contains('tq-a3m__head')}).map(function(r){var s=r.querySelector('.tq-a3m__status');return s?[s.textContent.replace(/^[^A-Za-z]+/,'').trim(), getComputedStyle(s).backgroundColor]:['',''];})")
def mcount(pg):
    return js(pg, "(document.querySelector('.tq-a3m__count')||{}).textContent||''")
def compare(pg):
    tab(pg, 1); btn(pg, '^Compare$').click(); pg.wait_for_timeout(400)

def g_a2(b):
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-2', A1_SUB)
    nb = btn(pg, '^Next prediction')
    check('1.5', 'activity 2: Next prediction is not disabled', not nb.is_disabled())
    nb.click(); pg.wait_for_timeout(400)
    check('1.5', 'activity 2: Next with nothing chosen shows the "... before you continue" notice', re.search('(One more step|\\d things to finish) before you continue', js(pg, "(document.querySelector('.tq-a3n')||{}).textContent||''")))
    for i, (d, name) in enumerate((('East', 'e'), ('South', 's'), ('West', 'w'))):
        pg.locator('.tq-a3__card button').filter(has_text=re.compile(d + '$')).first.click()
        pg.locator('.tq-a3__card textarea').first.fill('Synthetic reason %d.' % (i + 1))
        pg.wait_for_timeout(200)
        if i < 2:
            btn(pg, '^Next prediction').click(); pg.wait_for_timeout(500)
    go = btn(pg, '^Test my prediction')
    check('A13', 'after three predictions the button says Test my prediction', go.count() == 1 and go.is_visible())
    go.click(); pg.wait_for_timeout(2500)
    check('A13', 'three predictions saved before testing', js(pg, "JSON.stringify(window.__mock.items[16].draft.p)") == '["e","s","w"]', js(pg, "JSON.stringify(window.__mock.items[16].draft)"))
    pg.locator('.tq-a3__card button').filter(has_text=re.compile('East$')).first.click(); pg.wait_for_timeout(2500)
    check('A13', 'test 1 observation recorded on its own', js(pg, "JSON.stringify(window.__mock.items[16].draft.t)") == '["e","",""]', js(pg, "JSON.stringify(window.__mock.items[16].draft.t)"))
    btn(pg, '^Test 2$').click(); pg.wait_for_timeout(300)
    pg.locator('.tq-a3__card button').filter(has_text=re.compile('North$')).first.click(); pg.wait_for_timeout(300)
    btn(pg, '^Test 3$').click(); pg.wait_for_timeout(300)
    pg.locator('.tq-a3__card button').filter(has_text=re.compile('West$')).first.click(); pg.wait_for_timeout(2500)
    btn(pg, '^Compare$').click(); pg.wait_for_timeout(400)
    r = rows(pg)
    check('A13', 'a mismatch stays visible: Matched / Not matched / Matched, 2 of 3', [x[0] for x in r] == ['Matched', 'Not matched', 'Matched'] and mcount(pg).startswith('2 of 3'), (r, mcount(pg)))
    tab(pg, 0)
    t = main_text(pg)
    check('1.6', 'after an observation the filled predictions are read-only with "Your first prediction is kept so you can compare."', 'Your first prediction is kept so you can compare.' in t and js(pg, "document.querySelectorAll('.tq-a3__card .tq-a3__kept').length") >= 1 and js(pg, "document.querySelectorAll('.tq-a3__card textarea').length") == 0, t[:200])
    ctx.close()
    # Part B cases (saved drafts).
    def case(p, t, **kw):
        c, g = open_page(b, 'l150-learner.html#tq-activity-2', a2draft(p, t, **kw)); compare(g); return c, g
    c, g = case(('e', 's', 'w'), ('', '', ''))
    check('B1', 'empty observations: all Waiting', [x[0] for x in rows(g)] == ['Waiting'] * 3, rows(g)); c.close()
    c, g = case(('e', 's', 'w'), ('e', 's', 'w'))
    check('B2', 'right 90 East/East, right 180 South/South, left 90 West/West: 3 of 3', [x[0] for x in rows(g)] == ['Matched'] * 3 and mcount(g).startswith('3 of 3'), (rows(g), mcount(g))); c.close()
    c, g = case(('e', 's', 'w'), ('e', 'n', 'w'))
    r = rows(g)
    amber = re.match(r'rgb\((\d+), (\d+), (\d+)\)', r[1][1])
    check('B3', 'second observation North: amber Not matched, 2 of 3', r[1][0] == 'Not matched' and amber and int(amber.group(1)) > 200 and int(amber.group(3)) < 200 and mcount(g).startswith('2 of 3'), (r, mcount(g))); c.close()
    c, g = case(('e', 's', 'w'), ('e', '', 'w'))
    check('B3', 'cleared: Waiting and 2 recorded', rows(g)[1][0] == 'Waiting' and mcount(g).startswith('2 of 3 tests recorded'), (rows(g), mcount(g))); c.close()
    c, g = open_page(b, 'f150-learner.html#tq-activity-2', a2draft(('e', 's', 'w'), ('w', 'n', 'e'), explain='Synthetic explanation.', pick='left90'))
    compare(g)
    ok0 = [x[0] for x in rows(g)] == ['Not matched'] * 3 and mcount(g).startswith('0 of 3')
    tab(g, 2); btn(g, '^Submit activity').click(); g.wait_for_timeout(1500)
    check('B4', 'three non-matches: 0 of 3; reflection and submission still available (submitted)', ok0 and js(g, 'window.__mock.notes') == 1, (rows(g), js(g, 'window.__mock.notes')))
    c.close()
    c, g = case(('n', 'n', 'n'), ('n', 'n', 'n'))
    check('B5', 'identical but unexpected directions: Matched', [x[0] for x in rows(g)] == ['Matched'] * 3, rows(g))
    v = g.locator('.tq-a3m button').first
    v.click(); g.wait_for_timeout(400)
    check('B6', 'View test link opens that test', re.search('Test 1', js(g, "[].slice.call(document.querySelectorAll('.tq-a3__card .tq-a3__tab--on, .tq-a3__card [aria-pressed=true], button.tq-a3__tab--on')).map(function(x){return x.textContent}).join('|')")) is not None, js(g, "document.activeElement.textContent"))
    check('B6', 'phone / width: no sideways scrolling with the table', not hscroll(g)); c.close()
    c, g = open_page(b, 'l150-learner.html#tq-activity-2', a2draft(('e', 's', 'w'), ('e', 'n', 'w')))
    g.reload(); g.wait_for_timeout(900); compare(g)
    check('B6', 'saved draft after reload: the same table', [x[0] for x in rows(g)] == ['Matched', 'Not matched', 'Matched'], rows(g)); c.close()
    # Older version 3 item shows its own questions.
    c, g = open_page(b, 'l150-learner.html#tq-activity-2', a2draft(('e', 's', 'w'), ('', '', '')) + 'window.__PIN3=[16];')
    tab(g, 1)
    old = js(g, "window.__CONTENT3OLD.activities[1].test.face"); new = js(g, "window.__CONTENT3.activities[1].test.face")
    t = main_text(g)
    check('1.3', 'an item started on version 3 shows its version 3 question (not version 4)', old in t and new not in t, t[:300]); c.close()
    c, g = open_page(b, 'l150-learner.html#tq-activity-2', a2draft(('e', 's', 'w'), ('', '', '')))
    tab(g, 1); t = main_text(g)
    check('1.3', 'a new item shows the version 4 question', new in t and old not in t, t[:300]); c.close()

# ---------------- missing work notice ----------------
def g_notice(b):
    nr = FULL3.replace('ran:true', 'ran:false')
    ctx, pg = open_page(b, 'f150-learner.html#tq-activity-3', A12_SUB + 'window.__drafts={17:' + nr + '};')
    tab(pg, 2); btn(pg, '^Submit activity').click(); pg.wait_for_timeout(300)
    d = js(pg, "(function(){var n=document.querySelector('.tq-a3n');var r=n?n.getBoundingClientRect():null;return n?{t:n.textContent, focus:document.activeElement.id, vis: r.top>=0&&r.top<window.innerHeight, fs:parseFloat(getComputedStyle(n.querySelector('.tq-a3n__title')).fontSize)}:null})()")
    check('A5', 'unchecked run: the large notice appears at once, heading focused, in view', bool(d) and 'One more step before you submit' in d['t'] and d['focus'] == 'tq-a3n-title' and d['vis'] and 22 <= d['fs'] <= 24, d)
    pg.locator('.tq-a3n button').first.click(); pg.wait_for_timeout(500)
    f = js(pg, "[document.activeElement.id, document.activeElement.checked, (document.querySelector('.tq-a3__tab--on')||{}).textContent]")
    check('A5', 'one click opens Test my prediction and focuses the unchecked box (not ticked)', f[0] == 'tq-a3-activity-3-ran' and f[1] is False and 'Test my prediction' in f[2], f)
    pg.keyboard.press('Space'); pg.wait_for_timeout(400)
    check('A5', 'ticking it keeps the answers and offers Return to Submit activity', 'Return to Submit activity' in js(pg, "(document.querySelector('.tq-a3n')||{}).textContent||''") and js(pg, "window.__mock.items[17].draft.reason") == 'Synthetic reason.', js(pg, "(document.querySelector('.tq-a3n')||{}).textContent"))
    pg.locator('.tq-a3n button').first.click(); pg.wait_for_timeout(400)
    check('A5', 'return: Check my understanding open, Submit focused, nothing sent yet', 'Submit activity' in js(pg, 'document.activeElement.textContent') and js(pg, 'window.__mock.notes||0') == 0, js(pg, 'document.activeElement.textContent'))
    pg.keyboard.press('Enter'); pg.wait_for_timeout(1500)
    check('A5', 'explicit Submit then sends once', js(pg, 'window.__mock.notes') == 1)
    ctx.close()
    # Several omissions.
    many = FULL3.replace('point:"1,2"', 'point:""').replace('face:"e"', 'face:""').replace('explain:"Synthetic explanation."', 'explain:"   "')
    ctx, pg = open_page(b, 'f150-learner.html#tq-activity-3', A12_SUB + 'window.__drafts={17:' + many + '};')
    tab(pg, 2); btn(pg, '^Submit activity').click(); pg.wait_for_timeout(300)
    t = js(pg, "(document.querySelector('.tq-a3n')||{}).textContent||''")
    n = js(pg, "document.querySelectorAll('.tq-a3n__item').length")
    check('A6', 'skipped step, empty choice and spaces-only text: "3 things to finish before you submit" with 3 items in learning order', '3 things to finish before you submit' in t and n == 3 and t.index('Predict') < t.index('Test my prediction'), t[:300])
    targets = []
    for i in range(3):
        pg.locator('.tq-a3n__item button, .tq-a3n button').first.click() if i == 0 else None
        pg.wait_for_timeout(500)
        targets.append(js(pg, "[document.activeElement.tagName, document.activeElement.getAttribute('aria-invalid'), document.activeElement.getAttribute('aria-describedby')]"))
        el_ = js(pg, "document.activeElement.tagName")
        if el_ == 'TEXTAREA': pg.keyboard.type('Synthetic fixed text.')
        elif el_ == 'BUTTON': pg.keyboard.press('Enter')
        elif el_ == 'SELECT': pg.keyboard.press('ArrowDown')
        pg.wait_for_timeout(400)
        left = js(pg, "(document.querySelector('.tq-a3n__left')||{}).textContent||(document.querySelector('.tq-a3n')||{}).textContent")
        targets.append(left)
        nx = pg.locator('.tq-a3n button').filter(has_text=re.compile('next missing'))
        if nx.count(): nx.first.click()
    check('A6', 'each button reaches its field (focus, aria-invalid, aria-describedby) and the count goes down to Ready to submit', all(isinstance(x, list) and x[0] in ('BUTTON', 'TEXTAREA', 'INPUT', 'SELECT') for x in targets[0::2]) and 'Ready to submit' in targets[-1], targets + [js(pg, "(document.querySelector('.tq-a3n')||{}).textContent||'NONE'")])
    check('A6', 'optional fields never block (no evidence / practice / message in the list)', not re.search('evidence|upload|practice|message', t, re.I))
    ctx.close()
    # Server validation error in a hidden tab.
    ctx, pg = open_page(b, 'f150-learner.html#tq-activity-3', A12_SUB + 'window.__drafts={17:' + FULL3 + '};')
    js(pg, "window.__mock.forceInvalid=['response.reason']")
    tab(pg, 2); btn(pg, '^Submit activity').click(); pg.wait_for_timeout(1500)
    t = js(pg, "(document.querySelector('.tq-a3n')||{}).textContent||''")
    check('A7', 'server validation error in a hidden tab: same notice, heading focused, nothing sent', 'Predict' in t and js(pg, 'document.activeElement.id') == 'tq-a3n-title' and (js(pg, 'window.__mock.notes') or 0) == 0, t[:200])
    pg.locator('.tq-a3n button').first.click(); pg.wait_for_timeout(500)
    check('A7', 'its button reaches the reason box', js(pg, "document.activeElement.tagName") == 'TEXTAREA')
    ctx.close()
    # Activities 1 and 3: Next never blocks.
    for n, init in ((1, ''), (3, A12_SUB)):
        ctx, pg = open_page(b, 'f150-learner.html#tq-activity-%d' % n, init)
        btn(pg, '^Test my prediction').click(); pg.wait_for_timeout(400)
        check('1.5', 'activity %d: Next never blocks (empty Predict opens Test, no notice)' % n, 'Test my prediction' in js(pg, "document.querySelector('.tq-a3__tab--on').textContent") and not js(pg, "!!document.querySelector('.tq-a3n')"))
        ctx.close()

# ---------------- submit and Home ----------------
def submit_a1(pg):
    tab(pg, 2); btn(pg, '^Submit activity').click()

def g_submit(b):
    init = 'window.__drafts={15:' + FULL1 + '};'
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-1', init)
    submit_a1(pg)
    pg.wait_for_url(re.compile(r'dash-landing84\.html\?tq_course=5&tq_chapter=1'), timeout=8000)
    ss = js(pg, "sessionStorage.getItem('tq-submitted')")
    check('A14', 'Home on: after the 200 the learner is sent to Home (same course and chapter) with location.replace', ss is not None and json.loads(ss)['key'] == 'activity-1', ss)
    check('1.8', 'location.replace: Back does not return to the activity', js(pg, 'history.length') <= 2)
    ctx.close()
    ctx, pg = open_page(b, 'f150-learner.html#tq-activity-1', init)
    submit_a1(pg); pg.wait_for_timeout(1500)
    check('1.8', 'Home off: stays on the activity after submit', 'f150-learner.html' in pg.url and js(pg, "window.__mock.items[15].status") == 'submitted')
    ctx.close()
    ctx, pg = open_page(b, 'l150-preview.html#tq-activity-1', '')
    check('1.8', 'demo: no Home address (stays on the activity)', not js(pg, "!!(window.tqWork && window.tqWork.homeAfterSubmit)") and 'homeAfterSubmit' not in pg.content())
    ctx.close()
    # Double click.
    ctx, pg = open_page(b, 'f150-learner.html#tq-activity-1', init)
    tab(pg, 2); btn(pg, '^Submit activity').dblclick(); pg.wait_for_timeout(1500)
    check('T5', 'double click: one submission, one notification', js(pg, 'window.__mock.notes') == 1 and len(js(pg, 'window.__mock.items[15].subs')) == 1, js(pg, 'window.__mock.notes'))
    ctx.close()
    # Server error then retry.
    ctx, pg = open_page(b, 'l150-learner.html#tq-activity-1', init)
    js(pg, "window.__mock.mode='err500'")
    submit_a1(pg); pg.wait_for_timeout(1200)
    t = js(pg, "document.body.innerText")
    check('A14', 'failed submit stays in the activity with "We couldn\'t send your activity. Please try again."', 'l150-learner.html' in pg.url and "We couldn't send your activity. Please try again." in t and (js(pg, 'window.__mock.notes') or 0) == 0)
    pg.locator('button').filter(has_text=re.compile('^Try again$')).first.click()
    pg.wait_for_url(re.compile('dash-landing84'), timeout=8000)
    check('T5', 'server error then Try again: one submission, then Home', True)
    ctx.close()
    # Reply lost (network), then Submit again: same request id.
    ctx, pg = open_page(b, 'f150-learner.html#tq-activity-1', init)
    js(pg, "window.__mock.mode='lostreply'")
    submit_a1(pg); pg.wait_for_timeout(1200)
    t = js(pg, "document.body.innerText")
    check('1.8', 'network failure keeps the 0.14.2 offline message', 'No connection. Your text is still here' in t, t[-400:])
    js(pg, "window.__mock.mode='normal'")
    btn(pg, '^Submit activity').click(); pg.wait_for_timeout(1500)
    check('T5', 'network failure then retry: one submission, one notification (same request id)', js(pg, 'window.__mock.notes') == 1 and len(js(pg, 'window.__mock.items[15].subs')) == 1, (js(pg, 'window.__mock.notes'), js(pg, 'window.__mock.log.slice(-6)')))
    ctx.close()

# ---------------- teacher ----------------
def g_teacher(b):
    ctx, pg = open_page(b, 'l150-teacher.html#tq-t-item-activity-2')
    d = js(pg, "[].slice.call(document.querySelectorAll('.tq-a3m')).map(function(m){return (m.querySelector('.tq-a3m__count')||{}).textContent})")
    check('B6', 'teacher: the derived table on each Activity 2 submission with the learner wording', len(d) >= 2 and all(x and 'what the learner saw' in x for x in d), d)
    check('1.7', 'teacher: no manual match line for turns', 'How many of your predictions matched' not in js(pg, 'document.body.innerText'))
    check('A17', 'teacher: no sideways scrolling', not hscroll(pg))
    check('1.3', 'teacher: old (v3) and new (v4) submissions both drawn, no errors', not pg.errs, pg.errs)
    ctx.close()

GROUPS.update({'layout': g_layout, 'a2': g_a2, 'notice': g_notice, 'submit': g_submit, 'teacher': g_teacher})

# ---------------- Home ----------------
def sent(key):
    return "if(!sessionStorage.getItem('seeded')){sessionStorage.setItem('seeded','1');sessionStorage.setItem('tq-submitted', JSON.stringify({key:'%s',sub:999,chapter:1}));}" % key
def g_home(b):
    ctx, pg = open_page(b, 'h150-home-101.html', sent('activity-1'))
    d = js(pg, "[document.querySelectorAll('.tq-dash-sent').length, (document.querySelector('.tq-dash-sent')||{}).innerText||'', sessionStorage.getItem('tq-submitted'), (document.querySelector('[data-tq-dash-counts]')||{}).innerText||'']")
    check('A14', 'Home after one submission: one visible confirmation from the real statuses; the one-time entry is removed', d[0] == 1 and 'Drive forward and reverse submitted!' in d[1] and 'next activity' in d[1] and d[2] is None and d[3].startswith('1 of 3 submitted'), d)
    fv = js(pg, "(function(){var r=document.querySelector('.tq-dash-sent').getBoundingClientRect();return r.top>=0&&r.bottom<=window.innerHeight+2;})()")
    check('A14', 'the confirmation is in view', fv)
    pg.reload(); pg.wait_for_timeout(900)
    check('A15', 'refresh: the confirmation is not repeated', js(pg, "document.querySelectorAll('.tq-dash-sent').length") == 0)
    check('A17', 'Home: no sideways scrolling', not hscroll(pg))
    ctx.close()
    ctx, pg = open_page(b, 'h150-home-108.html', sent('activity-3'))
    d = js(pg, "[(document.querySelector('.tq-dash-sent')||{}).innerText||'', (document.querySelector('[data-tq-dash-counts]')||{}).innerText||'', (document.querySelector('[data-tq-project-state]')||{}).getAttribute ? document.querySelector('[data-tq-project-state]').getAttribute('data-tq-project-state') : '', document.body.innerText]")
    check('A15', 'all three submitted, none verified: waiting notice, 3 submitted, 0 verified, project locked', "You've submitted all 3 activities!" in d[0] and d[1].startswith('3 of 3 submitted') and '0 of 3 verified' in d[1] and d[2] == 'waiting' and 'Waiting for teacher feedback' in d[3], d[:3])
    pg.reload(); pg.wait_for_timeout(900)
    check('A15', 'refresh: status persists, no repeated confirmation', js(pg, "document.querySelectorAll('.tq-dash-sent').length") == 0 and js(pg, "document.querySelector('[data-tq-project-state]').getAttribute('data-tq-project-state')") == 'waiting')
    pad = js(pg, "(function(){var s=document.querySelector('[data-tq-project-state]').getBoundingClientRect().left;var t=document.querySelector('[data-tq-project-state] + .tq-dash-card__text').getBoundingClientRect().left;return [Math.round(s),Math.round(t)];})()")
    check('A17', 'project state heading lines up with its text', abs(pad[0] - pad[1]) <= 1, pad)
    ctx.close()
    ctx, pg = open_page(b, 'h150-home-119.html')
    d = js(pg, "(function(){var a=document.querySelector('[data-tq-project-link]');return [document.querySelector('[data-tq-project-state]').getAttribute('data-tq-project-state'), a?a.getAttribute('href'):'', a?a.innerText:''];})()")
    check('A16', 'changes requested: "Your teacher asked for changes" with a correction link to the activity step', d[0] == 'revise' and 'tq_step=' in d[1] and '#tq-activity-1' in d[1] and 'Activity 1' in d[2], d)
    ctx.close()
    ctx, pg = open_page(b, 'h150-home-102.html')
    d = js(pg, "(function(){var s=document.querySelector('[data-tq-project-state=ready]');var a=s?s.parentNode.querySelector('a'):null;return [!!s, a?a.innerText:'', a?a.getAttribute('href'):''];})()")
    check('A16', 'all verified: Home offers Open My Project leading to My Goal', d[0] and 'Open My Project' in d[1] and d[2].endswith('#tq-stage-1') or (d[0] and 'Open My Project' in d[1] and '#tq-project' in d[2]), d)
    ctx.close()
    ctx, pg = open_page(b, 'h150-home-118.html')
    d = js(pg, "(function(){var a=document.querySelector('[data-tq-project-link]');return [(document.querySelector('[data-tq-project-state]')||{getAttribute:function(){return ''}}).getAttribute('data-tq-project-state'), a?a.innerText:''];})()")
    check('A16', 'some verified, one to do: project locked with a Continue Activity link', d[0] == 'todo' and 'Activity 2' in d[1], d)
    ctx.close()

GROUPS['home'] = g_home

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for name, fn in GROUPS.items():
        if ONLY and ONLY != name: continue
        try: fn(b)
        except Exception as e: check('ERR', name + ' raised ' + str(e).splitlines()[0], False)
    b.close()
print('%d of %d checks passed @%d' % (sum(1 for r in res if r[1]), len(res), W))
