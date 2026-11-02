<?php
/**
 * Listado de cantos del panel: cabecera con acción principal, tarjeta de
 * filtros (búsqueda + estado + chips con recuentos) y los cantos en una
 * lista dividida, con la misma lengua gráfica que el formulario
 * (tarjetas rounded-2xl, chip de icono marino/oro, píldoras de acción).
 *
 * @var array<int, array<string, mixed>> $cantos
 * @var ?string $busqueda
 * @var ?string $estado
 * @var array<int, string> $estados
 * @var int $totalGeneral
 * @var array<string, int> $totalPorEstado
 */
$etiquetasEstado = [
    'borrador' => 'Borrador',
    'en_revision' => 'En revisión',
    'publicado' => 'Publicado',
    'archivado' => 'Archivado',
];
// Los mismos colores de distintivo que en el formulario y en la ficha pública.
$coloresEstado = [
    'publicado' => 'bg-lit-verde/15 text-lit-verde dark:bg-lit-verde/20 dark:text-[#8FD08F]',
    'borrador' => 'bg-piedra-200 text-carbon/70 dark:bg-white/10 dark:text-marfil/70',
    'en_revision' => 'bg-oro-100 text-oro-700 dark:bg-oro-500/20 dark:text-oro-300',
    'archivado' => 'bg-lit-rojo/10 text-lit-rojo dark:bg-lit-rojo/20 dark:text-[#F09A94]',
];
$hayFiltros = $busqueda !== null || $estado !== null;

/**
 * route() solo sustituye placeholders de la ruta, así que la consulta de los
 * filtros se añade aquí a la URL con nombre (la base siempre sale de route(),
 * nunca se escribe a mano — §3.3).
 */
$urlFiltro = static function (?string $q, ?string $estado) use ($busqueda): string {
    $parametros = array_filter(
        ['q' => $q ?? $busqueda, 'estado' => $estado],
        static fn (?string $v): bool => $v !== null && $v !== ''
    );

    return route('admin.cantos.index') . ($parametros !== [] ? '?' . http_build_query($parametros) : '');
};
?>

