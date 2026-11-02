<?php
/** @var string $contenido */
use CantaMisa\Core\Session;
$usuarioId = Session::get('usuario_id');
$rutaActual = $_SERVER['REQUEST_URI'] ?? '/';
$roles = config('roles', []);
$nivelActual = $roles[(string) Session::get('usuario_rol', 'visitante')] ?? -1;
$puedeVerPanel = $usuarioId !== null && $nivelActual >= ($roles['admin'] ?? PHP_INT_MAX);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0A5078">
    <title><?= e(config('app.name')) ?> — <?= e(config('app.eslogan')) ?></title>
    <meta name="description" content="Cantoral católico con letras y acordes tal como los compuso cada autor. Encuentra el canto justo para cada momento de la Misa.">
    <link rel="stylesheet" href="/assets/css/app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/brand/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/img/brand/favicon-16.png">
    <link rel="apple-touch-icon" href="/assets/img/brand/isotipo-cantamisa.png">
    <script src="/assets/js/core/tema-temprano.js"></script>
</head>
<body class="min-h-screen bg-white text-carbon dark:bg-marino-900 dark:text-[#ECE7DC] pb-16 md:pb-0 selection:bg-oro-500/20 selection:text-oro-700 dark:selection:bg-oro-500/30 dark:selection:text-oro-300">

<?php
$colorLiturgicoTop = isset($tiempoActual['color']) ? $tiempoActual['color'] : (isset($domingoQueViene['color']) ? $domingoQueViene['color'] : 'verde');
?>
<!-- Franja del color litúrgico del día (§4.2) -->
<div class="h-1 w-full bg-lit-<?= e($colorLiturgicoTop) ?> shadow-xs transition-colors duration-500"></div>

