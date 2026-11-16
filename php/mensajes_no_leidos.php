<?php
// Devuelve en JSON cuantos mensajes de contacto no se han leido, por ejemplo {"no_leidos": 3}.
// Lo usa js/comun.js para el numero rojo del menu del admin.
session_start();
header('Content-Type: application/json; charset=utf-8');

// solo el admin puede consultar esto
if (($_SESSION['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['no_leidos' => 0]);
    exit;
}

require_once 'conexion.php';

try {
    // la columna leido guarda 'si' o 'no'
    $consulta = $pdo->query("SELECT COUNT(*) FROM contactos WHERE leido = 'no'");
    echo json_encode(['no_leidos' => (int) $consulta->fetchColumn()]);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(['no_leidos' => 0]);
}
