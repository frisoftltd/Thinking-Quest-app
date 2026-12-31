S=@@WORK_BASH@@
cd $S
env TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive090.js TQ_VIEW=teacher TQ_LESSONURL=t90-learner.html php gen_harness090.php @@PLUGIN_FWD@@ teacher lesson > harness/t90-teacher.html 2>v090/err-t90.txt
env TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive090.js TQ_LESSONURL=t90-learner.html php gen_harness090.php @@PLUGIN_FWD@@ learner lesson > harness/t90-learner.html 2>v090/err-l90.txt
wc -c harness/t90-teacher.html harness/t90-learner.html v090/err-t90.txt v090/err-l90.txt
