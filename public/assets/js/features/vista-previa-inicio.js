/**
 * /admin/inicio: actualiza en vivo la vista previa del badge del hero
 * mientras se elige el tiempo litúrgico o se escribe la semana, para no
 * tener que guardar y mirar el landing para saber cómo va a quedar.
 */
(function () {
    'use strict';

    var COLORES = ['morado', 'blanco', 'verde', 'rojo', 'rosa'];

    var select = document.querySelector('[data-vista-previa-select]');
    var campoSemana = document.querySelector('[data-vista-previa-semana]');
    var puntoColor = document.querySelector('[data-vista-previa-color]');
    var texto = document.querySelector('[data-vista-previa-texto]');

    if (!select || !campoSemana || !puntoColor || !texto) {
        return;
    }

    function actualizar() {
        var opcion = select.options[select.selectedIndex];
        var nombre = (opcion && opcion.getAttribute('data-nombre')) || 'Tiempo Ordinario';
        var color = (opcion && opcion.getAttribute('data-color')) || 'verde';
        var semana = campoSemana.value.trim();

        COLORES.forEach(function (c) { puntoColor.classList.remove('bg-lit-' + c); });
        puntoColor.classList.add('bg-lit-' + color);

        texto.textContent = 'Estás en ' + nombre + (semana !== '' ? ' · ' + semana : '');
    }

    select.addEventListener('change', actualizar);
    campoSemana.addEventListener('input', actualizar);
    actualizar();
}());
