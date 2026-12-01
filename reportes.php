<?php
// Página de reportes: formulario para registrar y tabla con los reportes guardados
require_once 'php/verificar_sesion.php';
require_once 'php/conexion.php';
require_once 'php/equipos_funciones.php';   // esAdmin() y tokenCsrf() (Integrante 3)
require_once 'php/filtros_reportes.php';    // $estadosReporte, filtros, $where y $parametros

$tituloPagina = 'Reportes';
$paginaActual = 'reportes';

// Token para registrar un reporte y para cambiar su estado (protección CSRF)
$token = tokenCsrf();

// Equipos para el select (salen de la BD, no de una lista fija)
$equipos = $pdo->query('SELECT id, codigo, nombre FROM equipos ORDER BY nombre')->fetchAll();

// ---------- Paginación: 10 reportes por página ----------
$porPagina = 10;

// Primero se cuenta cuántos reportes cumplen los filtros (mismo $where)
$conteo = $pdo->prepare("SELECT COUNT(*) FROM reportes r $where");
$conteo->execute($parametros);
$totalReportes = (int) $conteo->fetchColumn();

// ceil redondea hacia arriba: 23 reportes / 10 = 2.3 -> 3 páginas (mínimo 1)
$totalPaginas = max(1, (int) ceil($totalReportes / $porPagina));

// La página pedida se fuerza a un número entre 1 y $totalPaginas (?pagina=-5 o ?pagina=999 no rompen nada)
$pagina = min(max(1, (int) ($_GET['pagina'] ?? 1)), $totalPaginas);

// OFFSET = cuántos reportes se saltan. Página 1 -> 0, página 2 -> 10, página 3 -> 20
$offset = ($pagina - 1) * $porPagina;

// Los enlaces de páginas conservan los filtros (php/paginacion.php les agrega pagina=N)
$urlPaginas = 'reportes.php?' . ($queryFiltros !== '' ? $queryFiltros . '&' : '');

