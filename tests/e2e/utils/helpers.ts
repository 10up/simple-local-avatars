/**
 * Helpers shared by the E2E specs.
 */

/**
 * External dependencies
 */
import path from 'path';
import { randomInt } from 'node:crypto';
import { expect } from '@playwright/test';
import type { Browser, Page } from '@playwright/test';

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
export async function setAvatar( requestUtils: RequestUtils, mediaId: number ) {
	await requestUtils.rest( {
		method: 'POST',
		path: '/wp/v2/users/me',
		data: { simple_local_avatar: { media_id: mediaId } },
	} );
}

/**
 * Reads a user's stored avatar through the plugin's REST field.
 *
 * @param requestUtils Request utils, authenticated as admin.
 * @param loaded       Whether to throw when the field is missing.
 * @param userId       User to read; the admin when omitted.
 * @return The stored avatar, null when none is set, undefined when the
 *         field doesn't exist.
 */
export async function getAvatar(
	requestUtils: RequestUtils,
	loaded = true,
	userId: number | 'me' = 'me'
): Promise< LocalAvatar | undefined > {
	const user = ( await requestUtils.rest( {
		path: `/wp/v2/users/${ userId }`,
		params: { context: 'edit' },
	} ) ) as { simple_local_avatar?: LocalAvatar };

	if ( loaded && ! ( 'simple_local_avatar' in user ) ) {
		throw new Error( 'The simple_local_avatar REST field is missing.' );
	}

	return user.simple_local_avatar;
}

/** A user created for a test, with the password to log in. */
export type TestUser = {
	id: number;
	username: string;
	password: string;
};

/**
 * Creates a user with a unique name and the given role.
 *
 * @param requestUtils Request utils, authenticated as admin.
 * @param role         Role slug.
 * @return The user.
 */
export async function createUserWithRole(
	requestUtils: RequestUtils,
	role: string
): Promise< TestUser > {
	const username = `${ role }-${ randomInt( 1_000_000 ) }`;
	const password = 'password';
	const user = await requestUtils.createUser( {
		username,
		email: `${ username }@example.com`,
		password,
		roles: [ role ],
	} );

	return { id: user.id, username, password };
}

/**
 * Logs a user in, in a new browser context.
 *
 * Posts the login form directly: typing into wp-login.php races with the
 * screen's own focus script, which can clear a field after it was filled.
 *
 * @param browser Browser.
 * @param baseURL Site URL.
 * @param user    User to log in.
 * @return A page logged in as the user.
 */
export async function logIn(
	browser: Browser,
	baseURL: string | undefined,
	user: TestUser
): Promise< Page > {
	const context = await browser.newContext( { baseURL } );
	await context.addCookies( [
		{
			name: 'wordpress_test_cookie',
			value: 'WP%20Cookie%20check',
			url: baseURL,
		},
	] );
	await context.request.post( '/wp-login.php', {
		form: {
			log: user.username,
			pwd: user.password,
			testcookie: '1',
		},
	} );

	const page = await context.newPage();
	await page.goto( '/wp-admin/profile.php' );
	await expect( page.locator( '#your-profile' ) ).toBeVisible();

	return page;
}

/**
 * Uploads a file as the admin and makes another user its author.
 *
 * @param requestUtils Request utils, authenticated as admin.
 * @param file         Path of the file to upload.
 * @param authorId     User to make the author.
 * @return The attachment ID.
 */
export async function uploadFileFor(
	requestUtils: RequestUtils,
	file: string,
	authorId: number
): Promise< number > {
	const media = await requestUtils.uploadMedia( file );
	await requestUtils.rest( {
		method: 'POST',
		path: `/wp/v2/media/${ media.id }`,
		data: { author: authorId },
	} );

	return media.id;
}
