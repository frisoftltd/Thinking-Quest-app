#!/usr/bin/env bash
# Thinking Quest 0.12.0 suites (synthetic local pages only; nothing touches a site).
# Usage (Git Bash):  bash run-browser-0120.sh <suite>
#   db-start / db-stop   throwaway MariaDB on 127.0.0.1:33950
#   flow      DB flow test of the checkout (database tq070): migration 17, awards, revoke, seen, My learners, security
#   rollback  previous release (<work>\prev, 0.11.0) on the schema-17 database left by flow, then this checkout again
#   regen     rebuild the 0.12.0 test pages (learner, learner with a new badge, teacher, staff preview; Home needs flow)
#   pages     0.12.0 page jobs (24 jobs at 1440/1024/390: My badges + bell, celebration, preview, teacher grid +
#             award panel + revoke, My learners, "Award a badge" on the learner view, overview link, Home)
#   kb        0.12.0 real-keyboard checks (bell badge item, celebration with and without reduced motion, grid and
#             award dialog, My learners, Home diamonds; focus rings, contrast, console errors)
#   off       setting-off markup: 20 pages of the checkout vs the previous release
#   pictures  the six 0.12.0 pictures into the folder given as the second argument
# Results: @@WORK_WIN@@\v0120\results\<suite>.txt
# Runs one suite at a time. Refuses to run below 1500 MB available memory (override: MINMB=800 bash ...).
set -u
S=@@WORK_BASH@@
R=$S/v0120/results; mkdir -p "$R"
MINMB=${MINMB:-1500}
avail() { powershell.exe -NoProfile -Command "[int](Get-Counter '\Memory\Available MBytes').CounterSamples[0].CookedValue" | tr -d '\r'; }
gate() { a=$(avail); echo "available memory: ${a} MB (minimum ${MINMB})"; if [ "$a" -lt "$MINMB" ]; then echo "STOP: not enough memory for a browser suite"; exit 2; fi; }
dbstart() { powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" | tr -d '\r' > $S/v0120/db.pid; echo "MariaDB pid $(cat $S/v0120/db.pid) on 127.0.0.1:33950"; }
dbstop() { [ -f $S/v0120/db.pid ] && powershell.exe -NoProfile -Command "Stop-Process -Id $(cat $S/v0120/db.pid) -Confirm:\$false" && rm -f $S/v0120/db.pid && echo "MariaDB stopped"; }
case "${1:-}" in
db-start) dbstart ;;
db-stop)  dbstop ;;
flow)     cd $S/t080 && php flow0120.php @@PLUGIN_FWD@@ > $R/flow.txt 2>&1; tail -1 $R/flow.txt ;;
rollback) cd $S/t080 && python gen_rb0120.py $S > /dev/null && php rb0110.php $S/prev > $R/rollback.txt 2>&1; php rf0120.php @@PLUGIN_FWD@@ >> $R/rollback.txt 2>&1; grep -E "checks passed|^FAIL" $R/rollback.txt ;;
regen)
  cd $S
  for v in learner teacher preview new; do VIEW=; M=$v; U=; [ $v = teacher ] && VIEW=teacher; [ $v = new ] && { M=learner; U=1; }
    env TQ_BADGES=1 TQ_UNSEEN=$U TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0120.js TQ_VIEW=$VIEW TQ_LESSONURL=l120-learner.html \
      php gen_harness0120.php @@PLUGIN_FWD@@ $M lesson > harness/l120-$v.html 2> v0120/err-$v.txt
  done
  # Home needs the schema-17 database left by flow (MariaDB running).
  cd $S/t080
  env TQ_BADGES=new  TQ_PAGE= TQ_DRIVER=drive0120.js php home_render0120.php @@PLUGIN_FWD@@ 101 > ../harness/h120-home.html 2> ../v0120/err-h120.txt
  env TQ_BADGES=seen TQ_PAGE= TQ_DRIVER=drive0120.js php home_render0120.php @@PLUGIN_FWD@@ 101 > ../harness/h120-seen.html 2> ../v0120/err-h120s.txt
  cd $S; wc -c harness/l120-*.html harness/h120-*.html v0120/err-*.txt; echo "regen done (error files should be 0 bytes)" ;;
pages)    gate; cd $S/v0120 && python -u ../v083/runpw083.py jobs0120.txt > $R/pages.txt 2>&1; tail -1 $R/pages.txt ;;
kb)       gate; cd $S/v0120 && python -u kb0120.py > $R/kb.txt 2>&1; tail -1 $R/kb.txt ;;
off)      cd $S && bash v0120/cmpoff.sh > $R/off.txt 2>&1; tail -1 $R/off.txt ;;
pictures) gate; cd $S/v0120 && python -u pictures0120.py "${2:?output folder}" ;;
*) sed -n 2,15p "$0"; exit 1 ;;
esac
