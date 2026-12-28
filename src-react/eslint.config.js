import js from '@eslint/js'
import globals from 'globals'
import reactHooks from 'eslint-plugin-react-hooks'
import reactRefresh from 'eslint-plugin-react-refresh'
import tseslint from 'typescript-eslint'
import { defineConfig, globalIgnores } from 'eslint/config'

export default defineConfig([
  globalIgnores(['dist', 'contract/dist']),
  {
    files: ['**/*.{ts,tsx}'],
    extends: [
      js.configs.recommended,
      tseslint.configs.recommended,
      reactHooks.configs['recommended-latest'],
      reactRefresh.configs.vite,
    ],
    languageOptions: {
      ecmaVersion: 2020,
      globals: globals.browser,
    },
  },
  // The plugin's plain front-end scripts (`npm run lint:scripts`, run from the
  // plugin root). They ship unbundled, as classic browser scripts that read
  // WordPress, jQuery and Elementor from the page's globals.
  {
    files: ['src/**/assets/js/**/*.js', 'assets/frontend/js/**/*.js'],
    ignores: ['**/*.min.js', '**/vendor/**'],
    extends: [js.configs.recommended],
    languageOptions: {
      ecmaVersion: 2020,
      sourceType: 'script',
      globals: {
        ...globals.browser,
        jQuery: 'readonly',
        elementorFrontend: 'readonly',
        elementorModules: 'readonly',
        elementor: 'readonly',
        Swiper: 'readonly',
      },
    },
    rules: {
      'no-unused-vars': ['error', { args: 'after-used', caughtErrors: 'none' }],
      eqeqeq: ['error', 'smart'],
      'no-var': 'off',
      'no-implicit-globals': 'error',
    },
  },
])
