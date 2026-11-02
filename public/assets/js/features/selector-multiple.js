/**
 * Convierte un <select multiple> en un buscador con chips: se escribe, se
 * elige de la lista y el elegido aparece como chip removible. El <select>
 * real sigue siendo lo que se envía (mismo name="momentos[]"/"tiempos[]" que
 * antes con los checkboxes), así que sin JavaScript el formulario funciona
 * igual con el <select multiple> nativo.
 *
 * Con el atributo `data-permite-nuevos` (los tags), escribir algo que no está
 * en la lista y presionar Enter agrega una <option> nueva ya seleccionada, en
 * vez de limitarse a lo que ya existía en el catálogo.
 */
(function () {
    'use strict';

    function normalizar(texto) {
        return texto
            .toLowerCase()
            .normalize('NFD')
            .replace(/\p{Mn}/gu, '')
            .trim();
    }

    function iniciar(raiz) {
        var original = raiz.querySelector('[data-selector-original]');
        var entrada = raiz.querySelector('[data-selector-entrada]');
        var chips = raiz.querySelector('[data-selector-chips]');
        var lista = raiz.querySelector('[data-selector-sugerencias]');

        if (!original || !entrada || !chips || !lista) {
            return;
        }

        function opciones() {
            return Array.prototype.slice.call(original.options);
        }

        function seleccionadas() {
            return opciones().filter(function (opcion) { return opcion.selected; });
        }

        function pintarChips() {
            chips.textContent = '';

            seleccionadas().forEach(function (opcion) {
                var nombre = opcion.textContent.trim();

                var chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-marino-50 px-3 py-1 text-sm text-marino-700 dark:bg-white/10 dark:text-marfil';

                var etiqueta = document.createElement('span');
                etiqueta.textContent = nombre;
                chip.appendChild(etiqueta);

                var quitar = document.createElement('button');
                quitar.type = 'button';
                quitar.className = 'text-marino-600 hover:text-lit-rojo dark:text-marfil/70';
                quitar.setAttribute('aria-label', 'Quitar ' + nombre);
                quitar.textContent = '×';
                quitar.addEventListener('click', function () {
                    opcion.selected = false;
                    pintarChips();
                });

                chip.appendChild(quitar);
                chips.appendChild(chip);
            });

            // La selección cambia por propiedad (opcion.selected = …), que no
            // dispara eventos nativos: se avisa al <select> para que otros
            // módulos puedan seguirlo — la ficha en vivo del formulario de
            // cantos (ficha-en-vivo.js) escucha este 'change' para repintar sus
            // chips de momento, tiempo y tags.
            original.dispatchEvent(new Event('change'));
        }

        function sugerenciasPara(texto) {
            var clave = normalizar(texto);

            return opciones()
                .filter(function (opcion) { return !opcion.selected; })
                .filter(function (opcion) { return normalizar(opcion.textContent).indexOf(clave) !== -1; })
                .slice(0, 8);
        }

        function cerrarSugerencias() {
            lista.hidden = true;
            entrada.setAttribute('aria-expanded', 'false');
        }

        function pintarSugerencias(texto) {
            var sugerencias = sugerenciasPara(texto);

            lista.textContent = '';

            if (sugerencias.length === 0) {
                cerrarSugerencias();
                return;
            }

            sugerencias.forEach(function (opcion) {
                var item = document.createElement('li');
                item.setAttribute('role', 'option');
                item.className = 'cursor-pointer px-3 py-2 text-sm text-carbon hover:bg-carbon/5 dark:text-marfil dark:hover:bg-white/10';
                item.textContent = opcion.textContent.trim();

                item.addEventListener('mousedown', function (evento) {
                    // mousedown y no click: el input perdería el foco antes de
                    // que llegue el click y la lista se cerraría antes de tiempo.
                    evento.preventDefault();
                    opcion.selected = true;
                    entrada.value = '';
                    pintarChips();
                    cerrarSugerencias();
                    entrada.focus();
                });

                lista.appendChild(item);
            });

            lista.hidden = false;
            entrada.setAttribute('aria-expanded', 'true');
        }

        entrada.addEventListener('input', function () {
            pintarSugerencias(entrada.value);
        });

        entrada.addEventListener('focus', function () {
            pintarSugerencias(entrada.value);
        });

        entrada.addEventListener('blur', function () {
            window.setTimeout(cerrarSugerencias, 120);
        });

        entrada.addEventListener('keydown', function (evento) {
            if (evento.key === 'Escape') {
                cerrarSugerencias();
                return;
            }

            if (evento.key === 'Enter' && raiz.hasAttribute('data-permite-nuevos') && entrada.value.trim() !== '') {
                evento.preventDefault();
                agregarNueva(entrada.value);
                return;
            }

            if (evento.key === 'Backspace' && entrada.value === '') {
                var ultima = seleccionadas().pop();

                if (ultima) {
                    ultima.selected = false;
                    pintarChips();
                }
            }
        });

        /**
         * Usa la opción existente si el texto ya está en la lista (sin
         * distinguir mayúsculas ni tildes); si no, crea una nueva.
         */
        function agregarNueva(texto) {
            var limpio = texto.trim();
            var clave = normalizar(limpio);
            var existente = opciones().filter(function (opcion) { return normalizar(opcion.textContent) === clave; })[0];

            if (!existente) {
                existente = document.createElement('option');
                existente.value = limpio;
                existente.textContent = limpio;
                original.appendChild(existente);
            }

            existente.selected = true;
            entrada.value = '';
            pintarChips();
            cerrarSugerencias();
        }

        // El <select> sigue en el DOM (y sigue siendo lo que se envía: un
        // elemento oculto con display:none igual viaja en el formulario) solo
        // que ya no hace falta mostrarlo dos veces al lector de pantalla una
        // vez que el buscador con chips lo reemplaza visualmente.
        original.hidden = true;
        pintarChips();
    }

    document.querySelectorAll('[data-selector-multiple]').forEach(iniciar);
}());