<div class="mx-auto max-w-6xl">
    <!-- Cabecera de página -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Cantos</h1>
            <p class="mt-1.5 max-w-2xl text-sm text-carbon/70 dark:text-marfil/70">
                Catálogo del cantoral. Cada canto guarda su letra en ChordPro, con los acordes entre corchetes para poder transponerlos.
            </p>
        </div>
        <a href="<?= e(route('admin.cantos.crear')) ?>"
           class="inline-flex shrink-0 items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
            <span aria-hidden="true" class="text-base leading-none">+</span>
            Nuevo canto
        </a>
    </div>

    <!-- Filtros: búsqueda, estado y accesos rápidos por estado con recuentos -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
        <form action="<?= e(route('admin.cantos.index')) ?>" method="get" class="flex flex-wrap items-end gap-3 px-5 py-4" role="search">
            <label class="relative min-w-52 flex-1">
                <span class="sr-only">Buscar canto</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por título…"
                       class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
            </label>

            <label>
                <span class="sr-only">Filtrar por estado</span>
                <select name="estado"
                        class="rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    <option value="">Todos los estados</option>
                    <?php foreach ($estados as $valor): ?>
                        <option value="<?= e($valor) ?>" <?= $estado === $valor ? 'selected' : '' ?>>
                            <?= e($etiquetasEstado[$valor] ?? $valor) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <button type="submit"
                    class="rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                Filtrar
            </button>
        </form>

        <div class="flex flex-wrap items-center gap-2 border-t border-piedra-200/70 px-5 py-3.5 text-xs dark:border-white/10">
            <a href="<?= e($urlFiltro(null, null)) ?>"
               class="rounded-full border px-3 py-1.5 font-semibold transition-colors <?= $estado === null
                   ? 'border-marino-600 bg-marino-50 text-marino-700 dark:border-oro-300/50 dark:bg-oro-500/15 dark:text-oro-300'
                   : 'border-piedra-200 text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10' ?>">
                Todos · <?= $totalGeneral ?>
            </a>
            <?php foreach ($totalPorEstado as $valor => $total): ?>
                <?php if ($total === 0) { continue; } ?>
                <a href="<?= e($urlFiltro(null, (string) $valor)) ?>"
                   class="rounded-full border px-3 py-1.5 font-semibold transition-colors <?= $estado === (string) $valor
                       ? 'border-marino-600 bg-marino-50 text-marino-700 dark:border-oro-300/50 dark:bg-oro-500/15 dark:text-oro-300'
                       : 'border-piedra-200 text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10' ?>">
                    <?= e($etiquetasEstado[$valor] ?? $valor) ?> · <?= $total ?>
                </a>
            <?php endforeach; ?>

            <?php if ($hayFiltros): ?>
                <a href="<?= e(route('admin.cantos.index')) ?>"
                   class="ml-auto font-semibold text-marino-600 hover:underline dark:text-oro-300">Quitar filtros</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Resultados -->
    <div class="mt-6">
        <p class="mb-3 px-1 text-sm text-piedra-500 dark:text-marfil/50">
            <span class="font-semibold text-carbon dark:text-marfil"><?= count($cantos) ?></span> de <?= $totalGeneral ?> cantos
        </p>

        <?php if ($cantos === []): ?>
            <div class="rounded-2xl border border-dashed border-piedra-300 bg-white px-6 py-14 text-center dark:border-white/15 dark:bg-white/[0.03]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                    <?= icon('nota-musical', 'size-6') ?>
                </span>
                <h2 class="mt-4 font-display text-lg font-bold text-marino-700 dark:text-marfil">
                    <?= $hayFiltros ? 'Ningún canto coincide con ese filtro' : 'Todavía no hay cantos en el catálogo' ?>
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $hayFiltros
                        ? 'Prueba con otro título o quita los filtros para ver el catálogo completo.'
                        : 'Empieza por el primero: letra con acordes en ChordPro, autores y su lugar en la liturgia.' ?>
                </p>
                <div class="mt-5">
                    <?php if ($hayFiltros): ?>
                        <a href="<?= e(route('admin.cantos.index')) ?>"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                            Quitar filtros
                        </a>
                    <?php else: ?>
                        <a href="<?= e(route('admin.cantos.crear')) ?>"
                           class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
                            <span aria-hidden="true" class="text-base leading-none">+</span>
                            Crear el primer canto
                        </a>
                        <p class="mt-5 text-xs italic text-piedra-500 dark:text-marfil/50">
                            «Cantad al Señor un cántico nuevo, cantad al Señor, toda la tierra.» — Salmo 96, 1
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-piedra-200 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:divide-white/10 dark:border-white/10 dark:bg-white/[0.03]">
                <?php foreach ($cantos as $canto): ?>
                    <?php
                    $estadoCanto = (string) $canto['estado'];
                    $tono = $canto['tono'] !== null && $canto['tono'] !== '' ? (string) $canto['tono'] : null;
                    $autores = $canto['autores'] !== null && $canto['autores'] !== '' ? (string) $canto['autores'] : null;
                    $momentos = $canto['momentos'] !== null && $canto['momentos'] !== '' ? (string) $canto['momentos'] : null;
                    $vistas = (int) ($canto['total_vistas'] ?? 0);
                    ?>
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-3 px-4 py-4 transition-colors hover:bg-piedra-50/60 dark:hover:bg-white/5 md:px-5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                            <?= icon('nota-musical', 'size-4.5') ?>
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="<?= e(route('admin.cantos.editar', ['id' => $canto['id']])) ?>"
                                   class="font-display text-base font-bold text-marino-700 hover:underline dark:text-oro-300">
                                    <?= e($canto['titulo']) ?>
                                </a>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold <?= e($coloresEstado[$estadoCanto] ?? $coloresEstado['borrador']) ?>">
                                    <?= e($etiquetasEstado[$estadoCanto] ?? $estadoCanto) ?>
                                </span>
                                <?php if ($tono !== null): ?>
                                    <span class="rounded-full bg-marino-50 px-2.5 py-0.5 font-acorde text-xs font-bold text-marino-600 dark:bg-white/10 dark:text-marfil">
                                        <?= e($tono) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-piedra-500 dark:text-marfil/50">
                                <span class="inline-flex items-center gap-1.5">
                                    <?= icon('perfil', 'size-3.5 shrink-0') ?>
                                    <?= $autores !== null ? e($autores) : 'Sin autor asignado' ?>
                                </span>
                                <?php if ($momentos !== null): ?>
                                    <span class="inline-flex items-center gap-1.5">
                                        <?= icon('cruz', 'size-3.5 shrink-0') ?>
                                        <?= e($momentos) ?>
                                    </span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="hidden w-40 shrink-0 flex-col items-end gap-0.5 text-xs text-piedra-500 lg:flex dark:text-marfil/50">
                            <?php if (!empty($canto['updated_at'])): ?>
                                <span>Editado el <?= e(fechaEnEspanol((string) $canto['updated_at'], false)) ?></span>
                            <?php endif; ?>
                            <span><?= $vistas === 1 ? '1 visita' : $vistas . ' visitas' ?></span>
                        </div>

                        <div class="flex w-full shrink-0 items-center justify-end gap-2 sm:ml-auto sm:w-auto">
                            <?php if ($estadoCanto === 'publicado' && $canto['slug'] !== null): ?>
                                <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-xs font-semibold text-carbon/80 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                                    <?= icon('enlace', 'size-3.5') ?>
                                    Ver
                                </a>
                            <?php endif; ?>
                            <a href="<?= e(route('admin.cantos.editar', ['id' => $canto['id']])) ?>"
                               class="inline-flex items-center rounded-full bg-marino-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-marino-700">
                                Editar
                            </a>
                            <form action="<?= e(route('admin.cantos.eliminar', ['id' => $canto['id']])) ?>" method="post"
                                  onsubmit="return confirm('¿Eliminar el canto «<?= e(addslashes((string) $canto['titulo'])) ?>»?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" aria-label="Eliminar <?= e((string) $canto['titulo']) ?>"
                                        class="inline-flex items-center gap-1.5 rounded-full border border-lit-rojo/40 px-3.5 py-2 text-xs font-semibold text-lit-rojo transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94]">
                                    <?= icon('x', 'size-3.5') ?>
                                    Eliminar
                                </button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
