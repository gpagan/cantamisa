/**
 * /liturgia/{fecha}: el selector de fecha navega al día elegido.
 *
 * El <input type="date"> va transparente encima del botón "Elegir fecha"
 * (position: absolute + opacity-0), así que el navegador abre su propio
 * calendario sin ayudas; aquí solo escuchamos el change y armamos la URL con
 * la plantilla que deja el servidor en data-url-base (p. ej. /liturgia/FECHA),
 * para no codificar la ruta en el cliente.
 */
(function () {
    'use strict';

    var campo = document.querySelector('[data-selector-fecha-liturgia]');

    if (!campo) {
        return;
    }

    var plantilla = campo.getAttribute('data-url-base') || '/liturgia/FECHA';

    campo.addEventListener('change', function () {
        if (!campo.value) {
            return;
        }

        window.location.href = plantilla.replace('FECHA', encodeURIComponent(campo.value));
    });
}());
