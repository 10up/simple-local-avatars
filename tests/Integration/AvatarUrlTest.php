<?php
/**
 * Tests which avatar URL and alt text a user gets.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

/**
 * Local avatar URLs, alt text, default avatars and user lookup.
 *
 * @since x.x.x
 */
class AvatarUrlTest extends AvatarTestCase {

	/**
	 * A stored size is served as is, and core's avatar functions use it.
	 *
	 * @since x.x.x
	 */
	public function test_stored_size_is_served_through_core_avatar_data(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id, 'Custom alt text' );
		update_user_meta(
			$user_id,
			'simple_local_avatar',
			array(
				'media_id' => $attachment_id,
				'full'     => wp_get_attachment_url( $attachment_id ),
				96         => 'https://example.com/avatar-96x96.png',
			)
		);

		$this->assertSame( 'https://example.com/avatar-96x96.png', $this->plugin()->get_simple_local_avatar_url( $user_id, 96 ) );

		$avatar_data = get_avatar_data( $user_id, array( 'size' => 96 ) );

		$this->assertSame( 'https://example.com/avatar-96x96.png', $avatar_data['url'] );
		$this->assertSame( 'Custom alt text', $avatar_data['alt'] );
	}

	/**
	 * No user, or a user without a local avatar, gets no local URL.
	 *
	 * @since x.x.x
	 */
	public function test_no_local_url_without_user_or_avatar(): void {
		$this->assertSame( '', $this->plugin()->get_simple_local_avatar_url( '', 96 ) );

		$user_id = self::factory()->user->create();

		$this->assertSame( '', $this->plugin()->get_simple_local_avatar_url( $user_id, 96 ) );
	}

	/**
	 * An avatar whose attachment was deleted gives no URL.
	 *
	 * @since x.x.x
	 */
	public function test_no_local_url_when_the_attachment_is_gone(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );
		wp_delete_attachment( $attachment_id, true );

		$this->assertSame( '', $this->plugin()->get_simple_local_avatar_url( $user_id, 96 ) );
	}

	/**
	 * Alt text comes from the avatar's attachment unless the caller passes one.
	 *
	 * @since x.x.x
	 */
	public function test_alt_text_from_attachment_unless_overridden(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id, 'Custom alt text' );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );

		$this->assertSame( 'Custom alt text', $this->plugin()->get_simple_local_avatar_alt( $user_id ) );

		$avatar_data = $this->plugin()->get_avatar_data(
			array(
				'size' => 96,
				'alt'  => 'Override alt',
			),
			$user_id
		);

		$this->assertSame( 'Override alt', $avatar_data['alt'] );
	}

	/**
	 * An avatar attachment without alt text falls back to the default alt text.
	 *
	 * @since x.x.x
	 */
	public function test_alt_text_falls_back_when_attachment_has_none(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );

		$avatar_data = $this->plugin()->get_avatar_data(
			array(
				'size' => 96,
				'alt'  => '',
			),
			$user_id
		);

		$this->assertSame( 'Avatar photo', $avatar_data['alt'] );
	}

	/**
	 * Without a local avatar, the alt text comes from the default avatar image
	 * when the site uses one, and falls back otherwise.
	 *
	 * @since x.x.x
	 */
	public function test_alt_text_for_users_without_avatar_follows_the_default_avatar(): void {
		$user_id = self::factory()->user->create();

		update_option( 'avatar_default', 'mystery' );
		$this->assertSame( 'Avatar photo', $this->plugin()->get_simple_local_avatar_alt( $user_id ) );

		update_option( 'avatar_default', 'simple_local_avatar' );
		update_option( 'simple_local_avatar_default', $this->create_image( 0, 'Default avatar alt' ) );
		$this->assertSame( 'Default avatar alt', $this->plugin()->get_simple_local_avatar_alt( $user_id ) );
	}

	/**
	 * The mystery default avatar points at Gravatar's mystery image.
	 *
	 * @since x.x.x
	 */
	public function test_default_avatar_url_for_mystery_over_https(): void {
		update_option( 'avatar_default', '' );
		$_SERVER['HTTPS'] = 'on';

		try {
			$url = $this->plugin()->get_default_avatar_url( 90 );
		} finally {
			unset( $_SERVER['HTTPS'] );
		}

		$this->assertSame( 'https://secure.gravatar.com/avatar/ad516503a11cd5ca435acc9bb6523536?s=90', $url );
	}

	/**
	 * Users are found from an ID, an email, a user, a post or a comment.
	 *
	 * @since x.x.x
	 */
	public function test_user_id_from_each_supported_value(): void {
		$user_id = self::factory()->user->create( array( 'user_email' => 'avatar-owner@example.com' ) );
		$post    = self::factory()->post->create_and_get( array( 'post_author' => $user_id ) );
		$comment = self::factory()->comment->create_and_get(
			array(
				'comment_post_ID' => $post->ID,
				'user_id'         => $user_id,
			)
		);

		$this->assertSame( $user_id, $this->plugin()->get_user_id( (string) $user_id ) );
		$this->assertSame( $user_id, $this->plugin()->get_user_id( 'avatar-owner@example.com' ) );
		$this->assertSame( $user_id, $this->plugin()->get_user_id( get_user_by( 'id', $user_id ) ) );
		$this->assertSame( $user_id, $this->plugin()->get_user_id( $post ) );
		$this->assertSame( $user_id, $this->plugin()->get_user_id( $comment ) );
	}

	/**
	 * The template function returns the avatar markup through the
	 * `simple_local_avatar` filter.
	 *
	 * @since x.x.x
	 */
	public function test_template_function_markup_passes_through_filter(): void {
		$user_id = self::factory()->user->create();
		update_user_meta(
			$user_id,
			'simple_local_avatar',
			array(
				'full' => 'https://example.com/avatar.png',
				96     => 'https://example.com/avatar-96x96.png',
			)
		);

		$this->assertStringContainsString( "src='https://example.com/avatar-96x96.png'", get_simple_local_avatar( $user_id ) );

		add_filter(
			'simple_local_avatar',
			static function () {
				return '<img src="https://example.com/avatar-filtered.png" />';
			}
		);

		$this->assertSame( '<img src="https://example.com/avatar-filtered.png" />', get_simple_local_avatar( $user_id ) );
	}

	/**
	 * An avatar rated above the site's maximum rating isn't served; one at or
	 * below it is, and G is always served.
	 *
	 * @since x.x.x
	 */
	public function test_avatar_rated_above_site_maximum_is_not_served(): void {
		$user_id = self::factory()->user->create();
		update_user_meta(
			$user_id,
			'simple_local_avatar',
			array(
				'full' => 'https://example.com/avatar.png',
				96     => 'https://example.com/avatar-96x96.png',
			)
		);

		$cases = array(
			// Avatar rating, site maximum, served.
			array( 'R', 'PG', false ),
			array( 'X', 'R', false ),
			array( 'PG', 'PG', true ),
			array( 'PG', 'R', true ),
			array( 'G', 'G', true ),
		);

		foreach ( $cases as list( $avatar_rating, $site_rating, $served ) ) {
			update_user_meta( $user_id, 'simple_local_avatar_rating', $avatar_rating );
			update_option( 'avatar_rating', $site_rating );

			$this->assertSame(
				$served ? 'https://example.com/avatar-96x96.png' : '',
				$this->plugin()->get_simple_local_avatar_url( $user_id, 96 ),
				"Avatar rated {$avatar_rating} on a site allowing {$site_rating}."
			);
		}
	}

	/**
	 * A new size is generated once, stored on the user and then served from
	 * the stored value.
	 *
	 * @since x.x.x
	 */
	public function test_new_size_is_generated_and_stored(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );

		$url        = $this->plugin()->get_simple_local_avatar_url( $user_id, 64 );
		$upload_dir = wp_upload_dir();
		$file       = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $url );
		$stored     = get_user_meta( $user_id, 'simple_local_avatar', true );

		$this->assertStringEndsWith( '-64x64.jpg', $url );
		$this->assertSame( array( 64, 64 ), array_slice( getimagesize( $file ), 0, 2 ) );
		$this->assertSame( $url, $stored[64] );

		$stored[64] = 'https://example.com/stored-64.jpg';
		update_user_meta( $user_id, 'simple_local_avatar', $stored );

		$this->assertSame( 'https://example.com/stored-64.jpg', $this->plugin()->get_simple_local_avatar_url( $user_id, 64 ) );
	}

	/**
	 * With dynamic resizing turned off the full image is served and no size is
	 * stored.
	 *
	 * @since x.x.x
	 */
	public function test_full_image_served_when_resizing_is_off(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );
		add_filter( 'simple_local_avatars_dynamic_resize', '__return_false' );

		$this->assertSame( wp_get_attachment_url( $attachment_id ), $this->plugin()->get_simple_local_avatar_url( $user_id, 64 ) );
		$this->assertArrayNotHasKey( 64, get_user_meta( $user_id, 'simple_local_avatar', true ) );
	}

	/**
	 * A forced default avatar ignores the local avatar.
	 *
	 * @since x.x.x
	 */
	public function test_forced_default_ignores_local_avatar(): void {
		$user_id = self::factory()->user->create();
		update_user_meta(
			$user_id,
			'simple_local_avatar',
			array(
				'full' => 'https://example.com/avatar.png',
				96     => 'https://example.com/avatar-96x96.png',
			)
		);

		$avatar_data = get_avatar_data(
			$user_id,
			array(
				'size'          => 96,
				'force_default' => true,
			)
		);

		$this->assertStringNotContainsString( 'example.com/avatar', $avatar_data['url'] );
	}

	/**
	 * In local-only mode a user without a local avatar gets the default
	 * avatar instead of their Gravatar.
	 *
	 * @since x.x.x
	 */
	public function test_local_only_mode_serves_default_avatar_to_users_without_one(): void {
		update_option( 'avatar_default', 'mystery' );
		$user_id         = self::factory()->user->create();
		$plugin          = $this->new_plugin();
		$plugin->options = array( 'only' => 1 );

		$avatar_data = $plugin->get_avatar_data( array( 'size' => 96 ), $user_id );

		$this->assertSame( $plugin->get_default_avatar_url( 96 ), $avatar_data['url'] );
		$this->assertTrue( $avatar_data['found_avatar'] );

		$plugin->options = array( 'only' => 0 );

		$this->assertArrayNotHasKey( 'url', $plugin->get_avatar_data( array( 'size' => 96 ), $user_id ) );
	}

	/**
	 * With the plugin's default avatar chosen, users without a local avatar
	 * get the chosen image as their default.
	 *
	 * @since x.x.x
	 */
	public function test_chosen_default_avatar_is_the_default_for_users_without_one(): void {
		$default_id = $this->create_image();
		update_option( 'avatar_default', 'simple_local_avatar' );
		update_option( 'simple_local_avatar_default', $default_id );
		$user_id = self::factory()->user->create();

		$avatar_data = $this->plugin()->get_avatar_data( array( 'size' => 96 ), $user_id );

		$this->assertSame( wp_get_attachment_image_url( $default_id ), $this->plugin()->get_default_avatar_url( 96 ) );
		$this->assertSame( wp_get_attachment_image_url( $default_id ), $avatar_data['default'] );
	}
}
