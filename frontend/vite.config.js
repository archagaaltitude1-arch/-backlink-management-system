import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    envDir: '..',
    plugins: [react(), tailwindcss()],
    base: '/app/',
    build: {
        outDir: '../public/app',
        emptyOutDir: true,
    },
});
