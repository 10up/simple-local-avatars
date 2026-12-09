/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { getAvatar, setAvatar, uploadAvatarImage } from '../utils/helpers';

test.describe( 'Set avatar from the media library', () => {
	let uploadedId: number;

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllMedia();
		uploadedId = await uploadAvatarImage( requestUtils );
		// Start from the uncropped upload, so the saved avatar must change.
		await setAvatar( requestUtils, uploadedId );
	} );

	test( 'admin can select and crop a local avatar', async ( {
		admin,
		page,
		requestUtils,
	} ) => {
		await admin.visitAdminPage( 'profile.php' );
		await page
			.getByRole( 'link', { name: 'Choose from Media Library' } )
			.click();

		const modal = page.getByRole( 'dialog' );
		await modal.getByRole( 'tab', { name: 'Media Library' } ).click();
		await modal.getByRole( 'checkbox', { name: 'icon-256x256' } ).click();
		await modal
			.getByRole( 'button', { name: 'Select avatar and Crop' } )
			.click();
		await modal.getByRole( 'button', { name: 'Crop image' } ).click();

		await expect(
			page.locator( '#simple-local-avatar-photo img' )
		).toHaveAttribute( 'src', /cropped-icon-256x256/ );
		await expect(
			page.getByRole( 'link', { name: 'Remove local avatar' } )
		).toBeVisible();

		// The cropped copy is saved as the avatar.
		const avatar = await getAvatar( requestUtils );
		expect( avatar?.media_id ).not.toBe( uploadedId );
		expect( avatar?.full ).toContain( 'cropped-icon-256x256' );

		await page.reload();
		await expect(
			page.locator( '#simple-local-avatar-photo img' )
		).toHaveAttribute( 'src', /cropped-icon-256x256/ );
	} );
} );
