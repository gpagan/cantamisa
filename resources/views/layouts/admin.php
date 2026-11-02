<?php
/** @var string $contenido */
/** @var \CantaMisa\Models\Usuario $usuario */
// Solo la ruta (sin query string) para marcar el enlace activo: con ?q=… o
// ?pagina=2 el menú debe seguir sabiendo dónde está parado el administrador.
$rutaActual = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Grupos del menú: 'titulo' === null => enlaces sueltos arriba, sin etiqueta
// de grupo. Cada item lleva su icono de resources/icons/ (§4.5).
$gruposNav = [
    ['titulo' => null, 'items' => [
        ['href' => route('admin.dashboard'), 'etiqueta' => 'Dashboard', 'exacta' => true, 'icono' => 'casa'],
        ['href' => route('admin.usuarios.index'), 'etiqueta' => 'Usuarios', 'exacta' => false, 'icono' => 'escudo-check'],
    ]],
    ['titulo' => 'Cantos', 'items' => [
        ['href' => route('admin.cantos.index'), 'etiqueta' => 'Cantos', 'exacta' => false, 'icono' => 'nota-musical'],
        ['href' => route('admin.autores.index'), 'etiqueta' => 'Autores', 'exacta' => false, 'icono' => 'graduacion'],
        ['href' => route('admin.acordes.index'), 'etiqueta' => 'Acordes', 'exacta' => false, 'icono' => 'afinador'],
        ['href' => route('admin.tags.index'), 'etiqueta' => 'Tags', 'exacta' => false, 'icono' => 'etiqueta'],
    ]],
    ['titulo' => 'Liturgia', 'items' => [
        ['href' => route('admin.momentos.index'), 'etiqueta' => 'Momentos litúrgicos', 'exacta' => false, 'icono' => 'calendario'],
        ['href' => route('admin.lecturas.index'), 'etiqueta' => 'Lecturas del día', 'exacta' => false, 'icono' => 'libro'],
        ['href' => route('admin.listas.index'), 'etiqueta' => 'Misas sugeridas', 'exacta' => false, 'icono' => 'lista'],
    ]],
    ['titulo' => 'Contenido', 'items' => [
        ['href' => route('admin.articulos.index'), 'etiqueta' => 'Blog', 'exacta' => false, 'icono' => 'pluma'],
        ['href' => route('admin.categoriasBlog.index'), 'etiqueta' => 'Categorías del blog', 'exacta' => false, 'icono' => 'carpeta'],
        ['href' => route('admin.documentos.index'), 'etiqueta' => 'Documentos de la Iglesia', 'exacta' => false, 'icono' => 'documento'],
        ['href' => route('admin.parroquias.index'), 'etiqueta' => 'Parroquias', 'exacta' => false, 'icono' => 'iglesia'],
    ]],
    ['titulo' => 'Configuración', 'items' => [
        ['href' => route('admin.inicio.mostrar'), 'etiqueta' => 'Portada del inicio', 'exacta' => false, 'icono' => 'pantalla'],
        ['href' => route('admin.paises.index'), 'etiqueta' => 'Países', 'exacta' => false, 'icono' => 'globo'],
        ['href' => route('admin.avatares.index'), 'etiqueta' => 'Avatares', 'exacta' => false, 'icono' => 'camara'],
        ['href' => route('admin.perfil.mostrar'), 'etiqueta' => 'Mi perfil', 'exacta' => false, 'icono' => 'perfil'],
    ]],
];

$estaActivo = static function (array $item) use ($rutaActual): bool {
    return $item['exacta']
        ? $item['href'] === $rutaActual
        : ($item['href'] === $rutaActual || str_starts_with($rutaActual, $item['href'] . '/'));
};

// La sección activa se repite en el header como miga de pan, para que siempre
// se sepa dónde se está parado aunque el menú quede cerrado en móvil.
$seccionActiva = 'Panel';
foreach ($gruposNav as $grupo) {
    foreach ($grupo['items'] as $item) {
        if ($estaActivo($item)) {
            $seccionActiva = $item['etiqueta'];
        }
    }
}

