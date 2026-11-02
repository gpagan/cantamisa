<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Repositories\ConfiguracionRepository;
use CantaMisa\Repositories\TiempoLiturgicoRepository;

/**
 * El banner "Estás en Tiempo Ordinario · Semana 26" del hero del inicio
 * (home.php) hoy es un valor fijo en HomeController. Esto lo pasa a
 * /admin/inicio: el admin elige el tiempo litúrgico (de los ya creados en
 * /admin/tiempos — el nombre y el color del badge salen de ahí, no se
 * repiten acá) y escribe la semana como texto libre ("Semana 26", "Octava de
 * Pascua"…) porque el cálculo automático del calendario litúrgico (§6.4 de
 * CLAUDE.md) todavía no existe.
 */
final class ConfiguracionInicioService
{
    private const CLAVE_TIEMPO_ID = 'inicio_tiempo_actual_id';
    private const CLAVE_SEMANA = 'inicio_semana_actual';

    public function __construct(
        private readonly ConfiguracionRepository $configuraciones,
        private readonly TiempoLiturgicoRepository $tiempos,
    ) {
    }

    /**
     * @return array{tiempoId: ?int, semana: string}
     */
    public function obtener(): array
    {
        $tiempoId = $this->configuraciones->obtener(self::CLAVE_TIEMPO_ID);

        return [
            'tiempoId' => $tiempoId !== null && $tiempoId !== '' ? (int) $tiempoId : null,
            'semana' => $this->configuraciones->obtener(self::CLAVE_SEMANA) ?? '',
        ];
    }

    public function actualizar(?int $tiempoId, string $semana): void
    {
        $this->configuraciones->guardar(self::CLAVE_TIEMPO_ID, $tiempoId !== null ? (string) $tiempoId : null);
        $this->configuraciones->guardar(self::CLAVE_SEMANA, trim($semana) !== '' ? trim($semana) : null);
    }

    /**
     * Lo que pinta el hero del inicio. Si nadie configuró nada todavía (o
     * el tiempo elegido se borró después), cae a un valor neutro en vez de
     * romper la página.
     *
     * @return array{nombre: string, semana: string, color: string}
     */
    public function paraLanding(): array
    {
        $datos = $this->obtener();
        $tiempo = $datos['tiempoId'] !== null ? $this->tiempos->buscarPorId($datos['tiempoId']) : null;

        return [
            'nombre' => $tiempo['nombre'] ?? 'Tiempo Ordinario',
            'semana' => $datos['semana'],
            'color' => $tiempo['color'] ?? 'verde',
        ];
    }
}
