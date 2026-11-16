<?php
/* =========================================================
   eliminar_equipo.php - Elimina un equipo (solo admin)
   También borra su foto del disco con unlink().
   Ojo: en la BD, reportes tiene ON DELETE CASCADE, así que
   al borrar el equipo se borran también sus reportes.
   ========================================================= */
session_start();
require_once 'conexion.php';
require_once 'equipos_funciones.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

// Solo por POST (un enlace o una imagen no pueden borrar equipos), solo admin y con token válido
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !esAdmin() || !tokenValido($_POST['token'] ?? null)) {
    header('Location: ../equipos.php?error=sin_permiso');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

// Se busca la foto antes de borrar el registro
$consulta = $pdo->prepare('SELECT imagen FROM equipos WHERE id = ?');
$consulta->execute([$id]);
$imagen = $consulta->fetchColumn();

if ($imagen === false) {
    header('Location: ../equipos.php?error=datos_invalidos');
    exit;
}

try {
    $consulta = $pdo->prepare('DELETE FROM equipos WHERE id = ?');
    $consulta->execute([$id]);
} catch (PDOException $error) {
    header('Location: ../equipos.php?error=error_servidor');
    exit;
}

// Registro borrado: ahora se borra el archivo de la foto
borrarFotoEquipo($imagen);

header('Location: ../equipos.php?ok=equipo_eliminado');
exit;
