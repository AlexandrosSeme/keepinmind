import { fileURLToPath, URL } from "node:url";
import { defineConfig } from "vite";
import react from "@vitejs/plugin-react-swc";

// https://vite.dev/config/
const laravelProxy = {
  "/laravel": {
    target: "http://127.0.0.1:8000",
    changeOrigin: true,
    rewrite: (path: string) => path.replace(/^\/laravel/, ""),
  },
};

export default defineConfig({
  // Separate dependency graphs, including simultaneous dev servers.
  cacheDir: fileURLToPath(
    new URL(
      "./node_modules/.vite-crm-" +
        (process.argv.join(" ").match(/--port[ =](\d+)/)?.[1] ?? "default") +
        (process.argv.includes("127.0.0.1") ? "-ipv4" : ""),
      import.meta.url,
    ),
  ),
  optimizeDeps: {
    include: [
      "react",
      "react-dom/client",
      "@tanstack/react-table",
      "@tanstack/react-table/legacy",
    ],
  },
  plugins: [react()],
  resolve: {
    dedupe: ["react", "react-dom"],
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
  },
  build: {
    rollupOptions: {
      output: {
        manualChunks(id) {
          if (!id.includes("node_modules")) return;
          if (
            id.includes("react-dom") ||
            id.includes("/react/") ||
            id.includes("scheduler")
          ) {
            return "react";
          }
          if (id.includes("react-router")) return "router";
          if (id.includes("i18next")) return "i18n";
          if (id.includes("@tanstack/react-query")) return "query";
          if (id.includes("moment")) return "moment";
        },
      },
    },
  },
  preview: {
    proxy: laravelProxy,
  },
  server: {
    proxy: laravelProxy,
  },
});
