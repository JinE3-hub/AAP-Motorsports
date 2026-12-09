import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    // Mobility X's dev server owns 127.0.0.1:5173; a fixed port of our own keeps this site from loading its assets.
    server: {
        host: '127.0.0.1',
        port: 5174,
        strictPort: true,
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
