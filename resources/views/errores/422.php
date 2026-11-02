<?php
/** @var array<string, array<int, string>> $errores */
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Revisa los datos — CantaMisa</title>
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="flex min-h-screen items-center bg-white text-carbon">
<main class="mx-auto max-w-md px-4 text-center">
    <h1 class="font-display text-2xl font-bold text-marino-700">Revisa los campos marcados</h1>
    <div class="mt-4 rounded-xl border border-lit-rojo/30 bg-white px-5 py-4 text-left">
        <ul class="space-y-1 text-sm text-lit-rojo">
            <?php foreach ($errores as $campo => $mensajes): ?>
                <?php foreach ($mensajes as $mensaje): ?>
                    <li><strong><?= htmlspecialchars($campo, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
    <a class="mt-6 inline-flex items-center justify-center rounded-full bg-marino-600 px-6 py-3 text-sm font-semibold text-white hover:bg-marino-700" href="/">Volver al inicio</a>
</main>
</body>
</html>
