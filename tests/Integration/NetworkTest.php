<?php
/**
 * Tests the network-level settings and avatar sharing on multisite.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

use Simple_Local_Avatars;

/**
 * Network activation, network mode, enforced settings and shared avatars.
 *
 * The multisite run (npm run test:php:multisite) treats the plugin as network
 * activated; see tests/bootstrap.php.
 *
 * @since x.x.x
 */
class NetworkTest extends AvatarTestCase {

	/**
	 * Leaves the network admin screen a test switched to and clears the form.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		$GLOBALS['current_screen'] = null;
		$_POST                     = array();

		parent::tear_down();
	}

	/**
	 * On a single site the network settings have no effect.
	 *
	 * @group ms-excluded
	 *
	 * @since x.x.x
	 */
	public function test_network_settings_have_no_effect_on_single_site(): void {
		update_option( 'active_sitewide_plugins', array( SLA_PLUGIN_BASENAME => time() ) );
		update_option( 'simple_local_avatars_mode', 'enforce' );

		$plugin = $this->new_plugin();

		$this->assertFalse( Simple_Local_Avatars::is_network( SLA_PLUGIN_BASENAME ) );
		$this->assertSame( 'default', $plugin->get_network_mode() );
		$this->assertFalse( $plugin->is_enforced() );
		$this->assertFalse( $plugin->is_avatar_shared() );
	}

	/**
	 * The plugin counts as network activated when it is active network-wide.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_network_activation_is_detected(): void {
		update_site_option( 'active_sitewide_plugins', array( SLA_PLUGIN_BASENAME => time() ) );
		$this->assertTrue( Simple_Local_Avatars::is_network( SLA_PLUGIN_BASENAME ) );

		update_site_option( 'active_sitewide_plugins', array() );
		$this->assertFalse( Simple_Local_Avatars::is_network( SLA_PLUGIN_BASENAME ) );
	}

	/**
	 * Enforced settings are locked on site screens but not in the network admin.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_enforced_outside_network_admin_only(): void {
		update_site_option( 'simple_local_avatars_mode', 'enforce' );

		$this->assertTrue( $this->plugin()->is_enforced() );
		$this->assertSame( ' sla-enforced', $this->plugin()->admin_body_class( '' ) );

		set_current_screen( 'dashboard-network' );

		$this->assertFalse( $this->plugin()->is_enforced() );
	}

	/**
	 * In default mode site screens aren't locked.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_default_mode_does_not_lock_site_settings(): void {
		update_site_option( 'simple_local_avatars_mode', 'default' );

		$this->assertFalse( $this->plugin()->is_enforced() );
		$this->assertSame( '', $this->plugin()->admin_body_class( '' ) );
	}

	/**
	 * Avatars are shared across the network unless sharing is turned off.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_avatars_shared_unless_turned_off(): void {
		$plugin = $this->new_plugin();

		$plugin->options = array( 'shared' => 1 );
		$this->assertTrue( $plugin->is_avatar_shared() );

		$plugin->options = array();
		$this->assertTrue( $plugin->is_avatar_shared() );

		$plugin->options = array( 'shared' => 0 );
		$this->assertFalse( $plugin->is_avatar_shared() );
	}

	/**
	 * Saved settings include the shared flag on multisite.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_sanitize_options_includes_shared_flag(): void {
		$this->assertSame(
			array(
				'caps'   => 0,
				'only'   => 0,
				'shared' => 1,
			),
			$this->plugin()->sanitize_options( array( 'shared' => true ) )
		);
	}

	/**
	 * A shared avatar uploaded on one site is served on another site, checked
	 * against the site the attachment lives on.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_shared_avatar_is_served_on_other_sites(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );

		$local_avatar       = get_user_meta( $user_id, 'simple_local_avatar', true );
		$local_avatar['96'] = 'https://example.com/avatar-96x96.png';
		update_user_meta( $user_id, 'simple_local_avatar', $local_avatar );

		switch_to_blog( self::factory()->blog->create() );
		// Turn sharing on for the new site.
		update_option(
			'simple_local_avatars',
			array(
				'caps'   => 0,
				'only'   => 0,
				'shared' => 1,
			)
		);
		$url = $this->new_plugin()->get_simple_local_avatar_url( $user_id, 96 );
		restore_current_blog();

		$this->assertSame( 'https://example.com/avatar-96x96.png', $url );
	}

	/**
	 * In enforce mode the network settings replace each site's settings; in
	 * default mode each site keeps its own.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_enforce_mode_replaces_site_settings(): void {
		$site_settings    = array(
			'caps'   => 0,
			'only'   => 0,
			'shared' => 1,
		);
		$network_settings = array(
			'caps'   => 1,
			'only'   => 1,
			'shared' => 0,
		);
		update_option( 'simple_local_avatars', $site_settings );
		update_site_option( 'simple_local_avatars', $network_settings );

		update_site_option( 'simple_local_avatars_mode', 'enforce' );
		$this->assertSame( $network_settings, get_option( 'simple_local_avatars' ) );

		update_site_option( 'simple_local_avatars_mode', 'default' );
		$this->assertSame( $site_settings, get_option( 'simple_local_avatars' ) );
	}

	/**
	 * In default mode a new site gets its own sanitized settings.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_new_site_gets_its_own_settings_in_default_mode(): void {
		update_site_option( 'simple_local_avatars_mode', 'default' );

		$site_id = self::factory()->blog->create();

		$this->assertSame( array( 'caps', 'only', 'shared' ), array_keys( get_blog_option( $site_id, 'simple_local_avatars' ) ) );
	}

	/**
	 * Saving the network settings stores the mode and each posted setting
	 * as a 0/1 flag; settings that weren't posted are left out.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_network_settings_save_mode_and_flags(): void {
		$_POST['simple_local_avatars'] = array(
			'mode'   => 'enforce',
			'only'   => '1',
			'shared' => '',
			'other'  => '1',
		);

		Simple_Local_Avatars::save_network_settings();

		$this->assertSame( 'enforce', get_site_option( 'simple_local_avatars_mode' ) );
		$this->assertSame(
			array(
				'only'   => 1,
				'shared' => 0,
			),
			get_site_option( 'simple_local_avatars' )
		);
	}

	/**
	 * A shared size uses the origin site's upload URL even when requested elsewhere.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_shared_size_uses_origin_upload_url(): void {
		$user_id = self::factory()->user->create();
		$site_id = self::factory()->blog->create();
		$plugin  = $this->plugin();
		$plugin->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );
		$this->store_size( 'simple_local_avatar', $user_id, '' );

		$origin_id = get_current_blog_id();
		$filter    = static function ( $uploads ) use ( $origin_id ) {
			if ( get_current_blog_id() === $origin_id ) {
				$uploads['baseurl'] = 'https://example.org/origin-media';
			}
			return $uploads;
		};
		add_filter( 'upload_dir', $filter );
		switch_to_blog( $site_id );
		try {
			foreach ( array( 48, 96 ) as $size ) {
				$url = $plugin->get_simple_local_avatar_url( $user_id, $size );
				$this->assertSame( $site_id, get_current_blog_id() );
				$this->assertStringStartsWith( 'https://example.org/origin-media/', $url );
				$this->assertSame( $url, get_user_meta( $user_id, 'simple_local_avatar', true )[ $size ] );
			}
		} finally {
			restore_current_blog();
			remove_filter( 'upload_dir', $filter );
		}
	}

	/**
	 * With sharing off, a site keeps its own avatars: one set there isn't
	 * served on a sharing site, and a shared avatar isn't served there.
	 *
	 * @group ms-required
	 *
	 * @since x.x.x
	 */
	public function test_sites_without_sharing_keep_their_own_avatars(): void {
		$user_id = self::factory()->user->create();

		// A shared avatar, set on the main site.
		$this->plugin()->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );
		$this->store_size( 'simple_local_avatar', $user_id, 'https://example.com/shared-96x96.png' );

