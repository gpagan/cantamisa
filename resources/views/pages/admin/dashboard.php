<?php
/**
 * @var \CantaMisa\Models\Usuario $usuario
 * @var array{total: int, porPais: array<int, array{pais: string, iso2: ?string, total: int}>, maxPorPais: int} $musicos
 */

// Saludo según la hora del servidor y fecha larga en español, sin depender de
// la extensión intl: dos tablitas y listo.
$hora = (int) date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
$diasSemana = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fechaLarga = ucfirst($diasSemana[(int) date('w')] . ', ' . (int) date('j') . ' de ' . $meses[(int) date('n') - 1] . ' de ' . date('Y'));

$totalPaises = count($musicos['porPais']);

// Accesos rápidos a los módulos que más se tocan día a día.
$accesos = [
    ['href' => route('admin.cantos.index'), 'icono' => 'nota-musical', 'titulo' => 'Cantos', 'detalle' => 'Catálogo, versiones y cola de revisión.'],
    ['href' => route('admin.autores.index'), 'icono' => 'graduacion', 'titulo' => 'Autores', 'detalle' => 'Compositores y sus insignias verificadas.'],
    ['href' => route('admin.acordes.index'), 'icono' => 'afinador', 'titulo' => 'Acordes', 'detalle' => 'Catálogo de cifrados y digitaciones.'],
    ['href' => route('admin.listas.index'), 'icono' => 'lista', 'titulo' => 'Misas sugeridas', 'detalle' => 'Listas de cantos por celebración.'],
    ['href' => route('admin.articulos.index'), 'icono' => 'pluma', 'titulo' => 'Blog', 'detalle' => 'Artículos y noticias de la comunidad.'],
    ['href' => route('admin.inicio.mostrar'), 'icono' => 'pantalla', 'titulo' => 'Portada del inicio', 'detalle' => 'Controla lo que ve quien llega al sitio.'],
];
?>

<!-- HERO: bienvenida con la voz de marca del sitio público -->
<section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
    <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300">
        <?= icon('chispa', 'size-3.5') ?>
        <?= e($fechaLarga) ?>
    </span>

    <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight md:text-4xl">
        <?= e($saludo) ?>, <?= e($usuario->nombre) ?>
    </h1>
    <p class="mt-2 max-w-2xl text-sm text-marfil/70 md:text-base">
        «Que cada acorde sea oración.» Desde aquí cuidas el cantoral: letras fieles al autor,
        acordes verificados y la liturgia de cada día lista para quien la necesite.
    </p>

    <!-- Cifras clave, pegadas al saludo como en el hero del sitio público -->
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="<?= e(route('admin.usuarios.index')) ?>"
           class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 transition-colors hover:bg-white/10">
            <?= icon('perfil', 'size-5 text-oro-300') ?>
            <span>
                <span class="block font-display text-2xl font-bold leading-none"><?= e((string) $musicos['total']) ?></span>
                <span class="mt-1 block text-xs text-marfil/60">Músicos registrados</span>
            </span>
        </a>
        <a href="<?= e(route('admin.paises.index')) ?>"
           class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3 transition-colors hover:bg-white/10">
            <?= icon('globo', 'size-5 text-oro-300') ?>
            <span>
                <span class="block font-display text-2xl font-bold leading-none"><?= e((string) $totalPaises) ?></span>
                <span class="mt-1 block text-xs text-marfil/60"><?= $totalPaises === 1 ? 'País con músicos' : 'Países con músicos' ?></span>
            </span>
        </a>
        <a href="<?= e(route('admin.perfil.mostrar')) ?>"
           class="flex items-center gap-3 rounded-2xl border border-oro-400/40 bg-oro-500/15 px-4 py-3 transition-colors hover:bg-oro-500/25">
            <?= icon('llaves', 'size-5 text-oro-300') ?>
            <span>
                <span class="block text-sm font-semibold leading-none text-oro-200">Mi perfil</span>
                <span class="mt-1 block text-xs text-marfil/60">Datos y contraseña</span>
            </span>
        </a>
    </div>
</section>

<!-- Músicos por país: la misma data del resumen, ahora con barras comparables -->
<section class="mt-6 rounded-3xl border border-piedra-200/90 bg-white p-6 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
    <div class="flex flex-wrap items-center gap-2">
        <?= icon('globo', 'size-4 text-marino-500 dark:text-oro-300') ?>
        <h2 class="font-display font-semibold text-carbon dark:text-marfil">Músicos por país</h2>
        <span class="ml-auto rounded-full bg-piedra-200/60 px-2.5 py-1 text-xs font-semibold text-carbon/70 dark:bg-white/5 dark:text-marfil/60">
            <?= e((string) $musicos['total']) ?> en total
        </span>
    </div>

    <?php if ($musicos['porPais'] === []): ?>
        <p class="mt-4 text-sm text-carbon/60 dark:text-marfil/60">
            Todavía no hay músicos registrados con país asignado.
        </p>
    <?php else: ?>
        <div class="mt-5 space-y-3">
            <?php foreach ($musicos['porPais'] as $fila):
                $porcentaje = max(4, (int) round($fila['total'] / $musicos['maxPorPais'] * 100));
            ?>
                <div class="flex items-center gap-3">
                    <span class="w-32 truncate text-sm font-semibold text-carbon/80 dark:text-marfil/80"><?= e($fila['pais']) ?></span>
                    <div class="h-2 min-w-0 flex-1 overflow-hidden rounded-full bg-piedra-100 dark:bg-white/10">
                        <div class="h-full rounded-full bg-gradient-to-r from-marino-500 to-oro-400" style="width: <?= e((string) $porcentaje) ?>%"></div>
                    </div>
                    <span class="w-10 shrink-0 text-right font-acorde text-sm font-bold text-oro-700 dark:text-oro-300"><?= e((string) $fila['total']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Accesos rápidos a los módulos de trabajo diario -->
<section class="mt-6">
    <h2 class="font-display font-semibold text-carbon dark:text-marfil">Trabajo diario</h2>
    <p class="mt-1 text-sm text-carbon/60 dark:text-marfil/60">Los módulos que más se usan, a un toque de distancia.</p>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($accesos as $acceso): ?>
            <a href="<?= e($acceso['href']) ?>"
               class="group rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs transition-all hover:-translate-y-0.5 hover:shadow-md dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex items-start justify-between gap-3">
                    <span class="flex size-11 items-center justify-center rounded-2xl bg-marino-50 text-marino-600 transition-colors group-hover:bg-marino-600 group-hover:text-white dark:bg-white/5 dark:text-oro-300 dark:group-hover:bg-oro-500/20">
                        <?= icon($acceso['icono'], 'size-5') ?>
                    </span>
                    <?= icon('chevron-derecha', 'size-4 text-piedra-300 transition-transform group-hover:translate-x-0.5 group-hover:text-marino-500 dark:text-marfil/30 dark:group-hover:text-oro-300') ?>
                </div>
                <p class="mt-4 font-display font-semibold text-carbon dark:text-marfil"><?= e($acceso['titulo']) ?></p>
                <p class="mt-1 text-sm text-carbon/60 dark:text-marfil/60"><?= e($acceso['detalle']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>
