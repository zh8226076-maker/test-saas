import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue2'
import { fileURLToPath } from 'url'
import Pages from 'vite-plugin-pages'

export default defineConfig({
  plugins: [
    laravel({
      input: [
        'packages/backend/src/main.js',
        'packages/backend/css/loader.css',
      ],
      refresh: ['packages/**/*.vue', 'packages/**/*.js'],
      // refresh: true,
      hotFile: 'public/backend.hot',
      buildDirectory: 'build/backend',
    }),
    vue(),
    Pages({
      dirs: ['packages/backend/src/pages'],
      exclude: ['**/components/*.vue'],
      extensions: ['vue'], // 識別帶有vue和md後綴的檔案為路由
    }),
  ],
  define: { 'process.env': {} },
  resolve: {
    alias: {
      // '@': fileURLToPath(new URL('./src/', import.meta.url)),
      // '@axios': fileURLToPath(new URL('./src/libs/axios', import.meta.url)),
      '@': fileURLToPath(new URL('./src/', import.meta.url)),
      '@themeConfig': fileURLToPath(new URL('./themeConfig.js', import.meta.url)),
      '@scss': fileURLToPath(new URL('./src/assets/scss', import.meta.url)),
      '@core': fileURLToPath(new URL('./src/@core', import.meta.url)),
      '@validations': fileURLToPath(new URL('./src/@core/utils/validations/validations.js', import.meta.url)),
      '@axios': fileURLToPath(new URL('./src/libs/axios', import.meta.url)),
      '@echo': fileURLToPath(new URL('./src/libs/echo', import.meta.url)),
    },
  },
  optimizeDeps: {
    include: ['@vitorpamplona/instascan'],
  },
  build: {
    chunkSizeWarningLimit: 5000,
  },
  server: {
    cors: true,
  },
});
