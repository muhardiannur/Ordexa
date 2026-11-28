import { realpathSync } from 'node:fs';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Windows: bila terminal membuka folder dengan huruf besar/kecil berbeda (mis. dari Git Bash),
// alamat font di CSS hasil build menjadi rusak. Samakan dulu dengan nama asli di disk.
process.chdir(realpathSync.native(process.cwd()));

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
