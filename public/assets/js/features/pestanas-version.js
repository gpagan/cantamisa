/**
 * Pestañas de versión del visor de cantos: un canto tiene su versión
 * original y, si el administrador escribió una, también una versión cover
 * con otros acordes. La barra (marcada con data-modulo="pestanas-version")
 * llega oculta y se muestra solo cuando hay algo que elegir; sus paneles son
 * los bloques [data-panel-version="…"] de la misma página — la letra, la
 * tonalidad y los acordes de cada versión.
 *
 * Sin JavaScript la barra no aparece y las dos versiones se ven una debajo
 * de otra, cada una con su encabezado: se pierde el salto rápido, no el
 * contenido.
 */
(function () {
    'use strict';

    function iniciar(raiz) {
        var pestanas = Array.prototype.slice.call(raiz.querySelectorAll('[data-pestana-version]'));
        var ambito = raiz.closest('[data-versiones-canto]');

        if (ambito === null || pestanas.length < 2) {
            return;
        }

        var paneles = Array.prototype.slice.call(ambito.querySelectorAll('[data-panel-version]'));

        raiz.hidden = false;

        function mostrar(clave) {
            pestanas.forEach(function (pestana) {
                var activa = pestana.getAttribute('data-pestana-version') === clave;

                pestana.setAttribute('aria-selected', activa ? 'true' : 'false');
                // Solo la pestaña activa entra en el recorrido con el tabulador;
                // con las flechas se salta al resto (comportamiento de tablist).
                pestana.tabIndex = activa ? 0 : -1;
            });

            paneles.forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-panel-version') !== clave;
            });
        }

        function mover(desplazamiento) {
            var indice = pestanas.indexOf(pestanas.find(function (pestana) {
                return pestana.getAttribute('aria-selected') === 'true';
            }));

            var siguiente = pestanas[(indice + desplazamiento + pestanas.length) % pestanas.length];

            mostrar(siguiente.getAttribute('data-pestana-version'));
            siguiente.focus();
        }

        pestanas.forEach(function (pestana) {
            pestana.addEventListener('click', function () {
                mostrar(pestana.getAttribute('data-pestana-version'));
            });

            pestana.addEventListener('keydown', function (evento) {
                if (evento.key === 'ArrowRight' || evento.key === 'ArrowDown') {
                    evento.preventDefault();
                    mover(1);
                } else if (evento.key === 'ArrowLeft' || evento.key === 'ArrowUp') {
                    evento.preventDefault();
                    mover(-1);
                } else if (evento.key === 'Home') {
                    evento.preventDefault();
                    mostrar(pestanas[0].getAttribute('data-pestana-version'));
                    pestanas[0].focus();
                } else if (evento.key === 'End') {
                    evento.preventDefault();
                    mostrar(pestanas[pestanas.length - 1].getAttribute('data-pestana-version'));
                    pestanas[pestanas.length - 1].focus();
                }
            });
        });

        // Se abre en la que el servidor marcó como seleccionada (la original);
        // si no hubiera ninguna, en la primera.
        var inicial = pestanas.find(function (pestana) {
            return pestana.getAttribute('aria-selected') === 'true';
        });

        mostrar((inicial || pestanas[0]).getAttribute('data-pestana-version'));
    }

    document.querySelectorAll('[data-modulo="pestanas-version"]').forEach(iniciar);
}());
