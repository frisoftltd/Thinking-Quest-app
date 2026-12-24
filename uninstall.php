<?php
/**
 * Uninstall: removes only the plugin's transients. Tables, records, the audit log and
 * options are kept on purpose.
 *
 * @package Tangnest\ThinkingQuest
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_site_transient( 'tq_github_release' );
delete_site_transient( 'tq_github_error' );
delete_transient( 'tq_github_release' );
delete_transient( 'tq_github_error' );
delete_transient( 'tq_files_protection' ); // 0.3.6 evidence folder check. Evidence files are kept, like the tables.

// Short-lived settings-screen messages: tq_admin_result_{user_id}.
global $wpdb;
$tq_like = $wpdb->esc_like( '_transient_tq_admin_result_' ) . '%';
$tq_rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $tq_like ) );
foreach ( (array) $tq_rows as $tq_name ) {
	delete_transient( substr( $tq_name, strlen( '_transient_' ) ) );
}
