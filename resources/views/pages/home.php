<?php
/**
 * @var array{nombre: string, semana: string, color: string} $tiempoActual
 * @var array{celebracion: string, fecha: string, ciclo: string, color: string, lecturas: array<int,array<string,mixed>>, misaSugerida: ?array{ulid: string, titulo: string, cantos: array<int,array{momento: ?string, titulo: string, autor: ?string}>}} $domingoQueViene
 * @var array<int, array<string, mixed>> $cantosRecientes
 * @var array<int, \CantaMisa\Models\Autor> $autoresDestacados
 * @var array<int, array<string, mixed>> $listasDestacadas
 * @var array{fecha: string, lecturas: array<int, array<string, mixed>>} $lecturasHoy
 * @var array<int, array{titulo: string, nivel: string, duracion: string}> $cursos
 * @var array<int, array{titulo: string, fecha: string, resumen: ?string, archivo: string}> $documentosIglesia
 * @var array<int, array{titulo: string, categoria: string, fecha: string, slug: string, portada: ?string}> $entradasBlog
 * @var array{total: int, porPais: array<int, array{pais: string, iso2: ?string, total: int}>, maxPorPais: int} $musicos
 */
?>

<!-- 1. HERO CELESTIAL Y SOLEMNE -->
<section class="relative isolate overflow-hidden bg-marino-900 halo-dorado">
    <!-- Imagen de fondo con doble degradado para contraste y legibilidad óptima -->
    <img src="/assets/img/fotos/hero-jovenes-guitarra.webp"
         alt="Un grupo de jóvenes católicos canta y toca la guitarra reunido en oración"
         class="absolute inset-0 -z-20 h-full w-full object-cover object-center opacity-40 mix-blend-luminosity"
         width="1600" height="1067" loading="eager">
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-marino-900 via-marino-900/90 to-marino-900/60"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-marino-900 via-transparent to-transparent"></div>

    <div class="mx-auto max-w-6xl px-4 pt-12 pb-16 md:px-6 md:pt-16 md:pb-20 lg:pt-20 lg:pb-24">
        <div class="grid items-center gap-10 lg:grid-cols-[1.15fr_0.85fr]">
            
            <!-- Columna Izquierda: Mensaje y Buscador -->
            <div class="max-w-2xl">
                <!-- Badge litúrgico dinámico -->
                <div class="animate-entrada inline-flex items-center gap-2.5 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-xs font-semibold text-white shadow-xs backdrop-blur-md">
                    <span class="relative flex size-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-lit-<?= e($tiempoActual['color']) ?> opacity-75"></span>
                        <span class="relative inline-flex size-2.5 rounded-full bg-lit-<?= e($tiempoActual['color']) ?>"></span>
                    </span>
                    <span>Estás en <span class="text-oro-300 font-bold"><?= e($tiempoActual['nombre']) ?></span> · <?= e($tiempoActual['semana']) ?></span>
                </div>

                <!-- Título principal con acento dorado sagrado -->
                <h1 class="animate-entrada mt-5 font-display text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl leading-[1.12]">
                    Que cada acorde<br>
                    <span class="bg-gradient-to-r from-oro-300 via-oro-400 to-amber-200 bg-clip-text text-transparent">sea oración.</span>
                </h1>

                <p class="animate-entrada mt-4 max-w-xl text-base text-marfil/90 sm:text-lg leading-relaxed">
                    Cantoral digital para coros, músicos y ministerios. Letras, acordes y armonías <strong>originales de sus autores</strong>, ordenadas para cada momento de la Santa Misa.
                </p>

                <!-- Buscador Hero de Alto Impacto -->
                <form action="<?= e(route('cantos.index')) ?>" method="get" class="animate-entrada mt-7" role="search">
                    <div class="relative flex items-center rounded-2xl border border-white/30 bg-white/95 p-1.5 shadow-[0_20px_50px_-15px_rgba(4,38,58,0.7)] backdrop-blur transition-all focus-within:border-oro-400 focus-within:ring-4 focus-within:ring-oro-400/25">
                        <label for="buscador-hero" class="sr-only">Buscar canto o autor</label>
                        <span class="pointer-events-none pl-3 text-oro-600 dark:text-oro-500">
                            <?= icon('buscar', 'size-5') ?>
                        </span>
                        <input id="buscador-hero" type="search" name="q" placeholder="Busca por título, autor o letra («Pescador de hombres»)..."
                               autocomplete="off"
                               class="w-full bg-transparent px-3 py-2.5 text-sm sm:text-base text-carbon placeholder:text-piedra-500 focus:outline-none">
                        <button type="submit"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-marino-700 active:scale-95">
                            <span>Buscar</span>
                            <?= icon('chevron-derecha', 'size-4') ?>
                        </button>
                    </div>
                </form>

                <!-- Momentos Litúrgicos: chips táctiles -->
                <div class="animate-entrada mt-5 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-marfil/70 mr-1">Ir a momento:</span>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Entrada"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Entrada
                    </a>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Gloria"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Gloria
                    </a>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Salmo"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Salmo
                    </a>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Ofertorio"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Ofertorio
                    </a>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Santo"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Santo
                    </a>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Comuni%C3%B3n"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Comunión
                    </a>
                    <a href="<?= e(route('cantos.index')) ?>?momento=Salida"
                       class="rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white transition-all hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300">
                        Salida
                    </a>
                </div>

                <!-- Credenciales litúrgicas -->
                <div class="animate-entrada mt-8 flex flex-wrap items-center gap-6 border-t border-white/10 pt-5 text-xs text-marfil/75">
                    <div class="flex items-center gap-2">
                        <span class="flex size-5 items-center justify-center rounded-full bg-oro-500/20 text-oro-300">
                            <?= icon('cruz', 'size-3') ?>
                        </span>
                        <span>Fiel al Magisterio e IGMR</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="flex size-5 items-center justify-center rounded-full bg-oro-500/20 text-oro-300">
                            <?= icon('insignia-verificado', 'size-3.5') ?>
                        </span>
                        <span>Acordes verificados por autores</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="flex size-5 items-center justify-center rounded-full bg-oro-500/20 text-oro-300">
                            <?= icon('nota-musical', 'size-3') ?>
                        </span>
                        <span>Sin anuncios profanos</span>
                    </div>
                </div>
            </div>

            <!-- Columna Derecha: Tarjeta Interactiva "En el Atril" (Demo viva) -->
            <div class="animate-entrada hidden md:block">
                <div class="relative rounded-3xl border border-white/20 bg-marino-950/80 p-6 shadow-2xl backdrop-blur-xl ring-1 ring-white/10">
                    <div class="absolute -top-3.5 right-6 inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-oro-600 to-oro-500 px-3.5 py-1 text-[11px] font-bold uppercase tracking-wider text-white shadow-md">
                        <?= icon('pantalla', 'size-3.5') ?> Modo Escenario
                    </div>

                    <div class="flex items-center justify-between border-b border-white/10 pb-4">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-oro-500/15 text-oro-300">
                                <?= icon('nota-musical', 'size-5') ?>
                            </span>
                            <div>
                                <span class="inline-block text-[11px] font-semibold uppercase tracking-wider text-oro-300">Canto de Comunión</span>
                                <h3 class="font-display text-lg font-bold text-white">Pescador de hombres</h3>
                                <p class="text-xs text-marfil/60">Cesáreo Gabaráin · Versión Oficial</p>
                            </div>
                        </div>
                    </div>

                    <!-- Letra y Acordes interactivos -->
                    <div class="mt-4 rounded-xl bg-marino-900/90 p-4 border border-white/5 font-sans">
                        <div class="flex items-center justify-between text-xs text-marfil/70 mb-3 border-b border-white/10 pb-2">
                            <span class="font-semibold text-oro-300">Tono actual: <span id="demo-tono-nombre" class="font-acorde font-bold text-white">Re (D)</span></span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" id="demo-bajar-tono" title="Bajar medio tono" class="flex size-6 items-center justify-center rounded bg-white/10 text-xs font-bold text-marfil hover:bg-white/20 transition-colors">−1</button>
                                <button type="button" id="demo-subir-tono" title="Subir medio tono" class="flex size-6 items-center justify-center rounded bg-white/10 text-xs font-bold text-marfil hover:bg-white/20 transition-colors">+1</button>
                            </div>
                        </div>

                        <div id="demo-estrofa" class="space-y-2 text-sm leading-relaxed text-marfil">
                            <p>
                                <span class="font-acorde font-bold text-oro-300 demo-acorde-1">D</span><br>
                                Tú has venido a la <span class="font-acorde font-bold text-oro-300 demo-acorde-2">A</span>orilla,
                            </p>
                            <p>
                                <span class="font-acorde font-bold text-oro-300 demo-acorde-3">G</span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="font-acorde font-bold text-oro-300 demo-acorde-2">A</span><br>
                                no has buscado ni a sabios ni a ricos,
                            </p>
                            <p>
                                <span class="font-acorde font-bold text-oro-300 demo-acorde-1">D</span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="font-acorde font-bold text-oro-300 demo-acorde-2">A</span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span class="font-acorde font-bold text-oro-300 demo-acorde-1">D</span><br>
                                tan sólo quieres que yo te siga.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between pt-1">
                        <span class="inline-flex items-center gap-1.5 text-xs text-marfil/60">
                            <span class="size-2 rounded-full bg-emerald-400"></span> Pantalla encendida
                        </span>
                        <a href="<?= e(route('cantos.show', ['slug' => 'pescador-de-hombres'])) ?>"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-oro-500/20 px-3.5 py-1.5 text-xs font-semibold text-oro-300 hover:bg-oro-500 hover:text-marino-900 transition-all">
                            <span>Abrir canto completo</span>
                            <?= icon('chevron-derecha', 'size-3.5') ?>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- 2. FRANJA LITÚRGICA DEL DÍA: LECCIONARIO SAGRADO -->
