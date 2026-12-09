<?php
/**
 * Bootstraps the PHPUnit integration tests.
 *
 * @package SimpleLocalAvatars
 */

define( 'TESTS_REPO_ROOT_DIR', dirname( __DIR__ ) );

/*
 * The plugin silently does nothing when the Composer-installed 10up-lib/
 * directory is missing, which would let tests run against an inactive plugin.
 */
if ( ! is_readable( TESTS_REPO_ROOT_DIR . '/10up-lib/wp-compat-validation-tool/src/Validator.php' ) ) {
	fwrite( STDERR, "10up-lib/ is missing. Run `composer install` before running the tests.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	exit( 1 );
}

/*
 * The multisite run (npm run test:php:multisite) treats the plugin as network
 * activated, so the network settings (mode, enforced options, shared avatars)
 * are exercised. The plugin is loaded as a must-use plugin below, which never
 * puts it in active_sitewide_plugins, so the constant is set here.
 */
if ( '1' === getenv( 'WP_MULTISITE' ) ) {
	define( 'SLA_IS_NETWORK', true );
}

// Composer autoload also loads the PHPUnit Polyfills the WP test library requires.
if ( file_exists( TESTS_REPO_ROOT_DIR . '/vendor/autoload.php' ) ) {
	require_once TESTS_REPO_ROOT_DIR . '/vendor/autoload.php';
}

// Find the WordPress test library. wp-env sets WP_TESTS_DIR; wp-phpunit sets WP_PHPUNIT__DIR.
if ( false !== getenv( 'WP_TESTS_DIR' ) ) {
	$_test_root = getenv( 'WP_TESTS_DIR' );
} elseif ( false !== getenv( 'WP_DEVELOP_DIR' ) ) {
	$_test_root = getenv( 'WP_DEVELOP_DIR' ) . '/tests/phpunit';
} elseif ( false !== getenv( 'WP_PHPUNIT__DIR' ) ) {
	$_test_root = getenv( 'WP_PHPUNIT__DIR' );
} else {
	$_test_root = '/tmp/wordpress-tests-lib';
}

// Gives access to tests_add_filter().
require_once $_test_root . '/includes/functions.php';

// Load the plugin as a must-use plugin so it is active for every test.
tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		require TESTS_REPO_ROOT_DIR . '/simple-local-avatars.php';
	}
);

// Start up the WP testing environment.
require $_test_root . '/includes/bootstrap.php';

// Shared base class for the integration tests.
require_once __DIR__ . '/Integration/AvatarTestCase.php';
