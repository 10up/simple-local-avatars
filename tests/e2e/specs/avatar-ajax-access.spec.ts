/**
 * External dependencies
 */
import path from 'path';
import type { Page } from '@playwright/test';

/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import {
	AVATAR_IMAGE,
	createUserWithRole,
	getAvatar,
	logIn,
	uploadFileFor,
} from '../utils/helpers';
import type { TestUser } from '../utils/helpers';

/** A text file from the repository, uploaded as a non-image attachment. */
const TEXT_FILE = path.join( __dirname, '..', '..', '..', 'readme.txt' );

/**
 * Sends the media library avatar request as the logged-in user.
 *
 * @param page            Page logged in as the acting user.
 * @param fields          Request fields; the nonce defaults to the user's own.
 * @param fields.user_id
 * @param fields.media_id
 * @param fields._wpnonce
 */
async function assignAvatar(
	page: Page,
	fields: { user_id: number; media_id: number; _wpnonce?: string }
) {
	await page.goto( '/wp-admin/profile.php' );
	const nonce = await page.evaluate(
		() =>
			(
				window as unknown as {
					i10n_SimpleLocalAvatars: { mediaNonce: string };
				}
			 ).i10n_SimpleLocalAvatars.mediaNonce
	);

	const response = await page.request.post( '/wp-admin/admin-ajax.php', {
		form: {
			action: 'assign_simple_local_avatar_media',
			_wpnonce: nonce,
			...fields,
		},
	} );
	expect( response.ok() ).toBe( true );
}

test.describe( 'Avatar from the media library: who may set it', () => {
	let author: TestUser;
	let subscriber: TestUser;
	let authorImage: number;
	let secondAuthorImage: number;
	let authorText: number;
	let subscriberImage: number;

	test.beforeAll( async ( { requestUtils } ) => {
		author = await createUserWithRole( requestUtils, 'author' );
		subscriber = await createUserWithRole( requestUtils, 'subscriber' );
		authorImage = await uploadFileFor(
			requestUtils,
			AVATAR_IMAGE,
			author.id
		);
		secondAuthorImage = await uploadFileFor(
			requestUtils,
			AVATAR_IMAGE,
			author.id
		);
		authorText = await uploadFileFor( requestUtils, TEXT_FILE, author.id );
		subscriberImage = await uploadFileFor(
			requestUtils,
			AVATAR_IMAGE,
			subscriber.id
		);
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllUsers();
		await requestUtils.deleteAllMedia();
	} );

	test( 'an author can set their own avatar', async ( {
		browser,
		baseURL,
		requestUtils,
	} ) => {
		const page = await logIn( browser, baseURL, author );

		await assignAvatar( page, {
			user_id: author.id,
			media_id: authorImage,
		} );

		expect(
			( await getAvatar( requestUtils, true, author.id ) )?.media_id
		).toBe( authorImage );
		await page.context().close();
	} );

	test( 'an author cannot set the avatar of a user they cannot edit', async ( {
		browser,
		baseURL,
		requestUtils,
	} ) => {
		const page = await logIn( browser, baseURL, author );

		await assignAvatar( page, {
			user_id: subscriber.id,
			media_id: authorImage,
		} );

		expect(
			await getAvatar( requestUtils, true, subscriber.id )
		).toBeNull();
		await page.context().close();
	} );

	test( 'a subscriber without upload rights cannot set an avatar', async ( {
		browser,
		baseURL,
		requestUtils,
	} ) => {
		const page = await logIn( browser, baseURL, subscriber );

		await assignAvatar( page, {
			user_id: subscriber.id,
			media_id: subscriberImage,
		} );

		expect(
			await getAvatar( requestUtils, true, subscriber.id )
		).toBeNull();
		await page.context().close();
	} );

	test( 'the request needs a valid nonce', async ( {
		browser,
		baseURL,
		requestUtils,
	} ) => {
		const before = await getAvatar( requestUtils, true, author.id );
		const page = await logIn( browser, baseURL, author );

		await assignAvatar( page, {
			user_id: author.id,
			media_id: secondAuthorImage,
			_wpnonce: 'invalid',
		} );

		expect( await getAvatar( requestUtils, true, author.id ) ).toEqual(
			before
		);
		await page.context().close();
	} );

	test( 'a non-image attachment is not set as the avatar', async ( {
		browser,
		baseURL,
		requestUtils,
	} ) => {
		const before = await getAvatar( requestUtils, true, author.id );
		const page = await logIn( browser, baseURL, author );

		await assignAvatar( page, {
			user_id: author.id,
			media_id: authorText,
		} );

		expect( await getAvatar( requestUtils, true, author.id ) ).toEqual(
			before
		);
		await page.context().close();
	} );
} );