<header class="sticky top-0 z-40 border-b border-piedra-200/80 bg-white/95 backdrop-blur-md dark:border-white/10 dark:bg-marino-900/95 transition-all">
    <div class="mx-auto flex max-w-6xl items-center gap-4 px-4 py-2.5 md:px-6">
        <a href="<?= e(route('home')) ?>" class="flex items-center gap-2 group focus:outline-none focus-visible:ring-2 focus-visible:ring-oro-400 rounded-lg">
            <img src="/assets/img/brand/isotipo-cantamisa.png" alt="CantaMisa" class="h-8 w-auto md:hidden transition-transform group-hover:scale-105">
            <img src="/assets/img/brand/logo-cantamisa.png" alt="CantaMisa — Que cada acorde sea oración" class="hidden h-10 w-auto md:block transition-opacity group-hover:opacity-95">
        </a>

        <nav class="ml-2 hidden items-center gap-5 font-sans text-sm font-semibold text-carbon/80 md:flex dark:text-marfil/80">
            <a class="relative py-1 transition-colors hover:text-marino-600 dark:hover:text-oro-300 <?= str_starts_with($rutaActual, '/cantos') ? 'text-marino-600 dark:text-oro-300 font-bold' : '' ?>" href="<?= e(route('cantos.index')) ?>">Cantos</a>
            <a class="relative py-1 transition-colors hover:text-marino-600 dark:hover:text-oro-300 <?= str_starts_with($rutaActual, '/autores') ? 'text-marino-600 dark:text-oro-300 font-bold' : '' ?>" href="<?= e(route('autores.index')) ?>">Autores</a>
            <a class="relative py-1 transition-colors hover:text-marino-600 dark:hover:text-oro-300 flex items-center gap-1.5 <?= str_starts_with($rutaActual, '/liturgia') ? 'text-marino-600 dark:text-oro-300 font-bold' : '' ?>" href="<?= e(route('liturgia.hoy')) ?>">
                <span class="size-2 rounded-full bg-lit-<?= e($colorLiturgicoTop) ?>"></span>
                Liturgia
            </a>
            <a class="relative py-1 transition-colors hover:text-marino-600 dark:hover:text-oro-300 <?= str_starts_with($rutaActual, '/blog') ? 'text-marino-600 dark:text-oro-300 font-bold' : '' ?>" href="<?= e(route('blog.index')) ?>">Blog</a>
            <a class="relative py-1 transition-colors hover:text-marino-600 dark:hover:text-oro-300" href="<?= e(route('home')) ?>#listas-destacadas">Listas</a>
        </nav>

        <form action="<?= e(route('cantos.index')) ?>" method="get" class="mx-auto hidden max-w-md flex-1 md:flex" role="search">
            <label class="relative w-full group">
                <span class="sr-only">Buscar un canto</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-500 group-focus-within:text-oro-600 dark:group-focus-within:text-oro-300 transition-colors') ?>
                <input type="search" name="q" placeholder="Busca por título, autor o letra…"
                       class="w-full rounded-full border border-piedra-200 bg-piedra-50/80 py-1.5 pl-9.5 pr-14 text-sm text-carbon placeholder:text-piedra-500 transition-all focus:border-marino-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50 dark:focus:bg-marino-900 dark:focus:border-oro-400 dark:focus:ring-oro-400/20">
                <kbd class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 rounded border border-piedra-200 bg-white px-1.5 py-0.5 text-[10px] font-mono text-piedra-400 shadow-2xs dark:border-white/10 dark:bg-white/10 dark:text-marfil/40">Ctrl+K</kbd>
            </label>
        </form>

        <button type="button" data-accion="cambiar-tema"
                class="ml-auto flex size-9 shrink-0 items-center justify-center rounded-full text-carbon/70 hover:bg-carbon/5 md:ml-0 dark:text-marfil/70 dark:hover:bg-white/10 transition-colors"
                aria-label="Cambiar entre modo claro y oscuro">
            <?= icon('sol', 'size-4.5 dark:hidden') ?>
            <?= icon('luna', 'hidden size-4.5 dark:block text-oro-300') ?>
        </button>

        <?php if ($usuarioId !== null): ?>
            <?php if ($puedeVerPanel): ?>
                <a href="<?= e(route('admin.dashboard')) ?>"
                   class="hidden items-center gap-1.5 rounded-full bg-marino-50 px-3.5 py-1.5 text-xs font-semibold text-marino-600 hover:bg-marino-100 md:flex dark:bg-white/10 dark:text-oro-300 dark:hover:bg-white/15 transition-colors">
                    Panel Admin
                </a>
            <?php endif; ?>
            <a href="<?= e(route('cancioneros.index')) ?>" class="hidden rounded-full px-3 py-1.5 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 md:block dark:text-marfil/80 dark:hover:bg-white/10 transition-colors">Mis listas</a>
            <a href="<?= e(route('perfil.mostrar')) ?>" class="hidden rounded-full px-3 py-1.5 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 md:block dark:text-marfil/80 dark:hover:bg-white/10 transition-colors">Mi perfil</a>
            <form action="<?= e(route('auth.logout')) ?>" method="post" class="hidden md:block">
                <?= csrf_field() ?>
                <button type="submit" class="rounded-full px-3 py-1.5 text-sm font-semibold text-carbon/70 hover:bg-red-50 hover:text-red-600 dark:text-marfil/70 dark:hover:bg-red-950/30 dark:hover:text-red-400 transition-colors">Salir</button>
            </form>
        <?php else: ?>
            <a href="<?= e(route('auth.login')) ?>" class="hidden rounded-full px-3.5 py-1.5 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 md:block dark:text-marfil/80 dark:hover:bg-white/10 transition-colors">Entrar</a>
            <a href="<?= e(route('auth.registro')) ?>" class="rounded-full bg-marino-600 px-4 py-1.5 text-sm font-semibold text-white shadow-xs hover:bg-marino-700 active:scale-95 dark:bg-marino-500 dark:hover:bg-marino-600 transition-all">Regístrate</a>
        <?php endif; ?>
    </div>
</header>

<main>
    <?= $contenido ?>
</main>

