<?php

declare(strict_types=1);

use CantaMisa\Core\Container;
use CantaMisa\Core\Database;
use CantaMisa\Core\Env;
use CantaMisa\Core\Kernel;
use CantaMisa\Core\Request;
use CantaMisa\Core\Router;
use CantaMisa\Core\Session;
use CantaMisa\Core\View;
use CantaMisa\Core\Middleware;
use CantaMisa\Http\Controllers\Web\Admin\AcordeController as AdminAcordeController;
use CantaMisa\Http\Controllers\Web\Admin\ArticuloController as AdminArticuloController;
use CantaMisa\Http\Controllers\Web\Admin\AutorController as AdminAutorController;
use CantaMisa\Http\Controllers\Web\Admin\AvatarController as AdminAvatarController;
use CantaMisa\Http\Controllers\Web\Admin\CantoController as AdminCantoController;
use CantaMisa\Http\Controllers\Web\Admin\CategoriaBlogController as AdminCategoriaBlogController;
use CantaMisa\Http\Controllers\Web\Admin\DashboardController as AdminDashboardController;
use CantaMisa\Http\Controllers\Web\Admin\DocumentoController as AdminDocumentoController;
use CantaMisa\Http\Controllers\Web\Admin\LecturaController as AdminLecturaController;
use CantaMisa\Http\Controllers\Web\Admin\ListaController as AdminListaController;
use CantaMisa\Http\Controllers\Web\Admin\MomentoController as AdminMomentoController;
use CantaMisa\Http\Controllers\Web\Admin\PaisController as AdminPaisController;
use CantaMisa\Http\Controllers\Web\Admin\ParroquiaController as AdminParroquiaController;
use CantaMisa\Http\Controllers\Web\Admin\InicioController as AdminInicioController;
use CantaMisa\Http\Controllers\Web\Admin\PerfilController as AdminPerfilController;
use CantaMisa\Http\Controllers\Web\Admin\TagController as AdminTagController;
use CantaMisa\Http\Controllers\Web\Admin\UsuarioController as AdminUsuarioController;
use CantaMisa\Http\Controllers\Web\ArticuloController;
use CantaMisa\Http\Controllers\Web\AuthController;
use CantaMisa\Http\Controllers\Web\AutorController;
use CantaMisa\Http\Controllers\Web\CancioneroController;
use CantaMisa\Http\Controllers\Web\CantoController;
use CantaMisa\Http\Controllers\Web\DocumentoController;
use CantaMisa\Http\Controllers\Web\HomeController;
use CantaMisa\Http\Controllers\Web\ListaController;
use CantaMisa\Http\Controllers\Web\LiturgiaController;
use CantaMisa\Http\Controllers\Web\MediaController;
use CantaMisa\Http\Controllers\Web\ParroquiaController;
use CantaMisa\Http\Controllers\Web\PerfilController;
use CantaMisa\Http\Middleware\AuthMiddleware;
use CantaMisa\Http\Middleware\CsrfMiddleware;
use CantaMisa\Http\Middleware\RoleMiddleware;
use CantaMisa\Http\Middleware\SecurityHeadersMiddleware;
use CantaMisa\Repositories\AcordeRepository;
use CantaMisa\Repositories\ArticuloRepository;
use CantaMisa\Repositories\ArchivoRepository;
use CantaMisa\Repositories\AutorRepository;
use CantaMisa\Repositories\AvatarRepository;
use CantaMisa\Repositories\CategoriaBlogRepository;
use CantaMisa\Repositories\ConfiguracionRepository;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Repositories\DocumentoRepository;
use CantaMisa\Repositories\CantoVersionRepository;
use CantaMisa\Repositories\LecturaReferenciaRepository;
use CantaMisa\Repositories\ListaRepository;
use CantaMisa\Repositories\MomentoLiturgicoRepository;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Repositories\ParroquiaRepository;
use CantaMisa\Repositories\TagRepository;
use CantaMisa\Repositories\TiempoLiturgicoRepository;
use CantaMisa\Repositories\UsuarioRepository;
use CantaMisa\Services\AcordeAdminService;
use CantaMisa\Services\ArticuloAdminService;
use CantaMisa\Services\ArticuloService;
use CantaMisa\Services\AuthService;
use CantaMisa\Services\AutorAdminService;
use CantaMisa\Services\AvatarAdminService;
use CantaMisa\Services\CategoriaBlogAdminService;
use CantaMisa\Services\AutorService;
use CantaMisa\Services\CantoAdminService;
use CantaMisa\Services\ConfiguracionInicioService;
use CantaMisa\Services\CantoService;
use CantaMisa\Services\DocumentoAdminService;
use CantaMisa\Services\DocumentoService;
use CantaMisa\Services\EstadisticasService;
use CantaMisa\Services\LecturaAdminService;
use CantaMisa\Services\CancioneroService;
use CantaMisa\Services\ListaAdminService;
use CantaMisa\Services\ListaService;
use CantaMisa\Services\LiturgiaService;
use CantaMisa\Services\MomentoLiturgicoAdminService;
use CantaMisa\Services\PaisAdminService;
use CantaMisa\Services\ParroquiaAdminService;
use CantaMisa\Services\ParroquiaService;
use CantaMisa\Services\PerfilService;
use CantaMisa\Services\TagAdminService;
use CantaMisa\Services\UsuarioAdminService;
use CantaMisa\Support\App;
use CantaMisa\Support\DiagramaAcorde;
use CantaMisa\Support\PdfGenerador;
use CantaMisa\Support\QrGenerador;
use CantaMisa\Support\SubidaArchivo;

