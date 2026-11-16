const contactoForm = document.getElementById('contactoForm');
const mensajeContacto = document.getElementById('mensajeContacto');
contactoForm.addEventListener('submit', function(e) {
  e.preventDefault();
  mensajeContacto.textContent = 'Mensaje enviado correctamente (simulación).';
  Toast.exito('Mensaje enviado correctamente.');
  contactoForm.reset();
});
