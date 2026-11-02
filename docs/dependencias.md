# Dependencias externas registradas

Checklist de §17 de CLAUDE.md — toda dependencia que no sea código propio se anota aquí.

| Nombre | Versión | Licencia | Motivo | Dónde vive |
|---|---|---|---|---|
| Tiptap (`@tiptap/core`, `starter-kit`, `extension-link`, `extension-placeholder`) + ProseMirror | 2.27.3 | MIT | El admin necesita un editor de texto enriquecido real (negritas, listas, encabezados, enlaces) para la biografía de los autores — escribir un editor WYSIWYG propio desde cero no es razonable. | `public/assets/js/vendor/tiptap-2/tiptap.bundle.js` (bundle propio generado una sola vez con `esbuild`, sin CDN en tiempo de ejecución — ver `LICENSE.md` en esa misma carpeta) |

**Cómo se generó el bundle de Tiptap** (para poder actualizarlo más adelante):
```bash
mkdir tiptap-build && cd tiptap-build
npm init -y
npm install @tiptap/core@2 @tiptap/starter-kit@2 @tiptap/extension-link@2 @tiptap/extension-placeholder@2 esbuild
# copiar entry.src.js aquí como entry.js
npx esbuild entry.js --bundle --format=iife --minify --target=es2019 --outfile=tiptap.bundle.js
```
Node/npm/esbuild son solo herramientas de compilación (igual que el binario de Tailwind) — no se usan en producción ni el servidor los necesita instalados.
