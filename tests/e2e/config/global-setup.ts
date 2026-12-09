/**
 * Runs once before the E2E suite.
 *
 * Logs in as admin and saves the storage state every spec reuses, checks the
 * plugin is loaded, then resets the site to a known state. Each spec seeds the
 * media and avatars it needs.
 */

/**
 * External dependencies
 */
import { request } from '@playwright/test';
import type { FullConfig } from '@playwright/test';

/**
 * WordPress dependencies
 */
import { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { getAvatar } from '../utils/helpers';

async function globalSetup( config: FullConfig ) {
	const { storageState, baseURL } = config.projects[ 0 ].use;
	const storageStatePath =
		typeof storageState === 'string' ? storageState : undefined;

	const requestContext = await request.newContext( { baseURL } );
	const requestUtils = new RequestUtils( requestContext, {
		storageStatePath,
	} );

	// Authenticate and save the storageState to disk.
	await requestUtils.setupRest();

	/*
	 * The plugin stays "active" but does nothing when its Composer-installed
	 * 10up-lib/ directory is missing. Its REST field only exists once it runs.
	 */
	if ( undefined === ( await getAvatar( requestUtils, false ) ) ) {
		throw new Error(
			'Simple Local Avatars is not loaded. Run `composer install` (10up-lib/ is missing).'
		);
	}

	// Reset the test environment before running the tests.
	await Promise.all( [
		requestUtils.deleteAllPosts(),
		requestUtils.deleteAllMedia(),
		requestUtils.resetPreferences(),
	] );

	await requestContext.dispose();
}

export default globalSetup;
