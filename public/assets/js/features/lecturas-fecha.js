/**
 * /admin/listas/nueva y /editar: al elegir la fecha de la misa, trae las
 * lecturas de ese día (GET /admin/listas/lecturas/{fecha}, JSON) y las
 * muestra con un botón "Ver" por lectura. Reutiliza el modal de
 * modal-lectura.js: cada lectura se pinta con su propio
 * data-contenedor-lectura + <template data-plantilla-lectura>, igual que ya
 * hace el landing con las de "hoy" — solo que esas vienen armadas por el
 * servidor y estas por JavaScript, porque la fecha la elige el usuario
 * después de que la página ya cargó.
 */
(function () {
    'use strict';

    var ETIQUETAS = {
        primera: 'Primera lectura',
        salmo: 'Salmo responsorial',
        segunda: 'Segunda lectura',
        aclamacion: 'Aclamación antes del Evangelio',
        evangelio: 'Evangelio',
    };

    var campoFecha = document.getElementById('fecha_celebracion');
    var contenedor = document.querySelector('[data-lista-lecturas]');

    if (!campoFecha || !contenedor) {
        return;
    }

    function etiquetaDe(tipo) {
        return ETIQUETAS[tipo] || tipo;
    }

    function mensaje(texto) {
        contenedor.removeAttribute('aria-busy');
        contenedor.textContent = '';
        var p = document.createElement('p');
        p.className = 'text-sm text-piedra-500 dark:text-marfil/50';
        p.textContent = texto;
        contenedor.appendChild(p);
    }

    // Skeleton: mismo layout que filaDeLectura() (etiqueta + cita a la
    // izquierda, botón "Ver" a la derecha) para que no haya salto de
    // tamaño cuando llegan las lecturas reales.
    function filaEsqueleto(anchoCita) {
        var li = document.createElement('li');
        li.className = 'flex items-center justify-between gap-3 py-2';

        var textos = document.createElement('div');
        textos.className = 'space-y-1.5';
        var etiqueta = document.createElement('div');
        etiqueta.className = 'skeleton h-3 w-28 rounded';
        var cita = document.createElement('div');
        cita.className = 'skeleton h-3.5 rounded';
        cita.style.width = anchoCita;
        textos.appendChild(etiqueta);
        textos.appendChild(cita);

        var boton = document.createElement('div');
        boton.className = 'skeleton h-6 w-12 shrink-0 rounded-full';

        li.appendChild(textos);
        li.appendChild(boton);

        return li;
    }

    function mostrarEsqueleto() {
        contenedor.setAttribute('aria-busy', 'true');
        contenedor.textContent = '';

        var lista = document.createElement('ul');
        lista.className = 'divide-y divide-piedra-200 dark:divide-white/10';
        ['9rem', '7rem', '10rem'].forEach(function (ancho) {
            lista.appendChild(filaEsqueleto(ancho));
        });

        contenedor.appendChild(lista);
    }

    function filaDeLectura(lectura) {
        var li = document.createElement('li');
        li.className = 'flex items-center justify-between gap-3 py-2';
        li.setAttribute('data-contenedor-lectura', '');

        var textos = document.createElement('div');
        var etiqueta = document.createElement('p');
        etiqueta.className = 'text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50';
        etiqueta.textContent = etiquetaDe(lectura.tipo);
        var cita = document.createElement('p');
        cita.className = 'font-acorde text-sm text-marino-600 dark:text-oro-300';
        cita.textContent = lectura.cita;
        textos.appendChild(etiqueta);
        textos.appendChild(cita);

        var boton = document.createElement('button');
        boton.type = 'button';
        boton.setAttribute('data-abrir-modal', '');
        boton.className = 'shrink-0 rounded-full border border-piedra-200 px-3 py-1 text-xs font-semibold text-carbon hover:bg-carbon/5 dark:border-white/15 dark:text-marfil dark:hover:bg-white/10';
        boton.textContent = 'Ver';

        var plantilla = document.createElement('template');
        plantilla.setAttribute('data-plantilla-lectura', '');

        var pEtiqueta = document.createElement('p');
        pEtiqueta.className = 'text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50';
        pEtiqueta.textContent = etiquetaDe(lectura.tipo);
        var pCita = document.createElement('p');
        pCita.className = 'mt-1 font-acorde text-lg font-bold text-marino-600 dark:text-oro-300';
        pCita.textContent = lectura.cita;

        var cuerpo = document.createElement('div');
        if (lectura.texto) {
            // Ya viene saneado por SanitizadorHtml en el servidor (igual que
            // en /liturgia/{fecha}) — por eso aquí sí se asigna como HTML.
            cuerpo.className = 'prosa-cantamisa mt-4';
            cuerpo.innerHTML = lectura.texto;
        } else {
            cuerpo.className = 'mt-4 text-sm italic text-piedra-400';
            cuerpo.textContent = 'Todavía no se ha capturado el texto de esta lectura.';
        }

        plantilla.content.appendChild(pEtiqueta);
        plantilla.content.appendChild(pCita);
        plantilla.content.appendChild(cuerpo);

        li.appendChild(textos);
        li.appendChild(boton);
        li.appendChild(plantilla);

        return li;
    }

    function pintar(lecturas) {
        contenedor.removeAttribute('aria-busy');

        if (lecturas.length === 0) {
            mensaje('Todavía no hay lecturas registradas para este día.');
            return;
        }

        var lista = document.createElement('ul');
        lista.className = 'divide-y divide-piedra-200 dark:divide-white/10';
        lecturas.forEach(function (lectura) {
            lista.appendChild(filaDeLectura(lectura));
        });

        contenedor.textContent = '';
        contenedor.appendChild(lista);
    }

    function cargar(fecha) {
        if (!fecha) {
            mensaje('Elegí una fecha para ver sus lecturas.');
            return;
        }

        mostrarEsqueleto();

        fetch('/admin/listas/lecturas/' + fecha, { headers: { Accept: 'application/json' } })
            .then(function (respuesta) {
                if (!respuesta.ok) {
                    throw new Error('No se pudo obtener la fecha.');
                }

                return respuesta.json();
            })
            .then(function (datos) {
                pintar(datos.lecturas || []);
            })
            .catch(function () {
                mensaje('No se pudieron cargar las lecturas de este día.');
            });
    }

    campoFecha.addEventListener('change', function () {
        cargar(campoFecha.value);
    });

    if (campoFecha.value) {
        cargar(campoFecha.value);
    }
}());
