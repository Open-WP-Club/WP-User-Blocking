<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class User_Blocking_Admin {

	public function run() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( plugin_dir_path( __DIR__ ) . 'wp-user-blocking.php' ), array( $this, 'add_plugin_action_links' ) );
		add_action( 'admin_post_export_blocked_emails', array( $this, 'export_blocked_emails' ) );
		add_action( 'admin_post_import_blocked_emails', array( $this, 'import_blocked_emails' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
	}

	public function add_admin_menu() {
		add_users_page(
			'WP User Blocking',
			'User Blocking',
			'manage_options',
			'wp-user-blocking',
			array( $this, 'settings_page' )
		);
	}

	public function register_settings() {
		register_setting( 'wp_user_blocking_options', 'wp_user_blocking_message', array( 'sanitize_callback' => 'sanitize_textarea_field' ) );
		register_setting( 'wp_user_blocking_options', 'wp_user_blocking_emails' );
		register_setting( 'wp_user_blocking_options', 'wp_user_blocking_ips' );
		register_setting( 'wp_user_blocking_options', 'wp_user_blocking_button_email', array( 'sanitize_callback' => 'sanitize_email' ) );
		register_setting( 'wp_user_blocking_options', 'wp_user_blocking_debug_mode' );
		register_setting( 'wp_user_blocking_options', 'wp_user_blocking_block_admins' );
		register_setting(
			'wp_user_blocking_options',
			'wp_user_blocking_keep_data',
			array(
				'type'              => 'string',
				'default'           => 'no',
				'sanitize_callback' => static fn( $value ) => 'yes' === $value ? 'yes' : 'no',
			)
		);
	}

	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-user-blocking' ) );
		}

		include plugin_dir_path( __FILE__ ) . 'views/settings-page.php';
	}

	public function add_plugin_action_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'users.php?page=wp-user-blocking' ) ) . '">' . esc_html__( 'Settings', 'wp-user-blocking' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	public function export_blocked_emails() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-user-blocking' ) );
		}
		check_admin_referer( 'wp_user_blocking_export' );

		$blocked_emails = get_option( 'wp_user_blocking_emails' );
		$filename       = 'blocked_emails_' . date( 'Y-m-d' ) . '.csv';

		header( 'Content-Type: text/csv' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array( 'Blocked Emails' ) );

		$emails = explode( "\n", $blocked_emails );
		foreach ( $emails as $email ) {
			fputcsv( $output, array( trim( $email ) ) );
		}

		fclose( $output );
		exit;
	}

	public function import_blocked_emails() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'wp-user-blocking' ) );
		}
		check_admin_referer( 'wp_user_blocking_import' );

		if ( isset( $_FILES['blocked_emails_file']['error'], $_FILES['blocked_emails_file']['name'], $_FILES['blocked_emails_file']['tmp_name'] ) && UPLOAD_ERR_OK === $_FILES['blocked_emails_file']['error'] ) {
			$file_name = sanitize_file_name( wp_unslash( $_FILES['blocked_emails_file']['name'] ) );
			// A temporary path set by PHP; is_uploaded_file() rejects anything else.
			$tmp_name = sanitize_text_field( $_FILES['blocked_emails_file']['tmp_name'] );

			if ( strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) !== 'csv' ) {
				wp_die( 'Please upload a CSV file.' );
			}

			if ( ! is_uploaded_file( $tmp_name ) ) {
				wp_die( 'There was an error uploading the file. Please try again.' );
			}

			$file_handle = fopen( $tmp_name, 'r' );
			if ( $file_handle === false ) {
				wp_die( 'Unable to open the uploaded file.' );
			}

			$emails = array();
			$row    = 0;
			while ( ( $data = fgetcsv( $file_handle, 1000, ',' ) ) !== false ) {
				++$row;
				if ( $row == 1 ) {
					// Skip the header row
					continue;
				}
				if ( isset( $data[0] ) && is_email( trim( $data[0] ) ) ) {
					$emails[] = strtolower( sanitize_email( trim( $data[0] ) ) );
				}
			}
			fclose( $file_handle );

			if ( empty( $emails ) ) {
				wp_die( 'No valid email addresses found in the CSV file.' );
			}

			$merged_emails = array_values( array_unique( array_merge( wpub_get_blocked_emails(), $emails ) ) );
			wpub_save_blocked_emails( $merged_emails );
			wpub_block_users_by_email( $merged_emails );

			wp_safe_redirect( admin_url( 'users.php?page=wp-user-blocking&import=success' ) );
			exit;
		} else {
			wp_die( 'There was an error uploading the file. Please try again.' );
		}
	}

	public function admin_notices() {
		// These query args come from this plugin's own redirects and only pick
		// which notice to show, so no nonce is needed.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['blocked'] ) ) {
			$blocked = absint( $_GET['blocked'] );
			if ( 1 === $blocked ) {
				echo '<div class="notice notice-success is-dismissible"><p>User has been blocked successfully.</p></div>';
			} elseif ( 0 === $blocked ) {
				echo '<div class="notice notice-error is-dismissible"><p>Failed to block user. Please try again.</p></div>';
			} else {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $blocked ) . ' user(s) have been blocked successfully.</p></div>';
			}
		}

		if ( isset( $_GET['unblocked'] ) ) {
			$unblocked = absint( $_GET['unblocked'] );
			if ( 1 === $unblocked ) {
				echo '<div class="notice notice-success is-dismissible"><p>User has been unblocked successfully.</p></div>';
			} elseif ( 0 === $unblocked ) {
				echo '<div class="notice notice-error is-dismissible"><p>Failed to unblock user. Please try again.</p></div>';
			} else {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $unblocked ) . ' user(s) have been unblocked successfully.</p></div>';
			}
		}

		if ( isset( $_GET['import'] ) && 'success' === $_GET['import'] ) {
			echo '<div class="notice notice-success is-dismissible"><p>Blocked emails have been imported successfully and associated users have been blocked.</p></div>';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
}
