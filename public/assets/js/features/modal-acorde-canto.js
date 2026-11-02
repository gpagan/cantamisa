/**
 * Visor de un canto: tocar un acorde (en la letra o en la lista "Acordes
 * del canto") lo muestra grande en un modal centrado — clona la plantilla
 * de ese acorde dentro del <dialog> compartido. <dialog> nativo, sin
 * librería de modales (mismo patrón que modal-acorde.js en /admin/acordes).
 *
 * Los acordes de la letra no llevan un botón propio (son <span class="acorde">
 * generados por el servidor): se delega el clic sobre el contenedor de la
 * letra en vez de engancharlos uno por uno. Con pestañas de versiones hay
 * más de una letra en la página (original y cover), así que se delega
 * sobre todas las que estén marcadas; el modal y las plantillas son uno
 * solo, compartidos.
 */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.querySelector('[data-modal-acorde]');
    var contenido = modal ? modal.querySelector('[data-modal-contenido]') : null;
    var botonCerrar = modal ? modal.querySelector('[data-cerrar-modal]') : null;

    if (!modal || !contenido) {
        return;
    }

    function abrirAcorde(nombre) {
        var plantilla = document.querySelector('[data-plantilla-acorde="' + CSS.escape(nombre) + '"]');

        if (!plantilla) {
            return;
        }

        contenido.innerHTML = '';
        contenido.appendChild(plantilla.content.cloneNode(true));
        modal.showModal();
    }

    document.querySelectorAll('[data-contenedor-letra]').forEach(function (letra) {
        letra.addEventListener('click', function (evento) {
            var acorde = evento.target.closest('.acorde');

            if (acorde) {
                abrirAcorde(acorde.textContent.trim());
            }
        });
    });

    document.querySelectorAll('[data-abrir-modal-acorde]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            abrirAcorde(boton.getAttribute('data-abrir-modal-acorde') || '');
        });
    });

    if (botonCerrar) {
        botonCerrar.addEventListener('click', function () {
            modal.close();
        });
    }

    // Cerrar al hacer clic en el fondo (backdrop), no en el contenido.
    modal.addEventListener('click', function (evento) {
        if (evento.target === modal) {
            modal.close();
        }
    });
});
