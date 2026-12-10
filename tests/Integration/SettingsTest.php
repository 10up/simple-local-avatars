<?php
/**
 * Tests the plugin's settings and admin screen output.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

/**
 * Settings sanitizing and script loading.
 *
 * @since x.x.x
 */
class SettingsTest extends AvatarTestCase {

	/**
	 * Restores the script queue.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		wp_dequeue_script( 'simple-local-avatars' );

		parent::tear_down();
	}

	/**
	 * Saved settings become 0/1 flags; the shared flag exists only on multisite.
	 *
	 * @group ms-excluded
	 *
	 * @since x.x.x
	 */
	public function test_sanitize_options_on_single_site(): void {
		$this->assertSame(
			array(
				'caps' => 1,
				'only' => 0,
			),
			$this->plugin()->sanitize_options( array( 'caps' => true ) )
		);
	}

	/**
	 * The avatar script loads on the profile screen only, not on other screens.
	 *
	 * @since x.x.x
	 */
	public function test_script_loads_on_profile_screen_only(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$this->plugin()->enqueue_scripts( 'index.php' );
		$this->assertFalse( wp_script_is( 'simple-local-avatars', 'enqueued' ) );

		$this->plugin()->enqueue_scripts( 'profile.php' );
		$this->assertTrue( wp_script_is( 'simple-local-avatars', 'enqueued' ) );
	}
}
