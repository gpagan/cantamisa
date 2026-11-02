<?php

declare(strict_types=1);

/**
 * TEMPORAL — solo para capturas locales. Inicia sesión como el usuario
 * indicado y redirige a la ruta pedida. Se borra al terminar.
 */

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'secure' => false,
    'samesite' => 'Lax',
]);
session_name('cantamisa_session');
session_start();

$_SESSION['usuario_id'] = (int) ($_GET['uid'] ?? 1);
$_SESSION['usuario_rol'] = (string) ($_GET['rol'] ?? 'admin');

session_write_close();

$destino = (string) ($_GET['ruta'] ?? '/cancioneros/nuevo');

header('Location: ' . $destino, true, 302);
echo 'Redirigiendo a ' . htmlspecialchars($destino, ENT_QUOTES);
