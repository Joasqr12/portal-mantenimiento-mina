// Validacion de formularios antes de enviarlos.
// Se activa poniendo data-validar en el <form>. Usa los atributos de HTML
// (required, minlength, type="email", pattern, min, max).
// Para archivos: data-tipos="image/jpeg,image/png" data-max-mb="2"
// y data-vista-previa="#idDeUnaImg" para ver la imagen elegida.
// OJO: esto solo ayuda al usuario, el servidor (PHP) tiene que validar igual.
(function () {
    const nombresTipo = { 'image/jpeg': 'JPG', 'image/png': 'PNG', 'image/webp': 'WEBP' };
    let numero = 0;

    // campos que se revisan (sin botones ni ocultos)
    function campos(formulario) {
        return Array.from(formulario.elements).filter(function (c) {
            const sirve = ['INPUT', 'SELECT', 'TEXTAREA'].includes(c.tagName);
            const tipo = c.type;
            return sirve && !c.disabled && !['hidden', 'submit', 'button', 'reset'].includes(tipo);
        });
    }

    // devuelve el mensaje de error o '' si el campo esta bien
    function errorDe(campo) {
        if (campo.type === 'file') {
            return errorArchivo(campo);
        }
        if (campo.type === 'checkbox') {
            return campo.required && !campo.checked ? 'Debe aceptar para continuar.' : '';
        }

        // los espacios solos no cuentan (menos en contraseñas)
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

        const minimo = parseInt(campo.getAttribute('minlength'));
        if (minimo && valor.length < minimo) {
            return 'Debe tener al menos ' + minimo + ' caracteres.';
        }
        if (campo.validity.typeMismatch) {
            return campo.type === 'email' ? 'Ingrese un correo válido.' : 'El valor no es válido.';
        }
        if (campo.validity.patternMismatch) {
            return campo.dataset.mensajePatron || 'El formato no es válido.';
        }
        if (campo.validity.rangeUnderflow || campo.validity.rangeOverflow) {
            return campo.dataset.mensajeRango || 'El valor está fuera del rango permitido.';
        }
        return '';
    }

    function errorArchivo(campo) {
        const archivo = campo.files[0];
        if (!archivo) {
            return campo.required ? 'Seleccione un archivo.' : '';
        }

        const tipos = (campo.dataset.tipos || '').split(',').filter(Boolean);
        if (tipos.length && !tipos.includes(archivo.type)) {
            const nombres = tipos.map(function (t) { return nombresTipo[t] || t; });
            return 'Formato no permitido. Use: ' + nombres.join(', ') + '.';
        }

        const maxMb = parseFloat(campo.dataset.maxMb);
        if (maxMb && archivo.size > maxMb * 1024 * 1024) {
            return 'La imagen no puede superar ' + maxMb + ' MB.';
        }
        return '';
    }

    function mostrarError(campo, mensaje) {
        if (!campo.aviso) {
            campo.aviso = document.createElement('span');
            campo.aviso.className = 'error-campo';
            campo.aviso.id = 'error-' + (++numero);
            // el mensaje va debajo del campo (o debajo del ojito de la contraseña)
            (campo.closest('.campo-clave') || campo).after(campo.aviso);
        }
        campo.aviso.textContent = mensaje;
        campo.classList.add('invalido');
        campo.setAttribute('aria-invalid', 'true');
        campo.setAttribute('aria-describedby', campo.aviso.id);
    }

    function quitarError(campo) {
        if (campo.aviso) {
            campo.aviso.remove();
            campo.aviso = null;
        }
        campo.classList.remove('invalido');
        campo.removeAttribute('aria-invalid');
        campo.removeAttribute('aria-describedby');
    }

    // revisa un campo y muestra o quita el error. Devuelve true si esta bien
    function revisar(campo) {
        const mensaje = errorDe(campo);
        if (mensaje) {
            mostrarError(campo, mensaje);
            return false;
        }
        quitarError(campo);
        return true;
    }

    function vistaPrevia(campo) {
        const img = document.querySelector(campo.dataset.vistaPrevia || 'sin-vista-previa');
        if (!img) {
            return;
        }
        if (img.dataset.url) {
            URL.revokeObjectURL(img.dataset.url);
            delete img.dataset.url;
        }
        const archivo = campo.files[0];
        if (archivo && !errorArchivo(campo)) {
            img.dataset.url = URL.createObjectURL(archivo);
            img.src = img.dataset.url;
            img.hidden = false;
        } else {
            img.removeAttribute('src');
            img.hidden = true;
        }
    }

    function activar(formulario) {
        // se quitan los globos del navegador para mostrar los mensajes propios
        formulario.noValidate = true;

        formulario.addEventListener('submit', function (e) {
            let primero = null;
            campos(formulario).forEach(function (campo) {
                if (!revisar(campo) && !primero) {
                    primero = campo;
                }
            });

            if (primero) {
                // no se envia, y tampoco corren los otros scripts del submit
                e.preventDefault();
                e.stopImmediatePropagation();
                primero.focus();
                if (typeof Toast !== 'undefined') {
                    Toast.error('Revise los campos marcados en rojo.');
                }
            }
        });

        // al salir de un campo se revisa, y al escribir se quita el error si ya esta bien
        formulario.addEventListener('focusout', function (e) {
            if (campos(formulario).includes(e.target)) {
                revisar(e.target);
            }
        });
        formulario.addEventListener('input', function (e) {
            if (e.target.aviso) {
                revisar(e.target);
            }
        });
        formulario.addEventListener('change', function (e) {
            if (e.target.type === 'file') {
                revisar(e.target);
                vistaPrevia(e.target);
            }
        });
        formulario.addEventListener('reset', function () {
            campos(formulario).forEach(quitarError);
        });
    }

    document.querySelectorAll('form[data-validar]').forEach(activar);
})();
