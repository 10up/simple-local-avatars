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

	/**
	 * A user can set their avatar to an image they uploaded.
	 *
	 * @since x.x.x
	 */
	public function test_user_can_set_avatar_to_own_image(): void {
		$author_id = self::factory()->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $author_id );
		$image_id = $this->create_image( $author_id );

		$response = $this->update_avatar( $author_id, array( 'media_id' => $image_id ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( $image_id, get_user_meta( $author_id, 'simple_local_avatar', true )['media_id'] );
	}

	/**
	 * The avatar field refuses anything but an image the user uploaded, and
	 * saves nothing.
	 *
	 * @since x.x.x
	 */
	public function test_avatar_field_refuses_media_the_user_cannot_use(): void {
		$author_id = self::factory()->user->create( array( 'role' => 'author' ) );
		$other_id  = self::factory()->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $author_id );

		$refused = array(
			'image uploaded by another user'  => array( 'media_id' => $this->create_image( $other_id ) ),
			'attachment that is not an image' => array(
				'media_id' => self::factory()->attachment->create(
					array(
						'post_author'    => $author_id,
						'post_mime_type' => 'text/plain',
						'file'           => 'notes.txt',
					)
				),
			),
			'missing media ID'                => array( 'url' => 'https://example.com/avatar.png' ),
		);

		foreach ( $refused as $case => $value ) {
			$response = $this->update_avatar( $author_id, $value );

			$this->assertTrue( $response->is_error(), "Refused: {$case}." );
			$this->assertSame( 'invalid_media_id', $response->as_error()->get_error_code(), "Refused: {$case}." );
			$this->assertSame( '', get_user_meta( $author_id, 'simple_local_avatar', true ), "Nothing saved: {$case}." );
		}
	}

	/**
	 * Sends an avatar update for a user through the REST API.
	 *
	 * @since x.x.x
	 *
	 * @param int   $user_id User to update.
	 * @param array $value   Value of the `simple_local_avatar` field.
	 * @return \WP_REST_Response
	 */
	private function update_avatar( int $user_id, array $value ) {
		$request = new WP_REST_Request( 'POST', '/wp/v2/users/' . $user_id );
		$request->set_body_params( array( 'simple_local_avatar' => $value ) );

		return rest_do_request( $request );
	}
}
