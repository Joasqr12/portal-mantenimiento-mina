// Ventana modal que se puede usar desde cualquier pagina.
//   Modal.abrir({ titulo: 'Bomba de agua', contenido: 'texto o un elemento' });
//   Modal.abrirImagen('img/equipos/foto.jpg', 'descripcion', 'titulo');
//   Modal.cerrar();
// Tambien sin JS: <button data-modal-imagen="ruta.jpg" data-modal-titulo="Titulo">
const Modal = (function () {
    let fondo = null;
    let titulo = null;
    let cuerpo = null;
    let botonCerrar = null;
    let elementoAnterior = null;   // para devolver el foco al cerrar

    // se crea la primera vez que se abre
    function crear() {
        fondo = document.createElement('div');
        fondo.className = 'modal-fondo';
        fondo.hidden = true;
        fondo.innerHTML =
            '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="modalTitulo">' +
            '<div class="modal-cabecera"><h2 id="modalTitulo"></h2>' +
            '<button type="button" class="btn-icono" aria-label="Cerrar ventana">' +
            '<span class="material-symbols-outlined">close</span></button></div>' +
            '<div class="modal-cuerpo"></div></div>';
        document.body.appendChild(fondo);

        titulo = fondo.querySelector('h2');
        cuerpo = fondo.querySelector('.modal-cuerpo');
        botonCerrar = fondo.querySelector('button');

        botonCerrar.addEventListener('click', cerrar);
        // clic fuera de la ventana
        fondo.addEventListener('click', function (e) {
            if (e.target === fondo) {
                cerrar();
            }
        });
    }

    function abrir(opciones) {
        if (!fondo) {
            crear();
        }
        titulo.textContent = opciones.titulo || '';
        cuerpo.textContent = '';

        // si es texto se muestra como texto, si es un elemento se agrega tal cual
        if (opciones.contenido instanceof Node) {
            cuerpo.appendChild(opciones.contenido);
        } else if (opciones.contenido) {
            const parrafo = document.createElement('p');
            parrafo.textContent = opciones.contenido;
            cuerpo.appendChild(parrafo);
        }

        elementoAnterior = document.activeElement;
        fondo.hidden = false;
        document.body.classList.add('modal-abierto');
        botonCerrar.focus();
    }

    function abrirImagen(ruta, alt, tituloModal) {
        const imagen = document.createElement('img');
        imagen.className = 'modal-imagen';
        imagen.src = ruta;
        imagen.alt = alt || '';
        abrir({ titulo: tituloModal || alt || 'Imagen', contenido: imagen });
    }

    function cerrar() {
        if (!fondo || fondo.hidden) {
            return;
        }
        fondo.hidden = true;
        cuerpo.textContent = '';
        document.body.classList.remove('modal-abierto');
        if (elementoAnterior) {
            elementoAnterior.focus();
        }
    }

    document.addEventListener('keydown', function (e) {
        if (!fondo || fondo.hidden) {
            return;
        }
        if (e.key === 'Escape') {
            cerrar();
        }
        // con Tab el foco se queda dentro del modal
        if (e.key === 'Tab') {
            const lista = fondo.querySelectorAll('button, a[href], input, select, textarea');
            const primero = lista[0];
            const ultimo = lista[lista.length - 1];
            if (e.shiftKey && document.activeElement === primero) {
                e.preventDefault();
                ultimo.focus();
            } else if (!e.shiftKey && document.activeElement === ultimo) {
                e.preventDefault();
                primero.focus();
            }
        }
    });

    // botones con data-modal-imagen
    document.addEventListener('click', function (e) {
        const boton = e.target.closest('[data-modal-imagen]');
        if (!boton) {
            return;
        }
        e.preventDefault();
        const img = boton.querySelector('img');
        const alt = boton.dataset.modalAlt || (img ? img.alt : '');
        abrirImagen(boton.dataset.modalImagen, alt, boton.dataset.modalTitulo || alt);
    });

    return { abrir: abrir, abrirImagen: abrirImagen, cerrar: cerrar };
})();
