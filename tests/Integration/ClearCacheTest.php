<?php
/**
 * Tests clearing the stored avatar sizes from Settings > Discussion.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

use WP_Ajax_UnitTestCase;
use WPAjaxDieContinueException;
use WPAjaxDieStopException;

/**
 * The `sla_clear_user_cache` AJAX action.
 *
 * @since x.x.x
 */
class ClearCacheTest extends WP_Ajax_UnitTestCase {

	/**
	 * A user who can't manage options is refused and nothing changes.
	 *
	 * @since x.x.x
	 */
	public function test_users_without_manage_options_are_refused(): void {
		$user_id = $this->user_with_stale_size();
		$before  = get_user_meta( $user_id, 'simple_local_avatar', true );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->clear_cache();

		$this->assertSame( '-1', $this->_last_response );
		$this->assertSame( $before, get_user_meta( $user_id, 'simple_local_avatar', true ) );
	}

	/**
	 * Clearing the cache drops stored sizes whose files are gone and keeps
	 * the ones that still exist.
	 *
	 * @since x.x.x
	 */
	public function test_admin_clears_sizes_whose_files_are_gone(): void {
		$user_id = $this->user_with_stale_size();

		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin_id );
		}
		wp_set_current_user( $admin_id );
		$this->clear_cache();

		$response     = json_decode( $this->_last_response, true );
		$local_avatar = get_user_meta( $user_id, 'simple_local_avatar', true );

		$this->assertTrue( $response['success'] );
		$this->assertArrayHasKey( 96, $local_avatar, 'A size whose file exists is kept.' );
		$this->assertArrayNotHasKey( 48, $local_avatar, 'A size whose file is gone is dropped.' );
		$this->assertArrayHasKey( 'full', $local_avatar );
	}

	/**
	 * Creates a user whose avatar has a generated 96px size and a stored 48px
	 * size whose file no longer exists.
	 *
	 * @since x.x.x
	 *
	 * @return int User ID.
	 */
	private function user_with_stale_size(): int {
		global $simple_local_avatars;

		$user_id       = self::factory()->user->create();
		$attachment_id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$simple_local_avatars->assign_new_user_avatar( $attachment_id, $user_id );
		$simple_local_avatars->get_simple_local_avatar_url( $user_id, 96 );
		$simple_local_avatars->get_simple_local_avatar_url( $user_id, 48 );

		$local_avatar = get_user_meta( $user_id, 'simple_local_avatar', true );
		$upload_dir   = wp_upload_dir();
		wp_delete_file( str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $local_avatar[48] ) );

		return $user_id;
	}

	/**
	 * Runs the first step of the cache clearing request with a valid nonce.
	 *
	 * @since x.x.x
	 */
	private function clear_cache(): void {
		$_POST['nonce'] = wp_create_nonce( 'sla_clear_cache_nonce' );
		$_POST['step']  = '1';

		try {
			$this->_handleAjax( 'sla_clear_user_cache' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		} catch ( WPAjaxDieStopException $e ) {
			$this->_last_response = $e->getMessage();
		}
	}
}
