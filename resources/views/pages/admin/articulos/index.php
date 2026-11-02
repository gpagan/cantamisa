<?php
/**
 * Listado de artículos del panel («Escuela de música litúrgica»).
 *
 * Misma lengua gráfica que el resto del panel y que /blog: hero marino con
 * acento dorado, cifras por estado que funcionan como filtro, tarjeta de
 * búsqueda y tarjetas de contenido con la portada 16/9 que ve el lector.
 *
 * @var array<int, array<string, mixed>> $articulos
 * @var ?string $busqueda
 * @var ?string $estado
 * @var array<int, string> $estados
 * @var int $totalGeneral
 * @var array<string, int> $totalPorEstado
 */
$etiquetasEstado = ['borrador' => 'Borrador', 'publicado' => 'Publicado'];
$coloresEstado = [
    'publicado' => 'bg-lit-verde/15 text-lit-verde dark:bg-lit-verde/20 dark:text-[#8FD08F]',
    'borrador' => 'bg-piedra-200 text-carbon/70 dark:bg-white/10 dark:text-marfil/70',
];
$hayFiltros = $busqueda !== null || $estado !== null;

/**
 * route() solo sustituye los marcadores de la ruta, así que la consulta de
 * los filtros se añade aquí (la base siempre sale de route(), §3.3).
 */
$urlFiltro = static function (?string $q, ?string $estado) use ($busqueda): string {
    $parametros = array_filter(
        ['q' => $q ?? $busqueda, 'estado' => $estado],
        static fn (?string $valor): bool => $valor !== null && $valor !== ''
    );

    return route('admin.articulos.index') . ($parametros !== [] ? '?' . http_build_query($parametros) : '');
};

// Cifras de cabecera: cada una lleva al listado filtrado por ese estado.
$cifras = [
    [
        'estado' => null,
        'etiqueta' => 'Todos los artículos',
        'icono' => 'documento',
        'iconoClases' => 'bg-white/10 text-oro-300',
        'total' => $totalGeneral,
    ],
    [
        'estado' => 'publicado',
        'etiqueta' => 'Publicados',
        'icono' => 'globo',
        'iconoClases' => 'bg-lit-verde/20 text-[#8FD08F]',
        'total' => $totalPorEstado['publicado'] ?? 0,
    ],
    [
        'estado' => 'borrador',
        'etiqueta' => 'Borradores',
        'icono' => 'pluma',
        'iconoClases' => 'bg-white/10 text-marfil/70',
        'total' => $totalPorEstado['borrador'] ?? 0,
    ],
];
?>

