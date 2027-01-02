# 0.15.0 lesson pages (synthetic only). l150-* = this checkout with Home (dash) on; f150-* = Home off (no dash URL).
S=@@WORK_BASH@@; P=@@PLUGIN_BASH@@
cd $S
for v in learner teacher preview; do VIEW=; [ $v = teacher ] && VIEW=teacher
  env TQ_OV141=1 TQ_REPORTS=1 TQ_EXAM=1 TQ_BADGES=1 TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=none.js TQ_VIEW=$VIEW TQ_LESSONURL=l150-learner.html \
    php gen_harness0150.php $P $v lesson > harness/l150-$v.html 2> v0150/err-l150-$v.txt
done
env TQ_OFF=1 TQ_OV141=1 TQ_REPORTS=1 TQ_EXAM=1 TQ_BADGES=1 TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///@@PLUGIN_FWD@@/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=none.js TQ_LESSONURL=f150-learner.html php gen_harness0150.php $P learner lesson > harness/f150-learner.html 2> v0150/err-f150-learner.txt
wc -c harness/l150-*.html harness/f150-*.html; cat v0150/err-*150*.txt | head; echo pages done
