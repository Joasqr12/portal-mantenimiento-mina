// Codigo que usan todas las paginas: menu hamburguesa, tema claro/oscuro,
// ver contraseña, avisos que vienen del servidor y contador de mensajes.
//
// Para mostrar un aviso despues de guardar, PHP redirige con una clave:
//   header('Location: reportes.php?ok=reporte_guardado');
//   header('Location: contacto.php?error=datos_invalidos');
// Las claves que existen estan en mensajesUrl (mas abajo).
const Portal = (function () {

    // "Fuera de servicio" o "fuera_de_servicio" -> "estado-fuera-de-servicio"
    function claseEstado(estado) {
        const limpio = String(estado || '')
            .toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '')   // quita tildes
            .trim().replace(/[\s_]+/g, '-');
        return 'estado-' + limpio;
    }

    // para meter texto del usuario dentro de innerHTML sin riesgo de XSS
    function escaparHtml(texto) {
        const reemplazos = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
        return String(texto).replace(/[&<>"']/g, function (c) {
            return reemplazos[c];
        });
    }

    // menu hamburguesa
    function iniciarMenu() {
        const boton = document.getElementById('btnMenu');
        const menu = document.getElementById('menuPrincipal');
        if (!boton || !menu) {
            return;
        }

        function abrirCerrar(abrir) {
            menu.classList.toggle('abierto', abrir);
            boton.setAttribute('aria-expanded', String(abrir));
            boton.querySelector('.material-symbols-outlined').textContent = abrir ? 'close' : 'menu';
        }

        boton.addEventListener('click', function () {
            abrirCerrar(!menu.classList.contains('abierto'));
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.classList.contains('abierto')) {
                abrirCerrar(false);
                boton.focus();
            }
        });

        // el 1341 va con el max-width 1340px del css
        window.matchMedia('(min-width: 1341px)').addEventListener('change', function (m) {
            if (m.matches) {
                abrirCerrar(false);
            }
        });
    }

    // boton de tema claro/oscuro (el tema guardado lo aplica tema.js)
    function iniciarTema() {
        const boton = document.getElementById('btnTema');
        if (!boton) {
            return;
        }
        const raiz = document.documentElement;
        const icono = boton.querySelector('.material-symbols-outlined');

        function actualizarBoton() {
            const claro = raiz.getAttribute('data-tema') === 'claro';
            icono.textContent = claro ? 'dark_mode' : 'light_mode';
            boton.setAttribute('aria-label', claro ? 'Cambiar a tema oscuro' : 'Cambiar a tema claro');
        }

        boton.addEventListener('click', function () {
            const nuevo = raiz.getAttribute('data-tema') === 'claro' ? 'oscuro' : 'claro';
            raiz.setAttribute('data-tema', nuevo);
            try {
                localStorage.setItem('tema', nuevo);
            } catch (e) {
                // sin localStorage el cambio dura solo en esta pagina
            }
            actualizarBoton();
        });

        actualizarBoton();
    }

    // ojito para ver u ocultar la contraseña
    function iniciarVerClave() {
        document.querySelectorAll('.ver-clave').forEach(function (boton) {
            const campo = document.getElementById(boton.dataset.campo);
            boton.addEventListener('click', function () {
                const mostrar = campo.type === 'password';
                campo.type = mostrar ? 'text' : 'password';
                boton.querySelector('.material-symbols-outlined').textContent = mostrar ? 'visibility_off' : 'visibility';
                boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        });
    }

    // Solo se muestran estos textos, asi nadie puede escribir un mensaje falso en la url
    const mensajesUrl = {
        ok: {
            reporte_guardado: 'Reporte guardado correctamente.',
            reporte_actualizado: 'Estado del reporte actualizado.',
            mensaje_enviado: 'Mensaje enviado correctamente.',
            mensaje_leido: 'Mensaje marcado como leído.',
            mensaje_eliminado: 'Mensaje eliminado.',
            mensaje_respondido: 'Respuesta enviada.',
            reserva_guardada: 'Reserva solicitada. Queda pendiente de aprobación.',
            reserva_actualizada: 'Reserva actualizada.',
            solicitud_guardada: 'Solicitud enviada. Queda pendiente de aprobación.',
            solicitud_actualizada: 'Solicitud actualizada.',
            material_guardado: 'Material agregado al catálogo.',
            stock_actualizado: 'Stock actualizado.',
            usuario_creado: 'Técnico creado con éxito.',
            usuario_actualizado: 'Usuario actualizado.',
            equipo_guardado: 'Equipo guardado correctamente.',
            equipo_eliminado: 'Equipo eliminado.',
            foto_subida: 'Foto subida correctamente.',
            password_cambiada: 'Contraseña actualizada correctamente.'
        },
        error: {
            vacios: 'Complete el usuario y la contraseña.',
            incorrecto: 'Usuario o contraseña incorrectos.',
            inactivo: 'Su usuario está inactivo. Hable con el administrador.',
            datos_invalidos: 'Revise los datos del formulario.',
            sin_permiso: 'No tiene permiso para realizar esa acción.',
            archivo_invalido: 'El archivo no es válido (solo JPG, PNG o WEBP de hasta 2 MB).',
            error_servidor: 'Ocurrió un error. Intente de nuevo.'
        }
    };

    function mostrarAvisosDeUrl() {
        const parametros = new URLSearchParams(window.location.search);
        let hubo = false;

        ['ok', 'error'].forEach(function (tipo) {
            const clave = parametros.get(tipo);
            const texto = mensajesUrl[tipo].hasOwnProperty(clave) ? mensajesUrl[tipo][clave] : '';
            if (!texto) {
                return;
            }
            hubo = true;
            Toast.mostrar(texto, tipo === 'ok' ? 'exito' : 'error');

            // en el login el error tambien se escribe dentro de la tarjeta
            const zona = document.getElementById('mensajeLogin');
            if (zona && tipo === 'error') {
                zona.textContent = texto;
            }
        });

        // se limpia la url para que al recargar no salga el aviso otra vez
        if (hubo) {
            parametros.delete('ok');
            parametros.delete('error');
            const resto = parametros.toString();
            history.replaceState(null, '', window.location.pathname + (resto ? '?' + resto : ''));
        }
    }

    // avisos escritos por PHP en la pagina: <p data-toast="Texto" data-toast-tipo="exito">
    function mostrarAvisosDelHtml() {
        document.querySelectorAll('[data-toast]').forEach(function (e) {
            Toast.mostrar(e.dataset.toast, e.dataset.toastTipo || 'info');
        });
    }

    // contador de mensajes sin leer (solo existe en el menu del admin)
    function actualizarContadorMensajes() {
        const marcas = document.querySelectorAll('[data-contador-mensajes]');
        if (!marcas.length) {
            return;
        }

        fetch('php/mensajes_no_leidos.php', { credentials: 'same-origin' })
            .then(function (respuesta) {
                return respuesta.json();
            })
            .then(function (datos) {
                const cantidad = Number(datos.no_leidos) || 0;
                marcas.forEach(function (marca) {
                    marca.textContent = cantidad;
                    marca.hidden = cantidad === 0;
                    marca.setAttribute('aria-label', cantidad + ' mensajes sin leer');
                });
            })
            .catch(function () {
                // si falla, el contador no se muestra
            });
    }

    // en el login ya no hay sesion: se borra la conversacion del chatbot
    function borrarChatEnLogin() {
        if (!document.getElementById('mensajeLogin')) {
            return;
        }
        try {
            sessionStorage.removeItem('chatbot_historial');
        } catch (e) {
            // sin sessionStorage no hay nada que borrar
        }
    }

    iniciarMenu();
    borrarChatEnLogin();
    iniciarTema();
    iniciarVerClave();
    mostrarAvisosDeUrl();
    mostrarAvisosDelHtml();
    actualizarContadorMensajes();

    return {
        claseEstado: claseEstado,
        escaparHtml: escaparHtml,
        actualizarContadorMensajes: actualizarContadorMensajes
    };
})();
