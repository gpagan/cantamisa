/**
 * Vista previa de la bandera del catálogo mientras se escribe el código ISO.
 *
 * El set local de banderas se llama /assets/img/banderas/{iso2}.svg, así que
 * al teclear el código alfa-2 se puede mostrar la bandera real sin esperar a
 * guardar. Si ese país no tiene SVG, se cae en la insignia con las dos letras.
 *
 * No pisa la imagen que el usuario ya eligió en el campo de archivo, y delega
 * el arrastrar-y-soltar + la vista previa del archivo en subida-foto.js.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-modulo-bandera]').forEach(function (raiz) {
            var entrada = raiz.querySelector('input[type="file"]');
            var campoIso = raiz.querySelector('[data-campo-iso2]');
            var imagen = raiz.querySelector('[data-vista-previa]');
            var marca = raiz.querySelector('[data-marcador-vacio]');

            if (!campoIso || !imagen) {
                return;
            }

            function mostrarMarca(texto) {
                if (marca) {
                    marca.textContent = texto;
                    marca.classList.remove('hidden');
                }
                imagen.classList.add('hidden');
            }

            function mostrarImagen(url) {
                imagen.classList.remove('hidden');

                if (marca) {
                    marca.classList.add('hidden');
                }

                imagen.addEventListener('error', function alFallar() {
                    mostrarMarca(textoIso());
                }, { once: true });

                imagen.src = url;
            }

            function textoIso() {
                var codigo = campoIso.value.trim().toUpperCase();

                return codigo.length === 2 ? codigo : '··';
            }

            function aplicarDelCatalogo() {
                // Si ya hay un archivo elegido, manda el archivo: no lo pisamos.
                if (entrada && entrada.files && entrada.files.length > 0) {
                    return;
                }

                var codigo = campoIso.value.trim().toLowerCase();

                if (!/^[a-z]{2}$/.test(codigo)) {
                    mostrarMarca(textoIso());
                    return;
                }

                mostrarImagen('/assets/img/banderas/' + codigo + '.svg');
            }

            campoIso.addEventListener('input', aplicarDelCatalogo);
            campoIso.addEventListener('change', aplicarDelCatalogo);
            aplicarDelCatalogo();
        });
    });
})();
