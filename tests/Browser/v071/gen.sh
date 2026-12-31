S=@@WORK_BASH@@; cd $S
g(){ out=$1; shift; env "$@" > harness/$out 2> v071/err-$out.txt; [ -s v071/err-$out.txt ] && { echo "ERR $out"; head -5 v071/err-$out.txt; }; }
D=${D:-drive071.js}
for m in learner preview teacher; do g w71-$m.html TQ_WORLD=v7 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ $m plain $D; done
for m in learner preview teacher; do g w71-lt-$m.html TQ_WORLD=v7 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ $m lesson; done
g w71-prog.html TQ_WORLD=v7 TQ_HOME=progress TQ_POS=activity:activity-3:1 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-lt-prog.html TQ_WORLD=v7 TQ_HOME=progress TQ_POS=activity:activity-3:1 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ learner lesson
g w71-long.html TQ_WORLD=v7 TQ_HOME=progress TQ_LONGFB=1 TQ_NAME=Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou TQ_POS=activity:activity-3:1 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-lt-long.html TQ_WORLD=v7 TQ_HOME=progress TQ_LONGFB=1 TQ_NAME=Maximiliana-Alexandrina-Wilhelmina-Konstantinopoulou TQ_POS=activity:activity-3:1 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ learner lesson
g w71-unlocked.html TQ_WORLD=v7 php gen_harness.php @@PLUGIN_FWD@@ unlocked plain $D
g w71-v3.html TQ_WORLD=v3 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-lt-v3.html TQ_WORLD=v3 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ learner lesson
echo gen-done
g w71-pos-step.html TQ_WORLD=v7 TQ_POS=activity:activity-2:1 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-pos-locked.html TQ_WORLD=v7 TQ_POS=activity:activity-2:1 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-pos-changed.html TQ_WORLD=v7 TQ_POS=activity:activity-2:1::9 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-pos-vault.html TQ_WORLD=v7 TQ_POS=vault php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-pos-stage.html TQ_WORLD=v7 TQ_POS=stage:stage-3 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-alldone.html TQ_WORLD=v7 TQ_POS=activity:activity-2:1 php gen_harness.php @@PLUGIN_FWD@@ learner plain $D
g w71-lt-alldone.html TQ_WORLD=v7 TQ_POS=activity:activity-2:1 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ learner lesson
g w71-lt-unlocked.html TQ_WORLD=v7 TQ_DRIVER=$D php gen_harness.php @@PLUGIN_FWD@@ unlocked lesson
echo gen3-done
