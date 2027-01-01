# 0.14.0 print preview of one progress report (synthetic harness page, mockreports.js data only).
# Opens l140-teacher.html?s=rp-print at 1440/1024/390, waits for the report, switches to print media and
# checks: only the report is shown (menu, slim bar, bell, back link, buttons and textarea hidden),
# white background, the typed summary printed as text, no page break inside tables; then prints an A4 PDF
# (page count) and a print-media picture. Usage: python print0140.py [<picture folder>]
import sys, os, re
from playwright.sync_api import sync_playwright
S = r'@@WORK_WIN@@'
U = 'file:///' + (S + r'\harness').replace('\\', '/') + '/l140-teacher.html?s=rp-print'
out = sys.argv[1] if len(sys.argv) > 1 else os.path.join(S, 'v0140', 'pics')
os.makedirs(out, exist_ok=True)
JS = r'''() => {
  const vis = e => { const c = getComputedStyle(e); const r = e.getBoundingClientRect(); return c.display !== 'none' && c.visibility !== 'hidden' && r.width > 0 && r.height > 0; };
  const rp = document.querySelector('.tq-rp');
  const stray = Array.from(document.body.querySelectorAll('*')).filter(e => vis(e) && !e.closest('.tq-rp') && !e.classList.contains('tq-rp-path') && !e.querySelector('.tq-rp'));
  const shown = sel => Array.from(document.querySelectorAll(sel)).filter(vis).length;
  const printed = document.querySelector('.tq-rp__printed');
  return {
    report: !!rp && vis(rp),
    stray: stray.length, strayWhat: stray.slice(0, 4).map(e => e.tagName + '.' + e.className).join(', '),
    menus: shown('.tq-ls, .tq-ls *, [data-tq-nav-open], .tq-bell, .tq-bell *, .tutor-learning-header'),
    buttons: shown('.tq-rp button, .tq-rp textarea, .tq-rp__back, .tq-rp__counter, .tq-rp__flash, .tq-rp__help'),
    printed: printed && vis(printed) ? printed.textContent : '',
    area: (document.querySelector('#tq-rp-summary') || {}).value || '',
    bg: getComputedStyle(document.body).backgroundColor,
    tables: Array.from(document.querySelectorAll('.tq-rp table')).map(t => getComputedStyle(t).breakInside),
    title: (document.querySelector('#tq-work-title') || {}).textContent || '',
    sections: document.querySelectorAll('.tq-rp__table--sections tbody tr').length,
    email: /@example\.test/.test(document.body.innerText)
  };
}'''
tot = fails = 0
def check(name, ok, info=''):
    global tot, fails
    tot += 1
    if not ok: fails += 1
    print(('PASS  ' if ok else 'FAIL  ') + name + ('' if ok else '  (' + str(info) + ')'), flush=True)
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', headless=True, args=['--allow-file-access-from-files'])
    for w, h in ((1440, 900), (1024, 768), (390, 844)):
        ctx = b.new_context(viewport={'width': w, 'height': h}); pg = ctx.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
        pg.goto(U); pg.wait_for_selector('#tq-results', state='attached', timeout=120000)
        pg.evaluate("() => { const r = document.getElementById('tq-results'); if (r) r.remove(); }")
        pg.emulate_media(media='print')
        r = pg.evaluate(JS)
        n = '%d: ' % w
        check(n + 'report shown in print', r['report'])
        check(n + 'nothing else shown (menu, header, bell, page chrome)', r['stray'] == 0, r['strayWhat'])
        check(n + 'menu, slim bar and bell hidden', r['menus'] == 0, r['menus'])
        check(n + 'buttons, textarea, back link and save line hidden', r['buttons'] == 0, r['buttons'])
        check(n + 'typed summary printed as text', r['printed'].strip() != '' and r['printed'] == r['area'], r['printed'][:40])
        check(n + 'white background', r['bg'] in ('rgb(255, 255, 255)', 'rgba(0, 0, 0, 0)'), r['bg'])
        check(n + 'no page break inside tables', len(r['tables']) >= 2 and all(t == 'avoid' for t in r['tables']), r['tables'])
        check(n + 'name and 18 sections', r['title'] == 'Ama Test' and r['sections'] == 18, (r['title'], r['sections']))
        check(n + 'no e-mail address', not r['email'])
        pdf = pg.pdf(format='A4', print_background=True)
        pages = len(re.findall(rb'/Type\s*/Page[^s]', pdf))
        check(n + 'A4 PDF prints (1 to 4 pages)', 1 <= pages <= 4, pages)
        if w == 1440:
            open(os.path.join(out, 'r140-print.pdf'), 'wb').write(pdf)
        pg.set_viewport_size({'width': 794, 'height': 1123})
        pg.screenshot(path=os.path.join(out, 'r140-print-%d.png' % w), full_page=True)
        ctx.close()
    b.close()
print('%d of %d checks passed.' % (tot - fails, tot))
