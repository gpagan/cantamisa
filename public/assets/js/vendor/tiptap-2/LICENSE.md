# Tiptap (empaquetado propio)

`tiptap.bundle.js` es un bundle propio, generado con `esbuild` a partir de:

- `@tiptap/core` 2.27.3
- `@tiptap/starter-kit` 2.27.3
- `@tiptap/extension-link` 2.27.3
- `@tiptap/extension-placeholder` 2.27.3
- ProseMirror (vía `@tiptap/pm`, que Tiptap reempaqueta)

Todas estas librerías están licenciadas bajo **MIT** (Tiptap / überdosis GmbH;
ProseMirror / Marijn Haverbeke). El código fuente de Tiptap está en
https://github.com/ueberdosis/tiptap y el de ProseMirror en
https://github.com/prosemirror.

No se usa ningún CDN en tiempo de ejecución (§1.1 de CLAUDE.md): el bundle se
generó una sola vez en desarrollo (Node + esbuild, herramienta de compilación,
igual que el binario de Tailwind) y el archivo resultante se versiona aquí.
Envoltorio propio (`entry.js`, la parte que expone `window.CantaMisaEditor`)
es de este proyecto.
