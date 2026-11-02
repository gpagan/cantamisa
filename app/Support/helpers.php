<?php

declare(strict_types=1);

use CantaMisa\Core\Csrf;
use CantaMisa\Support\App;

if (!function_exists('e')) {
    function e(mixed $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $clave, mixed $porDefecto = null): mixed
    {
        return App::config($clave, $porDefecto);
    }
}

if (!function_exists('route')) {
    /**
     * @param array<string, string|int> $parametros
     */
    function route(string $nombre, array $parametros = []): string
    {
        return App::router()->url($nombre, $parametros);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('etiquetaTipoLectura')) {
    /**
     * Nombre en español de cada tipo de lectura del Leccionario (§9.5).
     */
    function etiquetaTipoLectura(string $tipo): string
    {
        return match ($tipo) {
            'primera' => 'Primera lectura',
            'salmo' => 'Salmo responsorial',
            'segunda' => 'Segunda lectura',
            'aclamacion' => 'Aclamación antes del Evangelio',
            'evangelio' => 'Evangelio',
            default => $tipo,
        };
    }
}

if (!function_exists('etiquetaTipoDocumento')) {
    /**
     * Nombre en español del tipo de archivo (por extensión), para
     * "Documentos de la Iglesia" (§6.9).
     */
    function etiquetaTipoDocumento(string $extension): string
    {
        return match (strtolower($extension)) {
            'pdf' => 'PDF',
            'doc', 'docx' => 'Word',
            'xls', 'xlsx' => 'Excel',
            'ppt', 'pptx' => 'PowerPoint',
            default => strtoupper($extension),
        };
    }
}

if (!function_exists('pesoEnTexto')) {
    /**
     * Peso de un archivo en texto legible para el panel: "820 KB", "2,4 MB".
     * Usa coma decimal y punto de miles, como el resto de la interfaz.
     */
    function pesoEnTexto(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }

        $unidades = ['B', 'KB', 'MB', 'GB'];
        $valor = (float) $bytes;
        $indice = 0;

        while ($valor >= 1024 && $indice < count($unidades) - 1) {
            $valor /= 1024;
            $indice++;
        }

        $decimales = $indice === 0 || $valor >= 10 ? 0 : 1;

        return number_format($valor, $decimales, ',', '.') . ' ' . $unidades[$indice];
    }
}

if (!function_exists('hoyLocal')) {
    /**
     * La fecha (Y-m-d) de "hoy" en la zona horaria de referencia de la app
     * (§1: America/Tegucigalpa), sin depender del `date.timezone` ambiente
     * del servidor (que puede diferir entre el CLI y Apache/PHP-FPM).
     */
    function hoyLocal(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('America/Tegucigalpa')))->format('Y-m-d');
    }
}

if (!function_exists('fechaEnEspanol')) {
    /**
     * Formatea una fecha ISO (Y-m-d) como "domingo, 27 de septiembre de 2026".
     */
    function fechaEnEspanol(string $fechaIso, bool $conDiaSemana = true): string
    {
        $dias = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];
        $meses = [
            1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
            7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
        ];

        $fecha = new \DateTimeImmutable($fechaIso);
        $fechaFormateada = $fecha->format('j') . ' de ' . $meses[(int) $fecha->format('n')] . ' de ' . $fecha->format('Y');

        if (!$conDiaSemana) {
            return $fechaFormateada;
        }

        return $dias[(int) $fecha->format('N')] . ', ' . $fechaFormateada;
    }
}

if (!function_exists('fechaHoraEnEspanol')) {
    /**
     * Formatea un datetime (Y-m-d H:i:s) como "27 de septiembre de 2026, 6:45 p. m.".
     */
    function fechaHoraEnEspanol(string $fechaHoraIso): string
    {
        $fecha = new \DateTimeImmutable($fechaHoraIso);
        $horas12 = (int) $fecha->format('g');
        $meridiano = $fecha->format('A') === 'AM' ? 'a. m.' : 'p. m.';

        return fechaEnEspanol($fecha->format('Y-m-d'), false) . ', ' . $horas12 . ':' . $fecha->format('i') . ' ' . $meridiano;
    }
}

if (!function_exists('continente_etiqueta')) {
    /**
     * Nombre en español del valor guardado en `paises.continente`.
     */
    function continente_etiqueta(?string $continente): string
    {
        return match ($continente) {
            'america' => 'América',
            'europa' => 'Europa',
            'asia' => 'Asia',
            'africa' => 'África',
            'oceania' => 'Oceanía',
            'antartica' => 'Antártida',
            default => 'Sin continente',
        };
    }
}

