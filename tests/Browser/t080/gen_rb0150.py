# Builds rb0142.php (0.14.2 code) that opens the schema-20 database left by flow0150.php.
import io, sys
S = sys.argv[1] + '/t080/'
src = io.open(S + 'flow0150.php', encoding='utf-8', newline='').read()
head = src[: src.index('/* ---------------- Fresh schema')]
start = src.index("$adapter  = new TutorAdapter();"); end = src.index('echo "--- Phase A:')
helpers = '\n'.join(l for l in src[start:end].split('\n') if not l.strip().startswith(('for (', 'person(', 'enrol(')))
stubs = src[src.index("if ( ! function_exists( 'wp_doing_ajax' ) )"): src.index('/* Tutor 4.2.5 UserPreference')]
pre = head + "$wpdb->raw( 'USE tq070' );\n$GLOBALS['schema'] = 20; $GLOBALS['clock'] = strtotime( '2027-06-20 08:00:00' );\ndefine( 'TQ_VERSION_UNDER_TEST', ( function () { preg_match( \"/define\\\\( 'TQ_VERSION', '([^']+)'/\", file_get_contents( TQ_PLUGIN_DIR . 'tangnest-thinking-quest.php' ), $m ); return $m[1]; } )() );\n" + helpers + "\n" + stubs + "\nuse Tangnest\\ThinkingQuest\\Settings;\n$GLOBALS['opts']['tq_home_dashboard'] = null;\n"
b = io.open(S + 'rb0142_body.php', encoding='utf-8').read()
io.open(S + 'rb0142.php', 'w', encoding='utf-8', newline='').write(pre + b + "\ncheck( 'no SQL errors', array(), $wpdb->errors );\necho \"\\n$pass of \" . ( $pass + $fail ) . \" checks passed.\\n\";\nexit( $fail ? 1 : 0 );\n}\n")
print('ok')
