/* =========================================================
   modal.js - Ventana modal reutilizable

   Uso desde cualquier script (por ejemplo el historial de un equipo):
     Modal.abrir({
         titulo: 'Bomba de agua',
         contenido: 'Texto simple',          // texto (seguro) o un nodo del DOM
         alCerrar: function () { ... }       // opcional
     });
     Modal.abrirImagen('img/equipos/bomba.jpg', 'Bomba de agua', 'Bomba de agua');
     Modal.cerrar();

   Uso declarativo (sin escribir JS): un elemento con data-modal-imagen
     <button type="button" data-modal-imagen="img/foto.jpg"
             data-modal-titulo="Título" data-modal-alt="Descripción">...</button>

   Si "contenido" es un string se muestra como texto plano (no HTML),
   así que es seguro con datos del usuario. Para HTML armado, pasar un nodo.
   ========================================================= */
const Modal = (function () {
    'use strict';

    // Elementos que pueden recibir el foco dentro del modal
    const ENFOCABLES = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    let fondo = null;
    let titulo = null;
    let cuerpo = null;
    let botonCerrar = null;
    let elementoPrevio = null;   // elemento que tenía el foco antes de abrir
    let alCerrarCallback = null;

    // Crea la estructura del modal una sola vez
    function crear() {
        if (fondo) {
            return;
        }

        fondo = document.createElement('div');
        fondo.className = 'modal-fondo';
        fondo.hidden = true;

        const dialogo = document.createElement('div');
        dialogo.className = 'modal';
        dialogo.setAttribute('role', 'dialog');
        dialogo.setAttribute('aria-modal', 'true');
        dialogo.setAttribute('aria-labelledby', 'modalTitulo');

        const cabecera = document.createElement('div');
        cabecera.className = 'modal-cabecera';

        titulo = document.createElement('h2');
        titulo.id = 'modalTitulo';

        botonCerrar = document.createElement('button');
        botonCerrar.type = 'button';
        botonCerrar.className = 'btn-icono';
        botonCerrar.setAttribute('aria-label', 'Cerrar ventana');
        botonCerrar.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">close</span>';

        cuerpo = document.createElement('div');
        cuerpo.className = 'modal-cuerpo';

        cabecera.appendChild(titulo);
        cabecera.appendChild(botonCerrar);
        dialogo.appendChild(cabecera);
        dialogo.appendChild(cuerpo);
        fondo.appendChild(dialogo);
        document.body.appendChild(fondo);

        botonCerrar.addEventListener('click', cerrar);

        // Clic en el fondo oscuro (fuera del cuadro) cierra el modal
        fondo.addEventListener('click', function (evento) {
            if (evento.target === fondo) {
                cerrar();
            }
        });
    }

    // Esc cierra; Tab se queda dentro del modal (trampa de foco)
    function manejarTeclado(evento) {
        if (!fondo || fondo.hidden) {
            return;
        }
        if (evento.key === 'Escape') {
            cerrar();
            return;
        }
        if (evento.key === 'Tab') {
            const lista = fondo.querySelectorAll(ENFOCABLES);
            if (!lista.length) {
                return;
            }
            const primero = lista[0];
            const ultimo = lista[lista.length - 1];
            if (evento.shiftKey && document.activeElement === primero) {
                evento.preventDefault();
                ultimo.focus();
            } else if (!evento.shiftKey && document.activeElement === ultimo) {
                evento.preventDefault();
                primero.focus();
            }
        }
    }

    function abrir(opciones) {
        crear();
        opciones = opciones || {};

        titulo.textContent = opciones.titulo || '';
        cuerpo.textContent = '';
        if (opciones.contenido instanceof Node) {
            cuerpo.appendChild(opciones.contenido);
        } else if (opciones.contenido) {
            const parrafo = document.createElement('p');
            parrafo.textContent = String(opciones.contenido);
            cuerpo.appendChild(parrafo);
        }

        alCerrarCallback = typeof opciones.alCerrar === 'function' ? opciones.alCerrar : null;
        elementoPrevio = document.activeElement;
        fondo.hidden = false;
        document.body.classList.add('modal-abierto');
        botonCerrar.focus();
    }

    // Atajo: modal con una imagen grande
    function abrirImagen(ruta, textoAlternativo, tituloModal) {
        const imagen = document.createElement('img');
        imagen.className = 'modal-imagen';
        imagen.src = ruta;
        imagen.alt = textoAlternativo || tituloModal || '';
        abrir({ titulo: tituloModal || textoAlternativo || 'Imagen', contenido: imagen });
    }

    function cerrar() {
        if (!fondo || fondo.hidden) {
            return;
        }
        fondo.hidden = true;
        cuerpo.textContent = '';
        document.body.classList.remove('modal-abierto');

        if (elementoPrevio && typeof elementoPrevio.focus === 'function') {
            elementoPrevio.focus();
        }
        if (alCerrarCallback) {
            const funcion = alCerrarCallback;
            alCerrarCallback = null;
            funcion();
        }
    }

    document.addEventListener('keydown', manejarTeclado);

    // Uso declarativo con data-modal-imagen
    document.addEventListener('click', function (evento) {
        const disparador = evento.target.closest('[data-modal-imagen]');
        if (!disparador) {
            return;
        }
        evento.preventDefault();
        const imagenInterna = disparador.querySelector('img');
        const alt = disparador.dataset.modalAlt || (imagenInterna ? imagenInterna.alt : '');
        abrirImagen(disparador.dataset.modalImagen, alt, disparador.dataset.modalTitulo || alt);
    });

    return {
        abrir: abrir,
        abrirImagen: abrirImagen,
        cerrar: cerrar
    };
})();