$inicialNombre = mb_substr(trim($usuario->nombre), 0, 1);
$inicialApellido = mb_substr(trim($usuario->apellido), 0, 1);
$iniciales = mb_strtoupper(($inicialNombre !== '' ? $inicialNombre : 'A') . ($inicialApellido !== '' ? $inicialApellido : ''));
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel — <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/brand/favicon-32.png">
    <script src="/assets/js/core/tema-temprano.js"></script>
</head>
<body class="min-h-screen bg-piedra-50 text-carbon dark:bg-marino-950 dark:text-[#ECE7DC]">

<!-- Fondo del cajón lateral en móvil -->
<div data-admin-fondo class="fixed inset-0 z-30 bg-marino-950/60 backdrop-blur-sm md:hidden" hidden></div>

<div class="md:flex md:min-h-screen">
    <!-- Barra lateral: fija en escritorio, cajón deslizable en móvil -->
    <aside data-admin-sidebar
           class="halo-dorado fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-marino-900 transition-transform duration-300 ease-out md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0 md:translate-x-0">

        <!-- Marca -->
        <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
            <a href="<?= e(route('admin.dashboard')) ?>" class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-lg shadow-marino-950/30" aria-label="Ir al dashboard">
                <img src="/assets/img/brand/isotipo-cantamisa.png" alt="CantaMisa" class="h-6 w-auto">
            </a>
            <div class="min-w-0 flex-1">
                <p class="truncate font-display text-base font-bold leading-tight text-white">CantaMisa</p>
                <p class="truncate text-[11px] font-semibold uppercase tracking-wider text-oro-300">Panel de administración</p>
            </div>
            <button type="button" data-admin-menu-cerrar
                    class="flex size-8 shrink-0 items-center justify-center rounded-full text-marfil/60 hover:bg-white/10 hover:text-white md:hidden"
                    aria-label="Cerrar menú">
                ✕
            </button>
        </div>

        <!-- Navegación -->
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Secciones del panel">
            <?php foreach ($gruposNav as $grupo): ?>
                <div>
                    <?php if ($grupo['titulo'] !== null): ?>
                        <p class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-marfil/40"><?= e($grupo['titulo']) ?></p>
                    <?php endif; ?>
                    <div class="space-y-1">
                        <?php foreach ($grupo['items'] as $item): $activo = $estaActivo($item); ?>
                            <a href="<?= e($item['href']) ?>"
                               <?php if ($activo): ?>aria-current="page"<?php endif; ?>
                               class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors <?= $activo
                                   ? 'bg-white/10 text-white ring-1 ring-inset ring-oro-400/30'
                                   : 'text-marfil/70 hover:bg-white/5 hover:text-white' ?>">
                                <span class="<?= $activo ? 'text-oro-300' : 'text-marfil/50' ?>"><?= icon($item['icono'], 'size-[18px] shrink-0') ?></span>
                                <span class="truncate"><?= e($item['etiqueta']) ?></span>
                                <?php if ($activo): ?>
                                    <span class="ml-auto size-1.5 shrink-0 rounded-full bg-oro-400" aria-hidden="true"></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <!-- Sesión: quién está dentro y por dónde sale -->
        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-2xl bg-white/5 p-3 ring-1 ring-inset ring-white/10">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-oro-500/20 font-display text-sm font-bold text-oro-300" aria-hidden="true"><?= e($iniciales) ?></span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white"><?= e($usuario->nombre) ?></p>
                    <p class="truncate text-xs capitalize text-marfil/50"><?= e($usuario->rol) ?></p>
                </div>
                <form action="<?= e(route('auth.logout')) ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit"
                            class="flex size-8 items-center justify-center rounded-full text-marfil/60 transition-colors hover:bg-white/10 hover:text-white"
                            aria-label="Cerrar sesión" title="Cerrar sesión">
                        <?= icon('salir', 'size-4') ?>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <!-- Header pegajoso: miga de pan de sección + acciones globales -->
        <header class="sticky top-0 z-20 border-b border-piedra-200/80 bg-white/85 backdrop-blur dark:border-white/10 dark:bg-marino-950/85">
            <div class="flex items-center gap-3 px-4 py-3 md:px-8">
                <button type="button" data-admin-menu-abrir
                        class="flex size-9 items-center justify-center rounded-xl border border-piedra-200 text-carbon/70 hover:bg-carbon/5 md:hidden dark:border-white/15 dark:text-marfil/70 dark:hover:bg-white/10"
                        aria-label="Abrir menú">
                    <?= icon('menu', 'size-4') ?>
                </button>

                <p class="flex min-w-0 items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">
                    <span class="hidden sm:inline">Panel</span>
                    <span class="hidden text-piedra-300 sm:inline dark:text-marfil/30">/</span>
                    <span class="truncate text-marino-600 dark:text-oro-300"><?= e($seccionActiva) ?></span>
                </p>

                <div class="ml-auto flex items-center gap-2">
                    <button type="button" data-accion="cambiar-tema"
                            class="flex size-9 items-center justify-center rounded-xl text-carbon/70 hover:bg-carbon/5 dark:text-marfil/70 dark:hover:bg-white/10"
                            aria-label="Cambiar entre modo claro y oscuro">
                        <?= icon('sol', 'size-4 dark:hidden') ?>
                        <?= icon('luna', 'hidden size-4 dark:block') ?>
                    </button>
                    <a href="<?= e(route('home')) ?>"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-piedra-200 px-3.5 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-marino-50 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/10">
                        <?= icon('pantalla', 'size-4') ?>
                        <span class="hidden sm:inline">Ver el sitio</span>
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-8 md:px-8">
            <?php
            // Avisos de un solo uso: confirmación de guardado o errores de
            // validación de un formulario que se acaba de reenviar.
            $exito = \CantaMisa\Core\Session::leerFlash('exito');
            $errores = \CantaMisa\Core\Session::leerFlash('errores');
            ?>
            <?php if (is_string($exito) && $exito !== ''): ?>
                <p role="status"
                   class="mb-6 flex items-start gap-2.5 rounded-2xl border border-lit-verde/30 bg-lit-verde/10 px-4 py-3 text-sm font-semibold text-lit-verde dark:border-lit-verde/40 dark:text-[#8FD08F]">
                    <?= icon('escudo-check', 'mt-0.5 size-4 shrink-0') ?>
                    <?= e($exito) ?>
                </p>
            <?php endif; ?>
            <?php if (is_array($errores) && $errores !== []): ?>
                <div role="alert"
                     class="mb-6 rounded-2xl border border-lit-rojo/30 bg-lit-rojo/10 px-4 py-3 text-sm text-lit-rojo dark:border-lit-rojo/40 dark:text-[#F09A94]">
                    <p class="flex items-start gap-2.5 font-semibold">
                        <?= icon('alerta', 'mt-0.5 size-4 shrink-0') ?>
                        Revisa estos campos antes de volver a guardar:
                    </p>
                    <ul class="mt-2 list-disc space-y-1 pl-9">
                        <?php foreach ($errores as $mensajes): ?>
                            <?php foreach ((array) $mensajes as $mensaje): ?>
                                <li><?= e($mensaje) ?></li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?= $contenido ?>
        </main>

        <footer class="px-4 pb-8 text-center text-xs text-piedra-400 dark:text-marfil/40">
            «Que cada acorde sea oración.» · <?= e(config('app.name')) ?> <?= e((string) date('Y')) ?>
        </footer>
    </div>
</div>

<script src="/assets/js/core/tema.js"></script>
<script src="/assets/js/core/admin-menu.js"></script>
</body>
</html>
