/**
 * /listas/{ulid}: "Siguiente canto ▸" / "◂ Anterior" son enlaces de ancla
 * normales (href="#canto-id") — los navegadores actuales ya abren solos un
 * <details> cerrado cuando el ancla cae dentro. Esto solo lo garantiza en
 * los que todavía no lo hacen, para no depender de esa fecha de soporte en
 * un momento tan en vivo como estar cantando con la guitarra en la mano.
 */
(function () {
    'use strict';

    document.querySelectorAll('[data-ir-a-canto]').forEach(function (enlace) {
        enlace.addEventListener('click', function () {
            var destino = document.querySelector(enlace.getAttribute('href'));

            if (destino && 'open' in destino) {
                destino.open = true;
            }
        });
    });
}());