<section class="border-b border-piedra-200/80 bg-gradient-to-r from-marfil via-white to-marfil dark:border-white/10 dark:from-marino-900/60 dark:via-marino-900/30 dark:to-marino-900/60 py-4.5 shadow-xs">
    <div class="mx-auto max-w-6xl px-4 md:px-6">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-2.5">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-oro-100 text-oro-700 dark:bg-oro-500/20 dark:text-oro-300">
                    <?= icon('libro', 'size-4') ?>
                </span>
                <div>
                    <h2 class="font-display text-sm font-bold text-marino-900 dark:text-marfil flex items-center gap-2">
                        Liturgia de hoy
                        <span class="font-sans text-xs font-normal text-piedra-500 dark:text-marfil/60">· <?= e(fechaEnEspanol($lecturasHoy['fecha'])) ?></span>
                    </h2>
                </div>
            </div>

            <?php if ($lecturasHoy['lecturas'] === []): ?>
                <p class="text-xs text-piedra-500 dark:text-marfil/50">Cargando leccionario del día...</p>
            <?php else: ?>
                <ul class="flex flex-wrap items-center gap-2 text-xs">
                    <?php foreach ($lecturasHoy['lecturas'] as $lectura): ?>
                        <li data-contenedor-lectura class="inline-flex items-center">
                            <button type="button" data-abrir-modal
                                    class="group inline-flex items-center gap-1.5 rounded-full border border-piedra-200 bg-white px-3 py-1 text-carbon shadow-2xs hover:border-oro-400 hover:bg-oro-50 hover:text-oro-700 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:hover:bg-white/10 dark:hover:text-oro-300 transition-all">
                                <span class="font-semibold uppercase tracking-wider text-[10px] text-piedra-500 group-hover:text-oro-600 dark:text-marfil/50 dark:group-hover:text-oro-300">
                                    <?= e(etiquetaTipoLectura($lectura['tipo'])) ?>:
                                </span>
                                <span class="font-acorde font-bold text-marino-600 group-hover:text-oro-600 dark:text-oro-300"><?= e($lectura['cita']) ?></span>
                            </button>

                            <template data-plantilla-lectura>
                                <p class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50"><?= e(etiquetaTipoLectura($lectura['tipo'])) ?></p>
                                <p class="mt-1 font-acorde text-xl font-bold text-marino-600 dark:text-oro-300"><?= e($lectura['cita']) ?></p>
                                <p class="text-xs text-piedra-500 dark:text-marfil/60 mt-0.5">Misa del día · <?= e(fechaEnEspanol($lecturasHoy['fecha'])) ?></p>

                                <?php if ($lectura['texto'] !== null && trim($lectura['texto']) !== ''): ?>
                                    <div class="prosa-cantamisa mt-4 max-h-96 overflow-y-auto pr-2"><?= \CantaMisa\Support\SanitizadorHtml::limpiar($lectura['texto']) ?></div>
                                <?php else: ?>
                                    <p class="mt-4 text-sm italic text-piedra-400">Texto no disponible en este momento.</p>
                                <?php endif; ?>
                            </template>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <a href="<?= e(route('liturgia.hoy')) ?>" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-marino-600 hover:text-marino-700 dark:text-oro-300 transition-colors">
                Ver leccionario completo <?= icon('chevron-derecha', 'size-3.5') ?>
            </a>
        </div>
    </div>
</section>

