document.addEventListener('DOMContentLoaded', function () {
    var boton = document.querySelector('[data-accion="cambiar-tema"]');

    if (!boton) {
        return;
    }

    boton.addEventListener('click', function () {
        var raiz = document.documentElement;
        raiz.classList.toggle('dark');
        try {
            localStorage.setItem('cantamisa-tema', raiz.classList.contains('dark') ? 'oscuro' : 'claro');
        } catch (e) {}
    });
});
