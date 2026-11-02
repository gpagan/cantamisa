/**
 * Transponer en el visor público de un canto: sube o baja los acordes ya
 * pintados en la letra (los <span class="acorde">) y el badge de tono, sin
 * recargar la página.
 *
 * ponytail: solo transpone — no hay capo, notación latina/Nashville ni
 * ortografía por tonalidad destino (elige una sola tabla, sostenidos o
 * bemoles, según cómo venía el canto). Ese motor completo con paridad PHP/JS
 * es app/Music/ + public/assets/js/music/, pendiente (§7.2 de CLAUDE.md).
 *
 * Si el canto tiene versión cover hay dos módulos en la página, cada uno
 * apuntando a su letra (data-contenedor-letra) y a su propio distintivo de
 * tono (data-version): cada pestaña transpone solo lo suyo.
 */
(function () {
    'use strict';

    var SOSTENIDOS = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    var BEMOLES = ['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'];

    /** Semitono (0-11) de cualquier grafía de raíz, sostenida o bemol. */
    var SEMITONO_DE = {
        C: 0, 'C#': 1, Db: 1, D: 2, 'D#': 3, Eb: 3, E: 4, F: 5,
        'F#': 6, Gb: 6, G: 7, 'G#': 8, Ab: 8, A: 9, 'A#': 10, Bb: 10, B: 11,
    };

    function elegirTabla(raicesOriginales) {
        var tieneBemol = raicesOriginales.some(function (raiz) { return raiz.length === 2 && raiz[1] === 'b'; });
        var tieneSostenido = raicesOriginales.some(function (raiz) { return raiz.length === 2 && raiz[1] === '#'; });

        return tieneBemol && !tieneSostenido ? BEMOLES : SOSTENIDOS;
    }

    function transponerRaiz(texto, semitonos, tabla) {
        var coincidencia = texto.match(/^([A-Ga-g])([#b]?)/);

        if (!coincidencia) {
            return texto;
        }

        var raiz = coincidencia[1].toUpperCase() + coincidencia[2];
        var indice = SEMITONO_DE[raiz];

        if (indice === undefined) {
            return texto;
        }

        var resto = texto.slice(coincidencia[0].length);
        var nuevoIndice = ((indice + semitonos) % 12 + 12) % 12;

        return tabla[nuevoIndice] + resto;
    }

    function transponerAcorde(texto, semitonos, tabla) {
        return texto.split('/').map(function (parte) {
            return transponerRaiz(parte, semitonos, tabla);
        }).join('/');
    }

    function iniciar(raiz) {
        var contenedorLetra = document.getElementById(raiz.dataset.contenedorLetra);
        var botonBajar = raiz.querySelector('[data-accion="bajar"]');
        var botonSubir = raiz.querySelector('[data-accion="subir"]');
        var botonReiniciar = raiz.querySelector('[data-accion="reiniciar"]');
        var etiquetaTono = raiz.querySelector('[data-tono-mostrado]');

        if (!contenedorLetra || !botonBajar || !botonSubir || !etiquetaTono) {
            return;
        }

        var acordes = Array.prototype.slice.call(contenedorLetra.querySelectorAll('.acorde'));
        var tonoOriginal = raiz.dataset.tonoOriginal || '';

        // Se guarda el texto tal cual vino del servidor: cada clic transpone
        // siempre desde el original, nunca desde lo que ya se mostró, para no
        // ir perdiendo precisión ni acumular errores de redondeo de grafía.
        acordes.forEach(function (acorde) {
            acorde.setAttribute('data-original', acorde.textContent);
        });

        var tabla = elegirTabla(acordes.map(function (acorde) {
            var m = acorde.textContent.match(/^([A-Ga-g][#b]?)/);

            return m ? m[1] : '';
        }).concat(tonoOriginal));

        var semitonos = 0;

        function repintar() {
            acordes.forEach(function (acorde) {
                acorde.textContent = transponerAcorde(acorde.getAttribute('data-original'), semitonos, tabla);
            });

            var tonoActual = tonoOriginal !== '' ? transponerAcorde(tonoOriginal, semitonos, tabla) : '';
            etiquetaTono.textContent = tonoActual;

            document.querySelectorAll('[data-tono-badge="' + (raiz.dataset.version || 'original') + '"]').forEach(function (badge) {
                badge.textContent = 'Tono ' + tonoActual;
            });

            if (botonReiniciar) {
                botonReiniciar.hidden = semitonos === 0;
            }
        }

        botonBajar.addEventListener('click', function () {
            semitonos -= 1;
            repintar();
        });

        botonSubir.addEventListener('click', function () {
            semitonos += 1;
            repintar();
        });

        if (botonReiniciar) {
            botonReiniciar.addEventListener('click', function () {
                semitonos = 0;
                repintar();
            });
        }

        repintar();
    }

    document.querySelectorAll('[data-modulo="transponer-canto"]').forEach(iniciar);
}());
