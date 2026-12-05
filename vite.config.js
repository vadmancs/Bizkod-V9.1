import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        // The app is served from a sub-folder (/Bizkod/public). Vite's preload helper
        // would ask for shared chunks at /build/... on the server root and get a 404.
        // Normal relative imports work everywhere, so the preloading is switched off.
        modulePreload: false,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
