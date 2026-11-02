<?php
/**
 * @var \CantaMisa\Models\Usuario $usuario
 * @var array<int, array<string, mixed>> $paises
 * @var array<int, array<string, mixed>> $avatares
 * @var int $totalCancioneros
 * @var bool $guardado
 */
?>
<section class="mx-auto max-w-6xl px-4 py-10 md:px-6 md:py-14">
    <!-- Hero: identidad del usuario, al estilo del sitio público -->
    <section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
            <div class="relative">
                <?php if ($usuario->avatar !== null): ?>
                    <img src="<?= e(route('media.mostrar', ['ulid' => $usuario->avatar])) ?>" alt=""
                         class="size-24 rounded-full border-2 border-oro-400/60 object-cover shadow-lg shadow-marino-950/40">
                <?php else: ?>
                    <span class="flex size-24 items-center justify-center rounded-full border-2 border-oro-400/60 bg-white/10 font-display text-3xl font-black text-oro-300">
                        <?= e(mb_strtoupper(mb_substr($usuario->nombre, 0, 1))) ?>
                    </span>
                <?php endif; ?>
                <?php if ($avatares !== []): ?>
                    <button type="button" data-abrir-modal-avatar
                            class="absolute -bottom-1 -right-1 flex size-9 items-center justify-center rounded-full bg-oro-500 text-marino-900 shadow-lg transition-transform hover:scale-105"
                            aria-label="Cambiar avatar" title="Cambiar avatar">
                        <?= icon('camara', 'size-4') ?>
                    </button>
                <?php endif; ?>
            </div>

            <div class="min-w-0 flex-1">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-marfil/80">
                    <?= icon('perfil', 'size-3.5') ?>
                    Mi perfil
                </span>
                <h1 class="mt-3 font-display text-3xl font-black leading-tight tracking-tight sm:text-4xl">
                    <?= e($usuario->nombreCompleto()) ?>
                </h1>
                <p class="mt-1 text-sm text-marfil/70"><?= e($usuario->email) ?></p>
                <div class="mt-3 flex flex-wrap items-center gap-2 text-sm text-marfil/70">
                    <?php if ($usuario->parroquia !== null && $usuario->parroquia !== ''): ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1">
                            <?= icon('iglesia', 'size-3.5 text-oro-300') ?>
                            <?= e($usuario->parroquia) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($usuario->paisNombre !== null): ?>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1">
                            <?= icon('globo', 'size-3.5 text-oro-300') ?>
                            <?= e($usuario->paisNombre) ?>
                        </span>
                    <?php endif; ?>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 px-3 py-1">
                        <?= icon('lista', 'size-3.5 text-oro-300') ?>
                        <?= $totalCancioneros === 0 ? 'Sin cancioneros' : ($totalCancioneros === 1 ? '1 cancionero' : $totalCancioneros . ' cancioneros') ?>
                    </span>
                </div>
            </div>
        </div>
    </section>

    <?php if ($guardado): ?>
        <p role="status"
           class="mt-6 flex items-start gap-2.5 rounded-2xl border border-lit-verde/30 bg-lit-verde/10 px-4 py-3 text-sm font-semibold text-lit-verde dark:border-lit-verde/40 dark:text-[#8FD08F]">
            <?= icon('escudo-check', 'mt-0.5 size-4 shrink-0') ?>
            Tus datos se guardaron correctamente.
        </p>
    <?php endif; ?>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
        <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('perfil', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Datos personales</h2>
            </div>
            <form action="<?= e(route('perfil.actualizar')) ?>" method="post" class="space-y-4 p-6">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="PUT">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nombre" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Nombre</label>
                        <input type="text" id="nombre" name="nombre" required value="<?= e($usuario->nombre) ?>"
                               class="w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    </div>
                    <div>
                        <label for="apellido" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Apellido</label>
                        <input type="text" id="apellido" name="apellido" value="<?= e($usuario->apellido) ?>"
                               class="w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Correo electrónico</label>
                    <p class="rounded-xl bg-piedra-50 px-3.5 py-2.5 text-sm text-carbon/60 dark:bg-white/5 dark:text-marfil/60"><?= e($usuario->email) ?></p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="parroquia" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Parroquia</label>
                        <input type="text" id="parroquia" name="parroquia" maxlength="150" value="<?= e($usuario->parroquia ?? '') ?>"
                               placeholder="Ej: Parroquia San José"
                               class="w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    </div>
                    <div>
                        <label for="pais_id" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">País</label>
                        <?= selector_pais($paises, 'pais_id', 'pais_id', $usuario->paisId, 'Prefiero no decirlo') ?>
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">Guardar cambios</button>
                </div>
            </form>
        </div>

        <div class="flex flex-col rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('lista', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Mis cancioneros</h2>
            </div>
            <div class="flex flex-1 flex-col justify-between p-6">
                <p class="text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $totalCancioneros === 0
                        ? 'Aún no has creado ningún cancionero. Organizá los cantos para Misa, Vigilia, Adoración o cualquier celebración y compartilos al instante.'
                        : ($totalCancioneros === 1
                            ? 'Tienes 1 cancionero listo para usar en tus celebraciones.'
                            : 'Tienes ' . $totalCancioneros . ' cancioneros listos para usar en tus celebraciones.') ?>
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <?php if ($totalCancioneros > 0): ?>
                        <a href="<?= e(route('cancioneros.index')) ?>" class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon/80 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                            Ver todos
                            <?= icon('chevron-derecha', 'size-3.5') ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?= e(route('cancioneros.crear')) ?>" class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
                        Crear cancionero
                        <?= icon('chevron-derecha', 'size-3.5') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($avatares !== []): ?>
    <dialog data-modal-avatar class="m-auto max-h-[85vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-piedra-200 bg-white p-6 text-carbon backdrop:bg-carbon/40 dark:border-white/10 dark:bg-marino-900 dark:text-marfil">
        <div class="flex items-center justify-between">
            <h2 class="font-display font-semibold text-carbon dark:text-marfil">Elegí un avatar</h2>
            <button type="button" data-cerrar-modal aria-label="Cerrar"
                    class="flex size-8 items-center justify-center rounded-full text-carbon/60 hover:bg-carbon/5 dark:text-marfil/60 dark:hover:bg-white/10">
                ✕
            </button>
        </div>
        <ul class="mt-5 flex flex-wrap gap-4">
            <?php foreach ($avatares as $avatar): ?>
                <li class="size-20 shrink-0">
                    <form action="<?= e(route('perfil.avatar')) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" name="avatar" value="<?= e((string) $avatar['archivo']) ?>">
                        <button type="submit" class="block size-20 overflow-hidden rounded-full border-2 <?= $usuario->avatar === $avatar['archivo'] ? 'border-marino-600' : 'border-transparent hover:border-piedra-300' ?>">
                            <img src="<?= e(route('media.mostrar', ['ulid' => $avatar['archivo']])) ?>" alt="Avatar"
                                 class="size-20 object-cover">
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </dialog>
<?php endif; ?>

<script src="/assets/js/features/select-bandera.js"></script>
<script src="/assets/js/features/modal-avatar.js"></script>
