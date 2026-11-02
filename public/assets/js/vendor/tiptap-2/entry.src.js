import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';

/**
 * Envoltorio mínimo propio sobre Tiptap: crea el editor dentro de
 * `contenedor`, sincroniza el HTML resultante hacia `campoOculto` (el
 * <textarea> real que se envía con el formulario) y expone los comandos que
 * usa la barra de herramientas de CantaMisa. Mejora progresiva: si este
 * script no carga, el <textarea> original sigue siendo editable tal cual.
 */
function crearEditorBiografia(contenedor, campoOculto, opciones) {
    opciones = opciones || {};

    var editor = new Editor({
        element: contenedor,
        extensions: [
            StarterKit,
            Link.configure({ openOnClick: false, autolink: true }),
            Placeholder.configure({ placeholder: opciones.placeholder || 'Escribe la biografía…' }),
        ],
        content: campoOculto.value || '',
        onUpdate: function (contexto) {
            campoOculto.value = contexto.editor.getHTML();
        },
    });

    campoOculto.value = editor.getHTML();

    return {
        editor: editor,
        alternar: function (comando, args) {
            var cadena = editor.chain().focus();
            cadena[comando](args);
            cadena.run();
        },
        estaActivo: function (nombre, atributos) {
            return editor.isActive(nombre, atributos);
        },
        destruir: function () {
            editor.destroy();
        },
    };
}

window.CantaMisaEditor = { crear: crearEditorBiografia };
