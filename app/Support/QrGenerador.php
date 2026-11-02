<?php

declare(strict_types=1);

namespace CantaMisa\Support;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Envoltorio mínimo de Endroid\QrCode: un QR en PNG como data URI, listo
 * para <img src="...">, sin tocar el disco ni la red (local, §1.1 de
 * CLAUDE.md). Corrección de errores alta porque el PDF se imprime: un
 * doblez o una mancha en el papel no debe dejarlo inescaneable.
 */
final class QrGenerador
{
    public function dataUri(string $contenido, int $tamano = 200): string
    {
        $resultado = (new Builder(
            writer: new PngWriter(),
            data: $contenido,
            size: $tamano,
            margin: 8,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
        ))->build();

        return $resultado->getDataUri();
    }
}
