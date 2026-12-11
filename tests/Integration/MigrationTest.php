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
	 * The migration record is only read when migrating, so it isn't autoloaded.
	 *
	 * @since x.x.x
	 */
	public function test_migrations_option_is_not_autoloaded(): void {
		global $simple_local_avatars;

		$user_id = self::factory()->user->create();
		update_user_meta( $user_id, $this->wp_user_avatar_key(), self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) );
		$simple_local_avatars->migrate_from_wp_user_avatar();

		$this->assertArrayNotHasKey( 'simple_local_avatars_migrations', wp_load_alloptions() );
	}

	/**
	 * A migration record saved as autoloaded by an earlier version stops being
	 * autoloaded on the next admin request.
	 *
	 * @since x.x.x
	 */
	public function test_admin_init_stops_autoloading_existing_migrations_option(): void {
		global $simple_local_avatars;

		update_option( 'simple_local_avatars_migrations', array( 'wp_user_avatar' => array( 1 ) ), true );
		$simple_local_avatars->admin_init();

		$this->assertArrayNotHasKey( 'simple_local_avatars_migrations', wp_load_alloptions() );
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
