/**
 * Editor de cantos (/admin/cantos/nuevo y /admin/cantos/{id}/editar).
 *
 * Tres cosas, todas con mejora progresiva: el formulario se guarda igual sin
 * este archivo, solo se pierde la ayuda en vivo.
 *
 *  1. Detecta los acordes de la letra mientras se escribe. La misma gramática
 *     que usa el servidor en ChordProSimple::acordesUnicos: un acorde es lo
 *     que va entre corchetes. Cada acorde nuevo que aparece en la letra se
 *     añade a la lista de abajo con su diagrama ya elegido si el catálogo lo
 *     conoce, porque es justo lo que se quiere mostrar en el visor.
 *  2. Añade y quita filas de coautor, renumerando los índices para que los
 *     campos creditos[i][autor_id] sigan siendo válidos.
 *  3. Botón de eliminar con la misma confirmación del resto del panel.
 */
(function () {
    'use strict';

    var formulario = document.querySelector('[data-modulo="canto-editor"]');

    if (!formulario) {
        return;
    }

    var camposLetra = Array.prototype.slice.call(formulario.querySelectorAll('[data-campo-letra]'));
    var catalogo = leerCatalogo(formulario);

    // Una lista y un aviso de "vacío" por versión (original/cover) — cada
    // textarea sincroniza la suya, aunque el nombre no se repita entre las
    // dos (eso ya lo decide el servidor al armar acordesFormulario/Cover).
    var listasAcordes = {};
    var avisosSinAcordes = {};

    Array.prototype.forEach.call(formulario.querySelectorAll('[data-acordes-lista]'), function (ul) {
        listasAcordes[ul.getAttribute('data-acordes-lista')] = ul;
    });
    Array.prototype.forEach.call(formulario.querySelectorAll('[data-acordes-vacio]'), function (aviso) {
        avisosSinAcordes[aviso.getAttribute('data-acordes-vacio')] = aviso;
    });

    /* ------------------------------------------------------------------ */
    /* 1. Acordes                                                           */
    /* ------------------------------------------------------------------ */

    function leerCatalogo(raiz) {
        try {
            var crudo = raiz.getAttribute('data-catalogo-acordes');
            return crudo ? JSON.parse(crudo) : [];
        } catch (error) {
            return [];
        }
    }

    function acordesDeLaLetra(texto) {
        var encontrados = [];
        var patron = /\[([^\]\n]+)\]/g;
        var coincidencia;

        while ((coincidencia = patron.exec(texto)) !== null) {
            var nombre = coincidencia[1].trim();

            if (nombre !== '' && encontrados.indexOf(nombre) === -1) {
                encontrados.push(nombre);
            }
        }

        return encontrados;
    }

    /** Los nombres ya listados, en cualquiera de las dos secciones. */
    function nombresYaListados() {
        var nombres = [];

        Object.keys(listasAcordes).forEach(function (clave) {
            Array.prototype.forEach.call(
                listasAcordes[clave].querySelectorAll('[data-acorde-nombre]'),
                function (fila) { nombres.push(fila.getAttribute('data-acorde-nombre')); }
            );
        });

        return nombres;
    }

    function crearSelector(nombre) {
        var selector = document.createElement('select');
        var elegido = buscarEnCatalogo(nombre);

        var sinDiagrama = document.createElement('option');
        sinDiagrama.value = '';
        sinDiagrama.textContent = '— no mostrar —';
        selector.appendChild(sinDiagrama);

        if (elegido) {
            var opcionCatalogo = document.createElement('option');
            opcionCatalogo.value = String(elegido.id);
            opcionCatalogo.textContent = elegido.nombre;
            selector.appendChild(opcionCatalogo);
            selector.value = String(elegido.id);
        }

        return { selector: selector, elegido: elegido };
    }

    function buscarEnCatalogo(nombre) {
        var buscado = nombre.toLowerCase();
        var indice;

        for (indice = 0; indice < catalogo.length; indice++) {
            if (catalogo[indice].nombre.toLowerCase() === buscado) {
                return catalogo[indice];
            }
        }

        return null;
    }

    function crearFila(nombre) {
        var construccion = crearSelector(nombre);

        var fila = document.createElement('li');
        fila.setAttribute('data-acorde-fila', '');
        fila.setAttribute('data-acorde-nombre', nombre);
        // Las mismas clases que la fila que dibuja el servidor en el
        // formulario (pages/admin/cantos/formulario.php): las dos tienen que
        // verse iguales, la escrita a mano y la detectada al guardar.
        fila.className = 'flex flex-wrap items-center gap-3 rounded-xl border border-piedra-200 bg-piedra-50/60 px-3 py-2.5 dark:border-white/10 dark:bg-white/5';

        var oculto = document.createElement('input');
        oculto.type = 'hidden';
        oculto.name = 'acordes[]';
        oculto.value = nombre;

        var etiqueta = document.createElement('span');
        etiqueta.className = 'font-acorde text-base font-bold text-oro-700 dark:text-oro-300';
        etiqueta.textContent = nombre;

        var diagrama = document.createElement('div');
        diagrama.setAttribute('data-acorde-diagrama', '');
        diagrama.className = 'shrink-0 text-xs text-piedra-500 dark:text-marfil/50';

        // El diagrama se dibuja en el servidor, así que una fila añadida desde
        // el navegador solo puede avisar de que ese acorde todavía no tiene
        // digitación guardada; el botón "Refrescar acordes" guarda y recarga
        // para que el servidor los dibuje de verdad.
        diagrama.textContent = construccion.elegido ? 'guarda para ver el diagrama' : 'sin diagrama';

        construccion.selector.setAttribute('data-acorde-selector', '');
        construccion.selector.name = 'acorde_id[' + nombre + ']';
        construccion.selector.className = 'ml-auto w-full min-w-32 rounded-lg border border-piedra-200 bg-white px-2 py-1.5 text-xs text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil';

        fila.appendChild(oculto);
        fila.appendChild(etiqueta);
        fila.appendChild(diagrama);
        fila.appendChild(construccion.selector);

        return { fila: fila, selector: construccion.selector, diagrama: diagrama, elegido: construccion.elegido };
    }

    function sincronizarAcordes() {
        if (!camposLetra.length) {
            return;
        }

        var existentes = nombresYaListados();

        // Cada campo (original/cover) sincroniza su propia sección — un
        // acorde que ya está en CUALQUIERA de las dos no se vuelve a añadir
        // (así el servidor y el navegador coinciden en no repetirlo).
        camposLetra.forEach(function (campo) {
            var clave = campo.getAttribute('data-campo-letra');
            var lista = listasAcordes[clave];

            if (!lista) {
                return;
            }

            acordesDeLaLetra(campo.value).forEach(function (nombre) {
                if (existentes.indexOf(nombre) !== -1) {
                    return;
                }

                var nueva = crearFila(nombre);
                lista.appendChild(nueva.fila);
                existentes.push(nombre);
            });
        });

        Object.keys(avisosSinAcordes).forEach(function (clave) {
            var lista = listasAcordes[clave];
            var vacia = !lista || lista.querySelectorAll('[data-acorde-fila]').length === 0;

            avisosSinAcordes[clave].classList.toggle('hidden', !vacia);
        });
    }

    var temporizador = null;

    camposLetra.forEach(function (campoLetra) {
        campoLetra.addEventListener('input', function () {
            window.clearTimeout(temporizador);
            temporizador = window.setTimeout(sincronizarAcordes, 200);
        });

        // Un <textarea> normal manda el foco al siguiente campo al presionar
        // Tab. Aquí se escribe ChordPro con columnas de acordes, así que Tab
        // tiene que insertar una tabulación como en cualquier editor de código.
        campoLetra.addEventListener('keydown', function (evento) {
            if (evento.key !== 'Tab' || evento.shiftKey) {
                return;
            }

            evento.preventDefault();

            var inicio = campoLetra.selectionStart;
            var fin = campoLetra.selectionEnd;

            campoLetra.value = campoLetra.value.slice(0, inicio) + '\t' + campoLetra.value.slice(fin);
            campoLetra.selectionStart = campoLetra.selectionEnd = inicio + 1;
        });
    });

    /* ------------------------------------------------------------------ */
    /* 2. Coautores                                                         */
    /* ------------------------------------------------------------------ */

    var listaCreditos = formulario.querySelector('[data-creditos-lista]');
    var botonAnadir = formulario.querySelector('[data-anadir-credito]');

    function renumerarCreditos() {
        if (!listaCreditos) {
            return;
        }

        Array.prototype.forEach.call(listaCreditos.querySelectorAll('[data-credito-fila]'), function (fila, indice) {
            var autor = fila.querySelector('select[name$="[autor_id]"]');
            var rol = fila.querySelector('select[name$="[rol]"]');

            if (autor) {
                autor.name = 'creditos[' + indice + '][autor_id]';
                autor.id = 'credito_' + indice;
            }

            if (rol) {
                rol.name = 'creditos[' + indice + '][rol]';
                rol.id = 'rol_' + indice;
            }

            var etiqueta = fila.querySelector('label[for^="credito_"]');
            if (etiqueta) {
                etiqueta.setAttribute('for', 'credito_' + indice);
                etiqueta.textContent = indice === 0 ? 'Autor (obligatorio)' : 'Autor';
            }
        });
    }

    if (listaCreditos && botonAnadir) {
        botonAnadir.addEventListener('click', function () {
            var ultima = listaCreditos.querySelector('[data-credito-fila]:last-child');

            if (!ultima) {
                return;
            }

            var clon = ultima.cloneNode(true);
            var selectAutor = clon.querySelector('select[name$="[autor_id]"]');

            if (selectAutor) {
                selectAutor.value = '';
            }

            listaCreditos.appendChild(clon);
            renumerarCreditos();
            selectAutor.focus();
        });

        listaCreditos.addEventListener('click', function (evento) {
            var boton = evento.target.closest('[data-quitar-credito]');

            if (!boton) {
                return;
            }

            var filas = listaCreditos.querySelectorAll('[data-credito-fila]');

            if (filas.length <= 1) {
                return;
            }

            boton.closest('[data-credito-fila]').remove();
            renumerarCreditos();
        });
    }

    /* ------------------------------------------------------------------ */
    /* 3. Añadir acorde a mano y eliminar                                    */
    /* ------------------------------------------------------------------ */

    var entradaAcorde = formulario.querySelector('[data-anadir-acorde-input]');
    var botonAcorde = formulario.querySelector('[data-anadir-acorde]');
    var listaAcordesOriginal = listasAcordes.original;

    if (entradaAcorde && botonAcorde && listaAcordesOriginal) {
        var agregar = function () {
            var nombre = entradaAcorde.value.trim();

            if (nombre === '' || nombresYaListados().indexOf(nombre) !== -1) {
                entradaAcorde.value = '';
                return;
            }

            var nueva = crearFila(nombre);
            listaAcordesOriginal.appendChild(nueva.fila);
            entradaAcorde.value = '';
            sincronizarAcordes();
        };

        botonAcorde.addEventListener('click', agregar);
        entradaAcorde.addEventListener('keydown', function (evento) {
            if (evento.key === 'Enter') {
                evento.preventDefault();
                agregar();
            }
        });
    }

    var botonEliminar = formulario.querySelector('[data-eliminar-canto]');

    if (botonEliminar) {
        botonEliminar.addEventListener('click', function () {
            if (!window.confirm('¿Eliminar este canto?')) {
                return;
            }

            var destino = document.querySelector('[data-formulario-eliminar]');

            if (destino) {
                destino.submit();
            }
        });
    }
}());
