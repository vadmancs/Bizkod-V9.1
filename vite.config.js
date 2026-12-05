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
    experimental: {
        // Same reason: fonts and images named inside the CSS must be found next to the
        // CSS file ("./font.woff2"), not at /build/assets/… on the server root.
        renderBuiltUrl(filename, { hostType }) {
            return hostType === 'css' ? { relative: true } : undefined;
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
