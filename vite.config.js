import { defineConfig } from 'vite';
import { resolve } from 'node:path';

// Собираем в theme/adaptgo/dist с фиксированными именами файлов.
// Сброс кэша делаем через filemtime() в inc/assets.php, поэтому хэши в именах не нужны.
export default defineConfig({
  publicDir: false,
  base: './',
  build: {
    outDir: 'theme/adaptgo/dist',
    emptyOutDir: true,
    sourcemap: false,
    rollupOptions: {
      input: resolve(import.meta.dirname, 'theme/adaptgo/src/js/main.js'),
      output: {
        entryFileNames: 'main.js',
        assetFileNames: (a) => ((a.names?.[0] || a.name || '').endsWith('.css') ? 'main.css' : 'assets/[name][extname]'),
      },
    },
  },
});