require __DIR__ . '/../vendor/autoload.php';

Env::load(__DIR__ . '/../.env');

$configApp = require __DIR__ . '/../config/app.php';
$configDb = require __DIR__ . '/../config/database.php';
$configRoles = require __DIR__ . '/../config/roles.php';

if ($configApp['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../storage/logs/php-error.log');
}

App::setConfig([
    'app' => $configApp,
    'database' => $configDb,
    'roles' => $configRoles,
]);

$contenedor = new Container();

$contenedor->set(Database::class, static fn (): Database => new Database(
    $configDb['host'],
    $configDb['puerto'],
    $configDb['nombre'],
    $configDb['usuario'],
    $configDb['clave'],
));

$contenedor->set(View::class, static fn (): View => new View(__DIR__ . '/../resources/views'));

$contenedor->set(UsuarioRepository::class, static fn (Container $c): UsuarioRepository => new UsuarioRepository($c->get(Database::class)));
$contenedor->set(CantoRepository::class, static fn (Container $c): CantoRepository => new CantoRepository($c->get(Database::class)));
$contenedor->set(PaisRepository::class, static fn (Container $c): PaisRepository => new PaisRepository($c->get(Database::class)));
$contenedor->set(ParroquiaRepository::class, static fn (Container $c): ParroquiaRepository => new ParroquiaRepository($c->get(Database::class)));
$contenedor->set(AutorRepository::class, static fn (Container $c): AutorRepository => new AutorRepository($c->get(Database::class)));
$contenedor->set(CategoriaBlogRepository::class, static fn (Container $c): CategoriaBlogRepository => new CategoriaBlogRepository($c->get(Database::class)));
$contenedor->set(ConfiguracionRepository::class, static fn (Container $c): ConfiguracionRepository => new ConfiguracionRepository($c->get(Database::class)));
$contenedor->set(ArchivoRepository::class, static fn (Container $c): ArchivoRepository => new ArchivoRepository($c->get(Database::class)));
$contenedor->set(AvatarRepository::class, static fn (Container $c): AvatarRepository => new AvatarRepository($c->get(Database::class)));
$contenedor->set(MomentoLiturgicoRepository::class, static fn (Container $c): MomentoLiturgicoRepository => new MomentoLiturgicoRepository($c->get(Database::class)));
$contenedor->set(AcordeRepository::class, static fn (Container $c): AcordeRepository => new AcordeRepository($c->get(Database::class)));
$contenedor->set(ArticuloRepository::class, static fn (Container $c): ArticuloRepository => new ArticuloRepository($c->get(Database::class)));
$contenedor->set(LecturaReferenciaRepository::class, static fn (Container $c): LecturaReferenciaRepository => new LecturaReferenciaRepository($c->get(Database::class)));
$contenedor->set(CantoVersionRepository::class, static fn (Container $c): CantoVersionRepository => new CantoVersionRepository($c->get(Database::class)));
$contenedor->set(TiempoLiturgicoRepository::class, static fn (Container $c): TiempoLiturgicoRepository => new TiempoLiturgicoRepository($c->get(Database::class)));
$contenedor->set(TagRepository::class, static fn (Container $c): TagRepository => new TagRepository($c->get(Database::class)));
$contenedor->set(ListaRepository::class, static fn (Container $c): ListaRepository => new ListaRepository($c->get(Database::class)));
$contenedor->set(DocumentoRepository::class, static fn (Container $c): DocumentoRepository => new DocumentoRepository($c->get(Database::class)));

