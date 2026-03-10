import { defineConfig, loadEnv } from 'vite';
import laravel, { refreshPaths } from 'laravel-vite-plugin';
import Components from 'unplugin-vue-components/vite';
import AutoImport from 'unplugin-auto-import/vite';
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers';
import vue from '@vitejs/plugin-vue';
import i18n from 'laravel-vue-i18n/vite';
import path from 'path';
import tailwindcss from '@tailwindcss/vite';
// import { visualizer } from "rollup-plugin-visualizer";

const elementPlusComponentChunks = ['dialog', 'drawer', 'switch', 'input-number', 'notification'];

const resolveElementPlusChunk = (id) => {
  if (id.includes('element-plus/dist')) {
    return 'element-plus-style';
  }

  for (const component of elementPlusComponentChunks) {
    if (id.includes(`/element-plus/es/components/${component}/`)) {
      return `element-plus-${component}`;
    }
  }

  return 'element-plus-core';
};

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const viteHost = env.VITE_HOST || 'localhost';
  const vitePort = Number(env.VITE_PORT) || 5173;

  return {
    cacheDir: 'node_modules/.vite',
    optimizeDeps: {
      include: ['vue', 'element-plus', 'epubjs', 'crypto-js'],
      exclude: ['@vite/client', '@vite/env'],
    },
    plugins: [
      laravel({
        input: [
          'resources/css/app.css',
          'resources/js/app.js',
          'resources/js/vue.js',
          'resources/platform/app.css',
          'resources/css/tailwind.css',
          'resources/css/filament/admin/theme.css',
        ],
        refresh: refreshPaths,
      }),
      tailwindcss(),
      vue({
        template: {
          transformAssetUrls: {
            base: null,
            includeAbsolute: false,
          },
        },
      }),
      AutoImport({
        resolvers: [ElementPlusResolver()],
      }),
      Components({
        resolvers: [ElementPlusResolver()],
      }),
      i18n(),
      //安装包大小分析插件
      // visualizer({
      //   open: true, // 注意这里要设置为true，否则无效
      //   gzipSize: true, // 分析图生成的文件名
      //   brotliSize: true, // 收集 brotli 大小并将其显示
      //   filename: 'stats.html', // 分析图生成的文件名
      // }),
    ],
    resolve: {
      alias: {
        vue: path.resolve(__dirname, 'node_modules/vue'),
        'ziggy-js': path.resolve('vendor/tightenco/ziggy'),
        '@epub-reader': path.resolve(__dirname, 'epub-reader/resources/js'),
      },
    },
    server: {
      host: true,
      port: vitePort,
      hmr: {
        host: viteHost,
        protocol: 'ws',
        port: vitePort,
      },
      watch: {
        usePolling: false,
        ignored: ['**/node_modules/**', '**/vendor/**', '**/storage/**', '**/public/**'],
      },
      cors: {
        origin:
          /^https?:\/\/(?:(?:[^:]+\.)?192.168.*.*|localhost|timelesspub.test|unlocking.test|aitehub.unlocking.test|yunwu.unlocking.test|jenny-clinic.unlocking.test|host.docker.internal|nginx|127\.0\.0\.1|\[::1\])(?::\d+)?$/,
      },
    },
    build: {
      minify: 'esbuild',
      rollupOptions: {
        output: {
          manualChunks(id) {

            if (id.includes('node_modules')) {
              if (id.includes('element-plus')) return resolveElementPlusChunk(id);
              if (id.includes('vue')) return 'vue';
              if (id.includes('swiper')) return 'swiper';
              if (id.includes('sweetalert2')) return 'sweetalert2';
              if (id.includes('chart.js')) return 'chartjs';
              if (id.includes('epubjs')) return 'epubjs';
              if (id.includes('jszip')) return 'jszip';
              if (id.includes('validator')) return 'validator';
              if (id.includes('flowbite')) return 'flowbite';
              if (id.includes('crypto-js')) return 'crypto-js';
              if (id.includes('vimeo')) return 'vimeo';
              return 'vendor';
            }
          },
        },
      },
    },
  };
});
