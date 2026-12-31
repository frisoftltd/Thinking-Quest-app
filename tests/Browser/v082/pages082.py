# Builds the 0.8.1 browser pages (synthetic data only) from the scratch DB left by flow080.php.
import os, subprocess, sys
S = r'@@WORK_WIN@@'
H = S + r'\harness'
PCT = '{"7:140":80}'
LONG = 'Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou'
home = [  # name, uid, extra env  (0.8.0 Home set, now inside the real Tutor 4.2.5 sidebar mock)
    ('quest', 101, {}), ('review', 106, {}), ('locked', 124, {}), ('done', 105, {}),
    ('ordinary', 140, {'TQ_PCT': PCT}), ('mixed', 144, {}), ('long', 147, {'TQ_NAME': LONG}),
    ('longq', 102, {'TQ_NAME': LONG}), ('dark', 101, {'TQ_THEME': 'dark'}), ('hc', 101, {'TQ_CONTRAST': '1'}),
    ('large', 101, {'TQ_SCALE': '150'}), ('bulk', 145, {}),
]
menu = [  # 0.8.1 menu pages
    ('k82-home', 101, {}), ('k82-home-logo', 101, {'TQ_LOGO': '1'}), ('k82-home-dark', 101, {'TQ_THEME': 'dark'}),
    ('k82-home-hc', 101, {'TQ_CONTRAST': '1'}), ('k82-ordinary', 140, {'TQ_PCT': PCT}),
    ('k82-courses-dark', 101, {'TQ_PAGE': 'my-courses', 'TQ_THEME': 'dark'}), ('k82-settings-logo', 101, {'TQ_PAGE': 'settings', 'TQ_LOGO': '1'}),
]
menu += [  # 0.8.2: Pro-like and free Tutor menus, courses in dark and high contrast, long name
    ('k82-pro-live', 101, {'TQ_PRO': 'live', 'TQ_PAGE': 'calendar', 'TQ_LNAME': 'Rivera'}), ('k82-pro-home', 101, {'TQ_PRO': 'live'}),
    ('k82-free', 101, {'TQ_PRO': 'free'}), ('k82-courses-hc', 101, {'TQ_PAGE': 'my-courses', 'TQ_CONTRAST': '1'}),
    ('k82-home-longname', 147, {'TQ_NAME': 'Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou', 'TQ_LNAME': 'Rivera'}),
    ('k82-home-hc-dark', 101, {'TQ_CONTRAST': '1', 'TQ_THEME': 'dark'}),
]
for pg in ('my-courses', 'discussions', 'calendar', 'settings'):
    menu.append(('k82-' + pg, 101, {'TQ_PAGE': pg}))
    menu.append(('p82-' + pg, 101, {'TQ_PAGE': pg, 'TQ_PLAIN': '1'}))
others = [
    ('o82-modern-home', 101, {'TQ_MOOD': 'modern'}), ('o82-modern-courses', 101, {'TQ_MOOD': 'modern', 'TQ_PAGE': 'my-courses'}),
    ('o82-teacher-home', 30, {}), ('o82-teacher-courses', 30, {'TQ_PAGE': 'my-courses'}),
    ('o82-admin-home', 40, {}), ('o82-admin-courses', 40, {'TQ_PAGE': 'my-courses'}),
    ('o82-off-home', 101, {'TQ_OFF': '1'}), ('o82-off-courses', 101, {'TQ_OFF': '1', 'TQ_PAGE': 'my-courses'}),
    ('o82-unticked-home', 141, {}), ('o82-unticked-courses', 141, {'TQ_PAGE': 'my-courses'}),
]
def render(name, uid, env):
    e = dict(os.environ); e.update(env)
    r = subprocess.run(['php', 'home_render082.php', '@@PLUGIN_FWD@@', str(uid)], cwd=S + r'\t080', env=e, capture_output=True)
    open(H + '\\' + name + '.html', 'wb').write(r.stdout)
    err = r.stderr.decode('utf-8', 'replace').strip()
    if r.returncode or (err and 'does not get Home' not in err):
        print('ERR', name, err[:300])
for n, u, e in home:
    render('h82-' + n, u, dict(e, TQ_DRIVER='drive082home.js'))
    render('s82-' + n, u, e)
for n, u, e in menu + others:
    render(n, u, e)
print('pages', 2 * len(home) + len(menu) + len(others))
