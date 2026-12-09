<?php
/**
 * Tests setting, rating and removing an avatar from the profile screen.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

/**
 * Profile form, avatar assignment, ratings and removal.
 *
 * @since x.x.x
 */
class ProfileTest extends AvatarTestCase {

	/**
	 * Restores the request globals the handlers read.
	 *
	 * @since x.x.x
	 */
	public function tear_down(): void {
		$_GET  = array();
		$_POST = array();

		parent::tear_down();
	}

	/**
	 * A user without upload rights gets the file field on their own profile
	 * while upload permissions aren't restricted.
	 *
	 * @since x.x.x
	 */
	public function test_profile_shows_file_field_to_user_without_upload_rights(): void {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $user_id );

		ob_start();
		$this->plugin()->edit_user_profile( get_user_by( 'id', $user_id ) );
		$output = ob_get_clean();

		$this->assertStringContainsString( 'Choose an image from your computer', $output );
		$this->assertStringContainsString( 'name="simple-local-avatar"', $output );
	}

	/**
	 * Assigning an attachment stores its ID, URL and the site it lives on.
	 *
	 * @since x.x.x
	 */
	public function test_assigning_an_attachment_stores_its_id_url_and_site(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );

		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );

		$this->assertSame(
			array(
				'media_id' => $attachment_id,
				'full'     => wp_get_attachment_url( $attachment_id ),
				'blog_id'  => get_current_blog_id(),
			),
			get_user_meta( $user_id, 'simple_local_avatar', true )
		);
	}

	/**
	 * Saving the profile keeps a valid rating and stores G for a missing or
	 * unknown one.
	 *
	 * @since x.x.x
	 */
	public function test_profile_save_keeps_valid_rating_and_defaults_others_to_g(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$this->plugin()->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );

		$expected = array(
			'PG' => 'PG',
			''   => 'G',
			'XX' => 'G',
		);

		foreach ( $expected as $posted => $stored ) {
			$_POST['_simple_local_avatar_nonce'] = wp_create_nonce( 'simple_local_avatar_nonce' );
			$_POST['simple_local_avatar_rating'] = $posted;

			$this->plugin()->edit_user_profile_update( $user_id );

			$this->assertSame( $stored, get_user_meta( $user_id, 'simple_local_avatar_rating', true ), "Posted rating: '{$posted}'." );
		}
	}

	/**
	 * A non-image upload is refused with a profile error and nothing is saved.
	 *
	 * @since x.x.x
	 */
	public function test_profile_upload_refuses_non_images(): void {
		$message = $this->upload_on_own_profile(
			array(
				'name' => 'notes.txt',
				'type' => 'text/plain',
				'size' => 10,
			)
		);

		$this->assertStringContainsString( 'Only images can be uploaded as an avatar', $message );
	}

	/**
	 * An upload over the size limit is refused, and the limit can be changed
	 * with the `simple_local_avatars_upload_limit` filter.
	 *
	 * @since x.x.x
	 */
	public function test_profile_upload_refuses_files_over_the_filtered_size_limit(): void {
		add_filter(
			'simple_local_avatars_upload_limit',
			static function () {
				return 1000;
			}
		);

		$message = $this->upload_on_own_profile(
			array(
				'name' => 'avatar.png',
				'type' => 'image/png',
				'size' => 1001,
			)
		);

		$this->assertStringContainsString( 'Max allowed avatar size is', $message );
	}

	/**
	 * The remove action deletes the avatar and its rating.
	 *
	 * @since x.x.x
	 */
	public function test_remove_action_deletes_avatar_and_rating(): void {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin_id );
		}
		wp_set_current_user( $admin_id );

		$user_id = self::factory()->user->create();
		$this->plugin()->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );
		update_user_meta( $user_id, 'simple_local_avatar_rating', 'PG' );

		$_GET['user_id']  = (string) $user_id;
		$_GET['_wpnonce'] = wp_create_nonce( 'remove_simple_local_avatar_nonce' );

		$this->plugin()->action_remove_simple_local_avatar();

		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar', true ) );
		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar_rating', true ) );
	}

	/**
	 * Deleting the avatar of a user who has none changes nothing.
	 *
	 * @since x.x.x
	 */
	public function test_deleting_without_avatar_leaves_user_meta_alone(): void {
		$user_id = self::factory()->user->create();
		update_user_meta( $user_id, 'simple_local_avatar_rating', 'PG' );
		$deletions = did_action( 'simple_local_avatar_deleted' );

		$this->plugin()->avatar_delete( $user_id );

		$this->assertSame( 'PG', get_user_meta( $user_id, 'simple_local_avatar_rating', true ) );
		$this->assertSame( $deletions, did_action( 'simple_local_avatar_deleted' ) );
	}

	/**
	 * Uploaded avatar files are named after the user being edited.
	 *
	 * @since x.x.x
	 */
	public function test_uploaded_file_is_named_after_the_user(): void {
		$user_id = self::factory()->user->create( array( 'display_name' => 'TEST_USER' ) );
		$this->set_private( $this->plugin(), 'user_id_being_edited', $user_id );

		$name = $this->plugin()->unique_filename_callback( get_temp_dir(), 'upload.png', '.png' );

		$this->assertMatchesRegularExpression( '/^TEST_USER_avatar_\d+\.png$/', $name );
	}

	/**
	 * A user who can't edit the target user can't remove their avatar.
	 *
	 * @since x.x.x
	 */
	public function test_remove_action_refuses_users_who_cannot_edit_the_target(): void {
		$owner_id = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->plugin()->assign_new_user_avatar( $this->create_image( $owner_id ), $owner_id );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$_GET['user_id']  = (string) $owner_id;
		$_GET['_wpnonce'] = wp_create_nonce( 'remove_simple_local_avatar_nonce' );

		$refused = false;
		try {
			$this->plugin()->action_remove_simple_local_avatar();
		} catch ( \WPDieException $e ) {
			$refused = true;
		}

		$this->assertTrue( $refused, 'The request must be refused.' );
		$this->assertNotSame( '', get_user_meta( $owner_id, 'simple_local_avatar', true ) );
	}

	/**
	 * The remove action does nothing without a valid nonce.
	 *
	 * @since x.x.x
	 */
	public function test_remove_action_needs_a_valid_nonce(): void {
		$user_id = self::factory()->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $user_id );
		$this->plugin()->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );

		$_GET['user_id']  = (string) $user_id;
		$_GET['_wpnonce'] = wp_create_nonce( 'some_other_action' );

		$this->plugin()->action_remove_simple_local_avatar();

		$this->assertNotSame( '', get_user_meta( $user_id, 'simple_local_avatar', true ) );
	}

	/**
	 * Removing an avatar deletes its generated sizes and both meta keys but
	 * keeps the attachment's own file.
	 *
	 * @since x.x.x
	 */
	public function test_removing_avatar_deletes_generated_sizes_and_keeps_attachment(): void {
		$user_id       = self::factory()->user->create();
		$attachment_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $attachment_id, $user_id );
		$size_file = $this->generated_size_file( $user_id, 96 );
		update_user_meta( $user_id, 'simple_local_avatar_rating', 'PG' );

		$this->plugin()->avatar_delete( $user_id );

		$this->assertFileDoesNotExist( $size_file );
		$this->assertFileExists( get_attached_file( $attachment_id ) );
		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar', true ) );
		$this->assertSame( '', get_user_meta( $user_id, 'simple_local_avatar_rating', true ) );
	}

	/**
	 * Replacing an avatar deletes the old avatar's generated sizes.
	 *
	 * @since x.x.x
	 */
	public function test_replacing_avatar_deletes_old_generated_sizes(): void {
		$user_id      = self::factory()->user->create();
		$old_image_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $old_image_id, $user_id );
		$size_file = $this->generated_size_file( $user_id, 96 );

		$new_image_id = $this->create_image( $user_id );
		$this->plugin()->assign_new_user_avatar( $new_image_id, $user_id );

		$this->assertFileDoesNotExist( $size_file );
		$this->assertFileExists( get_attached_file( $old_image_id ) );
		$this->assertSame( $new_image_id, get_user_meta( $user_id, 'simple_local_avatar', true )['media_id'] );
	}

	/**
	 * Requests an avatar size so the plugin generates it, and returns its path.
	 *
	 * @since x.x.x
	 *
	 * @param int $user_id User with an avatar.
	 * @param int $size    Size to generate.
	 * @return string Path of the generated file.
	 */
	private function generated_size_file( int $user_id, int $size ): string {
		$url         = $this->plugin()->get_simple_local_avatar_url( $user_id, $size );
		$upload_dir  = wp_upload_dir();
		$size_file   = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $url );
		$local_files = get_user_meta( $user_id, 'simple_local_avatar', true );

		$this->assertStringEndsWith( "-{$size}x{$size}.jpg", $url );
		$this->assertNotSame( $local_files['full'], $url );
		$this->assertFileExists( $size_file );

		return $size_file;
	}

	/**
	 * Posts an avatar file on the current admin's own profile and returns the
	 * profile error the plugin reports. Nothing may be saved.
	 *
	 * @since x.x.x
	 *
	 * @param array $file Name, type and size of the uploaded file.
	 * @return string The avatar error message.
	 */
	private function upload_on_own_profile( array $file ): string {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		$_POST['_simple_local_avatar_nonce'] = wp_create_nonce( 'simple_local_avatar_nonce' );
		$_FILES['simple-local-avatar']       = array_merge(
			array(
				'tmp_name' => DIR_TESTDATA . '/images/canola.jpg',
				'error'    => 0,
			),
			$file
		);

		try {
			$this->plugin()->edit_user_profile_update( $admin_id );
		} finally {
			unset( $_FILES['simple-local-avatar'] );
		}

		$errors = new \WP_Error();
		do_action( 'user_profile_update_errors', $errors );

		$this->assertSame( '', get_user_meta( $admin_id, 'simple_local_avatar', true ), 'Nothing may be saved.' );
		$this->assertContains( 'avatar_error', $errors->get_error_codes() );

		return $errors->get_error_message( 'avatar_error' );
	}
}
