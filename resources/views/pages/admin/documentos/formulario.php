<?php
/**
 * @var array<string, mixed>|null $documento null cuando es "nuevo documento"
 */
$esEdicion = $documento !== null;
$clasesCampo = 'w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
?>
<h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
    <?= $esEdicion ? 'Editar documento' : 'Nuevo documento' ?>
</h1>

<form action="<?= e($esEdicion ? route('admin.documentos.actualizar', ['id' => $documento['id']]) : route('admin.documentos.guardar')) ?>"
      method="post" enctype="multipart/form-data" class="mt-6 max-w-2xl space-y-5">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div>
        <label for="titulo" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Título</label>
        <input type="text" id="titulo" name="titulo" required value="<?= e($documento['titulo'] ?? '') ?>"
               placeholder="Ej: Sacrosanctum Concilium" class="<?= e($clasesCampo) ?>">
    </div>

    <div>
        <label for="descripcion" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="500"
                  placeholder="Una o dos frases sobre el documento — se muestra en /documentos y en el inicio."
                  class="<?= e($clasesCampo) ?>"><?= e($documento['descripcion'] ?? '') ?></textarea>
    </div>

    <div>
        <label for="archivo" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Archivo</label>
        <input type="file" id="archivo" name="archivo" <?= $esEdicion ? '' : 'required' ?>
               accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation"
               class="block w-full text-sm text-carbon file:mr-4 file:rounded-full file:border-0 file:bg-marino-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-marino-600 hover:file:bg-marino-100 dark:text-marfil dark:file:bg-white/10 dark:file:text-marfil/70">
        <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/50">PDF, Word, Excel o PowerPoint — máximo 25 MB.</p>
        <?php if ($esEdicion): ?>
            <p class="mt-2 text-sm">
                <a href="<?= e(route('media.mostrar', ['ulid' => $documento['archivo']])) ?>" target="_blank" rel="noopener"
                   class="font-semibold text-marino-600 hover:underline dark:text-oro-300">Ver archivo actual</a>
                <span class="text-piedra-500 dark:text-marfil/50"> — subí uno nuevo para reemplazarlo.</span>
            </p>
        <?php endif; ?>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
            <?= $esEdicion ? 'Guardar cambios' : 'Cargar documento' ?>
        </button>
        <a href="<?= e(route('admin.documentos.index')) ?>" class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>
    </div>
</form>
