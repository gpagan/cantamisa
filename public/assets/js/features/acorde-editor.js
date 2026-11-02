/**
 * /admin/acordes/nuevo y /editar: redibuja el diagrama en vivo mientras se
 * escribe, en vez de solo verlo recién al guardar. Traducción fiel de
 * DiagramaAcorde::dibujar() a JavaScript — misma geometría, mismo criterio
 * de cejilla — porque aquí no hay ida y vuelta al servidor por cada tecla.
 */
(function () {
    'use strict';

    var NS = 'http://www.w3.org/2000/svg';

    function crear(tag, atributos) {
        var el = document.createElementNS(NS, tag);
        Object.keys(atributos).forEach(function (nombre) {
            el.setAttribute(nombre, String(atributos[nombre]));
        });
        return el;
    }

    /**
     * @param {string} nombreAcorde
     * @param {Array<number|null>} trastes uno por cuerda, de la 6ª a la 1ª
     * @param {number} trasteBase
     */
    function dibujar(nombreAcorde, trastes, trasteBase) {
        var anchoDiagrama = 90;
        var altoDiagrama = 100;
        var margenX = 14;
        var margenYSuperior = 26;
        var numCuerdas = 6;
        var numTrastes = 4;
        var pasoX = (anchoDiagrama - 2 * margenX) / (numCuerdas - 1);
        var altoMastil = 70;
        var pasoY = altoMastil / numTrastes;

        var svg = crear('svg', {
            viewBox: '0 0 ' + anchoDiagrama + ' ' + altoDiagrama,
            width: anchoDiagrama,
            height: altoDiagrama,
            class: 'size-16',
            role: 'img',
            'aria-label': 'Diagrama del acorde ' + nombreAcorde,
        });

        trastes.forEach(function (traste, i) {
            var x = margenX + i * pasoX;

            if (traste === null) {
                var equis = crear('text', { x: x, y: margenYSuperior - 12, 'font-size': 9, 'text-anchor': 'middle', fill: 'currentColor', opacity: 0.55 });
                equis.textContent = '×';
                svg.appendChild(equis);
            } else if (traste === 0) {
                svg.appendChild(crear('circle', { cx: x, cy: margenYSuperior - 15, r: 3, fill: 'none', stroke: 'currentColor', 'stroke-width': 1.2 }));
            }
        });

        if (trasteBase > 1) {
            var numero = crear('text', { x: margenX - 6, y: margenYSuperior + pasoY * 0.75, 'font-size': 13, 'font-weight': 'bold', 'text-anchor': 'end', fill: '#D9921A' });
            numero.textContent = String(trasteBase);
            svg.appendChild(numero);
        }

        for (var i = 0; i < numCuerdas; i++) {
            var xCuerda = margenX + i * pasoX;
            svg.appendChild(crear('line', { x1: xCuerda, y1: margenYSuperior, x2: xCuerda, y2: margenYSuperior + altoMastil, stroke: 'currentColor', 'stroke-width': 1, opacity: 0.6 }));
        }

        for (var f = 0; f <= numTrastes; f++) {
            var y = margenYSuperior + f * pasoY;
            var grosor = (f === 0 && trasteBase === 1) ? 2.5 : 1;
            svg.appendChild(crear('line', { x1: margenX, y1: y, x2: anchoDiagrama - margenX, y2: y, stroke: 'currentColor', 'stroke-width': grosor, opacity: 0.6 }));
        }

        // Cejilla completa: dos o más cuerdas en el mismo traste que el
        // primero del diagrama se unen con una barra, no un punto cada una.
        var cuerdasEnCejilla = [];
        trastes.forEach(function (traste, i) {
            if (traste === trasteBase) {
                cuerdasEnCejilla.push(i);
            }
        });

        var hayCejilla = cuerdasEnCejilla.length >= 2;

        if (hayCejilla) {
            var xIzquierda = margenX + Math.min.apply(null, cuerdasEnCejilla) * pasoX;
            var xDerecha = margenX + Math.max.apply(null, cuerdasEnCejilla) * pasoX;
            var yCejilla = margenYSuperior + 0.5 * pasoY;
            svg.appendChild(crear('line', { x1: xIzquierda, y1: yCejilla, x2: xDerecha, y2: yCejilla, stroke: 'currentColor', 'stroke-width': 9, 'stroke-linecap': 'round' }));
        }

        trastes.forEach(function (traste, i) {
            if (traste === null || traste === 0) {
                return;
            }

            if (hayCejilla && cuerdasEnCejilla.indexOf(i) !== -1) {
                return;
            }

            var x = margenX + i * pasoX;
            var fila = traste - trasteBase + 1;
            var y = margenYSuperior + (fila - 0.5) * pasoY;
            svg.appendChild(crear('circle', { cx: x, cy: y, r: 4.5, fill: 'currentColor' }));
        });

        return svg;
    }

    function iniciar(formulario) {
        var contenedor = document.querySelector('[data-vista-acorde]');

        if (!contenedor) {
            return;
        }

        var campoNombre = formulario.querySelector('#nombre_canonico');
        var campoTrasteBase = formulario.querySelector('#traste_base');
        var camposCuerdas = ['cuerda_6', 'cuerda_5', 'cuerda_4', 'cuerda_3', 'cuerda_2', 'cuerda_1']
            .map(function (id) { return formulario.querySelector('#' + id); });

        function leerTraste(campo) {
            var valor = campo ? campo.value.trim() : '';

            if (valor === '') {
                return null;
            }

            var numero = parseInt(valor, 10);

            return isNaN(numero) ? null : numero;
        }

        function redibujar() {
            var trastes = camposCuerdas.map(leerTraste);
            var trasteBase = parseInt(campoTrasteBase ? campoTrasteBase.value : '1', 10) || 1;
            var nombre = (campoNombre && campoNombre.value.trim() !== '') ? campoNombre.value.trim() : 'Acorde';

            contenedor.innerHTML = '';
            contenedor.appendChild(dibujar(nombre, trastes, trasteBase));
        }

        [campoNombre, campoTrasteBase].concat(camposCuerdas).forEach(function (campo) {
            if (campo) {
                campo.addEventListener('input', redibujar);
            }
        });

        redibujar();
    }

    var formulario = document.querySelector('[data-modulo="acorde-editor"]');

    if (formulario) {
        iniciar(formulario);
    }
}());
