<?php
/**
 * @var array<string, mixed>|null $parroquia null cuando es "nueva parroquia"
 * @var array<int, array<string, mixed>> $horarios
 * @var array<int, array<string, mixed>> $imagenes
 * @var array<int, array<string, mixed>> $paises
 * @var array<int, string> $estados
 */
$esEdicion = $parroquia !== null;
$clasesCampo = 'w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
$etiquetasEstado = ['borrador' => 'Borrador', 'publicado' => 'Publicado'];
$diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
?>
<a href="<?= e(route('admin.parroquias.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
    <?= icon('chevron-derecha', 'size-4 rotate-180') ?> Volver a parroquias
</a>

<h1 class="mt-3 font-display text-2xl font-bold text-marino-700 dark:text-marfil">
    <?= $esEdicion ? 'Editar parroquia' : 'Nueva parroquia' ?>
</h1>
<?php if ($esEdicion && $parroquia['estado'] === 'publicado'): ?>
    <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">
        Publicada en <a href="<?= e(route('parroquias.show', ['slug' => $parroquia['slug']])) ?>" target="_blank" rel="noopener" class="font-semibold text-marino-600 hover:underline dark:text-oro-300">cantamisa.com/<?= e($parroquia['slug']) ?></a>
    </p>
<?php endif; ?>

