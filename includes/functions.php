<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** User meta that keeps a blocked user's roles, to give them back on unblock. */
const WPUB_SAVED_ROLES_META = '_wp_user_blocking_roles';

function wpub_is_debug_mode() {
	if ( defined( 'WP_USER_BLOCKING_DEBUG' ) && WP_USER_BLOCKING_DEBUG ) {
		return true;
	}
	return get_option( 'wp_user_blocking_debug_mode' ) == 1;
}

/** @return string[] lower-case blocked emails */
function wpub_get_blocked_emails() {
	$emails = explode( "\n", (string) get_option( 'wp_user_blocking_emails', '' ) );
	return array_values(
		array_filter(
			array_map(
				function ( $email ) {
					return strtolower( trim( $email ) );
				},
				$emails
			)
		)
	);
}

/** @return string[] */
function wpub_get_blocked_ips() {
	$ips = explode( "\n", (string) get_option( 'wp_user_blocking_ips', '' ) );
	return array_values( array_filter( array_map( 'trim', $ips ) ) );
}

function wpub_save_blocked_emails( array $emails ) {
	update_option( 'wp_user_blocking_emails', implode( "\n", array_unique( array_filter( $emails ) ) ) );
}

function wpub_is_email_blocked( $email ) {
	return $email !== '' && in_array( strtolower( $email ), wpub_get_blocked_emails(), true );
}

/**
 * Whether a user may be given the blocked role: never the user doing it,
 * and administrators only when "Block Admins" is on.
 */
function wpub_can_block( $user ) {
	if ( ! $user || ! $user->ID || $user->ID === get_current_user_id() ) {
		return false;
	}
	if ( in_array( 'administrator', (array) $user->roles, true ) && get_option( 'wp_user_blocking_block_admins' ) != 1 ) {
		return false;
	}
	return true;
}

/** Give a user the blocked role, keeping their roles to give back later. */
function wpub_apply_blocked_role( $user ) {
	if ( in_array( 'blocked', (array) $user->roles, true ) ) {
		return;
	}
	update_user_meta( $user->ID, WPUB_SAVED_ROLES_META, array_values( (array) $user->roles ) );
	$user->set_role( 'blocked' );
}

function wpub_block_user( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! wpub_can_block( $user ) ) {
		return false;
	}

	$emails   = wpub_get_blocked_emails();
	$emails[] = strtolower( $user->user_email );
	wpub_save_blocked_emails( $emails );
	wpub_apply_blocked_role( $user );
	return true;
}

function wpub_unblock_user( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return false;
	}

	$saved = get_user_meta( $user->ID, WPUB_SAVED_ROLES_META, true );
	$roles = is_array( $saved ) && $saved ? $saved : array( get_option( 'default_role', 'subscriber' ) );
	$user->set_role( array_shift( $roles ) );
	foreach ( $roles as $role ) {
		$user->add_role( $role );
	}
	delete_user_meta( $user->ID, WPUB_SAVED_ROLES_META );

	wpub_save_blocked_emails( array_diff( wpub_get_blocked_emails(), array( strtolower( $user->user_email ) ) ) );
	return true;
}

function wpub_block_users_by_email( $emails ) {
	foreach ( get_users( array( 'search_columns' => array( 'user_email' ) ) ) as $user ) {
		if ( in_array( strtolower( $user->user_email ), $emails, true ) && wpub_can_block( $user ) ) {
			wpub_apply_blocked_role( $user );
		}
	}
}

function wpub_add_debug_info() {
	if ( ! current_user_can( 'manage_options' ) || ! WP_DEBUG ) {
		return;
	}

	$user         = wp_get_current_user();
	$user_ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$block_admins = get_option( 'wp_user_blocking_block_admins' ) == 1;
	$is_admin     = in_array( 'administrator', $user->roles, true );

	echo "<!-- WP User Blocking Debug:\n";
	echo 'Current user email: ' . esc_html( $user->user_email ) . "\n";
	echo 'Current user IP: ' . esc_html( $user_ip ) . "\n";
	echo 'Blocked emails: ' . esc_html( implode( ', ', wpub_get_blocked_emails() ) ) . "\n";
	echo 'Blocked IPs: ' . esc_html( implode( ', ', wpub_get_blocked_ips() ) ) . "\n";
	echo 'User should be blocked (email): ' . ( wpub_is_email_blocked( $user->user_email ) ? 'Yes' : 'No' ) . "\n";
	echo 'User should be blocked (IP): ' . ( in_array( $user_ip, wpub_get_blocked_ips(), true ) ? 'Yes' : 'No' ) . "\n";
	echo 'User is admin: ' . ( $is_admin ? 'Yes' : 'No' ) . "\n";
	echo 'Block admins setting: ' . ( $block_admins ? 'ON' : 'OFF' ) . "\n";
	echo 'Debug mode: ' . ( wpub_is_debug_mode() ? 'ON' : 'OFF' ) . "\n";
	echo '-->';
}

// Add the debug info to the footer
add_action( 'wp_footer', 'wpub_add_debug_info' );
