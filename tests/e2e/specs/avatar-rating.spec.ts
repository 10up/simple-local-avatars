/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { setAvatar, uploadAvatarImage } from '../utils/helpers';

test.describe( 'Avatar rating', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		// Setting an avatar also clears any earlier rating.
		await setAvatar( requestUtils, await uploadAvatarImage( requestUtils ) );
	} );

	test( 'admin can set the avatar rating', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'profile.php' );
		await page.getByRole( 'radio', { name: /^PG/ } ).check();
		await page.getByRole( 'button', { name: 'Update Profile' } ).click();

		await expect( page.getByText( 'Profile updated.' ) ).toBeVisible();
		await expect( page.getByRole( 'radio', { name: /^PG/ } ) ).toBeChecked();
	} );
} );