<!-- 3. DOMINGO QUE VIENE: EL CENTRO DE TU MISA -->
<section class="bg-marino-900 text-marfil relative overflow-hidden">
    <div class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
        <!-- Encabezado con franja litúrgica y tiempo actual -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-white/10 pb-6">
            <div>
                <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-oro-300">
                    <span class="size-2 rounded-full bg-lit-<?= e($domingoQueViene['color']) ?>"></span>
                    Próxima Celebración Dominical
                </span>
                <h2 class="mt-1.5 font-display text-2xl font-bold text-white md:text-3xl">
                    <?= e($domingoQueViene['celebracion']) ?>
                </h2>
                <p class="mt-1 text-sm text-marfil/70">
                    <?= e(fechaEnEspanol($domingoQueViene['fecha'], true)) ?> · <span class="rounded bg-white/10 px-2 py-0.5 text-xs font-semibold text-oro-300"><?= e($domingoQueViene['ciclo']) ?></span>
                </p>
            </div>

            <?php if ($domingoQueViene['misaSugerida'] !== null): ?>
                <a href="<?= e(route('listas.show', ['ulid' => $domingoQueViene['misaSugerida']['ulid']])) ?>"
                   class="inline-flex items-center gap-2 rounded-full bg-oro-500 px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-marino-950 shadow-md transition-all hover:bg-oro-400 active:scale-95">
                    <?= icon('lista', 'size-4') ?>
                    <span>Ver Misa Sugerida Completa</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="mt-8 grid gap-10 lg:grid-cols-12">
            <!-- Columna Izquierda: Lecturas Dominicales (4 cols) -->
            <div class="lg:col-span-5 rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                <h3 class="font-display text-sm font-bold uppercase tracking-wider text-oro-300 flex items-center gap-2">
                    <?= icon('libro', 'size-4 text-oro-300') ?>
                    Lecturas de la Misa
                </h3>
                <p class="mt-1 text-xs text-marfil/60">Palabra de Dios para este domingo:</p>

                <?php if ($domingoQueViene['lecturas'] === []): ?>
                    <p class="mt-5 text-sm text-marfil/60 italic">Registrando lecturas de este domingo...</p>
                <?php else: ?>
                    <ul class="mt-5 space-y-3">
                        <?php foreach ($domingoQueViene['lecturas'] as $lectura): ?>
                            <li data-contenedor-lectura class="flex items-center justify-between rounded-xl bg-white/5 px-3.5 py-2.5 transition-colors hover:bg-white/10 border border-white/5">
                                <div>
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-marfil/50"><?= e(etiquetaTipoLectura($lectura['tipo'])) ?></span>
                                    <span class="font-acorde font-bold text-oro-300 text-sm"><?= e($lectura['cita']) ?></span>
                                </div>
                                <button type="button" data-abrir-modal
                                        class="shrink-0 rounded-lg border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-marfil hover:bg-white/20 hover:text-white transition-colors">
                                    Leer
                                </button>

                                <template data-plantilla-lectura>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50"><?= e(etiquetaTipoLectura($lectura['tipo'])) ?></p>
                                    <p class="mt-1 font-acorde text-xl font-bold text-marino-600 dark:text-oro-300"><?= e($lectura['cita']) ?></p>
                                    <p class="text-xs text-piedra-500 dark:text-marfil/60 mt-0.5"><?= e($domingoQueViene['celebracion']) ?> · <?= e(fechaEnEspanol($domingoQueViene['fecha'])) ?></p>

                                    <?php if ($lectura['texto'] !== null && trim($lectura['texto']) !== ''): ?>
                                        <div class="prosa-cantamisa mt-4 max-h-96 overflow-y-auto pr-2"><?= \CantaMisa\Support\SanitizadorHtml::limpiar($lectura['texto']) ?></div>
                                    <?php else: ?>
                                        <p class="mt-4 text-sm italic text-piedra-400">Texto no disponible en este momento.</p>
                                    <?php endif; ?>
                                </template>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Columna Derecha: Cantos Sugeridos por Momento (7 cols) -->
            <div class="lg:col-span-7">
                <div class="flex items-baseline justify-between mb-4">
                    <div>
                        <h3 class="font-display text-sm font-bold uppercase tracking-wider text-oro-300 flex items-center gap-2">
                            <?= icon('nota-musical', 'size-4 text-oro-300') ?>
                            Repertorio Litúrgico Sugerido
                        </h3>
                        <p class="text-xs text-marfil/60 mt-0.5">Cantos preparados para cada rito de la celebración</p>
                    </div>
                </div>

                <?php if ($domingoQueViene['misaSugerida'] === null): ?>
                    <div class="rounded-2xl border border-dashed border-white/20 p-8 text-center bg-white/[0.02]">
                        <p class="text-sm text-marfil/60">Todavía no hemos publicado la misa sugerida de esta semana.</p>
                        <a href="<?= e(route('cantos.index')) ?>" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-oro-300 hover:underline">
                            Explorar catálogo de cantos <?= icon('chevron-derecha', 'size-3') ?>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="rounded-2xl border border-white/10 bg-white/5 divide-y divide-white/10 overflow-hidden shadow-lg">
                        <?php foreach ($domingoQueViene['misaSugerida']['cantos'] as $sugerido): ?>
                            <div class="flex items-center justify-between gap-4 px-4 py-3.5 transition-colors hover:bg-white/10">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <span class="w-24 shrink-0 rounded-md bg-oro-500/15 px-2 py-1 text-center font-display text-[11px] font-bold uppercase tracking-wider text-oro-300 border border-oro-500/20">
                                        <?= e($sugerido['momento'] ?? 'Canto') ?>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-display font-semibold text-white truncate text-sm"><?= e($sugerido['titulo']) ?></p>
                                        <p class="text-xs text-marfil/60 truncate"><?= e($sugerido['autor'] ?? 'Autor católico') ?></p>
                                    </div>
                                </div>
                                <a href="<?= e(route('cantos.index')) ?>?q=<?= urlencode($sugerido['titulo']) ?>"
                                   class="shrink-0 rounded-full border border-white/20 px-3 py-1 text-xs font-semibold text-marfil hover:bg-oro-500 hover:text-marino-950 transition-colors">
                                    Ver acordes
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- 4. CARACTERÍSTICAS CLAVE: DISEÑADO PARA EL ATRIL Y EL ALTAR -->
<section class="py-16 md:py-20 bg-piedra-50/70 dark:bg-marino-900/40 border-b border-piedra-200/80 dark:border-white/10">
    <div class="mx-auto max-w-6xl px-4 md:px-6">
        <div class="text-center max-w-2xl mx-auto">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                <?= icon('chispa', 'size-4') ?> Tecnología al servicio del altar
            </span>
            <h2 class="mt-2 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">
                Diseñado para el músico y el coro parroquial
            </h2>
            <p class="mt-3 text-sm text-carbon/70 dark:text-marfil/70 leading-relaxed">
                Herramientas pensadas para el momento real: en el templo, con poca luz, sin señal y con la guitarra en la mano.
            </p>
        </div>

        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Feature 1 -->
            <div class="group rounded-2xl border border-piedra-200 bg-white p-6 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:shadow-lg dark:border-white/10 dark:bg-white/5">
                <span class="flex size-12 items-center justify-center rounded-xl bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300 mb-5 transition-transform group-hover:scale-110">
                    <?= icon('insignia-verificado', 'size-6') ?>
                </span>
                <h3 class="font-display text-base font-bold text-carbon dark:text-marfil">Acordes Originales</h3>
                <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/70 leading-relaxed">
                    Respetamos las armonías compuestas por cada autor católico. Versiones oficiales verificadas sin alteraciones.
                </p>
            </div>

            <!-- Feature 2 -->
            <div class="group rounded-2xl border border-piedra-200 bg-white p-6 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:shadow-lg dark:border-white/10 dark:bg-white/5">
                <span class="flex size-12 items-center justify-center rounded-xl bg-oro-50 text-oro-600 dark:bg-oro-500/15 dark:text-oro-300 mb-5 transition-transform group-hover:scale-110">
                    <?= icon('pantalla', 'size-6') ?>
                </span>
                <h3 class="font-display text-base font-bold text-carbon dark:text-marfil">Modo Escenario</h3>
                <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/70 leading-relaxed">
                    Pantalla siempre encendida, auto-scroll suave para tocar sin soltar el instrumento y modo templo de bajo brillo.
                </p>
            </div>

            <!-- Feature 3 -->
            <div class="group rounded-2xl border border-piedra-200 bg-white p-6 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:shadow-lg dark:border-white/10 dark:bg-white/5">
                <span class="flex size-12 items-center justify-center rounded-xl bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300 mb-5 transition-transform group-hover:scale-110">
                    <?= icon('afinador', 'size-6') ?>
                </span>
                <h3 class="font-display text-base font-bold text-carbon dark:text-marfil">Transportador de Tonos</h3>
                <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/70 leading-relaxed">
                    Sube o baja medio tono en 1 toque para adaptar cada canto al registro vocal de tu coro o asamblea al instante.
                </p>
            </div>

            <!-- Feature 4 -->
            <div class="group rounded-2xl border border-piedra-200 bg-white p-6 shadow-xs transition-all duration-200 hover:-translate-y-1 hover:shadow-lg dark:border-white/10 dark:bg-white/5">
                <span class="flex size-12 items-center justify-center rounded-xl bg-oro-50 text-oro-600 dark:bg-oro-500/15 dark:text-oro-300 mb-5 transition-transform group-hover:scale-110">
                    <?= icon('qr', 'size-6') ?>
                </span>
                <h3 class="font-display text-base font-bold text-carbon dark:text-marfil">Modo Asamblea con QR</h3>
                <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/70 leading-relaxed">
                    Genera un código QR de tu misa: los fieles escanean y siguen la letra sincronizada en su móvil sin gastar papel.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- 5. CATÁLOGO: CANTOS RECIENTES Y FILTROS RÁPIDOS -->
