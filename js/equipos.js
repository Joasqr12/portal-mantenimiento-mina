const tabla = document.getElementById('tablaEquipos');
const buscar = document.getElementById('buscar');
const estadoFiltro = document.getElementById('estadoFiltro');
const formEquipo = document.getElementById('formEquipo');
const mensaje = document.getElementById('mensajeEquipo');

// Imagen que se usa cuando un equipo no tiene foto
const IMAGEN_DEFECTO = 'img/equipos/sin-imagen.svg';

let equipos = [
  { codigo: 'EQ-001', nombre: 'Perforadora Jumbo', ubicacion: 'Nivel 420', estado: 'Operativo', imagen: 'img/equipos/perforadora-jumbo.jpg' },
  { codigo: 'EQ-002', nombre: 'Camión Minero CAT 797', ubicacion: 'Nivel 390', estado: 'Mantenimiento', imagen: 'img/equipos/camion-cat-797.jpg' },
  { codigo: 'EQ-003', nombre: 'Cargador Frontal Scooptram', ubicacion: 'Nivel 450', estado: 'Operativo', imagen: 'img/equipos/cargador-scooptram.jpg' },
  { codigo: 'EQ-004', nombre: 'Excavadora Hidráulica Komatsu', ubicacion: 'Nivel 420', estado: 'Fuera de servicio', imagen: 'img/equipos/excavadora-komatsu.jpg' }
];

// Arma una fila de la tabla. Los textos se escapan para evitar XSS.
// La miniatura abre la foto grande en el modal (js/modal.js, atributo data-modal-imagen).
function crearFila(equipo) {
  const imagen = equipo.imagen || IMAGEN_DEFECTO;
  const nombre = Portal.escaparHtml(equipo.nombre);
  return `<tr>
    <td>
      <button type="button" class="img-ampliar" data-modal-imagen="${Portal.escaparHtml(imagen)}" data-modal-titulo="${nombre}" aria-label="Ver foto de ${nombre}">
        <img class="miniatura" src="${Portal.escaparHtml(imagen)}" alt="Foto de ${nombre}">
      </button>
    </td>
    <td>${Portal.escaparHtml(equipo.codigo)}</td>
    <td>${nombre}</td>
    <td>${Portal.escaparHtml(equipo.ubicacion)}</td>
    <td><span class="estado ${Portal.claseEstado(equipo.estado)}">${Portal.escaparHtml(equipo.estado)}</span></td>
  </tr>`;
}

function mostrarEquipos() {
  const texto = buscar.value.toLowerCase();
  const estado = estadoFiltro.value;
  tabla.innerHTML = '';

  equipos.filter(function (equipo) {
    const coincideTexto = equipo.nombre.toLowerCase().includes(texto) || equipo.ubicacion.toLowerCase().includes(texto);
    const coincideEstado = estado === '' || equipo.estado === estado;
    return coincideTexto && coincideEstado;
  }).forEach(function (equipo) {
    tabla.innerHTML += crearFila(equipo);
  });
}

buscar.addEventListener('input', mostrarEquipos);
estadoFiltro.addEventListener('change', mostrarEquipos);

formEquipo.addEventListener('submit', function (e) {
  e.preventDefault();
  const nuevo = {
    codigo: document.getElementById('codigo').value,
    nombre: document.getElementById('nombre').value,
    ubicacion: document.getElementById('ubicacion').value,
    estado: document.getElementById('estado').value
  };
  equipos.push(nuevo);
  formEquipo.reset();
  mensaje.textContent = 'Equipo agregado a la tabla.';
  Toast.exito('Equipo agregado a la tabla.');
  mostrarEquipos();
});

mostrarEquipos();
