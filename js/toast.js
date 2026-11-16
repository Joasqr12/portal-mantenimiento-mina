// Avisos tipo toast.
// Ejemplo: Toast.exito('Reporte guardado');  Toast.error('No se pudo guardar');
const Toast = (function () {
    const iconos = { exito: 'check_circle', error: 'error', aviso: 'warning', info: 'info' };
    let contenedor = null;

    function cerrar(toast) {
        toast.classList.add('saliendo');
        setTimeout(function () {
            toast.remove();
        }, 300);
    }

    function mostrar(mensaje, tipo, duracion) {
        if (!iconos[tipo]) {
            tipo = 'info';
        }
        if (typeof duracion !== 'number') {
            duracion = 4500;
        }

        // el contenedor se crea la primera vez
        if (!contenedor) {
            contenedor = document.createElement('div');
            contenedor.className = 'toast-contenedor';
            contenedor.setAttribute('aria-live', 'polite');
            document.body.appendChild(contenedor);
        }

        const toast = document.createElement('div');
        toast.className = 'toast toast-' + tipo;

        const icono = document.createElement('span');
        icono.className = 'material-symbols-outlined';
        icono.textContent = iconos[tipo];

        // textContent para que el mensaje no se interprete como html
        const texto = document.createElement('span');
        texto.className = 'toast-texto';
        texto.textContent = mensaje;

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'btn-icono';
        boton.setAttribute('aria-label', 'Cerrar aviso');
        boton.innerHTML = '<span class="material-symbols-outlined">close</span>';
        boton.addEventListener('click', function () {
            cerrar(toast);
        });

        toast.append(icono, texto, boton);
        contenedor.appendChild(toast);

        if (duracion > 0) {
            setTimeout(function () {
                cerrar(toast);
            }, duracion);
        }
    }

    return {
        mostrar: mostrar,
        exito: function (mensaje) { mostrar(mensaje, 'exito'); },
        error: function (mensaje) { mostrar(mensaje, 'error', 6000); },
        aviso: function (mensaje) { mostrar(mensaje, 'aviso'); },
        info: function (mensaje) { mostrar(mensaje, 'info'); }
    };
})();
