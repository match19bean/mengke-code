import { defineConfig, loadEnv } from 'vite';
import path from 'path';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  return {
    publicDir: false, // 禁用 public 目錄複製，避免衝突
    build: {
      outDir: 'public/widget/v1',
      emptyOutDir: true,
      minify: 'esbuild',
      rollupOptions: {
        input: {
          loader: path.resolve(__dirname, 'resources/widget/loader.js'),
          bundle: path.resolve(__dirname, 'resources/widget/bundle.js'),
        },
        output: {
          entryFileNames: '[name].js',
          chunkFileNames: '[name].js',
          assetFileNames: '[name].[ext]',
        },
      },
    },
    define: {
      __WIDGET_API_BASE__: JSON.stringify(env.WIDGET_API_BASE || 'https://unlocking.test/api/widget/v1'),
    },
  };
});
