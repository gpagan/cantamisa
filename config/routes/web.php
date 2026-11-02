<?php

declare(strict_types=1);

use CantaMisa\Core\Router;
use CantaMisa\Http\Controllers\Web\Admin\AcordeController as AdminAcordeController;
use CantaMisa\Http\Controllers\Web\Admin\ArticuloController as AdminArticuloController;
use CantaMisa\Http\Controllers\Web\Admin\AutorController as AdminAutorController;
use CantaMisa\Http\Controllers\Web\Admin\AvatarController as AdminAvatarController;
use CantaMisa\Http\Controllers\Web\Admin\CantoController as AdminCantoController;
use CantaMisa\Http\Controllers\Web\Admin\CategoriaBlogController as AdminCategoriaBlogController;
use CantaMisa\Http\Controllers\Web\Admin\DashboardController as AdminDashboardController;
use CantaMisa\Http\Controllers\Web\Admin\DocumentoController as AdminDocumentoController;
use CantaMisa\Http\Controllers\Web\Admin\InicioController as AdminInicioController;
use CantaMisa\Http\Controllers\Web\Admin\LecturaController as AdminLecturaController;
use CantaMisa\Http\Controllers\Web\Admin\ListaController as AdminListaController;
use CantaMisa\Http\Controllers\Web\Admin\MomentoController as AdminMomentoController;
use CantaMisa\Http\Controllers\Web\Admin\PaisController as AdminPaisController;
use CantaMisa\Http\Controllers\Web\Admin\ParroquiaController as AdminParroquiaController;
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

/** @var Router $r */

$r->get('/', [HomeController::class, 'index'])->name('home');

$r->get('/registro', [AuthController::class, 'mostrarRegistro'])->name('auth.registro');
$r->post('/registro', [AuthController::class, 'registrar'])->name('auth.registrar');
$r->get('/login', [AuthController::class, 'mostrarLogin'])->name('auth.login');
$r->post('/login', [AuthController::class, 'iniciarSesion'])->name('auth.iniciarSesion');
$r->post('/logout', [AuthController::class, 'cerrarSesion'])->name('auth.logout');

$r->get('/cantos', [CantoController::class, 'index'])->name('cantos.index');
$r->get('/cantos/{slug:[a-z0-9-]+}', [CantoController::class, 'show'])->name('cantos.show');
$r->get('/cantos/{slug:[a-z0-9-]+}/pdf', [CantoController::class, 'pdf'])->name('cantos.pdf');
$r->post('/cantos/{slug:[a-z0-9-]+}/me-gusta', [CantoController::class, 'meGusta'])->name('cantos.meGusta');

$r->get('/autores', [AutorController::class, 'index'])->name('autores.index');
$r->get('/autores/{slug:[a-z0-9-]+}', [AutorController::class, 'show'])->name('autores.show');

$r->get('/blog', [ArticuloController::class, 'index'])->name('blog.index');
$r->get('/blog/{slug:[a-z0-9-]+}', [ArticuloController::class, 'show'])->name('blog.show');

$r->get('/documentos', [DocumentoController::class, 'index'])->name('documentos.index');

$r->get('/parroquias', [ParroquiaController::class, 'index'])->name('parroquias.index');

$r->get('/liturgia', [LiturgiaController::class, 'hoy'])->name('liturgia.hoy');
$r->get('/liturgia/{fecha:\d{4}-\d{2}-\d{2}}', [LiturgiaController::class, 'dia'])->name('liturgia.dia');

$r->get('/listas/{ulid:[0-9A-HJKMNP-TV-Z]{26}}', [ListaController::class, 'show'])->name('listas.show');
$r->get('/listas/{ulid:[0-9A-HJKMNP-TV-Z]{26}}/pdf', [ListaController::class, 'pdf'])->name('listas.pdf');

$r->get('/media/{ulid:[0-9A-HJKMNP-TV-Z]{26}}', [MediaController::class, 'mostrar'])->name('media.mostrar');

