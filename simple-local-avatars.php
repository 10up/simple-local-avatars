<?php
/**
 * Plugin Name:       Simple Local Avatars
 * Plugin URI:        https://10up.com/plugins/simple-local-avatars-wordpress/
 * Description:       Adds an avatar upload field to user profiles. Generates requested sizes on demand, just like Gravatar! Simple and lightweight.
 * Version:           2.8.6
 * Requires at least: 7.0
 * Requires PHP:      8.2
 * Author:            10up
 * Author URI:        https://10up.com
 * License:           GPL-2.0-or-later
 * License URI:       https://spdx.org/licenses/GPL-2.0-or-later.html
 * Text Domain:       simple-local-avatars
 *
 * @package           SimpleLocalAvatars
 */

define( 'SLA_MINIMUM_PHP_VERSION', '8.2' );

/*
 * Stop on PHP versions the plugin does not support, before loading code that
 * needs a newer one. This file has to keep parsing on those versions.
 */
if ( version_compare( PHP_VERSION, SLA_MINIMUM_PHP_VERSION, '<' ) ) {
	add_action( 'admin_notices', 'simple_local_avatars_php_version_notice' );
	return;
}

/**
 * Shows an admin notice when the site's PHP version is not supported.
 */
function simple_local_avatars_php_version_notice() {
	?>
	<div class="notice notice-error">
		<p><strong><?php esc_html_e( 'Simple Local Avatars error:', 'simple-local-avatars' ); ?></strong></p>
		<p>
			<?php
			// translators: %s: PHP version
			printf( esc_html__( 'The minimum PHP version required is %s', 'simple-local-avatars' ), esc_html( SLA_MINIMUM_PHP_VERSION ) );
			?>
		</p>
	</div>
	<?php
}

define( 'SLA_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once __DIR__ . '/includes/class-simple-local-avatars.php';

// Global constants.
define( 'SLA_VERSION', '2.8.6' );
define( 'SLA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

if ( ! defined( 'SLA_IS_NETWORK' ) ) {
	define( 'SLA_IS_NETWORK', Simple_Local_Avatars::is_network( plugin_basename( __FILE__ ) ) );
}

/**
 * Init the plugin.
 */
global $simple_local_avatars;
$simple_local_avatars = new Simple_Local_Avatars();

/**
 * More efficient to call simple local avatar directly in theme and avoid
 * gravatar setup.
 *
 * Since 2.2, This function is only a proxy for get_avatar due to internal changes.
 *
 * @param int|string|object $id_or_email     A user ID,  email address, or comment object
 * @param int               $size            Size of the avatar image
 * @param string            $default_url     URL to a default image to use if no avatar is available
 * @param string            $alt             Alternate text to use in image tag. Defaults to blank
 * @param array             $args            Optional. Extra arguments to retrieve the avatar.
 *
 * @return string <img> tag for the user's avatar
 */
function get_simple_local_avatar( $id_or_email, $size = 96, $default_url = '', $alt = '', $args = array() ) {
	return apply_filters( 'simple_local_avatar', get_avatar( $id_or_email, $size, $default_url, $alt, $args ) );
}

register_uninstall_hook( __FILE__, 'simple_local_avatars_uninstall' );
/**
 * On uninstallation, remove the custom field from the users and delete the local avatars
 */
function simple_local_avatars_uninstall() {
	$simple_local_avatars = new Simple_Local_Avatars();
	$users                = get_users(
		array(
			'meta_key' => 'simple_local_avatar', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'fields'   => 'ids',
		)
	);

	foreach ( $users as $user_id ) :
		$simple_local_avatars->avatar_delete( $user_id );
	endforeach;

	delete_option( 'simple_local_avatars' );
	delete_option( 'simple_local_avatars_migrations' );
}
