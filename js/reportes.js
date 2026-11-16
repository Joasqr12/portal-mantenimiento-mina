// Pone la fecha y la hora actuales (hora local) como valores iniciales del formulario.
// El envío lo procesa php/guardar_reporte.php.
const fecha = document.getElementById('fecha');
const hora = document.getElementById('hora');
const ahora = new Date();
const dosDigitos = (n) => String(n).padStart(2, '0');
fecha.value = ahora.getFullYear() + '-' + dosDigitos(ahora.getMonth() + 1) + '-' + dosDigitos(ahora.getDate());
hora.value = dosDigitos(ahora.getHours()) + ':' + dosDigitos(ahora.getMinutes());
