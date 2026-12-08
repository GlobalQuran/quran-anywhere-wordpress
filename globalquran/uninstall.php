<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its settings and cached verse text.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'globalquran_settings' );

global $wpdb;
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_globalquran_' ) . '%', $wpdb->esc_like( '_transient_timeout_globalquran_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
