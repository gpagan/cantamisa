<?php
/**
 * @var array<string, mixed>|null $pais null cuando es "nuevo país"
 */
use CantaMisa\Repositories\PaisRepository;

$esEdicion = $pais !== null;
$codigoActual = strtolower((string) ($pais['codigo_iso2'] ?? ''));
?>

<h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
    <?= $esEdicion ? 'Editar país' : 'Nuevo país' ?>
</h1>

<form action="<?= e($esEdicion ? route('admin.paises.actualizar', ['id' => $pais['id']]) : route('admin.paises.guardar')) ?>"
      method="post" enctype="multipart/form-data" class="mt-6 max-w-2xl space-y-5">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div data-modulo="subida-foto" data-modulo-bandera data-zona-soltar
         class="flex flex-wrap items-center gap-4 rounded-xl border border-piedra-200 p-4 transition-colors dark:border-white/10">
        <div class="relative flex h-8 w-12 shrink-0 items-center justify-center">
            <?= bandera_pais_preview($pais, 'h-8 w-12') ?>
            <?php if (url_bandera_pais($pais) === null): ?>
                <span data-marcador-vacio
                      class="absolute inset-0 inline-flex items-center justify-center rounded-[2px] border border-piedra-200 bg-piedra-200/60 font-acorde text-[10px] font-bold uppercase tracking-tight text-carbon/60 dark:border-white/15 dark:bg-white/10 dark:text-marfil/60">
                    <?= e(strtoupper((string) ($pais['codigo_iso2'] ?? '··'))) ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="min-w-0 flex-1">
            <label for="bandera" class="block text-sm font-semibold text-carbon dark:text-marfil">Bandera</label>
            <input type="file" id="bandera" name="bandera" accept="image/png,image/jpeg,image/webp"
                   class="mt-1 block w-full text-xs text-carbon/70 file:mr-3 file:rounded-full file:border-0 file:bg-marino-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-marino-700 hover:file:bg-marino-100 dark:text-marfil/70 dark:file:bg-white/10 dark:file:text-marfil">
            <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">
                Puedes arrastrar la imagen aquí. Si no subes nada, se usa la bandera del catálogo local
                según el código ISO (o la insignia de código si ese país no tiene SVG).
                La imagen se re-codifica a WebP, se le quitan los metadatos y se guarda fuera del docroot.
            </p>
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="nombre" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Nombre en español</label>
            <input type="text" id="nombre" name="nombre" required value="<?= e((string) ($pais['nombre'] ?? '')) ?>"
                   placeholder="Ej: Honduras, España, República Dominicana…"
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>

        <div>
            <label for="nombre_en" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Nombre en inglés</label>
            <input type="text" id="nombre_en" name="nombre_en" value="<?= e((string) ($pais['nombre_en'] ?? '')) ?>"
                   placeholder="Ej: Honduras, Spain"
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>

        <div>
            <label for="continente" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Continente</label>
            <select id="continente" name="continente"
                    class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                <option value="">— Sin clasificar —</option>
                <?php foreach (PaisRepository::CONTINENTES as $clave): ?>
                    <option value="<?= e($clave) ?>" <?= ($pais['continente'] ?? null) === $clave ? 'selected' : '' ?>>
                        <?= e(continente_etiqueta($clave)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="codigo_iso2" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Código ISO alfa-2</label>
            <input type="text" id="codigo_iso2" name="codigo_iso2" required minlength="2" maxlength="2"
                   value="<?= e(strtoupper((string) ($pais['codigo_iso2'] ?? ''))) ?>" placeholder="HN"
                   pattern="[A-Za-z]{2}" data-campo-iso2 autocomplete="off"
                   class="w-28 rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 font-acorde uppercase text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Dos letras. Define el archivo de la bandera.</p>
        </div>

        <div>
            <label for="codigo_iso3" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Código ISO alfa-3</label>
            <input type="text" id="codigo_iso3" name="codigo_iso3" minlength="3" maxlength="3"
                   value="<?= e(strtoupper((string) ($pais['codigo_iso3'] ?? ''))) ?>" placeholder="HND" pattern="[A-Za-z]{3}"
                   class="w-28 rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 font-acorde uppercase text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Opcional, tres letras.</p>
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm font-semibold text-carbon dark:text-marfil">
        <input type="checkbox" name="es_activo" value="1" <?= !isset($pais['es_activo']) || (int) $pais['es_activo'] === 1 ? 'checked' : '' ?>
               class="size-4 rounded border-piedra-200 text-marino-600 focus:ring-marino-500">
        Activo (aparece en los formularios de registro y perfiles)
    </label>

    <?php if ($esEdicion): ?>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="orden" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Orden dentro del continente</label>
                <input type="number" id="orden" name="orden" min="0" value="<?= e((string) ($pais['orden'] ?? 0)) ?>"
                       class="w-28 rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            </div>

            <div class="flex items-end">
                <label class="flex items-center gap-2 text-sm font-semibold text-carbon dark:text-marfil">
                    <input type="checkbox" name="quitar_bandera" value="1"
                           class="size-4 rounded border-piedra-200 text-lit-rojo focus:ring-lit-rojo">
                    Quitar la bandera subida y volver a la del catálogo
                </label>
            </div>
        </div>

        <p class="rounded-lg bg-marino-50 px-3.5 py-2.5 text-xs text-carbon/70 dark:bg-white/5 dark:text-marfil/70">
            Identificador interno: <span class="font-acorde"><?= e((string) $pais['id']) ?></span> ·
            slug: <span class="font-acorde"><?= e((string) ($pais['slug'] ?? '—')) ?></span> ·
            bandera actual: <span class="font-acorde"><?= $pais['bandera'] !== null ? 'subida por el admin' : 'catálogo local' ?></span>
        </p>
    <?php endif; ?>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
            <?= $esEdicion ? 'Guardar cambios' : 'Crear país' ?>
        </button>
        <a href="<?= e(route('admin.paises.index')) ?>" class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>
    </div>
</form>

<script src="/assets/js/features/subida-foto.js"></script>
<script src="/assets/js/features/bandera-pais.js"></script>
