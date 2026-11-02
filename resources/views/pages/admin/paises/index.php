<?php
/**
 * Catálogo de países del panel.
 *
 * Misma lengua gráfica del Blog, las categorías y los documentos: hero
 * marino/dorado con cifras reales, tarjeta de búsqueda/filtros y tarjetas de
 * contenido. Los países se agrupan por continente para que el catálogo se
 * lea como un mapa y no como una tabla larga.
 *
 * @var array<int, array<string, mixed>> $paises
 * @var ?string $busqueda
 * @var ?string $continente
 * @var int $totalGeneral
 * @var array<string, int> $conteoPorContinente
 * @var array{totalPaises: int, activos: int, continentes: int} $resumen
 */
use CantaMisa\Repositories\PaisRepository;

$filtroActivo = $busqueda !== null || $continente !== null;
$totalSinContinente = $conteoPorContinente[''] ?? 0;

// route() no añade los parámetros sobrantes como query string, así que los
// enlaces de filtro se construyen aquí expresamente.
$urlFiltro = static function (?string $q, ?string $clave): string {
    $parametros = [];

    if ($q !== null) {
        $parametros['q'] = $q;
    }

    if ($clave !== null) {
        $parametros['continente'] = $clave;
    }

    $url = route('admin.paises.index');

    return $parametros === [] ? $url : $url . '?' . http_build_query($parametros);
};

// Agrupación por continente respetando el orden canónico del repositorio y
// dejando "sin clasificar" al final.
$grupos = [];
foreach ($paises as $pais) {
    $clave = $pais['continente'] !== null && $pais['continente'] !== ''
        ? (string) $pais['continente']
        : '';
    $grupos[$clave][] = $pais;
}

$ordenCanonico = array_flip([...PaisRepository::CONTINENTES, '']);
uksort($grupos, static function ($a, $b) use ($ordenCanonico): int {
    return ($ordenCanonico[$a] ?? PHP_INT_MAX) <=> ($ordenCanonico[$b] ?? PHP_INT_MAX);
});

$cifras = [
    ['etiqueta' => 'Países', 'icono' => 'globo', 'total' => $resumen['totalPaises']],
    ['etiqueta' => 'Activos', 'icono' => 'insignia-verificado', 'total' => $resumen['activos']],
    ['etiqueta' => 'Continentes', 'icono' => 'etiqueta', 'total' => $resumen['continentes']],
];
?>

