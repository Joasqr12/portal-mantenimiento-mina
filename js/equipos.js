/* =========================================================
   equipos.js - Página de equipos (Integrante 3)

   1. Filtros por nombre, ubicación y estado (las filas las arma PHP)
   2. Historial de un equipo en el modal (foto grande + reportes)
   3. Confirmación antes de eliminar un equipo

   Seguridad (XSS): aquí NUNCA se usa innerHTML con datos de la BD o
   del usuario. Todo el texto se pone con textContent, que lo muestra
   como texto y no lo ejecuta como HTML.
   ========================================================= */
(function () {
  'use strict';

  const tabla = document.getElementById('tablaEquipos');
  const buscar = document.getElementById('buscar');
  const estadoFiltro = document.getElementById('estadoFiltro');
  const sinResultados = document.getElementById('sinResultados');
  const filas = Array.from(tabla.querySelectorAll('tr'));

  /* ---------------------------------------------------------
     1. Filtros: se ocultan las filas que no coinciden
     --------------------------------------------------------- */
  // Minúsculas y sin tildes, para que "camion" encuentre "Camión"
  function normalizar(texto) {
    return String(texto || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
  }

  function filtrar() {
    const texto = normalizar(buscar.value.trim());
    const estado = estadoFiltro.value;
    let visibles = 0;

    filas.forEach(function (fila) {
      const coincideTexto = normalizar(fila.dataset.nombre).includes(texto) ||
        normalizar(fila.dataset.ubicacion).includes(texto);
      const coincideEstado = estado === '' || fila.dataset.estado === estado;
      fila.hidden = !(coincideTexto && coincideEstado);
      if (!fila.hidden) {
        visibles++;
      }
    });

    // Solo se muestra el aviso si hay equipos pero ninguno coincide
    if (filas.length) {
      sinResultados.hidden = visibles > 0;
    }
  }

  buscar.addEventListener('input', filtrar);
  estadoFiltro.addEventListener('change', filtrar);

  // Si se llega desde los contadores del inicio (equipos.php?estado=mantenimiento), se aplica ese filtro
  const estadoUrl = new URLSearchParams(window.location.search).get('estado');
  if (estadoUrl && estadoFiltro.querySelector('option[value="' + CSS.escape(estadoUrl) + '"]')) {
    estadoFiltro.value = estadoUrl;
    filtrar();
  }

  /* ---------------------------------------------------------
     2. Historial del equipo en el modal (js/modal.js)
     --------------------------------------------------------- */
  // Crea un elemento con texto seguro (textContent)
  function crear(etiqueta, texto, clase) {
    const elemento = document.createElement(etiqueta);
    if (texto !== undefined && texto !== null) {
      elemento.textContent = texto;
    }
    if (clase) {
      elemento.className = clase;
    }
    return elemento;
  }

  function etiquetaEstado(valor, texto) {
    return crear('span', texto || valor, 'estado ' + Portal.claseEstado(valor));
  }

  // Texto legible del estado de un reporte: 'en_proceso' -> 'En proceso'
  function textoBonito(valor) {
    const limpio = String(valor || '').replace(/_/g, ' ');
    return limpio.charAt(0).toUpperCase() + limpio.slice(1);
  }

  // Arma el contenido del modal a partir del JSON de php/historial_equipo.php
  function armarHistorial(datos) {
    const equipo = datos.equipo;
    const contenedor = crear('div', null, 'historial');

    // Foto grande
    const foto = crear('img', null, 'modal-imagen historial-foto');
    foto.src = equipo.imagen;
    foto.alt = 'Foto de ' + equipo.nombre;
    contenedor.appendChild(foto);

    // Datos del equipo
    const ficha = crear('dl', null, 'historial-ficha');
    [['Código', equipo.codigo], ['Tipo', equipo.tipo], ['Ubicación', equipo.ubicacion]].forEach(function (par) {
      const grupo = document.createElement('div');
      grupo.appendChild(crear('dt', par[0]));
      grupo.appendChild(crear('dd', par[1]));
      ficha.appendChild(grupo);
    });
    const grupoEstado = document.createElement('div');
    grupoEstado.appendChild(crear('dt', 'Estado'));
    const ddEstado = document.createElement('dd');
    ddEstado.appendChild(etiquetaEstado(equipo.estado, equipo.estado_texto));
    grupoEstado.appendChild(ddEstado);
    ficha.appendChild(grupoEstado);
    contenedor.appendChild(ficha);

    // Reportes
    contenedor.appendChild(crear('h3', 'Reportes (' + datos.reportes.length + ')'));
    if (!datos.reportes.length) {
      contenedor.appendChild(crear('p', 'Este equipo todavía no tiene reportes.', 'mensaje'));
      return contenedor;
    }

    const lista = crear('ol', null, 'historial-lista');
    datos.reportes.forEach(function (reporte) {
      const item = document.createElement('li');
      const cabecera = crear('div', null, 'historial-cabecera');
      cabecera.appendChild(crear('strong', reporte.titulo));
      cabecera.appendChild(etiquetaEstado(reporte.estado, textoBonito(reporte.estado)));
      item.appendChild(cabecera);
      item.appendChild(crear('p', reporte.fecha + ' · ' + reporte.hora + ' · ' + reporte.tipo + ' · ' + reporte.tecnico, 'historial-meta'));
      item.appendChild(crear('p', reporte.descripcion, 'historial-descripcion'));
      lista.appendChild(item);
    });
    contenedor.appendChild(lista);
    return contenedor;
  }

  function abrirHistorial(boton) {
    // Evita pedir el historial dos veces si se hace doble clic
    if (boton.getAttribute('aria-busy') === 'true') {
      return;
    }
    boton.setAttribute('aria-busy', 'true');

    fetch('php/historial_equipo.php?id=' + encodeURIComponent(boton.dataset.historial), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    })
      .then(function (respuesta) {
        return respuesta.ok ? respuesta.json() : Promise.reject(new Error('HTTP ' + respuesta.status));
      })
      .then(function (datos) {
        Modal.abrir({ titulo: datos.equipo.nombre, contenido: armarHistorial(datos) });
      })
      .catch(function () {
        Toast.error('No se pudo cargar el historial del equipo.');
      })
      .finally(function () {
        boton.removeAttribute('aria-busy');
      });
  }

  tabla.addEventListener('click', function (evento) {
    const boton = evento.target.closest('[data-historial]');
    if (boton) {
      abrirHistorial(boton);
    }
  });

  /* ---------------------------------------------------------
     3. Confirmar antes de eliminar
     --------------------------------------------------------- */
  document.querySelectorAll('form[data-confirmar]').forEach(function (formulario) {
    formulario.addEventListener('submit', function (evento) {
      if (!window.confirm(formulario.dataset.confirmar)) {
        evento.preventDefault();
      }
    });
  });
})();
