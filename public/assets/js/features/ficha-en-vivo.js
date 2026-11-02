/**
 * Ficha en vivo del formulario de cantos (/admin/cantos/nuevo y /editar).
 *
 * El panel de la derecha muestra cómo va quedando la ficha pública del canto
 * (el hero marino de pages/cantos/show.php + la letra renderizada como en el
 * visor) y se repinta mientras el administrador escribe, sin guardar nada:
 * título, tono, estado, autores, chips de clasificación litúrgica y la letra.
 *
 * Mejora progresiva: sin este archivo el panel muestra los valores que pintó
 * el servidor al abrir la página, que son correctos — simplemente no siguen al
 * formulario mientras se escribe.
 *
 * El render de la letra replica a ChordProSimple::aHtml (servidor): ignora las
 * {directivas} de línea completa y coloca cada [acorde] en su propia fila,
 * alineado sobre la sílaba donde cae. Nunca innerHTML con texto del usuario
 * (§12.3): solo textContent y nodos.
 */
(function () {
    'use strict';

    var raiz = document.querySelector('[data-ficha-viva]');
    var formulario = document.querySelector('[data-modulo="canto-editor"]');

    if (!raiz || !formulario) {
        return;
    }

    // Las mismas cadenas literales que el servidor pinta en formulario.php
    // ($coloresEstadoViva y los chips del hero): el fondo marino-900 es fijo,
    // así que aquí mandan las variantes claras. Al estar también en el PHP,
    // el build de Tailwind ya las tiene compiladas.
    var CLASES_BASE_ESTADO = 'rounded-full px-3 py-1 text-xs font-semibold';
    var CLASES_ESTADO = {
        borrador: 'bg-white/10 text-marfil/70',
        en_revision: 'bg-oro-500/20 text-oro-300',
        publicado: 'bg-lit-verde/25 text-[#8FD08F]',
        archivado: 'bg-lit-rojo/25 text-[#F09A94]'
    };
    var CLASES_CHIP_MOMENTO = 'inline-flex items-center rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300';
    var CLASES_CHIP_TIEMPO = 'inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90';
    var CLASES_CHIP_TAG = 'inline-flex items-center rounded-full border border-oro-400/30 px-3 py-1 text-xs font-medium text-oro-300';
    var CLASES_LETRA = 'whitespace-pre-wrap font-acorde text-[15px] leading-7 text-carbon dark:text-marfil';
    var CLASES_LETRA_VACIA = 'text-sm text-piedra-500 dark:text-marfil/50';

    var tituloViva = raiz.querySelector('[data-viva-titulo]');
    var tonoViva = raiz.querySelector('[data-viva-tono]');
    var estadoViva = raiz.querySelector('[data-viva-estado]');
    var autoresViva = raiz.querySelector('[data-viva-autores]');
    var chipsViva = raiz.querySelector('[data-viva-chips]');
    var letraViva = raiz.querySelector('[data-viva-letra]');

    /* ---------------------------- título ---------------------------- */

    var campoTitulo = formulario.querySelector('#titulo');

    function pintarTitulo() {
        if (!campoTitulo || !tituloViva) {
            return;
        }

        var valor = campoTitulo.value.trim();

        tituloViva.textContent = valor !== '' ? valor : 'Título del canto';
        tituloViva.classList.toggle('text-marfil/40', valor === '');
        tituloViva.classList.toggle('text-white', valor !== '');
    }

    if (campoTitulo) {
        campoTitulo.addEventListener('input', pintarTitulo);
    }

    /* ----------------------------- tono ----------------------------- */

    var campoTono = formulario.querySelector('#tono');

    function pintarTono() {
        if (!campoTono || !tonoViva) {
            return;
        }

        var valor = campoTono.value;

        tonoViva.textContent = valor !== '' ? 'Tono ' + valor : '';

        if (valor === '') {
            tonoViva.setAttribute('hidden', '');
        } else {
            tonoViva.removeAttribute('hidden');
        }
    }

    if (campoTono) {
        campoTono.addEventListener('change', pintarTono);
    }

    /* ---------------------------- estado ---------------------------- */

    var campoEstado = formulario.querySelector('#estado');

    function pintarEstado() {
        if (!campoEstado || !estadoViva) {
            return;
        }

        var opcion = campoEstado.options[campoEstado.selectedIndex];

        estadoViva.textContent = opcion ? opcion.textContent.trim() : '';
        estadoViva.className = CLASES_BASE_ESTADO + ' ' + (CLASES_ESTADO[campoEstado.value] || CLASES_ESTADO.borrador);
    }

    if (campoEstado) {
        campoEstado.addEventListener('change', pintarEstado);
    }

    /* --------------------------- autores ---------------------------- */

    var listaCreditos = formulario.querySelector('[data-creditos-lista]');

    function pintarAutores() {
        if (!autoresViva) {
            return;
        }

        var partes = [];

        if (listaCreditos) {
            Array.prototype.forEach.call(listaCreditos.querySelectorAll('[data-credito-fila]'), function (fila) {
                var autor = fila.querySelector('select[name$="[autor_id]"]');
                var rol = fila.querySelector('select[name$="[rol]"]');

                if (!autor || autor.value === '' || !autor.options[autor.selectedIndex]) {
                    return;
                }

                var texto = autor.options[autor.selectedIndex].textContent.trim();

                if (rol && rol.options[rol.selectedIndex]) {
                    texto += ' · ' + rol.options[rol.selectedIndex].textContent.trim().toLowerCase();
                }

                partes.push(texto);
            });
        }

        autoresViva.textContent = '';

        var etiqueta = document.createElement('span');
        etiqueta.className = 'text-marfil/55';
        etiqueta.textContent = 'Por ';
        autoresViva.appendChild(etiqueta);
        autoresViva.appendChild(document.createTextNode(partes.length > 0 ? partes.join(', ') : 'Autor anónimo'));
    }

    if (listaCreditos) {
        listaCreditos.addEventListener('change', pintarAutores);

        // canto-editor.js añade y quita filas con click; sus manejadores se
        // registran primero (el script va antes), así que cuando estos corren
        // el DOM ya cambió y basta con repintar.
        listaCreditos.addEventListener('click', function (evento) {
            if (evento.target.closest('[data-quitar-credito]')) {
                pintarAutores();
            }
        });

        var botonAnadirCredito = formulario.querySelector('[data-anadir-credito]');

        if (botonAnadirCredito) {
            botonAnadirCredito.addEventListener('click', pintarAutores);
        }
    }

    /* --------------- chips de momento, tiempo y tags ---------------- */

    var selectMomentos = formulario.querySelector('#momentos-select');
    var selectTiempos = formulario.querySelector('#tiempos-select');
    var selectTags = formulario.querySelector('#tags-select');

    function chip(clases, texto) {
        var nodo = document.createElement('span');
        nodo.className = clases;
        nodo.textContent = texto;

        return nodo;
    }

    function nombresSeleccionados(select) {
        if (!select) {
            return [];
        }

        return Array.prototype.filter
            .call(select.options, function (opcion) { return opcion.selected; })
            .map(function (opcion) { return opcion.textContent.trim(); })
            .filter(function (texto) { return texto !== ''; });
    }

    function pintarChips() {
        if (!chipsViva) {
            return;
        }

        chipsViva.textContent = '';

        nombresSeleccionados(selectMomentos).forEach(function (nombre) {
            chipsViva.appendChild(chip(CLASES_CHIP_MOMENTO, nombre));
        });
        nombresSeleccionados(selectTiempos).forEach(function (nombre) {
            chipsViva.appendChild(chip(CLASES_CHIP_TIEMPO, nombre));
        });
        nombresSeleccionados(selectTags).forEach(function (nombre) {
            chipsViva.appendChild(chip(CLASES_CHIP_TAG, '#' + nombre));
        });

        if (chipsViva.children.length === 0) {
            chipsViva.setAttribute('hidden', '');
        } else {
            chipsViva.removeAttribute('hidden');
        }
    }

    [selectMomentos, selectTiempos, selectTags].forEach(function (select) {
        if (select) {
            // Con JavaScript, quien cambia la selección es selector-multiple.js
            // (que despacha 'change' tras repintar sus chips); sin JavaScript
            // el select nativo despacha el suyo y esta vista no existe.
            select.addEventListener('change', pintarChips);
        }
    });

    /* -------------------------- letra en vivo ------------------------ */

    var campoLetra = formulario.querySelector('[data-campo-letra="original"]');

    function pintarLetra() {
        if (!campoLetra || !letraViva) {
            return;
        }

        var contenido = campoLetra.value;

        letraViva.textContent = '';

        if (contenido.trim() === '') {
            var aviso = document.createElement('p');
            aviso.className = CLASES_LETRA_VACIA;
            aviso.textContent = 'La letra aparecerá aquí mientras escribes.';
            letraViva.appendChild(aviso);

            return;
        }

        var cuerpo = document.createElement('div');
        cuerpo.className = CLASES_LETRA;

        contenido.split('\n').forEach(function (linea) {
            linea = linea.replace(/\s+$/, '');

            if (linea === '') {
                cuerpo.appendChild(document.createTextNode('\n'));

                return;
            }

            if (/^\{[^}]*\}$/.test(linea.trim())) {
                return;
            }

            var partes = linea.split(/(\[[^\]]+\])/);
            var letraPlana = '';
            var acordes = [];

            partes.forEach(function (parte) {
                if (parte === '') {
                    return;
                }

                var coincidencia = /^\[([^\]]+)\]$/.exec(parte);

                if (coincidencia) {
                    acordes.push({ columna: letraPlana.length, texto: coincidencia[1] });

                    return;
                }

                letraPlana += parte;
            });

            if (acordes.length === 0) {
                cuerpo.appendChild(document.createTextNode(letraPlana + '\n'));

                return;
            }

            var cursor = 0;

            acordes.forEach(function (acorde) {
                cuerpo.appendChild(document.createTextNode(' '.repeat(Math.max(1, acorde.columna - cursor))));

                var span = document.createElement('span');
                span.className = 'acorde';
                span.textContent = acorde.texto;
                cuerpo.appendChild(span);

                cursor = Math.max(acorde.columna, cursor) + acorde.texto.length;
            });

            if (letraPlana.trim() === '') {
                cuerpo.appendChild(document.createTextNode('\n'));

                return;
            }

            cuerpo.appendChild(document.createTextNode('\n' + letraPlana + '\n'));
        });

        // El servidor hace trim() del resultado: aquí también se quitan los
        // saltos que sobran al final para que ambas vistas calcen.
        var ultimo = cuerpo.lastChild;

        while (ultimo !== null && ultimo.nodeType === 3 && /\n+$/.test(ultimo.textContent)) {
            var recortado = ultimo.textContent.replace(/\n+$/, '');

            if (recortado === '') {
                var anterior = ultimo.previousSibling;
                cuerpo.removeChild(ultimo);
                ultimo = anterior;
            } else {
                ultimo.textContent = recortado;
                break;
            }
        }

        letraViva.appendChild(cuerpo);
    }

    if (campoLetra) {
        var temporizador = null;

        campoLetra.addEventListener('input', function () {
            window.clearTimeout(temporizador);
            temporizador = window.setTimeout(pintarLetra, 200);
        });
    }

    /* ------------------------- pintado inicial ----------------------- */

    // El servidor ya pintó la ficha con los valores guardados; esto solo
    // asegura que el panel calce con el formulario cuando algo se repobló
    // (p. ej. tras un guardado que falló la validación).
    pintarTitulo();
    pintarTono();
    pintarEstado();
    pintarAutores();
    pintarChips();
    pintarLetra();
}());
