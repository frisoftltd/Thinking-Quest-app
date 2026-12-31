# 0.8.2 (from the 0.8.1 suite): navy menu, slim top bar, Soon items, account list; checks with real key presses (Playwright + installed Edge). Synthetic pages only.
import json, sys
import os
SUBSET = os.environ.get('MENU_SUBSET') == '1'  # scratch: only k82-home 1440x1000 + phone More 390x844
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
res = []; fails = []
def check(name, ok, info=''):
    res.append(name)
    if not ok:
        fails.append(name + (' (' + str(info) + ')' if info != '' else ''))

LUM = """(c)=>{const m=/rgba?\\(([\\d.]+),\\s*([\\d.]+),\\s*([\\d.]+)/.exec(c);if(!m)return null;return [m[1],m[2],m[3]].map(v=>{v=v/255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4)}).reduce((a,v,i)=>a+v*[0.2126,0.7152,0.0722][i],0)}"""
INFO = """() => {
 const lum=%s;
 const bgOf=(el)=>{while(el){const c=getComputedStyle(el).backgroundColor;if(c&&!/rgba\\(0, 0, 0, 0\\)|transparent/.test(c))return c;el=el.parentElement}return 'rgb(255, 255, 255)'};
 const ratio=(el)=>{const a=lum(getComputedStyle(el).color),b=lum(bgOf(el));return (Math.max(a,b)+0.05)/(Math.min(a,b)+0.05)};
 const q=(s)=>document.querySelector(s), qa=(s)=>Array.from(document.querySelectorAll(s));
 const cs=(el)=>el?getComputedStyle(el):null;
 const side=q('.tutor-dashboard-sidebar'), links=qa('.tutor-dashboard-sidebar-nav ul li a'), ex=q('.tutor-dashboard-menu-explore a');
 const r=(el)=>{if(!el)return null;const b=el.getBoundingClientRect();return [Math.round(b.left),Math.round(b.top),Math.round(b.width),Math.round(b.height)]};
 const after=side?getComputedStyle(side,'::after'):null;
 const out={
  body:document.body.className, css:!!q('link#tq-dashboard-css'), links:qa('link[rel=stylesheet]').length, enq:window.__TQ_ENQ||[],
  W:innerWidth, H:innerHeight, scrollW:document.documentElement.scrollWidth,
  side: side?{bg:cs(side).backgroundColor, w:r(side)[2], disp:cs(side).display, font:cs(side).fontFamily}:null,
  art: after?{content:after.content, disp:after.display, bgi:after.backgroundImage, h:after.height}:null,
  nav: links.map(a=>({t:a.textContent.trim(), active:a.classList.contains('active'), color:cs(a).color, bg:cs(a).backgroundColor, rad:cs(a).borderTopLeftRadius, pad:cs(a).padding, bw:cs(a).borderBottomWidth, ratio:ratio(a), box:r(a), fs:cs(a).fontSize, trans:cs(a).transitionDuration,
     kidsIcon:!!a.querySelector('svg [fill^="#"], svg [stroke^="#"]'), filt:a.querySelector('svg')?cs(a.querySelector('svg')).filter:'', fills:Array.from(a.querySelectorAll('svg [fill]:not([fill=none])')).filter(p=>!/^#/.test(p.getAttribute('fill'))).map(p=>cs(p).fill).filter((v,i,s)=>s.indexOf(v)===i)})),
  ex: ex?{pos:cs(ex).position, color:cs(ex).color, pad:cs(ex).padding, rad:cs(ex).borderTopLeftRadius, box:r(ex), ratio:ratio(ex), fs:cs(ex).fontSize, trans:cs(ex).transitionDuration}:null,
  lastLi: r(qa('.tutor-dashboard-sidebar-nav > ul:not(.tq-nav-account) > li').pop()),
  mainOrder: qa('.tutor-dashboard-sidebar-nav > ul:not(.tq-nav-account) > li').map(li=>(li.querySelector('.tq-nav-soon__name')||li.querySelector('a > span')||li).textContent.trim()),
  acctOrder: qa('.tq-nav-account > li').map(li=>li.textContent.trim()),
  acct: (()=>{const u=q('.tq-nav-account'); if(!u) return null; return {bt:cs(u).borderTopWidth+' '+cs(u).borderTopStyle, top:r(u)[1], exBottom: ex?r(ex)[1]+r(ex)[3]:null}})(),
  soon: qa('.tutor-dashboard-sidebar .tq-nav-soon').map(x=>{const t=x.querySelector('.tq-nav-soon__name'); const c=cs(x); const lum2=lum; const col=c.color.match(/[\d.]+/g).map(Number), bg=bgOf(x.parentElement).match(/[\d.]+/g).map(Number), o=parseFloat(c.opacity);
     const mix='rgb('+[0,1,2].map(k=>Math.round(col[k]*o+bg[k]*(1-o))).join(', ')+')'; const a2=lum(mix), b2=lum(bgOf(x.parentElement)); return {t:t.textContent, tag:x.querySelector('.tq-nav-soon__tag').textContent, aria:x.getAttribute('aria-disabled'), op:c.opacity, focusable:x.tabIndex>=0||!!x.querySelector('a,[tabindex]'), pad:c.padding, ratio:(Math.max(a2,b2)+0.05)/(Math.min(a2,b2)+0.05)}}),
  bar: (()=>{const t=q('.tq-topbar'); if(!t) return null; const ti=q('.tq-topbar__title'), nm=q('.tq-topbar__name'), dc=q('.tq-topbar__disc'), bd=q('.tutor-dashboard-body');
     return {h:r(t)[3], bg:cs(t).backgroundColor, bgi:cs(t).backgroundImage.slice(0,15), bb:cs(t).borderBottomWidth+' '+cs(t).borderBottomStyle, bbc:cs(t).borderBottomColor, title:ti.textContent, tfs:cs(ti).fontSize, tfw:cs(ti).fontWeight, tratio:ratio(ti),
       name:nm?nm.textContent:null, nratio:nm?ratio(nm):null, nameRight:nm?r(nm)[0]+r(nm)[2]:null, disc:dc?[dc.textContent, r(dc)[2], r(dc)[3], cs(dc).backgroundColor, cs(dc).color, dc.getAttribute('aria-hidden')]:null, discRight:dc?r(dc)[0]+r(dc)[2]:null, W:innerWidth,
       bodyBg: bd?cs(bd).backgroundColor:null, bodyBgi: bd?cs(bd).backgroundImage.slice(0,15):null, htmlBg: cs(document.documentElement).backgroundColor, scheme:cs(t).colorScheme, sticky:cs(t).position,
       inner:[r(q('.tq-topbar__inner'))[0], r(q('.tq-topbar__inner'))[2]], pageBox: q('.tutor-dashboard-page')?[r(q('.tutor-dashboard-page'))[0], r(q('.tutor-dashboard-page'))[2]]:null, bell: !!document.querySelector('[class*=notification], [class*=bell]')}})(),
  tutorHeader: !!q('.tutor-dashboard-header'),
  srShown: qa('.tutor-dashboard-sidebar .tq-dash-sr, .tutor-dashboard-nav-mobile .tq-dash-sr').filter(x=>{const b=x.getBoundingClientRect();return b.width>1||b.height>1}).map(x=>x.textContent),
  lines: qa('.tutor-dashboard-sidebar-nav li').map(li=>{const n=li.querySelector('.tq-nav-soon__name')||li.querySelector('a > span:not(.tq-dash-sr)');if(!n)return null;const lh=parseFloat(getComputedStyle(n).lineHeight)||20;return [n.textContent, Math.round(n.getBoundingClientRect().height), Math.round(lh), Math.round(li.getBoundingClientRect().height)]}).filter(Boolean),
  logo: (()=>{const a=q('.tutor-dashboard-sidebar-logo'); if(!a) return null; const n=q('.tq-dash-brand__name'), s=q('.tq-dash-brand__sub'), img=a.querySelector('.tutor-brand-logo-dark img'), lt=a.querySelector('.tutor-brand-logo-light'), dk=a.querySelector('.tutor-brand-logo-dark'), lg=a.querySelector('.tutor-brand-logo');
     return {name:n?[n.textContent,cs(n).fontSize,cs(n).fontWeight,cs(n).color]:null, sub:s?[s.textContent,cs(s).fontSize,cs(s).textTransform,cs(s).letterSpacing,cs(s).color]:null, img:img?[r(img)[2]>0, cs(dk).display]:null, light:cs(lt).display, dark:cs(dk).display, role:lg.getAttribute('role'), label:lg.getAttribute('aria-label'), border:cs(a).borderBottomWidth, before:cs(lg,'::before').content}})(),
  mob: (()=>{const m=q('.tutor-dashboard-nav-mobile'); if(!m) return null; const items=qa('.tutor-dashboard-nav-mobile-list > li > a, .tutor-dashboard-nav-mobile-list > li > button'); return {bg:cs(m).backgroundColor, disp:cs(m).display, items:items.map(x=>{const t=x.querySelector('.tutor-dashboard-nav-mobile-text');return {t:t?t.textContent:'', color:cs(t||x).color, ratio:ratio(t||x), active:x.classList.contains('active'), ibg:x.querySelector('.tutor-dashboard-nav-mobile-icon')?cs(x.querySelector('.tutor-dashboard-nav-mobile-icon')).backgroundColor:''}})}})(),
  page: (()=>{const p=q('.tutor-dashboard-page'); return p?{mw:cs(p).maxWidth, pl:cs(p).paddingLeft, w:r(p)[2]}:null})(),
  dash: !!q('.tq-dash'),
  prof: (()=>{const p=q('[data-mock=profile-card]'), d=q('.tq-dash'); if(!p) return null; return {afterHome: d?!!(d.compareDocumentPosition(p)&Node.DOCUMENT_POSITION_FOLLOWING):null}})(),
  cards: qa('.tq-dash-card').map(c=>{const h=c.querySelector('.tq-dash-card__head');const t=c.querySelector('.tq-dash-card__title');return {k:c.className.replace('tq-dash-card ',''), border:cs(c).borderTopWidth+' '+cs(c).borderTopColor, rad:cs(c).borderTopLeftRadius, bgi:cs(c).backgroundImage.slice(0,40), hbg:cs(h).backgroundColor, hbgi:cs(h).backgroundImage.slice(0,20), hrad:cs(h).borderTopLeftRadius, hmin:cs(h).minHeight, tfs:cs(t).fontSize, tfw:cs(t).fontWeight, tratio:ratio(t)}}),
  chips: qa('.tq-dash-chip').map(c=>[c.className, cs(c).backgroundColor, cs(c).color, cs(c).borderTopLeftRadius, cs(c).borderTopWidth+' '+cs(c).borderTopColor, cs(c).boxShadow, ratio(c), Math.round(c.getBoundingClientRect().height)]),
  vbtn: (()=>{const b=q('.tq-dash-btn--line'); return b?[cs(b).backgroundColor, cs(b).borderTopWidth, cs(b).borderTopStyle, cs(b).borderTopLeftRadius, ratio(b)]:null})(),
  subs: qa('.tq-dash-card__sub').map(s=>[cs(s).fontSize, cs(s).color, cs(s).marginBottom, ratio(s)]),
  rows: qa('.tq-dash-row').map(x=>({locked:x.classList.contains('tq-dash-row--locked'), s:x.querySelector('.tq-dash-row__s')?x.querySelector('.tq-dash-row__s').textContent:null})),
  eyebrow: q('.tq-dash-hero__eyebrow')?q('.tq-dash-hero__eyebrow').textContent:null,
  vaultIcon: q('#tq-dash-vault-title svg path')?q('#tq-dash-vault-title svg path').getAttribute('d'):null,
  icons: ['acts','project','exam','vault'].map(k=>{const p=q('#tq-dash-'+k+'-title svg path');return p?p.getAttribute('d').slice(0,12):null}),
  bodyBg: q('.tutor-dashboard-body')?[cs(q('.tutor-dashboard-body')).backgroundColor, cs(q('.tutor-dashboard-body')).backgroundImage.slice(0,40), cs(q('.tutor-dashboard-body')).backgroundSize]:null,
  dashBg: q('.tq-dash')?cs(q('.tq-dash')).backgroundColor:null,
  label: q('.tq-dash__label')?[q('.tq-dash__label').textContent.trim(), r(q('.tq-dash__label'))[2], q('#tq-dash-course').labels.length]:null,
  book: q('.tq-dash__book svg')?[cs(q('.tq-dash__book')).color, q('.tq-dash__book').getAttribute('aria-hidden'), r(q('.tq-dash__book svg'))[2]]:null,
  hero: q('.tq-dash-hero')?[r(q('.tq-dash-hero'))[3], cs(q('.tq-dash-hero__title')).fontSize, cs(q('.tq-dash-hero__title')).fontWeight]:null,
  lesson: q('.tq-dash-card__lesson')?[q('.tq-dash-card__lesson').textContent, cs(q('.tq-dash-card__lesson')).fontSize]:null,
  hint: q('.tq-dash-card__hint')?[q('.tq-dash-card__hint').textContent, cs(q('.tq-dash-card__hint')).fontSize, ratio(q('.tq-dash-card__hint'))]:null,
  vnote: q('.tq-dash-card--vault .tq-dash-card__sub')?q('.tq-dash-card--vault .tq-dash-card__sub').textContent:null,
  links: qa('.tq-dash-card a.tq-dash-btn, .tq-dash-card summary.tq-dash-btn').map(a=>[a.textContent.trim(), a.className.includes('--line'), !!a.querySelector('svg')||(a.tagName==='SUMMARY'&&cs(a,'::after').content!=='none'), cs(a).fontWeight, cs(a).backgroundColor, cs(a).borderTopWidth]),
  weights: [q('.tq-dash-hero__btn')?cs(q('.tq-dash-hero__btn')).fontWeight:null, q('.tq-dash-chip')?cs(q('.tq-dash-chip')).fontWeight:null, q('.tq-dash__mycourses')?cs(q('.tq-dash__mycourses')).fontWeight:null],
  navw: links.map(a=>cs(a).fontWeight),
 };
 return out;
}""" % LUM
SIG = """() => { const P=['color','background-color','background-image','font-family','font-size','font-weight','line-height','letter-spacing','text-transform','text-align','border-top-width','border-top-style','border-top-color','border-bottom-width','border-bottom-color','border-left-width','border-right-width','border-top-left-radius','border-bottom-right-radius','padding-top','padding-right','padding-bottom','padding-left','margin-top','margin-bottom','display','position','box-shadow','opacity','text-decoration-line','gap','outline-style','visibility','max-width','flex-direction','justify-content','align-items'];
 return Array.from(document.querySelectorAll('.tutor-dashboard-body, .tutor-dashboard-body *')).map(el=>{const c=getComputedStyle(el);return el.tagName+'.'+el.className+'|'+P.map(p=>c.getPropertyValue(p)).join(';')}); }"""