$r->grupo(['prefix' => '/perfil', 'middleware' => ['auth']], function (Router $r): void {
    $r->get('/', [PerfilController::class, 'mostrar'])->name('perfil.mostrar');
    $r->put('/', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    $r->put('/avatar', [PerfilController::class, 'actualizarAvatar'])->name('perfil.avatar');
});

$r->grupo(['prefix' => '/cancioneros', 'middleware' => ['auth']], function (Router $r): void {
    $r->get('/', [CancioneroController::class, 'index'])->name('cancioneros.index');
    $r->get('/nuevo', [CancioneroController::class, 'crear'])->name('cancioneros.crear');
    $r->post('/', [CancioneroController::class, 'guardar'])->name('cancioneros.guardar');
    $r->get('/{id:\d+}/editar', [CancioneroController::class, 'editar'])->name('cancioneros.editar');
    $r->put('/{id:\d+}', [CancioneroController::class, 'actualizar'])->name('cancioneros.actualizar');
    $r->delete('/{id:\d+}', [CancioneroController::class, 'eliminar'])->name('cancioneros.eliminar');
});

$r->grupo(['prefix' => '/admin', 'middleware' => ['auth', 'role:admin']], function (Router $r): void {
    $r->get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    $r->get('/usuarios', [AdminUsuarioController::class, 'index'])->name('admin.usuarios.index');
    $r->get('/usuarios/{id:\d+}/editar', [AdminUsuarioController::class, 'editar'])->name('admin.usuarios.editar');
    $r->put('/usuarios/{id:\d+}', [AdminUsuarioController::class, 'actualizar'])->name('admin.usuarios.actualizar');
    $r->post('/usuarios/{id:\d+}/avatar', [AdminUsuarioController::class, 'actualizarAvatar'])->name('admin.usuarios.avatar');
    $r->delete('/usuarios/{id:\d+}', [AdminUsuarioController::class, 'eliminar'])->name('admin.usuarios.eliminar');

    $r->get('/avatares', [AdminAvatarController::class, 'index'])->name('admin.avatares.index');
    $r->post('/avatares', [AdminAvatarController::class, 'guardar'])->name('admin.avatares.guardar');
    $r->delete('/avatares/{id:\d+}', [AdminAvatarController::class, 'eliminar'])->name('admin.avatares.eliminar');
    $r->get('/inicio', [AdminInicioController::class, 'mostrar'])->name('admin.inicio.mostrar');
    $r->post('/inicio', [AdminInicioController::class, 'actualizar'])->name('admin.inicio.actualizar');
    $r->get('/perfil', [AdminPerfilController::class, 'mostrar'])->name('admin.perfil.mostrar');
    $r->post('/perfil', [AdminPerfilController::class, 'actualizar'])->name('admin.perfil.actualizar');
    $r->post('/perfil/avatar', [AdminPerfilController::class, 'actualizarAvatar'])->name('admin.perfil.avatar');
    $r->post('/perfil/clave', [AdminPerfilController::class, 'cambiarClave'])->name('admin.perfil.clave');

    $r->get('/autores', [AdminAutorController::class, 'index'])->name('admin.autores.index');
    $r->get('/autores/nuevo', [AdminAutorController::class, 'crear'])->name('admin.autores.crear');
    $r->post('/autores', [AdminAutorController::class, 'guardar'])->name('admin.autores.guardar');
    $r->get('/autores/{id:\d+}/editar', [AdminAutorController::class, 'editar'])->name('admin.autores.editar');
    $r->put('/autores/{id:\d+}', [AdminAutorController::class, 'actualizar'])->name('admin.autores.actualizar');
    $r->delete('/autores/{id:\d+}', [AdminAutorController::class, 'eliminar'])->name('admin.autores.eliminar');

    $r->get('/cantos', [AdminCantoController::class, 'index'])->name('admin.cantos.index');
    $r->get('/cantos/nuevo', [AdminCantoController::class, 'crear'])->name('admin.cantos.crear');
    $r->post('/cantos', [AdminCantoController::class, 'guardar'])->name('admin.cantos.guardar');
    $r->get('/cantos/{id:\d+}/editar', [AdminCantoController::class, 'editar'])->name('admin.cantos.editar');
    $r->put('/cantos/{id:\d+}', [AdminCantoController::class, 'actualizar'])->name('admin.cantos.actualizar');
    $r->delete('/cantos/{id:\d+}', [AdminCantoController::class, 'eliminar'])->name('admin.cantos.eliminar');

    $r->get('/momentos', [AdminMomentoController::class, 'index'])->name('admin.momentos.index');
    $r->get('/momentos/nuevo', [AdminMomentoController::class, 'crear'])->name('admin.momentos.crear');
    $r->post('/momentos', [AdminMomentoController::class, 'guardar'])->name('admin.momentos.guardar');
    $r->get('/momentos/{id:\d+}/editar', [AdminMomentoController::class, 'editar'])->name('admin.momentos.editar');
    $r->put('/momentos/{id:\d+}', [AdminMomentoController::class, 'actualizar'])->name('admin.momentos.actualizar');
    $r->delete('/momentos/{id:\d+}', [AdminMomentoController::class, 'eliminar'])->name('admin.momentos.eliminar');

    $r->get('/categorias-blog', [AdminCategoriaBlogController::class, 'index'])->name('admin.categoriasBlog.index');
    $r->get('/categorias-blog/nueva', [AdminCategoriaBlogController::class, 'crear'])->name('admin.categoriasBlog.crear');
    $r->post('/categorias-blog', [AdminCategoriaBlogController::class, 'guardar'])->name('admin.categoriasBlog.guardar');
    $r->get('/categorias-blog/{id:\d+}/editar', [AdminCategoriaBlogController::class, 'editar'])->name('admin.categoriasBlog.editar');
    $r->put('/categorias-blog/{id:\d+}', [AdminCategoriaBlogController::class, 'actualizar'])->name('admin.categoriasBlog.actualizar');
    $r->delete('/categorias-blog/{id:\d+}', [AdminCategoriaBlogController::class, 'eliminar'])->name('admin.categoriasBlog.eliminar');

    $r->get('/articulos', [AdminArticuloController::class, 'index'])->name('admin.articulos.index');
    $r->get('/articulos/nuevo', [AdminArticuloController::class, 'crear'])->name('admin.articulos.crear');
    $r->post('/articulos', [AdminArticuloController::class, 'guardar'])->name('admin.articulos.guardar');
    $r->get('/articulos/{id:\d+}/editar', [AdminArticuloController::class, 'editar'])->name('admin.articulos.editar');
    $r->put('/articulos/{id:\d+}', [AdminArticuloController::class, 'actualizar'])->name('admin.articulos.actualizar');
    $r->delete('/articulos/{id:\d+}', [AdminArticuloController::class, 'eliminar'])->name('admin.articulos.eliminar');

    $r->get('/documentos', [AdminDocumentoController::class, 'index'])->name('admin.documentos.index');
    $r->get('/documentos/nuevo', [AdminDocumentoController::class, 'crear'])->name('admin.documentos.crear');
    $r->post('/documentos', [AdminDocumentoController::class, 'guardar'])->name('admin.documentos.guardar');
    $r->get('/documentos/{id:\d+}/editar', [AdminDocumentoController::class, 'editar'])->name('admin.documentos.editar');
    $r->put('/documentos/{id:\d+}', [AdminDocumentoController::class, 'actualizar'])->name('admin.documentos.actualizar');
    $r->delete('/documentos/{id:\d+}', [AdminDocumentoController::class, 'eliminar'])->name('admin.documentos.eliminar');

    $r->get('/acordes', [AdminAcordeController::class, 'index'])->name('admin.acordes.index');
    $r->get('/acordes/nuevo', [AdminAcordeController::class, 'crear'])->name('admin.acordes.crear');
    $r->post('/acordes', [AdminAcordeController::class, 'guardar'])->name('admin.acordes.guardar');
    $r->get('/acordes/{id:\d+}/editar', [AdminAcordeController::class, 'editar'])->name('admin.acordes.editar');
    $r->put('/acordes/{id:\d+}', [AdminAcordeController::class, 'actualizar'])->name('admin.acordes.actualizar');
    $r->delete('/acordes/{id:\d+}', [AdminAcordeController::class, 'eliminar'])->name('admin.acordes.eliminar');

    $r->get('/lecturas', [AdminLecturaController::class, 'index'])->name('admin.lecturas.index');
    $r->get('/lecturas/nueva', [AdminLecturaController::class, 'crear'])->name('admin.lecturas.crear');
    $r->post('/lecturas', [AdminLecturaController::class, 'guardar'])->name('admin.lecturas.guardar');
    $r->get('/lecturas/{id:\d+}/editar', [AdminLecturaController::class, 'editar'])->name('admin.lecturas.editar');
    $r->put('/lecturas/{id:\d+}', [AdminLecturaController::class, 'actualizar'])->name('admin.lecturas.actualizar');
    $r->delete('/lecturas/{id:\d+}', [AdminLecturaController::class, 'eliminar'])->name('admin.lecturas.eliminar');

    $r->get('/listas', [AdminListaController::class, 'index'])->name('admin.listas.index');
    $r->get('/listas/lecturas/{fecha:\d{4}-\d{2}-\d{2}}', [AdminListaController::class, 'lecturas'])->name('admin.listas.lecturas');
    $r->get('/listas/nueva', [AdminListaController::class, 'crear'])->name('admin.listas.crear');
    $r->post('/listas', [AdminListaController::class, 'guardar'])->name('admin.listas.guardar');
    $r->get('/listas/{id:\d+}/editar', [AdminListaController::class, 'editar'])->name('admin.listas.editar');
    $r->put('/listas/{id:\d+}', [AdminListaController::class, 'actualizar'])->name('admin.listas.actualizar');
    $r->delete('/listas/{id:\d+}', [AdminListaController::class, 'eliminar'])->name('admin.listas.eliminar');

    $r->get('/paises', [AdminPaisController::class, 'index'])->name('admin.paises.index');
    $r->get('/paises/nuevo', [AdminPaisController::class, 'crear'])->name('admin.paises.crear');
    $r->post('/paises', [AdminPaisController::class, 'guardar'])->name('admin.paises.guardar');
    $r->get('/paises/{id:\d+}/editar', [AdminPaisController::class, 'editar'])->name('admin.paises.editar');
    $r->put('/paises/{id:\d+}', [AdminPaisController::class, 'actualizar'])->name('admin.paises.actualizar');
    $r->delete('/paises/{id:\d+}', [AdminPaisController::class, 'eliminar'])->name('admin.paises.eliminar');

    $r->get('/tags', [AdminTagController::class, 'index'])->name('admin.tags.index');
    $r->get('/tags/nuevo', [AdminTagController::class, 'crear'])->name('admin.tags.crear');
    $r->post('/tags', [AdminTagController::class, 'guardar'])->name('admin.tags.guardar');
    $r->get('/tags/{id:\d+}/editar', [AdminTagController::class, 'editar'])->name('admin.tags.editar');
    $r->put('/tags/{id:\d+}', [AdminTagController::class, 'actualizar'])->name('admin.tags.actualizar');
    $r->delete('/tags/{id:\d+}', [AdminTagController::class, 'eliminar'])->name('admin.tags.eliminar');

    $r->get('/parroquias', [AdminParroquiaController::class, 'index'])->name('admin.parroquias.index');
    $r->get('/parroquias/nueva', [AdminParroquiaController::class, 'crear'])->name('admin.parroquias.crear');
    $r->post('/parroquias', [AdminParroquiaController::class, 'guardar'])->name('admin.parroquias.guardar');
    $r->get('/parroquias/{id:\d+}/editar', [AdminParroquiaController::class, 'editar'])->name('admin.parroquias.editar');
    $r->put('/parroquias/{id:\d+}', [AdminParroquiaController::class, 'actualizar'])->name('admin.parroquias.actualizar');
    $r->delete('/parroquias/{id:\d+}', [AdminParroquiaController::class, 'eliminar'])->name('admin.parroquias.eliminar');
    $r->post('/parroquias/{id:\d+}/horarios', [AdminParroquiaController::class, 'guardarHorario'])->name('admin.parroquias.horarios.guardar');
    $r->delete('/parroquias/{id:\d+}/horarios/{horarioId:\d+}', [AdminParroquiaController::class, 'eliminarHorario'])->name('admin.parroquias.horarios.eliminar');
    $r->post('/parroquias/{id:\d+}/imagenes', [AdminParroquiaController::class, 'guardarImagen'])->name('admin.parroquias.imagenes.guardar');
    $r->delete('/parroquias/{id:\d+}/imagenes/{imagenId:\d+}', [AdminParroquiaController::class, 'eliminarImagen'])->name('admin.parroquias.imagenes.eliminar');
});

// Comodín de respaldo para la URL raíz de cada parroquia (p. ej.
// cantamisa.com/cristo-resucitado). El Router resuelve por la PRIMERA ruta
// que haga match (sin "más específica gana"), así que esta tiene que ser
// la ÚLTIMA ruta GET registrada en todo el archivo — cualquier ruta nueva
// de un solo segmento (/lo-que-sea) debe ir ANTES de esta línea o quedará
// inalcanzable.
$r->get('/{slug:[a-z0-9-]+}', [ParroquiaController::class, 'show'])->name('parroquias.show');
