/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'Plugin activation', () => {
	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.activatePlugin( 'simple-local-avatars' );
	} );

	test( 'can deactivate and activate the plugin', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'plugins.php' );
		await page
			.getByRole( 'link', { name: 'Deactivate Simple Local Avatars' } )
			.click();
		await expect(
			page.getByRole( 'link', { name: 'Activate Simple Local Avatars' } )
		).toBeVisible();

		await page
			.getByRole( 'link', { name: 'Activate Simple Local Avatars' } )
			.click();
		await expect(
			page.getByRole( 'link', { name: 'Deactivate Simple Local Avatars' } )
		).toBeVisible();

		await admin.visitAdminPage( 'profile.php' );
		await expect(
			page.getByRole( 'heading', { name: 'Avatar', exact: true } )
		).toBeVisible();
	} );
} );