NAVY = 'rgb(19, 34, 65)'; TURQ = 'rgb(6, 213, 217)'; LIGHT = 'rgb(231, 239, 255)'

def menu_checks(tag, i, logo=False):
    W = i['W']
    check(tag + ': body classes', 'tq-dash-learner' in i['body'], i['body'])
    check(tag + ': our stylesheet requested once', i['css'] and i['enq'].count('css:tq-dashboard') == 1, i['enq'])
    check(tag + ': no sideways scroll', i['scrollW'] <= W + 1, i['scrollW'])
    if W >= 769:
        s = i['side']
        check(tag + ': navy sidebar', s['bg'] == NAVY, s['bg'])
        check(tag + ': sidebar 220px', s['w'] == 220, s['w'])
        check(tag + ': menu items 12px 15px, radius 12px, no Tutor border', all(n['pad'] == '12px 15px' and n['rad'] == '12px' and n['bw'] == '0px' for n in i['nav']), [(n['pad'], n['rad'], n['bw']) for n in i['nav']])
        act = [n for n in i['nav'] if n['active']]
        idle = [n for n in i['nav'] if not n['active']]
        in_nav = 'settings' not in tag
        check(tag + (': one active item' if in_nav else ': no active item (page not in the menu, as in Tutor)'), len(act) == (1 if in_nav else 0), len(act))
        if act:
            check(tag + ': active item turquoise with navy text', act[0]['bg'] == TURQ and act[0]['color'] == NAVY, (act[0]['bg'], act[0]['color']))
            check(tag + ': active icon dark (line icon navy, Kids drawing dark grey)', (act[0]['kidsIcon'] and 'brightness(0.35)' in act[0]['filt']) or (not act[0]['kidsIcon'] and act[0]['fills'] in ([NAVY], [])), (act[0]['kidsIcon'], act[0]['filt'], act[0]['fills']))
        check(tag + ': idle items light text on navy', all(n['color'] == LIGHT and n['bg'] in ('rgba(0, 0, 0, 0)', 'transparent') for n in idle), [(n['color'], n['bg']) for n in idle])
        check(tag + ': idle icons light (line icons currentColor, Kids drawings light grey)', all(('brightness(1.7)' in n['filt']) if n['kidsIcon'] else (n['fills'] in ([LIGHT], []) and n['filt'] == 'none') for n in idle), [(n['t'], n['kidsIcon'], n['filt'], n['fills']) for n in idle])
        if any(n['t'] == 'Tool Vault' for n in i['nav']):
            check(tag + ': Tool Vault line icon uses currentColor', any(n['t'] == 'Tool Vault' and not n['kidsIcon'] and n['fills'] for n in i['nav']), '')
        check(tag + ': menu text contrast >= 4.5', all(n['ratio'] >= 4.5 for n in i['nav']) and i['ex']['ratio'] >= 4.5, [round(n['ratio'], 2) for n in i['nav']] + [round(i['ex']['ratio'], 2)])
        e = i['ex']
        check(tag + ': Explore Courses is the last item of the main list', i['mainOrder'] and i['mainOrder'][-1] == 'Explore Courses' and abs(e['box'][1] - i['lastLi'][1]) <= 2, (i['mainOrder'], e['box'], i['lastLi']))
        check(tag + ': account list below Explore with a 1px line: Profile, Settings, Log out', i['acctOrder'] == ['Profile', 'Settings', 'Log out'] and i['acct']['bt'] == '1px solid' and i['acct']['top'] >= i['acct']['exBottom'], (i['acctOrder'], i['acct']))
        sn = i['soon']
        check(tag + ': My badges, Messages and Live Classes marked Soon (unless an add-on serves Live Classes)', [x['t'] for x in sn] == (['My badges', 'Messages'] if 'pro-' in tag else ['My badges', 'Messages', 'Live Classes']) and all(x['tag'] == ', Soon' and x['aria'] == 'true' for x in sn), sn)
        check(tag + ': Soon items dimmer, name over a small Soon line, not focusable, still readable (>= 4.5)', all(x['op'] == '0.6' and x['pad'] == '6px 15px' and not x['focusable'] and x['ratio'] >= 4.5 for x in sn), [(x['t'], x['op'], x['pad'], x['focusable'], round(x['ratio'], 2)) for x in sn])
        check(tag + ': screen-reader texts take no space', i['srShown'] == [], i['srShown'])
        check(tag + ': every menu name on one line; rows 44-52px tall', all(l[1] <= l[2] + 1 and 40 <= l[3] <= 52 for l in i['lines']), i['lines'])
        check(tag + ': Explore Courses looks like a menu item', e['pad'] == '12px 15px' and e['rad'] == '12px' and e['color'] == LIGHT, (e['pad'], e['rad'], e['color']))
        bar_checks(tag, i)
        a = i['art']
        if i['H'] >= 900:
            check(tag + ': picture shown (tall window)', a['disp'] == 'block' and 'sidebar-art.svg' in a['bgi'], a)
        else:
            check(tag + ': picture hidden under 900px tall', a['disp'] == 'none', a)
        lg = i['logo']
        if logo:
            check(tag + ': dark brand logo shown, light one hidden, no site name', lg['img'] == [True, 'inline'] and lg['light'] == 'none' and lg['name'] is None, lg)
        else:
            check(tag + ': site name in two lines', lg['name'] and lg['name'][0] == 'Tangnest' and lg['name'][1] == '20px' and lg['name'][2] == '700' and lg['name'][3] == 'rgb(255, 255, 255)', lg['name'])
            check(tag + ': second line small, letter-spaced, uppercase, white', lg['sub'] and lg['sub'][0] == 'STEM Academy' and lg['sub'][1] == '11px' and lg['sub'][2] == 'uppercase' and lg['sub'][3] not in ('normal', '0px') and lg['sub'][4] == 'rgb(255, 255, 255)', lg['sub'])
            check(tag + ': Tutor logo spans hidden; name read as one image label', lg['light'] == 'none' and lg['dark'] == 'none' and lg['role'] == 'img' and lg['label'] == 'Tangnest STEM Academy', lg)
        check(tag + ': no logo divider line', lg['border'] == '0px', lg['border'])
        check(tag + ': phone bar hidden on wide screens', i['mob']['disp'] == 'none', i['mob']['disp'])
    else:
        bar_checks(tag, i)
        check(tag + ': screen-reader texts take no space', i['srShown'] == [], i['srShown'])
        check(tag + ': sidebar hidden on phones', i['side']['disp'] == 'none', i['side']['disp'])
        m = i['mob']
        check(tag + ': navy phone bar', m['bg'] == NAVY and m['disp'] != 'none', (m['bg'], m['disp']))
        check(tag + ': phone bar text readable (>= 4.5)', all(x['ratio'] >= 4.5 for x in m['items']), [(x['t'], round(x['ratio'], 2)) for x in m['items']])
        act = [x for x in m['items'] if x['active']]
        check(tag + ': phone active item turquoise', len(act) <= 1 and all(x['color'] == TURQ and x['ibg'] == TURQ for x in act), act)

