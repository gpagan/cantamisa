/**
 * Botón "Ver" junto a una o varias lecturas: clona la plantilla oculta más
 * cercana (cita, tema y texto ya saneado) dentro del <dialog> de la página.
 * Usa <dialog> nativo — sin librería de modales. El contenedor de la
 * plantilla puede ser cualquier elemento con data-contenedor-lectura (una
 * fila de la lista admin, la sección "Domingo que viene" del landing, o
 * filas agregadas después por JavaScript — p. ej. al elegir una fecha en
 * /admin/listas — por eso el click se escucha delegado en document y no
 * atado a los botones que existían al cargar la página).
 */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.querySelector('[data-modal-lectura]');
    var contenido = modal ? modal.querySelector('[data-modal-contenido]') : null;
    var botonCerrar = modal ? modal.querySelector('[data-cerrar-modal]') : null;

    if (!modal || !contenido) {
        return;
    }

    document.addEventListener('click', function (evento) {
        var boton = evento.target.closest('[data-abrir-modal]');

        if (!boton) {
            return;
        }

        var contenedor = boton.closest('[data-contenedor-lectura]');
        var plantilla = contenedor ? contenedor.querySelector('[data-plantilla-lectura]') : null;

        if (!plantilla) {
            return;
        }

        contenido.innerHTML = '';
        contenido.appendChild(plantilla.content.cloneNode(true));
        modal.showModal();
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
