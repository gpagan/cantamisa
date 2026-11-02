<?php
/**
 * @var \CantaMisa\Models\Canto $canto
 * @var ?\CantaMisa\Models\CantoVersion $version
 * @var ?\CantaMisa\Models\CantoVersion $versionCover
 * @var ?string $letraHtml
 * @var ?string $letraHtmlCover
 * @var array<string, ?string> $diagramas
 * @var array<string, ?string> $diagramasCover
 * @var array<string, ?array<string, mixed>> $catalogoAcordes nombre en la letra => fila de `acordes`, o null
 * @var array{youtube: ?array<string,mixed>, spotify: ?array<string,mixed>, partitura_pdf: ?array<string,mixed>} $medios
 * @var array{youtube: ?array<string,mixed>, spotify: ?array<string,mixed>, partitura_pdf: ?array<string,mixed>} $mediosCover
 * @var ?\CantaMisa\Models\Autor $autorPrincipal
 * @var int $totalCantosAutor
 */
$urlCanto = rtrim(config('app.url'), '/') . route('cantos.show', ['slug' => $canto->slug]);
$urlWhatsapp = 'https://wa.me/?text=' . rawurlencode($canto->titulo . ' — ' . $urlCanto);
$etiquetasCuerdas = ['6ª — Mi grave', '5ª — La', '4ª — Re', '3ª — Sol', '2ª — Si', '1ª — Mi agudo'];

/**
 * Las dos plataformas de "Escuchar en": qué logo lleva el botón y de qué alto
 * es la fachada que aparece al reproducir. El alto de Spotify es fijo (152 px
 * en su reproductor compacto) y el de YouTube sale de la proporción 16:9.
 *
 * @var array<string, array{etiqueta: string, icono: string, color: string, alto: string}> $plataformas
 */
$plataformas = [
    'youtube' => ['etiqueta' => 'YouTube', 'icono' => 'youtube', 'color' => 'text-youtube', 'alto' => 'aspect-video'],
    'spotify' => ['etiqueta' => 'Spotify', 'icono' => 'spotify', 'color' => 'text-spotify', 'alto' => 'h-[152px]'],
];

/**
 * Un canto siempre tiene su versión original; la cover es opcional (la
 * escribe el administrador en /admin/cantos). Con las dos se ofrece la barra
 * de pestañas para saltar de una a otra; con una sola, la página es la de
 * siempre y no hay nada que elegir. Todo lo que cambia entre versiones
 * (letra, tono, acordes y medios) se dibuja en bucle desde aquí, para que el
 * markup de las dos sea idéntico salvo por la clave.
 *
 * @var array<int, array{clave: string, etiqueta: string, version: ?\CantaMisa\Models\CantoVersion, letra: ?string, diagramas: array<string, ?string>, medios: array<string, ?array<string, mixed>>}> $versionesVisibles
 */
$versionesVisibles = [
    [
        'clave' => 'original',
        'etiqueta' => 'Versión original',
        'version' => $version,
        'letra' => $letraHtml,
        'diagramas' => $diagramas,
        'medios' => $medios,
    ],
];

if ($versionCover !== null) {
    $versionesVisibles[] = [
        'clave' => 'cover',
        'etiqueta' => 'Versión cover',
        'version' => $versionCover,
        'letra' => $letraHtmlCover,
        'diagramas' => $diagramasCover,
        'medios' => $mediosCover,
    ];
}

$variasVersiones = count($versionesVisibles) > 1;
$hayLetra = $versionesVisibles[0]['letra'] !== null;
?>

