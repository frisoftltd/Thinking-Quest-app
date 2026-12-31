#!/usr/bin/env bash
# Thinking Quest 0.11.0 suites (synthetic local pages only; nothing touches a site).
# Usage (Git Bash):  bash run-browser-0110.sh <suite>
#   db-start / db-stop   throwaway MariaDB on 127.0.0.1:33950
#   flow      DB flow test of the checkout (database tq070): migration 16, messages, discussions, security
#   rollback  previous release (<work>\prev, 0.10.0) on the schema-16 database left by flow, then this checkout again
#   regen     rebuild the 0.11.0 test pages (learner, teacher, staff preview)
#   pages     0.11.0 page jobs (19 jobs at 1440/1024/390: Messages tree, side panel, Discussions, teacher inbox,
#             teacher Discussions, step-review Message button, preview read-only, bell)
#   kb        0.11.0 real-keyboard checks (rows, composer, dialog focus trap, post form, tabs with arrow keys,
#             bell, focus rings, contrast, reduced motion, console errors)
#   off       setting-off markup: 20 pages of the checkout vs the previous release
#   pictures  the six 0.11.0 pictures into the folder given as the second argument
# Results: @@WORK_WIN@@\v0110\results\<suite>.txt
# Runs one suite at a time. Refuses to run below 1500 MB available memory (override: MINMB=800 bash ...).
set -u
S=@@WORK_BASH@@
R=$S/v0110/results; mkdir -p "$R"
MINMB=${MINMB:-1500}
avail() { powershell.exe -NoProfile -Command "[int](Get-Counter '\Memory\Available MBytes').CounterSamples[0].CookedValue" | tr -d '\r'; }
gate() { a=$(avail); echo "available memory: ${a} MB (minimum ${MINMB})"; if [ "$a" -lt "$MINMB" ]; then echo "STOP: not enough memory for a browser suite"; exit 2; fi; }
dbstart() { powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" | tr -d '\r' > $S/v0110/db.pid; echo "MariaDB pid $(cat $S/v0110/db.pid) on 127.0.0.1:33950"; }
dbstop() { [ -f $S/v0110/db.pid ] && powershell.exe -NoProfile -Command "Stop-Process -Id $(cat $S/v0110/db.pid) -Confirm:\$false" && rm -f $S/v0110/db.pid && echo "MariaDB stopped"; }
case "${1:-}" in
db-start) dbstart ;;
db-stop)  dbstop ;;
flow)     cd $S/t080 && php flow0110.php @@PLUGIN_FWD@@ > $R/flow.txt 2>&1; tail -1 $R/flow.txt ;;
rollback) cd $S/t080 && python gen_rb0110.py $S > /dev/null && php rb0100.php $S/prev > $R/rollback.txt 2>&1; php rf0110.php @@PLUGIN_FWD@@ >> $R/rollback.txt 2>&1; grep -E "checks passed|^FAIL" $R/rollback.txt ;;
regen)
  cd $S
  for v in learner teacher preview; do VIEW=; [ $v = teacher ] && VIEW=teacher
    env TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0110.js TQ_VIEW=$VIEW TQ_LESSONURL=l110-learner.html \
      php gen_harness0110.php @@PLUGIN_FWD@@ $v lesson > harness/l110-$v.html 2> v0110/err-$v.txt
  done
  wc -c harness/l110-*.html v0110/err-*.txt; echo "regen done (error files should be 0 bytes)" ;;
pages)    gate; cd $S/v0110 && python -u ../v083/runpw083.py jobs0110.txt > $R/pages.txt 2>&1; tail -1 $R/pages.txt ;;
kb)       gate; cd $S/v0110 && python -u kb0110.py > $R/kb.txt 2>&1; tail -1 $R/kb.txt ;;
off)      cd $S && bash v0110/cmpoff.sh > $R/off.txt 2>&1; tail -1 $R/off.txt ;;
pictures) gate; cd $S/v0110 && python -u pictures0110.py "${2:?output folder}" ;;
*) sed -n 2,15p "$0"; exit 1 ;;
esac
