import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/archive.css',
                'resources/css/lens-post.css',
                'resources/css/product-post.css',
                'resources/css/camera-post.css',
                'resources/css/accessories-post.css',
                'resources/js/app.js',
                'resources/js/home.js',
            ],
            refresh: true,
        }),
    ],
});
