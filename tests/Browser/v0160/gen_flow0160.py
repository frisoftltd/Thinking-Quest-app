# Builds flow0160.php and worker0160.php from the flow0150 bootstrap (WordPress and Tutor stand-ins,
# wpdb over mysqli) plus the 0.16.0 bodies. Synthetic data only.
# Usage: python gen_flow0160.py <repo>/tests/Browser
import io, sys
B = sys.argv[1].rstrip('/\\') + '/'
src = io.open(B + 't080/flow0150.php', encoding='utf-8', newline='').read()
head = src[: src.index('/* ---------------- Fresh schema')]
def rep(a, b):
    global head
    assert head.count(a) == 1, a[:60]
    head = head.replace(a, b)
rep("define( 'ABSPATH', __DIR__ . '/fakewp/' );", "define( 'ABSPATH', dirname( __DIR__ ) . '/t080/fakewp/' );")
# Approved instructors 30, 31, 33, 34, 35 (32 = pending applicant).
rep("return in_array( (int) $u, array( 30, 31, 33 ), true ); }", "return in_array( (int) $u, array( 30, 31, 33, 34, 35 ), true ); }")
# Roles per user (a parent account).
rep("if ( 33 === (int) $u ) { $x->roles = array( 'tutor_instructor' ); }", "if ( 33 === (int) $u ) { $x->roles = array( 'tutor_instructor' ); } if ( isset( $GLOBALS['roles'][ (int) $u ] ) ) { $x->roles = $GLOBALS['roles'][ (int) $u ]; }")
# Transients keyed by name.
rep("function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transient'] = $v; return true; } function get_transient( $k ) { return $GLOBALS['transient'] ?? false; } function delete_transient( $k ) { $GLOBALS['transient_deleted'][] = $k; $GLOBALS['transient'] = false; return true; }",
    "function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; } function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; } function delete_transient( $k ) { unset( $GLOBALS['transients'][ $k ] ); return true; }")
# Query args as a real query string; redirects remembered.
rep("if ( is_array( $a ) ) { return $u; }", "if ( is_array( $a ) ) { return $u . ( false === strpos( $u, '?' ) ? '?' : '&' ) . http_build_query( $a ); }")
rep("function wp_safe_redirect( $u ) { throw new TQ_Exit( 'redirect' ); }", "function wp_safe_redirect( $u ) { $GLOBALS['redirect'] = $u; throw new TQ_Exit( 'redirect' ); }")
# get_users: one query; 'fields' => 'all' gives user objects with roles (as WordPress does).
rep("""	$rows = $wpdb->get_results( 'SELECT ID, display_name FROM wp_users WHERE ID IN (' . implode( ',', $ids ) . ') ORDER BY ID' );
	return $rows;""", """	$rows = $wpdb->get_results( 'SELECT ID, display_name FROM wp_users WHERE ID IN (' . implode( ',', $ids ) . ') ORDER BY ID' );
	if ( 'all' === ( $args['fields'] ?? '' ) ) { foreach ( $rows as $i => $r ) { $x = new WP_User(); $x->ID = (int) $r->ID; $x->display_name = $r->display_name; $x->roles = $GLOBALS['roles'][ (int) $r->ID ] ?? array( 'subscriber' ); $rows[ $i ] = $x; } }
	return $rows;""")
for name in ('flow0160', 'worker0160', 'rb0150'):
    body = io.open(B + 'v0160/' + name + '_body.php', encoding='utf-8').read()
    io.open(B + 'v0160/' + name + '.php', 'w', encoding='utf-8', newline='').write(head + body + '\n}\n')
print('ok')
