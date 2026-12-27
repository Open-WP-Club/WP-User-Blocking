<?php
if (!defined('ABSPATH')) {
  exit;
}

class User_Blocking
{
  public function run()
  {
    add_action('init', array($this, 'init'));
    add_action('wp', array($this, 'block_users'));
  }

  public function init()
  {
    if (!get_role('blocked')) {
      $this->add_blocked_role();
    }
  }

  public function block_users()
  {
    if (wpub_is_debug_mode()) {
      return;
    }

    $user = wp_get_current_user();
    $user_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $is_admin = in_array('administrator', $user->roles, true);
    if ($is_admin && get_option('wp_user_blocking_block_admins') != 1) {
      return;
    }

    $email_blocked = $user->ID && wpub_is_email_blocked($user->user_email);
    $ip_blocked = $user_ip !== '' && in_array($user_ip, wpub_get_blocked_ips(), true);
    if (!$email_blocked && !$ip_blocked) {
      return;
    }

    // Only a blocked email changes the account. An IP is shared by everyone
    // behind it, so it only keeps the visitor out.
    if ($email_blocked) {
      wpub_apply_blocked_role($user);
    }

    $this->display_block_page();
  }

  private function display_block_page()
  {
    $message = get_option('wp_user_blocking_message');
    $button_email = get_option('wp_user_blocking_button_email');

    status_header(403);
    nocache_headers();
    include plugin_dir_path(__FILE__) . '../templates/blocked-page.php';
    exit;
  }

  public function add_blocked_role()
  {
    add_role(
      'blocked',
      __('Blocked', 'wp-user-blocking'),
      array(
        'read' => false,
        'edit_posts' => false,
        'delete_posts' => false,
      )
    );
  }
}