$contenedor->set(SubidaArchivo::class, static fn (Container $c): SubidaArchivo => new SubidaArchivo($c->get(ArchivoRepository::class), __DIR__ . '/../storage/uploads'));
$contenedor->set(DiagramaAcorde::class, static fn (Container $c): DiagramaAcorde => new DiagramaAcorde($c->get(AcordeRepository::class)));
$contenedor->set(PdfGenerador::class, static fn (): PdfGenerador => new PdfGenerador(dirname(__DIR__)));
$contenedor->set(QrGenerador::class, static fn (): QrGenerador => new QrGenerador());

$contenedor->set(AuthService::class, static fn (Container $c): AuthService => new AuthService($c->get(UsuarioRepository::class)));
$contenedor->set(CantoService::class, static fn (Container $c): CantoService => new CantoService($c->get(CantoRepository::class), $c->get(CantoVersionRepository::class)));
$contenedor->set(EstadisticasService::class, static fn (Container $c): EstadisticasService => new EstadisticasService($c->get(UsuarioRepository::class)));
$contenedor->set(AutorService::class, static fn (Container $c): AutorService => new AutorService($c->get(AutorRepository::class), $c->get(CantoRepository::class)));
$contenedor->set(PerfilService::class, static fn (Container $c): PerfilService => new PerfilService($c->get(UsuarioRepository::class), $c->get(AvatarRepository::class)));
$contenedor->set(AvatarAdminService::class, static fn (Container $c): AvatarAdminService => new AvatarAdminService($c->get(AvatarRepository::class), $c->get(SubidaArchivo::class)));
$contenedor->set(AutorAdminService::class, static fn (Container $c): AutorAdminService => new AutorAdminService($c->get(AutorRepository::class), $c->get(SubidaArchivo::class)));
$contenedor->set(CategoriaBlogAdminService::class, static fn (Container $c): CategoriaBlogAdminService => new CategoriaBlogAdminService($c->get(CategoriaBlogRepository::class)));
$contenedor->set(ConfiguracionInicioService::class, static fn (Container $c): ConfiguracionInicioService => new ConfiguracionInicioService($c->get(ConfiguracionRepository::class), $c->get(TiempoLiturgicoRepository::class)));
$contenedor->set(MomentoLiturgicoAdminService::class, static fn (Container $c): MomentoLiturgicoAdminService => new MomentoLiturgicoAdminService($c->get(MomentoLiturgicoRepository::class)));
$contenedor->set(AcordeAdminService::class, static fn (Container $c): AcordeAdminService => new AcordeAdminService($c->get(AcordeRepository::class)));
$contenedor->set(ArticuloService::class, static fn (Container $c): ArticuloService => new ArticuloService($c->get(ArticuloRepository::class)));
$contenedor->set(ArticuloAdminService::class, static fn (Container $c): ArticuloAdminService => new ArticuloAdminService($c->get(ArticuloRepository::class), $c->get(CategoriaBlogRepository::class), $c->get(SubidaArchivo::class)));
$contenedor->set(DocumentoService::class, static fn (Container $c): DocumentoService => new DocumentoService($c->get(DocumentoRepository::class)));
$contenedor->set(DocumentoAdminService::class, static fn (Container $c): DocumentoAdminService => new DocumentoAdminService($c->get(DocumentoRepository::class), $c->get(SubidaArchivo::class)));
$contenedor->set(LecturaAdminService::class, static fn (Container $c): LecturaAdminService => new LecturaAdminService($c->get(LecturaReferenciaRepository::class)));
$contenedor->set(PaisAdminService::class, static fn (Container $c): PaisAdminService => new PaisAdminService($c->get(PaisRepository::class), $c->get(SubidaArchivo::class)));
$contenedor->set(ParroquiaService::class, static fn (Container $c): ParroquiaService => new ParroquiaService($c->get(ParroquiaRepository::class)));
$contenedor->set(ParroquiaAdminService::class, static fn (Container $c): ParroquiaAdminService => new ParroquiaAdminService($c->get(ParroquiaRepository::class), $c->get(SubidaArchivo::class)));
$contenedor->set(LiturgiaService::class, static fn (Container $c): LiturgiaService => new LiturgiaService($c->get(LecturaReferenciaRepository::class)));
$contenedor->set(TagAdminService::class, static fn (Container $c): TagAdminService => new TagAdminService($c->get(TagRepository::class)));
$contenedor->set(UsuarioAdminService::class, static fn (Container $c): UsuarioAdminService => new UsuarioAdminService($c->get(UsuarioRepository::class), $c->get(AvatarRepository::class)));
$contenedor->set(ListaService::class, static fn (Container $c): ListaService => new ListaService($c->get(ListaRepository::class), $c->get(LiturgiaService::class)));
$contenedor->set(ListaAdminService::class, static fn (Container $c): ListaAdminService => new ListaAdminService($c->get(ListaRepository::class), $c->get(CantoRepository::class)));
$contenedor->set(CancioneroService::class, static fn (Container $c): CancioneroService => new CancioneroService($c->get(ListaRepository::class), $c->get(CantoRepository::class)));
$contenedor->set(CantoAdminService::class, static fn (Container $c): CantoAdminService => new CantoAdminService(
    $c->get(Database::class),
    $c->get(CantoRepository::class),
    $c->get(CantoVersionRepository::class),
    $c->get(AutorRepository::class),
    $c->get(MomentoLiturgicoRepository::class),
    $c->get(TiempoLiturgicoRepository::class),
    $c->get(AcordeRepository::class),
    $c->get(TagRepository::class),
    $c->get(SubidaArchivo::class)
));

