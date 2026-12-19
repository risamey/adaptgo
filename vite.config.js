import { defineConfig } from 'vite';
import { resolve } from 'node:path';

// Сборка в theme/adaptgo/dist. Имена файлов фиксированные:
// кэш сбрасывается через filemtime() в inc/assets.php, а шрифты нужны по известному пути для preload.
export default defineConfig({
  publicDir: false,
  base: './',
  build: {
    outDir: 'theme/adaptgo/dist',
    emptyOutDir: true,
    sourcemap: false,
    assetsInlineLimit: 0,
    cssCodeSplit: false,
    rollupOptions: {
      input: resolve(import.meta.dirname, 'theme/adaptgo/src/js/app.js'),
      output: {
        format: 'iife',
        entryFileNames: 'main.js',
        assetFileNames: (a) => {
          const name = a.names?.[0] || a.name || '';
          if (name.endsWith('.css')) return 'main.css';
          if (/\.woff2?$/.test(name)) return 'fonts/[name][extname]';
          return 'assets/[name][extname]';
        },
      },
    },
  },
});
