<?php
/**
 * @var array<int, array<string, mixed>> $usuarios
 * @var ?string $busqueda
 * @var ?string $rol
 * @var array<int, string> $roles
 * @var int $totalGeneral
 * @var \CantaMisa\Models\Usuario $usuario
 */
$etiquetasRol = [
    'visitante' => 'Visitante', 'miembro' => 'Miembro', 'pro' => 'Pro', 'ministerio' => 'Ministerio',
    'revisor' => 'Revisor', 'editor' => 'Editor', 'admin' => 'Admin',
];
$coloresRol = [
    'admin' => 'bg-oro-500/15 text-oro-700 dark:text-oro-300',
    'editor' => 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-marfil',
    'revisor' => 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-marfil',
    'ministerio' => 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-marfil',
    'pro' => 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-marfil',
    'miembro' => 'bg-piedra-100 text-carbon/70 dark:bg-white/5 dark:text-marfil/70',
    'visitante' => 'bg-piedra-100 text-carbon/60 dark:bg-white/5 dark:text-marfil/60',
];
$etiquetasPlan = ['gratis' => 'Gratis', 'pro' => 'Pro', 'ministerio' => 'Ministerio'];
$coloresPlan = [
    'ministerio' => 'bg-oro-500/15 text-oro-700 dark:text-oro-300',
    'pro' => 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-marfil',
    'gratis' => 'bg-piedra-100 text-carbon/60 dark:bg-white/5 dark:text-marfil/60',
];
$conFiltros = ($busqueda !== null && $busqueda !== '') || ($rol !== null && $rol !== '');
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Comunidad</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl">Usuarios</h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Gestioná cuentas, roles, país y acceso al panel.</p>
    </div>
    <div class="flex items-center gap-2 rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
        <?= icon('perfil', 'size-4 text-marino-500 dark:text-oro-300') ?>
        <span class="font-semibold text-carbon dark:text-marfil"><?= e((string) $totalGeneral) ?></span>
        <span class="text-carbon/60 dark:text-marfil/60"><?= $totalGeneral === 1 ? 'usuario registrado' : 'usuarios registrados' ?></span>
    </div>
</div>

