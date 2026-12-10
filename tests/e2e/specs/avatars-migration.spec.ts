/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'Avatar migration', () => {
	test( 'reports that nothing was migrated from WP User Avatar', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'options-discussion.php' );
		await page
			.getByRole( 'button', {
				name: 'Migrate avatars from WP User Avatar to Simple Local Avatars',
			} )
			.click();

		await expect(
			page.locator(
				'.simple-local-avatars-migrate-from-wp-user-avatar-progress'
			)
		).toHaveText( 'No avatars were migrated from WP User Avatar.' );
	} );
} );
