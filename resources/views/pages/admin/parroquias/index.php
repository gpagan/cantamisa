<?php
/**
 * Listado de parroquias del panel.
 *
 * Misma lengua gráfica del Blog, las categorías, los documentos y los países:
 * hero marino/dorado con cifras reales, tarjeta de búsqueda/filtros y tarjetas
 * de contenido. Cada tarjeta usa la portada real de la parroquia, si la tiene,
 * y muestra de un vistazo sus horarios, fotos y ubicación.
 *
 * @var array<int, array<string, mixed>> $parroquias
 * @var ?string $busqueda
 * @var ?string $estado
 * @var int $totalGeneral
 * @var array{totalParroquias: int, publicadas: int, borradores: int} $resumen
 */
$etiquetasEstado = ['borrador' => 'Borrador', 'publicado' => 'Publicada'];
$hayFiltros = $busqueda !== null || $estado !== null;

// route() no añade los parámetros sobrantes como query string, así que los
// enlaces de filtro se construyen aquí expresamente.
$urlFiltro = static function (?string $q, ?string $clave): string {
    $parametros = [];

    if ($q !== null) {
        $parametros['q'] = $q;
    }

    if ($clave !== null) {
        $parametros['estado'] = $clave;
    }

    $url = route('admin.parroquias.index');

    return $parametros === [] ? $url : $url . '?' . http_build_query($parametros);
};

$cifras = [
    [
        'estado' => null,
        'etiqueta' => 'Parroquias',
        'icono' => 'iglesia',
        'iconoClases' => 'bg-white/10 text-oro-300',
        'total' => $resumen['totalParroquias'],
    ],
    [
        'estado' => 'publicado',
        'etiqueta' => 'Publicadas',
        'icono' => 'insignia-verificado',
        'iconoClases' => 'bg-lit-verde/20 text-[#8FD08F]',
        'total' => $resumen['publicadas'],
    ],
    [
        'estado' => 'borrador',
        'etiqueta' => 'Borradores',
        'icono' => 'pluma',
        'iconoClases' => 'bg-white/10 text-marfil/70',
        'total' => $resumen['borradores'],
    ],
];
?>

