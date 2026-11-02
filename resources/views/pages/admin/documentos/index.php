<?php
/**
 * Listado de documentos de la Iglesia.
 *
 * Misma lengua gráfica del Blog y de las categorías: hero marino/dorado,
 * cifras del repositorio, buscador y tarjetas con el tipo de archivo como
 * sello visual. El peso y la fecha salen del archivo real, no se escriben a
 * mano.
 *
 * @var array<int, array<string, mixed>> $documentos
 * @var ?string $busqueda
 * @var int $totalGeneral
 * @var array{totalDocumentos: int, tipos: int, pesoTotal: int} $resumen
 */
$cifras = [
    ['etiqueta' => 'Documentos', 'icono' => 'documento', 'valor' => (string) $resumen['totalDocumentos']],
    ['etiqueta' => 'Tipos de archivo', 'icono' => 'carpeta', 'valor' => (string) $resumen['tipos']],
    ['etiqueta' => 'Peso total', 'icono' => 'descargar', 'valor' => pesoEnTexto($resumen['pesoTotal'])],
];
?>

<div class="mx-auto max-w-6xl">

    <!-- Cabecera: hero marino/dorado con la voz del magisterio -->
    <section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-oro-300">
                    <?= icon('llaves', 'size-3.5') ?>
                    Contenido · Magisterio
                </span>
                <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight md:text-4xl">Documentos de la Iglesia</h1>
                <p class="mt-2 text-sm leading-relaxed text-marfil/70 md:text-base">
                    PDF, Word, Excel y PowerPoint que sostienen nuestra manera de cantar.
                    Se publican en <span class="font-semibold text-marfil/90">/documentos</span> y en la sección del inicio.
                </p>
            </div>

            <a href="<?= e(route('admin.documentos.crear')) ?>"
               class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-oro-500 px-5 py-2.5 text-sm font-bold text-marino-950 shadow-lg shadow-marino-950/30 transition-colors hover:bg-oro-400 focus-visible:ring-2 focus-visible:ring-oro-200 focus-visible:outline-none sm:w-auto">
                <span aria-hidden="true" class="text-base leading-none">+</span>
                Nuevo documento
            </a>
        </div>

        <!-- Cifras del repositorio -->
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            <?php foreach ($cifras as $cifra): ?>
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-oro-300">
                        <?= icon($cifra['icono'], 'size-[18px]') ?>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-display text-2xl font-bold leading-none"><?= e($cifra['valor']) ?></span>
                        <span class="mt-1 block truncate text-xs font-semibold text-marfil/70"><?= e($cifra['etiqueta']) ?></span>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Buscador -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
        <form action="<?= e(route('admin.documentos.index')) ?>" method="get" class="flex flex-wrap items-center gap-3 px-5 py-4" role="search">
            <label class="relative min-w-52 flex-1">
                <span class="sr-only">Buscar documento</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por título…"
                       class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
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
                <span class="font-semibold text-carbon dark:text-marfil"><?= count($documentos) ?></span>
                de <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'documento' : 'documentos' ?>
                <?php if ($busqueda !== null): ?>
                    · resultados para «<span class="font-semibold text-carbon dark:text-marfil"><?= e($busqueda) ?></span>»
                <?php endif; ?>
            </p>
            <?php if ($busqueda !== null): ?>
                <a href="<?= e(route('admin.documentos.index')) ?>"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                    <?= icon('x', 'size-3.5') ?>
                    Quitar filtro
                </a>
            <?php endif; ?>
        </div>

        <?php if ($documentos === []): ?>
            <div class="rounded-3xl border border-dashed border-piedra-300 bg-white px-6 py-14 text-center dark:border-white/15 dark:bg-white/[0.03]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                    <?= icon('documento', 'size-6') ?>
                </span>
                <h2 class="mt-4 font-display text-lg font-bold text-marino-700 dark:text-marfil">
                    <?= $busqueda !== null ? 'Ningún documento coincide con esa búsqueda' : 'Todavía no hay documentos cargados' ?>
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $busqueda !== null
                        ? 'Prueba con otro título o quita el filtro para ver el repositorio completo.'
                        : 'Sube el primero: los documentos del Magisterio que explican por qué cantamos así en la Misa.' ?>
                </p>
                <div class="mt-5">
                    <?php if ($busqueda !== null): ?>
                        <a href="<?= e(route('admin.documentos.index')) ?>"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                            Quitar filtro
                        </a>
                    <?php else: ?>
                        <a href="<?= e(route('admin.documentos.crear')) ?>"
                           class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
                            <span aria-hidden="true" class="text-base leading-none">+</span>
                            Cargar el primer documento
                        </a>
                        <p class="mt-5 text-xs italic text-piedra-500 dark:text-marfil/50">
                            «La música sacra será tanto más santa cuanto más estrechamente esté unida a la acción litúrgica.»
                            — Sacrosanctum Concilium, 112
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <?php foreach ($documentos as $documento): ?>
                    <?php
                    $extension = strtolower((string) ($documento['extension'] ?? ''));
                    $bytes = (int) ($documento['archivo_bytes'] ?? 0);
                    $descripcion = $documento['descripcion'] !== null && $documento['descripcion'] !== ''
                        ? (string) $documento['descripcion']
                        : null;
                    $fechaCarga = fechaEnEspanol(substr((string) $documento['created_at'], 0, 10), false);

                    // Un color por familia de archivo, siempre dentro de la paleta.
                    $tipoClases = match (true) {
                        $extension === 'pdf' => 'bg-lit-rojo/10 text-lit-rojo ring-lit-rojo/15 dark:bg-lit-rojo/20 dark:text-[#F09A94] dark:ring-lit-rojo/25',
                        in_array($extension, ['doc', 'docx'], true) => 'bg-marino-600/10 text-marino-600 ring-marino-600/15 dark:bg-marino-300/15 dark:text-marino-300 dark:ring-marino-300/20',
                        in_array($extension, ['xls', 'xlsx'], true) => 'bg-lit-verde/15 text-lit-verde ring-lit-verde/20 dark:bg-lit-verde/20 dark:text-[#8FD08F] dark:ring-lit-verde/25',
                        in_array($extension, ['ppt', 'pptx'], true) => 'bg-oro-100 text-oro-700 ring-oro-300/30 dark:bg-oro-500/15 dark:text-oro-300 dark:ring-oro-400/20',
                        default => 'bg-piedra-100 text-piedra-500 ring-piedra-200 dark:bg-white/10 dark:text-marfil/60 dark:ring-white/10',
                    };
                    ?>
                    <li class="h-full">
                        <article class="group flex h-full flex-col rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-oro-400/70 hover:shadow-lg motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                            <div class="flex items-start gap-4">
                                <!-- Sello del tipo de archivo -->
                                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl ring-1 ring-inset <?= e($tipoClases) ?>"
                                      title="<?= e(etiquetaTipoDocumento($extension)) ?>">
                                    <span class="font-acorde text-[11px] font-bold uppercase leading-none"><?= e($extension !== '' ? $extension : 'DOC') ?></span>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <h2 class="font-display text-base font-bold leading-snug text-carbon dark:text-marfil">
                                        <a href="<?= e(route('admin.documentos.editar', ['id' => $documento['id']])) ?>"
                                           class="transition-colors hover:text-marino-600 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:hover:text-oro-300">
                                            <?= e($documento['titulo']) ?>
                                        </a>
                                    </h2>
                                    <p class="mt-1 line-clamp-2 text-sm text-carbon/70 dark:text-marfil/70">
                                        <?= $descripcion !== null ? e($descripcion) : 'Sin descripción.' ?>
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-piedra-500 dark:text-marfil/50">
                                <span class="inline-flex items-center gap-1.5">
                                    <?= icon('documento', 'size-3.5 shrink-0') ?>
                                    <?= e(etiquetaTipoDocumento($extension)) ?>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <?= icon('descargar', 'size-3.5 shrink-0') ?>
                                    <?= e(pesoEnTexto($bytes)) ?>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <?= icon('calendario', 'size-3.5 shrink-0') ?>
                                    Cargado el <?= e($fechaCarga) ?>
                                </span>
                            </div>

                            <!-- Acciones: mismas píldoras que en el resto del panel -->
                            <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-piedra-100 pt-4 dark:border-white/10">
                                <a href="<?= e(route('media.mostrar', ['ulid' => $documento['archivo']])) ?>" target="_blank" rel="noopener"
                                   class="mr-auto inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-xs font-semibold text-carbon/80 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                                    <?= icon('descargar', 'size-3.5') ?>
                                    Ver / descargar
                                </a>

                                <a href="<?= e(route('admin.documentos.editar', ['id' => $documento['id']])) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-marino-700">
                                    <?= icon('pluma', 'size-3.5') ?>
                                    Editar
                                </a>

                                <form action="<?= e(route('admin.documentos.eliminar', ['id' => $documento['id']])) ?>" method="post"
                                      onsubmit="return confirm('¿Eliminar «<?= e(addslashes((string) $documento['titulo'])) ?>»?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" aria-label="Eliminar <?= e((string) $documento['titulo']) ?>"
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
