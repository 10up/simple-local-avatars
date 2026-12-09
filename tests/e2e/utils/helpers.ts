/**
 * Helpers shared by the E2E specs.
 */

/**
 * External dependencies
 */
import path from 'path';

/**
 * WordPress dependencies
 */
import type { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/** A square PNG from the repository, uploaded as the avatar image. */
export const AVATAR_IMAGE = path.join(
	__dirname,
	'..',
	'..',
	'..',
	'.wordpress-org',
	'icon-256x256.png'
);

/** The stored avatar, as the `simple_local_avatar` REST field returns it. */
export type LocalAvatar = {
	media_id?: number;
	full?: string;
	blog_id?: number;
	[ size: string ]: string | number | undefined;
} | null;

/**
 * Uploads the avatar image to the media library as the admin.
 *
 * @param requestUtils Request utils, authenticated as admin.
 * @return The attachment ID.
 */
export async function uploadAvatarImage(
	requestUtils: RequestUtils
): Promise< number > {
	const media = await requestUtils.uploadMedia( AVATAR_IMAGE );

	return media.id;
}

/**
 * Sets the admin's avatar through the plugin's REST field.
 *
 * @param requestUtils Request utils, authenticated as admin.
 * @param mediaId      Attachment ID the admin uploaded.
 */
export async function setAvatar(
	requestUtils: RequestUtils,
	mediaId: number
) {
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/users/me',
		data: { simple_local_avatar: { media_id: mediaId } },
	} );
}

/**
 * Reads the admin's stored avatar through the plugin's REST field.
 *
 * @param requestUtils Request utils, authenticated as admin.
 * @param loaded       Whether to throw when the field is missing.
 * @return The stored avatar, null when none is set, undefined when the
 *         field doesn't exist.
 */
export async function getAvatar(
	requestUtils: RequestUtils,
	loaded = true
): Promise< LocalAvatar | undefined > {
	const user = ( await requestUtils.rest( {
		path: '/wp/v2/users/me',
		params: { context: 'edit' },
	} ) ) as { simple_local_avatar?: LocalAvatar };

	if ( loaded && ! ( 'simple_local_avatar' in user ) ) {
		throw new Error( 'The simple_local_avatar REST field is missing.' );
	}

	return user.simple_local_avatar;
}
