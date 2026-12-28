<?php
/**
 * Uninstall handler for smoxy.
 *
 * Runs when the plugin is deleted from the Plugins screen. Removes the
 * options, transients and cron events created by the plugin and its bundled
 * update checker so no residue is left behind. On multisite, WordPress runs
 * this file once for the whole network, so every site is cleaned.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$smoxy_uninstall_site = static function (): void {
	global $wpdb;

	delete_option( 'smoxy_settings' );

	// The update checker clears its cron event on deactivation, but only for
	// the site the deactivation ran on.
	wp_clear_scheduled_hook( 'puc_cron_check_updates-smoxy' );

	$transient_like = $wpdb->esc_like( '_transient_smoxy_purge_notice_' ) . '%';
	$timeout_like   = $wpdb->esc_like( '_transient_timeout_smoxy_purge_notice_' ) . '%';

	// Iterate transients first so persistent object caches get a chance to invalidate before the rows are removed.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall sweep; no cache layer to consult for option_name lookups.
	$rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $transient_like ) );
	foreach ( (array) $rows as $option_name ) {
		delete_transient( (string) preg_replace( '/^_transient_/', '', $option_name ) );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Belt-and-braces sweep of any orphaned rows (e.g. timeouts) the loop above did not clear.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $transient_like, $timeout_like ) );
};

if ( is_multisite() ) {
	$smoxy_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $smoxy_site_ids as $smoxy_site_id ) {
		switch_to_blog( $smoxy_site_id );
		$smoxy_uninstall_site();
		restore_current_blog();
	}
} else {
	$smoxy_uninstall_site();
}

// State of the bundled update checker (last check, available update), stored once per network.
delete_site_option( 'external_updates-smoxy' );