<!-- HERO DEL CANTO: identidad y metadatos -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-6xl px-4 pt-8 pb-10 md:px-6 md:pt-12 md:pb-12">

        <!-- Breadcrumb navegable -->
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="hover:text-oro-300 transition-colors">Inicio</a>
            <span>/</span>
            <a href="<?= e(route('cantos.index')) ?>" class="hover:text-oro-300 transition-colors">Cantos</a>
            <span>/</span>
            <span class="max-w-xs truncate font-semibold text-oro-300" aria-current="page"><?= e($canto->titulo) ?></span>
        </nav>

        <!-- Chips: momento, tiempo, tags y versión -->
        <?php if ($canto->momentos !== [] || $canto->tiempos !== [] || $canto->tags !== [] || ($version !== null && !$variasVersiones)): ?>
            <div class="flex flex-wrap items-center gap-2">
                <?php foreach ($canto->momentos as $momento): ?>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300">
                        <?= icon('nota-musical', 'size-3.5') ?><?= e($momento) ?>
                    </span>
                <?php endforeach; ?>

                <?php foreach ($canto->tiempos as $tiempo): ?>
                    <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90"><?= e($tiempo) ?></span>
                <?php endforeach; ?>

                <?php foreach ($canto->tags as $tag): ?>
                    <span class="inline-flex items-center rounded-full border border-oro-400/30 bg-transparent px-3 py-1 text-xs font-medium text-oro-300">#<?= e($tag) ?></span>
                <?php endforeach; ?>

                <?php if ($version !== null && !$variasVersiones): ?>
                    <?php /* Con pestañas de versiones, este distintivo sobra: la
                            pestaña activa ya dice cuál se está viendo. */ ?>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90">
                        <?= icon('insignia-verificado', 'size-3.5 text-oro-300') ?>
                        <?= e($version->tipo === 'oficial' ? 'Versión oficial' : 'Arreglo de la comunidad') ?>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
            <?= e($canto->titulo) ?>
        </h1>

        <!-- Créditos: quién escribió la letra, la música, el arreglo… -->
        <?php if ($canto->creditos !== []): ?>
            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-marfil/85 sm:text-base">
                <span class="text-marfil/55">Por</span>
                <?php foreach ($canto->creditos as $indice => $autor): ?>
                    <?php if ($indice > 0): ?><span class="text-marfil/35">·</span><?php endif; ?>
                    <span class="inline-flex items-center gap-1.5">
                        <?php if ($autor->rol !== null && $autor->rol !== ''): ?>
                            <span class="text-marfil/55"><?= e($autor->rol) ?>:</span>
                        <?php endif; ?>
                        <span class="inline-flex items-center gap-1 font-semibold text-white">
                            <?php if ($autor->esPublico): ?>
                                <a href="<?= e(route('autores.show', ['slug' => $autor->slug])) ?>" class="hover:text-oro-300 transition-colors"><?= e($autor->nombre) ?></a>
                            <?php else: ?>
                                <?= e($autor->nombre) ?>
                            <?php endif; ?>
                            <?php if ($autor->esVerificado): ?>
                                <span class="text-oro-300"><?= icon('insignia-verificado', 'size-3.5') ?></span>
                            <?php endif; ?>
                        </span>
                    </span>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>

        <?php if ($canto->citaBiblica !== null && $canto->citaBiblica !== ''): ?>
            <p class="mt-2.5 flex items-center gap-2 text-sm italic text-oro-300/90">
                <?= icon('libro', 'size-4') ?><?= e($canto->citaBiblica) ?>
            </p>
        <?php endif; ?>

    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-10 md:px-6 md:py-14">
    <!-- Un solo contenedor para la barra y todo lo que ella gobierna: el
         módulo de pestañas busca sus paneles dentro de aquí y nunca tocaría
         otra cosa de la página. -->
    <div data-versiones-canto>
        <?php if ($variasVersiones): ?>
            <!-- Sale oculta y la muestra pestanas-version.js: sin JavaScript se
                 ven las dos versiones una debajo de otra, cada una con su
                 encabezado, que es mejor que no ver ninguna. -->
            <div class="mb-8 border-b border-piedra-200 dark:border-white/10" role="tablist" aria-label="Versiones del canto"
                 data-modulo="pestanas-version" hidden>
                <?php foreach ($versionesVisibles as $v): ?>
                    <button type="button" role="tab" id="pestana-version-<?= e($v['clave']) ?>"
                            data-pestana-version="<?= e($v['clave']) ?>" aria-controls="panel-version-<?= e($v['clave']) ?>"
                            aria-selected="<?= $v['clave'] === 'original' ? 'true' : 'false' ?>"
                            tabindex="<?= $v['clave'] === 'original' ? '0' : '-1' ?>"
                            class="-mb-px border-b-2 border-transparent px-4 pb-3 text-left font-display text-sm font-semibold text-carbon/50 hover:text-carbon aria-selected:border-marino-600 aria-selected:text-marino-700 dark:text-marfil/50 dark:hover:text-marfil dark:aria-selected:border-oro-300 dark:aria-selected:text-oro-300">
                        <span class="flex items-center gap-1.5">
                            <?php if ($v['clave'] === 'original'): ?>
                                <?= icon('insignia-verificado', 'size-4 shrink-0 text-oro-600 dark:text-oro-300') ?>
                            <?php endif; ?>
                            <?= e($v['etiqueta']) ?>
                        </span>
                        <?php if ($v['version']?->tono !== null): ?>
                            <span class="mt-0.5 block font-acorde text-xs font-bold text-oro-700 dark:text-oro-300">Tono <?= e($v['version']->tono) ?></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grid gap-8 lg:grid-cols-[2fr_1fr]">
            <!-- Columna principal: la letra de la versión que se está viendo -->
            <div>
                <?php foreach ($versionesVisibles as $v): ?>
                    <div id="panel-version-<?= e($v['clave']) ?>" data-panel-version="<?= e($v['clave']) ?>"
                         <?php if ($variasVersiones): ?>
                             role="tabpanel" aria-labelledby="pestana-version-<?= e($v['clave']) ?>"
                         <?php endif; ?>>
                        <div class="overflow-hidden rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                            <div class="flex flex-wrap items-center gap-2 border-b border-piedra-100 bg-piedra-50/60 px-6 py-4 dark:border-white/10 dark:bg-white/[0.02]">
                                <?= icon('nota-musical', 'size-4 text-marino-500 dark:text-oro-300') ?>
                                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Letra del canto</h2>
                                <?php if ($variasVersiones): ?>
                                    <span class="rounded-full bg-piedra-200/60 px-2.5 py-1 text-xs font-semibold text-carbon/70 dark:bg-white/5 dark:text-marfil/60"><?= e($v['etiqueta']) ?></span>
                                <?php endif; ?>
                                <?php if ($v['version']?->tono !== null): ?>
                                    <?php /* El cambio de tonalidad vive aquí, pegado a la
                                            letra que transpone, en vez de en una tarjeta
                                            aparte de la barra lateral. */ ?>
                                    <div class="ml-auto flex items-center gap-1.5"
                                         data-modulo="transponer-canto" data-version="<?= e($v['clave']) ?>"
                                         data-contenedor-letra="letra-canto-<?= e($v['clave']) ?>" data-tono-original="<?= e($v['version']->tono) ?>">
                                        <span class="hidden text-[11px] font-semibold uppercase tracking-wider text-piedra-500 sm:inline dark:text-marfil/50">Tono</span>
                                        <div class="flex items-center gap-0.5 rounded-full border border-piedra-200 bg-white p-0.5 dark:border-white/15 dark:bg-white/5">
                                            <button type="button" data-accion="bajar" aria-label="Bajar un semitono" title="Bajar un semitono"
                                                    class="flex size-7 items-center justify-center rounded-full text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">−</button>
                                            <span class="min-w-8 text-center font-acorde text-sm font-bold text-oro-700 dark:text-oro-300" data-tono-mostrado><?= e($v['version']->tono) ?></span>
                                            <button type="button" data-accion="subir" aria-label="Subir un semitono" title="Subir un semitono"
                                                    class="flex size-7 items-center justify-center rounded-full text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">+</button>
                                            <button type="button" data-accion="reiniciar" hidden
                                                    class="rounded-full px-2 py-1 text-[11px] font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:text-oro-300 dark:hover:bg-white/10">Original</button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="p-6">
                                <?php if ($v['letra'] !== null): ?>
                                    <?php /* data-letra-canto activa el estilo de acorde
                                            tocable (ver [data-letra-canto] .acorde en app.css);
                                            data-contenedor-letra es el gancho de JS. */ ?>
                                    <div id="letra-canto-<?= e($v['clave']) ?>" data-contenedor-letra data-letra-canto
                                         class="overflow-x-auto whitespace-pre font-acorde text-[15px] leading-7 text-carbon dark:text-marfil"><?= $v['letra'] ?></div>
                                <?php else: ?>
                                    <p class="text-carbon/70 dark:text-marfil/70">Este canto todavía no tiene una versión publicada.</p>
                                <?php endif; ?>
                            </div>

                            <?php if ($v['letra'] !== null && $v['diagramas'] !== []): ?>
                                <div class="flex items-center gap-2 border-t border-piedra-100 px-6 py-3 text-xs text-piedra-500 dark:border-white/10 dark:text-marfil/50">
                                    <?= icon('nota-musical', 'size-3.5 text-oro-600 dark:text-oro-300') ?>
                                    Toca cualquier acorde de la letra para ver su diagrama.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Barra lateral -->
            <aside class="space-y-6">
                <!-- Información del autor: no se muestra para autores sin perfil
                     público (p. ej. "Autor anónimo"), que no tienen página propia. -->
                <?php if ($autorPrincipal !== null && $autorPrincipal->esPublico): ?>
                    <div class="rounded-3xl border border-piedra-200/90 bg-white p-5 text-center shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                        <h2 class="font-display font-semibold text-carbon dark:text-marfil">Información del autor</h2>

                        <?php if ($autorPrincipal->foto !== null): ?>
                            <img src="/media/<?= e($autorPrincipal->foto) ?>" alt="<?= e($autorPrincipal->nombre) ?>" class="mx-auto mt-4 size-20 rounded-full object-cover ring-2 ring-piedra-200 dark:ring-white/20">
                        <?php else: ?>
                            <span class="mx-auto mt-4 flex size-20 items-center justify-center rounded-full bg-marino-100 font-display text-2xl font-bold text-marino-600 dark:bg-white/10 dark:text-marfil">
                                <?= e(mb_substr($autorPrincipal->nombre, 0, 1)) ?>
                            </span>
                        <?php endif; ?>

                        <p class="mt-3 flex items-center justify-center gap-1 font-display font-semibold text-carbon dark:text-marfil">
                            <?= e($autorPrincipal->nombre) ?>
                            <?php if ($autorPrincipal->esVerificado): ?>
                                <?= icon('insignia-verificado', 'size-4 text-oro-600 dark:text-oro-300') ?>
                            <?php endif; ?>
                        </p>
                        <?php if ($autorPrincipal->paisNombre !== null): ?>
                            <p class="text-sm text-piedra-500 dark:text-marfil/50"><?= pais_con_bandera($autorPrincipal->paisNombre, $autorPrincipal->paisIso2) ?></p>
                        <?php endif; ?>
                        <p class="mt-2 text-xs text-carbon/60 dark:text-marfil/60">
                            <?= $totalCantosAutor === 1 ? '1 canto publicado' : $totalCantosAutor . ' cantos publicados' ?>
                        </p>

                        <a href="<?= e(route('autores.show', ['slug' => $autorPrincipal->slug])) ?>"
                           class="mt-4 inline-flex items-center gap-1 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 hover:bg-carbon/5 dark:border-white/10 dark:text-oro-300 dark:hover:bg-white/10">
                            Biografía
                        </a>
                    </div>
                <?php endif; ?>

                <!-- Acciones del canto: no dependen de la versión que se esté
                     viendo (enlace, WhatsApp, "me gusta" y PDF son del canto). -->
                <div id="acciones-canto" class="scroll-mt-24 rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                    <h2 class="font-display font-semibold text-carbon dark:text-marfil">Acciones</h2>

                    <div class="mt-3 flex flex-wrap gap-2" data-modulo="compartir" data-url="<?= e($urlCanto) ?>">
                        <button type="button" data-accion="copiar-enlace"
                                class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                            <?= icon('enlace', 'size-4') ?>
                            <span data-etiqueta-copiar>Copiar enlace</span>
                        </button>
                        <a href="<?= e($urlWhatsapp) ?>" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                            <?= icon('compartir', 'size-4') ?>
                            WhatsApp
                        </a>
                        <?php if ($hayLetra): ?>
                            <a href="<?= e(route('cantos.pdf', ['slug' => $canto->slug])) ?>"
                               class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                                <?= icon('descargar', 'size-4') ?>
                                PDF
                            </a>
                        <?php endif; ?>
                    </div>

                    <form action="<?= e(route('cantos.meGusta', ['slug' => $canto->slug])) ?>" method="post"
                          class="mt-3" data-modulo="me-gusta" data-slug="<?= e($canto->slug) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" data-boton-me-gusta
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-full bg-oro-50 px-3.5 py-2 text-sm font-semibold text-oro-700 hover:bg-oro-100 dark:bg-oro-500/10 dark:text-oro-300 dark:hover:bg-oro-500/20">
                            <?= icon('corazon', 'size-4 text-red-500 dark:text-red-400') ?>
                            Me gusta · <?= e((string) $canto->totalMeGusta) ?>
                        </button>
                    </form>
                </div>

                <!-- Apoya esta obra -->
                <div class="rounded-3xl border border-oro-300/40 bg-oro-50 p-5 text-center dark:border-oro-500/20 dark:bg-white/[0.03]">
                    <?= icon('corazon', 'mx-auto size-6 text-oro-600 dark:text-oro-300') ?>
                    <h2 class="mt-2 font-display font-semibold text-marino-700 dark:text-marfil">Apoya esta obra</h2>
                    <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Tu aporte ayuda a que estas letras y acordes sigan disponibles gratis.</p>
                    <a href="#" class="mt-4 inline-flex w-full items-center justify-center rounded-full bg-marino-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
                        Donar a CantaMisa
                    </a>
                </div>

                <?php /* "Escuchar en", tonalidad y acordes son distintos en cada
                         versión, así que se dibujan por versión. La partitura va
                         en medio porque es del canto entero, no de una versión
                         (se guarda sin version_id). */ ?>
                <?php foreach ($versionesVisibles as $v): ?>
                    <!-- Escuchar en -->
                    <div data-panel-version="<?= e($v['clave']) ?>">
                        <div class="rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                            <h2 class="flex items-center gap-2 font-display font-semibold text-carbon dark:text-marfil">
                                <?= icon('nota-musical', 'size-4 text-marino-500 dark:text-oro-300') ?> Escuchar en
                            </h2>

                            <?php if ($v['medios']['youtube'] === null && $v['medios']['spotify'] === null): ?>
                                <p class="mt-3 text-sm text-carbon/60 dark:text-marfil/60">Aún no hay un video o pista para este canto.</p>
                            <?php else: ?>
                                <div class="mt-3 space-y-2" id="reproductores-canto-<?= e($v['clave']) ?>">
                                    <?php foreach ($plataformas as $tipo => $plataforma): ?>
                                        <?php if ($v['medios'][$tipo] === null) {
                                            continue;
                                        } ?>
                                        <?php /* La fachada va justo detrás del botón porque reproductor*.js
                                                 la toma con boton.nextElementSibling. */ ?>
                                        <button type="button" data-reproductor="<?= e($tipo) ?>" data-url="<?= e($v['medios'][$tipo]['url']) ?>"
                                                class="flex w-full items-center gap-2 rounded-lg border border-piedra-200 px-3 py-2.5 text-sm font-semibold text-carbon hover:bg-carbon/5 dark:border-white/10 dark:text-marfil dark:hover:bg-white/10">
                                            <?= icon($plataforma['icono'], 'size-5 shrink-0 ' . $plataforma['color']) ?>
                                            <?= e($plataforma['etiqueta']) ?> — Reproducir
                                        </button>
                                        <div class="hidden w-full overflow-hidden rounded-lg <?= $plataforma['alto'] ?>" data-contenedor="<?= e($tipo) ?>"></div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Partitura: es del canto, no de una versión, así que se
                     muestra una sola vez. -->
                <div class="rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                    <h2 class="font-display font-semibold text-carbon dark:text-marfil">Partitura</h2>
                    <?php if ($medios['partitura_pdf'] !== null): ?>
                        <a href="<?= e($medios['partitura_pdf']['url']) ?>" target="_blank" rel="noopener"
                           class="mt-3 inline-flex items-center gap-2 rounded-lg border border-piedra-200 px-3 py-2.5 text-sm font-semibold text-marino-600 hover:bg-carbon/5 dark:border-white/10 dark:text-oro-300 dark:hover:bg-white/10">
                            Ver partitura en PDF
                        </a>
                    <?php else: ?>
                        <p class="mt-3 text-sm text-carbon/60 dark:text-marfil/60">Este canto aún no tiene partitura en PDF.</p>
                    <?php endif; ?>
                </div>

                <?php foreach ($versionesVisibles as $v): ?>
                    <!-- Acordes del canto -->
                    <?php if ($v['diagramas'] !== []): ?>
                        <div data-panel-version="<?= e($v['clave']) ?>">
                            <div class="rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Acordes del canto</h2>
                                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Toca un acorde para verlo más grande.</p>
                                <ul class="mt-3 grid grid-cols-3 gap-3">
                                    <?php foreach ($v['diagramas'] as $nombreAcorde => $svg): ?>
                                        <li>
                                            <button type="button" data-abrir-modal-acorde="<?= e($nombreAcorde) ?>"
                                                    class="flex w-full flex-col items-center gap-1 rounded-lg border border-piedra-200 py-2 text-carbon hover:bg-carbon/5 dark:border-white/10 dark:text-marfil dark:hover:bg-white/10">
                                                <?php if ($svg !== null): ?>
                                                    <?= $svg ?>
                                                <?php else: ?>
                                                    <span class="flex size-16 items-center justify-center text-piedra-400">—</span>
                                                <?php endif; ?>
                                                <span class="font-acorde text-xs font-bold text-oro-700 dark:text-oro-300"><?= e($nombreAcorde) ?></span>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </aside>
        </div>
    </div>
