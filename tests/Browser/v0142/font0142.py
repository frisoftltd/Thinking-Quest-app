# 0.14.2 one-font check (synthetic local pages only). For each job: open the 0.14.2 page and the 0.14.1 page
# built the same way (same fake theme: Inter on body, headings and form controls), then
# 1. on the 0.14.2 page, the computed font-family of every visible text element and form control must start
#    with "TQ Nunito" (program code, the WordPress toolbar and icon fonts are listed apart);
# 2. TQ Nunito must be loaded from the plugin's assets/fonts (document.fonts + resource timing);
# 3. no NEW cut-off text, sideways scrolling or wrapped menu item compared with the 0.14.1 page.
# Prints only element tags/classes and at most 24 characters of made-up page text.
# Usage: python font0142.py <jobs file> [only]
import json, sys
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/'
FONTBASE = 'file:///' + r'@@PLUGIN_FWD@@'
AUDIT = r'''() => {
  const vis = el => { if (!el) return false; const r = el.getBoundingClientRect(); if (r.width < 3 || r.height < 3) return false;
    for (let e = el; e && e !== document.documentElement; e = e.parentElement) { const c = getComputedStyle(e); if (c.display === 'none' || c.visibility === 'hidden' || +c.opacity === 0 && e !== el) return false; }
    return true; };
  const sig = el => el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + '.' + String(el.getAttribute('class') || '').trim().split(/\s+/).slice(0, 2).join('.');
  const kind = el => el.closest('#wpadminbar') ? 'toolbar' : el.closest('code,pre,kbd,samp,.tq-ex__block,.tq-test-panel__output') ? 'code' : el.closest('[class^="tutor-icon-"],[class*=" tutor-icon-"],.dashicons') ? 'icon' : '';
  const out = { n: 0, bad: [], allowed: [], clip: [], menu: [], scrollW: document.documentElement.scrollWidth, w: innerWidth };
  const seen = new Set();
  const check = el => { if (seen.has(el)) return; seen.add(el); if (el.closest('script,style,noscript,template,#tq-results,svg title')) return; if (!vis(el)) return;
    out.n++; const ff = getComputedStyle(el).fontFamily; if (/^"?TQ Nunito"?(,|$)/.test(ff)) return;
    const k = kind(el); const txt = (el.value !== undefined && el.tagName !== 'BUTTON' ? el.value || el.placeholder || '' : el.textContent).replace(/\s+/g, ' ').trim().slice(0, 24);
    (k ? out.allowed : out.bad).push(k + '|' + sig(el) + '|' + ff.slice(0, 40) + '|' + txt); };
  const tw = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  while (tw.nextNode()) { const t = tw.currentNode; if (t.nodeValue.trim() && t.parentElement) check(t.parentElement); }
  document.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),select,textarea,button').forEach(check);
  // Cut-off text: an element with its own text whose content is wider/taller than its box and hidden.
  seen.forEach(el => { if (!vis(el)) return; const c = getComputedStyle(el);
    const hx = /hidden|clip/.test(c.overflowX) || c.textOverflow === 'ellipsis', hy = /hidden|clip/.test(c.overflowY) || c.webkitLineClamp !== 'none';
    if ((hx && el.scrollWidth > el.clientWidth + 1) || (hy && el.scrollHeight > el.clientHeight + 1)) out.clip.push(sig(el) + '|' + el.textContent.replace(/\s+/g, ' ').trim().slice(0, 24)); });
  // Menu items on one line: menu links taller than 1.6 lines.
  document.querySelectorAll('[data-tq-nav],.tutor-dashboard-sidebar-nav a,.tutor-dashboard-nav-mobile-list a,.tq-ls-nav a,.tq-tb a,.tq-tb button').forEach(a => { if (!vis(a)) return;
    const tops = new Set(); const it = document.createTreeWalker(a, NodeFilter.SHOW_TEXT);
    while (it.nextNode()) { const t = it.currentNode; if (!t.nodeValue.trim() || !vis(t.parentElement)) continue; const r = document.createRange(); r.selectNodeContents(t);
      Array.from(r.getClientRects()).forEach(x => { if (x.width > 2) tops.add(Math.round((x.top + x.bottom) / 2 / 6)); }); }
    const lines = tops.size;
    if (lines > 1) out.menu.push(sig(a) + '|' + a.textContent.replace(/\s+/g, ' ').trim().slice(0, 24)); });
  const fam = Array.from(document.fonts).filter(f => f.family.replace(/"/g, '') === 'TQ Nunito');
  out.fonts = fam.map(f => f.status);
  out.files = performance.getEntriesByType('resource').map(e => e.name).filter(n => /\.woff2(\?|$)/.test(n)).map(n => n.replace(/^.*?(assets\/fonts\/|\/\/fonts\.)/, '$1'));
  out.google = performance.getEntriesByType('resource').some(e => /fonts\.(googleapis|gstatic)\.com/.test(e.name));
  return out;
}'''
def ready(pg, mode):
    if mode == 'drive':
        pg.wait_for_selector('#tq-results', state='attached', timeout=120000)
    else:
        pg.wait_for_function('() => document.readyState === "complete" && (!document.querySelector(".tq-work") || !document.querySelector(".tq-work[aria-busy=true]"))', timeout=60000)
    pg.wait_for_timeout(1200)
    pg.evaluate('() => document.fonts.ready.then(() => 1)')
    pg.wait_for_timeout(200)
