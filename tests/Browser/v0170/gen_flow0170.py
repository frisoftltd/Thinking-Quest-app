# Builds flow0170.php: the whole flow0150 run (WordPress and Tutor stand-ins, wpdb over mysqli,
# every 0.5-0.15 phase) with the 0.17.0 classroom-aware AccessService, then the 0.17.0 body
# (classroom scope on every route). Synthetic data only, database tq170.
# Usage: python gen_flow0170.py <repo>/tests/Browser
import io, sys
B = sys.argv[1].rstrip('/\\') + '/'
src = io.open(B + 't080/flow0150.php', encoding='utf-8', newline='').read()
def rep(a, b, n=1):
    global src
    assert src.count(a) == n, (a[:60], src.count(a))
    src = src.replace(a, b)
rep("define( 'ABSPATH', __DIR__ . '/fakewp/' );", "define( 'ABSPATH', dirname( __DIR__ ) . '/t080/fakewp/' );")
rep("tq070", "tq170", 4)
rep("$access   = new AccessService( $adapter, new AccessPolicy(), $audit );", "$access   = new AccessService( $adapter, new AccessPolicy(), $audit, new \\Tangnest\\ThinkingQuest\\Access\\ClassScope() );")
rep("if ( 33 === (int) $u ) { $x->roles = array( 'tutor_instructor' ); }", "if ( 33 === (int) $u ) { $x->roles = array( 'tutor_instructor' ); } if ( isset( $GLOBALS['roles'][ (int) $u ] ) ) { $x->roles = $GLOBALS['roles'][ (int) $u ]; }")
rep("function wp_safe_redirect( $u ) { throw new TQ_Exit( 'redirect' ); }", "function wp_safe_redirect( $u ) { $GLOBALS['redirect'] = $u; throw new TQ_Exit( 'redirect' ); }")
# get_users: 'fields' => 'all' gives user objects with roles (as WordPress does).
rep("""	$rows = $wpdb->get_results( 'SELECT ID, display_name FROM wp_users WHERE ID IN (' . implode( ',', $ids ) . ') ORDER BY ID' );
	return $rows;""", """	$rows = $wpdb->get_results( 'SELECT ID, display_name FROM wp_users WHERE ID IN (' . implode( ',', $ids ) . ') ORDER BY ID' );
	if ( 'all' === ( $args['fields'] ?? '' ) ) { foreach ( $rows as $i => $r ) { $x = new WP_User(); $x->ID = (int) $r->ID; $x->display_name = $r->display_name; $x->roles = $GLOBALS['roles'][ (int) $r->ID ] ?? array( 'subscriber' ); $rows[ $i ] = $x; } }
	return $rows;""")
# In 0.17.0 the target schema is 22 (Migrator tests cover maybe_migrate; this copy skips the 0.15.0 call).
rep("check( 'V4-1: target schema 20, activities v4 schema const', array( 20, 20 ),", "check( 'V4-1: target schema 22 (0.17.0), activities v4 schema const', array( 22, 20 ),")
rep("check( 'V4-2: maybe_migrate at 20 does nothing', true, ( new MG150() )->maybe_migrate() );", "/* 0.17.0 copy: maybe_migrate at 20 would run 21 and 22 here; see MigratorReadyTest and Phase CA. */")
body = io.open(B + 'v0170/flow0170_body.php', encoding='utf-8').read()
anchor = 'echo "--- Phase X91 (0.9.1)'
assert src.count(anchor) == 1
src = src.replace(anchor, body + '\n' + anchor)
io.open(B + 'v0170/flow0170.php', 'w', encoding='utf-8', newline='').write(src)
print('ok')

# rb0160.php: the bootstrap head only (no flow phases) plus the rollback body, for the 0.16.0 code.
head = src[: src.index('/* ---------------- Fresh schema')]
head = head.replace("return in_array( (int) $u, array( 30, 31, 33 ), true ); }", "return in_array( (int) $u, array( 30, 31, 33, 34, 35 ), true ); }")
rb = io.open(B + 'v0170/rb0160_body.php', encoding='utf-8').read()
io.open(B + 'v0170/rb0160.php', 'w', encoding='utf-8', newline='').write(head + rb + '\n}\n')
print('rb ok')
