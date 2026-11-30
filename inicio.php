<?php
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';

$tituloPagina = 'Inicio';
$paginaActual = 'inicio';
$esAdmin = (($_SESSION['rol'] ?? '') === 'admin');

// Contadores de equipos por estado (Integrante 3). Se parte de 0 por si algún estado no tiene equipos.
$contadores = array_fill_keys(array_keys(ESTADOS_EQUIPO), 0);
$filas = $pdo->query('SELECT estado, COUNT(*) AS total FROM equipos GROUP BY estado')->fetchAll();
foreach ($filas as $fila) {
    $contadores[$fila['estado']] = (int) $fila['total'];
}
// Icono de Material Symbols para cada estado
$iconosEstado = ['operativo' => 'check_circle', 'mantenimiento' => 'build', 'fuera_de_servicio' => 'block'];

// ---------- Panel de reportes ----------
// Estados del reporte: valor en la BD => [texto, icono]
$estadosReporte = [
    'pendiente'  => ['Pendientes', 'pending_actions'],
    'en_proceso' => ['En proceso', 'autorenew'],
    'resuelto'   => ['Resueltos', 'task_alt'],
];

// Reportes por estado (GROUP BY cuenta cuántos hay de cada uno). Se parte de 0 por si falta alguno
$reportesPorEstado = array_fill_keys(array_keys($estadosReporte), 0);
foreach ($pdo->query('SELECT estado, COUNT(*) AS total FROM reportes GROUP BY estado') as $fila) {
    $reportesPorEstado[$fila['estado']] = (int) $fila['total'];
}

// Reportes por tipo, para las barras
$reportesPorTipo = ['Preventivo' => 0, 'Correctivo' => 0];
foreach ($pdo->query('SELECT tipo, COUNT(*) AS total FROM reportes GROUP BY tipo') as $fila) {
    $reportesPorTipo[$fila['tipo']] = (int) $fila['total'];
}
$totalReportes = array_sum($reportesPorTipo);

