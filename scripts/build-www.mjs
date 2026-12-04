// Copie les fichiers de la PWA dans www/, le dossier que Capacitor embarque dans l'app Android.
import { cpSync, mkdirSync, rmSync } from "node:fs";

const files = ["index.html", "manifest.webmanifest", "sw.js"];

rmSync("www", { recursive: true, force: true });
mkdirSync("www");
for (const f of files) cpSync(f, `www/${f}`);
console.log(`www/ prêt (${files.length} fichiers)`);
