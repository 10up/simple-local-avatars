/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { uploadAvatarImage } from '../utils/helpers';

test.describe( 'Default avatar', () => {
	let attachmentId: number;

	test.beforeEach( async ( { requestUtils } ) => {
		await requestUtils.deleteAllMedia();
		attachmentId = await uploadAvatarImage( requestUtils );
	} );

	test.afterEach( async ( { admin, page } ) => {
		await admin.visitAdminPage( 'options-discussion.php' );
		await page.getByRole( 'radio', { name: 'Mystery Person' } ).check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.getByText( 'Settings saved.' ) ).toBeVisible();
	} );

	test( 'admin can set a default avatar', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'options-discussion.php' );
		await page
			.getByRole( 'button', { name: 'Choose Default Avatar' } )
			.click();

		const modal = page.getByRole( 'dialog' );
		await modal.getByRole( 'tab', { name: 'Media Library' } ).click();
		await modal.getByRole( 'checkbox', { name: 'icon-256x256' } ).click();
		await modal
			.getByRole( 'button', { name: 'Select', exact: true } )
			.click();

		await page.locator( '#avatar_simple_local_avatar' ).check();
		await page.getByRole( 'button', { name: 'Save Changes' } ).click();
		await expect( page.getByText( 'Settings saved.' ) ).toBeVisible();

		await expect(
			page.locator( '#avatar_simple_local_avatar' )
		).toBeChecked();
		await expect(
			page.locator( '#simple-local-avatar-file-id' )
		).toHaveValue( String( attachmentId ) );
	} );
} );
