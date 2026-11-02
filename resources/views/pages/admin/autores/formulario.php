<?php
/**
 * @var array<string, mixed>|null $autor null cuando es "nuevo autor"
 * @var array<int, array<string, mixed>> $paises
 */
$esEdicion = $autor !== null;
$enlaces = $autor['enlaces'] ?? [];
$clasesCampo = 'w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= e(route('admin.autores.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
            <?= icon('chevron-derecha', 'size-3.5 rotate-180') ?>
            Volver a autores
        </a>
        <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Contenido</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl">
            <?= $esEdicion ? 'Editar autor' : 'Nuevo autor' ?>
        </h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">
            <?= $esEdicion ? 'Actualizá los datos, biografía, enlaces y visibilidad.' : 'Creá un nuevo autor para asociarlo a cantos.' ?>
        </p>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-[320px_1fr]">
    <!-- Tarjeta lateral: Fotografía -->
    <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
        <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
            <?= icon('camara', 'size-4 text-marino-500 dark:text-oro-300') ?>
            <h2 class="font-display font-semibold text-carbon dark:text-marfil">Fotografía</h2>
        </div>
        <div class="flex flex-col items-center gap-4 p-6 text-center">
            <div data-modulo="subida-foto">
                <div data-zona-soltar
                     class="relative flex size-28 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded-full border-2 border-dashed border-piedra-200 bg-piedra-50 transition-colors hover:border-marino-400 dark:border-white/15 dark:bg-white/5 dark:hover:border-oro-300">
                    <img data-vista-previa
                         src="<?= $esEdicion && $autor['foto'] !== null ? e(route('media.mostrar', ['ulid' => $autor['foto']])) : '' ?>"
                         alt="" class="size-full object-cover <?= $esEdicion && $autor['foto'] !== null ? '' : 'hidden' ?>">
                    <span data-marcador-vacio class="text-piedra-400 dark:text-marfil/40 <?= $esEdicion && $autor['foto'] !== null ? 'hidden' : '' ?>">
                        <?= icon('camara', 'size-7') ?>
                    </span>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                           class="absolute inset-0 size-full cursor-pointer opacity-0">
                </div>
            </div>
            <div>
                <p class="font-display font-semibold text-carbon dark:text-marfil">Foto del autor</p>
                <p class="mt-1 text-sm text-carbon/60 dark:text-marfil/60">Arrastrá o hacé clic para subirla</p>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">JPG, PNG o WEBP · Máx. 5 MB</p>
            </div>
        </div>
    </div>

    <!-- Formulario principal -->
    <form action="<?= e($esEdicion ? route('admin.autores.actualizar', ['id' => $autor['id']]) : route('admin.autores.guardar')) ?>"
          method="post" enctype="multipart/form-data" class="space-y-6">
        <?= csrf_field() ?>
        <?php if ($esEdicion): ?>
            <input type="hidden" name="_method" value="PUT">
        <?php endif; ?>

        <!-- Datos del autor -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('perfil', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Datos del autor</h2>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nombre" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Nombre completo</label>
                    <input type="text" id="nombre" name="nombre" required value="<?= e($autor['nombre'] ?? '') ?>" class="<?= e($clasesCampo) ?>">
                </div>
                <div class="sm:col-span-2">
                    <label for="pais_id" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">País</label>
                    <?= selector_pais($paises, 'pais_id', 'pais_id', isset($autor['pais_id']) ? (int) $autor['pais_id'] : null, 'Sin país') ?>
                </div>
            </div>
        </section>

        <!-- Biografía -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('documento', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Biografía</h2>
            </div>
            <div class="p-6">
                <div data-modulo="editor-biografia">
                    <div class="flex flex-wrap gap-1 rounded-t-xl border border-b-0 border-piedra-200 bg-piedra-50/70 p-1.5 dark:border-white/15 dark:bg-white/[0.02]">
                        <button type="button" data-comando="negrita" class="editor-boton"><strong>N</strong></button>
                        <button type="button" data-comando="cursiva" class="editor-boton"><em>C</em></button>
                        <button type="button" data-comando="tachado" class="editor-boton"><span class="line-through">T</span></button>
                        <span class="mx-1 w-px bg-piedra-200 dark:bg-white/15"></span>
                        <button type="button" data-comando="h2" class="editor-boton">H2</button>
                        <button type="button" data-comando="h3" class="editor-boton">H3</button>
                        <span class="mx-1 w-px bg-piedra-200 dark:bg-white/15"></span>
                        <button type="button" data-comando="lista" class="editor-boton">• Lista</button>
                        <button type="button" data-comando="lista-numerada" class="editor-boton">1. Lista</button>
                        <button type="button" data-comando="cita" class="editor-boton">" Cita</button>
                        <button type="button" data-comando="enlace" class="editor-boton">Enlace</button>
                        <span class="mx-1 w-px bg-piedra-200 dark:bg-white/15"></span>
                        <button type="button" data-comando="deshacer" class="editor-boton">Deshacer</button>
                        <button type="button" data-comando="rehacer" class="editor-boton">Rehacer</button>
                    </div>
                    <div data-editor-contenido class="editor-biografia-contenido prosa-cantamisa rounded-b-xl border border-piedra-200 bg-white px-4 py-3 dark:border-white/15 dark:bg-white/5"></div>
                    <textarea data-editor-campo name="bio" class="hidden"><?= $autor['bio'] ?? '' ?></textarea>
                </div>
            </div>
        </section>

        <!-- Enlaces -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('globo', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Enlaces</h2>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2">
                <div>
                    <label for="sitio_web" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Página web</label>
                    <input type="url" id="sitio_web" name="sitio_web" value="<?= e($autor['sitio_web'] ?? '') ?>" placeholder="https://..."
                           class="<?= e($clasesCampo) ?>">
                </div>
                <div>
                    <label for="youtube" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">YouTube</label>
                    <input type="url" id="youtube" name="youtube" value="<?= e($enlaces['youtube'] ?? '') ?>" placeholder="https://youtube.com/..."
                           class="<?= e($clasesCampo) ?>">
                </div>
                <div>
                    <label for="spotify" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Spotify</label>
                    <input type="url" id="spotify" name="spotify" value="<?= e($enlaces['spotify'] ?? '') ?>" placeholder="https://open.spotify.com/..."
                           class="<?= e($clasesCampo) ?>">
                </div>
                <div>
                    <label for="instagram" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Instagram</label>
                    <input type="url" id="instagram" name="instagram" value="<?= e($enlaces['instagram'] ?? '') ?>" placeholder="https://instagram.com/..."
                           class="<?= e($clasesCampo) ?>">
                </div>
                <div class="sm:col-span-2">
                    <label for="tiktok" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">TikTok</label>
                    <input type="url" id="tiktok" name="tiktok" value="<?= e($enlaces['tiktok'] ?? '') ?>" placeholder="https://tiktok.com/@..."
                           class="<?= e($clasesCampo) ?>">
                </div>
            </div>
        </section>

        <!-- Visibilidad -->
        <section class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('ojo', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Visibilidad</h2>
            </div>
            <div class="flex flex-wrap items-start justify-between gap-4 p-6">
                <div>
                    <p class="font-semibold text-carbon dark:text-marfil">Perfil público</p>
                    <p class="mt-1 text-sm text-carbon/60 dark:text-marfil/60">Si está activado, el autor será visible en la sección pública.</p>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" name="es_publico" value="1" <?= !$esEdicion || (int) ($autor['es_publico'] ?? 1) === 1 ? 'checked' : '' ?>
                           class="peer sr-only">
                    <span class="relative h-6 w-11 rounded-full bg-piedra-200 transition-colors peer-checked:bg-marino-600 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-marino-500/40 dark:bg-white/15"></span>
                    <span class="text-sm font-semibold text-carbon dark:text-marfil">Activado</span>
                </label>
            </div>
        </section>

        <!-- Acciones -->
        <div class="flex flex-wrap items-center justify-end gap-3">
            <a href="<?= e(route('admin.autores.index')) ?>" class="rounded-full px-5 py-2 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 dark:text-marfil/70 dark:hover:bg-white/10">Cancelar</a>
            <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
                <?= $esEdicion ? 'Guardar cambios' : 'Crear autor' ?>
            </button>
        </div>
    </form>
</div>

<script src="/assets/js/features/subida-foto.js"></script>
<script src="/assets/js/vendor/tiptap-2/tiptap.bundle.js"></script>
<script src="/assets/js/features/editor-biografia.js"></script>
<script src="/assets/js/features/select-bandera.js"></script>
