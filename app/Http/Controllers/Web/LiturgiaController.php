<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\LiturgiaService;

final class LiturgiaController
{
    public function __construct(
        private readonly View $view,
        private readonly LiturgiaService $liturgia,
    ) {
    }

    public function hoy(Request $request): Response
    {
        return Response::redireccion(route('liturgia.dia', ['fecha' => hoyLocal()]));
    }

    public function dia(Request $request, string $fecha): Response
    {
        $momento = \DateTimeImmutable::createFromFormat('Y-m-d', $fecha);

        if ($momento === false || $momento->format('Y-m-d') !== $fecha) {
            throw new NoEncontradoException("La fecha «{$fecha}» no es válida.");
        }

        return Response::html($this->view->render('pages/liturgia/mostrar', [
            'fecha' => $fecha,
            'esHoy' => $fecha === hoyLocal(),
            'fechaAnterior' => $momento->modify('-1 day')->format('Y-m-d'),
            'fechaSiguiente' => $momento->modify('+1 day')->format('Y-m-d'),
            'lecturas' => $this->liturgia->lecturasDelDia($fecha),
        ]));
    }
}
