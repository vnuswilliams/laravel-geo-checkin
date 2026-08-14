import { resolve } from 'node:path';
import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        outDir: 'resources/dist',
        emptyOutDir: true,
        // Inline les images (icônes de marqueurs Leaflet) en base64 pour ne
        // produire que deux fichiers : checkin.js et checkin.css.
        assetsInlineLimit: 1000 * 1000,
        cssCodeSplit: false,
        rollupOptions: {
            input: resolve(import.meta.dirname, 'resources/js/checkin.js'),
            output: {
                entryFileNames: 'checkin.js',
                assetFileNames: 'checkin.css',
            },
        },
    },
});