<div class="mx-auto max-w-6xl">

    <!-- Cabecera: hero marino/dorado del catálogo -->
    <section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-oro-300">
                    <?= icon('globo', 'size-3.5') ?>
                    Catálogo · Países
                </span>
                <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight md:text-4xl">Países</h1>
                <p class="mt-2 text-sm leading-relaxed text-marfil/70 md:text-base">
                    El catálogo que alimenta el registro de usuarios, el perfil de los autores y las
                    estadísticas. Cada bandera se sirve desde este servidor: sin CDN.
                </p>
            </div>

            <a href="<?= e(route('admin.paises.crear')) ?>"
               class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-oro-500 px-5 py-2.5 text-sm font-bold text-marino-950 shadow-lg shadow-marino-950/30 transition-colors hover:bg-oro-400 focus-visible:ring-2 focus-visible:ring-oro-200 focus-visible:outline-none sm:w-auto">
                <span aria-hidden="true" class="text-base leading-none">+</span>
                Nuevo país
            </a>
        </div>

        <!-- Cifras del catálogo -->
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            <?php foreach ($cifras as $cifra): ?>
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-oro-300">
                        <?= icon($cifra['icono'], 'size-[18px]') ?>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-display text-2xl font-bold leading-none"><?= e((string) $cifra['total']) ?></span>
                        <span class="mt-1 block truncate text-xs font-semibold text-marfil/70"><?= e($cifra['etiqueta']) ?></span>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Buscador + filtros -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
        <form action="<?= e(route('admin.paises.index')) ?>" method="get" class="flex flex-wrap items-center gap-3 px-5 py-4" role="search">
            <label class="relative min-w-52 flex-1">
                <span class="sr-only">Buscar país</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre o código (HN, HND…)"
                       class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
            </label>

            <label class="sr-only" for="continente">Filtrar por continente</label>
            <select id="continente" name="continente"
                    class="rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                <option value="">Todos los continentes</option>
                <?php foreach (PaisRepository::CONTINENTES as $clave): ?>
                    <?php if (($conteoPorContinente[$clave] ?? 0) === 0) { continue; } ?>
                    <option value="<?= e($clave) ?>" <?= $continente === $clave ? 'selected' : '' ?>>
                        <?= e(continente_etiqueta($clave)) ?> (<?= (int) ($conteoPorContinente[$clave] ?? 0) ?>)
                    </option>
                <?php endforeach; ?>
                <?php if ($totalSinContinente > 0): ?>
                    <option value="<?= e(PaisRepository::SIN_CONTINENTE) ?>" <?= $continente === PaisRepository::SIN_CONTINENTE ? 'selected' : '' ?>>
                        Sin continente (<?= $totalSinContinente ?>)
                    </option>
                <?php endif; ?>
            </select>

            <button type="submit"
                    class="rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon transition-colors hover:bg-carbon/5 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                Filtrar
            </button>
        </form>

        <!-- Atajos por continente, con el conteo real de cada uno -->
        <div class="flex flex-wrap items-center gap-2 border-t border-piedra-100 px-5 py-3 dark:border-white/10">
            <span class="mr-1 inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">
                <?= icon('globo', 'size-3.5') ?>
                Continente
            </span>

            <?php
            $chipBase = 'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none';
            $chipActivo = 'border-marino-600 bg-marino-600 text-white dark:border-oro-400/60 dark:bg-oro-500/20 dark:text-oro-200';
            $chipInactivo = 'border-piedra-200 text-carbon/75 hover:border-marino-500 hover:text-marino-600 dark:border-white/15 dark:text-marfil/75 dark:hover:border-oro-300 dark:hover:text-oro-300';
            ?>

            <a href="<?= e($urlFiltro($busqueda, null)) ?>"
               <?php if ($continente === null): ?>aria-current="true"<?php endif; ?>
               class="<?= $chipBase ?> <?= $continente === null ? $chipActivo : $chipInactivo ?>">
                Todos
                <span class="rounded-full bg-white/20 px-1.5 text-[10px] font-bold"><?= $totalGeneral ?></span>
            </a>

            <?php foreach (PaisRepository::CONTINENTES as $clave): ?>
                <?php
                $conteo = (int) ($conteoPorContinente[$clave] ?? 0);
                if ($conteo === 0) {
                    continue;
                }
                $activo = $continente === $clave;
                ?>
                <a href="<?= e($urlFiltro($busqueda, $clave)) ?>"
                   <?php if ($activo): ?>aria-current="true"<?php endif; ?>
                   class="<?= $chipBase ?> <?= $activo ? $chipActivo : $chipInactivo ?>">
                    <?= e(continente_etiqueta($clave)) ?>
                    <span class="rounded-full px-1.5 text-[10px] font-bold <?= $activo ? 'bg-white/20' : 'bg-marino-600/10 text-marino-600 dark:bg-white/10 dark:text-marfil/60' ?>"><?= $conteo ?></span>
                </a>
            <?php endforeach; ?>

            <?php if ($totalSinContinente > 0): ?>
                <?php $sinActivo = $continente === PaisRepository::SIN_CONTINENTE; ?>
                <a href="<?= e($urlFiltro($busqueda, PaisRepository::SIN_CONTINENTE)) ?>"
                   <?php if ($sinActivo): ?>aria-current="true"<?php endif; ?>
                   class="<?= $chipBase ?> border-dashed <?= $sinActivo ? $chipActivo : $chipInactivo ?>">
                    <?= icon('alerta', 'size-3.5') ?>
                    Sin clasificar
                    <span class="rounded-full px-1.5 text-[10px] font-bold <?= $sinActivo ? 'bg-white/20' : 'bg-marino-600/10 text-marino-600 dark:bg-white/10 dark:text-marfil/60' ?>"><?= $totalSinContinente ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Resultados -->
    <div class="mt-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-sm text-piedra-500 dark:text-marfil/50">
                <span class="font-semibold text-carbon dark:text-marfil"><?= count($paises) ?></span>
                de <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'país' : 'países' ?>
                <?php if ($continente !== null): ?>
                    · filtrado por «<span class="font-semibold text-carbon dark:text-marfil"><?= e(continente_etiqueta($continente)) ?></span>»
                <?php endif; ?>
                <?php if ($busqueda !== null): ?>
                    · resultados para «<span class="font-semibold text-carbon dark:text-marfil"><?= e($busqueda) ?></span>»
                <?php endif; ?>
            </p>
            <?php if ($filtroActivo): ?>
                <a href="<?= e(route('admin.paises.index')) ?>"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                    <?= icon('x', 'size-3.5') ?>
                    Quitar filtros
                </a>
            <?php endif; ?>
        </div>

        <?php if ($paises === []): ?>
            <div class="rounded-3xl border border-dashed border-piedra-300 bg-white px-6 py-14 text-center dark:border-white/15 dark:bg-white/[0.03]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                    <?= icon('globo', 'size-6') ?>
                </span>
                <h2 class="mt-4 font-display text-lg font-bold text-marino-700 dark:text-marfil">
                    <?= $filtroActivo ? 'Ningún país coincide con el filtro' : 'Todavía no hay países registrados' ?>
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $filtroActivo
                        ? 'Prueba con otro nombre, otro código ISO o quita los filtros para ver el catálogo completo.'
                        : 'Crea el primero o ejecuta «php bin/cm seed» para sembrar los países de América y Europa.' ?>
                </p>
                <div class="mt-5">
                    <?php if ($filtroActivo): ?>
                        <a href="<?= e(route('admin.paises.index')) ?>"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                            Quitar filtros
                        </a>
                    <?php else: ?>
                        <a href="<?= e(route('admin.paises.crear')) ?>"
                           class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
                            <span aria-hidden="true" class="text-base leading-none">+</span>
                            Crear el primer país
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="space-y-8">
                <?php foreach ($grupos as $clave => $grupo): ?>
                    <section aria-labelledby="continente-<?= e($clave !== '' ? $clave : 'sin') ?>">
                        <div class="mb-3 flex items-center gap-3 px-1">
                            <h2 id="continente-<?= e($clave !== '' ? $clave : 'sin') ?>"
                                class="inline-flex items-center gap-1.5 font-display text-sm font-bold uppercase tracking-wider text-marino-700 dark:text-oro-300">
                                <?= icon($clave !== '' ? 'globo' : 'alerta', 'size-4') ?>
                                <?= e(continente_etiqueta($clave !== '' ? $clave : null)) ?>
                            </h2>
                            <span class="rounded-full bg-marino-600/10 px-2 py-0.5 text-[11px] font-bold text-marino-600 dark:bg-white/10 dark:text-marfil/70">
                                <?= count($grupo) ?>
                            </span>
                            <span class="h-px flex-1 bg-piedra-200 dark:bg-white/10" aria-hidden="true"></span>
                        </div>

                        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <?php foreach ($grupo as $pais): ?>
                                <?php
                                $totalUsuarios = (int) ($pais['total_usuarios'] ?? 0);
                                $activo = (int) $pais['es_activo'] === 1;
                                $iso2 = strtoupper((string) $pais['codigo_iso2']);
                                $iso3 = !empty($pais['codigo_iso3']) ? strtoupper((string) $pais['codigo_iso3']) : null;
                                $nombreEn = !empty($pais['nombre_en']) ? (string) $pais['nombre_en'] : null;
                                $orden = (int) ($pais['orden'] ?? 0);
                                $mensajeConfirmacion = $totalUsuarios > 0
                                    ? '«' . $pais['nombre'] . '» es el país de registro de ' . $totalUsuarios . ' '
                                        . ($totalUsuarios === 1 ? 'usuario' : 'usuarios')
                                        . '. No se puede eliminar: desactívalo o cambia el país de esos usuarios primero.'
                                    : '¿Eliminar «' . $pais['nombre'] . '»?';
                                ?>
                                <li class="h-full">
                                    <article class="group flex h-full flex-col rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-oro-400/70 hover:shadow-lg motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                                        <div class="flex items-start gap-3">
                                            <!-- Bandera servida en local, con marco para que no se desalinee -->
                                            <span class="shrink-0 overflow-hidden rounded-lg shadow-sm ring-1 ring-inset ring-black/10 dark:ring-white/20">
                                                <?= bandera_pais($pais, 'h-10 w-[60px] object-cover') ?>
                                            </span>

                                            <div class="min-w-0 flex-1">
                                                <h3 class="font-display text-base font-bold leading-snug text-carbon dark:text-marfil">
                                                    <a href="<?= e(route('admin.paises.editar', ['id' => $pais['id']])) ?>"
                                                       class="transition-colors hover:text-marino-600 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:hover:text-oro-300">
                                                        <?= e($pais['nombre']) ?>
                                                    </a>
                                                </h3>
                                                <?php if ($nombreEn !== null): ?>
                                                    <p class="mt-0.5 truncate text-xs text-piedra-500 dark:text-marfil/50"><?= e($nombreEn) ?></p>
                                                <?php endif; ?>

                                                <p class="mt-1.5 flex flex-wrap items-center gap-1 font-acorde text-[10px] font-bold uppercase tracking-wide">
                                                    <span class="rounded bg-piedra-100 px-1.5 py-0.5 text-carbon/70 dark:bg-white/10 dark:text-marfil/70"><?= e($iso2) ?></span>
                                                    <?php if ($iso3 !== null): ?>
                                                        <span class="rounded bg-piedra-100 px-1.5 py-0.5 text-piedra-500 dark:bg-white/10 dark:text-marfil/50"><?= e($iso3) ?></span>
                                                    <?php endif; ?>
                                                </p>
                                            </div>

                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $activo
                                                ? 'bg-lit-verde/15 text-lit-verde dark:bg-lit-verde/20 dark:text-[#8FD08F]'
                                                : 'bg-piedra-100 text-piedra-500 dark:bg-white/10 dark:text-marfil/50' ?>">
                                                <span class="size-1.5 rounded-full <?= $activo ? 'bg-lit-verde dark:bg-[#8FD08F]' : 'bg-piedra-400 dark:bg-marfil/40' ?>" aria-hidden="true"></span>
                                                <?= $activo ? 'Activo' : 'Inactivo' ?>
                                            </span>
                                        </div>

                                        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-piedra-500 dark:text-marfil/50">
                                            <span class="inline-flex items-center gap-1.5" title="Continente del país">
                                                <?= icon('globo', 'size-3.5 shrink-0') ?>
                                                <?= e(continente_etiqueta($pais['continente'] !== null ? (string) $pais['continente'] : null)) ?>
                                            </span>
                                            <span class="inline-flex items-center gap-1.5" title="Usuarios registrados con este país">
                                                <?= icon('perfil', 'size-3.5 shrink-0') ?>
                                                <?= $totalUsuarios ?> <?= $totalUsuarios === 1 ? 'usuario' : 'usuarios' ?>
                                            </span>
                                            <?php if ($orden > 0): ?>
                                                <span class="inline-flex items-center gap-1.5" title="Orden dentro del continente">
                                                    <?= icon('lista', 'size-3.5 shrink-0') ?>
                                                    <?= e(sprintf('%02d', $orden)) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Acciones: mismas píldoras que en el resto del panel -->
                                        <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-piedra-100 pt-4 dark:border-white/10">
                                            <?php if ($totalUsuarios > 0): ?>
                                                <span class="mr-auto inline-flex items-center gap-1.5 text-xs font-semibold text-lit-verde dark:text-[#8FD08F]">
                                                    <?= icon('insignia-verificado', 'size-3.5') ?>
                                                    En uso
                                                </span>
                                            <?php else: ?>
                                                <span class="mr-auto inline-flex items-center gap-1.5 text-xs text-piedra-400 dark:text-marfil/40">
                                                    <?= icon('perfil', 'size-3.5') ?>
                                                    Sin usuarios
                                                </span>
                                            <?php endif; ?>

                                            <a href="<?= e(route('admin.paises.editar', ['id' => $pais['id']])) ?>"
                                               class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-marino-700">
                                                <?= icon('pluma', 'size-3.5') ?>
                                                Editar
                                            </a>

                                            <form action="<?= e(route('admin.paises.eliminar', ['id' => $pais['id']])) ?>" method="post"
                                                  onsubmit="return confirm('<?= e(addslashes($mensajeConfirmacion)) ?>');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="_method" value="DELETE">
                                                <button type="submit" aria-label="Eliminar <?= e((string) $pais['nombre']) ?>"
                                                        title="<?= $totalUsuarios > 0 ? 'Tiene usuarios asignados: no se puede eliminar' : 'Eliminar país' ?>"
                                                        class="inline-flex items-center gap-1.5 rounded-full border border-lit-rojo/40 px-3.5 py-2 text-xs font-semibold text-lit-rojo transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94]">
                                                    <?= icon('x', 'size-3.5') ?>
                                                    Eliminar
                                                </button>
                                            </form>
                                        </div>
                                    </article>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
