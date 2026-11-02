(function () {
    var guardado = null;
    try { guardado = localStorage.getItem('cantamisa-tema'); } catch (e) {}
    var prefiereOscuro = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (guardado === 'oscuro' || (guardado === null && prefiereOscuro)) {
        document.documentElement.classList.add('dark');
    }
})();
