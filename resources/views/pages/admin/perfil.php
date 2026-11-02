<?php
/**
 * @var \CantaMisa\Models\Usuario $usuario
 * @var array<int, array<string, mixed>> $paises
 * @var array<int, array<string, mixed>> $avatares
 * @var bool $guardado
 * @var bool $claveActualizada
 */
$inicialNombre = mb_substr(trim($usuario->nombre), 0, 1);
$inicialApellido = mb_substr(trim($usuario->apellido), 0, 1);
$iniciales = mb_strtoupper(($inicialNombre !== '' ? $inicialNombre : 'A') . ($inicialApellido !== '' ? $inicialApellido : ''));
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Cuenta</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl">Mi perfil</h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Gestioná tu avatar, datos personales y contraseña.</p>
    </div>
</div>

<?php if ($guardado): ?>
    <p role="status"
       class="mb-6 flex items-start gap-2.5 rounded-2xl border border-lit-verde/30 bg-lit-verde/10 px-4 py-3 text-sm font-semibold text-lit-verde dark:border-lit-verde/40 dark:text-[#8FD08F]">
        <?= icon('escudo-check', 'mt-0.5 size-4 shrink-0') ?>
        Tus datos se guardaron correctamente.
    </p>
<?php endif; ?>
<?php if ($claveActualizada): ?>
    <p role="status"
       class="mb-6 flex items-start gap-2.5 rounded-2xl border border-lit-verde/30 bg-lit-verde/10 px-4 py-3 text-sm font-semibold text-lit-verde dark:border-lit-verde/40 dark:text-[#8FD08F]">
        <?= icon('escudo-check', 'mt-0.5 size-4 shrink-0') ?>
        Tu contraseña se actualizó correctamente.
    </p>
<?php endif; ?>

<div class="grid gap-6 xl:grid-cols-[360px_1fr]">
    <!-- Tarjeta de identidad -->
    <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
        <div class="flex flex-col items-center gap-4 p-6 text-center">
            <div class="relative">
                <?php if ($usuario->avatar !== null): ?>
                    <img src="<?= e(route('media.mostrar', ['ulid' => $usuario->avatar])) ?>" alt=""
                         class="size-24 rounded-full border-2 border-marino-100 object-cover dark:border-white/15">
                <?php else: ?>
                    <span class="flex size-24 items-center justify-center rounded-full bg-gradient-to-br from-marino-100 to-piedra-100 font-display text-2xl font-black text-marino-700 dark:from-white/10 dark:to-white/5 dark:text-oro-300">
                        <?= e($iniciales) ?>
                    </span>
                <?php endif; ?>
                <?php if ($avatares !== []): ?>
                    <button type="button" data-abrir-modal-avatar
                            class="absolute -bottom-1 -right-1 flex size-9 items-center justify-center rounded-full border border-piedra-200 bg-white text-marino-600 shadow-sm transition-colors hover:bg-marino-50 dark:border-white/15 dark:bg-marino-900 dark:text-oro-300 dark:hover:bg-white/10"
                            aria-label="Cambiar avatar" title="Cambiar avatar">
                        <?= icon('camara', 'size-4') ?>
                    </button>
                <?php endif; ?>
            </div>
            <div>
                <p class="font-display text-lg font-bold text-carbon dark:text-marfil"><?= e($usuario->nombreCompleto()) ?></p>
                <p class="mt-0.5 text-sm text-carbon/60 dark:text-marfil/60"><?= e($usuario->email) ?></p>
                <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-marino-50 px-3 py-1 text-xs font-semibold capitalize text-marino-700 dark:bg-white/5 dark:text-oro-300">
                    <?= icon('escudo-check', 'size-3.5') ?>
                    <?= e($usuario->rol) ?>
                </span>
            </div>
            <div class="w-full space-y-2 text-left">
                <div class="flex items-center gap-3 rounded-2xl border border-piedra-100 px-3.5 py-2.5 dark:border-white/10">
                    <?= icon('iglesia', 'size-4 text-piedra-400 dark:text-marfil/40') ?>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-piedra-500 dark:text-marfil/50">Parroquia</p>
                        <p class="truncate text-sm font-semibold text-carbon dark:text-marfil"><?= $usuario->parroquia !== null && $usuario->parroquia !== '' ? e($usuario->parroquia) : 'Sin especificar' ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-piedra-100 px-3.5 py-2.5 dark:border-white/10">
                    <?= icon('globo', 'size-4 text-piedra-400 dark:text-marfil/40') ?>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-piedra-500 dark:text-marfil/50">País</p>
                        <p class="truncate text-sm font-semibold text-carbon dark:text-marfil"><?= $usuario->paisNombre !== null && $usuario->paisNombre !== '' ? e($usuario->paisNombre) : 'Prefiero no decirlo' ?></p>
                    </div>
                </div>
            </div>
            <?php if ($avatares === []): ?>
                <p class="text-xs text-piedra-500 dark:text-marfil/50">
                    Sin avatares disponibles. <a href="<?= e(route('admin.avatares.index')) ?>" class="font-semibold text-marino-600 hover:underline dark:text-oro-300">Administrarlos</a>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <!-- Datos personales -->
        <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('perfil', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Datos personales</h2>
            </div>
            <form action="<?= e(route('admin.perfil.actualizar')) ?>" method="post" class="space-y-4 p-6">
                <?= csrf_field() ?>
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
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Correo electrónico</label>
                    <p class="rounded-xl bg-piedra-50 px-3.5 py-2.5 text-sm text-carbon/60 dark:bg-white/5 dark:text-marfil/60"><?= e($usuario->email) ?></p>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">Guardar cambios</button>
                </div>
            </form>
        </div>

        <!-- Cambiar contraseña -->
        <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('llaves', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Cambiar contraseña</h2>
            </div>
            <form action="<?= e(route('admin.perfil.clave')) ?>" method="post" class="space-y-4 p-6">
                <?= csrf_field() ?>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="clave_actual" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Contraseña actual</label>
                        <input type="password" id="clave_actual" name="clave_actual" required
                               class="w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    </div>
                    <div>
                        <label for="clave_nueva" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Contraseña nueva</label>
                        <input type="password" id="clave_nueva" name="clave_nueva" minlength="10" required placeholder="Mínimo 10 caracteres"
                               class="w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">Actualizar contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>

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
                    <form action="<?= e(route('admin.perfil.avatar')) ?>" method="post">
                        <?= csrf_field() ?>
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
