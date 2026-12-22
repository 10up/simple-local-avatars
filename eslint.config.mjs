/**
 * ESLint flat config. Extends the `@wordpress/scripts` default config.
 */

/**
 * WordPress dependencies
 */
import defaultConfig from '@wordpress/scripts/config/eslint.config.cjs';

export default [
	{
		ignores: [
			'artifacts/**',
			'build/**',
			'dist/**',
			'node_modules/**',
			'release/**',
			'vendor/**',
		],
	},
	...defaultConfig,
	{
		// The admin script uses snake_case names throughout, and reads the
		// i10n_SimpleLocalAvatars object that PHP localizes.
		files: [ 'assets/js/simple-local-avatars.js' ],
		rules: {
			camelcase: 'off',
		},
	},
];
