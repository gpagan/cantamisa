<?php

declare(strict_types=1);

namespace CantaMisa\Console;

use CantaMisa\Core\Database;
use CantaMisa\Support\ChordProDesdeEncima;
use CantaMisa\Support\ChordProSimple;
use CantaMisa\Support\SanitizadorHtml;
use CantaMisa\Support\Slug;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Ulid;
use PDO;

/**
 * Importa los cantos de la base heredada `lecantare_db` a la estructura de
 * CantaMisa.
 *
 * El origen guarda cada canto como una sola fila con `letra` en HTML (Quill),
 * a veces con acordes encima de la letra y a veces ya entre corchetes. El
 * destino separa la obra (`cantos`) de sus versiones (`canto_versiones`) y
 * reparte el resto en créditos, medios, momentos, tiempos, tags y acordes.
 *
 * La importación es idempotente: cada fila de origen se marca en
 * `cantos.referencia_externa` con `lecantare:<uuid>`. Si un canto ya existe en
 * CantaMisa sin esa marca (por ejemplo, una importación parcial anterior), se
 * busca por título normalizado + letra normalizada y se enlaza en vez de
 * duplicarlo. Los títulos repetidos que son cantos distintos —los ocho
 * «Cordero de Dios»— sí se importan por separado con un slug único.
 */
final class ImportadorLeCantare
{
    private const PREFIJO_REFERENCIA = 'lecantare:';

    /** Categorías heredadas que son momentos de la misa. */
    private const MOMENTOS = [
        'entrada' => 'Entrada',
        'seor-ten-piedad' => 'Acto penitencial',
        'penitenciales' => 'Acto penitencial',
        'rito-de-aspersin' => 'Acto penitencial',
        'gloria' => 'Gloria',
        'aleluya' => 'Aclamación',
        'presentacin-de-dones' => 'Ofertorio',
        'santo' => 'Santo',
        'comunin' => 'Comunión',
        'post-comunin' => 'Acción de gracias',
        'accin-de-gracias' => 'Acción de gracias',
        'aclamacin-eucarstica' => 'Aclamación memorial',
        'cordero-de-dios' => 'Cordero',
        'despedida' => 'Salida',
    ];

    /**
     * Categorías temáticas o de tiempo litúrgico. Se guardan como tag y, si
     * procede, también como tiempo — sin momento, según la decisión de
     * producto para las categorías que no son de la misa.
     *
     * @var array<string, array{tag: ?string, tiempo: ?array{nombre: string, slug: string, color: string}}>
     */
    private const TEMAS = [
        'marianos' => [
            'tag' => 'María',
            'tiempo' => ['nombre' => 'Mariano', 'slug' => 'mariano', 'color' => 'blanco'],
        ],
        'adviento' => [
            'tag' => null,
            'tiempo' => ['nombre' => 'Adviento', 'slug' => 'adviento', 'color' => 'morado'],
        ],
        'navidad' => [
            'tag' => null,
            'tiempo' => ['nombre' => 'Navidad', 'slug' => 'navidad', 'color' => 'blanco'],
        ],
        'villancicos-' => [
            'tag' => 'Villancicos',
            'tiempo' => ['nombre' => 'Navidad', 'slug' => 'navidad', 'color' => 'blanco'],
        ],
        'cuaresma' => [
            'tag' => null,
            'tiempo' => ['nombre' => 'Cuaresma', 'slug' => 'cuaresma', 'color' => 'morado'],
        ],
        'domingo-de-ramos' => [
            'tag' => 'Domingo de Ramos',
            'tiempo' => ['nombre' => 'Cuaresma', 'slug' => 'cuaresma', 'color' => 'morado'],
        ],
        'jueves-santo' => [
            'tag' => 'Jueves Santo',
            'tiempo' => ['nombre' => 'Triduo Pascual', 'slug' => 'triduo-pascual', 'color' => 'rojo'],
        ],
        'viernes-santo' => [
            'tag' => 'Viernes Santo',
            'tiempo' => ['nombre' => 'Triduo Pascual', 'slug' => 'triduo-pascual', 'color' => 'rojo'],
        ],
        'pascua' => [
            'tag' => null,
            'tiempo' => ['nombre' => 'Pascua', 'slug' => 'pascua', 'color' => 'blanco'],
        ],
        'profesin-de-fe' => ['tag' => 'Profesión de Fe', 'tiempo' => null],
        'intercesiones' => ['tag' => 'Intercesiones', 'tiempo' => null],
        'doxologa' => ['tag' => 'Doxología', 'tiempo' => null],
        'rito-de-la-paz' => ['tag' => 'Rito de la Paz', 'tiempo' => null],
        'exequias' => [
            'tag' => 'Exequias',
            'tiempo' => ['nombre' => 'Difuntos', 'slug' => 'difuntos', 'color' => 'morado'],
        ],
        'otros' => ['tag' => 'Otros', 'tiempo' => null],
    ];

    /**
     * Abreviaturas del origen que ya tienen un autor con nombre completo en
     * CantaMisa o en el propio origen. Se comparan con la clave normalizada
     * (slug) para no depender de acentos ni mayúsculas.
     */
    private const ALIAS_AUTORES = [
        'a-alcalde' => 'Antonio Alcalde',
        'a-mejia' => 'Alejandro Mejía',
        'a-taule' => 'Alberto Taulé',
        'b-hurd' => 'Bob Hurd',
        'c-erdozain' => 'Carmelo Erdozaín',
        'c-gabarain' => 'Cesáreo Gabaráin',
        'c-halffter' => 'Cristobal Halffter',
        'j-a-espinosa' => 'Juan Antonio Espinosa',
        'miguel-manzano' => 'Miguel Manzano Alonso',
    ];

    private const NOMBRES_ANONIMOS = [
        '', 'anónimo', 'anonimo', 'autor anónimo', 'autor anonimo',
        'tradicional', 'desconocido', 'autor desconocido',
    ];

    private ?int $adminId = null;

    private bool $simular = false;

    /** @var array<string, int> nombre normalizado => id */
    private array $autorPorNombre = [];

    /** @var array<int, int> id del autor en el origen => id en CantaMisa */
    private array $autorPorIdOrigen = [];

    /** @var array<string, int> slug => id */
    private array $tagPorSlug = [];

    /** @var array<string, int> slug => id */
    private array $tiempoPorSlug = [];

    /** @var array<string, int> nombre => id (se elige la fila canónica) */
    private array $momentoPorNombre = [];

    /** @var array<string, int> ISO2 => id */
    private array $paisPorIso2 = [];

