<?php
// Bandeja de mensajes de contacto (solo admin)
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';

// El rol se revisa también en el servidor, no solo ocultando el menú
if ($_SESSION['rol'] !== 'admin') {
    header('Location: inicio.php');
    exit;
}

$tituloPagina = 'Mensajes';
$paginaActual = 'mensajes';

// Marcar un mensaje como leído (llega por POST desde el botón de la tabla)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int) $_POST['id'];
    $stmt = $pdo->prepare("UPDATE contactos SET leido = 'si' WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: mensajes.php?ok=mensaje_leido');
    exit;
}

// Listar los mensajes del más reciente al más antiguo
$mensajes = $pdo->query('SELECT id, nombre, correo, asunto, mensaje, leido, fecha_envio
                         FROM contactos ORDER BY fecha_envio DESC, id DESC')->fetchAll();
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
            <h2>Mensajes de contacto</h2>

            <?php if (count($mensajes) === 0): ?>
                <p class="mensaje">No hay mensajes todavía.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Asunto</th>
                                <th>Mensaje</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mensajes as $m): ?>
                                <tr>
                                    <!-- htmlspecialchars evita que un mensaje con HTML o JS se ejecute (XSS) -->
                                    <td><?= htmlspecialchars($m['fecha_envio']) ?></td>
                                    <td><?= htmlspecialchars($m['nombre']) ?></td>
                                    <td><?= htmlspecialchars($m['correo']) ?></td>
                                    <td><?= htmlspecialchars($m['asunto']) ?></td>
                                    <td><?= nl2br(htmlspecialchars($m['mensaje'])) ?></td>
                                    <td>
                                        <?php if ($m['leido'] === 'no'): ?>
                                            <form method="POST" action="mensajes.php">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <button type="submit">Marcar leído</button>
                                            </form>
                                        <?php else: ?>
                                            Leído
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
</body>

</html>
