/**
 * Selector de país con bandera: convierte el <select> nativo de los
 * formularios (autor, perfil, registro) en un desplegable donde cada opción
 * muestra su bandera.
 *
 * Un <select> no puede contener imágenes, así que el JS arma la lista a partir
 * de sus propias <option>: la bandera llega en data-bandera y siempre se
 * sirve desde este servidor (SVG local o /media/{ulid}).
 *
 * El <select> sigue siendo el control real — queda invisible pero envía el
 * valor al formulario y dispara su `change`. Si el JS no carga se ve el
 * <select> nativo y todo sigue funcionando, solo que sin banderas.
 *
 * Las clases de lo que se crea aquí están en app.css (@layer components):
 * el escáner de Tailwind no lee los .js y no hay que reconstruir el CSS
 * cada vez que se toca este archivo.
 */
(function () {
    'use strict';

    var COMBINA = /[\u0300-\u036f]/g;

    function sinTildes(texto) {
        return texto.normalize('NFD').replace(COMBINA, '').toLowerCase();
    }

    /** Bandera del botón: <img> si hay imagen y, si falla, las letras del ISO. */
    function pintarBandera(contenedor, url, iso, nombre) {
        while (contenedor.firstChild) {
            contenedor.removeChild(contenedor.firstChild);
        }

        if (url) {
            var imagen = document.createElement('img');
            imagen.src = url;
            imagen.alt = '';
            imagen.decoding = 'async';
            imagen.addEventListener('error', function alFallar() {
                imagen.remove();
                if (iso) {
                    agregarInsignia(contenedor, iso, nombre);
                }
            }, { once: true });
            contenedor.appendChild(imagen);

            return;
        }

        if (iso) {
            agregarInsignia(contenedor, iso, nombre);
        }
    }

    function agregarInsignia(contenedor, iso, nombre) {
        var insignia = document.createElement('span');

        insignia.className = 'selector-bandera selector-bandera--letras';
        insignia.setAttribute('role', 'img');
        insignia.setAttribute('aria-label', 'Bandera de ' + nombre);
        insignia.textContent = iso;
        contenedor.appendChild(insignia);
    }

    function iniciar(raiz) {
        var select = raiz.querySelector('[data-selector-nativo]');
        var boton = raiz.querySelector('[data-selector-boton]');
        var panel = raiz.querySelector('[data-selector-panel]');
        var lista = raiz.querySelector('[data-selector-lista]');
        var buscar = raiz.querySelector('[data-selector-buscar]');
        var sinResultados = raiz.querySelector('[data-selector-vacio]');
        var textoBoton = boton && boton.querySelector('[data-selector-texto]');
        var huecoBandera = boton && boton.querySelector('[data-selector-bandera]');
        var flecha = boton && boton.querySelector('svg');

        if (!select || !boton || !panel || !lista || !textoBoton || !huecoBandera) {
            return;
        }

        // Con `required` o `multiple` el navegador necesita del <select>
        // nativo para validar y para el modo de selección múltiple: en ese
        // caso se deja tal cual, sin banderas.
        if (select.required || select.multiple) {
            return;
        }

        var opciones = Array.prototype.slice.call(select.options);
        var items = [];
        var activo = -1;
        var abierto = false;

        function opcionElegida() {
            var i;

            for (i = 0; i < opciones.length; i++) {
                if (opciones[i].selected) {
                    return i;
                }
            }

            return 0;
        }

        function crearItem(opcion, indice) {
            var url = opcion.getAttribute('data-bandera') || '';
            var iso = opcion.getAttribute('data-iso2') || '';
            var item = document.createElement('li');
            var texto = document.createElement('span');

            item.id = select.id + '-opcion-' + indice;
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', opcion.selected ? 'true' : 'false');
            item.className = 'selector-opcion';
            item.dataset.valor = opcion.value;
            item.dataset.buscar = sinTildes(opcion.textContent + ' ' + iso);

            if (url) {
                var imagen = document.createElement('img');
                imagen.src = url;
                imagen.alt = '';
                imagen.loading = 'lazy';
                imagen.decoding = 'async';
                imagen.className = 'selector-bandera';
                imagen.addEventListener('error', function alFallar() {
                    imagen.remove();

                    if (iso) {
                        agregarInsignia(item, iso, opcion.textContent);
                    }
                }, { once: true });
                item.appendChild(imagen);
            } else if (iso) {
                agregarInsignia(item, iso, opcion.textContent);
            }

            texto.className = 'selector-texto';
            texto.textContent = opcion.textContent;
            item.appendChild(texto);

            item.addEventListener('click', function () {
                elegir(indice);
                cerrar();
                boton.focus();
            });

            item.addEventListener('mousemove', function () {
                marcar(indice, false);
            });

            return item;
        }

        function pintarBoton() {
            var indice = opcionElegida();
            var opcion = opciones[indice];

            textoBoton.textContent = opcion ? opcion.textContent : '';
            pintarBandera(
                huecoBandera,
                opcion ? opcion.getAttribute('data-bandera') || '' : '',
                opcion ? opcion.getAttribute('data-iso2') || '' : '',
                opcion ? opcion.textContent : ''
            );
        }

        function visibles() {
            return items.filter(function (item) {
                return !item.hidden;
            });
        }

        function marcar(indice, desplazar) {
            if (activo >= 0 && items[activo]) {
                items[activo].classList.remove('es-activo');
            }

            activo = indice;

            var item = items[indice];

            if (!item) {
                lista.removeAttribute('aria-activedescendant');

                return;
            }

            item.classList.add('es-activo');
            lista.setAttribute('aria-activedescendant', item.id);

            if (desplazar && item.scrollIntoView) {
                item.scrollIntoView({ block: 'nearest' });
            }
        }

        function mover(paso) {
            var mostradas = visibles();

            if (mostradas.length === 0) {
                return;
            }

            var posicion = mostradas.indexOf(items[activo]);
            var siguiente = posicion === -1
                ? (paso > 0 ? 0 : mostradas.length - 1)
                : Math.min(Math.max(posicion + paso, 0), mostradas.length - 1);

            marcar(items.indexOf(mostradas[siguiente]), true);
        }

        function irAlPrimero() {
            var mostradas = visibles();

            if (mostradas.length > 0) {
                marcar(items.indexOf(mostradas[0]), true);
            }
        }

        function irAlUltimo() {
            var mostradas = visibles();

            if (mostradas.length > 0) {
                marcar(items.indexOf(mostradas[mostradas.length - 1]), true);
            }
        }

        function filtrar() {
            var consulta = sinTildes(buscar ? buscar.value.trim() : '');
            var encontrados = 0;

            items.forEach(function (item) {
                var coincide = consulta === '' || item.dataset.buscar.indexOf(consulta) !== -1;

                item.hidden = !coincide;

                if (coincide) {
                    encontrados++;
                }
            });

            activo = -1;
            lista.removeAttribute('aria-activedescendant');

            if (sinResultados) {
                sinResultados.hidden = encontrados > 0;
            }

            lista.hidden = encontrados === 0;
        }

        function elegir(indice) {
            var opcion = opciones[indice];

            if (!opcion) {
                return;
            }

            select.value = opcion.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));

            items.forEach(function (item, i) {
                if (i === indice) {
                    item.classList.add('es-activo');
                    item.setAttribute('aria-selected', 'true');
                } else {
                    item.classList.remove('es-activo');
                    item.setAttribute('aria-selected', 'false');
                }
            });

            pintarBoton();
        }

        function confirmar() {
            if (activo < 0) {
                return;
            }

            elegir(activo);
            cerrar();
            boton.focus();
        }

        function abrir() {
            if (abierto) {
                return;
            }

            abierto = true;
            panel.hidden = false;
            boton.setAttribute('aria-expanded', 'true');

            if (flecha) {
                flecha.classList.remove('rotate-90');
            }

            if (buscar) {
                buscar.value = '';
            }

            filtrar();

            var elegida = opcionElegida();

            // Si el filtro deja fuera al país elegido se espera al primer
            // resaltado en vez de apuntar a una opción oculta.
            marcar(items[elegida] && !items[elegida].hidden ? elegida : -1, true);

            if (buscar) {
                buscar.focus({ preventScroll: true });
            } else {
                lista.focus({ preventScroll: true });
            }
        }

        function cerrar() {
            if (!abierto) {
                return;
            }

            abierto = false;
            panel.hidden = true;
            boton.setAttribute('aria-expanded', 'false');

            if (flecha) {
                flecha.classList.add('rotate-90');
            }
        }

        boton.addEventListener('click', function () {
            if (abierto) {
                cerrar();
            } else {
                abrir();
            }
        });

        if (buscar) {
            buscar.addEventListener('input', filtrar);

            buscar.addEventListener('keydown', function (evento) {
                switch (evento.key) {
                    case 'ArrowDown':
                        evento.preventDefault();
                        mover(1);
                        break;
                    case 'ArrowUp':
                        evento.preventDefault();
                        mover(-1);
                        break;
                    case 'Home':
                        evento.preventDefault();
                        irAlPrimero();
                        break;
                    case 'End':
                        evento.preventDefault();
                        irAlUltimo();
                        break;
                    case 'Enter':
                        evento.preventDefault();
                        confirmar();
                        break;
                    case 'Escape':
                        evento.preventDefault();
                        cerrar();
                        boton.focus();
                        break;
                    default:
                        break;
                }
            });
        }

        lista.addEventListener('keydown', function (evento) {
            switch (evento.key) {
                case 'ArrowDown':
                    evento.preventDefault();
                    mover(1);
                    break;
                case 'ArrowUp':
                    evento.preventDefault();
                    mover(-1);
                    break;
                case 'Home':
                    evento.preventDefault();
                    irAlPrimero();
                    break;
                case 'End':
                    evento.preventDefault();
                    irAlUltimo();
                    break;
                case 'Enter':
                case ' ':
                    evento.preventDefault();
                    confirmar();
                    break;
                case 'Escape':
                case 'Tab':
                    cerrar();
                    break;
                default:
                    break;
            }
        });

        document.addEventListener('click', function (evento) {
            if (abierto && !raiz.contains(evento.target)) {
                cerrar();
            }
        });

        select.addEventListener('change', pintarBoton);

        opciones.forEach(function (opcion, indice) {
            items[indice] = crearItem(opcion, indice);
            lista.appendChild(items[indice]);
        });

        // El <select> queda como control real — sigue enviando el valor al
        // formulario — pero invisible, porque el botón muestra lo elegido.
        select.hidden = true;
        select.tabIndex = -1;
        boton.hidden = false;

        var etiqueta = document.querySelector('label[for="' + select.id + '"]');

        if (etiqueta) {
            boton.id = select.id + '-boton';
            etiqueta.htmlFor = boton.id;
        }

        pintarBoton();
    }

    function iniciarTodos() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-selector-pais]'), iniciar);
    }

    // El script se carga al final del formulario: si el documento ya está
    // cargado se mejora al instante; si no, al terminar de analizarlo.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarTodos);
    } else {
        iniciarTodos();
    }
})();
