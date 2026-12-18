<?php
/**
 * Removes all plugin data when the plugin is deleted from the Plugins screen.
 *
 * @package PolarBearTrafficSources
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

foreach ( array( 'pbctst_sessions', 'pbctst_pageviews', 'pbctst_crawlers' ) as $pbctst_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own tables on uninstall.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . $pbctst_table ) );
}

delete_option( 'pbctst_settings' );
delete_option( 'pbctst_db_version' );
wp_clear_scheduled_hook( 'pbctst_daily_cleanup' );
