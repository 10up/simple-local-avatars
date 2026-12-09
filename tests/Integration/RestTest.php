<?php
/**
 * Tests the avatar field on the REST users endpoint.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

use WP_REST_Request;

/**
 * The `simple_local_avatar` REST field.
 *
 * @since x.x.x
 */
class RestTest extends AvatarTestCase {

	/**
	 * Gives each test a fresh REST server, so the field is registered on it.
	 *
	 * @since x.x.x
	 */
	public function set_up(): void {
		parent::set_up();

		$GLOBALS['wp_rest_server'] = null;
	}

	/**
	 * Drops the REST server the test built.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * The user endpoint returns the stored avatar.
	 *
	 * @since x.x.x
	 */
	public function test_user_endpoint_returns_stored_avatar(): void {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );
		$this->plugin()->assign_new_user_avatar( $this->create_image( $admin_id ), $admin_id );

		$response = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/users/' . $admin_id ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( get_user_meta( $admin_id, 'simple_local_avatar', true ), $response->get_data()['simple_local_avatar'] );
	}
}