<footer class="border-t border-piedra-200/80 bg-piedra-50/70 pt-14 pb-12 dark:border-white/10 dark:bg-marino-900/60">
    <div class="mx-auto max-w-6xl px-4 md:px-6">
        <div class="grid gap-10 md:grid-cols-4 pb-10 border-b border-piedra-200/70 dark:border-white/10">
            <!-- Columna 1: Identidad -->
            <div class="md:col-span-2">
                <div class="flex items-center gap-2">
                    <img src="/assets/img/brand/isotipo-cantamisa.png" alt="CantaMisa" class="h-7 w-auto">
                    <span class="font-display text-lg font-bold text-marino-700 dark:text-marfil">CantaMisa</span>
                </div>
                <p class="mt-2 font-display text-sm font-semibold text-marino-600 dark:text-oro-300">«Que cada acorde sea oración.»</p>
                <p class="mt-2 max-w-md text-sm text-piedra-500 dark:text-marfil/60 leading-relaxed">
                    Cantoral digital católico con letras y acordes tal como los compuso cada autor.
                    Música sagrada ordenada por momentos litúrgicos al servicio de ministerios, coros y la Santa Misa.
                </p>
                <p class="mt-3 text-xs italic text-oro-700/80 dark:text-oro-300/70">
                    «Quien bien canta, dos veces ora.» — Tradición atribuida a San Agustín
                </p>
            </div>

            <!-- Columna 2: Navegación litúrgica -->
            <div>
                <p class="font-display text-xs font-bold uppercase tracking-wider text-carbon/90 dark:text-marfil">Liturgia y Repertorio</p>
                <ul class="mt-3.5 space-y-2 text-sm text-carbon/70 dark:text-marfil/70">
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('cantos.index')) ?>">Catálogo de Cantos</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('autores.index')) ?>">Autores Verificados</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('liturgia.hoy')) ?>">Liturgia de Hoy</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('documentos.index')) ?>">Documentos de la Iglesia</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('blog.index')) ?>">Formación y Blog</a></li>
                </ul>
            </div>

            <!-- Columna 3: Obra y Fraternidad -->
            <div>
                <p class="font-display text-xs font-bold uppercase tracking-wider text-carbon/90 dark:text-marfil">CantaMisa</p>
                <ul class="mt-3.5 space-y-2 text-sm text-carbon/70 dark:text-marfil/70">
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('home')) ?>#donacion">Sostén esta obra</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="<?= e(route('auth.registro')) ?>">Crear cuenta de músico</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="#">Guía litúrgica editorial</a></li>
                    <li><a class="hover:text-marino-600 dark:hover:text-oro-300 transition-colors" href="#">Contacto y sugerencias</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-6 flex flex-col items-center justify-between gap-4 text-xs text-piedra-500 sm:flex-row dark:text-marfil/50">
            <p>&copy; <?= date('Y') ?> <?= e(config('app.name')) ?>. Los acordes y letras publicados son propiedad de sus respectivos autores.</p>
            <div class="flex items-center gap-4">
                <a class="hover:text-marino-600 dark:hover:text-oro-300" href="#">Privacidad</a>
                <span>·</span>
                <a class="hover:text-marino-600 dark:hover:text-oro-300" href="#">Términos</a>
                <span>·</span>
                <span class="inline-flex items-center gap-1 text-oro-600 dark:text-oro-300">✝ Ad maiorem Dei gloriam</span>
            </div>
        </div>
    </div>
</footer>

<nav class="fixed inset-x-0 bottom-0 z-40 flex border-t border-piedra-200/90 bg-white/95 backdrop-blur-md md:hidden dark:border-white/10 dark:bg-marino-900/95" aria-label="Navegación móvil">
    <?php
    $itemsNav = [
        ['href' => route('home'), 'icono' => 'casa', 'etiqueta' => 'Inicio'],
        ['href' => route('cantos.index'), 'icono' => 'buscar', 'etiqueta' => 'Buscar'],
        ['href' => route('liturgia.hoy'), 'icono' => 'calendario', 'etiqueta' => 'Misa de hoy'],
        ['href' => $usuarioId !== null ? route('cancioneros.index') : route('auth.login'), 'icono' => 'lista', 'etiqueta' => 'Mis listas'],
        ['href' => $usuarioId !== null ? route('perfil.mostrar') : route('auth.login'), 'icono' => 'perfil', 'etiqueta' => 'Perfil'],
    ];
    foreach ($itemsNav as $item):
        $activo = $item['href'] === $rutaActual || ($item['href'] === route('home') && $rutaActual === '/');
        ?>
        <a href="<?= e($item['href']) ?>"
           class="relative flex flex-1 flex-col items-center gap-1 py-2 text-[10px] font-semibold transition-colors <?= $activo ? 'text-marino-600 dark:text-oro-300' : 'text-carbon/60 dark:text-marfil/60 hover:text-carbon dark:hover:text-marfil' ?>">
            <?php if ($activo): ?>
                <span class="absolute top-0 inset-x-4 h-0.5 rounded-full bg-marino-600 dark:bg-oro-300"></span>
            <?php endif; ?>
            <?= icon($item['icono'], 'size-5') ?>
            <?= e($item['etiqueta']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<script src="/assets/js/core/tema.js"></script>
</body>
</html>