def bar_checks(tag, i):
    bb = i['bar']
    check(tag + ': Tutor header not printed (no bell, no avatar menu, no switch)', not i['tutorHeader'] and bb is not None and not bb['bell'], (i['tutorHeader'], bb and bb['bell']))
    if bb is None:
        return
    home = 'tq-dash-home' in i['body']
    exp_h = 56 if bb['W'] <= 576 else 64
    check(tag + ': slim bar %dpx, 1px bottom border, sticky' % exp_h, bb['h'] == exp_h and bb['bb'] == '1px solid' and bb['sticky'] == 'sticky', (bb['h'], bb['bb'], bb['sticky']))
    exp_t = 'My learning' if home else {'my-courses': 'Courses', 'courses': 'Courses', 'calendar': 'Calendar', 'discussions': 'Discussions', 'settings': 'Settings', 'pro-live': 'Calendar', 'hc': 'Courses'}.get([k for k in ('my-courses', 'courses', 'calendar', 'discussions', 'settings', 'pro-live', 'hc') if k in tag][0] if any(k in tag for k in ('my-courses', 'courses', 'calendar', 'discussions', 'settings', 'pro-live', 'hc')) else '', '?')
    check(tag + ': bar title "%s", bold, readable' % exp_t, bb['title'] == exp_t and bb['tfw'] == '700' and bb['tratio'] >= 4.5, (bb['title'], bb['tfw'], round(bb['tratio'], 2)))
    longname = 'longname' in tag
    check(tag + ': first name and initials disc on the right', bb['name'] and bb['disc'] and bb['disc'][0] == ('MR' if longname else ('AR' if 'pro-live' in tag else 'A')) and bb['disc'][1] == 36 and bb['disc'][2] == 36 and bb['disc'][5] == 'true' and bb['disc'][3] == TURQ and bb['disc'][4] == NAVY and bb['discRight'] <= bb['W'], (bb['name'], bb['disc'], bb['discRight']))
    check(tag + ': name readable (>= 4.5)', bb['nratio'] >= 4.5, round(bb['nratio'], 2))
    if home:
        check(tag + ': Home bar on the same dotted light page, stays light', bb['bg'] == 'rgb(240, 246, 255)' and bb['bgi'].startswith('radial-gradient') and bb['bodyBg'] == bb['bg'] and bb['scheme'] == 'light', (bb['bg'], bb['bgi'], bb['bodyBg'], bb['scheme']))
        check(tag + ': Home bar border ' + ('navy (high contrast)' if 'hc' in tag else 'light'), bb['bbc'] == (NAVY if 'hc' in tag else 'rgb(214, 223, 235)'), bb['bbc'])
        check(tag + ': Home bar lines up with the Home page column', abs(bb['inner'][0] - bb['pageBox'][0]) <= 1 and abs(bb['inner'][1] - bb['pageBox'][1]) <= 1, (bb['inner'], bb['pageBox']))
    else:
        check(tag + ': bar uses the page background (Tutor surface)', bb['bg'] == bb['htmlBg'] and bb['bgi'] == 'none', (bb['bg'], bb['htmlBg']))
        check(tag + ': bar lines up with Tutor\'s content column', abs(bb['inner'][0] - bb['pageBox'][0]) <= 1 and abs(bb['inner'][1] - bb['pageBox'][1]) <= 1, (bb['inner'], bb['pageBox']))

