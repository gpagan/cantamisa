/**
 * Conecta la barra de herramientas con el editor Tiptap (vendido en
 * assets/js/vendor/tiptap-2/) para cualquier campo de texto enriquecido que
 * use el marcado data-modulo="editor-biografia" (el nombre quedó del primer
 * uso, pero sirve para cualquier campo: biografía, texto de una lectura…).
 * El placeholder se toma de data-placeholder en la raíz. Mejora progresiva:
 * si este script o el bundle de Tiptap no cargan, el <textarea> oculto sigue
 * ahí y el formulario funciona igual (solo que como texto plano).
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-modulo="editor-biografia"]').forEach(function (raiz) {
        var contenedor = raiz.querySelector('[data-editor-contenido]');
        var campoOculto = raiz.querySelector('[data-editor-campo]');

        if (!window.CantaMisaEditor || !contenedor || !campoOculto) {
            return;
        }

        var instancia = window.CantaMisaEditor.crear(contenedor, campoOculto, {
            placeholder: raiz.dataset.placeholder || 'Escribe la biografía del autor…',
        });

        function actualizarEstado() {
            raiz.querySelectorAll('[data-comando]').forEach(function (boton) {
                var activo = false;

                switch (boton.dataset.comando) {
                    case 'negrita': activo = instancia.estaActivo('bold'); break;
                    case 'cursiva': activo = instancia.estaActivo('italic'); break;
                    case 'tachado': activo = instancia.estaActivo('strike'); break;
                    case 'h2': activo = instancia.estaActivo('heading', { level: 2 }); break;
                    case 'h3': activo = instancia.estaActivo('heading', { level: 3 }); break;
                    case 'lista': activo = instancia.estaActivo('bulletList'); break;
                    case 'lista-numerada': activo = instancia.estaActivo('orderedList'); break;
                    case 'cita': activo = instancia.estaActivo('blockquote'); break;
                    case 'enlace': activo = instancia.estaActivo('link'); break;
                }

                boton.classList.toggle('is-active', activo);
            });
        }

        raiz.querySelectorAll('[data-comando]').forEach(function (boton) {
            boton.addEventListener('click', function (evento) {
                evento.preventDefault();

                switch (boton.dataset.comando) {
                    case 'negrita': instancia.alternar('toggleBold'); break;
                    case 'cursiva': instancia.alternar('toggleItalic'); break;
                    case 'tachado': instancia.alternar('toggleStrike'); break;
                    case 'h2': instancia.alternar('toggleHeading', { level: 2 }); break;
                    case 'h3': instancia.alternar('toggleHeading', { level: 3 }); break;
                    case 'lista': instancia.alternar('toggleBulletList'); break;
                    case 'lista-numerada': instancia.alternar('toggleOrderedList'); break;
                    case 'cita': instancia.alternar('toggleBlockquote'); break;
                    case 'enlace':
                        var url = window.prompt('URL del enlace (vacío para quitarlo):');
                        if (url === null) { break; }
                        if (url === '') {
                            instancia.editor.chain().focus().unsetLink().run();
                        } else {
                            instancia.editor.chain().focus().setLink({ href: url }).run();
                        }
                        break;
                    case 'deshacer': instancia.editor.chain().focus().undo().run(); break;
                    case 'rehacer': instancia.editor.chain().focus().redo().run(); break;
                }

                actualizarEstado();
            });
        });

        instancia.editor.on('selectionUpdate', actualizarEstado);
        instancia.editor.on('transaction', actualizarEstado);

        raiz.closest('form').addEventListener('submit', function () {
            campoOculto.value = instancia.editor.getHTML();
        });
    });
});
