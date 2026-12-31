S=@@WORK_BASH@@; cd $S
G(){ out=$1; shift; env TQ_WORLD=v8 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive084.js "$@" > harness/$out 2> v084/err-$out.txt; [ -s v084/err-$out.txt ] && { echo "ERR $out"; head -3 v084/err-$out.txt; }; }
# staff preview (instructor with review = switch; administrator without private access = no switch); html without data-tutor-ui = Modern staff
G p84-teacher.html TQ_LESSONURL=p84-tview.html php gen_harness084.php @@PLUGIN_FWD@@ teacher lesson
G p84-admin.html TQ_LESSONURL=p84-tview.html TQ_STAFF_MODERN=1 php gen_harness084.php @@PLUGIN_FWD@@ preview lesson
G p84-kids.html TQ_LESSONURL=p84-tview.html TQ_KIDSHTML=1 php gen_harness084.php @@PLUGIN_FWD@@ teacher lesson
G p84-pro.html TQ_LESSONURL=p84-tview.html TQ_PRO=1 php gen_harness084.php @@PLUGIN_FWD@@ teacher lesson
# today's teacher view (?tq_view=teacher); "Learner" goes to the preview page
G p84-tview.html TQ_LESSONURL=p84-teacher.html TQ_VIEW=teacher php gen_harness084.php @@PLUGIN_FWD@@ teacher lesson
# learner shell pages with the 0.8.4 code and driver (0.8.3 scenarios)
G l84-learner.html php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-unlocked.html php gen_harness084.php @@PLUGIN_FWD@@ unlocked lesson
G l84-act2.html TQ_STATUSES='{"15":"submitted"}' TQ_PLACES='{"activity-2":{"step":"0","prediction":2,"trial":0,"field":"","version":0,"at":"2026-12-26 10:00:00"}}' php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-act3.html TQ_STATUSES='{"15":"submitted","16":"submitted"}' php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-trial.html TQ_STATUSES='{"15":"submitted"}' TQ_PLACES='{"activity-2":{"step":"1","prediction":0,"trial":3,"field":"","version":0,"at":"2026-12-26 10:00:00"}}' php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-long.html TQ_NAME=Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou TQ_STATUSES='{"15":"submitted"}' TQ_PLACES='{"activity-2":{"step":"0","prediction":2,"trial":0,"field":"","version":0,"at":"2026-12-26 10:00:00"}}' php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-pro.html TQ_PRO=1 php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-off.html TQ_OFF=1 php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-modern.html TQ_MODERN=1 php gen_harness084.php @@PLUGIN_FWD@@ learner lesson
G l84-poff.html TQ_OFF=1 php gen_harness084.php @@PLUGIN_FWD@@ teacher lesson
G l84-aoff.html TQ_OFF=1 php gen_harness084.php @@PLUGIN_FWD@@ preview lesson
ls harness/p84-*.html harness/l84-*.html | wc -l
