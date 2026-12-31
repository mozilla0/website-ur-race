// @ts-check
import { defineConfig } from "astro/config";

// Statische Seite: «npm run build» erzeugt den Ordner dist/ für den Webspace.
export default defineConfig({
  site: process.env.SITE_URL || undefined,
  output: "static",
  trailingSlash: "ignore",
  build: { format: "directory", assets: "assets" },
});
