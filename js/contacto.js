const contactoForm = document.getElementById('contactoForm');
const mensajeContacto = document.getElementById('mensajeContacto');
contactoForm.addEventListener('submit', function(e) {
  e.preventDefault();
  mensajeContacto.textContent = 'Mensaje enviado correctamente (simulación).';
  contactoForm.reset();
});
