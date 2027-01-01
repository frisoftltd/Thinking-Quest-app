# Builds rb0120.php (0.12.0 code) and rf0130.php (0.13.0 code) that open the schema-18 database left by flow0130.php.
import io, sys
S = sys.argv[1] + '/t080/'
src = io.open(S + 'flow0130.php', encoding='utf-8', newline='').read()
head = src[: src.index('/* ---------------- Fresh schema')]
start = src.index("$adapter  = new TutorAdapter();"); end = src.index('echo "--- Phase A:')
helpers = '\n'.join(l for l in src[start:end].split('\n') if not l.strip().startswith(('for (', 'person(', 'enrol(')))
stubs = src[src.index("if ( ! function_exists( 'wp_doing_ajax' ) )"): src.index('/* Tutor 4.2.5 UserPreference')]
pre = head + "$wpdb->raw( 'USE tq070' );\n$GLOBALS['schema'] = 18; $GLOBALS['clock'] = strtotime( '2027-04-20 08:00:00' );\n" + helpers + "\n" + stubs + "\nuse Tangnest\\ThinkingQuest\\Settings;\n$GLOBALS['opts']['tq_home_dashboard'] = null;\n"
for n in ('rb0120', 'rf0130'):
    b = io.open(S + n + '_body.php', encoding='utf-8').read()
    io.open(S + n + '.php', 'w', encoding='utf-8', newline='').write(pre + b + "\ncheck( 'no SQL errors', array(), $wpdb->errors );\necho \"\\n$pass of \" . ( $pass + $fail ) . \" checks passed.\\n\";\n}\n")
print('ok')