<form action="<?= e($esEdicion ? route('admin.parroquias.actualizar', ['id' => $parroquia['id']]) : route('admin.parroquias.guardar')) ?>"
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
                     src="<?= $esEdicion && $parroquia['portada'] !== null ? e(route('media.mostrar', ['ulid' => $parroquia['portada']])) : '' ?>"
                     alt="" class="size-full object-cover <?= $esEdicion && $parroquia['portada'] !== null ? '' : 'hidden' ?>">
                <span data-marcador-vacio class="text-piedra-400 <?= $esEdicion && $parroquia['portada'] !== null ? 'hidden' : '' ?>">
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
            <label for="nombre" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Nombre</label>
            <input type="text" id="nombre" name="nombre" required value="<?= e($parroquia['nombre'] ?? '') ?>"
                   placeholder="Ej: Parroquia Cristo Resucitado" class="<?= e($clasesCampo) ?>">
            <?php if ($esEdicion): ?>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Cambiar el nombre genera una nueva URL si el slug anterior ya no coincide.</p>
            <?php endif; ?>
        </div>
        <div>
            <label for="diocesis" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Diócesis</label>
            <input type="text" id="diocesis" name="diocesis" value="<?= e($parroquia['diocesis'] ?? '') ?>" class="<?= e($clasesCampo) ?>">
        </div>
    </div>

    <div>
        <label for="direccion" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Dirección</label>
        <input type="text" id="direccion" name="direccion" value="<?= e($parroquia['direccion'] ?? '') ?>" class="<?= e($clasesCampo) ?>">
    </div>

    <div>
        <label for="pais_id" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">País</label>
        <?= selector_pais($paises, 'pais_id', 'pais_id', isset($parroquia['pais_id']) ? (int) $parroquia['pais_id'] : null) ?>
    </div>

    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label for="telefono" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Teléfono</label>
            <input type="text" id="telefono" name="telefono" value="<?= e($parroquia['telefono'] ?? '') ?>" class="<?= e($clasesCampo) ?>">
        </div>
        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Correo</label>
            <input type="email" id="email" name="email" value="<?= e($parroquia['email'] ?? '') ?>" class="<?= e($clasesCampo) ?>">
        </div>
        <div>
            <label for="sitio_web" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Sitio web</label>
            <input type="url" id="sitio_web" name="sitio_web" value="<?= e($parroquia['sitio_web'] ?? '') ?>" placeholder="https://…" class="<?= e($clasesCampo) ?>">
        </div>
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Sobre la parroquia</label>
        <div data-modulo="editor-biografia" data-placeholder="Historia, misión, cómo llegar…">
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
            <div data-editor-contenido class="editor-biografia-contenido prosa-cantamisa min-h-[8rem] rounded-b-lg border border-piedra-200 bg-white px-4 py-3 dark:border-white/15 dark:bg-white/5"></div>
            <textarea data-editor-campo name="descripcion" class="hidden"><?= $parroquia['descripcion'] ?? '' ?></textarea>
        </div>
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Sacramentos</label>
        <div data-modulo="editor-biografia" data-placeholder="Bautizos, confirmaciones, matrimonios, requisitos, contacto…">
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
            <div data-editor-contenido class="editor-biografia-contenido prosa-cantamisa min-h-[8rem] rounded-b-lg border border-piedra-200 bg-white px-4 py-3 dark:border-white/15 dark:bg-white/5"></div>
            <textarea data-editor-campo name="sacramentos" class="hidden"><?= $parroquia['sacramentos'] ?? '' ?></textarea>
        </div>
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Actividades</label>
        <div data-modulo="editor-biografia" data-placeholder="Grupos, pastorales, retiros, catequesis…">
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
            <div data-editor-contenido class="editor-biografia-contenido prosa-cantamisa min-h-[8rem] rounded-b-lg border border-piedra-200 bg-white px-4 py-3 dark:border-white/15 dark:bg-white/5"></div>
            <textarea data-editor-campo name="actividades" class="hidden"><?= $parroquia['actividades'] ?? '' ?></textarea>
        </div>
    </div>

    <div>
        <label for="estado" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Estado</label>
        <select id="estado" name="estado" class="w-48 <?= e($clasesCampo) ?>">
            <?php foreach ($estados as $valor): ?>
                <option value="<?= e($valor) ?>" <?= ($parroquia['estado'] ?? 'borrador') === $valor ? 'selected' : '' ?>>
                    <?= e($etiquetasEstado[$valor] ?? ucfirst($valor)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Solo lo publicado se ve en su URL pública.</p>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
            <?= $esEdicion ? 'Guardar cambios' : 'Crear parroquia' ?>
        </button>
        <a href="<?= e(route('admin.parroquias.index')) ?>" class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>
    </div>
</form>

<?php if ($esEdicion): ?>
    <div class="mt-10 max-w-2xl border-t border-piedra-200 pt-8 dark:border-white/10">
        <h2 class="font-display font-semibold text-carbon dark:text-marfil">Horarios de misa</h2>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Misas, confesiones, adoración — lo que la parroquia quiera publicar con horario fijo.</p>

        <?php if ($horarios !== []): ?>
            <ul class="mt-4 divide-y divide-piedra-200 dark:divide-white/10">
                <?php foreach ($horarios as $horario): ?>
                    <li class="flex items-center gap-4 py-2.5">
                        <span class="w-24 shrink-0 text-sm font-semibold text-carbon dark:text-marfil"><?= e($diasSemana[(int) $horario['dia_semana']] ?? '') ?></span>
                        <span class="w-16 shrink-0 text-sm text-carbon/70 dark:text-marfil/70"><?= e(substr((string) $horario['hora'], 0, 5)) ?></span>
                        <span class="min-w-0 flex-1 text-sm text-carbon/70 dark:text-marfil/70">
                            <?= e($horario['tipo']) ?><?= $horario['notas'] !== null ? ' — ' . e($horario['notas']) : '' ?>
                        </span>
                        <form action="<?= e(route('admin.parroquias.horarios.eliminar', ['id' => $parroquia['id'], 'horarioId' => $horario['id']])) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="shrink-0 text-sm font-semibold text-lit-rojo hover:underline">Eliminar</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="<?= e(route('admin.parroquias.horarios.guardar', ['id' => $parroquia['id']])) ?>" method="post" class="mt-4 flex flex-wrap items-end gap-3">
            <?= csrf_field() ?>
            <div>
                <label for="dia_semana" class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50">Día</label>
                <select id="dia_semana" name="dia_semana" class="rounded-lg border border-piedra-200 bg-white px-3 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    <?php foreach ($diasSemana as $valor => $etiqueta): ?>
                        <option value="<?= e((string) $valor) ?>"><?= e($etiqueta) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="hora" class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50">Hora</label>
                <input type="time" id="hora" name="hora" required class="rounded-lg border border-piedra-200 bg-white px-3 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            </div>
            <div class="min-w-[9rem] flex-1">
                <label for="tipo" class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50">Tipo</label>
                <input type="text" id="tipo" name="tipo" required placeholder="Misa dominical" class="w-full rounded-lg border border-piedra-200 bg-white px-3 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            </div>
            <div class="min-w-[9rem] flex-1">
                <label for="notas" class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50">Notas (opcional)</label>
                <input type="text" id="notas" name="notas" placeholder="En inglés, con coro…" class="w-full rounded-lg border border-piedra-200 bg-white px-3 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            </div>
            <button type="submit" class="shrink-0 rounded-full bg-marino-600 px-5 py-2 text-sm font-semibold text-white hover:bg-marino-700">Agregar</button>
        </form>
    </div>

    <div class="mt-10 max-w-2xl border-t border-piedra-200 pt-8 dark:border-white/10">
        <h2 class="font-display font-semibold text-carbon dark:text-marfil">Galería de fotos</h2>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Se muestran en la página pública de la parroquia.</p>

        <?php if ($imagenes !== []): ?>
            <ul class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-6">
                <?php foreach ($imagenes as $imagen): ?>
                    <li class="group relative size-20 shrink-0">
                        <img src="<?= e(route('media.mostrar', ['ulid' => $imagen['archivo']])) ?>" alt=""
                             class="size-20 rounded-lg border border-piedra-200 object-cover dark:border-white/10">
                        <form action="<?= e(route('admin.parroquias.imagenes.eliminar', ['id' => $parroquia['id'], 'imagenId' => $imagen['id']])) ?>" method="post"
                              onsubmit="return confirm('¿Eliminar esta foto?');"
                              class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/50 opacity-0 transition-opacity group-hover:opacity-100">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="flex size-7 items-center justify-center rounded-full bg-white/90 text-lit-rojo" aria-label="Eliminar foto">
                                <?= icon('x', 'size-3.5') ?>
                            </button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form action="<?= e(route('admin.parroquias.imagenes.guardar', ['id' => $parroquia['id']])) ?>" method="post" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
            <?= csrf_field() ?>
            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" required
                   class="block text-sm text-carbon file:mr-4 file:rounded-full file:border-0 file:bg-marino-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-marino-600 hover:file:bg-marino-100 dark:text-marfil dark:file:bg-white/10 dark:file:text-marfil/70">
            <button type="submit" class="shrink-0 rounded-full bg-marino-600 px-5 py-2 text-sm font-semibold text-white hover:bg-marino-700">Agregar foto</button>
        </form>
    </div>
<?php endif; ?>

<script src="/assets/js/features/subida-foto.js"></script>
<script src="/assets/js/vendor/tiptap-2/tiptap.bundle.js"></script>
<script src="/assets/js/features/editor-biografia.js"></script>
<script src="/assets/js/features/select-bandera.js"></script>
