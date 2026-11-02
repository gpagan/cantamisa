/**
 * Botón "Me gusta" de la hoja de un canto. El <form> es lo que de verdad
 * cuenta el "me gusta" (funciona sin JavaScript, con recarga de página); este
 * módulo solo evita que el mismo navegador lo repita, recordándolo en
 * localStorage.
 *
 * ponytail: no hay tabla de favoritos por usuario (§9.3 de CLAUDE.md,
 * pendiente), así que esto es un candado por navegador, no por cuenta — un
 * visitante con otro navegador o en incógnito puede volver a darle. Subir a
 * un control real cuando exista esa tabla y haya sesión en el sitio público.
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-modulo="me-gusta"]').forEach(function (formulario) {
        var slug = formulario.dataset.slug;
        var boton = formulario.querySelector('[data-boton-me-gusta]');

        if (!slug || !boton) {
            return;
        }

        var clave = 'cantamisa:me-gusta:' + slug;

        if (window.localStorage && localStorage.getItem(clave)) {
            boton.disabled = true;
            boton.textContent = 'Ya le diste me gusta';

            return;
        }

        formulario.addEventListener('submit', function () {
            try {
                localStorage.setItem(clave, '1');
            } catch (error) {
                // Sin localStorage (privado/bloqueado): el "me gusta" se
                // cuenta igual, solo no se recuerda para la próxima visita.
            }
        });
    });
});