    /** @var array<int, string> país del origen => ISO2 */
    private array $iso2PorPaisOrigen = [];

    /** @var array<string, array{nombre: string, id: ?int}> clave => acorde del catálogo */
    private array $acordePorNombre = [];

    /** @var array<int, array<int, string>> canto del origen => nombres de acordes */
    private array $acordesPorCantoOrigen = [];

    /** @var array<int, string> canto del origen => archivo de partitura */
    private array $partituraPorCantoOrigen = [];

    /** @var array<string, array<int, array<string, mixed>>> título normalizado => cantos del destino */
    private array $cantosDestinoPorTitulo = [];

    /** @var array<string, true> acordes que no tienen diagrama en el catálogo */
    private array $acordesSinCatalogo = [];

    /** @var array<string, mixed> */
    private array $reporte = [
        'importados' => [],
        'vinculados' => [],
        'omitidos' => [],
        'actualizados' => [],
        'autores_creados' => [],
        'autores_actualizados' => [],
        'tags_creados' => [],
        'tiempos_creados' => [],
        'partituras_faltantes' => [],
        'enlaces_cover_omitidos' => 0,
        'avisos' => [],
    ];

    public function __construct(
        private readonly Database $destino,
        private readonly PDO $origen,
        private readonly ?SubidaArchivo $subidas = null,
        private readonly ?string $uploadsOrigen = null,
    ) {
    }

