<?php
// Página de contacto: el formulario se procesa en php/guardar_contacto.php
require_once 'php/verificar_sesion.php';

$tituloPagina = 'Contacto';
$paginaActual = 'contacto';

// Errores que devuelve php/guardar_contacto.php (el éxito lo muestra comun.js con un toast)
$errores = [
    'campos_vacios' => 'Completa todos los campos.',
    'correo'        => 'El correo no es válido.',
    'asunto'        => 'Elige un asunto de la lista.',
];
$aviso = '';
if (isset($_GET['ok'])) {
    $aviso = 'Mensaje enviado correctamente.';
} elseif (isset($_GET['error'], $errores[$_GET['error']])) {
    $aviso = $errores[$_GET['error']];
}
$esError = isset($_GET['error']) && $aviso !== '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <section>
            <h2>Contacto</h2>
            <p>Envía una consulta, incidencia o sugerencia al área de mantenimiento.</p>
            <form id="contactoForm" class="formulario" method="POST" action="php/guardar_contacto.php" data-validar>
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
                    <textarea name="mensaje" rows="5" required minlength="10"></textarea>
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">send</span>
                    ENVIAR
                </button>
            </form>
            <!-- Con data-toast, comun.js también muestra el error como notificación -->
            <p id="mensajeContacto" class="mensaje"<?= $esError ? ' data-toast="' . htmlspecialchars($aviso) . '" data-toast-tipo="error"' : '' ?>><?= htmlspecialchars($aviso) ?></p>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/contacto.js"></script>
</body>

</html>
