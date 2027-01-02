# Builds flow0171.php: flow0170.php (the whole 0.15.0 flow plus the 0.17.0 phases) with the 0.17.1 phase
# inserted before Phase CA10. CA10 then checks the switch turned off through the confirm page.
# Run gen_flow0170.py first. Usage: python gen_flow0171.py <repo>/tests/Browser
import io, sys
B = sys.argv[1].rstrip('/\\') + '/'
src = io.open(B + 'v0170/flow0170.php', encoding='utf-8', newline='').read()
old = "as_user( 40 ); $n10 = $nrows100(); $r = cr17()->set_switch( 5, false, 'n' );"
assert src.count(old) == 1
body = io.open(B + 'v0171/flow0171_body.php', encoding='utf-8').read()
src = src.replace(old, "/* 0.17.1: turned off through the confirm page (Phase AC). */")
anchor = 'echo "--- Phase CA10: switch off = 0.15.0\\n";'
assert src.count(anchor) == 1, src.count(anchor)
src = src.replace(anchor, body + '\n' + anchor)
io.open(B + 'v0171/flow0171.php', 'w', encoding='utf-8', newline='').write(src)
print('ok')
