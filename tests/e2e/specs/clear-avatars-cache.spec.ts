/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'Avatar cache', () => {
	test( 'admin can clear the avatar cache', async ( { admin, page } ) => {
		await admin.visitAdminPage( 'options-discussion.php' );
		await page.getByRole( 'button', { name: 'Clear cache' } ).click();

		await expect( page.locator( '#clear_cache_message' ) ).toContainText(
			'Completed'
		);
	} );
} );
