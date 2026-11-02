/**
 * Botón "Copiar enlace" (liturgia del día, hoja de un canto…). El enlace de
 * WhatsApp es un simple <a href="https://wa.me/..."> — no necesita JS.
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-modulo="compartir"]').forEach(function (raiz) {
        var boton = raiz.querySelector('[data-accion="copiar-enlace"]');
        var etiqueta = raiz.querySelector('[data-etiqueta-copiar]');
        var url = raiz.dataset.url;

        if (!boton || !etiqueta || !url) {
            return;
        }

        boton.addEventListener('click', function () {
            var restaurar = function () {
                setTimeout(function () {
                    etiqueta.textContent = 'Copiar enlace';
                }, 1800);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    etiqueta.textContent = '¡Enlace copiado!';
                    restaurar();
                }).catch(function () {
                    etiqueta.textContent = 'No se pudo copiar';
                    restaurar();
                });

                return;
            }

            var campoTemporal = document.createElement('input');
            campoTemporal.value = url;
            document.body.appendChild(campoTemporal);
            campoTemporal.select();
            document.execCommand('copy');
            campoTemporal.remove();
            etiqueta.textContent = '¡Enlace copiado!';
            restaurar();
        });
    });
});