if (!function_exists('url_bandera_pais')) {
    /**
     * URL de la imagen de bandera de un país, o null si no hay ninguna.
     * Siempre servida desde este servidor (§1.1): la que subió el admin
     * (servida por /media/{ulid}) o el SVG del catálogo local por código ISO.
     *
     * @param array<string, mixed>|null $pais
     */
    function url_bandera_pais(?array $pais): ?string
    {
        if ($pais === null) {
            return null;
        }

        $ulid = isset($pais['bandera']) && $pais['bandera'] !== null && $pais['bandera'] !== ''
            ? (string) $pais['bandera']
            : null;

        if ($ulid !== null) {
            return route('media.mostrar', ['ulid' => $ulid]);
        }

        $codigo = strtolower(trim((string) ($pais['codigo_iso2'] ?? '')));

        if (preg_match('/^[a-z]{2}$/', $codigo) === 1
            && is_file(__DIR__ . '/../../public/assets/img/banderas/' . $codigo . '.svg')) {
            return '/assets/img/banderas/' . $codigo . '.svg';
        }

        return null;
    }
}

if (!function_exists('bandera_pais')) {
    /**
     * Bandera de un país para mostrar en listados. Cae en una insignia con el
     * código ISO cuando no hay imagen, para que un país sin bandera nunca
     * rompa la página ni desalinee la tabla.
     *
     * @param array<string, mixed>|null $pais Fila de `paises` (o null si aún no existe).
     */
    function bandera_pais(?array $pais, string $clases = 'h-4 w-6'): string
    {
        $url = url_bandera_pais($pais);

        if ($url === null) {
            $codigo = strtoupper(trim((string) ($pais['codigo_iso2'] ?? '')));

            return insigniaIso($codigo !== '' ? $codigo : '··', $clases);
        }

        return '<img src="' . e($url) . '"'
            . ' alt="Bandera de ' . e((string) ($pais['nombre'] ?? '')) . '" width="1200" height="800"'
            . ' loading="lazy" decoding="async" class="' . e($clases) . '">';
    }
}

if (!function_exists('pais_con_bandera')) {
    /**
     * Bandera seguida del nombre del país, para las vistas que ya muestran el
     * país de un autor o una estadística y solo necesitan el código ISO.
     * Sin código ISO (p. ej. "Sin país") se imprime únicamente el nombre.
     */
    function pais_con_bandera(?string $nombre, ?string $codigoIso2, string $clases = 'h-3.5 w-5'): string
    {
        $iso = trim((string) $codigoIso2);
        $bandera = $iso !== '' ? bandera_pais(['codigo_iso2' => $iso, 'nombre' => $nombre], $clases) : '';

        return '<span class="inline-flex items-center gap-1.5">' . $bandera
            . '<span>' . e((string) $nombre) . '</span></span>';
    }
}