// Los 5 reportes más recientes
$ultimosReportes = $pdo->query('SELECT r.fecha, r.titulo, r.estado, e.nombre AS equipo
                                FROM reportes r
                                JOIN equipos e ON e.id = r.equipo_id
                                ORDER BY r.fecha DESC, r.hora DESC, r.id DESC
                                LIMIT 5')->fetchAll();

// Reservas que el admin todavía tiene que aprobar o rechazar
$reservasPendientes = (int) $pdo->query("SELECT COUNT(*) FROM reservas WHERE estado = 'pendiente'")->fetchColumn();

// Solicitudes de material que el admin todavía tiene que revisar
$solicitudesPendientes = (int) $pdo->query("SELECT COUNT(*) FROM solicitudes_material WHERE estado = 'pendiente'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
    <link rel="stylesheet" href="css/equipos.css">
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <section>
            <div class="bienvenida">
                <h2>Bienvenido, <?= htmlspecialchars($_SESSION['nombre'] ?? '') ?></h2>
                <p>Este portal permite consultar equipos, completar reportes técnicos y revisar material de apoyo
                    relacionado con mantenimiento en mina.</p>
            </div>

            <!-- Resumen de equipos por estado; cada tarjeta abre equipos.php ya filtrado -->
            <div class="resumen-equipos" role="group" aria-label="Resumen de equipos por estado">
                <?php foreach (ESTADOS_EQUIPO as $estado => $texto): ?>
                    <a class="resumen-tarjeta resumen-<?= str_replace('_', '-', $estado) ?>" href="equipos.php?estado=<?= $estado ?>">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $iconosEstado[$estado] ?></span>
                        <strong><?= $contadores[$estado] ?></strong>
                        <span><?= $texto ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Panel de reportes: cada tarjeta abre reportes.php ya filtrado por ese estado -->
            <h2 class="panel-titulo">Reportes de mantenimiento</h2>
            <div class="resumen-equipos" role="group" aria-label="Resumen de reportes por estado">
                <?php foreach ($estadosReporte as $estado => [$texto, $icono]): ?>
                    <a class="resumen-tarjeta resumen-<?= str_replace('_', '-', $estado) ?>" href="reportes.php?f_estado=<?= $estado ?>">
                        <span class="material-symbols-outlined" aria-hidden="true"><?= $icono ?></span>
                        <strong><?= $reportesPorEstado[$estado] ?></strong>
                        <span><?= $texto ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="panel-grid">
                <!-- Barras hechas solo con CSS: el ancho de cada barra es el porcentaje -->
                <div class="panel-caja">
                    <h3>Reportes por tipo</h3>
                    <?php if ($totalReportes === 0): ?>
                        <p>Todavía no hay reportes.</p>
                    <?php else: ?>
                        <?php foreach ($reportesPorTipo as $tipo => $cantidad): ?>
                            <?php $porcentaje = (int) round($cantidad * 100 / $totalReportes); ?>
                            <a class="barra" href="reportes.php?f_tipo=<?= $tipo ?>">
                                <span class="barra-texto"><?= $tipo ?>: <strong><?= $cantidad ?></strong> (<?= $porcentaje ?>%)</span>
                                <span class="barra-fondo" aria-hidden="true">
                                    <span class="barra-relleno barra-<?= strtolower($tipo) ?>" style="width: <?= $porcentaje ?>%"></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                        <p class="panel-total">Total: <strong><?= $totalReportes ?></strong> reporte(s)</p>
                    <?php endif; ?>
                </div>

                <div class="panel-caja">
                    <h3>Últimos reportes</h3>
                    <?php if (count($ultimosReportes) === 0): ?>
                        <p>Todavía no hay reportes.</p>
                    <?php else: ?>
                        <ul class="ultimos-reportes">
                            <?php foreach ($ultimosReportes as $r): ?>
                                <li>
                                    <span class="ultimos-fecha"><?= htmlspecialchars($r['fecha']) ?></span>
                                    <span>
                                        <strong><?= htmlspecialchars($r['titulo']) ?></strong><br>
                                        <small><?= htmlspecialchars($r['equipo']) ?> · <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $r['estado']))) ?></small>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="reportes.php">Ver todos los reportes →</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="inicio-grid">
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">precision_manufacturing</span>
                    <h3>Equipos</h3>
                    <p>Consulta los equipos registrados y utiliza filtros básicos.</p>
                    <a href="equipos.php">Ver equipos →</a>
                </article>
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">assignment</span>
                    <h3>Reportes</h3>
                    <p>Completa un formulario técnico con fecha y hora.</p>
                    <a href="reportes.php">Registrar reporte →</a>
                </article>
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">event_available</span>
                    <h3>Reservas</h3>
                    <p>Reserva maquinaria por fecha y hora.
                        <?php if ($esAdmin): ?>
                            <strong><?= $reservasPendientes ?></strong> pendiente(s) de aprobar.
                        <?php endif; ?>
                    </p>
                    <a href="reservas.php<?= $esAdmin ? '?f_estado=pendiente' : '' ?>">Ir a reservas →</a>
                </article>
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">inventory_2</span>
                    <h3>Materiales</h3>
                    <p>Solicita repuestos e insumos del almacén.
                        <?php if ($esAdmin): ?>
                            <strong><?= $solicitudesPendientes ?></strong> pendiente(s) de aprobar.
                        <?php endif; ?>
                    </p>
                    <a href="materiales.php<?= $esAdmin ? '?f_estado=pendiente' : '' ?>">Ir a materiales →</a>
                </article>
                <article>
                    <span class="material-symbols-outlined" aria-hidden="true">perm_media</span>
                    <h3>Multimedia</h3>
                    <p>Revisa material visual de apoyo para mantenimiento.</p>
                    <a href="multimedia.php">Ver material →</a>
                </article>
                <?php if ($esAdmin): ?>
                    <article>
                        <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                        <h3>Mensajes</h3>
                        <p>Revisa las consultas e incidencias enviadas por el personal.</p>
                        <a href="mensajes.php">Abrir bandeja →</a>
                    </article>
                    <article>
                        <span class="material-symbols-outlined" aria-hidden="true">group</span>
                        <h3>Usuarios</h3>
                        <p>Crea técnicos y activa o desactiva sus cuentas.</p>
                        <a href="usuarios.php">Gestionar usuarios →</a>
                    </article>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
</body>

</html>
