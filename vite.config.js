import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/scss/app.scss',
                'resources/js/app.js',
                'resources/js/builder.js',
                'resources/js/reports.js',
                'resources/js/push.js',
                'resources/js/pwa.js',
                'resources/scss/monitor.scss',
                'resources/js/monitor.js',
            ],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                // silence Bootstrap's @import deprecation notices on Dart Sass
                quietDeps: true,
                silenceDeprecations: ['import', 'global-builtin', 'color-functions'],
            },
        },
    },
});
