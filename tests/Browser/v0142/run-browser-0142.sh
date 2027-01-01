#!/usr/bin/env bash
# Thinking Quest 0.14.2 suites (synthetic local pages only; nothing touches a site).
# Usage (Git Bash):  bash run-browser-0142.sh <suite>
#   db-start / db-stop   throwaway MariaDB on 127.0.0.1:33950 (the Home / Courses / Student demo / staff pages need
#             the database left by a flow suite, e.g. bash ../v0141/run-browser-0141.sh flow)
#   pages     build the 0.14.2 pages and the same pages of the previous release (<work>\prev = 0.14.1), all with a
#             fake theme that sets Inter on body, headings and form controls
#   font      one-font check, 103 jobs at 1440/1024/390: every visible text element in TQ Nunito (code apart),
#             TQ Nunito loaded from the plugin only, no new cut-off text / wrapped menu item / sideways scrolling
#   kb        the 0.14.0 real-keyboard checks on the 0.14.2 pages
#   off       setting-off markup: 20 pages of the checkout vs the previous release
#   pictures  Examination, Class overview and Activity 1 at 1440 into the folder given as the second argument
# Results: @@WORK_WIN@@\v0142\results\<suite>.txt
# Runs one suite at a time. Refuses to run below 1500 MB available memory (override: MINMB=800 bash ...).
set -u
S=@@WORK_BASH@@
R=$S/v0142/results; mkdir -p "$R"
MINMB=${MINMB:-1500}
avail() { powershell.exe -NoProfile -Command "[int](Get-Counter '\Memory\Available MBytes').CounterSamples[0].CookedValue" | tr -d '\r'; }
gate() { a=$(avail); echo "available memory: ${a} MB (minimum ${MINMB})"; if [ "$a" -lt "$MINMB" ]; then echo "STOP: not enough memory for a browser suite"; exit 2; fi; }
dbstart() { powershell.exe -NoProfile -Command "\$d='@@WORK_FWD@@/db050'; \$p=Start-Process '@@MARIADBD_FWD@@' -ArgumentList '--no-defaults',\"--datadir=\$d/data\",'--port=33950','--bind-address=127.0.0.1','--innodb-buffer-pool-size=20M','--key-buffer-size=4M','--aria-pagecache-buffer-size=8M','--max-connections=20','--performance-schema=OFF',\"--log-error=\$d/server.log\" -PassThru -WindowStyle Hidden; Start-Sleep 6; \$p.Id" | tr -d '\r' > $S/v0142/db.pid; echo "MariaDB pid $(cat $S/v0142/db.pid) on 127.0.0.1:33950"; }
dbstop() { [ -f $S/v0142/db.pid ] && powershell.exe -NoProfile -Command "Stop-Process -Id $(cat $S/v0142/db.pid) -Confirm:\$false" && rm -f $S/v0142/db.pid && echo "MariaDB stopped"; }
case "${1:-}" in
db-start) dbstart ;;
db-stop)  dbstop ;;
pages)    bash $S/v0142/pages0142.sh > $R/pages.txt 2>&1; tail -1 $R/pages.txt ;;
font)     gate; cd $S/v0142 && python -u font0142.py jobs0142.txt > $R/font.txt 2>&1; tail -1 $R/font.txt ;;
kb)       gate; cd $S/v0142 && python -u kb0142.py > $R/kb.txt 2>&1; tail -1 $R/kb.txt ;;
pictures) gate; cd $S/v0142 && python -u pics0142.py $S "${2:?output folder}" ;;
off)      cd $S && bash v0142/cmpoff.sh > $R/off.txt 2>&1; tail -1 $R/off.txt ;;
*) sed -n 2,15p "$0"; exit 1 ;;
esac
