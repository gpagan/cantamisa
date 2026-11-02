/**
 * Zona de arrastrar-y-soltar con vista previa para el campo de fotografía
 * (autores, y cualquier otro formulario que use el mismo marcado). Mejora
 * progresiva: sin este script el <input type="file"> normal sigue
 * funcionando igual, solo sin arrastre ni vista previa instantánea.
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-modulo="subida-foto"]').forEach(function (raiz) {
        var zona = raiz.querySelector('[data-zona-soltar]');
        var entrada = raiz.querySelector('input[type="file"]');
        var vistaPrevia = raiz.querySelector('[data-vista-previa]');
        var marcadorVacio = raiz.querySelector('[data-marcador-vacio]');

        if (!zona || !entrada || !vistaPrevia) {
            return;
        }

        function mostrarArchivo(archivo) {
            if (!archivo || archivo.type.indexOf('image/') !== 0) {
                return;
            }

            var lector = new FileReader();
            lector.onload = function (evento) {
                vistaPrevia.src = String(evento.target.result);
                vistaPrevia.classList.remove('hidden');
                if (marcadorVacio) {
                    marcadorVacio.classList.add('hidden');
                }
            };
            lector.readAsDataURL(archivo);
        }

        entrada.addEventListener('change', function () {
            if (entrada.files && entrada.files[0]) {
                mostrarArchivo(entrada.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(function (tipoEvento) {
            zona.addEventListener(tipoEvento, function (evento) {
                evento.preventDefault();
                evento.stopPropagation();
                zona.classList.add('border-marino-500', 'bg-marino-50');
            });
        });

        ['dragleave', 'drop'].forEach(function (tipoEvento) {
            zona.addEventListener(tipoEvento, function (evento) {
                evento.preventDefault();
                evento.stopPropagation();
                zona.classList.remove('border-marino-500', 'bg-marino-50');
            });
        });

        zona.addEventListener('drop', function (evento) {
            var archivos = evento.dataTransfer ? evento.dataTransfer.files : null;

            if (archivos && archivos[0]) {
                entrada.files = archivos;
                mostrarArchivo(archivos[0]);
            }
        });
    });
});
