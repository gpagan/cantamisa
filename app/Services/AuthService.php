<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Core\Session;
use CantaMisa\Models\Usuario;
use CantaMisa\Repositories\UsuarioRepository;
use CantaMisa\Support\Ulid;

final class AuthService
{
    public function __construct(private readonly UsuarioRepository $usuarios)
    {
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function registrar(array $datos): Usuario
    {
        if ($this->usuarios->buscarFilaPorEmail((string) $datos['email']) !== null) {
            throw new ValidacionException(['email' => ['Ese correo ya está registrado.']]);
        }

        $id = $this->usuarios->crear([
            'ulid' => Ulid::generar(),
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'] ?? '',
            'username' => $this->generarUsername((string) $datos['email']),
            'email' => $datos['email'],
            'password' => password_hash((string) $datos['password'], PASSWORD_ARGON2ID),
            'rol' => 'visitante',
            'plan' => 'gratis',
            'pais_id' => isset($datos['pais_id']) && $datos['pais_id'] !== '' ? (int) $datos['pais_id'] : null,
            'parroquia' => $datos['parroquia'] ?? null,
            'zona_horaria' => 'America/Tegucigalpa',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $usuario = $this->usuarios->buscarPorId($id);

        if ($usuario === null) {
            throw new \RuntimeException('No se pudo registrar el usuario.');
        }

        $this->iniciarSesionPara($usuario);

        return $usuario;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function autenticar(array $datos): Usuario
    {
        $fila = $this->usuarios->buscarFilaPorEmail((string) $datos['email']);

        if ($fila === null || !password_verify((string) $datos['password'], (string) $fila['password'])) {
            throw new ValidacionException(['email' => ['Las credenciales no son correctas.']]);
        }

        $usuario = Usuario::desdeFila($fila);
        $this->usuarios->actualizarUltimoLogin($usuario->id);
        $this->iniciarSesionPara($usuario);

        return $usuario;
    }

    public function cerrarSesion(): void
    {
        Session::destruir();
    }

    private function iniciarSesionPara(Usuario $usuario): void
    {
        Session::regenerar();
        Session::set('usuario_id', $usuario->id);
        Session::set('usuario_rol', $usuario->rol);
    }

    private function generarUsername(string $email): string
    {
        $base = (string) preg_replace('/[^a-z0-9]+/', '', strtolower(explode('@', $email)[0]));
        $base = $base !== '' ? $base : 'usuario';

        return $base . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }
}
