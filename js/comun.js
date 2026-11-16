/* =========================================================
   comun.js - Comportamiento compartido por todas las páginas

   1. Menú hamburguesa (pantallas pequeñas)
   2. Cambio de tema claro / oscuro
   3. Mostrar / ocultar contraseña
   4. Notificaciones que vienen del servidor (?ok=... / ?error=... y data-toast)
   5. Contador de mensajes sin leer en el menú del admin
   6. Funciones de ayuda: Portal.claseEstado y Portal.escaparHtml

   Convención para los demás integrantes: después de guardar algo, PHP
   redirige con una clave y esta página muestra el toast. Ejemplo:
       header('Location: reportes.php?ok=reporte_guardado');
       header('Location: contacto.php?error=datos_invalidos');
   Las claves válidas están en MENSAJES_URL (más abajo).
   ========================================================= */
const Portal = (function () {
    'use strict';

    /* ---------------------------------------------------------
       Ayudas reutilizables
       --------------------------------------------------------- */

    // "Fuera de servicio" o "fuera_de_servicio" -> "estado-fuera-de-servicio"
    function claseEstado(estado) {
        const limpio = String(estado || '')
            .toLowerCase()
            .normalize('NFD').replace(/[̀-ͯ]/g, '')   // quita tildes
            .trim().replace(/[\s_]+/g, '-');
        return 'estado-' + limpio;
    }

    // Convierte texto del usuario en texto seguro para meter dentro de innerHTML
    function escaparHtml(texto) {
        return String(texto).replace(/[&<>"']/g, function (caracter) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[caracter];
        });
    }

    /* ---------------------------------------------------------
       1. Menú hamburguesa
       --------------------------------------------------------- */
    function iniciarMenu() {
        const boton = document.getElementById('btnMenu');
        const menu = document.getElementById('menuPrincipal');
        if (!boton || !menu) {
            return;
        }

        function alternar(abrir) {
            menu.classList.toggle('abierto', abrir);
            boton.setAttribute('aria-expanded', String(abrir));
            boton.querySelector('.material-symbols-outlined').textContent = abrir ? 'close' : 'menu';
        }

        boton.addEventListener('click', function () {
            alternar(!menu.classList.contains('abierto'));
        });

        // Esc cierra el menú desplegado
        document.addEventListener('keydown', function (evento) {
            if (evento.key === 'Escape' && menu.classList.contains('abierto')) {
                alternar(false);
                boton.focus();
            }
        });

        // Si la pantalla vuelve a ser grande, se restablece el menú
        window.matchMedia('(min-width: 1181px)').addEventListener('change', function (consulta) {
            if (consulta.matches) {
                alternar(false);
            }
        });
    }

    /* ---------------------------------------------------------
       2. Tema claro / oscuro (lo aplica js/tema.js al cargar)
       --------------------------------------------------------- */
    function iniciarTema() {
        const boton = document.getElementById('btnTema');
        if (!boton) {
            return;
        }
        const raiz = document.documentElement;
        const icono = boton.querySelector('.material-symbols-outlined');

        function actualizarBoton() {
            const esClaro = raiz.getAttribute('data-tema') === 'claro';
            // Muestra el icono del tema al que se cambiará
            icono.textContent = esClaro ? 'dark_mode' : 'light_mode';
            boton.setAttribute('aria-label', esClaro ? 'Cambiar a tema oscuro' : 'Cambiar a tema claro');
        }

        boton.addEventListener('click', function () {
            const nuevo = raiz.getAttribute('data-tema') === 'claro' ? 'oscuro' : 'claro';
            raiz.setAttribute('data-tema', nuevo);
            try {
                localStorage.setItem('tema', nuevo);
            } catch (error) {
                /* Sin almacenamiento: el cambio vale solo para esta página. */
            }
            actualizarBoton();
        });

        actualizarBoton();
    }

    /* ---------------------------------------------------------
       3. Mostrar / ocultar contraseña (botón .ver-clave)
       --------------------------------------------------------- */
    function iniciarVerClave() {
        document.querySelectorAll('.ver-clave').forEach(function (boton) {
            const campo = document.getElementById(boton.dataset.campo);
            if (!campo) {
                return;
            }
            boton.addEventListener('click', function () {
                const mostrar = campo.type === 'password';
                campo.type = mostrar ? 'text' : 'password';
                boton.querySelector('.material-symbols-outlined').textContent = mostrar ? 'visibility_off' : 'visibility';
                boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        });
    }

    /* ---------------------------------------------------------
       4. Notificaciones que vienen del servidor
       --------------------------------------------------------- */

    // Claves permitidas en la URL. Solo estos textos se pueden mostrar
    // (así nadie puede escribir un mensaje falso en la dirección).
    const MENSAJES_URL = {
        ok: {
            reporte_guardado: 'Reporte guardado correctamente.',
            mensaje_enviado: 'Mensaje enviado correctamente.',
            mensaje_leido: 'Mensaje marcado como leído.',
            usuario_creado: 'Técnico creado con éxito.',
            usuario_actualizado: 'Usuario actualizado.',
            equipo_guardado: 'Equipo guardado correctamente.',
            equipo_eliminado: 'Equipo eliminado.',
            foto_subida: 'Foto subida correctamente.'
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

    function mostrarMensajesDeUrl() {
        const parametros = new URLSearchParams(window.location.search);
        let hubo = false;

        ['ok', 'error'].forEach(function (tipo) {
            const clave = parametros.get(tipo);
            const texto = clave && MENSAJES_URL[tipo][clave];
            if (!texto) {
                return;
            }
            hubo = true;
            Toast.mostrar(texto, tipo === 'ok' ? 'exito' : 'error');

            // El login también escribe el error dentro de la tarjeta
            const zonaMensaje = document.getElementById('mensajeLogin');
            if (zonaMensaje && tipo === 'error') {
                zonaMensaje.textContent = texto;
            }
        });

        // Limpia la dirección para que al recargar no se repita el aviso
        if (hubo && window.history.replaceState) {
            parametros.delete('ok');
            parametros.delete('error');
            const resto = parametros.toString();
            window.history.replaceState(null, '', window.location.pathname + (resto ? '?' + resto : ''));
        }
    }

    // Mensajes escritos por PHP en la página: <p data-toast="Texto" data-toast-tipo="exito" hidden>
    function mostrarToastsDelHtml() {
        document.querySelectorAll('[data-toast]').forEach(function (elemento) {
            Toast.mostrar(elemento.dataset.toast, elemento.dataset.toastTipo || 'info');
        });
    }

    /* ---------------------------------------------------------
       5. Contador de mensajes sin leer (solo existe para el admin)
       --------------------------------------------------------- */
    function actualizarContadorMensajes() {
        const marcas = document.querySelectorAll('[data-contador-mensajes]');
        if (!marcas.length) {
            return;
        }

        fetch('php/mensajes_no_leidos.php', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        })
            .then(function (respuesta) {
                return respuesta.ok ? respuesta.json() : Promise.reject(new Error('Sin respuesta'));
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
                /* Si falla, el contador simplemente no se muestra. */
            });
    }

    /* ---------------------------------------------------------
       Arranque
       --------------------------------------------------------- */
    iniciarMenu();
    iniciarTema();
    iniciarVerClave();
    mostrarMensajesDeUrl();
    mostrarToastsDelHtml();
    actualizarContadorMensajes();

    return {
        claseEstado: claseEstado,
        escaparHtml: escaparHtml,
        actualizarContadorMensajes: actualizarContadorMensajes
    };
})();
