<?php
// Test stand-in for WordPress dbDelta(): creates the table, or adds missing columns.
if ( ! function_exists( 'dbDelta' ) ) {
	function dbDelta( $sql ) {
		global $wpdb;
		if ( ! preg_match( '/CREATE TABLE\s+(\S+)\s*\((.*)\)\s*([^)]*);?\s*$/is', $sql, $m ) ) {
			return array();
		}
		$table = $m[1];
		if ( $wpdb->get_var( "SHOW TABLES LIKE '" . $table . "'" ) !== $table ) {
			$wpdb->query( $sql );
			return array();
		}
		$have = array_map( 'strtolower', $wpdb->get_col( "SHOW COLUMNS FROM {$table}" ) );
		foreach ( preg_split( '/,\s*\n/', trim( $m[2] ) ) as $line ) {
			$line = trim( $line );
			if ( preg_match( '/^(PRIMARY|UNIQUE|KEY|INDEX)\b/i', $line ) ) {
				continue;
			}
			$col = strtolower( strtok( $line, ' ' ) );
			if ( '' !== $col && ! in_array( $col, $have, true ) ) {
				$wpdb->query( "ALTER TABLE {$table} ADD COLUMN {$line}" );
			}
		}
		return array();
	}
}
