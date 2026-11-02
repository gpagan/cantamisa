<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\AvatarRepository;
use CantaMisa\Repositories\UsuarioRepository;

final class UsuarioAdminService
{
    public function __construct(
        private readonly UsuarioRepository $usuarios,
        private readonly AvatarRepository $avatares,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null, ?string $rol = null): array
    {
        return $this->usuarios->listarTodosAdmin($busqueda, $rol);
    }

    public function contarTodos(?string $rol = null): int
    {
        return $this->usuarios->contarTodosAdmin($rol);
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $usuario = $this->usuarios->buscarFilaPorId($id);

        if ($usuario === null) {
            throw new NoEncontradoException("El usuario #{$id} no existe.");
        }

        return $usuario;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $this->obtener($id);

        $this->usuarios->actualizarPerfil($id, [
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'] ?? '',
            'email' => $this->emailValido((string) $datos['email'], $id),
            'parroquia' => isset($datos['parroquia']) && $datos['parroquia'] !== '' ? $datos['parroquia'] : null,
            'pais_id' => isset($datos['pais_id']) && $datos['pais_id'] !== '' ? (int) $datos['pais_id'] : null,
            'rol' => $this->rolValido((string) $datos['rol']),
            'plan' => $this->planValido((string) $datos['plan']),
        ]);

        if (isset($datos['clave_nueva']) && $datos['clave_nueva'] !== '') {
            $this->usuarios->actualizarPassword($id, password_hash((string) $datos['clave_nueva'], PASSWORD_ARGON2ID));
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function avataresDisponibles(): array
    {
        return $this->avatares->listarTodos();
    }

    public function actualizarAvatar(int $id, string $archivoAvatar): void
    {
        $this->obtener($id);

        if (!$this->avatares->existeArchivo($archivoAvatar)) {
            throw new ValidacionException(['avatar' => ['Elegí uno de los avatares disponibles.']]);
        }

        $this->usuarios->actualizarPerfil($id, ['avatar' => $archivoAvatar]);
    }

    public function eliminar(int $id, int $usuarioActualId): void
    {
        if ($id === $usuarioActualId) {
            throw new ValidacionException(['id' => ['No podés eliminar tu propia cuenta desde aquí.']]);
        }

        $this->obtener($id);
        $this->usuarios->eliminar($id);
    }

    private function emailValido(string $email, int $exceptoId): string
    {
        $existente = $this->usuarios->buscarFilaPorEmail($email);

        if ($existente !== null && (int) $existente['id'] !== $exceptoId) {
            throw new ValidacionException(['email' => ['Ese correo ya está en uso por otra cuenta.']]);
        }

        return $email;
    }

    private function rolValido(string $rol): string
    {
        if (!array_key_exists($rol, config('roles', []))) {
            throw new ValidacionException(['rol' => ['Elegí un rol válido.']]);
        }

        return $rol;
    }

    private function planValido(string $plan): string
    {
        if (!in_array($plan, ['gratis', 'pro', 'ministerio'], true)) {
            throw new ValidacionException(['plan' => ['Elegí un plan válido.']]);
        }

        return $plan;
    }
}
