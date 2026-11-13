const tabla = document.getElementById('tablaEquipos');
const buscar = document.getElementById('buscar');
const estadoFiltro = document.getElementById('estadoFiltro');
const formEquipo = document.getElementById('formEquipo');
const mensaje = document.getElementById('mensajeEquipo');

let equipos = [
  { codigo: 'EQ-001', nombre: 'Ventilador principal', ubicacion: 'Nivel 420', estado: 'Operativo' },
  { codigo: 'EQ-002', nombre: 'Tablero eléctrico', ubicacion: 'Nivel 390', estado: 'Mantenimiento' },
  { codigo: 'EQ-003', nombre: 'Ventilador auxiliar', ubicacion: 'Nivel 450', estado: 'Operativo' },
  { codigo: 'EQ-004', nombre: 'Bomba de agua', ubicacion: 'Nivel 420', estado: 'Fuera de servicio' }
];

function mostrarEquipos() {
  const texto = buscar.value.toLowerCase();
  const estado = estadoFiltro.value;
  tabla.innerHTML = '';

  equipos.filter(function (equipo) {
    const coincideTexto = equipo.nombre.toLowerCase().includes(texto) || equipo.ubicacion.toLowerCase().includes(texto);
    const coincideEstado = estado === '' || equipo.estado === estado;
    return coincideTexto && coincideEstado;
  }).forEach(function (equipo) {
    tabla.innerHTML += `<tr><td>${equipo.codigo}</td><td>${equipo.nombre}</td><td>${equipo.ubicacion}</td><td>${equipo.estado}</td></tr>`;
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
  mostrarEquipos();
});

mostrarEquipos();
