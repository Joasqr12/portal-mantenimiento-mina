<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Material multimedia del portal de mantenimiento mina">
  <title>Multimedia - Mantenimiento Mina</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header>
    <div>
      <p class="etiqueta">APF2 · GESTIÓN DE MANTENIMIENTO MINA</p>
      <h1>Portal de Mantenimiento</h1>
    </div>
    <button type="button" onclick="window.location.href='php/logout.php'" class="btn-logout">Cerrar sesión</button>
  </header>

  <nav>
    <a href="inicio.php">INICIO</a>
    <a href="equipos.php">EQUIPOS</a>
    <a href="reportes.php">REPORTES</a>
    <a href="multimedia.php" class="activo">MULTIMEDIA</a>
    <a href="contacto.php">CONTACTO</a>
  </nav>

  <main>
    <section>
      <h2>Multimedia técnica</h2>
      <p>Material básico de apoyo relacionado con seguridad y mantenimiento de equipos.</p>

      <div class="media-box">
        <img src="img/ventilacion.svg" alt="Ilustración de un equipo de ventilación">
        <div>
          <h3>Equipo de ventilación</h3>
          <p>Antes de realizar una intervención se debe revisar el estado del equipo y registrar las observaciones encontradas.</p>
          <p>Este recurso complementa la información mostrada en el portal.<br>El contenido es demostrativo para el avance del proyecto.</p>
        </div>
      </div>

      <div class="video-box">
        <h3>Video de revisión preventiva</h3>
        <video controls>
          <source src="media/revision_preventiva.mp4" type="video/mp4">
          Tu navegador no admite la etiqueta video.
        </video>
      </div>

      <div class="audio-box">
        <h3>Audio de alerta</h3>
        <p>Ejemplo de una señal de aviso utilizada como recurso multimedia.</p>
        <audio controls>
          <source src="media/alerta_mantenimiento.wav" type="audio/wav">
          Tu navegador no admite la etiqueta audio.
        </audio>
      </div>
    </section>
  </main>

  <footer>
    <p>Proyecto académico · Taller de Programación Web · 2026</p>
  </footer>
  <script src="js/comun.js"></script>
</body>
</html>
