/**
 * Botón "Cambiar avatar" en /perfil y /admin/perfil: abre el <dialog>
 * nativo con la galería de avatares disponibles. Sin librería de modales
 * (igual que modal-acorde.js).
 */
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.querySelector('[data-modal-avatar]');
    var botonAbrir = document.querySelector('[data-abrir-modal-avatar]');
    var botonCerrar = modal ? modal.querySelector('[data-cerrar-modal]') : null;

    if (!modal || !botonAbrir) {
        return;
    }

    botonAbrir.addEventListener('click', function () {
        modal.showModal();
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
