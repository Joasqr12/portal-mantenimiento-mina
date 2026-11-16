<?php
// Página de reportes: formulario para registrar y tabla con los reportes guardados
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';

$tituloPagina = 'Reportes';
$paginaActual = 'reportes';

// Equipos para el select (salen de la BD, no de una lista fija)
$equipos = $pdo->query('SELECT id, codigo, nombre FROM equipos ORDER BY nombre')->fetchAll();

// Reportes registrados con el nombre del equipo y del técnico (JOIN)
$reportes = $pdo->query('SELECT r.fecha, r.hora, r.titulo, r.tipo, r.descripcion, r.estado,
                                e.nombre AS equipo, u.nombre AS tecnico
                         FROM reportes r
                         JOIN equipos e ON e.id = r.equipo_id
                         JOIN usuarios u ON u.id = r.usuario_id
                         ORDER BY r.fecha DESC, r.hora DESC')->fetchAll();

// Errores que devuelve php/guardar_reporte.php (el éxito lo muestra comun.js con un toast)
$errores = [
    'campos_vacios' => 'Completa todos los campos.',
    'titulo'        => 'El título no puede superar los 150 caracteres.',
    'fecha'         => 'La fecha o la hora no son válidas.',
    'valores'       => 'Hay un valor que no está permitido.',
    'guardar'       => 'No se pudo guardar el reporte. Inténtalo otra vez.',
];
$aviso = '';
if (isset($_GET['ok'])) {
    $aviso = 'Reporte guardado correctamente.';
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
            <h2>Registro de reporte técnico</h2>
            <p>Técnico: <strong><?= htmlspecialchars($_SESSION['nombre']) ?></strong></p>

            <form id="reporteForm" class="formulario" method="POST" action="php/guardar_reporte.php" data-validar>
                <label>Equipo
                    <select name="equipo_id" required>
                        <option value="">Seleccione</option>
                        <?php foreach ($equipos as $eq): ?>
                            <option value="<?= $eq['id'] ?>">
                                <?= htmlspecialchars($eq['codigo'] . ' - ' . $eq['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Título
                    <input type="text" name="titulo" maxlength="150" required>
                </label>
                <label>Tipo de mantenimiento
                    <select name="tipo" required>
                        <option value="">Seleccione</option>
                        <option value="Preventivo">Preventivo</option>
                        <option value="Correctivo">Correctivo</option>
                    </select>
                </label>
                <label>Fecha
                    <input type="date" id="fecha" name="fecha" required>
                </label>
                <label>Hora
                    <input type="time" id="hora" name="hora" required>
                </label>
                <label>Estado del reporte
                    <select name="estado_reporte" required>
                        <option value="">Seleccione</option>
                        <option value="pendiente">Pendiente</option>
                        <option value="en_proceso">En proceso</option>
                        <option value="resuelto">Resuelto</option>
                    </select>
                </label>
                <label>Estado final del equipo
                    <select name="estado_equipo" required>
                        <option value="">Seleccione</option>
                        <option value="operativo">Operativo</option>
                        <option value="mantenimiento">Mantenimiento</option>
                        <option value="fuera_de_servicio">Fuera de servicio</option>
                    </select>
                </label>
                <label class="ancho">Descripción
                    <textarea name="descripcion" rows="4" required minlength="10"
                        placeholder="Describa el trabajo realizado"></textarea>
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">send</span>
                    ENVIAR REPORTE
                </button>
            </form>
            <!-- Con data-toast, comun.js también muestra el error como notificación -->
            <p id="mensajeReporte" class="mensaje"<?= $esError ? ' data-toast="' . htmlspecialchars($aviso) . '" data-toast-tipo="error"' : '' ?>><?= htmlspecialchars($aviso) ?></p>
        </section>

        <section>
            <h2>Reportes registrados</h2>
            <?php if (count($reportes) === 0): ?>
                <p>Todavía no hay reportes.</p>
            <?php else: ?>
                <div class="tabla-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Hora</th>
                                <th>Equipo</th>
                                <th>Técnico</th>
                                <th>Título</th>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportes as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['fecha']) ?></td>
                                    <td><?= htmlspecialchars(substr($r['hora'], 0, 5)) ?></td>
                                    <td><?= htmlspecialchars($r['equipo']) ?></td>
                                    <td><?= htmlspecialchars($r['tecnico']) ?></td>
                                    <td><?= htmlspecialchars($r['titulo']) ?></td>
                                    <td><?= htmlspecialchars($r['tipo']) ?></td>
                                    <td><?= nl2br(htmlspecialchars($r['descripcion'])) ?></td>
                                    <td><?= htmlspecialchars($r['estado']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/reportes.js"></script>
</body>

</html>
