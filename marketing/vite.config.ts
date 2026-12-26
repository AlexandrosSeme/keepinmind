import { fileURLToPath, URL } from "node:url";
import { defineConfig } from "vite";
import react from "@vitejs/plugin-react-swc";

export default defineConfig({
  root: fileURLToPath(new URL(".", import.meta.url)),
  // Separate dependency graphs, including simultaneous dev servers.
  cacheDir: fileURLToPath(
    new URL(
      "./node_modules/.vite-marketing-" +
        (process.argv.join(" ").match(/--port[ =](\d+)/)?.[1] ?? "default") +
        (process.argv.includes("127.0.0.1") ? "-ipv4" : ""),
      import.meta.url,
    ),
  ),
  resolve: { dedupe: ["react", "react-dom"] },
  plugins: [react()],
  publicDir: "public",
  build: {
    outDir: "dist",
    emptyOutDir: true,
  },
  server: {
    port: 5174,
  },
});