$contenedor->set(HomeController::class, static fn (Container $c): HomeController => new HomeController($c->get(View::class), $c->get(EstadisticasService::class), $c->get(AutorService::class), $c->get(LiturgiaService::class), $c->get(CantoService::class), $c->get(ListaService::class), $c->get(ConfiguracionInicioService::class), $c->get(ArticuloService::class), $c->get(DocumentoService::class)));
$contenedor->set(AuthController::class, static fn (Container $c): AuthController => new AuthController($c->get(View::class), $c->get(AuthService::class), $c->get(PaisRepository::class)));
$contenedor->set(CantoController::class, static fn (Container $c): CantoController => new CantoController($c->get(View::class), $c->get(CantoService::class), $c->get(DiagramaAcorde::class), $c->get(PdfGenerador::class), $c->get(QrGenerador::class), $c->get(ArchivoRepository::class), $c->get(AcordeRepository::class)));
$contenedor->set(AutorController::class, static fn (Container $c): AutorController => new AutorController($c->get(View::class), $c->get(AutorService::class)));
$contenedor->set(CancioneroController::class, static fn (Container $c): CancioneroController => new CancioneroController($c->get(View::class), $c->get(CancioneroService::class), $c->get(PerfilService::class)));
$contenedor->set(ArticuloController::class, static fn (Container $c): ArticuloController => new ArticuloController($c->get(View::class), $c->get(ArticuloService::class)));
$contenedor->set(DocumentoController::class, static fn (Container $c): DocumentoController => new DocumentoController($c->get(View::class), $c->get(DocumentoService::class)));
$contenedor->set(LiturgiaController::class, static fn (Container $c): LiturgiaController => new LiturgiaController($c->get(View::class), $c->get(LiturgiaService::class)));
$contenedor->set(ListaController::class, static fn (Container $c): ListaController => new ListaController($c->get(View::class), $c->get(ListaService::class), $c->get(PdfGenerador::class), $c->get(QrGenerador::class), $c->get(ConfiguracionInicioService::class)));
$contenedor->set(MediaController::class, static fn (Container $c): MediaController => new MediaController($c->get(ArchivoRepository::class), __DIR__ . '/../storage/uploads'));
$contenedor->set(PerfilController::class, static fn (Container $c): PerfilController => new PerfilController($c->get(View::class), $c->get(PerfilService::class), $c->get(PaisRepository::class), $c->get(CancioneroService::class)));
$contenedor->set(AdminDashboardController::class, static fn (Container $c): AdminDashboardController => new AdminDashboardController($c->get(View::class), $c->get(PerfilService::class), $c->get(EstadisticasService::class)));
$contenedor->set(AdminPerfilController::class, static fn (Container $c): AdminPerfilController => new AdminPerfilController($c->get(View::class), $c->get(PerfilService::class), $c->get(PaisRepository::class)));
$contenedor->set(AdminInicioController::class, static fn (Container $c): AdminInicioController => new AdminInicioController($c->get(View::class), $c->get(ConfiguracionInicioService::class), $c->get(TiempoLiturgicoRepository::class), $c->get(PerfilService::class)));
$contenedor->set(AdminAutorController::class, static fn (Container $c): AdminAutorController => new AdminAutorController($c->get(View::class), $c->get(AutorAdminService::class), $c->get(PaisRepository::class), $c->get(PerfilService::class)));
$contenedor->set(AdminCategoriaBlogController::class, static fn (Container $c): AdminCategoriaBlogController => new AdminCategoriaBlogController($c->get(View::class), $c->get(CategoriaBlogAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminMomentoController::class, static fn (Container $c): AdminMomentoController => new AdminMomentoController($c->get(View::class), $c->get(MomentoLiturgicoAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminAcordeController::class, static fn (Container $c): AdminAcordeController => new AdminAcordeController($c->get(View::class), $c->get(AcordeAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminArticuloController::class, static fn (Container $c): AdminArticuloController => new AdminArticuloController($c->get(View::class), $c->get(ArticuloAdminService::class), $c->get(CategoriaBlogRepository::class), $c->get(PerfilService::class)));
$contenedor->set(AdminDocumentoController::class, static fn (Container $c): AdminDocumentoController => new AdminDocumentoController($c->get(View::class), $c->get(DocumentoAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminLecturaController::class, static fn (Container $c): AdminLecturaController => new AdminLecturaController($c->get(View::class), $c->get(LecturaAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminPaisController::class, static fn (Container $c): AdminPaisController => new AdminPaisController($c->get(View::class), $c->get(PaisAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(ParroquiaController::class, static fn (Container $c): ParroquiaController => new ParroquiaController($c->get(View::class), $c->get(ParroquiaService::class)));
$contenedor->set(AdminParroquiaController::class, static fn (Container $c): AdminParroquiaController => new AdminParroquiaController($c->get(View::class), $c->get(ParroquiaAdminService::class), $c->get(PaisRepository::class), $c->get(PerfilService::class)));
$contenedor->set(AdminCantoController::class, static fn (Container $c): AdminCantoController => new AdminCantoController($c->get(View::class), $c->get(CantoAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminTagController::class, static fn (Container $c): AdminTagController => new AdminTagController($c->get(View::class), $c->get(TagAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminUsuarioController::class, static fn (Container $c): AdminUsuarioController => new AdminUsuarioController($c->get(View::class), $c->get(UsuarioAdminService::class), $c->get(PerfilService::class), $c->get(PaisRepository::class)));
$contenedor->set(AdminAvatarController::class, static fn (Container $c): AdminAvatarController => new AdminAvatarController($c->get(View::class), $c->get(AvatarAdminService::class), $c->get(PerfilService::class)));
$contenedor->set(AdminListaController::class, static fn (Container $c): AdminListaController => new AdminListaController($c->get(View::class), $c->get(ListaAdminService::class), $c->get(PerfilService::class), $c->get(LiturgiaService::class)));
$contenedor->set(AuthMiddleware::class, static fn (): AuthMiddleware => new AuthMiddleware());

$router = new Router();
(function (Router $r): void {
    require __DIR__ . '/../config/routes/web.php';
})($router);

App::setRouter($router);

$request = Request::desdeGlobales();

Session::iniciar($request->esHttps());

$resolverMiddlewareRuta = static function (string $nombre) use ($contenedor): Middleware {
    [$clave, $parametro] = array_pad(explode(':', $nombre, 2), 2, null);

    return match ($clave) {
        'auth' => $contenedor->get(AuthMiddleware::class),
        'role' => new RoleMiddleware((string) $parametro),
        default => throw new \RuntimeException("Middleware de ruta desconocido: «{$nombre}»."),
    };
};

$kernel = new Kernel($contenedor, $router, $contenedor->get(View::class), $resolverMiddlewareRuta);
$kernel->agregarMiddlewareGlobal(new SecurityHeadersMiddleware());
$kernel->agregarMiddlewareGlobal(new CsrfMiddleware());

$kernel->manejar($request)->enviar();