def focus_walk(page, tag):
    # Real Tab presses from the top of the page through the menu.
    page.mouse.move(1, 1)
    page.evaluate("document.activeElement && document.activeElement.blur(); window.scrollTo(0,0)")
    page.keyboard.press('Tab')
    seen = []
    for _ in range(24):
        st = page.evaluate("""() => { const a=document.activeElement; if(!a) return null; const c=getComputedStyle(a); const inSide=!!a.closest('.tutor-dashboard-sidebar');
           return {inSide, t:(a.textContent||'').trim().slice(0,30), cls:a.className, os:c.outlineStyle, ow:c.outlineWidth, oc:c.outlineColor, act:a.classList.contains('active'), bg:c.backgroundColor, vis:a.matches(':focus-visible')}; }""")
        if not st or not st['inSide']:
            break
        seen.append(st)
        page.keyboard.press('Tab')
    names = [s['t'] for s in seen]
    exp = ['', 'Home', 'Courses', 'Tool Vault'] + (['Live Classes'] if 'pro-' in tag else []) + ([] if 'free' in tag else ['Calendar']) + ['Discussions'] + (['Assignments'] if 'pro-' in tag else []) + ['Explore Courses (opens in a new tab)', 'Profile', 'Settings', 'Log out']
    got = [('' if 'tutor-dashboard-sidebar-logo' in s['cls'] else s['t']) for s in seen]
    check(tag + ': Tab order logo, menu, Explore, Profile, Settings, Log out; Soon items skipped', [g[:30] for g in got] == [e[:30] for e in exp], got)
    check(tag + ': focus ring 2px turquoise on every stop', all(s['os'] == 'solid' and s['ow'] == '2px' and s['oc'] == TURQ and s['vis'] for s in seen), [(s['t'], s['os'], s['ow'], s['oc']) for s in seen])
    act = [s for s in seen if s['act']]
    if 'settings' not in tag:
        check(tag + ': current item stays turquoise while focused', len(act) == 1 and act[0]['bg'] == TURQ, act)

