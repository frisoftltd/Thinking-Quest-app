S=@@WORK_BASH@@; cd $S
G(){ out=$1; shift; env TQ_WORLD=v8 TQ_SHELL=1 TQ_DASHURL=dash-landing83.html TQ_DRIVER=drive083.js "$@" > harness/$out 2> v083/err-$out.txt; [ -s v083/err-$out.txt ] && { echo "ERR $out"; head -3 v083/err-$out.txt; }; }
P2='{"activity-2":{"step":"0","prediction":2,"trial":0,"field":"","version":0,"at":"2026-12-26 10:00:00"}}'
P3='{"activity-2":{"step":"1","prediction":0,"trial":3,"field":"","version":0,"at":"2026-12-26 10:00:00"}}'
G l83-act2.html TQ_STATUSES='{"15":"submitted"}' TQ_PLACES="$P2" php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-learner.html php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-pro.html TQ_PRO=1 php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-act3.html TQ_STATUSES='{"15":"submitted","16":"submitted"}' php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-off.html TQ_OFF=1 php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-modern.html TQ_MODERN=1 php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-preview.html php gen_harness083.php @@PLUGIN_FWD@@ preview lesson
G l83-teacher.html php gen_harness083.php @@PLUGIN_FWD@@ teacher lesson
G l83-long.html TQ_NAME=Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou TQ_STATUSES='{"15":"submitted"}' TQ_PLACES="$P2" php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
G l83-trial.html TQ_STATUSES='{"15":"submitted"}' TQ_PLACES="$P3" php gen_harness083.php @@PLUGIN_FWD@@ learner lesson
echo gen-done
