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
	 * The profile form is sent as multipart so a file can be uploaded.
	 *
	 * @since x.x.x
	 */
	public function test_profile_form_accepts_file_uploads(): void {
		ob_start();
		$this->plugin()->user_edit_form_tag();
		$output = ob_get_clean();

		$this->assertSame( 'enctype="multipart/form-data"', $output );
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
	 * Saving the profile with a missing rating stores the G rating.
	 *
	 * @since x.x.x
	 */
	public function test_profile_save_defaults_rating_to_g(): void {
		$user_id = self::factory()->user->create();
		wp_set_current_user( $user_id );
		$this->plugin()->assign_new_user_avatar( $this->create_image( $user_id ), $user_id );

		$_POST['_simple_local_avatar_nonce'] = wp_create_nonce( 'simple_local_avatar_nonce' );
		$_POST['simple_local_avatar_rating'] = '';

		$this->plugin()->edit_user_profile_update( $user_id );

		$this->assertSame( 'G', get_user_meta( $user_id, 'simple_local_avatar_rating', true ) );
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
}
