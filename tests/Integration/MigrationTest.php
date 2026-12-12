<?php
/**
 * Tests migrating avatars from WP User Avatar / ProfilePress.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

use WP_Ajax_UnitTestCase;
use WPAjaxDieContinueException;
use WPAjaxDieStopException;

/**
 * The migration from WP User Avatar and its AJAX action.
 *
 * @since x.x.x
 */
class MigrationTest extends WP_Ajax_UnitTestCase {

	/**
	 * An admin's migration gives users their WP User Avatar image, records
	 * them, and a second run migrates nobody again.
	 *
	 * @since x.x.x
	 */
	public function test_migration_assigns_avatars_once(): void {
		global $simple_local_avatars;

		$user_id  = self::factory()->user->create();
		$image_id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		update_user_meta( $user_id, $this->wp_user_avatar_key(), $image_id );

		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin_id );
		}
		wp_set_current_user( $admin_id );
		$this->migrate();

		$this->assertSame( array( 'count' => 1 ), json_decode( $this->_last_response, true ) );
		$this->assertSame( $image_id, get_user_meta( $user_id, 'simple_local_avatar', true )['media_id'] );
		$this->assertContains( $user_id, get_option( 'simple_local_avatars_migrations' )['wp_user_avatar'] );

		// The migrations option is only read while migrating, so it must not
		// be autoloaded on every request.
		global $wpdb;
		$autoload = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM $wpdb->options WHERE option_name = %s", 'simple_local_avatars_migrations' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$this->assertContains( $autoload, array( 'off', 'no' ) );

		$this->assertSame( 0, $simple_local_avatars->migrate_from_wp_user_avatar(), 'Migrated users are not migrated again.' );
	}

	/**
	 * A user who can't manage options can't run the migration.
	 *
	 * @since x.x.x
	 */
	public function test_users_without_manage_options_cannot_migrate(): void {
		$user_id = self::factory()->user->create();
		update_user_meta( $user_id, $this->wp_user_avatar_key(), self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->migrate();

		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar', true ) );
		$this->assertFalse( get_option( 'simple_local_avatars_migrations' ) );
	}

	/**
	 * Returns the main site's WP User Avatar meta key.
	 *
	 * @since x.x.x
	 *
	 * @return string
	 */
	private function wp_user_avatar_key(): string {
		global $wpdb;

		return $wpdb->get_blog_prefix( 1 ) . 'user_avatar';
	}

	/**
	 * Sends the migration request with a valid nonce.
	 *
	 * @since x.x.x
	 */
	private function migrate(): void {
		$_POST['migrateFromWpUserAvatarNonce'] = wp_create_nonce( 'migrate_from_wp_user_avatar_nonce' );

		try {
			$this->_handleAjax( 'migrate_from_wp_user_avatar' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		} catch ( WPAjaxDieStopException $e ) {
			unset( $e );
		}
	}
}
