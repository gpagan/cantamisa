# Banderas — origen y licencia

85 banderas nacionales en SVG, nombradas por su código ISO 3166-1 alfa-2 en minúsculas
(`hn.svg`, `es.svg`, `va.svg`…). Se sirven como archivos estáticos desde el propio servidor:
**en tiempo de ejecución no hay ninguna llamada a Internet** (§1.1 de CLAUDE.md).

| Aspecto | Detalle |
|---|---|
| Origen | [flagcdn.com](https://flagcdn.com) — conjunto SVG de banderas de dominio público |
| Licencia | Los diseños de las banderas son de dominio público (no están protegidos por derechos de autor); flagcdn se distribuye bajo MIT |
| Formato | SVG, 2:1 o 3:2 según bandera, ~0,2 KB a 243 KB (las más pesadas son El Salvador, Bolivia, Ecuador, España, República Dominicana, México, Montenegro y Vaticano por su heráldica detallada) |
| Descarga | Una sola vez, por desarrollo. Se versionan en el repositorio; el servidor de producción nunca las descarga |

## Cómo se regenera el set

```powershell
$codigos = @('hn','gt','es', /* … */)
foreach ($c in $codigos) {
  Invoke-WebRequest "https://flagcdn.com/$c.svg" -OutFile "public/assets/img/banderas/$c.svg"
}
```

Solo al **añadir un país nuevo**, nunca como parte del arranque de la app. El helper
`bandera_pais()` (en `app/Support/helpers.php`) cae automáticamente en una insignia con el
código ISO cuando el SVG no existe, así que un país sin bandera nunca rompe la página.

## Nota sobre banderas de precisión debatable

`xk.svg` (Kosovo), `va.svg` (Ciudad del Vaticano), `gi.svg` (Gibraltar), `fo.svg` (Islas Feras),
`im.svg` (Isla de Man) y `ax.svg` (Islas Åland) no son todos estados soberanos reconocidos por
la ONU. Se incluyen porque aparecen en el registro público ISO 3166-1 o son territorios con
identidad propia usada en listas litúrgicas. Si el proyecto prefiere una lista estrictamente
de estados soberanos, basta con borrar el SVG: el helper degrada a la insignia de código.