def run(pg, url, w, h, mode, printing):
    pg.set_viewport_size({'width': w, 'height': h})
    pg.emulate_media(media='screen')
    pg.goto(U + url)
    ready(pg, mode)
    if printing:
        pg.emulate_media(media='print'); pg.wait_for_timeout(400)
    return pg.evaluate(AUDIT)
jobs = [l.strip().split('|') for l in open(sys.argv[1], encoding='utf-8') if l.strip() and not l.startswith('#')]
only = sys.argv[2] if len(sys.argv) > 2 else ''
total = fails = 0
exceptions = {}
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    for j in jobs:
        name, newp, oldp, q, w, h, mode = j[:7]
        if only and only not in name:
            continue
        printing = len(j) > 7 and j[7] == 'print'
        ctx = b.new_context(); pg = ctx.new_page(); errs = []
        pg.on('pageerror', lambda e: errs.append(str(e)[:120]))
        reqs = []
        pg.on('request', lambda r: reqs.append(r.url))
        n = run(pg, newp + q, int(w), int(h), mode, printing)
        fontreq = [u for u in reqs if '.woff' in u or 'fonts.g' in u]
        del reqs[:]
        o = run(pg, oldp + q, int(w), int(h), mode, printing) if oldp != '-' else {'clip': [], 'menu': [], 'scrollW': 0, 'w': 1}
        ctx.close()
        lines = []
        def chk(label, ok, info=''):
            global total, fails
            total += 1; fails += 0 if ok else 1
            lines.append(('PASS  ' if ok else 'FAIL  ') + label + ('' if ok else '  ' + str(info)[:900]))
        chk('visible text elements checked (%d)' % n['n'], n['n'] > 5, n['n'])
        chk('every visible text element uses TQ Nunito', not n['bad'], n['bad'][:12])
        plugin = [u for u in fontreq if '/assets/fonts/nunito-latin' in u and u.startswith(FONTBASE)]
        chk('TQ Nunito loaded, from the plugin only (no Google or other font request)', 'loaded' in n['fonts'] and plugin and len(plugin) == len(fontreq) and not n['google'], (n['fonts'], [u.rsplit('/', 3)[-3:] for u in fontreq]))
        new_clip = sorted(set(n['clip']) - set(o['clip'])); new_menu = sorted(set(n['menu']) - set(o['menu']))
        chk('no new cut-off text vs 0.14.1', not new_clip, new_clip[:8])
        chk('no new wrapped menu item vs 0.14.1', not new_menu, new_menu[:8])
        chk('no new sideways scrolling vs 0.14.1', n['scrollW'] <= n['w'] + 1 or n['scrollW'] <= o['scrollW'], (n['scrollW'], o['scrollW'], n['w']))
        chk('no script errors', not errs, errs[:3])
        for a in n['allowed']:
            exceptions.setdefault(a.split('|')[0] + '|' + a.split('|')[1] + '|' + a.split('|')[2], set()).add(name)
        print('=== %s: %d of %d' % (name, sum(1 for l in lines if l.startswith('PASS')), len(lines)))
        for l in lines:
            if l.startswith('FAIL'):
                print(l)
    b.close()
print('\nExceptions kept on purpose (kind|element|font):')
for k in sorted(exceptions):
    print('  ' + k + '  on ' + str(len(exceptions[k])) + ' job(s)')
print('%d of %d checks passed.' % (total - fails, total))
