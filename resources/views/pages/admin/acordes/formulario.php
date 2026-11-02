<?php
/**
 * @var array<string, mixed>|null $acorde null cuando es "nuevo acorde"
 * @var ?string $diagrama
 */
$esEdicion = $acorde !== null;
$trastes = $acorde['frets'] ?? [null, null, null, null, null, null];
$etiquetasCuerdas = [
    'cuerda_6' => '6ª — Mi grave',
    'cuerda_5' => '5ª — La',
    'cuerda_4' => '4ª — Re',
    'cuerda_3' => '3ª — Sol',
    'cuerda_2' => '2ª — Si',
    'cuerda_1' => '1ª — Mi agudo',
];
$clasesCampo = 'w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= e(route('admin.acordes.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
            <?= icon('chevron-derecha', 'size-3.5 rotate-180') ?>
            Volver a acordes
        </a>
        <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Contenido</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl">
            <?= $esEdicion ? 'Editar acorde' : 'Nuevo acorde' ?>
        </h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">
            <?= $esEdicion ? 'Actualizá la digitación, notas, fórmula y teoría musical.' : 'Creá un nuevo acorde con su diagrama automático.' ?>
        </p>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-[1fr_320px]">
    <!-- Formulario -->
    <form action="<?= e($esEdicion ? route('admin.acordes.actualizar', ['id' => $acorde['id']]) : route('admin.acordes.guardar')) ?>"
          method="post" class="space-y-6" data-modulo="acorde-editor">
        <?= csrf_field() ?>
        <?php if ($esEdicion): ?>
            <input type="hidden" name="_method" value="PUT">
        <?php endif; ?>

        <!-- Datos del acorde -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('etiqueta', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Datos del acorde</h2>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2">
                <div>
                    <label for="nombre_canonico" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Nombre</label>
                    <input type="text" id="nombre_canonico" name="nombre_canonico" required maxlength="10" value="<?= e($acorde['nombre_canonico'] ?? '') ?>"
                           placeholder="Ej: D, Em, G7, Cmaj7"
                           class="<?= e($clasesCampo) ?> font-acorde">
                </div>
                <div>
                    <label for="traste_base" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Cejilla / traste base</label>
                    <input type="number" id="traste_base" name="traste_base" min="1" max="15" required value="<?= e((string) ($acorde['traste_base'] ?? 1)) ?>"
                           class="<?= e($clasesCampo) ?>">
                </div>
                <div class="sm:col-span-2">
                    <label for="calidad" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Calidad</label>
                    <input type="text" id="calidad" name="calidad" list="calidades" required value="<?= e($acorde['calidad'] ?? '') ?>"
                           placeholder="Mayor, Menor, Séptima dominante..."
                           class="<?= e($clasesCampo) ?>">
                    <datalist id="calidades">
                        <option value="Mayor">
                        <option value="Menor">
                        <option value="Séptima dominante">
                        <option value="Séptima mayor">
                        <option value="Séptima menor">
                        <option value="Disminuido">
                        <option value="Aumentado">
                        <option value="Sus2">
                        <option value="Sus4">
                        <option value="Add9">
                        <option value="Novena">
                    </datalist>
                </div>
                <div>
                    <label for="notas" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Notas</label>
                    <input type="text" id="notas" name="notas" required value="<?= e($acorde['notas'] ?? '') ?>" placeholder="Ej: Re, Fa#, La"
                           class="<?= e($clasesCampo) ?>">
                </div>
                <div>
                    <label for="formula" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Fórmula</label>
                    <input type="text" id="formula" name="formula" required value="<?= e($acorde['formula'] ?? '') ?>" placeholder="Ej: 1 - 3 - 5"
                           class="<?= e($clasesCampo) ?> font-acorde">
                </div>
            </div>
        </section>

        <!-- Teoría musical -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('documento', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Teoría musical</h2>
            </div>
            <div class="p-6">
                <label for="teoria_musical" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Descripción</label>
                <textarea id="teoria_musical" name="teoria_musical" rows="4"
                          placeholder="Explicá cómo se construye este acorde, qué intervalos lo conforman o su uso musical."
                          class="<?= e($clasesCampo) ?> min-h-[120px]"><?= e($acorde['teoria_musical'] ?? '') ?></textarea>
            </div>
        </section>

        <!-- Digitación -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('etiqueta', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Digitación</h2>
            </div>
            <div class="p-6">
                <p class="mb-4 text-sm text-carbon/60 dark:text-marfil/60">Indicá el traste por cuerda. Dejalo vacío si está silenciada, o poné <span class="font-semibold">0</span> si es al aire.</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <?php foreach ($etiquetasCuerdas as $campo => $etiqueta): ?>
                        <?php $indice = array_search($campo, array_keys($etiquetasCuerdas), true); ?>
                        <div class="rounded-2xl border border-piedra-100 p-3 text-center dark:border-white/10">
                            <label for="<?= e($campo) ?>" class="mb-2 block text-xs font-semibold text-piedra-500 dark:text-marfil/50"><?= e($etiqueta) ?></label>
                            <input type="text" id="<?= e($campo) ?>" name="<?= e($campo) ?>" maxlength="2" inputmode="numeric"
                                   value="<?= e($trastes[$indice] ?? '') ?>"
                                   class="w-full rounded-xl border border-piedra-200 bg-white px-2 py-2 text-center text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Acciones -->
        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="<?= e(route('admin.acordes.index')) ?>" class="rounded-full px-5 py-2 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 dark:text-marfil/70 dark:hover:bg-white/10">Cancelar</a>
            <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
                <?= $esEdicion ? 'Guardar cambios' : 'Crear acorde' ?>
            </button>
        </div>
    </form>

    <!-- Vista previa -->
    <div class="xl:sticky xl:top-6 xl:self-start">
        <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('ojo', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Vista previa</h2>
            </div>
            <div class="flex flex-col items-center gap-3 p-6 text-center">
                <div class="scale-150 origin-center" data-vista-acorde><?= $diagrama ?? '' ?></div>
                <p class="mt-6 text-xs text-piedra-500 dark:text-marfil/50">El diagrama se actualiza automáticamente al completar los datos.</p>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/features/acorde-editor.js"></script>
