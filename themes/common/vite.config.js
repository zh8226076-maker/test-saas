import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue2";
import DefineOptions from "unplugin-vue-define-options/vite";

export default defineConfig({
  plugins: [
    laravel({
      input: ["themes/common/inertia/main.js"],
      buildDirectory: "build/common",
    }),
    vue({
      // template: {
      //   transformAssetUrls: {
      //     base: null,
      //     includeAbsolute: false,
      //   },
      // },
    }),
    {
      name: "blade",
      handleHotUpdate({ file, server }) {
        if (file.endsWith(".blade.php")) {
          server.ws.send({
            type: "full-reload",
            path: "*",
          });
        }
      },
    },
    DefineOptions(),
  ],
  define: { "process.env": {} },
  resolve: {
    alias: {
      "@inertia": "/themes/common/inertia",
    },
  },
  build: {
    chunkSizeWarningLimit: 5000,
  },
  server: {
    cors: true,
  },
});
