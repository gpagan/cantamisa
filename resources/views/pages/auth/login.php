<section class="mx-auto max-w-sm px-4 py-14 md:px-6">
    <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Inicia sesión</h1>

    <form class="mt-6 space-y-4" action="<?= e(route('auth.iniciarSesion')) ?>" method="post">
        <?= csrf_field() ?>
        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Correo</label>
            <input type="email" id="email" name="email" required
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Contraseña</label>
            <input type="password" id="password" name="password" required
                   class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>
        <button type="submit" class="w-full rounded-full bg-marino-600 px-6 py-3 text-sm font-semibold text-white hover:bg-marino-700">Entrar</button>
    </form>
    <p class="mt-5 text-center text-sm text-carbon/70 dark:text-marfil/70">
        ¿Aún no tienes cuenta? <a class="font-semibold text-marino-600 hover:underline dark:text-oro-300" href="<?= e(route('auth.registro')) ?>">Regístrate</a>.
    </p>
</section>
