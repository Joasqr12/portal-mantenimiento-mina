<?php
/* =========================================================
   historial_equipo.php - Datos y reportes de un equipo, en JSON
   Lo usa js/equipos.js para el modal de historial.
   Uso: php/historial_equipo.php?id=3
   ========================================================= */
session_start();
header('Content-Type: application/json; charset=utf-8');

// Cualquier usuario con sesión (admin o técnico) puede ver el historial
if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Sesión no iniciada']);
    exit;
}

require_once 'conexion.php';
require_once 'equipos_funciones.php';

$id = (int) ($_GET['id'] ?? 0);

try {
    $consulta = $pdo->prepare('SELECT id, codigo, nombre, tipo, ubicacion, estado, imagen FROM equipos WHERE id = ?');
    $consulta->execute([$id]);
    $equipo = $consulta->fetch();

    if (!$equipo) {
        http_response_code(404);
        echo json_encode(['error' => 'Equipo no encontrado']);
        exit;
    }

    // Reportes del equipo, del más reciente al más antiguo, con el nombre del técnico
    $consulta = $pdo->prepare('SELECT r.fecha, r.hora, r.titulo, r.tipo, r.descripcion, r.estado,
                                      u.nombre AS tecnico
                               FROM reportes r
                               JOIN usuarios u ON u.id = r.usuario_id
                               WHERE r.equipo_id = ?
                               ORDER BY r.fecha DESC, r.hora DESC');
    $consulta->execute([$id]);
    $reportes = $consulta->fetchAll();
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo leer el historial']);
    exit;
}

$equipo['estado_texto'] = textoEstado($equipo['estado']);
$equipo['imagen'] = $equipo['imagen'] ?: IMAGEN_DEFECTO;
foreach ($reportes as &$reporte) {
    $reporte['hora'] = substr($reporte['hora'], 0, 5);   // 14:30:00 -> 14:30
}
unset($reporte);

// Los textos van como datos JSON: el JS los pone con textContent (sin riesgo de XSS)
echo json_encode(['equipo' => $equipo, 'reportes' => $reportes], JSON_UNESCAPED_UNICODE);
