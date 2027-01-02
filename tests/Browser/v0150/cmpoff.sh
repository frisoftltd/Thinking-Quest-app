S=@@WORK_FWD@@; cd $S; n=0; bad=0
run(){ name=$1; shift; for c in new old; do code=@@PLUGIN_FWD@@; [ $c = old ] && code=$S/prev0142; env "$@" php gen_harness.php $code ${ARGS[@]} 2>/dev/null | sed "s#file:///[^\"]*prev0142/#BASE/#g; s#file:///@@PLUGIN_FWD@@/#BASE/#g" > v0150/off/$name.$c.html; done; n=$((n+1)); if ! cmp -s v0150/off/$name.new.html v0150/off/$name.old.html; then bad=$((bad+1)); echo "DIFF $name"; fi; }
for m in learner preview teacher unlocked notready; do for p in plain lesson; do ARGS=($m $p drive071.js); run $m-$p TQ_WORLD=v7 TQ_DRIVER=drive071.js; done; done
ARGS=(learner plain drive071.js); run prog TQ_WORLD=v7 TQ_HOME=progress TQ_POS=activity:activity-3:1
ARGS=(learner lesson); run lt-long TQ_WORLD=v7 TQ_HOME=progress TQ_LONGFB=1 TQ_NAME=Maximiliana TQ_POS=activity:activity-3:1 TQ_DRIVER=drive071.js
for w in v2 v3; do for p in plain lesson; do ARGS=(learner $p drive071.js); run $w-$p TQ_WORLD=$w; done; done
for pos in vault stage:stage-3 activity:activity-2:1 activity:activity-2:1::9; do ARGS=(learner plain drive071.js); run "pos-${pos//:/_}" TQ_WORLD=v7 TQ_POS=$pos; done
echo "$n pages compared, $bad differ"