if (!function_exists('selector_pais')) {
    /**
     * Selector de país con bandera para los formularios (autor, perfil, registro).
     *
     * El <select> nativo sigue siendo el control que lleva el valor al
     * formulario y el que se ve si no hay JS; select-bandera.js lo sustituye
     * visualmente por un desplegable donde cada opción muestra su bandera,
     * leyendo la URL que cada <option> lleva en data-bandera. Con JS apagado
     * el formulario funciona igual, solo sin las imágenes.
     *
     * @param array<int, array<string, mixed>> $paises Fila de `paises` de PaisRepository::listarActivos().
     */
    function selector_pais(
        array $paises,
        string $nombre,
        string $id,
        ?int $seleccionado,
        string $textoVacio = 'Sin especificar',
        string $clases = 'w-full'
    ): string {
        $campo = 'rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon'
            . ' focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30'
            . ' dark:border-white/15 dark:bg-white/5 dark:text-marfil';
        $idLista = $id . '-lista';

        ob_start();
        ?>
        <div class="relative" data-selector-pais>
            <select id="<?= e($id) ?>" name="<?= e($nombre) ?>" data-selector-nativo
                    class="<?= e(trim($clases . ' ' . $campo)) ?>">
                <option value=""><?= e($textoVacio) ?></option>
                <?php foreach ($paises as $pais): ?>
                    <?php
                    $urlBandera = url_bandera_pais($pais);
                    $iso = strtoupper(trim((string) ($pais['codigo_iso2'] ?? '')));
                    $esElegido = $seleccionado !== null && $seleccionado === (int) $pais['id'];
                    ?>
                    <option value="<?= e((string) $pais['id']) ?>"
                            data-bandera="<?= e($urlBandera ?? '') ?>"
                            data-iso2="<?= e($iso) ?>"
                        <?= $esElegido ? 'selected' : '' ?>><?= e((string) $pais['nombre']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="button" hidden data-selector-boton
                    aria-haspopup="listbox" aria-expanded="false" aria-controls="<?= e($idLista) ?>"
                    class="selector-boton <?= e(trim($clases . ' text-left ' . $campo)) ?>">
                <span data-selector-bandera class="flex h-3.5 w-5 shrink-0 items-center justify-center overflow-hidden"></span>
                <span data-selector-texto class="min-w-0 flex-1 truncate"><?= e($textoVacio) ?></span>
                <?= icon('chevron-derecha', 'size-4 shrink-0 rotate-90 text-piedra-500 transition-transform') ?>
            </button>

            <div hidden data-selector-panel
                 class="selector-panel absolute z-30 mt-1 w-full overflow-hidden rounded-lg border border-piedra-200 bg-white shadow-lg dark:border-white/15 dark:bg-marino-900">
                <div class="border-b border-piedra-200 p-2 dark:border-white/10">
                    <input type="search" data-selector-buscar placeholder="Buscar país o código…" autocomplete="off"
                           class="w-full rounded-md border border-piedra-200 bg-white px-2.5 py-1.5 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
                </div>
                <ul id="<?= e($idLista) ?>" data-selector-lista role="listbox" tabindex="-1"
                    class="selector-lista max-h-60 overflow-y-auto overscroll-contain p-1.5"></ul>
                <p data-selector-vacio hidden class="px-3 py-3 text-sm text-piedra-500 dark:text-marfil/50">
                   Ningún país coincide.
                </p>
            </div>
        </div>
        <?php

        return (string) ob_get_clean();
    }
}

if (!function_exists('bandera_pais_preview')) {
    /**
     * Igual que bandera_pais(), pero siempre devuelve un <img> (con un marco
     * transparente si no hay imagen) para que el campo de subida pueda
     * sustituir el src al elegir un archivo — contrato de subida-foto.js.
     *
     * @param array<string, mixed>|null $pais
     */
    function bandera_pais_preview(?array $pais, string $clases = 'h-8 w-12'): string
    {
        $url = url_bandera_pais($pais) ?? "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg'/%3E";

        return '<img src="' . e($url) . '"'
            . ' alt="Bandera de ' . e((string) ($pais['nombre'] ?? 'el país')) . '"'
            . ' data-vista-previa width="1200" height="800" decoding="async" class="' . e($clases) . '">';
    }
}

if (!function_exists('insigniaIso')) {
    /**
     * Respaldo cuando no hay imagen de bandera: el código ISO sobre un marco
     * neutro, con el tamaño de una bandera para no romper la alineación.
     */
    function insigniaIso(string $texto, string $clases = 'h-4 w-6'): string
    {
        return '<span role="img" aria-hidden="true" class="inline-flex ' . e($clases)
            . ' items-center justify-center overflow-hidden rounded-[2px] border border-piedra-200 bg-piedra-200/60'
            . ' font-acorde text-[9px] font-bold uppercase tracking-tight text-carbon/60'
            . ' dark:border-white/15 dark:bg-white/10 dark:text-marfil/60">' . e($texto) . '</span>';
    }
}

if (!function_exists('icon')) {
    /**
     * Inlinea un icono SVG propio de resources/icons/{nombre}.svg (§4.5).
     */
    function icon(string $nombre, string $clases = 'size-5'): string
    {
        static $cache = [];

        if (!isset($cache[$nombre])) {
            $ruta = __DIR__ . '/../../resources/icons/' . $nombre . '.svg';
            $cache[$nombre] = is_file($ruta) ? (string) file_get_contents($ruta) : '';
        }

        $svg = $cache[$nombre];

        if ($svg === '') {
            return '';
        }

        return preg_replace('/<svg /', '<svg class="' . e($clases) . '" aria-hidden="true" ', $svg, 1) ?? $svg;
    }
}
