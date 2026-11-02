<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class View
{
    public function __construct(private readonly string $directorioVistas)
    {
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function render(string $vista, array $datos = [], string $layout = 'layouts/app'): string
    {
        $contenido = $this->renderizarArchivo($vista, $datos);

        if ($layout === '') {
            return $contenido;
        }

        return $this->renderizarArchivo($layout, [...$datos, 'contenido' => $contenido]);
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function renderizarArchivo(string $vista, array $datos): string
    {
        $ruta = $this->directorioVistas . '/' . $vista . '.php';

        if (!is_file($ruta)) {
            throw new \RuntimeException("La vista «{$vista}» no existe en {$ruta}.");
        }

        $render = function (string $rutaPlantilla, array $variables): string {
            extract($variables, EXTR_SKIP);
            ob_start();
            require $rutaPlantilla;

            return (string) ob_get_clean();
        };

        return $render($ruta, $datos);
    }
}
