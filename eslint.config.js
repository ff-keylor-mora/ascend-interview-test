import js from '@eslint/js';
import reactHooks from 'eslint-plugin-react-hooks';
import globals from 'globals';
import tseslint from 'typescript-eslint';

export default tseslint.config(
    {
        ignores: [
            'vendor',
            'node_modules',
            'public',
            'bootstrap/ssr',
            'storage',
            'playwright-report',
            'test-results',
            '.lighthouseci',
        ],
    },
    js.configs.recommended,
    ...tseslint.configs.recommended,
    {
        files: ['resources/js/**/*.{ts,tsx}'],
        languageOptions: { globals: globals.browser },
        plugins: { 'react-hooks': reactHooks },
        rules: {
            ...reactHooks.configs.recommended.rules,
            '@typescript-eslint/consistent-type-imports': 'error',
        },
    },
    {
        // The public page must stay framework-free.
        files: ['resources/js/public.ts', 'resources/js/public/**/*.ts'],
        rules: {
            'no-restricted-imports': [
                'error',
                {
                    patterns: [
                        {
                            group: ['*', '!./*', '!../*'],
                            message: 'The public page must not import packages (see .claude/rules/public-page.md).',
                        },
                    ],
                },
            ],
        },
    },
    {
        files: ['*.config.{js,ts}', 'scripts/**/*.{js,mjs,ts}', 'tests/e2e/**/*.ts'],
        languageOptions: { globals: globals.node },
    },
);