<div class="mx-auto max-w-6xl">

    <!-- Cabecera: el mismo hero marino/dorado del blog público, en versión de trabajo -->
    <section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-oro-300">
                    <?= icon('pluma', 'size-3.5') ?>
                    Escuela de música litúrgica
                </span>
                <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight md:text-4xl">Blog</h1>
                <p class="mt-2 text-sm leading-relaxed text-marfil/70 md:text-base">
                    Artículos y tutoriales para formar a quienes ponen su música al servicio del altar.
                    Solo lo publicado se ve en <span class="font-semibold text-marfil/90">/blog</span> y en el inicio.
                </p>
            </div>

            <a href="<?= e(route('admin.articulos.crear')) ?>"
               class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-oro-500 px-5 py-2.5 text-sm font-bold text-marino-950 shadow-lg shadow-marino-950/30 transition-colors hover:bg-oro-400 focus-visible:ring-2 focus-visible:ring-oro-200 focus-visible:outline-none sm:w-auto">
                <span aria-hidden="true" class="text-base leading-none">+</span>
                Nuevo artículo
            </a>
        </div>

        <!-- Cifras por estado: también son accesos directos al filtro -->
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            <?php foreach ($cifras as $cifra): $activa = $estado === $cifra['estado']; ?>
                <a href="<?= e($urlFiltro(null, $cifra['estado'])) ?>"
                   <?php if ($activa): ?>aria-current="true"<?php endif; ?>
                   class="flex items-center gap-3 rounded-2xl border px-4 py-3.5 transition-colors <?= $activa
                       ? 'border-oro-400/70 bg-white/10 ring-1 ring-inset ring-oro-400/30'
                       : 'border-white/10 bg-white/5 hover:border-oro-400/40 hover:bg-white/10' ?>">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl <?= e($cifra['iconoClases']) ?>">
                        <?= icon($cifra['icono'], 'size-[18px]') ?>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-display text-2xl font-bold leading-none"><?= e((string) $cifra['total']) ?></span>
                        <span class="mt-1 block truncate text-xs font-semibold text-marfil/70"><?= e($cifra['etiqueta']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Filtros: búsqueda por título o categoría y estado -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
        <form action="<?= e(route('admin.articulos.index')) ?>" method="get" class="flex flex-wrap items-end gap-3 px-5 py-4" role="search">
            <label class="relative min-w-52 flex-1">
                <span class="sr-only">Buscar artículo</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por título o categoría…"
                       class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
            </label>

            <label>
                <span class="sr-only">Filtrar por estado</span>
                <select name="estado"
                        class="rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    <option value="">Todos los estados</option>
                    <?php foreach ($estados as $valor): ?>
                        <option value="<?= e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>>
                            <?= e($etiquetasEstado[$valor] ?? ucfirst($valor)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <button type="submit"
                    class="rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                Filtrar
            </button>
        </form>
    </div>

    <!-- Resultados -->
    <div class="mt-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-sm text-piedra-500 dark:text-marfil/50">
                <span class="font-semibold text-carbon dark:text-marfil"><?= count($articulos) ?></span>
                de <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'artículo' : 'artículos' ?>
            </p>
            <?php if ($hayFiltros): ?>
                <a href="<?= e(route('admin.articulos.index')) ?>"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                    <?= icon('x', 'size-3.5') ?>
                    Quitar filtros
                </a>
            <?php endif; ?>
        </div>

        <?php if ($articulos === []): ?>
            <div class="rounded-3xl border border-dashed border-piedra-300 bg-white px-6 py-14 text-center dark:border-white/15 dark:bg-white/[0.03]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                    <?= icon('pluma', 'size-6') ?>
                </span>
                <h2 class="mt-4 font-display text-lg font-bold text-marino-700 dark:text-marfil">
                    <?= $hayFiltros ? 'Ningún artículo coincide con ese filtro' : 'El blog todavía no tiene artículos' ?>
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $hayFiltros
                        ? 'Prueba con otro título, otra categoría o quita los filtros para ver todo lo escrito.'
                        : 'Empieza por el primero: una idea de formación musical o litúrgica que sirva a otros músicos.' ?>
                </p>
                <div class="mt-5">
                    <?php if ($hayFiltros): ?>
                        <a href="<?= e(route('admin.articulos.index')) ?>"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                            Quitar filtros
                        </a>
                    <?php else: ?>
                        <a href="<?= e(route('admin.articulos.crear')) ?>"
                           class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
                            <span aria-hidden="true" class="text-base leading-none">+</span>
                            Escribir el primer artículo
                        </a>
                        <p class="mt-5 text-xs italic text-piedra-500 dark:text-marfil/50">
                            «La palabra de Cristo habite en ustedes con toda su riqueza.» — Colosenses 3, 16
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($articulos as $articulo): ?>
                    <?php
                    $estadoArticulo = (string) $articulo['estado'];
                    $categoria = $articulo['categoria'] !== null && $articulo['categoria'] !== '' ? (string) $articulo['categoria'] : null;
                    $portada = $articulo['portada'] !== null && $articulo['portada'] !== '' ? (string) $articulo['portada'] : null;
                    $marcaTiempo = $estadoArticulo === 'publicado' && !empty($articulo['publicado_at'])
                        ? (string) $articulo['publicado_at']
                        : (string) ($articulo['updated_at'] ?? $articulo['created_at'] ?? '');
                    $fecha = $marcaTiempo !== ''
                        ? ($estadoArticulo === 'publicado' ? 'Publicado el ' : 'Actualizado el ') . fechaEnEspanol(substr($marcaTiempo, 0, 10), false)
                        : null;
                    $resumen = $articulo['resumen'] !== null && $articulo['resumen'] !== '' ? (string) $articulo['resumen'] : null;
                    ?>
                    <li class="h-full">
                        <article class="group flex h-full flex-col overflow-hidden rounded-3xl border border-piedra-200/90 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-oro-400/80 hover:shadow-xl motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                            <!-- Portada: misma proporción y tratamiento que en /blog -->
                            <a href="<?= e(route('admin.articulos.editar', ['id' => $articulo['id']])) ?>"
                               class="relative block aspect-[16/9] w-full shrink-0 overflow-hidden bg-gradient-to-br from-marino-100 to-marino-50 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:from-white/[0.06] dark:to-white/[0.02]">
                                <?php if ($portada !== null): ?>
                                    <img src="<?= e(route('media.mostrar', ['ulid' => $portada])) ?>" alt=""
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                         loading="lazy" width="800" height="450">
                                <?php else: ?>
                                    <span class="flex h-full w-full items-center justify-center text-marino-300 dark:text-white/20">
                                        <?= icon('libro', 'size-12') ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($categoria !== null): ?>
                                    <span class="absolute left-3 top-3 max-w-[calc(100%-1.5rem)] truncate rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-marino-700 shadow-xs backdrop-blur dark:bg-marino-950/85 dark:text-oro-300">
                                        <?= e($categoria) ?>
                                    </span>
                                <?php endif; ?>
                            </a>

                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold <?= e($coloresEstado[$estadoArticulo] ?? $coloresEstado['borrador']) ?>">
                                        <?= e($etiquetasEstado[$estadoArticulo] ?? ucfirst($estadoArticulo)) ?>
                                    </span>
                                    <?php if ($fecha !== null): ?>
                                        <span class="inline-flex items-center gap-1.5 text-xs text-piedra-500 dark:text-marfil/50">
                                            <?= icon('calendario', 'size-3.5') ?>
                                            <?= e($fecha) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="mt-2.5 font-display text-base font-bold leading-snug text-carbon dark:text-marfil">
                                    <a href="<?= e(route('admin.articulos.editar', ['id' => $articulo['id']])) ?>"
                                       class="transition-colors hover:text-marino-600 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:hover:text-oro-300">
                                        <?= e($articulo['titulo']) ?>
                                    </a>
                                </h2>

                                <?php if ($resumen !== null): ?>
                                    <p class="mt-2 line-clamp-3 text-sm text-carbon/70 dark:text-marfil/70"><?= e($resumen) ?></p>
                                <?php endif; ?>
                            </div>

                            <!-- Acciones: las mismas píldoras que en el resto del panel -->
                            <div class="flex flex-wrap items-center gap-2 border-t border-piedra-100 px-5 py-3 dark:border-white/10">
                                <?php if ($estadoArticulo === 'publicado' && $articulo['slug'] !== null): ?>
                                    <a href="<?= e(route('blog.show', ['slug' => $articulo['slug']])) ?>" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-xs font-semibold text-carbon/80 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                                        <?= icon('enlace', 'size-3.5') ?>
                                        Ver
                                    </a>
                                <?php endif; ?>

                                <a href="<?= e(route('admin.articulos.editar', ['id' => $articulo['id']])) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-marino-700">
                                    <?= icon('pluma', 'size-3.5') ?>
                                    Editar
                                </a>

                                <form action="<?= e(route('admin.articulos.eliminar', ['id' => $articulo['id']])) ?>" method="post"
                                      class="ml-auto"
                                      onsubmit="return confirm('¿Eliminar «<?= e(addslashes((string) $articulo['titulo'])) ?>»?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" aria-label="Eliminar <?= e((string) $articulo['titulo']) ?>"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-lit-rojo/40 px-3.5 py-2 text-xs font-semibold text-lit-rojo transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94]">
                                        <?= icon('x', 'size-3.5') ?>
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
