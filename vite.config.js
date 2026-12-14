import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { readdirSync } from 'node:fs';

// Cada arquivo em resources/css/fontes/ é uma entrada separada.
// Assim, cada cliente (tenant) carrega apenas as fontes que usa.
// As fontes ficam hospedadas no próprio servidor (sem Google Fonts/CDN).
const fontes = readdirSync('resources/css/fontes')
    .filter((arquivo) => arquivo.endsWith('.css'))
    .map((arquivo) => `resources/css/fontes/${arquivo}`);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', ...fontes],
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
