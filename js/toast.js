/* =========================================================
   toast.js - Notificaciones emergentes (toast)

   Uso desde cualquier script:
     Toast.exito('Reporte guardado');
     Toast.error('No se pudo guardar');
     Toast.aviso('Revise los campos');
     Toast.info('Mensaje informativo');
     Toast.mostrar('Texto', 'exito', 6000);   // tipo y duración (ms) opcionales

   El texto se inserta con textContent, nunca como HTML (evita XSS).
   ========================================================= */
const Toast = (function () {
    'use strict';

    // Icono de Material Symbols para cada tipo
    const ICONOS = {
        exito: 'check_circle',
        error: 'error',
        aviso: 'warning',
        info: 'info'
    };

    let contenedor = null;

    // Crea (una sola vez) el contenedor fijo en la esquina de la pantalla
    function obtenerContenedor() {
        if (!contenedor) {
            contenedor = document.createElement('div');
            contenedor.className = 'toast-contenedor';
            contenedor.setAttribute('aria-live', 'polite');
            document.body.appendChild(contenedor);
        }
        return contenedor;
    }

    // Quita el toast con una pequeña animación de salida
    function cerrar(toast) {
        if (!toast.parentNode) {
            return;
        }
        toast.classList.add('saliendo');
        setTimeout(function () {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 320);
    }

    function mostrar(mensaje, tipo, duracion) {
        tipo = ICONOS[tipo] ? tipo : 'info';
        duracion = typeof duracion === 'number' ? duracion : 4500;

        const toast = document.createElement('div');
        toast.className = 'toast toast-' + tipo;
        if (tipo === 'error') {
            toast.setAttribute('role', 'alert');
        }

        const icono = document.createElement('span');
        icono.className = 'material-symbols-outlined';
        icono.setAttribute('aria-hidden', 'true');
        icono.textContent = ICONOS[tipo];

        const texto = document.createElement('span');
        texto.className = 'toast-texto';
        texto.textContent = mensaje;

        const botonCerrar = document.createElement('button');
        botonCerrar.type = 'button';
        botonCerrar.className = 'btn-icono';
        botonCerrar.setAttribute('aria-label', 'Cerrar notificación');
        botonCerrar.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">close</span>';
        botonCerrar.addEventListener('click', function () {
            cerrar(toast);
        });

        toast.appendChild(icono);
        toast.appendChild(texto);
        toast.appendChild(botonCerrar);
        obtenerContenedor().appendChild(toast);

        if (duracion > 0) {
            setTimeout(function () {
                cerrar(toast);
            }, duracion);
        }
        return toast;
    }

    return {
        mostrar: mostrar,
        exito: function (mensaje) { return mostrar(mensaje, 'exito'); },
        error: function (mensaje) { return mostrar(mensaje, 'error', 6000); },
        aviso: function (mensaje) { return mostrar(mensaje, 'aviso'); },
        info: function (mensaje) { return mostrar(mensaje, 'info'); }
    };
})();
