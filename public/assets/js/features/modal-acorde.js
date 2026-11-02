/**
 * Botón "Ver" en cada tarjeta de acorde: clona la plantilla oculta de esa
 * tarjeta dentro del <dialog> compartido de la página. Usa <dialog> nativo.
 */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.querySelector('[data-modal-acorde]');
    var contenido = modal ? modal.querySelector('[data-modal-contenido]') : null;
    var botonCerrar = modal ? modal.querySelector('[data-cerrar-modal]') : null;

    if (!modal || !contenido) {
        return;
    }

    document.querySelectorAll('[data-abrir-modal]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var tarjeta = boton.closest('article, li');
            var plantilla = tarjeta ? tarjeta.querySelector('[data-plantilla-acorde]') : null;

            if (!plantilla) {
                return;
            }

            contenido.innerHTML = '';
            contenido.appendChild(plantilla.content.cloneNode(true));
            if (typeof modal.showModal === 'function') {
                modal.showModal();
            } else {
                modal.setAttribute('open', '');
            }
        });
    });

    if (botonCerrar) {
        botonCerrar.addEventListener('click', function () {
            modal.close();
        });
    }

    modal.addEventListener('click', function (evento) {
        if (evento.target === modal) {
            modal.close();
        }
    });
});
