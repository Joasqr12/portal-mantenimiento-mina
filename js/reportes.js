const reporteForm = document.getElementById('reporteForm');
const mensajeReporte = document.getElementById('mensajeReporte');
const fecha = document.getElementById('fecha');
const hora = document.getElementById('hora');
const ahora = new Date();
fecha.value = ahora.toISOString().slice(0, 10);
hora.value = ahora.toTimeString().slice(0, 5);
reporteForm.addEventListener('submit', function(e) {
  e.preventDefault();
  mensajeReporte.textContent = 'Reporte enviado correctamente (simulación).';
  Toast.exito('Reporte guardado correctamente.');
  reporteForm.reset();
});
