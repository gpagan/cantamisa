/**
 * /admin/listas/nueva y /editar: la lista de cantos no se muestra hasta que
 * se escribe algo en el buscador — solo resultados, no un catálogo entero
 * para scrollear. Lo ya elegido sigue viéndose como chips arriba del
 * buscador (y se puede quitar desde ahí) aunque la lista esté vacía. "Ver"
 * — tanto en una fila de la lista como en un chip ya elegido — clona la
 * plantilla oculta de ese canto (letra con acordes) dentro del panel fijo
 * de la derecha, en vez de abrir la página completa; el enlace real sigue
 * ahí como respaldo si no hay JavaScript.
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

    document.querySelectorAll('[data-panel-cantos]').forEach(function (raiz) {
        var entrada = raiz.querySelector('[data-buscar-cantos]');
        var filas = raiz.querySelectorAll('[data-fila-canto]');
        var sugerenciaBuscar = raiz.querySelector('[data-sugerencia-buscar-cantos]');
        var sinResultados = raiz.querySelector('[data-sin-resultados-cantos]');
        var panelVistaPrevia = raiz.querySelector('[data-panel-vista-previa]');
        var chips = raiz.querySelector('[data-chips-seleccionados]');
        var tituloChips = raiz.querySelector('[data-titulo-chips-seleccionados]');
        var contador = raiz.querySelector('[data-contador-elegidos]');

        function mostrarVistaPreviaDesdeFila(fila) {
            var plantilla = fila ? fila.querySelector('[data-plantilla-canto]') : null;

            if (!plantilla || !panelVistaPrevia) {
                return false;
            }

            panelVistaPrevia.innerHTML = '';
            panelVistaPrevia.appendChild(plantilla.content.cloneNode(true));

            // En pantallas chicas el panel va debajo de la lista, no al
            // lado — sin este scroll, "Ver" no parecería hacer nada.
            panelVistaPrevia.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

            return true;
        }

        function mostrarVistaPreviaPorId(id) {
            var casilla = document.getElementById('canto-' + id);

            return mostrarVistaPreviaDesdeFila(casilla ? casilla.closest('[data-fila-canto]') : null);
        }

        function actualizarVisibilidadChips() {
            var cantidad = chips ? chips.children.length : 0;
            var hayAlguno = cantidad > 0;
            if (chips) { chips.hidden = !hayAlguno; }
            if (tituloChips) { tituloChips.hidden = !hayAlguno; }
            if (contador) { contador.textContent = String(cantidad); }
        }

        function quitarChip(id) {
            var chip = chips ? chips.querySelector('[data-chip-canto="' + id + '"]') : null;
            if (chip) {
                chip.remove();
                actualizarVisibilidadChips();
            }
        }

        function agregarChip(id, titulo, slug, momento, avisoUsoAnterior) {
            if (!chips || chips.querySelector('[data-chip-canto="' + id + '"]')) {
                return;
            }

            var chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-marino-50 px-3 py-1 text-sm text-marino-700 dark:bg-white/10 dark:text-marfil';
            chip.setAttribute('data-chip-canto', id);

            if (momento) {
                var etiquetaMomento = document.createElement('span');
                etiquetaMomento.className = 'text-[10px] font-bold uppercase tracking-wide text-marino-500 dark:text-marfil/50';
                etiquetaMomento.textContent = momento + ' ·';
                chip.appendChild(etiquetaMomento);
            }

            var etiqueta = document.createTextNode(titulo + ' ');
            chip.appendChild(etiqueta);

            if (avisoUsoAnterior) {
                var aviso = document.createElement('span');
                aviso.className = 'text-oro-700 dark:text-oro-300';
                aviso.title = avisoUsoAnterior;
                aviso.textContent = '⚠ ';
                chip.appendChild(aviso);
            }

            if (slug) {
                var enlaceVer = document.createElement('a');
                enlaceVer.href = '/cantos/' + slug;
                enlaceVer.target = '_blank';
                enlaceVer.rel = 'noopener';
                enlaceVer.className = 'text-marino-600 hover:text-marino-800 dark:text-marfil/70 dark:hover:text-marfil';
                enlaceVer.setAttribute('aria-label', 'Ver ' + titulo);
                // Mismo ícono "enlace" que pinta icon() en PHP (resources/icons/enlace.svg) — no
                // hay forma de llamar ese helper desde JS, así que el SVG queda copiado acá.
                enlaceVer.innerHTML = '<svg class="size-3.5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a5 5 0 0 0 7.07 0l2.5-2.5a5 5 0 0 0-7.07-7.07L11 5.87"/><path d="M14 10a5 5 0 0 0-7.07 0l-2.5 2.5a5 5 0 0 0 7.07 7.07L13 18.13"/></svg>';
                // Mismo truco que el "Ver" de cada fila: si hay panel de
                // vista previa, se llena ahí en vez de navegar — el href
                // real queda como respaldo sin JavaScript.
                enlaceVer.addEventListener('click', function (evento) {
                    if (mostrarVistaPreviaPorId(id)) {
                        evento.preventDefault();
                    }
                });
                chip.appendChild(enlaceVer);
            }

            var boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'text-marino-600 hover:text-lit-rojo dark:text-marfil/70';
            boton.setAttribute('aria-label', 'Quitar ' + titulo);
            boton.textContent = '×';
            boton.addEventListener('click', function () {
                var casilla = document.getElementById('canto-' + id);
                if (casilla) { casilla.checked = false; }
                quitarChip(id);
            });
            chip.appendChild(boton);

            chips.appendChild(chip);
            actualizarVisibilidadChips();
        }

        function filtrar() {
            var clave = normalizar(entrada.value);

            if (clave === '') {
                filas.forEach(function (fila) { fila.hidden = true; });
                if (sugerenciaBuscar) { sugerenciaBuscar.hidden = false; }
                if (sinResultados) { sinResultados.hidden = true; }
                return;
            }

            var algunaVisible = false;

            filas.forEach(function (fila) {
                var coincide = normalizar(fila.getAttribute('data-buscar') || '').indexOf(clave) !== -1;
                fila.hidden = !coincide;
                algunaVisible = algunaVisible || coincide;
            });

            if (sugerenciaBuscar) { sugerenciaBuscar.hidden = true; }
            if (sinResultados) { sinResultados.hidden = algunaVisible; }
        }

        if (entrada) {
            filtrar();
            entrada.addEventListener('input', filtrar);
        }

        // Chips de momento litúrgico: para browsear sin tener que saber de
        // antemano el título — reutilizan el mismo filtro de texto (el
        // momento ya forma parte de data-buscar en cada fila).
        raiz.querySelectorAll('[data-filtro-momento]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                if (!entrada) {
                    return;
                }

                var momento = boton.getAttribute('data-filtro-momento') || '';
                entrada.value = entrada.value.trim().toLowerCase() === momento.toLowerCase() ? '' : momento;
                filtrar();
                entrada.focus();
            });
        });

        // El botón × de los chips ya renderizados por el servidor (los que
        // la misa ya tenía al abrir el formulario) usa la misma función de
        // quitar que los que se agregan solos al marcar un canto nuevo.
        raiz.querySelectorAll('[data-quitar-canto]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                var id = boton.getAttribute('data-quitar-canto');
                var casilla = document.getElementById('canto-' + id);
                if (casilla) { casilla.checked = false; }
                quitarChip(id);
            });
        });

        // Cualquier checkbox que se marque o desmarque —venga de una
        // búsqueda o no— mantiene sincronizado el resumen de "Cantos
        // elegidos" de arriba, así no se pierde de vista lo ya elegido
        // apenas se borra el texto buscado.
        raiz.querySelectorAll('[data-checkbox-canto]').forEach(function (casilla) {
            casilla.addEventListener('change', function () {
                var fila = casilla.closest('[data-fila-canto]');
                var id = casilla.value;

                if (casilla.checked) {
                    agregarChip(
                        id,
                        fila ? fila.getAttribute('data-titulo') : '',
                        fila ? fila.getAttribute('data-slug') : '',
                        fila ? fila.getAttribute('data-momento-nombre') : '',
                        fila ? fila.getAttribute('data-usado-antes') : ''
                    );
                } else {
                    quitarChip(id);
                }
            });
        });

        if (!panelVistaPrevia) {
            return;
        }

        raiz.querySelectorAll('[data-ver-canto]').forEach(function (enlace) {
            enlace.addEventListener('click', function (evento) {
                if (mostrarVistaPreviaDesdeFila(enlace.closest('[data-fila-canto]'))) {
                    evento.preventDefault();
                }
            });
        });

        // El "ver" de los chips ya elegidos al abrir el formulario (los que
        // todavía no pasaron por agregarChip(), que ya engancha el suyo).
        raiz.querySelectorAll('[data-ver-canto-id]').forEach(function (enlace) {
            enlace.addEventListener('click', function (evento) {
                if (mostrarVistaPreviaPorId(enlace.getAttribute('data-ver-canto-id'))) {
                    evento.preventDefault();
                }
            });
        });
    });
}());