</section>

<?php
/** Un <template> por cada acorde de cualquiera de las dos versiones: el modal
 *  es uno solo y compartido entre ellas, así que le basta la unión de las dos
 *  listas (con la original mandando si un acorde aparece en ambas). */
$diagramasVisibles = $diagramas + $diagramasCover;
?>
<?php if ($diagramasVisibles !== []): ?>
    <!-- Una plantilla por acorde: el clic (en la letra o en "Acordes del
         canto") clona la que corresponda dentro del modal — así no hace
         falta ir al servidor para ver el diagrama más grande. -->
    <?php foreach ($diagramasVisibles as $nombreAcorde => $svg): ?>
        <?php $fila = $catalogoAcordes[$nombreAcorde] ?? null; ?>
        <?php $trastes = $fila !== null ? (json_decode((string) $fila['frets'], true) ?? []) : []; ?>
        <template data-plantilla-acorde="<?= e($nombreAcorde) ?>">
            <div class="flex flex-col items-center gap-2 text-center">
                <div class="scale-[2]">
                    <?php if ($svg !== null): ?>
                        <?= $svg ?>
                    <?php else: ?>
                        <span class="flex size-16 items-center justify-center text-sm text-piedra-400">Sin diagrama</span>
                    <?php endif; ?>
                </div>
                <p class="mt-3 font-acorde text-3xl font-bold text-oro-700 dark:text-oro-300"><?= e($nombreAcorde) ?></p>
                <?php if ($fila !== null): ?>
                    <span class="inline-block rounded-full bg-marino-50 px-3 py-1 text-xs font-semibold text-marino-600 dark:bg-white/10 dark:text-marfil/70"><?= e($fila['calidad']) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($fila !== null): ?>
                <dl class="mt-6 space-y-4 text-left">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Notas</dt>
                        <dd class="mt-0.5 text-carbon dark:text-marfil"><?= e($fila['notas']) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Fórmula</dt>
                        <dd class="mt-0.5 font-acorde text-carbon dark:text-marfil"><?= e($fila['formula']) ?></dd>
                    </div>
                    <?php if (!empty($fila['teoria_musical'])): ?>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Teoría musical</dt>
                            <dd class="mt-0.5 text-sm text-carbon/80 dark:text-marfil/80"><?= e($fila['teoria_musical']) ?></dd>
                        </div>
                    <?php endif; ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Digitación — traste por cuerda</dt>
                        <dd class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-6">
                            <?php foreach ($etiquetasCuerdas as $i => $etiqueta): ?>
                                <?php $t = $trastes[$i] ?? null; ?>
                                <div class="rounded-lg border border-piedra-200 p-2 text-center dark:border-white/10">
                                    <p class="text-[10px] font-semibold text-piedra-500 dark:text-marfil/50"><?= e($etiqueta) ?></p>
                                    <p class="mt-0.5 font-acorde font-bold text-carbon dark:text-marfil"><?= $t === null ? '×' : ($t === 0 ? 'al aire' : e((string) $t)) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Cejilla / traste base</dt>
                        <dd class="mt-0.5 text-carbon dark:text-marfil">
                            <?= (int) $fila['traste_base'] > 1
                                ? 'Diagrama desde el traste ' . e((string) $fila['traste_base']) . ' (número dorado junto al diapasón)'
                                : 'Posición abierta — empieza en el traste 1' ?>
                        </dd>
                    </div>
                </dl>
            <?php endif; ?>
        </template>
    <?php endforeach; ?>

    <dialog id="modal-acorde-canto" data-modal-acorde class="m-auto max-h-[85vh] w-full max-w-md overflow-y-auto rounded-2xl border border-piedra-200 bg-white p-6 text-carbon backdrop:bg-carbon/40 dark:border-white/10 dark:bg-marino-900 dark:text-marfil">
        <div class="flex justify-end">
            <button type="button" data-cerrar-modal aria-label="Cerrar"
                    class="flex size-8 items-center justify-center rounded-full text-carbon/60 hover:bg-carbon/5 dark:text-marfil/60 dark:hover:bg-white/10">
                ✕
            </button>
        </div>
        <div data-modal-contenido></div>
    </dialog>
<?php endif; ?>

<script src="/assets/js/features/pestanas-version.js"></script>
<script src="/assets/js/features/reproductores.js"></script>
<script src="/assets/js/features/compartir.js"></script>
<script src="/assets/js/features/me-gusta.js"></script>
<script src="/assets/js/features/transponer-canto.js"></script>
<script src="/assets/js/features/modal-acorde-canto.js"></script>
