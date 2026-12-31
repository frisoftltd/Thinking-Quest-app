#!/usr/bin/env bash
# Thinking Quest 0.10.0 browser suites (synthetic local pages only; nothing touches a site).
# Usage (Git Bash):  bash run-browser-0100.sh <suite>
#   pages   0.10.0 page jobs (13 jobs: learner Live classes, teacher form, Home Next class, bell; open + "Opens at")
#   kb      0.10.0 keyboard checks (bell Tab/Enter/Esc, Join by Tab, teacher form, focus rings, contrast, console errors)
#   proj    0.7.1 job proj-1024 (+ full results text, to name the failing check)
#   lesson  lesson job l-act2-390 under Playwright
#   menu    0.8.2 menu suite, whole
#   menu-subset  0.8.2 menu suite, only k82-home 1440x1000 + phone More 390x844
#   db-start / db-stop   throwaway MariaDB on 127.0.0.1:33950 (for flow; regen starts and stops its own)
#   flow    DB flow test (creates database tq070, which regen's Home pages read)
#   off     setting-off markup vs the previous release (setup.py --prev)
#   regen   rebuild the 0.10.0 test pages (needed before pages/kb: the Home "open" state is relative to render time)
# Results: @@WORK_WIN@@\v0100\results\<suite>.txt
# Runs one suite at a time. Refuses to run below 1500 MB available memory (override: MINMB=800 bash ...).
set -u
S=@@WORK_BASH@@
R=$S/v0100/results; mkdir -p "$R"
MINMB=${MINMB:-1500}
avail() { powershell.exe -NoProfile -Command "[int](Get-Counter '\Memory\Available MBytes').CounterSamples[0].CookedValue" | tr -d '\r'; }
gate() { a=$(avail); echo "available memory: ${a} MB (minimum ${MINMB})"; if [ "$a" -lt "$MINMB" ]; then echo "STOP: not enough memory for a browser suite"; exit 2; fi; }

dbstart() { powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" | tr -d '\r' > $S/v0100/db.pid; echo "MariaDB pid $(cat $S/v0100/db.pid) on 127.0.0.1:33950"; }
dbstop() { [ -f $S/v0100/db.pid ] && powershell.exe -NoProfile -Command "Stop-Process -Id $(cat $S/v0100/db.pid) -Confirm:\$false" && rm -f $S/v0100/db.pid && echo "MariaDB stopped"; }

case "${1:-}" in
regen)
  cd $S
  env TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0100.js TQ_LESSONURL=l100-learner.html \
    php gen_harness0100.php @@PLUGIN_FWD@@ learner lesson > harness/l100-learner.html 2> v0100/err-l100.txt
  env TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0100.js TQ_VIEW=teacher TQ_LESSONURL=l100-learner.html \
    php gen_harness0100.php @@PLUGIN_FWD@@ teacher lesson > harness/t100-teacher.html 2> v0100/err-t100.txt
  # Home pages read synthetic rows from the throwaway MariaDB on 127.0.0.1:33950: start it, render, stop it.
  powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" > $S/v0100/db.pid
  cd $S/t080
  env TQ_LIVE=open  TQ_PAGE= TQ_DRIVER=drive0100.js php home_render0100.php @@PLUGIN_FWD@@ 101 > ../harness/h100-home.html       2> ../v0100/err-h100.txt
  env TQ_LIVE=later TQ_PAGE= TQ_DRIVER=drive0100.js php home_render0100.php @@PLUGIN_FWD@@ 101 > ../harness/h100-home-later.html 2> ../v0100/err-h100l.txt
  powershell.exe -NoProfile -Command "Stop-Process -Id $(tr -d '\r' < $S/v0100/db.pid) -Confirm:\$false"
  wc -c $S/harness/{l100-learner,t100-teacher,h100-home,h100-home-later}.html $S/v0100/err-*100*.txt
  echo "regen done (error files should be 0 bytes)" ;;
db-start) dbstart ;;
db-stop)  dbstop ;;
flow)   # DB flow test of the checked-out plugin (creates database tq070; needed before regen). Needs db-start.
        cd $S/t080 && php flow0100.php @@PLUGIN_FWD@@ > $R/flow.txt 2>&1; tail -1 $R/flow.txt ;;
off)    # Setting-off markup: 20 pages of the checkout vs the previous release (setup.py --prev).
        cd $S && bash v0100/cmpoff.sh > $R/off.txt 2>&1; tail -1 $R/off.txt ;;
pages)  gate; cd $S/v0100 && python -u ../v083/runpw083.py jobs0100.txt > $R/pages.txt 2>&1; tail -1 $R/pages.txt ;;
kb)     gate; cd $S/v0100 && python -u kb0100.py > $R/kb.txt 2>&1; tail -1 $R/kb.txt ;;
proj)   gate; cd $S/v071 && python -u ../v083/runpw083.py jobs-071.txt proj-1024 > $R/proj.txt 2>&1
        python -u - > $R/proj-full.txt 2>&1 <<'EOF'
from playwright.sync_api import sync_playwright
U = 'file:///@@WORK_FWD@@/harness/'
with sync_playwright() as p:
    b = p.chromium.launch(channel='msedge', args=['--allow-file-access-from-files'])
    c = b.new_context(viewport={'width': 1024, 'height': 900}); pg = c.new_page(); pg.route('**/example.test/**', lambda r: r.abort())
    pg.goto(U + 'w71-unlocked.html?proj'); pg.wait_for_selector('#tq-results', state='attached', timeout=120000)
    print(pg.eval_on_selector('#tq-results', 'e => e.textContent'))
    b.close()
EOF
        tail -1 $R/proj.txt; echo "every result line: $R/proj-full.txt" ;;
lesson) gate; grep '^l-act2-390|' $S/v080/jobs-lesson.txt > $S/v0100/jobs-lesson-retry2.txt
        cd $S/v0100 && python -u ../v083/runpw083.py jobs-lesson-retry2.txt > $R/lesson.txt 2>&1; tail -1 $R/lesson.txt ;;
menu)   gate; cd $S/v082 && python menu082.py > $R/menu.txt 2>&1; tail -1 $R/menu.txt ;;
menu-subset) gate; cd $S/v082 && MENU_SUBSET=1 python menu082-subset.py > $R/menu-subset.txt 2>&1; tail -1 $R/menu-subset.txt ;;
*) sed -n 2,13p "$0"; exit 1 ;;
esac
