const formulario = document.getElementById('loginForm');
const mensaje = document.getElementById('mensajeLogin');

formulario.addEventListener('submit', function (e) {
  e.preventDefault();
  const usuario = document.getElementById('usuario').value;
  const clave = document.getElementById('clave').value;

  if (usuario === 'admin' && clave === 'admin') {
    sessionStorage.setItem('sesion', 'activa');
    window.location.href = 'inicio.html';
  } else {
    mensaje.textContent = 'Usuario o contraseña incorrectos.';
  }
});
