<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
$root = $argv[1];
spl_autoload_register( function ( $c ) use ( $root ) {
	$p = 'Tangnest\\ThinkingQuest\\';
	if ( strpos( $c, $p ) === 0 ) { $f = $root . '/src/' . str_replace( '\\', '/', substr( $c, strlen( $p ) ) ) . '.php'; if ( is_file( $f ) ) require $f; }
} );
$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/src' ) );
$n = 0;
foreach ( $it as $file ) {
	if ( substr( $file, -4 ) !== '.php' ) continue;
	$class = 'Tangnest\\ThinkingQuest\\' . str_replace( array( '/', '.php' ), array( '\\', '' ), substr( str_replace( '\\', '/', (string) $file ), strlen( $root . '/src/' ) ) );
	if ( ! class_exists( $class ) && ! interface_exists( $class ) ) { echo "MISSING $class\n"; exit( 1 ); }
	$n++;
}
foreach ( Tangnest\ThinkingQuest\Install\Migrator::migrations() as $num => $cls ) {
	if ( ! in_array( 'Tangnest\ThinkingQuest\Install\Migrations\Migration', class_implements( $cls ), true ) ) { echo "BAD $cls\n"; exit( 1 ); }
}
echo "Loaded $n classes/interfaces OK; migrations target " . Tangnest\ThinkingQuest\Install\Migrator::target_version() . "\n";
