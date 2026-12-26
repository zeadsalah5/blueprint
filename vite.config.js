import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/field.css',
                'resources/js/app.js',
                'resources/js/field.js',
                'resources/js/live.js',
                'resources/js/portal.js',
            ],
            refresh: true,
            // No `fonts:` entry on purpose. Both families are self-hosted and
            // subset in public/fonts, declared in resources/css/fonts.css, so
            // the live site makes no third-party font request (ADR 32).
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
