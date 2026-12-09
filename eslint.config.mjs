import js from '@eslint/js';
import globals from 'globals';

export default [
	js.configs.recommended,
	{
		files: [ 'assets/js/**/*.js' ],
		languageOptions: {
			ecmaVersion: 2020,
			sourceType: 'script',
			globals: { ...globals.browser, wp: 'readonly', jQuery: 'readonly' },
		},
		rules: {
			eqeqeq: [ 'error', 'always' ],
			'no-implied-eval': 'error',
			'no-eval': 'error',
		},
	},
];
