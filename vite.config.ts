import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({ input: 'resources/js/app.ts', refresh: true }),
        tailwindcss(),
        // "/favicon.svg" is a file in public/ and not a module to import.
        vue({ template: { transformAssetUrls: { includeAbsolute: false } } }),
    ],
    resolve: {
        alias: { '@': fileURLToPath(new URL('./resources/js', import.meta.url)) },
    },
    define: {
        // Only the composition API of vue-i18n is in use.
        __VUE_I18N_LEGACY_API__: false,
        __VUE_I18N_FULL_INSTALL__: false,
        __INTLIFY_PROD_DEVTOOLS__: false,
    },
});
