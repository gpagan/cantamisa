/**
 * Menú lateral del panel de administración: en móvil el aside vive fuera de
 * pantalla y se abre como cajón con el botón del header; en escritorio el
 * aside es estático y este módulo no interviene (las clases md: lo anulan).
 * El fondo oscuro, la tecla Escape y el botón ✕ lo cierran.
 */
(function () {
    'use strict';

    var sidebar = document.querySelector('[data-admin-sidebar]');
    var fondo = document.querySelector('[data-admin-fondo]');

    if (!sidebar || !fondo) {
        return;
    }

    function abrir() {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        fondo.hidden = false;
        document.body.classList.add('overflow-hidden');
    }

    function cerrar() {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        fondo.hidden = true;
        document.body.classList.remove('overflow-hidden');
    }

    document.querySelectorAll('[data-admin-menu-abrir]').forEach(function (boton) {
        boton.addEventListener('click', abrir);
    });

    document.querySelectorAll('[data-admin-menu-cerrar]').forEach(function (boton) {
        boton.addEventListener('click', cerrar);
    });

    fondo.addEventListener('click', cerrar);

    document.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') {
            cerrar();
        }
    });
})();
