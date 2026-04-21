import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  plugins: [
    tailwindcss(),
  ],
  publicDir: 'assets/static',
  build: {
    outDir: 'public/build',  // Compiled assets will go here
    emptyOutDir: true,
    manifest: true,          // Generates a manifest.json file for PHP to read
    rollupOptions: {
      // The entry point(s) to our application
      input: 'assets/js/app.js',
    },
  },
  server: {
    strictPort: true,
    port: 5173,
    // Enable CORS for Vite dev server so PHP can consume assets smoothly
    cors: true,
    origin: 'http://localhost:5173',
  },
});