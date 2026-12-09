/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { getAvatar, setAvatar, uploadAvatarImage } from '../utils/helpers';

test.describe( 'Delete avatar', () => {
	test.beforeEach( async ( { requestUtils } ) => {
		await setAvatar(
			requestUtils,
			await uploadAvatarImage( requestUtils )
		);
	} );

	test( 'admin can remove their avatar', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		await admin.visitAdminPage( 'profile.php' );
		const remove = page.getByRole( 'link', {
			name: 'Remove local avatar',
		} );
		await remove.click();

		await expect( remove ).toBeHidden();
		expect( await getAvatar( requestUtils ) ).toBeNull();
	} );
} );
