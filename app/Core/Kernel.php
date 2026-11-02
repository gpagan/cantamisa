<?php

declare(strict_types=1);

namespace CantaMisa\Core;

use CantaMisa\Core\Exceptions\NoAutorizadoException;
use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;

final class Kernel
{
    /** @var array<int, Middleware> */
    private array $middlewareGlobal = [];

    /**
     * @param ?\Closure(string): Middleware $resolverMiddlewareRuta convierte un
     *        nombre de middleware de ruta ("auth", "role:admin") en su instancia
     */
    public function __construct(
        private readonly Container $contenedor,
        private readonly Router $router,
        private readonly View $view,
        private readonly ?\Closure $resolverMiddlewareRuta = null,
    ) {
    }

    public function agregarMiddlewareGlobal(Middleware $middleware): void
    {
        $this->middlewareGlobal[] = $middleware;
    }

    public function manejar(Request $request): Response
    {
        $errorAppDebug = Env::getBool('APP_DEBUG', false);

        try {
            $resuelto = $this->router->resolver($request->metodo(), $request->ruta());

            if ($resuelto === null) {
                $codigoEstado = $this->router->existeRuta($request->ruta()) ? 405 : 404;

                throw new NoEncontradoException("No se encontró la ruta {$request->ruta()}.", $codigoEstado);
            }

            [$accion, $parametros, $nombresMiddleware] = $resuelto;

            $despachador = function (Request $request) use ($accion, $parametros): Response {
                [$claseControlador, $metodo] = $accion;
                $controlador = $this->contenedor->get($claseControlador);
                $argumentos = $this->convertirParametrosDeRuta($claseControlador, $metodo, $parametros);

                return $controlador->{$metodo}($request, ...$argumentos);
            };

            if ($this->resolverMiddlewareRuta !== null) {
                foreach (array_reverse($nombresMiddleware) as $nombreMiddleware) {
                    $middleware = ($this->resolverMiddlewareRuta)($nombreMiddleware);
                    $siguienteActual = $despachador;
                    $despachador = static fn (Request $request): Response => $middleware->manejar($request, $siguienteActual);
                }
            }

            foreach (array_reverse($this->middlewareGlobal) as $middleware) {
                $siguienteActual = $despachador;
                $despachador = static fn (Request $request): Response => $middleware->manejar($request, $siguienteActual);
            }

            return $despachador($request);
        } catch (ValidacionException $error) {
            return Response::html($this->view->render('errores/422', ['errores' => $error->errores()], ''), 422);
        } catch (NoAutorizadoException) {
            return Response::html($this->view->render('errores/403', [], ''), 403);
        } catch (NoEncontradoException $error) {
            $codigo = $error->getCode() > 0 ? $error->getCode() : 404;

            return Response::html($this->view->render('errores/404', [], ''), $codigo);
        } catch (\Throwable $error) {
            error_log($error->getMessage() . "\n" . $error->getTraceAsString());

            if ($errorAppDebug) {
                throw $error;
            }

            return Response::html($this->view->render('errores/500', [], ''), 500);
        }
    }

    /**
     * El Router siempre captura los parámetros de la URL como string (vienen
     * de una expresión regular). Con `strict_types=1` eso falla en cualquier
     * acción que declare, por ejemplo, `int $id` — aquí se convierte cada
     * valor al tipo real que pide la firma del método antes de invocarlo.
     *
     * @param array<string, string> $parametros
     * @return array<int, mixed>
     */
    private function convertirParametrosDeRuta(string $claseControlador, string $metodo, array $parametros): array
    {
        $parametrosMetodo = (new \ReflectionMethod($claseControlador, $metodo))->getParameters();
        $convertidos = [];
        $indice = 1; // el parámetro 0 del método siempre es Request

        foreach (array_values($parametros) as $valor) {
            $tipo = ($parametrosMetodo[$indice] ?? null)?->getType();
            $nombreTipo = $tipo instanceof \ReflectionNamedType ? $tipo->getName() : null;

            $convertidos[] = match ($nombreTipo) {
                'int' => (int) $valor,
                'float' => (float) $valor,
                default => $valor,
            };

            $indice++;
        }

        return $convertidos;
    }
}
