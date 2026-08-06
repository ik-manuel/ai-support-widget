import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { resolve } from 'path';

export default defineConfig(({ command }) => {
    // Check if we're building the widget specifically
    if (process.env.BUILD_WIDGET === 'true') {
        return {
            publicDir: false,
            build: {
                lib: {
                    entry: resolve(import.meta.dirname, 'resources/js/widget/widget.js'),
                    name: 'AIWidget',
                    formats: ['iife'],
                    fileName: () => 'widget.js',
                },
                outDir: 'public/build',
                emptyOutDir: false,
                minify: true,
                rollupOptions: {
                    output: {
                        entryFileNames: 'widget.js',
                    },
                },
            },
        };
    }

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
                fonts: [
                    bunny('Instrument Sans', {
                        weights: [400, 500, 600],
                    }),
                ],
            }),
            tailwindcss(),
        ],
        server: {
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
