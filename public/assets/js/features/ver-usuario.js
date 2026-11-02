/**
 * Modal con toda la información del usuario (sin entrar a editar)
 */
(function () {
    'use strict';

    var modal = document.getElementById('modal-ver-usuario');
    var contenido = document.querySelector('[data-contenido-ver-usuario]');
    var cerrar = document.querySelector('[data-cerrar-ver-usuario]');

    if (!modal || !contenido) {
        return;
    }

    document.querySelectorAll('[data-abrir-ver-usuario]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var id = boton.getAttribute('data-abrir-ver-usuario');
            var plantilla = document.querySelector('template[data-ficha-usuario="' + id + '"]');

            if (!plantilla) {
                return;
            }

            contenido.innerHTML = '';
            contenido.appendChild(plantilla.content.cloneNode(true));
            modal.showModal();
        });
    });

    if (cerrar) {
        cerrar.addEventListener('click', function () {
            modal.close();
        });
    }

    modal.addEventListener('click', function (evento) {
        if (evento.target === modal) {
            modal.close();
        }
    });
})();
