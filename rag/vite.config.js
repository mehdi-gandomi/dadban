import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { existsSync, utimesSync } from 'node:fs';
import { resolve } from 'node:path';

// Heartbeat for public/hot: while this dev server is alive, keep the hot
// file fresh. The app deletes a hot file older than 45s (AppServiceProvider),
// so a vite service that was killed, or a PC that was switched off, can no
// longer leave every @vite page pointing at a dead dev server (the widget
// then sat on "connecting" because socket.js never loaded).
const hotHeartbeat = {
    name: 'dadban-hot-heartbeat',
    configureServer() {
        const hot = resolve(process.cwd(), 'public/hot');
        const beat = () => { try { if (existsSync(hot)) { const now = new Date(); utimesSync(hot, now, now); } } catch {} };
        const timer = setInterval(beat, 10000);
        timer.unref?.();
    },
};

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
        hotHeartbeat,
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
