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
  plugins: [react()],
  resolve: {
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
    proxy: {
      ...laravelProxy,
      "/api/maileroo": {
        target: "https://smtp.maileroo.com/api/v2",
        changeOrigin: true,
        secure: true,
        rewrite: (path) => {
          // Remove /api/maileroo prefix and keep the rest
          const newPath = path.replace(/^\/api\/maileroo/, "");
          console.log("Proxy rewrite:", path, "->", newPath);
          return newPath;
        },
        configure: (proxy) => {
          proxy.on("proxyReq", (proxyReq, req) => {
            // Forward all headers including X-Api-Key
            if (req.headers["x-api-key"]) {
              proxyReq.setHeader(
                "X-Api-Key",
                req.headers["x-api-key"] as string,
              );
            }
            if (req.headers["authorization"]) {
              proxyReq.setHeader(
                "Authorization",
                req.headers["authorization"] as string,
              );
            }
            console.log("Proxying request to Maileroo:", req.url);
          });
          proxy.on("error", (err) => {
            console.error("Proxy error:", err);
          });
        },
      },
    },
  },
});
