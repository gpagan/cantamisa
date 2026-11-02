<?php
/**
 * @var array{tiempoId: ?int, semana: string} $configuracion
 * @var array<int, array<string, mixed>> $tiempos
 */
$clasesCampo = 'w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
?>
<h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Portada del inicio</h1>
<p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
    Controla el aviso del hero de la página principal: «Estás en <em>Tiempo Ordinario</em> · <em>Semana 26</em>».
    El nombre y el color del badge salen del tiempo litúrgico que elijas de la lista (tabla <code>tiempos_liturgicos</code>);
    la semana es texto libre porque todavía no calculamos el calendario litúrgico automáticamente.
</p>

<form action="<?= e(route('admin.inicio.actualizar')) ?>" method="post" class="mt-6 max-w-md space-y-5">
    <?= csrf_field() ?>

    <div>
        <label for="tiempo_id" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Tiempo litúrgico actual</label>
        <select id="tiempo_id" name="tiempo_id" class="<?= e($clasesCampo) ?>" data-vista-previa-select>
            <option value="" data-nombre="Tiempo Ordinario" data-color="verde">— Sin elegir (se muestra "Tiempo Ordinario" por defecto) —</option>
            <?php foreach ($tiempos as $tiempo): ?>
                <option value="<?= e((string) $tiempo['id']) ?>" data-nombre="<?= e($tiempo['nombre']) ?>" data-color="<?= e($tiempo['color']) ?>"
                        <?= $configuracion['tiempoId'] === (int) $tiempo['id'] ? 'selected' : '' ?>>
                    <?= e($tiempo['nombre']) ?> (<?= e($tiempo['color']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($tiempos === []): ?>
            <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Todavía no hay tiempos litúrgicos creados.</p>
        <?php endif; ?>
    </div>

    <div>
        <label for="semana" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Semana / momento</label>
        <input type="text" id="semana" name="semana" value="<?= e($configuracion['semana']) ?>"
               placeholder="Ej: Semana 26, Octava de Pascua, III Domingo de Adviento…"
               class="<?= e($clasesCampo) ?>" data-vista-previa-semana>
    </div>

    <div class="rounded-xl bg-marino-900 px-4 py-3">
        <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-marfil/50">Vista previa</p>
        <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1 text-xs font-semibold text-white">
            <span class="size-2 rounded-full bg-lit-verde" data-vista-previa-color></span>
            <span data-vista-previa-texto>Estás en…</span>
        </span>
    </div>

    <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
        Guardar cambios
    </button>
</form>

<script src="/assets/js/features/vista-previa-inicio.js"></script>
