import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { basename, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const projectRoot = fileURLToPath(new URL('.', import.meta.url));
const phpBasePath = `/${basename(projectRoot)}`;
const phpProxy = Object.fromEntries(
    ['/api', '/index.php', '/assets'].map((path) => [
        path,
        {
            target: 'http://127.0.0.1',
            rewrite: (requestPath) => `${phpBasePath}${requestPath}`
        }
    ])
);

export default defineConfig({
    root: resolve(projectRoot, 'react'),
    base: './',
    plugins: [react()],
    server: {
        proxy: phpProxy
    },
    preview: {
        proxy: phpProxy
    },
    build: {
        outDir: resolve(projectRoot, 'assets/react'),
        emptyOutDir: true,
        manifest: 'manifest.json',
        rollupOptions: {
            input: resolve(projectRoot, 'react/index.html')
        }
    }
});