<div class="mx-auto max-w-6xl">

    <!-- Cabecera: hero marino/dorado, en versión de trabajo -->
    <section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-oro-300">
                    <?= icon('iglesia', 'size-3.5') ?>
                    Comunidad · Parroquias
                </span>
                <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight md:text-4xl">Parroquias</h1>
                <p class="mt-2 text-sm leading-relaxed text-marfil/70 md:text-base">
                    Cada parroquia publicada tiene su propia página en la raíz del sitio. Aquí se editan
                    sus datos, horarios y galería; solo lo publicado se ve en su URL pública.
                </p>
            </div>

            <a href="<?= e(route('admin.parroquias.crear')) ?>"
               class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-oro-500 px-5 py-2.5 text-sm font-bold text-marino-950 shadow-lg shadow-marino-950/30 transition-colors hover:bg-oro-400 focus-visible:ring-2 focus-visible:ring-oro-200 focus-visible:outline-none sm:w-auto">
                <span aria-hidden="true" class="text-base leading-none">+</span>
                Nueva parroquia
            </a>
        </div>

        <!-- Cifras por estado: también son accesos directos al filtro -->
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            <?php foreach ($cifras as $cifra): $activa = $estado === $cifra['estado']; ?>
                <a href="<?= e($urlFiltro($busqueda, $cifra['estado'])) ?>"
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

    <!-- Buscador + filtro por estado -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
        <form action="<?= e(route('admin.parroquias.index')) ?>" method="get" class="flex flex-wrap items-center gap-3 px-5 py-4" role="search">
            <label class="relative min-w-52 flex-1">
                <span class="sr-only">Buscar parroquia</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre o diócesis…"
                       class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
            </label>

            <label class="sr-only" for="estado">Filtrar por estado</label>
            <select id="estado" name="estado"
                    class="rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                <option value="">Todos los estados</option>
                <?php foreach ($etiquetasEstado as $valor => $etiqueta): ?>
                    <option value="<?= e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>>
                        <?= e($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit"
                    class="rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon transition-colors hover:bg-carbon/5 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                Filtrar
            </button>
        </form>
    </div>

    <!-- Resultados -->
    <div class="mt-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-sm text-piedra-500 dark:text-marfil/50">
                <span class="font-semibold text-carbon dark:text-marfil"><?= count($parroquias) ?></span>
                de <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'parroquia' : 'parroquias' ?>
                <?php if ($estado !== null): ?>
                    · <span class="font-semibold text-carbon dark:text-marfil"><?= e($etiquetasEstado[$estado] ?? ucfirst($estado)) ?></span>
                <?php endif; ?>
                <?php if ($busqueda !== null): ?>
                    · resultados para «<span class="font-semibold text-carbon dark:text-marfil"><?= e($busqueda) ?></span>»
                <?php endif; ?>
            </p>
            <?php if ($hayFiltros): ?>
                <a href="<?= e(route('admin.parroquias.index')) ?>"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                    <?= icon('x', 'size-3.5') ?>
                    Quitar filtros
                </a>
            <?php endif; ?>
        </div>

        <?php if ($parroquias === []): ?>
            <div class="rounded-3xl border border-dashed border-piedra-300 bg-white px-6 py-14 text-center dark:border-white/15 dark:bg-white/[0.03]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                    <?= icon('iglesia', 'size-6') ?>
                </span>
                <h2 class="mt-4 font-display text-lg font-bold text-marino-700 dark:text-marfil">
                    <?= $hayFiltros ? 'Ninguna parroquia coincide con el filtro' : 'Todavía no hay parroquias creadas' ?>
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $hayFiltros
                        ? 'Prueba con otro nombre, otra diócesis o quita los filtros para verlas todas.'
                        : 'Crea la primera para darle a su comunidad una página con horarios, sacramentos y contacto.' ?>
                </p>
                <div class="mt-5">
                    <?php if ($hayFiltros): ?>
                        <a href="<?= e(route('admin.parroquias.index')) ?>"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                            Quitar filtros
                        </a>
                    <?php else: ?>
                        <a href="<?= e(route('admin.parroquias.crear')) ?>"
                           class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
                            <span aria-hidden="true" class="text-base leading-none">+</span>
                            Crear la primera parroquia
                        </a>
                        <p class="mt-5 text-xs italic text-piedra-500 dark:text-marfil/50">
                            «Donde dos o tres están reunidos en mi nombre, allí estoy yo en medio de ellos.»
                            — Mateo 18, 20
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($parroquias as $parroquia): ?>
                    <?php
                    $estadoParroquia = (string) $parroquia['estado'];
                    $esPublicada = $estadoParroquia === 'publicado';
                    $portada = $parroquia['portada'] !== null && $parroquia['portada'] !== '' ? (string) $parroquia['portada'] : null;
                    $diocesis = $parroquia['diocesis'] !== null && $parroquia['diocesis'] !== '' ? (string) $parroquia['diocesis'] : null;
                    $direccion = $parroquia['direccion'] !== null && $parroquia['direccion'] !== '' ? (string) $parroquia['direccion'] : null;
                    $paisNombre = $parroquia['pais_nombre'] !== null && $parroquia['pais_nombre'] !== '' ? (string) $parroquia['pais_nombre'] : null;
                    $paisIso2 = $parroquia['pais_iso2'] !== null ? (string) $parroquia['pais_iso2'] : null;
                    $totalHorarios = (int) ($parroquia['total_horarios'] ?? 0);
                    $totalImagenes = (int) ($parroquia['total_imagenes'] ?? 0);
                    $actualizada = fechaEnEspanol(substr((string) ($parroquia['updated_at'] ?? $parroquia['created_at'] ?? ''), 0, 10), false);
                    $mensajeConfirmacion = $esPublicada
                        ? '¿Eliminar «' . $parroquia['nombre'] . '»? Su página pública dejará de estar disponible.'
                        : '¿Eliminar «' . $parroquia['nombre'] . '»?';
                    ?>
                    <li class="h-full">
                        <article class="group flex h-full flex-col overflow-hidden rounded-3xl border border-piedra-200/90 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-oro-400/80 hover:shadow-xl motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                            <!-- Portada real de la parroquia, con su estado encima -->
                            <a href="<?= e(route('admin.parroquias.editar', ['id' => $parroquia['id']])) ?>"
                               class="relative block aspect-[16/9] w-full shrink-0 overflow-hidden bg-gradient-to-br from-marino-100 to-marino-50 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:from-white/[0.06] dark:to-white/[0.02]">
                                <?php if ($portada !== null): ?>
                                    <img src="<?= e(route('media.mostrar', ['ulid' => $portada])) ?>" alt=""
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                         loading="lazy" width="800" height="450">
                                <?php else: ?>
                                    <span class="flex h-full w-full items-center justify-center text-marino-300 dark:text-white/20">
                                        <?= icon('iglesia', 'size-12') ?>
                                    </span>
                                <?php endif; ?>

                                <span class="absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider shadow-xs backdrop-blur <?= $esPublicada
                                    ? 'text-lit-verde dark:bg-marino-950/85 dark:text-[#8FD08F]'
                                    : 'text-piedra-500 dark:bg-marino-950/85 dark:text-marfil/70' ?>">
                                    <span class="size-1.5 rounded-full <?= $esPublicada ? 'bg-lit-verde dark:bg-[#8FD08F]' : 'bg-piedra-400 dark:bg-marfil/40' ?>" aria-hidden="true"></span>
                                    <?= e($etiquetasEstado[$estadoParroquia] ?? ucfirst($estadoParroquia)) ?>
                                </span>

                                <span class="absolute bottom-3 left-3 max-w-[calc(100%-1.5rem)] truncate rounded-full bg-marino-950/70 px-2.5 py-1 font-acorde text-[11px] text-white/90 backdrop-blur">
                                    /<?= e((string) $parroquia['slug']) ?>
                                </span>
                            </a>

                            <div class="flex flex-1 flex-col p-5">
                                <h2 class="font-display text-base font-bold leading-snug text-carbon dark:text-marfil">
                                    <a href="<?= e(route('admin.parroquias.editar', ['id' => $parroquia['id']])) ?>"
                                       class="transition-colors hover:text-marino-600 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:hover:text-oro-300">
                                        <?= e($parroquia['nombre']) ?>
                                    </a>
                                </h2>

                                <p class="mt-1.5 flex items-center gap-1.5 text-xs <?= $diocesis !== null ? 'text-carbon/70 dark:text-marfil/70' : 'text-piedra-400 dark:text-marfil/40' ?>">
                                    <?= icon('iglesia', 'size-3.5 shrink-0') ?>
                                    <?= $diocesis !== null ? 'Diócesis de ' . e($diocesis) : 'Sin diócesis' ?>
                                </p>

                                <?php if ($paisNombre !== null || $direccion !== null): ?>
                                    <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-piedra-500 dark:text-marfil/50">
                                        <?php if ($paisNombre !== null): ?>
                                            <?= pais_con_bandera($paisNombre, $paisIso2, 'h-3 w-4') ?>
                                        <?php endif; ?>
                                        <?php if ($direccion !== null): ?>
                                            <?php if ($paisNombre !== null): ?><span aria-hidden="true">·</span><?php endif; ?>
                                            <span class="min-w-0 truncate"><?= e($direccion) ?></span>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>

                                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-piedra-500 dark:text-marfil/50">
                                    <span class="inline-flex items-center gap-1.5 <?= $totalHorarios === 0 ? 'text-piedra-400 dark:text-marfil/40' : '' ?>"
                                          title="Horarios de misa publicados">
                                        <?= icon('calendario', 'size-3.5 shrink-0') ?>
                                        <?= $totalHorarios === 0 ? 'Sin horarios' : $totalHorarios . ' ' . ($totalHorarios === 1 ? 'horario' : 'horarios') ?>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 <?= $totalImagenes === 0 ? 'text-piedra-400 dark:text-marfil/40' : '' ?>"
                                          title="Fotos de la galería">
                                        <?= icon('camara', 'size-3.5 shrink-0') ?>
                                        <?= $totalImagenes === 0 ? 'Sin fotos' : $totalImagenes . ' ' . ($totalImagenes === 1 ? 'foto' : 'fotos') ?>
                                    </span>
                                    <?php if ($actualizada !== ''): ?>
                                        <span class="inline-flex items-center gap-1.5" title="Última actualización">
                                            <?= icon('pluma', 'size-3.5 shrink-0') ?>
                                            Actualizada el <?= e($actualizada) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Acciones: las mismas píldoras que en el resto del panel -->
                            <div class="flex flex-wrap items-center gap-2 border-t border-piedra-100 px-5 py-3 dark:border-white/10">
                                <?php if ($esPublicada): ?>
                                    <a href="<?= e(route('parroquias.show', ['slug' => $parroquia['slug']])) ?>" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-xs font-semibold text-carbon/80 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                                        <?= icon('enlace', 'size-3.5') ?>
                                        Ver
                                    </a>
                                <?php endif; ?>

                                <a href="<?= e(route('admin.parroquias.editar', ['id' => $parroquia['id']])) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-marino-700">
                                    <?= icon('pluma', 'size-3.5') ?>
                                    Editar
                                </a>

                                <form action="<?= e(route('admin.parroquias.eliminar', ['id' => $parroquia['id']])) ?>" method="post"
                                      class="ml-auto"
                                      onsubmit="return confirm('<?= e(addslashes($mensajeConfirmacion)) ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" aria-label="Eliminar <?= e((string) $parroquia['nombre']) ?>"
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
