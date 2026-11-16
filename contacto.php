<?php
// Página de contacto: el formulario se procesa en php/guardar_contacto.php
require_once 'php/verificar_sesion.php';

// Mensajes de éxito o error según lo que devuelve php/guardar_contacto.php
$errores = [
    'vacios' => 'Completa todos los campos.',
    'correo' => 'El correo no es válido.',
    'asunto' => 'Elige un asunto de la lista.',
];
$aviso = '';
if (isset($_GET['ok'])) {
    $aviso = 'Mensaje enviado correctamente.';
} elseif (isset($_GET['error'], $errores[$_GET['error']])) {
    $aviso = $errores[$_GET['error']];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal web de mantenimiento mina">
    <title>Contacto - Mantenimiento Mina</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <header>
        <div>
            <p class="etiqueta">APF2 · GESTIÓN DE MANTENIMIENTO MINA</p>
            <h1>Portal de Mantenimiento</h1>
        </div>
        <form action="php/logout.php">
            <button type="submit" class="secundario">Cerrar sesión</button>
        </form>
    </header>
    <nav>
        <a href="inicio.php">INICIO</a>
        <a href="equipos.php">EQUIPOS</a>
        <a href="reportes.php">REPORTES</a>
        <a href="multimedia.php">MULTIMEDIA</a>
        <a href="contacto.php" class="activo">CONTACTO</a>
        <?php if ($_SESSION['rol'] === 'admin'): ?>
            <a href="usuarios.php">USUARIOS</a>
            <a href="mensajes.php">MENSAJES</a>
        <?php endif; ?>
    </nav>
    <main>
        <section>
            <h2>Contacto</h2>
            <p>Envía una consulta, incidencia o sugerencia al área de mantenimiento.</p>
            <form id="contactoForm" class="formulario" method="POST" action="php/guardar_contacto.php">
                <!-- El nombre sale de la sesión: se muestra pero no se envía (no tiene name) -->
                <label>Nombre
                    <input type="text" value="<?= htmlspecialchars($_SESSION['nombre']) ?>" readonly>
                </label>
                <label>Correo
                    <input type="email" name="correo" maxlength="100" required>
                </label>
                <label>Asunto
                    <select name="asunto" required>
                        <option value="">Seleccione</option>
                        <option value="Consulta">Consulta</option>
                        <option value="Incidencia">Incidencia</option>
                        <option value="Sugerencia">Sugerencia</option>
                    </select>
                </label>
                <label class="ancho">Mensaje
                    <textarea name="mensaje" rows="5" required></textarea>
                </label>
                <button type="submit">ENVIAR</button>
            </form>
            <p id="mensajeContacto" class="mensaje"><?= htmlspecialchars($aviso) ?></p>
        </section>
    </main>
    <footer>
        <p>Proyecto académico · Taller de Programación Web · 2026</p>
    </footer>
    <script src="js/comun.js"></script>
    <script src="js/contacto.js"></script>
</body>

</html>
