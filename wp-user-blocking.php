<?php

/**
 * Plugin Name: WP User Blocking
 * Tested up to: 7.1.4
 * Plugin URI: https://github.com/Open-WP-Club/WP-User-Blocking
 * Description: A plugin to block users from entering the website with customizable message
 * Version: 1.3.0
 * Text Domain: wp-user-blocking
 * License: GPL-2.0-or-later
 * Author: OpenWPclub.com
 * Author URI: https://openwpclub.com
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.8
 * Requires PHP: 8.2
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WP_USER_BLOCKING_VERSION', '1.3.0' );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-user-blocking.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/class-admin.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-user-management.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/functions.php';

function run_wp_user_blocking() {
	$plugin = new User_Blocking();
	$plugin->run();

	if ( is_admin() ) {
		$admin = new User_Blocking_Admin();
		$admin->run();
	}
}

run_wp_user_blocking();
