<?php
// Cambia el estado de un reporte (pendiente / en proceso / resuelto) desde la tabla de reportes.php.
// Puede hacerlo el admin o el técnico que escribió el reporte.
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';   // esAdmin(), tokenValido()

// Solo usuarios con sesión iniciada
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo por POST y con el token de la sesión (protección CSRF)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../reportes.php?error=permiso_reporte');
    exit;
}

$id     = (int) ($_POST['id'] ?? 0);
$estado = $_POST['estado'] ?? '';

// Solo se aceptan los estados que existen en la BD
$estados_validos = ['pendiente', 'en_proceso', 'resuelto'];
if ($id <= 0 || !in_array($estado, $estados_validos, true)) {
    header('Location: ../reportes.php?error=valores');
    exit;
}

// Se busca el reporte para saber quién lo escribió y de qué equipo es
$consulta = $pdo->prepare('SELECT usuario_id, equipo_id FROM reportes WHERE id = ?');
$consulta->execute([$id]);
$reporte = $consulta->fetch();

if (!$reporte) {
    header('Location: ../reportes.php?error=valores');
    exit;
}

// Un técnico solo puede cambiar sus propios reportes; el admin puede cambiar todos
if (!esAdmin() && (int) $reporte['usuario_id'] !== (int) $_SESSION['usuario_id']) {
    header('Location: ../reportes.php?error=permiso_reporte');
    exit;
}

// Las consultas van en una transacción: se guardan todas o ninguna
try {
    $pdo->beginTransaction();

    $actualizar = $pdo->prepare('UPDATE reportes SET estado = ? WHERE id = ?');
    $actualizar->execute([$estado, $id]);

    // Si el reporte quedó resuelto y el equipo ya no tiene otros reportes abiertos,
    // el equipo vuelve a estar operativo
    if ($estado === 'resuelto') {
        $abiertos = $pdo->prepare("SELECT COUNT(*) FROM reportes WHERE equipo_id = ? AND estado <> 'resuelto'");
        $abiertos->execute([$reporte['equipo_id']]);

        if ((int) $abiertos->fetchColumn() === 0) {
            $equipo = $pdo->prepare("UPDATE equipos SET estado = 'operativo' WHERE id = ?");
            $equipo->execute([$reporte['equipo_id']]);
        }
    }

    $pdo->commit();
} catch (PDOException $e) {
    // Si algo falla se deshace todo
    $pdo->rollBack();
    header('Location: ../reportes.php?error=guardar');
    exit;
}

header('Location: ../reportes.php?ok=reporte_actualizado');
exit;
