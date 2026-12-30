<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes its
 * settings and data, unless "Keep data when the plugin is deleted" is ticked
 * in its settings. On multisite every site is cleaned up.
 *
 * The roles saved for blocked users stay, so they can still be given back by hand:
 * they are in the _wp_user_blocking_roles user meta.
 *
 * @package WP_User_Blocking
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove the plugin's data from the current site.
 */
function wp_user_blocking_uninstall_site() {
	global $wpdb;

	if ( 'yes' === get_option( 'wp_user_blocking_keep_data' ) ) {
		return;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'wp_user_blocking_' ) . '%' ) );

	delete_option( 'wp_user_blocking_keep_data' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $wp_user_blocking_site_id ) {
		switch_to_blog( $wp_user_blocking_site_id );
		wp_user_blocking_uninstall_site();
		restore_current_blog();
	}
} else {
	wp_user_blocking_uninstall_site();
}
