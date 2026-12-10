<?php
/**
 * Base class for the Simple Local Avatars integration tests.
 *
 * @package SimpleLocalAvatars
 */

namespace SimpleLocalAvatars\Tests\Integration;

use ReflectionProperty;
use Simple_Local_Avatars;
use WP_UnitTestCase;

/**
 * Shared helpers: the plugin instance, avatar attachments and private state.
 *
 * @since x.x.x
 */
abstract class AvatarTestCase extends WP_UnitTestCase {

	/**
	 * Returns the plugin instance WordPress loaded.
	 *
	 * @since x.x.x
	 *
	 * @return Simple_Local_Avatars
	 */
	protected function plugin(): Simple_Local_Avatars {
		return $GLOBALS['simple_local_avatars'];
	}

	/**
	 * Builds a new plugin instance, which reads the options and picks its meta
	 * keys at construction. Hooks it adds are removed after each test.
	 *
	 * @since x.x.x
	 *
	 * @return Simple_Local_Avatars
	 */
	protected function new_plugin(): Simple_Local_Avatars {
		$instance = new Simple_Local_Avatars();
		$instance->define_avatar_ratings();

		return $instance;
	}

	/**
	 * Uploads a test image as an attachment.
	 *
	 * @since x.x.x
	 *
	 * @param int    $author Attachment author ID.
	 * @param string $alt    Alt text to store on the attachment.
	 * @return int Attachment ID.
	 */
	protected function create_image( int $author = 0, string $alt = '' ): int {
		$attachment_id = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );

		if ( $author ) {
			wp_update_post(
				array(
					'ID'          => $attachment_id,
					'post_author' => $author,
				)
			);
		}

		if ( '' !== $alt ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
		}

		return $attachment_id;
	}

	/**
	 * Sets a private property of a plugin instance.
	 *
	 * @since x.x.x
	 *
	 * @param object $instance Object to change.
	 * @param string $name     Property name.
	 * @param mixed  $value    New value.
	 */
	protected function set_private( $instance, string $name, $value ): void {
		$property = new ReflectionProperty( $instance, $name );
		if ( PHP_VERSION_ID < 80100 ) {
			$property->setAccessible( true );
		}

		$property->setValue( $instance, $value );
	}
}
