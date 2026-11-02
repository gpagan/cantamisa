<?php
/**
 * @var array<string, mixed> $usuarioEditado
 * @var array<int, string> $roles
 * @var array<int, array<string, mixed>> $paises
 * @var array<int, array<string, mixed>> $avatares
 */
$etiquetasRol = [
    'visitante' => 'Visitante', 'miembro' => 'Miembro', 'pro' => 'Pro', 'ministerio' => 'Ministerio',
    'revisor' => 'Revisor', 'editor' => 'Editor', 'admin' => 'Admin',
];
$inicialNombre = mb_substr(trim($usuarioEditado['nombre']), 0, 1);
$inicialApellido = mb_substr(trim($usuarioEditado['apellido']), 0, 1);
$iniciales = mb_strtoupper(($inicialNombre !== '' ? $inicialNombre : 'A') . ($inicialApellido !== '' ? $inicialApellido : ''));
$clasesCampo = 'w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon transition-colors focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <a href="<?= e(route('admin.usuarios.index')) ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
            <?= icon('chevron-derecha', 'size-3.5 rotate-180') ?>
            Volver a usuarios
        </a>
        <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Editar usuario</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl"><?= e(trim($usuarioEditado['nombre'] . ' ' . $usuarioEditado['apellido'])) ?></h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70"><?= e($usuarioEditado['email']) ?></p>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-[320px_1fr]">
    <!-- Tarjeta de identidad -->
    <div class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
        <div class="flex flex-col items-center gap-4 p-6 text-center">
            <div class="relative">
                <?php if ($usuarioEditado['avatar'] !== null): ?>
                    <img src="<?= e(route('media.mostrar', ['ulid' => $usuarioEditado['avatar']])) ?>" alt=""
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
                <p class="font-display font-semibold text-carbon dark:text-marfil"><?= e(trim($usuarioEditado['nombre'] . ' ' . $usuarioEditado['apellido'])) ?></p>
                <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-marino-50 px-3 py-1 text-xs font-semibold capitalize text-marino-700 dark:bg-white/5 dark:text-oro-300">
                    <?= icon('escudo-check', 'size-3.5') ?>
                    <?= e($etiquetasRol[$usuarioEditado['rol']] ?? $usuarioEditado['rol']) ?>
                </span>
            </div>
            <div class="w-full space-y-2 text-left">
                <div class="flex items-center gap-3 rounded-2xl border border-piedra-100 px-3.5 py-2.5 dark:border-white/10">
                    <?= icon('calendario', 'size-4 text-piedra-400 dark:text-marfil/40') ?>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-piedra-500 dark:text-marfil/50">Registrado</p>
                        <p class="truncate text-sm font-semibold text-carbon dark:text-marfil"><?= e(fechaEnEspanol(substr((string) $usuarioEditado['created_at'], 0, 10), false)) ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-piedra-100 px-3.5 py-2.5 dark:border-white/10">
                    <?= icon('llaves', 'size-4 text-piedra-400 dark:text-marfil/40') ?>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-piedra-500 dark:text-marfil/50">Último login</p>
                        <p class="truncate text-sm font-semibold text-carbon dark:text-marfil">
                            <?= $usuarioEditado['ultimo_login_at'] !== null ? e(fechaHoraEnEspanol((string) $usuarioEditado['ultimo_login_at'])) : 'Nunca' ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario -->
    <div class="space-y-6">
        <form action="<?= e(route('admin.usuarios.actualizar', ['id' => $usuarioEditado['id']])) ?>" method="post" class="rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <?= csrf_field() ?>
            <input type="hidden" name="_method" value="PUT">

            <div class="flex items-center gap-2 border-b border-piedra-100 px-6 py-4 dark:border-white/10">
                <?= icon('perfil', 'size-4 text-marino-500 dark:text-oro-300') ?>
                <h2 class="font-display font-semibold text-carbon dark:text-marfil">Datos y permisos</h2>
            </div>

            <div class="space-y-4 p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nombre" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Nombre</label>
                        <input type="text" id="nombre" name="nombre" required value="<?= e($usuarioEditado['nombre']) ?>" class="<?= e($clasesCampo) ?>">
                    </div>
                    <div>
                        <label for="apellido" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Apellido</label>
                        <input type="text" id="apellido" name="apellido" value="<?= e($usuarioEditado['apellido']) ?>" class="<?= e($clasesCampo) ?>">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Correo electrónico</label>
                        <input type="email" id="email" name="email" required value="<?= e($usuarioEditado['email']) ?>" class="<?= e($clasesCampo) ?>">
                    </div>
                    <div>
                        <label for="parroquia" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Parroquia</label>
                        <input type="text" id="parroquia" name="parroquia" maxlength="150" value="<?= e($usuarioEditado['parroquia'] ?? '') ?>" class="<?= e($clasesCampo) ?>">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pais_id" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">País</label>
                        <?= selector_pais($paises, 'pais_id', 'pais_id', $usuarioEditado['pais_id'] !== null ? (int) $usuarioEditado['pais_id'] : null, 'Prefiero no decirlo') ?>
                    </div>
                    <div>
                        <label for="rol" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Rol</label>
                        <select id="rol" name="rol" class="<?= e($clasesCampo) ?>">
                            <?php foreach ($roles as $valor): ?>
                                <option value="<?= e($valor) ?>" <?= $usuarioEditado['rol'] === $valor ? 'selected' : '' ?>>
                                    <?= e($etiquetasRol[$valor] ?? ucfirst($valor)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="plan" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Plan</label>
                        <select id="plan" name="plan" class="<?= e($clasesCampo) ?>">
                            <?php foreach (['gratis' => 'Gratis', 'pro' => 'Pro', 'ministerio' => 'Ministerio'] as $valor => $etiqueta): ?>
                                <option value="<?= e($valor) ?>" <?= $usuarioEditado['plan'] === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="clave_nueva" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">Restablecer contraseña</label>
                        <input type="password" id="clave_nueva" name="clave_nueva" minlength="10" placeholder="Dejar en blanco para no cambiarla" class="<?= e($clasesCampo) ?>">
                        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Mínimo 10 caracteres.</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-piedra-100 px-6 py-4 dark:border-white/10">
                <a href="<?= e(route('admin.usuarios.index')) ?>" class="rounded-full px-5 py-2 text-sm font-semibold text-carbon/70 hover:bg-carbon/5 dark:text-marfil/70 dark:hover:bg-white/10">Cancelar</a>
                <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">Guardar cambios</button>
            </div>
        </form>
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
                    <form action="<?= e(route('admin.usuarios.avatar', ['id' => $usuarioEditado['id']])) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="avatar" value="<?= e((string) $avatar['archivo']) ?>">
                        <button type="submit" class="block size-20 overflow-hidden rounded-full border-2 <?= $usuarioEditado['avatar'] === $avatar['archivo'] ? 'border-marino-600' : 'border-transparent hover:border-piedra-300' ?>">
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
