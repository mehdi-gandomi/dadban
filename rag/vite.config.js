import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Dev service (docker-compose.dev.yml `vite`): HMR without rebuilding the
// image. The bind-mounted source is watched with polling because file
// events do not cross the Windows NTFS bind mount reliably. Production
// `vite build` ignores the server block entirely.
const vitePort = Number(process.env.VITE_PORT || 5173);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/socket.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: process.env.VITE_HOST || 'localhost',
        port: vitePort,
        strictPort: true,
        hmr: {
            host: process.env.VITE_HMR_HOST || 'localhost',
            clientPort: Number(process.env.VITE_HMR_CLIENT_PORT || vitePort),
        },
        watch: {
            usePolling: process.env.VITE_USE_POLLING === '1',
            interval: 300,
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
