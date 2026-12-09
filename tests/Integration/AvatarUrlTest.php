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
	 * The upload size limit can be changed with a filter.
	 *
	 * @since x.x.x
	 */
	public function test_upload_size_limit_filter(): void {
		add_filter(
			'simple_local_avatars_upload_limit',
			static function () {
				return 4096;
			}
		);

		$this->assertSame( 4096, $this->plugin()->upload_size_limit( 2048 ) );
	}
}
