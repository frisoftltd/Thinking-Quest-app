#!/usr/bin/env bash
# Thinking Quest 0.13.0 suites (synthetic local pages only; nothing touches a site).
# Usage (Git Bash):  bash run-browser-0130.sh <suite>
#   db-start / db-stop   throwaway MariaDB on 127.0.0.1:33950
#   flow      DB flow test of the checkout (database tq070): migration 18, the examination (begin, answers, submit,
#             marking, release, retry), leaks and security, Home, menus, roster, setting off, schema 17
#   rollback  previous release (<work>\prev, 0.12.0) on the schema-18 database left by flow, then this checkout again
#   regen     rebuild the 0.13.0 test pages (learner, teacher, staff preview; the Home pages need flow)
#   pages     0.13.0 page jobs (30 jobs at 1440/1024/390: intro, locked, questions + Save draft + Submit, waiting,
#             result + reviewed answers + earlier attempt, retry, Student demo, teacher list, marking + release,
#             Class overview card and chip); routes from mockexam.js (made-up questions only)
#   kb        0.13.0 real-keyboard checks (Begin, radios by arrow keys, written answers, Save draft, Submit dialog
#             with Esc and focus return, result toggle and earlier attempt, marking selects and Release dialog;
#             focus rings, contrast, reduced motion, console errors)
#   off       setting-off markup: 20 pages of the checkout vs the previous release
#   pictures  the nine 0.13.0 pictures into the folder given as the second argument
# Results: @@WORK_WIN@@\v0130\results\<suite>.txt
# Runs one suite at a time. Refuses to run below 1500 MB available memory (override: MINMB=800 bash ...).
set -u
S=@@WORK_BASH@@
R=$S/v0130/results; mkdir -p "$R"
MINMB=${MINMB:-1500}
avail() { powershell.exe -NoProfile -Command "[int](Get-Counter '\Memory\Available MBytes').CounterSamples[0].CookedValue" | tr -d '\r'; }
gate() { a=$(avail); echo "available memory: ${a} MB (minimum ${MINMB})"; if [ "$a" -lt "$MINMB" ]; then echo "STOP: not enough memory for a browser suite"; exit 2; fi; }
dbstart() { powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" | tr -d '\r' > $S/v0130/db.pid; echo "MariaDB pid $(cat $S/v0130/db.pid) on 127.0.0.1:33950"; }
dbstop() { [ -f $S/v0130/db.pid ] && powershell.exe -NoProfile -Command "Stop-Process -Id $(cat $S/v0130/db.pid) -Confirm:\$false" && rm -f $S/v0130/db.pid && echo "MariaDB stopped"; }
case "${1:-}" in
db-start) dbstart ;;
db-stop)  dbstop ;;
flow)     cd $S/t080 && php flow0130.php @@PLUGIN_FWD@@ > $R/flow.txt 2>&1; tail -1 $R/flow.txt ;;
rollback) cd $S/t080 && python gen_rb0130.py $S > /dev/null && php rb0120.php $S/prev > $R/rollback.txt 2>&1; php rf0130.php @@PLUGIN_FWD@@ >> $R/rollback.txt 2>&1; grep -E "checks passed|^FAIL" $R/rollback.txt ;;
regen)
  cd $S
  for v in learner teacher preview; do VIEW=; M=$v; [ $v = teacher ] && VIEW=teacher
    env TQ_EXAM=1 TQ_BADGES=1 TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0130.js TQ_VIEW=$VIEW TQ_LESSONURL=l130-learner.html \
      php gen_harness0130.php @@PLUGIN_FWD@@ $M lesson > harness/l130-$v.html 2> v0130/err-$v.txt
  done
  # Home needs the schema-18 database left by flow (MariaDB running): 110 passed, 111 retry draft, 103 locked.
  cd $S/t080
  for u in 110 111 103; do env TQ_EXAM=1 TQ_PAGE= php home_render0130.php @@PLUGIN_FWD@@ $u > ../harness/h130-$u.html 2> ../v0130/err-h130-$u.txt; done
  cd $S; wc -c harness/l130-*.html harness/h130-*.html v0130/err-*.txt; echo "regen done (error files should be 0 bytes)" ;;
pages)    gate; cd $S/v0130 && python -u ../v083/runpw083.py jobs0130.txt > $R/pages.txt 2>&1; tail -1 $R/pages.txt ;;
kb)       gate; cd $S/v0130 && python -u kb0130.py > $R/kb.txt 2>&1; tail -1 $R/kb.txt ;;
off)      cd $S && bash v0130/cmpoff.sh > $R/off.txt 2>&1; tail -1 $R/off.txt ;;
pictures) gate; cd $S/v0130 && python -u pictures0130.py "${2:?output folder}" ;;
*) sed -n 2,15p "$0"; exit 1 ;;
esac
