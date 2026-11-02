<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Database;
use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Models\Usuario;
use CantaMisa\Repositories\AcordeRepository;
use CantaMisa\Repositories\AutorRepository;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Repositories\CantoVersionRepository;
use CantaMisa\Repositories\MomentoLiturgicoRepository;
use CantaMisa\Repositories\TagRepository;
use CantaMisa\Repositories\TiempoLiturgicoRepository;
use CantaMisa\Support\ChordProDesdeEncima;
use CantaMisa\Support\ChordProSimple;
use CantaMisa\Support\Slug;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Ulid;

/**
 * Altas, editions y bajas de cantos desde /admin/cantos.
 *
 * Un canto se guarda siempre con su versión principal en ChordPro: si el texto
 * entra en el formato de "acordes encima de la letra" se convierte aquí
 * (§7.1), de modo que lo que se persiste usa los corchetes `[Acorde]` que el
 * visor necesita para identificar, mostrar el diagrama y transponer.
 */
final class CantoAdminService
{
    private const FORMATOS = ['auto', 'chordpro', 'encima'];
    private const ROLES = ['letra', 'musica', 'letra_musica', 'arreglo', 'traduccion', 'adaptacion'];
    private const ESTADOS = ['borrador', 'en_revision', 'publicado', 'archivado'];
    private const MEDIOS = ['youtube', 'spotify'];
    private const LICENCIAS = [
        'todos_derechos_con_permiso',
        'uso_liturgico_libre',
        'cc_by_nc_nd',
        'cc_by_sa',
        'dominio_publico',
    ];
    private const DIFICULTADES = ['facil', 'intermedio', 'avanzado'];
    private const TONOS = ['C', 'C#', 'Db', 'D', 'D#', 'Eb', 'E', 'F', 'F#', 'Gb', 'G', 'G#', 'Ab', 'A', 'A#', 'Bb', 'B'];

    public function __construct(
        private readonly Database $db,
        private readonly CantoRepository $cantos,
        private readonly CantoVersionRepository $versiones,
        private readonly AutorRepository $autores,
        private readonly MomentoLiturgicoRepository $momentos,
        private readonly TiempoLiturgicoRepository $tiempos,
        private readonly AcordeRepository $acordes,
        private readonly TagRepository $tags,
        private readonly SubidaArchivo $subidaArchivo,
    ) {
    }