<!-- Filtros -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-piedra-200/90 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
    <form action="<?= e(route('admin.usuarios.index')) ?>" method="get" class="flex flex-wrap items-center gap-3" role="search">
        <label class="relative block w-full max-w-sm">
            <span class="sr-only">Buscar usuario</span>
            <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
            <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre, apellido o correo…"
                   class="w-full rounded-xl border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-400 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
        </label>
        <select name="rol" onchange="this.form.submit()"
                class="rounded-xl border border-piedra-200 bg-white py-2 pl-3 pr-9 text-sm text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            <option value="">Todos los roles</option>
            <?php foreach ($roles as $valor): ?>
                <option value="<?= e($valor) ?>" <?= $rol === $valor ? 'selected' : '' ?>><?= e($etiquetasRol[$valor] ?? ucfirst($valor)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php if ($conFiltros): ?>
        <a href="<?= e(route('admin.usuarios.index')) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
            Quitar filtros
            <?= icon('chevron-derecha', 'size-3.5 -rotate-45') ?>
        </a>
    <?php else: ?>
        <p class="text-sm text-piedra-500 dark:text-marfil/50">Mostrando <?= e((string) count($usuarios)) ?> resultados</p>
    <?php endif; ?>
</div>

<!-- Tabla -->
<div class="overflow-hidden rounded-3xl border border-piedra-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
    <?php if ($usuarios === []): ?>
        <div class="flex flex-col items-center gap-2 p-10 text-center">
            <?= icon('buscar', 'size-6 text-piedra-300 dark:text-marfil/30') ?>
            <p class="font-display font-semibold text-carbon dark:text-marfil">Sin resultados</p>
            <p class="text-sm text-carbon/60 dark:text-marfil/60"><?= $conFiltros ? 'Ningún usuario coincide con los filtros aplicados.' : 'Todavía no hay usuarios registrados.' ?></p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead>
                    <tr class="border-b border-piedra-100 bg-piedra-50/60 dark:border-white/10 dark:bg-white/[0.02]">
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Usuario</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Rol</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Plan</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">País</th>
                        <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Último login</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-piedra-100 dark:divide-white/10">
                    <?php foreach ($usuarios as $u): 
                        $uid = (int) $u['id'];
                        $nombreCompleto = trim((string)$u['nombre'] . ' ' . (string)$u['apellido']);
                        $parroquia = $u['parroquia'] ?? null;
                        $username = $u['username'] ?? null;
                        $ulid = $u['ulid'] ?? null;
                        $plan = $u['plan'] ?? 'gratis';
                        $paisNombre = $u['pais_nombre'] ?? null;
                        $paisIso2 = $u['pais_iso2'] ?? null;
                        $ultimo = $u['ultimo_login_at'] ?? null;
                        $creado = $u['created_at'] ?? null;
                        $updated = $u['updated_at'] ?? null;
                    ?>
                        <tr class="group transition-colors hover:bg-piedra-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <?php if ($u['avatar'] !== null): ?>
                                        <img src="<?= e(route('media.mostrar', ['ulid' => $u['avatar']])) ?>" alt="" class="size-10 shrink-0 rounded-full border border-piedra-200 object-cover dark:border-white/15">
                                    <?php else: ?>
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-marino-50 font-display text-sm font-bold text-marino-700 dark:bg-white/10 dark:text-oro-300"><?= e(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <p class="font-display font-semibold text-carbon dark:text-marfil"><?= e($nombreCompleto !== '' ? $nombreCompleto : (string)($u['email'])) ?></p>
                                        <p class="truncate text-xs text-carbon/60 dark:text-marfil/60"><?= e($u['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= e($coloresRol[$u['rol']] ?? 'bg-piedra-100 text-carbon/70 dark:bg-white/5 dark:text-marfil/70') ?>">
                                    <?= e($etiquetasRol[$u['rol']] ?? ucfirst((string)$u['rol'])) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= e($coloresPlan[$plan] ?? 'bg-piedra-100 text-carbon/60 dark:bg-white/5 dark:text-marfil/60') ?>">
                                    <?= e($etiquetasPlan[$plan] ?? ucfirst($plan)) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-carbon/70 dark:text-marfil/70">
                                <?= $paisNombre !== null ? pais_con_bandera($paisNombre, $paisIso2) : '—' ?>
                            </td>
                            <td class="px-6 py-4 text-carbon/70 dark:text-marfil/70">
                                <?= $ultimo !== null ? e(fechaHoraEnEspanol((string)$ultimo)) : '<span class="text-piedra-400 dark:text-marfil/40">Nunca</span>' ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" data-abrir-ver-usuario="<?= e((string)$uid) ?>"
                                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 dark:text-marfil/70 dark:hover:bg-white/10">
                                        <?= icon('buscar', 'size-4') ?>
                                        Ver
                                    </button>
                                    <a href="<?= e(route('admin.usuarios.editar', ['id' => $uid])) ?>" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-semibold text-marino-600 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:hover:bg-white/10">
                                        Editar
                                    </a>
                                    <?php if ((int)$u['id'] !== $usuario->id): ?>
                                        <form action="<?= e(route('admin.usuarios.eliminar', ['id' => $uid])) ?>" method="post"
                                              onsubmit="return confirm('¿Eliminar la cuenta de «<?= e(addslashes($nombreCompleto !== '' ? $nombreCompleto : (string)$u['email'])) ?>»? Esta acción no se puede deshacer.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="_method" value="DELETE">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-semibold text-lit-rojo transition-colors hover:bg-lit-rojo/10">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                <!-- Datos para el modal -->
                                <template data-ficha-usuario="<?= e((string)$uid) ?>">
                                    <div class="flex flex-col items-center gap-4 text-center">
                                        <?php if ($u['avatar'] !== null): ?>
                                            <img src="<?= e(route('media.mostrar', ['ulid' => $u['avatar']])) ?>" alt="" class="size-24 rounded-full border-2 border-marino-100 object-cover dark:border-white/15">
                                        <?php else: ?>
                                            <span class="flex size-24 items-center justify-center rounded-full bg-gradient-to-br from-marino-100 to-piedra-100 font-display text-2xl font-black text-marino-700 dark:from-white/10 dark:to-white/5 dark:text-oro-300"><?= e(mb_strtoupper(mb_substr($u['nombre'], 0, 1))) ?></span>
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-display text-lg font-bold text-carbon dark:text-marfil"><?= e($nombreCompleto !== '' ? $nombreCompleto : (string)$u['email']) ?></p>
                                            <p class="mt-0.5 text-sm text-carbon/60 dark:text-marfil/60"><?= e($u['email']) ?></p>
                                            <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= e($coloresRol[$u['rol']] ?? '') ?>"><?= e($etiquetasRol[$u['rol']] ?? ucfirst((string)$u['rol'])) ?></span>
                                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= e($coloresPlan[$plan] ?? '') ?>"><?= e($etiquetasPlan[$plan] ?? ucfirst($plan)) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <dl class="mt-6 grid gap-3 text-left sm:grid-cols-2">
                                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">Nombre de usuario</dt>
                                            <dd class="mt-1 font-semibold text-carbon dark:text-marfil"><?= $username !== null && $username !== '' ? e($username) : '—' ?></dd>
                                        </div>
                                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">ULID</dt>
                                            <dd class="mt-1 font-mono text-xs text-carbon/70 dark:text-marfil/70"><?= $ulid !== null ? e($ulid) : '—' ?></dd>
                                        </div>
                                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">Parroquia</dt>
                                            <dd class="mt-1 font-semibold text-carbon dark:text-marfil"><?= $parroquia !== null && $parroquia !== '' ? e($parroquia) : 'Sin especificar' ?></dd>
                                        </div>
                                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">País</dt>
                                            <dd class="mt-1 font-semibold text-carbon dark:text-marfil"><?= $paisNombre !== null ? e($paisNombre) : 'Prefiero no decirlo' ?></dd>
                                        </div>
                                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">Registrado</dt>
                                            <dd class="mt-1 font-semibold text-carbon dark:text-marfil"><?= $creado !== null ? e(fechaEnEspanol(substr((string)$creado, 0, 10), false)) : '—' ?></dd>
                                        </div>
                                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">Última actualización</dt>
                                            <dd class="mt-1 font-semibold text-carbon dark:text-marfil"><?= $updated !== null ? e(fechaHoraEnEspanol((string)$updated)) : '—' ?></dd>
                                        </div>
                                        <div class="sm:col-span-2 rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                            <dt class="text-xs text-piedra-500 dark:text-marfil/50">Último inicio de sesión</dt>
                                            <dd class="mt-1 font-semibold text-carbon dark:text-marfil"><?= $ultimo !== null ? e(fechaHoraEnEspanol((string)$ultimo)) : 'Nunca ha iniciado sesión' ?></dd>
                                        </div>
                                    </dl>
                                    <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                                        <a href="<?= e(route('admin.usuarios.editar', ['id' => $uid])) ?>" class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-marino-700">Editar usuario</a>
                                    </div>
                                </template>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal ver usuario -->
<dialog id="modal-ver-usuario" class="m-auto w-full max-w-lg rounded-3xl border border-piedra-200 bg-white p-0 text-carbon backdrop:bg-marino-950/60 dark:border-white/10 dark:bg-marino-900 dark:text-marfil">
    <div class="flex items-center justify-between border-b border-piedra-100 px-6 py-4 dark:border-white/10">
        <div class="flex items-center gap-2">
            <?= icon('perfil', 'size-4 text-marino-500 dark:text-oro-300') ?>
            <h2 class="font-display font-semibold text-carbon dark:text-marfil">Ficha del usuario</h2>
        </div>
        <button type="button" data-cerrar-ver-usuario aria-label="Cerrar"
                class="flex size-8 items-center justify-center rounded-full text-carbon/60 hover:bg-carbon/5 dark:text-marfil/60 dark:hover:bg-white/10">✕</button>
    </div>
    <div class="max-h-[80vh] overflow-y-auto px-6 py-6" data-contenido-ver-usuario></div>
</dialog>

<script src="/assets/js/features/ver-usuario.js"></script>
