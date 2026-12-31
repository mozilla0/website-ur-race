// @ts-check
import { defineConfig } from "astro/config";

// xn--kehrenknig-kcb.ch ist kehrenkönig.ch in der technischen Schreibweise.
// Statische Seite: «npm run build» erzeugt den Ordner dist/ für den Webspace.
export default defineConfig({
  site: process.env.SITE_URL || "https://xn--kehrenknig-kcb.ch",
  output: "static",
  trailingSlash: "ignore",
  build: { format: "directory", assets: "assets" },
});
