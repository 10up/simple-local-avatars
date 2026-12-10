/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { setAvatar, uploadAvatarImage } from '../utils/helpers';

test.describe( 'Avatar on the front end', () => {
	let previousTheme: string;

	test.beforeAll( async ( { requestUtils } ) => {
		const [ theme ] = ( await requestUtils.rest( {
			path: '/wp/v2/themes',
			params: { status: 'active' },
		} ) ) as { stylesheet: string }[];
		previousTheme = theme.stylesheet;

		// Twenty Twenty-One shows the author's avatar in the bio below a post.
		await requestUtils.activateTheme( 'twentytwentyone' );
		await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/users/me',
			data: { description: 'Admin bio' },
		} );
		await setAvatar(
			requestUtils,
			await uploadAvatarImage( requestUtils )
		);
	} );

	test.afterAll( async ( { requestUtils } ) => {
		await requestUtils.activateTheme( previousTheme );
		await requestUtils.rest( {
			method: 'POST',
			path: '/wp/v2/users/me',
			data: { description: '' },
		} );
		await requestUtils.deleteAllPosts();
	} );

	test( 'shows the local avatar in the author bio of a post', async ( {
		page,
		requestUtils,
	} ) => {
		const post = await requestUtils.createPost( {
			title: 'Test Simple Avatars Post',
			status: 'publish',
		} );

		await page.goto( post.link );

		const avatar = page.locator( '.author-bio .avatar' );
		await expect( avatar ).toBeVisible();
		await expect( avatar ).toHaveAttribute( 'src', /icon-256x256/ );
	} );
} );
