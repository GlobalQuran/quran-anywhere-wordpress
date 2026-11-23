<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings and cached verse text.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'globalquran_settings' );
// the 1.x options, in case the plugin is deleted without ever being updated
delete_option( 'gq_key' );
delete_option( 'gq_css_url' );
delete_option( 'gq_css_print_url' );

global $wpdb;
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_gq_' ) . '%', $wpdb->esc_like( '_transient_timeout_gq_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