// Reportes registrados con el nombre del equipo y del técnico (JOIN)
// r.id y r.usuario_id sirven para saber quién puede cambiar el estado.
// LIMIT y OFFSET son números enteros calculados aquí (no vienen del usuario tal cual), por eso van directo en el SQL
$consulta = $pdo->prepare("SELECT r.id, r.usuario_id, r.fecha, r.hora, r.titulo, r.tipo, r.descripcion, r.estado,
                                  e.nombre AS equipo, u.nombre AS tecnico
                           FROM reportes r
                           JOIN equipos e ON e.id = r.equipo_id
                           JOIN usuarios u ON u.id = r.usuario_id
                           $where
                           ORDER BY r.fecha DESC, r.hora DESC, r.id DESC
                           LIMIT $porPagina OFFSET $offset");
$consulta->execute($parametros);
$reportes = $consulta->fetchAll();

// Errores que devuelve php/guardar_reporte.php (el éxito lo muestra comun.js con un toast)
$errores = [
    'campos_vacios' => 'Completa todos los campos.',
    'titulo'        => 'El título no puede superar los 150 caracteres.',
    'fecha'         => 'La fecha o la hora no son válidas.',
    'valores'       => 'Hay un valor que no está permitido.',
    'guardar'       => 'No se pudo guardar el reporte. Inténtalo otra vez.',
    'permiso_reporte' => 'Solo el admin o el técnico que escribió el reporte pueden cambiar su estado.',
];
$aviso = '';
if (isset($_GET['ok'])) {
    $aviso = $_GET['ok'] === 'reporte_actualizado' ? 'Estado del reporte actualizado.' : 'Reporte guardado correctamente.';
} elseif (isset($_GET['error'], $errores[$_GET['error']])) {
    $aviso = $errores[$_GET['error']];
}
$esError = isset($_GET['error']) && $aviso !== '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <?php include 'php/head.php'; ?>
    <!-- Botones chicos de la tabla (btn-chico, acciones-tabla), los mismos de equipos -->
    <link rel="stylesheet" href="css/equipos.css">
</head>

<body>
    <?php include 'php/menu.php'; ?>

    <main id="contenido">
        <!-- no-imprimir: el formulario no sale en la hoja impresa (ver @media print en estilos.css) -->
        <section class="no-imprimir">
            <h2>Registro de reporte técnico</h2>
            <p>Técnico: <strong><?= htmlspecialchars($_SESSION['nombre']) ?></strong></p>

            <form id="reporteForm" class="formulario" method="POST" action="php/guardar_reporte.php" data-validar>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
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
            <!-- solo-imprimir: esta línea solo aparece en la hoja impresa -->
            <p class="solo-imprimir">Impreso el <?= date('Y-m-d H:i') ?> por <?= htmlspecialchars($_SESSION['nombre']) ?> · Página <?= $pagina ?> de <?= $totalPaginas ?></p>

            <!-- Filtros: method GET para que los filtros queden en la URL (se puede recargar o compartir) -->
            <form method="GET" action="reportes.php" class="filtros no-imprimir">
                <select name="f_estado" aria-label="Filtrar por estado">
                    <option value="">Todos los estados</option>
                    <?php foreach ($estadosReporte as $valor => $texto): ?>
                        <option value="<?= $valor ?>"<?= $valor === $fEstado ? ' selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="f_tipo" aria-label="Filtrar por tipo">
                    <option value="">Todos los tipos</option>
                    <?php foreach (['Preventivo', 'Correctivo'] as $tipo): ?>
                        <option value="<?= $tipo ?>"<?= $tipo === $fTipo ? ' selected' : '' ?>><?= $tipo ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="f_equipo" aria-label="Filtrar por equipo">
                    <option value="">Todos los equipos</option>
                    <?php foreach ($equipos as $eq): ?>
                        <option value="<?= $eq['id'] ?>"<?= (int) $eq['id'] === $fEquipo ? ' selected' : '' ?>>
                            <?= htmlspecialchars($eq['codigo'] . ' - ' . $eq['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label>Desde
                    <input type="date" name="f_desde" value="<?= esFechaValida($fDesde) ? $fDesde : '' ?>">
                </label>
                <label>Hasta
                    <input type="date" name="f_hasta" value="<?= esFechaValida($fHasta) ? $fHasta : '' ?>">
                </label>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">filter_alt</span>
                    FILTRAR
                </button>
                <?php if ($hayFiltros): ?>
                    <a href="reportes.php" class="btn secundario">
                        <span class="material-symbols-outlined" aria-hidden="true">filter_alt_off</span>
                        QUITAR FILTROS
                    </a>
                <?php endif; ?>
            </form>

            <?php if ($hayFiltros): ?>
                <p>Se encontraron <strong><?= $totalReportes ?></strong> reporte(s) con esos filtros.</p>
            <?php endif; ?>

            <?php if (count($reportes) === 0): ?>
                <p><?= $hayFiltros ? 'No hay reportes que cumplan esos filtros.' : 'Todavía no hay reportes.' ?></p>
            <?php else: ?>
                <!-- Descarga la tabla como archivo CSV (lo arma php/exportar_reportes.php).
                     Lleva los mismos filtros en la URL, así el CSV trae solo lo que se ve en la tabla -->
                <p class="no-imprimir">
                    <a href="php/exportar_reportes.php<?= $queryFiltros !== '' ? '?' . htmlspecialchars($queryFiltros) : '' ?>" class="btn secundario">
                        <span class="material-symbols-outlined" aria-hidden="true">download</span>
                        EXPORTAR A CSV
                    </a>
                    <!-- window.print() abre el cuadro de impresión del navegador (también sirve para guardar en PDF) -->
                    <button type="button" class="secundario" onclick="window.print()">
                        <span class="material-symbols-outlined" aria-hidden="true">print</span>
                        IMPRIMIR
                    </button>
                </p>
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
                                    <td>
                                        <?php if (esAdmin() || (int) $r['usuario_id'] === (int) $_SESSION['usuario_id']): ?>
                                            <!-- El admin o el autor del reporte pueden cambiar el estado (lo procesa php/actualizar_reporte.php) -->
                                            <form method="POST" action="php/actualizar_reporte.php" class="acciones-tabla no-imprimir">
                                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                                                <select name="estado" aria-label="Estado del reporte <?= htmlspecialchars($r['titulo']) ?>">
                                                    <?php foreach ($estadosReporte as $valor => $texto): ?>
                                                        <option value="<?= $valor ?>"<?= $valor === $r['estado'] ? ' selected' : '' ?>><?= $texto ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn btn-chico">Guardar</button>
                                            </form>
                                            <!-- En la hoja impresa sale solo el texto del estado -->
                                            <span class="solo-imprimir"><?= $estadosReporte[$r['estado']] ?? htmlspecialchars($r['estado']) ?></span>
                                        <?php else: ?>
                                            <?= $estadosReporte[$r['estado']] ?? htmlspecialchars($r['estado']) ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php include 'php/paginacion.php'; ?>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'php/pie.php'; ?>
    <script src="js/reportes.js"></script>
</body>

</html>
