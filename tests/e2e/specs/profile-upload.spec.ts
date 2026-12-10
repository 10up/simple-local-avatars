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
} from '../utils/helpers';

test.describe( 'Avatar upload from the profile screen', () => {
	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.deleteAllUsers();
		await requestUtils.deleteAllMedia();
	} );

	test( 'a subscriber can upload their avatar from their computer', async ( {
		browser,
		baseURL,
		requestUtils,
	} ) => {
		const subscriber = await createUserWithRole(
			requestUtils,
			'subscriber'
		);
		const page = await logIn( browser, baseURL, subscriber );

		await page.goto( '/wp-admin/profile.php' );
		await page.getByLabel( 'Upload Avatar' ).setInputFiles( AVATAR_IMAGE );
		await page.getByRole( 'button', { name: 'Update Profile' } ).click();
		await expect( page.getByText( 'Profile updated.' ) ).toBeVisible();

		await expect(
			page.locator( '#simple-local-avatar-photo img' )
		).toHaveAttribute( 'src', /_avatar_\d+/ );

		const avatar = await getAvatar( requestUtils, true, subscriber.id );
		expect( avatar?.media_id ).toEqual( expect.any( Number ) );
		expect( avatar?.full ).toMatch( /_avatar_\d+(-\d+)?\.png$/ );

		await page.context().close();
	} );
} );
