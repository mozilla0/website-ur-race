// Macht die Pfade in den gebauten HTML- und CSS-Dateien relativ (/assets/x → ./assets/x bzw. ../assets/x).
// So läuft die Seite auch in einem Unterordner oder in einer Vorschau, die nicht am Domain-Stamm liegt.
import { readdirSync, readFileSync, writeFileSync, statSync } from "node:fs";
import { join, relative, dirname, sep } from "node:path";
import { fileURLToPath } from "node:url";

const root = fileURLToPath(new URL("../dist/", import.meta.url));

function* files(dir) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    if (statSync(p).isDirectory()) yield* files(p);
    else yield p;
  }
}

for (const file of files(root)) {
  // Die Fehlerseite erscheint unter jeder beliebigen Adresse, dort braucht es absolute Pfade.
  if (!/\.(html|css)$/.test(file) || file.endsWith("404.html")) continue;
  const depth = relative(root, dirname(file)).split(sep).filter(Boolean).length;
  const up = depth ? "../".repeat(depth) : "./";
  const fix = (path) => {
    if (!path.startsWith("/") || path.startsWith("//")) return path;
    const rest = path.slice(1);
    if (rest === "" || rest.startsWith("#")) return up + "index.html" + rest;
    const [p, hash = ""] = rest.split("#");
    const [q, frage = ""] = p.split("?");
    const target = q.endsWith("/") ? q + "index.html" : q;
    return up + target + (frage ? "?" + frage : "") + (hash ? "#" + hash : "");
  };
  let text = readFileSync(file, "utf8");
  if (file.endsWith(".html")) {
    text = text.replace(/\b(src|href|poster|action|data-src)="([^"]*)"/g, (_, a, v) => `${a}="${fix(v)}"`);
    text = text.replace(/\bsrcset="([^"]*)"/g, (_, v) =>
      `srcset="${v.split(",").map((s) => { const [u, ...d] = s.trim().split(/\s+/); return [fix(u), ...d].join(" "); }).join(", ")}"`);
  }
  text = text.replace(/url\((["']?)\/(?!\/)/g, (_, q) => `url(${q}${up}`);
  writeFileSync(file, text);
}
console.log("Relative Pfade gesetzt.");
