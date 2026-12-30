<?php
/**
 * The page a blocked visitor sees.
 *
 * @var string $message      the block message from the settings
 * @var string $button_email the contact email from the settings
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<?php
	wp_enqueue_style( 'wp-user-blocking', plugins_url( 'assets/css/wp-user-blocking.css', __DIR__ ), array(), WP_USER_BLOCKING_VERSION );
	wp_print_styles( 'wp-user-blocking' );
	?>
</head>
<body class="wp-user-blocking-page">
	<div class="wp-user-blocking-container">
	<div class="wp-user-blocking-message"><?php echo wp_kses_post( wpautop( $message ? $message : __( 'Your access to this website has been blocked.', 'wp-user-blocking' ) ) ); ?></div>
	<?php if ( is_email( $button_email ) ) : ?>
		<a class="wp-user-blocking-button" href="<?php echo esc_url( 'mailto:' . $button_email ); ?>"><?php esc_html_e( 'Contact us', 'wp-user-blocking' ); ?></a>
	<?php endif; ?>
	</div>
</body>
</html>
