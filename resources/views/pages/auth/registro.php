<?php
/** @var array<int, array<string, mixed>> $paises */
?>
<section class="mx-auto max-w-sm px-4 py-14 md:px-6">
    <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Crea tu cuenta</h1>
    <p class="mt-1 text-carbon/70 dark:text-marfil/70">Guarda tus listas y sigue a tus autores favoritos.</p>

    <form class="mt-6 space-y-4" action="<?= e(route('auth.registrar')) ?>" method="post">
        <?= csrf_field() ?>
        <div>
            <label for="nombre" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Nombre</label>
            <input type="text" id="nombre" name="nombre" required
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <div>
            <label for="apellido" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Apellido</label>
            <input type="text" id="apellido" name="apellido"
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Correo</label>
            <input type="email" id="email" name="email" required
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Contraseña (mínimo 10 caracteres)</label>
            <input type="password" id="password" name="password" minlength="10" required
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <div>
            <label for="pais_id" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">País</label>
            <?= selector_pais($paises, 'pais_id', 'pais_id', null, 'Prefiero no decirlo') ?>
        </div>
        <div>
            <label for="parroquia" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Parroquia (opcional)</label>
            <input type="text" id="parroquia" name="parroquia" maxlength="150" placeholder="Ej: Parroquia San José"
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <button type="submit" class="w-full rounded-full bg-marino-600 px-6 py-3 text-sm font-semibold text-white hover:bg-marino-700">Registrarme</button>
    </form>
    <p class="mt-5 text-center text-sm text-carbon/70 dark:text-marfil/70">
        ¿Ya tienes cuenta? <a class="font-semibold text-marino-600 hover:underline dark:text-oro-300" href="<?= e(route('auth.login')) ?>">Entra aquí</a>.
    </p>
</section>
<script src="/assets/js/features/select-bandera.js"></script>