<section class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between border-b border-piedra-200 pb-5 dark:border-white/10">
        <div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                <?= icon('nota-musical', 'size-4') ?> Repertorio Católico
            </span>
            <h2 class="mt-1 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">Cantos recientes</h2>
            <p class="text-xs sm:text-sm text-piedra-500 dark:text-marfil/60 mt-0.5">Últimas obras agregadas y verificadas por sus autores</p>
        </div>

        <a href="<?= e(route('cantos.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:text-marino-700 dark:text-oro-300 dark:hover:text-oro-200 transition-colors">
            Explorar catálogo completo <?= icon('chevron-derecha', 'size-4') ?>
        </a>
    </div>

    <!-- Píldoras de filtro rápido en cliente -->
    <div class="mt-6 flex flex-wrap items-center gap-2" id="filtro-cantos-contenedor">
        <button type="button" data-filtro-momento="todos" class="boton-filtro-canto active rounded-full px-3.5 py-1.5 text-xs font-semibold bg-marino-600 text-white shadow-2xs transition-all">
            Todos
        </button>
        <button type="button" data-filtro-momento="entrada" class="boton-filtro-canto rounded-full px-3.5 py-1.5 text-xs font-semibold bg-piedra-100 text-carbon/80 hover:bg-piedra-200 dark:bg-white/10 dark:text-marfil/80 dark:hover:bg-white/15 transition-all">
            Entrada
        </button>
        <button type="button" data-filtro-momento="salmo" class="boton-filtro-canto rounded-full px-3.5 py-1.5 text-xs font-semibold bg-piedra-100 text-carbon/80 hover:bg-piedra-200 dark:bg-white/10 dark:text-marfil/80 dark:hover:bg-white/15 transition-all">
            Salmo / Aclamación
        </button>
        <button type="button" data-filtro-momento="ofertorio" class="boton-filtro-canto rounded-full px-3.5 py-1.5 text-xs font-semibold bg-piedra-100 text-carbon/80 hover:bg-piedra-200 dark:bg-white/10 dark:text-marfil/80 dark:hover:bg-white/15 transition-all">
            Ofertorio
        </button>
        <button type="button" data-filtro-momento="comunión" class="boton-filtro-canto rounded-full px-3.5 py-1.5 text-xs font-semibold bg-piedra-100 text-carbon/80 hover:bg-piedra-200 dark:bg-white/10 dark:text-marfil/80 dark:hover:bg-white/15 transition-all">
            Comunión
        </button>
    </div>

    <?php if ($cantosRecientes === []): ?>
        <div class="mt-8 rounded-2xl border border-dashed border-piedra-300 p-8 text-center dark:border-white/20">
            <p class="text-sm text-piedra-500 dark:text-marfil/50">Todavía no hay cantos publicados.</p>
        </div>
    <?php else: ?>
        <ul class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4" id="grilla-cantos-recientes">
            <?php foreach ($cantosRecientes as $canto): ?>
                <?php $momentoLower = mb_strtolower((string) $canto['momento']); ?>
                <li data-canto-momento="<?= e($momentoLower) ?>">
                    <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>"
                       class="group relative flex h-full flex-col rounded-2xl border border-piedra-200/80 bg-white p-5 shadow-2xs transition-all duration-200 hover:-translate-y-1.5 hover:border-oro-400/80 hover:shadow-xl dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">
                        
                        <!-- Isotipo de fondo muy tenue -->
                        <img src="/assets/img/brand/isotipo-cantamisa.png" alt="" aria-hidden="true"
                             class="pointer-events-none absolute bottom-3 right-3 size-7 opacity-[0.05] dark:opacity-[0.08] transition-opacity group-hover:opacity-15">

                        <div class="flex items-start justify-between gap-2">
                            <?php if ($canto['momento'] !== ''): ?>
                                <span class="rounded-full bg-marino-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-marino-700 dark:bg-white/10 dark:text-oro-300">
                                    <?= e($canto['momento']) ?>
                                </span>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>

                            <div class="flex shrink-0 items-center gap-1">
                                <?php if ($canto['versiones']['oficial']): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-oro-50 px-2.5 py-0.5 text-[11px] font-semibold text-oro-700 dark:bg-oro-500/15 dark:text-oro-300 border border-oro-500/20">
                                        <?= icon('insignia-verificado', 'size-3') ?> Oficial
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Título del Canto -->
                        <h3 class="mt-3.5 font-display text-base font-bold text-carbon transition-colors group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 leading-snug">
                            <?= e($canto['titulo']) ?>
                        </h3>

                        <!-- Autor y Foto -->
                        <div class="mt-2.5 flex items-center gap-2">
                            <?php if ($canto['autorFoto'] !== null): ?>
                                <img src="<?= e(route('media.mostrar', ['ulid' => $canto['autorFoto']])) ?>" alt="<?= e($canto['autor']) ?>"
                                     class="size-6 shrink-0 rounded-full object-cover">
                            <?php else: ?>
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-marino-100 font-display text-[10px] font-bold text-marino-600 dark:bg-white/10 dark:text-marfil">
                                    <?= e(mb_substr($canto['autor'], 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <p class="truncate text-xs text-piedra-500 dark:text-marfil/60"><?= e($canto['autor']) ?></p>
                        </div>

                        <!-- Pie de tarjeta: Tono y Likes -->
                        <div class="relative mt-auto flex items-center justify-between gap-2 border-t border-piedra-100 pt-3.5 dark:border-white/10">
                            <span class="font-acorde text-xs font-bold text-oro-700 dark:text-oro-300 bg-oro-50/70 dark:bg-oro-500/10 px-2 py-0.5 rounded">
                                <?= $canto['tono'] !== '' ? 'Tono ' . e($canto['tono']) : 'Con acordes' ?>
                            </span>
                            <span class="flex items-center gap-1 text-xs text-piedra-400 dark:text-marfil/40">
                                <?= icon('corazon', 'size-3.5 text-red-500/80') ?>
                                <?= e((string) $canto['totalMeGusta']) ?>
                            </span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<!-- 6. ESCUELA DE MÚSICA LITÚRGICA -->
<section class="bg-gradient-to-br from-marino-50/70 to-oro-50/40 py-16 dark:from-white/[0.02] dark:to-white/[0.04] border-y border-piedra-200/80 dark:border-white/10">
    <div class="mx-auto max-w-6xl px-4 md:px-6">
        <div class="grid gap-12 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-5">
                <div class="relative overflow-hidden rounded-3xl shadow-xl border border-white/40 dark:border-white/10">
                    <img src="/assets/img/fotos/guitarra-acordes.webp" alt="Manos tocando acorde en guitarra acústica"
                         class="w-full h-auto object-cover" loading="lazy" width="1000" height="621">
                    <div class="absolute inset-0 bg-gradient-to-t from-marino-950/80 via-transparent to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 text-white">
                        <p class="text-xs uppercase tracking-wider font-bold text-oro-300">«La música sagrada es un tesoro de valor inestimable»</p>
                        <p class="text-[11px] text-marfil/70">Constitución Sacrosanctum Concilium, n. 112</p>
                    </div>
                </div>

                <div class="mt-6">
                    <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                        <?= icon('graduacion', 'size-4') ?> Formación Litúrgica Práctica
                    </span>
                    <h2 class="mt-2 font-display text-2xl font-bold text-marino-900 dark:text-marfil sm:text-3xl">
                        Aprende a servir mejor en el altar
                    </h2>
                    <p class="mt-3 text-sm text-carbon/70 dark:text-marfil/70 leading-relaxed">
                        Cursos breves y directos al grano preparados por sacerdotes, directores de coro y músicos con experiencia parroquial.
                    </p>
                </div>
            </div>

            <div class="lg:col-span-7">
                <ol class="space-y-4">
                    <?php foreach ($cursos as $indice => $curso): ?>
                        <li class="group flex items-start gap-4 rounded-2xl border border-piedra-200 bg-white p-5 shadow-2xs transition-all hover:-translate-y-0.5 hover:shadow-md dark:border-white/10 dark:bg-white/5">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-oro-50 font-display text-lg font-extrabold text-oro-600 dark:bg-oro-500/15 dark:text-oro-300">
                                <?= e(sprintf('%02d', $indice + 1)) ?>
                            </span>
                            <div class="min-w-0 flex-1">
                                <h3 class="font-display font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 transition-colors">
                                    <?= e($curso['titulo']) ?>
                                </h3>
                                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/60 flex items-center gap-2">
                                    <span class="rounded bg-piedra-100 px-2 py-0.5 dark:bg-white/10 font-medium"><?= e($curso['nivel']) ?></span>
                                    <span>·</span>
                                    <span><?= e($curso['duracion']) ?></span>
                                </p>
                            </div>
                            <span class="shrink-0 text-xs font-bold text-marino-600 group-hover:translate-x-1 dark:text-oro-300 transition-transform inline-flex items-center gap-1 pt-1">
                                Ver temario <?= icon('chevron-derecha', 'size-3.5') ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- 7. MAGISTERIO Y DOCUMENTOS DE LA IGLESIA -->
<section class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between border-b border-piedra-200 pb-5 dark:border-white/10">
        <div class="flex items-center gap-3.5">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-oro-100 text-oro-700 dark:bg-oro-500/15 dark:text-oro-300">
                <?= icon('llaves', 'size-6') ?>
            </span>
            <div>
                <h2 class="font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">Documentos de la Iglesia</h2>
                <p class="text-xs sm:text-sm text-piedra-500 dark:text-marfil/60">El Magisterio que ilumina la música sagrada y el canto litúrgico</p>
            </div>
        </div>
        <a href="<?= e(route('documentos.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:text-marino-700 dark:text-oro-300 transition-colors">
            Ver todos los documentos <?= icon('chevron-derecha', 'size-4') ?>
        </a>
    </div>

    <?php if ($documentosIglesia === []): ?>
        <p class="mt-8 text-sm text-piedra-500 dark:text-marfil/50">Cargando biblioteca magisterial...</p>
    <?php else: ?>
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($documentosIglesia as $documento): ?>
                <div class="flex flex-col rounded-2xl border border-piedra-200 bg-white p-6 shadow-2xs transition-all hover:shadow-md dark:border-white/10 dark:bg-white/5">
                    <div class="flex items-center justify-between text-xs text-piedra-400 dark:text-marfil/40 mb-3">
                        <span class="rounded bg-oro-50 px-2 py-0.5 font-bold uppercase tracking-wider text-[10px] text-oro-700 dark:bg-oro-500/15 dark:text-oro-300">
                            Magisterio
                        </span>
                        <span><?= e($documento['fecha']) ?></span>
                    </div>
                    
                    <h3 class="font-display text-base font-bold text-carbon dark:text-marfil leading-snug">
                        <?= e($documento['titulo']) ?>
                    </h3>
                    
                    <?php if ($documento['resumen'] !== null): ?>
                        <p class="mt-2 text-xs text-carbon/70 dark:text-marfil/70 line-clamp-3 leading-relaxed">
                            <?= e($documento['resumen']) ?>
                        </p>
                    <?php endif; ?>

                    <div class="mt-auto pt-4">
                        <a href="<?= e(route('media.mostrar', ['ulid' => $documento['archivo']])) ?>" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 text-xs font-bold text-marino-600 hover:underline dark:text-oro-300">
                            <?= icon('descargar', 'size-3.5') ?> Leer documento oficial
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- 8. DEL CORAZÓN DEL AUTOR AL CORAZÓN DE LA MISA (AUTORES) -->
<section id="autores-destacados" class="bg-marino-50/50 py-16 dark:bg-white/[0.02] border-t border-piedra-200/80 dark:border-white/10">
    <div class="mx-auto max-w-6xl px-4 md:px-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between border-b border-piedra-200 pb-5 dark:border-white/10">
            <div>
                <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                    <?= icon('insignia-verificado', 'size-4') ?> Compositores Católicos
                </span>
                <h2 class="mt-1 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">
                    Del corazón del autor al corazón de la Misa
                </h2>
                <p class="text-xs sm:text-sm text-piedra-500 dark:text-marfil/60">Autores reconocidos con versiones oficiales verificadas en CantaMisa</p>
            </div>
            <a href="<?= e(route('autores.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:text-marino-700 dark:text-oro-300 transition-colors">
                Ver todos los autores <?= icon('chevron-derecha', 'size-4') ?>
            </a>
        </div>

        <?php if ($autoresDestacados === []): ?>
            <p class="mt-8 text-sm text-piedra-500 dark:text-marfil/50">Cargando directorio de autores...</p>
        <?php else: ?>
            <ul class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8">
                <?php foreach ($autoresDestacados as $autor): ?>
                    <li>
                        <a href="<?= e(route('autores.show', ['slug' => $autor->slug])) ?>"
                           class="group flex flex-col items-center rounded-2xl border border-piedra-200/80 bg-white p-3.5 text-center shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-oro-400 hover:shadow-md dark:border-white/10 dark:bg-white/5">
                            
                            <div class="relative">
                                <?php if ($autor->foto !== null): ?>
                                    <img src="<?= e(route('media.mostrar', ['ulid' => $autor->foto])) ?>" alt="<?= e($autor->nombre) ?>"
                                         class="size-16 rounded-full object-cover ring-2 ring-piedra-200 group-hover:ring-oro-400 transition-all dark:ring-white/20">
                                <?php else: ?>
                                    <span class="flex size-16 items-center justify-center rounded-full bg-marino-100 font-display text-lg font-bold text-marino-700 ring-2 ring-piedra-200 group-hover:ring-oro-400 transition-all dark:bg-white/10 dark:text-marfil dark:ring-white/20">
                                        <?= e(mb_substr($autor->nombre, 0, 1)) ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($autor->esVerificado): ?>
                                    <span class="absolute -bottom-1 -right-1 flex size-5 items-center justify-center rounded-full bg-white text-oro-600 shadow-xs dark:bg-marino-900 dark:text-oro-300" title="Autor verificado">
                                        <?= icon('insignia-verificado', 'size-3.5') ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <p class="mt-3 font-display text-xs font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 transition-colors line-clamp-1">
                                <?= e($autor->nombre) ?>
                            </p>

                            <?php if ($autor->paisNombre !== null): ?>
                                <p class="mt-1 flex items-center justify-center text-[10px] text-piedra-400 dark:text-marfil/50">
                                    <?= pais_con_bandera($autor->paisNombre, $autor->paisIso2, 'h-2.5 w-3.5') ?>
                                </p>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<!-- 9. COMUNIDAD DE MÚSICOS: PRUEBA SOCIAL REAL -->
<section class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <div class="grid gap-10 rounded-3xl border border-piedra-200 bg-white p-8 shadow-sm dark:border-white/10 dark:bg-white/[0.03] lg:grid-cols-12 lg:items-center lg:p-12">
        <div class="lg:col-span-5">
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                <?= icon('corazon', 'size-4') ?> Una comunidad al servicio de la Iglesia
            </span>
            <h2 class="mt-2 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">
                Músicos de toda la región unidos en oración
            </h2>
            <p class="mt-3 text-sm text-carbon/70 dark:text-marfil/70 leading-relaxed">
                Directores de coro, catequistas y guitarristas parroquiales preparan cada semana sus Misas con CantaMisa.
            </p>

            <div class="mt-6 flex items-baseline gap-3">
                <span class="font-display text-5xl font-black text-marino-600 dark:text-oro-300 tracking-tight">
                    <?= e((string) $musicos['total']) ?>
                </span>
                <span class="text-sm font-semibold text-piedra-500 dark:text-marfil/60">
                    <?= $musicos['total'] === 1 ? 'músico registrado' : 'músicos registrados' ?>
                </span>
            </div>

            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="<?= e(route('auth.registro')) ?>"
                   class="inline-flex items-center justify-center rounded-full bg-marino-600 px-6 py-3 text-sm font-bold text-white shadow-md transition-all hover:bg-marino-700 active:scale-95">
                    Únete gratis a la comunidad
                </a>
                <span class="text-xs text-piedra-400 dark:text-marfil/50">100% gratuito · Sin suscripciones</span>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-piedra-100 bg-piedra-50/70 p-6 dark:border-white/10 dark:bg-white/5">
            <h3 class="text-xs font-bold uppercase tracking-wider text-carbon/80 dark:text-marfil/80 flex items-center justify-between">
                <span>Presencia por países</span>
                <span class="text-piedra-400 font-normal">Músicos</span>
            </h3>

            <ul class="mt-4 space-y-4">
                <?php foreach ($musicos['porPais'] as $fila): ?>
                    <?php
                    $maxTotal = max(1, $musicos['maxPorPais']);
                    $porcentaje = ($fila['total'] / $maxTotal) * 100;
                    ?>
                    <div>
                        <div class="flex items-center justify-between text-xs font-semibold">
                            <span class="text-carbon dark:text-marfil">
                                <?= pais_con_bandera($fila['pais'], $fila['iso2'], 'h-3.5 w-5') ?>
                            </span>
                            <span class="font-acorde font-bold text-marino-600 dark:text-oro-300"><?= e((string) $fila['total']) ?></span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-piedra-200 dark:bg-white/10">
                            <div class="h-full rounded-full bg-gradient-to-r from-marino-500 to-oro-500"
                                 style="width: <?= min(100, max(12, $porcentaje)) ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<!-- 10. LISTAS DE LA COMUNIDAD (CANCIONEROS PÚBLICOS) -->
<section id="listas-destacadas" class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between border-b border-piedra-200 pb-5 dark:border-white/10">
        <div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                <?= icon('lista', 'size-4') ?> Repertorios Compartidos
            </span>
            <h2 class="mt-1 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">
                Listas preparadas por la comunidad
            </h2>
            <p class="text-xs sm:text-sm text-piedra-500 dark:text-marfil/60">Misas dominicales, Horas Santas y cancioneros listos para usar</p>
        </div>
    </div>

    <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($listasDestacadas as $lista): ?>
            <article class="group relative flex flex-col overflow-hidden rounded-3xl border border-piedra-200/90 bg-white p-6 shadow-2xs transition-all duration-200 hover:-translate-y-1.5 hover:border-oro-400/80 hover:shadow-xl dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                <!-- Isotipo sutil en marca de agua -->
                <img src="/assets/img/brand/isotipo-cantamisa.png" alt="" aria-hidden="true"
                     class="pointer-events-none absolute -bottom-3 -right-3 size-20 opacity-[0.04] transition-opacity group-hover:opacity-10 dark:opacity-[0.06]">

                <div class="flex items-start justify-between gap-3">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-50 text-marino-600 transition-colors group-hover:bg-oro-500 group-hover:text-marino-950 dark:bg-white/10 dark:text-oro-300">
                        <?= icon('lista', 'size-6') ?>
                    </span>
                    <span class="shrink-0 rounded-full bg-oro-50 px-2.5 py-1 text-[11px] font-semibold text-oro-700 dark:bg-oro-500/10 dark:text-oro-300">
                        <?= e((string) $lista['totalCantos']) ?> cantos
                    </span>
                </div>

                <h3 class="mt-4 font-display text-base font-bold leading-snug text-carbon transition-colors group-hover:text-marino-600 line-clamp-2 dark:text-marfil dark:group-hover:text-oro-300">
                    <?= e($lista['titulo']) ?>
                </h3>

                <p class="mt-1.5 flex items-center gap-1.5 text-xs text-piedra-500 dark:text-marfil/60">
                    <?= icon('perfil', 'size-3.5 shrink-0 text-oro-600 dark:text-oro-300') ?>
                    <span class="truncate"><?= e($lista['autor']) ?></span>
                </p>

            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- 11. DEL BLOG -->
<?php if ($entradasBlog !== []): ?>
<section id="blog" class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between border-b border-piedra-200 pb-5 dark:border-white/10">
        <div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
                <?= icon('libro', 'size-4') ?> Reflexión y Pastoral
            </span>
            <h2 class="mt-1 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">
                Del blog litúrgico
            </h2>
            <p class="text-xs sm:text-sm text-piedra-500 dark:text-marfil/60">Artículos sobre técnica musical, espiritualidad y sentido litúrgico</p>
        </div>
        <a href="<?= e(route('blog.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:text-marino-700 dark:text-oro-300 transition-colors">
            Ver todas las entradas <?= icon('chevron-derecha', 'size-4') ?>
        </a>
    </div>

    <div class="mt-8 grid gap-6 md:grid-cols-2">
        <?php $destacada = $entradasBlog[0]; ?>
        <a href="<?= e(route('blog.show', ['slug' => $destacada['slug']])) ?>"
           class="group flex flex-col justify-between overflow-hidden rounded-3xl border border-piedra-200 bg-white shadow-2xs transition-all hover:-translate-y-1 hover:shadow-lg dark:border-white/10 dark:bg-white/5">
            <?php if ($destacada['portada'] !== null): ?>
                <img src="<?= e(route('media.mostrar', ['ulid' => $destacada['portada']])) ?>" alt=""
                     class="aspect-[16/9] w-full object-cover" loading="lazy" width="800" height="450">
            <?php endif; ?>
            <div class="p-6 md:p-8 flex-1 flex flex-col justify-between">
                <div>
                    <span class="rounded-full bg-marino-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-marino-700 dark:bg-white/10 dark:text-oro-300">
                        <?= e($destacada['categoria']) ?>
                    </span>
                    <h3 class="mt-4 font-display text-xl font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 transition-colors">
                        <?= e($destacada['titulo']) ?>
                    </h3>
                </div>
                <div class="mt-6 flex items-center justify-between text-xs text-piedra-400 dark:text-marfil/50 border-t border-piedra-100 pt-4 dark:border-white/10">
                    <span><?= e($destacada['fecha']) ?></span>
                    <span class="inline-flex items-center gap-1 font-bold text-marino-600 dark:text-oro-300 group-hover:translate-x-1 transition-transform">
                        Leer artículo <?= icon('chevron-derecha', 'size-3.5') ?>
                    </span>
                </div>
            </div>
        </a>

        <div class="flex flex-col gap-4">
            <?php foreach (array_slice($entradasBlog, 1) as $entrada): ?>
                <a href="<?= e(route('blog.show', ['slug' => $entrada['slug']])) ?>"
                   class="group flex-1 rounded-2xl border border-piedra-200 bg-white p-5 shadow-2xs transition-all hover:border-oro-400 hover:shadow-md dark:border-white/10 dark:bg-white/5">
                    <span class="text-xs font-bold uppercase tracking-wider text-marino-600 dark:text-oro-300">
                        <?= e($entrada['categoria']) ?>
                    </span>
                    <h4 class="mt-2 font-display text-base font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 transition-colors">
                        <?= e($entrada['titulo']) ?>
                    </h4>
                    <p class="mt-2 text-xs text-piedra-400 dark:text-marfil/50"><?= e($entrada['fecha']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 12. SOSTÉN ESTA OBRA: PATROCINIO SAGRADO -->
<section id="donacion" class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <div class="relative overflow-hidden rounded-3xl border border-oro-300/50 bg-gradient-to-br from-oro-50 via-white to-oro-100/60 p-8 text-center shadow-lg dark:border-oro-500/20 dark:from-marino-900 dark:via-marino-950 dark:to-marino-900 md:p-14">
        
        <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-oro-500 to-oro-600 text-white shadow-md">
            <?= icon('corazon', 'size-7') ?>
        </div>

        <h2 class="mt-6 font-display text-2xl font-bold text-marino-900 sm:text-3xl dark:text-marfil">
            Sostén esta obra litúrgica
        </h2>
        
        <p class="mx-auto mt-3 max-w-xl text-sm sm:text-base text-carbon/80 dark:text-marfil/80 leading-relaxed">
            CantaMisa es un servicio sin fines de lucro, sin publicidad profana en el altar.
            Tu donación permite costear los servidores, digitalizar partituras originales y apoyar a los autores de la Iglesia.
        </p>

        <p class="mt-4 text-xs italic font-serif text-oro-700 dark:text-oro-300">
            «Que la música de la Iglesia siga sonando en cada parroquia, en cada ensayo, en cada Misa.»
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
            <a href="#"
               class="inline-flex items-center gap-2 rounded-full bg-gradient-to-r from-marino-600 to-marino-700 px-7 py-3.5 text-sm font-bold text-white shadow-md transition-all hover:from-marino-700 hover:to-marino-800 active:scale-95">
                <?= icon('corazon', 'size-4 text-oro-300') ?>
                <span>Donar a CantaMisa</span>
            </a>
            <a href="<?= e(route('cantos.index')) ?>"
               class="inline-flex items-center justify-center rounded-full border border-piedra-300 bg-white px-6 py-3.5 text-sm font-semibold text-carbon transition-colors hover:bg-piedra-50 dark:border-white/20 dark:bg-white/10 dark:text-marfil dark:hover:bg-white/15">
                Explorar el cantoral
            </a>
        </div>
    </div>
</section>

<!-- DIALOG MODAL NATIVO PARA LECTURAS -->
<dialog id="modal-lectura" data-modal-lectura
        class="m-auto max-h-[85vh] w-full max-w-xl overflow-y-auto rounded-3xl border border-piedra-200 bg-white p-7 text-carbon shadow-2xl backdrop:bg-marino-950/60 backdrop:backdrop-blur-xs dark:border-white/15 dark:bg-marino-900 dark:text-marfil">
    <div class="flex items-center justify-between border-b border-piedra-100 pb-3 dark:border-white/10">
        <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-oro-600 dark:text-oro-300">
            <?= icon('libro', 'size-4') ?> Leccionario de la Santa Misa
        </span>
        <button type="button" data-cerrar-modal aria-label="Cerrar ventana"
                class="flex size-8 items-center justify-center rounded-full text-carbon/60 hover:bg-carbon/5 dark:text-marfil/60 dark:hover:bg-white/10 transition-colors">
            ✕
        </button>
    </div>
    <div data-modal-contenido class="pt-4"></div>
</dialog>

<!-- SCRIPTS DE COMPORTAMIENTO INTERACTIVO -->
<script src="/assets/js/features/modal-lectura.js"></script>

<script>
// Micro-interacción: Demo viva del transportador de tonos en el Hero y filtros
(function () {
    function iniciarInteracciones() {
        const tonos = ['C', 'C#', 'D', 'Eb', 'E', 'F', 'F#', 'G', 'Ab', 'A', 'Bb', 'B'];
        const nombres = ['Do (C)', 'Do# (C#)', 'Re (D)', 'Mib (Eb)', 'Mi (E)', 'Fa (F)', 'Fa# (F#)', 'Sol (G)', 'Sol# (Ab)', 'La (A)', 'Sib (Bb)', 'Si (B)'];
        
        // Progresión de "Pescador de hombres": I, V, IV
        const progresion = [
            ['C', 'G', 'F'],
            ['C#', 'G#', 'F#'],
            ['D', 'A', 'G'],     // Base
            ['Eb', 'Bb', 'Ab'],
            ['E', 'B', 'A'],
            ['F', 'C', 'Bb'],
            ['F#', 'C#', 'B'],
            ['G', 'D', 'C'],
            ['Ab', 'Eb', 'Db'],
            ['A', 'E', 'D'],
            ['Bb', 'F', 'Eb'],
            ['B', 'F#', 'E']
        ];

        let indiceActual = 2; // Re (D)

        const btnBajar = document.getElementById('demo-bajar-tono');
        const btnSubir = document.getElementById('demo-subir-tono');
        const textoTono = document.getElementById('demo-tono-nombre');
        const acordes1 = document.querySelectorAll('.demo-acorde-1');
        const acordes2 = document.querySelectorAll('.demo-acorde-2');
        const acordes3 = document.querySelectorAll('.demo-acorde-3');

        function actualizarTono() {
            if (!textoTono) return;
            textoTono.textContent = nombres[indiceActual];
            const [c1, c2, c3] = progresion[indiceActual];
            acordes1.forEach(el => el.textContent = c1);
            acordes2.forEach(el => el.textContent = c2);
            acordes3.forEach(el => el.textContent = c3);
        }

        if (btnBajar) {
            btnBajar.onclick = function (e) {
                e.preventDefault();
                indiceActual = (indiceActual - 1 + tonos.length) % tonos.length;
                actualizarTono();
            };
        }

        if (btnSubir) {
            btnSubir.onclick = function (e) {
                e.preventDefault();
                indiceActual = (indiceActual + 1) % tonos.length;
                actualizarTono();
            };
        }

        // Filtro interactivo de cantos recientes
        const botonesFiltro = document.querySelectorAll('.boton-filtro-canto');
        const itemsCantos = document.querySelectorAll('#grilla-cantos-recientes > li');

        botonesFiltro.forEach(function (btn) {
            btn.onclick = function (e) {
                e.preventDefault();
                const momento = this.getAttribute('data-filtro-momento');

                botonesFiltro.forEach(b => {
                    b.classList.remove('active', 'bg-marino-600', 'text-white');
                    b.classList.add('bg-piedra-100', 'text-carbon/80', 'dark:bg-white/10', 'dark:text-marfil/80');
                });
                this.classList.add('active', 'bg-marino-600', 'text-white');
                this.classList.remove('bg-piedra-100', 'text-carbon/80', 'dark:bg-white/10', 'dark:text-marfil/80');

                itemsCantos.forEach(item => {
                    const itemMomento = item.getAttribute('data-canto-momento') || '';
                    if (momento === 'todos') {
                        item.style.display = '';
                    } else if (momento === 'salmo' && (itemMomento.includes('salmo') || itemMomento.includes('aclamación') || itemMomento.includes('aclamacion'))) {
                        item.style.display = '';
                    } else if (itemMomento.includes(momento)) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            };
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarInteracciones);
    } else {
        iniciarInteracciones();
    }
})();
</script>
