import js from '@eslint/js';
import prettier from 'eslint-config-prettier/flat';
import vue from 'eslint-plugin-vue';
import accessibility from 'eslint-plugin-vuejs-accessibility';
import { defineConfig, globalIgnores } from 'eslint/config';
import globals from 'globals';
import ts from 'typescript-eslint';

export default defineConfig(
    globalIgnores(['node_modules', 'public', 'resources/js/generated', 'storage', 'vendor']),

    js.configs.recommended,
    ts.configs.recommended,
    vue.configs['flat/recommended'],
    accessibility.configs['flat/recommended'],
    prettier,

    {
        files: ['resources/js/**/*.{ts,vue}'],
        languageOptions: {
            globals: globals.browser,
            parserOptions: { parser: ts.parser },
        },
        rules: {
            // The type checker does both better.
            'no-undef': 'off',
            'vue/require-default-prop': 'off',

            'vue/block-lang': ['error', { script: { lang: 'ts' } }],
            'vue/multi-word-component-names': 'off',
            'vue/no-unused-properties': 'error',
            'vue/no-unused-refs': 'error',
            'vue/no-v-html': 'error',

            // FormField ties the label to the field through a slot, which
            // neither rule can follow. The browser check covers it.
            'vuejs-accessibility/form-control-has-label': 'off',
            'vuejs-accessibility/label-has-for': 'off',

            // Takes the Link component of Inertia for the HTML element "link".
            'vuejs-accessibility/aria-unsupported-elements': 'off',

            // Needed to extend the interfaces of a package.
            '@typescript-eslint/no-empty-object-type': ['error', { allowInterfaces: 'with-single-extends' }],
        },
    },

    {
        files: ['*.config.{js,ts}', 'scripts/**/*.js'],
        languageOptions: { globals: globals.node },
    },
);
