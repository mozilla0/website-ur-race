import type { APIRoute } from "astro";
import { site } from "../config";

// Solange SITE_PUBLIC nicht «true» ist, sollen Suchmaschinen die Seite nicht aufnehmen.
export const GET: APIRoute = () =>
  new Response(site.public ? "User-agent: *\nAllow: /\n" : "User-agent: *\nDisallow: /\n", {
    headers: { "Content-Type": "text/plain; charset=utf-8" },
  });
