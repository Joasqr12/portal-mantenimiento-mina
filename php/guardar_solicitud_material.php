<?php
// Guarda una solicitud de material (formulario de materiales.php).
// Queda "pendiente" hasta que el admin la apruebe; el stock se descuenta recién al aprobar.
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';     // tokenValido()
require_once 'materiales_funciones.php';  // cantidadValida()

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo por POST y con el token de la sesión (protección CSRF)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../materiales.php?error=sin_permiso');
    exit;
}

$materialId = (int) ($_POST['material_id'] ?? 0);
$cantidad   = cantidadValida($_POST['cantidad'] ?? '');
$equipoId   = (int) ($_POST['equipo_id'] ?? 0);    // opcional: 0 = no es para un equipo
$motivo     = trim($_POST['motivo'] ?? '');

if ($materialId <= 0 || $motivo === '') {
    header('Location: ../materiales.php?error=campos_vacios');
    exit;
}
if ($cantidad === null) {
    header('Location: ../materiales.php?error=cantidad');
    exit;
}
if (mb_strlen($motivo) > 255) {
    header('Location: ../materiales.php?error=motivo');
    exit;
}

// El material debe existir y tener stock suficiente en este momento
$consulta = $pdo->prepare('SELECT stock FROM materiales WHERE id = ?');
$consulta->execute([$materialId]);
$stock = $consulta->fetchColumn();
if ($stock === false) {
    header('Location: ../materiales.php?error=datos_invalidos');
    exit;
}
if ($cantidad > (int) $stock) {
    header('Location: ../materiales.php?error=sin_stock');
    exit;
}

// Si eligió un equipo, debe existir
if ($equipoId > 0) {
    $consulta = $pdo->prepare('SELECT COUNT(*) FROM equipos WHERE id = ?');
    $consulta->execute([$equipoId]);
    if ((int) $consulta->fetchColumn() === 0) {
        header('Location: ../materiales.php?error=datos_invalidos');
        exit;
    }
}

// El usuario sale de la sesión; equipo_id va como NULL si no se eligió
$insertar = $pdo->prepare('INSERT INTO solicitudes_material (material_id, usuario_id, equipo_id, cantidad, motivo) VALUES (?, ?, ?, ?, ?)');
$insertar->execute([$materialId, $_SESSION['usuario_id'], $equipoId > 0 ? $equipoId : null, $cantidad, $motivo]);

header('Location: ../materiales.php?ok=solicitud_guardada');
exit;
