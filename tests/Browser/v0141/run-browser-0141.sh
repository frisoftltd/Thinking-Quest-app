#!/usr/bin/env bash
# Thinking Quest 0.14.1 suites (synthetic local pages only; nothing touches a site).
# Usage (Git Bash):  bash run-browser-0141.sh <suite>
#   db-start / db-stop   throwaway MariaDB on 127.0.0.1:33950
#   flow      DB flow test of the checkout (database tq070): everything of 0.14.0 plus phase OV (Class overview ring =
#             eligible learners with an examination, "Badges awarded" = roster learners with an active badge)
#   regen     rebuild the 0.14.1 test pages (learner, teacher, staff preview; the Home pages need the flow database)
#   pages     Class overview jobs at 1440/1024/390 (ring and Badges awarded from mockov0141.js, badges off, the
#             examination card and chip, the Progress reports list); made-up data only
#   off       setting-off markup: 20 pages of the checkout vs the previous release (<work>\prev = 0.14.0)
# Results: @@WORK_WIN@@\v0141\results\<suite>.txt
# Runs one suite at a time. Refuses to run below 1500 MB available memory (override: MINMB=800 bash ...).
set -u
S=@@WORK_BASH@@
R=$S/v0141/results; mkdir -p "$R"
MINMB=${MINMB:-1500}
avail() { powershell.exe -NoProfile -Command "[int](Get-Counter '\Memory\Available MBytes').CounterSamples[0].CookedValue" | tr -d '\r'; }
gate() { a=$(avail); echo "available memory: ${a} MB (minimum ${MINMB})"; if [ "$a" -lt "$MINMB" ]; then echo "STOP: not enough memory for a browser suite"; exit 2; fi; }
dbstart() { powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" | tr -d '\r' > $S/v0141/db.pid; echo "MariaDB pid $(cat $S/v0141/db.pid) on 127.0.0.1:33950"; }
dbstop() { [ -f $S/v0141/db.pid ] && powershell.exe -NoProfile -Command "Stop-Process -Id $(cat $S/v0141/db.pid) -Confirm:\$false" && rm -f $S/v0141/db.pid && echo "MariaDB stopped"; }
case "${1:-}" in
db-start) dbstart ;;
db-stop)  dbstop ;;
flow)     cd $S/t080 && php flow0141.php @@PLUGIN_FWD@@ > $R/flow.txt 2>&1; tail -1 $R/flow.txt ;;
regen)
  cd $S
  for v in learner teacher preview; do VIEW=; M=$v; [ $v = teacher ] && VIEW=teacher
    env TQ_OV141=1 TQ_REPORTS=1 TQ_EXAM=1 TQ_BADGES=1 TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0141.js TQ_VIEW=$VIEW TQ_LESSONURL=l141-learner.html \
      php gen_harness0141.php @@PLUGIN_FWD@@ $M lesson > harness/l141-$v.html 2> v0141/err-$v.txt
  done
  wc -c harness/l141-*.html v0141/err-*.txt; echo "regen done (error files should be 0 bytes)" ;;
pages)    gate; cd $S/v0141 && python -u ../v083/runpw083.py jobs0141.txt > $R/pages.txt 2>&1; tail -1 $R/pages.txt ;;
off)      cd $S && bash v0141/cmpoff.sh > $R/off.txt 2>&1; tail -1 $R/off.txt ;;
*) sed -n 2,12p "$0"; exit 1 ;;
esac
