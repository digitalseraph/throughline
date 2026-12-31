// The project's Vite settings, for a browser outside the container.
import { defineConfig, mergeConfig } from 'vite';
import project from '../vite.config.ts';

const port = process.env.VITE_SHOWN_PORT ?? '5173';

export default defineConfig(
    mergeConfig(project, {
        server: {
            host: '0.0.0.0',
            port: 5173,
            strictPort: true,
            origin: `http://localhost:${port}`,
            hmr: { clientPort: Number(port) },
            cors: { origin: process.env.APP_URL },
            // The checkout also holds .env files and uploaded resumes: serve only what pages need
            fs: { strict: true, allow: ['resources', 'node_modules', 'vendor/tightenco/ziggy'] },
        },
    }),
);
