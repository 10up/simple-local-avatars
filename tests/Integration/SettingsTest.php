<?php
/**
 * Tests the plugin's settings and admin screen output.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

/**
 * Settings sanitizing, settings fields, action links and script loading.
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
	 * A settings checkbox shows its description and reflects the saved value.
	 *
	 * @since x.x.x
	 */
	public function test_settings_checkbox_reflects_saved_value(): void {
		$plugin          = $this->new_plugin();
		$plugin->options = array( 'only' => 1 );

		ob_start();
		$plugin->avatar_settings_field(
			array(
				'key'  => 'only',
				'desc' => 'This is a description.',
			)
		);
		$output = ob_get_clean();

		$this->assertStringContainsString( 'This is a description.', $output );
		$this->assertStringContainsString( "checked='checked'", $output );

		$plugin->options = array( 'only' => 0 );

		ob_start();
		$plugin->avatar_settings_field( array( 'key' => 'only' ) );
		$output = ob_get_clean();

		$this->assertStringNotContainsString( 'checked', $output );
	}

	/**
	 * The plugin row gets a Settings link to the Discussion screen; other
	 * values pass through unchanged.
	 *
	 * @since x.x.x
	 */
	public function test_plugin_action_links_point_to_discussion_settings(): void {
		$this->assertFalse( $this->plugin()->plugin_filter_action_links( false ) );

		$links = $this->plugin()->plugin_filter_action_links( array() );

		$this->assertArrayHasKey( 'settings', $links );
		$this->assertStringContainsString( admin_url( 'options-discussion.php' ), $links['settings'] );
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
