# 0.14.2 pages (synthetic data only): the 0.14.2 checkout and the previous release (<work>\prev = 0.14.1), each with
# the fake theme (TQ_THEMEFONT=1: Inter on body, headings and form controls). l142-* / h142-* = this checkout,
# o142-* / p142-* = the previous release. The Home renders need the database left by the flow suite.
S=@@WORK_BASH@@; P=@@PLUGIN_FWD@@
cd $S
for side in new old; do
  code=$P; pre=l142; hpre=h142; [ $side = old ] && { code=$S/prev; pre=o142; hpre=p142; }
  for v in learner teacher preview; do VIEW=; [ $v = teacher ] && VIEW=teacher
    env TQ_THEMEFONT=1 TQ_OV141=1 TQ_REPORTS=1 TQ_EXAM=1 TQ_BADGES=1 TQ_COMMS=1 TQ_LIVE=1 TQ_WORLD=v9 TQ_SHELL=1 TQ_INLINE=1 TQ_PURL=file:///$code/ TQ_DASHURL=dash-landing84.html TQ_DRIVER=drive0141.js TQ_VIEW=$VIEW TQ_LESSONURL=$pre-learner.html \
      php gen_harness0142.php $code $v lesson > harness/$pre-$v.html 2> v0142/err-$pre-$v.txt
  done
  cd t080
  env TQ_THEMEFONT=1 TQ_EXAM=1 TQ_PAGE= php home_render0142.php $code 101 > ../harness/$hpre-home.html 2> ../v0142/err-$hpre-home.txt
  env TQ_THEMEFONT=1 TQ_EXAM=1 TQ_PAGE=my-courses php home_render0142.php $code 101 > ../harness/$hpre-courses.html 2> ../v0142/err-$hpre-courses.txt
  env TQ_THEMEFONT=1 TQ_EXAM=1 TQ_PAGE= TQ_STAFF=1 TQ_DEMO=1 php home_render0142.php $code 30 > ../harness/$hpre-demo.html 2> ../v0142/err-$hpre-demo.txt
  env TQ_THEMEFONT=1 TQ_EXAM=1 TQ_PAGE=courses TQ_STAFF=1 TQ_DEMO=1 php home_render0142.php $code 30 > ../harness/$hpre-demo-courses.html 2> ../v0142/err-$hpre-demo-courses.txt
  env TQ_THEMEFONT=1 TQ_EXAM=1 TQ_PAGE=my-courses TQ_STAFF=1 php home_render0142.php $code 30 > ../harness/$hpre-staff.html 2> ../v0142/err-$hpre-staff.txt
  cd $S
done
wc -c harness/l142-*.html harness/o142-*.html harness/h142-*.html harness/p142-*.html; cat v0142/err-*.txt | head -20; echo "pages done (error files should be empty)"
