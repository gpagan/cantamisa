<?php

declare(strict_types=1);

namespace CantaMisa\Support;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Envoltorio mínimo de Dompdf para convertir HTML ya renderizado (con
 * View::render(..., layout: '')) en bytes de PDF. `isRemoteEnabled` queda en
 * false (regla de §1.1 de CLAUDE.md): el HTML de la plantilla solo puede usar
 * rutas locales.
 */
final class PdfGenerador
{
    /**
     * El "chroot" por defecto de Dompdf es su propia carpeta en vendor/, así
     * que cualquier imagen del proyecto (el logo, por ejemplo) fuera de ahí se
     * ignora en silencio. Se amplía a la raíz del proyecto para que las rutas
     * absolutas bajo `public/` carguen.
     */
    public function __construct(private readonly string $directorioProyecto)
    {
    }

    public function generar(string $html): string
    {
        $opciones = new Options();
        $opciones->setIsRemoteEnabled(false);
        $opciones->setDefaultPaperSize('letter');
        $opciones->setChroot([$this->directorioProyecto, $opciones->getRootDir()]);

        $dompdf = new Dompdf($opciones);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
