/* =========================================================
   validacion.js - Validación de formularios antes de enviarlos

   Se activa en cualquier <form data-validar>. Usa los atributos normales
   de HTML (required, minlength, maxlength, type="email", pattern, min, max)
   y muestra el error debajo de cada campo, en español.

   Atributos extra opcionales:
     data-mensaje-patron="Texto"   mensaje cuando falla el pattern
     data-mensaje-rango="Texto"    mensaje cuando falla min/max
     data-tipos="image/jpeg,image/png,image/webp"   (campos de archivo)
     data-max-mb="2"                                 (campos de archivo)
     data-vista-previa="#idDeUnImg"                  muestra la imagen elegida

   Esta validación es solo comodidad para el usuario: el servidor (PHP)
   siempre debe volver a validar.
   ========================================================= */
(function () {
    'use strict';

    // Nombre legible de cada tipo MIME permitido
    const NOMBRES_TIPO = {
        'image/jpeg': 'JPG',
        'image/png': 'PNG',
        'image/webp': 'WEBP'
    };

    let contadorErrores = 0;

    // Campos que se validan (se ignoran botones, ocultos y deshabilitados)
    function camposDe(formulario) {
        return Array.prototype.filter.call(formulario.elements, function (campo) {
            const tag = campo.tagName;
            const tipo = campo.type;
            return (tag === 'INPUT' || tag === 'SELECT' || tag === 'TEXTAREA') &&
                !campo.disabled &&
                tipo !== 'hidden' && tipo !== 'submit' && tipo !== 'button' && tipo !== 'reset';
        });
    }

    // Devuelve el texto del error del campo, o '' si es válido
    function mensajeDeError(campo) {
        if (campo.type === 'file') {
            return errorDeArchivo(campo);
        }
        if (campo.type === 'checkbox') {
            return campo.required && !campo.checked ? 'Debe aceptar para continuar.' : '';
        }

        // Los espacios sueltos no cuentan como contenido (salvo en contraseñas)
        const valor = campo.type === 'password' ? campo.value : campo.value.trim();

        if (campo.required && valor === '') {
            if (campo.type === 'date') {
                return 'Seleccione una fecha válida.';
            }
            if (campo.type === 'time') {
                return 'Seleccione una hora válida.';
            }
            return campo.tagName === 'SELECT' ? 'Seleccione una opción.' : 'Este campo es obligatorio.';
        }
        if (valor === '') {
            return '';
        }

        const minimo = parseInt(campo.getAttribute('minlength'), 10);
        if (minimo && valor.length < minimo) {
            return 'Debe tener al menos ' + minimo + ' caracteres.';
        }
        const maximo = parseInt(campo.getAttribute('maxlength'), 10);
        if (maximo && valor.length > maximo) {
            return 'No puede superar los ' + maximo + ' caracteres.';
        }
        if (campo.validity.typeMismatch) {
            return campo.type === 'email' ? 'Ingrese un correo válido (ejemplo: nombre@correo.com).' : 'El valor no es válido.';
        }
        if (campo.validity.patternMismatch) {
            return campo.dataset.mensajePatron || 'El formato no es válido.';
        }
        if (campo.validity.rangeUnderflow || campo.validity.rangeOverflow) {
            return campo.dataset.mensajeRango || 'El valor está fuera del rango permitido.';
        }
        if (campo.validity.badInput) {
            return 'El valor no es válido.';
        }
        return '';
    }

    // Validación del campo de archivo: tipo y tamaño
    function errorDeArchivo(campo) {
        const archivo = campo.files && campo.files[0];
        if (!archivo) {
            return campo.required ? 'Seleccione un archivo.' : '';
        }

        const permitidos = (campo.dataset.tipos || '').split(',')
            .map(function (tipo) { return tipo.trim(); })
            .filter(Boolean);
        if (permitidos.length && permitidos.indexOf(archivo.type) === -1) {
            const nombres = permitidos.map(function (tipo) { return NOMBRES_TIPO[tipo] || tipo; });
            return 'Formato no permitido. Use: ' + nombres.join(', ') + '.';
        }

        const maxMb = parseFloat(campo.dataset.maxMb);
        if (maxMb && archivo.size > maxMb * 1024 * 1024) {
            return 'La imagen no puede superar ' + maxMb + ' MB.';
        }
        return '';
    }

    // Dónde se pone el mensaje: debajo del campo (o de su envoltorio)
    function anclaDe(campo) {
        return campo.closest('.campo-clave') || campo;
    }

    function mostrarError(campo, mensaje) {
        let aviso = campo.avisoError;
        if (!aviso) {
            aviso = document.createElement('span');
            aviso.className = 'error-campo';
            aviso.id = 'error-campo-' + (++contadorErrores);
            aviso.setAttribute('role', 'alert');
            anclaDe(campo).insertAdjacentElement('afterend', aviso);
            campo.avisoError = aviso;
        }
        aviso.textContent = mensaje;
        campo.classList.add('invalido');
        campo.setAttribute('aria-invalid', 'true');
        campo.setAttribute('aria-describedby', aviso.id);
    }

    function limpiarError(campo) {
        if (campo.avisoError) {
            campo.avisoError.remove();
            campo.avisoError = null;
        }
        campo.classList.remove('invalido');
        campo.removeAttribute('aria-invalid');
        campo.removeAttribute('aria-describedby');
    }

    // Valida un campo y actualiza su mensaje. Devuelve true si es válido.
    function validarCampo(campo) {
        const mensaje = mensajeDeError(campo);
        if (mensaje) {
            mostrarError(campo, mensaje);
            return false;
        }
        limpiarError(campo);
        return true;
    }

    // Muestra la imagen elegida en un <img> (data-vista-previa)
    function actualizarVistaPrevia(campo) {
        if (!campo.dataset.vistaPrevia) {
            return;
        }
        const destino = document.querySelector(campo.dataset.vistaPrevia);
        if (!destino) {
            return;
        }
        if (destino.dataset.urlTemporal) {
            URL.revokeObjectURL(destino.dataset.urlTemporal);
            delete destino.dataset.urlTemporal;
        }
        const archivo = campo.files && campo.files[0];
        if (archivo && !errorDeArchivo(campo)) {
            const url = URL.createObjectURL(archivo);
            destino.dataset.urlTemporal = url;
            destino.src = url;
            destino.hidden = false;
        } else {
            destino.removeAttribute('src');
            destino.hidden = true;
        }
    }

    function activar(formulario) {
        // Desactiva los globos del navegador: mostramos los mensajes propios
        formulario.noValidate = true;

        formulario.addEventListener('submit', function (evento) {
            let primerInvalido = null;
            camposDe(formulario).forEach(function (campo) {
                if (!validarCampo(campo) && !primerInvalido) {
                    primerInvalido = campo;
                }
            });

            if (primerInvalido) {
                // Se detiene el envío y cualquier otro script que escuche "submit"
                evento.preventDefault();
                evento.stopImmediatePropagation();
                primerInvalido.focus();
                if (typeof Toast !== 'undefined') {
                    Toast.error('Revise los campos marcados en rojo.');
                }
            }
        });

        // Al salir de un campo se valida; al escribir se quita el error cuando se corrige
        formulario.addEventListener('focusout', function (evento) {
            if (camposDe(formulario).indexOf(evento.target) !== -1) {
                validarCampo(evento.target);
            }
        });
        formulario.addEventListener('input', function (evento) {
            if (evento.target.avisoError) {
                validarCampo(evento.target);
            }
        });
        formulario.addEventListener('change', function (evento) {
            if (evento.target.type === 'file') {
                validarCampo(evento.target);
                actualizarVistaPrevia(evento.target);
            }
        });

        formulario.addEventListener('reset', function () {
            camposDe(formulario).forEach(function (campo) {
                limpiarError(campo);
                if (campo.type === 'file') {
                    setTimeout(function () { actualizarVistaPrevia(campo); }, 0);
                }
            });
        });
    }

    document.querySelectorAll('form[data-validar]').forEach(activar);
})();