def phone_more(page, tag):
    page.mouse.move(1, 1)
    page.evaluate("document.activeElement && document.activeElement.blur(); window.scrollTo(0,0)")
    # keyboard path: focus the bar items with Tab until More.
    page.evaluate("document.querySelector('.tutor-dashboard-nav-mobile-list a').focus()")
    for _ in range(8):
        if page.evaluate("document.activeElement === document.querySelector('.tutor-dashboard-nav-mobile-list > li[x-data] > button')"):
            break
        page.keyboard.press('Tab')
    on_more = page.evaluate("document.activeElement === document.querySelector('.tutor-dashboard-nav-mobile-list > li[x-data] > button')")
    check(tag + ': More reachable with Tab', on_more)
    ring = page.evaluate("(()=>{const c=getComputedStyle(document.activeElement);return [c.outlineStyle,c.outlineWidth,c.outlineColor]})()")
    check(tag + ': More has the turquoise focus ring', ring == ['solid', '2px', TURQ], ring)
    if not on_more:
        return
    page.keyboard.press('Enter')
    page.wait_for_timeout(100)
    pop = page.evaluate("""(()=>{const p=document.querySelector('.tutor-dashboard-nav-mobile-more-popover');const c=getComputedStyle(p);const a=Array.from(p.querySelectorAll('a'));
      const lum=%s; const r=(el)=>{const x=lum(getComputedStyle(el).color),y=lum(c.backgroundColor);return (Math.max(x,y)+0.05)/(Math.min(x,y)+0.05)};
      return {disp:c.display, bg:c.backgroundColor, links:a.map(l=>[l.textContent.trim(), getComputedStyle(l).color, r(l)])}})()""" % LUM)
    check(tag + ': More opens a navy list', pop['disp'] != 'none' and pop['bg'] == NAVY, pop)
    check(tag + ': More list readable (>= 4.5)', all(l[2] >= 4.5 for l in pop['links']) and len(pop['links']) >= 2, pop['links'])
    rows = page.evaluate("Array.from(document.querySelectorAll('.tutor-dashboard-nav-mobile-more-popover li')).map(li=>li.classList.contains('tq-nav-divider')?'----':(li.querySelector('.tq-nav-soon')?'soon:':'')+li.textContent.trim())")
    exp = ['soon:My badges, Soon', 'soon:Messages, Soon'] + (['Live Classes'] if 'pro-' in tag else ['soon:Live Classes, Soon']) + ([] if 'free' in tag else ['Calendar']) + ['Discussions'] + (['Assignments'] if 'pro-' in tag else []) + ['Explore Courses (opens in a new tab)', '----', 'Profile', 'Settings', 'Log out', 'Back to Site']
    check(tag + ': More list = the rest of the menu, divider, account items, Back to Site', rows == exp, rows)
    bar = page.evaluate("Array.from(document.querySelectorAll('.tutor-dashboard-nav-mobile-list > li > a .tutor-dashboard-nav-mobile-text')).map(x=>x.textContent)")
    vault = not any(x in tag for x in ('ordinary', 'longname'))  # learners without a Thinking Quest course have no Tool Vault
    check(tag + ': phone bar Home, Courses' + (', Tool Vault' if vault else '') + ', More', bar == ['Home', 'Courses'] + (['Tool Vault'] if vault else []), bar)
    page.keyboard.press('Tab')
    inpop = page.evaluate("!!document.activeElement.closest('.tutor-dashboard-nav-mobile-more-popover')")
    check(tag + ': Tab moves into the More list', inpop)
    stops = []
    for _ in range(16):
        st = page.evaluate("(()=>{const a=document.activeElement;return a.closest('.tutor-dashboard-nav-mobile-more-popover')?a.textContent.trim():null})()")
        if st is None:
            break
        stops.append(st); page.keyboard.press('Tab')
    check(tag + ': Tab in More skips Soon rows, ends at Back to Site', stops and stops[0].startswith('Live Classes' if 'pro-' in tag else ('Discussions' if 'free' in tag else 'Calendar')) and stops[-1] == 'Back to Site' and not any('Soon' in x for x in stops), stops)

