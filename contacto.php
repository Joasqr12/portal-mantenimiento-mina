<?php
// Página de contacto: el formulario se procesa en php/guardar_contacto.php
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';   // tokenCsrf()

$tituloPagina = 'Contacto';
$paginaActual = 'contacto';

// Token del formulario (protección CSRF)
$token = tokenCsrf();

// Mensajes que envió este usuario, con la respuesta del admin si ya la hay.
// Se filtra por el id de la sesión: cada uno ve solo sus propios mensajes
$consulta = $pdo->prepare('SELECT asunto, mensaje, fecha_envio, respuesta, fecha_respuesta
                           FROM contactos WHERE usuario_id = ?
                           ORDER BY fecha_envio DESC, id DESC');
$consulta->execute([$_SESSION['usuario_id']]);
$misMensajes = $consulta->fetchAll();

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
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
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

        <section>
            <h2>Mis mensajes</h2>
            <?php if (count($misMensajes) === 0): ?>
                <p>Todavía no has enviado mensajes.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Asunto</th>
                                <th>Mensaje y respuesta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($misMensajes as $m): ?>
                                <tr>
                                    <td><?= htmlspecialchars($m['fecha_envio']) ?></td>
                                    <td><?= htmlspecialchars($m['asunto']) ?></td>
                                    <td>
                                        <?= nl2br(htmlspecialchars($m['mensaje'])) ?>
                                        <?php if ($m['respuesta'] !== null): ?>
                                            <div class="respuesta-admin">
                                                <small>Respuesta del administrador · <?= htmlspecialchars($m['fecha_respuesta']) ?></small>
                                                <p><?= nl2br(htmlspecialchars($m['respuesta'])) ?></p>
                                            </div>
                                        <?php else: ?>
                                            <p class="sin-respuesta">Sin respuesta todavía.</p>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/contacto.js"></script>
</body>

</html>
