<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Core\Session;
use CantaMisa\Models\Usuario;
use CantaMisa\Repositories\AvatarRepository;
use CantaMisa\Repositories\UsuarioRepository;

final class PerfilService
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly AvatarRepository $avatares,
    ) {
    }

    public function actual(): Usuario
    {
        $id = Session::get('usuario_id');
        $usuario = $id !== null ? $this->usuarios->buscarPorId((int) $id) : null;

        if ($usuario === null) {
            throw new NoEncontradoException('No se encontró la sesión del usuario.');
        }

        return $usuario;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(array $datos): Usuario
    {
        $usuario = $this->actual();

        $this->usuarios->actualizarPerfil($usuario->id, [
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'] ?? '',
            'pais_id' => isset($datos['pais_id']) && $datos['pais_id'] !== '' ? (int) $datos['pais_id'] : null,
            'parroquia' => isset($datos['parroquia']) && $datos['parroquia'] !== '' ? $datos['parroquia'] : null,
        ]);

        return $this->actual();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function avataresDisponibles(): array
    {
        return $this->avatares->listarTodos();
    }

    public function actualizarAvatar(string $archivoAvatar): Usuario
    {
        if (!$this->avatares->existeArchivo($archivoAvatar)) {
            throw new ValidacionException(['avatar' => ['Elegí uno de los avatares disponibles.']]);
        }

        $usuario = $this->actual();
        $this->usuarios->actualizarPerfil($usuario->id, ['avatar' => $archivoAvatar]);

        return $this->actual();
    }

    public function cambiarClave(string $actual, string $nueva): void
    {
        $usuario = $this->actual();
        $fila = $this->usuarios->buscarFilaPorId($usuario->id);

        if ($fila === null || !password_verify($actual, (string) $fila['password'])) {
            throw new ValidacionException(['clave_actual' => ['La contraseña actual no es correcta.']]);
        }

        $this->usuarios->actualizarPassword($usuario->id, password_hash($nueva, PASSWORD_ARGON2ID));
    }
}