		$site_id = self::factory()->blog->create();
		switch_to_blog( $site_id );
		update_option(
			'simple_local_avatars',
			array(
				'caps'   => 0,
				'only'   => 0,
				'shared' => 0,
			)
		);
		$site_plugin = $this->new_plugin();

		$this->assertSame( '', $site_plugin->get_simple_local_avatar_url( $user_id, 96 ), 'The shared avatar must not be served on a site that does not share.' );

		$site_plugin->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );
		$this->store_size( "simple_local_avatar_{$site_id}", $user_id, 'https://example.com/site-96x96.png' );

		$this->assertSame( 'https://example.com/site-96x96.png', $site_plugin->get_simple_local_avatar_url( $user_id, 96 ) );
		restore_current_blog();

		$this->assertSame( 'https://example.com/shared-96x96.png', $this->new_plugin()->get_simple_local_avatar_url( $user_id, 96 ), 'The site avatar must not replace the shared one.' );
	}

	/**
	 * Stores a size URL in a user's avatar meta, so reads don't resize.
	 *
	 * @since x.x.x
	 *
	 * @param string $meta_key Avatar meta key.
	 * @param int    $user_id  User ID.
	 * @param string $url      URL to store for size 96.
	 */
	private function store_size( string $meta_key, int $user_id, string $url ): void {
		$local_avatar     = get_user_meta( $user_id, $meta_key, true );
		$local_avatar[96] = $url;
		update_user_meta( $user_id, $meta_key, $local_avatar );
	}
}