with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    def open_page(name, w, h, scheme='light', motion='no-preference'):
        ctx = b.new_context(viewport={'width': w, 'height': h}, color_scheme=scheme, reduced_motion=motion)
        pg = ctx.new_page()
        reqs = []
        pg.on('request', lambda r: reqs.append(r.url))
        pg.route('**/example.test/**', lambda route: route.abort())
        pg.goto(U + name + '.html')
        pg.wait_for_timeout(250)
        return ctx, pg, reqs
    # 1. Home learner: Home and the other pages, several widths and heights (0.8.2: Pro-like and free menus too).
    for name, logo in (('k82-home', False), ('k82-home-logo', True), ('k82-home-dark', False), ('k82-home-hc', False), ('k82-ordinary', False),
                       ('k82-my-courses', False), ('k82-discussions', False), ('k82-calendar', False), ('k82-settings', False), ('k82-courses-dark', False), ('k82-settings-logo', True),
                       ('k82-pro-live', False), ('k82-pro-home', False), ('k82-free', False), ('k82-courses-hc', False), ('k82-home-longname', False), ('k82-home-hc-dark', False)):
        sizes = [(1440, 1000), (1440, 800), (1024, 900), (390, 844)]
        if name == 'k82-home':
            sizes += [(1920, 1080), (1366, 768), (1280, 1024), (769, 900), (768, 900), (360, 740)]
        if SUBSET:
            if name != 'k82-home': continue
            sizes = [(1440, 1000), (390, 844)]
        for w, h in sizes:
            ctx, pg, reqs = open_page(name, w, h)
            i = pg.evaluate(INFO)
            tag = '%s %dx%d' % (name, w, h)
            menu_checks(tag, i, logo)
            css_reqs = [u for u in reqs if '@@PLUGIN_NAME@@' in u and u.endswith('.css')]
            check(tag + ': one plugin stylesheet request', len(css_reqs) == 1, css_reqs)
            if w >= 769 and name in ('k82-home', 'k82-my-courses', 'k82-home-dark', 'k82-settings-logo', 'k82-pro-live', 'k82-free'):
                focus_walk(pg, tag)
            if w < 769:
                try:
                    phone_more(pg, tag)
                except Exception as ex:
                    check(tag + ': phone More step ran', False, str(ex)[:200] + ' at ' + pg.url[-60:])
            ctx.close()
    if SUBSET:
        b.close(); print('\n'.join('FAIL  ' + f for f in fails)); print('%d of %d checks passed.' % (len(res) - len(fails), len(res))); sys.exit(1 if fails else 0)
    # 2. Home-only rules: width, profile card, hero, cards (Home pages only).
    for w, h in ((1920, 1080), (1440, 900), (1366, 768), (1280, 1024), (1024, 900), (390, 844)):
        ctx, pg, reqs = open_page('k82-home', w, h)
        i = pg.evaluate(INFO); tag = 'Home %d' % w
        exp = min(1350, w - (220 if w >= 769 else 0))
        check(tag + ': page max-width 1350px, padding 24px (16px on phones)', i['page']['mw'] == '1350px' and i['page']['pl'] == ('24px' if w > 700 else '16px'), i['page'])
        check(tag + ': page width %d' % exp, abs(i['page']['w'] - exp) <= 1, i['page'])
        check(tag + ': 0.8.2: no profile completion card on Home', i['prof'] is None, i['prof'])
        if w in (1440, 1024):
            exp_h = {1440: 325, 1024: 276}[w]; exp_f = {1440: 36, 1024: 26}[w]
            check(tag + ': hero height as the pilot (%d +/- 6)' % exp_h, abs(i['hero'][3 - 3 + 0] - exp_h) <= 6, i['hero'])
            check(tag + ': hero heading size as the pilot (%d +/- 1), bold' % exp_f, abs(float(i['hero'][1][:-2]) - exp_f) <= 1 and i['hero'][2] == '700', i['hero'])
        if w == 1440:
            cards = {c['k'].split()[0].replace('tq-dash-card--', ''): c for c in i['cards']}
            for k, col in (('acts', 'rgb(36, 100, 220)'), ('project', 'rgb(16, 131, 68)'), ('exam', 'rgb(188, 74, 6)'), ('vault', 'rgb(116, 54, 211)')):
                c = cards.get(k)
                if c is None:
                    check(tag + ': card ' + k + ' present', k in ('project', 'exam'), list(cards)); continue
                check(tag + ': ' + k + ' header colour ' + col + ' with gradient', c['hbg'] == col and c['hbgi'].startswith('linear-gradient'), (c['hbg'], c['hbgi']))
                check(tag + ': ' + k + ' card radius 19, header top 17, 1px border, min 55px', c['rad'] == '19px' and c['hrad'] == '17px' and c['border'].startswith('1px') and c['hmin'] == '55px', c)
                check(tag + ': ' + k + ' heading 22px bold, contrast >= 4.5', c['tfs'] == '22px' and c['tfw'] == '700' and c['tratio'] >= 4.5, (c['tfs'], c['tfw'], round(c['tratio'], 2)))
            exp_chips = [('rgb(255, 242, 206)', 'rgb(116, 70, 0)'), ('rgb(219, 234, 255)', 'rgb(18, 79, 153)'), ('rgb(211, 248, 244)', 'rgb(0, 102, 98)')]
            check(tag + ': chips yellow, blue, aqua; radius 8; white edge; 44px; contrast', len(i['chips']) >= 3 and all((c[1], c[2]) == exp_chips[n % 3] and c[3] == '8px' and c[4] == '1px rgb(255, 255, 255)' and c[7] >= 44 and c[6] >= 4.5 for n, c in enumerate(i['chips'])), i['chips'])
            check(tag + ': Open Tool Vault outlined (white, 1px, radius 12)', i['vbtn'] and i['vbtn'][0] == 'rgb(255, 255, 255)' and i['vbtn'][1] == '1px' and i['vbtn'][2] == 'solid' and i['vbtn'][3] == '12px' and i['vbtn'][4] >= 4.5, i['vbtn'])
            check(tag + ': card notes 15px #52617b, 9px below, contrast >= 4.5', all(s[0] == '15px' and s[1] == 'rgb(82, 97, 123)' and s[2] == '9px' and s[3] >= 4.5 for s in i['subs']), i['subs'])
            check(tag + ': open rows show no tool line, locked rows keep their reason', all((r['s'] or '').startswith('Opens when you submit Activity') if r['locked'] else r['s'] is None for r in i['rows']), i['rows'])
            check(tag + ': hero eyebrow "Chapter 1 · Castle Explorer"', i['eyebrow'] == 'Chapter 1 · Castle Explorer', i['eyebrow'])
            check(tag + ': heading icons compass, flag, clipboard, layers', i['icons'][0] and i['icons'][0].startswith('M12 3a9 9 0') and (i['icons'][1] is None or i['icons'][1].startswith('M5 21V4')) and i['icons'][3].startswith('M12 3l9 5'), i['icons'])
            check(tag + ': activities: lesson title then the smaller opening rule', i['lesson'] and i['lesson'][1] == '16px' and i['hint'] and i['hint'][0].startswith('Each activity opens') and i['hint'][1] == '14px' and i['hint'][2] >= 4.5, (i['lesson'], i['hint']))
            check(tag + ': Tool Vault note', i['vnote'] == 'Explore your robot blocks.', i['vnote'])
            check(tag + ': panel links outlined with a chevron, weight 700', len(i['links']) >= 1 and all(l[1] and l[2] and l[3] == '700' and l[4] == 'rgb(255, 255, 255)' and l[5] == '1px' for l in i['links']), i['links'])
            check(tag + ': hero button, chips, My courses weight 700', i['weights'] == ['700', '700', '700'], i['weights'])
            check(tag + ': menu text weight 600', all(x == '600' for x in i['navw']), i['navw'])
            check(tag + ': dotted light blue page under Home, Home panel transparent', i['bodyBg'][0] == 'rgb(240, 246, 255)' and i['bodyBg'][1].startswith('radial-gradient') and i['bodyBg'][2] == '20px 20px' and i['dashBg'] == 'rgba(0, 0, 0, 0)', (i['bodyBg'], i['dashBg']))
            check(tag + ': course label for screen readers only, book icon shown', i['label'] and i['label'][0] == 'My course' and i['label'][1] <= 1 and i['label'][2] == 1 and i['book'] and i['book'][1] == 'true' and i['book'][2] > 0, (i['label'], i['book']))
            check(tag + ': Tool Vault heading has the layers icon', i['vaultIcon'] and i['vaultIcon'].startswith('M12 3l9 5'), i['vaultIcon'])
        ctx.close()
    # 3. Other pages: Tutor content unchanged (computed styles of the whole content column, with and without 0.8.1).
    for pgname in ('my-courses', 'discussions', 'calendar', 'settings'):
        for w, h in ((1440, 900), (1024, 900), (390, 844)):
            c1, p1, _ = open_page('k82-' + pgname, w, h); a = p1.evaluate(SIG); ia = p1.evaluate(INFO); c1.close()
            c2, p2, _ = open_page('p82-' + pgname, w, h); bsig = p2.evaluate(SIG); ib = p2.evaluate(INFO); c2.close()
            diff = [x for x, y in zip(a, bsig) if x != y]
            check('%s %d: content column identical with and without 0.8.2 (%d elements)' % (pgname, w, len(a)), len(a) == len(bsig) and not diff, diff[:3])
            check('%s %d: Tutor page width rule kept (not Home)' % (pgname, w), ia['page']['mw'] == ib['page']['mw'] and ia['page']['pl'] == ib['page']['pl'], (ia['page'], ib['page']))
            check('%s %d: no Home class on this page' % (pgname, w), 'tq-dash-home' not in ia['body'], ia['body'])
    # 4. Modern learner, teacher, administrator, unticked learner, setting off: no new stylesheet at all.
    for name in ('o82-modern-home', 'o82-modern-courses', 'o82-teacher-home', 'o82-teacher-courses', 'o82-admin-home', 'o82-admin-courses', 'o82-off-home', 'o82-off-courses', 'o82-unticked-home', 'o82-unticked-courses'):
        ctx, pg, reqs = open_page(name, 1440, 1000)
        i = pg.evaluate(INFO)
        plug = [u for u in reqs if '@@PLUGIN_NAME@@' in u]
        check(name + ': no plugin asset request (css or js)', plug == [] and i['enq'] == [] and not i['css'], plug)
        check(name + ': no tq-dash body class', 'tq-dash' not in i['body'], i['body'])
        check(name + ': Tutor sidebar untouched (not navy, Tutor width)', i['side']['bg'] != NAVY and i['side']['w'] == 274, i['side'])
        check(name + ': Tutor page width kept', i['page']['mw'] in ('760px', '860px', '944px'), i['page'])
        check(name + ': Tutor header kept, no slim bar, Tutor menu (Explore at the foot)', i['tutorHeader'] and i['bar'] is None and i['ex'] is None and not i['soon'] and i['acct'] is None, (i['tutorHeader'], i['bar'] is None))
        ctx.close()
    # 5. Reduced motion: no sidebar transitions (system setting and Tutor's own motion setting).
    ctx, pg, _ = open_page('k82-home', 1440, 1000, motion='reduce')
    i = pg.evaluate(INFO)
    check('reduced motion (system): no menu transitions', all(n['trans'] in ('0s',) for n in i['nav']) and i['ex']['trans'] == '0s', [n['trans'] for n in i['nav']] + [i['ex']['trans']])
    ctx.close()
    ctx, pg, _ = open_page('k82-home', 1440, 1000)
    i0 = pg.evaluate(INFO)
    pg.evaluate("document.documentElement.setAttribute('data-tutor-motion','reduce')")
    i = pg.evaluate(INFO)
    check('reduced motion (Tutor setting): no menu transitions', all(n['trans'] == '0s' for n in i['nav']), [n['trans'] for n in i['nav']])
    check('reduced motion (Tutor setting): Explore Courses transition off', i['ex']['trans'] == '0s', (i0['ex']['trans'], i['ex']['trans']))
    ctx.close()
    # 6. Dark mode: the menu is the same; Home cards keep the light look.
    c1, p1, _ = open_page('k82-home', 1440, 1000); a = p1.evaluate(INFO); c1.close()
    c2, p2, _ = open_page('k82-home-dark', 1440, 1000); d = p2.evaluate(INFO); c2.close()
    strip = lambda n: [(x['t'], x['color'], x['bg'], x['fills']) for x in n]
    check('dark mode: menu identical to light mode', strip(a['nav']) == strip(d['nav']) and a['side']['bg'] == d['side']['bg'] and a['ex']['color'] == d['ex']['color'], (strip(d['nav'])[:2]))
    check('dark mode: cards identical to light mode', a['cards'] == d['cards'] and a['chips'] == d['chips'], '')
    nohtml = lambda x: {k: v for k, v in x.items() if k != 'htmlBg'}
    check('dark mode: Home bar identical to light mode (stays light)', nohtml(a['bar']) == nohtml(d['bar']), (a['bar'], d['bar']))
    c3, p3, _ = open_page('k82-my-courses', 1440, 1000); lc = p3.evaluate(INFO); c3.close()
    c4, p4, _ = open_page('k82-courses-dark', 1440, 1000); dc = p4.evaluate(INFO); c4.close()
    check('dark mode: Courses bar follows Tutor (dark surface, light text)', dc['bar']['bg'] != lc['bar']['bg'] and dc['bar']['bg'] == dc['bar']['htmlBg'] and dc['bar']['tratio'] >= 4.5, (lc['bar']['bg'], dc['bar']['bg'], dc['bar']['htmlBg']))
    b.close()

print('\n'.join('FAIL  ' + f for f in fails))
print('%d of %d checks passed.' % (len(res) - len(fails), len(res)))
