# Builds rb0100.php (0.10.0 code) and rf0110.php (0.11.0 code) that open the schema-16 database left by flow0110.php.
import io, sys
S = sys.argv[1] + '/t080/'
src = io.open(S + 'flow0110.php', encoding='utf-8', newline='').read()
head = src[: src.index('/* ---------------- Fresh schema')]
start = src.index("$adapter  = new TutorAdapter();"); end = src.index('echo "--- Phase A:')
helpers = '\n'.join(l for l in src[start:end].split('\n') if not l.strip().startswith(('for (', 'person(', 'enrol(')))
stubs = src[src.index("if ( ! function_exists( 'wp_doing_ajax' ) )"): src.index('/* Tutor 4.2.5 UserPreference')]
pre = head + "$wpdb->raw( 'USE tq070' );\n$GLOBALS['schema'] = 16; $GLOBALS['clock'] = strtotime( '2027-02-20 08:00:00' );\n" + helpers + "\n" + stubs + "\nuse Tangnest\\ThinkingQuest\\Settings;\n$GLOBALS['opts']['tq_home_dashboard'] = null;\n"
for n in ('rb0100', 'rf0110'):
    b = io.open(S + n + '_body.php', encoding='utf-8').read()
    io.open(S + n + '.php', 'w', encoding='utf-8', newline='').write(pre + b + "\ncheck( 'no SQL errors', array(), $wpdb->errors );\necho \"\\n$pass of \" . ( $pass + $fail ) . \" checks passed.\\n\";\n}\n")
print('ok')
