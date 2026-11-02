<?php
/**
 * @var array<string, mixed> $parroquia
 * @var array<int, array<string, mixed>> $horarios
 * @var array<int, array<string, mixed>> $imagenes
 */
$diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
$horariosPorDia = [];
foreach ($horarios as $horario) {
    $horariosPorDia[(int) $horario['dia_semana']][] = $horario;
}
?>
<section class="relative isolate overflow-hidden bg-marino-900">
    <?php if ($parroquia['portada'] !== null): ?>
        <img src="<?= e(route('media.mostrar', ['ulid' => $parroquia['portada']])) ?>" alt=""
             class="absolute inset-0 -z-20 h-full w-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-marino-900/90 via-marino-900/50 to-marino-900/30"></div>
    <?php endif; ?>

    <div class="mx-auto max-w-4xl px-4 py-16 md:px-6 md:py-24">
        <h1 class="font-display text-3xl font-bold text-white md:text-4xl"><?= e($parroquia['nombre']) ?></h1>
        <?php if ($parroquia['diocesis'] !== null): ?>
            <p class="mt-2 text-white/80"><?= e($parroquia['diocesis']) ?></p>
        <?php endif; ?>
        <?php if ($parroquia['direccion'] !== null || $parroquia['pais_nombre'] !== null): ?>
            <p class="mt-3 text-sm text-white/70">
                <?= e($parroquia['direccion'] ?? '') ?><?= $parroquia['direccion'] !== null && $parroquia['pais_nombre'] !== null ? ' · ' : '' ?><?= $parroquia['pais_nombre'] !== null ? pais_con_bandera($parroquia['pais_nombre'], $parroquia['pais_iso2'], 'h-3.5 w-5 inline-block') : '' ?>
            </p>
        <?php endif; ?>
    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-10 md:px-6">
    <?php if ($parroquia['telefono'] !== null || $parroquia['email'] !== null || $parroquia['sitio_web'] !== null): ?>
        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-carbon/70 dark:text-marfil/70">
            <?php if ($parroquia['telefono'] !== null): ?>
                <span><?= e($parroquia['telefono']) ?></span>
            <?php endif; ?>
            <?php if ($parroquia['email'] !== null): ?>
                <a href="mailto:<?= e($parroquia['email']) ?>" class="font-semibold text-marino-600 hover:underline dark:text-oro-300"><?= e($parroquia['email']) ?></a>
            <?php endif; ?>
            <?php if ($parroquia['sitio_web'] !== null): ?>
                <a href="<?= e($parroquia['sitio_web']) ?>" target="_blank" rel="noopener" class="font-semibold text-marino-600 hover:underline dark:text-oro-300">Sitio web</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($horarios !== []): ?>
        <div class="mt-10">
            <h2 class="font-display text-xl font-bold text-marino-700 dark:text-marfil">Horarios de misa</h2>
            <ul class="mt-4 divide-y divide-piedra-200 border-y border-piedra-200 dark:divide-white/10 dark:border-white/10">
                <?php foreach ($horariosPorDia as $dia => $horariosDelDia): ?>
                    <li class="flex flex-col gap-1 py-3 sm:flex-row sm:items-baseline sm:gap-6">
                        <span class="w-28 shrink-0 font-display font-semibold text-carbon dark:text-marfil"><?= e($diasSemana[$dia] ?? '') ?></span>
                        <span class="flex flex-1 flex-wrap gap-x-5 gap-y-1 text-sm text-carbon/70 dark:text-marfil/70">
                            <?php foreach ($horariosDelDia as $horario): ?>
                                <span>
                                    <strong class="text-carbon dark:text-marfil"><?= e(substr((string) $horario['hora'], 0, 5)) ?></strong>
                                    <?= e($horario['tipo']) ?><?= $horario['notas'] !== null ? ' — ' . e($horario['notas']) : '' ?>
                                </span>
                            <?php endforeach; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($parroquia['descripcion'] !== null): ?>
        <div class="prosa-cantamisa mt-10 text-carbon/80 dark:text-marfil/80">
            <?= \CantaMisa\Support\SanitizadorHtml::limpiar($parroquia['descripcion']) ?>
        </div>
    <?php endif; ?>

    <?php if ($parroquia['sacramentos'] !== null): ?>
        <div class="mt-10">
            <h2 class="font-display text-xl font-bold text-marino-700 dark:text-marfil">Sacramentos</h2>
            <div class="prosa-cantamisa mt-4 text-carbon/80 dark:text-marfil/80">
                <?= \CantaMisa\Support\SanitizadorHtml::limpiar($parroquia['sacramentos']) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($parroquia['actividades'] !== null): ?>
        <div class="mt-10">
            <h2 class="font-display text-xl font-bold text-marino-700 dark:text-marfil">Actividades</h2>
            <div class="prosa-cantamisa mt-4 text-carbon/80 dark:text-marfil/80">
                <?= \CantaMisa\Support\SanitizadorHtml::limpiar($parroquia['actividades']) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($imagenes !== []): ?>
        <div class="mt-10">
            <h2 class="font-display text-xl font-bold text-marino-700 dark:text-marfil">Galería</h2>
            <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <?php foreach ($imagenes as $imagen): ?>
                    <li class="aspect-square overflow-hidden rounded-xl bg-piedra-100 dark:bg-white/5">
                        <img src="<?= e(route('media.mostrar', ['ulid' => $imagen['archivo']])) ?>" alt=""
                             class="h-full w-full object-cover" loading="lazy">
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</section>
