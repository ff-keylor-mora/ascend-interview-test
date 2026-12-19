import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Admin SPA (Inertia + React)
                'resources/css/admin.css',
                'resources/js/admin/app.tsx',
                // Public page: tiny, framework-free bundle (see .claude/rules/public-page.md)
                'resources/css/public.css',
                'resources/js/public.ts',
            ],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    build: {
        // Old phones: transpile JS down and keep CSS syntax conservative.
        target: ['es2017', 'safari12', 'chrome64'],
        cssTarget: ['safari12', 'chrome64'],
        // The admin bundle (React + Inertia) is ~160 KB gzip; that's fine for staff.
        chunkSizeWarningLimit: 700,
    },
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    server: {
        // Vite runs inside Docker: listen on all interfaces, but tell the
        // browser to load assets from localhost.
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        origin: 'http://localhost:5173',
        cors: true,
        hmr: { host: 'localhost' },
        watch: {
            ignored: ['**/storage/framework/views/**', '**/vendor/**'],
        },
    },
});
