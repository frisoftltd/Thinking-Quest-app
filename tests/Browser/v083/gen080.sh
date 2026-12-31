S=@@WORK_BASH@@; cd $S
G(){ out=$1; shift; env TQ_WORLD=v8 TQ_DRIVER=drive080.js "$@" > harness/$out 2> v080/err-$out.txt; [ -s v080/err-$out.txt ] && { echo "ERR $out"; head -3 v080/err-$out.txt; }; }
P2='{"activity-2":{"step":"0","prediction":2,"trial":0,"field":"","version":0,"at":"2026-12-26 10:00:00"}}'
P3='{"activity-2":{"step":"1","prediction":0,"trial":3,"field":"","version":0,"at":"2026-12-26 10:00:00"}}'
G l80-act2.html TQ_STATUSES='{"15":"submitted"}' TQ_PLACES="$P2" php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
G l80-learner.html php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
G l80-act3.html TQ_STATUSES='{"15":"submitted","16":"submitted"}' php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
G l80-off.html TQ_OFF=1 php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
G l80-modern.html TQ_MODERN=1 php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
G l80-long.html TQ_NAME=Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou TQ_STATUSES='{"15":"submitted"}' TQ_PLACES="$P2" php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
G l80-trial.html TQ_STATUSES='{"15":"submitted"}' TQ_PLACES="$P3" php gen_harness080.php @@PLUGIN_FWD@@ learner lesson
ls -la harness/l80-*.html
