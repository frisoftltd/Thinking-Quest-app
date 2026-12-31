# 0.9.3 browser pages (synthetic data only): the 0.9.1 staff set plus notice, demo and Courses pages.
import os, subprocess
S = r'@@WORK_WIN@@'
H = S + r'\harness'
staff = [
    ('st91-home', {'TQ_PAGE': ''}), ('st91-courses', {'TQ_PAGE': 'my-courses'}), ('st91-quiz', {'TQ_PAGE': 'quiz-attempts'}),
    ('st91-ann', {'TQ_PAGE': 'announcements'}), ('st91-disc', {'TQ_PAGE': 'discussions'}),
    ('st91-zoom', {'TQ_PAGE': 'zoom', 'TQ_PRO': 'live'}), ('st91-assign', {'TQ_PAGE': 'assignments', 'TQ_PRO': 'live'}),
    ('st91-mystery', {'TQ_PAGE': 'mystery-addon', 'TQ_PRO': 'live'}), ('st91-builder', {'TQ_PAGE': 'create-course'}),
    ('st91-dark', {'TQ_PAGE': 'my-courses', 'TQ_THEME': 'dark'}), ('st91-hc', {'TQ_PAGE': 'my-courses', 'TQ_CONTRAST': '1'}),
    ('st91-pro-courses', {'TQ_PAGE': 'my-courses', 'TQ_PRO': 'live'}),
    ('st91-thome', {'TQ_PAGE': '', 'TQ_ESCAPE': '1'}),
]
orig = [('or91-' + n[5:], dict(e, TQ_PLAIN='1')) for n, e in staff if n in ('st91-courses', 'st91-quiz', 'st91-ann', 'st91-disc')]
new_staff = [  # 0.9.3, uid 30
    ('n93-notice', {'TQ_PAGE': '', 'TQ_INSTR': '1'}), ('n93-notice-ann', {'TQ_PAGE': 'announcements', 'TQ_INSTR': '1'}),
    ('d93-home', {'TQ_PAGE': '', 'TQ_DEMO': '1'}), ('d93-courses', {'TQ_PAGE': 'courses', 'TQ_DEMO': '1'}),
    ('d93-calendar', {'TQ_PAGE': 'calendar', 'TQ_DEMO': '1'}), ('d93-account', {'TQ_PAGE': 'account', 'TQ_DEMO': '1'}),
    ('d93-sv-courses', {'TQ_PAGE': 'courses', 'TQ_SV': '1'}),
    ('d93-instr-courses', {'TQ_PAGE': 'courses', 'TQ_DEMO': '1', 'TQ_INSTR': '1'}),
]
learner = [  # 0.9.3 learner pages (no staff)
    ('c93-101', 101, {'TQ_PAGE': 'my-courses'}), ('c93-140', 140, {'TQ_PAGE': 'my-courses', 'TQ_PCT': '{"7:140":80}'}),
    ('c93-144', 144, {'TQ_PAGE': 'my-courses', 'TQ_THUMBS': '11'}), ('c93-145', 145, {'TQ_PAGE': 'my-courses', 'TQ_THUMBS': '21,23'}),
    ('c93-dark', 144, {'TQ_PAGE': 'my-courses', 'TQ_THEME': 'dark'}), ('c93-hc', 144, {'TQ_PAGE': 'my-courses', 'TQ_CONTRAST': '1'}),
    ('c93-cal', 101, {'TQ_PAGE': 'calendar'}), ('c93-acc', 101, {'TQ_PAGE': 'account'}),
    ('c93-cal-dark', 101, {'TQ_PAGE': 'calendar', 'TQ_THEME': 'dark'}), ('c93-home', 101, {'TQ_PAGE': ''}),
    ('c93-home-140', 140, {'TQ_PAGE': '', 'TQ_PCT': '{"7:140":80}'}),
    ('c93-off-courses', 101, {'TQ_PAGE': 'my-courses', 'TQ_OFF': '1'}),
    ('c93-home-long', 147, {'TQ_PAGE': '', 'TQ_NAME': 'Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou'}), ('c93-home-longq', 102, {'TQ_PAGE': '', 'TQ_NAME': 'Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou'}),
]
def run(n, uid, env, drv):
    e = dict(os.environ); e.update(env); e['TQ_DRIVER'] = drv
    r = subprocess.run(['php', 'home_render093.php', '@@PLUGIN_FWD@@', str(uid)], cwd=S + r'\t080', env=e, capture_output=True)
    open(H + '\\' + n + '.html', 'wb').write(r.stdout)
    err = r.stderr.decode('utf-8', 'replace').strip()
    if r.returncode or (err and 'does not get Home' not in err):
        print('ERR', n, err[:300])
for n, env in staff + orig:
    run(n, 30, dict(env, TQ_STAFF='1'), 'drive091.js')
for n, env in new_staff:
    run(n, 30, dict(env, TQ_STAFF='1'), 'drive093.js')
for n, u, env in learner:
    run(n, u, env, 'drive093.js')
print('pages', len(staff) + len(orig) + len(new_staff) + len(learner))
