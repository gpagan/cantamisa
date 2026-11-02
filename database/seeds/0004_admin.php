<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Core\Env;
use CantaMisa\Support\Ulid;

return new class {
    public function ejecutar(Database $db): void
    {
        $email = Env::get('ADMIN_EMAIL', 'admin@cantamisa.com');
        $existe = $db->scalar('SELECT id FROM usuarios WHERE email = :email', ['email' => $email]);

        if ($existe !== null) {
            return;
        }

        $db->insert('usuarios', [
            'ulid' => Ulid::generar(),
            'nombre' => Env::get('ADMIN_NOMBRE', 'Administrador'),
            'apellido' => '',
            'username' => 'admin',
            'email' => $email,
            'email_verificado_at' => date('Y-m-d H:i:s'),
            'password' => password_hash((string) Env::get('ADMIN_PASSWORD', 'CambiaEstaClave123'), PASSWORD_ARGON2ID),
            'rol' => 'admin',
            'plan' => 'ministerio',
            'zona_horaria' => 'America/Tegucigalpa',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
