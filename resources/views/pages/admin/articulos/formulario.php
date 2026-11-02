<?php
/**
 * @var array<string, mixed>|null $articulo null cuando es "nuevo artículo"
 * @var array<int, string> $estados
 * @var array<int, array<string, mixed>> $categorias
 */
$esEdicion = $articulo !== null;
$clasesCampo = 'w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
$etiquetasEstado = ['borrador' => 'Borrador', 'publicado' => 'Publicado'];
?>
<h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
    <?= $esEdicion ? 'Editar artículo' : 'Nuevo artículo' ?>
</h1>

<form action="<?= e($esEdicion ? route('admin.articulos.actualizar', ['id' => $articulo['id']]) : route('admin.articulos.guardar')) ?>"
      method="post" enctype="multipart/form-data" class="mt-6 max-w-2xl space-y-5">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div>
        <label class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Imagen de portada</label>
        <div data-modulo="subida-foto">
            <div data-zona-soltar
                 class="relative flex aspect-[16/9] w-full max-w-sm cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 border-dashed border-piedra-200 bg-piedra-200/10 transition-colors dark:border-white/15">
                <img data-vista-previa
                     src="<?= $esEdicion && $articulo['portada'] !== null ? e(route('media.mostrar', ['ulid' => $articulo['portada']])) : '' ?>"
                     alt="" class="size-full object-cover <?= $esEdicion && $articulo['portada'] !== null ? '' : 'hidden' ?>">
                <span data-marcador-vacio class="text-piedra-400 <?= $esEdicion && $articulo['portada'] !== null ? 'hidden' : '' ?>">
                    <?= icon('camara', 'size-6') ?>
                </span>
                <input type="file" id="portada" name="portada" accept="image/jpeg,image/png,image/webp"
                       class="absolute inset-0 size-full cursor-pointer opacity-0">
            </div>
            <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/50">Arrastra una imagen aquí o haz clic — JPG, PNG o WEBP, máximo 5 MB.</p>
        </div>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="titulo" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Título</label>
            <input type="text" id="titulo" name="titulo" required value="<?= e($articulo['titulo'] ?? '') ?>"
                   placeholder="Ej: Cinco formas de acompañar el Salmo sin quitarle su lugar"
                   class="<?= e($clasesCampo) ?>">
        </div>

        <div>
            <label for="categoria_id" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Categoría</label>
            <?php if ($categorias === []): ?>
                <p class="text-sm text-piedra-500 dark:text-marfil/50">
                    Todavía no hay categorías. <a href="<?= e(route('admin.categoriasBlog.crear')) ?>" class="font-semibold text-marino-600 hover:underline dark:text-oro-300">Crear una</a>.
                </p>
            <?php else: ?>
                <select id="categoria_id" name="categoria_id" required class="<?= e($clasesCampo) ?>">
                    <option value="">— Elegí una —</option>
                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?= e((string) $categoria['id']) ?>" <?= (int) ($articulo['categoria_id'] ?? 0) === (int) $categoria['id'] ? 'selected' : '' ?>>
                            <?= e($categoria['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">
                    <a href="<?= e(route('admin.categoriasBlog.index')) ?>" class="font-semibold text-marino-600 hover:underline dark:text-oro-300">Gestionar categorías</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <label for="resumen" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Resumen</label>
        <textarea id="resumen" name="resumen" rows="2" maxlength="300"
                  placeholder="Una o dos frases — se muestra en la lista del blog y en la tarjeta del inicio."
                  class="<?= e($clasesCampo) ?>"><?= e($articulo['resumen'] ?? '') ?></textarea>
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Contenido</label>
        <div data-modulo="editor-biografia" data-placeholder="Escribe el artículo…">
            <div class="flex flex-wrap gap-1 rounded-t-lg border border-b-0 border-piedra-200 bg-piedra-200/20 p-1.5 dark:border-white/15 dark:bg-white/5">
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
            <div data-editor-contenido class="editor-biografia-contenido prosa-cantamisa min-h-[16rem] rounded-b-lg border border-piedra-200 bg-white px-4 py-3 dark:border-white/15 dark:bg-white/5"></div>
            <textarea data-editor-campo name="contenido" class="hidden"><?= $articulo['contenido'] ?? '' ?></textarea>
        </div>
    </div>

    <div>
        <label for="estado" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Estado</label>
        <select id="estado" name="estado" class="w-48 <?= e($clasesCampo) ?>">
            <?php foreach ($estados as $valor): ?>
                <option value="<?= e($valor) ?>" <?= ($articulo['estado'] ?? 'borrador') === $valor ? 'selected' : '' ?>>
                    <?= e($etiquetasEstado[$valor] ?? ucfirst($valor)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Solo lo publicado se ve en /blog y en el inicio.</p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
            <?= $esEdicion ? 'Guardar cambios' : 'Crear artículo' ?>
        </button>
        <?php if ($esEdicion && $articulo['estado'] === 'publicado'): ?>
            <a href="<?= e(route('blog.show', ['slug' => $articulo['slug']])) ?>" target="_blank" rel="noopener"
               class="text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">Ver en el sitio</a>
        <?php endif; ?>
        <a href="<?= e(route('admin.articulos.index')) ?>" class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>
    </div>
</form>

<script src="/assets/js/vendor/tiptap-2/tiptap.bundle.js"></script>
<script src="/assets/js/features/editor-biografia.js"></script>
<script src="/assets/js/features/subida-foto.js"></script>
