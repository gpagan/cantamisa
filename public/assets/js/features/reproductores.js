/**
 * Fachada de YouTube y Spotify en la tarjeta "Escuchar en": el iframe solo se
 * inserta cuando el usuario toca "Reproducir" (§1.1 y §6.2 de CLAUDE.md) —
 * nunca se carga solo con abrir la página. Las dos marcas son excepción
 * registrada a propósito: el contenido es del autor y no se puedeTraer al
 * servidor sin copiarlo.
 */
document.addEventListener('DOMContentLoaded', function () {
    /** El id de un video de YouTube, venga del enlace que se pegó en /admin. */
    function idVideoDe(url) {
        var coincidencia = url.match(/(?:v=|youtu\.be\/|youtube\.com\/embed\/)([\w-]{11})/);

        return coincidencia ? coincidencia[1] : null;
    }

    /** El id y el tipo (track, album, playlist) de una pista de Spotify. */
    function idSpotifyDe(url) {
        var coincidencia = url.match(/(?:open\.spotify\.com\/(?:intl-[a-z]{2}\/)?|spotify:)(track|album|playlist)[:/]([\w]{10,})/);

        return coincidencia ? { tipo: coincidencia[1], id: coincidencia[2] } : null;
    }

    /** De dónde sale el iframe: cada medio tiene su URL y su alto. */
    function urlDeReproduccion(tipo, url) {
        if (tipo === 'youtube') {
            var video = idVideoDe(url);

            return video === null ? null : 'https://www.youtube.com/embed/' + video + '?autoplay=1';
        }

        var pista = idSpotifyDe(url);

        return pista === null ? null : 'https://open.spotify.com/embed/' + pista.tipo + '/' + pista.id;
    }

    document.querySelectorAll('[data-reproductor]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var contenedor = boton.nextElementSibling;
            var tipo = boton.getAttribute('data-reproductor');
            var origen = urlDeReproduccion(tipo, boton.dataset.url || '');

            // Sin id reconocible no se inserta nada: mejor dejar el botón
            // inerte que cargar un iframe en blanco.
            if (origen === null || !contenedor) {
                return;
            }

            var iframe = document.createElement('iframe');
            iframe.src = origen;
            iframe.title = tipo === 'spotify' ? 'Reproductor de Spotify' : 'Reproductor de YouTube';
            iframe.loading = 'lazy';

            if (tipo === 'spotify') {
                // Spotify no cambia el alto: el compacto siempre mide 152px.
                iframe.allow = 'autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture';
                iframe.className = 'h-[152px] w-full';
            } else {
                iframe.allow = 'autoplay; encrypted-media; picture-in-picture';
                iframe.allowFullscreen = true;
                iframe.className = 'size-full';
            }

            contenedor.appendChild(iframe);
            contenedor.classList.remove('hidden');
            boton.remove();
        });
    });
});
