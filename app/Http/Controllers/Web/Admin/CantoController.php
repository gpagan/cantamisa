<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\CantoAdminService;
use CantaMisa\Services\PerfilService;
use CantaMisa\Support\ChordProSimple;
use CantaMisa\Support\DiagramaAcorde;

final class CantoController
{
    /**
     * Solo los campos simples. Las relaciones (autores, categorías, medios,
     * acordes) llegan anidadas y se validan en CantoAdminService, que es quien
     * conoce el modelo de dominio.
     */
    /**
     * El formulario ya no ofrece capo, bpm, idioma, dificultad, licencia ni
     * cita bíblica, pero sus reglas se conservan: el Validator no descarta las
     * claves que no declara, así que si algún cliente (la API móvil, un import,
     * un POST a mano) las manda, aquí se sanean antes de tocar la base. Y si no
     * llegan, el service conserva lo que ya estaba guardado en vez de borrarlo.
     */
    private const REGLAS = [
        'titulo' => 'required|string|max:200',
        'idioma' => 'string|max:10',
        'cita_biblica' => 'string|max:255',
        'tono' => 'string|max:10',
        'capo' => 'string',
        'bpm' => 'string',
        'dificultad' => 'string|max:20',
        'licencia' => 'string|max:40',
        'estado' => 'string|max:20',
        'formato' => 'string|max:20',
        'letra' => 'required|string|max:200000',
        'youtube' => 'string|max:255',
        'spotify' => 'string|max:255',
        // La versión cover es opcional: sin letra, no se crea versión.
        'cover_tono' => 'string|max:10',
        'cover_formato' => 'string|max:20',
        'cover_letra' => 'string|max:200000',
        'cover_youtube' => 'string|max:255',
        'cover_spotify' => 'string|max:255',
        // Sin declararlas, el Validator las descartaria al devolver solo las claves con regla.
        'creditos' => 'array',
        'momentos' => 'array',
        'tiempos' => 'array',
        'tags' => 'array',
        'acordes' => 'array',
        'acorde_id' => 'array',
    ];

