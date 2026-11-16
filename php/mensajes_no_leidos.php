<?php
/* =========================================================
   mensajes_no_leidos.php
   Devuelve en JSON cuántos mensajes de contacto no se han leído.
   Lo usa js/comun.js para el contador del menú del admin.
   Respuesta: {"no_leidos": 3}
   ========================================================= */
session_start();
header('Content-Type: application/json; charset=utf-8');

// Solo el admin puede consultar este dato
if (($_SESSION['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['no_leidos' => 0]);
    exit;
}

require_once 'conexion.php';

try {
    // Columna "leido" con valores 'si' / 'no' (ver bd/mantenimiento_mina.sql)
    $consulta = $pdo->query("SELECT COUNT(*) FROM contactos WHERE leido = 'no'");
    echo json_encode(['no_leidos' => (int) $consulta->fetchColumn()]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['no_leidos' => 0]);
}