    /* ----------------------------- consultas ----------------------------- */

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null, ?string $estado = null): array
    {
        return $this->cantos->listarTodosAdmin($busqueda, $estado);
    }

    public function contarTodos(?string $estado = null): int
    {
        return $this->cantos->contarTodosAdmin($estado);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarAutores(): array
    {
        return $this->autores->listarTodosAdmin();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarMomentos(): array
    {
        return $this->momentos->listarTodos();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTiempos(): array
    {
        return $this->tiempos->listarTodos();
    }

    /**
     * Nombres de los tags que ya existen, para las sugerencias del formulario.
     *
     * @return array<int, string>
     */
    public function nombresDeTags(): array
    {
        return $this->tags->nombres();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarAcordes(): array
    {
        return $this->acordes->listarTodos();
    }

    /** @return array<int, string> */
    public function roles(): array
    {
        return self::ROLES;
    }

    /** @return array<int, string> */
    public function estados(): array
    {
        return self::ESTADOS;
    }

    /** @return array<int, string> */
    public function licencias(): array
    {
        return self::LICENCIAS;
    }

    /** @return array<int, string> */
    public function dificultades(): array
    {
        return self::DIFICULTADES;
    }

    /** @return array<int, string> */
    public function tonos(): array
    {
        return self::TONOS;
    }

    /**
     * Ficha completa para el formulario: canto, versión principal y todo lo ya
     * seleccionado (autores, categorías, medios, acordes con su diagrama).
     *
     * @return array<string, mixed>
     */
    public function obtenerParaEditar(int $id): array
    {
        $canto = $this->cantos->buscarFilaPorId($id);

        if ($canto === null) {
            throw new NoEncontradoException("El canto #{$id} no existe.");
        }

        $versionPrincipalId = $canto['version_principal_id'] !== null ? (int) $canto['version_principal_id'] : null;
        $canto['version'] = $this->versiones->principalDe($id, $versionPrincipalId);
        $canto['version_cover'] = $this->versiones->coverDe($id, $canto['version']['id'] ?? $versionPrincipalId);

        $canto['creditos'] = $this->cantos->creditosDe($id);
        $canto['momentos_ids'] = $this->cantos->momentosDe($id);
        $canto['tiempos_ids'] = $this->cantos->tiemposDe($id);
        $canto['medios'] = $this->cantos->mediosPorTipoDe($id, $canto['version']['id'] ?? null);
        $canto['medios_cover'] = $canto['version_cover'] !== null
            ? $this->cantos->mediosPorTipoDe($id, (int) $canto['version_cover']['id'])
            : [];
        $canto['medios']['partitura_pdf'] = $this->cantos->mediosPorTipoDe($id, null)['partitura_pdf'] ?? null;
        $canto['acordes'] = $this->cantos->acordesDe($id);
        $canto['tags'] = $this->tags->deCanto($id);

        return $canto;
    }

    /* ------------------------------ escritura ------------------------------ */

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoPartitura una entrada de $_FILES
     */
    public function crear(array $datos, Usuario $usuario, ?array $archivoPartitura = null): int
    {
        $contenido = $this->prepararContenido($datos);
        $contenidoCover = $this->prepararContenido($datos, null, 'cover_');
        $estado = $this->prepararEstado($datos);
        $titulo = (string) $datos['titulo'];
        $ahora = date('Y-m-d H:i:s');
        $urlPartitura = $this->prepararPartitura($archivoPartitura, null, $usuario->id);

        return $this->db->transaction(function () use ($datos, $usuario, $contenido, $contenidoCover, $estado, $titulo, $ahora, $urlPartitura): int {
            $cantoId = $this->cantos->crear([
                'ulid' => Ulid::generar(),
                'titulo' => $titulo,
                'slug' => $this->generarSlugUnico($titulo),
                'idioma' => $this->prepararIdioma($datos['idioma'] ?? 'es'),
                'primera_linea' => ChordProSimple::primeraLinea($contenido['contenido']),
                'texto_liturgico' => 'no_aplica',
                'cita_biblica' => $this->valorONull($datos['cita_biblica'] ?? null),
                'estado' => $estado,
                'creado_por' => $usuario->id,
                'actualizado_por' => $usuario->id,
                'publicado_at' => $estado === 'publicado' ? $ahora : null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            $versionId = $this->escribirVersion($cantoId, $contenido, null, $usuario);
            $versionCoverId = $this->escribirVersionCover($cantoId, $contenidoCover, null, $usuario);
            $this->escribirRelaciones($cantoId, $datos, $contenido['contenido'] . "\n" . $contenidoCover['contenido'], $versionId, $versionCoverId, $urlPartitura, $usuario);

            return $cantoId;
        });
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoPartitura una entrada de $_FILES
     */
    public function actualizar(int $id, array $datos, Usuario $usuario, ?array $archivoPartitura = null): void
    {
        $existente = $this->cantos->buscarFilaPorId($id);

        if ($existente === null) {
            throw new NoEncontradoException("El canto #{$id} no existe.");
        }

        $versionPrincipalId = $existente['version_principal_id'] !== null ? (int) $existente['version_principal_id'] : null;
        $versionCoverActual = $this->versiones->coverDe($id, $versionPrincipalId);
        $versionCoverId = $versionCoverActual !== null ? (int) $versionCoverActual['id'] : null;

        $contenido = $this->prepararContenido($datos, $this->versionPrincipalDe($existente));
        $contenidoCover = $this->prepararContenido($datos, $versionCoverActual, 'cover_');
        $estado = $this->prepararEstado($datos);
        $titulo = (string) $datos['titulo'];

        // Idioma y cita bíblica viven en el canto, no en la versión, así que su
        // valor guardado está en la fila que acabamos de leer.
        $idioma = array_key_exists('idioma', $datos)
            ? $this->prepararIdioma($datos['idioma'])
            : $this->prepararIdioma($existente['idioma'] ?? 'es');

        $cita = array_key_exists('cita_biblica', $datos)
            ? $this->valorONull($datos['cita_biblica'])
            : $this->valorONull($existente['cita_biblica'] ?? null);

        $slug = (string) $existente['slug'];
        if ($titulo !== (string) $existente['titulo']) {
            $slug = $this->generarSlugUnico($titulo, $id);
        }

        $publicadoAt = $estado === 'publicado'
            ? ($existente['publicado_at'] !== null ? (string) $existente['publicado_at'] : date('Y-m-d H:i:s'))
            : null;

        $urlPartituraExistente = $this->cantos->mediosPorTipoDe($id, null)['partitura_pdf'] ?? null;
        $urlPartitura = $this->prepararPartitura($archivoPartitura, $urlPartituraExistente, $usuario->id);

        $this->db->transaction(function () use ($id, $datos, $usuario, $contenido, $contenidoCover, $estado, $titulo, $idioma, $cita, $slug, $publicadoAt, $versionPrincipalId, $versionCoverId, $urlPartitura): void {
            $this->cantos->actualizar($id, [
                'titulo' => $titulo,
                'slug' => $slug,
                'idioma' => $idioma,
                'primera_linea' => ChordProSimple::primeraLinea($contenido['contenido']),
                'cita_biblica' => $cita,
                'estado' => $estado,
                'publicado_at' => $publicadoAt,
                'actualizado_por' => $usuario->id,
            ]);

            $versionId = $this->escribirVersion($id, $contenido, $versionPrincipalId, $usuario);
            $versionCoverIdNueva = $this->escribirVersionCover($id, $contenidoCover, $versionCoverId, $usuario);
            $this->escribirRelaciones($id, $datos, $contenido['contenido'] . "\n" . $contenidoCover['contenido'], $versionId, $versionCoverIdNueva, $urlPartitura, $usuario);
        });
    }

    /**
     * Los datos guardados de la versión principal, para conservar en la
     * actualización los campos que el formulario ya no envía.
     *
     * @param array<string, mixed> $cantoFila
     * @return array<string, mixed>|null
     */
    private function versionPrincipalDe(array $cantoFila): ?array
    {
        $versionId = $cantoFila['version_principal_id'] !== null ? (int) $cantoFila['version_principal_id'] : null;

        return $this->versiones->principalDe((int) $cantoFila['id'], $versionId);
    }

    public function eliminar(int $id): void
    {
        $this->cantos->buscarFilaPorId($id) ?? throw new NoEncontradoException("El canto #{$id} no existe.");
        $this->cantos->eliminar($id);
    }

    /* ----------------------------- versiones ----------------------------- */

    /**
     * @param array<string, mixed> $contenido
     * @return int el id de la versión (nueva o la que ya había)
     */
    private function escribirVersion(int $cantoId, array $contenido, ?int $versionId, Usuario $usuario): int
    {
        $campos = $this->camposVersion($contenido);

        if ($versionId !== null && $versionId > 0) {
            $this->versiones->actualizar($versionId, $campos);

            return $versionId;
        }

        $ahora = date('Y-m-d H:i:s');
        $nuevaId = $this->versiones->crear([
            'ulid' => Ulid::generar(),
            'canto_id' => $cantoId,
            'tipo' => 'oficial',
            'nombre' => 'Versión principal',
            ...$campos,
            'estado' => 'publicado',
            'es_verificada' => 0,
            'creado_por' => $usuario->id,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        $this->cantos->enlazarVersionPrincipal($cantoId, $nuevaId);

        return $nuevaId;
    }

    /**
     * La versión cover: solo existe si el administrador escribió algo en su
     * letra. Si la deja vacía y ya había una versión cover, se da de baja
     * (CantoVersionRepository::eliminar, baja lógica) en vez de quedar un
     * cover vacío huérfano.
     *
     * @param array<string, mixed> $contenidoCover
     * @return int|null el id de la versión cover, o null si no hay (ni la había)
     */
    private function escribirVersionCover(int $cantoId, array $contenidoCover, ?int $versionCoverId, Usuario $usuario): ?int
    {
        if ($contenidoCover['contenido'] === '') {
            if ($versionCoverId !== null) {
                $this->versiones->eliminar($versionCoverId);
            }

            return null;
        }

        $campos = $this->camposVersion($contenidoCover);

        if ($versionCoverId !== null) {
            $this->versiones->actualizar($versionCoverId, $campos);

            return $versionCoverId;
        }

        $ahora = date('Y-m-d H:i:s');

        return $this->versiones->crear([
            'ulid' => Ulid::generar(),
            'canto_id' => $cantoId,
            'tipo' => 'arreglo',
            'nombre' => 'Versión cover',
            ...$campos,
            'estado' => 'publicado',
            'es_verificada' => 0,
            'creado_por' => $usuario->id,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * Los campos de contenido que comparten la versión original y la cover.
     *
     * @param array<string, mixed> $contenido
     * @return array<string, mixed>
     */
    private function camposVersion(array $contenido): array
    {
        return [
            'contenido_chordpro' => $contenido['contenido'],
            'letra_indexada' => ChordProSimple::letraSinAcordes($contenido['contenido']),
            'tono' => $contenido['tono'],
            'capo' => $contenido['capo'],
            'bpm' => $contenido['bpm'],
            'dificultad' => $contenido['dificultad'],
            'licencia' => $contenido['licencia'],
        ];
    }

    /* ---------------------------- relaciones ---------------------------- */

    /**
     * @param array<string, mixed> $datos
     */
    private function escribirRelaciones(
        int $cantoId,
        array $datos,
        string $contenido,
        int $versionPrincipalId,
        ?int $versionCoverId,
        ?string $urlPartitura,
        Usuario $usuario,
    ): void {
        $this->cantos->reemplazarCreditos($cantoId, $this->prepararCreditos($datos['creditos'] ?? null));
        $this->cantos->reemplazarMomentos($cantoId, $this->idsDeCatalogo($datos['momentos'] ?? null, $this->momentos->listarTodos(), 'momentos'));
        $this->cantos->reemplazarTiempos($cantoId, $this->idsDeCatalogo($datos['tiempos'] ?? null, $this->tiempos->listarTodos(), 'tiempos'));
        $this->tags->reemplazarDeCanto($cantoId, $this->prepararTags($datos['tags'] ?? null, $usuario));
        $this->cantos->reemplazarMedios($cantoId, $this->prepararMedios($datos, $versionPrincipalId, $versionCoverId, $urlPartitura));
        $this->cantos->reemplazarAcordes($cantoId, $this->prepararAcordes($datos, $contenido));
    }

    /**
     * Tags temáticos.
     *
     * El administrador escribe los tags en un campo de texto separados por
     * comas («misericordia, envío, María»), porque las sugerencias del
     * formulario no cubren todos los casos. Aquí se trocea, se limpia cada uno y
     * se crea el que falte, de forma que escribir «Misericordia» no genere un
     * tag duplicado del que ya había.
     *
     * @return array<int, int> ids de los tags del canto
     */
    private function prepararTags(mixed $entrada, Usuario $usuario): array
    {
        if (is_string($entrada)) {
            $entrada = explode(',', $entrada);
        }

        $nombres = [];

        foreach ((array) $entrada as $valor) {
            if (!is_string($valor)) {
                continue;
            }

            $nombre = $this->tags->normalizar($valor);

            if ($nombre !== '') {
                $nombres[] = $nombre;
            }
        }

        return $this->tags->idsDesdeNombres($nombres, $usuario->id);
    }

    /**
     * Autores y coautores: el formulario manda filas `creditos[i][autor_id]` y
     * `creditos[i][rol]`, y se ignoran las filas vacías (el botón de "añadir
     * coautor" deja una en blanco al final). Si no queda ninguna —hay cantos
     * de los que no se conoce el autor—, se atribuye a "Autor anónimo" en vez
     * de exigir que se elija uno.
     *
     * @return array<int, array{autor_id: int, rol: string}>
     */
    private function prepararCreditos(mixed $filas): array
    {
        $idsValidos = array_map(
            static fn (array $fila): int => (int) $fila['id'],
            $this->autores->listarTodosAdmin()
        );

        $creditos = [];
        $vistos = [];
        $errores = [];

        foreach ((array) $filas as $indice => $fila) {
            if (!is_array($fila)) {
                continue;
            }

            $autorId = (int) ($fila['autor_id'] ?? 0);

            if ($autorId <= 0) {
                continue;
            }

            if (!in_array($autorId, $idsValidos, true)) {
                $errores[] = "El autor de la fila " . ((int) $indice + 1) . " ya no existe.";

                continue;
            }

            $rol = (string) ($fila['rol'] ?? 'letra');
            if (!in_array($rol, self::ROLES, true)) {
                $rol = 'letra';
            }

            $clave = $autorId . '|' . $rol;

            if (isset($vistos[$clave])) {
                continue;
            }

            $vistos[$clave] = true;
            $creditos[] = ['autor_id' => $autorId, 'rol' => $rol];
        }

        if ($errores !== []) {
            throw new ValidacionException(['creditos' => $errores]);
        }

        if ($creditos === []) {
            return [['autor_id' => $this->autores->obtenerOCrearAnonimo(), 'rol' => 'letra']];
        }

        return $creditos;
    }

    /**
     * Filtra los ids marcados contra el catálogo real: una casilla manipulada
     * en el POST no debe poder colar un id que no existe y reventar la FK.
     *
     * @param array<int, array<string, mixed>> $catalogo
     * @return array<int, int>
     */
    private function idsDeCatalogo(mixed $valores, array $catalogo, string $campo): array
    {
        $validos = array_map(static fn (array $fila): int => (int) ($fila['id'] ?? 0), $catalogo);
        $ids = [];

        foreach ((array) $valores as $valor) {
            $id = (int) $valor;

            if ($id > 0 && in_array($id, $validos, true)) {
                $ids[$id] = $id;
            }
        }

        if ($ids === [] && $campo === 'momentos') {
            throw new ValidacionException([
                'momentos' => ['Elige al menos un momento litúrgico: es la categoría con la que se encuentra el canto.'],
            ]);
        }

        return array_values($ids);
    }

    /**
     * YouTube/Spotify de cada versión (original y, si existe, cover) más la
     * partitura, que es del canto entero y no de una versión en particular.
     *
     * @param array<string, mixed> $datos
     * @return array<int, array{tipo: string, url: string, version_id: ?int}>
     */
    private function prepararMedios(array $datos, int $versionPrincipalId, ?int $versionCoverId, ?string $urlPartitura): array
    {
        $medios = [];

        foreach (self::MEDIOS as $tipo) {
            $this->agregarMedioConUrl($medios, $datos, $tipo, $tipo, $versionPrincipalId);

            if ($versionCoverId !== null) {
                $this->agregarMedioConUrl($medios, $datos, 'cover_' . $tipo, $tipo, $versionCoverId);
            }
        }

        if ($urlPartitura !== null) {
            $medios[] = ['tipo' => 'partitura_pdf', 'url' => $urlPartitura, 'version_id' => null];
        }

        return $medios;
    }

    /**
     * @param array<int, array{tipo: string, url: string, version_id: ?int}> $medios
     * @param array<string, mixed> $datos
     */
    private function agregarMedioConUrl(array &$medios, array $datos, string $campo, string $tipo, int $versionId): void
    {
        $url = trim((string) ($datos[$campo] ?? ''));

        if ($url === '') {
            return;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new ValidacionException([$campo => ['La dirección no parece una URL válida.']]);
        }

        $medios[] = ['tipo' => $tipo, 'url' => $url, 'version_id' => $versionId];
    }

    /**
     * La partitura en PDF: si llega un archivo nuevo se sube y se devuelve su
     * URL; si no llega nada se conserva la que ya hubiera (al revés que un
     * campo de texto vacío, que si borra la URL de YouTube — un campo de
     * archivo vacío en un formulario normal es "no toqué esto", no "bórralo").
     *
     * ponytail: no borra el PDF anterior al reemplazarlo (sí pasa con la foto
     * de autor) — requeriría guardar el ulid aparte de la URL en
     * canto_medios. Sube el archivo huérfano en storage/, no rompe nada.
     *
     * @param array<string, mixed>|null $archivoPdf una entrada de $_FILES
     */
    private function prepararPartitura(?array $archivoPdf, ?string $urlExistente, ?int $usuarioId): ?string
    {
        if ($archivoPdf === null || ($archivoPdf['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $urlExistente;
        }

        $ulid = $this->subidaArchivo->guardarPdf($archivoPdf, 'partituras', $usuarioId);

        return '/media/' . $ulid;
    }

    /**
     * Acordes "relacionados": los que el visor dibujará.
     *
     * Los candidatos son los que aparecen encerrados en corchetes en el
     * ChordPro, más los que el administrador haya añadido a mano. De esos
     * candidatos solo se guardan los que llegaron marcados en el formulario
     * (desmarcar uno sí lo quita) y cada grafía se apunta al acorde del
     * catálogo cuyo diagrama se dibuja; si el catálogo no la conoce, se guarda
     * sin diagrama para que el aviso de "falta en el catálogo" lo señale.
     *
     * @param array<string, mixed> $datos
     * @return array<string, int|null> nombre en la letra => id del catálogo
     */
    private function prepararAcordes(array $datos, string $contenido): array
    {
        $candidatos = ChordProSimple::acordesUnicos($contenido);

        foreach ((array) ($datos['acordes'] ?? []) as $nombre) {
            $nombre = trim((string) $nombre);

            if ($nombre !== '' && !in_array($nombre, $candidatos, true)) {
                $candidatos[] = $nombre;
            }
        }

        $marcados = (array) ($datos['acorde_id'] ?? []);
        $catalogo = $this->mapaCatalogoAcordes();
        $final = [];
        $vistos = [];
        $desconocidos = [];

        foreach ($candidatos as $nombre) {
            $nombre = (string) $nombre;

            // La fila no vino en el POST: el acorde está marcado pero sin
            // selector (o se añadió a mano y no se eligió diagrama).
            if (!array_key_exists($nombre, $marcados)) {
                continue;
            }

            $bruto = $marcados[$nombre];

            // El selector trae la opción "no mostrar" con valor vacío.
            if ($bruto === '' || $bruto === null) {
                continue;
            }

            // La tabla no distingue mayúsculas en el nombre, así que "Em" y "em"
            // son la misma fila: si se guardaran las dos, la clave primaria
            // reventaría al insertar la segunda.
            $clave = $this->claveCatalogo($nombre);

            if (isset($vistos[$clave])) {
                continue;
            }

            $vistos[$clave] = true;

            $id = (int) $bruto;

            if ($id <= 0) {
                $id = (int) ($catalogo[$clave] ?? 0);
            }

            // Un id que no está en el catálogo no se guarda: si se escribiera tal
            // cual, la clave foránea reventaría la pantalla con un error 500 en
            // vez de devolver el formulario con un mensaje.
            if ($id <= 0 || !in_array($id, $catalogo, true)) {
                $desconocidos[] = $nombre;

                continue;
            }

            $final[$nombre] = $id;
        }

        if ($desconocidos !== []) {
            throw new ValidacionException([
                'acorde_id' => ['El diagrama de «' . implode('», «', $desconocidos) . '» ya no existe en el catálogo. Vuelve a elegirlo.'],
            ]);
        }

        return $final;
    }

    /**
     * @return array<string, int> clave en minúsculas => id, para tolerar que la
     *         letra escriba "em" donde el catálogo tiene "Em"
     */
    private function mapaCatalogoAcordes(): array
    {
        $mapa = [];

        foreach ($this->acordes->listarTodos() as $acorde) {
            $mapa[$this->claveCatalogo((string) $acorde['nombre_canonico'])] = (int) $acorde['id'];
        }

        return $mapa;
    }

    private function claveCatalogo(string $nombre): string
    {
        return mb_strtolower($nombre, 'UTF-8');
    }

    /* ------------------------------ contenido ------------------------------ */

    /**
     * Decide el ChordPro final. Con formato "auto" se detecta si el texto trae
     * una columna de acordes pegada encima de la letra y se convierte; si ya
     * viene en corchetes se respeta tal cual, porque convertir un ChordPro
     * sobre sí mismo no debe cambiarlo.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $versionActual Valores ya guardados de la
     *        versión principal. Sirven para los campos que el formulario ya no
     *        pide (capo, bpm, dificultad, licencia): si la clave no llega en el
     *        POST se conserva lo que había, y solo se borra si viene vacía a
     *        propósito. Sin esto, cada guardado de esos campos se perderían.
     * @param string $prefijo "" para la versión original, "cover_" para la
     *        versión cover — mismo formulario, dos juegos de campos
     *        (letra/cover_letra, tono/cover_tono…) y así también quedan
     *        separados los errores de validación de cada uno.
     * @return array{contenido: string, tono: ?string, capo: ?int, bpm: ?int, dificultad: ?string, licencia: string}
     */
    private function prepararContenido(array $datos, ?array $versionActual = null, string $prefijo = ''): array
    {
        $crudo = (string) ($datos[$prefijo . 'letra'] ?? '');
        $formato = (string) ($datos[$prefijo . 'formato'] ?? 'auto');

        if (!in_array($formato, self::FORMATOS, true)) {
            $formato = 'auto';
        }

        $contenido = match ($formato) {
            'chordpro' => $crudo,
            'encima' => ChordProDesdeEncima::convertir($crudo),
            default => $this->pareceAcordesEncima($crudo) ? ChordProDesdeEncima::convertir($crudo) : $crudo,
        };

        $tono = $this->valorONull($datos[$prefijo . 'tono'] ?? null);

        // Se acepta la tónica sola (D, Eb, F#) y también con su calidad, porque
        // muchos de los cantos importados vienen en menor (Em, Am) y son tan
        // válidos como las mayores. Lo que no se acepta es basura.
        if ($tono !== null && preg_match('/^[A-G](?:#|b|♯|♭)?(?:m|min|maj|-)?[0-9]*$/', $tono) !== 1) {
            throw new ValidacionException([$prefijo . 'tono' => ['Tonalidad no reconocida. Usa una como D, Eb, F# o Em.']]);
        }

        $licencia = array_key_exists($prefijo . 'licencia', $datos)
            ? (string) $datos[$prefijo . 'licencia']
            : (string) ($versionActual['licencia'] ?? 'todos_derechos_con_permiso');

        if (!in_array($licencia, self::LICENCIAS, true)) {
            $licencia = 'todos_derechos_con_permiso';
        }

        $dificultad = array_key_exists($prefijo . 'dificultad', $datos)
            ? (string) $datos[$prefijo . 'dificultad']
            : (string) ($versionActual['dificultad'] ?? '');

        return [
            'contenido' => trim($contenido),
            'tono' => $tono,
            'capo' => $this->enteroONullSiViene($datos, $prefijo . 'capo', $versionActual['capo'] ?? null),
            'bpm' => $this->enteroONullSiViene($datos, $prefijo . 'bpm', $versionActual['bpm'] ?? null),
            'dificultad' => in_array($dificultad, self::DIFICULTADES, true) ? $dificultad : null,
            'licencia' => $licencia,
        ];
    }

    /**
     * Un entero que, si no llega en el POST, se queda con el valor guardado.
     *
     * @param array<string, mixed> $datos
     */
    private function enteroONullSiViene(array $datos, string $campo, mixed $siNoViene): ?int
    {
        if (!array_key_exists($campo, $datos)) {
            return $siNoViene !== null ? (int) $siNoViene : null;
        }

        return $this->enteroONull($datos[$campo]);
    }

    /**
     * ¿El texto trae una línea que es solo una columna de acordes? Se pregunta
     * al propio conversor con su misma gramática, así que lo que se detecte
     * aquí es exactamente lo que él convertiría.
     */
    private function pareceAcordesEncima(string $texto): bool
    {
        foreach (explode("\n", $texto) as $linea) {
            if (ChordProDesdeEncima::esLineaDeAcordes($linea)) {
                return true;
            }
        }

        return false;
    }

    /* ------------------------------ auxiliares ------------------------------ */

    /**
     * @param array<string, mixed> $datos
     */
    private function prepararEstado(array $datos): string
    {
        $estado = (string) ($datos['estado'] ?? 'borrador');

        return in_array($estado, self::ESTADOS, true) ? $estado : 'borrador';
    }

    private function prepararIdioma(mixed $idioma): string
    {
        $idioma = strtolower(trim((string) $idioma));

        return preg_match('/^[a-z]{2}$/', $idioma) === 1 ? $idioma : 'es';
    }

    private function enteroONull(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return max(0, (int) $valor);
    }

    private function valorONull(mixed $valor): ?string
    {
        $valor = $valor !== null ? trim((string) $valor) : '';

        return $valor !== '' ? $valor : null;
    }

    private function generarSlugUnico(string $titulo, ?int $exceptoId = null): string
    {
        // La base nunca queda vacía: si el título no tiene nada que convertir,
        // el slug acaba en «canto», «canto-2», «canto-3»… y no en «-2».
        $base = Slug::generar($titulo);
        $base = $base !== '' ? $base : 'canto';
        $slug = $base;
        $sufijo = 2;

        while ($this->cantos->existeSlug($slug, $exceptoId)) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }
}