    /**
     * @return array<string, mixed> reporte de la importación
     */
    public function ejecutar(bool $simular = false): array
    {
        $this->simular = $simular;

        $cantos = $this->origen->query(
            "SELECT c.*, cat.nombre AS categoria_nombre, cat.slug AS categoria_slug
               FROM cantos c
               LEFT JOIN categorias cat ON cat.id = c.categoria_id
              WHERE c.deleted_at IS NULL
              ORDER BY c.id ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $admin = $this->destino->scalar("SELECT id FROM usuarios WHERE rol = 'admin' ORDER BY id ASC LIMIT 1");
        $this->adminId = $admin !== null ? (int) $admin : null;

        try {
            $this->destino->transaction(function () use ($cantos): void {
                $this->cargarCatalogos();
                $this->importarAutores($cantos);

                foreach ($cantos as $canto) {
                    $this->importarCanto($canto);
                }

                if ($this->simular) {
                    throw new \RuntimeException('__simulacion_importacion__');
                }
            });
        } catch (\RuntimeException $error) {
            if ($error->getMessage() !== '__simulacion_importacion__') {
                throw $error;
            }
        }

        foreach (array_keys($this->acordesSinCatalogo) as $acorde) {
            $this->reporte['avisos'][] = "Acorde «{$acorde}» sin diagrama en el catálogo de CantaMisa.";
        }

        return $this->reporte;
    }

    private function cargarCatalogos(): void
    {
        foreach ($this->destino->select('SELECT id, nombre_canonico FROM acordes') as $acorde) {
            $this->acordePorNombre[mb_strtolower((string) $acorde['nombre_canonico'], 'UTF-8')] = [
                'nombre' => (string) $acorde['nombre_canonico'],
                'id' => (int) $acorde['id'],
            ];
        }

        foreach ($this->destino->select('SELECT id, codigo_iso2 FROM paises WHERE codigo_iso2 IS NOT NULL') as $pais) {
            $this->paisPorIso2[mb_strtoupper((string) $pais['codigo_iso2'], 'UTF-8')] = (int) $pais['id'];
        }

        foreach ($this->origen->query('SELECT id, codigo2 FROM paises')?->fetchAll(PDO::FETCH_ASSOC) ?? [] as $pais) {
            if (trim((string) ($pais['codigo2'] ?? '')) !== '') {
                $this->iso2PorPaisOrigen[(int) $pais['id']] = mb_strtoupper((string) $pais['codigo2'], 'UTF-8');
            }
        }

        foreach ($this->origen->query('SELECT canto_id, filename FROM canto_partituras WHERE deleted_at IS NULL')?->fetchAll(PDO::FETCH_ASSOC) ?? [] as $partitura) {
            if (trim((string) ($partitura['filename'] ?? '')) !== '') {
                $this->partituraPorCantoOrigen[(int) $partitura['canto_id']] = (string) $partitura['filename'];
            }
        }

        $consulta = $this->origen->query(
            'SELECT ca.canto_id, a.nombre
               FROM canto_acordes ca
               INNER JOIN acordes a ON a.id = ca.acorde_id
              WHERE a.deleted_at IS NULL'
        );

        foreach ($consulta?->fetchAll(PDO::FETCH_ASSOC) ?? [] as $fila) {
            $this->acordesPorCantoOrigen[(int) $fila['canto_id']][] = (string) $fila['nombre'];
        }

        $cantosDestino = $this->destino->select(
            'SELECT c.id, c.titulo, c.slug, c.referencia_externa, c.primera_linea,
                    v.id AS version_id, v.contenido_chordpro, v.letra_indexada, v.tono, v.dificultad
               FROM cantos c
               LEFT JOIN canto_versiones v ON v.id = c.version_principal_id
              WHERE c.deleted_at IS NULL'
        );

        foreach ($cantosDestino as $canto) {
            $this->cantosDestinoPorTitulo[$this->claveTitulo((string) $canto['titulo'])][] = $canto;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $cantos
     */
    private function importarAutores(array $cantos): void
    {
        $autoresOrigen = [];

        foreach ($this->origen->query('SELECT * FROM autores')?->fetchAll(PDO::FETCH_ASSOC) ?? [] as $autor) {
            $autoresOrigen[(int) $autor['id']] = $autor;
        }

        foreach ($cantos as $canto) {
            $autorIdOrigen = isset($canto['autor_id']) ? (int) $canto['autor_id'] : 0;
            $nombre = trim((string) ($canto['autor_nombre'] ?? ''));

            if ($autorIdOrigen > 0 && isset($autoresOrigen[$autorIdOrigen])) {
                $this->autorPorIdOrigen[$autorIdOrigen] = $this->importarAutor($autoresOrigen[$autorIdOrigen]);
            } elseif ($nombre !== '') {
                $this->autorIdPorNombre($nombre);
            }
        }
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function importarAutor(array $fila): int
    {
        $nombre = trim((string) ($fila['nombre'] ?? ''));

        if ($this->esAnonimo($nombre)) {
            return $this->autorIdPorNombre('Autor anónimo');
        }

        return $this->autorIdPorNombre($nombre, $fila);
    }

    /**
     * @param array<string, mixed>|null $filaOrigen
     */
    private function autorIdPorNombre(string $nombre, ?array $filaOrigen = null): int
    {
        $nombre = trim($nombre);

        if ($this->esAnonimo($nombre)) {
            $nombre = 'Autor anónimo';
            $filaOrigen = null;
        }

        $alias = self::ALIAS_AUTORES[$this->claveTitulo($nombre)] ?? null;

        if ($alias !== null) {
            $nombre = $alias;
        }

        $nombre = mb_substr($nombre, 0, 150);
        $clave = $this->claveTitulo($nombre);

        if (isset($this->autorPorNombre[$clave])) {
            return $this->autorPorNombre[$clave];
        }

        $existente = $this->destino->first(
            'SELECT id, bio, foto, pais_id, sitio_web, enlaces FROM autores
              WHERE (nombre = :nombre OR slug = :slug) AND deleted_at IS NULL
              ORDER BY id ASC LIMIT 1',
            ['nombre' => $nombre, 'slug' => Slug::generar($nombre)]
        );

        if ($existente !== null) {
            $this->completarAutor((int) $existente['id'], $existente, $filaOrigen);

            return $this->autorPorNombre[$clave] = (int) $existente['id'];
        }

        $ahora = date('Y-m-d H:i:s');
        $foto = $this->copiarFotoAutor($filaOrigen);
        $bio = $this->bioDeAutor($filaOrigen);
        $enlaces = $this->enlacesDeAutor($filaOrigen);

        $id = $this->destino->insert('autores', [
            'ulid' => Ulid::generar(),
            'nombre' => $nombre,
            'slug' => $this->slugLibreAutores($nombre),
            'bio' => $bio,
            'foto' => $foto,
            'pais_id' => $this->paisIdDeAutor($filaOrigen),
            'sitio_web' => $this->textoONull($filaOrigen['pagina_web'] ?? null, 255),
            'enlaces' => $enlaces !== [] ? json_encode($enlaces, JSON_UNESCAPED_SLASHES) : null,
            'es_publico' => (int) ($filaOrigen['perfil_publico'] ?? 1) === 1 ? 1 : 0,
            'es_verificado' => 0,
            'created_at' => $this->fechaONull($filaOrigen['created_at'] ?? null) ?? $ahora,
            'updated_at' => $this->fechaONull($filaOrigen['updated_at'] ?? null) ?? $ahora,
        ]);

        $this->reporte['autores_creados'][] = $nombre;

        return $this->autorPorNombre[$clave] = $id;
    }

    /**
     * Completa un autor que ya existía sin pisar lo que el administrador haya
     * escrito: solo rellena campos vacíos.
     *
     * @param array<string, mixed> $existente
     * @param array<string, mixed>|null $filaOrigen
     */
    private function completarAutor(int $id, array $existente, ?array $filaOrigen): void
    {
        if ($filaOrigen === null) {
            return;
        }

        $cambios = [];
        $bio = $this->bioDeAutor($filaOrigen);

        if (trim((string) ($existente['bio'] ?? '')) === '' && $bio !== null) {
            $cambios['bio'] = $bio;
        }

        if (trim((string) ($existente['foto'] ?? '')) === '') {
            $foto = $this->copiarFotoAutor($filaOrigen);

            if ($foto !== null) {
                $cambios['foto'] = $foto;
            }
        }

        if (($existente['pais_id'] ?? null) === null) {
            $paisId = $this->paisIdDeAutor($filaOrigen);

            if ($paisId !== null) {
                $cambios['pais_id'] = $paisId;
            }
        }

        if (trim((string) ($existente['sitio_web'] ?? '')) === '') {
            $sitio = $this->textoONull($filaOrigen['pagina_web'] ?? null, 255);

            if ($sitio !== null) {
                $cambios['sitio_web'] = $sitio;
            }
        }

        $enlacesActuales = json_decode((string) ($existente['enlaces'] ?? '{}'), true) ?: [];

        if ($enlacesActuales === []) {
            $enlaces = $this->enlacesDeAutor($filaOrigen);

            if ($enlaces !== []) {
                $cambios['enlaces'] = json_encode($enlaces, JSON_UNESCAPED_SLASHES);
            }
        }

        if ($cambios === []) {
            return;
        }

        $cambios['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $columna): string => "{$columna} = :{$columna}", array_keys($cambios)));

        $this->destino->execute("UPDATE autores SET {$asignaciones} WHERE id = :id", [...$cambios, 'id' => $id]);
        $this->reporte['autores_actualizados'][] = (string) $filaOrigen['nombre'];
    }

    /**
     * @param array<string, mixed>|null $fila
     */
    private function bioDeAutor(?array $fila): ?string
    {
        if ($fila === null) {
            return null;
        }

        $bio = SanitizadorHtml::limpiar($fila['bio'] ?? null);

        if (trim(strip_tags($bio)) === '' && trim((string) ($fila['biografia'] ?? '')) !== '') {
            $texto = htmlspecialchars((string) $fila['biografia'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $bio = SanitizadorHtml::limpiar('<p>' . nl2br($texto) . '</p>');
        }

        return trim(strip_tags($bio)) === '' ? null : $bio;
    }

    /**
     * @param array<string, mixed>|null $fila
     * @return array<string, string>
     */
    private function enlacesDeAutor(?array $fila): array
    {
        if ($fila === null) {
            return [];
        }

        $enlaces = [];

        foreach (['instagram', 'youtube', 'spotify'] as $clave) {
            $url = $this->limpiarUrl($fila[$clave] ?? null);

            if ($url !== null) {
                $enlaces[$clave] = $url;
            }
        }

        return $enlaces;
    }

    /**
     * @param array<string, mixed>|null $fila
     */
    private function paisIdDeAutor(?array $fila): ?int
    {
        if ($fila === null || empty($fila['pais_id'])) {
            return null;
        }

        $iso2 = $this->iso2PorPaisOrigen[(int) $fila['pais_id']] ?? null;

        return $iso2 !== null ? ($this->paisPorIso2[$iso2] ?? null) : null;
    }

    /**
     * @param array<string, mixed>|null $fila
     */
    private function copiarFotoAutor(?array $fila): ?string
    {
        if ($this->simular || $this->subidas === null || $this->uploadsOrigen === null || $fila === null) {
            return null;
        }

        $imagen = trim((string) ($fila['imagen'] ?? ''));

        if ($imagen === '') {
            return null;
        }

        $candidatos = [
            $this->uploadsOrigen . '/autores/' . $imagen,
            $this->uploadsOrigen . '/' . $imagen,
        ];

        foreach ($candidatos as $ruta) {
            if (!is_file($ruta)) {
                continue;
            }

            try {
                return $this->subidas->guardarImagenDesdeRuta($ruta, 'autores', $this->adminId);
            } catch (\Throwable $error) {
                $this->reporte['avisos'][] = 'No se pudo copiar la foto de «'
                    . ($fila['nombre'] ?? '?') . '»: ' . $error->getMessage();

                return null;
            }
        }

        $this->reporte['avisos'][] = 'No se encontró la foto «' . $imagen . '» de «'
            . ($fila['nombre'] ?? '?') . '» en ' . $this->uploadsOrigen . '.';

        return null;
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function importarCanto(array $fila): void
    {
        $titulo = trim((string) ($fila['titulo'] ?? ''));
        $referencia = self::PREFIJO_REFERENCIA . trim((string) ($fila['uuid'] ?? ''));

        if ($referencia === self::PREFIJO_REFERENCIA) {
            $referencia = self::PREFIJO_REFERENCIA . 'id-' . (int) ($fila['id'] ?? 0);
        }

        $yaImportado = $this->destino->first(
            'SELECT id, titulo FROM cantos WHERE referencia_externa = :referencia LIMIT 1',
            ['referencia' => $referencia]
        );

        if ($yaImportado !== null) {
            $this->reporte['omitidos'][] = [
                'titulo' => $titulo,
                'motivo' => 'ya importado (canto #' . $yaImportado['id'] . ')',
            ];

            return;
        }

        $letra = $this->limpiarLetra((string) ($fila['letra'] ?? ''));

        if ($titulo === '' || $letra === '') {
            $this->reporte['avisos'][] = 'Canto #' . ($fila['id'] ?? '?') . ' omitido: sin título o sin letra.';

            return;
        }

        $contenido = $this->prepararChordPro($letra);
        $letraIndexada = ChordProSimple::letraSinAcordes($contenido);

        if ($letraIndexada === '') {
            $this->reporte['avisos'][] = '«' . $titulo . '»: la letra quedó vacía al limpiar el HTML, se omite.';

            return;
        }

        $candidato = $this->buscarCantoEquivalente($titulo, $letraIndexada);

        if ($candidato !== null) {
            $this->vincularCanto($candidato, $fila, $referencia, $contenido, $letraIndexada);

            return;
        }

        $this->crearCanto($fila, $referencia, $contenido, $letraIndexada);
    }

    /**
     * Convierte el HTML de Quill en texto plano conservando los saltos de
     * línea. El bloque `<pre>` es el formato normal del origen; las pocas
     * filas con `<p>` se tratan aparte.
     */
    private function limpiarLetra(string $letra): string
    {
        $letra = str_replace(["\r\n", "\r"], "\n", $letra);
        $texto = $letra;

        if (preg_match('/<pre[^>]*>(.*?)<\/pre>/is', $letra, $coincidencia) === 1) {
            $texto = $coincidencia[1];
        }

        $texto = preg_replace('/<br\s*\/?>/i', "\n", $texto) ?? $texto;
        $texto = preg_replace('/<\/(p|div|h[1-6]|li|tr)>/i', "\n", $texto) ?? $texto;
        $texto = strip_tags($texto);
        $texto = html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = str_replace(["\u{00A0}", "\u{200B}", "\u{FEFF}"], ' ', $texto);
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        $texto = preg_replace('/[ \t]+$/m', '', $texto) ?? $texto;
        $texto = preg_replace('/\n{3,}/', "\n\n", $texto) ?? $texto;

        return trim($texto);
    }

    private function prepararChordPro(string $letra): string
    {
        // La conversión respeta lo que ya venga entre corchetes, así que es
        // segura tanto para las filas con acordes encima como para las que ya
        // estaban en ChordPro.
        $contenido = ChordProDesdeEncima::convertir($letra);
        $contenido = str_replace(["\r\n", "\r"], "\n", $contenido);
        $contenido = preg_replace('/[ \t]+$/m', '', $contenido) ?? $contenido;
        $contenido = preg_replace('/\n{3,}/', "\n\n", $contenido) ?? $contenido;

        return trim($contenido);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buscarCantoEquivalente(string $titulo, string $letraIndexada): ?array
    {
        $candidatos = $this->cantosDestinoPorTitulo[$this->claveTitulo($titulo)] ?? [];
        $mejor = null;
        $mejorPuntaje = 0.0;

        foreach ($candidatos as $candidato) {
            // Un canto que ya tiene referencia pertenece a otra fila del
            // origen: no se puede volver a enlazar ni sobrescribir.
            if (($candidato['referencia_externa'] ?? null) !== null) {
                continue;
            }

            $puntaje = $this->similitudLetra($letraIndexada, (string) ($candidato['letra_indexada'] ?? ''));

            if ($puntaje > $mejorPuntaje) {
                $mejorPuntaje = $puntaje;
                $mejor = $candidato;
            }
        }

        return $mejorPuntaje >= 0.98 ? $mejor : null;
    }

    private function similitudLetra(string $a, string $b): float
    {
        $a = $this->normalizarLetra($a);
        $b = $this->normalizarLetra($b);

        if ($a === '' || $b === '') {
            return 0.0;
        }

        if ($a === $b) {
            return 1.0;
        }

        $menor = min(mb_strlen($a, 'UTF-8'), mb_strlen($b, 'UTF-8'));
        $mayor = max(mb_strlen($a, 'UTF-8'), mb_strlen($b, 'UTF-8'));

        // Una importación parcial anterior puede haber guardado solo el
        // primer verso: si lo guardado está contenido en la letra completa,
        // es la misma canción aunque la longitud no coincida.
        if ($menor >= 200 && ($menor / $mayor) >= 0.25 && (str_contains($a, $b) || str_contains($b, $a))) {
            return 0.99;
        }

        similar_text($a, $b, $porcentaje);

        return $porcentaje / 100;
    }

    private function normalizarLetra(string $letra): string
    {
        $letra = ChordProSimple::letraSinAcordes($letra);
        $letra = preg_replace('/\(\d+\)/u', ' ', $letra) ?? $letra;
        $letra = preg_replace('/\b\d+\b/u', ' ', $letra) ?? $letra;
        $letra = str_replace('-', ' ', Slug::generar($letra));

        return trim(preg_replace('/\s+/u', ' ', $letra) ?? $letra);
    }

    private function claveTitulo(string $titulo): string
    {
        $titulo = preg_replace('/\([^)]*\)/u', ' ', $titulo) ?? $titulo;

        return Slug::generar($titulo);
    }

    /**
     * @param array<string, mixed> $candidato
     * @param array<string, mixed> $fila
     */
    private function vincularCanto(array $candidato, array $fila, string $referencia, string $contenido, string $letraIndexada): void
    {
        $cantoId = (int) $candidato['id'];
        $versionId = (int) ($candidato['version_id'] ?? 0);
        $ahora = date('Y-m-d H:i:s');

        $this->destino->execute(
            'UPDATE cantos SET referencia_externa = :referencia, updated_at = :ahora WHERE id = :id',
            ['referencia' => $referencia, 'ahora' => $ahora, 'id' => $cantoId]
        );

        $tono = $this->textoONull($fila['tono'] ?? null, 10);
        $dificultad = $this->dificultadONull($fila['nivel_dificultad'] ?? null);

        if ($versionId === 0) {
            $versionId = $this->destino->insert('canto_versiones', [
                'ulid' => Ulid::generar(),
                'canto_id' => $cantoId,
                'tipo' => 'oficial',
                'nombre' => 'Versión principal',
                'contenido_chordpro' => $contenido,
                'letra_indexada' => $letraIndexada,
                'tono' => $tono,
                'dificultad' => $dificultad,
                'licencia' => 'todos_derechos_con_permiso',
                'estado' => $this->estadoDeFila($fila),
                'es_verificada' => 0,
                'creado_por' => $this->adminId,
                'created_at' => $this->fechaONull($fila['created_at'] ?? null) ?? $ahora,
                'updated_at' => $ahora,
            ]);

            $this->destino->execute(
                'UPDATE cantos SET version_principal_id = :version WHERE id = :id',
                ['version' => $versionId, 'id' => $cantoId]
            );
        } else {
            $letraDestino = (string) ($candidato['letra_indexada'] ?? '');
            $actualizarContenido = $this->debeActualizarContenido($letraDestino, $letraIndexada);

            if ($actualizarContenido) {
                $this->destino->execute(
                    'UPDATE canto_versiones
                        SET contenido_chordpro = :contenido,
                            letra_indexada = :letra,
                            tono = COALESCE(tono, :tono),
                            dificultad = COALESCE(dificultad, :dificultad),
                            updated_at = :ahora
                      WHERE id = :id',
                    [
                        'contenido' => $contenido,
                        'letra' => $letraIndexada,
                        'tono' => $tono,
                        'dificultad' => $dificultad,
                        'ahora' => $ahora,
                        'id' => $versionId,
                    ]
                );

                $this->destino->execute(
                    'UPDATE cantos SET primera_linea = :primera_linea, updated_at = :ahora WHERE id = :id',
                    [
                        'primera_linea' => $this->primeraLinea($contenido),
                        'ahora' => $ahora,
                        'id' => $cantoId,
                    ]
                );
            } elseif ($candidato['tono'] === null && $tono !== null) {
                $this->destino->execute(
                    'UPDATE canto_versiones SET tono = :tono, updated_at = :ahora WHERE id = :id',
                    ['tono' => $tono, 'ahora' => $ahora, 'id' => $versionId]
                );
            }
        }

        $this->completarRelaciones($cantoId, $versionId, $fila, $contenido);

        $this->reporte['vinculados'][] = [
            'id' => $cantoId,
            'titulo' => (string) $fila['titulo'],
            'nota' => $this->debeActualizarContenido((string) ($candidato['letra_indexada'] ?? ''), $letraIndexada)
                ? 'letra completada desde el origen'
                : 'enlazado sin duplicar',
        ];
    }

    private function debeActualizarContenido(string $letraDestino, string $letraOrigen): bool
    {
        $destino = mb_strlen($this->normalizarLetra($letraDestino), 'UTF-8');
        $origen = mb_strlen($this->normalizarLetra($letraOrigen), 'UTF-8');

        return $destino === 0 || $origen > ($destino * 1.15);
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function crearCanto(array $fila, string $referencia, string $contenido, string $letraIndexada): void
    {
        $titulo = trim((string) $fila['titulo']);
        $ahora = date('Y-m-d H:i:s');
        $creado = $this->fechaONull($fila['created_at'] ?? null) ?? $ahora;
        $actualizado = $this->fechaONull($fila['updated_at'] ?? null) ?? $creado;
        $estado = $this->estadoDeFila($fila);

        $cantoId = $this->destino->insert('cantos', [
            'ulid' => Ulid::generar(),
            'titulo' => mb_substr($titulo, 0, 200),
            'slug' => $this->slugLibreCantos($titulo),
            'referencia_externa' => $referencia,
            'primera_linea' => $this->primeraLinea($contenido),
            'idioma' => $this->textoONull($fila['idioma'] ?? 'es', 10) ?? 'es',
            'texto_liturgico' => 'no_aplica',
            'estado' => $estado,
            'total_favoritos' => max(0, (int) ($fila['total_favoritos'] ?? 0)),
            'total_me_gusta' => max(0, (int) ($fila['total_likes'] ?? 0)),
            'creado_por' => $this->adminId,
            'actualizado_por' => $this->adminId,
            'publicado_at' => $estado === 'publicado' ? $creado : null,
            'created_at' => $creado,
            'updated_at' => $actualizado,
        ]);

        $versionId = $this->destino->insert('canto_versiones', [
            'ulid' => Ulid::generar(),
            'canto_id' => $cantoId,
            'tipo' => 'oficial',
            'nombre' => 'Versión principal',
            'contenido_chordpro' => $contenido,
            'letra_indexada' => $letraIndexada,
            'tono' => $this->textoONull($fila['tono'] ?? null, 10),
            'dificultad' => $this->dificultadONull($fila['nivel_dificultad'] ?? null),
            'licencia' => 'todos_derechos_con_permiso',
            'estado' => $estado,
            'es_verificada' => 0,
            'creado_por' => $this->adminId,
            'created_at' => $creado,
            'updated_at' => $actualizado,
        ]);

        $this->destino->execute(
            'UPDATE cantos SET version_principal_id = :version, updated_at = :ahora WHERE id = :id',
            ['version' => $versionId, 'ahora' => $actualizado, 'id' => $cantoId]
        );

        $this->importarCreditos($cantoId, $fila);
        $this->importarCategorias($cantoId, $fila);
        $this->importarMedios($cantoId, $versionId, $fila);
        $this->importarAcordes($cantoId, $fila, $contenido);

        $this->reporte['importados'][] = [
            'id' => $cantoId,
            'titulo' => $titulo,
            'estado' => $estado,
        ];
    }

    /**
     * Reemplaza las relaciones de un canto ya existente con las del origen.
     * Se usa solo al enlazar una importación parcial anterior: esas filas
     * nacieron del mismo `lecantare_db`, así que el origen es la fuente de
     * verdad y no tiene sentido conservar clasificaciones que no están en él.
     * Las relaciones nuevas se insertan justo después.
     *
     * @param array<string, mixed> $fila
     */
    private function completarRelaciones(int $cantoId, int $versionId, array $fila, string $contenido): void
    {
        foreach (['canto_creditos', 'canto_momentos', 'canto_tiempos', 'canto_tags', 'canto_medios', 'canto_acordes'] as $tabla) {
            $this->destino->execute(
                "DELETE FROM {$tabla} WHERE canto_id = :canto_id",
                ['canto_id' => $cantoId]
            );
        }

        $this->importarCreditos($cantoId, $fila);
        $this->importarCategorias($cantoId, $fila);
        $this->importarMedios($cantoId, $versionId, $fila);
        $this->importarAcordes($cantoId, $fila, $contenido);
    }

    /**
     * Créditos de letra y música. El origen repite el mismo nombre en
     * `autor_nombre` y `compositor` para casi todos los cantos, así que el
     * caso normal es un único crédito «letra y música».
     *
     * @param array<string, mixed> $fila
     */
    private function importarCreditos(int $cantoId, array $fila): void
    {
        $autor = trim((string) ($fila['autor_nombre'] ?? ''));
        $compositor = trim((string) ($fila['compositor'] ?? ''));
        $autorIdOrigen = isset($fila['autor_id']) ? (int) $fila['autor_id'] : 0;
        $autorMapeado = $this->autorPorIdOrigen[$autorIdOrigen] ?? null;

        $autorAnonimo = $this->esAnonimo($autor) && $autorMapeado === null;
        $compositorAnonimo = $this->esAnonimo($compositor);
        $creditos = [];

        if ($autorAnonimo && $compositorAnonimo) {
            $creditos[] = ['autor' => 'Autor anónimo', 'rol' => 'letra_musica'];
        } elseif ($autorAnonimo) {
            $creditos[] = ['autor' => 'Autor anónimo', 'rol' => 'letra'];
            $creditos[] = ['autor' => $compositor, 'rol' => 'musica'];
        } elseif ($compositorAnonimo) {
            $creditos[] = ['autor' => $autor, 'rol' => 'letra_musica'];
        } elseif (mb_strtolower($autor, 'UTF-8') === mb_strtolower($compositor, 'UTF-8')) {
            $creditos[] = ['autor' => $autor, 'rol' => 'letra_musica'];
        } else {
            $creditos[] = ['autor' => $autor, 'rol' => 'letra'];
            $creditos[] = ['autor' => $compositor, 'rol' => 'musica'];
        }

        $coautor = trim((string) ($fila['coautor'] ?? ''));

        if ($coautor !== '') {
            $creditos[] = ['autor' => $coautor, 'rol' => 'letra_musica'];
        }

        $vistos = [];
        $orden = 0;

        foreach ($creditos as $credito) {
            $autorId = $credito['rol'] !== 'letra_musica' && $credito['autor'] === $autor && $autorMapeado !== null
                ? $autorMapeado
                : $this->autorIdPorNombre($credito['autor']);

            $clave = $autorId . '|' . $credito['rol'];

            if (isset($vistos[$clave])) {
                continue;
            }

            $vistos[$clave] = true;

            $this->destino->execute(
                'INSERT IGNORE INTO canto_creditos (canto_id, autor_id, rol, orden)
                 VALUES (:canto_id, :autor_id, :rol, :orden)',
                [
                    'canto_id' => $cantoId,
                    'autor_id' => $autorId,
                    'rol' => $credito['rol'],
                    'orden' => $orden++,
                ]
            );
        }
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function importarCategorias(int $cantoId, array $fila): void
    {
        $categorias = $this->categoriasDeCanto((int) $fila['id']);

        if ($categorias === [] && ($fila['categoria_nombre'] ?? null) !== null) {
            $categorias[] = [
                'nombre' => (string) $fila['categoria_nombre'],
                'slug' => (string) ($fila['categoria_slug'] ?? ''),
            ];
        }

        $momentosVistos = [];
        $tiemposVistos = [];
        $tagsVistos = [];

        foreach ($categorias as $categoria) {
            $clasificacion = $this->clasificarCategoria($categoria);

            if ($clasificacion['momento'] !== null) {
                $momentoId = $this->momentoId($clasificacion['momento']);

                if ($momentoId === null) {
                    $this->reporte['avisos'][] = '«' . $fila['titulo'] . '»: no existe el momento «'
                        . $clasificacion['momento'] . '» en CantaMisa.';

                    continue;
                }

                if (!isset($momentosVistos[$momentoId])) {
                    $momentosVistos[$momentoId] = true;
                    $this->destino->execute(
                        'INSERT IGNORE INTO canto_momentos (canto_id, momento_id) VALUES (:canto_id, :momento_id)',
                        ['canto_id' => $cantoId, 'momento_id' => $momentoId]
                    );
                }

                continue;
            }

            if ($clasificacion['tag'] !== null) {
                $tagId = $this->tagId($clasificacion['tag']);

                if (!isset($tagsVistos[$tagId])) {
                    $tagsVistos[$tagId] = true;
                    $this->destino->execute(
                        'INSERT IGNORE INTO canto_tags (canto_id, tag_id) VALUES (:canto_id, :tag_id)',
                        ['canto_id' => $cantoId, 'tag_id' => $tagId]
                    );
                }
            }

            if ($clasificacion['tiempo'] !== null) {
                $tiempoId = $this->tiempoId($clasificacion['tiempo']);

                if (!isset($tiemposVistos[$tiempoId])) {
                    $tiemposVistos[$tiempoId] = true;
                    $this->destino->execute(
                        'INSERT IGNORE INTO canto_tiempos (canto_id, tiempo_id) VALUES (:canto_id, :tiempo_id)',
                        ['canto_id' => $cantoId, 'tiempo_id' => $tiempoId]
                    );
                }
            }
        }
    }

    /**
     * @return array<int, array{nombre: string, slug: string}>
     */
    private function categoriasDeCanto(int $cantoId): array
    {
        $consulta = $this->origen->prepare(
            'SELECT cat.nombre, cat.slug
               FROM canto_categorias cc
               INNER JOIN categorias cat ON cat.id = cc.categoria_id
              WHERE cc.canto_id = :canto_id
              ORDER BY cc.id ASC'
        );
        $consulta->execute(['canto_id' => $cantoId]);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{nombre: string, slug: string} $categoria
     * @return array{momento: ?string, tag: ?string, tiempo: ?array{nombre: string, slug: string, color: string}}
     */
    private function clasificarCategoria(array $categoria): array
    {
        $slug = trim((string) ($categoria['slug'] ?? ''));

        if ($slug === '') {
            $slug = Slug::generar((string) $categoria['nombre']);
        }

        if (isset(self::MOMENTOS[$slug])) {
            return ['momento' => self::MOMENTOS[$slug], 'tag' => null, 'tiempo' => null];
        }

        if (isset(self::TEMAS[$slug])) {
            return [
                'momento' => null,
                'tag' => self::TEMAS[$slug]['tag'],
                'tiempo' => self::TEMAS[$slug]['tiempo'],
            ];
        }

        return ['momento' => null, 'tag' => (string) $categoria['nombre'], 'tiempo' => null];
    }

    private function momentoId(string $nombre): ?int
    {
        if (isset($this->momentoPorNombre[$nombre])) {
            return $this->momentoPorNombre[$nombre];
        }

        // En el destino conviven filas duplicadas de una siembra anterior
        // (con slugs rotos como «aclamaci-on»): se elige la más antigua por
        // id, que es la canónica.
        $fila = $this->destino->first(
            'SELECT id FROM momentos_liturgicos WHERE nombre = :nombre ORDER BY id ASC LIMIT 1',
            ['nombre' => $nombre]
        );

        return $fila !== null ? ($this->momentoPorNombre[$nombre] = (int) $fila['id']) : null;
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function importarMedios(int $cantoId, int $versionId, array $fila): void
    {
        $medios = [
            'youtube' => $fila['youtube_url'] ?? null,
            'spotify' => $fila['spotify_url'] ?? null,
        ];

        $orden = 0;

        foreach ($medios as $tipo => $url) {
            $url = $this->limpiarUrl($url);

            if ($url === null) {
                continue;
            }

            $existe = (int) $this->destino->scalar(
                'SELECT COUNT(*) FROM canto_medios WHERE canto_id = :canto_id AND tipo = :tipo',
                ['canto_id' => $cantoId, 'tipo' => $tipo]
            );

            if ($existe > 0) {
                continue;
            }

            if (mb_strlen($url, 'UTF-8') > 255 || filter_var($url, FILTER_VALIDATE_URL) === false) {
                $this->reporte['avisos'][] = '«' . $fila['titulo'] . '»: URL de ' . $tipo . ' inválida, se omite.';

                continue;
            }

            $this->destino->insert('canto_medios', [
                'canto_id' => $cantoId,
                'version_id' => $versionId > 0 ? $versionId : null,
                'tipo' => $tipo,
                'url' => $url,
                'orden' => $orden++,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        foreach (['youtube_cover_url', 'spotify_cover_url'] as $campo) {
            if (trim((string) ($fila[$campo] ?? '')) !== '') {
                // El origen guarda un enlace de la versión cover sin guardar
                // su letra. En CantaMisa una versión cover exige contenido
                // propio, así que no se inventa una: se cuenta para el aviso
                // final y se revisa a mano.
                $this->reporte['enlaces_cover_omitidos']++;
            }
        }

        $this->importarPartitura($cantoId, $fila);
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function importarPartitura(int $cantoId, array $fila): void
    {
        $archivo = $this->partituraPorCantoOrigen[(int) $fila['id']]
            ?? trim((string) ($fila['partitura_pdf'] ?? ''));

        if ($archivo === '') {
            return;
        }

        $existe = (int) $this->destino->scalar(
            "SELECT COUNT(*) FROM canto_medios WHERE canto_id = :canto_id AND tipo = 'partitura_pdf'",
            ['canto_id' => $cantoId]
        );

        if ($existe > 0) {
            return;
        }

        $ruta = $this->rutaArchivoOrigen($archivo);

        if ($ruta === null) {
            $this->reporte['partituras_faltantes'][] = [
                'titulo' => (string) $fila['titulo'],
                'archivo' => $archivo,
            ];

            return;
        }

        if ($this->simular || $this->subidas === null) {
            return;
        }

        try {
            $ulid = $this->subidas->guardarPdfDesdeRuta($ruta, 'partituras', $this->adminId);

            $this->destino->insert('canto_medios', [
                'canto_id' => $cantoId,
                'version_id' => null,
                'tipo' => 'partitura_pdf',
                'url' => '/media/' . $ulid,
                'orden' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $error) {
            $this->reporte['avisos'][] = '«' . $fila['titulo'] . '»: no se pudo copiar la partitura: '
                . $error->getMessage();
        }
    }

    private function rutaArchivoOrigen(string $archivo): ?string
    {
        if ($this->uploadsOrigen === null) {
            return null;
        }

        $archivo = str_replace('\\', '/', $archivo);
        $nombre = basename($archivo);

        $candidatos = [
            $this->uploadsOrigen . '/' . ltrim($archivo, '/'),
            $this->uploadsOrigen . '/partituras/' . $nombre,
            $this->uploadsOrigen . '/' . $nombre,
        ];

        foreach (array_unique($candidatos) as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $fila
     */
    private function importarAcordes(int $cantoId, array $fila, string $contenido): void
    {
        $candidatos = $this->acordesPorCantoOrigen[(int) $fila['id']] ?? [];

        foreach (ChordProSimple::acordesUnicos($contenido) as $acorde) {
            $candidatos[] = $acorde;
        }

        $vistos = [];

        foreach ($candidatos as $candidato) {
            $acorde = $this->acordeNormalizado((string) $candidato);
            $nombre = mb_substr($acorde['nombre'], 0, 32);
            $clave = mb_strtolower($nombre, 'UTF-8');

            if ($nombre === '' || isset($vistos[$clave])) {
                continue;
            }

            $vistos[$clave] = true;

            if ($acorde['id'] === null) {
                $this->acordesSinCatalogo[$nombre] = true;
            }

            $this->destino->execute(
                'INSERT IGNORE INTO canto_acordes (canto_id, nombre, acorde_id)
                 VALUES (:canto_id, :nombre, :acorde_id)',
                [
                    'canto_id' => $cantoId,
                    'nombre' => $nombre,
                    'acorde_id' => $acorde['id'],
                ]
            );
        }
    }

    /**
     * @return array{nombre: string, id: ?int}
     */
    private function acordeNormalizado(string $nombre): array
    {
        $original = trim(str_replace(['♯', '♭'], ['#', 'b'], $nombre));
        $original = preg_replace('/\s+/u', '', $original) ?? $original;

        if ($original === '') {
            return ['nombre' => '', 'id' => null];
        }

        $claveOriginal = mb_strtolower($original, 'UTF-8');

        if (isset($this->acordePorNombre[$claveOriginal])) {
            return $this->acordePorNombre[$claveOriginal];
        }

        $enarmonico = $this->aNotacionSostenida($original);
        $claveEnarmonica = mb_strtolower($enarmonico, 'UTF-8');

        if (isset($this->acordePorNombre[$claveEnarmonica])) {
            return $this->acordePorNombre[$claveEnarmonica];
        }

        if (str_contains($original, '/')) {
            $base = substr($original, 0, (int) strpos($original, '/'));
            $claveBase = mb_strtolower($base, 'UTF-8');

            if (isset($this->acordePorNombre[$claveBase])) {
                return $this->acordePorNombre[$claveBase];
            }

            $baseEnarmonica = $this->aNotacionSostenida($base);
            $claveBaseEnarmonica = mb_strtolower($baseEnarmonica, 'UTF-8');

            if (isset($this->acordePorNombre[$claveBaseEnarmonica])) {
                return $this->acordePorNombre[$claveBaseEnarmonica];
            }
        }

        return ['nombre' => $original, 'id' => null];
    }

    private function aNotacionSostenida(string $nombre): string
    {
        $latinos = [
            'Do' => 'C', 'Re' => 'D', 'Mi' => 'E', 'Fa' => 'F',
            'Sol' => 'G', 'La' => 'A', 'Si' => 'B',
        ];

        foreach ($latinos as $latino => $letra) {
            if (str_starts_with($nombre, $latino)) {
                $nombre = $letra . substr($nombre, strlen($latino));
                break;
            }
        }

        if (preg_match('/^([A-G])b(.*)$/u', $nombre, $coincidencia) === 1) {
            $equivalentes = [
                'C' => 'B', 'D' => 'C#', 'E' => 'D#', 'F' => 'E',
                'G' => 'F', 'A' => 'G', 'B' => 'A#',
            ];

            return $equivalentes[$coincidencia[1]] . $coincidencia[2];
        }

        return $nombre;
    }

    private function estadoDeFila(array $fila): string
    {
        return match ((int) ($fila['activo'] ?? 0)) {
            1 => 'publicado',
            2 => 'en_revision',
            default => 'archivado',
        };
    }

    private function primeraLinea(string $contenido): ?string
    {
        $primera = ChordProSimple::primeraLinea($contenido);

        return $primera !== null ? mb_substr($primera, 0, 255) : null;
    }

    private function slugLibreCantos(string $titulo): string
    {
        $base = mb_substr(Slug::generar($titulo) ?: 'canto', 0, 200);
        $slug = $base;
        $sufijo = 2;

        while ($this->destino->scalar('SELECT id FROM cantos WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    private function slugLibreAutores(string $nombre): string
    {
        $base = mb_substr(Slug::generar($nombre) ?: 'autor', 0, 130);
        $slug = $base;
        $sufijo = 2;

        while ($this->destino->scalar('SELECT id FROM autores WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    private function tagId(string $nombre): int
    {
        $nombre = mb_substr(trim($nombre), 0, 60);
        $clave = mb_strtolower($nombre, 'UTF-8');
        $slugBase = mb_substr(Slug::generar($nombre) ?: 'tag', 0, 50);

        if (isset($this->tagPorSlug[$clave])) {
            return $this->tagPorSlug[$clave];
        }

        $fila = $this->destino->first(
            'SELECT id FROM tags WHERE nombre = :nombre ORDER BY id ASC LIMIT 1',
            ['nombre' => $nombre]
        );

        if ($fila === null) {
            $fila = $this->destino->first(
                'SELECT id FROM tags WHERE slug = :slug ORDER BY id ASC LIMIT 1',
                ['slug' => $slugBase]
            );
        }

        if ($fila !== null) {
            return $this->tagPorSlug[$clave] = (int) $fila['id'];
        }

        $ahora = date('Y-m-d H:i:s');
        $slug = $this->slugLibreTags($nombre);
        $id = $this->destino->insert('tags', [
            'nombre' => $nombre,
            'slug' => $slug,
            'creado_por' => $this->adminId,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        $this->reporte['tags_creados'][] = $nombre;

        return $this->tagPorSlug[$clave] = $id;
    }

    private function slugLibreTags(string $nombre): string
    {
        $base = mb_substr(Slug::generar($nombre) ?: 'tag', 0, 50);
        $slug = $base;
        $sufijo = 2;

        while ($this->destino->scalar('SELECT id FROM tags WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    /**
     * @param array{nombre: string, slug: string, color: string} $tiempo
     */
    private function tiempoId(array $tiempo): int
    {
        if (isset($this->tiempoPorSlug[$tiempo['slug']])) {
            return $this->tiempoPorSlug[$tiempo['slug']];
        }

        $fila = $this->destino->first(
            'SELECT id FROM tiempos_liturgicos WHERE slug = :slug LIMIT 1',
            ['slug' => $tiempo['slug']]
        );

        if ($fila !== null) {
            return $this->tiempoPorSlug[$tiempo['slug']] = (int) $fila['id'];
        }

        $ahora = date('Y-m-d H:i:s');
        $orden = (int) $this->destino->scalar('SELECT COALESCE(MAX(orden), 0) FROM tiempos_liturgicos');

        $id = $this->destino->insert('tiempos_liturgicos', [
            'nombre' => $tiempo['nombre'],
            'slug' => $tiempo['slug'],
            'color' => $tiempo['color'],
            'orden' => $orden + 1,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        $this->reporte['tiempos_creados'][] = $tiempo['nombre'];

        return $this->tiempoPorSlug[$tiempo['slug']] = $id;
    }

    private function esAnonimo(string $nombre): bool
    {
        return in_array(mb_strtolower(trim($nombre), 'UTF-8'), self::NOMBRES_ANONIMOS, true);
    }

    private function limpiarUrl(mixed $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        // El origen guarda URLs con entidades HTML anidadas
        // (&amp;amp;amp;list=...). Se decodifican hasta estabilizarse.
        for ($i = 0; $i < 4; $i++) {
            $decodificada = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if ($decodificada === $url) {
                break;
            }

            $url = $decodificada;
        }

        return trim($url);
    }

    private function dificultadONull(mixed $valor): ?string
    {
        $valor = trim((string) $valor);

        return in_array($valor, ['facil', 'intermedio', 'avanzado'], true) ? $valor : null;
    }

    private function textoONull(mixed $valor, int $limite): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        return mb_substr($valor, 0, $limite);
    }

    private function fechaONull(mixed $valor): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '' || $valor === '0000-00-00 00:00:00') {
            return null;
        }

        return $valor;
    }
}
