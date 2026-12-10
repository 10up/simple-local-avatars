<?php
/**
 * Tests the uninstall cleanup.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

/**
 * What uninstalling the plugin removes.
 *
 * @since x.x.x
 */
class UninstallTest extends AvatarTestCase {

	/**
	 * Uninstalling removes users' avatars and the plugin's settings.
	 *
	 * @since x.x.x
	 */
	public function test_uninstall_removes_avatars_and_settings(): void {
		$user_id = self::factory()->user->create();
		$this->plugin()->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );
		update_user_meta( $user_id, 'simple_local_avatar_rating', 'PG' );
		update_option( 'simple_local_avatars', array( 'caps' => 1 ) );
		update_option( 'simple_local_avatars_migrations', array( 'wp_user_avatar' => array( $user_id ) ) );

		simple_local_avatars_uninstall();

		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar', true ) );
		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar_rating', true ) );
		$this->assertFalse( get_option( 'simple_local_avatars' ) );
		$this->assertFalse( get_option( 'simple_local_avatars_migrations' ) );
	}
}