    public function __construct(
        private readonly View $view,
        private readonly CantoAdminService $cantos,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $this->texto($request->input('q'));
        $estado = $this->texto($request->input('estado'));

        return Response::html($this->view->render('pages/admin/cantos/index', [
            'usuario' => $this->perfil->actual(),
            'cantos' => $this->cantos->listarTodos($busqueda, $estado),
            'busqueda' => $busqueda,
            'estado' => $estado,
            'estados' => $this->cantos->estados(),
            'totalGeneral' => $this->cantos->contarTodos(),
            'totalPorEstado' => $this->totalesPorEstado(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return $this->formulario(null);
    }

    public function guardar(Request $request): Response
    {
        $entrada = $this->entradaLimpia($request);
        $rutaFormulario = route('admin.cantos.crear');

        return $this->guardarOredirigiendo(
            $entrada,
            $rutaFormulario,
            function (array $datos) use ($request): int {
                return $this->cantos->crear($datos, $this->perfil->actual(), $request->archivo('partitura'));
            },
            fn (int $id): Response => Response::redireccion(route('admin.cantos.editar', ['id' => $id])),
            'Canto creado.'
        );
    }

    public function editar(Request $request, int $id): Response
    {
        return $this->formulario($this->cantos->obtenerParaEditar($id));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $entrada = $this->entradaLimpia($request);

        return $this->guardarOredirigiendo(
            $entrada,
            route('admin.cantos.editar', ['id' => $id]),
            function (array $datos) use ($id, $request): void {
                $this->cantos->actualizar($id, $datos, $this->perfil->actual(), $request->archivo('partitura'));
            },
            fn (): Response => Response::redireccion(route('admin.cantos.editar', ['id' => $id])),
            'Cambios guardados.'
        );
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->cantos->eliminar($id);

        Session::flash('exito', 'Canto eliminado.');

        return Response::redireccion(route('admin.cantos.index'));
    }

    /**
     * Guarda y, si algo falla la validación, vuelve al formulario con los
     * errores y la entrada intacta en lugar de dejar que el Kernel muestre la
     * página 422: aquí la letra son miles de caracteres que nadie quiere
     * volver a teclear.
     *
     * @param array<string, mixed> $entrada
     * @param callable(array<string, mixed>): (int|void) $guardar
     * @param callable(int): Response $alTerminar
     */
    private function guardarOredirigiendo(
        array $entrada,
        string $rutaFormulario,
        callable $guardar,
        callable $alTerminar,
        string $mensaje,
    ): Response {
        try {
            $datos = Validator::validar($entrada, self::REGLAS);
            $resultado = $guardar($datos);

            Session::flash('exito', $mensaje);

            return $alTerminar(is_int($resultado) ? $resultado : 0);
        } catch (ValidacionException $error) {
            Session::flash('errores', $error->errores());
            Session::flash('canto_entrada', $entrada);

            return Response::redireccion($rutaFormulario);
        }
    }

    /**
     * Lo que se guarda para repoblar el formulario si el guardado falla.
     *
     * @return array<string, mixed>
     */
    private function entradaLimpia(Request $request): array
    {
        $entrada = $request->todos();
        unset($entrada['_token'], $entrada['_method']);

        return $entrada;
    }

    /**
     * Formulario de alta o de edición. Cuando vuelve de un error de
     * validación, la redirección trae la entrada previa en la sesión: sin
     * eso se perdería la letra, que son miles de caracteres tecleados. Por eso
     * `$viejo` manda sobre lo guardado siempre que venga, y no solo cuando
     * falta algo: si el administrador vació a propósito un campo, un campo
     * vacío también es una respuesta suya y hay que respetarla.
     *
     * @param array<string, mixed>|null $canto
     */
    private function formulario(?array $canto): Response
    {
        /** @var array<string, mixed> $viejo */
        $viejo = (array) (Session::leerFlash('canto_entrada') ?? []);

        $canto = $canto ?? [];
        $version = is_array($canto['version'] ?? null) ? $canto['version'] : null;
        $versionCover = is_array($canto['version_cover'] ?? null) ? $canto['version_cover'] : null;
        $letraGuardada = is_string($version['contenido_chordpro'] ?? null) ? $version['contenido_chordpro'] : '';
        $letraCoverGuardada = is_string($versionCover['contenido_chordpro'] ?? null) ? $versionCover['contenido_chordpro'] : '';
        $letra = array_key_exists('letra', $viejo) ? (string) $viejo['letra'] : $letraGuardada;
        $letraCover = array_key_exists('cover_letra', $viejo) ? (string) $viejo['cover_letra'] : $letraCoverGuardada;

        $acordesGuardados = $this->acordesGuardados($canto, $viejo);
        $acordesPorVersion = $this->acordesPorVersion($letra, $letraCover, $acordesGuardados);

        return Response::html($this->view->render('pages/admin/cantos/formulario', [
            'usuario' => $this->perfil->actual(),
            'canto' => $canto,
            'version' => $version,
            'versionCover' => $versionCover,
            'viejo' => $viejo,
            'letra' => $letra,
            'letraCover' => $letraCover,
            'acordesFormulario' => $acordesPorVersion['original'],
            'acordesFormularioCover' => $acordesPorVersion['cover'],
            'catalogoAcordes' => $this->catalogoDeAcordes(),
            'creditosSeleccionados' => $this->creditosDesde($canto, $viejo),
            'momentosSeleccionados' => $this->idsDesde((array) ($canto['momentos_ids'] ?? []), $viejo, 'momentos'),
            'tiemposSeleccionados' => $this->idsDesde((array) ($canto['tiempos_ids'] ?? []), $viejo, 'tiempos'),
            'tagsSeleccionados' => $this->tagsDesde((array) ($canto['tags'] ?? []), $viejo),
            'tagsDisponibles' => $this->cantos->nombresDeTags(),
            'autores' => $this->cantos->listarAutores(),
            'momentos' => $this->cantos->listarMomentos(),
            'tiempos' => $this->cantos->listarTiempos(),
            'tonos' => $this->cantos->tonos(),
            'roles' => $this->cantos->roles(),
            'estados' => $this->cantos->estados(),
        ], 'layouts/admin'));
    }

    /**
     * @param array<string, mixed> $canto
     * @param array<string, mixed> $viejo
     * @return array<string, int|null> nombre => id de catálogo (null = sin diagrama)
     */
    private function acordesGuardados(array $canto, array $viejo): array
    {
        if (array_key_exists('acorde_id', $viejo)) {
            $acordes = [];

            foreach ((array) $viejo['acorde_id'] as $nombre => $id) {
                $acordes[(string) $nombre] = (int) $id > 0 ? (int) $id : null;
            }

            return $acordes;
        }

        $acordes = [];

        foreach ((array) ($canto['acordes'] ?? []) as $acorde) {
            $acordes[(string) $acorde['nombre']] = $acorde['acorde_id'] !== null ? (int) $acorde['acorde_id'] : null;
        }

        return $acordes;
    }

    /**
     * Los acordes se guardan en un solo catálogo por canto (canto_acordes no
     * distingue versión — ver CantoAdminService::prepararAcordes), pero se
     * muestran en dos secciones, una por versión, igual que la letra: cada
     * una con los que detecta en su propio ChordPro. Uno que aparece en las
     * dos letras se ofrece solo en la de la original, para no repetir el
     * mismo <select name="acorde_id[...]"> en las dos secciones.
     *
     * @param array<string, int|null> $guardados nombre => id de catálogo
     * @return array{original: array<int, array{nombre: string, acordeId: int|null, diagrama: ?string}>, cover: array<int, array{nombre: string, acordeId: int|null, diagrama: ?string}>}
     */
    private function acordesPorVersion(string $letra, string $letraCover, array $guardados): array
    {
        $nombresOriginal = ChordProSimple::acordesUnicos($letra);
        $nombresCover = array_values(array_diff(ChordProSimple::acordesUnicos($letraCover), $nombresOriginal));

        // Uno guardado a mano que ya no está en ninguna letra (o que se
        // añadió con "+ Añadir acorde del catálogo a mano") se ofrece en la
        // original, que es donde vivía antes de que existiera la cover.
        foreach (array_keys($guardados) as $nombre) {
            $nombre = (string) $nombre;

            if (!in_array($nombre, $nombresOriginal, true) && !in_array($nombre, $nombresCover, true)) {
                $nombresOriginal[] = $nombre;
            }
        }

        return [
            'original' => $this->filasDeAcordes($nombresOriginal, $guardados),
            'cover' => $this->filasDeAcordes($nombresCover, $guardados),
        ];
    }

    /**
     * Una fila por nombre, con su diagrama si el catálogo lo conoce y con el
     * id al que apunta el selector de diagrama.
     *
     * @param array<int, string> $nombres
     * @param array<string, int|null> $guardados nombre => id de catálogo
     * @return array<int, array{nombre: string, acordeId: int|null, diagrama: ?string}>
     */
    private function filasDeAcordes(array $nombres, array $guardados): array
    {
        $porNombre = [];
        $porId = [];

        foreach ($this->acordesCatalogo() as $acorde) {
            $porNombre[mb_strtolower((string) $acorde['nombre_canonico'], 'UTF-8')] = $acorde;
            $porId[(int) $acorde['id']] = $acorde;
        }

        $filas = [];

        foreach ($nombres as $nombre) {
            $nombre = (string) $nombre;
            $porDefecto = $porNombre[mb_strtolower($nombre, 'UTF-8')] ?? null;

            // Hay tres estados y no son lo mismo: sin especificar (se propone el
            // diagrama del catálogo, que es lo que quiere quien administra), con
            // id (lo eligió a mano, aunque apunte a otra grafía) y «— no mostrar —»
            // (null, que también es una decisión suya y no se vuelve a proponer).
            if (array_key_exists($nombre, $guardados)) {
                $id = $guardados[$nombre];
            } else {
                $id = $porDefecto !== null ? (int) $porDefecto['id'] : null;
            }

            $acorde = $id !== null ? ($porId[$id] ?? null) : null;

            $filas[] = [
                'nombre' => $nombre,
                'acordeId' => $id,
                'diagrama' => $acorde !== null ? $this->dibujarAcorde($acorde, $nombre) : null,
            ];
        }

        return $filas;
    }

    /**
     * @param array<string, mixed> $acorde
     */
    private function dibujarAcorde(array $acorde, string $nombreEnLaLetra): ?string
    {
        $trastes = json_decode((string) ($acorde['frets'] ?? ''), true);

        if (!is_array($trastes)) {
            return null;
        }

        return DiagramaAcorde::dibujar(
            $nombreEnLaLetra,
            $trastes,
            (int) ($acorde['traste_base'] ?? 0)
        );
    }

    /**
     * El catálogo se lee una sola vez por petición: la vista lo usa para los
     * selectores y para dibujar cada diagrama.
     *
     * @return array<int, array<string, mixed>>
     */
    private function acordesCatalogo(): array
    {
        /** @var array<int, array<string, mixed>>|null $catalogo */
        static $catalogo = null;

        return $catalogo ??= $this->cantos->listarAcordes();
    }

    /**
     * @param array<string, mixed> $canto
     * @param array<string, mixed> $viejo
     * @return array<int, array{autor_id: int, rol: string}>
     */
    private function creditosDesde(array $canto, array $viejo): array
    {
        if (array_key_exists('creditos', $viejo)) {
            return $this->creditosDeEntrada($viejo);
        }

        $guardados = [];

        foreach ((array) ($canto['creditos'] ?? []) as $credito) {
            $guardados[] = ['autor_id' => (int) $credito['autor_id'], 'rol' => (string) $credito['rol']];
        }

        // Un canto nuevo no tiene créditos guardados todavía: sin al menos una
        // fila no se puede elegir autor ni clonarla con "+ Añadir coautor".
        return $guardados !== [] ? $guardados : [['autor_id' => 0, 'rol' => 'letra']];
    }

    /**
     * @param array<string, mixed> $viejo
     * @return array<int, array{autor_id: int, rol: string}>
     */
    private function creditosDeEntrada(array $viejo): array
    {
        $creditos = [];

        foreach ((array) $viejo['creditos'] as $fila) {
            if (is_array($fila)) {
                $creditos[] = [
                    'autor_id' => (int) ($fila['autor_id'] ?? 0),
                    'rol' => (string) ($fila['rol'] ?? 'letra'),
                ];
            }
        }

        // Al menos una fila, para que el formulario no aparezca vacío y se pueda
        // elegir autor sin tener que añadir una a mano.
        return $creditos !== [] ? $creditos : [['autor_id' => 0, 'rol' => 'letra']];
    }

    /**
     * Los tags se eligen del selector (o se escriben nuevos) como una lista de
     * nombres, no de ids, así que aquí solo se decide qué lista mostrar: la que
     * el administrador acaba de enviar si el guardado falló, o la guardada.
     *
     * @param array<string, mixed> $viejo
     * @return array<int, string>
     */
    private function tagsDesde(array $guardados, array $viejo): array
    {
        $nombres = array_key_exists('tags', $viejo) ? (array) $viejo['tags'] : $guardados;

        return array_values(array_filter(array_map(
            static fn (mixed $tag): string => trim((string) $tag),
            $nombres
        ), static fn (string $tag): bool => $tag !== ''));
    }

    /**
     * @param array<int, int> $guardados
     * @param array<string, mixed> $viejo
     * @return array<int, int>
     */
    private function idsDesde(array $guardados, array $viejo, string $campo): array
    {
        if (array_key_exists($campo, $viejo)) {
            return array_values(array_filter(array_map(
                static fn (mixed $id): int => (int) $id,
                (array) $viejo[$campo]
            )));
        }

        return array_map(static fn (int $id): int => $id, $guardados);
    }

    /**
     * @return array<int, array{id: int, nombre: string, calidad: string}> el
     *         catálogo de acordes para el selector de diagrama
     */
    private function catalogoDeAcordes(): array
    {
        $catalogo = [];

        foreach ($this->acordesCatalogo() as $acorde) {
            $catalogo[] = [
                'id' => (int) $acorde['id'],
                'nombre' => (string) $acorde['nombre_canonico'],
                'calidad' => (string) ($acorde['calidad'] ?? ''),
            ];
        }

        return $catalogo;
    }

    /**
     * @return array<string, int>
     */
    private function totalesPorEstado(): array
    {
        $totales = [];

        foreach ($this->cantos->estados() as $estado) {
            $totales[$estado] = $this->cantos->contarTodos($estado);
        }

        return $totales;
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
