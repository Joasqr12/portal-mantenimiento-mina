// Asistente del portal: burbuja abajo a la derecha que abre un chat.
// Envía la pregunta a php/chatbot.php y muestra la respuesta (texto, enlaces y sugerencias).
// Se carga en php/pie.php, así aparece en todas las páginas con sesión iniciada.
// La conversación se guarda en sessionStorage y vale solo para el inicio de sesión actual:
// comun.js la borra en el login, y si cambió la sesión (data-sesion) se descarta.
(function () {
    const CLAVE_HISTORIAL = 'chatbot_historial';
    const MAX_GUARDADOS = 40;
    const SESION = document.currentScript.dataset.sesion;

    // --- estructura del chat ---
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'chatbot-boton';
    boton.setAttribute('aria-label', 'Abrir el asistente del portal');
    boton.setAttribute('aria-expanded', 'false');
    boton.setAttribute('aria-controls', 'chatbotPanel');
    boton.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">smart_toy</span>';

    const panel = document.createElement('section');
    panel.id = 'chatbotPanel';
    panel.className = 'chatbot-panel';
    panel.hidden = true;
    panel.setAttribute('aria-label', 'Asistente del portal');
    panel.innerHTML =
        '<div class="chatbot-cabecera">' +
        '  <span class="material-symbols-outlined" aria-hidden="true">smart_toy</span>' +
        '  <div><p class="chatbot-titulo">Asistente del portal</p>' +
        '  <p class="chatbot-subtitulo">Consulta equipos, reportes, stock y reservas</p></div>' +
        '  <button type="button" class="chatbot-cerrar" aria-label="Cerrar el asistente">' +
        '    <span class="material-symbols-outlined" aria-hidden="true">close</span></button>' +
        '</div>' +
        '<div class="chatbot-mensajes" role="log" aria-live="polite"></div>' +
        '<div class="chatbot-sugerencias"></div>' +
        '<form class="chatbot-form" autocomplete="off">' +
        '  <label class="chatbot-oculto"for="chatbotEntrada">Escribe tu pregunta</label>' +
        '  <input id="chatbotEntrada" type="text" maxlength="300" placeholder="Ej. ¿Qué equipos están en mantenimiento?">' +
        '  <button type="submit" aria-label="Enviar">' +
        '    <span class="material-symbols-outlined" aria-hidden="true">send</span></button>' +
        '</form>';

    document.body.appendChild(panel);
    document.body.appendChild(boton);
    document.body.classList.add('con-chatbot');   // sube los toasts para que no tapen la burbuja

    const lista = panel.querySelector('.chatbot-mensajes');
    const zonaSugerencias = panel.querySelector('.chatbot-sugerencias');
    const formulario = panel.querySelector('.chatbot-form');
    const entrada = panel.querySelector('#chatbotEntrada');
    const botonEnviar = formulario.querySelector('button');

    // --- historial en sessionStorage (si el navegador lo bloquea, el chat funciona igual) ---
    function leerHistorial() {
        try {
            const datos = JSON.parse(sessionStorage.getItem(CLAVE_HISTORIAL) || '{}');
            if (datos.sesion === SESION && Array.isArray(datos.mensajes)) {
                return datos.mensajes;
            }
            sessionStorage.removeItem(CLAVE_HISTORIAL);   // era de otro inicio de sesión
            return [];
        } catch (e) {
            return [];
        }
    }

    function guardarHistorial(historial) {
        try {
            sessionStorage.setItem(CLAVE_HISTORIAL, JSON.stringify({ sesion: SESION, mensajes: historial.slice(-MAX_GUARDADOS) }));
        } catch (e) {
            // sin almacenamiento: no se recuerda la conversación
        }
    }

    let historial = leerHistorial();

    // --- dibujar mensajes (siempre con textContent, nunca innerHTML con datos) ---
    function dibujarMensaje(msg) {
        const burbuja = document.createElement('div');
        burbuja.className = 'chatbot-msg chatbot-msg-' + msg.autor;

        const texto = document.createElement('p');
        texto.textContent = msg.texto;
        burbuja.appendChild(texto);

        if (Array.isArray(msg.enlaces) && msg.enlaces.length) {
            const enlaces = document.createElement('div');
            enlaces.className = 'chatbot-enlaces';
            msg.enlaces.forEach(function (enlace) {
                // solo páginas del propio portal (ej. "equipos.php")
                if (!/^[a-z_]+\.php$/.test(String(enlace.url))) {
                    return;
                }
                const a = document.createElement('a');
                a.href = enlace.url;
                a.textContent = enlace.texto;
                enlaces.appendChild(a);
            });
            burbuja.appendChild(enlaces);
        }

        lista.appendChild(burbuja);
        lista.scrollTop = lista.scrollHeight;
    }

    function mostrarSugerencias(sugerencias) {
        zonaSugerencias.textContent = '';
        (sugerencias || []).forEach(function (sugerencia) {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'chatbot-chip';
            chip.textContent = sugerencia;
            chip.addEventListener('click', function () {
                preguntar(sugerencia);
            });
            zonaSugerencias.appendChild(chip);
        });
    }

    function agregar(msg) {
        historial.push(msg);
        guardarHistorial(historial);
        dibujarMensaje(msg);
    }

    function escribiendo(activo) {
        let indicador = lista.querySelector('.chatbot-escribiendo');
        if (activo && !indicador) {
            indicador = document.createElement('div');
            indicador.className = 'chatbot-msg chatbot-msg-bot chatbot-escribiendo';
            indicador.innerHTML = '<span></span><span></span><span></span>';
            indicador.setAttribute('aria-label', 'El asistente está escribiendo');
            lista.appendChild(indicador);
            lista.scrollTop = lista.scrollHeight;
        } else if (!activo && indicador) {
            indicador.remove();
        }
        entrada.disabled = activo;
        botonEnviar.disabled = activo;
    }

    // --- hablar con el servidor ---
    async function consultar(texto) {
        const datos = new FormData();
        datos.append('mensaje', texto);
        const respuesta = await fetch('php/chatbot.php', {
            method: 'POST',
            body: datos,
            credentials: 'same-origin',
        });
        let json;
        try {
            json = await respuesta.json();
        } catch (e) {
            throw new Error('No pude conectar con el servidor. Inténtalo de nuevo.');
        }
        if (respuesta.status === 401) {
            window.location.href = 'index.php';
        }
        if (!respuesta.ok || json.error) {
            throw new Error(json.error || 'Ocurrió un problema. Inténtalo de nuevo.');
        }
        return json;
    }

    async function preguntar(texto) {
        texto = String(texto || '').trim();
        if (!texto) {
            return;
        }
        agregar({ autor: 'usuario', texto: texto });
        mostrarSugerencias([]);
        escribiendo(true);
        try {
            const r = await consultar(texto);
            escribiendo(false);
            agregar({ autor: 'bot', texto: r.texto, enlaces: r.enlaces });
            mostrarSugerencias(r.sugerencias);
        } catch (error) {
            escribiendo(false);
            agregar({ autor: 'bot', texto: error.message });
        }
        entrada.focus();
    }

    // --- abrir y cerrar ---
    let saludado = historial.length > 0;

    async function abrir() {
        panel.hidden = false;
        boton.setAttribute('aria-expanded', 'true');
        boton.classList.add('activo');
        entrada.focus();
        if (!saludado) {
            saludado = true;
            escribiendo(true);
            try {
                const r = await consultar('');   // mensaje vacío = saludo y ayuda
                escribiendo(false);
                agregar({ autor: 'bot', texto: r.texto, enlaces: r.enlaces });
                mostrarSugerencias(r.sugerencias);
            } catch (error) {
                escribiendo(false);
                agregar({ autor: 'bot', texto: error.message });
            }
            entrada.focus();
        }
    }

    function cerrar() {
        panel.hidden = true;
        boton.setAttribute('aria-expanded', 'false');
        boton.classList.remove('activo');
        boton.focus();
    }

    boton.addEventListener('click', function () {
        if (panel.hidden) {
            abrir();
        } else {
            cerrar();
        }
    });
    panel.querySelector('.chatbot-cerrar').addEventListener('click', cerrar);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.hidden && !document.body.classList.contains('modal-abierto')) {
            cerrar();
        }
    });

    formulario.addEventListener('submit', function (e) {
        e.preventDefault();
        const texto = entrada.value;
        entrada.value = '';
        preguntar(texto);
    });

    // conversación de esta sesión del navegador
    historial.forEach(dibujarMensaje);
})();
